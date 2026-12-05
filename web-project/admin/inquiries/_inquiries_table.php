<!-- ============================================================
     SECTION 2: INQUIRIES TABLE
     ============================================================ -->
    <div class="section-card gsap-card" style="grid-column: 1 / -1;">
        <div class="section-header">
            <h2><?= __('إدارة الاستفسارات', 'Manage Inquiries') ?></h2>
        </div>
        
        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); color: var(--clr-success); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($successMsg) ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('التاريخ', 'Date') ?></th>
                        <th><?= __('المرسل', 'Sender') ?></th>
                        <th><?= __('البريد الإلكتروني', 'Email') ?></th>
                        <th><?= __('الموضوع', 'Subject') ?></th>
                        <th><?= __('الحالة', 'Status') ?></th>
                        <th><?= __('إجراءات', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inquiries as $i): 
                        $statusColors = [
                            'new' => 'badge-primary',
                            'in_progress' => 'badge-warning',
                            'resolved' => 'badge-success',
                            'archived' => 'badge-secondary'
                        ];
                        $statusLabels = [
                            'new' => __('جديد', 'New'),
                            'in_progress' => __('قيد المعالجة', 'In Progress'),
                            'resolved' => __('محلول', 'Resolved'),
                            'archived' => __('مؤرشف', 'Archived')
                        ];
                    ?>
                    <tr class="gsap-row">
                        <td><?= e(date('Y-m-d H:i', strtotime($i['created_at']))) ?></td>
                        <td><strong><?= e($i['sender_name']) ?></strong></td>
                        <td><?= e($i['sender_email']) ?></td>
                        <td><?= e($i['subject']) ?></td>
                        <td>
                            <span class="badge <?= $statusColors[$i['status']] ?? 'badge-secondary' ?>">
                                <?= $statusLabels[$i['status']] ?? e($i['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button type="button" class="btn btn-outline-primary btn-sm" style="padding: 4px 8px; font-size: 12px;" data-action="viewInquiry" data-args="<?= e(json_encode([[
                                    'id' => $i['id'],
                                    'sender_name' => $i['sender_name'],
                                    'sender_email' => $i['sender_email'],
                                    'sender_phone' => $i['sender_phone'],
                                    'branch' => $i['branch_name_en'] ? ((CURRENT_LANG === 'ar') ? $i['branch_name_ar'] : $i['branch_name_en']) : __('غير محدد', 'Not specified'),
                                    'subject' => $i['subject'],
                                    'message' => $i['message'],
                                    'status' => $i['status'],
                                    'admin_notes' => $i['admin_notes'] ?? ''
                                ]])) ?>">
                                    <?= __('عرض', 'View') ?>
                                </button>
                                
                                <?php if (can_perform_action('inquiries', 'delete_inquiry')): ?>
                                <form method="POST" style="display: inline-block;" data-confirm="<?= e(__('هل أنت متأكد من حذف هذا الاستفسار؟', 'Are you sure you want to delete this inquiry?')) ?>">
                                    <?= csrf_field() ?? '' ?>
                                    <input type="hidden" name="action" value="delete_inquiry">
                                    <input type="hidden" name="inquiry_id" value="<?= $i['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" style="padding: 4px 8px; font-size: 12px;" title="<?= __('حذف', 'Delete') ?>">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($inquiries)): ?>
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 4rem 2rem;">
                            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0.7;">
                                <dotlottie-wc 
                                    src="https://lottie.host/809f6bf3-9189-4171-ab51-87a4197e3a9a/qUj5zY0h0s.json" 
                                    style="width: 200px; height: 200px;" 
                                    autoplay loop>
                                </dotlottie-wc>
                                <p style="margin-top: 1rem; color: #64748B; font-size: 1.1rem;">
                                    <?= __('لا يوجد استفسارات جديدة.', 'No new inquiries found.') ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
