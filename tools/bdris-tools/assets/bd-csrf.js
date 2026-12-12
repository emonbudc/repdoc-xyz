/* BDRIS Tools — shared Repdoc CSRF token store (2026-12-12).
 *
 * Repdoc tokens are single-use: every verified request rotates the
 * token and the fresh one returns in the X-CSRF-Token header, with
 * only a one-generation grace for the previous token. The draft
 * clients used to freeze the token at page load (cfg.csrf), so two
 * rotations from autosave/polling/list calls made every later call
 * fail with "নিরাপত্তা টোকেন মেলেনি" — on the birth form the token
 * was often already dead before the first "Muse-কে পাঠান" click
 * (refreshCount + syncOnLoad rotate twice on load).
 *
 * One store for the whole page: every response adopts its fresh
 * token here (and into any meta/hidden copies), every request
 * reads the token from here at call time, and a CSRF failure
 * silently fetches a fresh token and retries exactly once — the
 * generator pages' established pattern. A CSRF failure means the
 * action never ran server-side, so the retry cannot duplicate it.
 */
(function () {
  'use strict';
  var token = '';
  var refreshing = null;

  function adopt(tok) {
    if (!tok || typeof tok !== 'string') return;
    token = tok;
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.content = tok;
    document.querySelectorAll('input[name="csrf_token"]').forEach(function (f) { f.value = tok; });
  }
  function adoptResponse(r) {
    if (r && r.headers) adopt(r.headers.get('X-CSRF-Token'));
  }
  function refresh() {
    if (refreshing) return refreshing;
    refreshing = fetch('drafts.php?action=csrf', {
      method: 'GET', headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
    }).then(function (r) {
      adoptResponse(r);
      return r.json().catch(function () { return null; });
    }).then(function (j) {
      refreshing = null;
      if (j && j.csrf_token) { adopt(j.csrf_token); return true; }
      return !!token;
    }).catch(function () { refreshing = null; return false; });
    return refreshing;
  }
  function attempt(action, data) {
    var fd = new FormData();
    fd.set('csrf_token', token);
    Object.keys(data || {}).forEach(function (k) { fd.set(k, data[k]); });
    return fetch('drafts.php?action=' + encodeURIComponent(action), {
      method: 'POST', headers: { 'Accept': 'application/json' }, body: fd
    }).then(function (r) {
      adoptResponse(r);
      return r.json().catch(function () { throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি'); })
        .then(function (j) { return { status: r.status, json: j }; });
    });
  }
  /* POST to a drafts.php action; on a CSRF failure, silently get a
     fresh token and retry once. Resolves with the parsed JSON
     either way (callers keep handling ok/code as before). */
  function post(action, data) {
    return attempt(action, data).then(function (res) {
      var j = res.json;
      if (j && j.code === 'csrf') {
        return refresh().then(function () {
          return attempt(action, data).then(function (res2) { return res2.json; });
        });
      }
      return j;
    });
  }

  window.BdCsrf = {
    init: function (tok) { if (tok) adopt(tok); },
    get: function () { return token; },
    adopt: adopt,
    adoptResponse: adoptResponse,
    refresh: refresh,
    post: post
  };
})();
