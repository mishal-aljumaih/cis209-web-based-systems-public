<!-- ============================================================
     SECTION 1: INQUIRY DETAILS (VIEW / UPDATE)
     ============================================================ -->
    <!-- View/Update Inquiry Card -->
    <div class="section-card gsap-card" style="grid-column: 1 / -1; margin-bottom: var(--space-lg); display: none;" id="viewInquiryCard">
        <div class="section-header">
            <h2><?= __('تفاصيل الاستفسار', 'Inquiry Details') ?></h2>
            <button type="button" data-action="hide" data-target="viewInquiryCard" class="btn btn-outline-secondary btn-sm" aria-label="Close">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form method="POST">
            <?= csrf_field() ?? '' ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="inquiry_id" id="modal_inquiry_id" value="">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('اسم المرسل', 'Sender Name') ?></label>
                    <input type="text" id="modal_sender_name" readonly class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); background: var(--clr-bg-alt);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('البريد الإلكتروني', 'Email') ?></label>
                    <input type="email" id="modal_sender_email" readonly class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); background: var(--clr-bg-alt);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('رقم الهاتف', 'Phone') ?></label>
                    <input type="text" id="modal_sender_phone" readonly class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); background: var(--clr-bg-alt);">
                </div>
                <div>
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الفرع', 'Branch') ?></label>
                    <input type="text" id="modal_branch" readonly class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); background: var(--clr-bg-alt);">
                </div>
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الموضوع', 'Subject') ?></label>
                    <input type="text" id="modal_subject" readonly class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); background: var(--clr-bg-alt);">
                </div>
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('الرسالة', 'Message') ?></label>
                    <textarea id="modal_message" readonly class="form-control" rows="4" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border); background: var(--clr-bg-alt);"></textarea>
                </div>
                
                <div style="grid-column: 1 / -1; padding-top: 1rem; border-top: 1px solid var(--clr-border);">
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('تحديث الحالة', 'Update Status') ?></label>
                    <select name="status" id="modal_status" class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
                        <option value="new"><?= __('جديد', 'New') ?></option>
                        <option value="in_progress"><?= __('قيد المعالجة', 'In Progress') ?></option>
                        <option value="resolved"><?= __('محلول', 'Resolved') ?></option>
                        <option value="archived"><?= __('مؤرشف', 'Archived') ?></option>
                    </select>
                </div>
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; margin-bottom: var(--space-xs); font-weight: bold;"><?= __('ملاحظات الإدارة', 'Admin Notes') ?></label>
                    <textarea name="admin_notes" id="modal_admin_notes" class="form-control" rows="3" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-success">
                <?= __('حفظ التغييرات', 'Save Changes') ?>
            </button>
        </form>
    </div>
