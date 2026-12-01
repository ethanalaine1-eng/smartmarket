<?php
/**
 * Authentication, Session Hardening, Security Headers, Rate Limiting, CSRF & RBAC
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline'; " .
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
        "font-src 'self' https://fonts.gstatic.com; " .
        "img-src 'self' data:; " .
        "frame-ancestors 'none'; base-uri 'self'; form-action 'self'"
    );
}

function is_https_request(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
}

function start_app_session(): void
{
    send_security_headers();

    if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
        session_name('maseno_market_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => is_https_request(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Enforce 2-hour idle session timeout
        $now = time();
        if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > 7200) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = $now;
    }
}

function sanitize_local_redirect(?string $target, string $fallback = 'index.php'): string
{
    $target = trim((string)$target);
    if ($target === '' || preg_match('/[\r\n\0\\\\]/', $target)) {
        return $fallback;
    }
    if (str_starts_with($target, '//')) {
        return $fallback;
    }

    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return $fallback;
    }

    $path = ltrim($parts['path'] ?? '', '/');
    if ($path === '' || !preg_match('/^[a-zA-Z0-9_\-\/]+\.php$/', $path)) {
        return $fallback;
    }

    return isset($parts['query']) ? ($path . '?' . $parts['query']) : $path;
}

function current_user(): ?array
{
    start_app_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if ($cached !== null && (int)$cached['user_id'] === (int)$_SESSION['user_id']) {
        return $cached;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, email, phone, role, status, campus_location, bio, is_verified, created_at
         FROM users WHERE user_id = ? LIMIT 1'
    );
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id']);
        return null;
    }

    $cached = $user;
    return $user;
}

function login_user(array $user): void
{
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['user_id'];
    $_SESSION['last_activity'] = time();
}

function logout_user(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): void
{
    start_app_session();
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        set_flash('error', 'Your session expired or the form token was invalid. Please try again.');
        $safeTarget = sanitize_local_redirect($_SERVER['HTTP_REFERER'] ?? 'index.php', 'index.php');
        header('Location: ' . $safeTarget);
        exit;
    }
}

function login_attempt_key(string $email, string $ip): string
{
    return hash('sha256', strtolower(trim($email)) . '|' . $ip);
}

function check_login_rate_limit(PDO $pdo, string $email, string $ip): ?int
{
    $key = login_attempt_key($email, $ip);
    $stmt = $pdo->prepare('SELECT attempts, first_attempt_at, locked_until FROM login_attempts WHERE attempt_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $now = time();
    if ((int)$row['locked_until'] > $now) {
        return (int)$row['locked_until'] - $now;
    }

    return null;
}

function record_failed_login(PDO $pdo, string $email, string $ip): void
{
    $key = login_attempt_key($email, $ip);
    $now = time();
    $windowSeconds = 600; // 10 minutes
    $maxAttempts = 5;

    $stmt = $pdo->prepare('SELECT attempts, first_attempt_at FROM login_attempts WHERE attempt_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();

    if (!$row || ($now - (int)$row['first_attempt_at']) > $windowSeconds) {
        $attempts = 1;
        $firstAttempt = $now;
    } else {
        $attempts = (int)$row['attempts'] + 1;
        $firstAttempt = (int)$row['first_attempt_at'];
    }

    $lockedUntil = ($attempts >= $maxAttempts) ? ($now + $windowSeconds) : 0;

    $del = $pdo->prepare('DELETE FROM login_attempts WHERE attempt_key = ?');
    $del->execute([$key]);
    $ins = $pdo->prepare('INSERT INTO login_attempts (attempt_key, attempts, first_attempt_at, locked_until) VALUES (?, ?, ?, ?)');
    $ins->execute([$key, $attempts, $firstAttempt, $lockedUntil]);
}

function clear_login_rate_limit(PDO $pdo, string $email, string $ip): void
{
    $key = login_attempt_key($email, $ip);
    $pdo->prepare('DELETE FROM login_attempts WHERE attempt_key = ?')->execute([$key]);
}

function set_flash(string $type, string $message): void
{
    start_app_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function consume_flashes(): array
{
    start_app_session();
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function require_login(string $redirect = 'login.php'): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        $safeNext = sanitize_local_redirect($_SERVER['REQUEST_URI'] ?? 'index.php', 'index.php');
        header('Location: ' . $redirect . '?next=' . urlencode($safeNext));
        exit;
    }
    return $user;
}

function require_role(array $allowedRoles): array
{
    $user = require_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        set_flash('error', 'You do not have permission to access that page.');
        header('Location: index.php');
        exit;
    }
    return $user;
}

function unread_message_count(int $userId): int
{
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
