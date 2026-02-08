<?php
session_start();
include 'db.php';

$error = '';
$success = '';

/* =======================
   SHOW REGISTER SUCCESS
======================= */
if (isset($_GET['registered'])) {
    $success = "Registration successful. Please authenticate to continue.";
}

/* =======================
   HANDLE LOGIN
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    /* 1. ADMIN AUTHENTICATION */
    $stmt = $conn->prepare("SELECT admin_id, name, password, role FROM admins WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $adminResult = $stmt->get_result();

    if ($adminResult->num_rows === 1) {
        $admin = $adminResult->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin'] = [
                'admin_id' => $admin['admin_id'],
                'name'     => $admin['name'],
                'role'     => $admin['role']
            ];
            header("Location: admin/dashboard.php");
            exit;
        }
    }

    /* 2. USER AUTHENTICATION */
    $stmt = $conn->prepare("SELECT user_id, name, password, department FROM users WHERE email = ? AND status = 'active' LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $userResult = $stmt->get_result();

    if ($userResult->num_rows === 1) {
        $user = $userResult->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'user_id'    => $user['user_id'],
                'name'       => $user['name'],
                'department' => $user['department']
            ];
            header("Location: user/dashboard.php");
            exit;
        }
    }

    $error = "Access denied: Invalid credentials or inactive account.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Access Portal | Trackify</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

<style>
    :root {
        --primary: #0f172a;
        --accent: #3b82f6;
        --bg-gradient: radial-gradient(circle at top right, #f8fafc, #e2e8f0);
        --glass-bg: rgba(255, 255, 255, 0.5);
    }

    body {
        margin: 0;
        font-family: 'Inter', sans-serif;
        background: var(--bg-gradient);
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .login-card {
        background: var(--glass-bg);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        width: 100%;
        max-width: 420px;
        padding: 60px 45px;
        border-radius: 35px;
        border: 1px solid rgba(255, 255, 255, 0.7);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05);
        text-align: center;
        animation: fadeIn 0.8s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }

    h2 {
        font-family: 'Playfair Display', serif;
        font-size: 2.5rem;
        margin: 0 0 10px 0;
        color: var(--primary);
        letter-spacing: -1px;
    }

    .subtitle {
        color: #64748b;
        font-size: 0.9rem;
        margin-bottom: 40px;
        font-weight: 400;
    }

    .input-group {
        text-align: left;
        margin-bottom: 20px;
    }

    label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        color: #94a3b8;
        margin-left: 5px;
        margin-bottom: 8px;
        display: block;
    }

    input {
        width: 100%;
        padding: 14px 18px;
        border-radius: 15px;
        border: 1px solid rgba(0,0,0,0.05);
        background: white;
        font-size: 0.9rem;
        box-sizing: border-box;
        transition: 0.3s;
    }

    input:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
    }

    button {
        width: 100%;
        margin-top: 15px;
        padding: 16px;
        background: var(--primary);
        color: #fff;
        border: none;
        border-radius: 16px;
        font-weight: 600;
        font-size: 0.95rem;
        letter-spacing: 0.5px;
        cursor: pointer;
        transition: 0.3s;
    }

    button:hover {
        background: var(--accent);
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(59, 130, 246, 0.15);
    }

    .error-msg, .success-msg {
        padding: 14px;
        border-radius: 14px;
        margin-bottom: 25px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .error-msg { background: #fef2f2; color: #ef4444; border: 1px solid #fee2e2; }
    .success-msg { background: #ecfdf5; color: #16a34a; border: 1px solid #d1fae5; }

    .footer-links {
        margin-top: 35px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .back-link {
        text-decoration: none;
        color: #64748b;
        font-size: 0.8rem;
        font-weight: 500;
        transition: 0.2s;
    }

    .back-link:hover { color: var(--primary); }

    .brand-dot { color: var(--accent); }
</style>
</head>

<body>

<div class="login-card">
    <h2>Login<span class="brand-dot">.</span></h2>
    <p class="subtitle">Enter your credentials to access the Trackify ecosystem.</p>

    <?php if ($success): ?>
        <div class="success-msg"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="input-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="name@company.com" required autofocus>
        </div>

        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="••••••••" required>
        </div>

        <button type="submit">Sign In</button>
    </form>

    <div class="footer-links">
        <a href="index.php" class="back-link">← Return to Gateway</a>
        <a href="register.php" class="back-link" style="font-size: 0.75rem;">Need an account? Register here</a>
    </div>
</div>

</body>
</html