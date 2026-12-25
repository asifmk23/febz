<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

// Strict Every-Open PIN Gate:
// dashboard.php requires a valid one-time pass token issued from the PIN unlock flow.
// Re-opening or refreshing dashboard.php directly always asks for the PIN again!
$passToken = (string)($_GET['pass'] ?? '');
$validPass = !empty($_SESSION['dashboard_once_token'])
    && $passToken !== ''
    && hash_equals((string)$_SESSION['dashboard_once_token'], $passToken);

if (!$validPass) {
    unset($_SESSION['api_unlocked_visit'], $_SESSION['welcome_once_token'], $_SESSION['dashboard_once_token']);
    header('Location: login.php');
    exit;
}

// Consume one-time dashboard pass token immediately & keep API visit active for AJAX calls on this page
unset($_SESSION['dashboard_once_token']);
$_SESSION['api_unlocked_visit'] = true;

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

$pdo = getDb();
$settings = getAllSettings($pdo);

$galleryMemories = $pdo->query('SELECT * FROM memories WHERE show_in_gallery = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$timelineMemories = $pdo->query('SELECT * FROM memories WHERE show_in_timeline = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$loveNotes = $pdo->query('SELECT * FROM love_notes ORDER BY sort_order ASC, id ASC')->fetchAll();
$quizQuestions = $pdo->query('SELECT * FROM quiz_questions ORDER BY sort_order ASC, id ASC')->fetchAll();
$envelopes = $pdo->query('SELECT * FROM open_when_envelopes ORDER BY sort_order ASC, id ASC')->fetchAll();

$csrf = csrfToken();
$unlockedCards = isset($_SESSION['unlocked_cards']) && is_array($_SESSION['unlocked_cards'])
    ? array_values($_SESSION['unlocked_cards'])
    : [];

$luxurySvgIcons = [
    'surprise_01' => '<svg class="w-7 h-7" viewBox="0 0 32 32" fill="none"><rect x="3.5" y="7" width="25" height="18" rx="3.5" fill="#FBE9EF" stroke="#642B40" stroke-width="1.6"/><path d="M4.5 8.5L16 17.5L27.5 8.5" stroke="#642B40" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M16 20.5s-3.6-2.3-3.6-4.7c0-1.3 1-2.2 2.1-2.2.7 0 1.2.4 1.5.9.3-.5.8-.9 1.5-.9 1.1 0 2.1.9 2.1 2.2 0 2.4-3.6 4.7-3.6 4.7z" fill="#D9B77C" stroke="#642B40" stroke-width="1.2"/></svg>',
    'surprise_02' => '<svg class="w-7 h-7" viewBox="0 0 32 32" fill="none"><rect x="4" y="8.5" width="24" height="17" rx="3.5" fill="#FBE9EF" stroke="#642B40" stroke-width="1.6"/><path d="M11 8.5l1.6-2.5h6.8L21 8.5" stroke="#642B40" stroke-width="1.6" stroke-linejoin="round"/><circle cx="16" cy="17" r="5" fill="#D9B77C" fill-opacity="0.45" stroke="#642B40" stroke-width="1.6"/><circle cx="16" cy="17" r="2.2" fill="#642B40"/><circle cx="23.5" cy="12.5" r="1.2" fill="#D9B77C"/></svg>',
    'surprise_03' => '<svg class="w-7 h-7" viewBox="0 0 32 32" fill="none"><path d="M20.5 23.5s-6.5-4.1-6.5-8.8c0-2.3 1.7-4 3.9-4 1.3 0 2.1.7 2.6 1.5.5-.8 1.3-1.5 2.6-1.5 2.2 0 3.9 1.7 3.9 4 0 4.7-6.5 8.8-6.5 8.8z" fill="#F4C7D4" stroke="#C58A91" stroke-width="1.4"/><path d="M13.5 25.5S5 20.2 5 14c0-3 2.3-5.2 5.1-5.2 1.7 0 2.8.9 3.4 2 .6-1.1 1.7-2 3.4-2 2.8 0 5.1 2.2 5.1 5.2 0 6.2-8.5 11.5-8.5 11.5z" fill="#D9B77C" fill-opacity="0.55" stroke="#642B40" stroke-width="1.6"/></svg>',
    'surprise_04' => '<svg class="w-7 h-7" viewBox="0 0 32 32" fill="none"><circle cx="16" cy="14" r="8.5" fill="#FBE9EF" stroke="#642B40" stroke-width="1.6"/><path d="M12.5 21.5L10 28l6-2.6L22 28l-2.5-6.5" fill="#D9B77C" fill-opacity="0.55" stroke="#642B40" stroke-width="1.5" stroke-linejoin="round"/><path d="M16 9.5l1.4 2.9 3.1.4-2.3 2.2.6 3.1-2.8-1.5-2.8 1.5.6-3.1-2.3-2.2 3.1-.4L16 9.5z" fill="#D9B77C" stroke="#642B40" stroke-width="1.2"/></svg>',
    'surprise_05' => '<svg class="w-7 h-7" viewBox="0 0 32 32" fill="none"><rect x="6" y="5.5" width="20" height="14" rx="2.5" fill="#FFF8F0" stroke="#C58A91" stroke-width="1.4"/><rect x="4" y="10.5" width="24" height="16" rx="3" fill="#FBE9EF" stroke="#642B40" stroke-width="1.6"/><path d="M5 12l11 7.5L27 12" stroke="#642B40" stroke-width="1.5" stroke-linecap="round"/><circle cx="16" cy="19.5" r="2.6" fill="#D9B77C" stroke="#642B40" stroke-width="1.2"/></svg>',
    'surprise_06' => '<svg class="w-7 h-7" viewBox="0 0 32 32" fill="none"><rect x="4" y="6.5" width="24" height="19" rx="3" fill="#FBE9EF" stroke="#642B40" stroke-width="1.6"/><path d="M9 6.5v19M23 6.5v19M4 11.5h5M4 16h5M4 20.5h5M23 11.5h5M23 16h5M23 20.5h5" stroke="#642B40" stroke-width="1.4"/><path d="M14 13l5.5 3-5.5 3v-6z" fill="#D9B77C" stroke="#642B40" stroke-width="1.3" stroke-linejoin="round"/></svg>',
    'surprise_07' => '<svg class="w-7 h-7" viewBox="0 0 32 32" fill="none"><rect x="5.5" y="13.5" width="21" height="13.5" rx="2.5" fill="#FBE9EF" stroke="#642B40" stroke-width="1.6"/><rect x="4" y="9.5" width="24" height="4.5" rx="1.8" fill="#D9B77C" stroke="#642B40" stroke-width="1.6"/><path d="M16 9.5V27" stroke="#642B40" stroke-width="1.8"/><path d="M16 9.5c-2.5-4-6.5-3.2-6.5-.8 0 1.6 3 .8 6.5.8zm0 0c2.5-4 6.5-3.2 6.5-.8 0 1.6-3 .8-6.5.8z" fill="#D9B77C" stroke="#642B40" stroke-width="1.5"/></svg>',
];

$surprisesCatalog = [
    [
        'id'      => 'surprise_01',
        'num'     => '01',
        'enabled' => ($settings['enable_surprise_01'] ?? '1') === '1',
        'icon'    => $luxurySvgIcons['surprise_01'],
        'title'   => $settings['surprise_01_title'] ?? 'A Message Just for You',
        'teaser'  => $settings['surprise_01_subtitle'] ?? 'An animated envelope holding a sweet note written for your eyes only.',
        'tag'     => 'Sweet Note',
    ],
    [
        'id'      => 'surprise_02',
        'num'     => '02',
        'enabled' => ($settings['enable_surprise_02'] ?? '1') === '1',
        'icon'    => $luxurySvgIcons['surprise_02'],
        'title'   => 'Our Beautiful Memories',
        'teaser'  => 'Polaroid keepsakes, cherished moments, and gentle snapshots of our story.',
        'tag'     => count($galleryMemories) . ' Keepsakes',
    ],
    [
        'id'      => 'surprise_03',
        'num'     => '03',
        'enabled' => ($settings['enable_surprise_03'] ?? '1') === '1',
        'icon'    => $luxurySvgIcons['surprise_03'],
        'title'   => 'Things I Love About You',
        'teaser'  => 'Tap each floating heart to uncover the little things that make you unforgettable.',
        'tag'     => count($loveNotes) . ' Hearts',
    ],
    [
        'id'      => 'surprise_04',
        'num'     => '04',
        'enabled' => ($settings['enable_surprise_04'] ?? '1') === '1',
        'icon'    => $luxurySvgIcons['surprise_04'],
        'title'   => 'A Little Birthday Quiz',
        'teaser'  => 'Playful questions, sweet teasing, and a birthday celebration waiting at the finish.',
        'tag'     => 'Playful Game',
    ],
    [
        'id'      => 'surprise_05',
        'num'     => '05',
        'enabled' => ($settings['enable_surprise_05'] ?? '1') === '1',
        'icon'    => $luxurySvgIcons['surprise_05'],
        'title'   => 'Open When You Need a Smile',
        'teaser'  => 'Secret envelopes for every mood—whenever you want warmth, joy, or encouragement.',
        'tag'     => count($envelopes) . ' Envelopes',
    ],
    [
        'id'      => 'surprise_06',
        'num'     => '06',
        'enabled' => ($settings['enable_surprise_06'] ?? '1') === '1',
        'icon'    => $luxurySvgIcons['surprise_06'],
        'title'   => 'Our Special Moments',
        'teaser'  => 'A cinematic timeline unfolding like our very own personal love-story film.',
        'tag'     => 'Story Film',
    ],
    [
        'id'      => 'surprise_07',
        'num'     => '07',
        'enabled' => ($settings['enable_surprise_07'] ?? '1') === '1',
        'icon'    => $luxurySvgIcons['surprise_07'],
        'title'   => $settings['surprise_07_title'] ?? 'Your Birthday Wish Box',
        'teaser'  => 'Tap the golden ribbon to release confetti, glowing lights, and my birthday wish.',
        'tag'     => 'Golden Gift',
    ],
];

$activeSurprises = array_values(array_filter($surprisesCatalog, fn($s) => $s['enabled']));
$totalSurprises = count($activeSurprises);

$shortName = $settings['birthday_girl_short_name'] ?? 'Febeena';
$fullName = $settings['birthday_girl_full_name'] ?? 'Febeena Mohammad Iqbal';
$dateDisplay = $settings['birthday_date_display'] ?? 'December 30';
$bgMusicPath = trim($settings['bg_music_path'] ?? '');
$bgMusicTitle = trim($settings['bg_music_title'] ?? 'Romantic Melody');
$specialPlaceEnabled = ($settings['enable_special_place'] ?? '1') === '1';
$specialPlaceImg = trim($settings['special_place_image'] ?? 'assets/images/special-place-sunset.jpg') ?: 'assets/images/special-place-sunset.jpg';
$realGiftsEnabled = ($settings['enable_real_gifts'] ?? '1') === '1';
$realCakeImg = trim($settings['real_cake_image'] ?? 'assets/images/luxury-cake.svg') ?: 'assets/images/luxury-cake.svg';
$realHamperImg = trim($settings['real_hamper_image'] ?? 'assets/images/luxury-hamper.jpg') ?: 'assets/images/luxury-hamper.jpg';
$selfieBoothEnabled = ($settings['enable_selfie_booth'] ?? '1') === '1';
$partnerSelfieImg = trim($settings['partner_selfie_image'] ?? 'assets/images/asif-selfie.jpg') ?: 'assets/images/asif-selfie.jpg';

// Fetch the most recent Together Selfie so the last selfie ALWAYS shows automatically
$latestSelfiePath = (string)($pdo->query('SELECT file_path FROM captured_selfies ORDER BY id DESC LIMIT 1')->fetchColumn() ?: '');
if ($latestSelfiePath !== '' && !is_file(BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $latestSelfiePath))) {
    $latestSelfiePath = '';
}
$hasSavedSelfie = $latestSelfiePath !== '';

// Break letter body into clean paragraphs
$letterParagraphs = array_values(array_filter(
    array_map('trim', preg_split('/\R{2,}/', (string)($settings['letter_body'] ?? '')) ?: []),
    fn($p) => $p !== ''
));

$frontendData = [
    'csrfToken'         => $csrf,
    'unlockedCards'     => $unlockedCards,
    'totalSurprises'    => $totalSurprises,
    'activeIds'         => array_column($activeSurprises, 'id'),
    'bgMusicPath'       => $bgMusicPath,
    'bgMusicTitle'      => $bgMusicTitle,
    'surprise01Text'    => (string)($settings['surprise_01_message'] ?? ''),
    'surprise01Audio'   => (string)($settings['surprise_01_audio'] ?? ''),
    'letterSalutation'  => (string)($settings['letter_salutation'] ?? 'My Dear Febeena,'),
    'letterParagraphs'  => $letterParagraphs,
    'letterSignoff'     => (string)($settings['letter_signoff'] ?? 'With all my love,'),
    'letterSignature'   => (string)($settings['letter_signature'] ?? 'Asif ❤️'),
    'partnerSelfieImg'  => $partnerSelfieImg,
    'latestSelfiePath'  => $latestSelfiePath,
    'shortName'         => $shortName,
    'senderName'        => (string)($settings['sender_name'] ?? 'Asif ❤️'),
    'dateDisplay'       => $dateDisplay,
    'gallery'           => $galleryMemories,
    'timeline'          => $timelineMemories,
    'quiz'              => $quizQuestions,
    'envelopes'         => $envelopes,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#FFF8F0">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Febeena ❤️">
  <link rel="manifest" href="manifest.json">
  <link rel="icon" type="image/svg+xml" href="assets/images/app-icon.svg">
  <link rel="apple-touch-icon" href="assets/images/app-icon.svg">
  <title>A Little World Made for <?= e($shortName) ?> ❤️</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Great+Vibes&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            blush: '#F7DDE5',
            rosegold: '#C58A91',
            burgundy: '#642B40',
            cream: '#FFF8F0',
            champagne: '#D9B77C',
          }
        }
      }
    };
  </script>
  <link rel="stylesheet" href="assets/css/style.css?v=3">
</head>
<body data-particle-theme="light" class="bg-romantic-dawn text-burgundy selection:bg-blush selection:text-burgundy">

  <!-- Ambient Petals, Glowing Hearts & Celebration Confetti Canvases -->
  <canvas id="ambient-canvas" aria-hidden="true"></canvas>
  <canvas id="celebration-canvas" aria-hidden="true"></canvas>

  <?php if ($bgMusicPath !== ''): ?>
    <audio id="bg-audio-element" src="<?= e($bgMusicPath) ?>" loop preload="none"></audio>
  <?php endif; ?>

  <!-- Sticky Luxury Navigation Bar -->
  <header class="sticky top-0 z-40 px-4 sm:px-8 py-3.5 bg-cream/80 backdrop-blur-xl border-b border-rosegold/20">
    <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
      <a href="#surprise-dashboard" class="flex items-center gap-2.5 group">
        <span class="w-8 h-8 rounded-full bg-burgundy text-cream flex items-center justify-center text-sm shadow-sm group-hover:scale-105 transition">♥</span>
        <div>
          <p class="font-editorial font-semibold text-base sm:text-lg leading-none text-burgundy"><?= e($shortName) ?>’s World</p>
          <p class="text-[10px] uppercase tracking-[0.2em] text-rosegold"><?= e($dateDisplay) ?></p>
        </div>
      </a>

      <div class="flex items-center gap-2 sm:gap-2.5">
        <!-- Progress Pill -->
        <div class="hidden sm:inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blush/55 border border-rosegold/25 text-xs font-medium text-burgundy">
          <span>🎁</span>
          <span id="progress-counter-text">0 / <?= (int)$totalSurprises ?> Unwrapped</span>
        </div>

        <!-- Background Music Toggle -->
        <button type="button" data-toggle-music
          class="music-paused px-3.5 py-1.5 rounded-full glass-cream text-xs font-medium text-burgundy hover:bg-white transition inline-flex items-center gap-2"
          aria-label="Toggle romantic background music">
          <span class="inline-flex items-end gap-0.5 h-3.5">
            <span class="sound-bar"></span>
            <span class="sound-bar"></span>
            <span class="sound-bar"></span>
            <span class="sound-bar"></span>
          </span>
          <span data-music-label>Music Off</span>
        </button>

        <!-- Motion Pause Toggle -->
        <button type="button" data-toggle-motion
          class="px-3 py-1.5 rounded-full glass-cream text-xs text-burgundy/80 hover:bg-white transition inline-flex items-center gap-1"
          aria-label="Pause or resume decorative animations">
          <span>✨</span>
          <span data-motion-label class="hidden md:inline">Pause Petals</span>
        </button>

        <?php if (isAdminAuthenticated()): ?>
          <a href="admin/index.php"
             class="px-3 py-1.5 rounded-full bg-burgundy text-cream text-xs font-medium hover:bg-burgundy/90 transition">
            Admin
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="relative z-20">

    <!-- ==================================================================
         SECTION 4: THE SURPRISE DASHBOARD (Interactive Gift Boxes)
         ================================================================== -->
    <section id="surprise-dashboard" class="max-w-6xl mx-auto px-5 sm:px-8 pt-12 sm:pt-16 pb-20">
      <div class="text-center max-w-2xl mx-auto mb-12 sm:mb-16">
        <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blush/65 border border-rosegold/30 text-[11px] uppercase tracking-[0.26em] text-burgundy mb-4">
          <span>✦</span>
          <span>Chapter I • Your Gift Collection</span>
          <span>✦</span>
        </span>
        <h1 class="font-editorial text-4xl sm:text-5xl md:text-6xl font-semibold text-burgundy leading-tight mb-4">
          Unwrap Your Surprises, <?= e($shortName) ?>
        </h1>
        <p class="font-editorial italic text-lg sm:text-xl text-burgundy/80 leading-relaxed">
          Each gift box below holds a piece of our story—tap any ribbon to unseal what’s waiting inside.
        </p>

        <!-- Mobile Progress Pill -->
        <div class="sm:hidden mt-5 inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/80 border border-rosegold/30 text-xs font-medium text-burgundy">
          <span>🎁</span>
          <span id="progress-counter-mobile">0 / <?= (int)$totalSurprises ?> Surprises Unwrapped</span>
        </div>
      </div>

      <!-- Real 3D Boutique Gift Box Grid (100% Equal-Height & Zero Ribbon/Text Overlap) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-7 gap-y-11 pt-5 items-stretch">
        <?php foreach ($activeSurprises as $idx => $item):
            $isUnlocked = in_array($item['id'], $unlockedCards, true);
            $isVelvetEdition = ($idx % 2 === 1);
        ?>
          <article
            data-surprise-card="<?= e($item['id']) ?>"
            tabindex="0"
            role="button"
            aria-label="Open Surprise <?= e($item['num']) ?>: <?= e($item['title']) ?>"
            class="gift-card <?= $isUnlocked ? 'is-unlocked' : '' ?> cursor-pointer select-none group focus:outline-none">

            <div class="gift-box-3d <?= $isVelvetEdition ? 'box-velvet' : '' ?>">

              <!-- Sculpted 3D Champagne-Gold Couture Silk Bow on Top of Lid -->
              <div class="gift-couture-bow" aria-hidden="true">
                <svg viewBox="0 0 120 60" class="w-full h-full">
                  <defs>
                    <linearGradient id="bowGold<?= $idx ?>" x1="0" y1="0" x2="1" y2="1">
                      <stop offset="0%" stop-color="#FFF5D9"/>
                      <stop offset="45%" stop-color="#E5C588"/>
                      <stop offset="100%" stop-color="#A87E41"/>
                    </linearGradient>
                  </defs>
                  <!-- Ribbon Tails -->
                  <path d="M52 34 L34 57 L46 54 L58 38 Z" fill="url(#bowGold<?= $idx ?>)" stroke="#8C632B" stroke-width="1"/>
                  <path d="M68 34 L86 57 L74 54 L62 38 Z" fill="url(#bowGold<?= $idx ?>)" stroke="#8C632B" stroke-width="1"/>
                  <!-- Left & Right Sculpted Satin Bow Loops -->
                  <path d="M58 30 C38 6, 8 12, 14 31 C19 46, 44 40, 58 32 Z" fill="url(#bowGold<?= $idx ?>)" stroke="#8C632B" stroke-width="1.2"/>
                  <path d="M62 30 C82 6, 112 12, 106 31 C101 46, 76 40, 62 32 Z" fill="url(#bowGold<?= $idx ?>)" stroke="#8C632B" stroke-width="1.2"/>
                  <!-- Inner Loop Folds -->
                  <path d="M53 30 C38 19, 23 22, 24 30 C25 35, 41 34, 53 31 Z" fill="#8C632B" fill-opacity="0.28"/>
                  <path d="M67 30 C82 19, 97 22, 96 30 C95 35, 79 34, 67 31 Z" fill="#8C632B" fill-opacity="0.28"/>
                  <!-- Center Silk Knot with Heart Crest -->
                  <rect x="50" y="21" width="20" height="18" rx="6" fill="url(#bowGold<?= $idx ?>)" stroke="#8C632B" stroke-width="1.2"/>
                  <path d="M60 33.5s-3.5-2.1-3.5-4.3c0-1.1.9-2 2-2 .6 0 1.1.3 1.5.8.4-.5.9-.8 1.5-.8 1.1 0 2 .9 2 2 0 2.2-3.5 4.3-3.5 4.3z" fill="#642B40"/>
                </svg>
              </div>

              <!-- 3D Overhanging Stepped Gift Box Lid -->
              <div class="gift-box-lid flex items-center justify-between px-4" aria-hidden="true">
                <span class="text-[10px] font-semibold uppercase tracking-[0.24em] <?= $isUnlocked ? 'text-burgundy' : 'text-champagne/90' ?>">
                  Box <?= e($item['num']) ?>
                </span>
                <div class="gift-lid-ribbon-v"></div>
                <span data-card-badge class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full <?= $isUnlocked ? 'bg-white/90 text-emerald-800' : 'bg-white/15 text-cream border border-champagne/40' ?>">
                  <?= $isUnlocked ? 'Opened ✨' : e($item['tag']) ?>
                </span>
              </div>

              <!-- Satin Gold Vertical Ribbon Behind Tag -->
              <div class="gift-satin-ribbon-v" aria-hidden="true"></div>

              <!-- Luxury Die-Cut Cream & Gold Foil Gift Tag (Cleanly Readable, Zero Overlap!) -->
              <div class="gift-luxury-tag">
                <div>
                  <!-- Gold Eyelet & Icon Medallion Header -->
                  <div class="flex items-center justify-between mb-4">
                    <div class="luxury-icon-medallion">
                      <?= $item['icon'] ?>
                    </div>
                    <span class="text-[10px] font-semibold uppercase tracking-[0.24em] text-rosegold bg-blush/45 px-3 py-1 rounded-full border border-rosegold/25">
                      Surprise <?= e($item['num']) ?>
                    </span>
                  </div>

                  <h2 class="font-editorial text-2xl sm:text-[1.7rem] font-semibold text-burgundy leading-snug mb-2 group-hover:text-[#843653] transition">
                    <?= e($item['title']) ?>
                  </h2>
                  <p class="text-sm text-burgundy/75 leading-relaxed">
                    <?= e($item['teaser']) ?>
                  </p>
                </div>

                <!-- Bottom Foil Unwrap Action Bar -->
                <div class="mt-5 pt-3.5 border-t border-champagne/35 flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.18em] text-burgundy">
                  <span data-card-cta class="inline-flex items-center gap-1.5">
                    <span><?= $isUnlocked ? 'Open Keepsake Again' : 'Unwrap Gift Box' ?></span>
                  </span>
                  <span class="w-7 h-7 rounded-full bg-blush/65 border border-champagne/50 flex items-center justify-center text-burgundy group-hover:bg-burgundy group-hover:text-cream transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                    </svg>
                  </span>
                </div>
              </div>

            </div>
          </article>
        <?php endforeach; ?>

        <!-- Royal Velvet Master Gift Box pointing to the Final Heartfelt Letter -->
        <a href="#heartfelt-letter-section"
           class="gift-card is-unlocked cursor-pointer select-none group focus:outline-none">
          <div class="gift-box-3d box-velvet box-finale">

            <!-- Sculpted Couture Bow -->
            <div class="gift-couture-bow" aria-hidden="true">
              <svg viewBox="0 0 120 60" class="w-full h-full">
                <defs>
                  <linearGradient id="bowGoldFinale" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#FFF5D9"/>
                    <stop offset="45%" stop-color="#E5C588"/>
                    <stop offset="100%" stop-color="#A87E41"/>
                  </linearGradient>
                </defs>
                <path d="M52 34 L34 57 L46 54 L58 38 Z" fill="url(#bowGoldFinale)" stroke="#8C632B" stroke-width="1"/>
                <path d="M68 34 L86 57 L74 54 L62 38 Z" fill="url(#bowGoldFinale)" stroke="#8C632B" stroke-width="1"/>
                <path d="M58 30 C38 6, 8 12, 14 31 C19 46, 44 40, 58 32 Z" fill="url(#bowGoldFinale)" stroke="#8C632B" stroke-width="1.2"/>
                <path d="M62 30 C82 6, 112 12, 106 31 C101 46, 76 40, 62 32 Z" fill="url(#bowGoldFinale)" stroke="#8C632B" stroke-width="1.2"/>
                <rect x="50" y="21" width="20" height="18" rx="6" fill="url(#bowGoldFinale)" stroke="#8C632B" stroke-width="1.2"/>
                <path d="M60 33.5s-3.5-2.1-3.5-4.3c0-1.1.9-2 2-2 .6 0 1.1.3 1.5.8.4-.5.9-.8 1.5-.8 1.1 0 2 .9 2 2 0 2.2-3.5 4.3-3.5 4.3z" fill="#642B40"/>
              </svg>
            </div>

            <div class="gift-box-lid flex items-center justify-between px-4" aria-hidden="true">
              <span class="text-[10px] font-semibold uppercase tracking-[0.24em] text-burgundy">Finale</span>
              <div class="gift-lid-ribbon-v"></div>
              <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-burgundy text-champagne">Wax-Sealed</span>
            </div>

            <div class="gift-satin-ribbon-v" aria-hidden="true"></div>

            <div class="gift-luxury-tag text-cream">
              <div>
                <div class="flex items-center justify-between mb-4">
                  <div class="w-[3.35rem] h-[3.35rem] rounded-2xl bg-white/10 border border-champagne/55 flex items-center justify-center">
                    <svg class="w-7 h-7 text-champagne" viewBox="0 0 32 32" fill="none">
                      <path d="M8 5.5h13l5 5V26a1.5 1.5 0 01-1.5 1.5h-16A1.5 1.5 0 017 26V7A1.5 1.5 0 018.5 5.5z" stroke="currentColor" stroke-width="1.6"/>
                      <path d="M11 13h10M11 17.5h10M11 22h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                      <circle cx="21.5" cy="22" r="2.8" fill="#D9B77C"/>
                    </svg>
                  </div>
                  <span class="text-[10px] font-semibold uppercase tracking-[0.24em] text-champagne bg-white/10 px-3 py-1 rounded-full border border-champagne/35">
                    Heartpiece
                  </span>
                </div>

                <h2 class="font-editorial text-2xl sm:text-[1.7rem] font-semibold text-cream leading-snug mb-2">
                  A Heartfelt Letter for You
                </h2>
                <p class="text-sm text-blush/85 leading-relaxed">
                  When you’ve savoured your gifts, break the wax seal on my personal handwritten birthday letter.
                </p>
              </div>

              <div class="mt-5 pt-3.5 border-t border-white/15 flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.18em] text-champagne">
                <span>Read Your Letter</span>
                <span class="w-7 h-7 rounded-full bg-champagne/20 border border-champagne/50 flex items-center justify-center group-hover:translate-y-0.5 transition">↓</span>
              </div>
            </div>

          </div>
        </a>
      </div>
    </section>

    <!-- ==================================================================
         SECTION 4B: REAL-WORLD BIRTHDAY SURPRISES (BIRTHDAY CAKE & GIFT HAMPER)
         Positioned right before the Final Heartfelt Letter!
         ================================================================== -->
    <?php if ($realGiftsEnabled): ?>
    <section id="real-birthday-gifts-section" class="relative py-20 sm:py-28 px-5 sm:px-8 overflow-hidden">
      <div class="max-w-5xl mx-auto">
        <div class="text-center max-w-2xl mx-auto mb-12 sm:mb-16">
          <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-burgundy text-champagne border border-champagne/45 text-[11px] uppercase tracking-[0.26em] shadow-sm mb-4">
            <span>✦</span>
            <span>Chapter II • Real-World Birthday Delivery</span>
            <span>✦</span>
          </span>
          <h2 class="font-editorial text-4xl sm:text-5xl font-semibold text-burgundy leading-tight mb-4">
            <?= e($settings['real_gifts_heading'] ?? 'Real-Life Surprises Waiting for You ❤️') ?>
          </h2>
          <p class="font-editorial italic text-lg sm:text-xl text-burgundy/80 leading-relaxed">
            <?= e($settings['real_gifts_subheading'] ?? 'Because a day as special as yours deserves sweet moments you can hold, taste, and cherish in real life too...') ?>
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-7 sm:gap-9">

          <!-- Real Gift 01: Special Birthday Cake -->
          <article data-real-gift-card="real_cake" tabindex="0" role="button"
            aria-label="Unveil your real-life Birthday Cake surprise"
            class="real-gift-card relative rounded-[2.2rem] webapp-luxury-card overflow-hidden cursor-pointer select-none group min-h-[470px] flex flex-col justify-between">

            <!-- Velvet & Champagne Mystery Veil Overlay -->
            <div class="real-gift-veil absolute inset-0 z-20 p-8 flex flex-col items-center justify-center text-center text-cream">
              <div class="w-20 h-20 rounded-full bg-champagne/20 border-2 border-champagne/65 flex items-center justify-center mb-5 shadow-xl group-hover:scale-110 transition">
                <svg class="w-10 h-10 text-champagne" viewBox="0 0 36 36" fill="none">
                  <path d="M18 6c1.5 2.2 1.5 4.2 0 5.5-1.5-1.3-1.5-3.3 0-5.5z" fill="currentColor"/>
                  <rect x="17" y="11.5" width="2" height="4.5" rx="1" fill="currentColor"/>
                  <rect x="9" y="16" width="18" height="6.5" rx="2.5" stroke="currentColor" stroke-width="1.8"/>
                  <rect x="6" y="22.5" width="24" height="8" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="1.8"/>
                  <path d="M9 19.5c2 1.5 4 0 6 0s4 1.5 6 0 4 0 6 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
              </div>
              <span class="text-[10px] uppercase tracking-[0.28em] text-champagne mb-2">
                Real-World Surprise #01
              </span>
              <h3 class="font-editorial text-3xl font-semibold text-cream mb-3">
                Something Sweet For Today
              </h3>
              <p class="text-xs sm:text-sm text-blush/85 max-w-xs mb-6 leading-relaxed">
                A special birthday treat prepared for you in real life—tap the golden seal to unveil it!
              </p>
              <span class="btn-champagne shimmer-btn rounded-full px-7 py-3 text-xs font-semibold uppercase tracking-[0.18em]">
                Unveil Surprise #1 ✨
              </span>
            </div>

            <!-- Unveiled Luxury Cake Showcase -->
            <div class="relative h-64 sm:h-72 bg-blush/35 overflow-hidden">
              <img src="<?= e($realCakeImg) ?>" alt="<?= e($settings['real_cake_title'] ?? 'Special Birthday Cake') ?>" loading="lazy"
                   class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-700">
              <span class="absolute top-4 left-4 px-3.5 py-1 rounded-full bg-burgundy/90 backdrop-blur-md text-champagne text-[10px] font-semibold uppercase tracking-[0.2em] border border-champagne/40">
                <?= e($settings['real_cake_tag'] ?? 'Real Surprise 01 • Sweet Celebration') ?>
              </span>
            </div>
            <div class="p-7 sm:p-8 flex-1 flex flex-col justify-between">
              <div>
                <h3 class="font-editorial text-2xl sm:text-3xl font-semibold text-burgundy mb-2.5">
                  <?= e($settings['real_cake_title'] ?? 'A Special Birthday Cake for You 🎂') ?>
                </h3>
                <p class="text-sm sm:text-base text-burgundy/80 leading-relaxed">
                  <?= e($settings['real_cake_message'] ?? '') ?>
                </p>
              </div>
              <div class="mt-5 pt-4 border-t border-rosegold/20 flex items-center justify-between text-xs uppercase tracking-[0.18em] text-rosegold">
                <span>Made With Love for <?= e($dateDisplay) ?></span>
                <span>🎂✨</span>
              </div>
            </div>
          </article>

          <!-- Real Gift 02: Curated Luxury Gift Hamper -->
          <article data-real-gift-card="real_hamper" tabindex="0" role="button"
            aria-label="Unveil your real-life Birthday Gift Hamper surprise"
            class="real-gift-card relative rounded-[2.2rem] webapp-luxury-card overflow-hidden cursor-pointer select-none group min-h-[470px] flex flex-col justify-between">

            <!-- Velvet & Champagne Mystery Veil Overlay -->
            <div class="real-gift-veil absolute inset-0 z-20 p-8 flex flex-col items-center justify-center text-center text-cream">
              <div class="w-20 h-20 rounded-full bg-champagne/20 border-2 border-champagne/65 flex items-center justify-center mb-5 shadow-xl group-hover:scale-110 transition">
                <svg class="w-10 h-10 text-champagne" viewBox="0 0 36 36" fill="none">
                  <rect x="7" y="16" width="22" height="14.5" rx="2.5" fill="currentColor" fill-opacity="0.2" stroke="currentColor" stroke-width="1.8"/>
                  <rect x="5.5" y="11.5" width="25" height="4.8" rx="1.8" stroke="currentColor" stroke-width="1.8"/>
                  <path d="M18 11.5v19" stroke="currentColor" stroke-width="1.8"/>
                  <path d="M18 11.5c-3-4.8-7.8-3.8-7.8-1 0 1.9 3.6 1 7.8 1zm0 0c3-4.8 7.8-3.8 7.8-1 0 1.9-3.6 1-7.8 1z" fill="currentColor" fill-opacity="0.35" stroke="currentColor" stroke-width="1.6"/>
                </svg>
              </div>
              <span class="text-[10px] uppercase tracking-[0.28em] text-champagne mb-2">
                Real-World Surprise #02
              </span>
              <h3 class="font-editorial text-3xl font-semibold text-cream mb-3">
                Curated Especially For You
              </h3>
              <p class="text-xs sm:text-sm text-blush/85 max-w-xs mb-6 leading-relaxed">
                A handpicked birthday gift waiting for you—tap the ribbon seal to peek inside!
              </p>
              <span class="btn-champagne shimmer-btn rounded-full px-7 py-3 text-xs font-semibold uppercase tracking-[0.18em]">
                Unveil Surprise #2 🎀
              </span>
            </div>

            <!-- Unveiled Luxury Gift Hamper Showcase -->
            <div class="relative h-64 sm:h-72 bg-blush/35 overflow-hidden">
              <img src="<?= e($realHamperImg) ?>" alt="<?= e($settings['real_hamper_title'] ?? 'Birthday Gift Hamper') ?>" loading="lazy"
                   class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-700">
              <span class="absolute top-4 left-4 px-3.5 py-1 rounded-full bg-burgundy/90 backdrop-blur-md text-champagne text-[10px] font-semibold uppercase tracking-[0.2em] border border-champagne/40">
                <?= e($settings['real_hamper_tag'] ?? 'Real Surprise 02 • Handpicked With Love') ?>
              </span>
            </div>
            <div class="p-7 sm:p-8 flex-1 flex flex-col justify-between">
              <div>
                <h3 class="font-editorial text-2xl sm:text-3xl font-semibold text-burgundy mb-2.5">
                  <?= e($settings['real_hamper_title'] ?? 'A Curated Birthday Gift Hamper 🎁') ?>
                </h3>
                <p class="text-sm sm:text-base text-burgundy/80 leading-relaxed">
                  <?= e($settings['real_hamper_message'] ?? '') ?>
                </p>
              </div>
              <div class="mt-5 pt-4 border-t border-rosegold/20 flex items-center justify-between text-xs uppercase tracking-[0.18em] text-rosegold">
                <span>Handpicked by <?= e($settings['sender_name'] ?? 'Asif ❤️') ?></span>
                <span>🎁🌹</span>
              </div>
            </div>
          </article>

        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ==================================================================
         SECTION 5: THE FINAL SURPRISE – A HEARTFELT LETTER
         ================================================================== -->
    <section id="heartfelt-letter-section" class="relative py-24 sm:py-32 px-5 sm:px-8 overflow-hidden">
      <div class="max-w-3xl mx-auto">

        <div class="text-center mb-12">
          <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blush/70 border border-rosegold/30 text-[11px] uppercase tracking-[0.26em] text-burgundy mb-4">
            <span>✦</span>
            <span>The Heart of Your Little World</span>
            <span>✦</span>
          </span>
          <h2 class="font-editorial text-3xl sm:text-5xl font-semibold text-burgundy leading-tight">
            <?= e($settings['letter_intro_prompt'] ?? "Febeena, there's something I've been wanting to tell you...") ?>
          </h2>
        </div>

        <!-- Stage 1: Closed Luxury Envelope with Embossed Wax Seal -->
        <div id="closed-letter-stage" class="envelope-stage max-w-xl mx-auto">
          <div class="relative rounded-[2rem] bg-gradient-to-b from-[#FDF4EA] to-[#F5E4D4] border border-champagne/60 shadow-2xl p-8 sm:p-14 text-center overflow-hidden">
            <!-- Envelope V-Flap Decorative Lines -->
            <svg class="absolute inset-x-0 top-0 w-full h-36 text-rosegold/25 pointer-events-none" viewBox="0 0 400 130" preserveAspectRatio="none">
              <path d="M0,0 L200,118 L400,0" fill="rgba(197,138,145,0.10)" stroke="currentColor" stroke-width="1.5"/>
            </svg>

            <!-- Subtle Pressed Rose Ornament -->
            <p class="relative z-10 text-xs uppercase tracking-[0.28em] text-rosegold mb-6 pt-6">
              For <?= e($fullName) ?>
            </p>

            <!-- Embossed Burgundy & Gold Wax Seal -->
            <button type="button" id="open-final-letter-btn"
              class="relative z-10 mx-auto my-4 flex flex-col items-center group focus:outline-none">
              <div class="wax-seal mb-6">
                <span class="font-calligraphy text-3xl text-champagne select-none">F</span>
              </div>
              <span class="btn-burgundy shimmer-btn rounded-full px-8 py-4 text-xs sm:text-sm font-semibold uppercase tracking-[0.18em] inline-flex items-center gap-2">
                <span><?= e($settings['letter_button_text'] ?? 'OPEN YOUR LETTER 💌') ?></span>
              </span>
            </button>

            <p class="relative z-10 mt-5 font-editorial italic text-sm text-burgundy/65">
              Tap the wax seal to unfold your handwritten letter
            </p>
          </div>
        </div>

        <!-- Stage 2: Unfolded Warm Cream Handwritten Letter with Live Ink-Pen Animation -->
        <article id="opened-letter-stage" class="hidden cream-letter-paper rounded-[1.8rem] px-6 py-10 sm:px-14 sm:py-16">
          <!-- Subtle Corner Rose Ornaments -->
          <div class="pointer-events-none absolute top-4 right-5 text-2xl opacity-65 select-none" aria-hidden="true">🌹</div>
          <div class="pointer-events-none absolute bottom-4 left-5 text-2xl opacity-55 select-none" aria-hidden="true">🌸</div>

          <div class="max-w-2xl mx-auto">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rosegold/25 pb-4 mb-8 text-xs uppercase tracking-[0.2em] text-rosegold">
              <span id="letter-writing-status" class="inline-flex items-center gap-1.5">
                <span>✒️</span>
                <span>Handwriting for <?= e($shortName) ?>...</span>
              </span>
              <div class="flex items-center gap-3">
                <button type="button" id="skip-letter-handwriting" class="underline hover:text-burgundy transition">
                  Reveal Full Letter
                </button>
                <button type="button" id="replay-letter-handwriting" class="hidden underline hover:text-burgundy transition">
                  Replay Handwriting ✒️
                </button>
              </div>
            </div>

            <!-- Calligraphic Salutation (Sweeping Ink Reveal) -->
            <h3 id="letter-salutation-el" class="ink-stroke-reveal font-calligraphy text-4xl sm:text-5xl text-burgundy mb-7">
              <?= e($settings['letter_salutation'] ?? 'My Dear Febeena,') ?>
            </h3>

            <!-- Live Pen-Written Body Paragraphs Container -->
            <div id="letter-handwriting-body" class="space-y-6 font-handwriting text-[1.55rem] sm:text-[1.78rem] leading-[1.68] text-[#3E1929] min-h-[220px]"></div>

            <!-- Fallback Noscript Content -->
            <noscript>
              <div class="space-y-6 font-handwriting text-2xl text-[#3E1929]">
                <?php foreach ($letterParagraphs as $para): ?>
                  <p><?= nl2br(e($para)) ?></p>
                <?php endforeach; ?>
              </div>
            </noscript>

            <!-- Sign-off & Sweeping Calligraphy Signature -->
            <div id="letter-signoff-wrap" class="opacity-0 transition-opacity duration-700 mt-12 pt-6 border-t border-rosegold/20 text-right">
              <p id="letter-signoff-el" class="font-handwriting text-2xl sm:text-3xl text-burgundy/85 mb-1"></p>
              <div class="inline-block text-right">
                <p id="letter-signature-el" class="ink-stroke-reveal font-calligraphy text-4xl sm:text-5xl text-burgundy pr-1">
                  <?= e($settings['letter_signature'] ?? 'Asif ❤️') ?>
                </p>
                <svg id="letter-signature-flourish" class="signature-flourish-svg w-44 h-5 ml-auto text-champagne" viewBox="0 0 220 26" fill="none">
                  <path d="M8 18 C65 4, 145 24, 212 9 C178 21, 118 22, 72 15" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
              </div>
            </div>
          </div>
        </article>

      </div>
    </section>

    <!-- ==================================================================
         SECTION 6: SPECIAL PLACE – OUR MOMENT TOGETHER
         ================================================================== -->
    <?php if ($specialPlaceEnabled): ?>
    <section id="special-place-section" class="relative min-h-[100dvh] flex items-center justify-center overflow-hidden bg-[#260E18] text-cream">
      <!-- Golden Sunset Photograph / Romantic Scene with Slow Cinematic Camera Drift -->
      <div class="absolute inset-0 overflow-hidden">
        <img
          src="<?= e($specialPlaceImg) ?>"
          alt="Our Special Place Together"
          loading="lazy"
          class="ken-burns-scene w-full h-full object-cover object-center opacity-80"
        >
        <!-- Warm Golden Sunset & Romantic Vignette Overlay -->
        <div class="absolute inset-0 bg-gradient-to-b from-[#2B0F1B]/75 via-[#642B40]/35 to-[#1E0A13]/90"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_45%,rgba(217,183,124,0.25),transparent_65%)]"></div>
      </div>

      <!-- Content Overlay -->
      <div class="relative z-10 max-w-3xl mx-auto px-6 py-24 text-center space-y-8">
        <span class="sp-reveal inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-champagne/40 text-[11px] uppercase tracking-[0.28em] text-champagne">
          <span>✦</span>
          <span>Our Moment Together</span>
          <span>✦</span>
        </span>

        <h2 class="sp-reveal font-editorial text-4xl sm:text-6xl font-semibold text-cream tracking-tight">
          <?= e($settings['special_place_heading'] ?? 'One More Thing...') ?>
        </h2>

        <div class="sp-reveal glass-dark rounded-[2rem] p-7 sm:p-11 max-w-2xl mx-auto space-y-6">
          <p class="font-editorial italic text-2xl sm:text-3xl text-cream leading-relaxed">
            “<?= e($settings['special_place_quote_1'] ?? 'Some places become special not because of where they are, but because of the moments and people we share them with.') ?>”
          </p>
          <div class="w-16 h-px bg-gradient-to-r from-transparent via-champagne to-transparent mx-auto"></div>
          <p class="font-handwriting text-3xl sm:text-4xl text-champagne">
            <?= e($settings['special_place_quote_2'] ?? "Here's to more beautiful memories together. ❤️") ?>
          </p>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ==================================================================
         SECTION 7: FINAL BIRTHDAY CELEBRATION
         ================================================================== -->
    <section id="birthday-finale-section" class="relative min-h-[100dvh] flex flex-col items-center justify-center px-5 pt-24 pb-36 overflow-hidden bg-gradient-to-b from-[#2A0F1B] via-[#4D1F32] to-[#2B0F1B] text-cream text-center">
      <!-- Golden Glow Halo -->
      <div class="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[28rem] h-[28rem] rounded-full bg-champagne/15 blur-3xl"></div>

      <div class="relative z-10 max-w-3xl mx-auto">
        <p class="finale-reveal text-xs sm:text-sm uppercase tracking-[0.34em] text-champagne mb-3">
          <?= e($settings['finale_subheading'] ?? 'December 30 – Your Special Day') ?>
        </p>

        <h2 class="finale-reveal font-editorial text-4xl sm:text-6xl md:text-7xl font-bold tracking-wide text-transparent bg-clip-text bg-gradient-to-r from-blush via-champagne to-blush leading-tight mb-10">
          <?= e($settings['finale_heading'] ?? 'HAPPY BIRTHDAY FEBEENA!') ?>
        </h2>

        <!-- Interactive Animated Luxury Birthday Cake with Glowing Candles -->
        <div class="finale-reveal my-8 flex flex-col items-center">
          <div id="birthday-cake-widget" class="relative pt-12 pb-3 px-8 cursor-pointer select-none group" role="button" tabindex="0" aria-label="Tap to make a wish and blow out the birthday candles">
            <!-- 3 Glowing Candles -->
            <div class="flex items-end justify-center gap-7 mb-0 relative z-20">
              <?php for ($c = 0; $c < 3; $c++): ?>
                <div class="flex flex-col items-center">
                  <div class="candle-flame mb-1" data-candle-flame></div>
                  <div class="w-3 h-11 rounded-t-md bg-gradient-to-b from-cream via-blush to-rosegold border border-champagne/60 shadow-sm"></div>
                </div>
              <?php endfor; ?>
            </div>

            <!-- Top Tier -->
            <div class="w-40 sm:w-48 h-14 mx-auto rounded-t-2xl bg-gradient-to-b from-[#FFF8F0] to-[#F7DDE5] border-2 border-champagne/70 relative shadow-lg overflow-hidden">
              <div class="absolute top-0 inset-x-0 h-4 bg-rosegold/35 rounded-b-full"></div>
              <div class="flex justify-around pt-5 text-xs text-rosegold">
                <span>♥</span><span>✦</span><span>♥</span><span>✦</span><span>♥</span>
              </div>
            </div>

            <!-- Bottom Grand Tier -->
            <div class="w-56 sm:w-68 h-20 mx-auto -mt-1 rounded-t-2xl rounded-b-xl bg-gradient-to-b from-[#F7DDE5] via-[#E9BFC9] to-[#C58A91] border-2 border-champagne/80 relative shadow-2xl flex items-center justify-center">
              <span class="font-calligraphy text-2xl sm:text-3xl text-burgundy drop-shadow-sm">
                <?= e($shortName) ?> ❤️
              </span>
            </div>

            <!-- Champagne Gold Cake Stand -->
            <div class="w-64 sm:w-76 h-3.5 mx-auto rounded-full bg-gradient-to-r from-[#B89255] via-[#F2DCAA] to-[#B89255] shadow-xl"></div>
            <div class="w-24 h-4 mx-auto bg-gradient-to-b from-[#C7A163] to-[#9A753B] rounded-b-xl"></div>
          </div>

          <button type="button" id="blow-candles-btn"
            class="mt-4 px-6 py-2.5 rounded-full bg-white/10 hover:bg-white/20 border border-champagne/45 text-xs uppercase tracking-[0.2em] text-champagne transition">
            🎂 Touch the Cake for Birthday Music &amp; Make a Wish ✨
          </button>

          <p id="wish-granted-msg" class="hidden mt-4 font-handwriting text-3xl text-blush">
            May every single wish in your heart come true this year! 🎆❤️
          </p>
        </div>

        <!-- ==============================================================
             SURPRISE BIRTHDAY SELFIE STUDIO (Asks Febeena for a Solo Selfie,
             Then Automatically Surprises Her by Generating Asif Beside Her!)
             ============================================================== -->
        <?php if ($selfieBoothEnabled): ?>
        <div id="together-selfie-studio" class="finale-reveal my-12 max-w-2xl mx-auto glass-dark rounded-[2rem] p-6 sm:p-10 border border-champagne/45 text-center space-y-6">
          <span class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-champagne/20 border border-champagne/45 text-[11px] uppercase tracking-[0.26em] text-champagne">
            <span>📸</span>
            <span>One Last Birthday Surprise</span>
            <span>✨</span>
          </span>

          <h3 class="font-editorial text-3xl sm:text-4xl font-semibold text-cream leading-snug">
            <?= e($shortName) ?>, Capture Your Birthday Smile! 📸✨
          </h3>
          <p class="font-editorial italic text-lg sm:text-xl text-blush/90 max-w-lg mx-auto">
            Before this journey ends, take a quick birthday selfie—a special little surprise will appear the moment you snap it! ❤️
          </p>

          <!-- Hidden preload portrait of Asif (strictly hidden until composite generation!) -->
          <img id="partner-selfie-source" src="<?= e($partnerSelfieImg) ?>" alt="" crossorigin="anonymous" class="hidden" aria-hidden="true">

          <!-- Step A: Solo Selfie Invitation (Hidden automatically whenever a last selfie already exists!) -->
          <div id="selfie-invite-stage" class="<?= $hasSavedSelfie ? 'hidden ' : '' ?>space-y-5">
            <div class="mx-auto max-w-sm rounded-3xl p-7 border border-champagne/40 bg-gradient-to-b from-white/10 to-burgundy/35 shadow-xl flex flex-col items-center justify-center space-y-3">
              <div class="w-20 h-20 rounded-full bg-champagne/20 border border-champagne/55 flex items-center justify-center text-4xl shadow-inner">
                🤳
              </div>
              <p class="font-editorial text-xl text-cream font-medium">
                Show That Beautiful Birthday Smile
              </p>
              <p class="text-xs text-blush/75 max-w-xs">
                Open your camera and snap a selfie to unlock your secret keepsake photo!
              </p>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-1">
              <button type="button" id="start-selfie-camera-btn"
                class="w-full sm:w-auto btn-champagne shimmer-btn rounded-full px-8 py-4 text-xs sm:text-sm font-semibold uppercase tracking-[0.16em] inline-flex items-center justify-center gap-2">
                <span>📸 Take My Birthday Selfie</span>
              </button>

              <label class="w-full sm:w-auto px-7 py-4 rounded-full bg-white/10 hover:bg-white/20 border border-blush/35 text-xs uppercase tracking-[0.16em] text-cream cursor-pointer transition inline-flex items-center justify-center gap-2">
                <span>📱 Snap / Upload Photo</span>
                <input type="file" id="selfie-file-input" accept="image/*" capture="user" class="hidden">
              </label>
            </div>

            <div id="back-to-last-selfie-wrap" class="<?= $hasSavedSelfie ? '' : 'hidden ' ?>pt-1">
              <button type="button" id="back-to-last-selfie-btn"
                class="text-xs uppercase tracking-[0.18em] text-champagne underline hover:text-cream transition">
                ← Keep Showing Our Last Selfie
              </button>
            </div>
            <p id="selfie-camera-error" class="hidden text-xs text-rose-200 bg-rose-950/60 border border-rose-300/30 rounded-xl px-4 py-2.5"></p>
          </div>

          <!-- Step B: Solo Live Front-Camera Mirror Viewfinder (No spoiler before snap!) -->
          <div id="selfie-camera-stage" class="hidden space-y-5">
            <div class="relative mx-auto max-w-md rounded-2xl overflow-hidden border-2 border-champagne/70 shadow-2xl bg-black aspect-[4/5]">
              <video id="selfie-live-video" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]"></video>
              <div class="pointer-events-none absolute inset-0 ring-1 ring-inset ring-white/20"></div>

              <!-- 3..2..1 Countdown Overlay -->
              <div id="selfie-countdown-badge" class="hidden absolute inset-0 bg-black/35 flex items-center justify-center">
                <span id="selfie-countdown-num" class="font-editorial text-7xl sm:text-8xl font-bold text-champagne drop-shadow-2xl">3</span>
              </div>

              <div class="pointer-events-none absolute bottom-3 inset-x-0 text-center">
                <span class="px-4 py-1 rounded-full bg-black/55 text-[11px] text-cream tracking-wider">
                  Give your brightest birthday smile! ✨
                </span>
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3">
              <button type="button" id="capture-selfie-now-btn"
                class="btn-champagne shimmer-btn rounded-full px-9 py-4 text-xs sm:text-sm font-semibold uppercase tracking-[0.18em]">
                ✨ Snap Selfie!
              </button>
              <button type="button" id="cancel-selfie-camera-btn"
                class="px-5 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-xs uppercase tracking-wider text-blush">
                Cancel
              </button>
            </div>
          </div>

          <!-- Step C: Surprise Reveal — Always Shows the Last Taken Together-Selfie! -->
          <div id="selfie-result-stage" class="<?= $hasSavedSelfie ? '' : 'hidden ' ?>space-y-6 pt-2">
            <div class="space-y-1">
              <span class="inline-block px-3.5 py-1 rounded-full bg-champagne/25 border border-champagne/50 text-[11px] uppercase tracking-[0.24em] text-champagne">
                ✨ Our Birthday Selfie Keepsake ✨
              </span>
              <p class="font-handwriting text-3xl sm:text-4xl text-champagne pt-1">
                Surprise! You didn’t think I’d let you take a birthday selfie without me, did you? 🥰❤️
              </p>
            </div>

            <div id="selfie-polaroid-card" class="mx-auto max-w-xl rounded-2xl overflow-hidden shadow-2xl border border-champagne/60 bg-cream p-2 sm:p-3">
              <canvas id="together-selfie-canvas" width="1440" height="1160" class="hidden"></canvas>
              <img id="together-selfie-output" src="<?= e($latestSelfiePath) ?>" alt="Our Birthday Selfie Together" class="w-full h-auto rounded-xl block">
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3">
              <a id="download-selfie-link" href="<?= $hasSavedSelfie ? e($latestSelfiePath) : '#' ?>" download="Febeena_Asif_Birthday_Selfie.png"
                 class="btn-champagne shimmer-btn rounded-full px-7 py-3.5 text-xs font-semibold uppercase tracking-[0.16em] inline-flex items-center gap-2">
                <span>💝 Save Our Selfie Together</span>
              </a>
              <button type="button" id="retake-selfie-btn"
                class="px-6 py-3.5 rounded-full bg-white/15 hover:bg-white/25 border border-blush/35 text-xs font-semibold uppercase tracking-[0.15em] text-cream">
                🔄 Take Another Selfie
              </button>
              <button type="button" id="selfie-fireworks-again-btn"
                class="px-6 py-3.5 rounded-full bg-burgundy/80 hover:bg-burgundy border border-champagne/45 text-xs font-semibold uppercase tracking-[0.15em] text-champagne">
                🎆 Fireworks Again!
              </button>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Finale Controls: Celebrate Fireworks + Music + Replay Our Little World -->
        <div class="finale-reveal mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
          <button type="button" id="replay-world-btn"
            class="btn-champagne shimmer-btn rounded-full px-9 py-4 text-xs sm:text-sm font-semibold uppercase tracking-[0.18em] inline-flex items-center gap-2">
            <span><?= e($settings['finale_replay_text'] ?? 'REPLAY OUR LITTLE WORLD ❤️') ?></span>
          </button>

          <button type="button" id="trigger-fireworks-btn"
            class="px-7 py-4 rounded-full glass-dark text-xs uppercase tracking-[0.18em] text-blush hover:text-white transition">
            🎆 Launch Fireworks
          </button>
        </div>

        <p class="mt-14 text-xs tracking-[0.22em] uppercase text-blush/55">
          Made Exclusively for <?= e($fullName) ?> • With All My Love
        </p>
      </div>
    </section>

  </main>

  <!-- ====================================================================
       FLOATING iOS-STYLE BOTTOM WEBAPP NAVIGATION DOCK
       ==================================================================== -->
  <nav aria-label="Journey Sections"
    class="webapp-bottom-dock fixed bottom-3.5 left-1/2 -translate-x-1/2 z-40 px-2 pt-2 rounded-full flex items-center gap-1 sm:gap-1.5 max-w-[95vw]">
    <a href="#surprise-dashboard" data-dock-link="surprise-dashboard"
       class="dock-nav-item is-active px-3.5 py-2 rounded-full text-[11px] font-semibold tracking-wide text-blush/90 flex items-center gap-1.5 whitespace-nowrap">
      <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 01-2 2H7a2 2 0 01-2-2v-7M7.5 8a2.5 2.5 0 010-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 010 5"/></svg>
      <span>Surprises</span>
    </a>
    <?php if ($realGiftsEnabled): ?>
    <a href="#real-birthday-gifts-section" data-dock-link="real-birthday-gifts-section"
       class="dock-nav-item px-3.5 py-2 rounded-full text-[11px] font-semibold tracking-wide text-blush/90 flex items-center gap-1.5 whitespace-nowrap">
      <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-8a2 2 0 00-2-2H6a2 2 0 00-2 2v8M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1M2 21h20M7 8v3M12 8v3M17 8v3M7 4h.01M12 4h.01M17 4h.01"/></svg>
      <span>Cake &amp; Gift</span>
    </a>
    <?php endif; ?>
    <a href="#heartfelt-letter-section" data-dock-link="heartfelt-letter-section"
       class="dock-nav-item px-3.5 py-2 rounded-full text-[11px] font-semibold tracking-wide text-blush/90 flex items-center gap-1.5 whitespace-nowrap">
      <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 7L2 7"/></svg>
      <span>Letter</span>
    </a>
    <?php if ($selfieBoothEnabled): ?>
    <a href="#together-selfie-studio" data-dock-link="together-selfie-studio"
       class="dock-nav-item px-3.5 py-2 rounded-full text-[11px] font-semibold tracking-wide text-blush/90 flex items-center gap-1.5 whitespace-nowrap">
      <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 00-2 2v9a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
      <span>Selfie</span>
    </a>
    <?php endif; ?>
    <a href="#birthday-finale-section" data-dock-link="birthday-finale-section"
       class="dock-nav-item px-3.5 py-2 rounded-full text-[11px] font-semibold tracking-wide text-blush/90 flex items-center gap-1.5 whitespace-nowrap">
      <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.9 5.8h6.1l-4.9 3.6 1.9 5.8L12 14.6l-5 3.6 1.9-5.8L4 8.8h6.1L12 3z"/></svg>
      <span class="hidden sm:inline">Finale</span>
    </a>
  </nav>

  <!-- ====================================================================
       FULL-SCREEN LUXURY SURPRISE SANCTUARY MODAL (Hosts Surprises 01 - 07)
       ==================================================================== -->
  <div id="surprise-modal" class="fixed inset-0 z-50 hidden bg-[#230C15]/75 backdrop-blur-lg overflow-y-auto" role="dialog" aria-modal="true">
    <div class="min-h-[100dvh] px-3 py-6 sm:px-6 sm:py-10 flex items-center justify-center">
      <div id="surprise-modal-panel" class="relative w-full max-w-4xl rounded-[2rem] bg-cream border border-champagne/50 shadow-2xl overflow-hidden text-burgundy">

        <!-- Modal Sticky Header -->
        <div class="sticky top-0 z-20 px-5 sm:px-8 py-4 bg-cream/95 backdrop-blur-md border-b border-rosegold/20 flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <span id="modal-surprise-badge" class="text-[11px] font-semibold uppercase tracking-[0.22em] text-rosegold bg-blush/60 px-3 py-1 rounded-full">
              Surprise
            </span>
            <h3 id="modal-surprise-title" class="font-editorial text-xl sm:text-2xl font-semibold text-burgundy truncate"></h3>
          </div>
          <button type="button" id="close-surprise-modal"
            class="w-9 h-9 rounded-full bg-blush/60 hover:bg-blush text-burgundy flex items-center justify-center text-lg transition"
            aria-label="Close surprise">
            ✕
          </button>
        </div>

        <!-- Modal Body Views -->
        <div class="p-5 sm:p-10">

          <!-- SURPRISE 01: Animated Envelope & Typewriter Sweet Message -->
          <div data-surprise-view="surprise_01" class="hidden">
            <div id="s01-envelope-cover" class="max-w-lg mx-auto py-8 text-center space-y-6">
              <div class="mx-auto w-28 h-20 rounded-2xl bg-gradient-to-br from-blush to-[#EBC3CE] border border-rosegold/45 shadow-lg flex items-center justify-center text-4xl">
                💌
              </div>
              <h4 class="font-editorial text-3xl font-semibold text-burgundy">
                <?= e($settings['surprise_01_title'] ?? 'A Message Just for You') ?>
              </h4>
              <p class="font-editorial italic text-lg text-burgundy/75">
                <?= e($settings['surprise_01_subtitle'] ?? 'Break the seal to read your first birthday note...') ?>
              </p>
              <button type="button" id="s01-open-btn"
                class="btn-burgundy shimmer-btn rounded-full px-8 py-3.5 text-xs font-semibold uppercase tracking-[0.18em]">
                Open Envelope 💌
              </button>
            </div>

            <div id="s01-letter-card" class="hidden cream-letter-paper rounded-2xl p-6 sm:p-10 max-w-2xl mx-auto">
              <?php if (!empty($settings['surprise_01_audio'])): ?>
                <div class="mb-6 p-3.5 rounded-xl bg-blush/45 border border-rosegold/30 flex flex-col sm:flex-row items-center justify-between gap-3">
                  <span class="text-xs font-semibold uppercase tracking-[0.16em] text-burgundy">🎙️ Personal Voice Note Attached</span>
                  <audio controls preload="metadata" src="<?= e($settings['surprise_01_audio']) ?>" class="h-9 w-full sm:w-64"></audio>
                </div>
              <?php endif; ?>

              <div id="s01-typewriter-output" class="font-handwriting text-2xl sm:text-3xl leading-relaxed text-[#3E1929] whitespace-pre-line typewriter-cursor min-h-[160px]"></div>

              <div class="mt-6 pt-4 border-t border-rosegold/20 flex items-center justify-between">
                <button type="button" id="s01-skip-typewriter" class="text-xs uppercase tracking-[0.16em] text-rosegold hover:text-burgundy">
                  Show Full Note Instantly
                </button>
                <span class="font-calligraphy text-3xl text-burgundy"><?= e($settings['sender_name'] ?? 'Asif ❤️') ?></span>
              </div>
            </div>
          </div>

          <!-- SURPRISE 02: Romantic Polaroid Masonry Photo Gallery + Music Toggle -->
          <div data-surprise-view="surprise_02" class="hidden space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-rosegold/20">
              <div>
                <p class="font-editorial italic text-lg text-burgundy/80">
                  Tap any Polaroid for full-screen viewing &amp; swipe through our memories.
                </p>
              </div>
              <button type="button" data-toggle-music
                class="music-paused self-start sm:self-auto px-4 py-2 rounded-full bg-blush/65 border border-rosegold/35 text-xs font-semibold text-burgundy inline-flex items-center gap-2">
                <span class="inline-flex items-end gap-0.5 h-3.5">
                  <span class="sound-bar"></span><span class="sound-bar"></span><span class="sound-bar"></span><span class="sound-bar"></span>
                </span>
                <span data-music-label>Music Off</span>
              </button>
            </div>

            <?php if (empty($galleryMemories)): ?>
              <p class="text-center py-12 text-burgundy/65 italic">Memories are waiting to be uploaded in the Admin Studio. 📸</p>
            <?php else: ?>
              <div class="masonry-grid pt-2">
                <?php foreach ($galleryMemories as $gIdx => $mem): ?>
                  <figure class="polaroid-card" data-lightbox-index="<?= (int)$gIdx ?>">
                    <div class="relative rounded-md overflow-hidden bg-blush/30">
                      <?php if (($mem['media_type'] ?? 'photo') === 'video'): ?>
                        <video src="<?= e($mem['file_path']) ?>" preload="metadata" muted playsinline class="w-full h-auto object-cover"></video>
                        <span class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-full bg-black/60 text-white text-[10px] uppercase tracking-wider">▶ Video</span>
                      <?php else: ?>
                        <picture>
                          <?php if (!empty($mem['webp_path'])): ?>
                            <source srcset="<?= e($mem['webp_path']) ?>" type="image/webp">
                          <?php endif; ?>
                          <img src="<?= e($mem['file_path']) ?>" alt="<?= e($mem['title']) ?>" loading="lazy" class="w-full h-auto object-cover">
                        </picture>
                      <?php endif; ?>
                    </div>
                    <figcaption class="pt-3 px-1 text-left">
                      <?php if (!empty($mem['memory_date'])): ?>
                        <span class="text-[10px] uppercase tracking-[0.2em] text-rosegold block mb-0.5"><?= e($mem['memory_date']) ?></span>
                      <?php endif; ?>
                      <h5 class="font-handwriting text-2xl text-burgundy leading-snug"><?= e($mem['title']) ?></h5>
                      <?php if (!empty($mem['caption'])): ?>
                        <p class="text-xs text-burgundy/75 mt-1 leading-relaxed"><?= e($mem['caption']) ?></p>
                      <?php endif; ?>
                    </figcaption>
                  </figure>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- SURPRISE 03: Things I Love About You ❤️ (Interactive Floating Heart Cards) -->
          <div data-surprise-view="surprise_03" class="hidden space-y-6">
            <div class="text-center max-w-xl mx-auto">
              <p class="font-editorial italic text-lg sm:text-xl text-burgundy/80">
                Tap each floating heart to reveal a reason why you mean so much to me.
              </p>
              <p id="hearts-revealed-counter" class="mt-2 text-xs uppercase tracking-[0.2em] text-rosegold">
                0 of <?= count($loveNotes) ?> Hearts Revealed
              </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 pt-2">
              <?php foreach ($loveNotes as $lIdx => $note): ?>
                <button type="button"
                  data-love-heart-card
                  class="heart-float-card text-left rounded-3xl p-6 bg-gradient-to-br from-white via-cream to-blush/55 border border-rosegold/30 shadow-md hover:shadow-xl transition relative overflow-hidden min-h-[185px] flex flex-col justify-between group">
                  <div class="flex items-center justify-between">
                    <span class="w-10 h-10 rounded-full bg-blush/75 flex items-center justify-center text-xl group-hover:scale-110 transition">
                      <?= e($note['icon'] ?: '❤️') ?>
                    </span>
                    <span class="text-[10px] uppercase tracking-[0.22em] text-rosegold">Reason #<?= $lIdx + 1 ?></span>
                  </div>

                  <!-- Sealed State -->
                  <div data-heart-front class="my-4">
                    <p class="font-editorial text-2xl font-semibold text-burgundy mb-1"><?= e($note['title']) ?></p>
                    <p class="text-xs uppercase tracking-[0.18em] text-rosegold">Tap heart to reveal ♥</p>
                  </div>

                  <!-- Revealed Appreciation Note -->
                  <div data-heart-back class="hidden my-3">
                    <p class="font-editorial font-semibold text-lg text-burgundy mb-1"><?= e($note['title']) ?></p>
                    <p class="text-sm text-burgundy/85 leading-relaxed"><?= e($note['message']) ?></p>
                  </div>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- SURPRISE 04: A Little Birthday Quiz 🎀 -->
          <div data-surprise-view="surprise_04" class="hidden">
            <div id="quiz-container" class="max-w-xl mx-auto py-4"></div>
          </div>

          <!-- SURPRISE 05: Open When You Need a Smile 😊 (Virtual Envelopes) -->
          <div data-surprise-view="surprise_05" class="hidden space-y-6">
            <p class="text-center font-editorial italic text-lg sm:text-xl text-burgundy/80 max-w-xl mx-auto">
              Choose whichever envelope matches your heart right now—and keep them for whenever you need a reminder.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <?php foreach ($envelopes as $eIdx => $env): ?>
                <button type="button"
                  data-open-envelope="<?= (int)$eIdx ?>"
                  class="text-left rounded-2xl p-5 bg-white/85 hover:bg-white border border-rosegold/30 shadow-sm hover:shadow-md transition flex items-center gap-4 group">
                  <div class="w-13 h-13 shrink-0 w-12 h-12 rounded-2xl flex items-center justify-center text-2xl text-white shadow-sm"
                       style="background-color: <?= e($env['accent_color'] ?: '#C58A91') ?>;">
                    <?= e($env['icon'] ?: '💌') ?>
                  </div>
                  <div class="min-w-0 flex-1">
                    <?php if (!empty($env['mood_tag'])): ?>
                      <span class="text-[10px] uppercase tracking-[0.2em] text-rosegold block"><?= e($env['mood_tag']) ?></span>
                    <?php endif; ?>
                    <h5 class="font-editorial text-xl font-semibold text-burgundy group-hover:text-[#8A3958] transition">
                      <?= e($env['label']) ?>
                    </h5>
                  </div>
                  <span class="text-rosegold group-hover:translate-x-1 transition">→</span>
                </button>
              <?php endforeach; ?>
            </div>

            <!-- Opened Envelope Letter Reader -->
            <div id="envelope-reader-box" class="hidden cream-letter-paper rounded-2xl p-6 sm:p-9 mt-6">
              <div class="flex items-center justify-between border-b border-rosegold/20 pb-3 mb-4">
                <div class="flex items-center gap-2">
                  <span id="env-reader-icon" class="text-2xl"></span>
                  <h5 id="env-reader-title" class="font-editorial text-2xl font-semibold text-burgundy"></h5>
                </div>
                <span id="env-reader-tag" class="text-[10px] uppercase tracking-[0.2em] text-rosegold"></span>
              </div>
              <div id="env-reader-audio-wrap" class="hidden mb-4">
                <audio id="env-reader-audio" controls class="w-full h-9"></audio>
              </div>
              <p id="env-reader-message" class="font-handwriting text-2xl sm:text-3xl leading-relaxed text-[#3E1929] whitespace-pre-line"></p>
            </div>
          </div>

          <!-- SURPRISE 06: Our Special Moments 🎞️ (Cinematic Story Film Timeline) -->
          <div data-surprise-view="surprise_06" class="hidden space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-rosegold/20">
              <p class="font-editorial italic text-lg text-burgundy/80">
                Chapters of our story—captured like scenes from a personal film.
              </p>
              <button type="button" id="autoplay-timeline-btn"
                class="self-start sm:self-auto px-4 py-2 rounded-full btn-burgundy text-xs font-semibold uppercase tracking-[0.15em]">
                ▶ Play Story Reel
              </button>
            </div>

            <div id="timeline-reel" class="relative pl-6 sm:pl-10 border-l-2 border-champagne/70 space-y-10">
              <?php foreach ($timelineMemories as $tIdx => $tMem): ?>
                <div data-timeline-step class="relative group">
                  <!-- Golden Timeline Node -->
                  <span class="absolute -left-[33px] sm:-left-[49px] top-2 w-4 h-4 rounded-full bg-champagne border-4 border-cream shadow"></span>

                  <div class="rounded-2xl bg-white/90 border border-rosegold/25 shadow-md overflow-hidden grid grid-cols-1 md:grid-cols-12">
                    <div class="md:col-span-5 bg-blush/30 relative min-h-[200px]">
                      <?php if (($tMem['media_type'] ?? 'photo') === 'video'): ?>
                        <video src="<?= e($tMem['file_path']) ?>" controls playsinline preload="metadata" class="w-full h-full object-cover"></video>
                      <?php else: ?>
                        <picture>
                          <?php if (!empty($tMem['webp_path'])): ?>
                            <source srcset="<?= e($tMem['webp_path']) ?>" type="image/webp">
                          <?php endif; ?>
                          <img src="<?= e($tMem['file_path']) ?>" alt="<?= e($tMem['title']) ?>" loading="lazy" class="w-full h-full max-h-72 object-cover">
                        </picture>
                      <?php endif; ?>
                    </div>
                    <div class="md:col-span-7 p-6 flex flex-col justify-center">
                      <span class="text-[11px] uppercase tracking-[0.24em] text-rosegold mb-1">
                        <?= e($tMem['memory_date'] ?: ('Scene 0' . ($tIdx + 1))) ?>
                      </span>
                      <h5 class="font-editorial text-2xl sm:text-3xl font-semibold text-burgundy mb-2">
                        <?= e($tMem['title']) ?>
                      </h5>
                      <p class="text-sm sm:text-base text-burgundy/80 leading-relaxed">
                        <?= e($tMem['caption']) ?>
                      </p>
                      <?php if (!empty($tMem['audio_path'])): ?>
                        <div class="mt-4 pt-3 border-t border-rosegold/15">
                          <audio controls preload="metadata" src="<?= e($tMem['audio_path']) ?>" class="w-full h-9"></audio>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- SURPRISE 07: Your Birthday Wish Box 🎁 -->
          <div data-surprise-view="surprise_07" class="hidden py-6 text-center">
            <div id="wishbox-closed-stage" class="max-w-md mx-auto space-y-6 py-6">
              <button type="button" id="open-wishbox-btn"
                class="mx-auto w-36 h-36 rounded-[2rem] bg-gradient-to-br from-burgundy via-[#7D3650] to-[#421728] border-2 border-champagne shadow-2xl flex items-center justify-center text-6xl hover:scale-105 active:scale-95 transition relative">
                <span>🎁</span>
                <span class="absolute -top-2 -right-2 px-2.5 py-0.5 rounded-full bg-champagne text-burgundy text-[10px] font-bold uppercase tracking-wider">Tap Me</span>
              </button>
              <h4 class="font-editorial text-3xl font-semibold text-burgundy">
                Your Birthday Wish Box Awaits
              </h4>
              <p class="text-sm text-burgundy/75">
                Tap the gift box to release golden lights, confetti, and my special birthday blessing for you.
              </p>
            </div>

            <div id="wishbox-opened-stage" class="hidden max-w-2xl mx-auto rounded-3xl p-8 sm:p-12 bg-gradient-to-br from-[#3D1626] via-[#642B40] to-[#461A2C] text-cream border border-champagne/60 shadow-2xl space-y-6 relative overflow-hidden">
              <div class="pointer-events-none absolute -top-16 left-1/2 -translate-x-1/2 w-72 h-72 rounded-full bg-champagne/25 blur-3xl"></div>
              <div class="text-5xl">✨🎂✨</div>
              <h4 class="font-editorial text-3xl sm:text-4xl font-semibold text-champagne">
                <?= e($settings['surprise_07_heading'] ?? 'May Every Wish Find Its Way to You ✨') ?>
              </h4>
              <p class="font-editorial italic text-xl sm:text-2xl text-cream/95 leading-relaxed whitespace-pre-line">
                <?= e($settings['surprise_07_message'] ?? '') ?>
              </p>
              <div class="pt-3">
                <button type="button" id="wishbox-more-confetti"
                  class="btn-champagne rounded-full px-6 py-2.5 text-xs font-semibold uppercase tracking-[0.18em]">
                  Shower More Wishes ✨
                </button>
              </div>
            </div>
          </div>

        </div>

        <!-- Modal Footer Navigation -->
        <div class="px-5 sm:px-8 py-4 bg-blush/30 border-t border-rosegold/20 flex items-center justify-between">
          <button type="button" id="modal-back-dashboard" class="text-xs font-semibold uppercase tracking-[0.16em] text-burgundy/75 hover:text-burgundy">
            ← All Gift Boxes
          </button>
          <button type="button" id="modal-next-surprise" class="px-5 py-2 rounded-full btn-burgundy text-xs font-semibold uppercase tracking-[0.15em]">
            Next Surprise →
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ====================================================================
       FULL-SCREEN PHOTO / VIDEO LIGHTBOX (With Smooth Swipe Navigation)
       ==================================================================== -->
  <div id="gallery-lightbox" class="fixed inset-0 z-[60] hidden bg-black/92 backdrop-blur-xl flex flex-col justify-between p-4 sm:p-8 text-cream select-none">
    <div class="flex items-center justify-between">
      <span id="lightbox-counter" class="text-xs uppercase tracking-[0.24em] text-champagne">1 / 1</span>
      <button type="button" id="lightbox-close" class="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-lg" aria-label="Close full-screen photo">
        ✕
      </button>
    </div>

    <div id="lightbox-touch-area" class="relative flex-1 flex items-center justify-center my-4 overflow-hidden">
      <button type="button" id="lightbox-prev" class="hidden sm:flex absolute left-2 z-10 w-11 h-11 rounded-full bg-white/10 hover:bg-white/25 items-center justify-center text-xl" aria-label="Previous memory">‹</button>
      <div id="lightbox-media-stage" class="max-h-[70dvh] max-w-4xl flex items-center justify-center"></div>
      <button type="button" id="lightbox-next" class="hidden sm:flex absolute right-2 z-10 w-11 h-11 rounded-full bg-white/10 hover:bg-white/25 items-center justify-center text-xl" aria-label="Next memory">›</button>
    </div>

    <div class="max-w-2xl mx-auto text-center space-y-1 pb-2">
      <p id="lightbox-date" class="text-[11px] uppercase tracking-[0.24em] text-champagne"></p>
      <h4 id="lightbox-title" class="font-editorial text-2xl sm:text-3xl text-cream"></h4>
      <p id="lightbox-caption" class="text-xs sm:text-sm text-blush/85"></p>
    </div>
  </div>

  <!-- Camera Shutter Flash Overlay -->
  <div id="camera-flash-overlay" class="camera-flash-overlay" aria-hidden="true"></div>

  <!-- Bootstrap Safe Escaped App Data -->
  <script>
    window.FEBEENA_APP = <?= json_encode($frontendData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  </script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
  <script src="https://unpkg.com/lenis@1.1.18/dist/lenis.min.js"></script>
  <script src="assets/js/audio.js?v=3"></script>
  <script src="assets/js/particles.js?v=3"></script>
  <script src="assets/js/app.js?v=3"></script>
</body>
</html>
