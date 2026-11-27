(function () {
    "use strict";

    var API = "api/index.php";
    var state = {
        q: "",
        union: "",
        area: "",
        gender: "",
        page: 1,
        limit: 20,
        total: 0,
        capped: false,
        items: [],
        filters: null,
        selectedId: null,
        selected: null,
        searchSeq: 0,
        searchAbort: null,
        voterAbort: null,
        searched: false,
        adv: {
            name: "", father: "", mother: "", voter_no: "",
            address: "", occupation: "", serial_min: "", serial_max: "", page_no: ""
        }
    };

    var ADV_FIELDS = [
        ["name", "advName"], ["father", "advFather"], ["mother", "advMother"],
        ["voter_no", "advVoterNo"], ["address", "advAddress"], ["occupation", "advOccupation"],
        ["serial_min", "advSerialMin"], ["serial_max", "advSerialMax"], ["page_no", "advPage"]
    ];

    var els = {};
    var toastTimer = null;

    function $(id) {
        return document.getElementById(id);
    }

    function esc(value) {
        return String(value == null ? "" : value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function bn(value) {
        var digits = "০১২৩৪৫৬৭৮৯";
        return String(value === null || value === undefined ? "" : value).replace(/[0-9]/g, function (d) {
            return digits.charAt(Number(d));
        });
    }

    function fmt(value) {
        var number = Number(value);
        if (!isFinite(number)) return "—";
        return bn(number.toLocaleString("en-US"));
    }

    function show(value) {
        var s = String(value === null || value === undefined ? "" : value).trim();
        return s === "" || s === "N/A" ? "—" : s;
    }

    function dobEn(value) {
        var s = String(value === null || value === undefined ? "" : value).trim();
        if (s === "") { return ""; }
        s = s.replace(/[০-৯]/g, function (ch) { return String(ch.charCodeAt(0) - 2534); });
        var m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (!m) { return s; }
        return m[3] + "-" + ("0" + m[2]).slice(-2) + "-" + ("0" + m[1]).slice(-2);
    }

    function nidOf(dob, voterNoDigits) {
        var s = String(dob === null || dob === undefined ? "" : dob).trim()
            .replace(/[০-৯]/g, function (ch) { return String(ch.charCodeAt(0) - 2534); });
        var m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        var tail = String(voterNoDigits === null || voterNoDigits === undefined ? "" : voterNoDigits).slice(-6);
        if (!m || tail.length !== 6) { return ""; }
        return m[3] + "1019510" + tail;
    }

    function genderLabel(value) {
        if (value === "female") return "মহিলা";
        if (value === "male") return "পুরুষ";
        return "—";
    }

    function apiUrl(action, params) {
        var url = new URL(API, window.location.href);
        url.searchParams.set("action", action);
        if (params) {
            Object.keys(params).forEach(function (key) {
                var value = params[key];
                if (value === undefined || value === null || value === "") return;
                url.searchParams.set(key, value);
            });
        }
        return url.toString();
    }

    function fetchJson(url, signal) {
        return fetch(url, {
            signal: signal,
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        }).then(function (response) {
            return response.json().catch(function () {
                throw new Error("The server returned an unreadable response.");
            }).then(function (payload) {
                if (!response.ok || payload.ok === false) {
                    throw new Error(payload.error || "Request failed.");
                }
                return payload;
            });
        });
    }

    function toast(message) {
        var el = els.toast;
        if (!el) return;
        el.textContent = message;
        el.hidden = false;
        requestAnimationFrame(function () {
            el.classList.add("show");
        });
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            el.classList.remove("show");
            setTimeout(function () {
                el.hidden = true;
            }, 260);
        }, 2200);
    }

    function countUp(el, target) {
        if (!el) return;
        var start = performance.now();
        var duration = 900;
        function tick(now) {
            var progress = Math.min(1, (now - start) / duration);
            var eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = fmt(Math.round(target * eased));
            if (progress < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    /* ---------- boot ---------- */

    function cacheElements() {
        [
            "searchForm", "q", "unionFilter", "areaFilter", "genderFilter",
            "builtAt", "resultTitle", "resultMeta", "resultBody", "resultEmpty",
            "pager", "pagerInfo", "pagerBtns", "perPage", "printBtn",
            "suggestAreas", "detailDialog", "detailTop", "detailGrid",
            "detailClose", "copyBtn", "toast",
            "advName", "advFather", "advMother", "advVoterNo", "advAddress",
            "advOccupation", "advSerialMin", "advSerialMax", "advPage"
        ].forEach(function (id) {
            els[id] = $(id);
        });
        els.resultsSection = $("results");
    }

    function advUrlKey(field) {
        return field === "page_no" ? "vpage" : field;
    }

    function readUrl() {
        var params = new URLSearchParams(window.location.search);
        state.q = (params.get("q") || "").trim().slice(0, 120);
        state.union = params.get("union") || "";
        state.area = params.get("area") || "";
        state.gender = params.get("gender") || "";
        ADV_FIELDS.forEach(function (pair) {
            state.adv[pair[0]] = (params.get(advUrlKey(pair[0])) || "").trim();
        });
        var id = parseInt(params.get("id") || "", 10);
        return isFinite(id) && id > 0 ? id : null;
    }

    function writeUrl() {
        var params = new URLSearchParams();
        if (state.q) params.set("q", state.q);
        if (state.union) params.set("union", state.union);
        if (state.area) params.set("area", state.area);
        if (state.gender) params.set("gender", state.gender);
        ADV_FIELDS.forEach(function (pair) {
            var value = state.adv[pair[0]];
            if (value) params.set(advUrlKey(pair[0]), value);
        });
        if (state.selectedId) params.set("id", String(state.selectedId));
        var query = params.toString();
        var next = window.location.pathname + (query ? "?" + query : "");
        window.history.replaceState(null, "", next);
    }

    function advFromInputs() {
        var adv = {};
        ADV_FIELDS.forEach(function (pair) {
            adv[pair[0]] = els[pair[1]].value.trim();
        });
        return adv;
    }

    function countAdv(adv) {
        return ADV_FIELDS.filter(function (pair) {
            return !!adv[pair[0]];
        }).length;
    }

    function syncControls() {
        els.q.value = state.q;
        els.unionFilter.value = state.union;
        populateAreas();
        els.areaFilter.value = state.area;
        els.genderFilter.value = state.gender;
        ADV_FIELDS.forEach(function (pair) {
            els[pair[1]].value = state.adv[pair[0]] || "";
        });
    }

    function loadMeta() {
        Promise.all([
            fetchJson(apiUrl("stats")),
            fetchJson(apiUrl("filters"))
        ]).then(function (results) {
            var stats = results[0];
            state.filters = results[1];
            if (stats.built_at) {
                var date = new Date(stats.built_at);
                if (!isNaN(date.getTime())) {
                    els.builtAt.textContent = "Indexed " + date.toLocaleDateString("en-GB", {
                        day: "2-digit", month: "short"
                    });
                }
            }
            Array.prototype.forEach.call(document.querySelectorAll("[data-stat]"), function (el) {
                var key = el.getAttribute("data-stat");
                var value = stats[key];
                if (typeof value === "number") countUp(el, value);
            });
            populateUnions();
            populateSuggestions();
            if (state.area && !els.areaFilter.querySelector('option[value="' + cssEscape(state.area) + '"]')) {
                state.area = "";
                els.areaFilter.value = "";
            }
        }).catch(function (error) {
            els.builtAt.textContent = "Index unavailable";
            toast(error.message || "Could not load the index.");
        });
    }

    function cssEscape(value) {
        if (window.CSS && typeof window.CSS.escape === "function") return window.CSS.escape(value);
        return String(value).replace(/["\\]/g, "\\$&");
    }

    function populateUnions() {
        if (!state.filters) return;
        var select = els.unionFilter;
        state.filters.unions.forEach(function (union) {
            var option = document.createElement("option");
            option.value = union.key;
            option.textContent = union.name + " · " + fmt(union.records);
            select.appendChild(option);
        });
        select.value = state.union;
        populateAreas();
    }

    function areasForUnion(key) {
        if (!state.filters) return [];
        if (!key) {
            var all = [];
            state.filters.unions.forEach(function (union) {
                all = all.concat(union.areas);
            });
            return all.sort(function (a, b) {
                return a.name.localeCompare(b.name, "bn");
            });
        }
        var found = state.filters.unions.filter(function (union) {
            return union.key === key;
        })[0];
        return found ? found.areas : [];
    }

    function populateAreas() {
        var key = els.unionFilter.value;
        var areas = areasForUnion(key);
        var select = els.areaFilter;
        select.innerHTML = '<option value="">সব এলাকা</option>';
        areas.forEach(function (area) {
            var option = document.createElement("option");
            option.value = area.area_no;
            option.textContent = area.name + " · " + fmt(area.records);
            select.appendChild(option);
        });
        if (state.area && !areas.some(function (area) { return area.area_no === state.area; })) {
            state.area = "";
        }
        select.value = state.area;
    }

    function populateSuggestions() {
        var areas = areasForUnion("").slice(0, 5);
        els.suggestAreas.innerHTML = "";
        if (!areas.length) return;
        var label = document.createElement("span");
        label.textContent = "জনপ্রিয় এলাকা:";
        els.suggestAreas.appendChild(label);
        areas.forEach(function (area) {
            var button = document.createElement("button");
            button.type = "button";
            button.textContent = area.name;
            button.addEventListener("click", function () {
                state.area = area.area_no;
                state.union = "";
                syncControls();
                runSearch(1);
                scrollToResults();
            });
            els.suggestAreas.appendChild(button);
        });
    }

    /* ---------- search ---------- */

    function hasFilters() {
        if (state.union || state.area || state.gender) return true;
        return countAdv(state.adv) > 0;
    }

    function scrollToResults() {
        els.resultsSection.scrollIntoView({ behavior: "smooth", block: "start" });
    }

    function showMessage(title, text) {
        els.resultBody.innerHTML = "";
        els.resultEmpty.hidden = false;
        els.resultEmpty.innerHTML = "<strong>" + esc(title) + "</strong>" + esc(text);
        els.pager.hidden = true;
    }

    function resetResultsView() {
        state.items = [];
        state.total = 0;
        state.capped = false;
        state.page = 1;
        state.searched = false;
        showMessage("অনুসন্ধান শুরু করুন", "নাম, ভোটার নম্বর, পিতা/মাতার নাম বা ঠিকানা দিয়ে খুঁজুন।");
        els.resultTitle.textContent = "সার্চ ফলাফল";
        els.resultMeta.textContent = "০ জন ভোটার";
    }

    function setLoading(loading) {
        els.resultsSection.classList.toggle("results-loading", loading);
        if (loading) {
            els.resultMeta.textContent = "খোঁজা হচ্ছে…";
        }
    }

    function runSearch(page) {
        state.q = els.q.value.trim();
        state.union = els.unionFilter.value;
        state.area = els.areaFilter.value;
        state.gender = els.genderFilter.value;
        state.adv = advFromInputs();

        var chars = Array.from(state.q).length;
        if (!state.q && !hasFilters()) {
            resetResultsView();
            writeUrl();
            return;
        }
        if (state.q && chars < 2 && !hasFilters()) {
            showMessage("আরও লিখুন", "কমপক্ষে ২টি অক্ষর লিখুন, অথবা একটি ইউনিয়ন বা এলাকা বাছুন।");
            els.resultTitle.textContent = "অনুসন্ধানের ফলাফল";
            els.resultMeta.textContent = "০ জন ভোটার";
            return;
        }

        page = Math.max(1, Number(page) || 1);
        if (state.searchAbort) state.searchAbort.abort();
        state.searchAbort = new AbortController();
        var seq = ++state.searchSeq;
        setLoading(true);

        var params = {
            q: state.q,
            union: state.union,
            area: state.area,
            gender: state.gender,
            page: page,
            limit: state.limit
        };
        ADV_FIELDS.forEach(function (pair) {
            params[pair[0]] = state.adv[pair[0]];
        });

        fetchJson(apiUrl("search", params), state.searchAbort.signal).then(function (data) {
            if (seq !== state.searchSeq) return;
            state.page = data.page;
            state.total = data.total;
            state.capped = !!data.capped;
            state.items = data.items || [];
            state.searched = true;
            els.resultTitle.textContent = "অনুসন্ধানের ফলাফল";
            var shown = state.capped && state.total >= 2000 ? fmt(state.total) + "+" : fmt(state.total);
            els.resultMeta.textContent = shown + " জন ভোটার পাওয়া গেছে · " + bn(data.took_ms) + " মিলিসেকেন্ড";
            renderRows();
            renderPager();
            writeUrl();
        }).catch(function (error) {
            if (error.name === "AbortError") return;
            if (seq !== state.searchSeq) return;
            state.items = [];
            showMessage("অনুসন্ধান সম্পন্ন হয়নি", error.message || "আবার চেষ্টা করুন।");
            els.resultTitle.textContent = "অনুসন্ধানের ফলাফল";
            els.resultMeta.textContent = "সমস্যা হয়েছে";
            toast(error.message || "Search failed.");
        }).finally(function () {
            if (seq === state.searchSeq) {
                setLoading(false);
            }
        });
    }

    function highlightTokens() {
        return state.q.split(/\s+/).filter(function (token) {
            return Array.from(token).length >= 2;
        });
    }

    function markText(text, tokens) {
        var value = String(text == null ? "" : text);
        if (!tokens.length) return esc(value);
        var pattern;
        try {
            pattern = new RegExp("(" + tokens.map(function (token) {
                return token.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
            }).join("|") + ")", "giu");
        } catch (error) {
            return esc(value);
        }
        return value.split(pattern).map(function (part, index) {
            return index % 2 === 1 ? "<mark>" + esc(part) + "</mark>" : esc(part);
        }).join("");
    }

    function renderRows() {
        var rows = state.items;
        if (!rows.length) {
            showMessage("কোনো রেকর্ড পাওয়া যায়নি", "বানান বদলে দেখুন, অথবা ফিল্টার কমিয়ে আবার চেষ্টা করুন।");
            return;
        }
        els.resultEmpty.hidden = true;
        var tokens = highlightTokens();
        var html = "";
        rows.forEach(function (r, index) {
            var cancelled = r.status !== "ok";
            html += "<tr>";
            html += '<td class="app">' + esc(show(r.voter_no_digits || r.voter_no)) + "</td>";
            html += '<td class="name">' + markText(r.name || "নাম নেই", tokens) +
                (cancelled ? '<span class="tag-no">বাতিল</span>' : "") + "</td>";
            html += "<td>" + esc(show(r.serial_bn || r.serial)) + "</td>";
            html += "<td>" + esc(show(r.father)) + "</td>";
            html += "<td>" + esc(show(r.mother)) + "</td>";
            html += '<td class="muted">' + esc(show(r.area)) + "</td>";
            html += '<td class="muted">' + esc(show(r.union)) + "</td>";
            html += "<td>" + esc(genderLabel(r.gender)) + "</td>";
            html += '<td><button type="button" class="row-link link-btn" data-detail="' + index + '">বিস্তারিত</button></td>';
            html += "</tr>";
        });
        els.resultBody.innerHTML = html;
    }

    function renderPager() {
        var total = state.total;
        var pages = Math.ceil(total / state.limit);
        if (pages <= 1) {
            els.pager.hidden = true;
            return;
        }
        els.pager.hidden = false;
        var page = state.page;
        var from = (page - 1) * state.limit + 1;
        var to = Math.min(total, page * state.limit);
        els.pagerInfo.textContent = bn(from) + "–" + bn(to) + " / " + fmt(total) + " ভোটার";
        var start = Math.max(1, page - 2);
        var end = Math.min(pages, start + 4);
        start = Math.max(1, end - 4);
        var html = '<button type="button" class="pg" data-page="' + (page - 1) + '"' + (page <= 1 ? " disabled" : "") + ">আগের</button>";
        if (start > 1) {
            html += '<button type="button" class="pg" data-page="1">১</button>';
            if (start > 2) { html += '<button type="button" class="pg" disabled>…</button>'; }
        }
        for (var i = start; i <= end; i++) {
            html += '<button type="button" class="pg' + (i === page ? " active" : "") + '" data-page="' + i + '">' + bn(i) + "</button>";
        }
        if (end < pages) {
            if (end < pages - 1) { html += '<button type="button" class="pg" disabled>…</button>'; }
            html += '<button type="button" class="pg" data-page="' + pages + '">' + bn(pages) + "</button>";
        }
        html += '<button type="button" class="pg" data-page="' + (page + 1) + '"' + (page >= pages ? " disabled" : "") + ">পরের</button>";
        els.pagerBtns.innerHTML = html;
    }

    /* ---------- voter detail ---------- */

    function initialOf(name) {
        var chars = Array.from(String(name || "?").replace(/\s+/g, ""));
        return chars.length ? chars[0] : "?";
    }

    function openDetail(index) {
        var r = state.items[index];
        if (!r) return;
        selectVoter(r.id);
    }

    function selectVoter(id) {
        if (state.voterAbort) state.voterAbort.abort();
        state.voterAbort = new AbortController();
        state.selectedId = id;
        writeUrl();
        fetchJson(apiUrl("voter", { id: id }), state.voterAbort.signal).then(function (data) {
            if (state.selectedId !== id) return;
            state.selected = data;
            renderDetail(data.voter);
            openDialog();
        }).catch(function (error) {
            if (error.name === "AbortError") return;
            toast(error.message || "Could not load that voter.");
        });
    }

    function renderDetail(voter) {
        var top = '<div class="avatar-initial" aria-hidden="true">' + esc(initialOf(voter.name)) + "</div>";
        top += '<div class="detail-id"><strong>' + esc(show(voter.name)) + "</strong>" +
            "<span>ভোটার নম্বর: " + esc(show(voter.voter_no || voter.voter_no_digits)) + "</span>" +
            "<span>" + esc(show(voter.area)) + " · " + esc(show(voter.union)) + "</span></div>";
        els.detailTop.innerHTML = top;
        var fields = [
            ["ভোটার নম্বর", voter.voter_no || voter.voter_no_digits],
            ["এনআইডি", nidOf(voter.dob, voter.voter_no_digits)],
            ["নাম", voter.name],
            ["পিতার নাম", voter.father],
            ["মাতার নাম", voter.mother],
            ["জন্ম তারিখ", dobEn(voter.dob)],
            ["লিঙ্গ", genderLabel(voter.gender)],
            ["পেশা", voter.occupation],
            ["ঠিকানা", voter.address],
            ["ক্রমিক", voter.serial_bn ? voter.serial_bn + " (" + voter.serial + ")" : voter.serial],
            ["তালিকার পৃষ্ঠা", voter.page ? bn(voter.page) : ""],
            ["কলাম", voter.column ? bn(voter.column) : ""],
            ["এলাকা", voter.area],
            ["এলাকা নম্বর", voter.area_no],
            ["ইউনিয়ন", voter.union],
            ["উপজেলা", voter.upazila],
            ["জেলা", voter.district],
            ["ডাকঘর", voter.post_office],
            ["পোস্টকোড", voter.postcode],
            ["প্রকাশের তারিখ", voter.publish_date],
            ["স্ট্যাটাস", voter.status === "ok" ? "সক্রিয়" : "বাতিল"]
        ];
        var html = "";
        fields.forEach(function (f) {
            html += '<div><span class="d-label">' + esc(f[0]) + '</span><span class="d-value">' + esc(show(f[1])) + "</span></div>";
        });
        els.detailGrid.innerHTML = html;
    }

    function openDialog() {
        var dialog = els.detailDialog;
        if (typeof dialog.showModal === "function") {
            if (!dialog.open) dialog.showModal();
        } else {
            dialog.setAttribute("open", "open");
        }
    }

    function copyDetails() {
        if (!state.selected) return;
        var voter = state.selected.voter;
        var lines = [
            "নাম: " + (voter.name || ""),
            "ভোটার নম্বর: " + (voter.voter_no || voter.voter_no_digits || ""),
            "এনআইডি: " + nidOf(voter.dob, voter.voter_no_digits),
            "ক্রমিক: " + (voter.serial || ""),
            "পিতা: " + (voter.father || ""),
            "মাতা: " + (voter.mother || ""),
            "পেশা: " + (voter.occupation || ""),
            "জন্ম তারিখ: " + dobEn(voter.dob),
            "ঠিকানা: " + (voter.address || ""),
            "এলাকা: " + (voter.area || "") + " (" + (voter.area_no || "") + ")",
            "ইউনিয়ন: " + (voter.union || ""),
            "পৃষ্ঠা: " + voter.page + " · কলাম: " + voter.column
        ];
        var text = lines.join("\n");
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                toast("ভোটারের তথ্য কপি হয়েছে।");
            }).catch(function () {
                toast("কপি করা যায়নি।");
            });
        } else {
            var area = document.createElement("textarea");
            area.value = text;
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand("copy");
                toast("ভোটারের তথ্য কপি হয়েছে।");
            } catch (error) {
                toast("কপি করা যায়নি।");
            }
            document.body.removeChild(area);
        }
    }

    /* ---------- events ---------- */

    function bindEvents() {
        els.searchForm.addEventListener("submit", function (event) {
            event.preventDefault();
            runSearch(1);
            scrollToResults();
        });

        els.searchForm.addEventListener("reset", function () {
            window.setTimeout(function () {
                state.q = "";
                state.union = "";
                state.area = "";
                state.gender = "";
                state.adv = {
                    name: "", father: "", mother: "", voter_no: "",
                    address: "", occupation: "", serial_min: "", serial_max: "", page_no: ""
                };
                state.selectedId = null;
                populateAreas();
                resetResultsView();
                writeUrl();
            }, 0);
        });

        els.unionFilter.addEventListener("change", function () {
            state.union = els.unionFilter.value;
            state.area = "";
            populateAreas();
        });
        els.areaFilter.addEventListener("change", function () {
            state.area = els.areaFilter.value;
        });

        els.perPage.addEventListener("change", function () {
            state.limit = Number(els.perPage.value) || 20;
            if (state.searched) runSearch(1);
        });

        els.pagerBtns.addEventListener("click", function (event) {
            var button = event.target.closest("button[data-page]");
            if (!button || button.disabled) return;
            runSearch(Number(button.getAttribute("data-page")));
            scrollToResults();
        });

        els.resultBody.addEventListener("click", function (event) {
            var button = event.target.closest("button[data-detail]");
            if (!button) return;
            openDetail(Number(button.getAttribute("data-detail")));
        });

        els.detailClose.addEventListener("click", function () {
            els.detailDialog.close();
        });

        els.detailDialog.addEventListener("click", function (event) {
            if (event.target === els.detailDialog) els.detailDialog.close();
        });

        els.detailDialog.addEventListener("close", function () {
            state.selectedId = null;
            writeUrl();
        });

        els.copyBtn.addEventListener("click", copyDetails);

        els.printBtn.addEventListener("click", function () {
            window.print();
        });

        document.addEventListener("keydown", function (event) {
            var active = document.activeElement;
            var typing = active && (active.tagName === "INPUT" || active.tagName === "SELECT" || active.tagName === "TEXTAREA");
            if (event.key === "/" && !typing) {
                event.preventDefault();
                els.q.focus();
                els.q.select();
            }
        });
    }

    function init() {
        cacheElements();
        var dialog = els.detailDialog;
        if (typeof dialog.showModal !== "function") {
            dialog.style.display = "block";
            dialog.style.position = "fixed";
            dialog.style.left = "50%";
            dialog.style.top = "50%";
            dialog.style.transform = "translate(-50%,-50%)";
            dialog.style.zIndex = "50";
            dialog.style.background = "#fff";
        }
        var initialId = readUrl();
        syncControls();
        bindEvents();
        loadMeta();
        if (state.q || hasFilters()) {
            runSearch(1);
        }
        if (initialId) {
            selectVoter(initialId);
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
