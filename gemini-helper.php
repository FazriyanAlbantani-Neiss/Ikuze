<?php
// gemini-helper.php — Gemini API helper dengan fallback multi API-key
// Settings dibaca dari tabel `settings` (key_name / value)

function getGeminiSettings(PDO $pdo): array {
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = ? LIMIT 1");

    $stmt->execute(['gemini_api_keys']);
    $keysRaw = $stmt->fetchColumn();
    $apiKeys = $keysRaw
        ? array_values(array_filter(array_map('trim', explode("\n", $keysRaw))))
        : [];

    $stmt->execute(['gemini_model']);
    $model = $stmt->fetchColumn() ?: 'gemini-2.5-flash-lite';

    return ['apiKeys' => $apiKeys, 'model' => $model];
}

/**
 * Panggil Gemini API.
 * Jika satu key gagal, otomatis coba key berikutnya (fallback).
 *
 * @param PDO    $pdo
 * @param string $prompt
 * @param bool   $useFallback
 * @param int    $maxTokens   Batas token output (default 400; gunakan 200 untuk chat hemat)
 * @return string   Teks jawaban dari Gemini
 * @throws RuntimeException jika semua key gagal
 */
function callGemini(PDO $pdo, string $prompt, bool $useFallback = true, int $maxTokens = 400): string
{
    $cfg     = getGeminiSettings($pdo);
    $apiKeys = $cfg['apiKeys'];
    $model   = $cfg['model'];

    if (empty($apiKeys)) {
        throw new RuntimeException('Gemini API key belum dikonfigurasi di halaman admin.');
    }

    $payload = [
        'contents' => [
            [
                'role'  => 'user',
                'parts' => [['text' => $prompt]],
            ]
        ],
        'generationConfig' => [
            'temperature'     => 0.4,
            'maxOutputTokens' => $maxTokens,
        ],
    ];
    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);

    $lastError = '';
    foreach ($apiKeys as $key) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}";
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonPayload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if ($text !== null) {
                return trim($text);
            }
        }

        // Catat error terakhir, lanjut ke key berikutnya
        $errData   = json_decode($response ?? '', true);
        $lastError = $errData['error']['message'] ?? "HTTP {$httpCode}";

        if (!$useFallback) break;
    }

    throw new RuntimeException("Semua Gemini API key gagal. Error terakhir: {$lastError}");
}
