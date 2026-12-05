<!-- ============================================================
     SECTION 2: APPOINTMENTS TABLE
     ============================================================ -->
    <!-- Appointments Table -->
    <div class="section-card gsap-card" style="grid-column: 1 / -1;">
        <div class="section-header">
            <h2><?= __('إدارة المواعيد', 'Manage Appointments') ?></h2>
        </div>
        
        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); color: var(--clr-success); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($successMsg) ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('التاريخ والوقت', 'Date & Time') ?></th>
                        <th><?= __('المرجع', 'Ref') ?></th>
                        <th><?= __('المريض', 'Patient') ?></th>
                        <th><?= __('الخدمة', 'Service') ?></th>
                        <th><?= __('المعالج', 'Therapist') ?></th>
                        <th><?= __('الفرع', 'Branch') ?></th>
                        <th><?= __('الحالة', 'Status') ?></th>
                        <th><?= __('إجراءات', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $a): 
                        $statusColors = [
                            'pending' => 'badge-warning',
                            'confirmed' => 'badge-primary',
                            'checked_in' => 'badge-info',
                            'completed' => 'badge-success',
                            'cancelled' => 'badge-danger'
                        ];
                        $statusLabels = [
                            'pending' => __('قيد الانتظار', 'Pending'),
                            'confirmed' => __('مؤكد', 'Confirmed'),
                            'checked_in' => __('حاضر', 'Checked-in'),
                            'completed' => __('مكتمل', 'Completed'),
                            'cancelled' => __('ملغى', 'Cancelled')
                        ];
                    ?>
                    <tr class="gsap-row">
                        <td><?= e($a['appointment_date']) ?> <br> <small><?= e(date('H:i', strtotime($a['appointment_time']))) ?></small></td>
                        <td><small><?= e($a['booking_reference']) ?></small></td>
                        <td>
                            <strong><?= e($a['patient_name']) ?></strong><br>
                            <small><?= e($a['patient_phone']) ?></small>
                        </td>
                        <td><?= e((CURRENT_LANG === 'ar') ? $a['service_title_ar'] : $a['service_title_en']) ?></td>
                        <td><?= e((CURRENT_LANG === 'ar') ? $a['therapist_name_ar'] : $a['therapist_name_en']) ?></td>
                        <td><?= e((CURRENT_LANG === 'ar') ? $a['branch_name_ar'] : $a['branch_name_en']) ?></td>
                        <td>
                            <span class="badge <?= $statusColors[$a['status']] ?? 'badge-secondary' ?>">
                                <?= $statusLabels[$a['status']] ?? e($a['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <form method="POST" style="display: flex; gap: 4px; align-items: center; margin: 0;">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                                    
                                    <select name="status" class="form-select form-select-sm" style="padding: 4px; font-size: 12px; border-radius: 4px; width: 100%;" data-change="submitForm">
                                        <option value="" disabled selected><?= __('تغيير الحالة', 'Change Status') ?></option>
                                        <?php foreach ($statusLabels as $val => $label): ?>
                                            <option value="<?= $val ?>" <?= $a['status'] === $val ? 'disabled' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                                <?php if (can_perform_action('appointments', 'save_doctor_notes') || can_access_module('exercise_plans')): ?>
                                <div style="display: flex; gap: 4px;">
                                    <?php if (can_perform_action('appointments', 'save_doctor_notes')): ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" style="padding: 3px 6px; font-size: 11px; flex: 1;" data-action="toggleDisplay" data-target="doctor-notes-<?= (int)$a['id'] ?>" title="<?= __('ملاحظات الطبيب', 'Doctor Notes') ?>">
                                        <?= __('ملاحظات الطبيب', 'Doctor Notes') ?>
                                    </button>
                                    <?php endif; ?>
                                    <?php if (can_access_module('exercise_plans')): ?>
                                    <a href="<?= ADMIN_URL ?>exercise_plans/?patient_id=<?= (int)$a['patient_id'] ?>&therapist_id=<?= (int)$a['therapist_id'] ?>" class="btn btn-sm btn-outline-primary" style="padding: 3px 6px; font-size: 11px; text-decoration: none;" title="<?= __('خطة التمارين', 'Exercise Plan') ?>">
                                        <?= __('خطة تمارين', 'Prescribe Plan') ?>
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php if (can_perform_action('appointments', 'save_doctor_notes')): ?>
                    <!-- Doctor Notes Expandable Panel -->
                    <tr id="doctor-notes-<?= (int)$a['id'] ?>" style="display: none; background: rgba(13, 148, 136, 0.04);">
                        <td colspan="8" style="padding: 16px 20px;">
                            <form method="POST" style="margin: 0;">
                                <?= csrf_field() ?? '' ?>
                                <input type="hidden" name="action" value="save_doctor_notes">
                                <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">

                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <strong style="color: var(--clr-primary); font-size: 0.95rem;">
                                        <?= __('ملاحظات وتوصيات الأخصائي السريرية للمريض:', "Therapist Clinical Notes & Recommendations for Patient:") ?> <?= e($a['patient_name']) ?> (<?= e($a['booking_reference']) ?>)
                                    </strong>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" style="padding: 2px 8px; font-size: 11px;" data-action="hide" data-target="doctor-notes-<?= (int)$a['id'] ?>">
                                        &times; <?= __('إغلاق', 'Close') ?>
                                    </button>
                                </div>

                                <textarea name="doctor_notes" rows="3" class="form-control" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--clr-border); background: var(--clr-surface); font-family: inherit; font-size: 0.9rem;" placeholder="<?= __('اكتب هنا تقرير الجلسة، تحسن المدى الحركي، وتوصيات التعافي للمريض...', 'Write clinical findings, progress notes, and rehab advice for the patient...') ?>"><?= e($a['doctor_notes'] ?? '') ?></textarea>
                                
                                <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px;">
                                    <button type="submit" class="btn btn-sm btn-primary" style="padding: 6px 16px;">
                                        <?= __('حفظ الملاحظات للمريض', 'Save Notes for Patient') ?>
                                    </button>
                                </div>
                            </form>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (empty($appointments)): ?>
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 4rem 2rem;">
                            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0.7;">
                                <dotlottie-wc 
                                    src="https://lottie.host/809f6bf3-9189-4171-ab51-87a4197e3a9a/qUj5zY0h0s.json" 
                                    style="width: 200px; height: 200px;" 
                                    autoplay loop>
                                </dotlottie-wc>
                                <p style="margin-top: 1rem; color: #64748B; font-size: 1.1rem;">
                                    <?= __('لا توجد مواعيد حالياً.', 'No appointments found.') ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
