<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Shared Layout
 * Description: Public page header. Composes the layout sections from includes/layout/
 *              (_head, _topbar, _navbar). Each section is isolated by render_partial(),
 *              so one broken section does not take down the page.
 *
 * Optional page variables (set BEFORE requiring this file):
 *   $pageTitle   string  <title> text
 *   $extraCss    string  extra stylesheet under assets/css/
 *   $currentPage string  nav highlight: home|doctors|booking|store|exercises|contact
 */

require_once dirname(__DIR__) . '/bootstrap.php';

if (function_exists('detect_booking_dropoff_if_left')) {
    detect_booking_dropoff_if_left();
}

$layoutVars = [
    'pageTitle'   => $pageTitle ?? null,
    'extraCss'    => $extraCss ?? null,
    'currentPage' => $currentPage ?? '',
];
?>
<!DOCTYPE html>
<html lang="<?= e(CURRENT_LANG) ?>" dir="<?= lang_dir() ?>" data-theme="default">
<head>
<?php render_partial(__DIR__ . '/_head.php', $layoutVars); ?>
</head>
<body>

<a href="#main-content" class="skip-link"><?= e(t('common.skip_to_main')) ?></a>

<?php render_partial(__DIR__ . '/_navbar.php', $layoutVars); ?>

<main id="main-content">
