# Quality assurance

How to run the QA environment and the automated suite, and how the QA plan (master prompt #3) maps onto the
platform as built (v1.0.0, essentials only). Results: `docs/qa/REPORT.md` (generated) and, at the end,
`docs/qa/FINAL_REPORT.md`. Bugs: `docs/qa/BUGS.md`. Accounts: `docs/qa/ACCOUNTS.md`.

## 1. Commands (inside WSL, in `/home/houdaifa/app`)

| Command | What it does |
|---|---|
| `bash scripts/qa/install-tools.sh` | Once: Mailpit, k6, OWASP ZAP, Playwright browsers, browser libraries (user space, checksum-verified) |
| `bash scripts/qa/setup.sh` | Creates `.env.qa` and the `asr_qa` database, `migrate:fresh --seed` with the full demo data and the QA accounts |
| `bash scripts/qa/up.sh` | Starts MySQL, Mailpit, the web server, a queue worker and the scheduler |
| `bash scripts/qa/down.sh` | Stops them |
| `composer qa` | Runs every automated check and writes `docs/qa/REPORT.md` (exit code 1 if anything fails) |
| `composer qa -- pest e2e` | Runs only the matching steps |

From Windows PowerShell, prefix with `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run`, e.g.
`wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run composer qa`.

| Service | Address |
|---|---|
| Platform (QA) | http://127.0.0.1:8010 |
| Mailpit inbox | http://127.0.0.1:8025 (SMTP 127.0.0.1:1025) |

Logs: `storage/qa/*.log` (services), `storage/qa/logs/<step>.log` (QA steps), `storage/qa/playwright-report`.

## 2. The QA environment

`.env.qa` (from `.env.qa.example`) is production-like: `APP_DEBUG=false`, MySQL 8.4, database sessions, cache and
queue (the Hostinger set-up), full security headers, SSR off (as on Hostinger). The differences: mail goes to
Mailpit, push is off, search engines are told not to index, and the environment is named `qa`, which allows the
demo seeders. Laravel reads `.env.qa` when a command runs with `APP_ENV=qa` (`scripts/qa/env.sh`, `qa_artisan`).
The Pest suite always uses `phpunit.xml` (in-memory SQLite); `composer test:mysql` runs it on MySQL.

## 3. Tools

| Tool | Status | Notes |
|---|---|---|
| Pest, Larastan, Pint, ESLint, Prettier, vue-tsc, `composer audit`, `npm audit` | Installed | |
| Playwright (Chromium, Firefox) + axe-core | Installed | npm dev dependencies `@playwright/test`, `@axe-core/playwright`; Ubuntu 26.04 runs Playwright's Ubuntu 24.04 builds |
| Mailpit | Installed | `~/.local/share/asr-toolchain/qa/bin` |
| k6 | Installed | same folder |
| OWASP ZAP | Installed | `~/.local/share/asr-toolchain/qa/zap`, on the Android JDK |
| Lighthouse | Installed on demand in phase 6 | `npx lighthouse` with Playwright's Chromium |
| Maestro + Android emulator | **Not available** | The emulator needs `/dev/kvm`; the WSL user is not in the `kvm` group and adding it needs `sudo` (owner action, §5) |
| Horizon, Reverb, Meilisearch | **Not applicable** | Not part of the platform (§4) |

## 4. QA plan vs the platform as built

The QA plan was written for a broader product. Rule 2 of the plan forbids new features, so items for features
that do not exist are reported **N/A (not in v1)**, never as passed.

| QA plan item | In the platform | QA treatment |
|---|---|---|
| Queues (Horizon) | Database queue + `queue:work` (Hostinger has no Redis/Supervisor) | Tested with the database queue; Horizon N/A |
| Real time (Reverb: typing, presence, live feed, read receipts) | No WebSockets; pages refresh / poll | N/A |
| Search (Meilisearch, Scout) | SQL search with indexes (migration `add_search_indexes`) | Tested on MySQL incl. Arabic forms; Meilisearch N/A |
| Google sign-in | Not built (not in the v1 scope) | N/A |
| AI features (writing assistant, summaries) | Not built (owner: "no AI") | N/A; checked that no AI provider is called |
| Courses, quizzes, mentorship booking, service-learning reports | Not built | N/A |
| Feature flags | Feature settings (Admin → Settings → Features) | Tested as "feature flags" |
| Messaging (who may message whom, block, report, delete for everyone) | Built | Tested |
| Voice notes, biometric unlock, native offline QR/hours sync in the app | The Android app is a Capacitor shell of the website (offline page only) | N/A; app tested as a shell |
| Web push | Not built (FCM to Android only, off without a Firebase project) | N/A / NOT VERIFIED |
| Backups command | Hosting backups + documented `mysqldump` (deploy.md §5) | Restore test in phase 6 |

## 5. Owner actions that unblock more testing

- **Android emulator for Maestro:** run `sudo usermod -aG kvm houdaifa` once in Ubuntu, then restart WSL
  (`wsl --shutdown`). Or install Android Studio on Windows and run the emulator there.
- **Push:** a Firebase test project (service-account JSON + project id) for FCM delivery tests.
