# Phases 5 + 6 contract — Messaging, notifications, announcements; events, volunteering, calendar (essentials only)

Binding contract. Roadmap rows 5 and 6 (`docs/ROADMAP.md`) decide **what** is built; spec `docs/spec/master-prompt.md`
§5.3–5.6, §5.15, §7.1–7.3, §11 gives meaning only. Conventions = Phase 4 contract (`docs/architecture/phase-4-contract.md`)
unless changed here. Names, schemas, signatures and ownership are fixed; if something is impossible, implement the closest
correct thing and report it. **No dependency is added.** Every API not already used in `app/` is verified in `vendor/` first.

---

## 0. Scope

### 0.1 In scope
1. **Messaging**: 1:1 and group conversations (≤ 50 participants) on one Livewire page per panel (student, teacher, admin),
   polled refresh, unread badge, private attachments (images/PDF, max size from settings), edit within 15 min, delete for
   me / for everyone, block, report (into the Phase 4 report queue), messaging rules (§5.2), institution isolation.
2. **Notifications**: notification centre page (all four panels) over Laravel database notifications (Filament bell kept),
   mark read / all read, category filter; per-user e-mail preference per category (in-app always on); e-mails queued;
   every existing Phase 1–4 notification sent to users goes through the preference check.
3. **Announcements**: by admins, institution admins and teachers (teachers: their own spaces only); audience all / role /
   faculty / department / level / space; optional publish and expiry dates; priority; attachments; "I have read it"
   acknowledgement with a per-announcement read report; shown on dashboards and an announcements page.
4. **Events**: by teachers and admins; date/time, on-site place or online link, capacity + waitlist with auto-promotion,
   registration deadline, register / cancel, QR ticket, organiser check-in (scan → URL, or typed code), attendance CSV
   export, 24 h reminder notification, public events listed on the public site (`/events`, module nav + featured slot).
5. **Volunteering**: initiatives linked to causes, sessions, volunteer sign-up / withdraw, hours logged by the volunteer
   and approved / rejected by the supervisor, personal approved-hours total on the dashboard and the volunteering page.
6. **Calendar**: one page per panel (student, teacher, admin) — month grid + list of the user's organised events,
   registered events and initiative sessions.
7. Arabic demo seed (demo environments only).

### 0.2 Non-goals
WebSockets/Reverb, typing indicators, presence, read receipts per message, reply-to, emoji reactions, broadcast messages,
space auto-chats, partner messaging, message search, per-message notifications or e-mails (unread badge only), digests,
web/native push (Phase 10), announcement categories/cover/CTA/pinning/event-attendee audience/analytics beyond the read
report, public guidance/help centre, event types beyond §2, eligibility rules, registration questions, `.ics`, feedback
survey, galleries, certificates, points (Phase 8), camera scanning inside the page (the phone's camera opens the QR URL),
initiative roles/beneficiaries/impact metrics/evidence photos, supervisor acceptance step (sign-up is immediate),
attendance → hours automation, `/impact` roll-up, calendar drag-and-drop or new JS packages, API (Phase 9).

### 0.3 Decisions (integrator writes ADR-082… one per line in `docs/decisions.md`)
- **P56-A Shared pages**: member/organiser pages live in `App\Filament\Shared\Pages\…` (already discovered in all four
  panels by `ConfiguresAsrPanel`); `canAccess()` restricts them by panel id + rules. Resources shared by `/admin` and
  `/teacher` live in `App\Filament\Shared\Resources\…` and are registered explicitly with `->resources([...])` in both
  panel providers; teacher scoping is done in `getEloquentQuery()` + policies.
- **P56-B Rule-based member abilities**: teachers/students still hold no permission (Phase 1); their abilities come from
  ownership, membership and §5 rules. Admin abilities are Shield permissions (§5.4).
- **P56-C Polling, no server push**: thread `wire:poll.10s.visible`, conversation list refresh every 30 s; nav badge
  recomputed on each request. Matches §11 "graceful degradation".
- **P56-D Messaging rules** (§5.2) apply to *starting* a conversation or *adding* someone to a group; replying inside an
  existing conversation only needs active participation and no block (1:1).
- **P56-E Message reports reuse `content_reports`** (reportable `Message`) and the `/admin` report queue; no auto-hide for
  messages; admins see only the reported message (+ sender, conversation title), never the conversation.
- **P56-F Delete for everyone** keeps the row (soft delete), blanks the body, removes attachments, shows «حُذفت هذه
  الرسالة». Delete for me = `message_deletions` row.
- **P56-G Notification categories**: `announcements, community, events, volunteering, administration, account`; database
  always; mail per user preference (defaults §2); `account` mail is locked on; urgent announcements force mail. Mail only
  to active users with a verified e-mail. Category stored in `data.viewData.category`.
- **P56-H Partners**: notification centre + settings only; no messaging, announcements audience "role partner" allowed.
- **P56-I Announcements**: national (`institution_id` null, shared rows, national admins only) or institution; teachers
  target spaces they own/moderate. Publication is a scheduled dispatch (`announcements:dispatch`, every 5 min) that sends
  `AnnouncementPublished` once (`notified_at`). Bodies sanitised with Phase 4 `ContentSanitizer`.
- **P56-J Events**: registration immediate while seats remain, else waitlist (if enabled) else refused; cancelling frees
  the seat and promotes the oldest waitlisted registration (notified). Ticket code = 32-char random, unique; QR encodes
  `route('events.check-in', $code)`; check-in only by the organiser or admins with `Update:Event` of that institution.
- **P56-K Public events**: `asr.public_site.module_routes.events = 'events.index'`; `FeaturedContent::EVENTS` provider =
  published public upcoming events of the public institution; logged-out viewers get "log in to register".
- **P56-L Volunteering**: sign-up is immediate (accepted) while slots remain; supervisor can remove a volunteer; hours
  ≤ 12 per entry, not in the future, within initiative dates; approved hours are final (immutable).
- **P56-M Privacy (Law 18-07)**: purge erases the member's messages (+ files), participations, blocks, preferences, reads,
  registrations, volunteer rows and hours; reports by/about them are deleted. Export gains `messaging` (counts + own
  message texts), `announcements` (acknowledged titles), `events` (registrations), `volunteering` (hours). Notifications
  carry `viewData.actor_uuid` where an actor exists.
- **P56-N QR library**: `chillerlan/php-qrcode` 5.0.5 is installed but transitive (not in `composer.json`); used via one
  wrapper class (`EventTicketQr`) so it can be swapped. Integrator flags it for Phase 9.

---

## 1. Existing interface used (never changed)
`BelongsToInstitution` (+ `institutionScopeIncludesShared()`), `CurrentInstitution::runUnrestricted`, `ChecksInstitution`
(`sameInstitution`, `canManageShared`), `HasPublicUuid`, `HasTranslatedLabel`, `NavigationGroup::{Communication,
Activities,Settings}`, `AsrSettingsPage`, `FeatureSettings` flags `messaging, announcements, events, initiatives`,
`ContentSanitizer`, `CommunityAccess` (shared spaces), `ContentReport` + `ContentReportPolicy`, `Cause`, `UserProfile`
(faculty_id, department_id, level `AcademicLevel`), `User::primaryRole()/isAdministrator()`, `InstitutionFields`,
`ScopedRules`, `LocalizedRoutes::register`, `FeaturedContent::extend`, `Modules`, `PurgeDeletedAccount`,
`ExportPersonalData`, `ActivityPresenter`, `DemoUserSeeder::ENVIRONMENTS`, `CommunityWorld` (pattern only).

---

## 2. Enums (`app/Enums`, string-backed, `HasLabel` via `HasTranslatedLabel`, labels `lang/*/enums.php`; core)

| Enum | Cases (value) | Extra |
|---|---|---|
| `ConversationType` | Direct direct, Group group | — |
| `NotificationCategory` | Announcements announcements, Community community, Events events, Volunteering volunteering, Administration administration, Account account | `mailDefault(): bool` (true except community), `mailLocked(): bool` (account), `description()` (`notifications.categories_help.<value>`), HasIcon |
| `AnnouncementPriority` | Normal normal, Important important, Urgent urgent | HasColor (gray, warning, danger), HasIcon, `forcesMail()` (urgent) |
| `AnnouncementAudience` | All all, Role role, Faculty faculty, Department department, Level level, Space space | — |
| `EventFormat` | OnSite on_site, Online online, Hybrid hybrid | HasIcon, `needsLocation()` (on_site, hybrid), `needsLink()` (online, hybrid) |
| `EventType` | Workshop workshop, FieldAction field_action, Conference conference, Campaign campaign, Other other | — |
| `EventStatus` | Draft draft, Published published, Cancelled cancelled | HasColor |
| `RegistrationStatus` | Registered registered, Waitlisted waitlisted, Cancelled cancelled | HasColor, `isActive()` (registered, waitlisted) |
| `InitiativeStatus` | Draft draft, Open open, Closed closed, Completed completed | HasColor, `acceptsVolunteers()` (open), `acceptsHours()` (open, closed, completed) |
| `VolunteerStatus` | Active active, Withdrawn withdrawn, Removed removed | HasColor |
| `HoursStatus` | Pending pending, Approved approved, Rejected rejected | HasColor |
| `CalendarEntryKind` | OrganisedEvent organised_event, RegisteredEvent registered_event, InitiativeSession initiative_session | HasColor |

Arabic labels: محادثة ثنائية / مجموعة · الإعلانات / المجتمع / الفعاليات / التطوع / مهام الإدارة / الحساب والأمان · عادي /
مهم / عاجل · الجميع / حسب الدور / حسب الكلية / حسب القسم / حسب المستوى / فضاء محدد · حضوري / عن بُعد / مختلط · ورشة عمل
/ عمل ميداني / ندوة أو مؤتمر / حملة / أخرى · مسودة / منشورة / ملغاة · مسجّل / في قائمة الانتظار / ملغى · مسودة / التسجيل
مفتوح / التسجيل مغلق / منتهية · متطوع نشط / انسحب / أُبعد · بانتظار الاعتماد / معتمدة / مرفوضة · فعالية أنظّمها / فعالية
مسجّل فيها / حصة تطوعية.

---

## 3. Schema (core; every FK column indexed; additive only)

Migrations `2026_11_20_5000NN_*` (Phase 5) and `2026_11_20_6000NN_*` (Phase 6).

| Table | Columns | Indexes / FKs |
|---|---|---|
| `conversations` | id, uuid unique, institution_id FK null, type string(20), title string(120) null, created_by FK users null nullOnDelete, direct_key string(41) null unique (`min:max` user ids), last_message_at ts null, timestamps | (institution_id, last_message_at), created_by |
| `conversation_participants` | id, conversation_id FK cascade, user_id FK cascade, is_admin bool default false, joined_at ts, left_at ts null, last_read_message_id unsignedBigInteger null, cleared_before_id unsignedBigInteger null, timestamps | unique(conversation_id, user_id), (user_id, left_at) |
| `messages` (soft deletes) | id, uuid unique, institution_id FK null, conversation_id FK cascade, user_id FK users null nullOnDelete, body text null, edited_at ts null, timestamps | (conversation_id, id), user_id |
| `message_deletions` | id, message_id FK cascade, user_id FK cascade, created_at | unique(message_id, user_id), user_id |
| `user_blocks` | id, blocker_id FK users cascade, blocked_id FK users cascade, created_at | unique(blocker_id, blocked_id), blocked_id |
| `notification_preferences` | id, user_id FK cascade, category string(30), mail bool, timestamps | unique(user_id, category) |
| `user_profiles` (alter) | + open_inbox bool default false | — |
| `announcements` (soft deletes) | id, uuid unique, institution_id FK null, author_id FK users null nullOnDelete, title string(160), body longText, priority string(20) default normal, audience string(20) default all, audience_roles json null, audience_levels json null, faculty_id FK null nullOnDelete, department_id FK null nullOnDelete, space_id FK null nullOnDelete, requires_acknowledgement bool default false, publish_at ts null, expires_at ts null, notified_at ts null, timestamps | (institution_id, publish_at), (notified_at, publish_at), author_id, faculty_id, department_id, space_id |
| `announcement_reads` | id, announcement_id FK cascade, user_id FK cascade, read_at ts, acknowledged_at ts null | unique(announcement_id, user_id), user_id |
| `events` (soft deletes) | id, uuid unique, institution_id FK, organizer_id FK users null nullOnDelete, space_id FK null nullOnDelete, title string(160), description longText null, type string(30), format string(20), location string(255) null, online_url string(2048) null, starts_at ts, ends_at ts, registration_deadline ts null, capacity unsignedInteger null, waitlist_enabled bool default true, is_public bool default false, status string(20) default draft, reminder_sent_at ts null, timestamps | (institution_id, starts_at), (status, starts_at), organizer_id, space_id |
| `event_registrations` | id, uuid unique, event_id FK cascade, user_id FK cascade, status string(20), ticket_code string(32) unique, checked_in_at ts null, checked_in_by FK users null nullOnDelete, cancelled_at ts null, timestamps | unique(event_id, user_id), (event_id, status, created_at), user_id, checked_in_by |
| `initiatives` (soft deletes) | id, uuid unique, institution_id FK, supervisor_id FK users null nullOnDelete, title string(160), description longText null, location string(255) null, starts_on date, ends_on date null, slots unsignedInteger null, status string(20) default draft, timestamps | (institution_id, status), supervisor_id |
| `cause_initiative` | id, cause_id FK cascade, initiative_id FK cascade | unique(initiative_id, cause_id), cause_id |
| `initiative_sessions` | id, initiative_id FK cascade, title string(160) null, starts_at ts, ends_at ts, location string(255) null, timestamps | (initiative_id, starts_at) |
| `initiative_volunteers` | id, initiative_id FK cascade, user_id FK cascade, status string(20) default active, joined_at ts, removed_by FK users null nullOnDelete, timestamps | unique(initiative_id, user_id), (user_id, status), removed_by |
| `volunteer_hours` | id, uuid unique, institution_id FK, initiative_id FK cascade, user_id FK cascade, initiative_session_id FK null nullOnDelete, worked_on date, hours decimal(4,2), description string(1000), status string(20) default pending, reviewed_by FK users null nullOnDelete, reviewed_at ts null, review_note string(500) null, timestamps | (initiative_id, status), (user_id, status), reviewed_by, initiative_session_id |

Settings `database/settings/2026_11_20_500100_create_messaging_settings.php` (group `messaging`, registered in
`config/settings.php`): `attachment_max_kb` 5120, `students_can_message_students` true.

`config/asr.php` additions: `messaging` (`group_max_participants` 50, `edit_window_minutes` 15, `body_max` 4000,
`attachments_max_files` 4, `attachment_mimes` [jpeg, png, webp, pdf], `page_size` 30, `title_max` 120, `limits`
{`messages_per_minute` 20, `conversations_per_hour` 20, `reports_per_hour` 20, `downloads_per_minute` 60}),
`announcements` (`title_max` 160, `body_max` 20000, `attachments_max_files` 5, `attachment_max_kb` 10240,
`attachment_mimes` [pdf, docx, pptx, xlsx, jpeg, png, webp], `dashboard_limit` 5), `events` (`title_max` 160,
`description_max` 20000, `reminder_hours` 24, `public_limit` 24, `limits` {`registrations_per_hour` 30,
`check_ins_per_minute` 60}), `volunteering` (`max_hours_per_entry` 12, `description_max` 1000), and
`public_site.module_routes.events` = `'events.index'` (set by p6-events once the route exists).

---

## 4. Models (core; `#[Fillable]`, `casts()`, `@property` docs, factories with Arabic text)

- **Conversation** — `BelongsToInstitution, HasFactory, HasPublicUuid`; `participants()` (HasMany), `activeParticipants()`
  (left_at null), `users()` (BelongsToMany via participants, pivot is_admin/joined_at/left_at/last_read_message_id/
  cleared_before_id), `messages()`, `latestMessage()` (HasOne latestOfMany), `creator()` (unscoped, withTrashed);
  `isDirect()`, `isGroup()`, `participantFor(User): ?ConversationParticipant`, `displayTitleFor(User): string` (group title
  or the other participant's display name); static `directKey(User, User): string`.
- **ConversationParticipant** — `conversation()`, `user()`; `isActive()`; scope `active()`.
- **Message** — `BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, SoftDeletes`, `HasMedia`;
  `ATTACHMENTS_COLLECTION = 'attachments'` (disk `local`, MIME list from config, no conversions); `conversation()`,
  `sender()` (withTrashed), `deletions()`; scope `visibleTo(User)` (not deleted-for-me, id > cleared_before_id);
  `isEditableBy(User)` (sender, not trashed, within window), `safeBody(): string` (e() + nl2br, «حُذفت هذه الرسالة» when
  trashed), `excerpt(int $limit = 140)` (both used by the report queue). `creating`: institution from the conversation.
- **UserBlock** — `blocker()`, `blocked()`.
- **NotificationPreference** — `user()`, category cast.
- **Announcement** — `BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, LogsActivity, SoftDeletes`;
  `institutionScopeIncludesShared()` true; `ATTACHMENTS_COLLECTION` (local disk); casts (enums, arrays of `Role` values /
  `AcademicLevel` values, dates); `author()`, `faculty()`, `department()`, `space()`, `reads()`; scopes `published()`
  (publish_at null or ≤ now), `active()` (published and (expires_at null or > now)); `isNational()`, `isActive()`,
  `safeBody()` (re-sanitised, memoised). Logs title, priority, audience, publish_at, expires_at (dirty only).
- **AnnouncementRead** — `announcement()`, `user()`.
- **Event** — `BelongsToInstitution, HasFactory, HasPublicUuid, LogsActivity, SoftDeletes`; `organizer()` (withTrashed),
  `space()`, `registrations()`, `activeRegistrations()`; scopes `published()`, `upcoming()` (ends_at > now), `public()`;
  `isFull()` (registered count ≥ capacity), `seatsLeft(): ?int`, `registrationOpen(): bool` (published, not started,
  before deadline), `hasEnded()`, `safeDescription()`. Logs title, status, starts_at, ends_at, capacity, is_public.
- **EventRegistration** — `HasFactory, HasPublicUuid`; `event()`, `user()`, `checker()`; `creating`: `ticket_code =
  Str::random(32)`; scopes `registered()`, `waitlisted()`, `active()`; `isCheckedIn()`.
- **Initiative** — `BelongsToInstitution, HasFactory, HasPublicUuid, LogsActivity, SoftDeletes`; `supervisor()`
  (withTrashed), `causes()` (BelongsToMany `cause_initiative`), `sessions()` (by starts_at), `volunteers()` (HasMany
  InitiativeVolunteer), `activeVolunteers()`, `hours()`; `slotsLeft(): ?int`, `safeDescription()`.
- **InitiativeSession** — `initiative()`. **InitiativeVolunteer** — `initiative()`, `user()`, `remover()`; scope `active()`.
- **VolunteerHour** — `BelongsToInstitution, HasFactory, HasPublicUuid`; `initiative()`, `user()`, `session()`,
  `reviewer()`; scopes `pending()`, `approved()`; `creating`: institution from the initiative.

Factories: `ConversationFactory` (`direct(User, User)`, `group(User $owner, iterable $members)`), `MessageFactory`,
`AnnouncementFactory` (`national()`, `forSpace(Space)`, `urgent()`, `scheduled()`, `expired()`, `requiringAck()`),
`EventFactory` (`published()`, `online()`, `public()`, `full()`, `past()`, `withCapacity(int)`),
`EventRegistrationFactory` (`waitlisted()`, `cancelled()`, `checkedIn()`), `InitiativeFactory` (`open()`, `completed()`),
`InitiativeSessionFactory`, `InitiativeVolunteerFactory`, `VolunteerHourFactory` (`approved()`, `rejected()`).

---

## 5. Access

### 5.1 Who uses what (`FeatureSettings` flag must be on)
| | student | teacher | institution_admin | admin | partner |
|---|---|---|---|---|---|
| Messages page | ✓ | ✓ | ✓ (/admin) | ✓ (/admin) | — |
| Notification centre + settings | ✓ | ✓ | ✓ | ✓ | ✓ |
| Announcements page (read) | ✓ | ✓ | — | — | — |
| Announcement resource | — | ✓ own | ✓ perm | ✓ perm | — |
| Events / volunteering pages (participate) | ✓ | ✓ | — | — | — |
| Event / initiative resources (organise) | — | ✓ own | ✓ perm | ✓ perm | — |
| Calendar | ✓ | ✓ | ✓ | ✓ | — |

"Participant" = active user with an institution whose primary role is teacher or student (incl. staff/alumni), as Phase 4.

### 5.2 `App\Support\Messaging\MessagingAccess` (core, complete, scoped singleton)
- `canUseMessaging(User)`: active, `messaging` flag on, primary role in admin/institution_admin/teacher/student.
- `canStartWith(User $from, User $to)`: both can use messaging, `$from ≠ $to`, not blocked either way, and:
  admin (national) → anyone; admin/institution_admin with an institution → anyone of that institution; teacher → any
  teacher/student/institution admin of the same institution; student → same institution and (`to` is an admin/
  institution admin of that institution) or (`to` teacher and (shares context or `to.profile.open_inbox`)) or (`to`
  student and `students_can_message_students` and shares context).
- `sharesContext(User, User)`: both active members of one space, or both active registrants/organiser of one
  non-cancelled event, or both active volunteers/supervisor of one initiative.
- `isBlocked(User $a, User $b)` (either direction, memoised).
- `messageableUsersQuery(User $from, ?string $search = null): Builder<User>` — same meaning as `canStartWith` (a test
  compares both over the fixture); limited to 20 by callers.

### 5.3 Policies (core, complete; registered in `CampusServiceProvider`)
`same` = `sameInstitution`; `participant` as §5.1; `organiser panel` = teacher participant.
- **ConversationPolicy**: `viewAny` = canUseMessaging; `view` = active participant; `create` = canUseMessaging;
  `send` = view && (group || other participant active && !blocked); `manage` (rename, add, remove) = group && participant
  is_admin; `leave` = group && view; writes on others false.
- **MessagePolicy**: `view` = view(conversation) && visibleTo; `update` = isEditableBy && send(conversation);
  `deleteForEveryone` = sender && !trashed; `deleteForMe` = view; `report` = view && !sender && !trashed;
  `adminRemove` = `Resolve:ContentReport` && same.
- **ConversationParticipantPolicy**, **UserBlockPolicy** (`viewAny`/`view` own; writes via services),
  **NotificationPreferencePolicy** (own), **AnnouncementReadPolicy** (`view` = viewReadReport(announcement)),
  **EventRegistrationPolicy** (`view` = own || checkIn(event)), **InitiativeSessionPolicy**,
  **InitiativeVolunteerPolicy** (`view` delegates to parent `view`; writes false).
- **AnnouncementPolicy**: `viewAny` = `ViewAny:Announcement` || teacher participant; `view` = (permission && (same ||
  national)) || author || (active && `AnnouncementTargeting::includes`); `create` = `Create:Announcement` || (teacher
  participant && moderates ≥ 1 space); `update`/`delete` = (permission && (same || canManageShared)) || author;
  `restore`/`forceDelete` = permission && same; `deleteAny` = `DeleteAny:Announcement`; `acknowledge` = view (as
  audience) && requires_acknowledgement; `viewReadReport` = update.
- **EventPolicy**: `viewAny` = `ViewAny:Event` || participant; `view` = same && (`View:Event` || organiser || (published
  && participant)); `create` = `Create:Event` || teacher participant; `update`/`delete` = same && (`Update:Event`/
  `Delete:Event` || organiser); `restore`/`forceDelete` = same && permission; `register` = participant && same &&
  registrationOpen && !organiser; `cancelRegistration` = own active registration && !started; `checkIn` = update &&
  published; `exportAttendance` = update.
- **InitiativePolicy**: as EventPolicy with supervisor; `signUp` = participant && same && open && slots left && !supervisor;
  `withdraw` = active volunteer; `logHours` = active volunteer && `acceptsHours`; `reviewHours` = update.
- **VolunteerHourPolicy**: `view` = own || reviewHours(initiative); `update`/`delete` = own && pending; `review` =
  reviewHours && pending && reviewer ≠ owner.

### 5.4 Permissions (core; `config/asr-permissions.php` groups `communication` and `activities` after `community`)
`communication`: `ViewAny/View/Create/Update/Delete/Restore/ForceDelete/DeleteAny:Announcement`,
`View:ManageMessagingSettings`. `activities`: same eight for `Event` and `Initiative`.
Roles: admin all; institution_admin all but `View:ManageMessagingSettings`; teacher, student, partner, media_cell none.
Shield: `resources.manage` += `App\Filament\Shared\Resources\{Announcements\AnnouncementResource,Events\EventResource,
Initiatives\InitiativeResource}` (8 abilities); `pages.exclude` += every page of §8.1. Labels in `lang/*/asr.php`.
`PermissionsMatrixCommand`: group titles + business-rule lines (P56-B, P56-D, teachers-own); regenerate
`docs/permissions.md`; update the expected group list in `tests/Feature/Core/RolesAndPermissionsTest.php`;
`CrossModuleConsistencyTest` green at the end of stage 0.

---

## 6. Services (`final`, stateless, injected; writes `Gate::forUser($actor)->authorize()`, `DB::transaction`, business
refusals throw the domain exception with a translated message; pages catch it → danger notification; rate limits via
`RateLimiter::attempt` key `<domain>:{bucket}:{id}`)

**Core-complete**: `Messaging\MessagingAccess`, `Messaging\MessagingException`, `Notifications\NotificationPreferences`,
`Notifications\PreferenceAwareMail` (see §9), `Announcements\AnnouncementTargeting`, `Events\EventsException`,
`Volunteering\VolunteeringException`, `Calendar\CalendarEntry`, `Campus\CampusUrls`, the four erasers' wiring.

```php
// core, complete — app/Support/Notifications
final class NotificationPreferences {
    public function wantsMail(User $user, NotificationCategory $category): bool; // locked → true; row ?? mailDefault(); false if inactive/unverified
    public function set(User $user, NotificationCategory $category, bool $mail): void; // locked ignored
    /** @return array<string, bool> */ public function all(User $user): array;    // category value => mail
}
// core, complete — app/Support/Announcements
final class AnnouncementTargeting {
    public function includes(User $user, Announcement $announcement): bool;
    public function audienceQuery(Announcement $announcement): Builder;          // Builder<User>: active, in institution (any if national), matching audience
    public function visibleTo(User $user): Builder;                              // Builder<Announcement>: active, targeting the user (≡ includes; tested)
}
// core, complete — app/Support/Campus
final class CampusUrls { // panel-aware (student/teacher/admin), null when the recipient cannot open it
    public function conversation(Conversation $c, User $u): ?string;  public function announcement(Announcement $a, User $u): ?string;
    public function event(Event $e, User $u): ?string;                public function initiative(Initiative $i, User $u): ?string;
    public function notificationCenter(User $u): string;
}
final readonly class CalendarEntry { // app/Support/Calendar
    public function __construct(public CalendarEntryKind $kind, public string $title, public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt, public ?string $location, public ?string $url) {}
}
```

**Track-owned** (core ships exact signatures; reads return safe empty values, writes throw
`LogicException('Phase 5/6: <track>')`):

```php
// p5-messaging — app/Support/Messaging
final class ConversationService {
    public function startDirect(User $from, User $to): Conversation;                 // reuses direct_key; reactivates a left row
    public function createGroup(User $owner, string $title, iterable $members): Conversation; // each canStartWith; ≤ group_max_participants
    public function rename(User $actor, Conversation $c, string $title): void;
    public function addParticipants(User $actor, Conversation $c, iterable $users): int;
    public function removeParticipant(User $actor, Conversation $c, User $user): void;
    public function leave(User $user, Conversation $c): void;                        // last admin leaving promotes the oldest member
    public function clearForMe(User $user, Conversation $c): void;                   // cleared_before_id = last id
    public function markRead(User $user, Conversation $c): void;
}
final class MessageService {
    public function send(User $sender, Conversation $c, ?string $body, array $files = []): Message; // body or files required; touches last_message_at
    public function edit(User $sender, Message $m, string $body): Message;
    public function deleteForEveryone(User $sender, Message $m): void;
    public function deleteForMe(User $user, Message $m): void;
    public function report(User $reporter, Message $m, ReportReason $reason, ?string $details = null): ContentReport;
    public function adminRemove(User $actor, Message $m, ?string $note = null): void; // + marks its open reports actioned
}
final class BlockService {
    public function block(User $blocker, User $blocked): void; public function unblock(User $blocker, User $blocked): void;
    /** @return Collection<int, User> */ public function blockedBy(User $blocker): Collection;
}
final class ConversationQuery {
    public function inbox(User $user, ?string $search = null): Builder;              // Builder<Conversation>, active participation, last_message_at desc, eager latestMessage + users
    public function thread(User $user, Conversation $c, ?int $beforeId = null): Collection; // page_size visible messages, ascending
    public function unreadCount(User $user, Conversation $c): int;
    public function unreadConversationCount(User $user): int;                        // nav badge, memoised per request
}
// p5-announcements — app/Support/Announcements
final class AnnouncementService {
    public function create(User $author, array $data): Announcement;   // teacher → audience space forced, institution = author's
    public function update(User $actor, Announcement $a, array $data): Announcement; // audience locked once notified
    public function delete(User $actor, Announcement $a): void;
    public function dispatchDue(): int;                                // due & notified_at null → AnnouncementPublished to audience (chunked), sets notified_at
    public function markRead(User $user, Announcement $a): void;      // idempotent
    public function acknowledge(User $user, Announcement $a): void;
    /** @return array{audience: int, read: int, acknowledged: int} */ public function readSummary(Announcement $a): array;
    public function pendingAcknowledgementQuery(Announcement $a): Builder; // Builder<User>: audience without acknowledged_at
}
// p6-events — app/Support/Events
final class EventService {
    public function create(User $organiser, array $data): Event;  public function update(User $actor, Event $e, array $data): Event;
    public function publish(User $actor, Event $e): void;         public function cancel(User $actor, Event $e): void; // notifies active registrants
    public function delete(User $actor, Event $e): void;
}
final class RegistrationService {
    public function register(User $user, Event $e): EventRegistration;           // registered | waitlisted | EventsException(full)
    public function cancel(User $user, Event $e): void;                           // + promoteNext
    public function promoteNext(Event $e): ?EventRegistration;                    // + WaitlistPromoted
    public function checkIn(User $organiser, Event $e, string $ticketCode): EventRegistration; // waitlisted/cancelled/other event → exception; second time → exception "already"
    public function undoCheckIn(User $organiser, EventRegistration $r): void;
    public function sendDueReminders(): int;                                      // starts within reminder_hours & reminder_sent_at null
}
final class EventTicketQr { public function svg(EventRegistration $r): string; } // new QRCode(new QROptions(['outputBase64' => false]))->render(url)
final class AttendanceExport { public function stream(Event $e): StreamedResponse; } // UTF-8 BOM CSV: name, e-mail, status, registered at, checked in at
// p6-volunteering — app/Support/Volunteering
final class InitiativeService {
    public function create(User $supervisor, array $data): Initiative; public function update(User $actor, Initiative $i, array $data): Initiative;
    public function delete(User $actor, Initiative $i): void;
    public function addSession(User $actor, Initiative $i, array $data): InitiativeSession;
    public function removeSession(User $actor, InitiativeSession $s): void;
    public function signUp(User $user, Initiative $i): InitiativeVolunteer;  public function withdraw(User $user, Initiative $i): void;
    public function removeVolunteer(User $actor, InitiativeVolunteer $v): void;
}
final class VolunteerHoursService {
    public function log(User $user, Initiative $i, array $data): VolunteerHour;   // worked_on, hours, description, initiative_session_id
    public function update(User $user, VolunteerHour $h, array $data): VolunteerHour; public function delete(User $user, VolunteerHour $h): void;
    public function approve(User $reviewer, VolunteerHour $h): void;              public function reject(User $reviewer, VolunteerHour $h, string $note): void;
    public function approveMany(User $reviewer, iterable $hours): int;
    public function approvedTotal(User $user): float;                              // institution-scoped
}
final class CalendarFeed { // app/Support/Calendar
    /** @return Collection<int, CalendarEntry> */
    public function entriesFor(User $user, CarbonImmutable $from, CarbonImmutable $to): Collection; // organised (non-cancelled), registered (active, published), sessions of active volunteering/supervised initiatives; sorted
}
```

---

## 7. Content and files
- Announcement bodies and event/initiative descriptions: Filament `RichEditor` (`fileAttachments(false)`, Phase 4 post
  toolbar without mentions), sanitised with `ContentSanitizer::sanitize()` on save and `safe*()` on output; plain length
  checked with `RichTextMaxLength`. Message bodies are plain text (escaped, `nl2br`), links not auto-linked.
- Private files on disk `local` through authorised routes (Phase 4 `CommunityFileController` pattern: media by `uuid`,
  model type + collection checked, parent loaded through the scoped query, 404 unless allowed, `$media->toResponse()` +
  `X-Content-Type-Options: nosniff`, `throttle:<limiter>`).

---

## 8. Panels and routes

### 8.1 Pages (`App\Filament\Shared\Pages\…`; owner builds; core ships stubs)
| Class (owner) | Slug → route name | Panels (canAccess) | Nav (label ar · icon · sort) |
|---|---|---|---|
| `Messaging\Messages` (p5-messaging) | `messages` → `messages`, `#[Url] c` (conversation uuid) | student, teacher, admin + canUseMessaging | «الرسائل» · OutlinedChatBubbleOvalLeftEllipsis · 4 (admin group Communication); badge = unread conversations |
| `Notifications\NotificationCenter` (p5-notifications) | `notifications` | all four | hidden; user-menu item «الإشعارات» |
| `Notifications\NotificationSettings` (p5-notifications) | `notifications/settings` | all four | hidden; user-menu item «إعدادات الإشعارات» |
| `Announcements\Announcements` (p5-announcements) | `announcements`, `#[Url] a` | student, teacher | «الإعلانات» · OutlinedMegaphone · 5; badge = unacknowledged |
| `Events\Events` (p6-events) | `events` (tabs upcoming / mine / past) | student, teacher | «الفعاليات» · OutlinedCalendarDays · 6 |
| `Events\ViewEvent` (p6-events) | `events/{event}` | student, teacher, admin (view) | hidden |
| `Events\EventCheckIn` (p6-events) | `events/{event}/check-in`, `#[Url] code` | teacher, admin + `checkIn` | hidden |
| `Volunteering\Volunteering` (p6-volunteering) | `volunteering` (tabs open / mine / my hours; total stat) | student, teacher | «التطوع» · OutlinedHandRaised · 7 |
| `Volunteering\ViewInitiative` (p6-volunteering) | `volunteering/{initiative}` | student, teacher | hidden |
| `Calendar\Calendar` (p6-volunteering) | `calendar`, `#[Url] month` (Y-m), `#[Url] view` (month/list) | student, teacher, admin | «التقويم» · OutlinedCalendar · 8 (admin group Activities) |

Pages with a `{record}` bind by UUID through the scoped query, 404 unless `can('view')`; every Livewire method
re-resolves its target by UUID and authorises again (never trust arguments). Views: single root, `x-filament::*`
components, logical utilities, mirrored directional icons, `aria-live="polite"` on the thread.
- **Messages**: two columns (list / thread; one column with a back button on mobile); new conversation action (user picker
  over `messageableUsersQuery`, 1:1 or group with title); thread with "load older", composer (textarea + `FileUpload`
  multiple, private, MIME/size from config/settings), per-message menu (edit, delete for me/everyone, report), header menu
  (rename, participants add/remove, leave, clear, block/unblock for 1:1); blocked state banner.
- **NotificationCenter**: paginated `$user->notifications()` (20), filter unread/all + category (`data->viewData->category`),
  item click marks read and follows the first action URL, "mark all as read", delete read older than 90 days (button).
- **NotificationSettings**: one toggle per category (locked category disabled + help); teachers also «صندوق رسائل مفتوح
  للطلبة» (`user_profiles.open_inbox`).
- **Announcements**: active targeted list (urgent first, then newest), detail panel (`safeBody`, attachments), opening one
  calls `markRead`; «اطّلعت عليه» button when acknowledgement is required.
- **ViewEvent**: details, seats left, register / join waitlist / cancel; registered user sees ticket (QR SVG + code);
  organisers see attendees count, check-in link, export link.
- **EventCheckIn**: code input (prefilled from `?code=`), confirm → `checkIn`, result banner, live list of checked-in /
  remaining with undo (mobile-first layout).
- **Volunteering / ViewInitiative**: causes badges, sessions, slots, sign up / withdraw, "log hours" form (date, hours,
  session, description), own hours with status.
- **Calendar**: month grid (7 columns, week starting Saturday for `ar`, Monday otherwise; `start` alignment), prev/next/
  today, list view grouped by day; entries coloured by kind and linked.

### 8.2 Resources (`App\Filament\Shared\Resources\…`, registered in Admin and Teacher panel providers by core)
- **AnnouncementResource** (p5-announcements; admin group Communication sort 10; teacher nav sort 9 «إعلاناتي»): table
  title, priority, audience, institution (`InstitutionFields`, admin only), publish/expiry, status (scheduled/active/
  expired), acknowledged/audience; form title, body, priority, audience + dependent fields (roles multi, faculty,
  department filtered by faculty, levels multi, space limited to moderated spaces for teachers), requires_ack, publish_at,
  expires_at (> publish_at), attachments (`SpatieMediaLibraryFileUpload` local/private); view page with read report
  (summary + table of the audience with read/acknowledged columns, filter "not acknowledged"). Teacher query = author is
  me. Through `AnnouncementService`.
- **EventResource** (p6-events; admin group Activities sort 10; teacher «فعالياتي» sort 10): table title, type, starts,
  format, status, registered/capacity, waitlist; form per §3 (location/link required by format, ends > starts, deadline ≤
  starts); actions publish, cancel, check-in page, export; relation manager **Registrations** (status filter, check in /
  undo, remove = cancel). Teacher query = organiser is me.
- **InitiativeResource** (p6-volunteering; admin group Activities sort 20; teacher «مبادراتي» sort 11): form title,
  causes (multi, active causes), description, location, dates, slots, status, supervisor (admin: active teachers of the
  institution); relation managers **Sessions**, **Volunteers** (remove), **Hours** (pending first; approve, reject with
  note, bulk approve). Teacher query = supervisor is me.
- **ManageMessagingSettings** (p5-messaging; `App\Filament\Admin\Pages\Settings`, `AsrSettingsPage`, group Settings sort
  70, key `messaging`): `attachment_max_kb` 512–20480, `students_can_message_students`.

### 8.3 Dashboard widgets (`App\Filament\Shared\Widgets`, added to student and teacher `Dashboard::getWidgets()` by core)
`ActiveAnnouncements` (p5-announcements; latest `dashboard_limit` active targeted, unacknowledged marked),
`UpcomingEvents` (p6-events; next 3 registered/organised), `VolunteerHoursStat` (p6-volunteering; approved total +
pending). Each `canView()` checks its feature flag.

### 8.4 Routes (core adds them; controllers owned as noted)
In the `auth` group of `routes/web.php`:
- `GET /messages/files/{media}` → `Messaging\MessageFileController` (p5-messaging), `messaging.files.show`,
  `throttle:messaging-files`.
- `GET /announcements/files/{media}` → `Announcements\AnnouncementFileController` (p5-announcements),
  `announcements.files.show`, `throttle:announcement-files`.
- `GET /events/check-in/{code}` → `Events\TicketCheckInController` (p6-events), `events.check-in`: registration by code
  (unscoped lookup, then 404 unless `checkIn` on its event) → redirect to `EventCheckIn::getUrl(['event' => uuid, 'code' =>
  code], panel: teacher|admin)`.
- `GET /events/{event}/attendance` → `Events\AttendanceExportController` (p6-events), `events.attendance`, `exportAttendance`.
Public (inside `LocalizedRoutes::register` in the `institution.public` group): `GET /events` →
`PublicSite\PublicEventController@index` (p6-events), name `events.index`, Inertia page `events/Index` (Vue,
`PublicLayout`, cards: title, date, format, place, seats left, "log in to register" → `/login`).
Limiters (core, `CampusServiceProvider`): `messaging-files`, `announcement-files` (per user, per minute from config).

### 8.5 Console (`routes/console.php`, core adds)
`Schedule::command('announcements:dispatch')->everyFiveMinutes()->withoutOverlapping()` (command p5-announcements,
`App\Console\Commands\DispatchAnnouncements`), `Schedule::command('events:send-reminders')->hourly()
->withoutOverlapping()` (p6-events, `SendEventReminders`).

---

## 9. Notifications

**Infrastructure (core, complete)** — `App\Notifications\Contracts\CategorisedNotification` (`public static function
category(): NotificationCategory`) and trait `App\Notifications\Concerns\SendsByPreference`:
- `via(object $notifiable): array` → `['database']` + `'mail'` when `$notifiable` is a `User` and
  (`$this->forcesMail()` || `NotificationPreferences::wantsMail($notifiable, static::category())`).
- `toDatabase(object $notifiable): array` → `$this->toFilament($notifiable)` with `viewData.category` merged, then
  `getDatabaseMessage()`.
- `toMail(object $notifiable): MailMessage` → `PreferenceAwareMail::fromFilament(FilamentNotification, User)`: subject =
  title, line = body (plain), first action as button (absolute URL), footer line «يمكنك تغيير تفضيلات البريد من إعدادات
  الإشعارات» with `CampusUrls::notificationCenter`. Classes may override `toMail` (account mails keep theirs).
- abstract `toFilament(object $notifiable): FilamentNotification`; `protected function forcesMail(): bool` (false).
All new notifications: `ShouldQueue`, `afterCommit()`, `#[DeleteWhenMissingModels]`, recipient's locale (User is
`HasLocalePreference`), never the actor, `shouldSend()` re-checks visibility, user text escaped with `e()`, action URL from
`CampusUrls`, `viewData` with target UUID (+ `actor_uuid`).

| Class (`app/Notifications/…`) | Owner | Category | Recipients |
|---|---|---|---|
| `Announcements\AnnouncementPublished` | p5-announcements | announcements (urgent forces mail) | audience |
| `Events\EventRegistrationConfirmed` | p6-events | events | registrant (registered / waitlisted text) |
| `Events\WaitlistPromoted` | p6-events | events | promoted registrant |
| `Events\EventReminder` | p6-events | events | registered (not waitlisted) |
| `Events\EventCancelled` | p6-events | events | active registrants |
| `Volunteering\VolunteerHoursSubmitted` | p6-volunteering | volunteering | supervisor |
| `Volunteering\VolunteerHoursReviewed` | p6-volunteering | volunteering | volunteer |
| `Volunteering\VolunteerSignedUp` | p6-volunteering | volunteering | supervisor |

**Existing notifications routed through preferences (p5-notifications)**: the 8 `Community\*` → `community` (implement
the contract, use the trait, rename their builder to `toFilament`, behaviour otherwise unchanged);
`Auth\NewTeacherAwaitingApproval`, `PublicSite\NewContactMessage`, `Partners\NewPartnerApplication` (to staff users) →
`administration`; `Admin\TeacherAccountApproved/Rejected`, `Members\MemberGraduated` → `account` (keep their own
`toMail`). Untouched: `QueuedResetPassword`, `QueuedVerifyEmail`, `NewsletterConfirmation`, partner-applicant mails
(`PartnerApplicationReceived/Approved/Rejected`: notifiable may not be a user, mail-only transactional). Existing tests of
those classes are adjusted by p5-notifications only where `via()` changed. `PurgeDeletedAccount::NOTIFICATIONS_ABOUT_THE_ACCOUNT`
gains `VolunteerHoursSubmitted`, `VolunteerSignedUp` (core).

---

## 10. Privacy and audit (core wires; tracks fill)
Erasers (`eraseMember(User): void`, `exportMember(User): array`), called by core from `PurgeDeletedAccount::purge()`
(before `forceDelete()`) and `ExportPersonalData` (keys `messaging`, `announcements`, `events`, `volunteering`):
`Messaging\MessagingEraser` (p5-messaging), `Announcements\AnnouncementEraser` (p5-announcements: reads; authored
announcements keep `author_id` null), `Events\EventEraser` (p6-events: registrations; organised events keep
`organizer_id` null), `Volunteering\VolunteeringEraser` (p6-volunteering). `NotificationPreference` rows cascade.
`ActivityPresenter`: SUBJECT_TYPES += Announcement, Event, Initiative (title = title; resources of §8.2); update its test.
Volunteer hour reviews: manual `activity()` on the Initiative, events `hours_approved`, `hours_rejected`
(`properties.hour_uuid`), labels `admin.activities.events.*` (core adds labels). Nothing logged for messages.

---

## 11. Translations
ar (default), fr, en, identical keys; natural MSA; unit before a varying number («المقاعد المتبقية: :count», «الساعات
المعتمدة: :hours»); no hardcoded UI text; public Vue strings through the existing `resources/js/i18n` mechanism (p6-events
verifies how Phase 3 pages load them).
- New files (core creates each with one real key per locale; the named track owns them afterwards): `messaging.php`
  (p5-messaging), `notifications.php` (p5-notifications; core keys `categories_help.*`, `mail.footer`),
  `announcements.php` (p5-announcements), `events.php` (p6-events), `volunteering.php` and `calendar.php`
  (p6-volunteering), `campus.php` (core: `errors.*` shared — rate_limited, feature_off).
- Core edits: `enums.php`, `models.php` (every §4 model + attributes), `navigation.php`, `asr.php`, `admin.php`,
  `settings.php` (`pages.messaging`, `groups.messaging`). Tracks needing a key in a core file ask core/the integrator.

---

## 12. Demo seed (`DemoUserSeeder::ENVIRONMENTS` only; unrestricted; logging off; idempotent; deterministic; models/
factories only, no notifications; Arabic text). Core adds the four stub seeders to the demo block of `DatabaseSeeder`.
- `DemoMessagingSeeder` (p5-messaging): `student@`↔`teacher@` 1:1 (8 messages, 1 PDF attachment), a group «فريق حملة
  التشجير» (teacher@ + 4 students, 12 messages, 1 edited, 1 deleted), unread for `student@`; `teacher@` open inbox on.
- `DemoAnnouncementSeeder` (p5-announcements): 1 national urgent with acknowledgement, 1 institution (faculty), 1 space
  announcement by `teacher@`, 1 scheduled, 1 expired; reads/acks for some students.
- `DemoEventSeeder` (p6-events): 4 events (public on-site workshop with capacity 20 and waitlist, online conference,
  full field action with 2 waitlisted, past event with check-ins); `student@` registered with a ticket.
- `DemoVolunteeringSeeder` (p6-volunteering): 3 initiatives linked to causes («تنظيف واحة غرداية», «دعم محو الأمية»,
  «حملة تشجير الحرم الجامعي») with sessions, volunteers, hours (approved/pending/rejected); `student@` total > 0.

---

## 13. Tests (Pest; `tests/Feature/Campus/<Track>/…`; narrow runs with `VIEW_COMPILED_PATH=/tmp/asr-views-<label>`)
Fixture (core) `Tests\Feature\Campus\Support\CampusWorld::create()`: institutions A and B each with institution admin,
2 teachers (one open inbox), 3 students (one sharing a space with teacher 1, one sharing nothing, one blocked by
teacher 1), partner; national admin; a space, a published event with registrations, an open initiative with a volunteer;
built unrestricted.
- **core**: schema; models (institution copy, `visibleTo`, `directKey`, ticket code); `MessagingAccess` rule matrix +
  `messageableUsersQuery` ≡ `canStartWith`; `AnnouncementTargeting` (each audience, national, expiry/schedule, `visibleTo`
  ≡ `includes`); policy matrix (ability × role × ownership × institution); `NotificationPreferences` defaults/locked/
  unverified; `SendsByPreference` via/toDatabase/toMail with a test notification; permissions/Shield/matrix; `CampusUrls`;
  every §8.1 page: 200 allowed, 403 wrong panel/role/flag off, 404 other institution; eraser wiring.
- **p5-messaging**: start direct (dedupe) / group (cap 50, rules per member), send text/files (MIME, size setting),
  edit window, delete for me/everyone, clear, leave + admin promotion, block both directions, report → queue entry and
  admin remove/dismiss, unread counts/badge, download route (participant 200, others 404, deleted-for-me 404), rate
  limits, cross-institution refusals, settings page (national only), page interactions, query count of an inbox page.
- **p5-notifications**: centre list/filter/mark read/all, settings save + locked, each converted notification still
  delivered to the database and mails only when preferred, category stored, other panels.
- **p5-announcements**: CRUD per role (teacher → own spaces only, national only by national admin), validation, dispatch
  (due, once, scheduled skipped, audience exact, urgent forces mail), read/ack, read report counts + pending list,
  dashboard widget, page, attachments route, isolation, command.
- **p6-events**: CRUD + publish/cancel, register/waitlist/full/deadline/organiser refusal, cancel + promotion, check-in
  (code, QR route redirect, wrong event, waitlisted, twice, undo, non-organiser 404), export CSV (BOM, columns, 403),
  reminders once, notifications, public `/events` (+ fr/en) lists only public published upcoming of the public
  institution, module nav availability, featured provider shape, isolation.
- **p6-volunteering**: initiatives CRUD + causes, sessions, sign-up/slots/withdraw/remove, hours log validation (cap,
  future, dates, not volunteer), approve/reject/bulk, immutability, total, widget, calendar feed (kinds, range, cancelled
  excluded) and page (month navigation, list view), isolation.

---

## 14. File ownership (no overlap; shared files: small `Edit`s only, re-read just before editing)

**p56-core (stage 0, blocking)** — enums of §2; all migrations of §3 + the settings migration; models, factories,
policies of §4–5; `app/Providers/CampusServiceProvider.php` (policies, scoped `MessagingAccess`, limiters);
`app/Settings/MessagingSettings.php`; core-complete classes of §6 (`app/Support/{Messaging/MessagingAccess,
Messaging/MessagingException,Notifications/*,Announcements/AnnouncementTargeting,Events/EventsException,
Volunteering/VolunteeringException,Calendar/CalendarEntry,Campus/CampusUrls}.php`); `app/Notifications/Contracts/
CategorisedNotification.php`, `app/Notifications/Concerns/SendsByPreference.php`; `lang/*/campus.php`;
`tests/Feature/Campus/{Core,Support}/**`. Shared edits: `bootstrap/providers.php`, `config/{asr,settings,asr-permissions,
filament-shield}.php`, `routes/web.php`, `routes/console.php`, `app/Providers/Filament/{AdminPanelProvider,
TeacherPanelProvider}.php` (`->resources([...])`), `app/Filament/Concerns/ConfiguresAsrPanel.php` (2 user-menu items),
`app/Filament/{Student,Teacher}/Pages/Dashboard.php` (`getWidgets()` lines), `app/Models/UserProfile.php` (open_inbox
fillable/cast), `lang/*/{enums,models,navigation,asr,admin,settings}.php`, `PermissionsMatrixCommand.php` +
`docs/permissions.md`, `ActivityPresenter.php`, `PurgeDeletedAccount.php`, `ExportPersonalData.php`,
`database/seeders/DatabaseSeeder.php`, `tests/Feature/Core/RolesAndPermissionsTest.php`,
`tests/Feature/Admin/ActivityPresenterTest.php`. Plus every stub of §15 (owned by the named track from stage 1).

**p5-messaging** — `app/Support/Messaging/{ConversationService,MessageService,BlockService,ConversationQuery,
MessagingEraser}.php`; `app/Filament/Shared/Pages/Messaging/**`; `app/Filament/Admin/Pages/Settings/
ManageMessagingSettings.php`; `app/Http/Controllers/Messaging/**`; `resources/views/filament/messaging/**`;
`lang/*/messaging.php`; `database/seeders/DemoMessagingSeeder.php`; `tests/Feature/Campus/Messaging/**`. Edits (Message
target branch only): `app/Filament/Admin/Resources/ContentReports/{Actions/ContentReportActions,Tables/
ContentReportsTable,Schemas/ContentReportInfolist}.php`, `lang/*/moderation.php` (new keys only), Phase 4 report-queue
tests only if a shared helper changes.

**p5-notifications** — `app/Filament/Shared/Pages/Notifications/**`; `resources/views/filament/notifications/**`;
`lang/*/notifications.php` (after core's keys); `tests/Feature/Campus/Notifications/**`. Edits: the 14 existing
notification classes of §9 and their existing tests (only where `via()`/method names changed).

**p5-announcements** — `app/Support/Announcements/{AnnouncementService,AnnouncementEraser}.php`;
`app/Filament/Shared/Resources/Announcements/**`; `app/Filament/Shared/Pages/Announcements/**`;
`app/Filament/Shared/Widgets/ActiveAnnouncements.php`; `app/Http/Controllers/Announcements/**`;
`app/Console/Commands/DispatchAnnouncements.php`; `app/Notifications/Announcements/**`;
`resources/views/filament/announcements/**`; `lang/*/announcements.php`; `database/seeders/DemoAnnouncementSeeder.php`;
`tests/Feature/Campus/Announcements/**`.

**p6-events** — `app/Support/Events/{EventService,RegistrationService,EventTicketQr,AttendanceExport,EventEraser,
PublicEventsProvider}.php` (provider registered with `FeaturedContent::extend(FeaturedContent::EVENTS, …)` in
`CampusServiceProvider` by core stub); `app/Filament/Shared/Resources/Events/**`; `app/Filament/Shared/Pages/Events/**`;
`app/Filament/Shared/Widgets/UpcomingEvents.php`; `app/Http/Controllers/Events/**`;
`app/Http/Controllers/PublicSite/PublicEventController.php`; `resources/js/pages/events/Index.vue`;
`app/Console/Commands/SendEventReminders.php`; `app/Notifications/Events/**`; `resources/views/filament/events/**`;
`lang/*/events.php`; `database/seeders/DemoEventSeeder.php`; `tests/Feature/Campus/Events/**`. Edits:
`config/asr.php` (`module_routes.events` only), `resources/js/i18n/messages/{ar,fr,en}.ts` or locale files (new
`events` keys only), sitemap only if Phase 3 lists module routes there.

**p6-volunteering** — `app/Support/Volunteering/{InitiativeService,VolunteerHoursService,VolunteeringEraser}.php`;
`app/Support/Calendar/CalendarFeed.php`; `app/Filament/Shared/Resources/Initiatives/**`;
`app/Filament/Shared/Pages/{Volunteering,Calendar}/**`; `app/Filament/Shared/Widgets/VolunteerHoursStat.php`;
`app/Notifications/Volunteering/**`; `resources/views/filament/{volunteering,calendar}/**`;
`lang/*/{volunteering,calendar}.php`; `database/seeders/DemoVolunteeringSeeder.php`; `tests/Feature/Campus/Volunteering/**`.

**Integrator (stage 2)** — `tests/Feature/Integration/Campus/**` (student messages a teacher sharing a space → teacher
replies → report → admin removes; announcement scheduled → dispatched → acknowledged → report counts; event full →
waitlist → cancel → promotion → QR check-in → export; initiative sign-up → hours → approval → dashboard total + calendar
entry; preference off → database only); `docs/architecture/phase-5-6-contract.md` (this file); `docs/decisions.md`
(ADR-082… + deviations); `CHANGELOG.md`; cross-track fixes; the gate.

Cross-track calls only through §6 signatures and §8 names. A change needed in another track's file → ask the orchestrator.

---

## 15. Stubs core creates before stage 1 (app bootable; core tests and the existing suite green)
1. Every track service of §6 with exact signatures (reads: empty builders `whereRaw('1 = 0')`, 0, empty collections, `''`
   SVG; writes: `LogicException`), the four erasers (no-op, `[]`), `PublicEventsProvider` (returns `[]`, registered).
2. Every §8.1 page (slug, route name, navigation, `canAccess`, `mount` + 404, `$view`) with a single-root translated
   placeholder view; `ManageMessagingSettings` with its two fields.
3. The three §8.2 resources with `Pages\{List,Create,Edit}` (+ `View` for announcements), empty table/form schema
   classes, registered in both panels; the three §8.3 widgets (`canView()` false until built).
4. Controllers of §8.4 returning 404 (public events page renders an empty list), routes and limiters; the two console
   commands (exit 0) and their schedule lines; the four demo seeders (empty `run()`), wired in `DatabaseSeeder`.
5. Lang skeletons; `CampusWorld`.
Core reports "stage 0 done" with the test command run, Pint/Larastan status and deviations.

---

## 16. Working rules and verified APIs
- PowerShell: `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run <cmd>`; env vars through a scratch bash script;
  edit via `\\wsl.localhost\Ubuntu\home\houdaifa\app\…`; `vendor/bin/pint --format agent <your files>`; Larastan level 6
  clean on your files. No `npm run build`, `migrate:fresh`, full suite (integrator only), installs, `config:cache`/
  `optimize`. Additive migrations. No throwaway files in the repo. App bootable after every write.
- Natural Arabic first, fr/en parity, RTL logical utilities, never trust Livewire arguments, no lazy loading (eager load +
  `withCount`), reuse `x-asr.*`, `InstitutionFields`, `ScopedRules`, `AsrSettingsPage`, `ContentSanitizer`.
- Verified: Filament `->databaseNotifications()` + 30 s polling already in `ConfiguresAsrPanel`; `Shared/Pages` discovered in
  every panel; `FeaturedContent::extend(slot, providerClass)` + `FeaturedContentProvider::items(locale, limit)` and the
  events item shape documented on `FeaturedNowPresenter::present()`; `Modules::available()` needs
  `module_routes.<feature>` + `Route::has`; `LocalizedRoutes::register(fn (Locale $l) => …)` names fr/en routes
  `fr.`/`en.`; chillerlan 5.0.5 `QROptions` defaults `outputType = MARKUP_SVG`, `outputBase64 = true` (set false);
  `User` implements `HasLocalePreference`; `BelongsToInstitution::institutionScopeIncludesShared()`; Phase 4 verified list
  (page slugs/route names, `#[Url]`, `#[Locked]`, `#[Renderless]`, `Media::toResponse()`, `SpatieMediaLibraryFileUpload`
  local/private, `DeleteWhenMissingModels`, `shouldSend()`, `MassPrunable`). To verify before use: registering one
  Resource class in two panels (`Panel::resources()`), `wire:poll.10s.visible` on a Filament page root, JSON-path
  `where('data->viewData->category', …)` on SQLite and MySQL, `Filament\Notifications\Notification::getDatabaseMessage()`
  array keys (`title`, `body`, `actions`), Filament `Stats` widget API.
