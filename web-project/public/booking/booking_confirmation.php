<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Description: Booking confirmation and check-in slip.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

require_login();

$pdo = Database::getConnection();

$ref = trim($_GET['ref'] ?? '');

if (!$ref) {
    redirect(PUBLIC_URL);
}

$stmt = $pdo->prepare("SELECT a.*, 
    b.name_ar as b_name_ar, b.name_en as b_name_en, 
    s.title_ar as s_name_ar, s.title_en as s_name_en, 
    t.name_ar as t_name_ar, t.name_en as t_name_en 
    FROM appointments a 
    JOIN branches b ON a.branch_id = b.id 
    JOIN services s ON a.service_id = s.id 
    JOIN therapists t ON a.therapist_id = t.id 
    WHERE a.booking_reference = ? AND a.patient_id = ?");
$stmt->execute([$ref, current_user()['id']]);
$appointment = $stmt->fetch();

if (!$appointment) {
    set_flash('error', __('الحجز غير موجود أو لا تملك صلاحية الوصول إليه.', 'Booking not found or unauthorized access.'));
    redirect(PUBLIC_URL);
}

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<style nonce="<?= csp_nonce() ?>">
@media print {
    /* Hide header, footer, and buttons when printing */
    .site-header, .site-footer, .no-print {
        display: none !important;
    }
    body {
        background: white !important;
    }
    .container {
        box-shadow: none !important;
        margin: 0 auto !important;
        padding: 0 !important;
        border-top: none !important;
    }
}
</style>

<div class="container" style="max-width: 600px; margin: 50px auto; padding: 40px; background:var(--clr-white); border-radius:16px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); text-align:center; border-top: 6px solid var(--clr-success);">
    
    <div style="font-size: 5rem; color: var(--clr-success); margin-bottom: 20px;">
        <!-- Checkmark SVG -->
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 100px; height: 100px; display:inline-block;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    </div>
    
    <h2 style="color:var(--clr-primary); margin-bottom: 10px; font-size:2rem;"><?= __('تم تأكيد حجزك بنجاح!', 'Your booking is confirmed!') ?></h2>
    <p style="color:var(--clr-secondary); margin-bottom: 30px;"><?= __('نشكرك لاختيارك مركز ركيزة للتأهيل الطبي.', 'Thank you for choosing Rakeeza Rehab Center.') ?></p>
    
    <div style="background: var(--clr-light); border: 2px dashed var(--clr-accent); padding: 25px; border-radius: 12px; margin: 20px 0;">
        <p style="margin:0; color:var(--clr-dark); font-size:1.1rem; text-transform:uppercase; letter-spacing:1px;"><?= __('رقم الحجز', 'Booking Reference') ?></p>
        <h3 style="margin:10px 0 0 0; font-size:2.5rem; letter-spacing:3px; color:var(--clr-primary); font-family:monospace;"><?= e($appointment['booking_reference']) ?></h3>
    </div>
    
    <div style="text-align:<?= $isAr ? 'right' : 'left' ?>; margin-bottom:40px; padding: 20px; background:var(--clr-surface); border-radius:8px;">
        <p style="margin-bottom:12px; border-bottom:1px solid var(--clr-border); padding-bottom:8px;"><strong><?= __('التاريخ:', 'Date:') ?></strong> <span dir="ltr"><?= e($appointment['appointment_date']) ?></span></p>
        <p style="margin-bottom:12px; border-bottom:1px solid var(--clr-border); padding-bottom:8px;"><strong><?= __('الوقت:', 'Time:') ?></strong> <span dir="ltr"><?= e($appointment['appointment_time']) ?></span></p>
        <p style="margin-bottom:12px; border-bottom:1px solid var(--clr-border); padding-bottom:8px;"><strong><?= __('الفرع:', 'Branch:') ?></strong> <?= e($isAr ? $appointment['b_name_ar'] : $appointment['b_name_en']) ?></p>
        <p style="margin-bottom:12px; border-bottom:1px solid var(--clr-border); padding-bottom:8px;"><strong><?= __('الخدمة:', 'Service:') ?></strong> <?= e($isAr ? $appointment['s_name_ar'] : $appointment['s_name_en']) ?></p>
        <p style="margin-bottom:0;"><strong><?= __('المعالج:', 'Therapist:') ?></strong> <?= e($isAr ? $appointment['t_name_ar'] : $appointment['t_name_en']) ?></p>
    </div>
    
    <!-- QR Code check-in slip -->
    <div style="margin: 30px 0;">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= urlencode("https://www.rakeeza.me/public/check-in?ref=" . $appointment['booking_reference']) ?>" alt="QR Code" style="border-radius: 8px; border: 4px solid var(--clr-light);">
        <p style="font-size: 0.95rem; color: var(--clr-secondary); margin-top: 15px; font-weight:bold;"><?= __('يرجى إبراز هذا الرمز عند الاستقبال.', 'Please show this QR code at reception.') ?></p>
    </div>
    
    <div class="no-print" style="display:flex; justify-content:center; gap:15px; margin-top:20px; flex-wrap:wrap;">
        <button data-action="print" style="background:var(--clr-secondary); color:white; padding:15px 30px; border:none; border-radius:30px; font-weight:bold; cursor:pointer; font-size:1rem; transition:all 0.2s; display:flex; align-items:center; gap:8px;">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            <?= __('طباعة الإيصال', 'Print Receipt') ?>
        </button>
        <a href="<?= PUBLIC_URL ?>" style="background:var(--clr-primary); color:white; padding:15px 40px; border-radius:30px; text-decoration:none; font-weight:bold; display:inline-flex; align-items:center; justify-content:center; transition:all 0.2s; box-shadow:0 4px 10px rgba(10, 77, 104, 0.2);"><?= __('العودة للرئيسية', 'Back to Home') ?></a>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

