<?php
session_start();
include '../db.php';

// Pastikan hanya admin yang sudah login boleh akses
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$current_user_role = $_SESSION['admin']['role'];

// Query untuk senarai admin
$result = $conn->query("SELECT admin_id, name, email, role, status FROM admins ORDER BY role DESC, name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Administrator Registry | Trackify</title>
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

        /* Top Navigation Header */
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

        /* Table Card Design */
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
            text-align: left;
            padding: 16px 24px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #94a3b8;
            border-bottom: 1px solid var(--slate-200);
        }

        td {
            padding: 20px 24px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
            vertical-align: middle;
        }

        tr:last-child td { border-bottom: none; }

        /* Typography & Components */
        .admin-name { font-weight: 600; color: var(--slate-900); display: block; }
        .admin-email { font-size: 0.8rem; color: var(--slate-600); font-weight: 400; }

        .badge {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 4px 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 2px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-role { background: #f8fafc; color: var(--slate-900); border: 1px solid var(--slate-200); }
        .badge-super { background: var(--slate-950); color: white; }
        
        .status-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; }
        .status-active { background: #22c55e; }
        .status-inactive { background: #cbd5e1; }

        /* Action Buttons */
        .btn-add {
            background: var(--slate-900);
            color: white;
            padding: 12px 24px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-add:hover { background: #334155; transform: translateY(-1px); }

        .remove-link {
            color: var(--wine);
            text-decoration: none;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.6;
            transition: 0.3s;
        }

        .remove-link:hover { opacity: 1; text-decoration: underline; }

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
            <h2>Administrator Registry</h2>
            <p style="color: var(--slate-600); margin: 5px 0 0 0; font-weight: 300;">Authorized personnel with system-wide access control.</p>
        </div>
        
        <?php if ($current_user_role === 'super_admin'): ?>
            <a href="add_admin.php" class="btn-add">Invite New Admin</a>
        <?php endif; ?>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Administrator Details</th>
                    <th>Security Privilege</th>
                    <th>Account Status</th>
                    <th style="text-align: right;">System Control</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <span class="admin-name"><?= htmlspecialchars($row['name']) ?></span>
                        <span class="admin-email"><?= htmlspecialchars($row['email']) ?></span>
                    </td>
                    <td>
                        <?php if ($row['role'] === 'super_admin'): ?>
                            <span class="badge badge-super">Super Admin</span>
                        <?php else: ?>
                            <span class="badge badge-role">Asset Admin</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; font-weight: 500;">
                            <span class="status-dot <?= $row['status'] === 'active' ? 'status-active' : 'status-inactive' ?>"></span>
                            <?= ucfirst($row['status']) ?>
                        </div>
                    </td>
                    <td style="text-align: right;">
                        <?php if ($current_user_role === 'super_admin'): ?>
                            <?php if ($row['admin_id'] != $_SESSION['admin']['admin_id']): ?>
                                <a href="delete_admin.php?id=<?= $row['admin_id'] ?>" 
                                   class="remove-link" 
                                   onclick="return confirm('Confirm revocation of administrative privileges for <?= htmlspecialchars($row['name']) ?>?')">Revoke Access</a>
                            <?php else: ?>
                                <span class="read-only-tag">(Self)</span>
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