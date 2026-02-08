<?php
session_start();
include '../db.php';

/* =======================
   AUTH CHECK
======================= */
if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}

$userId = $_SESSION['user']['user_id'];
$error = '';
$success = '';

/* =======================
   CHECK ACTIVE BORROW
======================= */
$stmt = $conn->prepare("
    SELECT COUNT(*) c
    FROM borrow_requests
    WHERE user_id = ?
    AND status IN ('approved','borrowed')
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$activeBorrow = $stmt->get_result()->fetch_assoc()['c'];

/* =======================
   CHECK EXISTING OFFBOARDING
======================= */
$stmt = $conn->prepare("
    SELECT status FROM offboarding_requests
    WHERE user_id = ?
    ORDER BY offboarding_id DESC
    LIMIT 1
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();

/* =======================
   HANDLE FORM SUBMIT
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $remarks = trim($_POST['remarks'] ?? '');
    $supportDocPath = '';

    if ($activeBorrow > 0) {
        $error = "You need to return your borrowed assets before you can proceed with offboarding.";
    } elseif ($existing && $existing['status'] === 'pending') {
        $error = "You already have a pending offboarding request.";
    }

    /* =======================
       FILE VALIDATION (REQUIRED)
    ======================= */
    if (!$error) {
        if (empty($_FILES['support_doc']['name'])) {
            $error = "Supporting document is required for offboarding.";
        } else {
            $allowedExt = ['pdf','jpg','jpeg','png'];
            $ext = strtolower(pathinfo($_FILES['support_doc']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExt)) {
                $error = "Invalid file format. Only PDF, JPG, or PNG files are allowed.";
            } elseif ($_FILES['support_doc']['size'] > 2 * 1024 * 1024) {
                $error = "File size must not exceed 2MB.";
            } else {
                $uploadDir = '../uploads/offboarding_docs/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileName = 'offboarding_' . $userId . '_' . time() . '.' . $ext;
                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['support_doc']['tmp_name'], $targetPath)) {
                    $supportDocPath = 'uploads/offboarding_docs/' . $fileName;
                } else {
                    $error = "Failed to upload supporting document.";
                }
            }
        }
    }

    /* =======================
       INSERT OFFBOARDING
    ======================= */
    if (!$error) {
        $stmt = $conn->prepare("
            INSERT INTO offboarding_requests (user_id, support_doc, remarks)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $userId, $supportDocPath, $remarks);
        $stmt->execute();

        $success = "Your offboarding request has been submitted and is pending admin approval.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Offboarding Request | Trackify</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">

    <style>
        :root {
            --slate-950:#020617;
            --slate-900:#0f172a;
            --slate-600:#475569;
            --slate-200:#e2e8f0;
            --bg-soft:#fcfcfc;
            --danger:#991b1b;
        }

        body {
            font-family:'Inter',sans-serif;
            background:var(--bg-soft);
            margin:0;
            color:var(--slate-900);
        }

        .nav-header {
            background:#fff;
            border-bottom:1px solid var(--slate-200);
            padding:20px 60px;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }

        .nav-header h1 {
            font-family:'Playfair Display',serif;
            font-size:1.5rem;
            margin:0;
        }

        .btn-back {
            font-size:0.75rem;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:1px;
            text-decoration:none;
            color:var(--slate-600);
        }

        .container {
            max-width:600px;
            margin:50px auto;
            padding:0 20px;
        }

        .form-card {
            background:#fff;
            border:1px solid var(--slate-200);
            border-radius:4px;
            padding:40px;
        }

        .form-card h2 {
            font-family:'Playfair Display',serif;
            font-size:1.8rem;
            margin:0 0 10px;
        }

        .subtitle {
            font-size:0.85rem;
            color:var(--slate-600);
            margin-bottom:30px;
            font-weight:300;
        }

        .form-group {
            margin-bottom:22px;
        }

        label {
            display:block;
            font-size:0.7rem;
            text-transform:uppercase;
            letter-spacing:1px;
            font-weight:600;
            color:var(--slate-600);
            margin-bottom:8px;
        }

        textarea, input[type="file"] {
            width:100%;
            font-family:'Inter',sans-serif;
            font-size:0.9rem;
        }

        textarea {
            padding:12px;
            border:1px solid var(--slate-200);
            border-radius:4px;
            resize:vertical;
        }

        .file-info {
            font-size:0.75rem;
            color:var(--slate-600);
            margin-top:5px;
            font-style:italic;
        }

        .alert {
            padding:15px;
            font-size:0.85rem;
            border-radius:4px;
            margin-bottom:25px;
        }

        .error {
            background:#fef2f2;
            color:#991b1b;
            border:1px solid #fee2e2;
        }

        .success {
            background:#f0fdf4;
            color:#166534;
            border:1px solid #dcfce7;
        }

        .btn-danger {
            width:100%;
            padding:16px;
            background:var(--danger);
            color:#fff;
            border:none;
            border-radius:4px;
            font-size:0.75rem;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:1.5px;
            cursor:pointer;
        }

        .btn-danger:disabled {
            background:#fecaca;
            cursor:not-allowed;
        }
    </style>
</head>
<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
</header>

<div class="container">
    <div class="form-card">
        <h2>Offboarding Request</h2>
        <p class="subtitle">
            Submit this request if you are preparing to leave the organization.
            Supporting documentation is required for verification purposes.
        </p>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
            <form method="POST" enctype="multipart/form-data" onsubmit="return confirmOffboarding();">

                <div class="form-group">
                    <label>Supporting Document (Required)</label>
                    <input type="file" name="support_doc" required>
                    <div class="file-info">Accepted formats: PDF, JPG, PNG (Max 2MB)</div>
                </div>

                <div class="form-group">
                    <label>Remarks / Reason (Optional)</label>
                    <textarea name="remarks" rows="3" placeholder="e.g. Internship completed, End of contract"></textarea>
                </div>

                <button type="submit" class="btn-danger" <?= $activeBorrow > 0 ? 'disabled' : '' ?>>
                    Submit Offboarding Request
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
function confirmOffboarding() {
    return confirm(
        "You are about to submit an offboarding request.\n\n" +
        "Your account will be deactivated after admin approval.\n\n" +
        "Do you wish to proceed?"
    );
}
</script>

</body>
</html>
