<?php
include '../db.php'; // Optional: remove if not used
session_start();

if (!isset($_SESSION['admin'])) die("Unauthorized");

if (!isset($_GET['asset_id']) || !is_numeric($_GET['asset_id'])) {
    die("Missing or invalid asset_id.");
}

$asset_id = intval($_GET['asset_id']);
$asset_url = "http://localhost/trackify/view.php?type=asset&id=$asset_id";

// Create temp folder if needed
$PNG_TEMP_DIR = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR;
if (!file_exists($PNG_TEMP_DIR)) mkdir($PNG_TEMP_DIR);

// include QR lib (IKUT CARA ASAL)
include 'lib/qrlib.php';

$filename = $PNG_TEMP_DIR . "qr_asset_$asset_id.png";

// Generate the QR image and save it
QRcode::png($asset_url, $filename, 'L', 5, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>QR Code for Asset #<?= $asset_id ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f8f9fa; font-family: sans-serif; }
    .container { max-width: 500px; margin-top: 50px; }
    .qr-img { width: 100%; max-width: 300px; margin: 0 auto; display: block; }
  </style>
</head>
<body>

<div class="container text-center">
  <h3 class="mb-4">📦 QR Code for Asset</h3>

  <img src="temp/qr_asset_<?= $asset_id ?>.png" class="qr-img" alt="QR Code">

  <a href="temp/qr_asset_<?= $asset_id ?>.png"
     download="trackify_asset_<?= $asset_id ?>.png"
     class="btn btn-success mt-3">
    ⬇️ Download QR Code
  </a>

  <div class="mt-3">
    <a href="assets.php" class="btn btn-secondary">← Back to Assets</a>
  </div>
</div>

</body>
</html>
