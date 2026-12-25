# A Little World Made for Febeena ❤️

A private, luxury romantic birthday surprise web application dedicated exclusively to **Febeena Mohammad Iqbal (December 30)**.

## Project Structure

- `index.php` — Entry gate & Cinematic Welcome Experience (`"Welcome to Your Little World, Febeena"`)
- `login.php` — Secret Access Screen (`"Hey Febeena... ❤️"`) with floating hearts, rose petals & glassmorphism unlock card
- `dashboard.php` — Interactive Gift-Box Surprise Dashboard (Surprises 01–07), Wax-Sealed Handwritten Letter, Special Place Scene & Animated Birthday Cake Finale
- `admin/` — Password-protected Administrator Studio (`admin/login.php`, `admin/index.php`, `admin/logout.php`)
- `api/` — Secure JSON backend (`auth.php`, `progress.php`, `upload.php`, `admin.php`)
- `assets/` — Design system CSS, ambient heart/petal/fireworks canvas engine, journey JS, admin JS & bespoke romantic illustrations
- `config/` — Session hardening, HTTPS redirect, CSRF helpers & PDO database layer (`config.php`, `database.php`)
- `uploads/` — Protected media storage for photos (with automatic WebP conversion), video memories & voice/music audio
- `database.sql` — Complete MySQL 8.0+ / MariaDB schema & initial romantic seed content

## Initial Credentials (Change Anytime in Admin Studio)

- **Mobile Lock-Screen PIN:** `260423` *(stored strictly as a server-side bcrypt hash; never exposed in HTML/JS)*
- **Admin Studio URL:** `/admin/`
- **Default Admin Username:** `asif`
- **Default Admin Password:** `AsifLovesFebeena@30`

Once signed into `/admin/`, open **Secret Key & Security** to set your personal secret key for Febeena and update your administrator password.

## Deployment (Standard PHP + MySQL Hosting with SSL)

1. Create a MySQL database (e.g. `febeena_world`) and import `database.sql` via phpMyAdmin or MySQL CLI.
2. Set your MySQL credentials via environment variables (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) or create `config/db.local.php`:
   ```php
   <?php
   return [
       'host' => '127.0.0.1',
       'port' => '3306',
       'name' => 'febeena_world',
       'user' => 'your_db_user',
       'pass' => 'your_db_password',
   ];
   ```
3. Upload all files to your SSL-enabled PHP 8.1+ web root (`public_html/`) and ensure `uploads/` is writable (`0755`).

## Quick Local Preview

```powershell
php -S 127.0.0.1:8080
```
Open `http://127.0.0.1:8080` (and `http://127.0.0.1:8080/admin/` for the Admin Studio). On `localhost`, if MySQL is not currently running, PDO automatically provisions a local development database so every feature works out of the box.
