/**
 * TCB Card PHP — পুরো ফ্লো AJAX-এ।
 *
 * ফর্ম সাবমিট ও ধাপের লিংকগুলো পেজ রিলোড ছাড়াই চলবে: fetch দিয়ে
 * সার্ভারে পাঠিয়ে (সার্ভার-সাইড ফ্লো হুবহু আগের মতো — একই POST,
 * একই রিডাইরেক্ট) ফল পেজের <main id="tcb_main"> অংশটা বর্তমান
 * পেজে বসিয়ে দেওয়া হয়। সব লিসেনার delegation-এ, তাই HTML
 * বদলে গেলেও কাজ করে। fetch/JS ব্যর্থ হলে সাধারণ সাবমিট/লিংকেই
 * ফিরে যায় (progressive enhancement)।
 */
(function () {
  'use strict';

  var FLOW = ['index.php', 'captcha.php', 'card.php', 'otp.php', 'face.php', 'success.php'];

  function mainEl() {
    return document.getElementById('tcb_main');
  }

  var badge = null;
  function setLoading(on) {
    var m = mainEl();
    if (m) m.classList.toggle('tcb-loading', !!on);
    if (on) {
      if (!badge) {
        badge = document.createElement('div');
        badge.className = 'tcb-loading-badge';
        badge.textContent = 'অপেক্ষা করুন…';
        document.body.appendChild(badge);
      }
      badge.style.display = 'block';
    } else if (badge) {
      badge.style.display = 'none';
    }
  }

  function swap(html) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var next = doc.getElementById('tcb_main');
    var cur = mainEl();
    if (!next || !cur) return false;
    cur.innerHTML = next.innerHTML;
    if (doc.title) document.title = doc.title;
    window.scrollTo(0, 0);
    return true;
  }

  function go(url, options, onFail) {
    setLoading(true);
    fetch(url, Object.assign({ credentials: 'same-origin' }, options || {}))
      .then(function (r) { return r.text(); })
      .then(function (html) {
        setLoading(false);
        if (!swap(html)) window.location.href = url;
      })
      .catch(function () {
        setLoading(false);
        if (onFail) onFail();
      });
  }

  // ফর্ম সাবমিট (ফাইল আপলোডসহ) — <main>-এর ভিতরের ফর্ম হলেই AJAX
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    var m = mainEl();
    if (!m || !form || form.tagName !== 'FORM' || !m.contains(form)) return;
    if (!window.fetch || !window.FormData || !window.DOMParser) return;
    ev.preventDefault();
    var btn = form.querySelector('button[type="submit"], input[type="submit"]');
    if (btn) btn.disabled = true;
    go(form.action || window.location.href, { method: 'POST', body: new FormData(form) }, function () {
      if (btn) btn.disabled = false;
      form.submit();
    });
  });

  // ধাপের লিংক — ফ্লো-র নিজের পেজগুলোর দিকে হলেই AJAX
  document.addEventListener('click', function (ev) {
    var a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
    var url;
    try {
      url = new URL(a.getAttribute('href'), window.location.href);
    } catch (e) {
      return;
    }
    if (url.origin !== window.location.origin) return;
    var file = url.pathname.split('/').pop();
    if (FLOW.indexOf(file) === -1) return;
    var dir = window.location.pathname.replace(/[^/]*$/, '');
    if (url.pathname.replace(/[^/]*$/, '') !== dir) return;
    ev.preventDefault();
    go(url.href, { method: 'GET' }, function () {
      window.location.href = url.href;
    });
  });
})();
