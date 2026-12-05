<!-- ============================================================
     SECTION 2: ROLE-SPECIFIC RECENT ACTIVITY TABLES
     ============================================================ -->
        <div class="dashboard-sections">
            <?php foreach ($dashboardTables as $table): ?>
                <div class="section-card">
                    <div class="section-header">
                        <h2><?= e($table['title']) ?></h2>
                        <a href="<?= e($table['href']) ?>" style="text-decoration:none; color:var(--clr-primary); font-size:0.875rem; font-weight:600;"><?= __('عرض الكل', 'View All') ?> &rarr;</a>
                    </div>
                    <div style="overflow-x:auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <?php foreach ($table['headers'] as $hdr): ?>
                                        <th><?= e($hdr) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($table['rows'])): ?>
                                    <tr>
                                        <td colspan="<?= count($table['headers']) ?>" style="text-align:center; padding:1rem;">
                                            <?= e($table['empty_msg']) ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($table['rows'] as $row): ?>
                                        <tr>
                                            <?php foreach ($row as $cellHtml): ?>
                                                <td><?= $cellHtml ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
