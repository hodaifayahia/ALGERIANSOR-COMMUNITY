# ASR Platform — roadmap (12 phases, essentials only)

Owner decision, 2026-11-17: build only the important, essential features of each module, finish the whole app (including the Android app, manuals and release) by Phase 12, and drop AI and other non-essential extras. This replaces the earlier 20-phase merged plan. The specs (`docs/spec/master-prompt.md`, `docs/spec/master-prompt-2.md`) remain the reference for *what* a feature means; this file decides *which* features are built.

Every phase: lean contract → parallel build with strict file ownership → integration → 3–4 focused reviews → fixes → gate (migrate:fresh --seed, full Pest, Pint, Larastan, ESLint/vue-tsc/Prettier, build + SSR, smoke test) → CHANGELOG + summary → next phase.

Mobile approach (decided for speed, ADR in Phase 10): the Android app is a Capacitor shell around the responsive platform (public site + panels), with native push notifications, deep links, file upload, splash and an offline screen. The API stays minimal (Sanctum tokens, device registration, notifications), so module phases do not each build a separate `/api/v1` surface.

| # | Phase | Essentials only |
|---|---|---|
| 1 | Foundation ✅ | Auth, roles, 3 panels, theme, faculties, profiles, onboarding, settings, seed |
| 2 | Universities, partners, alumni ✅ | Institution scoping, partner role + /partner panel + applications, alumni |
| 3 | Public website ✅ | Landing v2 (as contracted) |
| 4 | Community ✅ | Spaces (open / request / invite), posts (discussion, question with best answer, reflection, resource), simple polls, comments (2 levels), reactions, mentions, bookmarks, feed (latest / popular), pin, report + moderation queue + bad-word filter, mute/ban; clubs = spaces with officers |
| 5 | Messaging, notifications, announcements ✅ | 1:1 and group chat (polling, no extra server), attachments, block/report; notification centre (database + e-mail, preferences); targeted announcements with read confirmation |
| 6 | Events & volunteering ✅ | Events with registration, capacity, attendance (QR check-in); initiatives with volunteer sign-up and hours approval; one calendar |
| 7 | Projects ✅ | SRFP: submit, review with a rubric, decision, simple voting; MFI: idea → validation → prototype → pitch stages with Lean Canvas |
| 8 | Talents, partners, news, recognition ✅ | Talent profiles; partner organisations + agreements; news posts; newsletter sending; points + badges; certificates (printable, QR) with a public /verify page |
| 9 | Quality pass ✅ | Database search, admin dashboards + exports, mobile-friendliness of every panel page, security and performance hardening, fix all critical/high issues, minimal API (tokens, devices, notifications) |
| 10 | Android app ✅ | Capacitor shell over the responsive platform: login, all modules, native push, deep links, uploads, offline screen; debug APK, then signed APK + AAB; /app page download |
| 11 | User manuals ✅ | Help centre pages in the app (ar/fr/en), one guide per role (student, teacher, admin, partner), PDF quick-start sheets |
| 12 | Final release ✅ | Full regression, deploy checklist, v1.0.0 release notes, final report |

## Obligations carried over from Phase 3 (into Phase 8)
- [x] Newsletter sending: every newsletter carries the subscriber's signed `unsubscribeUrl()` in its body plus the `List-Unsubscribe` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click` headers (RFC 8058), as the Phase 3 confirmation e-mail does. Done in Phase 8 (ADR-112).
- [x] Rebind `AgreementSource` to the agreements registry and move the `agreement_*` company-profile settings into it with a settings migration (ADR-062). Done in Phase 8: the registry's primary agreement, not its first record (ADR-109, ADR-110).
- [x] Register the `FeaturedContent` slot `news_social.news` and the module nav entries as each module ships (Community in Phase 4, events in Phase 6, and so on). Done: `news_social.news` and the talents and news module entries in Phase 8.

## Dropped (can be added after release)
AI features; ASR Academy (courses); service-learning; forms & surveys builder; opportunities marketplace; mentorship; challenges & hackathons; Open Badges / verifiable credentials; live audio/video rooms; trust levels, reputation, quizzes, scheduling calendar, space analytics; lite mode / PWA; Meilisearch; the full benchmark audit (AUDIT/BENCHMARK/GAP_PLAN); VitePress docs site; automated screenshots.

## Needs the owner's accounts or assets (work continues with placeholders)
Firebase (push notifications on Android), Google Play developer account, release keystore custody, real company facts/photos and the university logo (`docs/CONTENT_TO_FILL.md`), sudo for MySQL/Redis and Chromium libraries.
