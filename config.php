<?php
// Konfigurasi Database
$host = 'localhost';
$dbname = 'ikuze-apps';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Base URL (auto detect)
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
$baseUrl = rtrim($baseUrl, '/');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function appRandomToken(int $length = 32): string
{
    return bin2hex(random_bytes((int) ceil($length / 2)));
}

function appClientSignature(): string
{
    return hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . '|' . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
}

function appRequireVipSession(PDO $pdo): ?array
{
    if (empty($_SESSION['vip_user_id']) || empty($_SESSION['vip_session_token'])) {
        if (!empty($_COOKIE['vip_remember_user']) && !empty($_COOKIE['vip_remember_token'])) {
            $_SESSION['vip_user_id'] = (int)$_COOKIE['vip_remember_user'];
            $_SESSION['vip_session_token'] = $_COOKIE['vip_remember_token'];
        } else {
            return null;
        }
    }

    $stmt = $pdo->prepare("SELECT id, email, session_token, is_active FROM vip_members WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['vip_user_id']]);
    $member = $stmt->fetch();

    if (!$member || !(int)$member['is_active']) {
        unset($_SESSION['vip_user_id'], $_SESSION['vip_session_token']);
        setcookie('vip_remember_user', '', time() - 3600, '/');
        setcookie('vip_remember_token', '', time() - 3600, '/');
        return null;
    }

    if (!hash_equals((string) $member['session_token'], (string) $_SESSION['vip_session_token'])) {
        unset($_SESSION['vip_user_id'], $_SESSION['vip_session_token']);
        setcookie('vip_remember_user', '', time() - 3600, '/');
        setcookie('vip_remember_token', '', time() - 3600, '/');
        return null;
    }

    return $member;
}

function appLogVisit(PDO $pdo, ?int $userId = null): void
{
    $sessionId = session_id();
    if (!$sessionId) {
        return;
    }

    $page = $_SERVER['REQUEST_URI'] ?? '/';
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

    try {
        $stmt = $pdo->prepare("INSERT INTO page_visits (session_id, user_id, page_path, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$sessionId, $userId, $page, $ip, $ua]);
    } catch (Throwable $e) {
        // Jangan hentikan aplikasi kalau analytics gagal.
    }
}
