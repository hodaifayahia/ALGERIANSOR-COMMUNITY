# Phase 4 contract — Community (essentials only)

Binding contract for Phase 4 of the 12-phase roadmap (ROADMAP-12 replaces `docs/ROADMAP.md` at integration). Spec:
`docs/spec/master-prompt.md` §5.2, §5.17, §7.2–7.3; `master-prompt-2.md` §3.5; the roadmap row decides **what** is built.
Names, schemas, signatures and ownership are fixed; if something is impossible, implement the closest correct thing and
report it. Versions as in the Phase 3 contract; **no dependency is added**; APIs named here were checked in `vendor/`.

---

## 0. Scope

### 0.1 In scope
1. **Spaces** of one institution: access `open` / `request` / `invite`; name, description, rules, cover; owner, moderators,
   members; join, request (approve/reject), invite (accept/decline), leave.
2. **Clubs** = spaces of kind `club` with officer titles (president, secretary, treasurer) and membership requests;
   created by administrators. No annual report.
3. **Posts**: discussion, question (best answer), reflection, resource (link and/or files), poll (single/multi, optional
   deadline). Rich text sanitised server-side. Edit/delete own.
4. **Comments** on 2 levels (a reply to a reply attaches to its top-level comment). Edit/delete own.
5. **Reactions** like / insightful / support / celebrate (posts and comments, one per member per item), **@mentions**,
   **bookmarks**.
6. **Feed** tabs latest / popular this week / my spaces / saved; "load more"; polled "new posts" indicator.
7. **Teacher tools** (space owner/moderators): pin (max 3 per space), close/reopen comments.
8. **Moderation**: report → auto-hide after N open reports → admin queue; ar/fr banned-word filter (settings); mute
   (1 day/1 week/1 month) and ban per space; moderators hide/unhide/remove inline.
9. **Admin** (`/admin`, group Community): spaces resource (clubs, members, posts), reports queue, community settings.
10. Database notifications (Filament format) for mentions, replies, best answers, membership events.
11. Arabic demo seed (demo environments only).

### 0.2 Non-goals
Hashtags, "For you", follows, scheduled posts, sharing to another space, experience prompt, convert to announcement,
digest, slow mode, anonymous-poll toggle (all polls are anonymous), event-share posts, inline images/galleries, space chat,
WebSockets, e-mail/push and preferences (Phase 5), post search (Phase 9), analytics, moderation widget (navigation badge
only), ownership transfer from member panels, club annual report, the Phase 3 `testimonials.reflections` slot, API.

### 0.3 Decisions (integrator writes ADR-066… one per line)
- **P4-A Pages by inheritance**: abstract pages in `App\Filament\Shared\Community\Pages` (not a discovered folder), thin
  final subclasses per panel in `App\Filament\{Student,Teacher}\Pages\Community`; same URLs in both panels.
- **P4-B Institution scope**: `spaces`, `posts`, `comments`, `content_reports` carry `institution_id` + `BelongsToInstitution`;
  `space_members`, `reactions`, `bookmarks`, `poll_options`, `poll_votes` have none and are reached through a scoped parent.
  Post institution = its space's; comment = its post's; report = its target's.
- **P4-C Participants**: active members with an institution whose primary role is `teacher` or `student` (incl. staff and
  alumni) while `FeatureSettings::community` is on. Partners and administrators have no member UI; administrators manage in
  `/admin`. Member abilities are rule-based (membership + space role), not permissions (Phase 1 "teachers/students hold
  no permission" stays); admin abilities are Shield permissions (§5.3).
- **P4-D Rich text**: Filament `RichEditor` HTML, re-sanitised server-side by a strict sanitizer (§7) and again on output.
- **P4-E Mentions without a table**: normalised server-side (§7); edits notify only newly added mentions.
- **P4-F No WebSockets**: a `#[Renderless]` count of newer posts polled every 60 s; the list changes only on click.
- **P4-G Banned words block** (not mask), ar/fr normalisation, whole words with optional Arabic proclitics; the error never
  names the word.
- **P4-H Moderation**: auto-hide at `auto_hide_threshold` (3) open reports; any hide/remove by a moderator/admin marks the
  target's open reports `actioned`; unhiding an automatic hide dismisses them; every moderation event is audited.
- **P4-I Polls**: anonymous; vote changeable until close; results after voting, to author/moderators, to all once closed.
- **P4-J Best answer** = `comments.best_answer_at` (one per question; no circular FK).
- **P4-K Clubs**: offices are titles, powers come from the space role; clubs are created in `/admin` only.
- **P4-L Files**: attachments on the private `local` disk via an authorised download route; covers follow the Phase 3 image
  rule (private original, public re-encoded conversions).
- **P4-M Post types**: reflection = teachers; poll = teachers or the space's owner/moderators; others = any member.
- **P4-N Invisible = 404**: other institutions, invite-only spaces for non-members, banned members, hidden content for
  non-authors/non-moderators, posts of trashed spaces or soft-deleted authors.
- **P4-O Privacy**: the account purge erases community content (posts with files, comments, reactions, votes, bookmarks,
  memberships, reports); the personal-data export gains `community`; resolved reports pruned after 180 days; notifications
  carry `viewData.actor_uuid` so the purge removes those naming the member.
- **P4-P Onboarding step 3** lists up to 3 real open spaces of the member's institution, read-only ("join them from Community
  after the wizard"); amends ADR-033.

---

## 1. Existing interface used (never changed)
`BelongsToInstitution`, `CurrentInstitution::runUnrestricted`, `ChecksInstitution`, `HasPublicUuid`,
`HasPublicImageConversions`, `HasTranslatedLabel`, `NavigationGroup::Community`, `AsrSettingsPage`,
`FeatureSettings::valueOrDefault('community')`, `InstitutionFields`, `ScopedRules`, user factory states, Pest helpers,
`TwoInstitutions`, `PurgeDeletedAccount`, `ExportPersonalData`, `ActivityPresenter`, `DemoUserSeeder::ENVIRONMENTS`.
Panels already poll database notifications (30 s).

---

## 2. Enums (`app/Enums`, string-backed, `HasLabel` via `HasTranslatedLabel`, labels in `lang/*/enums.php`)

| Enum | Cases (value) | Extra |
|---|---|---|
| `SpaceKind` | Community community, Club club | HasIcon (OutlinedUserGroup, OutlinedFlag), HasColor |
| `SpaceAccess` | Open open, Request request, Invite invite | HasIcon (OutlinedGlobeAlt, OutlinedHandRaised, OutlinedLockClosed), HasColor, `description()` (`community.access_help.<value>`) |
| `SpaceRole` | Owner owner, Moderator moderator, Member member | HasColor, `canModerate()` (owner, moderator) |
| `SpaceMemberStatus` | Pending pending, Invited invited, Active active, Banned banned | HasColor |
| `ClubOffice` | President president, Secretary secretary, Treasurer treasurer | `order()` |
| `PostType` | Discussion discussion, Question question, Reflection reflection, Resource resource, Poll poll | HasIcon (OutlinedChatBubbleLeftRight, OutlinedQuestionMarkCircle, OutlinedLightBulb, OutlinedPaperClip, OutlinedChartBar), HasColor, `requiresTitle()` (all but discussion), `requiresBody()` (discussion, question, reflection), `allowsAttachments()` (all but poll) |
| `ReactionType` | Like like, Insightful insightful, Support support, Celebrate celebrate | HasIcon (OutlinedHandThumbUp, OutlinedLightBulb, OutlinedHeart, OutlinedSparkles) |
| `ReportReason` | Spam spam, Harassment harassment, Hate hate, Misinformation misinformation, Inappropriate inappropriate, Other other | — |
| `ReportStatus` | Open open, Dismissed dismissed, Actioned actioned | HasColor, `isOpen()` |
| `FeedTab` | Latest latest, Popular popular, MySpaces spaces, Saved saved | — |
| `MuteDuration` | Day 1d, Week 7d, Month 30d | `until(): CarbonImmutable` |

Arabic labels (core): فضاء / نادٍ · مفتوح / بطلب انضمام / بدعوة فقط · مسؤول الفضاء / منسّق / عضو («المشرف» stays reserved for
Phase 6) · بانتظار الموافقة / مدعوّ / عضو نشط / محظور · الرئيس / الكاتب العام / أمين المال · نقاش / سؤال / تأمّل / مورد /
استطلاع · إعجاب / مفيد / دعم / تهنئة · محتوى مزعج أو إعلاني / تحرّش أو تنمّر / خطاب كراهية / معلومات مضلّلة / محتوى غير لائق /
سبب آخر · بانتظار المراجعة / رُفض دون إجراء / عولج · الأحدث / الأكثر تفاعلًا هذا الأسبوع / فضاءاتي / المحفوظات · يوم واحد /
أسبوع واحد / شهر واحد.

---

## 3. Schema (core; `2026_11_19_4000NN_*`; every FK column has its own index)

| Table | Columns | Indexes / FKs |
|---|---|---|
| `spaces` (soft deletes) | id, uuid unique, institution_id FK, kind string(20) default community, access string(20) default open, name string(120), description text null, rules text null, created_by FK users null nullOnDelete, timestamps | (institution_id, kind), (institution_id, access), created_by |
| `space_members` | id, space_id FK cascade, user_id FK cascade, role string(20) default member, status string(20) default active, club_office string(20) null, invited_by FK users null nullOnDelete, muted_until ts null, joined_at ts null, timestamps | unique(space_id, user_id), unique(space_id, club_office), (user_id, status), invited_by |
| `posts` (soft deletes) | id, uuid, institution_id FK, space_id FK cascade, user_id FK cascade, type string(20), title string(160) null, body longText null, link_url string(2048) null, poll_allows_multiple bool default false, poll_closes_at, pinned_at, comments_closed_at, hidden_at (ts null), hidden_by FK users null nullOnDelete, edited_at, timestamps | (space_id, created_at), (institution_id, created_at), (space_id, pinned_at), user_id, hidden_by |
| `comments` (soft deletes) | id, uuid, institution_id FK, post_id FK cascade, user_id FK cascade, parent_id FK comments null cascade, body text, best_answer_at, hidden_at, hidden_by FK users null, edited_at, timestamps | (post_id, parent_id, created_at), user_id, parent_id, hidden_by |
| `poll_options` | id, post_id FK cascade, label string(200), position unsignedSmallInteger | (post_id, position) |
| `poll_votes` | id, post_id FK cascade, poll_option_id FK cascade, user_id FK cascade, created_at | unique(poll_option_id, user_id), (post_id, user_id) |
| `reactions` | id, user_id FK cascade, morphs reactable, type string(20), timestamps | unique(reactable_type, reactable_id, user_id), (reactable_type, reactable_id, type) |
| `bookmarks` | id, user_id FK cascade, post_id FK cascade, created_at | unique(user_id, post_id), post_id |
| `content_reports` | id, uuid, institution_id FK, reportable_type/id, user_id FK cascade (reporter), reason string(30), details string(500) null, status string(20) default open, resolved_by FK users null nullOnDelete, resolved_at, resolution_note string(500) null, timestamps | unique(reportable_type, reportable_id, user_id), (reportable_type, reportable_id, status), (institution_id, status, created_at), resolved_by |

Settings `database/settings/2026_11_19_400100_create_community_settings.php` (group `community`, registered in
`config/settings.php`): `banned_words_ar` and `banned_words_fr` (≤ 15 unambiguous insults each, never a word with a common
neutral meaning), `auto_hide_threshold` 3.

`config/asr.php` → `community`: `per_page` 15, `max_per_page` 150, `new_posts_poll_seconds` 60, `pinned_per_space` 3,
`title_max` 160, `post_body_max` 20000, `comment_body_max` 3000 (plain characters), `space_description_max` 1000,
`space_rules_max` 3000, `poll_options_min` 2, `poll_options_max` 10, `poll_option_max` 200, `poll_max_days` 90,
`mentions_max` 10, `attachments_max_files` 5, `attachment_max_kb` 10240, `attachment_mimes` (pdf, docx, pptx, xlsx, odt,
jpeg, png, webp), `cover_max_kb` 4096, `popular_window_days` 7, `report_retention_days` 180, `limits` (`posts_per_hour` 10,
`comments_per_hour` 60, `reports_per_hour` 20, `reactions_per_minute` 60, `invitations_per_hour` 50, `downloads_per_minute` 60).

---

## 4. Models (core; `#[Fillable]`, `casts()`, `@property` docs, factories in Arabic)

- **Space** — `BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, HasPublicImageConversions, LogsActivity,
  SoftDeletes`, `HasMedia`. `COVER_COLLECTION = 'cover'` (public image collection, `webp`/`thumb`, not queued). Relations
  `memberships()`, `activeMemberships()`, `members()` (BelongsToMany User via `space_members`, pivot role/status/club_office/
  muted_until/joined_at), `posts()`, `creator()` (unscoped, withTrashed). Scopes `communities()`, `clubs()`, `ordered()`,
  `visibleTo(User)`. Helpers `isClub()`, `coverUrl(string $conversion = 'thumb'): ?string`. Logs kind, access, name,
  description, rules, institution_id (dirty only).
- **SpaceMember** — no institution, `HasFactory`; enum casts, `muted_until`, `joined_at`; `space()`, `user()`, `inviter()`
  (unscoped); `isActive()`, `isModerator()`, `isOwner()`, `isMuted()`, `isBanned()`; scopes `active()`, `pending()`,
  `invited()`, `banned()`.
- **Post** — `BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, SoftDeletes`; `ATTACHMENTS_COLLECTION =
  'attachments'` (disk `local`, config MIME list, no conversions). Relations `space()`, `author()` (soft-deleted author →
  null), `comments()`, `topLevelComments()`, `bestAnswer()` (HasOne, `best_answer_at` not null), `pollOptions()` (by
  position), `reactions()`, `bookmarkers()` (BelongsToMany User `bookmarks`, `withTimestamps(updatedAt: false)`),
  `reports()`, `hider()` (unscoped). Scope `visible()`. Helpers `isHidden()`, `isPinned()`, `commentsClosed()`,
  `pollIsOpen()`, `readingMinutes()` (words/200, min 1), `excerpt(int $limit = 140)`, `safeBody()` (re-sanitised, memoised).
  `creating`: institution from the space when null.
- **Comment** — `BelongsToInstitution, HasFactory, HasPublicUuid, SoftDeletes`; `post()`, `author()`, `parent()`,
  `replies()`, `reactions()`, `reports()`, `hider()`; scopes `topLevel()`, `visible()`; `isReply()`, `isBestAnswer()`,
  `isHidden()`, `excerpt()`, `safeBody()`. `creating`: institution from the post; a parent that is a reply is replaced by its
  own parent (2 levels).
- **PollOption** — `post()`, `voters()` (BelongsToMany User `poll_votes`, `withPivot('post_id')`, created_at only).
- **Reaction** — `user()`, `reactable()` MorphTo, type cast.
- **ContentReport** — `BelongsToInstitution, HasFactory, HasPublicUuid, MassPrunable`; `reportable()` MorphTo including
  trashed targets (check that the buffered `withTrashed()` works on MorphTo, else remove `SoftDeletingScope` as Phase 1
  did), `reporter()`, `resolver()` (unscoped, withTrashed); scopes `open()`, `forTarget(Model)`; `prunable()` = not open and
  `resolved_at` older than `report_retention_days`; `creating`: institution from the target.

Factories: `SpaceFactory` (`open()`, `request()`, `invite()`, `club()`, `forInstitution()`, `ownedBy(User)`),
`SpaceMemberFactory` (`owner()`, `moderator()`, `pending()`, `invited()`, `banned()`, `muted()`), `PostFactory`
(`question()`, `reflection()`, `resource()`, `poll(array $options)`, `hidden()`, `pinned()`), `CommentFactory`
(`replyTo()`, `hidden()`, `bestAnswer()`), `ReactionFactory`, `PollOptionFactory`, `ContentReportFactory`.

---

## 5. Access

### 5.1 `App\Support\Community\CommunityAccess` (core, complete, scoped singleton)
`canParticipate(User)`; `membership(User, Space): ?SpaceMember` (memoised); `preload(User, iterable $spaces)` (one query);
`forget(?Space = null)` (call after membership writes); `isActiveMember/isModerator/isOwner/isBanned/isMuted(User, Space)`;
sub-select builders `visibleSpaceIdsQuery(User)`, `memberSpaceIdsQuery(User)`, `moderatedSpaceIdsQuery(User)`.

### 5.2 Policies (core, complete; registered in `CommunityServiceProvider`)
`same` = `ChecksInstitution::sameInstitution`; `participant` = `canParticipate`.
- **SpacePolicy**: `viewAny` = `ViewAny:Space`; `view` = same && (`View:Space` || (participant && !banned && (access ≠ invite
  || membership active/invited))); `viewPosts` = same && participant && !banned && (open || active member); `create` =
  `Create:Space` || (teacher && participant); `update`/`delete` = same && (`Update:Space`/`Delete:Space` || (participant &&
  owner)); `restore`/`forceDelete` = same && permission; `deleteAny` = `DeleteAny:Space`; `restoreAny`/`forceDeleteAny` false;
  `join` = participant && same && no membership && open; `requestToJoin` = idem && request; `respondToInvitation` =
  invited; `leave` = active && !owner; `post` = participant && active && !muted; `moderate` = participant && same &&
  isModerator; `manageMembers` = moderate || (`Update:Space` && same); `manageModerators` (roles, offices) = owner ||
  (`Update:Space` && same).
- **SpaceMemberPolicy** (admin relation manager): `viewAny` = `ViewAny:Space`; `create` = `Update:Space`; `update`/`delete` =
  `Update:Space` && same(space); rest false.
- **PostPolicy**: `viewAny` = `Moderate:Post`; `view` = same && (`Moderate:Post` || (viewPosts && author present && (!hidden
  || author || moderate))); `create(User)` = participant; `createIn(User, Space, PostType)` = post(space) && (reflection →
  teacher; poll → teacher || moderate); `update` = author && post(space) && !hidden; `delete` = same && (author || moderate
  || `Moderate:Post`); `restore` = `Moderate:Post` && same; `deleteAny` = `Moderate:Post`; `forceDelete`/`restoreAny`/
  `forceDeleteAny` false; `react` = view && active && !hidden; `comment` = view && post(space) && !closed && !hidden; `vote`
  = poll && view && active && open; `bookmark` = view; `report` = view && !author; `pin` (also close comments) = moderate;
  `hide`/`unhide` = moderate || (`Moderate:Post` && same); `chooseBestAnswer` = question && (author || moderate).
- **CommentPolicy**: `view` = view(post) && (!hidden || author || moderate); `update` = author && !hidden && post(space);
  `delete` = author || moderate || (`Moderate:Post` && same); `restore` = `Moderate:Post`; `forceDelete` false; `reply` =
  comment(post); `react` = react(post) && !hidden; `report` = view && !author; `hide`/`unhide` as posts.
- **ContentReportPolicy**: `viewAny` = `ViewAny:ContentReport`; `view` = `View:ContentReport` && same; `resolve` =
  `Resolve:ContentReport` && same; writes false.
- **ReactionPolicy**, **PollOptionPolicy**: `view` delegates to the parent; writes false.

### 5.3 Permissions (core; `config/asr-permissions.php` group `community` between `engagement` and `settings`)
`ViewAny:Space, View:Space, Create:Space, Update:Space, Delete:Space, Restore:Space, ForceDelete:Space, DeleteAny:Space,
ViewAny:ContentReport, View:ContentReport, Resolve:ContentReport, Moderate:Post, View:ManageCommunitySettings`.
Roles: admin all; institution_admin all but `View:ManageCommunitySettings` (platform-level settings); teacher, student,
partner, media_cell none.

Shield: `resources.manage` += `App\Filament\Admin\Resources\Spaces\SpaceResource` (viewAny, view, create, update, delete,
restore, forceDelete, deleteAny) and `…\ContentReports\ContentReportResource` (viewAny, view); `custom_permissions` +=
`Resolve:ContentReport`, `Moderate:Post`; `pages.exclude` += the 8 concrete pages (§8.1). Labels in `lang/*/asr.php`
(`resolve_content_report`, `moderate_post`, `view_manage_community_settings`). `PermissionsMatrixCommand`: group title,
actions `Moderate`/`Resolve`, subject `ContentReport`, business-rule lines (P4-C, P4-N); regenerate `docs/permissions.md`.
Edit the expected group list in `tests/Feature/Core/RolesAndPermissionsTest.php`. The role-editor equality test
(`CrossModuleConsistencyTest`) must be green at the end of stage 0 (stub resources and page exist).

---

## 6. Services (`app/Support/Community`, `final`, stateless, injected)

Writes authorise with `Gate::forUser($actor)->authorize(...)`, run in `DB::transaction`, and throw
`CommunityException` (translated message, extends `RuntimeException`) on business refusals; pages catch it and send a danger
notification. Throttling: `CommunityRateLimits::hit(string $bucket, User $user)` (`RateLimiter::attempt`, key
`community:{bucket}:{id}`, config limits, message `community.errors.rate_limited`).

Core-complete: `CommunityAccess`, `CommunityRateLimits`, `CommunityException`, `ContentSanitizer`, `BannedWordFilter`,
`MentionParser`, `CommunityContent`, `PreparedContent`, `MentionNotifier`, `CommunityUrls`, `CommunityEraser`.

Track-owned (core ships exact signatures; reads return safe empty values, writes throw `LogicException('Phase 4: <track>')`):

```php
final class SpaceMembership { // p4-spaces
    public function createSpace(User $owner, array $attributes): Space;   // kind, access, name, description, rules[, institution_id]
    public function join(User $user, Space $space): SpaceMember;          // open → active; request → pending + MembershipRequested
    public function leave(User $user, Space $space): void;
    public function approve(User $actor, SpaceMember $request): SpaceMember; // + MembershipApproved
    public function reject(User $actor, SpaceMember $request): void;     // row deleted
    public function invite(User $actor, Space $space, iterable $invitees): int; // + SpaceInvitationReceived, skips existing rows
    public function acceptInvitation(User $user, Space $space): SpaceMember;
    public function declineInvitation(User $user, Space $space): void;
    public function changeRole(User $actor, SpaceMember $member, SpaceRole $role): SpaceMember; // never to/from owner
    public function transferOwnership(User $actor, Space $space, User $newOwner): void;        // admins
    public function assignOffice(User $actor, SpaceMember $member, ?ClubOffice $office): SpaceMember;
    public function mute(User $actor, SpaceMember $member, MuteDuration $duration): SpaceMember;
    public function unmute(User $actor, SpaceMember $member): SpaceMember;
    public function ban(User $actor, Space $space, User $target): SpaceMember; // creates the row if absent
    public function unban(User $actor, SpaceMember $member): void;              // row deleted
    public function remove(User $actor, SpaceMember $member): void;
    public function addMember(User $actor, Space $space, User $user, SpaceRole $role = SpaceRole::Member): SpaceMember;
}
final class FeedQuery { // p4-posts
    public function feed(User $viewer, FeedTab $tab, ?PostType $type = null): Builder;  // Builder<Post>
    public function space(User $viewer, Space $space, ?PostType $type = null): Builder; // pinned first, then latest
    public function withCardData(Builder $query, User $viewer): Builder;
    public function countNewerThan(Builder $query, CarbonInterface $since): int;
}
final class PostService { // p4-posts
    public function create(User $author, Space $space, array $data): Post; // type, title, body, link_url, poll_options, poll_allows_multiple, poll_closes_at
    public function update(User $author, Post $post, array $data): Post;   // edited_at; poll options locked after the first vote
    public function delete(User $actor, Post $post): void;
    public function pin(User $actor, Post $post): void;
    public function unpin(User $actor, Post $post): void;
    public function closeComments(User $actor, Post $post): void;
    public function openComments(User $actor, Post $post): void;
}
final class PostInteractions { // p4-posts
    public function react(User $user, Post|Comment $target, ReactionType $type): ?ReactionType; // same type again removes it
    public function toggleBookmark(User $user, Post $post): bool;
    public function vote(User $user, Post $post, array $optionIds): void; // replaces the member's votes
}
final class CommentService { // p4-comments
    public function create(User $author, Post $post, string $html, ?Comment $parent = null): Comment;
    public function update(User $author, Comment $comment, string $html): Comment;
    public function delete(User $actor, Comment $comment): void;
    public function markBestAnswer(User $actor, Comment $comment): void; // top-level, question, replaces the previous one
    public function clearBestAnswer(User $actor, Post $post): void;
}
final class ReportService { // p4-moderation
    public function report(User $reporter, Post|Comment $target, ReportReason $reason, ?string $details = null): ContentReport;
    public function dismiss(User $actor, Post|Comment $target, ?string $note = null): int;
    public function markActioned(User $actor, Post|Comment $target, ?string $note = null): int;
    public function openCount(Post|Comment $target): int;
}
final class ModerationService { // p4-moderation
    public function hide(User $actor, Post|Comment $target, ?string $note = null): void;
    public function unhide(User $actor, Post|Comment $target): void;
    public function remove(User $actor, Post|Comment $target, ?string $note = null): void; // soft delete
    public function restore(User $actor, Post|Comment $target): void;
}
```

**FeedQuery rules** (= meaning of `PostPolicy::view`; a test compares both): scoped `Post::query()`, `whereHas('space')`,
`whereHas('author')`, space in (open spaces where the viewer is not banned) ∪ (viewer's active memberships), and
(`hidden_at` null or own post or space moderated by the viewer). `latest`: created_at desc, id desc. `popular`: last
`popular_window_days`, `reactions_count + 2 * comments_count` (visible comments) desc, then latest. `spaces`: active
memberships only. `saved`: bookmarked by the viewer. `withCardData`: author (+ media), space, attachments, poll options with
vote counts, the viewer's reaction and votes, counts per reaction type and visible comments, bookmarked flag (`withExists`),
then `CommunityAccess::preload`. No lazy loading.

---

## 7. Content pipeline (core, complete)
- **ContentSanitizer** — own `HtmlSanitizer` + `HtmlSanitizerConfig` (not Filament's permissive one): elements `p, br,
  strong, b, em, i, u, s, a, ul, ol, li, blockquote, code, pre, h2, h3, hr`; `span` only with `data-type, data-id,
  data-label, data-char`; links http/https/mailto, `allowRelativeLinks(false)`, forced `rel="nofollow ugc noopener
  noreferrer"` and `target="_blank"`; nothing else; `withMaxInputLength(200000)`. API `sanitize()`, `toPlainText()` (strip,
  decode, collapse), `excerpt(string $html, int $limit = 140)`.
- **BannedWordFilter** — `normalize()`: lowercase, NFD (`Normalizer`) then drop `\p{Mn}` (harakat, hamza marks, Latin
  accents), drop tatweel, ى→ي, ة→ه, collapse 3+ repeated letters. `containsBannedWord(string $plain): bool`: each normalised
  entry as a whole word/phrase `(?<!\p{L})(?:[وفبلك])?(?:ال)?<entry>(?!\p{L})` (u), both lists always.
- **Rules** `App\Rules\NoBannedWords` (HTML or plain) and `RichTextMaxLength(int $max)` on every member text field; services
  re-check through `CommunityContent`.
- **MentionParser** — `\Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html.'</body>', 0, 'UTF-8')` (as
  Symfony's `NativeParser`); `extractIds(string $html): list<string>`; `normalize(string $html, array $labelsByUuid)` (label
  and text rewritten to `@`+server label, unknown ids unwrapped to text, first `mentions_max` kept).
- **CommunityContent** — `prepare(string $html, string $field, int $maxPlain, Space $space): PreparedContent` (sanitize →
  length → banned words → resolve UUIDs to active users allowed to view the space's posts → normalize → re-sanitize);
  `checkPlain(?string $text, string $field, int $max)` (titles, poll options, space fields); `mentionProvider(Space):
  MentionProvider` (`MentionProvider::make('@')`, `getSearchResultsUsing` over active members, 8 results, `uuid =>
  display_name`, `getLabelsUsing`). `PreparedContent` readonly: `html`, `plainText`, `mentionedUserIds` (list<int>).
- Editor: posts `toolbarButtons([['bold','italic','underline','strike','link'],['h2','h3'],['blockquote','codeBlock',
  'bulletList','orderedList'],['undo','redo']])->fileAttachments(false)->mentions(fn () => [$content->mentionProvider($space)])`;
  comments `[['bold','italic','link'],['bulletList','orderedList'],['undo','redo']]`.

---

## 8. Panels

### 8.1 Member pages (student and teacher; `canAccess()` = `canParticipate`)
| Abstract base (owner) | Slug → relative route name | Concrete (core, final, untouched by tracks) |
|---|---|---|
| `FeedPage` (p4-posts) | `community` → `community` | `{Student,Teacher}\Pages\Community\Feed` |
| `SpacesPage` (p4-spaces) | `community/spaces` → `community.spaces` | `…\Community\Spaces` |
| `SpacePage` (p4-spaces) | `community/spaces/{space}` → `community.space` (override `getRelativeRouteName(Panel)`) | `…\Community\ViewSpace` |
| `PostPage` (p4-comments) | `community/posts/{post}` → `community.post` | `…\Community\ViewPost` |

Navigation: Feed «مجتمعي» / «Ma communauté» / «My community» (OutlinedChatBubbleLeftRight, sort 2); Spaces «الفضاءات
والنوادي» (OutlinedUserGroup, sort 3, also active on the space page); space/post pages hidden. `mount(Space $space)` /
`mount(Post $post)` bind by UUID (scoped), then 404 unless `can('view')`; every method/action re-resolves its target by
UUID and authorises again. Views: single root, `x-filament::*` and `x-asr.*` components, logical utilities, mirrored
directional icons, `aria-pressed` toggles, `aria-live="polite"` indicator.

- **Feed**: `#[Url] tab`, type filter, composer (space select limited to `post`-allowed spaces), cards, "Load more" (+15, ≤
  `max_per_page`), indicator (Alpine interval calls `$wire.newPostsCount()` while the tab is visible; click →
  `showNewPosts()`), empty states with a next action.
- **Spaces**: tabs mine / discover (open + request, not joined) / clubs / invitations; name search; cards (cover, kind,
  access, «الأعضاء: :count», viewer state) with join / request / cancel / accept / decline; teachers get "Create space"
  (`CreateAction`, kind community, cover saved by Filament).
- **Space**: header (cover, badges, count, state actions; owner edit/delete; moderators invite); tabs posts (composer,
  stream, type filter, pinned first) / about (description, rules, owner, moderators, officers) / members (active list;
  moderators also requests, invitations, banned + approve, reject, role, office, mute, unmute, ban, unban, remove).
- **Post**: full card, poll, reactions, bookmark, copy link, moderation menu; comments (best answer first, then chronological
  top-level comments with chronological replies), composer, reply, edit/delete own, best-answer actions; `#comment-{uuid}`.

Concerns (`app/Filament/Shared/Community/Concerns`, `use` lines placed in the bases by core): `HasPostStream` (p4-posts;
`$perPage`, `#[Locked] $loadedAt`, abstract `postStreamQuery(): Builder`, `postStream(): Collection`, `loadMore()`,
`#[Renderless] newPostsCount(): int`, `showNewPosts()`; Feed and Space pages); `InteractsWithPostCards` (p4-posts;
`react(string $uuid, string $type, string $target = 'post')`, `toggleBookmark`, `vote`, `togglePin`, `toggleComments`, actions
`createPostAction`, `editPostAction`, `deletePostAction`; all three content pages); `InteractsWithModeration` (p4-moderation;
actions `reportAction`, `hideContentAction`, `unhideContentAction`, `removeContentAction`, arguments `['type' =>
'post'|'comment', 'id' => uuid]`). Partials `resources/views/filament/community/partials/*` (`@include`, so `$this` is the
page): `post-card, post-list, poll, reaction-bar, new-posts-indicator` (p4-posts); `space-card, space-header, space-about,
space-members` (p4-spaces); `comment, comment-thread` (p4-comments); `moderation-menu, hidden-notice` (p4-moderation). Bodies
render only as `{!! $model->safeBody() !!}`.

### 8.2 Download route (route added by core in the `auth` group of `routes/web.php`; controller p4-posts)
`GET /community/files/{media}` → invokable `App\Http\Controllers\Community\CommunityFileController`, name
`community.files.show`, `throttle:community-files`: media by `uuid`, `model_type` Post, collection `attachments`; post
loaded through the scoped query; 404 unless `can('view')`; `$media->toResponse($request)` + `X-Content-Type-Options: nosniff`.

### 8.3 Admin (`NavigationGroup::Community`)
- **SpaceResource** (`App\Filament\Admin\Resources\Spaces`, p4-admin, sort 10): table name, kind, access, institution
  (`InstitutionFields`), owner, active members, posts, created; filters kind, access, trashed; edit, delete, restore, force
  delete (bulk authorises per record). Form: institution select (national), kind, access, name, description, rules, cover,
  owner (searchable active teachers/students of that institution; `createSpace` / `transferOwnership`). Relation managers
  **Members** (add, role, office, mute/unmute, ban/unban, remove via `SpaceMembership`) and **Posts** (incl. hidden and
  trashed; content modal; hide/unhide/remove/restore via `ModerationService`).
- **ContentReportResource** (`App\Filament\Admin\Resources\ContentReports`, p4-moderation, sort 20, badge = open reports):
  target type, excerpt, space, reason, reporter, open reports on the target, status, date; default filter open; view page
  with the target (`safeBody`), author, space and all its reports; actions (`resolve`) on all open reports of the target:
  dismiss, hide, remove, ban author from space, optional note.
- **ManageCommunitySettings** (`App\Filament\Admin\Pages\Settings`, p4-moderation, `AsrSettingsPage`, group Settings, sort
  60, key `community`): TagsInput `banned_words_ar`/`banned_words_fr` (trimmed, deduplicated, ≤ 200 entries of ≤ 60 chars),
  `auto_hide_threshold` 2–20.

---

## 9. Notifications (`app/Notifications/Community`)
Database channel only, `ShouldQueue`, `afterCommit()`, `#[DeleteWhenMissingModels]`, Filament `getDatabaseMessage()` format,
recipient's locale. Never the actor; `shouldSend()` re-checks that the recipient can still view the target; every user-typed replacement
escaped with `e()`; action URL from `CommunityUrls` (null → no action); `viewData` has `actor_uuid` + target UUID; one
notification per recipient per event, precedence mention > reply to your comment > comment on your post.

| Class | Owner | Recipients |
|---|---|---|
| `MentionedInContent` | core, via `MentionNotifier::notify(Post\|Comment $content, User $actor, array $previousIds = [])` | newly mentioned users who can view |
| `NewCommentOnPost`, `NewReplyToComment`, `BestAnswerChosen` | p4-comments | post author / parent author / answer author |
| `MembershipRequested`, `MembershipApproved`, `SpaceInvitationReceived` | p4-spaces | owner + moderators / requester / invitee |
| `ContentAutoHidden` | p4-moderation | owner + moderators |

`CommunityUrls` (core): `feed(User)`, `spaces(User)`, `space(Space, User)`, `post(Post, User, ?Comment $anchor = null)` →
`?string` (panel `student`/`teacher` → that panel's concrete pages). `PurgeDeletedAccount::NOTIFICATIONS_ABOUT_THE_ACCOUNT`
gains the 7 classes (core).

---

## 10. Moderation workflow (p4-moderation)
Report: `report` policy; one per reporter/target (else `CommunityException`); `reports_per_hour`. Open reports ≥ threshold on
a visible target → `hidden_at = now`, `hidden_by = null`, activity `auto_hidden`, `ContentAutoHidden`. Hide/remove by a
moderator/admin → `hidden_by` = actor, open reports actioned. Unhide of an automatic hide → open reports dismissed. Authors
see their hidden item with a notice, moderators with unhide, others never. Activity events (manual `activity()` on the
Post/Comment): `hidden`, `unhidden`, `auto_hidden`, `removed`, `restored`, `reports_dismissed`, `reports_actioned`; on the
Space (p4-spaces): `member_banned`, `member_unbanned`, `member_muted`, `role_changed`, `ownership_transferred`
(`properties.member_uuid`). Nothing logged for posting, commenting, reacting or voting. `routes/console.php`:
`Schedule::command('model:prune', ['--model' => [ContentReport::class]])->daily()`.

---

## 11. Privacy and audit (core)
- `CommunityEraser::eraseMember(User)`, called in `PurgeDeletedAccount::purge()` before `forceDelete()`: force-deletes the
  member's posts (media with them) and comments, reports about them and by the member, reactions, votes, bookmarks,
  memberships (owned spaces keep `created_by` null until an admin assigns an owner).
- `CommunityEraser::exportMember(User): array` → `ExportPersonalData` key `community`: memberships (space, role, status,
  joined_at), posts (uuid, space, type, title, plain body, created_at), comments (plain body, created_at), reaction and
  bookmark counts, reports filed (reason, status, created_at). Format unchanged.
- `ActivityPresenter`: SUBJECT_TYPES += Space (SpaceResource, title = name), Post, Comment, ContentReport
  (ContentReportResource; by number); EVENTS += §10 events with labels `admin.activities.events.*`; update
  `tests/Feature/Admin/ActivityPresenterTest.php`.

---

## 12. Translations
ar (default), fr, en with identical keys; natural MSA; the unit goes before a varying number («الأعضاء: :count», «مدة
القراءة بالدقائق: :minutes»), never a unit noun after a placeholder; Arabic plural model labels in the oblique case.
- New files: `community.php` (core: `nav`, `access_help`, `common`, `errors` — banned_words, rate_limited, muted, banned,
  comments_closed, poll_closed, not_member, already_reported — `notifications.mentioned`), `spaces.php` (p4-spaces),
  `posts.php` (p4-posts), `comments.php` (p4-comments), `moderation.php` (p4-moderation), `community-admin.php` (p4-admin).
  Core creates each with one real key per locale; tracks own them afterwards.
- Edits: `enums.php`, `models.php` (space, space_member, post, comment, poll_option, reaction, content_report + attributes),
  `navigation.php`, `asr.php`, `admin.php` (core); `onboarding.php`, `dashboard.php` (p4-spaces); `settings.php`
  (`pages.community`, `groups.community`; p4-moderation).

---

## 13. Demo seed (p4-admin) — `DemoCommunitySeeder` in the demo block of `DatabaseSeeder`
`DemoUserSeeder::ENVIRONMENTS` only; unrestricted; logging off; idempotent; deterministic; models/factories only (no
notifications). Primary institution: 4 spaces (2 open, 1 request, 1 invite; owner `teacher@` and demo teachers), 2 clubs
with officers; ~18 Arabic posts of every type (pinned, reflection by `teacher@`, answered question, link resource, voted
poll); ~30 comments with replies; reactions; for `student@` bookmarks, a pending request and an invitation; 1 open report
and 1 auto-hidden post with 3 reports.

---

## 14. Tests (Pest, `tests/Feature/Community/<Track>/…`, narrow runs, `VIEW_COMPILED_PATH=/tmp/asr-views-<label>`)
Fixture (core) `Tests\Feature\Community\Support\CommunityWorld::create()`: institutions A (primary) and B, each with owner
teacher, moderator, active student, muted and banned members, outsider, pending requester, invitee, institution admin;
open/request/invite spaces and a club; a post of each type with comments; plus a national admin and a partner; built
unrestricted.
- **core**: schema; models (institution copy, 2-level replies, `safeBody`); policy matrix (ability × role × membership ×
  institution); `CommunityAccess`; sanitizer XSS vectors (script, handlers, `javascript:`/`data:` links, style, iframe, img,
  forged spans); banned words (Arabic forms, proclitics, French accents, phrases, no substring hit); mentions (spoofed label,
  other institution, invisible space, cap); `MentionNotifier`; permissions/Shield/matrix; `CommunityUrls`; eraser + export;
  the 8 pages (200 participant, 403 partner/feature off, 404 other institution).
- **p4-spaces**: every membership transition and refusal, notifications, directory, space states, members management,
  create/edit/delete, office uniqueness, isolation, onboarding/dashboard.
- **p4-posts**: each type + validation and type rules, polls, reactions, bookmarks, pin cap, close comments, feed tabs,
  `FeedQuery` ≡ `PostPolicy::view`, load more, new-posts count, downloads, rate limits, query count of a 15-card page.
- **p4-comments**: threading, edit/delete, best answer, mentions, notification precedence, closed/hidden comments, isolation.
- **p4-moderation**: reports (duplicate, rate limit), auto-hide, queue and inline actions, audit, settings page (national
  only) and its effect, pruning, queue isolation.
- **p4-admin**: access per role, CRUD incl. clubs/owner, relation managers, institution select, isolation, seeder.

---

## 15. File ownership (no overlap; shared files: small `Edit`s only, re-read just before editing)

**p4-core (stage 0, blocking)** — enums of §2; migrations `2026_11_19_4000*` and the settings migration; models, factories
and policies of §4–5; `app/Providers/CommunityServiceProvider.php` (policies, scoped `CommunityAccess`, limiter
`community-files`); `app/Settings/CommunitySettings.php`; `app/Rules/{NoBannedWords,RichTextMaxLength}.php`; core services
of §6 in `app/Support/Community`; `app/Notifications/Community/MentionedInContent.php`; the 8 concrete pages;
`lang/*/community.php`; `tests/Feature/Community/{Core,Support}/**`. Shared edits: `bootstrap/providers.php`,
`config/{asr,settings,asr-permissions,filament-shield}.php`, `routes/web.php`, `lang/*/{enums,models,navigation,asr,admin}.php`,
`PermissionsMatrixCommand.php` + `docs/permissions.md`, `ActivityPresenter.php`, `PurgeDeletedAccount.php`,
`ExportPersonalData.php`, `tests/Feature/Core/RolesAndPermissionsTest.php`, `tests/Feature/Admin/ActivityPresenterTest.php`.
Plus every stub of §16 (owned by the named track from stage 1).

**p4-spaces** — `SpaceMembership.php`; `Shared/Community/Pages/{SpacesPage,SpacePage}.php`;
`Shared/Community/Schemas/SpaceForm.php`; views `pages/{spaces,space}`; partials `space-card, space-header, space-about,
space-members`; notifications `MembershipRequested, MembershipApproved, SpaceInvitationReceived`; `lang/*/spaces.php`;
`tests/Feature/Community/Spaces/**`. Edits: `Shared/Pages/Onboarding.php` (`getSpacesStep` data only),
`filament/shared/onboarding/spaces-step.blade.php`, student/teacher `Dashboard.php` + Blade (spaces teaser → live link),
`lang/*/{onboarding,dashboard}.php`, Phase 1 onboarding/dashboard tests only where the copy change requires it.

**p4-posts** — `{FeedQuery,PostService,PostInteractions}.php`; `Shared/Community/Pages/FeedPage.php`; concerns
`HasPostStream`, `InteractsWithPostCards`; `Shared/Community/Schemas/PostForm.php`; `CommunityFileController.php`; view
`pages/feed`; partials `post-card, post-list, poll, reaction-bar, new-posts-indicator`; `lang/*/posts.php`;
`tests/Feature/Community/Posts/**`.

**p4-comments** — `CommentService.php`; `Shared/Community/Pages/PostPage.php`; `Shared/Community/Schemas/CommentForm.php`;
view `pages/post`; partials `comment, comment-thread`; notifications `NewCommentOnPost, NewReplyToComment, BestAnswerChosen`;
`lang/*/comments.php`; `tests/Feature/Community/Comments/**`.

**p4-moderation** — `{ReportService,ModerationService}.php`; concern `InteractsWithModeration`; partials `moderation-menu,
hidden-notice`; `app/Filament/Admin/Resources/ContentReports/**`; `ManageCommunitySettings.php`; notification
`ContentAutoHidden`; `lang/*/moderation.php`; `tests/Feature/Community/Moderation/**`. Edits: `lang/*/settings.php`,
`routes/console.php`.

**p4-admin** — `app/Filament/Admin/Resources/Spaces/**`; `database/seeders/DemoCommunitySeeder.php`;
`lang/*/community-admin.php`; `tests/Feature/Community/Admin/**`. Edit: `DatabaseSeeder.php` (one line).

**Integrator (stage 2)** — `tests/Feature/Integration/Community/**` (student joins → posts with a mention → teacher replies
→ notifications; 3 reports → auto-hide → admin dismiss → visible; club request → approval); `docs/architecture/
phase-4-contract.md`; `docs/decisions.md` (ADR-066… + deviations); `docs/ROADMAP.md` (ROADMAP-12); `CHANGELOG.md`;
cross-track fixes; the gate.

Cross-track calls only through §6 signatures and §8.1 names. Need a change in another track's file → ask the orchestrator.

---

## 16. Stubs core creates before stage 1 (app bootable; core tests and the existing suite green)
1. §6 track services (`FeedQuery` returns `Post::query()->whereRaw('1 = 0')`, counts 0; writes throw `LogicException`).
2. Abstract pages (slug, route name, navigation, `canAccess`, `mount` + 404, `$view`, concern `use` lines) and the 3
   concerns with the §8.1 names (no-op bodies, hidden actions).
3. Views `filament/community/pages/{feed,spaces,space,post}` and every §8.1 partial (single root, translated).
4. `SpaceResource` (+ `Pages\{ListSpaces,CreateSpace,EditSpace}`), `ContentReportResource` (+ `Pages\{ListContentReports,
   ViewContentReport}`), `ManageCommunitySettings` with its three fields.
5. `CommunityFileController` (404) + route; lang skeletons; `CommunityWorld`.
Core reports "stage 0 done" with the test command run, Pint/Larastan status and deviations.

---

## 17. Working rules and verified APIs
- PowerShell: `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run <cmd>`; env vars through a scratch bash script; edit
  via `\\wsl.localhost\Ubuntu\home\houdaifa\app\…`. `vendor/bin/pint --format agent <your files>` (never `--dirty`); Larastan
  level 6 clean on your files. No `npm run build`, `migrate:fresh`, full suite, installs, `config:cache`/`optimize`.
  Additive migrations. No throwaway files in the repo. App bootable after every write.
- Natural Arabic first, fr/en parity, no hardcoded UI text, RTL logical utilities, never trust Livewire arguments, no lazy
  loading, reuse `x-asr.*`, `InstitutionFields`, `ScopedRules`, `AsrSettingsPage`.
- Verified in vendor (besides §7): Filament page `$slug`, `getRelativeRouteName(Panel)`, `getUrl($parameters, panel:)`,
  recursive page discovery skipping abstract classes; `CreateAction` saves relationships after `using()`; action arguments
  and `rateLimit()`; Livewire `#[Renderless]`, `#[Locked]`, `#[Url]`; `Media::toResponse()` and `media.uuid`;
  `SpatieMediaLibraryFileUpload` `disk('local')`/`visibility('private')`; `DeleteWhenMissingModels`; `shouldSend()`;
  `TagsInput`; `MassPrunable`. Anything else: verify in `vendor/` first and cite it.
