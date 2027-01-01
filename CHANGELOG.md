# Changelog

All notable changes to the ASR platform (Université de Ghardaïa × ALGERIANSOR COMMUNITY) are documented in this file.

The format is based on [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/), and the project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html) (pre-1.0: a minor version per roadmap phase). Phases follow
`docs/ROADMAP.md`; decisions are recorded in `docs/decisions.md`.

## [Unreleased]

### Changed

- Sign-up no longer sends a confirmation e-mail: new accounts can be used at once (teachers still wait for their
  institution's approval). Changing the address on the profile page still needs a confirmation (ADR-136).

## [1.0.0] - 2026-11-18

First stable release (Phase 12). It bundles Phases 5 to 11, which were never tagged separately: messaging,
notifications and announcements; events, volunteering and the calendar; SRFP projects and the MFI incubator; talents,
agreements, news, newsletter sending, points, badges and certificates; the quality pass (search, admin insights and
exports, mobile layouts, security headers, minimal API); the Android app; and the help centre. Phase 12 adds no
features: full regression, deployment checklist (`docs/DEPLOYMENT.md`), release notes
(`docs/RELEASE_NOTES_v1.0.0.md`) and the final report (`docs/FINAL_REPORT.md`).

Phases 10 and 11 — Android app as a Capacitor shell and the help centre, essentials only. Decisions ADR-125 to
ADR-131 (`docs/architecture/phase-10-11-contract.md`).

### Added (Phases 10-11)

- Android app (`mobile/`, Capacitor 8): a shell over the responsive platform (every module, login and 2FA as on the
  web) with native push, App Links for the production host, camera/gallery uploads, downloads, the back button,
  external links in the system browser, a bundled offline screen with retry (ar/fr/en), splash and launcher icon in
  the brand colours; debug APK, signed release APK and AAB; build and key custody in `docs/mobile.md` (ADR-125,
  ADR-129, ADR-130).
- Web-session device registration for the app (`POST /native/devices`, `DELETE /native/devices/current`): no API token
  in the WebView; signing out removes the phone, a password reset or change removes every device (ADR-126).
- Push notifications through FCM HTTP v1 mirroring every categorised in-app notification, with a link only to this
  site; disabled until a Firebase service account is configured; dead tokens are deleted (ADR-127, ADR-128).
- `/.well-known/assetlinks.json` from `ASR_APP_ID` and `ASR_ANDROID_SHA256`; the bridge script `/js/asr-native.js` on
  the public site and every panel (inert in a browser).
- Help centre `/help` in Arabic, French and English: a guide per role (student, teacher, platform administrator,
  institution administrator, partner) and 11 topic guides with FAQs, Arabic-aware search, A4 quick-start sheets per
  role with a QR code (browser "Save as PDF"), a "Help" item in every panel user menu, a footer link and sitemap
  entries (ADR-131).

### Changed (Phases 10-11)

- `ApiTokenIssuer::revokeAll()` deletes all the member's devices, including those registered on a web session.
- `docs/CONTENT_TO_FILL.md` lists the app id, production host, keystore DN, signing fingerprints, Firebase project and
  support contact to confirm.

Phase 9 — quality pass: search, admin insights and exports, mobile-friendliness, security and performance hardening,
minimal API, essentials only. Decisions ADR-117 to ADR-124
(`docs/architecture/phase-9-contract.md`).

### Added (Phase 9)

- Database search in the four panels: a Search page (spaces, posts, events, initiatives, projects, news, talents,
  announcements) showing only what each module already shows the member, and the admin topbar search (ADR-117,
  ADR-118).
- Admin dashboard insights (KPIs with sparklines and monthly trends for the current institution view) and a Reports
  page with five queued XLSX/CSV exports: members, attendance, volunteer hours, projects, certificates (ADR-119,
  ADR-120).
- Minimal mobile API `/api/v1`: token sign-in with two-factor support, logout, current member, device registration
  for future push messages, notifications list and "mark read" (ADR-122, ADR-123; `docs/api.md`).
- Security headers (CSP, frame, content-type, referrer, permissions, COOP, HSTS in production) on web, panel and API
  responses (ADR-121).

### Changed (Phase 9)

- Mobile: tables scroll horizontally and hide secondary columns on small screens, comments load the newest first with
  "load more", a messages indicator in the panel top bar, inbox previews ignore messages deleted for everyone.
- Points are awarded for registrations created already checked in and hours created already approved (ADR-124,
  amends ADR-114).
- A password reset or a password change on the profile page signs every mobile device out.
- Secure session cookies by default in production; cache headers on sitemap.xml and robots.txt; throttles on check-in,
  attendance and certificate print; search and performance indexes.
- `chillerlan/php-qrcode` is a direct dependency (ADR-095 amended).

Phase 8 — talents, partners and agreements, news and newsletter, recognition (points, badges, certificates), essentials
only. Decisions ADR-106 to ADR-116 (`docs/architecture/phase-8-contract.md`).

### Added (Phase 8)

- Talent profiles in `/student` (headline, bio, categories, skills, links, private portfolio files, "open to
  opportunities") with four visibility levels and explicit consent for the public level (ADR-107); a searchable talent
  directory in the student, teacher, admin and partner panels; public `/talents` page without contact data or files.
- Agreements registry (Admin → Partnerships → Agreements): type, status, dates, objectives, parties, commitments,
  signatories, private signed PDF, partner organisation, linked institution; one primary agreement = the ASR agreement
  shown on the public site (ADR-109). Partners see their organisation's agreements and download the signed copy.
- News (Admin → Website → News, also for the media cell): translatable articles with cover, category, slug, schedule
  and featured flag; public `/news` and `/news/{slug}` pages with SEO metadata and `NewsArticle` JSON-LD; latest news
  in the home page's news section and the sitemap (ADR-111).
- Newsletter sending (Admin → Newsletter issues): one locale per issue, test send, queued chunks to confirmed
  subscribers with the unsubscribe link and RFC 8058 headers, send log with counts only (ADR-112).
- Recognition (flag `gamification`): points for event check-ins, approved volunteer hours, accepted projects and best
  answers, manual adjustments; badges with threshold rules and manual awards; "My achievements" and leaderboard pages,
  dashboard widget (ADR-113, ADR-114).
- Certificates: bulk issuance for an event, an initiative or a showcased project, manual certificates, revocation;
  printable A4 page with a QR code; public `/verify/{code}` page (noindex, throttled) showing status, holder and title
  only (ADR-115).
- Notification category "Recognition" for earned badges and issued certificates (ADR-116); Phase 8 data in the
  personal-data export and the account purge; Arabic demo talents, agreements, news, points and certificates.

### Changed (Phase 8)

- The ASR agreement moved from the company-profile settings into the agreements registry by a settings migration;
  `AgreementSource` reads the primary agreement (ADR-062 amended, ADR-110).
- Clearing a best answer in the community now reverses its points.

Phase 7 — projects: SRFP (future projects) and MFI (My Future Investment), essentials only. Decisions ADR-096 to ADR-105 (`docs/architecture/phase-7-contract.md`).

### Added (Phase 7)

- SRFP projects in `/student`: a lead drafts a social-responsibility project (problem, target community, solution,
  category, causes, budget, duration, private attachments), adds up to six students of the institution, submits,
  withdraws and resubmits; the public-page consent can be withdrawn at any time (ADR-102).
- Workflow draft → submitted → under review → needs changes → accepted → in progress → completed (or rejected), each
  step logged and notified to the team (ADR-098, ADR-099). Admin → SRFP projects: assign teacher reviewers, decide with
  a note, start, complete, open and close voting.
- Review with a five-criterion rubric (weights in Admin → Settings → Projects), recommendation, public and private
  comments, weighted total /100 (ADR-100); "Projects to review" page for teachers.
- Simple support voting on showcased projects with a committee-set window; counts shown once the window closes
  (ADR-101).
- MFI journey in `/student`: idea → validation → prototype → pitch → launch, a versioned Lean Canvas, stage submissions
  with private evidence files approved or returned by the chosen mentor or the committee, mentor feedback, a
  social-enterprise flag linked to an SRFP project. "Mentees" page for teachers; Admin → Incubator journeys.
- Pitch days (Admin → Pitch days): jurors, entries at the pitch stage or later, scoring on five criteria, closing with
  ranks and winners; "Juries" page for jurors.
- Public `/projects` and `/incubator` pages (Arabic, French, English) without personal names (ADR-102); module links in
  the public navigation.
- Notification category "Projects" (ADR-104); projects and incubator data in the personal-data export and the account
  purge (ADR-103); Arabic demo projects, journeys and pitch days.

Phases 5 and 6 — messaging, notifications and announcements; events, volunteering and calendar, essentials only
(roadmap of 12 phases). Decisions ADR-082 to ADR-095 (`docs/architecture/phase-5-6-contract.md`).

### Added (Phases 5-6)

- Messages in `/student`, `/teacher` and `/admin`: one-to-one and group conversations (up to 50 members, rename, add,
  remove, leave), private image/PDF attachments behind an authorised download route, edit within 15 minutes, delete for
  me or for everyone, clear a conversation, block and unblock, unread badges, refresh by polling every 10 seconds
  (ADR-084). Who may start a conversation with whom follows the messaging rules and the institution (ADR-085).
- Message reports in the existing `/admin` report queue with their own dismiss and remove actions; administrators see
  only the reported message (ADR-086, ADR-087). Admin → Settings → Messaging (attachment size, whether students may
  message other students).
- Notification centre in all four panels (category filter, mark read, mark all read, clear old read notifications) and
  notification settings: in-app notifications always, e-mail per category (announcements, community, events,
  volunteering, administration, account), account e-mails locked on (ADR-088).
- Announcements by administrators, institution administrators and teachers (teachers to their own spaces): audiences
  all, role, faculty, department, level or space; national announcements; priority; publish and expiry dates;
  attachments; "I have read it" acknowledgement with a read report; an announcements page and a dashboard widget; sent
  by `announcements:dispatch` every 5 minutes (ADR-090).
- Events by teachers and administrators: on site or online, capacity, waiting list with automatic promotion,
  registration deadline, register and cancel, QR ticket, organiser check-in by scanned URL or typed code, attendance CSV
  export, a reminder 24 hours before (`events:send-reminders`), an events page and an upcoming-events widget (ADR-091).
- Public `/events` page (Arabic, `/fr/events`, `/en/events`), the events link in the public navigation and the featured
  events slot (ADR-092).
- Volunteering: initiatives with sessions, immediate sign-up while places remain, withdraw, hours logged by the
  volunteer and approved or rejected by the supervisor, approved and pending totals on the dashboard and the
  volunteering page (ADR-093).
- Calendar page (month grid and list) with the member's organised events, registered events and initiative sessions.
- Permissions for announcements, events, initiatives, message reports and messaging settings in the `communication` and
  `activities` groups (`docs/permissions.md` regenerated); members act by rules (ADR-083).
- Arabic demo data for messages, announcements, events and initiatives in demo environments only.
- Cross-track journeys (`tests/Feature/Integration/Campus`) and campus checks in `scripts/smoke-test.sh`.

### Changed (Phases 5-6)

- Every existing notification sent to members (community, teacher approval, partner applications, contact messages,
  graduation) goes through the e-mail preference; contact messages now also e-mail administrators unless they turn
  the administration category off. Approval and rejection of a teacher account always send their e-mail.
- Module links of the public navigation now follow the language of the page (`/fr/events`, `/en/events`).

### Security (Phases 5-6)

- Conversations, announcements, events and initiatives of another institution answer 404; message files and
  announcement attachments are served only to members who can see them, as downloads with `nosniff`.
- The account purge erases the member's messages and their files, conversation participations, blocks, notification
  preferences, announcement reads, event registrations, volunteer rows and hours, and the volunteering notifications that
  name the member; the personal-data export gains `messaging`, `announcements`, `events` and `volunteering` (ADR-094).

## [0.4.0] - 2026-11-17

Phase 4 — Community, essentials only (roadmap of 12 phases).

### Added

- Community for teachers and students in `/student` and `/teacher` (same URLs in both panels, ADR-066): the feed
  «مجتمعي» (tabs latest, popular this week, my spaces, saved; type filter; "Load more"; a "new posts" indicator polled
  every 60 seconds, ADR-071), the spaces and clubs directory (mine, discover, clubs, invitations; search; join, request,
  cancel, accept, decline), the space page (posts, about, members) and the post page (full card, poll, reactions,
  bookmark, copy link, comments).
- Spaces of one institution with open, on-request and invite-only access; owner, moderators and members; join requests
  with approval or rejection, invitations, leave; teachers create spaces. Clubs are spaces of kind club with officer
  titles (president, secretary, treasurer), created by administrators (ADR-076).
- Posts of five types: discussion, question with a best answer (ADR-075), reflection (teachers), resource (link and
  private file attachments behind an authorised download route, ADR-077) and anonymous polls (single or multiple
  choice, optional deadline, changeable vote, ADR-074); edit and delete own posts; pin (up to 3 per space) and
  close/reopen comments for the space's owner and moderators.
- Comments on two levels, reactions (like, insightful, support, celebrate) on posts and comments, @mentions without a
  table (ADR-070), bookmarks.
- Moderation: reports (one per member and item, rate-limited), automatic hiding after 3 open reports, inline hide,
  unhide and remove for moderators, mute (1 day, 1 week, 1 month) and ban per space, an Arabic/French banned-word filter
  that blocks the text without naming the word (ADR-072, ADR-073).
- Admin → Community: the spaces resource (clubs, owner, members and posts relation managers), the reports queue (badge of
  open reports; dismiss, hide, remove, ban the author from the space) and the community settings page (banned words,
  automatic-hiding threshold).
- Database notifications for mentions, comments, replies, best answers, join requests, approvals, invitations and
  automatic hiding.
- Permissions `ViewAny/View/Create/Update/Delete/Restore/ForceDelete/DeleteAny:Space`, `ViewAny/View/Resolve:ContentReport`,
  `Moderate:Post`, `View:ManageCommunitySettings` (`docs/permissions.md` regenerated); members act by rules (membership
  and space role), not permissions (ADR-068).
- Arabic demo community (spaces, clubs, posts of every type, comments, reactions, a pending request, an invitation, an
  open report and an automatically hidden post) in demo environments only.
- Cross-module journeys (`tests/Feature/Integration/Community`) and community checks in `scripts/smoke-test.sh`.

### Changed

- Roadmap cut to 12 phases, essentials only, without AI (`docs/ROADMAP.md`).
- Onboarding step 3 lists up to three real open spaces of the member's institution, read-only (ADR-081); the student and
  teacher hubs link the spaces teaser to the directory and the teachers' reflections teaser to the feed.
- Arabic wording «الفضاءات» replaces «المساحات» in onboarding and the hubs.

### Security

- Rich text is sanitised by a strict server-side allow-list on write and again on output; links get
  `rel="nofollow ugc noopener noreferrer"`; plain-text excerpts drop script and style content (ADR-069).
- Community content of another institution, invite-only spaces for non-members, banned members' spaces and hidden
  content answer 404 (ADR-079); every page action re-resolves its target by UUID and authorises again.
- The account purge erases the member's community content, reactions, votes, bookmarks, memberships and reports, and
  the notifications that name the member; the personal-data export gains `community`; resolved reports are pruned after
  180 days (ADR-080).

## [0.3.0] - 2026-11-17

Phase 3 — public site (Landing v2).

### Added

- Public site built from a section builder (ADR-049): the homepage with its sixteen sections (hero with A/B headline,
  who we are, the university–company partnership, feature tour, audiences, how it works, live impact, right now, the
  app, testimonials, partners, team, media, news and social, FAQ, final call to action, values) and the pages `/about`,
  `/app`, `/for-students`, `/for-teachers`, `/for-partners` (with the partner form at `#apply`), `/impact`, `/media-kit`
  with a printable fact sheet (ADR-057), `/contact`, `/privacy`, `/terms` and `/cookies`, each in Arabic (unprefixed,
  right to left), French (`/fr/…`) and English (`/en/…`) (ADR-048), server-rendered, with lazy hydration below the fold.
- Admin → Website: public pages (reorder by drag or Move up/down, show/hide, per-section content and SEO text, preview
  of hidden sections, variants, three languages and three widths), the company profile, site images (every default
  artwork swappable), FAQ, testimonials (consent, approval, rejection, archive, consent withdrawal), team members (photo
  only with consent), media mentions, app releases (APK validation, size, SHA-256, publish/withdraw), contact messages,
  newsletter subscribers (confirmed-only CSV export), public site settings and the conversion funnel report.
- Company facts as editable fields seeded with `[TO FILL: …]` placeholders, never shown outside local and testing
  (ADR-052); `php artisan asr:content-check` (fails a production deployment while a placeholder would be published) and
  `php artisan asr:content-to-fill` with the generated `docs/CONTENT_TO_FILL.md`; a dashboard widget counting what is
  left to fill.
- Fictional demo showcase content for the sections whose modules come later, in local and demo environments only,
  badged as demo (ADR-051); production shows live data or honest empty states.
- Contact form (admin inbox and notification), newsletter with explicit consent, double opt-in and one-click
  unsubscription that deletes the address, and the APK download at `/app/download` with a QR code, counted per
  download.
- Live numbers from the database (members, students, teachers, staff, partners, app downloads, members by faculty)
  through a cached statistics service refreshed every five minutes by a queued job, platform-wide whoever triggers it
  (ADR-059, ADR-060).
- SEO: per-page titles and descriptions in each language, canonical URLs, `hreflang` alternates with `x-default`, Open
  Graph and Twitter tags with generated images (ADR-056), schema.org JSON-LD (Organization, CollegeOrUniversity,
  WebSite, WebPage, breadcrumbs, FAQPage, MobileApplication), `sitemap.xml`, a generated `robots.txt` and
  `X-Robots-Tag: noindex` outside indexable pages and on the panels.
- First-party conversion tracking with a consent banner (ADR-055, ADR-064): anonymous counts without consent, a visitor
  identifier only with consent, Global Privacy Control and Do Not Track honoured.
- Retention command `asr:purge-public-data` (daily) and the privacy notice sections for every new processing, with
  retention values from configuration and an anchored "Law 18-07" section; a cookies page listing every client-side
  store (ADR-065).
- Integration and isolation tests of the public site (`tests/Feature/Integration/PublicSite`), the homepage gzip budget
  script `scripts/budgets.mjs`, `scripts/lighthouse.sh` and a CI Lighthouse job behind nginx with gzip and SSR, CI checks
  for `CONTENT_TO_FILL.md`, the content check and placeholder text in the bundles; ADR-048 to ADR-065.

### Changed

- The URL decides the language of public pages; an unprefixed URL redirects to `/fr` or `/en` only after an explicit
  choice (the switcher, an earlier visit, a member's saved language), never from the browser's language. The language
  switcher keeps the current page.
- The client downloads only the current language's strings (ADR-058, amends ADR-046); fonts load only their Arabic and
  Latin subsets, with the Arabic weights preloaded on Arabic pages.
- The upload ceiling is 100 MB (the APK) in the media library and Livewire; each field keeps its own limit (ADR-063).
- The partner application form is shared by `/partners/apply` and `/for-partners#apply`; the activity log labels the
  new events and keeps Phase 3 entries national-only.
- Account deletion archives the member's testimonials and deletes their photos; the purge also erases their contact
  messages and newsletter address; the personal data export includes them (every linked newsletter row, under
  `newsletter_subscriptions`).
- The Phase 1 default postal address is replaced by a `[TO FILL]` placeholder while it is still untouched; the content
  check ignores the agreement's signing details until it is signed or active, and the homepage shows the signing date
  only then.
- Review fixes (accessibility): visible Move up / Move down buttons on every admin form list and a "Change order"
  dialog for multi-file uploads; contrast of the live impact, app showcase and empty-state surfaces; the hero video
  exposed to assistive technologies with its pause button above the counters; focusable carousel buttons at the ends;
  the consent sheet never hides focused content and scrolls on short screens; mirrored directional icons everywhere.
- Review fixes (performance and caching): site images read once per request, two queries for the sections table, the
  statistics and page caches hold no PHP objects (the test suite now serializes its cache like production), the
  uploaded default Open Graph image gets its `og` conversion, a single `<title>` per server-rendered page, and the
  company profile's "To fill" badges refresh after saving.

### Removed

- The homepage settings page and its permission (ADR-053): the hero, values block and counters are sections now.
- The static `public/robots.txt` (replaced by the generated one).

### Security

- Admin input on public pages is sanitised: safe URLs only, Markdown without HTML, raster image uploads only, private
  originals with EXIF-free public conversions, private consent documents and APKs (ADR-061).
- Rate limits on the contact form, newsletter, tracking endpoint and OG images; signed newsletter links (tampered or
  expired links show an explanatory page); honeypots without CAPTCHA.
- No third-party request before a click: YouTube through `youtube-nocookie.com` after "play", maps as an external link
  (ADR-054); Markdown images entered in the admin are shown as their alt text, never loaded.
- User-typed names in admin bell notifications are escaped (contact messages, partner applications, teachers awaiting
  approval), since the notification drawer renders HTML.
- The newsletter mail carries a one-click unsubscribe link and the RFC 8058 `List-Unsubscribe` headers, the confirmed
  page links to the unsubscribe page, and the confirmed-subscribers CSV includes each subscriber's unsubscribe link.
- Permanently deleting a contact message or a partner application in the admin panel also erases its audit entries
  and the administrators' notifications about it.

## [0.2.0] - 2026-11-16

Phase 2 — v2 foundations (institutions, partners, alumni).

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

[Unreleased]: docs/ROADMAP.md
[1.0.0]: docs/RELEASE_NOTES_v1.0.0.md
[0.4.0]: docs/architecture/phase-4-contract.md
[0.3.0]: docs/architecture/phase-3-contract.md
[0.2.0]: docs/architecture/phase-2-contract.md
[0.1.0]: docs/architecture/phase-1-contract.md
