/**
 * Repdoc VWB সহায়ক — Repdoc-side content script (Phase 3, plan §7).
 *
 * Runs on https://repdoc.xyz/tools/vwb/* and
 * https://tools.repdoc.xyz/tools/vwb/* (the live tool 301-redirects to the
 * tools subdomain — verified 2026-12-12).
 *
 * Page handshake (see tools/vwb/assets/direct-apply.js):
 *   {source:'repdoc', type:'vwb:version-check', nonce}
 *     → {source:'repdoc-vwb-ext', type:'vwb:version', version, nonce}
 *   {source:'repdoc', type:'vwb:direct-apply', id, sendOtp:false, nonce}
 *     → {source:'repdoc-vwb-ext', type:'vwb:direct-result', ok, error?, nonce}
 *
 * CORRECTED HANDOFF (deviation from plan §7 step 5, forced by the Repdoc
 * session cookie being SameSite=Lax): a cross-origin fetch from
 * dwavwb.gov.bd cannot carry the Repdoc session, so the govt content
 * script CANNOT fetch the application itself. Instead this script —
 * same-origin with the Repdoc tool page — fetches the application
 * (GET get&id=, session cookie sent), hands the record to the background,
 * which holds it in chrome.storage.session until the govt form is done,
 * then opens the govt form tab. The record is cleared on completion,
 * cancel, tab close, or browser restart; it is never written to
 * chrome.storage.local/sync and never leaves the two sites.
 *
 * Completion leg: when the govt side confirms the govt_application_no,
 * the background forwards it here, and this script posts it to the page
 * as {source:'repdoc-vwb-ext', type:'vwb:submitted', id,
 * govt_application_no}. The Repdoc PAGE then calls the submission
 * endpoint itself (same-origin, fresh CSRF) — the only place the ৳5 fee
 * moves. This script never calls the submission endpoint.
 *
 * This script never reads OTP/captcha and never touches the submit button.
 */
(function () {
    'use strict';

    var API = 'lib/vwb_applications.php';

    function reply(msg) {
        window.postMessage(Object.assign({ source: 'repdoc-vwb-ext' }, msg), '*');
    }

    function getVersion() {
        return new Promise(function (resolve) {
            var done = false;
            function finish(v) { if (!done) { done = true; resolve(v); } }
            try {
                chrome.runtime.sendMessage({ type: 'vwb:get-version' }, function (res) {
                    if (chrome.runtime.lastError || !res || !res.version) {
                        finish(chrome.runtime.getManifest().version);
                    } else {
                        finish(res.version);
                    }
                });
                setTimeout(function () { finish(chrome.runtime.getManifest().version); }, 2000);
            } catch (e) {
                finish(chrome.runtime.getManifest().version);
            }
        });
    }

    async function handleDirectApply(data) {
        var id = parseInt(data.id, 10);
        if (!id || id <= 0) {
            reply({ type: 'vwb:direct-result', ok: false, error: 'আবেদন নম্বর সঠিক নয়।', nonce: data.nonce });
            return;
        }
        try {
            // Same-origin fetch — the Repdoc session cookie is sent.
            var res = await fetch(API + '?action=get&id=' + id, { credentials: 'same-origin' });
            var got = await res.json();
            if (!got || !got.ok) {
                reply({ type: 'vwb:direct-result', ok: false, error: 'আবেদন পাওয়া যায়নি। পাতা রিফ্রেশ করে আবার চেষ্টা করুন।', nonce: data.nonce });
                return;
            }
            if ((got.meta && got.meta.status) !== 'pending') {
                reply({ type: 'vwb:direct-result', ok: false, error: 'আবেদনটি আর খসড়া নেই — সরাসরি আবেদন করা যাবে না।', nonce: data.nonce });
                return;
            }
            var open = await new Promise(function (resolve) {
                chrome.runtime.sendMessage({
                    type: 'vwb:open-govt-form',
                    id: id,
                    repdocOrigin: window.location.origin,
                    application: got.application,
                    // Applicable direct-apply fee for the acting user
                    // (0 = admin exempt, Boss decision 2026-12-12), so the
                    // govt-side confirm panel shows the right wording.
                    fee: (got.meta && typeof got.meta.direct_fee === 'number') ? got.meta.direct_fee : 5,
                }, function (r) {
                    if (chrome.runtime.lastError) resolve({ ok: false, error: 'এক্সটেনশনের সাথে যোগাযোগ করা যায়নি।' });
                    else resolve(r || { ok: false, error: 'এক্সটেনশনের সাথে যোগাযোগ করা যায়নি।' });
                });
            });
            if (open && open.ok) {
                reply({ type: 'vwb:direct-result', ok: true, nonce: data.nonce });
            } else {
                reply({ type: 'vwb:direct-result', ok: false, error: (open && open.error) || 'সরকারি ফরম খোলা যায়নি।', nonce: data.nonce });
            }
        } catch (e) {
            reply({ type: 'vwb:direct-result', ok: false, error: 'সরাসরি আবেদন শুরু করা যায়নি — আবার চেষ্টা করুন।', nonce: data.nonce });
        }
    }

    window.addEventListener('message', function (ev) {
        if (ev.source !== window) return;
        var d = ev.data;
        if (!d || d.source !== 'repdoc') return;
        if (d.type === 'vwb:version-check') {
            getVersion().then(function (v) {
                reply({ type: 'vwb:version', version: v, nonce: d.nonce });
            });
        } else if (d.type === 'vwb:direct-apply') {
            handleDirectApply(d);
        }
    });

    // Completion leg: background forwards the govt result; pass it to the page.
    chrome.runtime.onMessage.addListener(function (msg) {
        if (msg && msg.type === 'vwb:submitted' && msg.id) {
            reply({ type: 'vwb:submitted', id: msg.id, govt_application_no: msg.govt_application_no });
        }
    });

    // Fallback leg: if the govt result arrived while this Repdoc tab was
    // closed or on another page, the background stored it under
    // 'vwb_submitted_pending'. Deliver it once on load, then clear it.
    try {
        chrome.storage.session.get(['vwb_submitted_pending'], function (res) {
            var p = res && res.vwb_submitted_pending;
            if (p && p.id && p.govt_application_no) {
                chrome.storage.session.remove(['vwb_submitted_pending'], function () {
                    reply({ type: 'vwb:submitted', id: p.id, govt_application_no: p.govt_application_no });
                });
            }
        });
    } catch (e) {
        // Storage unavailable — the live Repdoc tab path above still works.
    }
})();
