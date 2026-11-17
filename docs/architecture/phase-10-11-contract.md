# Phases 10-11 contract — Android app (Capacitor shell) and help centre

Binding for every track. Essentials only (`docs/ROADMAP.md` rows 10 and 11, owner decision 2026-11-17). Base commit
`494e254` (Phases 1-9, ~5192 tests green). Conventions: `CLAUDE.md`, `docs/architecture/phase-4-contract.md` and
`phase-9-contract.md`. ADRs are numbered from **ADR-125** (last is ADR-124). Spec of meaning: `docs/spec/master-prompt-2.md`
§5-§6, `docs/api.md`. Anything not listed here is out of scope; when in doubt, choose the smaller option and log it.

---

## 0. Scope

### 0.1 In scope
**Phase 10: Android app**
1. A **Capacitor** Android project in `mobile/` (its own `package.json`/`node_modules`; the root `package.json` is not
   touched). Use the current stable Capacitor major (`npm view @capacitor/core version` inside `mobile/`; expected 8.x;
   it must support Node 26 and JDK 21). The app is a **shell**: `server.url` points at the platform, so every module
   (public site, `/student`, `/teacher`, `/admin`, `/partner`, login, 2FA) works as on the responsive web.
2. Build-time server URL: `ASR_SERVER_URL` (default `https://asr.univ-ghardaia.dz` [TO CONFIRM]); the dev variant uses
   `http://10.0.2.2:8000` (cleartext allowed only when the URL is `http:`). App id `dz.univghardaia.asr` [TO CONFIRM].
3. Native: push notifications (`@capacitor/push-notifications`), Android App Links for the production host,
   file upload from the WebView (camera + gallery), hardware back button, external links in the system browser,
   bundled offline screen with retry, splash screen and status bar in brand colours, launcher icon and splash
   generated locally from `public/images/brand/logo.png` and the brand tokens (primary-600 `#0E7C86`).
4. Server: session-based device registration for the WebView (§6.1), `GET /.well-known/assetlinks.json` from config,
   an **FCM HTTP v1** notification channel (JWT RS256 signed with `openssl_sign`, Laravel HTTP client, no new composer
   package), disabled when not configured, deleting dead tokens.
5. A static bridge script `public/js/asr-native.js` loaded by the Inertia layout and every Filament panel: it is inert
   in a normal browser and wires push registration, push taps and App Link opens inside the app (§6.2).
6. User-space toolchain: Temurin JDK 21 + Android command-line tools, platform and build-tools under
   `~/.local/share/asr-toolchain/android`, checksum-verified downloads, licences accepted non-interactively, env in a
   new `scripts/android-env.sh` (no profile edits, no sudo).
7. Builds: debug APK; upload keystore created **outside the repo** (`~/.local/share/asr-toolchain/android/keys/`);
   signed release APK and AAB; custody and Play upload documented in `docs/mobile.md`.
8. `/app` page: already exists (Phase 3 `PublicPageKey::App`, `AppRelease` admin resource, `GET /app/download`,
   header nav entry `app`, footer "app" column). Phase 10 only documents publishing the signed APK through the existing
   **App releases** admin resource (no new download mechanism; deviation from "storage/app/public or a configured URL",
   ADR-129).

**Phase 11: help centre**
9. Public, localized (`/help`, `/fr/help`, `/en/help`) help centre: one guide per role (student, teacher, admin,
   institution admin, partner) and 11 topic guides with FAQ sections (§2), Markdown in `resources/help/{ar,fr,en}/`,
   rendered server-side with league/commonmark (already installed, `^2.8`), raw HTML stripped, unsafe links dropped.
10. Server-side search over title, summary, keywords and body (Arabic-normalized), results on the index page.
11. Printable A4 quick-start sheet per role: `/help/{role}/print` (Blade + print CSS, QR to the full guide via the
    existing `App\Support\PublicSite\AppQrCode`, no PDF library; "PDF" = browser "Save as PDF", ADR-131).
12. "Help" link in every Filament panel user menu (role guide of the user) and in the public footer; help pages in the
    sitemap.

### 0.2 Non-goals (explicit)
Native screens, REST endpoints for content, biometric unlock, secure token storage, onboarding slides, iOS, CI
workflow, Play Store listing automation, foreground push display, per-category push preferences (Android system
settings control push; ADR-128), rich push (images/actions), topic/broadcast pushes, chat realtime, Reverb, an
`asr://` custom scheme, in-app update prompts/min-version enforcement, help-desk tickets, "was this helpful"
feedback, interactive tours, contextual "?" icons, screenshots, PDF generation, VitePress, help content in the
database or admin-editable help, a help CMS, semantic search, a media-cell guide (covered by the topic
`news_newsletter` and the admin guide).

### 0.3 Decisions (ADRs written by the integrator)
- **ADR-125** Capacitor shell with `server.url` (roadmap decision, now recorded): one code base, every module at once;
  native work limited to push, links, files, offline, splash.
- **ADR-126** Device registration from the WebView uses the **web session**, not a Sanctum token: `POST /native/devices`
  (auth, CSRF via `X-XSRF-TOKEN`). No bearer token is ever placed in WebView storage (XSS exfiltration), nothing new to
  revoke. The registered device uuid is kept in the session (`asr.native_device`); the `Logout` event deletes that
  device; password reset/change (`ApiTokenIssuer::revokeAll`) now deletes **all** the member's devices (session ones
  have `personal_access_token_id = null`).
- **ADR-127** FCM HTTP v1 via Laravel `Http` + `openssl_sign` JWT (service-account JSON path from env), access token
  cached `expires_in - 300` s; channel absent from `via()` when not configured or the member has no device. Dead tokens
  (HTTP 404, or `UNREGISTERED` / `SENDER_ID_MISMATCH` error codes) delete the device. Other failures are logged, never
  thrown (the database/mail channels are unaffected).
- **ADR-128** Push mirrors the in-app (database) notification: every `CategorisedNotification` (trait
  `SendsByPreference`) is pushed; no push preference table.
- **ADR-129** APK distribution reuses Phase 3 `AppRelease` (+ `/app/download`); no `storage/app/public` copy.
- **ADR-130** Without `google-services.json` the build succeeds (Capacitor template applies the Google services plugin
  only when the file exists) and the app advertises `push=0` in its user agent so the bridge never calls
  `PushNotifications.register()` (which would fail without Firebase).
- **ADR-131** Help content is versioned Markdown files (no DB, no front matter: titles/summaries/keywords live in
  `lang/*/help.php`); quick-start "PDF" sheets are print-CSS pages.

---

## 1. Existing interfaces used (do not change unless stated)
- `App\Models\Device` (`#[Fillable(['user_id','personal_access_token_id','platform','token','name','last_seen_at'])]`,
  `#[Hidden(['token'])]`, `HasPublicUuid`, not institution-scoped), `User::devices(): HasMany`,
  `App\Enums\DevicePlatform` (`android`, `ios`, `web`), `App\Policies\DevicePolicy` (`delete` own).
- `App\Support\Api\DeviceRegistry::register(User $user, string $token, DevicePlatform $platform, ?string $name,
  ?int $accessTokenId): Device` (re-binds an existing token to the caller, prunes to `asr.api.devices_max`).
- `App\Support\Api\ApiTokenIssuer::revokeAll(User $user): void` (line ~96 deletes `whereNotNull('personal_access_token_id')`
  devices — p10-server changes it to all devices, ADR-126).
- `App\Http\Resources\V1\DeviceResource`, `App\Http\Middleware\EnsureApiAccountIsActive` (JSON 403 for inactive or
  unverified; reusable on the web route).
- `App\Notifications\Concerns\SendsByPreference` (`via()` = database + preference mail; `toFilament()` abstract),
  `App\Notifications\Contracts\CategorisedNotification` (`static category(): NotificationCategory`). Filament
  `Notification::getTitle()`, `getBody()`, `getActions()`, action `getUrl()` (verified in vendor).
- Public site: `App\Support\PublicSite\LocalizedRoutes::register(Closure)`, `LocalizedUrl::route($name, $params, ?Locale)`,
  `LocalizedUrl::alternates()`, `SiteChrome::URLS` (shared prop `site.urls`), `SitemapController` entries,
  `SeoBuilder::forUtility(string $title, string $routeName, Locale $locale): SeoData`, `AddRobotsTag`,
  `resources/js/layouts/PublicLayout.vue` (`footerLinks` computed, `footer.links.<key>` i18n),
  i18n namespaces auto-loaded from `resources/js/i18n/locales/{ar,fr,en}/*.json`.
- Panels: `App\Filament\Concerns\ConfiguresAsrPanel::userMenuItems([...])` (sorts 1-4 used), head hook view
  `resources/views/filament/hooks/head.blade.php` (rendered via `AppliesAsrBranding`).
- `App\Support\Search\SearchTerm::minLength()` (2), `User::primaryRole(): ?Role`, `App\Enums\Role` (`admin`,
  `institution_admin`, `teacher`, `student`, `partner`, `media_cell`), `App\Enums\Locale`, `App\Support\Brand\BrandAssets`
  (`LOGO_PNG`, `customLogoUrl()`, `fullName()`), `App\Support\PublicSite\AppQrCode::svg(string $url, int $size)`.
- CSP (`config/asr.php` `security.csp`): `script-src 'self' 'unsafe-inline' 'unsafe-eval'`, `connect-src 'self'` — the
  bridge script is same-origin, no CSP change. `X-Frame-Options: SAMEORIGIN` is irrelevant to the WebView.

---

## 2. Enums (`app/Enums`, string-backed, `HasLabel` via `HasTranslatedLabel`, labels in `lang/*/enums.php`; core)

`HelpGuide` — complete in core:

| case | value | kind | roles (chips) | print sheet |
|---|---|---|---|---|
| Student | `student` | role | student | yes |
| Teacher | `teacher` | role | teacher | yes |
| Admin | `admin` | role | admin | yes |
| InstitutionAdmin | `institution_admin` | role | institution_admin | yes |
| Partner | `partner` | role | partner | yes |
| GettingStarted | `getting_started` | topic | all | no |
| Community | `community` | topic | student, teacher, admin, institution_admin | no |
| MessagesAnnouncements | `messages_announcements` | topic | all | no |
| Notifications | `notifications` | topic | all | no |
| EventsVolunteering | `events_volunteering` | topic | student, teacher, admin, institution_admin | no |
| ProjectsIncubator | `projects_incubator` | topic | student, teacher, admin, institution_admin | no |
| Talents | `talents` | topic | student, partner, admin, institution_admin | no |
| Recognition | `recognition` | topic | all (points, badges, certificates, /verify) | no |
| NewsNewsletter | `news_newsletter` | topic | admin, institution_admin, media_cell | no |
| MobileApp | `mobile_app` | topic | all | no |
| Privacy | `privacy` | topic | all | no |

Methods: `slug(): string` (value with `_`→`-`, e.g. `institution-admin`, `getting-started`), `static fromSlug(string): ?self`,
`isRole(): bool`, `hasPrintSheet(): bool` (= `isRole()`), `roles(): list<Role>` (`all` = every Role case),
`static roleGuides(): list<self>`, `static topics(): list<self>`, `static forUser(?User $user): ?self` (by
`primaryRole()`: admin→Admin, institution_admin→InstitutionAdmin, teacher→Teacher, student→Student, partner→Partner,
media_cell/null→null), `file(Locale $locale): string` (`resource_path("help/{$locale->value}/{$slug}.md")`),
`quickStartFile(Locale $locale): string` (`resource_path("help/{$locale->value}/quick-start/{$slug}.md")`, role cases
only; topics throw `LogicException`). Label = `__('enums.help_guide.<value>')` (short title).

No other enum. No new status/type columns.

---

## 3. Schema
**No new tables or columns.** `devices.personal_access_token_id` is already nullable (session devices use `null`).
Help content is files. Reason: essentials; nothing to persist.

## 4. Models
No new model. `Device` unchanged (session devices: `personal_access_token_id = null`, `platform = android`,
`name = 'ASR Android'` sent by the bridge).

---

## 5. Access

### 5.1 Who uses what
| Surface | Who | Rule |
|---|---|---|
| `/help`, `/help/{guide}`, `/help/{role}/print` | everyone (guest included), platform-wide | public; `institution.public`; print is `noindex` |
| `POST /native/devices`, `DELETE /native/devices/current` | signed-in active, verified member (any role) | `auth` + `EnsureApiAccountIsActive` + `throttle:10,1`; only own device |
| `GET /.well-known/assetlinks.json` | anyone | public JSON |
| Help menu item | every panel user | URL of `HelpGuide::forUser()` guide or `/help` |

### 5.2 Policies and Shield permissions
- No new model ⇒ no new policy. `DevicePolicy::delete` is reused by `DELETE /native/devices/current`.
- **No new Shield permission**; `config/asr-permissions.php` unchanged; `php artisan asr:permissions-matrix` output and
  `docs/permissions.md` must be unchanged (core asserts in a test that the matrix command still succeeds and
  `docs/permissions.md` needs no regeneration — run it and `git diff --exit-code docs/permissions.md`).
- Role map: help is public; each role's panel menu links to its guide (table §2, `forUser`).

### 5.3 Isolation
- Help: identical output for any current institution (test: two institutions, same HTML); never reads tenant data.
- Native devices: a member can only create/delete his own device; registering a token held by another member
  re-binds it (by design, `DeviceRegistry`), and the response never contains another member's data nor the FCM token.
- FCM channel sends only to `$notifiable->devices()` (no institution scope on Device; test with a member of institution
  B receiving a notification while the current institution is A: still pushed to his own devices only).

---

## 6. Services and server behaviour

### 6.1 Native device endpoints (p10-server)
`App\Http\Controllers\Mobile\NativeDeviceController` (`store`, `destroy`), request
`App\Http\Requests\Mobile\StoreNativeDeviceRequest` (`token` required string ≤512; `platform` required `Rule::enum(DevicePlatform)`
limited to `android`; `name` nullable string ≤100).
- `store`: `DeviceRegistry::register($user, token, Android, name ?? 'ASR Android', null)`; `session()->put('asr.native_device', $device->uuid)`;
  returns `DeviceResource` JSON, `201` new / `200` existing (same as API).
- `destroy`: deletes the session device if it belongs to the user (`can('delete')`), forgets the key; `204` always
  (idempotent).
- Listener `App\Listeners\Mobile\ForgetNativeDeviceOnLogout` (`handle(Illuminate\Auth\Events\Logout $event)`): when the
  session holds `asr.native_device`, delete that device of `$event->user` and forget the key. Registered by listener
  discovery (check how `app/Listeners/Auth/*` are registered and do the same).
- `ApiTokenIssuer::revokeAll`: delete **all** `$user->devices()` (ADR-126). Update the Phase 9 test expectation if one
  asserts that session devices survive (none should exist).

### 6.2 Bridge script (p10-server) — `public/js/asr-native.js`
Plain ES2019, no imports, no build step, ≤ 6 KB, `defer`. Does nothing unless `window.Capacitor?.isNativePlatform?.()`.
- Reads `<meta name="asr-native-devices" content="{store url}">` (rendered only for authenticated users) and the
  `XSRF-TOKEN` cookie (decode URI component → header `X-XSRF-TOKEN`), `credentials: 'same-origin'`.
- Push: only when `navigator.userAgent` contains `ASRApp/` **and** `push=1` (ADR-130) and the meta exists:
  `PushNotifications.createChannel({id:'asr_default', name: <ar/fr/en by document.documentElement.lang>, importance: 4})`,
  `checkPermissions` → `requestPermissions` (once; respect denial), `register()`, on `registration` POST
  `{token, platform:'android', name:'ASR Android'}` when the token differs from `localStorage['asr.push.token']` or
  the logged-in user changed (`<meta name="asr-native-user" content="{user uuid}">`); store token+user afterwards
  (try/catch around storage).
- Tap: `pushNotificationActionPerformed` → `data.url` → navigate when same origin as `location.origin`, else ignore.
- App Links: `App.addListener('appUrlOpen', e => same-origin ? location.assign(e.url) : ignore)` and on start
  `App.getLaunchUrl()` likewise (when it differs from the current URL).
- Plugins accessed as `window.Capacitor.Plugins.PushNotifications` / `.App` (Capacitor exposes registered plugins on the
  remote origin when `server.url` is set; verify in the shell before relying on it).
- Included by p10-server in `resources/views/app.blade.php` (`<script src="{{ asset('js/asr-native.js') }}" defer>`
  + the two `@auth` metas) and in `resources/views/filament/hooks/head.blade.php` (same).

### 6.3 App Links (p10-server)
`App\Http\Controllers\Mobile\AssetLinksController` → `GET /.well-known/assetlinks.json` (name `app-links`, outside
`LocalizedRoutes`, no `institution.public`, `cache.headers:public;max_age=3600`): JSON
`[{"relation":["delegate_permission/common.handle_all_urls"],"target":{"namespace":"android_app","package_name":<asr.mobile.app_id>,"sha256_cert_fingerprints":<list>}}]`;
`[]` when the fingerprint list is empty. Fingerprints are upper-case colon-separated SHA-256; invalid entries dropped.
Content type `application/json`, no redirect, no locale prefix.

### 6.4 Push (p10-server)
- `App\Support\Push\PushMessage` (final readonly): `__construct(public string $title, public string $body, public ?string $url, public string $category)`;
  `toArray(): array{title:string, body:string, url:string|null, category:string}`.
- `App\Support\Push\FcmClient` (final, singleton): `enabled(): bool` (credentials file readable, valid JSON with
  `client_email`, `private_key`, and a project id from config or the JSON); `send(Device $device, PushMessage $message): bool`;
  `protected accessToken(): string` (JWT `{"alg":"RS256","typ":"JWT"}`, claims `iss=client_email`,
  `scope=https://www.googleapis.com/auth/firebase.messaging`, `aud=https://oauth2.googleapis.com/token`, `iat`, `exp=iat+3600`;
  base64url; `openssl_sign(..., OPENSSL_ALGO_SHA256)`; POST form `grant_type=urn:ietf:params:oauth:grant-type:jwt-bearer`,
  `assertion`; cached under `asr:fcm:access-token` for `expires_in - 300`).
  Send: `POST https://fcm.googleapis.com/v1/projects/{project}/messages:send` with
  `{"message":{"token":…,"notification":{"title":…,"body":…},"data":{"url":…|"" ,"category":…},"android":{"priority":"HIGH","notification":{"channel_id":"asr_default","color":"#0E7C86"}}}}`,
  timeout `asr.push.fcm.timeout`. 401 → forget cached token, retry once. 404 or error code `UNREGISTERED` /
  `SENDER_ID_MISMATCH` (in `error.details[*].errorCode`) → delete the device, return false. Others → `Log::warning`
  (no token, no personal data in the log), return false. 200 → `last_seen_at` untouched, return true.
- `App\Notifications\Channels\FcmChannel::send(object $notifiable, Notification $notification): void` — when the
  notification has `toFcm()` and the client is enabled, sends `toFcm($notifiable)` to each of `$notifiable->devices()`.
- `SendsByPreference` (Edit): `via()` appends `FcmChannel::class` when `$notifiable instanceof User`,
  `app(FcmClient::class)->enabled()` and `$notifiable->devices()->exists()`; new `toFcm(object $notifiable): PushMessage`
  derived from `toFilament()`: title/body `strip_tags` + `html_entity_decode`, body `Str::limit(…, 180)`, url = first
  action `getUrl()` that is same-host as `config('app.url')`, else `null`; category = `static::category()->value`.
  Locale is the notifiable's (Laravel sets it per notifiable for queued notifications).

### 6.5 Help centre (p11-engine) — `App\Support\Help\HelpCentre` (final, injected)
- `guides(Locale $locale): list<array{key:string, slug:string, kind:'role'|'topic', title:string, summary:string, roles:list<string>, url:string, print_url:string|null}>`
  (roles first, enum order).
- `document(HelpGuide $guide, Locale $locale): array{html:string, text:string, updated_at:string}` — Markdown file →
  HTML with `League\CommonMark\GithubFlavoredMarkdownConverter(['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 10])`;
  `id` attributes on h2/h3 via `Str::slug` with a uniqueness counter (Arabic slugs keep letters: use
  `Str::slug($text, '-', null)` or a fallback `section-N`); external links get `rel="noopener noreferrer" target="_blank"`
  (simple DOM pass with `DOMDocument`, UTF-8 safe); cached with `Cache::rememberForever` keyed by
  `help:{locale}:{slug}:{filemtime}`; `text` = normalized plain text for search; missing file → `abort(404)` only in
  controllers (service throws `RuntimeException`).
- `quickStart(HelpGuide $role, Locale $locale): string` (HTML, same converter).
- `search(string $query, Locale $locale): list<…guide card…>` — `null`/short (< `SearchTerm::minLength()`) → `[]`;
  normalization for query and haystack: `mb_strtolower`, remove Arabic diacritics U+064B–U+065F, U+0670 and tatweel
  U+0640, map أ إ آ ٱ → ا, ى → ي, ة → ه, collapse spaces; every query word must occur in title+summary+keywords+text;
  rank: title hit, then keywords, then body; max 20.
- `HelpController` (`index`, `show`), `HelpPrintController` (`__invoke`). Inertia pages `help/Index`, `help/Show`.

---

## 7. Mobile project (p10-shell)

### 7.1 Layout (`mobile/`)
```
mobile/package.json            name "asr-mobile", private, version "1.0.0", engines node >=22, scripts below
mobile/package-lock.json
mobile/capacitor.config.ts     reads env (see 7.2)
mobile/www/index.html          minimal branded loading page (never shown when server reachable)
mobile/www/offline.html        offline screen (7.4)
mobile/resources/              icon.png 1024², icon-foreground.png, icon-background.png, splash.png, splash-dark.png (generated, committed)
mobile/scripts/                setup-android.sh, create-upload-key.sh, build.sh, generate-assets.php (Imagick fallback)
mobile/android/                Capacitor Android project (committed; build outputs ignored by its .gitignore)
mobile/.gitignore              node_modules, dist, android/app/google-services.json, *.jks, *.keystore, keystore.properties
mobile/dist/                   copied outputs (ignored)
```
Dependencies: `@capacitor/core`, `@capacitor/android`, `@capacitor/app`, `@capacitor/push-notifications`,
`@capacitor/splash-screen`, `@capacitor/status-bar` (same major). Dev: `@capacitor/cli`, `@capacitor/assets`,
`typescript`. Nothing else. If `@capacitor/assets` (sharp) fails to install or run, use
`mobile/scripts/generate-assets.php` (PHP Imagick is available in the toolchain) and log it.

Scripts: `cap:sync` (`cap sync android`), `assets` (`capacitor-assets generate --android --iconBackgroundColor '#0E7C86' --splashBackgroundColor '#0E7C86' …`),
`build:debug` / `build:release` → `bash scripts/build.sh debug|release`.

### 7.2 `capacitor.config.ts`
- `appId: process.env.ASR_APP_ID ?? 'dz.univghardaia.asr'`, `appName: 'المسؤولية الاجتماعية'`, `webDir: 'www'`.
- `server: { url: ASR_SERVER_URL, cleartext: url.startsWith('http:'), androidScheme: 'https', errorPath: 'offline.html', allowNavigation: [host] }`
  (verify `errorPath` in `node_modules/@capacitor/cli/dist/declarations.d.ts`; if absent, implement the fallback in
  `MainActivity` with a `WebViewClient` main-frame error → load the bundled `offline.html`).
- `appendUserAgent: 'ASRApp/<package version> (push=<1 if android/app/google-services.json exists else 0>)'`.
- `android: { allowMixedContent: false, captureInput: false, webContentsDebuggingEnabled: <true only when dev> }`.
- `plugins: { SplashScreen: { launchShowDuration: 1500, launchAutoHide: true, backgroundColor: '#0E7C86', showSpinner: false, androidScaleType: 'CENTER_CROP' }, StatusBar: { style: 'DARK', backgroundColor: '#0E7C86', overlaysWebView: false }, PushNotifications: { presentationOptions: ['badge','sound','alert'] } }`
  (verify every option name in the installed plugin typings; drop unknown ones).

### 7.3 Android project
- `variables.gradle`: `minSdkVersion 26`, compile/target SDK = template defaults of the installed Capacitor major.
- `app/build.gradle`: `versionCode` / `versionName` from env `ASR_VERSION_CODE` (default 1) / package version;
  `manifestPlaceholders = [asrHost: <host of ASR_SERVER_URL, via gradle property -PasrHost>]`; `signingConfigs.release`
  loaded from the properties file `ASR_KEYSTORE_PROPERTIES` (default `$HOME/.local/share/asr-toolchain/android/keys/asr-upload.properties`:
  `storeFile`, `storePassword`, `keyAlias`, `keyPassword`) **only when the file exists**; release `minifyEnabled false`
  (shell app; ADR not needed); keep the template's conditional `google-services` apply.
- `org.gradle.jvmargs=-Xmx2g -Dfile.encoding=UTF-8`, `org.gradle.daemon=false` in `android/gradle.properties`.
- `AndroidManifest.xml`: `INTERNET`, `CAMERA` + `<uses-feature android:name="android.hardware.camera" android:required="false"/>`,
  `POST_NOTIFICATIONS` (Android 13+), no storage permissions (photo picker / SAF via file chooser); main activity
  `android:launchMode="singleTask"`; App Links intent filter `android:autoVerify="true"`, `VIEW`/`DEFAULT`/`BROWSABLE`,
  `scheme https`, `host ${asrHost}` (all paths). `android:usesCleartextTraffic` only through Capacitor's cleartext flag.
- File upload: Capacitor's `BridgeWebChromeClient` handles `<input type=file>` incl. camera capture — verify on the
  emulator (or document the manual check) with a community post image and a project attachment.
- Downloads: verify that private file downloads (signed/authenticated routes, CSV exports, certificate print) work; if
  the WebView ignores them, add a `DownloadListener` in `MainActivity` that enqueues `DownloadManager` requests with the
  `CookieManager` cookie and the user agent (only same-host URLs; others → system browser).
- Back button: Capacitor default (WebView history, then exit). External hosts: Capacitor default (system browser). Both
  verified manually and listed in `docs/mobile.md` test checklist.
- Strings: `res/values/strings.xml` (Arabic default: `app_name`/`title_activity_main` "المسؤولية الاجتماعية"),
  `values-fr` and `values-en` ("ASR"); `package_name`, `custom_url_scheme` from the template.
- Icons/splash: adaptive icon (logo on white foreground safe zone, background `#0E7C86`), splash = logo centred on
  `#0E7C86`, dark variant `#013F44`. Generated locally; no external service.

### 7.4 Offline screen (`www/offline.html`)
Self-contained (inline CSS, no web fonts, no network), `lang`/`dir` from `navigator.language` (ar default, RTL;
fr/en LTR), brand colours, message + "Retry" button → `location.href = '__ASR_SERVER_URL__'` (placeholder replaced by
`scripts/build.sh` into a generated copy before `cap sync`; never commit a real secret). Strings (ar natural):
title «تعذّر الاتصال بالمنصة», text «تحقّق من اتصالك بالإنترنت ثم أعد المحاولة.», button «إعادة المحاولة»; fr «Connexion
impossible» / «Vérifiez votre connexion Internet puis réessayez.» / «Réessayer»; en «Can't reach the platform» /
«Check your internet connection and try again.» / «Try again».

### 7.5 Toolchain and builds
- `scripts/android-env.sh` (repo, shared env): `ASR_ANDROID_ROOT=$HOME/.local/share/asr-toolchain/android`,
  `JAVA_HOME=$ASR_ANDROID_ROOT/jdk`, `ANDROID_HOME`/`ANDROID_SDK_ROOT=$ASR_ANDROID_ROOT/sdk`, PATH additions
  (`$JAVA_HOME/bin`, `cmdline-tools/latest/bin`, `platform-tools`, `build-tools/<ver>`); sources `scripts/toolchain-env.sh`
  for Node. Never edits shell profiles.
- `mobile/scripts/setup-android.sh` (idempotent): Temurin 21 JDK tarball (Adoptium API/GitHub release) verified with
  the published `.sha256.txt`; Android command-line tools zip from `dl.google.com` verified against the SHA-256 shown on
  the official download page (pin version + hash in the script); `yes | sdkmanager --licenses`;
  `sdkmanager "platform-tools" "platforms;android-<compileSdk>" "build-tools;<ver>"` matching the Capacitor template.
  Downloads go to a fresh temp dir; abort on hash mismatch.
- `mobile/scripts/create-upload-key.sh`: refuses to overwrite; `keytool -genkeypair -v -storetype PKCS12 -keyalg RSA -keysize 4096 -validity 10000 -alias asr-upload`
  with DN `CN=ASR, O=Universite de Ghardaia, C=DZ` [TO CONFIRM]; random passwords `openssl rand -base64 32`; writes
  `keys/asr-upload.jks` + `keys/asr-upload.properties` (mode 600); prints the SHA-256 fingerprint (for
  `ASR_ANDROID_SHA256` and Play App Signing notes).
- `mobile/scripts/build.sh debug|release`: sources `scripts/android-env.sh`; dev = `ASR_SERVER_URL=http://10.0.2.2:8000`
  unless set; prepares `www` (offline placeholder), `npx cap sync android`, `./gradlew --no-daemon assembleDebug` or
  `assembleRelease bundleRelease -PasrHost=…`; copies to `mobile/dist/asr-<version>-{debug.apk,release.apk,release.aab}`;
  release verifies with `apksigner verify --print-certs` and fails if unsigned.
- **Memory rule**: never run Gradle while Pest or Larastan runs (WSL 5.7 GB).

### 7.6 `docs/mobile.md` (p10-shell)
Architecture (shell, ADR-125), prerequisites/toolchain, env vars (`ASR_SERVER_URL`, `ASR_APP_ID`, `ASR_VERSION_CODE`,
`ASR_KEYSTORE_PROPERTIES`), debug build + emulator (`10.0.2.2`), release build, **keystore custody** (location, back up
both files offline in two places, never commit, losing it blocks Play updates unless Play App Signing is enrolled; enrol
it and keep this as the upload key), Firebase setup (create project, add Android app with the app id, drop
`google-services.json` into `mobile/android/app/`, set `ASR_FCM_CREDENTIALS`/`ASR_FCM_PROJECT_ID` on the server, rebuild →
`push=1`), App Links (`ASR_ANDROID_SHA256` = upload **and** Play signing fingerprints), publishing the APK through
Admin → App releases, Play Console upload of the AAB (internal testing track first), manual test checklist (login + 2FA,
each panel, upload from camera/gallery, download a private file, back button, external link, offline + retry, push tap,
App Link from another app), known limitations.

---

## 8. Routes and pages

### 8.1 Web routes (core registers with stub controllers; owners complete)
| Method/path | Name | Middleware | Owner |
|---|---|---|---|
| `GET /help` (+ `/fr`, `/en`) | `help.index` | inside `institution.public` + `LocalizedRoutes::register`, `AddRobotsTag::INDEXABLE_DEFAULT` true | p11-engine |
| `GET /help/{guide}` | `help.show` | same; `{guide}` `[a-z-]+`, unknown → 404 | p11-engine |
| `GET /help/{guide}/print` | `help.print` | same group, NOT indexable (`X-Robots-Tag: noindex, nofollow`), `throttle:30,1`; topic → 404 | p11-engine |
| `POST /native/devices` | `native.devices.store` | `auth`, `EnsureApiAccountIsActive`, `throttle:10,1` (web group, CSRF) | p10-server |
| `DELETE /native/devices/current` | `native.devices.destroy` | same | p10-server |
| `GET /.well-known/assetlinks.json` | `app-links` | `cache.headers:public;max_age=3600` | p10-server |

`?q=` on `help.index` = search (string ≤ 100, ignored when invalid; no Form Request — GET read, consistent with
`news.index`).

### 8.2 Inertia pages (`resources/js/pages/help/*.vue`, single root, `PublicLayout`, RTL logical utilities)
- `help/Index.vue` props: `guides` (role cards first, then topics, each with roles chips), `query: string|null`,
  `results: Guide[]|null`, `seo`. Search form `GET` with debounce (300 ms) via `router.get(…, {preserveState: true, replace: true})`,
  empty state when no result, link to `/contact`.
- `help/Show.vue` props: `guide` (card + `html`, `updated_at`), `toc: list<{id, text, level}>` (h2/h3), `related`
  (≤ 4 guides sharing a role), `indexUrl`, `seo`. Renders `html` with `v-html` inside a `prose`-like wrapper defined
  with existing tokens (no new Tailwind plugin); print link for role guides; "last updated" date.
- `resources/views/help/print.blade.php`: standalone HTML (`lang`, `dir`), `@page { size: A4; margin: 14mm }`,
  logo (`BrandAssets`), title `__('help-ui.print.title', ['guide' => …])`, quick-start HTML, QR (`AppQrCode::svg(guideUrl, 120)`)
  + URL, footer (brand full name, printed date); a "Print" button (`onclick="window.print()"`) hidden with
  `@media print`; locale switcher links like `certificates/print`.

### 8.3 Panels and public chrome (p11-engine; Edit-only on shared files)
- `ConfiguresAsrPanel::userMenuItems`: `Action::make('help')->label(fn () => __('navigation.pages.help'))->icon(Heroicon::OutlinedQuestionMarkCircle)->url(fn (): string => …)->sort(5)`;
  URL = `LocalizedUrl::route('help.show', ['guide' => $guide->slug()])` for `HelpGuide::forUser(auth()->user())`, else
  `LocalizedUrl::route('help.index')`, in the current app locale.
- `SiteChrome::URLS` + `'help' => 'help.index'`; `PublicLayout.vue` `footerLinks` + `{ key: 'help', url: site.value.urls.help }`;
  `footer.links.help` in `resources/js/i18n/locales/{ar,fr,en}/footer.json`; the TS type of `site.urls` (find it in
  `resources/js/types`) gains `help`.
- `SitemapController`: `help.index` and every `help.show` (all locales via the existing alternates logic).
- Robots: print pages carry `noindex`; nothing added to `robots.txt`.

---

## 9. Notifications
No new notification class. Every existing `CategorisedNotification` gains the push channel via `SendsByPreference`
(§6.4). Push text = the Filament notification's title/body in the member's locale. Non-categorised notifications
(auth mails, partner application mails to guests, newsletter) are never pushed.

---

## 10. Config and env (core; Edit `config/asr.php`, `.env.example`)
```php
'mobile' => [
    'app_id' => env('ASR_APP_ID', 'dz.univghardaia.asr'),          // [TO CONFIRM]
    'sha256_fingerprints' => array_values(array_filter(array_map('trim', explode(',', (string) env('ASR_ANDROID_SHA256', ''))))),
],
'push' => [
    'fcm' => [
        'credentials' => env('ASR_FCM_CREDENTIALS'),   // absolute path to the service-account JSON (outside the repo)
        'project_id' => env('ASR_FCM_PROJECT_ID'),     // optional, defaults to the JSON's project_id
        'timeout' => 10,
    ],
],
'help' => [
    'search_max_results' => 20,
    'query_max_length' => 100,
],
```
`.env.example`: `ASR_APP_ID=`, `ASR_ANDROID_SHA256=`, `ASR_FCM_CREDENTIALS=`, `ASR_FCM_PROJECT_ID=` with one-line comments.
Never `config:cache`.

---

## 11. Translations (ar natural first; fr/en identical keys; parity tests exist in `tests/Feature/I18n` — keep green)
- `lang/*/enums.php` (core): `help_guide.<value>` short labels (ar: الطالب، الأستاذ، المشرف العام، مسؤول المؤسسة، الشريك،
  البدء، المجتمع، الرسائل والإعلانات، الإشعارات، الفعاليات والتطوع، المشاريع والحاضنة، المواهب، التقدير والشهادات،
  الأخبار والنشرة، تطبيق أندرويد، الخصوصية — check existing role labels in `enums.php` and reuse their wording).
- `lang/*/navigation.php` (core): `pages.help` (ar «المساعدة», fr «Aide», en «Help»).
- `lang/*/help.php` (skeleton core, **filled by p11-content**): `guides.<value>.{title, summary, keywords}`
  (keywords = comma-separated synonyms incl. dialect/French loanwords students use).
- `lang/*/help-ui.php` (p11-engine): `print.{title, scan, printed_on, print_button, full_guide}`, `seo.{index_title,
  index_description}`.
- `resources/js/i18n/locales/{ar,fr,en}/help.json` (p11-engine): `title`, `intro`, `search.{label, placeholder, empty,
  results}`, `roles_heading`, `topics_heading`, `for_roles`, `updated_at`, `print`, `toc`, `related`, `back`,
  `contact_cta`.
- `footer.json` `links.help` (p11-engine). `lang/*/api.php` untouched. Native strings: §7.3, §7.4 (p10-shell).

---

## 12. Help content (p11-content) — `resources/help/{ar,fr,en}/`
- Files: `{slug}.md` for all 16 guides; `quick-start/{student,teacher,admin,institution-admin,partner}.md`. 63 files.
- Format: **no H1** (title comes from `lang`), starts with a 1-2 sentence intro, sections `##`, sub-steps `###`,
  numbered steps for tasks, UI labels quoted exactly as in `lang/ar/*.php` / the ar JSON (and fr/en equivalents), no
  raw HTML, no images, links only to platform paths (`/student`, `/verify`, `/app`, `/contact`, `/help/<slug>`) or
  `/help` siblings. Each topic ends with `## الأسئلة الشائعة` / `## Questions fréquentes` / `## Frequently asked questions`
  (3-6 Q&A as `### question` + answer). Role guides: overview, first steps, main tasks, tips, FAQ, where to get help.
- Size: role guide 700-1400 words; topic 300-800 words; quick-start ≤ 230 words (must fit one A4 page with the header
  and QR — verify in the print page).
- **Accuracy**: describe only what exists in Phases 1-9 (read `docs/architecture/phase-*-contract.md`, the panel
  resources/pages and `lang/ar/navigation.php`). Things dropped by the roadmap (courses, opportunities, mentorship,
  tickets, biometric login, AI, tours) are never mentioned. Unknown facts (support e-mail, phone, office) are not
  invented: point to the contact page; use `[TO FILL]` nowhere in published text unless unavoidable (the content test
  reports it as a warning list in the track report).
- Language: Modern Standard Arabic, clear and warm, second person plural (أنتم) or neutral imperative consistently;
  French and English are faithful translations with identical section structure (same number of `##`/`###`
  headings per file — tested).
- Topic mapping: `getting_started` (sign-up/invitation, approval, onboarding, profile, language, dark mode, 2FA,
  search), `community` (spaces, clubs, posts types, polls, comments, reactions, mentions, bookmarks, reporting,
  moderation basics), `messages_announcements`, `notifications` (centre, e-mail preferences, push in the app),
  `events_volunteering` (registration, QR ticket, check-in, initiatives, hours approval, calendar), `projects_incubator`
  (SRFP proposal, rubric review, decision, voting; MFI stages, Lean Canvas, pitch days), `talents`, `recognition`
  (points, badges, certificates, print, public `/verify`), `news_newsletter` (news posts, newsletter sending; media
  cell), `mobile_app` (download from `/app`, allow install from this source, sign in, push, offline screen, updating),
  `privacy` (consent, data export, account deletion and purge delay, cookies — Law 18-07 wording from the privacy page).

---

## 13. Demo seed
None. Help content is files; devices and pushes are never seeded (personal data, real tokens). The existing demo
`AppRelease` (if any) is unchanged.

---

## 14. Tests (Pest; narrow runs with `VIEW_COMPILED_PATH=/tmp/asr-views-<label>`)

**core** — `tests/Feature/Mobile/Core/**`, `tests/Feature/Help/Core/**`: `HelpGuide` (slug round-trip, `forUser` per
role incl. media_cell → null, `roles()`, `quickStartFile` throws for topics, every case labelled in ar/fr/en); routes
registered with names and middleware (§8.1); config keys present; permissions matrix unchanged.

**p10-server** — `tests/Feature/Mobile/**` (except `Core/`, `Shell/`):
- Native devices: guest → 401 JSON (`Accept: application/json`); inactive/unverified → 403; validation (missing token,
  >512, platform `ios` rejected); 201 create with `personal_access_token_id` null and session key set; 200 re-register
  same token; token held by another member re-bound; token never in JSON; `destroy` deletes own session device (204),
  idempotent, cannot delete another member's device; throttle 11th → 429.
- Logout (Fortify `/logout` and a Filament panel logout) deletes the session device; `revokeAll` deletes session devices.
- Isolation (§5.3).
- assetlinks: shape, package from config, fingerprints filtered, `[]` when none, `application/json`, 200 under any
  `Accept-Language`, no locale redirect.
- FCM (`Http::fake`, test key from `openssl_pkey_new()` written to `storage/framework/testing/fcm-*.json`, deleted after):
  disabled without config (no channel in `via()`, no HTTP); enabled + no devices → no channel; JWT header/claims and
  RS256 signature verify with the public key; access token cached (one OAuth call for two sends); payload shape §6.4;
  401 → refresh + retry once; 404 / `UNREGISTERED` delete the device; 500 logs and returns false; a real categorised
  notification (e.g. an existing announcement or event notification, sent with `Notification::sendNow`) reaches FCM
  with the Arabic title for an Arabic member; `toFcm` url only same-host.
- Bridge: `public/js/asr-native.js` exists, ≤ 6 KB, no `http://`/`https://` literal hosts; `app.blade.php` page and a
  panel page include the script; metas present only when authenticated.

**p10-shell** — `tests/Feature/Mobile/Shell/MobileProjectTest.php` (static, no build): `mobile/package.json` exists and
is not referenced by the root `package.json`/`vite.config`; `capacitor.config.ts` contains the app id default,
`webDir: 'www'`, `errorPath` (or the documented fallback); manifest has `CAMERA` + `required="false"`,
`POST_NOTIFICATIONS`, `autoVerify="true"`, no `READ_EXTERNAL_STORAGE`; `offline.html` has the three languages and no
external URL; `.gitignore` covers `google-services.json`, `*.jks`, `keystore.properties`; no keystore file inside the
repo (`git ls-files` / glob). Plus the build gate: debug APK, signed release APK (`apksigner verify`) and AAB, `aapt2 dump
badging` shows package, label, `minSdkVersion 26` — results pasted in the track report.

**p11-engine** — `tests/Feature/Help/**` (except `Core/`, `Content/`): index 200 in ar/fr/en (Inertia component
`help/Index`, guides count 16, roles first); show 200 for each guide and locale, unknown 404, `toc` ids unique;
sanitising (fixture Markdown with `<script>`, `javascript:` link, raw `<img onerror>` → stripped; use a temporary file
under `storage/framework/testing/help/` via a resolvable path override — add `HelpCentre::usePath(string)` for tests
only, documented); search: Arabic normalization (query «الشهادات» finds `recognition`; «شهادة» with tashkeel too),
French accents-insensitive not required, < 2 chars → no results, ≤ 20; print 200 for each role with `noindex` and A4 CSS,
topic print 404; panel user menu shows Help with the role guide URL for student/teacher/admin/institution_admin/partner
and `/help` for media_cell; `site.urls.help` present; sitemap contains `/help` and `/fr/help/student`; same HTML under
two institutions; query count bounded (no DB queries on help pages beyond the shared chrome — assert ≤ the count of an
existing public page).

**p11-content** — `tests/Feature/Help/Content/HelpContentTest.php`: every guide and quick-start file exists in the three
locales, non-empty, no H1, no raw HTML tags, ≥ 2 `##`, topics have the FAQ heading, identical heading counts across
locales, links only to allowed internal paths, quick-start ≤ 230 words; `lang/*/help.php` has title/summary/keywords for
every case with identical keys; no forbidden dropped-feature words (list in the test: «مقرر», «مرشد», «تذكرة دعم»,
«بصمة», «ذكاء اصطناعي», and fr/en equivalents).

**integrator** — `tests/Feature/Integration/Mobile/**` and `tests/Feature/Integration/Help/**`: student signs in on the
web session, registers a device through `/native/devices`, an announcement targeting him is sent (Http fake FCM) and a
push with a same-host URL goes out, he logs out → device gone; a partner opens Help from the panel menu, reaches the
partner guide, searches «اتفاقية», opens the print sheet.

---

## 15. File ownership (no overlap; shared files: small `Edit`s only, re-read just before editing)

**core (stage 0, blocking, small)** — `app/Enums/HelpGuide.php` (complete); stubs listed in §16;
`tests/Feature/Mobile/Core/**`, `tests/Feature/Help/Core/**`. Shared edits: `routes/web.php` (§8.1 routes + imports),
`config/asr.php` (§10), `.env.example` (§10), `lang/*/enums.php` (`help_guide.*`), `lang/*/navigation.php` (`pages.help`),
skeleton files `lang/*/help.php` (keys for every case, values = Arabic placeholders «قريبًا» in ar and the same keys in
fr/en) and `lang/*/help-ui.php` (keys, short real values), `resources/js/i18n/locales/*/help.json` (keys, real values),
one placeholder Markdown per guide/quick-start per locale (`## …` line only) so engine tests run.

**p10-server** — `app/Http/Controllers/Mobile/**`, `app/Http/Requests/Mobile/**`, `app/Listeners/Mobile/**`,
`app/Support/Push/**`, `app/Notifications/Channels/FcmChannel.php`, `public/js/asr-native.js`,
`tests/Feature/Mobile/**` except `Core/` and `Shell/`. Exclusive edits: `app/Notifications/Concerns/SendsByPreference.php`,
`app/Support/Api/ApiTokenIssuer.php` (revokeAll line), `resources/views/app.blade.php` (script + metas),
`resources/views/filament/hooks/head.blade.php` (script + metas), `docs/api.md` (new section "Web session devices and
push" + update "Not in v1"), Phase 9 tests asserting the old revokeAll behaviour (only that assertion).

**p10-shell** — `mobile/**`, `scripts/android-env.sh`, `docs/mobile.md`, `tests/Feature/Mobile/Shell/**`. Edit: root
`.gitignore` (only `/mobile/node_modules`, `/mobile/dist` if `mobile/.gitignore` is insufficient). Owns all Gradle runs.
Toolchain under `~/.local/share/asr-toolchain/android` and keys under `…/android/keys` (outside the repo).

**p11-engine** — `app/Support/Help/**`, `app/Http/Controllers/Help/**` (`HelpController`, `HelpPrintController`),
`resources/js/pages/help/**`, `resources/js/components/help/**`, `resources/views/help/**`, `lang/*/help-ui.php`,
`resources/js/i18n/locales/*/help.json`, `tests/Feature/Help/**` except `Core/` and `Content/`. Edits:
`app/Filament/Concerns/ConfiguresAsrPanel.php` (one user-menu item), `app/Support/PublicSite/SiteChrome.php` (`URLS`
entry), `resources/js/layouts/PublicLayout.vue` (`footerLinks` entry), `resources/js/types/**` (`urls.help`),
`resources/js/i18n/locales/*/footer.json` (`links.help`), `app/Http/Controllers/PublicSite/SitemapController.php`
(help entries). Does not run `npm run build` (integrator does once).

**p11-content** — `resources/help/**` (replaces core placeholders), `lang/*/help.php` (values), `tests/Feature/Help/Content/**`.
Read-only everything else.

**integrator (stage 2)** — `tests/Feature/Integration/{Mobile,Help}/**`; `docs/decisions.md` (ADR-125…131 + deviations);
`docs/ROADMAP.md` (rows 10, 11 ticked); `CHANGELOG.md`; `docs/CONTENT_TO_FILL.md` (app id, production host, keystore
DN, Firebase, SHA-256, support contact); `docs/architecture/phase-10-11-contract.md` (this file); cross-track fixes; the
gate (§17).

Cross-track calls only through §2/§6 signatures and §8 names. A change needed in another track's file → ask the
orchestrator.

---

## 16. Stubs core creates before stage 1 (app bootable; core tests and the existing suite green)
1. `HelpGuide` complete.
2. `App\Support\Help\HelpCentre` with §6.5 signatures: `guides()` returns cards built from the enum + `lang` (title,
   summary, urls) — real; `document()` returns `['html' => '', 'text' => '', 'updated_at' => now()->toIso8601String()]`;
   `quickStart()` `''`; `search()` `[]`.
3. `App\Http\Controllers\Help\HelpController` (`index` → `Inertia::render('help/Index', ['guides' => …, 'query' => null,
   'results' => null, 'seo' => …])`, `show` → 404 on unknown slug else `help/Show` with empty html), `HelpPrintController`
   (404 for topics, else `view('help.print', …)` minimal); `resources/js/pages/help/{Index,Show}.vue` single-root
   placeholders using `PublicLayout` and `help.json` keys; `resources/views/help/print.blade.php` minimal valid page.
4. `App\Http\Controllers\Mobile\NativeDeviceController` (`store`/`destroy` → `abort(501)`), `StoreNativeDeviceRequest`
   with full rules, `AssetLinksController` returning `response()->json([])`.
5. `App\Support\Push\PushMessage` complete; `FcmClient` with `enabled(): bool` returning `false` and `send()` throwing
   `LogicException('Phase 10: p10-server')`; `FcmChannel` no-op `send()`. `SendsByPreference` untouched by core.
6. Routes §8.1 registered; config/env §10; lang/i18n skeletons §11; placeholder Markdown (§15 core).
7. Core reports "stage 0 done" with the narrow test command run, `asr:permissions-matrix` diff empty, Pint/Larastan
   status of its files, deviations.

Stage 1 tracks run in parallel: **p10-server**, **p10-shell**, **p11-engine**, **p11-content**. p10-shell may start the
toolchain download immediately (no core dependency) but must not run Gradle while another track's Pest/Larastan runs
are known to be active; coordinate through the orchestrator (one heavy process at a time).

---

## 17. Gate (integrator; sequential, never concurrent)
1. `vendor/bin/pint --format agent` on changed PHP files.
2. Full Pest: `php artisan test --compact --parallel --processes=8` → green (expected ≈ 5192 + new).
3. Larastan level 6 with a scratchpad neon including `phpstan.neon` and `parameters.parallel.maximumNumberOfProcesses: 2`
   → no new errors.
4. Root `npm run build` (no install) → OK; `npm run types` and `npm run lint` if they pass on the base commit.
5. `mobile/`: `bash scripts/build.sh debug` → APK; `bash scripts/build.sh release` → signed APK + AAB, `apksigner verify`
   OK, sizes reported (target APK < 30 MB).
6. Smoke: `scripts/smoke-test.sh` if it covers public pages; `curl` `/help`, `/fr/help/student`, `/help/student/print`,
   `/.well-known/assetlinks.json` on `php artisan serve`.
7. Report: tests count, Larastan, APK/AAB paths + SHA-256, keystore fingerprint, deviations, `[TO CONFIRM]` list.

---

## 18. Working rules and verified facts
- Never invent APIs: verify Capacitor config/plugin options in `mobile/node_modules/**/dist/**/*.d.ts`, Filament APIs in
  `vendor/filament/**`, CommonMark options in `vendor/league/commonmark/src/**`. Verified here: Filament
  `Heroicon::OutlinedQuestionMarkCircle`; `Notification::getTitle/getBody/getActions`; action `getUrl()`;
  `SeoBuilder::forUtility()`; `AppQrCode::svg()`; `User::primaryRole()`; league/commonmark installed (no
  `symfony/yaml` ⇒ no front matter); PHP `gd`, `imagick`, `openssl`, `intl` present; Node v26.13.1.
- No `composer require`; `npm install` only inside `mobile/` (owner-approved). No root `package.json` change.
- RTL logical utilities only; directional icons mirrored (`rtl:-scale-x-100`) in Vue.
- Every user-facing string translated (ar/fr/en identical keys); Android strings in `values`, `values-fr`, `values-en`.
- Privacy (Law 18-07): FCM token is personal data — never logged, never returned, deleted on logout/reset/purge
  (`PurgeDeletedAccount` already deletes devices; export already lists devices without token). No third-party requests
  from the help pages or the offline screen.
- Keep the app bootable after every write; additive changes only; narrow tests with
  `VIEW_COMPILED_PATH=/tmp/asr-views-<label>`; never `config:cache`/`route:cache`/`optimize`.
- WSL memory: never Gradle + Pest + Larastan together; Pest `--processes=8` max; Larastan 2 processes.
