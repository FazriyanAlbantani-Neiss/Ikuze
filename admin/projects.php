<?php
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$flashMsg = $_SESSION['flash_msg'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $accessType = $_POST['access_type'] ?? 'free';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $projectId = !empty($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($title) {
        if ($projectId) {
            $stmt = $pdo->prepare("UPDATE projects SET title=?, description=?, access_type=?, is_active=? WHERE id=?");
            $stmt->execute([$title, $description, $accessType, $is_active, $projectId]);
            $_SESSION['flash_msg'] = 'Project berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $stmt = $pdo->prepare("INSERT INTO projects (title, description, access_type, is_active) VALUES (?,?,?,?)");
            $stmt->execute([$title, $description, $accessType, $is_active]);
            $_SESSION['flash_msg'] = 'Project berhasil dibuat!';
            $_SESSION['flash_type'] = 'success';
        }
    } else {
        $_SESSION['flash_msg'] = 'Gagal: Nama project wajib diisi!';
        $_SESSION['flash_type'] = 'danger';
    }
    header('Location: projects.php');
    exit;
}

if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash_msg'] = 'Project berhasil dihapus!';
    $_SESSION['flash_type'] = 'success';
    header('Location: projects.php');
    exit;
}

$editProject = null;
if (($action === 'edit' || $action === 'add') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $editProject = $stmt->fetch();
}

$projects = $pdo->query("SELECT * FROM projects ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Soal - Quiz Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <a href="dashboard.php" class="logo">📘 Quiz Admin</a>
            <nav class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="projects.php" class="active">Project Soal</a>
                <a href="vip-members.php">VIP Members</a>
                <a href="traffic.php">Traffic</a>
                <a href="ai-settings.php">🤖 AI Settings</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container" style="margin-top:24px;">
        <?php if ($flashMsg): ?>
            <div class="alert alert-<?= $flashType === 'danger' ? 'danger' : 'success' ?>">
                <?= htmlspecialchars($flashMsg) ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><?= $editProject ? 'Edit' : 'Tambah' ?> Project</div>
                    <a href="projects.php" class="btn btn-secondary btn-sm">Kembali</a>
                </div>
                <form method="POST" action="projects.php?action=save">
                    <input type="hidden" name="id" value="<?= $editProject['id'] ?? '' ?>">
                    <div class="form-group">
                        <label class="form-label">Nama Project *</label>
                        <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editProject['title'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control"><?= htmlspecialchars($editProject['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mode Akses</label>
                        <select name="access_type" class="form-control">
                            <option value="free" <?= ($editProject['access_type'] ?? 'free') === 'free' ? 'selected' : '' ?>>Gratis</option>
                            <option value="vip" <?= ($editProject['access_type'] ?? 'free') === 'vip' ? 'selected' : '' ?>>VIP / Berbayar</option>
                        </select>
                    </div>
                    <div class="form-group" style="display:flex; align-items:center; gap:8px;">
                        <input type="checkbox" name="is_active" id="is_active" value="1" <?= ($editProject['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <label for="is_active" style="margin:0; cursor:pointer;">Project Aktif</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Daftar Project Soal</div>
                    <a href="projects.php?action=add" class="btn btn-primary btn-sm">➕ Tambah</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Project</th>
                                <th>Deskripsi</th>
                                <th>Akses</th>
                                <th>Status</th>
                                <th>Soal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $p): 
                                $qCount = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE project_id=?");
                                $qCount->execute([$p['id']]);
                            ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><strong><?= htmlspecialchars($p['title']) ?></strong></td>
                                <td><?= nl2br(htmlspecialchars($p['description'] ?: '-')) ?></td>
                                <td>
                                    <span class="badge <?= ($p['access_type'] ?? 'free') === 'vip' ? 'badge-vip' : 'badge-free' ?>">
                                        <?= ($p['access_type'] ?? 'free') === 'vip' ? 'VIP' : 'Gratis' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $p['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                        <?= $p['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td><?= $qCount->fetchColumn() ?> soal</td>
                                <td>
                                    <a href="questions.php?project_id=<?= $p['id'] ?>" class="btn btn-sm btn-success" style="margin-bottom:4px;">Soal</a>
                                    <a href="projects.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-secondary" style="margin-bottom:4px;">Edit</a>
                                    <a href="projects.php?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus project ini?')">Hapus</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($projects)): ?>
                                <tr><td colspan="7" style="text-align:center; color:var(--text-muted);">Belum ada project.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
