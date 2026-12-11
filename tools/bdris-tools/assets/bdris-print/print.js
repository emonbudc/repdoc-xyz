(function () {
    'use strict';

    var BASE = 'assets/bdris-print/';
    var BN_FONT = 'BdrisPrintBn';
    var BN_RE = /[\u0980-\u09FF]/;
    var POS = {
        applicationNumber: { x: 514, y: 767, page: 0 },
        applicationNumber2: { x: 433, y: 239, page: 1 },
        nameBangla: { x: 170, y: 730, page: 0 },
        nameEnglish: { x: 170, y: 713, page: 0 },
        dateOfBirth: { x: 170, y: 696, page: 0 },
        birthOrder: { x: 363, y: 696, page: 0 },
        fatherNameBangla: { x: 170, y: 606, page: 0 },
        fatherNameEnglish: { x: 170, y: 588, page: 0 },
        motherNameBangla: { x: 170, y: 520, page: 0 },
        motherNameEnglish: { x: 170, y: 502, page: 0 },
        birthPlaceAddressBN: { x: 173, y: 675, page: 0 },
        birthPlaceAddressEN: { x: 173, y: 641, page: 0 },
        permanentAddressEN: { x: 170, y: 400, page: 0 },
        permanentAddressBN: { x: 170, y: 435, page: 0 },
        presentAddressBN: { x: 170, y: 366, page: 0 },
        presentAddressEN: { x: 170, y: 331, page: 0 },
        applicatonDate: { x: 270, y: 707, page: 1 },
        applicatonDate2: { x: 105, y: 608, page: 1 },
        applicatonDate3: { x: 350, y: 608, page: 1 },
        applicatonDate4: { x: 95, y: 503, page: 1 },
        applicatonDate5: { x: 255, y: 503, page: 1 },
        applicatonDate6: { x: 425, y: 503, page: 1 },
        applicantName: { x: 145, y: 240, page: 1 },
        applicantNameFirstPage: { x: 92, y: 290, page: 0 },
        officeAddress: { x: 283, y: 748, page: 0 },
        officeAddress2: { x: 145, y: 256, page: 1 },
        presentAddressWardOrArea: { x: 466, y: 331, page: 0 },
        presentAddressWardOrAreaBN: { x: 466, y: 366, page: 0 },
        permanentAddressWardOrArea: { x: 466, y: 400, page: 0 },
        permanentAddressWardOrAreaBN: { x: 466, y: 433, page: 0 },
        birthAddressWardOrArea: { x: 466, y: 640, page: 0 },
        birthAddressWardOrAreaBN: { x: 466, y: 675, page: 0 },
        presentAddressDistrict: { x: 485, y: 314, page: 0 },
        presentAddressDistrictBN: { x: 485, y: 348, page: 0 },
        permanentAddressDistrict: { x: 485, y: 383, page: 0 },
        permanentAddressDistrictBN: { x: 485, y: 417, page: 0 },
        birthAddressDistrict: { x: 485, y: 623, page: 0 },
        birthAddressDistrictBN: { x: 485, y: 657, page: 0 }
    };
    var REL = {
        Father: 136,
        Mother: 165,
        Self: 194,
        PaternalGrandfather: 224,
        PaternalGrandmother: 263,
        MaternalGrandfather: 303,
        MaternalGrandmother: 342,
        Guardian: 381,
        Others: 434
    };
    var genderBoxes = { Male: 407, Female: 443, Other: 479 };
    var fontPromise = null;
    var templatePromise = null;
    var pdfCacheKey = '';
    var pdfCacheBytes = null;
    var pdfCachePromise = null;
    var pageCacheKey = '';
    var pageCacheUrls = null;
    var pageCachePromise = null;

    function asset(name) {
        return BASE + name;
    }

    function ensureFont() {
        if (!fontPromise) {
            fontPromise = new FontFace(BN_FONT, 'url(' + asset('bn.ttf') + ') format("truetype")')
                .load()
                .then(function (face) {
                    document.fonts.add(face);
                    return face;
                });
        }
        return fontPromise;
    }

    function pngBytes(text, pointSize) {
        return ensureFont().then(function () {
            var scale = 4;
            var size = pointSize * scale;
            var canvas = document.createElement('canvas');
            var ctx = canvas.getContext('2d');
            if (!ctx) {
                throw new Error('Canvas is unavailable for Bangla text rendering.');
            }
            ctx.font = size + 'px "' + BN_FONT + '"';
            var metrics = ctx.measureText(text);
            var ascent = Math.ceil(metrics.actualBoundingBoxAscent || size * 0.8);
            var descent = Math.ceil(metrics.actualBoundingBoxDescent || size * 0.25);
            var padX = Math.max(4, Math.ceil(size * 0.25));
            var padY = Math.max(4, Math.ceil(size * 0.2));
            canvas.width = Math.ceil((metrics.width || size) + padX * 2);
            canvas.height = ascent + descent + padY * 2;
            ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.font = size + 'px "' + BN_FONT + '"';
            ctx.fillStyle = '#1a1a1a';
            ctx.textBaseline = 'alphabetic';
            ctx.fillText(text, padX, padY + ascent);
            return new Promise(function (resolve, reject) {
                canvas.toBlob(function (blob) {
                    if (!blob) {
                        reject(new Error('Unable to convert Bangla text into an image.'));
                        return;
                    }
                    blob.arrayBuffer().then(function (buffer) {
                        resolve({
                            imageBytes: new Uint8Array(buffer),
                            width: canvas.width / scale,
                            height: canvas.height / scale,
                            baselineOffset: (descent + padY) / scale
                        });
                    }).catch(reject);
                }, 'image/png');
            });
        });
    }

    function loadAssets() {
        if (!templatePromise) {
            templatePromise = Promise.all([
                fetch(asset('template.pdf')).then(function (r) {
                    if (!r.ok) {
                        throw new Error('Unable to load template (' + r.status + ').');
                    }
                    return r.arrayBuffer();
                }),
                fetch(asset('check.png')).then(function (r) { return r.arrayBuffer(); }),
                fetch(asset('empty.png')).then(function (r) { return r.arrayBuffer(); })
            ]);
        }
        return templatePromise;
    }

    async function build(data) {
        var loaded = await loadAssets();
        var pdf = await PDFLib.PDFDocument.load(loaded[0]);
        var pages = pdf.getPages();
        if (!pages.length) {
            throw new Error('The template PDF has no pages.');
        }
        var checkImg = await pdf.embedPng(loaded[1]);
        var emptyImg = await pdf.embedPng(loaded[2]);
        var helv = await pdf.embedFont(PDFLib.StandardFonts.Helvetica);

        var first = pages[0];
        var gender = data.gender === 'Male' || data.gender === 'Female' ? data.gender : 'Other';
        Object.keys(genderBoxes).forEach(function (key) {
            first.drawImage(key === gender ? checkImg : emptyImg, {
                x: genderBoxes[key], y: 691, width: 10, height: 10
            });
        });

        var second = pages[1];
        if (second) {
            Object.keys(REL).forEach(function (key) {
                second.drawImage(key === data.applicantRelation ? checkImg : emptyImg, {
                    x: REL[key], y: 791, width: 10, height: 10
                });
            });
        }

        for (var key in POS) {
            if (!Object.prototype.hasOwnProperty.call(POS, key)) {
                continue;
            }
            var value = String(data[key] == null ? '' : data[key]).trim();
            if (!value) {
                continue;
            }
            var pos = POS[key];
            var page = pages[pos.page];
            if (!page) {
                continue;
            }
            if (BN_RE.test(value)) {
                var img = await pngBytes(value, 6);
                var embedded = await pdf.embedPng(img.imageBytes);
                page.drawImage(embedded, {
                    x: pos.x,
                    y: pos.y - img.baselineOffset,
                    width: img.width,
                    height: img.height
                });
            } else {
                page.drawText(value, {
                    x: pos.x,
                    y: pos.y,
                    size: 6,
                    font: helv,
                    color: PDFLib.rgb(0.1, 0.1, 0.1)
                });
            }
        }

        return pdf.save();
    }

    function download(bytes, name) {
        var blob = new Blob([bytes], { type: 'application/pdf' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 5000);
    }

    function renderPages(bytes) {
        if (!window.pdfjsLib) {
            return Promise.reject(new Error('PDF রেন্ডারার লোড হয়নি'));
        }
        var lib = window.pdfjsLib;
        lib.GlobalWorkerOptions.workerSrc = BASE + 'pdf.worker.min.js';
        return lib.getDocument({ data: bytes }).promise.then(function (pdf) {
            var urls = [];
            var chain = Promise.resolve();
            for (var i = 1; i <= pdf.numPages; i++) {
                (function (n) {
                    chain = chain.then(function () {
                        return pdf.getPage(n);
                    }).then(function (page) {
                        var viewport = page.getViewport({ scale: 2.0 });
                        var canvas = document.createElement('canvas');
                        canvas.width = Math.round(viewport.width);
                        canvas.height = Math.round(viewport.height);
                        var ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);
                        return page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function () {
                            urls.push(canvas.toDataURL('image/png'));
                        });
                    });
                })(i);
            }
            return chain.then(function () { return urls; });
        });
    }

    function ensurePrintStyle() {
        if (document.getElementById('bdrisPrintStyle')) {
            return;
        }
        var style = document.createElement('style');
        style.id = 'bdrisPrintStyle';
        style.textContent = '@media print{html,body{margin:0 !important;padding:0 !important;background:#fff !important}body>*:not(#bdrisPrintArea){display:none !important}body>#bdrisPrintArea{display:block !important}#bdrisPrintArea .pg{width:210mm;page-break-after:always;break-after:page}#bdrisPrintArea .pg:last-child{page-break-after:auto;break-after:auto}#bdrisPrintArea .pg img{display:block;width:100%;height:auto}@page{size:A4;margin:0}}';
        document.head.appendChild(style);
    }

    function ensurePrintArea() {
        var area = document.getElementById('bdrisPrintArea');
        if (!area) {
            area = document.createElement('div');
            area.id = 'bdrisPrintArea';
            area.style.display = 'none';
            document.body.appendChild(area);
        }
        return area;
    }

    function getPdf(raw, data) {
        if (pdfCacheBytes && pdfCacheKey === raw) {
            return Promise.resolve(pdfCacheBytes);
        }
        if (pdfCacheKey !== raw) {
            pdfCacheKey = raw;
            pdfCacheBytes = null;
            pdfCachePromise = null;
            pageCacheKey = '';
            pageCacheUrls = null;
            pageCachePromise = null;
        }
        if (!pdfCachePromise) {
            pdfCachePromise = build(data).then(function (bytes) {
                pdfCacheBytes = bytes;
                return bytes;
            }).catch(function (e) {
                pdfCachePromise = null;
                throw e;
            });
        }
        return pdfCachePromise;
    }

    function getPages(raw, bytes) {
        if (pageCacheUrls && pageCacheKey === raw) {
            return Promise.resolve(pageCacheUrls);
        }
        if (pageCachePromise && pageCacheKey === raw) {
            return pageCachePromise;
        }
        pageCacheKey = raw;
        pageCachePromise = renderPages(bytes.slice()).then(function (urls) {
            pageCacheUrls = urls;
            return urls;
        }).catch(function (e) {
            pageCachePromise = null;
            throw e;
        });
        return pageCachePromise;
    }

    function printPdf(urls) {
        ensurePrintStyle();
        var area = ensurePrintArea();
        area.innerHTML = urls.map(function (u) {
            return '<div class="pg"><img src="' + u + '" alt=""></div>';
        }).join('');
        var imgs = area.getElementsByTagName('img');
        return new Promise(function (resolve) {
            var remaining = imgs.length;
            var fired = false;
            var finish = function () {
                if (fired) {
                    return;
                }
                fired = true;
                setTimeout(function () {
                    window.focus();
                    window.print();
                    window.onafterprint = function () {
                        area.innerHTML = '';
                    };
                }, 200);
                resolve();
            };
            var tick = function () {
                remaining -= 1;
                if (remaining <= 0) {
                    finish();
                }
            };
            if (!imgs.length) {
                finish();
                return;
            }
            for (var i = 0; i < imgs.length; i++) {
                if (imgs[i].complete) {
                    tick();
                } else {
                    imgs[i].addEventListener('load', tick);
                    imgs[i].addEventListener('error', tick);
                }
            }
            setTimeout(finish, 3000);
        });
    }

    /* Mutual lock + icon-preserving busy state for the two saved
       detail buttons (প্রিন্ট / PDF ডাউনলোড): only one may run. */
    function printButtons() {
        return [document.getElementById('bdrisPrintNowBtn'), document.getElementById('bdrisPrintBtn')].filter(Boolean);
    }
    function setPrintBusy(btn, label) {
        var old = btn.innerHTML;
        printButtons().forEach(function (b) { b.disabled = true; });
        btn.innerHTML = '<span class="bd-spinner" aria-hidden="true"></span>' + label;
        return old;
    }
    function clearPrintBusy(btn, old) {
        btn.innerHTML = old;
        printButtons().forEach(function (b) { b.disabled = false; });
    }
    function printError(message) {
        if (typeof window.svPrintError === 'function') {
            window.svPrintError(message);
        } else {
            alert(message);
        }
    }

    async function generateDownload() {
        var btn = document.getElementById('bdrisPrintBtn');
        if (!btn || btn.disabled) {
            return;
        }
        var holder = document.getElementById('bdrisPrintData');
        var raw = holder ? holder.textContent : '{}';
        var data = {};
        try {
            data = JSON.parse(raw);
        } catch (e) {}
        var old = setPrintBusy(btn, 'PDF ডাউনলোড হচ্ছে…');
        try {
            var bytes = await getPdf(raw, data);
            download(bytes, 'birth-application-' + (data.applicationNumber || 'copy') + '.pdf');
            btn.innerHTML = '<span class="mi" aria-hidden="true">check</span>PDF ডাউনলোড হয়েছে';
            setTimeout(function () {
                clearPrintBusy(btn, old);
            }, 2200);
        } catch (e) {
            clearPrintBusy(btn, old);
            printError('PDF তৈরি করা যায়নি। আবার চেষ্টা করুন।');
        }
    }

    async function generatePrint() {
        var btn = document.getElementById('bdrisPrintNowBtn');
        if (!btn || btn.disabled) {
            return;
        }
        var other = document.getElementById('bdrisPrintBtn');
        var holder = document.getElementById('bdrisPrintData');
        var raw = holder ? holder.textContent : '{}';
        var data = {};
        try {
            data = JSON.parse(raw);
        } catch (e) {}
        var old = setPrintBusy(btn, 'PDF তৈরি হচ্ছে…');
        try {
            var bytes = await getPdf(raw, data);
            var urls = await getPages(raw, bytes);
            await printPdf(urls);
            btn.innerHTML = '<span class="mi" aria-hidden="true">check</span>প্রিন্ট ডায়ালগ খোলা হয়েছে';
        } catch (e) {
            printError('প্রিন্ট করা যায়নি। আবার চেষ্টা করুন।');
        } finally {
            setTimeout(function () {
                clearPrintBusy(btn, old);
            }, 1500);
        }
    }

    var downloadBtn = document.getElementById('bdrisPrintBtn');
    if (downloadBtn) {
        downloadBtn.addEventListener('click', generateDownload);
    }
    var printNowBtn = document.getElementById('bdrisPrintNowBtn');
    if (printNowBtn) {
        printNowBtn.addEventListener('click', generatePrint);
        var warm = function () {
            var holder = document.getElementById('bdrisPrintData');
            if (!holder) {
                return;
            }
            var raw = holder.textContent;
            var data = {};
            try {
                data = JSON.parse(raw);
            } catch (e) {
                return;
            }
            getPdf(raw, data).then(function (bytes) {
                return getPages(raw, bytes);
            }).catch(function () {});
        };
        setTimeout(warm, 350);
    }
    window.bdrisBuildPdf = build;
    window.bdrisRenderPdfPages = renderPages;
    window.bdrisGetPdf = getPdf;
    window.bdrisPrintPages = printPdf;
})();
