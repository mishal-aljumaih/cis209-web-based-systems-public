<?php
/**
 * Layout section: <head> contents.
 * Vars: $pageTitle (string|null), $extraCss (string|null, file under assets/css/)
 */
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e(t('brand.name')) ?> — <?= e(t('meta.description')) ?>">
    <?= csrf_meta() ?>

    <title><?= e($pageTitle ?? t('brand.name')) ?></title>

    <?php
    $_faviconUrl   = asset('images/main_logo-small.jpg');
    $_reqHost      = $_SERVER['HTTP_HOST'] ?? '';
    $_isPublicHost = $_reqHost !== '' && !in_array(strtolower($_reqHost), ['cis209.local', 'localhost', '127.0.0.1'], true);
    $_isHttps      = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $_publicOrigin = $_isPublicHost ? (($_isHttps ? 'https://' : 'http://') . $_reqHost) : 'https://www.rakeeza.me';
    $_logoAbsUrl   = $_publicOrigin . $_faviconUrl;
    $_pageTitleStr = $pageTitle ?? t('brand.name');
    $_pageDescStr  = t('brand.name') . ' — ' . t('meta.description');
    ?>
    <!-- Favicon & App Icon -->
    <link rel="icon" type="image/jpeg" href="<?= e($_faviconUrl) ?>">
    <link rel="shortcut icon" type="image/jpeg" href="<?= e($_faviconUrl) ?>">
    <link rel="apple-touch-icon" href="<?= e($_faviconUrl) ?>">

    <!-- Open Graph / Search & Social Preview -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(t('brand.name')) ?>">
    <meta property="og:title" content="<?= e($_pageTitleStr) ?>">
    <meta property="og:description" content="<?= e($_pageDescStr) ?>">
    <meta property="og:url" content="<?= e($_publicOrigin . ($_SERVER['REQUEST_URI'] ?? '/')) ?>">
    <meta property="og:image" content="<?= e($_logoAbsUrl) ?>">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= e($_pageTitleStr) ?>">
    <meta name="twitter:description" content="<?= e($_pageDescStr) ?>">
    <meta name="twitter:image" content="<?= e($_logoAbsUrl) ?>">

    <!-- Structured Data (Search Engine Organization/Clinic Logo) -->
    <script type="application/ld+json" nonce="<?= csp_nonce() ?>">
        <?= json_encode([
            '@context' => 'https://schema.org',
            '@type'    => 'MedicalClinic',
            'name'     => t('brand.name'),
            'url'      => $_publicOrigin . '/',
            'logo'     => $_logoAbsUrl,
            'image'    => $_logoAbsUrl,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
    </script>

    <!-- Apply saved theme before first paint (no flash) -->
    <script nonce="<?= csp_nonce() ?>">
        (function () {
            try {
                var t = localStorage.getItem('<?= THEME_STORAGE_KEY ?>');
                if (t) document.documentElement.setAttribute('data-theme', t);
            } catch (err) { /* storage blocked: keep defaults */ }
        })();
    </script>

    <!-- Google Fonts: IBM Plex Sans Arabic (Arabic + Latin) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= asset('css/base/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layout/accessibility.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/store.css') ?>">
    <?php if (!empty($extraCss)): ?>
        <link rel="stylesheet" href="<?= asset('css/' . $extraCss) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.css">

    <!-- Shared layout styles load last so they keep priority over page styles -->
    <link rel="stylesheet" href="<?= asset('css/layout/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layout/footer.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components/chatbot.css') ?>">
    <script src="<?= asset('js/layout/nav.js') ?>" defer></script>
