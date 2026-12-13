/* ── Icon helper ──
   The BDRIS-theme page loads Material Icons Round instead of the old
   SVG sprite, so dynamically added icons are injected as .mi spans.
   Callers still pass the legacy sprite ids; they are mapped here. */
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
    const fields = document.querySelectorAll('#birthForm input[required], #birthForm select[required]');
    let filled = 0;
    fields.forEach(f => { if (f.value) filled++; });
    const pct = fields.length > 0 ? Math.round((filled / fields.length) * 100) : 0;
    const bar = document.getElementById('formProgress');
    bar.style.width = pct + '%';
    bar.style.background = pct < 30 ? 'var(--danger)' : pct < 70 ? 'var(--warning)' : 'var(--success)';
}

/* ── Progress + stepper + preview update ── */
function refreshAll() {
    updateProgressBar();
}

/* ── Verify gate: nothing in the form is usable before a successful verify ── */
let formVerified = false;

function setFormLocked(locked) {
    formVerified = !locked;
    document.querySelectorAll('#birthForm input, #birthForm select, #birthForm textarea').forEach(el => {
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

/* ── Field validation + update all ── */
document.querySelectorAll('#birthForm input[required], #birthForm select[required]').forEach(el => {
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
    el.addEventListener('change', () => {
        refreshAll();
    });
});

/* ── Stagger reveal ── */
document.addEventListener('DOMContentLoaded', () => {
    const groups = document.querySelectorAll('.form-group');
    groups.forEach((g, i) => {
        setTimeout(() => g.classList.add('revealed'), 60 + i * 35);
    });

    const today = new Date().toISOString().split('T')[0];
    if (!document.getElementById('issuedate').value) document.getElementById('issuedate').value = today;
    if (!document.getElementById('givendate').value) document.getElementById('givendate').value = today;

    refreshAll();

    // Lock the form until a successful verify-and-fill
    setFormLocked(true);

    // Restore draft (values only — stays locked until verified)
    restoreDraft();

    // জন্ম সার্চ V2 অটোফিল (admin one-time token): fills + unlocks.
    fv2ApplyAutofill();

    // Captcha loads immediately since verify is the only entry point
    initDirectFetch();

    // Auto-save every 3s
    setInterval(autoSaveDraft, 3000);
});

// Block submit before verification (defense in depth — button is also disabled)
document.getElementById('birthForm').addEventListener('submit', (e) => {
    if (!formVerified) {
        e.preventDefault();
        const note = document.getElementById('formLockNote');
        if (note) {
            note.style.display = 'flex';
            note.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
});

/* ── Auto-save Draft (localStorage) ── */
function autoSaveDraft() {
    const fields = document.querySelectorAll('#birthForm input, #birthForm select');
    const data = {};
    fields.forEach(f => { data[f.id || f.name] = f.value; });
    const json = JSON.stringify(data);
    if (window._genLastDraft === json) return;
    window._genLastDraft = json;
    localStorage.setItem('birthCertDraftV2', json);
    const indicator = document.getElementById('saveIndicator');
    indicator.className = 'save-indicator saved';
    indicator.innerHTML = icon('i-check-circle') + ' খসড়া সংরক্ষিত ' + new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
    clearTimeout(indicator._timeout);
    indicator._timeout = setTimeout(() => {
        indicator.className = 'save-indicator';
        indicator.innerHTML = icon('i-circle') + ' স্বয়ংক্রিয় সংরক্ষণ প্রস্তুত';
    }, 3000);
}

function restoreDraft() {
    const saved = localStorage.getItem('birthCertDraftV2');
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
            if (document.getElementById('dob').value) updateDobText();
        }
    } catch(e) {}
}

/* ── Reset ── */
document.getElementById('resetBtn').addEventListener('click', async () => {
    const okGo = await genConfirm('ফর্মটি রিসেট করবেন? সব ঘরের তথ্য মুছে যাবে।', 'রিসেট করুন');
    if (okGo) {
        document.getElementById('birthForm').reset();
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('issuedate').value = today;
        document.getElementById('givendate').value = today;
        document.querySelectorAll('input, select').forEach(i => { i.classList.remove('invalid'); i.classList.remove('valid'); genClearFieldError(i); });
        localStorage.removeItem('birthCertDraftV2');
        ssClearDraft();
        window._genLastDraft = null;
        const genderSel = document.getElementById('gender');
        if (genderSel) genderSel.dispatchEvent(new Event('change'));
        refreshAll();
        updateDobText();
    }
});

/* ── CSRF token adoption ──
   Tokens are single-use: every verified request rotates them and the
   fresh one returns in the X-CSRF-Token header. The verify call used to
   adopt it into the meta tag ONLY, leaving the form's hidden field two
   generations behind after a couple of verify attempts — the generate
   submit then died on the bare 403 page and the filled form was lost.
   Adopt into BOTH, every time. */
const GEN_FORM_ID = 'birthForm';
const GEN_API_URL = 'api/fetch-birth-v2.php';
const GEN_SS_KEY = 'repdocGenBirthV2';
const GEN_DRAFT_KEY = 'birthCertDraftV2';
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
document.getElementById('birthForm').addEventListener('submit', function(e) {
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
    if (!formVerified || genBusy) return; // the gate handler above shows the lock note
    const fields = document.querySelectorAll('#birthForm input[required], #birthForm select[required]');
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

/* ── DOB → text ── */
function updateDobText() {
    const dobEl  = document.getElementById('dob');
    const dobtEl = document.getElementById('dobt');
    if (!dobEl || !dobtEl) return;
    if (!dobEl.value) { dobtEl.value = ''; return; }
    const [y, m, d] = dobEl.value.split('-').map(Number);
    const ordinals = ['First','Second','Third','Fourth','Fifth','Sixth','Seventh','Eighth','Ninth','Tenth',
        'Eleventh','Twelfth','Thirteenth','Fourteenth','Fifteenth','Sixteenth','Seventeenth',
        'Eighteenth','Nineteenth','Twentieth','Twenty First','Twenty Second','Twenty Third',
        'Twenty Fourth','Twenty Fifth','Twenty Sixth','Twenty Seventh','Twenty Eighth',
        'Twenty Ninth','Thirtieth','Thirty First'];
    const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    dobtEl.value = `${ordinals[d-1]} of ${months[m-1]} ${convertYearToText(y)}`;
    refreshAll();
}

/* ── Direct Fetch ── */
let fetchSessionActive = false;

let captchaAutoRetried = false;
function autoRetryCaptchaOnce(statusEl) {
    if (captchaAutoRetried) return;
    captchaAutoRetried = true;
    statusEl.innerHTML += ' — নতুন ক্যাপচা আনা হচ্ছে…';
    setTimeout(() => { fetchSessionActive = false; initDirectFetch(); }, 2000);
}

async function initDirectFetch(force = false, keepStatus = false) {
    if (fetchSessionActive) return;
    const statusEl = document.getElementById('fetchStatus');
    genSetCaptchaReady(false);
    if (!keepStatus) {
        statusEl.style.display = 'block';
        statusEl.innerHTML = icon('i-spinner','spin') + ' CAPTCHA লোড হচ্ছে…';
        statusEl.style.color = 'var(--text-muted)';
    }

    try {
        // No force: the API reuses a still-valid portal session (instant).
        // force=1 (manual refresh button only): always a brand-new captcha.
        const resp = await fetch('api/fetch-birth-v2.php?action=init' + (force ? '&force=1' : ''));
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

async function refreshCaptcha(force = false, keepStatus = false, focusMode = false) {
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
    await initDirectFetch(force, keepStatus);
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

/* Clear the form before filling a freshly verified record, so no
   previous person's draft values survive in fields the record
   does not supply. */
function genClearFormForRecord() {
    const form = document.getElementById(GEN_FORM_ID);
    form.reset();
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('issuedate').value = today;
    document.getElementById('givendate').value = today;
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
}

async function doDirectFetch() {
    if (genVerifyBusy) return;
    const ubrnEl = document.getElementById('fetchUbrn');
    const dobEl = document.getElementById('fetchDob');
    const capEl = document.getElementById('fetchCaptchaInput');
    const statusEl = document.getElementById('fetchStatus');
    const ubrn = genBnToEn(ubrnEl.value).replace(/\D/g, '');
    ubrnEl.value = ubrn;
    const dob = dobEl.value.trim();
    const captcha = genBnToEn(capEl.value).trim();
    capEl.value = captcha;

    [ubrnEl, dobEl, capEl].forEach(genClearFieldError);
    let firstBad = null;
    if (!ubrn) { genFieldError(ubrnEl, 'জন্ম নিবন্ধন নম্বর দিন।'); firstBad = firstBad || ubrnEl; }
    else if (!/^\d{17}$/.test(ubrn)) { genFieldError(ubrnEl, 'জন্ম নিবন্ধন নম্বর ১৭ অংকের হতে হবে।'); firstBad = firstBad || ubrnEl; }
    if (!dob) { genFieldError(dobEl, 'জন্ম তারিখ দিন।'); firstBad = firstBad || dobEl; }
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
    formData.append('ubrn', ubrn);
    formData.append('birth_date', dob);
    formData.append('captcha_answer', captcha);
    formData.append('captcha_token', document.getElementById('fetchCaptchaToken').value);
    formData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]') || {}).content || '');

    try {
        const resp = await fetch('api/fetch-birth-v2.php', { method: 'POST', body: formData });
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
            setTimeout(() => refreshCaptcha(false, true, 'auto'), 1200);
            return;
        }

        const r = data.record;
        genClearFormForRecord();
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

        function parseDDMonthYYYY(str) {
            if (!str) return '';
            const mm = {
                'January':1,'February':2,'March':3,'April':4,'May':5,'June':6,
                'July':7,'August':8,'September':9,'October':10,'November':11,'December':12
            };
            const mt = str.match(/(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/);
            if (!mt) return '';
            const d = mt[1].padStart(2,'0'), mon = mm[mt[2]], y = mt[3];
            return mon ? `${y}-${String(mon).padStart(2,'0')}-${d}` : '';
        }

        setVal('birth_registration_number', r.brn || '');
        setVal('name_bn', r.name_bn || '');
        setVal('name_en', r.name_en || '');
        setVal('mother_name_bn', r.mother_name_bn || '');
        setVal('mother_name_en', r.mother_name_en || '');
        setVal('father_name_bn', r.father_name_bn || '');
        setVal('father_name_en', r.father_name_en || '');

        const dobParsed = parseDDMonthYYYY(r.dob);
        if (dobParsed) {
            const el = document.getElementById('dob');
            el.value = dobParsed;
            el.dispatchEvent(new Event('change'));
            filled++;
        }

        if (r.sex) {
            const el = document.getElementById('gender');
            const v = r.sex.toUpperCase();
            el.value = (v === 'MALE' || v === 'পুরুষ') ? 'Male' : (v === 'FEMALE' || v === 'মহিলা') ? 'Female' : (v.indexOf('THIRD') !== -1 || v.indexOf('তৃতীয়') !== -1) ? 'Third Gender' : '';
            el.dispatchEvent(new Event('change'));
            filled++;
        }

        const pobBn = r.place_of_birth_bn || '';
        const pobEn = r.place_of_birth_en || '';
        const appendCountry = (val, suffix) => val && !val.includes(suffix) ? val + suffix : val;
        if (pobBn) {
            const bnVal = appendCountry(pobBn, ', বাংলাদেশ');
            setVal('bp_bn', bnVal);
            setVal('addressx', bnVal);
        }
        if (pobEn) {
            const enVal = appendCountry(pobEn, ', Bangladesh');
            setVal('bp_en', enVal);
            setVal('address', enVal);
        }

        const regDateParsed = parseDDMonthYYYY(r.reg_date);
        const issDateParsed = parseDDMonthYYYY(r.issuance_date);
        if (regDateParsed) setVal('givendate', regDateParsed);
        if (issDateParsed) setVal('issuedate', issDateParsed);
        const toTitleCase = (str) => str ? str.replace(/\w\S*/g, w => w[0].toUpperCase() + w.slice(1).toLowerCase()) : '';
        if (r.reg_office) {
            setVal('nibkar', toTitleCase(r.reg_office));
        }

        const taz = document.getElementById('thanaandzilla');
        if (taz && !taz.value) {
            taz.value = 'Sonatola, Bogura';
            taz.dispatchEvent(new Event('input'));
            filled++;
        }

        const iss = document.getElementById('issuedate');
        const giv = document.getElementById('givendate');
        if (iss.value && !giv.value) giv.value = iss.value;
        if (giv.value && !iss.value) iss.value = giv.value;

        refreshAll();
        const emptyLabels = genEmptyRequiredLabels();
        let msg = icon('i-check-circle') + ' যাচাই সফল — ' + (r.name_bn || r.name_en || '') +
            ' (' + genEnToBn(r.brn || ubrn) + ')। ' + filled + 'টি ফিল্ড পূরণ হয়েছে।';
        if (emptyLabels.length) msg += ' খালি আছে: ' + emptyLabels.join(', ') + ' — হাতে পূরণ করুন।';
        statusEl.innerHTML = msg;
        statusEl.style.color = 'var(--success)';

        // Verification succeeded — unlock the form for editing and submit
        setFormLocked(false);
        genSetVerifyBusy(false);
        // Fresh captcha for a possible second record
        setTimeout(() => refreshCaptcha(false, true), 1200);
        setTimeout(() => {
            document.getElementById(GEN_FORM_ID).scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 600);
    } catch (err) {
        statusEl.innerHTML = 'নেটওয়ার্ক সমস্যা — সংযোগ যাচাই করে আবার চেষ্টা করুন। নতুন ক্যাপচা আনা হচ্ছে…';
        statusEl.style.color = 'var(--danger)';
        genSetCaptchaReady(false);
        genSetVerifyBusy(false);
        setTimeout(() => refreshCaptcha(false, true, 'auto'), 1200);
    }
}

function convertYearToText(year) {
    if (year >= 2000 && year < 3000) {
        const rem = year % 1000;
        if (rem === 0) return 'Two Thousand';
        if (rem < 100) return `Two Thousand ${numToText(rem)}`;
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

/* ── জন্ম সার্চ V2 অটোফিল (2026-12-13) ──
   window.__FV2_AUTOFILL__ is set server-side only after an admin
   redeems a one-time token from জন্ম সার্চ V2. Fills the same
   fields a successful verify would, highlights them light-green
   with an 'অটোফিল' tag (editing removes the highlight), unlocks
   the form, and points at জন্মস্থান (not in the local record). */
function fv2MarkAutofill(el) {
    if (!el) return;
    el.classList.add('fv2-autofill');
    const tag = document.createElement('span');
    tag.className = 'fv2-autofill-tag';
    tag.textContent = 'অটোফিল';
    el.insertAdjacentElement('afterend', tag);
    const clear = () => { el.classList.remove('fv2-autofill'); tag.remove(); };
    el.addEventListener('input', clear, { once: true });
    el.addEventListener('change', clear, { once: true });
    if (!/^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName)) el.addEventListener('click', clear, { once: true });
}

function fv2ApplyAutofill() {
    const r = window.__FV2_AUTOFILL__;
    if (!r || typeof r !== 'object') return;
    delete window.__FV2_AUTOFILL__;
    genClearFormForRecord();
    let filled = 0;
    function setVal(id, val) {
        if (!val) return;
        const el = document.getElementById(id);
        if (!el) return;
        el.value = val;
        el.dispatchEvent(new Event('input'));
        el.dispatchEvent(new Event('change'));
        fv2MarkAutofill(el);
        filled++;
    }
    setVal('birth_registration_number', r.brn || '');
    setVal('name_bn', r.name_bn || '');
    setVal('name_en', r.name_en || '');
    setVal('father_name_bn', r.father_bn || '');
    setVal('father_name_en', r.father_en || '');
    setVal('mother_name_bn', r.mother_bn || '');
    setVal('mother_name_en', r.mother_en || '');
    setVal('addressx', r.address_bn || '');
    setVal('address', r.address_en || '');
    setVal('nibkar', r.office || '');
    if (r.dob) setVal('dob', r.dob);
    if (r.gender) {
        const el = document.getElementById('gender');
        if (el) {
            el.value = r.gender;
            el.dispatchEvent(new Event('change'));
            const pills = document.querySelector('.gen-gender');
            if (pills) fv2MarkAutofill(pills);
            filled++;
        }
    }
    if (r.reg_date) setVal('givendate', r.reg_date);
    // থানা ও জেলা: same default the verify fill uses (Balua dataset).
    const taz = document.getElementById('thanaandzilla');
    if (taz && !taz.value) {
        taz.value = 'Sonatola, Bogura';
        taz.dispatchEvent(new Event('input'));
    }
    const iss = document.getElementById('issuedate');
    const giv = document.getElementById('givendate');
    if (iss && !iss.value) iss.value = new Date().toISOString().split('T')[0];
    if (giv && !giv.value && iss) giv.value = iss.value;
    if (document.getElementById('dob').value) updateDobText();
    refreshAll();
    setFormLocked(false);

    const bnNum = (n) => String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'.charAt(Number(d)));
    const banner = document.createElement('div');
    banner.className = 'fv2-autofill-banner';
    banner.setAttribute('role', 'status');
    banner.setAttribute('aria-live', 'polite');
    banner.innerHTML = '<span class="mi" aria-hidden="true">check_circle</span><span>'
        + bnNum(filled) + 'টি ফিল্ড অটোফিল হয়েছে — জন্মস্থান বসান। সবুজ ঘরগুলো জন্ম সার্চ V2 থেকে এসেছে, যাচাই করে নিন।</span>';
    const card = document.getElementById('formCard');
    if (card) card.insertBefore(banner, card.firstChild);
    const statusEl = document.getElementById('fetchStatus');
    if (statusEl) {
        statusEl.style.display = 'block';
        statusEl.innerHTML = icon('i-check-circle') + ' জন্ম সার্চ V2 থেকে অটোফিল হয়েছে (' + bnNum(filled) + 'টি ফিল্ড)।';
        statusEl.style.color = 'var(--success)';
    }
    setTimeout(() => {
        const bp = document.getElementById('bp_bn');
        if (bp) { bp.scrollIntoView({ behavior: 'smooth', block: 'center' }); bp.focus({ preventScroll: true }); }
    }, 350);
}

