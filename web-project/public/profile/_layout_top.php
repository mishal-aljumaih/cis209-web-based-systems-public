<?php
require_once __DIR__ . "/../../includes/bootstrap.php";
require_once __DIR__ . "/../../config/database.php";

/* --- Auth Guard: Must be logged in --- */
require_login();

$pdo = Database::getConnection();
$uid = $_SESSION["user_id"];

/* 1. User + Patient Profile */
$stmt = $pdo->prepare("SELECT u.*, p.* FROM users u LEFT JOIN patient_profiles p ON u.id = p.user_id WHERE u.id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/* 2. Stats (Appointments) */
$stmtAppts = $pdo->prepare("SELECT status, appointment_date FROM appointments WHERE patient_id = ?");
$stmtAppts->execute([$uid]);
$allAppts = $stmtAppts->fetchAll(PDO::FETCH_ASSOC);
$totalAppts = count($allAppts);
$completedAppts = count(array_filter($allAppts, fn($a) => $a["status"] === "completed"));
$upcomingAppts = count(array_filter($allAppts, fn($a) => in_array($a["status"], ["pending","confirmed"]) && $a["appointment_date"] >= date("Y-m-d")));

/* 3. Stats (Orders) */
$stmtOrders = $pdo->prepare("SELECT total_sar FROM orders WHERE user_id = ?");
$stmtOrders->execute([$uid]);
$allOrders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);
$totalOrders = count($allOrders);
$totalSpent = array_sum(array_column($allOrders, "total_sar"));

/* 4. Stats (Exercise Plans) */
$stmtPlans = $pdo->prepare("SELECT COUNT(*) FROM patient_exercise_plans WHERE patient_id = ? AND status = 'active'");
$stmtPlans->execute([$uid]);
$totalPlans = (int)$stmtPlans->fetchColumn();

/* Profile completeness ring */
$profileFields = ["full_name_ar","full_name_en","national_id","dob","gender","blood_type","emergency_contact_name","emergency_contact_phone"];
$filledFields = 0;
foreach ($profileFields as $f) {
    if (!empty($user[$f])) $filledFields++;
}
$profilePercent = round(($filledFields / count($profileFields)) * 100);
$isAr = (CURRENT_LANG === "ar");

require_once __DIR__ . "/../../includes/layout/header.php";
?>
<style nonce="<?= csp_nonce() ?>">

/* ============================================================
   PROFILE PAGE â€” Constrained within <main>, fully responsive
   ============================================================ */

.profile-hero {
    position: relative;
    background: linear-gradient(135deg, var(--clr-primary) 0%, var(--clr-secondary) 50%, var(--clr-accent) 100%);
    padding: 44px 16px;
    color: #FFFFFF;
    text-align: center;
    overflow: hidden;
}

.profile-hero__name {
    font-size: 2rem;
    margin-bottom: 6px;
    color: #FFFFFF;
}

.profile-hero__email {
    color: rgba(255, 255, 255, 0.95);
    font-size: 1.05rem;
    font-weight: 500;
    margin-bottom: 4px;
    word-break: break-word;
}

.profile-hero__since {
    color: rgba(255, 255, 255, 0.85);
    font-size: 0.9rem;
    margin-top: 2px;
}

/* Animated floating particles behind the hero */
.hero-particles {
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
}
.hero-particles span {
    position: absolute;
    display: block;
    width: 20px;
    height: 20px;
    background: rgba(255,255,255,0.08);
    border-radius: 50%;
    animation: float-particle 15s infinite;
}
.hero-particles span:nth-child(1) { left: 10%; width: 30px; height: 30px; animation-delay: 0s; animation-duration: 18s; }
.hero-particles span:nth-child(2) { left: 25%; width: 15px; height: 15px; animation-delay: 2s; animation-duration: 12s; }
.hero-particles span:nth-child(3) { left: 45%; width: 25px; height: 25px; animation-delay: 4s; animation-duration: 20s; }
.hero-particles span:nth-child(4) { left: 65%; width: 35px; height: 35px; animation-delay: 1s; animation-duration: 14s; }
.hero-particles span:nth-child(5) { left: 80%; width: 18px; height: 18px; animation-delay: 3s; animation-duration: 16s; }
.hero-particles span:nth-child(6) { left: 50%; width: 12px; height: 12px; animation-delay: 5s; animation-duration: 22s; }

@keyframes float-particle {
    0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
    10% { opacity: 1; }
    90% { opacity: 1; }
    100% { transform: translateY(-100vh) rotate(720deg); opacity: 0; }
}

@media (prefers-reduced-motion: reduce) {
    .hero-particles span { animation: none !important; display: none; }
    .profile-hero { background: var(--clr-primary); }
}

/* Avatar Circle with Progress Ring */
.avatar-wrapper {
    position: relative;
    width: 100px;
    height: 100px;
    margin: 0 auto 12px;
}
.avatar-ring {
    position: absolute;
    inset: -5px;
    transform: rotate(-90deg);
}
.avatar-ring-bg { stroke: rgba(255,255,255,0.2); }
.avatar-ring-fill { stroke: var(--clr-accent); stroke-dasharray: 314; stroke-dashoffset: 314; }
.avatar-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(8px);
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid rgba(255,255,255,0.3);
    color: var(--clr-white);
    font-size: 2rem;
    font-weight: 700;
}
.profile-percent {
    position: absolute;
    bottom: -2px;
    inset-inline-end: -4px;
    background: var(--clr-accent);
    color: var(--clr-dark);
    font-size: 0.65rem;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 20px;
    border: 2px solid white;
}

/* Stats Grid */
.stats-row {
    max-width: 900px;
    margin: 28px auto 32px;
    padding: 0 16px;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    position: relative;
    z-index: 2;
}

.stat-card {
    background: var(--clr-white);
    border-radius: var(--radius-lg);
    padding: 16px 8px;
    text-align: center;
    box-shadow: 0 4px 16px rgba(0,0,0,0.07);
    border: 1px solid var(--clr-border);
    transition: transform 0.3s, box-shadow 0.3s;
    cursor: default;
    min-width: 0;
}
.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.1);
}
.stat-icon {
    width: 40px;
    height: 40px;
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 6px;
}
.stat-number {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--clr-primary);
    margin-bottom: 2px;
    line-height: 1.2;
}
.stat-number small { font-size: 0.7rem; }
.stat-label {
    font-size: 0.75rem;
    color: var(--clr-dark);
    opacity: 0.7;
    line-height: 1.3;
}

/* Tab Navigation */
.tab-container {
    max-width: 900px;
    margin: 24px auto 48px;
    padding: 0 16px;
}
.tab-nav {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 6px;
    border-bottom: 2px solid var(--clr-border);
    margin-bottom: 24px;
}
.tab-btn {
    flex: 1 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 12px 14px;
    font-weight: 600;
    color: var(--clr-dark);
    opacity: 0.72;
    border: none;
    background: none;
    cursor: pointer;
    white-space: nowrap;
    text-decoration: none;
    position: relative;
    transition: color 0.3s, opacity 0.3s;
    font-size: 0.88rem;
    font-family: inherit;
    text-align: center;
}
.tab-btn::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0; right: 0;
    height: 3px;
    background: var(--clr-accent);
    border-radius: 3px 3px 0 0;
    transform: scaleX(0);
    transition: transform 0.3s ease;
}
.tab-btn.active { color: var(--clr-primary); opacity: 1; }
.tab-btn.active::after { transform: scaleX(1); }
.tab-btn:hover { opacity: 1; }

.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* Info Cards */
.info-card {
    background: var(--clr-white);
    border-radius: var(--radius-lg);
    padding: 20px;
    border: 1px solid var(--clr-border);
    box-shadow: var(--shadow-sm);
    margin-bottom: 16px;
}
.info-card h3 {
    color: var(--clr-primary);
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--clr-border);
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1.05rem;
}

/* Form styles */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 4px;
    font-size: 0.85rem;
    color: var(--clr-dark);
}
.form-group input, .form-group select, .form-group textarea {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid var(--clr-border);
    border-radius: var(--radius-md);
    font-family: inherit;
    font-size: 0.9rem;
    transition: border-color 0.3s, box-shadow 0.3s;
    background: var(--clr-surface);
    box-sizing: border-box;
}
.form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    outline: none;
    border-color: var(--clr-accent);
    box-shadow: 0 0 0 3px rgba(5, 191, 219, 0.15);
}

/* Appointment Timeline */
.timeline {
    position: relative;
    padding-inline-start: 28px;
}
.timeline::before {
    content: '';
    position: absolute;
    inset-inline-start: 8px;
    top: 0; bottom: 0;
    width: 3px;
    background: linear-gradient(to bottom, var(--clr-accent), var(--clr-primary));
    border-radius: 3px;
}
.timeline-item {
    position: relative;
    margin-bottom: 12px;
    padding: 12px 16px;
    background: var(--clr-surface);
    border-radius: var(--radius-lg);
    border: 1px solid var(--clr-border);
    transition: transform 0.3s, box-shadow 0.3s;
}
.timeline-item:hover {
    transform: translateX(4px);
    box-shadow: var(--shadow-md);
}
.timeline-dot {
    position: absolute;
    inset-inline-start: -24px;
    top: 18px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid var(--clr-white);
    box-shadow: 0 0 0 2px var(--clr-accent);
}
.dot-pending { background: var(--clr-warning); }
.dot-confirmed { background: var(--clr-primary); }
.dot-checked_in { background: var(--clr-accent); }
.dot-completed { background: var(--clr-success); }
.dot-cancelled { background: var(--clr-danger); }

/* Barcode visual */
.barcode-box {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--clr-dark);
    color: var(--clr-white);
    padding: 5px 10px;
    border-radius: var(--radius-sm);
    font-family: 'Courier New', monospace;
    font-size: 0.7rem;
    letter-spacing: 1px;
    margin-top: 8px;
    cursor: pointer;
    transition: background 0.2s;
}
.barcode-box:hover { background: var(--clr-primary); }

/* Order cards */
.order-card {
    background: var(--clr-surface);
    border-radius: var(--radius-lg);
    padding: 14px 16px;
    border: 1px solid var(--clr-border);
    margin-bottom: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    transition: transform 0.3s, box-shadow 0.3s;
    cursor: default;
}
.order-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

/* Success toast */
.toast-success {
    position: fixed;
    top: 90px;
    left: 50%;
    transform: translateX(-50%) translateY(-20px);
    background: var(--clr-success);
    color: white;
    padding: 12px 24px;
    border-radius: var(--radius-lg);
    box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
    z-index: 9999;
    font-weight: 600;
    font-size: 0.9rem;
    opacity: 0;
    pointer-events: none;
    white-space: nowrap;
}

/* ============================================================
   MOBILE RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
    .profile-hero { padding: 32px 12px; }
    .profile-hero__name { font-size: 1.6rem; }
    .avatar-wrapper { width: 80px; height: 80px; }
    .avatar-circle  { width: 80px; height: 80px; font-size: 1.6rem; }

    .stats-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        margin: 20px auto 24px;
        padding: 0 12px;
    }
    .stat-card { padding: 14px 8px; }
    .stat-number { font-size: 1.2rem; }
    .stat-label { font-size: 0.75rem; }
    .stat-icon { width: 32px; height: 32px; }
    .stat-icon svg { width: 18px; height: 18px; }

    .tab-container { padding: 0 12px; margin: 20px auto 32px; }
    .tab-nav { justify-content: flex-start; gap: 4px; overflow-x: auto; flex-wrap: nowrap; scrollbar-width: none; }
    .tab-nav::-webkit-scrollbar { display: none; }
    .tab-btn { flex: 0 0 auto; padding: 10px 12px; font-size: 0.82rem; }
    .tab-btn svg { display: none; }

    .info-card { padding: 14px; }
    .info-card h3 { font-size: 0.95rem; }
    .form-grid { grid-template-columns: 1fr; gap: 10px; }

    .timeline { padding-inline-start: 22px; }
    .timeline-dot { inset-inline-start: -18px; width: 10px; height: 10px; top: 14px; }
    .timeline-item { padding: 10px 12px; }

    .order-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
        padding: 12px;
    }
}

@media (max-width: 480px) {
    .profile-hero { padding: 24px 12px; }
    .profile-hero__name { font-size: 1.35rem; }
    .profile-hero__email { font-size: 0.92rem; }
    .profile-hero__since { font-size: 0.82rem; }

    .stats-row { gap: 8px; padding: 0 10px; margin: 16px auto 20px; }
    .stat-card { padding: 12px 6px; }
    .stat-number { font-size: 1.05rem; }

    .tab-container { padding: 0 10px; }
    .tab-btn { padding: 9px 10px; font-size: 0.78rem; }

    .info-card { padding: 10px; border-radius: var(--radius-md); }
    .form-group input, .form-group select, .form-group textarea { padding: 8px 10px; font-size: 0.85rem; }

    .timeline-item { padding: 8px 10px; font-size: 0.85rem; }
    .barcode-box { font-size: 0.6rem; padding: 4px 8px; }
}

.tab-panel { display: block !important; }
</style>
<!-- ============================================================
     HERO BANNER â€” Animated gradient with floating particles
     ============================================================ -->
<section class="profile-hero" id="profileHero">
    <!-- Floating particles background (CSS-only, respects reduced-motion) -->
    <div class="hero-particles">
        <span></span><span></span><span></span>
        <span></span><span></span><span></span>
    </div>

    <div class="avatar-wrapper" id="avatarWrapper">
        <!-- SVG Progress Ring showing profile completeness -->
        <svg class="avatar-ring" width="110" height="110" viewBox="0 0 110 110">
            <circle class="avatar-ring-bg" cx="55" cy="55" r="50" fill="none" stroke-width="4" />
            <circle class="avatar-ring-fill" id="progressRing" cx="55" cy="55" r="50" fill="none" stroke-width="4" stroke-linecap="round" />
        </svg>
        <div class="avatar-circle">
            <?php
                /* Generate initials from name */
                $initials = '';
                $name = $isAr ? ($user['full_name_ar'] ?? '') : ($user['full_name_en'] ?? '');
                if ($name) {
                    $parts = explode(' ', $name);
                    $initials = mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '');
                } else {
                    $initials = mb_substr($user['username'] ?? '?', 0, 2);
                }
            ?>
            <?= e(mb_strtoupper($initials)) ?>
        </div>
        <span class="profile-percent"><?= $profilePercent ?>%</span>
    </div>

    <h1 class="profile-hero__name" id="heroName">
        <?= e($isAr ? ($user['full_name_ar'] ?? $user['username']) : ($user['full_name_en'] ?? $user['username'])) ?>
    </h1>
    <p class="profile-hero__email" id="heroEmail" dir="ltr"><?= e($user['email']) ?></p>
    <p class="profile-hero__since" id="heroSince">
        <?= __('عضو منذ', 'Member since') ?> <?= date('M Y', strtotime($user['created_at'])) ?>
    </p>
</section>
<!-- ============================================================
     ANIMATED STAT CARDS
     ============================================================ -->
<div class="stats-row">
    <div class="stat-card gsap-stat">
        <div class="stat-icon" style="background: rgba(5, 191, 219, 0.1);">
            <svg width="24" height="24" fill="none" stroke="var(--clr-accent)" viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        </div>
        <div class="stat-number counter" data-target="<?= $totalAppts ?>">0</div>
        <div class="stat-label"><?= __('إجمالي المواعيد', 'Total Appointments') ?></div>
    </div>
    <div class="stat-card gsap-stat">
        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1);">
            <svg width="24" height="24" fill="none" stroke="var(--clr-success)" viewBox="0 0 24 24" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <div class="stat-number counter" data-target="<?= $completedAppts ?>">0</div>
        <div class="stat-label"><?= __('جلسات مكتملة', 'Completed Sessions') ?></div>
    </div>
    <div class="stat-card gsap-stat">
        <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1);">
            <svg width="24" height="24" fill="none" stroke="var(--clr-warning)" viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div class="stat-number counter" data-target="<?= $upcomingAppts ?>">0</div>
        <div class="stat-label"><?= __('مواعيد قادمة', 'Upcoming') ?></div>
    </div>
    <div class="stat-card gsap-stat">
        <div class="stat-icon" style="background: rgba(10, 77, 104, 0.1);">
            <svg width="24" height="24" fill="none" stroke="var(--clr-primary)" viewBox="0 0 24 24" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
        <div class="stat-number"><span class="counter" data-target="<?= round($totalSpent) ?>">0</span> <small>SAR</small></div>
        <div class="stat-label"><?= __('إجمالي المشتريات', 'Total Spent') ?></div>
    </div>
</div>


<!-- ============================================================
     TAB NAVIGATION
     ============================================================ -->
<div class="tab-container">
    <?php if (isset($successMsg)): ?>
        <div class="toast-success" id="successToast"><?= e($successMsg) ?></div>
    <?php endif; ?>
    <?php if (isset($errorMsg)): ?>
        <div class="toast-error" id="errorToast" style="background:#fee2e2;color:#b91c1c;padding:12px;border-radius:8px;margin-bottom:15px;"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <nav class="tab-nav">
        <a href="./" class="tab-btn <?= $currentTab == 'profile' ? 'active' : '' ?>">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <?= e(t('profile.nav_profile')) ?>
        </a>
        <a href="appointments" class="tab-btn <?= $currentTab == 'appointments' ? 'active' : '' ?>">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?= e(t('profile.nav_appointments')) ?> <span class="badge badge-primary" style="font-size: 0.7rem;"><?= $upcomingAppts ?></span>
        </a>
        <a href="sessions" class="tab-btn <?= $currentTab == 'sessions' ? 'active' : '' ?>">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            <?= e(t('profile.nav_sessions')) ?> <span class="badge badge-success" style="font-size: 0.7rem;"><?= $completedAppts ?></span>
        </a>
        <a href="exercises" class="tab-btn <?= $currentTab == 'exercises' ? 'active' : '' ?>">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
            <?= e(t('profile.nav_exercises')) ?> <span class="badge badge-info" style="font-size: 0.7rem;"><?= $totalPlans ?></span>
        </a>
        <a href="orders" class="tab-btn <?= $currentTab == 'orders' ? 'active' : '' ?>">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            <?= e(t('profile.nav_orders')) ?> <span class="badge badge-primary" style="font-size: 0.7rem;"><?= $totalOrders ?></span>
        </a>
        <a href="wishlist" class="tab-btn <?= $currentTab == 'wishlist' ? 'active' : '' ?>">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            <?= __('المفضلة', 'Wishlist') ?>
        </a>
    </nav>
