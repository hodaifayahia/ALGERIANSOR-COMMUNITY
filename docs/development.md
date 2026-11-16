# Development guide

How to work on the ASR platform: toolchain, daily commands, conventions, tests, translations and the checklist for a
new module. The binding rules are in `CLAUDE.md` (golden rules) and the phase contract
(`docs/architecture/phase-*-contract.md`); decisions and deviations are logged in `docs/decisions.md`.

## 1. Toolchain

PHP 8.5, Composer and Node 26 are installed in user space (`~/.local/share/asr-toolchain`, see ADR-001). Shell startup
files are never modified, so put the toolchain on PATH explicitly:

```bash
# Inside WSL, once per shell
cd ~/app
source scripts/toolchain-env.sh

# Or prefix a single command
bash scripts/run php artisan about
```

From Windows PowerShell (no `$`, double quotes or `&&` in the command line; write a script for anything longer):

```powershell
wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run php artisan test --compact tests/Feature/Core
```

Edit files from Windows through `\\wsl.localhost\Ubuntu\home\houdaifa\app\...`. The full production-like stack
(system PHP, MySQL 8.4, Valkey/Redis, Meilisearch, Chromium libraries, Supervisor) is installed by the user with
`sudo bash scripts/setup-wsl.sh`; it prints the `.env` lines to switch from SQLite.

## 2. Daily commands

| Command | What it does |
|---|---|
| `composer dev` | `php artisan dev`: runs `php artisan serve` (http://localhost:8000), `php artisan queue:listen --tries=1 --timeout=0`, `php artisan pail --timeout=0` (log tail) and `npm run dev` (Vite) together in the `@laravel/multiplex` terminal UI. `php artisan dev:list` lists them; `--stream`, `--inline` and `--tabs` change the layout. |
| `composer test` | Clears the cached configuration and runs Pest (`composer test -- --filter=Name` passes options through). |
| `composer lint` | `pint --test`: reports PHP style issues without changing files. |
| `composer format` | `pint`: fixes the PHP style. |
| `composer analyse` | Larastan/PHPStan with `phpstan.neon` (level 6). |
| `composer ci` | `lint` + `analyse` + `test`: the PHP part of CI. |
| `npm run lint` | ESLint on `resources/js` (`npm run lint:fix` applies safe fixes). |
| `npm run format:check` | Prettier check of `resources/js` and `resources/css` (`npm run format` formats them). |
| `npm run types` | Type-checks the front end with vue-tsc. |
| `npm run build` | Production build of the client and the SSR bundle (`bootstrap/ssr`); `build:client` and `build:ssr` build one side. |
| `php artisan inertia:start-ssr` | Starts the SSR service after a build; without it pages fall back to client rendering. |
| `bash scripts/smoke-test.sh` | After `npm run build` and `migrate --seed`: starts `php artisan serve` and the SSR service, checks the server-rendered public pages, the language switch and the sign-in of the demo accounts with curl, then stops both servers. |
| `php artisan migrate --seed` | Creates the schema, reference data (roles, the primary institution, faculties, causes) and, only when `APP_ENV` is `local`, `testing` or `demo` (`DemoUserSeeder::ENVIRONMENTS`), the demo content: members of the primary institution (alumni included), the second demo institution, the showcase partner organisations (never public), a partner account and fictional partner applications. Staging or preview servers never receive the shared-password accounts. |
| `php artisan asr:permissions-matrix` | Regenerates `docs/permissions.md` from `config/asr-permissions.php` (`--check` fails when it is stale; CI runs it). |
| `php artisan asr:purge-deleted-accounts` | Erases accounts deleted more than `ASR_ACCOUNT_PURGE_AFTER_DAYS` days ago (scheduled). |
| `php artisan asr:purge-partner-applications` | Retention of partner applications (ADR-044, daily at 03:30): erases withdrawn and rejected applications after their periods, expires unreviewed ones, anonymises the contact details of approved ones. |

Never run `config:cache`, `route:cache`, `optimize` or `filament:optimize` in development, and never `migrate:fresh` on
someone else's database. If the browser says "Unable to locate file in Vite manifest", run `npm run build` or
`composer dev`.

## 3. Conventions (summary)

- **Models** follow `app/Models/User.php`: `#[Fillable]` / `#[Hidden]` attributes, a `casts()` method, bigint primary key
  plus a public `uuid` (`App\Models\Concerns\HasPublicUuid`, used as route key), soft deletes on user content,
  `LogsActivity` for audited models (`Spatie\Activitylog\Models\Concerns\LogsActivity`, v5 namespaces).
- **Authorization:** every model has a policy registered with `Gate::policy`; checks use
  `$user->checkPermissionTo('Action:Subject')` plus the business rule. Permission names live in
  `config/asr-permissions.php` (Shield format). There is no `Gate::before` bypass (ADR-006).
- **Validation:** every HTTP write uses a Form Request; Filament forms validate with field rules; Fortify actions use a
  dedicated rules class.
- **Enums:** every status or type is a string-backed enum in `app/Enums` with TitleCase cases, implementing Filament's
  `HasLabel` through `App\Enums\Concerns\HasTranslatedLabel` (labels in `lang/*/enums.php`).
- **Text:** no hardcoded interface text in PHP, Blade or Vue: every string is a translation key in Arabic, French and
  English (section 5).
- **RTL-first:** logical utilities only (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`, `text-start`, `text-end`,
  `border-s`, `rounded-s`…); mirror directional icons; Arabic body line-height 1.8 (section 6).
- **Theme:** brand tokens in `resources/css/brand/tokens.css` shared by the public site and the Filament theme; dark mode
  with the `.dark` class and Filament's `localStorage['filament:theme:mode']` (`light`, `dark`, `system`; `theme` is
  read as a fallback), so the site and the panels share one preference (ADR-028).
- **Accessibility:** labels on every control, visible focus, alt text, WCAG AA contrast in light and dark mode, usable
  at 360 px. After a failed submission, an Inertia form calls `focusFirstInvalid()`
  (`resources/js/components/ui/focus-first-invalid.ts`) from its `onError` and after client-side checks: focus moves to
  the first invalid field, or its error is announced when focus is already there (`tests/Unit/Auth/FormErrorFocusTest.php`).
- **Privacy (Law 18-07):** collect the minimum, record consent, keep sensitive files on the private disk and serve them
  with signed URLs, no third-party requests (fonts, avatars, analytics are local).
- **PHP style:** curly braces always, constructor property promotion, explicit return and parameter types, PHPDoc with
  array shapes rather than inline comments.

## 4. Tests, style and static analysis

- Pest feature tests live in `tests/Feature/<Area>/` (one folder per owner), unit tests in `tests/Unit/<Area>/` for
  framework-free logic. Feature tests run on in-memory SQLite with `RefreshDatabase`, the roles and permissions seeded
  and Vite disabled (`tests/Pest.php`); `phpunit.xml` turns Inertia SSR off. Use the factories and their states
  (`User::factory()->teacher()`, `->pending()`, `->withTwoFactor()`, `->forInstitution($institution)`, `->partner()`,
  `->alumni()`…) and the helpers `createUser()`, `createInstitution()`, `primaryInstitution()`, `asAdmin()` (an
  institution-less national administrator), `asInstitutionAdmin()`, `asPartner()`, `asTeacher()`, `asStudent()`,
  `asStaff()`. `TestCase::be()` forgets the resolved institution view whenever a test switches users. A test that
  simulates an Inertia visit sends `inertiaHeaders()` (Inertia flag + asset version), otherwise a GET answers 409 as
  soon as `npm run build` has produced a manifest.
- Cross-module journeys (registration → verification → onboarding, teacher approval, admin 2FA, settings that drive
  other modules, the language switch, media cell access) live in `tests/Feature/Integration`, with their helpers in
  `tests/Feature/Integration/Support/Journey.php`. Extend them when a change crosses module boundaries.
- Institution isolation: the admin isolation suite lives in `tests/Feature/Admin/Isolation` (two-institution fixture
  `Support/TwoInstitutions.php`, export round trip through a real queue worker), the cross-institution and partner
  journeys in `tests/Feature/Isolation`. A journey that signs a new member in over HTTP and then acts as another user
  calls `Journey::signOut()` and `$this->flushSession()` (the session otherwise keeps the first password hash).
- Cover every policy (full permission matrix), endpoint (authentication, authorization, validation) and workflow
  transition. Control time, randomness and outbound HTTP.
- Run the narrowest tests, with a private compiled-view folder when several people test at once:

  ```bash
  bash scripts/run env VIEW_COMPILED_PATH=/tmp/asr-views-$USER php artisan test --compact tests/Feature/Core
  ```

- Against MySQL (after `scripts/setup-wsl.sh`):
  `bash scripts/run env DB_CONNECTION=mysql DB_DATABASE=asr_platform_testing DB_USERNAME=asr DB_PASSWORD=… php artisan test`.
- **Pint:** `vendor/bin/pint --format agent <paths>` on the files you changed. `pint --dirty` formats every uncommitted
  file of the working tree; avoid it while other people's changes are uncommitted.
- **Larastan:** `vendor/bin/phpstan analyse <paths> --memory-limit=768M` for your files, `composer analyse` for the
  whole code base (level 6, `phpstan.neon`; never lower the level).
- **ESLint** (`eslint.config.js`): Vue `flat/recommended`, typescript-eslint recommended, the core rules TypeScript does
  not cover, `vue/no-bare-strings-in-template` (no untranslated template text) and Prettier compatibility.
  `<script setup lang="ts">` is required in `.vue` files.
- **Prettier** (`.prettierrc.json`): 4 spaces, single quotes, 120 columns, Tailwind classes sorted by
  prettier-plugin-tailwindcss (also inside `cn()`, `clsx()` and `cva()`). PHP, Blade and Markdown are not formatted by
  Prettier (`.prettierignore`).

## 5. Translation workflow

1. **Groups and ownership.** PHP strings live in `lang/{ar,fr,en}/<group>.php`; each group has one owner (contract §7).
   Shared groups: `asr`, `enums`, `navigation`, `models` (Core). Framework groups (`auth`, `pagination`, `passwords`,
   `validation`, `actions`, `http-statuses`) and `lang/{ar,fr}.json` belong to tooling (B6). The public site uses
   vue-i18n catalogues split per namespace, `resources/js/i18n/locales/<locale>/<namespace>.json` (ADR-046): a new
   namespace is a new file in each of the three locale folders, merged by `resources/js/i18n/index.ts`.
2. **Write Arabic first**, in natural Modern Standard Arabic, then French and English that read naturally. Keep the
   same keys in the three files.
3. **Placeholders** (`:name` in PHP, `{name}` in vue-i18n) must appear in every locale. An Arabic letter may be attached
   to a PHP placeholder (`و:max`). In vue-i18n write a literal `@` as `{'@'}` (e-mail addresses), otherwise the message
   fails to compile.
4. **Numbers.** Arabic noun agreement changes with the number. Prefer constructions without a counted noun
   ("عدد الأعضاء: :count") or use `trans_choice` with the Arabic forms (`{0} …|{1} …|{2} …|[3,10] …|[11,*] …`).
5. **Field names in validation messages** come from `lang/*/models.php` (`attributes.*`), merged into
   `validation.attributes`. Add a new form field label there (Core) or in your Form Request's `attributes()`.
6. **Framework files** were reviewed by hand (ADR-020): do not run `php artisan lang:update` or `lang:reset`.
7. **Quality gates** (`tests/Feature/I18n`, run with the suite):
   - application groups: identical keys in ar/fr/en, no empty value, same placeholders;
   - framework groups: every English line translated in ar and fr with the same placeholders;
   - vue-i18n catalogues: identical keys, no empty message, same interpolations, no unescaped `@`;
   - Arabic catalogues: at least 85 % of the strings containing letters are in Arabic script (brand names excluded);
   - templates: no physical-direction styling (section 6).

   ```bash
   bash scripts/run php artisan test --compact tests/Feature/I18n tests/Unit/I18n
   ```

## 6. RTL and the direction guard

Arabic is the default locale, so the layout is built right-to-left first. Use logical utilities everywhere:

| Physical (rejected) | Logical (use) |
|---|---|
| `ml-*`, `mr-*`, `pl-*`, `pr-*` | `ms-*`, `me-*`, `ps-*`, `pe-*` |
| `left-*`, `right-*` | `start-*`, `end-*` |
| `text-left`, `text-right` | `text-start`, `text-end` |
| `border-l`, `border-r` | `border-s`, `border-e` |
| `rounded-l`, `rounded-tr`… | `rounded-s`, `rounded-se`… |
| `float-left`, `margin-left:` | `float-start`, `margin-inline-start:` |

`tests/Feature/I18n/LogicalDirectionClassesTest.php` scans `resources/js/**/*.{vue,ts}` and
`resources/views/**/*.blade.php` and reports `file:line class → replacement` (variants such as `md:`, `hover:`,
negative values and `!important` included). Classes scoped with `rtl:` or `ltr:` are accepted (for example
`rtl:-scale-x-100` on an arrow icon). A justified exception goes in the test's `$allowlist` with a reason; stale entries
fail the test.

## 7. Adding a module (checklist)

1. Read the phase contract: names, tables, routes and file ownership. Anything outside your files goes in your report.
2. **Enums** for every status/type (`app/Enums`, string-backed, TitleCase, translated labels).
3. **Migration** (bigint PK + `uuid`, foreign keys and indexes on foreign keys, status and dates, soft deletes for user
   content) — schema changes belong to the owner of `database/**`.
4. **Model** in the attribute style, `HasPublicUuid`, relations with generics, casts, `HasTranslations` for content
   fields (Arabic required), `LogsActivity` when auditable; **factory** with meaningful states; **seeder** with realistic
   Arabic data (`database/data/*.json`).
5. **Permissions** in `config/asr-permissions.php`, re-seed, `php artisan asr:permissions-matrix`; a **policy** with
   `checkPermissionTo()` + business rules, registered with `Gate::policy`.
6. **Writes** through Form Requests (HTTP) or field rules (Filament).
7. **Filament**: resource in the right panel namespace (`App\Filament\{Admin,Teacher,Student,Partner}`), navigation
   group from `App\Filament\Navigation\NavigationGroup`, translated labels, table search/filters/bulk actions/export.
8. **Public pages** (Inertia + Vue): i18n keys in the three catalogues, logical utilities, dark mode, accessible markup,
   360 px layout, SSR-safe code.
9. **Institutions** (ADR-041), decided for every new table and every new code path:
   - **Trait or explicit decision:** a table that holds institution data gets `institution_id` from its first
     migration and the model uses `App\Models\Concerns\BelongsToInstitution`; a platform-level table (like
     organisations and partner applications) says so in the model's PHPDoc. `InstitutionCoverageTest` checks the trait
     against the schema.
   - **Scoped rules:** Eloquent queries are scoped automatically; `Rule::exists`/`Rule::unique`, `DB::table()` and raw
     SQL are not. Use `App\Support\Institutions\ScopedRules` or an explicit `where('institution_id', …)`.
   - **Deliberate bypasses:** cross-institution code (national counts, notifications to national administrators,
     console commands, public pages) uses `withoutInstitutionScope()`, `Institution::withoutGlobalScopes()` or
     `CurrentInstitution::runUnrestricted()`, with a PHPDoc line saying why; code that creates institution-less rows
     runs in `runUnrestricted()`.
   - **Unscoped actor relations:** relations that name who acted (causer, approver, reviewer, `graduatedBy`, members)
     drop `InstitutionScope`, so a national administrator acting in an institution is still shown.
   - **Bulk actions** authorise each record (`authorizeIndividualRecords()`), so a selection can never touch another
     institution's rows.
   - **Context-safe jobs:** queued work relies on the hidden Context that mirrors the dispatching request's view; never
     cache the institution in a static or a singleton, and test queued exports through a real worker (not `sync`).
   - **Public routes** carry the `institution.public` middleware, so public pages are platform-wide whatever the
     visitor's auth state.
   - **Isolation tests:** an institution administrator of A cannot list, open, search, select, export or change a
     record of B (extend `tests/Feature/Admin/Isolation` or add your own two-institution test).
10. **Translations** in ar → fr → en with identical keys.
11. **Tests**: policies (full matrix), endpoints (auth, authorization, validation), workflow transitions, notifications;
    the I18n gates stay green.
12. **Quality**: Pint on your PHP files, Larastan on your paths, `npm run lint`, `npm run format:check` and
    `npm run types` for front-end changes.
13. **Docs**: log deviations in `docs/decisions.md`; update `docs/stack-compatibility.md` when an approved package is
    added; keep `.env.example` in sync with new `env()` calls.
