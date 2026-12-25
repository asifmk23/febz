/**
 * Ambient Romantic Love-Symbols & Celebration Fireworks Engine
 * Animated background motifs:
 *  - Glowing single hearts (♥)
 *  - Intertwined twin hearts (💕)
 *  - Cupid's arrow through a heart (💘)
 *  - Miniature wax-sealed love letters (💌)
 *  - Infinity-heart love emblems (∞♥)
 *  - Falling rose petals, 5-petal blossoms (❀) & 4-point romantic stars (✦)
 *  - Grand ascending fireworks & radial heart-burst explosions!
 */
(function () {
  'use strict';

  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let savedPause = false;
  try {
    savedPause = localStorage.getItem('febeena_motion_paused') === '1';
  } catch (e) {}

  let isPaused = prefersReduced || savedPause;
  if (isPaused) {
    document.addEventListener('DOMContentLoaded', () => {
      document.body.classList.add('motion-paused');
    });
  }

  let ambientCanvas = null;
  let ambientCtx = null;
  let celebCanvas = null;
  let celebCtx = null;
  let width = 0;
  let height = 0;
  let dpr = 1;

  const ambientParticles = [];
  const celebrationParticles = [];
  const fireworkRockets = [];
  let themeMode = 'light';

  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    width = window.innerWidth;
    height = window.innerHeight;

    [ambientCanvas, celebCanvas].forEach((c) => {
      if (!c) return;
      c.width = Math.floor(width * dpr);
      c.height = Math.floor(height * dpr);
      const ctx = c.getContext('2d');
      if (ctx) ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    });
  }

  function pickPalette() {
    if (themeMode === 'dark') {
      return {
        primary: ['rgba(247, 221, 229, 0.72)', 'rgba(229, 152, 166, 0.74)', 'rgba(217, 183, 124, 0.70)', 'rgba(197, 138, 145, 0.72)'],
        accent: 'rgba(217, 183, 124, 0.82)',
        paper: 'rgba(255, 248, 240, 0.65)',
        seal: 'rgba(176, 58, 91, 0.85)',
      };
    }
    return {
      primary: ['rgba(197, 118, 134, 0.62)', 'rgba(100, 43, 64, 0.44)', 'rgba(217, 162, 108, 0.62)', 'rgba(224, 134, 154, 0.64)'],
      accent: 'rgba(184, 134, 75, 0.72)',
      paper: 'rgba(255, 255, 255, 0.78)',
      seal: 'rgba(100, 43, 64, 0.76)',
    };
  }

  const SYMBOL_TYPES = [
    'heart',
    'heart',
    'double_heart',
    'cupid_heart',
    'love_letter',
    'infinity_love',
    'petal',
    'petal',
    'blossom',
    'star_sparkle'
  ];

  function createAmbientSymbol(randomY = true, forcedKind = null) {
    const pal = pickPalette();
    const kind = forcedKind || SYMBOL_TYPES[Math.floor(Math.random() * SYMBOL_TYPES.length)];
    const color = pal.primary[Math.floor(Math.random() * pal.primary.length)];
    const goingDown = kind === 'petal' || kind === 'blossom';

    return {
      kind,
      x: Math.random() * width,
      y: randomY ? Math.random() * height : (goingDown ? -32 : height + 32),
      size: kind === 'star_sparkle'
        ? (5 + Math.random() * 6)
        : (10 + Math.random() * 11),
      vy: goingDown
        ? (0.35 + Math.random() * 0.58)
        : -(0.32 + Math.random() * 0.58),
      vx: -0.24 + Math.random() * 0.48,
      rot: -0.35 + Math.random() * 0.7,
      vRot: -0.008 + Math.random() * 0.016,
      swayPhase: Math.random() * Math.PI * 2,
      swaySpeed: 0.008 + Math.random() * 0.014,
      pulse: Math.random() * Math.PI * 2,
      color,
      accent: pal.accent,
      paper: pal.paper,
      seal: pal.seal,
    };
  }

  // --- Vector Romantic Symbol Renderers ---
  function traceHeart(ctx, x, y, s) {
    ctx.beginPath();
    ctx.moveTo(x, y + s * 0.32);
    ctx.bezierCurveTo(x, y - s * 0.32, x - s, y - s * 0.32, x - s, y + s * 0.28);
    ctx.bezierCurveTo(x - s, y + s * 0.85, x, y + s * 1.25, x, y + s * 1.55);
    ctx.bezierCurveTo(x, y + s * 1.25, x + s, y + s * 0.85, x + s, y + s * 0.28);
    ctx.bezierCurveTo(x + s, y - s * 0.32, x, y - s * 0.32, x, y + s * 0.32);
    ctx.closePath();
  }

  function drawFilledHeart(ctx, x, y, size, color) {
    ctx.save();
    ctx.translate(x, y);
    ctx.fillStyle = color;
    traceHeart(ctx, 0, -size * 0.6, size * 0.68);
    ctx.fill();
    ctx.restore();
  }

  function drawDoubleHearts(ctx, p, dynSize) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(Math.sin(p.swayPhase) * 0.16);
    const s = dynSize * 0.56;

    // Back outlined heart
    ctx.strokeStyle = p.accent;
    ctx.lineWidth = 1.5;
    ctx.save();
    ctx.translate(s * 0.72, -s * 0.35);
    ctx.rotate(0.22);
    traceHeart(ctx, 0, -s * 0.5, s * 0.72);
    ctx.stroke();
    ctx.restore();

    // Front filled heart
    ctx.fillStyle = p.color;
    ctx.save();
    ctx.translate(-s * 0.35, 0);
    ctx.rotate(-0.14);
    traceHeart(ctx, 0, -s * 0.5, s * 0.82);
    ctx.fill();
    ctx.restore();

    ctx.restore();
  }

  function drawCupidHeart(ctx, p, dynSize) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(Math.sin(p.swayPhase) * 0.14);
    const s = dynSize * 0.65;

    // Golden arrow shaft behind/through heart
    ctx.strokeStyle = p.accent;
    ctx.lineWidth = 1.6;
    ctx.beginPath();
    ctx.moveTo(-s * 1.45, s * 0.95);
    ctx.lineTo(s * 1.45, -s * 0.85);
    ctx.stroke();

    // Arrowhead
    ctx.fillStyle = p.accent;
    ctx.beginPath();
    ctx.moveTo(s * 1.55, -s * 0.92);
    ctx.lineTo(s * 1.05, -s * 0.88);
    ctx.lineTo(s * 1.32, -s * 0.48);
    ctx.closePath();
    ctx.fill();

    // Feather fletching
    ctx.beginPath();
    ctx.moveTo(-s * 1.2, s * 0.78);
    ctx.lineTo(-s * 1.55, s * 0.72);
    ctx.moveTo(-s * 1.2, s * 0.78);
    ctx.lineTo(-s * 1.22, s * 1.12);
    ctx.stroke();

    // Central romantic heart
    ctx.fillStyle = p.color;
    traceHeart(ctx, 0, -s * 0.55, s * 0.85);
    ctx.fill();

    ctx.restore();
  }

  function drawLoveLetter(ctx, p, dynSize) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(Math.sin(p.swayPhase) * 0.18);
    const w = dynSize * 1.45;
    const h = dynSize * 0.98;

    // Envelope body
    ctx.fillStyle = p.paper;
    ctx.strokeStyle = p.color;
    ctx.lineWidth = 1.3;
    ctx.beginPath();
    if (ctx.roundRect) {
      ctx.roundRect(-w / 2, -h / 2, w, h, 3);
    } else {
      ctx.rect(-w / 2, -h / 2, w, h);
    }
    ctx.fill();
    ctx.stroke();

    // V-flap lines
    ctx.beginPath();
    ctx.moveTo(-w / 2, -h / 2);
    ctx.lineTo(0, h * 0.08);
    ctx.lineTo(w / 2, -h / 2);
    ctx.stroke();

    // Tiny heart wax seal in center
    ctx.fillStyle = p.seal;
    traceHeart(ctx, 0, -h * 0.06, dynSize * 0.25);
    ctx.fill();

    ctx.restore();
  }

  function drawInfinityLove(ctx, p, dynSize) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(Math.sin(p.swayPhase) * 0.12);
    const r = dynSize * 0.48;

    ctx.strokeStyle = p.accent;
    ctx.lineWidth = 1.65;
    ctx.beginPath();
    ctx.moveTo(0, 0);
    ctx.bezierCurveTo(r * 0.7, -r * 0.95, r * 1.75, -r * 0.95, r * 1.75, 0);
    ctx.bezierCurveTo(r * 1.75, r * 0.95, r * 0.7, r * 0.95, 0, 0);
    ctx.bezierCurveTo(-r * 0.7, -r * 0.95, -r * 1.75, -r * 0.95, -r * 1.75, 0);
    ctx.bezierCurveTo(-r * 1.75, r * 0.95, -r * 0.7, r * 0.95, 0, 0);
    ctx.stroke();

    // Tiny heart nestled at the crossing
    ctx.fillStyle = p.color;
    traceHeart(ctx, 0, -r * 0.35, r * 0.46);
    ctx.fill();

    ctx.restore();
  }

  function drawPetal(ctx, p) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(p.rot);
    ctx.fillStyle = p.color;
    const s = p.size * 0.78;
    ctx.beginPath();
    ctx.moveTo(0, -s);
    ctx.bezierCurveTo(s * 0.85, -s * 0.55, s * 0.75, s * 0.75, 0, s);
    ctx.bezierCurveTo(-s * 0.75, s * 0.75, -s * 0.85, -s * 0.55, 0, -s);
    ctx.fill();
    ctx.restore();
  }

  function drawBlossom(ctx, p) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(p.rot);
    ctx.fillStyle = p.color;
    const r = p.size * 0.42;
    for (let k = 0; k < 5; k++) {
      ctx.save();
      ctx.rotate((k * Math.PI * 2) / 5);
      ctx.beginPath();
      ctx.ellipse(0, -r * 0.85, r * 0.48, r * 0.75, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.restore();
    }
    ctx.fillStyle = p.accent;
    ctx.beginPath();
    ctx.arc(0, 0, r * 0.32, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
  }

  function drawFourPointStar(ctx, p, alpha) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(p.rot);
    ctx.globalAlpha = alpha;
    ctx.fillStyle = p.accent;
    const s = p.size;
    ctx.beginPath();
    ctx.moveTo(0, -s);
    ctx.quadraticCurveTo(0, 0, s, 0);
    ctx.quadraticCurveTo(0, 0, 0, s);
    ctx.quadraticCurveTo(0, 0, -s, 0);
    ctx.quadraticCurveTo(0, 0, 0, -s);
    ctx.closePath();
    ctx.fill();
    ctx.restore();
  }

  function seedAmbient() {
    ambientParticles.length = 0;
    const count = width < 640 ? 34 : 56;
    for (let i = 0; i < count; i++) {
      // Ensure every love symbol family appears right away
      const forced = i < SYMBOL_TYPES.length ? SYMBOL_TYPES[i] : null;
      ambientParticles.push(createAmbientSymbol(true, forced));
    }
  }

  function spawnHeartFireworkBurst(fx, fy) {
    const palette = ['#D9B77C', '#FF8DA1', '#F7DDE5', '#C58A91', '#FFF8F0', '#FFB3C1'];
    const mainColor = palette[Math.floor(Math.random() * palette.length)];

    // Outer mathematical heart-curve ring + inner shimmering sparks!
    const ringPoints = 38;
    for (let i = 0; i < ringPoints; i++) {
      const t = (i / ringPoints) * Math.PI * 2;
      // Parametric heart curve velocity!
      const hx = 16 * Math.pow(Math.sin(t), 3);
      const hy = -(13 * Math.cos(t) - 5 * Math.cos(2 * t) - 2 * Math.cos(3 * t) - Math.cos(4 * t));
      const scale = 0.24 + Math.random() * 0.05;
      celebrationParticles.push({
        x: fx,
        y: fy,
        vx: hx * scale,
        vy: hy * scale,
        gravity: 0.055,
        size: 6 + Math.random() * 4.5,
        rot: Math.random() * Math.PI * 2,
        vRot: -0.08 + Math.random() * 0.16,
        life: 1.15 + Math.random() * 0.25,
        decay: 0.011 + Math.random() * 0.006,
        color: mainColor,
        shape: i % 2 === 0 ? 'heart' : 'spark',
      });
    }

    // Inner golden sparkles
    for (let j = 0; j < 32; j++) {
      const ang = Math.random() * Math.PI * 2;
      const spd = 1.5 + Math.random() * 5.8;
      celebrationParticles.push({
        x: fx,
        y: fy,
        vx: Math.cos(ang) * spd,
        vy: Math.sin(ang) * spd,
        gravity: 0.08,
        size: 5 + Math.random() * 5,
        rot: Math.random() * Math.PI * 2,
        vRot: -0.12 + Math.random() * 0.24,
        life: 1.0 + Math.random() * 0.3,
        decay: 0.012 + Math.random() * 0.008,
        color: palette[Math.floor(Math.random() * palette.length)],
        shape: j % 3 === 0 ? 'heart' : 'spark',
      });
    }
  }

  function tick() {
    if (ambientCtx && !isPaused) {
      ambientCtx.clearRect(0, 0, width, height);
      for (let i = 0; i < ambientParticles.length; i++) {
        const p = ambientParticles[i];
        p.swayPhase += p.swaySpeed;
        p.pulse += 0.03;
        p.rot += p.vRot;
        p.x += p.vx + Math.sin(p.swayPhase) * 0.42;
        p.y += p.vy;

        const goingDown = p.vy > 0;
        if ((goingDown && p.y > height + 36) || (!goingDown && p.y < -36)) {
          ambientParticles[i] = createAmbientSymbol(false, p.kind);
          continue;
        }
        if (p.x < -40) p.x = width + 35;
        if (p.x > width + 40) p.x = -35;

        const dynSize = p.size * (0.93 + Math.sin(p.pulse) * 0.09);

        switch (p.kind) {
          case 'heart':
            ambientCtx.save();
            ambientCtx.shadowColor = 'rgba(247, 221, 229, 0.55)';
            ambientCtx.shadowBlur = 8;
            drawFilledHeart(ambientCtx, p.x, p.y, dynSize, p.color);
            ambientCtx.restore();
            break;
          case 'double_heart':
            drawDoubleHearts(ambientCtx, p, dynSize);
            break;
          case 'cupid_heart':
            drawCupidHeart(ambientCtx, p, dynSize);
            break;
          case 'love_letter':
            drawLoveLetter(ambientCtx, p, dynSize);
            break;
          case 'infinity_love':
            drawInfinityLove(ambientCtx, p, dynSize);
            break;
          case 'petal':
            drawPetal(ambientCtx, p);
            break;
          case 'blossom':
            drawBlossom(ambientCtx, p);
            break;
          case 'star_sparkle': {
            const alpha = 0.25 + ((Math.sin(p.pulse * 1.4) + 1) * 0.5) * 0.65;
            drawFourPointStar(ambientCtx, p, alpha);
            break;
          }
        }
      }
    } else if (ambientCtx && isPaused) {
      ambientCtx.clearRect(0, 0, width, height);
    }

    // Celebration Rockets, Heart-Fireworks & Confetti
    if (celebCtx) {
      celebCtx.clearRect(0, 0, width, height);

      // Update ascending firework rockets
      for (let r = fireworkRockets.length - 1; r >= 0; r--) {
        const rk = fireworkRockets[r];
        rk.x += rk.vx;
        rk.y += rk.vy;
        rk.vy += 0.12;

        // Rocket golden tail spark
        celebrationParticles.push({
          x: rk.x,
          y: rk.y,
          vx: (-0.4 + Math.random() * 0.8),
          vy: (0.6 + Math.random() * 1.2),
          gravity: 0.04,
          size: 4.5,
          rot: 0,
          vRot: 0,
          life: 0.45,
          decay: 0.03,
          color: '#FFE4A3',
          shape: 'spark',
        });

        celebCtx.save();
        celebCtx.fillStyle = '#FFF8F0';
        celebCtx.shadowColor = '#D9B77C';
        celebCtx.shadowBlur = 14;
        celebCtx.beginPath();
        celebCtx.arc(rk.x, rk.y, 3.2, 0, Math.PI * 2);
        celebCtx.fill();
        celebCtx.restore();

        if (rk.y <= rk.targetY || rk.vy >= -0.5) {
          spawnHeartFireworkBurst(rk.x, rk.y);
          window.FebeenaAudio?.playFireworkBurst();
          fireworkRockets.splice(r, 1);
        }
      }

      // Update celebration particles
      for (let i = celebrationParticles.length - 1; i >= 0; i--) {
        const c = celebrationParticles[i];
        c.x += c.vx;
        c.y += c.vy;
        c.vy += c.gravity;
        c.vx *= 0.988;
        c.rot += c.vRot;
        c.life -= c.decay;

        if (c.life <= 0 || c.y > height + 50) {
          celebrationParticles.splice(i, 1);
          continue;
        }

        celebCtx.save();
        celebCtx.globalAlpha = Math.max(0, Math.min(1, c.life));
        if (c.shape === 'heart') {
          drawFilledHeart(celebCtx, c.x, c.y, c.size, c.color);
        } else if (c.shape === 'spark') {
          celebCtx.fillStyle = c.color;
          celebCtx.shadowColor = c.color;
          celebCtx.shadowBlur = 11;
          celebCtx.beginPath();
          celebCtx.arc(c.x, c.y, c.size * 0.45, 0, Math.PI * 2);
          celebCtx.fill();
        } else {
          celebCtx.fillStyle = c.color;
          celebCtx.translate(c.x, c.y);
          celebCtx.rotate(c.rot);
          celebCtx.fillRect(-c.size * 0.5, -c.size * 0.28, c.size, c.size * 0.56);
        }
        celebCtx.restore();
      }
    }

    requestAnimationFrame(tick);
  }

  function launchConfetti(options = {}) {
    if (prefersReduced && !options.force) return;
    const originX = options.x ?? width * 0.5;
    const originY = options.y ?? height * 0.45;
    const count = options.count ?? 90;
    const palette = ['#D9B77C', '#C58A91', '#F7DDE5', '#642B40', '#FFF8F0', '#FF8DA1'];
    const shapes = ['confetti', 'heart', 'heart', 'spark'];

    for (let i = 0; i < count; i++) {
      const angle = Math.random() * Math.PI * 2;
      const speed = 2.5 + Math.random() * (options.spreadSpeed || 9.5);
      celebrationParticles.push({
        x: originX,
        y: originY,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed - (options.upwardBoost ?? 3.5),
        gravity: 0.13 + Math.random() * 0.08,
        size: 6.5 + Math.random() * 7,
        rot: Math.random() * Math.PI * 2,
        vRot: -0.14 + Math.random() * 0.28,
        life: 1.05 + Math.random() * 0.35,
        decay: 0.008 + Math.random() * 0.009,
        color: palette[Math.floor(Math.random() * palette.length)],
        shape: shapes[Math.floor(Math.random() * shapes.length)],
      });
    }
  }

  function launchFireworksShow(bursts = 6, force = false) {
    if (prefersReduced && !force) return;
    for (let b = 0; b < bursts; b++) {
      setTimeout(() => {
        const startX = width * (0.18 + Math.random() * 0.64);
        const targetY = height * (0.14 + Math.random() * 0.32);
        window.FebeenaAudio?.playFireworkLaunch();
        fireworkRockets.push({
          x: startX,
          y: height + 10,
          vx: -1.1 + Math.random() * 2.2,
          vy: -(11.5 + Math.random() * 3.8),
          targetY,
        });
      }, b * 430);
    }
  }

  function syncToggleButtons() {
    document.querySelectorAll('[data-toggle-motion]').forEach((btn) => {
      btn.setAttribute('aria-pressed', isPaused ? 'true' : 'false');
      const labelEl = btn.querySelector('[data-motion-label]');
      if (labelEl) {
        labelEl.textContent = isPaused ? 'Resume Love Symbols' : 'Pause Symbols';
      }
    });
  }

  function toggleMotion() {
    isPaused = !isPaused;
    document.body.classList.toggle('motion-paused', isPaused);
    try {
      localStorage.setItem('febeena_motion_paused', isPaused ? '1' : '0');
    } catch (e) {}
    syncToggleButtons();
    return !isPaused;
  }

  function init() {
    ambientCanvas = document.getElementById('ambient-canvas');
    celebCanvas = document.getElementById('celebration-canvas');
    themeMode = document.body.dataset.particleTheme || 'light';

    if (ambientCanvas) ambientCtx = ambientCanvas.getContext('2d');
    if (celebCanvas) celebCtx = celebCanvas.getContext('2d');

    resize();
    seedAmbient();
    syncToggleButtons();

    window.addEventListener('resize', resize);

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-toggle-motion]');
      if (btn) {
        e.preventDefault();
        toggleMotion();
      }
    });

    requestAnimationFrame(tick);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.FebeenaParticles = {
    launchConfetti,
    launchFireworksShow,
    toggleMotion,
    isPaused: () => isPaused,
  };
})();
