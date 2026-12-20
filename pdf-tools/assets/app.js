/* Public PDF Tools — tool page behaviour: pick files, AJAX process, popup. */
(function () {
    'use strict';

    var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    function bn(v) { return String(v).replace(/[0-9]/g, function (d) { return BN[+d]; }); }
    function fmtSize(bytes) {
        if (bytes >= 1048576) return bn((bytes / 1048576).toFixed(1)) + ' MB';
        if (bytes >= 1024) return bn(Math.round(bytes / 1024)) + ' KB';
        return bn(bytes) + ' B';
    }

    var pop = document.getElementById('pubPop');
    var popMsg = document.getElementById('pubPopMsg');
    var popBtn = document.getElementById('pubPopBtn');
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

    var form = document.getElementById('pubForm');
    if (!form) return;
    var input = document.getElementById('pubFile');
    var drop = document.getElementById('pubDrop');
    var chips = document.getElementById('pubChips');
    var btn = document.getElementById('pubSubmit');
    var note = document.getElementById('pubNote');
    var result = document.getElementById('pubResult');
    var stats = document.getElementById('pubStats');
    var download = document.getElementById('pubDownload');
    var csrfInput = form.querySelector('input[name="csrf_token"]');
    var MAX = 25 * 1024 * 1024;

    function renderChips() {
        chips.innerHTML = '';
        var files = input.files || [];
        for (var i = 0; i < files.length; i++) {
            var chip = document.createElement('span');
            chip.className = 'pub-chip';
            var b = document.createElement('b');
            b.textContent = files[i].name;
            chip.appendChild(b);
            chip.appendChild(document.createTextNode(' · ' + fmtSize(files[i].size)));
            chips.appendChild(chip);
        }
        chips.hidden = files.length === 0;
        btn.disabled = files.length === 0;
    }
    input.addEventListener('change', function () {
        var files = input.files || [];
        for (var i = 0; i < files.length; i++) {
            if (files[i].size > MAX) { showError('প্রতি ফাইল সর্বোচ্চ ২৫ MB হতে পারবে।'); input.value = ''; renderChips(); return; }
        }
        renderChips();
    });
    ['dragover', 'dragenter'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('drag'); });
    });
    drop.addEventListener('drop', function (e) {
        var files = e.dataTransfer && e.dataTransfer.files;
        if (files && files.length) {
            var dt = new DataTransfer();
            for (var i = 0; i < files.length; i++) dt.items.add(files[i]);
            input.files = dt.files;
            input.dispatchEvent(new Event('change'));
        }
    });

    function refreshCaptcha() {
        var img = form.querySelector('.rdcap-img, img[src*="captcha"]');
        if (img) {
            var src = img.getAttribute('src').split('?')[0];
            img.setAttribute('src', src + '?r=' + Date.now());
        }
        var ans = form.querySelector('input[name="captcha_answer"]');
        if (ans) ans.value = '';
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!input.files || !input.files.length) { showError('আগে ফাইল বেছে নিন।'); return; }
        btn.disabled = true;
        var oldText = btn.textContent;
        btn.textContent = 'অপেক্ষা করুন…';
        note.hidden = false;
        result.hidden = true;

        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.csrf && csrfInput) csrfInput.value = data.csrf;
                btn.disabled = false;
                btn.textContent = oldText;
                note.hidden = true;
                refreshCaptcha();
                if (!data.ok) { showError(data.error || 'প্রসেস ব্যর্থ হয়েছে।'); return; }
                stats.innerHTML = '';
                (data.items || []).forEach(function (it) {
                    var card = document.createElement('div');
                    card.className = 'stat';
                    var lab = document.createElement('span');
                    lab.textContent = it.label;
                    var val = document.createElement('strong');
                    val.textContent = (typeof it.value === 'number') ? bn(it.value) : it.value;
                    card.appendChild(lab);
                    card.appendChild(val);
                    stats.appendChild(card);
                });
                download.href = data.download_url;
                result.hidden = false;
                result.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            })
            .catch(function () {
                btn.disabled = false;
                btn.textContent = oldText;
                note.hidden = true;
                showError('নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।');
            });
    });
})();
