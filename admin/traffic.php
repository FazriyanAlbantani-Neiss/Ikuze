<?php
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$totalVisits = (int)$pdo->query("SELECT COUNT(*) FROM page_visits")->fetchColumn();
$uniqueVisitors = (int)$pdo->query("SELECT COUNT(DISTINCT session_id) FROM page_visits")->fetchColumn();
$vipMembers = (int)$pdo->query("SELECT COUNT(*) FROM vip_members WHERE is_active = 1")->fetchColumn();
$todayVisitsStmt = $pdo->query("SELECT COUNT(*) FROM page_visits WHERE DATE(visited_at) = CURDATE()");
$todayVisits = (int)$todayVisitsStmt->fetchColumn();
$popularPages = $pdo->query("SELECT page_path, COUNT(*) AS total FROM page_visits GROUP BY page_path ORDER BY total DESC LIMIT 10")->fetchAll();
$dailyVisits = $pdo->query("
    SELECT DATE(visited_at) AS visit_date, COUNT(*) AS total
    FROM page_visits
    WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(visited_at)
    ORDER BY visit_date ASC
")->fetchAll();

$dailyMap = [];
foreach ($dailyVisits as $row) {
    $dailyMap[$row['visit_date']] = (int)$row['total'];
}

$dailyChart = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dailyChart[] = [
        'label' => date('d M', strtotime($date)),
        'total' => $dailyMap[$date] ?? 0
    ];
}

$maxDaily = max(1, ...array_column($dailyChart, 'total'));
$maxPopular = max(1, ...array_map(fn($row) => (int)$row['total'], $popularPages ?: [['total' => 0]]));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traffic</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .metric-card {
            text-align: left;
            position: relative;
            overflow: hidden;
        }
        .metric-card::after {
            content: "";
            position: absolute;
            right: -24px;
            top: -24px;
            width: 90px;
            height: 90px;
            border-radius: 999px;
            background: rgba(14, 165, 233, 0.08);
        }
        .metric-value {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 8px;
        }
        .metric-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(34px, 1fr));
            gap: 14px;
            align-items: end;
            min-height: 220px;
            padding-top: 10px;
        }
        .chart-column {
            display: grid;
            gap: 8px;
            align-items: end;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.78rem;
        }
        .chart-bar {
            min-height: 8px;
            border-radius: 8px 8px 3px 3px;
            background: linear-gradient(180deg, #0ea5e9, #0284c7);
            box-shadow: 0 8px 18px rgba(14, 165, 233, 0.18);
        }
        .chart-total {
            color: var(--text);
            font-weight: 700;
            font-size: 0.82rem;
        }
        .page-bars {
            display: grid;
            gap: 14px;
        }
        .page-bar-row {
            display: grid;
            grid-template-columns: minmax(120px, 1fr) minmax(140px, 2fr) 44px;
            gap: 12px;
            align-items: center;
            font-size: 0.9rem;
        }
        .page-label {
            color: var(--text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .page-track {
            height: 10px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .page-fill {
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, #f59e0b, #0ea5e9);
        }
        .page-count {
            text-align: right;
            font-weight: 700;
        }
        @media (max-width: 640px) {
            .chart-grid { gap: 8px; }
            .page-bar-row { grid-template-columns: 1fr; gap: 6px; }
            .page-count { text-align: left; }
        }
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
                <a href="traffic.php" class="active">Traffic</a>
                <a href="ai-settings.php">🤖 AI Settings</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>
    <div class="container" style="margin-top:24px;">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:24px;">
            <div class="card metric-card"><div class="metric-value" style="color:var(--primary);"><?= $totalVisits ?></div><div class="metric-label">Total Visit</div></div>
            <div class="card metric-card"><div class="metric-value" style="color:var(--success);"><?= $uniqueVisitors ?></div><div class="metric-label">Visitor Unik</div></div>
            <div class="card metric-card"><div class="metric-value" style="color:var(--warning);"><?= $vipMembers ?></div><div class="metric-label">Member VIP Aktif</div></div>
            <div class="card metric-card"><div class="metric-value" style="color:var(--danger);"><?= $todayVisits ?></div><div class="metric-label">Visit Hari Ini</div></div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Traffic 7 Hari Terakhir</div></div>
            <div class="chart-grid">
                <?php foreach ($dailyChart as $day): 
                    $height = max(8, (int) round(($day['total'] / $maxDaily) * 180));
                ?>
                <div class="chart-column">
                    <div class="chart-total"><?= $day['total'] ?></div>
                    <div class="chart-bar" style="height:<?= $height ?>px;"></div>
                    <div><?= htmlspecialchars($day['label']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Halaman Paling Sering Diakses</div></div>
            <div class="page-bars">
                <?php foreach ($popularPages as $row): 
                    $width = max(6, (int) round(((int)$row['total'] / $maxPopular) * 100));
                ?>
                <div class="page-bar-row">
                    <div class="page-label" title="<?= htmlspecialchars($row['page_path']) ?>"><?= htmlspecialchars($row['page_path']) ?></div>
                    <div class="page-track"><div class="page-fill" style="width:<?= $width ?>%;"></div></div>
                    <div class="page-count"><?= (int)$row['total'] ?></div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($popularPages)): ?>
                    <div style="text-align:center; color:var(--text-muted);">Belum ada data traffic.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
