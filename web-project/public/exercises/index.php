<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / Public Interface
 * Description: Home Rehabilitation Hub displaying exercise video cards categorized
 *              by injury region (Lower Back, Knee/Leg, Neck/Shoulder) and difficulty level.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/layout/header.php';

$pdo = Database::getConnection();

// Filters
$region = isset($_GET['region']) ? $_GET['region'] : null;
$difficulty = isset($_GET['difficulty']) ? $_GET['difficulty'] : null;

// Fetch categories for filter tabs
$categories = $pdo->query("SELECT * FROM exercise_categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch exercises
$query = "
    SELECT e.*, ec.name_ar AS category_name_ar, ec.name_en AS category_name_en, ec.body_region
    FROM exercises e
    JOIN exercise_categories ec ON e.category_id = ec.id
    WHERE e.is_published = 1
";
$params = [];
if ($region) {
    $query .= " AND ec.body_region = ?";
    $params[] = $region;
}
if ($difficulty) {
    $query .= " AND e.difficulty_level = ?";
    $params[] = $difficulty;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch video counts per exercise (table may not exist before first admin save)
$videoCounts = [];
try {
    $vcRows = $pdo->query("SELECT exercise_id, COUNT(*) AS cnt FROM exercise_videos GROUP BY exercise_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($vcRows as $vc) {
        $videoCounts[(int)$vc['exercise_id']] = (int)$vc['cnt'];
    }
} catch (PDOException $e) {
    // Table not created yet; fallback to primary video_url
}

?>

<style nonce="<?= csp_nonce() ?>">
    .hub-hero {
        padding: calc(var(--space-xl) * 2) var(--space-xl);
        background: var(--clr-light);
        text-align: center;
        margin-bottom: var(--space-xl);
    }

    .filter-tabs {
        display: flex;
        gap: var(--space-sm);
        justify-content: center;
        flex-wrap: wrap;
        margin: 0 auto calc(var(--space-xl) * 1.5);
        max-width: 1240px;
        padding: 0 var(--space-md);
    }

    .filter-tab {
        padding: 10px 24px;
        border-radius: 30px;
        background: var(--clr-surface);
        border: 1px solid var(--clr-border);
        color: var(--clr-dark);
        font-weight: bold;
        text-decoration: none;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .filter-tab:hover {
        border-color: var(--clr-accent);
        transform: translateY(-2px);
    }

    .filter-tab.active {
        background: var(--clr-primary);
        color: var(--clr-white);
        border-color: var(--clr-primary);
    }

    /* Responsive Grid Layout */
    .exercises-container {
        max-width: 1240px;
        margin: 0 auto calc(var(--space-xl) * 2);
        padding: 0 var(--space-md);
    }

    .exercises-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: var(--space-xl);
        align-items: stretch;
    }

    .exercise-card {
        background: var(--clr-white);
        border-radius: var(--radius-lg);
        overflow: hidden;
        border: 1px solid var(--clr-border);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    .exercise-card:hover {
        transform: translateY(-6px);
        box-shadow: var(--shadow-md);
        border-color: var(--clr-primary);
    }

    .ex-thumbnail {
        position: relative;
        width: 100%;
        height: 200px;
        flex-shrink: 0;
        overflow: hidden;
        background: var(--clr-dark);
    }
    
    .ex-thumbnail img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.85;
        transition: opacity 0.3s, transform 0.3s;
    }
    .exercise-card:hover .ex-thumbnail img {
        opacity: 1;
        transform: scale(1.03);
    }

    .ex-video-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(7, 25, 82, 0.82);
        color: #fff;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
    }

    .play-icon {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 48px;
        height: 48px;
        background: rgba(255,255,255,0.9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--clr-primary);
    }

    .ex-info {
        padding: var(--space-md);
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .difficulty-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: bold;
        margin-bottom: var(--space-sm);
    }
    .diff-beginner { background: #dcfce7; color: #166534; }
    .diff-intermediate { background: #fef9c3; color: #854d0e; }
    .diff-advanced { background: #fee2e2; color: #991b1b; }
    
    /* Desktop Grid (hidden on mobile if swiper is active, but we'll use swiper's breakpoints) */
    .swiper-slide {
        height: auto;
    }
</style>

<div class="hub-hero">
    <h1 style="color: var(--clr-primary); font-size: 2.5rem; margin-bottom: var(--space-sm);"><?= __('مركز التأهيل المنزلي', 'Home Rehabilitation Hub') ?></h1>
    <p style="font-size: 1.1rem; color: var(--clr-dark); opacity: 0.8; max-width: 600px; margin: 0 auto;">
        <?= __('مكتبة شاملة للتمارين العلاجية المصممة لمساعدتك على استكمال برنامجك التأهيلي في المنزل بطريقة صحيحة وآمنة.', 'A comprehensive library of therapeutic exercises designed to help you complete your rehab program at home safely and correctly.') ?>
    </p>
</div>

<div class="filter-tabs">
    <a href="./" class="filter-tab <?= !$region ? 'active' : '' ?>">
        <?= __('الكل', 'All') ?>
    </a>
    <?php foreach ($categories as $cat): ?>
        <a href="./?region=<?= urlencode($cat['body_region']) ?>" class="filter-tab <?= $region === $cat['body_region'] ? 'active' : '' ?>">
            <?= e((CURRENT_LANG === 'ar') ? $cat['name_ar'] : $cat['name_en']) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="exercises-container">
    <?php if (empty($exercises)): ?>
        <div style="text-align: center; padding: 4rem;">
            <h3 style="color: var(--clr-dark);"><?= __('لا توجد تمارين متاحة لهذا القسم حالياً.', 'No exercises available for this section currently.') ?></h3>
        </div>
    <?php else: ?>
        <div class="exercises-grid">
            <?php foreach ($exercises as $ex): 
                $diffClass = 'diff-' . $ex['difficulty_level'];
                $diffLabelAr = ['beginner'=>'مبتدئ', 'intermediate'=>'متوسط', 'advanced'=>'متقدم'][$ex['difficulty_level']] ?? $ex['difficulty_level'];
                $thumbFile = $ex['thumbnail_image'] ?? '';
                $thumbSrc = $thumbFile !== ''
                    ? (strpos($thumbFile, 'http') === 0 ? $thumbFile : ASSETS_URL . '/images/exercises/' . $thumbFile)
                    : 'https://via.placeholder.com/400x200?text=Video';
                $muscleTarget = (CURRENT_LANG === 'ar')
                    ? ($ex['muscle_target_ar'] ?? '')
                    : ($ex['muscle_target_en'] ?? '');
                $vidCount = $videoCounts[(int)$ex['id']] ?? (!empty($ex['video_url']) ? 1 : 0);
            ?>
            <div class="gsap-item">
                <div class="exercise-card" data-action="navigate" data-href="exercise_detail?id=<?= (int)$ex['id'] ?>">
                    <div class="ex-thumbnail">
                        <img src="<?= e($thumbSrc) ?>" alt="<?= e((CURRENT_LANG === 'ar') ? $ex['title_ar'] : $ex['title_en']) ?>" data-fallback-src="https://via.placeholder.com/400x200?text=Video">
                        <div class="play-icon">
                            <svg width="24" height="24" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </div>
                        <?php if ($vidCount > 0): ?>
                            <span class="ex-video-badge">
                                <?= $vidCount > 1 ? ($vidCount . ' ' . __('فيديوهات', 'Videos')) : (($ex['video_type'] ?? 'embed') === 'mp4' ? 'MP4' : 'Video') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="ex-info">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-bottom: var(--space-sm);">
                            <span class="difficulty-badge <?= $diffClass ?>" style="margin-bottom:0;">
                                <?= e((CURRENT_LANG === 'ar') ? $diffLabelAr : ucfirst($ex['difficulty_level'])) ?>
                            </span>
                            <span class="ex-done-today-badge" data-ex-id="<?= (int)$ex['id'] ?>" style="display:none; font-size:0.72rem; font-weight:700; padding:3px 8px; border-radius:12px; background:rgba(16,185,129,0.15); color:var(--clr-success);">
                                <?= __('✓ أُنجز اليوم', '✓ Done Today') ?>
                            </span>
                        </div>
                        <h3 style="font-size: 1.1rem; color: var(--clr-primary); margin: var(--space-xs) 0;">
                            <?= e((CURRENT_LANG === 'ar') ? $ex['title_ar'] : $ex['title_en']) ?>
                        </h3>
                        <p style="font-size: 0.9rem; color: var(--clr-dark); opacity: 0.7; margin-bottom: var(--space-sm);">
                            <?= e((CURRENT_LANG === 'ar') ? $ex['category_name_ar'] : $ex['category_name_en']) ?>
                        </p>
                        <div style="margin-top: auto; padding-top: var(--space-sm); border-top: 1px solid var(--clr-border); display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 0.85rem; color: var(--clr-dark);">
                            <span><strong><?= __('العضلات:', 'Muscles:') ?></strong> <?= e($muscleTarget) ?></span>
                            <span style="color: var(--clr-primary); font-weight: 600; white-space: nowrap;"><?= __('عرض', 'Watch') ?> &rarr;</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script nonce="<?= csp_nonce() ?>">
    document.addEventListener('DOMContentLoaded', () => {
        try {
            const completedMap = JSON.parse(localStorage.getItem('rakeeza_completed_exercises') || '{}');
            const today = new Date().toISOString().slice(0, 10);
            document.querySelectorAll('.ex-done-today-badge').forEach(badge => {
                const exId = badge.getAttribute('data-ex-id');
                if (completedMap[exId] === today) {
                    badge.style.display = 'inline-block';
                }
            });
        } catch (e) {}
    });
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>


