/* Repdoc subscribe page behaviour: the plan cards are the real selector
   (they check the matching plan_key radio in the payment form), the
   summary bar follows the selection with a Bengali-digit price count,
   the bKash copy button gives "কপি হয়েছে" feedback, and [data-reveal]
   blocks fade in once. Vanilla JS only; transform/opacity animations
   only; prefers-reduced-motion shows final states immediately. */
(function () {
    'use strict';
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var BN = '০১২৩৪৫৬৭৮৯';
    function toBn(n) {
        return String(n).replace(/[0-9]/g, function (d) { return BN.charAt(+d); });
    }

    /* ---- Plan selection: cards <-> radios <-> summary bar ---- */
    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-plan-card]'));
    var radios = Array.prototype.slice.call(document.querySelectorAll('input[name="plan_key"]'));
    var sumLabel = document.getElementById('sumLabel');
    var sumPer = document.getElementById('sumPer');
    var sumPrice = document.getElementById('sumPrice');
    var currentPrice = sumPrice ? parseInt(sumPrice.getAttribute('data-price') || '0', 10) : 0;
    var countTimer = null;

    function countPriceTo(target) {
        if (!sumPrice) return;
        if (countTimer) { cancelAnimationFrame(countTimer); countTimer = null; }
        var from = currentPrice;
        currentPrice = target;
        if (reduceMotion || from === target || !window.requestAnimationFrame) {
            sumPrice.textContent = toBn(target);
            return;
        }
        var start = null;
        var DUR = 400;
        function step(ts) {
            if (start === null) start = ts;
            var t = Math.min(1, (ts - start) / DUR);
            var eased = 1 - Math.pow(1 - t, 3);
            sumPrice.textContent = toBn(Math.round(from + (target - from) * eased));
            if (t < 1) { countTimer = requestAnimationFrame(step); }
            else { countTimer = null; sumPrice.textContent = toBn(target); }
        }
        countTimer = requestAnimationFrame(step);
    }

    function selectCard(card, focusRadio) {
        cards.forEach(function (c) {
            var on = c === card;
            c.classList.toggle('is-selected', on);
            c.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        if (sumLabel) sumLabel.textContent = card.getAttribute('data-label') || '';
        if (sumPer) sumPer.textContent = card.getAttribute('data-per') || '';
        countPriceTo(parseInt(card.getAttribute('data-price') || '0', 10));
        var key = card.getAttribute('data-key');
        radios.forEach(function (r) {
            if (r.value === key && !r.checked) {
                r.checked = true;
                r.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        if (focusRadio) {
            radios.forEach(function (r) { if (r.value === key) r.focus({ preventScroll: true }); });
        }
    }

    cards.forEach(function (card) {
        card.addEventListener('click', function () { selectCard(card, false); });
        card.addEventListener('keydown', function (ev) {
            if (ev.key === ' ' || ev.key === 'Enter') {
                ev.preventDefault();
                selectCard(card, true);
            }
        });
    });
    /* Choosing a radio in the form moves the card selection + summary too. */
    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            if (!r.checked) return;
            cards.forEach(function (c) {
                if (c.getAttribute('data-key') === r.value) selectCard(c, false);
            });
        });
    });

    /* ---- bKash number copy ---- */
    var btn = document.getElementById('copyBkash');
    if (btn) {
        btn.addEventListener('click', function () {
            var num = btn.getAttribute('data-copy') || '';
            function done() {
                btn.textContent = 'কপি হয়েছে';
                setTimeout(function () { btn.textContent = 'কপি করুন'; }, 2000);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(num).then(done, done);
            } else {
                var ta = document.createElement('textarea');
                ta.value = num;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
                done();
            }
        });
    }

    /* ---- Scroll reveal: once, staggered ~70ms within each group ---- */
    var revealEls = Array.prototype.slice.call(document.querySelectorAll('[data-reveal]'));
    if (!revealEls.length) return;
    if (reduceMotion || !('IntersectionObserver' in window)) return; /* final state */
    var groups = {};
    revealEls.forEach(function (el) {
        var g = el.getAttribute('data-reveal') || 'g';
        groups[g] = groups[g] || 0;
        el.style.setProperty('--reveal-delay', (groups[g]++ * 70) + 'ms');
        el.classList.add('reveal');
    });
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (en.isIntersecting) {
                en.target.classList.add('revealed');
                io.unobserve(en.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.1 });
    revealEls.forEach(function (el) { io.observe(el); });
})();

/* SMPG checkout: wallet numbers + Ajax submit with loading state.
   Falls back to the plain form POST when fetch fails. */
(function () {
    'use strict';
    var form = document.getElementById('payment');
    if (!form || !window.fetch) return;
    var url = form.getAttribute('data-checkout');
    var note = document.getElementById('walletNote');
    var walletId = document.getElementById('wallet_id');
    function planKey() {
        var r = form.querySelector('input[name="plan_key"]:checked');
        return r ? r.value : '';
    }
    function method() {
        var r = form.querySelector('input[name="method"]:checked');
        return r ? r.value : 'bkash';
    }
    function loadWallets() {
        if (!note) return;
        fetch(url + '?action=wallets&plan_key=' + encodeURIComponent(planKey()), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var wallets = [];
                if (d.store && Array.isArray(d.store.wallets)) wallets = d.store.wallets;
                else if (Array.isArray(d.wallets)) wallets = d.wallets;
                var w = wallets.filter(function (x) { return (x.method || x.type) === method(); })[0] || wallets[0];
                if (w) {
                    if (walletId) walletId.value = w.id || w.wallet_id || '';
                    note.textContent = (method() === 'nagad' ? 'নগদ' : 'বিকাশ') + ' নম্বর: ' + (w.number || w.phone || '') + ' — এই নম্বরে Send Money করুন।';
                } else {
                    note.textContent = 'পেমেন্ট নম্বর পাওয়া যাচ্ছে না — সাপোর্টে যোগাযোগ করুন।';
                }
            })
            .catch(function () { if (note) note.textContent = ''; });
    }
    form.addEventListener('change', function (e) {
        if (e.target.name === 'plan_key' || e.target.name === 'method') loadWallets();
    });
    loadWallets();
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = form.querySelector('.submit-btn');
        if (btn) { btn.disabled = true; btn.textContent = 'জমা হচ্ছে…'; }
        var fd = new FormData(form);
        fd.append('action', 'submit');
        fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (btn) { btn.disabled = false; btn.textContent = 'পেমেন্ট অনুরোধ পাঠান'; }
                alert(d.message || (d.ok ? 'জমা হয়েছে।' : 'সমস্যা হয়েছে — আবার চেষ্টা করুন।'));
                if (d.ok) window.location.reload();
            })
            .catch(function () { form.submit(); });
    });
})();
