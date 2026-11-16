# Architecture decision log

Decisions and deviations from the spec of record (`docs/spec/master-prompt.md`) and the phase contracts
(`docs/architecture/phase-*-contract.md`). Each entry records the context, the decision and its consequences.
New entries are appended; a superseded decision keeps its entry and links to the one that replaces it.

Status values: **accepted** (in force), **deferred** (decided, applies in a later phase), **superseded**.

| # | Decision | Status |
|---|---|---|
| [001](#adr-001--user-space-toolchain-because-sudo-was-not-available) | User-space toolchain because sudo was not available | accepted |
| [002](#adr-002--sqlite-in-development-until-mysql-and-redis-are-installed) | SQLite in development until MySQL and Redis are installed | accepted |
| [003](#adr-003--redis-horizon-reverb-scout-and-meilisearch-wait-for-their-phases) | Redis, Horizon, Reverb, Scout and Meilisearch wait for their phases | deferred |
| [004](#adr-004--effective-php-minimum-is-84) | Effective PHP minimum is 8.4 | accepted |
| [005](#adr-005--one-login-fortify--inertia-no-filament-auth-pages) | One login (Fortify + Inertia), no Filament auth pages | accepted |
| [006](#adr-006--shield-with-explicit-admin-permissions-no-gate-bypass) | Shield with explicit admin permissions, no gate bypass | accepted |
| [007](#adr-007--translatable-content-spatie-translatable--solution-forest-translate-field) | Translatable content: spatie translatable + solution-forest Translate field | accepted |
| [008](#adr-008--interface-falls-back-to-english-content-falls-back-to-arabic) | Interface falls back to English, content falls back to Arabic | accepted |
| [009](#adr-009--inertia-v2-stays-pinned) | Inertia v2 stays pinned | accepted |
| [010](#adr-010--typescript-59) | TypeScript 5.9 | accepted |
| [011](#adr-011--lucidevue-instead-of-lucide-vue-next) | @lucide/vue instead of lucide-vue-next | accepted |
| [012](#adr-012--qr-codes-without-simplesoftwareiosimple-qrcode) | QR codes without simplesoftwareio/simple-qrcode | deferred (Phase 6) |
| [013](#adr-013--self-hosted-fonts-and-local-avatars) | Self-hosted fonts and local avatars | accepted |
| [014](#adr-014--algerian-month-names-carbon-ar_dz) | Algerian month names (Carbon `ar_DZ`) | accepted |
| [015](#adr-015--fortify-passkeys-table-kept-feature-disabled) | Fortify passkeys table kept, feature disabled | accepted |
| [016](#adr-016--avatar-originals-on-the-private-disk) | Avatar originals on the private disk | accepted |
| [017](#adr-017--impersonation-without-lab404laravel-impersonate) | Impersonation without lab404/laravel-impersonate | accepted |
| [018](#adr-018--trusted-proxies-and-hosts) | Trusted proxies and hosts | accepted |
| [019](#adr-019--university-e-mail-domains) | University e-mail domains | accepted |
| [020](#adr-020--framework-translations-reviewed-by-hand) | Framework translations reviewed by hand | accepted |
| [021](#adr-021--javascript-linting-without-eslintjs) | JavaScript linting without @eslint/js | accepted |
| [022](#adr-022--translation-and-rtl-quality-gates) | Translation and RTL quality gates | accepted |
| [023](#adr-023--continuous-integration-on-mysql-and-sqlite) | Continuous integration on MySQL and SQLite | accepted |
| [024](#adr-024--panel-access-chain-and-livewire-requests) | Panel access chain and Livewire requests | accepted |
| [025](#adr-025--two-factor-authentication-required-for-the-admin-role-only) | Two-factor authentication required for the admin role only | accepted |
| [026](#adr-026--navigation-groups-with-per-request-labels) | Navigation groups with per-request labels | accepted |
| [027](#adr-027--language-switch-and-locale-resolution) | Language switch and locale resolution | accepted |
| [028](#adr-028--colour-scheme-stored-under-filamentthememode) | Colour scheme stored under `filament:theme:mode` | accepted |
| [029](#adr-029--brand-colours-palettes-and-accessible-buttons) | Brand colours, palettes and accessible buttons | accepted |
| [030](#adr-030--shared-theme-layout-and-language-switcher-placement) | Shared theme, layout and language switcher placement | accepted |
| [031](#adr-031--server-side-rendering-without-the-render-option-of-createinertiaapp) | Server-side rendering without the `render` option of createInertiaApp | accepted |
| [032](#adr-032--authentication-details-throttling-redirects-and-legal-pages) | Authentication details: throttling, redirects and legal pages | accepted |
| [033](#adr-033--onboarding-wizard-semantics) | Onboarding wizard semantics | accepted |
| [034](#adr-034--account-deletion-soft-delete-then-purge) | Account deletion: soft delete, then purge | accepted |
| [035](#adr-035--account-status-changes-only-through-audited-actions) | Account status changes only through audited actions | accepted |
| [036](#adr-036--dashboard-widgets-authorised-by-policies) | Dashboard widgets authorised by policies | accepted |
| [037](#adr-037--settings-pages-access-forms-uploads-and-audit) | Settings pages: access, forms, uploads and audit | accepted |
| [038](#adr-038--one-phone-number-rule-algerian-mobiles) | One phone number rule: Algerian mobiles | accepted |
| [039](#adr-039--test-environment-ssr-off-asset-version-cross-module-journeys) | Test environment: SSR off, asset version, cross-module journeys | accepted |
| [040](#adr-040--static-analysis-scope-and-octane-checks) | Static analysis scope and Octane checks | accepted |

---

## ADR-001 — User-space toolchain because sudo was not available

- **Status:** accepted · Phase 1 · 2026-11-16
- **Context:** the development machine is WSL Ubuntu 26.04 and the build agents had no sudo, so apt packages
  (PHP, MySQL, Redis) could not be installed.
- **Decision:** PHP 8.5.12 (Herd Lite static build with intl, gd, imagick, pdo_mysql, pdo_sqlite, redis, zip, bcmath,
  exif, pcntl…), Composer 2.11.2 and Node 26.13.1 LTS live in `~/.local/share/asr-toolchain`. Shell startup files are
  never modified: `bash scripts/run <command>` runs a command with the toolchain on PATH, and
  `source scripts/toolchain-env.sh` prepares an interactive shell. From PowerShell:
  `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run php artisan test --compact`.
- **Consequences:** nothing needs root to develop or test. `scripts/setup-wsl.sh` is provided for the user to run with
  sudo when the production-like stack (system PHP, MySQL 8.4, Valkey/Redis, Meilisearch, Chromium libraries,
  Supervisor) is wanted; `toolchain-env.sh` is a no-op when the toolchain directory does not exist.

## ADR-002 — SQLite in development until MySQL and Redis are installed

- **Status:** accepted · Phase 1
- **Context:** MySQL 8 and Redis are the production targets (master prompt §2) but are not installed (ADR-001).
- **Decision:** development uses SQLite (`database/database.sqlite`) with database-backed sessions, cache and queues;
  the test suite uses in-memory SQLite (`phpunit.xml`). The schema avoids engine-specific features, and CI also runs
  the whole Pest suite against MySQL 8.4 (ADR-023), so MySQL incompatibilities surface early.
- **How to switch:** run `sudo bash scripts/setup-wsl.sh`, copy the `.env` lines it prints (`DB_CONNECTION=mysql`,
  `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, then `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`,
  `SESSION_DRIVER=redis`), and run `bash scripts/run php artisan config:clear` and
  `bash scripts/run php artisan migrate --seed`. Going back to SQLite only needs the `.env` lines restored.

## ADR-003 — Redis, Horizon, Reverb, Scout and Meilisearch wait for their phases

- **Status:** deferred · install with the phase that needs them
- **Context:** the master prompt pins Redis + Horizon (queues), Reverb + Echo (real time) and Scout + Meilisearch
  (search). Phase 1 needs none of them, and installing them early adds services to run and configure.
- **Decision:** Phase 1 runs on the framework's database drivers (cache, queue, session) and the `log` broadcaster.
  Reverb and Echo arrive with messaging (Phase 4), Horizon with the first heavy queues (Phase 4–5), Scout with
  Meilisearch in the search phase (Phase 10, database driver in development). Verified compatible versions are listed
  in `docs/stack-compatibility.md`.
- **Consequences:** `.env.example` documents only the variables in use; each phase adds its own. `scripts/setup-wsl.sh`
  already installs Valkey/Redis and Meilisearch so the switch is a configuration change.

## ADR-004 — Effective PHP minimum is 8.4

- **Status:** accepted · Phase 1
- **Context:** `composer.json` still declares `"php": "^8.3"` (master prompt: "PHP 8.3+"), but spatie/laravel-translatable
  6.15, spatie/laravel-activitylog 5.1 and spatie/laravel-sluggable 6.0 require PHP ^8.4, and so does Pest 5.
- **Decision:** PHP 8.4 is the real minimum; development and CI run PHP 8.5.
- **Consequences:** production servers need PHP ≥ 8.4 (8.5 recommended, the version tested). The `require.php` constraint
  should be raised to `^8.4` so Composer states it (requested from the orchestrator: B6 only edits the scripts of
  composer.json).

## ADR-005 — One login (Fortify + Inertia), no Filament auth pages

- **Status:** accepted · Phase 1 (contract §3, §5)
- **Context:** three Filament panels (`/admin`, `/teacher`, `/student`) would each get their own login, registration and
  password-reset pages, while the master prompt asks for a single login at `/login` that sends each member to the
  right panel.
- **Decision:** Fortify provides every auth flow with Inertia pages (login, registration, password reset, e-mail
  verification, two-factor challenge, password confirmation). The panels register no auth pages; unauthenticated panel
  requests redirect to `route('login')`, and after sign-in `User::homeUrl()` picks the destination (verification notice,
  pending page or home panel). Panel access is enforced by `EnsureUserCanAccessPanel`, `canAccessPanel()` and, for
  administrators, `EnsureTwoFactorIsConfigured`.
- **Consequences:** one place to style, translate and rate-limit authentication. No `filament.*.auth.login` routes exist;
  the Filament profile page only edits the profile.

## ADR-006 — Shield with explicit admin permissions, no gate bypass

- **Status:** accepted · Phase 1 (contract §2)
- **Context:** Filament Shield can make a "super admin" pass every check through `Gate::before`. Policies also hold
  business rules (an administrator must not delete or impersonate their own account).
- **Decision:** `config/asr-permissions.php` is the single source of truth for permission names (Shield's
  `{Action}:{Subject}` format) and role grants. The `admin` role holds every permission explicitly (the seeder syncs
  them); there is no `Gate::before` bypass (`define_via_gate` is false) and policies use `checkPermissionTo()`.
  `policies.generate` is off so `shield:generate` cannot overwrite the hand-written policies.
- **Consequences:** business rules bind administrators too. Every new permission must be added to the config and the
  seeder re-run; `php artisan asr:permissions-matrix` regenerates `docs/permissions.md` and CI fails when it is stale.

## ADR-007 — Translatable content: spatie translatable + solution-forest Translate field

- **Status:** accepted · Phase 1
- **Context:** content fields (faculty names, causes, later news and initiatives) need Arabic, French and English values.
  The official `filament/spatie-laravel-translatable-plugin` is abandoned; its official successor is
  `lara-zeus/spatie-translatable` (2.0.1).
- **Decision:** models use `spatie/laravel-translatable` 6.15 (JSON columns, Arabic required). Filament forms use
  `solution-forest/filament-translate-field` 3.1 (`Translate` component, one tab per locale), which edits all locales in
  one form instead of a locale switcher.
- **Consequences:** if the Translate field stops being maintained, `lara-zeus/spatie-translatable` is the drop-in
  alternative at the resource level; the data format (spatie JSON) stays the same.

## ADR-008 — Interface falls back to English, content falls back to Arabic

- **Status:** accepted · Phase 1 (contract §1.3)
- **Decision:** `APP_FALLBACK_LOCALE=en`, so a vendor or interface string missing in a locale shows English rather than
  a raw key. Translatable content falls back to Arabic, then to any filled translation
  (`Translatable::fallback(fallbackLocale: 'ar', fallbackAny: true)` in `AppServiceProvider`), because Arabic is the
  required content language. Settings values (`translated()`) also fall back to Arabic.
- **Consequences:** application strings must exist in all three locales; the I18n quality gates (ADR-022) enforce it.

## ADR-009 — Inertia v2 stays pinned

- **Status:** accepted · Phase 1
- **Context:** inertia-laravel 3.7.0 and @inertiajs/vue3 3.11.0 exist; the spec and the contract require Inertia v2.
- **Decision:** stay on inertia-laravel 2.0.28 and @inertiajs/vue3 2.3.x for Phase 1–2.
- **Consequences:** v2 features (deferred props, prefetching, polling, infinite scroll, history encryption) are available.
  Moving to v3 is a dedicated task once the public site is stable.

## ADR-010 — TypeScript 5.9

- **Status:** accepted · Phase 1
- **Context:** TypeScript 7.0.2 is the latest release, but typescript-eslint 8.72 supports TypeScript < 6.1.
- **Decision:** `typescript ~5.9.3` with vue-tsc 3.3.
- **Consequences:** upgrade TypeScript together with a typescript-eslint release that supports it.

## ADR-011 — @lucide/vue instead of lucide-vue-next

- **Status:** accepted · Phase 1
- **Context:** the master prompt names `lucide-vue-next`, which is deprecated (1.0.0) in favour of `@lucide/vue`.
- **Decision:** use `@lucide/vue` (1.73). Directional icons (arrows, chevrons) are mirrored in RTL.

## ADR-012 — QR codes without simplesoftwareio/simple-qrcode

- **Status:** deferred · decide in Phase 6 (event check-in, certificate verification)
- **Context:** simplesoftwareio/simple-qrcode 4.2.0 (2021) requires bacon/bacon-qr-code ^2, while Fortify requires
  bacon/bacon-qr-code ^3 (two-factor QR codes), so it cannot be installed.
- **Decision:** generate QR codes with bacon/bacon-qr-code 3.1 directly (already installed through Fortify, SVG output)
  or chillerlan/php-qrcode 6.0 if raster formats or logos are needed. endroid/qr-code 6.2 is excluded for now because it
  requires PHP ^8.5 (ADR-004).

## ADR-013 — Self-hosted fonts and local avatars

- **Status:** accepted · Phase 1 (golden rule 10, Law 18-07)
- **Context:** Google Fonts, Bunny Fonts and avatar services (Filament's default uses ui-avatars.com) send each
  visitor's IP address and browsing data to a third party.
- **Decision:** IBM Plex Sans Arabic, Inter (variable) and Amiri are bundled with @fontsource and served by Vite; Filament
  uses a local initials avatar provider (`App\Filament\AvatarProviders`) that renders an SVG data URI. No analytics.
- **Consequences:** no third-party request on any page. New fonts or icons must be bundled the same way.

## ADR-014 — Algerian month names (Carbon `ar_DZ`)

- **Status:** accepted · Phase 1 (master prompt §10)
- **Decision:** `App\Enums\Locale::carbonLocale()` maps Arabic to Carbon's `ar_DZ`, so dates read with the month names
  used in Algeria: جانفي، فيفري، مارس، أفريل، ماي، جوان، جويلية، أوت، سبتمبر، أكتوبر، نوفمبر، ديسمبر (Gregorian
  calendar). `SetLocale` applies it on every request; the timezone defaults to `Africa/Algiers`.

## ADR-015 — Fortify passkeys table kept, feature disabled

- **Status:** accepted · Phase 1 (contract §5)
- **Decision:** the passkeys migration published with Fortify stays, but `Features::passkeys()` is not enabled. Login
  uses password + optional TOTP two-factor authentication (mandatory for administrators).
- **Consequences:** passkeys can be switched on later without a schema change.

## ADR-016 — Avatar originals on the private disk

- **Status:** accepted · Phase 1 (deviation from contract §1.3)
- **Context:** the contract stores avatars on the public disk. Originals can carry EXIF/GPS metadata and medialibrary
  paths are guessable.
- **Decision:** the original upload goes to the private `local` disk; the `thumb` (128×128) and `preview` (512×512) WebP
  conversions, re-encoded without metadata, go to the `public` disk and are generated synchronously, so a clean
  thumbnail exists as soon as the upload is saved. Until then the initials avatar is shown.

## ADR-017 — Impersonation without lab404/laravel-impersonate

- **Status:** accepted · Phase 1 (deviation from contract §1.3)
- **Context:** the contract lists the `Lab404\Impersonate\Models\Impersonate` trait, but lab404/laravel-impersonate is not
  installed and stechstudio/filament-impersonate 5.7 does not depend on it.
- **Decision:** `User` implements `canImpersonate()` (permission `Impersonate:User`) and `canBeImpersonated()` (not an
  administrator, active account); the Filament action calls them.

## ADR-018 — Trusted proxies and hosts

- **Status:** accepted · Phase 1 (trusted hosts added after the Phase 1 review)
- **Context:** ignoring X-Forwarded-Host was not enough: the Host header itself was never checked, so
  `POST /forgot-password` sent with a forged Host e-mailed a genuine reset link pointing to that host.
- **Decision:** only 127.0.0.1 and ::1 are trusted proxies (X-Forwarded-For/Port/Proto); X-Forwarded-Host is not trusted.
  `bootstrap/app.php` also enables `TrustHosts` with a single anchored pattern, the exact host of `APP_URL`: outside the
  local and testing environments any other host, subdomains included, is answered with 400 before a route runs, and an
  `APP_URL` without a host refuses every request instead of trusting all of them.
- **Consequences:** the production `APP_URL` must be the public origin. A `www.` alias or a second host name needs an
  Nginx redirect, or an anchored pattern such as `^asr\.example\.dz$` added in `bootstrap/app.php` (never a bare host
  name: Symfony matches it unanchored). Health checks must send the public host (`/up` answers 400 to any other). A load
  balancer on another host must be added to the trusted proxies at deployment time.

## ADR-019 — University e-mail domains

- **Status:** accepted · Phase 1 (deviation from contract §4)
- **Decision:** the registration domain whitelist (off by default) lists both `univ-ghardaia.dz` and
  `univ-ghardaia.edu.dz`, because the university's live domain is `univ-ghardaia.edu.dz`. Demo accounts keep
  `@univ-ghardaia.dz` as the contract fixes.

## ADR-020 — Framework translations reviewed by hand

- **Status:** accepted · Phase 1
- **Context:** the Arabic and French files installed by laravel-lang (validation, auth, passwords, pagination, actions,
  http-statuses, `lang/{ar,fr}.json`) contained calques, typos and errors (for example `ﻻ` written with a presentation-form
  ligature, "خطأ في الإستضافة" for *Server Error*, a `mimes` message without its field name, French `Déposer` for *File*).
- **Decision:** the files were reviewed for natural Modern Standard Arabic and French. Arabic validation messages avoid
  counted nouns ("يجب ألّا يقل عدد أحرف حقل :attribute عن :min.") so they stay grammatical for any number. Validation
  attribute names include the application's field labels from `lang/*/models.php` (merged into `validation.attributes`),
  so messages never show a raw English field name in Arabic. `lang/en` received `actions.php` and `http-statuses.php` so
  every locale ships the same files.
- **Consequences:** do not run `php artisan lang:update` or `lang:reset`: laravel-lang would overwrite the reviewed
  values and flatten the `models.php` merge. Pull upstream additions by hand and run the I18n tests.

## ADR-021 — JavaScript linting without @eslint/js

- **Status:** accepted · Phase 1
- **Context:** ESLint 10 no longer ships `@eslint/js` (`eslint:recommended`) or `globals`, and neither is a dependency
  of the project (dependencies are fixed).
- **Decision:** `eslint.config.js` (flat config) combines eslint-plugin-vue `flat/recommended`,
  `@vue/eslint-config-typescript` (`withVueTs` + `vueTsConfigs.recommended`, `<script lang="ts">` required),
  the core rules of `eslint:recommended` that TypeScript does not already enforce (listed explicitly), and
  `eslint-config-prettier` last. `vue/no-bare-strings-in-template` enforces golden rule 3 (no hardcoded interface text).
  Prettier (`.prettierrc.json`) uses prettier-plugin-tailwindcss with `resources/css/app.css` as the Tailwind stylesheet.
- **Consequences:** if `@eslint/js` is added later, replace the explicit core rule list with `js.configs.recommended`.

## ADR-022 — Translation and RTL quality gates

- **Status:** accepted · Phase 1
- **Decision:** Pest tests in `tests/Feature/I18n` fail the build when: an application translation group differs between
  ar, fr and en (keys, empty values, placeholders); a framework group misses an English line; the vue-i18n catalogues
  (`resources/js/i18n/locales/{ar,fr,en}.json`) differ or contain an unescaped `@`; an Arabic catalogue is not mostly
  written in Arabic script (85 % heuristic); a Vue, TypeScript or Blade template uses physical-direction styling (`ml-`,
  `pr-`, `left-`, `text-right`, `border-l`, `rounded-tr`, `margin-left:`…). The RTL guard reports `file:line` with the
  logical replacement and has an explicit allowlist (path → class → reason); classes scoped with `rtl:`/`ltr:` pass.
- **Consequences:** the gates run with the rest of the suite (`composer test`, CI). Detector logic is unit-tested in
  `tests/Unit/I18n`.

## ADR-023 — Continuous integration on MySQL and SQLite

- **Status:** accepted · Phase 1
- **Decision:** `.github/workflows/ci.yml` runs two jobs on every push to `main` and every pull request: a full job
  (PHP 8.5, Node 26, MySQL 8.4 service: Composer and npm installs, client + SSR build, Pint, Larastan level 6, ESLint,
  Prettier, vue-tsc, the permissions matrix check and Pest against MySQL) and a fast job (Pest on in-memory SQLite).
  Composer and npm downloads are cached. Locally, `composer ci` runs the PHP part (Pint, Larastan, Pest).

## ADR-024 — Panel access chain and Livewire requests

- **Status:** accepted · Phase 1 (contract §3)
- **Decision:** `EnsureUserCanAccessPanel` runs first in every panel's auth middleware, before Filament's `Authenticate`;
  `bootstrap/app.php` prepends it to the middleware priority list (otherwise Laravel's priority sorting moves
  `Authenticate`, an `AuthenticatesRequests` middleware, ahead of it and answers 403 before the sign-out logic). The auth
  middleware is registered as Livewire persistent middleware, so Livewire updates re-run the access, 2FA and onboarding
  checks. A deleted account's stale session is detected (`$guard->id()` without a user) and signed out with a message.
  A wrong panel redirects to the member's `homeUrl()` with a translated notification; when the member's own home panel
  refuses them (e.g. a media-cell-only member whose role lost `Access:AdminPanel`) the answer is 403, not a loop.
  Sign-out reasons are flashed as `error` for the Inertia login page; in-panel redirects use Filament notifications.

## ADR-025 — Two-factor authentication required for the admin role only

- **Status:** accepted · Phase 1 (master prompt §5.1, contract §3)
- **Decision:** `EnsureTwoFactorIsConfigured` (admin panel, `ASR_ADMIN_2FA_REQUIRED`, default true) applies to the `admin`
  role; media cell members using `/admin` are not forced (the spec says "2FA mandatory for admins"). "Configured" means a
  secret **and** `two_factor_confirmed_at`, independent of Fortify's confirm flag. The Security page and logout stay
  reachable. The seeded `admin@univ-ghardaia.dz` has no 2FA: on first sign-in it is confined to the Security page until it
  scans the QR code (or a developer sets `ASR_ADMIN_2FA_REQUIRED=false` locally).

## ADR-026 — Navigation groups with per-request labels

- **Status:** accepted · Phase 1
- **Decision:** `App\Filament\Navigation\NavigationGroup` is a string-backed enum without icons (Filament forbids icons on
  both a group and its items). The admin panel registers Filament `NavigationGroup` objects keyed by case name with label
  closures instead of `->navigationGroups(NavigationGroup::class)`, which would call `getLabel()` once at boot and freeze
  the labels in the boot-time locale. Resources must use the enum (`NavigationGroup::Members`), never the translated
  label string, or a duplicate group appears.

## ADR-027 — Language switch and locale resolution

- **Status:** accepted · Phase 1 (contract §3, master prompt §10)
- **Decision:** `SetLocale` resolves member preference → session → `Accept-Language` → `Locale::default()` (config
  `app.locale`, `ar`). `GET /locale/{locale}` accepts ar/fr/en only (404 otherwise), stores the choice in the session and on
  the member, and goes back to the Referer or the session's previous URL only when it is the same scheme, host and port
  and not another `/locale/` URL (open redirects refused); Inertia visits get a 409 location response so `lang`/`dir`
  change with a full page load. The `/` route is named `home`.

## ADR-028 — Colour scheme stored under `filament:theme:mode`

- **Status:** accepted · Phase 1 (deviation from contract §5)
- **Context:** the contract says `localStorage.theme`; Filament 5 stores the scheme under `filament:theme:mode`
  (`light`, `dark`, `system`).
- **Decision:** the early script of `resources/views/app.blade.php` and `useTheme()` read `filament:theme:mode` first, fall
  back to `theme`, and write both, so the public site and the three panels follow one preference.

## ADR-029 — Brand colours, palettes and accessible buttons

- **Status:** accepted · Phase 1 (contract §6)
- **Decision:** `App\Support\Brand\Palette` mirrors the contract tokens. Colours chosen in BrandingSettings regenerate the
  primary, secondary and accent scales in OKLCH (`PaletteGenerator`), pinned at their anchor steps (600, 700, 500); scales are
  memoised per process by value (deterministic, Octane-safe) rather than in the cache store. The panels receive them via
  `BrandColors::forFilament()` (success = secondary, warning = accent, danger = red, info = sky); the public site's root
  view prints `BrandColors::cssVariables()` (only the changed scales) after the Vite assets. Filament's own shade
  selection left some solid buttons below 4.5:1 with these palettes, so `AccessibleButtonComponent` (bound in place of
  Filament's `ButtonComponent`, its documented extension point) picks shades by exact WCAG contrast in light and dark mode.
  The admin dashboard charts take their colours from the same palettes (`ChartPalette`).

## ADR-030 — Shared theme, layout and language switcher placement

- **Status:** accepted · Phase 1
- **Decision:** one Filament theme (`resources/css/filament/theme.css`) for the three panels imports the brand tokens
  **before** Filament's theme, so Filament's runtime mappings (`--color-primary-*`, `--color-gray-*`, `--font-sans`) win
  inside the panels while secondary, accent, sand, ink, radii and shadows come from the tokens; Tailwind `--radius-xl` and
  `--radius-lg` are remapped to the brand radii. The desktop sidebar is white (gray-500 labels reach AA on white, not on
  sand). The language switcher is a row of the user menu (render hook after "Profile"), also shown in the simple layout of
  the onboarding page; the partnership credit sits at the sidebar foot. The student panel uses top navigation and the
  teacher sidebar collapses on desktop. Initials avatars are SVG data URIs, so a future CSP needs `img-src data:`.

## ADR-031 — Server-side rendering without the `render` option of createInertiaApp

- **Status:** accepted · Phase 1 (found during integration)
- **Context:** with @inertiajs/vue3 2.3.29 and Vue 3.5.45, `createInertiaApp({ render: renderToString })` passes the
  asynchronous result of `render(app)` as the root element's `innerHTML`, which Vue's server renderer stringifies: every
  SSR page body was `<div id="app" data-page="…">[object Promise]</div>` (client rendering took over silently).
- **Decision:** `resources/js/ssr.ts` sets the Vue app up through createInertiaApp (without `render`), renders it with
  `renderToString`, then renders the same `<div id="app" data-page="…">` wrapper with the resolved markup and returns the
  `<Head>` elements collected by `onHeadUpdate`. The output matches Inertia's own format.
- **Consequences:** revisit when Inertia or Vue changes this code path (or when moving to Inertia v3, ADR-009). The smoke
  test checks that `/`, `/login`, `/register` and `/account/pending` contain server-rendered markup.

## ADR-032 — Authentication details: throttling, redirects and legal pages

- **Status:** accepted · Phase 1 (contract §5)
- **Decision:** Fortify does not throttle registration or reset-link requests, so `throttle:registration` and
  `throttle:password-reset-link` are added to those routes; throttled forms redirect back with a translated error instead
  of a 429 page. Refusal messages for suspended, rejected or deleted accounts appear only after a correct password, inside a
  Timebox. Inertia redirects that land in a panel, on `/dashboard` or on another host become Inertia location responses
  (the panel HTML must not open inside Inertia's modal). Signing out of a panel lands on `/`. `/privacy` and `/terms` are
  Phase 1 summaries written from the spec and Law 18-07, to be validated by the university's legal staff.
  `NewTeacherAwaitingApproval` is also sent for staff members while `staff_require_approval` is on. Top-level Inertia page
  props are camelCase (ESLint `vue/prop-name-casing`); shared props stay snake_case.

## ADR-033 — Onboarding wizard semantics

- **Status:** accepted · Phase 1 (master prompt §5.1)
- **Decision:** the 4-step wizard uses Filament's simple layout. Step 3 ("join 3 suggested spaces") is an honest preview
  until Spaces exist (Phase 3). "Skip" sets `onboarded_at` and saves nothing else (the confirmation says so); members who
  already finished are sent to their hub. The first-action cards save the wizard and open an allow-listed destination
  (profile, security, the hub's programme card).

## ADR-034 — Account deletion: soft delete, then purge

- **Status:** accepted · Phase 1 (master prompt §12, Law 18-07)
- **Decision:** deleting one's account (Privacy page, password + typed e-mail, refused for the last active administrator
  under a cache lock) soft-deletes it, revokes its tokens and rotates the remember token. `asr:purge-deleted-accounts`
  (scheduled daily at 03:15, `onOneServer`, `withoutOverlapping`) erases accounts deleted more than
  `ASR_ACCOUNT_PURGE_AFTER_DAYS` (30) days ago: photo files, tokens, notifications, sessions, reset tokens, the activity
  entries about the member, and the causer of the member's own entries is set to null. An administrator's permanent
  deletion in the users resource (single and bulk) goes through the same `PurgeDeletedAccount` action.
- **Consequences:** production needs the scheduler cron (`php artisan schedule:run` every minute). A deleted account keeps
  its e-mail (unique) until the purge.

## ADR-035 — Account status changes only through audited actions

- **Status:** accepted · Phase 1
- **Decision:** on the user edit form the status is read-only; approve, reject (reason required), suspend (reason
  required) and reactivate (optional note) go through `AccountStatusWorkflow`, which writes one semantic activity entry
  (`approved`, `rejected`, `suspended`, `reactivated`) and notifies the member for approve/reject (queued after commit,
  database + mail, member's language). Role, media-cell and verification changes are logged as `access_updated`;
  impersonation start/end are logged. An account created without a password receives a password link, so administrators
  never handle member passwords. Administrators cannot change their own primary role or verification, or suspend
  themselves.

## ADR-036 — Dashboard widgets authorised by policies

- **Status:** accepted · Phase 1
- **Decision:** the admin dashboard widgets are shown according to `UserPolicy::viewAny` (and `Approve:User` for pending
  approvals); media cell members see a welcome card. They are excluded from Shield's widget permissions
  (`config/filament-shield.php`), so the role editor offers exactly the permissions of `config/asr-permissions.php`
  (an integration test enforces the equality). KPIs count active accounts; sparklines approximate growth by registration
  month because there is no status history yet.

## ADR-037 — Settings pages: access, forms, uploads and audit

- **Status:** accepted · Phase 1 (contract §4)
- **Decision:** settings pages check `View:<PageClass>` themselves and fail closed (Shield's `HasPageShield` allows access
  when a page is not discovered). Translatable values use one Arabic/French/English input per language side by side
  (validation errors cannot hide in a closed tab); Arabic is required. Logos accept PNG/WebP/JPEG (no SVG on the public
  disk), the favicon a square PNG; uploads are stored as uploaded (no EXIF stripping: administrators upload public brand
  images); replaced files are deleted after the save commits. Every change writes one activity entry (log `settings`,
  group in `properties.group`, encrypted values redacted), shown in the activity log under "Settings · <group>" with the
  page's field labels. The contrast badge checks the pairs the theme renders (white on primary-600 and secondary-700, ink on
  accent-500).

## ADR-038 — One phone number rule: Algerian mobiles

- **Status:** accepted · Phase 1 (found during integration)
- **Context:** registration accepted mobiles and landlines, while the profile page and the admin user form accepted
  mobiles only (and the admin form did not normalise spaces): a member who registered with a landline could not save
  their profile, and an administrator could not save that member.
- **Decision:** `App\Rules\AlgerianPhoneNumber` is the single rule (`PATTERN`, `normalize()`, `normalizeOrNull()`):
  05/06/07 + 8 digits, typed with spaces, dots, dashes, parentheses, `+213`/`00213` or Arabic-Indic digits, stored as
  `0XXXXXXXXX`. Registration, the profile page and the admin user form all use it, matching the contract's seed data and
  the forms' helper texts.

## ADR-039 — Test environment: SSR off, asset version, cross-module journeys

- **Status:** accepted · Phase 1
- **Decision:** `phpunit.xml` sets `INERTIA_SSR_ENABLED=false`, so tests never call a running SSR service. Inertia answers a
  GET visit without the current asset version with 409 once `public/build/manifest.json` exists, so tests that simulate
  Inertia visits send `inertiaHeaders()` (tests/Pest.php: `X-Inertia` + `X-Inertia-Version`) and pass with or without a
  build (CI builds first). Cross-module journeys (student, teacher approval, admin 2FA, branding, registration settings,
  language switch, media cell, module contracts) live in `tests/Feature/Integration`. Where a journey needs a new request
  lifecycle in the same test (Filament boots a panel and builds its colour registry once per request), it forgets the
  scoped instances and resolved facades, as PHP-FPM and Octane do.

## ADR-040 — Static analysis scope and Octane checks

- **Status:** accepted · Phase 1
- **Decision:** `phpstan.neon` also analyses `bootstrap/app.php` and `bootstrap/providers.php` (middleware priority, trusted
  proxies) and enables Larastan's `checkOctaneCompatibility` (master prompt §13, Octane-ready code). Level 6 is kept.
- **Related safeguards (AppServiceProvider):** outside production, lazy loading and silently discarded attributes throw;
  in production, destructive database commands (`migrate:fresh`, `db:wipe`…) and Shield's generators
  (`shield:setup`, `shield:generate`…) are prohibited.

## Phase 1 review fixes

Decisions and behaviour changes made while fixing the Phase 1 review findings (2026-11-16). One line each; the
detailed rationale is in the code docblocks and the tests named after each behaviour. ADR-018 (trusted hosts) was
rewritten in place and is not repeated here.

**Privacy and accounts**

- Account purge (ADR-034) also erases the database notifications other members received about the account (today the administrators' `NewTeacherAwaitingApproval` entries, matched by type and the account UUID, stored as `viewData.member_uuid`); `PurgeDeletedAccount` refuses an account that is not soft-deleted (`LogicException`).
- Right-of-access export (format still `asr-personal-data/1`): adds `status_reason`, `status_changed_at`, `approved_at`, the `reason` of decisions about the member and a `notifications` section (text only for the member's own approval/rejection); entries written by an administrator signed in as the member count as `another_member`.
- Consent for accounts created by an administrator (or after a new document version): the Privacy page explains that no consent is recorded and offers "Accept the documents" (two required checkboxes); the onboarding wizard asks for the same consent in its last step and cannot be skipped until it is given (`User::needsConsent()`, `User::recordConsent()`).
- Demo members (shared password) are seeded only when `APP_ENV` is local or testing (`DemoUserSeeder::ENVIRONMENTS`); first-year demo students register during the current academic year; master and doctorate demo students are never placed in an outside-LMD department; demo identities never use the full names of real public figures (`DemoData::BLOCKED_FULL_NAMES`).

**Administration**

- Only administrators grant or remove the admin role (`AccountAccess::canManageAdminRole`), and only administrators update, suspend, delete or restore an administrator's account (`UserPolicy`); members with delegated User permissions manage the other accounts only.
- The users resource Create and Edit pages run in a database transaction; the password link of a new account is sent after the commit.
- Reactivating a rejected account needs `Approve:User`, approves it and notifies the member (`TeacherAccountApproved`); reactivating a suspended account still sends nothing.
- Impersonation only for active accounts with a verified e-mail (`User::canBeImpersonated()`); entering or leaving it forgets the password confirmation; entries written while impersonating keep the member as causer and store `properties.impersonated_by`; the Security page never shows a pending setup's QR code or key to an administrator signed in as the member.
- Bulk permanent deletion only purges soft-deleted accounts; roles are never deleted in bulk (`RolePolicy::deleteAny` is false); system roles keep their name and guard (`AppServiceProvider::protectSystemRoles()`), their permissions stay editable.
- Shield's role resource is published as `App\Filament\Admin\Resources\Roles\RoleResource` (role names in the member's language, searchable by label); `UserProfile` has a policy (`UserProfilePolicy`: User permissions for administrators, own profile for members, never deleted alone).
- Role changes are audited (spatie/laravel-permission events on): created, renamed, deleted, `permissions_granted`, `permissions_revoked`, only when a causer exists (seeders stay silent); the activity log shows them with the translated role name.
- The activity log has an XLSX/CSV export (`ActivityExporter`) that never exports `properties` or `attribute_changes`; its eager loading now removes `SoftDeletingScope` on the morph relation (closures in `MorphTo::constrain()` cannot be serialized by Filament exports).
- Header export buttons take the resource's plural label (Arabic no longer reads "تصدير مستخدمs").
- Admin dates use the locale's ISO formats (`isoDate('LL')`, `isoDateTime()`, `isoDateTimeTooltip()`), dashboard KPI counts use the interface language's number format (`Number::format(..., locale:)`).

**Authentication, profile and locale**

- E-mail changes on the profile page use Filament's e-mail change verification: the current verified address stays until the link sent to the new one is opened, the old address can block the change; the profile save is one transaction. The verification mail callback also writes the confirmation for Filament's on-demand `VerifyEmailChange`, and the confirm/block links stay reachable before onboarding is finished.
- `App\Rules\ProfileFields` is the single definition of the member field rules (names, student/staff numbers, e-mail normalisation, bio 1000, skill 60) used by registration, the profile page and the admin user form.
- Verification and password reset e-mails are queued after commit (`QueuedVerifyEmail`, `QueuedResetPassword` encrypted): a queue worker with the production `APP_URL` is required.
- Password confirmation is throttled (5/min per account); the two-factor throttle message goes on the field of the current mode.
- Every sign-out clears the Inertia history (`/logout` LogoutResponse, panel logout, account deletion, forced sign-out); history encryption defaults to on when `APP_URL` is HTTPS.
- Forced sign-outs keep the language of the reason on the login page; an impersonating administrator's language switch stays in the session (the member's `users.locale` is untouched); a `LocaleUpdated` listener re-applies the regional Carbon locale (`ar_DZ`) after every `App::setLocale()` (amends ADR-014).
- The verification notice no longer suggests registering again; it points to the programme contact address (`supportEmail`, from GeneralSettings) and the registration level options no longer carry the redundant cycle (`cycle` prop removed).
- Two-factor codes typed with Arabic-Indic digits are converted to ASCII in the browser (extends ADR-038 to one-time codes).

**Interface and translations**

- Arabic counted nouns: when a number varies at runtime the unit goes before it (`الثواني المتبقية: :seconds`); Arabic plural model labels use the oblique case; the admin role is always "مدير المنصة" (المشرف is kept for Phase 6); shared `models.attributes` labels are neutral; enforced by `tests/Feature/I18n/ArabicGrammarTest.php` (added to the ADR-022 gates), together with `FrontendTranslationKeysTest` (every vue-i18n key exists in ar/fr/en).
- First use of `lang/vendor`: French overrides for Filament's e-mail change messages.
- Failed Inertia form submissions move focus to the first invalid field or announce its error (`focusFirstInvalid()`), guarded by `tests/Unit/Auth/FormErrorFocusTest.php`.
- Public header: the menu button shows below `lg`, Escape returns focus to it; the progress ring starts at 12 o'clock in both directions (SVG transform); the public body inherits the page language's font; `theme-color`, the Inertia progress bar and the HTML e-mail logo follow BrandingSettings (PNG/JPEG logos only in e-mails).
- `composer.json` declares `php: ^8.4` (ADR-004); `composer update --lock` only refreshed the lock's content-hash and platform line.
