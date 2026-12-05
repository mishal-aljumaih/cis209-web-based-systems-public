<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Description: Dedicated inquiry and contact page with interactive Google Maps.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? '')) {
    $throttleRemaining = check_endpoint_rate_limit('contact', 5, 900);
    if ($throttleRemaining !== null) {
        record_endpoint_rate_limit('contact_throttled');
        $mins = (int) ceil($throttleRemaining / 60);
        set_flash('error', sprintf(__('تم إرسال عدة استفسارات مؤخراً. يرجى الانتظار %d دقيقة قبل المحاولة مجدداً.', 'Too many inquiries sent recently. Please wait %d minutes before trying again.'), $mins));
        redirect('./');
    }

    $name = trim($_POST['sender_name'] ?? '');
    $email = filter_var($_POST['sender_email'] ?? null, FILTER_VALIDATE_EMAIL);
    $phone = trim($_POST['sender_phone'] ?? '');
    $branch_id = filter_var($_POST['branch_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if ($name !== '' && $email && $phone !== '' && $subject !== '' && $message !== '') {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_inquiries (sender_name, sender_email, sender_phone, branch_id, subject, message) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $phone, $branch_id, $subject, $message])) {
                record_endpoint_rate_limit('contact');
                set_flash('success', __('تم إرسال رسالتك بنجاح. سنتواصل معك قريباً.', 'Your message was sent successfully. We will contact you soon.'));
                redirect('./');
            } else {
                set_flash('error', __('حدث خطأ. يرجى المحاولة لاحقاً.', 'An error occurred. Please try again later.'));
            }
        } catch (PDOException $e) {
            set_flash('error', __('حدث خطأ. يرجى المحاولة لاحقاً.', 'An error occurred. Please try again later.'));
        }
    } else {
        set_flash('error', __('الرجاء تعبئة جميع الحقول المطلوبة بشكل صحيح.', 'Please fill all required fields correctly.'));
    }
}

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div class="container" style="max-width:1200px; margin:40px auto; padding:20px;">
    
    <!-- Header -->
    <div style="text-align:center; margin-bottom:40px;">
        <h1 style="color:var(--clr-primary); font-size:2.5rem; margin-bottom:10px;"><?= __('تواصل معنا', 'Contact Us') ?></h1>
        <p style="color:var(--clr-secondary); font-size:1.1rem; max-width:600px; margin:0 auto;">
            <?= __('نحن هنا للإجابة على استفساراتك ومساعدتك في رحلة العلاج والتأهيل.', 'We are here to answer your inquiries and help you on your rehabilitation journey.') ?>
        </p>
    </div>

    <?php if ($flash = get_flash('success')): ?>
        <div style="color:var(--clr-success); background:#d1fae5; padding:15px; border-radius:5px; margin-bottom:20px; text-align:center; font-weight:bold;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>
    
    <?php if ($flash = get_flash('error')): ?>
        <div style="color:var(--clr-danger); background:#fee2e2; padding:15px; border-radius:5px; margin-bottom:20px; text-align:center; font-weight:bold;">
            <?= implode('<br>', array_map('e', $flash)) ?>
        </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap:40px;">
        
        <!-- Contact Form -->
        <div style="background:var(--clr-white); border-radius:12px; padding:30px; box-shadow:0 4px 15px rgba(0,0,0,0.05); border-top:4px solid var(--clr-accent);">
            <h3 style="color:var(--clr-primary); margin-top:0; margin-bottom:20px;"><?= __('أرسل استفسارك', 'Send an Inquiry') ?></h3>
            
            <form method="POST" action="./">
                <?= csrf_field() ?>
                
                <div style="margin-bottom:15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('الاسم الكامل', 'Full Name') ?> *</label>
                    <input type="text" name="sender_name" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none; background:var(--clr-surface);">
                </div>
                
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                    <div>
                        <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('البريد الإلكتروني', 'Email') ?> *</label>
                        <input type="email" name="sender_email" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none; background:var(--clr-surface);">
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('رقم الجوال', 'Phone Number') ?> *</label>
                        <input type="text" name="sender_phone" placeholder="05XXXXXXXX" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none; background:var(--clr-surface);">
                    </div>
                </div>
                
                <div style="margin-bottom:15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('الفرع (اختياري)', 'Branch (Optional)') ?></label>
                    <select name="branch_id" style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none; background:var(--clr-surface);">
                        <option value=""><?= __('--- عام ---', '--- General ---') ?></option>
                        <?php foreach($pdo->query("SELECT * FROM branches")->fetchAll() as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= e($isAr ? $b['name_ar'] : $b['name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="margin-bottom:15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('الموضوع', 'Subject') ?> *</label>
                    <input type="text" name="subject" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none; background:var(--clr-surface);">
                </div>
                
                <div style="margin-bottom:20px;">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:var(--clr-dark);"><?= __('الرسالة', 'Message') ?> *</label>
                    <textarea name="message" rows="5" required style="width:100%; padding:12px; border:1px solid var(--clr-border); border-radius:6px; outline:none; background:var(--clr-surface); resize:vertical;"></textarea>
                </div>
                
                <button type="submit" style="background:var(--clr-primary); color:white; padding:15px 30px; border:none; border-radius:8px; width:100%; font-weight:bold; font-size:1.1rem; cursor:pointer; transition:background 0.2s; box-shadow:0 4px 6px rgba(10,77,104,0.2);">
                    <?= __('إرسال الرسالة', 'Send Message') ?>
                </button>
            </form>
        </div>
        
        <!-- Locations & Maps -->
        <div>
            <h3 style="color:var(--clr-primary); margin-top:0; margin-bottom:20px;"><?= __('فروعنا', 'Our Branches') ?></h3>
            
            <?php 
                $branches = $pdo->query("SELECT * FROM branches ORDER BY is_main_branch DESC")->fetchAll();
                foreach($branches as $b): 
                    $branch_code = $b['code']; // BR-DAMMAM, BR-DHAHRAN, BR-KHOBAR
                    
                    if ($branch_code === 'BR-DAMMAM') {
                        $iframe_code = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d8250.658870762762!2d50.13315355369753!3d26.488409360644976!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e49f99b72ef014b%3A0x70508c5fc0505898!2z2YfYp9mBINmF2YTZitmI2YY!5e1!3m2!1sar!2ssa!4v1790891554907!5m2!1sar!2ssa" width="100%" height="250" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
                    } elseif ($branch_code === 'BR-DHAHRAN') {
                        $iframe_code = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2766.024676158893!2d50.15805783673011!3d26.319228388109327!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e49e66ed04e9763%3A0x83554f6660eb2251!2sCambridge%20Hospital%20Dhahran!5e1!3m2!1sar!2ssa!4v1790891686575!5m2!1sar!2ssa" width="100%" height="250" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
                    } elseif ($branch_code === 'BR-KHOBAR') {
                        $iframe_code = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d766.5081505430921!2d50.20263700393228!3d26.317743061903318!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e49fb006375b739%3A0xadee1bd203271e1!2z2LTYsdmD2Kkg2LXZitin2YbYqSDYp9mB2LHYp9mGINin2YTYutin2LIg2KjYp9mE2K7YqNixIEFscGhhVmlzaW9uIENvbnN1bHRpbmc!5e1!3m2!1sar!2ssa!4v1790891729395!5m2!1sar!2ssa" width="100%" height="250" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
                    } else {
                        $iframe_code = '<iframe width="100%" height="250" style="border:0;" loading="lazy" allowfullscreen src="https://maps.google.com/maps?q=' . $b['latitude'] . ',' . $b['longitude'] . '&hl=' . ($isAr ? 'ar' : 'en') . '&z=14&output=embed"></iframe>';
                    }
                    
                    $img_path = "";
                    $pattern = __DIR__ . '/../../assets/images/branches/' . $branch_code . '.*';
                    $files = glob($pattern);
                    if ($files && count($files) > 0) {
                        $img_path = ASSETS_URL . '/images/branches/' . basename($files[0]);
                    }
            ?>
                <div style="background:var(--clr-white); border-radius:12px; padding:20px; margin-bottom:20px; border:1px solid var(--clr-border); display:flex; flex-direction:column; gap:15px;">
                    <?php if($img_path): ?>
                    <div style="border-radius:8px; overflow:hidden; border:1px solid var(--clr-border); text-align:center;">
                        <img src="<?= htmlspecialchars($img_path) ?>" alt="<?= htmlspecialchars($isAr ? $b['name_ar'] : $b['name_en']) ?>" style="width:100%; max-height:250px; object-fit:cover; display:block;">
                    </div>
                    <?php endif; ?>
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <h4 style="margin:0 0 5px 0; color:var(--clr-dark); font-size:1.2rem;">
                                <?= e($isAr ? $b['name_ar'] : $b['name_en']) ?>
                                <?php if ($b['is_main_branch']): ?>
                                    <span style="background:var(--clr-accent); color:white; padding:2px 8px; border-radius:12px; font-size:0.75rem; margin:0 5px;"><?= __('المركز الرئيسي', 'Main Center') ?></span>
                                <?php endif; ?>
                            </h4>
                            <p style="margin:0; color:var(--clr-secondary); font-size:0.95rem;">&#128205; <?= e($isAr ? $b['address_ar'] : $b['address_en']) ?>, <?= e($b['city']) ?></p>
                            <p style="margin:5px 0 0 0; color:var(--clr-secondary); font-size:0.95rem;">&#128222; <span dir="ltr"><?= e($b['phone']) ?></span> | &#9993; <?= e($b['email']) ?></p>
                        </div>
                    </div>
                    
                    <!-- Google Map Embed -->
                    <div style="border-radius:8px; overflow:hidden; border:1px solid var(--clr-border);">
                        <?= $iframe_code ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>


