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

  function openPopup(v) {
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
      '<button type="button" class="bd-btn bd-btn-ghost" id="uvCancel">বাতিল</button>' +
      '<button type="button" class="bd-btn bd-btn-main" id="uvSave"><span class="mi" aria-hidden="true">save</span>সংরক্ষণ করুন</button>' +
      '</div></div>';
    document.body.appendChild(wrap);
    el('uvClose').addEventListener('click', closePopup);
    el('uvCancel').addEventListener('click', closePopup);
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

  window.UserVillages = {
    init: function (config) {
      cfg = config;
      var mount = el(cfg.mountId);
      if (!mount) return;
      mount.innerHTML =
        '<label class="field"><span class="bd-sr-only">সংরক্ষিত গ্রাম</span>' +
        '<select id="' + cfg.selectId + '" aria-label="সংরক্ষিত গ্রাম"><option value="">সংরক্ষিত গ্রাম নির্বাচন করুন</option></select></label>' +
        '<div class="uv-actions">' +
        '<button type="button" class="bd-btn bd-btn-ghost" id="uvAddBtn"><span class="mi" aria-hidden="true">add_location_alt</span>নতুন গ্রাম যোগ করুন</button>' +
        '<button type="button" class="bd-btn bd-btn-ghost" id="uvEditBtn" disabled><span class="mi" aria-hidden="true">edit</span>সম্পাদনা</button>' +
        '<button type="button" class="bd-btn bd-btn-ghost" id="uvDeleteBtn" disabled><span class="mi" aria-hidden="true">delete</span>মুছুন</button>' +
        '</div>';
      var style = document.createElement('style');
      style.textContent = '.uv-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}.uv-actions .bd-btn{min-height:44px}';
      document.head.appendChild(style);
      el(cfg.selectId).addEventListener('change', applySelected);
      el('uvAddBtn').addEventListener('click', function () { openPopup(null); });
      el('uvEditBtn').addEventListener('click', function () { var v = selected(); if (v) openPopup(v); });
      el('uvDeleteBtn').addEventListener('click', function () {
        var v = selected();
        if (!v || busy) return;
        if (!window.confirm('"' + v.village_bn + '" গ্রামটি মুছে ফেলবেন?')) return;
        busy = true; syncButtons();
        api('delete', { id: String(v.id) }).then(function (j) {
          busy = false;
          toast(j.message || 'গ্রাম মুছে ফেলা হয়েছে');
          loadedOffice = 0;
          refresh(true);
        }).catch(function (e) { busy = false; syncButtons(); toast(e.message, true); });
      });
      (cfg.watchIds || []).forEach(function (id) {
        var e = el(id);
        if (e) e.addEventListener('change', function () { setTimeout(function () { refresh(false); }, 0); });
      });
      refresh(false);
    },
    refresh: function () { refresh(true); }
  };
})();
