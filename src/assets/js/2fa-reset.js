/* Repdoc — 2FA reset application. Ajax + loading on every action. */
(function () {
    'use strict';
    var card = document.getElementById('resetCard');
    if (!card) return;
    var csrf = window.__resetCsrf || '';
    var bn = function (n) {
        return String(n).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[+d]; });
    };

    function toast(msg) {
        var box = document.querySelector('[data-toasts]');
        var el = document.createElement('div');
        el.className = 'reset-toast';
        el.textContent = msg;
        box.appendChild(el);
        setTimeout(function () { el.remove(); }, 3400);
    }
    function alertBox(kind, msg) {
        var el = card.querySelector('[data-alert="' + kind + '"]');
        if (!el) return;
        el.textContent = msg || '';
        el.hidden = !msg;
    }
    function setLoading(btn, on) {
        if (!btn) return;
        var spin = btn.querySelector('.reset-spinner');
        var lab = btn.querySelector('[data-submit-label]');
        if (on) {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            if (spin) spin.hidden = false;
            if (lab) { btn.dataset.label = lab.textContent; lab.textContent = 'অপেক্ষা করুন…'; }
        } else {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            if (spin) spin.hidden = true;
            if (lab && btn.dataset.label) lab.textContent = btn.dataset.label;
        }
    }
    function ajax(form) {
        var body = new FormData(form);
        body.set('csrf_token', csrf);
        return fetch(window.location.pathname, {
            method: 'POST', body: body, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            var fresh = res.headers.get('X-CSRF-Token');
            if (fresh) csrf = fresh;
            return res.json();
        });
    }
    function showStep(n) {
        card.setAttribute('data-step', String(n));
        card.querySelectorAll('[data-panel]').forEach(function (p) {
            p.hidden = p.getAttribute('data-panel') !== String(n);
        });
        card.querySelectorAll('[data-step-item]').forEach(function (li) {
            var i = parseInt(li.getAttribute('data-step-item'), 10);
            li.classList.toggle('is-active', i === n);
            li.classList.toggle('is-done', i < n);
            var dot = li.querySelector('.reset-step-dot');
            if (dot) dot.innerHTML = i < n
                ? '<span class="material-icons" style="font-size:15px">check</span>'
                : bn(i);
        });
        var h = card.querySelector('[data-panel="' + n + '"] h2');
        if (h) h.focus({ preventScroll: true });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    showStep(parseInt(card.getAttribute('data-step') || '1', 10));

    function fieldError(form, field, msg) {
        var el = form.querySelector('[data-error="' + field + '"]');
        if (el) { el.textContent = msg; el.hidden = false; }
        var input = form.querySelector('[name="' + field + '"]');
        if (input) {
            input.classList.remove('reset-shake');
            void input.offsetWidth;
            input.classList.add('reset-shake');
        }
    }
    function clearErrors(form) {
        form.querySelectorAll('.reset-error').forEach(function (el) { el.hidden = true; });
    }

    /* Resend countdown */
    var resendBtn = card.querySelector('[data-resend]');
    var resendTimer = null;
    function startResendCountdown(seconds) {
        if (!resendBtn) return;
        var label = resendBtn.querySelector('[data-resend-label]');
        clearInterval(resendTimer);
        var left = seconds;
        function paint() {
            if (left > 0) {
                resendBtn.disabled = true;
                label.textContent = 'কোড আবার পাঠান (' + bn(left) + ')';
            } else {
                resendBtn.disabled = false;
                label.textContent = 'কোড আবার পাঠান';
                clearInterval(resendTimer);
            }
        }
        paint();
        resendTimer = setInterval(function () { left--; paint(); }, 1000);
    }
    if (resendBtn) startResendCountdown(parseInt(resendBtn.getAttribute('data-wait') || '0', 10));

    /* Step 1: send code */
    var sendForm = card.querySelector('[data-form="send"]');
    if (sendForm) {
        sendForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            clearErrors(sendForm);
            alertBox('error', '');
            var email = sendForm.querySelector('[name="email"]').value.trim();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                return fieldError(sendForm, 'email', 'সঠিক ইমেইল ঠিকানা দিন।');
            }
            var btn = sendForm.querySelector('[data-submit]');
            setLoading(btn, true);
            ajax(sendForm).then(function (res) {
                setLoading(btn, false);
                if (res.step === 2) {
                    var masked = card.querySelector('[data-masked]');
                    if (masked) masked.textContent = res.masked_email || '';
                    alertBox('success', res.success || '');
                    startResendCountdown(res.resend_wait || 60);
                    showStep(2);
                    var code = card.querySelector('#reset-code');
                    if (code) code.focus();
                } else {
                    alertBox('error', res.error || 'কোড পাঠানো যায়নি — আবার চেষ্টা করুন।');
                }
            }).catch(function () {
                setLoading(btn, false);
                alertBox('error', 'সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
            });
        });
    }

    /* Upload dropzones */
    card.querySelectorAll('[data-drop]').forEach(function (drop) {
        var name = drop.getAttribute('data-drop');
        var input = drop.querySelector('input[type="file"]');
        var thumb = drop.querySelector('.reset-thumb');
        var progress = drop.querySelector('.reset-progress');
        var bar = progress ? progress.querySelector('span') : null;
        var removeBtn = card.querySelector('[data-remove="' + name + '"]');
        var form = drop.closest('form');

        function fail(msg) {
            input.value = '';
            drop.classList.remove('has-file');
            thumb.hidden = true;
            if (removeBtn) removeBtn.hidden = true;
            if (form) fieldError(form, name, msg);
        }
        function handle(file) {
            if (!file) return;
            if (!/^image\/(jpeg|png)$/.test(file.type)) {
                return fail('ছবি JPG বা PNG হতে হবে (সর্বোচ্চ ৫ MB)।');
            }
            if (file.size > 5 * 1024 * 1024) {
                return fail('ছবি সর্বোচ্চ ৫ MB হতে পারবে।');
            }
            var err = form ? form.querySelector('[data-error="' + name + '"]') : null;
            if (err) err.hidden = true;
            thumb.src = URL.createObjectURL(file);
            thumb.hidden = false;
            drop.classList.add('has-file');
            if (removeBtn) removeBtn.hidden = false;
            if (progress && bar) {
                progress.hidden = false;
                bar.style.width = '0';
                requestAnimationFrame(function () { bar.style.width = '100%'; });
                setTimeout(function () { progress.hidden = true; }, 700);
            }
        }
        input.addEventListener('change', function () { handle(input.files[0]); });
        ['dragover', 'dragenter'].forEach(function (evt) {
            drop.addEventListener(evt, function (ev) { ev.preventDefault(); drop.classList.add('is-drag'); });
        });
        ['dragleave', 'drop'].forEach(function (evt) {
            drop.addEventListener(evt, function (ev) { ev.preventDefault(); drop.classList.remove('is-drag'); });
        });
        drop.addEventListener('drop', function (ev) {
            var file = ev.dataTransfer && ev.dataTransfer.files[0];
            if (file) {
                try {
                    var dt = new DataTransfer();
                    dt.items.add(file);
                    input.files = dt.files;
                } catch (e) { /* older browser: user picks manually */ }
                handle(file);
            }
        });
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                input.value = '';
                drop.classList.remove('has-file');
                thumb.hidden = true;
                removeBtn.hidden = true;
            });
        }
    });

    /* Step 2: submit application */
    var submitForm = card.querySelector('[data-form="submit"]');
    if (submitForm) {
        submitForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            clearErrors(submitForm);
            alertBox('error', '');
            var code = submitForm.querySelector('[name="code"]').value.trim();
            if (!/^\d{6}$/.test(code)) return fieldError(submitForm, 'code', '৬ ডিজিটের কোড দিন');
            if (!submitForm.querySelector('[name="nid_photo"]').files.length) {
                return fieldError(submitForm, 'nid_photo', 'NID কার্ডের ছবি দিন।');
            }
            if (!submitForm.querySelector('[name="selfie"]').files.length) {
                return fieldError(submitForm, 'selfie', 'আপনার সেলফি দিন।');
            }
            var btn = submitForm.querySelector('[data-submit]');
            setLoading(btn, true);
            ajax(submitForm).then(function (res) {
                setLoading(btn, false);
                if (res.done) {
                    alertBox('success', '');
                    showStep(3);
                    toast('আবেদন জমা হয়েছে');
                } else if (res.step === 1) {
                    alertBox('error', res.error || '');
                    showStep(1);
                } else {
                    alertBox('error', res.error || 'আবেদন জমা দেওয়া যায়নি — আবার চেষ্টা করুন।');
                    var codeInput = submitForm.querySelector('[name="code"]');
                    codeInput.classList.remove('reset-shake');
                    void codeInput.offsetWidth;
                    codeInput.classList.add('reset-shake');
                }
            }).catch(function () {
                setLoading(btn, false);
                alertBox('error', 'সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
            });
        });
    }

    /* Resend */
    var resendForm = card.querySelector('[data-form="resend"]');
    if (resendForm) {
        resendForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            if (resendBtn.disabled) return;
            resendBtn.disabled = true;
            ajax(resendForm).then(function (res) {
                if (res.ok) {
                    toast(res.success || 'নতুন কোড পাঠানো হয়েছে।');
                    startResendCountdown(res.resend_wait || 60);
                } else if (res.step === 1) {
                    alertBox('error', res.error || '');
                    showStep(1);
                } else {
                    alertBox('error', res.error || 'কোড পাঠানো যায়নি — আবার চেষ্টা করুন।');
                    startResendCountdown(res.resend_wait || 0);
                }
            }).catch(function () {
                resendBtn.disabled = false;
                alertBox('error', 'সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
            });
        });
    }
})();
