/* Clipboard paste for BDRIS attachment uploads (owner order 2026-12-22):
   copy an image/file, press Ctrl+V (or the পেস্ট button) on the form and
   it goes through the exact same upload path as the file picker. */
(function () {
    'use strict';
    var EXT = {
        'image/jpeg': 'jpg', 'image/png': 'png', 'image/gif': 'gif',
        'image/webp': 'webp', 'application/pdf': 'pdf'
    };
    function named(file) {
        if (!file) return file;
        var name = String(file.name || '');
        if (/\.[a-z0-9]{2,5}$/i.test(name)) return file;
        var ext = EXT[file.type] || 'png';
        try {
            return new File([file], 'paste-' + Date.now() + '.' + ext, { type: file.type || 'image/png' });
        } catch (e) { return file; }
    }
    function filesFromEvent(ev) {
        var dt = ev && ev.clipboardData;
        if (!dt) return [];
        var out = [], seen = {};
        function push(f) {
            if (!f) return;
            var key = [f.name, f.size, f.type].join('|');
            if (seen[key]) return;
            seen[key] = 1;
            out.push(named(f));
        }
        if (dt.files) for (var i = 0; i < dt.files.length; i++) push(dt.files[i]);
        if (!out.length && dt.items) {
            for (var j = 0; j < dt.items.length; j++) {
                if (dt.items[j].kind === 'file') push(dt.items[j].getAsFile());
            }
        }
        return out;
    }
    function intoInput(input, file) {
        if (!input || !file || typeof DataTransfer === 'undefined') return false;
        try {
            var dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            return true;
        } catch (e) { return false; }
    }
    /* Mobile "পেস্ট করুন" button: Async Clipboard read where the browser
       allows it (Android Chrome usually; iOS Safari often blocks image
       reads). Rejects with a Bangla message the caller can show. */
    function readClipboardFiles() {
        if (!navigator.clipboard || !navigator.clipboard.read) {
            return Promise.reject(new Error('এই ব্রাউজারে পেস্ট বাটন চলবে না — ছবি কপি করে Ctrl+V চাপুন, অথবা আপলোড বাটনে ফাইল বাছুন'));
        }
        return navigator.clipboard.read().then(function (items) {
            var jobs = [];
            (items || []).forEach(function (item) {
                (item.types || []).forEach(function (type) {
                    if (EXT[type]) {
                        jobs.push(item.getType(type).then(function (blob) {
                            return named(new File([blob], 'paste.' + EXT[type], { type: type }));
                        }).catch(function () { return null; }));
                    }
                });
            });
            return Promise.all(jobs).then(function (files) {
                files = files.filter(Boolean);
                if (!files.length) throw new Error('ক্লিপবোর্ডে কোনো ছবি/ফাইল নেই — আগে ছবি কপি করুন');
                return files;
            });
        }).catch(function (e) {
            if (e && /ক্লিপবোর্ডে|ব্রাউজারে/.test(e.message || '')) throw e;
            throw new Error('পেস্টের অনুমতি পাওয়া যায়নি — ছবি কপি করে Ctrl+V চাপুন, অথবা আপলোড বাটনে ফাইল বাছুন');
        });
    }
    window.BdPaste = { filesFromEvent: filesFromEvent, intoInput: intoInput, readClipboardFiles: readClipboardFiles, named: named };
})();
