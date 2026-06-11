<?php
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ─── TABS & CONTROLLER ───────────────────────────
$tab = $_GET['tab'] ?? 'dashboard';
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$projectId = $_GET['project_id'] ?? null;

// ─── FLASH MESSAGES ──────────────────────────────
$flashMsg = $_SESSION['flash_msg'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

// ─── POST / GET ACTION HANDLERS ──────────────────

// 1. Projects Actions
if ($tab === 'projects' && $action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $accessType = $_POST['access_type'] ?? 'free';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $projId = !empty($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($title) {
        if ($projId) {
            $stmt = $pdo->prepare("UPDATE projects SET title=?, description=?, access_type=?, is_active=? WHERE id=?");
            $stmt->execute([$title, $description, $accessType, $is_active, $projId]);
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
    header('Location: dashboard.php?tab=projects');
    exit;
}

if ($tab === 'projects' && $action === 'delete' && $id) {
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash_msg'] = 'Project berhasil dihapus!';
    $_SESSION['flash_type'] = 'success';
    header('Location: dashboard.php?tab=projects');
    exit;
}

// 2. Questions Actions
if ($tab === 'questions' && $action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $questionText = trim($_POST['question_text'] ?? '');
    $questionType = $_POST['question_type'] ?? 'text';
    $optionA = trim($_POST['option_a'] ?? '');
    $optionB = trim($_POST['option_b'] ?? '');
    $optionC = trim($_POST['option_c'] ?? '');
    $correct = $_POST['correct_answer'] ?? 'A';
    $questionId = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    $projectId = (int)$projectId;

    $mediaFile = null;
    if ($questionId) {
        $old = $pdo->prepare("SELECT media_file FROM questions WHERE id=?");
        $old->execute([$questionId]);
        $mediaFile = $old->fetchColumn() ?: null;
    }

    $uploadError = '';
    $hasNewFile = isset($_FILES['media_file']) && !empty($_FILES['media_file']['name']);

    if ($hasNewFile) {
        $file = $_FILES['media_file'];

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

            if ($questionType === 'image' && !$isImage) {
                $uploadError = 'Ekstensi gambar tidak didukung. Gunakan: ' . implode(', ', $allowedImg) . '.';
            } elseif ($questionType === 'audio' && !$isAudio) {
                $uploadError = 'Ekstensi audio tidak didukung. Gunakan: ' . implode(', ', $allowedAudio) . '.';
            } else {
                $folder = ($questionType === 'image' || $isImage) ? '../uploads/images/' : '../uploads/audio/';
                if (!is_dir($folder)) mkdir($folder, 0755, true);
                $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
                if (move_uploaded_file($file['tmp_name'], $folder . $filename)) {
                    $mediaFile = $filename;
                } else {
                    $uploadError = 'Gagal memindahkan file ke server. Pastikan folder uploads/ writable.';
                }
            }
        }
    }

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
    header("Location: dashboard.php?tab=questions&project_id=$projectId");
    exit;
}

if ($tab === 'questions' && $action === 'delete' && $id) {
    $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash_msg'] = 'Soal berhasil dihapus!';
    $_SESSION['flash_type'] = 'success';
    header("Location: dashboard.php?tab=questions&project_id=$projectId");
    exit;
}

// 3. VIP Members Actions
if ($tab === 'vip' && $action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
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
    header('Location: dashboard.php?tab=vip');
    exit;
}

if ($tab === 'vip' && $action === 'delete' && $id) {
    $stmt = $pdo->prepare("DELETE FROM vip_members WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash_msg'] = 'Member VIP berhasil dihapus.';
    $_SESSION['flash_type'] = 'success';
    header('Location: dashboard.php?tab=vip');
    exit;
}

// 4. AI Settings Actions
if ($tab === 'ai' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys  = trim($_POST['api_keys'] ?? '');
    $model = trim($_POST['model']    ?? 'gemini-2.5-flash-lite');

    $keyLines = array_filter(array_map('trim', explode("\n", $keys)));
    if (empty($keyLines)) {
        $_SESSION['flash_msg']  = 'Minimal satu API Key harus diisi!';
        $_SESSION['flash_type'] = 'danger';
    } else {
        // Auto-create settings tables if not exists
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
        } catch (Throwable $e) {}

        // Check if model changed to clear cache
        $stmtModel = $pdo->prepare("SELECT value FROM settings WHERE key_name = 'gemini_model'");
        $stmtModel->execute();
        $oldModel = $stmtModel->fetchColumn() ?: '';
        if ($oldModel && $oldModel !== $model) {
            $pdo->exec("TRUNCATE TABLE vip_ai_explanations");
        }

        $upsert = $pdo->prepare(
            "INSERT INTO settings (key_name, value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)"
        );
        $upsert->execute(['gemini_api_keys', implode("\n", $keyLines)]);
        $upsert->execute(['gemini_model', $model]);

        $_SESSION['flash_msg']  = '✅ Pengaturan AI berhasil disimpan!';
        $_SESSION['flash_type'] = 'success';
    }
    header('Location: dashboard.php?tab=ai');
    exit;
}

if ($tab === 'ai' && $action === 'clear_cache') {
    try {
        $pdo->exec("TRUNCATE TABLE vip_ai_explanations");
        $_SESSION['flash_msg']  = '🗑️ Cache penjelasan AI berhasil dihapus.';
        $_SESSION['flash_type'] = 'success';
    } catch (Throwable $e) {}
    header('Location: dashboard.php?tab=ai');
    exit;
}

// ─── LOAD DATA FOR VIEWS ─────────────────────────
$totalProjects   = (int)$pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$activeProjects  = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE is_active = 1")->fetchColumn();
$totalQuestions  = (int)$pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
$vipMembersCount = (int)$pdo->query("SELECT COUNT(*) FROM vip_members WHERE is_active = 1")->fetchColumn();
$totalVisits     = (int)$pdo->query("SELECT COUNT(*) FROM page_visits")->fetchColumn();
$todayVisits     = (int)$pdo->query("SELECT COUNT(*) FROM page_visits WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
$uniqueVisitors  = (int)$pdo->query("SELECT COUNT(DISTINCT session_id) FROM page_visits")->fetchColumn();

// If dashboard:
if ($tab === 'dashboard') {
    // 7-day visits
    $dailyVisits = $pdo->query("
        SELECT DATE(visited_at) AS vdate, COUNT(*) AS total
        FROM page_visits
        WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(visited_at)
        ORDER BY vdate ASC
    ")->fetchAll();
    $dailyMap = [];
    foreach ($dailyVisits as $r) $dailyMap[$r['vdate']] = (int)$r['total'];
    $chartLabels = [];
    $chartData   = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $chartLabels[] = date('d M', strtotime($d));
        $chartData[]   = $dailyMap[$d] ?? 0;
    }

    // Projects stats
    $projectStats = $pdo->query("
        SELECT p.id, p.title, p.access_type, p.is_active,
               COUNT(pv.id) AS visit_count,
               (SELECT COUNT(*) FROM questions q WHERE q.project_id = p.id) AS question_count
        FROM projects p
        LEFT JOIN page_visits pv ON pv.page_path LIKE CONCAT('%project_id=', p.id, '%')
           OR pv.page_path LIKE CONCAT('%/quiz.php%project_id=', p.id, '%')
        GROUP BY p.id, p.title, p.access_type, p.is_active
        ORDER BY visit_count DESC
    ")->fetchAll();

    $projLabels    = [];
    $projVisits    = [];
    $projColors    = [];
    $projBgColors  = [];
    $tintPalette   = ['#d9f3e1','#dcecfa','#e6e0f5','#ffe8d4','#fde0ec','#fef7d6','#d9f3e1','#dcecfa'];
    $borderPalette = ['#1aae39','#2a9d99','#7b3ff2','#dd5b00','#ff64c8','#f5d75e','#1aae39','#2a9d99'];

    foreach ($projectStats as $idx => $ps) {
        $projLabels[]   = $ps['title'];
        $projVisits[]   = (int)$ps['visit_count'];
        $projBgColors[] = $tintPalette[$idx % count($tintPalette)];
        $projColors[]   = $borderPalette[$idx % count($borderPalette)];
    }

    $projectVisitDetails = $pdo->query("
        SELECT p.id, p.title, p.access_type, p.is_active,
               COUNT(pv.id) as visit_count
        FROM projects p
        LEFT JOIN page_visits pv ON (
            pv.page_path LIKE CONCAT('%project_id=', p.id) OR
            pv.page_path LIKE CONCAT('%project_id=', p.id, '&%')
        )
        GROUP BY p.id, p.title, p.access_type, p.is_active
        ORDER BY visit_count DESC
    ")->fetchAll();

    // VIP Members
    $vipMembers = $pdo->query("
        SELECT vm.id, vm.email, vm.is_active, vm.last_login_at, vm.created_at,
               COUNT(pv.id) AS total_visits,
               MAX(pv.visited_at) AS last_seen
        FROM vip_members vm
        LEFT JOIN page_visits pv ON pv.user_id = vm.id
        GROUP BY vm.id, vm.email, vm.is_active, vm.last_login_at, vm.created_at
        ORDER BY last_seen DESC
    ")->fetchAll();

    // VIP Hourly
    $vipHourly = [];
    if (!empty($vipMembers)) {
        $vipIds = array_column($vipMembers, 'id');
        $inPlaceholders = implode(',', array_fill(0, count($vipIds), '?'));
        $stmtHourly = $pdo->prepare("
            SELECT user_id, HOUR(visited_at) AS hour_slot, COUNT(*) AS hit_count
            FROM page_visits
            WHERE user_id IN ($inPlaceholders)
              AND visited_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY user_id, HOUR(visited_at)
            ORDER BY user_id, hour_slot
        ");
        $stmtHourly->execute($vipIds);
        foreach ($stmtHourly->fetchAll() as $row) {
            $vipHourly[$row['user_id']][$row['hour_slot']] = (int)$row['hit_count'];
        }
    }

    // VIP Dwell
    $vipPageDwell = [];
    if (!empty($vipMembers)) {
        $stmtDwell = $pdo->prepare("
            SELECT pv.user_id, p.title AS project_title, p.id AS project_id,
                   COUNT(pv.id) AS visit_count
            FROM page_visits pv
            INNER JOIN projects p ON (
                pv.page_path LIKE CONCAT('%project_id=', p.id) OR
                pv.page_path LIKE CONCAT('%project_id=', p.id, '&%')
            )
            WHERE pv.user_id IN ($inPlaceholders)
            GROUP BY pv.user_id, p.id, p.title
            ORDER BY pv.user_id, visit_count DESC
        ");
        $stmtDwell->execute($vipIds);
        foreach ($stmtDwell->fetchAll() as $row) {
            $vipPageDwell[$row['user_id']][] = $row;
        }
    }

    // Popular pages
    $popularPages = $pdo->query("
        SELECT page_path, COUNT(*) AS total
        FROM page_visits
        GROUP BY page_path
        ORDER BY total DESC
        LIMIT 8
    ")->fetchAll();
    $maxPage = max(1, ...array_map(fn($r) => (int)$r['total'], $popularPages ?: [['total'=>0]]));

    $projLabelsJson   = json_encode($projLabels);
    $projVisitsJson   = json_encode($projVisits);
    $projBgJson       = json_encode($projBgColors);
    $projBorderJson   = json_encode($projColors);
    $chartLabelsJson  = json_encode($chartLabels);
    $chartDataJson    = json_encode($chartData);
}

// If projects:
if ($tab === 'projects') {
    $projects = $pdo->query("SELECT * FROM projects ORDER BY created_at DESC")->fetchAll();
    $editProject = null;
    if (($action === 'edit' || $action === 'add') && $id) {
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $editProject = $stmt->fetch();
    }
}

// If questions:
if ($tab === 'questions') {
    $projects = $pdo->query("SELECT * FROM projects ORDER BY created_at DESC")->fetchAll();
    
    $project = null;
    $questions = [];
    if ($projectId) {
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch();
        
        if ($project) {
            $stmt = $pdo->prepare("SELECT * FROM questions WHERE project_id = ? ORDER BY id DESC");
            $stmt->execute([$projectId]);
            $questions = $stmt->fetchAll();
        }
    }
    
    $editQuestion = null;
    if (($action === 'edit' || $action === 'add') && $id) {
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        $editQuestion = $stmt->fetch();
    }
    $hasExistingFile = !empty($editQuestion['media_file']);
}

// If VIP:
if ($tab === 'vip') {
    $members = $pdo->query("SELECT * FROM vip_members ORDER BY created_at DESC")->fetchAll();
}

// If AI settings:
if ($tab === 'ai') {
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
    } catch (Throwable $e) {}

    $stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = ?");
    $stmt->execute(['gemini_api_keys']);
    $storedKeys = $stmt->fetchColumn() ?: '';

    $stmt->execute(['gemini_model']);
    $storedModel = $stmt->fetchColumn() ?: 'gemini-2.5-flash-lite';

    $keyCount = count(array_filter(array_map('trim', explode("\n", $storedKeys))));
    $cacheCount = 0;
    try {
        $cacheCount = $pdo->query("SELECT COUNT(*) FROM vip_ai_explanations")->fetchColumn();
    } catch (Throwable $e) {}
}

// If Traffic:
if ($tab === 'traffic') {
    $trafficPopularPages = $pdo->query("SELECT page_path, COUNT(*) AS total FROM page_visits GROUP BY page_path ORDER BY total DESC LIMIT 10")->fetchAll();
    $trafficDailyVisits = $pdo->query("
        SELECT DATE(visited_at) AS visit_date, COUNT(*) AS total
        FROM page_visits
        WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(visited_at)
        ORDER BY visit_date ASC
    ")->fetchAll();

    $trafficDailyMap = [];
    foreach ($trafficDailyVisits as $row) {
        $trafficDailyMap[$row['visit_date']] = (int)$row['total'];
    }

    $trafficDailyChart = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $trafficDailyChart[] = [
            'label' => date('d M', strtotime($date)),
            'total' => $trafficDailyMap[$date] ?? 0
        ];
    }

    $trafficMaxDaily = max(1, ...array_column($trafficDailyChart, 'total'));
    $trafficMaxPopular = max(1, ...array_map(fn($row) => (int)$row['total'], $trafficPopularPages ?: [['total' => 0]]));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — IKUZE JAPAN</title>
    <meta name="description" content="Dashboard admin IKUZE JAPAN — statistik, VIP analytics, dan project insights.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
    /* ═══════════════════════════════════════════════════════════
       DESIGN TOKENS  — Notion Design System
    ═══════════════════════════════════════════════════════════ */
    :root {
        /* Brand */
        --primary:        #5645d4;
        --primary-pressed:#4534b3;
        --primary-deep:   #3a2a99;
        --brand-navy:     #0a1530;
        --brand-navy-mid: #1a2a52;
        --link-blue:      #0075de;
        --brand-orange:   #dd5b00;
        --brand-pink:     #ff64c8;
        --brand-purple:   #7b3ff2;
        --brand-teal:     #2a9d99;
        --brand-green:    #1aae39;
        --brand-yellow:   #f5d75e;
        /* Card tints */
        --tint-peach:     #ffe8d4;
        --tint-rose:      #fde0ec;
        --tint-mint:      #d9f3e1;
        --tint-lavender:  #e6e0f5;
        --tint-sky:       #dcecfa;
        --tint-yellow:    #fef7d6;
        --tint-yellow-bold:#f9e79f;
        --tint-cream:     #f8f5e8;
        /* Surface */
        --canvas:         #ffffff;
        --surface:        #f6f5f4;
        --surface-soft:   #fafaf9;
        --hairline:       #e5e3df;
        --hairline-strong:#c8c4be;
        /* Text */
        --ink-deep:       #000000;
        --ink:            #1a1a1a;
        --charcoal:       #37352f;
        --slate:          #5d5b54;
        --steel:          #787671;
        --stone:          #a4a097;
        --muted:          #bbb8b1;
        /* Semantic */
        --success:        #1aae39;
        --warning:        #dd5b00;
        --error:          #e03131;
        /* Elevation */
        --shadow-1: rgba(15,15,15,0.04) 0px 1px 2px;
        --shadow-2: rgba(15,15,15,0.08) 0px 4px 12px;
        --shadow-3: rgba(15,15,15,0.20) 0px 24px 48px -8px;
        /* Radii */
        --r-xs:  4px;
        --r-sm:  6px;
        --r-md:  8px;
        --r-lg:  12px;
        --r-xl:  16px;
        --r-xxl: 20px;
        --r-full:9999px;
        /* Spacing */
        --sp-xxs:4px; --sp-xs:8px; --sp-sm:12px; --sp-md:16px;
        --sp-lg:20px; --sp-xl:24px; --sp-xxl:32px; --sp-xxxl:40px;
    }

    /* ─── Reset ─────────────────────────────── */
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
    html { scroll-behavior: smooth; }
    body {
        font-family: 'Inter', -apple-system, system-ui, 'Segoe UI', sans-serif;
        background: var(--surface);
        color: var(--ink);
        line-height: 1.55;
        font-size: 14px;
        -webkit-font-smoothing: antialiased;
    }

    /* ─── Sidebar nav ────────────────────────── */
    .admin-layout { display: flex; min-height: 100vh; }

    .sidebar {
        width: 230px;
        flex-shrink: 0;
        background: var(--brand-navy);
        display: flex;
        flex-direction: column;
        position: fixed;
        top: 0; left: 0; bottom: 0;
        z-index: 200;
        transition: transform .3s;
    }
    .sidebar-logo {
        padding: 24px 20px 20px;
        border-bottom: 1px solid rgba(255,255,255,.08);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .sidebar-logo-icon {
        width: 34px; height: 34px;
        background: var(--primary);
        border-radius: var(--r-md);
        display: flex; align-items: center; justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .sidebar-logo-text {
        font-size: 14px;
        font-weight: 700;
        color: #fff;
        line-height: 1.2;
    }
    .sidebar-logo-sub {
        font-size: 10px;
        color: rgba(255,255,255,.45);
        font-weight: 400;
        margin-top: 1px;
    }
    .sidebar-nav {
        padding: 16px 12px;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .sidebar-section-label {
        font-size: 10px;
        font-weight: 600;
        color: rgba(255,255,255,.35);
        letter-spacing: 1px;
        text-transform: uppercase;
        padding: 12px 8px 6px;
    }
    .sidebar-link {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 12px;
        border-radius: var(--r-md);
        color: rgba(255,255,255,.65);
        text-decoration: none;
        font-size: 13.5px;
        font-weight: 500;
        transition: all .18s;
    }
    .sidebar-link:hover {
        background: rgba(255,255,255,.07);
        color: #fff;
    }
    .sidebar-link.active {
        background: rgba(86,69,212,.35);
        color: #fff;
        font-weight: 600;
    }
    .sidebar-link .nav-icon { font-size: 15px; width: 18px; text-align: center; flex-shrink: 0; }
    .sidebar-footer {
        padding: 12px;
        border-top: 1px solid rgba(255,255,255,.08);
    }
    .sidebar-footer a {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border-radius: var(--r-md);
        color: rgba(255,255,255,.5);
        text-decoration: none;
        font-size: 13px;
        transition: all .18s;
    }
    .sidebar-footer a:hover { background: rgba(255,255,255,.06); color: rgba(255,255,255,.8); }

    /* ─── Main content ──────────────────────── */
    .main-content {
        margin-left: 230px;
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }

    /* ─── Top bar ────────────────────────────── */
    .topbar {
        background: var(--canvas);
        border-bottom: 1px solid var(--hairline);
        padding: 0 var(--sp-xxl);
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: sticky;
        top: 0;
        z-index: 100;
        box-shadow: var(--shadow-1);
    }
    .topbar-title {
        font-size: 15px;
        font-weight: 700;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .topbar-breadcrumb {
        font-size: 12px;
        color: var(--stone);
        font-weight: 400;
    }
    .topbar-right {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .topbar-admin-pill {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        background: var(--surface);
        border: 1px solid var(--hairline);
        border-radius: var(--r-full);
        font-size: 12px;
        font-weight: 600;
        color: var(--charcoal);
    }
    .topbar-dot {
        width: 7px; height: 7px;
        background: var(--success);
        border-radius: 50%;
        animation: pulse-dot 2s infinite;
    }
    @keyframes pulse-dot {
        0%,100% { opacity:1; } 50% { opacity:.4; }
    }
    .topbar-time {
        font-size: 12px;
        color: var(--stone);
        font-weight: 500;
    }

    /* ─── Page body ──────────────────────────── */
    .page-body {
        padding: var(--sp-xxl);
        flex: 1;
        max-width: 1280px;
        width: 100%;
        margin: 0 auto;
    }

    /* ─── Section title ─────────────────────── */
    .section-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--ink);
        margin-bottom: var(--sp-md);
        display: flex;
        align-items: center;
        gap: 8px;
        letter-spacing: -0.3px;
    }
    .section-title .section-tag {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: var(--r-sm);
        background: var(--tint-lavender);
        color: var(--primary-deep);
        letter-spacing: .4px;
        text-transform: uppercase;
    }
    .section-divider {
        border: none;
        border-top: 1px solid var(--hairline);
        margin: var(--sp-xxl) 0;
    }

    /* ─── KPI Cards ──────────────────────────── */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: var(--sp-md);
        margin-bottom: var(--sp-xxl);
    }
    .kpi-card {
        background: var(--canvas);
        border-radius: var(--r-lg);
        padding: var(--sp-xl) var(--sp-xl) var(--sp-lg);
        border: 1px solid var(--hairline);
        box-shadow: var(--shadow-1);
        position: relative;
        overflow: hidden;
        transition: box-shadow .2s, transform .2s;
    }
    .kpi-card:hover {
        box-shadow: var(--shadow-2);
        transform: translateY(-2px);
    }
    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        border-radius: var(--r-lg) var(--r-lg) 0 0;
    }
    .kpi-card.tint-mint  { background: var(--tint-mint);    } .kpi-card.tint-mint::before  { background: var(--brand-green); }
    .kpi-card.tint-sky   { background: var(--tint-sky);     } .kpi-card.tint-sky::before   { background: var(--brand-teal); }
    .kpi-card.tint-lav   { background: var(--tint-lavender);} .kpi-card.tint-lav::before   { background: var(--primary); }
    .kpi-card.tint-peach { background: var(--tint-peach);   } .kpi-card.tint-peach::before { background: var(--brand-orange); }
    .kpi-card.tint-rose  { background: var(--tint-rose);    } .kpi-card.tint-rose::before  { background: var(--brand-pink); }
    .kpi-card.tint-yb    { background: var(--tint-yellow-bold); } .kpi-card.tint-yb::before { background: #b8860b; }
    .kpi-card.tint-cream { background: var(--tint-cream);   } .kpi-card.tint-cream::before { background: var(--charcoal); }

    .kpi-icon {
        width: 40px; height: 40px;
        border-radius: var(--r-md);
        display: flex; align-items: center; justify-content: center;
        font-size: 20px;
        margin-bottom: 14px;
        background: rgba(255,255,255,.6);
        box-shadow: var(--shadow-1);
    }
    .kpi-value {
        font-size: 32px;
        font-weight: 800;
        color: var(--ink-deep);
        line-height: 1.1;
        letter-spacing: -1px;
        margin-bottom: 4px;
    }
    .kpi-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--steel);
        letter-spacing: .2px;
    }
    .kpi-sub {
        font-size: 11px;
        color: var(--stone);
        margin-top: 6px;
    }
    .kpi-badge {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 10px;
        font-weight: 600;
        padding: 2px 6px;
        border-radius: var(--r-full);
        background: rgba(255,255,255,.55);
        color: var(--slate);
        margin-top: 6px;
    }

    /* ─── Chart Cards ────────────────────────── */
    .chart-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--sp-md);
        margin-bottom: var(--sp-md);
    }
    .chart-card {
        background: var(--canvas);
        border-radius: var(--r-lg);
        border: 1px solid var(--hairline);
        box-shadow: var(--shadow-1);
        padding: var(--sp-xl);
    }
    .chart-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: var(--sp-lg);
        padding-bottom: var(--sp-md);
        border-bottom: 1px solid var(--hairline);
    }
    .chart-card-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--ink);
    }
    .chart-card-sub {
        font-size: 11px;
        color: var(--stone);
        margin-top: 2px;
    }
    .chart-badge {
        font-size: 10px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: var(--r-full);
        background: var(--tint-lavender);
        color: var(--primary-deep);
    }
    .chart-wrap { position: relative; height: 240px; }
    .chart-wrap-tall { position: relative; height: 280px; }

    /* ─── VIP section ────────────────────────── */
    .vip-panel {
        background: var(--brand-navy);
        border-radius: var(--r-xl);
        padding: var(--sp-xxl);
        margin-bottom: var(--sp-md);
        position: relative;
        overflow: hidden;
    }
    .vip-panel::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(ellipse at 10% 90%, rgba(86,69,212,.35), transparent 50%),
            radial-gradient(ellipse at 90% 10%, rgba(122,63,242,.25), transparent 50%);
        pointer-events: none;
    }
    .vip-panel-title {
        font-size: 20px;
        font-weight: 700;
        color: #fff;
        margin-bottom: 4px;
        position: relative;
    }
    .vip-panel-sub {
        font-size: 13px;
        color: rgba(255,255,255,.5);
        margin-bottom: var(--sp-xl);
        position: relative;
    }

    /* VIP member cards grid */
    .vip-members-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: var(--sp-md);
        position: relative;
    }
    .vip-member-card {
        background: rgba(255,255,255,.06);
        border: 1px solid rgba(255,255,255,.1);
        border-radius: var(--r-lg);
        padding: var(--sp-lg);
        backdrop-filter: blur(8px);
        transition: background .2s, border-color .2s;
    }
    .vip-member-card:hover {
        background: rgba(255,255,255,.09);
        border-color: rgba(255,255,255,.18);
    }
    .vip-member-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: var(--sp-sm);
        padding-bottom: var(--sp-sm);
        border-bottom: 1px solid rgba(255,255,255,.08);
    }
    .vip-avatar {
        width: 36px; height: 36px;
        border-radius: var(--r-full);
        background: linear-gradient(135deg, var(--primary), var(--brand-purple));
        display: flex; align-items: center; justify-content: center;
        font-size: 14px;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
    }
    .vip-member-email {
        font-size: 13px;
        font-weight: 600;
        color: #fff;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        flex: 1;
    }
    .vip-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: var(--r-full);
        flex-shrink: 0;
    }
    .vip-status-badge.online {
        background: rgba(26,174,57,.2);
        color: #4ade80;
        border: 1px solid rgba(26,174,57,.3);
    }
    .vip-status-badge.offline {
        background: rgba(255,255,255,.08);
        color: rgba(255,255,255,.45);
        border: 1px solid rgba(255,255,255,.1);
    }
    .status-dot {
        width: 5px; height: 5px;
        border-radius: 50%;
        background: currentColor;
    }
    .status-dot.online { animation: pulse-dot 1.8s infinite; }

    .vip-stats-row {
        display: flex;
        gap: var(--sp-sm);
        margin-bottom: var(--sp-sm);
        flex-wrap: wrap;
    }
    .vip-stat-pill {
        font-size: 11px;
        color: rgba(255,255,255,.55);
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .vip-stat-pill strong { color: rgba(255,255,255,.85); font-weight: 600; }

    .heatmap-label {
        font-size: 10px;
        color: rgba(255,255,255,.4);
        margin-bottom: 5px;
        font-weight: 500;
        letter-spacing: .3px;
    }
    .heatmap-grid {
        display: grid;
        grid-template-columns: repeat(24, 1fr);
        gap: 2px;
    }
    .heatmap-cell {
        height: 14px;
        border-radius: 2px;
        background: rgba(255,255,255,.06);
        position: relative;
        cursor: default;
        transition: transform .1s;
    }
    .heatmap-cell:hover { transform: scaleY(1.3); }
    .heatmap-cell.h-low    { background: rgba(86,69,212,.35); }
    .heatmap-cell.h-mid    { background: rgba(86,69,212,.6); }
    .heatmap-cell.h-high   { background: rgba(86,69,212,.9); }
    .heatmap-cell.h-peak   { background: #5645d4; box-shadow: 0 0 6px rgba(86,69,212,.5); }
    .heatmap-hours {
        display: grid;
        grid-template-columns: repeat(24, 1fr);
        gap: 2px;
        margin-top: 2px;
    }
    .heatmap-hour-label {
        font-size: 7px;
        color: rgba(255,255,255,.25);
        text-align: center;
    }

    .dwell-list {
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin-top: var(--sp-sm);
    }
    .dwell-row {
        display: grid;
        grid-template-columns: 1fr 80px;
        align-items: center;
        gap: 8px;
        font-size: 11px;
    }
    .dwell-project {
        color: rgba(255,255,255,.65);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .dwell-bar-wrap {
        position: relative;
        height: 5px;
        background: rgba(255,255,255,.08);
        border-radius: 99px;
        overflow: hidden;
    }
    .dwell-bar-fill {
        height: 100%;
        border-radius: 99px;
        background: linear-gradient(90deg, var(--primary), var(--brand-purple));
        transition: width .6s cubic-bezier(.4,0,.2,1);
    }
    .dwell-count {
        font-size: 10px;
        color: rgba(255,255,255,.45);
        text-align: right;
    }
    .dwell-row-inner {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .vip-time-row {
        display: flex;
        gap: var(--sp-md);
        margin-top: var(--sp-sm);
    }
    .vip-time-item {
        display: flex;
        flex-direction: column;
        gap: 1px;
    }
    .vip-time-key {
        font-size: 9px;
        color: rgba(255,255,255,.35);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .5px;
    }
    .vip-time-val {
        font-size: 12px;
        font-weight: 600;
        color: rgba(255,255,255,.75);
    }
    .vip-time-val.online-val { color: #4ade80; }

    /* ─── Project table / UI elements ────────── */
    .data-card {
        background: var(--canvas);
        border-radius: var(--r-lg);
        border: 1px solid var(--hairline);
        box-shadow: var(--shadow-1);
        overflow: hidden;
        margin-bottom: var(--sp-md);
    }
    .data-card-header {
        padding: var(--sp-lg) var(--sp-xl);
        border-bottom: 1px solid var(--hairline);
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: var(--surface-soft);
    }
    .data-card-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--ink);
    }
    .data-card-sub {
        font-size: 11px;
        color: var(--stone);
        margin-top: 1px;
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .data-table th {
        padding: 10px 16px;
        text-align: left;
        font-size: 10px;
        font-weight: 600;
        color: var(--stone);
        text-transform: uppercase;
        letter-spacing: .6px;
        background: var(--surface-soft);
        border-bottom: 1px solid var(--hairline);
    }
    .data-table td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--hairline);
        color: var(--charcoal);
        vertical-align: middle;
    }
    .data-table tr:last-child td { border-bottom: none; }
    .data-table tr:hover td { background: var(--surface-soft); }

    .project-title-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .project-icon-box {
        width: 32px; height: 32px;
        border-radius: var(--r-sm);
        display: flex; align-items: center; justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }
    .project-name { font-weight: 600; color: var(--ink); font-size: 13px; }
    .project-meta { font-size: 11px; color: var(--stone); margin-top: 1px; }

    /* Popularity bar */
    .pop-bar-wrap {
        height: 6px;
        background: var(--hairline);
        border-radius: var(--r-full);
        overflow: hidden;
        min-width: 80px;
    }
    .pop-bar-fill {
        height: 100%;
        border-radius: inherit;
        transition: width .5s;
    }
    .pop-rank {
        font-size: 10px;
        font-weight: 700;
        width: 20px;
        height: 20px;
        border-radius: var(--r-full);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--surface);
        color: var(--steel);
    }
    .pop-rank.rank-1 { background: #fef3c7; color: #92400e; }
    .pop-rank.rank-2 { background: #f1f5f9; color: #334155; }
    .pop-rank.rank-3 { background: #fff7ed; color: #9a3412; }

    /* Badges */
    .badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 3px 8px;
        border-radius: var(--r-full);
        font-size: 10px;
        font-weight: 600;
    }
    .badge-pill.vip    { background: var(--tint-yellow-bold); color: #78350f; }
    .badge-pill.free   { background: var(--tint-mint); color: #14532d; }
    .badge-pill.active { background: #dcfce7; color: #166534; }
    .badge-pill.inactive { background: #fee2e2; color: #991b1b; }

    /* Quick actions */
    .quick-actions {
        display: flex;
        gap: var(--sp-sm);
        flex-wrap: wrap;
        margin-bottom: var(--sp-xxl);
    }
    .action-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 18px;
        border-radius: var(--r-md);
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        transition: all .18s;
        border: 1px solid transparent;
        cursor: pointer;
    }
    .action-btn-primary {
        background: var(--primary);
        color: #fff;
        border-color: var(--primary);
    }
    .action-btn-primary:hover {
        background: var(--primary-pressed);
        box-shadow: var(--shadow-2);
        transform: translateY(-1px);
    }
    .action-btn-secondary {
        background: var(--canvas);
        color: var(--charcoal);
        border-color: var(--hairline-strong);
    }
    .action-btn-secondary:hover {
        background: var(--surface);
        transform: translateY(-1px);
    }
    .action-btn-dark {
        background: var(--ink-deep);
        color: #fff;
    }
    .action-btn-dark:hover {
        background: var(--charcoal);
        transform: translateY(-1px);
    }

    /* ─── Empty state ────────────────────────── */
    .empty-state {
        padding: 40px;
        text-align: center;
        color: var(--stone);
        font-size: 13px;
    }
    .empty-state-icon { font-size: 32px; margin-bottom: 8px; }
    .empty-state-text { font-weight: 500; }

    /* ─── Page visits table ──────────────────── */
    .visit-bar-wrap {
        height: 8px;
        background: var(--hairline);
        border-radius: var(--r-full);
        overflow: hidden;
        flex: 1;
    }
    .visit-bar-fill {
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, var(--primary), var(--brand-purple));
    }
    .path-tag {
        display: inline-block;
        max-width: 280px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-family: 'Courier New', monospace;
        font-size: 11.5px;
        color: var(--link-blue);
        background: var(--tint-sky);
        padding: 2px 6px;
        border-radius: var(--r-xs);
    }

    /* ─── Forms & Controls ───────────────────── */
    .form-group {
        margin-bottom: var(--sp-md);
    }
    .form-label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--charcoal);
        margin-bottom: 6px;
    }
    .form-control {
        width: 100%;
        padding: 10px 14px;
        font-family: inherit;
        font-size: 13.5px;
        background: var(--surface-soft);
        border: 1px solid var(--hairline-strong);
        border-radius: var(--r-md);
        color: var(--ink);
        transition: border-color .15s, box-shadow .15s;
    }
    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(86,69,212,0.15);
        background: var(--canvas);
    }
    textarea.form-control {
        resize: vertical;
        min-height: 80px;
    }
    select.form-control {
        appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23787671' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 16px;
        padding-right: 36px;
    }

    /* ─── Buttons ────────────────────────────── */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 20px;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid transparent;
        border-radius: var(--r-md);
        cursor: pointer;
        transition: all .15s;
    }
    .btn-primary {
        background: var(--primary);
        color: #fff;
        border-color: var(--primary);
    }
    .btn-primary:hover {
        background: var(--primary-pressed);
        box-shadow: var(--shadow-1);
    }
    .btn-secondary {
        background: var(--surface);
        color: var(--charcoal);
        border-color: var(--hairline-strong);
    }
    .btn-secondary:hover {
        background: var(--hairline);
    }
    .btn-danger {
        background: var(--error);
        color: #fff;
        border-color: var(--error);
    }
    .btn-danger:hover {
        background: #c92a2a;
    }
    .btn-success {
        background: var(--success);
        color: #fff;
        border-color: var(--success);
    }
    .btn-success:hover {
        background: #15803d;
    }
    .btn-sm {
        padding: 6px 12px;
        font-size: 12px;
        border-radius: var(--r-sm);
    }

    /* ─── Alerts ─────────────────────────────── */
    .alert {
        padding: 12px 16px;
        border-radius: var(--r-lg);
        margin-bottom: var(--sp-lg);
        font-size: 13.5px;
        font-weight: 500;
        border: 1px solid transparent;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .alert-success {
        background: var(--tint-mint);
        color: #166534;
        border-color: rgba(26,174,57,.2);
    }
    .alert-danger {
        background: #fee2e2;
        color: #991b1b;
        border-color: rgba(224,49,49,.2);
    }

    /* ─── AI Settings Specifics ──────────────── */
    .ai-stat-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: var(--sp-md);
        margin-bottom: var(--sp-lg);
    }
    .ai-stat-card {
        background: var(--canvas);
        border: 1px solid var(--hairline);
        border-radius: var(--r-lg);
        padding: var(--sp-md);
        text-align: center;
        box-shadow: var(--shadow-1);
    }
    .ai-stat-card .num {
        font-size: 24px;
        font-weight: 800;
        color: var(--primary);
    }
    .ai-stat-card .lbl {
        font-size: 11px;
        color: var(--steel);
        margin-top: 4px;
        font-weight: 500;
    }
    .key-badge {
        display: inline-flex;
        background: var(--surface);
        border: 1px solid var(--hairline-strong);
        border-radius: var(--r-sm);
        padding: 3px 8px;
        font-size: 11px;
        font-family: monospace;
        margin-right: 6px;
        margin-bottom: 6px;
        color: var(--charcoal);
    }
    .key-badge.active {
        background: var(--tint-mint);
        border-color: rgba(26,174,57,0.3);
        color: #166534;
    }
    .model-option {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: var(--sp-md);
        border: 1.5px solid var(--hairline);
        border-radius: var(--r-md);
        margin-bottom: 8px;
        cursor: pointer;
        transition: all .2s;
    }
    .model-option:hover {
        border-color: var(--primary);
        background: var(--tint-lavender);
    }
    .model-option.selected {
        border-color: var(--primary);
        background: var(--tint-lavender);
    }
    .model-option input[type=radio] {
        margin-top: 4px;
    }
    .model-name {
        font-weight: 700;
        font-size: 13.5px;
        color: var(--ink);
    }
    .model-desc {
        font-size: 11.5px;
        color: var(--steel);
        margin-top: 2px;
    }
    .section-label {
        font-size: 11.5px;
        color: var(--steel);
        margin-bottom: var(--sp-sm);
    }

    /* ─── Traffic Page Specifics ─────────────── */
    .metric-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: var(--sp-md);
        margin-bottom: var(--sp-lg);
    }
    .traffic-chart-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(34px, 1fr));
        gap: 14px;
        align-items: end;
        min-height: 220px;
        padding-top: 10px;
    }
    .traffic-chart-column {
        display: grid;
        gap: 8px;
        align-items: end;
        text-align: center;
        color: var(--steel);
        font-size: 11px;
    }
    .traffic-chart-bar {
        min-height: 8px;
        border-radius: 8px 8px 3px 3px;
        background: linear-gradient(180deg, var(--brand-teal), var(--primary));
        box-shadow: 0 4px 12px rgba(86,69,212,0.15);
    }
    .traffic-chart-total {
        color: var(--ink);
        font-weight: 700;
        font-size: 12px;
    }
    .page-bars-list {
        display: grid;
        gap: 14px;
    }
    .page-bar-row {
        display: grid;
        grid-template-columns: minmax(120px, 1fr) minmax(140px, 2fr) 44px;
        gap: 12px;
        align-items: center;
        font-size: 13px;
    }
    .page-label {
        color: var(--ink);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .page-track {
        height: 10px;
        border-radius: 999px;
        background: var(--hairline);
        overflow: hidden;
    }
    .page-fill {
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, var(--brand-pink), var(--primary));
    }
    .page-count {
        text-align: right;
        font-weight: 700;
        color: var(--charcoal);
    }

    /* ─── Hamburger (mobile) ─────────────────── */
    .mobile-menu-btn {
        display: none;
        position: fixed;
        top: 12px; left: 12px;
        z-index: 300;
        width: 36px; height: 36px;
        background: var(--brand-navy);
        border: none;
        border-radius: var(--r-md);
        cursor: pointer;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 4px;
    }
    .mobile-menu-btn span {
        display: block;
        width: 16px; height: 2px;
        background: #fff;
        border-radius: 2px;
    }

    /* ─── Responsive ─────────────────────────── */
    @media (max-width: 1100px) {
        .kpi-grid { grid-template-columns: repeat(2, 1fr); }
        .metric-grid { grid-template-columns: repeat(2, 1fr); }
        .chart-grid-2 { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
        .sidebar { transform: translateX(-100%); }
        .sidebar.open { transform: translateX(0); }
        .main-content { margin-left: 0; }
        .mobile-menu-btn { display: flex; }
        .page-body { padding: var(--sp-lg); }
        .kpi-grid { grid-template-columns: repeat(2, 1fr); }
        .metric-grid { grid-template-columns: repeat(2, 1fr); }
        .vip-members-grid { grid-template-columns: 1fr; }
        .topbar { padding: 0 var(--sp-lg); }
    }
    @media (max-width: 480px) {
        .kpi-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
        .metric-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
        .page-body { padding: var(--sp-md); }
        .page-bar-row { grid-template-columns: 1fr; gap: 6px; }
        .page-count { text-align: left; }
    }
    </style>
</head>
<body>

<!-- ══ SIDEBAR ══════════════════════════════════════════════ -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">📘</div>
        <div>
            <div class="sidebar-logo-text">IKUZE JAPAN</div>
            <div class="sidebar-logo-sub">Admin Panel</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Overview</div>
        <a href="dashboard.php?tab=dashboard" class="sidebar-link <?= $tab === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>

        <div class="sidebar-section-label">Manage</div>
        <a href="dashboard.php?tab=projects" class="sidebar-link <?= $tab === 'projects' ? 'active' : '' ?>">
            <span class="nav-icon">📁</span> Project Soal
        </a>
        <a href="dashboard.php?tab=questions" class="sidebar-link <?= $tab === 'questions' ? 'active' : '' ?>">
            <span class="nav-icon">❓</span> Pertanyaan
        </a>
        <a href="dashboard.php?tab=vip" class="sidebar-link <?= $tab === 'vip' ? 'active' : '' ?>">
            <span class="nav-icon">👑</span> VIP Members
        </a>

        <div class="sidebar-section-label">Analytics</div>
        <a href="dashboard.php?tab=traffic" class="sidebar-link <?= $tab === 'traffic' ? 'active' : '' ?>">
            <span class="nav-icon">📈</span> Traffic
        </a>
        <a href="dashboard.php?tab=ai" class="sidebar-link <?= $tab === 'ai' ? 'active' : '' ?>">
            <span class="nav-icon">🤖</span> AI Settings
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php">
            <span style="font-size:14px;">🚪</span>
            Logout (<?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>)
        </a>
    </div>
</aside>

<!-- ══ MOBILE MENU BUTTON ═══════════════════════════════════ -->
<button class="mobile-menu-btn" id="mobileMenuBtn" onclick="toggleSidebar()">
    <span></span><span></span><span></span>
</button>

<!-- ══ MAIN CONTENT ═════════════════════════════════════════ -->
<div class="main-content">

    <!-- Topbar -->
    <header class="topbar">
        <div>
            <div class="topbar-title">
                <?php if ($tab === 'dashboard'): ?>
                    📊 Dashboard
                    <span class="topbar-breadcrumb">/ Admin / Overview</span>
                <?php elseif ($tab === 'projects'): ?>
                    📁 Project Soal
                    <span class="topbar-breadcrumb">/ Admin / Projects</span>
                <?php elseif ($tab === 'questions'): ?>
                    ❓ Kelola Soal
                    <span class="topbar-breadcrumb">/ Admin / Questions</span>
                <?php elseif ($tab === 'vip'): ?>
                    👑 VIP Members
                    <span class="topbar-breadcrumb">/ Admin / VIP</span>
                <?php elseif ($tab === 'traffic'): ?>
                    📈 Traffic Analytics
                    <span class="topbar-breadcrumb">/ Admin / Traffic</span>
                <?php elseif ($tab === 'ai'): ?>
                    🤖 AI Settings
                    <span class="topbar-breadcrumb">/ Admin / AI Settings</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-time" id="clockDisplay"></div>
            <div class="topbar-admin-pill">
                <div class="topbar-dot"></div>
                <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
            </div>
        </div>
    </header>

    <!-- Page Body -->
    <main class="page-body">

        <?php if ($flashMsg): ?>
            <div class="alert alert-<?= $flashType === 'danger' ? 'danger' : 'success' ?>">
                <?= htmlspecialchars($flashMsg) ?>
            </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════
             TAB 1: DASHBOARD
             ═══════════════════════════════════════════════════════ -->
        <?php if ($tab === 'dashboard'): ?>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="dashboard.php?tab=projects&action=add" class="action-btn action-btn-primary">
                    ➕ Buat Project
                </a>
                <a href="dashboard.php?tab=vip" class="action-btn action-btn-secondary">
                    👑 Kelola VIP
                </a>
                <a href="dashboard.php?tab=questions" class="action-btn action-btn-secondary">
                    ❓ Kelola Soal
                </a>
                <a href="../index.php" target="_blank" class="action-btn action-btn-dark">
                    🌐 Lihat Situs
                </a>
            </div>

            <!-- KPI Grid -->
            <div class="kpi-grid">
                <div class="kpi-card tint-mint">
                    <div class="kpi-icon">📁</div>
                    <div class="kpi-value"><?= $totalProjects ?></div>
                    <div class="kpi-label">Total Project</div>
                    <div class="kpi-badge">✅ <?= $activeProjects ?> Aktif</div>
                </div>
                <div class="kpi-card tint-sky">
                    <div class="kpi-icon">❓</div>
                    <div class="kpi-value"><?= $totalQuestions ?></div>
                    <div class="kpi-label">Total Soal</div>
                    <div class="kpi-badge">📚 Semua project</div>
                </div>
                <div class="kpi-card tint-lav">
                    <div class="kpi-icon">👑</div>
                    <div class="kpi-value"><?= $vipMembersCount ?></div>
                    <div class="kpi-label">VIP Member Aktif</div>
                    <div class="kpi-badge">🔐 Premium</div>
                </div>
                <div class="kpi-card tint-peach">
                    <div class="kpi-icon">📈</div>
                    <div class="kpi-value"><?= $todayVisits ?></div>
                    <div class="kpi-label">Visit Hari Ini</div>
                    <div class="kpi-badge">🌐 <?= $totalVisits ?> total</div>
                </div>
                <div class="kpi-card tint-rose">
                    <div class="kpi-icon">👥</div>
                    <div class="kpi-value"><?= $uniqueVisitors ?></div>
                    <div class="kpi-label">Visitor Unik</div>
                    <div class="kpi-badge">📊 All-time</div>
                </div>
                <div class="kpi-card tint-yb">
                    <div class="kpi-icon">🏆</div>
                    <div class="kpi-value"><?= $totalProjects > 0 ? round($totalVisits / max(1,$totalProjects)) : 0 ?></div>
                    <div class="kpi-label">Rata-rata Visit/Project</div>
                    <div class="kpi-badge">📉 Avg</div>
                </div>
                <div class="kpi-card tint-cream" style="grid-column: span 2;">
                    <div style="display:flex; align-items:center; gap:16px;">
                        <div class="kpi-icon" style="width:52px;height:52px;font-size:24px;">🎯</div>
                        <div>
                            <div class="kpi-value" style="font-size:24px;"><?= $activeProjects ?> / <?= $totalProjects ?></div>
                            <div class="kpi-label">Project Aktif dari Total</div>
                            <div class="kpi-sub">
                                <div style="margin-top:6px; height:6px; background:var(--hairline); border-radius:99px; overflow:hidden; width:200px;">
                                    <div style="height:100%; border-radius:99px; background:var(--primary); width:<?= $totalProjects > 0 ? round($activeProjects/$totalProjects*100) : 0 ?>%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="section-divider">

            <!-- Charts -->
            <div class="section-title">
                📊 Analytics & Charts
                <span class="section-tag">7 Hari Terakhir</span>
            </div>

            <div class="chart-grid-2">
                <!-- Traffic Line Chart -->
                <div class="chart-card">
                    <div class="chart-card-header">
                        <div>
                            <div class="chart-card-title">Traffic Harian</div>
                            <div class="chart-card-sub">Total kunjungan 7 hari terakhir</div>
                        </div>
                        <span class="chart-badge">7 Hari</span>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="trafficChart"></canvas>
                    </div>
                </div>

                <!-- Project Popularity Chart -->
                <div class="chart-card">
                    <div class="chart-card-header">
                        <div>
                            <div class="chart-card-title">Popularitas Project</div>
                            <div class="chart-card-sub">Jumlah visit per project</div>
                        </div>
                        <span class="chart-badge">All Time</span>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="projectChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Donut + Popular Pages -->
            <div class="chart-grid-2">
                <div class="chart-card">
                    <div class="chart-card-header">
                        <div>
                            <div class="chart-card-title">Distribusi Project</div>
                            <div class="chart-card-sub">Proporsi kunjungan per project (donut)</div>
                        </div>
                        <span class="chart-badge">Donut</span>
                    </div>
                    <div class="chart-wrap-tall" style="display:flex;align-items:center;justify-content:center;">
                        <canvas id="donutChart" style="max-height:260px;max-width:260px;"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="chart-card-header">
                        <div>
                            <div class="chart-card-title">Halaman Terpopuler</div>
                            <div class="chart-card-sub">Top 8 halaman berdasarkan kunjungan</div>
                        </div>
                        <span class="chart-badge">Top 8</span>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php foreach ($popularPages as $idx => $pg):
                            $pct = max(6, round((int)$pg['total'] / $maxPage * 100));
                            $rankClass = $idx < 3 ? 'rank-'.($idx+1) : '';
                        ?>
                        <div style="display:grid; grid-template-columns: 24px 1fr 70px 40px; align-items:center; gap:10px;">
                            <span class="pop-rank <?= $rankClass ?>"><?= $idx+1 ?></span>
                            <span class="path-tag" title="<?= htmlspecialchars($pg['page_path']) ?>"><?= htmlspecialchars($pg['page_path']) ?></span>
                            <div class="pop-bar-wrap">
                                <div class="pop-bar-fill" style="width:<?= $pct ?>%; background: <?= $idx === 0 ? 'var(--primary)' : ($idx === 1 ? 'var(--brand-teal)' : 'var(--hairline-strong)') ?>;"></div>
                            </div>
                            <span style="font-size:12px; font-weight:700; color:var(--charcoal); text-align:right;"><?= (int)$pg['total'] ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($popularPages)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📭</div>
                            <div class="empty-state-text">Belum ada data kunjungan.</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <hr class="section-divider">

            <!-- VIP Activity Monitor -->
            <div class="section-title">
                👑 VIP Activity Monitor
                <span class="section-tag">Real-time</span>
            </div>

            <div class="vip-panel">
                <div class="vip-panel-title">Aktivitas Member VIP</div>
                <div class="vip-panel-sub">Pantau jam aktif, halaman yang dikunjungi, dan durasi tiap member VIP — 7 hari terakhir.</div>

                <?php if (empty($vipMembers)): ?>
                <div style="text-align:center; padding:40px; color:rgba(255,255,255,.4); font-size:13px;">
                    <div style="font-size:36px; margin-bottom:8px;">👤</div>
                    Belum ada VIP member terdaftar.
                </div>
                <?php else: ?>
                <div class="vip-members-grid">
                    <?php foreach ($vipMembers as $m):
                        $memberId    = (int)$m['id'];
                        $emailShort  = substr($m['email'], 0, 1);
                        $lastSeen    = $m['last_seen'] ?? $m['last_login_at'];
                        $isOnline    = false;
                        if ($lastSeen) {
                            $diff = time() - strtotime($lastSeen);
                            $isOnline = $diff < 900; // online jika aktif < 15 menit
                        }

                        $lastSeenFmt = '—';
                        $lastOnlineFmt = '—';
                        $offlineSinceFmt = '—';
                        if ($lastSeen) {
                            $lastSeenFmt = date('d M Y, H:i', strtotime($lastSeen));
                            $lastOnlineFmt = date('H:i', strtotime($lastSeen));
                            if (!$isOnline) {
                                $offlineSinceFmt = date('H:i', strtotime($lastSeen));
                            }
                        }

                        $hourData = $vipHourly[$memberId] ?? [];
                        $maxHour  = max(1, ...array_values($hourData ?: [1]));

                        $dwellData   = $vipPageDwell[$memberId] ?? [];
                        $maxDwell    = max(1, ...array_map(fn($d) => (int)$d['visit_count'], $dwellData ?: [['visit_count'=>1]]));
                    ?>
                    <div class="vip-member-card">
                        <div class="vip-member-header">
                            <div class="vip-avatar"><?= strtoupper($emailShort) ?></div>
                            <div class="vip-member-email"><?= htmlspecialchars($m['email']) ?></div>
                            <div class="vip-status-badge <?= $isOnline ? 'online' : 'offline' ?>">
                                <span class="status-dot <?= $isOnline ? 'online' : '' ?>"></span>
                                <?= $isOnline ? 'Online' : 'Offline' ?>
                            </div>
                        </div>

                        <div class="vip-stats-row">
                            <div class="vip-stat-pill">🔢 <strong><?= (int)$m['total_visits'] ?></strong> visit</div>
                            <div class="vip-stat-pill">📅 Bergabung <?= date('d M Y', strtotime($m['created_at'])) ?></div>
                        </div>

                        <div class="vip-time-row">
                            <div class="vip-time-item">
                                <div class="vip-time-key">Terakhir Online</div>
                                <div class="vip-time-val <?= $isOnline ? 'online-val' : '' ?>"><?= $lastOnlineFmt ?></div>
                            </div>
                            <?php if (!$isOnline && $offlineSinceFmt !== '—'): ?>
                            <div class="vip-time-item">
                                <div class="vip-time-key">Offline Sejak</div>
                                <div class="vip-time-val"><?= $offlineSinceFmt ?></div>
                            </div>
                            <?php endif; ?>
                            <div class="vip-time-item">
                                <div class="vip-time-key">Tgl. Login Terakhir</div>
                                <div class="vip-time-val" style="font-size:10px;"><?= $m['last_login_at'] ? date('d M Y', strtotime($m['last_login_at'])) : '—' ?></div>
                            </div>
                        </div>

                        <!-- Heatmap -->
                        <div style="margin-top: 14px;">
                            <div class="heatmap-label">📊 Jam Aktif (00:00 – 23:00) — 7 hari terakhir</div>
                            <div class="heatmap-grid">
                                <?php for ($h = 0; $h < 24; $h++):
                                    $hits = $hourData[$h] ?? 0;
                                    $ratio = $hits / $maxHour;
                                    $cls = 'heatmap-cell';
                                    if ($hits > 0) {
                                        if ($ratio < 0.25)      $cls .= ' h-low';
                                        elseif ($ratio < 0.5)   $cls .= ' h-mid';
                                        elseif ($ratio < 0.85)  $cls .= ' h-high';
                                        else                     $cls .= ' h-peak';
                                    }
                                ?>
                                <div class="<?= $cls ?>" title="Jam <?= sprintf('%02d',$h) ?>:00 — <?= $hits ?> hit"></div>
                                <?php endfor; ?>
                            </div>
                            <div class="heatmap-hours">
                                <?php for ($h = 0; $h < 24; $h++): ?>
                                <div class="heatmap-hour-label"><?= $h % 3 === 0 ? sprintf('%02d',$h) : '' ?></div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <!-- Dwell time -->
                        <?php if (!empty($dwellData)): ?>
                        <div style="margin-top:14px;">
                            <div class="heatmap-label">📖 Waktu di Project (visit count)</div>
                            <div class="dwell-list">
                                <?php foreach ($dwellData as $dw):
                                    $dwPct = round((int)$dw['visit_count'] / $maxDwell * 100);
                                ?>
                                <div class="dwell-row">
                                    <div class="dwell-row-inner">
                                        <span class="dwell-project"><?= htmlspecialchars($dw['project_title']) ?></span>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:6px;">
                                        <div class="dwell-bar-wrap" style="flex:1;">
                                            <div class="dwell-bar-fill" style="width:<?= $dwPct ?>%;"></div>
                                        </div>
                                        <span class="dwell-count"><?= (int)$dw['visit_count'] ?>×</span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div style="margin-top:12px; font-size:11px; color:rgba(255,255,255,.3); font-style:italic;">
                            Belum ada data kunjungan project.
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <hr class="section-divider">

            <!-- Popular projects table -->
            <div class="section-title">
                📁 Project — Popularitas & Detail
                <span class="section-tag">All Time</span>
            </div>

            <div class="data-card">
                <div class="data-card-header">
                    <div>
                        <div class="data-card-title">Semua Project</div>
                        <div class="data-card-sub">Diurutkan dari project paling populer</div>
                    </div>
                    <a href="dashboard.php?tab=projects&action=add" class="btn btn-primary btn-sm">
                        ➕ Tambah Project
                    </a>
                </div>
                <?php if (empty($projectVisitDetails)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <div class="empty-state-text">Belum ada project.</div>
                </div>
                <?php else:
                    $maxVisitAll = max(1, ...array_map(fn($p) => (int)$p['visit_count'], $projectVisitDetails));
                    $tintIcons = ['🟢','🔵','🟣','🟠','🔴','🟡','⚪','🟤'];
                    $tintBgs   = ['var(--tint-mint)','var(--tint-sky)','var(--tint-lavender)','var(--tint-peach)','var(--tint-rose)','var(--tint-yellow)','var(--tint-cream)','var(--tint-yellow-bold)'];
                ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Project</th>
                            <th>Akses</th>
                            <th>Status</th>
                            <th>Popularitas</th>
                            <th>Visit</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($projectVisitDetails as $idx => $pv):
                        $visitPct = round((int)$pv['visit_count'] / $maxVisitAll * 100);
                        $isPopular = $visitPct >= 60;
                        $barColor  = $isPopular ? 'var(--primary)' : 'var(--hairline-strong)';
                    ?>
                    <tr>
                        <td>
                            <span class="pop-rank <?= $idx === 0 ? 'rank-1' : ($idx === 1 ? 'rank-2' : ($idx === 2 ? 'rank-3' : '')) ?>">
                                <?= $idx + 1 ?>
                            </span>
                        </td>
                        <td>
                            <div class="project-title-cell">
                                <div class="project-icon-box" style="background:<?= $tintBgs[$idx % count($tintBgs)] ?>;">
                                    <?= $tintIcons[$idx % count($tintIcons)] ?>
                                </div>
                                <div>
                                    <div class="project-name"><?= htmlspecialchars($pv['title']) ?></div>
                                    <div class="project-meta">ID: <?= $pv['id'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge-pill <?= ($pv['access_type'] ?? 'free') === 'vip' ? 'vip' : 'free' ?>">
                                <?= ($pv['access_type'] ?? 'free') === 'vip' ? '👑 VIP' : '🆓 Gratis' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge-pill <?= $pv['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $pv['is_active'] ? '✅ Aktif' : '⛔ Nonaktif' ?>
                            </span>
                        </td>
                        <td style="min-width:140px;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <div class="pop-bar-wrap" style="flex:1;">
                                    <div class="pop-bar-fill" style="width:<?= $visitPct ?>%; background:<?= $barColor ?>;"></div>
                                </div>
                                <?php if ($isPopular): ?>
                                <span style="font-size:9px; font-weight:700; color:var(--primary); white-space:nowrap;">🔥 Populer</span>
                                <?php else: ?>
                                <span style="font-size:9px; color:var(--stone); white-space:nowrap;">Low</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="font-weight:700; color:var(--ink);"><?= (int)$pv['visit_count'] ?></td>
                        <td>
                            <div style="display:flex; gap:6px;">
                                <a href="dashboard.php?tab=projects&action=edit&id=<?= $pv['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 4px 8px;">Edit</a>
                                <a href="dashboard.php?tab=questions&project_id=<?= $pv['id'] ?>" class="btn btn-primary btn-sm" style="padding: 4px 8px; background:var(--brand-teal); border-color:var(--brand-teal);">Soal</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

        <!-- ═══════════════════════════════════════════════════════
             TAB 2: PROJECTS CRUD
             ═══════════════════════════════════════════════════════ -->
        <?php elseif ($tab === 'projects'): ?>

            <?php if ($action === 'add' || $action === 'edit'): ?>
                <div class="card data-card" style="padding: var(--sp-xl);">
                    <div class="card-header" style="padding: 0 0 var(--sp-md) 0; margin-bottom: var(--sp-lg); border-bottom: 1px solid var(--hairline); background:none; display:flex; justify-content:space-between; align-items:center;">
                        <div class="data-card-title" style="font-size:16px;"><?= $editProject ? '✍️ Edit' : '➕ Tambah' ?> Project</div>
                        <a href="dashboard.php?tab=projects" class="btn btn-secondary btn-sm">Kembali</a>
                    </div>
                    
                    <form method="POST" action="dashboard.php?tab=projects&action=save">
                        <input type="hidden" name="id" value="<?= $editProject['id'] ?? '' ?>">
                        
                        <div class="form-group">
                            <label class="form-label">Nama Project *</label>
                            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editProject['title'] ?? '') ?>" required placeholder="Masukkan nama project...">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="description" class="form-control" placeholder="Tulis deskripsi project di sini..."><?= htmlspecialchars($editProject['description'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Mode Akses</label>
                            <select name="access_type" class="form-control">
                                <option value="free" <?= ($editProject['access_type'] ?? 'free') === 'free' ? 'selected' : '' ?>>Gratis / Free</option>
                                <option value="vip" <?= ($editProject['access_type'] ?? 'free') === 'vip' ? 'selected' : '' ?>>👑 VIP / Premium</option>
                            </select>
                        </div>
                        
                        <div class="form-group" style="display:flex; align-items:center; gap:8px; margin-top: 18px;">
                            <input type="checkbox" name="is_active" id="is_active" value="1" <?= ($editProject['is_active'] ?? 1) ? 'checked' : '' ?> style="width:16px; height:16px; cursor:pointer;">
                            <label for="is_active" style="margin:0; cursor:pointer; font-weight:600; font-size:13px; color:var(--charcoal);">Project ini Aktif (Bisa diakses user)</label>
                        </div>
                        
                        <div style="margin-top: 24px; display:flex; gap:10px;">
                            <button type="submit" class="btn btn-primary">💾 Simpan Project</button>
                            <a href="dashboard.php?tab=projects" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="data-card">
                    <div class="data-card-header">
                        <div>
                            <div class="data-card-title">Daftar Project Soal</div>
                            <div class="data-card-sub">Semua kumpulan quiz yang terdaftar di website</div>
                        </div>
                        <a href="dashboard.php?tab=projects&action=add" class="btn btn-primary btn-sm">➕ Tambah Project</a>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Project</th>
                                    <th>Deskripsi</th>
                                    <th>Akses</th>
                                    <th>Status</th>
                                    <th>Total Soal</th>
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
                                        <span class="badge-pill <?= ($p['access_type'] ?? 'free') === 'vip' ? 'vip' : 'free' ?>">
                                            <?= ($p['access_type'] ?? 'free') === 'vip' ? '👑 VIP' : '🆓 Gratis' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-pill <?= $p['is_active'] ? 'active' : 'inactive' ?>">
                                            <?= $p['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td><strong><?= $qCount->fetchColumn() ?></strong> soal</td>
                                    <td>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            <a href="dashboard.php?tab=questions&project_id=<?= $p['id'] ?>" class="btn btn-sm btn-success" style="padding:4px 8px;">Soal</a>
                                            <a href="dashboard.php?tab=projects&action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-secondary" style="padding:4px 8px;">Edit</a>
                                            <a href="dashboard.php?tab=projects&action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" style="padding:4px 8px;" onclick="return confirm('Yakin hapus project ini?')">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($projects)): ?>
                                    <tr><td colspan="7" style="text-align:center; color:var(--stone); padding:32px;">Belum ada project.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════
             TAB 3: QUESTIONS CRUD
             ═══════════════════════════════════════════════════════ -->
        <?php elseif ($tab === 'questions'): ?>

            <?php if (!$projectId): ?>
                <!-- List projects to select from -->
                <div class="card data-card">
                    <div class="data-card-header">
                        <div>
                            <div class="data-card-title">Pilih Project Terlebih Dahulu</div>
                            <div class="data-card-sub">Pilih salah satu project di bawah untuk mengelola soal quiznya</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Project</th>
                                    <th>Akses</th>
                                    <th>Status</th>
                                    <th>Jumlah Soal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $p): 
                                    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE project_id = ?");
                                    $stmtCount->execute([$p['id']]);
                                    $qCount = $stmtCount->fetchColumn();
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($p['title']) ?></strong>
                                        <div style="font-size:11px; color:var(--stone); margin-top:2px;"><?= htmlspecialchars($p['description'] ?: '-') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge-pill <?= ($p['access_type'] ?? 'free') === 'vip' ? 'vip' : 'free' ?>">
                                            <?= ($p['access_type'] ?? 'free') === 'vip' ? '👑 VIP' : '🆓 Gratis' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-pill <?= $p['is_active'] ? 'active' : 'inactive' ?>">
                                            <?= $p['is_active'] ? '✅ Aktif' : '⛔ Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td><strong><?= $qCount ?></strong> soal</td>
                                    <td>
                                        <a href="dashboard.php?tab=questions&project_id=<?= $p['id'] ?>" class="btn btn-primary btn-sm">
                                            🔑 Kelola Soal
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($projects)): ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; color:var(--stone); padding:32px;">Belum ada project terdaftar. Buat project baru terlebih dahulu.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <!-- We have selected a project! -->
                <div style="margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <a href="dashboard.php?tab=questions" class="btn btn-secondary btn-sm">← Kembali ke Daftar Project</a>
                    <h3 style="color:var(--ink); font-weight:700; margin:0;">Project: <span style="color:var(--primary);"><?= htmlspecialchars($project['title']) ?></span></h3>
                </div>

                <?php if ($action === 'add' || $action === 'edit'): ?>
                    <div class="card data-card" style="padding: var(--sp-xl);">
                        <div class="card-header" style="padding: 0 0 var(--sp-md) 0; margin-bottom: var(--sp-lg); border-bottom: 1px solid var(--hairline); background:none; display:flex; justify-content:space-between; align-items:center;">
                            <div class="data-card-title" style="font-size:16px;"><?= $editQuestion ? '✍️ Edit' : '➕ Tambah' ?> Soal</div>
                            <a href="dashboard.php?tab=questions&project_id=<?= $projectId ?>" class="btn btn-secondary btn-sm">Batal</a>
                        </div>
                        
                        <form method="POST" action="dashboard.php?tab=questions&project_id=<?= $projectId ?>&action=save" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?= $editQuestion['id'] ?? '' ?>">
                            
                            <div class="form-group">
                                <label class="form-label">Tipe Soal</label>
                                <select name="question_type" id="question_type" class="form-control" onchange="toggleMedia()">
                                    <option value="text" <?= ($editQuestion['question_type'] ?? 'text') === 'text' ? 'selected' : '' ?>>Teks Biasa</option>
                                    <option value="image" <?= ($editQuestion['question_type'] ?? '') === 'image' ? 'selected' : '' ?>>Bergambar</option>
                                    <option value="audio" <?= ($editQuestion['question_type'] ?? '') === 'audio' ? 'selected' : '' ?>>Audio / Suara (Mendengarkan)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Pertanyaan *</label>
                                <textarea name="question_text" class="form-control" required placeholder="Tulis pertanyaan quiz di sini..."><?= htmlspecialchars($editQuestion['question_text'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group" id="media_box">
                                <label class="form-label" id="media_label">Media File</label>
                                <input type="file" name="media_file" id="media_file" class="form-control">
                                <small style="color:var(--steel); display:block; margin-top:4px;">
                                    <?php if ($hasExistingFile): ?>
                                        Biarkan kosong jika tidak ingin mengganti file yang ada.
                                    <?php else: ?>
                                        Format wajib diisi jika memilih tipe soal Gambar atau Audio.
                                    <?php endif; ?>
                                </small>
                                <?php if ($hasExistingFile): ?>
                                    <div style="margin-top:10px; padding:10px; background:var(--surface); border-radius:var(--r-md); font-size:12px; border:1px dashed var(--hairline-strong);">
                                        📁 File saat ini: <strong style="color:var(--primary);"><?= htmlspecialchars($editQuestion['media_file']) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:12px; margin-top:18px;">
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

                            <div style="margin-top: 24px; display:flex; gap:10px;">
                                <button type="submit" class="btn btn-primary">💾 Simpan Soal</button>
                                <a href="dashboard.php?tab=questions&project_id=<?= $projectId ?>" class="btn btn-secondary">Batal</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="data-card">
                        <div class="data-card-header">
                            <div>
                                <div class="data-card-title">Kumpulan Soal Quiz</div>
                                <div class="data-card-sub">Kelola semua pertanyaan untuk project ini</div>
                            </div>
                            <a href="dashboard.php?tab=questions&project_id=<?= $projectId ?>&action=add" class="btn btn-primary btn-sm">➕ Tambah Soal</a>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th style="width:60px;">No</th>
                                        <th style="width:120px;">Tipe</th>
                                        <th>Pertanyaan</th>
                                        <th style="width:120px;">Jawaban Benar</th>
                                        <th style="width:160px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($questions as $i => $q): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td>
                                            <?php if ($q['question_type'] === 'image'): ?>
                                                <span class="badge-pill" style="background:#dbeafe; color:#1e40af;">🖼️ Gambar</span>
                                            <?php elseif ($q['question_type'] === 'audio'): ?>
                                                <span class="badge-pill" style="background:#fef3c7; color:#92400e;">🎵 Audio</span>
                                            <?php else: ?>
                                                <span class="badge-pill" style="background:#f3f4f6; color:#374151;">📝 Teks</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong style="color:var(--ink);"><?= htmlspecialchars(mb_strimwidth($q['question_text'], 0, 70, '...')) ?></strong>
                                            <?php if ($q['media_file']): ?>
                                                <div style="font-size:11px; color:var(--steel); margin-top:2px;">📎 File: <?= htmlspecialchars($q['media_file']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge-pill active" style="font-weight:700; font-size:12px;"><?= $q['correct_answer'] ?></span></td>
                                        <td>
                                            <div style="display:flex; gap:6px;">
                                                <a href="dashboard.php?tab=questions&project_id=<?= $projectId ?>&action=edit&id=<?= $q['id'] ?>" class="btn btn-sm btn-secondary" style="padding:4px 8px;">Edit</a>
                                                <a href="dashboard.php?tab=questions&project_id=<?= $projectId ?>&action=delete&id=<?= $q['id'] ?>" class="btn btn-sm btn-danger" style="padding:4px 8px;" onclick="return confirm('Hapus soal ini?')">Hapus</a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($questions)): ?>
                                        <tr><td colspan="5" style="text-align:center; color:var(--stone); padding:32px;">Belum ada soal pada project ini.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════
             TAB 4: VIP MEMBERS
             ═══════════════════════════════════════════════════════ -->
        <?php elseif ($tab === 'vip'): ?>

            <div class="card data-card" style="padding: var(--sp-xl);">
                <div class="card-header" style="padding: 0 0 var(--sp-md) 0; margin-bottom: var(--sp-lg); border-bottom: 1px solid var(--hairline); background:none;">
                    <div class="data-card-title" style="font-size:16px;">🔑 Tambah / Aktifkan VIP Member</div>
                </div>
                <form method="POST" action="dashboard.php?tab=vip&action=save">
                    <div class="form-group">
                        <label class="form-label">Alamat Email Member VIP</label>
                        <input type="email" name="email" class="form-control" required placeholder="name@email.com">
                    </div>
                    <div class="form-group" style="display:flex; align-items:center; gap:8px; margin-top: 14px;">
                        <input type="checkbox" name="is_active" id="vip_is_active" value="1" checked style="width:16px; height:16px; cursor:pointer;">
                        <label for="vip_is_active" style="margin:0; cursor:pointer; font-weight:600; font-size:13px; color:var(--charcoal);">Langsung Aktifkan VIP</label>
                    </div>
                    <button class="btn btn-primary" type="submit" style="margin-top:10px;">💾 Simpan VIP Member</button>
                </form>
            </div>

            <div class="data-card">
                <div class="data-card-header">
                    <div>
                        <div class="data-card-title">Daftar Member VIP Aktif</div>
                        <div class="data-card-sub">Kelola akses akun berbayar website</div>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Email VIP</th>
                                <th>Status Akses</th>
                                <th>Terakhir Login</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $m): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($m['email']) ?></strong></td>
                                    <td>
                                        <span class="badge-pill <?= (int)$m['is_active'] ? 'active' : 'inactive' ?>">
                                            <?= (int)$m['is_active'] ? '✅ Aktif' : '⛔ Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($m['last_login_at'] ?: 'Belum pernah login') ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-danger" style="padding:4px 8px;" href="dashboard.php?tab=vip&action=delete&id=<?= $m['id'] ?>" onclick="return confirm('Hapus member VIP ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($members)): ?>
                                <tr><td colspan="4" style="text-align:center; color:var(--stone); padding:32px;">Belum ada member VIP terdaftar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <!-- ═══════════════════════════════════════════════════════
             TAB 5: TRAFFIC STATS
             ═══════════════════════════════════════════════════════ -->
        <?php elseif ($tab === 'traffic'): ?>

            <!-- Metric Cards -->
            <div class="metric-grid">
                <div class="kpi-card tint-sky"><div class="kpi-value" style="color:var(--primary);"><?= $trafficTotalVisits ?></div><div class="kpi-label">Total Visits</div></div>
                <div class="kpi-card tint-mint"><div class="kpi-value" style="color:var(--brand-green);"><?= $trafficUniqueVisitors ?></div><div class="kpi-label">Unique Visitors</div></div>
                <div class="kpi-card tint-lav"><div class="kpi-value" style="color:var(--brand-purple);"><?= $trafficVipMembers ?></div><div class="kpi-label">Active VIP Members</div></div>
                <div class="kpi-card tint-peach"><div class="kpi-value" style="color:var(--brand-orange);"><?= $trafficTodayVisits ?></div><div class="kpi-label">Visits Today</div></div>
            </div>

            <!-- CSS Bar Chart (Traffic 7 Days) -->
            <div class="card data-card" style="padding: var(--sp-xl);">
                <div class="card-header" style="padding: 0 0 var(--sp-md) 0; margin-bottom: var(--sp-lg); border-bottom: 1px solid var(--hairline); background:none;">
                    <div class="data-card-title">Kunjungan Harian (7 Hari Terakhir)</div>
                </div>
                <div class="traffic-chart-grid">
                    <?php foreach ($trafficDailyChart as $day): 
                        $height = max(8, (int) round(($day['total'] / $trafficMaxDaily) * 180));
                    ?>
                    <div class="traffic-chart-column">
                        <div class="traffic-chart-total"><?= $day['total'] ?></div>
                        <div class="traffic-chart-bar" style="height:<?= $height ?>px;"></div>
                        <div style="font-weight:600;"><?= htmlspecialchars($day['label']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Page paths lists -->
            <div class="card data-card" style="padding: var(--sp-xl);">
                <div class="card-header" style="padding: 0 0 var(--sp-md) 0; margin-bottom: var(--sp-lg); border-bottom: 1px solid var(--hairline); background:none;">
                    <div class="data-card-title">Halaman Terpopuler (Page Path Traffic)</div>
                </div>
                <div class="page-bars-list">
                    <?php foreach ($trafficPopularPages as $row): 
                        $width = max(6, (int) round(((int)$row['total'] / $trafficMaxPopular) * 100));
                    ?>
                    <div class="page-bar-row">
                        <div class="page-label" title="<?= htmlspecialchars($row['page_path']) ?>">
                            <span class="path-tag" style="max-width:100%;"><?= htmlspecialchars($row['page_path']) ?></span>
                        </div>
                        <div class="page-track">
                            <div class="page-fill" style="width:<?= $width ?>%;"></div>
                        </div>
                        <div class="page-count"><?= (int)$row['total'] ?> visit</div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($trafficPopularPages)): ?>
                        <div style="text-align:center; color:var(--stone); padding:24px;">Belum ada data traffic kunjungan.</div>
                    <?php endif; ?>
                </div>
            </div>

        <!-- ═══════════════════════════════════════════════════════
             TAB 6: AI SETTINGS
             ═══════════════════════════════════════════════════════ -->
        <?php elseif ($tab === 'ai'): ?>

            <!-- AI Stats Grid -->
            <div class="ai-stat-grid">
                <div class="ai-stat-card">
                    <div class="num"><?= $keyCount ?></div>
                    <div class="lbl">API Keys Tersimpan</div>
                </div>
                <div class="ai-stat-card">
                    <div class="num" style="font-size:18px; line-height:36px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($storedModel ?: '-') ?></div>
                    <div class="lbl">Model Aktif</div>
                </div>
                <div class="ai-stat-card">
                    <div class="num"><?= number_format($cacheCount) ?></div>
                    <div class="lbl">Cache Penjelasan</div>
                </div>
            </div>

            <form method="POST" action="dashboard.php?tab=ai">

                <!-- API Keys Card -->
                <div class="card data-card" style="padding: var(--sp-xl);">
                    <div class="card-header" style="padding: 0 0 var(--sp-md) 0; margin-bottom: var(--sp-sm); border-bottom: 1px solid var(--hairline); background:none;">
                        <div class="data-card-title">🔑 Gemini API Keys</div>
                    </div>
                    <div class="section-label">Satu baris = satu API key. Sistem menggunakan sistem rotasi otomatis (fallback ke key baris berikutnya jika kuota habis atau error).</div>
                    <div class="form-group">
                        <textarea name="api_keys" class="form-control" rows="6" placeholder="AIzaSyXXXXXXXXXXXXXXXXXXXX&#10;AIzaSyYYYYYYYYYYYYYYYYYYYY" style="font-family:monospace;"><?= htmlspecialchars($storedKeys) ?></textarea>
                    </div>
                    <?php if ($keyCount > 0): ?>
                        <div style="margin-top:14px;">
                            <div style="font-size:11px; font-weight:700; color:var(--slate); margin-bottom:6px; text-transform:uppercase;">Daftar Key Aktif:</div>
                            <div>
                                <?php foreach (array_filter(array_map('trim', explode("\n", $storedKeys))) as $k): ?>
                                    <span class="key-badge active">
                                        🔑 <?= htmlspecialchars(substr($k, 0, 10)) ?>...<?= htmlspecialchars(substr($k, -4)) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Choose Model Card -->
                <div class="card data-card" style="padding: var(--sp-xl);">
                    <div class="card-header" style="padding: 0 0 var(--sp-md) 0; margin-bottom: var(--sp-lg); border-bottom: 1px solid var(--hairline); background:none;">
                        <div class="data-card-title">🧠 Pilih Model Gemini AI</div>
                    </div>
                    <?php
                    $models = [
                        'gemini-2.5-flash-lite'  => ['Gemini 2.5 Flash Lite',   'Sangat cepat, hemat token, dan sangat pas untuk penjelasan soal quiz.'],
                        'gemini-2.5-flash'       => ['Gemini 2.5 Flash',         'Kemampuan penalaran lebih baik, cepat, dan seimbang.'],
                        'gemini-1.5-flash'       => ['Gemini 1.5 Flash',         'Model stabil versi terdahulu. Sangat cocok sebagai cadangan.'],
                        'gemini-1.5-pro'         => ['Gemini 1.5 Pro',           'Kemampuan penalaran paling cerdas, namun proses respon lebih lambat.'],
                    ];
                    foreach ($models as $val => [$name, $desc]):
                        $isSelected = ($storedModel === $val);
                    ?>
                    <label class="model-option <?= $isSelected ? 'selected' : '' ?>">
                        <input type="radio" name="model" value="<?= $val ?>" <?= $isSelected ? 'checked' : '' ?>
                               onchange="document.querySelectorAll('.model-option').forEach(e=>e.classList.remove('selected')); this.closest('.model-option').classList.add('selected')">
                        <div>
                            <div class="model-name"><?= $name ?></div>
                            <div class="model-desc"><?= $desc ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-top:20px;">
                    <button type="submit" class="btn btn-primary">💾 Simpan Pengaturan AI</button>
                    <?php if ($cacheCount > 0): ?>
                        <a href="dashboard.php?tab=ai&action=clear_cache" class="btn btn-secondary" onclick="return confirm('Hapus semua cache penjelasan AI yang tersimpan di DB? (<?= $cacheCount ?> cache)')">
                            🗑️ Hapus Cache Penjelasan (<?= number_format($cacheCount) ?>)
                        </a>
                    <?php endif; ?>
                </div>
            </form>

        <?php endif; ?>

    </main><!-- /page-body -->
</div><!-- /main-content -->

<script>
// ── Clock ──────────────────────────────────────────────
function updateClock() {
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const clock = document.getElementById('clockDisplay');
    if (clock) {
        clock.textContent =
            `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}  ${now.toLocaleDateString('id-ID', {day:'2-digit',month:'short',year:'numeric'})}`;
    }
}
updateClock();
setInterval(updateClock, 1000);

// ── Sidebar (mobile) ────────────────────────────────────
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// ── Chart.js (hanya dipanggil jika di tab dashboard) ───
<?php if ($tab === 'dashboard'): ?>
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#787671';

// 1. Traffic Chart
const trafficCtx = document.getElementById('trafficChart')?.getContext('2d');
if (trafficCtx) {
    const trafficGrad = trafficCtx.createLinearGradient(0, 0, 0, 240);
    trafficGrad.addColorStop(0, 'rgba(86,69,212,0.2)');
    trafficGrad.addColorStop(1, 'rgba(86,69,212,0)');

    new Chart(trafficCtx, {
        type: 'line',
        data: {
            labels: <?= $chartLabelsJson ?>,
            datasets: [{
                label: 'Visit',
                data: <?= $chartDataJson ?>,
                borderColor: '#5645d4',
                backgroundColor: trafficGrad,
                borderWidth: 2.5,
                pointBackgroundColor: '#5645d4',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                fill: true,
                tension: 0.45,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0a1530',
                    titleColor: '#fff',
                    bodyColor: 'rgba(255,255,255,.7)',
                    padding: 10,
                    cornerRadius: 8,
                }
            },
            scales: {
                x: {
                    grid: { color: '#e5e3df', lineWidth: 1 },
                    ticks: { font: { size: 11 } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#e5e3df' },
                    ticks: { font: { size: 11 }, precision: 0 }
                }
            }
        }
    });
}

// 2. Project Chart
const projectCtx = document.getElementById('projectChart')?.getContext('2d');
if (projectCtx) {
    new Chart(projectCtx, {
        type: 'bar',
        data: {
            labels: <?= $projLabelsJson ?>,
            datasets: [{
                label: 'Visit',
                data: <?= $projVisitsJson ?>,
                backgroundColor: <?= $projBgJson ?>,
                borderColor: <?= $projBorderJson ?>,
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0a1530',
                    titleColor: '#fff',
                    bodyColor: 'rgba(255,255,255,.7)',
                    padding: 10,
                    cornerRadius: 8,
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { size: 10 },
                        maxRotation: 30,
                        callback: function(val, idx) {
                            const lbl = this.getLabelForValue(val);
                            return lbl.length > 12 ? lbl.substring(0,11)+'…' : lbl;
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#e5e3df' },
                    ticks: { font: { size: 11 }, precision: 0 }
                }
            }
        }
    });
}

// 3. Donut Chart
const donutCtx = document.getElementById('donutChart')?.getContext('2d');
if (donutCtx) {
    const donutColors = ['#5645d4','#2a9d99','#1aae39','#dd5b00','#ff64c8','#f5d75e','#7b3ff2','#0075de'];
    new Chart(donutCtx, {
        type: 'doughnut',
        data: {
            labels: <?= $projLabelsJson ?>,
            datasets: [{
                data: <?= $projVisitsJson ?>,
                backgroundColor: donutColors.slice(0, <?= count($projLabels) ?>),
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 8,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            cutout: '65%',
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        font: { size: 10 },
                        padding: 8,
                        boxWidth: 10,
                        boxHeight: 10,
                    }
                },
                tooltip: {
                    backgroundColor: '#0a1530',
                    titleColor: '#fff',
                    bodyColor: 'rgba(255,255,255,.7)',
                    padding: 10,
                    cornerRadius: 8,
                }
            }
        }
    });
}
<?php endif; ?>

// ── Toggles for media in Questions tab ──────────────────
<?php if ($tab === 'questions' && ($action === 'add' || $action === 'edit')): ?>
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
        label.textContent = 'Upload Audio/Suara' + (hasExistingFile ? '' : ' *');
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
<?php endif; ?>
</script>
</body>
</html>
