/* BDRIS Tools — shared shell enhancements (final sweep, plan step 8).
   Loaded by every shell page after its own inline script:
   - mobile drawer: inert background + focus trap + Esc + focus return
     (the page script still owns open/close; this observes it)
   - logout confirm popup (preview pattern) with loading state
   - rail link names (aria-label/title from the hidden label)
   - toast live-region attributes
   - nav-click loading feedback on dashboard/sidebar/bottom-nav links
   - window.btAnnounce() aria-live helper for Ajax updates */
(function () {
  'use strict';
  var sidebar = document.getElementById('btSidebar');
  var menuBtn = document.getElementById('btMenuBtn');
  var content = document.querySelector('.bt-content');
  var bottomNav = document.querySelector('.bt-bottomnav');
  var mq = window.matchMedia ? window.matchMedia('(max-width: 860px)') : null;

  /* Rail links keep their name when the label is hidden. */
  document.querySelectorAll('.bt-nav .bt-link').forEach(function (a) {
    var label = a.querySelector('.bt-link-label');
    var text = label ? label.textContent.trim() : '';
    if (text) {
      if (!a.getAttribute('aria-label')) a.setAttribute('aria-label', text);
      if (!a.getAttribute('title')) a.setAttribute('title', text);
    }
  });

  /* Toasts announce themselves. */
  document.querySelectorAll('.toast').forEach(function (t) {
    t.setAttribute('role', 'status');
    t.setAttribute('aria-live', 'polite');
  });

  /* Ajax announcement helper. */
  var live = document.createElement('div');
  live.className = 'bd-sr-only';
  live.setAttribute('role', 'status');
  live.setAttribute('aria-live', 'polite');
  document.body.appendChild(live);
  window.btAnnounce = function (msg) {
    live.textContent = '';
    setTimeout(function () { live.textContent = msg; }, 30);
  };

  /* ── Drawer inert / trap / focus return ── */
  var drawerOpen = false;
  function setInert(el, on) {
    if (!el) return;
    if (on) { el.setAttribute('inert', ''); el.setAttribute('aria-hidden', 'true'); }
    else { el.removeAttribute('inert'); el.removeAttribute('aria-hidden'); }
  }
  function syncDrawer() {
    if (!sidebar) return;
    var mobile = mq ? mq.matches : false;
    var open = mobile && sidebar.classList.contains('is-open');
    if (open === drawerOpen) {
      if (!mobile) { setInert(content, false); setInert(bottomNav, false); setInert(sidebar, false); document.body.style.overflow = ''; }
      else if (!open) setInert(sidebar, true);
      return;
    }
    drawerOpen = open;
    if (open) {
      setInert(sidebar, false);
      setInert(content, true);
      setInert(bottomNav, true);
      document.body.style.overflow = 'hidden';
      var first = sidebar.querySelector('a[href], button:not([disabled]), input');
      if (first) first.focus();
    } else {
      setInert(content, false);
      setInert(bottomNav, false);
      if (mobile) setInert(sidebar, true);
      document.body.style.overflow = '';
      if (menuBtn) menuBtn.focus();
    }
  }
  if (sidebar && window.MutationObserver) {
    new MutationObserver(syncDrawer).observe(sidebar, { attributes: true, attributeFilter: ['class'] });
  }
  if (mq && mq.addEventListener) mq.addEventListener('change', syncDrawer);
  syncDrawer();
  document.addEventListener('keydown', function (e) {
    if (!drawerOpen || !sidebar) return;
    if (e.key === 'Escape') {
      sidebar.classList.remove('is-open');
      var scrim = document.getElementById('btScrim');
      if (scrim) scrim.hidden = true;
      if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
      syncDrawer();
      return;
    }
    if (e.key !== 'Tab') return;
    var items = Array.prototype.slice.call(
      sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])')
    ).filter(function (el) { return el.offsetParent !== null; });
    if (!items.length) return;
    var first = items[0], last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  });

  /* ── Logout confirm ── */
  var logoutUrl = '';
  var logoutLastFocus = null;
  var overlay = document.createElement('div');
  overlay.className = 'bd-modal-overlay bt-logout-overlay';
  overlay.hidden = true;
  overlay.innerHTML =
    '<div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="btLogoutTitle">' +
    '<span class="bd-modal-icon" style="background:#fdf3e3;color:#b45309"><span class="mi" aria-hidden="true">logout</span></span>' +
    '<p class="bd-modal-msg" id="btLogoutTitle">লগআউট করবেন?</p>' +
    '<div class="bd-modal-actions">' +
    '<button type="button" class="bd-btn bd-btn-ghost" id="btLogoutCancel">থাকুন</button>' +
    '<button type="button" class="bd-btn bd-btn-main" id="btLogoutGo"><span class="mi" aria-hidden="true">logout</span>লগআউট করুন</button>' +
    '</div></div>';
  document.body.appendChild(overlay);
  var cancelBtn = overlay.querySelector('#btLogoutCancel');
  var goBtn = overlay.querySelector('#btLogoutGo');
  function closeLogout() {
    overlay.hidden = true;
    document.body.style.overflow = '';
    if (logoutLastFocus && logoutLastFocus.focus) logoutLastFocus.focus();
  }
  cancelBtn.addEventListener('click', closeLogout);
  overlay.addEventListener('click', function (e) { if (e.target === overlay) closeLogout(); });
  document.addEventListener('keydown', function (e) {
    if (overlay.hidden) return;
    if (e.key === 'Escape') closeLogout();
    if (e.key === 'Tab') {
      var items = [cancelBtn, goBtn];
      var idx = items.indexOf(document.activeElement);
      e.preventDefault();
      items[(idx + (e.shiftKey ? items.length - 1 : 1)) % items.length].focus();
    }
  });
  goBtn.addEventListener('click', function () {
    if (goBtn.disabled) return;
    goBtn.disabled = true;
    cancelBtn.disabled = true;
    goBtn.classList.add('btn-busy');
    goBtn.setAttribute('aria-busy', 'true');
    goBtn.innerHTML = '<span class="bd-spinner" aria-hidden="true"></span>লগআউট হচ্ছে…';
    window.location.href = logoutUrl;
  });
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href*="logout"]') : null;
    if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    logoutUrl = a.href;
    logoutLastFocus = a;
    overlay.hidden = false;
    document.body.style.overflow = 'hidden';
    cancelBtn.focus();
  });

  /* ── Nav-click loading feedback (dashboard cards, sidebar,
        bottom nav, row/detail links) ── */
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target && e.target.closest
      ? e.target.closest('.svc-card, .bt-link, .bt-bottomnav a, .row-link, .sec-head .link, .sv-es-actions a')
      : null;
    if (!a || a.target === '_blank' || !a.getAttribute('href') || a.getAttribute('href') === '#') return;
    a.classList.add('is-nav-loading');
    a.setAttribute('aria-busy', 'true');
    window.btAnnounce('পেজ লোড হচ্ছে…');
    setTimeout(function () { a.classList.remove('is-nav-loading'); a.removeAttribute('aria-busy'); }, 8000);
  });
})();
