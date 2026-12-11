const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

const form = $('#runForm');
const urlInput = $('#urlInput');
const runBtn = $('#runBtn');
const runBtnLabel = $('#runBtnLabel');
const overlay = $('#runOverlay');
const dropzone = $('#dropzone');
const qrFile = $('#qrFile');
const qrPreview = $('#qrPreview');
const decodeStatus = $('#decodeStatus');
const photoInput = $('#photoInput');
const photoRow = $('#photoRow');
const photoThumb = $('#photoThumb');
const photoName = $('#photoName');

/* ── Error popup (same pattern as the BDRIS/generator forms) ── */
const pop = $('#nfErrPop');
const popMsg = $('#nfErrPopMsg');
const popBtn = $('#nfErrPopBtn');
let popOnClose = null;
function showError(msg, onClose) {
    if (!pop || !popMsg || !popBtn) return;
    popMsg.textContent = msg;
    popOnClose = typeof onClose === 'function' ? onClose : null;
    pop.hidden = false;
    popBtn.focus();
}
function hideError() {
    if (!pop) return;
    pop.hidden = true;
    const cb = popOnClose;
    popOnClose = null;
    if (cb) cb();
}
popBtn?.addEventListener('click', hideError);
pop?.addEventListener('click', (event) => {
    if (event.target === pop) hideError();
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && pop && !pop.hidden) hideError();
});

/* Server-rendered error (e.g. expired result link): popup it,
   keeping the inline box only as the no-JS fallback. */
const serverErr = $('#nfServerError');
if (serverErr) {
    const serverMsg = serverErr.textContent.trim();
    serverErr.remove();
    if (serverMsg) showError(serverMsg);
}

function markInvalid(el, bad) {
    if (!el) return;
    el.classList.toggle('is-invalid', !!bad);
    if (bad) el.setAttribute('aria-invalid', 'true');
    else el.removeAttribute('aria-invalid');
}
function focusField(el) {
    if (!el) return;
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    window.setTimeout(() => el.focus({ preventScroll: true }), 60);
}

$$('.nf-tab').forEach((tab) => {
    tab.addEventListener('click', () => {
        $$('.nf-tab').forEach((item) => {
            const active = item === tab;
            item.classList.toggle('active', active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        $$('.nf-tab-panel').forEach((panel) => {
            panel.classList.toggle('nf-hidden', panel.dataset.panel !== tab.dataset.tab);
        });
    });
});

$('#pasteBtn')?.addEventListener('click', async () => {
    try {
        const text = await navigator.clipboard.readText();
        if (text.trim()) {
            urlInput.value = text.trim();
            markInvalid(urlInput, false);
        }
    } catch (error) {
        urlInput.focus();
    }
});

function setDecodeStatus(text, state) {
    decodeStatus.textContent = text;
    decodeStatus.className = 'nf-decode-status' + (state ? ' ' + state : '');
}

let qrLoader = null;

function ensureJsQR() {
    if (window.jsQR) {
        return Promise.resolve();
    }
    if (!qrLoader) {
        qrLoader = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js';
            script.onload = () => (window.jsQR ? resolve() : reject(new Error('QR decoder unavailable.')));
            script.onerror = () => reject(new Error('QR decoder unavailable.'));
            document.head.appendChild(script);
        });
    }
    return qrLoader;
}

function loadImage(url) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('That image could not be read.'));
        image.src = url;
    });
}

async function decodeQr(file) {
    await ensureJsQR();
    const objectUrl = URL.createObjectURL(file);
    try {
        const image = await loadImage(objectUrl);
        const width = image.naturalWidth;
        const height = image.naturalHeight;
        if (!width || !height) {
            throw new Error('That image has no readable pixels.');
        }
        const max = 1800;
        const first = Math.min(1, max / Math.max(width, height));
        const scales = first < 1 ? [first, 1] : [1];
        for (const scale of scales) {
            const w = Math.max(1, Math.round(width * scale));
            const h = Math.max(1, Math.round(height * scale));
            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            const context = canvas.getContext('2d', { willReadFrequently: true });
            context.drawImage(image, 0, 0, w, h);
            const pixels = context.getImageData(0, 0, w, h);
            const code = window.jsQR(pixels.data, w, h, { inversionAttempts: 'attemptBoth' });
            if (code && code.data) {
                return code.data.trim();
            }
        }
        return null;
    } finally {
        URL.revokeObjectURL(objectUrl);
    }
}

async function handleQrFile(file) {
    if (!file) {
        return;
    }
    if (!file.type.startsWith('image/')) {
        setDecodeStatus('Choose an image file.', 'bad');
        return;
    }
    setDecodeStatus('Reading the QR...');
    try {
        const data = await decodeQr(file);
        if (!data) {
            setDecodeStatus('No QR code found in that image.', 'bad');
            return;
        }
        /* Owner rule (2026-11-27): decoding only fills the link
           field and shows this message — the run starts ONLY
           when the user presses the run button. No auto-submit. */
        urlInput.value = data;
        markInvalid(urlInput, false);
        const previewUrl = URL.createObjectURL(file);
        qrPreview.src = previewUrl;
        qrPreview.hidden = false;
        dropzone.classList.add('has-code');
        setDecodeStatus('QR decoded — link filled in. Attach the face photo, then press the run button.', 'ok');
    } catch (error) {
        setDecodeStatus(error.message || 'That QR could not be read.', 'bad');
    }
}

dropzone?.addEventListener('click', (event) => {
    if (event.target === qrFile) {
        return;
    }
    qrFile.click();
});

dropzone?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        qrFile.click();
    }
});

qrFile?.addEventListener('change', () => {
    if (qrFile.files && qrFile.files[0]) {
        handleQrFile(qrFile.files[0]);
    }
});

['dragenter', 'dragover'].forEach((name) => {
    dropzone?.addEventListener(name, (event) => {
        event.preventDefault();
        dropzone.classList.add('dragover');
    });
});

['dragleave', 'drop'].forEach((name) => {
    dropzone?.addEventListener(name, (event) => {
        event.preventDefault();
        dropzone.classList.remove('dragover');
    });
});

dropzone?.addEventListener('drop', (event) => {
    const file = event.dataTransfer?.files?.[0];
    if (file) {
        handleQrFile(file);
    }
});

document.addEventListener('paste', (event) => {
    const activeTab = $('.nf-tab.active');
    if (!activeTab || activeTab.dataset.tab !== 'qr') {
        return;
    }
    const items = event.clipboardData?.items || [];
    for (const item of items) {
        if (!item.type || !item.type.startsWith('image/')) {
            continue;
        }
        const file = item.getAsFile();
        if (file) {
            event.preventDefault();
            handleQrFile(file);
            return;
        }
    }
});

photoInput?.addEventListener('change', () => {
    const file = photoInput.files?.[0];
    if (!file) {
        return;
    }
    markInvalid(photoRow, false);
    const previewUrl = URL.createObjectURL(file);
    photoThumb.textContent = '';
    const image = document.createElement('img');
    image.src = previewUrl;
    image.alt = '';
    photoThumb.appendChild(image);
    photoName.textContent = file.name;
});

urlInput?.addEventListener('input', () => markInvalid(urlInput, false));

urlInput?.addEventListener('keydown', (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key === 'Enter') {
        event.preventDefault();
        form.requestSubmit();
    }
});

/* ── Ajax run: button spinner + loading overlay + double-submit
   lock, popup errors, field highlight. On a finished run the
   server has charged exactly once and returns a one-session
   result link; the result card renders from there. ── */
let busy = false;
function setBusy(on) {
    busy = on;
    if (runBtn) {
        runBtn.disabled = on;
        runBtn.classList.toggle('btn-busy', on);
    }
    if (runBtnLabel) runBtnLabel.textContent = on ? 'চালু হচ্ছে…' : 'ফেস স্টেপ চালান';
    if (overlay) overlay.style.display = on ? 'flex' : 'none';
}
function adoptCsrf(tok) {
    if (!tok || !form) return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.setAttribute('content', tok);
    form.querySelectorAll('input[name="csrf_token"]').forEach((f) => { f.value = tok; });
}
function newIdem() {
    const idem = $('#nfIdem');
    if (!idem) return;
    const bytes = new Uint8Array(16);
    if (window.crypto && crypto.getRandomValues) crypto.getRandomValues(bytes);
    else for (let i = 0; i < 16; i++) bytes[i] = Math.floor(Math.random() * 256);
    idem.value = Array.prototype.map.call(bytes, (b) => ('0' + b.toString(16)).slice(-2)).join('');
}
function fieldEl(name) {
    if (name === 'url') return urlInput;
    if (name === 'photo') return photoRow;
    return null;
}

form?.addEventListener('submit', (event) => {
    event.preventDefault();
    if (busy) return;
    if (!urlInput.value.trim()) {
        markInvalid(urlInput, true);
        showError('ওয়ালেট লিংক পেস্ট করুন বা QR আপলোড করুন।', () => {
            const urlTab = $('.nf-tab[data-tab="url"]');
            if (urlTab && !urlTab.classList.contains('active')) urlTab.click();
            focusField(urlInput);
        });
        return;
    }
    setBusy(true);
    fetch(window.location.pathname, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    }).then((resp) => {
        adoptCsrf(resp.headers.get('X-CSRF-Token'));
        return resp.json().catch(() => null);
    }).then((json) => {
        if (json && json.ok && json.redirect) {
            window.location.assign(json.redirect);
            return; /* stay busy/overlay until navigation */
        }
        setBusy(false);
        if (json && json.csrf_token) adoptCsrf(json.csrf_token);
        if (json && json.error) {
            /* Server answered and did not charge (pre-charge
               failure): next try is a new attempt, so mint a
               fresh idempotency key. */
            newIdem();
            const el = fieldEl(json.field);
            if (el) markInvalid(el, true);
            showError(json.error, () => {
                if (json.field === 'url') {
                    const urlTab = $('.nf-tab[data-tab="url"]');
                    if (urlTab && !urlTab.classList.contains('active')) urlTab.click();
                }
                if (el) focusField(el === photoRow ? photoInput : el);
            });
        } else {
            /* Non-JSON reply (e.g. session expired → login page):
               outcome unknown, keep the idempotency key so a
               retry cannot double-charge. */
            showError('সার্ভার থেকে সঠিক উত্তর আসেনি — লগইন সেশন শেষ হয়ে থাকতে পারে। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
        }
    }).catch(() => {
        /* Network failure: the request may still have reached the
           server, so keep idem + CSRF as-is — the retry is
           de-duplicated server-side and cannot double-charge. */
        setBusy(false);
        showError('সংযোগ করা যায়নি — ইন্টারনেট দেখে আবার চেষ্টা করুন। আবার জমা দিলে দ্বিগুণ চার্জ হবে না।');
    });
});

window.addEventListener('pageshow', () => {
    if (busy) setBusy(false);
    else if (overlay) overlay.style.display = 'none';
});

async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch (error) {
        const area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (copyError) {
            ok = false;
        }
        area.remove();
        return ok;
    }
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) {
        return;
    }
    const ok = await copyText(button.dataset.copy || '');
    const label = button.lastChild;
    const original = label && label.nodeType === 3 ? label.textContent : button.textContent;
    if (label && label.nodeType === 3) label.textContent = ok ? 'Copied' : 'Copy failed';
    else button.textContent = ok ? 'Copied' : 'Copy failed';
    window.setTimeout(() => {
        if (label && label.nodeType === 3) label.textContent = original;
        else button.textContent = original;
    }, 1400);
});

if (document.body.dataset.hasResult === '1' && window.matchMedia('(max-width: 900px)').matches) {
    window.setTimeout(() => {
        $('#resultCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, 180);
}
