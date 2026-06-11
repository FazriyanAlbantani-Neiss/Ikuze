<?php
require_once '../config.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    } else {
        $error = 'Harap isi username dan password!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — IKUZE JAPAN</title>
    <meta name="description" content="Login portal untuk administrator IKUZE JAPAN.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    :root {
        --primary:        #5645d4;
        --primary-pressed:#4534b3;
        --brand-navy:     #0a1530;
        --brand-navy-mid: #132247;
        --hairline:       rgba(255, 255, 255, 0.08);
        --hairline-strong:rgba(255, 255, 255, 0.15);
        --ink-deep:       #000000;
        --canvas:         #070d1e;
        --surface:        rgba(255, 255, 255, 0.03);
        --error:          #e03131;
        --r-lg:           12px;
        --r-md:           8px;
    }

    *, *::before, *::after {
        margin: 0; padding: 0; box-sizing: border-box;
    }

    body {
        font-family: 'Inter', -apple-system, system-ui, 'Segoe UI', sans-serif;
        background: var(--canvas);
        color: #fff;
        line-height: 1.5;
        font-size: 14px;
        -webkit-font-smoothing: antialiased;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }

    /* Ambient lighting backgrounds */
    body::before {
        content: '';
        position: absolute;
        width: 600px; height: 600px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(86,69,212,0.15), transparent 70%);
        top: -150px; left: -100px;
        z-index: 1;
        pointer-events: none;
    }
    body::after {
        content: '';
        position: absolute;
        width: 500px; height: 500px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(123,63,242,0.12), transparent 70%);
        bottom: -150px; right: -100px;
        z-index: 1;
        pointer-events: none;
    }

    .login-container {
        width: 100%;
        max-width: 400px;
        padding: 24px;
        z-index: 10;
        position: relative;
    }

    .brand-header {
        text-align: center;
        margin-bottom: 28px;
    }

    .brand-logo-icon {
        font-size: 32px;
        margin-bottom: 12px;
        display: inline-block;
        animation: float 3s ease-in-out infinite;
    }

    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-6px); }
    }

    .brand-title {
        font-size: 20px;
        font-weight: 800;
        color: #fff;
        letter-spacing: -0.5px;
    }
    .brand-subtitle {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.4);
        margin-top: 4px;
    }

    .login-card {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--hairline);
        border-radius: var(--r-lg);
        padding: 32px 28px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
    }

    .card-title {
        font-size: 15px;
        font-weight: 700;
        color: #fff;
        margin-bottom: 20px;
        text-align: center;
        letter-spacing: -0.2px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.6);
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control {
        width: 100%;
        padding: 12px 14px;
        font-family: inherit;
        font-size: 13.5px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid var(--hairline-strong);
        border-radius: var(--r-md);
        color: #fff;
        transition: border-color .18s, box-shadow .18s, background-color .18s;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(86, 69, 212, 0.25);
        background: rgba(255, 255, 255, 0.07);
    }

    .form-control::placeholder {
        color: rgba(255, 255, 255, 0.25);
    }

    .btn-submit {
        width: 100%;
        padding: 12px;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 600;
        background: var(--primary);
        color: #fff;
        border: 1px solid var(--primary);
        border-radius: var(--r-md);
        cursor: pointer;
        transition: background-color .15s, box-shadow .15s, transform .15s;
        margin-top: 8px;
    }

    .btn-submit:hover {
        background: var(--primary-pressed);
        box-shadow: 0 4px 12px rgba(86, 69, 212, 0.3);
        transform: translateY(-1px);
    }

    .btn-submit:active {
        transform: translateY(0);
    }

    .alert {
        padding: 10px 14px;
        border-radius: var(--r-md);
        background: rgba(224, 49, 49, 0.15);
        border: 1px solid rgba(224, 49, 49, 0.25);
        color: #ff8787;
        font-size: 12.5px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
    }

    .alert-icon {
        font-size: 14px;
    }

    .back-link {
        text-align: center;
        margin-top: 24px;
    }

    .back-link a {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.4);
        text-decoration: none;
        transition: color .18s;
    }

    .back-link a:hover {
        color: #fff;
    }
    </style>
</head>
<body>

    <div class="login-container">
        
        <div class="brand-header">
            <h1 class="brand-title">IKUZE JAPAN</h1>
        </div>

        <div class="login-card">
            <h2 class="card-title">Masuk ke Dashboard</h2>

            <?php if ($error): ?>
                <div class="alert">
                    <span class="alert-icon">⚠️</span>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn-submit">Login Admin</button>
            </form>
        </div>

        <div class="back-link">
            <a href="../index.php">← Kembali ke Halaman Utama</a>
        </div>

    </div>

</body>
</html>
