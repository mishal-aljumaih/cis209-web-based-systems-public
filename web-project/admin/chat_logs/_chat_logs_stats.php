<?php
/**
 * Admin AI Chat Logs - Metrics Overview Cards
 */
?>
<!-- Metrics Overview Cards -->
<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="card stat-card" style="padding: 1.25rem;">
        <div class="text-muted" style="font-size: 0.8125rem; font-weight: 600;"><?= __('استعلامات اليوم', 'Queries Today') ?></div>
        <div style="font-size: 1.75rem; font-weight: 700; color: var(--clr-primary); margin-top: 0.25rem;">
            <?= number_format($stats['today_total']) ?>
        </div>
        <div style="font-size: 0.75rem; color: var(--clr-text-muted); margin-top: 0.25rem;">
            <?= number_format($stats['active_users_today']) ?> <?= __('مرضى نشطين اليوم', 'active patients today') ?>
        </div>
    </div>

    <div class="card stat-card" style="padding: 1.25rem;">
        <div class="text-muted" style="font-size: 0.8125rem; font-weight: 600;"><?= __('الطبقة A (قاعدة البيانات)', 'Layer A (MySQL)') ?></div>
        <div style="font-size: 1.75rem; font-weight: 700; color: #0284c7; margin-top: 0.25rem;">
            <?= number_format($stats['layer_a']) ?>
        </div>
        <div style="font-size: 0.75rem; color: #0369a1; margin-top: 0.25rem;">
            <?= __('استعلامات مواعيد وطلبات مباشرة', 'Direct appointments & orders queries') ?>
        </div>
    </div>

    <div class="card stat-card" style="padding: 1.25rem;">
        <div class="text-muted" style="font-size: 0.8125rem; font-weight: 600;"><?= __('الطبقة B (Gemini AI)', 'Layer B (Gemini AI)') ?></div>
        <div style="font-size: 1.75rem; font-weight: 700; color: #059669; margin-top: 0.25rem;">
            <?= number_format($stats['layer_b']) ?>
        </div>
        <div style="font-size: 0.75rem; color: #047857; margin-top: 0.25rem;">
            <?= number_format($stats['tokens_today']) ?> <?= __('رمز (Tokens) اليوم', 'tokens used today') ?>
        </div>
    </div>

    <div class="card stat-card" style="padding: 1.25rem;">
        <div class="text-muted" style="font-size: 0.8125rem; font-weight: 600;"><?= __('حالة اتصال Google AI', 'Google AI Status') ?></div>
        <div style="font-size: 1.25rem; font-weight: 700; margin-top: 0.5rem;">
            <?php if (!empty(secret('gemini_api_key')) && secret('gemini_api_key') !== 'AIzaSy_YOUR_API_KEY_HERE'): ?>
                <span style="color: #10B981; display: inline-flex; align-items: center; gap: 4px;">● <?= __('مفتاح API متصل', 'API Key Configured') ?></span>
            <?php else: ?>
                <span style="color: #F59E0B; display: inline-flex; align-items: center; gap: 4px;">⚠️ <?= __('في انتظار المفتاح', 'Pending API Key') ?></span>
            <?php endif; ?>
        </div>
        <div style="font-size: 0.75rem; color: var(--clr-text-muted); margin-top: 0.25rem;">
            <?= __('مخزن في secrets/ خارج web-root', 'Stored in secrets/ outside web-root') ?>
        </div>
    </div>
</div>
