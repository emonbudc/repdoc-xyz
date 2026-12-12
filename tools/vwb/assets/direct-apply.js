/**
 * Repdoc VWB — direct-apply client (Phase 2).
 *
 * Shared by tools/vwb/list.php and tools/vwb/view.php.
 * Handshake (plan §7, exact):
 *   1. Page checks balance >= applicable fee (meta API: ৳5, or ৳0 for
 *      admin — Boss decision 2026-12-12, "অ্যাডমিন ছাড় পাবে"),
 *      application still pending (get API).
 *   2. Page checks the extension: posts
 *      {source:'repdoc', type:'vwb:version-check', nonce}
 *      and waits up to 15s for
 *      {source:'repdoc-vwb-ext', type:'vwb:version', version, nonce}.
 *   3. Page posts
 *      {source:'repdoc', type:'vwb:direct-apply', id, sendOtp:false, nonce}
 *      and waits for
 *      {source:'repdoc-vwb-ext', type:'vwb:direct-result', ok, error?, nonce}.
 *      The reply only acknowledges that the govt form tab was opened; the
 *      government result itself arrives later through the submission
 *      endpoint (the extension calls it after govt success).
 *   4. No balance / no extension / old extension / not pending → the flow
 *      never starts and a Bangla message explains why.
 *
 * The `nonce` field is an addition to the plan's message shapes (all
 * specified fields are still present): it lets the page match a reply to
 * its own request when several Repdoc tabs are open. content-repdoc.js
 * (Phase 3) echoes it.
 *
 * No applicant personal data is written to the console or to storage here.
 */
(function () {
    'use strict';

    var API = 'lib/vwb_applications.php';
    var VERSION_TIMEOUT_MS = 15000; // plan §7 — same timeout EasyApp uses
    var RESULT_TIMEOUT_MS = 30000;
    var completedIds = {}; // appId → true once its submission POST was attempted

    function nonce() {
        return Math.random().toString(36).slice(2) + Date.now().toString(36);
    }

    function bnDigits(s) {
        return String(s).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[+d]; });
    }

    function versionAtLeast(have, need) {
        var h = String(have || '0').split('.').map(function (x) { return parseInt(x, 10) || 0; });
        var n = String(need || '0').split('.').map(function (x) { return parseInt(x, 10) || 0; });
        for (var i = 0; i < Math.max(h.length, n.length); i++) {
            var a = h[i] || 0, b = n[i] || 0;
            if (a > b) return true;
            if (a < b) return false;
        }
        return true;
    }

    function waitForReply(type, wantNonce, timeoutMs) {
        return new Promise(function (resolve) {
            var done = false;
            function onMsg(ev) {
                var d = ev.data;
                if (!d || d.source !== 'repdoc-vwb-ext' || d.type !== type) return;
                if (wantNonce && d.nonce !== wantNonce) return;
                finish(d);
            }
            function finish(value) {
                if (done) return;
                done = true;
                window.removeEventListener('message', onMsg);
                clearTimeout(timer);
                resolve(value);
            }
            var timer = setTimeout(function () { finish(null); }, timeoutMs);
            window.addEventListener('message', onMsg);
        });
    }

    async function apiGet(params) {
        var qs = new URLSearchParams(params).toString();
        var res = await fetch(API + '?' + qs, { credentials: 'same-origin' });
        return res.json();
    }

    async function apiPost(action, data) {
        var res = await fetch(API, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(Object.assign({ action: action }, data || {})),
        });
        return res.json();
    }

    function setStatus(el, kind, msg, opts) {
        if (!el) return;
        opts = opts || {};
        el.hidden = false;
        el.className = 'vwb-status vwb-status-' + kind;
        // UX-103: ভুল assertive ঘোষণা হয়, বাকি সব polite।
        el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        el.setAttribute('aria-live', kind === 'error' ? 'assertive' : 'polite');
        while (el.firstChild) el.removeChild(el.firstChild);
        if (opts.spinner) {
            var sp = document.createElement('span');
            sp.className = 'material-symbols-outlined';
            sp.setAttribute('aria-hidden', 'true');
            sp.style.cssText = 'animation:vwbSpin 1s linear infinite;vertical-align:-5px;margin-right:6px';
            sp.textContent = 'sync';
            el.appendChild(sp);
        }
        el.appendChild(document.createTextNode(msg));
        if (opts.scroll !== false) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    /**
     * UX-109: দীর্ঘ অপেক্ষার সময় স্পিনার + সেকেন্ড গোনা অগ্রগতি।
     * প্রতি সেকেন্ডে লেখা বদলায়, কিন্তু পাতা স্ক্রল হয় না।
     * Returns the interval id (caller clears it).
     */
    function startProgress(el, baseMsg) {
        var start = Date.now();
        function tick() {
            var s = Math.floor((Date.now() - start) / 1000);
            setStatus(el, 'info', baseMsg + ' (' + bnDigits(s) + ' সেকেন্ড)', { spinner: true, scroll: false });
        }
        tick();
        return setInterval(tick, 1000);
    }

    /**
     * Full direct-apply flow for one application id.
     * opts: {statusEl, onStarted} — statusEl shows progress/errors.
     * Returns {ok:true} when the extension accepted the request,
     * {ok:false, error} otherwise.
     */
    async function vwbDirectApply(appId, opts) {
        opts = opts || {};
        var el = opts.statusEl || null;
        try {
            setStatus(el, 'info', 'যাচাই করা হচ্ছে…');
            var meta = await apiGet({ action: 'meta' });
            if (!meta || !meta.ok) throw new Error('meta');
            // Applicable fee for the acting user (0 for admin). NOTE: do not
            // use `meta.direct_fee || 5` — 0 is falsy and would wrongly gate
            // an exempt admin behind the ৳5 balance check.
            var fee = (typeof meta.direct_fee === 'number') ? meta.direct_fee : 5;
            if ((meta.balance || 0) < fee) {
                var msg = 'ব্যালেন্স কম — সরাসরি আবেদনে ৳' + bnDigits(fee) + ' লাগবে। রিচার্জ করুন।';
                setStatus(el, 'error', msg);
                return { ok: false, error: 'insufficient_balance' };
            }
            var got = await apiGet({ action: 'get', id: appId });
            if (!got || !got.ok) {
                setStatus(el, 'error', 'আবেদন পাওয়া যায়নি। পাতা রিফ্রেশ করে আবার চেষ্টা করুন।');
                return { ok: false, error: 'not_found' };
            }
            if ((got.meta && got.meta.status) !== 'pending') {
                setStatus(el, 'error', 'আবেদনটি আর খসড়া নেই — সরাসরি আবেদন করা যাবে না।');
                return { ok: false, error: 'not_pending' };
            }
            if (got.meta && got.meta.direct_apply_blockers && got.meta.direct_apply_blockers.length) {
                setStatus(el, 'error', got.meta.direct_apply_blockers.join(' '));
                return { ok: false, error: 'incomplete' };
            }

            // Extension version check (15s) — UX-109: স্পিনার + লাইভ
            // অগ্রগতি (সেকেন্ড গোনা), যাতে অপেক্ষার সময় পাতা আটকে
            // আছে মনে না হয়। সময় শেষ হলে নিচের স্পষ্ট বার্তা আসবে।
            var vNonce = nonce();
            var vPromise = waitForReply('vwb:version', vNonce, VERSION_TIMEOUT_MS);
            window.postMessage({ source: 'repdoc', type: 'vwb:version-check', nonce: vNonce }, '*');
            var vProgress = startProgress(el, 'এক্সটেনশন যাচাই চলছে…');
            var vReply = await vPromise;
            clearInterval(vProgress);
            var required = (meta.extension && meta.extension.required_version) || '1.0.0';
            if (!vReply || !vReply.version) {
                setStatus(el, 'error', 'এক্সটেনশন ইনস্টল করা নেই। “Repdoc VWB সহায়ক” এক্সটেনশন ইনস্টল করুন (chrome://extensions → Developer mode → Load unpacked → tools/vwb/extension), তারপর আবার চেষ্টা করুন।');
                return { ok: false, error: 'extension_missing' };
            }
            if (!versionAtLeast(vReply.version, required)) {
                setStatus(el, 'error', 'এক্সটেনশনটি পুরনো (v' + vReply.version + ') — v' + required + '-এ আপডেট করুন।');
                return { ok: false, error: 'extension_outdated' };
            }

            // Hand the application to the extension.
            var rNonce = nonce();
            var rPromise = waitForReply('vwb:direct-result', rNonce, RESULT_TIMEOUT_MS);
            window.postMessage({ source: 'repdoc', type: 'vwb:direct-apply', id: appId, sendOtp: false, nonce: rNonce }, '*');
            var rProgress = startProgress(el, 'এক্সটেনশনের সাড়ার অপেক্ষা চলছে…');
            var result = await rPromise;
            clearInterval(rProgress);
            if (!result) {
                setStatus(el, 'error', 'এক্সটেনশন থেকে সাড়া পাওয়া যায়নি — এক্সটেনশন চালু আছে কি না দেখুন, তারপর আবার চেষ্টা করুন।');
                return { ok: false, error: 'extension_no_reply' };
            }
            if (!result.ok) {
                setStatus(el, 'error', result.error || 'সরাসরি আবেদন শুরু করা যায়নি।');
                return { ok: false, error: result.error || 'direct_failed' };
            }
            setStatus(el, 'success', 'সরকারি ফরম নতুন ট্যাবে খুলেছে — সেখানে OTP ও ক্যাপচা নিজে দিয়ে জমা দিন। সফল হলে এখানে অবস্থা হালনাগাদ হবে।');
            if (typeof opts.onStarted === 'function') opts.onStarted();
            return { ok: true };
        } catch (e) {
            setStatus(el, 'error', 'সরাসরি আবেদন শুরু করা যায়নি — আবার চেষ্টা করুন।');
            return { ok: false, error: 'exception' };
        }
    }

    /**
     * Always-on completion listener: the extension forwards the govt result
     * ({source:'repdoc-vwb-ext', type:'vwb:submitted'}) either on this page
     * load (flow started here) or on a later load (stored fallback when the
     * Repdoc tab was closed). This page then calls the submission endpoint
     * itself (same-origin, fresh CSRF) — the only place the fee moves
     * (৳5, or ৳0 for admin).
     * No timeout: the operator may take minutes on the govt page.
     */
    window.addEventListener('message', function (ev) {
        var d = ev.data;
        if (!d || d.source !== 'repdoc-vwb-ext' || d.type !== 'vwb:submitted') return;
        var appId = parseInt(d.id, 10);
        if (!appId || completedIds[appId]) return;
        completedIds[appId] = true;
        recordSubmission(appId, d.govt_application_no, document.getElementById('vwbStatus'), {});
    });

    async function recordSubmission(appId, govtNo, el, opts) {
        var fee = 5; // applicable fee for the acting user (meta.direct_fee)
        try {
            var meta = await apiGet({ action: 'meta' });
            if (!meta || !meta.ok || !meta.csrf_token) throw new Error('meta');
            if (typeof meta.direct_fee === 'number') fee = meta.direct_fee;
        } catch (e) {
            setStatus(el, 'error', 'Repdoc-এ নিশ্চিত করা যায়নি — পাতা রিফ্রেশ করে আবার চেষ্টা করুন। সরকারি জমা হয়ে গেছে, Repdoc-এ এখনো নিশ্চিত হয়নি।');
            return;
        }
        setStatus(el, 'info', fee > 0 ? 'সরকারি জমা সফল — Repdoc-এ ফি কাটা হচ্ছে…' : 'সরকারি জমা সফল — Repdoc-এ নিশ্চিত করা হচ্ছে…');
        try {
            var sub = await apiPost('submission', { id: appId, govt_application_no: govtNo, csrf_token: meta.csrf_token });
            if (sub && sub.ok) {
                if (sub.fee_deducted > 0) {
                    setStatus(el, 'success', 'জমা সফল — ৳' + bnDigits(sub.fee_deducted) + ' কাটা হয়েছে। ব্যালেন্স ৳' + bnDigits(sub.balance) + '। সরকারি নম্বর: ' + govtNo);
                } else {
                    setStatus(el, 'success', 'জমা সফল — কোনো ফি কাটা হয়নি (অ্যাডমিন ছাড়)। ব্যালেন্স ৳' + bnDigits(sub.balance) + '। সরকারি নম্বর: ' + govtNo);
                }
                if (typeof opts.onSubmitted === 'function') opts.onSubmitted(sub);
                // UX-109: সফল জমার পর সারি হালনাগাদ করুন — নইলে "খসড়া"
                // + সরাসরি-আবেদন বোতাম থেকে যাবে। বার্তাটা পড়ার জন্য
                // ১.৫ সেকেন্ড অপেক্ষা করে পাতা রিফ্রেশ।
                setTimeout(function () { window.location.reload(); }, 1500);
            } else if (sub && sub.error === 'already_submitted') {
                setStatus(el, 'success', fee > 0
                    ? 'জমা আগেই নিশ্চিত হয়েছে — ফি একবারই কাটা হয়েছে। সরকারি নম্বর: ' + govtNo
                    : 'জমা আগেই নিশ্চিত হয়েছে — কোনো ফি কাটা হয়নি (অ্যাডমিন ছাড়)। সরকারি নম্বর: ' + govtNo);
                setTimeout(function () { window.location.reload(); }, 1500);
            } else {
                setStatus(el, 'error', fee > 0
                    ? (sub && sub.message) || 'Repdoc-এ ফি কাটা যায়নি — পাতা রিফ্রেশ করে আবার চেষ্টা করুন। সরকারি জমা হয়ে গেছে, ফি এখনো কাটা হয়নি।'
                    : 'Repdoc-এ নিশ্চিত করা যায়নি — পাতা রিফ্রেশ করে আবার চেষ্টা করুন। সরকারি জমা হয়ে গেছে, Repdoc-এ এখনো নিশ্চিত হয়নি।');
            }
        } catch (e) {
            setStatus(el, 'error', fee > 0
                ? 'Repdoc-এ ফি কাটা যায়নি — পাতা রিফ্রেশ করে আবার চেষ্টা করুন। সরকারি জমা হয়ে গেছে, ফি এখনো কাটা হয়নি।'
                : 'Repdoc-এ নিশ্চিত করা যায়নি — পাতা রিফ্রেশ করে আবার চেষ্টা করুন। সরকারি জমা হয়ে গেছে, Repdoc-এ এখনো নিশ্চিত হয়নি।');
        }
    }

    /** Delete a pending draft (fresh CSRF token from meta each time). */
    async function vwbDeleteApplication(appId, statusEl) {
        if (!window.confirm('এই খসড়া আবেদন মুছে ফেলবেন?')) return { ok: false, error: 'cancelled' };
        try {
            var meta = await apiGet({ action: 'meta' });
            if (!meta || !meta.ok || !meta.csrf_token) throw new Error('meta');
            var res = await apiPost('delete', { id: appId, csrf_token: meta.csrf_token });
            if (res && res.ok) return { ok: true };
            setStatus(statusEl, 'error', (res && res.message) || 'মোছা যায়নি।');
            return { ok: false, error: (res && res.error) || 'delete_failed' };
        } catch (e) {
            setStatus(statusEl, 'error', 'মোছা যায়নি — আবার চেষ্টা করুন।');
            return { ok: false, error: 'exception' };
        }
    }

    window.vwbDirectApply = vwbDirectApply;
    window.vwbDeleteApplication = vwbDeleteApplication;
})();
