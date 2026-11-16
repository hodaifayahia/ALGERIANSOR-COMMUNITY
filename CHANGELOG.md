# Changelog

All notable changes to the ASR platform (Université de Ghardaïa × ALGERIANSOR COMMUNITY) are documented in this file.

The format is based on [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/), and the project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html) (pre-1.0: a minor version per roadmap phase). Phases follow
`docs/ROADMAP.md`; decisions are recorded in `docs/decisions.md`.

## [Unreleased]

Phase 2 — v2 foundations (institutions, partners, alumni). Becomes `0.2.0` once the phase is accepted.

### Added

- Institution layer (ADR-041): several universities on one database, isolated row by row. The University of Ghardaïa
  is the primary institution; faculties, departments, members, profiles, local causes and audit entries belong to an
  institution, shared causes and the SDGs stay platform-wide. A scoped current-institution service with four modes,
  a global scope, a model trait that fills and fences `institution_id`, institution-limited validation rules, and
  unscoped look-ups for sign-in, impersonation, exports and the actors named in the audit trail. Public pages stay
  platform-wide for every visitor.
- Institutions resource in `/admin` (names, city, website, logo, e-mail domains unique across institutions,
  registration switches; code, domains and activation for national administrators only), the national administrators'
  institution switcher in the admin top bar, and a per-institution overview widget.
- Role `institution_admin` (ADR-042): an administrator limited to one institution, with two-factor authentication
  required; national administrators are institution-less `admin` accounts holding `Access:AllInstitutions`.
- Registration per institution (ADR-043): the form offers the open institutions, preselects one from the e-mail domain,
  validates faculties, departments, causes and student or staff numbers against it, and applies its domain restriction
  and approval rules; pending members are reported to that institution's administrators (national administrators when
  it has none).
- Partners (ADR-044): role `partner` and the `/partner` panel (dashboard with the organisation at a glance and profile
  completeness, organisation profile page); organisations and partner applications in `/admin` with approval,
  rejection with a reason and invitation resend; the public "Become a partner" form at `/partners/apply` (honeypot,
  rate limits, one pending application per e-mail, explicit consent) with an acknowledgement e-mail carrying a signed
  withdrawal link; a single-use, time-limited invitation link that verifies the e-mail and leads to choosing a password.
- Retention of partner applications (`asr:purge-partner-applications`, daily): withdrawn and rejected applications are
  erased after their periods with their audit entries and reviewers' notifications, unreviewed ones expire, approved
  ones lose their message, phone and position.
- Alumni (ADR-045): administrators graduate a student (single or bulk, per-record authorisation) and can revert it; the
  academic history is kept, alumni keep the `/student` hub with an alumni card, and the member is notified.
- Privacy notice sections "Institutions" and "Partner applications"; the personal data export gains the institution,
  graduation details, organisation memberships and the member's partner application.
- Showcase partner dataset `database/data/showcase/partners.json`, a second demo institution, demo alumni, a demo
  partner account and fictional applications (local, testing and demo environments only, never public).
- Isolation test suites: institution administrators of A never read, select, export, search, restore or impersonate
  anything of B or a national administrator (`tests/Feature/Admin/Isolation`, exports proven through a real queue
  worker); cross-institution and partner journeys (`tests/Feature/Isolation`).
- `CHANGELOG.md`, the Phase 2 contract and Prompt #2 in `docs/`, ADR-041 to ADR-047 and the institution checklist of
  `docs/development.md`.

### Changed

- The demo `admin@univ-ghardaia.dz` is a national administrator without an institution or academic profile; members
  without an institution (national administrators, partners) see only identity, language and password on their profile
  page.
- Administration is institution-aware: institution columns, filters and selects for national administrators, per
  institution uniqueness of faculty and department codes and of student and staff numbers, only national
  administrators hand out `admin`, `institution_admin` and `media_cell`, every bulk action authorises each record,
  alumni are counted apart in the dashboard widgets, exports gain institution and graduation columns, and the activity
  log labels the new events and subjects.
- Consent version `2026-11.2`: members accept the updated privacy notice again.
- Two-factor authentication is required for both administrator roles and optional for partners (amends ADR-025).
- vue-i18n catalogues are split into one file per namespace and locale (ADR-046); the translation gates fail when a
  locale or namespace is missing.
- Phone numbers of partner applications and organisations accept international and landline formats (members keep the
  Algerian mobile rule of ADR-038).
- Partner copy states the withdrawal link's validity and no longer promises a reply to every application; the Arabic
  partner form uses the plural polite form; required radio and checkbox groups are announced to screen readers.

### Removed

- The e-mail domain list, domain restriction and teacher/staff approval switches of the registration settings (they
  moved to each institution; `RegistrationSettings` keeps the platform-wide `registration_open` switch), and the
  settings page's e-mail domain helper.

### Security

- Institution administrators are fenced server-side: foreign `institution_id` values on create or update are refused,
  forged Livewire state cannot change national-only fields, and impersonating or editing a national administrator is
  refused.
- Partner invitations are single-use (a keyed hash of the account's e-mail and password hash, killed by rotating the
  password or correcting the e-mail) and expire; they cannot be resent once accepted; withdrawal links are signed and
  expire.
- Departments never change institution and keep their faculty while they have members, faculties moved to another
  institution get a slug unique there, causes cannot be split across institutions, and institutions with local causes
  cannot be deleted (checks in the admin forms and, for departments, in the model).
- The partner form's IP rate-limit key is a keyed hash, so the cache never stores an applicant's IP address in clear;
  purging an account also erases its partner applications, and approved applications whose account is gone are erased
  after the contact retention period.

## [0.1.0] - 2026-11-16

Phase 1 — Foundation.

### Added

- Stack: Laravel 13, Filament 5, Inertia v2 with Vue 3 and TypeScript, Fortify, Sanctum and the spatie packages
  (permission, activity log, media library, translatable, sluggable, settings), with server-side rendering of the
  public pages (ADR-004, ADR-007, ADR-009, ADR-010, ADR-031).
- Single sign-in through Fortify for every member, with e-mail verification and two-factor authentication, mandatory for
  administrators (ADR-005, ADR-015, ADR-025, ADR-032).
- Roles `admin`, `teacher`, `student` and the auxiliary `media_cell`, configured in `config/asr-permissions.php` with
  Filament Shield's role editor and the generated `docs/permissions.md` (ADR-006); three panels `/admin`, `/teacher` and
  `/student` with access checks before authentication (ADR-024, ADR-026).
- Shared visual identity: right-to-left Arabic first, French and English, light and dark themes, self-hosted fonts
  (ADR-008, ADR-011, ADR-013, ADR-014, ADR-020, ADR-022, ADR-027 to ADR-030).
- Faculties, departments and causes (the 17 SDGs and the local causes of Ghardaïa) with translatable names and the
  seed datasets of the University of Ghardaïa (ADR-019).
- Member profiles (academic details, skills, causes, visibility, avatar), the registration wizard and the onboarding
  wizard (ADR-033, ADR-038).
- Administration: members (approval, suspension, impersonation, exports), faculties, departments, causes, the
  activity log and the settings pages (general, branding, homepage, registration, modules) (ADR-017, ADR-035 to ADR-037).
- Privacy under Algerian Law 18-07: explicit consent with a version, privacy and terms summaries, personal data export,
  account deletion with a delayed purge (ADR-034).
- Deterministic demo members for local and testing environments.
- Continuous integration and quality gates: Pint, Larastan level 6, ESLint, Prettier, vue-tsc, Pest on SQLite and
  MySQL 8.4, translation and right-to-left gates, the permissions matrix check (ADR-021 to ADR-023, ADR-039, ADR-040).

### Security

- Trusted hosts limited to the `APP_URL` host and trusted proxies limited to loopback (ADR-018).
- Rate limits on sign-in, two-factor challenges, registration, password reset links and password confirmation.
- Avatar originals kept on the private disk; only re-encoded WebP conversions are public (ADR-016).

[Unreleased]: docs/architecture/phase-2-contract.md
[0.1.0]: docs/architecture/phase-1-contract.md
