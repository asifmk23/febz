<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (!isWorldUnlocked()) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized access.'], 401);
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verifyCsrf((string)$csrf)) {
    jsonResponse(['ok' => false, 'error' => 'Invalid CSRF token.'], 403);
}

$action = (string)($data['action'] ?? '');

if ($action === 'unlock_card') {
    $cardId = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($data['card_id'] ?? ''));
    if ($cardId !== '') {
        if (empty($_SESSION['unlocked_cards']) || !is_array($_SESSION['unlocked_cards'])) {
            $_SESSION['unlocked_cards'] = [];
        }
        if (!in_array($cardId, $_SESSION['unlocked_cards'], true)) {
            $_SESSION['unlocked_cards'][] = $cardId;
        }
    }
    jsonResponse([
        'ok'             => true,
        'unlocked_cards' => array_values($_SESSION['unlocked_cards'] ?? []),
    ]);
}

if ($action === 'reset_journey') {
    $_SESSION['unlocked_cards'] = [];
    $welcomeOnceToken = bin2hex(random_bytes(16));
    $dashboardOnceToken = bin2hex(random_bytes(16));
    $_SESSION['welcome_once_token'] = $welcomeOnceToken;
    $_SESSION['dashboard_once_token'] = $dashboardOnceToken;
    $_SESSION['api_unlocked_visit'] = true;

    jsonResponse([
        'ok'       => true,
        'redirect' => 'index.php?enter=' . $welcomeOnceToken,
    ]);
}

jsonResponse(['ok' => false, 'error' => 'Unknown action.'], 400);
