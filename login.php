<?php
require_once 'config.php';

$error = '';
$redirect = $_GET['redirect'] ?? 'index.php';

// Check if user is already authenticated (session or cookie)
if (appRequireVipSession($pdo)) {
    header('Location: ' . ($redirect ?: 'index.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $redirect = trim($_POST['redirect'] ?? 'index.php');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Alamat email tidak valid.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM vip_members WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $member = $stmt->fetch();

        if ($member && (int)$member['is_active'] === 1) {
            $token = appRandomToken(64);
            $signature = appClientSignature();
            $stmt = $pdo->prepare("UPDATE vip_members SET session_token = ?, client_signature = ?, last_login_at = NOW(), last_seen_at = NOW() WHERE id = ?");
            $stmt->execute([$token, $signature, $member['id']]);

            $_SESSION['vip_user_id'] = $member['id'];
            $_SESSION['vip_session_token'] = $token;
            $_SESSION['vip_email'] = $member['email'];

            // Set persistent cookies for 30 days
            setcookie('vip_remember_user', (string)$member['id'], time() + 30 * 24 * 60 * 60, '/');
            setcookie('vip_remember_token', $token, time() + 30 * 24 * 60 * 60, '/');

            header('Location: ' . ($redirect ?: 'index.php'));
            exit;
        }

        $error = 'Email belum terdaftar sebagai anggota VIP.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IKUZE JAPAN - Login VIP</title>
    <link rel="stylesheet" href="assets/css/style.css?v=1.1">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, rgba(255, 247, 204, 0.92), rgba(255, 255, 255, 0.96) 42%, rgba(224, 242, 254, 0.72)), #f8fafc;
        }
        body.dark-mode {
            background: linear-gradient(135deg, rgba(30, 21, 10, 0.95), rgba(15, 23, 42, 0.98) 42%, rgba(15, 23, 42, 0.95)), #0f172a;
        }
        .vip-login-shell {
            width: 100%;
            max-width: 940px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 420px;
            gap: 28px;
            align-items: stretch;
        }
        .vip-panel,
        .vip-form-card {
            border-radius: 16px;
            box-shadow: 0 24px 55px rgba(120, 53, 15, 0.12);
        }
        .vip-panel {
            background: linear-gradient(180deg, #fffdf7, #ffffff);
            border: 1px solid rgba(245, 158, 11, 0.28);
            padding: 34px;
            position: relative;
            overflow: hidden;
        }
        body.dark-mode .vip-panel {
            background: linear-gradient(180deg, #1e150a, #111827);
            border-color: rgba(251, 191, 36, 0.25);
        }
        .vip-panel::after {
            content: "";
            position: absolute;
            right: -56px;
            top: -56px;
            width: 180px;
            height: 180px;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.1);
        }
        .vip-mark {
            display: inline-flex;
            padding: 7px 13px;
            border-radius: 999px;
            background: linear-gradient(135deg, #fff7cc, #f59e0b);
            color: #713f12;
            font-weight: 900;
            font-size: 0.84rem;
            border: 1px solid rgba(245, 158, 11, 0.35);
            margin-bottom: 18px;
        }
        .vip-panel h1 {
            font-size: 2rem;
            line-height: 1.2;
            color: #713f12;
            margin-bottom: 12px;
        }
        body.dark-mode .vip-panel h1 {
            color: #fbbf24;
        }
        .vip-panel p {
            color: var(--text-muted);
            max-width: 420px;
            margin-bottom: 22px;
        }
        body.dark-mode .vip-panel p {
            color: #94a3b8;
        }
        .vip-benefits {
            display: grid;
            gap: 10px;
            color: #475569;
            font-size: 0.95rem;
        }
        body.dark-mode .vip-benefits {
            color: #cbd5e1;
        }
        .vip-form-card {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(226, 232, 240, 0.9);
            padding: 26px;
            backdrop-filter: blur(10px);
        }
        body.dark-mode .vip-form-card {
            background: rgba(30, 41, 59, 0.9);
            border-color: rgba(51, 65, 85, 0.9);
        }
        .vip-form-card .logo {
            justify-content: flex-start;
            margin-bottom: 18px;
            color: #713f12;
            font-size: 0;
        }
        body.dark-mode .vip-form-card .logo {
            color: #fbbf24;
        }
        .vip-form-card .logo::before {
            content: "\1F451  Login VIP";
            font-size: 1.4rem;
        }
        .vip-form-card .card-title {
            font-size: 1.35rem;
            margin-bottom: 6px;
        }
        body.dark-mode .vip-form-card .card-title {
            color: #f8fafc;
        }
        .vip-subtitle {
            color: var(--text-muted);
            font-size: 0.92rem;
            margin-bottom: 20px;
        }
        .vip-form-card .form-control {
            border-color: rgba(245, 158, 11, 0.28);
            padding: 12px 14px;
        }
        .vip-form-card .form-control:focus {
            border-color: #f59e0b;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.12);
        }
        .vip-form-card .btn-primary {
            background: linear-gradient(135deg, #713f12, #b45309 48%, #f59e0b);
            box-shadow: 0 12px 24px rgba(180, 83, 9, 0.22);
        }
        .vip-help {
            margin-top: 16px;
            padding: 12px;
            border-radius: 10px;
            background: #fff7ed;
            color: #92400e;
            font-size: 0.9rem;
            border: 1px solid #fed7aa;
        }
        body.dark-mode .vip-help {
            background: #2a1b0c;
            color: #facc15;
            border-color: #452a0f;
        }
        @media (max-width: 820px) {
            .vip-login-shell { grid-template-columns: 1fr; }
            .vip-panel { display: none; }
        }
    </style>
</head>
<body class="">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }
    </script>
    <div style="position:fixed; top:20px; right:20px; z-index:9999;">
        <button class="theme-toggle" id="themeToggleBtn" aria-label="Toggle Theme">
            <!-- Moon Icon -->
            <svg class="moon-icon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
            <!-- Sun Icon -->
            <svg class="sun-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
        </button>
    </div>
    <div class="auth-container">
        <div class="vip-login-shell">
            <div class="vip-panel">
                <div class="vip-mark">&#128081; VIP ACCESS</div>
                <h1>Masuk ke area latihan premium IKUZE.</h1>
                <p>Gunakan email yang sudah didaftarkan admin setelah pembayaran untuk membuka project VIP.</p>
                <div class="vip-benefits">
                    <span>✓ Akses project berbayar</span>
                    <span>✓ Satu akun aktif di satu device</span>
                    <span>✓ Tampilan khusus member VIP</span>
                    <span>✓ konsultasi langsung dengan admin</span>
                    <span>✓ Masuk grub VIP</span>
                </div>
            </div>
            <div class="vip-form-card">
            <div class="logo">Login VIP</div>
                <div class="card-title">Masuk dengan Email</div>
                <div class="vip-subtitle">Email harus sudah diaktifkan oleh admin.</div>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                    <div class="form-group">
                        <label class="form-label">Email VIP</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
                </form>
                <div class="vip-help">
                    Untuk aktivasi VIP hubungi WhatsApp: <strong>085810601679</strong>
                </div>
            </div>
        </div>
    </div>
    <?php include_once 'popup-komunitas.php'; ?>

    <script>
    // Theme Switcher Logic
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const isDark = document.body.classList.toggle('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });
    }
    </script>
</html>
