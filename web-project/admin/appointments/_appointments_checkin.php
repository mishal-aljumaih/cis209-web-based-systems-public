<!-- ============================================================
     SECTION 1: QUICK CHECK-IN
     ============================================================ -->
    <!-- Barcode Check-in Card -->
    <div class="section-card gsap-card" style="grid-column: 1 / -1; margin-bottom: var(--space-lg);">
        <div class="section-header">
            <h2><?= __('تسجيل الحضور السريع', 'Quick Check-in') ?></h2>
        </div>
        
        <?php if (isset($errorMsg)): ?>
            <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); color: var(--clr-danger); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($errorMsg) ?>
            </div>
        <?php endif; ?>

        <form method="POST" style="display: flex; gap: var(--space-md); align-items: flex-end;">
            <?= csrf_field() ?? '' ?>
            <input type="hidden" name="action" value="barcode_checkin">
            <div style="flex: 1;">
                <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;">
                    <?= __('رمز الباركود / الحجز', 'Barcode / Booking Token') ?>
                </label>
                <input type="text" name="barcode_token" class="form-control" required placeholder="<?= __('امسح الباركود أو أدخل الرمز...', 'Scan barcode or enter token...') ?>" style="width: 100%; padding: 10px; border-radius: 4px; border: 1px solid var(--clr-border);">
            </div>
            <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">
                <?= __('تسجيل حضور', 'Check-in') ?>
            </button>
        </form>
    </div>
