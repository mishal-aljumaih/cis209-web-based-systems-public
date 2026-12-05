<?php
/**
 * Admin AI Chat Logs - Audit Log Table
 */
?>
<!-- Audit Log Table -->
<div class="card" style="padding: 0; overflow: hidden;">
    <div style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--clr-border); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 1rem;"><?= __('سجل المحادثات الحديثة', 'Recent Conversation Logs') ?> (<?= count($logs) ?>)</h3>
        <span class="text-muted" style="font-size: 0.8125rem;"><?= __('حد العرض الأحدث: 100 رسالة', 'Displaying latest 100 records') ?></span>
    </div>

    <div class="table-responsive">
        <table class="data-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--clr-surface); text-align: start; border-bottom: 1px solid var(--clr-border);">
                    <th style="padding: 0.75rem 1rem;">#</th>
                    <th style="padding: 0.75rem 1rem;"><?= __('المريض', 'Patient') ?></th>
                    <th style="padding: 0.75rem 1rem; width: 30%;"><?= __('سؤال المريض', 'Patient Query') ?></th>
                    <th style="padding: 0.75rem 1rem; width: 35%;"><?= __('رد المساعد الذكي', 'Assistant Reply') ?></th>
                    <th style="padding: 0.75rem 1rem; text-align: center;"><?= __('الطبقة', 'Layer') ?></th>
                    <th style="padding: 0.75rem 1rem;"><?= __('الوقت', 'Time') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" style="padding: 2.5rem; text-align: center; color: var(--clr-text-muted);">
                            <?= __('لا توجد سجلات محادثات تطابق معايير البحث الحالية.', 'No chat logs found matching your filters.') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr style="border-bottom: 1px solid var(--clr-border);">
                            <td style="padding: 0.75rem 1rem; font-family: monospace; color: var(--clr-text-muted);">
                                <?= $log['id'] ?>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <strong><?= e($log['patient_name']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--clr-text-muted);"><?= e($log['patient_email']) ?></div>
                            </td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.875rem;">
                                <div style="background: var(--clr-light); padding: 6px 10px; border-radius: var(--radius-sm); border: 1px solid var(--clr-border);">
                                    <?= nl2br(e($log['message'])) ?>
                                </div>
                            </td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.875rem;">
                                <div style="max-height: 120px; overflow-y: auto; line-height: 1.45; color: var(--clr-text);">
                                    <?= nl2br(e($log['reply'])) ?>
                                </div>
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: center;">
                                <?php if ($log['layer_used'] === 'keyword'): ?>
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                                        Layer A (MySQL)
                                    </span>
                                <?php elseif ($log['layer_used'] === 'gemini'): ?>
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: #d1fae5; color: #047857; border: 1px solid #a7f3d0;">
                                        Layer B (Gemini)
                                    </span>
                                    <?php if ($log['tokens_used'] > 0): ?>
                                        <div style="font-size: 0.6875rem; color: #059669; margin-top: 2px;">
                                            <?= $log['tokens_used'] ?> tokens
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                        Fallback
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.8125rem; color: var(--clr-text-muted); white-space: nowrap;">
                                <?= date('Y-m-d H:i', strtotime($log['created_at'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
