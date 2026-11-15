const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

const form = $('#runForm');
const urlInput = $('#urlInput');
const runBtn = $('#runBtn');
const overlay = $('#runOverlay');
const dropzone = $('#dropzone');
const qrFile = $('#qrFile');
const qrPreview = $('#qrPreview');
const decodeStatus = $('#decodeStatus');
const photoInput = $('#photoInput');
const photoThumb = $('#photoThumb');
const photoName = $('#photoName');

$$('.tab').forEach((tab) => {
    tab.addEventListener('click', () => {
        $$('.tab').forEach((item) => {
            const active = item === tab;
            item.classList.toggle('active', active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        $$('.tab-panel').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.panel !== tab.dataset.tab);
        });
    });
});

$('#pasteBtn')?.addEventListener('click', async () => {
    try {
        const text = await navigator.clipboard.readText();
        if (text.trim()) {
            urlInput.value = text.trim();
        }
    } catch (error) {
        urlInput.focus();
    }
});

function setDecodeStatus(text, state) {
    decodeStatus.textContent = text;
    decodeStatus.className = 'decode-status' + (state ? ' ' + state : '');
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
        urlInput.value = data;
        const previewUrl = URL.createObjectURL(file);
        qrPreview.src = previewUrl;
        qrPreview.hidden = false;
        dropzone.classList.add('has-code');
        setDecodeStatus('QR decoded. Firing now...', 'ok');
        window.setTimeout(() => {
            if (!runBtn.disabled) {
                form.requestSubmit();
            }
        }, 350);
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
    const activeTab = $('.tab.active');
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
    const previewUrl = URL.createObjectURL(file);
    photoThumb.textContent = '';
    const image = document.createElement('img');
    image.src = previewUrl;
    image.alt = '';
    photoThumb.appendChild(image);
    photoName.textContent = file.name;
});

urlInput?.addEventListener('keydown', (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key === 'Enter') {
        event.preventDefault();
        form.requestSubmit();
    }
});

form?.addEventListener('submit', (event) => {
    if (!urlInput.value.trim()) {
        event.preventDefault();
        urlInput.focus();
        return;
    }
    runBtn.disabled = true;
    const label = runBtn.querySelector('span');
    if (label) {
        label.textContent = 'চালু হচ্ছে…';
    }
    overlay.hidden = false;
});

window.addEventListener('pageshow', () => {
    overlay.hidden = true;
    runBtn.disabled = false;
    const label = runBtn.querySelector('span');
    if (label) {
        label.textContent = 'ফেস স্টেপ চালান';
    }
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
    const original = button.textContent;
    button.textContent = ok ? 'Copied' : 'Copy failed';
    window.setTimeout(() => {
        button.textContent = original;
    }, 1400);
});

if (document.body.dataset.hasResult === '1' && window.matchMedia('(max-width: 900px)').matches) {
    window.setTimeout(() => {
        $('#resultCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, 180);
}
