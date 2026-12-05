<?php
/**
 * Admin Exercise Plans - Prescribed Plans Table Card
 */
?>
<!-- Plans Table -->
<div class="section-card" style="background: var(--clr-white); border-radius: var(--radius-lg); border: 1px solid var(--clr-border); overflow: hidden; box-shadow: var(--shadow-sm);">
    <div style="padding: 16px 20px; border-bottom: 1px solid var(--clr-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <h3 style="margin: 0; font-size: 1.1rem; color: var(--clr-dark);">
            <?= __('قائمة التمارين المخصصة للمرضى', 'Prescribed Exercise Plans') ?>
            <span class="badge badge-info" style="font-size: 0.75rem; margin-inline-start: 6px;"><?= count($plans) ?></span>
        </h3>

        <!-- Filter by patient / authorized scope -->
        <form method="GET" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin: 0;">
            <?php if ($canViewAllPlans): ?>
                <select name="therapist_id" class="form-select form-select-sm" style="padding: 4px 8px; font-size: 0.85rem;" data-change="submitForm">
                    <option value="0"><?= __('جميع الخطط (الكل)', 'All Plans') ?></option>
                    <?php foreach ($therapists as $th): ?>
                        <option value="<?= (int)$th['id'] ?>" <?= ($selectedTherapistId == $th['id']) ? 'selected' : '' ?>>
                            <?= e($isAr ? $th['name_ar'] : $th['name_en']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <select name="patient_id" class="form-select form-select-sm" style="padding: 4px 8px; font-size: 0.85rem;" data-change="submitForm">
                <option value="0"><?= __('جميع المرضى', 'All Patients') ?></option>
                <?php foreach ($patients as $pat): 
                    $pDisplayName = ($isAr ? ($pat['full_name_ar'] ?: $pat['username']) : ($pat['full_name_en'] ?: $pat['username']));
                ?>
                    <option value="<?= (int)$pat['id'] ?>" <?= ($selectedPatientId == $pat['id']) ? 'selected' : '' ?>>
                        <?= e($pDisplayName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($selectedPatientId > 0 || ($canViewAllPlans && $selectedTherapistId > 0)): ?>
                <a href="./" class="btn btn-sm btn-outline-secondary" style="padding: 4px 8px; font-size: 0.8rem; text-decoration: none;">
                    <?= __('إلغاء الفلتر', 'Reset') ?>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--clr-surface); text-align: start;">
                    <th style="padding: 12px;"><?= __('المريض', 'Patient') ?></th>
                    <th style="padding: 12px;"><?= __('التمرين', 'Exercise') ?></th>
                    <th style="padding: 12px;"><?= __('الجرعة (مجموعات × تكرارات)', 'Dosing (Sets × Reps)') ?></th>
                    <th style="padding: 12px;"><?= __('التكرار والتوجيهات', 'Frequency & Notes') ?></th>
                    <th style="padding: 12px;"><?= __('الأخصائي', 'Therapist') ?></th>
                    <th style="padding: 12px;"><?= __('الحالة', 'Status') ?></th>
                    <th style="padding: 12px; text-align: center;"><?= __('إجراءات', 'Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($plans)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem; color: var(--clr-text-muted);">
                            <?= __('لا توجد خطط تمارين مسجلة حالياً.', 'No prescribed exercise plans found.') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($plans as $pl): 
                        $patName = $isAr ? ($pl['patient_name_ar'] ?: $pl['username']) : ($pl['patient_name_en'] ?: $pl['username']);
                        $exTitle = $isAr ? $pl['exercise_title_ar'] : $pl['exercise_title_en'];
                        $thName = $isAr ? ($pl['therapist_name_ar'] ?? '-') : ($pl['therapist_name_en'] ?? '-');

                        $statusBadgeClass = [
                            'active' => 'badge-success',
                            'completed' => 'badge-primary',
                            'paused' => 'badge-warning',
                        ][$pl['status']] ?? 'badge-secondary';
                    ?>
                        <tr style="border-bottom: 1px solid var(--clr-border);">
                            <td style="padding: 12px;">
                                <strong><?= e($patName) ?></strong><br>
                                <small style="color: var(--clr-text-muted);"><?= e($pl['patient_phone']) ?></small>
                            </td>
                            <td style="padding: 12px;">
                                <strong><?= e($exTitle) ?></strong>
                            </td>
                            <td style="padding: 12px;">
                                <span class="badge badge-info" style="font-size: 0.85rem;">
                                    <?= (int)$pl['sets'] ?> × <?= (int)$pl['reps'] ?>
                                </span>
                            </td>
                            <td style="padding: 12px; max-width: 280px;">
                                <div style="font-weight: 600; font-size: 0.85rem; color: var(--clr-primary);"><?= e($pl['frequency']) ?></div>
                                <?php if (!empty($pl['doctor_notes'])): ?>
                                    <small style="color: var(--clr-dark); opacity: 0.8; display: block; margin-top: 3px;"><?= e($pl['doctor_notes']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 12px; font-size: 0.9rem;">
                                <?= e($thName) ?>
                            </td>
                            <td style="padding: 12px;">
                                <form method="POST" style="margin: 0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_plan_status">
                                    <input type="hidden" name="plan_id" value="<?= (int)$pl['id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="padding: 3px 6px; font-size: 11px;" data-change="submitForm">
                                        <option value="active" <?= $pl['status'] === 'active' ? 'selected' : '' ?>><?= __('نشطة', 'Active') ?></option>
                                        <option value="completed" <?= $pl['status'] === 'completed' ? 'selected' : '' ?>><?= __('مكتملة', 'Completed') ?></option>
                                        <option value="paused" <?= $pl['status'] === 'paused' ? 'selected' : '' ?>><?= __('موقوفة', 'Paused') ?></option>
                                    </select>
                                </form>
                            </td>
                            <td style="padding: 12px; text-align: center;">
                                <form method="POST" style="display: inline-block; margin: 0;" data-confirm="<?= e(__('هل أنت متأكد من حذف هذا التمرين من خطة المريض؟', 'Are you sure you want to remove this exercise?')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_plan">
                                    <input type="hidden" name="plan_id" value="<?= (int)$pl['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" style="padding: 3px 8px; font-size: 11px;">
                                        <?= __('حذف', 'Delete') ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
