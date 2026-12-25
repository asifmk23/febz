/**
 * Main Interactive Journey Controller for "A Little World Made for Febeena ❤️"
 * - Lenis Smooth Scrolling + GSAP & ScrollTrigger Choreography
 * - Background Music Player (Uploaded MP3 + Dreamy Web Audio Romantic Lullaby Fallback)
 * - Gift Box Unwrapping & Session Progress Persistence
 * - Surprise 01..07 Interactive Experiences + Touch-Swipe Lightbox
 * - Final Wax-Sealed Handwritten Letter Reveal, Special Place & Birthday Cake Finale
 */
(function () {
  'use strict';

  const DATA = window.FEBEENA_APP || {};
  const unlockedSet = new Set(Array.isArray(DATA.unlockedCards) ? DATA.unlockedCards : []);
  const activeIds = Array.isArray(DATA.activeIds) ? DATA.activeIds : [];
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // --------------------------------------------------------------------------
  // 1. Lenis Smooth Scrolling + GSAP ScrollTrigger Integration
  // --------------------------------------------------------------------------
  let lenis = null;
  if (window.Lenis && !prefersReduced) {
    lenis = new window.Lenis({
      duration: 1.15,
      smoothWheel: true,
    });
    if (window.gsap && window.ScrollTrigger) {
      lenis.on('scroll', window.ScrollTrigger.update);
      gsap.ticker.add((time) => {
        lenis.raf(time * 1000);
      });
      gsap.ticker.lagSmoothing(0);
    } else {
      const raf = (time) => {
        lenis.raf(time);
        requestAnimationFrame(raf);
      };
      requestAnimationFrame(raf);
    }
  }

  if (window.gsap && window.ScrollTrigger) {
    gsap.registerPlugin(window.ScrollTrigger);
  }

  // --------------------------------------------------------------------------
  // 2. Romantic Piano, Birthday Cake Song & Chime Helpers (Powered by FebeenaAudio)
  // --------------------------------------------------------------------------
  function playGentleChime(freq = 523.25, duration = 1.5, volume = 0.05) {
    window.FebeenaAudio?.playPianoNote(freq, duration, volume, 0, false);
  }

  function playSparkleChord() {
    window.FebeenaAudio?.playSparkleChord();
  }

  // --------------------------------------------------------------------------
  // 3. Progress Counter & Gift Box Unwrapping
  // --------------------------------------------------------------------------
  function updateProgressUI() {
    const count = activeIds.filter((id) => unlockedSet.has(id)).length;
    const total = DATA.totalSurprises || activeIds.length;
    const desktopCounter = document.getElementById('progress-counter-text');
    const mobileCounter = document.getElementById('progress-counter-mobile');
    if (desktopCounter) desktopCounter.textContent = `${count} / ${total} Unwrapped`;
    if (mobileCounter) mobileCounter.textContent = `${count} / ${total} Surprises Unwrapped`;
  }

  async function recordCardUnlock(cardId) {
    if (unlockedSet.has(cardId)) return;
    unlockedSet.add(cardId);
    updateProgressUI();

    try {
      await fetch('api/progress.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': DATA.csrfToken || ''
        },
        body: JSON.stringify({
          action: 'unlock_card',
          card_id: cardId,
          csrf_token: DATA.csrfToken || ''
        })
      });
    } catch (e) {}
  }

  // --------------------------------------------------------------------------
  // 4. Surprise Modal Controller
  // --------------------------------------------------------------------------
  const modal = document.getElementById('surprise-modal');
  const modalPanel = document.getElementById('surprise-modal-panel');
  const modalTitle = document.getElementById('modal-surprise-title');
  const modalBadge = document.getElementById('modal-surprise-badge');
  const nextSurpriseBtn = document.getElementById('modal-next-surprise');
  let currentSurpriseId = null;

  const surpriseTitles = {
    surprise_01: 'A Message Just for You 💌',
    surprise_02: 'Our Beautiful Memories 📸',
    surprise_03: 'Things I Love About You ❤️',
    surprise_04: 'A Little Birthday Quiz 🎀',
    surprise_05: 'Open When You Need a Smile 😊',
    surprise_06: 'Our Special Moments 🎞️',
    surprise_07: 'Your Birthday Wish Box 🎁',
  };

  function openSurpriseModal(cardId) {
    currentSurpriseId = cardId;
    if (lenis) lenis.stop();
    document.body.style.overflow = 'hidden';

    const idx = activeIds.indexOf(cardId);
    modalBadge.textContent = idx >= 0 ? `Surprise 0${idx + 1}` : 'Surprise';
    modalTitle.textContent = surpriseTitles[cardId] || 'Your Surprise';

    document.querySelectorAll('[data-surprise-view]').forEach((v) => {
      v.classList.toggle('hidden', v.getAttribute('data-surprise-view') !== cardId);
    });

    // Configure "Next Surprise" button
    if (idx >= 0 && idx < activeIds.length - 1) {
      nextSurpriseBtn.textContent = 'Next Surprise →';
      nextSurpriseBtn.dataset.nextTarget = activeIds[idx + 1];
    } else {
      nextSurpriseBtn.textContent = 'Read Your Final Letter 💌';
      nextSurpriseBtn.dataset.nextTarget = '__final_letter__';
    }

    modal.classList.remove('hidden');
    modal.scrollTop = 0;

    if (window.gsap && !prefersReduced) {
      gsap.fromTo(modalPanel, { opacity: 0, y: 28, scale: 0.97 }, { opacity: 1, y: 0, scale: 1, duration: 0.5, ease: 'power3.out' });
    }

    if (cardId === 'surprise_04') {
      renderQuizStep();
    }
  }

  function closeSurpriseModal() {
    stopTimelineAutoplay();
    modal.classList.add('hidden');
    document.body.style.overflow = '';
    if (lenis) lenis.start();
  }

  document.getElementById('close-surprise-modal')?.addEventListener('click', closeSurpriseModal);
  document.getElementById('modal-back-dashboard')?.addEventListener('click', closeSurpriseModal);
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeSurpriseModal();
  });

  nextSurpriseBtn?.addEventListener('click', () => {
    const target = nextSurpriseBtn.dataset.nextTarget;
    if (target === '__final_letter__') {
      closeSurpriseModal();
      document.getElementById('heartfelt-letter-section')?.scrollIntoView({ behavior: 'smooth' });
      return;
    }
    if (target) {
      triggerGiftCardSelection(target);
    }
  });

  function triggerGiftCardSelection(cardId, originRect = null) {
    const cardEl = document.querySelector(`[data-surprise-card="${cardId}"]`);
    const wasLocked = cardEl && !cardEl.classList.contains('is-unlocked');

    if (cardEl && wasLocked) {
      cardEl.classList.add('is-unlocked');
      const badge = cardEl.querySelector('[data-card-badge]');
      if (badge) {
        badge.textContent = 'Opened ✨';
        badge.className = 'text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-white/90 text-emerald-800';
      }
      const cta = cardEl.querySelector('[data-card-cta]');
      if (cta) cta.textContent = 'Open Keepsake Again';

      playSparkleChord();
      if (window.FebeenaParticles) {
        const rect = originRect || cardEl.getBoundingClientRect();
        window.FebeenaParticles.launchConfetti({
          x: rect.left + rect.width / 2,
          y: rect.top + rect.height / 2,
          count: 65
        });
      }
      recordCardUnlock(cardId);
      setTimeout(() => openSurpriseModal(cardId), 420);
    } else {
      recordCardUnlock(cardId);
      openSurpriseModal(cardId);
    }
  }

  document.querySelectorAll('[data-surprise-card]').forEach((card) => {
    const cardId = card.getAttribute('data-surprise-card');
    card.addEventListener('click', () => {
      triggerGiftCardSelection(cardId, card.getBoundingClientRect());
    });
    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        triggerGiftCardSelection(cardId, card.getBoundingClientRect());
      }
    });
  });

  // --------------------------------------------------------------------------
  // 5. SURPRISE 01: Envelope Reveal & Typewriter Engine
  // --------------------------------------------------------------------------
  let typewriterTimer = null;
  const s01OpenBtn = document.getElementById('s01-open-btn');
  const s01Cover = document.getElementById('s01-envelope-cover');
  const s01Letter = document.getElementById('s01-letter-card');
  const s01Output = document.getElementById('s01-typewriter-output');
  const s01Skip = document.getElementById('s01-skip-typewriter');

  function startSurprise01Typewriter() {
    const fullText = String(DATA.surprise01Text || '');
    if (typewriterTimer) clearInterval(typewriterTimer);
    s01Output.textContent = '';
    s01Output.classList.add('typewriter-cursor');

    if (prefersReduced) {
      s01Output.textContent = fullText;
      s01Output.classList.remove('typewriter-cursor');
      return;
    }

    let idx = 0;
    typewriterTimer = setInterval(() => {
      idx += 2;
      s01Output.textContent = fullText.slice(0, idx);
      if (idx >= fullText.length) {
        clearInterval(typewriterTimer);
        typewriterTimer = null;
        s01Output.classList.remove('typewriter-cursor');
      }
    }, 28);
  }

  s01OpenBtn?.addEventListener('click', () => {
    playSparkleChord();
    s01Cover.classList.add('hidden');
    s01Letter.classList.remove('hidden');
    if (window.gsap && !prefersReduced) {
      gsap.fromTo(s01Letter, { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.65, ease: 'power3.out' });
    }
    startSurprise01Typewriter();
  });

  s01Skip?.addEventListener('click', () => {
    if (typewriterTimer) clearInterval(typewriterTimer);
    s01Output.textContent = String(DATA.surprise01Text || '');
    s01Output.classList.remove('typewriter-cursor');
  });

  // --------------------------------------------------------------------------
  // 6. SURPRISE 02: Full-Screen Lightbox with Touch Swipe Navigation
  // --------------------------------------------------------------------------
  const lightbox = document.getElementById('gallery-lightbox');
  const lbStage = document.getElementById('lightbox-media-stage');
  const lbTitle = document.getElementById('lightbox-title');
  const lbCaption = document.getElementById('lightbox-caption');
  const lbDate = document.getElementById('lightbox-date');
  const lbCounter = document.getElementById('lightbox-counter');
  const galleryItems = Array.isArray(DATA.gallery) ? DATA.gallery : [];
  let lbIndex = 0;

  function renderLightboxItem(index) {
    if (!galleryItems.length) return;
    lbIndex = (index + galleryItems.length) % galleryItems.length;
    const item = galleryItems[lbIndex];

    lbCounter.textContent = `${lbIndex + 1} / ${galleryItems.length}`;
    lbDate.textContent = item.memory_date || '';
    lbTitle.textContent = item.title || '';
    lbCaption.textContent = item.caption || '';

    lbStage.innerHTML = '';
    if (item.media_type === 'video') {
      const vid = document.createElement('video');
      vid.src = item.file_path;
      vid.controls = true;
      vid.autoplay = true;
      vid.playsInline = true;
      vid.className = 'max-h-[68dvh] max-w-full rounded-2xl shadow-2xl';
      lbStage.appendChild(vid);
    } else {
      const img = document.createElement('img');
      img.src = item.webp_path || item.file_path;
      img.alt = item.title || '';
      img.className = 'max-h-[68dvh] max-w-full rounded-2xl shadow-2xl object-contain';
      lbStage.appendChild(img);
    }

    if (window.gsap && !prefersReduced) {
      gsap.fromTo(lbStage, { opacity: 0, scale: 0.96 }, { opacity: 1, scale: 1, duration: 0.35, ease: 'power2.out' });
    }
  }

  document.querySelectorAll('[data-lightbox-index]').forEach((card) => {
    card.addEventListener('click', () => {
      const i = parseInt(card.getAttribute('data-lightbox-index') || '0', 10);
      lightbox.classList.remove('hidden');
      renderLightboxItem(i);
    });
  });

  document.getElementById('lightbox-close')?.addEventListener('click', () => {
    lbStage.innerHTML = '';
    lightbox.classList.add('hidden');
  });
  document.getElementById('lightbox-prev')?.addEventListener('click', () => renderLightboxItem(lbIndex - 1));
  document.getElementById('lightbox-next')?.addEventListener('click', () => renderLightboxItem(lbIndex + 1));

  // Smooth Mobile Swipe Gestures
  let touchStartX = 0;
  const lbTouch = document.getElementById('lightbox-touch-area');
  lbTouch?.addEventListener('touchstart', (e) => {
    touchStartX = e.changedTouches[0].screenX;
  }, { passive: true });
  lbTouch?.addEventListener('touchend', (e) => {
    const deltaX = e.changedTouches[0].screenX - touchStartX;
    if (Math.abs(deltaX) > 45) {
      renderLightboxItem(deltaX < 0 ? lbIndex + 1 : lbIndex - 1);
    }
  }, { passive: true });

  document.addEventListener('keydown', (e) => {
    if (!lightbox.classList.contains('hidden')) {
      if (e.key === 'Escape') {
        lbStage.innerHTML = '';
        lightbox.classList.add('hidden');
      } else if (e.key === 'ArrowRight') {
        renderLightboxItem(lbIndex + 1);
      } else if (e.key === 'ArrowLeft') {
        renderLightboxItem(lbIndex - 1);
      }
    } else if (!modal.classList.contains('hidden') && e.key === 'Escape') {
      closeSurpriseModal();
    }
  });

  // --------------------------------------------------------------------------
  // 7. SURPRISE 03: Floating Heart Appreciation Cards
  // --------------------------------------------------------------------------
  const heartCards = document.querySelectorAll('[data-love-heart-card]');
  let revealedHeartsCount = 0;

  heartCards.forEach((card) => {
    card.addEventListener('click', () => {
      const front = card.querySelector('[data-heart-front]');
      const back = card.querySelector('[data-heart-back]');
      if (back.classList.contains('hidden')) {
        front.classList.add('hidden');
        back.classList.remove('hidden');
        card.classList.add('ring-2', 'ring-rosegold/50');

        if (!card.dataset.counted) {
          card.dataset.counted = '1';
          revealedHeartsCount++;
          const counterEl = document.getElementById('hearts-revealed-counter');
          if (counterEl) {
            counterEl.textContent = `${revealedHeartsCount} of ${heartCards.length} Hearts Revealed ❤️`;
          }
        }
        playGentleChime(659.25, 1.0, 0.035);
        if (window.FebeenaParticles) {
          const r = card.getBoundingClientRect();
          window.FebeenaParticles.launchConfetti({ x: r.left + r.width / 2, y: r.top + r.height / 2, count: 24 });
        }
      }
    });
  });

  // --------------------------------------------------------------------------
  // 8. SURPRISE 04: Interactive Playful Birthday Quiz 🎀
  // --------------------------------------------------------------------------
  const quizQuestions = Array.isArray(DATA.quiz) ? DATA.quiz : [];
  let quizIndex = 0;
  let quizScore = 0;

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function renderQuizStep() {
    const box = document.getElementById('quiz-container');
    if (!box) return;

    if (!quizQuestions.length) {
      box.innerHTML = '<p class="text-center italic text-burgundy/70">Quiz questions can be added in the Admin Studio! 🎀</p>';
      return;
    }

    if (quizIndex >= quizQuestions.length) {
      if (window.FebeenaParticles) {
        window.FebeenaParticles.launchConfetti({ count: 110 });
      }
      playSparkleChord();
      box.innerHTML = `
        <div class="text-center space-y-6 py-8 px-4 rounded-3xl bg-gradient-to-b from-white to-blush/50 border border-rosegold/30 shadow-lg">
          <div class="text-6xl">👑🎉</div>
          <p class="text-xs uppercase tracking-[0.26em] text-rosegold">Quiz Complete!</p>
          <h4 class="font-editorial text-3xl sm:text-4xl font-semibold text-burgundy">
            100% Certified Birthday Royalty!
          </h4>
          <p class="font-editorial italic text-xl text-burgundy/85 max-w-md mx-auto">
            You scored ${quizScore} / ${quizQuestions.length}—and honestly, every single answer looks adorable on you, Febeena! ❤️
          </p>
          <button type="button" id="restart-quiz-btn" class="px-7 py-3 rounded-full btn-burgundy text-xs font-semibold uppercase tracking-[0.16em]">
            Play Quiz Again 🎀
          </button>
        </div>
      `;
      document.getElementById('restart-quiz-btn')?.addEventListener('click', () => {
        quizIndex = 0;
        quizScore = 0;
        renderQuizStep();
      });
      return;
    }

    const q = quizQuestions[quizIndex];
    const pct = Math.round(((quizIndex + 1) / quizQuestions.length) * 100);
    const opts = [
      { key: 'A', text: q.option_a },
      { key: 'B', text: q.option_b },
      { key: 'C', text: q.option_c },
      { key: 'D', text: q.option_d },
    ].filter((o) => o.text && String(o.text).trim() !== '');

    box.innerHTML = `
      <div class="space-y-6">
        <div class="flex items-center justify-between text-xs uppercase tracking-[0.2em] text-rosegold">
          <span>Question ${quizIndex + 1} of ${quizQuestions.length}</span>
          <span>🎀 Birthday Quiz</span>
        </div>
        <div class="w-full h-2 rounded-full bg-blush/70 overflow-hidden">
          <div class="h-full bg-burgundy transition-all duration-500" style="width:${pct}%"></div>
        </div>
        <h4 class="font-editorial text-2xl sm:text-3xl font-semibold text-burgundy leading-snug">
          ${escapeHtml(q.question)}
        </h4>
        <div class="space-y-3" id="quiz-options-list">
          ${opts.map((o) => `
            <button type="button" data-quiz-opt="${o.key}"
              class="w-full text-left p-4 rounded-2xl bg-white hover:bg-blush/40 border border-rosegold/30 transition flex items-center gap-3.5 shadow-sm">
              <span class="w-8 h-8 rounded-full bg-blush/80 text-burgundy font-semibold text-xs flex items-center justify-center shrink-0">${o.key}</span>
              <span class="text-sm sm:text-base text-burgundy font-medium">${escapeHtml(o.text)}</span>
            </button>
          `).join('')}
        </div>
        <div id="quiz-feedback" class="hidden rounded-2xl p-4 text-sm font-medium"></div>
        <div class="text-right">
          <button type="button" id="quiz-next-btn" class="hidden px-7 py-3 rounded-full btn-burgundy text-xs font-semibold uppercase tracking-[0.16em]">
            ${quizIndex + 1 === quizQuestions.length ? 'See Celebration 🎉' : 'Next Question →'}
          </button>
        </div>
      </div>
    `;

    const feedbackEl = document.getElementById('quiz-feedback');
    const nextBtn = document.getElementById('quiz-next-btn');
    let answeredOnce = false;

    box.querySelectorAll('[data-quiz-opt]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const picked = btn.getAttribute('data-quiz-opt');
        const isCorrect = picked === String(q.correct_option || 'A').toUpperCase();

        if (isCorrect) {
          if (!answeredOnce) quizScore++;
          answeredOnce = true;
          btn.classList.add('ring-2', 'ring-emerald-500', 'bg-emerald-50');
          feedbackEl.className = 'rounded-2xl p-4 text-sm font-medium bg-emerald-50 text-emerald-900 border border-emerald-200';
          feedbackEl.textContent = q.playful_response || 'Spot on! 🎉❤️';
          feedbackEl.classList.remove('hidden');
          nextBtn.classList.remove('hidden');
          playGentleChime(783.99, 1.0, 0.04);
        } else {
          answeredOnce = true;
          btn.classList.add('ring-2', 'ring-rosegold', 'bg-blush/50');
          feedbackEl.className = 'rounded-2xl p-4 text-sm font-medium bg-blush/65 text-burgundy border border-rosegold/40';
          feedbackEl.textContent = q.wrong_response || 'Haha adorable guess! Try picking another option or continue! 😄💕';
          feedbackEl.classList.remove('hidden');
          nextBtn.classList.remove('hidden');
          playGentleChime(440.0, 0.8, 0.03);
        }
      });
    });

    nextBtn?.addEventListener('click', () => {
      quizIndex++;
      renderQuizStep();
    });
  }

  // --------------------------------------------------------------------------
  // 9. SURPRISE 05: Open-When Virtual Envelopes
  // --------------------------------------------------------------------------
  const envelopesData = Array.isArray(DATA.envelopes) ? DATA.envelopes : [];
  const envReaderBox = document.getElementById('envelope-reader-box');

  document.querySelectorAll('[data-open-envelope]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = parseInt(btn.getAttribute('data-open-envelope') || '0', 10);
      const env = envelopesData[idx];
      if (!env || !envReaderBox) return;

      document.getElementById('env-reader-icon').textContent = env.icon || '💌';
      document.getElementById('env-reader-title').textContent = env.label || '';
      document.getElementById('env-reader-tag').textContent = env.mood_tag || '';
      document.getElementById('env-reader-message').textContent = env.message || '';

      const audioWrap = document.getElementById('env-reader-audio-wrap');
      const audioPlayer = document.getElementById('env-reader-audio');
      if (env.audio_path) {
        audioPlayer.src = env.audio_path;
        audioWrap.classList.remove('hidden');
      } else {
        audioPlayer.pause();
        audioWrap.classList.add('hidden');
      }

      envReaderBox.classList.remove('hidden');
      playGentleChime(587.33, 1.2, 0.035);

      if (window.gsap && !prefersReduced) {
        gsap.fromTo(envReaderBox, { opacity: 0, y: 16 }, { opacity: 1, y: 0, duration: 0.5, ease: 'power3.out' });
      }
      envReaderBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  });

  // --------------------------------------------------------------------------
  // 10. SURPRISE 06: Story Film Auto-Play Timeline
  // --------------------------------------------------------------------------
  let timelineInterval = null;
  const autoplayBtn = document.getElementById('autoplay-timeline-btn');

  function stopTimelineAutoplay() {
    if (timelineInterval) {
      clearInterval(timelineInterval);
      timelineInterval = null;
    }
    if (autoplayBtn) autoplayBtn.textContent = '▶ Play Story Reel';
  }

  autoplayBtn?.addEventListener('click', () => {
    if (timelineInterval) {
      stopTimelineAutoplay();
      return;
    }
    const steps = Array.from(document.querySelectorAll('[data-timeline-step]'));
    if (!steps.length) return;

    if (!window.FebeenaAudio?.isPlaying()) {
      window.FebeenaAudio?.startRomanticPiano();
    }
    autoplayBtn.textContent = '⏸ Pause Story Reel';

    let stepIdx = 0;
    steps[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    steps[0].classList.add('ring-2', 'ring-champagne', 'rounded-2xl');

    timelineInterval = setInterval(() => {
      steps.forEach((s) => s.classList.remove('ring-2', 'ring-champagne'));
      stepIdx++;
      if (stepIdx >= steps.length) {
        stopTimelineAutoplay();
        return;
      }
      steps[stepIdx].scrollIntoView({ behavior: 'smooth', block: 'center' });
      steps[stepIdx].classList.add('ring-2', 'ring-champagne', 'rounded-2xl');
    }, 3400);
  });

  // --------------------------------------------------------------------------
  // 11. SURPRISE 07: Animated Golden Birthday Wish Box 🎁
  // --------------------------------------------------------------------------
  const openWishboxBtn = document.getElementById('open-wishbox-btn');
  const wishClosed = document.getElementById('wishbox-closed-stage');
  const wishOpened = document.getElementById('wishbox-opened-stage');

  openWishboxBtn?.addEventListener('click', () => {
    playSparkleChord();
    if (window.FebeenaParticles) {
      const r = openWishboxBtn.getBoundingClientRect();
      window.FebeenaParticles.launchConfetti({ x: r.left + r.width / 2, y: r.top + r.height / 2, count: 120, force: true });
    }
    wishClosed.classList.add('hidden');
    wishOpened.classList.remove('hidden');
    if (window.gsap && !prefersReduced) {
      gsap.fromTo(wishOpened, { opacity: 0, scale: 0.9 }, { opacity: 1, scale: 1, duration: 0.7, ease: 'back.out(1.4)' });
    }
  });

  document.getElementById('wishbox-more-confetti')?.addEventListener('click', () => {
    playSparkleChord();
    window.FebeenaParticles?.launchFireworksShow(3);
  });

  // --------------------------------------------------------------------------
  // 11B. REAL-WORLD BIRTHDAY CAKE & GIFT HAMPER UNVEIL CARDS + WEBAPP DOCK
  // --------------------------------------------------------------------------
  document.querySelectorAll('[data-real-gift-card]').forEach((card) => {
    const giftId = card.getAttribute('data-real-gift-card');
    if (unlockedSet.has(giftId)) {
      card.classList.add('is-unveiled');
    }

    const unveilHandler = () => {
      if (card.classList.contains('is-unveiled')) return;
      card.classList.add('is-unveiled');
      if (navigator.vibrate) navigator.vibrate(18);
      playSparkleChord();

      if (window.FebeenaParticles) {
        const r = card.getBoundingClientRect();
        window.FebeenaParticles.launchConfetti({
          x: r.left + r.width / 2,
          y: r.top + r.height / 2,
          count: 90,
          force: true
        });
      }
      recordCardUnlock(giftId);
    };

    card.addEventListener('click', unveilHandler);
    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        unveilHandler();
      }
    });
  });

  // WebApp Floating Bottom Dock Smooth Scroll & Active Section Spy
  const dockLinks = Array.from(document.querySelectorAll('[data-dock-link]'));
  dockLinks.forEach((link) => {
    link.addEventListener('click', (e) => {
      const targetId = link.getAttribute('data-dock-link');
      const targetEl = document.getElementById(targetId);
      if (targetEl) {
        e.preventDefault();
        if (navigator.vibrate) navigator.vibrate(8);
        if (lenis) {
          lenis.scrollTo(targetEl, { offset: -64 });
        } else {
          targetEl.scrollIntoView({ behavior: 'smooth' });
        }
      }
    });
  });

  if ('IntersectionObserver' in window && dockLinks.length) {
    const sectionObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const id = entry.target.id;
          dockLinks.forEach((l) => {
            l.classList.toggle('is-active', l.getAttribute('data-dock-link') === id);
          });
        }
      });
    }, { rootMargin: '-32% 0px -52% 0px' });

    dockLinks.forEach((l) => {
      const sec = document.getElementById(l.getAttribute('data-dock-link'));
      if (sec) sectionObserver.observe(sec);
    });
  }

  // --------------------------------------------------------------------------
  // 12. SECTION 5: THE FINAL SURPRISE – LIVE PEN-ON-PAPER HANDWRITING LETTER
  // --------------------------------------------------------------------------
  const openFinalLetterBtn = document.getElementById('open-final-letter-btn');
  const closedLetterStage = document.getElementById('closed-letter-stage');
  const openedLetterStage = document.getElementById('opened-letter-stage');
  const letterSalutationEl = document.getElementById('letter-salutation-el');
  const letterBodyContainer = document.getElementById('letter-handwriting-body');
  const letterSignoffWrap = document.getElementById('letter-signoff-wrap');
  const letterSignoffEl = document.getElementById('letter-signoff-el');
  const letterSignatureEl = document.getElementById('letter-signature-el');
  const letterFlourishSvg = document.getElementById('letter-signature-flourish');
  const letterStatusEl = document.getElementById('letter-writing-status');
  const skipLetterBtn = document.getElementById('skip-letter-handwriting');
  const replayLetterBtn = document.getElementById('replay-letter-handwriting');

  let letterWriteAbort = { cancelled: false };

  function createQuillNibElement() {
    const nib = document.createElement('span');
    nib.className = 'handwriting-pen-nib';
    nib.setAttribute('aria-hidden', 'true');
    nib.innerHTML = `
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
        <path d="M20.7 3.3c-1.4-1.4-4.2-.7-7.1 2.2L6.2 12.9 3 21l8.1-3.2 7.4-7.4c2.9-2.9 3.6-5.7 2.2-7.1z" fill="url(#goldNib)" stroke="#642B40" stroke-width="1.3"/>
        <path d="M3 21l5.2-5.2" stroke="#642B40" stroke-width="1.3" stroke-linecap="round"/>
        <defs>
          <linearGradient id="goldNib" x1="3" y1="3" x2="21" y2="21" gradientUnits="userSpaceOnUse">
            <stop stop-color="#F6E2B3"/>
            <stop offset="0.55" stop-color="#D9B77C"/>
            <stop offset="1" stop-color="#9C6B43"/>
          </linearGradient>
        </defs>
      </svg>
    `;
    return nib;
  }

  function sleepMs(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
  }

  function renderLetterInstant() {
    letterWriteAbort.cancelled = true;
    if (!letterBodyContainer) return;

    letterSalutationEl?.classList.add('is-drawn');
    letterBodyContainer.innerHTML = '';
    const paras = Array.isArray(DATA.letterParagraphs) ? DATA.letterParagraphs : [];
    paras.forEach((pText) => {
      const p = document.createElement('p');
      p.textContent = pText;
      letterBodyContainer.appendChild(p);
    });

    if (letterSignoffWrap) letterSignoffWrap.style.opacity = '1';
    if (letterSignoffEl) letterSignoffEl.textContent = DATA.letterSignoff || 'With all my love,';
    letterSignatureEl?.classList.add('is-drawn');
    letterFlourishSvg?.classList.add('is-drawn');

    if (letterStatusEl) letterStatusEl.innerHTML = '<span>💌</span><span>Written with all my heart</span>';
    skipLetterBtn?.classList.add('hidden');
    replayLetterBtn?.classList.remove('hidden');
  }

  async function runLiveHandwritingLetter() {
    if (!letterBodyContainer) return;
    if (prefersReduced) {
      renderLetterInstant();
      return;
    }

    letterWriteAbort.cancelled = true;
    const token = { cancelled: false };
    letterWriteAbort = token;

    // Reset letter canvas
    letterBodyContainer.innerHTML = '';
    letterSalutationEl?.classList.remove('is-drawn');
    letterSignatureEl?.classList.remove('is-drawn');
    letterFlourishSvg?.classList.remove('is-drawn');
    if (letterSignoffWrap) letterSignoffWrap.style.opacity = '0';
    if (letterSignoffEl) letterSignoffEl.textContent = '';

    if (letterStatusEl) letterStatusEl.innerHTML = '<span>✒️</span><span>Handwriting for ' + escapeHtml(DATA.shortName || 'Febeena') + '...</span>';
    skipLetterBtn?.classList.remove('hidden');
    replayLetterBtn?.classList.add('hidden');

    await sleepMs(220);
    if (token.cancelled) return;

    // 1. Sweep calligraphic salutation ink stroke
    letterSalutationEl?.classList.add('is-drawn');
    playGentleChime(523.25, 1.3, 0.028);
    await sleepMs(1150);
    if (token.cancelled) return;

    // 2. Write each paragraph live with the gliding golden fountain pen nib
    const paras = Array.isArray(DATA.letterParagraphs) ? DATA.letterParagraphs : [];
    const penNib = createQuillNibElement();

    for (let pIdx = 0; pIdx < paras.length; pIdx++) {
      if (token.cancelled) return;
      const pEl = document.createElement('p');
      const textNodeSpan = document.createElement('span');
      pEl.appendChild(textNodeSpan);
      pEl.appendChild(penNib);
      letterBodyContainer.appendChild(pEl);

      const chars = Array.from(String(paras[pIdx] || ''));
      let wordBuffer = '';

      for (let cIdx = 0; cIdx < chars.length; cIdx++) {
        if (token.cancelled) return;
        const ch = chars[cIdx];

        if (ch === '\n') {
          textNodeSpan.appendChild(document.createElement('br'));
        } else {
          const chSpan = document.createElement('span');
          chSpan.className = 'fresh-ink-word';
          chSpan.textContent = ch;
          textNodeSpan.appendChild(chSpan);
        }

        // Natural human fountain-pen cadence: slight pause at punctuation
        let delay = 21 + Math.random() * 17;
        if (ch === ',' || ch === ';' || ch === '—') delay = 145;
        else if (ch === '.' || ch === '!' || ch === '?') delay = 250;
        else if (ch === ' ') {
          wordBuffer = '';
          delay = 28;
        } else {
          wordBuffer += ch;
        }

        await sleepMs(delay);
      }

      await sleepMs(340);
    }

    if (token.cancelled) return;

    // 3. Handwrite sign-off & draw calligraphic signature + gold flourish
    if (letterSignoffWrap) letterSignoffWrap.style.opacity = '1';
    const signoffStr = String(DATA.letterSignoff || 'With all my love,');
    if (letterSignoffEl) {
      letterSignoffEl.textContent = '';
      letterSignoffEl.appendChild(penNib);
      const signSpan = document.createElement('span');
      letterSignoffEl.insertBefore(signSpan, penNib);
      for (const ch of Array.from(signoffStr)) {
        if (token.cancelled) return;
        signSpan.textContent += ch;
        await sleepMs(34);
      }
    }

    penNib.remove();
    await sleepMs(260);
    if (token.cancelled) return;

    letterSignatureEl?.classList.add('is-drawn');
    playSparkleChord();
    await sleepMs(550);
    if (token.cancelled) return;

    letterFlourishSvg?.classList.add('is-drawn');
    if (letterStatusEl) letterStatusEl.innerHTML = '<span>💌</span><span>Written with all my heart</span>';
    skipLetterBtn?.classList.add('hidden');
    replayLetterBtn?.classList.remove('hidden');
  }

  skipLetterBtn?.addEventListener('click', renderLetterInstant);
  replayLetterBtn?.addEventListener('click', () => {
    runLiveHandwritingLetter();
  });

  openFinalLetterBtn?.addEventListener('click', () => {
    playSparkleChord();
    recordCardUnlock('final_letter');

    if (window.FebeenaParticles) {
      const r = openFinalLetterBtn.getBoundingClientRect();
      window.FebeenaParticles.launchConfetti({ x: r.left + r.width / 2, y: r.top + r.height / 2, count: 85 });
    }

    if (window.gsap && !prefersReduced) {
      gsap.to(closedLetterStage, {
        opacity: 0,
        scale: 0.95,
        y: -18,
        duration: 0.55,
        ease: 'power2.in',
        onComplete: () => {
          closedLetterStage.classList.add('hidden');
          openedLetterStage.classList.remove('hidden');
          gsap.fromTo(openedLetterStage, { opacity: 0, y: 30 }, {
            opacity: 1,
            y: 0,
            duration: 0.85,
            ease: 'power3.out',
            onComplete: () => runLiveHandwritingLetter()
          });
        }
      });
    } else {
      closedLetterStage.classList.add('hidden');
      openedLetterStage.classList.remove('hidden');
      runLiveHandwritingLetter();
    }
  });

  // --------------------------------------------------------------------------
  // 12B. TOGETHER BIRTHDAY SELFIE STUDIO (Dual Couple-Selfie Compositor + Fireworks!)
  // --------------------------------------------------------------------------
  const startCamBtn = document.getElementById('start-selfie-camera-btn');
  const cancelCamBtn = document.getElementById('cancel-selfie-camera-btn');
  const snapNowBtn = document.getElementById('capture-selfie-now-btn');
  const retakeSelfieBtn = document.getElementById('retake-selfie-btn');
  const selfieFileInput = document.getElementById('selfie-file-input');
  const selfieFireworksBtn = document.getElementById('selfie-fireworks-again-btn');

  const inviteStage = document.getElementById('selfie-invite-stage');
  const cameraStage = document.getElementById('selfie-camera-stage');
  const resultStage = document.getElementById('selfie-result-stage');
  const liveVideo = document.getElementById('selfie-live-video');
  const camErrEl = document.getElementById('selfie-camera-error');
  const countdownBadge = document.getElementById('selfie-countdown-badge');
  const countdownNum = document.getElementById('selfie-countdown-num');
  const flashOverlay = document.getElementById('camera-flash-overlay');
  const compositeCanvas = document.getElementById('together-selfie-canvas');
  const outputImg = document.getElementById('together-selfie-output');
  const downloadLink = document.getElementById('download-selfie-link');
  const polaroidCard = document.getElementById('selfie-polaroid-card');
  const backToLastWrap = document.getElementById('back-to-last-selfie-wrap');
  const backToLastBtn = document.getElementById('back-to-last-selfie-btn');

  let activeMediaStream = null;
  let lastSavedSelfieUrl = String(DATA.latestSelfiePath || '');

  function stopSelfieStream() {
    if (activeMediaStream) {
      activeMediaStream.getTracks().forEach((t) => t.stop());
      activeMediaStream = null;
    }
    if (liveVideo) liveVideo.srcObject = null;
  }

  function triggerShutterFlash() {
    if (!flashOverlay) return;
    flashOverlay.classList.add('flash-active');
    setTimeout(() => flashOverlay.classList.remove('flash-active'), 240);
  }

  function loadImageElement(src) {
    return new Promise((resolve, reject) => {
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => resolve(img);
      img.onerror = reject;
      img.src = src;
    });
  }

  /**
   * Draws an image/video into an offscreen canvas with smart portrait cover cropping
   */
  function createPortraitLayer(source, srcW, srcH, targetW, targetH, mirrorX = false, focusX = 0.5, focusY = 0.36) {
    const off = document.createElement('canvas');
    off.width = targetW;
    off.height = targetH;
    const octx = off.getContext('2d');

    const scale = Math.max(targetW / srcW, targetH / srcH) * 1.04;
    const drawW = srcW * scale;
    const drawH = srcH * scale;
    const offsetX = (targetW - drawW) * focusX;
    const offsetY = (targetH - drawH) * focusY;

    octx.save();
    if (mirrorX) {
      octx.translate(targetW, 0);
      octx.scale(-1, 1);
    }
    octx.drawImage(source, offsetX, offsetY, drawW, drawH);
    octx.restore();
    return off;
  }

  /**
   * Composites Asif & Febeena into ONE Seamless Warm Romantic Couple-Selfie Polaroid
   */
  async function composeTogetherSelfie(herSource, herW, herH, isMirrored) {
    if (!compositeCanvas) return;
    const ctx = compositeCanvas.getContext('2d');
    const W = 1440;
    const H = 1180;
    compositeCanvas.width = W;
    compositeCanvas.height = H;

    // 1. Luxury Warm Cream Instant-Film Polaroid Paper Backing
    const paperGrad = ctx.createLinearGradient(0, 0, W, H);
    paperGrad.addColorStop(0, '#FFFDF9');
    paperGrad.addColorStop(0.5, '#FFF8F0');
    paperGrad.addColorStop(1, '#F9ECE2');
    ctx.fillStyle = paperGrad;
    ctx.fillRect(0, 0, W, H);

    // Subtle champagne gold inner trim around Polaroid
    ctx.strokeStyle = 'rgba(217, 183, 124, 0.55)';
    ctx.lineWidth = 3;
    ctx.strokeRect(20, 20, W - 40, H - 40);

    // Photo Aperture Bounds (Wide-angle shared couple selfie window)
    const frameX = 64;
    const frameY = 64;
    const frameW = W - 128; // 1312
    const frameH = 885;

    // Load Asif's portrait
    const partnerSrc = DATA.partnerSelfieImg || 'assets/images/asif-selfie.jpg';
    const asifImg = await loadImageElement(partnerSrc);

    // Offscreen shared photo aperture so both sit inside one continuous wide-angle lens!
    const photoCanvas = document.createElement('canvas');
    photoCanvas.width = frameW;
    photoCanvas.height = frameH;
    const pctx = photoCanvas.getContext('2d');

    // Overlap zone in the center (170px smooth feather blend!) so they feel right next to each other in one shot
    const overlap = 170;
    const sideW = Math.ceil(frameW / 2 + overlap / 2);

    // Left Side: Asif leaning slightly inward toward Febeena
    const asifLayer = createPortraitLayer(
      asifImg,
      asifImg.naturalWidth || 1500,
      asifImg.naturalHeight || 2000,
      sideW,
      frameH,
      false,
      0.52,
      0.26
    );
    pctx.drawImage(asifLayer, 0, 0);

    // Right Side: Febeena's selfie with a smooth alpha-feather mask on the left overlap edge
    const herLayer = createPortraitLayer(
      herSource,
      herW,
      herH,
      sideW,
      frameH,
      isMirrored,
      0.48,
      0.32
    );

    const maskedHerCanvas = document.createElement('canvas');
    maskedHerCanvas.width = sideW;
    maskedHerCanvas.height = frameH;
    const mctx = maskedHerCanvas.getContext('2d');
    mctx.drawImage(herLayer, 0, 0);

    // Smooth horizontal alpha feather across the 170px overlap zone
    mctx.globalCompositeOperation = 'destination-in';
    const featherGrad = mctx.createLinearGradient(0, 0, overlap, 0);
    featherGrad.addColorStop(0, 'rgba(0, 0, 0, 0)');
    featherGrad.addColorStop(0.35, 'rgba(0, 0, 0, 0.35)');
    featherGrad.addColorStop(0.7, 'rgba(0, 0, 0, 0.82)');
    featherGrad.addColorStop(1, 'rgba(0, 0, 0, 1)');
    mctx.fillStyle = featherGrad;
    mctx.fillRect(0, 0, overlap, frameH);
    mctx.fillStyle = '#000';
    mctx.fillRect(overlap, 0, sideW - overlap, frameH);
    mctx.globalCompositeOperation = 'source-over';

    pctx.drawImage(maskedHerCanvas, frameW - sideW, 0);

    // Shared Golden-Hour Sun Flare & Romantic Rose Warmth Overlay unifying BOTH faces!
    pctx.save();
    pctx.globalCompositeOperation = 'screen';
    const sunFlare = pctx.createRadialGradient(
      frameW * 0.5, frameH * 0.16, 15,
      frameW * 0.5, frameH * 0.25, frameW * 0.62
    );
    sunFlare.addColorStop(0, 'rgba(255, 232, 188, 0.44)');
    sunFlare.addColorStop(0.45, 'rgba(247, 198, 190, 0.20)');
    sunFlare.addColorStop(1, 'rgba(100, 43, 64, 0)');
    pctx.fillStyle = sunFlare;
    pctx.fillRect(0, 0, frameW, frameH);
    pctx.restore();

    // Warm cohesive editorial film tint across the entire wide-angle frame
    pctx.save();
    pctx.globalCompositeOperation = 'soft-light';
    pctx.fillStyle = 'rgba(217, 165, 150, 0.18)';
    pctx.fillRect(0, 0, frameW, frameH);
    pctx.restore();

    // Gentle wide-angle selfie camera lens vignette around outer corners
    const vig = pctx.createRadialGradient(
      frameW * 0.5, frameH * 0.48, frameW * 0.34,
      frameW * 0.5, frameH * 0.5, frameW * 0.78
    );
    vig.addColorStop(0, 'rgba(38, 14, 24, 0)');
    vig.addColorStop(1, 'rgba(38, 14, 24, 0.36)');
    pctx.fillStyle = vig;
    pctx.fillRect(0, 0, frameW, frameH);

    // Soft floating bokeh hearts & camera date stamp inside the selfie corner
    const bokehSpots = [
      { x: 95, y: 105, r: 22, a: 0.26 },
      { x: frameW - 105, y: 115, r: 26, a: 0.26 },
      { x: frameW * 0.5, y: 78, r: 18, a: 0.22 },
      { x: 130, y: frameH - 85, r: 20, a: 0.22 },
    ];
    bokehSpots.forEach((b) => {
      pctx.save();
      pctx.fillStyle = `rgba(255, 232, 214, ${b.a})`;
      pctx.beginPath();
      pctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
      pctx.fill();
      pctx.restore();
    });

    // Subtle selfie camera watermark pill in bottom-right of photo
    pctx.save();
    pctx.fillStyle = 'rgba(38, 14, 24, 0.48)';
    if (pctx.roundRect) {
      pctx.beginPath();
      pctx.roundRect(frameW - 265, frameH - 56, 235, 36, 18);
      pctx.fill();
    }
    pctx.font = '600 16px "Plus Jakarta Sans", sans-serif';
    pctx.fillStyle = '#FFEAC2';
    pctx.textAlign = 'center';
    pctx.fillText('♥ ' + (DATA.dateDisplay || 'DECEMBER 30').toUpperCase() + ' • TOGETHER', frameW - 148, frameH - 32);
    pctx.restore();

    // Mount rounded photo aperture onto Polaroid card
    ctx.save();
    ctx.beginPath();
    if (ctx.roundRect) {
      ctx.roundRect(frameX, frameY, frameW, frameH, 22);
    } else {
      ctx.rect(frameX, frameY, frameW, frameH);
    }
    ctx.clip();
    ctx.drawImage(photoCanvas, frameX, frameY);
    ctx.restore();

    // Polaroid Handwritten Caption Footer
    ctx.save();
    ctx.textAlign = 'center';
    ctx.fillStyle = '#642B40';
    ctx.font = '400 62px "Great Vibes", "Caveat", cursive';
    ctx.fillText(
      `Happy Birthday, ${DATA.shortName || 'Febeena'} ❤️`,
      W / 2,
      frameY + frameH + 102
    );

    ctx.fillStyle = '#9E5D6B';
    ctx.font = '600 21px "Plus Jakarta Sans", sans-serif';
    ctx.fillText(
      `OUR BIRTHDAY SELFIE TOGETHER  •  ${(DATA.shortName || 'FEBEENA').toUpperCase()} & ASIF`,
      W / 2,
      frameY + frameH + 152
    );
    ctx.restore();

    // Export high-res PNG & unveil with Camera Flash + Grand Fireworks Show!
    const dataUrl = compositeCanvas.toDataURL('image/png');
    if (outputImg) outputImg.src = dataUrl;
    if (downloadLink) downloadLink.href = dataUrl;

    stopSelfieStream();
    inviteStage?.classList.add('hidden');
    cameraStage?.classList.add('hidden');
    resultStage?.classList.remove('hidden');

    if (polaroidCard) {
      polaroidCard.classList.remove('polaroid-develop-card');
      void polaroidCard.offsetWidth;
      polaroidCard.classList.add('polaroid-develop-card');
    }

    // Trigger shutter flash, celebratory chord, and intense multi-wave heart fireworks!
    triggerShutterFlash();
    playSparkleChord();
    window.FebeenaParticles?.launchConfetti({ count: 130, force: true });
    window.FebeenaParticles?.launchFireworksShow(9, true);

    resultStage?.scrollIntoView({ behavior: 'smooth', block: 'center' });

    // Permanently save EVERY selfie & retry to server DB & uploads/photos/, and point display to latest
    lastSavedSelfieUrl = dataUrl;
    backToLastWrap?.classList.remove('hidden');

    try {
      const resp = await fetch('api/selfie.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': DATA.csrfToken || ''
        },
        body: JSON.stringify({
          image_data: dataUrl,
          csrf_token: DATA.csrfToken || ''
        })
      });
      const savedRes = await resp.json();
      if (savedRes && savedRes.ok && savedRes.path) {
        lastSavedSelfieUrl = savedRes.path;
        if (outputImg) outputImg.src = savedRes.path;
        if (downloadLink) downloadLink.href = savedRes.path;
      }
    } catch (e) {}
  }

  startCamBtn?.addEventListener('click', async () => {
    camErrEl?.classList.add('hidden');
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      if (camErrEl) {
        camErrEl.textContent = 'Live camera preview needs camera support—tap "Snap / Upload Selfie" to use your phone camera directly! 📸';
        camErrEl.classList.remove('hidden');
      }
      selfieFileInput?.click();
      return;
    }

    try {
      activeMediaStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
        audio: false
      });
      if (liveVideo) {
        liveVideo.srcObject = activeMediaStream;
        await liveVideo.play();
      }
      inviteStage?.classList.add('hidden');
      resultStage?.classList.add('hidden');
      cameraStage?.classList.remove('hidden');
    } catch (err) {
      if (camErrEl) {
        camErrEl.textContent = 'Camera permission was declined or unavailable—choose "Snap / Upload Selfie" right next to it to take your selfie! ❤️';
        camErrEl.classList.remove('hidden');
      }
    }
  });

  cancelCamBtn?.addEventListener('click', () => {
    stopSelfieStream();
    cameraStage?.classList.add('hidden');
    // Always keep showing the last selfie if at least one selfie was taken!
    if (lastSavedSelfieUrl) {
      if (outputImg) outputImg.src = lastSavedSelfieUrl;
      if (downloadLink) downloadLink.href = lastSavedSelfieUrl;
      resultStage?.classList.remove('hidden');
    } else {
      inviteStage?.classList.remove('hidden');
    }
  });

  backToLastBtn?.addEventListener('click', () => {
    if (!lastSavedSelfieUrl) return;
    inviteStage?.classList.add('hidden');
    cameraStage?.classList.add('hidden');
    if (outputImg) outputImg.src = lastSavedSelfieUrl;
    if (downloadLink) downloadLink.href = lastSavedSelfieUrl;
    resultStage?.classList.remove('hidden');
  });

  snapNowBtn?.addEventListener('click', async () => {
    if (!liveVideo || !activeMediaStream) return;
    snapNowBtn.disabled = true;

    // Playful 3.. 2.. 1.. countdown so Febeena can strike her best smile!
    if (countdownBadge && countdownNum) {
      countdownBadge.classList.remove('hidden');
      for (let c = 3; c >= 1; c--) {
        countdownNum.textContent = String(c);
        playGentleChime(c === 1 ? 783.99 : 523.25, 0.5, 0.035);
        await sleepMs(750);
      }
      countdownBadge.classList.add('hidden');
    }

    const vw = liveVideo.videoWidth || 960;
    const vh = liveVideo.videoHeight || 720;
    await composeTogetherSelfie(liveVideo, vw, vh, true);
    snapNowBtn.disabled = false;
  });

  // Fallback / Mobile Camera Roll or Native Phone Camera Input
  selfieFileInput?.addEventListener('change', async (e) => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    const objectUrl = URL.createObjectURL(file);
    try {
      const userImg = await loadImageElement(objectUrl);
      await composeTogetherSelfie(userImg, userImg.naturalWidth || 1000, userImg.naturalHeight || 1000, false);
    } finally {
      URL.revokeObjectURL(objectUrl);
      selfieFileInput.value = '';
    }
  });

  retakeSelfieBtn?.addEventListener('click', () => {
    resultStage?.classList.add('hidden');
    if (lastSavedSelfieUrl) {
      backToLastWrap?.classList.remove('hidden');
    }
    inviteStage?.classList.remove('hidden');
  });

  selfieFireworksBtn?.addEventListener('click', () => {
    playSparkleChord();
    window.FebeenaParticles?.launchConfetti({ count: 100, force: true });
    window.FebeenaParticles?.launchFireworksShow(8, true);
  });

  // --------------------------------------------------------------------------
  // 13. SECTION 7: BIRTHDAY CAKE TOUCH -> HAPPY BIRTHDAY MUSIC & FIREWORKS!
  // --------------------------------------------------------------------------
  function blowOutCandles() {
    const flames = document.querySelectorAll('[data-candle-flame]');
    let anyLit = false;
    flames.forEach((f) => {
      if (!f.classList.contains('blown-out')) {
        anyLit = true;
        f.classList.add('blown-out');
      }
    });

    // Switch background piano seamlessly into "Happy Birthday to You"!
    window.FebeenaAudio?.startBirthdayMusic();
    window.FebeenaParticles?.launchConfetti({ count: 95, force: true });
    window.FebeenaParticles?.launchFireworksShow(7, true);
    document.getElementById('wish-granted-msg')?.classList.remove('hidden');

    const cakeEl = document.getElementById('birthday-cake-widget');
    if (cakeEl && window.gsap && !prefersReduced) {
      gsap.fromTo(cakeEl, { scale: 0.95 }, { scale: 1, duration: 0.55, ease: 'elastic.out(1.2, 0.4)' });
    }

    const btn = document.getElementById('blow-candles-btn');
    if (btn) {
      btn.textContent = anyLit
        ? '🕯️ Relight Candles & Replay Birthday Song 🎶'
        : '🎂 Touch the Cake for Birthday Music & Make a Wish ✨';
      if (!anyLit) {
        flames.forEach((f) => f.classList.remove('blown-out'));
      }
    }
  }

  document.getElementById('birthday-cake-widget')?.addEventListener('click', blowOutCandles);
  document.getElementById('blow-candles-btn')?.addEventListener('click', blowOutCandles);

  document.getElementById('trigger-fireworks-btn')?.addEventListener('click', () => {
    playSparkleChord();
    window.FebeenaParticles?.launchFireworksShow(5);
  });

  // Replay Our Little World
  document.getElementById('replay-world-btn')?.addEventListener('click', async () => {
    try {
      const resp = await fetch('api/progress.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': DATA.csrfToken || ''
        },
        body: JSON.stringify({
          action: 'reset_journey',
          csrf_token: DATA.csrfToken || ''
        })
      });
      const res = await resp.json();
      window.location.href = res.redirect || 'index.php?welcome=1';
    } catch (e) {
      window.location.href = 'index.php?welcome=1';
    }
  });

  // --------------------------------------------------------------------------
  // 14. ScrollTrigger Entrance Animations for Special Place & Finale
  // --------------------------------------------------------------------------
  window.addEventListener('pageshow', (e) => {
    if (e.persisted) window.location.replace('login.php');
  });

  window.addEventListener('DOMContentLoaded', () => {
    // Clean one-time ?pass= token from URL bar so refreshing or re-opening always asks for the PIN
    if (window.history && window.history.replaceState) {
      window.history.replaceState({}, document.title, 'dashboard.php');
    }
    updateProgressUI();

    if (window.gsap && !prefersReduced) {
      gsap.from('[data-surprise-card]', {
        opacity: 0,
        y: 24,
        duration: 0.72,
        stagger: 0.07,
        ease: 'power3.out',
        clearProps: 'transform'
      });

      if (window.ScrollTrigger) {
        if (document.getElementById('special-place-section')) {
          gsap.from('.sp-reveal', {
            scrollTrigger: {
              trigger: '#special-place-section',
              start: 'top 72%',
            },
            opacity: 0,
            y: 32,
            duration: 1.05,
            stagger: 0.22,
            ease: 'power3.out'
          });
        }

        gsap.from('.finale-reveal', {
          scrollTrigger: {
            trigger: '#birthday-finale-section',
            start: 'top 72%',
            onEnter: () => {
              window.FebeenaParticles?.launchFireworksShow(4);
            }
          },
          opacity: 0,
          y: 30,
          duration: 1.0,
          stagger: 0.2,
          ease: 'power3.out'
        });
      }
    }
  });
})();
