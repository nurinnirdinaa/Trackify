<?php
session_start();
include '../db.php';

/* =======================
   PROTECT ADMIN ACCESS
======================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: borrow_requests.php");
    exit;
}

$adminId   = $_SESSION['admin']['admin_id'] ?? $_SESSION['admin']['id'] ?? 0;
$requestId = intval($_POST['request_id'] ?? 0);
$action    = $_POST['action'] ?? '';

if (!$requestId || !in_array($action, ['approve', 'reject'])) {
    header("Location: borrow_requests.php");
    exit;
}

/* =======================
   START TRANSACTION
======================= */
$conn->begin_transaction();

try {

    /* =======================
       GET REQUEST (LOCK ROW)
    ======================= */
    $stmt = $conn->prepare("
        SELECT 
            br.user_id,
            br.asset_id,
            br.status
        FROM borrow_requests br
        WHERE br.request_id = ?
        FOR UPDATE
    ");
    $stmt->bind_param("i", $requestId);
    $stmt->execute();
    $req = $stmt->get_result()->fetch_assoc();

    if (!$req) {
        throw new Exception("Request not found.");
    }

    if ($req['status'] !== 'pending') {
        throw new Exception("Request already processed.");
    }

    /* =======================
       GET ASSET NAME
    ======================= */
    $stmt = $conn->prepare("
        SELECT asset_name
        FROM assets
        WHERE asset_id = ?
    ");
    $stmt->bind_param("i", $req['asset_id']);
    $stmt->execute();
    $asset = $stmt->get_result()->fetch_assoc();

    if (!$asset) {
        throw new Exception("Asset not found.");
    }

    /* =======================
       HANDLE APPROVE
    ======================= */
    if ($action === 'approve') {

        // Update borrow request
        $stmt = $conn->prepare("
            UPDATE borrow_requests
            SET status = 'approved',
                approved_by = ?,
                approved_at = NOW()
            WHERE request_id = ?
        ");
        $stmt->bind_param("ii", $adminId, $requestId);
        $stmt->execute();

        // Update asset
        $stmt = $conn->prepare("
            UPDATE assets
            SET status = 'borrowed',
                assigned_to = ?
            WHERE asset_id = ?
        ");
        $stmt->bind_param("ii", $req['user_id'], $req['asset_id']);
        $stmt->execute();

        // Insert notification (APPROVED)
        $title = "Borrow Request Approved";
        $message = "Your application to borrow {$asset['asset_name']} has been approved. Please return it within the approved period.";

        $stmt = $conn->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, 'borrow_approved')
        ");
        $stmt->bind_param("iss", $req['user_id'], $title, $message);
        $stmt->execute();
    }

    /* =======================
       HANDLE REJECT
    ======================= */
    elseif ($action === 'reject') {

        // Update borrow request
        $stmt = $conn->prepare("
            UPDATE borrow_requests
            SET status = 'rejected',
                approved_by = ?,
                approved_at = NOW()
            WHERE request_id = ?
        ");
        $stmt->bind_param("ii", $adminId, $requestId);
        $stmt->execute();

        // Insert notification (REJECTED)
        $title = "Borrow Request Rejected";
        $message = "Your application to borrow {$asset['asset_name']} has been rejected.";

        $stmt = $conn->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, 'borrow_rejected')
        ");
        $stmt->bind_param("iss", $req['user_id'], $title, $message);
        $stmt->execute();
    }

    /* =======================
       COMMIT
    ======================= */
    $conn->commit();

    header("Location: borrow_requests.php");
    exit;

} catch (Exception $e) {

    /* =======================
       ROLLBACK ON ERROR
    ======================= */
    $conn->rollback();

    // Optional debug
    // error_log($e->getMessage());

    header("Location: borrow_requests.php?error=process_failed");
    exit;
}
