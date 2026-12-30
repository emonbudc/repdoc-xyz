/* ═══════════════════════════════════════════════════════════════
   Repdoc v4.0 — Progressive UI/UX Polish Helpers (Desktop + Mobile)
   - Desktop sticky sidebar Scroll-Spy
   - Floating Back-to-Top glass button
   - Keyboard Left/Right navigation for 70-service tabs
   - Non-destructive inline blur validation & submit guard
   ═══════════════════════════════════════════════════════════════ */
(function () {
  // 1. Desktop Sticky Sidebar Scroll-Spy
  const navLinks = Array.from(document.querySelectorAll('.rd-aside__nav a[href^="#"]'));
  if (navLinks.length && 'IntersectionObserver' in window) {
    const sections = navLinks
      .map(a => ({ a, el: document.querySelector(a.getAttribute('href')) }))
      .filter(item => item.el);

    const setActive = id => {
      navLinks.forEach(link => {
        const match = link.getAttribute('href') === '#' + id;
        link.classList.toggle('active', match);
        if (match) link.setAttribute('aria-current', 'true');
        else link.removeAttribute('aria-current');
      });
    };

    const obs = new IntersectionObserver(entries => {
      const visible = entries
        .filter(e => e.isIntersecting)
        .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
      if (visible.length) setActive(visible[0].target.id);
    }, { rootMargin: '-18% 0px -65% 0px', threshold: 0.01 });

    sections.forEach(s => obs.observe(s.el));
  }

  // 2. Floating Back-to-Top Glass Chip (Desktop + Mobile)
  const topBtn = document.createElement('button');
  topBtn.type = 'button';
  topBtn.className = 'rd-top-btn';
  const syncTopLabel = () => {
    const en = window.REPDOC_LANG === 'en' || document.documentElement.getAttribute('lang') === 'en';
    topBtn.setAttribute('aria-label', en ? 'Back to top' : 'উপরে ফিরে যান');
  };
  syncTopLabel();
  window.addEventListener('repdoc:langchange', syncTopLabel);
  topBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>';
  topBtn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
  document.body.appendChild(topBtn);

  let ticking = false;
  const toggleTop = () => {
    topBtn.classList.toggle('is-visible', window.scrollY > 560);
    ticking = false;
  };
  window.addEventListener('scroll', () => {
    if (!ticking) {
      ticking = true;
      requestAnimationFrame(toggleTop);
    }
  }, { passive: true });
  toggleTop();

  // 3. Keyboard arrow navigation & roving tabindex for role="tablist" (70-service tabs)
  const tabList = document.querySelector('.rd-tabs[role="tablist"]');
  if (tabList) {
    const tabs = Array.from(tabList.querySelectorAll('.rd-tab'));
    const syncTabs = activeTab => {
      tabs.forEach(t => {
        const sel = t === activeTab;
        t.setAttribute('aria-selected', sel ? 'true' : 'false');
        t.setAttribute('tabindex', sel ? '0' : '-1');
      });
    };
    tabs.forEach((tab, idx) => {
      tab.setAttribute('role', 'tab');
      tab.addEventListener('click', () => syncTabs(tab));
      tab.addEventListener('keydown', e => {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' && e.key !== 'Home' && e.key !== 'End') return;
        e.preventDefault();
        let next = idx;
        if (e.key === 'ArrowRight') next = (idx + 1) % tabs.length;
        else if (e.key === 'ArrowLeft') next = (idx - 1 + tabs.length) % tabs.length;
        else if (e.key === 'Home') next = 0;
        else if (e.key === 'End') next = tabs.length - 1;
        tabs[next].focus();
        tabs[next].click();
      });
    });
    syncTabs(tabs.find(t => t.classList.contains('active')) || tabs[0]);
  }

  // 4. Inline blur validation (never clears user input)
  function setFieldError(input, msg) {
    const field = input.closest('.rd-field') || input.parentElement;
    if (!field) return;
    let errEl = field.querySelector('.rd-field-err');
    if (!msg) {
      input.removeAttribute('aria-invalid');
      input.classList.remove('is-invalid');
      if (errEl) errEl.remove();
      return;
    }
    input.setAttribute('aria-invalid', 'true');
    input.classList.add('is-invalid');
    if (!errEl) {
      errEl = document.createElement('span');
      errEl.className = 'rd-field-err';
      errEl.setAttribute('role', 'alert');
      errEl.id = (input.id || 'fld') + '-err';
      input.setAttribute('aria-describedby', errEl.id);
      field.appendChild(errEl);
    }
    errEl.textContent = msg;
  }

  document.querySelectorAll('form input[type="email"]').forEach(inp => {
    inp.setAttribute('inputmode', 'email');
    inp.addEventListener('blur', () => {
      const v = inp.value.trim();
      if (!v) return setFieldError(inp, '');
      const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
      setFieldError(inp, ok ? '' : 'সঠিক ইমেইল ঠিকানা লিখুন।');
    });
  });

  document.querySelectorAll('form input[type="tel"]').forEach(inp => {
    inp.setAttribute('inputmode', 'tel');
    inp.addEventListener('blur', () => {
      const digits = inp.value.replace(/\D+/g, '');
      if (!digits) return setFieldError(inp, '');
      const ok = digits.length >= 10 && digits.length <= 15;
      setFieldError(inp, ok ? '' : 'সঠিক মোবাইল নম্বর দিন (যেমন: 01XXXXXXXXX)।');
    });
  });

  // 5. File upload info chip & 2MB hint (Entrepreneur/apply)
  const idDoc = document.getElementById('id_doc');
  if (idDoc) {
    const info = document.createElement('span');
    info.className = 'rd-file-meta';
    info.setAttribute('aria-live', 'polite');
    const anchor = idDoc.closest('.rd-file-drop') || idDoc;
    anchor.insertAdjacentElement('afterend', info);
    idDoc.addEventListener('change', () => {
      const f = idDoc.files && idDoc.files[0];
      if (!f) { info.textContent = ''; info.className = 'rd-file-meta'; return; }
      const kb = Math.round(f.size / 1024);
      const tooBig = f.size > 2 * 1024 * 1024;
      info.className = tooBig ? 'rd-file-meta is-err' : 'rd-file-meta is-ok';
      info.textContent = tooBig
        ? `⚠ ${f.name} (${(f.size / 1048576).toFixed(1)} MB) — সর্বোচ্চ ২ MB গ্রহণযোগ্য`
        : `✓ ${f.name} (${kb} KB)`;
    });
  }

  // 6. Double-submit guard for non-AJAX forms (forgot/apply)
  document.querySelectorAll('form').forEach(form => {
    if (form.id === 'loginForm' || form.getAttribute('onsubmit')) return;
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (!btn || btn.disabled) return;
      // Preserve form value & let native POST proceed after disabling double clicks
      setTimeout(() => {
        btn.disabled = true;
        btn.dataset.origText = btn.textContent;
        btn.textContent = 'অপেক্ষা করুন…';
      }, 20);
    });
  });
})();
