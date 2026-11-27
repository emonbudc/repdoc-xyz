/* Pdf Tools — converter page behaviour: upload, AJAX convert, popup. */
(function () {
    'use strict';

    var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    function bn(v) { return String(v).replace(/[0-9]/g, function (d) { return BN[+d]; }); }
    function fmtSize(bytes) {
        if (bytes >= 1048576) return bn((bytes / 1048576).toFixed(1)) + ' MB';
        if (bytes >= 1024) return bn(Math.round(bytes / 1024)) + ' KB';
        return bn(bytes) + ' B';
    }

    // ---- popup ------------------------------------------------------
    var pop = document.getElementById('pdfPop');
    var popMsg = document.getElementById('pdfPopMsg');
    var popBtn = document.getElementById('pdfPopBtn');
    function showError(msg) {
        if (!pop || !popMsg) { window.alert(msg); return; }
        popMsg.textContent = msg;
        pop.hidden = false;
        document.body.style.overflow = 'hidden';
        if (popBtn) popBtn.focus();
    }
    function closePop() {
        if (!pop) return;
        pop.hidden = true;
        document.body.style.overflow = '';
    }
    if (popBtn) popBtn.addEventListener('click', closePop);
    if (pop) pop.addEventListener('click', function (ev) { if (ev.target === pop) closePop(); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && pop && !pop.hidden) closePop(); });

    // ---- converter form ----------------------------------------------
    var form = document.getElementById('convertForm');
    if (!form) return;
    var input = document.getElementById('pdfInput');
    var dz = document.getElementById('dropzone');
    var chip = document.getElementById('fileChip');
    var chipName = document.getElementById('fileName');
    var chipSize = document.getElementById('fileSize');
    var chipClear = document.getElementById('fileClear');
    var btn = document.getElementById('convertBtn');
    var note = document.getElementById('convertNote');
    var resultPanel = document.getElementById('resultPanel');
    var statsGrid = document.getElementById('statsGrid');
    var resultFile = document.getElementById('resultFile');
    var downloadBtn = document.getElementById('downloadBtn');
    var csrfInput = form.querySelector('input[name="csrf_token"]');
    var MAX = 50 * 1024 * 1024;

    function pickFile(f) {
        if (!f) { chip.hidden = true; btn.disabled = true; return; }
        if (!/\.pdf$/i.test(f.name)) { showError('শুধুমাত্র PDF ফাইল আপলোড করা যাবে।'); input.value = ''; return; }
        if (f.size > MAX) { showError('ফাইল খুব বড় — সর্বোচ্চ ৫০ MB।'); input.value = ''; return; }
        chipName.textContent = f.name;
        chipSize.textContent = fmtSize(f.size);
        chip.hidden = false;
        btn.disabled = false;
    }
    input.addEventListener('change', function () { pickFile(input.files[0]); });
    chipClear.addEventListener('click', function () { input.value = ''; pickFile(null); });
    ['dragover', 'dragenter'].forEach(function (ev) {
        dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('drag'); });
    });
    dz.addEventListener('drop', function (e) {
        var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (f) {
            var dt = new DataTransfer();
            dt.items.add(f);
            input.files = dt.files;
            pickFile(f);
        }
    });

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!input.files[0]) { showError('আগে একটি PDF ফাইল বেছে নিন।'); return; }
        btn.disabled = true;
        var oldText = btn.textContent;
        btn.textContent = 'অপেক্ষা করুন…';
        note.hidden = false;
        resultPanel.hidden = true;

        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.csrf && csrfInput) csrfInput.value = data.csrf;
                btn.disabled = false;
                btn.textContent = oldText;
                note.hidden = true;
                if (!data.ok) { showError(data.error || 'কনভার্সন ব্যর্থ হয়েছে।'); return; }
                statsGrid.innerHTML = '';
                (data.items || []).forEach(function (it) {
                    var card = document.createElement('div');
                    card.className = 'stat-card';
                    var lab = document.createElement('span');
                    lab.textContent = it.label;
                    var val = document.createElement('strong');
                    val.textContent = (typeof it.value === 'number') ? bn(it.value) : it.value;
                    card.appendChild(lab);
                    card.appendChild(val);
                    statsGrid.appendChild(card);
                });
                resultFile.textContent = data.orig_name || '';
                downloadBtn.href = data.download_url;
                downloadBtn.classList.remove('is-disabled');
                downloadBtn.removeAttribute('aria-disabled');
                resultPanel.hidden = false;
                resultPanel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            })
            .catch(function () {
                btn.disabled = false;
                btn.textContent = oldText;
                note.hidden = true;
                showError('নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।');
            });
    });

    downloadBtn.addEventListener('click', function () {
        window.setTimeout(function () {
            downloadBtn.classList.add('is-disabled');
            downloadBtn.setAttribute('aria-disabled', 'true');
            downloadBtn.textContent = 'ডাউনলোড হয়ে গেছে';
        }, 600);
    });
})();
