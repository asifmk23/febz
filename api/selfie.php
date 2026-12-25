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
    jsonResponse(['ok' => false, 'error' => 'Invalid payload.'], 400);
}

$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verifyCsrf((string)$csrf)) {
    jsonResponse(['ok' => false, 'error' => 'Security token mismatch.'], 403);
}

$dataUrl = (string)($data['image_data'] ?? '');
if (!preg_match('/^data:image\/(png|jpeg);base64,([A-Za-z0-9+\/=]+)$/', $dataUrl, $matches)) {
    jsonResponse(['ok' => false, 'error' => 'Invalid selfie image format.'], 400);
}

$ext = $matches[1] === 'jpeg' ? 'jpg' : 'png';
$binary = base64_decode($matches[2], true);
if ($binary === false || strlen($binary) > 12 * 1024 * 1024) {
    jsonResponse(['ok' => false, 'error' => 'Selfie image exceeds allowed size.'], 413);
}

if (@getimagesizefromstring($binary) === false) {
    jsonResponse(['ok' => false, 'error' => 'Corrupted image data.'], 400);
}

$targetDir = UPLOADS_PATH . DIRECTORY_SEPARATOR . 'photos';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

// Unique filename for EVERY selfie and retry — never overwrites earlier selfies!
$fileName = 'together_selfie_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
$fullPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;

if (file_put_contents($fullPath, $binary) === false) {
    jsonResponse(['ok' => false, 'error' => 'Could not save selfie keepsake.'], 500);
}

$relPath = 'uploads/photos/' . $fileName;
$pdo = getDb();

// 1. Permanently log EVERY selfie and retry in captured_selfies
$insertSelfie = $pdo->prepare('INSERT INTO captured_selfies (file_path) VALUES (:fpath)');
$insertSelfie->execute([':fpath' => $relPath]);
$selfieId = (int)$pdo->lastInsertId();

// 2. Store pointer to the latest selfie so it always displays by default
saveSetting($pdo, 'latest_together_selfie', $relPath);

$totalSaved = (int)$pdo->query('SELECT COUNT(*) FROM captured_selfies')->fetchColumn();

jsonResponse([
    'ok'          => true,
    'id'          => $selfieId,
    'path'        => $relPath,
    'total_saved' => $totalSaved,
]);
