<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if (!isAdminAuthenticated()) {
    header('Location: login.php');
    exit;
}

$pdo = getDb();
$settings = getAllSettings($pdo);
$memories = $pdo->query('SELECT * FROM memories ORDER BY sort_order ASC, id ASC')->fetchAll();
$loveNotes = $pdo->query('SELECT * FROM love_notes ORDER BY sort_order ASC, id ASC')->fetchAll();
$quizQuestions = $pdo->query('SELECT * FROM quiz_questions ORDER BY sort_order ASC, id ASC')->fetchAll();
$envelopes = $pdo->query('SELECT * FROM open_when_envelopes ORDER BY sort_order ASC, id ASC')->fetchAll();
$capturedSelfies = $pdo->query('SELECT * FROM captured_selfies ORDER BY id DESC')->fetchAll();

$csrf = csrfToken();

$adminBootstrap = [
    'csrfToken'       => $csrf,
    'memories'        => $memories,
    'loveNotes'       => $loveNotes,
    'quizQuestions'   => $quizQuestions,
    'envelopes'       => $envelopes,
    'capturedSelfies' => $capturedSelfies,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Studio • A Little World Made for Febeena ❤️</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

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
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-cream text-burgundy min-h-screen">

  <!-- Toast Notification Banner -->
  <div id="admin-toast" class="fixed bottom-5 right-5 z-50 hidden px-5 py-3.5 rounded-2xl bg-burgundy text-cream text-sm font-medium shadow-2xl border border-champagne/50"></div>

  <!-- Sticky Admin Top Bar -->
  <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-rosegold/25 px-4 sm:px-8 py-3.5">
    <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <span class="w-9 h-9 rounded-xl bg-burgundy text-cream flex items-center justify-center text-base shadow">♥</span>
        <div>
          <h1 class="font-editorial text-xl sm:text-2xl font-bold text-burgundy leading-none">
            Febeena’s Little World — Admin Studio
          </h1>
          <p class="text-[11px] text-rosegold tracking-wider uppercase mt-0.5">
            Signed in as <?= e((string)($_SESSION['admin_username'] ?? 'asif')) ?>
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="reset-preview-btn"
          class="px-3.5 py-2 rounded-xl bg-blush/60 hover:bg-blush text-xs font-semibold text-burgundy transition">
          🎁 Re-Wrap Preview Boxes
        </button>
        <a href="../index.php" target="_blank"
           class="px-4 py-2 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider inline-flex items-center gap-1.5">
          <span>Preview Website</span>
          <span>↗</span>
        </a>
        <a href="logout.php"
           class="px-3.5 py-2 rounded-xl border border-rosegold/35 text-xs font-medium text-burgundy/75 hover:bg-blush/30 transition">
          Sign Out
        </a>
      </div>
    </div>
  </header>

  <div class="max-w-7xl mx-auto px-4 sm:px-8 py-8 grid grid-cols-1 lg:grid-cols-12 gap-8">

    <!-- Sidebar Tab Navigation -->
    <aside class="lg:col-span-3">
      <nav class="sticky top-24 space-y-1.5 bg-white/80 p-3 rounded-2xl border border-rosegold/25 shadow-sm">
        <button type="button" data-admin-tab="tab-overview" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-semibold bg-burgundy text-cream transition">
          ✨ Surprises &amp; Toggles
        </button>
        <button type="button" data-admin-tab="tab-real-gifts" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          🎂🎁 Real Cake &amp; Gift Hamper
        </button>
        <button type="button" data-admin-tab="tab-letter" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          💌 Final Heartfelt Letter
        </button>
        <button type="button" data-admin-tab="tab-memories" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          📸 Photos, Videos &amp; Timeline
        </button>
        <button type="button" data-admin-tab="tab-messages" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          📝 Welcome, Note 01 &amp; Wish 07
        </button>
        <button type="button" data-admin-tab="tab-lovenotes" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          ❤️ Things I Love (03)
        </button>
        <button type="button" data-admin-tab="tab-quiz" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          🎀 Birthday Quiz (04)
        </button>
        <button type="button" data-admin-tab="tab-envelopes" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          😊 Open-When Envelopes (05)
        </button>
        <button type="button" data-admin-tab="tab-special-music" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          🌅 Special Place &amp; Music
        </button>
        <button type="button" data-admin-tab="tab-selfies" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          🤳 Captured Selfies (<?= count($capturedSelfies) ?>)
        </button>
        <button type="button" data-admin-tab="tab-security" class="admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition">
          🔐 Secret Key &amp; Security
        </button>
      </nav>
    </aside>

    <!-- Main Tab Panels -->
    <main class="lg:col-span-9 space-y-8">

      <!-- ================================================================
           TAB 1: SURPRISES ENABLE/DISABLE TOGGLES & GENERAL IDENTITY
           ================================================================ -->
      <section id="tab-overview" class="admin-panel bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div>
          <h2 class="font-editorial text-3xl font-bold text-burgundy">Surprise Controls &amp; Celebration Details</h2>
          <p class="text-sm text-burgundy/70 mt-1">Enable or disable individual surprises and personalise core celebration details.</p>
        </div>

        <form class="settings-form space-y-6">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Birthday Girl Full Name</label>
              <input type="text" name="birthday_girl_full_name" value="<?= e($settings['birthday_girl_full_name'] ?? 'Febeena Mohammad Iqbal') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">First / Short Name</label>
              <input type="text" name="birthday_girl_short_name" value="<?= e($settings['birthday_girl_short_name'] ?? 'Febeena') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Birthday Date Label</label>
              <input type="text" name="birthday_date_display" value="<?= e($settings['birthday_date_display'] ?? 'December 30') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Your Signature Name</label>
              <input type="text" name="sender_name" value="<?= e($settings['sender_name'] ?? 'Asif ❤️') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
          </div>

          <div class="pt-4 border-t border-rosegold/20">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy mb-3">Enable or Disable Individual Surprises</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <?php
              $toggleItems = [
                  'enable_surprise_01'   => 'Surprise 01 – A Message Just for You 💌',
                  'enable_surprise_02'   => 'Surprise 02 – Our Beautiful Memories 📸',
                  'enable_surprise_03'   => 'Surprise 03 – Things I Love About You ❤️',
                  'enable_surprise_04'   => 'Surprise 04 – A Little Birthday Quiz 🎀',
                  'enable_surprise_05'   => 'Surprise 05 – Open When Envelopes 😊',
                  'enable_surprise_06'   => 'Surprise 06 – Our Special Moments 🎞️',
                  'enable_surprise_07'   => 'Surprise 07 – Birthday Wish Box 🎁',
                  'enable_real_gifts'    => 'Before Letter – Real Birthday Cake & Gift Hamper 🎂🎁',
                  'enable_special_place' => 'Section 6 – Special Place Sunset Scene 🌅',
                  'enable_selfie_booth'  => 'Finale – Together Birthday Selfie Studio 📸❤️',
              ];
              foreach ($toggleItems as $tKey => $tLabel):
                  $checked = ($settings[$tKey] ?? '1') === '1';
              ?>
                <label class="flex items-center justify-between p-3.5 rounded-2xl bg-cream/70 border border-rosegold/25 cursor-pointer">
                  <span class="text-sm font-medium text-burgundy"><?= e($tLabel) ?></span>
                  <input type="checkbox" data-boolean-setting="<?= e($tKey) ?>" <?= $checked ? 'checked' : '' ?>
                    class="w-5 h-5 accent-burgundy rounded">
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-rosegold/20">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Finale Celebration Heading</label>
              <input type="text" name="finale_heading" value="<?= e($settings['finale_heading'] ?? 'HAPPY BIRTHDAY FEBEENA!') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Finale Date Subtitle</label>
              <input type="text" name="finale_subheading" value="<?= e($settings['finale_subheading'] ?? 'December 30 – Your Special Day') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
          </div>

          <button type="submit" class="px-7 py-3 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Save Overview &amp; Toggles
          </button>
        </form>
      </section>

      <!-- ================================================================
           TAB 1B: REAL-LIFE BIRTHDAY CAKE & GIFT HAMPER (SHOWN BEFORE LETTER)
           ================================================================ -->
      <section id="tab-real-gifts" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div>
          <h2 class="font-editorial text-3xl font-bold text-burgundy">Real-Life Birthday Cake &amp; Gift Hamper 🎂🎁</h2>
          <p class="text-sm text-burgundy/70 mt-1">
            Displayed right before the Final Heartfelt Letter! Upload photos of the actual Birthday Cake and Gift Hamper you’re gifting her or customise the descriptions anytime.
          </p>
        </div>

        <form class="settings-form space-y-6">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Section Heading</label>
              <input type="text" name="real_gifts_heading" value="<?= e($settings['real_gifts_heading'] ?? 'Real-Life Surprises Waiting for You ❤️') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Section Subtitle</label>
              <input type="text" name="real_gifts_subheading" value="<?= e($settings['real_gifts_subheading'] ?? '') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
          </div>

          <!-- Real Gift 01: Birthday Cake -->
          <div class="p-5 rounded-2xl bg-cream/75 border border-rosegold/30 space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">1. Her Special Birthday Cake 🎂</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
              <img id="real-cake-preview" src="../<?= e($settings['real_cake_image'] ?: 'assets/images/luxury-cake.svg') ?>"
                   alt="Birthday Cake Preview" class="w-full h-44 object-cover rounded-xl border border-rosegold/30 bg-white">
              <div class="sm:col-span-2 space-y-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold">Upload Real Cake Photo</label>
                <input type="file" id="real-cake-file" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs">
                <input type="text" name="real_cake_image" id="real-cake-input"
                  value="<?= e($settings['real_cake_image'] ?? 'assets/images/luxury-cake.svg') ?>"
                  class="w-full rounded-xl border border-rosegold/30 bg-white px-3 py-2 text-xs">
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Cake Card Title</label>
                <input type="text" name="real_cake_title" value="<?= e($settings['real_cake_title'] ?? 'A Special Birthday Cake for You 🎂') ?>"
                  class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Badge Tag</label>
                <input type="text" name="real_cake_tag" value="<?= e($settings['real_cake_tag'] ?? 'Real Surprise 01 • Sweet Celebration') ?>"
                  class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Personal Note About the Cake</label>
              <textarea name="real_cake_message" rows="3" class="w-full rounded-xl border border-rosegold/35 bg-white p-3.5 text-sm"><?= e($settings['real_cake_message'] ?? '') ?></textarea>
            </div>
          </div>

          <!-- Real Gift 02: Birthday Gift Hamper -->
          <div class="p-5 rounded-2xl bg-cream/75 border border-rosegold/30 space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">2. Her Curated Gift Hamper 🎁</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
              <img id="real-hamper-preview" src="../<?= e($settings['real_hamper_image'] ?: 'assets/images/luxury-hamper.jpg') ?>"
                   alt="Gift Hamper Preview" class="w-full h-44 object-cover rounded-xl border border-rosegold/30 bg-white">
              <div class="sm:col-span-2 space-y-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold">Upload Real Gift Hamper Photo</label>
                <input type="file" id="real-hamper-file" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs">
                <input type="text" name="real_hamper_image" id="real-hamper-input"
                  value="<?= e($settings['real_hamper_image'] ?? 'assets/images/luxury-hamper.jpg') ?>"
                  class="w-full rounded-xl border border-rosegold/30 bg-white px-3 py-2 text-xs">
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Gift Hamper Card Title</label>
                <input type="text" name="real_hamper_title" value="<?= e($settings['real_hamper_title'] ?? 'A Curated Birthday Gift Hamper 🎁') ?>"
                  class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Badge Tag</label>
                <input type="text" name="real_hamper_tag" value="<?= e($settings['real_hamper_tag'] ?? 'Real Surprise 02 • Handpicked With Love') ?>"
                  class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Personal Note About the Gift Hamper</label>
              <textarea name="real_hamper_message" rows="3" class="w-full rounded-xl border border-rosegold/35 bg-white p-3.5 text-sm"><?= e($settings['real_hamper_message'] ?? '') ?></textarea>
            </div>
          </div>

          <button type="submit" class="px-7 py-3 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Save Cake &amp; Gift Hamper Details ❤️
          </button>
        </form>
      </section>

      <!-- ================================================================
           TAB 2: THE FINAL SURPRISE – HEARTFELT BIRTHDAY LETTER EDITOR
           ================================================================ -->
      <section id="tab-letter" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div>
          <h2 class="font-editorial text-3xl font-bold text-burgundy">The Final Heartfelt Birthday Letter 💌</h2>
          <p class="text-sm text-burgundy/70 mt-1">Edit every word of the wax-sealed handwritten letter waiting at the heart of Febeena’s journey.</p>
        </div>

        <form class="settings-form space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Closed Envelope Prompt</label>
              <input type="text" name="letter_intro_prompt" value="<?= e($settings['letter_intro_prompt'] ?? '') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Open Button Label</label>
              <input type="text" name="letter_button_text" value="<?= e($settings['letter_button_text'] ?? 'OPEN YOUR LETTER 💌') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Handwritten Salutation</label>
            <input type="text" name="letter_salutation" value="<?= e($settings['letter_salutation'] ?? 'My Dear Febeena,') ?>"
              class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">
              Complete Letter Body (Separate paragraphs with a blank line)
            </label>
            <textarea name="letter_body" rows="13"
              class="w-full rounded-2xl border border-rosegold/35 bg-cream/40 p-4 text-sm leading-relaxed"><?= e($settings['letter_body'] ?? '') ?></textarea>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Warm Sign-Off</label>
              <input type="text" name="letter_signoff" value="<?= e($settings['letter_signoff'] ?? 'With all my love,') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Calligraphy Signature</label>
              <input type="text" name="letter_signature" value="<?= e($settings['letter_signature'] ?? 'Asif ❤️') ?>"
                class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
          </div>

          <button type="submit" class="px-7 py-3 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Save Heartfelt Letter ❤️
          </button>
        </form>
      </section>

      <!-- ================================================================
           TAB 3: MEMORIES MANAGER (PHOTOS, VIDEO MEMORIES & VOICE NOTES)
           ================================================================ -->
      <section id="tab-memories" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="font-editorial text-3xl font-bold text-burgundy">Photographs, Video Memories &amp; Timeline 📸</h2>
            <p class="text-sm text-burgundy/70 mt-1">Upload photos (auto-optimised to WebP), video clips, dates, captions, and optional audio voice notes.</p>
          </div>
          <button type="button" id="new-memory-btn" class="px-5 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            + Add Photo / Video Memory
          </button>
        </div>

        <!-- Memory Add/Edit Form Drawer -->
        <form id="memory-editor-form" class="hidden rounded-2xl bg-cream/80 border border-rosegold/35 p-6 space-y-4">
          <input type="hidden" id="mem-id" value="0">
          <input type="hidden" id="mem-media-type" value="photo">
          <input type="hidden" id="mem-webp-path" value="">

          <div class="flex items-center justify-between">
            <h3 id="mem-form-heading" class="font-editorial text-2xl font-semibold text-burgundy">Add New Memory</h3>
            <button type="button" id="cancel-memory-btn" class="text-xs text-rosegold hover:text-burgundy">Cancel</button>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Memory Title *</label>
              <input type="text" id="mem-title" required placeholder="e.g., Sunset Coffee Together"
                class="w-full rounded-xl border border-rosegold/35 bg-white px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Date / Chapter Label</label>
              <input type="text" id="mem-date" placeholder="e.g., October 14, 2026"
                class="w-full rounded-xl border border-rosegold/35 bg-white px-4 py-2.5 text-sm">
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Caption / Story Description</label>
            <textarea id="mem-caption" rows="3" placeholder="Write the sweet story behind this moment..."
              class="w-full rounded-xl border border-rosegold/35 bg-white p-3.5 text-sm"></textarea>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl bg-white border border-rosegold/25 space-y-2">
              <label class="block text-xs font-semibold uppercase tracking-wider text-burgundy">Upload Photo or Video Memory *</label>
              <input type="file" id="mem-file-upload" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                class="block w-full text-xs text-burgundy">
              <input type="text" id="mem-file-path" placeholder="Uploaded path appears here..." readonly
                class="w-full rounded-lg bg-cream/60 border border-rosegold/20 px-3 py-1.5 text-xs">
            </div>

            <div class="p-4 rounded-xl bg-white border border-rosegold/25 space-y-2">
              <label class="block text-xs font-semibold uppercase tracking-wider text-burgundy">Optional Voice / Audio Message</label>
              <input type="file" id="mem-audio-upload" accept="audio/*"
                class="block w-full text-xs text-burgundy">
              <div class="flex gap-2">
                <input type="text" id="mem-audio-path" placeholder="Optional audio note..." readonly
                  class="w-full rounded-lg bg-cream/60 border border-rosegold/20 px-3 py-1.5 text-xs">
                <button type="button" id="clear-mem-audio" class="text-xs text-rosegold hover:text-burgundy">Clear</button>
              </div>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-6 pt-2">
            <label class="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" id="mem-show-gallery" checked class="w-4 h-4 accent-burgundy">
              <span>Show in Polaroid Gallery (Surprise 02)</span>
            </label>
            <label class="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" id="mem-show-timeline" checked class="w-4 h-4 accent-burgundy">
              <span>Show in Story Timeline (Surprise 06)</span>
            </label>
            <div class="flex items-center gap-2">
              <label class="text-xs uppercase tracking-wider text-rosegold">Order:</label>
              <input type="number" id="mem-sort-order" value="1" class="w-20 rounded-lg border border-rosegold/35 bg-white px-2.5 py-1 text-sm">
            </div>
          </div>

          <button type="submit" class="px-6 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Save Memory
          </button>
        </form>

        <!-- Memories Grid List -->
        <div id="memories-admin-list" class="grid grid-cols-1 sm:grid-cols-2 gap-4"></div>
      </section>

      <!-- ================================================================
           TAB 4: ENTRANCE, WELCOME, SURPRISE 01 NOTE & SURPRISE 07 WISH BOX
           ================================================================ -->
      <section id="tab-messages" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div>
          <h2 class="font-editorial text-3xl font-bold text-burgundy">Entrance, Welcome &amp; Gift Messages 📝</h2>
          <p class="text-sm text-burgundy/70 mt-1">Customise the Secret Entrance greetings, Welcome Screen, Surprise 01 Typewriter Note (+ voice note), and Surprise 07 Wish Box.</p>
        </div>

        <form class="settings-form space-y-6">
          <div class="space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">Secret Entrance &amp; Welcome Copy</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Entrance Heading</label>
                <input type="text" name="login_heading" value="<?= e($settings['login_heading'] ?? '') ?>" class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Entrance Subheading</label>
                <input type="text" name="login_subheading" value="<?= e($settings['login_subheading'] ?? '') ?>" class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Unlocking Celebration Message</label>
              <input type="text" name="unlock_message" value="<?= e($settings['unlock_message'] ?? '') ?>" class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Welcome Screen Heading</label>
                <input type="text" name="welcome_heading" value="<?= e($settings['welcome_heading'] ?? '') ?>" class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Welcome Button Text</label>
                <input type="text" name="welcome_cta" value="<?= e($settings['welcome_cta'] ?? '') ?>" class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Welcome Subheading Quote</label>
              <textarea name="welcome_subheading" rows="2" class="w-full rounded-xl border border-rosegold/35 p-3 text-sm"><?= e($settings['welcome_subheading'] ?? '') ?></textarea>
            </div>
          </div>

          <div class="pt-5 border-t border-rosegold/20 space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">Surprise 01 – Animated Envelope &amp; Typewriter Note 💌</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Card Title</label>
                <input type="text" name="surprise_01_title" value="<?= e($settings['surprise_01_title'] ?? '') ?>" class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Optional Voice Message Audio</label>
                <div class="flex items-center gap-2">
                  <input type="text" name="surprise_01_audio" id="s01-audio-input" value="<?= e($settings['surprise_01_audio'] ?? '') ?>" placeholder="Upload audio below or leave blank" class="w-full rounded-xl border border-rosegold/35 px-3 py-2 text-xs">
                  <label class="shrink-0 px-3 py-2 rounded-xl bg-blush/70 text-xs font-semibold cursor-pointer">
                    Upload 🎙️
                    <input type="file" id="s01-audio-file" accept="audio/*" class="hidden">
                  </label>
                </div>
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Personalised Typewriter Message</label>
              <textarea name="surprise_01_message" rows="6" class="w-full rounded-xl border border-rosegold/35 p-3.5 text-sm"><?= e($settings['surprise_01_message'] ?? '') ?></textarea>
            </div>
          </div>

          <div class="pt-5 border-t border-rosegold/20 space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">Surprise 07 – Birthday Wish Box 🎁</h3>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Wish Box Reveal Heading</label>
              <input type="text" name="surprise_07_heading" value="<?= e($settings['surprise_07_heading'] ?? '') ?>" class="w-full rounded-xl border border-rosegold/35 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Birthday Wish Message</label>
              <textarea name="surprise_07_message" rows="4" class="w-full rounded-xl border border-rosegold/35 p-3.5 text-sm"><?= e($settings['surprise_07_message'] ?? '') ?></textarea>
            </div>
          </div>

          <button type="submit" class="px-7 py-3 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Save All Messages
          </button>
        </form>
      </section>

      <!-- ================================================================
           TAB 5: SURPRISE 03 – THINGS I LOVE ABOUT YOU ❤️
           ================================================================ -->
      <section id="tab-lovenotes" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="font-editorial text-3xl font-bold text-burgundy">Things I Love About You ❤️</h2>
            <p class="text-sm text-burgundy/70 mt-1">Manage the floating heart appreciation cards in Surprise 03.</p>
          </div>
          <button type="button" id="new-lovenote-btn" class="px-5 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            + Add Heart Card
          </button>
        </div>

        <form id="lovenote-editor-form" class="hidden rounded-2xl bg-cream/80 border border-rosegold/35 p-5 space-y-4">
          <input type="hidden" id="ln-id" value="0">
          <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Short Card Title *</label>
              <input type="text" id="ln-title" required placeholder="Your Beautiful Smile" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Emoji / Icon</label>
              <input type="text" id="ln-icon" value="❤️" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Sort Order</label>
              <input type="number" id="ln-order" value="1" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Appreciation Message *</label>
            <textarea id="ln-message" rows="3" required class="w-full rounded-xl border border-rosegold/35 bg-white p-3 text-sm"></textarea>
          </div>
          <div class="flex gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">Save Heart</button>
            <button type="button" id="cancel-lovenote-btn" class="px-4 py-2.5 text-xs text-rosegold">Cancel</button>
          </div>
        </form>

        <div id="lovenotes-admin-list" class="grid grid-cols-1 sm:grid-cols-2 gap-4"></div>
      </section>

      <!-- ================================================================
           TAB 6: SURPRISE 04 – BIRTHDAY QUIZ MANAGER 🎀
           ================================================================ -->
      <section id="tab-quiz" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="font-editorial text-3xl font-bold text-burgundy">A Little Birthday Quiz 🎀</h2>
            <p class="text-sm text-burgundy/70 mt-1">Personalise playful questions, choices, and funny reactions for Surprise 04.</p>
          </div>
          <button type="button" id="new-quiz-btn" class="px-5 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            + Add Quiz Question
          </button>
        </div>

        <form id="quiz-editor-form" class="hidden rounded-2xl bg-cream/80 border border-rosegold/35 p-5 space-y-4">
          <input type="hidden" id="qz-id" value="0">
          <div>
            <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Question *</label>
            <input type="text" id="qz-question" required class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2.5 text-sm">
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Option A *</label>
              <input type="text" id="qz-a" required class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Option B *</label>
              <input type="text" id="qz-b" required class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Option C</label>
              <input type="text" id="qz-c" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Option D</label>
              <input type="text" id="qz-d" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Correct Option</label>
              <select id="qz-correct" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
                <option value="A">Option A</option>
                <option value="B">Option B</option>
                <option value="C">Option C</option>
                <option value="D">Option D</option>
              </select>
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Sort Order</label>
              <input type="number" id="qz-order" value="1" class="w-32 rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Sweet / Funny Correct Response</label>
              <input type="text" id="qz-right-msg" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Playful Teasing Wrong Response</label>
              <input type="text" id="qz-wrong-msg" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
          </div>
          <div class="flex gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">Save Question</button>
            <button type="button" id="cancel-quiz-btn" class="px-4 py-2.5 text-xs text-rosegold">Cancel</button>
          </div>
        </form>

        <div id="quiz-admin-list" class="space-y-3"></div>
      </section>

      <!-- ================================================================
           TAB 7: SURPRISE 05 – OPEN-WHEN VIRTUAL ENVELOPES 😊
           ================================================================ -->
      <section id="tab-envelopes" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="font-editorial text-3xl font-bold text-burgundy">Open When You Need a Smile 😊</h2>
            <p class="text-sm text-burgundy/70 mt-1">Customise each mood envelope message and optional comforting voice note.</p>
          </div>
          <button type="button" id="new-envelope-btn" class="px-5 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            + Add Envelope
          </button>
        </div>

        <form id="envelope-editor-form" class="hidden rounded-2xl bg-cream/80 border border-rosegold/35 p-5 space-y-4">
          <input type="hidden" id="env-id" value="0">
          <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Envelope Prompt *</label>
              <input type="text" id="env-label" required placeholder="Open when you miss me" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Mood Tag</label>
              <input type="text" id="env-mood" placeholder="Close at Heart" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Icon &amp; Accent</label>
              <div class="flex gap-2">
                <input type="text" id="env-icon" value="💌" class="w-14 rounded-xl border border-rosegold/35 bg-white px-2.5 py-2 text-sm text-center">
                <input type="color" id="env-color" value="#C58A91" class="h-10 w-12 rounded-lg border border-rosegold/35 bg-white p-1">
              </div>
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold uppercase text-rosegold mb-1">Message Inside Envelope *</label>
            <textarea id="env-message" rows="4" required class="w-full rounded-xl border border-rosegold/35 bg-white p-3.5 text-sm"></textarea>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
              <input type="text" id="env-audio-path" readonly placeholder="Optional voice message..." class="rounded-xl border border-rosegold/30 bg-white px-3 py-1.5 text-xs w-56">
              <label class="px-3 py-1.5 rounded-xl bg-blush/70 text-xs font-semibold cursor-pointer">
                Upload Voice 🎙️
                <input type="file" id="env-audio-file" accept="audio/*" class="hidden">
              </label>
            </div>
            <div class="flex items-center gap-2">
              <label class="text-xs uppercase text-rosegold">Order:</label>
              <input type="number" id="env-order" value="1" class="w-20 rounded-xl border border-rosegold/35 bg-white px-2.5 py-1.5 text-sm">
            </div>
          </div>

          <div class="flex gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">Save Envelope</button>
            <button type="button" id="cancel-envelope-btn" class="px-4 py-2.5 text-xs text-rosegold">Cancel</button>
          </div>
        </form>

        <div id="envelopes-admin-list" class="space-y-3"></div>
      </section>

      <!-- ================================================================
           TAB 8: SPECIAL PLACE PHOTOGRAPH & BACKGROUND MUSIC
           ================================================================ -->
      <section id="tab-special-music" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div>
          <h2 class="font-editorial text-3xl font-bold text-burgundy">Our Special Place &amp; Background Music 🌅🎵</h2>
          <p class="text-sm text-burgundy/70 mt-1">Upload a photograph of your special place together and set the romantic background soundtrack.</p>
        </div>

        <form class="settings-form space-y-6">
          <div class="p-5 rounded-2xl bg-cream/70 border border-rosegold/25 space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">Section 6 – Special Place Photograph &amp; Quotes</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
              <img id="special-place-preview" src="../<?= e($settings['special_place_image'] ?: 'assets/images/special-place-sunset.jpg') ?>"
                   alt="Special place preview" class="w-full h-36 object-cover rounded-xl border border-rosegold/30">
              <div class="sm:col-span-2 space-y-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold">Upload Special Place Photo</label>
                <input type="file" id="special-place-file" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs">
                <input type="text" name="special_place_image" id="special-place-input"
                  value="<?= e($settings['special_place_image'] ?? 'assets/images/special-place-sunset.jpg') ?>"
                  class="w-full rounded-xl border border-rosegold/30 bg-white px-3 py-2 text-xs">
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Section Heading</label>
              <input type="text" name="special_place_heading" value="<?= e($settings['special_place_heading'] ?? 'One More Thing...') ?>"
                class="w-full rounded-xl border border-rosegold/35 bg-white px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Primary Romantic Quote</label>
              <textarea name="special_place_quote_1" rows="2" class="w-full rounded-xl border border-rosegold/35 bg-white p-3 text-sm"><?= e($settings['special_place_quote_1'] ?? '') ?></textarea>
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Closing Toast Line</label>
              <input type="text" name="special_place_quote_2" value="<?= e($settings['special_place_quote_2'] ?? '') ?>"
                class="w-full rounded-xl border border-rosegold/35 bg-white px-4 py-2.5 text-sm">
            </div>
          </div>

          <div class="p-5 rounded-2xl bg-cream/70 border border-rosegold/25 space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">Together Birthday Selfie – Your Portrait 📸❤️</h3>
            <p class="text-xs text-burgundy/70">This is your selfie portrait waiting beside Febeena when she snaps her birthday selfie at the finale.</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
              <img id="partner-selfie-preview" src="../<?= e($settings['partner_selfie_image'] ?: 'assets/images/asif-selfie.jpg') ?>"
                   alt="Your selfie portrait" class="w-32 h-40 object-cover object-top rounded-xl border border-rosegold/30">
              <div class="sm:col-span-2 space-y-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold">Change Your Selfie Portrait</label>
                <input type="file" id="partner-selfie-file" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs">
                <input type="text" name="partner_selfie_image" id="partner-selfie-input"
                  value="<?= e($settings['partner_selfie_image'] ?? 'assets/images/asif-selfie.jpg') ?>"
                  class="w-full rounded-xl border border-rosegold/30 bg-white px-3 py-2 text-xs">
              </div>
            </div>
          </div>

          <div class="p-5 rounded-2xl bg-cream/70 border border-rosegold/25 space-y-4">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">Background Music Upload 🎵</h3>
            <p class="text-xs text-burgundy/70">Upload an MP3, WAV, OGG, or M4A song. If left empty, a gentle built-in romantic piano/music-box lullaby plays automatically when Febeena toggles Music On.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Song Title</label>
                <input type="text" name="bg_music_title" value="<?= e($settings['bg_music_title'] ?? 'Soft Romantic Melody') ?>"
                  class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Audio File (MP3/WAV/M4A)</label>
                <div class="flex gap-2">
                  <input type="text" name="bg_music_path" id="bg-music-input" value="<?= e($settings['bg_music_path'] ?? '') ?>"
                    placeholder="Gentle built-in melody active" class="w-full rounded-xl border border-rosegold/35 bg-white px-3 py-2 text-xs">
                  <label class="shrink-0 px-3.5 py-2 rounded-xl bg-blush/75 text-xs font-semibold cursor-pointer">
                    Upload
                    <input type="file" id="bg-music-file" accept="audio/*" class="hidden">
                  </label>
                </div>
              </div>
            </div>
          </div>

          <button type="submit" class="px-7 py-3 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Save Special Place &amp; Music
          </button>
        </form>
      </section>

      <!-- ================================================================
           TAB 8B: ALL CAPTURED SELFIES & RETRIES ARCHIVE
           ================================================================ -->
      <section id="tab-selfies" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-6">
        <div>
          <h2 class="font-editorial text-3xl font-bold text-burgundy">All Captured Birthday Selfies &amp; Retries 🤳❤️</h2>
          <p class="text-sm text-burgundy/70 mt-1">
            Every single selfie and retry Febeena takes is permanently saved here, and the newest selfie is always displayed on the celebration finale.
          </p>
        </div>

        <div id="captured-selfies-admin-list" class="grid grid-cols-1 sm:grid-cols-2 gap-5"></div>
      </section>

      <!-- ================================================================
           TAB 9: SECRET ACCESS KEY & ADMIN SECURITY
           ================================================================ -->
      <section id="tab-security" class="admin-panel hidden bg-white rounded-3xl p-6 sm:p-8 border border-rosegold/25 shadow-sm space-y-8">
        <div>
          <h2 class="font-editorial text-3xl font-bold text-burgundy">Secret Key &amp; Administrator Security 🔐</h2>
          <p class="text-sm text-burgundy/70 mt-1">All keys and passwords are encrypted server-side using bcrypt hashing and are never exposed in frontend code.</p>
        </div>

        <!-- Change Mobile Lock-Screen Secret PIN -->
        <form id="secret-key-form" class="p-6 rounded-2xl bg-cream/75 border border-rosegold/30 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-editorial text-2xl font-semibold text-burgundy">Mobile Lock-Screen Passcode / PIN 📱🔐</h3>
            <span class="px-3 py-1 rounded-full bg-blush/75 text-[11px] font-semibold text-burgundy">
              Active Mode: <?= (($settings['secret_key_is_numeric'] ?? '1') === '1')
                  ? ((int)($settings['secret_pin_length'] ?? 6) . '-Digit Mobile PIN Keypad')
                  : 'Custom Text Key' ?>
            </span>
          </div>
          <p class="text-xs text-burgundy/75">
            Enter a numeric PIN (e.g. <strong>260423</strong> — 4 to 8 digits) to display the iPhone-style circular mobile lock-screen keypad, or enter letters+numbers if you ever prefer a text password.
          </p>
          <div class="max-w-md">
            <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">New Mobile Lock PIN</label>
            <input type="text" id="new-secret-key" inputmode="numeric" required minlength="4" maxlength="16" placeholder="e.g. 260423"
              class="w-full rounded-xl border border-rosegold/35 bg-white px-4 py-2.5 text-base tracking-[0.25em] font-semibold">
          </div>
          <button type="submit" class="px-6 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Update Mobile Lock PIN
          </button>
        </form>

        <!-- Change Admin Studio Credentials -->
        <form id="admin-creds-form" class="p-6 rounded-2xl bg-cream/75 border border-rosegold/30 space-y-4">
          <h3 class="font-editorial text-2xl font-semibold text-burgundy">Update Administrator Login</h3>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Current Admin Password *</label>
              <input type="password" id="curr-admin-pass" required class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">Admin Username</label>
              <input type="text" id="new-admin-user" value="<?= e($settings['admin_username'] ?? 'asif') ?>" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold uppercase tracking-wider text-rosegold mb-1">New Password (min 8 chars)</label>
              <input type="password" id="new-admin-pass" minlength="8" placeholder="Leave blank to keep current" class="w-full rounded-xl border border-rosegold/35 bg-white px-3.5 py-2.5 text-sm">
            </div>
          </div>
          <button type="submit" class="px-6 py-2.5 rounded-xl btn-burgundy text-xs font-semibold uppercase tracking-wider">
            Save Admin Credentials
          </button>
        </form>
      </section>

    </main>
  </div>

  <script>
    window.FEBEENA_ADMIN = <?= json_encode($adminBootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  </script>
  <script src="../assets/js/admin.js"></script>
</body>
</html>
