<?php
$currentTab = "appointments";
require_once __DIR__ . "/_layout_top.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_appointment' && !empty($_POST['id'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ? AND status IN ('pending', 'confirmed')");
        $stmt->execute([(int)$_POST['id'], $uid]);
        if ($stmt->rowCount() > 0) {
            $successMsg = __('تم إلغاء الموعد بنجاح.', 'Appointment cancelled successfully.');
        } else {
            $errorMsg = __('لا يمكن إلغاء هذا الموعد.', 'Cannot cancel this appointment.');
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'rate_therapist') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errorMsg = __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.');
    } else {
        $therapistId = filter_input(INPUT_POST, 'therapist_id', FILTER_VALIDATE_INT);
        $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
        $comment = trim((string)($_POST['comment'] ?? ''));

        if (!$therapistId || !$rating || $rating < 1 || $rating > 5) {
            $errorMsg = __('يرجى اختيار تقييم من 1 إلى 5 نجوم.', 'Please select a rating from 1 to 5 stars.');
        } else {
            $stmtRate = $pdo->prepare("
                INSERT INTO therapist_ratings (therapist_id, user_id, is_registered, rating, comment)
                VALUES (?, ?, 1, ?, ?)
            ");
            $stmtRate->execute([
                $therapistId,
                $uid,
                $rating,
                $comment !== '' ? mb_substr($comment, 0, 500, 'UTF-8') : null
            ]);
            $successMsg = __('شكراً لتقييمك الأخصائي!', 'Thank you for rating your therapist!');
        }
    }
}

$stmt = $pdo->prepare("
    SELECT a.*,
           t.name_en AS therapist_name_en, t.name_ar AS therapist_name_ar,
           b.name_en AS branch_name_en, b.name_ar AS branch_name_ar,
           s.title_en AS service_name_en, s.title_ar AS service_name_ar,
           s.price_sar AS service_price
    FROM appointments a
    JOIN therapists t ON a.therapist_id = t.id
    JOIN branches b ON a.branch_id = b.id
    JOIN services s ON a.service_id = s.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC
");
$stmt->execute([$uid]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

    <div class="tab-panel" id="tab-appointments" role="tabpanel">
        <?php if (empty($appointments)): ?>
            <div class="info-card" style="text-align: center; padding: 4rem;">
                <dotlottie-wc src="https://lottie.host/2c6fa8fc-85a7-4e2d-8da6-c79abb3ce439/z4oSaPOKH0.lottie" style="width: 200px; height: 200px; margin: 0 auto;" autoplay loop></dotlottie-wc>
                <h3 style="margin-top: var(--space-md); color: var(--clr-dark);"><?= __('لا توجد مواعيد بعد', 'No appointments yet') ?></h3>
                <p style="color: var(--clr-dark); opacity: 0.6;"><?= __('احجز أول موعد لك الآن!', 'Book your first appointment now!') ?></p>
                <a href="<?= PUBLIC_URL ?>booking/" class="btn btn-primary" style="margin-top: var(--space-md); display: inline-block; text-decoration: none;">
                    <?= __('احجز موعد', 'Book Appointment') ?>
                </a>
            </div>
        <?php else: ?>
            <div class="timeline">
                <?php foreach ($appointments as $idx => $a):
                    $statusLabels = [
                        'pending' => __('قيد الانتظار', 'Pending'),
                        'confirmed' => __('مؤكد', 'Confirmed'),
                        'checked_in' => __('تم الحضور', 'Checked-in'),
                        'completed' => __('مكتمل', 'Completed'),
                        'cancelled' => __('ملغى', 'Cancelled')
                    ];
                    $statusColors = [
                        'pending' => 'badge-warning', 'confirmed' => 'badge-primary',
                        'checked_in' => 'badge-info', 'completed' => 'badge-success', 'cancelled' => 'badge-danger'
                    ];
                ?>
                <div class="timeline-item gsap-timeline" style="--i: <?= $idx ?>;">
                    <div class="timeline-dot dot-<?= $a['status'] ?>"></div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: var(--space-sm);">
                        <div>
                            <strong style="color: var(--clr-primary); font-size: 1.05rem;">
                                <?= e($isAr ? $a['service_name_ar'] : $a['service_name_en']) ?>
                            </strong>
                            <p style="margin: 4px 0; color: var(--clr-dark); opacity: 0.8; font-size: 0.9rem;">
                                <?= e($isAr ? $a['therapist_name_ar'] : $a['therapist_name_en']) ?> — <?= e($isAr ? $a['branch_name_ar'] : $a['branch_name_en']) ?>
                            </p>
                        </div>
                        <span class="badge <?= $statusColors[$a['status']] ?? 'badge-secondary' ?>">
                            <?= $statusLabels[$a['status']] ?? e($a['status']) ?>
                        </span>
                    </div>
                    <div style="display: flex; gap: var(--space-lg); margin-top: var(--space-sm); font-size: 0.85rem; color: var(--clr-dark); opacity: 0.7;">
                        <span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="vertical-align: -2px;"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <?= e($a['appointment_date']) ?>
                        </span>
                        <span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="vertical-align: -2px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <?= e(date('H:i', strtotime($a['appointment_time']))) ?>
                        </span>
                        <span><?= number_format($a['service_price'], 2) ?> SAR</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px; flex-wrap: wrap; gap: 8px;">
                        <?php if (in_array($a['status'], ['pending','confirmed']) && $a['barcode_token']): ?>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <div class="barcode-box" title="<?= __('انقر للنسخ', 'Click to copy') ?>" data-action="copyText" data-text="<?= e($a['booking_reference']) ?>" data-done="<?= e(__('✓ تم النسخ', '✓ Copied')) ?>">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                                    <?= e($a['booking_reference']) ?>
                                </div>
                                <a href="<?= PUBLIC_URL ?>booking/booking_confirmation?ref=<?= urlencode($a['booking_reference']) ?>" class="btn btn-outline-primary btn-sm" style="padding: 4px 10px; font-size: 0.78rem; min-height: auto; text-decoration: none;">
                                    <?= __('بطاقة الدخول QR', 'QR Check-in Pass') ?>
                                </a>
                            </div>
                        <?php else: ?>
                            <span style="font-size: 0.8rem; color: var(--clr-text-muted); font-family: monospace;"><?= e($a['booking_reference']) ?></span>
                        <?php endif; ?>

                        <div style="display: flex; align-items: center; gap: 8px;">
                            <a href="<?= PUBLIC_URL ?>booking/?branch_id=<?= (int)$a['branch_id'] ?>&service_id=<?= (int)$a['service_id'] ?>&therapist_id=<?= (int)$a['therapist_id'] ?>" class="btn btn-outline-primary btn-sm" style="padding: 4px 10px; font-size: 0.78rem; min-height: auto; text-decoration: none;">
                                <?= __('حجز مماثل', 'Book Again') ?>
                            </a>
                            <?php if (in_array($a['status'], ['pending', 'confirmed'])): ?>
                                <form method="POST" style="margin: 0;" data-confirm="<?= e(__('هل أنت متأكد من إلغاء الموعد؟', 'Are you sure you want to cancel this appointment?')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="cancel_appointment">
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color: var(--clr-danger); border-color: var(--clr-danger); padding: 4px 10px; font-size: 0.8rem; min-height: auto;"><?= __('إلغاء الموعد', 'Cancel') ?></button>
                                </form>
                            <?php elseif ($a['status'] === 'completed'): ?>
                                <details style="display: inline-block;">
                                    <summary class="btn btn-outline-primary btn-sm" style="padding: 4px 10px; font-size: 0.78rem; min-height: auto; cursor: pointer; list-style: none;">
                                        &#9733; <?= __('قيّم الأخصائي', 'Rate Therapist') ?>
                                    </summary>
                                    <form method="POST" style="margin-top: 8px; display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="rate_therapist">
                                        <input type="hidden" name="therapist_id" value="<?= (int)$a['therapist_id'] ?>">
                                        <select name="rating" required style="padding: 4px 8px; border: 1px solid var(--clr-border); border-radius: 6px; font-size: 0.82rem;">
                                            <option value="">1–5</option>
                                            <option value="5">5 &#9733;</option>
                                            <option value="4">4 &#9733;</option>
                                            <option value="3">3 &#9733;</option>
                                            <option value="2">2 &#9733;</option>
                                            <option value="1">1 &#9733;</option>
                                        </select>
                                        <input type="text" name="comment" maxlength="500" placeholder="<?= e(__('ملاحظة (اختياري)', 'Note (optional)')) ?>" style="padding: 4px 8px; border: 1px solid var(--clr-border); border-radius: 6px; font-size: 0.82rem;">
                                        <button type="submit" class="btn btn-primary btn-sm" style="padding: 4px 10px; font-size: 0.78rem; min-height: auto;"><?= __('إرسال', 'Send') ?></button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
