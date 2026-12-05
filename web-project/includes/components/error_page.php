<?php
/**
 * Shared bilingual error page (403 / 404 / 500).
 * Works even when the bootstrap failed: in that case it shows both languages.
 */

require_once dirname(__DIR__, 2) . '/config/constants.php';

function render_error_page(int $code): void
{
    http_response_code($code);
    $ready = function_exists('t') && defined('CURRENT_LANG');

    if ($ready) {
        $lang  = CURRENT_LANG;
        $title = t("error.{$code}_title");
        $text  = t("error.{$code}_text");
        $back  = t('error.back_home');
    } else {
        $ar = require LANG_PATH . '/ar.php';
        $en = require LANG_PATH . '/en.php';
        $lang  = DEFAULT_LANG;
        $title = $ar["error.{$code}_title"] . ' / ' . $en["error.{$code}_title"];
        $text  = $ar["error.{$code}_text"] . ' / ' . $en["error.{$code}_text"];
        $back  = $ar['error.back_home'] . ' / ' . $en['error.back_home'];
    }
    $dir = $lang === 'ar' ? 'rtl' : 'ltr';
    $css = function_exists('asset') ? asset('css/components/error.css') : ASSETS_URL . '/css/components/error.css';
    $icon = function_exists('asset') ? asset('images/main_logo-small.jpg') : ASSETS_URL . '/images/main_logo-small.jpg';
    ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= $dir ?>" data-theme="default">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $code ?> — <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/jpeg" href="<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>">
    <script<?= function_exists('csp_nonce') ? ' nonce="' . csp_nonce() . '"' : '' ?>>
        try { var t = localStorage.getItem('<?= THEME_STORAGE_KEY ?>'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
    </script>
    <link rel="stylesheet" href="<?= htmlspecialchars($css, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <div class="error-box">
        <h1><?= $code ?></h1>
        <h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?></p>
        <a href="<?= htmlspecialchars(PUBLIC_URL, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($back, ENT_QUOTES, 'UTF-8') ?></a>
    </div>
</body>
</html>
<?php
}
