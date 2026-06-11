<?php
// sql/run_migration.php — Jalankan sekali via browser: http://localhost/kisi-kisi/sql/run_migration.php
require_once dirname(__DIR__) . '/config.php';

$results = [];
$ok = true;

$sqls = [
    'Buat tabel settings' => "CREATE TABLE IF NOT EXISTS `settings` (
        `key_name` VARCHAR(64) NOT NULL,
        `value`    TEXT NOT NULL,
        PRIMARY KEY (`key_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'Buat tabel vip_ai_explanations' => "CREATE TABLE IF NOT EXISTS `vip_ai_explanations` (
        `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
        `vip_member_id`    INT UNSIGNED  NOT NULL,
        `question_id`      INT(11)       NOT NULL,
        `explanation_text` TEXT          NOT NULL,
        `model_used`       VARCHAR(64)   NOT NULL DEFAULT 'gemini-2.5-flash-lite',
        `fallback_used`    TINYINT(1)    NOT NULL DEFAULT 0,
        `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_vip_member` (`vip_member_id`),
        KEY `idx_question`   (`question_id`),
        CONSTRAINT `fk_ai_expl_member`
            FOREIGN KEY (`vip_member_id`) REFERENCES `vip_members` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_ai_expl_question`
            FOREIGN KEY (`question_id`)   REFERENCES `questions`   (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'Buat tabel vip_ai_chats' => "CREATE TABLE IF NOT EXISTS `vip_ai_chats` (
        `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
        `vip_member_id` INT UNSIGNED  NOT NULL,
        `question_id`   INT(11)       NOT NULL,
        `chat_number`   INT UNSIGNED  NOT NULL,
        `user_message`  TEXT          NOT NULL,
        `ai_response`   TEXT          NOT NULL,
        `created_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_vip_member_chat` (`vip_member_id`),
        KEY `idx_question_chat`   (`question_id`),
        CONSTRAINT `fk_vip_ai_chat_member`
            FOREIGN KEY (`vip_member_id`) REFERENCES `vip_members` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_vip_ai_chat_question`
            FOREIGN KEY (`question_id`)   REFERENCES `questions`   (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($sqls as $label => $sql) {
    try {
        $pdo->exec($sql);
        $results[] = ['label' => $label, 'status' => 'ok', 'msg' => 'Berhasil'];
    } catch (Throwable $e) {
        $results[] = ['label' => $label, 'status' => 'err', 'msg' => $e->getMessage()];
        $ok = false;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Migrasi AI</title>
<style>
body { font-family: 'Segoe UI', sans-serif; max-width: 600px; margin: 40px auto; padding: 0 20px; background: #f8fafc; }
h2  { color: #1e293b; }
.row { display: flex; justify-content: space-between; padding: 12px 16px; border-radius: 8px; margin-bottom: 10px; font-size: 0.95rem; }
.ok  { background: #dcfce7; color: #166534; }
.err { background: #fee2e2; color: #991b1b; }
.status { font-weight: 700; }
.btn { display: inline-block; margin-top: 20px; padding: 10px 24px; background: #0ea5e9; color: #fff; border-radius: 8px; text-decoration: none; font-weight: 600; }
</style>
</head>
<body>
<h2>🗃️ Migrasi Database AI</h2>
<?php foreach ($results as $r): ?>
<div class="row <?= $r['status'] ?>">
    <span><?= htmlspecialchars($r['label']) ?></span>
    <span class="status"><?= htmlspecialchars($r['msg']) ?></span>
</div>
<?php endforeach; ?>
<?php if ($ok): ?>
<div style="margin-top:16px; font-size:1.05rem; color:#166534; font-weight:700;">✅ Migrasi selesai! Semua tabel sudah siap.</div>
<a href="../admin/ai-settings.php" class="btn">→ Buka AI Settings</a>
<?php else: ?>
<div style="margin-top:16px; font-size:1.05rem; color:#991b1b; font-weight:700;">⚠️ Ada error. Periksa pesan di atas.</div>
<?php endif; ?>
</body>
</html>
