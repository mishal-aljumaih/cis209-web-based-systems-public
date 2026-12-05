<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Business Logic / Services
 * Description: Transactional appointment booking confirmation & slot conflict validation.
 */

if (defined('BOOKING_SERVICE_LOADED')) {
    return;
}
define('BOOKING_SERVICE_LOADED', true);

const ALLOWED_BOOKING_PAYMENT_METHODS = [
    'cash_on_arrival',
    'mada_online',
    'apple_pay',
    'insurance',
];

function is_valid_booking_payment_method(string $method): bool
{
    return in_array($method, ALLOWED_BOOKING_PAYMENT_METHODS, true);
}

/**
 * Confirm and persist an appointment inside a database transaction.
 *
 * @throws InvalidArgumentException on invalid payment method or missing booking fields
 * @throws RuntimeException with code 'BOOKING_SLOT_CONFLICT' when the slot is already taken
 * @throws Throwable on database errors
 * @return array{appointment_id: int, booking_reference: string, barcode_token: string}
 */
function confirm_appointment_booking(PDO $pdo, int $patientId, array $booking, string $paymentMethod): array
{
    if (!is_valid_booking_payment_method($paymentMethod)) {
        throw new InvalidArgumentException('INVALID_PAYMENT_METHOD');
    }

    $therapistId = (int)($booking['therapist_id'] ?? 0);
    $branchId    = (int)($booking['branch_id'] ?? 0);
    $serviceId   = (int)($booking['service_id'] ?? 0);
    $date        = (string)($booking['date'] ?? '');
    $time        = (string)($booking['time'] ?? '');

    if ($patientId <= 0 || $therapistId <= 0 || $branchId <= 0 || $serviceId <= 0 || $date === '' || $time === '') {
        throw new InvalidArgumentException('INCOMPLETE_BOOKING_DATA');
    }

    $ref = BOOKING_REF_PREFIX . '-' . BOOKING_REF_YEAR . '-' . strtoupper(bin2hex(random_bytes(2)));
    $barcodeToken = hash('sha256', uniqid($ref, true));
    $patientNotes = !empty($booking['patient_notes']) ? (string)$booking['patient_notes'] : null;

    $startedTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTx = true;
    }

    try {
        // Lock matching active slot rows to prevent concurrent double-booking
        $conflictStmt = $pdo->prepare("
            SELECT id
            FROM appointments
            WHERE therapist_id = ?
              AND appointment_date = ?
              AND appointment_time = ?
              AND status != 'cancelled'
            LIMIT 1
            FOR UPDATE
        ");
        $conflictStmt->execute([$therapistId, $date, $time]);
        if ($conflictStmt->fetchColumn() !== false) {
            throw new RuntimeException('BOOKING_SLOT_CONFLICT');
        }

        $stmt = $pdo->prepare("
            INSERT INTO appointments (
                booking_reference, patient_id, therapist_id, branch_id, service_id,
                appointment_date, appointment_time, payment_method, barcode_token, patient_notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $ref,
            $patientId,
            $therapistId,
            $branchId,
            $serviceId,
            $date,
            $time,
            $paymentMethod,
            $barcodeToken,
            $patientNotes,
        ]);

        $apptId = (int)$pdo->lastInsertId();

        if ($startedTx) {
            $pdo->commit();
        }

        return [
            'appointment_id'    => $apptId,
            'booking_reference' => $ref,
            'barcode_token'     => $barcodeToken,
        ];
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
