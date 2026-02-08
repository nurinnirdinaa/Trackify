<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: return_requests.php");
    exit;
}

$requestId = intval($_POST['request_id']);
$assetId   = intval($_POST['asset_id']);

$conn->begin_transaction();

try {

    // Update borrow request
    $stmt = $conn->prepare("
        UPDATE borrow_requests
        SET status = 'returned'
        WHERE request_id = ?
    ");
    $stmt->bind_param("i", $requestId);
    $stmt->execute();

    // Update asset
    $stmt = $conn->prepare("
        UPDATE assets
        SET status = 'active',
            assigned_to = NULL
        WHERE asset_id = ?
    ");
    $stmt->bind_param("i", $assetId);
    $stmt->execute();

    $conn->commit();
    header("Location: return_requests.php");
    exit;

} catch (Exception $e) {

    $conn->rollback();
    header("Location: return_requests.php?error=failed");
    exit;
}
