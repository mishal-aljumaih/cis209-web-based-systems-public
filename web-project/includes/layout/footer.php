<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Shared Layout
 * Description: Public page footer. Closes <main>, then renders the footer content and
 *              script sections from includes/layout/ (isolated by render_partial()).
 *
 * Optional page variable: $extraJs (script under assets/js/)
 */
?>
</main><!-- End #main-content -->

<?php
// Floating chatbot widget on all public pages except dedicated chat page
$_currScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (!str_contains($_currScript, 'chat/index.php')) {
    render_partial(dirname(__DIR__) . '/components/chatbot.php');
}
?>

<?php render_partial(__DIR__ . '/_footer_main.php'); ?>
<?php render_partial(__DIR__ . '/_footer_scripts.php', ['extraJs' => $extraJs ?? null]); ?>

</body>
</html>
