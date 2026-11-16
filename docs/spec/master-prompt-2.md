# MASTER PROMPT #2 — AUDIT, EXPAND, ANDROID APP & USER MANUALS
# ASR Platform (Université de Ghardaïa × ALGERIANSOR COMMUNITY)

## 0. CONTEXT & RULES
This project was built from "MASTER BUILD PROMPT #1" (Laravel 13, Filament 5 with /admin /teacher /student panels, Vue 3 + Inertia public site, Reverb, Meilisearch, Arabic-first RTL + French + English).
You are now the lead architect for version 2. Your job, in order:
  A) Audit what really exists and fix what is broken or missing from Prompt #1.
  B) Add the new features in §3 so the platform matches or beats the best USR / campus-engagement / community platforms in the world.
  C) Build a REST API and an Android app (signed APK + AAB) with sign-in and the full student and teacher experience.
  D) Write complete user manuals for every role (in-app help center + downloadable PDFs + interactive tours).

Rules:
- Work in the PHASES of §8. After each phase: run all tests, static analysis and builds; update CHANGELOG.md; summarize; STOP and wait for "continue".
- Never delete or rewrite working features without listing the reason first. Prefer additive migrations; never edit already-run migrations.
- Verify every package is compatible with Laravel 13, Filament 5 and PHP 8.3+ before installing. If unsure, say so and propose an alternative.
- Everything stays trilingual (ar default RTL, fr, en). Every new model gets: policy, factory, seeder data, Pest tests.
- Keep one design language across the Vue site, Filament panels and the mobile app (same tokens: colors, radii, fonts, icons).

## 1. PHASE A — FULL AUDIT (do this before writing any new feature)
1. Inventory the codebase and produce docs/AUDIT.md with:
   - A table of EVERY requirement in Prompt #1 (§3 roles, §5.1–5.18 modules, §7 panels, §8 landing sections, §9–§15) with status: ✅ Done / 🟡 Partial / ❌ Missing / 🐞 Broken, plus file paths as evidence and a one-line note.
   - Routes list (php artisan route:list), models, migrations, policies, Filament resources/pages/widgets per panel, Vue pages, queued jobs, scheduled tasks, broadcast channels.
2. Run and report: Pest (coverage %), Larastan, Pint, ESLint, `composer audit`, `npm audit`, Lighthouse on 5 public pages (mobile + desktop), axe accessibility scan, N+1 detection (preventLazyLoading), slow-query log on seeded data.
3. Security review: every policy enforced? panel access per role? file uploads private where needed? rate limits? 2FA on admin? mass assignment? IDOR on UUID routes? Write findings with severity (critical/high/medium/low).
4. UX review: walk through each role's main journeys (listed in Prompt #1 §17) and list friction points, empty states without guidance, untranslated strings, RTL bugs, dark-mode bugs, mobile (360px) layout issues.
5. Produce docs/GAP_PLAN.md: prioritized fix list (critical first). Then FIX all critical and high items and all ❌/🐞 items from Prompt #1 before moving on. Re-run the audit and attach the before/after table.

## 2. BENCHMARK (write docs/BENCHMARK.md)
Compare the platform feature-by-feature against these references and list what we lack:
- GivePulse, Anthology Engage, CampusGroups (campus engagement, service-learning, impact reporting)
- Circle, Discourse, Mighty Networks (community, courses, events, moderation)
- Luma, Eventbrite (events, ticketing, check-in)
- Credly / Open Badges 3.0 (verifiable credentials)
- LinkedIn, Handshake (profiles, opportunities, employer connection)
- Coursera / Moodle (micro-learning, quizzes, certificates)
Output a matrix: feature × (reference platforms) × (ours: have / partial / missing) × (priority for our context: Algerian university, Arabic-first, limited bandwidth, Android-majority users). Use it to confirm or adjust §3 — tell me which items you'd add or drop and why.

## 3. NEW FEATURES (version 2)

### 3.1 Learning hub — "ASR Academy"
- Micro-courses on social responsibility, CSR, CSR accounting, volunteering ethics, social entrepreneurship. Built by teachers/admins.
- Course → modules → lessons (rich text, video embed, PDF, audio), quizzes (MCQ, true/false, short answer; pass mark; attempts), progress tracking, completion certificate (same verification system), prerequisites.
- "Required onboarding course" option: new students must finish "Introduction to ASR" to unlock initiative applications (toggle in settings).

### 3.2 Service-learning & academic linking
- Teachers link initiatives/projects to a course module of their teaching (subject name, semester); students' verified hours appear in a teacher's "class report" for grading. Export per class.

### 3.3 Opportunities marketplace
- Unified "Opportunities" feed: initiatives, partner volunteering, internships with social impact, competitions, calls for projects, calls for speakers.
- Filters (cause/SDG, faculty, skill, location, online/on-site, time commitment), "save", deadline reminders, one-click apply with profile, application tracking board for students.
- Smart matching score shown on each card ("82% match: your skills design + Arabic writing").

### 3.4 Mentorship program
- Mentor profiles (teachers, alumni, partner experts) with expertise and availability slots.
- Students request mentorship; matching suggestions; booking of sessions (calendar slots, online link); session notes; goals; feedback after each session.

### 3.5 Clubs & student associations
- Clubs as special spaces with officers (president, secretary, treasurer roles inside the club), membership requests, club events, club announcements, annual activity report generated automatically.

### 3.6 Challenges & hackathons
- Time-boxed challenges (e.g. "Green Campus Week", "Ideathon for Ghardaïa oases"): registration, teams, submissions, jury scoring with rubric, public leaderboard, winners page, badges.

### 3.7 Forms & surveys builder
- Admins/teachers build forms (field types: text, choice, scale, file, date, matrix), target audiences, anonymous option, deadline; results dashboard with charts; Excel export. Used for needs assessments, event feedback, impact surveys of beneficiaries.

### 3.8 Impact stories & public impact report
- "Impact story" content type: before/after photos, beneficiaries' testimony (with consent checkbox), metrics, linked initiative.
- Auto-generated annual (and semester) Impact Report: PDF + public web page with charts, SDG breakdown, top initiatives, partner contributions, member growth. Admin edits intro text then publishes.
- SDG dashboard: hours, initiatives and beneficiaries per SDG.

### 3.9 AI features (Laravel AI SDK, provider-agnostic, all optional via feature flags)
- Arabic/French/English writing assistant for project proposals, announcements and reflections (improve, shorten, translate, change tone).
- "Summarize this discussion" button on long threads; weekly AI digest per space for teachers.
- Semantic search (vector embeddings) across posts, courses, opportunities and help-center articles; "Ask the platform" assistant that answers ONLY from help-center + public content with links to sources.
- Recommendation engine for opportunities, spaces, mentors (embeddings of profile interests/skills vs items).
- Moderation assistant: flags toxic/harassing content in ar/fr/en/darja for human review (never auto-bans).
- Rubric pre-scoring suggestion for SRFP reviews (clearly labeled as suggestion; reviewer decides).
- Log every AI call (user, feature, tokens, cost), per-user daily quota, admin kill switch, privacy note in policy. Do not send private messages to the AI.

### 3.10 Verifiable credentials
- Export badges and certificates as Open Badges 3.0 compliant credentials (JSON + baked PNG/SVG) in addition to PDFs; "Add to LinkedIn" button; public credential page with issuer info; revocation list.

### 3.11 Partner portal (new 4th role: PARTNER)
- Partners (companies, NGOs, institutions) get a /partner Filament panel after admin approval: manage their organization profile, post opportunities (admin approval), view applicants (with student consent), confirm hours for volunteers they hosted, see their impact report, sponsor events/challenges.
- Update policies, permission matrix and docs/permissions.md accordingly.

### 3.12 Alumni
- Graduated students convert to "alumni" status (keeping history); alumni can mentor, post opportunities, and stay in alumni spaces.

### 3.13 Multi-university readiness (national scale for "Algerian" SR)
- Introduce an `institution` layer (Université de Ghardaïa is the first). Faculties, users, spaces, initiatives belong to an institution; national admin can see cross-institution stats; institution admins only theirs. Implement as single-database scoping with global scopes + policies (no data leaks; write tests that prove isolation).

### 3.14 Community upgrades (Circle/Discourse parity)
- Live audio/video rooms via embedded links (Google Meet / Jitsi) scheduled inside spaces; recordings attached afterward.
- Post drafts and autosave, edit history, content scheduling calendar for teachers, polls with quizzes mode, "mark as solved", trust levels (new users' first posts go to review), user reputation, private notes on posts.
- Full-text search inside a space; member directory per space; space analytics (active members, top contributors, engagement rate).

### 3.15 Messaging upgrades
- Voice notes (opus/webm, max 2 min), image compression before upload, message search, pinned messages, broadcast lists for teachers (one-way announcements to a class), office-hours status ("available Mon 10–12"), auto-reply when away.

### 3.16 Calendar
- Unified personal calendar (events, deadlines, mentorship sessions, course due dates, project milestones) with month/week/agenda views; ICS subscription URL per user; Google Calendar sync link.

### 3.17 Support & feedback
- Help desk: "Report a problem / ask for help" tickets with categories, screenshots, status, admin replies, SLA timers.
- In-app feedback widget + NPS survey every 90 days; product roadmap page where users vote on features.

### 3.18 Admin power tools
- Feature flags per module and per institution; maintenance mode banner; scheduled reports emailed to admins weekly; bulk user import from Excel (students list from scolarité) with validation preview; user merge; impersonation with audit; GDPR-style data export/delete queue; system health page (queues, Reverb, Meilisearch, storage, last backup).

### 3.19 Accessibility & low-bandwidth
- "Lite mode" (no autoplay, compressed images, no animations) auto-suggested on slow connections; offline-friendly pages via service worker on the public site (PWA install prompt for iOS/desktop users who don't use the Android app); font-size controls; screen-reader labels audited.

## 4. API (prerequisite for the mobile app)
- Versioned REST API at /api/v1 with Laravel Sanctum token auth (device name, token abilities per role, token revocation from profile "Active devices").
- Endpoints for every student & teacher feature: auth (login, logout, register, password reset, email verify, 2FA challenge, Google sign-in token exchange), profile, feed/spaces/posts/comments/reactions/polls, messages (+ Reverb private channels auth for mobile), announcements (+ acknowledge), events (+ QR ticket, + check-in for teachers), initiatives & hours, projects, MFI, courses & quizzes, opportunities, mentorship, calendar, notifications (+ preferences), badges/certificates, search, help center, tickets, device registration for push.
- API Resources with consistent envelope, cursor pagination, filtering, localized messages (Accept-Language), ETags for caching, rate limiting per token, idempotency keys on writes from mobile.
- Auto-generated OpenAPI docs (e.g. dedoc/scramble or Scribe) at /docs/api (admin-only in production).
- Full Pest API test suite (auth, permissions, isolation per institution, validation).

## 5. ANDROID APP
### 5.1 Stack (decide and justify in docs/MOBILE.md, default below)
- Default: Ionic Vue + Capacitor (latest stable), Vue 3 + TypeScript + Pinia + vue-i18n, reusing the shared design tokens and TypeScript API client from the web project (generate the client from the OpenAPI spec).
- Alternative to evaluate briefly: NativePHP Mobile or Flutter — state why the default was kept or changed.
- Min Android 8.0 (API 26), target the latest Play-required API level.

### 5.2 App features
- Splash screen + branded onboarding (3 slides, Arabic first), language picker, login (email/password, Google), register, forgot password, 2FA, biometric unlock (fingerprint/face) after first login, secure token storage (Android Keystore via a secure-storage plugin), "remember me", active-devices management.
- Role-aware home: Student hub or Teacher hub (same content as the Filament dashboards, designed mobile-first).
- Bottom tabs: Home, Community, Opportunities/Events, Messages, Profile.
- Community feed with pull-to-refresh, infinite scroll, image upload from camera/gallery, reactions, comments, polls, share sheet (Android native share), deep links (asr://… and https App Links) for posts, events, announcements.
- Real-time chat (Reverb/Pusher protocol), voice notes, typing/read receipts, attachments.
- Announcements with acknowledge button; urgent ones open full screen.
- Events: RSVP, QR ticket in app + offline availability, add to device calendar; teachers get a native QR scanner for check-in (works offline and syncs later).
- Volunteer hours logging with camera evidence and GPS location (with permission + consent), offline queue that syncs when online.
- Courses: lessons, quizzes, progress, downloadable PDFs.
- Badges, transcript PDF download, share credential.
- Push notifications via Firebase Cloud Messaging (Laravel notification channel for FCM), notification preferences synced with web, notification tap → deep link.
- Offline cache of last feed, announcements, tickets, calendar; clear offline banner.
- Dark mode, RTL, font scaling, TalkBack accessibility labels.
- In-app update prompt when a newer version is required (min_version from API), crash reporting (e.g. Sentry or Firebase Crashlytics), privacy-friendly analytics (opt-in).
- In-app Help: searchable manual (same content as §6) + "Contact support" ticket form.

### 5.3 Build & delivery
- Signed release APK (for direct download from the website /app page with QR code) AND AAB (for Google Play).
- Keystore generation instructions; secrets via environment/CI, never committed.
- GitHub Actions workflow: lint, unit tests (Vitest), build web assets, `cap sync android`, Gradle assembleRelease + bundleRelease, sign, upload artifacts, attach to GitHub Release with version name/code auto-incremented.
- App icon (adaptive), splash, store listing texts in ar/fr/en, screenshots, privacy-policy URL, data-safety form answers documented in docs/PLAY_STORE.md.
- Public web page /app: download APK button, QR code, version, changelog, install instructions (enable "install unknown apps"), SHA-256 checksum.

## 6. USER MANUALS & HELP CENTER
### 6.1 Formats
- In-app Help Center (public + per role) inside the platform: categories, articles with screenshots, search (semantic + keyword), "Was this helpful?" feedback, related articles, last-updated date.
- Documentation site built with VitePress at /docs (Vue-based, matches our stack), trilingual, RTL for Arabic.
- Downloadable PDF manual per role (generated from the same markdown sources with Arabic-correct rendering), versioned with the platform release.
- Interactive product tours (e.g. driver.js on Vue pages and Filament pages): first-login tour per role + "Show me how" buttons on complex pages. Users can replay tours from Help.
- Contextual "?" help icons on complex Filament forms (project submission, announcement targeting, hours logging) linking to the exact manual section.
- Video script outlines (2–4 min each) for the top 10 tasks, so the Media cell can record tutorials; embed slots ready.

### 6.2 Screenshots
- Automate screenshots with Playwright (or Laravel Dusk) against seeded demo data, in Arabic (RTL) and French, light mode, desktop and mobile widths, plus Android emulator screenshots. Re-running the script regenerates all images so manuals never go stale.

### 6.3 Manuals to write (each: overview, getting started, step-by-step tasks with numbered steps and screenshots, tips, FAQ, troubleshooting, glossary)
1. Student manual: create account & onboarding, complete profile & talent portfolio, join spaces and participate (post, comment, polls, Q&A), messages rules, read & acknowledge announcements, find opportunities and apply, RSVP & QR ticket & check-in, log volunteer hours with evidence, submit an SRFP project (solo/team) and respond to review, MFI journey & Lean Canvas, courses & quizzes, mentorship booking, clubs & challenges, badges, points, transcript & verifying certificates, notifications settings, privacy & data export, using the Android app (install APK, login, biometric, offline), getting support.
2. Teacher manual: account approval, create/manage spaces, write reflections & schedule posts, moderation in spaces, targeted announcements & reading acknowledgment stats, create events & check-in with phone, supervise initiatives & verify hours (single/bulk), review projects with rubric, mentor MFI students, build courses & quizzes, service-learning class reports, forms & surveys, broadcast lists & office hours, analytics, AI assistant usage and limits.
3. Admin manual: settings & feature flags, institutions/faculties, user management (approve, bulk import, impersonate, roles), moderation queue & reports, agreements registry & renewal reminders, partners & partner portal approvals, news/media/newsletter (Media cell), badges/points/certificates, impact report publishing, analytics & exports, help desk tickets, system health, backups, security (2FA, audit log), AI settings & costs, mobile app version management (min version, release notes).
4. Media & Communication cell manual: news workflow, galleries, press kit, newsletter, social links, homepage content, impact stories with consent.
5. Partner manual: registration & approval, organization profile, posting opportunities, managing applicants, confirming hours, sponsoring events/challenges, reading impact reports.
6. Quick-start one-pagers (1 page each, printable A4 PDF) for students, teachers, partners — to distribute on campus with a QR code to the platform and the APK.
7. Technical docs (for developers): architecture, setup, deployment, API reference link, mobile build & release, adding a language, adding a module, coding standards.

## 7. NON-FUNCTIONAL TARGETS (v2)
- Lighthouse ≥ 90 (public site), Filament pages < 300 ms server time on seeded data, API p95 < 250 ms, Android cold start < 2.5 s on a mid-range device, APK < 30 MB if possible.
- Test coverage ≥ 80% on domain logic; all policies and isolation rules tested.
- WCAG 2.2 AA web; TalkBack usable app.
- Zero critical/high findings left from the audit.

## 8. PHASES (stop after each)
1. Audit (§1) + Benchmark (§2) → deliver AUDIT.md, BENCHMARK.md, GAP_PLAN.md. Wait for my approval of the plan.
2. Fix all critical/high/❌/🐞 items from the audit; re-audit.
3. Institution layer + Partner role + Alumni (§3.11–3.13) — foundations that other features depend on.
4. ASR Academy + service-learning + forms builder (§3.1, 3.2, 3.7).
5. Opportunities marketplace + mentorship + clubs + challenges + calendar (§3.3–3.6, 3.16).
6. Community & messaging upgrades + support/feedback + admin power tools + lite mode/PWA (§3.14, 3.15, 3.17–3.19).
7. Impact stories/report + verifiable credentials + AI features (§3.8–3.10).
8. API v1 complete with OpenAPI docs and tests (§4).
9. Android app (§5) — first an internal debug build for me to test, then signed release APK/AAB + /app download page + CI.
10. Manuals, help center, VitePress docs, tours, automated screenshots, PDFs, quick-start sheets (§6).
11. Final regression: full audit re-run, performance and security pass, updated README, CHANGELOG, release v2.0.0.

## 9. FINAL DELIVERABLES CHECKLIST
- Updated codebase + migrations + seeders (demo data covering every new feature, in Arabic).
- docs/: AUDIT.md (before/after), BENCHMARK.md, GAP_PLAN.md, permissions.md (4 roles + sub-permissions), MOBILE.md, PLAY_STORE.md, API docs link, CHANGELOG.md.
- Signed APK + AAB as CI artifacts and on the /app page.
- Help center live in-app, VitePress docs site, PDF manuals for each role in ar/fr/en, quick-start sheets, tours enabled.
- A final report: what was built, what was deferred and why, known limitations, recommended v3 roadmap.

### 3.20 Landing page v2 — tell the full story of the company, the program and the app
Goal: a first-time visitor (student, parent, teacher, partner company, journalist, university official) must understand in under 10 seconds WHO is behind the platform, WHAT it does, WHY it matters, and HOW to join or download the app — and leave with trust and a clear next step.

#### A. Content rules
- Do NOT invent facts about ALGERIANSOR COMMUNITY (founding date, team names, numbers, awards, quotes). Every company fact must come from an editable CMS field in Admin → "Landing page & company profile" (spatie/laravel-settings + translatable fields). Seed clearly marked placeholders ("[TO FILL: founding year]") and list all placeholders in docs/CONTENT_TO_FILL.md for the admin.
- All numbers on the page are live from the database (members, hours, initiatives, beneficiaries, partners, downloads) — never hardcoded.
- Every section can be reordered, hidden or edited from the admin panel (section builder with drag-and-drop order + toggle + preview).
- Trilingual (ar RTL default, fr, en), each section with its own SEO text.

#### B. Homepage structure (replace the current one)
1. Hero (above the fold): strong headline + one-line explanation ("The platform of Algerian Social Responsibility at Université de Ghardaïa, by ALGERIANSOR COMMUNITY"), primary CTA "Join the platform", secondary CTA "Download the Android app", app phone mockup showing real screens (auto-captured screenshots from the Playwright/emulator script, §6.2), short muted background video loop of real field actions (admin-uploaded, with poster image fallback for slow connections), trust strip under it: University of Ghardaïa logo + "In partnership with" + live counters.
2. "Who we are" — ALGERIANSOR COMMUNITY in short: mission, vision, values (3–5 value cards with icons), founding story in 3 sentences, link to the full About page.
3. "The partnership" — visual showing University of Ghardaïa ⟷ ALGERIANSOR COMMUNITY with the role of each party (Faculty of Economic Sciences defines and teaches; ALGERIANSOR promotes and builds the platform; students act on campus and in the community), and the agreement status badge.
4. "What you can do here" — interactive feature tour: tabs (Community, Events, Initiatives & hours, Projects SRFP, My Future Investment, Talents, Academy, Messages, Badges & certificates). Each tab shows a real screenshot (web + app), 3 benefit bullets and a "Learn more" link.
5. "Made for you" — 4 audience cards with tailored value and a CTA each: Students (grow skills, earn verified certificates, build a portfolio), Teachers (engage classes, track service-learning, mentor), Partners/companies (reach motivated students, measurable CSR impact, sponsor challenges), University leadership (impact reporting, SDG dashboard, national visibility).
6. "How it works" — animated 4-step path (Sign up → Join a community → Take action → Get recognized) with a 60–90 s explainer video slot (YouTube embed, lazy-loaded with thumbnail).
7. Live impact — animated counters + small charts (hours per month, members by faculty, initiatives per SDG) + "View full impact report" link.
8. Featured right now — upcoming events, open opportunities, latest impact story (pulled live).
9. App showcase — dedicated section: 3–5 phone mockups in a swipeable carousel (feed, QR ticket, hours logging, chat, badges), list of app-only advantages (push notifications, offline QR tickets, camera evidence, biometric login), big "Download APK" button + QR code for scanning from desktop, current version + size + last update date, "Coming to Google Play" badge (toggle to real Play Store link when published).
10. Testimonials — students, teachers, partners (photo with consent, name, faculty/organization, short quote, optional short video). Admin-approved only.
11. Partners & agreements — logo marquee by tier + signed agreements highlight.
12. Team — the people behind ALGERIANSOR COMMUNITY and the university coordinators (photo, name, role, optional LinkedIn), editable from admin, hideable.
13. In the media — press mentions, TV/radio appearances, articles (logo + title + link), editable.
14. Latest news (3 cards) + newsletter signup + social media block (Email, YouTube, Facebook, X, Instagram, TikTok) with follower links and latest YouTube video.
15. FAQ — grouped (General, Students, Teachers, Partners, The app, Privacy) with schema.org FAQPage markup.
16. Final CTA band — "Ready to make an impact?" + Join + Download app + Contact us.
17. Footer — company info, legal pages (privacy, terms, cookies, data protection under Law 18-07), contact details, address/map, app download, language switcher.

#### C. New public pages
- /about — full company profile: story timeline (milestones, editable), mission/vision/values, the ASR concept explained simply, team, partners, the agreement with Université de Ghardaïa, values block (Al-Ma'idah 5:2 verse and the "believers are like a building" hadith, toggleable).
- /app — everything about the Android app: feature walkthrough with screenshots, step-by-step install guide for the APK (with images: download → allow install from this source → open → sign in), system requirements, version history/changelog, SHA-256 checksum, FAQ, troubleshooting, privacy summary of app permissions (camera, location, notifications — why each is needed).
- /for-students, /for-teachers, /for-partners — dedicated persuasive pages per audience with use cases, screenshots, testimonials and a tailored sign-up CTA (partners get a "Become a partner" form that creates a pending partner application in admin).
- /impact — full live impact dashboard + downloadable annual reports.
- /media-kit — logos, colors, official descriptions in 3 languages, team photos, fact sheet PDF (auto-generated from live numbers).
- /contact — form (category: student, teacher, partnership, press, technical), map, social links, response-time note; submissions land in admin help desk.

#### D. Experience & quality
- Visual direction: Ghardaïa / M'zab identity from Prompt #1 §9 — warm, human, real photos of students in action (no generic stock photos), subtle geometric patterns, smooth scroll-triggered reveals (respect prefers-reduced-motion), sticky "Join / Download" mini-bar on mobile after scrolling past the hero.
- Device mockups generated from real screenshots (CSS phone frame component), auto-updated when screenshots are regenerated.
- Performance: Lighthouse ≥ 95 performance on mobile for the homepage; hero video only on fast connections; images AVIF/WebP with responsive srcset; fonts subset for Arabic/Latin.
- SEO & sharing: SSR, per-page meta in 3 languages with hreflang, Open Graph images generated per page (title + brand), schema.org Organization, EducationalOrganization (university), MobileApplication (app page), Event, FAQPage; sitemap and robots.
- Conversion tracking (privacy-friendly, cookie-consent aware): clicks on Join, Download APK, Become a partner, newsletter; funnel report in admin (visits → sign-ups → activated members; visits → APK downloads → app logins).
- A/B test support for hero headline/CTA (simple variant switch in admin, results in the funnel report).
- Accessibility WCAG 2.2 AA, keyboard-navigable carousels/tabs, captions on videos.

#### E. Acceptance criteria
- A visitor who has never heard of ALGERIANSOR COMMUNITY can answer after scrolling the homepage: who runs it, what the platform does, who it is for, what impact it has had, and how to join/download.
- Every company fact and section is editable by an admin without code.
- The APK can be downloaded and installed by following the /app page instructions alone.
- No placeholder text visible in production (build check fails if "[TO FILL" strings are published).
