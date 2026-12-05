<?php
/**
 * Security Headers
 * Adds HTTP headers for security hardening. Loaded by includes/bootstrap.php
 * before any output. CDN hosts below are the only third-party origins the site uses.
 */

require_once __DIR__ . '/helpers.php';

/**
 * Per-request CSP nonce. Put it on every inline script/style block:
 *   <script nonce="<?= csp_nonce() ?>"> ... </script>
 */
function csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(16));
    }
    return $nonce;
}

if (headers_sent()) {
    return;
}

$cspCdnScripts = 'https://cdn.jsdelivr.net https://unpkg.com';
$cspCdnStyles  = 'https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com';

// Inline <script>/<style> blocks need the nonce; inline event handlers are not allowed at all
// (use data-action / data-change, see assets/js/events.js). The only remaining 'unsafe-inline'
// is style-src-attr, because pages still use style="..." attributes.
// 'wasm-unsafe-eval' is required by the dotlottie web component.
$nonce = csp_nonce();
header(
    "Content-Security-Policy: "
    . "default-src 'self'; "
    . "script-src 'self' 'nonce-{$nonce}' 'wasm-unsafe-eval' {$cspCdnScripts}; "
    . "script-src-attr 'none'; "
    . "style-src 'self' 'nonce-{$nonce}' {$cspCdnStyles}; "
    . "style-src-attr 'unsafe-inline'; "
    . "font-src 'self' data: https://fonts.gstatic.com; "
    . "img-src 'self' data: blob: https:; "
    . "media-src 'self' https:; "
    . "connect-src 'self' https://lottie.host https://cdn.jsdelivr.net https://unpkg.com; "
    . "frame-src https://www.google.com https://maps.google.com https://www.youtube.com https://player.vimeo.com; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
);

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header('X-Permitted-Cross-Domain-Policies: none');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cache-Control: no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// HSTS is only valid over HTTPS; sending it over plain HTTP is ignored by browsers.
// is_https() properly checks native HTTPS and trusted Cloudflare reverse proxy headers.
if (is_https()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
