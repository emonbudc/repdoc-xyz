/**
 * Repdoc VWB সহায়ক — govt field-map capture helper (Phase 4).
 *
 * READ-ONLY. Paste into the DevTools console on the LIVE government form
 * (https://dwavwb.gov.bd/vwb/applicant/vgd/form). It dumps the form's
 * actual field names / ids / option values as a downloadable JSON file
 * so the live map can be compared with govt-field-map.js.
 *
 * It does NOT submit anything, does NOT touch OTP/captcha, and does NOT
 * record field VALUES (only whether a field is filled) — no applicant
 * personal data (NID, mobile, names) ever lands in the capture. The
 * success modal's text is captured (it contains no personal data).
 *
 * Usage:
 *   1. Open the govt form in Chrome.
 *   2. DevTools (F12) → Console → paste this whole file → Enter.
 *   3. A file named vwb-govt-form-capture-YYYYMMDD-HHMMSS.json downloads.
 *   4. Compare it with govt-field-map.js; note any name/id that changed.
 */
(function () {
    'use strict';

    function safeText(s) {
        return String(s || '').replace(/\s+/g, ' ').trim();
    }

    var form = document.querySelector('#formApplicant');
    if (!form) {
        console.error('[vwb-capture] #formApplicant not found — open the VWB form page first.');
        return;
    }

    var fields = [];
    form.querySelectorAll('input, select, textarea').forEach(function (el) {
        var entry = {
            tag: el.tagName.toLowerCase(),
            id: el.id || null,
            name: el.getAttribute('name') || null,
            type: el.getAttribute('type') || null,
            filled: el.value !== '' && el.value !== null,
        };
        if (el.tagName === 'SELECT') {
            entry.options = [];
            for (var i = 0; i < el.options.length; i++) {
                entry.options.push({ value: el.options[i].value, label: safeText(el.options[i].textContent) });
            }
            entry.selected = null; // (which option is chosen is not recorded)
        }
        if (el.tagName === 'INPUT' && el.type === 'radio') {
            entry.value = el.value;
            entry.checked = el.checked;
        }
        if (el.tagName === 'INPUT' && el.type === 'checkbox') {
            entry.checked = el.checked;
        }
        // VALUES ARE DELIBERATELY NOT RECORDED (personal data).
        fields.push(entry);
    });

    var modal = document.querySelector('#submitModal');
    var capture = {
        capturedAt: new Date().toISOString(),
        pageUrl: window.location.href,
        pageTitle: document.title,
        form: { id: form.id, action: form.getAttribute('action'), method: form.getAttribute('method') },
        fieldCount: fields.length,
        fields: fields,
        submitButton: (function () {
            var b = document.querySelector('#btnSave');
            return b ? { id: b.id, type: b.type, text: safeText(b.textContent) } : null;
        })(),
        successModal: modal ? {
            present: true,
            visible: modal.classList.contains('show') || modal.style.display === 'block',
            text: safeText(modal.textContent).slice(0, 1000),
        } : { present: false },
    };

    var blob = new Blob([JSON.stringify(capture, null, 2)], { type: 'application/json' });
    var a = document.createElement('a');
    var stamp = new Date().toISOString().slice(0, 19).replace(/[-:T]/g, '');
    a.href = URL.createObjectURL(blob);
    a.download = 'vwb-govt-form-capture-' + stamp + '.json';
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);

    console.log('[vwb-capture] Done: ' + capture.fieldCount + ' fields, modal present=' + capture.successModal.present + '. File downloaded: ' + a.download);
    console.log('[vwb-capture] No field VALUES were recorded (personal data stays on the page).');
})();
