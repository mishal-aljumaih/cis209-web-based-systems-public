<?php if ($docSucc = get_flash('doctor_success')): ?>
    <div style="max-width: 1240px; margin: 0 auto var(--space-md); padding: 0 var(--space-md);">
        <div role="alert" style="background: #d1fae5; color: #065f46; padding: 12px 16px; border-radius: var(--radius-md); font-weight: 600;">
            <?= implode('<br>', array_map('e', $docSucc)) ?>
        </div>
    </div>
<?php endif; ?>
<?php if ($docErr = get_flash('doctor_error')): ?>
    <div style="max-width: 1240px; margin: 0 auto var(--space-md); padding: 0 var(--space-md);">
        <div role="alert" style="background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: var(--radius-md); font-weight: 600;">
            <?= implode('<br>', array_map('e', $docErr)) ?>
        </div>
    </div>
<?php endif; ?>

<div class="doctors-grid">
    <?php foreach ($doctors as $doc): 
        $isAvailable = $doc['availability_status'] === 'available';
    ?>
    <div class="doctor-card gsap-item <?= !$isAvailable ? 'on-leave' : '' ?>" <?= $isAvailable ? 'data-action="navigate" data-href="' . e(PUBLIC_URL) . 'booking/?therapist_id=' . (int)$doc['id'] . '"' : 'style="cursor: default;"' ?>>
        <!-- Fallback avatar if no photo -->
        <?php if ($doc['profile_photo']): ?>
            <img src="<?= ASSETS_URL ?>/images/therapists/<?= e($doc['profile_photo']) ?>" alt="<?= e($doc['name_en']) ?>" class="doctor-photo">
        <?php else: ?>
            <div class="doctor-photo" style="display: flex; align-items: center; justify-content: center; background: var(--clr-light);">
                <svg width="64" height="64" fill="none" stroke="var(--clr-primary)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            </div>
        <?php endif; ?>
        
        <div class="doctor-info">
            <span class="doctor-badge <?= $isAvailable ? 'badge-available' : 'badge-leave' ?>">
                <?= $isAvailable ? __('متاح للحجز', 'Available for Booking') : __('في إجازة', 'On Leave') ?>
            </span>
            <h3 style="margin: var(--space-xs) 0; color: var(--clr-primary); font-size: 1.25rem;">
                <?= e((CURRENT_LANG === 'ar') ? $doc['name_ar'] : $doc['name_en']) ?>
            </h3>
            <p style="color: var(--clr-secondary); font-weight: bold; margin-bottom: var(--space-sm);">
                <?= e((CURRENT_LANG === 'ar') ? $doc['specialty_ar'] : $doc['specialty_en']) ?>
            </p>
            <div style="font-size: 0.9rem; color: var(--clr-dark); opacity: 0.8; margin-bottom: var(--space-md); flex-grow: 1;">
                <p><strong><?= __('المؤهل:', 'Qualification:') ?></strong> <?= e($doc['qualification']) ?></p>
                <p><strong><?= __('الخبرة:', 'Experience:') ?></strong> <?= e($doc['years_experience']) ?> <?= __('سنوات', 'Years') ?></p>
                <p><strong><?= __('الفرع:', 'Branch:') ?></strong> <?= e((CURRENT_LANG === 'ar') ? $doc['branch_name_ar'] : $doc['branch_name_en']) ?></p>
                <p style="margin-top: 6px;">
                    <span style="color: #f59e0b; font-weight: 700;">&#9733; <?= number_format((float)($doc['avg_rating'] ?? 0), 1) ?></span>
                    <span style="font-size: 0.82rem; opacity: 0.75;">(<?= (int)($doc['rating_count'] ?? 0) ?> <?= __('تقييم', 'ratings') ?>)</span>
                </p>
            </div>
            
            <?php if ($isAvailable): ?>
                <a href="<?= e(PUBLIC_URL) ?>booking/?therapist_id=<?= (int)$doc['id'] ?>" class="btn btn-primary" style="width: 100%; text-align: center; text-decoration: none; display: block;">
                    <?= __('احجز موعدك الآن', 'Book Your Appointment Now') ?>
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-outline-secondary" style="width: 100%; pointer-events: none;" disabled>
                    <?= __('غير متاح حالياً', 'Currently Unavailable') ?>
                </button>
            <?php endif; ?>

            <details class="therapist-rate-box" style="margin-top: var(--space-sm); border-top: 1px solid var(--clr-border); padding-top: var(--space-sm);">
                <summary style="cursor: pointer; font-size: 0.88rem; font-weight: 600; color: var(--clr-primary);">
                    <?= __('قيّم الأخصائي', 'Rate Therapist') ?>
                </summary>
                <form method="POST" action="./" style="margin-top: 8px; display: flex; flex-direction: column; gap: 8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="rate_therapist">
                    <input type="hidden" name="therapist_id" value="<?= (int)$doc['id'] ?>">
                    <select name="rating" required style="padding: 6px 8px; border: 1px solid var(--clr-border); border-radius: 6px; font-family: inherit;">
                        <option value=""><?= __('اختر التقييم (1-5)', 'Select Rating (1-5)') ?></option>
                        <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5)</option>
                        <option value="4">&#9733;&#9733;&#9733;&#9733; (4)</option>
                        <option value="3">&#9733;&#9733;&#9733; (3)</option>
                        <option value="2">&#9733;&#9733; (2)</option>
                        <option value="1">&#9733; (1)</option>
                    </select>
                    <input type="text" name="comment" maxlength="500" placeholder="<?= e(__('ملاحظة اختيارية...', 'Optional comment...')) ?>" style="padding: 6px 8px; border: 1px solid var(--clr-border); border-radius: 6px; font-family: inherit;">
                    <button type="submit" class="btn btn-outline-primary btn-sm" style="width: 100%; justify-content: center;">
                        <?= __('إرسال التقييم', 'Submit Rating') ?>
                    </button>
                </form>
            </details>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if (empty($doctors)): ?>
        <div style="grid-column: 1 / -1; text-align: center; padding: 4rem;">
            <h3 style="color: var(--clr-dark);"><?= __('عذراً، لم يتم العثور على أطباء يطابقون بحثك.', 'Sorry, no doctors match your criteria.') ?></h3>
            <a href="./" class="btn btn-primary" style="margin-top: var(--space-md); display: inline-block; text-decoration: none;"><?= __('عرض جميع الأطباء', 'View All Doctors') ?></a>
        </div>
    <?php endif; ?>
</div>

<script nonce="<?= csp_nonce() ?>">
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.therapist-rate-box').forEach(function (box) {
        box.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    });
});
</script>



