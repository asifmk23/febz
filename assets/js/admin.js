/**
 * Admin Studio Controller for "A Little World Made for Febeena ❤️"
 * Handles dynamic settings updates, file uploads (photos/WebP, videos, voice notes, music),
 * CRUD lists for Memories, Love Notes, Quiz Questions, Open-When Envelopes, and Security.
 */
(function () {
  'use strict';

  const STATE = window.FEBEENA_ADMIN || {};
  const CSRF = STATE.csrfToken || '';

  let memories = Array.isArray(STATE.memories) ? STATE.memories : [];
  let loveNotes = Array.isArray(STATE.loveNotes) ? STATE.loveNotes : [];
  let quizQuestions = Array.isArray(STATE.quizQuestions) ? STATE.quizQuestions : [];
  let envelopes = Array.isArray(STATE.envelopes) ? STATE.envelopes : [];
  let capturedSelfies = Array.isArray(STATE.capturedSelfies) ? STATE.capturedSelfies : [];

  const toastEl = document.getElementById('admin-toast');
  let toastTimer = null;

  function showToast(msg, isError = false) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.className = `fixed bottom-5 right-5 z-50 px-5 py-3.5 rounded-2xl text-sm font-medium shadow-2xl border ${
      isError
        ? 'bg-rose-900 text-rose-100 border-rose-300/40'
        : 'bg-burgundy text-cream border-champagne/50'
    }`;
    toastEl.classList.remove('hidden');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.add('hidden'), 3600);
  }

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = str ?? '';
    return d.innerHTML;
  }

  async function apiAdmin(payload) {
    const resp = await fetch('../api/admin.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': CSRF
      },
      body: JSON.stringify({ ...payload, csrf_token: CSRF })
    });
    const res = await resp.json();
    if (!resp.ok || !res.ok) {
      throw new Error(res.error || 'Request failed');
    }
    return res;
  }

  async function uploadMediaFile(file, category = 'auto') {
    const fd = new FormData();
    fd.append('file', file);
    fd.append('category', category);
    fd.append('csrf_token', CSRF);

    showToast('Uploading file securely...');
    const resp = await fetch('../api/upload.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': CSRF },
      body: fd
    });
    const res = await resp.json();
    if (!resp.ok || !res.ok) {
      throw new Error(res.error || 'Upload failed');
    }
    showToast('Upload complete! ✨');
    return res;
  }

  // --------------------------------------------------------------------------
  // 1. Sidebar Tab Switching
  // --------------------------------------------------------------------------
  document.querySelectorAll('[data-admin-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-admin-tab');
      document.querySelectorAll('[data-admin-tab]').forEach((b) => {
        const active = b === btn;
        b.className = active
          ? 'admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-semibold bg-burgundy text-cream transition'
          : 'admin-tab-btn w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-burgundy hover:bg-blush/40 transition';
      });
      document.querySelectorAll('.admin-panel').forEach((panel) => {
        panel.classList.toggle('hidden', panel.id !== targetId);
      });
    });
  });

  // --------------------------------------------------------------------------
  // 2. Settings Forms (Overview, Letter, Messages, Special Place & Music)
  // --------------------------------------------------------------------------
  document.querySelectorAll('.settings-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const settingsObj = {};
      new FormData(form).forEach((val, key) => {
        settingsObj[key] = val;
      });
      form.querySelectorAll('[data-boolean-setting]').forEach((chk) => {
        settingsObj[chk.getAttribute('data-boolean-setting')] = chk.checked ? '1' : '0';
      });

      try {
        const res = await apiAdmin({ action: 'save_settings', settings: settingsObj });
        showToast(res.message || 'Saved!');
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });

  // Reset Preview Boxes button
  document.getElementById('reset-preview-btn')?.addEventListener('click', async () => {
    try {
      const res = await apiAdmin({ action: 'reset_preview_progress' });
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // Direct file uploaders in Settings tabs
  document.getElementById('s01-audio-file')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'audio');
      document.getElementById('s01-audio-input').value = up.path;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('special-place-file')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'special_place');
      const finalPath = up.webp_path || up.path;
      document.getElementById('special-place-input').value = finalPath;
      document.getElementById('special-place-preview').src = '../' + finalPath;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('partner-selfie-file')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'photo');
      const finalPath = up.webp_path || up.path;
      document.getElementById('partner-selfie-input').value = finalPath;
      document.getElementById('partner-selfie-preview').src = '../' + finalPath;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('real-cake-file')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'photo');
      const finalPath = up.webp_path || up.path;
      document.getElementById('real-cake-input').value = finalPath;
      document.getElementById('real-cake-preview').src = '../' + finalPath;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('real-hamper-file')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'photo');
      const finalPath = up.webp_path || up.path;
      document.getElementById('real-hamper-input').value = finalPath;
      document.getElementById('real-hamper-preview').src = '../' + finalPath;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('bg-music-file')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'music');
      document.getElementById('bg-music-input').value = up.path;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // --------------------------------------------------------------------------
  // 3. Memories CRUD (Photos, Video Memories, Voice Notes)
  // --------------------------------------------------------------------------
  const memForm = document.getElementById('memory-editor-form');
  const memList = document.getElementById('memories-admin-list');

  function renderMemoriesList() {
    if (!memList) return;
    if (!memories.length) {
      memList.innerHTML = '<p class="text-sm italic text-burgundy/60 col-span-2">No memories yet—click "+ Add Photo / Video Memory" above.</p>';
      return;
    }
    memList.innerHTML = memories.map((m) => `
      <div class="rounded-2xl border border-rosegold/25 bg-cream/40 overflow-hidden flex flex-col justify-between">
        <div class="relative h-44 bg-blush/30">
          ${m.media_type === 'video'
            ? `<video src="../${esc(m.file_path)}" class="w-full h-full object-cover" muted preload="metadata"></video>
               <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-black/65 text-white text-[10px]">VIDEO</span>`
            : `<img src="../${esc(m.webp_path || m.file_path)}" alt="${esc(m.title)}" class="w-full h-full object-cover">`
          }
          <span class="absolute bottom-2 left-2 px-2.5 py-0.5 rounded-full bg-white/90 text-[10px] font-semibold text-burgundy">
            #${Number(m.sort_order || 0)}
          </span>
        </div>
        <div class="p-4 space-y-1.5">
          <p class="text-[10px] uppercase tracking-wider text-rosegold">${esc(m.memory_date || 'Undated')}</p>
          <h4 class="font-editorial text-xl font-bold text-burgundy">${esc(m.title)}</h4>
          <p class="text-xs text-burgundy/75 line-clamp-2">${esc(m.caption || '')}</p>
          <div class="pt-3 flex items-center justify-between text-xs">
            <span class="text-rosegold">
              ${Number(m.show_in_gallery) ? '📸 Gallery ' : ''}
              ${Number(m.show_in_timeline) ? '🎞️ Timeline ' : ''}
              ${m.audio_path ? '🎙️ Audio' : ''}
            </span>
            <div class="flex gap-2">
              <button type="button" data-edit-mem="${m.id}" class="px-3 py-1 rounded-lg bg-blush/65 font-semibold text-burgundy">Edit</button>
              <button type="button" data-del-mem="${m.id}" class="px-3 py-1 rounded-lg bg-rose-100 text-rose-800">Delete</button>
            </div>
          </div>
        </div>
      </div>
    `).join('');

    memList.querySelectorAll('[data-edit-mem]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const item = memories.find((x) => Number(x.id) === Number(btn.getAttribute('data-edit-mem')));
        if (!item) return;
        document.getElementById('mem-id').value = item.id;
        document.getElementById('mem-title').value = item.title || '';
        document.getElementById('mem-date').value = item.memory_date || '';
        document.getElementById('mem-caption').value = item.caption || '';
        document.getElementById('mem-media-type').value = item.media_type || 'photo';
        document.getElementById('mem-file-path').value = item.file_path || '';
        document.getElementById('mem-webp-path').value = item.webp_path || '';
        document.getElementById('mem-audio-path').value = item.audio_path || '';
        document.getElementById('mem-show-gallery').checked = Boolean(Number(item.show_in_gallery));
        document.getElementById('mem-show-timeline').checked = Boolean(Number(item.show_in_timeline));
        document.getElementById('mem-sort-order').value = item.sort_order || 1;
        document.getElementById('mem-form-heading').textContent = 'Edit Memory';
        memForm.classList.remove('hidden');
        memForm.scrollIntoView({ behavior: 'smooth' });
      });
    });

    memList.querySelectorAll('[data-del-mem]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        if (!confirm('Remove this memory from Febeena’s gallery?')) return;
        const id = Number(btn.getAttribute('data-del-mem'));
        try {
          await apiAdmin({ action: 'delete_memory', id });
          memories = memories.filter((x) => Number(x.id) !== id);
          renderMemoriesList();
          showToast('Memory removed.');
        } catch (err) {
          showToast(err.message, true);
        }
      });
    });
  }

  document.getElementById('new-memory-btn')?.addEventListener('click', () => {
    memForm.reset();
    document.getElementById('mem-id').value = '0';
    document.getElementById('mem-media-type').value = 'photo';
    document.getElementById('mem-webp-path').value = '';
    document.getElementById('mem-file-path').value = '';
    document.getElementById('mem-audio-path').value = '';
    document.getElementById('mem-sort-order').value = memories.length + 1;
    document.getElementById('mem-form-heading').textContent = 'Add New Memory';
    memForm.classList.remove('hidden');
  });

  document.getElementById('cancel-memory-btn')?.addEventListener('click', () => memForm.classList.add('hidden'));
  document.getElementById('clear-mem-audio')?.addEventListener('click', () => {
    document.getElementById('mem-audio-path').value = '';
  });

  document.getElementById('mem-file-upload')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'auto');
      document.getElementById('mem-file-path').value = up.path;
      document.getElementById('mem-webp-path').value = up.webp_path || '';
      document.getElementById('mem-media-type').value = up.media_type === 'video' ? 'video' : 'photo';
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('mem-audio-upload')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'audio');
      document.getElementById('mem-audio-path').value = up.path;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  memForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      action: 'save_memory',
      id: Number(document.getElementById('mem-id').value),
      title: document.getElementById('mem-title').value.trim(),
      memory_date: document.getElementById('mem-date').value.trim(),
      caption: document.getElementById('mem-caption').value.trim(),
      media_type: document.getElementById('mem-media-type').value,
      file_path: document.getElementById('mem-file-path').value.trim(),
      webp_path: document.getElementById('mem-webp-path').value.trim(),
      audio_path: document.getElementById('mem-audio-path').value.trim(),
      show_in_gallery: document.getElementById('mem-show-gallery').checked ? 1 : 0,
      show_in_timeline: document.getElementById('mem-show-timeline').checked ? 1 : 0,
      sort_order: Number(document.getElementById('mem-sort-order').value || 0),
    };
    try {
      const res = await apiAdmin(payload);
      payload.id = res.id;
      const existingIdx = memories.findIndex((x) => Number(x.id) === Number(res.id));
      if (existingIdx >= 0) memories[existingIdx] = payload;
      else memories.push(payload);
      memories.sort((a, b) => Number(a.sort_order) - Number(b.sort_order));
      renderMemoriesList();
      memForm.classList.add('hidden');
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // --------------------------------------------------------------------------
  // 4. Love Notes CRUD (Surprise 03)
  // --------------------------------------------------------------------------
  const lnForm = document.getElementById('lovenote-editor-form');
  const lnList = document.getElementById('lovenotes-admin-list');

  function renderLoveNotes() {
    if (!lnList) return;
    lnList.innerHTML = loveNotes.map((n) => `
      <div class="p-4 rounded-2xl bg-cream/60 border border-rosegold/25 flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between mb-1">
            <span class="text-xl">${esc(n.icon || '❤️')}</span>
            <span class="text-[10px] uppercase text-rosegold">Order #${Number(n.sort_order || 0)}</span>
          </div>
          <h4 class="font-editorial text-xl font-bold text-burgundy">${esc(n.title)}</h4>
          <p class="text-xs text-burgundy/80 mt-1">${esc(n.message)}</p>
        </div>
        <div class="flex justify-end gap-2 text-xs">
          <button type="button" data-edit-ln="${n.id}" class="px-3 py-1 rounded-lg bg-blush/65 font-semibold">Edit</button>
          <button type="button" data-del-ln="${n.id}" class="px-3 py-1 rounded-lg bg-rose-100 text-rose-800">Delete</button>
        </div>
      </div>
    `).join('');

    lnList.querySelectorAll('[data-edit-ln]').forEach((b) => {
      b.addEventListener('click', () => {
        const item = loveNotes.find((x) => Number(x.id) === Number(b.getAttribute('data-edit-ln')));
        if (!item) return;
        document.getElementById('ln-id').value = item.id;
        document.getElementById('ln-title').value = item.title;
        document.getElementById('ln-icon').value = item.icon || '❤️';
        document.getElementById('ln-order').value = item.sort_order || 1;
        document.getElementById('ln-message').value = item.message;
        lnForm.classList.remove('hidden');
      });
    });

    lnList.querySelectorAll('[data-del-ln]').forEach((b) => {
      b.addEventListener('click', async () => {
        if (!confirm('Delete this love note card?')) return;
        const id = Number(b.getAttribute('data-del-ln'));
        try {
          await apiAdmin({ action: 'delete_love_note', id });
          loveNotes = loveNotes.filter((x) => Number(x.id) !== id);
          renderLoveNotes();
          showToast('Deleted love note.');
        } catch (err) {
          showToast(err.message, true);
        }
      });
    });
  }

  document.getElementById('new-lovenote-btn')?.addEventListener('click', () => {
    lnForm.reset();
    document.getElementById('ln-id').value = '0';
    document.getElementById('ln-icon').value = '❤️';
    document.getElementById('ln-order').value = loveNotes.length + 1;
    lnForm.classList.remove('hidden');
  });
  document.getElementById('cancel-lovenote-btn')?.addEventListener('click', () => lnForm.classList.add('hidden'));

  lnForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      action: 'save_love_note',
      id: Number(document.getElementById('ln-id').value),
      title: document.getElementById('ln-title').value.trim(),
      icon: document.getElementById('ln-icon').value.trim() || '❤️',
      sort_order: Number(document.getElementById('ln-order').value || 0),
      message: document.getElementById('ln-message').value.trim(),
    };
    try {
      const res = await apiAdmin(payload);
      payload.id = res.id;
      const idx = loveNotes.findIndex((x) => Number(x.id) === Number(res.id));
      if (idx >= 0) loveNotes[idx] = payload;
      else loveNotes.push(payload);
      renderLoveNotes();
      lnForm.classList.add('hidden');
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // --------------------------------------------------------------------------
  // 5. Quiz Questions CRUD (Surprise 04)
  // --------------------------------------------------------------------------
  const qzForm = document.getElementById('quiz-editor-form');
  const qzList = document.getElementById('quiz-admin-list');

  function renderQuizList() {
    if (!qzList) return;
    qzList.innerHTML = quizQuestions.map((q, i) => `
      <div class="p-4 rounded-2xl bg-cream/60 border border-rosegold/25 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <span class="text-[10px] uppercase tracking-wider text-rosegold">Question #${i + 1} • Correct: ${esc(q.correct_option)}</span>
          <h4 class="font-editorial text-xl font-bold text-burgundy">${esc(q.question)}</h4>
          <p class="text-xs text-burgundy/70 mt-0.5">A: ${esc(q.option_a)} | B: ${esc(q.option_b)} ${q.option_c ? '| C: ' + esc(q.option_c) : ''} ${q.option_d ? '| D: ' + esc(q.option_d) : ''}</p>
        </div>
        <div class="flex gap-2 text-xs shrink-0">
          <button type="button" data-edit-qz="${q.id}" class="px-3 py-1.5 rounded-lg bg-blush/65 font-semibold">Edit</button>
          <button type="button" data-del-qz="${q.id}" class="px-3 py-1.5 rounded-lg bg-rose-100 text-rose-800">Delete</button>
        </div>
      </div>
    `).join('');

    qzList.querySelectorAll('[data-edit-qz]').forEach((b) => {
      b.addEventListener('click', () => {
        const q = quizQuestions.find((x) => Number(x.id) === Number(b.getAttribute('data-edit-qz')));
        if (!q) return;
        document.getElementById('qz-id').value = q.id;
        document.getElementById('qz-question').value = q.question;
        document.getElementById('qz-a').value = q.option_a;
        document.getElementById('qz-b').value = q.option_b;
        document.getElementById('qz-c').value = q.option_c || '';
        document.getElementById('qz-d').value = q.option_d || '';
        document.getElementById('qz-correct').value = q.correct_option || 'A';
        document.getElementById('qz-order').value = q.sort_order || 1;
        document.getElementById('qz-right-msg').value = q.playful_response || '';
        document.getElementById('qz-wrong-msg').value = q.wrong_response || '';
        qzForm.classList.remove('hidden');
      });
    });

    qzList.querySelectorAll('[data-del-qz]').forEach((b) => {
      b.addEventListener('click', async () => {
        if (!confirm('Delete this quiz question?')) return;
        const id = Number(b.getAttribute('data-del-qz'));
        try {
          await apiAdmin({ action: 'delete_quiz_question', id });
          quizQuestions = quizQuestions.filter((x) => Number(x.id) !== id);
          renderQuizList();
          showToast('Quiz question deleted.');
        } catch (err) {
          showToast(err.message, true);
        }
      });
    });
  }

  document.getElementById('new-quiz-btn')?.addEventListener('click', () => {
    qzForm.reset();
    document.getElementById('qz-id').value = '0';
    document.getElementById('qz-order').value = quizQuestions.length + 1;
    qzForm.classList.remove('hidden');
  });
  document.getElementById('cancel-quiz-btn')?.addEventListener('click', () => qzForm.classList.add('hidden'));

  qzForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      action: 'save_quiz_question',
      id: Number(document.getElementById('qz-id').value),
      question: document.getElementById('qz-question').value.trim(),
      option_a: document.getElementById('qz-a').value.trim(),
      option_b: document.getElementById('qz-b').value.trim(),
      option_c: document.getElementById('qz-c').value.trim(),
      option_d: document.getElementById('qz-d').value.trim(),
      correct_option: document.getElementById('qz-correct').value,
      sort_order: Number(document.getElementById('qz-order').value || 1),
      playful_response: document.getElementById('qz-right-msg').value.trim(),
      wrong_response: document.getElementById('qz-wrong-msg').value.trim(),
    };
    try {
      const res = await apiAdmin(payload);
      payload.id = res.id;
      const idx = quizQuestions.findIndex((x) => Number(x.id) === Number(res.id));
      if (idx >= 0) quizQuestions[idx] = payload;
      else quizQuestions.push(payload);
      renderQuizList();
      qzForm.classList.add('hidden');
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // --------------------------------------------------------------------------
  // 6. Open-When Virtual Envelopes CRUD (Surprise 05)
  // --------------------------------------------------------------------------
  const envForm = document.getElementById('envelope-editor-form');
  const envList = document.getElementById('envelopes-admin-list');

  function renderEnvelopesList() {
    if (!envList) return;
    envList.innerHTML = envelopes.map((env) => `
      <div class="p-4 rounded-2xl bg-cream/60 border border-rosegold/25 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
          <span class="w-10 h-10 rounded-xl flex items-center justify-center text-lg text-white shrink-0" style="background:${esc(env.accent_color || '#C58A91')}">${esc(env.icon || '💌')}</span>
          <div>
            <h4 class="font-editorial text-xl font-bold text-burgundy">${esc(env.label)}</h4>
            <p class="text-xs text-burgundy/75 line-clamp-2">${esc(env.message)}</p>
          </div>
        </div>
        <div class="flex gap-2 text-xs shrink-0">
          <button type="button" data-edit-env="${env.id}" class="px-3 py-1.5 rounded-lg bg-blush/65 font-semibold">Edit</button>
          <button type="button" data-del-env="${env.id}" class="px-3 py-1.5 rounded-lg bg-rose-100 text-rose-800">Delete</button>
        </div>
      </div>
    `).join('');

    envList.querySelectorAll('[data-edit-env]').forEach((b) => {
      b.addEventListener('click', () => {
        const env = envelopes.find((x) => Number(x.id) === Number(b.getAttribute('data-edit-env')));
        if (!env) return;
        document.getElementById('env-id').value = env.id;
        document.getElementById('env-label').value = env.label;
        document.getElementById('env-mood').value = env.mood_tag || '';
        document.getElementById('env-icon').value = env.icon || '💌';
        document.getElementById('env-color').value = env.accent_color || '#C58A91';
        document.getElementById('env-message').value = env.message;
        document.getElementById('env-audio-path').value = env.audio_path || '';
        document.getElementById('env-order').value = env.sort_order || 1;
        envForm.classList.remove('hidden');
      });
    });

    envList.querySelectorAll('[data-del-env]').forEach((b) => {
      b.addEventListener('click', async () => {
        if (!confirm('Delete this Open-When envelope?')) return;
        const id = Number(b.getAttribute('data-del-env'));
        try {
          await apiAdmin({ action: 'delete_envelope', id });
          envelopes = envelopes.filter((x) => Number(x.id) !== id);
          renderEnvelopesList();
          showToast('Envelope deleted.');
        } catch (err) {
          showToast(err.message, true);
        }
      });
    });
  }

  document.getElementById('new-envelope-btn')?.addEventListener('click', () => {
    envForm.reset();
    document.getElementById('env-id').value = '0';
    document.getElementById('env-audio-path').value = '';
    document.getElementById('env-order').value = envelopes.length + 1;
    envForm.classList.remove('hidden');
  });
  document.getElementById('cancel-envelope-btn')?.addEventListener('click', () => envForm.classList.add('hidden'));

  document.getElementById('env-audio-file')?.addEventListener('change', async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    try {
      const up = await uploadMediaFile(f, 'audio');
      document.getElementById('env-audio-path').value = up.path;
    } catch (err) {
      showToast(err.message, true);
    }
  });

  envForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      action: 'save_envelope',
      id: Number(document.getElementById('env-id').value),
      label: document.getElementById('env-label').value.trim(),
      mood_tag: document.getElementById('env-mood').value.trim(),
      icon: document.getElementById('env-icon').value.trim() || '💌',
      accent_color: document.getElementById('env-color').value,
      message: document.getElementById('env-message').value.trim(),
      audio_path: document.getElementById('env-audio-path').value.trim(),
      sort_order: Number(document.getElementById('env-order').value || 1),
    };
    try {
      const res = await apiAdmin(payload);
      payload.id = res.id;
      const idx = envelopes.findIndex((x) => Number(x.id) === Number(res.id));
      if (idx >= 0) envelopes[idx] = payload;
      else envelopes.push(payload);
      renderEnvelopesList();
      envForm.classList.add('hidden');
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // --------------------------------------------------------------------------
  // 7. Security Forms (Secret Access Key & Admin Password)
  // --------------------------------------------------------------------------
  document.getElementById('secret-key-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const newKey = document.getElementById('new-secret-key').value.trim();
    try {
      const res = await apiAdmin({ action: 'change_secret_key', new_secret_key: newKey });
      document.getElementById('new-secret-key').value = '';
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('admin-creds-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const res = await apiAdmin({
        action: 'change_admin_credentials',
        current_password: document.getElementById('curr-admin-pass').value,
        new_username: document.getElementById('new-admin-user').value.trim(),
        new_password: document.getElementById('new-admin-pass').value,
      });
      document.getElementById('curr-admin-pass').value = '';
      document.getElementById('new-admin-pass').value = '';
      showToast(res.message);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // --------------------------------------------------------------------------
  // 8. Captured Selfies Archive (View & Download Every Single Attempt / Retry)
  // --------------------------------------------------------------------------
  const selfiesListEl = document.getElementById('captured-selfies-admin-list');

  function renderCapturedSelfies() {
    if (!selfiesListEl) return;
    if (!capturedSelfies.length) {
      selfiesListEl.innerHTML = '<p class="text-sm italic text-burgundy/60 col-span-2">No birthday selfies captured yet—every selfie and retry Febeena snaps will appear right here!</p>';
      return;
    }

    selfiesListEl.innerHTML = capturedSelfies.map((s, idx) => `
      <div class="rounded-2xl border ${idx === 0 ? 'border-burgundy ring-2 ring-champagne/60' : 'border-rosegold/25'} bg-cream/50 overflow-hidden flex flex-col justify-between">
        <div class="relative bg-blush/20 p-2">
          <img src="../${esc(s.file_path)}" alt="Captured Selfie #${s.id}" class="w-full h-auto rounded-xl shadow-sm">
          ${idx === 0
            ? '<span class="absolute top-4 left-4 px-3 py-1 rounded-full bg-burgundy text-champagne text-[10px] font-bold uppercase tracking-wider shadow">★ Latest Shown on Site</span>'
            : `<span class="absolute top-4 left-4 px-2.5 py-1 rounded-full bg-white/90 text-burgundy text-[10px] font-semibold shadow">Attempt #${capturedSelfies.length - idx}</span>`
          }
        </div>
        <div class="p-4 flex items-center justify-between gap-2 text-xs">
          <span class="text-rosegold font-medium">${esc(s.created_at || '')}</span>
          <div class="flex items-center gap-2">
            <a href="../${esc(s.file_path)}" download class="px-3 py-1.5 rounded-lg bg-burgundy text-cream font-semibold">Download</a>
            <button type="button" data-del-selfie="${s.id}" class="px-3 py-1.5 rounded-lg bg-rose-100 text-rose-800">Remove</button>
          </div>
        </div>
      </div>
    `).join('');

    selfiesListEl.querySelectorAll('[data-del-selfie]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        if (!confirm('Remove this selfie from the archive? (The next most recent selfie will become the latest shown on site.)')) return;
        const id = Number(btn.getAttribute('data-del-selfie'));
        try {
          await apiAdmin({ action: 'delete_captured_selfie', id });
          capturedSelfies = capturedSelfies.filter((x) => Number(x.id) !== id);
          renderCapturedSelfies();
          showToast('Selfie removed.');
        } catch (err) {
          showToast(err.message, true);
        }
      });
    });
  }

  // Render initial admin lists
  renderMemoriesList();
  renderLoveNotes();
  renderQuizList();
  renderEnvelopesList();
  renderCapturedSelfies();
})();
