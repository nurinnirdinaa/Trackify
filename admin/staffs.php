<?php
session_start();
include '../db.php';

// Pastikan hanya admin yang login boleh akses
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$current_user_role = $_SESSION['admin']['role'];

// Ambil senarai staff
$result = $conn->query("
    SELECT user_id, staff_no, name, email, department, status
    FROM users
    ORDER BY status DESC, name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Registry | Trackify</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">

    <style>
        :root {
            --slate-950: #020617;
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-200: #e2e8f0;
            --bg-soft: #fcfcfc;
            --wine: #991b1b;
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

        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 40px;
        }

        .page-title h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            margin: 0;
        }

        .table-card {
            background: white;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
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

        tr:last-child td { border-bottom: none; }

        .staff-name { font-weight: 600; }
        .staff-meta { font-size: 0.8rem; color: var(--slate-600); }

        .badge {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 4px 10px;
            text-transform: uppercase;
            border-radius: 2px;
            border: 1px solid var(--slate-200);
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-active { background: #22c55e; }
        .status-inactive { background: #cbd5e1; }

        .remove-link {
            color: var(--wine);
            text-decoration: none;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            opacity: 0.6;
        }

        .remove-link:hover {
            opacity: 1;
            text-decoration: underline;
        }

        .read-only-tag {
            font-size: 0.7rem;
            color: #cbd5e1;
            font-style: italic;
        }
    </style>
</head>
<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
</header>

<div class="container">
    <div class="header-row">
        <div class="page-title">
            <h2>Staff Registry</h2>
            <p style="color: var(--slate-600); margin-top: 5px;">
                Registered employees with system access
            </p>
        </div>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Staff ID</th>
                    <th>Staff Details</th>
                    <th>Department</th>
                    <th>Account Status</th>
                    <th style="text-align:right;">Access Control</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <a href="staff_assets.php?user_id=<?= $row['user_id'] ?>" class="badge">
                            <?= htmlspecialchars($row['staff_no']) ?>
                        </a>
                    </td>
                    <td>
                        <div class="staff-name"><?= htmlspecialchars($row['name']) ?></div>
                        <div class="staff-meta">
                            <?= htmlspecialchars($row['email']) ?>
                        </div>
                    </td>
                    <td>
                        <span class="badge"><?= htmlspecialchars($row['department'] ?? '—') ?></span>
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span class="status-dot <?= $row['status'] === 'active' ? 'status-active' : 'status-inactive' ?>"></span>
                            <?= ucfirst($row['status']) ?>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <?php if ($current_user_role === 'super_admin'): ?>
                            <?php if ($row['status'] === 'active'): ?>
                                <a href="revoke_staff.php?id=<?= $row['user_id'] ?>"
                                class="remove-link"
                                onclick="return confirm(
                                    'Confirm offboarding <?= htmlspecialchars($row['name']) ?>?\n\nSystem access will be revoked.'
                                )">
                                Revoke Access
                                </a>
                            <?php else: ?>
                                <span class="read-only-tag">Offboarded</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="read-only-tag">View Only</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>