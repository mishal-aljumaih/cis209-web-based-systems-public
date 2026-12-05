<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / Rehab Player
 * Description: Single exercise video player view featuring step-by-step instructions,
 *              target muscles, recommended sets and reps, medical precautions,
 *              and 1-click cross-sell links to related rehabilitation store products.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    redirect('./');
}

// 1. Fetch Exercise
$stmt = $pdo->prepare("
    SELECT e.*, ec.name_ar AS category_name_ar, ec.name_en AS category_name_en 
    FROM exercises e 
    JOIN exercise_categories ec ON e.category_id = ec.id 
    WHERE e.id = ? AND e.is_published = 1
");
$stmt->execute([$id]);
$exercise = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exercise) {
    redirect('./');
}

// 1b. Fetch Exercise Videos (multi-video support with fallback to exercises.video_url)
$exerciseVideos = [];
try {
    $vidStmt = $pdo->prepare("SELECT * FROM exercise_videos WHERE exercise_id = ? ORDER BY display_order ASC, id ASC");
    $vidStmt->execute([$id]);
    $exerciseVideos = $vidStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $exerciseVideos = [];
}
if (empty($exerciseVideos) && !empty($exercise['video_url'])) {
    $exerciseVideos = [[
        'id' => 0,
        'video_type' => $exercise['video_type'] ?? 'embed',
        'video_url' => $exercise['video_url'],
        'title_ar' => '',
        'title_en' => ''
    ]];
}

// Normalize video URLs (YouTube watch/short -> embed, local mp4 -> full ASSETS_URL)
foreach ($exerciseVideos as &$ev) {
    $url = trim($ev['video_url'] ?? '');
    if (($ev['video_type'] ?? 'embed') === 'embed') {
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,})#i', $url, $m)) {
            $url = 'https://www.youtube.com/embed/' . $m[1];
        }
        $ev['resolved_url'] = $url;
    } else {
        $ev['resolved_url'] = (strpos($url, 'http') === 0) ? $url : (ASSETS_URL . '/videos/exercises/' . ltrim($url, '/'));
        $ev['mime_type'] = (strtolower(pathinfo($url, PATHINFO_EXTENSION)) === 'webm') ? 'video/webm' : 'video/mp4';
    }
}
unset($ev);

$activeVideoIndex = isset($_GET['v']) ? max(0, min((int)$_GET['v'], count($exerciseVideos) - 1)) : 0;
$activeVideo = $exerciseVideos[$activeVideoIndex] ?? null;

// 2. Fetch Cross-sell Products
$prod_stmt = $pdo->prepare("
    SELECT p.*, ee.relevance_note 
    FROM products p 
    JOIN exercise_equipment ee ON p.id = ee.product_id 
    WHERE ee.exercise_id = ? AND p.is_active = 1
");
$prod_stmt->execute([$id]);
$products = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<style nonce="<?= csp_nonce() ?>">
    .detail-container {
        max-width: 1000px;
        margin: var(--space-xl) auto;
        padding: 0 var(--space-md);
    }

    .video-wrapper {
        width: 100%;
        background: var(--clr-dark);
        border-radius: var(--radius-lg);
        overflow: hidden;
        aspect-ratio: 16/9;
        position: relative;
        box-shadow: var(--shadow-md);
        margin-bottom: var(--space-xl);
    }
    
    .video-wrapper iframe, .video-wrapper video {
        width: 100%;
        height: 100%;
        border: none;
    }

    .stats-card {
        background: var(--clr-surface);
        border-radius: var(--radius-lg);
        padding: var(--space-md) var(--space-lg);
        display: flex;
        justify-content: space-around;
        text-align: center;
        border: 1px solid var(--clr-border);
        margin-bottom: var(--space-xl);
    }
    .stat-item h4 { color: var(--clr-secondary); margin-bottom: 4px; font-size: 0.9rem; }
    .stat-item p { color: var(--clr-primary); font-size: 1.25rem; font-weight: bold; margin: 0; }

    .content-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: var(--space-xl);
    }
    @media (max-width: 768px) {
        .content-grid { grid-template-columns: 1fr; }
    }

    .instructions-card {
        background: var(--clr-white);
        border-radius: var(--radius-lg);
        padding: var(--space-xl);
        border: 1px solid var(--clr-border);
        box-shadow: var(--shadow-sm);
    }
    .instructions-card h2 { color: var(--clr-primary); margin-bottom: var(--space-md); }
    
    .instructions-text {
        line-height: 1.8;
        color: var(--clr-dark);
        opacity: 0.9;
        white-space: pre-line;
    }

    .alert-precautions {
        background: rgba(245, 158, 11, 0.1);
        border-right: 4px solid var(--clr-warning); /* Right border for RTL */
        padding: var(--space-md);
        border-radius: var(--radius-md);
        margin-top: var(--space-xl);
    }
    [dir="ltr"] .alert-precautions { border-right: none; border-left: 4px solid var(--clr-warning); }

    .cross-sell-section {
        background: var(--clr-light);
        padding: var(--space-md);
        border-radius: var(--radius-lg);
        border: 1px solid var(--clr-border);
    }

    .product-card {
        background: var(--clr-white);
        border-radius: var(--radius-md);
        padding: var(--space-sm);
        margin-bottom: var(--space-md);
        border: 1px solid var(--clr-border);
        display: flex;
        gap: var(--space-sm);
        align-items: center;
        transition: transform 0.2s;
        cursor: pointer;
    }
    .product-card:hover {
        transform: scale(1.02);
        border-color: var(--clr-accent);
    }
    .product-img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: var(--radius-sm);
        background: var(--clr-surface);
    }
</style>

<div class="detail-container">
    <a href="./" style="display: inline-block; margin-bottom: var(--space-md); color: var(--clr-secondary); font-weight: bold; text-decoration: none;">
        &larr; <?= __('العودة للمكتبة', 'Back to Library') ?>
    </a>

    <h1 class="gsap-header" style="color: var(--clr-primary); font-size: 2rem; margin-bottom: var(--space-xs);">
        <?= e((CURRENT_LANG === 'ar') ? $exercise['title_ar'] : $exercise['title_en']) ?>
    </h1>
    <p class="gsap-header" style="color: var(--clr-dark); opacity: 0.7; margin-bottom: var(--space-lg);">
        <?= e((CURRENT_LANG === 'ar') ? $exercise['category_name_ar'] : $exercise['category_name_en']) ?>
    </p>

    <div class="video-wrapper" id="exerciseVideoPlayer">
        <?php if ($activeVideo && !empty($activeVideo['resolved_url'])): ?>
            <?php if (($activeVideo['video_type'] ?? 'mp4') === 'mp4'): ?>
                <video src="<?= e($activeVideo['resolved_url']) ?>"
                       controls
                       playsinline
                       preload="auto"
                       style="display: block; width: 100%; height: 100%; object-fit: contain; background: #000;"
                       poster="<?= !empty($exercise['thumbnail_image']) ? e(ASSETS_URL . '/images/exercises/' . $exercise['thumbnail_image']) : '' ?>">
                    <source src="<?= e($activeVideo['resolved_url']) ?>" type="<?= e($activeVideo['mime_type'] ?? 'video/mp4') ?>">
                    <?= __('متصفحك لا يدعم تشغيل الفيديو.', 'Your browser does not support the video tag.') ?>
                </video>
            <?php else: ?>
                <iframe src="<?= e($activeVideo['resolved_url']) ?>" allow="autoplay; fullscreen" allowfullscreen></iframe>
            <?php endif; ?>
        <?php else: ?>
            <div style="display:flex; height:100%; align-items:center; justify-content:center; color:white;">
                <?= __('الفيديو غير متوفر حالياً', 'Video is currently unavailable') ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (count($exerciseVideos) > 1): ?>
    <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: calc(var(--space-xl) * -0.5); margin-bottom: var(--space-xl);">
        <?php foreach ($exerciseVideos as $vIdx => $ev):
            $vLabel = !empty($ev['title_ar']) || !empty($ev['title_en'])
                ? ((CURRENT_LANG === 'ar') ? ($ev['title_ar'] ?: $ev['title_en']) : ($ev['title_en'] ?: $ev['title_ar']))
                : (__('فيديو', 'Video') . ' ' . ($vIdx + 1));
            $isActiveVid = ($vIdx === $activeVideoIndex);
        ?>
            <a href="exercise_detail?id=<?= (int)$id ?>&v=<?= $vIdx ?>"
               class="btn btn-sm <?= $isActiveVid ? 'btn-primary' : 'btn-outline-primary' ?>"
               style="text-decoration: none;">
                <?= ($ev['video_type'] === 'mp4') ? 'MP4' : 'YouTube' ?> &middot; <?= e($vLabel) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="stats-card gsap-fade">
        <div class="stat-item">
            <h4><?= __('المجموعات والتكرار', 'Sets & Reps') ?></h4>
            <p><?= e($exercise['default_sets'] ?? 3) ?> &times; <?= e($exercise['default_reps'] ?? 10) ?></p>
        </div>
        <div class="stat-item">
            <h4><?= __('مستوى الصعوبة', 'Difficulty') ?></h4>
            <p><?= e(ucfirst($exercise['difficulty_level'])) ?></p>
        </div>
        <div class="stat-item">
            <h4><?= __('العضلات المستهدفة', 'Target Muscles') ?></h4>
            <p style="font-size: 1rem; max-width: 200px;"><?= e((CURRENT_LANG === 'ar') ? ($exercise['muscle_target_ar'] ?? '') : ($exercise['muscle_target_en'] ?? '')) ?></p>
        </div>
    </div>

    <!-- Interactive Rehab Workout Counter & Rest Timer -->
    <div class="instructions-card gsap-fade" style="margin-bottom: var(--space-xl); border: 2px solid var(--clr-primary); background: linear-gradient(135deg, var(--clr-white) 0%, var(--clr-surface) 100%);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:var(--space-md);">
            <div>
                <span class="badge badge-success" id="workoutDoneBadge" style="display:none; margin-bottom:6px;"><?= __('✓ أُنجز تمرين اليوم', '✓ Completed Today') ?></span>
                <h3 style="color:var(--clr-primary); font-size:1.3rem; margin:0 0 4px 0;"><?= __('رفيق الجلسة التأهيلية التفاعلي', 'Interactive Rehab Session Companion') ?></h3>
                <p id="workoutStatusText" style="margin:0; font-size:0.95rem; color:var(--clr-text-muted);">
                    <?= __('المجموعة الحالية:', 'Current Set:') ?> <strong id="currentSetNum" style="color:var(--clr-primary);">1</strong> / <strong id="totalSetsNum"><?= (int)($exercise['default_sets'] ?? 3) ?></strong>
                    &nbsp;&middot;&nbsp; <?= (int)($exercise['default_reps'] ?? 10) ?> <?= __('تكرار لكل مجموعة', 'reps per set') ?>
                </p>
            </div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <div id="restTimerBox" style="display:none; align-items:center; gap:10px; background:rgba(16,185,129,0.12); padding:8px 16px; border-radius:var(--radius-full); color:var(--clr-secondary); font-weight:bold;">
                    <span>&#9201; <?= __('راحة:', 'Rest:') ?> <span id="restTimerSec">30</span>s</span>
                    <button type="button" data-action="skipRehabRest" style="font-size:0.8rem; color:var(--clr-primary); text-decoration:underline; cursor:pointer; background:none; border:none;"><?= __('تخطي', 'Skip') ?></button>
                </div>
                <button type="button" id="completeSetBtn" class="btn btn-primary btn-sm" data-action="completeRehabSet">
                    <?= __('✓ إتمام المجموعة (1)', '✓ Complete Set (1)') ?>
                </button>
                <button type="button" id="resetWorkoutBtn" class="btn btn-outline-primary btn-sm" style="display:none;" data-action="resetRehabWorkout">
                    <?= __('إعادة التمرين', 'Restart') ?>
                </button>
            </div>
        </div>
        <div style="width:100%; height:8px; background:var(--clr-border); border-radius:999px; margin-top:16px; overflow:hidden;">
            <div id="workoutProgressBar" style="width:0%; height:100%; background:linear-gradient(90deg, var(--clr-secondary), var(--clr-accent)); transition:width 0.35s ease;"></div>
        </div>
    </div>

    <div class="content-grid">
        <div class="instructions-card gsap-fade">
            <h2><?= __('طريقة الأداء', 'Execution Guide') ?></h2>
            <div class="instructions-text">
                <?= e((CURRENT_LANG === 'ar') ? $exercise['instructions_ar'] : $exercise['instructions_en']) ?>
            </div>

            <?php if ($exercise['precautions_ar'] || $exercise['precautions_en']): ?>
            <div class="alert-precautions">
                <h4 style="color: var(--clr-warning); margin-bottom: 8px;">
                    <svg style="vertical-align: middle; margin-inline-end: 8px;" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <?= __('تنبيهات وقائية', 'Medical Precautions') ?>
                </h4>
                <p style="margin: 0; color: #854d0e; font-size: 0.95rem;">
                    <?= e((CURRENT_LANG === 'ar') ? $exercise['precautions_ar'] : $exercise['precautions_en']) ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

        <div class="cross-sell-section gsap-fade">
            <h3 style="color: var(--clr-primary); margin-bottom: var(--space-md); font-size: 1.2rem;">
                <?= __('الأدوات الموصى بها', 'Recommended Equipment') ?>
            </h3>
            
            <?php if (empty($products)): ?>
                <p style="font-size: 0.9rem; color: var(--clr-dark); opacity: 0.7;">
                    <?= __('لا يوجد أدوات مطلوبة لهذا التمرين.', 'No equipment required for this exercise.') ?>
                </p>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                    <div class="product-card" data-action="navigate" data-href="<?= e(PUBLIC_URL . 'store/product_detail?id=' . (int)$p['id']) ?>">
                        <?php if ($p['primary_image']): ?>
                            <img src="<?= ASSETS_URL ?>/images/products/<?= e($p['primary_image']) ?>" alt="Product" class="product-img" data-fallback-src="https://via.placeholder.com/80?text=No+Image">
                        <?php else: ?>
                            <div class="product-img"></div>
                        <?php endif; ?>
                        
                        <div style="flex-grow: 1;">
                            <h4 style="color: var(--clr-primary); font-size: 1rem; margin-bottom: 4px;">
                                <?= e((CURRENT_LANG === 'ar') ? $p['name_ar'] : $p['name_en']) ?>
                            </h4>
                            <p style="color: var(--clr-accent); font-weight: bold; margin-bottom: 4px; font-size: 0.9rem;">
                                <?= number_format($p['price_sar'], 2) ?> SAR
                            </p>
                            <?php if ($p['relevance_note']): ?>
                                <p style="font-size: 0.8rem; color: var(--clr-dark); opacity: 0.7; margin: 0;">
                                    <?= e($p['relevance_note']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <button class="btn btn-outline-primary" style="width: 100%; margin-top: var(--space-sm);" data-action="navigate" data-href="<?= e(PUBLIC_URL . 'store/') ?>">
                    <?= __('تصفح المتجر', 'Browse Store') ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<script nonce="<?= csp_nonce() ?>">
    const EX_ID = <?= (int)$exercise['id'] ?>;
    const TOTAL_SETS = <?= max(1, (int)($exercise['default_sets'] ?? 3)) ?>;
    const IS_AR = <?= (CURRENT_LANG === 'ar') ? 'true' : 'false' ?>;
    let currentSet = 1;
    let restInterval = null;

    function getCompletedMap() {
        try { return JSON.parse(localStorage.getItem('rakeeza_completed_exercises') || '{}'); } catch (e) { return {}; }
    }

    function markExerciseCompletedToday() {
        const map = getCompletedMap();
        map[EX_ID] = new Date().toISOString().slice(0, 10);
        localStorage.setItem('rakeeza_completed_exercises', JSON.stringify(map));
        document.getElementById('workoutDoneBadge').style.display = 'inline-flex';
    }

    function completeRehabSet() {
        const bar = document.getElementById('workoutProgressBar');
        const btn = document.getElementById('completeSetBtn');
        const status = document.getElementById('workoutStatusText');
        const resetBtn = document.getElementById('resetWorkoutBtn');

        const pct = Math.min(100, Math.round((currentSet / TOTAL_SETS) * 100));
        bar.style.width = pct + '%';

        if (currentSet >= TOTAL_SETS) {
            clearInterval(restInterval);
            document.getElementById('restTimerBox').style.display = 'none';
            btn.style.display = 'none';
            resetBtn.style.display = 'inline-flex';
            status.innerHTML = IS_AR
                ? '<strong style="color:var(--clr-success);">🎉 أحسنت! أتممت جميع المجموعات لهذا التمرين اليوم.</strong>'
                : '<strong style="color:var(--clr-success);">ًںژ‰ Great job! You completed all sets for today.</strong>';
            markExerciseCompletedToday();
            return;
        }

        currentSet++;
        document.getElementById('currentSetNum').textContent = currentSet;
        btn.disabled = true;
        btn.style.opacity = '0.6';
        startRehabRest(30);
    }

    function startRehabRest(seconds) {
        clearInterval(restInterval);
        const box = document.getElementById('restTimerBox');
        const secEl = document.getElementById('restTimerSec');
        let remaining = seconds;
        secEl.textContent = remaining;
        box.style.display = 'inline-flex';

        restInterval = setInterval(() => {
            remaining--;
            secEl.textContent = remaining;
            if (remaining <= 0) {
                skipRehabRest();
            }
        }, 1000);
    }

    function skipRehabRest() {
        clearInterval(restInterval);
        document.getElementById('restTimerBox').style.display = 'none';
        const btn = document.getElementById('completeSetBtn');
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.textContent = IS_AR ? ('✓ إتمام المجموعة (' + currentSet + ')') : ('✓ Complete Set (' + currentSet + ')');
    }

    function resetRehabWorkout() {
        clearInterval(restInterval);
        currentSet = 1;
        document.getElementById('workoutProgressBar').style.width = '0%';
        document.getElementById('restTimerBox').style.display = 'none';
        document.getElementById('resetWorkoutBtn').style.display = 'none';
        const btn = document.getElementById('completeSetBtn');
        btn.style.display = 'inline-flex';
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.textContent = IS_AR ? '✓ إتمام المجموعة (1)' : '✓ Complete Set (1)';
        document.getElementById('workoutStatusText').innerHTML = (IS_AR ? 'المجموعة الحالية: ' : 'Current Set: ')
            + '<strong id="currentSetNum" style="color:var(--clr-primary);">1</strong> / <strong id="totalSetsNum">' + TOTAL_SETS + '</strong>';
    }

    document.addEventListener('DOMContentLoaded', () => {
        const today = new Date().toISOString().slice(0, 10);
        if (getCompletedMap()[EX_ID] === today) {
            document.getElementById('workoutDoneBadge').style.display = 'inline-flex';
        }
        if (typeof gsap !== 'undefined') {
            gsap.from(".gsap-header", { opacity: 0, x: -20, duration: 0.6, stagger: 0.1 });
            gsap.from(".gsap-fade", { opacity: 0, y: 30, duration: 0.6, stagger: 0.15, delay: 0.2, ease: "power2.out" });
        }
    });
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>


