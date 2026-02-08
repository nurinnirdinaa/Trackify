<?php
session_start();
include '../db.php';

/* =======================
   PROTECT USER PAGE
======================= */
if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}

// PEMBETULAN RALAT LINE 13: Gunakan user_id mengikut struktur DB anda
$userId = $_SESSION['user']['user_id'];
$error = '';
$success = '';

/* =======================
   FETCH AVAILABLE ASSETS
======================= */
$assets = $conn->query("
    SELECT asset_id, asset_tag, asset_name
    FROM assets
    WHERE status = 'ready'
      AND assigned_to IS NULL
    ORDER BY asset_name ASC
");

/* =======================
   HANDLE FORM SUBMISSION
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $assetId     = intval($_POST['asset_id'] ?? 0);
    $reason      = trim($_POST['reason'] ?? '');
    $startDate   = $_POST['start_date'] ?? '';
    $returnDate  = $_POST['return_date'] ?? '';

    if (!$assetId || !$reason || !$startDate || !$returnDate) {
        $error = "Semua ruangan wajib diisi.";
    } elseif ($returnDate < $startDate) {
        $error = "Tarikh pemulangan tidak boleh sebelum tarikh pinjam.";
    } elseif ($startDate < date('Y-m-d')) {
        $error = "Tarikh mula pinjam tidak boleh pada tarikh lampau.";
    } else {

        $filePath = null;

        if (!empty($_FILES['support_doc']['name'])) {
            $allowedExt = ['pdf','jpg','jpeg','png'];
            $ext = strtolower(pathinfo($_FILES['support_doc']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExt)) {
                $error = "Format fail tidak sah. Hanya PDF, JPG atau PNG dibenarkan.";
            } else {
                $uploadDir = '../uploads/borrow_docs/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileName = 'borrow_' . time() . '_' . $userId . '.' . $ext;
                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['support_doc']['tmp_name'], $targetPath)) {
                    $filePath = 'uploads/borrow_docs/' . $fileName;
                } else {
                    $error = "Gagal memuat naik dokumen sokongan.";
                }
            }
        }

        if (!$error) {
            $stmt = $conn->prepare("
                INSERT INTO borrow_requests 
                (user_id, asset_id, reason, start_date, return_date, support_doc, status, requested_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->bind_param("iissss", $userId, $assetId, $reason, $startDate, $returnDate, $filePath);
            
            if ($stmt->execute()) {
                $success = "Permohonan pinjaman berjaya dihantar. Sila tunggu kelulusan admin.";
            } else {
                $error = "Ralat sistem: Gagal menghantar permohonan.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Equipment | Trackify</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --slate-950: #020617;
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-200: #e2e8f0;
            --bg-soft: #fcfcfc;
            --accent: #2563eb;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-soft);
            color: var(--slate-900);
            margin: 0;
        }

        .nav-header {
            background: #ffffff;
            border-bottom: 1px solid var(--slate-200);
            padding: 20px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            margin: 0;
            letter-spacing: -1px;
        }

        .btn-back {
            text-decoration: none;
            color: var(--slate-600);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .form-card {
            background: white;
            padding: 40px;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
        }

        .form-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin: 0 0 10px 0;
        }

        .subtitle {
            color: var(--slate-600);
            font-size: 0.85rem;
            margin-bottom: 30px;
            font-weight: 300;
        }

        .form-group { margin-bottom: 24px; }

        label {
            display: block;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            color: var(--slate-600);
            margin-bottom: 8px;
        }

        select, input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            box-sizing: border-box;
            background: #fff;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--slate-950);
            outline: none;
        }

        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: var(--slate-950);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.3s;
        }

        .btn-submit:hover { background: #334155; }

        .alert {
            padding: 15px;
            font-size: 0.85rem;
            margin-bottom: 25px;
            border-radius: 4px;
        }
        .error { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }
        .success { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }

        .file-info { font-size: 0.75rem; color: var(--slate-600); margin-top: 5px; font-style: italic; }
    </style>
</head>
<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
</header>

<div class="container">
    <div class="form-card">
        <h2>Request Equipment</h2>
        <p class="subtitle">Submit a request for organizational asset utilization.</p>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Inventory Item</label>
                <select name="asset_id" required>
                    <option value="">-- Select available asset --</option>
                    <?php while ($a = $assets->fetch_assoc()): ?>
                        <option value="<?= $a['asset_id'] ?>">
                            <?= htmlspecialchars($a['asset_tag'] . ' — ' . $a['asset_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Commencement Date</label>
                    <input type="date" name="start_date" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Expected Return</label>
                    <input type="date" name="return_date" required>
                </div>
            </div>

            <div class="form-group">
                <label>Purpose of Request</label>
                <textarea name="reason" rows="3" placeholder="Describe the professional requirement for this asset..." required></textarea>
            </div>

            <div class="form-group">
                <label>Supporting Documentation</label>
                <input type="file" name="support_doc" style="border: none; padding-left: 0;">
                <div class="file-info">Optional: PDF, JPG, or PNG (Max 2MB).</div>
            </div>

            <button type="submit" class="btn-submit">Submit Formal Request</button>
        </form>
    </div>
</div>

</body>
</html>