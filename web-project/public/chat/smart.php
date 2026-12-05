<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Logged-in Smart Hybrid Assistant
 * Description: Interactive AI assistant combining Layer A (deterministic clinical queries)
 *              and Layer B (Gemini GenAI). Strictly requires patient login.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

require_login();

$userId = (int)$_SESSION['user_id'];
$userName = (string)($_SESSION['user_name'] ?? t('brand.short'));
$pageTitle = t('chatbot.smart_title');
$extraCss = 'components/chatbot.css';
$extraJs = 'components/smart_chat.js';

$pdo = db();
$stmt = $pdo->prepare('SELECT message_count FROM chat_usage WHERE user_id = ? AND usage_date = CURDATE() LIMIT 1');
$stmt->execute([$userId]);
$usedCount = (int)$stmt->fetchColumn();
$limit = 20;
$remaining = max(0, $limit - $usedCount);

require_once __DIR__ . '/../../includes/layout/header.php';

$smartApiUrl = PUBLIC_URL . 'chat/smart_api';
$lang = current_lang();
$isAr = ($lang === 'ar');
?>

<div class="chat-fullscreen-page">
    <div id="rakeeza-smart-chat" class="chat-fullscreen-container" data-api-url="<?= e($smartApiUrl) ?>" data-csrf="<?= csrf_token() ?>" role="region" aria-label="<?= e(t('chatbot.smart_title')) ?>">
        <!-- Smart Assistant Header -->
        <header class="chat-widget__header">
            <div class="chat-widget__brand">
                <div class="chat-widget__avatar" aria-hidden="true">
                    <span>âœ¨</span>
                    <span class="chat-widget__avatar-dot"></span>
                </div>
                <div class="chat-widget__meta">
                    <h1 class="chat-widget__title" style="font-size: 1.0625rem;"><?= e(t('chatbot.smart_title')) ?></h1>
                    <p class="chat-widget__status"><?= e(t('chatbot.smart_subtitle')) ?></p>
                </div>
            </div>
            <div class="chat-widget__actions">
                <span id="smart-quota-badge" class="chat-smart-cta__badge" style="background: rgba(255,255,255,0.2); font-weight: normal; font-size: 0.75rem;">
                    <?= e(t('chatbot.quota_badge', ['remaining' => $remaining, 'limit' => $limit])) ?>
                </span>
            </div>
        </header>

        <!-- Messages Area -->
        <div class="chat-widget__body" tabindex="0" role="log" aria-live="polite">
            <!-- Initial Greeting -->
            <div class="chat-bubble chat-bubble--bot">
                <span class="chat-bubble__badge chat-bubble__badge--gemini">
                    <?= $isAr ? '✨ المساعد الذكي' : '✨ Smart Assistant' ?>
                </span>
                <div class="chat-bubble__text">
                    <?php if ($isAr): ?>
مرحباً بك يا <?= e($userName) ?>! 🌿 أنا مساعدك السريري الذكي لمركز ركيزة.

يمكنك سؤالي عن:
• **مواعيدك القادمة:** اسأل "ما هي مواعيدي؟" وسأجلب لك تفاصيل حجزك فوراً.
• **طلباتك الطبية:** اسأل "أين وصلت طلباتي؟" وسأعرض لك حالة شحنتك وأجهزتك.
• **الاستشارات التأهيلية:** استفسر عن وضعيات الجلوس السليمة، إرشادات تخفيف الشد العضلي، أو تمارين التأهيل المنزلي.

*أنا هنا لمساعدتك على مدار الساعة!*
                    <?php else: ?>
Hello, <?= e($userName) ?>! ًںŒ؟ I am your Clinical Assistant at Rakeeza Physio Center.

You can ask me about:
â€¢ **Your appointments:** Type "What are my appointments?" for instant booking details.
â€¢ **Your store orders:** Type "Where is my order?" to track purchases and equipment.
â€¢ **Rehab guidance:** Inquire about ergonomic posture, muscle relief, or home rehab exercises.

*I am here to guide your recovery 24/7!*
                    <?php endif; ?>
                </div>
                <div class="chat-bubble__footer">
                    <span><?= date('H:i') ?></span>
                </div>
            </div>
        </div>

        <!-- Quick Prompt Chips -->
        <div class="smart-chips-bar" role="group" aria-label="اقتراحات سريعة">
            <button type="button" class="smart-quick-chip" data-prompt="<?= $isAr ? 'ما هي مواعيدي القادمة؟' : 'What are my upcoming appointments?' ?>">
                <?= e(t('chatbot.quick_prompt_appointments')) ?>
            </button>
            <button type="button" class="smart-quick-chip" data-prompt="<?= $isAr ? 'أين وصلت طلباتي من المتجر الطبي؟' : 'What is the status of my orders?' ?>">
                <?= e(t('chatbot.quick_prompt_orders')) ?>
            </button>
            <button type="button" class="smart-quick-chip" data-prompt="<?= $isAr ? 'كيف أخفف آلام أسفل الظهر الناتجة عن الجلوس الطويل؟' : 'How can I relieve lower back pain from sitting?' ?>">
                <?= e(t('chatbot.quick_prompt_backpain')) ?>
            </button>
            <button type="button" class="smart-quick-chip" data-prompt="<?= $isAr ? 'ما هي فوائد تمارين التأهيل والعلاج المائي؟' : 'What are the benefits of hydrotherapy and rehab exercises?' ?>">
                <?= e(t('chatbot.quick_prompt_exercises')) ?>
            </button>
        </div>

        <!-- Input Bar -->
        <div class="smart-input-box">
            <form id="smart-chat-form" class="smart-input-form" autocomplete="off">
                <input
                    type="text"
                    id="smart-chat-input"
                    class="smart-input-field"
                    placeholder="<?= e(t('chatbot.input_placeholder')) ?>"
                    maxlength="500"
                    required
                >
                <button type="submit" class="smart-btn-send">
                    <span><?= e(t('chatbot.send')) ?></span>
                    <span aria-hidden="true">â†—</span>
                </button>
            </form>
            <div class="smart-meta-bar">
                <span><?= $isAr ? 'اضغط Enter للإرسال' : 'Press Enter to send' ?></span>
                <span id="smart-char-count">0 / 500</span>
            </div>
        </div>

        <!-- Fixed Medical Disclaimer -->
        <footer class="smart-disclaimer-bar">
            <?= e(t('chatbot.disclaimer_text')) ?>
        </footer>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>
