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
    jsonResponse(['ok' => false, 'error' => 'Security token mismatch. Please refresh and try again.'], 403);
}

$action = (string)($data['action'] ?? '');
$pdo = getDb();

/**
 * Safely delete an uploaded file under uploads/ (never deletes built-in assets/ or outside paths)
 */
function safeDeleteUploadedFile(?string $relativePath): void
{
    if (!$relativePath || !str_starts_with($relativePath, 'uploads/')) {
        return;
    }
    $cleanRel = str_replace(['..', '\\'], ['', '/'], $relativePath);
    $fullPath = realpath(BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel));
    $uploadsRoot = realpath(UPLOADS_PATH);
    if ($fullPath && $uploadsRoot && str_starts_with($fullPath, $uploadsRoot) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

// ----------------------------------------------------------------------------
// 1. Admin Login (Unauthenticated entry with brute-force protection)
// ----------------------------------------------------------------------------
if ($action === 'admin_login') {
    $ip = clientIp();
    $windowStart = time() - 600;

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM auth_attempts WHERE ip_address = :ip AND attempt_type = :type AND attempted_at >= :win');
    $countStmt->execute([':ip' => $ip, ':type' => 'admin', ':win' => $windowStart]);
    if ((int)$countStmt->fetchColumn() >= 6) {
        jsonResponse(['ok' => false, 'error' => 'Too many login attempts. Please wait 10 minutes before trying again.'], 429);
    }

    $username = trim((string)($data['username'] ?? ''));
    $password = (string)($data['password'] ?? '');

    $settings = getAllSettings($pdo);
    $expectedUser = $settings['admin_username'] ?? 'asif';
    $expectedHash = $settings['admin_password_hash'] ?? '';

    if (
        $username === '' ||
        $password === '' ||
        !hash_equals(strtolower($expectedUser), strtolower($username)) ||
        $expectedHash === '' ||
        !password_verify($password, $expectedHash)
    ) {
        $logStmt = $pdo->prepare('INSERT INTO auth_attempts (ip_address, attempt_type, attempted_at) VALUES (:ip, :type, :now)');
        $logStmt->execute([':ip' => $ip, ':type' => 'admin', ':now' => time()]);
        usleep(300000);
        jsonResponse(['ok' => false, 'error' => 'Invalid administrator username or password.'], 401);
    }

    $clearStmt = $pdo->prepare('DELETE FROM auth_attempts WHERE ip_address = :ip AND attempt_type = :type');
    $clearStmt->execute([':ip' => $ip, ':type' => 'admin']);

    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_username'] = $expectedUser;
    $_SESSION['febeena_unlocked'] = true; // Enables instant seamless preview

    jsonResponse(['ok' => true, 'redirect' => 'index.php', 'csrf_token' => csrfToken()]);
}

// All subsequent actions strictly require authenticated Admin
if (!isAdminAuthenticated()) {
    jsonResponse(['ok' => false, 'error' => 'Administrator authentication required.'], 401);
}

// ----------------------------------------------------------------------------
// 2. General Settings & Copy Updates
// ----------------------------------------------------------------------------
if ($action === 'save_settings') {
    $allowedKeys = [
        'birthday_girl_full_name',
        'birthday_girl_short_name',
        'birthday_date_display',
        'sender_name',
        'login_heading',
        'login_subheading',
        'login_instruction',
        'unlock_message',
        'welcome_heading',
        'welcome_subheading',
        'welcome_cta',
        'enable_surprise_01',
        'enable_surprise_02',
        'enable_surprise_03',
        'enable_surprise_04',
        'enable_surprise_05',
        'enable_surprise_06',
        'enable_surprise_07',
        'enable_real_gifts',
        'enable_special_place',
        'real_gifts_heading',
        'real_gifts_subheading',
        'real_cake_title',
        'real_cake_tag',
        'real_cake_image',
        'real_cake_message',
        'real_hamper_title',
        'real_hamper_tag',
        'real_hamper_image',
        'real_hamper_message',
        'surprise_01_title',
        'surprise_01_subtitle',
        'surprise_01_message',
        'surprise_01_audio',
        'surprise_07_title',
        'surprise_07_heading',
        'surprise_07_message',
        'letter_intro_prompt',
        'letter_button_text',
        'letter_salutation',
        'letter_body',
        'letter_signoff',
        'letter_signature',
        'special_place_heading',
        'special_place_image',
        'special_place_quote_1',
        'special_place_quote_2',
        'finale_heading',
        'finale_subheading',
        'finale_replay_text',
        'bg_music_path',
        'bg_music_title',
        'partner_selfie_image',
        'enable_selfie_booth',
    ];

    $incoming = $data['settings'] ?? [];
    if (!is_array($incoming)) {
        jsonResponse(['ok' => false, 'error' => 'Invalid settings payload.'], 400);
    }

    $updatedCount = 0;
    foreach ($incoming as $k => $v) {
        if (in_array((string)$k, $allowedKeys, true)) {
            $val = is_bool($v) ? ($v ? '1' : '0') : trim((string)$v);
            saveSetting($pdo, (string)$k, $val);
            $updatedCount++;
        }
    }

    jsonResponse(['ok' => true, 'updated' => $updatedCount, 'message' => 'Changes saved to Febeena\'s Little World! ❤️']);
}

// ----------------------------------------------------------------------------
// 3. Change Febeena's Secret Access Key (Server-Side Bcrypt Hashed)
// ----------------------------------------------------------------------------
if ($action === 'change_secret_key') {
    $newKey = trim((string)($data['new_secret_key'] ?? ''));
    if (mb_strlen($newKey) < 4 || mb_strlen($newKey) > 16) {
        jsonResponse(['ok' => false, 'error' => 'Secret PIN / key must be between 4 and 16 characters.'], 400);
    }
    $newHash = password_hash($newKey, PASSWORD_BCRYPT);
    $pinLen = (string)mb_strlen($newKey);
    $isNumeric = ctype_digit($newKey) ? '1' : '0';

    saveSetting($pdo, 'secret_access_hash', $newHash);
    saveSetting($pdo, 'secret_pin_length', $pinLen);
    saveSetting($pdo, 'secret_key_is_numeric', $isNumeric);
    if ($isNumeric === '1') {
        saveSetting($pdo, 'login_instruction', "Enter your {$pinLen}-digit secret PIN to unlock your surprises");
    }
    jsonResponse([
        'ok'         => true,
        'pin_length' => (int)$pinLen,
        'is_numeric' => $isNumeric === '1',
        'message'    => "Secret Mobile Lock PIN updated securely ({$pinLen} " . ($isNumeric === '1' ? 'digits' : 'characters') . ")! 🔐"
    ]);
}

// ----------------------------------------------------------------------------
// 4. Change Administrator Credentials
// ----------------------------------------------------------------------------
if ($action === 'change_admin_credentials') {
    $currentPassword = (string)($data['current_password'] ?? '');
    $newUsername = trim((string)($data['new_username'] ?? ''));
    $newPassword = (string)($data['new_password'] ?? '');

    $settings = getAllSettings($pdo);
    $storedHash = $settings['admin_password_hash'] ?? '';

    if ($storedHash === '' || !password_verify($currentPassword, $storedHash)) {
        jsonResponse(['ok' => false, 'error' => 'Current administrator password is incorrect.'], 401);
    }

    if ($newUsername !== '') {
        if (mb_strlen($newUsername) < 3) {
            jsonResponse(['ok' => false, 'error' => 'Admin username must be at least 3 characters.'], 400);
        }
        saveSetting($pdo, 'admin_username', $newUsername);
        $_SESSION['admin_username'] = $newUsername;
    }

    if ($newPassword !== '') {
        if (mb_strlen($newPassword) < 8) {
            jsonResponse(['ok' => false, 'error' => 'New admin password must be at least 8 characters.'], 400);
        }
        saveSetting($pdo, 'admin_password_hash', password_hash($newPassword, PASSWORD_BCRYPT));
    }

    jsonResponse(['ok' => true, 'message' => 'Administrator credentials updated securely.']);
}

// ----------------------------------------------------------------------------
// 5. Memories CRUD (Photos, Video Memories & Voice Captions)
// ----------------------------------------------------------------------------
if ($action === 'save_memory') {
    $id = (int)($data['id'] ?? 0);
    $title = trim((string)($data['title'] ?? ''));
    $caption = trim((string)($data['caption'] ?? ''));
    $memoryDate = trim((string)($data['memory_date'] ?? ''));
    $mediaType = in_array(($data['media_type'] ?? 'photo'), ['photo', 'video'], true) ? $data['media_type'] : 'photo';
    $filePath = trim((string)($data['file_path'] ?? ''));
    $webpPath = trim((string)($data['webp_path'] ?? '')) ?: null;
    $audioPath = trim((string)($data['audio_path'] ?? '')) ?: null;
    $showGallery = !empty($data['show_in_gallery']) ? 1 : 0;
    $showTimeline = !empty($data['show_in_timeline']) ? 1 : 0;
    $sortOrder = (int)($data['sort_order'] ?? 0);

    if ($title === '' || $filePath === '') {
        jsonResponse(['ok' => false, 'error' => 'Memory title and uploaded photo/video are required.'], 400);
    }

    // Validate file path stays inside assets/images/ or uploads/
    if (!str_starts_with($filePath, 'uploads/') && !str_starts_with($filePath, 'assets/images/')) {
        jsonResponse(['ok' => false, 'error' => 'Invalid media file path.'], 400);
    }

    if ($id > 0) {
        $stmt = $pdo->prepare('
            UPDATE memories
            SET title = :title, caption = :caption, memory_date = :mdate, media_type = :mtype,
                file_path = :fpath, webp_path = :wpath, audio_path = :apath,
                show_in_gallery = :gal, show_in_timeline = :tim, sort_order = :ord
            WHERE id = :id
        ');
        $stmt->execute([
            ':title'   => $title,
            ':caption' => $caption,
            ':mdate'   => $memoryDate,
            ':mtype'   => $mediaType,
            ':fpath'   => $filePath,
            ':wpath'   => $webpPath,
            ':apath'   => $audioPath,
            ':gal'     => $showGallery,
            ':tim'     => $showTimeline,
            ':ord'     => $sortOrder,
            ':id'      => $id,
        ]);
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO memories (title, caption, memory_date, media_type, file_path, webp_path, audio_path, show_in_gallery, show_in_timeline, sort_order)
            VALUES (:title, :caption, :mdate, :mtype, :fpath, :wpath, :apath, :gal, :tim, :ord)
        ');
        $stmt->execute([
            ':title'   => $title,
            ':caption' => $caption,
            ':mdate'   => $memoryDate,
            ':mtype'   => $mediaType,
            ':fpath'   => $filePath,
            ':wpath'   => $webpPath,
            ':apath'   => $audioPath,
            ':gal'     => $showGallery,
            ':tim'     => $showTimeline,
            ':ord'     => $sortOrder,
        ]);
        $id = (int)$pdo->lastInsertId();
    }

    jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Memory saved beautifully! 📸']);
}

if ($action === 'delete_memory') {
    $id = (int)($data['id'] ?? 0);
    $find = $pdo->prepare('SELECT file_path, webp_path, audio_path FROM memories WHERE id = :id');
    $find->execute([':id' => $id]);
    $row = $find->fetch();

    if ($row) {
        safeDeleteUploadedFile($row['file_path'] ?? null);
        safeDeleteUploadedFile($row['webp_path'] ?? null);
        safeDeleteUploadedFile($row['audio_path'] ?? null);
        $del = $pdo->prepare('DELETE FROM memories WHERE id = :id');
        $del->execute([':id' => $id]);
    }
    jsonResponse(['ok' => true, 'message' => 'Memory removed.']);
}

// ----------------------------------------------------------------------------
// 6. Love Notes CRUD (Surprise 03 – Things I Love About You ❤️)
// ----------------------------------------------------------------------------
if ($action === 'save_love_note') {
    $id = (int)($data['id'] ?? 0);
    $title = trim((string)($data['title'] ?? ''));
    $message = trim((string)($data['message'] ?? ''));
    $icon = trim((string)($data['icon'] ?? '❤️')) ?: '❤️';
    $sortOrder = (int)($data['sort_order'] ?? 0);

    if ($title === '' || $message === '') {
        jsonResponse(['ok' => false, 'error' => 'Both a short title and appreciation note are required.'], 400);
    }

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE love_notes SET title = :t, message = :m, icon = :i, sort_order = :o WHERE id = :id');
        $stmt->execute([':t' => $title, ':m' => $message, ':i' => $icon, ':o' => $sortOrder, ':id' => $id]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO love_notes (title, message, icon, sort_order) VALUES (:t, :m, :i, :o)');
        $stmt->execute([':t' => $title, ':m' => $message, ':i' => $icon, ':o' => $sortOrder]);
        $id = (int)$pdo->lastInsertId();
    }
    jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Love note saved! ❤️']);
}

if ($action === 'delete_love_note') {
    $id = (int)($data['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM love_notes WHERE id = :id');
    $stmt->execute([':id' => $id]);
    jsonResponse(['ok' => true, 'message' => 'Love note deleted.']);
}

// ----------------------------------------------------------------------------
// 7. Quiz Questions CRUD (Surprise 04 – A Little Birthday Quiz 🎀)
// ----------------------------------------------------------------------------
if ($action === 'save_quiz_question') {
    $id = (int)($data['id'] ?? 0);
    $question = trim((string)($data['question'] ?? ''));
    $optA = trim((string)($data['option_a'] ?? ''));
    $optB = trim((string)($data['option_b'] ?? ''));
    $optC = trim((string)($data['option_c'] ?? ''));
    $optD = trim((string)($data['option_d'] ?? ''));
    $correct = strtoupper(trim((string)($data['correct_option'] ?? 'A')));
    if (!in_array($correct, ['A', 'B', 'C', 'D'], true)) {
        $correct = 'A';
    }
    $playful = trim((string)($data['playful_response'] ?? 'Spot on! 🎉❤️'));
    $wrong = trim((string)($data['wrong_response'] ?? 'Adorable guess, try again! 😄💕'));
    $sortOrder = (int)($data['sort_order'] ?? 0);

    if ($question === '' || $optA === '' || $optB === '') {
        jsonResponse(['ok' => false, 'error' => 'Question and options are required.'], 400);
    }

    if ($id > 0) {
        $stmt = $pdo->prepare('
            UPDATE quiz_questions
            SET question = :q, option_a = :a, option_b = :b, option_c = :c, option_d = :d,
                correct_option = :cor, playful_response = :pr, wrong_response = :wr, sort_order = :ord
            WHERE id = :id
        ');
        $stmt->execute([
            ':q' => $question, ':a' => $optA, ':b' => $optB, ':c' => $optC, ':d' => $optD,
            ':cor' => $correct, ':pr' => $playful, ':wr' => $wrong, ':ord' => $sortOrder, ':id' => $id,
        ]);
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO quiz_questions (question, option_a, option_b, option_c, option_d, correct_option, playful_response, wrong_response, sort_order)
            VALUES (:q, :a, :b, :c, :d, :cor, :pr, :wr, :ord)
        ');
        $stmt->execute([
            ':q' => $question, ':a' => $optA, ':b' => $optB, ':c' => $optC, ':d' => $optD,
            ':cor' => $correct, ':pr' => $playful, ':wr' => $wrong, ':ord' => $sortOrder,
        ]);
        $id = (int)$pdo->lastInsertId();
    }
    jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Quiz question saved! 🎀']);
}

if ($action === 'delete_quiz_question') {
    $id = (int)($data['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM quiz_questions WHERE id = :id');
    $stmt->execute([':id' => $id]);
    jsonResponse(['ok' => true, 'message' => 'Quiz question deleted.']);
}

// ----------------------------------------------------------------------------
// 8. Open-When Envelopes CRUD (Surprise 05 – Open When You Need a Smile 😊)
// ----------------------------------------------------------------------------
if ($action === 'save_envelope') {
    $id = (int)($data['id'] ?? 0);
    $label = trim((string)($data['label'] ?? ''));
    $moodTag = trim((string)($data['mood_tag'] ?? ''));
    $icon = trim((string)($data['icon'] ?? '💌')) ?: '💌';
    $message = trim((string)($data['message'] ?? ''));
    $audioPath = trim((string)($data['audio_path'] ?? '')) ?: null;
    $accentColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($data['accent_color'] ?? '')) ? $data['accent_color'] : '#C58A91';
    $sortOrder = (int)($data['sort_order'] ?? 0);

    if ($label === '' || $message === '') {
        jsonResponse(['ok' => false, 'error' => 'Envelope prompt and message are required.'], 400);
    }

    if ($id > 0) {
        $stmt = $pdo->prepare('
            UPDATE open_when_envelopes
            SET label = :l, mood_tag = :mt, icon = :ic, message = :msg, audio_path = :ap, accent_color = :ac, sort_order = :ord
            WHERE id = :id
        ');
        $stmt->execute([
            ':l' => $label, ':mt' => $moodTag, ':ic' => $icon, ':msg' => $message,
            ':ap' => $audioPath, ':ac' => $accentColor, ':ord' => $sortOrder, ':id' => $id,
        ]);
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO open_when_envelopes (label, mood_tag, icon, message, audio_path, accent_color, sort_order)
            VALUES (:l, :mt, :ic, :msg, :ap, :ac, :ord)
        ');
        $stmt->execute([
            ':l' => $label, ':mt' => $moodTag, ':ic' => $icon, ':msg' => $message,
            ':ap' => $audioPath, ':ac' => $accentColor, ':ord' => $sortOrder,
        ]);
        $id = (int)$pdo->lastInsertId();
    }
    jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Envelope saved! 💌']);
}

if ($action === 'delete_envelope') {
    $id = (int)($data['id'] ?? 0);
    $find = $pdo->prepare('SELECT audio_path FROM open_when_envelopes WHERE id = :id');
    $find->execute([':id' => $id]);
    $row = $find->fetch();
    if ($row) {
        safeDeleteUploadedFile($row['audio_path'] ?? null);
    }
    $stmt = $pdo->prepare('DELETE FROM open_when_envelopes WHERE id = :id');
    $stmt->execute([':id' => $id]);
    jsonResponse(['ok' => true, 'message' => 'Envelope deleted.']);
}

// ----------------------------------------------------------------------------
// 9. Reset Unlocked Progress for Fresh Preview
// ----------------------------------------------------------------------------
if ($action === 'reset_preview_progress') {
    $_SESSION['unlocked_cards'] = [];
    $_SESSION['febeena_unlocked'] = true;
    jsonResponse(['ok' => true, 'message' => 'Preview progress reset! Every gift box is wrapped fresh again. 🎁']);
}

// ----------------------------------------------------------------------------
// 10. Delete a Specific Test Selfie from Admin Studio (Promotes Previous as Latest)
// ----------------------------------------------------------------------------
if ($action === 'delete_captured_selfie') {
    $id = (int)($data['id'] ?? 0);
    $find = $pdo->prepare('SELECT file_path FROM captured_selfies WHERE id = :id');
    $find->execute([':id' => $id]);
    $row = $find->fetch();
    if ($row) {
        safeDeleteUploadedFile($row['file_path'] ?? null);
        $del = $pdo->prepare('DELETE FROM captured_selfies WHERE id = :id');
        $del->execute([':id' => $id]);
    }
    $newLatest = (string)($pdo->query('SELECT file_path FROM captured_selfies ORDER BY id DESC LIMIT 1')->fetchColumn() ?: '');
    saveSetting($pdo, 'latest_together_selfie', $newLatest);
    jsonResponse(['ok' => true, 'latest_path' => $newLatest, 'message' => 'Selfie removed.']);
}

jsonResponse(['ok' => false, 'error' => 'Unrecognized admin action.'], 400);
