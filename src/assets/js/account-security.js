/* Repdoc — account security page. Everything Ajax, loading on every action. */
(function () {
    'use strict';
    var root = document.getElementById('acctsec');
    if (!root) return;
    var csrf = window.__acctsecCsrf || '';
    var state = {};
    try { state = JSON.parse(root.getAttribute('data-state') || '{}'); } catch (e) { state = {}; }
    var lastRow = null;
    var bn = function (n) {
        return String(n).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[+d]; });
    };

    function toast(msg) {
        var box = root.querySelector('[data-toasts]');
        var el = document.createElement('div');
        el.className = 'acctsec-toast';
        el.textContent = msg;
        box.appendChild(el);
        setTimeout(function () { el.remove(); }, 3400);
    }

    function setLoading(btn, on, label) {
        if (!btn) return;
        var spin = btn.querySelector('.acctsec-spinner');
        var lab = btn.querySelector('[data-submit-label]') || btn.querySelector('span:last-child');
        if (on) {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            if (spin) spin.hidden = false;
            if (lab) { btn.dataset.label = lab.textContent; lab.textContent = label || 'অপেক্ষা করুন…'; }
        } else {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            if (spin) spin.hidden = true;
            if (lab && btn.dataset.label) lab.textContent = btn.dataset.label;
        }
    }

    function ajax(data) {
        var body = new FormData();
        Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
        body.append('csrf_token', csrf);
        return fetch(window.location.pathname, {
            method: 'POST', body: body, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            var fresh = res.headers.get('X-CSRF-Token');
            if (fresh) { csrf = fresh; window.__acctsecCsrf = fresh; }
            return res.json();
        });
    }

    function showError(form, field, msg) {
        var el = form.querySelector('[data-error="' + field + '"]');
        if (el) { el.textContent = msg; el.hidden = false; }
        var input = form.querySelector('[name="' + field + '"]') ||
                    form.querySelector('[name="code"]');
        if (input) {
            input.setAttribute('aria-invalid', 'true');
            input.classList.remove('acctsec-shake');
            void input.offsetWidth;
            input.classList.add('acctsec-shake');
            input.focus();
        }
    }
    function clearErrors(form) {
        form.querySelectorAll('.acctsec-error').forEach(function (el) { el.hidden = true; });
        form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); });
    }

    function applyState(next) {
        if (!next) return;
        state = next;
        var ring = root.querySelector('.acctsec-ring-fill');
        var circ = 188.5;
        if (ring) ring.style.strokeDashoffset = String(circ * (1 - state.score_done / state.score_total));
        var ringText = root.querySelector('[data-ring-text]');
        if (ringText) ringText.textContent = bn(state.score_done) + '/' + bn(state.score_total);
        var pillT = root.querySelector('[data-pill="totp"]');
        if (pillT) {
            pillT.textContent = state.totp_enrolled ? '2FA চালু' : '2FA বন্ধ';
            pillT.className = 'adm-pill-glass ' + (state.totp_enrolled ? 'is-green' : 'is-amber');
        }
        var pillD = root.querySelector('[data-pill="device"]');
        if (pillD) {
            pillD.textContent = state.device_bound ? 'ডিভাইস বাঁধা আছে' : 'ডিভাইস বাঁধা নেই';
            pillD.className = 'adm-pill-glass ' + (state.device_bound ? 'is-green' : 'is-amber');
        }
        var subT = root.querySelector('[data-sub="totp"]');
        if (subT) subT.innerHTML = '<span class="acctsec-dot ' + (state.totp_enrolled ? 'is-on' : 'is-off') +
            '"></span>' + (state.totp_enrolled ? 'চালু আছে' : 'বন্ধ আছে');
        root.querySelectorAll('[data-status="totp"], [data-status="totp-head"]').forEach(function (el) {
            el.textContent = state.totp_enrolled ? 'চালু আছে' : 'বন্ধ আছে';
            el.className = 'acctsec-status ' + (state.totp_enrolled ? 'acctsec-status-green' : 'acctsec-status-amber');
        });
        var subD = root.querySelector('[data-sub="device"]');
        if (subD) subD.textContent = state.device_bound
            ? state.device_label + (state.device_is_this ? ' · এই ডিভাইস' : '')
            : 'কোনো ডিভাইস বাঁধা নেই';
        var stD = root.querySelector('[data-status="device"]');
        if (stD) {
            stD.textContent = state.device_bound ? (state.device_is_this ? 'এই ডিভাইস' : 'বাঁধা আছে') : 'বাঁধা নেই';
            stD.className = 'acctsec-status ' + (state.device_bound ? 'acctsec-status-green' : 'acctsec-status-amber');
        }
        var off = root.querySelector('[data-totp-off]');
        var on = root.querySelector('[data-totp-on]');
        if (off) off.hidden = state.totp_enrolled;
        if (on) on.hidden = !state.totp_enrolled;
    }

    /* ── Views (hash/history state, G1-06) ─────────────── */
    var embedded = !!root.closest('[data-profile-section="security"]');
    var pushedView = false;
    function hashFor(name) {
        if (name === 'list') return embedded ? '#security' : window.location.pathname + window.location.search;
        return (embedded ? '#security/' : '#') + name;
    }
    function viewFromHash() {
        var m = embedded
            ? window.location.hash.match(/^#security\/(password|totp|device)$/)
            : window.location.hash.match(/^#(password|totp|device)$/);
        return m ? m[1] : null;
    }
    function showView(name, push) {
        root.querySelectorAll('[data-view]').forEach(function (v) {
            v.hidden = v.getAttribute('data-view') !== name;
        });
        if (push && window.history.pushState) {
            window.history.pushState({ acctsec: name }, '', hashFor(name));
            pushedView = name !== 'list';
        }
        if (name !== 'list') {
            var view = root.querySelector('[data-view="' + name + '"]');
            var h = view.querySelector('.panel-head h2');
            if (h) h.focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: 'smooth' });
            if (name === 'totp' && !state.totp_enrolled) loadSecret();
        }
    }
    root.querySelectorAll('[data-open]').forEach(function (row) {
        row.addEventListener('click', function () {
            lastRow = row;
            showView(row.getAttribute('data-open'), true);
        });
    });
    root.querySelectorAll('[data-back]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (pushedView) { window.history.back(); return; }
            showView('list', false);
            if (window.history.replaceState) window.history.replaceState(null, '', hashFor('list'));
            if (lastRow) lastRow.focus({ preventScroll: true });
        });
    });
    window.addEventListener('popstate', function () {
        pushedView = false;
        if (embedded && window.location.hash === '#personal') return; /* tabs handle it */
        var name = viewFromHash() || 'list';
        showView(name, false);
        if (name === 'list' && lastRow) lastRow.focus({ preventScroll: true });
    });
    var initialView = viewFromHash();
    if (initialView) {
        lastRow = root.querySelector('[data-open="' + initialView + '"]');
        showView(initialView, false);
    }

    /* ── Modals ────────────────────────────────────────── */
    var openModalEl = null;
    var modalTrigger = null;
    function openModal(name, trigger) {
        var m = root.querySelector('[data-modal="' + name + '"]');
        if (!m) return;
        modalTrigger = trigger || document.activeElement;
        m.hidden = false;
        openModalEl = m;
        var first = m.querySelector('button, a');
        if (first) first.focus();
    }
    function closeModal() {
        if (!openModalEl || openModalEl.dataset.loading === '1') return;
        openModalEl.hidden = true;
        openModalEl = null;
        if (modalTrigger && document.contains(modalTrigger)) modalTrigger.focus({ preventScroll: true });
        modalTrigger = null;
    }
    root.querySelectorAll('[data-modal]').forEach(function (m) {
        m.addEventListener('click', function (ev) { if (ev.target === m) closeModal(); });
        m.querySelectorAll('[data-modal-close]').forEach(function (b) {
            b.addEventListener('click', closeModal);
        });
    });
    document.addEventListener('keydown', function (ev) {
        if (!openModalEl) return;
        if (ev.key === 'Escape') { closeModal(); return; }
        if (ev.key !== 'Tab') return;
        var items = Array.prototype.slice.call(openModalEl.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), [tabindex]:not([tabindex="-1"])'))
            .filter(function (el) { return el.offsetParent !== null; });
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
        else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
        else if (!openModalEl.contains(document.activeElement)) { ev.preventDefault(); first.focus(); }
    });
    function alertPopup(msg) {
        var t = root.querySelector('[data-alert-text]');
        if (t) t.textContent = msg;
        openModal('alert');
    }

    /* ── Password ──────────────────────────────────────── */
    root.querySelectorAll('[data-eye]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('.material-icons').textContent = show ? 'visibility_off' : 'visibility';
            btn.setAttribute('aria-label', show ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখান');
        });
    });
    var passForm = root.querySelector('[data-form="password"]');
    if (passForm) {
        var newInput = passForm.querySelector('[name="new_password"]');
        var meter = passForm.querySelector('[data-meter]');
        var meterLabel = passForm.querySelector('[data-meter-label]');
        var labels = ['', 'দুর্বল', 'মাঝারি', 'ভালো', 'শক্তিশালী'];
        newInput.addEventListener('input', function () {
            var v = newInput.value;
            if (!v) { meter.hidden = true; return; }
            var score = 0;
            if (v.length >= 8) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) score++;
            score = Math.max(1, Math.min(4, score));
            meter.hidden = false;
            meter.setAttribute('data-level', String(score));
            meterLabel.textContent = labels[score];
        });
        passForm.querySelectorAll('input[type="password"]').forEach(function (input) {
            input.addEventListener('keyup', function (ev) {
                var caps = passForm.querySelector('[data-caps]');
                if (caps && ev.getModifierState) caps.hidden = !ev.getModifierState('CapsLock');
            });
        });
        passForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            clearErrors(passForm);
            var current = passForm.querySelector('[name="current_password"]').value;
            var next = newInput.value;
            var confirm = passForm.querySelector('[name="confirm_password"]').value;
            if (!current) return showError(passForm, 'current_password', 'বর্তমান পাসওয়ার্ড দিন');
            if (next.length < 8) return showError(passForm, 'new_password', 'কমপক্ষে ৮ অক্ষর হতে হবে');
            if (next === current) return showError(passForm, 'new_password', 'নতুন পাসওয়ার্ড আগেরটার মতো হতে পারবে না');
            if (next !== confirm) return showError(passForm, 'confirm_password', 'দুটি পাসওয়ার্ড মিলছে না');
            var btn = passForm.querySelector('[data-submit]');
            setLoading(btn, true);
            passForm.querySelectorAll('input').forEach(function (i) { i.disabled = true; });
            ajax({ action: 'password', current_password: current, new_password: next, confirm_password: confirm })
                .then(function (res) {
                    setLoading(btn, false);
                    passForm.querySelectorAll('input').forEach(function (i) { i.disabled = false; });
                    if (res.ok) {
                        passForm.reset();
                        meter.hidden = true;
                        var ok = passForm.querySelector('[data-success]');
                        ok.innerHTML = '';
                        ok.appendChild(document.createTextNode(res.message));
                        if (res.note) {
                            var small = document.createElement('small');
                            small.textContent = res.note;
                            ok.appendChild(small);
                        }
                        ok.hidden = false;
                        var sub = root.querySelector('[data-sub="password"]');
                        if (sub) sub.textContent = 'এইমাত্র বদলানো হয়েছে';
                        applyState(res.state);
                    } else if (res.popup) {
                        alertPopup(res.error);
                    } else if (res.field) {
                        showError(passForm, res.field, res.error);
                    } else {
                        alertPopup(res.error || 'পাসওয়ার্ড বদল হয়নি — আবার চেষ্টা করুন।');
                    }
                })
                .catch(function () {
                    setLoading(btn, false);
                    passForm.querySelectorAll('input').forEach(function (i) { i.disabled = false; });
                    alertPopup('সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
                });
        });
    }

    /* ── 2FA ───────────────────────────────────────────── */
    var secretLoaded = false;
    var secretLoading = false;
    function secretError(show) {
        var box = root.querySelector('[data-secret-error]');
        if (box) box.hidden = !show;
        var qr = root.querySelector('[data-qr]');
        if (qr && show) qr.innerHTML = '';
    }
    function loadSecret() {
        if (secretLoaded || secretLoading) return;
        secretLoading = true;
        secretError(false);
        ajax({ action: 'totp_secret' }).then(function (res) {
            secretLoading = false;
            if (res.ok) {
                secretLoaded = true;
                var qr = root.querySelector('[data-qr]');
                if (qr) qr.innerHTML = res.qr_svg;
                var sec = root.querySelector('[data-secret]');
                if (sec) sec.textContent = res.secret;
                var next = root.querySelector('[data-totp-next]');
                if (next) next.disabled = false;
                var copy = root.querySelector('[data-copy]');
                if (copy) copy.disabled = false;
            } else if (res.state) {
                applyState(res.state);
            } else {
                secretError(true);
            }
        }).catch(function () {
            secretLoading = false;
            secretError(true);
        });
    }
    var secretRetry = root.querySelector('[data-secret-retry]');
    if (secretRetry) secretRetry.addEventListener('click', loadSecret);
    var copyBtn = root.querySelector('[data-copy]');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            if (!secretLoaded) return;
            var sec = root.querySelector('[data-secret]');
            var text = sec ? sec.textContent.replace(/\s+/g, '') : '';
            if (!text) return;
            var icon = copyBtn.querySelector('.material-icons');
            var done = function () {
                icon.textContent = 'check';
                toast('কপি হয়েছে');
                setTimeout(function () { icon.textContent = 'content_copy'; }, 1600);
            };
            var failed = function () {
                icon.textContent = 'content_copy';
                toast('কপি হয়নি — কীটি নিজে লিখে নিন');
            };
            var fallback = function () {
                var ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                var ok = false;
                try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
                ta.remove();
                if (ok) done(); else failed();
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(fallback);
            } else { fallback(); }
        });
    }
    function totpStep(n) {
        root.querySelectorAll('[data-totp-step]').forEach(function (el) {
            el.hidden = el.getAttribute('data-totp-step') !== String(n);
        });
        root.querySelectorAll('[data-totp-steps] li').forEach(function (li, i) {
            li.classList.toggle('is-active', i === n - 1);
            li.classList.toggle('is-done', i < n - 1);
        });
    }
    var nextBtn = root.querySelector('[data-totp-next]');
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (!secretLoaded) return;
            totpStep(2);
            var code = root.querySelector('#acctsec-totp-code');
            if (code) code.focus();
        });
    }
    var prevBtn = root.querySelector('[data-totp-prev]');
    if (prevBtn) prevBtn.addEventListener('click', function () { totpStep(1); });

    var confirmForm = root.querySelector('[data-form="totp-confirm"]');
    if (confirmForm) {
        confirmForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            clearErrors(confirmForm);
            var code = confirmForm.querySelector('[name="code"]').value.trim();
            if (code.length !== 6) return showError(confirmForm, 'totp_code', '৬ ডিজিটের কোড দিন');
            var btn = confirmForm.querySelector('[data-submit]');
            setLoading(btn, true);
            ajax({ action: 'totp_confirm', code: code }).then(function (res) {
                setLoading(btn, false);
                if (res.ok) {
                    applyState(res.state);
                    secretLoaded = false;
                    var ok = root.querySelector('[data-totp-success]');
                    ok.textContent = res.message;
                    ok.hidden = false;
                } else if (res.field) {
                    showError(confirmForm, res.field, res.error);
                } else {
                    alertPopup(res.error || 'কোড যাচাই করা যাচ্ছে না।');
                }
            }).catch(function () {
                setLoading(btn, false);
                alertPopup('সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
            });
        });
    }

    var disableForm = root.querySelector('[data-form="totp-disable"]');
    if (disableForm) {
        disableForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            clearErrors(disableForm);
            var code = disableForm.querySelector('[name="code"]').value.trim();
            if (code.length !== 6) return showError(disableForm, 'totp_disable_code', '৬ ডিজিটের কোড দিন');
            openModal('disable-confirm');
        });
    }
    var disableYes = root.querySelector('[data-disable-yes]');
    if (disableYes) {
        disableYes.addEventListener('click', function () {
            var modal = root.querySelector('[data-modal="disable-confirm"]');
            var code = disableForm.querySelector('[name="code"]').value.trim();
            modal.dataset.loading = '1';
            setLoading(disableYes, true);
            ajax({ action: 'totp_disable', code: code }).then(function (res) {
                modal.dataset.loading = '';
                setLoading(disableYes, false);
                closeModal();
                if (res.ok) {
                    disableForm.reset();
                    applyState(res.state);
                    totpStep(1);
                    secretLoaded = false;
                    var nextB = root.querySelector('[data-totp-next]');
                    if (nextB) nextB.disabled = true;
                    var copyB = root.querySelector('[data-copy]');
                    if (copyB) copyB.disabled = true;
                    loadSecret();
                    var ok = root.querySelector('[data-totp-success]');
                    ok.textContent = res.message;
                    ok.hidden = false;
                } else if (res.field) {
                    showError(disableForm, res.field, res.error);
                } else {
                    alertPopup(res.error || '2FA বন্ধ করা যায়নি — আবার চেষ্টা করুন।');
                }
            }).catch(function () {
                modal.dataset.loading = '';
                setLoading(disableYes, false);
                closeModal();
                alertPopup('সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
            });
        });
    }
    var resetOpen = root.querySelector('[data-reset-open]');
    if (resetOpen) resetOpen.addEventListener('click', function () { openModal('reset-info'); });

    /* ── Session countdown (mirrors 1h idle rule) ──────── */
    var timerEl = root.querySelector('[data-session-timer]');
    var remain = timerEl ? Math.max(0, Math.min(3599, parseInt(timerEl.getAttribute('data-remaining') || '3599', 10))) : 3599;
    function paintTimer() {
        if (!timerEl) return;
        var m = Math.floor(remain / 60), s = remain % 60;
        timerEl.textContent = bn(String(m).padStart(2, '0')) + ':' + bn(String(s).padStart(2, '0'));
    }
    ['click', 'keydown', 'touchstart'].forEach(function (evt) {
        document.addEventListener(evt, function () { remain = 3599; paintTimer(); }, { passive: true });
    });
    setInterval(function () {
        if (remain > 0) remain--;
        paintTimer();
    }, 1000);
    paintTimer();
})();
