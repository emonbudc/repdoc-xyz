/* VWB Tools — shared shell enhancements.
   Modelled on the BDRIS Tools shell script (same drawer inert /
   trap / Esc / focus-return pattern), adapted for VWB:
   - rail toggle on #btRailBtn and #btCollapse, persisted as
     localStorage key `vwb-rail` ('1' / '0'); pages add a pre-paint
     inline script that reads that key — this file only syncs state.
   - drawer owned here: #btMenuBtn toggles the sidebar.
   - rail link names (aria-label / title from the hidden label).
   - nav-click loading feedback on sidebar + bottom-nav links. */
(function () {
  'use strict';

  var sidebar = document.getElementById('btSidebar');
  var menuBtn = document.getElementById('btMenuBtn');
  var railBtn = document.getElementById('btRailBtn');
  var collapseBtn = document.getElementById('btCollapse');
  var scrim = document.getElementById('btScrim');
  var content = document.querySelector('.bt-content');
  var bottomNav = document.querySelector('.bt-bottomnav');
  var mq = window.matchMedia ? window.matchMedia('(max-width: 860px)') : null;

  /* ── Rail toggle ── */
  function syncRailPressed() {
    if (!railBtn) return;
    railBtn.setAttribute('aria-pressed', document.documentElement.classList.contains('bt-rail') ? 'true' : 'false');
  }
  function toggleRail() {
    var on = document.documentElement.classList.toggle('bt-rail');
    try { window.localStorage.setItem('vwb-rail', on ? '1' : '0'); } catch (e) { /* storage unavailable; rail still toggles */ }
    syncRailPressed();
  }
  if (railBtn) railBtn.addEventListener('click', toggleRail);
  if (collapseBtn) collapseBtn.addEventListener('click', toggleRail);
  syncRailPressed();

  /* ── Rail links keep their name when the label is hidden. ── */
  document.querySelectorAll('.bt-nav .bt-link').forEach(function (a) {
    var label = a.querySelector('.bt-link-label');
    var text = label ? label.textContent.trim() : '';
    if (text) {
      if (!a.getAttribute('aria-label')) a.setAttribute('aria-label', text);
      if (!a.getAttribute('title')) a.setAttribute('title', text);
    }
  });

  /* ── Drawer inert / trap / focus return ── */
  var drawerOpen = false;
  function setInert(el, on) {
    if (!el) return;
    if (on) { el.setAttribute('inert', ''); el.setAttribute('aria-hidden', 'true'); }
    else { el.removeAttribute('inert'); el.removeAttribute('aria-hidden'); }
  }
  function closeDrawer() {
    if (!sidebar) return;
    sidebar.classList.remove('is-open');
    if (scrim) scrim.hidden = true;
    if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
    syncDrawer();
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
  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', function () {
      var open = sidebar.classList.toggle('is-open');
      if (scrim) scrim.hidden = !open;
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      syncDrawer();
    });
  }
  if (scrim) scrim.addEventListener('click', closeDrawer);
  if (sidebar && window.MutationObserver) {
    new MutationObserver(syncDrawer).observe(sidebar, { attributes: true, attributeFilter: ['class'] });
  }
  if (mq && mq.addEventListener) mq.addEventListener('change', syncDrawer);
  syncDrawer();
  document.addEventListener('keydown', function (e) {
    if (!drawerOpen || !sidebar) return;
    if (e.key === 'Escape') {
      closeDrawer();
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

  /* ── Nav-click loading feedback (sidebar + bottom nav) ── */
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target && e.target.closest
      ? e.target.closest('.bt-link, .bt-bottomnav a')
      : null;
    if (!a || a.target === '_blank' || !a.getAttribute('href') || a.getAttribute('href') === '#') return;
    a.classList.add('is-nav-loading');
    a.setAttribute('aria-busy', 'true');
    setTimeout(function () { a.classList.remove('is-nav-loading'); a.removeAttribute('aria-busy'); }, 8000);
  });
})();
