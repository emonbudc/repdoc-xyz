/* Repdoc — login-flow V4 progressive enhancements.
   Every behaviour here is decorative: with JavaScript disabled each
   form keeps working exactly as the server renders it.
   - OTP verify: six digit boxes layered over the real code input.
   - Password fields: show/hide toggle.
   - Register/reset: password strength meter (visual only).
   - Server-rendered error alerts: one gentle shake. */
(function () {
    'use strict';

    /* ── OTP six-box layer ──────────────────────────────────────── */
    var codeInput = document.querySelector('input.otp-input[name="code"]');
    if (codeInput && codeInput.form) {
        var boxesWrap = document.createElement('div');
        boxesWrap.className = 'otp-boxes';
        boxesWrap.setAttribute('aria-hidden', 'false');

        var boxes = [];
        for (var i = 0; i < 6; i++) {
            var box = document.createElement('input');
            box.type = 'text';
            box.className = 'otp-box';
            box.inputMode = 'numeric';
            box.setAttribute('autocomplete', i === 0 ? 'one-time-code' : 'off');
            box.setAttribute('aria-label', 'কোডের ডিজিট ' + (i + 1));
            box.maxLength = 1;
            boxesWrap.appendChild(box);
            boxes.push(box);
        }

        codeInput.parentNode.insertBefore(boxesWrap, codeInput);
        codeInput.classList.add('otp-real-hidden');
        codeInput.removeAttribute('autofocus');

        var syncFromBoxes = function () {
            var value = '';
            boxes.forEach(function (b) { value += b.value; });
            codeInput.value = value;
        };

        var fillBoxes = function (digits, focusIndex) {
            boxes.forEach(function (b, idx) { b.value = digits.charAt(idx) || ''; });
            syncFromBoxes();
            var target = boxes[Math.min(focusIndex, 5)];
            if (target) target.focus();
        };

        boxes.forEach(function (box, idx) {
            box.addEventListener('input', function () {
                var digits = box.value.replace(/\D+/g, '');
                if (digits.length > 1) {
                    var before = boxes.slice(0, idx).map(function (b) { return b.value; }).join('');
                    fillBoxes((before + digits).slice(0, 6), idx + digits.length);
                    return;
                }
                box.value = digits;
                syncFromBoxes();
                if (digits && idx < 5) boxes[idx + 1].focus();
            });
            box.addEventListener('keydown', function (ev) {
                if (ev.key === 'Backspace' && !box.value && idx > 0) {
                    boxes[idx - 1].focus();
                } else if (ev.key === 'ArrowLeft' && idx > 0) {
                    boxes[idx - 1].focus();
                } else if (ev.key === 'ArrowRight' && idx < 5) {
                    boxes[idx + 1].focus();
                }
            });
            box.addEventListener('paste', function (ev) {
                ev.preventDefault();
                var text = (ev.clipboardData || window.clipboardData).getData('text') || '';
                var digits = text.replace(/\D+/g, '').slice(0, 6);
                if (digits) fillBoxes(digits, digits.length);
            });
            box.addEventListener('focus', function () { box.select(); });
        });

        if (codeInput.value) {
            fillBoxes(codeInput.value.replace(/\D+/g, '').slice(0, 6), 6);
        }
        boxes[0].focus();
    }

    /* ── Password show/hide toggle ──────────────────────────────── */
    var eyeSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOffSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.6 10.6 0 0 1 12 19c-7 0-11-7-11-7a17.6 17.6 0 0 1 4.06-4.94M9.9 4.24A9.5 9.5 0 0 1 12 5c7 0 11 7 11 7a17.7 17.7 0 0 1-2.16 3.19M14.12 14.12A3 3 0 1 1 9.88 9.88"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    document.querySelectorAll('input[type="password"]').forEach(function (input) {
        var wrap = document.createElement('span');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'pw-toggle';
        toggle.innerHTML = eyeSvg;
        toggle.setAttribute('aria-label', 'পাসওয়ার্ড দেখান');
        toggle.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.innerHTML = show ? eyeOffSvg : eyeSvg;
            toggle.setAttribute('aria-label', show ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখান');
            input.focus();
        });
        wrap.appendChild(toggle);
    });

    /* ── Password strength meter (register + reset only) ────────── */
    var pw = document.querySelector('input[name="password"]');
    var confirmPw = document.querySelector('input[name="confirm_password"]');
    if (pw && confirmPw) {
        var meter = document.createElement('div');
        meter.className = 'pw-meter';
        meter.setAttribute('aria-hidden', 'true');
        var track = document.createElement('span');
        track.className = 'pw-meter-track';
        var bar = document.createElement('i');
        bar.className = 'pw-meter-bar';
        track.appendChild(bar);
        var label = document.createElement('span');
        label.className = 'pw-meter-label';
        meter.appendChild(track);
        meter.appendChild(label);

        var field = pw.closest('.field');
        if (field) field.appendChild(meter);

        var levels = [
            { text: '', color: 'transparent', width: '0%' },
            { text: 'দুর্বল', color: '#B42318', width: '25%' },
            { text: 'মোটামুটি', color: '#DC8A00', width: '50%' },
            { text: 'ভালো', color: '#0B57D0', width: '75%' },
            { text: 'শক্তিশালী', color: '#12A065', width: '100%' }
        ];
        pw.addEventListener('input', function () {
            var v = pw.value;
            var score = 0;
            if (v.length >= 6) score++;
            if (v.length >= 10) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) score++;
            if (v.length > 0 && score === 0) score = 1;
            var level = levels[score];
            bar.style.width = level.width;
            bar.style.backgroundColor = level.color;
            label.textContent = v.length ? level.text : '';
        });
    }

    /* ── Error alert shake ──────────────────────────────────────── */
    document.querySelectorAll('.alert-error').forEach(function (alert) {
        alert.classList.add('auth-shake');
    });
})();
