/* Repdoc showcase detail — download flow (2026-12-11 redesign).
   Guest/non-subscriber: the REAL gate page (download.php) loads in an
   in-page iframe panel — ad click-to-begin, 15s server-stamped
   countdown, daily cap and counting all stay exactly as the gate
   enforces them; nothing is simulated client-side. Subscriber/admin:
   direct download link. Hero, Bijoy and sticky-bar buttons mirror. */
(function () {
    'use strict';
    var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    function bn(n) { return String(n).replace(/[0-9]/g, function (d) { return BN[+d]; }); }

    var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-dl-btn]'));
    if (!buttons.length) return;
    var panel = document.querySelector('[data-gate-panel]');
    var frame = panel ? panel.querySelector('[data-gate-frame]') : null;
    var loading = panel ? panel.querySelector('[data-gate-loading]') : null;
    var cancelBtn = panel ? panel.querySelector('[data-gate-cancel]') : null;
    var doneBox = document.querySelector('[data-dl-done]');
    var freeNote = document.querySelector('[data-free-note]');
    var toast = document.querySelector('[data-tpl-toast]');
    var toastTimer = null;
    var phase = 'idle'; // idle | loading | gate | done
    var activeUrl = '';

    function showToast(msg) {
        if (!toast) return;
        toast.textContent = msg;
        toast.hidden = false;
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.hidden = true; }, 3400);
    }

    function setButtons(state, label) {
        buttons.forEach(function (b) {
            if (b.classList.contains('is-limit')) return;
            var lab = b.querySelector('[data-dl-label]');
            var icon = b.querySelector('.material-icons');
            if (!b.dataset.origLabel && lab) b.dataset.origLabel = lab.textContent;
            if (state === 'idle') {
                b.disabled = false;
                b.removeAttribute('aria-disabled');
                b.removeAttribute('aria-busy');
                b.classList.remove('is-done');
                if (lab) lab.textContent = b.dataset.origLabel || lab.textContent;
                if (icon) icon.textContent = 'file_download';
            } else if (state === 'loading') {
                b.disabled = true;
                b.setAttribute('aria-busy', 'true');
                if (lab) lab.textContent = 'অপেক্ষা করুন…';
                if (icon) icon.textContent = 'hourglass_top';
            } else if (state === 'gate') {
                b.disabled = true;
                b.removeAttribute('aria-busy');
                if (lab) lab.textContent = label || 'গেট চলছে…';
                if (icon) icon.textContent = 'timer';
            } else if (state === 'done') {
                b.disabled = true;
                b.removeAttribute('aria-busy');
                b.classList.add('is-done');
                if (lab) lab.textContent = 'ডাউনলোড শুরু হয়েছে';
                if (icon) icon.textContent = 'check_circle';
            }
        });
    }

    function finishDownload() {
        if (phase === 'done') return;
        phase = 'done';
        setButtons('done');
        if (panel) panel.hidden = true;
        if (doneBox) doneBox.hidden = false;
        if (freeNote) {
            var left = parseInt(freeNote.dataset.left || '', 10);
            if (!isNaN(left)) {
                left = Math.max(0, left - 1);
                freeNote.dataset.left = String(left);
                var strong = freeNote.querySelector('strong');
                if (strong) strong.textContent = 'আজ আর ' + bn(left) + 'টি ফ্রি ডাউনলোড বাকি';
            }
        }
        showToast('ডাউনলোড শুরু হয়েছে — ফাইলটি ডিভাইসে সেভ হচ্ছে।');
        setTimeout(function () {
            phase = 'idle';
            setButtons('idle');
            if (doneBox) doneBox.hidden = true;
        }, 6000);
    }

    function openGate(url) {
        if (!panel || !frame) { window.location.href = url; return; }
        phase = 'loading';
        activeUrl = url;
        setButtons('loading');
        panel.hidden = false;
        if (doneBox) doneBox.hidden = true;
        if (loading) loading.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        frame.src = url;
    }

    if (frame) {
        frame.addEventListener('load', function () {
            if (loading) loading.hidden = true;
            if (phase === 'loading') {
                phase = 'gate';
                setButtons('gate', 'গেট চলছে…');
            }
            // Same-origin gate page: watch its download button so the
            // page can show the done state + decrement the counter
            // when the visitor actually starts the file download.
            try {
                var doc = frame.contentDocument;
                if (!doc) return;
                var dl = doc.getElementById('dlBtn');
                if (dl && !dl.dataset.tplWatched) {
                    dl.dataset.tplWatched = '1';
                    dl.addEventListener('click', function () {
                        if (!dl.classList.contains('disabled')) {
                            setTimeout(finishDownload, 400);
                        }
                    });
                }
                // Limit page (429) has no dlBtn: surface it as limit.
                if (!dl && doc.title && doc.title.indexOf('সীমা শেষ') !== -1) {
                    phase = 'idle';
                    setButtons('idle');
                    showToast('আজকের ফ্রি ডাউনলোডের সীমা শেষ।');
                }
            } catch (err) { /* cross-origin guard; gate still works */ }
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            if (panel) panel.hidden = true;
            if (frame) frame.removeAttribute('src');
            phase = 'idle';
            setButtons('idle');
            showToast('ডাউনলোড বাতিল করা হয়েছে।');
        });
    }

    buttons.forEach(function (b) {
        b.addEventListener('click', function (ev) {
            if (b.disabled || phase === 'loading' || phase === 'gate') {
                ev.preventDefault();
                return;
            }
            if (b.dataset.dlMode === 'gate') {
                ev.preventDefault();
                openGate(b.dataset.gateUrl);
            } else if (b.dataset.dlMode === 'direct') {
                phase = 'loading';
                setButtons('loading');
                setTimeout(finishDownload, 900);
            }
        });
    });

    if (freeNote) {
        var gateBtn = document.querySelector('[data-dl-mode="gate"][data-free-left]');
        if (gateBtn) freeNote.dataset.left = gateBtn.dataset.freeLeft;
    }
})();
