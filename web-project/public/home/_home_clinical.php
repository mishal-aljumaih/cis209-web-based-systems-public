<!-- ============================================================
     SECTION 3: WHY CHOOSE RAKEEZA — 3 BRANCHES
     ============================================================ -->
<?php if (!empty($branches)): ?>
<section class="section section--alt" aria-labelledby="branches-heading">
    <div class="container">
        <div class="section-header">
            <span class="section-badge"><?= __('فروعنا في المنطقة الشرقية', 'Our Branches in the Eastern Province') ?></span>
            <h2 id="branches-heading" class="section-title"><?= __('لماذا مركز ركـيزة؟', 'Why Choose Rakeeza?') ?></h2>
            <p class="section-subtitle"><?= __('ثلاثة فروع متخصصة في  الدمام والظهران والخبر — نوفر لك الرعاية الطبية الأقرب والأشمل', 'Three specialized branches in Dammam, Dhahran, and Al-Khobar — providing you with the closest and most comprehensive medical care.') ?></p>
        </div>

        <div class="grid-3">
            <?php foreach ($branches as $idx => $branch): ?>
            <article class="branch-card card-hover <?= $branch['is_main_branch'] ? 'branch-card--main' : '' ?> stagger-delay-<?= $idx + 1 ?>" data-aos-delay="<?= $idx * 150 ?>">
                <!-- Branch Photo Placeholder -->
                <div style="width: 100%; height: 200px; background: var(--clr-surface-alt); border-radius: var(--radius-md) var(--radius-md) 0 0; overflow: hidden; margin-bottom: var(--space-md); margin-top: calc(var(--space-md) * -1); margin-left: calc(var(--space-md) * -1); margin-right: calc(var(--space-md) * -1); width: calc(100% + var(--space-md) * 2);">
                    <?php
                        $branchImageName = '';
                        $pattern = __DIR__ . '/../../assets/images/branches/' . $branch['code'] . '.*';
                        $files = glob($pattern);
                        if ($files && count($files) > 0) {
                            $branchImageName = basename($files[0]);
                        }
                    ?>
                    <?php if($branchImageName): ?>
                    <img src="<?= ASSETS_URL ?>/images/branches/<?= e($branchImageName) ?>" alt="<?= e(CURRENT_LANG === 'en' ? $branch['name_en'] : $branch['name_ar']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                    <img src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 600'><rect width='800' height='600' fill='%23f3f4f6'/><text x='50%' y='50%' fill='%239ca3af' font-size='40' font-family='sans-serif' text-anchor='middle' dy='.3em'>صورة الفرع / Branch Photo</text></svg>" alt="Placeholder" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php endif; ?>
                </div>

                <h3 class="branch-card__city">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--clr-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 6px;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <?= e(CURRENT_LANG === 'en' ? $branch['name_en'] : $branch['name_ar']) ?>
                </h3>

                <div class="branch-card__info">
                    <div class="branch-card__info-row">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span><?= e(CURRENT_LANG === 'en' ? $branch['address_en'] : $branch['address_ar']) ?></span>
                    </div>
                    <div class="branch-card__info-row">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span dir="ltr"><?= e($branch['operating_hours']) ?></span>
                    </div>
                    <div class="branch-card__info-row">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span dir="ltr"><?= e($branch['phone']) ?></span>
                    </div>
                </div>

                <div style="display: flex; gap: var(--space-sm); flex-wrap: wrap;">
                    <a href="booking/?branch_id=<?= (int)$branch['id'] ?>" class="btn btn-primary btn-sm">
                        <?= __('احجز موعد', 'Book') ?>
                    </a>
                    <a href="https://maps.google.com/?q=<?= e($branch['latitude']) ?>,<?= e($branch['longitude']) ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="btn btn-outline-primary btn-sm">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <?= __('الخريطة', 'Map') ?>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ============================================================
     SECTION 4: CLINICAL SERVICES GRID
     ============================================================ -->
<?php if (!empty($services)): ?>
<section class="section" aria-labelledby="services-heading">
    <div class="container">
        <div class="section-header">
            <span class="section-badge"><?= __('خدماتنا العلاجية', 'Our Clinical Services') ?></span>
            <h2 id="services-heading" class="section-title"><?= __('خدمات التأهيل والعلاج الطبيعي', 'Rehabilitation & Physiotherapy Services') ?></h2>
            <p class="section-subtitle"><?= __('برامج علاجية متخصصة مصممة لتلبية احتياجات كل مريض — من التشخيص الأولي إلى التعافي الكامل', 'Specialized treatment programs designed to meet the needs of every patient — from initial diagnosis to full recovery.') ?></p>
        </div>

        <div class="grid-4">
            <?php foreach ($services as $idx => $service):
                $iconData = $serviceIcons[$service['code']] ?? ['class' => 'eval', 'icon' => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>'];
            ?>
            <article class="service-card card-hover stagger-delay-<?= $idx + 1 ?>" data-aos-delay="<?= $idx * 120 ?>">
                <div class="service-card__icon service-card__icon--<?= e($iconData['class']) ?>" aria-hidden="true">
                    <?= $iconData['icon'] ?>
                </div>
                <h3 class="service-card__title"><?= e(CURRENT_LANG === 'en' ? $service['title_en'] : $service['title_ar']) ?></h3>
                <p class="service-card__desc"><?= e(CURRENT_LANG === 'en' ? $service['description_en'] : $service['description_ar']) ?></p>
                <div class="service-card__meta">
                    <span class="service-card__price"><?= format_price($service['price_sar']) ?></span>
                    <span class="service-card__duration">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 4px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <?= (int)$service['session_duration_minutes'] ?> <?= __('دقيقة', 'mins') ?>
                    </span>
                </div>
                <a href="booking/?service_id=<?= (int)$service['id'] ?>" class="btn btn-primary btn-sm" style="margin-top: var(--space-md); width: 100%; justify-content: center;">
                    <?= __('احجز هذه الخدمة', 'Book this Service') ?>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ============================================================
     SECTION 5: FEATURED DOCTORS & QUICK BOOKING
     ============================================================ -->
<?php if (!empty($doctors)): ?>
<section class="section section--alt" aria-labelledby="doctors-heading">
    <div class="container">
        <div class="section-header">
            <span class="section-badge"><?= __('الفريق الطبي', 'Medical Team') ?></span>
            <h2 id="doctors-heading" class="section-title"><?= __('أطباؤنا المتخصصون', 'Our Specialists') ?></h2>
            <p class="section-subtitle"><?= __('فريق من الاستشاريين والأخصائيين المعتمدين بخبرات طبية محلية ودولية', 'A team of certified consultants and specialists with local and international medical expertise.') ?></p>
        </div>

        <div class="swiper doctorsSwiper">
            <div class="swiper-wrapper">
                <?php foreach ($doctors as $idx => $doctor): 
                    $docName = CURRENT_LANG === 'en' ? $doctor['name_en'] : $doctor['name_ar'];
                ?>
                <div class="swiper-slide">
                    <article class="doctor-card card-hover" data-aos-delay="<?= $idx * 150 ?>">
                        <!-- Doctor Photo -->
                        <div class="doctor-card__photo" role="img" aria-label="<?= e($docName) ?>">
                            <?php if (!empty($doctor['profile_photo']) && $doctor['profile_photo'] !== 'default_doctor.jpg'): ?>
                                <img src="<?= ASSETS_URL ?>/images/therapists/<?= e($doctor['profile_photo']) ?>" alt="<?= e($docName) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,0.6); font-size: 4rem; font-weight: 700;">
                                    <?= mb_substr($docName, 0, 1, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="doctor-card__body">
                            <h3 class="doctor-card__name"><?= e($docName) ?></h3>
                            <p class="doctor-card__specialty"><?= e(CURRENT_LANG === 'en' ? $doctor['specialty_en'] : $doctor['specialty_ar']) ?></p>

                            <div class="doctor-card__details">
                                <div class="doctor-card__detail">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 6 3 6 3s3 0 6-3v-5"/></svg>
                                    <span><?= e($doctor['qualification']) ?></span>
                                </div>
                                <div class="doctor-card__detail">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                                    <span><?= (int)$doctor['years_experience'] ?> <?= __('سنوات خبرة', 'Years Exp') ?></span>
                                </div>
                                <div class="doctor-card__detail">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span><?= e(CURRENT_LANG === 'en' ? $doctor['branch_name_en'] : $doctor['branch_name_ar']) ?> — <?= e($doctor['city']) ?></span>
                                </div>
                                <div class="doctor-card__detail">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                    <span><?= e($doctor['languages']) ?></span>
                                </div>
                            </div>

                            <?php
                            $statusClass = $doctor['availability_status'] === 'available' ? 'badge-success' : 'badge-warning';
                            $statusText  = $doctor['availability_status'] === 'available' ? __('متاح للحجز', 'Available') : __('غير متاح حالياً', 'Unavailable');
                            ?>
                            <span class="badge <?= $statusClass ?>" style="margin-bottom: var(--space-md);">
                                <?= $statusText ?>
                            </span>

                            <?php if ($doctor['availability_status'] === 'available'): ?>
                                <a href="booking/?therapist_id=<?= (int)$doctor['id'] ?>"
                                   class="btn btn-primary btn-sm"
                                   style="width: 100%; justify-content: center;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <?= __('احجز موعدك الآن', 'Book Now') ?>
                                </a>
                            <?php else: ?>
                                <a href="doctors/"
                                   class="btn btn-outline-primary btn-sm"
                                   style="width: 100%; justify-content: center;">
                                    <?= __('عرض الأخصائيين المتاحين', 'View available therapists') ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
        </div>

        <div class="text-center" style="margin-top: var(--space-2xl);">
            <a href="doctors/" class="btn btn-outline-primary">
                <?= __('عرض جميع الأطباء', 'View All Doctors') ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>





