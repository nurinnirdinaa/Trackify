<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$sql = "
    SELECT 
        br.request_id, br.start_date, br.return_date, br.approved_at,
        u.name AS user_name, u.staff_no, u.department,
        a.asset_id, a.asset_tag, a.asset_name
    FROM borrow_requests br
    JOIN users u ON br.user_id = u.user_id
    JOIN assets a ON br.asset_id = a.asset_id
    WHERE br.status = 'approved'
    ORDER BY br.return_date ASC
";

$results = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset Returns | Trackify Premium</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">

    <style>
        :root {
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-200: #e2e8f0;
            --wine: #991b1b;
            --bg-soft: #fcfcfc;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-soft);
            color: var(--slate-900);
            margin: 0;
            padding: 0;
        }

        /* Executive Header */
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

        .back-link {
            text-decoration: none;
            color: var(--slate-600);
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 40px;
        }

        .page-title { margin-bottom: 40px; }
        .page-title h2 { 
            font-family: 'Playfair Display', serif; 
            font-size: 2rem; 
            margin: 0;
        }

        /* Registry Table */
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
            text-align: left;
            padding: 15px 20px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            border-bottom: 1px solid var(--slate-200);
        }

        td {
            padding: 18px 20px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            font-size: 0.9rem;
        }

        .text-main { font-weight: 600; display: block; color: var(--slate-900); }
        .text-sub { font-size: 0.8rem; color: #64748b; }
        .asset-tag { font-family: monospace; font-weight: 700; color: #64748b; font-size: 0.75rem; }

        /* Status Styling */
        .pill {
            padding: 4px 10px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 2px;
            display: inline-block;
        }
        .status-borrowed { background: #eff6ff; color: #1e40af; border: 1px solid #dbeafe; }
        .status-overdue { background: #fef2f2; color: var(--wine); border: 1px solid #fee2e2; }

        /* Action Button */
        .btn-return {
            background: transparent;
            border: 1px solid var(--slate-900);
            color: var(--slate-900);
            padding: 8px 16px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-return:hover {
            background: var(--slate-900);
            color: #ffffff;
        }

        .date-display {
            font-weight: 500;
            color: var(--slate-900);
        }

        .date-overdue { color: var(--wine); font-weight: 700; }
    </style>
</head>

<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="dashboard.php" class="back-link">Return to Dashboard</a>
</header>

<div class="container">
    <div class="page-title">
        <h2>Asset Return Registry</h2>
        <p style="color: #64748b; font-weight: 300;">Manage incoming assets and verify return conditions.</p>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Borrower Details</th>
                    <th>Asset Particulars</th>
                    <th>Expected Return</th>
                    <th>Status</th>
                    <th style="text-align:right">Action</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($results->num_rows > 0): ?>
                <?php while ($r = $results->fetch_assoc()): 
                    $overdue = (date('Y-m-d') > $r['return_date']);
                ?>
                <tr>
                    <td>
                        <span class="text-main"><?= htmlspecialchars($r['user_name']) ?></span>
                        <span class="text-sub"><?= $r['staff_no'] ?> | <?= $r['department'] ?></span>
                    </td>
                    <td>
                        <span class="asset-tag"><?= $r['asset_tag'] ?></span>
                        <span class="text-main"><?= htmlspecialchars($r['asset_name']) ?></span>
                    </td>
                    <td>
                        <span class="<?= $overdue ? 'date-overdue' : 'date-display' ?>">
                            <?= date('d M Y', strtotime($r['return_date'])) ?>
                        </span>
                        <div class="text-sub">Started: <?= date('d M Y', strtotime($r['start_date'])) ?></div>
                    </td>
                    <td>
                        <?php if ($overdue): ?>
                            <span class="pill status-overdue">Overdue</span>
                        <?php else: ?>
                            <span class="pill status-borrowed">Active Loan</span>
                        <?php endif; ?>
                    </td>
                    <td align="right">
                        <form method="POST" action="process_return.php">
                            <input type="hidden" name="request_id" value="<?= $r['request_id'] ?>">
                            <input type="hidden" name="asset_id" value="<?= $r['asset_id'] ?>">
                            <button type="submit" class="btn-return" onclick="return confirm('Confirm receipt of this asset?')">Acknowledge Return</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding: 50px; color: #94a3b8;">
                        No assets are currently out on loan.
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

</body>
</html>