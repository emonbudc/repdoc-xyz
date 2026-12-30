/* ═══════════════════════════════════════════════════════════════
   Repdoc v4.0 — GSAP 5-Frame Hero Animation Controller
   Sequence:
     1. Mobile Scan        (laser sweeps NID + BDRIS cards)
     2. Draft Transfer     (data packet flies → AI popup opens)
     3. AI Diff Mark       (highlights spelling mismatch NID vs BDRIS)
     4. Cursor Pick & Fill (glides to NID, clicks, clicks Fill btn)
     5. Auto-Filled Form   (popup closes, fields fill w/ green checks)
   ═══════════════════════════════════════════════════════════════ */
(function () {
  const stage = document.getElementById('rdHeroStage');
  if (!stage) return;

  const statusText = document.getElementById('rdStageStatus');
  const frameBtns = Array.from(document.querySelectorAll('.rd-fnav-btn'));
  const playBtn = document.getElementById('rdPlayToggle');

  const LABELS = {
    bn: [
      '১/৫ · স্ক্যান',
      '২/৫ · খসড়া প্রাপ্ত',
      '৩/৫ · অমিল শনাক্ত',
      '৪/৫ · নির্বাচন ও ফিল',
      '৫/৫ · সম্পন্ন ✓',
    ],
    en: [
      '1/5 · Scan',
      '2/5 · Draft received',
      '3/5 · Diff flagged',
      '4/5 · Pick & fill',
      '5/5 · Done ✓',
    ],
  };

  // Frame anchor positions (in seconds) on the master GSAP timeline
  const FRAME_STARTS = [0.0, 2.3, 4.4, 6.7, 9.6];

  const progBar = stage.querySelector('.rd-stage-prog i');
  let currentIdx = 0;

  function activeLang() {
    if (window.REPDOC_LANG === 'en' || window.REPDOC_LANG === 'bn') return window.REPDOC_LANG;
    return document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'bn';
  }

  function setFrameUI(idx) {
    currentIdx = idx;
    const set = LABELS[activeLang()] || LABELS.bn;
    if (statusText) statusText.textContent = set[idx] || set[0];
    frameBtns.forEach((b, i) => {
      const active = i === idx;
      b.classList.toggle('active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }

  window.addEventListener('repdoc:langchange', () => setFrameUI(currentIdx));

  // Respect prefers-reduced-motion: show completed Form state immediately
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduceMotion || typeof window.gsap === 'undefined') {
    document.querySelectorAll('.rd-fbox').forEach(box => box.classList.add('filled'));
    setFrameUI(4);
    if (playBtn) playBtn.style.display = 'none';
    if (progBar) progBar.style.transform = 'scaleX(1)';
    const fbar = document.getElementById('rdFormFillBar');
    if (fbar) fbar.style.transform = 'scaleX(1)';
    const fcnt = document.getElementById('rdFillCount');
    if (fcnt) fcnt.textContent = '5/5';
    return;
  }

  const gsap = window.gsap;

  // Compact mobile mini-phone continuous laser loop
  const miniBeam = document.querySelector('.rd-hero-mobile-mini .mini-beam');
  if (miniBeam) {
    gsap.fromTo(miniBeam, { y: 0 }, { y: 74, duration: 1.4, ease: 'sine.inOut', repeat: -1, yoyo: true });
  }

  // Elements
  const phone = stage.querySelector('.rd-phone');
  const vf = stage.querySelector('.rd-vf');
  const scanCard = stage.querySelector('.rd-scan-card');
  const peekCard = stage.querySelector('.rd-doc-peek');
  const vfCorners = stage.querySelectorAll('.rd-vf-c');
  const ocrRows = stage.querySelectorAll('.rd-ocr-row');
  const ocrFill = document.getElementById('rdOcrFill');
  const ocrPct = document.getElementById('rdOcrPct');
  const scanFlash = stage.querySelector('.rd-scan-flash');
  const shutterRing = stage.querySelector('.rd-shutter-ring');
  const syncWait = stage.querySelector('.rd-sync-wait');
  const formFillBar = document.getElementById('rdFormFillBar');
  const fillCount = document.getElementById('rdFillCount');
  const beam = stage.querySelector('.rd-scan-beam');
  const pChips = stage.querySelectorAll('.rd-pchip');
  const packet = stage.querySelector('.rd-packet');
  const popup = stage.querySelector('.rd-popup');
  const diffBadge = stage.querySelector('.rd-diff-badge');
  const diffMarks = stage.querySelectorAll('.rd-mark-diff');
  const nidOpt = stage.querySelector('#docOptNid');
  const bdrisOpt = stage.querySelector('#docOptBdris');
  const pickTag = stage.querySelector('.rd-pick-tag');
  const fillBtn = stage.querySelector('.rd-fill-btn');
  const cursor = stage.querySelector('.rd-cursor');
  const ripple = stage.querySelector('.rd-ripple');
  const formBoxes = stage.querySelectorAll('.rd-fbox');
  const formVals = stage.querySelectorAll('.rd-fbox .fval');
  const formChks = stage.querySelectorAll('.rd-fbox .fchk');
  const donePill = stage.querySelector('.rd-form-done-pill');

  const ocrCounter = { v: 0 };

  function relPos(el, fx = 0.5, fy = 0.5) {
    const s = stage.getBoundingClientRect();
    const r = el.getBoundingClientRect();
    return {
      x: (r.left - s.left) + r.width * fx,
      y: (r.top - s.top) + r.height * fy,
    };
  }

  function beamSweepEnd() {
    if (!vf) return 86;
    return Math.max(54, vf.clientHeight - 28);
  }

  function resetVisuals() {
    formBoxes.forEach(b => b.classList.remove('filled'));
    nidOpt?.classList.remove('is-picked');
    bdrisOpt?.classList.remove('is-picked');
    ocrRows.forEach(r => r.classList.remove('is-ocr-active', 'is-ocr-done'));
    ocrCounter.v = 0;
    if (ocrPct) ocrPct.textContent = '0%';
    if (ocrFill) gsap.set(ocrFill, { scaleX: 0 });
    if (formFillBar) gsap.set(formFillBar, { scaleX: 0 });
    if (fillCount) fillCount.textContent = '0/5';
    stage.classList.remove('is-frame-scan');
    gsap.set([beam, packet, popup, diffBadge, pickTag, cursor, ripple, donePill, scanFlash, syncWait], { opacity: 0 });
    gsap.set(pChips, { opacity: 0, x: -6 });
    gsap.set(formVals, { opacity: 0, y: 4 });
    gsap.set(formChks, { opacity: 0, scale: 0.4 });
    gsap.set(diffMarks, { backgroundColor: 'transparent', color: '#0f172a' });
    gsap.set(popup, { scale: 0.92, y: 14 });
    gsap.set(phone, { scale: 1, y: 0 });
    gsap.set(beam, { y: 0 });
    if (scanCard) gsap.set(scanCard, { rotation: -2.6, scale: 0.95 });
    if (peekCard) gsap.set(peekCard, { rotation: 6, y: 0, opacity: 0.82 });
    if (vfCorners.length) gsap.set(vfCorners, { scale: 1.08, opacity: 0.72 });
    if (shutterRing) gsap.set(shutterRing, { scale: 1 });
  }

  const tl = gsap.timeline({
    repeat: -1,
    repeatDelay: 0.3,
    onRepeat: resetVisuals,
    onUpdate: () => {
      if (progBar) progBar.style.transform = `scaleX(${Math.min(1, tl.progress()).toFixed(4)})`;
    },
  });

  // ── FRAME 1: Optical Mobile Scan (0.0s → 2.3s) ───────────────
  tl.call(() => {
    resetVisuals();
    setFrameUI(0);
    stage.classList.add('is-frame-scan');
  }, null, 0.0)
    .to(phone, { y: -5, scale: 1.025, duration: 0.35, ease: 'power2.out' }, 0.04)
    .to(syncWait, { opacity: 1, duration: 0.25 }, 0.08)
    .to(vfCorners, { scale: 1, opacity: 1, duration: 0.32, ease: 'back.out(2)' }, 0.12)
    .to(scanCard, { rotation: 0, scale: 1, duration: 0.38, ease: 'power2.out' }, 0.14)
    .to(peekCard, { rotation: 4, y: -2, opacity: 0.95, duration: 0.38, ease: 'power2.out' }, 0.14)
    .set(beam, { opacity: 1, y: 0 }, 0.22)
    .to(beam, { y: () => beamSweepEnd(), duration: 0.98, ease: 'sine.inOut' }, 0.26)
    .to(ocrCounter, {
      v: 100,
      duration: 1.48,
      ease: 'power1.inOut',
      onUpdate: () => { if (ocrPct) ocrPct.textContent = `${Math.round(ocrCounter.v)}%`; },
    }, 0.28)
    .to(ocrFill, { scaleX: 1, duration: 1.48, ease: 'power1.inOut' }, 0.28)
    .call(() => ocrRows[0]?.classList.add('is-ocr-active'), null, 0.50)
    .call(() => { ocrRows[0]?.classList.replace('is-ocr-active', 'is-ocr-done'); ocrRows[1]?.classList.add('is-ocr-active'); }, null, 0.78)
    .call(() => { ocrRows[1]?.classList.replace('is-ocr-active', 'is-ocr-done'); ocrRows[2]?.classList.add('is-ocr-active'); }, null, 1.05)
    .to(beam, { y: 4, duration: 0.62, ease: 'sine.inOut' }, 1.24)
    .call(() => ocrRows[2]?.classList.replace('is-ocr-active', 'is-ocr-done'), null, 1.38)
    .to(pChips, { opacity: 1, x: 0, duration: 0.26, stagger: 0.14, ease: 'back.out(1.8)' }, 0.92)
    .to(shutterRing, { scale: 0.80, duration: 0.09 }, 1.72)
    .to(scanFlash, { opacity: 0.75, duration: 0.08 }, 1.74)
    .to(scanFlash, { opacity: 0, duration: 0.26 }, 1.82)
    .to(shutterRing, { scale: 1, duration: 0.18, ease: 'back.out(2)' }, 1.81)
    .to(beam, { opacity: 0, duration: 0.18 }, 1.92)
    .to(phone, { y: 0, scale: 1, duration: 0.30, ease: 'power2.inOut' }, 2.02);

  // ── FRAME 2: Draft Transfer → Laptop Popup (2.3s → 4.4s) ─────
  tl.call(() => {
    stage.classList.remove('is-frame-scan');
    setFrameUI(1);
  }, null, 2.3)
    .to(syncWait, { opacity: 0, duration: 0.2 }, 2.3)
    .set(packet, { opacity: 1, x: 0, y: 0, scale: 0.9 }, 2.35)
    .to(packet, { x: 158, y: -56, scale: 1.05, duration: 0.65, ease: 'power2.inOut' }, 2.4)
    .to(packet, { opacity: 0, scale: 0.6, duration: 0.2 }, 3.05)
    .to(popup, { opacity: 1, scale: 1, y: 0, duration: 0.48, ease: 'back.out(1.5)' }, 3.1);

  // ── FRAME 3: AI Analyze & Mark Mismatch (4.4s → 6.7s) ────────
  tl.call(() => setFrameUI(2), null, 4.4)
    .to(diffBadge, { opacity: 1, scale: 1, duration: 0.3, ease: 'back.out(2)' }, 4.5)
    .to(nidOpt.querySelector('.rd-mark-diff'), {
      backgroundColor: '#fef3c7', color: '#9a3412', duration: 0.35
    }, 4.7)
    .to(bdrisOpt.querySelector('.rd-mark-diff'), {
      backgroundColor: '#fee2e2', color: '#b91c1c', duration: 0.35
    }, 4.85)
    .to([nidOpt, bdrisOpt], {
      y: -2, duration: 0.2, yoyo: true, repeat: 1, stagger: 0.12, ease: 'power1.inOut'
    }, 5.25);

  // ── FRAME 4: Cursor Glide → Pick NID → Click Fill (6.7s → 9.6s)
  tl.call(() => {
    setFrameUI(3);
    const pStart = relPos(fillBtn, 0.8, 1.4);
    gsap.set(cursor, { x: pStart.x + 18, y: pStart.y + 10, opacity: 1 });
  }, null, 6.7)
    .to(cursor, {
      x: () => relPos(nidOpt, 0.56, 0.52).x,
      y: () => relPos(nidOpt, 0.56, 0.52).y,
      duration: 0.72,
      ease: 'power2.inOut',
    }, 6.8)
    .to(cursor, { scale: 0.82, duration: 0.1 }, 7.55)
    .call(() => {
      const p = relPos(nidOpt, 0.56, 0.52);
      gsap.set(ripple, { left: p.x, top: p.y, scale: 0.3, opacity: 0.9 });
      gsap.to(ripple, { scale: 1.5, opacity: 0, duration: 0.45, ease: 'power2.out' });
      nidOpt.classList.add('is-picked');
    }, null, 7.62)
    .to(cursor, { scale: 1, duration: 0.12 }, 7.68)
    .to(pickTag, { opacity: 1, scale: 1, duration: 0.24, ease: 'back.out(2)' }, 7.68)
    .to(cursor, {
      x: () => relPos(fillBtn, 0.55, 0.55).x,
      y: () => relPos(fillBtn, 0.55, 0.55).y,
      duration: 0.65,
      ease: 'power2.inOut',
    }, 8.15)
    .to(cursor, { scale: 0.80, duration: 0.1 }, 8.85)
    .to(fillBtn, { scale: 0.92, duration: 0.1 }, 8.85)
    .call(() => {
      const p = relPos(fillBtn, 0.55, 0.55);
      gsap.set(ripple, { left: p.x, top: p.y, scale: 0.3, opacity: 0.95 });
      gsap.to(ripple, { scale: 1.65, opacity: 0, duration: 0.48, ease: 'power2.out' });
    }, null, 8.92)
    .to([cursor, fillBtn], { scale: 1, duration: 0.12 }, 9.0)
    .to(cursor, { opacity: 0, duration: 0.25 }, 9.25);

  // ── FRAME 5: Popup Closes → Form Auto-Fills w/ Checks (9.6s → 13.5s)
  tl.call(() => setFrameUI(4), null, 9.6)
    .to(popup, { opacity: 0, scale: 0.86, y: 12, duration: 0.36, ease: 'power2.in' }, 9.62);

  formBoxes.forEach((box, idx) => {
    tl.call(() => {
      box.classList.add('filled');
      if (fillCount) fillCount.textContent = `${idx + 1}/5`;
    }, null, 9.95 + idx * 0.14);
  });

  tl.to(formFillBar, { scaleX: 1, duration: 0.72, ease: 'power2.out' }, 9.95)
    .to(formVals, { opacity: 1, y: 0, duration: 0.26, stagger: 0.14, ease: 'power2.out' }, 9.95)
    .to(formChks, { opacity: 1, scale: 1, duration: 0.26, stagger: 0.14, ease: 'back.out(2.2)' }, 10.02)
    .to(donePill, { opacity: 1, scale: 1, duration: 0.34, ease: 'back.out(1.8)' }, 10.95)
    .to({}, { duration: 2.3 }, 11.2);

  let paused = false;
  frameBtns.forEach((btn, idx) => {
    btn.addEventListener('click', () => {
      resetVisuals();
      if (idx >= 1) {
        gsap.set(pChips, { opacity: 1, x: 0 });
        if (scanCard) gsap.set(scanCard, { rotation: 0, scale: 1 });
        if (vfCorners.length) gsap.set(vfCorners, { scale: 1, opacity: 1 });
        ocrRows.forEach(r => r.classList.add('is-ocr-done'));
        if (ocrPct) ocrPct.textContent = '100%';
        if (ocrFill) gsap.set(ocrFill, { scaleX: 1 });
      }
      if (idx >= 2 && idx <= 3) gsap.set(popup, { opacity: 1, scale: 1, y: 0 });
      if (idx >= 3 && idx < 4) {
        gsap.set(diffBadge, { opacity: 1 });
        gsap.set(nidOpt.querySelector('.rd-mark-diff'), { backgroundColor: '#fef3c7', color: '#9a3412' });
        gsap.set(bdrisOpt.querySelector('.rd-mark-diff'), { backgroundColor: '#fee2e2', color: '#b91c1c' });
      }
      if (idx === 4 && paused) {
        formBoxes.forEach(b => b.classList.add('filled'));
        if (fillCount) fillCount.textContent = '5/5';
        if (formFillBar) gsap.set(formFillBar, { scaleX: 1 });
        gsap.set(formVals, { opacity: 1, y: 0 });
        gsap.set(formChks, { opacity: 1, scale: 1 });
        gsap.set(donePill, { opacity: 1, scale: 1 });
      }
      setFrameUI(idx);
      if (paused) tl.pause(idx === 4 ? 11.4 : FRAME_STARTS[idx]);
      else tl.play(FRAME_STARTS[idx]);
    });
  });

  if (playBtn) {
    playBtn.addEventListener('click', () => {
      paused = !paused;
      playBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      if (paused) {
        tl.pause();
        playBtn.setAttribute('aria-label', activeLang() === 'en' ? 'Play animation' : 'অ্যানিমেশন চালু করুন');
        playBtn.innerHTML = '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>';
      } else {
        tl.resume();
        playBtn.setAttribute('aria-label', activeLang() === 'en' ? 'Pause animation' : 'অ্যানিমেশন বিরতি দিন');
        playBtn.innerHTML = '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
      }
    });
  }
})();
