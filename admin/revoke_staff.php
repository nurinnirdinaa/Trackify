<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// HANYA super_admin
if ($_SESSION['admin']['role'] !== 'super_admin') {
    http_response_code(403);
    die('Access denied');
}

$user_id = intval($_GET['id'] ?? 0);

if ($user_id <= 0) {
    header("Location: staffs.php");
    exit;
}

// Soft revoke (offboarding)
$conn->query("
    UPDATE users 
    SET status = 'inactive' 
    WHERE user_id = $user_id
");

header("Location: staffs.php?revoked=1");
exit;