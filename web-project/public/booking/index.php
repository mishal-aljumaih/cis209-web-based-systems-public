<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

if (isset($_GET['reset'])) {
    unset($_SESSION['booking']);
}

if (!isset($_SESSION['booking'])) {
    $_SESSION['booking'] = [
        'step' => 1, 'branch_id' => null, 'service_id' => null,
        'therapist_id' => null, 'date' => null, 'time' => null, 'payment_method' => null
    ];
}

if (!empty($_GET['branch_id'])) {
    $_SESSION['booking']['branch_id'] = (int)$_GET['branch_id'];
}

if (!empty($_GET['service_id'])) {
    $_SESSION['booking']['service_id'] = (int)$_GET['service_id'];
}

if (!empty($_GET['therapist_id'])) {
    $pdo = Database::getConnection();
    $tStmt = $pdo->prepare("SELECT id, branch_id FROM therapists WHERE id = ? AND availability_status = 'available'");
    $tStmt->execute([(int)$_GET['therapist_id']]);
    if ($therapist = $tStmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['booking']['therapist_id'] = (int)$therapist['id'];
        $_SESSION['booking']['branch_id'] = (int)$therapist['branch_id'];
    }
}

redirect('branch-service');

