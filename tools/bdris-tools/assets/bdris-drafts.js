/* BDRIS Tools — server drafts client (2026-12-12).
   Shared by the birth and correction forms. The browser draft stays
   untouched; this layer mirrors the same fields to the server
   (max 50 drafts total per user, 1-month expiry — enforced server
   side in src/bdris_drafts.php) and drives the list popup.
   The popup can open/switch/new/search only: deleting a server
   draft happens on drafts.php, never here. */
(function () {
  'use strict';
  var BN = '০১২৩৪৫৬৭৮৯';
  function bn(v) { return String(v).replace(/\d/g, function (d) { return BN.charAt(Number(d)); }); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function stamp(ts) {
    if (!ts) return '—';
    try { return new Date(ts * 1000).toLocaleString('bn-BD', { dateStyle: 'short', timeStyle: 'short' }); }
    catch (e) { return new Date(ts * 1000).toLocaleString(); }
  }

  var cfg = null;
  var currentId = 0, currentTs = 0, count = 0, limit = 50;
  var saveTimer = 0, saving = false, saveAgain = false, conflicted = false, limitHit = false;
  var listCache = [];

  function storeCurrent() {
    try {
      if (currentId > 0) localStorage.setItem(cfg.storageKey, JSON.stringify({ id: currentId, ts: currentTs }));
      else localStorage.removeItem(cfg.storageKey);
    } catch (e) {}
  }
  function readCurrent() {
    try {
      var d = JSON.parse(localStorage.getItem(cfg.storageKey) || 'null');
      if (d && d.id) { currentId = Number(d.id) || 0; currentTs = Number(d.ts) || 0; }
    } catch (e) {}
  }
  function toast(msg, isErr) { if (cfg && cfg.toast) cfg.toast(msg, !!isErr); }
  function chip(state) { if (cfg && cfg.chip) cfg.chip(state); }

  function paintCount() {
    var label = bn(count) + '/' + bn(limit);
    document.querySelectorAll('[data-bd-count]').forEach(function (el) { el.textContent = label; });
    document.querySelectorAll('[data-bd-count-label]').forEach(function (el) { el.textContent = '(' + label + ')'; });
    var btn = document.getElementById(cfg.buttonId);
    if (btn) {
      var span = btn.querySelector('[data-bd-btn-count]');
      if (span) span.textContent = '(' + label + ')';
    }
  }

  /* Token from the shared BdCsrf store at call time (see
     bd-csrf.js): a page-load copy goes stale after two rotations
     from autosave/polling and every later call failed CSRF.
     BdCsrf.post adopts each fresh token and retries a CSRF
     failure once, silently — autosave stays silent. Pages that
     do not load bd-csrf.js fall back to adopting into cfg.csrf. */
  function api(action, data) {
    if (window.BdCsrf) return window.BdCsrf.post(action, data);
    var attempt = function () {
      var fd = new FormData();
      fd.set('csrf_token', (window.BdCsrf && window.BdCsrf.get()) || cfg.csrf);
      Object.keys(data || {}).forEach(function (k) { fd.set(k, data[k]); });
      return fetch('drafts.php?action=' + encodeURIComponent(action), {
        method: 'POST', headers: { 'Accept': 'application/json' }, body: fd
      }).then(function (r) {
        var fresh = r.headers.get('X-CSRF-Token');
        if (fresh) cfg.csrf = fresh;
        return r.json().catch(function () { throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি'); });
      });
    };
    return attempt().then(function (j) {
      if (j && j.code === 'csrf') {
        return fetch('drafts.php?action=csrf', { headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json().catch(function () { return null; }); })
          .then(function (t) {
            if (t && t.csrf_token) cfg.csrf = t.csrf_token;
            return attempt();
          });
      }
      return j;
    });
  }

  function collect() {
    var c = cfg.collect() || {};
    return { fields: c.fields || {}, office: c.office || '', hasData: !!c.hasData };
  }

  function doSave() {
    if (!cfg || conflicted) return Promise.resolve();
    if (saving) { saveAgain = true; return Promise.resolve(); }
    var c = collect();
    if (!c.hasData || (cfg.canSave && !cfg.canSave())) return Promise.resolve();
    if (currentId === 0 && limitHit) return Promise.resolve();
    saving = true;
    chip('saving');
    return api('save', {
      kind: cfg.kind, id: String(currentId), base_ts: String(currentTs),
      office: c.office, fields: JSON.stringify(c.fields)
    }).then(function (j) {
      saving = false;
      if (j && typeof j.count === 'number') { count = j.count; limit = j.limit || limit; paintCount(); }
      if (j && j.ok && j.draft) {
        currentId = j.draft.id; currentTs = j.draft.updated_ts || currentTs;
        limitHit = false; storeCurrent(); chip('saved');
      } else if (j && j.code === 'limit') {
        limitHit = true; chip('idle');
        toast('৫০টি খসড়া পূর্ণ — নতুন খসড়ার আগে খসড়া পেজ থেকে পুরনো একটি মুছুন', true);
      } else if (j && j.code === 'conflict') {
        conflicted = true; chip('idle');
        toast('এই খসড়ার নতুন সংস্করণ সার্ভারে আছে — তালিকা থেকে খসড়াটি আবার খুলুন', true);
      } else if (j && j.code === 'not_found') {
        /* Deleted from the drafts page while this form was open:
           forget the id; the next edit starts a fresh draft. */
        currentId = 0; currentTs = 0; storeCurrent(); chip('idle');
      } else {
        chip('idle');
      }
      if (saveAgain) { saveAgain = false; saveSoon(); }
    }).catch(function () {
      saving = false; chip('idle');
      if (saveAgain) { saveAgain = false; saveSoon(); }
    });
  }

  /* Flush any pending edit before switching drafts, so the draft
     being left behind is never the older copy. */
  function flushSave() {
    clearTimeout(saveTimer);
    return doSave();
  }

  function saveSoon() {
    if (!cfg) return;
    clearTimeout(saveTimer);
    saveTimer = setTimeout(doSave, 3000);
  }

  function saveBeacon() {
    if (!cfg || conflicted) return;
    var c = collect();
    if (!c.hasData || (cfg.canSave && !cfg.canSave())) return;
    if (currentId === 0 && limitHit) return;
    try {
      var fd = new FormData();
      fd.set('csrf_token', (window.BdCsrf && window.BdCsrf.get()) || cfg.csrf);
      fd.set('kind', cfg.kind);
      fd.set('id', String(currentId));
      fd.set('base_ts', String(currentTs));
      fd.set('office', c.office);
      fd.set('fields', JSON.stringify(c.fields));
      navigator.sendBeacon('drafts.php?action=save', fd);
    } catch (e) {}
  }

  /* ── List popup ─────────────────────────────────────────────── */
  function cardHtml(d) {
    var kindLabel = d.kind === 'correction' ? 'সংশোধন' : 'জন্ম';
    var name = d.title || 'নামহীন খসড়া';
    var meta = [];
    if (d.dob) meta.push('জন্ম তারিখ: ' + esc(d.dob));
    if (d.office) meta.push(esc(d.office));
    meta.push('শেষ সেভ: ' + esc(stamp(d.updated_ts)));
    meta.push('<span class="bd-draft-days' + (d.warn ? ' is-warn' : '') + '">মেয়াদ বাকি ' + bn(d.days_left) + ' দিন</span>');
    var isCur = d.id === currentId;
    return '<div class="bd-draft-card' + (isCur ? ' is-current' : '') + '">'
      + '<div class="bd-draft-main"><div class="bd-draft-name">'
      + '<span class="bd-draft-kind is-' + esc(d.kind) + '">' + kindLabel + '</span>' + esc(name)
      + (isCur ? '<span class="bd-draft-current-tag">খোলা আছে</span>' : '')
      + '</div><div class="bd-draft-meta">' + meta.join(' · ') + '</div></div>'
      + '<div class="bd-draft-actions"><button type="button" class="btn btn-main btn-sm" data-bd-open="' + d.id + '">'
      + '<span class="mi" aria-hidden="true">folder_open</span>খুলুন</button></div></div>';
  }

  function renderList() {
    var box = document.getElementById('bdDraftList');
    if (!box) return;
    var q = (document.getElementById('bdDraftSearch').value || '').trim().toLowerCase();
    var rows = listCache.filter(function (d) {
      return !q || (d.title || '').toLowerCase().indexOf(q) !== -1;
    });
    if (!rows.length) {
      box.innerHTML = '<div class="bd-draft-empty">'
        + (listCache.length ? 'খোঁজার সঙ্গে মিলে এমন খসড়া নেই।' : 'এখনো কোনো খসড়া নেই। ফর্মে লিখলেই অটো-সেভ হবে।')
        + '</div>';
      return;
    }
    box.innerHTML = rows.map(cardHtml).join('');
    box.querySelectorAll('[data-bd-open]').forEach(function (b) {
      b.addEventListener('click', function () { openDraft(Number(b.getAttribute('data-bd-open')), b); });
    });
  }

  function setLimitNote() {
    var note = document.getElementById('bdDraftLimitNote');
    if (!note) return;
    if (count >= limit) {
      note.hidden = false;
      note.textContent = bn(limit) + 'টি খসড়া পূর্ণ — নতুন খসড়ার আগে খসড়া পেজ থেকে পুরনো একটি মুছুন।';
    } else {
      note.hidden = true;
    }
  }

  function loadList() {
    var box = document.getElementById('bdDraftList');
    if (box) box.innerHTML = '<div class="bd-draft-loading"><span class="bd-spinner" aria-hidden="true"></span>খসড়া লোড হচ্ছে…</div>';
    return api('list', { kind: cfg.kind }).then(function (j) {
      if (j && j.ok) {
        listCache = j.drafts || [];
        count = j.count; limit = j.limit || limit;
        paintCount(); setLimitNote(); renderList();
      } else {
        if (box) box.innerHTML = '<div class="bd-draft-empty">খসড়া লোড করা যায়নি। আবার চেষ্টা করুন।</div>';
      }
    }).catch(function () {
      if (box) box.innerHTML = '<div class="bd-draft-empty">খসড়া লোড করা যায়নি। আবার চেষ্টা করুন।</div>';
    });
  }

  function closeList() {
    var m = document.getElementById('bdDraftModal');
    if (m) m.hidden = true;
  }
  function openList() {
    var m = document.getElementById('bdDraftModal');
    if (!m) return;
    m.hidden = false;
    loadList();
    var s = document.getElementById('bdDraftSearch');
    if (s) setTimeout(function () { s.focus(); }, 60);
  }

  function applyDraft(d) {
    currentId = d.id; currentTs = d.updated_ts || 0;
    conflicted = false; limitHit = false;
    storeCurrent();
    if (cfg.apply) cfg.apply(d.fields || {}, d);
    paintCount();
  }

  function openDraft(id, btn) {
    if (btn) { btn.disabled = true; btn.classList.add('btn-busy'); }
    var go = function () { return api('get', { id: String(id) }); };
    (id === currentId ? go() : flushSave().then(go)).then(function (j) {
      if (btn) { btn.disabled = false; btn.classList.remove('btn-busy'); }
      if (j && j.ok && j.draft) {
        if (j.draft.kind !== cfg.kind) {
          toast('এই খসড়া অন্য ফর্মের — সংশ্লিষ্ট ফর্ম থেকে খুলুন', true);
          return;
        }
        applyDraft(j.draft);
        closeList();
        toast('খসড়া খোলা হয়েছে');
      } else {
        toast('খসড়াটি পাওয়া যায়নি — মেয়াদ শেষ হয়ে থাকতে পারে', true);
        loadList();
      }
    }).catch(function () {
      if (btn) { btn.disabled = false; btn.classList.remove('btn-busy'); }
      toast('খসড়া খোলা যায়নি। আবার চেষ্টা করুন।', true);
    });
  }

  function newDraft() {
    flushSave().then(function () { startNew(); });
  }
  function startNew() {
    if (count >= limit) {
      setLimitNote();
      toast(bn(limit) + 'টি খসড়া পূর্ণ — নতুন খসড়ার আগে খসড়া পেজ থেকে পুরনো একটি মুছুন', true);
      return;
    }
    currentId = 0; currentTs = 0; conflicted = false; limitHit = false;
    storeCurrent();
    closeList();
    if (cfg.onNew) cfg.onNew();
    toast('নতুন খসড়া শুরু হয়েছে');
  }

  function refreshCount() {
    return api('list', { kind: cfg.kind }).then(function (j) {
      if (j && j.ok) { count = j.count; limit = j.limit || limit; paintCount(); }
    }).catch(function () {});
  }

  function init(config) {
    cfg = config;
    if (window.BdCsrf && cfg.csrf) window.BdCsrf.init(cfg.csrf);
    readCurrent();
    if (cfg.initialId) {
      currentId = Number(cfg.initialId) || 0;
      currentTs = Number(cfg.initialTs) || 0;
      storeCurrent();
    }
    /* Delegation: the correction form swaps its app DOM on search,
       so the button/popup nodes are replaced under us. */
    document.addEventListener('click', function (e) {
      var t = e.target;
      if (t.closest && t.closest('#' + cfg.buttonId)) { openList(); return; }
      if (t.closest && t.closest('#bdDraftClose')) { closeList(); return; }
      if (t.closest && t.closest('#bdDraftNew')) { newDraft(); return; }
      if (t.id === 'bdDraftModal') closeList();
    });
    document.addEventListener('input', function (e) {
      if (e.target && e.target.id === 'bdDraftSearch') renderList();
    });
    window.addEventListener('pagehide', saveBeacon);
    refreshCount();

    /* Opened from the dedicated drafts page: ?draft=ID */
    try {
      var param = cfg.handleParam === false ? null : new URLSearchParams(location.search).get('draft');
      if (param && /^\d+$/.test(param)) {
        history.replaceState(null, '', location.pathname);
        openDraft(Number(param), null);
      }
    } catch (e) {}
  }

  window.BdDrafts = {
    init: init,
    saveSoon: saveSoon,
    saveNow: doSave,
    openList: openList,
    currentId: function () { return currentId; },
    clearCurrent: function () {
      currentId = 0; currentTs = 0; conflicted = false; limitHit = false;
      if (cfg) storeCurrent();
    },
    /* Bind the form to an existing server draft (Muse link flow:
       the link created the draft before any field was typed). */
    setCurrent: function (id, ts) {
      currentId = Number(id) || 0;
      if (ts) currentTs = Number(ts) || currentTs;
      conflicted = false; limitHit = false;
      if (cfg) storeCurrent();
    },
    refreshCount: refreshCount,
    /* On load, whichever copy is newer wins: a newer server draft
       (edited on another device) is applied; a newer local draft
       is pushed up. An older copy never overwrites a newer one. */
    syncOnLoad: function (localAtMs) {
      if (!cfg || currentId <= 0) return;
      api('get', { id: String(currentId) }).then(function (j) {
        if (!j || !j.ok || !j.draft) {
          if (j && j.code === 'not_found') { currentId = 0; currentTs = 0; storeCurrent(); }
          return;
        }
        var serverMs = (j.draft.updated_ts || 0) * 1000;
        if (serverMs > (localAtMs || 0) + 2000) {
          applyDraft(j.draft);
          toast('সার্ভারের নতুন খসড়া থেকে তথ্য আনা হয়েছে');
        } else if ((localAtMs || 0) > serverMs + 2000) {
          currentTs = j.draft.updated_ts || currentTs;
          saveSoon();
        }
      }).catch(function () {});
    }
  };
})();
