<?php
session_start();
include '../db.php';

/* =======================
   AUTH & ROLE CHECK
======================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['admin']['role'] !== 'super_admin') {
    http_response_code(403);
    echo "Access denied. Super admin only.";
    exit;
}

$adminId = $_SESSION['admin']['admin_id'] ?? $_SESSION['admin']['id'] ?? null;

/* =======================
   HANDLE ACTIONS
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    if (!empty($_POST['assigned_email'])) {

        $assignedEmail = strtolower(trim($_POST['assigned_email']));

        // ❗ VALIDATION: satu email hanya boleh ada satu token
        $check = $conn->prepare("
            SELECT id 
            FROM registration_codes 
            WHERE assigned_email = ?
            LIMIT 1
        ");
        $check->bind_param("s", $assignedEmail);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            header("Location: generate_code.php?error=email_exists");
            exit;
        }

        // Generate token hanya jika email belum pernah digunakan
        $code = strtoupper(bin2hex(random_bytes(4)));

        $stmt = $conn->prepare("
            INSERT INTO registration_codes (code, created_by, assigned_email)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("sis", $code, $adminId, $assignedEmail);
        $stmt->execute();

        header("Location: generate_code.php?msg=generated");
        exit;
    }
}

/* =======================
   REVOKE TOKEN
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['revoke'])) {
    if (!empty($_POST['code_id'])) {
        $codeId = intval($_POST['code_id']);

        $stmt = $conn->prepare("
            UPDATE registration_codes 
            SET revoked = 1, revoked_by = ?, revoked_at = NOW() 
            WHERE id = ? AND is_used = 0
        ");
        $stmt->bind_param("ii", $adminId, $codeId);
        $stmt->execute();

        header("Location: generate_code.php?msg=revoked");
        exit;
    }
}

$codes = $conn->query("
    SELECT rc.*, a.name AS created_by_name
    FROM registration_codes rc
    JOIN admins a ON rc.created_by = a.admin_id
    ORDER BY rc.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration Tokens | Trackify Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-200: #e2e8f0;
            --bg-soft: #fcfcfc;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-soft);
            color: var(--slate-900);
            margin: 0;
        }

        /* Top Header Navigation */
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
            max-width: 1000px;
            margin: 50px auto;
            padding: 0 40px;
        }

        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 30px;
        }

        .page-title h2 { 
            font-family: 'Playfair Display', serif; 
            font-size: 2rem; 
            margin: 0;
        }

        /* Cards */
        .card {
            background: white;
            border: 1px solid var(--slate-200);
            padding: 30px;
            margin-bottom: 30px;
            border-radius: 4px;
        }

        /* Inputs & Buttons */
        .input-group {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }

        input[type="email"] {
            flex: 1;
            padding: 12px 18px;
            border: 1px solid var(--slate-200);
            font-size: 0.9rem;
            outline: none;
        }

        .btn {
            padding: 12px 24px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: 0.3s;
            border: none;
        }

        .btn-primary { background: var(--slate-900); color: white; }
        .btn-primary:hover { background: #334155; }

        .btn-refresh {
            background: transparent;
            border: 1px solid var(--slate-200);
            color: var(--slate-600);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-refresh:hover { background: #f8fafc; color: var(--slate-900); }

        /* Table Style */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #fafafa;
            text-align: left;
            padding: 15px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            border-bottom: 1px solid var(--slate-200);
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
        }

        .code-key {
            font-family: monospace;
            font-weight: 700;
            background: #f1f5f9;
            padding: 4px 8px;
            color: var(--slate-900);
        }

        /* Badges */
        .badge {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 4px 10px;
            text-transform: uppercase;
            border-radius: 2px;
        }
        .unused { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
        .used { background: #f1f5f9; color: #64748b; }
        .revoked { background: #fef2f2; color: #991b1b; }

        .btn-revoke {
            background: transparent;
            border: 1px solid #fca5a5;
            color: #ef4444;
            padding: 5px 10px;
            font-size: 0.65rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-revoke:hover { background: #ef4444; color: white; }
    </style>
</head>
<body>

<header class="nav-header">
    <h1>Trackify.</h1>
    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
</header>

<?php if (isset($_GET['error']) && $_GET['error'] === 'email_exists'): ?>
    <div class="card" style="border:1px solid #fecaca; background:#fef2f2; color:#991b1b;">
        ⚠️ This email already has a registration token. Only one token is allowed per email.
    </div>
<?php endif; ?>

<div class="container">
    <div class="header-row">
        <div class="page-title">
            <h2>Registration Tokens</h2>
            <p style="color: var(--slate-600); margin: 5px 0 0; font-weight: 300;">Authorized security keys for new staff enrollment.</p>
        </div>
        <a href="generate_code.php" class="btn btn-refresh">
            🔄 Refresh List
        </a>
    </div>

    <div class="card">
        <form method="POST">
            <label style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; color: var(--slate-600);">Assign to Official Email</label>
            <div class="input-group">
                <input type="email" name="assigned_email" placeholder="staff.name@company.com" required>
                <button name="generate" class="btn btn-primary" type="submit">Generate Token</button>
            </div>
        </form>
    </div>

    <div class="card" style="padding: 0;">
        <div style="padding: 20px 30px; border-bottom: 1px solid var(--slate-200);">
            <h3 style="margin:0; font-family: 'Playfair Display', serif; font-size: 1.2rem;">Token Audit Log</h3>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Token Code</th>
                    <th>Assigned Recipient</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th style="text-align:right;">Control</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $codes->fetch_assoc()): 
                    if ($row['revoked']) { $status = 'Revoked'; $class = 'revoked'; }
                    elseif ($row['is_used']) { $status = 'Used'; $class = 'used'; }
                    else { $status = 'Active'; $class = 'unused'; }
                ?>
                <tr>
                    <td><span class="code-key"><?= $row['code'] ?></span></td>
                    <td><span style="font-weight: 500;"><?= htmlspecialchars($row['assigned_email']) ?></span></td>
                    <td><span class="badge <?= $class ?>"><?= $status ?></span></td>
                    <td style="color: var(--slate-600); font-size: 0.8rem;"><?= htmlspecialchars($row['created_by_name']) ?></td>
                    <td style="text-align:right;">
                        <?php if (!$row['is_used'] && !$row['revoked']): ?>
                        <form method="POST" onsubmit="return confirm('Confirm token revocation?');" style="margin:0;">
                            <input type="hidden" name="code_id" value="<?= $row['id'] ?>">
                            <button name="revoke" class="btn-revoke">Revoke</button>
                        </form>
                        <?php else: ?>
                            <span style="color: #cbd5e1; font-size: 0.7rem;">—</span>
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