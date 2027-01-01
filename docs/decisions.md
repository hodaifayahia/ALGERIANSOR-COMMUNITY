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
- **Note (Phase 2):** the installed chillerlan/php-qrcode is 5.0.5 (required by Filament), not 6.0 — see ADR-047.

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

## ADR-041 — Institution layer: single database, row-level scoping

- **Status:** accepted · Phase 2 (contract D1, D2, D5–D7, D10, D15, D17–D20)
- **Context:** Prompt #2 §3.13 asks for several universities on one platform, isolated by global scopes and policies.
  Filament tenancy would put the tenant in every URL and fight the single login; spatie permission teams would duplicate
  roles per institution.
- **Decision:** one database, row-level scoping by `institution_id`. `App\Models\Institution` (the University of
  Ghardaïa is the primary institution, code `UGHARDAIA`, inserted by the migration that creates the table so the next
  migrations backfill with the query builder and then add NOT NULL and composite unique constraints). Faculties,
  departments, users, profiles, local causes (SDGs and shared causes stay null) and activity entries carry the column.
  `App\Support\Institutions\CurrentInstitution` (scoped singleton, mirrored into hidden Laravel Context so queued jobs
  run with the dispatching request's view) has four modes: unrestricted (guests, console, jobs without context, national
  admin "all institutions"), member (own institution, writes fenced), national (a national admin viewing one
  institution: reads filtered, writes not fenced), closed (fail-closed for a non-national user without institution).
  `App\Models\Scopes\InstitutionScope` (qualified column) and `App\Models\Concerns\BelongsToInstitution` (fills the
  institution on create, refuses foreign creates and moves in member/closed mode; listed before `HasSlug`) implement it;
  `ScopedRules` gives the institution-limited `exists`/`unique` validation rules (database rules are never scoped).
  `user_profiles.institution_id` and `departments.institution_id` are denormalised copies kept by model events; moving a
  member clears the old faculty, department and local causes and logs `institution_changed`; a faculty with dependents
  cannot move. National administrators are institution-less. User look-ups that serve authentication or show an actor
  bypass the scope: the `asr-eloquent` user provider (`EloquentUserProvider::withQuery()`), `App\Models\Export` bound over
  Filament's export model, the unscoped `causer` of `App\Models\Activity` and the actor relations (approver,
  graduatedBy, reviewer, organisation members). Audit entries are tagged by a fixed rule (subject's institution,
  institution itself, null for platform-level subjects, member-mode actor for subject-less entries); institution
  admins see their institution's entries, null entries are national-only. Public routes carry `institution.public`
  (the rest of the pipeline runs unrestricted), so public pages are platform-wide whatever the visitor's auth state.
  Deactivating an institution closes its registrations; it does not block its members from signing in.
- **Consequences:** every new module adds `institution_id` with the trait from its first migration (a coverage test
  enforces it), declares actor relations unscoped and authorises bulk actions per record. Cross-institution code uses
  `withoutInstitutionScope()`, `Institution::withoutGlobalScopes()` or `runUnrestricted()` deliberately.

## ADR-042 — National and institution administrators

- **Status:** accepted · Phase 2 (contract D3, D4, D23)
- **Decision:** "national" means the `admin` role holding `Access:AllInstitutions` (`User::canAccessAllInstitutions()`
  checks both; no `Gate::before`, ADR-006 stays): ticking the permission on another role in Shield's editor has no
  effect. A new primary role `institution_admin` lands on `/admin` restricted to its institution (precedence admin >
  institution_admin > teacher > student > partner) and must confirm two-factor authentication like administrators
  (amends ADR-025: two-factor authentication is required for both administrator roles; optional for partners).
  `User::canManageAccountOf()` binds every record action of `UserPolicy`: national admins manage everyone; nobody else
  manages a national admin; institution admins manage the non-administrator members of their institution and
  themselves. Only national admins assign `admin`, `institution_admin` and `media_cell`; `partner` is given by the
  partner approval only. Administrators (platform or institution) can never be impersonated.

## ADR-043 — Registration rules per institution

- **Status:** accepted · Phase 2 (contract D8, domain uniqueness of D6)
- **Decision:** e-mail domains, the domain restriction, open/closed registrations and the teacher/staff approval
  switches move to the institution (copied from the `registration` settings by the migration that creates the table);
  `RegistrationSettings` keeps only `registration_open` as the platform-wide switch. An e-mail domain belongs to at most
  one institution, so it can preselect the institution at registration. Faculty and department codes and slugs and
  student/employee numbers are unique per institution; `users.email`, `causes.slug` and `causes.sdg_number` stay global.
- **Amended at the Phase 2 gate:** registration is closed (register page, POST and the login page's link) when the
  platform-wide switch is off **or** no institution accepts registrations (`CreateNewUser::registrationIsOpen()` is the
  single source); when the request leaves `institution_id` out and exactly one institution is open, that institution is
  filled in (the form hides the select in that case); with several open institutions the field is required.

## ADR-044 — Partners, organisations, applications and invitations

- **Status:** accepted · Phase 2 (contract D11, D12, D16, D21, D22)
- **Decision:** partners are national: organisations, partner applications and partner users have no institution and
  are reviewed by national administrators. A 4th primary role `partner` opens the `/partner` panel while the partner's
  organisation is active and not deleted. The public "Become a partner" form stores a pending application with explicit
  consent (timestamps + `consent_version`) and no IP address or user agent; anti-spam without CAPTCHA (third-party,
  Law 18-07): an accessible honeypot, rate limits counted on successful submissions (3/hour/IP, 3/day/e-mail) plus a
  loose request limit (20/hour/IP) and one pending application per e-mail. Partner phone numbers accept international
  and landline formats — an exception to ADR-038, which governs members' Algerian mobiles. Approval creates the
  organisation and the partner account with an unusable random password and e-mails a single-use temporary signed
  invitation (7 days, keyed hash of the password hash) that verifies the e-mail, rotates the password (killing every
  older link) and forwards to the password reset page. Vocabulary follows Prompt #1 §5.11 and the Phase 3 dataset: display
  tiers strategic/supporting/media (`PartnerTier`, nullable), organisation types (`OrganizationType`), `short_name`,
  `social_links`, contributions (`PartnershipInterest`). Applicants get Law 18-07 rights: a signed withdrawal link,
  retention limits for pending, rejected, withdrawn and approved applications, two new privacy notice sections and a
  consent version bump to `2026-11.2`.

## ADR-045 — Alumni as a member type

- **Status:** accepted · Phase 2 (contract D13)
- **Decision:** alumni are `MemberType::Alumni`, not a role and not an account status: they keep the `student` role and
  panel; level, student number, faculty and department are kept as history; `graduation_year`, `graduated_at` and
  `graduated_by` are added. Nobody registers as an alumnus (`MemberType::registrable()`); administrators graduate
  students and can revert a graduation. Later phases check `User::isAlumni()` / `UserProfile::alumni()`.

## ADR-046 — vue-i18n catalogues per namespace

- **Status:** accepted · Phase 2 (contract D14)
- **Decision:** the flat `resources/js/i18n/locales/{ar,fr,en}.json` catalogues are split into one file per top-level
  namespace and locale (`locales/<locale>/<namespace>.json`), merged by `import.meta.glob` in `resources/js/i18n/index.ts`.
  Parallel work adds or owns whole files. The parity, keys and Arabic gates read the directories and fail (never skip)
  when a locale directory is missing or the namespace sets differ; the Arabic share is checked per namespace file, with
  the language codes of the switcher (`FR`, `EN`) allowed like the brand names.
- **Amended in Phase 3 by ADR-058:** the files stay where they are; only the loader changes, so the client downloads
  the current locale's messages only.

## ADR-047 — QR libraries (correction of ADR-012)

- **Status:** accepted · Phase 2
- **Decision:** the installed chillerlan/php-qrcode is **5.0.5** (required by Filament), not 6.0 as ADR-012 says.
  ADR-012 stays deferred to Phase 6; when QR codes are built, bacon/bacon-qr-code 3.1 (SVG, through Fortify) remains the
  first choice and chillerlan/php-qrcode 5.0 the raster option, unless a dependency change is approved then.

## Phase 2 stage 1 notes (Core)

- The activity log table keeps its Phase 1 name `activity_log`: spatie/laravel-activitylog 5 has no `table_name` config
  key, so the migration adding `institution_id` names the table (contract §3.5 said `config('activitylog.table_name')`).
- National administrators created by the factory keep a staff profile without faculty (Phase 1 tests read admins'
  profiles); the demo `admin@` and accounts created later by the admin form have no profile (contract §7.4).
- Until the registration track ships, new registrations join the primary institution and the faculty create page
  defaults to the current institution (else the primary one); the admin-scoping track adds the institution selects.
- Policies of the new models refuse bulk actions their permission list does not name (`InstitutionPolicy::deleteAny`,
  `OrganizationPolicy::restoreAny/forceDeleteAny`, `PartnerApplicationPolicy::deleteAny/restoreAny/forceDeleteAny` are
  false), because Filament allows a bulk action whose policy method is missing.

## Phase 2 tracks and integration notes

Deviations from the Phase 2 contract reported by the six tracks and decided by the Integrator (2026-11-16). One line
each; the rationale is in the code docblocks and in the tests named after each behaviour.

**Institutions (T1)**

- National administrators see every institution in the institutions resource whatever institution the switcher shows (the institution list is platform-level; a record created while switched must not 404); institution administrators reach their own record only (other records 404, create 403). Member and faculty counts are unscoped and limited to the institution itself.
- Switcher: a select plus an explicit apply button (WCAG 3.2.2); inactive institutions can be chosen and the one being viewed is listed even when inactive; after switching, only admin URLs of this site are followed, a record page sends back to its resource list (the record may not belong to the new view), a failed switch returns to the same safe URL with a danger notification (never to a foreign Referer).
- Institution codes are stored in capitals, limited to letters, digits, `-` and `_`, and unique whatever the letter case (closure rule, identical on MySQL and SQLite); e-mail domains are bare, lower-cased and unique across institutions.
- The delete action is hidden from everyone but national administrators, and disabled with the reason for the primary institution and for institutions that still have faculties, members or local causes (local causes added by the review fixes).
- The overview widget includes inactive institutions (badge), an alumni column, an active-members total and a totals row, in four queries whatever the number of institutions; the resource sorts at 15 in the Members group (after users, before faculties).

**Admin scoping (T2)**

- The users form shows a partner's role read-only (no institution, profile or causes section) and an alumnus's member type, level and student number read-only; partner and alumni are never offered in the selects.
- A national administrator creating or keeping a national administrator saves unrestricted (`CreateUser::create()`, `EditUser::save()`), so the new account never inherits the institution being viewed; a member's move to another institution happens before the profile and causes are saved, and student/staff numbers about to change are cleared first.
- `AccountAccess` (server side): `canManageAccountOf()` first; only national administrators grant or remove `admin`, `institution_admin` and `media_cell` (`canManageAdministratorRoles()` and `assignableRoles()` replace the Phase 1 `canManageAdminRole()`); `partner` is neither given nor removed there; granting `admin` clears the institution (D17).
- Institution names are read without the scope in selects, exports and the audit trail (they are public through the registration form); faculty and department names in the audit trail stay scoped (another institution's records show as `#id`).
- Causes: an empty institution means a shared cause, which only national administrators create or edit; creating one runs unrestricted so it stays shared while an institution is viewed.
- Alumni are counted apart in the dashboard (KPI card, members-by-faculty and registrations datasets, users tab, `ChartPalette::alumni()`); the faculty, department and cause exports gain an opt-in institution column.
- The export isolation test runs the queue worker with `--memory 4096`: with the default 128 MB the worker stopped before its first job when the test ran late in a long suite.

**Partner portal (T3)**

- `AcceptInvitationController` looks the account up by UUID itself (unscoped, deleted accounts included) instead of implicit route binding, which ran before the `guest` middleware and through the institution scope; every invalid link gets the same explanatory 403.
- Resending an invitation e-mails the partner account's current address and language (an administrator may have corrected it after approval); the first approval e-mail goes to the application. Resend needs `Approve:PartnerApplication` plus the policy's `view`, and kills older links by rotating the unusable password.
- Approval copies the website and city to the organisation but not the applicant's personal e-mail (minimal data: the partner fills a generic organisation address); `partnership_started_at` is the approval date. Approve, reject and resend re-check authorisation inside the action classes, behind the Filament actions.
- Erasing an application also erases its audit entries (decision notes may hold personal data, as in `PurgeDeletedAccount`); expired pending applications go to the trash with an `expired` entry and no generic `deleted` entry.
- `PendingPartnerApplications` is a table widget with approve, reject and view actions (Core's stub view is gone); the partner dashboard's "coming later" cards are a view component of `Dashboard::content()`, because Shield's widget list allows only the two partner widgets.
- The fields shared by the admin organisation form and the partner profile page live in `OrganizationForm`; the profile page saves an allow-list of fields only and shows type, tier, public listing and start date read-only (it is reachable only while the organisation is active, so `is_active` is not shown).

**Registration and profile (T4)**

- The registration `institutions` prop also carries each institution's teacher and staff approval switches (the approval note follows the chosen institution); see the ADR-043 amendment for closing rules and the sole open institution.
- Messages gained the institution: `account.register.validation.email_domain` and `profile.validation.email_domain` take `:institution`, the new-member notification names the institution; copy no longer names Ghardaïa where it now means "your university".
- The settings migration `2026_11_17_100100` has a working `down()` that restores the four registration properties from the primary institution (Phase 1 defaults without one); `settings.registration.fields.*.label` stays for older audit entries; `Settings/Support/EmailDomains.php` was removed.
- Members without an institution see only photo, names, e-mail, language and password on their profile page (phone and visibility are stored on the profile and hidden too); no profile is created for them. Alumni edit only phone, bio, skills and visibility; level, student number, faculty and department are kept even against forged state.
- The last-administrator rule of account deletion counts active `admin` users holding `Access:AllInstitutions`, without the scope: institution administrators never count and may delete their own account.
- The personal data export runs unrestricted and gains `institution`, `organizations` and `partner_application` (decision note included, reviewer identity excluded).

**Public partner form (T5)**

- The withdrawal link's Form Request looks the application up by UUID with trashed rows, so an already-withdrawn application gets an explanation instead of a 404 (unknown UUIDs still 404); withdrawing soft-deletes without a generic `deleted` entry and writes one `withdrawn` entry with no causer, shown as "Applicant" in the activity log.
- `partners/Apply` gets two extra props, `submitted` (a one-shot session flag for the thank-you state) and `messageMaxLength`; `partners/Withdraw` gets `state`, `organizationName`, `actionUrl`, `rejectedRetentionDays` and `privacyUrl`.
- A filled honeypot skips validation and gets the normal success redirect; nothing is stored or sent and the rate limits are not counted. With the module flag off the page shows a closed state and POST answers 403.
- Reviewers notified of a new application are active `admin` users holding `Approve:PartnerApplication` and `Access:AllInstitutions` (unscoped), so institution administrators are never told even if given the permission.
- The "Become a partner" link appears in the desktop header, the mobile menu and the footer (reachable at every width); the Arabic contact-name pattern is duplicated from `ProfileFields::NAME_AR_PATTERN` so the two tracks stay independent.

**Alumni (T6)**

- `GraduateMember` and `RevertGraduation` also authorise (`Gate::authorize('graduate' | 'revertGraduation')`) after their eligibility checks, so isolation holds even when the scope is bypassed; they read the profile unscoped under a row lock.
- `MemberGraduated` (database + mail) is sent to active accounts only; `graduation_reverted` carries the cleared `graduation_year`.
- The alumni card is rendered by the student hub's own view (`@livewire(AlumniCard::class)`, not lazy), since the hub does not render the widget grid.
- The graduate and revert actions reload the edit page when run from it, so a later save cannot write the old member type back. The bulk action reads the selection in chunks of 100 and reports "N graduated, M skipped" with its own titles.

**Integration**

- An audit entry about an institution that no longer exists (the `deleted` entry Spatie writes after the row is gone) gets a null institution instead of breaking the foreign key — the value `nullOnDelete` would leave anyway (`Activity::existingInstitutionId()`).
- `UserProfileFactory`'s default faculty and department follow the user's institution, and are null for an institution-less user.
- `PartnerApplicationPolicy::update` refuses a trashed (withdrawn or expired) application.
- The partner application retention command also erases the reviewers' `NewPartnerApplication` bell entries (matched by `viewData.partner_application_uuid`).
- `Journey::registration()` passes the department's `institution_id` explicitly.

**Open risks at the Phase 2 gate**

- MySQL 8.4 has not run the Phase 2 migrations (`2026_11_17_100001`, `100002`, `100004`): no server locally and no git remote for the CI job. The MySQL statements were produced with a pretend connection and reviewed; run the CI MySQL job as soon as a remote exists.

## Phase 2 review fixes

Fixes of the four Phase 2 review rounds, applied by the fixers and the final gate (2026-11-16). Deviations from the
contract are marked; the contract lines concerned are annotated.

- **Invitation hash bound to the e-mail (deviation from contract §3, `invitationHash()`).** The keyed hash now covers `id | lower(email) | password hash` instead of `id | password hash`. A link e-mailed to a mistyped address stops working as soon as a national administrator corrects the address, so it can no longer mark the corrected address verified or take the account over; resending the invitation issues a link that reaches the right mailbox. A change of letter case alone keeps outstanding links valid.
- **Local causes block an institution's deletion.** `Institution::hasDependents()` also counts causes whose `institution_id` is the institution (unscoped), because `causes.institution_id` restricts deletes: the delete action is disabled with the dependents message instead of failing on the foreign key. Causes are not switched to `nullOnDelete`, which would silently turn local causes into shared ones. A positive unscoped `faculties_count`/`users_count` preloaded by the institutions table answers without a query.
- **No cross-institution moves of departments.** The department form offers only the faculties of the department's own institution and locks the faculty while profiles point at it; `Department::booted()` refuses the same at model level (any `institution_id` change, any faculty change while members exist) and `Department::hasMembers()` counts without the scope, so an institution's view never hides another institution's members. This closes the `(institution_id, slug)` collision that answered 500.
- **Faculty moves keep a unique slug.** Moving an empty faculty to another institution makes its slug unique there (spatie sluggable's `GenerateSlugAction::makeUnique` with the faculty's institution scope) instead of failing on the composite unique index.
- **Causes cannot be split across institutions.** An SDG never gets an institution (D9), and a cause chosen by members of no or another institution cannot become an institution's local cause; members' interests are never detached silently (the alternative of detaching them was refused as data loss).
- **E-mail domains required with the restriction.** A national administrator cannot turn the domain restriction on without at least one domain (it would block every registration).
- **Resend only before acceptance (deviation from contract §7.3).** Resending an invitation now also requires that no invitation was accepted (`invitation_accepted` entry): a partner who chose a password without signing in yet would otherwise get it overwritten. The application page shows "invitation accepted, never signed in"; "Forgot password" is the way back. Open edge case for the owner: a partner who never opens the invitation but sets a password through "Forgot password" without signing in can still have it replaced by a resend; closing it would change the Phase 1 password reset for every member.
- **Purging an account erases its partner applications (deviation from contract §7.4).** `PurgeDeletedAccount` force-deletes the account's applications with their audit entries and the reviewers' bell entries; the organisation and its own audit trail stay. Erasure was preferred over placeholders in the NOT NULL contact columns. As a safety net, the retention command erases approved applications that lost their account (`user_id` null) after the approved-contact retention period.
- **IP rate-limit key pseudonymised (deviation from contract §5.4).** The per-success IP limiter key is `partner-application-ip|hmac-sha256(ip, app.key)`, so the cache never holds an applicant's address in clear (an unkeyed hash of an IPv4 address is reversible by enumeration); the privacy notice says the address is used temporarily, pseudonymised, for about an hour.
- **Copy no longer over-promises.** The partner form, acknowledgement e-mail and privacy notice no longer promise withdrawal "at any time" (the link is valid `withdraw_link_days`, then the privacy contact applies) nor a reply to every application. The withdrawal link keeps the contract's 30-day validity; extending it to the pending retention period is left to the owner. Arabic copy of the public partner form uses the plural polite form throughout (a test guards it).
- **Accessibility.** Required radio and checkbox groups announce "required" to screen readers (registration member type, partner interests); the withdrawal page moves focus to its result heading; the registration faculty select explains why it is disabled until a university is chosen.
- **Audit trail eager loading.** Member subjects of activity entries are loaded with their roles (`morphWith`), trashed members included.

## ADR-048 — Locale URLs of the public site (P3-A)

- **Status:** accepted · Phase 3 (contract §0.4 P3-A, §4.1–4.2)
- **Context:** Phase 1 chose the language from the session, so every public page had one URL for three languages:
  search engines saw one language and `hreflang` was impossible.
- **Decision:** Arabic is unprefixed (`/about`), French is `/fr/about`, English `/en/about`; the URL decides the locale of
  a public page (`public.locale`), routes are registered once per locale by `LocalizedRoutes` (names `fr.<name>`,
  `en.<name>`), and every page carries `hreflang` alternates with `x-default` = Arabic. An unprefixed URL redirects
  (302) to the prefixed one only after an **explicit** choice: the language switcher, an earlier visit to a `/fr` or `/en`
  page, or a member's saved language — never from `Accept-Language` (crawlers keep no session and are never
  redirected; a first-time visitor whose browser prefers French or English sees a dismissible suggestion). Auth pages,
  panels and POST endpoints stay unprefixed and session-based. The switcher keeps the same page in the other language
  (`LocalizedUrl::swap`) and falls back to that language's home, not `/`.
- **Consequences:** links to public pages use `LocalizedUrl::page()`/`route()` with the current locale; tests that set
  a French session and request `/` now follow a redirect to `/fr`.

## ADR-049 — Sections by convention (P3-B)

- **Status:** accepted · Phase 3 (contract §3)
- **Decision:** every public page is an ordered list of `page_sections` rows. A `SectionType` case maps by name to a
  presenter (`App\Support\PublicSite\Sections\Presenters\<Studly>Presenter`), a Filament form
  (`…\PublicPages\Sections\<Studly>SectionForm`) and a Vue component (`components/sections/<Studly>Section.vue`); a
  missing class falls back to `FallbackPresenter`, `GenericSectionForm` or `FallbackSection.vue`, so tracks add files and
  never edit a shared registry. A presenter returns a `SectionPayload` (`live`, `showcase`, `static` or `empty` source)
  or null to hide the section. Reordering goes through Filament's `reorderTable` plus visible Move up/down buttons that
  call it (WCAG 2.5.7); `afterReordering` renormalises (hero 0, others 1…n), bumps the content version and writes one
  `reordered` entry. Repeatable types get the next free anchor (`-2`, `-3`).

## ADR-050 — Footer is layout; the hero is pinned (P3-C)

- **Status:** accepted · Phase 3
- **Decision:** the footer is part of `PublicLayout` (contact, social, legal and company lines from settings), not a
  section. The hero is pinned first (sort order 0), cannot be hidden, moved or deleted, and carries the page's only `h1`
  (`page_hero` does on inner pages).

## ADR-051 — Showcase content read from JSON at runtime (P3-D)

- **Status:** accepted · Phase 3 (owner decision 3)
- **Decision:** sections whose module comes later read the fictional datasets of `database/data/showcase/*.json`
  (dates relative to today) through `ShowcaseRepository`, only where `PublicSiteMode::showcaseEnabled()` is true
  (`asr.public_site.showcase_environments`, default `local` and `demo`). Nothing is inserted into module tables, every
  showcase payload is badged ("demo") by `SectionShell`, showcase links go nowhere, and showcase content is never marked
  up as JSON-LD. Production shows live data, an honest empty state with guidance, or nothing (§3.4).

## ADR-052 — `[TO FILL]` placeholders and runtime stripping (P3-E)

- **Status:** accepted · Phase 3 (owner decision 7: never invent company or university facts)
- **Decision:** every company fact is a CMS field (`CompanyProfileSettings`, the primary institution, page meta, section
  content) seeded from the owner-approved manifest: free-text fields carry the `[TO FILL: …]` text, typed fields (e-mail,
  URL, phone, year, date, enum, coordinates, files) are seeded null with the placeholder as admin hint. Placeholder text
  is shown only where `PublicSiteMode::showsPlaceholders()` (`local`, `testing`); everywhere else every leaf containing
  `[TO FILL` is stripped **before** locale fallback, so a filled Arabic value replaces an unfilled French one; the admin
  preview shows the translated badge `website.preview.to_fill` instead. `asr:content-check` lists published
  placeholders and missing required facts (exit 1 with `--fail` or in production); `asr:content-to-fill` generates
  `docs/CONTENT_TO_FILL.md` (CI `--check`); CI greps the built bundles for `[TO FILL`.

## ADR-053 — HomepageSettings retired (P3-F)

- **Status:** accepted · Phase 3
- **Decision:** the hero, values block and counters live in the section builder. The `ManageHomepageSettings` page, its
  test and the `View:ManageHomepageSettings` permission are removed (two sources of truth for the hero);
  `RolesAndPermissionsSeeder` now deletes permissions absent from `config/asr-permissions.php`. The `HomepageSettings`
  class, its stored rows and the `settings.homepage.fields` / `settings.groups.homepage` labels stay (no destructive
  migration; older audit entries keep their labels). `settings.groups` gains `company_profile` and `public_site`.

## ADR-054 — No third-party request without a click (P3-G)

- **Status:** accepted · Phase 3 (Law 18-07, ADR-013)
- **Decision:** YouTube embeds use `youtube-nocookie.com` and load only after the visitor presses play (`VideoFacade`);
  maps open as an external link from a static admin-uploaded image (`MapFacade`); video thumbnails are site images (no
  `i.ytimg.com`). The latest video is a manual field (`featured_video_url`), not a YouTube API call. A test allowlists
  every external host by file; the only iframes are the video facade and the same-origin admin preview.

## ADR-055 — First-party, privacy-minimal analytics (P3-H)

- **Status:** accepted · Phase 3
- **Decision:** the browser posts allowlisted events to `POST /_t` (keepalive, CSRF header); without consent they are
  stored as anonymous counts. A visitor identifier (`asr_vid`, UUID, 180 days, HttpOnly) and the sticky hero variant
  (`asr_hv`, 30 days) exist only after explicit consent in the banner (`asr_consent`, versioned, unencrypted so the
  browser can write it); GPC and DNT count as refusal; without consent `/_t` expires both cookies. No IP address, user
  agent (only a derived device class) or user id is stored; the referrer is reduced to its host; bots and prefetches
  are dropped; excess requests get a silent 204; raw events are purged after 395 days. Server-recorded placements are
  sanitised to `[a-z0-9_:]`.

## ADR-056 — Open Graph images with Imagick + Pango (P3-I)

- **Status:** accepted · Phase 3
- **Decision:** `OgImageRenderer` renders the page title over the brand background with Imagick's Pango coder (proper
  Arabic shaping) in the committed IBM Plex Sans Arabic WOFF files through a private `resources/fonts/og/fonts.conf`
  (OFL licence committed; cache in `storage/framework/fontconfig`, ignored by git). A probe renders «بيت» and compares
  it with the tofu reference (cached per font hash); when Pango is missing or the probe fails, the chain falls back to
  the cached file, then the `og.default` site image, then `public/images/site/og-default.png`. All text is escaped
  before it reaches Pango markup. Admins can upload an OG image per page.
- **Gate note:** the WSL ImageMagick lists PANGO but was built without the pangocairo delegate, so locally every page
  uses the static default image; production must check the delegate (deployment checklist, `docs/development.md` §8).

## ADR-057 — Printable fact sheet instead of a server PDF (P3-J)

- **Status:** accepted · Phase 3
- **Decision:** `/media-kit/fact-sheet` is an A4 print-optimised HTML page ("Print / save as PDF"); no PDF engine is
  installed. Phase 10 chooses an engine with Arabic shaping for certificates and transcripts and can reuse the fact
  sheet's presenter data.

## ADR-058 — One locale per page load (P3-K, amends ADR-046)

- **Status:** accepted · Phase 3
- **Decision:** the namespace files of ADR-046 stay; `i18n/messages/<locale>.ts` merges one locale's files with an eager
  `import.meta.glob`, and `i18n/index.ts` loads a locale with a dynamic import, so each locale is its own chunk.
  `ssr.ts` loads the request's locale before rendering; `app.ts` awaits it before mounting and loads another locale on
  `navigate` before switching (the switcher itself does a full page load). The PHP-side gates read the same directories
  and skip namespaces that hold no message yet. `scripts/budgets.mjs` asserts that no other locale is a static import of
  the homepage.

## ADR-059 — Public content is platform-level (P3-L)

- **Status:** accepted · Phase 3 (Phase 2 D10, ADR-041)
- **Decision:** Phase 3 tables have no `institution_id`; their models implement `App\Models\Contracts\PlatformLevel`.
  Their activity entries, and every entry of the logs `settings`, `website`, `newsletter` and `engagement`
  (`asr.activity.platform_logs`), carry `institution_id = null` (national-only): `LogsPlatformActivity` clears it in
  `beforeActivityLogged` and `App\Models\Activity::booted()` skips platform-level subjects. Public statistics are
  platform-wide; members by faculty are for the primary institution. Institution administrators and partners hold no
  Phase 3 permission (role map, isolation test).

## ADR-060 — Public builds run unrestricted (P3-M, rule R1)

- **Status:** accepted · Phase 3
- **Decision:** every computation whose result is cached or shown to other visitors (page builds, site chrome, SEO,
  statistics and the `RefreshPublicStats` job, the funnel report, the fact sheet) runs inside
  `CurrentInstitution::runUnrestricted()`. Phase 2 restricts Eloquent queries for any signed-in institution member, so a
  cold cache filled by one would otherwise publish one institution's data to everyone.
  `tests/Feature/Integration/PublicSite/IsolationTest.php` proves that members of institution B (student, teacher,
  institution administrator) filling a cold cache produce the guest's pages and statistics.
- **Known limit:** page builds are cached per content version and locale, not per host, so absolute URLs reflect the
  first host that built them. Production accepts a single host (ADR-018); on a local machine with several ports, a
  stale port can appear in canonical links until the next content change.

## ADR-061 — Untrusted admin input on public pages (P3-N)

- **Status:** accepted · Phase 3
- **Decision:** every admin-entered URL passes `SafeUrl` (absolute http(s) or site-relative, never `javascript:`,
  `data:` or protocol-relative; `mailto:` only for the e-mail social network), every Markdown field passes
  `SafeMarkdown` (CommonMark, HTML stripped, safe links) and is the only `v-html` in the site; image uploads are raster
  only (JPEG, PNG, WebP, AVIF; no SVG), originals of public images stay on the private disk and only re-encoded
  conversions (EXIF removed) are public. QR codes are `data:image/svg+xml` images, not inline SVG.

## ADR-062 — The ASR agreement behind `AgreementSource` (P3-O)

- **Status:** accepted · Phase 3
- **Decision:** presenters, JSON-LD and the content check read the university–company agreement only through
  `App\Support\PublicSite\Agreements\AgreementSource`, bound to `SettingsAgreementSource` (the `agreement_*`
  company-profile settings). Phase 9 rebinds it to the first record of the agreements registry and moves the values with
  a settings migration (recorded in `docs/ROADMAP.md`).
- **Amended (Phase 8, ADR-109):** rebound in Phase 8 to `RegistryAgreementSource`, which reads the agreement flagged
  `is_primary` (the ASR agreement), not the first record, so adding or deleting partner agreements never changes the
  public page. `SettingsAgreementSource` and the `agreement_*` settings are gone (ADR-110).

## ADR-063 — One documented upload ceiling (P3-P)

- **Status:** accepted · Phase 3
- **Decision:** 100 MB (the APK) in `config/media-library.php` (`MEDIA_MAX_FILE_SIZE`) and in the published
  `config/livewire.php` (full copy; only `temporary_file_upload.rules` = `max:102400` and `max_upload_time` = 15 changed,
  because Laravel merges package config shallowly); every field keeps its own smaller `maxSize()` from `asr.uploads`.
  PHP (`upload_max_filesize`, `post_max_size` ≥ 110M) and nginx (`client_max_body_size 110m`) are documented in
  `docs/development.md` §8.

## ADR-064 — Privacy-minimal funnel (P3-Q)

- **Status:** accepted · Phase 3
- **Decision:** conversion events never store a user id. Sign-ups (Fortify `Registered`) and partner applications are
  recorded as anonymous server events; a sign-up is attributed to a hero variant only through the consented visitor id
  (the variant cookie, else that visitor's last hero impression). The funnel report (`reports/conversion-funnel`) shows
  counts only, computed unrestricted, with zero-division guards; app logins appear with Phase 18.

## ADR-065 — Privacy notices and consent versions in Phase 3

- **Status:** accepted · Phase 3 (contract §10.8, Law 18-07)
- **Context:** Phase 3 adds contact messages, newsletter addresses, consented analytics identifiers, testimonials
  (photos, consent documents) and team photos.
- **Decision:** the members' privacy consent version (`asr.privacy.consent_version`, `2026-11.2`) is **not** bumped:
  members' own processing does not change, and every new processing collects its own explicit consent with its own
  version (`contact_consent_version`, `newsletter_consent_version`, `analytics_consent_version`, the consent dates and
  documents of testimonials and team members). The notice change is dated with `asr.privacy.policy_updated_at` and
  shown as "last updated" on `/privacy` and `/cookies`. `/privacy` gains one section per new processing with retention
  values read from config and an anchored `#law-18-07` section (controller, rights, contact; the ANPDP declaration line
  is hidden while it is unfilled); `/cookies` lists every client-side store. Erasure follows through: account deletion
  archives the member's testimonials and deletes their photos; the purge deletes testimonials, contact messages and
  newsletter rows linked by user id or e-mail; the personal data export includes them.

## Phase 2 name check (Phase 3 contract §1)

Core verified the Phase 2 names the Phase 3 contract builds on. The merged code differs from contract §1 on these points;
Phase 3 code was adapted to the merged code (never the reverse):

- `PartnerTier` is `Strategic`, `Supporting`, `Media` with `order()` and `fromShowcase()` (ADR-044), not
  Strategic/Gold/Silver/Bronze/Community with `rank()`. The partners section groups by `order()`; showcase tiers map
  strategic → Strategic, organisation type media → Media, everything else → Supporting; untiered organisations form a
  last group.
- `OrganizationType` also has `Cooperative` and `Training`.
- The activity log's institution rule lives in `App\Models\Activity::booted()`, not in `InstitutionServiceProvider`;
  the Phase 3 platform-level rule was added there (ADR-059).
- A successful partner application redirects to `partners.apply.create`, not back: the embedded form on
  `/for-partners#apply` posts an optional `redirect_to`, honoured only when it is exactly the for-partners URL in ar, fr
  or en (`StorePartnerApplicationRequest::redirectTarget()`).
- `DemoUserSeeder` already ran in `local`, `testing` and `demo`.

All other §1 names matched (`Institution::primary()`/`primaryId()`/`logoUrl()`, `CurrentInstitution`, `Organization`
scopes, `partners.apply.*` routes and props, the `homepage` honeypot, roles and `User` helpers).

## Phase 3 tracks and integration notes

Deviations from the Phase 3 contract reported by Core and the six tracks and decided by the Integrator (2026-11-17). One
line each; the rationale is in the code docblocks and the tests named after each behaviour.

**Core (domain and platform)**

- Every foreign key column has an explicit index (SQLite creates none and the contract requires them).
- `PublicSiteSeeder` is idempotent and never overwrites edits; on a fresh install it sets the lead faculty (FSECG of the
  manifest) once, while it is null, because the settings migration runs before faculties exist.
- Extra policy methods: `TestimonialPolicy::reject` (pending only), `AppReleasePolicy::withdraw` (published only),
  `reorder` on the FAQ, team and testimonial policies.
- `CompanyProfileSettings` declares its nested list properties with `@phpstan-var` (spatie's docblock reflector throws on
  nested array value types in `@var`).
- A missing `public_pages` row renders an empty page with SEO (200) instead of 404, so an unseeded database never takes
  the home page down; unknown page keys still 404.
- `AddRobotsTag` is the outermost middleware of the web group and the panels, so redirects issued by `auth`, `signed`
  and Filament's `Authenticate` are noindex too.
- `FeaturedContent` is a singleton (providers registered at boot survive Octane); statistics providers registered with
  `extend()` live in the `MetricProviderRegistry` singleton for the same reason.
- `ContentVersion`, `Modules`, `SiteImages`, `CompanyProfile`, `LocalizedUrl` and `CompanyProfileManifest` are stateless
  static helpers; `ContentVersion` adds the key, then increments it (the database store's `increment` fails on a
  missing key).
- `CompanyProfile::social()` turns the `email` network into a `mailto:` link when the address is valid.
- `SectionForm::image()` keeps an explicit raster list instead of `FileUpload::image()` (which would allow SVG).
- Empty namespace stubs are skipped by the vue-i18n "no empty message" gates; the namespace-set check is unchanged.
- The activity rule edit and the permissions-matrix generator edit touched two unowned Phase 1–2 files
  (`App\Models\Activity`, `PermissionsMatrixCommand`), additively.

**Layout and design system (T1)**

- `fonts.css` declares its own `@font-face` rules with `unicode-range` (copied from @fontsource 5.3) on the Arabic and
  Latin subset files: the subset CSS files carry no `unicode-range`, so two of them with the same family and weight
  shadow each other. Weights kept: Plex 400–700, Amiri Arabic 400/700 and Latin 400.
- Font preloads (Arabic 400/700) are emitted on Arabic pages of a production build only.
- Carousels swipe with native scroll-snap; the language suggestion is written in the current page's language with the
  target language's native name as link; the mobile CTA bar's dismissal lasts for the visit and stores nothing.
- Footer social links are text pills with generic icons (@lucide/vue has no brand icons).

**Narrative sections (T2)**

- Hero media uploads are named after their media collections; the QR code and the hero counters' demo badge follow
  ADR-061 and ADR-051; `featured_now` never mixes live and demo items; who_we_are and partnership read the company
  profile through `SectionContext` so the `<key>_lang` fallback and the preview badge work.
- A feature-tour tab whose module is not open links to `/about#pillars`; the tour keeps every tab server-rendered.
- `landing.json` copies the content files word for word plus five strings they lack (Android requirement, carousel
  label, the verse and hadith citations from `values.json`, the demo badge).

**Content library (T3)**

- Model forms use the Phase 2 `Translations::form` tabs; only site image alt text is side by side.
- The testimonial workflow writes one named entry per transition (approved, rejected, archived, consent_withdrawn);
  editing the quote, author or photo of an approved testimonial sets it back to pending. Consent documents live on the
  private disk (5 MB) and are visible only with `ViewConsent:Testimonial`.
- No live agreements before the Phase 9 registry: agreements appear only with the showcase dataset.
- The 47 default artworks are generated SVG geometry with Lucide pictograms (ISC), no text, people or external reference.

**Pages, company profile, app (T4)**

- The relation manager adds the eyebrow field only when the type form lacks it; saving merges `content`/`options` at the
  top level so keys the form does not edit are kept; translatable values are saved for all three locales.
- Report titles and press photo credits are entered per upload batch (Filament applies custom properties per batch).
- `asr:content-check` adds an `optional` status (never blocks) and its audit is reused by the dashboard widget; team
  groups with no published member count as missing while a visible team section needs them.
- An APK is optional on a draft; publishing requires one. Downloads count only for GET without `Range` or with
  `bytes=0-`; the file is served as `asr-<version>.apk` with `nosniff`.

**Engagement (T5)**

- Honeypots (`hp_field`, `homepage`) drop silently with the normal success answer instead of a validation error.
- Unsubscribing keeps working while the newsletter module is off (withdrawing consent must stay possible); sign-up and
  confirmation answer 404.
- The contact notification is a queued database notification class (sender's name and topic only, never the message).
- Erasure edits in `app/Actions/Account/*` follow ADR-065.

**SEO, statistics, measurement, legal (T6)**

- The statistics cache `asr.public_stats.v1` stores one snapshot per locale (chart labels are translated); the numbers
  are computed once per refresh.
- A metric registered through a provider wins; a live 0 gives way to the showcase count only in showcase environments.
- JSON-LD reads sections from the database, never from payloads; FAQPage is emitted only on each category's canonical
  page; the sitemap is cached per content version and `app.url`.
- `/_t` expires `asr_vid` and `asr_hv` without consent (HttpOnly cookies cannot be deleted by the browser).

**Integration (2026-11-17)**

- A tampered or expired newsletter link renders the `public/NewsletterStatus` invalid page with status 403
  (`bootstrap/app.php`, `InvalidSignatureException` on GET `newsletter/*`); a validly signed unsubscribe link to an
  address already deleted shows the "unsubscribed" page (idempotent) instead of "invalid".
- The hero passes `preload` to `BackgroundVideo`, so the poster's typed preload is emitted with a video too.
- Activity labels and colours for the Phase 3 events `archived`, `consent_withdrawn`, `reordered` and `exported`.
- Phase 1–2 tests updated for the new home and locale URLs (`HandleInertiaRequestsTest`, `LocaleSwitchTest`,
  `ExampleTest` with `RefreshDatabase`), the retired homepage page (`SettingsAccessTest`, `InstitutionScopingTest`,
  `RoleResourceTest`, `SettingsTranslationsTest`), the new font declarations (`BrandStylesheetsTest`), the wider
  `schedule:list` columns (`PurgeDeletedAccountsCommandTest`) and the admin preview iframe (`NoThirdPartyRequestsTest`).
- `public/robots.txt` is deleted: a static file would shadow the generated rules behind any web server.
- The homepage budget follows the contract's definition (entry and page component with their static imports: 142.7 KiB
  gzip JS, 18.2 KiB CSS at the gate); with the Arabic message chunk and the hero chunk fetched right after start-up the
  total is 167.0 KiB, which `scripts/budgets.mjs` reports without budgeting. The Inertia/axios/vue-i18n runtime is 113 KiB
  of it.
- `scripts/smoke-test.sh` takes `SMOKE_PORT` (its cleanup no longer kills another server listening on 8000).

**Open risks at the Phase 3 gate**

- Lighthouse was not measured: running `npx lighthouse` and driving the Windows browser from WSL was not permitted in the
  integration session. The CI `lighthouse` job (nginx with gzip, SSR, production mode) is ready and binding; it needs a
  git remote to run.
- The Pango render path of the OG images is unverified (no pangocairo delegate in WSL).
- MySQL 8.4 has not run the Phase 2 and Phase 3 migrations locally (no server, no git remote for the CI MySQL job).
- Several agents sharing `storage/framework/testing/disks` can make media tests fail intermittently when they run at the
  same time; they pass alone.
- The FAQ, testimonial and team tables reorder with Filament's `reorderable('sort_order')`, whose Move up / Move down
  buttons are screen-reader only: pointer users have no visible single-pointer alternative to dragging there
  (WCAG 2.5.7; the sections table and every form list have one). Planned: visible move actions on these three tables.
- Not checked in a real browser: the hero video toggle at the top-end corner, the testimonial and app-screen carousel
  slide widths at 360–1280 px, and the FilePond list re-sorting after "Change order".
- `TeacherAccountRejected` puts the administrator's rejection reason into the bell entry unescaped (administrator
  input; escaping it needs the personal data export to decode it in the same change).

## Phase 3 review fixes

Fixes from the eight Phase 3 reviews (security, privacy, content honesty, Phase 2 compatibility, SEO and performance,
accessibility and RTL, admin UX and cache correctness, institution isolation) and from the gate (2026-11-17). Each has
a test that fails without it.

**Security and privacy**

- Filament database-notification bodies escape every user-typed replacement with `e()`: the bell drawer renders
  sanitised HTML that still keeps `a`, `img` and `style` (`NewContactMessage`; deviation: the Phase 1–2
  `NewTeacherAwaitingApproval` and `NewPartnerApplication` were escaped in the same change).
- `SafeMarkdown` renders every Markdown image as its alt text (`ImageAltTextExtension`, priority above the default
  renderer): admin Markdown can never make visitors' browsers request a third-party image.
- The newsletter confirmation mail carries the subscriber's signed one-click unsubscribe link and the
  `List-Unsubscribe` / `List-Unsubscribe-Post` headers (RFC 8058); the confirmed page links to the unsubscribe page; the
  confirmed-subscribers CSV gains an `unsubscribe_url` column (contract §8.2 amended), so every mailing can keep the
  privacy notice's promise. Deployment: DKIM must sign both headers (`docs/development.md`, checklist item 8).
- Permanently deleting a contact message or a partner application in the admin panel erases it like the retention
  commands do (audit entries, bell entries, row, no last entry): `PurgePublicDataCommand::erase()` and
  `PurgePartnerApplicationsCommand::eraseApplication()`, the latter also used by the account purge (the partner
  application half was a Phase 2 gap, fixed at the gate).
- The personal data export lists every newsletter row the purge would delete under `newsletter_subscriptions` (a list;
  it replaces the unreleased singular `newsletter` key, format `asr-personal-data/1` unchanged).
- The cookies page lists both theme keys (`filament:theme:mode` and the legacy `theme`); a test reads the keys
  `useTheme.ts` writes.

**Content honesty**

- The Phase 1 default postal address is retired: a settings data migration (`2026_11_18_300200`, outside Core's range)
  replaces it with the manifest's `[TO FILL]` placeholder only while it is still the untouched Phase 1 text, and
  `GeneralSettings::defaults()` reads the manifest. Local and testing footers now show the placeholder; production
  strips it. `asr:content-check` lists each `general.*` manifest target once.
- Agreement signing details: the homepage partnership badge shows the signing date only when the agreement is signed
  or active (as the agreement page and the fact sheet do), and `asr:content-check` does not block on signatories or
  the signing date before then.
- `docs/CONTENT_TO_FILL.md`: `agreement.document` is edited in "Phase 9 (agreements registry)", the media mentions row
  has a label (the admin resource's name) and no redundant `→` target.

**Caching and performance**

- Cached values hold scalars and arrays only: the statistics snapshots are stored through `toStorable()` /
  `fromStorable()` (an old object entry is treated as missing and replaced), and the page builder keeps an empty
  section's `data` as `[]` in the cache and turns it into `{}` after reading it. The database and Redis stores
  unserialize with `cache.serializable_classes` = false and would return `__PHP_Incomplete_Class`. The test suite now
  serializes the array cache (`CACHE_ARRAY_SERIALIZE=true` in `phpunit.xml`) so this class of bug fails the tests.
- `SiteImages` reads the rows and their media once per request (`#[Scoped]`, reset by `ContentVersion::bump()`); a
  home build went from 32 + 32 queries to 1 + 1. The OG renderer reads through it (T6 file, edited by the fixer).
- An image uploaded to the `og.default` site image now gets its `og` conversion: Spatie registers conversions on a
  fresh model without a key, so `SiteImage` resolves the key from the media's loaded owner or from the `SiteImages`
  memo (not `registerMediaConversionsUsingModelInstance`, which lazy-loads `$media->model` on every image URL).
- The newsletter export pages by its explicit order (`lazy()`), so no row is skipped or repeated.
- The sections table reads Move up / Move down neighbours from the table's own records and lists addable types with
  one query (2 queries on `page_sections` instead of 51); `addableTypes()` repeats the rule of
  `PageSectionPolicy::createOfType`, which still authorises the submitted type — change both together.
- The company profile page recomputes its "To fill" badges after a save without reloading the page.

**SEO**

- One `<title>` per page: the Blade fallback title is rendered only when the SSR head has none (T1's
  `app.blade.php`, edited by the fixer); the smoke test checks the raw HTML of `/`, `/fr/about` and `/privacy`.

**Accessibility and RTL**

- Contrast: the live impact and app showcase sections use the dark-tone text colours on their dark surfaces; the empty
  state has a solid surface. `SectionComponentsTest` guards the contrast of every section component in both themes.
- Hero video: no longer hidden from assistive technologies; its label falls back to `landing.hero.background_video`;
  its pause/play toggle sits at the top-end corner above the counters. `BackgroundVideo` is decorative
  (`aria-hidden`) when it has no label and keeps its toggle above later siblings (`z-10`).
- Carousels: the slide width lives on the slide (`slide-class`), buttons stay focusable at the ends (`aria-disabled`)
  and announce no out-of-range slide; the partner marquee gives names their language and direction.
- The consent sheet keeps focus and the end of the page clear of itself while open (inline `scroll-padding-bottom` on
  `<html>` and `padding-bottom` on `<body>`, removed on close; no edit of `app.css` or the layout) and scrolls inside
  itself on short or zoomed viewports (WCAG 1.4.10).
- Every list of the section forms and of the company profile page has visible Move up / Move down buttons; multiple
  file uploads (impact reports, press photos) get a "Change order" modal with move buttons
  (`SectionForm::orderedFiles()`) — the WCAG 2.5.7 alternative chosen over dropping reordering.
- Directional icons are mirrored on right-to-left pages everywhere; the guard (`ContentComponentIconsTest`) now covers
  every Vue file.
- The activity log names Phase 3 subjects with their translated model labels and never shows a sender's or a
  testimonial author's name.

**Test approach**: there is no JavaScript component test runner (no Vitest, jsdom or `@vue/test-utils`; installs need
approval), so Vue behaviour is guarded by Pest tests on the component sources; the consent sheet was also checked in
headless Edge on a scratch copy.

## ADR-066 — Community pages by inheritance (P4-A)

- **Status:** accepted · Phase 4 (contract §8.1)
- **Decision:** abstract pages in `App\Filament\Shared\Community\Pages` (not a discovered folder) with thin final
  subclasses per panel in `App\Filament\{Student,Teacher}\Pages\Community`; the URLs are the same in both panels.

## ADR-067 — Institution scope of community records (P4-B)

- **Status:** accepted · Phase 4
- **Decision:** `spaces`, `posts`, `comments` and `content_reports` carry `institution_id` + `BelongsToInstitution`;
  `space_members`, `reactions`, `bookmarks`, `poll_options` and `poll_votes` have none and are reached through a scoped
  parent. A post takes its space's institution, a comment its post's, a report its target's.

## ADR-068 — Community participants and rule-based member abilities (P4-C)

- **Status:** accepted · Phase 4
- **Decision:** participants are active members with an institution whose primary role is teacher or student (staff and
  alumni included) while `FeatureSettings::community` is on. Partners and administrators have no member UI;
  administrators manage in `/admin`. Member abilities come from membership and space role, not permissions (the Phase 1
  rule "teachers and students hold no permission" stays); admin abilities are Shield permissions.

## ADR-069 — Rich text sanitised twice (P4-D)

- **Status:** accepted · Phase 4 (contract §7)
- **Decision:** Filament `RichEditor` HTML is re-sanitised server-side by our own strict `HtmlSanitizer` configuration
  (not Filament's permissive one) on write and again on output (`safeBody()`); bodies render only through `safeBody()`.

## ADR-070 — Mentions without a table (P4-E)

- **Status:** accepted · Phase 4
- **Decision:** mentions live in the sanitised HTML as `span[data-type=mention]`, normalised server-side (label rewritten
  to the server's display name, unknown or invisible users unwrapped, capped); an edit notifies only newly added mentions.

## ADR-071 — No WebSockets for the feed (P4-F)

- **Status:** accepted · Phase 4
- **Decision:** a `#[Renderless]` count of newer posts is polled every 60 s while the tab is visible; the list changes only
  when the member clicks the indicator.

## ADR-072 — Banned words block, never mask (P4-G)

- **Status:** accepted · Phase 4
- **Decision:** Arabic and French lists (settings) with normalisation (diacritics, tatweel, ى/ة, repeated letters), whole
  words or phrases with optional Arabic proclitics; the text is refused and the error never names the word.

## ADR-073 — Moderation workflow (P4-H)

- **Status:** accepted · Phase 4 (contract §10)
- **Decision:** content is hidden automatically at `auto_hide_threshold` (3) open reports; any hide or remove by a
  moderator or administrator marks the target's open reports `actioned`; unhiding an automatic hide dismisses them;
  every moderation event is audited on the Post/Comment or the Space.

## ADR-074 — Anonymous polls (P4-I)

- **Status:** accepted · Phase 4
- **Decision:** every poll is anonymous; a vote can be changed (not withdrawn) until the poll closes; results show after
  voting, to the author and moderators, and to everyone once closed.

## ADR-075 — Best answer as a timestamp (P4-J)

- **Status:** accepted · Phase 4
- **Decision:** `comments.best_answer_at` marks the best answer (one per question, top-level comments only); no circular
  foreign key from posts to comments.

## ADR-076 — Clubs are spaces (P4-K)

- **Status:** accepted · Phase 4 (`master-prompt-2.md` §3.5, essentials only)
- **Decision:** a club is a space of kind `club`; offices (president, secretary, treasurer) are titles unique per club,
  powers come from the space role; clubs are created in `/admin` only. No annual report.

## ADR-077 — Community files (P4-L)

- **Status:** accepted · Phase 4
- **Decision:** post attachments live on the private `local` disk and are served only by the authorised, throttled route
  `community.files.show` (404 unless the member can view the post, `nosniff`); space covers follow the Phase 3 image rule
  (private original, public re-encoded conversions).

## ADR-078 — Who may publish which post type (P4-M)

- **Status:** accepted · Phase 4
- **Decision:** reflections are for teachers; polls for teachers or the space's owner and moderators; the other types for
  any active, unmuted member.

## ADR-079 — Invisible means 404 (P4-N)

- **Status:** accepted · Phase 4
- **Decision:** other institutions, invite-only spaces for non-members, spaces where the member is banned, hidden content
  for anyone but its author and the moderators, and posts of trashed spaces or soft-deleted authors all answer 404.

## ADR-080 — Community and personal data (P4-O, Law 18-07)

- **Status:** accepted · Phase 4 (contract §11)
- **Decision:** the account purge erases the member's community content (posts with files, comments, reactions, votes,
  bookmarks, memberships, reports by and about them); the personal-data export gains `community`; resolved reports are
  pruned after 180 days (`model:prune`, daily 03:45); community notifications carry `viewData.actor_uuid`, so the purge
  removes those that name the member (for `ContentAutoHidden`, which has no human actor, the content author's UUID).

## ADR-081 — Onboarding step 3 lists real spaces (P4-P)

- **Status:** accepted · Phase 4; amends ADR-033
- **Decision:** the step lists up to 3 real open spaces of the member's institution, read-only ("join them from Community
  after the wizard"); spaces are not linked to causes, so the step no longer previews the chosen causes.

## Phase 4 tracks and integration notes

Deviations from the Phase 4 contract reported by Core and the five tracks and accepted by the Integrator (2026-11-17).
One line each; the rationale is in the code docblocks and the tests.

**Roadmap**: `docs/ROADMAP.md` is replaced by the owner's 12-phase, essentials-only roadmap (AI and extras dropped).
The CHANGELOG closes Phase 3 as `0.3.0` and opens Phase 4 under Unreleased.

**Core**

- A post's author relation goes through the institution scope: if a member later moves institution, their old posts
  lose their author in the member view and answer 404 (same rule as soft-deleted authors).
- Plain-text excerpts (`ContentSanitizer::toPlainText`) drop the content of `script`, `style`, `template` and
  `noscript` elements (integrator fix after p4-admin's report; the HTML sanitiser already dropped it).

**p4-spaces**

- `SpaceMembership::leave()` also withdraws the caller's own pending request (the "cancel request" action).
- `createSpace` authorises only on the member path (no `institution_id`: `can('create')`, kind forced to community,
  institution taken from the owner); with `institution_id` it trusts the admin resource's authorisation and only checks
  that the owner takes part in that institution's community.
- `transferOwnership` requires `Update:Space` (administrators), so a space owner cannot transfer from member panels.
- Nobody acts on their own row or on the owner; coordinators can be muted, banned or removed only by the owner or an
  administrator; `addMember` refuses banned rows (unban first) and the Owner role; a Moderator role needs
  `manageModerators`.
- Business refusals use `spaces.errors.*` keys through `CommunityException`.
- Onboarding step 3 no longer shows the chosen causes; Arabic «الفضاءات» replaces «المساحات»; one Phase 1 onboarding test
  was renamed accordingly.
- The members tab lists the first 60 active members and a count of the rest (no pagination).

**p4-posts**

- Edit and delete are an `EditAction` and a plain `Action` inside the card's dropdown; type and space cannot change on
  edit. Filament saves attachment changes when the edit form validates, before `PostService::update` (guarded by the
  action's `update` authorisation and the upload rules).
- Once a poll has a vote, its options and single/multiple setting stay unchanged without an error (the form disables
  them).
- Pinning a hidden post is refused; an empty vote is refused (a vote can change, not be withdrawn).
- Refusals use `posts.errors.*`; extra public helpers (`FeedQuery::visibleTo`, `HasPostStream::hasMorePosts/
  resetPostStream`, `InteractsWithPostCards::afterPostDeleted`, `PostForm` static helpers).
- Administrators (`Moderate:Post`) get no rows from `FeedQuery` although `PostPolicy::view` lets them view: they moderate
  in `/admin`.
- Service `ValidationException`s from the content pipeline become a danger notification in the composer.

**p4-comments**

- Deleting a top-level comment soft-deletes its replies; a deleted best answer loses `best_answer_at`.
- `NewReplyToComment` goes to the author of the comment actually replied to, even when the reply attaches to the
  top-level comment.
- `markBestAnswer` refuses hidden or trashed comments; choosing the current best answer again does nothing.
- An empty comment after sanitising is refused (`comments.errors.empty`).
- The comment menu calls the moderation actions directly and draws its own hidden badge, notice and reaction buttons
  (the partials' variables were not in the contract). Comments are not paginated.

**p4-moderation**

- Resolving reports authorises the target's `hide` ability (owner/moderators, or `Moderate:Post` in the institution);
  the admin queue also requires `resolve` on the report.
- `ModerationService::remove` authorises `hide`, so authors cannot use the moderation path (they delete through the
  post and comment services).
- In the queue, "Dismiss" on an automatically hidden item also unhides it; "Ban author" bans through
  `SpaceMembership::ban` then hides the item, which actions its reports.
- `ContentAutoHidden` carries the content author's UUID as `viewData.actor_uuid`; it is in the purge list.
- The prune runs `dailyAt('03:45')->onOneServer()->withoutOverlapping()` like the other retention tasks.
- `InteractsWithModeration::moderationArguments(Post|Comment)` is public (used by the comment partial).

**p4-admin**

- Helper `Spaces/Support/SpaceParticipants` (participant search, label, rule, owner lookup), always filtered on the
  space's or form's institution.
- The institution select is disabled on edit (a space never moves between institutions); turning a club into a
  community space clears its offices.
- The posts relation manager shows trashed posts by default; approve/reject of pending requests stays on the member space
  page (an administrator can still add a requester directly).
- The demo seeder uses `teacher@`, `student@`, the first 4 demo teachers and 40 demo students of the primary
  institution, skips with a warning without `DemoUserSeeder`, and seeds 37 comments.

**Integrator**

- The teachers' "Reflections" hub teaser now links to the feed filtered on reflections.
- Cross-track journeys in `tests/Feature/Integration/Community`; community checks in `scripts/smoke-test.sh` (the admin
  resources are checked behind the administrators' 2FA requirement; their behaviour is covered by Pest).

## ADR-082 — Shared campus pages and resources (P56-A)

- **Status:** accepted · Phases 5-6 (contract §8)
- **Decision:** member and organiser pages live in `App\Filament\Shared\Pages\…`, discovered in all four panels, and
  `canAccess()` restricts them by panel and rules; the announcements, events and initiatives resources live in
  `App\Filament\Shared\Resources\…`, registered in the admin and teacher panels, with teacher scoping in
  `getEloquentQuery()` and the policies.

## ADR-083 — Rule-based member abilities on campus (P56-B)

- **Status:** accepted · Phases 5-6
- **Decision:** teachers and students still hold no permission; their abilities come from ownership, participation,
  membership and the messaging rules. Administrator abilities are Shield permissions in the `communication` and
  `activities` groups.

## ADR-084 — Polling, no server push (P56-C)

- **Status:** accepted · Phases 5-6
- **Decision:** no WebSockets. One `wire:poll.10s.visible` refreshes the conversation list and the open thread together
  (deviation: the contract planned a separate 30 s list refresh, which would need a child component); the navigation
  badge is recomputed on full page loads.

## ADR-085 — Messaging rules apply to starting a conversation (P56-D)

- **Status:** accepted · Phases 5-6
- **Decision:** the rules (shared space, event or initiative, open inbox, institution, blocks) apply when a conversation
  is started or someone is added to a group; replying needs only an active participation and, in a one-to-one
  conversation, no block.
- **Institution:** a conversation belongs to the single non-null institution of its participants, so a national
  administrator's conversation with a member belongs to that member's institution; a conversation spanning institutions
  is shared (null). Messages and message reports copy it.

## ADR-086 — Message reports in the existing queue (P56-E)

- **Status:** accepted · Phases 5-6
- **Decision:** message reports are `content_reports` rows with a `Message` target, in the `/admin` report queue with
  their own dismiss and remove actions; no automatic hiding; administrators see only the reported message, its sender
  and the conversation title, never the conversation.

## ADR-087 — Delete for everyone keeps the row (P56-F)

- **Status:** accepted · Phases 5-6
- **Decision:** deleting for everyone soft-deletes the message, blanks its body, removes its files and shows
  «حُذفت هذه الرسالة»; deleting for me writes a `message_deletions` row. Nothing is written to the activity log for
  messages.

## ADR-088 — Notification categories and e-mail preferences (P56-G)

- **Status:** accepted · Phases 5-6
- **Decision:** categories announcements, community, events, volunteering, administration and account, stored in
  `data.viewData.category`; in-app always; e-mail per member preference (community off by default, the others on),
  `account` locked on; e-mail only to active members with a verified address; urgent announcements force the e-mail.
- **Exception:** teacher approval and rejection e-mails are forced (`forcesMail()`), since a rejected member is never
  active and an approved one may not have verified their address yet; the other account e-mails follow the locked
  preference.

## ADR-089 — Partners on campus (P56-H)

- **Status:** accepted · Phases 5-6
- **Decision:** partners get the notification centre and its settings only; no messaging; an announcement may target
  the partner role.

## ADR-090 — Announcements (P56-I)

- **Status:** accepted · Phases 5-6
- **Decision:** national announcements (null institution, national administrators only) or institution announcements;
  teachers target the spaces they own or moderate. `announcements:dispatch` runs every 5 minutes and sends
  `AnnouncementPublished` once (`notified_at`); bodies are sanitised with `ContentSanitizer`.
- **Limits:** national announcements target only all, role or level (faculties, departments and spaces belong to one
  institution); an announcement that expired before it was sent is never sent.

## ADR-091 — Events, waiting list and check-in (P56-J)

- **Status:** accepted · Phases 5-6
- **Decision:** registration is immediate while seats remain, else waitlisted when the waiting list is on, else refused;
  cancelling frees the seat and promotes the oldest waitlisted registration, which is notified. Tickets are 32-character
  random codes; the QR code encodes `route('events.check-in', $code)`; only the organiser or administrators of the
  institution with `Update:Event` check in.

## ADR-092 — Public events (P56-K)

- **Status:** accepted · Phases 5-6
- **Decision:** `asr.public_site.module_routes.events = 'events.index'`; the featured events slot lists the published,
  public, upcoming events of the primary institution (`Institution::primaryId()`); every viewer gets the same "log in to
  register" link so the payload stays cacheable. Module links of the public navigation follow the page language.

## ADR-093 — Volunteering (P56-L)

- **Status:** accepted · Phases 5-6
- **Decision:** sign-up is immediate while places remain; the supervisor may remove a volunteer, who cannot sign up
  again (a volunteer who withdrew can); hours are at most 12 per entry, not in the future and within the initiative's
  dates; approved hours are final.

## ADR-094 — Campus data and personal data (P56-M, Law 18-07)

- **Status:** accepted · Phases 5-6
- **Decision:** the purge erases the member's messages and their files, participations, blocks, preferences, reads,
  registrations, volunteer rows and hours, and the reports by or about them; announcements, events and initiatives the
  member authored stay with a null author. The export gains `messaging`, `announcements`, `events` and `volunteering`.
  Notifications carry `viewData.actor_uuid` where an actor exists; `VolunteerHoursSubmitted` and `VolunteerSignedUp`
  are in the purge list.

## ADR-095 — QR codes through one wrapper (P56-N)

- **Status:** accepted · Phases 5-6 · **flagged for Phase 9**
- **Decision:** `chillerlan/php-qrcode` 5.0.5 is installed only as a transitive dependency (not in `composer.json`);
  `App\Support\Events\EventTicketQr` is the only class that uses it, so it can be swapped. Phase 9 must either require it
  explicitly in `composer.json` (with the owner's approval) or replace it, because a `composer update` of the package
  that pulls it in could remove it.
- **Amended (Phase 9, contract §7.7):** `chillerlan/php-qrcode` is now a direct dependency (`^5.0.5` in
  `composer.json`); the lock is unchanged at 5.0.5 (`DependencyPinTest`). The flag is resolved.

## Phases 5-6 tracks and integration notes

Deviations from the Phases 5-6 contract reported by Core and the five tracks and accepted by the Integrator
(2026-11-17). One line each; the rationale is in the code docblocks and the tests.

**Core**

- `PurgeDeletedAccount::NOTIFICATIONS_ABOUT_THE_ACCOUNT` names the volunteering notifications by `::class`.

**p5-messaging**

- Public methods beyond the §6 signatures: `MessageService::dismissReports()` and `throttle()`,
  `ConversationQuery::forgetUnread()`, `BlockService::hasBlocked()`.
- A member re-added to a group, or a reactivated participant, does not see what was said while away
  (`cleared_before_id` set to the last message).
- The inbox preview shows the latest message unless the member cleared the conversation; a deleted-for-me message may
  still appear there (hidden in the thread, its file answers 404), to keep the inbox at a constant query count.
- The unread badge is memoised in the request attributes; the per-conversation badges refresh with the poll.
- `ContentReportActions::target()` returns null for messages, so the Post/Comment actions stay hidden for them.

**p5-notifications**

- `NewContactMessage` (administration) now also e-mails administrators through `PreferenceAwareMail`;
  `NewTeacherAwaitingApproval` and `NewPartnerApplication` keep their own `toMail`, only the decision to send follows the
  preference.
- Three existing tests assert `category` in the `viewData` payload; the 8 community class comments read "Database (+ mail
  by preference)".
- Known: the JSON-path category filter is tested on SQLite only (MySQL compiles it to `json_unquote(json_extract(…))`,
  to verify in the MySQL run); "mark all read" and "clear" drop the relation's ordering for the bulk query.

**p5-announcements**

- `markRead()` ignores members outside the audience (an administrator previewing); `acknowledge()` refuses them through
  the policy.
- Forced urgent mail is still withheld from inactive members and unverified addresses (`AnnouncementPublished::via()`).
- `readSummary()` and the read report count the current audience only.
- Helpers `AnnouncementService::audiencesFor()` and `targetableSpacesQuery()` keep the form and the service on the same
  rules; the read report is a table widget under the announcement view.
- Not built: restoring trashed announcements in the resource and bulk actions. The acknowledged column runs one audience
  count per visible row that requires acknowledgement.

**p6-events**

- `RegistrationService::remove()` backs the relation manager's "remove" (cancel + promotion); helpers
  `EventTicketQr::url()` and `PublicEventsProvider::events()`/`summary()`; one abstract `EventNotification` base class.
- Re-registering after a cancellation replaces the cancelled row (new ticket, fair place in the waiting list).
- The online link is shown only to registered members and managers.
- Notification titles escape the event title with `e()`, as in Phase 4.

**p6-volunteering**

- `InitiativeService::create()`'s first argument is the acting user: a teacher supervises their own initiative, an
  administrator passes `supervisor_id` (or null: administrators review the hours), a national administrator passes
  `institution_id`.
- `VolunteerHoursService::pendingTotal()` and the activity constants; the hours widget is a stats widget showing
  approved and pending hours.
- Pending hours of a volunteer who withdrew can still be reviewed; the calendar's registered events include waitlisted
  registrations; the supervisor gets a "manage" link on the initiative page.

**Integrator**

- `SiteChrome` builds module links with `LocalizedUrl::route()` (French and English pages linked to the Arabic `/events`).
- Arabic strings with a varying number name the unit first (`messaging.errors.rate_limited`, `notifications.center.clear_old*`).
- Phase 3 tests updated for the events module link; the stub-route test of core now covers only unknown files; the
  level case of `AnnouncementTargetingTest` pins the other students' levels (random factory levels made it flaky).
- Cross-track journeys in `tests/Feature/Integration/Campus`; campus checks in `scripts/smoke-test.sh`.

## ADR-096 — Projects pages and resources (P7-A)

- **Status:** accepted · Phase 7
- **Decision:** students, reviewers, mentors and jurors use shared pages `App\Filament\Shared\Pages\{Projects,Incubator}`;
  the committee uses admin resources (SRFP projects, incubator journeys, pitch days). Teachers never get the resources.

## ADR-097 — Rule-based member abilities (P7-B)

- **Status:** accepted · Phase 7
- **Decision:** leads, members, reviewers, mentors and jurors act through ownership and assignment rules in the
  policies; only committee abilities are Shield permissions (group `projects`).

## ADR-098 — Transitions in services only (P7-C)

- **Status:** accepted · Phase 7
- **Decision:** `ProjectStatus::canTransitionTo()` is the only transition table; every transition writes one
  `status_changed` activity entry (`from`, `to`, `note`) and notifies the team except the actor.

## ADR-099 — Resubmission reopens the reviews (P7-D)

- **Status:** accepted · Phase 7
- **Decision:** a resubmitted project with reviews goes straight back under review; the reviews return to drafts with
  their scores kept and the reviewers get `ReviewAssigned` again. No multi-round history.

## ADR-100 — One rubric scorer (P7-E)

- **Status:** accepted · Phase 7
- **Decision:** fixed criteria enums, integer scores 1–5; SRFP total weighted by `ProjectSettings::rubric_weights`
  (weight 0 = not scored), pitch total = mean/5 × 100, two decimals, both in `RubricScorer`.

## ADR-101 — Simple support voting (P7-F)

- **Status:** accepted · Phase 7
- **Decision:** one support vote per participant per showcased project of their institution (team excluded), inside a
  committee-set window of at most 30 days that closes by time; counts hidden from non-committee until closed.

## ADR-102 — Public projects and incubator pages (P7-G, Law 18-07)

- **Status:** accepted · Phase 7
- **Decision:** `/projects` and `/incubator` (module links `projects.index`, `incubator.index`) show no personal
  names; a project is public only when showcased and its lead consents, a journey only when its student consents; files
  stay on the private disk behind authorised routes. Both pages answer 404 while their feature flag is off.

## ADR-103 — Erasure of projects data (P7-H)

- **Status:** accepted · Phase 7
- **Decision:** the purge removes team rows (the oldest remaining member becomes lead; a project left without members is
  force-deleted with its files), votes, the journey with its canvases, submissions, feedback, entries and scores, and
  the pitch scores the member gave; reviews and feedback they wrote stay with a null author. The export gains `projects`
  and `incubator`.

## ADR-104 — One notification category for projects (P7-I)

- **Status:** accepted · Phase 7
- **Decision:** `NotificationCategory::Projects` (e-mail on by default) covers SRFP and MFI notifications.

## ADR-105 — Committee recipients (P7-J)

- **Status:** accepted · Phase 7
- **Decision:** `ProjectCommittee::for()` = active users with the permission in the institution, plus national
  administrators only when the institution has none.

## Phase 7 tracks and integration notes

Deviations from the Phase 7 contract reported by Core and the two tracks and accepted by the Integrator (2026-11-17).
One line each; the rationale is in the code docblocks and the tests.

**Core**

- `ProjectResource`'s slug is `srfp-projects` (`/admin/srfp-projects`), not `projects`, so it never collides with the
  shared `MyProjects` page; `MfiJourneyResource` is `incubator-journeys`.
- `ProjectUrls.php` carries a `use Filament\Resources\Resource;` import added by Pint; the docblock keeps the fully
  qualified name.

**p7-srfp**

- `ProjectWorkflow::transition()` (`@internal`) is the single place for the lock, `canTransitionTo`, the activity entry
  and the notifications; `ProjectService` reuses it for submit and withdraw (constructor injection).
- `ProjectService::update()` with only `is_public` lets the lead give or withdraw public consent at any status;
  non-leads' `is_public` is ignored in content updates and refused (403) when sent alone.
- Status and voting-window changes are saved without model logging, followed by one explicit `status_changed` /
  `voting_opened` / `voting_closed` entry (no duplicate `updated` entry).
- `ProjectSubmitted` reaches the committee on every submission, including a resubmission that goes back under review.
- A submitted review is final until a resubmission reopens it (`projects.errors.review_submitted`).
- Submission requires problem, target community, solution and at least one cause; budget and duration stay optional.
- In the workspace, review comments, the decision note and attachments are shown to team members only.
- `PublicProjectController` answers 404 while the `projects` flag is off; props `projects` and `categories`.

**p7-mfi**

- Details, Lean Canvas and stage-submission forms on MyJourney open in header-action modals; the page shows the canvas
  read-only.
- Extra helpers `JourneyService::refusal()` (static) and `mentorCandidates()`; shared
  `IncubatorNotificationTarget` and the `RunsIncubatorWrites` trait inside the track's folders.
- `venture_name` is required (at most 120 characters) on start and on every details update.
- A canvas save keeps the latest value of a block left out; the first canvas cannot be empty.
- Review notes and juror comments are limited to 1,000 characters.
- No `messages/*.ts` edit: the locale loaders pick up `incubator.json` automatically.
- `DemoIncubatorSeeder` links the social-enterprise journey to an SRFP project only when its student is on a team.
- Mentor and juror pickers list at most 300 candidates (static searchable options).

**Integrator**

- Public-site tests now expect the `events`, `projects` and `incubator` module links; the unused `placeholder` keys of
  `projects` and `incubator` were dropped.
- The SRFP infolist's transition history reads `App\Models\Activity` (institution-scoped), not the package model.
- Cross-track journeys in `tests/Feature/Integration/Projects`; projects checks in `scripts/smoke-test.sh`.
- The full Larastan run is killed for lack of memory in this WSL (5.7 GB with 20 workers); Phase 7 paths were analysed
  separately and are clean.

## ADR-106 — Platform level vs institution in Phase 8 (P8-A)

- **Status:** accepted · Phase 8
- **Decision:** agreements, news posts, newsletter issues and badges are platform-level (`PlatformLevel`, never
  scoped); talent profiles, point entries and certificates belong to the holder's institution (`BelongsToInstitution`).
  `Agreement.institution_id` is a plain "linked institution" link, not a scope.

## ADR-107 — Talent visibility (P8-B)

- **Status:** accepted · Phase 8
- **Decision:** `private` (owner only) < `institution` (default; active members of the institution and national
  admins) < `partners` (+ partner users) < `public` (+ the public `/talents` page, consent checkbox required).
  `TalentProfile::visibleTo()` is the only directory query; hidden profiles stay visible to the owner and to holders of
  `Update:TalentProfile`. The public page shows no contact data, files or links (Law 18-07).

## ADR-108 — Rule-based outreach abilities (P8-C)

- **Status:** accepted · Phase 8
- **Decision:** as ADR-097: students own their profile, members read the directory, partners read their own
  organisation's agreements, holders read their own points, badges and certificates through policy rules; only
  administrative abilities are Shield permissions (groups `talents`, `partnerships`, `news`, `recognition`).

## ADR-109 — The ASR agreement is the primary agreement (P8-D, amends ADR-062)

- **Status:** accepted · Phase 8
- **Decision:** `AgreementSource` is bound to `RegistryAgreementSource`, which reads the agreement with
  `is_primary = true` (oldest when several); `AgreementRegistry::markPrimary()` keeps exactly one. Same
  `AgreementSummary`, placeholder rule, `requiredFields()` and `rawValue()` as before. `Agreement` is a versioned
  public model, so its changes refresh the cached public pages.

## ADR-110 — Agreement settings moved into the registry (P8-E)

- **Status:** accepted · Phase 8
- **Decision:** settings migration `2026_11_22_800090` copies edited `company_profile.agreement_*` values into one
  primary agreement, then deletes the properties; `down()` is a no-op. Untouched manifest defaults are not copied: on a
  fresh install `PublicSiteSeeder` writes the manifest agreement through `AgreementRegistry::ensurePrimaryFromManifest()`
  (same rule as migration `2026_11_18_300200`, which only changes untouched values).

## ADR-111 — News slugs and locales (P8-F)

- **Status:** accepted · Phase 8
- **Decision:** one ASCII slug per article (editable, unique including trashed, default from the French then English
  title, else `news-<8 uuid chars>`); every article shows in every locale with Arabic fallback and `lang="ar"`;
  bodies are sanitized per locale on save and again on output. Published = `published_at <= now()` and not trashed.

## ADR-112 — Newsletter sending (P8-G)

- **Status:** accepted · Phase 8
- **Decision:** one issue = one locale, sent once to the confirmed subscribers of that locale in chunked batch jobs
  (`allowFailures`, one try per chunk); each mail carries the signed unsubscribe link plus `List-Unsubscribe` and
  `List-Unsubscribe-Post` (RFC 8058). Only counts are stored (Law 18-07); 3 sends per hour per actor.

## ADR-113 — Points ledger (P8-H)

- **Status:** accepted · Phase 8
- **Decision:** append-only ledger, one automatic row per (user, source, subject), values from
  `asr.recognition.points`; written by observers after commit, reversed when the check-in is cleared, the hours
  un-approved or the best answer unset (an accepted project is never reversed); manual adjustments with a reason.

## ADR-114 — Badges and leaderboard (P8-I, P8-J)

- **Status:** accepted · Phase 8
- **Decision:** a badge rule is (metric, threshold), evaluated after each ledger write, awarded once, never
  auto-revoked; manual award and revoke with a reason (logged). The default catalogue is seeded by key in every
  environment. The leaderboard ranks students per institution (all time or this month); members with a private
  profile are counted but shown anonymously.
- **Amended (Phase 9, ADR-124):** a registration created already checked in, or an hours entry created already
  approved, now earns its points on `created` too (same ledger call and unique key), so the Phase 8 limit "automatic
  awards fire on `updated` only" is lifted.

## ADR-115 — Certificates and /verify (P8-K)

- **Status:** accepted · Phase 8
- **Decision:** codes `ASR-XXXX-XXXX` (Crockford base32); holder name and title snapshotted at issue; bulk issuance
  idempotent among non-revoked certificates; printable HTML page (A4 landscape, QR to `/verify/{code}`, no PDF
  library). `/verify` is `noindex`, throttled and shows only status, holder name and title; revoked stays verifiable
  as revoked; the account purge deletes the holder's certificates (verify → not found).

## ADR-116 — Recognition notifications (P8-L)

- **Status:** accepted · Phase 8
- **Decision:** new category `recognition` (mail on by default) for `BadgeEarned` and `CertificateIssued` only; no
  notification for points, news or agreements.

## Phase 8 tracks and integration notes

Deviations from the Phase 8 contract reported by Core and the four tracks and accepted by the Integrator
(2026-11-17). One line each; the rationale is in the code docblocks and the tests.

**Core**

- `CertificateResource`'s slug is `issued-certificates` (`/admin/issued-certificates`), so it never collides with the
  shared `MyCertificates` page (`certificates`).
- Extra Shield custom permissions with their own labels: `Send:NewsletterIssue`, `Award:Badge`, `Revoke:Certificate`,
  plus the `ViewAny:TalentProfile` / `Update:TalentProfile` pair for the directory and hiding.
- `InstitutionCoverageTest` exempts `PlatformLevel` models (they must not use `BelongsToInstitution`; `Agreement`'s
  `institution_id` is a plain link).

**p8-talents**

- Bulk issuance only certifies active members of the subject's institution (a certificate lives in its holder's
  institution, P8-A); refusals throw `RecognitionException` (`certificates.errors.*`, incl. `other_institution` and
  `project_not_showcased`).
- No "send a message" link on `TalentProfileView` (no route starts a conversation with a given user).
- Public `/talents` cards also leave out portfolio links (they may carry contact handles).
- Text search also matches the JSON-escaped form of the term on `skills` (Arabic skills on SQLite); LIKE wildcards are
  stripped from the term.
- The print page uses a local/system font stack only (standalone, no Vite, no third-party requests).
- `CertificateVerifyController` and `verify/Show` take an extra `formUrl` prop (the localized `/verify` URL).

**p8-partners**

- P8-E untouched-defaults rule (ADR-110); `CompanyProfileManifest::defaults()` keeps the `agreement_*` keys for the
  Phase 3 migration, `CompanyProfileSettings::defaults()` filters them out.
- Signatory `name` stays a plain string (Phase 3 data shape); `title` is translatable.
- The manifest field `agreement.document` maps to the primary agreement's file, location "Partnerships → Agreements".
- Small edits outside the ownership list: `PlatformWiringTest`, the `AgreementSource` docblock, `docs/CONTENT_TO_FILL.md`
  (regenerated); `CompanyProfileSettingsPageTest` and `PublicSiteSeederTest` follow the removed agreement settings.

**p8-news**

- `PublicNews::card()` returns one card; extra helpers `related()`, `article()`, `excerpts()`, `image()`,
  `localized()`; `NewsSeo` takes `PageSeoBuilder`, `JsonLd`, `OgImageRenderer` and `PublicNews`.
- `PublicNewsController` answers 404 while the `news` flag is off; prop `indexUrl` on `news/Show`.
- `NewsService` also has `publish()`, `unpublish()`, `slugTaken()`; `NewsletterSender` also has `saveDraft()`,
  `recipientCount()`, `finish()` and logs `newsletter_sent`; refusals throw `NewsException` (`newsletter.errors.*`).
- The send rate limit wraps the whole dispatch, so a refused send does not use one of the 3 hourly sends.
- `SendNewsletterChunk` has `$tries = 1`; skipped subscribers count as neither sent nor failed.
- Demo: 8 articles in total (6 published, 2 featured, 1 scheduled, 1 draft).
- A scheduled article reaching its date refreshes the cached home page and sitemap only when their TTL expires.

**p8-recognition**

- Volunteer-hours entries use the `VolunteerHour` entry as subject (one entry per approved entry, reversed exactly).
- `BadgeAwarder::evaluate(User $user, bool $notify = true)`: the demo seeder awards without notifications.
- `PointsLedger` never evaluates badges itself; the observers and the adjust action do.
- Badge activities (`badge_awarded`, `badge_revoked`) use the member as subject and are purged with the account.
- Ties share a rank (1, 2, 2, 4); `rankOf()` is null for teachers and members without a positive total.
- Automatic awards fire on `updated` only; rows created already checked in or approved earn nothing until a later
  transition or `DemoRecognitionSeeder`.

**Integrator**

- `CommentService::clearBestAnswer()` saves each comment instead of a mass update, so the best-answer points are
  reversed when a best answer is cleared.
- `NewsPost` and `Agreement` added to `PublicSiteServiceProvider::VERSIONED_MODELS` (deleting/restoring an article,
  changing a cover or the primary agreement refreshes the cached public pages).
- `SitemapRobotsTest` counts the news index; unused `pages.company_profile` agreement keys (`notes.agreement`,
  `helpers.agreement_responsible_persons`, `parties`) removed and the agreement section text updated. The
  `fields.agreement_*` labels stay (the manifest still lists those fields).
- Cross-track journeys in `tests/Feature/Integration/Outreach`; outreach checks in `scripts/smoke-test.sh`.

## ADR-117 — Search matching (P9-A)

- **Status:** accepted · Phase 9
- **Decision:** a term is trimmed, its inner whitespace collapsed, and must be 2 to 100 characters
  (`asr.search.min_length`/`max_length`), else no query runs. Matching is `LIKE '%term%'` with `%`, `_` and `\`
  escaped, through `SearchTerm::apply()` on whitelisted, qualified columns; user input only travels in bindings. The
  `escape` literal is driver-specific (`SearchTerm::escapeLiteral()`: SQLite has no default escape character).
- **Limits:** case folding follows the collation (SQLite: ASCII only); no Arabic diacritics or hamza folding;
  translatable JSON columns (news) are matched on the raw JSON, so terms containing `"` or `\` may miss; LIKE also
  matches inside HTML tags of rich-text bodies; MySQL with `NO_BACKSLASH_ESCAPES` would reject the escape clause.

## ADR-118 — Search visibility and panels (P9-B, P9-C)

- **Status:** accepted · Phase 9
- **Decision:** each source returns exactly what its module already shows the viewer (institution scope plus the
  module rule, copied from the policy); every hit passes `Gate::allows('view')`, tested per type and role. Students
  and teachers search what they take part in, the admin panel what the member may list (each type also needs the
  permission of the page its link opens, so a link never answers 403), partners talents and news only. A type whose
  feature flag is off is unavailable; the Search page opens only when at least one type is available.
- **Consequence:** Filament renders the topbar field only when a resource of the panel is globally searchable, so
  the student, teacher and partner panels show no topbar field; the Search page in their navigation covers them.

## ADR-119 — Insights scope (P9-D)

- **Status:** accepted · Phase 9
- **Decision:** the dashboard KPIs and trends follow the current institution view, cached per view, metric and hour
  for `asr.insights.cache_ttl` (600 s). Monthly buckets are computed in PHP (no driver-specific date functions).
  Buckets: members and new members by `created_at` of active users, posts by `created_at`, events held by `ends_at`
  (status not cancelled, so an ended draft also counts), check-ins by `checked_in_at`, approved hours by `worked_on`,
  active projects by `created_at`, certificates by `issued_at`; windows end now. Widgets need `View:Insights`.

## ADR-120 — Reports and exports (P9-E, P9-E2)

- **Status:** accepted · Phase 9
- **Decision:** a Reports page (`/admin/reports`, `View:Reports`) offers five queued Filament exports (members,
  attendance, volunteer hours, projects, certificates) in XLSX and CSV, each also gated by `viewAny` of its model,
  scoped by the hidden institution Context (ADR-041), with formula-injection prevention and no phone, e-mail
  (except members) or review notes. `EventRegistration` and `VolunteerHour` `viewAny` is true for everyone, so
  `View:Reports` is the effective gate for those two.

## ADR-121 — Security headers and hardening (P9-F)

- **Status:** accepted · Phase 9
- **Decision:** `SecurityHeaders` is prepended to the `web` and `api` groups (and in every panel stack), so the
  401/302/429 responses of route middleware carry the headers too. CSP comes from `asr.security.csp` (`'self'` only;
  `'unsafe-inline' 'unsafe-eval'` for scripts is the documented Livewire/Alpine trade-off); HSTS only in production
  over HTTPS; headers already set by a response are kept. Secure session cookies default to on in production.
  Sitemap and robots get cache headers and drop the session middleware; check-in, attendance and certificate print
  are throttled.

## ADR-122 — Mobile API authentication (P9-G)

- **Status:** accepted · Phase 9
- **Decision:** `/api/v1` uses Sanctum personal access tokens (ability `mobile`, 90-day expiry, name = device).
  Sign-in refuses inactive accounts and requires a TOTP or recovery code when 2FA is confirmed; it is throttled by
  `api-tokens`. A password reset and a password change on the profile page revoke every token; logout revokes the
  current token and its devices. Errors render as JSON. Contract: `docs/api.md`.

## ADR-123 — Devices (P9-H)

- **Status:** accepted · Phase 9
- **Decision:** one row per FCM token, re-bound to the caller and the current token when registered again, at most
  10 per member (least recently seen dropped). The token is never returned by the API nor exported; another
  member's device answers 404. No push sending yet.

## ADR-124 — Points on create (P9-I, amends ADR-114)

- **Status:** accepted · Phase 9
- **Decision:** `EventRegistrationObserver` and `VolunteerHourObserver` also award on `created` when the row is
  already checked in or approved (same idempotent ledger key, after commit).

## Phase 9 tracks and integration notes

Deviations from the Phase 9 contract reported by Core and the four tracks and accepted by the Integrator
(2026-11-17). One line each; the rationale is in the code docblocks and the tests.

**Core**

- Shield config: the search page and the two insights widgets are excluded from generated permissions (rule-based /
  custom `View:Insights`); `View:Insights` and `View:Reports` joined the `reports` group with their labels.
- Three older tests follow the larger `reports` group: `RoleResourceTest`, `RoleMatrixTest` and the
  `PublicSiteJourney` support (both new permissions are institution-scoped).
- The LIKE escape literal is chosen per driver (ADR-117).

**p9-search**

- News outside /admin returns published posts linking to the public `news.show` page (`NewsPostPolicy::view` is
  admin-only), so tests check publication there instead of the Gate.
- Student project visibility copies `ProjectPolicy::view` (team, reviewer, or showcased with voting started) rather
  than the §6.1 wording; teacher project hits open `ReviewProject`.
- /admin link targets: posts → their space's edit page, initiatives → `InitiativeResource` edit, announcements → view,
  events → `ViewEvent`; each type also needs that page's permission (`Update:Space`, `Update:Initiative`,
  `Update:NewsPost`, `View:Announcement`; events and talents also `isAdministrator()`).
- Sources extend a new abstract `PanelSource::forPanel()`; `GlobalSearch` gained `top()` and `isAvailable()`; the
  interface is unchanged. Topbar result details are keyed (`search.type`) for Filament's `array<string, string>`.
- Extra keys in `search.php`: `label`, `all`, `types`, `type`, `idle`.
- Known: /admin announcements include drafts and expired ones (as the resource lists them);
  `RoleResource::searchRoleNames` still passes `%`/`_` unescaped (bindings only, harmless).

**p9-insights**

- Stats for events held, attendance and volunteer hours link to the Reports page (no admin event/initiative
  resource); the others link to their resource only when `canAccess()` allows it.
- Teachers, students and partners opening `/admin/reports` get the panel-access 302 to their own panel; the media cell
  gets 403.
- Known: a certificate without a title in the export language shows the fallback-locale title; dashboard numbers lag
  up to about 10 minutes (cache).

**p9-mobile**

- Comment "load more" limits rendering, not the query (constant query count; actions still resolve by UUID). Known: a
  notification link to a comment beyond the newest 20 lands without that comment rendered until "load more".
- The messages indicator hook checks `Messages::canAccess()` instead of a list of panel ids.
- `ConversationQuery`: the latest-message subquery now also drops `InstitutionScope` and `SoftDeletingScope`,
  matching the outer query. Known: the inbox preview ignores `cleared_before_id`, as before.
- 360 px audit notes: tables sit in horizontal scrollers and wide tables (6+ columns) hide secondary columns below
  `md`; three inline icon actions (about 120 px) stay inline instead of a group (§7.5 asks for more than 2); the
  space members actions wrap (`flex-wrap`); the 7xl (MyJourney) and 4xl modals only cap their width, so they fit;
  `ResponsiveMarkupTest` checks these rules heuristically (scroller within 8 lines, one responsive modifier per wide
  table).

**p9-security**

- The contract's `UpdateUserPassword` does not exist; the profile page (`EditProfile::handleRecordUpdate`) revokes the
  tokens on a password change (integrator, tested).
- Cache headers only on sitemap.xml and robots.txt (`/og/*` is a redirect, which `SetCacheHeaders` ignores).
- Throttles on check-in, attendance and print use inline limits (`throttle:120,1`, `10,1`, `30,1`).
- The token login looks up `User::withTrashed()` without the institution scope (runs before the institution is
  resolved); deleted accounts get "inactive", not the credentials message.
- Query-count tests cover events, volunteering, talents, community feed, space page and notifications (panel and API).
- Findings — fixed by the integrator: headers missing on route-middleware responses (MEDIUM, ADR-121); password
  change not revoking tokens (HIGH, ADR-122); `DELETE /api/v1/devices/{unknown}` revealing the model class (LOW, the
  route now answers a plain 404). Logged: CSP `'unsafe-inline' 'unsafe-eval'` for scripts (LOW); `/og/*` without
  Cache-Control (LOW); API 2FA attempts limited only by `api-tokens` (INFO, equivalent to the web limiter).

**Integrator**

- `OutreachWorld` checks in and approves its "older" rows quietly (`saveQuietly`), keeping the Phase 8 fixture's
  empty ledger under ADR-124.
- Cross-track journeys in `tests/Feature/Integration/Quality`; quality checks in `scripts/smoke-test.sh`.

## ADR-125 — Android app as a Capacitor shell (P10)

- **Status:** accepted · Phase 10
- **Decision:** the Android app is a Capacitor 8 project in `mobile/` whose `server.url` is the platform
  (`ASR_SERVER_URL`, default `https://asr.univ-ghardaia.dz` [TO CONFIRM]; app id `dz.univghardaia.asr` [TO CONFIRM]).
  Every module works at once from one code base; native work is limited to push, App Links, file chooser and
  downloads, back button, external links, offline screen, splash and status bar. No native screens, no iOS.

## ADR-126 — Device registration on the web session (P10)

- **Status:** accepted · Phase 10
- **Decision:** the WebView registers its FCM token with `POST /native/devices` on the web session (auth, CSRF,
  `EnsureApiAccountIsActive`, `throttle:10,1`, Android only); no bearer token ever reaches WebView storage. The device
  uuid is kept in the session (`asr.native_device`); the `Logout` event deletes that device, and
  `ApiTokenIssuer::revokeAll()` (password reset or change, purge) now deletes every device of the member.

## ADR-127 — FCM HTTP v1 without a new package (P10)

- **Status:** accepted · Phase 10
- **Decision:** `FcmClient` signs an RS256 JWT with `openssl_sign` from the service-account JSON (`ASR_FCM_CREDENTIALS`)
  and calls Google with the Laravel HTTP client; the access token is cached `expires_in - 300` s, a 401 refreshes it
  once. The channel is left out of `via()` when FCM is not configured or the member has no device. HTTP 404,
  `UNREGISTERED` and `SENDER_ID_MISMATCH` delete the device; other failures are logged without the token and never
  thrown.

## ADR-128 — Push mirrors the in-app notification (P10)

- **Status:** accepted · Phase 10
- **Decision:** every categorised notification (`SendsByPreference`) is pushed with the Filament title and body as
  plain text (body ≤ 180 characters) and the first action URL only when it is on this site's host. No push
  preference table: Android settings control push. Non-categorised mails are never pushed.

## ADR-129 — APK distribution through App releases (P10)

- **Status:** accepted · Phase 10
- **Decision:** the signed APK is published through the Phase 3 **App releases** admin resource and `/app/download`;
  no copy under `storage/app/public` and no new download route. The AAB goes to Google Play.

## ADR-130 — Builds without Firebase (P10)

- **Status:** accepted · Phase 10
- **Decision:** without `google-services.json` the Gradle build succeeds (the template applies the Google services
  plugin only when the file exists) and the shell appends `ASRApp/<version> (push=0)` to the user agent, so the bridge
  never calls `PushNotifications.register()`. The current builds are `push=0` until a Firebase project exists.

## ADR-131 — Help centre as versioned Markdown, print-CSS quick starts (P11)

- **Status:** accepted · Phase 11
- **Decision:** guides are Markdown files in `resources/help/{ar,fr,en}/` (no database, no front matter; titles,
  summaries and keywords in `lang/*/help.php`), rendered by league/commonmark (GFM, `html_input: strip`, unsafe links
  dropped) and post-processed with PHP 8.4 `Dom\HTMLDocument` (heading ids, table of contents, localized internal
  links, external links `noopener`), cached per file modification time. Search is server-side over title, summary,
  keywords and body with Arabic normalization. Quick-start "PDF" sheets are A4 print-CSS pages (`/help/{role}/print`,
  noindex, QR to the guide); no PDF library.

## Phases 10-11 tracks and integration notes

**p10-server**

- Only `android` is accepted on `POST /native/devices`; inactive accounts are tested with the factory's `suspended`
  and `unverified` states.
- The bridge stores `asr.push.asked` (localStorage, ask for notification permission once) and `asr.native.launch`
  (sessionStorage, handled launch URL) — two keys the contract does not name.
- FcmClient also logs (never throws) a refused OAuth grant or a connection error, and treats an incomplete
  service-account JSON as disabled.
- Known: the bridge's runtime behaviour (plugins on `window.Capacitor.Plugins` from the remote origin, the `ASRApp`
  user-agent marker) is checked statically only; a device test is pending.

**p10-shell**

- build-tools 35.0.0 (Android Gradle Plugin 8.13 default, used by the Capacitor 8 template) instead of 36.x.
- Command-line tools extracted with `python3 -I -m zipfile` when `unzip` is missing (no sudo).
- `android:allowBackup=false` (template default `true`): no backup of cookies or WebView data (Law 18-07).
- Template example tests and unused vector launcher drawables removed; theme colours use the brand palette.
- `-PasrAppId` overrides the application id at Gradle level (`build.sh` passes `ASR_APP_ID`); `ASR_DEV=1` enables
  WebView debugging for debug builds only.
- The root `.gitignore` is unchanged: `mobile/.gitignore` and `mobile/android/.gitignore` cover node_modules, build
  outputs, `google-services.json`, `*.jks`, `*.keystore`, `*.p12`, `keystore.properties`.
- The offline URL is substituted in the synced (Git-ignored) assets copy.
- The upload keystore exists only on the build machine (`~/.local/share/asr-toolchain/android/keys/`): the owner must
  back it up offline before any Play upload. On Android 8-9 downloads go to the app's own Downloads folder (no storage
  permission).
- Known: not run on an emulator or device (no emulator in WSL); the `docs/mobile.md` device checklist is open.

**p11-engine**

- `Dom\HTMLDocument` (HTML5 parser, UTF-8 native) instead of `DOMDocument` for the post-processing pass.
- `HelpCentre` exposes `toc()`, `related()`, `card()`, `normalize()` and `usePath()` (tests) beyond §6.5.
- Help pages use a dedicated `HelpSeo` (like `NewsSeo`) instead of `SeoBuilder::forUtility()`, which is always
  noindex and takes no route parameters; they are indexable unless the site is in non-indexable mode.
- Sitemap help entries have no lastmod, changefreq monthly, priority 0.5 (index) / 0.4 (guides); print pages are
  excluded. The sanitising fixture lives in `storage/framework/testing/help-<pid>`.
- Known: a search reads the 16 cached renderings (fine on Redis; a database cache store would add a query per guide).

**p11-content**

- fr/en guides link locale-prefixed public paths; ar uses unprefixed paths; panel paths stay unprefixed. `/privacy`
  and `/cookies` are allowed link targets.
- The institution administrator is «مدير المؤسسة الجامعية», the existing role label, not the contract's suggestion.
- Forbidden-word lists are in `HelpContentTest`; fr «cours» and fr/en «mentor» are allowed because the UI uses them.
- Lengths are not asserted: the partner (614) and institution admin (686) English guides are slightly under the
  700-word target; Arabic counts run lower by nature.
- Known: the admin guide does not name the institution-view switcher, and the partner guide does not name the "Become
  a partner" button — to check against the UI.

**Integrator**

- `SitemapRobotsTest` counts include the help index and the 16 guides in three locales.
- `docs/CONTENT_TO_FILL.md` stays generated: `asr:content-to-fill` gains a static "Android app and help centre"
  section (app id, host, keystore DN, SHA-256, Firebase, support contact) instead of a hand edit, so `--check` holds.
- Cross-track journeys in `tests/Feature/Integration/{Mobile,Help}`; help, print, App Links and native-device checks
  in `scripts/smoke-test.sh`.

## ADR-132 — MySQL 8.4 for development and tests; SQLite stays the fast default of phpunit.xml

- **Status:** accepted · post-v1.0.0
- **Context:** production is MySQL (Hostinger may run MariaDB), but migrations and the Pest suite had only run on
  SQLite.
- **Decision:** a user-space MySQL 8.4 LTS (official generic minimal tarball, MD5-checked, in
  `~/.local/share/asr-toolchain/mysql`; missing libaio/libnuma/libncurses from Ubuntu `.deb`s via `apt-get download`)
  is started with `scripts/mysql-start.sh` / stopped with `scripts/mysql-stop.sh` (127.0.0.1:3306, utf8mb4_unicode_ci,
  databases `asr` and `asr_testing`, user `asr` allowed on `asr_testing%` for parallel runs). `.env.example` and the
  local `.env` default to MySQL; SQLite still works. `phpunit.xml` keeps in-memory SQLite (no server needed; 286 s vs
  446 s for the 5334 tests with 4 processes); `composer test:mysql` runs the full suite on `asr_testing` with 4 parallel processes, like the CI MySQL job.
  The Hostinger template uses `DB_CONNECTION=mysql` (the driver supports MariaDB).
- **MySQL fixes:** JSON columns do not keep object key order, so tests compare translation/settings arrays with
  `toEqual` (order-insensitive) instead of `toBe`; MySQL compares JSON text case-sensitively, so the talent search
  lowercases `skills` and the term; MySQL returns JSON in a normalized form, so logged raw translation values are
  canonicalized (`App\Models\Concerns\LogsTranslatableActivity`, sorted keys) and unchanged translations no longer
  appear in "updated" activity entries.

## ADR-133 — QA fix loop: deviations from earlier contracts (QA plan, master prompt #3)

- **Status:** accepted · post-v1.0.0 (QA bugs in `docs/qa/BUGS.md`)
- **News cover (QA-003):** supersedes "cover on the public disk" (Phase 8 contract, ADR P8-F). The cover follows the
  Phase 3 public image rule (ADR P3-N, `HasPublicImageConversions`): original on the private `local` disk, only the
  re-encoded `card` WebP (no EXIF/GPS) on the public disk. Reason: photo metadata (GPS, camera, date) was publicly
  downloadable (Law 18-07, minimal data). No data migration: no production install existed.
- **Owner contact details (QA-006):** the contact e-mail and the six social accounts given in the QA plan §8 are
  recorded in the company-profile manifest as `known` (source: owner), become `GeneralSettings` defaults, and the
  settings migration `2026_11_24_100000_fill_owner_contact_details` fills them only where an installation still has
  empty or `[TO FILL` values (administrator edits are never replaced; `down()` clears only untouched values).
- **API (QA-004, QA-005):** `SetLocale` also runs in the `api` group (no session: `Accept-Language`, then Arabic), as
  docs/api.md always said; authenticated v1 routes require the token ability `mobile` (Sanctum `CheckAbilities`).
- **Migrations (QA-002):** every migration and settings migration has a `down()`; `scripts/qa/build-check.sh` rolls the
  79 migrations back one step at a time on MySQL and migrates again.
- **Deploy (QA-008):** settings are cached without expiry, so `deploy-hostinger.sh` runs `settings:clear-cache` after
  the migrations (site in maintenance mode) and on rollback; docs/DEPLOYMENT.md lists the step.
- **Unchanged, pending owner decisions:** wrong-panel redirect (302, not 403), agreement reminders/expiry/transitions
  (Phase 8 non-goals), messaging to the national admin.

## ADR-134 — Home hero redesign: rotating headline and the arch cover (owner request, post-v1.0.0)

- **Status:** accepted · post-v1.0.0
- **Decision:** the home hero is no longer the minimal text-and-image block. It keeps one `h1` (the A/B headline from
  the admin), one preloaded cover image (`hero.poster`, framed by a Mozabite arch on the brand zellige) and at most two
  calls to action. A headline written "lead: word, word, word" shows its lead and one word at a time; each word goes with
  one pillar of the programme (learn, live, prove) on a card over the cover. The eyebrow and the partnership line
  (university and company from the settings) are shown again. No counters, video, carousel, gradients or display face.
- **Accessibility:** screen readers get the whole headline once; the rotation pauses on hover or focus, in a hidden tab,
  with the pause button or a chosen pillar (WCAG 2.2.2) and never starts with reduced motion. Pillar copy is UI copy
  (`landing.hero.pillars.*`), not company facts. Guarded by `SectionComponentsTest`.
- **Cover:** the bundled `hero-poster.svg` stays the vector default; the illustrated community is a `hero.poster` site
  image uploaded as content (replaceable in Admin > Site images).

## ADR-135 — Home hero: one centred screen, no cover image (owner request, amends ADR-134)

- **Status:** accepted · post-v1.0.0 · amends ADR-134
- **Decision:** the home hero fills the first screen (`100svh` minus the 4rem header) and is centred: eyebrow, the `h1`
  (lead and rotating word with its drawn underline), the supporting sentence and at most two calls to action. The cover
  image and the pillar card are gone; the headline stands in a Mozabite arch (two outlines, filled with the page colour)
  cut into a full-width zellige wall that fades out before the next section. A bottom row carries the partnership line
  and, for a rotating headline, one progress bar per word (choosing one stops the rotation) and the pause button.
- **Accessibility:** unchanged from ADR-134: the whole headline for screen readers, pause on hover, in a hidden tab, with
  the pause button or a chosen word (WCAG 2.2.2), nothing moves with reduced motion. Guarded by `SectionComponentsTest`.
- **Content:** the `hero.poster` site image and the section's cover upload are still presented but no longer shown on the
  home hero (like the video and screens fields before them); the pillar copy (`landing.hero.pillars.*`) was removed.

## ADR-136 — Sign-up without e-mail verification (owner request)

- **Status:** accepted · supersedes "Student → active, must verify email" (Phase 1 contract, Fortify section)
- **Decision:** `CreateNewUser` stamps `email_verified_at` when the account is created, so Laravel sends no verification
  message and the member goes straight to the page they wanted, their panel or the pending page. Fortify's
  `emailVerification` feature stays on for accounts an administrator marks unverified and for older unverified accounts;
  e-mail changes and partner invitations still confirm the address.
- **Consequence:** `email_verified_at` no longer proves that a self-registered member owns the address. The
  institution's e-mail domain restriction checks only what was typed, so approval is the real affiliation check.
