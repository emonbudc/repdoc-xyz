(function () {
    'use strict';

    var configEl = document.getElementById('mudConfig');
    if (!configEl) return;

    var cfg;
    try { cfg = JSON.parse(configEl.textContent || '{}'); } catch (e) { return; }
    var mode = cfg.mode === 'reports' ? 'reports' : 'prottoyon';
    var api = cfg.api || 'my-union-doc-api.php';
    var csrf = cfg.csrf || '';
    var shell = document.getElementById('mudShell');
    var page = document.getElementById('mudPage');
    var body = document.getElementById('mudBody');
    if (!shell || !page || !body) return;

    var $ = function (id) { return document.getElementById(id); };
    var modal = $('mudModal');
    var listBox = $('mudListBox');
    var importFile = $('mudImportFile');
    var statusEl = $('mudStatus');
    var pagesEl = $('mudPages');

    var BN = '০১২৩৪৫৬৭৮৯';
    var REF_PREFIX = 'বালুয়া ইউপি/সোনা/বগু';
    var state = {
        records: [],
        templates: {},
        current: null,
        lastType: '',
        lastRange: null,
        dirty: false,
        letterhead: true,
        loaded: false,
        restored: false,
        pendingPt: 13,
        busy: false,
        draftTimer: null,
        lastDraft: '',
        panelBase: null,
        panelTitle: ''
    };

    function status(message, warn) {
        if (!statusEl) return;
        statusEl.textContent = message || '';
        statusEl.classList.toggle('is-warn', !!warn);
    }

    /* Custom confirm/popup from the admin shell instead of native
       confirm()/prompt() (G5-14); errors get a popup, not only the
       small status line (G5-16). */
    function mudConfirm(message, opts) {
        if (window.repdocConfirm) return window.repdocConfirm(message, opts || {});
        return Promise.resolve(window.confirm(message));
    }
    function mudError(message, onRetry) {
        status(message, true);
        if (window.repdocErrorPopup) window.repdocErrorPopup(message, onRetry || null);
    }
    function mudAskText(title, label, placeholder, defaultValue) {
        return new Promise(function (resolve) {
            var returnFocus = document.activeElement;
            var wrap = document.createElement('div');
            wrap.className = 'mud-modal';
            wrap.innerHTML = '<div class="mud-modal-box mud-modal-box-sm" role="dialog" aria-modal="true">' +
                '<div class="mud-modal-head"><span></span>' +
                '<button type="button" class="mud-modal-close" aria-label="বন্ধ করুন">✕</button></div>' +
                '<div class="mud-prompt-body"><div style="flex:1">' +
                '<label class="mud-rr-label" for="mudAskInput"></label>' +
                '<input type="text" id="mudAskInput" class="mud-ask-input" maxlength="120">' +
                '<p class="mud-ask-error" role="alert" hidden></p></div></div>' +
                '<div class="mud-prompt-acts">' +
                '<button type="button" class="mud-rbtn" data-ask-cancel>বাতিল</button>' +
                '<button type="button" class="mud-rbtn mud-rbtn-primary" data-ask-ok>সেভ করুন</button>' +
                '</div></div>';
            wrap.querySelector('.mud-modal-head span').textContent = title;
            wrap.querySelector('label').textContent = label;
            var input = wrap.querySelector('#mudAskInput');
            input.placeholder = placeholder || '';
            if (defaultValue) { input.value = defaultValue; input.select(); }
            var error = wrap.querySelector('.mud-ask-error');
            function finish(value) {
                wrap.remove();
                if (returnFocus && document.contains(returnFocus)) returnFocus.focus({ preventScroll: true });
                resolve(value);
            }
            function submit() {
                var value = input.value.trim();
                if (!value) {
                    input.setAttribute('aria-invalid', 'true');
                    input.classList.add('is-invalid');
                    error.textContent = 'নাম লিখুন।';
                    error.hidden = false;
                    input.focus();
                    return;
                }
                finish(value);
            }
            input.addEventListener('input', function () {
                input.removeAttribute('aria-invalid');
                input.classList.remove('is-invalid');
                error.hidden = true;
            });
            input.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); submit(); }
            });
            wrap.querySelector('[data-ask-ok]').addEventListener('click', submit);
            wrap.querySelector('[data-ask-cancel]').addEventListener('click', function () { finish(null); });
            wrap.querySelector('.mud-modal-close').addEventListener('click', function () { finish(null); });
            wrap.addEventListener('click', function (ev) { if (ev.target === wrap) finish(null); });
            wrap.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); finish(null); }
            });
            document.body.appendChild(wrap);
            input.focus();
        });
    }

    /* Modal focus trap + focus return (G5-23). */
    var modalReturnFocus = null;
    function modalOpened(box, focusEl) {
        modalReturnFocus = document.activeElement;
        if (focusEl) focusEl.focus();
    }
    function modalClosed() {
        if (modalReturnFocus && document.contains(modalReturnFocus)) modalReturnFocus.focus({ preventScroll: true });
        modalReturnFocus = null;
    }
    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Tab') return;
        var open = document.querySelectorAll('.mud-modal:not([hidden])');
        if (!open.length) return;
        var box = open[open.length - 1];
        var items = Array.prototype.slice.call(box.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
            .filter(function (el) { return el.offsetParent !== null || el === document.activeElement; });
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
        else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
    }, true);

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function bnNum(n, pad) {
        n = String(n);
        if (pad && n.length < 2) n = '0' + n;
        return n.replace(/\d/g, function (d) { return BN[d]; });
    }

    function toEn(text) {
        return String(text).replace(/[০-৯]/g, function (d) { return BN.indexOf(d); });
    }

    function bnPart(options) {
        try { return new Date().toLocaleDateString('bn-BD', options); } catch (e) { return new Date().toLocaleDateString('en-GB', options); }
    }

    var BN_MONTHS = [
        ['মাঘ', 0, 15], ['ফাল্গুন', 1, 14], ['চৈত্র', 2, 15], ['বৈশাখ', 3, 14],
        ['জ্যৈষ্ঠ', 4, 15], ['আষাঢ়', 5, 15], ['শ্রাবণ', 6, 16], ['ভাদ্র', 7, 16],
        ['আশ্বিন', 8, 16], ['কার্তিক', 9, 17], ['অগ্রহায়ণ', 10, 16], ['পৌষ', 11, 16]
    ];

    function banglaDate(d) {
        var y = d.getFullYear();
        var t = Date.UTC(y, d.getMonth(), d.getDate());
        var m = null;
        var start = null;
        BN_MONTHS.forEach(function (x) {
            var s = Date.UTC(y, x[1], x[2]);
            if (s <= t) { m = x; start = s; }
        });
        if (!m) { m = BN_MONTHS[11]; start = Date.UTC(y - 1, 11, 16); }
        var day = Math.round((t - start) / 864e5) + 1;
        var by = (d.getMonth() > 3 || (d.getMonth() === 3 && d.getDate() >= 14)) ? y - 593 : y - 594;
        var suffix = day === 1 ? 'লা' : (day === 2 || day === 3) ? 'রা' : day === 4 ? 'ঠা' : day <= 18 ? 'ই' : 'শে';
        return bnNum(day) + suffix + ' ' + m[0] + ', ' + bnNum(by) + ' বঙ্গাব্দ';
    }

    function dateBox() {
        var d = new Date();
        return '<span class="dt"><span>তারিখঃ</span><span class="dt-s"><span>' + banglaDate(d) + '</span><span>' +
            bnNum(d.getDate(), true) + ' ' + bnPart({ month: 'long' }) + ' ' + bnPart({ year: 'numeric' }) + '</span></span></span>';
    }

    function refLineHTML() {
        return '<div class="ref-line" style="display:flex;justify-content:space-between;gap:2cqw"><span>স্মারক নং: ' + REF_PREFIX + '-' +
            '<span class="sr-yr" contenteditable="false">' + bnPart({ year: 'numeric' }) + '</span>/<span class="sr-no" contenteditable="false"></span></span>' + dateBox() + '</div>';
    }

    function ph(text) {
        return '<span class="ph" data-orig="' + esc(text) + '">' + esc(text) + '</span>';
    }

    function ttl(text) {
        return '<p style="text-align:center;margin:3cqw 0 1cqw"><b><span style="font-size:3.2cqw">' + text + '</span></b></p>';
    }

    function para(text) {
        return '<p style="text-align:justify;margin-top:1cqw">' + text + '</p>';
    }

    function bye(text) {
        return '<p style="margin:2cqw 0 0 4cqw">' + text + '</p><p><br></p>';
    }

    function who(label) {
        return '<b>' + ph(label || 'নাম') + '</b>, পিতাঃ ' + ph('পিতার নাম') + ', মাতাঃ ' + ph('মাতার নাম') +
            ', গ্রামঃ ' + ph('গ্রামের নাম') + ', ডাকঘরঃ বালুয়াহাট-৫৮২৬, উপজেলাঃ সোনাতলা, জেলাঃ বগুড়া';
    }

    function tbl(heads, widths, count) {
        var out = '<table><colgroup>' + widths.map(function (w) { return '<col style="width:' + w + '%">'; }).join('') + '</colgroup><tr>' +
            heads.map(function (x) { return '<th style="font-weight:400;text-align:center">' + x + '</th>'; }).join('') + '</tr>';
        for (var i = 1; i <= count; i++) out += '<tr><td style="text-align:center">' + bnNum(i) + '.</td>' + new Array(heads.length).join('<td><br></td>') + '</tr>';
        return out + '</table>';
    }

    function row(n) {
        return '<tr><td style="text-align:center">' + n + '</td><td><br></td><td style="text-align:center"><br></td><td style="text-align:center"><br></td><td><br></td></tr>';
    }

    var WARD = ph('০৩') + 'নং ওয়ার্ডের';
    var OK = 'আমি তাহার সর্বাঙ্গীন উন্নতি ও মঙ্গল কামনা করি।';
    var M = 'এই মর্মে প্রত্যয়ন করা যাইতেছে যে, ';
    var RES = '। তিনি অত্র ইউনিয়নের ' + WARD + ' একজন স্থায়ী বাসিন্দা';

    var TPLS = {
        'উত্তরাধিকার সনদ': function () {
            return '<p style="text-align:center;margin:3cqw 0 1cqw"><b><span style="font-size:3.2cqw">উত্তরাধিকার সনদ</span></b></p>' +
                '<p style="text-align:justify">স্থানীয় ইউপি সদস্যের তদন্ত ও প্রতিবেদনের ভিত্তিতে এই মর্মে উত্তরাধিকার সনদ প্রদান করা যাইতেছে যে, <b>' + ph('মরহুম মোঃ নাম') + '</b>, পিতাঃ ' + ph('পিতার নাম') +
                ', গ্রামঃ ' + ph('গ্রামের নাম') + ', ডাকঘরঃ বালুয়াহাট-৫৮২৬, উপজেলাঃ সোনাতলা, জেলাঃ বগুড়া। তাহাকে আমি চিনি ও জানি। তিনি অত্র ইউনিয়নের ' +
                ph('০৩') + 'নং ওয়ার্ডের একজন স্থায়ী বাসিন্দা। স্থানীয় ইউপি সদস্যের তদন্তের ভিত্তিতে মৃত্যুকালে নিম্নোক্ত ওয়ারিশগণ রাখিয়া যান। নিম্নে তাহাদের নাম প্রদত্ত হইল।</p>' +
                '<p style="text-align:center"><b><u>উত্তরাধিকারীগণের নাম ও সম্পর্ক</u></b></p>' +
                '<table><colgroup><col style="width:9%"><col style="width:36%"><col style="width:14%"><col style="width:22%"><col style="width:19%"></colgroup>' +
                '<tr><th style="font-weight:400;text-align:center">ক্রঃ নং</th><th style="font-weight:400;text-align:center">নাম</th><th style="font-weight:400;text-align:center">সম্পর্ক</th><th style="font-weight:400;text-align:center">জাতীয় পরিচয়পত্র/ জন্ম নিবন্ধন নং</th><th style="font-weight:400;text-align:center">জন্ম তারিখ</th></tr>' +
                row('১.') + row('২.') + row('৩.') + row('৪.') + row('৫.') + row('৬.') + row('৭.') + row('৮.') + row('৯.') + row('১০') + '</table>' +
                '<p style="margin:2cqw 0 0 4cqw">আমি উক্ত ওয়ারিশগনের ভবিষ্যৎ জীবনের সর্বাঙ্গীন উন্নতি কামনা করি।</p>' +
                '<p style="text-align:justify;margin-top:1.5cqw"><b>বিঃদ্রঃ</b> আবেদনকারী যদি ইচ্ছাকৃত কোন উত্তরাধীকার বাদ দিয়ে থাকেন বা কোন ভূল তথ্য প্রমান করে থাকেন তাহলে তিনি দায়ী থাকিবেন ও উক্ত সনদ বাতিল বলে গণ্য করা হবে।</p>' +
                '<p><br></p>';
        },
        'নতুন ভোটারের প্রত্যয়ন': function () {
            return ttl('নতুন ভোটার প্রত্যয়নপত্র') + para(M + who() + '। তাহার জন্ম তারিখ ' + ph('জন্ম তারিখ') + ' ইং, জন্ম নিবন্ধন নং ' + ph('জন্ম নিবন্ধন নং') +
                RES + '। তাহার বয়স ১৮ (আঠারো) বছর পূর্ণ হইয়াছে এবং তিনি এযাবৎ কোন ভোটার তালিকায় অন্তর্ভুক্ত হন নাই। তাহাকে আমি ব্যক্তিগতভাবে চিনি ও জানি। তাই তাহাকে নতুন ভোটার হিসেবে তালিকাভুক্ত করিবার জন্য প্রত্যয়ন প্রদান করা হইল।') + bye(OK);
        },
        'ভোটার স্থানান্তরের প্রত্যয়ন': function () {
            return ttl('ভোটার স্থানান্তর প্রত্যয়নপত্র') + para(M + who() + '। তিনি পূর্বে ' + ph('পূর্বের ঠিকানা (গ্রাম, ওয়ার্ড, ইউনিয়ন, উপজেলা, জেলা)') +
                ' এর ভোটার তালিকাভুক্ত ছিলেন। বর্তমানে তিনি অত্র ইউনিয়নের ' + WARD + ' উপরোক্ত ঠিকানায় স্থায়ীভাবে বসবাস করিতেছেন। তাহাকে আমি চিনি ও জানি। তাই তাহার ভোটার এলাকা পূর্বের ঠিকানা হইতে বর্তমান ঠিকানায় স্থানান্তরের জন্য প্রত্যয়ন প্রদান করা হইল।') + bye(OK);
        },
        'স্থায়ী বাসিন্দার প্রত্যয়ন': function () {
            return ttl('স্থায়ী বাসিন্দার প্রত্যয়নপত্র') + para(M + who() + RES + ' এবং জন্মসূত্রে বাংলাদেশের নাগরিক। তাহাকে আমি ব্যক্তিগতভাবে চিনি ও জানি। আমার জানামতে তিনি কোন রাষ্ট্রবিরোধী বা সমাজবিরোধী কার্যকলাপের সহিত জড়িত নহেন।') + bye(OK);
        },
        'পিতার মাসিক ও বাৎসরিক আয়ের প্রত্যয়ন': function () {
            return ttl('পিতার মাসিক ও বাৎসরিক আয়ের প্রত্যয়নপত্র') + para(M + who('ছাত্র/ছাত্রীর নাম') + RES + '। তাহার পিতা ' + ph('পেশা') +
                ' পেশায় নিয়োজিত। স্থানীয় তদন্তের ভিত্তিতে জানা যায় যে, তাহার পিতার মাসিক আয় আনুমানিক ' + ph('টাকা') + ' (কথায়: ' + ph('টাকার পরিমাণ কথায়') +
                ') টাকা এবং বাৎসরিক আয় আনুমানিক ' + ph('টাকা') + ' (কথায়: ' + ph('টাকার পরিমাণ কথায়') + ') টাকা। আমি উক্ত তথ্য সঠিক বলিয়া প্রত্যয়ন করিতেছি।') + bye(OK);
        },
        'দুই নামে একই ব্যক্তির প্রত্যয়ন': function () {
            return ttl('একই ব্যক্তির প্রত্যয়নপত্র') + para(M + who() + RES + '। তাহার বিভিন্ন কাগজপত্রে নিম্নোক্ত দুইটি নাম ব্যবহৃত হইয়াছে। উক্ত দুইটি নাম একই ব্যক্তির, ভিন্ন কোন ব্যক্তির নহে। নিম্নে তাহা উল্লেখ করা হইল।') +
                tbl(['ক্রঃ নং', 'নাম', 'যে কাগজ/ সনদে ব্যবহৃত', 'মন্তব্য'], [9, 36, 35, 20], 2) + bye('আমি তাহাকে ব্যক্তিগতভাবে চিনি ও জানি। তাহার সর্বাঙ্গীন উন্নতি কামনা করি।');
        },
        'প্রতিবন্ধকতার প্রত্যয়ন': function () {
            return ttl('প্রতিবন্ধকতার প্রত্যয়নপত্র') + para(M + who() + RES + '। তিনি ' + ph('প্রতিবন্ধিতার ধরন (শারীরিক/দৃষ্টি/বাক/শ্রবণ/মানসিক)') + ' প্রতিবন্ধী। তাহার প্রতিবন্ধিতার কারণ ' +
                ph('জন্মগত/দুর্ঘটনাজনিত/রোগজনিত') + '। তাহাকে আমি চিনি ও জানি এবং আমি স্বচক্ষে তাহার প্রতিবন্ধিতা প্রত্যক্ষ করিয়াছি। তাই সরকারি সুযোগ-সুবিধা প্রাপ্তির জন্য তাহাকে প্রতিবন্ধিতার প্রত্যয়ন প্রদান করা হইল।') + bye(OK);
        },
        'মৃত্যু প্রত্যয়ন': function () {
            return ttl('মৃত্যু প্রত্যয়নপত্র') + para(M + who('মরহুম/মরহুমার নাম') + '। তিনি অত্র ইউনিয়নের ' + WARD + ' একজন স্থায়ী বাসিন্দা ছিলেন। তিনি গত ' + ph('মৃত্যুর তারিখ') + ' ইং তারিখে ' +
                ph('মৃত্যুর স্থান') + 'এ ' + ph('মৃত্যুর কারণ') + ' মৃত্যুবরণ করেন। আমি স্থানীয়ভাবে বিষয়টি যাচাই করিয়া সত্য পাইয়াছি। তাই মৃত্যুর প্রত্যয়ন প্রদান করা হইল।') + bye('আমি মরহুমের বিদেহী আত্মার মাগফিরাত কামনা করি।');
        },
        'জাতীয় পরিচয়পত্রের ভুল সংশোধনের প্রত্যয়ন': function () {
            return ttl('জাতীয় পরিচয়পত্র সংশোধনের প্রত্যয়নপত্র') + para(M + who() + RES + '। তাহার জাতীয় পরিচয়পত্র নং ' + ph('এনআইডি নং') +
                '। উক্ত পরিচয়পত্রে নিম্নোক্ত তথ্যে ভুল রহিয়াছে। স্থানীয় তদন্তে তাহার সঠিক তথ্য নিম্নরূপ পাওয়া গিয়াছে।') +
                tbl(['ক্রঃ নং', 'সংশোধনের বিষয়', 'পরিচয়পত্রে বর্তমান (ভুল) তথ্য', 'সঠিক তথ্য'], [9, 24, 34, 33], 3) + bye('তাই জাতীয় পরিচয়পত্রের ভুল তথ্য সংশোধনের জন্য প্রত্যয়ন প্রদান করা হইল।');
        },
        'চিকিৎসার জন্য সুপারিশপত্র': function () {
            return ttl('চিকিৎসার জন্য সুপারিশপত্র') + '<p style="margin-top:1cqw">বরাবর,<br>' + ph('পদবী') + '<br>' + ph('হাসপাতাল/প্রতিষ্ঠানের নাম ও ঠিকানা') + '</p>' +
                '<p style="margin-top:1.5cqw"><b>বিষয়ঃ চিকিৎসাসেবা প্রদানের জন্য সুপারিশ প্রসঙ্গে।</b></p><p style="margin-top:1cqw">জনাব,</p>' +
                para('যথাবিহিত সম্মানপূর্বক বিনীত নিবেদন এই যে, ' + who('রোগীর নাম') + RES + '। তিনি বর্তমানে ' + ph('রোগের নাম') + ' রোগে আক্রান্ত হইয়া অসুস্থ। তিনি একজন ' + ph('অসহায়/দরিদ্র') +
                    ' ব্যক্তি এবং চিকিৎসা ব্যয় বহনে অক্ষম। এমতাবস্থায়, তাহাকে চিকিৎসাসেবা প্রদানের জন্য বিনীতভাবে সুপারিশ করা হইল।') + bye('অতএব, মহোদয় সদয় বিবেচনায় তাহাকে প্রয়োজনীয় চিকিৎসাসেবা প্রদান করিয়া বাধিত করিবেন।');
        },
        'দ্বিতীয় বিবাহ না করার প্রত্যয়ন': function () {
            return ttl('দ্বিতীয় বিবাহ না করার প্রত্যয়নপত্র') + para(M + who() + RES + '। তিনি বর্তমানে তাহার স্ত্রী/স্বামী ' + ph('স্ত্রী/স্বামীর নাম') +
                ' এর সহিত বৈধ বিবাহ বন্ধনে আবদ্ধ থাকিয়া সংসার করিতেছেন। তিনি অদ্যাবধি দ্বিতীয় বিবাহ করেন নাই। তাহাকে আমি চিনি ও জানি এবং আমার জানামতে উপরোক্ত তথ্য সত্য। তাই তাহাকে দ্বিতীয় বিবাহ না করার প্রত্যয়ন প্রদান করা হইল।') + bye(OK);
        },
        'পারিবারিক সনদ': function () {
            return ttl('পারিবারিক সনদ') + para(M + who('পরিবার প্রধানের নাম') + RES + ' এবং উক্ত ঠিকানায় পরিবারসহ বসবাস করিতেছেন। তাহাকে আমি চিনি ও জানি। তাহার পরিবারের সদস্যগণের নাম ও সম্পর্ক নিম্নে প্রদত্ত হইল।') +
                '<p style="text-align:center;margin-top:1cqw"><b><u>পরিবারের সদস্যগণের নাম ও সম্পর্ক</u></b></p>' +
                tbl(['ক্রঃ নং', 'নাম', 'সম্পর্ক', 'জাতীয় পরিচয়পত্র/ জন্ম নিবন্ধন নং', 'জন্ম তারিখ'], [9, 36, 14, 22, 19], 8) +
                bye('আমি উক্ত পরিবারের সদস্যগণের সর্বাঙ্গীন উন্নতি ও মঙ্গল কামনা করি।');
        },
        'নাগরিকত্ব সনদ': function () {
            return ttl('নাগরিকত্ব সনদ') + para(M + who() + RES + '। তিনি জন্মসূত্রে বাংলাদেশের নাগরিক এবং তাহার স্থায়ী ঠিকানা উপরোক্ত। তাহাকে আমি ব্যক্তিগতভাবে চিনি ও জানি। তাই তাহাকে নাগরিকত্ব সনদ প্রদান করা হইল।') + bye(OK);
        },
        'চারিত্রিক সনদ': function () {
            return ttl('চারিত্রিক সনদ') + para(M + who() + RES + '। তাহাকে আমি ব্যক্তিগতভাবে চিনি ও জানি। আমার জানামতে তিনি একজন সৎ, চরিত্রবান ও ভদ্র ব্যক্তি। তিনি কোন রাষ্ট্রবিরোধী বা সমাজবিরোধী কার্যকলাপের সহিত জড়িত নহেন।') + bye(OK);
        },
        'অবিবাহিত সনদ': function () {
            return ttl('অবিবাহিত সনদ') + para(M + who() + RES + '। তিনি অদ্যাবধি অবিবাহিত। আমি স্থানীয়ভাবে যাচাই করিয়া উক্ত তথ্য সত্য পাইয়াছি। তাই তাহাকে অবিবাহিত সনদ প্রদান করা হইল।') + bye(OK);
        },
        'বিবাহের প্রত্যয়ন': function () {
            return ttl('বিবাহের প্রত্যয়নপত্র') + para(M + who() + RES + '। তিনি ' + ph('স্বামী/স্ত্রীর নাম') + ', পিতাঃ ' + ph('পিতার নাম') + ', গ্রামঃ ' + ph('গ্রামের নাম') + ' এর সহিত গত ' + ph('বিবাহের তারিখ') +
                ' ইং তারিখে প্রচলিত আইন ও রীতি অনুযায়ী বৈধ বিবাহ বন্ধনে আবদ্ধ হইয়াছেন। বর্তমানে তাহারা স্বামী-স্ত্রী হিসেবে সংসার করিতেছেন। আমি তাহাদের চিনি ও জানি।') + bye(OK);
        },
        'বিধবা সনদ': function () {
            return ttl('বিধবা সনদ') + para(M + who() + RES + '। তিনি মরহুম ' + ph('স্বামীর নাম') + ' এর স্ত্রী। তাহার স্বামী গত ' + ph('মৃত্যুর তারিখ') + ' ইং তারিখে মৃত্যুবরণ করিয়াছেন। স্বামীর মৃত্যুর পর হইতে তিনি বিধবা অবস্থায় আছেন এবং অদ্যাবধি পুনরায় বিবাহ করেন নাই। তাই তাহাকে বিধবা সনদ প্রদান করা হইল।') + bye(OK);
        },
        'এতিম সনদ': function () {
            return ttl('এতিম সনদ') + para(M + who('এতিমের নাম') + RES + '। তাহার ' + ph('পিতা/মাতা') + ' গত ' + ph('মৃত্যুর তারিখ') + ' ইং তারিখে মৃত্যুবরণ করায় তিনি এতিম। বর্তমানে তিনি ' + ph('অভিভাবকের নাম ও সম্পর্ক') +
                ' এর তত্ত্বাবধানে লালিত-পালিত হইতেছেন। আমি স্থানীয়ভাবে যাচাই করিয়া উক্ত তথ্য সত্য পাইয়াছি। তাই তাহাকে এতিম সনদ প্রদান করা হইল।') + bye(OK);
        },
        'দারিদ্র্য / অসচ্ছলতার প্রত্যয়ন': function () {
            return ttl('দারিদ্র্য সনদ') + para(M + who() + RES + '। তিনি একজন অসচ্ছল ও দরিদ্র পরিবারের সদস্য। তাহার পরিবারের সদস্য সংখ্যা ' + ph('সংখ্যা') + ' জন এবং পরিবারের মাসিক আয় আনুমানিক ' + ph('টাকা') +
                ' টাকা, যাহা দ্বারা পরিবার পরিচালনা করা কষ্টসাধ্য। স্থানীয় তদন্তে উক্ত তথ্য সত্য পাওয়া গিয়াছে।') + bye(OK);
        },
        'ভূমিহীন সনদ': function () {
            return ttl('ভূমিহীন সনদ') + para(M + who() + RES + '। তিনি একজন ভূমিহীন ব্যক্তি। তাহার নিজ নামে বা পরিবারের নামে কোন কৃষিজমি বা বসতভিটা নাই। তিনি ' + ph('বর্তমান বাসস্থানের বিবরণ (খাস জমি/অন্যের জমি)') +
                ' এ বসবাস করিতেছেন। স্থানীয় তদন্তে উক্ত তথ্য সত্য পাওয়া গিয়াছে।') + bye(OK);
        },
        'মুক্তিযোদ্ধার সন্তান / নাতি-নাতনি সনদ': function () {
            return ttl('মুক্তিযোদ্ধার সন্তান / নাতি-নাতনি সনদ') + para(M + who() + RES + '। তিনি বীর মুক্তিযোদ্ধা ' + ph('মুক্তিযোদ্ধার নাম') + ' এর ' + ph('পুত্র/কন্যা/নাতি/নাতনি') +
                '। উক্ত মুক্তিযোদ্ধার গেজেট/ মুক্তিবার্তা নং ' + ph('গেজেট/ মুক্তিবার্তা নং') + '। তাহাকে আমি ব্যক্তিগতভাবে চিনি ও জানি। তাই তাহাকে উক্ত সনদ প্রদান করা হইল।') + bye(OK);
        },
        'ক্ষতিগ্রস্ত সনদ': function () {
            return ttl('ক্ষতিগ্রস্ত সনদ') + para(M + who() + RES + '। তিনি গত ' + ph('তারিখ') + ' ইং তারিখে ' + ph('বন্যা/ঝড়/অগ্নিকাণ্ড/নদীভাঙন') + ' এ ক্ষতিগ্রস্ত হইয়াছেন। উক্ত ঘটনায় তাহার ' + ph('ক্ষতির বিবরণ') +
                ' সহ আনুমানিক ' + ph('টাকা') + ' টাকার ক্ষতি হইয়াছে। আমি স্বচক্ষে দেখিয়া ও স্থানীয়ভাবে যাচাই করিয়া উক্ত তথ্য সত্য পাইয়াছি।') + bye(OK);
        },
        'অনাপত্তি সনদ': function () {
            return ttl('অনাপত্তি সনদ') + para(M + who() + RES + '। তিনি ' + ph('উদ্দেশ্য (চাকরি/ ব্যবসা/ বিদেশ গমন/ জমি ক্রয়)') + ' করিতে ইচ্ছুক। এ বিষয়ে অত্র ইউনিয়ন পরিষদের কোন আপত্তি নাই। তাই তাহাকে অনাপত্তি সনদ প্রদান করা হইল।') + bye(OK);
        },
        'পিতা-মাতার নাম / জন্ম তারিখ সংশোধনের প্রত্যয়ন': function () {
            return ttl('নাম / জন্ম তারিখ সংশোধনের প্রত্যয়নপত্র') + para(M + who() + RES + '। তাহার ' + ph('সনদ/ পরিচয়পত্রের নাম ও নং') +
                ' এ নিম্নোক্ত তথ্যে ভুল রহিয়াছে। স্থানীয় তদন্তে সঠিক তথ্য নিম্নরূপ পাওয়া গিয়াছে।') +
                tbl(['ক্রঃ নং', 'সংশোধনের বিষয়', 'ভুল তথ্য', 'সঠিক তথ্য'], [9, 30, 30, 31], 3) + bye('তাই ভুল তথ্য সংশোধনের জন্য প্রত্যয়ন প্রদান করা হইল।');
        },
        'একাউন্ট নম্বর পরিবর্তনের সুপারিশপত্র': function () {
            function th(t) { return '<th style="font-weight:400;text-align:center;vertical-align:middle">' + t + '</th>'; }
            function td(t) { return '<td style="text-align:center;vertical-align:middle">' + t + '</td>'; }
            return ttl('একাউন্ট নম্বর পরিবর্তনের সংক্রান্ত সুপারিশপত্র') +
                para('স্থানীয়ভাবে যাচাই-পূর্বক এই মর্মে প্রত্যয়ন করা যাচ্ছে যে, ' + who('ভাতাভোগীর নাম') + '। তিনি ' + ph('কর্মসূচির নাম (যেমনঃ মা ও শিশু সহায়তা কর্মসূচি (মাতৃত্বকালীন ভাতা))') +
                    '- এর একজন তালিকাভুক্ত ভাতাভোগী। তাহার পূর্বে নিবন্ধিত মোবাইল নম্বরটি তাহার নামে নিবন্ধিত না থাকায় কর্মসূচির নিয়ম মোতাবেক তাহার ভাতা গ্রহণ ব্যাহত হচ্ছে। এমতাবস্থায়, তালিকাভুক্ত ভাতাভোগীর নিবন্ধিত মোবাইল নম্বর পরিবর্তন করে তাহার নিজ নামে নিবন্ধিত নতুন মোবাইল নম্বর তালিকাভুক্ত করা প্রয়োজন। নিম্নে ছকাকারে তাহার পুরাতন ও নতুন একাউন্ট নম্বর উল্লেখ করা হলো।') +
                '<table style="font-size:1.8cqw"><colgroup>' + [8, 20, 20, 20, 14, 18].map(function (w) { return '<col style="width:' + w + '%">'; }).join('') + '</colgroup>' +
                '<tr>' + th('ক্রমিক') + th('জাতীয় পরিচয়পত্র নং') + th('নিবন্ধিত একাউন্ট নং') + th('নতুন একাউন্ট নং') + th('একাউন্টের ধরণ') + th('মন্তব্য') + '</tr>' +
                '<tr>' + td('০১') + td(ph('এনআইডি নং')) + td(ph('পুরাতন একাউন্ট নং')) + td(ph('নতুন একাউন্ট নং')) + td(ph('বিকাশ/নগদ')) + td('সুপারিশকৃত') + '</tr></table>' +
                para('<span style="margin-left:4cqw"></span>অতএব, সংশ্লিষ্ট কর্তৃপক্ষকে প্রয়োজনীয় যাচাই-বাছাইপূর্বক ভাতাভোগীর নিবন্ধিত মোবাইল নম্বরটি পরিবর্তনের জন্য প্রয়োজনীয় ব্যবস্থা গ্রহণের সুপারিশ করা হলো।') +
                '<p class="sig-block" style="margin:8cqw 4cqw 0 auto;width:max-content;text-align:center;line-height:1.15;font-size:1.5cqw"><span style="font-size:1.85cqw;font-weight:700">' + esc(cfg.chairman[0]) + '</span><br>' + esc(cfg.chairman[1]) + '<br>০২নং বালুয়া ইউনিয়ন পরিষদ<br>সোনাতলা, বগুড়া</p><p><br></p>';

        }
    };

    var LTRS = {
        'জন্ম ও মৃত্যু নিবন্ধন কার্যক্রমের তথ্য দাখিল': function () {
            function th(t, a) { return '<th style="font-weight:400;text-align:center;vertical-align:middle"' + (a || '') + '>' + t + '</th>'; }
            function td(t) { return '<td style="text-align:center;vertical-align:middle">' + t + '</td>'; }
            var heads = ['ইউনিয়ন পরিষদের নাম', 'টাস্ক ফোর্সের অনুষ্ঠিত হওয়ার তারিখ', 'প্রাপ্ত তালিকা অনুযায়ী সন্তান সম্ভাব্য মায়ের সংখ্যা', 'প্রেরিত শুভেচ্ছা বার্তার সংখ্যা',
                'প্রাপ্ত তালিকা অনুযায়ী মৃত ব্যক্তির সংখ্যা', 'প্রেরিত শোকবার্তার সংখ্যা'];
            var r1 = heads.map(function (x) { return th(x, ' rowspan="2"'); }).join('') + th('আইনের ৭(২) ধারা অনুযায়ী প্রেরিত নোটিশের সংখ্যা', ' colspan="2"') +
                th('মন্তব্য (জন্ম ও মৃত্যু নিবন্ধন বিষয়ক বিশেষ কোন উদ্যোগ নেওয়া হয়ে থাকলে তার বিবরণ)', ' rowspan="2"');
            var nums = '১২৩৪৫৬৭৮৯'.split('').map(td).join('');
            var data = td('০২ নং বালুয়া ইউনিয়ন পরিষদ') + td(ph('মাস ও তারিখ')) + [3, 4, 5, 6, 7, 8].map(function () { return td(ph('০০')); }).join('') + td(ph('মন্তব্য'));
            return '<p style="margin-top:1.5cqw">বরাবর,</p><p style="margin-left:6cqw">উপজেলা নির্বাহী অফিসার<br>সোনাতলা, বগুড়া।</p>' +
                '<p style="margin-top:1.5cqw">বিষয়ঃ জন্ম ও মৃত্যু নিবন্ধন কার্যক্রমের তথ্য ছক মোতাবেক দাখিল প্রসঙ্গে।</p><p style="margin-top:1cqw">জনাব,</p>' +
                '<p style="text-align:justify;text-indent:4cqw">উপর্যুক্ত বিষয়ের পরিপ্রেক্ষিতে আপনার সদয় অবগতির জন্য জানানো যাচ্ছে যে, জন্ম ও মৃত্যু নিবন্ধন অধিকতর জোরদার করতে নিম্নলিখিত পদক্ষেপ গ্রহণ করা হয়। যাহা ছক মোতাবেক তথ্য আপনার সদয় অবগতি ও প্রয়োজনীয় ব্যবস্থা গ্রহণের জন্য দাখিল করা হলো।</p>' +
                '<table style="font-size:1.8cqw"><colgroup>' + [11, 14, 12, 12, 12, 12, 7, 7, 13].map(function (w) { return '<col style="width:' + w + '%">'; }).join('') + '</colgroup>' +
                '<tr>' + r1 + '</tr><tr>' + th('জন্ম তথ্যের সংখ্যা') + th('মৃত্যু তথ্যের সংখ্যা') + '</tr><tr>' + nums + '</tr><tr>' + data + '</tr></table>' +
                '<p class="sig-block" style="margin:8cqw 4cqw 0 auto;width:max-content;text-align:center;line-height:1.15;font-size:1.5cqw"><span style="font-size:1.85cqw;font-weight:700">' + esc(cfg.chairman[0]) + '</span><br>' + esc(cfg.chairman[1]) + '<br>২নং বালুয়া ইউনিয়ন পরিষদ<br>সোনাতলা, বগুড়া</p><p><br></p>';

        },
        'মাসিক জন্ম মৃত্যু রিপোর্ট': function () {
            function th(t, a) { return '<th style="font-weight:400;text-align:center;vertical-align:middle"' + (a || '') + '>' + t + '</th>'; }
            function td(t, a) { return '<td style="text-align:center;vertical-align:middle"' + (a || '') + '>' + t + '</td>'; }
            function c() { return td(ph('০') + '+' + ph('০') + '<br>=' + ph('০০')); }
            var ages = ['০-৪৫ দিন', '৪৬ হতে ১ বছর', '১-১৮ বছর', '১৮ বছরের উর্ধ্বে'];
            function hs() { return ages.map(function (x) { return th(x); }).join(''); }
            function ws() { return ages.map(function () { return th('নারী+পুরুষ'); }).join(''); }
            function cs() { return ages.map(c).join(''); }
            return '<div class="land-mark" contenteditable="false" style="display:none"></div>' +
                '<p style="text-align:center;line-height:1.5"><b><span style="font-size:2.3cqw">বালুয়া ইউনিয়ন পরিষদ</span></b><br>সোনাতলা, বগুড়া।<br>' +
                ph('শুরুর তারিখ') + ' থেকে ' + ph('শেষ তারিখ') + '<br><b>জন্ম ও মৃত্যু নিবন্ধন পরিসংখ্যান</b></p>' +
                '<table style="font-size:1.4cqw"><colgroup>' + [11, 11, 11, 11, 12, 11, 11, 11, 11].map(function (w) { return '<col style="width:' + w + '%">'; }).join('') + '</colgroup>' +
                '<tr>' + hs() + th('লক্ষ্যমাত্রা (মাসিক)', ' rowspan="2"') + hs() + '</tr>' +
                '<tr>' + ws() + ws() + '</tr>' +
                '<tr>' + cs() + td(ph('০')) + cs() + '</tr></table>' +
                '<p class="sig-block" style="margin:9cqw 3cqw 0 auto;width:max-content;text-align:center;line-height:1.15;font-size:1.5cqw"><span style="font-size:1.85cqw;font-weight:700">মোঃ আবু জাকারিয়া</span><br>ইউপি প্রশাসনিক কর্মকর্তা<br>২নং বালুয়া ইউনিয়ন পরিষদ<br>সোনাতলা, বগুড়া।</p><p><br></p>';

        },
        'জন্ম ও মৃত্যু নিবন্ধনের সাপ্তাহিক প্রতিবেদন': function () {
            function th(t, a) { return '<th style="font-weight:400;text-align:left;vertical-align:top"' + (a || '') + '>' + t + '</th>'; }
            function td(t, a) { return '<td style="vertical-align:top"' + (a || '') + '>' + t + '</td>'; }
            function line(l, r) { return '<div style="display:flex;justify-content:space-between;gap:2cqw;margin-top:1cqw"><span>' + l + '</span><span>' + r + '</span></div>'; }
            function period() { return 'সময়কাল: ' + ph('শুরুর তারিখ') + 'ইং-' + ph('শেষ তারিখ') + 'ইং'; }
            function chart(kind, target, a, b) {
                return line('ছক- ' + kind + ' নিবন্ধনের অগ্রগতি (উপজেলা): সোনাতলা', period()) +
                    '<table data-calc="1" style="font-size:1.75cqw;margin-top:2cqw"><colgroup>' + [7, 17, 19, 14, 11, 11, 10.5, 10.5].map(function (w) { return '<col style="width:' + w + '%">'; }).join('') + '</colgroup>' +
                    '<tr>' + th('ক্রমিক', ' rowspan="2"') + th('ইউনিয়নের নাম', ' rowspan="2"') + th('জনসংখ্যা (২০২১ সালের অনুমিত জনসংখ্যা)', ' rowspan="2"') +
                    th(target, ' rowspan="2"') + th('মোট ' + kind + ' নিবন্ধন', ' colspan="2"') + th('নিবন্ধনের হার (%)', ' colspan="2"') + '</tr>' +
                    '<tr>' + th('০-৪৫ দিনের মধ্যে') + th('০ দিন-১ বছরের মধ্যে') + th('০-৪৫ দিনের মধ্যে (%)') + th('০ দিন-১ বছরের মধ্যে (%)') + '</tr>' +
                    '<tr>' + td('০১') + td('০২নং বালুয়া ইউনিয়ন, সোনাতলা, বগুড়া।') + td(ph('জনসংখ্যা')) + td(ph('লক্ষ্যমাত্রা'), ' data-k="t"') +
                    td(ph('০০'), ' data-k="a"') + td(ph('০০'), ' data-k="b"') + td(ph('০০.০০') + '%', ' data-k="r1"') + td(ph('০০.০০') + '%', ' data-k="r2"') + '</tr></table>';
            }
            return '<div class="plain-mark" contenteditable="false" style="display:none"></div>' +
                '<p style="text-align:center;margin:2cqw 0 3cqw">জন্ম ও মৃত্যু নিবন্ধনের <span style="font-size:3cqw">সাপ্তাহিক</span> প্রতিবেদন</p>' +
                '<p style="margin-top:2cqw">জেলার নাম: বগুড়া</p>' +
                chart('জন্ম', 'জন্মের সম্ভাব্য লক্ষ্যমাত্রা') + '<p><br></p><p><br></p>' +
                chart('মৃত্যু', 'মৃত্যুর সম্ভাব্য লক্ষ্যমাত্রা') + '<p><br></p>';
        }
    };

    var builtins = mode === 'reports' ? LTRS : TPLS;

    function apiUrl(action, extra) {
        var url = api + '?mode=' + encodeURIComponent(mode) + '&action=' + encodeURIComponent(action);
        if (extra) {
            Object.keys(extra).forEach(function (key) {
                url += '&' + encodeURIComponent(key) + '=' + encodeURIComponent(extra[key]);
            });
        }
        return url;
    }

    function parseResponse(response) {
        var fresh = response.headers.get('X-CSRF-Token');
        if (fresh) csrf = fresh; // CSRF tokens rotate per request; adopt the new one.
        return response.json().catch(function () { return { ok: false, error: 'সার্ভার থেকে ঠিকমতো সাড়া পাওয়া যায়নি।' }; }).then(function (data) {
            if (!response.ok || !data || data.ok === false) {
                throw new Error((data && data.error) || ('অনুরোধ ব্যর্থ হয়েছে (' + bnNum(response.status) + ')।'));
            }
            return data;
        });
    }

    function apiGet(action, extra) {
        return fetch(apiUrl(action, extra), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(parseResponse);
    }

    var apiPostQueue = Promise.resolve();
    function apiPost(action, payload) {
        // CSRF tokens rotate on every verified POST (one-generation grace
        // only), so concurrent posts (autosave + save) can invalidate each
        // other. Serialize posts so each adopts the fresh token in order.
        var run = function () { return apiPostNow(action, payload); };
        var result = apiPostQueue.then(run, run);
        apiPostQueue = result.then(function () {}, function () {});
        return result;
    }

    function apiPostNow(action, payload) {
        var data = Object.assign({ action: action, mode: mode }, payload || {});
        return fetch(apiUrl(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify(data)
        }).then(parseResponse);
    }

    function nextSerial(year) {
        var max = 0;
        state.records.forEach(function (record) {
            if (Number(record.year) === Number(year) && record.serial != null && Number(record.serial) > max) max = Number(record.serial);
        });
        return max + 1;
    }

    function setCur(uid) {
        state.current = uid || null;
    }

    function setRef(year, serial) {
        var y = body.querySelector('.ref-line .sr-yr');
        var n = body.querySelector('.ref-line .sr-no');
        if (y) y.textContent = bnNum(year);
        if (n) n.textContent = bnNum(serial);
    }

    function previewSerial() {
        if (state.current || !state.loaded) return;
        var no = body.querySelector('.ref-line .sr-no');
        if (!no) return;
        var year = new Date().getFullYear();
        setRef(year, nextSerial(year));
    }

    function textOnly() {
        var clone = body.cloneNode(true);
        var ref = clone.querySelector('.ref-line');
        if (ref) ref.remove();
        return clone;
    }

    function hasContent() {
        var clone = textOnly();
        return !!(clone.textContent.trim() || clone.querySelector('table'));
    }

    function titleOf() {
        return textOnly().textContent.replace(/\s+/g, ' ').trim().slice(0, 80);
    }

    function refLabel(record) {
        if (record.serial == null) return 'স্মারক নং নেই (প্রতিবেদন)';
        return REF_PREFIX + '-' + bnNum(record.year) + '/' + bnNum(record.serial);
    }

    function updateRecordInState(record) {
        if (!record || !record.uid) return;
        var found = false;
        state.records = state.records.map(function (item) {
            if (item.uid === record.uid) { found = true; return record; }
            return item;
        });
        if (!found) state.records.push(record);
    }

    function askSerialChoice() {
        return new Promise(function (resolve) {
            var box = $('mudSerialPrompt');
            var addBtn = $('mudSerialPromptAdd');
            var skipBtn = $('mudSerialPromptSkip');
            var closeBtn = $('mudSerialPromptClose');
            if (!box || !addBtn || !skipBtn) { resolve(true); return; }
            var returnFocus = document.activeElement;
            function cleanup() {
                box.hidden = true;
                if (returnFocus && document.contains(returnFocus)) returnFocus.focus({ preventScroll: true });
                addBtn.removeEventListener('click', onAdd);
                skipBtn.removeEventListener('click', onSkip);
                if (closeBtn) closeBtn.removeEventListener('click', onClose);
                box.removeEventListener('click', onBg);
                document.removeEventListener('keydown', onKey, true);
            }
            function onAdd() { cleanup(); resolve(true); }
            function onSkip() { cleanup(); resolve(false); }
            function onClose() { cleanup(); resolve(null); }
            function onBg(e) { if (e.target === box) onClose(); }
            function onKey(e) {
                if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); onClose(); }
            }
            addBtn.addEventListener('click', onAdd);
            skipBtn.addEventListener('click', onSkip);
            if (closeBtn) closeBtn.addEventListener('click', onClose);
            box.addEventListener('click', onBg);
            document.addEventListener('keydown', onKey, true);
            box.hidden = false;
            addBtn.focus();
        });
    }

    function startLetter(focus, askSerial) {
        var run = function (addSerial) {
            if (addSerial === null) return;
            setCur(null);
            state.lastType = '';
            state.dirty = false;
            state.lastRange = null;
            state.lastDraft = '';
            body.innerHTML = (addSerial ? refLineHTML() : '') + '<p><br></p>';
            if (addSerial) previewSerial();
            apiPost('draft-clear', {}).catch(function () {});
            refresh();
            status('নতুন চিঠি');
            if (focus) {
                body.focus();
                var last = body.lastElementChild;
                if (last) {
                    var range = document.createRange();
                    range.selectNodeContents(last);
                    range.collapse(true);
                    var sel = getSelection();
                    sel.removeAllRanges();
                    sel.addRange(range);
                }
            }
        };
        if (askSerial) { askSerialChoice().then(run); return; }
        run(true);
    }

    function layout() {
        var land = !!body.querySelector('.land-mark');
        page.classList.toggle('land', land);
        page.classList.toggle('plain', !!body.querySelector('.plain-mark'));
        page.classList.toggle('no-lh', !!body.querySelector('.lh-hide-mark'));
        var lhSw = $('mudLhHide');
        if (lhSw) lhSw.checked = page.classList.contains('no-lh');
        var style = document.getElementById('mudPrintStyle');
        if (!style) {
            style = document.createElement('style');
            style.id = 'mudPrintStyle';
            document.head.appendChild(style);
        }
        style.textContent = '@media print { @page { size: A4 ' + (land ? 'landscape' : 'portrait') + '; margin: 0; } }';
    }

    function cellNum(td) {
        if (!td || td.querySelector('.ph')) return NaN;
        var text = td.textContent.replace(/[০-৯]/g, function (d) { return BN.indexOf(d); }).replace(/[^0-9.]/g, '');
        return text === '' ? NaN : parseFloat(text);
    }

    function setRate(td, value) {
        if (!td) return;
        if (isNaN(value)) {
            if (!td.querySelector('.ph')) td.innerHTML = ph('০০.০০') + '%';
            return;
        }
        var text = value.toFixed(2).replace(/\d/g, function (d) { return BN[d]; }) + '%';
        if (td.textContent !== text || td.querySelector('.ph')) td.textContent = text;
    }

    function calc() {
        body.querySelectorAll('table[data-calc] tr').forEach(function (tr) {
            var get = function (key) { return tr.querySelector('[data-k="' + key + '"]'); };
            if (!get('t')) return;
            var target = cellNum(get('t'));
            var a = cellNum(get('a'));
            var b = cellNum(get('b'));
            var ok = target > 0 && !isNaN(a);
            setRate(get('r1'), ok ? a / target * 100 : NaN);
            setRate(get('r2'), ok ? (a + (isNaN(b) ? 0 : b)) / target * 100 : NaN);
        });
    }

    function pages() {
        var ratio = page.classList.contains('land') ? 210 / 297 : 297 / 210;
        var count = Math.max(1, Math.ceil(page.offsetHeight / (page.offsetWidth * ratio) - 0.01));
        if (pagesEl) {
            pagesEl.textContent = bnNum(count) + ' পেজ';
            pagesEl.classList.toggle('is-warn', count > 1);
        }
        page.classList.toggle('multi', count > 1);
    }

    function applyLetterhead() {
        page.classList.toggle('no-letterhead', !state.letterhead);
        var btn = $('mudLetterhead');
        if (btn) {
            btn.textContent = state.letterhead ? 'লেটারহেড লুকান' : 'লেটারহেড দেখান';
            btn.classList.toggle('is-on', state.letterhead);
            btn.setAttribute('aria-pressed', state.letterhead ? 'true' : 'false');
        }
        pages();
    }

    function refresh() {
        layout();
        calc();
        var empty = !(body.textContent || '').trim() && !body.querySelector('table,li');
        body.classList.toggle('is-empty', empty);
        pages();
    }

    function saveDraft() {
        if (!state.loaded) return;
        if (!hasContent()) {
            apiPost('draft-clear', {}).catch(function () {});
            return;
        }
        var html = body.innerHTML;
        if (html === state.lastDraft) return;
        state.lastDraft = html;
        apiPost('draft-save', { html: html, cur: state.current || '' }).then(function () {
            status('খসড়া সেভ হয়েছে');
        }).catch(function (err) {
            status('খসড়া সেভ হয়নি: ' + err.message, true);
        });
    }

    function changed() {
        state.dirty = true;
        refresh();
        status('সম্পাদনা চলছে…');
        clearTimeout(state.draftTimer);
        state.draftTimer = setTimeout(saveDraft, 2500);
    }

    function fixFonts() {
        var first = null;
        var lastSpan = null;
        body.querySelectorAll('font[size="7"]').forEach(function (font) {
            var span = document.createElement('span');
            span.style.fontSize = (state.pendingPt / (page.classList.contains('land') ? 8.415 : 5.95)).toFixed(3) + 'cqw';
            while (font.firstChild) span.appendChild(font.firstChild);
            font.replaceWith(span);
            first = first || span;
            lastSpan = span;
        });
        var sel = getSelection();
        if (first && lastSpan && sel.rangeCount) {
            var range = document.createRange();
            range.setStartBefore(first);
            range.setEndAfter(lastSpan);
            sel.removeAllRanges();
            sel.addRange(range);
        }
    }

    function ex(command, value) {
        document.execCommand(command, false, value == null ? null : value);
    }

    function restore() {
        body.focus();
        if (state.lastRange) {
            var sel = getSelection();
            sel.removeAllRanges();
            sel.addRange(state.lastRange);
        }
    }

    function currentCell() {
        var sel = getSelection();
        var node = sel.rangeCount ? sel.anchorNode : (state.lastRange ? state.lastRange.startContainer : null);
        if (!node) return null;
        var el = node.nodeType === 1 ? node : node.parentElement;
        return el && el.closest ? el.closest('td,th') : null;
    }

    function focusCell(cell) {
        if (!cell) return;
        var field = cell.querySelector('.ph');
        if (field) { selectPh(field); return; }
        var range = document.createRange();
        range.selectNodeContents(cell);
        range.collapse(true);
        var sel = getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
        state.lastRange = range.cloneRange();
    }

    function addRow(cell) {
        var tr = cell.parentElement;
        var next = tr.cloneNode(true);
        next.querySelectorAll('td,th').forEach(function (item) { item.innerHTML = '<br>'; });
        tr.after(next);
        return next;
    }

    function selectPh(el) {
        if (!el) return;
        var range = document.createRange();
        range.selectNodeContents(el);
        var sel = getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
        state.lastRange = range.cloneRange();
    }

    function nextPh(event) {
        var fields = Array.prototype.slice.call(body.querySelectorAll('.ph'));
        var sel = getSelection();
        if (!fields.length || !sel.rangeCount) return;
        var anchor = sel.anchorNode;
        var target = null;
        var i;
        if (event.shiftKey) {
            for (i = fields.length - 1; i >= 0; i--) {
                if (!fields[i].contains(anchor) && (fields[i].compareDocumentPosition(anchor) & 4)) { target = fields[i]; break; }
            }
        } else {
            for (i = 0; i < fields.length; i++) {
                if (!fields[i].contains(anchor) && (anchor.compareDocumentPosition(fields[i]) & 4)) { target = fields[i]; break; }
            }
        }
        if (target) {
            event.preventDefault();
            selectPh(target);
        }
    }

    function unmark() {
        var sel = getSelection();
        if (!sel.rangeCount) return;
        var node = sel.anchorNode;
        var el = node && (node.nodeType === 1 ? node : node.parentElement);
        var field = el && el.closest ? el.closest('.ph') : null;
        if (field && field.textContent !== field.dataset.orig) {
            field.classList.remove('ph');
            field.removeAttribute('data-orig');
        }
    }

    function fillTemplateSelect() {
        var select = $('mudTemplate');
        if (!select) return;
        select.innerHTML = '';
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = cfg.templatesLabel || 'টেমপ্লেট বেছে নিন…';
        select.appendChild(placeholder);
        Object.keys(builtins).forEach(function (name) {
            var option = document.createElement('option');
            option.value = 'b:' + name;
            option.textContent = name;
            select.appendChild(option);
        });
        Object.keys(state.templates).forEach(function (name) {
            var option = document.createElement('option');
            option.value = 'u:' + name;
            option.textContent = '★ ' + name;
            select.appendChild(option);
        });
    }

    function insertTemplate(value) {
        if (!value) return;
        var key = value.slice(2);
        var html = value.charAt(0) === 'b' ? (builtins[key] ? builtins[key]() : '') : (state.templates[key] || '');
        if (!html) return;
        var wasSaved = !!state.current;
        var gate = wasSaved
            ? mudConfirm('এটি সংরক্ষিত স্মারকের চিঠি। “' + key + '” টেমপ্লেট বসালে নতুন চিঠি (নতুন স্মারক নং) হবে; সংরক্ষিত চিঠি অপরিবর্তিত থাকবে। এগিয়ে যাবেন?', { okLabel: 'হ্যাঁ, বসান' })
            : (hasContent() ? mudConfirm('বর্তমান লেখা বদলে “' + key + '” টেমপ্লেট বসাবেন?', { danger: true, okLabel: 'হ্যাঁ, বদলে বসান' }) : Promise.resolve(true));
        gate.then(function (yes) {
            if (!yes) return;
            var canSerial = !/land-mark|plain-mark/.test(html);
            // Landscape/plain reports never carry a sarok line: don't prompt.
            var ask = canSerial ? askSerialChoice() : Promise.resolve(false);
            return ask.then(function (addSerial) {
                if (addSerial === null) return;
                setCur(null);
                state.lastType = key;
                body.innerHTML = (addSerial && canSerial ? refLineHTML() : '') + html;
                if (addSerial && canSerial) previewSerial();
                changed();
                body.focus();
                var first = body.querySelector('.ph');
                if (first) selectPh(first);
            });
        });
    }

    /* ---- Auto monthly birth/death statistics (Reports mode) ---- */
    var rrState = { overrides: {}, html: '' };
    var RR_FEM = ['খাতুন', 'বেগম', 'আক্তার', 'আকতার', 'আখতার', 'বিবি', 'রানী', 'রাণী', 'সৈয়দা', 'নুসরাত', 'জান্নাত', 'আয়েশা', 'ফাতেমা', 'সুলতানা', 'পারভীন', 'ইয়াসমিন', 'আফরোজ', 'নাছিমা', 'হালিমা', 'সাদিয়া', 'মুনতাহা', 'সাইমা', 'কন্যা', 'দেবী'];
    var RR_MAL = ['মিয়া', 'হোসেন', 'ইসলাম', 'রহমান', 'আব্দুল', 'আবদুল', 'উদ্দিন', 'উদ্দীন', 'শেখ', 'মন্ডল', 'চন্দ্র', 'কুমার', 'আলী', 'আহম্মেদ', 'আহমেদ', 'বাবু', 'উল্লাহ', 'আলম'];
    var RR_AGES = ['০-৪৫ দিন', '৪৬ হতে ১ বছর', '১-১৮ বছর', '১৮ বছরের উর্ধ্বে'];

    function rrParseDate(s) {
        var m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec((s || '').trim());
        return m ? Date.UTC(+m[3], +m[2] - 1, +m[1]) : null;
    }

    function rrFmtDate(t) {
        var d = new Date(t);
        return bnNum(d.getUTCDate(), true) + '/' + bnNum(d.getUTCMonth() + 1, true) + '/' + bnNum(d.getUTCFullYear());
    }

    function rrGender(name) {
        var n = String(name || '').replace(/[‌‍]/g, '').replace(/^মৃত\s*/, '').trim();
        if (/^(মোছা|মোসা|মোছাম্মত|মোসাম্মত)/.test(n)) return 'F';
        if (/^(মো[ঃ:ঃ]|মোহাম্মদ|মোহাম্মাদ|মুহাম্মদ|মো\s)/.test(n)) return 'M';
        for (var i = 0; i < RR_FEM.length; i++) if (n.indexOf(RR_FEM[i]) > -1) return 'F';
        for (var j = 0; j < RR_MAL.length; j++) if (n.indexOf(RR_MAL[j]) > -1) return 'M';
        if (/ুল$/.test(n)) return 'M';
        return null;
    }

    function rrBucket(ev, b) {
        var days = Math.round((ev - b) / 864e5);
        if (days <= 45) return 0;
        var e = new Date(ev), d = new Date(b), y = e.getUTCFullYear() - d.getUTCFullYear();
        var m = e.getUTCMonth() - d.getUTCMonth(), dd = e.getUTCDate() - d.getUTCDate();
        var exact = (m === 0 && dd === 0);
        if (m < 0 || (m === 0 && dd < 0)) y--;
        if (y < 1) return 1;
        if (y < 18 || (y === 18 && exact)) return 2;
        return 3;
    }

    function rrParse(txt) {
        var out = [];
        String(txt || '').split(/\r?\n/).forEach(function (line) {
            if (!line.trim()) return;
            var c = line.indexOf('\t') > -1 ? line.split('\t') : line.split(/\s{2,}/);
            c = c.map(function (x) { return x.trim(); });
            if (c.length < 4) return;
            var ev = rrParseDate(c[1]), b = rrParseDate(c[2]);
            if (ev === null || b === null) return;
            var st = ((c[6] || '').split(/\s+/)[0] || '').toUpperCase();
            out.push({ id: c[0], ev: ev, b: b, name: c[3], st: st });
        });
        return out;
    }

    function rrCompute() {
        var sts = [].slice.call(document.querySelectorAll('#mudRrSts input:checked')).map(function (x) { return x.value; });
        var data = { birth: rrParse($('mudRrBirth').value), death: rrParse($('mudRrDeath').value) };
        var f = $('mudRrFrom').value ? Date.parse($('mudRrFrom').value) : null;
        var t = $('mudRrTo').value ? Date.parse($('mudRrTo').value) : null;
        var res = {}, unk = [], anomalies = [], mn = null, mx = null, totals = { birth: 0, death: 0 };
        var recognized = 0, inRange = 0;
        ['birth', 'death'].forEach(function (k) {
            res[k] = [[0, 0], [0, 0], [0, 0], [0, 0]];
            data[k].forEach(function (r, i) {
                if (['REGISTERED', 'APPLIED', 'REJECTED'].indexOf(r.st) > -1) recognized++;
                if (sts.length && sts.indexOf(r.st) < 0) return;
                if (f !== null && r.ev < f) return;
                if (t !== null && r.ev > t) return;
                inRange++;
                if (r.b > r.ev) { anomalies.push({ name: r.name, id: r.id, kind: k }); return; }
                mn = mn === null ? r.ev : Math.min(mn, r.ev);
                mx = mx === null ? r.ev : Math.max(mx, r.ev);
                var key = k + ':' + r.id + ':' + i;
                var g = rrState.overrides[key] || rrGender(r.name);
                if (!g) { unk.push({ key: key, name: r.name, id: r.id }); return; }
                res[k][rrBucket(r.ev, r.b)][g === 'F' ? 0 : 1]++;
                totals[k]++;
            });
        });
        function th(txt, a) { return '<th style="font-weight:400;text-align:center;vertical-align:middle"' + (a || '') + '>' + txt + '</th>'; }
        function td(txt, a) { return '<td style="text-align:center;vertical-align:middle"' + (a || '') + '>' + txt + '</td>'; }
        function cell(p) { return td(bnNum(p[0]) + '+' + bnNum(p[1]) + '<br>=' + bnNum(p[0] + p[1], true)); }
        function hs() { return RR_AGES.map(function (x) { return th(x); }).join(''); }
        function ws() { return RR_AGES.map(function () { return th('নারী+পুরুষ'); }).join(''); }
        var a = f !== null ? f : mn, z = t !== null ? t : mx;
        var range = a !== null && z !== null ? rrFmtDate(a) + ' থেকে ' + rrFmtDate(z) : ph('শুরুর তারিখ') + ' থেকে ' + ph('শেষ তারিখ');
        var html = '<div class="land-mark" contenteditable="false" style="display:none"></div>' +
            '<p style="text-align:center;line-height:1.5"><b><span style="font-size:2.3cqw">বালুয়া ইউনিয়ন পরিষদ</span></b><br>সোনাতলা, বগুড়া।<br>' +
            range + '<br><b>জন্ম ও মৃত্যু নিবন্ধন পরিসংখ্যান</b></p>' +
            '<table style="font-size:1.4cqw"><colgroup>' + [11, 11, 11, 11, 12, 11, 11, 11, 11].map(function (w) { return '<col style="width:' + w + '%">'; }).join('') + '</colgroup>' +
            '<tr>' + hs() + th('লক্ষ্যমাত্রা (মাসিক)', ' rowspan="2"') + hs() + '</tr>' +
            '<tr>' + ws() + ws() + '</tr>' +
            '<tr>' + res.birth.map(cell).join('') + td(ph('লক্ষ্যমাত্রা')) + res.death.map(cell).join('') + '</tr></table>' +
            '<p class="sig-block" style="margin:9cqw 3cqw 0 auto;width:max-content;text-align:center;line-height:1.15;font-size:1.5cqw"><span style="font-size:1.85cqw;font-weight:700">মোঃ আবু জাকারিয়া</span><br>ইউপি প্রশাসনিক কর্মকর্তা<br>২নং বালুয়া ইউনিয়ন পরিষদ<br>সোনাতলা, বগুড়া।</p><p><br></p>';
        return { html: html, unk: unk, anomalies: anomalies, recognized: recognized, inRange: inRange, totals: totals, parsed: { birth: data.birth.length, death: data.death.length } };
    }

    function rrRenderUnk(unk) {
        var box = $('mudRrUnkBox'), list = $('mudRrUnk');
        if (!box || !list) return;
        list.innerHTML = '';
        box.hidden = unk.length === 0;
        $('mudRrUnkN').textContent = bnNum(unk.length);
        unk.forEach(function (u) {
            var row = document.createElement('div');
            row.className = 'mud-rr-unk-row';
            var label = document.createElement('span');
            label.className = 'mud-rr-unk-name';
            label.textContent = u.name;
            var sel = document.createElement('select');
            sel.innerHTML = '<option value="">—</option><option value="F">নারী</option><option value="M">পুরুষ</option>';
            sel.addEventListener('change', function () {
                if (sel.value) { rrState.overrides[u.key] = sel.value; rrGenerate(false); }
            });
            row.appendChild(label);
            row.appendChild(sel);
            list.appendChild(row);
        });
    }

    function rrGenerate(resetOverrides) {
        if (resetOverrides) rrState.overrides = {};
        var fromEl = $('mudRrFrom'), toEl = $('mudRrTo');
        [fromEl, toEl, $('mudRrBirth')].forEach(function (el) {
            if (el) { el.removeAttribute('aria-invalid'); el.classList.remove('is-invalid'); }
        });
        if (fromEl && toEl && fromEl.value && toEl.value && fromEl.value > toEl.value) {
            toEl.setAttribute('aria-invalid', 'true');
            toEl.classList.add('is-invalid');
            $('mudRrSummary').textContent = 'শেষ তারিখ শুরুর তারিখের আগে হতে পারবে না।';
            toEl.focus();
            return;
        }
        var out = rrCompute();
        if (out.parsed.birth + out.parsed.death === 0) {
            var birthEl = $('mudRrBirth');
            if (birthEl) {
                birthEl.setAttribute('aria-invalid', 'true');
                birthEl.classList.add('is-invalid');
                birthEl.focus();
            }
            $('mudRrSummary').textContent = 'কোনো ডাটা পড়া যায়নি — জন্ম নিবন্ধনের ডাটা পেস্ট করে আবার চেষ্টা করুন।';
            $('mudRrInsert').disabled = true;
            return;
        }
        rrState.html = out.html;
        rrRenderUnk(out.unk);
        var summary = 'পঠিত: জন্ম ' + bnNum(out.parsed.birth) + 'টি, মৃত্যু ' + bnNum(out.parsed.death) + 'টি • ছকে বসেছে: জন্ম ' + bnNum(out.totals.birth) + 'টি, মৃত্যু ' + bnNum(out.totals.death) + 'টি';
        if (out.unk.length) summary += ' • লিঙ্গ অজানা ' + bnNum(out.unk.length) + 'টি — উপরের তালিকা থেকে লিঙ্গ বেছে না দিলে এডিটরে বসানো যাবে না';
        if (out.anomalies.length) {
            summary += ' • সতর্কতা: জন্মতারিখ নিবন্ধনের তারিখের পরে থাকায় ' + bnNum(out.anomalies.length) + 'টি রেকর্ড ছকে বসেনি (' +
                out.anomalies.slice(0, 5).map(function (x) { return x.name; }).join(', ') + (out.anomalies.length > 5 ? '…' : '') + ') — ডাটা যাচাই করুন';
        }
        var tableTotal = out.totals.birth + out.totals.death;
        var blockReason = '';
        if (out.recognized === 0) {
            blockReason = 'স্ট্যাটাস কলাম চেনা যায়নি — ডাটার ৭ম কলামে REGISTERED/APPLIED/REJECTED থাকতে হবে। কলাম-ক্রম যাচাই করে আবার পেস্ট করুন।';
        } else if (tableTotal === 0 && out.unk.length === 0) {
            blockReason = 'ছকে কোনো রেকর্ড বসেনি — বেছে নেওয়া স্ট্যাটাস ও তারিখের মধ্যে কোনো রেকর্ড নেই। স্ট্যাটাস/তারিখ বদলে আবার তৈরি করুন।';
        }
        if (blockReason) summary += ' • ' + blockReason;
        $('mudRrSummary').textContent = summary;
        $('mudRrInsert').disabled = out.unk.length > 0 || tableTotal === 0;
    }

    function rrOpen() { var m = $('mudRegrepModal'); if (m) { m.hidden = false; modalOpened(m, $('mudRrBirth')); } }
    function rrClose() { var m = $('mudRegrepModal'); if (m && !m.hidden) { m.hidden = true; modalClosed(); } }

    function rrInsertNow() {
        if (!rrState.html) return;
        var gate = state.current
            ? mudConfirm('এটি সংরক্ষিত স্মারকের চিঠি। রিপোর্ট বসালে নতুন চিঠি (নতুন স্মারক নং) হবে; সংরক্ষিত চিঠি অপরিবর্তিত থাকবে। এগিয়ে যাবেন?', { okLabel: 'হ্যাঁ, বসান' })
            : (hasContent() ? mudConfirm('বর্তমান লেখা বদলে অটো রিপোর্ট বসাবেন?', { danger: true, okLabel: 'হ্যাঁ, বদলে বসান' }) : Promise.resolve(true));
        gate.then(function (yes) {
            if (!yes) return;
            setCur(null);
            state.lastType = 'মাসিক জন্ম মৃত্যু রিপোর্ট';
            body.innerHTML = rrState.html;
            previewSerial();
            changed();
            rrClose();
            body.focus();
            status('অটো রিপোর্ট বসানো হয়েছে');
        });
    }

    function saveTemplate() {
        if (!hasContent()) {
            mudError('আগে চিঠিটি লিখুন, তারপর টেমপ্লেট হিসেবে সেভ করুন।');
            body.focus();
            return;
        }
        var lastName = '';
        try { lastName = window.localStorage.getItem('mudLastTemplateName') || ''; } catch (e) {}
        mudAskText('টেমপ্লেট সেভ করুন', 'টেমপ্লেটের নাম', 'যেমন: স্থায়ী বাসিন্দার প্রত্যয়ন', lastName).then(function (name) {
            if (!name) return;
            try { window.localStorage.setItem('mudLastTemplateName', name); } catch (e) {}
            if (state.templates && Object.prototype.hasOwnProperty.call(state.templates, name)) {
                return mudConfirm('“' + name + '” নামে টেমপ্লেট আগেই আছে। বর্তমান লেখা দিয়ে বদলে দেবেন? আগেরটার ব্যাকআপ কপি সার্ভারে থাকবে।', { danger: true, okLabel: 'হ্যাঁ, বদলে দিন' })
                    .then(function (yes) { if (yes) doSaveTemplate(name); });
            }
            doSaveTemplate(name);
        });
    }
    function doSaveTemplate(name) {
        {
            status('টেমপ্লেট সেভ হচ্ছে…');
            var btn = $('mudTemplateSave');
            if (btn) { btn.disabled = true; btn.classList.add('is-busy'); btn.setAttribute('aria-busy', 'true'); }
            apiPost('template-save', { name: name, html: textOnly().innerHTML }).then(function (data) {
                state.templates = data.templates || {};
                fillTemplateSelect();
                status('টেমপ্লেট সেভ হয়েছে: ' + name);
                if (window.repdocToast) window.repdocToast('টেমপ্লেট সেভ হয়েছে: ' + name, 'ok');
            }).catch(function (err) {
                mudError('টেমপ্লেট সেভ হয়নি: ' + err.message, saveTemplate);
            }).finally(function () {
                if (btn) { btn.disabled = false; btn.classList.remove('is-busy'); btn.removeAttribute('aria-busy'); }
            });
        }
    }

    /* G5-02: rename a template (same document, no copy). */
    function renameTemplate() {
        var names = Object.keys(state.templates || {});
        if (!names.length) { mudError('নাম বদলানোর মতো কোনো টেমপ্লেট নেই।'); return; }
        var lastName = '';
        try { lastName = window.localStorage.getItem('mudLastTemplateName') || ''; } catch (e) {}
        var oldName = names.indexOf(lastName) >= 0 ? lastName : names[0];
        mudAskText('টেমপ্লেটের নাম বদলান', '“' + oldName + '”-এর নতুন নাম', 'নতুন নাম', oldName).then(function (newName) {
            if (!newName || newName === oldName) return;
            status('নাম বদলানো হচ্ছে…');
            apiPost('template-rename', { old: oldName, new: newName }).then(function (data) {
                state.templates = data.templates || {};
                fillTemplateSelect();
                try { window.localStorage.setItem('mudLastTemplateName', newName); } catch (e) {}
                status('টেমপ্লেটের নাম বদলেছে: ' + newName);
                if (window.repdocToast) window.repdocToast('টেমপ্লেটের নাম বদলেছে: ' + newName, 'ok');
            }).catch(function (err) {
                mudError('নাম বদলানো যায়নি: ' + err.message, renameTemplate);
            });
        });
    }

    function commitSave() {
        if (!state.loaded) {
            mudError('রেকর্ড এখনো লোড হচ্ছে — একটু পরে আবার সেভ করুন।');
            return Promise.resolve(null);
        }
        if (!hasContent()) {
            mudError('আগে চিঠিটি লিখুন, তারপর সেভ করুন।');
            body.focus();
            return Promise.resolve(null);
        }
        if (state.busy) return Promise.resolve(null);
        state.busy = true;
        status('সেভ হচ্ছে…');
        shell.setAttribute('aria-busy', 'true');
        ['mudSave', 'mudQatSave'].forEach(function (id) {
            var btn = $(id);
            if (btn) { btn.disabled = true; btn.classList.add('is-busy'); btn.setAttribute('aria-busy', 'true'); }
        });
        return apiPost('save', { uid: state.current || '', html: body.innerHTML, type: state.lastType || '' }).then(function (data) {
            var record = data.record;
            setCur(record.uid);
            state.lastType = record.type || '';
            state.dirty = false;
            state.lastDraft = record.html;
            body.innerHTML = record.html;
            updateRecordInState(record);
            refresh();
            status('সেভ হয়েছে' + (record.serial != null ? ' — স্মারক ' + bnNum(record.year) + '/' + bnNum(record.serial) : ' (প্রতিবেদন)'));
            if (window.repdocToast) window.repdocToast('সেভ হয়েছে' + (record.serial != null ? ' — স্মারক ' + bnNum(record.year) + '/' + bnNum(record.serial) : ''), 'ok');
            apiPost('draft-clear', {}).catch(function () {});
            if (!modal.hidden) renderPanel();
            return record;
        }).catch(function (err) {
            mudError('সেভ হয়নি: ' + err.message, function () { commitSave(); });
            return null;
        }).finally(function () {
            state.busy = false;
            shell.removeAttribute('aria-busy');
            ['mudSave', 'mudQatSave'].forEach(function (id) {
                var btn = $(id);
                if (btn) { btn.disabled = false; btn.classList.remove('is-busy'); btn.removeAttribute('aria-busy'); }
            });
        });
    }

    function loadRecord(record) {
        if (state.dirty && hasContent()) {
            mudConfirm('বর্তমান অসংরক্ষিত লেখা বাদ যাবে। ' + refLabel(record) + ' রেকর্ডটি খুলবেন?', { danger: true, okLabel: 'হ্যাঁ, খুলুন' })
                .then(function (yes) { if (yes) loadRecordNow(record); });
            return;
        }
        loadRecordNow(record);
    }

    function loadRecordNow(record) {
        state.lastRange = null;
        body.innerHTML = record.html || '';
        setCur(record.uid);
        state.lastType = record.type || '';
        state.dirty = false;
        state.lastDraft = body.innerHTML;
        refresh();
        closePanel();
        window.scrollTo(0, 0);
        status('খোলা হয়েছে: ' + (record.serial != null ? bnNum(record.year) + '/' + bnNum(record.serial) : 'প্রতিবেদন') + (record.cancelled ? ' (বাতিল)' : ''));
    }

    function openRecord(uid) {
        status('খোলা হচ্ছে…');
        if (listBox) listBox.setAttribute('aria-busy', 'true');
        apiGet('get', { uid: uid }).then(function (data) {
            loadRecord(data.record);
        }).catch(function (err) {
            mudError('রেকর্ড খোলা যায়নি: ' + err.message, function () { openRecord(uid); });
        }).finally(function () {
            if (listBox) listBox.removeAttribute('aria-busy');
        });
    }

    function doSearch() {
        var input = $('mudSearch');
        if (!input) return;
        var raw = input.value.trim();
        if (!raw) { openPanel(null); return; }
        var query = toEn(raw);
        var match = query.match(/(\d{4})\s*[\/\-]\s*(\d+)\s*$/);
        var year = null;
        var serial;
        if (match) {
            year = Number(match[1]);
            serial = Number(match[2]);
        } else {
            match = query.match(/^\D*(\d+)\D*$/);
            if (!match) {
                input.setAttribute('aria-invalid', 'true');
                input.classList.add('is-invalid');
                status('স্মারক নং লিখুন, যেমন ৫ অথবা ২০২৬/৫।', true);
                input.focus(); input.select();
                return;
            }
            serial = Number(match[1]);
        }
        var found = state.records.filter(function (record) {
            return Number(record.serial) === serial && (!year || Number(record.year) === year);
        });
        if (!found.length) {
            input.setAttribute('aria-invalid', 'true');
            input.classList.add('is-invalid');
            status('স্মারক নং ' + bnNum(serial) + ' পাওয়া যায়নি', true);
            input.focus(); input.select();
            return;
        }
        input.removeAttribute('aria-invalid');
        input.classList.remove('is-invalid');
        if (!year && found.length > 1) {
            var currentYear = found.filter(function (record) { return Number(record.year) === new Date().getFullYear(); });
            if (currentYear.length === 1) found = currentYear;
        }
        if (found.length === 1) {
            input.value = '';
            openRecord(found[0].uid);
        } else {
            openPanel(found, 'স্মারক নং ' + bnNum(serial) + ' — একাধিক পাওয়া গেছে');
        }
    }

    function renderPanel() {
        if (!modal || !listBox) return;
        var year = new Date().getFullYear();
        var info = $('mudModalInfo');
        if (info) {
            info.textContent = 'মোট ' + bnNum(state.records.length) + ' টি রেকর্ড • পরের স্মারক নং: ' + bnNum(year) + '/' + bnNum(nextSerial(year)) + '\n' +
                'সার্ভার JSON-এ সংরক্ষিত • টেমপ্লেট: ' + bnNum(Object.keys(state.templates).length) + ' টি কাস্টম';
        }
        var acts = $('mudModalActs');
        if (acts) {
            acts.innerHTML = '';
            mkBtn('JSON ডাউনলোড', exportRecords);
            mkBtn('JSON ইম্পোর্ট', function () { if (importFile) importFile.click(); });
            mkBtn('রিফ্রেশ', function () {
                return loadRecords().then(renderPanel).catch(function (err) {
                    mudError('রেকর্ড লোড হয়নি: ' + err.message);
                });
            });
        }
        var query = toEn(($('mudFilter') && $('mudFilter').value) || '').toLowerCase().trim();
        var base = (state.panelBase || state.records).slice();
        base.sort(function (a, b) {
            return (Number(b.year) - Number(a.year)) || ((Number(b.serial) || 0) - (Number(a.serial) || 0)) || String(a.created || '').localeCompare(String(b.created || ''));
        });
        listBox.innerHTML = '';
        var visible = base.filter(function (record) {
            return !query || (refLabel(record) + ' ' + (record.type || '') + ' ' + (record.title || '')).toLowerCase().indexOf(query) !== -1;
        }).slice(0, 300);
        if (!visible.length) {
            var empty = document.createElement('div');
            empty.className = 'mud-empty';
            empty.textContent = 'কোনো রেকর্ড নেই।';
            listBox.appendChild(empty);
            return;
        }
        visible.forEach(function (record) {
            var rowEl = document.createElement('div');
            rowEl.className = 'mud-row' + (record.cancelled ? ' is-cancelled' : '');
            var main = document.createElement('button');
            main.type = 'button';
            main.className = 'mud-row-main';
            var title = document.createElement('b');
            title.textContent = refLabel(record) + (record.cancelled ? ' (বাতিল)' : '');
            var subtitle = document.createElement('span');
            subtitle.textContent = (record.type ? record.type + ' — ' : '') + (record.title || '');
            var date = document.createElement('small');
            date.textContent = record.updated ? new Date(record.updated).toLocaleDateString('bn-BD') : '';
            main.appendChild(title);
            main.appendChild(subtitle);
            main.appendChild(date);
            main.addEventListener('click', function () { openRecord(record.uid); });
            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'mud-tbtn';
            cancel.textContent = record.cancelled ? 'সক্রিয় করুন' : 'বাতিল';
            cancel.addEventListener('click', function () {
                var ask = record.cancelled
                    ? Promise.resolve(true)
                    : mudConfirm(refLabel(record) + ' রেকর্ডটি বাতিল করবেন?', { danger: true, okLabel: 'হ্যাঁ, বাতিল করুন' });
                ask.then(function (yes) {
                    if (!yes) return;
                    cancel.disabled = true;
                    cancel.classList.add('is-busy');
                    cancel.setAttribute('aria-busy', 'true');
                    apiPost('cancel', { uid: record.uid, cancelled: !record.cancelled }).then(function (data) {
                        updateRecordInState(data.record);
                        renderPanel();
                        status(data.record.cancelled ? 'রেকর্ড বাতিল হয়েছে: ' + refLabel(data.record) : 'রেকর্ড সক্রিয় হয়েছে: ' + refLabel(data.record));
                    }).catch(function (err) {
                        cancel.disabled = false;
                        cancel.classList.remove('is-busy');
                        cancel.removeAttribute('aria-busy');
                        mudError('হালনাগাদ হয়নি: ' + err.message);
                    });
                });
            });
            rowEl.appendChild(main);
            rowEl.appendChild(cancel);
            listBox.appendChild(rowEl);
        });
    }

    function mkBtn(label, handler) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'mud-tbtn';
        button.textContent = label;
        button.addEventListener('click', function () {
            var result = handler();
            if (result && typeof result.finally === 'function') {
                button.disabled = true;
                button.classList.add('is-busy');
                button.setAttribute('aria-busy', 'true');
                result.finally(function () {
                    button.disabled = false;
                    button.classList.remove('is-busy');
                    button.removeAttribute('aria-busy');
                });
            }
        });
        var acts = $('mudModalActs');
        if (acts) acts.appendChild(button);
    }

    function openPanel(base, title) {
        if (!modal) return;
        state.panelBase = base || null;
        state.panelTitle = title || (mode === 'reports' ? 'সংরক্ষিত রিপোর্ট ও চিঠি' : 'সংরক্ষিত সনদ ও চিঠি');
        var heading = $('mudModalTitle');
        if (heading) heading.textContent = state.panelTitle;
        var filter = $('mudFilter');
        if (filter) filter.value = '';
        modal.hidden = false;
        modalOpened(modal, filter);
        if (!state.loaded) {
            if (listBox) listBox.innerHTML = '<div class="mud-empty mud-loading" role="status">রেকর্ড লোড হচ্ছে…</div>';
            loadRecords().then(renderPanel).catch(function (err) {
                mudError('রেকর্ড লোড হয়নি: ' + err.message, function () { openPanel(base, title); });
            });
        } else {
            renderPanel();
        }
    }

    function closePanel() {
        if (modal && !modal.hidden) { modal.hidden = true; modalClosed(); }
    }

    function downloadBlob(blob, name) {
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    function exportRecords() {
        status('JSON তৈরি হচ্ছে…');
        return apiGet('export').then(function (data) {
            downloadBlob(new Blob([JSON.stringify(data.data, null, 1)], { type: 'application/json' }), mode === 'reports' ? 'reports.json' : 'sonod.json');
            status('JSON ডাউনলোড হয়েছে');
        }).catch(function (err) {
            mudError('JSON ডাউনলোড হয়নি: ' + err.message, exportRecords);
        });
    }

    function importRecords(file) {
        if (!file) return;
        file.text().then(function (text) {
            var parsed = JSON.parse(text);
            var rows = Array.isArray(parsed) ? parsed : (parsed.records || (parsed.data && parsed.data.records) || null);
            if (!rows) throw new Error('এই ফাইলে কোনো রেকর্ড পাওয়া যায়নি।');
            return mudConfirm('এই ফাইলের ' + bnNum(rows.length) + 'টি রেকর্ড ইম্পোর্ট করবেন? মিলে যাওয়া রেকর্ড হালনাগাদ হবে; আগের ডেটার ব্যাকআপ কপি সার্ভারে থাকবে।', { okLabel: 'হ্যাঁ, ইম্পোর্ট করুন' })
                .then(function (yes) {
                    if (!yes) throw new Error('ইম্পোর্ট বাতিল করা হয়েছে।');
                    return apiPost('import', { records: rows });
                });
        }).then(function (data) {
            return loadRecords().then(function () {
                renderPanel();
                var counts = data.counts || {};
                status('ইম্পোর্ট: ' + bnNum(counts.add || 0) + ' নতুন, ' + bnNum(counts.upd || 0) + ' হালনাগাদ');
            });
        }).catch(function (err) {
            mudError('ইম্পোর্ট হয়নি: ' + err.message);
        }).finally(function () {
            if (importFile) importFile.value = '';
        });
    }

    function loadRecords() {
        return apiGet('list').then(function (data) {
            state.records = Array.isArray(data.records) ? data.records : [];
            state.loaded = true;
            previewSerial();
            if (modal && !modal.hidden) renderPanel();
            return state.records;
        });
    }

    function loadTemplates() {
        return apiGet('templates').then(function (data) {
            state.templates = data.templates && typeof data.templates === 'object' ? data.templates : {};
            fillTemplateSelect();
            return state.templates;
        }).catch(function () {
            state.templates = {};
            fillTemplateSelect();
        });
    }

    function loadDraft() {
        return apiGet('draft-get').then(function (data) {
            var draft = data.draft;
            if (!draft || !draft.html || body.innerHTML.trim()) return null;
            body.innerHTML = draft.html;
            setCur(draft.cur || null);
            state.restored = true;
            state.lastDraft = draft.html;
            if (draft.cur) {
                var record = state.records.filter(function (item) { return item.uid === draft.cur; })[0];
                if (record) state.lastType = record.type || '';
            }
            if (!body.querySelector('.ref-line') && !body.querySelector('.land-mark') && !body.querySelector('.plain-mark')) {
                body.insertAdjacentHTML('afterbegin', refLineHTML());
            }
            previewSerial();
            refresh();
            status('খসড়া ফিরিয়ে আনা হয়েছে');
            return draft;
        }).catch(function () { return null; });
    }

    function fetchDataUrl(url) {
        return fetch(url, { credentials: 'same-origin' }).then(function (response) {
            if (!response.ok) throw new Error('fetch failed');
            return response.blob();
        }).then(function (blob) {
            return new Promise(function (resolve, reject) {
                var reader = new FileReader();
                reader.onload = function () { resolve(String(reader.result)); };
                reader.onerror = reject;
                reader.readAsDataURL(blob);
            });
        }).catch(function () { return ''; });
    }

    function downloadHtml() {
        status('HTML তৈরি হচ্ছে…');
        var cssUrl = new URL('../src/assets/css/my-union-docs.css', location.href).href;
        var fontUrl = new URL('../src/assets/fonts/SolaimanLipi.ttf', location.href).href;
        var logoUrl = new URL('../src/assets/image/union-letterhead-logo.png', location.href).href;
        Promise.all([
            fetch(cssUrl).then(function (response) { return response.ok ? response.text() : ''; }).catch(function () { return ''; }),
            fetchDataUrl(fontUrl),
            fetchDataUrl(logoUrl)
        ]).then(function (parts) {
            var css = parts[0] || '';
            var fontData = parts[1] || '';
            var logoData = parts[2] || '';
            css = css.replace('url("../fonts/SolaimanLipi.ttf")', fontData ? 'url("' + fontData + '")' : 'url("' + fontUrl + '")');
            css = css.replace('url("../image/union-letterhead-logo.png")', logoData ? 'url("' + logoData + '")' : 'url("' + logoUrl + '")');
            var clone = page.cloneNode(true);
            clone.classList.remove('multi');
            clone.querySelectorAll('[contenteditable]').forEach(function (el) { el.removeAttribute('contenteditable'); });
            clone.querySelectorAll('.ph').forEach(function (el) { el.classList.remove('ph'); el.removeAttribute('data-orig'); });
            clone.querySelectorAll('.is-empty').forEach(function (el) { el.classList.remove('is-empty'); });
            var title = titleOf() || cfg.label || 'নথি';
            css += '\n@media print { @page { size: A4 ' + (page.classList.contains('land') ? 'landscape' : 'portrait') + '; margin: 0; } }';
            var html = '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' +
                '<title>' + esc(title) + '</title><style>' + css + '</style></head><body class="mud-standalone"><div class="mud-shell"><div class="mud-desk">' +
                clone.outerHTML + '</div></div></body></html>';
            downloadBlob(new Blob([html], { type: 'text/html;charset=utf-8' }), 'letter-' + new Date().toISOString().slice(0, 10) + '.html');
            status('HTML ডাউনলোড হয়েছে');
        }).catch(function (err) {
            mudError('HTML ডাউনলোড হয়নি: ' + err.message, downloadHtml);
        });
    }

    function insertSignature() {
        var lines = cfg.chairman || [];
        var rest = lines.slice(1).filter(function (x) { return x; }).map(esc).join('<br>');
        var html = '<p class="sig-block" style="text-align:right;margin-top:6cqw"><b>' + esc(lines[0] || '') + '</b>' + (rest ? '<br>' + rest : '') + '</p><p><br></p>';
        restore();
        ex('insertHTML', html);
        changed();
    }

    function insertTable() {
        var rows = Math.max(1, Math.min(30, Number($('mudRows').value) || 3));
        var cols = Math.max(1, Math.min(10, Number($('mudCols').value) || 3));
        var rowHtml = '<tr>' + new Array(cols + 1).join('<td><br></td>') + '</tr>';
        restore();
        ex('insertHTML', '<table>' + new Array(rows + 1).join(rowHtml) + '</table><p><br></p>');
        changed();
    }

    function tableRow(del) {
        var cell = currentCell();
        if (!cell) return;
        if (!del) {
            addRow(cell);
        } else {
            var table = cell.closest('table');
            if (table.rows.length <= 1) table.remove();
            else cell.parentElement.remove();
            state.lastRange = null;
        }
        changed();
    }

    function tableCol(del) {
        var cell = currentCell();
        if (!cell) return;
        var table = cell.closest('table');
        var index = cell.cellIndex;
        if (!del) {
            table.querySelectorAll('tr').forEach(function (tr) { tr.insertCell(index + 1).innerHTML = '<br>'; });
        } else {
            table.querySelectorAll('tr').forEach(function (tr) { if (tr.cells[index]) tr.deleteCell(index); });
            if (!table.querySelector('td,th')) table.remove();
            state.lastRange = null;
        }
        changed();
    }

    function toggleBorders() {
        var cell = currentCell();
        if (!cell) return;
        cell.closest('table').classList.toggle('nb');
        changed();
    }

    function deleteTable() {
        var cell = currentCell();
        if (!cell) return;
        cell.closest('table').remove();
        state.lastRange = null;
        changed();
    }

    var fontSize = $('mudFontSize');
    if (fontSize) {
        [10, 11, 12, 13, 14, 16, 18, 20, 24, 28].forEach(function (pt) {
            var option = document.createElement('option');
            option.value = String(pt);
            option.textContent = bnNum(pt) + ' pt';
            if (pt === 13) option.selected = true;
            fontSize.appendChild(option);
        });
        fontSize.addEventListener('change', function () {
            state.pendingPt = Number(fontSize.value) || 13;
            restore();
            ex('fontSize', '7');
            fixFonts();
            changed();
        });
    }

    body.dataset.ph = 'এখানে চিঠি লিখুন…';
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}

    document.addEventListener('selectionchange', function () {
        var sel = getSelection();
        if (sel.rangeCount && body.contains(sel.anchorNode)) {
            state.lastRange = sel.getRangeAt(0).cloneRange();
            document.querySelectorAll('[data-mud-cmd]').forEach(function (button) {
                var command = button.getAttribute('data-mud-cmd');
                var on = false;
                try { on = document.queryCommandState(command); } catch (e) {}
                button.classList.toggle('is-on', on);
            });
        }
    });

    document.querySelectorAll('.mud-toolbar button').forEach(function (button) {
        button.addEventListener('pointerdown', function (event) { event.preventDefault(); });
    });

    document.querySelectorAll('[data-mud-cmd]').forEach(function (button) {
        button.addEventListener('click', function () {
            restore();
            ex(button.getAttribute('data-mud-cmd'));
            changed();
        });
    });

    body.addEventListener('input', function () { fixFonts(); unmark(); changed(); });
    body.addEventListener('paste', function (event) {
        event.preventDefault();
        var text = (event.clipboardData || window.clipboardData).getData('text/plain');
        if (text) ex('insertText', text);
    });
    body.addEventListener('keydown', function (event) {
        if (event.key !== 'Tab') return;
        var cell = currentCell();
        if (!cell) { nextPh(event); return; }
        event.preventDefault();
        var cells = Array.prototype.slice.call(cell.closest('table').querySelectorAll('td,th'));
        var index = cells.indexOf(cell) + (event.shiftKey ? -1 : 1);
        if (index < 0) return;
        if (index >= cells.length) {
            var added = addRow(cell);
            focusCell(added.cells[0]);
            changed();
        } else {
            focusCell(cells[index]);
        }
    });

    document.querySelectorAll('[data-mud-tab]').forEach(function (tab) {
        tab.addEventListener('click', function () {
            var name = tab.getAttribute('data-mud-tab');
            document.querySelectorAll('[data-mud-tab]').forEach(function (item) {
                var on = item === tab;
                item.classList.toggle('is-active', on);
                item.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            document.querySelectorAll('[data-mud-panel]').forEach(function (panel) {
                var on = panel.getAttribute('data-mud-panel') === name;
                panel.classList.toggle('is-active', on);
                panel.hidden = !on;
            });
        });
    });

    if ($('mudQatSave')) $('mudQatSave').addEventListener('click', commitSave);
    if ($('mudSave')) $('mudSave').addEventListener('click', commitSave);
    if ($('mudSearchGo')) $('mudSearchGo').addEventListener('click', doSearch);
    if ($('mudSearch')) {
        $('mudSearch').addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); doSearch(); } });
        $('mudSearch').addEventListener('input', function () { this.removeAttribute('aria-invalid'); this.classList.remove('is-invalid'); });
    }
    if ($('mudList')) $('mudList').addEventListener('click', function () { openPanel(null); });
    if ($('mudSignature')) $('mudSignature').addEventListener('click', insertSignature);
    if ($('mudTemplate')) $('mudTemplate').addEventListener('change', function () { var value = this.value; this.value = ''; insertTemplate(value); });
    if ($('mudTemplateSave')) $('mudTemplateSave').addEventListener('click', saveTemplate);
    if ($('mudTemplateRename')) $('mudTemplateRename').addEventListener('click', renameTemplate);
    window.addEventListener('beforeunload', function (ev) {
        if (state.dirty && hasContent()) { ev.preventDefault(); ev.returnValue = ''; }
    });
    if ($('mudRegrepOpen')) $('mudRegrepOpen').addEventListener('click', rrOpen);
    if ($('mudRegrepClose')) $('mudRegrepClose').addEventListener('click', rrClose);
    if ($('mudRegrepModal')) $('mudRegrepModal').addEventListener('click', function (event) { if (event.target === this) rrClose(); });
    if ($('mudRrGo')) $('mudRrGo').addEventListener('click', function () { rrGenerate(true); });
    if ($('mudRrInsert')) $('mudRrInsert').addEventListener('click', rrInsertNow);
    ['mudRrBirth', 'mudRrDeath'].forEach(function (id) {
        if ($(id)) $(id).addEventListener('input', function () { rrState.overrides = {}; });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { var m = $('mudRegrepModal'); if (m && !m.hidden) rrClose(); }
    });
    if ($('mudTableInsert')) $('mudTableInsert').addEventListener('click', insertTable);
    if ($('mudRowAdd')) $('mudRowAdd').addEventListener('click', function () { tableRow(false); });
    if ($('mudRowDel')) $('mudRowDel').addEventListener('click', function () { tableRow(true); });
    if ($('mudColAdd')) $('mudColAdd').addEventListener('click', function () { tableCol(false); });
    if ($('mudColDel')) $('mudColDel').addEventListener('click', function () { tableCol(true); });
    if ($('mudBorders')) $('mudBorders').addEventListener('click', toggleBorders);
    if ($('mudTableDel')) $('mudTableDel').addEventListener('click', deleteTable);
    if ($('mudLetterhead')) $('mudLetterhead').addEventListener('click', function () {
        state.letterhead = !state.letterhead;
        applyLetterhead();
    });
    if ($('mudPrint')) $('mudPrint').addEventListener('click', function () {
        if (!hasContent()) { window.print(); return; }
        commitSave().then(function (record) {
            if (record) window.print();
            else mudError('সেভ সফল হয়নি বলে প্রিন্ট আটকানো হয়েছে — আগে সেভ করুন, তারপর প্রিন্ট করুন।');
        });
    });
    if ($('mudLhHide')) $('mudLhHide').addEventListener('change', function () {
        body.querySelectorAll('.lh-hide-mark').forEach(function (el) { el.remove(); });
        if (this.checked) {
            var lhMark = document.createElement('div');
            lhMark.className = 'lh-hide-mark';
            lhMark.setAttribute('contenteditable', 'false');
            lhMark.style.display = 'none';
            body.insertBefore(lhMark, body.firstChild);
        }
        changed();
    });
    if ($('mudDownload')) $('mudDownload').addEventListener('click', downloadHtml);
    if ($('mudNew')) $('mudNew').addEventListener('click', function () {
        if (!hasContent()) { startLetter(true, true); return; }
        mudConfirm('বর্তমান লেখা মুছে নতুন চিঠি শুরু করবেন?', { danger: true, okLabel: 'হ্যাঁ, নতুন শুরু করুন' })
            .then(function (yes) { if (yes) startLetter(true, true); });
    });
    if ($('mudModalClose')) $('mudModalClose').addEventListener('click', closePanel);
    if ($('mudFilter')) $('mudFilter').addEventListener('input', renderPanel);
    if (modal) modal.addEventListener('click', function (event) { if (event.target === modal) closePanel(); });
    if (importFile) importFile.addEventListener('change', function () { importRecords(this.files && this.files[0]); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.hidden) closePanel();
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') { event.preventDefault(); commitSave(); }
    });
    window.addEventListener('resize', pages);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(refresh);

    fillTemplateSelect();
    refresh();
    Promise.all([loadRecords(), loadTemplates()]).then(function () {
        return loadDraft();
    }).then(function (draft) {
        if (!draft) startLetter(false, false);
        else refresh();
        previewSerial();
    }).catch(function (err) {
        mudError('রেকর্ড লোড হয়নি: ' + err.message, function () { location.reload(); });
        startLetter(false, false);
    });
})();
