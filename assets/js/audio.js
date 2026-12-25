/**
 * Cinematic Romantic Audio Engine for "A Little World Made for Febeena ❤️"
 * 1. Warm Felt Grand Piano Auto-Play Soundtrack (starts automatically upon opening/first gesture)
 * 2. Festive "Happy Birthday to You" Piano & Celesta Arrangement (triggered when touching the Birthday Cake)
 * 3. Synchronized Realistic Fireworks Audio (ascending rocket whoosh + aerial pop/boom + golden crackle sparkles)
 */
(function () {
  'use strict';

  let audioCtx = null;
  let masterGain = null;
  let reverbNode = null;
  let isMuted = false;
  try {
    isMuted = sessionStorage.getItem('febeena_music_muted') === '1';
  } catch (e) {}

  let currentMode = 'romantic'; // 'romantic' | 'birthday'
  let isPlaying = false;
  let schedulerTimer = null;
  let stepIndex = 0;

  // Create lush warm impulse response for subtle concert-hall piano reverb
  function buildSoftReverb(ctx) {
    const rate = ctx.sampleRate;
    const length = Math.floor(rate * 1.8);
    const impulse = ctx.createBuffer(2, length, rate);
    for (let ch = 0; ch < 2; ch++) {
      const data = impulse.getChannelData(ch);
      for (let i = 0; i < length; i++) {
        const decay = Math.pow(1 - i / length, 2.6);
        data[i] = (Math.random() * 2 - 1) * decay * 0.22;
      }
    }
    const convolver = ctx.createConvolver();
    convolver.buffer = impulse;
    return convolver;
  }

  function ensureCtx() {
    if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      audioCtx = new Ctx();
      masterGain = audioCtx.createGain();
      masterGain.gain.setValueAtTime(isMuted ? 0.0001 : 0.85, audioCtx.currentTime);
      masterGain.connect(audioCtx.destination);

      try {
        reverbNode = buildSoftReverb(audioCtx);
        const wetGain = audioCtx.createGain();
        wetGain.gain.value = 0.32;
        reverbNode.connect(wetGain);
        wetGain.connect(masterGain);
      } catch (e) {
        reverbNode = null;
      }
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    return audioCtx;
  }

  /**
   * Warm Acoustic Felt Grand Piano Note Synthesizer
   * Layers fundamental + warm harmonics through a velocity-sensitive lowpass filter
   */
  function playPianoNote(freq, durationSec = 1.8, volume = 0.075, delaySec = 0, addCelesta = false) {
    if (isMuted) return;
    const ctx = ensureCtx();
    if (!ctx) return;

    const start = ctx.currentTime + delaySec;
    const noteGain = ctx.createGain();
    const filter = ctx.createBiquadFilter();
    filter.type = 'lowpass';
    filter.frequency.setValueAtTime(Math.min(3600, freq * 5.2), start);
    filter.frequency.exponentialRampToValueAtTime(Math.max(420, freq * 1.6), start + durationSec);

    // Fundamental + 2nd harmonic + gentle 3rd harmonic for authentic piano timbre
    const osc1 = ctx.createOscillator();
    osc1.type = 'triangle';
    osc1.frequency.setValueAtTime(freq, start);

    const osc2 = ctx.createOscillator();
    osc2.type = 'sine';
    osc2.frequency.setValueAtTime(freq * 2, start);
    const g2 = ctx.createGain();
    g2.gain.value = 0.28;

    const osc3 = ctx.createOscillator();
    osc3.type = 'sine';
    osc3.frequency.setValueAtTime(freq * 3, start);
    const g3 = ctx.createGain();
    g3.gain.value = 0.08;

    // Piano hammer attack + warm natural string sustain decay
    noteGain.gain.setValueAtTime(0.0001, start);
    noteGain.gain.linearRampToValueAtTime(volume, start + 0.018);
    noteGain.gain.exponentialRampToValueAtTime(volume * 0.52, start + 0.22);
    noteGain.gain.exponentialRampToValueAtTime(0.0001, start + durationSec);

    osc1.connect(filter);
    osc2.connect(g2);
    g2.connect(filter);
    osc3.connect(g3);
    g3.connect(filter);

    filter.connect(noteGain);
    noteGain.connect(masterGain);
    if (reverbNode) noteGain.connect(reverbNode);

    osc1.start(start);
    osc2.start(start);
    osc3.start(start);
    const stopAt = start + durationSec + 0.06;
    osc1.stop(stopAt);
    osc2.stop(stopAt);
    osc3.stop(stopAt);

    // Optional sparkling celesta bell overtone for Birthday melody
    if (addCelesta) {
      const bell = ctx.createOscillator();
      const bellGain = ctx.createGain();
      bell.type = 'sine';
      bell.frequency.setValueAtTime(freq * 2, start);
      bellGain.gain.setValueAtTime(0.0001, start);
      bellGain.gain.linearRampToValueAtTime(volume * 0.26, start + 0.01);
      bellGain.gain.exponentialRampToValueAtTime(0.0001, start + Math.min(1.1, durationSec * 0.8));
      bell.connect(bellGain);
      bellGain.connect(masterGain);
      if (reverbNode) bellGain.connect(reverbNode);
      bell.start(start);
      bell.stop(start + 1.15);
    }
  }

  // Note frequency map
  const N = {
    F2: 87.31, G2: 98.00, A2: 110.00, Bb2: 116.54, C3: 130.81, D3: 146.83, E3: 164.81, F3: 174.61, G3: 196.00, A3: 220.00, Bb3: 233.08,
    C4: 261.63, D4: 293.66, Eb4: 311.13, E4: 329.63, F4: 349.23, G4: 392.00, A4: 440.00, Bb4: 466.16, B4: 493.88,
    C5: 523.25, D5: 587.33, E5: 659.25, F5: 698.46, G5: 783.99, A5: 880.00
  };

  // 1. Romantic Grand Piano Ballad Progression (Fmaj7 -> Dm7 -> Bbmaj7 -> C7sus4)
  // Each step = [melodyFreq, bassAndChordArray, beats]
  const ROMANTIC_PIANO_SCORE = [
    { mel: N.A4,  acc: [N.F3, N.C4], dur: 0.65 },
    { mel: N.C5,  acc: [],           dur: 0.65 },
    { mel: N.F5,  acc: [N.A3],       dur: 0.95 },
    { mel: N.E5,  acc: [],           dur: 0.65 },

    { mel: N.D5,  acc: [N.D3, N.A3], dur: 0.65 },
    { mel: N.A4,  acc: [],           dur: 0.65 },
    { mel: N.C5,  acc: [N.F3],       dur: 0.95 },
    { mel: N.A4,  acc: [],           dur: 0.65 },

    { mel: N.Bb4, acc: [N.Bb2, N.F3], dur: 0.65 },
    { mel: N.D5,  acc: [],            dur: 0.65 },
    { mel: N.F5,  acc: [N.D4],        dur: 0.95 },
    { mel: N.E5,  acc: [],            dur: 0.65 },

    { mel: N.C5,  acc: [N.C3, N.G3], dur: 0.75 },
    { mel: N.D5,  acc: [],           dur: 0.55 },
    { mel: N.C5,  acc: [N.Bb3],      dur: 0.85 },
    { mel: N.G4,  acc: [],           dur: 0.80 },
  ];

  // 2. Full Festive "Happy Birthday to You" Piano + Celesta Score (Key of F Major)
  const HAPPY_BIRTHDAY_SCORE = [
    // "Hap-py Birth-day to you" (1)
    { mel: N.C4,  acc: [],                 dur: 0.36 },
    { mel: N.C4,  acc: [],                 dur: 0.22 },
    { mel: N.D4,  acc: [N.F3, N.A3, N.C4], dur: 0.58 },
    { mel: N.C4,  acc: [],                 dur: 0.58 },
    { mel: N.F4,  acc: [N.A3, N.C4],       dur: 0.58 },
    { mel: N.E4,  acc: [N.C3, N.G3, N.Bb3],dur: 1.10 },

    // "Hap-py Birth-day to you" (2)
    { mel: N.C4,  acc: [],                 dur: 0.36 },
    { mel: N.C4,  acc: [],                 dur: 0.22 },
    { mel: N.D4,  acc: [N.C3, N.G3, N.Bb3],dur: 0.58 },
    { mel: N.C4,  acc: [],                 dur: 0.58 },
    { mel: N.G4,  acc: [N.Bb3, N.E4],      dur: 0.58 },
    { mel: N.F4,  acc: [N.F3, N.A3, N.C4], dur: 1.10 },

    // "Hap-py Birth-day dear Fe-bee-na"
    { mel: N.C4,  acc: [],                 dur: 0.36 },
    { mel: N.C4,  acc: [],                 dur: 0.22 },
    { mel: N.C5,  acc: [N.F3, N.A3, N.Eb4],dur: 0.58 },
    { mel: N.A4,  acc: [],                 dur: 0.58 },
    { mel: N.F4,  acc: [N.Bb2, N.F3, N.D4],dur: 0.58 },
    { mel: N.E4,  acc: [],                 dur: 0.58 },
    { mel: N.D4,  acc: [N.Bb3, N.F4],      dur: 1.05 },

    // "Hap-py Birth-day to you!"
    { mel: N.Bb4, acc: [],                 dur: 0.36 },
    { mel: N.Bb4, acc: [],                 dur: 0.22 },
    { mel: N.A4,  acc: [N.F3, N.C4, N.F4], dur: 0.58 },
    { mel: N.F4,  acc: [],                 dur: 0.58 },
    { mel: N.G4,  acc: [N.C3, N.Bb3, N.E4],dur: 0.62 },
    { mel: N.F4,  acc: [N.F2, N.F3, N.A3, N.C4], dur: 1.45 },
  ];

  function clearScheduler() {
    if (schedulerTimer) {
      clearTimeout(schedulerTimer);
      schedulerTimer = null;
    }
  }

  function scheduleNextStep() {
    clearScheduler();
    if (!isPlaying || isMuted) return;

    const uploadedAudio = document.getElementById('bg-audio-element');
    // Use uploaded MP3 only during 'romantic' mode; 'birthday' mode always plays Happy Birthday!
    if (currentMode === 'romantic' && uploadedAudio && uploadedAudio.getAttribute('src')) {
      uploadedAudio.volume = 0.55;
      uploadedAudio.play().catch(() => {});
      return;
    }
    if (uploadedAudio && !uploadedAudio.paused) {
      uploadedAudio.pause();
    }

    const ctx = ensureCtx();
    if (!ctx) return;

    const score = currentMode === 'birthday' ? HAPPY_BIRTHDAY_SCORE : ROMANTIC_PIANO_SCORE;
    const item = score[stepIndex % score.length];
    stepIndex = (stepIndex + 1) % score.length;

    const isBirthday = currentMode === 'birthday';
    playPianoNote(
      item.mel,
      Math.max(1.25, item.dur * 2.1),
      isBirthday ? 0.095 : 0.068,
      0,
      isBirthday
    );

    if (Array.isArray(item.acc)) {
      item.acc.forEach((chordFreq, idx) => {
        playPianoNote(chordFreq, Math.max(1.6, item.dur * 2.5), isBirthday ? 0.048 : 0.038, idx * 0.02, false);
      });
    }

    schedulerTimer = setTimeout(scheduleNextStep, Math.round(item.dur * 1000));
  }

  // --------------------------------------------------------------------------
  // 3. Realistic Synchronized Fireworks Sound Effects (Rocket Whoosh + Boom + Crackle)
  // --------------------------------------------------------------------------
  let noiseBuffer = null;
  function getNoiseBuffer(ctx) {
    if (noiseBuffer) return noiseBuffer;
    const len = ctx.sampleRate * 1.5;
    noiseBuffer = ctx.createBuffer(1, len, ctx.sampleRate);
    const d = noiseBuffer.getChannelData(0);
    for (let i = 0; i < len; i++) {
      d[i] = Math.random() * 2 - 1;
    }
    return noiseBuffer;
  }

  function playFireworkLaunch() {
    if (isMuted) return;
    const ctx = ensureCtx();
    if (!ctx || ctx.state !== 'running') return;

    const now = ctx.currentTime;
    // Soft ascending rocket whoosh
    const src = ctx.createBufferSource();
    src.buffer = getNoiseBuffer(ctx);

    const bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.Q.value = 4.5;
    bp.frequency.setValueAtTime(380, now);
    bp.frequency.exponentialRampToValueAtTime(1950, now + 0.42);

    const g = ctx.createGain();
    g.gain.setValueAtTime(0.001, now);
    g.gain.linearRampToValueAtTime(0.038, now + 0.08);
    g.gain.exponentialRampToValueAtTime(0.0005, now + 0.45);

    src.connect(bp);
    bp.connect(g);
    g.connect(masterGain);

    src.start(now);
    src.stop(now + 0.46);
  }

  function playFireworkBurst() {
    if (isMuted) return;
    const ctx = ensureCtx();
    if (!ctx || ctx.state !== 'running') return;

    const now = ctx.currentTime;

    // 1. Warm aerial firework thump / pop
    const thump = ctx.createOscillator();
    const thumpGain = ctx.createGain();
    thump.type = 'sine';
    thump.frequency.setValueAtTime(145 + Math.random() * 35, now);
    thump.frequency.exponentialRampToValueAtTime(36, now + 0.34);

    thumpGain.gain.setValueAtTime(0.16, now);
    thumpGain.gain.exponentialRampToValueAtTime(0.0005, now + 0.38);

    thump.connect(thumpGain);
    thumpGain.connect(masterGain);
    thump.start(now);
    thump.stop(now + 0.4);

    // 2. Burst shell air expansion
    const burstNoise = ctx.createBufferSource();
    burstNoise.buffer = getNoiseBuffer(ctx);
    const lp = ctx.createBiquadFilter();
    lp.type = 'lowpass';
    lp.frequency.setValueAtTime(1400, now);
    lp.frequency.exponentialRampToValueAtTime(180, now + 0.55);

    const ng = ctx.createGain();
    ng.gain.setValueAtTime(0.12, now);
    ng.gain.exponentialRampToValueAtTime(0.0005, now + 0.58);

    burstNoise.connect(lp);
    lp.connect(ng);
    ng.connect(masterGain);
    if (reverbNode) ng.connect(reverbNode);
    burstNoise.start(now);
    burstNoise.stop(now + 0.6);

    // 3. Shimmering golden crackle sparkles (4-6 tiny high-frequency crackle pops)
    const crackles = 5;
    for (let c = 0; c < crackles; c++) {
      const delay = 0.14 + Math.random() * 0.45;
      const t = now + delay;
      const crSrc = ctx.createBufferSource();
      crSrc.buffer = getNoiseBuffer(ctx);

      const hp = ctx.createBiquadFilter();
      hp.type = 'bandpass';
      hp.Q.value = 3.0;
      hp.frequency.setValueAtTime(2600 + Math.random() * 2800, t);

      const cg = ctx.createGain();
      cg.gain.setValueAtTime(0.055, t);
      cg.gain.exponentialRampToValueAtTime(0.0005, t + 0.065);

      crSrc.connect(hp);
      hp.connect(cg);
      cg.connect(masterGain);
      crSrc.start(t);
      crSrc.stop(t + 0.075);
    }
  }

  function playSparkleChord() {
    [N.C5, N.E5, N.G5, 1046.5].forEach((f, idx) => {
      playPianoNote(f, 1.15, 0.05, idx * 0.065, true);
    });
  }

  function syncMusicButtons() {
    const active = isPlaying && !isMuted;
    document.querySelectorAll('[data-toggle-music]').forEach((btn) => {
      btn.classList.toggle('music-paused', !active);
      const lbl = btn.querySelector('[data-music-label]');
      if (lbl) {
        if (!active) {
          lbl.textContent = 'Music Off';
        } else {
          lbl.textContent = currentMode === 'birthday' ? '🎂 Birthday Song' : '🎹 Piano On';
        }
      }
    });
  }

  function startRomanticPiano() {
    if (isMuted) {
      syncMusicButtons();
      return;
    }
    ensureCtx();
    if (!isPlaying || currentMode !== 'romantic') {
      currentMode = 'romantic';
      isPlaying = true;
      stepIndex = 0;
      scheduleNextStep();
    }
    syncMusicButtons();
  }

  function startBirthdayMusic() {
    isMuted = false;
    try {
      sessionStorage.setItem('febeena_music_muted', '0');
    } catch (e) {}
    const ctx = ensureCtx();
    if (ctx && masterGain) {
      masterGain.gain.setValueAtTime(0.9, ctx.currentTime);
    }
    currentMode = 'birthday';
    isPlaying = true;
    stepIndex = 0;
    scheduleNextStep();
    syncMusicButtons();
  }

  function toggleMusic() {
    const active = isPlaying && !isMuted;
    const uploadedAudio = document.getElementById('bg-audio-element');

    if (active) {
      isMuted = true;
      isPlaying = false;
      clearScheduler();
      if (uploadedAudio) uploadedAudio.pause();
      if (audioCtx && masterGain) {
        masterGain.gain.setValueAtTime(0.0001, audioCtx.currentTime);
      }
      try {
        sessionStorage.setItem('febeena_music_muted', '1');
      } catch (e) {}
      syncMusicButtons();
      return false;
    }

    isMuted = false;
    try {
      sessionStorage.setItem('febeena_music_muted', '0');
    } catch (e) {}
    const ctx = ensureCtx();
    if (ctx && masterGain) {
      masterGain.gain.setValueAtTime(0.85, ctx.currentTime);
    }
    isPlaying = true;
    scheduleNextStep();
    syncMusicButtons();
    return true;
  }

  // Auto-start romantic piano when opening the site (and seamlessly resume on first user interaction if browser suspended AudioContext)
  function setupAutoStart() {
    syncMusicButtons();

    if (!isMuted) {
      startRomanticPiano();
    }

    const unlockGesture = () => {
      if (isMuted) return;
      const ctx = ensureCtx();
      if (ctx && ctx.state === 'suspended') {
        ctx.resume().then(() => {
          if (!isPlaying) {
            startRomanticPiano();
          }
        }).catch(() => {});
      } else if (!isPlaying) {
        startRomanticPiano();
      }
    };

    ['pointerdown', 'touchstart', 'keydown', 'click'].forEach((evt) => {
      document.addEventListener(evt, unlockGesture, { passive: true });
    });

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-toggle-music]');
      if (btn) {
        e.preventDefault();
        toggleMusic();
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupAutoStart);
  } else {
    setupAutoStart();
  }

  window.FebeenaAudio = {
    startRomanticPiano,
    startBirthdayMusic,
    toggleMusic,
    playPianoNote,
    playSparkleChord,
    playFireworkLaunch,
    playFireworkBurst,
    isPlaying: () => isPlaying && !isMuted,
    getMode: () => currentMode,
  };
})();
