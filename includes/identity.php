<?php
declare(strict_types=1);

function ypc_db(array $config): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $db = $config['db'];
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['name'], $db['charset'] ?? 'utf8mb4');
    return $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function ypc_start_session(array $config): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_name($config['session_name'] ?? 'YPCSESSID');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => (bool)($config['session_secure'] ?? true),
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

function ypc_csrf(): string {
    if (empty($_SESSION['ypc_csrf'])) $_SESSION['ypc_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['ypc_csrf'];
}

function ypc_verify_csrf(): void {
    if (!hash_equals($_SESSION['ypc_csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Your session security token expired. Refresh and try again.');
    }
}

function ypc_audit(PDO $pdo, ?int $userId, string $username, string $event): void {
    $q = $pdo->prepare('INSERT INTO ypc_login_audit (ypc_user_id, username_attempted, event_type, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
    $q->execute([$userId, $username, $event, $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
}

function ypc_require_https(array $config): void {
    if (!empty($config['https_required']) && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
        http_response_code(400); exit('HTTPS is required for YPC Portal sign-in.');
    }
}

function ypc_h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
