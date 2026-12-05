<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Patient Portal
 * Description: Personalized Exercise Plan view.
 *              Displays exercises prescribed by the physical therapist specifically
 *              for the logged-in patient ($_SESSION['user_id']), with sets, reps, frequency,
 *              and doctor's execution instructions. Links to the exercise library.
 */

$currentTab = "exercises";
require_once __DIR__ . "/_layout_top.php";

// If a specific exercise plan item is requested in URL, verify ownership strictly
$requestedPlanId = isset($_GET['plan_id']) ? (int)$_GET['plan_id'] : 0;
$singlePlan = null;
if ($requestedPlanId > 0) {
    $singleStmt = $pdo->prepare("
        SELECT pep.*,
               e.title_ar, e.title_en, e.thumbnail_image, e.muscle_target_ar, e.muscle_target_en,
               e.difficulty_level, e.default_sets, e.default_reps,
               t.name_ar AS therapist_name_ar, t.name_en AS therapist_name_en
        FROM patient_exercise_plans pep
        JOIN exercises e ON pep.exercise_id = e.id
        LEFT JOIN therapists t ON pep.therapist_id = t.id
        WHERE pep.id = ? AND pep.patient_id = ?
    ");
    $singleStmt->execute([$requestedPlanId, $uid]);
    $singlePlan = $singleStmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch all prescribed exercises for the logged-in patient
$stmt = $pdo->prepare("
    SELECT pep.*,
           e.title_ar, e.title_en, e.thumbnail_image, e.muscle_target_ar, e.muscle_target_en,
           e.difficulty_level, e.default_sets, e.default_reps,
           t.name_ar AS therapist_name_ar, t.name_en AS therapist_name_en
    FROM patient_exercise_plans pep
    JOIN exercises e ON pep.exercise_id = e.id
    LEFT JOIN therapists t ON pep.therapist_id = t.id
    WHERE pep.patient_id = ?
    ORDER BY pep.status ASC, pep.assigned_date DESC
");
$stmt->execute([$uid]);
$plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-panel active" id="tab-exercises" role="tabpanel">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
        <div>
            <h2 style="font-size: 1.4rem; color: var(--clr-primary); margin: 0 0 4px;">
                <?= e(t('plan.title')) ?>
            </h2>
            <p style="color: var(--clr-dark); opacity: 0.7; font-size: 0.95rem; margin: 0;">
                <?= e(t('plan.subtitle')) ?>
            </p>
        </div>
        <a href="<?= PUBLIC_URL ?>exercises/" class="btn btn-outline-primary btn-sm" style="text-decoration: none;">
            <?= e(t('plan.browse_library')) ?> &rarr;
        </a>
    </div>

    <?php if ($requestedPlanId > 0 && !$singlePlan): ?>
        <div style="background: var(--clr-surface); border: 1px solid var(--clr-border); border-radius: var(--radius-lg); padding: 16px; margin-bottom: 20px; color: var(--clr-danger); font-size: 0.9rem;">
            <?= e(t('error.403_text')) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($plans)): ?>
        <div class="info-card" style="text-align: center; padding: 4rem 1.5rem;">
            <div style="width: 80px; height: 80px; margin: 0 auto 16px; border-radius: 50%; background: rgba(5, 191, 219, 0.1); display: flex; align-items: center; justify-content: center; color: var(--clr-accent);">
                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
            </div>
            <h3 style="color: var(--clr-dark); margin: 0 0 8px; font-size: 1.25rem;">
                <?= e(t('plan.empty_title')) ?>
            </h3>
            <p style="color: var(--clr-dark); opacity: 0.65; max-width: 480px; margin: 0 auto 20px; font-size: 0.95rem; line-height: 1.6;">
                <?= e(t('plan.empty_desc')) ?>
            </p>
            <a href="<?= PUBLIC_URL ?>exercises/" class="btn btn-primary" style="text-decoration: none; display: inline-block;">
                <?= e(t('plan.browse_library')) ?>
            </a>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
            <?php foreach ($plans as $p):
                $isTargeted = ($requestedPlanId > 0 && $p['id'] == $requestedPlanId);
                $title = $isAr ? $p['title_ar'] : $p['title_en'];
                $muscle = $isAr ? $p['muscle_target_ar'] : $p['muscle_target_en'];
                $therapist = $isAr ? ($p['therapist_name_ar'] ?? 'أخصائي العيادة') : ($p['therapist_name_en'] ?? 'Clinic Therapist');
                
                $thumbFile = $p['thumbnail_image'] ?? '';
                $thumbSrc = ($thumbFile !== '')
                    ? (strpos($thumbFile, 'http') === 0 ? $thumbFile : ASSETS_URL . '/images/exercises/' . $thumbFile)
                    : 'https://via.placeholder.com/400x220?text=Exercise';

                $statusLabel = [
                    'active' => t('plan.status_active'),
                    'completed' => t('plan.status_completed'),
                    'paused' => t('plan.status_paused'),
                ][$p['status']] ?? $p['status'];

                $statusBadgeClass = [
                    'active' => 'badge-success',
                    'completed' => 'badge-primary',
                    'paused' => 'badge-warning',
                ][$p['status']] ?? 'badge-secondary';
            ?>
                <article class="info-card gsap-card" id="plan-card-<?= (int)$p['id'] ?>" style="display: flex; flex-direction: column; padding: 0; overflow: hidden; <?= $isTargeted ? 'border: 2px solid var(--clr-primary); box-shadow: 0 0 0 3px rgba(13,148,136,0.15);' : '' ?>">
                    <!-- Card Media Header -->
                    <div style="position: relative; aspect-ratio: 16/9; background: var(--clr-dark); overflow: hidden;">
                        <img src="<?= e($thumbSrc) ?>" alt="<?= e($title) ?>" style="width: 100%; height: 100%; object-fit: cover;" data-fallback-src="https://via.placeholder.com/400x220?text=Exercise">
                        <span class="badge <?= $statusBadgeClass ?>" style="position: absolute; top: 12px; inset-inline-end: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.25);">
                            <?= e($statusLabel) ?>
                        </span>
                        <span class="badge badge-dark" style="position: absolute; bottom: 12px; inset-inline-start: 12px; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); font-size: 0.72rem;">
                            <?= e(t('plan.difficulty')) ?> <?= e(ucfirst($p['difficulty_level'])) ?>
                        </span>
                    </div>

                    <div style="padding: 18px; display: flex; flex-direction: column; flex-grow: 1;">
                        <h3 style="margin: 0 0 6px; font-size: 1.15rem; color: var(--clr-primary);">
                            <?= e($title) ?>
                        </h3>
                        <div style="font-size: 0.85rem; color: var(--clr-dark); opacity: 0.75; margin-bottom: 14px;">
                            <strong><?= e($muscle) ?></strong>
                        </div>

                        <!-- Prescribed Dosing Metrics -->
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; background: rgba(13, 148, 136, 0.06); border-radius: var(--radius-md); padding: 12px; text-align: center; margin-bottom: 14px;">
                            <div>
                                <div style="font-size: 1.25rem; font-weight: 700; color: var(--clr-primary);"><?= (int)$p['sets'] ?></div>
                                <div style="font-size: 0.72rem; color: var(--clr-dark); opacity: 0.7;"><?= e(t('plan.sets')) ?></div>
                            </div>
                            <div style="border-inline: 1px solid var(--clr-border);">
                                <div style="font-size: 1.25rem; font-weight: 700; color: var(--clr-accent);"><?= (int)$p['reps'] ?></div>
                                <div style="font-size: 0.72rem; color: var(--clr-dark); opacity: 0.7;"><?= e(t('plan.reps')) ?></div>
                            </div>
                            <div>
                                <div style="font-size: 0.85rem; font-weight: 700; color: var(--clr-dark); line-height: 1.4; padding-top: 3px;"><?= e($p['frequency']) ?></div>
                                <div style="font-size: 0.72rem; color: var(--clr-dark); opacity: 0.7;"><?= e(t('plan.frequency')) ?></div>
                            </div>
                        </div>

                        <!-- Doctor's Instructions -->
                        <?php if (!empty($p['doctor_notes'])): ?>
                            <div style="background: rgba(0,0,0,0.02); border-inline-start: 3px solid var(--clr-accent); padding: 10px 12px; border-radius: 0 var(--radius-sm) var(--radius-sm) 0; margin-bottom: 14px; font-size: 0.88rem; color: var(--clr-dark);">
                                <div style="font-weight: 600; font-size: 0.8rem; color: var(--clr-accent); margin-bottom: 4px;">
                                    <?= e(t('plan.instructions')) ?>
                                </div>
                                <div style="line-height: 1.55; opacity: 0.9; white-space: pre-line;">
                                    <?= e($p['doctor_notes']) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Metadata Info -->
                        <div style="margin-top: auto; padding-top: 10px; border-top: 1px solid var(--clr-border); font-size: 0.78rem; color: var(--clr-text-muted); display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                            <span><?= e(t('plan.prescribed_by')) ?> <strong><?= e($therapist) ?></strong></span>
                            <span><?= e($p['assigned_date']) ?></span>
                        </div>

                        <!-- 1-Click Action to Library -->
                        <a href="<?= PUBLIC_URL ?>exercises/exercise_detail?id=<?= (int)$p['exercise_id'] ?>" class="btn btn-primary" style="width: 100%; justify-content: center; text-decoration: none;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                            <?= e(t('plan.watch_video')) ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . "/_layout_bottom.php"; ?>
