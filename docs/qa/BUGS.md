# QA bug log

Severity: Blocker / Critical / Major / Minor / Cosmetic. Status: Open / Fixed (regression test green) / Verified
(fix re-checked on the QA environment) / Blocked (cannot be fixed here) / Question (needs an owner decision; QA plan
rule 2: no behaviour change without approval). Fix order: Blocker → Critical → Major → Minor → Cosmetic (QA phase 8).

| ID | Title | Severity | Area | Role | Platform | Status | Fix commit | Regression test |
|---|---|---|---|---|---|---|---|---|
| QA-001 | npm audit: `picomatch` ReDoS (GHSA-fc5q-39xc-vjpf) in build tools | Minor | Dependencies | – | build | Blocked (no patched release) | – | `composer qa -- npm-audit` |
| QA-002 | 8 migrations cannot be rolled back cleanly (tables / settings left behind, re-migrate fails) | Minor | Database | – | ops | Verified (MySQL round trip: 79 steps down, migrate again OK) | 6b1007c | `tests/Feature/Core/MigrationRollbackTest.php` + `scripts/qa/build-check.sh` |
| QA-003 | News cover originals stored on the public disk with their EXIF/GPS metadata | Major | Privacy | admin, media cell | web | Fixed (ADR-133) | fix-loop commit | `NewsPostResourceTest` › keeps the cover original private… (QA-003) |
| QA-004 | API v1 ignores `Accept-Language` although docs/api.md promises localised messages | Minor | API | all | API | Fixed | fix-loop commit | `tests/Feature/Quality/Api/ApiV1LocaleTest.php` |
| QA-005 | API tokens carry the `mobile` ability but no route checks it | Minor | Security | all | API | Fixed | fix-loop commit | `tests/Feature/Quality/Api/ApiV1TokenAbilityTest.php` |
| QA-006 | Public site would publish unfilled `[TO FILL]` items | Major (launch) | Content | owner | web | Partly fixed: contact e-mail + 6 social accounts filled; team members and university logo still owner content | fix-loop commit | `OwnerContactDetailsTest.php`, `composer qa -- content-check` |
| QA-007 | Build warning: `FallbackSection.vue` imported both statically and dynamically (the lazy chunk is never split) | Cosmetic | Front end | – | web | Fixed | fix-loop commit | `tests/Feature/PublicSite/Frontend/SectionLoadingTest.php` + build output |
| QA-008 | Deploys never clear the settings cache (no expiry): settings migrations (e.g. QA-006) would not reach the live site | Major | Deploy | – | ops | Fixed | fix-loop commit 2 | `tests/Feature/Quality/Deploy/DeployScriptTest.php`; seen on the QA env (value null until `settings:clear-cache`) |
| Q-01 | A member opening another role's panel is redirected (302) to their own panel; the QA plan expects 403 | – | Access | all | panel | Question | – | `EnsureUserCanAccessPanelTest` asserts today's 302 |
| Q-02 | Agreements: renewal reminders (60/30 days), automatic expiry and a status-transition guard are not built (Phase 8 contract §0.2 non-goals; master prompt asks for reminders) | – | Agreements | admin | panel | Question | – | – |
| Q-03 | Teachers and institution admins cannot start a conversation with the national admin (only national admins cross institutions) | – | Messaging | teacher, inst. admin | panel | Question | – | `MessagingRolePairsTest` asserts today's rule |

## Details

### QA-001 — `picomatch` ReDoS in build tools
- **Steps:** `npm audit --audit-level=high`.
- **Expected:** no high/critical advisory. **Actual:** 12 high entries, all one advisory: GHSA-fc5q-39xc-vjpf,
  `picomatch <= 4.0.7` (ReDoS through repeated extglobs), reached through vite, laravel-vite-plugin, tinyglobby,
  fast-glob/micromatch (@vue/eslint-config-typescript) and vue-tsc. 4.0.7 is the latest published version, so no fix
  exists; `npm audit fix` only offers downgrades to old majors.
- **Impact:** build and lint tools on the developer machine only; Node never runs on the production server (SSR off on
  Hostinger) and the patterns come from the project's own config, not from users.
- **Plan:** re-check at every QA run; upgrade as soon as a patched `picomatch` is released.

### QA-002 — migrations that cannot be rolled back
- **Steps:** `bash scripts/qa/build-check.sh` (roll back all 79 migrations one step at a time, then `migrate`).
- **Actual (before the fix):** the rollback finished but `migrate` failed with `SQLSTATE[42S01]: Table 'settings'
  already exists`. Cause: no `down()` in the published package migrations `create_settings_table`,
  `create_media_table`, `create_activity_log_table` and in the five first settings migrations (general, branding,
  homepage, registration, features).
- **Fix:** `down()` added to the eight migrations (drop the table / `deleteIfExists` each property, like the later
  settings migrations). **Evidence:** `MigrationRollbackTest` 9 failed → 9 passed.

### QA-003 — news cover originals keep EXIF/GPS publicly
- **Evidence (code):** `App\Models\NewsPost::registerMediaCollections()` stores the `cover` collection on the
  **public** disk and only generates a WebP `card` conversion; the uploaded original stays reachable under
  `/storage/…` with its metadata (camera, date, GPS). Other public images (site images, press photos) strip it
  (`SiteImageResourceTest`). Found by the upload-coverage audit; regression test to write before the fix.
- **Expected (Law 18-07, minimal data):** no location metadata published.

### QA-004 — API language
- **Evidence:** `SetLocale` is only in the `web` middleware group (`bootstrap/app.php`); API controllers do not set the
  locale, so validation and error messages are always in the default language. docs/api.md: "Messages follow the
  request locale".

### QA-005 — token ability not enforced
- **Evidence:** `POST /api/v1/tokens` issues tokens with the `mobile` ability; no `abilities:`/`ability:` middleware or
  `tokenCan()` check exists. Today every token is created by that endpoint, so there is no practical bypass;
  hardening only.

### QA-006 — unfilled public content
- **Steps:** `APP_ENV=qa php artisan asr:content-check --fail` → 23 issues to be published (team members' names, roles
  and bios; `team_members.community`, `team_members.university`; university logo). Owner content: nothing is invented
  (owner decision 0.3.7). The contact e-mail and social links given in QA plan §8 will be entered in phase 8.

### Questions for the owner
- **Q-01:** today a wrong panel redirects to the member's own panel (documented behaviour, tested). Switching to 403
  is a behaviour change: keep the redirect, or return 403?
- **Q-02:** the reminders/expiry/transition rules for agreements were explicitly left out of Phase 8. Build them
  (new feature, after QA) or keep them out of v1?
- **Q-03:** should teachers and institution admins be able to message the national admin?
