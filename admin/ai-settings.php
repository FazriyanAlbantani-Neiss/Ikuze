<?php
// admin/ai-settings.php — Pengaturan Gemini AI untuk fitur Tanya AI VIP
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Pastikan tabel settings ada (auto-migrate)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
        `key_name` VARCHAR(64) NOT NULL,
        `value`    TEXT NOT NULL,
        PRIMARY KEY (`key_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `vip_ai_explanations` (
        `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `vip_member_id`    INT UNSIGNED NOT NULL,
        `question_id`      INT UNSIGNED NOT NULL,
        `explanation_text` TEXT NOT NULL,
        `model_used`       VARCHAR(64) NOT NULL DEFAULT 'gemini-2.5-flash-lite',
        `fallback_used`    TINYINT(1) NOT NULL DEFAULT 0,
        `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_vip_member` (`vip_member_id`),
        KEY `idx_question`   (`question_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {
    // Tabel sudah ada — abaikan
}

$flashMsg  = '';
$flashType = 'success';

// ── Simpan pengaturan ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys  = trim($_POST['api_keys'] ?? '');
    $model = trim($_POST['model']    ?? 'gemini-2.5-flash-lite');

    // Validasi: setidaknya satu key harus diisi
    $keyLines = array_filter(array_map('trim', explode("\n", $keys)));
    if (empty($keyLines)) {
        $flashMsg  = 'Minimal satu API Key harus diisi!';
        $flashType = 'danger';
    } else {
        $upsert = $pdo->prepare(
            "INSERT INTO settings (key_name, value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)"
        );
        $upsert->execute(['gemini_api_keys', implode("\n", $keyLines)]);
        $upsert->execute(['gemini_model', $model]);

        // Hapus cache penjelasan lama jika model berubah
        $oldModel = $pdo->query("SELECT value FROM settings WHERE key_name = 'gemini_model'")->fetchColumn();
        if ($oldModel !== $model) {
            $pdo->exec("TRUNCATE TABLE vip_ai_explanations");
        }

        $flashMsg  = '✅ Pengaturan AI berhasil disimpan!';
        $flashType = 'success';
    }
}

// ── Load nilai saat ini ────────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = ?");

$stmt->execute(['gemini_api_keys']);
$storedKeys = $stmt->fetchColumn() ?: '';

$stmt->execute(['gemini_model']);
$storedModel = $stmt->fetchColumn() ?: 'gemini-2.5-flash-lite';

// Hitung jumlah key tersimpan & cache explanation
$keyCount   = count(array_filter(array_map('trim', explode("\n", $storedKeys))));
$cacheCount = 0;
try {
    $cacheCount = $pdo->query("SELECT COUNT(*) FROM vip_ai_explanations")->fetchColumn();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Settings – Quiz Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .ai-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }
        .ai-stat-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px 16px;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }
        .ai-stat-card .num { font-size: 2rem; font-weight: 800; color: var(--primary); }
        .ai-stat-card .lbl { font-size: 0.85rem; color: var(--text-muted); margin-top: 4px; }
        .key-badge {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 3px 10px;
            font-size: 0.8rem;
            font-family: monospace;
            margin: 2px;
            color: var(--text-muted);
        }
        .key-badge.active { background: #dcfce7; border-color: #bbf7d0; color: #166534; }
        textarea.form-control { font-family: monospace; font-size: 0.88rem; }
        .model-option { display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1.5px solid var(--border); border-radius: var(--radius-sm); margin-bottom: 8px; cursor: pointer; transition: all .2s; }
        .model-option:hover { border-color: var(--primary); background: var(--primary-light); }
        .model-option.selected { border-color: var(--primary); background: var(--primary-light); }
        .model-option input[type=radio] { margin-top: 3px; }
        .model-name { font-weight: 700; font-size: 0.95rem; }
        .model-desc { font-size: 0.8rem; color: var(--text-muted); margin-top: 2px; }
        .section-label { font-weight: 700; font-size: 0.78rem; text-transform: uppercase; letter-spacing: .06em; color: var(--text-muted); margin-bottom: 8px; }
    </style>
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
            <a href="ai-settings.php" class="active">🤖 AI Settings</a>
            <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['admin_username']) ?>)</a>
        </nav>
    </div>
</header>

<div class="container" style="margin-top:28px; max-width:820px;">

    <?php if ($flashMsg): ?>
        <div class="alert alert-<?= $flashType === 'danger' ? 'danger' : 'success' ?>" style="margin-bottom:18px;">
            <?= htmlspecialchars($flashMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Statistik -->
    <div class="ai-stat-grid">
        <div class="ai-stat-card">
            <div class="num"><?= $keyCount ?></div>
            <div class="lbl">API Key Tersimpan</div>
        </div>
        <div class="ai-stat-card">
            <div class="num"><?= htmlspecialchars($storedModel ?: '-') ?></div>
            <div class="lbl" style="font-size:0.75rem;">Model Aktif</div>
        </div>
        <div class="ai-stat-card">
            <div class="num"><?= number_format($cacheCount) ?></div>
            <div class="lbl">Cache Penjelasan</div>
        </div>
    </div>

    <form method="POST" action="ai-settings.php">

        <!-- API Keys -->
        <div class="card" style="margin-bottom:18px;">
            <div class="card-header">
                <div class="card-title">🔑 Gemini API Keys</div>
            </div>
            <p class="section-label">Satu baris = satu API key. Jika satu key gagal/quota habis, sistem otomatis pakai key berikutnya (fallback).</p>
            <div class="form-group" style="margin-bottom:8px;">
                <textarea name="api_keys" class="form-control" rows="6"
                    placeholder="AIzaSyXXXXXXXXXXXXXXXXXXXX&#10;AIzaSyYYYYYYYYYYYYYYYYYYYY&#10;AIzaSyZZZZZZZZZZZZZZZZZZZZ"><?= htmlspecialchars($storedKeys) ?></textarea>
            </div>
            <?php if ($keyCount > 0): ?>
                <p class="section-label" style="margin-top:10px;">Key yang tersimpan:</p>
                <div>
                <?php foreach (array_filter(array_map('trim', explode("\n", $storedKeys))) as $k): ?>
                    <span class="key-badge active">
                        <?= htmlspecialchars(substr($k, 0, 10)) ?>...<?= htmlspecialchars(substr($k, -4)) ?>
                    </span>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pilih Model -->
        <div class="card" style="margin-bottom:18px;">
            <div class="card-header">
                <div class="card-title">🧠 Pilih Model Gemini</div>
            </div>
            <?php
            $models = [
                'gemini-2.5-flash-lite'  => ['Gemini 2.5 Flash Lite',   'Tercepat & paling hemat token. Direkomendasikan untuk penjelasan soal.'],
                'gemini-2.5-flash'       => ['Gemini 2.5 Flash',         'Lebih pintar dari Lite, tetap cepat dan efisien.'],
                'gemini-1.5-flash'       => ['Gemini 1.5 Flash',         'Stabil dan telah terbukti. Fallback yang bagus.'],
                'gemini-1.5-pro'         => ['Gemini 1.5 Pro',           'Paling cerdas, lebih lambat dan mahal token.'],
            ];
            foreach ($models as $val => [$name, $desc]):
                $sel = $storedModel === $val ? 'selected' : '';
            ?>
            <label class="model-option <?= $sel ?>">
                <input type="radio" name="model" value="<?= $val ?>" <?= $storedModel === $val ? 'checked' : '' ?>
                       onchange="document.querySelectorAll('.model-option').forEach(e=>e.classList.remove('selected'));this.closest('.model-option').classList.add('selected')">
                <div>
                    <div class="model-name"><?= $name ?></div>
                    <div class="model-desc"><?= $desc ?></div>
                </div>
            </label>
            <?php endforeach; ?>
        </div>

        <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
            <button type="submit" class="btn btn-primary">💾 Simpan Pengaturan</button>
            <?php if ($cacheCount > 0): ?>
            <a href="ai-settings.php?action=clear_cache" class="btn btn-secondary"
               onclick="return confirm('Hapus semua cache penjelasan AI? (<?= $cacheCount ?> data)')">
                🗑️ Hapus Cache (<?= number_format($cacheCount) ?>)
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php
// Handle clear cache
if (($_GET['action'] ?? '') === 'clear_cache') {
    try {
        $pdo->exec("TRUNCATE TABLE vip_ai_explanations");
        $_SESSION['flash_msg']  = '🗑️ Cache penjelasan AI berhasil dihapus.';
        $_SESSION['flash_type'] = 'success';
    } catch (Throwable $e) {}
    header('Location: ai-settings.php');
    exit;
}
?>
</body>
</html>
