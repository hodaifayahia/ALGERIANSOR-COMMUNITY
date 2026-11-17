# Phase 7 contract — Projects: SRFP (future projects) and MFI (My Future Investment), essentials only

Binding contract. Roadmap row 7 (`docs/ROADMAP.md`) decides **what** is built: *SRFP: submit, review with a rubric,
decision, simple voting; MFI: idea → validation → prototype → pitch stages with Lean Canvas*. Spec
`docs/spec/master-prompt.md` §5.7–5.8 gives meaning only. Conventions = Phases 5-6 contract
(`docs/architecture/phase-5-6-contract.md`) and Phase 4 contract unless changed here. Names, schemas, signatures and
ownership are fixed; if something is impossible, implement the closest correct thing and report it. **No dependency is
added.** Every API not already used in `app/` is verified in `vendor/` first.

Tracks: **p7-core** (stage 0, blocking) → **p7-srfp** ∥ **p7-mfi** (stage 1) → **integrator** (stage 2).

---

## 0. Scope

### 0.1 In scope
1. **SRFP projects** (feature flag `projects`): a student (lead) drafts a social-responsibility project — title, summary,
   problem, target community, solution, category, causes/SDGs (existing `Cause`), budget estimate (DZD), duration,
   required support, private attachments; team of up to `max_team_size` (settings, default 6) students of the same
   institution added by the lead; submit / withdraw / resubmit.
2. **Workflow** `draft → submitted → under_review → needs_changes → accepted → in_progress → completed`, or `rejected`
   (§2 `ProjectStatus`). Each transition is logged (activity log) and notified to the team. Committee = users holding
   `Update:Project` for the institution (institution admins; national admins).
3. **Review with a rubric**: the committee assigns teacher reviewers of the institution; each reviewer scores the five
   criteria 1–5 (weights in settings), recommendation (accept / revise / reject), public comment (shown to the team) and
   private comment (committee only). Weighted total /100. Decision by the committee (accept/reject needs ≥ 1 submitted
   review) with a decision note shown to the team.
4. **Simple voting**: the committee opens a voting window on a showcased project (accepted / in progress / completed);
   one vote per participant per project (not team members); vote / withdraw while open; count shown after the window
   closes (committee sees it live).
5. **MFI journey** (feature flag `incubator`): one journey per student; stages `idea → validation → prototype → pitch →
   launch`; versioned Lean Canvas (9 blocks, a new version per changed save); per-stage submission (notes + optional
   private evidence files) approved or returned by the student's mentor (a teacher the student chooses) or the committee
   (`Update:MfiJourney`); mentor feedback on the journey/canvas; optional "social enterprise" flag + link to one of the
   student's SRFP projects.
6. **Pitch days**: admins create a pitch day, add jurors (teachers/admins of the institution) and entries (journeys at
   stage ≥ pitch); jurors score five pitch criteria 1–5 + comment; closing computes average, rank and the top
   `winners_count` winners; entrants notified.
7. **Public pages**: `/projects` (showcase: public, showcased projects of the public institution) and `/incubator`
   (pitch-day winners whose journey is public), module nav entries via `module_routes`.
8. Arabic demo seed (demo environments only).

### 0.2 Non-goals
Milestones, Kanban, SRFP mentor/supervisor, project public detail pages (cards only), project comments/discussion,
invitations with acceptance (members are added directly and notified), co-lead roles, partner or external reviewers,
review auto-suggestion/AI, blind-review settings, multi-round review history (resubmission reopens the same reviews),
ranked-choice or contest voting, per-criterion rubric configuration beyond weights (criteria are a fixed enum),
interests quiz (Explore stage), year-by-year milestones and resources per level, canvas diff view, partner experts as
mentors/jurors, live pitch timer, pitch-day public detail page, certificates/points/badges (Phase 8), calendar entries
for pitch days, dashboards widgets, exports, live public stats (`ShowcaseStatistics` stays curated, Phase 9), API.

### 0.3 Decisions (recorded as ADR-096 to ADR-105 in `docs/decisions.md`; deviations under "Phase 7 tracks and integration notes")
- **P7-A Pages vs resources**: participant views (students, teacher reviewers/mentors/jurors) are
  `App\Filament\Shared\Pages\{Projects,Incubator}\…` (discovered in every panel; `canAccess()` restricts by panel id +
  rules). Committee views are admin-panel resources `App\Filament\Admin\Resources\{Projects,MfiJourneys,PitchDays}\…`
  (institution admins and admins only; teachers never get these resources).
- **P7-B Rule-based member abilities** (as P56-B): students/teachers hold no permission; leads, members, reviewers,
  mentors and jurors act through ownership/assignment rules in policies. Committee abilities are Shield permissions.
- **P7-C Transitions live in services only**; `ProjectStatus::canTransitionTo()` is the single transition table (§2);
  every transition writes `activity()` on the project (event `status_changed`, properties `from`, `to`, `note`) and
  sends `ProjectStatusChanged` to the team except the actor.
- **P7-D Resubmission** (`needs_changes → submitted`): when reviews exist, the project goes straight to `under_review`,
  every review's `submitted_at` is reset to null (scores kept as a draft) and reviewers get `ReviewAssigned` again.
- **P7-E Rubric**: fixed criteria enums (`ReviewCriterion`, `PitchCriterion`); scores integers 1–5; SRFP total =
  Σ(score/5 × weight) / Σweights × 100 with `ProjectSettings::rubric_weights` (criterion with weight 0 is not scored);
  pitch total = mean(score)/5 × 100; two decimals. One class `RubricScorer` computes both.
- **P7-F Voting** = support votes per project (one per user per project), window `voting_starts_at…voting_ends_at`
  (max 30 days, end in the future), closes by time (no command). Voters: participants (`projects`) of the project's
  institution, not team members. Results hidden from non-committee until closed. Off when `voting_enabled` is false.
- **P7-G Privacy (Law 18-07)**: public pages show no personal names — projects: title, summary, category, causes,
  status, team size, votes (closed); incubator: venture name, tagline, pitch day, rank, social-enterprise badge. A
  project is public only when the lead ticks `is_public` (consent text) and it is showcased; a journey only when the
  student ticks `is_public`. Private files on disk `local` through authorised routes.
- **P7-H Erasure**: purge removes the member's team rows (lead leaves → oldest remaining member becomes lead; no member
  left → project force-deleted with its media), votes, journey (force delete, cascades canvases, submissions, feedback,
  entries, scores of entries) and pitch scores they gave; reviews and feedback they wrote stay with a null author.
- **P7-I Notifications** use a new `NotificationCategory::Projects` (`projects`, mail default on, icon
  `OutlinedLightBulb`) for both SRFP and MFI.
- **P7-J Committee recipients**: `ProjectCommittee::for(int $institutionId, string $permission)` = active users with the
  permission whose `institution_id` is that institution, plus national admins only when the institution has none.

---

## 1. Existing interface used (never changed)
`BelongsToInstitution`, `CurrentInstitution::runUnrestricted`, `ChecksInstitution` (`sameInstitution`),
`HasPublicUuid`, `HasTranslatedLabel`, `NavigationGroup::{Projects,Settings}`, `AsrSettingsPage`, `FeatureSettings`
flags `projects`, `incubator` (exist), `CampusParticipation::{isParticipant,isTeacherParticipant,featureOn}` (feature
string `projects` / `incubator`; core only updates its docblock), `ContentSanitizer` (not needed: all texts plain),
`Cause` (+ `sdg_number`, `active()` scope), `UserProfile` (faculty, level), `User::primaryRole()/isAdministrator()`,
`InstitutionFields`, `ScopedRules`, `LocalizedRoutes::register`, `Modules` (`module_routes`), `AddRobotsTag`,
`PurgeDeletedAccount`, `ExportPersonalData`, `ActivityPresenter`, `DemoUserSeeder::ENVIRONMENTS`,
`SendsByPreference` + `CategorisedNotification`, `NotificationPreferences`, `Event` (optional link of a pitch day),
Phase 5-6 file-controller pattern (`AnnouncementFileController`), `CampusWorld` (pattern only).

---

## 2. Enums (`app/Enums`, string-backed, `HasLabel` via `HasTranslatedLabel`, labels `lang/*/enums.php`; core)

| Enum | Cases (value) | Extra |
|---|---|---|
| `ProjectStatus` | Draft draft, Submitted submitted, UnderReview under_review, NeedsChanges needs_changes, Accepted accepted, InProgress in_progress, Completed completed, Rejected rejected | HasColor (gray, info, warning, warning, success, primary, success, danger); `isEditableByTeam()` (draft, needs_changes); `isShowcased()` (accepted, in_progress, completed); `canTransitionTo(self): bool` per table below |
| `ProjectCategory` | Environment environment, Education education, Health health, Culture culture, Digital digital, Solidarity solidarity, CsrAccounting csr_accounting, Other other | HasIcon |
| `ProjectMemberRole` | Lead lead, Member member | — |
| `ReviewCriterion` | Relevance relevance, Feasibility feasibility, Impact impact, Innovation innovation, Sustainability sustainability | `description()` (`projects.criteria_help.<value>`, owned by p7-srfp; core seeds the 5 keys) |
| `ReviewRecommendation` | Accept accept, Revise revise, Reject reject | HasColor (success, warning, danger) |
| `MfiStage` | Idea idea, Validation validation, Prototype prototype, Pitch pitch, Launch launch | HasIcon; `position(): int` (1–5); `next(): ?self`; `isAtLeast(self): bool` |
| `StageSubmissionStatus` | Pending pending, Approved approved, Returned returned | HasColor |
| `PitchDayStatus` | Draft draft, Scoring scoring, Closed closed | HasColor |
| `PitchCriterion` | Problem problem, Solution solution, Market market, Team team, Presentation presentation | — |
| `NotificationCategory` (edit) | + Projects projects | icon `OutlinedLightBulb`; `mailDefault()` true |

Transitions (`canTransitionTo`): draft→submitted; submitted→draft (withdraw), submitted→under_review;
under_review→needs_changes|accepted|rejected; needs_changes→submitted|under_review (P7-D); accepted→in_progress;
in_progress→completed. Nothing leaves completed or rejected.

Arabic labels: مسودة / مُرسَل / قيد التقييم / يحتاج إلى تعديلات / مقبول / قيد الإنجاز / منجَز / مرفوض · البيئة / التعليم /
الصحة / الثقافة والتراث / الرقمنة / التضامن الاجتماعي / محاسبة المسؤولية الاجتماعية / أخرى · قائد الفريق / عضو ·
الملاءمة / قابلية التنفيذ / الأثر / الابتكار / الاستدامة · القبول / المراجعة والتعديل / الرفض · الفكرة / التحقق /
النموذج الأولي / العرض أمام لجنة التحكيم / الإطلاق · بانتظار المراجعة / معتمدة / أُعيدت للتعديل · مسودة / التحكيم جارٍ /
مُغلق · وضوح المشكلة / الحل / السوق / الفريق / جودة العرض · المشاريع والاحتضان.

---

## 3. Schema (core; every FK column indexed; additive only; migrations `2026_11_21_7000NN_*`)

| Table | Columns | Indexes / FKs |
|---|---|---|
| `projects` (soft deletes) | id, uuid unique, institution_id FK, lead_id FK users null nullOnDelete, title string(160), summary string(500), problem text null, target_community string(500) null, solution text null, category string(30), budget_estimate decimal(12,2) null, duration_months unsignedTinyInteger null, required_support text null, status string(20) default draft, submitted_at ts null, decided_at ts null, decided_by FK users null nullOnDelete, decision_note text null, is_public bool default false, voting_starts_at ts null, voting_ends_at ts null, completed_at ts null, timestamps | (institution_id, status), (status, voting_ends_at), lead_id, decided_by |
| `cause_project` | id, cause_id FK cascade, project_id FK cascade | unique(project_id, cause_id), cause_id |
| `project_members` | id, project_id FK cascade, user_id FK cascade, role string(20), joined_at ts, timestamps | unique(project_id, user_id), user_id |
| `project_reviews` | id, uuid unique, project_id FK cascade, reviewer_id FK users null nullOnDelete, assigned_by FK users null nullOnDelete, scores json null, total decimal(5,2) null, recommendation string(20) null, public_comment text null, private_comment text null, submitted_at ts null, timestamps | unique(project_id, reviewer_id), reviewer_id, assigned_by |
| `project_votes` | id, project_id FK cascade, user_id FK cascade, created_at | unique(project_id, user_id), user_id |
| `mfi_journeys` (soft deletes) | id, uuid unique, institution_id FK, user_id FK cascade unique, mentor_id FK users null nullOnDelete, project_id FK projects null nullOnDelete, venture_name string(120) null, tagline string(255) null, stage string(20) default idea, is_social_enterprise bool default false, is_public bool default false, launched_at ts null, timestamps | (institution_id, stage), mentor_id, project_id |
| `lean_canvases` | id, mfi_journey_id FK cascade, version unsignedInteger, problem, customer_segments, unique_value_proposition, solution, channels, revenue_streams, cost_structure, key_metrics, unfair_advantage (each text null), author_id FK users null nullOnDelete, created_at | unique(mfi_journey_id, version), author_id |
| `mfi_stage_submissions` | id, uuid unique, mfi_journey_id FK cascade, stage string(20), notes text, status string(20) default pending, reviewed_by FK users null nullOnDelete, reviewed_at ts null, review_note string(1000) null, timestamps | (mfi_journey_id, status), reviewed_by |
| `mfi_feedback` | id, uuid unique, mfi_journey_id FK cascade, author_id FK users null nullOnDelete, lean_canvas_id FK null nullOnDelete, body text, timestamps | (mfi_journey_id, created_at), author_id, lean_canvas_id |
| `pitch_days` (soft deletes) | id, uuid unique, institution_id FK, event_id FK null nullOnDelete, title string(160), description text null, held_on date, status string(20) default draft, winners_count unsignedTinyInteger default 3, closed_at ts null, timestamps | (institution_id, held_on), event_id |
| `pitch_day_jurors` | id, pitch_day_id FK cascade, user_id FK cascade, created_at | unique(pitch_day_id, user_id), user_id |
| `pitch_entries` | id, uuid unique, pitch_day_id FK cascade, mfi_journey_id FK cascade, average_score decimal(5,2) null, rank unsignedSmallInteger null, is_winner bool default false, timestamps | unique(pitch_day_id, mfi_journey_id), mfi_journey_id, (pitch_day_id, is_winner) |
| `pitch_scores` | id, pitch_entry_id FK cascade, juror_id FK users cascade, scores json, total decimal(5,2), comment string(1000) null, timestamps | unique(pitch_entry_id, juror_id), juror_id |

Settings `database/settings/2026_11_21_700100_create_project_settings.php` (group `projects`, `App\Settings\
ProjectSettings`, registered in `config/settings.php`): `max_team_size` 6 (2–10), `rubric_weights` array
{relevance 20, feasibility 20, impact 25, innovation 15, sustainability 20} (0–100 each, sum > 0), `voting_enabled` true,
`attachment_max_kb` 10240.

`config/asr.php` additions: `projects` (`title_max` 160, `summary_max` 500, `text_max` 5000, `attachments_max_files` 5,
`attachment_mimes` [pdf, docx, pptx, xlsx, jpeg, png, webp], `voting_max_days` 30, `public_limit` 24, `limits`
{`votes_per_minute` 30, `downloads_per_minute` 60}), `incubator` (`canvas_block_max` 2000, `notes_max` 5000,
`feedback_max` 2000, `evidence_max_files` 3, `evidence_max_kb` 10240, `evidence_mimes` [pdf, docx, pptx, jpeg, png,
webp], `public_limit` 24, `limits` {`feedback_per_hour` 30, `downloads_per_minute` 60}). `public_site.module_routes.
projects` = `'projects.index'`, `incubator` = `'incubator.index'` — each set by its track once its route exists.

---

## 4. Models (core; `#[Fillable]`, `casts()`, `@property` docs, factories with Arabic text)

- **Project** — `BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, LogsActivity, SoftDeletes`,
  `HasMedia`; `ATTACHMENTS_COLLECTION = 'attachments'` (disk `local`, MIME list from config); casts (status, category,
  `budget_estimate` decimal:2, dates, bools); `lead()` (withTrashed), `members()` (HasMany ProjectMember), `users()`
  (BelongsToMany via `project_members`, pivot role/joined_at), `causes()` (BelongsToMany `cause_project`), `reviews()`,
  `submittedReviews()`, `votes()`, `decider()`, `journeys()` (HasMany MfiJourney); scopes `showcased()`, `publicShowcase()`
  (showcased + is_public), `votingOpen()` (starts ≤ now < ends); `isMember(User)`, `isLead(User)`, `votingIsOpen()`,
  `votingHasClosed()`, `averageTotal(): ?float` (mean of submitted totals). Logs title, status, is_public,
  voting_starts_at, voting_ends_at (dirty only).
- **ProjectMember** — `project()`, `user()`; role cast. **ProjectVote** — `project()`, `user()`; `UPDATED_AT = null`.
- **ProjectReview** — `HasFactory, HasPublicUuid`; `project()`, `reviewer()` (withTrashed), `assigner()`; casts `scores`
  array, `total` decimal:2, recommendation, `submitted_at`; scopes `submitted()`, `pending()`; `isSubmitted()`.
- **MfiJourney** — `BelongsToInstitution, HasFactory, HasPublicUuid, SoftDeletes`; `student()` (`user_id`, withTrashed),
  `mentor()`, `project()`, `canvases()` (by version desc), `latestCanvas()` (HasOne latestOfMany `version`),
  `submissions()`, `pendingSubmission()` (HasOne, pending), `feedback()` (newest first), `entries()`; `isLaunched()`.
- **LeanCanvas** — `HasFactory`; `UPDATED_AT = null`; `BLOCKS` const (the 9 column names in canvas order); `journey()`,
  `author()`; `blocks(): array<string, ?string>`.
- **MfiStageSubmission** — `HasFactory, HasPublicUuid, InteractsWithMedia`, `HasMedia`; `EVIDENCE_COLLECTION =
  'evidence'` (disk `local`); `journey()`, `reviewer()`; casts stage, status.
- **MfiFeedback** — `HasFactory, HasPublicUuid`; `$table = 'mfi_feedback'`; `journey()`, `author()` (withTrashed), `canvas()`.
- **PitchDay** — `BelongsToInstitution, HasFactory, HasPublicUuid, LogsActivity, SoftDeletes`; `event()`, `jurors()`
  (BelongsToMany users via `pitch_day_jurors`, `withPivot('created_at')`), `entries()` (rank asc nulls last);
  `isJuror(User)`; logs title, status, held_on.
- **PitchEntry** — `HasFactory, HasPublicUuid`; `pitchDay()`, `journey()`, `scores()`. **PitchScore** — `entry()`,
  `juror()`; casts `scores` array, `total` decimal:2.
- `User` gets nothing new (relations stay on the new models; no shared edit).

Factories: `ProjectFactory` (`submitted()`, `underReview()`, `needsChanges()`, `accepted()`, `inProgress()`,
`completed()`, `rejected()`, `public()`, `votingOpen()`, `votingClosed()`, `withTeam(User $lead, iterable $members =
[])`), `ProjectReviewFactory` (`submitted()`), `MfiJourneyFactory` (`atStage(MfiStage)`, `withMentor(User)`,
`public()`), `LeanCanvasFactory`, `MfiStageSubmissionFactory` (`approved()`, `returned()`), `MfiFeedbackFactory`,
`PitchDayFactory` (`scoring()`, `closed()`), `PitchEntryFactory`, `PitchScoreFactory`.

---

## 5. Access

### 5.1 Who uses what (feature flag must be on: SRFP `projects`, MFI/pitch `incubator`)
| | student | teacher | institution_admin | admin | partner |
|---|---|---|---|---|---|
| My projects + workspace (create, team, submit) | ✓ | — | — | — | — |
| Project voting page | ✓ | ✓ | — | — | — |
| Project reviews (assigned) | — | ✓ | — | — | — |
| ProjectResource (committee) | — | — | ✓ perm | ✓ perm | — |
| My journey (MFI) | ✓ | — | — | — | — |
| Mentees | — | ✓ (as mentor) | — | — | — |
| Pitch jury page | — | ✓ (as juror) | ✓ (as juror) | ✓ (as juror) | — |
| MfiJourneyResource, PitchDayResource | — | — | ✓ perm | ✓ perm | — |
"Participant" = `CampusParticipation::isParticipant($user, 'projects'|'incubator')`; student participant = participant
with primary role student.

### 5.2 Policies (core, complete; registered in a new `app/Providers/ProjectsServiceProvider.php`)
`same` = `sameInstitution`; `committee(perm)` = permission && same; `team` = `isMember`.
- **ProjectPolicy**: `viewAny` = `ViewAny:Project` || participant; `view` = same && (`View:Project` || team || assigned
  reviewer (any review row) || (participant && showcased && voting_starts_at ≠ null)); `create` = student participant;
  `update` (content) = team && `isEditableByTeam()`; `manageTeam` = lead && `isEditableByTeam()`; `leave` = team && !lead;
  `submit` = lead && status canTransitionTo submitted/under_review from editable; `withdraw` = lead && submitted;
  `delete` = (lead && draft) || committee(`Delete:Project`); `restore`/`forceDelete` = committee perms; `deleteAny` =
  `DeleteAny:Project`; `assignReviewers` = committee(`Update:Project`) && status ∈ {submitted, under_review};
  `decide` = committee(`Update:Project`) && under_review; `start` = (lead || committee(`Update:Project`)) && accepted;
  `complete` = committee(`Update:Project`) && in_progress; `manageVoting` = committee(`Update:Project`) && showcased &&
  `ProjectSettings::voting_enabled`; `vote` = participant && same && votingIsOpen && !team && voting_enabled;
  `viewVoteCount` = committee(`View:Project`) || votingHasClosed; `downloadAttachments` = view && (team ||
  reviewer || `View:Project`).
- **ProjectReviewPolicy**: `view` = reviewer || committee(`View:Project`) of the project; `update` (score) = reviewer &&
  project under_review && reviewer is an active teacher; `delete` (unassign) = `assignReviewers(project)` && !submitted;
  `viewPrivateComment` = committee(`View:Project`) || reviewer. Team sees only public comment + recommendation of
  submitted reviews (through the workspace, never this policy's `view`).
- **ProjectMemberPolicy**, **ProjectVotePolicy**: `viewAny`/`view` delegate to `view(project)`; writes false (services).
- **MfiJourneyPolicy**: `viewAny` = `ViewAny:MfiJourney` || participant(`incubator`); `view` = owner || mentor ||
  committee(`View:MfiJourney`) || juror of a pitch day with an entry of it; `create` = student participant && no journey
  (incl. trashed); `update` (details, canvas, mentor choice, link project) = owner && !launched; `submitStage` = owner &&
  no pending submission && !launched; `mentor` (feedback) = (mentor_id = user && teacher participant) ||
  committee(`Update:MfiJourney`); `reviewStage` = `mentor` && user ≠ owner; `assignMentor` = committee(`Update:MfiJourney`);
  `delete`/`restore`/`forceDelete`/`deleteAny` = committee perms (students cannot delete).
- **LeanCanvasPolicy**, **MfiStageSubmissionPolicy**, **MfiFeedbackPolicy**: `view` delegates to `view(journey)`; writes
  false. `MfiStageSubmissionPolicy::review` = `reviewStage(journey)` && pending.
- **PitchDayPolicy**: standard 8 with `*:PitchDay` + same; `manageJury`/`manageEntries` = `Update:PitchDay` && same &&
  !closed; `openScoring` = update && draft && ≥ 1 juror && ≥ 1 entry; `close` = update && scoring; `score` = juror &&
  scoring && same && user active.
- **PitchEntryPolicy**, **PitchScorePolicy**: `view` = `view(pitchDay)` || (entry's journey owner && pitch day closed);
  writes false.

### 5.3 Permissions (core; `config/asr-permissions.php` group `projects` after `activities`)
`projects`: the eight `ViewAny/View/Create/Update/Delete/Restore/ForceDelete/DeleteAny` for `Project`, `MfiJourney`,
`PitchDay`, plus `View:ManageProjectSettings`. Roles: admin all; institution_admin all but
`View:ManageProjectSettings`; teacher, student, partner, media_cell none. Shield: `resources.manage` +=
`App\Filament\Admin\Resources\{Projects\ProjectResource,MfiJourneys\MfiJourneyResource,PitchDays\PitchDayResource}`
(8 abilities); `pages.exclude` += every page of §8.1. Labels in `lang/*/asr.php`. `PermissionsMatrixCommand`: group
title + business-rule lines (P7-B: leads/members, reviewers, mentors, jurors); regenerate `docs/permissions.md`; update
the expected group list in `tests/Feature/Core/RolesAndPermissionsTest.php`; `CrossModuleConsistencyTest` green.

---

## 6. Services (`final`, stateless, injected; writes `Gate::forUser($actor)->authorize()`, `DB::transaction`, business
refusals throw the domain exception with a translated message; pages catch it → danger notification; rate limits via
`RateLimiter::attempt` key `<domain>:{bucket}:{id}`; notifications dispatched after commit)

**Core-complete** (`app/Support/Projects`, `app/Support/Incubator`):
```php
final class ProjectsException extends RuntimeException {}       // + Incubator\IncubatorException
final class RubricScorer {                                       // P7-E; reads ProjectSettings
    /** @return list<ReviewCriterion> */ public function activeCriteria(): array;  // weight > 0, enum order
    /** @param array<string,int> $scores */ public function projectTotal(array $scores): float; // throws ProjectsException if a criterion missing/out of 1..5
    /** @param array<string,int> $scores */ public function pitchTotal(array $scores): float;
}
final class ProjectCommittee {                                   // P7-J
    /** @return Builder<User> */ public function for(int $institutionId, string $permission): Builder;
}
final class ProjectUrls { // panel-aware; null when the recipient cannot open it
    public function workspace(Project $p, User $u): ?string;    public function review(ProjectReview $r, User $u): ?string;
    public function voting(User $u): ?string;                   public function committeeProject(Project $p, User $u): ?string;
    public function journey(MfiJourney $j, User $u): ?string;   // owner → MyJourney, mentor → MenteeJourney, committee → resource view
    public function pitchJury(PitchDay $d, User $u): ?string;
}
```

**Track-owned** (core ships exact signatures; reads return safe empty values, writes throw
`LogicException('Phase 7: <track>')`). `$data` keys = §3 column names.

```php
// p7-srfp — app/Support/Projects
final class ProjectService {
    public function create(User $lead, array $data): Project;             // status draft; lead member row; causes via $data['cause_ids']
    public function update(User $actor, Project $project, array $data): Project; // editable only; is_public by lead only
    public function addMember(User $lead, Project $project, User $student): void;  // same institution, active student participant, ≤ max_team_size; notifies ProjectMemberAdded
    public function removeMember(User $actor, Project $project, User $member): void; // lead removes / member leaves; lead never removed
    public function submit(User $lead, Project $project): void;          // required fields + ≥1 cause; P7-D
    public function withdraw(User $lead, Project $project): void;        // submitted → draft
    public function delete(User $actor, Project $project): void;
}
final class ProjectWorkflow {
    /** @param iterable<User> $reviewers */
    public function assignReviewers(User $actor, Project $project, iterable $reviewers): void; // active teachers of the institution; submitted → under_review; ReviewAssigned
    public function unassignReviewer(User $actor, ProjectReview $review): void;  // pending only
    public function decide(User $actor, Project $project, ProjectStatus $decision, ?string $note): void; // needs_changes|accepted|rejected; accept/reject need ≥1 submitted review; note required for needs_changes/rejected
    public function start(User $actor, Project $project): void;          // accepted → in_progress
    public function complete(User $actor, Project $project, ?string $note): void; // in_progress → completed, completed_at
}
final class ReviewService {
    /** @param array<string,int> $scores */
    public function save(User $reviewer, ProjectReview $review, array $scores, ?ReviewRecommendation $recommendation,
        ?string $publicComment, ?string $privateComment, bool $submit): ProjectReview; // submit requires all active criteria + recommendation; total via RubricScorer; ReviewSubmitted to committee on submit
    /** @return Builder<ProjectReview> */ public function assignedTo(User $reviewer): Builder; // pending first
}
final class ProjectVoting {
    public function open(User $actor, Project $project, CarbonImmutable $endsAt): void;  // starts now; ≤ voting_max_days
    public function close(User $actor, Project $project): void;          // ends now
    public function vote(User $voter, Project $project): void;           // idempotent; rate limited
    public function withdraw(User $voter, Project $project): void;
    public function hasVoted(User $voter, Project $project): bool;
    /** @return Builder<Project> */ public function openFor(User $voter): Builder;     // same institution, window open
    /** @return Builder<Project> */ public function closedFor(User $voter): Builder;   // window closed, last 90 days
}
final class ProjectEraser { public function eraseMember(User $user): void; /** @return array<string,mixed> */ public function exportMember(User $user): array; }
final class PublicProjects { /** @return list<array<string,mixed>> */ public function cards(int $institutionId, Locale $locale, int $limit): array; }

// p7-mfi — app/Support/Incubator
final class JourneyService {
    public function start(User $student, array $data): MfiJourney;       // stage idea
    public function updateDetails(User $student, MfiJourney $journey, array $data): MfiJourney; // venture_name, tagline, is_social_enterprise, project_id (own SRFP project only), is_public
    public function saveCanvas(User $student, MfiJourney $journey, array $blocks): LeanCanvas; // new version only when a block changed; else returns latest
    public function chooseMentor(User $student, MfiJourney $journey, ?User $teacher): void; // active teacher participant, same institution; MentorChosen
    public function assignMentor(User $actor, MfiJourney $journey, ?User $teacher): void;   // committee
    public function dropMentee(User $teacher, MfiJourney $journey): void;
    /** @param list<TemporaryUploadedFile|UploadedFile> $files */
    public function submitStage(User $student, MfiJourney $journey, string $notes, array $files = []): MfiStageSubmission; // idea needs latest canvas with problem, solution, unique_value_proposition
    public function reviewStage(User $reviewer, MfiStageSubmission $submission, bool $approve, ?string $note): void; // approve → stage next() (launch approved → launched_at); returned needs note
    public function postFeedback(User $author, MfiJourney $journey, string $body, ?LeanCanvas $canvas = null): MfiFeedback; // rate limited
    /** @return Builder<MfiJourney> */ public function menteesOf(User $teacher): Builder;
}
final class PitchDayService {
    public function addJuror(User $actor, PitchDay $day, User $juror): void;      // active teacher/admin/institution admin of the institution; JurorAssigned
    public function removeJuror(User $actor, PitchDay $day, User $juror): void;   // deletes that juror's scores
    public function addEntry(User $actor, PitchDay $day, MfiJourney $journey): PitchEntry; // same institution, stage ≥ pitch
    public function removeEntry(User $actor, PitchEntry $entry): void;
    public function openScoring(User $actor, PitchDay $day): void;
    /** @param array<string,int> $scores */
    public function score(User $juror, PitchEntry $entry, array $scores, ?string $comment): PitchScore; // upsert; juror cannot score own journey
    public function close(User $actor, PitchDay $day): void;   // average of totals, dense rank by average desc (ties share rank), is_winner = rank ≤ winners_count and scored; PitchDayResults to entrants
    /** @return Builder<PitchDay> */ public function juryDaysOf(User $juror): Builder;
}
final class IncubatorEraser { public function eraseMember(User $user): void; /** @return array<string,mixed> */ public function exportMember(User $user): array; }
final class PublicIncubator { /** @return list<array<string,mixed>> */ public function winners(int $institutionId, Locale $locale, int $limit): array; }
```

---

## 7. Content and files
All texts are plain (escaped on output, `nl2br` for multi-line); lengths from `config/asr.php`. Attachments
(`Project::ATTACHMENTS_COLLECTION`, `MfiStageSubmission::EVIDENCE_COLLECTION`) on disk `local` through authorised
routes (§8.4) following the Phase 5-6 `AnnouncementFileController` pattern (media by `uuid`, model type + collection
checked, parent loaded through the scoped query, 404 unless the policy allows, `$media->toResponse()` +
`X-Content-Type-Options: nosniff`, `throttle:<limiter>`). Max size from `ProjectSettings::attachment_max_kb` /
`incubator.evidence_max_kb`.

---

## 8. Panels and routes

### 8.1 Pages (`App\Filament\Shared\Pages\…`; owner builds; core ships stubs)
| Class (owner) | Slug | Panels + rule (canAccess) | Nav (label ar · icon · sort) |
|---|---|---|---|
| `Projects\MyProjects` (srfp) | `projects` | student + student participant | «مشاريعي» · OutlinedLightBulb · 9 |
| `Projects\ProjectWorkspace` (srfp) | `projects/{project}` | student + `view` | hidden |
| `Projects\ProjectVoting` (srfp) | `project-voting`, `#[Url] tab` (open/results) | student, teacher + participant + voting_enabled | «التصويت على المشاريع» · OutlinedHandThumbUp · 10 |
| `Projects\ProjectReviews` (srfp) | `project-reviews` | teacher + teacher participant | «تقييم المشاريع» · OutlinedClipboardDocumentCheck · 12; badge = pending reviews |
| `Projects\ReviewProject` (srfp) | `project-reviews/{review}` | teacher + `ProjectReview` `view` | hidden |
| `Incubator\MyJourney` (mfi) | `incubator` | student + student participant (`incubator`) | «استثماري المستقبلي» · OutlinedRocketLaunch · 11 |
| `Incubator\Mentees` (mfi) | `mentees` | teacher + teacher participant | «الطلبة الذين أرافقهم» · OutlinedAcademicCap · 13; badge = pending stage submissions |
| `Incubator\MenteeJourney` (mfi) | `mentees/{journey}` | teacher + `mentor` | hidden |
| `Incubator\PitchJury` (mfi) | `pitch-jury`, `#[Url] day` (uuid) | teacher, admin + incubator flag + `juryDaysOf()` not empty | «لجان التحكيم» · OutlinedTrophy · 14 (admin group Projects) |

Pages with a `{record}` bind by UUID through the scoped query, 404 unless allowed; every Livewire method re-resolves
its target by UUID and authorises again. Views: single root, `x-filament::*` components, logical utilities, mirrored
directional icons, mobile-first.
- **MyProjects**: own projects (lead or member) as cards (status badge, team size, updated); "new project" action (title,
  summary, category → creates draft → redirect to workspace).
- **ProjectWorkspace**: status stepper; Filament schema form (§3 fields + causes multi from active causes + attachments)
  read-only unless `update`; team panel (add member: search active students of the institution, remove, leave);
  `is_public` consent checkbox (lead); submit / withdraw / start actions per policy; decision note; submitted reviews'
  recommendation + public comment (reviewer name hidden: «مُقيِّم ١»…); votes after close.
- **ProjectVoting**: open tab = cards with summary, causes, vote/withdraw toggle, days left; results tab = closed
  windows with counts, sorted desc.
- **ProjectReviews / ReviewProject**: list assigned (pending first: project title, status, assigned date); review page =
  read-only project details + attachments links + rubric form (one 1–5 radio row per active criterion with help text,
  recommendation, public and private comments), "save draft" and "submit"; live weighted total.
- **MyJourney**: start form when none; else horizontal stepper of `MfiStage` (current highlighted, launched state),
  details form, Lean Canvas 9-block grid form (3 columns desktop, 1 mobile; version badge + "previous versions" read-only
  slide-over), stage submission form (notes + files) or pending/returned status with note, mentor picker, feedback
  thread (read-only for student), pitch results of closed days.
- **Mentees / MenteeJourney**: mentees table (student, venture, stage, pending submission); journey view: canvas latest
  + versions, submissions with approve / return (note), feedback composer, "stop mentoring".
- **PitchJury**: assigned pitch days (status scoring first); selecting a day shows its entries (venture, tagline, stage,
  latest canvas link-free summary) with the 1–5 rubric per `PitchCriterion` + comment, own saved total per entry.

### 8.2 Admin resources (`App\Filament\Admin\Resources\…`, group `NavigationGroup::Projects`; `InstitutionFields` filter)
- **Projects\ProjectResource** (srfp; slug `srfp-projects`; sort 10 «مشاريع SRFP»): list (title, lead, category, status, reviews
  submitted/assigned, average total, votes, submitted_at; filters status, category, institution); no create/edit
  pages; `View` page = infolist (all fields, causes, team, attachments links, decision note, activity of transitions) +
  relation manager **Reviews** (reviewer, recommendation, total, submitted, private comment; actions assign reviewers
  (multi select of active teachers of the institution), unassign) + header actions per policy: request changes,
  accept, reject (note modal), start, complete, open voting (end date), close voting; delete/restore.
- **MfiJourneys\MfiJourneyResource** (mfi; slug `incubator-journeys`; sort 20 «مسارات الاحتضان»): list (student, venture, stage, mentor, pending
  submission, social enterprise; filters stage, has mentor); `View` page = details, latest canvas, relation managers
  **Submissions** (approve / return) and **Feedback** (read + post); action assign mentor.
- **PitchDays\PitchDayResource** (mfi; sort 30 «أيام العرض والتحكيم»): CRUD (title, description, held_on, event link
  select of the institution's events, winners_count 1–10); relation managers **Jurors** (attach/detach via service) and
  **Entries** (add journeys at stage ≥ pitch, remove, columns average, rank, winner, scores count); actions open
  scoring, close (confirmation).
- **ManageProjectSettings** (srfp; `App\Filament\Admin\Pages\Settings`, `AsrSettingsPage`, group Settings sort 80, key
  `projects`): `max_team_size`, the five weights (with help «الوزن 0 يعني عدم احتساب المعيار»), `voting_enabled`,
  `attachment_max_kb` 512–20480.

### 8.3 Routes (core adds them; controllers owned as noted)
In the `auth` group of `routes/web.php`:
- `GET /projects/files/{media}` → `Projects\ProjectFileController` (srfp), `projects.files.show`, `throttle:project-files`.
- `GET /incubator/files/{media}` → `Incubator\IncubatorFileController` (mfi), `incubator.files.show`,
  `throttle:incubator-files`.
Public (inside `LocalizedRoutes::register` in the `institution.public` group, `AddRobotsTag::INDEXABLE_DEFAULT` true):
- `GET /projects` → `PublicSite\PublicProjectController@index` (srfp), `projects.index`, Inertia `projects/Index`
  (Vue, `PublicLayout`, cards per P7-G, category filter chips client-side, empty state).
- `GET /incubator` → `PublicSite\PublicIncubatorController@index` (mfi), `incubator.index`, Inertia `incubator/Index`
  (short program explainer of the five stages + winners cards, empty state).
Limiters (core, `ProjectsServiceProvider`): `project-files`, `incubator-files` (per user per minute from config).
No console commands.

---

## 9. Notifications
All: `ShouldQueue`, `afterCommit()`, `#[DeleteWhenMissingModels]`, implement `CategorisedNotification` with category
`NotificationCategory::Projects`, use `SendsByPreference` (`toFilament()`), recipient's locale, never the actor,
`shouldSend()` re-checks the recipient can still view the target, user text escaped with `e()`, action URL from
`ProjectUrls`, `viewData` with target UUID (+ `actor_uuid`).

| Class (`app/Notifications/…`) | Owner | Recipients |
|---|---|---|
| `Projects\ProjectSubmitted` | srfp | committee (`Update:Project`) |
| `Projects\ProjectStatusChanged` | srfp | team except actor (text per new status + note) |
| `Projects\ProjectMemberAdded` | srfp | added student |
| `Projects\ReviewAssigned` | srfp | reviewer (also on P7-D reopen) |
| `Projects\ReviewSubmitted` | srfp | committee (`Update:Project`) |
| `Incubator\StageSubmitted` | mfi | mentor, else committee (`Update:MfiJourney`) |
| `Incubator\StageReviewed` | mfi | student (approved / returned + note) |
| `Incubator\MentorFeedbackPosted` | mfi | student |
| `Incubator\MentorChosen` | mfi | teacher (chosen or assigned) |
| `Incubator\JurorAssigned` | mfi | juror |
| `Incubator\PitchDayResults` | mfi | entrants' students (rank, winner) |

`PurgeDeletedAccount::NOTIFICATIONS_ABOUT_THE_ACCOUNT` gains `ProjectMemberAdded`, `StageSubmitted`, `MentorChosen`
(core).

---

## 10. Privacy and audit (core wires; tracks fill)
Erasers called by core from `PurgeDeletedAccount::purge()` (before `forceDelete()`) and `ExportPersonalData` (keys
`projects`, `incubator`): `Projects\ProjectEraser` (srfp; P7-H; export = projects (title, role, status), reviews
written (count), votes (count)), `Incubator\IncubatorEraser` (mfi; P7-H; export = journey details, latest canvas,
submissions (stage, status, notes), feedback written (count), pitch results). `ActivityPresenter`: SUBJECT_TYPES +=
Project (title; `ProjectResource` view), PitchDay (title; `PitchDayResource` edit); events `status_changed`,
`reviewers_assigned`, `voting_opened`, `voting_closed`, `stage_approved`, `stage_returned`, `pitch_closed` labelled in
`admin.activities.events.*` (core adds labels). Stage reviews are logged with manual `activity()` on subject
`MfiJourney` (core adds MfiJourney to SUBJECT_TYPES; title = venture_name ?? student name; `MfiJourneyResource` view).
Nothing is logged for votes, feedback or canvas versions (the versions are the history).

---

## 11. Translations
ar (default), fr, en, identical keys; natural MSA; unit before a varying number («عدد الأصوات: :count», «المجموع:
:total من 100»); no hardcoded UI text.
- New PHP files (core creates each with the keys it needs; the named track owns them afterwards): `projects.php`
  (srfp; core seeds `criteria_help.*`, `errors.*` used by core classes), `incubator.php` (mfi; core seeds
  `canvas.blocks.*` labels + help for the 9 blocks).
- New public Vue locale files `resources/js/i18n/locales/{ar,en,fr}/projects.json` (srfp) and `incubator.json` (mfi);
  each track registers its namespace in `resources/js/i18n/messages/*.ts` (one-line Edit, as `events.json` is).
- Core edits: `enums.php`, `models.php` (every §4 model + attributes), `navigation.php` (page labels), `asr.php`
  (permission labels + group `projects`), `admin.php` (activity events), `settings.php` (`pages.projects`,
  `groups.projects`), `notifications.php` (`categories_help.projects`). Tracks needing a key in a core file ask the
  integrator.

---

## 12. Demo seed (`DemoUserSeeder::ENVIRONMENTS` only; unrestricted; logging off; idempotent; deterministic;
models/factories only, no notifications; Arabic text). Core adds the two stub seeders to the demo block of `DatabaseSeeder`.
- `DemoProjectSeeder` (srfp): 8 projects of the demo institution covering every status — «تدوير النفايات البلاستيكية
  في قصور غرداية», «منصة دعم مدرسي لتلاميذ الأحياء الهشة», «ترشيد استهلاك مياه السقي في الواحة», «محو الأمية الرقمية لكبار
  السن», «تقرير المسؤولية الاجتماعية لمؤسسات وادي ميزاب» (csr_accounting), «حديقة جماعية في الحي الجامعي», «قافلة
  توعية صحية في المناطق النائية», «أرشيف رقمي للتراث المزابي»; `student@` leads one under review with 2 reviews by
  `teacher@` and another teacher (one submitted); one accepted with open voting, one completed with closed voting
  and votes; 3 public showcased.
- `DemoIncubatorSeeder` (mfi): `student@` journey «تمور الواحة للتصدير» at validation with 2 canvas versions, mentor
  `teacher@`, 2 feedback, 1 pending submission; 5 other journeys at various stages (one launched, one social enterprise
  linked to an SRFP project); 1 closed pitch day «يوم العرض الأول ٢٠٢٦» with 4 ranked entries, 3 public winners; 1
  scoring pitch day with `teacher@` as juror.

---

## 13. Tests (Pest; `tests/Feature/Projects/<Track>/…`; narrow runs with `VIEW_COMPILED_PATH=/tmp/asr-views-<label>`)
Fixture (core) `Tests\Feature\Projects\Support\ProjectWorld::create()`: institutions A and B each with institution
admin, `reviewer` and `mentor` teachers, students `lead`, `member`, `outsider`; national admin, partner; per
institution a draft project (lead + member), an under-review project (lead) with a pending review for `reviewer`, an
accepted public project with open voting, a journey of `lead` mentored by `mentor` with one canvas, a scoring pitch
day with `reviewer` as juror and the journey as entry. Built unrestricted.
- **core**: schema; enums (`canTransitionTo` table exhaustive, `MfiStage::next`); models (relations, scopes
  `showcased/publicShowcase/votingOpen`, `averageTotal`, canvas `blocks()`); `RubricScorer` (weights, zero weight,
  invalid scores); `ProjectCommittee`; `ProjectUrls`; policy matrix (ability × role × ownership/assignment ×
  institution × flag off); permissions/Shield/matrix; every §8.1 page and §8.2 resource: 200 allowed, 403 wrong
  panel/role/flag off, 404 other institution; eraser wiring; new notification category in settings page.
- **p7-srfp**: create/update/editable states, team add (cap, other institution, non-student, inactive) / remove /
  leave, submit validation, withdraw, every transition allowed/refused (incl. P7-D reset + re-notify), decision rules
  (≥ 1 submitted review, note required), reviews (draft/submit, criteria with weight 0, totals, unassign pending only,
  private comment never shown to team), voting (open/close limits, one vote, team refused, other institution refused,
  count hidden until close, setting off), attachments route (team/reviewer/committee 200, others 404), each
  notification recipients + category, activity entries, resource actions, settings page (national only), public
  `/projects` (+ fr/en, only public showcased of the public institution, no names), module nav availability, eraser
  (lead promotion, project removal, export), isolation, demo seeder idempotent.
- **p7-mfi**: start once, details (project link own only), canvas versioning (unchanged save = no version), mentor
  choose/assign/drop rules, stage submission (idea canvas requirement, one pending, evidence MIME/size), review approve/
  return (note, advance, launch), feedback (rate limit, author rules), pitch days (jurors, entries stage ≥ pitch, open
  rules, score upsert, own journey refused, close ranking with ties + winners_count, results notification), evidence
  route, each notification, resources, public `/incubator` (+ fr/en, only public winners of closed days), eraser,
  isolation, demo seeder idempotent.

---

## 14. File ownership (no overlap; shared files: small `Edit`s only, re-read just before editing)

**p7-core (stage 0, blocking)** — enums of §2 (new files) + `app/Enums/NotificationCategory.php` (one case + icon arm);
migrations of §3 + the settings migration; models, factories and policies of §4–5; `app/Settings/ProjectSettings.php`;
`app/Providers/ProjectsServiceProvider.php` (policies, limiters); core-complete classes of §6
(`app/Support/Projects/{ProjectsException,RubricScorer,ProjectCommittee,ProjectUrls}.php`,
`app/Support/Incubator/IncubatorException.php`); `tests/Feature/Projects/{Core,Support}/**`. Shared edits:
`bootstrap/providers.php`, `config/{asr,settings,asr-permissions,filament-shield}.php`, `routes/web.php`,
`app/Support/Campus/CampusParticipation.php` (docblock only), `lang/*/{enums,models,navigation,asr,admin,settings,
notifications}.php`, `PermissionsMatrixCommand.php` + `docs/permissions.md`, `ActivityPresenter.php`,
`PurgeDeletedAccount.php`, `ExportPersonalData.php`, `database/seeders/DatabaseSeeder.php`,
`tests/Feature/Core/RolesAndPermissionsTest.php`, `tests/Feature/Admin/ActivityPresenterTest.php`, Campus
notification-settings tests only if they count categories. Plus every stub of §15 (owned by the named track from
stage 1) and the initial `lang/*/{projects,incubator}.php`.

**p7-srfp** — `app/Support/Projects/{ProjectService,ProjectWorkflow,ReviewService,ProjectVoting,ProjectEraser,
PublicProjects}.php`; `app/Filament/Shared/Pages/Projects/**`; `app/Filament/Admin/Resources/Projects/**`;
`app/Filament/Admin/Pages/Settings/ManageProjectSettings.php`; `app/Http/Controllers/Projects/**`;
`app/Http/Controllers/PublicSite/PublicProjectController.php`; `resources/js/pages/projects/Index.vue`;
`resources/js/i18n/locales/{ar,en,fr}/projects.json`; `app/Notifications/Projects/**`;
`resources/views/filament/projects/**`; `lang/*/projects.php`; `database/seeders/DemoProjectSeeder.php`;
`tests/Feature/Projects/Srfp/**`. Edits: `config/asr.php` (`module_routes.projects` only),
`resources/js/i18n/messages/{ar,en,fr}.ts` (`projects` line only), sitemap only if it lists module routes.

**p7-mfi** — `app/Support/Incubator/{JourneyService,PitchDayService,IncubatorEraser,PublicIncubator}.php`;
`app/Filament/Shared/Pages/Incubator/**`; `app/Filament/Admin/Resources/{MfiJourneys,PitchDays}/**`;
`app/Http/Controllers/Incubator/**`; `app/Http/Controllers/PublicSite/PublicIncubatorController.php`;
`resources/js/pages/incubator/Index.vue`; `resources/js/i18n/locales/{ar,en,fr}/incubator.json`;
`app/Notifications/Incubator/**`; `resources/views/filament/incubator/**`; `lang/*/incubator.php`;
`database/seeders/DemoIncubatorSeeder.php`; `tests/Feature/Projects/Incubator/**`. Edits: `config/asr.php`
(`module_routes.incubator` only), `resources/js/i18n/messages/{ar,en,fr}.ts` (`incubator` line only).

**Integrator (stage 2)** — `tests/Feature/Integration/Projects/**` (student drafts with a team → submits → committee
assigns 2 reviewers → reviews submitted → needs changes → resubmit reopens reviews → accepted → voting opens, students
vote, closes, count visible → in progress → completed → appears on `/projects`; student starts a journey → canvas v1/v2
→ mentor chosen → stage approvals to pitch → pitch day scoring → close → winner on `/incubator`; account purge of a
lead/student); `docs/architecture/phase-7-contract.md` (this file); `docs/decisions.md` (ADR-096… + deviations);
`CHANGELOG.md`; cross-track fixes; the gate.

Cross-track calls only through §6 signatures and §8 names (MFI reads `Project` only through the model and
`ProjectPolicy::view`). A change needed in another track's file → ask the orchestrator.

---

## 15. Stubs core creates before stage 1 (app bootable; core tests and the existing suite green)
1. Every track service of §6 with exact signatures (reads: empty builders `whereRaw('1 = 0')`, `false`, `[]`; writes:
   `LogicException('Phase 7: p7-srfp|p7-mfi')`), both erasers (no-op, `[]`), `PublicProjects`/`PublicIncubator`
   returning `[]`.
2. Every §8.1 page (slug, navigation, `canAccess`, `mount` + 404, `$view`) with a single-root translated placeholder
   view under `resources/views/filament/{projects,incubator}/`.
3. The three §8.2 resources with `Pages\List…` + `View…` (+ `Create`/`Edit` for pitch days), empty table/infolist/form
   schema classes (verify admin-panel discovery of `App\Filament\Admin\Resources`; register explicitly if not
   discovered); `ManageProjectSettings` with its fields.
4. Controllers of §8.3 returning 404 (public pages render Inertia `projects/Index` / `incubator/Index` with an empty
   list — core creates the two minimal Vue files with an empty state, owned by the tracks afterwards), routes and
   limiters; the two demo seeders (empty `run()`) wired in `DatabaseSeeder`.
5. The three notification classes referenced by `PurgeDeletedAccount` (`ProjectMemberAdded`, `StageSubmitted`,
   `MentorChosen`) as minimal compiling stubs (contract + trait, `toFilament()` with a translated title); owned by
   their track afterwards. The other §9 classes are created by the tracks.
6. Lang skeletons (PHP + JSON); `ProjectWorld`.
Core reports "stage 0 done" with the test command run, Pint/Larastan status and deviations.

---

## 16. Working rules and verified APIs
- PowerShell: `wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run <cmd>`; env vars through a scratch bash script;
  edit via `\\wsl.localhost\Ubuntu\home\houdaifa\app\…`; `vendor/bin/pint --format agent <your files>`; Larastan level 6
  clean on your files. No `npm run build`, `migrate:fresh`, full suite (integrator only), installs, `config:cache`/
  `optimize`. Additive migrations. No throwaway files in the repo. App bootable after every write.
- Natural Arabic first, fr/en parity, RTL logical utilities, never trust Livewire arguments, no lazy loading (eager
  load + `withCount`/`withAvg`), reuse `x-asr.*`, `InstitutionFields`, `ScopedRules`, `AsrSettingsPage`.
- Verified in this repo (Phases 4–6): `Shared/Pages` discovered in every panel; `CampusParticipation::featureOn()` reads
  `FeatureSettings::valueOrDefault($feature)` (flags `projects`, `incubator` exist); `module_routes.projects` /
  `.incubator` keys exist (null); `NavigationGroup::Projects` exists; `LocalizedRoutes::register` names fr/en routes
  `fr.`/`en.`; Inertia public page pattern + JSON locale registration = `PublicEventController` + `events.json`;
  `SendsByPreference`/`CategorisedNotification`; `NotificationSettings`/`NotificationCenter` iterate
  `NotificationCategory::cases()`; private media download pattern; `SpatieMediaLibraryFileUpload` local/private;
  `DeleteWhenMissingModels`, `shouldSend()`; `#[Url]`, `#[Locked]`. To verify before use: `latestOfMany('version')` on a
  non-id column; `withAvg` on a filtered relation; Filament 5 radio/`ToggleButtons` inline rows for the rubric;
  relation-manager attach through a service (custom action, not `AttachAction`); admin-panel resource discovery path.
