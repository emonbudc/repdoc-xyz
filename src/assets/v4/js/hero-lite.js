/* ═══════════════════════════════════════════════════════════════
   Repdoc Hero Lite — Zero-Video, Zero-React Pure CSS 3D Showcase
   - Runs purely on GPU transform/opacity (0 rAF main-thread churn)
   - Full 5-step interactive workflow + live bilingual (বাং | EN)
   - ~2 KB gzipped vs 743 KB MP4 / 215 KB gz React bundle
   ═══════════════════════════════════════════════════════════════ */
(function () {
  var stage = document.getElementById('rdHeroStage');
  var mount = document.getElementById('rdHeroFilmMount');
  if (!stage || !mount) return;

  var STEP_MS = [2800, 2200, 2600, 2800, 3200];
  var TOTAL_MS = STEP_MS.reduce(function (a, b) { return a + b; }, 0);

  var COPY = {
    bn: {
      status: [
        '১/৫ · ডকুমেন্ট স্ক্যান',
        '২/৫ · খসড়া প্রেরণ',
        '৩/৫ · অমিল শনাক্ত',
        '৪/৫ · নির্বাচন ও ফিল',
        '৫/৫ · সম্পন্ন',
      ],
      scan: 'স্ক্যান',
      aiOcr: 'AI OCR',
      ocrLabel: 'OCR সম্পন্ন',
      nidName: 'রাশেদ ইসলাম',
      nidEn: 'Rashed Islam',
      bdrisName: 'রাসেদ ইসলাম',
      bdrisEn: 'Rased Islam',
      packet: 'JSON · ২টি ডকুমেন্ট ↗',
      formTitle: 'আবেদন ফর্ম',
      formStatus: ['স্ক্যানিং...', 'খসড়া প্রাপ্ত', 'বিশ্লেষণ...', 'ফিল হচ্ছে...', 'প্রস্তুত ✓'],
      labels: ['নাম (বাংলা)', 'Name (EN)', 'জন্মতারিখ', 'পিতার নাম', 'ঠিকানা'],
      vals: ['মোঃ রাশেদ ইসলাম', 'Md Rashed Islam', '12-04-1998', 'মোঃ করিম উদ্দিন', 'বালুয়া, সোনাতলা, বগুড়া'],
      aiTitle: 'AI বিশ্লেষণ',
      diffBadge: '২টি অমিল',
      nidOpt: 'NID',
      nidTag: 'প্রস্তাবিত',
      bdrisOpt: 'জন্ম সনদ',
      bdrisTag: 'ভিন্ন',
      picked: 'নির্বাচিত ✓',
      fillBtn: 'ফিল করুন →',
      doneToast: '৫/৫ ফিল্ড যাচাইকৃত · প্রস্তুত',
      pauseAria: 'অ্যানিমেশন বিরতি দিন',
      playAria: 'অ্যানিমেশন চালু করুন',
    },
    en: {
      status: [
        '1/5 · Document scan',
        '2/5 · Draft transfer',
        '3/5 · Mismatch detected',
        '4/5 · Pick & fill',
        '5/5 · Done',
      ],
      scan: 'Scan',
      aiOcr: 'AI OCR',
      ocrLabel: 'OCR complete',
      nidName: 'রাশেদ ইসলাম',
      nidEn: 'Rashed Islam',
      bdrisName: 'রাসেদ ইসলাম',
      bdrisEn: 'Rased Islam',
      packet: 'JSON · 2 docs ↗',
      formTitle: 'Application form',
      formStatus: ['Scanning...', 'Draft received', 'Analysing...', 'Filling...', 'Ready'],
      labels: ['Name (BN)', 'Name (EN)', 'Date of birth', "Father's name", 'Address'],
      vals: ['মোঃ রাশেদ ইসলাম', 'Md Rashed Islam', '12-04-1998', 'মোঃ করিম উদ্দিন', 'বালুয়া, সোনাতলা, বগুড়া'],
      aiTitle: 'AI Analysis',
      diffBadge: '2 mismatches',
      nidOpt: 'NID',
      nidTag: 'Suggested',
      bdrisOpt: 'Birth cert',
      bdrisTag: 'Differs',
      picked: 'Selected ✓',
      fillBtn: 'Auto-Fill →',
      doneToast: '5/5 fields verified · Ready',
      pauseAria: 'Pause animation',
      playAria: 'Play animation',
    },
  };

  var PAUSE_SVG = '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
  var PLAY_SVG = '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>';

  var statusEl = document.getElementById('rdStageStatus');
  var progEl = stage.querySelector('.rd-stage-prog i');
  var playBtn = document.getElementById('rdPlayToggle');
  var chapterBtns = Array.prototype.slice.call(document.querySelectorAll('.rd-fnav-btn'));
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function activeLang() {
    if (window.REPDOC_LANG === 'en' || window.REPDOC_LANG === 'bn') return window.REPDOC_LANG;
    return document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'bn';
  }

  function buildHTML(c) {
    var fields = c.labels.map(function (lbl, i) {
      var full = i === 4 ? ' is-full' : '';
      var mono = i === 2 ? ' rd-lite-mono' : '';
      return (
        '<div class="rd-lite-f' + full + '" style="--d:' + (i * 90) + 'ms">' +
          '<div class="rd-lite-f__top"><span class="rd-lite-fl"><i></i>' + lbl + '</span><span class="rd-lite-chk" aria-hidden="true">✓</span></div>' +
          '<div class="rd-lite-f__val' + mono + '">' +
            '<span class="rd-lite-skel"></span>' +
            '<span class="rd-lite-txt">' + c.vals[i] + '</span>' +
          '</div>' +
        '</div>'
      );
    }).join('');

    return (
      '<div class="rd-lite" data-step="0" aria-hidden="true">' +
        '<div class="rd-lite-bg"></div>' +

        // Layer 1: 3D Phone Optical Scanner
        '<div class="rd-lite-phone">' +
          '<div class="rd-lite-notch"></div>' +
          '<div class="rd-lite-phead"><b>Repdoc</b><span data-t="scan">' + c.scan + '</span></div>' +
          '<div class="rd-lite-vf">' +
            '<span class="rd-lite-pill"><i></i><span data-t="aiOcr">' + c.aiOcr + '</span></span>' +
            '<span class="rd-lite-c tl"></span><span class="rd-lite-c tr"></span>' +
            '<span class="rd-lite-c bl"></span><span class="rd-lite-c br"></span>' +
            '<div class="rd-lite-bdris">BDRIS</div>' +
            '<div class="rd-lite-nid">' +
              '<div class="rd-lite-nid__hd"><span>NID · BD</span><i></i></div>' +
              '<div class="rd-lite-nid__bd">' +
                '<div class="rd-lite-photo"></div>' +
                '<div class="rd-lite-rows">' +
                  '<div class="rd-lite-ocr r1">রাশেদ ইসলাম</div>' +
                  '<div class="rd-lite-ocr r2">Rashed Islam</div>' +
                  '<div class="rd-lite-ocr r3">12-04-1998</div>' +
                '</div>' +
              '</div>' +
              '<div class="rd-lite-bar"></div>' +
            '</div>' +
            '<div class="rd-lite-beam"></div>' +
          '</div>' +
          '<div class="rd-lite-pmeter"><div class="rd-lite-pbar"><i></i></div><span data-t="ocrLabel">' + c.ocrLabel + '</span></div>' +
        '</div>' +

        // Layer 2: Curved Transfer Arc & Payload Packet
        '<svg class="rd-lite-arc" viewBox="0 0 360 300" preserveAspectRatio="none">' +
          '<path class="rd-lite-arc__base" d="M110 170 Q175 68 232 118"/>' +
          '<path class="rd-lite-arc__flow" d="M110 170 Q175 68 232 118"/>' +
        '</svg>' +
        '<div class="rd-lite-packet" data-t="packet">' + c.packet + '</div>' +

        // Layer 3: Browser Application Form Workspace
        '<div class="rd-lite-browser">' +
          '<div class="rd-lite-bbar"><span class="rd-lite-dots"><i></i><i></i><i></i></span><span class="rd-lite-url">repdoc.xyz/form</span></div>' +
          '<div class="rd-lite-bbody">' +
            '<div class="rd-lite-bhd"><b data-t="formTitle">' + c.formTitle + '</b><span class="rd-lite-bstat" id="rdLiteBstat">' + c.formStatus[0] + '</span></div>' +
            '<div class="rd-lite-prog"><i></i></div>' +
            '<div class="rd-lite-fgrid">' + fields + '</div>' +
          '</div>' +

          // Overlay: AI Analysis & Side-by-Side Mismatch Picker
          '<div class="rd-lite-modal">' +
            '<div class="rd-lite-mhd"><span class="rd-lite-mtitle"><i>✦</i><span data-t="aiTitle">' + c.aiTitle + '</span> <em class="rd-lite-conf">92%</em></span><span class="rd-lite-diff" data-t="diffBadge">' + c.diffBadge + '</span></div>' +
            '<div class="rd-lite-opts">' +
              '<div class="rd-lite-opt is-nid">' +
                '<div class="rd-lite-opt__hd"><b><i></i><span data-t="nidOpt">' + c.nidOpt + '</span></b><em class="rd-lite-opt-tag" id="rdLiteNidTag">' + c.nidTag + '</em></div>' +
                '<div class="rd-lite-opt__ln"><span class="rd-lite-mk is-a">রাশেদ</span> ইসলাম</div>' +
                '<div class="rd-lite-opt__ln"><span class="rd-lite-mk is-a">Rashed</span> Islam</div>' +
                '<div class="rd-lite-opt__ln rd-lite-mono">12-04-1998</div>' +
              '</div>' +
              '<div class="rd-lite-opt is-bdris">' +
                '<div class="rd-lite-opt__hd"><b><i></i><span data-t="bdrisOpt">' + c.bdrisOpt + '</span></b><em data-t="bdrisTag">' + c.bdrisTag + '</em></div>' +
                '<div class="rd-lite-opt__ln"><span class="rd-lite-mk is-b">রাসেদ</span> ইসলাম</div>' +
                '<div class="rd-lite-opt__ln"><span class="rd-lite-mk is-b">Rased</span> Islam</div>' +
                '<div class="rd-lite-opt__ln rd-lite-mono">12-04-1998</div>' +
              '</div>' +
            '</div>' +
            '<div class="rd-lite-mfoot">' +
              '<span class="rd-lite-fbtn" data-t="fillBtn">' + c.fillBtn + '</span>' +
            '</div>' +
          '</div>' +
        '</div>' +

        // Layer 4: Cursor + Click Ripple + Completion Toast
        '<div class="rd-lite-ripple"></div>' +
        '<svg class="rd-lite-cursor" viewBox="0 0 24 24"><path d="M5 3l14 9-6.2 1.4L9.4 20 5 3z" fill="#0f172a" stroke="#fff" stroke-width="1.8" stroke-linejoin="round"/></svg>' +
        '<div class="rd-lite-toast"><i>✓</i><span data-t="doneToast">' + c.doneToast + '</span></div>' +
      '</div>'
    );
  }

  var lang = activeLang();
  mount.innerHTML = buildHTML(COPY[lang]);
  var root = mount.querySelector('.rd-lite');
  var bstatEl = mount.querySelector('#rdLiteBstat');
  var nidTagEl = mount.querySelector('#rdLiteNidTag');

  var step = reduceMotion ? 4 : 0;
  var paused = reduceMotion;
  var timer = null;

  function applyTexts() {
    var c = COPY[activeLang()] || COPY.bn;
    mount.querySelectorAll('[data-t]').forEach(function (el) {
      var k = el.getAttribute('data-t');
      if (c[k] != null) el.textContent = c[k];
    });
    mount.querySelectorAll('.rd-lite-fl').forEach(function (el, i) {
      if (c.labels[i]) el.innerHTML = '<i></i>' + c.labels[i];
    });
    if (bstatEl) bstatEl.textContent = c.formStatus[step] || c.formStatus[0];
    if (nidTagEl) nidTagEl.textContent = step >= 3 ? c.picked : c.nidTag;
    if (statusEl) statusEl.textContent = c.status[step] || c.status[0];
    syncPlayBtn();
  }

  function syncPlayBtn() {
    if (!playBtn) return;
    var c = COPY[activeLang()] || COPY.bn;
    playBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
    playBtn.setAttribute('aria-label', paused ? c.playAria : c.pauseAria);
    playBtn.innerHTML = paused ? PLAY_SVG : PAUSE_SVG;
  }

  function setStep(idx, restartTimer) {
    step = (idx + 5) % 5;
    // Force reflow cleanly only when restarting current step animations
    root.setAttribute('data-step', String(step));
    var c = COPY[activeLang()] || COPY.bn;
    if (statusEl) statusEl.textContent = c.status[step] || c.status[0];
    if (bstatEl) bstatEl.textContent = c.formStatus[step] || c.formStatus[0];
    if (nidTagEl) nidTagEl.textContent = step >= 3 ? c.picked : c.nidTag;
    chapterBtns.forEach(function (b, i) {
      var active = i === step;
      b.classList.toggle('active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (progEl) {
      var elapsed = 0;
      for (var i = 0; i <= step; i++) elapsed += STEP_MS[i];
      progEl.style.transition = paused ? 'none' : 'transform ' + STEP_MS[step] + 'ms linear';
      progEl.style.transform = 'scaleX(' + (elapsed / TOTAL_MS).toFixed(4) + ')';
    }
    if (timer) { clearTimeout(timer); timer = null; }
    if (restartTimer && !paused) {
      timer = setTimeout(function () { setStep(step + 1, true); }, STEP_MS[step]);
    }
  }

  stage.classList.add('is-lite-ready');
  setStep(step, !paused);
  syncPlayBtn();

  if (reduceMotion && playBtn) playBtn.style.display = 'none';

  chapterBtns.forEach(function (btn, idx) {
    btn.addEventListener('click', function () { setStep(idx, !paused); });
  });

  if (playBtn) {
    playBtn.addEventListener('click', function () {
      paused = !paused;
      root.classList.toggle('is-paused', paused);
      syncPlayBtn();
      if (paused) {
        if (timer) { clearTimeout(timer); timer = null; }
      } else {
        setStep(step, true);
      }
    });
  }

  window.addEventListener('repdoc:langchange', applyTexts);

  if (!reduceMotion && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      var visible = entries.some(function (en) { return en.isIntersecting; });
      if (!visible) {
        if (timer) { clearTimeout(timer); timer = null; }
        root.classList.add('is-paused');
      } else if (!paused) {
        root.classList.remove('is-paused');
        if (!timer) timer = setTimeout(function () { setStep(step + 1, true); }, STEP_MS[step]);
      }
    }, { threshold: 0.08 });
    io.observe(stage);
  }
})();
