<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / Public Interface
 * Description: Medical staff roster featuring doctor bios, specialties, branch assignments,
 *              and weekly availability status (dimming doctors currently on leave).
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = Database::getConnection();

// Handle Therapist Rating Submission (PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'rate_therapist') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash('doctor_error', __('انتهت صلاحية الجلسة، يرجى المحاولة مرة أخرى.', 'Session expired, please try again.'));
        redirect('./');
    }

    $throttleRemaining = check_endpoint_rate_limit('therapist_rating', 5, 900);
    if ($throttleRemaining !== null) {
        record_endpoint_rate_limit('therapist_rating_throttled');
        $mins = (int) ceil($throttleRemaining / 60);
        set_flash('doctor_error', sprintf(__('تم إرسال عدة تقييمات مؤخراً. يرجى الانتظار %d دقيقة قبل المحاولة مجدداً.', 'Too many ratings submitted recently. Please wait %d minutes before trying again.'), $mins));
        redirect('./');
    }

    $therapistId = filter_var($_POST['therapist_id'] ?? null, FILTER_VALIDATE_INT);
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $comment = trim((string)($_POST['comment'] ?? ''));

    if (!$therapistId || !$rating || $rating < 1 || $rating > 5) {
        set_flash('doctor_error', __('يرجى اختيار تقييم من 1 إلى 5 نجوم.', 'Please select a rating from 1 to 5 stars.'));
        redirect('./');
    }

    if (mb_strlen($comment, 'UTF-8') > 500) {
        $comment = mb_substr($comment, 0, 500, 'UTF-8');
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO therapist_ratings (therapist_id, user_id, is_registered, rating, comment)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmtInsert->execute([
        $therapistId,
        current_user_id(),
        is_logged_in() ? 1 : 0,
        $rating,
        $comment !== '' ? $comment : null
    ]);
    record_endpoint_rate_limit('therapist_rating');

    set_flash('doctor_success', __('شكراً لتقييمك الأخصائي!', 'Thank you for rating the therapist!'));
    redirect('./');
}

require_once __DIR__ . '/../../includes/layout/header.php';

// Filters
$branch_id = isset($_GET['branch_id']) ? (int)$_GET['branch_id'] : null;
$specialty = isset($_GET['specialty']) ? $_GET['specialty'] : null;

// Fetch branches for filter
$branches = $pdo->query("SELECT * FROM branches")->fetchAll(PDO::FETCH_ASSOC);

// Fetch specialties for filter
$specialties_stmt = $pdo->query("SELECT DISTINCT specialty_en, specialty_ar FROM therapists");
$specialties = $specialties_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch doctors with average ratings
$query = "
    SELECT t.*, b.name_en AS branch_name_en, b.name_ar AS branch_name_ar, b.city,
           COALESCE(ROUND(AVG(tr.rating), 1), 0) AS avg_rating,
           COUNT(tr.id) AS rating_count
    FROM therapists t 
    JOIN branches b ON t.branch_id = b.id
    LEFT JOIN therapist_ratings tr ON tr.therapist_id = t.id
    WHERE 1=1
";
$params = [];
if ($branch_id) {
    $query .= " AND t.branch_id = ?";
    $params[] = $branch_id;
}
if ($specialty) {
    $query .= " AND t.specialty_en = ?";
    $params[] = $specialty;
}
$query .= " GROUP BY t.id";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<style nonce="<?= csp_nonce() ?>">
    /* Block-based styling per UI/UX guidelines */
    .doctors-hero {
        padding: calc(var(--space-xl) * 2) var(--space-xl);
        background: linear-gradient(135deg, var(--clr-primary), var(--clr-secondary));
        color: var(--clr-white);
        text-align: center;
        border-radius: 0 0 40px 40px;
        margin-bottom: var(--space-xl);
    }
    
    .filters-section {
        max-width: 1240px;
        margin: 0 auto calc(var(--space-xl) * 1.5);
        padding: 0 var(--space-md);
        display: flex;
        gap: var(--space-md);
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .filter-card {
        background: var(--clr-surface);
        padding: var(--space-md);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--clr-border);
        position: relative;
        z-index: 2;
        opacity: 1 !important;
        visibility: visible !important;
    }

    .doctors-grid {
        max-width: 1240px;
        margin: 0 auto calc(var(--space-xl) * 2);
        padding: 0 var(--space-md);
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: var(--space-lg);
    }

    .doctor-card {
        background: var(--clr-white);
        border-radius: var(--radius-lg);
        overflow: hidden;
        border: 1px solid var(--clr-border);
        transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        display: flex;
        flex-direction: column;
        cursor: pointer;
    }
    .doctor-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-md);
        border-color: var(--clr-accent);
    }
    
    .doctor-card.on-leave {
        opacity: 0.6;
        filter: grayscale(80%);
    }

    .doctor-photo {
        width: 100%;
        height: 250px;
        object-fit: cover;
        background: var(--clr-light);
    }

    .doctor-info {
        padding: var(--space-md);
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .doctor-badge {
        align-self: flex-start;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: bold;
        margin-bottom: var(--space-sm);
    }
    .badge-available { background: rgba(16, 185, 129, 0.1); color: var(--clr-success); }
    .badge-leave { background: rgba(100, 116, 139, 0.1); color: var(--clr-dark); }
</style>

<?php require_once __DIR__ . '/_doctors_hero.php'; ?>
<?php require_once __DIR__ . '/_doctors_filters.php'; ?>
<?php require_once __DIR__ . '/_doctors_grid.php'; ?>

<script nonce="<?= csp_nonce() ?>">
    // GSAP Entrance Animation
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof gsap !== 'undefined') {
            gsap.from(".doctors-hero", { y: -16, duration: 0.5, ease: "power3.out", clearProps: "transform" });
            gsap.from(".gsap-item", {
                y: 20,
                duration: 0.45,
                stagger: 0.06,
                ease: "power3.out",
                clearProps: "transform"
            });
        }
    });
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>

