# ASR platform v1.0.0 — release notes

Release date: 2026-11-18. Université de Ghardaïa × ALGERIANSOR COMMUNITY.

v1.0.0 is the first stable release. It contains the essential features of the 12-phase roadmap (`docs/ROADMAP.md`),
the Android app and the help centre. The full change history is in `CHANGELOG.md`; decisions are in
`docs/decisions.md`; deployment is in `docs/DEPLOYMENT.md`.

## What the platform contains

| Module | Essentials |
|---|---|
| Accounts and security | Registration with consent, e-mail verification, sign-in, two-factor authentication (required for administrators by default), onboarding, profiles, personal-data export, account deletion with delayed purge (Law 18-07). |
| Institutions | Several universities, faculties and departments; data scoped to the member's institution; institution administrators. |
| Public website | Arabic (default, RTL), French and English pages built from sections in Admin → Website: home, about, audiences, impact, events, projects, incubator, talents, news, media kit, FAQ, contact, legal pages; newsletter with double opt-in; consent-based first-party tracking; sitemap, SEO metadata, Open Graph images. |
| Community | Spaces and clubs (open, on request, by invitation), posts (discussion, question with best answer, reflection, resource), polls, two-level comments, reactions, mentions, bookmarks, feed, pinning, reports with a moderation queue, word filter, mute and ban. |
| Messaging and notifications | One-to-one and group conversations with attachments, block and report; notification centre with per-category e-mail preferences; targeted announcements with read confirmation. |
| Events and volunteering | Events with registration, capacity, waiting list, QR ticket and check-in, attendance export, reminders; initiatives with sessions, volunteer sign-up and hours approval; one calendar. |
| Projects and incubator | SRFP projects (submit, rubric review by teachers, decision, support voting); MFI journey (idea → validation → prototype → pitch → launch) with a Lean Canvas, mentors and pitch days. |
| Talents, partners, news, recognition | Talent profiles with visibility levels; partner organisations and agreements; news articles; newsletter sending; points and badges; certificates with a QR code and a public `/verify` page. |
| Admin insights | Database search in every panel, dashboard KPIs and trends, queued XLSX/CSV reports (members, attendance, volunteer hours, projects, certificates). |
| API and Android app | Minimal API `/api/v1` (tokens, devices, notifications); Android app (Capacitor shell over the responsive platform) with push, App Links, uploads, downloads and an offline screen; APK download page `/app`. |
| Help centre | `/help` in three languages: one guide per role, topic guides with FAQs, search, printable quick-start sheets. |

## What each role can do

- **Student** (`/student`): community, messages, notifications, events and volunteering, calendar, SRFP projects and
  the MFI journey, talent profile, achievements and certificates, search, help.
- **Teacher** (`/teacher`): community and spaces they lead, announcements to their spaces, events and check-in,
  initiative supervision and hours approval, project reviews, mentees, pitch-day juries.
- **Graduate**: nobody registers as an alumnus; an administrator graduates a student, who keeps the account with the
  alumni status.
- **Institution administrator** (`/admin`, scoped to one institution): members, moderation, announcements, events,
  projects, reports and exports for that institution.
- **Platform administrator** (`/admin`): everything above for all institutions, plus the website, company profile,
  news, newsletter, partners and agreements, recognition, app releases, roles and permissions, settings.
- **Partner** (`/partner`, after an approved "Become a partner" application on the public site): organisation profile,
  agreements and signed copies, talent directory.

The permission matrix is generated in `docs/permissions.md` (`php artisan asr:permissions-matrix --check`).

## Known limitations

- **MySQL 8.4 never ran the suite.** Development and tests use SQLite; the MySQL statements were reviewed with a
  pretend connection only. Run the full test suite and `migrate:fresh --seed` on MySQL 8 before going live.
- **Redis, queue worker and scheduler** were not run as services locally (no sudo). They are standard Laravel setups,
  but untested here.
- **No real-browser or emulator testing.** UI checks are Pest/Livewire tests, SSR builds and the curl smoke test. The
  Android device checklist in `docs/mobile.md` §10 is still open.
- **Lighthouse not measured.** Performance budgets for JavaScript and CSS size pass (`scripts/budgets.mjs`); the
  Lighthouse scores were never measured.
- **Search** uses the database (`LIKE`): no Arabic diacritic or hamza folding, case folding follows the collation, no
  relevance ranking.
- **Content Security Policy** allows `'unsafe-inline'` and `'unsafe-eval'` for scripts, which Livewire and Alpine in
  the Filament panels need.
- **To confirm by the owner:** Firebase project (push stays off without it), Google Play account, Android app id
  `dz.univghardaia.asr`, production host, keystore DN.
- **The upload keystore exists only on the build machine** (`~/.local/share/asr-toolchain/android/keys/`). It has no
  backup yet.
- iOS is out of scope; the Android app needs the network (offline screen only).
- Company and university facts are still `[TO FILL]` placeholders (`docs/CONTENT_TO_FILL.md`); they are hidden in
  production, but the sections that need them stay incomplete.

## Owner's to-do list

1. Fill the company profile, the university logo and website, and the facts listed in `docs/CONTENT_TO_FILL.md`;
   `php artisan asr:content-check --fail` must exit 0.
2. Provide the production server (MySQL 8, Redis, PHP 8.5, nginx, HTTPS) and follow `docs/DEPLOYMENT.md`.
3. Create a git remote so the CI jobs (MySQL 8.4 suite, Lighthouse) can run, and fix what they report.
4. Back up the upload keystore and its properties file in two separate offline places (`docs/mobile.md` §6).
5. Confirm the app id and the production host; create the Firebase project and set `ASR_FCM_CREDENTIALS` and
   `ASR_FCM_PROJECT_ID`; rebuild the APK/AAB with `google-services.json`.
6. Open a Google Play developer account, upload the AAB to internal testing, enrol in Play App Signing, then set
   `ASR_ANDROID_SHA256` to both fingerprints.
7. Run the Android device checklist (`docs/mobile.md` §10) and a manual browser pass of each panel in Arabic, French
   and English, light and dark.
8. Set up mail (SPF, DKIM). Demo accounts are seeded only in demo environments; create the first platform
   administrator by hand (`docs/DEPLOYMENT.md` §4) and enable its two-factor authentication.
9. Support contact for members: [TO FILL].
