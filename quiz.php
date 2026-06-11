<?php
require_once 'config.php';

$projectId = $_GET['project_id'] ?? null;

if (!$projectId) {
    header('Location: index.php');
    exit;
}

// Ambil info project
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND is_active = 1");
$stmt->execute([$projectId]);
$project = $stmt->fetch();

if (!$project) {
    header('Location: index.php');
    exit;
}

$vipMember = appRequireVipSession($pdo);
$isVip = $vipMember ? true : false;
$isVipProject = ($project['access_type'] ?? 'free') === 'vip';

if ($isVipProject && !$isVip) {
    header('Location: index.php?locked=1');
    exit;
}

// Proses submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT id, correct_answer FROM questions WHERE project_id = ? ORDER BY id ASC");
    $stmt->execute([$projectId]);
    $questions = $stmt->fetchAll();

    $score = 0;
    $total = count($questions);
    $detail = [];

    foreach ($questions as $q) {
        $userAnswer = $_POST['answer_' . $q['id']] ?? null;
        $isCorrect = ($userAnswer === $q['correct_answer']);
        if ($isCorrect) $score++;
        $detail[] = [
            'id' => $q['id'],
            'user' => $userAnswer,
            'correct' => $q['correct_answer'],
            'is_correct' => $isCorrect
        ];
    }

    $_SESSION['last_quiz'] = [
        'project_id' => $projectId,
        'project_title' => $project['title'],
        'score' => $score,
        'total' => $total,
        'detail' => $detail
    ];
    header('Location: result.php');
    exit;
}

// Ambil soal — urutan soal TETAP (ORDER BY id ASC), hanya pilihan jawaban yang diacak
$stmt = $pdo->prepare("SELECT * FROM questions WHERE project_id = ? ORDER BY id ASC");
$stmt->execute([$projectId]);
$questions = $stmt->fetchAll();

if (empty($questions)) {
    header('Location: index.php');
    exit;
}

appLogVisit($pdo, $vipMember ? (int) $vipMember['id'] : null);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Latihan - <?= htmlspecialchars($project['title']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=1.2">
    <style>
        .quiz-actions {
            position: sticky;
            bottom: 0;
            background: var(--white);
            border-top: 1px solid var(--border);
            padding: 16px 0;
            margin-top: 20px;
            text-align: center;
        }
        .quiz-actions button {
            min-width: 220px;
        }
    </style>
</head>
<body class="<?= $isVip ? 'vip-user vip-quiz' : '' ?>">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }
    </script>
    <header class="header <?= $isVip ? 'vip-header' : '' ?>">
        <div class="header-inner">
            <a href="index.php" class="logo">
               <span style="display: inline-flex; align-items: center; gap: 8px;">
    <img src="favicon.ico" alt="icon" style="width: 30px; height: 30px;">
    <span>IKUZE JAPAN</span>
</span>
            </a>

            <!-- Desktop Navigation -->
            <nav class="nav-links header-right">
                <a href="index.php">Beranda</a>
                <span class="nav-breadcrumb"><?= htmlspecialchars($project['title']) ?></span>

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
        <a href="index.php">Beranda</a>
        <div style="margin: 6px 14px; font-size: 0.8rem; color: var(--text-muted); text-align: center;">Project: <?= htmlspecialchars($project['title']) ?></div>
    </nav>

    <div class="container" style="margin-top:24px; padding-bottom:100px;">
        <?php if ($isVip): ?>
            <div class="vip-progress-container">
                <div class="vip-progress-bar" id="vipProgressBar" style="width: 0%;">
                    <span class="vip-progress-glimmer"></span>
                </div>
            </div>
        <?php endif; ?>
        <div class="quiz-header">
            <h1><?= htmlspecialchars($project['title']) ?></h1>
            <p>Jumlah soal: <strong><?= count($questions) ?></strong></p>
        </div>

        <form method="POST" action="quiz.php?project_id=<?= $projectId ?>" novalidate>
            <?php foreach ($questions as $index => $q): 
                // Acak pilihan jawaban — posisi soal tetap, hanya opsi yang diacak
                $options = [
                    ['key' => 'A', 'text' => $q['option_a']],
                    ['key' => 'B', 'text' => $q['option_b']],
                    ['key' => 'C', 'text' => $q['option_c']],
                ];
                shuffle($options);
                $isLocked = false;
            ?>
            <div class="question-card">
                <span class="question-number">Soal <?= $index + 1 ?></span>
                
                <div class="question-text">
                    <?= nl2br(htmlspecialchars($q['question_text'])) ?>
                </div>

                <?php if ($q['question_type'] === 'image' && $q['media_file']): ?>
                    <div class="question-media">
                        <img src="uploads/images/<?= htmlspecialchars($q['media_file']) ?>" alt="Gambar Soal">
                    </div>
                <?php endif; ?>

                <?php if ($q['question_type'] === 'audio' && $q['media_file']): ?>
                    <div class="question-media">
                        <div class="audio-box">
                            <button type="button" class="play-audio-btn" data-qid="<?= $q['id'] ?>" onclick="playAudio(this, 'uploads/audio/<?= htmlspecialchars($q['media_file']) ?>')">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                            </button>
                            <span class="play-count" id="count_<?= $q['id'] ?>">Tekan untuk memutar audio (tersisa 2x)</span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($isLocked): ?>
                    <div class="card" style="background:#f8fafc; border-style:dashed; text-align:center; margin-bottom:0;">
                        <div style="font-size:2rem; line-height:1;">🔒</div>
                        <div style="font-weight:700; margin-top:6px;">Soal ini hanya untuk anggota VIP</div>
                        <div style="color:var(--text-muted); font-size:0.9rem; margin-top:4px;">Hubungi WhatsApp 0858106901679 untuk aktivasi.</div>
                    </div>
                <?php else: ?>
                    <div class="options">
                        <?php $letters = ['A', 'B', 'C']; ?>
                        <?php foreach ($options as $i => $opt): ?>
                        <label class="option-label">
                            <input type="radio" name="answer_<?= $q['id'] ?>" value="<?= $opt['key'] ?>" required>
                            <span class="option-letter"><?= $letters[$i] ?></span>
                            <span><?= htmlspecialchars($opt['text']) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <div class="quiz-actions">
                <button type="submit" class="btn btn-primary" style="font-size:1.05rem;">Selesai & Lihat Hasil</button>
            </div>
        </form>
    </div>

    <footer class="main-footer">
        <p class="footer-text">Owner: <strong>Riyan [ IKUZE JAPAN ]</strong></p>
    </footer>

    <?php include_once 'popup-komunitas.php'; ?>

    <script>
    // Menyimpan jumlah putaran audio di memory variabel biasa 
    // Otomatis ter-reset menjadi kosong {} saat halaman di-refresh
    const audioPlayTracker = {};

    function getPlayCount(qid) {
        return audioPlayTracker[qid] ? audioPlayTracker[qid] : 0;
    }

    function incrementPlayCount(qid) {
        if (!audioPlayTracker[qid]) {
            audioPlayTracker[qid] = 0;
        }
        audioPlayTracker[qid] += 1;
        return audioPlayTracker[qid];
    }

    function updatePlayButton(btn, qid) {
        const count = getPlayCount(qid);
        const label = document.getElementById('count_' + qid);
        const remaining = Math.max(0, 2 - count);
        
        if (label) {
            if (remaining > 0) {
                label.textContent = 'Audio diputar ' + count + 'x / 2x — Tersisa ' + remaining + 'x';
            } else {
                label.textContent = 'Audio sudah diputar maksimal 2x';
            }
        }
        
        if (remaining <= 0) {
            btn.disabled = true;
            btn.style.opacity = '0.5'; // Opsional: memberi efek visual tombol dinonaktifkan
            btn.style.cursor = 'not-allowed';
        }
    }

    // Inisialisasi tombol saat halaman pertama kali dimuat
    document.querySelectorAll('.play-audio-btn').forEach(btn => {
        const qid = btn.getAttribute('data-qid');
        updatePlayButton(btn, qid);
    });

    let currentAudio = null;

    function playAudio(btn, src) {
        const qid = btn.getAttribute('data-qid');
        const count = getPlayCount(qid);
        
        if (count >= 2) {
            alert('Audio hanya bisa diputar maksimal 2 kali!');
            return;
        }

        // Hentikan audio lain yang sedang berputar jika ada
        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
        }

        currentAudio = new Audio(src);
        currentAudio.play().catch(e => console.log('Audio play error:', e));
        
        // Tambah hitungan dan perbarui UI tombol
        incrementPlayCount(qid);
        updatePlayButton(btn, qid);
    }

    // Progress Bar Updater
    function updateProgress() {
        const total = document.querySelectorAll('.question-card').length;
        const answered = document.querySelectorAll('.question-card input[type="radio"]:checked').length;
        const percent = total > 0 ? (answered / total) * 100 : 0;
        const bar = document.getElementById('vipProgressBar');
        if (bar) {
            bar.style.width = percent + '%';
        }
    }
    document.addEventListener('change', function(e) {
        if (e.target.type === 'radio') {
            updateProgress();
        }
    });
    // Inisialisasi progress saat pertama kali dimuat
    document.addEventListener('DOMContentLoaded', updateProgress);
    updateProgress(); // Run immediately too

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

    // Option checked class toggle
    document.querySelectorAll('.option-label input[type="radio"]').forEach(radio => {
        if (radio.checked) {
            radio.closest('.option-label').classList.add('checked');
        }
        radio.addEventListener('change', function() {
            const card = this.closest('.question-card');
            if (card) {
                card.querySelectorAll('.option-label').forEach(lbl => lbl.classList.remove('checked'));
                // Hapus highlight "belum dijawab" saat user menjawab
                card.classList.remove('unanswered-highlight');
            }
            if (this.checked) {
                this.closest('.option-label').classList.add('checked');
            }
        });
    });

    // Auto-scroll ke soal yang belum dijawab saat submit
    (function() {
        const form = document.querySelector('form[method="POST"]');
        if (!form) return;

        form.addEventListener('submit', function(e) {
            const allCards = document.querySelectorAll('.question-card');
            let firstUnanswered = null;

            allCards.forEach(function(card) {
                // Cek apakah card ini punya radio button yang harus dijawab
                const radios = card.querySelectorAll('input[type="radio"]');
                if (radios.length === 0) return; // skip card tanpa opsi (locked)

                // Ambil nama grup radio dari card ini
                const radioName = radios[0].name;
                const isAnswered = card.querySelector('input[type="radio"]:checked');

                if (!isAnswered && !firstUnanswered) {
                    firstUnanswered = card;
                }
            });

            if (firstUnanswered) {
                e.preventDefault();

                // Hapus highlight dari semua card sebelumnya
                allCards.forEach(c => c.classList.remove('unanswered-highlight'));

                // Tambah highlight ke soal yang belum dijawab
                firstUnanswered.classList.add('unanswered-highlight');

                // Smooth scroll ke soal tersebut dengan offset dari header
                const headerHeight = document.querySelector('.header') 
                    ? document.querySelector('.header').offsetHeight 
                    : 60;

                const cardTop = firstUnanswered.getBoundingClientRect().top + window.pageYOffset - headerHeight - 20;

                window.scrollTo({
                    top: cardTop,
                    behavior: 'smooth'
                });
            }
        });
    })();
    </script>

</body>
</html>
