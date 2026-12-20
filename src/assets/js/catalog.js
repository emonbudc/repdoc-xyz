/* ═══════════════════════════════════════════════════════════════
   Repdoc — file-library interactions
   Vanilla JS, no dependencies. Used by showcase/, officefiles/ and
   offlinefiles/. Progressive: every card is in the HTML already.
   ═══════════════════════════════════════════════════════════════ */
(function () {
    'use strict';

    var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    function bn(value) {
        return String(value).replace(/[0-9]/g, function (digit) {
            return BN[+digit];
        });
    }

    function num(value) {
        var parsed = parseInt(value, 10);
        return isNaN(parsed) ? 0 : parsed;
    }

    /* ── Header: mobile nav + dropdown ─────────────────────────── */
    var nav = document.getElementById('siteNav');
    var navToggle = document.getElementById('navToggle');
    var navOpenIcon = navToggle ? navToggle.querySelector('.nav-toggle-open') : null;
    var navCloseIcon = navToggle ? navToggle.querySelector('.nav-toggle-close') : null;

    function setNav(open) {
        if (!nav || !navToggle) return;
        nav.classList.toggle('is-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        navToggle.setAttribute('aria-label', open ? 'মেনু বন্ধ করুন' : 'মেনু খুলুন');
        if (navOpenIcon) navOpenIcon.style.display = open ? 'none' : '';
        if (navCloseIcon) navCloseIcon.style.display = open ? '' : 'none';
    }

    if (nav && navToggle) {
        navToggle.addEventListener('click', function () {
            setNav(!nav.classList.contains('is-open'));
        });
        nav.addEventListener('click', function (event) {
            if (event.target.closest('a')) setNav(false);
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) setNav(false);
        });
    }

    var dropdowns = Array.prototype.slice.call(document.querySelectorAll('.nav-dropdown'));
    document.addEventListener('click', function (event) {
        dropdowns.forEach(function (dropdown) {
            if (!dropdown.contains(event.target)) dropdown.removeAttribute('open');
        });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        setNav(false);
        dropdowns.forEach(function (dropdown) { dropdown.removeAttribute('open'); });
    });

    /* ── Header shadow state (the .s class header.css styles) ─── */
    var headV2 = document.querySelector('.site-header.site-head-v2');
    if (headV2) {
        var onScrollHeadV2 = function () { headV2.classList.toggle('s', window.scrollY > 20); };
        window.addEventListener('scroll', onScrollHeadV2, { passive: true });
        onScrollHeadV2();
    }

    /* ── Search shelf shortcut ─────────────────────────────────── */
    var search = document.getElementById('catFileSearch');
    var searchForm = document.getElementById('catSearchForm');
    var searchClear = document.getElementById('catSearchClear');
    var searchJump = document.getElementById('catSearchJump');

    if (searchJump && search) {
        searchJump.addEventListener('click', function () {
            setNav(false);
            dropdowns.forEach(function (dropdown) { dropdown.removeAttribute('open'); });
            search.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.setTimeout(function () { search.focus(); }, 220);
        });
    }

    /* ── File filtering, live search and sorting ───────────────── */
    var grid = document.getElementById('catFileGrid');
    if (!grid) return;
    /* Server-paged grids (showcase, officefiles): HTML carries only
       the first page of cards; search/filter/sort/"আরো দেখুন" fetch
       slices from the page's ?ajax=1 endpoint, no reload. */
    if (grid.getAttribute('data-server-paged') === '1') {
        serverPaged();
        return;
    }

    function serverPaged() {
        var sortSel = document.getElementById('catSort');
        var resultCount = document.getElementById('catResultCount');
        var shownCount = document.getElementById('ofShownCount');
        var noResult = document.getElementById('catNoResult');
        var resetBtn = document.getElementById('catReset');
        var library = document.getElementById('library');
        var filterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-filter]'));

        /* Reuse the V2 load-more wrap when the page renders one
           (officefiles); otherwise create the showcase-style wrap. */
        var wrap = document.getElementById('ofMoreWrap');
        var btn = document.getElementById('ofMoreBtn');
        if (!wrap || !btn) {
            wrap = document.createElement('div');
            wrap.className = 'sc-more-wrap';
            btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sc-more-btn';
            wrap.appendChild(btn);
            grid.parentNode.insertBefore(wrap, grid.nextSibling);
        }
        var errBox = document.createElement('div');
        errBox.className = 'sc-error';
        errBox.hidden = true;
        errBox.setAttribute('role', 'alert');
        grid.parentNode.insertBefore(errBox, wrap);

        var state = {
            q: '', filter: 'all', sort: 'new',
            offset: grid.querySelectorAll('.cat-file-card').length, total: 0
        };
        if (resultCount) {
            state.total = parseInt(resultCount.textContent.replace(/[০-৯]/g, function (d) {
                return BN.indexOf(d);
            }), 10) || state.offset;
        }
        var busy = false, seq = 0, lastAction = null;

        function syncUI() {
            var left = state.total - state.offset;
            wrap.hidden = left <= 0;
            btn.disabled = busy;
            btn.innerHTML = busy
                ? '<span class="sc-spin"></span>লোড হচ্ছে…'
                : 'আরো দেখুন <span class="sc-more-left">(আরো ' + bn(left) + 'টি বাকি)</span>';
            if (resultCount) resultCount.textContent = bn(state.total);
            if (shownCount) shownCount.textContent = bn(state.offset);
            if (noResult) noResult.hidden = state.total !== 0;
            if (searchClear) searchClear.hidden = state.q === '';
            if (resetBtn) {
                resetBtn.hidden = !(state.filter !== 'all' || state.q !== '' || state.sort !== 'new');
            }
            filterBtns.forEach(function (b) {
                var active = (b.getAttribute('data-filter') || 'all') === state.filter;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }

        function load(append) {
            if (busy) return;
            busy = true;
            errBox.hidden = true;
            grid.setAttribute('aria-busy', 'true');
            syncUI();
            var my = ++seq;
            var url = '?ajax=1&q=' + encodeURIComponent(state.q)
                + '&filter=' + encodeURIComponent(state.filter)
                + '&sort=' + encodeURIComponent(state.sort)
                + '&offset=' + (append ? state.offset : 0);
            fetch(url, { headers: { 'X-Requested-With': 'fetch' } })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (d) {
                    if (my !== seq) return;
                    if (append) { grid.insertAdjacentHTML('beforeend', d.html); }
                    else { grid.innerHTML = d.html; }
                    state.total = d.total;
                    state.offset = d.shown;
                })
                .catch(function () {
                    if (my !== seq) return;
                    errBox.innerHTML = 'ফাইল লোড করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।';
                    var retry = document.createElement('button');
                    retry.type = 'button';
                    retry.textContent = 'আবার চেষ্টা করুন';
                    retry.addEventListener('click', function () { if (lastAction) lastAction(); });
                    errBox.appendChild(retry);
                    errBox.hidden = false;
                })
                .finally(function () {
                    if (my !== seq) return;
                    busy = false;
                    grid.removeAttribute('aria-busy');
                    syncUI();
                });
        }

        function reload(scroll) {
            lastAction = function () { reload(false); };
            load(false);
            if (scroll && library) library.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        btn.addEventListener('click', function () {
            lastAction = function () { load(true); };
            load(true);
        });
        filterBtns.forEach(function (b) {
            b.addEventListener('click', function (e) {
                e.preventDefault();
                state.filter = b.getAttribute('data-filter') || 'all';
                reload(true);
            });
        });
        var timer = null;
        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () { state.q = search.value.trim(); reload(false); }, 300);
            });
            search.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { search.value = ''; state.q = ''; reload(false); }
            });
        }
        if (searchForm) searchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            state.q = search ? search.value.trim() : '';
            reload(true);
        });
        if (searchClear) searchClear.addEventListener('click', function () {
            if (search) { search.value = ''; search.focus(); }
            state.q = '';
            reload(false);
        });
        if (sortSel) sortSel.addEventListener('change', function () {
            state.sort = sortSel.value;
            reload(false);
        });
        function resetAll() {
            state.q = ''; state.filter = 'all'; state.sort = 'new';
            if (search) search.value = '';
            if (sortSel) sortSel.value = 'new';
            reload(true);
        }
        if (resetBtn) resetBtn.addEventListener('click', resetAll);
        var noReset = document.getElementById('catNoReset');
        if (noReset) noReset.addEventListener('click', resetAll);

        /* V2 grid/list view toggle (officefiles) — pure presentation,
           kept here because the client-filter branch below is skipped. */
        var viewGridBtn = document.getElementById('ofViewGrid');
        var viewListBtn = document.getElementById('ofViewList');
        function setView(view) {
            var list = view === 'list';
            grid.classList.toggle('of-list', list);
            if (viewGridBtn) {
                viewGridBtn.classList.toggle('is-active', !list);
                viewGridBtn.setAttribute('aria-pressed', list ? 'false' : 'true');
            }
            if (viewListBtn) {
                viewListBtn.classList.toggle('is-active', list);
                viewListBtn.setAttribute('aria-pressed', list ? 'true' : 'false');
            }
            try { window.localStorage.setItem('repdoc_of_view', list ? 'list' : 'grid'); } catch (err) {}
        }
        if (viewGridBtn && viewListBtn) {
            viewGridBtn.addEventListener('click', function () { setView('grid'); });
            viewListBtn.addEventListener('click', function () { setView('list'); });
            var savedView = 'grid';
            try { savedView = window.localStorage.getItem('repdoc_of_view') || 'grid'; } catch (err) {}
            if (savedView === 'list') setView('list');
        }

        syncUI();
    }

    var cards = Array.prototype.slice.call(grid.querySelectorAll('.cat-file-card'));
    var filters = Array.prototype.slice.call(document.querySelectorAll('[data-filter]'));
    var resultCount = document.getElementById('catResultCount');
    var noResult = document.getElementById('catNoResult');
    var reset = document.getElementById('catReset');
    var noReset = document.getElementById('catNoReset');
    var sortSelect = document.getElementById('catSort');
    var library = document.getElementById('library');
    var activeFilter = 'all';

    function query() {
        return search ? search.value.trim().toLowerCase() : '';
    }

    function matchesFilter(card) {
        if (activeFilter === 'all') return true;
        return card.getAttribute('data-type') === activeFilter ||
            card.getAttribute('data-group') === activeFilter;
    }

    function syncFilterButtons() {
        filters.forEach(function (button) {
            var value = button.getAttribute('data-filter') || 'all';
            var active = value === activeFilter;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function syncReset() {
        var filtered = activeFilter !== 'all' || query() !== '' ||
            (sortSelect && sortSelect.value !== 'new');
        if (reset) reset.hidden = !filtered;
    }

    function apply(shouldScroll) {
        var needle = query();
        var shown = 0;

        cards.forEach(function (card) {
            var haystack = (card.getAttribute('data-search') || '').toLowerCase();
            var show = matchesFilter(card) && (needle === '' || haystack.indexOf(needle) !== -1);
            card.hidden = !show;
            if (show) shown++;
        });

        if (resultCount) resultCount.textContent = bn(shown);
        if (noResult) noResult.hidden = !(shown === 0 && cards.length > 0);
        if (searchClear) searchClear.hidden = needle === '';

        syncFilterButtons();
        syncReset();
        if (v2) { pageLimit = PAGE_SIZE; enforcePaging(); }

        if (shouldScroll && library) {
            library.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function setFilter(value) {
        activeFilter = value || 'all';
        apply(true);
    }

    function resetAll(shouldScroll) {
        activeFilter = 'all';
        if (search) search.value = '';
        if (sortSelect) {
            sortSelect.value = 'new';
            sortCards('new');
        }
        apply(shouldScroll);
    }

    filters.forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            setFilter(button.getAttribute('data-filter') || 'all');
            setNav(false);
            dropdowns.forEach(function (dropdown) { dropdown.removeAttribute('open'); });
        });
    });

    if (searchForm && search) {
        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            apply(true);
        });
    }

    if (search) {
        search.addEventListener('input', function () { apply(false); });
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                search.value = '';
                apply(false);
            }
        });
    }

    if (searchClear) {
        searchClear.addEventListener('click', function () {
            if (!search) return;
            search.value = '';
            apply(false);
            search.focus();
        });
    }

    [reset, noReset].forEach(function (button) {
        if (!button) return;
        button.addEventListener('click', function () { resetAll(true); });
    });

    /* ── Sorting ───────────────────────────────────────────────── */
    function sortCards(mode) {
        cards.sort(function (a, b) {
            if (mode === 'old') {
                return num(a.getAttribute('data-mtime')) - num(b.getAttribute('data-mtime'));
            }
            if (mode === 'name') {
                return (a.getAttribute('data-name') || '').localeCompare(
                    b.getAttribute('data-name') || '', 'bn'
                );
            }
            if (mode === 'size') {
                return num(a.getAttribute('data-size')) - num(b.getAttribute('data-size'));
            }
            return num(b.getAttribute('data-mtime')) - num(a.getAttribute('data-mtime'));
        });

        var fragment = document.createDocumentFragment();
        cards.forEach(function (card) {
            card.style.animation = 'none';
            fragment.appendChild(card);
        });
        grid.appendChild(fragment);
        window.requestAnimationFrame(function () {
            cards.forEach(function (card) { card.style.animation = ''; });
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            sortCards(sortSelect.value);
            syncReset();
            if (v2) { pageLimit = PAGE_SIZE; enforcePaging(); }
        });
    }

    /* ── Office-files V2: load-more paging + grid/list view ─────── */
    var v2 = grid.getAttribute('data-v2') === '1';
    var PAGE_SIZE = 48;
    var pageLimit = PAGE_SIZE;
    var shownCountEl = document.getElementById('ofShownCount');
    var moreWrap = document.getElementById('ofMoreWrap');
    var moreBtn = document.getElementById('ofMoreBtn');
    var moreLeft = document.getElementById('ofMoreLeft');

    function enforcePaging() {
        var matched = [];
        cards.forEach(function (card) { if (!card.hidden) matched.push(card); });
        matched.forEach(function (card, idx) {
            card.classList.toggle('of-paged-out', idx >= pageLimit);
        });
        var shownNow = Math.min(pageLimit, matched.length);
        if (shownCountEl) shownCountEl.textContent = bn(shownNow);
        if (moreWrap) moreWrap.hidden = matched.length <= pageLimit;
        if (moreLeft) {
            var left = matched.length - shownNow;
            moreLeft.textContent = left > 0 ? '(আরো ' + bn(left) + 'টি বাকি)' : '';
        }
    }

    if (v2 && moreBtn) {
        moreBtn.addEventListener('click', function () {
            pageLimit += PAGE_SIZE;
            enforcePaging();
        });
    }

    var viewGridBtn = document.getElementById('ofViewGrid');
    var viewListBtn = document.getElementById('ofViewList');

    function setView(view) {
        var list = view === 'list';
        grid.classList.toggle('of-list', list);
        if (viewGridBtn) {
            viewGridBtn.classList.toggle('is-active', !list);
            viewGridBtn.setAttribute('aria-pressed', list ? 'false' : 'true');
        }
        if (viewListBtn) {
            viewListBtn.classList.toggle('is-active', list);
            viewListBtn.setAttribute('aria-pressed', list ? 'true' : 'false');
        }
        try { window.localStorage.setItem('repdoc_of_view', list ? 'list' : 'grid'); } catch (err) {}
        pageLimit = PAGE_SIZE;
        enforcePaging();
    }

    if (v2 && viewGridBtn && viewListBtn) {
        viewGridBtn.addEventListener('click', function () { setView('grid'); });
        viewListBtn.addEventListener('click', function () { setView('list'); });
        var savedView = 'grid';
        try { savedView = window.localStorage.getItem('repdoc_of_view') || 'grid'; } catch (err) {}
        if (savedView === 'list') setView('list');
    }

    apply(false);
})();
