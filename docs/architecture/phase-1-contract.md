# Phase 1 contract — Foundation

Shared, binding contract for everyone building Phase 1 (see `docs/spec/master-prompt.md` §16.1:
"install stack, auth, roles, 3 panels, shared theme (RTL + dark), faculties, user profiles, onboarding wizard, settings, seed users").
Names, schemas and ownership below are fixed. If something here is impossible or wrong, do not silently diverge:
implement the closest correct thing and report the deviation.

Installed versions (do not change dependencies): PHP 8.5.12, Laravel 13.42, Filament 5.11.4 (Livewire 4),
Inertia v2 (inertia-laravel 2.0.28, @inertiajs/vue3 2.3.x), Fortify 1.42, Sanctum 4.4, spatie/laravel-permission 8.5,
filament-shield 4.3.1, medialibrary 11.23 (+ filament plugin 5.11), translatable 6.15 (+ solution-forest/filament-translate-field 3.1),
activitylog 5.1.5, sluggable 6.0, settings 3.10 (+ filament plugin 5.11), stechstudio/filament-impersonate 5.7,
Pest 5.3 (+laravel, +livewire plugins), Larastan 3.15, Vue 3.5, TypeScript 5.9, Vite 8, Tailwind 4.3, vue-i18n 11, reka-ui 2.11,
@lucide/vue, @vueuse/core 15, @fontsource (ibm-plex-sans-arabic, inter variable, amiri).

---

## 1. Domain model (owned by Core)

### 1.1 Enums — `app/Enums` (string-backed, TitleCase cases, implement `Filament\Support\Contracts\HasLabel`; labels via `__('enums.<enum_snake>.<value>')`)

| Enum | Cases (value) | Extra API |
|---|---|---|
| `Role` | `Admin` (admin), `Teacher` (teacher), `Student` (student), `MediaCell` (media_cell) | `isPrimary(): bool`, `static primary(): array` (Admin, Teacher, Student), `panelId(): ?string` (admin/teacher/student/null), HasColor, HasIcon |
| `MemberType` | `Student`, `Teacher`, `Staff` | `defaultRole(): Role` (Student→Student, Teacher→Teacher, Staff→Student), HasColor, HasIcon |
| `AcademicLevel` | `L1` (l1), `L2` (l2), `L3` (l3), `M1` (m1), `M2` (m2), `Phd` (phd) | `cycle(): string` (licence/master/doctorate), `order(): int` |
| `AccountStatus` | `Pending`, `Active`, `Suspended`, `Rejected` | `canSignIn(): bool` (pending/active true), HasColor, HasIcon |
| `Locale` | `Ar` (ar), `Fr` (fr), `En` (en) | `direction(): string` (rtl/ltr), `nativeName(): string` (العربية/Français/English), `carbonLocale(): string` (ar→`ar_DZ` if present in Carbon, else `ar`), `static default(): self`, `static fromAcceptLanguage(?string): ?self` |
| `ProfileVisibility` | `Public`, `Platform`, `Private` | HasIcon |

Staff members get the **student** primary role (participant panel) with `member_type = staff`.

### 1.2 Tables (edit the base users migration directly — no production data exists)

**users**: `id`, `uuid` (unique), `name` (string 150, full name in Latin script), `name_ar` (string 150, full name in Arabic script),
`email` (unique), `email_verified_at`, `password`, `status` (string 20, index, default `pending`), `status_reason` (text, null),
`status_changed_at`, `approved_at`, `approved_by` (FK users, nullOnDelete), `locale` (string 5, default `ar`), `last_login_at`,
`onboarded_at`, `privacy_consent_at`, `terms_accepted_at`, `consent_version` (string 20, null), `remember_token`, timestamps,
soft deletes. (Fortify's two-factor migration and passkeys migration stay as they are.)

**faculties**: `id`, `uuid`, `code` (string 20, unique), `slug` (unique), `name` (json, translatable), `short_name` (json, null),
`description` (json, null), `sort_order` (unsigned small int, 0), `is_active` (bool, true), timestamps.

**departments**: `id`, `uuid`, `faculty_id` (FK, restrictOnDelete, index), `code` (string 30, null), `slug` (unique),
`name` (json), `sort_order`, `is_active`, timestamps.

**user_profiles**: `id`, `user_id` (FK unique, cascadeOnDelete), `member_type` (string 20, index), `level` (string 10, null, index),
`student_id` (string 32, null, unique), `employee_id` (string 32, null, unique), `faculty_id` (FK null, nullOnDelete, index),
`department_id` (FK null, nullOnDelete, index), `phone` (string 20, null), `bio` (text, null), `skills` (json, null — list of strings),
`visibility` (string 20, default `platform`), timestamps.

**causes** (SDG-style causes; reused by initiatives later): `id`, `uuid`, `slug` (unique), `sdg_number` (unsigned tiny int, null, unique),
`name` (json), `short_name` (json, null), `description` (json, null), `color` (string 7), `icon` (string 64, null — Heroicon enum case name),
`sort_order`, `is_active`, timestamps. Pivot **cause_user**: `user_id`, `cause_id` (both FK cascade), `created_at`; composite PK.

Plus the already-published tables: settings, permission tables, media, activity_log, notifications, jobs/job_batches/failed_jobs,
cache, sessions, imports/exports/failed_import_rows, personal_access_tokens, passkeys.

### 1.3 Models — `app/Models` (Laravel 13 attribute style: `#[Fillable([...])]`, `#[Hidden([...])]`, `casts()` method)

- Trait `App\Models\Concerns\HasPublicUuid`: uses `HasUuids` with `uniqueIds(): ['uuid']`, `getRouteKeyName(): 'uuid'` (bigint PK stays).
- **User** implements `FilamentUser`, `HasName`, `HasAvatar`, `MustVerifyEmail`, `HasMedia`, `HasLocalePreference`;
  traits: HasFactory, Notifiable, HasRoles, HasApiTokens, TwoFactorAuthenticatable, InteractsWithMedia, LogsActivity, SoftDeletes,
  HasPublicUuid, `Lab404\Impersonate\Models\Impersonate`.
  - Relations: `profile(): HasOne<UserProfile>`, `causes(): BelongsToMany<Cause>`, `approver(): BelongsTo<User>`.
  - Accessors: `display_name` (locale-aware: `name_ar` when locale is ar, else `name`), `initials`.
  - Role helpers: `primaryRole(): ?Role`, `isAdmin()`, `isTeacher()`, `isStudent()`, `isMediaCell()`, `homePanelId(): ?string`.
  - State helpers: `isActive()`, `isPending()`, `needsOnboarding(): bool` (teacher/student primary role and `onboarded_at` null).
  - `homeUrl(): string` — unverified → `route('verification.notice')`; pending → `route('account.pending')`; otherwise the home panel URL
    (`Filament::getPanel($id)->getUrl()`), falling back to `/`.
  - `canAccessPanel(Panel $panel)`: account active (status active, not trashed) AND email verified AND role↔panel match:
    admin panel ⇐ Admin or MediaCell role; teacher panel ⇐ Teacher; student panel ⇐ Student.
  - `getFilamentName()` → display_name; `getFilamentAvatarUrl()` → avatar `thumb` conversion URL or null.
  - `preferredLocale()` → `locale`. `canImpersonate()` → `checkPermissionTo('Impersonate:User')`; `canBeImpersonated()` → not admin, active.
  - Media collection `avatar` (single file, public disk, image mimes jpg/png/webp) with conversions `thumb` (128×128 webp) and
    `preview` (512×512 webp). Conversions re-encode images (this strips EXIF).
  - Activity log: name, name_ar, email, status, locale; only dirty; no empty logs; never password/remember_token/two_factor_*.
- **UserProfile**: belongsTo user/faculty/department; casts member_type/level/visibility enums, skills array.
- **Faculty**: HasTranslations (`name`, `short_name`, `description`), HasSlug (from French name, fallback code), HasPublicUuid,
  LogsActivity; `departments()`, `profiles()`, `members()` (HasManyThrough User via user_profiles); scopes `active()`, `ordered()`.
- **Department**: HasTranslations (`name`), HasSlug, HasPublicUuid, LogsActivity; `faculty()`, `profiles()`, `members()`.
- **Cause**: HasTranslations (`name`, `short_name`, `description`), HasPublicUuid; `users()`; scopes `active()`, `ordered()`.
- Translatable content falls back to **Arabic** (`Translatable::fallback(fallbackLocale: 'ar', ...)` — verify API).
  UI strings fall back to `en` (`APP_FALLBACK_LOCALE=en`) so missing vendor strings never show raw keys.

### 1.4 Factories & seeders
Factory states — User: `admin()`, `teacher()`, `student()`, `staff()`, `mediaCell()`, `pending()`, `suspended()`, `rejected()`,
`unverified()`, `onboarded()`, `notOnboarded()`, `withTwoFactor()`. Creating a user with a role state also creates its profile.
Seed datasets live in `database/data/*.json` (faculties/departments, causes, Algerian names, verse/hadith) — seeders read them.

`DatabaseSeeder` → `RolesAndPermissionsSeeder`, `FacultySeeder`, `CauseSeeder` (always) and, outside production only, `DemoUserSeeder`:
1 admin, 15 teachers (+2 pending), 300 students across faculties/levels (L1–L3 heavier), ~25 staff, 2 media-cell members,
1 suspended account; realistic Arabic + Latin names, `@univ-ghardaia.dz` emails, student ids `YYYY47NNNNNN`, Algerian mobiles
(05/06/07 + 8 digits), 2–5 causes each, skills from a curated Arabic list, `created_at` spread over 12 months, most onboarded.
Named demo accounts (password `password`, local only): `admin@`, `teacher@`, `student@`, `newstudent@` (not onboarded),
`pending.teacher@`, `media@` (student + media_cell), `staff@` — all `@univ-ghardaia.dz`.

---

## 2. Roles, permissions, policies (owned by Core)

- spatie roles: `admin`, `teacher`, `student` (primary — exactly one per user) and `media_cell` (auxiliary, optional).
- Permission names use Shield's format `{Action}:{Subject}` (PascalCase, `:` separator), e.g. `ViewAny:User`, `Update:Faculty`,
  pages `View:ManageGeneralSettings`, widgets `View:<WidgetClass>`. Custom: `Approve:User`, `Impersonate:User`, `Access:AdminPanel`.
- `config/asr-permissions.php` is the single source of truth: `permissions` (every name) and `roles` (role → names).
  **Admin holds every permission explicitly** (seeder syncs `Permission::all()`); there is **no Gate::before bypass**, so business rules
  in policies (e.g. cannot delete or impersonate yourself) apply to admins too.
- Shield config: `super_admin` → name `admin`, `define_via_gate` false; `panel_user` disabled; discovery of all panels enabled;
  custom permissions above declared. `RolesAndPermissionsSeeder` is idempotent and clears the permission cache.
- Policies in `app/Policies` for User, Faculty, Department, Cause, Role (Shield's role model), Activity (registered with `Gate::policy`).
  Pattern: `return $user->checkPermissionTo('Update:Faculty') && <business rule>;` (never `hasPermissionTo`, which throws).
- `php artisan asr:permissions-matrix` renders `docs/permissions.md` (permissions × roles table) from the config.

---

## 3. Panels, access, locale (owned by Core; branding by B1)

| Panel | id / path | Discovery namespaces | Dashboard page |
|---|---|---|---|
| Admin | `admin` / `/admin` (default panel) | `App\Filament\Admin\{Resources,Pages,Widgets}` | `App\Filament\Admin\Pages\Dashboard` |
| Teacher | `teacher` / `/teacher` | `App\Filament\Teacher\{Resources,Pages,Widgets}` | `App\Filament\Teacher\Pages\Dashboard` |
| Student | `student` / `/student` | `App\Filament\Student\{Resources,Pages,Widgets}` | `App\Filament\Student\Pages\Dashboard` |

All panels also discover `App\Filament\Shared\Pages`. Shared configuration lives in `App\Filament\Concerns\ConfiguresAsrPanel`
(core: id/path, middleware, auth middleware, profile page, database notifications, user menu, discovery) and
`App\Filament\Concerns\AppliesAsrBranding` (B1: visuals). Each provider calls both.

- **No Filament login/registration/password reset/email verification pages.** The single login is Fortify at `/login` (Inertia).
  Unauthenticated panel requests redirect to `route('login')`.
- Panel `middleware`: Laravel defaults + `App\Http\Middleware\SetLocale` (after StartSession).
- Panel `authMiddleware` order: `EnsureUserCanAccessPanel` (guests pass through; suspended/rejected/trashed → logout + login with
  message; unverified → `verification.notice`; pending → `account.pending`; wrong panel → own `homeUrl()`), Filament `Authenticate`,
  then `EnsureTwoFactorIsConfigured` (admin panel; when `config('asr.security.admin_two_factor_required')`, admins without confirmed
  2FA are redirected to the Security page, which stays reachable together with logout) and `EnsureOnboardingIsComplete`
  (teacher/student panels; redirect to the Onboarding page until `onboarded_at` is set; profile/security/privacy/logout stay reachable).
- Shared pages (`App\Filament\Shared\Pages`), slugs fixed: `Security` (`security`, 2FA management — B2), `Privacy` (`privacy`,
  data export + account deletion — B3), `Onboarding` (`onboarding`, hidden from navigation, teacher/student only — B3).
  Profile: `App\Filament\Shared\Pages\Auth\EditProfile` registered with `->profile(...)` (B3). User menu: profile, security, privacy,
  language switcher (B1 render hook), logout.
- Navigation groups enum `App\Filament\Navigation\NavigationGroup` (HasLabel, sorted, labels in `lang/*/navigation.php`):
  Program البرنامج, Community المجتمع, Activities الأنشطة, Projects المشاريع, Members الأعضاء, Communication الاتصال,
  Recognition الاعتراف, Settings الإعدادات (admin panel order).
- **Locale** (`SetLocale`, web group + panels): authenticated user's `locale` → session `locale` (guests) → `Accept-Language`
  (ar/fr/en) → `ar`. Sets app locale and Carbon locale (`Locale::carbonLocale()`). `GET /locale/{locale}` (`locale.switch`)
  stores session + user preference and redirects back. Filament switches to RTL automatically for `ar`.
- Web routes (core creates; B2 may extend `routes/web.php` but must keep these): `/dashboard` (`dashboard`, auth → `homeUrl()`),
  `/locale/{locale}`, `/account/pending` (`account.pending`, auth → `Inertia::render('account/Pending')`).
- `config/asr.php`: `security.admin_two_factor_required` (env `ASR_ADMIN_2FA_REQUIRED`, default true),
  `privacy.consent_version` ('2026-11'), `privacy.account_purge_after_days` (env, 30), `registration.max_causes` (8),
  `registration.max_skills` (10), `uploads.avatar_max_kb` (2048).

---

## 4. Settings (classes + migrations by Core; Filament pages by B5)

`app/Settings`, migrations in `database/settings`. Translatable values are arrays keyed `ar|fr|en` (ar required); each class
offers `translated(string $property, ?string $locale = null): string` falling back to ar.

- `GeneralSettings` (`general`): `site_name`, `site_short_name`, `tagline` (arrays), `contact_email`, `contact_phone` (?string),
  `address` (array), `social_links` (array: email, youtube, facebook, x, instagram, tiktok → ?string),
  `logo_light_path`, `logo_dark_path`, `favicon_path` (?string, public disk; null = bundled defaults).
  Defaults: ar "منصة المسؤولية الاجتماعية الجزائرية" / fr "Plateforme de la Responsabilité Sociale Algérienne" /
  en "Algerian Social Responsibility Platform"; short name "ASR"; tagline "تعلَّمها، عِشها، أثبِتها" / "Apprendre, vivre, prouver" /
  "Learn it, live it, prove it".
- `BrandingSettings` (`branding`): `primary_color` #0E7C86, `secondary_color` #1F6F4A, `accent_color` #C8892B.
- `HomepageSettings` (`homepage`): `hero_title`, `hero_subtitle`, `hero_primary_cta`, `hero_secondary_cta` (arrays),
  `show_values_block` (true), `show_live_counters` (true).
- `RegistrationSettings` (`registration`): `registration_open` (true), `restrict_email_domains` (false),
  `allowed_email_domains` (['univ-ghardaia.dz']), `teachers_require_approval` (true), `staff_require_approval` (false).
- `FeatureSettings` (`features`): booleans `community, messaging, announcements, events, initiatives, projects, incubator,
  talents, agreements, partners, news, newsletter, gamification, web_push` (all true) + `enabled(string $feature): bool`.
- Reading settings during panel configuration must be lazy (closures) and fail safe (defaults if the settings table is missing).

---

## 5. Auth & public shell (B2)

- Fortify features: registration, resetPasswords, emailVerification, twoFactorAuthentication (confirm + confirmPassword).
  Disable updateProfileInformation/updatePasswords (profile lives in Filament) and passkeys (table kept for later). `home` = `/dashboard`.
- Views → Inertia pages in `resources/js/pages/auth/*` (Login, Register, ForgotPassword, ResetPassword, VerifyEmail,
  TwoFactorChallenge, ConfirmPassword) and `resources/js/pages/account/Pending.vue`; public `resources/js/pages/Home.vue` (minimal
  hero until Phase 2). Root view `resources/views/app.blade.php` (`lang`, `dir`, early dark-mode script, `@inertiaHead`).
- Login/2FA/registration/verification responses redirect with `$user->homeUrl()`. Suspended/rejected accounts cannot sign in
  (localized error). Pending teachers can sign in (to verify email) and land on `account.pending`.
- Registration fields: `name_ar`, `name` (Latin), `email` (+ domain whitelist from RegistrationSettings), `password` (+confirmation,
  `Password::defaults()`), `member_type`, `faculty_id`, `department_id` (must belong to faculty), `level` (required for students),
  `student_id` (required, unique, for students) / `employee_id` (optional for teachers/staff), `phone` (optional, Algerian format),
  `causes` (optional, ≤ max), `skills` (optional, ≤ max), `privacy_consent` + `terms` (accepted, stored with `consent_version`).
  Student → active, must verify email. Teacher → pending (if `teachers_require_approval`), admins notified. Staff → per setting.
  Rate-limit registration. Validation rules live in a dedicated rules class used by `CreateNewUser`.
- Inertia shared props: `app` (name, short_name, locale, direction, locales[]), `auth.user` (uuid, name, name_ar, display_name,
  email, avatar_url, role, home_url, email_verified, status) or null, `flash` (success, error, status), `branding` (logo URLs, colors).
- Frontend: `resources/js/{app.ts,ssr.ts}`, `pages/`, `layouts/`, `components/ui/` (Reka UI based), `components/brand/`, `composables/`,
  `i18n/` (vue-i18n; messages in `i18n/locales/{ar,fr,en}.json`, identical keys), `lib/utils.ts` (`cn`), `types/`.
  `vite.config.ts` inputs: `resources/css/app.css`, `resources/js/app.ts`, **`resources/css/filament/theme.css`**; `ssr: resources/js/ssr.ts`.
  Dark mode: `.dark` class on `<html>`, preference in `localStorage.theme` = `light|dark|system` (same key/values as Filament).
- The 2FA management page (`App\Filament\Shared\Pages\Security`): enable (password confirmation in the modal) → QR (SVG) + setup key
  → confirm with code → recovery codes (show/regenerate) → disable. Uses Fortify's action classes directly.

## 6. Branding & theme (B1)

Token names are fixed (Tailwind v4 `@theme` in `resources/css/brand/tokens.css`, imported by `resources/css/app.css` and
`resources/css/filament/theme.css` — one theme file shared by all three panels):
colors `primary`, `secondary`, `accent`, `sand`, `ink`, `gray` (50–950, values below); fonts `--font-sans`
("Inter Variable", "IBM Plex Sans Arabic", system-ui…), `--font-arabic` ("IBM Plex Sans Arabic", "Inter Variable", …), `--font-display`
("Amiri", serif); radii `--radius-card` (1rem), `--radius-control` (0.75rem); shadows `--shadow-soft`, `--shadow-card`;
utility `bg-zellige` (subtle geometric pattern). Arabic body line-height 1.8. Fonts are bundled via @fontsource (no third-party
font requests). PHP mirror: `App\Support\Brand\Palette` (same hex values) + generator for custom colors from BrandingSettings.

Filament colors: primary → `primary`, gray → `gray`, success → `secondary`, warning → `accent`, danger → red, info → sky;
also register `secondary` and `accent` names. Buttons and badges must keep WCAG AA text contrast in light **and** dark mode.

```json
{
  "primary":   {"50":"#EFFAFC","100":"#D8F2F6","200":"#B3E4EA","300":"#85CFD7","400":"#55B1BC","500":"#2B959F","600":"#0E7C86","700":"#03666F","800":"#025158","900":"#013F44","950":"#00292D"},
  "secondary": {"50":"#F0FBF4","100":"#DBF5E5","200":"#BAEACD","300":"#90D6AF","400":"#65BB8D","500":"#429F71","600":"#2D875C","700":"#1F6F4A","800":"#145839","900":"#0B432A","950":"#022B19"},
  "accent":    {"50":"#FFF6EC","100":"#FFEEDA","200":"#FFDBB0","300":"#F6C27F","400":"#E1A350","500":"#C8892B","600":"#AB710E","700":"#8C5A01","800":"#6D4500","900":"#513300","950":"#321E00"},
  "sand":      {"50":"#FAF7F2","100":"#F3F0E9","200":"#E7E2DB","300":"#D6D1C8","400":"#A8A299","500":"#767169","600":"#5C5851","700":"#47433D","800":"#33302A","900":"#24211C","950":"#13100C"},
  "ink":       {"50":"#F5F8FC","100":"#ECF0F6","200":"#DEE3EB","300":"#CBD2DC","400":"#9BA4B0","500":"#697380","600":"#4F5967","700":"#3A4553","800":"#27313F","900":"#1B2430","950":"#09111C"},
  "gray":      {"50":"#FAF7F2","100":"#F3F0E9","200":"#E5E2DD","300":"#D1D2CB","400":"#9EA59F","500":"#697573","600":"#4F5B5F","700":"#3D444E","800":"#27313F","900":"#1B2430","950":"#09111C"}
}
```
Brand anchors: primary-600 #0E7C86, secondary-700 #1F6F4A, accent-500 #C8892B, sand-50 #FAF7F2, ink-900 #1B2430.
Checked: white/primary-600 4.95:1, white/secondary-700 6.12:1, ink-900/accent-500 5.27:1, gray-500/white 4.78:1,
gray-400/gray-900 6.21:1, ink-900/sand-50 14.65:1. Use dark text on accent-400/500.

Logo: source `resources/images/brand/algeriansor-logo.jpg` (ALGERIANSOR COMMUNITY, white background). Produce a transparent PNG/WebP;
in dark mode show it on a light rounded plate (black/brown parts have poor contrast on dark). Favicon + apple-touch icon too.
No third-party avatar service: register a local initials avatar provider.

---

## 7. File ownership (Phase 1)

Only the owner edits a file. Need a change elsewhere? Describe it in your final report instead.

| Owner | Files |
|---|---|
| **Core** (stage 1, before everyone) | `app/Enums`, `app/Models`, `app/Policies`, `app/Settings`, `app/Http/Middleware/{SetLocale,EnsureUserCanAccessPanel,EnsureTwoFactorIsConfigured,EnsureOnboardingIsComplete}.php`, `app/Http/Controllers/{HomeRedirectController,LocaleController,PendingAccountController}.php`, `app/Providers/AppServiceProvider.php`, `app/Providers/Filament/*` (B4 may then edit only the `plugins` of AdminPanelProvider; B3 may tweak layout options of Teacher/Student providers), `app/Filament/Concerns/ConfiguresAsrPanel.php`, `app/Filament/Navigation/*`, `app/Console/Commands/PermissionsMatrixCommand.php`, `bootstrap/app.php`, `bootstrap/providers.php`, `config/{app,asr,asr-permissions,filament-shield,permission,settings,media-library,activitylog}.php`, `database/**` (migrations, factories, seeders, settings, data), `routes/web.php` (initial), `tests/Pest.php`, `tests/TestCase.php`, `tests/Feature/Core/**`, `tests/Unit/Core/**`, `lang/*/{asr,enums,navigation,models}.php`, `phpstan.neon`, `pint.json`, `docs/permissions.md`, **stubs** listed below |
| **B1** branding & theme | `resources/css/brand/**`, `resources/css/filament/**`, `app/Filament/Concerns/AppliesAsrBranding.php`, `app/Support/Brand/**`, `app/Filament/AvatarProviders/**`, `app/Providers/BrandingServiceProvider.php`, `resources/views/components/brand/**`, `resources/views/filament/hooks/**`, `public/images/brand/**`, `public/favicon.*`, `public/apple-touch-icon.png`, `lang/*/branding.php`, `tests/Feature/Branding/**` |
| **B2** auth & public shell | `config/fortify.php`, `config/inertia.php`, `app/Providers/FortifyServiceProvider.php`, `app/Actions/Fortify/**`, `app/Http/Responses/**`, `app/Http/Requests/Auth/**`, `app/Rules/**`, `app/Http/Middleware/HandleInertiaRequests.php`, `app/Http/Controllers/PendingAccountController.php` (after core), `app/Listeners/Auth/**`, `app/Notifications/Auth/**`, `app/Filament/Shared/Pages/Security.php` + its view, `routes/web.php` (extend only), `resources/views/app.blade.php`, `resources/views/vendor/mail/**`, `resources/css/app.css`, `resources/js/**`, `vite.config.ts` (replaces vite.config.js), `tsconfig.json`, `package.json` (scripts), `lang/*/account.php`, `tests/Feature/Auth/**` |
| **B3** onboarding, profile, hubs | `app/Filament/Shared/Pages/{Onboarding,Privacy}.php`, `app/Filament/Shared/Pages/Auth/**`, `app/Filament/Teacher/**`, `app/Filament/Student/**`, `app/Actions/Account/**`, `app/Console/Commands/PurgeDeletedAccountsCommand.php`, `routes/console.php`, `app/Providers/OnboardingServiceProvider.php`, `resources/views/filament/shared/**`, `resources/views/filament/teacher/**`, `resources/views/filament/student/**`, `resources/views/components/asr/**`, `lang/*/{onboarding,profile,privacy,dashboard}.php`, `tests/Feature/{Onboarding,Profile,Privacy,Dashboards}/**` |
| **B4** admin resources | `app/Filament/Admin/{Resources,Widgets}/**`, `app/Filament/Admin/Pages/Dashboard.php`, `app/Filament/Exports/**`, `app/Notifications/Admin/**`, `app/Providers/AdministrationServiceProvider.php`, `resources/views/filament/admin/**`, `lang/*/admin.php`, `tests/Feature/Admin/**` |
| **B5** settings | `app/Filament/Admin/Pages/Settings/**`, `app/Providers/SettingsServiceProvider.php`, `resources/views/filament/settings/**`, `lang/*/settings.php`, `tests/Feature/Settings/**` |
| **B6** tooling & docs | `README.md`, `AGENTS.md`, `docs/{decisions,stack-compatibility,development}.md`, `scripts/setup-wsl.sh`, `.env.example`, `.github/**`, `eslint.config.js`, `.prettierrc*`, `.prettierignore`, `composer.json` (scripts only), framework lang files `lang/*/{auth,pagination,passwords,validation,http-statuses,actions}.php` + `lang/{ar,fr}.json`, `tests/Feature/I18n/**`, `tests/Unit/I18n/**` |

**Stubs Core must create** (minimal but valid; the owner replaces them): `app/Filament/Concerns/AppliesAsrBranding.php` (no-op),
`app/Filament/Shared/Pages/{Security,Privacy,Onboarding}.php` + views, `app/Filament/Shared/Pages/Auth/EditProfile.php`,
`app/Filament/{Admin,Teacher,Student}/Pages/Dashboard.php`, `resources/views/app.blade.php` (Inertia root),
`resources/css/brand/tokens.css` (final token names + the palette above), `resources/css/brand/base.css`,
`resources/css/filament/theme.css` (shared theme importing Filament's theme + tokens; delete the admin-only theme),
empty `app/Providers/{BrandingServiceProvider,OnboardingServiceProvider,AdministrationServiceProvider,SettingsServiceProvider}.php`
(registered in `bootstrap/providers.php`), and `PendingAccountController`.

## 8. Working rules for parallel agents

- Translation groups: only edit your own `lang/*/<group>.php` files; add every key to **ar, fr and en**. Arabic is written first,
  in natural Modern Standard Arabic; French and English must read naturally too. Shared groups (asr, enums, navigation, models)
  belong to Core.
- Tests: Pest feature tests under your own `tests/Feature/<Area>/`; only exercise your code plus Core (complete before you start).
  Cross-module flows are written by the integrator. Run tests with a private compiled-view path to avoid collisions:
  `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run env VIEW_COMPILED_PATH=/tmp/asr-views-<you> php artisan test --compact tests/Feature/<Area>`
- Do not run `npm run build`, `npm run dev`, `migrate:fresh` on the dev database, `config:cache`, `route:cache`, `optimize`,
  `filament:optimize`, `composer require`, or `npm install`. Type-check/lint your own frontend files only (B2).
- Do not add migrations (schema belongs to Core). If you truly need a column, report it.
- Verify Filament/Livewire/Fortify/Shield APIs in `vendor/` before use (Filament docs for actions/forms/infolists/notifications/
  schemas/tables/widgets ship in `vendor/filament/*/docs`; panel docs: `https://raw.githubusercontent.com/filamentphp/filament/5.x/docs/...`
  via curl in WSL, discover paths with `https://api.github.com/repos/filamentphp/filament/contents/docs?ref=5.x`).
