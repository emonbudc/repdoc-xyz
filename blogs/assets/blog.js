/* Repdoc Blog — dynamic layer (vanilla JS): live in-page filter,
   reading progress, back-to-top, TOC toggle + scrollspy, comment reply
   toggles. All content is server-rendered; this file only enhances.
   (Bento+Contemporary, 2026-12-06 — the scroll-reveal layer of the
   Editorial build is gone: the Bento design has no hidden states.) */
(function () {
  'use strict';

  /* live filter over the cards rendered on this page */
  var q = document.getElementById('blog-q');
  var cards = Array.prototype.slice.call(document.querySelectorAll('[data-blog-search]'));
  var empty = document.getElementById('blog-empty');
  if (q && cards.length) {
    q.addEventListener('input', function () {
      var needle = q.value.trim().toLowerCase();
      var vis = 0;
      cards.forEach(function (el) {
        var ok = !needle || el.getAttribute('data-blog-search').toLowerCase().indexOf(needle) !== -1 || el.textContent.toLowerCase().indexOf(needle) !== -1;
        el.classList.toggle('blog-hide', !ok);
        if (ok) vis++;
      });
      if (empty) empty.classList.toggle('blog-hide', vis > 0);
    });
  }

  /* progress bar + back-to-top — no forced reflow: the page height is
     measured once (and again on resize/load), scroll handling is
     rAF-throttled, reads only window.scrollY, and styles are written
     only when the rounded value actually changes. */
  var prog = document.getElementById('blog-progress');
  var topBtn = document.getElementById('blog-top-btn');
  var maxScroll = 0;
  function measure() { maxScroll = document.documentElement.scrollHeight - window.innerHeight; }
  var ticking = false, lastP = -1, lastShow = null;
  function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () {
      ticking = false;
      var y = window.scrollY || 0;
      var p = maxScroll > 0 ? Math.min(100, (y / maxScroll) * 100) : 0;
      var rp = Math.round(p * 10) / 10;
      if (prog && rp !== lastP) { lastP = rp; prog.style.width = rp + '%'; }
      var show = y > 500;
      if (topBtn && show !== lastShow) { lastShow = show; topBtn.classList.toggle('blog-show', show); }
    });
  }
  measure();
  addEventListener('resize', measure, { passive: true });
  addEventListener('load', measure);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (topBtn) topBtn.addEventListener('click', function () { scrollTo({ top: 0, behavior: 'smooth' }); });

  /* TOC toggle (collapsed by default) */
  var tocHead = document.querySelector('.blog-toc-head');
  if (tocHead) {
    tocHead.addEventListener('click', function () {
      var box = tocHead.closest('.blog-tocbox');
      if (!box) return;
      var closed = box.classList.toggle('blog-toc-closed');
      tocHead.setAttribute('aria-expanded', closed ? 'false' : 'true');
    });
  }

  /* TOC scrollspy */
  var tocLinks = document.querySelectorAll('.blog-tocbox a[href^="#blog-sec-"]');
  if (tocLinks.length && 'IntersectionObserver' in window) {
    var map = {};
    tocLinks.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var sio = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (e.isIntersecting) {
          tocLinks.forEach(function (a) { a.classList.remove('blog-on'); });
          var a = map[e.target.id];
          if (a) a.classList.add('blog-on');
        }
      });
    }, { rootMargin: '-20% 0px -70% 0px' });
    document.querySelectorAll('.blog-prose h2[id], .blog-prose h3[id]').forEach(function (h) { sio.observe(h); });
  }

  /* comment reply toggles */
  document.querySelectorAll('[data-blog-reply]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var form = document.getElementById('blog-reply-' + btn.getAttribute('data-blog-reply'));
      if (form) {
        form.classList.toggle('blog-hide');
        var ta = form.querySelector('textarea');
        if (ta && !form.classList.contains('blog-hide')) ta.focus();
      }
    });
  });
})();
