-- ============================================================================
-- PROJECT: A LITTLE WORLD MADE FOR FEBEENA ❤️
-- Database Schema & Initial Seed Data (MySQL 8.0+ / MariaDB 10.4+ / cPanel Ready)
-- Instructions: Select your target MySQL database in phpMyAdmin, then Import this file.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Site Settings & Dynamic Copy (Key-Value Store)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` LONGTEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Memories (Photographs, Video Memories & Optional Voice Notes)
--    Powers Surprise 02 (Polaroid Masonry Gallery) & Surprise 06 (Timeline)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `memories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `caption` TEXT DEFAULT NULL,
  `memory_date` VARCHAR(80) DEFAULT NULL,
  `media_type` ENUM('photo', 'video') NOT NULL DEFAULT 'photo',
  `file_path` VARCHAR(255) NOT NULL,
  `webp_path` VARCHAR(255) DEFAULT NULL,
  `audio_path` VARCHAR(255) DEFAULT NULL,
  `show_in_gallery` TINYINT(1) NOT NULL DEFAULT 1,
  `show_in_timeline` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_memories_sort` (`sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Love Notes — Powers Surprise 03 ("Things I Love About You ❤️")
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `love_notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(140) NOT NULL,
  `message` TEXT NOT NULL,
  `icon` VARCHAR(32) NOT NULL DEFAULT '❤️',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lovenotes_sort` (`sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Quiz Questions — Powers Surprise 04 ("A Little Birthday Quiz 🎀")
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `quiz_questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` TEXT NOT NULL,
  `option_a` VARCHAR(255) NOT NULL,
  `option_b` VARCHAR(255) NOT NULL,
  `option_c` VARCHAR(255) NOT NULL,
  `option_d` VARCHAR(255) NOT NULL,
  `correct_option` CHAR(1) NOT NULL DEFAULT 'A',
  `playful_response` TEXT NOT NULL,
  `wrong_response` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_quiz_sort` (`sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Open-When Virtual Envelopes — Powers Surprise 05 ("Open When...")
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `open_when_envelopes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(160) NOT NULL,
  `mood_tag` VARCHAR(80) DEFAULT NULL,
  `icon` VARCHAR(32) NOT NULL DEFAULT '💌',
  `message` TEXT NOT NULL,
  `audio_path` VARCHAR(255) DEFAULT NULL,
  `accent_color` VARCHAR(20) NOT NULL DEFAULT '#C58A91',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_envelopes_sort` (`sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Brute-Force Rate Limiting Log
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `auth_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(64) NOT NULL,
  `attempt_type` VARCHAR(32) NOT NULL DEFAULT 'secret',
  `attempted_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_time` (`ip_address`, `attempt_type`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Captured Birthday Selfies (Every Selfie & Retry Permanently Saved)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `captured_selfies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `file_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- INITIAL SEED DATA
-- Default Mobile Lock PIN for Febeena: 260423 (bcrypt hashed)
-- Default Admin Login: asif / AsifLovesFebeena@30 (bcrypt hashed)
-- ============================================================================

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('secret_access_hash', '$2y$10$wl1LX4AiYgusiup5gx4n4eUn5okoQeszTnvxVjeGJr8LiiTQOHG2y'),
('secret_pin_length', '6'),
('secret_key_is_numeric', '1'),
('admin_username', 'asif'),
('admin_password_hash', '$2y$10$EPO60dPUeP0mOvdeflwVB.O57vptnHOLfxvdgcRzyddwPzwXoWnvm'),
('birthday_girl_full_name', 'Febeena Mohammad Iqbal'),
('birthday_girl_short_name', 'Febeena'),
('birthday_date_display', 'December 30'),
('sender_name', 'Asif ❤️'),
('login_heading', 'Hey Febeena... ❤️'),
('login_subheading', 'Someone has created a little world just for you.'),
('login_instruction', 'Enter your 6-digit secret PIN to unlock your surprises'),
('unlock_message', 'Finally! You''re here. I''ve been waiting to show you something special. ❤️'),
('welcome_heading', 'Welcome to Your Little World, Febeena'),
('welcome_subheading', 'Today isn''t just another day. It''s a celebration of someone who makes the world a little more beautiful.'),
('welcome_cta', 'LET THE SURPRISE BEGIN ❤️'),
('enable_surprise_01', '1'),
('enable_surprise_02', '1'),
('enable_surprise_03', '1'),
('enable_surprise_04', '1'),
('enable_surprise_05', '1'),
('enable_surprise_06', '1'),
('enable_surprise_07', '1'),
('enable_real_gifts', '1'),
('enable_special_place', '1'),
('surprise_01_title', 'A Message Just for You'),
('surprise_01_subtitle', 'Unseal a quiet note written from the heart'),
('surprise_01_message', 'Dearest Febeena,\n\nBefore you explore everything waiting inside this little world, pause for just a breath and know this: every pixel, every petal, and every word here exists because of you.\n\nYou have this rare, effortless magic of turning ordinary days into memories worth keeping forever. Today—on December 30—the world gets to celebrate the day you arrived in it, and I get to celebrate how lucky I am to know your warmth, your laughter, and your heart.\n\nTake your time opening each gift box. None of them are in a rush... they were all made just for you. ❤️'),
('surprise_01_audio', ''),
('surprise_07_title', 'Your Birthday Wish Box'),
('surprise_07_heading', 'May Every Wish Find Its Way to You ✨'),
('surprise_07_message', 'As you open this golden wish box, I am wishing you mornings filled with peace, days echoing with genuine laughter, dreams that unfold even brighter than you imagined, and a heart that always feels deeply cherished.\n\nMay this new chapter of your life bring you radiant health, serendipitous adventures, gentle surprises, and love that grows deeper with every passing season. Happy Birthday, Febeena! 🎂✨'),
('real_gifts_heading', 'Real-Life Surprises Waiting for You ❤️'),
('real_gifts_subheading', 'Because a day as special as yours deserves sweet moments you can hold, taste, and cherish in real life too...'),
('real_cake_title', 'A Special Birthday Cake for You 🎂'),
('real_cake_tag', 'Real Surprise 01 • Sweet Celebration'),
('real_cake_image', 'assets/images/luxury-cake.svg'),
('real_cake_message', 'A delicious birthday cake chosen especially for your special day—close your eyes, make your sweetest wish before the very first slice, and celebrate every beautiful moment today! ❤️'),
('real_hamper_title', 'A Curated Birthday Gift Hamper 🎁'),
('real_hamper_tag', 'Real Surprise 02 • Handpicked With Love'),
('real_hamper_image', 'assets/images/luxury-hamper.jpg'),
('real_hamper_message', 'A special gift hamper put together thoughtfully just for you—every little treasure tucked inside was chosen hoping to bring the prettiest smile to your face today. 🌹✨'),
('letter_intro_prompt', 'Febeena, there''s something I''ve been wanting to tell you...'),
('letter_button_text', 'OPEN YOUR LETTER 💌'),
('letter_salutation', 'My Dear Febeena,'),
('letter_body', 'On your special day, I wanted to give you something a little different. Not just a birthday wish, not just a gift, but a small collection of moments, feelings, and memories made especially for you.\n\nSometimes, the most beautiful things in life are not the big celebrations, but the little moments that stay in our hearts.\n\nEvery smile, every conversation, every beautiful memory, and every moment we share makes this journey special.\n\nAlong with this little world on your screen, I also wanted something real and sweet to reach you today—a special birthday cake to celebrate your day and a curated gift hamper put together with love, filled with little treasures chosen just to see you smile. When you cut your cake and open your gift hamper today, know that every single detail carries my warmest thoughts of you.\n\nI hope you always remember how precious you are and how much happiness you deserve.\n\nAs we stand together in this special place, I want this moment to remind us that the best memories are still waiting to be created.\n\nMay your new year bring you endless happiness, beautiful surprises, good health, and everything your heart wishes for.\n\nHappy Birthday, Febeena Mohammad Iqbal.'),
('letter_signoff', 'With all my love,'),
('letter_signature', 'Asif ❤️'),
('special_place_heading', 'One More Thing...'),
('special_place_image', 'assets/images/special-place-sunset.jpg'),
('special_place_quote_1', 'Some places become special not because of where they are, but because of the moments and people we share them with.'),
('special_place_quote_2', 'Here''s to more beautiful memories together. ❤️'),
('finale_heading', 'HAPPY BIRTHDAY FEBEENA!'),
('finale_subheading', 'December 30 – Your Special Day'),
('finale_replay_text', 'REPLAY OUR LITTLE WORLD ❤️'),
('bg_music_path', ''),
('bg_music_title', 'Soft Romantic Melody'),
('partner_selfie_image', 'assets/images/asif-selfie.jpg'),
('enable_selfie_booth', '1')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

INSERT INTO `memories` (`title`, `caption`, `memory_date`, `media_type`, `file_path`, `webp_path`, `audio_path`, `show_in_gallery`, `show_in_timeline`, `sort_order`) VALUES
('Coffee & Quiet Conversations', 'When time seemed to slow down completely, and a simple conversation became one of my favourite memories.', 'A Golden Afternoon', 'photo', 'assets/images/memory-1.jpg', NULL, NULL, 1, 1, 1),
('Evening Walk Under the Stars', 'Warm lights, gentle laughter, and the kind of peaceful silence that only feels right with you.', 'Starlit Evening', 'photo', 'assets/images/memory-2.jpg', NULL, NULL, 1, 1, 2),
('Little Moments That Stay Forever', 'Not the grand occasions—just the small, tender details that quietly stay in the heart.', 'Cherished Chapter', 'photo', 'assets/images/memory-3.jpg', NULL, NULL, 1, 1, 3),
('Our Dreamy Sunset Horizon', 'Standing where the sky turns rose-gold, knowing the most beautiful chapters are still ahead of us.', 'December 30 & Beyond', 'photo', 'assets/images/special-place-sunset.jpg', NULL, NULL, 1, 1, 4);

INSERT INTO `love_notes` (`title`, `message`, `icon`, `sort_order`) VALUES
('Your Beautiful Smile', 'Your beautiful smile—the way it lights up an entire room before you even say a single word.', '✨', 1),
('Your Gentle Kindness', 'Your kindness—so genuine, thoughtful, and comforting to everyone fortunate enough to be around you.', '🌸', 2),
('Everyday Magic', 'Your special way of making ordinary moments memorable just by being fully yourself.', '💫', 3),
('Pure Warmth & Joy', 'The quiet, steady happiness and warmth you bring into my life every single day.', '❤️', 4),
('Uniquely You', 'The little expressions, thoughtful pauses, and sweet details that make you uniquely Febeena.', '🦋', 5),
('Your Graceful Heart', 'How deeply you care, listen, and carry grace even in the busiest moments of life.', '🌹', 6);

INSERT INTO `quiz_questions` (`question`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `playful_response`, `wrong_response`, `sort_order`) VALUES
('What officially makes December 30 the brightest day on the entire calendar?', 'New Year''s Eve Eve fireworks', 'Febeena Mohammad Iqbal entered the world! ✨', 'Winter hot chocolate season', 'Pure coincidence', 'B', 'Spot on! The universe truly outdid itself on December 30! 🎉❤️', 'Nice try! Even winter hot chocolate comes second to Febeena''s birthday! 😄💕', 1),
('Which superpower does Febeena effortlessly use without even realizing it?', 'Turning ordinary moments into unforgettable memories', 'Reading minds from across the room', 'Time-travelling past alarms', 'Summoning sunshine indoors (actually, both A & D!)', 'A', '100% true! Every moment becomes softer, warmer, and brighter around you. 🌸', 'Haha close! Honestly you might have all four, let''s count that as adorable! 🥰', 2),
('How much happiness, love, and magic does Febeena deserve in this new year?', 'A reasonable Monday amount', 'A medium coffee cup full', 'Endless, overflowing, beyond-the-stars happiness ❤️', 'Just a weekend dose', 'C', 'Nothing less than the moon, the stars, and everything your heart wishes for! ✨💖', 'Excuse me?! Medium cup?! Try an entire galaxy of happiness! 🌟😄', 3),
('Who created this entire secret little world exclusively for you?', ' mysterious birthday elves', 'Asif, with all his love ❤️', 'A lucky shooting star', 'The Royal Ministry of December Birthdays', 'B', 'Guilty as charged—made with thought, care, and all my love just for you, Febeena. ❤️', 'Haha the birthday elves wish they cared this much! It''s Asif, obviously! 💌', 4);

INSERT INTO `open_when_envelopes` (`label`, `mood_tag`, `icon`, `message`, `accent_color`, `sort_order`) VALUES
('Open when you''re happy', 'Pure Joy', '☀️', 'Look at that radiant smile! Hold onto this exact feeling right now. Seeing you happy is genuinely one of the best things in this world. Whatever made today wonderful, remember that you deserve days like this again and again—not as a rare treat, but as your natural state of being. Keep shining, Febeena! ✨', '#D9B77C', 1),
('Open when you miss me', 'Close at Heart', '💌', 'Distance is just geography—it never changes how close you are in my thoughts. Close your eyes for a second: remember our favourite conversations, the effortless laughs, and the quiet comfort of knowing someone is always in your corner. No matter what time it is right now, send me a little message... chances are, I''m already thinking of you too. ❤️', '#C58A91', 2),
('Open when you need a smile', 'Instant Warmth', '😊', 'Emergency Smile Delivery for Febeena Mohammad Iqbal! 🌸 Fact #1: You have the prettiest smile and hiding it is unfair to the rest of the world. Fact #2: Whatever tiny cloud tried to dim your day has zero chance against your spirit. Take a deep breath, sip something warm, and let that little smile sneak back onto your face right... about... now! 💕', '#E39AA8', 3),
('Open when you want to feel special', 'Precious Reminder', '👑', 'If you ever forget for even half a second how extraordinary you are, read this twice: there is nobody else on earth with your exact blend of grace, warmth, humour, and heart. You aren''t loved for what you achieve—you are cherished simply for who you are. To me, you will always be irreplaceable. ❤️', '#642B40', 4),
('Open when you need a little encouragement', 'Gentle Strength', '🌿', 'Hey, breathe gently. You don''t have to carry everything all at once or figure out every tomorrow today. Think about everything you''ve already navigated with such quiet strength and dignity. Take one small step, give yourself the same kindness you so freely give everyone else, and trust that brighter, calmer hours are right ahead. I believe in you completely. ✨', '#B07D62', 5);

SET FOREIGN_KEY_CHECKS = 1;
