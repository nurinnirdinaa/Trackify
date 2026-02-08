<?php
session_start();
include 'db.php';

$error = null;
$success = null;

/* =======================
   FETCH DEPARTMENTS
======================= */
$deptResult = $conn->query("
    SELECT dept_id, dept_name 
    FROM departments 
    ORDER BY dept_name ASC
");

/* =======================
   HANDLE REGISTER
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $code     = strtoupper(trim($_POST['code'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $deptId   = intval($_POST['department'] ?? 0);

    if (!$name || !$email || !$code || !$password || !$confirm || !$deptId) {
        $error = "Please complete all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "The email address provided is invalid.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Security requirement: Password must be at least 8 characters.";
    } else {
        // VALIDATE REGISTRATION CODE
        $stmt = $conn->prepare("
            SELECT * FROM registration_codes
            WHERE code = ?
              AND assigned_email = ?
              AND is_used = 0
              AND revoked = 0
            LIMIT 1
        ");
        $stmt->bind_param("ss", $code, $email);
        $stmt->execute();
        $regResult = $stmt->get_result();

        if ($regResult->num_rows !== 1) {
            $error = "Authorization failed: Invalid or expired registration code.";
        } else {
            // CHECK EMAIL EXIST
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $error = "Account conflict: This email is already registered.";
            } else {
                // GET DEPARTMENT DATA
                $stmt = $conn->prepare("
                    SELECT dept_code, last_number, dept_name 
                    FROM departments WHERE dept_id = ?
                ");
                $stmt->bind_param("i", $deptId);
                $stmt->execute();
                $dept = $stmt->get_result()->fetch_assoc();

                if (!$dept) {
                    $error = "Process error: Selected department is invalid.";
                } else {
                    $newNumber = $dept['last_number'] + 1;
                    $staffNo = $dept['dept_code'] . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare("
                        INSERT INTO users 
                        (staff_no, email, password, name, department, status, created_at)
                        VALUES (?, ?, ?, ?, ?, 'active', NOW())
                    ");
                    $stmt->bind_param("sssss", $staffNo, $email, $hashedPassword, $name, $dept['dept_name']);
                    $stmt->execute();
                    $userId = $stmt->insert_id;

                    $stmt = $conn->prepare("UPDATE departments SET last_number = ? WHERE dept_id = ?");
                    $stmt->bind_param("ii", $newNumber, $deptId);
                    $stmt->execute();

                    $codeRow = $regResult->fetch_assoc();
                    $stmt = $conn->prepare("
                        UPDATE registration_codes
                        SET is_used = 1, used_by = ?, used_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->bind_param("ii", $userId, $codeRow['id']);
                    $stmt->execute();

                    $success = "Account successfully provisioned. Redirecting to access portal...";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Registration | Trackify</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0f172a;
            --accent: #3b82f6;
            --bg-gradient: radial-gradient(circle at top right, #f8fafc, #e2e8f0);
            --glass-bg: rgba(255, 255, 255, 0.5);
            --slate-400: #94a3b8;
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: var(--bg-gradient);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 50px 40px;
            border-radius: 32px;
            width: 100%;
            max-width: 480px;
            border: 1px solid rgba(255, 255, 255, 0.7);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05);
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header { text-align: center; margin-bottom: 35px; }
        .header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: var(--primary);
            margin: 0 0 10px 0;
            letter-spacing: -1px;
        }
        .header p {
            font-size: 0.85rem;
            color: #64748b;
            font-weight: 400;
        }

        .form-section-label {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--slate-400);
            margin: 25px 0 12px 5px;
            display: block;
        }

        input, select {
            width: 100%;
            padding: 14px 18px;
            margin-bottom: 12px;
            border-radius: 14px;
            border: 1px solid rgba(0,0,0,0.05);
            background: white;
            font-size: 0.9rem;
            box-sizing: border-box;
            transition: 0.3s;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        button {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 16px;
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 1px;
            cursor: pointer;
            margin-top: 25px;
            transition: 0.3s;
        }

        button:hover {
            background: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.2);
        }

        .alert {
            padding: 14px;
            border-radius: 14px;
            margin-bottom: 25px;
            font-size: 0.85rem;
            font-weight: 500;
            text-align: center;
        }
        .error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            font-size: 0.8rem;
            color: #64748b;
            text-decoration: none;
            transition: 0.2s;
        }
        .back-link:hover { color: var(--primary); }
    </style>
</head>
<body>

<div class="card">
    <div class="header">
        <h2>Join Trackify.</h2>
        <p>Please enter your credentials to initialize your account.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <script>
            setTimeout(() => { window.location.href = "login.php"; }, 2500);
        </script>
    <?php endif; ?>

    <form method="POST">
        <span class="form-section-label">Identity Details</span>
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Official Email Address" required>
        
        <span class="form-section-label">Authorization</span>
        <input type="text" name="code" placeholder="Secure Registration Code" required>
        <select name="department" required>
            <option value="" disabled selected>Select Organization Department</option>
            <?php while ($d = $deptResult->fetch_assoc()): ?>
                <option value="<?= $d['dept_id'] ?>">
                    <?= htmlspecialchars($d['dept_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <span class="form-section-label">Security</span>
        <input type="password" name="password" placeholder="Create Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>

        <button type="submit">Activate Account</button>
    </form>

    <a href="index.php" class="back-link">← Return to Gateway</a>
</div>

</body>
</html>