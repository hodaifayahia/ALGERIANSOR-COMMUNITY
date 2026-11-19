# Phase 8 contract — Talents, partners/agreements, news + newsletter, recognition (points, badges, certificates), essentials only

Binding contract. Roadmap row 8 (`docs/ROADMAP.md`) decides **what** is built: *talent profiles; partner organisations +
agreements; news posts; newsletter sending; points + badges; certificates (printable, QR) with a public /verify page*,
plus the three Phase 3 obligations listed there. Spec `docs/spec/master-prompt.md` (talents, partners, news,
newsletter, gamification, certificates) gives meaning only. Conventions = Phase 7 contract
(`docs/architecture/phase-7-contract.md`), Phases 5-6 and Phase 4 contracts unless changed here. Names, schemas,
signatures and ownership are fixed; if something is impossible, implement the closest correct thing and report it.
**No dependency is added.** Every API not already used in `app/` is verified in `vendor/` first.

Tracks: **p8-core** (stage 0, blocking) → **p8-talents** ∥ **p8-partners** ∥ **p8-news** ∥ **p8-recognition**
(stage 1) → **integrator** (stage 2). p8-talents also owns certificates + `/verify` (load balancing; ADR P8-K).

---

## 0. Scope

### 0.1 In scope
1. **Talents** (flag `talents`): one talent profile per student (headline, bio, categories, skills, portfolio links,
   portfolio files on the private disk, "open to opportunities", visibility). Searchable directory page in the
   student, teacher, admin and partner panels (visibility rules P8-B). Public `/talents` lists only profiles whose
   owner chose `public` (no contact data, no files).
2. **Partners & agreements** (flag `agreements`): partner organisations already exist (Phase 2 `Organization`,
   national). New **agreements registry** in `/admin` (type, status, title, reference, dates, objectives, parties,
   commitments, signatories, responsible persons, signed PDF on the private disk, optional partner organisation,
   optional linked institution, one `is_primary` agreement = the ASR agreement). Partners see their own
   organisation's agreements (read-only + PDF) in `/partner`. **ADR-062 obligation**: `AgreementSource` is rebound to
   the registry (`RegistryAgreementSource`, primary record) and the `agreement_*` company-profile settings are moved
   into an agreements row by a settings migration, then deleted.
3. **News** (flag `news`): news posts (translatable title/excerpt/body, cover image, category, slug, publish date
   (null = draft, future = scheduled), featured) managed in `/admin` by admins and the media cell; public `/news`
   index (category filter, featured first) and `/news/{slug}` article pages (ar/fr/en, SEO meta + JSON-LD
   `NewsArticle`); FeaturedContent slot `news_social.news` registered; `module_routes.news` set.
4. **Newsletter sending** (flag `newsletter`): admins compose an issue (subject, sanitized HTML body, target locale),
   send a test to themselves, then send to every **confirmed** subscriber of that locale; queued in chunks (Bus
   batch); every mail carries the subscriber's signed `unsubscribeUrl()` in the body plus `List-Unsubscribe` and
   `List-Unsubscribe-Post: List-Unsubscribe=One-Click` headers (RFC 8058, as `NewsletterConfirmation`); send log
   (recipients, sent, failed, started/finished).
5. **Recognition** (flag `gamification`): points ledger fed by model observers of existing modules through the config
   map `asr.recognition.points` (event check-in, approved volunteer hours, accepted project, best answer) + manual
   adjustments by admins; badges with threshold rules (awarded automatically after each ledger write) and manual
   award/revoke by admins; shown on a "my achievements" page and a dashboard widget; leaderboard per institution.
6. **Certificates** (no flag; always on): issued in bulk by admins for an event (checked-in attendees), an initiative
   (volunteers with approved hours), an accepted project (team), or manually for one member; printable HTML page (A4
   landscape print CSS, no PDF library) with a QR code (`AppQrCode`, chillerlan) linking to the public
   `/verify/{code}` page that shows validity, holder name and title only; revocation by admins.
7. Notifications `BadgeEarned`, `CertificateIssued` via `SendsByPreference` in a new category `recognition`.
8. Arabic demo seed (demo environments only) + default badge catalogue (all environments).

### 0.2 Non-goals
Talent endorsements, CV builder, talent messaging button (messaging already exists), job/opportunity matching,
partner-side editing of agreements, agreement workflow approvals / e-signature / renewal reminders / expiry
notifications / versioning, partner dashboards beyond the agreements list, news comments, news per institution,
news authors' public profiles, RSS, newsletter templates/designer, scheduling of newsletter sends, open/click
tracking (privacy), segmentation beyond locale, bounces handling, points shop/rewards, levels, streaks, badge images
upload (icons from Heroicon names only), auto-revoking badges, national leaderboard, certificate PDF files, digital
signatures, Open Badges / verifiable credentials, certificate templates editor, bulk download, any AI, exports
(Phase 9), API.

### 0.3 Decisions (recorded as ADR-106 to ADR-116 in `docs/decisions.md` by the integrator)
- **P8-A Platform level vs institution**: `Agreement`, `NewsPost`, `NewsletterIssue`, `Badge` implement
  `PlatformLevel` (national, never scoped; public content is platform-level, ADR P3-L; partners are national, D11).
  `TalentProfile`, `PointEntry`, `Certificate` use `BelongsToInstitution` (the holder's institution).
  `Agreement.institution_id` is a plain nullable FK ("linked institution"), not a scope.
- **P8-B Talent visibility** (`TalentVisibility`): `private` = owner only; `institution` = active members of the
  owner's institution in their panels + national admins; `partners` = the above + partner users (panel);
  `public` = the above + the public `/talents` page. Default `institution`. Choosing `public` requires the consent
  checkbox (text in `talents.php`). A profile hidden by an admin (`hidden_at`) is visible to its owner and to
  holders of `Update:TalentProfile` only. Directory lists only profiles of active users with a non-empty headline.
- **P8-C Rule-based abilities** (as P7-B): students own their talent profile; any participant reads the directory;
  partners read agreements of their own organisation (`PartnerContext::organization()`); holders read their own
  points, badges and certificates. Administrative abilities are Shield permissions (§5.3).
- **P8-D ASR agreement** (amends ADR-062): `RegistryAgreementSource` reads the agreement with `is_primary = true`
  (oldest id when several; at most one kept by `AgreementRegistry::markPrimary()`), not "the first record", so
  deleting/adding partner agreements never changes the public page. Same `AgreementSummary`, same placeholder rule,
  same `requiredFields()` (manifest-driven) and `rawValue()` (reads the primary agreement's column/translation).
  `agreement.document` manifest entry now points to the primary agreement's signed PDF (never public).
- **P8-E Settings move**: migration `2026_11_22_800090_move_agreement_settings_to_registry.php` (in
  `database/settings`, runs after the agreements table): reads the `company_profile.agreement_*` rows from the
  `settings` table (JSON payloads), inserts one `agreements` row (`is_primary` true) only when a title exists in any
  locale, then `$this->migrator->delete()` every `company_profile.agreement_*` property; `down()` is a no-op
  (documented). The 12 properties are removed from `CompanyProfileSettings`; the company-profile settings page loses
  its agreement tab and shows a link to `AgreementResource` instead. Verify that settings migrations and database
  migrations are ordered together by `migrate` (spatie provider line ~80); if not, put the copy in a database
  migration and keep only the deletes in the settings migration.
- **P8-F News slugs & locales**: `slug` is one ASCII slug (admin-editable, unique incl. trashed, default
  `Str::slug` of fr → en title, else `news-<8 uuid chars>`). An article shows in every locale; missing translations
  fall back to Arabic with `lang="ar"` on the element (existing `LocalizedValue` / presenter `*_lang` pattern).
  Published = `published_at <= now()` and not trashed. Bodies are sanitized HTML (`ContentSanitizer::sanitize` on
  save, per locale).
- **P8-G Newsletter**: one issue = one locale; recipients = `NewsletterSubscriber::confirmed()` of that locale at
  send time; an issue is sent once (draft → sending → sent | failed); no per-recipient log rows (Law 18-07: counts
  only). Each recipient gets a `NewsletterIssueMail` Mailable (not a notification); a deleted subscriber between
  chunking and sending is skipped (re-read in the job). Rate: chunk size `asr.newsletter.chunk_size` (100), jobs on
  the default queue, `Bus::batch(...)->allowFailures()`; counters updated with atomic `increment()`; status `sent`
  when the batch finishes (failed if every mail failed).
- **P8-H Points**: append-only ledger, one row per (user, source, subject) for automatic sources (unique index);
  value from `config('asr.recognition.points.<source>')` at award time (0 or missing = not awarded);
  volunteer hours = `round(hours × per_hour)` with `quantity = hours`. Reversal deletes the automatic row (check-in
  cleared, hours un-approved, best answer unset, project leaves accepted/in_progress/completed is NOT reversed).
  Manual entries (positive or negative, reason required) by `Create:PointEntry`. Writes happen in observers after
  commit (`DB::afterCommit`), never inside other modules' services; flag `gamification` off = nothing awarded.
- **P8-I Badges**: rule = (`BadgeMetric`, threshold); `threshold` null = manual only. Evaluated after every ledger
  write for that user; awarded once (unique user+badge), never auto-revoked; admins award/revoke manually with a
  reason (activity logged). Default catalogue seeded in all environments by key (`BadgeSeeder`, idempotent, never
  overwrites admin edits after creation).
- **P8-J Leaderboard**: per institution, students only, period `all` | `month` (`#[Url]`), top
  `asr.recognition.leaderboard_size` (20) by summed points + the viewer's own rank; users whose
  `UserProfile.visibility` is `private` are counted but displayed as «عضو» without avatar/link (Law 18-07).
- **P8-K Certificates**: code `ASR-XXXX-XXXX` (Crockford base32, no I/L/O/U, unique, generated with
  `random_int`), holder name and translatable title snapshotted at issue (titles built from `certificates.titles.*`
  in ar/fr/en + the subject's title). Bulk issuance is idempotent (unique user+type+subject among non-revoked);
  volunteer certificates carry the sum of approved hours at issue time. Revoked certificates stay verifiable as
  "revoked" (no reason shown publicly). Account purge force-deletes the holder's certificates (verify → not found).
  `/verify/{code}` is `noindex`, throttled, shows: status (valid / revoked / not found), holder name, title — nothing
  else.
- **P8-L Notifications**: new `NotificationCategory::Recognition` (`recognition`, mail default on, icon
  `OutlinedTrophy`), used by `BadgeEarned` and `CertificateIssued`. No notification for points, news, agreements.

---

## 1. Existing interface used (never changed unless stated)
`BelongsToInstitution`, `PlatformLevel`, `CurrentInstitution::runUnrestricted`, `ChecksInstitution`,
`HasPublicUuid`, `HasTranslatedLabel`, `HasTranslations` (spatie, as `Organization`), `NavigationGroup::{Partnerships,
Communication,Website,Recognition,Settings}`, `FeatureSettings` flags `talents, agreements, partners, news,
newsletter, gamification` (exist), `CampusParticipation::{isParticipant,isTeacherParticipant,featureOn}`,
`ContentSanitizer` (`App\Support\Community`), `UserProfile` (`visibility`, `skills`), `Organization` +
`OrganizationPolicy` + `PartnerContext::{partner,organization}`, `AgreementStatus` (+`requiresSigningDetails`,
colors), `AgreementType`, `AgreementSource`/`AgreementSummary` (interface unchanged), `CompanyProfileManifest`,
`FeaturedContent::NEWS` + `FeaturedContentProvider::items(string $locale, int $limit)` (item shape documented on
`NewsSocialPresenter::present()`), `SeoData`/`SeoBuilder`/`JsonLd`, `LocalizedRoutes::register`, `Modules`
(`module_routes.{talents,news}` keys exist, null), `AddRobotsTag`, `NewsletterSubscriber::{confirmed(),
unsubscribeUrl()}` + `NewsletterConfirmation` (header pattern), `AppQrCode::svg(string $url, int $size = 200)`
(ADR-095: the only QR wrapper; do not use chillerlan directly), `EventRegistration.checked_in_at`,
`VolunteerHour.{status,hours}` (`HoursStatus::Approved`), `Project.status` (`ProjectStatus::Accepted`) +
`ProjectMember`, `Comment.best_answer_at`, `Event`, `Initiative`, `SendsByPreference` + `CategorisedNotification`,
`PurgeDeletedAccount`, `ExportPersonalData`, `ActivityPresenter`, `DemoUserSeeder::ENVIRONMENTS`,
`SpatieMediaLibraryFileUpload` private pattern, `AnnouncementFileController` download pattern, `InstitutionFields`,
`ScopedRules`, `VolunteerHoursStat` (dashboard widget pattern), `PublicEventController` + `events.json` (Inertia
public page + JSON locale pattern), `SitemapController`.

---

## 2. Enums (`app/Enums`, string-backed, `HasLabel` via `HasTranslatedLabel`, labels `lang/*/enums.php`; core)

| Enum | Cases (value) | Extra |
|---|---|---|
| `TalentVisibility` | Private `private`, Institution `institution`, Partners `partners`, Public `public` | `rank(): int` (0..3); `visibleToPartners()`, `isPublic()` |
| `TalentCategory` | Programming `programming`, Design `design`, Media `media`, Writing `writing`, Languages `languages`, Arts `arts`, Sports `sports`, Entrepreneurship `entrepreneurship`, Research `research`, CommunityService `community_service`, Other `other` | `HasIcon` |
| `NewsCategory` | Announcement `announcement`, EventRecap `event_recap`, Partnership `partnership`, Achievement `achievement`, Press `press`, Other `other` | `HasColor` |
| `NewsletterIssueStatus` | Draft `draft`, Sending `sending`, Sent `sent`, Failed `failed` | `HasColor` |
| `PointSource` | EventAttended `event_attended`, VolunteerHours `volunteer_hours`, ProjectAccepted `project_accepted`, BestAnswer `best_answer`, Manual `manual` | `isAutomatic()`; `configKey()` = value |
| `BadgeMetric` | TotalPoints `total_points`, EventsAttended `events_attended`, VolunteerHours `volunteer_hours`, ProjectsAccepted `projects_accepted`, BestAnswers `best_answers` | `source(): ?PointSource` (null for TotalPoints) |
| `CertificateType` | EventAttendance `event_attendance`, VolunteerHours `volunteer_hours`, ProjectAccepted `project_accepted`, Manual `manual` | `subjectClass(): ?class-string` |
| `CertificateStatus` (computed, not stored) | Valid `valid`, Revoked `revoked`, NotFound `not_found` | `HasColor` |
| `LeaderboardPeriod` | AllTime `all`, Month `month` | `since(): ?CarbonImmutable` |

`NotificationCategory` gains `Recognition = 'recognition'` (before `Administration`), icon `OutlinedTrophy`.

---

## 3. Schema (core; migrations `database/migrations/2026_11_22_8000NN_*`; every FK indexed; additive only)

- **talent_profiles** (`2026_11_22_800001`): id, uuid unique, institution_id FK cascade, user_id FK unique cascade,
  headline string(120) null, bio text null, categories json (list of TalentCategory values), skills json (list ≤ 15
  strings ≤ 40), links json (list ≤ 5 of `{label ≤ 60, url ≤ 255 https}`), is_open_to_opportunities bool default
  false, visibility string(20) default `institution` index, public_consent_at timestamp null, hidden_at timestamp null,
  hidden_by FK users null nullOnDelete, timestamps, softDeletes. Index (institution_id, visibility).
- **agreements** (`800002`): id, uuid unique, organization_id FK organizations null nullOnDelete, institution_id FK
  institutions null nullOnDelete, title json, type string(30) null, status string(30) default `proposed` index,
  reference string(100) null, signed_at date null, start_date date null, end_date date null, objectives json null,
  parties json null, commitments json null, signatories json null, responsible_persons text null, is_primary bool
  default false index, created_by FK users null nullOnDelete, timestamps, softDeletes. JSON shapes = the current
  `agreement_*` settings shapes (parties `{name: tr, represented_by: tr}`, commitments `{party, text: tr, progress
  0-100}`, signatories `{party, name: tr, title: tr}`, tr = `{ar,fr,en}`).
- **news_posts** (`800003`): id, uuid unique, slug string(160) unique, title json, excerpt json null, body json,
  category string(30) index, published_at timestamp null index, is_featured bool default false, author_id FK users
  null nullOnDelete, timestamps, softDeletes.
- **newsletter_issues** (`800004`): id, uuid unique, subject string(200), body longText (sanitized HTML), locale
  string(2) index, status string(20) default `draft`, recipients_count, sent_count, failed_count unsigned int default
  0, batch_id string null, created_by FK users null nullOnDelete, sent_by FK users null nullOnDelete, started_at,
  finished_at timestamps null, timestamps.
- **point_entries** (`800005`): id, uuid unique, institution_id FK cascade, user_id FK cascade, source string(30),
  points int (signed), quantity decimal(8,2) default 1, subject_type string null, subject_id bigint null, reason
  string(255) null, awarded_by FK users null nullOnDelete, created_at timestamp (no updated_at). Unique (user_id,
  source, subject_type, subject_id); index (institution_id, created_at); index (subject_type, subject_id).
- **badges** (`800006`): id, uuid unique, key string(60) unique, name json, description json null, icon string(60)
  (Heroicon case name, validated against `Heroicon::cases()`), color string(20) default `primary`, metric string(30)
  null, threshold unsigned int null, is_active bool default true, sort_order unsigned smallint default 0, timestamps,
  softDeletes.
- **badge_user** (`800006`, same file): id, badge_id FK cascade, user_id FK cascade, awarded_at timestamp,
  awarded_by FK users null nullOnDelete, reason string(255) null; unique (badge_id, user_id); index user_id.
- **certificates** (`800007`): id, uuid unique, code string(14) unique, institution_id FK cascade, user_id FK
  cascade, type string(30) index, subject_type string null, subject_id bigint null, holder_name string(160), title
  json, hours decimal(8,2) null, issued_at timestamp, issued_by FK users null nullOnDelete, revoked_at timestamp null,
  revoked_by FK users null nullOnDelete, revocation_reason string(255) null, timestamps. Index (subject_type,
  subject_id); index (user_id, type).
- Settings migration P8-E (owned by p8-partners; core creates nothing in `database/settings`).

---

## 4. Models (core; `#[Fillable]`, `casts()`, `@property` docs, factories with Arabic text and states)

| Model | Traits / interfaces | Relations, scopes, helpers |
|---|---|---|
| `TalentProfile` | BelongsToInstitution, HasPublicUuid, HasFactory, SoftDeletes, HasMedia (`PORTFOLIO_COLLECTION = 'portfolio'`, disk `local`, ≤ 5 files) | `user()`; scopes `listed()` (not hidden, headline not null, user active), `visibleTo(User)` (P8-B, the only directory query), `publicListing()`; `isPublic()`. Factory states `public()`, `private()`, `hidden()` |
| `Agreement` | PlatformLevel, HasPublicUuid, HasFactory, HasTranslations (`title`, `objectives`), SoftDeletes, HasMedia (`DOCUMENT_COLLECTION = 'signed_document'`, single file, disk `local`, `application/pdf`), LogsActivity (fillable minus responsible_persons, dirty only) | `organization()` (withTrashed), `institution()`, `creator()`; scopes `primary()`, `forOrganization(int)`; `isExpired()` (end_date past), `hasDocument()`. States `primary()`, `signed()` |
| `NewsPost` | PlatformLevel, HasPublicUuid, HasFactory, HasTranslations (`title`, `excerpt`, `body`), SoftDeletes, HasMedia (`COVER_COLLECTION = 'cover'`, disk `public`, conversion `card` 1200×630 webp, as `Organization` logo conversions), LogsActivity | `author()`; scopes `published()`, `featuredFirst()`; `isPublished()`, `url(?Locale)` (localized route). States `draft()`, `scheduled()`, `featured()` |
| `NewsletterIssue` | PlatformLevel, HasPublicUuid, HasFactory | `creator()`, `sender()`; casts locale → `Locale`, status → enum; `canBeSent()` (draft); `isFinished()` |
| `PointEntry` | BelongsToInstitution, HasPublicUuid, HasFactory; `const UPDATED_AT = null` | `user()`, `subject()` morphTo, `awarder()`; scopes `forPeriod(LeaderboardPeriod)`, `automatic()` |
| `Badge` | PlatformLevel, HasPublicUuid, HasFactory, HasTranslations (`name`, `description`), SoftDeletes | `users()` belongsToMany via `badge_user` withPivot(awarded_at, awarded_by, reason) using `UserBadge`; scopes `active()`, `automatic()` |
| `UserBadge` | Pivot model (`$table = 'badge_user'`, incrementing) | `badge()`, `user()`, `awarder()` |
| `Certificate` | BelongsToInstitution, HasPublicUuid, HasFactory, HasTranslations (`title`) | `user()`, `subject()` morphTo, `issuer()`, `revoker()`; `status(): CertificateStatus`, `isRevoked()`, `verifyUrl()` (localized `certificates.verify` route, current locale), `printUrl()`; static `generateCode()`. States `revoked()`, `forEvent()`, … |

`User` gains (core, small Edit): `talentProfile(): HasOne`, `pointEntries(): HasMany`, `badges(): BelongsToMany`
(via `UserBadge`), `certificates(): HasMany`. Morph map: register `event`, `initiative`, `project`, `comment` aliases
only if the app already uses `Relation::enforceMorphMap` (verify; otherwise store class names like activity log).

---

## 5. Access

### 5.1 Who uses what
| | student | teacher | institution_admin | admin | media_cell | partner |
|---|---|---|---|---|---|---|
| My talent profile | ✓ | — | — | — | — | — |
| Talent directory (P8-B) | ✓ | ✓ | ✓ | ✓ | — | ✓ (partners+) |
| AgreementResource | — | — | view (linked to own institution) | ✓ | — | — |
| My agreements (partner panel) | — | — | — | — | — | ✓ own org |
| NewsPostResource | — | — | — | ✓ | ✓ (no force delete) | — |
| NewsletterIssueResource | — | — | — | ✓ | — | — |
| My achievements, leaderboard | ✓ | ✓ (achievements only; leaderboard view) | leaderboard | leaderboard | — | — |
| BadgeResource | — | — | view + award | ✓ | — | — |
| PointEntryResource | — | — | ✓ (own institution) | ✓ | — | — |
| My certificates | ✓ | ✓ | — | — | — | — |
| CertificateResource | — | — | ✓ (own institution) | ✓ | — | — |
| `/verify` | everyone (guest) | | | | | |

### 5.2 Policies (core, complete; registered in new `app/Providers/OutreachServiceProvider.php`)
`same` = `sameInstitution`; `national` = `Access:AllInstitutions` holder.
- **TalentProfilePolicy**: `viewAny` = flag `talents` && (participant || partner || `ViewAny:TalentProfile`);
  `view` = owner || (`TalentProfile::visibleTo($user)` semantics for that record); `create` = student participant &&
  none (incl. trashed); `update` = owner && flag; `delete` = owner; `hide` = `Update:TalentProfile` && (same ||
  national); `downloadPortfolio` = `view`.
- **AgreementPolicy**: standard 8 with `*:Agreement`; for institution_admin `view` additionally requires
  `institution_id` = own; `viewOwn` (partner) = flag `agreements` && partner && agreement.organization_id =
  `PartnerContext::organization()?->id`; `downloadDocument` = `view` || `viewOwn`; `viewResponsiblePersons` =
  `Update:Agreement`.
- **NewsPostPolicy**: standard 8 with `*:NewsPost` (media_cell has all but ForceDelete).
- **NewsletterIssuePolicy**: `viewAny/view/create` = perms; `update`/`delete` = perm && status draft; `send` =
  `Send:NewsletterIssue` && draft && flag `newsletter`; `sendTest` = `Send:NewsletterIssue` && draft.
- **PointEntryPolicy**: `viewAny`/`view` = `*:PointEntry` && (same || national) || own entry; `create` =
  `Create:PointEntry` && flag `gamification` (target user same institution unless national); update/delete false
  (append-only; reversal is service-only).
- **BadgePolicy**: standard 8 `*:Badge`; `award`/`revoke` = `Award:Badge` && flag && target same institution unless
  national.
- **CertificatePolicy**: `viewAny` = `ViewAny:Certificate` || holder panel page; `view` = holder ||
  (`View:Certificate` && (same || national)); `print` = `view`; `create` (issue) = `Create:Certificate`; `revoke` =
  `Revoke:Certificate` && same-or-national && !revoked; update/delete false.

### 5.3 Permissions (core; `config/asr-permissions.php`, new groups after `projects`)
- `talents`: `ViewAny:TalentProfile`, `Update:TalentProfile`.
- `partnerships`: the 8 for `Agreement`.
- `news`: the 8 for `NewsPost`; `ViewAny:NewsletterIssue`, `View:NewsletterIssue`, `Create:NewsletterIssue`,
  `Update:NewsletterIssue`, `Delete:NewsletterIssue`, `Send:NewsletterIssue`.
- `recognition`: the 8 for `Badge`, `Award:Badge`; `ViewAny:PointEntry`, `View:PointEntry`, `Create:PointEntry`;
  `ViewAny:Certificate`, `View:Certificate`, `Create:Certificate`, `Revoke:Certificate`.
Roles: admin all. institution_admin += `talents` group, `ViewAny:Agreement`, `View:Agreement`, `ViewAny:Badge`,
`View:Badge`, `Award:Badge`, PointEntry 3, Certificate 4. media_cell += NewsPost 8 minus `ForceDelete:NewsPost`
(no newsletter: Law 18-07, as Phase 3). teacher, student, partner: none (rule-based). Shield `resources.manage` +=
the five §8.2 resources; `pages.exclude` += every §8.1 page. Labels in `lang/*/asr.php`. `PermissionsMatrixCommand`:
group titles + business-rule lines (P8-C); regenerate `docs/permissions.md`; update
`tests/Feature/Core/RolesAndPermissionsTest.php` group list; `CrossModuleConsistencyTest` green.

---

## 6. Services (`final`, stateless, injected; writes `Gate::forUser($actor)->authorize()`, `DB::transaction`, refusals
throw the track's domain exception with a translated message; pages catch → danger notification; notifications after
commit)

**Core-complete** (`app/Support/Recognition/RecognitionException.php`, `app/Support/Talents/TalentsException.php`,
`app/Support/News/NewsException.php`, `app/Support/Partners/AgreementsException.php`, all `extends RuntimeException`;
`app/Support/Recognition/CertificateCode.php`: `generate(): string` (unique, retries 5), `normalize(string): ?string`
(uppercases, strips spaces, adds dashes, validates alphabet)).

**Track services (core ships stubs with these exact signatures, §15):**
```php
// p8-talents — app/Support/Talents
final class TalentProfileService {
    public function save(User $actor, array $data): TalentProfile;            // create-or-update own; P8-B consent; sanitizes skills/links
    public function hide(User $actor, TalentProfile $profile, bool $hidden): void;
}
final class TalentDirectory {
    /** @param array{q?: string, category?: string, open?: bool} $filters */
    public function search(User $viewer, array $filters): Builder;           // TalentProfile::visibleTo + filters, eager loads
    /** @return list<array<string,mixed>> */ public function publicCards(int $limit): array; // public page, no contact data
}
final class TalentEraser { public function erase(User $user): void; /** @return array<string,mixed> */ public function export(User $user): array; }
// p8-talents — app/Support/Certificates
final class CertificateIssuer {
    /** @return int issued count */
    public function issueForEvent(User $actor, Event $event): int;            // registrations with checked_in_at
    public function issueForInitiative(User $actor, Initiative $initiative): int; // users with approved hours (sum)
    public function issueForProject(User $actor, Project $project): int;      // members of a showcased project
    public function issueManual(User $actor, User $holder, array $title): Certificate; // title {ar,fr,en}, ar required
    public function revoke(User $actor, Certificate $certificate, string $reason): void;
}
final class CertificateVerifier { public function find(string $code): ?Certificate; } // normalize + withoutInstitutionScope
final class CertificateEraser { public function erase(User $user): void; public function export(User $user): array; }

// p8-partners — app/Support/Partners
final class AgreementRegistry {
    public function markPrimary(User $actor, Agreement $agreement): void;    // unsets the others in one transaction
    public function primary(): ?Agreement;
}
final class RegistryAgreementSource implements \App\Support\PublicSite\Agreements\AgreementSource {} // P8-D

// p8-news — app/Support/News
final class NewsService { public function save(User $actor, ?NewsPost $post, array $data): NewsPost; } // slug P8-F, sanitize
final class PublicNews {
    /** @return LengthAwarePaginator<int, NewsPost> */ public function paginate(?NewsCategory $category, int $perPage = 12): LengthAwarePaginator;
    public function findBySlug(string $slug): ?NewsPost;                       // published only
    /** @return list<array<string,mixed>> */ public function card(NewsPost $post, Locale $locale): array;
}
final class NewsFeaturedProvider implements FeaturedContentProvider {}       // slot news_social.news; featured first then newest
final class NewsSeo { public function index(Locale $l): SeoData; public function article(NewsPost $p, Locale $l): SeoData; } // og:type article, JSON-LD NewsArticle, alternates per locale
// p8-news — app/Support/Newsletter
final class NewsletterSender {
    public function sendTest(User $actor, NewsletterIssue $issue): void;      // to actor's e-mail, no unsubscribe link (says "test")
    public function send(User $actor, NewsletterIssue $issue): void;          // P8-G; RateLimiter newsletter-send:{actor}
}
// app/Jobs/SendNewsletterChunk (Batchable, ShouldQueue; list<int> subscriber ids, issue id)
// app/Mail/NewsletterIssueMail (Mailable; headers(): List-Unsubscribe <url>, List-Unsubscribe-Post; markdown view)

// p8-recognition — app/Support/Recognition
final class PointsLedger {
    public function award(User $user, PointSource $source, ?Model $subject = null, ?float $quantity = null): ?PointEntry; // idempotent, P8-H
    public function revoke(User $user, PointSource $source, Model $subject): void;
    public function adjust(User $actor, User $user, int $points, string $reason): PointEntry; // manual
    public function total(User $user, ?LeaderboardPeriod $period = null): int;
    public function metric(User $user, BadgeMetric $metric): float;
}
final class BadgeAwarder {
    /** @return list<Badge> newly awarded */ public function evaluate(User $user): array;
    public function award(User $actor, Badge $badge, User $user, string $reason): void;
    public function revoke(User $actor, Badge $badge, User $user, string $reason): void;
}
final class Leaderboard {
    /** @return list<array{rank:int,user_id:int,name:string,anonymous:bool,points:int}> */
    public function top(int $institutionId, LeaderboardPeriod $period, int $limit): array;
    public function rankOf(User $user, LeaderboardPeriod $period): ?int;
}
final class RecognitionEraser { public function erase(User $user): void; public function export(User $user): array; }
// app/Observers/Recognition/{EventRegistrationObserver,VolunteerHourObserver,ProjectObserver,CommentObserver}
```
Observers are registered by core in `OutreachServiceProvider::boot()` (`Model::observe()`), stubs empty. They call
only `PointsLedger` (+ `BadgeAwarder::evaluate`) inside `DB::afterCommit`, use `wasChanged()`/`getOriginal()` to detect
transitions, and run under `CurrentInstitution::runUnrestricted` (institution_id = the user's institution).

---

## 7. Content and files
Plain texts escaped on output; news/newsletter bodies sanitized HTML (`ContentSanitizer::sanitize`; the newsletter
also renders through the mail markdown view as `HtmlString` of the sanitized body). Lengths in `config/asr.php`
(core adds `talents`, `news`, `newsletter`, `recognition`, `certificates` blocks: limits, `chunk_size` 100,
`points` map `{event_attended: 10, volunteer_hours: 5 (per hour), project_accepted: 50, best_answer: 15}`,
`leaderboard_size` 20, `portfolio_max_kb` 5120, `agreement_document_max_kb` 10240, `verify_per_minute` 30,
`news.per_page` 12). Private files (`TalentProfile::PORTFOLIO_COLLECTION`, `Agreement::DOCUMENT_COLLECTION`) on disk
`local` through authorised routes following the `AnnouncementFileController` pattern (media by uuid, model type +
collection checked, policy, `$media->toResponse()`, `X-Content-Type-Options: nosniff`, throttled). News covers on
the public disk (public content).

---

## 8. Panels and routes

### 8.1 Pages (`App\Filament\Shared\Pages\…` unless stated; owner builds; core ships stubs; nav sort = next free in panel)
| Class (owner) | Slug | Panels + rule (canAccess) | Nav (label ar · icon) |
|---|---|---|---|
| `Talents\MyTalentProfile` (talents) | `talent-profile` | student + student participant (`talents`) | «ملفي المهاري» · OutlinedSparkles |
| `Talents\TalentDirectory` (talents) | `talents`, `#[Url] q, category, open` | student, teacher, admin, partner + `viewAny` | «دليل المواهب» · OutlinedUserGroup |
| `Talents\TalentProfileView` (talents) | `talents/{profile}` (uuid) | same panels + `view` | hidden |
| `Certificates\MyCertificates` (talents) | `certificates` | student, teacher (own) | «شهاداتي» · OutlinedDocumentCheck |
| `Recognition\MyAchievements` (recognition) | `achievements` | student, teacher + flag `gamification` | «إنجازاتي» · OutlinedTrophy |
| `Recognition\LeaderboardPage` (recognition) | `leaderboard`, `#[Url] period, institution` (national only) | student, teacher, admin + flag | «لوحة الصدارة» · OutlinedChartBar |
| `App\Filament\Partner\Pages\MyAgreements` (partners) | `agreements` | partner + flag `agreements` + organization | «اتفاقياتنا» · OutlinedDocumentText |
| Widget `App\Filament\Shared\Widgets\RecognitionSummary` (recognition) | — | student + teacher dashboards (pattern `VolunteerHoursStat`) | points total, rank, last 3 badges |

Pages with `{record}` bind by UUID through the scoped query, 404 unless allowed; every Livewire method re-resolves by
UUID and authorises again. Single root, `x-filament::*` components, logical utilities, mirrored icons, mobile-first.
- **MyTalentProfile**: Filament schema form (headline, bio, categories checkbox list, skills `TagsInput` ≤ 15,
  links repeater ≤ 5, portfolio files ≤ 5 (pdf/jpg/png/webp), open to opportunities, visibility radio with help per
  level + consent checkbox shown for `public`), preview link to `TalentProfileView`.
- **TalentDirectory**: search (headline, skills, name), category select, "open to opportunities" toggle; cards
  (avatar initials, name, faculty, headline, 3 skills, categories); pagination 12; admins see a "hide/show" action.
- **TalentProfileView**: full profile, links (`rel="noopener nofollow ugc"`), portfolio file links (authorised route),
  "send a message" link only if messaging page exists for the viewer (use existing route name if available, else
  omit).
- **MyCertificates**: table/cards (title, type, issued, status) with "print" (opens print route in new tab) and copy
  verify link.
- **MyAchievements**: total points (all / this month), rank, badges earned (icon, name, date) + locked badges with
  progress (metric/threshold), ledger (latest 50: source label, subject title, points, date).
- **LeaderboardPage**: period tabs, ranked list (P8-J), the viewer's row highlighted / appended.
- **MyAgreements**: table (title, type, status badge, dates, reference) + view slide-over (objectives, parties,
  commitments with progress bars, signatories) + "download signed copy" when a document exists. Never shows
  `responsible_persons`.

### 8.2 Admin resources (`App\Filament\Admin\Resources\…`)
- **Agreements\AgreementResource** (partners; group Partnerships; «الاتفاقيات»): list (title, organization, type,
  status, start/end, primary icon, document icon; filters status, type, organization, institution, expired);
  create/edit form per §3 (translatable fields as ar/fr/en tabs like the company-profile page; signing details
  required when `status->requiresSigningDetails()`; end ≥ start; PDF upload `SpatieMediaLibraryFileUpload` disk local,
  acceptedFileTypes pdf, max from config); action "set as ASR agreement" (`markPrimary`); view page with document
  download link; delete/restore. institution_admin: list/view filtered to `institution_id` = own.
- **News\NewsPostResource** (news; group Website; «الأخبار»): list (cover thumb, title, category, status
  draft/scheduled/published, featured, published_at; filters); form (title/excerpt/body tabs ar/fr/en with
  `RichEditor` limited toolbar, slug, category, cover upload public disk, published_at, featured); actions publish
  now / unpublish; "view on site" for published.
- **Newsletter\NewsletterIssueResource** (news; group = the group of `NewsletterSubscriberResource`; «رسائل النشرة»):
  list (subject, locale, status, recipients, sent, failed, finished_at); create/edit (draft only: subject, locale,
  body RichEditor); view page = send log + actions "send test to me", "send now" (confirmation modal stating the
  recipient count for that locale); no delete after draft.
- **Badges\BadgeResource** (recognition; group Recognition; «الشارات»): CRUD (key, name/description ar/fr/en, icon
  select of Heroicon outlined cases, color, metric, threshold, active, sort); relation manager **Holders** (user,
  awarded_at, by, reason; actions award (user search in scope + reason), revoke (reason)).
- **PointEntries\PointEntryResource** (recognition; group Recognition; «سجل النقاط»): list only (user, source,
  subject, points, date; filters source, institution via `InstitutionFields`) + header action "adjust points" (user,
  ±points, reason).
- **Certificates\CertificateResource** (talents; group Recognition; «الشهادات»): list (code, holder, title, type,
  issued_at, status; filters type, status, institution); view page (print link, verify link, QR preview); header
  actions "issue for an event" (select events of the institution that have ended), "issue for an initiative",
  "issue for a project" (showcased), "issue manually" (member search + title ar/fr/en); record action revoke (reason).
- **ManageCompanyProfileSettings** (partners; Edit only): remove the agreement section/fields, add a placeholder line
  linking to `AgreementResource` (P8-E).

### 8.3 Routes (core adds them to `routes/web.php`; controllers owned as noted)
In the `auth` group:
- `GET /talents/files/{media}` → `Talents\TalentFileController` (talents), `talents.files.show`, `throttle:talent-files`.
- `GET /agreements/files/{media}` → `Partners\AgreementFileController` (partners), `agreements.files.show`,
  `throttle:agreement-files`.
- `GET /certificates/{certificate}/print` (uuid) → `Certificates\CertificatePrintController` (talents),
  `certificates.print`; Blade `resources/views/certificates/print.blade.php`: standalone HTML (no Vite), `lang`/`dir`
  from `?lang=` ∈ ar/fr/en (default app locale), `@page { size: A4 landscape; margin: 0 }`, self-hosted fonts only,
  brand logo from `BrandingSettings`, holder name, title, type sentence, hours (volunteer), issue date, institution,
  `AppQrCode::svg($certificate->verifyUrl(), 160)` + code + verify URL, "print" button hidden in print media;
  `X-Robots-Tag: noindex`.
Public (inside `LocalizedRoutes::register`, `institution.public` group):
- `GET /talents` → `PublicSite\PublicTalentController@index` (talents), `talents.index`, Inertia `talents/Index`
  (flag off → 404).
- `GET /news` → `PublicSite\PublicNewsController@index` (news), `news.index`, Inertia `news/Index` (`?category=`,
  paginated, `seo` prop from `NewsSeo::index`).
- `GET /news/{slug}` → `PublicSite\PublicNewsController@show`, `news.show`, Inertia `news/Show` (title, date,
  category, cover, sanitized body via `v-html`, 3 related by category, `seo` prop from `NewsSeo::article`).
- `GET /verify` → `PublicSite\CertificateVerifyController@form` (talents), `certificates.verify.form`, Inertia
  `verify/Show` with `result: null`; `GET /verify/{code}` → `@show`, `certificates.verify`, `throttle:certificate-verify`,
  robots `noindex` (`AddRobotsTag` non-indexable), result `{status, holder_name?, title?}`.
`config/asr.php` `module_routes.talents = 'talents.index'`, `module_routes.news = 'news.index'` (core sets both).
Limiters (core, `OutreachServiceProvider`): `talent-files`, `agreement-files` (per user/min), `certificate-verify`
(per IP/min), `newsletter-send` (service-level `RateLimiter::attempt`, 3 per hour per actor).
`SitemapController` (news, Edit only): add `/news` and published articles if it enumerates module pages.
No console commands; nothing scheduled.

---

## 9. Notifications
Both: `ShouldQueue`, `afterCommit()`, `#[DeleteWhenMissingModels]`, `CategorisedNotification` with
`NotificationCategory::Recognition`, `SendsByPreference` (`toFilament()`), recipient's locale, `shouldSend()`
re-checks (badge still held / certificate not revoked), `viewData` with target uuid.
| Class | Owner | Recipient | Action URL |
|---|---|---|---|
| `Recognition\BadgeEarned` | recognition | the holder (automatic and manual awards) | `MyAchievements` |
| `Certificates\CertificateIssued` | talents | the holder (bulk: one per new certificate) | `MyCertificates` |
Newsletter mails are Mailables (§6), not notifications. `PurgeDeletedAccount::NOTIFICATIONS_ABOUT_THE_ACCOUNT`
unchanged (no actor data in these two).

---

## 10. Privacy and audit (core wires; tracks fill)
Erasers called by core from `PurgeDeletedAccount::purge()` (before `forceDelete()`) and `ExportPersonalData`
(keys `talents`, `recognition`, `certificates`): `TalentEraser` (force-delete profile + media; export profile
fields), `RecognitionEraser` (delete point entries + badge_user rows; export total, entries count by source, badges),
`CertificateEraser` (force-delete certificates; export code, title, type, issued_at, status). Agreements, news,
newsletter issues keep rows with null `created_by`/`author_id`. `ActivityPresenter` SUBJECT_TYPES += `Agreement`
(title; `AgreementResource` edit), `NewsPost` (title; `NewsPostResource` edit), `NewsletterIssue` (subject; view),
`Certificate` (code; view), `Badge` (name; edit). Manual `activity()` events labelled in `admin.activities.events.*`
(core adds labels): `newsletter_sent`, `certificate_issued_bulk` (on the subject event/initiative/project, count),
`certificate_revoked`, `badge_awarded`, `badge_revoked`, `points_adjusted` (subject = user), `agreement_primary_set`,
`talent_hidden`. Nothing logged for automatic points/badges or talent profile edits.

---

## 11. Translations
ar (default), fr, en, identical keys; natural MSA («الملف المهاري», «دليل المواهب», «لوحة الصدارة», «تحقّق من
الشهادة»); unit before a varying number («النقاط: :count»); no hardcoded UI text.
- New PHP files (core creates skeletons with keys core classes need; owner afterwards): `talents.php` (talents),
  `certificates.php` (talents; core seeds `titles.*`, `verify.*`, `errors.*`), `agreements.php` (partners),
  `news.php` (news), `newsletter.php` (news; `mail.*` incl. unsubscribe line/link), `recognition.php` (recognition;
  core seeds `sources.*`, `errors.*`).
- New public Vue locale files `resources/js/i18n/locales/{ar,en,fr}/{talents,news,verify}.json` (talents: talents +
  verify; news: news); each owner registers its namespace in `resources/js/i18n/messages/*.ts` (one-line Edit each).
- Core edits: `enums.php`, `models.php` (every §4 model + attributes), `navigation.php`, `asr.php` (permissions +
  4 groups), `admin.php` (activity events), `notifications.php` (`categories.recognition`,
  `categories_help.recognition`). Tracks needing a key in a core file ask the integrator.

---

## 12. Seeds
- `database/seeders/BadgeSeeder.php` (recognition; **all environments**, wired by core in `DatabaseSeeder` after
  roles; `firstOrCreate` by key): «المشارك النشيط» (events_attended ≥ 5), «المتطوع المثابر» (volunteer_hours ≥ 20),
  «صاحب المبادرة» (projects_accepted ≥ 1), «المجيب الملهم» (best_answers ≥ 3), «نجم المسؤولية الاجتماعية»
  (total_points ≥ 300), «سفير ASR» (manual).
- Demo (`DemoUserSeeder::ENVIRONMENTS` only; unrestricted; logging off; idempotent; deterministic; models/factories
  only, no notifications; Arabic). Core wires the stubs after `DemoIncubatorSeeder`:
  - `DemoTalentSeeder` (talents): `student@` profile «مصمّمة جرافيك ومطوّرة واجهات» (public, open), 7 more
    profiles across visibilities, one hidden. `DemoCertificateSeeder` (talents): certificates for checked-in demo
    event attendees and one initiative's volunteers, one manual «شهادة تقدير لعضوية خلية الإعلام», one revoked.
  - `DemoAgreementSeeder` (partners): 4 agreements with demo partner organisations («اتفاقية شراكة مع جمعية
    واحة الخير», «مذكرة تفاهم مع حاضنة غرداية للمؤسسات الناشئة», …) in various statuses, one signed with a small
    generated PDF; leaves the primary ASR agreement from `PublicSiteSeeder`/migration untouched.
  - `DemoNewsSeeder` (news): 8 published articles (2 featured, 1 scheduled, 1 draft) in Arabic with fr/en titles for
    3 («إطلاق منصة المسؤولية الاجتماعية الجزائرية بجامعة غرداية», «حملة تشجير في الحي الجامعي», «توقيع اتفاقية
    شراكة مع …», …), no covers required; 1 sent newsletter issue (counts only) + 1 draft.
  - `DemoRecognitionSeeder` (recognition): replays the ledger from existing demo data through `PointsLedger` (with
    the gamification flag on) + 3 manual adjustments, then `BadgeAwarder::evaluate` for each demo student.
- `PublicSiteSeeder` (partners, Edit): writes the ASR agreement as the primary `agreements` row instead of settings.

---

## 13. Tests (Pest; `tests/Feature/Outreach/<Track>/…`; narrow runs with `VIEW_COMPILED_PATH=/tmp/asr-views-<label>`)
Fixture (core) `Tests\Feature\Outreach\Support\OutreachWorld::create()`: institutions A and B each with
institution admin, teacher, students `owner` (talent profile visibility institution), `publicStudent` (public
profile), `privateStudent` (private), `outsider`; national admin, media_cell user, partner user with organisation +
one agreement of that organisation + one of another organisation, primary agreement; per institution an ended event
with a checked-in registration of `owner`, an initiative with approved hours of `owner`, an accepted project led by
`owner`; one published, one draft news post; two confirmed subscribers (ar, fr) + one pending; badges from
`BadgeSeeder`. Built unrestricted; flags on.
- **core**: schema; enums (`TalentVisibility::rank`, `BadgeMetric::source`, `CertificateType::subjectClass`);
  models (relations, scopes `visibleTo` matrix, `published`, `primary`, `listed`); `CertificateCode` (alphabet,
  normalize, uniqueness); policy matrix (ability × role × ownership × institution × flag off); permissions/Shield/
  matrix; every §8.1 page and §8.2 resource: 200 allowed, 403 wrong panel/role/flag off, 404 other institution;
  routes registered + limiters; eraser wiring; notification category on the settings page.
- **p8-talents**: profile create/update validation (skills/links limits, https only, consent for public), files
  route (allowed/404), directory visibility per viewer (student same/other institution, teacher, partner, admin,
  private, hidden), search filters, hide action, public `/talents` (+fr/en, only public, no e-mail/phone/files, flag
  off 404); certificates: bulk issue per source (eligibility, idempotent, hours sum, other institution refused),
  manual, revoke, print page (holder 200, other 404/403, QR svg present, `noindex`, `dir` per lang), `/verify` +
  `/verify/{code}` (valid, revoked, not found, normalized input, throttle, only the three fields, noindex),
  `CertificateIssued` recipients/category, eraser + export, demo seeders idempotent.
- **p8-partners**: AgreementResource CRUD + signing-details rules + PDF upload (pdf only, size) + markPrimary
  uniqueness + institution_admin read-only/own institution; partner `MyAgreements` (own org only, no responsible
  persons, flag off), document route (admin/partner own 200, other partner 404); `RegistryAgreementSource`
  (`current()` parity with the old settings source on the same data, placeholder rule, `requiredFields`, `rawValue`),
  settings migration (copies every field, no title → no row, properties deleted), company-profile page no longer has
  agreement fields; **update the existing tests that touched `agreement_*`** (the 6 files listed in §14) to the
  registry; partnership/agreement presenters, JSON-LD and `asr:content-check` green; demo seeder idempotent.
- **p8-news**: NewsPostResource CRUD (media_cell allowed, no force delete; slug rules; sanitizer strips scripts),
  publish/unpublish; public index (published only, category filter, featured first, pagination, fr/en, fallback
  `lang`), show (404 draft/scheduled/trashed, SEO: canonical, alternates, og:type article, JSON-LD), FeaturedContent
  slot feeds the `news_social` section (live replaces showcase), module nav entry, sitemap; newsletter: draft
  CRUD/locks, send test, send (only confirmed subscribers of the locale, chunks, counts, status transitions, sent
  once, rate limit, flag off), `NewsletterIssueMail` body contains that subscriber's `unsubscribeUrl()` and both
  headers exactly (`Mail::fake` + rendering the Mailable's headers), deleted subscriber skipped; demo seeder.
- **p8-recognition**: each observer transition awards/reverses once (check-in set/cleared, hours approved/
  un-approved with hour rounding, project accepted → all members, best answer set/unset/moved), config value 0 → no
  entry, flag off → none, idempotence; manual adjust (validation, scope); badge evaluation thresholds per metric,
  once only, manual award/revoke, `BadgeEarned` recipients/category; leaderboard (institution only, students only,
  month vs all, anonymised private profiles, own rank); pages + widget; eraser + export; `BadgeSeeder` idempotent;
  demo seeder idempotent.

---

## 14. File ownership (no overlap; shared files: small `Edit`s only, re-read just before editing)

**p8-core (stage 0, blocking)** — enums of §2 (new files) + `app/Enums/NotificationCategory.php` (case + icon arm);
migrations of §3; models, factories and policies of §4–5; `app/Models/User.php` (4 relations); 
`app/Providers/OutreachServiceProvider.php` (policies, limiters, observers, `FeaturedContent::NEWS` →
`NewsFeaturedProvider`); core-complete classes of §6 (four exceptions, `CertificateCode`);
`tests/Feature/Outreach/{Core,Support}/**`. Shared edits: `bootstrap/providers.php`,
`config/{asr,asr-permissions,filament-shield}.php`, `routes/web.php`, `lang/*/{enums,models,navigation,asr,admin,
notifications}.php`, `PermissionsMatrixCommand.php` + `docs/permissions.md`, `ActivityPresenter.php`,
`PurgeDeletedAccount.php`, `ExportPersonalData.php`, `database/seeders/DatabaseSeeder.php`,
`tests/Feature/Core/RolesAndPermissionsTest.php`, `tests/Feature/Admin/ActivityPresenterTest.php`, notification
settings tests only if they count categories. Plus every stub of §15 (owned by the named track from stage 1) and the
initial `lang/*/{talents,certificates,agreements,news,newsletter,recognition}.php`.

**p8-talents** — `app/Support/Talents/{TalentProfileService,TalentDirectory,TalentEraser}.php`;
`app/Support/Certificates/**`; `app/Filament/Shared/Pages/{Talents,Certificates}/**`;
`app/Filament/Admin/Resources/Certificates/**`; `app/Http/Controllers/{Talents,Certificates}/**`;
`app/Http/Controllers/PublicSite/{PublicTalentController,CertificateVerifyController}.php`;
`resources/js/pages/{talents,verify}/**`; `resources/js/i18n/locales/*/{talents,verify}.json`;
`app/Notifications/Certificates/**`; `resources/views/filament/{talents,certificates}/**`;
`resources/views/certificates/**`; `lang/*/{talents,certificates}.php`;
`database/seeders/{DemoTalentSeeder,DemoCertificateSeeder}.php`; `tests/Feature/Outreach/{Talents,Certificates}/**`.
Edits: `resources/js/i18n/messages/*.ts` (`talents`, `verify` lines).

**p8-partners** — `app/Support/Partners/**`; `app/Filament/Admin/Resources/Agreements/**`;
`app/Filament/Partner/Pages/MyAgreements.php` + `resources/views/filament/partner/agreements/**`;
`app/Http/Controllers/Partners/AgreementFileController.php`; `database/settings/2026_11_22_800090_*`;
`lang/*/agreements.php`; `database/seeders/DemoAgreementSeeder.php`; `tests/Feature/Outreach/Partners/**`. Exclusive
edits (ADR-062 rebind): `app/Support/PublicSite/Agreements/SettingsAgreementSource.php` (delete),
`app/Providers/PublicSiteServiceProvider.php` (binding line), `app/Settings/CompanyProfileSettings.php`,
`app/Filament/Admin/Pages/Settings/ManageCompanyProfileSettings.php`, `app/Support/PublicSite/CompanyProfileManifest.php`,
`app/Support/PublicSite/Sections/Presenters/{PartnershipPresenter,AgreementPresenter}.php`,
`app/Filament/Admin/Resources/PublicPages/Sections/{PartnershipSectionForm,AgreementSectionForm}.php`,
`app/Console/Commands/ContentCheckCommand.php`, `app/Http/Controllers/PublicSite/FactSheetController.php`,
`app/Support/PublicSite/CompanyProfile.php`, `database/seeders/PublicSiteSeeder.php`, `lang/*/settings.php` (agreement
keys only), and the existing tests `tests/Feature/PublicSite/{Pages/ContentCommandsTest,Pages/PagesPresentersTest,
Pages/CompanyProfileSettingsPageTest,Core/Domain/PublicSiteSeederTest,Core/Platform/CompanyProfileTest,
Sections/Narrative/CompanySectionsTest}.php` (only to move fixtures from settings to the registry; never delete a
test).

**p8-news** — `app/Support/{News,Newsletter}/**`; `app/Jobs/SendNewsletterChunk.php`; `app/Mail/NewsletterIssueMail.php`
+ `resources/views/mail/newsletter/**`; `app/Filament/Admin/Resources/{News,Newsletter}/**`;
`app/Http/Controllers/PublicSite/PublicNewsController.php`; `resources/js/pages/news/**`;
`resources/js/i18n/locales/*/news.json`; `lang/*/{news,newsletter}.php`; `database/seeders/DemoNewsSeeder.php`;
`tests/Feature/Outreach/News/**`. Edits: `resources/js/i18n/messages/*.ts` (`news` line),
`app/Http/Controllers/PublicSite/SitemapController.php` (news entries only).

**p8-recognition** — `app/Support/Recognition/{PointsLedger,BadgeAwarder,Leaderboard,RecognitionEraser}.php`;
`app/Observers/Recognition/**`; `app/Filament/Shared/Pages/Recognition/**`;
`app/Filament/Shared/Widgets/RecognitionSummary.php`; `app/Filament/Admin/Resources/{Badges,PointEntries}/**`;
`app/Notifications/Recognition/**`; `resources/views/filament/recognition/**`; `lang/*/recognition.php`;
`database/seeders/{BadgeSeeder,DemoRecognitionSeeder}.php`; `tests/Feature/Outreach/Recognition/**`. Edits: the
student/teacher dashboard widget registration line(s) where `VolunteerHoursStat` is registered.

**Integrator (stage 2)** — `tests/Feature/Integration/Outreach/**` (student builds a public talent profile → found by
a partner and on `/talents`; event check-in + hours approval + project acceptance → points → badge earned →
notification → leaderboard; admin issues event certificates → student prints → `/verify` valid → revoke → revoked;
admin publishes news → `/news` + home `news_social` section; newsletter sent to ar subscribers with headers; partner
sees own agreement PDF; primary agreement shows on the public partnership page; account purge of a student);
`docs/architecture/phase-8-contract.md` (this file); `docs/decisions.md` (ADR-106…116 + deviations, ADR-062
amended); `docs/ROADMAP.md` (tick obligations); `CHANGELOG.md`; cross-track fixes; the gate.

Cross-track calls only through §6 signatures and §8 names. A change needed in another track's file → ask the
orchestrator.

---

## 15. Stubs core creates before stage 1 (app bootable; core tests and the existing suite green)
1. Every track service of §6 with exact signatures (reads: empty builders `whereRaw('1 = 0')`, `null`, `0`, `[]`;
   writes: `LogicException('Phase 8: p8-<track>')`), the three erasers (no-op, `[]`), `NewsFeaturedProvider`
   returning `[]`, `NewsSeo` returning `SeoBuilder::forUtility(...)` results, `RegistryAgreementSource` **not bound**
   yet (partners rebinds), the four observers (empty methods, registered), `SendNewsletterChunk` + `NewsletterIssueMail`
   minimal compiling classes.
2. Every §8.1 page and the widget (slug, navigation, `canAccess`, `mount` + 404, `$view`) with a single-root
   translated placeholder view under `resources/views/filament/<area>/`.
3. The five §8.2 resources with `Pages\List…` (+ `Create`/`Edit`/`View` as described), empty table/form/infolist
   schema classes (admin-panel discovery verified as in Phase 7).
4. Controllers of §8.3 (files → 404; print → 404; public pages render their Inertia component with empty data —
   core creates the minimal Vue files `talents/Index`, `news/Index`, `news/Show`, `verify/Show` with an empty state,
   owned by the tracks afterwards), routes, limiters, `module_routes` entries; demo seeders + `BadgeSeeder` (empty
   `run()`) wired in `DatabaseSeeder`.
5. The two §9 notifications as minimal compiling stubs (contract + trait, `toFilament()` with a translated title).
6. Lang skeletons (PHP + JSON) and `OutreachWorld`.
Core reports "stage 0 done" with the test command run, Pint/Larastan status and deviations.

---

## 16. Working rules and verified APIs
- PowerShell: `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run <cmd>`; env vars through a scratch bash
  script; edit via `\\wsl.localhost\Ubuntu\home\houdaifa\app\…`; `vendor/bin/pint --format agent <your files>`;
  Larastan level 6 clean on your files (`--memory-limit=2G`, changed paths; never while Pest runs). No
  `npm run build`, `migrate:fresh`, full suite (integrator only, `--processes=8` max), installs,
  `config:cache`/`optimize`. Additive migrations. No throwaway files in the repo. App bootable after every write.
- Natural Arabic first, fr/en parity, RTL logical utilities, never trust Livewire arguments, no lazy loading (eager
  load + `withCount`/`withSum`), reuse `x-asr.*`, `InstitutionFields`, `ScopedRules`.
- Verified in this repo: `FeaturedContent::extend(slot, providerClass)` from a provider's `boot()` (as
  `CampusServiceProvider`); `AgreementSource` bound `scoped` in `PublicSiteServiceProvider`; `AgreementStatus`/
  `AgreementType` exist; `CompanyProfileSettings::group()` = `company_profile` with 12 `agreement_*` properties;
  `NewsletterConfirmation::toMail()` header pattern via `withSymfonyMessage`; `NewsletterSubscriber::confirmed()`,
  `unsubscribeUrl()` (signed, no expiry; unsubscribe routes CSRF-exempt); `job_batches` table exists;
  `AppQrCode::svg()`; `SeoData` fields + `SeoBuilder::forUtility()`; `ContentSanitizer::{sanitize,toPlainText,
  excerpt}`; `CampusParticipation::{isParticipant,isTeacherParticipant,featureOn}`; partner users run in closed
  institution mode (only platform-level or unscoped queries reach them); `module_routes.{talents,news}` keys exist;
  `NavigationGroup::{Partnerships,Recognition,Communication,Website}` exist. To verify before use: Mailable
  `headers()` returning `Illuminate\Mail\Mailables\Headers(text: [...])`; `Bus::batch()->allowFailures()->finally()`
  with a serializable closure; spatie settings migrations ordering with database migrations (P8-E);
  `Relation::enforceMorphMap` usage; Filament 5 `TagsInput`, `RichEditor` toolbar API, `SpatieMediaLibraryFileUpload`
  on a non-default disk; Heroicon enum case listing for the badge icon select.
