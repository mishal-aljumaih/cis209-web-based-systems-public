<?php
/**
 * Admin Exercise Plans - Prescribe Exercise Form Card
 */
?>
<!-- Assign Exercise Form Card -->
<div class="section-card" id="assignPlanCard" style="display: <?= ($selectedPatientId > 0) ? 'block' : 'none' ?>; background: var(--clr-white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--clr-border); margin-bottom: 24px; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h3 style="margin: 0; color: var(--clr-primary); font-size: 1.15rem;">
            <?= __('تخصيص تمرين في الخطة العلاجية للمريض', 'Assign Exercise to Patient Plan') ?>
        </h3>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="hide" data-target="assignPlanCard">
            &times; <?= __('إغلاق', 'Close') ?>
        </button>
    </div>

    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="assign_exercise">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 16px;">
            <!-- Select Patient -->
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem;"><?= __('المريض', 'Patient') ?> *</label>
                <select name="patient_id" required class="form-control" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border);">
                    <option value="" disabled <?= empty($selectedPatientId) ? 'selected' : '' ?>><?= __('اختر المريض...', 'Select patient...') ?></option>
                    <?php foreach ($patients as $pat): 
                        $pDisplayName = ($isAr ? ($pat['full_name_ar'] ?: $pat['username']) : ($pat['full_name_en'] ?: $pat['username'])) . ' (' . $pat['username'] . ')';
                    ?>
                        <option value="<?= (int)$pat['id'] ?>" <?= ($selectedPatientId == $pat['id']) ? 'selected' : '' ?>>
                            <?= e($pDisplayName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Select Therapist -->
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem;"><?= __('الأخصائي المشرف', 'Attending Therapist') ?></label>
                <?php if ($role === 'therapist' && $linkedTherapistId !== null && !empty($therapists)): ?>
                    <input type="hidden" name="therapist_id" value="<?= (int)$linkedTherapistId ?>">
                    <input type="text" readonly class="form-control" value="<?= e($isAr ? $therapists[0]['name_ar'] : $therapists[0]['name_en']) ?>" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border); background: var(--clr-surface);">
                <?php else: ?>
                    <select name="therapist_id" class="form-control" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border);">
                        <option value=""><?= __('بدون تحديد', 'Not specified') ?></option>
                        <?php foreach ($therapists as $th): ?>
                            <option value="<?= (int)$th['id'] ?>" <?= ($selectedTherapistId == $th['id']) ? 'selected' : '' ?>>
                                <?= e($isAr ? $th['name_ar'] : $th['name_en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <!-- Select Exercise from Library -->
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem;"><?= __('التمرين من المكتبة', 'Exercise from Library') ?> *</label>
                <select name="exercise_id" required class="form-control" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border);">
                    <option value="" disabled selected><?= __('اختر التمرين...', 'Select exercise...') ?></option>
                    <?php foreach ($exercises as $ex): ?>
                        <option value="<?= (int)$ex['id'] ?>">
                            <?= e($isAr ? $ex['title_ar'] : $ex['title_en']) ?> (<?= e(ucfirst($ex['difficulty_level'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Dosing / Reps / Sets -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 16px;">
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem;"><?= __('عدد المجموعات (Sets)', 'Sets') ?></label>
                <input type="number" name="sets" value="3" min="1" max="20" class="form-control" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border);">
            </div>
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem;"><?= __('التكرارات (Reps)', 'Reps') ?></label>
                <input type="number" name="reps" value="10" min="1" max="100" class="form-control" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border);">
            </div>
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem;"><?= __('التكرار اليومي (Frequency)', 'Frequency') ?></label>
                <input type="text" name="frequency" value="<?= $isAr ? 'مرتان يومياً' : 'Twice daily' ?>" class="form-control" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border);">
            </div>
        </div>

        <!-- Clinical Notes & Instructions -->
        <div style="margin-bottom: 16px;">
            <label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem;"><?= __('توجيهات الطبيب الخاصة بالتنفيذ', "Doctor's Clinical Instructions for Patient") ?></label>
            <textarea name="doctor_notes" rows="2" class="form-control" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--clr-border);" placeholder="<?= __('مثال: الحفاظ على استقامة الجذع والضغط بالقدمين، التوقف في حال الشعور بألم حاد...', 'e.g. Keep spine aligned, hold at top for 2 seconds, stop if sharp pain occurs...') ?>"></textarea>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 8px;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                <?= __('حفظ وإضافة للخطة العلاجية', 'Save & Add to Plan') ?>
            </button>
        </div>
    </form>
</div>
