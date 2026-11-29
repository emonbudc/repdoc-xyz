(function () {
    if (window.__repdocAndroidDownloadBridge) return;
    window.__repdocAndroidDownloadBridge = true;
    if (!window.RepdocAndroid || !window.RepdocAndroid.saveBlob) return;

    if (window.RepdocAndroid.printPage) {
        window.print = function () {
            window.RepdocAndroid.printPage();
        };
    }

    var blobs = Object.create(null);
    var createObjectURL = URL.createObjectURL;
    var revokeObjectURL = URL.revokeObjectURL;

    URL.createObjectURL = function (value) {
        var url = createObjectURL.call(URL, value);
        try {
            if (value instanceof Blob) blobs[url] = value;
        } catch (e) {}
        return url;
    };

    URL.revokeObjectURL = function (url) {
        try {
            delete blobs[url];
        } catch (e) {}
        return revokeObjectURL.call(URL, url);
    };

    document.addEventListener('click', function (event) {
        var anchor = event.target && event.target.closest
            ? event.target.closest('a[download]')
            : null;
        if (!anchor) return;

        var href = anchor.href || '';
        if (href.indexOf('blob:') !== 0) return;

        var blob = blobs[href];
        if (!blob) return;

        event.preventDefault();
        event.stopPropagation();

        var name = anchor.getAttribute('download') || 'repdoc-download';
        var reader = new FileReader();
        reader.onloadend = function () {
            try {
                var result = String(reader.result || '');
                var comma = result.indexOf(',');
                if (comma < 0) return;
                window.RepdocAndroid.saveBlob(
                    result.slice(comma + 1),
                    blob.type || 'application/octet-stream',
                    name
                );
            } catch (err) {}
        };
        reader.readAsDataURL(blob);
    }, true);
})();
