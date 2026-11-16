# MASTER BUILD PROMPT — "ASR Platform" (Algerian Social Responsibility)
# Université de Ghardaïa × ALGERIANSOR COMMUNITY

> Spec of record, as provided by the product owner. Phase contracts in `docs/architecture/` refine it; deviations are logged in `docs/decisions.md`.

## 0. HOW YOU MUST WORK
You are a senior full-stack Laravel architect and product designer. Build a production-grade platform in PHASES (see §16). At the end of each phase: run migrations + seeders + tests, summarize what was built, list deviations, then STOP and wait for my "continue".
- Never invent package APIs. If a package is not compatible with Filament 5 / Laravel 13, say so and propose an alternative before using it.
- Prefer Laravel/Filament conventions over custom code. Policies for every model. Form Requests for every write. Enums (PHP backed enums) for every status/type.
- All user-facing strings go through translation files (ar, fr, en). Arabic is the default locale and the layout is RTL-first.
- Write Pest tests for every policy, workflow transition and API endpoint.
- Seed realistic Arabic demo data (faculties of Université de Ghardaïa, Algerian names, real-looking initiatives) so every screen looks alive on first run.

## 1. CONTEXT & VISION
The platform is the digital home of the "Algerian Social Responsibility (ASR / المسؤولية الاجتماعية الجزائرية)" program, run under a proposed cooperation agreement between Université de Ghardaïa (led by the Faculty of Economic Sciences) and ALGERIANSOR COMMUNITY. The goal is to turn social responsibility from a theory into daily practice for students, teachers and staff.

Product promise (show this on the homepage hero): "Learn it, live it, prove it" — discover initiatives, join a community, act on the ground, and earn verified recognition for your impact.

North-star metrics: active members, volunteer hours verified, initiatives completed, beneficiaries reached, projects incubated.

Inspiration (behaviour, not visuals): GivePulse / Anthology Engage (opportunities, hours, impact reporting), Circle / Discourse (community spaces, threads, Q&A), Luma / Eventbrite (events, RSVP, check-in), Credly (badges, verifiable credentials), LinkedIn (profiles, talent showcase).

## 2. TECH STACK (pin these)
- PHP 8.3+, Laravel 13, MySQL 8 (or PostgreSQL 16), Redis (cache, queues, sessions).
- Filament 5 (Livewire 4) for ALL authenticated dashboards — three panels: /admin, /teacher, /student.
- Vue 3 + TypeScript + Inertia.js (v2, SSR enabled for SEO) + Tailwind CSS v4 for the PUBLIC site (landing + public pages).
- Real-time: Laravel Reverb + Laravel Echo (chat, notifications, live counters).
- Queues: Redis + Laravel Horizon. Scheduler for reminders/expiries.
- Search: Laravel Scout + Meilisearch (Arabic-aware), with database driver fallback in dev.
- Packages (verify Filament 5 / Laravel 13 compatibility first):
  - spatie/laravel-permission (+ bezhansalleh/filament-shield if compatible, else hand-written policies + a Roles resource)
  - spatie/laravel-medialibrary + Filament's Spatie media library plugin
  - spatie/laravel-translatable (+ a Filament-5-compatible translatable plugin) for multilingual content fields
  - spatie/laravel-activitylog (audit trail)
  - spatie/laravel-sluggable, spatie/laravel-settings (+ Filament settings plugin)
  - spatie/laravel-pdf (Chromium-based, for correct Arabic shaping in certificates — do NOT use dompdf for Arabic)
  - simplesoftwareio/simple-qrcode (event check-in + certificate verification)
  - laravel/socialite (optional Google login), laravel/sanctum (API for future mobile app)
  - laravel-notification-channels/webpush (browser push)
- Front-end libs: vue-i18n, @vueuse/core, lucide-vue-next icons, Reka UI (headless components), a lightweight animation lib (motion-v or GSAP), Swiper for carousels, Chart.js for public impact charts.
- Tooling: Pest, Larastan (level 6+), Laravel Pint, ESLint + Prettier, GitHub Actions CI.

## 3. ROLES & PERMISSIONS
Three roles (spatie/permission). A user has exactly one primary role. Members also carry a `member_type` (student / teacher / staff) for statistics, because the program counts staff too.

ADMIN (program management + Media & Communication cell)
- Full CRUD on everything; manage users, roles, faculties, settings, agreements, partners, homepage content.
- Approve teacher accounts, moderate all content, view all analytics, export reports (Excel/PDF).
- Publish global announcements; verify hours; issue/revoke certificates and badges.

TEACHER
- Create and manage Community Spaces (their own), publish "Reflections" (thought posts), polls, Q&A.
- Publish announcements targeted to their spaces / faculty / level.
- Create events and initiatives (admin approval configurable), mentor projects, review SRFP/MFI submissions with a rubric.
- Verify student volunteer hours for initiatives they supervise; message students.
- See analytics for their own spaces, events and mentees.

STUDENT
- Join spaces, comment, react, share, answer polls, ask questions, report content.
- RSVP to events, apply to initiatives, log volunteer hours (with evidence), submit SRFP projects and MFI ideas (solo or team).
- Build a Talent profile + portfolio; earn points/badges; download a verified engagement transcript.
- Message teachers and peers (rules in §5.3).

Permission matrix: generate it as a table in docs/permissions.md and enforce with Policies + Filament `canAccess()` / `canAccessPanel()`. A user can only enter the panel of their role; single login at /login redirects to the right panel.

## 4. INFORMATION ARCHITECTURE

### 4.1 Public site (Vue + Inertia, SSR)
/ (home), /about (ASR program), /agreements, /initiatives, /initiatives/{slug}, /events, /events/{slug}, /projects (SRFP showcase), /incubator (MFI), /talents, /partners, /news, /news/{slug}, /announcements (public ones only), /impact (live stats), /verify/{code} (certificate verification), /contact, /login, /register.

### 4.2 Filament panels
- /admin — full management (see §7.1)
- /teacher — teaching & mentoring workspace (see §7.2)
- /student — personal hub (see §7.3)
All three panels share the same brand theme, RTL, dark mode, database notifications, global search, and a top-bar notification bell + messages icon.

## 5. FEATURE MODULES
Each module maps to an existing section of the current site (Arabic name in brackets). Keep those Arabic names as menu labels.

### 5.1 Accounts & onboarding
- Registration with: full name (ar + latin), university email (optional domain whitelist, e.g. @univ-ghardaia.dz — make domain configurable), student/employee ID, faculty, department, level (L1, L2, L3, M1, M2, PhD), member_type, phone (optional), interests (tags), skills.
- Students: auto-active after email verification. Teachers: pending until admin approves.
- 4-step onboarding wizard after first login: profile photo → pick interests (SDG-style causes) → join 3 suggested spaces → follow-up "your first action" card.
- 2FA mandatory for admins, optional for others. Account deletion + data export (privacy).

### 5.2 Community — Spaces & Reflections [مجتمعي MC]
- Spaces (like Circle): created by teachers or admins; types: open, request-to-join, invite-only; cover image, description, rules, members, moderators.
- Post types: Reflection (long-form teacher thought with rich text, images, attachments, reading time), Discussion, Question (author can mark best answer), Poll (single/multi choice, deadline, anonymous option), Resource (file/link), Event share.
- Interactions: threaded comments (2 levels), reactions (like, insightful, support, celebrate), @mentions, #hashtags, bookmarks, share to another space or copy link, "share your experience" prompt under each Reflection.
- Feed: "For you" (joined spaces + followed people, ranked by recency + engagement), "Latest", "Popular this week". Infinite scroll, real-time "new posts" pill.
- Teacher tools: pin posts, schedule posts, close comments, convert discussion → announcement, weekly digest of their space.
- Moderation: report button, auto-hide after N reports, moderation queue, Arabic/French profanity word list (configurable), slow mode, mute/ban per space.

### 5.3 Messaging
- 1:1 conversations, group conversations (up to 50), and one auto-created chat per Space (optional toggle).
- Real-time via Reverb: typing indicator, online presence, read receipts, unread badges, attachments (images, PDF, max size configurable), message edit (15 min) and delete for me / for everyone, reply-to, emoji reactions.
- Rules (configurable in admin settings): students can message teachers only if they share a space/event/project, or if the teacher enabled "open inbox"; teachers can message any student; admins can message anyone and send broadcast messages. Users can block/report.
- Built as a custom Filament page (Livewire) in each panel with a two-column layout (conversation list / thread), mobile-friendly.

### 5.4 Announcements & guidance [الإعلانات والإرشادات]
- Created by admins (global) and teachers (scoped).
- Fields: title, body (rich text), category (event, academic, opportunity, urgent, guidance/how-to), priority (normal / important / urgent), cover, attachments, CTA button (label + URL), audience targeting (everyone, role, faculty, department, level, space, event attendees), publish_at, expires_at, pinned, require acknowledgment (user must click "I read this").
- Delivery channels: in-app banner + notification, email, web push (urgent only by default). Respect user notification preferences except for urgent.
- Analytics: delivered, seen, acknowledged — with list of who hasn't acknowledged.
- "Guidance" category doubles as the platform help center (how to log hours, how to submit a project…), visible publicly.

### 5.5 Events
- Types: workshop, field action, conference, campaign, competition, pitch day; online / on-site / hybrid; location with map.
- Capacity, waitlist with auto-promotion, registration deadline, eligibility (faculty/level), required questions on registration.
- Each registration gets a QR ticket; organizers check in attendees from a mobile-friendly Filament page using the camera.
- Attendance credits volunteer hours + points automatically.
- Reminders (24h + 1h before), add-to-calendar (.ics + Google link), post-event feedback survey (1–5 + comment), photo gallery after event, auto certificate of participation.

### 5.6 Initiatives & volunteering (the ASR core) [المسؤولية الاجتماعية الجزائرية ASR]
- Initiatives: social/environmental actions (e.g. tree planting, oasis cleanup, literacy support, awareness campaigns). Fields: cause tags aligned with the UN SDGs, location, dates, roles needed, slots, supervising teacher, partner org, expected beneficiaries.
- Students apply → supervisor accepts → student logs hours with evidence (photo/description) → supervisor verifies (or bulk-verifies) → hours become official.
- Impact metrics per initiative: verified hours, participants, beneficiaries, custom metrics (kg of waste collected, trees planted…). These roll up to the public /impact page.

### 5.7 Future projects — SRFP [المشاريع المستقبلية]
- Students (solo or teams of up to 6) submit social-responsibility project proposals: problem, target community, solution, SDGs, budget estimate, timeline, required support, attachments.
- Workflow (enum states): draft → submitted → under_review → needs_changes → accepted → in_progress → completed / rejected. Each transition logged + notified.
- Review: assigned teacher reviewers score with a configurable rubric (relevance, feasibility, impact, innovation, sustainability), comment privately or publicly.
- Optional community voting period (one vote per user, results visible after close).
- Accepted projects get milestones, a simple Kanban, a mentor, and a public showcase page.
- Also supports "CSR accounting" topics from the Faculty of Economic Sciences: tag projects with "CSR reporting / accounting" category.

### 5.8 My Future Investment — MFI [استثماري المستقبلي]
- A personal incubator path from L1 to graduation. Each student has an "Investment Journey" with stages: Explore (interests quiz) → Idea (one-page Lean Canvas form) → Validate (survey/interview notes) → Build (prototype/business plan) → Pitch (pitch day event) → Launch.
- Year-by-year milestones and suggested resources per level.
- Mentors (teachers, partner experts) comment on the canvas; version history of the canvas.
- Pitch Day module: jury scoring, ranking, winners displayed publicly.
- Optional "social enterprise" flag to link MFI ideas with SRFP projects.

### 5.9 Talents & potentials [مواهب وإمكانيات]
- Talent profile: headline, bio, skills (tags + level), categories (arts, tech, sports, writing, design, languages, entrepreneurship…), portfolio items (image, video link, file, link), availability for volunteering.
- Public talent directory with filters (faculty, skill, category). Students choose visibility: public / platform only / private.
- "Talent spotlight of the month" chosen by admins, shown on the homepage.
- Teachers/admins can invite talents to initiatives or events directly.

### 5.10 Cooperation agreements [إتفاقيات التعاون]
- Registry: title, parties, type (framework, partnership, MoU), status (proposed / under negotiation / signed / active / expired / terminated), signing date, start/end dates, objectives, commitments per party (checklist with progress), documents (PDF), signatories, responsible persons.
- Renewal reminders 60/30 days before expiry. Public page lists signed/active agreements only (proposed ones are internal unless admin publishes them).
- The ASR agreement with its three commitments (definition by the Faculty of Economic Sciences; promotion by ALGERIANSOR COMMUNITY; reaching all students and defining practical steps on campus) should be seeded as the first record with a commitments checklist.

### 5.11 Strategic partners [الشركاء الاستراتيجيون]
- Partner directory: logo, name, type (company, NGO, public institution, association, media), description, website, social links, contact person, linked agreements, initiatives and events they support.
- Partner tiers for display (strategic / supporting / media partner). Logo marquee on homepage.
- (Future-ready) design the schema so a "partner" role can be added later to post opportunities.

### 5.12 Media & Communication cell [خلية الإعلام والاتصال]
- News CMS: articles with rich text, cover, gallery, video embeds (YouTube), categories, tags, author, scheduled publishing, SEO fields (meta title/description, OG image), multilingual.
- Media library: photo albums per event/initiative.
- Press kit page: logos, brand colors, official descriptions.
- Social hub: links to Email, YouTube, Facebook, X, Instagram, TikTok (editable in settings) + optional latest YouTube videos section.
- Newsletter: subscribe form on public site; admin composes monthly digest (auto-filled with top news, events, impact numbers).
- Admin-side "Media cell" sub-role permission so specific members can manage news without full admin rights.

### 5.13 Affiliated members statistics [الأعضاء المنتسبون]
- Public live counters: total members, students, teachers, staff, verified hours, initiatives, beneficiaries.
- Admin analytics: members by faculty/department/level/type, participation rate (members with ≥1 verified action / total), growth over time, active users (DAU/MAU), top faculties, retention cohorts. Export to Excel.

### 5.14 Recognition & gamification
- Points for actions (configurable table): verified hour, event attendance, accepted project, best answer, etc.
- Badges (auto-awarded by rules + manually by admins), levels (e.g. Seed → Palm → Oasis — a nod to Ghardaïa).
- Leaderboards per faculty and global; students can opt out of public ranking.
- Engagement Transcript: PDF summarizing verified hours, events, projects, badges, with QR code linking to /verify/{code}. Certificates (participation, achievement) use the same verification system.

### 5.15 Notifications
- Filament database notifications + broadcast in real time; email for important items; web push for urgent.
- Notification center with filters; per-type preferences (in-app / email / push) in user settings; daily digest option.

### 5.16 Search
- Global search (Meilisearch) across posts, spaces, events, initiatives, projects, talents, news, announcements — respecting permissions and visibility.

### 5.17 Safety, moderation & audit
- Reports queue (reason, reporter, target, status). Content soft-deletes. Admin activity log for every create/update/delete/state change. Rate limits on posting, messaging, login. File type + size validation; images re-encoded and stripped of EXIF.

### 5.18 Settings (admin, spatie/laravel-settings)
- Site name, logos (light/dark), colors, homepage texts (hero title/subtitle/CTA, verse/hadith block on/off), social links, contact email, allowed email domains, messaging rules, moderation word list, points table, feature toggles per module.

## 6. DATA MODEL (create migrations, models, factories, seeders)
users, faculties, departments, user_profiles (member_type, level, student_id, bio, skills json), roles/permissions (spatie),
spaces, space_members (role: member/moderator, status), posts (type enum, space_id, author_id, body, pinned_at, scheduled_at, comments_locked), post_attachments (media), comments (parent_id), reactions (polymorphic), bookmarks, polls, poll_options, poll_votes, hashtags + pivot, mentions,
conversations (type: direct/group/space), conversation_participants (last_read_at, muted), messages (reply_to_id, edited_at, deleted_for_all_at), message_reactions, blocks,
announcements, announcement_audiences (polymorphic target), announcement_reads (seen_at, acknowledged_at),
events, event_registrations (status, qr_token, checked_in_at), event_feedback,
initiatives, initiative_applications, volunteer_hours (status, evidence, verified_by, verified_at), impact_metrics,
projects (SRFP, state enum), project_members, project_reviews, review_criteria, project_votes, project_milestones,
mfi_journeys, mfi_stages, lean_canvases (versioned), pitch_scores,
talent_profiles, portfolio_items,
agreements, agreement_parties, agreement_commitments, partners, partner_links (polymorphic),
news_articles, categories, tags, albums, newsletter_subscribers,
points_ledger, badges, user_badges, certificates (code, type, pdf_path, revoked_at),
reports, activity_log, notifications, settings.
Use UUID public identifiers in URLs (keep bigint PKs internally), soft deletes on user content, proper indexes and foreign keys.

## 7. FILAMENT PANELS

### 7.1 /admin
Dashboard widgets: KPI stats row (members, verified hours, active initiatives, pending approvals), members-by-faculty chart, hours-over-time chart, upcoming events table, moderation queue count, latest reports.
Navigation groups (Arabic labels):
- البرنامج: ASR program page content, Agreements, Partners
- المجتمع: Spaces, Posts, Comments, Reports/Moderation
- الأنشطة: Initiatives, Volunteer hours (bulk verify action), Events, Check-in
- المشاريع: SRFP Projects (kanban by state + rubric reviews), MFI journeys, Pitch days
- الأعضاء: Users (approve teachers, impersonate for support), Faculties/Departments, Talents, Roles & permissions
- الاتصال: Announcements (with read/ack analytics), News, Albums, Newsletter, Messages (broadcast)
- الاعتراف: Badges, Points rules, Certificates
- الإعدادات: Site settings, Activity log
Every table: search, filters, bulk actions, Excel export.

### 7.2 /teacher
Dashboard: my spaces activity, students awaiting hour verification, projects awaiting my review, my upcoming events, announcement ack rates.
Pages: My Spaces (+ feed custom page), Write Reflection, Announcements, My Events (+ check-in scanner), Initiatives I supervise, Hours to verify, Project reviews (rubric form), MFI mentees, Messages, Profile.

### 7.3 /student
Dashboard ("My hub"): greeting, progress ring (hours this semester vs goal), level + next badge, recommended initiatives/events (by interests + faculty), latest announcements (unacknowledged first), my spaces feed preview, upcoming RSVPs with QR tickets.
Pages: Feed & Spaces, Messages, Events (discover / my tickets), Initiatives (discover / my applications / log hours), My Projects (SRFP), My Investment Journey (MFI, visual stepper), Talent profile & portfolio, Badges & transcript, Notifications settings, Profile.
The student panel must feel like a modern social app, not an admin tool: use custom Livewire pages + Blade components for feed, chat, journey and badges; card layouts; generous spacing; avatars; empty states with illustrations and a clear next action.

## 8. PUBLIC LANDING PAGE (Vue) — sections in order
1. Sticky header: logo, nav (About, Initiatives, Events, Projects, Talents, Partners, News), language switcher (ع / FR / EN), dark-mode toggle, Login, "Join now" primary CTA.
2. Hero: one clear sentence explaining the platform + subtitle naming the University of Ghardaïa × ALGERIANSOR COMMUNITY partnership, two CTAs (Join as student / Explore initiatives), visual collage of real activity photos, animated live counters.
3. "What is ASR?" — 3 cards: Learn (awareness), Act (initiatives & events), Prove (verified hours & certificates).
4. How it works — 4-step timeline (Register → Join a space → Take action → Earn recognition).
5. Featured initiatives carousel + upcoming events grid (from API).
6. Impact in numbers — animated charts (hours by month, members by faculty, beneficiaries).
7. The 10 program pillars — grid of cards (ASR, Agreements, SRFP, MC, MFI, Talents, Members, Partners, Announcements, Media cell), each with icon, 1-line value proposition and link. This replaces the current blank sidebar pages.
8. Talent spotlight + project showcase.
9. Voices — teacher reflections and student testimonials (pulled from approved posts).
10. Values block — optional Qur'anic verse (Al-Ma'idah, 5:2, on cooperating in righteousness and piety) and the hadith on believers being like a building, rendered elegantly with calligraphy font; toggle in settings.
11. Partners logo marquee + signed agreements highlight.
12. Latest news (3 cards) + newsletter signup.
13. FAQ (accordion) + contact.
14. Footer: about, quick links, social icons (Email, YouTube, Facebook, X, Instagram, TikTok), legal (privacy, terms), university logo.
Requirements: Lighthouse ≥ 90 on all four scores, SSR, meta/OG tags per page, sitemap.xml, schema.org (Organization, Event, NewsArticle), lazy images (WebP/AVIF), skeleton loaders, smooth but subtle scroll animations (respect prefers-reduced-motion).

## 9. DESIGN SYSTEM
- Identity: inspired by the M'zab valley of Ghardaïa — clean whitewashed surfaces, warm ochre/sand accents, palm green, and the teal/turquoise of the current posters.
- Palette (CSS variables + Filament theme): primary teal #0E7C86, secondary palm green #1F6F4A, accent ochre #C8892B, sand background #FAF7F2, ink #1B2430; full 50–950 scales; dark mode equivalents.
- Typography: Arabic "IBM Plex Sans Arabic" (UI) + "Amiri" or "Aref Ruqaa" for verses/headlines accents; Latin "Inter". Proper Arabic line-height (1.8 for body).
- Components: 12–16px radius cards, soft shadows, subtle geometric (zellige-like) pattern as section dividers at low opacity, illustrated empty states, consistent iconography (Lucide).
- RTL: use logical CSS properties (ms-/me-/ps-/pe-), mirrored icons where directional, numbers formatting per locale.
- Accessibility: WCAG 2.2 AA, keyboard navigation, focus rings, alt text required on uploads, color contrast checked.
- Build one shared Tailwind preset used by both the Vue site and the custom Filament theme so they look like ONE product.

## 10. INTERNATIONALIZATION
ar (default, RTL), fr, en. Locale from user preference → browser → default. Translatable content fields (titles, descriptions) via spatie/laravel-translatable with Arabic required, others optional and falling back to Arabic. Dates in Gregorian with Arabic month names; optional Hijri display on events.

## 11. REAL-TIME
Reverb channels: private user channel (notifications, messages), presence channel per conversation (typing/online), private space channel (new posts), public impact channel (counters). Graceful fallback to polling if WebSocket fails.

## 12. SECURITY & PRIVACY
- Comply with Algeria's personal data protection law (Law 18-07): privacy policy, explicit consent at signup, data export and deletion, minimal data collection, visibility controls on profiles.
- Policies on every model, signed URLs for private files, private disk for evidence/documents, CSRF, CSP headers, rate limiting, login throttling, 2FA for admins, password rules, session timeout for admin panel, audit log, daily encrypted backups (spatie/laravel-backup).

## 13. PERFORMANCE
Eager loading (enable Model::preventLazyLoading in non-prod), caching of public stats (refreshed by queued job every 5 min), queued emails/notifications, image conversions queued, DB indexes on foreign keys + status + dates, pagination/cursor pagination for feeds and chats, Octane-ready code.

## 14. QUALITY
- Pest feature tests: auth & panel access per role, every policy, project state machine, hours verification, announcement targeting & acknowledgment, messaging rules, event check-in.
- Larastan, Pint, ESLint in CI (GitHub Actions).
- Seeders: 1 admin, 15 teachers, 300 students across faculties, 12 spaces with posts/comments, 20 events, 15 initiatives with verified hours, 25 SRFP projects in all states, 40 MFI journeys, 10 partners, 3 agreements, 30 news articles, badges — all in natural Arabic.

## 15. DEPLOYMENT
Docker (Laravel Sail for dev), production guide for a VPS (Nginx, PHP-FPM 8.3+, Supervisor for Horizon + Reverb, Redis, Meilisearch, scheduler cron), .env.example fully documented, zero-downtime deploy script, README in Arabic and English.

## 16. PHASES (stop after each)
1. Foundation: install stack, auth, roles, 3 panels, shared theme (RTL + dark), faculties, user profiles, onboarding wizard, settings, seed users.
2. Public Vue site: all landing sections with seeded content, i18n, SSR, SEO.
3. Community: spaces, posts (all types), comments, reactions, polls, moderation, feed pages in panels.
4. Messaging (real-time) + notifications center + preferences.
5. Announcements (targeting, scheduling, acknowledgment, analytics).
6. Events (RSVP, waitlist, QR check-in, reminders, feedback) + Initiatives & volunteer hours + impact metrics.
7. SRFP projects workflow + reviews + voting; MFI journey + Lean Canvas + pitch days.
8. Talents, Partners, Agreements, News/Media cell, Newsletter.
9. Gamification, certificates, transcript, /verify page, public /impact page.
10. Search, analytics dashboards, exports, security hardening, performance, full test pass, deployment docs.

## 17. ACCEPTANCE CRITERIA (global)
- A first-time visitor understands what the platform is within 5 seconds of landing on the homepage.
- A student can register, join a space, comment on a teacher's reflection, RSVP to an event, get checked in, and see hours + a badge appear — end to end, without admin help except verification.
- A teacher can publish a reflection and a targeted announcement and see who acknowledged it.
- An admin can see live program KPIs and export them.
- Every page works in Arabic RTL, French and English, on mobile (360px) and desktop, in light and dark mode.
