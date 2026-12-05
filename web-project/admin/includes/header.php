<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/permissions.php';

// Guard: enforce staff authentication + strict role-based module access
require_staff();
$currentModule = $currentModule ?? resolve_current_admin_module();
require_module_access($currentModule);

$isAr = (defined('CURRENT_LANG') ? CURRENT_LANG : 'ar') === 'ar';
$currUri = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? '');
$allowedModules = get_allowed_modules();
$roleBadgeLabel = get_role_label();
?>
<!DOCTYPE html>
<html lang="<?= $isAr ? 'ar' : 'en' ?>" dir="<?= $isAr ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrf_meta() ?>
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?><?= __('لوحة التحكم', 'Admin Dashboard') ?> - <?= __('ركيزة للعلاج الطبيعي', 'Rakeeza Physio & Rehab') ?></title>
    <link rel="icon" type="image/jpeg" href="<?= e(asset('images/main_logo-small.jpg')) ?>">
    <link rel="shortcut icon" type="image/jpeg" href="<?= e(asset('images/main_logo-small.jpg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('images/main_logo-small.jpg')) ?>">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/base/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components/components.css') ?>">
    <!-- Admin styles: colors/fonts -> layout -> components -->
    <link rel="stylesheet" href="<?= asset('css/admin/variables.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin/layout.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin/components.css') ?>">
    <!-- Animate.css for animations -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <!-- Theme script -->
    <script nonce="<?= csp_nonce() ?>">
        var savedTheme = localStorage.getItem('<?= THEME_STORAGE_KEY ?>') || 'default';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
    <!-- GSAP & Lottie for Admin Animations -->
    <script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
    <script src="https://unpkg.com/@lottiefiles/dotlottie-wc@latest/dist/dotlottie-wc.js" type="module"></script>
</head>
<body>

<div class="admin-layout">
    <!-- Sidebar Toggle Overlay (Mobile) -->
    <div class="sidebar-overlay" data-action="toggleSidebar"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-brand" style="display: flex; justify-content: space-between; align-items: center;">
            <span><?= __('ركيزة | الإدارة', 'Rakeeza | Admin') ?></span>
            <button type="button" class="btn btn-sm btn-outline-secondary mobile-toggle-btn" data-action="toggleSidebar" style="display: none; padding: 2px; border: none;" aria-label="Close menu">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($allowedModules as $modKey => $mod): ?>
                <?php
                    $isActive = ($currentModule === $modKey);
                    $modLabel = $isAr ? $mod['label_ar'] : $mod['label_en'];
                ?>
                <a href="<?= ADMIN_URL . e($mod['href']) ?>" class="<?= $isActive ? 'active' : '' ?>">
                    <?= $mod['icon'] ?>
                    <?= e($modLabel) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <form method="post" action="<?= ADMIN_URL ?>auth/logout" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" style="color:#ef4444; background:none; border:0; cursor:pointer; font:inherit; width:100%; display:flex; align-items:center; gap:0.5rem; padding: 0.5rem 1rem;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                <?= __('تسجيل الخروج', 'Logout') ?>
            </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content animate__animated animate__fadeIn">
        <header class="header-top">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <!-- Mobile Toggle -->
                <button type="button" class="btn btn-outline-primary mobile-toggle-btn" data-action="toggleSidebar" style="display: none; padding: 4px 8px;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="24" height="24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <h1><?= isset($pageTitle) ? e($pageTitle) : __('لوحة تحكم الإدارة', 'Admin Dashboard') ?></h1>
            </div>
            
            <div class="user-info">
                <!-- Theme Toggle -->
                <button data-action="toggleAdminTheme" class="btn btn-sm btn-outline-secondary" style="padding: 4px 8px;" title="<?= __('تبديل المظهر', 'Toggle Theme') ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                </button>
                <!-- Language Toggle -->
                <a href="<?= e(lang_switch_url($isAr ? 'en' : 'ar')) ?>" class="btn btn-sm btn-outline-primary" style="padding: 4px 8px; font-weight: bold; text-decoration: none;">
                    <?= $isAr ? 'EN' : 'عربي' ?>
                </a>
                
                <?php if ($roleBadgeLabel !== ''): ?>
                    <span class="badge badge-success hide-on-mobile"><?= e($roleBadgeLabel) ?></span>
                <?php endif; ?>
                <span class="badge badge-info hide-on-mobile"><?= e(get_username()) ?></span>
            </div>
        </header>
