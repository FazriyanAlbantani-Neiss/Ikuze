<?php
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id FROM vip_members WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $exists = $stmt->fetchColumn();

        if ($exists) {
            $stmt = $pdo->prepare("UPDATE vip_members SET is_active = ?, updated_at = NOW() WHERE email = ?");
            $stmt->execute([$isActive, $email]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO vip_members (email, is_active) VALUES (?, ?)");
            $stmt->execute([$email, $isActive]);
        }

        $_SESSION['flash_msg'] = 'Data VIP berhasil disimpan!';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_msg'] = 'Email tidak valid.';
        $_SESSION['flash_type'] = 'danger';
    }

    header('Location: vip-members.php');
    exit;
}

if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare("DELETE FROM vip_members WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash_msg'] = 'Member VIP berhasil dihapus.';
    $_SESSION['flash_type'] = 'success';
    header('Location: vip-members.php');
    exit;
}

$flashMsg = $_SESSION['flash_msg'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

$members = $pdo->query("SELECT * FROM vip_members ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VIP Members</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <a href="dashboard.php" class="logo">📘 Quiz Admin</a>
            <nav class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="projects.php">Project Soal</a>
                <a href="vip-members.php" class="active">VIP Members</a>
                <a href="traffic.php">Traffic</a>
                <a href="ai-settings.php">🤖 AI Settings</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>
    <div class="container" style="margin-top:24px;">
        <?php if ($flashMsg): ?><div class="alert alert-<?= $flashType === 'danger' ? 'danger' : 'success' ?>"><?= htmlspecialchars($flashMsg) ?></div><?php endif; ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title">Tambah / Aktifkan VIP</div>
            </div>
            <form method="POST" action="vip-members.php?action=save">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="is_active" id="is_active" value="1" checked>
                    <label for="is_active" style="margin:0; cursor:pointer;">Aktif</label>
                </div>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </form>
        </div>
        <div class="card">
            <div class="card-header">
                <div class="card-title">Daftar Member VIP</div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Email</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['email']) ?></td>
                                <td><span class="badge <?= (int)$m['is_active'] ? 'badge-active' : 'badge-inactive' ?>"><?= (int)$m['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                                <td><?= htmlspecialchars($m['last_login_at'] ?: '-') ?></td>
                                <td><a class="btn btn-sm btn-danger" href="vip-members.php?action=delete&id=<?= $m['id'] ?>" onclick="return confirm('Hapus member VIP ini?')">Hapus</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($members)): ?><tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada member VIP.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
