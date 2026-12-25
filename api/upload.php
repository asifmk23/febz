<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (!isAdminAuthenticated()) {
    jsonResponse(['ok' => false, 'error' => 'Administrator authentication required.'], 401);
}

if (!verifyCsrf()) {
    jsonResponse(['ok' => false, 'error' => 'Invalid security token. Please reload the admin page.'], 403);
}

if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
    jsonResponse(['ok' => false, 'error' => 'No file received. Check server upload_max_filesize limits.'], 400);
}

$file = $_FILES['file'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $errCode = (int)($file['error'] ?? -1);
    $errMessages = [
        UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload_max_filesize limit.',
        UPLOAD_ERR_FORM_SIZE  => 'File exceeds maximum form size.',
        UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
        UPLOAD_ERR_NO_FILE    => 'No file selected for upload.',
    ];
    jsonResponse(['ok' => false, 'error' => $errMessages[$errCode] ?? 'Upload error occurred.'], 400);
}

$tmpPath = (string)$file['tmp_name'];
if (!is_uploaded_file($tmpPath)) {
    jsonResponse(['ok' => false, 'error' => 'Invalid uploaded file handle.'], 400);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = (string)$finfo->file($tmpPath);
$fileSize = (int)$file['size'];

$allowedPhotos = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

$allowedVideos = [
    'video/mp4'       => 'mp4',
    'video/webm'      => 'webm',
    'video/quicktime' => 'mov',
];

$allowedAudio = [
    'audio/mpeg'   => 'mp3',
    'audio/mp3'    => 'mp3',
    'audio/wav'    => 'wav',
    'audio/x-wav'  => 'wav',
    'audio/wave'   => 'wav',
    'audio/ogg'    => 'ogg',
    'audio/mp4'    => 'm4a',
    'audio/x-m4a'  => 'm4a',
    'audio/aac'    => 'aac',
];

$category = (string)($_POST['category'] ?? 'auto');
$mediaKind = '';
$subFolder = '';
$ext = '';
$maxBytes = 0;

if (isset($allowedPhotos[$mimeType]) && in_array($category, ['auto', 'photo', 'special_place'], true)) {
    $mediaKind = 'photo';
    $subFolder = 'photos';
    $ext = $allowedPhotos[$mimeType];
    $maxBytes = 15 * 1024 * 1024; // 15 MB
} elseif (isset($allowedVideos[$mimeType]) && in_array($category, ['auto', 'video', 'memory'], true)) {
    $mediaKind = 'video';
    $subFolder = 'videos';
    $ext = $allowedVideos[$mimeType];
    $maxBytes = 80 * 1024 * 1024; // 80 MB
} elseif (isset($allowedAudio[$mimeType]) && in_array($category, ['auto', 'audio', 'music'], true)) {
    $mediaKind = 'audio';
    $subFolder = 'audio';
    $ext = $allowedAudio[$mimeType];
    $maxBytes = 25 * 1024 * 1024; // 25 MB
} elseif (isset($allowedPhotos[$mimeType])) {
    $mediaKind = 'photo';
    $subFolder = 'photos';
    $ext = $allowedPhotos[$mimeType];
    $maxBytes = 15 * 1024 * 1024;
} else {
    jsonResponse([
        'ok'    => false,
        'error' => 'Unsupported file format (' . $mimeType . '). Allowed: JPG, PNG, WebP, GIF, MP4, WebM, MP3, WAV, OGG, M4A.'
    ], 415);
}

if ($fileSize <= 0 || $fileSize > $maxBytes) {
    $limitMb = round($maxBytes / (1024 * 1024));
    jsonResponse(['ok' => false, 'error' => "File size exceeds {$limitMb} MB limit for {$mediaKind}s."], 413);
}

// Additional image sanity check using getimagesize for photos
if ($mediaKind === 'photo' && @getimagesize($tmpPath) === false) {
    jsonResponse(['ok' => false, 'error' => 'Uploaded image file appears corrupted or invalid.'], 400);
}

$targetDir = UPLOADS_PATH . DIRECTORY_SEPARATOR . $subFolder;
if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
    jsonResponse(['ok' => false, 'error' => 'Unable to create upload storage directory.'], 500);
}

$baseName = date('Ymd_His') . '_' . bin2hex(random_bytes(8));
$fileName = $baseName . '.' . $ext;
$destFull = $targetDir . DIRECTORY_SEPARATOR . $fileName;

if (!move_uploaded_file($tmpPath, $destFull)) {
    jsonResponse(['ok' => false, 'error' => 'Failed to store uploaded file securely.'], 500);
}

$relativePath = 'uploads/' . $subFolder . '/' . $fileName;
$webpRelativePath = null;

// Optional automatic WebP optimization when PHP GD + imagewebp is available
if ($mediaKind === 'photo' && $ext !== 'webp' && $ext !== 'gif' && function_exists('imagewebp')) {
    $srcImg = null;
    if ($ext === 'jpg' && function_exists('imagecreatefromjpeg')) {
        $srcImg = @imagecreatefromjpeg($destFull);
    } elseif ($ext === 'png' && function_exists('imagecreatefrompng')) {
        $srcImg = @imagecreatefrompng($destFull);
    }

    if ($srcImg) {
        $width = imagesx($srcImg);
        $height = imagesy($srcImg);
        $maxDim = 1800;

        if ($width > $maxDim || $height > $maxDim) {
            $ratio = min($maxDim / $width, $maxDim / $height);
            $newW = max(1, (int)round($width * $ratio));
            $newH = max(1, (int)round($height * $ratio));
            $resized = imagecreatetruecolor($newW, $newH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $srcImg, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($srcImg);
            $srcImg = $resized;
        } else {
            imagepalettetotruecolor($srcImg);
            imagealphablending($srcImg, true);
            imagesavealpha($srcImg, true);
        }

        $webpFile = $baseName . '.webp';
        $webpFull = $targetDir . DIRECTORY_SEPARATOR . $webpFile;
        if (@imagewebp($srcImg, $webpFull, 84)) {
            $webpRelativePath = 'uploads/' . $subFolder . '/' . $webpFile;
        }
        imagedestroy($srcImg);
    }
}

jsonResponse([
    'ok'         => true,
    'media_type' => $mediaKind,
    'path'       => $relativePath,
    'webp_path'  => $webpRelativePath,
    'mime'       => $mimeType,
    'size'       => $fileSize,
]);
