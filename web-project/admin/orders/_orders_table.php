<!-- ============================================================
     SECTION 1: ORDERS TABLE
     ============================================================ -->
    <div class="section-card gsap-card" style="grid-column: 1 / -1;">
        <div class="section-header">
            <h2><?= __('إدارة الطلبات', 'Manage Orders') ?></h2>
        </div>
        
        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); color: var(--clr-success); padding: var(--space-md); border-radius: var(--radius-md); margin-bottom: var(--space-lg);">
                <?= e($successMsg) ?>
            </div>
        <?php endif; ?>

        <form method="GET" action="./" style="display: flex; gap: 8px; margin-bottom: var(--space-md); flex-wrap: wrap;">
            <input type="search" name="q" value="<?= e($searchQuery ?? '') ?>" class="form-control"
                   placeholder="<?= __('ابحث برقم الطلب أو اسم العميل أو الجوال أو الحالة...', 'Search by order ref, customer, phone or status...') ?>"
                   style="flex: 1; min-width: 200px; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
            <button type="submit" class="btn btn-primary btn-sm"><?= __('بحث', 'Search') ?></button>
            <?php if (!empty($searchQuery)): ?>
                <a href="./" class="btn btn-outline-secondary btn-sm"><?= __('مسح', 'Clear') ?></a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= __('التاريخ', 'Date') ?></th>
                        <th><?= __('رقم الطلب', 'Order Ref') ?></th>
                        <th><?= __('العميل', 'Customer') ?></th>
                        <th><?= __('نوع التوصيل', 'Delivery Type') ?></th>
                        <th><?= __('الإجمالي', 'Total') ?></th>
                        <th><?= __('طريقة الدفع', 'Payment') ?></th>
                        <th><?= __('حالة الطلب', 'Status') ?></th>
                        <th><?= __('إجراءات', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): 
                        $statusColors = [
                            'processing' => 'badge-warning',
                            'ready_for_pickup' => 'badge-info',
                            'out_for_delivery' => 'badge-primary',
                            'completed' => 'badge-success',
                            'cancelled' => 'badge-danger'
                        ];
                        $statusLabels = [
                            'processing' => __('قيد المعالجة', 'Processing'),
                            'ready_for_pickup' => __('جاهز للاستلام', 'Ready for Pickup'),
                            'out_for_delivery' => __('في الطريق', 'Out for Delivery'),
                            'completed' => __('مكتمل', 'Completed'),
                            'cancelled' => __('ملغى', 'Cancelled')
                        ];
                        
                        $paymentLabels = [
                            'mada' => 'Mada',
                            'apple_pay' => 'Apple Pay',
                            'cash_on_pickup' => __('الدفع عند الاستلام', 'Cash on Pickup')
                        ];
                        
                        $deliveryLabels = [
                            'clinic_pickup' => __('استلام من الفرع', 'Clinic Pickup'),
                            'home_delivery' => __('توصيل للمنزل', 'Home Delivery')
                        ];
                    ?>
                    <tr class="gsap-row">
                        <td><?= e(date('Y-m-d H:i', strtotime($o['created_at']))) ?></td>
                        <td><strong><?= e($o['order_reference']) ?></strong></td>
                        <td>
                            <?= e($o['customer_name']) ?><br>
                            <small><?= e($o['customer_phone']) ?></small>
                        </td>
                        <td>
                            <?= $deliveryLabels[$o['delivery_type']] ?? e($o['delivery_type']) ?>
                            <?php if ($o['delivery_type'] === 'clinic_pickup' && $o['pickup_branch_name_en']): ?>
                                <br><small class="text-muted"><?= e((CURRENT_LANG === 'ar') ? $o['pickup_branch_name_ar'] : $o['pickup_branch_name_en']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= number_format($o['total_sar'], 2) ?> SAR</td>
                        <td>
                            <?= $paymentLabels[$o['payment_method']] ?? e($o['payment_method']) ?><br>
                            <span class="badge <?= $o['payment_status'] === 'paid' ? 'badge-success' : ($o['payment_status'] === 'failed' ? 'badge-danger' : 'badge-warning') ?>">
                                <?= e($o['payment_status']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $statusColors[$o['order_status']] ?? 'badge-secondary' ?>">
                                <?= $statusLabels[$o['order_status']] ?? e($o['order_status']) ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" style="display: flex; gap: 4px; align-items: center;">
                                <?= csrf_field() ?? '' ?>
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                
                                <select name="status" class="form-select form-select-sm" style="padding: 4px; font-size: 12px; border-radius: 4px;" data-change="submitForm">
                                    <option value="" disabled selected><?= __('تغيير الحالة', 'Change Status') ?></option>
                                    <?php foreach ($statusLabels as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= $o['order_status'] === $val ? 'disabled' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 4rem 2rem;">
                            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0.7;">
                                <dotlottie-wc 
                                    src="https://lottie.host/809f6bf3-9189-4171-ab51-87a4197e3a9a/qUj5zY0h0s.json" 
                                    style="width: 200px; height: 200px;" 
                                    autoplay loop>
                                </dotlottie-wc>
                                <p style="margin-top: 1rem; color: #64748B; font-size: 1.1rem;">
                                    <?= __('لا يوجد طلبات حالياً.', 'No orders found.') ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
