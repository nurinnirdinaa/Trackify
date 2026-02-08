<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trackify | Premium Asset Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0f172a;
            --accent: #3b82f6;
            --bg-gradient: radial-gradient(circle at top right, #f8fafc, #e2e8f0);
            --card-bg: rgba(255, 255, 255, 0.4);
            --text-main: #1e293b;
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: var(--bg-gradient);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 900px;
            padding: 40px;
            text-align: center;
        }

        .header { margin-bottom: 60px; }
        .header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            margin: 0;
            letter-spacing: -2px;
            background: linear-gradient(to right, #0f172a, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .header p {
            text-transform: uppercase;
            letter-spacing: 5px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #64748b;
        }

        /* Main Selection Cards */
        .main-access {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .access-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 40px;
            padding: 50px 30px;
            text-decoration: none;
            color: inherit;
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
            display: block;
        }

        .access-card:hover {
            transform: translateY(-15px);
            background: rgba(255, 255, 255, 0.8);
            box-shadow: 0 40px 80px rgba(0,0,0,0.05);
            border-color: var(--accent);
        }

        .access-card .icon {
            font-size: 2.5rem;
            margin-bottom: 25px;
            display: block;
        }

        .access-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin: 0 0 10px 0;
            color: var(--primary);
        }

        .access-card p {
            font-size: 0.9rem;
            color: #64748b;
            line-height: 1.6;
        }

        /* Secondary Actions (Bottom row) */
        .secondary-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .btn-sub {
            padding: 18px 35px;
            background: white;
            border-radius: 20px;
            text-decoration: none;
            color: var(--primary);
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: 1px solid var(--slate-200);
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-sub:hover {
            background: var(--primary);
            color: white;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .footer {
            margin-top: 60px;
            font-size: 0.7rem;
            color: #94a3b8;
            font-weight: 500;
            letter-spacing: 1px;
        }

        @media (max-width: 768px) {
            .main-access { grid-template-columns: 1fr; }
            .secondary-actions { flex-direction: column; }
            .header h1 { font-size: 2.5rem; }
        }
    </style>
</head>
<body>

<div class="container">
    <header class="header">
        <h1>Trackify.</h1>
        <p>Strategic Asset Management</p>
    </header>

    <div class="main-access">
        <a href="login.php?type=user" class="access-card">
            <span class="icon">👥</span>
            <h3>Staff Portal</h3>
            <p>Access your dashboard, request assets, and track your active equipment loans.</p>
        </a>

        <a href="login.php?type=admin" class="access-card" style="border-bottom: 4px solid var(--primary);">
            <span class="icon">🛡️</span>
            <h3>Admin Space</h3>
            <p>Authorized personnel access for inventory control and organizational oversight.</p>
        </a>
    </div>

    <div class="secondary-actions">
        <a href="scan.php" class="btn-sub">
            <span>🔍</span> Quick Scan
        </a>
        <a href="register.php" class="btn-sub">
            <span>📝</span> Registration
        </a>
    </div>

    <footer class="footer">
        &copy; <?= date('Y') ?> TRACKIFY • PREMIUM ECOSYSTEM
    </footer>
</div>

</body>
</html>