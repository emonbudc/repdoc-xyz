/**
 * Repdoc VWB সহায়ক — government-form content script (Phase 3, plan §7).
 *
 * Runs on https://dwavwb.gov.bd/vwb/*, acts only on the applicant form
 * (/vwb/applicant/vgd/form). Reads the pending application from
 * chrome.storage.session (handed over by content-repdoc.js — see that
 * file for why the govt side cannot fetch it itself), fills the form
 * field by field from govt-field-map.js, and watches for the success modal.
 *
 * HARD RULES (plan §7 + Boss's standing rules):
 *  - NEVER clicks the submit button (#btnSave). The OPERATOR clicks it.
 *  - NEVER touches the captcha (#recaptchaResponse) or any OTP field.
 *    OTP is typed by the applicant, captcha is solved by the human.
 *  - NEVER fabricates a photo (nidPhotoData) or any value not in the
 *    saved application. Unfilled fields are REPORTED, not guessed.
 *  - The success modal contains NO application number (verified from the
 *    saved live form). The operator reads the number from the print view
 *    and confirms it in the panel — only then does the fee move.
 */
(function () {
    'use strict';

    var PENDING_KEY = 'vwb_pending_direct_apply';
    // Applicable fee for the acting user, carried in the pending handoff
    // (content-repdoc.js, from the get API). 5 by default; 0 = admin
    // exempt (Boss decision 2026-12-12). Resolved in showConfirm().
    function feeAmount(pending) {
        return (pending && typeof pending.fee === 'number') ? pending.fee : 5;
    }

    function maskNid(nid) {
        nid = String(nid || '');
        if (nid.length <= 4) return '****';
        return '******' + nid.slice(-4);
    }

    function el(html) {
        var d = document.createElement('div');
        d.innerHTML = html;
        return d.firstElementChild;
    }

    /* ---------------- panel ---------------- */

    var panel = null;
    var panelBody = null;

    function buildPanel() {
        panel = el(
            '<div id="vwb-ext-panel" role="status">' +
            '<div class="vwb-ext-head"><span>Repdoc VWB সহায়ক</span>' +
            '<button type="button" id="vwb-ext-close" title="বন্ধ করুন">✕</button></div>' +
            '<div class="vwb-ext-body" id="vwb-ext-body"></div>' +
            '</div>'
        );
        document.body.appendChild(panel);
        panelBody = panel.querySelector('#vwb-ext-body');
        panel.querySelector('#vwb-ext-close').addEventListener('click', function () {
            panel.remove();
            panel = null;
        });
    }

    function panelHtml(html) {
        if (panelBody) panelBody.innerHTML = html;
    }

    /* ---------------- filling ---------------- */

    function fillField(entry, app) {
        var value = app[entry.api];
        if (value === null || value === undefined || value === '') {
            return { filled: false, reason: 'empty' };
        }
        var F = window.VwbFill;
        try {
            if (entry.kind === 'nid-split') {
                var nid = String(value).replace(/\D/g, '');
                var main = document.querySelector(entry.govt);
                var ten = document.querySelector(entry.govt10);
                var seventeen = document.querySelector(entry.govt17);
                if (!main) return { filled: false, reason: 'missing' };
                F.setValue(main, nid);
                if (ten) F.setValue(ten, nid.length === 10 ? nid : '');
                if (seventeen) F.setValue(seventeen, nid.length === 17 ? nid : '');
                return { filled: true };
            }
            if (entry.kind === 'hidden' || entry.kind === 'text' || entry.kind === 'textarea') {
                var input = document.querySelector(entry.govt);
                if (!input) return { filled: false, reason: 'missing' };
                F.setValue(input, String(value));
                F.highlight(input);
                if (entry.also) {
                    var also = document.querySelector(entry.also);
                    if (also) { F.setValue(also, String(value)); F.highlight(also); }
                }
                return { filled: true };
            }
            if (entry.kind === 'hidden-by-name') {
                var byName = document.querySelectorAll('input[name="' + entry.govt + '"]');
                if (!byName.length) return { filled: false, reason: 'missing' };
                byName.forEach(function (n) { F.setValue(n, String(value)); });
                if (entry.alsoName) {
                    document.querySelectorAll('input[name="' + entry.alsoName + '"]').forEach(function (n) {
                        F.setValue(n, String(value));
                    });
                }
                return { filled: true };
            }
            if (entry.kind === 'select') {
                var sel = document.querySelector(entry.govt);
                if (!sel) return { filled: false, reason: 'missing' };
                var ok = false;
                for (var i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].value === String(value)) { ok = true; break; }
                }
                if (!ok) return { filled: false, reason: 'option-missing' };
                F.setValue(sel, String(value));
                F.highlight(sel);
                if (entry.also) {
                    var alsoSel = document.querySelector(entry.also);
                    if (alsoSel) { F.setValue(alsoSel, String(value)); F.highlight(alsoSel); }
                }
                return { filled: true };
            }
            if (entry.kind === 'dynamic-select') {
                var dyn = document.querySelector(entry.govt);
                if (!dyn) return { filled: false, reason: 'missing' };
                return { filled: false, reason: 'dynamic-pending', select: dyn, entry: entry, value: String(value) };
            }
            if (entry.kind === 'radio') {
                var done = F.setRadio(entry.govt, String(value));
                if (!done) return { filled: false, reason: 'option-missing' };
                var checked = document.querySelector('input[type="radio"][name="' + entry.govt + '"]:checked');
                if (checked) F.highlight(checked.closest('label') || checked);
                return { filled: true };
            }
            if (entry.kind === 'checkbox') {
                var box = document.querySelector(entry.govt);
                if (!box) return { filled: false, reason: 'missing' };
                F.setChecked(box, value === 1 || value === '1' || value === true);
                F.highlight(box);
                return { filled: true };
            }
            if (entry.kind === 'none' || entry.kind === 'cascade-part') {
                return { filled: false, reason: 'skipped' };
            }
        } catch (e) {
            return { filled: false, reason: 'error' };
        }
        return { filled: false, reason: 'unknown-kind' };
    }

    async function fillForm(app, map) {
        var filled = [];
        var unfilled = [];
        var dynamics = [];

        // 1. Permanent-address cascading geo first (parent → child order).
        var chain = ['divisionId', 'districtId', 'upazilaId', 'unionId'];
        var chainSteps = [];
        var chainValues = {};
        chain.forEach(function (apiName) {
            var entry = map.fields.find(function (f) { return f.api === apiName; });
            if (entry && app[apiName] !== undefined && app[apiName] !== '' && app[apiName] !== 0) {
                chainSteps.push({ selector: entry.govt, value: String(app[apiName]) });
                chainValues[apiName] = String(app[apiName]);
            }
        });
        if (chainSteps.length) {
            var res = await window.VwbFill.setCascading(chainSteps);
            chain.forEach(function (apiName) {
                if (chainValues[apiName] !== undefined) {
                    if (res.ok) filled.push(apiName);
                    else unfilled.push({ api: apiName, reason: res.reason || 'cascade-failed' });
                }
            });
        }

        // 2. Everything else (skip cascade parts — handled above — and 'none').
        for (var i = 0; i < map.fields.length; i++) {
            var entry = map.fields[i];
            if (entry.kind === 'cascade' || entry.kind === 'cascade-part' || entry.kind === 'none') continue;
            if (entry.api === 'divisionId' || entry.api === 'districtId' || entry.api === 'upazilaId' || entry.api === 'unionId') continue;
            var r = fillField(entry, app);
            if (r.filled) filled.push(entry.api);
            else if (r.reason === 'dynamic-pending') dynamics.push(r);
            else if (r.reason !== 'skipped') unfilled.push({ api: entry.api, reason: r.reason });
        }

        // 3. Dynamic selects (provider/bank/branch): wait for the options.
        for (var j = 0; j < dynamics.length; j++) {
            var d = dynamics[j];
            var ready = await window.VwbFill.waitForOption(d.select, d.value, 10000);
            if (ready) {
                window.VwbFill.setValue(d.select, d.value);
                window.VwbFill.highlight(d.select);
                filled.push(d.entry.api);
            } else {
                unfilled.push({ api: d.entry.api, reason: 'option-missing' });
            }
        }

        return { filled: filled, unfilled: unfilled };
    }

    /* ---------------- success watch + confirm ---------------- */

    function watchSuccess(pending, map) {
        var modal = document.querySelector(map.successModalSelector);
        if (!modal) return;
        var done = false;
        function check() {
            if (done) return;
            var visible = modal.classList.contains('show')
                || modal.style.display === 'block'
                || modal.getAttribute('aria-hidden') === 'false'
                || (modal.offsetParent !== null && modal.textContent.indexOf(map.successText) !== -1);
            if (visible && modal.textContent.indexOf(map.successText) !== -1) {
                done = true;
                showConfirm(pending);
            }
        }
        var observer = new MutationObserver(check);
        observer.observe(modal, { attributes: true, childList: true, subtree: true, characterData: true });
        check();
    }

    function showConfirm(pending) {
        var fee = feeAmount(pending);
        var confirmBtnText = fee > 0 ? 'নিশ্চিত করুন — ৳৫ ফি কাটা হবে' : 'নিশ্চিত করুন — কোনো ফি নেই';
        var confirmIntro = fee > 0
            ? 'সফলতার পাতায় আবেদন নম্বর দেখানো হয় না। প্রিন্ট ভিউ থেকে নম্বরটি দেখে এখানে বসিয়ে নিশ্চিত করুন — তারপরই Repdoc থেকে ৳৫ ফি কাটা হবে।'
            : 'সফলতার পাতায় আবেদন নম্বর দেখানো হয় না। প্রিন্ট ভিউ থেকে নম্বরটি দেখে এখানে বসিয়ে নিশ্চিত করুন — অ্যাডমিনের জন্য কোনো ফি নেই।';
        panelHtml(
            '<p><b>সরকারি ফরমে জমা সফল হয়েছে!</b></p>' +
            '<p>' + confirmIntro + '</p>' +
            '<label class="vwb-ext-label" for="vwb-ext-govt-no">সরকারি আবেদন নম্বর</label>' +
            '<input id="vwb-ext-govt-no" class="vwb-ext-input" type="text" placeholder="প্রিন্ট ভিউতে দেখা নম্বরটি বসান" autocomplete="off">' +
            '<button type="button" id="vwb-ext-confirm" class="vwb-ext-btn">' + confirmBtnText + '</button>' +
            '<p class="vwb-ext-note">নম্বর না মিললে ফি কাটা হবে না; আবেদন খসড়াই থাকবে।</p>'
        );
        var btn = panel.querySelector('#vwb-ext-confirm');
        var input = panel.querySelector('#vwb-ext-govt-no');
        btn.addEventListener('click', function () {
            var no = (input.value || '').trim();
            if (!no) {
                input.focus();
                input.placeholder = 'আগে নম্বরটি বসান';
                return;
            }
            btn.disabled = true;
            btn.textContent = 'পাঠানো হচ্ছে…';
            chrome.runtime.sendMessage({ type: 'vwb:submit-result', id: pending.id, govt_application_no: no }, function (res) {
                if (chrome.runtime.lastError || !res || !res.ok) {
                    btn.disabled = false;
                    btn.textContent = confirmBtnText;
                    if (res && res.error === 'repdoc_tab_unreachable') {
                        panelHtml(fee > 0
                            ? '<p><b>নম্বরটি সংরক্ষণ করা হয়েছে।</b></p><p>Repdoc ট্যাব খোলা নেই, তাই ফি এখনো কাটা হয়নি। Repdoc VWB তালিকা খুললেই ফি কাটা হবে। এই ট্যাব বন্ধ করে দিন।</p>'
                            : '<p><b>নম্বরটি সংরক্ষণ করা হয়েছে।</b></p><p>Repdoc ট্যাব খোলা নেই, তাই এখনো নিশ্চিত হয়নি। Repdoc VWB তালিকা খুললেই নিশ্চিত হবে। এই ট্যাব বন্ধ করে দিন।</p>');
                    } else {
                        panelHtml('<p><b>Repdoc-এ পাঠানো যায়নি।</b></p><p>আবার চেষ্টা করুন, অথবা Repdoc তালিকা থেকে আবেদনটি দেখে নিন — ফি কাটা হয়নি।</p>');
                    }
                    return;
                }
                panelHtml(fee > 0
                    ? '<p><b>Repdoc-এ পাঠানো হয়েছে।</b></p><p>Repdoc তালিকায় আবেদনটি “জমা দেওয়া” দেখাবে এবং ৳৫ ফি কাটা হবে। প্রিন্ট ভিউ থেকে আবেদনপত্রের কপি রেখে দিন।</p>'
                    : '<p><b>Repdoc-এ পাঠানো হয়েছে।</b></p><p>Repdoc তালিকায় আবেদনটি “জমা দেওয়া” দেখাবে এবং কোনো ফি কাটা হবে না (অ্যাডমিন ছাড়)। প্রিন্ট ভিউ থেকে আবেদনপত্রের কপি রেখে দিন।</p>');
            });
        });
    }

    /* ---------------- main ---------------- */

    function isFormPage() {
        return window.location.pathname.indexOf('/vwb/applicant/vgd/form') !== -1;
    }

    async function main() {
        if (!isFormPage()) return;
        var map = window.VwbGovtFieldMap;
        var F = window.VwbFill;
        if (!map || !F) return;
        var stored = await new Promise(function (resolve) {
            chrome.storage.session.get([PENDING_KEY], function (res) { resolve(res[PENDING_KEY] || null); });
        });
        if (!stored || !stored.application || !stored.id) return; // No direct-apply in progress.

        var app = stored.application;
        buildPanel();
        panelHtml('<p>Repdoc থেকে তথ্য বসানো হচ্ছে…</p>');

        // Wait for the form itself.
        var form = await F.waitFor(map.formSelector, 15000);
        if (!form) {
            panelHtml('<p><b>সরকারি ফরম পাওয়া যায়নি।</b></p><p>পাতা রিফ্রেশ করে আবার চেষ্টা করুন। আবেদন খসড়াই আছে, ফি কাটা হয়নি।</p>');
            return;
        }

        var result = await fillForm(app, map);
        var unfilledList = result.unfilled.map(function (u) {
            return '<li>' + u.api + ' — ' + u.reason + '</li>';
        }).join('');

        panelHtml(
            '<p><b>তথ্য বসানো হয়েছে — যাচাই করুন।</b></p>' +
            '<p>আবেদনকারী: ' + maskNid(app.applicationNid) + ' · ' + result.filled.length + 'টি ঘর বসেছে' +
            (result.unfilled.length ? ' · ' + result.unfilled.length + 'টি বসেনি' : '') + '।</p>' +
            (result.unfilled.length ? '<p>যেগুলো বসেনি (হাতে বসান):</p><ul>' + unfilledList + '</ul>' : '') +
            '<p>OTP আবেদনকারীর মোবাইলে আসবে — <b>আবেদনকারী নিজে টাইপ করবেন</b>। ক্যাপচা নিজে সমাধান করুন। তারপর <b>“সংরক্ষণ করুন”</b> বোতাম নিজে চাপুন — এক্সটেনশন জমা বোতাম চাপে না।</p>' +
            '<p class="vwb-ext-note">এই ফরম সরাসরি খোলা হয়েছে (OTP ধাপ ছাড়া)। জমা দেওয়ার পর সরকারি সার্ভার কী বলে, সেটাই আসল পরীক্ষা — ভুল দেখালে আবেদন খসড়াই থাকবে, ফি কাটা হবে না।</p>' +
            '<button type="button" id="vwb-ext-cancel" class="vwb-ext-btn-secondary">বাতিল করুন</button>'
        );
        var cancel = panel.querySelector('#vwb-ext-cancel');
        if (cancel) {
            cancel.addEventListener('click', function () {
                chrome.runtime.sendMessage({ type: 'vwb:cancel-direct-apply', id: stored.id }, function () {
                    void chrome.runtime.lastError;
                });
                panelHtml('<p>বাতিল করা হয়েছে। আবেদন খসড়াই আছে, ফি কাটা হয়নি। এই ট্যাব বন্ধ করে দিন।</p>');
            });
        }

        watchSuccess(stored, map);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', main);
    } else {
        main();
    }
})();
