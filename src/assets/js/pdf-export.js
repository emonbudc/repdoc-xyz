(function () {
    'use strict';

    if (window.repdocExportPdf) return;

    var ICON_FONT_URL = 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0';

    var STYLE = ''
        + '#repdoc-pdf-overlay{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box;background:#f2f5f7;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#0f172a;text-align:center}'
        + '#repdoc-pdf-overlay .repdoc-pdf-card{position:relative;width:100%;max-width:420px;background:#fff;border-radius:16px;box-shadow:0 10px 40px rgba(15,23,42,.12);padding:36px 28px;box-sizing:border-box}'
        + '#repdoc-pdf-overlay .repdoc-pdf-close{position:absolute;top:12px;right:12px;width:38px;height:38px;display:flex;align-items:center;justify-content:center;border:0;border-radius:999px;background:#e8eef4;color:#0f172a;font:inherit;font-size:22px;line-height:1;cursor:pointer}'
        + '#repdoc-pdf-overlay .repdoc-pdf-icon{font-size:52px;color:#00b86b;animation:repdoc-pdf-pulse 1.2s ease-in-out infinite;display:inline-block}'
        + '#repdoc-pdf-overlay h1{font-size:1.2rem;margin:14px 0 8px;font-weight:700}'
        + '#repdoc-pdf-overlay p{margin:0;font-size:.92rem;line-height:1.6;color:#475569}'
        + '#repdoc-pdf-overlay .repdoc-pdf-actions{display:flex;flex-direction:column;gap:10px;margin-top:22px}'
        + '#repdoc-pdf-overlay .repdoc-pdf-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 18px;border:0;border-radius:10px;font-size:.95rem;font-weight:600;text-decoration:none;cursor:pointer;background:#e8eef4;color:#0f172a;font-family:inherit}'
        + '#repdoc-pdf-overlay .repdoc-pdf-btn-primary{background:#00b86b;color:#fff}'
        + '#repdoc-pdf-overlay .repdoc-pdf-btn .material-symbols-outlined{font-size:20px}'
        + '.repdoc-pdf-preview{display:block;width:100%;height:auto;border-radius:8px}'
        + '@keyframes repdoc-pdf-pulse{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(.9);opacity:.6}}'
        + '@media print{#repdoc-pdf-overlay{display:none!important}}';

    function addIconFont() {
        if (document.getElementById('repdoc-pdf-icon-font')) return;
        var link = document.createElement('link');
        link.id = 'repdoc-pdf-icon-font';
        link.rel = 'stylesheet';
        link.href = ICON_FONT_URL;
        document.head.appendChild(link);
    }

    function revealIconWhenReady(icon) {
        if (!document.fonts || !document.fonts.ready) {
            icon.style.opacity = '1';
            return;
        }
        var reveal = function () {
            if (document.fonts.check('24px "Material Symbols Outlined"')) {
                icon.style.opacity = '1';
            }
        };
        document.fonts.ready.then(reveal).catch(function () {});
        if (document.fonts.addEventListener) {
            document.fonts.addEventListener('loadingdone', reveal);
        }
        setTimeout(reveal, 2500);
    }

    function addStyles() {
        if (document.getElementById('repdoc-pdf-style')) return;
        var style = document.createElement('style');
        style.id = 'repdoc-pdf-style';
        style.textContent = STYLE;
        document.head.appendChild(style);
    }

    function make(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (typeof text === 'string') node.textContent = text;
        return node;
    }

    function setButtonContent(button, iconName, label) {
        while (button.firstChild) button.removeChild(button.firstChild);
        button.appendChild(make('span', 'material-symbols-outlined', iconName));
        button.appendChild(document.createTextNode(label));
    }

    function waitForFonts(fonts) {
        if (!document.fonts) return Promise.resolve();
        var specs = fonts && fonts.length ? fonts : [
            '18px Kalpurush', '18px Nikosh', '18px DejaVuSerif', '18px arial', '18px Bangla'
        ];
        var jobs = specs.map(function (spec) {
            return document.fonts.load(spec).catch(function () {});
        });
        return Promise.all(jobs).then(function () { return document.fonts.ready; });
    }

    function waitForImages(root) {
        var images = Array.prototype.slice.call(root.querySelectorAll('img'));
        return Promise.all(images.map(function (img) {
            var loaded = img.complete
                ? Promise.resolve()
                : new Promise(function (resolve) {
                    img.addEventListener('load', resolve, { once: true });
                    img.addEventListener('error', resolve, { once: true });
                });
            return loaded.then(function () {
                return img.decode ? img.decode().catch(function () {}) : null;
            });
        }));
    }

    function triggerDownload(url, filename) {
        var a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.rel = 'noopener';
        document.body.appendChild(a);
        a.click();
        a.remove();
    }

    function makePdf(canvas, orientation, sourceRect, opts) {
        var jsPDF = window.jspdf && window.jspdf.jsPDF;
        if (!jsPDF) throw new Error('jsPDF is not loaded');
        var format = opts.format === 'letter' ? 'letter' : 'a4';
        var pageSize = format === 'letter' ? [215.9, 279.4] : [210, 297];
        var landscape = orientation === 'landscape' ||
            (orientation !== 'portrait' && canvas.width > canvas.height);
        var pageW = landscape ? pageSize[1] : pageSize[0];
        var pageH = landscape ? pageSize[0] : pageSize[1];
        var ratio = canvas.width / canvas.height;
        var imgW, imgH, posX = 0, posY = 0;

        if (opts.fit === 'natural' && sourceRect && sourceRect.width > 0 && sourceRect.height > 0) {
            var margin = typeof opts.margin === 'number' ? opts.margin : 10;
            var cssToMm = 25.4 / 96;
            var naturalW = sourceRect.width * cssToMm;
            var naturalH = sourceRect.height * cssToMm;
            var availW = Math.max(1, pageW - margin * 2);
            var availH = Math.max(1, pageH - margin * 2);
            var fit = Math.min(1, availW / naturalW, availH / naturalH);
            imgW = naturalW * fit;
            imgH = naturalH * fit;
            posX = typeof opts.x === 'number' ? opts.x : (pageW - imgW) / 2;
            posY = typeof opts.y === 'number' ? opts.y : margin;
        } else {
            imgW = pageW;
            imgH = pageW / ratio;
            if (imgH > pageH) {
                imgH = pageH;
                imgW = imgH * ratio;
            }
        }

        var pdf = new jsPDF({
            orientation: landscape ? 'landscape' : 'portrait',
            unit: 'mm',
            format: format,
            compress: true
        });
        var png = opts.imageType === 'PNG';
        var data = png ? canvas.toDataURL('image/png') : canvas.toDataURL('image/jpeg', 0.95);
        pdf.addImage(data, png ? 'PNG' : 'JPEG', posX, posY, imgW, imgH, undefined, 'FAST');
        return URL.createObjectURL(pdf.output('blob'));
    }

    window.repdocExportPdf = function (options) {
        var opts = options || {};
        if (!opts.target) return Promise.reject(new Error('PDF target is required'));
        if (opts.guard !== false) {
            if (window.__repdocPdfBusy) return Promise.resolve();
            window.__repdocPdfBusy = true;
        }

        addIconFont();
        addStyles();

        var overlay = make('div');
        overlay.id = 'repdoc-pdf-overlay';
        var card = make('div', 'repdoc-pdf-card');
        var icon = make('span', 'material-symbols-outlined repdoc-pdf-icon', 'picture_as_pdf');
        icon.style.opacity = '0';
        var title = make('h1', '', 'PDF তৈরি হচ্ছে…');
        var text = make('p', '', 'ডকুমেন্টটি PDF হিসেবে ডাউনলোড হবে, অপেক্ষা করুন।');
        var actions = make('div', 'repdoc-pdf-actions');
        var again = make('button', 'repdoc-pdf-btn repdoc-pdf-btn-primary');
        again.type = 'button';
        var back = make('a', 'repdoc-pdf-btn', 'নতুন তৈরি করুন');
        back.href = opts.backUrl || 'index.php';
        actions.hidden = true;
        actions.appendChild(again);
        actions.appendChild(back);
        card.appendChild(icon);
        card.appendChild(title);
        card.appendChild(text);
        card.appendChild(actions);
        if (opts.dismissible !== false) {
            var close = make('button', 'repdoc-pdf-close', '\u00d7');
            close.type = 'button';
            close.setAttribute('aria-label', 'বন্ধ করুন');
            close.onclick = function () { overlay.remove(); };
            card.appendChild(close);
        }
        overlay.appendChild(card);
        document.body.appendChild(overlay);
        revealIconWhenReady(icon);

        function fail(err) {
            if (window.console && console.error) console.error('PDF export failed:', err);
            icon.style.animation = 'none';
            icon.textContent = 'error';
            title.textContent = 'PDF তৈরি করা যায়নি';
            text.textContent = 'ব্রাউজারটি PDF তৈরি করতে পারেনি। প্রিন্ট অপশন থেকে Save as PDF করুন।';
            actions.hidden = false;
            setButtonContent(again, 'print', 'প্রিন্ট / Save as PDF');
            again.onclick = function () { window.print(); };
            if (opts.guard !== false) window.__repdocPdfBusy = false;
        }

        function ready(url) {
            icon.style.animation = 'none';
            icon.textContent = 'download_done';
            title.textContent = 'PDF তৈরি হয়েছে';
            text.textContent = 'ফাইলটি স্বয়ংক্রিয়ভাবে ডাউনলোড না হলে নিচের বোতামে চাপুন।';
            actions.hidden = false;
            setButtonContent(again, 'download', 'PDF ডাউনলোড');
            again.onclick = function () {
                triggerDownload(url, opts.filename || 'document.pdf');
            };
        }

        function run() {
            var target = typeof opts.target === 'string'
                ? document.querySelector(opts.target)
                : opts.target;
            if (!target) throw new Error('PDF target not found');
            var sourceRect = target.getBoundingClientRect();
            return waitForFonts(opts.fonts)
                .then(function () { return waitForImages(target); })
                .then(function () {
                    return html2canvas(target, {
                        scale: opts.scale || 2,
                        backgroundColor: '#ffffff',
                        useCORS: true,
                        logging: false,
                        imageTimeout: 20000
                    });
                })
                .then(function (canvas) {
                    var url = makePdf(canvas, opts.orientation || 'auto', sourceRect, opts);
                    if (opts.previewTarget) {
                        var pt = document.querySelector(opts.previewTarget);
                        if (pt) {
                            var img = make('img', 'repdoc-pdf-preview');
                            img.alt = 'Card preview';
                            img.src = canvas.toDataURL('image/png');
                            pt.innerHTML = '';
                            pt.appendChild(img);
                        }
                    }
                    triggerDownload(url, opts.filename || 'document.pdf');
                    ready(url);
                    if (typeof opts.onReady === 'function') {
                        try { opts.onReady(url); } catch (cbErr) {}
                    }
                })
                .catch(fail);
        }

        return Promise.resolve().then(run);
    };
})();
