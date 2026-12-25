<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if (isAdminAuthenticated()) {
    header('Location: index.php');
    exit;
}

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Studio Login</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">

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
<body class="bg-secret-night text-cream min-h-screen flex items-center justify-center px-5 py-12">

  <div class="w-full max-w-md glass-dark rounded-[2rem] p-8 sm:p-10">
    <div class="text-center mb-7">
      <span class="inline-block px-3.5 py-1 rounded-full text-[11px] uppercase tracking-[0.24em] text-champagne border border-champagne/35 bg-white/5 mb-3">
        Curator Access
      </span>
      <h1 class="font-editorial text-3xl sm:text-4xl font-semibold text-cream">
        Admin Studio ❤️
      </h1>
      <p class="text-xs sm:text-sm text-blush/75 mt-1">
        Sign in to manage surprises, memories, music &amp; settings
      </p>
    </div>

    <form id="admin-login-form" class="space-y-4" autocomplete="off">
      <input type="hidden" id="csrf-token" value="<?= e($csrf) ?>">

      <div>
        <label class="block text-xs uppercase tracking-wider text-blush/80 mb-1.5" for="admin-username">Username</label>
        <input type="text" id="admin-username" required
          placeholder="Enter username"
          class="w-full rounded-xl bg-white/10 border border-blush/30 focus:border-champagne px-4 py-3 text-cream placeholder-blush/40 outline-none">
      </div>

      <div>
        <label class="block text-xs uppercase tracking-wider text-blush/80 mb-1.5" for="admin-password">Password</label>
        <input type="password" id="admin-password" required
          placeholder="••••••••••••"
          class="w-full rounded-xl bg-white/10 border border-blush/30 focus:border-champagne px-4 py-3 text-cream placeholder-blush/40 outline-none">
      </div>

      <p id="login-error" class="hidden text-xs text-rose-200 bg-rose-950/60 border border-rose-300/30 rounded-xl px-3.5 py-2.5"></p>

      <button type="submit" id="login-btn"
        class="w-full btn-champagne rounded-xl py-3.5 font-semibold text-xs uppercase tracking-[0.18em]">
        Sign In to Admin Studio
      </button>
    </form>

    <div class="mt-6 text-center">
      <a href="../index.php" class="text-xs text-blush/65 hover:text-champagne transition">← Return to Entrance</a>
    </div>
  </div>

  <script>
    document.getElementById('admin-login-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errEl = document.getElementById('login-error');
      const btn = document.getElementById('login-btn');
      errEl.classList.add('hidden');
      btn.disabled = true;
      btn.textContent = 'Verifying...';

      try {
        const resp = await fetch('../api/admin.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.getElementById('csrf-token').value
          },
          body: JSON.stringify({
            action: 'admin_login',
            username: document.getElementById('admin-username').value.trim(),
            password: document.getElementById('admin-password').value,
            csrf_token: document.getElementById('csrf-token').value
          })
        });
        const res = await resp.json();
        if (!resp.ok || !res.ok) {
          errEl.textContent = res.error || 'Authentication failed.';
          errEl.classList.remove('hidden');
          btn.disabled = false;
          btn.textContent = 'Sign In to Admin Studio';
          return;
        }
        window.location.href = res.redirect || 'index.php';
      } catch (err) {
        errEl.textContent = 'Network error. Please try again.';
        errEl.classList.remove('hidden');
        btn.disabled = false;
        btn.textContent = 'Sign In to Admin Studio';
      }
    });
  </script>
</body>
</html>
