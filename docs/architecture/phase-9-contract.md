# Phase 9 contract — Quality pass: search, admin insights + exports, mobile, security/performance, minimal API (essentials only)

Binding contract. Roadmap row 9 (`docs/ROADMAP.md`) decides **what** is built: *database search, admin dashboards +
exports, mobile-friendliness of every panel page, security and performance hardening, fix all critical/high issues,
minimal API (tokens, devices, notifications)*. Spec `docs/spec/master-prompt.md` (security, performance, API sections)
gives meaning only. Conventions = Phase 8 contract (`docs/architecture/phase-8-contract.md`), Phase 7, 5-6 and 4
contracts unless changed here. Names, schemas, signatures and ownership are fixed; if something is impossible,
implement the closest correct thing and report it. Every API not already used in `app/` is verified in `vendor/`
first. **No new feature module.** One dependency change only: `chillerlan/php-qrcode` pinned at the installed
version (owner approved, §7.6).

Tracks: **p9-core** (stage 0, blocking) → **p9-search** ∥ **p9-insights** ∥ **p9-mobile** ∥ **p9-security**
(stage 1) → **integrator** (stage 2).

---

## 0. Scope

### 0.1 In scope
1. **Search** (p9-search): one "Search" page in each panel (`/admin/search`, `/teacher/search`, `/student/search`,
   `/partner/search`) over spaces, posts, events, initiatives, projects, news, talents, announcements, with plain
   database `LIKE` queries scoped by the same visibility rules as each module (policy-equivalent query, institution
   scope), grouped preview (5 per type) and a paginated single-type view (20 per page). Filament's topbar global
   search in every panel also returns these hits through a custom `GlobalSearchProvider`. Admin resources without
   global search get it (only `RoleResource` today).
2. **Admin insights + exports** (p9-insights): two `/admin` dashboard widgets (KPI stats with 6-month sparklines; a
   12-month trends line chart) for the current institution view (one institution or national), cached; one admin
   "Reports" page with five Filament exports (members = existing `UserExporter`; attendance, volunteer hours,
   projects, certificates = new exporters), all institution-scoped through the existing queued-export context.
3. **Mobile + UX** (p9-mobile): audit of every panel page/view and public page at 360 px; fixes (overflow, fixed
   widths, physical utilities, responsive table columns); the cheap Phase 4-8 known limitations: comment pagination,
   space members pagination, live unread-messages indicator (polling), points for rows created already
   checked-in/approved, deleted-for-me messages hidden from the inbox preview.
4. **Security + performance + API** (p9-security): security headers middleware (CSP without third-party hosts, HSTS
   in production, X-Frame-Options, Referrer-Policy, Permissions-Policy, X-Content-Type-Options); session/cookie
   flags; review of every private file route/controller and rate limit; mass-assignment review; N+1/index pass on
   feeds, dashboards and lists (additive index migration); cache headers for cacheable public endpoints; pin
   `chillerlan/php-qrcode`; minimal Sanctum API `/api/v1` (tokens, me, devices, notifications) + `docs/api.md`.
5. Fix every critical/high issue found; log medium/low in `docs/decisions.md` (integrator).

### 0.2 Non-goals
Scout/Meilisearch/full-text engines, search ranking/relevance scores, search history/suggestions, fuzzy or
diacritic-insensitive Arabic matching (documented limit), searching messages/comments/files, saved reports, report
scheduling or e-mailing, XLSX-only formats beyond what Filament exporters already offer, custom date-range report
builder, charts in student/teacher/partner dashboards (existing widgets stay), PWA/offline, redesigns, dark-mode
work, new public pages, push sending (Phase 10: devices are only stored), API writes beyond the listed endpoints,
OAuth/Passport, API for any module content, API versioning beyond `v1`, refresh tokens, websockets, WAF/IDS, any
new Composer/npm package.

### 0.3 Decisions (recorded as ADR-117 to ADR-124 in `docs/decisions.md` by the integrator)
- **P9-A Search matching**: term = trimmed, internal whitespace collapsed, length `asr.search.min_length` (2) to
  `asr.search.max_length` (100) characters (`mb_strlen`), else no query runs (empty state). `%`, `_` and `\` are
  escaped with `\` (`SearchTerm::likePattern()` → `%term%`). MySQL uses `\` as the default LIKE escape but SQLite
  has none, so every match goes through `SearchTerm::apply(Builder $query, array $columns)` which adds
  `whereRaw("{$column} like ? escape '\\'", [$pattern])` OR-grouped per column, with **whitelisted, qualified
  column names** (constants in each source) — user input only ever in bindings. Case-insensitivity = database collation
  (MySQL `utf8mb4_unicode_ci`; SQLite ASCII only). Translatable JSON columns (news `title`/`excerpt`) are matched on
  the raw JSON text (spatie stores `JSON_UNESCAPED_UNICODE`, so Arabic matches; terms containing `"` or `\` may
  miss — documented limit). No diacritics/hamza folding (limit).
- **P9-B Search visibility = module visibility**: each source's query is exactly the set the module already shows
  that viewer (no post-filtering after pagination). Base: `BelongsToInstitution` scope (current institution view) +
  the module rule (§6.1 table). Every hit must satisfy `Gate::forUser($viewer)->allows('view', $record)`; tests
  assert this for every type × role. Feature flag off → type unavailable. Trashed/hidden content never matches.
- **P9-C Search per panel**: student/teacher: all types they participate in; admin panel: all types for which the
  member `can('viewAny', Model)` (media_cell: news only + what its permissions allow); partner: `talents` (P8-B
  partner visibility) and `news` only. Types list = `SearchType::cases()` filtered by `SearchSource::available()`.
- **P9-D Insights scope**: numbers follow the current institution view (`CurrentInstitution`): restricted members
  see their institution; national admins see the selected institution or all (`isNationalView()`). Cache key
  `insights:{institutionId|all}:{metric}:{Y-m-d-H}` for `asr.insights.cache_ttl` (600 s). Trends are monthly
  buckets computed in PHP from `created_at`/relevant timestamps of a bounded date range (no DB-specific date
  functions — SQLite tests, MySQL prod).
- **P9-E Exports**: Filament `ExportAction` (queued, `exports` table, database notification with download, existing
  `LocalizedExporter` + `ExportsTranslations` + `preventFormulaInjection()` on every free-text column). Scoping
  relies on the existing hidden-Context mechanism (ADR-041) used by `UserExporter`; tests prove another
  institution's rows never appear. Data minimisation (Law 18-07): no phone, no e-mail except members export (as
  today), no personal notes/decision notes.
- **P9-E2 Exporter permissions**: the Reports page needs `View:Reports`; each action is additionally visible only
  when `can('viewAny', <Model>)` (members: `ViewAny:User` + existing `Export:User` if defined — reuse whatever
  `UserActions::export()` checks).
- **P9-F Security headers**: one middleware on `web` and `api` groups; CSP is a config array (`asr.security.csp`)
  with `'self'` only (plus `data:`/`blob:` for images and fonts, `'unsafe-inline'` for styles, `'unsafe-inline'
  'unsafe-eval'` for scripts because Livewire/Alpine/Filament require them — documented trade-off); local env adds
  the Vite dev server origin read from `public/hot` when present. `frame-ancestors 'self'` (admin preview iframe is
  same-origin). HSTS only when `app()->isProduction()` and the request is secure. Headers already set by a
  response (e.g. downloads) are not overwritten.
- **P9-G API auth**: Sanctum personal access tokens (bearer), name = `device_name`, abilities `['mobile']`, expiry
  `now()->addDays(asr.api.token_ttl_days)` (90). Login refuses non-active accounts (same rule as panel access) and
  requires a TOTP `code` or `recovery_code` when the user has confirmed 2FA (no 2FA bypass through the API).
  Password reset/update revokes all tokens. Logout revokes the current token and deletes devices bound to it.
- **P9-H Devices**: one row per FCM token (unique); registering an existing token re-binds it to the caller (device
  changed hands) and to the current access token; max `asr.api.devices_max` (10) per user (oldest
  `last_seen_at` dropped). Token value is never returned by the API or exported (personal data export lists
  platform, name, dates).
- **P9-I Points on create** (amends ADR-114 consequence): `EventRegistrationObserver` and `VolunteerHourObserver`
  gain `created()` awarding when the row is created already checked-in / approved (same ledger call, idempotent
  unique key, `DB::afterCommit`).

---

## 1. Existing interface used (never changed unless stated)
`BelongsToInstitution`, `InstitutionScope`, `CurrentInstitution::{instance,isNationalView,id,runUnrestricted,
runFor}`, `HasPublicUuid`, `HasTranslatedLabel`, `CampusPage::{campusUser,inPanel,isAdminPanelMember}`,
`CampusParticipation::{isParticipant,isTeacherParticipant,featureOn}`, `Space::visibleTo`, `CommunityAccess::
visibleSpaceIdsQuery`, `FeedQuery::visibleTo`, `Post::visible`, `Event::{published,public}`, `TalentProfile::{listed,
visibleTo}`, `NewsPost::published`, `AnnouncementTargeting::visibleTo`, policies `view/viewAny` of the 8 models,
`UserExporter` + `UserActions::export()`, `LocalizedExporter`, `ExportsTranslations`, `AttendanceExport` (per-event
CSV stays), `MemberStatistics` + `ShowsMemberStatistics` + `ChartPalette` (widget patterns), `ConversionFunnel`
(admin page + `View:` permission pattern), `ConversationQuery`, `MessageDeletion`, `PointsLedger`,
`Observers/Recognition/*`, `SpacePage::MEMBERS_LIMIT`, `HasPostStream`, `PostPage`, `ConfiguresAsrPanel`,
`PhysicalDirectionClasses` (RTL test helper), `PurgeDeletedAccount`, `ExportPersonalData`, `AppQrCode`,
`FortifyServiceProvider` limiters, `EnsureUserCanAccessPanel` (active-account rule), `Model::preventLazyLoading`
(already on outside production), `User` uses `HasApiTokens`; `personal_access_tokens` and `notifications` tables
exist; Filament database notifications (data keys `title`, `body`, `actions`, `format`, `icon`, …).

---

## 2. Enums (`app/Enums`, string-backed, `HasLabel` via `HasTranslatedLabel`, labels `lang/*/enums.php`; core)
- `DevicePlatform`: `Android = 'android'`, `Ios = 'ios'`, `Web = 'web'`.
- `SearchType`: `Spaces = 'spaces'`, `Posts = 'posts'`, `Events = 'events'`, `Initiatives = 'initiatives'`,
  `Projects = 'projects'`, `News = 'news'`, `Talents = 'talents'`, `Announcements = 'announcements'`.
  Methods: `getIcon(): Heroicon` (OutlinedUserGroup, OutlinedChatBubbleLeftRight, OutlinedCalendarDays,
  OutlinedHandRaised, OutlinedLightBulb, OutlinedNewspaper, OutlinedSparkles, OutlinedMegaphone);
  `feature(): ?string` (`community`, `community`, `events`, `initiatives`, `projects`, `news`, `talents`,
  `announcements`); `sourceClass(): class-string<SearchSource>` (§6.1).

---

## 3. Schema (core; additive only; every FK indexed)
**`2026_11_23_900001_create_devices_table.php`** — `devices`: `id`; `uuid` (unique); `user_id` FK users
cascadeOnDelete (indexed); `personal_access_token_id` nullable FK `personal_access_tokens` **cascadeOnDelete**
(indexed; logout deletes the token → its devices go); `platform` string(16); `token` string(512) **unique** (FCM
registration token); `name` string(100) nullable; `last_seen_at` timestamp nullable; timestamps. Index
`(user_id, last_seen_at)`. Not institution-scoped (personal, like notification preferences), no soft deletes (not
user content; a removed device is gone).

**`2026_11_23_900002_add_search_indexes.php`** — plain indexes used by the institution-bounded search and ordering:
`spaces (institution_id, name)`, `posts (institution_id, title)`, `events (institution_id, title)`,
`initiatives (institution_id, title)`, `projects (institution_id, title)`, `announcements (institution_id, title)`,
`talent_profiles (institution_id, headline)`. Guard each with `Schema::hasIndex()` (verify in vendor) so re-runs and
existing indexes are safe; `down()` drops them.

**`2026_11_23_900003_add_performance_indexes.php`** — owned by **p9-security** (created as an empty migration by
core so the timestamp is reserved): indexes found in the N+1/slow-query pass (§7.4), same guard rule.

---

## 4. Models (core)
- `App\Models\Device` — `#[Fillable(['user_id', 'personal_access_token_id', 'platform', 'token', 'name',
  'last_seen_at'])]`, `#[Hidden(['token'])]`, `HasPublicUuid`, `HasFactory`; casts `platform` →
  `DevicePlatform`, `last_seen_at` → datetime, ids → integer. Relations `user(): BelongsTo`,
  `accessToken(): BelongsTo` (`Laravel\Sanctum\PersonalAccessToken`, FK `personal_access_token_id`).
  `DeviceFactory` (states `android()`, `ios()`, `web()`; token = 152 random chars).
- `User::devices(): HasMany<Device>` (Edit in `app/Models/User.php`).
- No other model changes. Search hits are DTOs, not models.

---

## 5. Access

### 5.1 Who uses what
| Feature | admin (national) | institution_admin | media_cell | teacher | student | partner |
|---|---|---|---|---|---|---|
| Search page | all types, any institution view | all types, own institution | types allowed by its permissions (news) | participant types | participant types | talents (partner visibility) + news |
| Insights widgets | yes (selected/all) | yes (own) | no | no | no | no |
| Reports page + exports | yes | yes (own institution rows) | no | no | no | no |
| API | every active user (own data only) | same | same | same | same | same |

### 5.2 Policies (core; registered in new `app/Providers/QualityServiceProvider.php`)
`DevicePolicy` (rule-based, no Shield permission): `viewAny` = true for any active user; `view`/`update`/`delete` =
`$device->user_id === $user->id`; `create` = true. No admin abilities (nobody browses others' devices).
Search/insights/reports use existing model policies + the page permissions below.

### 5.3 Permissions (core; `config/asr-permissions.php`, existing `reports` group)
Add `View:Insights` (dashboard widgets) and `View:Reports` (Reports page). Role map: `admin` = all (automatic);
`institution_admin` += both; `media_cell`, `teacher`, `student`, `partner` = none. Update
`PermissionsMatrixCommand` output / `docs/permissions.md` (`php artisan asr:permissions-matrix`) and
`tests/Feature/Core/RolesAndPermissionsTest.php` counts.

---

## 6. Services (`final`, stateless, injected; no writes except API/device services)

### 6.1 Search (p9-search; stubs by core)
```php
namespace App\Support\Search;

final readonly class SearchTerm {            // core, complete
    public static function from(?string $raw): ?self;   // null when shorter/longer than config bounds
    public function value(): string;
    public function likePattern(): string;              // '%'.addcslashes($value, '%_\\').'%'
    /** @param list<string> $columns qualified, whitelisted  @param Builder<Model> $query */
    public function apply(Builder $query, array $columns): Builder;   // grouped OR of `col like ? escape '\'`
}
final readonly class SearchHit {             // core, complete
    public function __construct(
        public SearchType $type, public string $title, public ?string $excerpt,   // excerpt plain text ≤ 160
        public string $url, public ?CarbonInterface $date, public ?string $titleLang = null,
    ) {}
}
interface Contracts\SearchSource {           // core, complete
    public function type(): SearchType;
    public function available(User $viewer, string $panelId): bool;   // flag + panel + viewAny rule (P9-C)
    /** @return Builder<Model> visible, matching, eager-loaded, ordered newest first */
    public function query(User $viewer, SearchTerm $term): Builder;
    public function toHit(Model $record, string $panelId): SearchHit;  // url = the panel's existing page for it
}
final class GlobalSearch {
    /** @return list<SearchType> */ public function availableTypes(User $viewer, string $panelId): array;
    /** @return array<string, array{total: int, hits: list<SearchHit>}> keyed by SearchType value; preview size */
    public function preview(User $viewer, string $panelId, SearchTerm $term): array;
    /** @return LengthAwarePaginator<int, SearchHit> */
    public function paginate(User $viewer, string $panelId, SearchType $type, SearchTerm $term, int $page = 1): LengthAwarePaginator;
}
```
Sources (`App\Support\Search\Sources\*Source`, one per type) and their visibility (p9-search verifies each against
the policy and the module page it mirrors; columns are whitelisted constants):

| Type | Columns matched | Visibility query (P9-B) | URL target |
|---|---|---|---|
| Spaces | `name`, `description` | `Space::visibleTo($viewer)`; admin panel with `ViewAny:Space`: all spaces of the view | panel ViewSpace page / admin `SpaceResource` |
| Posts | `title`, `body` | `FeedQuery::visibleTo($viewer)` (already visible + hidden/trashed rules); admin panel with `ViewAny:Post`/moderation: institution posts not trashed | panel ViewPost page |
| Events | `title`, `description`, `location` | holders of `ViewAny:Event`: all of the view; participants: what the `Events` page lists for them (published + own organised) | `ViewEvent` page / `EventResource` |
| Initiatives | `title`, `description` | holders of `ViewAny:Initiative`: all; participants: what `Volunteering` lists (published/open + supervised) | `ViewInitiative` / `InitiativeResource` |
| Projects | `title`, `summary` | holders of `ViewAny:Project`: all of the view; participants: own/team projects + publicly showcased of their institution + reviewer assignments (mirror `ProjectPolicy::view`) | `ProjectWorkspace` / `ProjectResource` |
| News | `title`, `excerpt` (JSON text) | `NewsPost::published()`; admin panel with `ViewAny:NewsPost`: all incl. drafts | public `/news/{slug}` (published) / `NewsResource` edit |
| Talents | `headline`, `bio` | `TalentProfile::listed()->visibleTo($viewer)` | `TalentProfileView` |
| Announcements | `title`, `body` | `AnnouncementTargeting::visibleTo($viewer)` (published, active, audience); holders of `ViewAny:Announcement`: all of the view | `Announcements` page (anchor) / `AnnouncementResource` |

Ordering: newest first by the type's natural date (`created_at`, `starts_at`, `published_at`), then `id` desc.
Eager loading of everything `toHit()` touches (no lazy loading; `preventLazyLoading` is on in tests). Excerpts via
`ContentSanitizer::toPlainText()` + `Str::limit(…, 160)`; translatable values via the existing locale fallback
(`*_lang` when falling back to Arabic).

`App\Filament\Support\AsrGlobalSearchProvider implements GlobalSearchProvider` (p9-search): returns the
`DefaultGlobalSearchProvider` results (resources) plus one category per `SearchType` (label = enum label) with up to
`asr.search.topbar_limit` (3) hits as `GlobalSearchResult` (title, url, details = [type label]); null when the term
is invalid. Registered by core in `ConfiguresAsrPanel` with `->globalSearch(AsrGlobalSearchProvider::class)`
(verify the panel method name/signature in `vendor/filament/filament/src/Panel/Concerns/HasGlobalSearch.php`; if
the topbar field only shows with searchable resources, also force it on per Filament's API or log the limit).

### 6.2 Insights (p9-insights; stub by core)
```php
namespace App\Support\Insights;
final class InstitutionInsights {
    /** @return array{members: int, posts_30d: int, events_held_30d: int, attendance_30d: int,
     *               volunteer_hours: float, projects_active: int, certificates: int} */
    public function kpis(): array;
    /** @return array<string, list<int|float>> metric => 6 monthly values oldest→newest (sparklines) */
    public function sparklines(): array;
    /** @return array{labels: list<string>, series: array<string, list<int|float>>} 12 months:
     *          posts, check-ins, approved volunteer hours, new members */
    public function trends(): array;
}
```
Definitions: members = active users (existing `MemberStatistics` rule); posts = visible, not trashed; events held =
`ends_at` in window, status not cancelled; attendance = registrations with `checked_in_at` in window; volunteer hours
= sum of `hours` with `HoursStatus::Approved` (all time); projects active = status in accepted/in_progress (verify
`ProjectStatus` cases); certificates = not revoked. All queries respect `InstitutionScope` of the current view;
cached per P9-D. `Cache::flexible` not required; plain `Cache::remember`.

### 6.3 API (p9-security; stubs by core)
```php
namespace App\Support\Api;
final class ApiTokenIssuer {
    /** @throws ValidationException (email: auth.failed | two_factor) | AuthorizationException (inactive) */
    public function issue(string $email, string $password, string $deviceName, ?string $code, ?string $recoveryCode): NewAccessToken;
    public function revokeCurrent(User $user): void;        // current token + its devices (FK cascade)
    public function revokeAll(User $user): void;            // used on password reset/update and purge
}
final class DeviceRegistry {
    public function register(User $user, string $token, DevicePlatform $platform, ?string $name, ?int $accessTokenId): Device;
    public function remove(User $user, Device $device): void;   // policy delete
}
```
Login: look up by e-mail case-insensitively as Fortify does (verify `FortifyServiceProvider::authenticateUsing`
rule if customised and reuse it), `Hash::check`, uniform `auth.failed` message for unknown/wrong, active-account rule
of `EnsureUserCanAccessPanel` (extract nothing; call the same `User` method it uses), 2FA via
`Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider::verify(decrypt($user->two_factor_secret), $code)` or a
valid recovery code (`$user->recoveryCodes()` + `replaceRecoveryCode()`, verify in `TwoFactorAuthenticatable`).

---

## 7. Hardening and quality rules

### 7.1 Security headers (p9-security) — `App\Http\Middleware\SecurityHeaders`
Appended by core to `web` and `api` groups in `bootstrap/app.php` (stub = pass-through). Sets, unless already present:
`Content-Security-Policy` (from `asr.security.csp`, built `directive value; …`), `X-Frame-Options: SAMEORIGIN`,
`X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy:
camera=(self), microphone=(), geolocation=(), payment=(), usb=()` (camera kept for the ticket scanner — verify the
check-in page uses it), `Cross-Origin-Opener-Policy: same-origin`; `Strict-Transport-Security: max-age=31536000;
includeSubDomains` only in production over HTTPS. `NoThirdPartyRequestsTest` must stay green; add a test that the
CSP contains no `http(s)://` host other than the app (and the Vite origin in local only).

### 7.2 Session, cookies, auth (p9-security)
`config/session.php`: `secure` default `env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')`, `http_only`
true, `same_site` `lax` (kept), `encrypt` stays env. `.env.example` documents `SESSION_SECURE_COOKIE=true` for
production. Sanctum `expiration` stays null (per-token expiry, P9-G); `config/sanctum.php` `guard` unchanged.

### 7.3 Review checklist (p9-security; findings → fix if critical/high, else log)
Every route in `routes/web.php` under `auth` and every file controller (`Community, Messaging, Announcements,
Events (check-in, attendance), Projects, Incubator, Talents, Partners/Agreement, Certificates/print`, public
`AppDownload`, `Preview`, `OgImage`): authorisation before lookup leakage (404 for other institution), throttle
present, private disk only, `Content-Disposition` safe filename, `X-Content-Type-Options`. One table-driven Pest
test `tests/Feature/Quality/Security/PrivateFileRoutesTest.php` asserting guest → login redirect, wrong user →
403/404, throttle middleware attached (route middleware inspection). Mass assignment: grep `create($request->all()`
/`fill($request->all()`/`forceFill`/`unguard` in `app/`; Livewire public properties holding model ids must be
`#[Locked]` where they drive authorisation (grep pages under `app/Filament/**/Pages`); Filament forms use
`->disabled()/->dehydrated(false)` for read-only fields. `Model::preventSilentlyDiscardingAttributes` already on.

### 7.4 Performance (p9-security)
Hot spots to profile with query-count tests (`DB::enableQueryLog` count bounded, independent of row count: create 3
then 10 rows, same count): community feed (`HasPostStream`), space page, messages inbox, events list, volunteering
page, talent directory, notifications center, admin dashboard widgets, search preview. Fix with eager loading /
`withCount` / `withSum`; add missing indexes in migration 900003 (candidates: `event_registrations (user_id,
checked_in_at)`, `volunteer_hours (institution_id, status)`, `point_entries (institution_id, created_at)`,
`certificates (institution_id, revoked_at)`, `notifications (notifiable_type, notifiable_id, read_at)` — only those
not already present). Public pages: builds are already cached (`ContentVersion`); add `cache.headers`
(`public;max_age=3600;etag`) only to `sitemap.xml`, `robots.txt` and `/og/*` (no cookies on those responses — verify;
otherwise skip and log). HTML pages keep `private` (sessions/CSRF).

### 7.5 Mobile rules (p9-mobile)
Target 360 px CSS width, RTL and LTR. Audit list: every Blade view under `resources/views/filament/**`,
`resources/views/certificates/**`, `resources/views/components/**`, every Vue page/component under
`resources/js/pages/**` and `resources/js/components/**`, and every Filament table in `app/Filament/**`. Fix rules:
no fixed widths > 320 px without `max-w-full`; tables in custom views wrapped in `overflow-x-auto` with
`min-w-0` parents; long words `break-words`/`[overflow-wrap:anywhere]` for user content (URLs, e-mails, Arabic
long tokens); flex rows `flex-wrap` + `gap`; grids `grid-cols-1 sm:grid-cols-…`; Filament tables: secondary
columns `->visibleFrom('md')` (or `toggleable(isToggledHiddenByDefault: true)`), keep title + status + actions on
mobile; action groups instead of >2 inline row actions; modals `->modalWidth()` ≤ `2xl` without fixed px; tap
targets ≥ 40 px for primary controls; physical utilities never (`PhysicalDirectionClasses` test must stay green).
Deliverable: `tests/Feature/Quality/Mobile/ResponsiveMarkupTest.php` — static scans (no browser): no `w-[NNNpx]`
> 360 / `min-w-[…]` > 360 outside `overflow-x-auto` containers, every custom `<table>` in Blade/Vue sits inside an
`overflow-x-auto` element, viewport meta present in `app.blade.php`. Manual audit notes (page → issue → fix) go to
the integrator for `docs/decisions.md`.

### 7.6 Known limitations fixed (p9-mobile)
1. **Comments pagination** (`PostPage`): show newest `asr.community.comments_per_page` (20; new key) top-level
   comments with a "load more" button (Livewire property `$commentsLimit`, `#[Locked]` not needed — bounded by
   `max(…, 500)` clamp); count shown; best answer always shown first.
2. **Space members** (`SpacePage` members tab): replace the 60 cap with "load more" in steps of `MEMBERS_LIMIT`
   (kept as page size), clamped.
3. **Unread messages indicator**: Livewire component `App\Livewire\MessagesIndicator` (topbar icon button with
   count, `wire:poll.30s`, visible to messaging participants in student/teacher/admin panels, links to
   `Messages`), registered by p9-mobile through a render hook (`PanelsRenderHook::USER_MENU_BEFORE`, verify enum
   case) in `ConfiguresAsrPanel` (Edit); uses `ConversationQuery::unreadConversationCount()` (forget the memo per
   poll if needed via `forgetUnread()`).
4. **Points on create**: P9-I (`app/Observers/Recognition/{EventRegistrationObserver,VolunteerHourObserver}.php`).
5. **Deleted-for-me preview**: `ConversationQuery` inbox `latestMessage` eager load excludes messages the viewer
   deleted for themselves (constrained eager load with `whereNotExists` on `message_deletions` for the viewer) —
   preview falls back to the latest message they still see; query count stays constant (test).

### 7.7 Composer pin (p9-security)
`composer require chillerlan/php-qrcode:5.0.5 --no-update` then `composer update chillerlan/php-qrcode
--no-interaction` must change **only** `composer.json` + the lock's content-hash (verify `git diff composer.lock`
shows no version changes; if anything else moves, revert and edit `composer.json` by hand + `composer update --lock`).
Constraint `^5.0.5`. Update ADR-095 note (integrator).

---

## 8. Panels and routes

### 8.1 Pages (owner builds; core ships stubs)
| Class | Panels | Slug | Nav | Access | Owner |
|---|---|---|---|---|---|
| `App\Filament\Shared\Pages\Search\GlobalSearchPage` | admin, teacher, student, partner | `search` | no group, sort 2, icon `OutlinedMagnifyingGlass`, label `navigation.pages.search` | any panel member with ≥1 available type | p9-search |
| `App\Filament\Admin\Pages\Reports` | admin | `reports` | `NavigationGroup::Members`, sort after users, icon `OutlinedArrowDownTray`, label `navigation.pages.reports` | `View:Reports` | p9-insights |
Search page: `#[Url] public string $q = ''`, `#[Url] public ?string $type = null` (validated against
`availableTypes`, invalid → null), `#[Url] public int $page = 1`; view
`resources/views/filament/search/global-search.blade.php` (search input with debounce 400 ms, type chips, grouped
preview with "see all N", single-type list with Filament-like pagination links, empty and too-short states).
Reports view `resources/views/filament/reports/reports.blade.php`: cards describing each export; the five
`ExportAction`s are header actions (`ExportAction::make('members')->exporter(UserExporter::class)` etc. — verify
ExportAction works on a non-table page via `CanExportRecords` line ~189 `getModel()::query()` path; if not, use a
minimal `HasTable` page instead and log).

### 8.2 Widgets (p9-insights; core stubs; registered by p9-insights in `Admin\Pages\Dashboard::getWidgets()`)
`App\Filament\Admin\Widgets\InsightsOverview` (StatsOverview, 7 stats with `->chart()` sparklines and
`->url()` to the relevant resource/page, `canView` = `View:Insights`, not lazy, no polling) and
`App\Filament\Admin\Widgets\InsightsTrendsChart` (ChartWidget line, 4 datasets, `ChartPalette` colours, labels
localized month names via `Carbon::translatedFormat('M Y')`, `canView` = `View:Insights`, column span full).

### 8.3 Routes
**Web**: none new (pages are Filament).
**API** (`routes/api.php`, core replaces the default `/user` closure; prefix `v1`, names `api.v1.*`):
| Method + URI | Controller (`App\Http\Controllers\Api\V1`) | Middleware | Response |
|---|---|---|---|
| `POST /api/v1/tokens` | `TokenController@store` (`IssueTokenRequest`: email, password, device_name ≤ 100, code?, recovery_code?) | `throttle:api-tokens` | 201 `{token, token_type: "Bearer", expires_at, user: UserResource}`; 422 invalid/2FA; 403 inactive |
| `DELETE /api/v1/tokens/current` | `TokenController@destroy` | auth stack | 204 |
| `GET /api/v1/me` | `MeController` | auth stack | `UserResource` |
| `POST /api/v1/devices` | `DeviceController@store` (`StoreDeviceRequest`: token ≤ 512, platform enum, name ≤ 100) | auth stack | 201 new / 200 existing `DeviceResource` |
| `DELETE /api/v1/devices/{device:uuid}` | `DeviceController@destroy` | auth stack | 204; other user's → 404 |
| `GET /api/v1/notifications` | `NotificationController@index` (`?unread=1`, `per_page` ≤ 50 default 20) | auth stack | paginated `NotificationResource` collection + `meta.unread_count` |
| `POST /api/v1/notifications/{id}/read` | `NotificationController@read` | auth stack | `NotificationResource`; other user's → 404 |
Auth stack = `auth:sanctum`, `App\Http\Middleware\EnsureApiAccountIsActive` (403 JSON when the account is not
active), `institution` (existing alias), `throttle:api`. Limiters (core, `QualityServiceProvider`): `api` =
`asr.api.per_minute` (60)/min by user id or IP; `api-tokens` = `asr.api.login_per_minute` (5)/min by
`email|ip` + 20/min by IP. JSON errors already rendered for `api/*`.

Resources (`App\Http\Resources\V1`): `UserResource` {uuid, name, name_ar, email, locale, role (value + label),
institution {uuid, name} | null, avatar_url | null, unread_notifications} — no phone, no ids;
`DeviceResource` {uuid, platform, name, last_seen_at, created_at} — never `token`; `NotificationResource` {id,
category, title, body (plain text), url | null (first action URL, same-origin only), read_at, created_at} mapped from
Filament's database-notification `data` (verify keys in a real row from an existing notification test).

---

## 9. Notifications
None new. API reads existing database notifications only.

## 10. Privacy and audit (core wires)
`ExportPersonalData`: add `devices` (platform, name, created_at, last_seen_at; no token) and `api_tokens` (name,
created_at, last_used_at, expires_at; no hash). `PurgeDeletedAccount`: `$user->tokens()->delete()` (devices go with
the user FK). Exports are activity-logged by Filament's exports table only (no extra log). Search terms are never
stored or logged.

## 11. Translations (ar natural first, fr/en identical keys)
- core: `lang/*/enums.php` (`device_platform.*`, `search_type.*`), `lang/*/navigation.php` (`pages.search`,
  `pages.reports`), skeletons `lang/*/search.php`, `lang/*/insights.php`, `lang/*/api.php` with the keys tracks
  will fill (tracks own them afterwards).
- p9-search `search.php`: `title`, `placeholder` («ابحث في المنصة…»), `too_short`, `empty`, `see_all`, `results_for`,
  `count` (choice), `back`. p9-insights `insights.php`: `kpis.*`, `trends.*`, `reports.*` (titles + descriptions of
  the 5 exports), exporter column labels in `admin.php` `exports.columns.*` (Edit) or `insights.php` — use the
  existing exporter label convention. p9-security `api.php`: `inactive`, `two_factor_required`,
  `two_factor_invalid`, `not_found`. p9-mobile: `messaging.indicator.*`, `comments.load_more`,
  `spaces.members.load_more` (Edit existing files, own keys only).
- `tests/Feature/I18n` parity tests must stay green.

## 12. Seeds
No new seeder; `DatabaseSeeder` unchanged. Demo environments already contain spaces, posts,
events, initiatives, projects, news, talents, announcements, hours, certificates (Phases 4-8): p9-insights verifies
widgets are non-empty on a `migrate:fresh --seed` **in a temp SQLite copy only if needed** (never on the dev
database) — otherwise document. No devices are seeded.

---

## 13. Tests (Pest; `tests/Feature/Quality/<Track>/…`; narrow runs with `VIEW_COMPILED_PATH=/tmp/asr-views-<label>`)
Fixture (core) `Tests\Feature\Quality\Support\QualityWorld::create()`: institutions A and B; national admin,
institution_admin A, media_cell, teacher A, students `memberA` (A), `memberB` (B), `outsiderA` (A, not in the
invite space), partner user with organisation; per institution: an open space and an invite-only space each with a
post, an event (published) + a draft event, an initiative, a project (team of `memberX`) + a public showcased one,
an announcement for all students, a talent profile (institution visibility) of `memberX`, a checked-in registration,
approved volunteer hours, a certificate; platform: one published + one draft news post. Every searchable text
contains the Arabic word «زيتون» and the institution marker (`A`/`B`) so one term hits every type. Built
unrestricted; all flags on. Helper `QualityWorld::actingInPanel(User, string $panelId)`.

- **core**: enums; `devices` schema + `Device` model/factory/relations, `#[Hidden]` token; `DevicePolicy` matrix;
  permissions + role map + matrix command; `SearchTerm` (bounds, trimming, escaping `%`/`_`/`\`); stubs render
  (search page 200 in 4 panels, reports 200 admin/inst-admin, 403 others); API routes registered with the right
  middleware + limiters; `SecurityHeaders` registered on both groups; export/purge wiring (tokens/devices).
- **p9-search**: per type × viewer (memberA, memberB, outsiderA, teacher A, inst-admin A, national admin with A view
  and national view, partner, media_cell): hits = exactly the policy-visible set (assert each hit `can('view')` and
  that known invisible records are absent: other institution, invite-only space, draft event/news, hidden/trashed
  post, private talent, announcement for another audience); flag off → type absent; `LIKE` wildcards literal
  (`%`, `_`); too short/too long → no queries (query log empty); pagination (21 rows → 2 pages); preview totals;
  topbar provider returns categories; query count bounded; Arabic + French terms; RoleResource global search.
- **p9-insights**: `kpis()`/`sparklines()`/`trends()` exact numbers on QualityWorld for A, B and national; another
  institution's data excluded; cache hit (second call no queries); widgets visible only with `View:Insights`;
  Reports page access matrix; each exporter: columns, labels in ar, formula-injection prevention, rows limited to
  the institution (run the export job synchronously as the existing `UserExporter` tests do), no phone/e-mail
  except members.
- **p9-mobile**: `ResponsiveMarkupTest` (§7.5); comments load-more (20 then 40, clamp, best answer first, query count
  constant); members load-more; `MessagesIndicator` (count, hidden for non-participants, links, poll attribute);
  observers on create (checked-in on create → points once; approved on create → points once; flag off → none);
  inbox preview skips deleted-for-me message + constant query count; existing PhysicalDirectionClasses green.
- **p9-security**: headers on web, panel, public, api responses (CSP has no foreign hosts, HSTS only production+https,
  not overwritten when preset); session config; `PrivateFileRoutesTest`; query-count tests of §7.4; index migration
  up/down on SQLite; cache headers on sitemap/robots/og; API: tokens (success 201 + expiry, wrong password 422 same
  message as unknown e-mail, inactive 403, 2FA required/invalid/valid code/recovery code consumed, throttle 429),
  logout revokes token + its devices, `me` shape (no phone/ids), devices create/upsert/re-bind/max 10/delete own/404
  other, notifications pagination/unread filter/read/404 other user, `per_page` clamp, expired token 401, password
  reset revokes tokens, every endpoint 401 without token; composer pin (`composer.json` contains
  `"chillerlan/php-qrcode": "^5.0.5"`, lock version 5.0.5).

---

## 14. File ownership (no overlap; shared files: small `Edit`s only, re-read just before editing)

**p9-core (stage 0, blocking)** — `app/Enums/{DevicePlatform,SearchType}.php`; migrations
`2026_11_23_900001_*`, `2026_11_23_900002_*`, empty `2026_11_23_900003_add_performance_indexes.php` (handed to
p9-security); `app/Models/Device.php`, `database/factories/DeviceFactory.php`, `app/Policies/DevicePolicy.php`;
`app/Providers/QualityServiceProvider.php` (policy, limiters `api`/`api-tokens`); `app/Support/Search/{SearchTerm,
SearchHit,Contracts/SearchSource}.php` (complete); `app/Http/Middleware/{SecurityHeaders,EnsureApiAccountIsActive}.php`
(stubs; EnsureApiAccountIsActive complete); `tests/Feature/Quality/{Core,Support}/**`. Shared edits:
`bootstrap/providers.php`, `bootstrap/app.php` (append `SecurityHeaders` to web + api), `routes/api.php` (full
rewrite, then Edit-only), `app/Models/User.php` (`devices()`), `config/asr.php` (`search`, `insights`, `api`,
`security` keys + `community.comments_per_page`), `config/asr-permissions.php`, `PermissionsMatrixCommand.php` +
`docs/permissions.md`, `app/Filament/Concerns/ConfiguresAsrPanel.php` (`->globalSearch(AsrGlobalSearchProvider)`),
`PurgeDeletedAccount.php`, `ExportPersonalData.php`, `lang/*/{enums,navigation}.php`,
`tests/Feature/Core/RolesAndPermissionsTest.php`. Plus every stub of §15 and the skeletons
`lang/*/{search,insights,api}.php`.

**p9-search** — `app/Support/Search/GlobalSearch.php`, `app/Support/Search/Sources/**`;
`app/Filament/Support/AsrGlobalSearchProvider.php`; `app/Filament/Shared/Pages/Search/**`;
`resources/views/filament/search/**`; `lang/*/search.php`; `tests/Feature/Quality/Search/**`. Edit:
`app/Filament/Admin/Resources/Roles/RoleResource.php` (global search attributes only).

**p9-insights** — `app/Support/Insights/**`; `app/Filament/Admin/Widgets/{InsightsOverview,InsightsTrendsChart}.php`;
`app/Filament/Admin/Pages/{Dashboard,Reports}.php`; `resources/views/filament/reports/**`;
`app/Filament/Exports/{AttendanceExporter,VolunteerHourExporter,ProjectExporter,CertificateExporter}.php`;
`lang/*/insights.php`; `tests/Feature/Quality/Insights/**`. Edit: `lang/*/admin.php` (`exports.columns.*` new keys
only), existing dashboard tests that assert the exact widget list (`tests/Feature/Dashboards/**`, only that
assertion).

**p9-mobile** — `app/Livewire/MessagesIndicator.php` + `resources/views/livewire/messages-indicator.blade.php`;
`app/Filament/Shared/Community/**` (PostPage, SpacePage, HasPostStream, schemas) and
`resources/views/filament/community/**`; `app/Support/Messaging/ConversationQuery.php`;
`app/Observers/Recognition/{EventRegistrationObserver,VolunteerHourObserver}.php`; **all other**
`resources/views/**` and `resources/js/**` files and `app/Filament/**` table/schema classes **for responsive
fixes only** (presentation: column visibility, wrappers, utility classes; no behaviour change) — except files owned
above by p9-search/p9-insights and except `resources/views/filament/{search,reports}/**`; `lang/*/{messaging,
comments,spaces}.php` (new keys only); `tests/Feature/Quality/Mobile/**`. Edit: `ConfiguresAsrPanel.php` (render
hook line only, after core). p9-mobile does not run `npm run build`; Vue changes are verified by static tests and
`vue-tsc`/lint only if those scripts already exist (`npm run` without install).

**p9-security** — `app/Http/Middleware/SecurityHeaders.php`; `app/Support/Api/**`;
`app/Http/Controllers/Api/**`; `app/Http/Requests/Api/**`; `app/Http/Resources/V1/**`; migration
`2026_11_23_900003_*`; `docs/api.md`; `lang/*/api.php`; `tests/Feature/Quality/Security/**` and
`tests/Feature/Quality/Api/**`. Exclusive edits: `config/session.php`, `.env.example`, `config/sanctum.php` (comments
only if needed), `composer.json` + `composer.lock` (§7.7), Fortify password actions
`app/Actions/Fortify/{ResetUserPassword,UpdateUserPassword}.php` (call `ApiTokenIssuer::revokeAll`), `routes/web.php`
(cache/throttle middleware on existing routes only), the file controllers under `app/Http/Controllers/**` (security
fixes only; not `Api/`, not those owned elsewhere), eager-loading fixes in `app/Support/**` query classes **except**
`Search/**`, `Insights/**`, `Messaging/ConversationQuery.php`, and in Filament pages **not** owned by p9-mobile
(`app/Filament/Shared/Community/**`) — when a hot spot sits in a p9-mobile file, send the fix to p9-mobile via the
orchestrator. Larastan/Pint on touched files.

**Integrator (stage 2)** — `tests/Feature/Integration/Quality/**` (student searches «زيتون» and opens a hit; partner
searches talents; inst-admin dashboard shows numbers then exports attendance CSV and downloads it; mobile client
logs in with 2FA, registers a device, reads and marks a notification, logs out → token 401 and device gone; password
reset revokes API tokens; headers present on a panel page); `docs/decisions.md` (ADR-117…124 + deviations + logged
medium/low findings + mobile audit notes; ADR-095 and ADR-114 amended); `docs/ROADMAP.md` (row 9 ticked);
`CHANGELOG.md`; `docs/architecture/phase-9-contract.md` (this file); cross-track fixes; the gate (full suite
`--processes=8`, then Larastan separately, Pint).

Cross-track calls only through §6 signatures and §8 names. A change needed in another track's file → ask the
orchestrator.

---

## 15. Stubs core creates before stage 1 (app bootable; core tests and the existing suite green)
1. `GlobalSearch` (returns `[]` / empty `LengthAwarePaginator`), the 8 `Sources/*Source` classes (`available()` false,
   `query()` → `whereRaw('1 = 0')`, `toHit()` throws `LogicException('Phase 9: p9-search')`),
   `AsrGlobalSearchProvider` (delegates to `DefaultGlobalSearchProvider` only) registered in `ConfiguresAsrPanel`.
2. `InstitutionInsights` (zeros / empty arrays with the documented keys), both widgets (`canView` with permission,
   empty stats/data), NOT yet added to `Dashboard` (p9-insights owns that), four exporter classes extending
   `LocalizedExporter` with `$model` set and `getColumns()` returning `[]`… plus the required
   `getCompletedNotificationBody()` copied from `UserExporter`'s pattern.
3. Pages `GlobalSearchPage` and `Reports` (slug, navigation, `canAccess`, `$view`) with single-root translated
   placeholder views.
4. API: `routes/api.php` with all §8.3 routes; controllers returning `abort(501)`; `IssueTokenRequest`,
   `StoreDeviceRequest` with full rules; `UserResource`/`DeviceResource`/`NotificationResource` with full field
   maps (they are small; core completes them); `ApiTokenIssuer`/`DeviceRegistry` with signatures throwing
   `LogicException('Phase 9: p9-security')`; limiters; `EnsureApiAccountIsActive` complete.
5. `SecurityHeaders` pass-through registered; migration 900003 empty `up()`/`down()`.
6. `App\Livewire\MessagesIndicator` is **not** stubbed (p9-mobile creates and registers it).
7. Lang skeletons + `QualityWorld`.
Core reports "stage 0 done" with the test command run, Pint/Larastan status and deviations.

---

## 16. Working rules and verified APIs
- PowerShell: `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run <cmd>`; env vars through a scratch bash
  script; edit via `\\wsl.localhost\Ubuntu\home\houdaifa\app\…`; `vendor/bin/pint --format agent <your files>`;
  Larastan level 6 clean on your files (`--memory-limit=2G`, changed paths; never while Pest runs). No
  `npm run build`, `migrate:fresh` on the dev DB, full suite (integrator only, `--processes=8` max), installs (only
  §7.7), `config:cache`/`route:cache`/`optimize`/`filament:optimize`. Additive migrations. No throwaway files in the
  repo. App bootable after every write. WSL RAM 5.7 GB.
- Natural Arabic first, fr/en parity, RTL logical utilities, never trust Livewire arguments (`#[Locked]` for ids
  that gate access), no lazy loading, reuse `x-asr.*` components, `CampusPage` helpers, `ChartPalette`.
- Verified in this repo: `Laravel\Sanctum\HasApiTokens::createToken(string $name, array $abilities = ['*'],
  ?DateTimeInterface $expiresAt = null)` (User already uses the trait); `personal_access_tokens`, `notifications`,
  `exports` tables exist; `Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider::getResults(string): ?
  GlobalSearchResults`, `GlobalSearchResults::make()->category(string, array)`, `DefaultGlobalSearchProvider`;
  `Filament\Actions\ExportAction` + `CanExportRecords::{exporter,modifyQueryUsing}` (non-table path builds
  `getModel()::query()`); `TwoFactorAuthenticationProvider::verify($secret, $code)`; `Model::preventLazyLoading` and
  `preventSilentlyDiscardingAttributes` on outside production (AppServiceProvider); `RateLimiter::for` pattern in
  module providers; `CurrentInstitution` methods listed in §1; `FeedQuery::visibleTo`, `CommunityAccess::
  visibleSpaceIdsQuery`, `AnnouncementTargeting::visibleTo`, `TalentProfile::visibleTo`; spatie translatable writes
  JSON with `JSON_UNESCAPED_UNICODE`; existing ADRs end at ADR-116.
- To verify before use: `Schema::hasIndex()` signature; panel `->globalSearch()` accepting a provider class; render
  hook enum case for the topbar; `Stat::chart()` / `ChartWidget` v5 `getData()`/`getType()`; `GlobalSearchResult`
  constructor arguments; `$user->recoveryCodes()`/`replaceRecoveryCode()`; Filament database-notification `data`
  keys; `cache.headers` middleware alias and its behaviour with cookies; `ExportAction` on a page without a table.
