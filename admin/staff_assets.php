<?php
session_start();
include '../db.php';

/* =======================
   ACCESS CONTROL
======================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = intval($_GET['user_id'] ?? 0);
if ($user_id <= 0) {
    header("Location: staffs.php");
    exit;
}

/* =======================
   FETCH STAFF INFO
======================= */
$staff = $conn->query("
    SELECT staff_no, name, email, department, status
    FROM users
    WHERE user_id = $user_id
")->fetch_assoc();

if (!$staff) {
    die('Staff not found');
}

/* =======================
   FETCH ASSIGNED ASSETS
======================= */
$assets = $conn->query("
    SELECT
        asset_tag,
        asset_name,
        category_id,
        updated_at AS assigned_at
    FROM assets
    WHERE assigned_to = $user_id
      AND status = 'deployed'
    ORDER BY asset_name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assigned Assets | Trackify</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">

    <style>
        :root {
            --slate-950: #020617;
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-200: #e2e8f0;
            --bg-soft: #fcfcfc;
            --warning: #b45309;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-soft);
            margin: 0;
            color: var(--slate-900);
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
        }

        .btn-back {
            text-decoration: none;
            color: var(--slate-600);
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .container {
            max-width: 1100px;
            margin: 50px auto;
            padding: 0 40px;
        }

        .staff-card {
            background: #ffffff;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            padding: 30px;
            margin-bottom: 40px;
        }

        .staff-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin: 0;
        }

        .staff-meta {
            margin-top: 6px;
            color: var(--slate-600);
            font-size: 0.9rem;
        }

        .badge {
            display: inline-block;
            margin-top: 12px;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 4px 10px;
            text-transform: uppercase;
            border-radius: 2px;
            border: 1px solid var(--slate-200);
        }

        .badge-inactive {
            border-color: var(--warning);
            color: var(--warning);
        }

        .table-card {
            background: #ffffff;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #fafafa;
            padding: 16px 24px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #94a3b8;
            border-bottom: 1px solid var(--slate-200);
            text-align: left;
        }

        td {
            padding: 20px 24px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .empty-state {
            padding: 40px;
            text-align: center;
            color: var(--slate-600);
            font-style: italic;
        }
    </style>
</head>
<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="staffs.php" class="btn-back">← Back to Staff Registry</a>
</header>

<div class="container">

    <!-- STAFF INFO -->
    <div class="staff-card">
        <h2 class="staff-name"><?= htmlspecialchars($staff['name']) ?></h2>
        <div class="staff-meta">
            <?= htmlspecialchars($staff['staff_no']) ?> · 
            <?= htmlspecialchars($staff['email']) ?> · 
            <?= htmlspecialchars($staff['department'] ?? '—') ?>
        </div>

        <?php if ($staff['status'] !== 'active'): ?>
            <span class="badge badge-inactive">Inactive Account</span>
        <?php endif; ?>
    </div>

    <!-- ASSET TABLE -->
    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Asset Tag</th>
                    <th>Asset Name</th>
                    <th>Category ID</th>
                    <th>Assigned Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($assets->num_rows === 0): ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            No active assets currently assigned to this staff.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $assets->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['asset_tag']) ?></td>
                        <td><?= htmlspecialchars($row['asset_name']) ?></td>
                        <td><?= htmlspecialchars($row['category_id'] ?? '-') ?></td>
                        <td><?= date('d M Y', strtotime($row['assigned_at'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>