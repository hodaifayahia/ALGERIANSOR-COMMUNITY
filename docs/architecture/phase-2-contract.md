# Phase 2 contract — v2 foundations (institutions, partners, alumni)

Shared, binding contract for everyone building Phase 2 of the merged roadmap (`docs/ROADMAP.md`):
Prompt #2 §3.11 (partner portal, 4th role), §3.12 (alumni), §3.13 (multi-university readiness), plus `CHANGELOG.md`.
Names, schemas and ownership below are fixed. If something here is impossible or wrong, do not silently diverge:
implement the closest correct thing, keep the app bootable, and report the deviation (file, reason, what you did) in
your final report so the Integrator records it in `docs/decisions.md`.

Read first: `docs/architecture/phase-1-contract.md` (what exists, same conventions), `docs/decisions.md` (ADR-001…040),
`docs/permissions.md`, `CLAUDE.md`. Line numbers quoted from the Phase 1 code can move: re-read a file before editing it.

**Installed versions (no dependency changes in Phase 2):** PHP 8.5.12 (minimum 8.4, ADR-004), Laravel 13.42, Filament 5.11.4
(Livewire 4.4), inertia-laravel 2.0.28 / @inertiajs/vue3 2.3.29, Fortify 1.42, Sanctum 4.4, spatie/laravel-permission 8.5
(teams **off**, stays off; `events_enabled` true), filament-shield 4.3.1, medialibrary 11.23, translatable 6.15 + solution-forest/filament-translate-field 3.1,
activitylog 5.1.5, sluggable 6.0, settings 3.10, stechstudio/filament-impersonate 5.7, Pest 5.3, Larastan 3.15, Vue 3.5, TypeScript 5.9,
Vite 8, Tailwind 4.3, vue-i18n 11.4, reka-ui 2.11, @lucide/vue 1.73, @vueuse/core 15. **No `composer require` and no `npm install`
in Phase 2**: everything below is built with installed packages. APIs named in this contract were checked in `vendor/`
(file references given where it matters).

**Phases run one after the other**: Phase 3 (Landing v2) starts after the Phase 2 gate (Phase 3 contract §1). Phase 2 files are
handed over at the gate; §13 lists what Phase 3 inherits.

---

## 0. Scope

### 0.1 In scope
1. **Institution layer** (§3.13): `Institution` model; the University of Ghardaïa is the first ("primary") institution;
   faculties, departments, users, profiles, local causes and activity-log entries belong to an institution; single-database
   scoping with a reusable `BelongsToInstitution` trait, a global `InstitutionScope` and a `CurrentInstitution` resolver;
   national administrators (institution-less) see everything and can switch to one institution's view; institution administrators
   see only theirs; per-institution uniqueness; registration rules (e-mail domains, approval switches, open/closed) move to the
   institution; isolation tests proving no cross-institution read or write (models, policies, panels, exports, global search,
   relation selects, widgets, bulk actions, activity log, impersonation).
2. **Partner role** (§3.11, Phase 2 slice): 4th primary role `partner` with a `/partner` Filament panel; public
   "Become a partner" application (`PartnerApplication`, pending → approved/rejected, explicit consent, withdrawal link); admin review;
   approval creates the `Organization` and the partner's user account and e-mails a single-use signed invitation; partner panel =
   dashboard + organisation profile. A second new primary role `institution_admin`.
3. **Alumni** (§3.12, Phase 2 slice): `MemberType::Alumni`; graduation keeps all history; single and bulk "Graduate" admin
   actions, "Revert graduation"; alumni keep the student panel; hooks for later mentoring/opportunity phases.
4. **Docs**: `CHANGELOG.md` (Keep a Changelog) with Phase 1 and Phase 2 entries; `docs/spec/master-prompt-2.md` added to the repo
   (`docs/ROADMAP.md` already exists and is identical to the adopted roadmap); `docs/architecture/phase-2-contract.md` (this file);
   new ADRs; regenerated `docs/permissions.md`; privacy notice sections for partner applicants and institutions.

### 0.2 Non-goals (later phases; do not build, do not stub beyond what §10.2 lists)
Prompt #2 §3.11–3.13 items that are **not** in Phase 2, mapped to the phase of `docs/ROADMAP.md` that builds them:

| Prompt #2 item | Phase |
|---|---|
| Partners post opportunities (internships, volunteering, jobs) | 12 |
| Partners view applicants (with the applicant's consent) | 12 |
| Partners confirm volunteer hours | 7 |
| Partner impact report | 10 |
| Partners sponsor events | 7 |
| Partners sponsor challenges / hackathons | 12 |
| Alumni as mentors | 12 |
| Alumni post opportunities | 12 |
| Alumni spaces | 4 |
| Spaces belong to an institution | 4 (with `institution_id` + `BelongsToInstitution` from their first migration) |
| Initiatives belong to an institution | 7 (same rule) |
| Partner manual / help pages | 19 |
| API isolation (`/api/v1`) | every module phase ships its endpoints with isolation tests; 17 completes the API |
| Partner directory, logo marquee, `/for-partners`, public institution pages | 3 (on top of this phase's data) |
| Inviting extra members to an organisation; institution-level partner agreements | 9 |
| Per-institution feature flags and settings repositories | 13 |
| Alumni self-registration / "claim alumni status" | 12 |

Also out of scope: per-institution branding, institution sub-domains, spatie permission teams, sending newsletters, organisation
self-registration without review.

---

## 1. Decisions (owner decisions + architecture decisions taken for this phase)

Owner decisions that apply: the owner granted full autonomy (world best practice, no questions unless they need the owner's
accounts or real-world facts); **never invent facts about ALGERIANSOR COMMUNITY** (Phase 2 introduces no company fact; copy rules in
§7.7); the University of Ghardaïa's name is shown as text until its logo exists (the institution `logo` media collection stays empty and
every UI falls back to the translated name); demo content only in local/demo environments (§4.5); privacy under Algerian Law 18-07
(explicit consent, minimal data, retention limits, a way to withdraw, no third-party requests).

| # | Decision | Why |
|---|---|---|
| D1 | **Single database, row-level scoping** by `institution_id` with a global Eloquent scope + policies. Filament tenancy (`Panel::tenant()`) and spatie permission teams are **not** used. | Prompt #2 §3.13 asks for global scopes + policies; Filament tenancy would put the tenant in every URL and fight the single login; teams would duplicate roles per institution. |
| D2 | The current institution state is held by `App\Support\Institutions\CurrentInstitution` (scoped singleton) and mirrored into **hidden Laravel Context** (`Context::addHidden`), so queued jobs (Filament exports, notifications) run with the same state. | `Illuminate\Log\Context\ContextServiceProvider` dehydrates Context into every job payload and hydrates it on `JobProcessing`; the queue worker forgets scoped instances before each job (`QueueServiceProvider.php:267`), so the hydrated Context is the only source. |
| D3 | "National" = the **`admin` role holding `Access:AllInstitutions`** (`User::canAccessAllInstitutions()` checks both). No `Gate::before` (ADR-006 stays). Ticking `Access:AllInstitutions` on another role in Shield's editor has no effect (documented in `docs/permissions.md`). | Permission-based check keeps business rules binding; requiring the admin role closes a silent escalation through the role editor. A future "national observer" role would change this one method. |
| D4 | New primary role **`institution_admin`** (lands on `/admin`, restricted to its institution). Precedence: admin > institution_admin > teacher > student > partner. | Prompt #2 §3.13 "institution admins only theirs". |
| D5 | **The primary institution row is inserted by the migration that creates `institutions`** (backfill target), then `InstitutionSeeder` keeps it complete. Migrations backfill with the query builder, never with models. | Additive migrations must be able to backfill and then add NOT NULL / composite unique constraints. |
| D6 | Per-institution uniqueness: `faculties (institution_id, code)` and `(institution_id, slug)`, `departments` likewise, `user_profiles (institution_id, student_id)` and `(institution_id, employee_id)`. `users.email` stays globally unique (one login). `causes.slug` and `sdg_number` stay global. An e-mail domain belongs to at most one institution. | Codes, slugs and student numbers are only unique inside one university; a domain decides registration preselection, so it must be unambiguous. |
| D7 | `user_profiles.institution_id` and `departments.institution_id` are **denormalised copies** (of the user's and the faculty's institution) maintained by model events, so composite unique indexes and scopes work without joins. Moving a member to another institution clears faculty/department and local causes of the old one. | Integrity + simple scoping. A test enforces consistency. |
| D8 | Registration rules move to the institution: `email_domains`, `restrict_email_domains`, `registration_open`, `teachers_require_approval`, `staff_require_approval`. `RegistrationSettings` keeps only `registration_open` (platform-wide kill switch). | One source of truth per institution; Prompt #2 §3.13. |
| D9 | Causes: SDGs and shared causes have `institution_id = null` (visible to everyone); local causes belong to an institution (Ghardaïa's local causes are backfilled to the primary institution). | Local causes (oases, M'zab heritage…) are Ghardaïa-specific. |
| D10 | Activity log entries get a nullable `institution_id` by a fixed rule (§4.1 `Activity`): the subject's institution for institution-scoped subjects, the institution itself for `Institution`, **null** for every platform-level subject (organisations, partner applications, roles, settings) whatever the actor's view; subject-less entries take the institution only of a restricted (non-national) causer. Institution admins see only their institution's entries; null entries are national-only. | The audit trail must not leak across institutions, and a national admin's view must never re-tag platform-level entries. |
| D11 | Partners are **national** (no `institution_id`): organisations, partner applications and partner users are platform-level and reviewed by national admins. | A company may partner with several universities; Phase 9 adds institution-level agreements. |
| D12 | Approval creates the user **with an unusable random password**; the approval e-mail carries a **single-use temporary signed invitation link** (7 days) that marks the e-mail verified, rotates the random password (which invalidates the link and every older one) and forwards to Fortify's reset-password page with a fresh token. | Password-reset tokens expire in 60 min (`config/auth.php`); a signed link proves mailbox ownership; single use prevents takeover through a forwarded or stored link; administrators never handle passwords (ADR-035). |
| D13 | **Alumni is a member type** (`MemberType::Alumni`), not a role and not an account status. Alumni keep the `student` role and the `/student` panel; level, student number, faculty and department are kept as history; `graduation_year`, `graduated_at`, `graduated_by` are added. | Account status means "may sign in"; roles mean "which panel". Later phases check `User::isAlumni()`. |
| D14 | The vue-i18n catalogue is **split into one JSON file per top-level namespace and locale** (`resources/js/i18n/locales/<locale>/<namespace>.json`), merged by `import.meta.glob`. | Parallel tracks of a phase (and every later phase) add or own whole files instead of editing one shared catalogue. |
| D15 | Deactivating an institution (`is_active = false`) closes its registrations and hides it from public selects; it does **not** block existing members from signing in. | Least surprise; suspensions are per account. |
| D16 | Public partner form: no CAPTCHA (third-party, Law 18-07); honeypot (accessible) + rate limits counted on **successful** submissions (3/hour/IP, 3/day/e-mail) + a loose request limit (20/hour/IP) + one pending application per e-mail. Partner phone numbers accept international and landline formats (exception to ADR-038, which governs members' Algerian mobiles). | Privacy-friendly anti-spam that never locks out an applicant who only made typing mistakes; organisations use switchboards and foreign numbers. |
| D17 | **National administrators are institution-less** (`institution_id` null): the backfill leaves admin-role users without an institution and the demo seeder creates `admin@` without one. | They must not appear in, or be managed from, any institution's lists, exports, counts and widgets. |
| D18 | `CurrentInstitution` has four modes: **unrestricted** (guests, console, jobs without context, national admin "all institutions"), **member** (restricted to the member's own institution), **national** (a national admin viewing one institution: reads filtered, writes not fenced), **closed** (fail-closed: a non-national user without institution sees no scoped row). | A national admin's switch is a view, not a demotion: approvals, moves and platform-level writes keep working while switched. |
| D19 | **User look-ups by key that serve authentication or show an actor bypass the scope**: the auth user provider (`asr-eloquent`), Filament's `Export::user`, and the actor relations (`approver`, `graduatedBy`, `reviewer`, activity `causer`, organisation `members`). | `EloquentUserProvider::retrieveById()` uses the scoped `newQuery()` (`EloquentUserProvider.php:52-58,188`): without the bypass, leaving an impersonation (`ImpersonateManager.php:94`) and queued exports (`ExportCsv.php:72-74`) break, and actor names vanish. Showing who acted is an audit need, not a leak. |
| D20 | **Public pages are platform-wide whatever the visitor's auth state**: public routes carry the `institution.public` middleware (runs the request unrestricted); public code never relies on the scope. | A signed-in student browsing the public site must see national figures, and cached public output must not depend on who built it. |
| D21 | Partner vocabulary follows Prompt #1 §5.11 and the Phase 3 dataset: display tiers **strategic / supporting / media**; organisation types are the union of Prompt #1 §5.11, the Phase 3 form and `partners.json`; organisations have `short_name` and `social_links`; contributions are the Phase 3 form's list. Sponsorship levels belong to Phase 12. | One vocabulary for every phase; no rewrite in Phase 3 or 9. |
| D22 | Partner applicants (no account) get Law 18-07 rights: a signed **withdrawal link** in the acknowledgment e-mail; retention limits for pending, rejected, withdrawn and approved applications; the privacy notice gains "Partner applications" and "Institutions" sections and `asr.privacy.consent_version` is bumped. | Data subjects without an account still need purpose, retention and withdrawal. |
| D23 | Only national admins assign or revoke `media_cell`. | Media cell is the national communication cell; later phases give it national public-site editing rights. |

ADRs to append (Core writes them in stage 1, numbering continues): **ADR-041** institution layer and scoping (D1, D2, D5–D7, D10, D15,
D17–D20); **ADR-042** national and institution administrators (D3, D4, D23); **ADR-043** registration rules per institution (D8, domain
uniqueness of D6); **ADR-044** partners, organisations, applications and invitations (D11, D12, D16 incl. the ADR-038 exception, D21, D22);
**ADR-045** alumni as a member type (D13); **ADR-046** vue-i18n catalogues per namespace (D14); **ADR-047** QR libraries — correction of
ADR-012: the installed chillerlan/php-qrcode is **5.0.5** (required by Filament), not 6.0 (ADR-012 stays deferred, its text gets a
"see ADR-047" note).

---

## 2. Enums (Core) — `app/Enums`, string-backed, TitleCase cases, `HasLabel` via `App\Enums\Concerns\HasTranslatedLabel` (labels in `lang/*/enums.php`)

| Enum | Cases (value) | Extra API |
|---|---|---|
| `Role` (changed) | `Admin` (admin), **`InstitutionAdmin` (institution_admin)**, `Teacher` (teacher), `Student` (student), **`Partner` (partner)**, `MediaCell` (media_cell) | `primary()` returns `[Admin, InstitutionAdmin, Teacher, Student, Partner]` (precedence order); `panelId()`: Admin → `admin`, InstitutionAdmin → `admin`, Teacher → `teacher`, Student → `student`, Partner → `partner`, MediaCell → null; `isAdministrator(): bool` (Admin, InstitutionAdmin); colors: InstitutionAdmin `primary`, Partner `accent`; icons: InstitutionAdmin `Heroicon::OutlinedBuildingLibrary`, Partner `Heroicon::OutlinedBuildingOffice2` |
| `MemberType` (changed) | `Student`, `Teacher`, `Staff`, **`Alumni` (alumni)** | `defaultRole()`: Alumni → `Role::Student`; **`static registrable(): list<self>`** = `[Student, Teacher, Staff]`; `isRegistrable(): bool`; Alumni color `accent`, icon `Heroicon::OutlinedCheckBadge` |
| `OrganizationType` (new) | `Company` (company), `Startup` (startup), `Association` (association), `Ngo` (ngo), `Cooperative` (cooperative), `Foundation` (foundation), `PublicInstitution` (public_institution), `Media` (media), `Training` (training), `Other` (other) | HasIcon (BuildingOffice2, RocketLaunch, UserGroup, Heart, Users, Sparkles, BuildingLibrary, Newspaper, AcademicCap, EllipsisHorizontalCircle — all `Heroicon::Outlined*`, verified in `vendor/filament/support/src/Icons/Heroicon.php`); `static fromShowcase(string $value): self` (`public_body` → PublicInstitution, otherwise `from()`) |
| `PartnerTier` (new; display tier, Prompt #1 §5.11) | `Strategic` (strategic), `Supporting` (supporting), `Media` (media) | HasColor (primary, accent, warning); `order(): int` (1…3); `static fromShowcase(string $value): self` (strategic → Strategic, partner/supporter/supporting → Supporting, media → Media) — same API as the Phase 3 contract §2.1 expects |
| `PartnerApplicationStatus` (new) | `Pending` (pending), `Approved` (approved), `Rejected` (rejected) | HasColor (warning, success, gray), HasIcon (Clock, CheckCircle, XCircle); `isFinal(): bool` |
| `PartnershipInterest` (new; "what you would like to contribute", values of the Phase 3 form `for-audiences.json > partners.form.contribution_types`) | `HostVolunteers` (host_volunteers), `PublishOpportunities` (publish_opportunities), `Sponsor` (sponsor), `Expertise` (expertise), `MediaCoverage` (media_coverage), `Other` (other) | HasIcon (HandRaised, Briefcase, Banknotes, LightBulb, Megaphone, EllipsisHorizontalCircle) |
| `OrganizationMemberRole` (new) | `Owner` (owner), `Member` (member) | — |

`App\Filament\Navigation\NavigationGroup` (Core) gets **`Partnerships` (partnerships)** inserted after `Projects`
(order: Program, Community, Activities, Projects, Partnerships, Members, Communication, Recognition, Settings); label in
`lang/*/navigation.php` (`groups.partnerships`: «الشراكات» / «Partenariats» / «Partnerships»).

Every switch over `Role` or `MemberType` in `app/` must stay exhaustive (Larastan reports non-exhaustive `match`).

---

## 3. Tables (Core) — additive migrations only

Never edit a Phase 1 migration. Phase 2 migrations use the reserved range **`2026_11_17_1000xx`** (`database/migrations`) and
**`2026_11_17_1001xx`** (`database/settings`); Phase 3 uses `2026_11_18_*`, so its foreign keys to `organizations` sort after these
tables. New files, in this order, MySQL 8.4 **and** SQLite safe (no JSON column defaults; backfills with `DB::table()`; indexed strings
≤ 255 chars; `->change()` needs no doctrine/dbal on Laravel 13; `->after()` is allowed but nothing may depend on column order). Each
migration has a working `down()` on MySQL (SQLite rollback is best effort; tests use `migrate:fresh`).

### 3.1 `database/migrations/2026_11_17_100000_create_institutions_table.php`
**institutions**: `id`; `uuid` (uuid, unique); `code` (string 20, unique, upper-case); `slug` (string, unique);
`name` (json, translatable); `short_name` (json, null); `city` (json, null); `website` (string 255, null);
`email_domains` (json, null — list of lower-case domains without `@`, unique across institutions, enforced by validation §7.1);
`restrict_email_domains` (bool, false); `registration_open` (bool, true); `teachers_require_approval` (bool, true);
`staff_require_approval` (bool, false); `is_active` (bool, true); `sort_order` (unsigned small int, 0); timestamps;
index `(is_active, sort_order)`.

Then the migration inserts the **primary institution** (query builder, `Str::uuid7()`, timestamps now):
code **`UGHARDAIA`**, slug `universite-de-ghardaia`, name `{"ar":"جامعة غرداية","fr":"Université de Ghardaïa","en":"University of Ghardaïa"}`,
short_name `{"ar":"جامعة غرداية","fr":"Univ. Ghardaïa","en":"Univ. of Ghardaïa"}`, city `{"ar":"غرداية","fr":"Ghardaïa","en":"Ghardaïa"}`,
website null (owner-provided fact, tracked by the Phase 3 manifest `university.website`), sort_order 1, and the five registration
values **copied from the `settings` rows of group `registration`** when they exist (`json_decode(payload)`), else the Phase 1 defaults
(`restrict_email_domains` false, `email_domains` `["univ-ghardaia.dz","univ-ghardaia.edu.dz"]` (ADR-019), `registration_open` true,
`teachers_require_approval` true, `staff_require_approval` false).

### 3.2 `2026_11_17_100001_add_institution_id_to_academic_tables.php`
Add `institution_id` = `foreignId()->nullable()->constrained('institutions')` to:
- `faculties` (`restrictOnDelete`), `departments` (`restrictOnDelete`), `users` (`restrictOnDelete`), `user_profiles` (`restrictOnDelete`),
  `causes` (`restrictOnDelete`; stays nullable for good).
- indexes: `users (institution_id, status)`, `user_profiles (institution_id, member_type)`.

Backfill with the primary institution id (`DB::table('institutions')->where('code', 'UGHARDAIA')->value('id')`):
all rows of faculties and departments; `causes` rows where `sdg_number IS NULL`; **users except national admins** (D17) and their profiles:
```php
$adminIds = DB::table('model_has_roles')
    ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
    ->where('roles.name', 'admin')
    ->where('model_has_roles.model_type', Relation::getMorphAlias(\App\Models\User::class))  // class string, no model instance
    ->pluck('model_has_roles.model_id');
DB::table('users')->whereNotIn('id', $adminIds)->update(['institution_id' => $primaryId]);
DB::table('user_profiles')->whereNotIn('user_id', $adminIds)->update(['institution_id' => $primaryId]);
```
(`Relation::getMorphAlias()` returns the class name when no morph map is set — `Relation.php:607`; Phase 1 defines none.)

### 3.3 `2026_11_17_100002_enforce_institution_constraints.php`
- `faculties.institution_id` and `departments.institution_id` → NOT NULL with exactly
  `$table->foreignId('institution_id')->nullable(false)->change();` (no `constrained()` in the change call, so the FK is untouched).
  MySQL 8.4 allows modifying an FK column's nullability when the type is unchanged and the FK is RESTRICT (not SET NULL); SQLite's
  `compileAlter` rebuilds the table with `foreign_keys` toggled (`vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/SQLiteGrammar.php:324-374`).
  **No fallback**: if it fails, stop and report.
- Drop global uniques `faculties_code_unique`, `faculties_slug_unique`, `departments_code_unique`, `departments_slug_unique`,
  `user_profiles_student_id_unique`, `user_profiles_employee_id_unique`.
- Add `unique(['institution_id', 'code'])` and `unique(['institution_id', 'slug'])` on faculties and departments;
  `unique(['institution_id', 'student_id'])` and `unique(['institution_id', 'employee_id'])` on user_profiles
  (NULL `code`/`student_id`/`employee_id` values may repeat, as before).
- `down()` restores the global uniques and therefore **requires data that is unique platform-wide** (it fails on the demo data, whose
  second institution reuses the codes FST/FSECG); PHPDoc on `down()` says so.

### 3.4 `2026_11_17_100003_add_graduation_columns_to_user_profiles_table.php`
`user_profiles`: `graduation_year` (unsigned small int, null), `graduated_at` (timestamp, null),
`graduated_by` (`foreignId()->nullable()->constrained('users')->nullOnDelete()`); index `(member_type, graduation_year)`.

### 3.5 `2026_11_17_100004_add_institution_id_to_activity_log_table.php`
On `config('activitylog.table_name')`: `institution_id` (`foreignId()->nullable()->constrained('institutions')->nullOnDelete()`);
composite index **`(institution_id, created_at)`** (serves the filtered, date-sorted activity list; also serves `institution_id` alone).
Backfill: entries whose `subject_type` is the morph class of Faculty, Department, User or Cause → the subject's `institution_id` (one
`UPDATE … WHERE subject_id IN (…)` per type with the query builder; shared causes and institution-less users stay null); others stay null.

### 3.6 `2026_11_17_100005_create_organizations_table.php`
**organizations**: `id`; `uuid` (unique); `slug` (unique); `name` (json); `short_name` (json, null); `description` (json, null);
`type` (string 30, index); `tier` (string 20, **null**, index — `PartnerTier`, null = no display tier); `website` (string 255, null);
`email` (string 255, null); `phone` (string 30, null); `city` (string 120, null);
`social_links` (json, null — object keyed by network: `facebook`, `instagram`, `linkedin`, `x`, `youtube`, `tiktok`; values https URLs);
`is_active` (bool, true); `is_public` (bool, false — shown on the public site only when an admin sets it); `sort_order` (unsigned small
int, 0); `partnership_started_at` (date, null); timestamps; soft deletes; index `(is_active, is_public, sort_order)`.

### 3.7 `2026_11_17_100006_create_organization_user_table.php`
**organization_user**: `organization_id` (FK cascadeOnDelete), `user_id` (FK cascadeOnDelete, index), `role` (string 20, default `owner`),
timestamps; primary key `(organization_id, user_id)`.

### 3.8 `2026_11_17_100007_create_partner_applications_table.php`
**partner_applications**: `id`; `uuid` (unique); `status` (string 20, default `pending`); `organization_name` (string 200);
`organization_type` (string 30); `website` (string 255, null); `city` (string 120, null); `contact_name` (string 150);
`contact_name_ar` (string 150, null); `contact_role` (string 120, null); `contact_email` (string 255, index);
`contact_phone` (string 30, null); `interests` (json); `message` (text, null); `locale` (string 5, default `ar`);
`privacy_consent_at` (timestamp); `terms_accepted_at` (timestamp); `consent_version` (string 20);
`reviewed_by` (FK users, null, nullOnDelete); `reviewed_at` (timestamp, null); `decision_note` (text, null);
`organization_id` (FK organizations, null, nullOnDelete); `user_id` (FK users, null, nullOnDelete);
`contact_anonymised_at` (timestamp, null — set by the retention command, §7.3); timestamps; soft deletes;
index `(status, created_at)`. No IP address or user agent is stored (minimal data).

### 3.9 Settings migration (owned by **T4**, the only migration a track writes)
`database/settings/2026_11_17_100100_move_registration_rules_to_institutions.php` (`SettingsMigration`):
`$this->migrator->deleteIfExists()` for `registration.restrict_email_domains`, `registration.allowed_email_domains`,
`registration.teachers_require_approval`, `registration.staff_require_approval` (API: `vendor/spatie/laravel-settings/src/Migrations/SettingsMigrator.php`).
Migrations of `database/migrations` and `database/settings` run sorted by file name together, so §3.1 copies the values before this
deletes them. T4 changes `RegistrationSettings` in the same commit.

---

## 4. Models and the institution layer (Core)

Laravel 13 attribute style (`#[Fillable]`, `#[Hidden]`, `casts()`), PHPDoc `@property` blocks, typed relations
(`@return BelongsTo<Institution, $this>`), HasPublicUuid for every new public model, soft deletes on user content,
`LogsActivity` (dirty only, no empty logs, translatable fields with `useAttributeRawValues`).

### 4.1 Institution layer classes

**`App\Support\Institutions\CurrentInstitution`** — `final`, registered with `$this->app->scoped(CurrentInstitution::class)`;
always reached as `CurrentInstitution::instance()` (static accessor returning `app(self::class)`) or by injection — every other method
is an instance method.
```php
public const string CONTEXT_KEY = 'asr.institution';           // hidden Context: ['mode' => 'unrestricted'|'member'|'national'|'closed', 'id' => ?int]
public const string SESSION_KEY = 'asr.current_institution';   // national admins: institution id (int) or self::ALL
public const string ALL = 'all';

public static function instance(): self;
public function mode(): InstitutionMode;          // App\Support\Institutions\InstitutionMode (plain string-backed enum, no label: Unrestricted, Member, National, Closed)
public function isRestricted(): bool;             // reads are filtered: member, national or closed
public function isNationalView(): bool;           // national admin viewing one institution
public function fencesWrites(): bool;             // member or closed: creating/updating guards apply
public function id(): ?int;                       // institution id in member/national mode; null otherwise
public function get(): ?Institution;              // that institution (loaded without scopes, memoised) or null
public function idForWrites(): ?int;              // default institution_id on create: id() in member/national mode, else null
public function resolveFor(?User $user, ?Session $session = null): void;   // used by the middleware
public function restrictTo(?int $institutionId): void;   // member mode; null = closed
public function viewAs(int $institutionId): void;        // national mode
public function unrestricted(): void;
public function forget(): void;                   // clears memo + Context key (back to "unresolved")
public function runFor(Institution|int $institution, Closure $callback): mixed;   // temporary member mode, restored in finally
public function runUnrestricted(Closure $callback): mixed;                       // temporary unrestricted, restored in finally
public function canSwitch(?User $user): bool;     // $user?->canAccessAllInstitutions()
```
Resolution order of the state: (1) the innermost `runFor`/`runUnrestricted`; (2) the memoised state; (3) the hidden Context
key (queued jobs); (4) **lazy**: when `Auth::guard()->hasUser()` (`Illuminate\Contracts\Auth\Guard::hasUser()`, no query) derive
from that user (and the request's session when it has one) and memoise; (5) otherwise unrestricted (guests, console, jobs without
context) — not memoised.
`resolveFor()` rules: guest → `forget()`; `canAccessAllInstitutions()` → session value missing/`all` → unrestricted, an existing
institution id → `viewAs()` it (looked up with `Institution::withoutGlobalScopes()`), unknown id → unrestricted and the session key is
removed; anyone else → `restrictTo($user->institution_id)` (null → closed). Every state change writes
`Context::addHidden(self::CONTEXT_KEY, …)`. A re-entrancy guard makes the state "unrestricted" while a resolution is running
(the lookups above must never recurse into the scope).
Listeners (registered by `InstitutionServiceProvider`): `Illuminate\Auth\Events\Login`, `Logout`,
`STS\FilamentImpersonate\Events\EnterImpersonation`, `LeaveImpersonation` → `forget()`.
Queued jobs restore models with `newQueryForRestoration()` (no global scopes, `Model.php:1978`), relations are reloaded with scopes.

**`App\Models\Scopes\InstitutionScope`** implements `Illuminate\Database\Eloquent\Scope`;
`__construct(public readonly string $column = 'institution_id', public readonly bool $includesShared = false)`.
`apply()`: unrestricted → nothing; member or national with id → `where(qualified column, id)` (or `where(col = id OR col IS NULL)` when
`includesShared`); closed → `whereRaw('0 = 1')` (or `whereNull(col)` when `includesShared`). Always uses
`$model->qualifyColumn($this->column)` (joins in `MemberStatistics`).

**`App\Models\Concerns\BelongsToInstitution`** (trait):
- `bootBelongsToInstitution()`: `static::addGlobalScope(new InstitutionScope(includesShared: static::institutionScopeIncludesShared()))`;
  `creating`: when `institution_id` is null, set `CurrentInstitution::instance()->idForWrites()`; when `fencesWrites()` and
  `institution_id` is set and differs from `id()` (or the mode is closed and it is set), throw `Illuminate\Auth\Access\AuthorizationException`;
  `updating`: when `institution_id` is dirty and `fencesWrites()`, throw `AuthorizationException` (national view and unrestricted code may
  move records).
- Code that must create an institution-less row while a national admin is switched (partner users, national admins) runs inside
  `runUnrestricted()` (named call sites: `ApprovePartnerApplication`, the Users create page when the primary role is `admin`, the
  `UserFactory::partner()`/admin states, the demo seeders).
- `public static function institutionScopeIncludesShared(): bool` (default false; `Cause` returns true).
- `public function institution(): BelongsTo` → `belongsTo(Institution::class)->withoutGlobalScope(InstitutionScope::class)`
  (showing one's own institution name is never a leak).
- `public static function withoutInstitutionScope(): Builder` → `static::query()->withoutGlobalScope(InstitutionScope::class)`.
- `#[Scope] protected function forInstitution(Builder $query, Institution|int $institution): void`.
- `public function belongsToInstitution(Institution|int|null $institution): bool`.
- Models list `BelongsToInstitution` **before** `HasSlug` in their `use` statement so `institution_id` is set before the slug's
  uniqueness check (`creating` listeners run in boot order).

**User look-ups that bypass the scope (D19)** — all in Core:
- Auth provider: `InstitutionServiceProvider::boot()` registers
  `Auth::provider('asr-eloquent', fn (Application $app, array $config): EloquentUserProvider => (new EloquentUserProvider($app['hash'], $config['model']))->withQuery(fn (Builder $query) => $query->withoutGlobalScope(InstitutionScope::class)))`
  (`withQuery()` — `EloquentUserProvider.php:273`, applied by `newModelQuery()` to `retrieveById`, `retrieveByToken` and
  `retrieveByCredentials`); `config/auth.php` `providers.users.driver` = `'asr-eloquent'`.
- `App\Models\Export extends Filament\Actions\Exports\Models\Export`, overriding `user(): BelongsTo` →
  `belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class)`; bound with `$this->app->bind(BaseExport::class, Export::class)` in
  `InstitutionServiceProvider::register()` (Filament resolves `app(Export::class)`, `vendor/filament/actions/src/Concerns/CanExportRecords.php:269`;
  binding documented in `vendor/filament/actions/docs/12-export.md`).
- `App\Models\Activity extends Spatie\Activitylog\Models\Activity` (below) overrides `causer(): MorphTo` →
  `morphTo()->withoutGlobalScope(InstitutionScope::class)` (MorphTo buffers the call and replays it on each eager query,
  `Relations/MorphTo.php:435`).
- `User::approver()`, `UserProfile::graduatedBy()`, `PartnerApplication::reviewer()`/`user()`, `Organization::members()`/`owners()` are
  declared with `->withoutGlobalScope(InstitutionScope::class)`.

**`App\Models\Activity`** (Core): extends the Spatie model; `config/activitylog.php` `activity_model` → `App\Models\Activity::class`;
Core replaces every `Spatie\Activitylog\Models\Activity` reference in `app/` and `tests/` (stage-1 compatibility edit; the Activity
resource, exporter, relation manager, policy registration, presenter, account actions and their tests) — global scopes are per class, so
the base class must not be queried directly (a Core architecture test greps `app/` for it). `booted()`: `addGlobalScope(new InstitutionScope())`
and a `creating` listener setting `institution_id` by the D10 rule:
1. subject uses `BelongsToInstitution` → the subject's `institution_id` (null for shared causes and institution-less users);
2. subject is an `Institution` → its id;
3. any other subject type (Organization, PartnerApplication, spatie Role, …) → null;
4. no subject: log `SettingsServiceProvider::ACTIVITY_LOG` → null; otherwise `CurrentInstitution::instance()->fencesWrites()` and
   member mode → `id()`; else null.
It keeps the existing Phase 1 `Activity::creating` listener of `AdministrationServiceProvider` (impersonation attribution) working: that
listener registers on the configured model class.

**`App\Support\Institutions\ScopedRules`** (static helpers for validation; `exists`/`unique` rules are DB rules, never scoped):
`exists(string $table, int $institutionId, string $column = 'id'): Exists` and `unique(string $table, int $institutionId, string $column): Unique`
(`Rule::exists(...)->where('institution_id', $id)`), plus `existsSharedOr(string $table, int $institutionId): Exists`
(`where(fn ($q) => $q->whereNull('institution_id')->orWhere('institution_id', $id))`, for causes).

**`App\Http\Middleware\ResolveCurrentInstitution`**: `$current->resolveFor($request->user(), $request->hasSession() ? $request->session() : null)`.

**`App\Http\Middleware\ServePublicPagesPlatformWide`** (alias **`institution.public`**, D20): `return CurrentInstitution::instance()->runUnrestricted(fn () => $next($request));`
(Inertia responses are converted inside the route pipeline, so shared props and page props resolve unrestricted). Applied by Core to every
public route: `home`, the legal pages, `partners.apply.*`, `partners.withdraw.*`.

**`App\Providers\InstitutionServiceProvider`** (registered in `bootstrap/providers.php` right after `AppServiceProvider`): scoped
binding; Export binding; the `asr-eloquent` provider; the listeners above.

**`App\Policies\Concerns\ChecksInstitution`** (trait for policies):
`protected function sameInstitution(User $user, Model $model): bool` = `$user->canAccessAllInstitutions() || ($user->institution_id !== null && $model->institution_id === $user->institution_id)`;
`protected function canManageShared(User $user, Model $model): bool` = `$model->institution_id === null ? $user->canAccessAllInstitutions() : $this->sameInstitution($user, $model)`.

### 4.2 New models
- **`Institution`**: HasFactory, HasPublicUuid, HasSlug (from French name, else code; max 120; not regenerated on update; resolve the
  `resolveRouteBindingQuery` collision like `Faculty`), HasTranslations (`name`, `short_name`, `city`), InteractsWithMedia, LogsActivity.
  Global scope `new InstitutionScope(column: 'id')` added in `booted()` (an institution admin's queries only ever see their own row;
  closed users see none). Lists that must show every institution (switcher, `InstitutionsOverview`, registration props, uniqueness rules)
  query `Institution::withoutGlobalScopes()` deliberately. Constants `PRIMARY_CODE = 'UGHARDAIA'`, `LOGO_COLLECTION = 'logo'`.
  Fillable: code, slug, name, short_name, city, website, email_domains, restrict_email_domains, registration_open,
  teachers_require_approval, staff_require_approval, is_active, sort_order. Casts: `email_domains` array, booleans, sort_order int.
  Relations: `faculties()`, `departments()`, `users()`, `profiles()` (HasMany). Scopes `active()`, `ordered()`,
  `acceptingRegistrations()` (active + registration_open).
  Methods: `static primary(): self` and `static primaryId(): int` (by code, `withoutGlobalScopes()`; the id is memoised in a static,
  cleared by `static flushPrimaryCache(): void`, which the model's `saved`/`deleted` events and `tests/TestCase::setUp()` call),
  `isPrimary()`, `allowsEmail(string $email): bool` (logic of today's `RegistrationSettings::allowsEmail`, subdomains refused),
  `acceptsRegistrations(): bool`, `requiresApprovalFor(MemberType $type): bool` (Teacher → teachers flag, Staff → staff flag, others false),
  `hasDependents(): bool` (faculties or users exist, unscoped), `logoUrl(string $conversion = 'thumb'): ?string` (null until a logo exists),
  `static ownerOfDomain(string $domain): ?self` (unscoped, case-insensitive).
  Media `logo`: singleFile, original on `local` (private), conversions on `public`: `thumb` (Fit::Contain 160×160 webp), `card`
  (Fit::Contain 480×480 webp), `nonQueued`, mimes jpeg/png/webp (no SVG). Activity: all fillable fields.
- **`Organization`**: HasFactory, HasPublicUuid, HasSlug (fr → en → ar name; `preventOverwrite`; not regenerated), HasTranslations
  (`name`, `short_name`, `description`), InteractsWithMedia, LogsActivity, SoftDeletes. Not institution-scoped (D11). Fillable: name,
  short_name, description, type, tier, website, email, phone, city, social_links, is_active, is_public, sort_order, partnership_started_at.
  Casts: type → OrganizationType, tier → PartnerTier (nullable), `social_links` array, booleans, `partnership_started_at` date.
  Relations: `members(): BelongsToMany<User>` (`organization_user`, `withPivot('role')`, `withTimestamps()`, `withoutGlobalScope(InstitutionScope::class)`
  — partner users have no institution), `owners()` (members where pivot role owner), `application(): HasOne<PartnerApplication>`.
  Scopes `active()`, `public()` (active + is_public), `ordered()` (sort_order, id).
  **`hasMember(User $user): bool` = `$user->organizations()->whereKey($this->getKey())->exists()`** (Organization is unscoped, so this
  works for a closed-mode partner). `logoUrl()`. Media `logo` same rules as Institution.
- **`PartnerApplication`**: HasFactory, HasPublicUuid, SoftDeletes, LogsActivity (status, decision_note, reviewed_by, organization_id,
  user_id — never contact data), `Notifiable` + implements `HasLocalePreference` (`routeNotificationForMail()` → `contact_email`,
  `preferredLocale()` → `locale`). Fillable: organization_name, organization_type, website, city, contact_name, contact_name_ar,
  contact_role, contact_email, contact_phone, interests, message, locale, privacy_consent_at, terms_accepted_at, consent_version.
  Status/review/link/anonymisation columns are set with `forceFill()` by the actions only. Casts: status → PartnerApplicationStatus,
  organization_type → OrganizationType, `interests` → `AsEnumCollection::of(PartnershipInterest::class)`, timestamps. Relations
  `reviewer()`, `organization()`, `user()`. Scopes `pending()`. `isPending(): bool`; `withdrawalUrl(): string`
  (`URL::temporarySignedRoute('partners.withdraw.show', now()->addDays(config('asr.partners.withdraw_link_days')), ['application' => $this->uuid])`).

### 4.3 Changed models
- **`Faculty`**, **`Department`**: `use BelongsToInstitution` (before HasSlug); add `institution_id` to `#[Fillable]` and to the logged
  attributes; slug options `->extraScope(fn ($query) => $query->where('institution_id', $this->institution_id))`
  (`vendor/spatie/laravel-sluggable/src/Actions/GenerateSlugAction.php:250-298` runs without global scopes, then applies the extra scope).
  `Department::saving`: `institution_id` = its faculty's (`Faculty::withoutInstitutionScope()->whereKey($this->faculty_id)->value('institution_id')`).
  `Faculty::updating`: an `institution_id` change is refused when the faculty has departments or members
  (`ValidationException::withMessages(['institution_id' => __('asr.access.institution_locked')])`).
- **`Cause`**: `use BelongsToInstitution`, `institutionScopeIncludesShared()` true; `isShared(): bool`; fillable + `institution_id`.
- **`UserProfile`**: `use BelongsToInstitution`; `saving`: `institution_id` = its user's (unscoped lookup); fillable + `graduation_year`,
  `graduated_at`, `graduated_by`; casts `graduated_at` datetime, `graduation_year` int; `graduatedBy(): BelongsTo<User>` (unscoped);
  `#[Scope] alumni()`; `isAlumni(): bool`.
- **`User`**: `use BelongsToInstitution`; fillable + `institution_id`; logged attributes + `institution_id`; `approver()` unscoped (D19);
  `updated`: when `institution_id` changed (D7) → in one transaction, update the profile's `institution_id`, set its `faculty_id` and
  `department_id` to null, detach causes whose `institution_id` is neither null nor the new institution (all unscoped), and log one activity
  entry `institution_changed` (properties `from`, `to`). New relation `organizations(): BelongsToMany<Organization>` (`withPivot('role')`,
  `withTimestamps()`). New helpers:
  `isInstitutionAdmin()`, `isPartner()`, `isAdministrator()` (admin or institution_admin), `isAlumni()` (profile member type; eager-load
  `profile`), `canAccessAllInstitutions()` (`isAdmin() && checkPermissionTo('Access:AllInstitutions')`, D3),
  **`primaryOrganization(): ?Organization`** (first active, non-trashed organisation; a method, not a relation — eager-load `organizations`
  when listing), `hasActiveOrganization(): bool`,
  `canManageAccountOf(User $member): bool` = national → true; `$member` national → false; otherwise the actor has an institution, `$member`
  has the same one, and (`$member` is not an administrator, or `$member` is the actor). (Partners and other institution-less members are
  therefore managed by national admins only.)
  `canAccessPanel()` arms: `admin` ⇐ `isAdmin()` or (`isInstitutionAdmin()` and `institution_id !== null`) or (media cell with
  `Access:AdminPanel`); `teacher`, `student` unchanged; **`partner` ⇐ `isPartner() && hasActiveOrganization()`**; default false.
  `canBeImpersonated()` → `! $this->isAdministrator() && $this->isActive()`. `needsOnboarding()` unchanged (teacher/student only).
  Invitation helpers (D12): `invitationHash(): string` = `hash_hmac('sha256', $this->getKey().'|'.Str::lower($this->email).'|'.$this->getAuthPassword(), (string) config('app.key'))`
  (amended by the review fixes, see `docs/decisions.md` "Phase 2 review fixes": an e-mail correction also invalidates outstanding links);
  `rotateUnusablePassword(): void` (`forceFill(['password' => Str::password(32)])->save()`; the `hashed` cast hashes it).

### 4.4 Factories (Core) — `database/factories`
Default `institution_id` of scoped factories = `fn (): int => Institution::primaryId()` (the migration-created row exists in every test DB).
- `InstitutionFactory`: unique code/slug/e-mail domain, translated names, `inactive()`, `closedToRegistrations()`, `restrictedTo(array $domains)`, `withApproval(bool $teachers = true, bool $staff = true)`.
- `FacultyFactory`/`DepartmentFactory`/`CauseFactory`: `forInstitution(Institution $institution)`; `DepartmentFactory` takes the faculty's institution;
  `CauseFactory` default shared (null).
- `UserFactory`: `forInstitution(Institution $institution)`, `national()` (`institution_id` null, used by the admin arm of `createUser()`),
  `institutionAdmin(array $profile = [])` (role institution_admin, staff profile), `partner(?Organization $organization = null)` (role partner,
  `institution_id` null, no profile, attached as owner after creating; creates an active organisation when none is given),
  `alumni(?int $graduationYear = null)` (student role, alumni profile, level M2, graduation fields). Institution-less states create inside
  `runUnrestricted()`.
- `UserProfileFactory`: `alumni(?int $graduationYear = null)`.
- `OrganizationFactory`: `public()`, `inactive()`, `tier(PartnerTier $tier)`, `withOwner(?User $user = null)`.
- `PartnerApplicationFactory` (pending by default, consent fields filled, `example.com` e-mails): `approved(?Organization $organization = null, ?User $user = null)`, `rejected(string $reason = '…')`.

### 4.5 Seeders and data (Core)
**Essential** (every environment, idempotent, activity log off while seeding, `CurrentInstitution::instance()->runUnrestricted()`):
`RolesAndPermissionsSeeder` (unchanged code, new config), **`InstitutionSeeder`** (ensures the primary institution exists and fills blank
name/short_name/city only — never overwrites registration fields or admin edits), `FacultySeeder` (faculties matched by
`(institution_id, code)` of the primary institution, departments by `(institution_id, code)`), `CauseSeeder` (SDGs shared, local causes →
primary institution). Order in `DatabaseSeeder`: Roles, Institution, Faculty, Cause.

**Demo** — `DemoUserSeeder::ENVIRONMENTS` becomes **`['local', 'testing', 'demo']`** (owner decision: demo content in local/demo; `testing`
for the test suite; the same value the Phase 3 contract expects); every demo seeder checks that constant; deterministic Faker seed:
- `DemoUserSeeder` changes: `admin@…` is created **without institution** (D17); additions: named accounts `institution.admin@univ-ghardaia.dz`
  (institution_admin, primary institution) and `alumni@univ-ghardaia.dz` (alumni, M2, graduation_year 2025); composition `alumni` 30
  (graduation years 2023–2025, levels L3/M2).
- `DemoInstitutionSeeder` (new): second institution code `DEMO`, names «جامعة تجريبية (بيانات تجريبية)» / «Université de démonstration» /
  «Demo University», e-mail domain `demo-university.test`, faculties **FST** and **FSECG** (same codes as Ghardaïa, proving per-institution
  uniqueness) with 2 departments each, `admin@demo-university.test` (institution_admin), `teacher@demo-university.test`, 20 students.
  Skips when code `DEMO` exists.
- `DemoPartnerSeeder` (new): **loads `database/data/showcase/partners.json`** (Core copies `scratchpad/phase2/content/partners.json`
  byte-for-byte to that path — the same path and bytes the Phase 3 contract §12 uses, so Phase 3's copy is a no-op) and creates one
  organisation per item: `name`, `short_name`, `description` from the item, `type` = `OrganizationType::fromShowcase()`, `tier` =
  `PartnerTier::fromShowcase()`, `partnership_started_at` = today − `since_days_ago`, no website/e-mail/phone/logo (the dataset has none),
  **`is_public` false** (the public site shows demo partners only through Phase 3's badged showcase, never as live data). `partner@example.com`
  (owner of the first organisation, password `password`); 5 applications with clearly fictional contacts (`@example.com`, names from Faker
  `ar_DZ`/`fr_FR`, organisation names carrying «(تجريبي)» / «(démo)» / «(demo)»): 3 pending, 1 approved linked to the second organisation,
  1 rejected with a reason. Skips when `partner@example.com` exists.
- `DatabaseSeeder` calls the three demo seeders in that order inside the existing environment check.

---

## 5. Roles, permissions, policies, panels, routes (Core)

### 5.1 `config/asr-permissions.php` (single source of truth; ADR-006 unchanged)
Groups in this order (new names in bold):
- users: Phase 1 list + **`Graduate:User`**
- **institutions**: `ViewAny:Institution`, `View:Institution`, `Create:Institution`, `Update:Institution`, `Delete:Institution`, `Access:AllInstitutions`
- faculties, departments, causes: unchanged
- **organizations**: `ViewAny:Organization`, `View:Organization`, `Create:Organization`, `Update:Organization`, `Delete:Organization`,
  `Restore:Organization`, `ForceDelete:Organization`, `DeleteAny:Organization`
- **partner_applications**: `ViewAny:PartnerApplication`, `View:PartnerApplication`, `Update:PartnerApplication`, `Delete:PartnerApplication`,
  `Restore:PartnerApplication`, `ForceDelete:PartnerApplication`, `Approve:PartnerApplication` (approve **and** reject)
- roles, activity, settings, panels: unchanged

Role map:
| Role | Permissions |
|---|---|
| `admin` | every permission (seeder syncs `Permission::all()`), so it holds `Access:AllInstitutions` |
| `institution_admin` | users: ViewAny, View, Create, Update, Delete, Restore, DeleteAny, RestoreAny, Approve, Impersonate, Graduate (not ForceDelete/ForceDeleteAny); institutions: ViewAny, View, Update; faculties, departments, causes: all six; organizations: ViewAny, View; activity: ViewAny, View. **No** settings, roles or partner-application permission. |
| `teacher`, `student` | none |
| `partner` | `View:Organization`, `Update:Organization` (own organisation only, by policy) |
| `media_cell` | `Access:AdminPanel` |

`config/filament-shield.php` (Core) must keep `FilamentShield::getEntitiesPermissions()` equal to the config (test in
`tests/Feature/Integration/CrossModuleConsistencyTest.php`, line ~29). Shield derives resource permissions from **discovered resource
classes**, so Core creates the three resource stubs of §10.2 in stage 1 (the equality test is green from stage 1 on):
- `resources.manage` add: `…\Institutions\InstitutionResource` ⇒ `['viewAny','view','create','update','delete']`;
  `…\Organizations\OrganizationResource` ⇒ `['viewAny','view','create','update','delete','restore','forceDelete','deleteAny']`;
  `…\PartnerApplications\PartnerApplicationResource` ⇒ `['viewAny','view','update','delete','restore','forceDelete']`
  (namespace `App\Filament\Admin\Resources\<Plural>\<Model>Resource`).
- `custom_permissions` add `Graduate:User`, `Approve:PartnerApplication`, `Access:AllInstitutions`.
- `pages.exclude` add `App\Filament\Partner\Pages\Dashboard`, `App\Filament\Partner\Pages\OrganizationProfile`.
- `widgets.exclude` add `App\Filament\Admin\Widgets\InstitutionsOverview`, `App\Filament\Admin\Widgets\PendingPartnerApplications`,
  `App\Filament\Partner\Widgets\PartnerWelcome`, `App\Filament\Partner\Widgets\OrganizationCompleteness`, `App\Filament\Student\Widgets\AlumniCard`.
  Tracks must use exactly these class names for pages/widgets (any other page or widget breaks the equality test: report instead).

`app/Console/Commands/PermissionsMatrixCommand.php` (Core): GROUP_TITLES `institutions` "Institutions", `organizations` "Partner
organisations", `partner_applications` "Partner applications"; ACTIONS `Graduate` ⇒ "Graduate {subject} (alumni status)";
SUBJECTS `AllInstitutions` ⇒ "every institution (national scope)"; roles table: `institution_admin` and `partner` are primary,
landing on `/admin` and `/partner`; PANEL_RULES and BUSINESS_RULES updated with §5.2 and §5.3; then run
`php artisan asr:permissions-matrix` (Core commits the regenerated `docs/permissions.md`).

`lang/*/asr.php` (Core): `permission_labels` for every new permission, `roles.institution_admin`/`roles.partner` texts if that group lists
roles, access messages `access.no_institution`, `access.organization_inactive`, `access.institution_locked`, `access.invitation_invalid`.

### 5.2 Policies (`app/Policies`, registered in `AppServiceProvider::configureAuthorization()`; pattern `checkPermissionTo(...) && rule`)
| Policy | Rules added |
|---|---|
| `UserPolicy` | every record method (`view`, `update`, `delete`, `restore`, `forceDelete`, `approve`, `impersonate`) adds `$user->canManageAccountOf($model)`; new `graduate(User, User)`: `Graduate:User` && manage && profile member type Student && not trashed; new `revertGraduation(User, User)`: `Graduate:User` && manage && alumni (load profile with `loadMissing`) |
| `UserProfilePolicy` | view/update by others also need `sameInstitution` |
| `FacultyPolicy`, `DepartmentPolicy` | `view`/`update`/`delete` add `sameInstitution` |
| `CausePolicy` | `view`: shared or same institution; `update`/`delete`: `canManageShared` (shared causes are national-only) |
| `ActivityPolicy` (registered for `App\Models\Activity`) | `view` adds `canAccessAllInstitutions() \|\| ($activity->institution_id !== null && $activity->institution_id === $user->institution_id)` |
| `InstitutionPolicy` (new) | viewAny/view/create/update/delete with the institution permissions; `view`/`update` add `sameInstitution` on the institution's own id; `create`/`delete` additionally need `canAccessAllInstitutions()`; `delete` refuses the primary institution and `hasDependents()`; no restore (not soft-deleted) |
| `OrganizationPolicy` (new) | `view`/`update`: permission && (`! $user->isPartner()` \|\| `$organization->hasMember($user)`); create/delete/restore/forceDelete/deleteAny: permission only (partners never hold them) |
| `PartnerApplicationPolicy` (new) | viewAny/view/delete/restore/forceDelete: permission; `create`: false (public form, §7.5); `update`: permission && pending; new `approve(User, PartnerApplication)` and `reject(...)`: `Approve:PartnerApplication` && pending && not trashed |
| `RolePolicy` | unchanged; system roles now include institution_admin and partner (via `Role::tryFrom`) |

### 5.3 Business rules (also listed in `docs/permissions.md`)
- Institution admins only act on records of their institution; national admins on all (or, while switched, see one institution and may
  still move records and write platform-level data).
- National admins have no institution and are invisible to institution admins.
- Nobody but a national admin edits a national admin; institution admins cannot edit, delete, restore or impersonate other administrators
  of their institution (only themselves where the record method allows it); only national admins assign the roles `admin` and
  `institution_admin`, and the auxiliary role `media_cell`; the role `partner` is only given by the partner approval.
- Only the `admin` role is national: `Access:AllInstitutions` has no effect on any other role.
- Institution e-mail domains, `restrict_email_domains`, `code`, `is_active` and `sort_order` are edited by national admins only; a domain
  belongs to at most one institution.
- Shared causes are edited by national admins only.
- The primary institution and institutions with faculties or members cannot be deleted; a faculty with departments or members cannot change
  institution.
- Only pending partner applications can be edited, approved, rejected or withdrawn; rejection needs a reason.
- Only students (member type student) can be graduated; only alumni can be reverted.
- Every bulk action on an institution-scoped resource authorises each record (`authorizeIndividualRecords()`), except exports (query-scoped).

### 5.4 Panels, middleware, routes
- `ConfiguresAsrPanel` (Core): `authMiddleware` becomes `[EnsureUserCanAccessPanel, Authenticate, ResolveCurrentInstitution, ...$authMiddleware]`
  (persistent, so Livewire updates re-resolve); nothing else changes.
- `bootstrap/app.php` (Core): web group `append: [SetLocale::class, ResolveCurrentInstitution::class, HandleInertiaRequests::class, AddLinkHeadersForPreloadedAssets::class]`
  (keep whatever else is there); middleware aliases `'institution' => ResolveCurrentInstitution::class` (future API routes, placed **after**
  `auth:sanctum`) and `'institution.public' => ServePublicPagesPlatformWide::class` (D20).
- `EnsureTwoFactorIsConfigured` (Core): applies to `isAdministrator()` (admin and institution_admin).
- **Partner panel** (Core): `App\Providers\Filament\PartnerPanelProvider` (registered after `TeacherPanelProvider`):
  `configureAsrPanel($panel, 'partner')` (no extra auth middleware; no onboarding; 2FA optional) → `->pages([App\Filament\Partner\Pages\Dashboard::class])`
  → `->sidebarCollapsibleOnDesktop()` → `applyAsrBranding()` (same shared theme). Discovery picks up `App\Filament\Partner\{Resources,Pages,Widgets}`.
  A partner whose organisation is inactive or deleted fails `canAccessPanel()`; `EnsureUserCanAccessPanel` answers 403 (own-panel loop guard, ADR-024).
- **Admin panel** (Core): `->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn (): View => view('filament.admin.hooks.institution-switcher'))`
  (`vendor/filament/filament/src/Panel/Concerns/HasRenderHooks.php`); the view renders nothing for users without `Access:AllInstitutions`.
- Rate limiters (Core, `AppServiceProvider`): `RateLimiter::for('partner-application', fn (Request $r) => Limit::perHour(config('asr.partners.request_limit_per_hour'))->by('partner-application|'.$r->ip()))`
  (loose abuse limit on every request); the per-success limits (D16) are counted by T5's controller with `RateLimiter::tooManyAttempts()`/`hit()`
  on keys `partner-application-ip|<hmac-sha256(ip, app.key)>` (decay 3600 s; amended by the review fixes: the cache never holds the IP in
  clear) and `partner-application-email|<sha256(lower-cased e-mail)>` (decay 86400 s).
- Routes added to `routes/web.php` by Core (controllers stubbed by Core, implemented by the named track); every public route also gets
  `institution.public`, and Core adds it to the existing `home` and legal routes:

| Method | URI | Name | Controller | Middleware | Track |
|---|---|---|---|---|---|
| GET | `/partners/apply` | `partners.apply.create` | `PartnerApplicationController@create` | web, `institution.public` | T5 |
| POST | `/partners/apply` | `partners.apply.store` | `PartnerApplicationController@store` | web, `institution.public`, `throttle:partner-application` | T5 |
| GET | `/partners/applications/{application}/withdraw` | `partners.withdraw.show` | `WithdrawPartnerApplicationController@show` (`{application}` bound by uuid, `withTrashed` off) | web, `institution.public`, `signed`, `throttle:6,1` | T5 |
| POST | `/partners/applications/{application}/withdraw` | `partners.withdraw.store` | `WithdrawPartnerApplicationController@store` | web, `institution.public`, `signed`, `throttle:6,1` | T5 |
| GET | `/invitation/{user}` | `invitation.accept` | `AcceptInvitationController` (invokable; `{user}` bound by uuid; query `h`) | web, `signed`, `guest`, `throttle:6,1` | T3 |
| POST | `/institution/switch` | `institution.switch` | `SwitchInstitutionController` (invokable) | web, `auth` | T1 |

  The withdrawal form posts to the **same signed URL** (query string included), so `signed` validates the POST too.
- `resources/js/lib/routes.ts` (Core) gets `partnerApply: '/partners/apply'`. `resources/js/types/index.d.ts` (Core, stage 1) widens
  `AuthUser.role` to `'admin' | 'institution_admin' | 'teacher' | 'student' | 'partner' | null`.
- The privacy route closure (Core, `routes/web.php`) adds props `partnerRejectedRetentionDays`, `partnerPendingRetentionDays`,
  `partnerApprovedContactRetentionDays` (from `config/asr.php`).

---

## 6. Settings and config

- `RegistrationSettings` (T4, D8): only `registration_open` remains (platform-wide kill switch; `defaults()` updated; `allowsEmail()` removed —
  callers use `Institution::allowsEmail()`); `ManageRegistrationSettings` shows only that toggle plus a hint linking to the institutions resource.
- `FeatureSettings::enabled('partners')` gates the public partner form (closed state when off). No new settings class.
- `config/asr.php` (Core) adds under `partners`: `invitation_expires_days` (env `ASR_PARTNER_INVITATION_DAYS`, 7),
  `withdraw_link_days` (30), `rejected_retention_days` (env `ASR_PARTNER_REJECTED_RETENTION_DAYS`, 180),
  `pending_retention_days` (365), `approved_contact_retention_days` (180), `store_limit_per_hour` (3), `store_limit_per_day_per_email` (3),
  `request_limit_per_hour` (20), `logo_max_kb` (2048); `institutions.logo_max_kb` (2048); `alumni.earliest_graduation_year` (1970);
  and bumps **`privacy.consent_version`** from `2026-11` to **`2026-11.2`** (D22: the notice gains two sections; members re-accept through
  the Phase 1 consent flow). Core fixes the Phase 1 tests that hard-code the old value.
- `config/auth.php` (Core): `providers.users.driver` = `asr-eloquent` (§4.1).
- `config/activitylog.php` (Core): `activity_model` = `App\Models\Activity::class`.

---

## 7. Feature specifications per track

### 7.1 T1 — Institutions (admin)
- `App\Filament\Admin\Resources\Institutions\InstitutionResource` (replaces Core's stub; group `NavigationGroup::Members`, sort before
  faculties; pages List, Create, View, Edit; `Schemas/InstitutionForm`, `Schemas/InstitutionInfolist`, `Tables/InstitutionsTable`; global
  search on code + translated name).
  Form: translatable `name` (ar required) / `short_name` / `city` (side-by-side like the settings pages or the Translate component, as Phase 1
  resources do), `website` (url, http/https), `registration_open`, `teachers_require_approval`, `staff_require_approval`, `logo`
  (`SpatieMediaLibraryFileUpload`, collection `logo`, jpeg/png/webp ≤ `asr.institutions.logo_max_kb`); **national admins only** (read-only
  for institution admins, enforced server-side by dropping the keys in `mutateFormDataBeforeSave` when the actor is not national):
  `code` (upper-case, unique), `email_domains` (tags input of bare domains, lower-cased, no `@`, no wildcard, each **unique across
  institutions** — closure rule over `Institution::withoutGlobalScopes()->whereKeyNot($record?->id)` comparing lower-cased domains),
  `restrict_email_domains`, `is_active`, `sort_order`. Institution admins reach only their own record (scope + policy).
  Table: logo/initials, name, code, members count, faculties count, active, registration open — `->modifyQueryUsing(fn ($q) => $q->with('media')->withCount(['users', 'faculties']))`.
  Delete action follows the policy.
- Institution switcher: `resources/views/filament/admin/hooks/institution-switcher.blade.php` (replaces Core's stub): for national admins a
  compact form (select "All institutions" + active institutions from `Institution::withoutGlobalScopes()->active()->ordered()`, current
  value highlighted, label in the member's language, RTL-safe) posting to `institution.switch`. `SwitchInstitutionController` +
  `App\Http\Requests\Institutions\SwitchInstitutionRequest` (`authorize`: `canAccessAllInstitutions()`; rule `institution` = `all` or uuid of
  an existing institution, unscoped); stores the id or `all` in `CurrentInstitution::SESSION_KEY`, calls `forget()`, redirects back only to
  a same-origin admin URL (else `/admin`), with a Filament notification. Non-national users get 403.
- `App\Filament\Admin\Widgets\InstitutionsOverview` (replaces Core's stub): table/stat widget per institution (active members by member
  type, faculties, pending approvals) built from **one grouped query per metric** (`GROUP BY institution_id`, unscoped, no N+1);
  `canView()` = mode unrestricted && `ViewAny:Institution`.
- `lang/*/institutions.php`; tests `tests/Feature/Institutions/**`.

### 7.2 T2 — Admin scoping of the Phase 1 admin modules
Make every existing admin resource, widget, export and support class institution-aware:
- Users (`Resources/Users/**`): institution column + filter (visible only when the mode is unrestricted); form `institution_id` select
  (national only; required unless the primary role is `admin`; when the primary role is `admin` the create runs in `runUnrestricted()` and
  the institution stays null; institution admins create users in their own institution via the creating hook); faculty and department
  selects depend on the chosen institution (relationship selects already validate options — `vendor/filament/forms/src/Components/Select.php:1776`);
  `unique(..., modifyRuleUsing: fn (Unique $rule) => $rule->where('institution_id', …))` for `student_id`/`employee_id`; primary-role options:
  national → admin, institution_admin, teacher, student; institution admin → teacher, student; `partner` never; the **media-cell toggle is
  national-only** (hidden for institution admins; `AccountAccess` keeps the current value when the actor is not national);
  member-type options `MemberType::registrable()` (an alumni record shows its type read-only); **partner records**: institution and role
  fields hidden (role shown read-only), no institution requirement, saving keeps role `partner` and null institution;
  `AccountAccess`/`AccountStatusWorkflow` enforce `canManageAccountOf` and the role rules server-side; impersonation visible only when the
  policy allows; **`RestoreBulkAction::make()->authorizeIndividualRecords('restore')`** (today unauthorised per record, `UsersTable.php:74`)
  and every other bulk action with a per-record check; graduation year column (toggleable, hidden by default) and a graduation-year filter;
  keep the graduate actions Core wired in (§10.2).
- Faculties/Departments/Causes: institution select for national admins (required for faculties; departments follow their faculty; causes:
  empty = shared, national only); faculty institution select disabled on edit when the faculty has departments or members (the model refuses
  it anyway, §4.3); per-institution `unique` on code/slug; Cause table shows "Shared" vs institution; bulk deletes keep
  `authorizeIndividualRecords('delete')`.
- Activities: rely on the `App\Models\Activity` global scope; the causer column/entry uses the unscoped `causer` relation; `ActivityPresenter`
  must not resolve subjects of other institutions and must present every event and subject type of the table below (labels in
  `lang/*/admin.php` `activities.events.*`; subject labels reuse `models.<model>.singular`; links only when the viewer's policy allows):

  | Event (`event`) | Written by | Subject |
  |---|---|---|
  | `created`, `updated`, `deleted`, `restored` (Phase 1) | models | every audited model, now also Institution, Organization, PartnerApplication |
  | `approved`, `rejected` | T3 actions | PartnerApplication |
  | `invitation_sent` (approval and resend) | T3 actions | PartnerApplication |
  | `invitation_accepted` | T3 controller | User |
  | `withdrawn` | T5 controller | PartnerApplication |
  | `contact_anonymised`, `expired` | T3 retention command | PartnerApplication |
  | `graduated`, `graduation_reverted` | T6 actions | User |
  | `institution_changed` | Core (`User::updated`) | User |

  `SUBJECT_TYPES` gains `Institution` (resource `InstitutionResource`), `Organization` (`OrganizationResource`), `PartnerApplication`
  (`PartnerApplicationResource`) — the classes exist from stage 1 (Core stubs).
- Widgets (`MemberStatistics`, `PendingApprovals`, charts): scoped through Eloquent; audit every `toBase()`/join for qualified columns;
  "active students" excludes alumni; member-type breakdowns include alumni; `Dashboard::getWidgets()` keeps `InstitutionsOverview` and
  `PendingPartnerApplications` (added by Core).
- Exports (`app/Filament/Exports/**`): `UserExporter` gains institution + graduation columns; all exports rely on scope + Context propagation
  (the bound `App\Models\Export` keeps `Export::user` resolvable in every mode).
- Roles resource: no change for `Access:AllInstitutions` (D3 neutralises it); institution admins cannot reach roles or settings (no permission).
- Platform-wide invariants use `User::withoutInstitutionScope()` (e.g. counting national admins).
- `lang/*/admin.php`; tests `tests/Feature/Admin/**` including the isolation suite `tests/Feature/Admin/Isolation/**` (§9.3).

### 7.3 T3 — Partner portal (admin side + `/partner` panel)
- `App\Filament\Admin\Resources\Organizations\OrganizationResource` (replaces Core's stub; group Partnerships): CRUD + view; translatable
  name (ar required), short_name and description (plain textarea per locale, max 2000; no rich text), type, tier (optional), website
  (http/https), email, phone (D16 phone rule), city, social links (key-value per network of §3.6, https URLs), is_active, is_public,
  sort_order, partnership_started_at, logo (≤ `asr.partners.logo_max_kb`); members relation manager (read-only list: name, e-mail,
  pivot role, last sign-in `last_login_at`; `canViewForRecord()` = national only); filters type/tier/active/public; trashed filter;
  restore/force delete per policy.
- `App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource` (replaces Core's stub; group Partnerships): list with status
  tabs (Pending first, navigation badge = pending count for users who can view), view page (infolist of every field, consent timestamps and
  version), edit (pending only; typo fixes: organisation name/type/website/city, contact names/role/phone/e-mail), delete/restore/force
  delete. Actions:
  - **Approve** (modal): organisation name ar/fr/en prefilled with `organization_name` (ar required), type (prefilled), tier (optional,
    empty by default), `is_public` (default off). Refused with a clear message when `contact_email` already belongs to a user (checked
    unscoped, including trashed). Runs `App\Actions\Partners\ApprovePartnerApplication::handle(PartnerApplication $application, array $organizationData, User $reviewer): Organization`
    **inside `CurrentInstitution::instance()->runUnrestricted()`** and one transaction: create the organisation; create the user (`name` =
    contact_name, `name_ar` = contact_name_ar ?? contact_name, e-mail, unusable random password `Str::password(32)`, status active,
    `email_verified_at` null, `institution_id` null, locale = application locale, `privacy_consent_at`/`terms_accepted_at`/`consent_version`
    copied from the application); assign role `partner`; attach as `owner`; `forceFill` status approved, reviewer, reviewed_at,
    organization_id, user_id; activity entries `approved` and `invitation_sent`. After commit, notify the application with
    `PartnerApplicationApproved` (mail, queued, applicant's locale) containing `App\Actions\Partners\InvitationLink::for($user)` =
    `URL::temporarySignedRoute('invitation.accept', now()->addDays(config('asr.partners.invitation_expires_days')), ['user' => $user->uuid, 'h' => $user->invitationHash()])`.
  - **Reject** (reason required) → `App\Actions\Partners\RejectPartnerApplication::handle(PartnerApplication, string $reason, User $reviewer): void`
    (status rejected, decision_note, reviewer, activity `rejected`, `PartnerApplicationRejected` mail with the reason).
  - **Resend invitation** (approved applications whose user has `last_login_at` null and has not accepted an invitation yet — amended by the
    review fixes): `rotateUnusablePassword()` (kills every older link),
    new link, same notification, activity `invitation_sent`.
- `AcceptInvitationController` (single use, D12): signed + guest; the bound user must be active, a partner, not trashed, `last_login_at`
  null, and `hash_equals($user->invitationHash(), (string) $request->query('h'))`; otherwise `abort(403, __('asr.access.invitation_invalid'))`
  (message explains to ask for a new invitation or use "Forgot password"). On success: `markEmailAsVerified()` if needed,
  `rotateUnusablePassword()` (the link is now dead), token from `Password::broker()->createToken($user)`
  (`vendor/laravel/framework/src/Illuminate/Auth/Passwords/PasswordBroker.php`), activity `invitation_accepted` on the user, redirect to
  `route('password.reset', ['token' => …, 'email' => …])`. Expired or tampered signatures → 403 (Laravel's `signed`).
- `/partner` panel: `App\Filament\Partner\Pages\Dashboard` (replaces Core's stub; title "Welcome, {organisation}"), widgets
  `App\Filament\Partner\Widgets\PartnerWelcome` (tier badge when set, public listing yes/no, partnership start) and `OrganizationCompleteness`
  (logo, Arabic description, website, contact e-mail → link to the profile page) plus "coming next" cards that name platform features only
  (§7.7). `App\Filament\Partner\Pages\OrganizationProfile` (slug `organization`): edits the partner's own organisation (name ar/fr/en,
  short_name, description, website, e-mail, phone, city, social links, logo); type, tier, is_public, is_active are read-only;
  `canAccess()` = `isPartner()` && policy `update` on `auth()->user()->primaryOrganization()`.
- `App\Console\Commands\PurgePartnerApplicationsCommand` (`asr:purge-partner-applications`, runs unrestricted; D22 retention):
  force-deletes rejected applications reviewed more than `asr.partners.rejected_retention_days` ago and soft-deleted (withdrawn or deleted)
  applications older than `asr.privacy.account_purge_after_days`; soft-deletes pending applications older than
  `asr.partners.pending_retention_days` (activity `expired`); nulls `message`, `contact_phone`, `contact_role` of approved applications
  reviewed more than `asr.partners.approved_contact_retention_days` ago and sets `contact_anonymised_at` (activity `contact_anonymised`, no
  values logged). Scheduled in `routes/console.php` daily 03:30, `onOneServer()`, `withoutOverlapping()`.
- `lang/*/partners.php`; views `resources/views/filament/partner/**`, `resources/views/filament/admin/partners/**`; tests `tests/Feature/Partners/**`.
- `App\Filament\Admin\Widgets\PendingPartnerApplications` (replaces Core's stub): latest pending applications, `canView()` = `Approve:PartnerApplication`.

### 7.4 T4 — Registration, profile and account flows (member-facing)
- Registration (`RegistrationRules`, `CreateNewUser`, `FortifyServiceProvider::registrationProps()`, `Register.vue`):
  new field `institution_id` (int). Props add `institutions: [{value, label, email_domains[], restricted: bool}]` (active and accepting
  registrations, ordered, `Institution::withoutGlobalScopes()`) and faculties carry `institution` (id); causes carry `institution` (id or null).
  The select is hidden and preset when exactly one institution accepts registrations; when the typed e-mail's domain belongs to an
  institution's `email_domains` (unique, D6), it is preselected.
  Rules: `institution_id` required, exists among `acceptingRegistrations()`; faculty/department via `ScopedRules::exists` of that institution;
  causes via `existsSharedOr`; `student_id`/`employee_id` unique per institution; `member_type` `Rule::in(MemberType::registrable values)`;
  e-mail checked by `AllowedEmailDomain(Institution $institution)` (rule rewritten to take the institution). Closed when
  `RegistrationSettings::registration_open` is off or no institution accepts registrations.
  Status: `Institution::requiresApprovalFor()`. The user and profile get the institution. Pending members notify the **active institution admins
  of that institution holding `Approve:User`** (`User::withoutInstitutionScope()->role('institution_admin')->permission('Approve:User')->where('institution_id', …)`),
  falling back to active national admins (`role('admin')->permission('Access:AllInstitutions')`) when there is none. `NewTeacherAwaitingApproval`
  names the institution.
- `RegistrationSettings` + settings migration §3.9 + `ManageRegistrationSettings` + `Settings/Support/EmailDomains.php` (delete it when unused).
- Profile (`EditProfile`, `InteractsWithProfileForm`, `Onboarding` if it uses them): faculty/department options of the member's institution only;
  unique per institution; e-mail domain check against the member's institution; **alumni**: level, student number, faculty, department shown
  read-only and preserved on save (today `saveProfile()` nulls level/student_id for non-students: fix it); members without an institution
  (partners, national admins) see identity and account sections only and no profile is created for them.
- `HandleInertiaRequests`: `auth.user.institution` = `{uuid, name, short_name}` or null (eager-loaded); `types/index.d.ts` updated.
- `app/Actions/Account/**` (except `BuildProfileChecklist`): `ExportPersonalData` adds institution, graduation fields, organisation memberships and the
  member's partner application; `DeleteAccount` counts national admins with `withoutInstitutionScope()`; `PurgeDeletedAccount` runs inside
  `runUnrestricted()`; `app/Console/Commands/PurgeDeletedAccountsCommand.php` stays unrestricted (console) — change it only if a test needs it.
- Catalogues `resources/js/i18n/locales/*/auth.json` and `account.json`; lang `account.php`, `profile.php`, `settings.php`, `onboarding.php`;
  tests `tests/Feature/{Auth,Profile,Privacy,Settings,Onboarding}/**` (except `Auth/TranslationFilesTest.php`) and
  `tests/Feature/Integration/RegistrationSettingsTest.php`.

### 7.5 T5 — Public "Become a partner" form, withdrawal, privacy notice
- `PartnerApplicationController@create`: `Inertia::render('partners/Apply', ['applicationsOpen' => FeatureSettings enabled('partners'), 'organizationTypes' => SelectOption[], 'interests' => SelectOption[], 'consentVersion' => config('asr.privacy.consent_version'), 'rejectedRetentionDays' => config('asr.partners.rejected_retention_days')])`.
- `@store` with `App\Http\Requests\Partners\StorePartnerApplicationRequest` (`authorize()` = feature enabled; guests and signed-in users allowed):
  `organization_name` required 2–200; `organization_type` enum; `website` nullable `url:http,https` max 255; `city` nullable max 120;
  `contact_name` required 3–150; `contact_name_ar` nullable 3–150 Arabic script; `contact_role` nullable max 120; `contact_email` required
  `email:rfc` max 255, lower-cased, no other **pending** non-deleted application with the same e-mail; `contact_phone` nullable max 30
  `regex:/^\+?[0-9\s().\-]{6,30}$/` (international and landlines, D16); `interests` required array min 1 of distinct `PartnershipInterest`
  values; `message` nullable max 2000; `privacy_consent` accepted; `terms` accepted.
  Rate limits (D16): before storing, refuse with a translated error on `contact_email` when `tooManyAttempts` on the IP key
  (`asr.partners.store_limit_per_hour`) or the e-mail key (`store_limit_per_day_per_email`); `hit()` both keys **only after a successful store**.
  Honeypot field `homepage`: rendered inside a wrapper with `aria-hidden="true"` and the `sr-only` class (off-screen, not `display:none`),
  input `tabindex="-1"` and `autocomplete="off"`, label translated; when filled, the controller returns the normal success redirect without
  storing anything. Store `locale` = app locale, consent timestamps, `consent_version`. Redirect back with a translated `success` flash
  (the page shows a thank-you state). Notify the applicant (`PartnerApplicationReceived`, mail, queued after commit, applicant locale: what
  happens next — review by the platform administrators —, how the data are used, and the **withdrawal link** `$application->withdrawalUrl()`)
  and active national admins holding `Approve:PartnerApplication` (`NewPartnerApplication`, database + mail; link =
  `PartnerApplicationResource::getUrl('index', panel: 'admin')`, which exists from stage 1).
- `WithdrawPartnerApplicationController`: `show` renders `partners/Withdraw` (pending → confirmation form posting to the current signed URL;
  approved/rejected/trashed → explanation, approved ones point to the account's privacy page); `store` with
  `App\Http\Requests\Partners\WithdrawPartnerApplicationRequest` (`authorize()` true — the signature is the authorisation; rule: the bound
  application is pending) soft-deletes the application, logs `withdrawn` (no causer) and shows a confirmation; the purge command erases it
  after the trash period.
- `resources/js/pages/partners/Apply.vue` and `Withdraw.vue` (PublicLayout, Reka UI kit components, RTL logical classes, no bare strings,
  accessible errors with `focus-first-invalid`), optional components under `resources/js/components/partners/**`; **one** "Become a partner"
  link in `PublicLayout.vue` footer and nav (keys from `partners.json`; nothing else changes in the layout).
- Privacy notice (D22): `resources/js/pages/legal/Privacy.vue` + `resources/js/i18n/locales/*/legal.json` gain a "Partner applications"
  section (data collected by the form, purpose = reviewing the application and contacting the applicant, recipients = platform
  administrators, retention with the three new props of §5.4, withdrawal link) and an "Institutions" section (members belong to an
  institution; that institution's administrators see their members; national administrators see all). Wording describes platform mechanics
  only (§7.7); the existing controller text stays factual (no new claims).
- Catalogues `resources/js/i18n/locales/*/{partners,legal}.json`; lang `become-partner.php`; tests `tests/Feature/PartnerApplications/**`.

### 7.6 T6 — Alumni
- `App\Actions\Members\GraduateMember::handle(User $member, int $graduationYear, User $actor): void` — eligible: profile member type Student,
  not trashed, year between `asr.alumni.earliest_graduation_year` and current year + 1; else throws `App\Actions\Members\GraduationRefused`
  (translated reason). Sets member type Alumni, `graduation_year`, `graduated_at` now, `graduated_by` actor; keeps level, student number, faculty,
  department, causes, skills and roles; one activity entry on the user (event `graduated`, properties `graduation_year`, `level`);
  `App\Notifications\Members\MemberGraduated` (database + mail, queued after commit, member locale).
- `App\Actions\Members\RevertGraduation::handle(User $member, User $actor): void` — alumni only; back to Student, clears the three fields;
  activity `graduation_reverted`; no notification.
- `App\Support\Alumni\GraduationYear::default(): int` = current year when the month is June or later, else previous year; `options(): array` (default
  year down to 10 years earlier).
- Filament actions (replace Core's stubs): `App\Filament\Admin\Resources\Users\Actions\GraduateAction` (extends `Filament\Actions\Action`,
  default name `graduate`), `GraduateBulkAction` (extends `Filament\Actions\BulkAction`, name `graduate`; `authorizeIndividualRecords('graduate')`,
  `chunkSelectedRecords(100)`, `deselectRecordsAfterCompletion()`, summary notification "N graduated, M skipped"), `RevertGraduationAction`
  (name `revertGraduation`). Modal: graduation year select (default `GraduationYear::default()`), confirmation text.
- Student panel: `App\Filament\Student\Widgets\AlumniCard` (`canView()` = `isAlumni()`): "Alumni since {year}", history kept, what alumni will
  be able to do (mentoring, posting opportunities, alumni spaces — "coming in a later version", no dates promised). `BuildProfileChecklist`
  treats alumni like students without asking for a current level.
- Future hooks (document in code PHPDoc only): later phases check `User::isAlumni()` / `UserProfile::scopeAlumni()`; permissions for
  mentoring/opportunity posting are added by those phases.
- lang `alumni.php` (+ `dashboard.php` for student-dashboard strings); tests `tests/Feature/{Alumni,Dashboards}/**`, including the bulk-graduation
  isolation test `tests/Feature/Alumni/Isolation/BulkGraduationIsolationTest.php` (§9.3).

### 7.7 Copy rules (all tracks; owner decision "never invent facts about ALGERIANSOR COMMUNITY")
Copy of the "Become a partner" page, the withdrawal page, the partner e-mails (`PartnerApplicationReceived`, `NewPartnerApplication`,
`PartnerApplicationApproved`, `PartnerApplicationRejected`), the partner dashboard and its "coming next" cards, the alumni card and the privacy
sections **describes platform mechanics only**: what the form does, what happens next (review by the platform administrators), how the data are
used and kept, how to withdraw, what the platform will offer in a later version. It contains **no claims about ALGERIANSOR COMMUNITY**
(history, size, benefits of partnering, reach), **no numbers** (counts, response times, deadlines), **no commitments or dates**, and **no
partner or person names**. A pitch about the company waits for Phase 3's CMS fields seeded with `[TO FILL: …]`. No `[TO FILL` text is
introduced in Phase 2. The Integrator's check (§12) greps the Phase 2 catalogues for `ALGERIANSOR` and for digits.

---

## 8. Translations

- Every user-facing string in **ar, fr, en with identical keys**, Arabic written first in natural MSA (gates: ADR-022, ≥ 85 % Arabic script per
  Arabic catalogue, Arabic grammar test, placeholders identical). Never run `lang:update`/`lang:reset` (ADR-020).
- **PHP groups, one owner each:** Core — `asr`, `enums`, `models` (institution, organization, partner_application singular/plural +
  field labels), `navigation`; T1 — `institutions` (new); T2 — `admin`; T3 — `partners` (new); T4 — `account`, `profile`, `settings`,
  `onboarding`; T5 — `become-partner` (new); T6 — `alumni` (new), `dashboard`. New groups are created by their owner in all three locales.
- **vue-i18n split (Core, D14):** move each top-level namespace of `resources/js/i18n/locales/{ar,fr,en}.json` verbatim into
  `resources/js/i18n/locales/<locale>/<namespace>.json` (`app`, `nav`, `locale`, `theme`, `brand`, `footer`, `auth`, `account`, `home`,
  `legal`) and create `partners.json` with a minimal `apply.title` in three languages; delete the three flat files.
  `resources/js/i18n/index.ts` builds messages with
  `import.meta.glob<Record<string, unknown>>('./locales/*/*.json', { eager: true, import: 'default' })` (namespace = file name), keeping
  `createAppI18n`, `supportedLocales`, `isLocaleCode` and the `AppI18n` type. Core updates `tests/Feature/I18n/Support/TranslationCatalog.php`,
  the frontend parity/keys/Arabic tests and `tests/Feature/Auth/TranslationFilesTest.php` to read the directory, and makes them **fail** (not skip)
  when a locale directory is missing or the namespace sets differ between locales.
  Catalogue owners: `auth.json`, `account.json` → T4; `partners.json`, `legal.json` → T5; all others frozen in Phase 2 (Core). Later phases add
  their own files.

---

## 9. Tests required (Pest; feature tests use `RefreshDatabase` + seeded roles)

Test-harness rules (Core, `tests/TestCase.php`): override `be(UserContract $user, $guard = null)` (which `actingAs()` calls,
`vendor/laravel/framework/src/Illuminate/Foundation/Testing/Concerns/InteractsWithAuthentication.php:16-43`) to call
`CurrentInstitution::instance()->forget()` after `parent::be()` (tests switch users without a `Login` event); `setUp()` calls
`Institution::flushPrimaryCache()`. Queue tests that prove Context propagation must not use the `sync` queue (same container, memoised
state survives): see the export test in §9.3.

### 9.1 Core
- `tests/Pest.php`: `createUser()` arms for `Role::InstitutionAdmin` and `Role::Partner`; the `Role::Admin` arm creates an institution-less
  national admin; helpers `asInstitutionAdmin()`, `asPartner()`, `createInstitution(array $attributes = []): Institution`,
  `primaryInstitution(): Institution`.
- `tests/Feature/Core/Institutions/`: `CurrentInstitutionTest` (mode for guest, student, institution admin, national admin default/all/
  switched (national mode)/unknown id, partner and member without institution → closed; `runFor`/`runUnrestricted` restore state; `forget` on
  Login/Logout/impersonation events and on `actingAs`; lazy resolution with `actingAs` inside `Livewire::test`; Context round trip:
  `Context::dehydrate()` then hydrate in a fresh container → same mode and id); `InstitutionScopeTest` (Faculty, Department, UserProfile, User,
  Cause shared+local, Activity, Institution self — own rows only, `withoutInstitutionScope()`, qualified column in a join, closed mode);
  `BelongsToInstitutionTest` (creating fills in member and national mode; **a member-mode create with a foreign `institution_id` throws**;
  member-mode update of `institution_id` throws, national-mode update succeeds; Department copies faculty, profile copies user; user move
  syncs profile, clears faculty/department and foreign local causes and logs `institution_changed`; faculty with dependents cannot move);
  `InstitutionCoverageTest` (every model whose table has `institution_id` uses the trait, except `Institution`/`Activity` which use the scope
  directly, and vice versa; no file in `app/` references `Spatie\Activitylog\Models\Activity` except `App\Models\Activity`);
  `InstitutionModelTest` (primary row exists after migrations with registration values from settings, admin-role users backfilled to null,
  `allowsEmail`, `acceptsRegistrations`, `requiresApprovalFor`, `hasDependents`, `ownerOfDomain`, slug per institution, logo collection,
  `primaryId` memo); `PerInstitutionUniquenessTest` (same faculty code/slug and same student number in two institutions allowed, duplicate in
  one institution rejected); `UserLookupBypassTest` (`Auth::createUserProvider('users')->retrieveById()` finds a national admin and a user of B
  while restricted to A; bound `Export` resolves its user in national mode; activity causer and `approver`/`graduatedBy` resolve across
  institutions); `ActivityTaggingTest` (D10 rule for every branch, including a national admin switched to A writing settings, role,
  organisation and partner-application entries → null); `PublicPagesPlatformWideTest` (a test-only route with `institution.public` returning
  `Institution::count()` and `Faculty::count()` gives the national figures for a signed-in student of A).
- `tests/Feature/Core/Policies/`: Institution, Organization (incl. a **closed-mode partner views and updates its own organisation and cannot
  view another**), PartnerApplication (new) and the institution rules added to User (full `canManageAccountOf` matrix incl. escalation attempts,
  institution-less targets), UserProfile, Faculty, Department, Cause, Activity (null entries national-only); `Access:AllInstitutions` given to
  `institution_admin` does not make it national.
- `tests/Feature/Core/Impersonation/CrossInstitutionImpersonationTest.php`: a national admin impersonates a student of B and a partner, then
  leaves through the `filament-impersonate` leave route → back as the national admin, `LeaveImpersonation` audit entry written; an institution
  admin of A impersonates a student of A and leaves.
- Updated: Enums, SystemRoles, RolesAndPermissions (role map), PermissionsMatrixCommand, CanAccessPanel (partner panel, institution admin,
  inactive organisation), EnsureUserCanAccessPanel (partner 403 loop guard), EnsureTwoFactorIsConfigured (institution admin), HomeUrl,
  ConfiguresAsrPanel (4 panels), DatabaseSeeder (primary institution, faculties attached), DemoData (second institution, partner organisations
  from the showcase file with `is_public` false, alumni, named accounts, institution-less `admin@`, `demo` environment), CrossModuleConsistency
  (Shield equality green with the stubs), I18n gates for the split catalogues.

### 9.2 Tracks
- **T1**: CRUD as national admin; institution admin sees/edits only its own record, restricted fields (code, e-mail domains, restriction flag,
  is_active, sort_order) cannot be changed even through forged Livewire state, cannot create/delete; **domain claimed by another institution is
  rejected** (case-insensitive); delete refused for primary/with dependents; switcher (national: id and `all` stored, list shows every active
  institution while switched, non-national 403, unknown uuid rejected, foreign redirect target ignored); logo upload; `InstitutionsOverview`
  visible only unrestricted and runs a constant number of queries.
- **T2**: §9.3 isolation suite + updated Phase 1 admin tests (role options, institution select, per-institution unique, media-cell toggle
  national-only, institution admin cannot restore a trashed national admin through `RestoreBulkAction`, partner record edited by a national
  admin keeps role and null institution, national admin switched to B creates a national admin with null institution, every `BulkAction` on
  Users/Faculties/Departments/Causes except exports returns `shouldAuthorizeIndividualRecords()` true
  (`vendor/filament/actions/src/Concerns/CanBeAuthorized.php:292`), institution admins get 403 on settings pages and the Shield roles
  resource, activity list of A shows a national admin as causer, ActivityPresenter labels every event/subject of §7.2).
- **T3**: approve flow (organisation, user with null institution even when the reviewer is switched to an institution, role, membership,
  activity, notification with a valid signed URL), refuse duplicate e-mail, reject needs reason, no double decision, resend invitation (old link
  → 403); invitation link (valid → verified + redirect to reset; **second use → 403**; use after the password is set → 403; expired/tampered →
  403; inactive/non-partner → 403; signed-in visitor redirected); partner panel access (dashboard renders, cannot reach `/admin`, `/teacher`,
  `/student`, inactive organisation → 403); profile page edits own organisation only, read-only fields cannot be changed through Livewire;
  organisation resource policy, members relation manager national-only; purge command (each retention rule); translation parity of `partners`.
- **T4**: registration per institution (select hidden with one institution, domain preselection, foreign faculty/department/cause refused, student
  number unique per institution, domain restriction and approval per institution, global and per-institution closing, notifications to own institution
  admins with national fallback); settings migration removed the four properties; profile (scoped options, alumni preservation, partner page without
  academic section); `auth.user.institution` shared prop; personal data export additions; last national admin rule.
- **T5**: page renders (`partners/Apply`, props), feature flag off (closed state, POST refused), validation, honeypot drop and markup
  (`aria-hidden`, `tabindex=-1`, `autocomplete=off`), rate limits (**4th successful application from one IP within an hour refused; five
  failed validations do not lock out**; per-e-mail daily limit; loose request limit), duplicate pending e-mail, success stores pending
  application with locale and consent, notifications (applicant with a working withdrawal link + national admins only, never institution
  admins), withdrawal (pending → soft-deleted + `withdrawn`; approved/rejected → explanation; tampered/expired signature → 403), privacy page
  shows both new sections with the configured days, catalogue keys and the §7.7 copy check.
- **T6**: graduate/revert actions (eligibility, preserved history, activity, notification), bulk graduation by national and institution admin (own
  institution only, skips non-students, counts), **bulk-graduation isolation** (records of B selected by A's admin are skipped), action
  visibility per policy, alumni keep `/student`, `AlumniCard`, checklist for alumni.

### 9.3 Isolation suite (T2: `tests/Feature/Admin/Isolation/**`; T6: bulk graduation; Integrator: journeys)
Two institutions A (primary) and B, each with faculties, departments, local causes, users of every role, activity entries. As institution admin of A:
list pages show none of B's records (`assertCanNotSeeTableRecords`) for users, faculties, departments, causes (shared visible), activities
(none of B's, none of the null platform entries); view/edit URLs of B's records → 404; global search returns none of B's; relation select
options exclude B (user faculty/department, department faculty) and submitting B's ids fails validation; bulk delete/restore/approve cannot
touch B's records; dashboard widgets count only A; impersonating or editing a national admin or A's other institution admin is refused;
assigning `admin`/`institution_admin`/`media_cell` is refused server-side; national admins never appear in A's lists or counts.
**CSV export contains only A's rows, proven through a real queue round trip**: `config(['queue.default' => 'database'])`, `Storage::fake()`
on the exports disk, run the export action, then `app()->forgetScopedInstances()` and `auth()->forgetGuards()` (fresh state, like a worker),
`Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true])` (the worker hydrates the Context on `JobProcessing`),
then read the generated CSV. Same test for a national admin switched to B (only B's rows, export succeeds — `Export::user` resolves).
As national admin: all mode sees A and B; switched to B sees only B, creates scoped records into B, approves a partner application (partner has
no institution) and moves a user from B to A. Integrator adds `tests/Feature/Isolation/CrossInstitutionJourneyTest.php` (registration in B →
approval by B's admin, invisible to A; partner application → admin database notification link → approval → invitation → `/partner`; bulk
graduation in A; impersonation enter/leave across institutions) and a partner-isolation journey (partner X cannot load organisation Y).

---

## 10. File ownership

Only the owner edits a file. Need a change elsewhere? Describe it in your final report (the Integrator applies it).
**Stage 1 (Core) runs alone**: Core may make minimal compatibility edits anywhere so the full suite is green at hand-off; from stage 2 on, the table binds.

### 10.1 Owners
| Owner | Files |
|---|---|
| **Core** (stage 1) | `app/Enums/**`; `app/Models/**` (incl. `Activity.php`, `Export.php`); `app/Models/Scopes/**`; `app/Support/Institutions/**`; `app/Policies/**`; `app/Http/Middleware/{ResolveCurrentInstitution,ServePublicPagesPlatformWide,EnsureUserCanAccessPanel,EnsureTwoFactorIsConfigured,SetLocale,EnsureOnboardingIsComplete}.php`; `app/Providers/{AppServiceProvider,InstitutionServiceProvider}.php`; `app/Providers/Filament/*` (all four providers); `app/Filament/Concerns/ConfiguresAsrPanel.php`; `app/Filament/Navigation/**`; `app/Filament/Teacher/**` (frozen in stage 2); `app/Console/Commands/PermissionsMatrixCommand.php`; `bootstrap/app.php`; `bootstrap/providers.php`; `config/{asr,asr-permissions,auth,filament-shield,permission,activitylog,settings}.php`; `database/migrations/**`; `database/factories/**`; `database/seeders/**`; `database/data/**` (incl. `showcase/partners.json`); `routes/web.php`; `resources/js/i18n/index.ts`; `resources/js/i18n/locales/**` except the files owned by T4/T5; `resources/js/lib/routes.ts`; `tests/Pest.php`; `tests/TestCase.php`; `tests/Feature/Core/**`; `tests/Unit/Core/**`; `tests/Feature/I18n/**`; `tests/Unit/I18n/**`; `tests/Feature/Auth/TranslationFilesTest.php`; `lang/*/{asr,enums,models,navigation}.php`; `phpstan.neon`; `docs/permissions.md`; `docs/architecture/phase-2-contract.md`; `docs/spec/master-prompt-2.md`; `CHANGELOG.md` (stage 1); `docs/decisions.md` (stage 1); the stubs of §10.2 (stage 1 only; the named track owns them in stage 2) |
| **T1** institutions | `app/Filament/Admin/Resources/Institutions/**`; `app/Filament/Admin/Widgets/InstitutionsOverview.php`; `app/Http/Controllers/SwitchInstitutionController.php`; `app/Http/Requests/Institutions/**`; `resources/views/filament/admin/hooks/institution-switcher.blade.php`; `resources/views/filament/admin/institutions/**`; `lang/*/institutions.php`; `tests/Feature/Institutions/**` |
| **T2** admin scoping | `app/Filament/Admin/Resources/{Users,Faculties,Departments,Causes,Activities,Roles,Support}/**` (Users/Actions/{Graduate,GraduateBulk,RevertGraduation}Action.php excluded → T6); `app/Filament/Admin/Widgets/**` except `InstitutionsOverview.php` (T1) and `PendingPartnerApplications.php` (T3); `app/Filament/Admin/Pages/Dashboard.php`; `app/Filament/Exports/**`; `app/Notifications/Admin/**`; `app/Providers/AdministrationServiceProvider.php`; `resources/views/filament/admin/**` except T1/T3 folders and the switcher; `lang/*/admin.php`; `tests/Feature/Admin/**` |
| **T3** partner portal | `app/Filament/Admin/Resources/{Organizations,PartnerApplications}/**`; `app/Filament/Admin/Widgets/PendingPartnerApplications.php`; `app/Filament/Partner/**`; `app/Actions/Partners/**`; `app/Notifications/Partners/{PartnerApplicationApproved,PartnerApplicationRejected}.php`; `app/Http/Controllers/AcceptInvitationController.php`; `app/Console/Commands/PurgePartnerApplicationsCommand.php`; `routes/console.php`; `resources/views/filament/partner/**`; `resources/views/filament/admin/partners/**`; `lang/*/partners.php`; `tests/Feature/Partners/**` |
| **T4** registration & profile | `app/Actions/Fortify/**`; `app/Providers/FortifyServiceProvider.php`; `app/Rules/**`; `app/Settings/RegistrationSettings.php`; `database/settings/2026_11_17_100100_move_registration_rules_to_institutions.php`; `app/Filament/Admin/Pages/Settings/{ManageRegistrationSettings.php,Support/EmailDomains.php}`; `app/Notifications/Auth/**`; `app/Http/Middleware/HandleInertiaRequests.php`; `app/Http/Responses/**`; `app/Filament/Shared/Pages/{Onboarding,Privacy,Security}.php`; `app/Filament/Shared/Pages/Auth/**`; `app/Actions/Account/**` except `BuildProfileChecklist.php`; `app/Console/Commands/PurgeDeletedAccountsCommand.php`; `resources/views/filament/shared/**`; `resources/js/pages/auth/**`; `resources/js/pages/account/**`; `resources/js/components/auth/**`; `resources/js/types/**` (after Core's stage-1 edit); `resources/js/i18n/locales/*/{auth,account}.json`; `lang/*/{account,profile,settings,onboarding}.php`; `tests/Feature/{Auth,Profile,Privacy,Settings,Onboarding}/**` except `Auth/TranslationFilesTest.php`; `tests/Feature/Integration/RegistrationSettingsTest.php` |
| **T5** public partner form | `app/Http/Controllers/{PartnerApplicationController,WithdrawPartnerApplicationController}.php`; `app/Http/Requests/Partners/**`; `app/Notifications/Partners/{PartnerApplicationReceived,NewPartnerApplication}.php`; `resources/js/pages/partners/**`; `resources/js/components/partners/**`; `resources/js/layouts/PublicLayout.vue` (the one link only); `resources/js/pages/legal/Privacy.vue`; `resources/js/i18n/locales/*/{partners,legal}.json`; `lang/*/become-partner.php`; `tests/Feature/PartnerApplications/**` |
| **T6** alumni | `app/Actions/Members/**`; `app/Support/Alumni/**`; `app/Notifications/Members/**`; `app/Filament/Admin/Resources/Users/Actions/{GraduateAction,GraduateBulkAction,RevertGraduationAction}.php`; `app/Filament/Student/**`; `app/Actions/Account/BuildProfileChecklist.php`; `resources/views/filament/student/**`; `lang/*/{alumni,dashboard}.php`; `tests/Feature/{Alumni,Dashboards}/**` |
| **Integrator** (stage 3) | `tests/Feature/Integration/**` except `RegistrationSettingsTest.php`; `tests/Feature/Isolation/**`; `CHANGELOG.md`, `docs/decisions.md`, `docs/development.md`, `docs/stack-compatibility.md`, `README.md`, `AGENTS.md`, `scripts/smoke-test.sh` (stage 3); applies change requests reported by tracks; builds |

Files no Phase 2 agent edits: `app/Filament/Concerns/AppliesAsrBranding.php`, `app/Support/Brand/**`, `resources/css/**`, `resources/views/app.blade.php`,
`resources/js/{app,ssr}.ts`, `resources/js/components/{ui,brand}/**`, `resources/js/pages/{Home.vue,legal/Terms.vue}`, other settings pages,
`vite.config.ts`, `tsconfig.json`, `package.json`, `composer.json`, `.github/**`, `eslint.config.js`, `docs/ROADMAP.md`, `docs/CONTENT_TO_FILL.md`
(Phase 3 generates it from its manifest, which already tracks the university logo and website). Report if you believe one must change.

### 10.2 Stubs and wiring Core creates in stage 1 (minimal, valid, translated, safe; the owner replaces them)
- `app/Http/Controllers/PartnerApplicationController.php` (`create` renders `partners/Apply` with the props of §7.5 and `applicationsOpen` false;
  `store` aborts 404) and `resources/js/pages/partners/Apply.vue` (PublicLayout + `t('partners.apply.title')`).
- `app/Http/Controllers/WithdrawPartnerApplicationController.php`, `AcceptInvitationController.php` and `SwitchInstitutionController.php` (abort 404).
- `resources/views/filament/admin/hooks/institution-switcher.blade.php` (renders nothing).
- **Resource stubs** (T1/T3 replace them; required for the Shield equality test): `App\Filament\Admin\Resources\Institutions\InstitutionResource`,
  `…\Organizations\OrganizationResource`, `…\PartnerApplications\PartnerApplicationResource` — each with `$model`, navigation group (Members /
  Partnerships), translated model labels from `models.php`, a `Pages\List<Plural>` page and a minimal table (name column); access through the
  Core policies (Filament calls `viewAny`).
- `app/Filament/Partner/Pages/Dashboard.php` (extends `Filament\Pages\Dashboard`, translated title from a Core-owned key in `lang/*/navigation.php`).
- `app/Filament/Admin/Widgets/{InstitutionsOverview,PendingPartnerApplications}.php` (`canView()` false) added to `Admin\Pages\Dashboard::getWidgets()`.
- `app/Filament/Admin/Resources/Users/Actions/{GraduateAction,GraduateBulkAction,RevertGraduationAction}.php` (`visible(false)`), wired into
  `UsersTable` (row + bulk) and `ViewUser`/`EditUser` header actions.
- Compatibility edits so nothing regresses before the tracks start: `RegistrationRules` member type `Rule::in(MemberType::registrable values)`;
  `FortifyServiceProvider::registrationProps()` uses `MemberType::registrable()`; `FrontendTranslationKeysTest` member-type description check
  limited to registrable types; `tests/Pest.php` arms; the `App\Models\Activity` reference swap (§4.1); Phase 1 tests hard-coding the consent
  version; any Phase 1 test broken by the enum/permission/catalogue/backfill changes (e.g. admins now institution-less).
- Copies into the repo: this contract → `docs/architecture/phase-2-contract.md`; `scratchpad/phase2/master-prompt-2.md` →
  `docs/spec/master-prompt-2.md` (verbatim); `scratchpad/phase2/content/partners.json` → `database/data/showcase/partners.json` (byte-for-byte).
- `CHANGELOG.md` (Keep a Changelog 1.1.0, SemVer pre-1.0): header; `## [Unreleased]` with `### Added`/`### Changed`/`### Removed` placeholders
  for Phase 2 (filled by the Integrator); `## [0.1.0] - 2026-11-16` "Phase 1 — Foundation" summarising Added (stack, single login with 2FA,
  roles and three panels, shared RTL/dark theme, faculties/departments/causes, profiles and onboarding, settings, privacy export/deletion/purge,
  demo seed, CI and quality gates), Security (trusted hosts/proxies, throttling, private avatar originals) — from the Phase 1 contract and ADRs, no
  invented items; link references at the bottom.

Stage 1 hand-off checklist (Core): `migrate:fresh --seed` on the dev SQLite DB, full Pest suite green (including `CrossModuleConsistencyTest`),
Pint on Core's files, Larastan clean on Core's paths, `asr:permissions-matrix` regenerated, a short hand-off note (what was stubbed, anything
that differs from this contract, and the MySQL statements of §3.3 written out for review — MySQL is not available locally; the Integrator's gate
runs the CI MySQL 8.4 job when a remote exists, otherwise records it as an open risk).

---

## 11. Working rules for parallel agents

- **Stages**: 1 Core (alone) → 2 tracks T1–T6 in parallel → 3 Integrator. Reviews may run alongside stage 2–3. Phase 3 starts after the gate.
- Run tests with a private compiled-view path and only your areas:
  `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run env VIEW_COMPILED_PATH=/tmp/asr-views-<agent> php artisan test --compact tests/Feature/<Area>`.
- Format only your files: `bash scripts/run vendor/bin/pint --format agent <your paths>` (**never `pint --dirty`**: the tree holds other agents' work).
  Static analysis on your paths: `bash scripts/run vendor/bin/phpstan analyse --memory-limit=768M <your paths>` (level 6, no new baseline entries).
- Frontend owners (T4, T5): `bash scripts/run npx eslint <files>`, `npx prettier --check <files>`, `npx vue-tsc --noEmit`. **No `npm run build`/`dev`**
  (the Integrator builds); tests run without Vite (`withoutVite()`, `ensure_pages_exist` true in tests).
- **Edit-only on files another agent may touch** (never `Write` over them); create new files with `Write`.
- **No migrations by tracks** (sole exception: T4's settings migration of §3.9). No `migrate`/`migrate:fresh` on the dev DB except Core at the end of
  stage 1 and the Integrator. Never `config:cache`, `route:cache`, `optimize`, `filament:optimize`, `shield:generate`, `lang:update`.
- **No `composer require` / `npm install`.** No package is approved for Phase 2.
- Verify every API in `vendor/` or `node_modules/` before use (Filament docs: `vendor/filament/*/docs`; panel docs via the 5.x GitHub raw URLs).
- Scoping discipline: Eloquent queries are scoped automatically; `Rule::exists`/`Rule::unique`, `DB::table()` and raw SQL are **not** — use
  `ScopedRules` or explicit `where('institution_id', …)`. Cross-institution code (national counts, notifications to national admins, console
  commands, public pages) uses `withoutInstitutionScope()`, `Institution::withoutGlobalScopes()` or `runUnrestricted()` deliberately, with a
  PHPDoc line explaining why. Code that creates institution-less rows runs in `runUnrestricted()`. Never read `$user->organization` as a
  property: use `primaryOrganization()`.
- Strict Eloquent is on outside production: eager-load (`profile`, `roles`, `institution`, `organizations`, `media`) in lists and shared props.
- Every new model: policy, factory, seeder data, Pest tests; every HTTP write: Form Request; every status/type: enum with HasLabel.
- RTL logical utilities only; directional icons mirrored (`rtl:-scale-x-100`); no hardcoded UI text in PHP, Blade or Vue.
- Privacy: no third-party requests; logos' originals on the private disk; consent stored with version; retention commands as specified; copy rules §7.7.
- Tracks write ADR-worthy deviations in their final report; only Core (stage 1) and the Integrator edit `docs/decisions.md` and `CHANGELOG.md`.

---

## 12. Acceptance criteria (Phase 2 gate, run by the Integrator)

1. `migrate:fresh --seed` succeeds on SQLite (and CI's MySQL 8.4 job when available); the primary institution exists with the registration values
   formerly in settings; every faculty, department and non-admin user and profile has an institution; national admins have none; demo data contains
   a second institution, the showcase partner organisations (not public), a partner account, 30 alumni.
2. The isolation suite (§9.3) and every test of §9 pass; an institution admin of A cannot read, write, export, search, select, restore or impersonate
   any record of B or any national admin; the national admin sees all institutions, can switch, and keeps working (exports, approvals, moves,
   impersonation leave) while switched; partners see only their own organisation; public pages are platform-wide for signed-in visitors.
3. The partner journey works end to end: public form → pending application in admin → approval → single-use invitation e-mail → set password →
   `/partner` dashboard and organisation profile; rejection e-mails the reason; withdrawal link works; retention rules run.
4. Graduation works single and bulk, keeps history, can be reverted; alumni keep using `/student`.
5. `docs/permissions.md` regenerated (`asr:permissions-matrix --check` passes); Shield's role editor offers exactly the config's permissions;
   `admin`, `institution_admin`, `teacher`, `student`, `partner`, `media_cell` are protected system roles.
6. Full Pest suite green on in-memory SQLite; Pint `--test` clean; Larastan level 6 clean; ESLint, Prettier check and vue-tsc clean;
   `npm run build` (client + SSR) succeeds; `scripts/smoke-test.sh` passes, extended with `/partners/apply` (SSR markup, `lang="ar" dir="rtl"`).
7. Translation gates pass for every PHP group and every split catalogue (parity, no empty values, Arabic ≥ 85 %, grammar, RTL guard with an empty
   allowlist or justified entries only).
8. `CHANGELOG.md` has the Phase 1 entry and a complete Phase 2 entry; `docs/spec/master-prompt-2.md` and `docs/architecture/phase-2-contract.md`
   are in the repo; ADR-041…047 appended; `docs/development.md` §7 module checklist gains the institution checklist (trait or explicit decision,
   scoped rules, isolation tests, Context-safe jobs, unscoped actor relations, `institution.public` on public routes).
9. No dependency added; no Phase 1 migration edited; no `[TO FILL` text or invented company fact introduced: `grep -rn 'ALGERIANSOR'` and a digit
   search (`[0-9٠-٩]` outside `:placeholders`/`{placeholders}`) over `lang/*/{become-partner,partners,alumni,institutions}.php` and
   `resources/js/i18n/locales/*/{partners,legal}.json` (new keys) return nothing unexplained (the existing legal controller text that names
   ALGERIANSOR COMMUNITY is Phase 1 text and is allowed).

---

## 13. Notes for Phase 3 (Landing v2) and later phases
- **Public pages**: every public route carries `institution.public` (D20); public code reads with explicit queries (`withoutInstitutionScope()`,
  `Institution::withoutGlobalScopes()`, or inside `runUnrestricted()`) whatever the visitor's auth state; national counters use unscoped
  queries; per-institution pages can use `Institution::acceptingRegistrations()`/`active()`. Phase 3's `LocalizedRoutes::register()` adds the
  middleware to every localized public route.
- **Phase 3 P2-name mapping** (Phase 3 contract §1): `Institution::default()` → `Institution::primary()`; "approved/active partner scope" →
  `Organization::public()` (active + is_public); `website_url` → `organizations.website`; `public_tier` → **reuse `organizations.tier`**
  (`PartnerTier` strategic/supporting/media with `fromShowcase()` already exists, D21); `public_sort_order` → reuse `sort_order`; only
  `is_featured_publicly` is new; POST route `partner-applications.store` → `partners.apply.store` (Form Request
  `App\Http\Requests\Partners\StorePartnerApplicationRequest`); the Phase 3 form's `contributions` → `interests` (same values); its `causes`
  field does not exist yet (additive column if Phase 3 keeps it); `Role::Partner`, panel `partner` as named.
- Showcase partners: `database/data/showcase/partners.json` already exists (byte-identical); demo organisations seeded from it are not public,
  so the public site shows them only as badged showcase content.
- The university logo and website stay single-sourced on the primary institution (`logo` media collection, `website` column); the Phase 3
  manifest entries `university.logo` / `university.website` should map to them instead of new settings fields.
- Public academic URLs (e.g. `/faculties/{slug}`) must include the institution slug or use the uuid: faculty slugs are unique per institution only.
- `/for-partners` links to `partners.apply.create`; the public partner logo marquee uses `Organization::public()->ordered()` and the `logo`
  `card` conversion.
- New vue-i18n namespaces are new files under `resources/js/i18n/locales/<locale>/`; no shared catalogue edits.
- Files Phase 2 tracks owned that Phase 3 will edit (`PublicLayout.vue`, `HandleInertiaRequests.php`, `resources/js/types/**`, `routes/web.php`,
  `resources/js/lib/routes.ts`, `config/asr.php`, `AppServiceProvider.php`, `DatabaseSeeder.php`, `DemoUserSeeder.php`,
  `resources/js/pages/legal/Privacy.vue`, `legal.json`) are released at the Phase 2 gate; Phase 3 reassigns them in its own ownership table.
- API phases: put `institution` after `auth:sanctum` on every `/api/v1` route group and repeat the isolation tests per endpoint.
- New modules (spaces, initiatives…) add `institution_id` with `BelongsToInstitution` from their first migration (extending
  `InstitutionCoverageTest` automatically), declare actor relations unscoped (D19), and authorise bulk actions per record.
- `media_cell` gets national public-site rights in Phase 3/9; if per-institution media cells are wanted, add an institution-scoped permission then.
