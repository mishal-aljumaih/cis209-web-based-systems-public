<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Chatbot Widget
 * Description: Floating WhatsApp-style guest assistant widget markup.
 *              Included across public pages before footer scripts.
 */

declare(strict_types=1);

$chatApiUrl = PUBLIC_URL . 'chat/api';
$chatFullscreenUrl = PUBLIC_URL . 'chat/';
?>
<!-- Floating Chatbot Launcher -->
<div class="chat-launcher" role="region" aria-label="<?= e(t('chatbot.launcher_label')) ?>">
    <span class="chat-launcher__tooltip"><?= e(t('chatbot.launcher_tooltip')) ?></span>
    <button type="button" class="chat-launcher__btn" aria-label="<?= e(t('chatbot.open_chat')) ?>" aria-expanded="false" aria-controls="rakeeza-chat-widget">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 2C6.477 2 2 6.141 2 11.25c0 2.637 1.206 5.015 3.16 6.697-.183 1.543-.787 3.013-1.782 4.195a.75.75 0 0 0 .742 1.228c2.427-.478 4.417-1.636 5.626-2.585.733.15 1.49.23 2.254.23 5.523 0 10-4.141 10-9.25S17.523 2 12 2Zm-3.5 10a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5Zm3.5 0a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5Zm3.5 0a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5Z"/>
        </svg>
        <span class="chat-launcher__ping" aria-hidden="true"></span>
    </button>
</div>

<!-- WhatsApp-Style Chat Widget Window -->
<aside id="rakeeza-chat-widget" class="chat-widget" data-api-url="<?= e($chatApiUrl) ?>" aria-label="<?= e(t('chatbot.title')) ?>">
    <!-- Header -->
    <header class="chat-widget__header">
        <div class="chat-widget__brand">
            <div class="chat-widget__avatar" aria-hidden="true">
                <span>🌿</span>
                <span class="chat-widget__avatar-dot"></span>
            </div>
            <div class="chat-widget__meta">
                <h3 class="chat-widget__title"><?= e(t('chatbot.title')) ?></h3>
                <p class="chat-widget__status"><?= e(t('chatbot.subtitle')) ?></p>
            </div>
        </div>
        <div class="chat-widget__actions">
            <!-- Restart Button -->
            <button type="button" class="chat-widget__btn-action" data-chat-action="restart" title="<?= e(t('chatbot.restart')) ?>" aria-label="<?= e(t('chatbot.restart')) ?>">
                ↻
            </button>
            <!-- Fullscreen direct page link -->
            <a href="<?= e($chatFullscreenUrl) ?>" class="chat-widget__btn-action" title="<?= e(t('chatbot.full_screen')) ?>" aria-label="<?= e(t('chatbot.full_screen')) ?>">
                ↗
            </a>
            <!-- Close Button -->
            <button type="button" class="chat-widget__btn-action" data-chat-action="close" title="<?= e(t('chatbot.close')) ?>" aria-label="<?= e(t('chatbot.close')) ?>">
                ✕
            </button>
        </div>
    </header>

    <!-- Message Bubbles Scroll Area -->
    <div class="chat-widget__body" tabindex="0" role="log" aria-live="polite"></div>

    <!-- Quick Reply Decision Tree Options & Smart Assistant CTA -->
    <div class="chat-widget__options" role="group" aria-label="خريطة الخيارات التفاعلية"></div>
</aside>
