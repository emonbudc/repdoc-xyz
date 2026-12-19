/* Repdoc dedicated payment page flow.
   Steps: 1 method -> 2 Send Money -> 3 TrxID -> pending/success/failed.
   Draft (method/step/fields, 24h) in sessionStorage so an app-switch
   or refresh returns to the same step; history pushState so Android
   back walks the steps. Status polling drives pending -> receipt. */
(function () {
    'use strict';
    var cfgEl = document.getElementById('payConfig');
    if (!cfgEl) return;
    var cfg = {};
    try { cfg = JSON.parse(cfgEl.textContent || '{}'); } catch (e) {}
    var BN = '০১২৩৪৫৬৭৮৯';
    function bn(n) { return String(n).replace(/[0-9]/g, function (d) { return BN.charAt(+d); }); }
    function $(id) { return document.getElementById(id); }

    var state = {
        step: 1, method: '', walletId: '', walletNumber: '',
        locked: false, requestId: cfg.pendingRequestId || 0,
        submittedAt: 0, pollTimer: null, elapsedTimer: null
    };
    var DRAFT_KEY = 'repdoc_payment_draft_v1';

    var panels = {};
    document.querySelectorAll('[data-panel]').forEach(function (p) { panels[p.getAttribute('data-panel')] = p; });
    var toStep2 = $('toStep2'), toStep3 = $('toStep3'), stickyCta = $('stickyCta'), stickyStep = $('stickyStep');
    var methodCards = Array.prototype.slice.call(document.querySelectorAll('[data-method]'));
    var methodName = { bkash: 'বিকাশ', nagad: 'নগদ' };
    var logos = {
        bkash: document.querySelector('.method-bkash img').getAttribute('src'),
        nagad: document.querySelector('.method-nagad img').getAttribute('src')
    };

    function daysFor(amount) {
        if (!amount || amount <= 0) return 0;
        if (amount === cfg.price) return cfg.planDays;
        if (amount < cfg.price) return Math.floor(amount / (cfg.monthlyPrice / 30));
        return Math.floor(amount / (cfg.price / cfg.planDays));
    }

    /* ---------- draft persistence ---------- */
    function saveDraft() {
        try {
            sessionStorage.setItem(DRAFT_KEY, JSON.stringify({
                plan: cfg.planKey, method: state.method, step: state.step,
                locked: state.locked, walletId: state.walletId, walletNumber: state.walletNumber,
                trx: $('trxId').value, sender: $('senderPhone').value, sent: $('sentAmount').value,
                ts: Date.now()
            }));
        } catch (e) {}
    }
    function clearDraft() { try { sessionStorage.removeItem(DRAFT_KEY); } catch (e) {} }
    function loadDraft() {
        try {
            var d = JSON.parse(sessionStorage.getItem(DRAFT_KEY) || 'null');
            if (!d || d.plan !== cfg.planKey) return null;
            if (Date.now() - (d.ts || 0) > 24 * 3600 * 1000) { clearDraft(); return null; }
            return d;
        } catch (e) { return null; }
    }

    /* ---------- step navigation ---------- */
    function showPanel(name) {
        Object.keys(panels).forEach(function (k) { panels[k].hidden = k !== String(name); });
        var stepNum = parseInt(name, 10);
        document.querySelectorAll('[data-step-dot]').forEach(function (li) {
            var n = parseInt(li.getAttribute('data-step-dot'), 10);
            li.classList.toggle('is-current', n === stepNum);
            li.classList.toggle('is-done', !isNaN(stepNum) && n < stepNum);
        });
        updateSticky(name);
        var panel = panels[String(name)];
        if (panel) {
            var h = panel.querySelector('h2');
            if (h) h.focus({ preventScroll: true });
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    function goStep(n, push) {
        state.step = n;
        showPanel(n);
        if (push !== false) {
            try { history.pushState({ payStep: n }, '', location.pathname + location.search); } catch (e) {}
        }
        saveDraft();
    }
    window.addEventListener('popstate', function (ev) {
        if (state.requestId && (state.step === 'pending' || state.step === 'success')) return;
        var n = ev.state && ev.state.payStep ? ev.state.payStep : 1;
        if (state.locked && n < 3) {
            showResume('টাকা পাঠিয়ে থাকলে মাধ্যম/প্ল্যান বদলাবেন না — যাচাই মিলবে না। এখনো না পাঠালে "আমি এখনো পাঠাইনি" চাপুন।');
            goStep(3, false);
            return;
        }
        state.step = n;
        showPanel(n);
    });

    function showResume(text) {
        if (text) $('resumeText').textContent = text;
        $('resumeBanner').hidden = false;
    }
    $('resumeClose').addEventListener('click', function () { $('resumeBanner').hidden = true; });

    function updateSticky(name) {
        var labels = {
            '1': state.method ? methodName[state.method] + 'ে Send Money করুন' : 'মাধ্যম বাছুন',
            '2': 'Send Money সম্পন্ন করেছি',
            '3': 'যাচাইয়ের জন্য জমা দিন'
        };
        var stepText = { '1': 'ধাপ ১/৩ · পেমেন্ট মাধ্যম', '2': 'ধাপ ২/৩ · Send Money', '3': 'ধাপ ৩/৩ · TrxID যাচাই' };
        if (labels[String(name)]) {
            stickyCta.textContent = labels[String(name)];
            stickyCta.disabled = String(name) === '1' && !state.method;
            stickyStep.textContent = stepText[String(name)];
            $('paySticky').style.display = '';
        } else {
            $('paySticky').style.display = 'none';
        }
    }
    stickyCta.addEventListener('click', function () {
        if (state.step === 1 && state.method) enterStep2();
        else if (state.step === 2) enterStep3();
        else if (state.step === 3) $('trxForm').requestSubmit();
    });

    /* ---------- step 1: method ---------- */
    function selectMethod(method, silent) {
        state.method = method;
        methodCards.forEach(function (c) {
            var on = c.getAttribute('data-method') === method;
            c.classList.toggle('is-selected', on);
            c.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        toStep2.disabled = false;
        toStep2.textContent = methodName[method] + 'ে Send Money করুন';
        toStep2.className = 'pay-btn pay-btn-primary is-' + method;
        updateSticky(1);
        if (!silent) saveDraft();
    }
    methodCards.forEach(function (card, idx) {
        card.addEventListener('click', function () { if (!state.locked) selectMethod(card.getAttribute('data-method')); });
        card.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowDown' || ev.key === 'ArrowRight' || ev.key === 'ArrowUp' || ev.key === 'ArrowLeft') {
                ev.preventDefault();
                var next = methodCards[(idx + 1) % methodCards.length];
                next.focus();
                if (!state.locked) selectMethod(next.getAttribute('data-method'));
            }
        });
    });
    toStep2.addEventListener('click', enterStep2);
    $('backTo1').addEventListener('click', function () { if (!state.locked) goStep(1); });

    /* ---------- step 2: send money ---------- */
    function enterStep2() {
        if (!state.method) return;
        $('sendLogo').src = logos[state.method];
        $('sendLogo').alt = methodName[state.method];
        $('sendTitle').textContent = methodName[state.method] + 'ে Send Money করুন';
        $('sendMethodName').textContent = methodName[state.method];
        toStep3.className = 'pay-btn pay-btn-primary is-' + state.method;
        goStep(2);
        loadWallet();
    }
    function loadWallet() {
        var numEl = $('walletNumber'), errEl = $('walletError'), copyBtn = $('copyNumber');
        if (state.walletNumber && state.walletMethod === state.method) {
            numEl.textContent = state.walletNumber;
            copyBtn.disabled = false;
            errEl.hidden = true;
            return;
        }
        numEl.textContent = 'লোড হচ্ছে…';
        copyBtn.disabled = true;
        errEl.hidden = true;
        fetch(cfg.checkoutUrl + '?action=wallets&plan_key=' + encodeURIComponent(cfg.planKey), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var wallets = Array.isArray(d.wallets) ? d.wallets : [];
                var w = wallets.filter(function (x) { return x.method === state.method; })[0];
                if (w && w.number) {
                    state.walletNumber = w.number;
                    state.walletId = w.wallet_id || '';
                    state.walletMethod = state.method;
                    numEl.textContent = w.number;
                    copyBtn.disabled = false;
                    saveDraft();
                } else {
                    numEl.textContent = 'নম্বর পাওয়া যাচ্ছে না';
                    errEl.textContent = methodName[state.method] + ' নম্বর এখন পাওয়া যাচ্ছে না — অন্য মাধ্যম বেছে নিন, অথবা WhatsApp-এ জানান: ' + cfg.whatsapp;
                    errEl.hidden = false;
                }
            })
            .catch(function () {
                numEl.textContent = 'নম্বর লোড হয়নি';
                errEl.textContent = 'নেটওয়ার্ক সমস্যা — পেজ রিফ্রেশ করুন, অথবা WhatsApp-এ জানান: ' + cfg.whatsapp;
                errEl.hidden = false;
            });
    }
    function copyText(text, btn) {
        function done() {
            var label = btn.querySelector('span:last-child');
            var old = label.textContent;
            label.textContent = 'কপি হয়েছে';
            btn.classList.add('is-copied');
            setTimeout(function () { label.textContent = old; btn.classList.remove('is-copied'); }, 2500);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done, done);
        } else {
            var ta = document.createElement('textarea');
            ta.value = text; document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta); done();
        }
    }
    $('copyNumber').addEventListener('click', function () { if (state.walletNumber) copyText(state.walletNumber, this); });
    $('copyAmount').addEventListener('click', function () { copyText(String(cfg.price), this); });

    /* ---------- step 3: TrxID ---------- */
    function enterStep3() {
        state.locked = true;
        goStep(3);
    }
    toStep3.addEventListener('click', enterStep3);
    $('backTo2').addEventListener('click', function () { goStep(2); });
    $('unlockBtn').addEventListener('click', function () {
        state.locked = false;
        $('resumeBanner').hidden = true;
        goStep(1);
    });

    function normalizePhone(v) {
        var d = String(v).replace(/[০-৯]/g, function (c) { return String(BN.indexOf(c)); }).replace(/\D/g, '');
        if (d.indexOf('880') === 0 && d.length === 13) d = '0' + d.slice(3);
        return d;
    }
    function fieldError(input, errEl, msg) {
        if (msg) {
            errEl.textContent = msg; errEl.hidden = false;
            input.setAttribute('aria-invalid', 'true');
        } else {
            errEl.hidden = true;
            input.removeAttribute('aria-invalid');
        }
        return !msg;
    }
    $('senderPhone').addEventListener('blur', function () {
        var n = normalizePhone(this.value);
        if (n) this.value = n;
    });
    $('sentAmount').addEventListener('input', function () {
        var amt = parseInt(String(this.value).replace(/\D/g, ''), 10) || 0;
        var hint = $('sentHint');
        if (!amt) { hint.textContent = 'ঠিক পরিমাণ পাঠালে খালি রাখলেও চলবে।'; return; }
        if (amt === cfg.price) {
            hint.textContent = 'ঠিক পরিমাণ — অনুমোদন হলে পূর্ণ ' + bn(cfg.planDays) + ' দিন পাবেন।';
        } else if (amt < cfg.price) {
            hint.textContent = 'কম পাঠিয়েছেন — অনুমোদন হলে মাসিক রেটে প্রায় ' + bn(daysFor(amt)) + ' দিন যোগ হবে। ভুল পরিমাণের অর্ডার বাতিলও হতে পারে।';
        } else {
            hint.textContent = 'বেশি পাঠিয়েছেন — অনুমোদন হলে বাছা প্ল্যানের রেটে প্রায় ' + bn(daysFor(amt)) + ' দিন যোগ হবে।';
        }
        saveDraft();
    });
    $('pasteTrx').addEventListener('click', function () {
        if (navigator.clipboard && navigator.clipboard.readText) {
            navigator.clipboard.readText().then(function (t) {
                $('trxId').value = String(t).trim().toUpperCase();
                saveDraft();
            }, function () { $('trxId').focus(); });
        } else { $('trxId').focus(); }
    });
    ['trxId', 'senderPhone'].forEach(function (id) {
        $(id).addEventListener('input', saveDraft);
    });

    $('trxForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var trxInput = $('trxId'), senderInput = $('senderPhone');
        var trx = trxInput.value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
        var sender = normalizePhone(senderInput.value);
        senderInput.value = sender;
        var ok = true;
        ok = fieldError(trxInput, $('trxErr'), (trx.length < 6 || trx.length > 32) ? 'সঠিক TrxID দিন (অ্যাপ/SMS-এ পাওয়া ট্রান্সাকশন আইডি)।' : '') && ok;
        ok = fieldError(senderInput, $('senderErr'), /^01[3-9]\d{8}$/.test(sender) ? '' : 'সঠিক মোবাইল নম্বর দিন (01XXXXXXXXX)।') && ok;
        if (!ok) return;

        var btn = $('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spin" aria-hidden="true"></span>জমা হচ্ছে…';
        $('submitError').hidden = true;

        var fd = new FormData($('trxForm'));
        fd.append('action', 'submit');
        fd.append('plan_key', cfg.planKey);
        fd.append('method', state.method);
        fd.append('wallet_id', state.walletId || '');
        fd.set('trx_id', trx);
        fd.set('sender_phone', sender);
        fetch(cfg.checkoutUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                btn.disabled = false;
                btn.textContent = 'যাচাইয়ের জন্য জমা দিন';
                if (d.ok) {
                    state.requestId = d.request_id || state.requestId;
                    state.submittedAt = Date.now();
                    clearDraft();
                    showPending({ request_id: state.requestId, trx_id: trx, method: state.method, created_at: '' });
                    startPolling();
                } else if (d.code === 'duplicate_trx') {
                    showFailed('duplicate', { trx_id: trx });
                } else if (d.code === 'pending_exists') {
                    showPending({ request_id: 0, trx_id: trx, method: state.method, created_at: '' });
                    startPolling();
                } else {
                    var err = $('submitError');
                    err.textContent = d.message || 'সমস্যা হয়েছে — আবার চেষ্টা করুন।';
                    err.hidden = false;
                }
            })
            .catch(function () {
                btn.disabled = false;
                btn.textContent = 'যাচাইয়ের জন্য জমা দিন';
                var err = $('submitError');
                err.textContent = 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন। টাকা কেটে থাকলে একই TrxID দিয়েই জমা দিন, আবার টাকা পাঠাবেন না।';
                err.hidden = false;
            });
    });

    /* ---------- pending / receipt / polling ---------- */
    function receiptRows(d) {
        var rows = [];
        if (d.request_id) rows.push(['অর্ডার আইডি', 'RD-' + d.request_id]);
        if (d.plan_label) rows.push(['প্ল্যান', d.plan_label]);
        if (d.method) rows.push(['মাধ্যম', methodName[d.method] || d.method]);
        if (d.received_amount) rows.push(['প্রাপ্ত পরিমাণ', bn(d.received_amount) + ' টাকা']);
        else if (d.price) rows.push(['পরিমাণ', bn(d.price) + ' টাকা']);
        if (d.granted_days) rows.push(['যোগ হওয়া মেয়াদ', bn(d.granted_days) + ' দিন']);
        if (d.subscription_until && d.status === 'approved') rows.push(['মেয়াদ শেষ', fmtDate(d.subscription_until)]);
        if (d.trx_id) rows.push(['TrxID', d.trx_id]);
        if (d.created_at) rows.push(['জমার সময়', fmtDateTime(d.created_at)]);
        return rows;
    }
    function fillReceipt(el, d) {
        var rows = receiptRows(d);
        el.innerHTML = '';
        rows.forEach(function (r) {
            var div = document.createElement('div');
            var dt = document.createElement('dt'); dt.textContent = r[0];
            var dd = document.createElement('dd'); dd.textContent = r[1];
            div.appendChild(dt); div.appendChild(dd); el.appendChild(div);
        });
    }
    function fmtDate(s) {
        var t = new Date(String(s).replace(' ', 'T'));
        return isNaN(t) ? s : t.toLocaleDateString('bn-BD', { day: 'numeric', month: 'long', year: 'numeric' });
    }
    function fmtDateTime(s) {
        var t = new Date(String(s).replace(' ', 'T'));
        return isNaN(t) ? s : t.toLocaleString('bn-BD', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
    }
    function waLink(d) {
        var msg = 'আসসালামু আলাইকুম, Repdoc পেমেন্ট নিয়ে সাহায্য দরকার।'
            + (d && d.request_id ? ' অর্ডার: RD-' + d.request_id : '')
            + ' প্ল্যান: ' + cfg.planLabel
            + (d && d.trx_id ? ' TrxID: ' + d.trx_id : '');
        return 'https://wa.me/8801336710020?text=' + encodeURIComponent(msg);
    }

    function showPending(d) {
        state.step = 'pending';
        showPanel('pending');
        fillReceipt($('pendingReceipt'), d);
        $('pendingWa').href = waLink(d);
        if (d.created_at && !state.submittedAt) {
            var t = new Date(String(d.created_at).replace(' ', 'T')).getTime();
            if (!isNaN(t)) state.submittedAt = t;
        }
        updateElapsed();
        clearInterval(state.elapsedTimer);
        state.elapsedTimer = setInterval(updateElapsed, 1000);
    }
    function updateElapsed() {
        if (!state.submittedAt) return;
        var sec = Math.max(0, Math.floor((Date.now() - state.submittedAt) / 1000));
        var mm = Math.floor(sec / 60), ss = sec % 60;
        $('pendingText').textContent = 'আপনার পেমেন্ট যাচাই হচ্ছে — সর্বোচ্চ ৫ মিনিটের মধ্যে (অতিবাহিত: '
            + bn(mm) + ' মিনিট ' + bn(ss) + ' সেকেন্ড)। অনুমোদন হলে খবর ইমেইলেও পাবেন, পেজ বন্ধ করলেও সমস্যা নেই।';
        $('pendingEscalation').hidden = sec < 300;
    }
    function showSuccess(d) {
        state.step = 'success';
        clearInterval(state.pollTimer); clearInterval(state.elapsedTimer);
        var partial = d.received_amount && d.price && d.received_amount !== d.price;
        $('successTitle').textContent = partial ? 'আংশিক পরিমাণে সাবস্ক্রিপশন সক্রিয় হয়েছে' : 'সাবস্ক্রিপশন সক্রিয় হয়েছে';
        $('successText').textContent = (partial
            ? 'পাঠানো পরিমাণ অনুযায়ী দিন হিসাব করে মেয়াদ যোগ হয়েছে। '
            : '') + 'খবর আপনার ইমেইলেও পাঠানো হয়েছে। এখন সাবস্ক্রিপশনের মেয়াদজুড়ে BDRIS Tools ও সব জেনারেটর ব্যবহার করতে পারবেন।';
        fillReceipt($('successReceipt'), d);
        showPanel('success');
        clearDraft();
    }
    function showFailed(kind, d) {
        state.step = 'failed';
        clearInterval(state.pollTimer); clearInterval(state.elapsedTimer);
        if (kind === 'duplicate') {
            $('failTitle').textContent = 'এই TrxID আগেই জমা হয়েছে';
            $('failText').textContent = 'একই TrxID দুইবার ব্যবহার করা যাবে না। আগের জমাটা অনুমোদন হলে ইমেইলে খবর পাবেন। টাকা কেটে থাকলে অর্ডার আইডিসহ WhatsApp-এ জানান।';
        } else {
            $('failTitle').textContent = 'যাচাইয়ে মিল পাওয়া যায়নি';
            $('failText').textContent = 'জমা দেওয়া তথ্য যাচাইয়ে মেলেনি (TrxID, প্রেরক নম্বর বা পরিমাণ)। টাকা সত্যিই কেটে থাকলে একই TrxID আবার জমা দেবেন না — অর্ডার আইডিসহ WhatsApp-এ জানান। ভুল পরিমাণের অর্ডার বাতিল হতে পারে; Repdoc-এর সিদ্ধান্তই চূড়ান্ত।';
        }
        fillReceipt($('failReceipt'), d || {});
        $('failWa').href = waLink(d);
        showPanel('failed');
    }
    $('retryBtn').addEventListener('click', function () {
        state.requestId = 0; state.locked = false; state.submittedAt = 0;
        clearDraft();
        goStep(1);
    });

    function pollStatus() {
        var url = cfg.checkoutUrl + '?action=status' + (state.requestId ? '&request_id=' + state.requestId : '');
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok || d.status === 'none') return;
                if (d.request_id) state.requestId = d.request_id;
                if (d.status === 'approved') showSuccess(d);
                else if (d.status === 'rejected') showFailed('rejected', d);
                else if (d.status === 'pending' && state.step === 'pending') {
                    fillReceipt($('pendingReceipt'), d);
                    $('pendingWa').href = waLink(d);
                    if (d.created_at && !state.submittedAt) {
                        var t = new Date(String(d.created_at).replace(' ', 'T')).getTime();
                        if (!isNaN(t)) state.submittedAt = t;
                    }
                }
            })
            .catch(function () {});
    }
    function startPolling() {
        clearInterval(state.pollTimer);
        pollStatus();
        state.pollTimer = setInterval(pollStatus, 5000);
    }

    /* ---------- init ---------- */
    try { history.replaceState({ payStep: 1 }, '', location.pathname + location.search); } catch (e) {}
    if (state.requestId) {
        // Server says a payment is already pending: go straight there.
        state.step = 'pending';
        showPanel('pending');
        startPolling();
    } else {
        var draft = loadDraft();
        if (draft && draft.method) {
            selectMethod(draft.method, true);
            state.walletId = draft.walletId || '';
            state.walletNumber = draft.walletNumber || '';
            state.walletMethod = draft.method;
            if (draft.trx) $('trxId').value = draft.trx;
            if (draft.sender) $('senderPhone').value = draft.sender;
            if (draft.sent) { $('sentAmount').value = draft.sent; $('sentAmount').dispatchEvent(new Event('input')); }
            var step = Math.min(3, Math.max(1, parseInt(draft.step, 10) || 1));
            state.locked = !!draft.locked && step === 3;
            if (step === 2) { enterStep2(); }
            else { state.step = step; showPanel(step); }
            if (step > 1) showResume();
        } else {
            showPanel(1);
        }
    }
})();
