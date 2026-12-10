/* ── Icon helper ──
   The themed page loads the Material Icons font instead of the old
   SVG sprite, so dynamically added icons are injected as .mi spans.
   Callers keep using the legacy sprite ids; GEN_ICON_MAP translates. */
const GEN_ICON_MAP = {
    'i-spinner': 'autorenew',
    'i-check-circle': 'check_circle',
    'i-refresh': 'refresh',
    'i-circle': 'radio_button_unchecked',
    'i-trash': 'delete',
    'i-lock': 'lock'
};
function icon(name, extraClass) {
    const mi = GEN_ICON_MAP[name] || 'info';
    const spin = name === 'i-spinner' ? ' spin' : '';
    const extra = extraClass && extraClass !== 'spin' ? ' ' + extraClass : '';
    return '<span class="mi' + spin + extra + '" aria-hidden="true">' + mi + '</span>';
}

/* ── UX helpers (generator audit fixes, 2026-12-11) ── */
function genBnToEn(s) {
    return String(s == null ? '' : s).replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d));
}
function genEnToBn(s) {
    return String(s == null ? '' : s).replace(/[0-9]/g, d => '০১২৩৪৫৬৭৮৯'[+d]);
}

/* Field error: strong mark + message under the field + aria wiring.
   The gender error marks the pill group, not the hidden select. */
function genFieldError(el, msg) {
    if (!el) return;
    genClearFieldError(el);
    if (el.id === 'gender') {
        const group = document.querySelector('.gen-gender');
        if (group) group.classList.add('is-invalid');
    } else {
        el.classList.add('invalid');
    }
    el.setAttribute('aria-invalid', 'true');
    const box = el.closest('.field') || el.parentElement;
    if (!box) return;
    const err = document.createElement('span');
    err.className = 'field-err gen-field-err';
    err.id = (el.id || el.name) + '-err';
    err.setAttribute('role', 'alert');
    err.textContent = msg;
    box.appendChild(err);
    el.setAttribute('aria-describedby', err.id);
}
function genClearFieldError(el) {
    if (!el) return;
    el.classList.remove('invalid');
    if (el.id === 'gender') {
        const group = document.querySelector('.gen-gender');
        if (group) group.classList.remove('is-invalid');
    }
    el.removeAttribute('aria-invalid');
    const errId = el.getAttribute('aria-describedby');
    if (errId) {
        const err = document.getElementById(errId);
        if (err) err.remove();
        el.removeAttribute('aria-describedby');
    }
}
function genFocusField(el) {
    if (!el) return;
    const target = el.id === 'gender'
        ? (document.querySelector('.gen-gender [data-value]') || el)
        : el;
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(() => {
        try { target.focus({ preventScroll: true }); } catch (e) { target.focus(); }
    }, 250);
}

/* Server/network errors in Bangla — never raw English to the operator.
   Already-Bangla BDRIS validation text passes through unchanged. */
function genBnError(msg) {
    const m = String(msg || '');
    if (/captcha/i.test(m)) return 'ক্যাপচা মেলেনি বা মেয়াদ শেষ — নতুন ক্যাপচা দেওয়া হয়েছে, আবার চেষ্টা করুন।';
    if (/session expired/i.test(m)) return 'সেশন শেষ হয়ে গেছে — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    if (/authentication|login/i.test(m)) return 'লগইন সেশন শেষ — আবার লগইন করে চেষ্টা করুন।';
    if (/could not connect|failed to fetch|network/i.test(m)) return 'যাচাই সেবায় সংযোগ করা যায়নি — কিছুক্ষণ পর আবার চেষ্টা করুন।';
    if (/17 digits/i.test(m)) return 'নিবন্ধন নম্বর ১৭ অংকের হতে হবে।';
    if (/format/i.test(m)) return 'তারিখ সঠিকভাবে দিন।';
    if (/could not parse|structure/i.test(m)) return 'রেকর্ড পড়া যায়নি — আবার চেষ্টা করুন, সমস্যা থাকলে অ্যাডমিনকে জানান।';
    if (/not found|no record|no data/i.test(m)) return 'এই নম্বর ও তারিখে কোনো রেকর্ড পাওয়া যায়নি — তথ্য মিলিয়ে আবার চেষ্টা করুন।';
    if (/[\u0980-\u09FF]/.test(m)) return m;
    return 'যাচাই ব্যর্থ হয়েছে — তথ্য মিলিয়ে আবার চেষ্টা করুন।';
}

function genTrapTab(e, container) {
    const items = Array.prototype.slice.call(
        container.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])')
    ).filter(el => el.offsetParent !== null);
    if (!items.length) return;
    const first = items[0], last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
}

/* Custom confirm popup (BDRIS bd-modal pattern) — replaces native
   confirm(). Esc/backdrop cancels; focus returns to the opener. */
let genConfirmResolve = null;
let genConfirmLastFocus = null;
function genConfirm(msg, okLabel, opts) {
    opts = opts || {};
    return new Promise(resolve => {
        let overlay = document.getElementById('genConfirmPop');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'bd-modal-overlay';
            overlay.id = 'genConfirmPop';
            overlay.hidden = true;
            overlay.innerHTML =
                '<div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="genConfirmMsg">' +
                '<span class="bd-modal-icon" id="genConfirmIcon" style="background:#fdf3e3;color:#b45309"><span class="mi" aria-hidden="true">warning</span></span>' +
                '<p class="bd-modal-msg" id="genConfirmMsg"></p>' +
                '<div class="bd-modal-actions">' +
                '<button type="button" class="bd-btn bd-btn-ghost" id="genConfirmCancel">বাতিল</button>' +
                '<button type="button" class="bd-btn bd-btn-main" id="genConfirmOk"></button>' +
                '</div></div>';
            document.body.appendChild(overlay);
            overlay.querySelector('#genConfirmCancel').addEventListener('click', () => genCloseConfirm(false));
            overlay.querySelector('#genConfirmOk').addEventListener('click', () => genCloseConfirm(true));
            overlay.addEventListener('click', e => { if (e.target === overlay) genCloseConfirm(false); });
            document.addEventListener('keydown', e => {
                if (overlay.hidden) return;
                if (e.key === 'Escape') genCloseConfirm(false);
                if (e.key === 'Tab') genTrapTab(e, overlay);
            });
        }
        overlay.querySelector('#genConfirmMsg').textContent = msg;
        overlay.querySelector('#genConfirmOk').textContent = okLabel || 'নিশ্চিত করুন';
        overlay.querySelector('#genConfirmCancel').textContent = opts.cancelLabel || 'বাতিল';
        overlay.querySelector('#genConfirmIcon .mi').textContent = opts.icon || 'warning';
        genConfirmResolve = resolve;
        genConfirmLastFocus = document.activeElement;
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
        overlay.querySelector('#genConfirmCancel').focus();
    });
}
function genCloseConfirm(result) {
    const overlay = document.getElementById('genConfirmPop');
    if (overlay) overlay.hidden = true;
    document.body.style.overflow = '';
    if (genConfirmLastFocus && genConfirmLastFocus.focus) genConfirmLastFocus.focus();
    const resolve = genConfirmResolve;
    genConfirmResolve = null;
    if (resolve) resolve(result);
}

/* Verify button lock + captcha-ready gate */
let genVerifyBusy = false;
let genCaptchaReady = false;
function genVerifyBtn() { return document.querySelector('.gen-verify-btn'); }
function genSetVerifyBusy(busy) {
    genVerifyBusy = busy;
    const btn = genVerifyBtn();
    if (btn) {
        if (busy) {
            if (!btn.dataset.label) btn.dataset.label = btn.innerHTML;
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            btn.innerHTML = icon('i-spinner') + ' যাচাই হচ্ছে…';
        } else {
            btn.disabled = !genCaptchaReady;
            btn.removeAttribute('aria-busy');
            if (btn.dataset.label) btn.innerHTML = btn.dataset.label;
        }
    }
    const refreshBtn = document.querySelector('.gen-captcha-row .btn');
    if (refreshBtn) refreshBtn.disabled = busy;
}
function genSetCaptchaReady(ready) {
    genCaptchaReady = ready;
    const btn = genVerifyBtn();
    if (btn && !genVerifyBusy) btn.disabled = !ready;
}

/* Labels of required fields still empty after a verify fill */
function genEmptyRequiredLabels() {
    const labels = [];
    document.querySelectorAll('#' + GEN_FORM_ID + ' input[required], #' + GEN_FORM_ID + ' select[required]').forEach(f => {
        if (f.value) return;
        let label = f.getAttribute('aria-label') || '';
        if (!label && f.id === 'gender') label = 'লিঙ্গ';
        if (!label) {
            const lab = document.querySelector('label[for="' + f.id + '"]');
            label = lab ? lab.textContent.replace(/\s*\*\s*$/, '').trim() : f.id;
        }
        labels.push(label);
    });
    return labels;
}

document.addEventListener('DOMContentLoaded', () => {
    /* Date inputs: no future dates */
    const today = new Date().toISOString().split('T')[0];
    ['fetchDob', 'fetchDod', 'dob', 'dod', 'reg_date', 'issue_date'].forEach(id => {
        const el = document.getElementById(id);
        if (el && el.type === 'date') el.max = today;
    });

    /* Enter in the verify card runs the verify */
    ['fetchUbrn', 'fetchDob', 'fetchDod', 'fetchCaptchaInput'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); doDirectFetch(); }
        });
    });

    /* Gender pills: radiogroup keyboard (arrows/Home/End, one Tab stop) */
    const group = document.querySelector('.gen-gender');
    if (group) {
        const pills = Array.prototype.slice.call(group.querySelectorAll('[data-value]'));
        function syncTab() {
            const on = pills.findIndex(p => p.getAttribute('aria-checked') === 'true');
            pills.forEach((p, i) => { p.tabIndex = (i === (on >= 0 ? on : 0)) ? 0 : -1; });
        }
        syncTab();
        pills.forEach(p => p.addEventListener('click', () => setTimeout(syncTab, 0)));
        const sel = document.getElementById('gender');
        if (sel) sel.addEventListener('change', syncTab);
        group.addEventListener('keydown', e => {
            const idx = pills.indexOf(document.activeElement);
            if (idx < 0) return;
            let next = null;
            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') next = pills[(idx + 1) % pills.length];
            else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') next = pills[(idx - 1 + pills.length) % pills.length];
            else if (e.key === 'Home') next = pills[0];
            else if (e.key === 'End') next = pills[pills.length - 1];
            if (next) { e.preventDefault(); next.click(); next.focus(); }
        });
    }

    /* Logout confirm (BDRIS pattern) */
    document.addEventListener('click', e => {
        const a = e.target && e.target.closest ? e.target.closest('a[href*="logout"]') : null;
        if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        genConfirm('লগআউট করবেন?', 'লগআউট করুন', { icon: 'logout', cancelLabel: 'থাকুন' }).then(ok => {
            if (ok) window.location.href = a.href;
        });
    });
});

/* ── Progress bar ── */
function updateProgressBar() {
    const fields = document.querySelectorAll('#deathForm input[required], #deathForm select[required]');
    let filled = 0;
    fields.forEach(f => { if (f.value) filled++; });
    const pct = fields.length > 0 ? Math.round((filled / fields.length) * 100) : 0;
    const bar = document.getElementById('formProgress');
    if (!bar) return;
    bar.style.width = pct + '%';
    bar.style.background = pct < 30 ? 'var(--danger)' : pct < 70 ? 'var(--warning)' : 'var(--success)';
}

function refreshAll() {
    updateProgressBar();
}

/* ── Verify gate: nothing in the form is usable before a successful verify ── */
let formVerified = false;

function setFormLocked(locked) {
    formVerified = !locked;
    document.querySelectorAll('#deathForm input, #deathForm select, #deathForm textarea').forEach(el => {
        el.disabled = locked;
    });
    ['resetBtn', 'submitBtn', 'clearDraftBtn'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.disabled = locked;
    });
    const note = document.getElementById('formLockNote');
    if (note) note.style.display = locked ? 'flex' : 'none';
    const card = document.getElementById('formCard');
    if (card) card.hidden = locked;
    if (!locked) refreshAll();
}

/* ── Field validation ── */
document.querySelectorAll('#deathForm input[required], #deathForm select[required]').forEach(el => {
    el.addEventListener('blur', () => {
        el.classList.remove('valid');
        el.classList.toggle('invalid', !el.value);
        if (el.value) el.classList.add('valid');
        refreshAll();
    });
    el.addEventListener('input', () => {
        if (el.value) {
            genClearFieldError(el);
            el.classList.remove('invalid');
            el.classList.add('valid');
        } else {
            el.classList.remove('valid');
        }
        refreshAll();
    });
    el.addEventListener('change', refreshAll);
});

/* ── Stagger reveal ── */
document.addEventListener('DOMContentLoaded', () => {
    const groups = document.querySelectorAll('.form-group');
    groups.forEach((g, i) => {
        setTimeout(() => g.classList.add('revealed'), 60 + i * 35);
    });

    const today = new Date().toISOString().split('T')[0];
    if (!document.getElementById('reg_date').value) document.getElementById('reg_date').value = today;
    if (!document.getElementById('issue_date').value) document.getElementById('issue_date').value = today;

    refreshAll();
    setFormLocked(true);

    if (window.REPDOC_DEATH_DEMO) {
        startDemoMode(window.REPDOC_DEATH_DEMO);
    } else {
        restoreDraft();
        initDirectFetch();
    }

    setInterval(autoSaveDraft, 3000);
});

/* ── CSRF token adoption ──
   Tokens are single-use: every verified request rotates them and the
   fresh one returns in the X-CSRF-Token header. The verify call used to
   adopt it into the meta tag ONLY, leaving the form's hidden field two
   generations behind after a couple of verify attempts — the generate
   submit then died on the bare 403 page and the filled form was lost.
   Adopt into BOTH, every time. */
const GEN_FORM_ID = 'deathForm';
const GEN_API_URL = 'api/fetch-death.php';
const GEN_SS_KEY = 'repdocGenDeath';
const GEN_DRAFT_KEY = 'deathCertDraft';
let genBusy = false;

function adoptCsrfToken(tok) {
    if (!tok) return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.content = tok;
    document.querySelectorAll('input[name="csrf_token"]').forEach(f => { f.value = tok; });
}
function adoptCsrfFromResponse(resp) {
    if (resp && resp.headers) adoptCsrfToken(resp.headers.get('X-CSRF-Token'));
}
async function refreshCsrfToken() {
    try {
        const resp = await fetch(GEN_API_URL + '?action=csrf', { credentials: 'same-origin' });
        adoptCsrfFromResponse(resp);
        const data = await resp.json();
        if (data && data.ok && data.csrf_token) {
            adoptCsrfToken(data.csrf_token);
            return true;
        }
    } catch (e) {}
    return false;
}

/* ── In-page error popup (markup in index.php, BDRIS-form pattern) ──
   Focus trap, Esc/backdrop closes (error-popup rule), focus returns
   to the opener on close. */
let genPopRetry = null;
let genPopLastFocus = null;
function showGenPop(msg, onRetry) {
    const pop = document.getElementById('genErrPop');
    const msgEl = document.getElementById('genErrPopMsg');
    const btn = document.getElementById('genErrPopBtn');
    if (!pop || !msgEl || !btn) { alert(msg); return; }
    msgEl.textContent = msg;
    genPopRetry = (typeof onRetry === 'function') ? onRetry : null;
    btn.textContent = genPopRetry ? 'আবার চেষ্টা করুন' : 'ঠিক আছে';
    genPopLastFocus = document.activeElement;
    pop.hidden = false;
    document.body.style.overflow = 'hidden';
    btn.focus();
}
function closeGenPop() {
    const pop = document.getElementById('genErrPop');
    if (pop) pop.hidden = true;
    document.body.style.overflow = '';
    if (genPopLastFocus && genPopLastFocus.focus) genPopLastFocus.focus();
}
(function () {
    const pop = document.getElementById('genErrPop');
    const btn = document.getElementById('genErrPopBtn');
    if (!pop || !btn) return;
    btn.addEventListener('click', () => {
        const fn = genPopRetry;
        genPopRetry = null;
        closeGenPop();
        if (fn) fn();
    });
    pop.addEventListener('click', e => { if (e.target === pop) closeGenPop(); });
    document.addEventListener('keydown', e => {
        if (pop.hidden) return;
        if (e.key === 'Escape') closeGenPop();
        if (e.key === 'Tab') genTrapTab(e, pop);
    });
})();

/* ── Session safety net (sessionStorage) ──
   The localStorage draft is the cross-visit store; this per-tab copy is
   the disaster net: it survives any in-tab navigation (e.g. an error
   page) and quietly refills fields that come back empty. Cleared on a
   successful generate and whenever the operator wipes the draft. */
function ssSaveDraft() {
    try {
        const form = document.getElementById(GEN_FORM_ID);
        if (!form) return;
        const data = {};
        form.querySelectorAll('input, select, textarea').forEach(f => {
            if (!f.name || f.name === 'csrf_token') return;
            data[f.name] = f.type === 'checkbox' ? (f.checked ? '1' : '0') : f.value;
        });
        sessionStorage.setItem(GEN_SS_KEY, JSON.stringify(data));
    } catch (e) {}
}
function ssRestoreDraft() {
    try {
        const raw = sessionStorage.getItem(GEN_SS_KEY);
        if (!raw) return;
        const data = JSON.parse(raw);
        const form = document.getElementById(GEN_FORM_ID);
        if (!form) return;
        Object.keys(data).forEach(name => {
            const f = form.querySelector('[name="' + name + '"]');
            if (!f) return;
            if (f.type === 'checkbox') { f.checked = data[name] === '1'; }
            else if (!f.value && data[name]) {
                f.value = data[name];
                f.dispatchEvent(new Event('change'));
            }
        });
    } catch (e) {}
}
function ssClearDraft() {
    try { sessionStorage.removeItem(GEN_SS_KEY); } catch (e) {}
}
document.addEventListener('DOMContentLoaded', ssRestoreDraft);
(function () {
    const form = document.getElementById(GEN_FORM_ID);
    if (!form) return;
    form.addEventListener('input', ssSaveDraft);
    form.addEventListener('change', ssSaveDraft);
})();

/* ── Generate submit: CSRF preflight + NATIVE submit ──
   output.php does not return a PDF file — it returns the certificate
   HTML page, and that page's own scripts (jspdf + pdf-export.js) run
   in the browser to render and download the PDF. That only works when
   output.php loads at its REAL URL in this tab; the fetch+blob detour
   from the CSRF fix left the result tab blank white, so the form
   submits natively again, exactly as it did before that fix.
   The CSRF recovery survives as a PREFLIGHT: before the native submit
   the page GETs ?action=csrf, which returns the session's CURRENT
   token without rotating it, and adopts it into the hidden field — a
   stale token therefore never reaches output.php, and the bare 403
   page never eats the filled form. If the preflight itself fails the
   session is dead: the popup says so and the form stays on screen.
   The sessionStorage draft (saved on every input and again in the
   submit handler) is the safety net if a native submit ever does land
   on an error page: coming back refills the fields. */
let genPreflightOk = false;
function genSetBusy(busy) {
    genBusy = busy;
    const btn = document.getElementById('submitBtn');
    if (btn) btn.disabled = busy || !formVerified;
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.style.display = busy ? 'flex' : 'none';
}
async function preflightNativeSubmit() {
    if (genBusy) return;
    genSetBusy(true);
    let ok = false;
    try { ok = await refreshCsrfToken(); } catch (e) {}
    if (!ok) {
        genSetBusy(false);
        showGenPop('সেশন শেষ হয়ে গেছে — আবার লগইন করুন।', null);
        return;
    }
    genPreflightOk = true;
    const form = document.getElementById(GEN_FORM_ID);
    // requestSubmit() re-fires the submit handlers; genPreflightOk
    // tells them to let this one through to the browser untouched.
    if (form.requestSubmit) form.requestSubmit();
    else form.submit();
}

/* ── Submit (CSRF preflight, then native — see the block above) ── */
document.getElementById('deathForm').addEventListener('submit', (e) => {
    if (genPreflightOk) {
        // Preflight passed — let the browser submit natively to
        // output.php (its real URL, where the PDF export runs). The
        // localStorage draft is dropped, as before; the sessionStorage
        // net is kept so a landing on an error page loses nothing.
        genPreflightOk = false;
        try { localStorage.removeItem(GEN_DRAFT_KEY); } catch (err) {}
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) overlay.style.display = 'flex';
        return;
    }
    e.preventDefault();
    if (!formVerified) {
        const note = document.getElementById('formLockNote');
        if (note) {
            note.style.display = 'flex';
            note.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return;
    }
    if (genBusy) return;
    const fields = document.querySelectorAll('#deathForm input[required], #deathForm select[required]');
    let firstBad = null;
    fields.forEach(f => {
        genClearFieldError(f);
        if (!f.value) {
            f.classList.remove('valid');
            genFieldError(f, 'এই ঘরটি পূরণ করুন।');
            if (!firstBad) firstBad = f;
        }
    });
    if (firstBad) {
        genFocusField(firstBad);
        return;
    }
    ssSaveDraft();
    preflightNativeSubmit();
});

/* ── Auto-save Draft (localStorage) ── */
function autoSaveDraft() {
    const fields = document.querySelectorAll('#deathForm input, #deathForm select');
    const data = {};
    fields.forEach(f => { data[f.id || f.name] = f.value; });
    const json = JSON.stringify(data);
    if (window._genLastDraft === json) return;
    window._genLastDraft = json;
    localStorage.setItem('deathCertDraft', json);
    const indicator = document.getElementById('saveIndicator');
    if (!indicator) return;
    indicator.className = 'save-indicator saved';
    indicator.innerHTML = icon('i-check-circle') + ' খসড়া সংরক্ষিত ' + new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
    clearTimeout(indicator._timeout);
    indicator._timeout = setTimeout(() => {
        indicator.className = 'save-indicator';
        indicator.innerHTML = icon('i-circle') + ' স্বয়ংক্রিয় সংরক্ষণ প্রস্তুত';
    }, 3000);
}

function restoreDraft() {
    const saved = localStorage.getItem('deathCertDraft');
    if (!saved) return;
    try {
        const data = JSON.parse(saved);
        window._genLastDraft = saved;
        let restored = 0;
        for (const [id, val] of Object.entries(data)) {
            if (!val) continue;
            const el = document.getElementById(id);
            if (el) {
                el.value = val;
                el.dispatchEvent(new Event('input'));
                restored++;
            }
        }
        if (restored > 0) {
            const indicator = document.getElementById('saveIndicator');
            indicator.className = 'save-indicator saved';
            indicator.innerHTML = icon('i-refresh') + ' খসড়া ফিরিয়ে আনা হয়েছে (' + restored + ' টি ঘর)';
            setTimeout(() => {
                indicator.className = 'save-indicator';
                indicator.innerHTML = icon('i-circle') + ' স্বয়ংক্রিয় সংরক্ষণ প্রস্তুত';
            }, 4000);
            refreshAll();
        }
    } catch(e) {}
}

/* ── Reset ── */
document.getElementById('resetBtn').addEventListener('click', async () => {
    const okGo = await genConfirm('ফর্মটি রিসেট করবেন? সব ঘরের তথ্য মুছে যাবে।', 'রিসেট করুন');
    if (okGo) {
        document.getElementById('deathForm').reset();
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('reg_date').value = today;
        document.getElementById('issue_date').value = today;
        document.querySelectorAll('#deathForm input, #deathForm select').forEach(i => { i.classList.remove('invalid'); i.classList.remove('valid'); genClearFieldError(i); });
        localStorage.removeItem('deathCertDraft');
        ssClearDraft();
        window._genLastDraft = null;
        const genderSel = document.getElementById('gender');
        if (genderSel) genderSel.dispatchEvent(new Event('change'));
        refreshAll();
        updateDodText();
    }
});

/* ── Date of death → text ── */
function convertYearToText(year) {
    if (year >= 2000 && year < 3000) {
        const rem = year % 1000;
        if (rem === 0) return 'Two Thousand';
        return `Two Thousand ${numToText(rem)}`;
    }
    if (year >= 1900 && year < 2000) {
        const tens = year % 100;
        return tens === 0 ? 'Nineteen Hundred' : `Nineteen Hundred ${numToText(tens)}`;
    }
    const th = Math.floor(year / 1000), rem = year % 1000;
    return rem === 0 ? `${numToText(th)} Thousand` : `${numToText(th)} Thousand ${numToText(rem)}`;
}
function numToText(n) {
    const units = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    const tens2 = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
    if (n === 0) return 'Zero';
    if (n < 20)  return units[n];
    if (n < 100) { const t=Math.floor(n/10),u=n%10; return u===0?tens2[t]:`${tens2[t]} ${units[u]}`; }
    if (n < 1000){ const h=Math.floor(n/100),r=n%100; return r===0?`${units[h]} Hundred`:`${units[h]} Hundred ${numToText(r)}`; }
    const th=Math.floor(n/1000),r=n%1000;
    return r===0?`${numToText(th)} Thousand`:`${numToText(th)} Thousand ${numToText(r)}`;
}

function updateDodText() {
    const dodEl  = document.getElementById('dod');
    const dodtEl = document.getElementById('dodt');
    if (!dodEl || !dodtEl) return;
    if (!dodEl.value) { dodtEl.value = ''; return; }
    const [y, m, d] = dodEl.value.split('-').map(Number);
    const ordinals = ['First','Second','Third','Fourth','Fifth','Sixth','Seventh','Eighth','Ninth','Tenth',
        'Eleventh','Twelfth','Thirteenth','Fourteenth','Fifteenth','Sixteenth','Seventeenth',
        'Eighteenth','Nineteenth','Twentieth','Twenty First','Twenty Second','Twenty Third',
        'Twenty Fourth','Twenty Fifth','Twenty Sixth','Twenty Seventh','Twenty Eighth',
        'Twenty Ninth','Thirtieth','Thirty First'];
    const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    dodtEl.value = `${ordinals[d-1]} of ${months[m-1]} ${convertYearToText(y)}`;
    refreshAll();
}

/* ── Direct Fetch (BDRIS UDRN verification) ── */
let fetchSessionActive = false;

/* Captcha recovery (V2 rule, now all generators): if the captcha
   fails to load for any reason, bring a fresh one automatically —
   one automatic retry per load cycle. */
let captchaAutoRetried = false;
function autoRetryCaptchaOnce(statusEl) {
    if (captchaAutoRetried) return;
    captchaAutoRetried = true;
    statusEl.innerHTML += ' — নতুন ক্যাপচা আনা হচ্ছে…';
    setTimeout(() => { fetchSessionActive = false; initDirectFetch(); }, 2000);
}

async function initDirectFetch(keepStatus = false) {
    if (fetchSessionActive) return;
    const statusEl = document.getElementById('fetchStatus');
    genSetCaptchaReady(false);
    if (!keepStatus) {
        statusEl.style.display = 'block';
        statusEl.innerHTML = icon('i-spinner','spin') + ' CAPTCHA লোড হচ্ছে…';
        statusEl.style.color = 'var(--text-muted)';
    }

    try {
        const resp = await fetch('api/fetch-death.php?action=init');
        const data = await resp.json();
        if (!data.ok) {
            statusEl.style.display = 'block';
            statusEl.innerHTML = genBnError(data.error || 'Failed to load captcha');
            statusEl.style.color = 'var(--danger)';
            autoRetryCaptchaOnce(statusEl);
            return;
        }
        document.getElementById('fetchCaptchaImg').src = 'data:' + (data.captcha_mime || 'image/png') + ';base64,' + data.captcha_base64;
        document.getElementById('fetchCaptchaToken').value = data.captcha_token;
        fetchSessionActive = true;
        captchaAutoRetried = false;
        genSetCaptchaReady(true);
        if (!keepStatus) statusEl.style.display = 'none';
    } catch (err) {
        statusEl.style.display = 'block';
        statusEl.innerHTML = 'নেটওয়ার্ক সমস্যায় ক্যাপচা আনা যায়নি — সংযোগ যাচাই করুন।';
        statusEl.style.color = 'var(--danger)';
        autoRetryCaptchaOnce(statusEl);
    }
}

async function refreshCaptcha(keepStatus = false, focusMode = false) {
    fetchSessionActive = false;
    captchaAutoRetried = false;
    genSetCaptchaReady(false);
    const statusEl = document.getElementById('fetchStatus');
    if (!keepStatus) {
        statusEl.style.display = 'block';
        statusEl.innerHTML = icon('i-spinner','spin') + ' CAPTCHA Refresh হচ্ছে…';
        statusEl.style.color = 'var(--text-muted)';
    }
    const cap = document.getElementById('fetchCaptchaInput');
    cap.value = '';
    genClearFieldError(cap);
    await initDirectFetch(keepStatus);
    /* Keyboard flow: a manual refresh always lands in the captcha
       input; auto-refresh after a failed verify does too, but only
       while the user is still in the verify card (or focus fell to
       body when the verify button disabled) — never steal focus
       from the certificate form or another field. */
    if (genCaptchaReady && focusMode) {
        const ae = document.activeElement;
        const inVerify = !ae || ae === document.body ||
            !!(ae.closest && ae.closest('section[aria-label="তথ্য যাচাই"]'));
        if (focusMode === true || inVerify) cap.focus();
    }
}

/* Accept ISO (YYYY-MM-DD), dd/mm/yyyy and dd Mon yyyy. Returns YYYY-MM-DD. */
function parseAnyDate(str) {
    if (!str) return '';
    const iso = String(str).match(/\b(\d{4})-(\d{2})-(\d{2})\b/);
    if (iso) return `${iso[1]}-${iso[2]}-${iso[3]}`;
    const dmy = String(str).match(/\b(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})\b/);
    if (dmy) return `${dmy[3]}-${dmy[2].padStart(2,'0')}-${dmy[1].padStart(2,'0')}`;
    const mm = {
        jan:1,feb:2,mar:3,apr:4,may:5,jun:6,jul:7,aug:8,sep:9,oct:10,nov:11,dec:12
    };
    const txt = String(str).match(/\b(\d{1,2})\s+([A-Za-z]{3,9})\s+(\d{4})\b/);
    if (txt) {
        const m = mm[txt[2].slice(0,3).toLowerCase()];
        return m ? `${txt[3]}-${String(m).padStart(2,'0')}-${txt[1].padStart(2,'0')}` : '';
    }
    return '';
}

function fillDeathRecord(r, fallbackDod) {
    let filled = 0;

    function setVal(id, val) {
        if (!val) return;
        const el = document.getElementById(id);
        if (!el) return;
        el.value = val;
        el.dispatchEvent(new Event('input'));
        el.dispatchEvent(new Event('change'));
        filled++;
    }

    setVal('death_registration_number', r.drn || '');
    setVal('name_bn', r.name_bn || '');
    setVal('name_en', r.name_en || '');
    setVal('mother_name_bn', r.mother_name_bn || '');
    setVal('mother_name_en', r.mother_name_en || '');
    setVal('mother_nat_bn', r.mother_nat_bn || 'বাংলাদেশী');
    setVal('mother_nat_en', r.mother_nat_en || 'Bangladeshi');
    setVal('father_name_bn', r.father_name_bn || '');
    setVal('father_name_en', r.father_name_en || '');
    setVal('father_nat_bn', r.father_nat_bn || 'বাংলাদেশী');
    setVal('father_nat_en', r.father_nat_en || 'Bangladeshi');
    setVal('pod_bn', r.pod_bn || '');
    setVal('pod_en', r.pod_en || '');
    setVal('cause_bn', r.cause_bn || '');
    setVal('cause_en', r.cause_en || '');

    const dobParsed = parseAnyDate(r.dob);
    if (dobParsed) setVal('dob', dobParsed);

    const dodParsed = parseAnyDate(r.dod) || fallbackDod;
    if (dodParsed) {
        const el = document.getElementById('dod');
        el.value = dodParsed;
        el.dispatchEvent(new Event('change'));
        updateDodText();
        filled++;
    }

    if (r.sex) {
        const el = document.getElementById('gender');
        const v = String(r.sex).toUpperCase();
        el.value = (v.indexOf('THIRD') !== -1 || v.indexOf('তৃতীয়') !== -1) ? 'Third Gender' : (v.indexOf('MALE') !== -1 && v.indexOf('FE') === -1) ? 'Male' : 'Female';
        el.dispatchEvent(new Event('change'));
        filled++;
    }

    const regParsed = parseAnyDate(r.reg_date);
    const issParsed = parseAnyDate(r.issue_date);
    if (regParsed) setVal('reg_date', regParsed);
    if (issParsed) setVal('issue_date', issParsed);

    if (r.reg_office) {
        setVal('nibkar', r.reg_office);
    }

    refreshAll();
    return filled;
}

function startDemoMode(record) {
    const filled = fillDeathRecord(record, record.dod);

    const verify = document.querySelector('.verify-card');
    if (verify) verify.style.display = 'none';

    setFormLocked(false);

    const card = document.getElementById('formCard');
    if (card && !document.getElementById('demoNotice')) {
        const notice = document.createElement('div');
        notice.id = 'demoNotice';
        notice.className = 'bulk-status';
        notice.style.cssText = 'display:block;margin:16px 0 0;color:var(--success)';
        notice.innerHTML = icon('i-check-circle') + ' ডেমো রেকর্ড লোড হয়েছে — যাচাই ছাড়াই সম্পাদনা করে সনদ তৈরি করুন।';
        card.insertBefore(notice, card.firstChild);
    }

    setTimeout(() => {
        document.getElementById('deathForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, 400);
}

/* Clear the form before filling a freshly verified record, so no
   previous person's draft values survive in fields the record
   does not supply. form.reset() restores the HTML defaults
   (office/thana/reg code/nationality). */
function genClearFormForRecord() {
    const form = document.getElementById(GEN_FORM_ID);
    form.reset();
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('reg_date').value = today;
    document.getElementById('issue_date').value = today;
    document.querySelectorAll('#' + GEN_FORM_ID + ' input, #' + GEN_FORM_ID + ' select').forEach(i => {
        i.classList.remove('invalid');
        i.classList.remove('valid');
        genClearFieldError(i);
    });
    const genderSel = document.getElementById('gender');
    if (genderSel) genderSel.dispatchEvent(new Event('change'));
    try { localStorage.removeItem(GEN_DRAFT_KEY); } catch (e) {}
    ssClearDraft();
    window._genLastDraft = null;
    updateDodText();
}

async function doDirectFetch() {
    if (genVerifyBusy) return;
    const udrnEl = document.getElementById('fetchUbrn');
    const dodEl = document.getElementById('fetchDod');
    const capEl = document.getElementById('fetchCaptchaInput');
    const statusEl = document.getElementById('fetchStatus');
    const udrn = genBnToEn(udrnEl.value).replace(/\D/g, '');
    udrnEl.value = udrn;
    const dod = dodEl.value.trim();
    const captcha = genBnToEn(capEl.value).trim();
    capEl.value = captcha;

    [udrnEl, dodEl, capEl].forEach(genClearFieldError);
    let firstBad = null;
    if (!udrn) { genFieldError(udrnEl, 'মৃত্যু নিবন্ধন নম্বর দিন।'); firstBad = firstBad || udrnEl; }
    else if (!/^\d{17}$/.test(udrn)) { genFieldError(udrnEl, 'মৃত্যু নিবন্ধন নম্বর ১৭ অংকের হতে হবে।'); firstBad = firstBad || udrnEl; }
    if (!dod) { genFieldError(dodEl, 'মৃত্যুর তারিখ দিন।'); firstBad = firstBad || dodEl; }
    if (!captcha) { genFieldError(capEl, 'ক্যাপচার উত্তর লিখুন।'); firstBad = firstBad || capEl; }
    if (firstBad) {
        statusEl.style.display = 'none';
        genFocusField(firstBad);
        return;
    }
    if (!genCaptchaReady) {
        statusEl.style.display = 'block';
        statusEl.innerHTML = 'ক্যাপচা এখনো তৈরি হয়নি — একটু অপেক্ষা করুন বা নতুন ক্যাপচা নিন।';
        statusEl.style.color = 'var(--warning)';
        return;
    }
    if (formVerified) {
        const okGo = await genConfirm('আবার যাচাই করলে বর্তমান ফর্মের তথ্য ও আপনার এডিট মুছে নতুন রেকর্ডের তথ্য বসবে। চালিয়ে যাবেন?', 'আবার যাচাই করুন');
        if (!okGo) return;
    }

    genSetVerifyBusy(true);
    statusEl.style.display = 'block';
    statusEl.innerHTML = icon('i-spinner','spin') + ' BDRIS থেকে ডাটা ফেচ করা হচ্ছে…';
    statusEl.style.color = 'var(--text-muted)';

    const formData = new FormData();
    formData.append('udrn', udrn);
    formData.append('death_date', dod);
    formData.append('captcha_answer', captcha);
    formData.append('captcha_token', document.getElementById('fetchCaptchaToken').value);
    formData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]') || {}).content || '');

    try {
        const resp = await fetch('api/fetch-death.php', { method: 'POST', body: formData });
        adoptCsrfFromResponse(resp);
        const data = await resp.json();

        if (!data.ok) {
            const rawErr = data.errors ? data.errors.join('; ') : (data.error || '');
            statusEl.innerHTML = genBnError(rawErr) + ' নতুন ক্যাপচা আনা হচ্ছে…';
            statusEl.style.color = 'var(--danger)';
            if (/captcha/i.test(rawErr) || data.captcha_expired) {
                genFieldError(capEl, 'ক্যাপচা মেলেনি — নতুন ক্যাপচার উত্তর লিখুন।');
            }
            genSetCaptchaReady(false);
            genSetVerifyBusy(false);
            setTimeout(() => refreshCaptcha(true, 'auto'), 1200);
            return;
        }

        genClearFormForRecord();
        const filled = fillDeathRecord(data.record, dod);

        const emptyLabels = genEmptyRequiredLabels();
        let msg = icon('i-check-circle') + ' যাচাই সফল — ' + (data.record.name_bn || data.record.name_en || '') +
            ' (' + genEnToBn(data.record.drn || udrn) + ')। ' + filled + 'টি ফিল্ড পূরণ হয়েছে।';
        if (emptyLabels.length) msg += ' খালি আছে: ' + emptyLabels.join(', ') + ' — হাতে পূরণ করুন।';
        statusEl.innerHTML = msg;
        statusEl.style.color = 'var(--success)';

        setFormLocked(false);
        genSetVerifyBusy(false);
        // Fresh captcha for a possible second record
        setTimeout(() => refreshCaptcha(true), 1200);
        setTimeout(() => {
            document.getElementById(GEN_FORM_ID).scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 600);
    } catch (err) {
        statusEl.innerHTML = 'নেটওয়ার্ক সমস্যা — সংযোগ যাচাই করে আবার চেষ্টা করুন। নতুন ক্যাপচা আনা হচ্ছে…';
        statusEl.style.color = 'var(--danger)';
        genSetCaptchaReady(false);
        genSetVerifyBusy(false);
        setTimeout(() => refreshCaptcha(true, 'auto'), 1200);
    }
}
