# ASR Android app

The Android app is a **Capacitor 8 shell** around the platform (ADR-125). Its WebView loads `ASR_SERVER_URL`, so the
public site, the four panels (`/student`, `/teacher`, `/admin`, `/partner`), login and 2FA behave exactly as on the
responsive web. Native work is limited to push notifications, App Links, file upload/download, the offline screen,
the splash screen and the status bar. The web side (device registration from the session, `assetlinks.json`, FCM
channel, bridge script `public/js/asr-native.js`) is described in `docs/api.md` ("Web session devices and push").

| Item | Value |
|---|---|
| Project | `mobile/` (own `package.json` and `node_modules`; the root front-end build ignores it) |
| App id | `dz.univghardaia.asr` [TO CONFIRM] (`ASR_APP_ID`) |
| Name | «المسؤولية الاجتماعية» (Arabic, default), «ASR» (French, English) |
| Android | minSdk 26 (Android 8.0), compile/target SDK 36 (Capacitor 8 template) |
| User agent | `… ASRApp/<version> (push=0\|1)`: `push=1` only when `google-services.json` was present at build time (ADR-130) |

## 1. Layout

```
mobile/package.json           scripts: cap:sync, assets, build:debug, build:release
mobile/capacitor.config.ts    env-driven config (server URL, app id, user agent, plugins)
mobile/www/                   index.html (loading screen) and offline.html (errorPath)
mobile/resources/             icon/splash sources generated from public/images/brand/logo.png
mobile/scripts/               setup-android.sh, create-upload-key.sh, build.sh, generate-assets.php
mobile/android/               Capacitor Android project (committed; build outputs ignored)
mobile/dist/                  build outputs (ignored)
scripts/android-env.sh        puts JDK 21, the Android SDK and Node on PATH (no profile edits)
```

`MainActivity` adds one thing to Capacitor's `BridgeActivity`: a `DownloadListener`. The WebView ignores downloads,
so same-host downloads (private files behind signed/authenticated routes, CSV exports) are handed to Android's
`DownloadManager` with the session cookie and the app user agent; downloads from other hosts open in the system
browser. Back button (WebView history, then exit), external links (system browser) and `<input type="file">` (camera
and gallery through the system picker) are Capacitor defaults. No storage permission is requested.

## 2. Toolchain (user space, no sudo)

```bash
bash mobile/scripts/setup-android.sh   # once; idempotent
source scripts/android-env.sh          # each shell
```

`setup-android.sh` installs into `~/.local/share/asr-toolchain/android/`:

- `jdk/`: Eclipse Temurin 21 (pinned release, SHA-256 checked against the pinned value and the published `.sha256.txt`);
- `sdk/cmdline-tools/latest`: Android command-line tools (pinned zip, SHA-256 from developer.android.com/studio);
- `sdk/platform-tools`, `sdk/platforms/android-36`, `sdk/build-tools/35.0.0` (the Android Gradle Plugin default), licences accepted non-interactively;
- `keys/` (mode 700) for the upload key.

To upgrade a pinned download, change the file name and hash at the top of the script (take the hash from the
official page, never from a mirror). Node comes from the existing toolchain (`scripts/toolchain-env.sh`).

`npm install` runs **inside `mobile/` only**. Memory rule (WSL): never run Gradle while Pest or Larastan runs.

## 3. Build-time environment

| Variable | Default | Use |
|---|---|---|
| `ASR_SERVER_URL` | debug `http://10.0.2.2:8000`, release `https://asr.univ-ghardaia.dz` [TO CONFIRM] | `server.url`, offline retry target, App Links host. Cleartext is allowed only when the URL starts with `http:` |
| `ASR_APP_ID` | `dz.univghardaia.asr` | application id (Gradle `-PasrAppId`) |
| `ASR_VERSION_CODE` | `1` | Android `versionCode`; **increase it for every Play upload** |
| `ASR_KEYSTORE_PROPERTIES` | `~/.local/share/asr-toolchain/android/keys/asr-upload.properties` | release signing; the release signing config exists only when this file exists |

`versionName` is the `version` of `mobile/package.json`. The configuration is baked in at `cap sync` time
(`android/app/src/main/assets/capacitor.config.json`, ignored): always build through `scripts/build.sh`.

## 4. Debug build and emulator

```bash
php artisan serve --host=0.0.0.0 --port=8000     # on the dev machine
cd mobile && npm ci && bash scripts/build.sh debug
# -> mobile/dist/asr-1.0.0-debug.apk ; install with: adb install -r dist/asr-1.0.0-debug.apk
```

The emulator reaches the host at `10.0.2.2`. The debug build enables WebView remote debugging
(`chrome://inspect`). For a phone on the same network, set `ASR_SERVER_URL=http://<lan-ip>:8000` and make sure
`APP_URL` matches.

## 5. Release build

```bash
bash mobile/scripts/create-upload-key.sh         # once (refuses to overwrite)
ASR_VERSION_CODE=2 bash mobile/scripts/build.sh release
# -> mobile/dist/asr-<version>-release.apk (signed, apksigner verify) and asr-<version>-release.aab
```

`build.sh release` stops when the properties file is missing or when Gradle produced an unsigned APK, and prints the
signing certificate (`apksigner verify --print-certs`).

## 6. Keystore custody

- The upload key lives **outside the repository**: `~/.local/share/asr-toolchain/android/keys/asr-upload.jks` and
  `asr-upload.properties` (store/key password, alias `asr-upload`), both mode 600. PKCS12, RSA 4096, valid 10 000 days,
  DN `CN=ASR, O=Universite de Ghardaia, C=DZ` [TO CONFIRM].
- Back up **both files** offline, in **two separate places** (e.g. two encrypted USB drives kept by two named
  people). Never commit them, never send them by e-mail or chat; `.gitignore` blocks `*.jks`, `*.keystore`,
  `keystore.properties`.
- Enrol the app in **Play App Signing** at the first upload: Google keeps the app signing key and this key becomes
  the *upload key*. A lost upload key can then be reset through Play support. Without Play App Signing, losing it
  makes further updates of the app impossible.
- Print the fingerprint at any time:
  `keytool -list -v -keystore ~/.local/share/asr-toolchain/android/keys/asr-upload.jks -alias asr-upload`.

## 7. Push notifications (Firebase)

Without Firebase the app builds and runs; it advertises `push=0` and never asks for the notification permission.

1. Create a Firebase project; add an Android app with the package name `dz.univghardaia.asr`.
2. Download `google-services.json` into `mobile/android/app/` (ignored by Git; keep a copy with the keystore backups).
3. Rebuild: the Google services Gradle plugin is applied only when that file exists, and the user agent switches to
   `push=1`.
4. On the server: Firebase console → Project settings → Service accounts → generate a private key; store the JSON
   outside the web root (e.g. `storage/app/private/fcm.json`, not committed) and set `ASR_FCM_CREDENTIALS` (absolute
   path) and `ASR_FCM_PROJECT_ID`. Without them the FCM channel stays disabled and nothing is sent.
5. Push mirrors in-app notifications (ADR-128). Members control them through Android's notification settings. The
   FCM token is personal data: it is deleted on logout, password reset and account purge.

## 8. Android App Links

- The manifest declares an `autoVerify` intent filter for `https://<host of ASR_SERVER_URL>` (all paths).
- The server publishes `GET /.well-known/assetlinks.json` from `ASR_APP_ID` and `ASR_ANDROID_SHA256`.
- Set `ASR_ANDROID_SHA256` to a comma-separated list of upper-case colon-separated SHA-256 fingerprints: the **upload
  key** (from `create-upload-key.sh`) **and** the **Play app signing key** (Play Console → Test and release → App
  integrity). Both are needed: sideloaded APKs are signed with the upload key, Play installs with the Play key.
- Check after deployment: `adb shell pm get-app-links dz.univghardaia.asr` shows `verified` for the host.

## 9. Distribution

- **Direct APK** (ADR-129): Admin panel → *App releases* → new release, upload `asr-<version>-release.apk`, publish.
  The public `/app` page and `GET /app/download` serve the published release; no other download mechanism exists.
- **Google Play**: Play Console → create the app → *Testing → Internal testing* → upload `asr-<version>-release.aab`,
  accept Play App Signing, add testers, then promote to closed/production tracks. Every upload needs a higher
  `ASR_VERSION_CODE`.

## 10. Manual test checklist (each release, on a real device and the emulator)

- [ ] First launch: splash in brand colours, then the home page (Arabic, RTL); status bar teal.
- [ ] Login, then 2FA challenge; logout.
- [ ] Each panel opens and navigates: `/student`, `/teacher`, `/admin`, `/partner`.
- [ ] Upload from the **camera** and from the **gallery** (a community post image, a project attachment).
- [ ] Download a private file (signed/authenticated route) and a CSV export: notification "download complete", file opens.
- [ ] Certificate print page opens.
- [ ] Back button goes back through history, then leaves the app.
- [ ] An external link opens in the system browser.
- [ ] Airplane mode: offline screen in the device language; *Retry* reloads once online.
- [ ] Push (`push=1` builds): permission asked once; a notification arrives in the background; tapping it opens the
      linked page.
- [ ] App Link: a platform link tapped in another app (mail, chat) opens in the app.
- [ ] Rotation and dark mode (dark splash).

## 11. Known limitations

- No native screens, no offline content: the app needs the network (offline screen only).
- Push is shown by Android only when the app is in the background (no foreground display, ADR-128 scope).
- Downloads on Android 8-9 go to the app's own *Downloads* folder (no storage permission); Android 10+ uses the
  public *Downloads* folder.
- iOS is out of scope.
- `[TO CONFIRM]`: production host, app id, keystore DN, Firebase project, Play account owner.
