# Production deployment checklist

Target: one Linux server (or more) with PHP 8.5, MySQL 8, Redis, nginx, Node (build only), Supervisor and cron.
The public-site specifics (content check, Open Graph images, upload limits, gzip, newsletter mail headers) are in
`docs/development.md` §8; the Android app is in `docs/mobile.md`. Known limitations are in
`docs/RELEASE_NOTES_v1.0.0.md`.

> Never seed demo data in production: `APP_ENV=production` skips the demo seeders (they run only in `local`,
> `testing` and `demo`).

## 1. Server

- [ ] PHP 8.5 with `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd` or `imagick` (with the Pango delegate for Open
      Graph images), `intl`, `mbstring`, `openssl`, `pdo_mysql`, `redis`, `zip`; OPcache on.
- [ ] `upload_max_filesize = 110M`, `post_max_size = 110M`; nginx `client_max_body_size 110m;`.
- [ ] MySQL 8 database with `utf8mb4` / `utf8mb4_unicode_ci` and a dedicated user.
- [ ] Redis for cache, sessions and queues.
- [ ] HTTPS certificate (e.g. Let's Encrypt) and HTTP → HTTPS redirect; nginx document root `public/`, gzip for CSS,
      JS, JSON, SVG and XML.
- [ ] The web user can write `storage/` and `bootstrap/cache/`.

## 2. Environment (`.env`)

Start from `.env.example`. Production values:

| Key | Value |
|---|---|
| `APP_NAME`, `VITE_APP_NAME` | platform name |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_KEY` | `php artisan key:generate` once; keep it (it encrypts 2FA secrets and sessions) |
| `APP_URL` | `https://<host>` [TO CONFIRM] |
| `APP_TIMEZONE`, `APP_LOCALE`, `APP_FALLBACK_LOCALE` | keep the example values unless decided otherwise |
| `BCRYPT_ROUNDS` | 12 |
| `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL 8 |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `redis`; plus `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` |
| `SESSION_ENCRYPT`, `SESSION_DOMAIN`, `SESSION_LIFETIME` | as in the example; secure cookies are on by default in production |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | SMTP account [TO FILL] |
| `FILESYSTEM_DISK` | `local` (private files stay on the private disk) |
| `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` | `stack`, `daily`, `warning` |
| `INERTIA_SSR_ENABLED` | `true` |
| `ASR_ADMIN_2FA_REQUIRED` | `true` |
| `ASR_ACCOUNT_PURGE_AFTER_DAYS`, `ASR_PARTNER_INVITATION_DAYS`, `ASR_PARTNER_REJECTED_RETENTION_DAYS` | keep the defaults unless the owner decides otherwise |
| `ASR_SEO_INDEXABLE` | unset or `true` on production only; `false` on staging |
| `ASR_APP_ID`, `ASR_ANDROID_SHA256` | Android app id and signing fingerprints (`docs/mobile.md` §8) |
| `ASR_FCM_CREDENTIALS`, `ASR_FCM_PROJECT_ID` | Firebase service account path (outside `public/`) and project id; empty = push off |
| `ACTIVITYLOG_ENABLED`, `SETTINGS_CACHE_ENABLED` | `true` |

## 3. Deploy

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build            # client + SSR bundle (or build in CI and upload public/build and bootstrap/ssr)
php artisan down                   # updates only
php artisan migrate --force
php artisan db:seed --force        # first deployment only: roles, permissions, primary institution, faculties, causes, badges (no demo data)
php artisan storage:link
php artisan asr:content-check --fail
php artisan asr:og-images
php artisan optimize               # config, routes, events, views; production only
php artisan filament:optimize      # production only
php artisan up
php artisan queue:restart          # workers reload the new code
```

The caching commands (`optimize`, `config:cache`, `route:cache`, `filament:optimize`) are for production only. Never
run them in development or tests. After any `.env` change, run `php artisan optimize` again.

## 4. First administrator

No account is seeded in production. Create the first platform administrator once, then sign in and set up two-factor
authentication (the admin panel requires it):

```bash
php artisan tinker
>>> $u = App\Models\User::query()->forceCreate(['name' => '…', 'email' => '…', 'password' => Hash::make('…'),
...     'status' => App\Enums\AccountStatus::Active, 'email_verified_at' => now(), 'onboarded_at' => now(),
...     'privacy_consent_at' => now(), 'terms_accepted_at' => now(), 'consent_version' => config('asr.privacy.consent_version')]);
>>> $u->assignRole('admin');
```

Try this on staging first. Further administrators are created from Admin → Users.

## 5. Background services

- [ ] Scheduler (cron of the web user): `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`.
      It runs the account, partner-application and public-data purges, report pruning, public statistics,
      announcement dispatch (every 5 minutes) and event reminders.
- [ ] Queue worker under Supervisor: `php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600`
      (e-mails, notifications, newsletter chunks, exports, image conversions, push).
- [ ] SSR service under Supervisor: `php artisan inertia:start-ssr`.

## 6. Mail

- [ ] SPF, DKIM and DMARC for the sending domain; DKIM must sign the `List-Unsubscribe` headers of newsletters.
- [ ] Send a test newsletter (Admin → Newsletter issues → test send) and a password-reset e-mail.

## 7. Backups

- [ ] Daily MySQL dump (`mysqldump --single-transaction`), kept off the server, with a tested restore.
- [ ] Daily copy of `storage/app` (public and private uploads: attachments, signed agreements, portfolio files, APKs).
- [ ] `.env` and `APP_KEY` stored in a password manager; the Android upload keystore backed up separately
      (`docs/mobile.md` §6).

## 8. After go-live

- [ ] Smoke test: home page in ar/fr/en, sign-in, each panel, `/help`, `/verify/<code>`, `/.well-known/assetlinks.json`.
- [ ] Run the full test suite once against MySQL 8 (CI MySQL job) — it has never run there.
- [ ] Watch `storage/logs` and failed jobs (`php artisan queue:failed`).

## 9. Android app

Build the signed release (`docs/mobile.md` §5), upload the APK in Admin → App releases (served at `/app`), and the AAB
to Google Play internal testing (`docs/mobile.md` §9). Set `ASR_ANDROID_SHA256` to the upload-key and Play-signing
fingerprints so App Links verify.
