<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// FIX ERROR LINE 13: Gunakan null coalescing untuk elak undefined key
$adminId = $_SESSION['admin']['admin_id'] ?? $_SESSION['admin']['id'] ?? 0;

$sql = "
    SELECT 
        br.request_id, br.reason, br.start_date, br.return_date,
        br.status, br.support_doc, br.requested_at,
        br.approved_at,
        u.name AS user_name, u.staff_no, u.department,
        a.asset_tag, a.asset_name,
        ad.name AS approved_by_name
    FROM borrow_requests br
    JOIN users u ON br.user_id = u.user_id
    JOIN assets a ON br.asset_id = a.asset_id
    LEFT JOIN admins ad ON br.approved_by = ad.admin_id
    ORDER BY br.requested_at DESC
";

$requests = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan Management | Trackify Premium</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-200: #e2e8f0;
            --white: #ffffff;
            --bg-soft: #fcfcfc;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-soft);
            color: var(--slate-900);
            margin: 0;
            padding: 0;
        }

        /* Nav Header */
        .nav-header {
            background: var(--white);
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
            max-width: 1300px;
            margin: 50px auto;
            padding: 0 40px;
        }

        /* Typography */
        .page-title { margin-bottom: 40px; }
        .page-title h2 { 
            font-family: 'Playfair Display', serif; 
            font-size: 2rem; 
            margin: 0;
        }
        .page-title p { color: var(--slate-600); margin-top: 5px; font-weight: 300; }

        /* Table Design */
        .table-card {
            background: var(--white);
            border: 1px solid var(--slate-200);
            border-radius: 4px; /* Corporate formal look */
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #fafafa;
            text-align: left;
            padding: 18px 20px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            border-bottom: 1px solid var(--slate-200);
        }

        td {
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Identity Styling */
        .text-main { font-weight: 600; display: block; color: var(--slate-900); }
        .text-sub { font-size: 0.8rem; color: #64748b; }
        .asset-tag { font-family: monospace; font-weight: 700; color: #334155; font-size: 0.75rem; }

        /* Badges */
        .status-pill {
            padding: 4px 10px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 2px;
            display: inline-block;
        }
        .pending { background: #fffbeb; color: #92400e; border: 1px solid #fef3c7; }
        .approved { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
        .rejected { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }

        /* Action Buttons */
        .btn-action {
            padding: 8px 16px;
            border: 1px solid var(--slate-900);
            background: transparent;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            cursor: pointer;
            transition: 0.2s;
            margin-right: 5px;
        }
        .btn-approve { background: var(--slate-900); color: white; }
        .btn-approve:hover { background: #334155; }
        .btn-reject { color: #be123c; border-color: #be123c; }
        .btn-reject:hover { background: #be123c; color: white; }

        .view-link {
            font-size: 0.75rem;
            color: #64748b;
            text-decoration: underline;
        }

    </style>
</head>
<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="dashboard.php" class="btn-back">Dashboard Overview</a>
</header>

<div class="container">
    <div class="page-title">
        <h2>Loan Authorization</h2>
        <p>Review and process employee asset requests with administrative oversight.</p>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Requested By</th>
                    <th>Asset Particulars</th>
                    <th>Period</th>
                    <th>Documentation</th>
                    <th>Status</th>
                    <th style="text-align:right">Management</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($requests && $requests->num_rows > 0): ?>
                    <?php while ($r = $requests->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="text-main"><?= htmlspecialchars($r['user_name']) ?></span>
                                <span class="text-sub"><?= htmlspecialchars($r['staff_no']) ?> • <?= htmlspecialchars($r['department']) ?></span>
                            </td>

                            <td>
                                <span class="asset-tag"><?= htmlspecialchars($r['asset_tag']) ?></span>
                                <span class="text-main"><?= htmlspecialchars($r['asset_name']) ?></span>
                            </td>

                            <td>
                                <span class="text-main"><?= date('d M Y', strtotime($r['start_date'])) ?></span>
                                <span class="text-sub">to <?= date('d M Y', strtotime($r['return_date'])) ?></span>
                            </td>

                            <td>
                                <div class="text-sub" style="margin-bottom: 5px; max-width: 200px;">
                                    "<?= htmlspecialchars($r['reason']) ?>"
                                </div>
                                <?php if ($r['support_doc']): ?>
                                    <a class="view-link" href="../<?= htmlspecialchars($r['support_doc']) ?>" target="_blank">View Support Document</a>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php
                                    $statusLabel = strtoupper($r['status']);

                                    // UI mapping (DB kekal)
                                    if ($r['status'] === 'returned') {
                                        $statusLabel = 'COMPLETED';
                                    }
                                ?>
                                <span class="status-pill <?= htmlspecialchars($r['status']) ?>">
                                    <?= $statusLabel ?>
                                </span>
                            </td>

                            <td style="text-align:right">
                                <?php if ($r['status'] === 'pending'): ?>

                                    <form method="POST" action="approve_borrow.php" style="display:inline;">
                                        <input type="hidden" name="request_id" value="<?= $r['request_id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button class="btn-action btn-approve" type="submit">Authorize</button>
                                    </form>

                                    <form method="POST" action="approve_borrow.php" style="display:inline;">
                                        <input type="hidden" name="request_id" value="<?= $r['request_id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button class="btn-action btn-reject" type="submit">Decline</button>
                                    </form>

                                <?php else: ?>

                                    <?php if ($r['status'] === 'approved'): ?>
                                        <span class="text-sub">
                                            Approved by <?= htmlspecialchars($r['approved_by_name'] ?? 'Admin') ?><br>
                                            <?= date('d M Y, h:i A', strtotime($r['approved_at'])) ?>
                                        </span>

                                    <?php elseif ($r['status'] === 'rejected'): ?>
                                        <span class="text-sub">
                                            Declined by <?= htmlspecialchars($r['approved_by_name'] ?? 'Admin') ?><br>
                                            <?= date('d M Y, h:i A', strtotime($r['approved_at'])) ?>
                                        </span>

                                    <?php elseif ($r['status'] === 'returned'): ?>
                                        <span class="text-sub">
                                            Completed<br>
                                            Asset returned on <?= date('d M Y, h:i A', strtotime($r['approved_at'])) ?>
                                        </span>

                                    <?php endif; ?>

                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding: 50px; color: #94a3b8;">No pending authorization requests.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>