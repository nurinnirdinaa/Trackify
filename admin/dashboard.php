<?php
session_start();
include '../db.php';

/* ===== AUTH CHECK ===== */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

/* ===== STATS QUERIES (Sama seperti asal) ===== */
$totalAssets = $conn->query("SELECT COUNT(*) c FROM assets")->fetch_assoc()['c'];
$pendingBorrow = $conn->query("SELECT COUNT(*) c FROM borrow_requests WHERE status = 'pending'")->fetch_assoc()['c'];
$approvedBorrow = $conn->query("SELECT COUNT(*) c FROM borrow_requests WHERE status = 'approved'")->fetch_assoc()['c'];
$overdueAssets = $conn->query("SELECT COUNT(*) c FROM borrow_requests WHERE status = 'approved' AND return_date < CURDATE()")->fetch_assoc()['c'];

/* ===== ASSET STATUS COUNTS ===== */

// Ready assets (status belum diset → dianggap ready)
$readyCount = $conn->query("
    SELECT COUNT(*) c 
    FROM assets 
    WHERE status IS NULL OR status = '' OR status = 'ready'
")->fetch_assoc()['c'];

// Active assets
$activeCount = $conn->query("
    SELECT COUNT(*) c 
    FROM assets 
    WHERE status = 'active'
")->fetch_assoc()['c'];

// Loaned assets (approved borrow)
$loanedCount = $conn->query("
    SELECT COUNT(DISTINCT asset_id) c
    FROM borrow_requests
    WHERE status = 'approved'
")->fetch_assoc()['c'];

$name = $_SESSION['admin']['name'];
$role = $_SESSION['admin']['role'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | Trackify Premium</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --slate-900: #0f172a;
            --slate-700: #334155;
            --slate-100: #f1f5f9;
            --gold-muted: #94a3b8; /* Tukar ke #94a3b8 untuk lebih demure */
            --white: #ffffff;
            --border: #e2e8f0;
        }

        * { box-sizing: border-box; transition: all 0.3s ease; }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background-color: #fafafa;
            color: var(--slate-900);
            display: flex;
        }

        /* SIDEBAR - Demure & Minimalist */
        .sidebar {
            width: 280px;
            background: var(--white);
            border-right: 1px solid var(--border);
            height: 100vh;
            position: fixed;
            padding: 40px 24px;
            display: flex;
            flex-direction: column;
        }

        .sidebar h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            letter-spacing: -1px;
            margin-bottom: 50px;
            color: var(--slate-900);
        }

        .nav-group { margin-bottom: 30px; }
        .nav-label { 
            font-size: 0.7rem; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            color: #94a3b8; 
            margin-bottom: 15px;
            display: block;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            text-decoration: none;
            color: var(--slate-700);
            font-size: 0.9rem;
            border-radius: 8px;
            margin-bottom: 5px;
        }

        .nav-link i { margin-right: 12px; font-size: 1rem; width: 20px; }

        .nav-link:hover, .nav-link.active {
            background: var(--slate-100);
            color: var(--slate-900);
            font-weight: 500;
        }

        .nav-link.logout { color: #be123c; margin-top: auto; }

        /* MAIN CONTENT */
        .main {
            margin-left: 280px;
            padding: 50px 80px;
            width: 100%;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 40px;
        }

        .welcome-text h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            margin: 0;
        }

        .welcome-text p { color: #64748b; margin-top: 5px; }

        .role-badge {
            background: var(--slate-900);
            color: white;
            padding: 6px 16px;
            border-radius: 4px;
            font-size: 0.7rem;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* STATS CARDS - Classy Grid */
        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 50px;
        }

        .card {
            background: var(--white);
            padding: 30px;
            border: 1px solid var(--border);
            border-radius: 2px; /* Square edges for formal look */
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            border-color: var(--slate-900);
            transform: translateY(-5px);
        }

        .card .label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
        }

        .card .value {
            font-size: 2.5rem;
            font-family: 'Playfair Display', serif;
            margin-top: 15px;
            display: block;
        }

        /* BUTTONS - Corporate Style */
        .actions {
            display: flex;
            gap: 15px;
            border-top: 1px solid var(--border);
            padding-top: 30px;
        }

        .btn {
            padding: 12px 25px;
            border: 1px solid var(--slate-900);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--slate-900);
            background: transparent;
        }

        .btn-primary {
            background: var(--slate-900);
            color: white;
        }

        .btn:hover {
            background: #f1f5f9;
            color: var(--slate-900);
        }

        .btn-primary:hover {
            background: #334155;
            color: white;
        }

    </style>
</head>

<body>

<aside class="sidebar">
    <h1>Trackify.</h1>
    
    <div class="nav-group">
        <span class="nav-label">Main Menu</span>
        <a class="nav-link active" href="dashboard.php"><i class="fa-solid fa-house-chimney"></i> Dashboard</a>
        <a class="nav-link" href="assets.php"><i class="fa-solid fa-boxes-stacked"></i> Assets Inventory</a>
    </div>

    <div class="nav-group">
    <span class="nav-label">Requests</span>

    <a class="nav-link" href="borrow_requests.php">
        <i class="fa-solid fa-hand-holding-heart"></i> Borrowing
    </a>

    <a class="nav-link" href="return_requests.php">
        <i class="fa-solid fa-rotate-left"></i> Returns
    </a>

    <a class="nav-link" href="offboarding_list.php">
        <i class="fa-solid fa-user-minus"></i> Offboarding
    </a>
    </div>


    <?php if ($role === 'super_admin'): ?>
    <div class="nav-group">
    <span class="nav-label">Administration</span>

    <a class="nav-link" href="generate_code.php">
        <i class="fa-solid fa-key"></i> Access Codes
    </a>

    <a class="nav-link" href="admins.php">
        <i class="fa-solid fa-user-shield"></i> Admin Management
    </a>

    <a class="nav-link" href="staffs.php">
        <i class="fa-solid fa-users"></i> Staff Management
    </a>
</div>
<?php endif; ?>

    <a class="nav-link logout" href="../logout.php"><i class="fa-solid fa-power-off"></i> Sign Out</a>
</aside>

<main class="main">
    <header>
        <div class="welcome-text">
            <h2>Welcome, <?= htmlspecialchars($name) ?></h2>
            <p>System status and asset performance overview.</p>
        </div>
        <div class="role-badge"><?= str_replace('_',' ',$role) ?></div>
    </header>

    <div class="grid">
        <div class="card">
            <span class="label">Total Inventory</span>
            <span class="value"><?= $totalAssets ?></span>
        </div>

        <div class="card">
            <span class="label">Pending Action</span>
            <span class="value" style="color: #b45309;"><?= $pendingBorrow ?></span>
        </div>

        <div class="card">
            <span class="label">Currently Loaned</span>
            <span class="value"><?= $approvedBorrow ?></span>
        </div>

        <div class="card">
            <span class="label">Overdue Notice</span>
            <span class="value" style="color: #be123c;"><?= $overdueAssets ?></span>
        </div>
    </div>

    <div class="actions">
    <a href="borrow_requests.php" class="btn btn-primary">
        Review Requests
    </a>

    <a href="offboarding_list.php" class="btn">
        Offboarding Requests
    </a>

    <a href="assets.php" class="btn">
        View Inventory
    </a>
    </div>

<div style="margin-top:60px; max-width:420px;">
    <div class="card">
        <span class="label">Asset Status Overview</span>
        <canvas id="assetStatusChart" height="220"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const canvas = document.getElementById('assetStatusChart');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');

    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Ready', 'Active', 'Loaned'],
            datasets: [{
                data: [
                    <?= (int)$readyCount ?>,
                    <?= (int)$activeCount ?>,
                    <?= (int)$loanedCount ?>
                ],
                backgroundColor: [
                    '#16a34a', // Ready
                    '#2563eb', // Active
                    '#b45309'  // Loaned
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

});
</script>

</main>
</body>
</html>