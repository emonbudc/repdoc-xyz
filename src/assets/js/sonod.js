/* ═══════════════════════════════════════════════════════════════
   Repdoc — sonod guide interactions (vanilla, no dependencies).
   Index: Ajax-style client-side search + category filter with
   loading feedback (spinner, aria-live result count) — no page
   reload, no artificial delay: filtering runs as soon as the
   short input debounce settles.
   Guide: sticky TOC active-section highlighting.
   Progressive: every guide/file is in the HTML already.
   ═══════════════════════════════════════════════════════════════ */
(function () {
    'use strict';

    var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    function bn(value) {
        return String(value).replace(/[0-9]/g, function (digit) { return BN[+digit]; });
    }

    /* ── Index search + filter ─────────────────────────────── */
    var form = document.querySelector('[data-sonod-search]');
    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-sonod-card]'));
    if (form && cards.length) {
        var input = form.querySelector('input[type="search"]');
        var clearBtn = form.querySelector('[data-sonod-clear]');
        var spinner = form.querySelector('[data-sonod-spinner]');
        var countEl = document.querySelector('[data-sonod-count]');
        var emptyEl = document.querySelector('[data-sonod-empty]');
        var emptyClear = emptyEl ? emptyEl.querySelector('[data-sonod-empty-clear]') : null;
        var groups = Array.prototype.slice.call(document.querySelectorAll('[data-sonod-group]'));
        var filters = Array.prototype.slice.call(document.querySelectorAll('[data-sonod-filter]'));
        var activeGroup = 'all';
        var timer = null;

        function normalize(text) {
            return String(text || '')
                .toLowerCase()
                .replace(/[।.,;:!?()[\]{}"'`~@#$%^&*_+=|\\/<>-]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function apply() {
            var query = normalize(input.value);
            var terms = query === '' ? [] : query.split(' ');
            var visible = 0;
            cards.forEach(function (card) {
                var haystack = normalize(card.getAttribute('data-search'));
                var groupOk = activeGroup === 'all' || card.getAttribute('data-group') === activeGroup;
                var queryOk = terms.every(function (term) { return haystack.indexOf(term) !== -1; });
                var show = groupOk && queryOk;
                card.hidden = !show;
                if (show) visible++;
            });
            groups.forEach(function (group) {
                var anyVisible = group.querySelector('[data-sonod-card]:not([hidden])');
                group.hidden = !anyVisible;
            });
            if (emptyEl) emptyEl.hidden = visible !== 0;
            if (countEl) {
                countEl.textContent = bn(visible) + 'টি গাইড পাওয়া গেছে';
            }
            if (clearBtn) clearBtn.hidden = input.value === '';
            if (spinner) spinner.hidden = true;
            form.removeAttribute('aria-busy');
        }

        function schedule() {
            if (spinner) spinner.hidden = false;
            form.setAttribute('aria-busy', 'true');
            if (clearBtn) clearBtn.hidden = input.value === '';
            window.clearTimeout(timer);
            timer = window.setTimeout(apply, 180);
        }

        input.addEventListener('input', schedule);
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            window.clearTimeout(timer);
            apply();
        });
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                apply();
                input.focus();
            });
        }
        if (emptyClear) {
            emptyClear.addEventListener('click', function () {
                input.value = '';
                activeGroup = 'all';
                filters.forEach(function (btn) {
                    btn.setAttribute('aria-pressed', btn.getAttribute('data-sonod-filter') === 'all' ? 'true' : 'false');
                });
                apply();
                input.focus();
            });
        }
        filters.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeGroup = btn.getAttribute('data-sonod-filter') || 'all';
                filters.forEach(function (other) {
                    other.setAttribute('aria-pressed', other === btn ? 'true' : 'false');
                });
                if (spinner) spinner.hidden = false;
                form.setAttribute('aria-busy', 'true');
                window.clearTimeout(timer);
                timer = window.setTimeout(apply, 60);
            });
        });
        apply();
    }

    /* ── Guide TOC active section ──────────────────────────── */
    var tocLinks = Array.prototype.slice.call(document.querySelectorAll('[data-sonod-toc] a[href^="#"]'));
    if (tocLinks.length && 'IntersectionObserver' in window) {
        var byId = {};
        tocLinks.forEach(function (link) { byId[link.getAttribute('href').slice(1)] = link; });
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                tocLinks.forEach(function (link) { link.classList.remove('is-active'); });
                var link = byId[entry.target.id];
                if (link) link.classList.add('is-active');
            });
        }, { rootMargin: '-70px 0px -65% 0px' });
        Object.keys(byId).forEach(function (id) {
            var section = document.getElementById(id);
            if (section) observer.observe(section);
        });
    }
})();
