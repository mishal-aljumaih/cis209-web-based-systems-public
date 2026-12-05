<!-- ============================================================
     SECTION 2: THERAPISTS TABLE
     ============================================================ -->
    <div class="section-card" style="grid-column: 1 / -1;">
        <div class="section-header">
            <h2><?= __('إدارة الأخصائيين', 'Manage Therapists') ?></h2>
            <button type="button" data-action="addTherapist" class="btn btn-primary btn-sm">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right: 4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <?= __('إضافة أخصائي', 'Add Therapist') ?>
            </button>
        </div>
        
        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); color: var(--clr-success); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($successMsg) ?>
            </div>
        <?php endif; ?>
        <?php if (isset($errorMsg)): ?>
            <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); color: var(--clr-danger); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($errorMsg) ?>
            </div>
        <?php endif; ?>

        <form method="GET" action="./" style="display: flex; gap: 8px; margin-bottom: var(--space-md); flex-wrap: wrap;">
            <input type="search" name="q" value="<?= e($searchQuery ?? '') ?>" class="form-control"
                   placeholder="<?= __('ابحث بالاسم أو التخصص أو الفرع...', 'Search by name, specialty or branch...') ?>"
                   style="flex: 1; min-width: 200px; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
            <button type="submit" class="btn btn-primary btn-sm"><?= __('بحث', 'Search') ?></button>
            <?php if (!empty($searchQuery)): ?>
                <a href="./" class="btn btn-outline-secondary btn-sm"><?= __('مسح', 'Clear') ?></a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('الصورة', 'Photo') ?></th>
                        <th><?= __('الاسم', 'Name') ?></th>
                        <th><?= __('التخصص', 'Specialty') ?></th>
                        <th><?= __('الفرع', 'Branch') ?></th>
                        <th><?= __('الحالة', 'Status') ?></th>
                        <th><?= __('إجراءات', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($therapists as $t): ?>
                    <tr>
                        <td>
                            <img src="<?= ASSETS_URL ?>/images/therapists/<?= e($t['profile_photo'] ?? 'default.jpg') ?>" 
                                 alt="<?= e($t['name_en']) ?>" 
                                 style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid var(--clr-border);">
                        </td>
                        <td>
                            <strong><?= e((CURRENT_LANG === 'ar') ? $t['name_ar'] : $t['name_en']) ?></strong><br>
                            <small style="color: #64748B;"><?= e($t['qualification']) ?> (<?= e($t['years_experience']) ?> <?= __('سنوات خبرة', 'Years Exp') ?>)</small>
                        </td>
                        <td><?= e((CURRENT_LANG === 'ar') ? $t['specialty_ar'] : $t['specialty_en']) ?></td>
                        <td><?= e((CURRENT_LANG === 'ar') ? $t['branch_name_ar'] : $t['branch_name_en']) ?></td>
                        <td>
                            <?php if ($t['availability_status'] === 'available'): ?>
                                <span class="badge badge-success"><?= __('متاح', 'Available') ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= __('في إجازة', 'On Leave') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <button type="button" data-action="editTherapist" data-args="<?= e(json_encode([$t], JSON_UNESCAPED_UNICODE)) ?>" class="btn btn-outline-primary btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                    <?= __('تعديل', 'Edit') ?>
                                </button>
                                <form method="POST" style="display: inline-block;">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="therapist_id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn <?= $t['availability_status'] === 'available' ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                        <?= $t['availability_status'] === 'available' ? __('تعيين كإجازة', 'Set On Leave') : __('تعيين كمتاح', 'Set Available') ?>
                                    </button>
                                </form>
                                <form method="POST" style="display: inline-block;" data-confirm="<?= e(__('هل أنت متأكد من حذف هذا الأخصائي؟', 'Are you sure you want to delete this therapist?')) ?>">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="delete_therapist">
                                    <input type="hidden" name="therapist_id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" style="padding: 4px 8px; font-size: 12px;" title="<?= __('حذف', 'Delete') ?>">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($therapists)): ?>
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 2rem; color: #64748B;">
                            <?= __('لا يوجد أخصائيين مضافين.', 'No therapists found.') ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<script nonce="<?= csp_nonce() ?>">
function addTherapist() {
    const card = document.getElementById('addTherapistCard');
    const form = document.getElementById('therapistForm');
    form.reset();
    document.getElementById('therapistFormAction').value = 'add_therapist';
    document.getElementById('therapistId').value = '';
    document.getElementById('therapistFormTitle').innerText = '<?= __('إضافة أخصائي جديد', 'Add New Therapist') ?>';
    document.getElementById('therapistSubmitBtn').innerText = '<?= __('حفظ الأخصائي', 'Save Therapist') ?>';
    card.style.display = 'block';
    card.scrollIntoView({ behavior: 'smooth' });
}

function editTherapist(t) {
    const card = document.getElementById('addTherapistCard');
    const form = document.getElementById('therapistForm');
    form.reset();
    document.getElementById('therapistFormAction').value = 'edit_therapist';
    document.getElementById('therapistId').value = t.id;
    form.elements['name_ar'].value = t.name_ar || '';
    form.elements['name_en'].value = t.name_en || '';
    form.elements['specialty_ar'].value = t.specialty_ar || '';
    form.elements['specialty_en'].value = t.specialty_en || '';
    form.elements['qualification'].value = t.qualification || '';
    form.elements['years_experience'].value = t.years_experience || 1;
    form.elements['nationality'].value = t.nationality || '';
    form.elements['branch_id'].value = t.branch_id || 1;
    form.elements['bio_ar'].value = t.bio_ar || '';
    form.elements['bio_en'].value = t.bio_en || '';
    document.getElementById('therapistFormTitle').innerText = '<?= __('تعديل بيانات الأخصائي', 'Edit Therapist') ?>';
    document.getElementById('therapistSubmitBtn').innerText = '<?= __('حفظ التعديلات', 'Save Changes') ?>';
    card.style.display = 'block';
    card.scrollIntoView({ behavior: 'smooth' });
}
</script>
