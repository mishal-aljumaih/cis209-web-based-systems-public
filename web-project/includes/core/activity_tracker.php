<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Application Core / User Journey & Booking Drop-Off Telemetry
 * Description: Tracks signed-in user logins, product page entries, cart/checkout events,
 *              and appointment booking funnel progress & abandonment before completion.
 */

declare(strict_types=1);

/**
 * Ensure user_activity_logs and user_booking_funnels tables exist.
 */
function ensure_user_tracking_tables(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_activity_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            username VARCHAR(50) NOT NULL,
            user_role VARCHAR(30) NOT NULL,
            session_hash CHAR(64) NOT NULL,
            event_type VARCHAR(40) NOT NULL,
            target_id INT UNSIGNED DEFAULT NULL,
            target_label VARCHAR(160) DEFAULT NULL,
            page_path VARCHAR(180) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ual_user_time (user_id, created_at),
            INDEX idx_ual_event_time (event_type, created_at),
            INDEX idx_ual_session (session_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_booking_funnels (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            funnel_token CHAR(32) NOT NULL UNIQUE,
            user_id INT UNSIGNED NOT NULL,
            username VARCHAR(50) NOT NULL,
            current_step TINYINT UNSIGNED NOT NULL DEFAULT 1,
            highest_step TINYINT UNSIGNED NOT NULL DEFAULT 1,
            last_step_label VARCHAR(80) NOT NULL,
            branch_id INT UNSIGNED DEFAULT NULL,
            service_id INT UNSIGNED DEFAULT NULL,
            therapist_id INT UNSIGNED DEFAULT NULL,
            selected_date DATE DEFAULT NULL,
            selected_time VARCHAR(20) DEFAULT NULL,
            status ENUM('in_progress', 'stopped', 'completed') NOT NULL DEFAULT 'in_progress',
            stop_reason VARCHAR(180) DEFAULT NULL,
            appointment_ref VARCHAR(40) DEFAULT NULL,
            ip_address VARCHAR(45) NOT NULL,
            started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            completed_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_ubf_user_status (user_id, status, updated_at),
            INDEX idx_ubf_status_updated (status, updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $ensured = true;
}

/**
 * Stable privacy-safe session fingerprint (never exposes raw session cookie).
 */
function tracking_session_hash(): string
{
    $sid = (session_status() === PHP_SESSION_ACTIVE && session_id() !== '') ? session_id() : 'cli';
    return hash('sha256', $sid);
}

/**
 * Normalize the current request path for telemetry display (max 180 chars).
 */
function tracking_current_path(?string $override = null): string
{
    $raw = $override !== null ? $override : (string)($_SERVER['REQUEST_URI'] ?? '/');
    $raw = str_replace(["\r", "\n"], '', trim($raw));
    if ($raw === '') {
        $raw = '/';
    }
    if (mb_strlen($raw, 'UTF-8') > 180) {
        return mb_substr($raw, 0, 177, 'UTF-8') . '...';
    }
    return $raw;
}

/**
 * Map numeric booking step to human-readable label.
 */
function booking_funnel_step_label(int $step): string
{
    return match ($step) {
        1 => 'Step 1: Branch & Service',
        2 => 'Step 2: Therapist',
        3 => 'Step 3: Date & Time',
        4 => 'Step 4: Patient Details',
        5 => 'Step 5: Review & Payment',
        default => 'Step ' . $step,
    };
}

/**
 * Record a signed-in user milestone event (sign_in, product_view, store_browse, cart_add, etc.).
 */
function track_user_activity(
    string $eventType,
    ?int $targetId = null,
    ?string $targetLabel = null,
    ?string $pagePath = null
): void {
    $uid = current_user_id();
    if ($uid === null) {
        return;
    }

    // Deduplicate passive view events within 30s in the same session to avoid F5 flooding
    if (in_array($eventType, ['product_view', 'store_browse'], true) && session_status() === PHP_SESSION_ACTIVE) {
        $dedupeKey = $eventType . ':' . (string)($targetId ?? 0);
        $now = time();
        $lastSeen = (int)($_SESSION['_ual_dedupe'][$dedupeKey] ?? 0);
        if ($now - $lastSeen < 30) {
            return;
        }
        $_SESSION['_ual_dedupe'][$dedupeKey] = $now;
    }

    try {
        $pdo = db();
        ensure_user_tracking_tables($pdo);

        $label = $targetLabel !== null ? trim($targetLabel) : null;
        if ($label !== null && mb_strlen($label, 'UTF-8') > 160) {
            $label = mb_substr($label, 0, 157, 'UTF-8') . '...';
        }

        $stmt = $pdo->prepare("
            INSERT INTO user_activity_logs
                (user_id, username, user_role, session_hash, event_type, target_id, target_label, page_path, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $uid,
            get_username() ?: ('user_' . $uid),
            current_role() ?? 'patient',
            tracking_session_hash(),
            $eventType,
            $targetId,
            $label,
            tracking_current_path($pagePath),
            get_client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('User activity tracking error: ' . $e->getMessage());
    }
}

/**
 * Track signed-in user progress through the 5-step appointment booking wizard.
 */
function track_booking_funnel_step(int $step, array &$booking): void
{
    $uid = current_user_id();
    if ($uid === null) {
        return;
    }

    try {
        $pdo = db();
        ensure_user_tracking_tables($pdo);

        if (empty($booking['funnel_token']) || !is_string($booking['funnel_token'])) {
            $booking['funnel_token'] = bin2hex(random_bytes(16));
        }
        $token = $booking['funnel_token'];
        $stepLabel = booking_funnel_step_label($step);

        $branchId = !empty($booking['branch_id']) ? (int)$booking['branch_id'] : null;
        $serviceId = !empty($booking['service_id']) ? (int)$booking['service_id'] : null;
        $therapistId = !empty($booking['therapist_id']) ? (int)$booking['therapist_id'] : null;
        $selDate = (!empty($booking['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$booking['date']))
            ? (string)$booking['date']
            : null;
        $selTime = !empty($booking['time']) ? substr(trim((string)$booking['time']), 0, 20) : null;

        $stmt = $pdo->prepare("
            INSERT INTO user_booking_funnels
                (funnel_token, user_id, username, current_step, highest_step, last_step_label,
                 branch_id, service_id, therapist_id, selected_date, selected_time, status, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'in_progress', ?)
            ON DUPLICATE KEY UPDATE
                current_step = VALUES(current_step),
                highest_step = GREATEST(highest_step, VALUES(highest_step)),
                last_step_label = VALUES(last_step_label),
                branch_id = COALESCE(VALUES(branch_id), branch_id),
                service_id = COALESCE(VALUES(service_id), service_id),
                therapist_id = COALESCE(VALUES(therapist_id), therapist_id),
                selected_date = COALESCE(VALUES(selected_date), selected_date),
                selected_time = COALESCE(VALUES(selected_time), selected_time),
                status = IF(status = 'completed', 'completed', 'in_progress'),
                stop_reason = IF(status = 'completed', stop_reason, NULL)
        ");
        $stmt->execute([
            $token,
            $uid,
            get_username() ?: ('user_' . $uid),
            $step,
            $step,
            $stepLabel,
            $branchId,
            $serviceId,
            $therapistId,
            $selDate,
            $selTime,
            get_client_ip(),
        ]);

        $trackKey = '_ubf_step_' . $token;
        $prevLoggedStep = (int)($_SESSION[$trackKey] ?? 0);
        if ($step > $prevLoggedStep) {
            $_SESSION[$trackKey] = $step;
            track_user_activity('booking_step_' . $step, $step, $stepLabel);
        }
    } catch (Throwable $e) {
        error_log('Booking funnel step tracking error: ' . $e->getMessage());
    }
}

/**
 * Detect when a signed-in user abandons/leaves an unfinished booking flow for another page.
 */
function detect_booking_dropoff_if_left(?string $destinationPath = null, ?string $customReason = null): void
{
    $uid = current_user_id();
    if ($uid === null || empty($_SESSION['booking']['funnel_token'])) {
        return;
    }

    $path = tracking_current_path($destinationPath);
    if ($customReason === null) {
        $lowerPath = strtolower($path);
        // Do not mark dropped off while still inside booking, login redirect, or chat API
        if (
            str_contains($lowerPath, '/booking/')
            || str_contains($lowerPath, '/auth/login')
            || str_contains($lowerPath, '/chat/')
            || str_contains($lowerPath, 'ajax_booked_slots')
        ) {
            return;
        }
    }

    $token = (string)$_SESSION['booking']['funnel_token'];
    $reason = $customReason ?? ('Left booking for: ' . $path);
    if (mb_strlen($reason, 'UTF-8') > 180) {
        $reason = mb_substr($reason, 0, 177, 'UTF-8') . '...';
    }

    try {
        $pdo = db();
        ensure_user_tracking_tables($pdo);

        $sel = $pdo->prepare("SELECT highest_step, last_step_label FROM user_booking_funnels WHERE funnel_token = ? AND status = 'in_progress' LIMIT 1");
        $sel->execute([$token]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $upd = $pdo->prepare("UPDATE user_booking_funnels SET status = 'stopped', stop_reason = ? WHERE funnel_token = ? AND status = 'in_progress'");
            $upd->execute([$reason, $token]);

            track_user_activity(
                'booking_stopped',
                (int)$row['highest_step'],
                $row['last_step_label'] . ' (' . $reason . ')',
                $path
            );
        }

        unset($_SESSION['booking']['funnel_token'], $_SESSION['_ubf_step_' . $token]);
    } catch (Throwable $e) {
        error_log('Booking drop-off detection error: ' . $e->getMessage());
    }
}

/**
 * Mark a signed-in user's active booking funnel as completed once appointment is created.
 */
function track_booking_funnel_completed(string $funnelToken, string $appointmentRef, int $appointmentId): void
{
    if (current_user_id() === null) {
        return;
    }

    try {
        $pdo = db();
        ensure_user_tracking_tables($pdo);

        if ($funnelToken !== '') {
            $upd = $pdo->prepare("
                UPDATE user_booking_funnels
                SET status = 'completed',
                    appointment_ref = ?,
                    stop_reason = NULL,
                    completed_at = NOW()
                WHERE funnel_token = ?
            ");
            $upd->execute([$appointmentRef, $funnelToken]);
            unset($_SESSION['_ubf_step_' . $funnelToken]);
        }

        track_user_activity('booking_completed', $appointmentId, $appointmentRef);
    } catch (Throwable $e) {
        error_log('Booking funnel completion tracking error: ' . $e->getMessage());
    }
}
