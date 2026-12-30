/* ═══════════════════════════════════════════════════════════════
   Repdoc Hero Film — Smart Loader (Mobile H.264 / Desktop Remotion)
   - Mobile (≤ 640px or touch tablet ≤ 820px): mounts a hardware-
     decoded muted looping MP4 with 0 React/Remotion JS overhead.
   - Desktop: dynamically loads the live 3D @remotion/player bundle.
   ═══════════════════════════════════════════════════════════════ */
(function () {
  var stage = document.getElementById('rdHeroStage');
  var mount = document.getElementById('rdHeroFilmMount');
  if (!stage || !mount) return;

  var isMobile = window.matchMedia && (
    window.matchMedia('(max-width: 640px)').matches ||
    (window.matchMedia('(max-width: 820px)').matches && window.matchMedia('(pointer: coarse)').matches)
  );

  if (!isMobile) {
    var s = document.createElement('script');
    s.src = '/src/assets/v4/js/hero-film.js?v=47';
    s.defer = true;
    document.body.appendChild(s);
    return;
  }

  // Mobile hardware-decoded video mode (zero main-thread React/blur cost)
  var FPS = 30;
  var DURATION = 570;
  var CHAPTERS = [0, 130, 190, 280, 380];
  var LABELS = {
    bn: [
      '১/৫ · ডকুমেন্ট স্ক্যান',
      '২/৫ · খসড়া প্রেরণ',
      '৩/৫ · অমিল শনাক্ত',
      '৪/৫ · নির্বাচন ও ফিল',
      '৫/৫ · সম্পন্ন',
    ],
    en: [
      '1/5 · Document scan',
      '2/5 · Draft transfer',
      '3/5 · Mismatch detected',
      '4/5 · Pick & fill',
      '5/5 · Done',
    ],
  };
  var PAUSE_ICON = '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
  var PLAY_ICON = '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>';

  var statusEl = document.getElementById('rdStageStatus');
  var progEl = stage.querySelector('.rd-stage-prog i');
  var playBtn = document.getElementById('rdPlayToggle');
  var chapterBtns = Array.prototype.slice.call(document.querySelectorAll('.rd-fnav-btn'));
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var currentIdx = -1;
  var userPaused = reduceMotion;

  function activeLang() {
    if (window.REPDOC_LANG === 'en' || window.REPDOC_LANG === 'bn') return window.REPDOC_LANG;
    return document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'bn';
  }

  function chapterAt(sec) {
    var f = sec * FPS;
    var idx = 0;
    for (var i = 0; i < CHAPTERS.length; i++) if (f >= CHAPTERS[i]) idx = i;
    return idx;
  }

  function setChapterUI(idx) {
    currentIdx = idx;
    var lang = activeLang();
    var set = LABELS[lang] || LABELS.bn;
    if (statusEl) statusEl.textContent = set[idx] || set[0];
    chapterBtns.forEach(function (b, i) {
      var active = i === idx;
      b.classList.toggle('active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }

  function syncPlayBtn(paused) {
    if (!playBtn) return;
    var en = activeLang() === 'en';
    playBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
    playBtn.setAttribute('aria-label', paused ? (en ? 'Play animation' : 'অ্যানিমেশন চালু করুন') : (en ? 'Pause animation' : 'অ্যানিমেশন বিরতি দিন'));
    playBtn.innerHTML = paused ? PLAY_ICON : PAUSE_ICON;
  }

  if (reduceMotion) {
    setChapterUI(4);
    syncPlayBtn(true);
    if (playBtn) playBtn.style.display = 'none';
    if (progEl) progEl.style.transform = 'scaleX(1)';
    window.addEventListener('repdoc:langchange', function () { setChapterUI(4); });
    return;
  }

  var video = document.createElement('video');
  video.className = 'rd-stage-video';
  video.src = '/src/assets/v4/video/hero-film-m.mp4?v=47';
  video.poster = '/src/assets/v4/images/hero-film-poster-m.webp';
  video.muted = true;
  video.defaultMuted = true;
  video.loop = true;
  video.playsInline = true;
  video.setAttribute('muted', '');
  video.setAttribute('playsinline', '');
  video.setAttribute('loop', '');
  video.setAttribute('preload', 'metadata');
  video.setAttribute('aria-hidden', 'true');
  mount.appendChild(video);

  function markReady() { stage.classList.add('is-video-ready'); }
  video.addEventListener('loadeddata', markReady, { once: true });
  video.addEventListener('playing', function () { markReady(); syncPlayBtn(false); });
  video.addEventListener('pause', function () { syncPlayBtn(true); });

  video.addEventListener('timeupdate', function () {
    var dur = video.duration || (DURATION / FPS);
    if (progEl && dur > 0) {
      progEl.style.transform = 'scaleX(' + Math.min(1, video.currentTime / dur).toFixed(4) + ')';
    }
    var idx = chapterAt(video.currentTime);
    if (idx !== currentIdx) setChapterUI(idx);
  });

  chapterBtns.forEach(function (btn, idx) {
    btn.addEventListener('click', function () {
      var targetSec = CHAPTERS[idx] / FPS;
      try { video.currentTime = targetSec; } catch (e) {}
      setChapterUI(idx);
      if (progEl) progEl.style.transform = 'scaleX(' + Math.min(1, CHAPTERS[idx] / DURATION).toFixed(4) + ')';
      if (!userPaused) video.play().catch(function () {});
    });
  });

  if (playBtn) {
    playBtn.addEventListener('click', function () {
      if (video.paused) {
        userPaused = false;
        video.play().catch(function () {});
      } else {
        userPaused = true;
        video.pause();
      }
    });
  }

  window.addEventListener('repdoc:langchange', function () {
    setChapterUI(Math.max(0, currentIdx));
    syncPlayBtn(video.paused);
  });

  setChapterUI(0);
  syncPlayBtn(false);

  // Auto-pause when scrolled offscreen to save battery
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      var visible = entries.some(function (en) { return en.isIntersecting; });
      if (!visible && !video.paused) video.pause();
      else if (visible && !userPaused && video.paused) video.play().catch(function () {});
    }, { threshold: 0.08 });
    io.observe(stage);
  } else {
    video.play().catch(function () {});
  }
})();
