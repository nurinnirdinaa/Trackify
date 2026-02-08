<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) die("Unauthorized");

$id = intval($_GET['id']);
$conn->query("DELETE FROM assets WHERE asset_id=$id");

header("Location: assets.php");
exit;
