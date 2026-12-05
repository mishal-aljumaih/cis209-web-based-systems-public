<?php
/**
 * Helpers Toolkit
 * Core utility functions for output, redirects, flash messages, validation and rendering.
 * (CSRF lives in csrf.php, language in lang.php, auth in auth.php.)
 */

/**
 * XSS protection: escape any scalar for HTML output.
 */
function e($string): string
{
    if ($string === null) {
        return '';
    }
    return htmlspecialchars((string) $string, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect and stop execution.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * True when the current request came over HTTPS (supports Cloudflare Tunnel / trusted reverse proxy).
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    // Behind Cloudflare Tunnel / reverse proxy on loopback
    $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($remoteIp === '127.0.0.1' || $remoteIp === '::1' || str_starts_with($remoteIp, '127.')) {
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains($_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"')) {
            return true;
        }
    }
    return false;
}

/**
 * Safely determine the client IP address. Only trusts reverse-proxy headers
 * (like CF-Connecting-IP / X-Forwarded-For) if the immediate sender is trusted loopback/proxy.
 */
function get_client_ip(): string
{
    $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if ($remoteIp === '127.0.0.1' || $remoteIp === '::1' || str_starts_with($remoteIp, '127.')) {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $cfIp = trim($_SERVER['HTTP_CF_CONNECTING_IP']);
            if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
                return $cfIp;
            }
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $firstIp = trim($parts[0] ?? '');
            if (filter_var($firstIp, FILTER_VALIDATE_IP)) {
                return $firstIp;
            }
        }
    }
    return filter_var($remoteIp, FILTER_VALIDATE_IP) ? $remoteIp : '127.0.0.1';
}

/**
 * Securely validate and store an uploaded file.
 * Prevents arbitrary file uploads, path traversal, and malicious script execution.
 *
 * @param array  $fileEntry      Entry from $_FILES (e.g. $_FILES['image'])
 * @param string $destinationDir Absolute destination path on server
 * @param string $prefix         Prefix for generated filename (e.g. 'cms_', 'therapist_')
 * @param string $mediaCategory  'image' | 'video'
 * @param int    $maxBytes       Max allowed bytes (default 5MB)
 * @return array ['success' => bool, 'filename' => ?string, 'error' => ?string]
 */
function validate_and_save_upload(
    array $fileEntry,
    string $destinationDir,
    string $prefix = 'upload_',
    string $mediaCategory = 'image',
    int $maxBytes = 5242880
): array {
    if (!isset($fileEntry['error']) || $fileEntry['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'Upload error code: ' . ($fileEntry['error'] ?? 'missing')];
    }

    if (!isset($fileEntry['size']) || $fileEntry['size'] > $maxBytes || $fileEntry['size'] <= 0) {
        return ['success' => false, 'filename' => null, 'error' => 'File exceeds size limit (' . round($maxBytes / 1048576, 1) . 'MB)'];
    }

    $tmpPath = $fileEntry['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpPath)) {
        return ['success' => false, 'filename' => null, 'error' => 'Possible file upload attack'];
    }

    $clientExt = strtolower(pathinfo($fileEntry['name'] ?? '', PATHINFO_EXTENSION));

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($tmpPath);

    if ($mediaCategory === 'image') {
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (!in_array($clientExt, $allowedExts, true) || !in_array($realMime, $allowedMimes, true)) {
            return ['success' => false, 'filename' => null, 'error' => 'Invalid image format (JPG, PNG, WEBP, GIF only)'];
        }

        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false) {
            return ['success' => false, 'filename' => null, 'error' => 'Corrupt or fake image file'];
        }
        [$imgW, $imgH] = $imgInfo;
        if ($imgW <= 0 || $imgH <= 0 || $imgW > 8000 || $imgH > 8000 || ($imgW * $imgH) > 36000000) {
            return ['success' => false, 'filename' => null, 'error' => 'Image dimensions exceed safe limits (max 8000x8000)'];
        }
    } elseif ($mediaCategory === 'video') {
        $allowedExts = ['mp4', 'webm'];
        $allowedMimes = ['video/mp4', 'video/webm'];

        if (!in_array($clientExt, $allowedExts, true) || !in_array($realMime, $allowedMimes, true)) {
            return ['success' => false, 'filename' => null, 'error' => 'Invalid video format (MP4, WEBM only)'];
        }
    } else {
        return ['success' => false, 'filename' => null, 'error' => 'Unsupported media type'];
    }

    $safeExt = $clientExt === 'jpeg' ? 'jpg' : $clientExt;
    $randomName = $prefix . generate_uuid_v4() . '.' . $safeExt;

    if (!is_dir($destinationDir)) {
        if (!mkdir($destinationDir, 0755, true) && !is_dir($destinationDir)) {
            return ['success' => false, 'filename' => null, 'error' => 'Failed to create upload directory'];
        }
    }

    $targetPath = rtrim($destinationDir, '/\\') . DIRECTORY_SEPARATOR . $randomName;
    if (!move_uploaded_file($tmpPath, $targetPath)) {
        return ['success' => false, 'filename' => null, 'error' => 'Failed to store uploaded file'];
    }

    if ($mediaCategory === 'image') {
        strip_and_reencode_image($targetPath);
    } else {
        compress_uploaded_media($targetPath, $mediaCategory);
    }

    return ['success' => true, 'filename' => $randomName, 'error' => null];
}

/**
 * Generate a cryptographically random RFC 4122 UUID v4 string.
 */
function generate_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return sprintf(
        '%s-%s-%s-%s-%s',
        substr($hex, 0, 8),
        substr($hex, 8, 4),
        substr($hex, 12, 4),
        substr($hex, 16, 4),
        substr($hex, 20, 12)
    );
}

/**
 * Unconditionally re-encode an uploaded image to strip EXIF/APP metadata and normalize pixels.
 * Uses Imagick -> PHP GD -> Python Pillow (--strip-exif) fallback.
 */
function strip_and_reencode_image(string $targetPath): bool
{
    if (!is_file($targetPath)) {
        return false;
    }

    $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));

    // 1. Imagick when available
    if (class_exists('Imagick')) {
        try {
            $im = new Imagick($targetPath);
            $im->autoOrient();
            $im->stripImage();
            if ($im->getImageWidth() > 1200 || $im->getImageHeight() > 1200) {
                $im->thumbnailImage(1200, 1200, true);
            }
            $tmpOut = $targetPath . '.tmp.' . $ext;
            $im->writeImage($tmpOut);
            $im->clear();
            if (is_file($tmpOut) && filesize($tmpOut) > 0) {
                @rename($tmpOut, $targetPath);
                return true;
            }
            @unlink($tmpOut);
        } catch (Throwable $e) {
            error_log('Imagick strip error: ' . $e->getMessage());
        }
    }

    // 2. PHP GD unconditional re-encode
    if (function_exists('imagecreatetruecolor') && in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        $info = @getimagesize($targetPath);
        if ($info) {
            [$w, $h] = $info;
            $src = match ($ext) {
                'jpg', 'jpeg' => @imagecreatefromjpeg($targetPath),
                'png'         => @imagecreatefrompng($targetPath),
                'webp'        => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($targetPath) : false,
                'gif'         => function_exists('imagecreatefromgif') ? @imagecreatefromgif($targetPath) : false,
                default       => false,
            };
            if ($src) {
                $maxDim = 1200;
                $nw = $w;
                $nh = $h;
                if ($w > $maxDim || $h > $maxDim) {
                    $scale = min($maxDim / $w, $maxDim / $h);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                }
                $dst = imagecreatetruecolor($nw, $nh);
                if (in_array($ext, ['png', 'webp', 'gif'], true)) {
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($src);

                $tmpOut = $targetPath . '.tmp.' . $ext;
                $saved = match ($ext) {
                    'jpg', 'jpeg' => @imagejpeg($dst, $tmpOut, 82),
                    'png'         => @imagepng($dst, $tmpOut, 9),
                    'webp'        => function_exists('imagewebp') ? @imagewebp($dst, $tmpOut, 82) : false,
                    'gif'         => function_exists('imagegif') ? @imagegif($dst, $tmpOut) : false,
                    default       => false,
                };
                imagedestroy($dst);

                if ($saved && is_file($tmpOut) && filesize($tmpOut) > 0) {
                    @rename($tmpOut, $targetPath);
                    return true;
                }
                @unlink($tmpOut);
            }
        }
    }

    // 3. Python Pillow fallback (--strip-exif)
    if (function_exists('exec')) {
        $scriptPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'compress_media.py';
        if (is_file($scriptPath)) {
            $pythonCandidates = ['python', 'py'];
            $localPy = getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '\\Python\\pythoncore-3.14-64\\python.exe' : '';
            if ($localPy !== '' && is_file($localPy)) {
                array_unshift($pythonCandidates, '"' . $localPy . '"');
            }
            foreach ($pythonCandidates as $pyCmd) {
                $cmd = $pyCmd . ' ' . escapeshellarg($scriptPath) . ' --strip-exif ' . escapeshellarg($targetPath) . ' 2>&1';
                $output = [];
                $code = 1;
                @exec($cmd, $output, $code);
                if ($code === 0) {
                    return true;
                }
            }
        }
    }

    return false;
}

/**
 * Best-effort automatic compression for uploaded images & videos so pages load fast.
 * Never throws or fails an upload if external tools (GD / Python / ffmpeg) are unavailable.
 */
function compress_uploaded_media(string $targetPath, string $mediaCategory): void
{
    if (!is_file($targetPath)) {
        return;
    }

    $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));

    // 1. Fast in-process image compression via PHP GD when available
    if ($mediaCategory === 'image' && function_exists('imagecreatetruecolor') && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $origSize = @filesize($targetPath);
        $info = @getimagesize($targetPath);
        if ($info && $origSize > 0) {
            [$w, $h] = $info;
            $src = match ($ext) {
                'jpg', 'jpeg' => @imagecreatefromjpeg($targetPath),
                'png'         => @imagecreatefrompng($targetPath),
                'webp'        => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($targetPath) : false,
                default       => false,
            };
            if ($src) {
                $maxDim = 1200;
                $dst = $src;
                if ($w > $maxDim || $h > $maxDim) {
                    $scale = min($maxDim / $w, $maxDim / $h);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                    $resized = imagecreatetruecolor($nw, $nh);
                    if ($ext === 'png' || $ext === 'webp') {
                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                    }
                    imagecopyresampled($resized, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    $dst = $resized;
                }

                $tmpOut = $targetPath . '.tmp.' . $ext;
                $saved = match ($ext) {
                    'jpg', 'jpeg' => @imagejpeg($dst, $tmpOut, 80),
                    'png'         => @imagepng($dst, $tmpOut, 9),
                    'webp'        => function_exists('imagewebp') ? @imagewebp($dst, $tmpOut, 80) : false,
                    default       => false,
                };
                if ($dst !== $src) {
                    imagedestroy($dst);
                }
                imagedestroy($src);

                if ($saved && is_file($tmpOut)) {
                    $newSize = @filesize($tmpOut);
                    if ($newSize > 0 && $newSize < $origSize) {
                        @rename($tmpOut, $targetPath);
                        return;
                    }
                    @unlink($tmpOut);
                }
            }
        }
    }

    // 2. Fallback / Video compression via tools/compress_media.py (Pillow + ffmpeg)
    if (!function_exists('exec')) {
        return;
    }
    $scriptPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'compress_media.py';
    if (!is_file($scriptPath)) {
        return;
    }

    $pythonCandidates = ['python', 'py'];
    $localPy = getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '\\Python\\pythoncore-3.14-64\\python.exe' : '';
    if ($localPy !== '' && is_file($localPy)) {
        array_unshift($pythonCandidates, '"' . $localPy . '"');
    }

    foreach ($pythonCandidates as $pyCmd) {
        $cmd = $pyCmd . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($targetPath) . ' 2>&1';
        $output = [];
        $code = 1;
        @exec($cmd, $output, $code);
        if ($code === 0) {
            return;
        }
    }
}

/**
 * Old form value (escaped) saved in the session after a validation failure.
 */
function old($key, $default = '')
{
    if (isset($_SESSION['old_input'][$key])) {
        return e($_SESSION['old_input'][$key]);
    }
    return e($default);
}

/**
 * Flash messages ($type: success | error | warning | info). Read once, then cleared.
 */
function set_flash($type, $message)
{
    $_SESSION['flash'][$type][] = $message;
}

function get_flash($type)
{
    if (isset($_SESSION['flash'][$type])) {
        $messages = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $messages;
    }
    return [];
}

/**
 * Validation helpers
 */
function is_required($value)
{
    return trim((string) $value) !== '';
}

function is_email($value)
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function is_saudi_mobile($value)
{
    return preg_match('/^(05)[0-9]{8}$/', $value) === 1;
}

function has_length($value, $min = 0, $max = INF)
{
    $length = mb_strlen(trim((string) $value), 'UTF-8');
    return $length >= $min && $length <= $max;
}

/**
 * Run a callback; on failure log the error and print a translated fallback
 * instead of crashing the whole page.
 */
function render_section(callable $callback)
{
    try {
        $callback();
    } catch (Throwable $e) {
        error_log('Render Section Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        echo '<div class="section-error" role="alert">' . e(t('common.section_error')) . '</div>';
    }
}

/**
 * Include a partial file inside render_section(), exposing $vars to it.
 * A broken partial is logged and replaced by a notice; the rest of the page still renders.
 */
function render_partial(string $file, array $vars = []): void
{
    render_section(function () use ($file, $vars) {
        extract($vars, EXTR_SKIP);
        require $file;
    });
}

/**
 * Cache-busted asset URL based on file modification time and global asset version.
 * Supports ?refresh=1 or ?dev=1 to immediately bust cache on demand.
 *
 * @param string $path Relative to /assets (e.g. 'css/base/main.css')
 */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    if (!defined('ASSETS_PATH') || !defined('ASSETS_URL')) {
        return $path;
    }
    $fullSystemPath = ASSETS_PATH . '/' . $path;
    $urlPath = ASSETS_URL . '/' . $path;

    if (file_exists($fullSystemPath)) {
        $mtime = filemtime($fullSystemPath);
        $prefix = defined('ASSET_VERSION') ? ASSET_VERSION . '.' : '';
        if (isset($_GET['refresh']) || isset($_GET['dev'])) {
            return $urlPath . '?v=' . time();
        }
        return $urlPath . '?v=' . $prefix . $mtime;
    }
    return $urlPath;
}

/**
 * Format a price in SAR (uses the new Saudi riyal sign U+20C1).
 *
 * @param float|string $amount
 */
function format_price($amount): string
{
    return number_format((float) $amount, 2) . ' ' . "\u{20C1}";
}

/**
 * Total quantity of items in the session cart (for the header badge).
 */
function get_cart_count(): int
{
    $count = 0;
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $count += (int) ($item['quantity'] ?? 1);
    }
    return $count;
}

/**
 * Return today's date and Unix epoch bounds in Asia/Riyadh timezone.
 *
 * @return array{date: string, start_unix: int, end_unix: int}
 */
function riyadh_today_bounds(): array
{
    $tz = new DateTimeZone('Asia/Riyadh');
    $start = new DateTimeImmutable('today 00:00:00', $tz);
    $end = $start->modify('+1 day');
    return [
        'date'       => $start->format('Y-m-d'),
        'start_unix' => $start->getTimestamp(),
        'end_unix'   => $end->getTimestamp(),
    ];
}

/**
 * Format a Unix epoch (from MySQL UNIX_TIMESTAMP()) or timestamp string once in Asia/Riyadh 24h format.
 * Avoids double timezone conversion regardless of MySQL session timezone.
 */
function format_riyadh_datetime($timestampOrUnix, string $format = 'Y-m-d H:i:s'): string
{
    if ($timestampOrUnix === null || $timestampOrUnix === '') {
        return '';
    }
    $riyadhTz = new DateTimeZone('Asia/Riyadh');
    if (is_int($timestampOrUnix) || (is_string($timestampOrUnix) && ctype_digit($timestampOrUnix))) {
        $dt = new DateTimeImmutable('@' . (int) $timestampOrUnix);
        return $dt->setTimezone($riyadhTz)->format($format);
    }
    try {
        $dt = new DateTimeImmutable((string) $timestampOrUnix, $riyadhTz);
        return $dt->setTimezone($riyadhTz)->format($format);
    } catch (Throwable $e) {
        return (string) $timestampOrUnix;
    }
}

/**
 * Ensure the unified rate_limits table exists.
 */
function ensure_rate_limits_table(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rate_limits (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            bucket VARCHAR(50) NOT NULL,
            rate_key VARCHAR(128) NOT NULL,
            hit_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_rl_lookup (bucket, rate_key, hit_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/**
 * Sliding-window rate limit check (per-IP + per-session) for public write endpoints.
 * Returns remaining wait seconds if throttled, or null if permitted.
 */
function check_endpoint_rate_limit(string $bucket, int $maxHits = 5, int $windowSeconds = 900, bool $includeSession = true): ?int
{
    try {
        $pdo = db();
        ensure_rate_limits_table($pdo);

        $keys = ['ip:' . get_client_ip()];
        if ($includeSession && session_status() === PHP_SESSION_ACTIVE && session_id() !== '') {
            $keys[] = 'sess:' . hash('sha256', session_id());
        }

        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $sql = "
            SELECT rate_key,
                   COUNT(*) AS cnt,
                   TIMESTAMPDIFF(SECOND, MAX(hit_at), NOW()) AS last_elapsed
            FROM rate_limits
            WHERE bucket = ?
              AND rate_key IN ($placeholders)
              AND hit_at >= (NOW() - INTERVAL ? SECOND)
            GROUP BY rate_key
        ";
        $params = array_merge([$bucket], $keys, [$windowSeconds]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $maxRemaining = null;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ((int)($row['cnt'] ?? 0) >= $maxHits) {
                $rem = max(1, $windowSeconds - (int)($row['last_elapsed'] ?? 0));
                $maxRemaining = ($maxRemaining === null) ? $rem : max($maxRemaining, $rem);
            }
        }
        return $maxRemaining;
    } catch (Throwable $e) {
        error_log("Rate limit check error ({$bucket}): " . $e->getMessage());
    }
    return null;
}

/**
 * Record an endpoint hit across IP and active session keys and prune stale rows.
 */
function record_endpoint_rate_limit(string $bucket, bool $includeSession = true): void
{
    try {
        $pdo = db();
        ensure_rate_limits_table($pdo);

        $keys = ['ip:' . get_client_ip()];
        if ($includeSession && session_status() === PHP_SESSION_ACTIVE && session_id() !== '') {
            $keys[] = 'sess:' . hash('sha256', session_id());
        }

        $stmt = $pdo->prepare("INSERT INTO rate_limits (bucket, rate_key, hit_at) VALUES (?, ?, NOW())");
        foreach ($keys as $k) {
            $stmt->execute([$bucket, $k]);
        }
        $pdo->exec("DELETE FROM rate_limits WHERE hit_at < (NOW() - INTERVAL 86400 SECOND)");
    } catch (Throwable $e) {
        error_log("Record rate limit error ({$bucket}): " . $e->getMessage());
    }
}

/**
 * Sliding-window rate limit check for public site feedback submissions.
 */
function check_feedback_rate_limit(int $maxSubmissions = 5, int $windowSeconds = 900): ?int
{
    return check_endpoint_rate_limit('feedback', $maxSubmissions, $windowSeconds, true);
}

/**
 * Record a feedback submission timestamp for IP/session rate limiting.
 */
function record_feedback_submission(): void
{
    record_endpoint_rate_limit('feedback', true);
}
