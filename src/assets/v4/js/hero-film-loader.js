/* ═══════════════════════════════════════════════════════════════
   Repdoc Hero Film — Adaptive Zero-Video Loader
   - Mobile (≤ 640px or touch ≤ 820px): loads ultra-light pure CSS
     3D showcase (hero-lite.js, ~2 KB gz, 0 video, 0 React).
   - Desktop: loads live 3D @remotion/player bundle (hero-film.js).
   ═══════════════════════════════════════════════════════════════ */
(function () {
  var isMobile = window.matchMedia && (
    window.matchMedia('(max-width: 640px)').matches ||
    (window.matchMedia('(max-width: 820px)').matches && window.matchMedia('(pointer: coarse)').matches)
  );
  var s = document.createElement('script');
  s.src = isMobile ? '/src/assets/v4/js/hero-lite.js?v=49' : '/src/assets/v4/js/hero-film.js?v=47';
  s.defer = true;
  document.body.appendChild(s);
})();
