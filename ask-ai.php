<?php
// ask-ai.php — Endpoint AJAX untuk fitur Tanya AI (khusus VIP)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/gemini-helper.php';

header('Content-Type: application/json; charset=utf-8');

// ──────────────────────────────────────────────────────
// 1. Validasi sesi VIP
// ──────────────────────────────────────────────────────
$vipMember = appRequireVipSession($pdo);
if (!$vipMember) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Akses hanya untuk member VIP.']);
    exit;
}

// ──────────────────────────────────────────────────────
// 2. Tentukan action: 'explain' (pertama) atau 'chat' (tindak lanjut)
// ──────────────────────────────────────────────────────
$action     = trim($_POST['action'] ?? 'explain');   // 'explain' | 'chat'
$questionId = (int)($_POST['question_id'] ?? 0);
$userLetter = strtoupper(trim($_POST['user_answer'] ?? ''));
$chatMessage = trim($_POST['message'] ?? '');

const MAX_FOLLOWUP = 3;

// ──────────────────────────────────────────────────────
// 3. Validasi input dasar
// ──────────────────────────────────────────────────────
if ($questionId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Input tidak valid.']);
    exit;
}

if ($action === 'explain' && !in_array($userLetter, ['A', 'B', 'C'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Input tidak valid.']);
    exit;
}

if ($action === 'chat' && ($chatMessage === '' || mb_strlen($chatMessage) > 300)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Pesan tidak valid (maks 300 karakter).']);
    exit;
}

// ──────────────────────────────────────────────────────
// 4. Ambil detail soal
// ──────────────────────────────────────────────────────
$stmt = $pdo->prepare('SELECT * FROM questions WHERE id = ? LIMIT 1');
$stmt->execute([$questionId]);
$q = $stmt->fetch();

if (!$q) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Soal tidak ditemukan.']);
    exit;
}

$optMap        = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c']];
$correctLetter = $q['correct_answer'];
$correctText   = $optMap[$correctLetter] ?? '-';

// ──────────────────────────────────────────────────────
// 5. Cek jumlah follow-up chat yang sudah dilakukan
// ──────────────────────────────────────────────────────
$cntStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM vip_ai_chats
     WHERE vip_member_id = ? AND question_id = ?'
);
$cntStmt->execute([$vipMember['id'], $questionId]);
$chatCount = (int)$cntStmt->fetchColumn();

$remaining = MAX_FOLLOWUP - $chatCount;

// ═══════════════════════════════════════════════════════
// ACTION: explain — penjelasan pertama (gunakan cache)
// ═══════════════════════════════════════════════════════
if ($action === 'explain') {

    // Cek cache
    $stmt = $pdo->prepare(
        'SELECT explanation_text FROM vip_ai_explanations
         WHERE vip_member_id = ? AND question_id = ? LIMIT 1'
    );
    $stmt->execute([$vipMember['id'], $questionId]);
    $cached = $stmt->fetchColumn();

    if ($cached !== false) {
        $histStmt = $pdo->prepare(
            'SELECT user_message, ai_response FROM vip_ai_chats
             WHERE vip_member_id = ? AND question_id = ?
             ORDER BY chat_number ASC'
        );
        $histStmt->execute([$vipMember['id'], $questionId]);
        $history = $histStmt->fetchAll();

        foreach ($history as &$h) {
            $h['ai_response'] = parseMarkdownToHtml($h['ai_response']);
        }
        unset($h);

        echo json_encode([
            'success'   => true,
            'html'      => buildExplanationHtml($cached),
            'fromCache' => true,
            'remaining' => $remaining,
            'chats'     => $history
        ]);
        exit;
    }

    // Bangun prompt
    $userText = $optMap[$userLetter] ?? '-';
    $prompt = <<<PROMPT
Kamu adalah tutor bahasa Jepang. Jawab HANYA dengan format yang ditentukan, tanpa basa-basi.

SOAL:
{$q['question_text']}

JAWABAN USER (SALAH): {$userLetter}. {$userText}
JAWABAN BENAR       : {$correctLetter}. {$correctText}

FORMAT RESPONS (ikuti persis):
❌ KENAPA SALAH:
[1-2 kalimat singkat kenapa jawaban user salah]

✅ KENAPA BENAR:
[1-2 kalimat singkat kenapa jawaban {$correctLetter} benar]

💡 TIPS:
[1 kalimat tips agar tidak salah lagi]
PROMPT;

    // Panggil Gemini
    try {
        $rawText = callGemini($pdo, $prompt, true);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => '[ Mohon maaf saat ini AI sedang sibuk ]']);
        exit;
    }

    // Simpan ke cache
    try {
        $cfg   = getGeminiSettings($pdo);
        $model = $cfg['model'];
        $stmt  = $pdo->prepare(
            'INSERT INTO vip_ai_explanations
             (vip_member_id, question_id, explanation_text, model_used, fallback_used)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$vipMember['id'], $questionId, $rawText, $model, false]);
    } catch (Throwable $e) { /* cache fail — bukan masalah kritis */ }

    echo json_encode([
        'success'   => true,
        'html'      => buildExplanationHtml($rawText),
        'fromCache' => false,
        'remaining' => $remaining,
        'chats'     => [],
    ]);
    exit;
}

// ═══════════════════════════════════════════════════════
// ACTION: chat — pertanyaan lanjutan
// ═══════════════════════════════════════════════════════
if ($action === 'chat') {

    // ── Cek batas (5 follow-up per soal) ──
    if ($chatCount >= MAX_FOLLOWUP) {
        echo json_encode([
            'success'  => false,
            'fatigue'  => true,
            'remaining'=> 0,
            'html'     => '<div class="ai-tutor-fatigue">
                <div class="fatigue-icon">🤖💤</div>
                <div class="fatigue-body">
                    <strong>Wah, tutor kamu sudah banyak banget ngasih penjelasan nih!</strong>
                    <p>Untuk soal ini kita sudah berdiskusi cukup panjang. Supaya ilmunya lebih melekat,
                    coba dulu hafalkan dan kerjakan soal serupa ya! Kamu pasti bisa 💪</p>
                </div>
            </div>',
        ]);
        exit;
    }

    // ── Ambil riwayat 2 chat terakhir saja (hemat token) ──
    $histStmt = $pdo->prepare(
        'SELECT user_message, ai_response FROM vip_ai_chats
         WHERE vip_member_id = ? AND question_id = ?
         ORDER BY chat_number DESC LIMIT 2'
    );
    $histStmt->execute([$vipMember['id'], $questionId]);
    // Balikkan urutan agar kronologis
    $history = array_reverse($histStmt->fetchAll());

    $historyText = '';
    foreach ($history as $h) {
        // Potong jawaban AI di history agar tidak membengkak (maks 200 karakter)
        $trimmedAi = mb_substr($h['ai_response'], 0, 200);
        $historyText .= "S: " . $h['user_message'] . "\nT: " . $trimmedAi . "\n";
    }

    // ── Prompt super ringkas — hemat token maksimal ──
    $prompt = <<<PROMPT
Tutor bahasa Jepang. Jawab singkat (maks 2 kalimat), ramah, bahasa Indonesia.
SOAL: {$q['question_text']}
JWB BENAR: {$correctLetter}. {$correctText}
{$historyText}PERTANYAAN: {$chatMessage}
PROMPT;

    // ── Panggil Gemini dengan token output dibatasi ──
    try {
        $aiReply = callGemini($pdo, $prompt, true, 200);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => '[ Mohon maaf saat ini AI sedang sibuk ]']);
        exit;
    }

    // ── Simpan ke log chat ──
    try {
        $ins = $pdo->prepare(
            'INSERT INTO vip_ai_chats
             (vip_member_id, question_id, chat_number, user_message, ai_response, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $ins->execute([$vipMember['id'], $questionId, $chatCount + 1, $chatMessage, $aiReply]);
    } catch (Throwable $e) { /* log fail — bukan kritis */ }

    $remaining = MAX_FOLLOWUP - ($chatCount + 1);

    echo json_encode([
        'success'   => true,
        'reply'     => parseMarkdownToHtml($aiReply),
        'remaining' => $remaining,
    ]);
    exit;
}

// ── Fallback ──
http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Action tidak dikenal.']);
exit;

// ──────────────────────────────────────────────────────
// Helper: Render inline markdown (bold, italic, code)
// ──────────────────────────────────────────────────────
function renderInlineMarkdown(string $text): string
{
    // Bold: **text** or __text__
    $text = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/__(.*?)__/s', '<strong>$1</strong>', $text);
    // Italic: *text* or _text_ (only single)
    $text = preg_replace('/(?<!\*)\*(?!\*)(.*?)(?<!\*)\*(?!\*)/s', '<em>$1</em>', $text);
    $text = preg_replace('/(?<!_)_(?!_)(.*?)(?<!_)_(?!_)/s', '<em>$1</em>', $text);
    // Inline code: `code`
    $text = preg_replace('/`(.*?)`/s', '<code class="ai-code-inline">$1</code>', $text);
    return $text;
}

// ──────────────────────────────────────────────────────
// Helper: Render bullet list lines into <ul><li>
// ──────────────────────────────────────────────────────
function renderLists(string $text): string
{
    // Match bullet lines: lines starting with -, *, or •
    $lines  = explode("\n", $text);
    $output = [];
    $inList = false;

    foreach ($lines as $line) {
        if (preg_match('/^[\s]*[-*•]\s+(.+)/', $line, $m)) {
            if (!$inList) {
                $output[] = '<ul class="ai-list">';
                $inList = true;
            }
            $output[] = '<li>' . renderInlineMarkdown(htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8')) . '</li>';
        } else {
            if ($inList) {
                $output[] = '</ul>';
                $inList = false;
            }
            $output[] = $line;
        }
    }

    if ($inList) {
        $output[] = '</ul>';
    }

    return implode("\n", $output);
}

// ──────────────────────────────────────────────────────
// Helper: render teks AI menjadi HTML premium
// ──────────────────────────────────────────────────────
function buildExplanationHtml(string $text): string
{
    // Escape HTML first
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    // Apply inline markdown (bold/italic/code) before block matching
    $text = renderInlineMarkdown($text);

    // Normalize block markers — strip accidental bold wrapping like **❌ KENAPA SALAH:**
    // Pattern matches with flexible spacing and optional markdown bold around the emoji/label
    $text = preg_replace(
        '/(?:\*\*)?\s*❌\s*KENAPA\s*SALAH\s*:?\s*(?:\*\*)?(.*?)(?=(?:\*\*)?\s*✅|(?:\*\*)?\s*💡|$)/si',
        '<div class="ai-block ai-block-wrong"><span class="ai-block-title">❌ Kenapa Salah</span><div class="ai-block-content">$1</div></div>',
        $text
    );
    $text = preg_replace(
        '/(?:\*\*)?\s*✅\s*KENAPA\s*BENAR\s*:?\s*(?:\*\*)?(.*?)(?=(?:\*\*)?\s*💡|$)/si',
        '<div class="ai-block ai-block-correct"><span class="ai-block-title">✅ Kenapa Benar</span><div class="ai-block-content">$1</div></div>',
        $text
    );
    $text = preg_replace(
        '/(?:\*\*)?\s*💡\s*TIPS?\s*:?\s*(?:\*\*)?(.*?)$/si',
        '<div class="ai-block ai-block-tip"><span class="ai-block-title">💡 Tips</span><div class="ai-block-content">$1</div></div>',
        $text
    );

    // Convert line breaks to <br> but NOT inside div blocks
    // First, preserve block divs, then nl2br the rest
    $text = preg_replace('/(<\/div>)\s*\n/', '$1', $text);
    $text = nl2br($text);

    // Clean up <br /> immediately after opening block tags
    $text = preg_replace('/(<div[^>]*>)\s*(<br\s*\/?>)+/', '$1', $text);
    // Clean up <br /> immediately before closing block tags
    $text = preg_replace('/(<br\s*\/?>)+\s*(<\/div>)/', '$2', $text);

    return $text;
}

// ──────────────────────────────────────────────────────
// Helper: parse Markdown ke HTML untuk chat reply
// ──────────────────────────────────────────────────────
function parseMarkdownToHtml(string $text): string
{
    // Escape HTML
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    // Process bullet lists first
    $text = renderLists($text);

    // Apply inline markdown
    $text = renderInlineMarkdown($text);

    // Convert line breaks to <br>, but clean up around block tags
    $text = nl2br($text);
    $text = preg_replace('/(<br\s*\/?>)+\s*(<\/?(?:ul|li|div)[^>]*>)/', '$2', $text);
    $text = preg_replace('/(<\/?(?:ul|li|div)[^>]*>)\s*(<br\s*\/?>)+/', '$1', $text);

    return $text;
}
