<?php
session_start();
include '../db.php';

// 1. KESELAMATAN: Pastikan hanya super_admin boleh akses
if (!isset($_SESSION['admin']) || $_SESSION['admin']['role'] !== 'super_admin') {
    echo "<script>
        alert('Akses Ditolak!');
        window.location.href = 'admins.php';
    </script>";
    exit;
}

$message = "";

// 2. PROSES PENDAFTARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = strtolower(trim($_POST['email']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];
    $status   = 'active';

    if (!empty($name) && !empty($email) && !empty($_POST['password'])) {
        // Semak jika email sudah wujud
        $check = $conn->prepare("SELECT admin_id FROM admins WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $message = "<div class='alert error'>Email ini sudah berdaftar dalam sistem.</div>";
        } else {
            $stmt = $conn->prepare("INSERT INTO admins (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $email, $password, $role, $status);
            
            if ($stmt->execute()) {
                $message = "<div class='alert success'>Kredential admin berjaya diaktifkan.</div>";
            } else {
                $message = "<div class='alert error'>Kegagalan sistem: " . $conn->error . "</div>";
            }
        }
    } else {
        $message = "<div class='alert error'>Sila lengkapkan semua butiran mandatori.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Issue Administrative Credentials | Trackify</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --slate-950: #020617;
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
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Top Header */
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

        .container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .form-card {
            background: white;
            width: 100%;
            max-width: 480px;
            padding: 50px;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
        }

        .form-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin: 0 0 10px 0;
        }

        .subtitle {
            color: var(--slate-600);
            font-size: 0.85rem;
            margin-bottom: 35px;
            font-weight: 300;
        }

        .form-group {
            margin-bottom: 24px;
        }

        label {
            display: block;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            color: var(--slate-600);
            margin-bottom: 8px;
        }

        input, select {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--slate-200);
            border-radius: 4px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            box-sizing: border-box;
            outline: none;
            transition: 0.2s;
        }

        input:focus {
            border-color: var(--slate-950);
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: var(--slate-950);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            cursor: pointer;
            margin-top: 15px;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #334155;
        }

        .alert {
            padding: 15px;
            font-size: 0.8rem;
            margin-bottom: 25px;
            border-radius: 4px;
            font-weight: 500;
        }

        .success { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
        .error { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            text-decoration: none;
            color: var(--slate-600);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .back-link:hover { color: var(--slate-950); }
    </style>
</head>
<body>

<header class="nav-header">
    <h1>Trackify.</h1>
</header>

<div class="container">
    <div class="form-card">
        <h2>Issue Access</h2>
        <p class="subtitle">Create administrative credentials for authorized personnel.</p>
        
        <?= $message ?>

        <form method="POST">
            <div class="form-group">
                <label>Legal Name</label>
                <input type="text" name="name" placeholder="Enter full name" required>
            </div>
            
            <div class="form-group">
                <label>Professional Email</label>
                <input type="email" name="email" placeholder="name@company.com" required>
            </div>
            
            <div class="form-group">
                <label>Security Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            
            <div class="form-group">
                <label>Access Privilege Level</label>
                <select name="role" required>
                    <option value="asset_admin">Asset Administrator</option>
                    <option value="super_admin">Super Administrator</option>
                </select>
            </div>
            
            <button type="submit" class="btn-submit">Confirm & Activate</button>
        </form>
        
        <a href="admins.php" class="back-link">← Cancel and Return to Registry</a>
    </div>
</div>

</body>
</html>