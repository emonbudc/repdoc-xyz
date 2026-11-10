# Repdoc Android app

WebView wrapper for **https://repdoc.rf.gd** — the site runs unchanged; the app adds native
downloads, file uploads, external-link handling and an offline screen.

- Package: `app.repdoc`
- Min Android: 7.0 (API 24) · Target: Android 15 (API 35)
- Version: `1.0.0` (`android/app/build.gradle.kts`)
- Build: GitHub Actions → **Build Android APK** (`.github/workflows/android.yml`)

## Build the APK with GitHub Actions

1. Push the `android/` folder (or run the workflow manually).
2. Open **Actions → Build Android APK → Run workflow** (or push to `main` with changes in `android/`).
3. Wait for the green check, open the run, and download the **repdoc-android-debug** artifact.
4. Unzip it — the APK is `Repdoc-1.0.0-debug.apk`.

Push a tag named `android-v1.0.0` to also attach the APK to a GitHub Release:

```bash
git tag android-v1.0.0
git push origin android-v1.0.0
```

## Install on a phone

1. Copy the APK to the device (or download the release asset directly).
2. Open it and allow **Install unknown apps** for the browser/file manager when prompted.
3. Install → open **Repdoc**. Debug-signed APKs install fine; Play Protect may show a scan notice.

## Local build (optional)

Requirements: JDK 21, Android SDK with platform 35 and build-tools 35.0.0.

```bash
cd android
export ANDROID_HOME=/path/to/Android/Sdk
./gradlew assembleDebug
```

Output: `android/app/build/outputs/apk/debug/app-debug.apk`.

## Release signing (optional)

For a distributable release build, create a keystore and sign the APK:

```bash
keytool -genkeypair -v -keystore repdoc-release.jks -alias repdoc \
  -keyalg RSA -keysize 2048 -validity 10000
cd android
./gradlew assembleRelease
$ANDROID_HOME/build-tools/35.0.0/apksigner sign \
  --ks ../repdoc-release.jks \
  --out Repdoc-1.0.0-release.apk \
  app/build/outputs/apk/release/app-release-unsigned.apk
```

Keep the keystore and passwords out of Git (`.gitignore` already blocks `*.jks`/`*.keystore`).
Use the same key for every update to allow in-place upgrades.

## What the app handles

| Site feature | App behaviour |
| --- | --- |
| Site pages | Loaded inside the WebView (cookies/localStorage persist) |
| PDF export (client-side jsPDF blob) | Captured by `assets/bridge.js`, saved via MediaStore to `Downloads/Repdoc` |
| Server file downloads (docx/pdf/zip) | Native `DownloadManager`, saved to `Downloads/Repdoc`, notification on finish |
| `<input type="file">` uploads | Android file picker (multi-select supported) |
| External links (Facebook, Telegram, GitHub, X, YouTube) | Opened in the external app/browser |
| `target="_blank"` / `window.open` | Opened in-app when internal, externally otherwise |
| JS `alert`/`confirm`/`prompt` | Native dialogs |
| Video fullscreen | Native fullscreen container |
| No connection | Branded offline screen with retry |

## File map

```
android/
├── app/src/main/AndroidManifest.xml
├── app/src/main/java/app/repdoc/MainActivity.java   # WebView logic + JS bridge
├── app/src/main/assets/bridge.js                    # blob → native download bridge
├── app/src/main/assets/offline.html                 # offline screen
├── app/src/main/res/                                # theme, layout, generated icons
├── app/build.gradle.kts
└── gradlew / gradle/wrapper/
```

To change the target domain, edit `HOME_URL`, `isInternalHost()` and the deep-link data in
`AndroidManifest.xml`. If the domain changes, update all three.

## Notes

- No Digital Asset Links are required (this is a WebView wrapper, not a Trusted Web Activity).
- The JavaScript bridge only exposes `saveBlob(String base64, String mime, String filename)` and
  `retry()`; it is only attached to this WebView instance.
- App updates: bump `versionCode`/`versionName` in `android/app/build.gradle.kts`, then rebuild.
- The `android/` folder is excluded from the InfinityFree FTP deploy.
