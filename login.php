<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = getDb();
$settings = getAllSettings($pdo);

// Opening the entrance screen ALWAYS locks any prior visit so the PIN must be entered every time
unset(
    $_SESSION['febeena_unlocked'],
    $_SESSION['api_unlocked_visit'],
    $_SESSION['welcome_once_token'],
    $_SESSION['dashboard_once_token']
);

$csrf = csrfToken();
$heading = $settings['login_heading'] ?? 'Hey Febeena... ❤️';
$subheading = $settings['login_subheading'] ?? 'Someone has created a little world just for you.';
$instruction = $settings['login_instruction'] ?? 'Enter your 6-digit secret PIN to unlock your surprises';
$dateBadge = $settings['birthday_date_display'] ?? 'December 30';
$pinLength = max(4, min(12, (int)($settings['secret_pin_length'] ?? 6)));
$isNumericPin = ($settings['secret_key_is_numeric'] ?? '1') === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#2B0F1B">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Febeena ❤️">
  <link rel="manifest" href="manifest.json">
  <link rel="icon" type="image/svg+xml" href="assets/images/app-icon.svg">
  <link rel="apple-touch-icon" href="assets/images/app-icon.svg">
  <title>A Little World Made for Febeena ❤️</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Great+Vibes&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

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
<body data-particle-theme="dark" class="bg-secret-night text-cream selection:bg-champagne/30 selection:text-cream select-none">

  <!-- Animated Love Symbols & Celebration Fireworks Canvases -->
  <canvas id="ambient-canvas" aria-hidden="true"></canvas>
  <canvas id="celebration-canvas" aria-hidden="true"></canvas>

  <!-- Floating WebApp Status Pills -->
  <div class="fixed top-4 inset-x-4 z-30 max-w-md mx-auto flex items-center justify-between">
    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full glass-dark text-[10px] uppercase tracking-[0.22em] text-champagne">
      <span>🔒</span>
      <span>Private World</span>
    </div>
    <div class="flex items-center gap-1.5">
      <button type="button" data-toggle-music
        class="px-3 py-1 rounded-full text-[11px] glass-dark text-blush/90 hover:text-white transition inline-flex items-center gap-1.5"
        aria-label="Toggle romantic piano music">
        <span class="inline-flex items-end gap-0.5 h-3">
          <span class="sound-bar"></span><span class="sound-bar"></span><span class="sound-bar"></span><span class="sound-bar"></span>
        </span>
        <span data-music-label>🎹 Piano</span>
      </button>
      <button type="button" data-toggle-motion
        class="px-2.5 py-1 rounded-full text-[11px] glass-dark text-blush/90 hover:text-white transition"
        aria-label="Pause or resume decorative animations">
        <span>✨</span>
      </button>
    </div>
  </div>

  <main class="relative z-20 min-h-[100dvh] flex flex-col items-center justify-center px-4 pt-16 pb-8">

    <!-- Luxury Mobile Lock-Screen Passcode Device Frame -->
    <section id="access-card"
      class="w-full max-w-[390px] mobile-lock-shell rounded-[2.6rem] px-6 pt-7 pb-8 text-center relative overflow-hidden opacity-0 scale-95">

      <!-- Ambient Luxury Champagne & Rose-Gold Light Orbs -->
      <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 w-56 h-56 rounded-full bg-champagne/20 blur-3xl"></div>
      <div class="pointer-events-none absolute -bottom-24 -left-16 w-48 h-48 rounded-full bg-rosegold/20 blur-3xl"></div>

      <input type="hidden" id="csrf-token" value="<?= e($csrf) ?>">

      <!-- Top Mobile Lock-Screen Clock & Animated Padlock Crest -->
      <div class="relative z-10 mb-3">
        <div id="lock-emblem" class="mx-auto mb-2.5 w-11 h-11 rounded-full flex items-center justify-center border border-champagne/55 bg-gradient-to-br from-champagne/25 to-burgundy/65 shadow-lg">
          <svg id="icon-locked" class="w-5 h-5 text-champagne transition-transform duration-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
          </svg>
          <span id="icon-unlocked" class="hidden text-xl">❤️</span>
        </div>

        <div id="lock-live-clock" class="font-editorial text-4xl font-light tracking-wider text-cream/95 leading-none">
          12:30
        </div>
        <p class="text-[10px] uppercase tracking-[0.26em] text-champagne/90 mt-1">
          <?= e($dateBadge) ?> • Special Edition
        </p>
      </div>

      <!-- Locked Passcode View -->
      <div id="locked-view" class="relative z-10">
        <h1 class="font-editorial text-3xl sm:text-[2.1rem] font-semibold tracking-tight text-cream leading-tight mb-1">
          <?= e($heading) ?>
        </h1>
        <p class="font-editorial italic text-base text-blush/90 leading-snug mb-4">
          <?= e($subheading) ?>
        </p>

        <?php if ($isNumericPin): ?>
          <!-- iOS-Style Mobile Passcode Dots & Circular Frosted Keypad -->
          <p id="pin-status-prompt" class="text-[11px] uppercase tracking-[0.2em] text-blush/80 mb-3.5">
            <?= e($instruction) ?>
          </p>

          <!-- Dynamic PIN Indicator Pearls -->
          <div id="pin-dots-row" class="flex items-center justify-center gap-3.5 mb-6" aria-label="PIN progress dots">
            <?php for ($i = 0; $i < $pinLength; $i++): ?>
              <span class="pin-dot" data-pin-dot="<?= $i ?>"></span>
            <?php endfor; ?>
          </div>

          <p id="auth-error" class="hidden text-xs text-rose-200 bg-rose-950/65 border border-rose-300/30 rounded-xl px-3 py-2 mb-4"></p>

          <!-- 3x4 Tactile Circular Glass Mobile Keypad -->
          <div id="mobile-pin-keypad" class="grid grid-cols-3 gap-y-3.5 gap-x-5 justify-items-center max-w-[272px] mx-auto">
            <?php
            $keys = [
                ['1', ''],
                ['2', 'ABC'],
                ['3', 'DEF'],
                ['4', 'GHI'],
                ['5', 'JKL'],
                ['6', 'MNO'],
                ['7', 'PQRS'],
                ['8', 'TUV'],
                ['9', 'WXYZ'],
            ];
            foreach ($keys as [$digit, $letters]):
            ?>
              <button type="button" data-pin-digit="<?= $digit ?>" class="pin-key-btn focus:outline-none">
                <span class="text-2xl font-light leading-none"><?= $digit ?></span>
                <?php if ($letters !== ''): ?>
                  <span class="text-[8px] tracking-[0.22em] text-blush/65 mt-0.5"><?= $letters ?></span>
                <?php else: ?>
                  <span class="text-[8px] opacity-0 mt-0.5">•</span>
                <?php endif; ?>
              </button>
            <?php endforeach; ?>

            <!-- Clear Button -->
            <button type="button" id="pin-clear-btn"
              class="w-16 h-16 rounded-full flex items-center justify-center text-[11px] uppercase tracking-[0.16em] text-blush/75 hover:text-champagne active:scale-90 transition focus:outline-none">
              Clear
            </button>

            <!-- 0 Key -->
            <button type="button" data-pin-digit="0" class="pin-key-btn focus:outline-none">
              <span class="text-2xl font-light leading-none">0</span>
              <span class="text-[9px] text-champagne/80 mt-0.5">♥</span>
            </button>

            <!-- Backspace Delete Button -->
            <button type="button" id="pin-backspace-btn"
              class="w-16 h-16 rounded-full flex items-center justify-center text-blush/85 hover:text-champagne active:scale-90 transition focus:outline-none"
              aria-label="Delete last digit">
              <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75L14.25 12m0 0l2.25 2.25M14.25 12l2.25-2.25M14.25 12L12 14.25m-2.58 4.92l-6.375-6.375a1.125 1.125 0 010-1.59L9.42 4.83c.211-.211.498-.33.796-.33H19.5a2.25 2.25 0 012.25 2.25v10.5a2.25 2.25 0 01-2.25 2.25h-9.284c-.298 0-.585-.119-.796-.33z" />
              </svg>
            </button>
          </div>
        <?php else: ?>
          <!-- Alphanumeric Fallback Mode (if Admin sets a word key instead of numeric PIN) -->
          <p class="text-xs text-blush/80 tracking-wide mb-4"><?= e($instruction) ?></p>
          <form id="secret-access-form" class="space-y-4" autocomplete="off" novalidate>
            <input
              type="password"
              id="secret-key-input"
              required
              placeholder="Enter your secret key..."
              class="w-full rounded-2xl bg-white/10 border border-blush/30 focus:border-champagne px-5 py-3.5 text-center text-cream placeholder-blush/45 text-base tracking-widest outline-none"
            >
            <p id="auth-error" class="hidden text-xs text-rose-200 bg-rose-950/65 border border-rose-300/30 rounded-xl px-3 py-2"></p>
            <button type="submit" id="unlock-submit-btn"
              class="w-full btn-champagne shimmer-btn rounded-2xl py-3.5 px-6 font-semibold text-xs tracking-[0.16em] uppercase">
              Unlock Your World ✨
            </button>
          </form>
        <?php endif; ?>
      </div>

      <!-- Unlocked Celebration Reveal View -->
      <div id="unlocked-view" class="hidden relative z-10 py-6 space-y-5">
        <span class="inline-block px-3.5 py-1 rounded-full bg-champagne/20 border border-champagne/45 text-[10px] uppercase tracking-[0.26em] text-champagne">
          Unlocked With Love ✨
        </span>
        <h2 id="unlocked-message-text" class="font-editorial text-2xl sm:text-3xl text-cream leading-relaxed italic px-1"></h2>
        <div class="pt-2">
          <a href="index.php" id="enter-world-link"
             class="inline-flex items-center gap-2 px-8 py-3.5 rounded-full btn-champagne shimmer-btn text-xs font-semibold uppercase tracking-[0.18em]">
            <span>Open Your World</span>
            <span>❤️</span>
          </a>
        </div>
      </div>

      <!-- Subtle iOS Home Bar Indicator -->
      <div class="mt-6 mx-auto w-28 h-1 rounded-full bg-white/25"></div>
    </section>

    <footer class="mt-5 text-center text-[10px] tracking-[0.24em] uppercase text-blush/45">
      Exclusively Crafted for Febeena Mohammad Iqbal
    </footer>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="assets/js/audio.js?v=3"></script>
  <script src="assets/js/particles.js?v=3"></script>
  <script>
    (function () {
      'use strict';

      const PIN_LEN = <?= (int)$pinLength ?>;
      const IS_NUMERIC_MODE = <?= $isNumericPin ? 'true' : 'false' ?>;
      const csrfToken = document.getElementById('csrf-token').value;

      // Live Mobile Lock-Screen Clock
      const clockEl = document.getElementById('lock-live-clock');
      function updateLockClock() {
        if (!clockEl) return;
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        clockEl.textContent = `${hh}:${mm}`;
      }
      updateLockClock();
      setInterval(updateLockClock, 10000);

      // Entrance choreography
      window.addEventListener('DOMContentLoaded', () => {
        if (window.gsap) {
          gsap.to('#access-card', { opacity: 1, scale: 1, duration: 1.05, ease: 'power3.out', delay: 0.12 });
        } else {
          document.getElementById('access-card').style.opacity = '1';
        }
      });

      const errBox = document.getElementById('auth-error');
      const lockedView = document.getElementById('locked-view');
      const unlockedView = document.getElementById('unlocked-view');
      const unlockedText = document.getElementById('unlocked-message-text');
      const enterLink = document.getElementById('enter-world-link');

      let isVerifying = false;

      async function verifySecretCode(codeValue, onWrongCallback) {
        if (isVerifying) return;
        isVerifying = true;
        errBox?.classList.add('hidden');

        try {
          const resp = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
              action: 'unlock',
              secret_key: codeValue,
              csrf_token: csrfToken
            })
          });
          const res = await resp.json();

          if (!resp.ok || !res.ok) {
            isVerifying = false;
            window.FebeenaAudio?.playPianoNote(220.0, 0.7, 0.055, 0, false);
            if (navigator.vibrate) navigator.vibrate([40, 50, 40]);

            if (errBox) {
              errBox.textContent = res.error || "Incorrect PIN—try your special code again ❤️";
              errBox.classList.remove('hidden');
            }
            if (onWrongCallback) onWrongCallback();
            return;
          }

          // Success! Unlock the luxury lock screen
          if (navigator.vibrate) navigator.vibrate(25);
          window.FebeenaAudio?.playSparkleChord();

          if (enterLink && res.redirect) {
            enterLink.setAttribute('href', res.redirect);
          }
          unlockedText.textContent = res.unlock_message;
          document.getElementById('icon-locked')?.classList.add('hidden');
          document.getElementById('icon-unlocked')?.classList.remove('hidden');

          if (window.FebeenaParticles) {
            const rect = document.getElementById('lock-emblem').getBoundingClientRect();
            window.FebeenaParticles.launchConfetti({
              x: rect.left + rect.width / 2,
              y: rect.top + rect.height / 2,
              count: 105,
              force: true
            });
          }

          if (window.gsap) {
            gsap.to('#lock-emblem', { scale: 1.24, duration: 0.42, yoyo: true, repeat: 1, ease: 'back.out(2)' });
            gsap.to(lockedView, {
              opacity: 0,
              y: -16,
              duration: 0.42,
              ease: 'power2.in',
              onComplete: () => {
                lockedView.classList.add('hidden');
                unlockedView.classList.remove('hidden');
                gsap.fromTo(unlockedView, { opacity: 0, y: 18 }, { opacity: 1, y: 0, duration: 0.8, ease: 'power3.out' });
              }
            });
          } else {
            lockedView.classList.add('hidden');
            unlockedView.classList.remove('hidden');
          }

          setTimeout(() => {
            if (window.gsap) {
              gsap.to('main', {
                opacity: 0,
                scale: 1.03,
                duration: 0.65,
                ease: 'power2.inOut',
                onComplete: () => {
                  window.location.href = res.redirect || 'index.php';
                }
              });
            } else {
              window.location.href = res.redirect || 'index.php';
            }
          }, 2600);
        } catch (err) {
          isVerifying = false;
          if (errBox) {
            errBox.textContent = 'Connection hiccup—please tap your PIN once more ❤️';
            errBox.classList.remove('hidden');
          }
          if (onWrongCallback) onWrongCallback();
        }
      }

      if (IS_NUMERIC_MODE) {
        let enteredPin = '';
        const dots = Array.from(document.querySelectorAll('[data-pin-dot]'));
        const dotsRow = document.getElementById('pin-dots-row');
        // Ascending romantic piano notes for digits 1..6
        const keyScale = [349.23, 392.00, 440.00, 523.25, 587.33, 659.25, 698.46, 783.99];

        function refreshDots(isError = false) {
          dots.forEach((d, idx) => {
            d.classList.toggle('is-filled', idx < enteredPin.length && !isError);
            d.classList.toggle('is-error', isError);
          });
        }

        function pushDigit(digit) {
          if (isVerifying || enteredPin.length >= PIN_LEN) return;
          errBox?.classList.add('hidden');
          if (navigator.vibrate) navigator.vibrate(10);

          const noteFreq = keyScale[enteredPin.length % keyScale.length];
          window.FebeenaAudio?.playPianoNote(noteFreq, 0.9, 0.055, 0, true);

          enteredPin += digit;
          refreshDots(false);

          if (enteredPin.length === PIN_LEN) {
            const candidate = enteredPin;
            setTimeout(() => {
              verifySecretCode(candidate, () => {
                refreshDots(true);
                if (window.gsap && dotsRow) {
                  gsap.fromTo(dotsRow, { x: -11 }, { x: 0, duration: 0.48, ease: 'elastic.out(1.4, 0.25)' });
                }
                setTimeout(() => {
                  enteredPin = '';
                  refreshDots(false);
                }, 420);
              });
            }, 130);
          }
        }

        function popDigit() {
          if (isVerifying || enteredPin.length === 0) return;
          if (navigator.vibrate) navigator.vibrate(8);
          enteredPin = enteredPin.slice(0, -1);
          refreshDots(false);
        }

        document.querySelectorAll('[data-pin-digit]').forEach((btn) => {
          btn.addEventListener('click', () => {
            pushDigit(btn.getAttribute('data-pin-digit'));
          });
        });

        document.getElementById('pin-backspace-btn')?.addEventListener('click', popDigit);
        document.getElementById('pin-clear-btn')?.addEventListener('click', () => {
          if (isVerifying) return;
          enteredPin = '';
          refreshDots(false);
        });

        // Physical keyboard support on desktop/laptops
        document.addEventListener('keydown', (e) => {
          if (e.key >= '0' && e.key <= '9') {
            const btn = document.querySelector(`[data-pin-digit="${e.key}"]`);
            if (btn) {
              btn.classList.add('key-pressed');
              setTimeout(() => btn.classList.remove('key-pressed'), 140);
            }
            pushDigit(e.key);
          } else if (e.key === 'Backspace') {
            popDigit();
          } else if (e.key === 'Escape') {
            enteredPin = '';
            refreshDots(false);
          }
        });
      } else {
        const form = document.getElementById('secret-access-form');
        const input = document.getElementById('secret-key-input');
        form?.addEventListener('submit', (e) => {
          e.preventDefault();
          const val = (input?.value || '').trim();
          if (!val) return;
          verifySecretCode(val);
        });
      }
    })();
  </script>
</body>
</html>
