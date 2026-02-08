<?php
session_start();
include '../db.php';

/* ===== AUTH CHECK (USER ONLY) ===== */
if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}

$userId = $_SESSION['user']['user_id'];

/* ===== FETCH BORROW HISTORY ===== */
$sql = "
    SELECT 
        br.request_id, 
        br.reason, 
        br.start_date, 
        br.return_date, 
        br.status, 
        br.requested_at, 
        br.approved_at,
        a.asset_tag, 
        a.asset_name
    FROM borrow_requests br
    JOIN assets a ON br.asset_id = a.asset_id
    WHERE br.user_id = ?
    ORDER BY br.requested_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$history = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Activity Log | Trackify</title>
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
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s;
        }

        .btn-back:hover { color: var(--slate-950); }

        .container {
            max-width: 1100px;
            margin: 50px auto;
            padding: 0 40px;
        }

        .header-row {
            margin-bottom: 30px;
        }

        .header-row h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            margin: 0;
        }

        /* Table Design */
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
            font-size: 0.65rem;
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

        /* Badge Styles */
        .badge {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 4px 10px;
            text-transform: uppercase;
            border-radius: 2px;
            display: inline-block;
        }
        .pending { background: #fffbeb; color: #92400e; border: 1px solid #fef3c7; }
        .approved { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
        .rejected { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }
        .returned { background: #f8fafc; color: #475569; border: 1px solid var(--slate-200); }

        .overdue-tag {
            background: #991b1b;
            color: white;
            font-size: 0.6rem;
            padding: 2px 6px;
            border-radius: 2px;
            margin-top: 5px;
            display: inline-block;
            text-transform: uppercase;
            font-weight: 700;
        }

        .asset-name { font-weight: 600; display: block; }
        .asset-tag { font-family: monospace; font-size: 0.8rem; color: var(--slate-600); }
        .date-sub { font-size: 0.75rem; color: #94a3b8; }

    </style>
</head>

<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
</header>

<div class="container">
    <div class="header-row">
        <h2>Activity Log</h2>
        <p style="color: var(--slate-600); margin: 5px 0 0; font-weight: 300;">A complete overview of your asset utilization history.</p>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Asset Details</th>
                    <th>Loan Period</th>
                    <th>Status</th>
                    <th>Timeline</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($history->num_rows > 0): ?>
            <?php while ($row = $history->fetch_assoc()): 
                $overdue = (
                    $row['status'] === 'approved' && 
                    date('Y-m-d') > $row['return_date']
                );
            ?>
            <tr>
                <td>
                    <span class="asset-name"><?= htmlspecialchars($row['asset_name']) ?></span>
                    <span class="asset-tag"><?= htmlspecialchars($row['asset_tag']) ?></span>
                </td>

                <td>
                    <div style="font-weight: 500;"><?= date('d M Y', strtotime($row['start_date'])) ?></div>
                    <div class="date-sub">to <?= date('d M Y', strtotime($row['return_date'])) ?></div>
                    <?php if ($overdue): ?>
                        <span class="overdue-tag">Overdue</span>
                    <?php endif; ?>
                </td>

                <td>
                    <span class="badge <?= $row['status'] ?>">
                        <?= htmlspecialchars($row['status']) ?>
                    </span>
                </td>

                <td>
                    <div class="date-sub">Requested: <?= date('d/m/y H:i', strtotime($row['requested_at'])) ?></div>
                    <?php if ($row['approved_at']): ?>
                        <div class="date-sub" style="color: var(--slate-900);">Processed: <?= date('d/m/y H:i', strtotime($row['approved_at'])) ?></div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="4" style="text-align: center; color: var(--slate-600); padding: 50px;">
                    No activity recorded in your history.
                </td>
            </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

</body>
</html>