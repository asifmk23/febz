<?php
declare(strict_types=1);

/**
 * Core Configuration, Security Headers, HTTPS Enforcement & Session Management
 * Project: A Little World Made for Febeena ❤️
 */

define('APP_NAME', 'A Little World Made for Febeena');
define('BASE_PATH', dirname(__DIR__));
define('UPLOADS_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Database Credentials (override via environment variables or config/db.local.php)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'febeena_world');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Allow seamless local SQLite fallback ONLY on localhost if MySQL daemon is offline
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$hostOnly = strtolower( explode(':', $httpHost)[0] );
$isLocalhost = in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true) || PHP_SAPI === 'cli';
define('IS_LOCALHOST', $isLocalhost);
define('ALLOW_SQLITE_FALLBACK', $isLocalhost);

// Determine HTTPS status (direct TLS or reverse proxy SSL termination)
$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
);
define('IS_HTTPS', $isHttps);

// Enforce HTTPS on production servers (skip CLI & localhost dev)
if (!IS_LOCALHOST && !IS_HTTPS && PHP_SAPI !== 'cli') {
    $redirectUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: ' . $redirectUrl, true, 301);
    exit;
}

// Security Headers
if (!headers_sent() && PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
    if (IS_HTTPS) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

// Secure PHP Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_name('FEBEENA_WORLD_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => IS_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Generate or return existing CSRF token for the active session
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

/**
 * Constant-time CSRF validation (reads header X-CSRF-Token or POST csrf_token)
 */
function verifyCsrf(?string $token = null): bool
{
    if ($token === null) {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    }
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string)$_SESSION['csrf_token'], $token);
}

/**
 * Safe HTML output escaping helper
 */
function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Send JSON API response and terminate cleanly
 */
function jsonResponse(array $payload, int $statusCode = 200): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Check whether an active unlocked page visit is authorized for in-page API calls
 * (Note: Page loads themselves consume one-time tokens so every fresh open asks for the PIN)
 */
function isWorldUnlocked(): bool
{
    return !empty($_SESSION['api_unlocked_visit']);
}

/**
 * Check whether Administrator is authenticated
 */
function isAdminAuthenticated(): bool
{
    return !empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_username']);
}

/**
 * Retrieve client IP safely for rate-limiting
 */
function clientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return substr(preg_replace('/[^0-9a-fA-F:\.]/', '', $ip) ?: '127.0.0.1', 0, 64);
}
