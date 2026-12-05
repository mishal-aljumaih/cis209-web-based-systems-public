<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Patient Portal
 * Description: Previous Clinical Sessions & Doctor Notes view.
 *              Strictly scoped to the logged-in patient ($_SESSION['user_id']).
 *              Doctor notes are READ-ONLY for the patient.
 */

$currentTab = "sessions";
require_once __DIR__ . "/_layout_top.php";

// If a specific session is requested in URL, verify ownership strictly
$requestedSessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$singleSession = null;
if ($requestedSessionId > 0) {
    $singleStmt = $pdo->prepare("
        SELECT a.*,
               t.name_en AS therapist_name_en, t.name_ar AS therapist_name_ar,
               t.specialty_en AS therapist_spec_en, t.specialty_ar AS therapist_spec_ar,
               b.name_en AS branch_name_en, b.name_ar AS branch_name_ar,
               s.title_en AS service_name_en, s.title_ar AS service_name_ar,
               s.price_sar AS service_price
        FROM appointments a
        JOIN therapists t ON a.therapist_id = t.id
        JOIN branches b ON a.branch_id = b.id
        JOIN services s ON a.service_id = s.id
        WHERE a.id = ? AND a.patient_id = ?
    ");
    $singleStmt->execute([$requestedSessionId, $uid]);
    $singleSession = $singleStmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch all previous sessions for this patient (completed or checked-in)
$stmt = $pdo->prepare("
    SELECT a.*,
           t.name_en AS therapist_name_en, t.name_ar AS therapist_name_ar,
           t.specialty_en AS therapist_spec_en, t.specialty_ar AS therapist_spec_ar,
           b.name_en AS branch_name_en, b.name_ar AS branch_name_ar,
           s.title_en AS service_name_en, s.title_ar AS service_name_ar,
           s.price_sar AS service_price
    FROM appointments a
    JOIN therapists t ON a.therapist_id = t.id
    JOIN branches b ON a.branch_id = b.id
    JOIN services s ON a.service_id = s.id
    WHERE a.patient_id = ? AND a.status IN ('completed', 'checked_in')
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$uid]);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-panel active" id="tab-sessions" role="tabpanel">
    <div style="margin-bottom: 24px;">
        <h2 style="font-size: 1.4rem; color: var(--clr-primary); margin: 0 0 4px;">
            <?= e(t('sessions.title')) ?>
        </h2>
        <p style="color: var(--clr-dark); opacity: 0.7; font-size: 0.95rem; margin: 0;">
            <?= e(t('sessions.subtitle')) ?>
        </p>
    </div>

    <?php if ($requestedSessionId > 0 && !$singleSession): ?>
        <div style="background: var(--clr-surface); border: 1px solid var(--clr-border); border-radius: var(--radius-lg); padding: 16px; margin-bottom: 20px; color: var(--clr-danger); font-size: 0.9rem;">
            <?= e(t('error.403_text')) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($sessions)): ?>
        <div class="info-card" style="text-align: center; padding: 4rem 1.5rem;">
            <div style="width: 80px; height: 80px; margin: 0 auto 16px; border-radius: 50%; background: rgba(13, 148, 136, 0.1); display: flex; align-items: center; justify-content: center; color: var(--clr-primary);">
                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
            <h3 style="color: var(--clr-dark); margin: 0 0 8px; font-size: 1.25rem;">
                <?= e(t('sessions.empty_title')) ?>
            </h3>
            <p style="color: var(--clr-dark); opacity: 0.65; max-width: 460px; margin: 0 auto 20px; font-size: 0.95rem; line-height: 1.6;">
                <?= e(t('sessions.empty_desc')) ?>
            </p>
            <a href="<?= PUBLIC_URL ?>booking/" class="btn btn-primary" style="text-decoration: none; display: inline-block;">
                <?= e(t('sessions.book_new')) ?>
            </a>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <?php foreach ($sessions as $s): 
                $isTargeted = ($requestedSessionId > 0 && $s['id'] == $requestedSessionId);
                $therapistName = $isAr ? $s['therapist_name_ar'] : $s['therapist_name_en'];
                $therapistSpec = $isAr ? $s['therapist_spec_ar'] : $s['therapist_spec_en'];
                $branchName = $isAr ? $s['branch_name_ar'] : $s['branch_name_en'];
                $serviceName = $isAr ? $s['service_name_ar'] : $s['service_name_en'];
            ?>
                <article class="info-card gsap-card" id="session-card-<?= (int)$s['id'] ?>" style="<?= $isTargeted ? 'border: 2px solid var(--clr-primary); box-shadow: 0 0 0 3px rgba(13,148,136,0.15);' : '' ?>">
                    <!-- Session Header -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; border-bottom: 1px solid var(--clr-border); padding-bottom: 14px; margin-bottom: 14px;">
                        <div>
                            <span class="badge <?= $s['status'] === 'completed' ? 'badge-success' : 'badge-info' ?>" style="font-size: 0.75rem; margin-bottom: 6px; display: inline-block;">
                                <?= e($s['status'] === 'completed' ? t('sessions.status_completed') : t('sessions.status_checked_in')) ?>
                            </span>
                            <h3 style="margin: 0; color: var(--clr-primary); font-size: 1.2rem;">
                                <?= e($serviceName) ?>
                            </h3>
                            <div style="color: var(--clr-dark); opacity: 0.8; font-size: 0.9rem; margin-top: 4px;">
                                <strong><?= e($therapistName) ?></strong> &bull; <?= e($therapistSpec) ?> &bull; <?= e($branchName) ?>
                            </div>
                        </div>

                        <div style="text-align: <?= $isAr ? 'left' : 'right' ?>; font-size: 0.85rem; color: var(--clr-dark); opacity: 0.75;">
                            <div style="font-weight: 600;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="vertical-align: -2px;"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <?= e($s['appointment_date']) ?>
                            </div>
                            <div style="margin-top: 2px;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="vertical-align: -2px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <?= e(date('H:i', strtotime($s['appointment_time']))) ?>
                            </div>
                            <div style="font-family: monospace; font-size: 0.75rem; margin-top: 4px; color: var(--clr-text-muted);">
                                <?= e(t('sessions.ref')) ?> <?= e($s['booking_reference']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Patient's original complaint if noted -->
                    <?php if (!empty($s['patient_notes'])): ?>
                        <div style="background: rgba(0,0,0,0.02); border-radius: var(--radius-md); padding: 10px 14px; margin-bottom: 12px; font-size: 0.88rem; color: var(--clr-dark);">
                            <span style="font-weight: 600; opacity: 0.8;"><?= e(t('sessions.patient_notes')) ?></span>
                            <div style="margin-top: 4px; opacity: 0.85;"><?= nl2br(e($s['patient_notes'])) ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Doctor's Clinical Notes (Read-Only) -->
                    <div style="background: rgba(13, 148, 136, 0.05); border-inline-start: 4px solid var(--clr-primary); border-radius: 0 var(--radius-md) var(--radius-md) 0; padding: 14px 16px; margin-top: 10px;">
                        <div style="display: flex; align-items: center; gap: 8px; color: var(--clr-primary); font-weight: 700; font-size: 0.95rem; margin-bottom: 6px;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M4.5 12.5l3 3 8-8"/><circle cx="12" cy="12" r="10"/></svg>
                            <span><?= e(t('sessions.doctor_notes')) ?></span>
                        </div>
                        <?php if (!empty($s['doctor_notes'])): ?>
                            <div style="color: var(--clr-dark); font-size: 0.95rem; line-height: 1.7; white-space: pre-line;">
                                <?= e($s['doctor_notes']) ?>
                            </div>
                        <?php else: ?>
                            <div style="color: var(--clr-text-muted); font-size: 0.88rem; font-style: italic;">
                                <?= e(t('sessions.no_notes')) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Footer Action -->
                    <div style="display: flex; justify-content: flex-end; margin-top: 14px;">
                        <a href="<?= PUBLIC_URL ?>booking/?branch_id=<?= (int)$s['branch_id'] ?>&service_id=<?= (int)$s['service_id'] ?>&therapist_id=<?= (int)$s['therapist_id'] ?>" class="btn btn-outline-primary btn-sm" style="text-decoration: none;">
                            <?= e(t('sessions.book_new')) ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . "/_layout_bottom.php"; ?>
