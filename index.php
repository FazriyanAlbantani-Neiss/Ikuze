<?php
require_once 'config.php';

$visitorUserId = $_SESSION['vip_user_id'] ?? null;
appLogVisit($pdo, $visitorUserId ? (int)$visitorUserId : null);

$vipMember  = appRequireVipSession($pdo);
$isVipUser  = (bool)$vipMember;
$projects   = $pdo->query("SELECT * FROM projects WHERE is_active = 1 ORDER BY CASE WHEN access_type='free' THEN 0 ELSE 1 END, created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>IKUZE JAPAN – Latihan Soal Online</title>
<meta name="description" content="Latihan soal online Bahasa Jepang. Pilih project dan mulai belajar bersama IKUZE JAPAN.">
<link rel="stylesheet" href="assets/css/style.css?v=1.2">

<!-- Prevent dark-mode flash -->
<script>if(localStorage.getItem('theme')==='dark')document.documentElement.classList.add('dark-pre');</script>
<style>
html.dark-pre body{background:#0b1120;color:#f1f5f9;}
</style>
</head>
<body class="<?= $isVipUser ? 'vip-user' : '' ?>">
<script>
  if(localStorage.getItem('theme')==='dark'){
    document.body.classList.add('dark-mode');
    document.documentElement.classList.remove('dark-pre');
  }
</script>

<!-- ══ HEADER ══════════════════════════════════════════ -->
<header class="header <?= $isVipUser ? 'vip-header' : '' ?>">
  <div class="header-inner">
    <a href="index.php" class="logo">
      <span style="display: inline-flex; align-items: center; gap: 8px;">
    <img src="favicon.ico" alt="icon" style="width: 30px; height: 30px;">
    <span>IKUZE JAPAN</span>
</span>
    </a>

    <!-- Desktop Navigation -->
    <nav class="nav-links header-right">
      <a href="index.php" class="active">Beranda</a>

      <?php if ($isVipUser): ?>
        <span class="vip-user-pill">👑 <?= htmlspecialchars($_SESSION['vip_email'] ?? 'VIP') ?></span>
        <a href="logout.php">Keluar</a>
      <?php else: ?>
        <a href="login.php">🔐 Login VIP</a>
      <?php endif; ?>

      <!-- Dark mode toggle -->
      <button class="theme-toggle" id="themeBtn" aria-label="Ganti tema">
        <svg class="icon-moon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        <svg class="icon-sun"  viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
      </button>
    </nav>

    <!-- Mobile header actions -->
    <div class="mobile-header-actions">
      <!-- Theme toggle (always visible) -->
      <button class="theme-toggle" id="themeBtnMobile" aria-label="Ganti tema">
        <svg class="icon-moon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        <svg class="icon-sun"  viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
      </button>
      
      <!-- Hamburger Menu -->
      <button class="hamburger" id="hamburgerBtn" aria-label="Menu" onclick="toggleMobileMenu()">
        <span></span>
        <span></span>
        <span></span>
      </button>
    </div>
  </div>
</header>

<!-- Mobile Navigation Drawer -->
<nav class="mobile-nav" id="mobileNav">
  <a href="index.php" class="active">Beranda</a>
  <?php if ($isVipUser): ?>
    <div class="vip-nav-pill" style="margin: 6px 14px; justify-content: center;">👑 <?= htmlspecialchars($_SESSION['vip_email'] ?? 'VIP') ?></div>
    <a href="logout.php">Keluar</a>
  <?php else: ?>
    <a href="login.php">🔐 Login VIP</a>
  <?php endif; ?>
</nav>

<!-- ══ HERO ════════════════════════════════════════════ -->
<section class="hero <?= $isVipUser ? 'vip-hero' : '' ?>">
  <?php if ($isVipUser): ?>
    <div class="vip-welcome-badge">👑 Akses VIP Aktif</div>
    <h1>Selamat Datang,<br>Member VIP! ✨</h1>
    <p>Semua project premium tersedia untuk kamu. Selamat belajar!</p>
    <div class="vip-stat-row">
      <div class="vip-stat">🏆 Member Eksklusif</div>
      <div class="vip-stat">📚 <?= count($projects) ?> Project Tersedia</div>
    </div>
  <?php else: ?>
    <h1>Latihan Soal Online</h1>
    <p>Pilih project latihan di bawah dan mulai belajar bersama komunitas IKUZE JAPAN.</p>
  <?php endif; ?>
</section>

<!-- ══ PROJECTS ════════════════════════════════════════ -->
<div class="container">
  <div class="section-head">
    <h2>Pilih Project Latihan</h2>
    <p>Tersedia <?= count($projects) ?> project aktif</p>
  </div>

  <div class="project-grid">
    <?php foreach ($projects as $p):
      $cnt = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE project_id=?");
      $cnt->execute([$p['id']]);
      $total        = (int)$cnt->fetchColumn();
      $isVipProject = ($p['access_type'] ?? 'free') === 'vip';
      $isLocked     = $isVipProject && !$isVipUser;
    ?>
    <div class="project-card <?= $isVipProject ? 'vip-card' : '' ?> <?= $isLocked ? 'locked' : '' ?>">
      <div class="project-content">

        <!-- header row -->
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:8px;">
          <h3><?= htmlspecialchars($p['title']) ?></h3>
          <span class="access-badge <?= $isVipProject ? 'vip' : 'free' ?>">
            <?= $isVipProject ? '👑 VIP' : 'Gratis' ?>
          </span>
        </div>

        <p><?= nl2br(htmlspecialchars($p['description'] ?: 'Tidak ada deskripsi.')) ?></p>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <div class="soal-chip">📝 <span><?= $total ?></span> soal</div>
          <span class="badge badge-active">Aktif</span>
        </div>

        <?php if ($total > 0): ?>
          <a href="quiz.php?project_id=<?= $p['id'] ?>" class="btn btn-primary" style="width:100%;justify-content:center;">
            <?= $isVipProject ? 'Mulai Latihan' : 'Mulai Latihan' ?>
          </a>
        <?php else: ?>
          <button class="btn btn-secondary" style="width:100%;" disabled>Belum Ada Soal</button>
        <?php endif; ?>

      </div><!-- /project-content -->

      <?php if ($isLocked): ?>
      <div class="lock-overlay">
        <div class="lock-panel">
          <button type="button" class="btn" onclick="openVipModal()">🔐 Buka VIP</button>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php if (empty($projects)): ?>
    <div style="grid-column:1/-1;text-align:center;padding:48px 20px;color:var(--text-muted);">
      <p>Belum ada project tersedia saat ini.</p>
    </div>
    <?php endif; ?>
  </div><!-- /project-grid -->
</div>

<!-- ══ FOOTER ══════════════════════════════════════════ -->
<footer class="main-footer">
  <p class="footer-text">Owner: <strong>Riyan [ IKUZE JAPAN ]</strong></p>
</footer>

<!-- ══ POPUP KOMUNITAS ═══════════════════════════════ -->
<?php include_once 'popup-komunitas.php'; ?>

<!-- ══ VIP LOCK MODAL ═══════════════════════════════ -->
<div class="vip-modal" id="vipModal" role="dialog" aria-modal="true">
  <div class="vip-dialog">
    <span class="crown-icon">👑</span>
    <h3>Project VIP Terkunci</h3>
    <p>Hubungi admin untuk aktivasi akses VIP dan buka semua project premium.</p></br>
    <p>Harga diskon awal:
    <!-- Harga asli dicoret -->
    <del style="color: #888; margin-right: 5px;font-size: 1.2em;">45k</del> 
    
    <!-- Harga diskon -->
    <strong style="color:rgb(150, 255, 109); font-size: 1.2em;">25k</strong>
</p>
    <div class="vip-actions">
      <a class="btn btn-primary" href="https://wa.me/6285810601679" target="_blank" rel="noopener">
         Hubungi WhatsApp
      </a>
      <button type="button" class="btn btn-secondary" onclick="closeVipModal()">Tutup</button>
    </div>
  </div>
</div>

<script>
// VIP Modal
function openVipModal(){document.getElementById('vipModal').classList.add('show');}
function closeVipModal(){document.getElementById('vipModal').classList.remove('show');}
document.getElementById('vipModal').addEventListener('click',function(e){if(e.target===this)closeVipModal();});
if(new URLSearchParams(location.search).get('locked')==='1') openVipModal();

// Mobile Navigation Toggle
function toggleMobileMenu() {
  const hamburger = document.getElementById('hamburgerBtn');
  const mobileNav = document.getElementById('mobileNav');
  if (hamburger && mobileNav) {
    hamburger.classList.toggle('open');
    mobileNav.classList.toggle('open');
  }
}

// Theme Switchers
const themeBtn = document.getElementById('themeBtn');
const themeBtnMobile = document.getElementById('themeBtnMobile');

function toggleTheme() {
  const dark = document.body.classList.toggle('dark-mode');
  localStorage.setItem('theme', dark ? 'dark' : 'light');
}

if (themeBtn) themeBtn.addEventListener('click', toggleTheme);
if (themeBtnMobile) themeBtnMobile.addEventListener('click', toggleTheme);
</script>
</body>
</html>
