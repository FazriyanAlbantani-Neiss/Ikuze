<?php
require_once 'config.php';

$vipMember = appRequireVipSession($pdo);
$isVipUser = $vipMember ? true : false;

if (empty($_SESSION['last_quiz'])) {
    header('Location: index.php');
    exit;
}

$quiz = $_SESSION['last_quiz'];

// === LOGIKA PERHITUNGAN POIN (BACKEND ONLY) ===
$maxPoints   = 250;
$totalSoal   = (int) $quiz['total'];
$benar       = (int) $quiz['score'];

$pointsPerSoal = $maxPoints / $totalSoal;
$earnedPoints  = (int) round($benar * $pointsPerSoal);
if ($earnedPoints > $maxPoints) $earnedPoints = $maxPoints;

$isLulus = ($earnedPoints >= 200);

// Ambil detail soal dari database untuk ditampilkan
$stmt = $pdo->prepare("SELECT * FROM questions WHERE project_id = ? ORDER BY id ASC");
$stmt->execute([$quiz['project_id']]);
$allQuestions = $stmt->fetchAll();

// Mapping jawaban user dari session
$userAnswers = [];
foreach ($quiz['detail'] as $d) {
    $userAnswers[$d['id']] = $d;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Hasil Latihan - IKUZE JAPAN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=1.2">
    <style>
        /* ============================================================
           NOTION DESIGN TOKENS — Result Page
           ============================================================ */
        :root {
            --notion-primary:       #5645d4;
            --notion-primary-press: #4534b3;
            --notion-primary-deep:  #3a2a99;
            --notion-navy:          #0a1530;
            --notion-navy-mid:      #1a2a52;
            --notion-on-dark:       #ffffff;
            --notion-on-dark-muted: #a4a097;
            --notion-canvas:        #ffffff;
            --notion-surface:       #f6f5f4;
            --notion-hairline:      #e5e3df;
            --notion-hairline-str:  #c8c4be;
            --notion-ink:           #1a1a1a;
            --notion-charcoal:      #37352f;
            --notion-slate:         #5d5b54;
            --notion-steel:         #787671;
            --notion-stone:         #a4a097;
            --notion-muted:         #bbb8b1;
            --notion-success:       #1aae39;
            --notion-warning:       #dd5b00;
            --notion-error:         #e03131;

            /* Pastel tints */
            --tint-mint:     #d9f3e1;
            --tint-peach:    #ffe8d4;
            --tint-rose:     #fde0ec;
            --tint-lavender: #e6e0f5;
            --tint-sky:      #dcecfa;
            --tint-yellow:   #fef7d6;
            --tint-yellow-b: #f9e79f;

            /* Border radius */
            --r-xs:   4px;
            --r-sm:   6px;
            --r-md:   8px;
            --r-lg:   12px;
            --r-xl:   16px;
            --r-full: 9999px;

            /* Elevation */
            --elev-1: rgba(15,15,15,0.04) 0px 1px 2px 0px;
            --elev-2: rgba(15,15,15,0.08) 0px 4px 12px 0px;
            --elev-3: rgba(15,15,15,0.20) 0px 24px 48px -8px;

            /* Hero card — theme-adaptive */
            --hero-bg:           #ffffff;
            --hero-border:       #e5e3df;
            --hero-shadow:       rgba(15,15,15,0.08) 0px 4px 24px 0px;
            --hero-label-color:  #787671;
            --hero-project-color:#5d5b54;
            --hero-project-strong: #1a1a1a;
            --hero-score-color:  #1a1a1a;
            --hero-denom-color:  #a4a097;
            --hero-detail-color: #787671;
            --hero-glow-a:       rgba(86,69,212,0.08);
            --hero-glow-b:       rgba(123,63,242,0.05);
            --hero-glow-c:       rgba(214,182,246,0.06);
        }

        /* Dark-mode overrides for Notion tokens */
        body.dark-mode {
            --notion-canvas:    #131f35;
            --notion-surface:   #0d1526;
            --notion-hairline:  #1e2d47;
            --notion-hairline-str: #2a3f5e;
            --notion-ink:       #f1f5f9;
            --notion-charcoal:  #e2e8f0;
            --notion-slate:     #94a3b8;
            --notion-steel:     #64748b;
            --tint-mint:        rgba(26,174,57,0.12);
            --tint-peach:       rgba(221,91,0,0.12);
            --tint-rose:        rgba(224,49,49,0.10);
            --tint-lavender:    rgba(86,69,212,0.12);

            /* Hero card — dark mode (Notion navy) */
            --hero-bg:            #0a1530;
            --hero-border:        #1a2a52;
            --hero-shadow:        rgba(15,15,15,0.40) 0px 8px 32px 0px;
            --hero-label-color:   #a4a097;
            --hero-project-color: #a4a097;
            --hero-project-strong:#ffffff;
            --hero-score-color:   #ffffff;
            --hero-denom-color:   #a4a097;
            --hero-detail-color:  #a4a097;
            --hero-glow-a:        rgba(86,69,212,0.35);
            --hero-glow-b:        rgba(123,63,242,0.25);
            --hero-glow-c:        rgba(214,182,246,0.10);
        }

        /* ============================================================
           RESULT HERO CARD
           ============================================================ */
        .result-hero {
            background: var(--hero-bg);
            border: 1px solid var(--hero-border);
            border-radius: var(--r-xl);
            padding: 36px 28px 32px;
            text-align: center;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--hero-shadow);
            transition: background 0.25s, border-color 0.25s, box-shadow 0.25s;
        }
        /* Decorative ambient glow — subtle in light, vivid in dark */
        .result-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 15% 25%, var(--hero-glow-a) 0%, transparent 40%),
                radial-gradient(circle at 85% 75%, var(--hero-glow-b) 0%, transparent 40%),
                radial-gradient(circle at 50% 90%, var(--hero-glow-c) 0%, transparent 50%);
            pointer-events: none;
            transition: background 0.25s;
        }
        .result-hero-inner { position: relative; z-index: 1; }

        .result-hero-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--hero-label-color);
            margin-bottom: 12px;
        }
        .result-hero-project {
            font-size: 13px;
            font-weight: 500;
            color: var(--hero-project-color);
            margin-bottom: 16px;
        }
        .result-hero-project strong {
            color: var(--hero-project-strong);
            font-weight: 600;
        }

        .result-score-display {
            font-family: 'Inter', sans-serif;
            font-size: clamp(3rem, 10vw, 4.5rem);
            font-weight: 800;
            color: var(--hero-score-color);
            line-height: 1;
            letter-spacing: -2px;
            margin: 0 0 4px;
        }
        .result-score-denom {
            font-size: clamp(0.9rem, 3vw, 1.1rem);
            font-weight: 500;
            color: var(--hero-denom-color);
            letter-spacing: 0;
        }

        .result-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            border-radius: var(--r-full);
            font-size: 14px;
            font-weight: 600;
            margin: 16px 0 12px;
        }
        /* Light mode: solid readable colors */
        .result-status-badge.lulus {
            background: rgba(26,174,57,0.12);
            color: #14532d;
            border: 1px solid rgba(26,174,57,0.28);
        }
        .result-status-badge.gagal {
            background: rgba(224,49,49,0.10);
            color: #991b1b;
            border: 1px solid rgba(224,49,49,0.25);
        }
        /* Dark mode: lighter/glow variants */
        body.dark-mode .result-status-badge.lulus {
            background: rgba(26,174,57,0.18);
            color: #4ade80;
            border-color: rgba(26,174,57,0.3);
        }
        body.dark-mode .result-status-badge.gagal {
            background: rgba(224,49,49,0.18);
            color: #f87171;
            border-color: rgba(224,49,49,0.3);
        }

        .result-detail-text {
            font-size: 13px;
            color: var(--hero-detail-color);
            margin-bottom: 24px;
        }

        .result-hero-btns {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-hero-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 11px 22px;
            border-radius: var(--r-md);
            background: var(--notion-primary);
            color: #fff;
            font-family: 'Inter', inherit;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
            min-height: 42px;
            white-space: nowrap;
        }
        .btn-hero-primary:hover {
            background: var(--notion-primary-press);
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(86,69,212,0.35);
        }
        .btn-hero-primary:active { transform: translateY(0); }

        .btn-hero-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 20px;
            border-radius: var(--r-md);
            background: transparent;
            color: var(--notion-ink);
            font-family: 'Inter', inherit;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            border: 1px solid var(--notion-hairline-str);
            cursor: pointer;
            transition: background 0.2s, border-color 0.2s, color 0.2s;
            min-height: 42px;
            white-space: nowrap;
        }
        .btn-hero-secondary:hover {
            background: var(--notion-surface);
            border-color: var(--notion-ink);
        }
        body.dark-mode .btn-hero-secondary {
            color: var(--notion-on-dark);
            border-color: var(--notion-on-dark-muted);
        }
        body.dark-mode .btn-hero-secondary:hover {
            background: rgba(255,255,255,0.07);
            border-color: var(--notion-on-dark);
        }

        /* ============================================================
           SECTION TITLE
           ============================================================ */
        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--notion-ink);
            margin: 28px 0 14px;
            letter-spacing: -0.3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        body.dark-mode .section-title { color: var(--notion-charcoal); }

        /* ============================================================
           REVIEW CARDS — Notion Pastel Tints
           ============================================================ */
        .review-card {
            background: var(--notion-canvas);
            border-radius: var(--r-lg);
            padding: 20px 20px 18px;
            border: 1px solid var(--notion-hairline);
            margin-bottom: 14px;
            border-left: 4px solid transparent;
            transition: box-shadow 0.2s, transform 0.2s;
            box-shadow: var(--elev-1);
        }
        .review-card:hover {
            box-shadow: var(--elev-2);
        }
        .review-card.correct {
            border-left-color: var(--notion-success);
            background: var(--tint-mint);
            border-color: rgba(26,174,57,0.2);
        }
        .review-card.wrong {
            border-left-color: var(--notion-warning);
            background: var(--tint-peach);
            border-color: rgba(221,91,0,0.2);
        }
        body.dark-mode .review-card {
            background: var(--notion-canvas);
            border-color: var(--notion-hairline);
        }
        body.dark-mode .review-card.correct {
            background: var(--tint-mint);
            border-color: rgba(26,174,57,0.25);
        }
        body.dark-mode .review-card.wrong {
            background: var(--tint-peach);
            border-color: rgba(221,91,0,0.25);
        }

        /* Badge benar/salah */
        .review-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: var(--r-sm);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .review-badge.correct {
            background: rgba(26,174,57,0.15);
            color: #14532d;
            border: 1px solid rgba(26,174,57,0.25);
        }
        .review-badge.wrong {
            background: rgba(221,91,0,0.15);
            color: #7c2d12;
            border: 1px solid rgba(221,91,0,0.25);
        }
        body.dark-mode .review-badge.correct { color: #4ade80; }
        body.dark-mode .review-badge.wrong   { color: #fb923c; }

        /* Question text */
        .review-question {
            font-size: 15px;
            font-weight: 600;
            color: var(--notion-ink);
            line-height: 1.55;
            margin-bottom: 14px;
        }
        body.dark-mode .review-question { color: var(--notion-charcoal); }

        .review-qnum {
            color: var(--notion-primary);
            font-weight: 700;
            margin-right: 2px;
        }

        /* Answer boxes */
        .review-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        @media (max-width: 580px) {
            .review-meta { grid-template-columns: 1fr; }
        }

        .review-answer {
            padding: 11px 14px;
            border-radius: var(--r-md);
            background: rgba(255,255,255,0.6);
            border: 1px solid var(--notion-hairline);
            font-size: 14px;
            line-height: 1.5;
            color: var(--notion-charcoal);
        }
        body.dark-mode .review-answer {
            background: rgba(255,255,255,0.04);
            border-color: var(--notion-hairline);
            color: var(--notion-slate);
        }
        .review-answer-label {
            display: block;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 5px;
            color: var(--notion-steel);
        }
        .review-answer.correct-ans {
            background: rgba(26,174,57,0.10);
            border-color: rgba(26,174,57,0.3);
            color: #14532d;
        }
        .review-answer.wrong-ans {
            background: rgba(221,91,0,0.10);
            border-color: rgba(221,91,0,0.25);
            color: #7c2d12;
        }
        body.dark-mode .review-answer.correct-ans { color: #4ade80; background: rgba(26,174,57,0.12); }
        body.dark-mode .review-answer.wrong-ans   { color: #fb923c; background: rgba(221,91,0,0.10); }

        /* ============================================================
           TANYA AI BUTTON
           ============================================================ */
        .btn-ask-ai {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 14px;
            padding: 9px 18px;
            border-radius: var(--r-md);
            border: none;
            cursor: pointer;
            font-family: 'Inter', inherit;
            font-size: 13px;
            font-weight: 600;
            background: var(--notion-primary);
            color: #fff;
            box-shadow: 0 2px 8px rgba(86,69,212,0.22);
            transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
            letter-spacing: 0.01em;
            min-height: 40px;
            -webkit-tap-highlight-color: transparent;
        }
        .btn-ask-ai:hover:not(:disabled) {
            background: var(--notion-primary-press);
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(86,69,212,0.3);
        }
        .btn-ask-ai:active:not(:disabled) { transform: translateY(0); }
        .btn-ask-ai:disabled { opacity: 0.55; cursor: not-allowed; }

        .btn-ask-ai .ai-spinner {
            width: 14px; height: 14px;
            border: 2px solid rgba(255,255,255,0.35);
            border-top-color: #fff;
            border-radius: 50%;
            animation: ai-spin 0.7s linear infinite;
            display: none;
            flex-shrink: 0;
        }
        .btn-ask-ai.loading .ai-spinner { display: inline-block; }
        @keyframes ai-spin { to { transform: rotate(360deg); } }

        /* ============================================================
           AI EXPLANATION CARD
           ============================================================ */
        .ai-explanation-wrap {
            margin-top: 14px;
            animation: ai-fadein 0.35s ease;
        }
        @keyframes ai-fadein {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .ai-card {
            background: var(--notion-canvas);
            border: 1px solid rgba(86,69,212,0.18);
            border-radius: var(--r-lg);
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(86,69,212,0.06);
        }
        body.dark-mode .ai-card {
            border-color: rgba(123,63,242,0.28);
            background: rgba(86,69,212,0.05);
        }

        .ai-card-header {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            background: linear-gradient(90deg, rgba(86,69,212,0.07), rgba(123,63,242,0.04));
            border-bottom: 1px solid rgba(86,69,212,0.1);
            font-size: 13px;
            font-weight: 700;
            color: var(--notion-primary);
        }
        body.dark-mode .ai-card-header {
            background: rgba(86,69,212,0.1);
            color: #d6b6f6;
            border-bottom-color: rgba(123,63,242,0.2);
        }
        .ai-cache-badge {
            margin-left: auto;
            font-size: 10px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: var(--r-full);
            background: rgba(86,69,212,0.1);
            color: var(--notion-primary);
            border: 1px solid rgba(86,69,212,0.18);
        }
        body.dark-mode .ai-cache-badge {
            background: rgba(214,182,246,0.15);
            color: #d6b6f6;
            border-color: rgba(214,182,246,0.25);
        }

        .ai-card-body { padding: 14px 16px; }

        /* AI blocks — colored callouts */
        .ai-block {
            border-radius: var(--r-md);
            padding: 12px 14px;
            margin-bottom: 10px;
            font-size: 14px;
            line-height: 1.6;
        }
        .ai-block:last-child { margin-bottom: 0; }

        .ai-block-title {
            display: block;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            margin-bottom: 6px;
        }
        .ai-block-content { }
        .ai-block-content p { margin: 0; }

        /* Wrong callout */
        .ai-block-wrong {
            background: #fff1f2;
            border-left: 3px solid #f43f5e;
            color: #44111a;
        }
        .ai-block-wrong .ai-block-title { color: #be123c; }
        body.dark-mode .ai-block-wrong {
            background: rgba(244,63,94,0.1);
            color: #fecdd3;
        }

        /* Correct callout */
        .ai-block-correct {
            background: #f0fdf4;
            border-left: 3px solid #22c55e;
            color: #14532d;
        }
        .ai-block-correct .ai-block-title { color: #166534; }
        body.dark-mode .ai-block-correct {
            background: rgba(34,197,94,0.1);
            color: #bbf7d0;
        }

        /* Tip callout */
        .ai-block-tip {
            background: #fefce8;
            border-left: 3px solid #eab308;
            color: #3d2e00;
        }
        .ai-block-tip .ai-block-title { color: #854d0e; }
        body.dark-mode .ai-block-tip {
            background: rgba(234,179,8,0.1);
            color: #fef08a;
        }

        /* Markdown-rendered inline elements inside AI blocks */
        .ai-card strong, .ai-block strong {
            font-weight: 700;
            color: var(--notion-primary);
        }
        body.dark-mode .ai-card strong,
        body.dark-mode .ai-block strong { color: #d6b6f6; }

        .ai-card em, .ai-block em {
            font-style: italic;
            color: var(--notion-slate);
        }

        /* Bullet list styling inside AI */
        .ai-list {
            margin: 6px 0 0 4px;
            padding-left: 18px;
            list-style: disc;
            font-size: 14px;
            line-height: 1.65;
        }
        .ai-list li + li { margin-top: 3px; }

        /* Inline code */
        .ai-code-inline {
            background: rgba(86,69,212,0.08);
            color: var(--notion-primary);
            padding: 1px 5px;
            border-radius: var(--r-xs);
            font-family: SFMono-Regular, Consolas, 'Liberation Mono', Menlo, monospace;
            font-size: 0.85em;
            border: 1px solid rgba(86,69,212,0.14);
            word-break: break-all;
        }
        body.dark-mode .ai-code-inline {
            background: rgba(182,166,246,0.14);
            color: #d6b6f6;
            border-color: rgba(182,166,246,0.22);
        }

        /* Error box */
        .ai-error {
            padding: 12px 14px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: var(--r-md);
            color: #991b1b;
            font-size: 13px;
            line-height: 1.5;
        }
        body.dark-mode .ai-error {
            background: rgba(239,68,68,0.1);
            border-color: rgba(239,68,68,0.25);
            color: #f87171;
        }

        /* ============================================================
           AI CHAT
           ============================================================ */
        .ai-chat-container {
            margin-top: 0;
            border-top: 1px solid var(--notion-hairline);
            padding: 14px 16px 14px;
        }
        body.dark-mode .ai-chat-container {
            border-top-color: rgba(123,63,242,0.2);
        }

        .ai-chat-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--notion-steel);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .ai-chat-messages {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 14px;
            max-height: 260px;
            overflow-y: auto;
            padding: 2px 2px;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            scroll-behavior: smooth;
        }
        .ai-chat-messages::-webkit-scrollbar { width: 4px; }
        .ai-chat-messages::-webkit-scrollbar-track { background: transparent; }
        .ai-chat-messages::-webkit-scrollbar-thumb { background: var(--notion-hairline); border-radius: 4px; }

        /* Chat bubbles */
        .chat-bubble {
            max-width: 88%;
            padding: 9px 13px;
            border-radius: var(--r-md);
            font-size: 13.5px;
            line-height: 1.55;
            position: relative;
            animation: bubble-in 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            word-break: break-word;
        }
        @keyframes bubble-in {
            from { opacity: 0; transform: translateY(5px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .chat-bubble.user {
            align-self: flex-end;
            background: var(--notion-primary);
            color: #ffffff;
            border-bottom-right-radius: 3px;
            box-shadow: 0 1px 6px rgba(86,69,212,0.18);
        }
        .chat-bubble.user strong { color: #fff !important; }

        .chat-bubble.ai {
            align-self: flex-start;
            background: var(--notion-canvas);
            border: 1px solid var(--notion-hairline);
            color: var(--notion-charcoal);
            border-bottom-left-radius: 3px;
            box-shadow: var(--elev-1);
        }
        body.dark-mode .chat-bubble.ai {
            background: rgba(255,255,255,0.04);
            border-color: var(--notion-hairline);
            color: var(--notion-slate);
        }
        .chat-bubble.ai strong { color: var(--notion-primary); font-weight: 700; }
        body.dark-mode .chat-bubble.ai strong { color: #d6b6f6; }
        .chat-bubble.ai em { font-style: italic; }
        .chat-bubble.ai .ai-list { font-size: 13px; }

        /* Chat input area */
        .ai-chat-input-wrap {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }
        .ai-chat-input-row {
            display: flex;
            gap: 8px;
            align-items: stretch;
        }
        .ai-chat-input {
            flex: 1;
            padding: 11px 14px;
            border-radius: var(--r-md);
            border: 1.5px solid var(--notion-hairline-str);
            background: var(--notion-canvas);
            color: var(--notion-ink);
            font-family: 'Inter', inherit;
            font-size: 16px; /* prevent mobile auto-zoom */
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            box-sizing: border-box;
            min-height: 44px;
            -webkit-appearance: none;
            appearance: none;
        }
        body.dark-mode .ai-chat-input {
            background: rgba(255,255,255,0.04);
            border-color: var(--notion-hairline);
            color: var(--notion-charcoal);
        }
        .ai-chat-input:focus {
            border-color: var(--notion-primary);
            box-shadow: 0 0 0 3px rgba(86,69,212,0.14);
        }
        .ai-chat-input::placeholder { color: var(--notion-stone); }

        .btn-send-chat {
            background: var(--notion-primary);
            color: #fff;
            border: none;
            border-radius: var(--r-md);
            padding: 0 16px;
            font-family: 'Inter', inherit;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            min-height: 44px;
            min-width: 70px;
            white-space: nowrap;
            -webkit-tap-highlight-color: transparent;
            flex-shrink: 0;
        }
        .btn-send-chat:hover:not(:disabled) { background: var(--notion-primary-press); }
        .btn-send-chat:active:not(:disabled) { transform: scale(0.97); }
        .btn-send-chat:disabled {
            background: var(--notion-hairline);
            color: var(--notion-stone);
            cursor: not-allowed;
        }
        body.dark-mode .btn-send-chat:disabled {
            background: rgba(255,255,255,0.07);
        }

        /* Hide text label of send button on small screens */
        .send-text { }
        @media (max-width: 420px) {
            .send-text { display: none; }
            .btn-send-chat { min-width: 48px; padding: 0 12px; }
        }

        /* Chat footer: remaining count */
        .ai-chat-footer {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            font-size: 11px;
            color: var(--notion-stone);
        }
        .ai-chat-remaining { font-weight: 600; }

        /* Fatigue message */
        .ai-tutor-fatigue {
            display: flex;
            gap: 12px;
            background: rgba(221,91,0,0.06);
            border: 1px solid rgba(221,91,0,0.22);
            border-radius: var(--r-md);
            padding: 14px;
            animation: ai-fadein 0.3s ease;
        }
        body.dark-mode .ai-tutor-fatigue {
            background: rgba(221,91,0,0.1);
            border-color: rgba(221,91,0,0.25);
        }
        .fatigue-icon { font-size: 1.5rem; line-height: 1; flex-shrink: 0; }
        .fatigue-body strong {
            display: block;
            font-size: 13px;
            color: #dd5b00;
            margin-bottom: 4px;
            font-weight: 700;
        }
        .fatigue-body p {
            margin: 0;
            font-size: 12px;
            line-height: 1.55;
            color: var(--notion-slate);
        }

        /* ============================================================
           RESPONSIVE — Mobile / Android fixes
           ============================================================ */
        @media (max-width: 640px) {
            .result-hero { padding: 28px 18px 24px; border-radius: var(--r-lg); }
            .result-hero-btns { gap: 8px; }
            .btn-hero-primary, .btn-hero-secondary {
                font-size: 13px;
                padding: 10px 16px;
            }
            .review-card { padding: 16px 14px 14px; }
            .ai-chat-messages { max-height: 220px; }
            .chat-bubble { max-width: 92%; font-size: 13px; }
        }

        @media (max-width: 360px) {
            .result-score-display { letter-spacing: -1px; }
            .result-hero-btns { flex-direction: column; align-items: stretch; }
            .btn-hero-primary, .btn-hero-secondary { text-align: center; justify-content: center; }
        }
    </style>
</head>
<body class="<?= $isVipUser ? 'vip-user' : '' ?>">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }
    </script>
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
                <a href="index.php">Beranda</a>

                <!-- Dark mode toggle -->
                <button class="theme-toggle" id="themeBtn" aria-label="Ganti tema">
                    <svg class="icon-moon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg class="icon-sun"  viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </button>
            </nav>

            <!-- Mobile header actions -->
            <div class="mobile-header-actions">
                <button class="theme-toggle" id="themeBtnMobile" aria-label="Ganti tema">
                    <svg class="icon-moon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg class="icon-sun"  viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </button>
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
    </nav>

    <div class="container" style="margin-top: 24px; max-width: 700px; padding-bottom: 40px;">

        <!-- ═══ RESULT HERO CARD ═══ -->
        <div class="result-hero">
            <div class="result-hero-inner">
                <div class="result-hero-label">✦ Hasil Latihan</div>
                <div class="result-hero-project">
                    Project: <strong><?= htmlspecialchars($quiz['project_title']) ?></strong>
                </div>

                <div class="result-score-display">
                    <?= $earnedPoints ?>
                    <span class="result-score-denom">/ <?= $maxPoints ?></span>
                </div>

                <div>
                    <?php if ($isLulus): ?>
                        <span class="result-status-badge lulus">Selamat — Anda Lulus!</span>
                    <?php else: ?>
                        <span class="result-status-badge gagal">Maaf — Anda Tidak Lulus</span>
                    <?php endif; ?>
                </div>

                <div class="result-detail-text">
                    Jawaban benar: <strong style="color: gray;"><?= $benar ?></strong>
                    dari <strong style="color: gray;"><?= $totalSoal ?></strong> soal
                </div>

                <div class="result-hero-btns">
                    <a href="quiz.php?project_id=<?= $quiz['project_id'] ?>" class="btn-hero-primary">
                        🔄 Ulangi Latihan
                    </a>
                    <a href="index.php" class="btn-hero-secondary">
                         Beranda
                    </a>
                </div>
            </div>
        </div>

        <!-- ═══ PEMBAHASAN ═══ -->
        <div class="section-title">
            📋 Pembahasan Jawaban
        </div>

        <?php
        $no = 1;
        foreach ($allQuestions as $q):
            $detail      = $userAnswers[$q['id']] ?? null;
            $userLetter  = $detail['user'] ?? '-';
            $isCorrect   = $detail['is_correct'] ?? false;
            $correctLetter = $q['correct_answer'];

            // Ambil teks jawaban user
            $userText = '-';
            if ($userLetter === 'A') $userText = $q['option_a'];
            elseif ($userLetter === 'B') $userText = $q['option_b'];
            elseif ($userLetter === 'C') $userText = $q['option_c'];

            // Ambil teks jawaban benar
            $correctText = '';
            if ($correctLetter === 'A') $correctText = $q['option_a'];
            elseif ($correctLetter === 'B') $correctText = $q['option_b'];
            elseif ($correctLetter === 'C') $correctText = $q['option_c'];
        ?>
        <div class="review-card <?= $isCorrect ? 'correct' : 'wrong' ?>">
            <span class="review-badge <?= $isCorrect ? 'correct' : 'wrong' ?>">
                <?= $isCorrect ? '✅ Benar' : '❌ Salah' ?>
            </span>
            <div class="review-question">
                <span class="review-qnum"><?= $no ?>.</span>
                <?= nl2br(htmlspecialchars($q['question_text'])) ?>
            </div>

            <?php if ($q['question_type'] === 'image' && $q['media_file']): ?>
                <div style="margin-bottom: 12px;">
                    <img src="uploads/images/<?= htmlspecialchars($q['media_file']) ?>"
                         alt="Gambar soal"
                         style="max-width: 100%; max-height: 200px; border-radius: 8px; border: 1px solid var(--notion-hairline);">
                </div>
            <?php endif; ?>

            <div class="review-meta">
                <!-- Jawaban User -->
                <div class="review-answer <?= $isCorrect ? '' : 'wrong-ans' ?>">
                    <span class="review-answer-label">Jawaban Kamu (<?= htmlspecialchars($userLetter) ?>)</span>
                    <?= nl2br(htmlspecialchars($userText)) ?>
                </div>

                <!-- Jawaban Benar -->
                <div class="review-answer correct-ans">
                    <span class="review-answer-label">Kunci Jawaban (<?= htmlspecialchars($correctLetter) ?>)</span>
                    <?= nl2br(htmlspecialchars($correctText)) ?>
                </div>
            </div>

            <?php if (!$isCorrect && $isVipUser): ?>
                <!-- Tombol Tanya AI — hanya untuk VIP di soal yang salah -->
                <button
                    class="btn-ask-ai"
                    id="ask-btn-<?= $q['id'] ?>"
                    data-qid="<?= $q['id'] ?>"
                    data-user-answer="<?= htmlspecialchars($userLetter) ?>">
                    <span class="ai-spinner"></span>
                    <span class="btn-ask-ai-text">✨ Tanya AI</span>
                </button>
                <!-- Container penjelasan AI -->
                <div class="ai-explanation-wrap" id="ai-explain-<?= $q['id'] ?>" style="display:none;"></div>
            <?php endif; ?>

        </div>
        <?php
            $no++;
        endforeach;
        ?>
    </div>

    <footer class="main-footer">
        <p class="footer-text">Owner: <strong>Riyan [ IKUZE JAPAN ]</strong></p>
    </footer>

    <?php include_once 'popup-komunitas.php'; ?>

    <script>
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

    // ── Tanya AI & Follow-up Chat Logic ─────────────────────────────────
    document.querySelectorAll('.btn-ask-ai').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            const qid        = btn.dataset.qid;
            const userAnswer = btn.dataset.userAnswer;
            const wrap       = document.getElementById('ai-explain-' + qid);

            // Loading state
            btn.disabled = true;
            btn.classList.add('loading');
            const textEl = btn.querySelector('.btn-ask-ai-text');
            if (textEl) textEl.textContent = 'Memuat...';
            wrap.style.display = 'none';

            try {
                const form = new FormData();
                form.append('action', 'explain');
                form.append('question_id', qid);
                form.append('user_answer', userAnswer);

                const res  = await fetch('ask-ai.php', { method: 'POST', body: form });
                const data = await res.json();

                if (!data.success) {
                    wrap.innerHTML = '<div class="ai-error">⚠️ ' + (data.error || 'Gagal memuat penjelasan.') + '</div>';
                    wrap.style.display = 'block';
                    btn.disabled = false;
                    btn.classList.remove('loading');
                    if (textEl) textEl.textContent = '✨ Tanya AI';
                } else {
                    renderAiChat(qid, data);
                    btn.style.display = 'none';
                }
            } catch(e) {
                wrap.innerHTML = '<div class="ai-error">⚠️ Koneksi gagal. Coba lagi.</div>';
                wrap.style.display = 'block';
                btn.disabled = false;
                btn.classList.remove('loading');
                if (textEl) textEl.textContent = '✨ Tanya AI';
            }
        });
    });

    function renderAiChat(qid, data) {
        const wrap = document.getElementById('ai-explain-' + qid);

        const cacheTag = data.fromCache
            ? '<span class="ai-cache-badge">⚡ Cache</span>'
            : '';

        wrap.innerHTML = `
            <div class="ai-card">
                <div class="ai-card-header">
                    <span>🤖 Penjelasan AI</span>
                    ${cacheTag}
                </div>
                <div class="ai-card-body">
                    ${data.html}
                </div>
                <div class="ai-chat-container">
                    <div class="ai-chat-title">💬 Diskusi Lanjutan</div>
                    <div class="ai-chat-messages" id="ai-chat-msgs-${qid}"></div>
                    <div class="ai-chat-input-wrap" id="ai-chat-input-wrap-${qid}"></div>
                </div>
            </div>
        `;

        wrap.style.display = 'block';

        // Render existing chat history
        const msgsContainer = document.getElementById(`ai-chat-msgs-${qid}`);
        if (data.chats && data.chats.length > 0) {
            data.chats.forEach(chat => {
                appendChatBubble(msgsContainer, 'user', escapeHtml(chat.user_message));
                appendChatBubble(msgsContainer, 'ai', chat.ai_response);
            });
        }

        updateChatControl(qid, data.remaining);
        scrollToBottom(msgsContainer);
    }

    function appendChatBubble(container, sender, html) {
        const bubble = document.createElement('div');
        bubble.className = `chat-bubble ${sender}`;
        bubble.innerHTML = html;
        container.appendChild(bubble);
    }

    function scrollToBottom(container) {
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    }

    function updateChatControl(qid, remaining) {
        const inputWrap = document.getElementById(`ai-chat-input-wrap-${qid}`);
        if (!inputWrap) return;

        if (remaining <= 0) {
            inputWrap.innerHTML = `
                <div class="ai-tutor-fatigue">
                    <div class="fatigue-body">
                        <strong>Wah, tutor kamu sudah banyak banget ngasih penjelasan nih!</strong>
                        <p>Untuk soal ini kita sudah berdiskusi cukup panjang. Supaya ilmunya lebih melekat, coba dulu hafalkan dan kerjakan soal serupa ya! Kamu pasti bisa 💪</p>
                    </div>
                </div>
            `;
        } else {
            inputWrap.innerHTML = `
                <div class="ai-chat-input-row">
                    <input
                        type="text"
                        class="ai-chat-input"
                        id="chat-in-${qid}"
                        placeholder="Tanyakan bagian yang belum dipahami..."
                        autocomplete="off"
                        inputmode="text"
                    />
                    <button class="btn-send-chat" id="chat-send-${qid}" onclick="sendFollowUpChat(${qid})">
                        <span class="send-text">Kirim</span>
                        <span>➤</span>
                    </button>
                </div>
                <div class="ai-chat-footer">
                    <span class="ai-chat-remaining" id="chat-rem-${qid}">Sisa: ${remaining}/3 pertanyaan</span>
                </div>
            `;

            const inputField = document.getElementById(`chat-in-${qid}`);
            if (inputField) {
                inputField.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        sendFollowUpChat(qid);
                    }
                });
            }
        }
    }

    window.sendFollowUpChat = async function(qid) {
        const inputField = document.getElementById(`chat-in-${qid}`);
        const sendBtn    = document.getElementById(`chat-send-${qid}`);
        if (!inputField || !sendBtn) return;

        const msgText = inputField.value.trim();
        if (!msgText) return;

        // Disable inputs
        inputField.disabled = true;
        sendBtn.disabled    = true;
        sendBtn.innerHTML   = '<span class="send-text">Mengirim</span> ⏳';

        const msgsContainer = document.getElementById(`ai-chat-msgs-${qid}`);

        // Append user message immediately
        appendChatBubble(msgsContainer, 'user', escapeHtml(msgText));
        scrollToBottom(msgsContainer);

        try {
            const form = new FormData();
            form.append('action', 'chat');
            form.append('question_id', qid);
            form.append('message', msgText);

            const res  = await fetch('ask-ai.php', { method: 'POST', body: form });
            const data = await res.json();

            if (data.success) {
                appendChatBubble(msgsContainer, 'ai', data.reply);
                scrollToBottom(msgsContainer);

                inputField.value    = '';
                inputField.disabled = false;
                sendBtn.disabled    = false;
                sendBtn.innerHTML   = '<span class="send-text">Kirim</span> 🚀';

                updateChatControl(qid, data.remaining);

                const newInput = document.getElementById(`chat-in-${qid}`);
                if (newInput) newInput.focus();

            } else if (data.fatigue) {
                const inputWrap = document.getElementById(`ai-chat-input-wrap-${qid}`);
                if (inputWrap) inputWrap.innerHTML = data.html;

            } else {
                appendChatBubble(msgsContainer, 'ai', `⚠️ ${data.error || 'Gagal mengirim pesan.'}`);
                scrollToBottom(msgsContainer);
                inputField.disabled = false;
                sendBtn.disabled    = false;
                sendBtn.innerHTML   = '<span class="send-text">Kirim</span> 🚀';
            }
        } catch (e) {
            appendChatBubble(msgsContainer, 'ai', '⚠️ Koneksi gagal. Coba lagi.');
            scrollToBottom(msgsContainer);
            inputField.disabled = false;
            sendBtn.disabled    = false;
            sendBtn.innerHTML   = '<span class="send-text">Kirim</span> 🚀';
        }
    }

    function escapeHtml(string) {
        return String(string)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
    </script>
</body>
</html>
