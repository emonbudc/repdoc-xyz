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
        ['sumCta', 'payCta'].forEach(function (id) {
            var a = document.getElementById(id);
            if (a) a.href = a.href.replace(/([?&]plan=)[^&]*/, '$1' + encodeURIComponent(key));
        });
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

/* Subscriber review form: star picker + counter + Ajax submit with
   spinner and in-place feedback (no page reload). */
(function () {
    'use strict';
    var form = document.getElementById('reviewForm');
    if (!form) return;
    var BN = '০১২৩৪৫৬৭৮৯';
    function toBn(n) { return String(n).replace(/[0-9]/g, function (d) { return BN.charAt(+d); }); }
    var picks = Array.prototype.slice.call(form.querySelectorAll('.rv-pick'));
    var label = document.getElementById('rvPickerLabel');
    var body = document.getElementById('rvBody');
    var count = document.getElementById('rvCount');
    var feedback = document.getElementById('rvFeedback');
    var submit = document.getElementById('rvSubmit');
    var spinner = submit ? submit.querySelector('.rv-spinner') : null;

    function currentStars() {
        var checked = form.querySelector('input[name="stars"]:checked');
        return checked ? parseInt(checked.value, 10) : 0;
    }
    function paint(hover) {
        var value = hover || currentStars();
        picks.forEach(function (pick) {
            var s = parseInt(pick.getAttribute('data-star'), 10);
            var on = s <= value;
            pick.classList.toggle('is-on', on);
            var icon = pick.querySelector('.material-icons');
            if (icon) icon.textContent = on ? 'star' : 'star_border';
        });
        if (label) {
            var texts = { 1: 'খারাপ', 2: 'মোটামুটি', 3: 'ভালো', 4: 'খুব ভালো', 5: 'চমৎকার' };
            label.textContent = value > 0 ? texts[value] : 'স্টার বেছে নিন';
        }
    }
    picks.forEach(function (pick) {
        var s = parseInt(pick.getAttribute('data-star'), 10);
        pick.addEventListener('mouseenter', function () { paint(s); });
        pick.addEventListener('mouseleave', function () { paint(0); });
        var input = pick.querySelector('input');
        if (input) input.addEventListener('change', function () { paint(0); });
    });
    paint(0);

    function paintCount() {
        if (body && count) count.textContent = toBn(Array.from(body.value).length);
    }
    if (body) body.addEventListener('input', paintCount);
    paintCount();

    function showFeedback(ok, message) {
        if (!feedback) return;
        feedback.hidden = false;
        feedback.className = 'rv-feedback ' + (ok ? 'is-ok' : 'is-error');
        feedback.textContent = message;
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (currentStars() < 1) { showFeedback(false, 'স্টার রেটিং বেছে নিন।'); return; }
        var len = body ? Array.from(body.value.trim()).length : 0;
        if (len < 10) { showFeedback(false, 'রিভিউ কমপক্ষে ১০ অক্ষরের হতে হবে।'); if (body) body.focus(); return; }
        if (len > 500) { showFeedback(false, 'রিভিউ সর্বোচ্চ ৫০০ অক্ষরের হতে হবে।'); if (body) body.focus(); return; }
        if (submit) submit.disabled = true;
        if (spinner) spinner.hidden = false;
        if (feedback) feedback.hidden = true;
        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (res) {
            return res.json().catch(function () { return { ok: false, message: 'সার্ভার থেকে উত্তর মেলেনি — আবার চেষ্টা করুন।' }; });
        }).then(function (data) {
            if (data && data.csrf_token) {
                var field = form.querySelector('input[name="csrf_token"]');
                if (field) field.value = data.csrf_token;
            }
            showFeedback(!!(data && data.ok), (data && data.message) || 'কিছুই হয়নি — আবার চেষ্টা করুন।');
        }).catch(function () {
            showFeedback(false, 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।');
        }).finally(function () {
            if (submit) submit.disabled = false;
            if (spinner) spinner.hidden = true;
        });
    });
})();
