/* BDRIS Tools — "Muse-কে পাঠান" client (2026-12-12).
   Shared by the birth form and the drafts page. Creating a link
   creates a NEW server draft; Muse posts data + the three attachment
   files through the link; this client polls the draft status and
   hands the result to the page callback. The modal markup comes
   from md_modal_html() (src/claude_draft.php) and reuses the phone
   relay modal's language/classes. */
(function () {
  'use strict';
  var BN = '০১২৩৪৫৬৭৮৯';
  function bn(v) { return String(v).replace(/\d/g, function (d) { return BN.charAt(Number(d)); }); }
  function fmtLeft(ms) {
    if (ms < 0) ms = 0;
    var s = Math.ceil(ms / 1000), m = Math.floor(s / 60), r = s % 60;
    return bn(m) + ':' + bn((r < 10 ? '0' : '') + r);
  }

  var cfg = null;
  var modal, qrEl, countEl, statusEl, linkRow, linkText, copyBtn, cancelBtn, closeBtn, xBtn;
  var draftId = 0, url = '', deadline = 0;
  var pollTimer = 0, countTimer = 0, busy = false, creating = false, lastFocus = null;
  var receivedOnce = false;

  function toast(msg, isErr) { if (cfg && cfg.toast) cfg.toast(msg, !!isErr); }

  /* Token comes from the shared BdCsrf store at call time — never
     a page-load copy. Autosave/polling rotate the single-use
     token, so a frozen copy dies after two rotations and the
     button reported "নিরাপত্তা টোকেন মেলেনি". BdCsrf.post also
     retries a CSRF failure once with a fresh token, silently. */
  function api(action, data) {
    if (window.BdCsrf) return window.BdCsrf.post(action, data);
    var fd = new FormData();
    fd.set('csrf_token', cfg.csrf);
    Object.keys(data || {}).forEach(function (k) { fd.set(k, data[k]); });
    return fetch('drafts.php?action=' + encodeURIComponent(action), {
      method: 'POST', headers: { 'Accept': 'application/json' }, body: fd
    }).then(function (r) {
      return r.json().catch(function () { throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি'); });
    });
  }

  function setStatus(msg, kind) {
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.classList.remove('relay-ok', 'relay-expired');
    if (kind) statusEl.classList.add(kind);
  }
  function setBusy(btn, on) {
    if (!btn) return;
    btn.disabled = !!on;
    btn.classList.toggle('btn-busy', !!on);
    if (on) btn.setAttribute('aria-busy', 'true'); else btn.removeAttribute('aria-busy');
  }
  function stopTimers() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = 0; }
    if (countTimer) { clearInterval(countTimer); countTimer = 0; }
  }
  function openModal() {
    lastFocus = document.activeElement;
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    if (copyBtn) setTimeout(function () { try { copyBtn.focus(); } catch (e) {} }, 60);
  }
  function closeModal() {
    /* UX-002: closing the modal must not stop listening — Muse may
       still send while the owner works in the form. Polling runs
       until the link expires or is cancelled; only the countdown
       display stops. */
    if (countTimer) { clearInterval(countTimer); countTimer = 0; }
    modal.classList.add('hidden');
    document.body.style.overflow = '';
    if (lastFocus && lastFocus.focus && document.contains(lastFocus)) lastFocus.focus();
  }
  function tickCount() {
    if (countEl) countEl.textContent = fmtLeft(deadline - Date.now());
    if (Date.now() > deadline) expire();
  }
  function expire() {
    stopTimers();
    if (countEl) countEl.textContent = '০:০০';
    var wrap = countEl ? countEl.closest('.relay-count') : null;
    if (wrap) wrap.classList.add('relay-expired');
    setStatus(receivedOnce
      ? 'লিংকের মেয়াদ শেষ — যা এসেছে তা খসড়ায় আছে'
      : 'লিংকের মেয়াদ শেষ হয়েছে — কিছু না এলে খালি খসড়াটি নিজে থেকে মুছে যাবে', 'relay-expired');
    if (cfg && cfg.onExpire) cfg.onExpire(draftId);
  }

  function poll() {
    if (!draftId || busy) return;
    busy = true;
    api('claude_status', { draft_id: String(draftId) }).then(function (j) {
      busy = false;
      if (!j || !j.ok) return;
      if (cfg && cfg.onCount && typeof j.count === 'number') cfg.onCount(j.count, j.limit);
      var hasData = !!j.data_received_at;
      var pending = Number(j.pending_files || 0);
      if (hasData || pending > 0) {
        var first = !receivedOnce;
        receivedOnce = true;
        setStatus('Muse থেকে তথ্য এসেছে' + (pending > 0 ? ' — ' + bn(pending) + 'টি ছবি নিশ্চিতের অপেক্ষায়' : ''), 'relay-ok');
        if (cfg && cfg.onReceived) cfg.onReceived(j, first);
      }
      if (j.link_status === 'expired' || j.link_status === 'cancelled') {
        stopTimers();
        if (!receivedOnce) setStatus('লিংকটি আর চালু নেই — নতুন লিংক তৈরি করুন', 'relay-expired');
      }
      if (Date.now() > deadline && pollTimer) { clearInterval(pollTimer); pollTimer = 0; }
    }).catch(function () { busy = false; });
  }

  var NOTE_BIRTH = 'নতুন খসড়া তৈরি হয়েছে। এই লিংকটি Muse-কে WhatsApp-এ পাঠান — ছবি আগে পাঠানো থাকলে Muse তথ্য ও তিনটি ছবি এই খসড়ায় পাঠিয়ে দেবে। সংযুক্তি হবে আবেদনকারীর কাগজ (চিকিৎসক কর্তৃক ধরনে), পিতা ও মাতার ছবি।';
  var NOTE_CORRECTION = 'নতুন সংশোধন খসড়া তৈরি হয়েছে। এই লিংকটি WhatsApp-এ Muse-কে পাঠান — /update দিয়ে বর্তমান নিবন্ধনসহ ইস্যু সম্পর্কিত সব কাগজ পাঠালে Muse সার্চের নম্বর-তারিখ, সঠিক তথ্য ও ফাইল এই খসড়াতেই পাঠাবে। লিংক দিয়ে পুরনো তথ্য পড়া যাবে না।';
  function create(btn, opts) {
    if (creating) return;
    creating = true;
    setBusy(btn, true);
    receivedOnce = false;
    opts = opts || {};
    var kind = opts.kind || (cfg && cfg.kind) || 'birth';
    var payload = { kind: kind };
    if (opts.draftId) payload.draft_id = String(opts.draftId);
    api('claude_create', payload).then(function (j) {
      creating = false;
      setBusy(btn, false);
      if (!j || !j.ok) {
        if (cfg && cfg.onCount && j && typeof j.count === 'number') cfg.onCount(j.count, j.limit);
        /* A CSRF failure already retried silently inside BdCsrf;
           reaching here means it truly failed — offer a retry in
           a popup, not just a toast that is easy to miss. Limit /
           disabled answers are final, no retry button for those. */
        var msg = (j && j.message) || 'লিংক তৈরি করা যায়নি — আবার চেষ্টা করুন';
        var finalCode = j && (j.code === 'limit' || j.code === 'disabled');
        if (!finalCode && cfg && cfg.onError) cfg.onError(msg, function () { create(btn, opts); });
        else toast(msg, true);
        return;
      }
      draftId = Number(j.draft_id) || 0;
      url = String(j.url || '');
      /* Link life comes from the server (MD_LINK_TTL, 15 minutes);
         no client-side copy of the number to drift out of sync. */
      deadline = Date.now() + Math.max(0, Number(j.ttl) || 0) * 1000;
      if (qrEl) qrEl.innerHTML = j.qr_svg || '';
      if (linkText) linkText.textContent = url;
      if (linkRow) linkRow.classList.toggle('hidden', !url);
      var wrap = countEl ? countEl.closest('.relay-count') : null;
      if (wrap) wrap.classList.remove('relay-expired');
      var noteEl=document.getElementById('claudeNote');
      if(noteEl)noteEl.textContent=(j.kind==='correction'||kind==='correction')?NOTE_CORRECTION:NOTE_BIRTH;
      setStatus(kind==='correction'?'Muse-এর পাঠানোর অপেক্ষায়… তথ্য এলে সার্চের ঘর নিজে থেকে ভরে যাবে':'Muse-এর পাঠানোর অপেক্ষায়… লিংকটি WhatsApp-এ পাঠান');
      if (cfg && cfg.onCount && typeof j.count === 'number') cfg.onCount(j.count, j.limit);
      if (cfg && cfg.onCreated) cfg.onCreated(draftId, j);
      openModal();
      stopTimers();
      tickCount();
      countTimer = setInterval(tickCount, 1000);
      pollTimer = setInterval(poll, 3000);
    }).catch(function (e) {
      creating = false;
      setBusy(btn, false);
      var msg = e.message || 'লিংক তৈরি করা যায়নি — আবার চেষ্টা করুন';
      if (cfg && cfg.onError) cfg.onError(msg, function () { create(btn, opts); });
      else toast(msg, true);
    });
  }

  function wireCopy() {
    if (!copyBtn) return;
    var orig = copyBtn.innerHTML, lock = false;
    copyBtn.addEventListener('click', function () {
      if (!url || lock || copyBtn.disabled) return;
      lock = true; setBusy(copyBtn, true);
      var done = function (ok) {
        if (ok) {
          copyBtn.innerHTML = '<span class="mi" aria-hidden="true">check</span><span>কপি হয়েছে</span>';
          copyBtn.classList.add('copied');
          setTimeout(function () {
            copyBtn.innerHTML = orig; copyBtn.classList.remove('copied');
            setBusy(copyBtn, false); lock = false;
          }, 2500);
        } else {
          lock = false; setBusy(copyBtn, false);
          setStatus('কপি করা যায়নি — লিংকটি চেপে ধরে সিলেক্ট করে কপি করুন', 'relay-expired');
          toast('কপি করা যায়নি — লিংকটি চেপে ধরে সিলেক্ট করে কপি করুন', true);
        }
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () { done(true); }, function () { done(fallback()); });
      } else {
        done(fallback());
      }
      function fallback() {
        try {
          var ta = document.createElement('textarea');
          ta.value = url;
          ta.style.position = 'fixed'; ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.select();
          var ok = document.execCommand('copy');
          ta.remove();
          return ok;
        } catch (e) { return false; }
      }
    });
  }

  function init(config) {
    cfg = config || {};
    if (window.BdCsrf && cfg.csrf) window.BdCsrf.init(cfg.csrf);
    modal = document.getElementById('claudeModal');
    if (!modal) return;
    qrEl = document.getElementById('claudeQr');
    countEl = document.getElementById('claudeCount');
    statusEl = document.getElementById('claudeStatus');
    linkRow = document.getElementById('claudeLinkRow');
    linkText = document.getElementById('claudeLinkText');
    copyBtn = document.getElementById('claudeCopyBtn');
    cancelBtn = document.getElementById('claudeCancelBtn');
    closeBtn = document.getElementById('claudeCloseBtn');
    xBtn = document.getElementById('claudeModalX');
    wireCopy();
    document.addEventListener('click', function (e) {
      var t = e.target;
      if (cfg.buttonId && t.closest && t.closest('#' + cfg.buttonId)) {
        create(document.getElementById(cfg.buttonId));
        return;
      }
      if (t === modal) closeModal();
    });
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (xBtn) xBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', function () {
      if (!draftId) { closeModal(); return; }
      setBusy(cancelBtn, true);
      api('claude_cancel', { draft_id: String(draftId) }).then(function (j) {
        setBusy(cancelBtn, false);
        stopTimers();
        setStatus((j && j.message) || 'লিংক বাতিল করা হয়েছে', j && j.ok ? '' : 'relay-expired');
        toast((j && j.message) || 'লিংক বাতিল করা হয়েছে', !(j && j.ok));
        if (cfg && cfg.onCancelled) cfg.onCancelled(draftId);
      }).catch(function () {
        setBusy(cancelBtn, false);
        toast('লিংক বাতিল করা যায়নি। আবার চেষ্টা করুন।', true);
      });
    });
    document.addEventListener('keydown', function (e) {
      if (modal.classList.contains('hidden')) return;
      if (e.key === 'Escape') { e.preventDefault(); closeModal(); }
      else if (e.key === 'Tab') {
        if (typeof window.trapTab === 'function') { window.trapTab(modal, e); return; }
        /* Focus trap fallback (drafts page has no trapTab). */
        var focusables = modal.querySelectorAll('button:not([disabled]),a[href]');
        if (!focusables.length) return;
        var first = focusables[0], last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  }

  /* Deterministic attachment-type pick for a person/father/mother
     slot (Group B-2): score every loaded type by name, never
     "first match wins". Father/mother priority: birth
     registration/certificate > national ID > any other
     father/mother type. Person (applicant's paper, e.g. vaccine
     card) goes to the doctor-certificate type — owner order
     2026-12-12: "চিকিৎসক কর্তৃক…" type wins, then vaccine/
     hospital paper types. Ties break by shorter name, then
     lower id — same list, same answer, always.
     options: [{id, name}] from the form's loaded type list. */
  function pickType(options, slot, kind) {
    var word = slot === 'father' ? 'পিতা' : 'মাতা';
    var other = slot === 'father' ? 'মাতা' : 'পিতা';
    var enWord = slot === 'father' ? 'father' : 'mother';
    var best = null;
    (options || []).forEach(function (o) {
      var id = Number(o && o.id) || 0;
      var name = String((o && o.name) || '').trim();
      if (!id || !name) return;
      var low = name.toLowerCase();
      var score = 10;
      if (kind === 'correction') {
        /* Correction type list (correction-types.php): person =
           the registered person's NID, then SSC/school
           certificate, then the issue file; extra issue files
           go to "ইস্যু সম্পর্কিত ফাইল"; father/mother keep the
           birth-certificate > NID priority below. */
        if (slot === 'person') {
          if ((name.indexOf('ব্যক্তি') !== -1 || name.indexOf('ব্যাক্তি') !== -1)
            && (name.indexOf('জাতীয় পরিচয়') !== -1 || name.indexOf('জাতীয় পরিচয়') !== -1)) score += 100;
          else if (name.indexOf('এস এস সি') !== -1 || name.indexOf('সার্টিফিকেট') !== -1) score += 80;
          else if (name.indexOf('ইস্যু সম্পর্কিত') !== -1) score += 60;
          else return;
        } else if (String(slot).indexOf('extra') === 0) {
          if (name.indexOf('ইস্যু সম্পর্কিত') !== -1) score += 100;
          else return;
        } else {
          if (name.indexOf(word) === -1 && low.indexOf(enWord) === -1) return;
          if (name.indexOf('জন্ম নিবন্ধন') !== -1 || name.indexOf('জন্ম সনদ') !== -1) score += 100;
          else if (name.indexOf('জাতীয় পরিচয়') !== -1 || name.indexOf('জাতীয় পরিচয়') !== -1
            || name.indexOf('পরিচয়পত্র') !== -1 || name.indexOf('পরিচয়পত্র') !== -1) score += 60;
          else return;
          if (name.indexOf(other) !== -1) score -= 50;
        }
      } else if (slot === 'person') {
        if (name.indexOf('চিকিৎসক') !== -1 || low.indexOf('doctor') !== -1
          || low.indexOf('physician') !== -1) score += 100;
        else if (name.indexOf('টিকা') !== -1 || name.indexOf('হাসপাতাল') !== -1
          || low.indexOf('vaccine') !== -1 || low.indexOf('hospital') !== -1) score += 60;
        else return;
      } else {
        if (name.indexOf(word) === -1 && low.indexOf(enWord) === -1) return;
        if (name.indexOf('জন্ম নিবন্ধন') !== -1 || name.indexOf('জন্ম সনদ') !== -1
          || name.indexOf('জন্মনিবন্ধন') !== -1 || low.indexOf('birth') !== -1) score += 100;
        else if (name.indexOf('জাতীয় পরিচয়') !== -1 || name.indexOf('পরিচয়পত্র') !== -1
          || name.indexOf('এনআইডি') !== -1 || low.indexOf('nid') !== -1
          || low.indexOf('national id') !== -1) score += 60;
        if (name.indexOf(other) !== -1) score -= 50;
      }
      var cand = { id: id, name: name, score: score };
      if (!best || cand.score > best.score
        || (cand.score === best.score && cand.name.length < best.name.length)
        || (cand.score === best.score && cand.name.length === best.name.length && cand.id < best.id)) {
        best = cand;
      }
    });
    return best;
  }

  /* Owner type change (2026-12-13): the deterministic pick is
     only the initial selection on the pending thumbnail card —
     the owner may change it to any type in the form's loaded
     attachment-type list, and the changed type is what the
     confirm upload sends. A chosen id that is no longer in the
     loaded list (types reloaded for another dob) falls back to
     the deterministic pick, never to an out-of-list value; the
     server still validates against its own list
     (required_types / correction-types.php). */
  function chosenType(options, slot, kind, chosenId) {
    var want = Number(chosenId) || 0;
    if (want) {
      var hit = null;
      (options || []).forEach(function (o) {
        if (Number(o && o.id) === want && String((o && o.name) || '').trim()) {
          hit = { id: want, name: String(o.name).trim() };
        }
      });
      if (hit) return hit;
    }
    return pickType(options, slot, kind);
  }

  /* Build the per-thumbnail type <select> from the loaded type
     list. Returns null when the list is empty (types not loaded
     yet) so the caller keeps its plain-text note instead. */
  function buildTypeSelect(options, slot, kind, chosenId, label, onChange) {
    var opts = (options || []).filter(function (o) {
      return Number(o && o.id) && String((o && o.name) || '').trim();
    });
    if (!opts.length) return null;
    var current = chosenType(opts, slot, kind, chosenId);
    var wrap = document.createElement('label');
    wrap.className = 'claude-thumb-type-wrap';
    var cap = document.createElement('span');
    cap.className = 'claude-thumb-type-cap';
    cap.textContent = 'সংযুক্তির ধরন';
    wrap.appendChild(cap);
    var sel = document.createElement('select');
    sel.className = 'claude-thumb-type-select';
    sel.setAttribute('aria-label', (label || 'ছবি') + ' — সংযুক্তির ধরন বদলান');
    if (!current) {
      var ph = document.createElement('option');
      ph.value = '';
      ph.textContent = 'ধরন নির্বাচন করুন';
      sel.appendChild(ph);
    }
    opts.forEach(function (o) {
      var op = document.createElement('option');
      op.value = String(Number(o.id));
      op.textContent = String(o.name).trim();
      sel.appendChild(op);
    });
    sel.value = current ? String(current.id) : '';
    sel.addEventListener('change', function () {
      if (onChange) onChange(Number(sel.value) || 0);
    });
    wrap.appendChild(sel);
    return wrap;
  }

  window.ClaudeDraft = {
    init: init,
    pickType: pickType,
    chosenType: chosenType,
    buildTypeSelect: buildTypeSelect,
    create: function (opts) {
      create(cfg && cfg.buttonId ? document.getElementById(cfg.buttonId) : null, opts);
    },
    createFor: function (btn, opts) { create(btn, opts); },
    status: function (id) {
      return api('claude_status', { draft_id: String(id) });
    },
    reject: function (fileId) {
      return api('claude_reject', { file_id: String(fileId) });
    },
    draftId: function () { return draftId; }
  };
})();
