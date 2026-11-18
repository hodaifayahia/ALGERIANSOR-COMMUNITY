# Deploying ASR on Hostinger

This guide puts the platform online on **Hostinger** with one script, `deploy-hostinger.sh`. It works on Hostinger
**shared/cloud hosting with SSH** (Premium, Business or Cloud plans) and on a **Hostinger VPS**. The general
production checklist is `docs/DEPLOYMENT.md`; the Android app is `docs/mobile.md`.

How it works: the script builds the site on your computer, uploads it over SSH into a new
`releases/<date>` folder, installs it there (Composer, database migrations, caches) and then switches the site to it
in one step. Your `.env` and uploaded files live in a `shared/` folder that every release uses. If an update goes
wrong, `rollback` switches back to the previous release in seconds.

```
~/domains/example.com/
├── public_html  →  asr/current/public      (link created by the script)
└── asr/
    ├── current  →  releases/20261118093000
    ├── releases/   (the last 3 releases)
    └── shared/     (.env and storage: uploads, logs, cache)
```

---

## 1. Before you start (once, in hPanel)

1. **Plan:** a plan with SSH access (Premium, Business, Cloud or VPS).
2. **Domain:** add your domain (or a subdomain such as `asr.example.com`) to the hosting account.
3. **PHP version:** *Websites → Manage → Advanced → PHP Configuration*: choose **PHP 8.4** (or newer). In the
   *PHP extensions* tab make sure these are on: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`,
   `mbstring`, `openssl`, `pdo_mysql`, `zip` (and `imagick` if offered). In *PHP options* set
   `upload_max_filesize = 128M`, `post_max_size = 128M`, `memory_limit = 512M`, `max_execution_time = 120`.
4. **Database:** *Databases → MySQL Databases*: create a database and a user (e.g. `u123456789_asr`). Write down
   the database name, the user and the password.
5. **E-mail:** *Emails*: create a mailbox such as `no-reply@example.com` (the platform sends verification,
   password-reset, notification and newsletter e-mails from it).
6. **SSL:** *Security → SSL*: install the free certificate and turn on **Force HTTPS**.
7. **SSH:** *Advanced → SSH Access*: enable SSH and note the **IP**, **port** (65002) and **username**
   (`u123456789`). Recommended: add your SSH key so you are not asked for the password every time. In WSL:

   ```bash
   ssh-keygen -t ed25519            # press Enter to accept the defaults
   cat ~/.ssh/id_ed25519.pub        # copy this line into hPanel > SSH Access > SSH keys
   ```

## 2. Prepare the two settings files (once, on your computer)

All commands run in **WSL** (Ubuntu) inside the project folder: `cd /home/houdaifa/app`.

```bash
cp deploy.env.example deploy.env              # how to reach the server
cp .env.hostinger.example .env.hostinger      # the platform's production settings
```

- In **`deploy.env`** fill in `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `APP_DIR`, `PUBLIC_HTML` and `SITE_URL`.
  `APP_DIR` and `PUBLIC_HTML` are relative to your home folder, e.g. `domains/example.com/asr` and
  `domains/example.com/public_html`.
- In **`.env.hostinger`** fill in every `[FILL]` value: `APP_URL`, the database (`DB_DATABASE`, `DB_USERNAME`,
  `DB_PASSWORD`) and the mailbox (`MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`). Keep
  `DB_CONNECTION=mysql`: it works with both MySQL and the MariaDB that Hostinger may run.

Both files are git-ignored: never commit or share them.

## 3. First deployment (once)

```bash
bash deploy-hostinger.sh check     # tests SSH, the PHP version, the extensions and Composer
bash deploy-hostinger.sh setup     # folders, .env upload, first release, database + base data, public_html link
bash deploy-hostinger.sh admin     # creates the first administrator (asks for name, e-mail, password)
```

`setup` moves any existing `public_html` folder to `public_html.backup-<date>` (nothing is deleted) and replaces it
with a link to the platform. At the end it prints **two cron jobs**: add both in *hPanel → Advanced → Cron Jobs*
(type *Custom*, every minute). They send e-mails and notifications, publish scheduled announcements, send event
reminders and run the privacy purges. You can print them again with `bash deploy-hostinger.sh cron`.

Then open your site:

1. The home page loads in Arabic; `/fr` and `/en` work.
2. Sign in at `/login` with the administrator you created, open `/admin` and set up **two-factor authentication**
   (required for administrators; use an authenticator app).
3. In the admin panel fill in the platform settings (company profile, contact, social links) and replace the
   `[TO FILL]` placeholders: `docs/CONTENT_TO_FILL.md` lists them.
4. Send yourself a password-reset e-mail to check that mail works (it arrives within a minute, through the cron
   queue).

## 4. Updating the site

Commit your changes, then:

```bash
bash deploy-hostinger.sh           # same as: bash deploy-hostinger.sh deploy
```

The site shows a short maintenance page only while database migrations run. Only **committed** code is deployed.

If something is wrong after an update:

```bash
bash deploy-hostinger.sh rollback  # back to the previous release (database changes are not undone)
```

To change a production setting, edit `~/<APP_DIR>/shared/.env` on the server (hPanel File Manager or SSH) and run
`bash deploy-hostinger.sh deploy` again so the settings cache is rebuilt.

## 5. Backups

- hPanel makes automatic backups (*Files → Backups*). Also download, regularly, a database backup and the
  `~/<APP_DIR>/shared/storage/app` folder (uploads, signed agreements, portfolio files, APKs).
- Keep `.env.hostinger` (with the generated `APP_KEY`: copy it from the server's `shared/.env` after the first deploy)
  in a password manager. Without `APP_KEY`, two-factor secrets cannot be decrypted.
- Back up the Android upload keystore separately (`docs/mobile.md` §6).

## 6. Troubleshooting

| Problem | Fix |
|---|---|
| `check` says PHP is older than 8.4 | Choose PHP 8.4 in hPanel. If the command line still shows the old version, set `PHP_BIN=/opt/alt/php84/usr/bin/php` in `deploy.env`. |
| A PHP extension is missing | Enable it in hPanel → PHP Configuration → PHP extensions. |
| `Permission denied (publickey)` | Add your public key in hPanel → SSH Access, or leave `SSH_KEY` empty and type the password. |
| The site shows a 500 error | Read `~/<APP_DIR>/shared/storage/logs/laravel-<date>.log`. Usual causes: wrong database values in `shared/.env` (then run `deploy` again). |
| The site shows Hostinger's default page | `public_html` is not the link: run `setup` again, or check that `PUBLIC_HTML` in `deploy.env` is right. |
| E-mails never arrive | Check both cron jobs exist; check `MAIL_*` values; look at failed jobs with `php artisan queue:failed` in `~/<APP_DIR>/current`. |
| Uploads fail for large files | Raise `upload_max_filesize` and `post_max_size` in hPanel (step 1.3). |
| "Open Graph images were not generated" | Harmless. Share previews use the default image; it needs Imagick with Pango, which shared hosting may not have. |

## 7. Good to know (shared hosting limits)

- **No Redis and no permanent processes.** Sessions, cache and the queue use the database, and the queue is processed
  by the cron job once a minute, so e-mails and notifications can take up to a minute to go out.
- **Server-side rendering is off** (`INERTIA_SSR_ENABLED=false`): pages render in the browser. Everything works; only
  first-load speed for search engines is slightly lower.
- **Database.** Migrations and the full test suite are tested on MySQL 8.4. Hostinger may run MariaDB, which the
  `mysql` driver supports. Do a first deployment on a **test subdomain** (with `ASR_SEO_INDEXABLE=false`),
  click through every panel, then deploy to the real domain.
- Demo accounts and demo content are **never** created in production.

## 8. On a Hostinger VPS instead

The same script works on a VPS (set `SSH_PORT=22`; `APP_DIR` and `PUBLIC_HTML` point at your web server's folders,
or point nginx's document root at `<APP_DIR>/current/public`). On a VPS you can also follow `docs/DEPLOYMENT.md`
fully: use `DB_CONNECTION=mysql` with MySQL 8, Redis for `CACHE_STORE`, `SESSION_DRIVER` and `QUEUE_CONNECTION`,
a Supervisor queue worker instead of the queue cron job, and `INERTIA_SSR_ENABLED=true` with
`php artisan inertia:start-ssr` under Supervisor.
