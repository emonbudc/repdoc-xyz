/* BDRIS Tools — per-user saved villages (2026-12-12).
   Shown only for non-Balua offices; Balua keeps its hardcoded
   ward -> village list untouched. Picking a saved village fills the
   existing manual village/post fields, so the submitted address
   format is exactly the hand-typed one. */
(function () {
  'use strict';
  var BN = '০১২৩৪৫৬৭৮৯';
  function bn(v) { return String(v).replace(/\d/g, function (d) { return BN.charAt(Number(d)); }); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  var cfg = null, villages = [], loadedOffice = 0, busy = false;

  function toast(m, e) { if (cfg && cfg.toast) cfg.toast(m, !!e); }
  function el(id) { return document.getElementById(id); }
  function setField(id, v) {
    var e = id && el(id);
    if (!e) return;
    e.value = v == null ? '' : String(v);
    e.dispatchEvent(new Event('input', { bubbles: true }));
    e.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function api(action, data) {
    var fd = new FormData();
    fd.set('csrf_token', cfg.csrf);
    Object.keys(data || {}).forEach(function (k) { fd.set(k, data[k]); });
    return fetch('villages.php?action=' + encodeURIComponent(action), {
      method: 'POST', headers: { 'Accept': 'application/json' }, body: fd
    }).then(function (r) {
      var fresh = r.headers.get('X-CSRF-Token');
      if (fresh) cfg.csrf = fresh;
      return r.json().catch(function () { throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি'); })
        .then(function (j) {
          if (!r.ok || !j.ok) throw new Error(j.message || 'অনুরোধ ব্যর্থ হয়েছে');
          return j;
        });
    });
  }

  function paint() {
    var sel = el(cfg.selectId);
    if (!sel) return;
    var cur = sel.value;
    sel.innerHTML = '<option value="">সংরক্ষিত গ্রাম নির্বাচন করুন</option>';
    villages.forEach(function (v) {
      var o = document.createElement('option');
      o.value = String(v.id);
      o.textContent = v.village_bn + ' (ওয়ার্ড ' + bn(v.ward_no) + ')';
      sel.appendChild(o);
    });
    if (cur && villages.some(function (v) { return String(v.id) === cur; })) sel.value = cur;
    syncButtons();
  }

  function selected() {
    var sel = el(cfg.selectId);
    if (!sel || !sel.value) return null;
    return villages.filter(function (v) { return String(v.id) === sel.value; })[0] || null;
  }

  function syncButtons() {
    var has = !!selected();
    ['uvEditBtn', 'uvDeleteBtn'].forEach(function (id) {
      var b = el(id);
      if (b) b.disabled = !has || busy;
    });
  }

  function refresh(force) {
    var office = Number(cfg.getOffice()) || 0;
    var mount = el(cfg.mountId);
    if (!mount) return;
    var show = office > 0 && office !== 1356;
    mount.style.display = show ? '' : 'none';
    if (!show) return;
    if (!force && loadedOffice === office) { paint(); return; }
    loadedOffice = office;
    api('list', { office_id: String(office) }).then(function (j) {
      villages = j.villages || [];
      paint();
    }).catch(function (e) { toast(e.message, true); });
  }

  function applySelected() {
    var v = selected();
    syncButtons();
    if (!v) return;
    if (cfg.setWard) cfg.setWard(v.ward_no);
    setField(cfg.fields.villageBn, v.village_bn);
    setField(cfg.fields.villageEn, v.village_en);
    if (cfg.fields.postCode) {
      setField(cfg.fields.postBn, v.post_bn);
      setField(cfg.fields.postEn, v.post_en);
      setField(cfg.fields.postCode, v.post_code || '');
    } else {
      // Birth form carries the code inside the post-office text
      // (e.g. "সোনাতলা ৫৮২০" / "Sonatala -5820") — keep that format.
      setField(cfg.fields.postBn, v.post_code ? v.post_bn + ' ' + bn(v.post_code) : v.post_bn);
      setField(cfg.fields.postEn, v.post_code ? v.post_en + ' -' + v.post_code : v.post_en);
    }
    if (cfg.onFill) cfg.onFill(v);
    toast('গ্রাম বসানো হয়েছে: ' + v.village_bn);
  }

  function closePopup() {
    var p = el('uvPopup');
    if (p) p.remove();
  }

  function openPopup(v, backToManager) {
    closePopup();
    var ward = v ? v.ward_no : (cfg.getWardNo ? Number(cfg.getWardNo()) || '' : '');
    var wrap = document.createElement('div');
    wrap.id = 'uvPopup';
    wrap.className = 'bd-modal-overlay';
    wrap.innerHTML =
      '<div class="bd-modal" role="dialog" aria-modal="true" aria-label="গ্রাম সংরক্ষণ">' +
      '<div class="bd-modal-head"><h3 class="bd-modal-title">' + (v ? 'গ্রাম সম্পাদনা' : 'নতুন গ্রাম যোগ করুন') + '</h3>' +
      '<button type="button" class="bd-modal-x" id="uvClose" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>' +
      '<div class="grid2">' +
      '<label class="field"><span class="bd-sr-only">গ্রাম (বাংলায়) *</span><input id="uvVillageBn" placeholder="গ্রাম (বাংলায়) *" value="' + esc(v ? v.village_bn : '') + '"></label>' +
      '<label class="field"><span class="bd-sr-only">Village (English) *</span><input id="uvVillageEn" placeholder="Village (English) *" value="' + esc(v ? v.village_en : '') + '"></label>' +
      '<label class="field"><span class="bd-sr-only">ওয়ার্ড নম্বর *</span><input id="uvWard" inputmode="numeric" placeholder="ওয়ার্ড নম্বর *" value="' + esc(ward) + '"></label>' +
      '<label class="field"><span class="bd-sr-only">পোস্ট কোড</span><input id="uvPostCode" inputmode="numeric" maxlength="4" placeholder="পোস্ট কোড" value="' + esc(v ? v.post_code : '') + '"></label>' +
      '<label class="field"><span class="bd-sr-only">ডাকঘর (বাংলায়) *</span><input id="uvPostBn" placeholder="ডাকঘর (বাংলায়) *" value="' + esc(v ? v.post_bn : '') + '"></label>' +
      '<label class="field"><span class="bd-sr-only">Post office (English) *</span><input id="uvPostEn" placeholder="Post office (English) *" value="' + esc(v ? v.post_en : '') + '"></label>' +
      '</div>' +
      '<p class="bd-modal-note">একবার সংরক্ষণ করলে এই কার্যালয়ের প্রতিটি আবেদনে ড্রপডাউন থেকে গ্রাম বাছতে পারবেন।</p>' +
      '<div class="bd-modal-actions">' +
      '<button type="button" class="bd-btn bd-btn-ghost" id="uvCancel">' + (backToManager ? 'ফিরে যান' : 'বাতিল') + '</button>' +
      '<button type="button" class="bd-btn bd-btn-main" id="uvSave"><span class="mi" aria-hidden="true">save</span>সংরক্ষণ করুন</button>' +
      '</div></div>';
    document.body.appendChild(wrap);
    el('uvClose').addEventListener('click', closePopup);
    el('uvCancel').addEventListener('click', function () { if (backToManager) openManager(); else closePopup(); });
    wrap.addEventListener('click', function (e) { if (e.target === wrap) closePopup(); });
    var first = el('uvVillageBn');
    if (first) first.focus();
    el('uvSave').addEventListener('click', function () {
      if (busy) return;
      busy = true;
      var btn = el('uvSave');
      btn.disabled = true;
      api('save', {
        id: v ? String(v.id) : '0',
        office_id: String(Number(cfg.getOffice()) || 0),
        ward_no: String(el('uvWard').value || '').replace(/[০-৯]/g, function (d) { return String(BN.indexOf(d)); }).replace(/\D/g, ''),
        village_bn: el('uvVillageBn').value,
        village_en: el('uvVillageEn').value,
        post_bn: el('uvPostBn').value,
        post_en: el('uvPostEn').value,
        post_code: el('uvPostCode').value
      }).then(function (j) {
        busy = false;
        closePopup();
        toast(j.message || 'গ্রাম সংরক্ষিত হয়েছে');
        if (backToManager) setTimeout(openManager, 400);
        loadedOffice = 0;
        refresh(true);
        setTimeout(function () {
          var sel = el(cfg.selectId);
          if (sel && j.village) { sel.value = String(j.village.id); applySelected(); }
        }, 350);
      }).catch(function (e) {
        busy = false;
        btn.disabled = false;
        toast(e.message, true);
      });
    });
  }


  function openManager() {
    closePopup();
    var wrap = document.createElement('div');
    wrap.id = 'uvPopup';
    wrap.className = 'bd-modal-overlay';
    var rows = villages.length ? villages.map(function (v) {
      return '<div class="uv-row"><div class="uv-row-main"><strong>' + esc(v.village_bn) + '</strong>' +
        '<span>' + esc(v.village_en) + ' · ওয়ার্ড ' + bn(v.ward_no) + ' · ডাকঘর: ' + esc(v.post_bn) + (v.post_code ? ' ' + bn(v.post_code) : '') + '</span></div>' +
        '<button type="button" class="uv-icon-btn" data-uv-edit="' + v.id + '" aria-label="সম্পাদনা: ' + esc(v.village_bn) + '"><span class="mi" aria-hidden="true">edit</span></button>' +
        '<button type="button" class="uv-icon-btn uv-danger" data-uv-del="' + v.id + '" aria-label="মুছুন: ' + esc(v.village_bn) + '"><span class="mi" aria-hidden="true">delete</span></button></div>';
    }).join('') : '<p class="bd-modal-note">এই কার্যালয়ের জন্য এখনো কোনো গ্রাম সংরক্ষণ করা হয়নি। নিচের বাটনে প্রথম গ্রামটি যোগ করুন।</p>';
    wrap.innerHTML =
      '<div class="bd-modal" role="dialog" aria-modal="true" aria-label="গ্রাম সেটিংস">' +
      '<div class="bd-modal-head"><h3 class="bd-modal-title">গ্রাম সেটিংস</h3>' +
      '<button type="button" class="bd-modal-x" id="uvClose" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>' +
      '<div class="uv-list">' + rows + '</div>' +
      '<div class="bd-modal-actions">' +
      '<button type="button" class="bd-btn bd-btn-ghost" id="uvMgrClose">বন্ধ করুন</button>' +
      '<button type="button" class="bd-btn bd-btn-main" id="uvMgrAdd"><span class="mi" aria-hidden="true">add_location_alt</span>নতুন গ্রাম যোগ করুন</button>' +
      '</div></div>';
    document.body.appendChild(wrap);
    el('uvClose').addEventListener('click', closePopup);
    el('uvMgrClose').addEventListener('click', closePopup);
    wrap.addEventListener('click', function (e) { if (e.target === wrap) closePopup(); });
    el('uvMgrAdd').addEventListener('click', function () { openPopup(null, true); });
    wrap.querySelectorAll('[data-uv-edit]').forEach(function (b) {
      b.addEventListener('click', function () {
        var v = villages.filter(function (x) { return String(x.id) === b.getAttribute('data-uv-edit'); })[0];
        if (v) openPopup(v, true);
      });
    });
    wrap.querySelectorAll('[data-uv-del]').forEach(function (b) {
      b.addEventListener('click', function () {
        var v = villages.filter(function (x) { return String(x.id) === b.getAttribute('data-uv-del'); })[0];
        if (!v || busy) return;
        if (!window.confirm('"' + v.village_bn + '" গ্রামটি মুছে ফেলবেন?')) return;
        busy = true;
        api('delete', { id: String(v.id) }).then(function (j) {
          busy = false;
          toast(j.message || 'গ্রাম মুছে ফেলা হয়েছে');
          villages = villages.filter(function (x) { return x.id !== v.id; });
          paint();
          openManager();
        }).catch(function (e) { busy = false; toast(e.message, true); });
      });
    });
  }

  window.UserVillages = {
    init: function (config) {
      cfg = config;
      var mount = el(cfg.mountId);
      if (!mount) return;
      mount.innerHTML =
        '<div class="uv-bar">' +
        '<label class="field uv-select"><span class="bd-sr-only">সংরক্ষিত গ্রাম</span>' +
        '<select id="' + cfg.selectId + '" aria-label="সংরক্ষিত গ্রাম"><option value="">সংরক্ষিত গ্রাম নির্বাচন করুন</option></select></label>' +
        '<button type="button" class="uv-settings-btn" id="uvSettingsBtn" aria-label="গ্রাম সেটিংস — গ্রাম যোগ, সম্পাদনা ও মুছুন" title="গ্রাম সেটিংস"><span class="mi" aria-hidden="true">settings</span></button>' +
        '</div>';
      var style = document.createElement('style');
      style.textContent =
        '.uv-bar{display:flex;gap:8px;align-items:stretch}' +
        '.uv-select{flex:1;min-width:0}' +
        '.uv-settings-btn{flex:0 0 auto;width:48px;min-height:48px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--bd-line,#d7deea);border-radius:12px;background:var(--bd-surface,#fff);color:var(--bd-ink,#0b2a5b);cursor:pointer}' +
        '.uv-settings-btn:hover{background:#eef3fb}' +
        '.uv-settings-btn:focus-visible{outline:3px solid var(--bd-blue,#1e4fe0);outline-offset:2px}' +
        '.uv-settings-btn .mi{font-size:24px}' +
        '.uv-list{display:flex;flex-direction:column;gap:8px;max-height:50vh;overflow:auto}' +
        '.uv-row{display:flex;align-items:center;gap:6px;padding:10px 12px;border:1px solid var(--bd-line,#d7deea);border-radius:12px}' +
        '.uv-row-main{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px}' +
        '.uv-row-main span{font-size:13px;color:var(--bd-muted,#5b6b82);overflow-wrap:anywhere}' +
        '.uv-icon-btn{flex:0 0 auto;width:44px;height:44px;display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:10px;background:transparent;color:var(--bd-ink,#0b2a5b);cursor:pointer}' +
        '.uv-icon-btn:hover{background:#eef3fb}' +
        '.uv-icon-btn:focus-visible{outline:3px solid var(--bd-blue,#1e4fe0);outline-offset:2px}' +
        '.uv-danger{color:#b3261e}';
      document.head.appendChild(style);
      el(cfg.selectId).addEventListener('change', applySelected);
      el('uvSettingsBtn').addEventListener('click', openManager);
      (cfg.watchIds || []).forEach(function (id) {
        var e = el(id);
        if (e) e.addEventListener('change', function () { setTimeout(function () { refresh(false); }, 0); });
      });
      refresh(false);
    },
    refresh: function () { refresh(true); }
  };
})();
