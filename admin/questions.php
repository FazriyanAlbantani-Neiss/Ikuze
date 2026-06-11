<?php
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$projectId = $_GET['project_id'] ?? null;
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

$flashMsg = $_SESSION['flash_msg'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

if (!$projectId && $action !== 'delete') {
    header('Location: projects.php');
    exit;
}

$project = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
$project->execute([$projectId]);
$project = $project->fetch();

if (!$project) {
    header('Location: projects.php');
    exit;
}

if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $questionText = trim($_POST['question_text'] ?? '');
    $questionType = $_POST['question_type'] ?? 'text';
    $optionA = trim($_POST['option_a'] ?? '');
    $optionB = trim($_POST['option_b'] ?? '');
    $optionC = trim($_POST['option_c'] ?? '');
    $correct = $_POST['correct_answer'] ?? 'A';
    $questionId = !empty($_POST['id']) ? (int)$_POST['id'] : 0;

    $mediaFile = null;
    if ($questionId) {
        $old = $pdo->prepare("SELECT media_file, question_type FROM questions WHERE id=?");
        $old->execute([$questionId]);
        $oldData = $old->fetch();
        $mediaFile = $oldData['media_file'] ?? null;
    }

    $uploadError = '';
    $hasNewFile = isset($_FILES['media_file']) && !empty($_FILES['media_file']['name']);

    if ($hasNewFile) {
        $file = $_FILES['media_file'];

        // Cek error upload PHP
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas server (upload_max_filesize).',
                UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas form (MAX_FILE_SIZE).',
                UPLOAD_ERR_PARTIAL    => 'File hanya ter-upload sebagian.',
                UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang di-upload.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary server tidak ditemukan.',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk server.',
                UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP.'
            ];
            $uploadError = $uploadErrors[$file['error']] ?? 'Terjadi kesalahan saat upload file.';
        } else {
            $allowedImg  = ['jpg','jpeg','png','gif','webp'];
            $allowedAudio = ['mp3','wav','ogg','m4a'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            $isImage = in_array($ext, $allowedImg);
            $isAudio = in_array($ext, $allowedAudio);

            // Validasi ekstensi sesuai tipe soal
            if ($questionType === 'image' && !$isImage) {
                $uploadError = 'Ekstensi gambar tidak didukung. Gunakan: ' . implode(', ', $allowedImg) . '.';
            } elseif ($questionType === 'audio' && !$isAudio) {
                $uploadError = 'Ekstensi audio tidak didukung. Gunakan: ' . implode(', ', $allowedAudio) . '.';
            } elseif ($questionType === 'text') {
                // Text tidak perlu file, tapi kalau user upload biarkan saja (masukkan ke audio folder sebagai fallback)
                $folder = '../uploads/audio/';
                if (!is_dir($folder)) mkdir($folder, 0755, true);
                $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
                if (move_uploaded_file($file['tmp_name'], $folder . $filename)) {
                    $mediaFile = $filename;
                } else {
                    $uploadError = 'Gagal memindahkan file ke server (folder uploads/audio). Pastikan folder writable.';
                }
            } else {
                $folder = $isImage ? '../uploads/images/' : '../uploads/audio/';
                if (!is_dir($folder)) mkdir($folder, 0755, true);
                $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
                if (move_uploaded_file($file['tmp_name'], $folder . $filename)) {
                    $mediaFile = $filename;
                } else {
                    $uploadError = 'Gagal memindahkan file ke server (' . $folder . '). Pastikan folder writable.';
                }
            }
        }
    }

    // Validasi: image/audio wajib punya file (baru atau lama)
    $fileReady = true;
    if (in_array($questionType, ['image','audio']) && empty($mediaFile)) {
        $fileReady = false;
        if (empty($uploadError)) {
            $uploadError = 'Soal gambar/audio wajib memiliki file.';
        }
    }

    $fieldReady = $questionText && $optionA && $optionB && $optionC;

    if ($fieldReady && $fileReady && empty($uploadError)) {
        try {
            if ($questionId) {
                $stmt = $pdo->prepare("UPDATE questions SET project_id=?, question_text=?, question_type=?, media_file=?, option_a=?, option_b=?, option_c=?, correct_answer=? WHERE id=?");
                $stmt->execute([$projectId, $questionText, $questionType, $mediaFile, $optionA, $optionB, $optionC, $correct, $questionId]);
                $_SESSION['flash_msg'] = 'Soal berhasil diperbarui!';
                $_SESSION['flash_type'] = 'success';
            } else {
                $stmt = $pdo->prepare("INSERT INTO questions (project_id, question_text, question_type, media_file, option_a, option_b, option_c, correct_answer) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$projectId, $questionText, $questionType, $mediaFile, $optionA, $optionB, $optionC, $correct]);
                $_SESSION['flash_msg'] = 'Soal berhasil ditambahkan!';
                $_SESSION['flash_type'] = 'success';
            }
        } catch (PDOException $e) {
            $_SESSION['flash_msg'] = 'Database error: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'danger';
        }
    } else {
        if (!$fieldReady) {
            $_SESSION['flash_msg'] = 'Gagal: semua field wajib diisi!';
        } else {
            $_SESSION['flash_msg'] = 'Gagal: ' . $uploadError;
        }
        $_SESSION['flash_type'] = 'danger';
    }
    header("Location: questions.php?project_id=$projectId");
    exit;
}

if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash_msg'] = 'Soal berhasil dihapus!';
    $_SESSION['flash_type'] = 'success';
    header("Location: questions.php?project_id=$projectId");
    exit;
}

$editQuestion = null;
if (($action === 'edit' || $action === 'add') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
    $stmt->execute([$id]);
    $editQuestion = $stmt->fetch();
}

$questions = $pdo->prepare("SELECT * FROM questions WHERE project_id = ? ORDER BY id DESC");
$questions->execute([$projectId]);
$questions = $questions->fetchAll();

$hasExistingFile = !empty($editQuestion['media_file']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Soal - <?= htmlspecialchars($project['title']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <a href="dashboard.php" class="logo">📘 Quiz Admin</a>
            <nav class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="projects.php">Project Soal</a>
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

        <div style="margin-bottom:16px;">
            <a href="projects.php" class="btn btn-secondary btn-sm">← Kembali ke Project</a>
        </div>

        <h2 style="margin-bottom:16px;">Project: <?= htmlspecialchars($project['title']) ?></h2>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><?= $editQuestion ? 'Edit' : 'Tambah' ?> Soal</div>
                    <a href="questions.php?project_id=<?= $projectId ?>" class="btn btn-secondary btn-sm">Batal</a>
                </div>
                <form method="POST" action="questions.php?project_id=<?= $projectId ?>&action=save" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $editQuestion['id'] ?? '' ?>">
                    
                    <div class="form-group">
                        <label class="form-label">Tipe Soal</label>
                        <select name="question_type" id="question_type" class="form-control" onchange="toggleMedia()">
                            <option value="text" <?= ($editQuestion['question_type'] ?? 'text') === 'text' ? 'selected' : '' ?>>Teks Biasa</option>
                            <option value="image" <?= ($editQuestion['question_type'] ?? '') === 'image' ? 'selected' : '' ?>>Bergambar</option>
                            <option value="audio" <?= ($editQuestion['question_type'] ?? '') === 'audio' ? 'selected' : '' ?>>Audio / Suara</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pertanyaan *</label>
                        <textarea name="question_text" class="form-control" required placeholder="Tulis pertanyaan di sini..."><?= htmlspecialchars($editQuestion['question_text'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group" id="media_box">
                        <label class="form-label" id="media_label">Media (opsional)</label>
                        <input type="file" name="media_file" id="media_file" class="form-control" accept="*/*">
                        <small style="color:var(--text-muted);">
                            <?php if ($hasExistingFile): ?>
                                Kosongkan jika tidak ingin mengubah file.
                            <?php else: ?>
                                Wajib diisi untuk tipe gambar/audio.
                            <?php endif; ?>
                        </small>
                        <?php if ($hasExistingFile): ?>
                            <div style="margin-top:8px; font-size:0.9rem;">
                                File saat ini: <strong><?= htmlspecialchars($editQuestion['media_file']) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:12px;">
                        <div class="form-group">
                            <label class="form-label">Pilihan A *</label>
                            <input type="text" name="option_a" class="form-control" value="<?= htmlspecialchars($editQuestion['option_a'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pilihan B *</label>
                            <input type="text" name="option_b" class="form-control" value="<?= htmlspecialchars($editQuestion['option_b'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pilihan C *</label>
                            <input type="text" name="option_c" class="form-control" value="<?= htmlspecialchars($editQuestion['option_c'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Jawaban Benar *</label>
                        <select name="correct_answer" class="form-control" required>
                            <option value="A" <?= ($editQuestion['correct_answer'] ?? '') === 'A' ? 'selected' : '' ?>>A</option>
                            <option value="B" <?= ($editQuestion['correct_answer'] ?? '') === 'B' ? 'selected' : '' ?>>B</option>
                            <option value="C" <?= ($editQuestion['correct_answer'] ?? '') === 'C' ? 'selected' : '' ?>>C</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Soal</button>
                </form>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Daftar Soal</div>
                    <a href="questions.php?project_id=<?= $projectId ?>&action=add" class="btn btn-primary btn-sm">➕ Tambah Soal</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tipe</th>
                                <th>Pertanyaan</th>
                                <th>Jawaban Benar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($questions as $i => $q): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <?php if ($q['question_type'] === 'image'): ?>
                                        <span class="badge" style="background:#dbeafe; color:#1e40af;">Gambar</span>
                                    <?php elseif ($q['question_type'] === 'audio'): ?>
                                        <span class="badge" style="background:#fef3c7; color:#92400e;">Audio</span>
                                    <?php else: ?>
                                        <span class="badge" style="background:#f3f4f6; color:#374151;">Teks</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars(mb_strimwidth($q['question_text'], 0, 60, '...')) ?></strong>
                                    <?php if ($q['media_file']): ?>
                                        <div style="font-size:0.8rem; color:var(--text-muted);">📎 <?= htmlspecialchars($q['media_file']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= $q['correct_answer'] ?></strong></td>
                                <td>
                                    <a href="questions.php?project_id=<?= $projectId ?>&action=edit&id=<?= $q['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                                    <a href="questions.php?project_id=<?= $projectId ?>&action=delete&id=<?= $q['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus soal ini?')">Hapus</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($questions)): ?>
                                <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Belum ada soal.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    const hasExistingFile = <?= json_encode($hasExistingFile) ?>;

    function toggleMedia() {
        const type = document.getElementById('question_type').value;
        const fileInput = document.getElementById('media_file');
        const label = document.getElementById('media_label');
        
        if (type === 'image') {
            label.textContent = 'Upload Gambar' + (hasExistingFile ? '' : ' *');
            fileInput.setAttribute('accept', 'image/*');
            if (!hasExistingFile) fileInput.setAttribute('required', 'required');
            else fileInput.removeAttribute('required');
        } else if (type === 'audio') {
            label.textContent = 'Upload Audio' + (hasExistingFile ? '' : ' *');
            fileInput.setAttribute('accept', 'audio/*');
            if (!hasExistingFile) fileInput.setAttribute('required', 'required');
            else fileInput.removeAttribute('required');
        } else {
            label.textContent = 'Media (opsional)';
            fileInput.setAttribute('accept', '*/*');
            fileInput.removeAttribute('required');
        }
    }
    toggleMedia();
    </script>
</body>
</html>
