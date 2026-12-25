<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verifyCsrf((string)$csrf)) {
    jsonResponse(['ok' => false, 'error' => 'Security session expired. Please refresh the page and try again.'], 403);
}

$action = (string)($data['action'] ?? 'unlock');
$pdo = getDb();

if ($action === 'lock') {
    unset(
        $_SESSION['febeena_unlocked'],
        $_SESSION['api_unlocked_visit'],
        $_SESSION['welcome_once_token'],
        $_SESSION['dashboard_once_token'],
        $_SESSION['unlocked_cards']
    );
    jsonResponse(['ok' => true]);
}

// Rate limit: max 8 failed attempts within 10 minutes per IP
$ip = clientIp();
$windowStart = time() - 600;

$cleanupStmt = $pdo->prepare('DELETE FROM auth_attempts WHERE attempted_at < :cutoff');
$cleanupStmt->execute([':cutoff' => time() - 3600]);

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM auth_attempts WHERE ip_address = :ip AND attempt_type = :type AND attempted_at >= :win');
$countStmt->execute([':ip' => $ip, ':type' => 'secret', ':win' => $windowStart]);
$recentFailures = (int)$countStmt->fetchColumn();

if ($recentFailures >= 8) {
    jsonResponse([
        'ok'    => false,
        'error' => 'Too many secret key attempts. Please wait a few minutes and try gently again. ❤️'
    ], 429);
}

$secretKey = trim((string)($data['secret_key'] ?? ''));
if ($secretKey === '') {
    jsonResponse(['ok' => false, 'error' => 'Please enter your secret key to unlock your world. ❤️'], 400);
}

$settings = getAllSettings($pdo);
$storedHash = $settings['secret_access_hash'] ?? '';

if ($storedHash === '' || !password_verify($secretKey, $storedHash)) {
    $logStmt = $pdo->prepare('INSERT INTO auth_attempts (ip_address, attempt_type, attempted_at) VALUES (:ip, :type, :now)');
    $logStmt->execute([':ip' => $ip, ':type' => 'secret', ':now' => time()]);

    // Subtle human delay to deter automated guessing
    usleep(250000);
    jsonResponse([
        'ok'    => false,
        'error' => "Hmm... that isn't the secret key yet. Try the special key meant just for you. ❤️"
    ], 401);
}

// Authenticated! Clear failure log & regenerate session ID to prevent session fixation
$clearStmt = $pdo->prepare('DELETE FROM auth_attempts WHERE ip_address = :ip AND attempt_type = :type');
$clearStmt->execute([':ip' => $ip, ':type' => 'secret']);

session_regenerate_id(true);

// Issue strict one-time navigation tokens so EVERY fresh open/reload asks for the PIN again
$welcomeOnceToken = bin2hex(random_bytes(16));
$dashboardOnceToken = bin2hex(random_bytes(16));

$_SESSION['welcome_once_token'] = $welcomeOnceToken;
$_SESSION['dashboard_once_token'] = $dashboardOnceToken;
$_SESSION['api_unlocked_visit'] = true;
$_SESSION['unlocked_at'] = time();
$_SESSION['unlocked_cards'] = [];

$unlockMessage = $settings['unlock_message']
    ?? "Finally! You're here. I've been waiting to show you something special. ❤️";

jsonResponse([
    'ok'             => true,
    'unlock_message' => $unlockMessage,
    'redirect'       => 'index.php?enter=' . $welcomeOnceToken,
    'csrf_token'     => csrfToken(),
]);
