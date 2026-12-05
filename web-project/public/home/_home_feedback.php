<!-- ============================================================
     SECTION 8: VISITOR & PATIENT RATING + FEEDBACK
     ============================================================ -->
<section class="section" id="feedback-section" aria-labelledby="feedback-heading">
    <style nonce="<?= csp_nonce() ?>">
        .feedback-stack {
            display: flex;
            flex-direction: column;
            gap: var(--space-xl);
            align-items: stretch;
        }
        .feedback-submit-wrap {
            width: 100%;
            max-width: 720px;
            margin: 0 auto;
        }
        .feedback-card {
            background: var(--clr-white);
            border: 1px solid var(--clr-border);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
        }
        .feedback-summary-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: var(--space-md);
            padding-bottom: var(--space-md);
            margin-bottom: var(--space-md);
            border-bottom: 1px solid var(--clr-border);
        }
        .feedback-summary-left {
            display: flex;
            align-items: center;
            gap: var(--space-md);
        }
        .star-rating-input {
            display: inline-flex;
            flex-direction: row-reverse;
            gap: 6px;
            margin: var(--space-sm) 0 var(--space-md);
        }
        .star-rating-input input {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
        }
        .star-rating-input label {
            cursor: pointer;
            font-size: 2rem;
            line-height: 1;
            color: #cbd5e1;
            transition: color 0.15s ease, transform 0.15s ease;
            user-select: none;
        }
        .star-rating-input label:hover,
        .star-rating-input label:hover ~ label,
        .star-rating-input input:checked ~ label {
            color: #f59e0b;
            transform: scale(1.08);
        }
        .feedback-avg-score {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--clr-primary);
            line-height: 1;
        }
        .feedback-stars-display {
            color: #f59e0b;
            font-size: 1.2rem;
            letter-spacing: 2px;
        }
        .feedback-slider-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: var(--space-sm);
            margin-bottom: var(--space-md);
        }
        .feedback-slider-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .feedback-slider-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid var(--clr-border);
            background: var(--clr-surface);
            color: var(--clr-primary);
            cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }
        .feedback-slider-btn:hover,
        .feedback-slider-btn:focus-visible {
            background: var(--clr-primary);
            color: var(--clr-white);
            border-color: var(--clr-primary);
            outline: 2px solid var(--clr-accent);
            outline-offset: 2px;
        }
        .feedback-slider-shell {
            position: relative;
        }
        .feedback-slider-viewport {
            overflow-x: auto;
            overflow-y: hidden;
            scroll-behavior: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding: 4px 2px 10px;
            outline: none;
        }
        .feedback-slider-viewport:focus-visible {
            box-shadow: 0 0 0 2px var(--clr-accent);
            border-radius: var(--radius-md);
        }
        .feedback-slider-viewport::-webkit-scrollbar {
            display: none;
        }
        .feedback-slider-shell::after {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            bottom: 10px;
            width: 44px;
            pointer-events: none;
            background: linear-gradient(to right, rgba(255, 255, 255, 0), var(--clr-white));
        }
        .feedback-slider-track {
            display: flex;
            flex-direction: row;
            gap: var(--space-md);
            width: max-content;
            min-width: 100%;
        }
        .feedback-review-item {
            flex: 0 0 360px;
            width: 360px;
            background: var(--clr-surface);
            border: 1px solid var(--clr-border);
            border-radius: var(--radius-md);
            padding: var(--space-md);
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: var(--shadow-xs, 0 1px 2px rgba(0, 0, 0, 0.04));
        }
        @media (max-width: 640px) {
            .feedback-review-item {
                flex: 0 0 260px;
                width: 260px;
            }
        }
        .feedback-review-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .feedback-review-text {
            margin: 0;
            color: var(--clr-dark);
            font-size: 0.92rem;
            line-height: 1.55;
            word-break: break-word;
        }
        .feedback-more-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            margin-top: var(--space-md);
        }
        @media (prefers-reduced-motion: reduce) {
            .feedback-slider-viewport {
                scroll-behavior: auto;
            }
            .star-rating-input label {
                transition: none;
            }
        }
    </style>

    <div class="container">
        <div class="section-header">
            <span class="section-badge"><?= __('آراء الزوار والمرضى', 'Visitor & Patient Feedback') ?></span>
            <h2 id="feedback-heading" class="section-title"><?= __('شاركنا تقييمك لتجربتك', 'Rate Your Experience') ?></h2>
            <p class="section-subtitle"><?= __('تقييمك من 1 إلى 5 نجوم يساعدنا على تحسين خدماتنا باستمرار', 'Your 1–5 star rating helps us continuously improve our care.') ?></p>
        </div>

        <?php if ($fbSucc = get_flash('feedback_success')): ?>
            <div role="alert" style="background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 14px 18px; border-radius: var(--radius-md); margin-bottom: var(--space-lg); font-weight: 600;">
                <?= implode('<br>', array_map('e', $fbSucc)) ?>
            </div>
        <?php endif; ?>

        <?php if ($fbErr = get_flash('feedback_error')): ?>
            <div role="alert" style="background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: var(--radius-md); margin-bottom: var(--space-lg); font-weight: 600;">
                <?= implode('<br>', array_map('e', $fbErr)) ?>
            </div>
        <?php endif; ?>

        <div class="feedback-stack">
            <!-- Top: Centered Rating Summary & Submission Card -->
            <div class="feedback-submit-wrap">
                <div class="feedback-card">
                    <div class="feedback-summary-bar">
                        <div class="feedback-summary-left">
                            <div class="feedback-avg-score">
                                <?= number_format((float)($feedbackSummary['avg_rating'] ?? 0), 1) ?>
                            </div>
                            <div>
                                <div class="feedback-stars-display" aria-hidden="true">
                                    <?php
                                    $roundedAvg = (int) round((float)($feedbackSummary['avg_rating'] ?? 0));
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $roundedAvg ? '&#9733;' : '&#9734;';
                                    }
                                    ?>
                                </div>
                                <div style="color: var(--clr-text-muted); font-size: 0.9rem; margin-top: 2px;">
                                    <?= __('من 5 نجوم بناءً على', 'out of 5 based on') ?>
                                    <strong><?= (int)($feedbackSummary['total_count'] ?? 0) ?></strong>
                                    <?= __('تقييم', 'reviews') ?>
                                </div>
                            </div>
                        </div>
                        <h3 style="margin: 0; color: var(--clr-primary); font-size: 1.15rem;"><?= __('أضف تقييمك', 'Leave a Rating') ?></h3>
                    </div>

                    <?php if (!is_logged_in()): ?>
                        <div style="background: var(--clr-surface); border: 1px solid var(--clr-border); border-radius: var(--radius-md); padding: 10px 12px; margin-bottom: var(--space-md); font-size: 0.86rem; color: var(--clr-dark); line-height: 1.5;">
                            <strong><?= __('ملاحظة:', 'Note:') ?></strong>
                            <?= __('يُفضّل التسجيل أو تسجيل الدخول قبل التقييم إذا أمكن لتوثيق رأيك، أو يمكنك التقييم مباشرة كزائر.', 'Registering or logging in before rating is preferred if possible, or you can rate directly as a guest.') ?>
                            <a href="auth/register" style="color: var(--clr-primary); font-weight: 700; text-decoration: underline; margin-inline-start: 4px;">
                                <?= __('تسجيل حساب', 'Register') ?>
                            </a>
                            /
                            <a href="auth/login" style="color: var(--clr-primary); font-weight: 700; text-decoration: underline;">
                                <?= __('دخول', 'Login') ?>
                            </a>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="./#feedback-section">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit_site_feedback">

                        <div>
                            <label style="display: block; font-weight: 700; color: var(--clr-dark);">
                                <?= __('التقييم (مطلوب)', 'Rating (Required)') ?> <span style="color: var(--clr-danger);">*</span>
                            </label>
                            <div class="star-rating-input" role="radiogroup" aria-label="<?= e(__('التقييم من 1 إلى 5', 'Rating from 1 to 5')) ?>">
                                <?php for ($star = 5; $star >= 1; $star--): ?>
                                    <input type="radio" id="site-star-<?= $star ?>" name="rating" value="<?= $star ?>" <?= $star === 5 ? 'required' : '' ?>>
                                    <label for="site-star-<?= $star ?>" title="<?= $star ?> / 5">&#9733;</label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div style="margin-bottom: var(--space-md);">
                            <label for="site_feedback_branch" style="display: block; font-weight: 600; color: var(--clr-dark); margin-bottom: 6px;">
                                <?= __('الفرع (اختياري)', 'Branch (Optional)') ?>
                            </label>
                            <select id="site_feedback_branch"
                                    name="branch_id"
                                    style="width: 100%; padding: 10px 12px; border: 1px solid var(--clr-border); border-radius: var(--radius-md); font-family: inherit; background: var(--clr-white);">
                                <option value=""><?= __('— اختر الفرع (اختياري) —', '— Select Branch (Optional) —') ?></option>
                                <?php if (!empty($branches)): ?>
                                    <?php foreach ($branches as $br): ?>
                                        <option value="<?= (int)$br['id'] ?>">
                                            <?= e(CURRENT_LANG === 'en' ? $br['name_en'] : $br['name_ar']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div style="margin-bottom: var(--space-md);">
                            <label for="site_feedback_text" style="display: block; font-weight: 600; color: var(--clr-dark); margin-bottom: 6px;">
                                <?= __('ملاحظاتك (اختياري)', 'Your Feedback (Optional)') ?>
                            </label>
                            <textarea id="site_feedback_text"
                                      name="feedback_text"
                                      rows="3"
                                      maxlength="1000"
                                      placeholder="<?= e(__('اكتب رأيك أو اقتراحك هنا...', 'Write your thoughts or suggestions here...')) ?>"
                                      style="width: 100%; padding: 12px; border: 1px solid var(--clr-border); border-radius: var(--radius-md); font-family: inherit; resize: vertical;"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">
                            <?= __('إرسال التقييم', 'Submit Rating') ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Bottom: Horizontal Left-to-Right Feedback Slider -->
            <div class="feedback-card" id="feedbackSliderCard" role="region" aria-roledescription="carousel" aria-label="<?= e(__('أحدث التقييمات', 'Recent Feedback')) ?>">
                <div class="feedback-slider-header">
                    <div>
                        <h3 style="margin: 0; color: var(--clr-primary);"><?= __('أحدث آراء الزوار والمرضى', 'Recent Visitor & Patient Feedback') ?></h3>
                        <p id="feedbackLoadedStatus" style="margin: 4px 0 0; font-size: 0.85rem; color: var(--clr-text-muted);">
                            <?php $totalFb = (int)($feedbackSummary['total_count'] ?? 0); ?>
                            <?= sprintf(__('عرض %d من %d تقييم', 'Showing %d of %d reviews'), count($recentFeedbacks), $totalFb) ?>
                        </p>
                    </div>

                    <?php if (!empty($recentFeedbacks)): ?>
                        <div class="feedback-slider-controls">
                            <button type="button" id="feedbackPrevBtn" class="feedback-slider-btn" aria-label="<?= e(__('التقييم السابق', 'Previous feedback')) ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                            </button>
                            <button type="button" id="feedbackNextBtn" class="feedback-slider-btn" aria-label="<?= e(__('التقييم التالي', 'Next feedback')) ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (empty($recentFeedbacks)): ?>
                    <p style="color: var(--clr-text-muted); margin: var(--space-md) 0; text-align: center;">
                        <?= __('لا توجد تقييمات بعد — كن أول من يقيّم تجربته!', 'No ratings yet — be the first to share your experience!') ?>
                    </p>
                <?php else: ?>
                    <div class="feedback-slider-shell">
                        <div class="feedback-slider-viewport" id="feedbackSliderViewport" dir="ltr" tabindex="0" aria-label="<?= e(__('شريط التقييمات الأفقي', 'Horizontal feedback slider')) ?>">
                            <div class="feedback-slider-track" id="feedbackSliderTrack" dir="ltr">
                                <?php foreach ($recentFeedbacks as $fb): ?>
                                    <article class="feedback-review-item" data-feedback-id="<?= (int)$fb['id'] ?>" dir="<?= CURRENT_LANG === 'en' ? 'ltr' : 'rtl' ?>">
                                        <div class="feedback-review-meta">
                                            <span style="color: #f59e0b; font-size: 1rem;" aria-label="<?= (int)$fb['rating'] ?> / 5">
                                                <?= str_repeat('&#9733;', (int)$fb['rating']) . str_repeat('&#9734;', 5 - (int)$fb['rating']) ?>
                                            </span>
                                            <?php if (!empty($fb['branch_name_ar']) || !empty($fb['branch_name_en'])): ?>
                                                <span class="badge badge-info" style="font-size: 0.72rem;">
                                                    <?= e(CURRENT_LANG === 'en' ? $fb['branch_name_en'] : $fb['branch_name_ar']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($fb['feedback_text'])): ?>
                                            <p class="feedback-review-text"><?= nl2br(e($fb['feedback_text'])) ?></p>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($feedbackNextCursor)): ?>
                        <div class="feedback-more-wrap" id="feedbackMoreWrap">
                            <button type="button"
                                    id="showMoreFeedbackBtn"
                                    class="btn btn-outline-primary"
                                    data-endpoint="<?= e(PUBLIC_URL . 'home/feedback_more') ?>"
                                    data-before-ts="<?= (int)$feedbackNextCursor['before_ts'] ?>"
                                    data-before-id="<?= (int)$feedbackNextCursor['before_id'] ?>"
                                    data-total="<?= (int)$totalFb ?>">
                                <?= __('عرض المزيد من التقييمات', 'Show More Feedbacks') ?>
                            </button>
                            <div id="feedbackMoreError" role="alert" style="display: none; color: var(--clr-danger); font-size: 0.86rem; font-weight: 600;"></div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script nonce="<?= csp_nonce() ?>">
    (function () {
        'use strict';

        var viewport = document.getElementById('feedbackSliderViewport');
        var track = document.getElementById('feedbackSliderTrack');
        var prevBtn = document.getElementById('feedbackPrevBtn');
        var nextBtn = document.getElementById('feedbackNextBtn');
        var showMoreBtn = document.getElementById('showMoreFeedbackBtn');
        var moreWrap = document.getElementById('feedbackMoreWrap');
        var errorEl = document.getElementById('feedbackMoreError');
        var statusEl = document.getElementById('feedbackLoadedStatus');

        if (!viewport || !track) {
            return;
        }

        var isAr = <?= CURRENT_LANG === 'ar' ? 'true' : 'false' ?>;
        var cardDir = isAr ? 'rtl' : 'ltr';
        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var rafId = null;
        var lastFrameTs = null;
        var fractionalScroll = 0;
        var isPaused = false;
        var isLoading = false;
        var autoSpeedPxPerSec = 38;

        var seenIds = new Set();
        track.querySelectorAll('[data-feedback-id]').forEach(function (el) {
            var id = parseInt(el.getAttribute('data-feedback-id'), 10);
            if (id > 0) { seenIds.add(id); }
        });

        function stepAmount() {
            var card = track.querySelector('.feedback-review-item');
            return card ? (card.getBoundingClientRect().width + 16) : 376;
        }

        function slideLeftToRight(dir) {
            var delta = stepAmount() * dir;
            if (dir > 0 && viewport.scrollLeft + viewport.clientWidth >= viewport.scrollWidth - 8) {
                viewport.scrollTo({ left: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
            } else if (dir < 0 && viewport.scrollLeft <= 4) {
                viewport.scrollTo({ left: viewport.scrollWidth, behavior: reducedMotion ? 'auto' : 'smooth' });
            } else {
                viewport.scrollBy({ left: delta, behavior: reducedMotion ? 'auto' : 'smooth' });
            }
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () { slideLeftToRight(-1); });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () { slideLeftToRight(1); });
        }

        viewport.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowRight') {
                ev.preventDefault();
                slideLeftToRight(1);
            } else if (ev.key === 'ArrowLeft') {
                ev.preventDefault();
                slideLeftToRight(-1);
            }
        });

        function stopAuto() {
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            lastFrameTs = null;
        }

        function tickAuto(now) {
            if (reducedMotion || document.hidden || isPaused) {
                stopAuto();
                return;
            }
            if (lastFrameTs === null) {
                lastFrameTs = now;
            }
            var dt = Math.min(0.1, (now - lastFrameTs) / 1000);
            lastFrameTs = now;

            var maxScroll = viewport.scrollWidth - viewport.clientWidth;
            if (maxScroll > 4) {
                fractionalScroll += autoSpeedPxPerSec * dt;
                if (fractionalScroll >= 1) {
                    var stepPx = Math.floor(fractionalScroll);
                    fractionalScroll -= stepPx;
                    if (viewport.scrollLeft + stepPx >= maxScroll) {
                        viewport.scrollLeft = 0;
                    } else {
                        viewport.scrollLeft += stepPx;
                    }
                }
            }
            rafId = requestAnimationFrame(tickAuto);
        }

        function startAuto() {
            if (reducedMotion || rafId !== null || document.hidden || isPaused) {
                return;
            }
            lastFrameTs = null;
            rafId = requestAnimationFrame(tickAuto);
        }

        var sliderCard = document.getElementById('feedbackSliderCard');
        if (sliderCard) {
            sliderCard.addEventListener('mouseenter', function () { isPaused = true; stopAuto(); });
            sliderCard.addEventListener('mouseleave', function () { isPaused = false; startAuto(); });
            sliderCard.addEventListener('focusin', function () { isPaused = true; stopAuto(); });
            sliderCard.addEventListener('focusout', function () { isPaused = false; startAuto(); });
            sliderCard.addEventListener('touchstart', function () { isPaused = true; stopAuto(); }, { passive: true });
            sliderCard.addEventListener('touchend', function () { isPaused = false; startAuto(); }, { passive: true });
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stopAuto();
            } else {
                startAuto();
            }
        });

        startAuto();

        function createFeedbackCard(item) {
            var article = document.createElement('article');
            article.className = 'feedback-review-item';
            article.setAttribute('data-feedback-id', String(item.id));
            article.setAttribute('dir', cardDir);

            var meta = document.createElement('div');
            meta.className = 'feedback-review-meta';

            var ratingVal = Math.max(1, Math.min(5, parseInt(item.rating, 10) || 5));
            var stars = document.createElement('span');
            stars.style.color = '#f59e0b';
            stars.style.fontSize = '1rem';
            stars.setAttribute('aria-label', ratingVal + ' / 5');
            stars.textContent = '\u2605'.repeat(ratingVal) + '\u2606'.repeat(5 - ratingVal);
            meta.appendChild(stars);

            if (item.branch_name && String(item.branch_name).trim() !== '') {
                var badge = document.createElement('span');
                badge.className = 'badge badge-info';
                badge.style.fontSize = '0.72rem';
                badge.textContent = String(item.branch_name);
                meta.appendChild(badge);
            }

            article.appendChild(meta);

            if (item.feedback_text && String(item.feedback_text).trim() !== '') {
                var p = document.createElement('p');
                p.className = 'feedback-review-text';
                p.textContent = String(item.feedback_text);
                article.appendChild(p);
            }

            return article;
        }

        if (showMoreBtn) {
            var defaultLabel = showMoreBtn.textContent.trim();
            var loadingLabel = isAr ? 'جاري التحميل...' : 'Loading...';
            var failLabel = isAr ? 'تعذر تحميل المزيد من التقييمات. يرجى المحاولة مرة أخرى.' : 'Unable to load more feedback. Please try again.';

            showMoreBtn.addEventListener('click', function () {
                if (isLoading) {
                    return;
                }
                isLoading = true;
                showMoreBtn.disabled = true;
                showMoreBtn.textContent = loadingLabel;
                if (errorEl) {
                    errorEl.style.display = 'none';
                    errorEl.textContent = '';
                }

                var endpoint = showMoreBtn.getAttribute('data-endpoint');
                var bTs = showMoreBtn.getAttribute('data-before-ts');
                var bId = showMoreBtn.getAttribute('data-before-id');
                var url = endpoint + '?limit=4&before_ts=' + encodeURIComponent(bTs) + '&before_id=' + encodeURIComponent(bId);

                fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (res) {
                        if (!res.ok) { throw new Error('HTTP ' + res.status); }
                        return res.json();
                    })
                    .then(function (data) {
                        if (!data || data.success !== true || !Array.isArray(data.items)) {
                            throw new Error('Malformed response');
                        }

                        var appended = 0;
                        data.items.forEach(function (item) {
                            var itemId = parseInt(item && item.id, 10);
                            if (itemId > 0 && !seenIds.has(itemId)) {
                                seenIds.add(itemId);
                                track.appendChild(createFeedbackCard(item));
                                appended++;
                            }
                        });

                        var total = (data.pagination && typeof data.pagination.total_count === 'number')
                            ? data.pagination.total_count
                            : parseInt(showMoreBtn.getAttribute('data-total') || String(seenIds.size), 10);

                        if (statusEl) {
                            statusEl.textContent = isAr
                                ? ('عرض ' + seenIds.size + ' من ' + total + ' تقييم')
                                : ('Showing ' + seenIds.size + ' of ' + total + ' reviews');
                        }

                        if (appended > 0) {
                            slideLeftToRight(1);
                        }

                        if (data.has_more && data.pagination && data.pagination.next_before_ts && data.pagination.next_before_id) {
                            showMoreBtn.setAttribute('data-before-ts', String(data.pagination.next_before_ts));
                            showMoreBtn.setAttribute('data-before-id', String(data.pagination.next_before_id));
                            showMoreBtn.disabled = false;
                            showMoreBtn.textContent = defaultLabel;
                        } else if (moreWrap) {
                            moreWrap.style.display = 'none';
                        } else {
                            showMoreBtn.style.display = 'none';
                        }
                    })
                    .catch(function () {
                        if (errorEl) {
                            errorEl.textContent = failLabel;
                            errorEl.style.display = 'block';
                        }
                        showMoreBtn.disabled = false;
                        showMoreBtn.textContent = defaultLabel;
                    })
                    .finally(function () {
                        isLoading = false;
                    });
            });
        }
    })();
    </script>
</section>
