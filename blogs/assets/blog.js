/* Repdoc Blog — dynamic layer (vanilla JS): live in-page filter, scroll
   reveal, animated counters, reading progress, TOC scrollspy, back-to-top.
   All content is server-rendered; this file only enhances. */
(function () {
  'use strict';
  var bn = function (n) { return String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };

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

  /* scroll reveal — hidden states exist only under body.blog-js, so
     no-JS always shows everything. Fail-safe sweep: a row the observer
     has not revealed within 800ms (jump scroll, find-in-page, restore)
     is revealed anyway — no row may ever stay hidden. */
  document.body.classList.add('blog-js');
  var rvEls = Array.prototype.slice.call(document.querySelectorAll('.blog-rv'));
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!rvEls.length || reduceMotion || !('IntersectionObserver' in window)) {
    rvEls.forEach(function (el) { el.classList.add('blog-in'); });
    document.body.classList.remove('blog-js');
  } else {
    var revealSweep = function () {
      rvEls.forEach(function (el) {
        if (!el.classList.contains('blog-in') && el.getBoundingClientRect().top < window.innerHeight * 0.92) {
          el.classList.add('blog-in');
          if (rio) rio.unobserve(el);
        }
      });
    };
    var rio = new IntersectionObserver(function (es) {
      es.forEach(function (e, idx) {
        if (e.isIntersecting) {
          e.target.style.transitionDelay = (idx * 60) + 'ms';
          e.target.classList.add('blog-in');
          rio.unobserve(e.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.1 });
    rvEls.forEach(function (el) { rio.observe(el); });
    addEventListener('scroll', revealSweep, { passive: true });
    setTimeout(function () {
      rvEls.forEach(function (el) { el.classList.add('blog-in'); rio.unobserve(el); });
    }, 800);
    revealSweep();
  }

  /* animated counters (Bangla digits) */
  var counters = document.querySelectorAll('[data-blog-count]');
  if (counters.length && 'IntersectionObserver' in window) {
    var cio = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (!e.isIntersecting) return;
        var el = e.target, end = parseInt(el.getAttribute('data-blog-count'), 10) || 0, cur = 0;
        var t = setInterval(function () {
          cur += Math.max(1, Math.round(end / 26));
          if (cur >= end) { cur = end; clearInterval(t); }
          el.textContent = bn(cur) + '+';
        }, 32);
        cio.unobserve(el);
      });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { cio.observe(el); });
  }

  /* progress bar + back-to-top */
  var prog = document.getElementById('blog-progress');
  var topBtn = document.getElementById('blog-top-btn');
  function onScroll() {
    var h = document.documentElement;
    var max = h.scrollHeight - h.clientHeight;
    var p = max > 0 ? (h.scrollTop / max) * 100 : 0;
    if (prog) prog.style.width = p + '%';
    if (topBtn) topBtn.classList.toggle('blog-show', h.scrollTop > 500);
  }
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (topBtn) topBtn.addEventListener('click', function () { scrollTo({ top: 0, behavior: 'smooth' }); });

  /* TOC scrollspy */
  var tocLinks = document.querySelectorAll('.blog-toc a[href^="#blog-sec-"]');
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
    document.querySelectorAll('.blog-article h2[id], .blog-article h3[id]').forEach(function (h) { sio.observe(h); });
  }

  /* copy-link share button */
  var copyBtn = document.getElementById('blog-copy-link');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var url = copyBtn.getAttribute('data-url') || location.href;
      if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () {
          var old = copyBtn.innerHTML;
          copyBtn.innerHTML = '<span class="material-icons">check_circle</span> কপি হয়েছে';
          setTimeout(function () { copyBtn.innerHTML = old; }, 2000);
        });
      }
    });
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
