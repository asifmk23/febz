<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

// Strict Every-Open PIN Gate:
// Only allow showing the Welcome screen immediately after entering the PIN (valid one-time enter token).
// Every fresh open, new tab, or refresh of index.php requires entering the PIN again!
$enterToken = (string)($_GET['enter'] ?? '');
$validOnceToken = !empty($_SESSION['welcome_once_token'])
    && $enterToken !== ''
    && hash_equals((string)$_SESSION['welcome_once_token'], $enterToken);

if (!$validOnceToken) {
    require __DIR__ . '/login.php';
    exit;
}

// Consume the one-time welcome token immediately so refreshing or re-opening asks for the PIN
unset($_SESSION['welcome_once_token']);
$dashboardPassToken = (string)($_SESSION['dashboard_once_token'] ?? '');
if ($dashboardPassToken === '') {
    $dashboardPassToken = bin2hex(random_bytes(16));
    $_SESSION['dashboard_once_token'] = $dashboardPassToken;
}

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

$pdo = getDb();
$settings = getAllSettings($pdo);

$welcomeHeading = $settings['welcome_heading'] ?? 'Welcome to Your Little World, Febeena';
$welcomeSubheading = $settings['welcome_subheading'] ?? "Today isn't just another day. It's a celebration of someone who makes the world a little more beautiful.";
$welcomeCta = $settings['welcome_cta'] ?? 'LET THE SURPRISE BEGIN ❤️';
$birthdayDate = $settings['birthday_date_display'] ?? 'December 30';
$fullName = $settings['birthday_girl_full_name'] ?? 'Febeena Mohammad Iqbal';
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
  <title><?= e($welcomeHeading) ?> ❤️</title>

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

  <!-- Ambient Floating Hearts, Falling Rose Petals & Sparkling Particles -->
  <canvas id="ambient-canvas" aria-hidden="true"></canvas>
  <canvas id="celebration-canvas" aria-hidden="true"></canvas>

  <!-- Top Controls -->
  <header class="fixed top-0 inset-x-0 z-30 px-5 py-4 flex items-center justify-between">
    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full glass-cream text-[11px] uppercase tracking-[0.22em] text-burgundy/80">
      <span class="text-rosegold">♥</span>
      <span><?= e($birthdayDate) ?></span>
    </div>

    <div class="flex items-center gap-2">
      <?php if (isAdminAuthenticated()): ?>
        <a href="admin/index.php"
           class="px-3.5 py-1.5 rounded-full glass-cream text-xs font-medium text-burgundy hover:bg-white transition">
          ⚙ Admin Studio
        </a>
      <?php endif; ?>
      <button type="button" data-toggle-music
        class="px-3.5 py-1.5 rounded-full glass-cream text-xs font-medium text-burgundy hover:bg-white transition inline-flex items-center gap-2"
        aria-label="Toggle romantic piano music">
        <span class="inline-flex items-end gap-0.5 h-3.5">
          <span class="sound-bar"></span><span class="sound-bar"></span><span class="sound-bar"></span><span class="sound-bar"></span>
        </span>
        <span data-music-label>🎹 Piano On</span>
      </button>
      <button type="button" data-toggle-motion
        class="px-3.5 py-1.5 rounded-full glass-cream text-xs text-burgundy/85 hover:bg-white transition flex items-center gap-1.5">
        <span>✨</span>
        <span data-motion-label>Pause Symbols</span>
      </button>
    </div>
  </header>

  <!-- Full-Screen Cinematic Welcome Introduction (Elevated Luxury WebApp Card) -->
  <main id="welcome-stage" class="relative z-20 min-h-[100dvh] flex flex-col items-center justify-center px-5 py-20 text-center">
    <div class="max-w-2xl mx-auto webapp-luxury-card rounded-[2.5rem] px-6 py-12 sm:px-14 sm:py-16">

      <!-- Ornamental Floral / Star Crest -->
      <div class="welcome-anim opacity-0 translate-y-5 mb-6">
        <div class="inline-flex items-center gap-3 px-5 py-2 rounded-full glass-cream text-xs uppercase tracking-[0.28em] text-burgundy/85">
          <span class="text-champagne">✦</span>
          <span>Dedicated to <?= e($fullName) ?></span>
          <span class="text-champagne">✦</span>
        </div>
      </div>

      <!-- Romantic Calligraphic Accent -->
      <p class="welcome-anim opacity-0 translate-y-5 font-calligraphy text-3xl sm:text-4xl text-rosegold mb-2">
        A Birthday Story Written in Love
      </p>

      <!-- Main Cinematic Welcome Heading -->
      <h1 class="welcome-anim opacity-0 translate-y-6 font-editorial text-4xl sm:text-6xl md:text-7xl font-semibold text-burgundy leading-[1.12] tracking-tight mb-6">
        <?= e($welcomeHeading) ?>
      </h1>

      <!-- Champagne Divider -->
      <div class="welcome-anim opacity-0 scale-x-50 flex items-center justify-center gap-3 mb-7">
        <span class="w-14 h-px bg-gradient-to-r from-transparent to-rosegold/60"></span>
        <span class="text-champagne text-lg">❀</span>
        <span class="w-14 h-px bg-gradient-to-l from-transparent to-rosegold/60"></span>
      </div>

      <!-- Emotional Subheading -->
      <p class="welcome-anim opacity-0 translate-y-5 font-editorial italic text-xl sm:text-2xl md:text-[1.65rem] text-burgundy/85 leading-relaxed max-w-xl mx-auto mb-10">
        “<?= e($welcomeSubheading) ?>”
      </p>

      <!-- Primary CTA Button -->
      <div class="welcome-anim opacity-0 translate-y-5">
        <a href="dashboard.php?pass=<?= e($dashboardPassToken) ?>" id="begin-journey-btn"
           class="inline-flex items-center justify-center gap-3 btn-burgundy shimmer-btn rounded-full px-9 py-4 sm:px-11 sm:py-5 text-sm sm:text-base font-semibold tracking-[0.16em] uppercase">
          <span><?= e($welcomeCta) ?></span>
        </a>
        <p class="mt-4 text-xs tracking-[0.18em] uppercase text-rosegold">
          Every gift box holds a piece of my heart
        </p>
      </div>

    </div>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="assets/js/audio.js?v=3"></script>
  <script src="assets/js/particles.js?v=3"></script>
  <script>
    (function () {
      'use strict';

      window.addEventListener('pageshow', (e) => {
        if (e.persisted) window.location.replace('login.php');
      });

      window.addEventListener('DOMContentLoaded', () => {
        // Strip one-time ?enter= token from address bar so reloading always asks for the PIN
        if (window.history && window.history.replaceState) {
          window.history.replaceState({}, document.title, 'index.php');
        }
        if (window.gsap) {
          gsap.to('.welcome-anim', {
            opacity: 1,
            y: 0,
            scaleX: 1,
            duration: 1.15,
            stagger: 0.18,
            ease: 'power3.out',
            delay: 0.15
          });
        } else {
          document.querySelectorAll('.welcome-anim').forEach((el) => {
            el.style.opacity = '1';
            el.style.transform = 'none';
          });
        }

        const beginBtn = document.getElementById('begin-journey-btn');
        beginBtn.addEventListener('click', (e) => {
          e.preventDefault();
          const targetHref = beginBtn.getAttribute('href');

          if (window.FebeenaParticles) {
            const rect = beginBtn.getBoundingClientRect();
            window.FebeenaParticles.launchConfetti({
              x: rect.left + rect.width / 2,
              y: rect.top + rect.height / 2,
              count: 75
            });
          }

          if (window.gsap) {
            gsap.to('#welcome-stage', {
              opacity: 0,
              y: -26,
              scale: 1.02,
              duration: 0.68,
              ease: 'power2.inOut',
              onComplete: () => {
                window.location.href = targetHref;
              }
            });
          } else {
            window.location.href = targetHref;
          }
        });
      });
    })();
  </script>
</body>
</html>
