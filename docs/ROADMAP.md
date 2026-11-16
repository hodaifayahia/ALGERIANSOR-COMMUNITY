# ASR Platform — merged roadmap (Prompt #1 + Prompt #2)

Specs of record: `docs/spec/master-prompt.md` (#1) and `docs/spec/master-prompt-2.md` (#2).
Phase contracts: `docs/architecture/phase-N-contract.md`. Decisions: `docs/decisions.md`. Changes: `CHANGELOG.md`.

## Why the order differs from the two prompts
Prompt #2 was written for a finished v1. We are at the end of Phase 1, so following both prompts literally would mean:
- building the Prompt #1 landing page (§8) and then replacing it with Landing v2 (#2 §3.20): **build Landing v2 directly**;
- building every module single-institution and then retrofitting the institution layer, partner role and alumni (#2 §3.11–3.13): **lay those foundations now**, while only Phase 1 code exists;
- building the API at the end: **each module phase ships its `/api/v1` endpoints and tests** (API-first, so the Android app can follow); a later phase completes OpenAPI docs and gaps;
- auditing a v1 that we have just reviewed twice: the Phase 1 adversarial reviews (52 findings, all fixed) count as the first audit; **the full #2 §1 audit + §2 benchmark runs when all modules exist**, before the API/mobile/manual phases.

Every phase: contract → parallel build with strict file ownership → integration → reviews running alongside → fixes → gate (migrate:fresh --seed, full Pest, Pint, Larastan, ESLint/vue-tsc/Prettier, build + SSR, smoke test) → CHANGELOG + summary → next phase.

## Phases
| # | Phase | Sources |
|---|---|---|
| 1 | Foundation: stack, auth, roles, 3 panels, theme, faculties, profiles, onboarding, settings, seed | #1 §16.1 |
| 2 | v2 foundations: institution layer (single-DB scoping, isolation tests), partner role + /partner panel + partner applications, alumni status, CHANGELOG | #2 §3.11–3.13 |
| 3 | Public site = Landing v2: section builder, company profile CMS with [TO FILL] placeholders, all homepage sections, /about /for-students /for-teachers /for-partners /impact /media-kit /contact /app (pre-release), FAQ, newsletter (double opt-in), SEO (SSR, hreflang, OG, schema.org, sitemap), privacy-friendly conversion tracking, Lighthouse | #1 §8 + §16.2, #2 §3.20 |
| 4 | Community: spaces, posts, comments, reactions, polls, moderation, clubs, community upgrades | #1 §5.2 + §16.3, #2 §3.5 + §3.14 |
| 5 | Messaging (real-time) + notifications center + messaging upgrades | #1 §5.3/§5.15 + §16.4, #2 §3.15 |
| 6 | Announcements (targeting, scheduling, acknowledgment, analytics) | #1 §5.4 + §16.5 |
| 7 | Events + initiatives & volunteer hours + impact metrics + unified calendar | #1 §5.5–5.6 + §16.6, #2 §3.16 |
| 8 | SRFP projects + reviews + voting; MFI journey + Lean Canvas + pitch days | #1 §5.7–5.8 + §16.7 |
| 9 | Talents, partners, agreements, news/media cell, newsletter sending, partner portal features | #1 §5.9–5.12 + §16.8, #2 §3.11 |
| 10 | Gamification, certificates, transcript, /verify, impact stories + impact report, verifiable credentials (Open Badges 3.0) | #1 §5.14 + §16.9, #2 §3.8 + §3.10 |
| 11 | ASR Academy + service-learning + forms & surveys builder | #2 §3.1, §3.2, §3.7 |
| 12 | Opportunities marketplace + mentorship + challenges & hackathons | #2 §3.3, §3.4, §3.6 |
| 13 | Support & feedback, admin power tools, lite mode / PWA | #2 §3.17–3.19 |
| 14 | AI features (provider-agnostic, feature-flagged, logged, quotas) | #2 §3.9 |
| 15 | Search (Meilisearch), analytics dashboards, exports, security hardening, performance | #1 §16.10 |
| 16 | Full audit + benchmark (AUDIT.md, BENCHMARK.md, GAP_PLAN.md) and fixes of all critical/high/missing/broken items | #2 §1, §2, §8.1–8.2 |
| 17 | API v1 completion: OpenAPI docs at /docs/api, gaps, full API test suite | #2 §4 |
| 18 | Android app (Ionic Vue + Capacitor unless MOBILE.md concludes otherwise): debug build, then signed APK + AAB, /app page, CI | #2 §5 |
| 19 | Manuals, help center, VitePress docs, tours, automated screenshots, PDFs, quick-start sheets | #2 §6 |
| 20 | Final regression, release v2.0.0, final report | #2 §8.11, §9 |

## Things that will need the owner's accounts or assets later (work continues with placeholders meanwhile)
- Firebase project (push notifications, Crashlytics), Google OAuth client (Google sign-in), Google Play developer account, release keystore custody.
- An AI provider API key (AI features stay off until set).
- Real company facts, team, photos, videos and the University of Ghardaïa logo (tracked in `docs/CONTENT_TO_FILL.md`).
- sudo on the server/WSL for MySQL, Redis/Valkey, Meilisearch, Chromium libraries (`scripts/setup-wsl.sh`).
