# Keep the JavaScript bridge; R8 must not rename methods annotated as @JavascriptInterface.
-keepclassmembers class app.repdoc.MainActivity$AndroidBridge {
    @android.webkit.JavascriptInterface <methods>;
}
