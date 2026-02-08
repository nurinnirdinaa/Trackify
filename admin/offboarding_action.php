<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    die("Unauthorized");
}

$offboardingId = intval($_POST['offboarding_id'] ?? 0);
$action = $_POST['action'] ?? '';
$adminId = $_SESSION['admin']['admin_id'];

if (!$offboardingId || !in_array($action, ['approve','reject'])) {
    die("Invalid request");
}

/* GET USER ID */
$stmt = $conn->prepare("
    SELECT user_id 
    FROM offboarding_requests 
    WHERE offboarding_id = ? 
    AND status = 'pending'
");
$stmt->bind_param("i", $offboardingId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    die("Request not found or already processed");
}

$userId = $row['user_id'];

$conn->begin_transaction();

try {

    if ($action === 'approve') {

        /* UPDATE OFFBOARDING STATUS */
        $stmt = $conn->prepare("
            UPDATE offboarding_requests
            SET status = 'approved',
                approved_at = NOW(),
                approved_by = ?
            WHERE offboarding_id = ?
        ");
        $stmt->bind_param("ii", $adminId, $offboardingId);
        $stmt->execute();

        /* UNASSIGN ASSETS */
        $stmt = $conn->prepare("
            UPDATE assets
            SET assigned_to = NULL,
                status = 'available'
            WHERE assigned_to = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        /* DEACTIVATE USER */
        $stmt = $conn->prepare("
            UPDATE users
            SET account_status = 'offboarded'
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

    } else {

        /* REJECT OFFBOARDING */
        $stmt = $conn->prepare("
            UPDATE offboarding_requests
            SET status = 'rejected',
                approved_at = NOW(),
                approved_by = ?
            WHERE offboarding_id = ?
        ");
        $stmt->bind_param("ii", $adminId, $offboardingId);
        $stmt->execute();
    }

    $conn->commit();
    header("Location: offboarding_list.php");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    die("Transaction failed");
}
