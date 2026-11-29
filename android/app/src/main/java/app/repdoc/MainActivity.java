package app.repdoc;

import android.Manifest;
import android.annotation.SuppressLint;
import android.app.AlertDialog;
import android.app.DownloadManager;
import android.content.ActivityNotFoundException;
import android.content.ContentValues;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.media.MediaScannerConnection;
import android.net.ConnectivityManager;
import android.net.NetworkCapabilities;
import android.net.Uri;
import android.net.http.SslError;
import android.os.Build;
import android.os.Bundle;
import android.os.Environment;
import android.os.Message;
import android.print.PrintAttributes;
import android.print.PrintManager;
import android.provider.MediaStore;
import android.util.Base64;
import android.util.Log;
import android.view.View;
import android.view.ViewGroup;
import android.view.Window;
import android.webkit.ConsoleMessage;
import android.webkit.CookieManager;
import android.webkit.JavascriptInterface;
import android.webkit.JsPromptResult;
import android.webkit.JsResult;
import android.webkit.MimeTypeMap;
import android.webkit.PermissionRequest;
import android.webkit.SslErrorHandler;
import android.webkit.URLUtil;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.EditText;
import android.widget.FrameLayout;
import android.widget.ProgressBar;
import android.widget.Toast;

import androidx.activity.OnBackPressedCallback;
import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.core.view.WindowInsetsControllerCompat;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;
import androidx.webkit.WebViewCompat;
import androidx.webkit.WebViewFeature;

import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.Collections;
import java.util.Locale;

public class MainActivity extends AppCompatActivity {

    private static final String TAG = "RepdocApp";
    private static final String HOME_URL = "https://repdoc.xyz/";
    private static final String OFFLINE_URL = "file:///android_asset/offline.html";
    private static final String JS_BRIDGE_NAME = "RepdocAndroid";
    private static final String APP_UA_SUFFIX = " RepdocAndroid/1.1";
    private static final int REQ_FILE_CHOOSER = 1001;
    private static final int REQ_STORAGE_PERMISSION = 1002;
    private static final int REQ_STORAGE_DOWNLOAD = 1003;
    private static final int NET_ERR_ABORTED = -3;

    private WebView webView;
    private SwipeRefreshLayout refreshLayout;
    private ProgressBar progressBar;
    private FrameLayout fullscreenRoot;
    private View customView;
    private WebChromeClient.CustomViewCallback customViewCallback;
    private ValueCallback<Uri[]> filePathCallback;
    private boolean documentStartBridge;
    private boolean showingOffline;
    private long lastBackPress;
    private byte[] pendingBlobData;
    private String pendingBlobMime;
    private String pendingBlobName;
    private String pendingDownloadUrl;
    private String pendingDownloadUserAgent;
    private String pendingDownloadDisposition;
    private String pendingDownloadMime;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        configureWindow();
        setContentView(R.layout.activity_main);

        webView = findViewById(R.id.webview);
        refreshLayout = findViewById(R.id.refresh);
        progressBar = findViewById(R.id.progress);
        fullscreenRoot = findViewById(android.R.id.content);

        View root = findViewById(R.id.root);
        ViewCompat.setOnApplyWindowInsetsListener(root, (view, windowInsets) -> {
            Insets insets = windowInsets.getInsets(
                    WindowInsetsCompat.Type.systemBars()
                            | WindowInsetsCompat.Type.displayCutout()
                            | WindowInsetsCompat.Type.ime());
            view.setPadding(insets.left, insets.top, insets.right, insets.bottom);
            return WindowInsetsCompat.CONSUMED;
        });
        ViewCompat.requestApplyInsets(root);

        refreshLayout.setColorSchemeColors(ContextCompat.getColor(this, R.color.brand));
        refreshLayout.setOnRefreshListener(() -> {
            if (showingOffline) {
                refreshLayout.setRefreshing(false);
                if (isOnline()) {
                    loadHome();
                } else {
                    toast(getString(R.string.no_internet));
                }
            } else {
                webView.reload();
            }
        });

        configureWebView();
        setupBackHandling();

        if (savedInstanceState != null && webView.restoreState(savedInstanceState) != null) {
            return;
        }
        if (isOnline()) {
            loadHome();
        } else {
            showOffline();
        }
    }

    private void configureWindow() {
        Window window = getWindow();
        WindowCompat.setDecorFitsSystemWindows(window, false);
        window.setStatusBarColor(Color.TRANSPARENT);
        WindowInsetsControllerCompat controller =
                WindowCompat.getInsetsController(window, window.getDecorView());
        controller.setAppearanceLightStatusBars(true);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O_MR1) {
            window.setNavigationBarColor(Color.TRANSPARENT);
            controller.setAppearanceLightNavigationBars(true);
        } else {
            window.setNavigationBarColor(ContextCompat.getColor(this, R.color.ink));
        }
    }

    @SuppressLint({"SetJavaScriptEnabled", "AddJavascriptInterface"})
    private void configureWebView() {
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setLoadWithOverviewMode(true);
        settings.setUseWideViewPort(true);
        settings.setSupportMultipleWindows(true);
        settings.setSupportZoom(false);
        settings.setBuiltInZoomControls(false);
        settings.setDisplayZoomControls(false);
        settings.setMediaPlaybackRequiresUserGesture(true);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        settings.setCacheMode(WebSettings.LOAD_DEFAULT);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(true);
        settings.setGeolocationEnabled(false);
        settings.setUserAgentString(settings.getUserAgentString() + APP_UA_SUFFIX);

        CookieManager.getInstance().setAcceptCookie(true);

        webView.setBackgroundColor(ContextCompat.getColor(this, R.color.surface));
        webView.setOverScrollMode(View.OVER_SCROLL_NEVER);
        webView.addJavascriptInterface(new AndroidBridge(), JS_BRIDGE_NAME);
        webView.setWebViewClient(new AppWebViewClient());
        webView.setWebChromeClient(new AppChromeClient());
        webView.setDownloadListener(this::handleDownload);

        if (BuildConfig.DEBUG) {
            WebView.setWebContentsDebuggingEnabled(true);
        }

        if (WebViewFeature.isFeatureSupported(WebViewFeature.DOCUMENT_START_SCRIPT)) {
            WebViewCompat.addDocumentStartJavaScript(
                    webView, readAsset("bridge.js"), Collections.singleton("*"));
            documentStartBridge = true;
        }
    }

    private void loadHome() {
        if (webView == null) return;
        showingOffline = false;
        webView.loadUrl(HOME_URL);
    }

    private void printWebView() {
        if (webView == null) return;
        PrintManager manager = (PrintManager) getSystemService(Context.PRINT_SERVICE);
        if (manager == null) {
            toast(getString(R.string.print_failed));
            return;
        }
        String title = webView.getTitle();
        String jobName = (title == null || title.trim().isEmpty()
                ? getString(R.string.app_name) : title.trim()) + " — Repdoc";
        manager.print(jobName, webView.createPrintDocumentAdapter(jobName),
                new PrintAttributes.Builder().build());
    }

    private void showOffline() {
        if (showingOffline) return;
        showingOffline = true;
        refreshLayout.setRefreshing(false);
        progressBar.setVisibility(View.GONE);
        webView.loadUrl(OFFLINE_URL);
    }

    private void setupBackHandling() {
        getOnBackPressedDispatcher().addCallback(this, new OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                if (customView != null) {
                    hideFullscreen();
                    return;
                }
                if (webView != null && webView.canGoBack()) {
                    webView.goBack();
                    return;
                }
                long now = System.currentTimeMillis();
                if (now - lastBackPress <= 2000) {
                    finish();
                } else {
                    lastBackPress = now;
                    toast(getString(R.string.back_exit));
                }
            }
        });
    }

    private boolean handleUri(Uri uri) {
        if (uri == null) return true;
        String scheme = uri.getScheme() == null ? "" : uri.getScheme().toLowerCase(Locale.ROOT);
        if (scheme.equals("http") || scheme.equals("https")) {
            if (isInternalHost(uri.getHost())) return false;
            openExternal(uri);
            return true;
        }
        if (scheme.equals("about")) return false;
        if (scheme.equals("mailto") || scheme.equals("tel") || scheme.equals("sms")
                || scheme.equals("intent") || scheme.equals("market") || scheme.equals("whatsapp")) {
            openExternal(uri);
        }
        return true;
    }

    private boolean isInternalHost(String host) {
        if (host == null) return false;
        String value = host.toLowerCase(Locale.ROOT);
        return value.equals("repdoc.xyz")
                || value.equals("www.repdoc.xyz")
                || value.equals("tools.repdoc.xyz")
                || value.equals("repdoc.freedev.app");
    }

    private void openSmart(Uri uri) {
        if (uri == null) return;
        String scheme = uri.getScheme() == null ? "" : uri.getScheme().toLowerCase(Locale.ROOT);
        if ((scheme.equals("http") || scheme.equals("https")) && isInternalHost(uri.getHost())) {
            webView.loadUrl(uri.toString());
        } else {
            openExternal(uri);
        }
    }

    private void openExternal(Uri uri) {
        try {
            Intent intent;
            if ("intent".equalsIgnoreCase(uri.getScheme())) {
                intent = Intent.parseUri(uri.toString(), Intent.URI_INTENT_SCHEME);
            } else {
                intent = new Intent(Intent.ACTION_VIEW, uri);
            }
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
            startActivity(intent);
        } catch (Exception e) {
            Log.w(TAG, "cannot open link", e);
            toast(getString(R.string.link_failed));
        }
    }

    private void handleDownload(String url, String userAgent, String contentDisposition,
                                String mimeType, long contentLength) {
        if (url == null) return;
        if (url.startsWith("blob:")) return;
        if (url.startsWith("data:")) {
            saveDataUri(url, mimeType);
            return;
        }
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q
                && ContextCompat.checkSelfPermission(this,
                Manifest.permission.WRITE_EXTERNAL_STORAGE)
                != PackageManager.PERMISSION_GRANTED) {
            pendingDownloadUrl = url;
            pendingDownloadUserAgent = userAgent;
            pendingDownloadDisposition = contentDisposition;
            pendingDownloadMime = mimeType;
            requestPermissions(
                    new String[]{Manifest.permission.WRITE_EXTERNAL_STORAGE},
                    REQ_STORAGE_DOWNLOAD);
            return;
        }
        try {
            String mime = mimeType == null || mimeType.isEmpty()
                    ? "application/octet-stream" : mimeType;
            String fileName = URLUtil.guessFileName(url, contentDisposition, mime);
            if (fileName == null || fileName.trim().isEmpty()) {
                fileName = "repdoc-download";
            }

            DownloadManager.Request request = new DownloadManager.Request(Uri.parse(url));
            String cookie = CookieManager.getInstance().getCookie(url);
            if (cookie != null) request.addRequestHeader("Cookie", cookie);
            if (userAgent != null) request.addRequestHeader("User-Agent", userAgent);
            String referer = webView.getUrl();
            if (referer != null) request.addRequestHeader("Referer", referer);

            request.setMimeType(mime);
            request.setTitle(fileName);
            request.setDescription(getString(R.string.app_name));
            request.setNotificationVisibility(
                    DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
            request.setDestinationInExternalPublicDir(
                    Environment.DIRECTORY_DOWNLOADS, "Repdoc/" + fileName);

            DownloadManager manager =
                    (DownloadManager) getSystemService(Context.DOWNLOAD_SERVICE);
            if (manager == null) throw new IOException("DownloadManager unavailable");
            manager.enqueue(request);
            toast(getString(R.string.download_started));
        } catch (Exception e) {
            Log.w(TAG, "download failed", e);
            toast(getString(R.string.download_failed));
        }
    }

    private void saveDataUri(String url, String fallbackMime) {
        try {
            int comma = url.indexOf(',');
            if (comma < 0) throw new IllegalArgumentException("Malformed data URI");
            String header = url.substring(5, comma);
            String payload = url.substring(comma + 1);
            boolean base64 = header.contains(";base64");
            String mime = header.split(";")[0];
            if (mime.isEmpty()) {
                mime = fallbackMime == null || fallbackMime.isEmpty()
                        ? "application/octet-stream" : fallbackMime;
            }
            byte[] data = base64
                    ? Base64.decode(payload, Base64.DEFAULT)
                    : Uri.decode(payload).getBytes(StandardCharsets.UTF_8);
            String extension = MimeTypeMap.getSingleton().getExtensionFromMimeType(mime);
            String name = "repdoc-download" + (extension == null ? "" : "." + extension);
            saveBlobBytes(data, mime, name);
        } catch (Exception e) {
            Log.w(TAG, "data uri save failed", e);
            toast(getString(R.string.download_failed));
        }
    }

    private void saveBlob(String base64, String mime, String filename) {
        if (base64 == null || base64.isEmpty()) {
            runOnUiThread(() -> toast(getString(R.string.download_failed)));
            return;
        }
        final byte[] data;
        try {
            data = Base64.decode(base64, Base64.DEFAULT);
        } catch (IllegalArgumentException e) {
            runOnUiThread(() -> toast(getString(R.string.download_failed)));
            return;
        }
        saveBlobBytes(data, mime, filename);
    }

    private void saveBlobBytes(byte[] data, String mime, String filename) {
        final String safeMime = mime == null || mime.isEmpty()
                ? "application/octet-stream" : mime;
        final String safeName = sanitizeFilename(filename);

        runOnUiThread(() -> {
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q
                    && ContextCompat.checkSelfPermission(MainActivity.this,
                    Manifest.permission.WRITE_EXTERNAL_STORAGE)
                    != PackageManager.PERMISSION_GRANTED) {
                pendingBlobData = data;
                pendingBlobMime = safeMime;
                pendingBlobName = safeName;
                requestPermissions(
                        new String[]{Manifest.permission.WRITE_EXTERNAL_STORAGE},
                        REQ_STORAGE_PERMISSION);
                return;
            }
            persistBlob(data, safeMime, safeName);
        });
    }

    private void persistBlob(byte[] data, String mime, String name) {
        try {
            persistDownload(data, mime, name);
            toast(getString(R.string.download_saved, "Downloads/Repdoc/" + name));
        } catch (Exception e) {
            Log.w(TAG, "blob save failed", e);
            toast(getString(R.string.download_failed));
        }
    }

    private void persistDownload(byte[] data, String mime, String name) throws IOException {
        String safeMime = mime == null || mime.isEmpty()
                ? "application/octet-stream" : mime;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            ContentValues values = new ContentValues();
            values.put(MediaStore.MediaColumns.DISPLAY_NAME, name);
            values.put(MediaStore.MediaColumns.MIME_TYPE, safeMime);
            values.put(MediaStore.MediaColumns.RELATIVE_PATH,
                    Environment.DIRECTORY_DOWNLOADS + "/Repdoc");
            values.put(MediaStore.MediaColumns.IS_PENDING, 1);
            Uri uri = getContentResolver()
                    .insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values);
            if (uri == null) throw new IOException("MediaStore insert failed");
            boolean written = false;
            try (OutputStream out = getContentResolver().openOutputStream(uri)) {
                if (out == null) throw new IOException("MediaStore stream failed");
                out.write(data);
                written = true;
            } finally {
                if (!written) getContentResolver().delete(uri, null, null);
            }
            ContentValues done = new ContentValues();
            done.put(MediaStore.MediaColumns.IS_PENDING, 0);
            getContentResolver().update(uri, done, null, null);
        } else {
            File dir = new File(Environment.getExternalStoragePublicDirectory(
                    Environment.DIRECTORY_DOWNLOADS), "Repdoc");
            if (!dir.exists() && !dir.mkdirs()) {
                throw new IOException("Cannot create downloads directory");
            }
            File file = uniqueFile(dir, name);
            try (FileOutputStream out = new FileOutputStream(file)) {
                out.write(data);
            }
            MediaScannerConnection.scanFile(
                    this, new String[]{file.getAbsolutePath()},
                    new String[]{safeMime}, null);
        }
    }

    private String sanitizeFilename(String name) {
        String value = name == null ? "" : name.trim();
        if (value.isEmpty()) value = "repdoc-download";
        value = value.replaceAll("[\\\\/:*?\"<>|\\r\\n]+", "_");
        if (value.length() > 120) {
            int dot = value.lastIndexOf('.');
            String ext = dot > 0 && value.length() - dot <= 10 ? value.substring(dot) : "";
            value = value.substring(0, 120 - ext.length()) + ext;
        }
        return value;
    }

    private File uniqueFile(File dir, String name) {
        File candidate = new File(dir, name);
        if (!candidate.exists()) return candidate;
        int dot = name.lastIndexOf('.');
        String base = dot > 0 ? name.substring(0, dot) : name;
        String ext = dot > 0 ? name.substring(dot) : "";
        for (int i = 1; i < 1000; i++) {
            candidate = new File(dir, base + " (" + i + ")" + ext);
            if (!candidate.exists()) return candidate;
        }
        return new File(dir, base + "-" + System.currentTimeMillis() + ext);
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions,
                                           @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        boolean granted = grantResults.length > 0
                && grantResults[0] == PackageManager.PERMISSION_GRANTED;

        if (requestCode == REQ_STORAGE_PERMISSION) {
            if (granted && pendingBlobData != null) {
                byte[] data = pendingBlobData;
                String mime = pendingBlobMime;
                String name = pendingBlobName;
                pendingBlobData = null;
                pendingBlobMime = null;
                pendingBlobName = null;
                persistBlob(data, mime, name);
            } else {
                pendingBlobData = null;
                pendingBlobMime = null;
                pendingBlobName = null;
                toast(getString(R.string.storage_permission_needed));
            }
            return;
        }

        if (requestCode == REQ_STORAGE_DOWNLOAD) {
            if (granted && pendingDownloadUrl != null) {
                String url = pendingDownloadUrl;
                String agent = pendingDownloadUserAgent;
                String disposition = pendingDownloadDisposition;
                String mime = pendingDownloadMime;
                pendingDownloadUrl = null;
                pendingDownloadUserAgent = null;
                pendingDownloadDisposition = null;
                pendingDownloadMime = null;
                handleDownload(url, agent, disposition, mime, -1);
            } else {
                pendingDownloadUrl = null;
                pendingDownloadUserAgent = null;
                pendingDownloadDisposition = null;
                pendingDownloadMime = null;
                toast(getString(R.string.storage_permission_needed));
            }
        }
    }

    private void launchFileChooser(ValueCallback<Uri[]> callback,
                                   WebChromeClient.FileChooserParams params) {
        if (filePathCallback != null) {
            filePathCallback.onReceiveValue(null);
        }
        filePathCallback = callback;

        Intent intent = new Intent(Intent.ACTION_GET_CONTENT);
        intent.addCategory(Intent.CATEGORY_OPENABLE);
        intent.setType("*/*");

        ArrayList<String> mimes = new ArrayList<>();
        if (params != null) {
            String[] accepts = params.getAcceptTypes();
            if (accepts != null) {
                for (String accept : accepts) addMimes(accept, mimes);
            }
        }
        if (mimes.size() == 1) {
            intent.setType(mimes.get(0));
        } else if (mimes.size() > 1) {
            intent.putExtra(Intent.EXTRA_MIME_TYPES, mimes.toArray(new String[0]));
        }
        if (params != null
                && params.getMode() == WebChromeClient.FileChooserParams.MODE_OPEN_MULTIPLE) {
            intent.putExtra(Intent.EXTRA_ALLOW_MULTIPLE, true);
        }

        try {
            startActivityForResult(Intent.createChooser(intent, getString(R.string.choose_file)),
                    REQ_FILE_CHOOSER);
        } catch (ActivityNotFoundException e) {
            filePathCallback = null;
            toast(getString(R.string.file_picker_failed));
        }
    }

    private void addMimes(String accept, ArrayList<String> out) {
        if (accept == null) return;
        for (String raw : accept.split(",")) {
            String value = raw.trim();
            if (value.isEmpty()) continue;
            if (value.contains("/")) {
                if (!out.contains(value)) out.add(value);
                continue;
            }
            String extension = value.startsWith(".") ? value.substring(1) : value;
            String mime = MimeTypeMap.getSingleton()
                    .getMimeTypeFromExtension(extension.toLowerCase(Locale.ROOT));
            if (mime != null && !out.contains(mime)) out.add(mime);
        }
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, @Nullable Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode != REQ_FILE_CHOOSER) return;
        if (filePathCallback == null) return;

        Uri[] result = null;
        if (resultCode == RESULT_OK && data != null) {
            if (data.getClipData() != null) {
                int count = data.getClipData().getItemCount();
                result = new Uri[count];
                for (int i = 0; i < count; i++) {
                    result[i] = data.getClipData().getItemAt(i).getUri();
                }
            } else if (data.getData() != null) {
                result = new Uri[]{data.getData()};
            }
        }
        filePathCallback.onReceiveValue(result);
        filePathCallback = null;
    }

    private void showFullscreen(View view, WebChromeClient.CustomViewCallback callback) {
        if (customView != null) {
            callback.onCustomViewHidden();
            return;
        }
        customView = view;
        customViewCallback = callback;
        fullscreenRoot.addView(view, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        webView.setVisibility(View.GONE);
        refreshLayout.setVisibility(View.GONE);
        progressBar.setVisibility(View.GONE);

        WindowInsetsControllerCompat controller =
                WindowCompat.getInsetsController(getWindow(), getWindow().getDecorView());
        controller.hide(WindowInsetsCompat.Type.systemBars());
        controller.setSystemBarsBehavior(
                WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
    }

    private void hideFullscreen() {
        if (customView == null) return;
        fullscreenRoot.removeView(customView);
        customView = null;
        if (customViewCallback != null) {
            customViewCallback.onCustomViewHidden();
            customViewCallback = null;
        }
        webView.setVisibility(View.VISIBLE);
        refreshLayout.setVisibility(View.VISIBLE);

        WindowInsetsControllerCompat controller =
                WindowCompat.getInsetsController(getWindow(), getWindow().getDecorView());
        controller.show(WindowInsetsCompat.Type.systemBars());
    }

    private boolean isOnline() {
        ConnectivityManager manager =
                (ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
        if (manager == null) return true;
        NetworkCapabilities capabilities =
                manager.getNetworkCapabilities(manager.getActiveNetwork());
        return capabilities != null
                && capabilities.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET);
    }

    private String readAsset(String name) {
        try (InputStream in = getAssets().open(name);
             ByteArrayOutputStream out = new ByteArrayOutputStream()) {
            byte[] buffer = new byte[8192];
            int read;
            while ((read = in.read(buffer)) != -1) out.write(buffer, 0, read);
            return new String(out.toByteArray(), StandardCharsets.UTF_8);
        } catch (IOException e) {
            Log.w(TAG, "cannot read asset " + name, e);
            return "";
        }
    }

    private void toast(String message) {
        Toast.makeText(this, message, Toast.LENGTH_SHORT).show();
    }

    @Override
    protected void onSaveInstanceState(@NonNull Bundle outState) {
        super.onSaveInstanceState(outState);
        if (webView != null) webView.saveState(outState);
    }

    @Override
    protected void onPause() {
        if (webView != null) webView.onPause();
        super.onPause();
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (webView != null) webView.onResume();
    }

    @Override
    protected void onDestroy() {
        if (webView != null) {
            webView.removeJavascriptInterface(JS_BRIDGE_NAME);
            webView.destroy();
            webView = null;
        }
        super.onDestroy();
    }

    public class AndroidBridge {

        @JavascriptInterface
        public void saveBlob(String base64, String mime, String filename) {
            MainActivity.this.saveBlob(base64, mime, filename);
        }

        @JavascriptInterface
        public void printPage() {
            runOnUiThread(MainActivity.this::printWebView);
        }

        @JavascriptInterface
        public void retry() {
            runOnUiThread(() -> {
                if (isOnline()) {
                    loadHome();
                } else {
                    toast(getString(R.string.no_internet));
                }
            });
        }
    }

    private class AppWebViewClient extends WebViewClient {

        @Override
        public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
            return handleUri(request.getUrl());
        }

        @Override
        public void onPageStarted(WebView view, String url, Bitmap favicon) {
            showingOffline = url != null && url.startsWith(OFFLINE_URL);
            progressBar.setVisibility(View.VISIBLE);
            progressBar.setProgress(0);
        }

        @Override
        public void onPageFinished(WebView view, String url) {
            progressBar.setVisibility(View.GONE);
            refreshLayout.setRefreshing(false);
            if (!documentStartBridge) {
                view.evaluateJavascript(readAsset("bridge.js"), null);
            }
        }

        @Override
        public void onReceivedError(WebView view, WebResourceRequest request,
                                    WebResourceError error) {
            if (!request.isForMainFrame()) return;
            if (error.getErrorCode() == NET_ERR_ABORTED) return;
            if (showingOffline) return;
            showOffline();
        }

        @Override
        public void onReceivedSslError(WebView view, SslErrorHandler handler, SslError error) {
            handler.cancel();
            toast(getString(R.string.secure_connection_failed));
        }
    }

    private class AppChromeClient extends WebChromeClient {

        @Override
        public void onProgressChanged(WebView view, int newProgress) {
            if (newProgress >= 100) {
                progressBar.setVisibility(View.GONE);
            } else {
                progressBar.setVisibility(View.VISIBLE);
                progressBar.setProgress(newProgress);
            }
        }

        @Override
        public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback,
                                         FileChooserParams params) {
            launchFileChooser(callback, params);
            return true;
        }

        @Override
        public boolean onCreateWindow(WebView view, boolean isDialog, boolean isUserGesture,
                                      Message resultMsg) {
            WebView.HitTestResult hit = view.getHitTestResult();
            String data = hit != null ? hit.getExtra() : null;
            if (data != null) {
                try {
                    openSmart(Uri.parse(data));
                    return true;
                } catch (Exception ignored) {
                    // Fall through to the popup transport when the hit URL is unusable.
                }
            }
            if (resultMsg == null) return false;

            WebView popup = new WebView(MainActivity.this);
            popup.getSettings().setJavaScriptEnabled(true);
            popup.setWebViewClient(new WebViewClient() {
                @Override
                public boolean shouldOverrideUrlLoading(WebView popupView,
                                                        WebResourceRequest request) {
                    openSmart(request.getUrl());
                    popupView.destroy();
                    return true;
                }
            });
            WebView.WebViewTransport transport = (WebView.WebViewTransport) resultMsg.obj;
            transport.setWebView(popup);
            resultMsg.sendToTarget();
            return true;
        }

        @Override
        public boolean onJsAlert(WebView view, String url, String message, JsResult result) {
            new AlertDialog.Builder(MainActivity.this)
                    .setMessage(message)
                    .setPositiveButton(android.R.string.ok, (dialog, which) -> result.confirm())
                    .setOnCancelListener(dialog -> result.cancel())
                    .show();
            return true;
        }

        @Override
        public boolean onJsConfirm(WebView view, String url, String message, JsResult result) {
            new AlertDialog.Builder(MainActivity.this)
                    .setMessage(message)
                    .setPositiveButton(android.R.string.ok, (dialog, which) -> result.confirm())
                    .setNegativeButton(android.R.string.cancel, (dialog, which) -> result.cancel())
                    .setOnCancelListener(dialog -> result.cancel())
                    .show();
            return true;
        }

        @Override
        public boolean onJsPrompt(WebView view, String url, String message,
                                  String defaultValue, JsPromptResult result) {
            EditText input = new EditText(MainActivity.this);
            input.setText(defaultValue == null ? "" : defaultValue);
            input.setSelection(input.getText().length());
            int pad = (int) (20 * getResources().getDisplayMetrics().density);
            FrameLayout wrapper = new FrameLayout(MainActivity.this);
            wrapper.setPadding(pad, pad / 2, pad, 0);
            wrapper.addView(input, new FrameLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT,
                    ViewGroup.LayoutParams.WRAP_CONTENT));

            new AlertDialog.Builder(MainActivity.this)
                    .setMessage(message)
                    .setView(wrapper)
                    .setPositiveButton(android.R.string.ok,
                            (dialog, which) -> result.confirm(input.getText().toString()))
                    .setNegativeButton(android.R.string.cancel,
                            (dialog, which) -> result.cancel())
                    .setOnCancelListener(dialog -> result.cancel())
                    .show();
            return true;
        }

        @Override
        public void onPermissionRequest(PermissionRequest request) {
            request.deny();
        }

        @Override
        public boolean onConsoleMessage(ConsoleMessage consoleMessage) {
            Log.d(TAG, consoleMessage.message() + " @ " + consoleMessage.sourceId()
                    + ":" + consoleMessage.lineNumber());
            return true;
        }

        @Override
        public void onShowCustomView(View view, CustomViewCallback callback) {
            showFullscreen(view, callback);
        }

        @Override
        public void onHideCustomView() {
            hideFullscreen();
        }
    }
}
