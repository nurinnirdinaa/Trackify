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

/* =======================
   USER NOTIFICATIONS
======================= */
// Unread count
$stmt = $conn->prepare("
    SELECT COUNT(*) c 
    FROM notifications 
    WHERE user_id = ? AND is_read = 0
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$unreadNoti = $stmt->get_result()->fetch_assoc()['c'];

// Latest notifications
$stmt = $conn->prepare("
    SELECT title, message, created_at 
    FROM notifications 
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$notifications = $stmt->get_result();

/* =======================
   FETCH USER DETAILS
======================= */
$stmt = $conn->prepare("SELECT staff_no, name, email, department FROM users WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* =======================
   DASHBOARD STATS
======================= */
// Total Requests
$stmt = $conn->prepare("SELECT COUNT(*) c FROM borrow_requests WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalRequests = $stmt->get_result()->fetch_assoc()['c'];

// Active Borrowing
$stmt = $conn->prepare("SELECT COUNT(*) c FROM borrow_requests WHERE user_id = ? AND status = 'approved'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$activeBorrow = $stmt->get_result()->fetch_assoc()['c'];

// Overdue
$stmt = $conn->prepare("SELECT COUNT(*) c FROM borrow_requests WHERE user_id = ? AND status = 'approved' AND return_date < CURDATE()");
$stmt->bind_param("i", $userId);
$stmt->execute();
$overdue = $stmt->get_result()->fetch_assoc()['c'];

/* =======================
   ASSIGNED ASSETS
======================= */
$stmt = $conn->prepare("SELECT asset_tag, asset_name FROM assets WHERE assigned_to = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$assignedAssets = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard | Trackify</title>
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
            --danger: #991b1b;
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
            padding: 15px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            margin: 0;
            letter-spacing: -1px;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--slate-600);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-left: 30px;
            transition: 0.3s;
        }

        .nav-links a:hover { color: var(--accent); }
        .nav-links a.logout { color: #ef4444; }

        /* =======================
   NOTIFICATION BELL
======================= */
.noti-wrapper { position: relative; }

.noti-bell {
    cursor: pointer;
    font-size: 18px;
    position: relative;
}

.noti-badge {
    position: absolute;
    top: -6px;
    right: -10px;
    background: #ef4444;
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 999px;
    font-weight: 600;
}

.noti-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: 30px;
    width: 320px;
    background: white;
    border: 1px solid var(--slate-200);
    border-radius: 6px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.12);
    z-index: 999;
}

.noti-dropdown h4 {
    margin: 0;
    padding: 12px;
    border-bottom: 1px solid var(--slate-200);
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.noti-item {
    padding: 12px;
    border-bottom: 1px solid #f1f5f9;
}

.noti-item p {
    font-size: 0.8rem;
    margin: 4px 0;
}

.noti-item small {
    color: #64748b;
    font-size: 0.7rem;
}

.noti-empty {
    padding: 20px;
    text-align: center;
    color: var(--slate-600);
    font-size: 0.85rem;
}


        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 40px;
        }

        /* Welcome Section */
        .welcome-hero {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .user-profile { display: flex; align-items: center; gap: 20px; }
        .avatar {
            width: 60px;
            height: 60px;
            background: var(--slate-900);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-family: 'Playfair Display', serif;
        }

        .welcome-text h2 { 
            font-family: 'Playfair Display', serif; 
            font-size: 1.8rem; 
            margin: 0; 
        }
        .welcome-text p { color: var(--slate-600); margin: 5px 0 0; font-size: 0.9rem; }

        /* Quick Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--slate-200);
            padding: 25px;
            border-radius: 4px;
        }

        .stat-card h4 {
            margin: 0;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--slate-600);
        }

        .stat-card .value {
            font-size: 2rem;
            font-weight: 300;
            margin-top: 10px;
            color: var(--slate-950);
        }

        .stat-card.alert .value { color: var(--danger); font-weight: 600; }

        /* Action Buttons */
        .btn-group { margin-bottom: 50px; display: flex; gap: 15px; }
        .btn {
            padding: 14px 28px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-decoration: none;
            border-radius: 4px;
            transition: 0.3s;
        }
        .btn-primary { background: var(--slate-950); color: white; }
        .btn-primary:hover { background: var(--accent); }
        .btn-outline { border: 1px solid var(--slate-200); color: var(--slate-600); }
        .btn-outline:hover { background: #f8fafc; color: var(--slate-900); }

        /* Assets Table */
        .section-header {
            border-bottom: 1px solid var(--slate-200);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .section-header h3 { font-family: 'Playfair Display', serif; font-size: 1.3rem; margin: 0; }

        .table-card {
            background: white;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            overflow: hidden;
        }

        table { width: 100%; border-collapse: collapse; }
        th {
            background: #fafafa;
            text-align: left;
            padding: 15px 25px;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            border-bottom: 1px solid var(--slate-200);
        }
        td {
            padding: 18px 25px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
        }
        .tag {
            font-family: monospace;
            background: #f1f5f9;
            padding: 3px 8px;
            font-weight: 600;
        }
    </style>
</head>
<body>

<header class="nav-header">
    <div class="brand"><h1>Trackify.</h1></div>

    <nav class="nav-links" style="display:flex; align-items:center; gap:30px;">

        <!-- 🔔 NOTIFICATION BELL -->
        <div class="noti-wrapper">
            <div class="noti-bell" onclick="toggleNoti()">
                🔔
                <?php if ($unreadNoti > 0): ?>
                    <span class="noti-badge"><?= $unreadNoti ?></span>
                <?php endif; ?>
            </div>

            <div id="notiDropdown" class="noti-dropdown">
                <h4>Notifications</h4>

                <?php if ($notifications->num_rows === 0): ?>
                    <div class="noti-empty">No notifications</div>
                <?php else: ?>
                    <?php while ($n = $notifications->fetch_assoc()): ?>
                        <div class="noti-item">
                            <strong><?= htmlspecialchars($n['title']) ?></strong>
                            <p><?= htmlspecialchars($n['message']) ?></p>
                            <small><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></small>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- EXISTING LINKS (KEKAL) -->
        <a href="dashboard.php">Dashboard</a>
        <a href="borrow.php">Borrow Asset</a>
        <a href="history.php">My History</a>
        <a href="../logout.php" class="logout">Sign Out</a>
    </nav>
</header>


<div class="container">
    <div class="welcome-hero">
        <div class="user-profile">
            <div class="avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
            <div class="welcome-text">
                <h2>Welcome, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></h2>
                <p><?= htmlspecialchars($user['staff_no']) ?> • <?= htmlspecialchars($user['department']) ?></p>
            </div>
        </div>
        <div class="btn-group">
            <a href="borrow.php" class="btn btn-primary">+ Borrow Asset</a>
            <a href="offboarding.php" class="btn btn-outline" style="border-color:#fecaca;color:#991b1b;">
        Request Offboarding
    </a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h4>Total Requests</h4>
            <div class="value"><?= $totalRequests ?></div>
        </div>
        <div class="stat-card">
            <h4>Active Borrowing</h4>
            <div class="value" style="color: var(--accent);"><?= $activeBorrow ?></div>
        </div>
        <div class="stat-card <?= $overdue > 0 ? 'alert' : '' ?>">
            <h4>Overdue Items</h4>
            <div class="value"><?= $overdue ?></div>
        </div>
    </div>

    <div class="section-header">
        <h3>My Assigned Equipment</h3>
    </div>

    <?php if ($assignedAssets->num_rows > 0): ?>
    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Asset Name</th>
                    <th>Asset Tag / Serial</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($a = $assignedAssets->fetch_assoc()): ?>
                <tr>
                    <td style="font-weight: 500;"><?= htmlspecialchars($a['asset_name']) ?></td>
                    <td><span class="tag"><?= htmlspecialchars($a['asset_tag']) ?></span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="background: white; border: 1px dashed var(--slate-200); padding: 40px; text-align: center; color: var(--slate-600); font-size: 0.9rem;">
            No assets are currently assigned to your profile.
        </div>
    <?php endif; ?>

    <div style="margin-top: 40px; text-align: center;">
        <a href="history.php" class="btn btn-outline" style="display: inline-block;">View Detailed Request History</a>
    </div>
</div>

<script>
let notiOpen = false;

function toggleNoti() {
    const drop = document.getElementById('notiDropdown');
    notiOpen = !notiOpen;
    drop.style.display = notiOpen ? 'block' : 'none';

    if (notiOpen) {
        fetch('mark_notifications_read.php', { method: 'POST' })
            .then(() => {
                const badge = document.querySelector('.noti-badge');
                if (badge) badge.remove();
            });
    }
}
</script>


</body>
</html>