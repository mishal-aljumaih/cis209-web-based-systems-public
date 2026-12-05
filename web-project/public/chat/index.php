<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Dedicated Guest Chatbot Page
 * Description: Standalone WhatsApp Web interface for direct chatting and mobile browser access.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

$pageTitle = t('chatbot.title');
$extraCss = 'components/chatbot.css';

require_once __DIR__ . '/../../includes/layout/header.php';

$chatApiUrl = PUBLIC_URL . 'chat/api';
?>

<div class="chat-fullscreen-page">
    <div class="chat-fullscreen-container" data-api-url="<?= e($chatApiUrl) ?>" role="region" aria-label="<?= e(t('chatbot.title')) ?>">
        <!-- WhatsApp Web Header -->
        <header class="chat-widget__header">
            <div class="chat-widget__brand">
                <div class="chat-widget__avatar" aria-hidden="true">
                    <span>ًںŒ؟</span>
                    <span class="chat-widget__avatar-dot"></span>
                </div>
                <div class="chat-widget__meta">
                    <h1 class="chat-widget__title" style="font-size: 1rem;"><?= e(t('chatbot.title')) ?></h1>
                    <p class="chat-widget__status"><?= e(t('chatbot.subtitle')) ?></p>
                </div>
            </div>
            <div class="chat-widget__actions">
                <!-- Restart Button -->
                <button type="button" class="chat-widget__btn-action" data-chat-action="restart" title="<?= e(t('chatbot.restart')) ?>" aria-label="<?= e(t('chatbot.restart')) ?>">
                    â†»
                </button>
            </div>
        </header>

        <!-- Message Bubbles Scroll Area -->
        <div class="chat-widget__body" tabindex="0" role="log" aria-live="polite"></div>

        <!-- Interactive Quick Replies / Smart Assistant Button -->
        <div class="chat-widget__options" role="group" aria-label="خيارات الرد السريع"></div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>
