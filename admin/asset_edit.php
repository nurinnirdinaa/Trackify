<?php
session_start();
include '../db.php';

// Debugging: Buka ini jika form masih tidak keluar untuk lihat error
// ini_set('display_errors', 1); error_reporting(E_ALL);

if (!isset($_SESSION['admin'])) die("Unauthorized");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid asset ID");
}

$asset_id = intval($_GET['id']);

/* =========================
   GET ASSET DATA
========================= */
$stmt = $conn->prepare("SELECT * FROM assets WHERE asset_id = ?");
$stmt->bind_param("i", $asset_id);
$stmt->execute();
$asset = $stmt->get_result()->fetch_assoc();

if (!$asset) die("Asset not found");

/* =========================
   UPDATE ASSET LOGIC
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : NULL;

    $stmt = $conn->prepare("
        UPDATE assets SET
            asset_name = ?, category_id = ?, brand = ?, model = ?,
            serial_number = ?, location = ?, department = ?, status = ?,
            condition_status = ?, purchase_date = ?, purchase_cost = ?,
            supplier = ?, warranty_expiry = ?, remarks = ?, assigned_to = ?
        WHERE asset_id = ?
    ");

    $stmt->bind_param(
        "sissssssssdsssii",
        $_POST['asset_name'], $_POST['category_id'], $_POST['brand'], $_POST['model'],
        $_POST['serial_number'], $_POST['location'], $_POST['department'], $_POST['status'],
        $_POST['condition_status'], $_POST['purchase_date'], $_POST['purchase_cost'],
        $_POST['supplier'], $_POST['warranty_expiry'], $_POST['remarks'], $assigned_to,
        $asset_id
    );

    if ($stmt->execute()) {
        header("Location: assets.php?msg=updated");
        exit;
    } else {
        $error = "Update failed: " . $conn->error;
    }
}

/* =========================
   LOAD CATEGORIES & USERS
========================= */
$categories = $conn->query("SELECT category_id, category_name FROM asset_categories WHERE status = 'active' ORDER BY category_name");
$users = $conn->query("SELECT user_id, staff_no, name FROM users WHERE status = 'active' ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Asset | Trackify Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1e293b;
            --accent: #3b82f6;
            --bg: #f8fafc;
            --border: #e2e8f0;
            --white: #ffffff;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--primary);
            margin: 0;
            padding: 40px 0;
        }

        .container { max-width: 900px; margin: 0 auto; padding: 0 20px; }

        .form-header {
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .form-header h2 { font-size: 1.75rem; font-weight: 700; margin: 0; }
        .btn-back { text-decoration: none; color: #64748b; font-size: 0.9rem; font-weight: 500; }

        .card {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            margin-bottom: 25px;
        }

        .card-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
        }

        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full-width { grid-column: span 2; }

        .form-group { margin-bottom: 15px; }
        label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: #475569;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            box-sizing: border-box;
            transition: 0.2s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        input[readonly] { background-color: #f1f5f9; color: #64748b; font-weight: 600; }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 20px;
            margin-top: 20px;
        }

        .btn-update {
            background: var(--primary);
            color: white;
            padding: 14px 30px;
            border-radius: 12px;
            border: none;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-update:hover { background: #0f172a; transform: translateY(-2px); }
        .btn-cancel { text-decoration: none; color: #ef4444; font-weight: 600; font-size: 0.95rem; }

        @media (max-width: 600px) { .grid { grid-template-columns: 1fr; } .full-width { grid-column: span 1; } }
    </style>
</head>
<body>

<div class="container">
    <div class="form-header">
        <div>
            <h2>Edit Asset Details</h2>
            <p style="color: #64748b; margin: 5px 0 0 0;">Modify information for asset: <strong><?= htmlspecialchars($asset['asset_tag']) ?></strong></p>
        </div>
        <a href="assets.php" class="btn-back">← Cancel & Return</a>
    </div>

    <form method="post">
        
        <div class="card">
            <div class="card-title">Core Information</div>
            <div class="grid">
                <div class="form-group">
                    <label>Asset Tag (Locked)</label>
                    <input type="text" value="<?= htmlspecialchars($asset['asset_tag']) ?>" readonly>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" required>
                        <?php while ($c = $categories->fetch_assoc()): ?>
                            <option value="<?= $c['category_id'] ?>" <?= ($c['category_id'] == $asset['category_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['category_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group full-width">
                    <label>Asset Name</label>
                    <input name="asset_name" value="<?= htmlspecialchars($asset['asset_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Brand</label>
                    <input name="brand" value="<?= htmlspecialchars($asset['brand']) ?>">
                </div>
                <div class="form-group">
                    <label>Model</label>
                    <input name="model" value="<?= htmlspecialchars($asset['model']) ?>">
                </div>
                <div class="form-group full-width">
                    <label>Serial Number</label>
                    <input name="serial_number" value="<?= htmlspecialchars($asset['serial_number']) ?>">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Location & Custodian</div>
            <div class="grid">
                <div class="form-group">
                    <label>Location</label>
                    <input name="location" value="<?= htmlspecialchars($asset['location']) ?>">
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <input name="department" value="<?= htmlspecialchars($asset['department']) ?>">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?= $asset['status']=='active'?'selected':'' ?>>Active</option>
                        <option value="maintenance" <?= $asset['status']=='maintenance'?'selected':'' ?>>Maintenance</option>
                        <option value="disposed" <?= $asset['status']=='disposed'?'selected':'' ?>>Disposed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Condition</label>
                    <select name="condition_status">
                        <option value="new" <?= $asset['condition_status']=='new'?'selected':'' ?>>New</option>
                        <option value="good" <?= $asset['condition_status']=='good'?'selected':'' ?>>Good</option>
                        <option value="fair" <?= $asset['condition_status']=='fair'?'selected':'' ?>>Fair</option>
                        <option value="poor" <?= $asset['condition_status']=='poor'?'selected':'' ?>>Poor</option>
                    </select>
                </div>
                <div class="form-group full-width">
                    <label>Assigned To</label>
                    <select name="assigned_to">
                        <option value="">-- Shared / Not Assigned --</option>
                        <?php $users->data_seek(0); while ($u = $users->fetch_assoc()): ?>
                            <option value="<?= $u['user_id'] ?>" <?= ($u['user_id'] == $asset['assigned_to']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['staff_no'] . ' - ' . $u['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Financial & Extras</div>
            <div class="grid">
                <div class="form-group">
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" value="<?= $asset['purchase_date'] ?>">
                </div>
                <div class="form-group">
                    <label>Purchase Cost (RM)</label>
                    <input type="number" step="0.01" name="purchase_cost" value="<?= $asset['purchase_cost'] ?>">
                </div>
                <div class="form-group">
                    <label>Supplier</label>
                    <input name="supplier" value="<?= htmlspecialchars($asset['supplier']) ?>">
                </div>
                <div class="form-group">
                    <label>Warranty Expiry</label>
                    <input type="date" name="warranty_expiry" value="<?= $asset['warranty_expiry'] ?>">
                </div>
                <div class="form-group full-width">
                    <label>Remarks</label>
                    <textarea name="remarks" style="height: 100px;"><?= htmlspecialchars($asset['remarks']) ?></textarea>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a href="assets.php" class="btn-cancel">Discard Changes</a>
            <button type="submit" class="btn-update">Save Changes</button>
        </div>
    </form>
</div>

</body>
</html>