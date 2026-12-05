<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / Public Interface
 * Description: Main Homepage â€” Hero banner, CMS daily rehab tip, 3 branches,
 *              featured services, therapist highlights, store teaser,
 *              and returning customer past purchases cookie display.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

$pageTitle = '' . SITE_NAME_AR;
$currentPage = 'home';

// ============================================================
// DATABASE QUERIES
// ============================================================
$pdo = Database::getConnection();

// ============================================================
// HANDLE HOMEPAGE RATING & FEEDBACK SUBMISSION (PRG)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_site_feedback') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('feedback_error', __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.'));
        redirect('./#feedback-section');
    }

    $throttleRemaining = check_feedback_rate_limit(5, 900);
    if ($throttleRemaining !== null) {
        record_endpoint_rate_limit('feedback_throttled');
        $mins = (int) ceil($throttleRemaining / 60);
        set_flash('feedback_error', sprintf(__('تم إرسال عدة تقييمات مؤخراً. يرجى الانتظار %d دقيقة قبل المحاولة مجدداً.', 'Too many feedback submissions. Please wait %d minutes before trying again.'), $mins));
        redirect('./#feedback-section');
    }

    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $branchId = filter_var($_POST['branch_id'] ?? null, FILTER_VALIDATE_INT);
    $feedbackText = trim((string)($_POST['feedback_text'] ?? ''));

    if (!$rating || $rating < 1 || $rating > 5) {
        set_flash('feedback_error', __('يرجى اختيار تقييم من 1 إلى 5 نجوم.', 'Please select a rating from 1 to 5 stars.'));
        redirect('./#feedback-section');
    }

    if ($branchId) {
        $chkBranch = $pdo->prepare("SELECT id FROM branches WHERE id = ?");
        $chkBranch->execute([$branchId]);
        if (!$chkBranch->fetchColumn()) {
            $branchId = null;
        }
    } else {
        $branchId = null;
    }

    if (mb_strlen($feedbackText, 'UTF-8') > 1000) {
        $feedbackText = mb_substr($feedbackText, 0, 1000, 'UTF-8');
    }

    try {
        $userId = current_user_id();
        $isRegistered = is_logged_in() ? 1 : 0;

        $stmtInsertFeedback = $pdo->prepare("
            INSERT INTO site_feedback (user_id, branch_id, is_registered, rating, feedback_text)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmtInsertFeedback->execute([
            $userId,
            $branchId,
            $isRegistered,
            $rating,
            $feedbackText !== '' ? $feedbackText : null
        ]);
        record_feedback_submission();
        set_flash('feedback_success', __('شكراً لك! تم حفظ تقييمك بنجاح.', 'Thank you! Your rating has been saved.'));
    } catch (Throwable $e) {
        error_log('Site feedback insert error: ' . $e->getMessage());
        set_flash('feedback_error', __('تعذر حفظ التقييم حالياً، يرجى المحاولة لاحقاً.', 'Unable to save feedback right now. Please try again later.'));
    }
    redirect('./#feedback-section');
}

// 0. Fetch site feedback summary & initial 4 public reviews (non-PII, deterministic ordering)
$feedbackSummary = ['total_count' => 0, 'avg_rating' => 0.0];
$recentFeedbacks = [];
$feedbackNextCursor = null;
try {
    $stmtSummary = $pdo->query("
        SELECT COUNT(*) AS total_count,
               COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating
        FROM site_feedback
        WHERE rating BETWEEN 1 AND 5
    ");
    $feedbackSummary = $stmtSummary->fetch() ?: $feedbackSummary;

    $stmtRecentFb = $pdo->query("
        SELECT sf.id, sf.rating, sf.feedback_text,
               UNIX_TIMESTAMP(sf.created_at) AS cursor_ts,
               b.name_ar AS branch_name_ar, b.name_en AS branch_name_en
        FROM site_feedback sf
        LEFT JOIN branches b ON sf.branch_id = b.id
        WHERE sf.rating BETWEEN 1 AND 5
        ORDER BY sf.created_at DESC, sf.id DESC
        LIMIT 4
    ");
    $recentFeedbacks = $stmtRecentFb->fetchAll(PDO::FETCH_ASSOC);

    $totalFeedbackCount = (int)($feedbackSummary['total_count'] ?? 0);
    if (!empty($recentFeedbacks) && $totalFeedbackCount > count($recentFeedbacks)) {
        $lastFb = end($recentFeedbacks);
        $feedbackNextCursor = [
            'before_ts' => (int)($lastFb['cursor_ts'] ?? 0),
            'before_id' => (int)($lastFb['id'] ?? 0),
        ];
    }
} catch (Throwable $e) {
    error_log('Site feedback query error: ' . $e->getMessage());
}

// 1. Fetch active daily rehab tip from CMS
$stmtTip = $pdo->prepare("
    SELECT title_ar, title_en, content_ar, content_en, badge_text
    FROM site_cms
    WHERE content_type = 'daily_rehab_tip'
      AND is_active = 1
      AND CURDATE() BETWEEN valid_from AND valid_until
    ORDER BY created_at DESC
    LIMIT 1
");
$stmtTip->execute();
$dailyTip = $stmtTip->fetch();

// 2. Fetch active promo offer from CMS
$stmtPromo = $pdo->prepare("
    SELECT title_ar, title_en, content_ar, content_en, badge_text
    FROM site_cms
    WHERE content_type = 'promo_offer'
      AND is_active = 1
      AND CURDATE() BETWEEN valid_from AND valid_until
    ORDER BY created_at DESC
    LIMIT 1
");
$stmtPromo->execute();
$promoOffer = $stmtPromo->fetch();

// 3. Fetch all branches (main branch first)
$stmtBranches = $pdo->query("
    SELECT id, code, name_ar, name_en, city, address_ar, address_en,
           phone, email, latitude, longitude, is_main_branch, operating_hours
    FROM branches
    ORDER BY is_main_branch DESC, id ASC
");
$branches = $stmtBranches->fetchAll();

// 4. Fetch active services (limit 4 for homepage grid)
$stmtServices = $pdo->query("
    SELECT id, code, title_ar, title_en, description_ar, description_en,
           session_duration_minutes, price_sar, category
    FROM services
    WHERE is_active = 1
    ORDER BY id ASC
    LIMIT 4
");
$services = $stmtServices->fetchAll();

// 5. Fetch therapists with branch info
$stmtDoctors = $pdo->query("
    SELECT t.id, t.name_ar, t.name_en, t.specialty_ar, t.specialty_en,
           t.bio_ar, t.bio_en, t.qualification, t.years_experience,
           t.nationality, t.languages, t.profile_photo, t.availability_status,
           b.name_ar AS branch_name_ar, b.name_en AS branch_name_en, b.city
    FROM therapists t
    JOIN branches b ON t.branch_id = b.id
    ORDER BY t.id ASC
    LIMIT 3
");
$doctors = $stmtDoctors->fetchAll();

// 6. Fetch featured products for store teaser
$stmtProducts = $pdo->query("
    SELECT p.id, p.name_ar, p.name_en, p.description_ar, p.description_en,
           p.price_sar, p.stock_quantity, p.primary_image, p.pickup_hours_estimate,
           c.name_ar AS category_name_ar, c.name_en AS category_name_en
    FROM products p
    JOIN product_categories c ON p.category_id = c.id
    WHERE p.is_featured = 1 AND p.is_active = 1
    ORDER BY p.id ASC
    LIMIT 4
");
$featuredProducts = $stmtProducts->fetchAll();

// 7. Past Purchases from Cookie
$pastPurchaseProducts = [];
if (isset($_COOKIE['past_purchases'])) {
    $pastIds = json_decode($_COOKIE['past_purchases'], true);
    if (is_array($pastIds) && !empty($pastIds)) {
        // Sanitize IDs to integers
        $cleanIds = array_map('intval', $pastIds);
        $cleanIds = array_filter($cleanIds, function ($id) { return $id > 0; });
        if (!empty($cleanIds)) {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $stmtPast = $pdo->prepare("
                SELECT id, name_ar, name_en, price_sar, primary_image, stock_quantity
                FROM products
                WHERE id IN ($placeholders) AND is_active = 1
            ");
            $stmtPast->execute(array_values($cleanIds));
            $pastPurchaseProducts = $stmtPast->fetchAll();
        }
    }
}

// Service icon map (code â†’ SVG path data for inline icons)
$serviceIcons = [
    'SRV-EVAL'   => ['class' => 'eval',   'icon' => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>'],
    'SRV-SPORTS' => ['class' => 'sports', 'icon' => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg>'],
    'SRV-SPINE'  => ['class' => 'spine',  'icon' => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>'],
    'SRV-NEEDLE' => ['class' => 'needle', 'icon' => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>'],
    'SRV-HYDRO'  => ['class' => 'hydro',  'icon' => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>'],
];

// ============================================================
// INCLUDES â€” Header + Cart Drawer
// ============================================================
require_once __DIR__ . '/../includes/layout/header.php';
require_once __DIR__ . '/../includes/components/cart_drawer.php';
?>

<?php require_once __DIR__ . '/home/_home_hero.php'; ?>

<?php require_once __DIR__ . '/home/_home_clinical.php'; ?>

<?php require_once __DIR__ . '/home/_home_store.php'; ?>

<?php require_once __DIR__ . '/home/_home_feedback.php'; ?>

<!-- ============================================================
     HOMEPAGE INLINE SCRIPTS
     ============================================================ -->
<script nonce="<?= csp_nonce() ?>">
/**
 * Quick "Add to Cart" from the homepage store teaser.
 * Adds the item to the session cart via a simple form POST,
 * then opens the cart drawer.
 */
function addToCartFromHomepage(productId, productName, price, image) {
    // Store in session cart via hidden form submission
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'store/cart';
    form.style.display = 'none';

    var fields = {
        'action': 'add',
        'product_id': productId,
        'product_name': productName,
        'product_price': price,
        'product_image': image,
        'quantity': 1,
        'redirect': 'index',
        'csrf_token': '<?= e(csrf_token()) ?>'
    };

    for (var key in fields) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = fields[key];
        form.appendChild(input);
    }

    document.body.appendChild(form);
    form.submit();
}

/**
 * GSAP Timelines & ScrollTriggers
 */
document.addEventListener("DOMContentLoaded", function() {
    gsap.registerPlugin(ScrollTrigger);

    // 1. Hero Animation Timeline
    const heroTl = gsap.timeline();
    heroTl.fromTo(".hero__badge", { opacity: 0, y: -20 }, { opacity: 1, y: 0, duration: 0.6, ease: "power2.out" })
          .fromTo(".hero__title", { opacity: 0, y: 30 }, { opacity: 1, y: 0, duration: 0.8, ease: "power2.out" }, "-=0.3")
          .fromTo(".hero__subtitle", { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.6, ease: "power2.out" }, "-=0.5")
          .fromTo(".hero__actions", { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.5, ease: "power2.out" }, "-=0.4")
          .fromTo(".hero__stats", { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.5, ease: "power2.out" }, "-=0.3");

    // 2. ScrollTriggers for Sections
    // Branch Cards (Stagger)
    gsap.fromTo(".branch-card", 
        { y: 60, opacity: 0 },
        {
            scrollTrigger: {
                trigger: "#branches-heading",
                start: "top 80%",
                toggleActions: "play none none none"
            },
            y: 0,
            opacity: 1,
            duration: 0.8,
            stagger: 0.2,
            ease: "power2.out"
        }
    );

    // Service Cards (Flip)
    gsap.fromTo(".service-card", 
        { rotationY: 90, opacity: 0 },
        {
            scrollTrigger: {
                trigger: "#services-heading",
                start: "top 75%",
                toggleActions: "play none none none"
            },
            rotationY: 0,
            opacity: 1,
            duration: 0.8,
            stagger: 0.15,
            ease: "power2.out"
        }
    );

    // Doctor & Product Cards (Fade up)
    gsap.utils.toArray(".doctor-card, .product-card").forEach(card => {
        gsap.fromTo(card, 
            { y: 40, opacity: 0 },
            {
                scrollTrigger: {
                    trigger: card,
                    start: "top 85%",
                    toggleActions: "play none none reverse"
                },
                y: 0,
                opacity: 1,
                duration: 0.6,
                ease: "power2.out"
            }
        );
    });
    
    // 3. Initialize Mobile Carousels (Swiper)
    new Swiper('.doctorsSwiper', {
        slidesPerView: 1.2,
        spaceBetween: 16,
        pagination: { el: '.swiper-pagination', clickable: true },
        breakpoints: { 640: { slidesPerView: 2.2 }, 1024: { slidesPerView: 3, spaceBetween: 24 } }
    });

    new Swiper('.productsSwiper', {
        slidesPerView: 1.2,
        spaceBetween: 16,
        pagination: { el: '.swiper-pagination', clickable: true },
        breakpoints: { 640: { slidesPerView: 2.2 }, 1024: { slidesPerView: 4, spaceBetween: 24 } }
    });
});
</script>

<?php
// ============================================================
// FOOTER INCLUDE
// ============================================================
require_once __DIR__ . '/../includes/layout/footer.php';
?>

