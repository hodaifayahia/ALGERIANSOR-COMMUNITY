# Phase 3 contract — Public site (Landing v2)

Shared, binding contract for everyone building Phase 3 of the merged roadmap: **the public site built directly to
Landing v2** (`docs/spec/master-prompt-2.md` §3.20, which replaces the homepage structure of `docs/spec/master-prompt.md`
§8 while keeping its §8 requirements: SSR, meta/OG per page, sitemap, schema.org, lazy WebP/AVIF images, subtle motion
that respects `prefers-reduced-motion`, Lighthouse ≥ 90).
Names, schemas, shapes and ownership below are fixed. If something here is impossible or wrong, do not silently
diverge: implement the closest correct thing, and report the deviation in your final report. The integrator records it in
`docs/decisions.md`.

Installed versions (verified 2026-11-16, do not change dependencies): PHP 8.5.12, Laravel 13.42, Filament 5.11.4
(Livewire 4.4), inertia-laravel 2.0.28 / @inertiajs/vue3 2.3.29, Fortify 1.42, spatie/laravel-permission 8.5, Shield 4.3.1,
medialibrary 11.23 (+ Filament plugin 5.11), spatie/image 3.9 (GD with `imageavif`/`imagewebp`; Imagick 7.1 with AVIF, WEBP and
PANGO formats in WSL), translatable 6.15 (+ solution-forest translate field 3.1), activitylog 5.1, settings 3.10, sluggable 6.0,
bacon/bacon-qr-code 3.1.1, league/commonmark 2.10, league/csv 9.29, Vue 3.5.45 (lazy hydration `hydrateOnVisible` available),
TypeScript 5.9, Vite 8, Tailwind 4.3, vue-i18n 11.4, reka-ui 2.11 (Tabs, Accordion, Dialog, VisuallyHidden; **no carousel**),
@vueuse/core 15.0 (`useIntersectionObserver`, `usePreferredReducedMotion`, `useTransition`, `useNetwork` with `saveData`/`effectiveType`,
`useElementVisibility`, `useSwipe`, `useEventListener`, `useMediaQuery`), @lucide/vue 1.73, @fontsource (Arabic/Latin subset files exist:
`@fontsource/ibm-plex-sans-arabic/arabic-400.css`, `latin-400.css`, …; `@fontsource/amiri/arabic-400.css`, …).
**No package is added in Phase 3** (§15.4 lists the only transient tool allowed).

Every API named in this contract was checked in `vendor/` or `node_modules/` (file paths in §16). Anything else you use:
verify it the same way first (CLAUDE.md golden rule 1).

---

## 0. Scope

### 0.1 In scope
1. **Section builder**: every public page is an ordered list of sections stored in the database; admins reorder (drag and drop
   plus keyboard-accessible move up/down), show/hide, edit per-section translatable content and per-section SEO text, and preview
   (hidden sections, A/B variants, three locales, three widths) from Admin → **Website** (nav group "Landing page & company profile").
2. **Company profile CMS** (`CompanyProfileSettings`) seeded from the owner-approved manifest with `[TO FILL: …]` placeholders;
   `docs/CONTENT_TO_FILL.md` generated from that manifest; `php artisan asr:content-check` fails in production when placeholder text
   is published or a field required for production is empty while the section that shows it is visible; placeholders are never
   rendered in production (runtime safety net).
3. **All 17 homepage sections** of #2 §3.20.B (16 builder sections + the footer, which is layout) and the pages
   `/about`, `/app`, `/for-students`, `/for-teachers`, `/for-partners`, `/impact`, `/media-kit` (+ printable fact sheet), `/contact`,
   `/privacy`, `/terms`, `/cookies`, each in Arabic (unprefixed, RTL), French (`/fr/…`) and English (`/en/…`).
4. **Showcase/empty-state rule** for sections whose module comes later: live data first; when there is none, demo showcase content
   from `database/data/showcase/*.json` only in the showcase environments (`local`, `demo`), clearly badged; otherwise the section's
   empty state (with guidance) or nothing. The app sections show "coming soon" until an APK release is published.
5. **Content models editable now**: FAQ, testimonials (consent + approval + withdrawal), team members, media mentions, partner
   display (the Phase 2 organization fields `is_public`, `tier`, `sort_order` and `logo`, already edited on the Phase 2 organization
   form; Phase 3 adds no column), site images (every placeholder image swappable), hero media (video + poster), app releases (APK upload,
   checksum, version history).
6. **Engagement**: contact form → `contact_messages` (admin inbox, future help desk); newsletter with explicit consent,
   double opt-in, one-click unsubscribe (deletes the address), admin CSV export; the Phase 2 partner application form on
   `/for-partners#apply`.
7. **Live numbers** from the database through a cached `PublicStats` service refreshed every 5 minutes by a queued scheduled job.
8. **SEO**: SSR, per-page meta in three languages, crawlable locale URLs with `hreflang` + `x-default`, canonical URLs, generated
   Open Graph images, schema.org JSON-LD (Organization, EducationalOrganization, WebSite/WebPage, FAQPage, MobileApplication, and
   tested builders for Event and NewsArticle), `sitemap.xml`, dynamic `robots.txt`, `X-Robots-Tag` outside indexable pages.
9. **Privacy-friendly conversion tracking**: first-party, no third-party script, anonymous counts without consent, a visitor
   identifier only after explicit consent (consent banner; GPC honoured); funnel report in admin; A/B switch for the hero headline/CTA.
10. **Quality**: Lighthouse mobile performance ≥ 95 on the homepage and ≥ 90 on every other public page, accessibility, best
    practices and SEO ≥ 90 everywhere (target 95); AVIF/WebP + `srcset` + lazy images; font subsets; reduced motion; sticky mobile
    CTA bar; WCAG 2.2 AA (keyboard carousels, tabs, accordions, pausable motion, focus not obscured).

### 0.2 Non-goals (later phases; do not build)
- Module pages and their data: `/initiatives`, `/events`, `/projects`, `/incubator`, `/talents`, `/partners` directory, `/news`,
  `/announcements`, `/agreements`, `/verify` (Phases 7–10). The talent spotlight and project showcase of #1 §8.8 come with those
  modules (datasets `talents.json`/`projects.json` are copied now and stay unused).
- Sending newsletters (Phase 9), help-desk workflow on contact messages (Phase 13), agreements registry (Phase 9; Phase 3 stores only
  the ASR agreement summary in the company profile), impact stories and generated annual reports (Phase 10), server-side PDF (the fact
  sheet is a print-optimised page; a PDF engine with Arabic shaping is chosen in Phase 10 for certificates/transcripts), the APK itself
  and auto-captured screenshots (Phases 18–19; placeholders now), API endpoints for public content (Phase 17 completes the API),
  CSP/security headers (Phase 15), PWA/lite mode (Phase 13), Meilisearch.
- Named deferrals of merged requirements (each later phase plugs into a Phase 3 extension point, so no Phase 3 presenter is rewritten):

  | Requirement | Phase | Extension point now |
  |---|---|---|
  | #1 §8.9 teacher reflections from approved posts | 4 (Community) | the testimonials presenter merges items from `FeaturedContent` slot `testimonials.reflections` (§2.4) |
  | #1 §11 live impact counters over Reverb (public channel) | 5 (Messaging/real-time) | `PublicStats::extend()` + a client hook in `AnimatedCounter`; Phase 3 refreshes every 5 min |
  | #1 §8.1 module nav items (Initiatives, Events, Projects, Talents, News…) | 7–10 | T1 renders them now from `site.nav` module entries, present only when `Modules::available()` (none in Phase 3) |
  | featured events/opportunities/stories, latest news | 7, 9, 10, 12 | `FeaturedContent` slots `featured_now.events`, `featured_now.opportunities`, `featured_now.story`, `news_social.news` |
  | #2 §3.20.C `/media-kit` fact sheet **PDF** | 10 (PDF engine with Arabic shaping) / 19 (PDF set) | the fact sheet is a print page now (P3-J); the PDF reuses its presenter data |
  | #2 §3.20.B.14 "latest YouTube video" | — (by decision) | manual field `CompanyProfileSettings.featured_video_url`; no YouTube API call (privacy, P3-G) |
  | #1 §8 skeleton loaders | not needed | every section renders server-side (SSR, no deferred props); reserved heights avoid layout shift (§10.4) |

### 0.3 Owner decisions (binding)
1. Placeholder images are swappable from the admin panel (site images).
2. The University of Ghardaïa appears as **text** until its logo is uploaded. Its name, website and logo live on the Phase 2 primary
   `Institution` record (Admin → Members → Institutions → Université de Ghardaïa; `logoUrl()` is null until a logo exists); Phase 3 reads
   them through `CompanyProfile::university()` and never stores a second copy.
3. Sections whose modules come later show seeded DEMO showcase content in `local`/`demo` environments only and switch to live data
   when the module exists; production shows empty states with guidance (or hides content blocks, §3.4).
4. Newsletter: explicit consent + double opt-in now, sending later.
5. Contact details and social links come from admin settings (`GeneralSettings`, Phase 1) and `CompanyProfileSettings`.
6. FAQ editable in admin.
7. #2 §3.20.A: never invent facts about ALGERIANSOR COMMUNITY; every company fact is an editable CMS field seeded with
   `[TO FILL: …]`, listed in `docs/CONTENT_TO_FILL.md`; a check fails if `[TO FILL` text is published in production.
8. Full autonomy: follow world best practice; ask the owner only for their accounts or real-world facts.

### 0.4 Decisions taken by this contract (the integrator writes them as ADRs, numbered after the last Phase 2 ADR)
- **P3-A Locale URLs**: Arabic unprefixed (`/about`), French `/fr/about`, English `/en/about`; the URL decides the locale of public pages;
  `hreflang` alternates + `x-default` (Arabic). Unprefixed public URLs redirect (302) to the prefixed version only when the visitor made an
  **explicit** choice (session `locale` written by the switcher or by a previous visit to a public page, or a member's saved locale); never
  from `Accept-Language` (crawlers, which keep no session, are never redirected; a first-time visitor whose browser prefers fr/en sees a
  dismissible language suggestion instead). Auth pages, panels and POST endpoints stay unprefixed and session-based.
- **P3-B Sections by convention**: `SectionType` cases map by name to a PHP presenter, a Filament form class and a Vue component; missing
  classes fall back to generic ones, so no shared registry file is edited by tracks.
- **P3-C Footer** is layout (always present, editable through settings), not a reorderable section. **Hero** is pinned first and cannot be
  hidden (it carries the page's `h1`).
- **P3-D Showcase from JSON at runtime**: demo content is read from `database/data/showcase/*.json` (dates relative to today), never
  inserted into module tables; showcase is never used in production and never marked up as JSON-LD.
- **P3-E Placeholders**: typed fields (email, URL, phone, year, date, enum, coordinates, files) are seeded `null` with the manifest's
  `[TO FILL: …]` text as admin hint; free-text fields carry the placeholder text. Placeholder text is shown only where
  `PublicSiteMode::showsPlaceholders()` is true (environments in `asr.public_site.placeholder_environments`, default `['local', 'testing']`).
  Everywhere else (production, staging, previews, a public `demo` host) every leaf containing `[TO FILL` is stripped **before** locale
  fallback, so a filled Arabic value replaces an unfilled French one; in the admin preview the stripped leaf shows the translated badge
  `website.preview.to_fill` instead (that text never contains `[TO FILL`).
- **P3-F HomepageSettings retired**: the hero, values block and counters move into the section builder. The `HomepageSettings` class and its
  stored rows stay (no destructive migration); the page `ManageHomepageSettings`, its test and the permission `View:ManageHomepageSettings`
  are removed (reason: two sources of truth for the hero).
- **P3-G No third-party request without a click**: YouTube (via `youtube-nocookie.com`) and maps load only after an explicit click; video
  thumbnails and the static map are admin-uploaded site images (no `i.ytimg.com`, no map tiles on load).
- **P3-H Analytics design** (§7): anonymous event counts without consent, first-party visitor id only with consent, no IP or user agent
  stored, GPC/DNT = refusal, raw events purged after 395 days.
- **P3-I OG images** rendered with Imagick + Pango (proper Arabic shaping) using the project's own committed brand font files through a
  private fontconfig file (§5.4), cached on the public disk; a static fallback is used when PANGO is unavailable **or** when the probe shows
  that Arabic glyphs cannot be rendered; admins can upload a custom OG image per page.
- **P3-J Fact sheet** is a print-optimised HTML page ("Print / save as PDF"), not a server PDF (no PDF engine installed; Phase 10 decides).
- **P3-K (amends ADR-046 of Phase 2)**: the per-namespace files of D14 stay where Phase 2 put them; only the loader changes — `i18n/index.ts`
  plus new `i18n/messages/<locale>.ts` modules (eager glob **within** one locale, dynamic import **across** locales), so the client downloads
  only the current locale. No namespace file moves.
- **P3-L Public content is platform-level** (no `institution_id` on Phase 3 tables; models implement `App\Models\Contracts\PlatformLevel`);
  public statistics are platform-wide; members by faculty are for the primary institution (`Institution::primaryId()`); activity-log entries
  of Phase 3 models carry `institution_id = null` (national-only, Phase 2 D10).
- **P3-M Public builds run unrestricted**: every computation whose result is cached or shown to other visitors runs inside
  `app(CurrentInstitution::class)->runUnrestricted(fn () => …)` (§2.4 rule R1), because Phase 2 restricts Eloquent queries for any signed-in
  institution member and a cache miss triggered by one would otherwise publish one institution's data to everyone.
- **P3-N Untrusted admin input on public pages**: URLs pass `SafeUrl`, Markdown passes `SafeMarkdown`, image uploads are raster only
  (no SVG), originals of public images live on the private disk and only re-encoded conversions (EXIF removed) are public (§2.3, §2.4, §9.3).
- **P3-O Agreement behind an interface**: presenters, JSON-LD and the content check read the ASR agreement only through
  `AgreementSource` (bound to `SettingsAgreementSource` now); Phase 9 rebinds it to the first agreements-registry record and moves the
  values with a settings migration (recorded in ROADMAP Phase 9).
- **P3-P Upload limits**: one documented ceiling (100 MB, the APK) for media-library, Livewire temporary uploads, PHP and the web server;
  each field keeps its own smaller `maxSize()` (§2.5).
- **P3-Q Privacy-minimal funnel**: conversion events never store a user id; sign-ups are attributed only through the consented visitor id.

---

## 1. Phase 2 interface used by this contract (P2 names)

Phase 3 starts after the Phase 2 gate. The names below are those fixed by the Phase 2 contract
(`docs/architecture/phase-2-contract.md`, sections in brackets). **Core's first task is a check, not a discovery**: confirm each name in the
merged code (`grep` the class/method) and list any difference in its final report; the integrator records differences in `docs/decisions.md`.
A real difference is resolved by adapting Phase 3 code to the merged Phase 2 code, never the other way round.

| Phase 2 name (P2 §) | Meaning | Used by |
|---|---|---|
| `App\Models\Institution`; `Institution::primary(): self`, `Institution::primaryId(): int` (by code `UGHARDAIA`, without global scopes); translatable `name`, `short_name`, `city`; `website` (nullable string); media `logo` (original private, conversions `thumb`/`card` public); `logoUrl(string $conversion = 'thumb'): ?string` (null until uploaded) (§4.2) | the primary institution, Université de Ghardaïa | `CompanyProfile::university()` (hero, partnership, footer, JSON-LD, brand assets), members-by-faculty chart (T6) |
| `App\Support\Institutions\CurrentInstitution` (scoped): `runUnrestricted(Closure)`, `runFor()`, `isRestricted()`, `idForWrites()`; lazy resolution from **any authenticated user**, copied into hidden Context for jobs dispatched in that request (§4.1) | institution restriction of Eloquent queries | rule R1 (§2.4), every public build, stats job |
| trait `App\Models\Concerns\BelongsToInstitution` on User, UserProfile, Faculty, Department, Cause; `Model::withoutInstitutionScope(): Builder`; `App\Models\Scopes\InstitutionScope` (§4.1) | scoped models | stats, contact notification recipients |
| activity log column `institution_id` + `creating` listener in `App\Providers\InstitutionServiceProvider` (subject's `institution_id`, else `CurrentInstitution::idForWrites()`) and an `InstitutionScope` on the Activity model (§3.5, §4.1, D10) | institution-filtered audit trail | P3-L, §2.3 |
| `App\Models\Organization` (table `organizations`, national per D11): translatable `name`, `description`; `slug`; `type` → `OrganizationType` (Company, Startup, Ngo, Association, Foundation, PublicInstitution, **Media**, Other); `tier` → `App\Enums\PartnerTier` (**Strategic, Gold, Silver, Bronze, Community**; `rank(): int` 1…5; HasColor); `website`; `is_active`; `is_public` (default false); `sort_order`; scopes `active()`, `public()` (active + is_public), `ordered()` (sort_order, id); `logoUrl()`; media `logo` (conversions `thumb`, `card`) (§2, §3.6, §4.2) | partner organizations | partners section (T3), Partners metric (T6) |
| `App\Filament\Admin\Resources\Organizations\**` incl. `Schemas\OrganizationForm` (edits type, tier, is_public, sort_order, logo) | admin form of organizations | unchanged by Phase 3 (no Phase 3 owner) |
| GET `/partners/apply` → `partners.apply.create` (`PartnerApplicationController@create`, page `partners/Apply`, props `applicationsOpen`, `organizationTypes` (SelectOption[]), `interests` (SelectOption[]), `consentVersion`); POST `/partners/apply` → `partners.apply.store` (`throttle:partner-application`); request `App\Http\Requests\Partners\StorePartnerApplicationRequest`: `organization_name`, `organization_type`, `website`, `city`, `contact_name`, `contact_name_ar`, `contact_role`, `contact_email`, `contact_phone`, `interests[]` (`PartnershipInterest`), `message`, `privacy_consent` (accepted), `terms` (accepted), honeypot `homepage`; success = redirect **back** with a translated `success` flash (§5.4, §7.5) | public partner application | `partner_application_form` section (T5) |
| `App\Models\PartnerApplication` (§4.2) | pending application in admin | conversion listener, funnel |
| `resources/js/pages/partners/**`, `resources/js/components/partners/**`, `resources/js/i18n/locales/*/partners.json`, `lang/*/become-partner.php` (P2 T5) | the public partner form UI | owned by **T5** in Phase 3 (§14) |
| roles `admin` (national, holds `Access:AllInstitutions`), **`institution_admin`** (lands on `/admin`, restricted to its institution), `teacher`, `student`, **`partner`** (panel `/partner`), sub-role `media_cell` (§5.1) | roles | §9.5 role map, tests |
| `Institution::primary()` and the national scope helpers (`User::canAccessAllInstitutions()`, `isAdministrator()`, `isPartner()`) | — | policies, tests |
| `CHANGELOG.md`, ADR numbering continues after **ADR-047** | — | integrator |

There is **no** Phase 3 partner route or controller: the section posts to `partners.apply.store` (§8.3).

---

## 2. Domain (owned by Core)

### 2.1 Enums — `app/Enums` (string-backed, TitleCase cases, `HasLabel` via `App\Enums\Concerns\HasTranslatedLabel`, labels in `lang/*/enums.php` under `enums.<snake(class)>.<value>`)

| Enum | Cases (value) | Extra API |
|---|---|---|
| `PublicPageKey` | `Home` home, `About` about, `App` app, `ForStudents` for_students, `ForTeachers` for_teachers, `ForPartners` for_partners, `Impact` impact, `MediaKit` media_kit, `Contact` contact | `path(): string` ('' , 'about', 'app', 'for-students', 'for-teachers', 'for-partners', 'impact', 'media-kit', 'contact'); `routeName(): string` (`home`, `about`, `app`, `for-students`, `for-teachers`, `for-partners`, `impact`, `media-kit`, `contact`); `defaultSections(): list<SectionType>` (§3.3); `schemaType(): string` (Home `WebPage`, About `AboutPage`, Contact `ContactPage`, others `WebPage`); `sitemapPriority(): string` (home '1.0', for_* '0.8', others '0.6'); `changeFrequency(): string` (home/impact 'daily', others 'weekly') |
| `LegalPageKey` | `Privacy` privacy, `Terms` terms, `Cookies` cookies | `routeName()` = value, `path()` = value |
| `SectionType` | 42 cases, §3.2 (value snake_case, case TitleCase, e.g. `WhoWeAre` who_we_are) | `allowedPages(): list<PublicPageKey>`, `isPinned()`, `isHideable()`, `isRepeatable()`, `component(): string` (`Str::studly(value).'Section'`), `presenterClass(): string` (`App\Support\PublicSite\Sections\Presenters\{Studly}Presenter`), `formClass(): string` (`App\Filament\Admin\Resources\PublicPages\Sections\{Studly}SectionForm`), `mediaCollections(): list<string>`, `defaultAnchor(): string` (kebab of value; the add action appends `-2`, `-3`… for repeatable types, §3.1), `defaultEmptyBehaviour(): SectionEmptyBehaviour` |
| `SectionEmptyBehaviour` | `Hide` hide, `EmptyState` empty_state | |
| `SectionSource` | `Live` live, `Showcase` showcase, `Static` static, `Empty` empty | (payload source, §3.4) |
| `FaqCategory` | `General` general, `Students` students, `Teachers` teachers, `Partners` partners, `App` app, `Privacy` privacy | `anchor(): string` (`faq-<value>`), `order(): int` 1–6, `canonicalPage(): PublicPageKey` (§5.3) |
| `TestimonialAudience` | `Student` student, `Teacher` teacher, `Partner` partner, `Alumni` alumni | |
| `TestimonialStatus` | `Pending` pending, `Approved` approved, `Rejected` rejected, `Archived` archived | HasColor; `isPublic(): bool` (approved) |
| `TeamGroup` | `Community` community, `University` university | `order(): int` |
| `MediaMentionKind` | `Press` press, `Online` online, `Tv` tv, `Radio` radio, `Podcast` podcast | `icon(): string` (lucide name: newspaper, globe, presentation, radio-tower, message-circle — all in the icon catalogue, §10.5) |
| `AgreementStatus` | `Proposed` proposed, `UnderNegotiation` under_negotiation, `Signed` signed, `Active` active, `Expired` expired, `Terminated` terminated | HasColor; `requiresSigningDetails(): bool` (signed, active). Phase 9 reuses it |
| `AgreementType` | `Framework` framework, `Partnership` partnership, `Mou` mou | |
| `AppReleaseStatus` | `Draft` draft, `Published` published, `Withdrawn` withdrawn | HasColor |
| `ContactCategory` | `Student` student, `Teacher` teacher, `Partnership` partnership, `Press` press, `Technical` technical | |
| `ContactMessageStatus` | `New` new, `InProgress` in_progress, `Answered` answered, `Closed` closed, `Spam` spam | HasColor; `isOpen(): bool` |
| `NewsletterSubscriptionStatus` | `Pending` pending, `Confirmed` confirmed | HasColor (unsubscribing deletes the row) |
| `PublicMetric` | `Members` members, `Students` students, `Teachers` teachers, `Staff` staff, `VerifiedHours` verified_hours, `InitiativesCompleted` initiatives_completed, `Beneficiaries` beneficiaries, `Partners` partners, `ProjectsIncubated` projects_incubated, `AppDownloads` app_downloads | labels = `landing-copy.json > impact.counters` |
| `PublicChart` | `HoursPerMonth` hours_per_month, `MembersByFaculty` members_by_faculty, `InitiativesPerSdg` initiatives_per_sdg | labels = `impact.charts` |
| `ConversionEventType` | `PageView` page_view, `HeroImpression` hero_impression, `CtaJoin` cta_join, `CtaDownloadApp` cta_download_app, `CtaBecomePartner` cta_become_partner, `CtaContact` cta_contact, `CtaNewsletter` cta_newsletter, `ApkDownload` apk_download, `SignUp` sign_up, `NewsletterSubscribed` newsletter_subscribed, `NewsletterConfirmed` newsletter_confirmed, `ContactSubmitted` contact_submitted, `PartnerApplicationSubmitted` partner_application_submitted, `AppLogin` app_login | `isClientReportable(): bool` (true for page_view, hero_impression, cta_*) |
| `HeroExperimentMode` | `Single` single, `Split` split | |
| `ShowcaseDataset` | `Events` events, `Initiatives` initiatives, `Projects` projects, `News` news, `ImpactStories` impact-stories, `Partners` partners, `Agreements` agreements, `Talents` talents, `Testimonials` testimonials, `MediaMentions` media-mentions | value = JSON basename; no label needed (does not implement HasLabel) |

Also: `App\Filament\Navigation\NavigationGroup` gets `case Website = 'website';` declared **right after `Program`**
(`navigation.groups.website`: ar «الموقع العام», fr «Site public», en «Public website»).

**Not created by Phase 3**: `PartnerTier` (Phase 2 enum, reused as is: Strategic, Gold, Silver, Bronze, Community). The #1 §5.11
"media partner" is expressed by `OrganizationType::Media`, not by a tier. Showcase tiers (`partners.json`: strategic, partner, supporter)
map in T3's presenter with a private method: strategic → Strategic, partner → Gold, supporter → Silver, anything else → Community.
Showcase enum-like values are mapped by their presenters, never by `tryFrom` on raw JSON: `media-mentions.json` `outlet_type`
tv → Tv, radio → Radio, press → Press, **web → Online** (T3). Core declares the vocabulary in
`ShowcaseRepository::ENUM_FIELDS` (dataset → field → allowed values, e.g. `media-mentions.outlet_type` = tv, radio, press, web;
`partners.tier` = strategic, partner, supporter) and a Core test asserts every dataset uses only those values; each presenter's owner test
asserts that every allowed value of its datasets maps to a case (§13.1).

### 2.2 Tables — new migrations `database/migrations/2026_11_18_3000NN_*.php` (timestamps sort after Phase 2's). MySQL 8.4 safe: JSON columns nullable without defaults, strings ≤ 255 when indexed, every FK indexed, no edits of run migrations.

**public_pages** (`…300001`): `id`; `uuid` unique; `key` string 40 unique (PublicPageKey); `meta_title` json null; `meta_description` json null;
`is_indexable` bool default true; `updated_by` FK users null nullOnDelete; timestamps. Media: `og_image` (single).

**page_sections** (`…300002`): `id`; `uuid` unique; `public_page_id` FK cascadeOnDelete; `type` string 40 (SectionType); `anchor` string 60 null;
`sort_order` unsigned small int default 0; `is_visible` bool default true; `heading` json null; `intro` json null; `seo_summary` json null;
`content` json null (section-specific, translatable leaves `{ar,fr,en}`, §3.2); `options` json null (non-translatable settings: filters,
limits, toggles); `empty_behaviour` string 20 default `hide`; `updated_by` FK users null nullOnDelete; timestamps.
Indexes: `(public_page_id, is_visible, sort_order)`, unique `(public_page_id, anchor)`, index `type`.
Media collections per type (`SectionType::mediaCollections()`): hero `video` (single, mp4/webm, public disk, ≤ `asr.uploads.hero_video_max_kb`),
`poster` (single image), `captions` (single, text/vtt, public, optional), `images` (up to 4 field photos, custom property `alt` `{ar,fr,en}`, shown
as a collage when there is no video); impact_reports `reports` (PDF, public disk, multiple, custom property `title` `{ar,fr,en}`
and `year`); press_photos `photos` (images, multiple, custom property `credit`; extra conversion `download`, §2.3); others none.

**Image rule for every image collection of Phase 3** (`poster`, `images`, `photos`, site `image`, `og_image`, `outlet_logo`, testimonial and
team `photo`): accepted mimes `image/jpeg`, `image/png`, `image/webp` (plus `image/avif` only when `function_exists('imagecreatefromavif')`);
**never SVG** (script-capable); the original is stored on the private `local` disk (`->useDisk('local')`) and conversions on `public`
(`->storeConversionsOnDisk('public')`, the avatar pattern of ADR-016); conversions are re-encoded by the GD driver (`config/media-library.php`
`image_driver` = gd), which drops EXIF/GPS metadata; nothing ever links to an original. Site images, section images and OG images use
non-queued conversions so a swap is visible immediately. Videos and PDFs cannot be re-encoded (no ffmpeg/qpdf): their upload fields show
the hint `website.hints.media_metadata` ("export the file without location or personal metadata before uploading").

**site_images** (`…300003`): `id`; `uuid` unique; `key` string 80 unique (from `SiteImageCatalog`); `alt` json null; `updated_by` FK null
nullOnDelete; timestamps. Media `image` (single; image rule above).

**faq_items** (`…300004`): `id`; `uuid` unique; `category` string 20; `question` json; `answer` json (plain text/limited Markdown);
`sort_order` unsigned small int default 0; `is_published` bool default true; timestamps; index `(is_published, category, sort_order)`.

**testimonials** (`…300005`): `id`; `uuid` unique; `audience` string 20; `author_name` json (ar + Latin spellings as ar/fr/en values);
`author_role` json null (faculty/organisation line); `context` json null; `quote` json; `user_id` FK users null nullOnDelete;
`organization_id` FK organizations null nullOnDelete (**P2** table); `video_url` string 255 null (YouTube only, rendered only through
`VideoFacade`); `status` string 20 default `pending`;
`consent_given_at` timestamp null; `consent_photo` bool default false; `consent_video` bool default false; `consent_note` text null;
`consent_recorded_by` FK users null nullOnDelete; `approved_by` FK users null nullOnDelete; `approved_at` timestamp null;
`rejection_reason` text null; `is_featured` bool default false; `sort_order` unsigned small int default 0; timestamps; softDeletes.
Indexes `(status, audience, sort_order)`. Media: `photo` (single; original on private `local` disk, conversions on `public`, non-queued,
like the avatar, ADR-016), `consent_document` (single, private `local` disk, PDF/JPEG/PNG, never public).

**team_members** (`…300006`): `id`; `uuid` unique; `group` string 20; `name_ar` string 150; `name_latin` string 150; `role` json; `bio` json null;
`linkedin_url` string 255 null; `photo_consent_at` timestamp null; `sort_order` unsigned small int default 0; `is_published` bool default false;
timestamps; index `(is_published, group, sort_order)`. Media `photo` (single, original private, conversions public, non-queued).

**media_mentions** (`…300007`): `id`; `uuid` unique; `kind` string 20; `outlet` json; `title` json; `language` string 5 null (Locale of
the piece, for the `lang` attribute); `url` string 500 null; `published_on` date null; `is_published` bool default true;
`sort_order` unsigned small int default 0; timestamps; index `(is_published, published_on)`. Media `outlet_logo` (single; image rule).

**app_releases** (`…300008`): `id`; `uuid` unique; `version_name` string 30; `version_code` unsigned int unique; `min_android` string 10 default `8.0`;
`size_bytes` unsigned big int null; `sha256` char 64 null; `changelog` json null; `status` string 20 default `draft`; `published_at`
timestamp null; `download_count` unsigned int default 0; `created_by` FK users null nullOnDelete; timestamps; index `(status, version_code)`.
Media `apk` (single, private `local` disk, ≤ `asr.uploads.apk_max_kb`). finfo often reports an APK as `application/zip` or
`application/java-archive`, so the collection (`acceptsMimeTypes`) and the upload field accept `application/vnd.android.package-archive`,
`application/zip`, `application/java-archive` and `application/octet-stream`, **and** the field requires the `.apk` extension
(`extensions:apk` rule); on save T4 opens the file with `ZipArchive` (zip extension verified present) and refuses it unless
`AndroidManifest.xml` and `classes.dex` entries exist (translated error `pages.app_releases.errors.not_an_apk`).

**contact_messages** (`…300009`): `id`; `uuid` unique; `category` string 20 index; `name` string 150; `email` string 255; `phone` string 20 null;
`organization` string 150 null; `subject` string 200; `message` text; `locale` string 5; `status` string 20 default `new`;
`user_id` FK users null nullOnDelete; `assigned_to` FK users null nullOnDelete; `handled_at` timestamp null; `admin_note` text null;
`consent_version` string 20; `consented_at` timestamp; timestamps; softDeletes; index `(status, created_at)`. No IP, no user agent.

**newsletter_subscribers** (`…300010`): `id`; `uuid` unique; `email` string 255 unique (stored lower-cased); `locale` string 5;
`status` string 20 default `pending` index; `source` string 40 null (form placement); `consent_version` string 20; `consented_at`
timestamp; `confirmation_sent_at` timestamp null; `confirmed_at` timestamp null; `user_id` FK users null nullOnDelete; timestamps. No IP.

**conversion_events** (`…300011`): `id` big increments; `event` string 40; `page` string 40 null; `locale` string 5 null;
`variant` string 10 null; `placement` string 40 null; `visitor_id` char 36 null (consented only); **no `user_id`** (P3-Q: linking a
member to their earlier browsing would be profiling beyond the funnel's need; activated members come from `users`);
`device` string 10 null (`mobile|tablet|desktop`); `referrer_host` string 100 null; `utm_source` string 60 null; `utm_medium` string 60 null;
`utm_campaign` string 80 null; `created_at` timestamp (no `updated_at`). Indexes `(event, created_at)`, `(variant, event)`, `visitor_id`,
`created_at`.

**organizations**: no migration. Phase 2's `tier`, `is_public` and `sort_order` (index `(is_active, is_public, sort_order)`) are the
only source of truth for the public partner display.

### 2.3 Models — `app/Models` (Laravel 13 attribute style of `User.php`/`Cause.php`: `#[Fillable]`, `#[Hidden]`, `casts()`, `HasPublicUuid`, PHPDoc `@property` blocks, factories)

| Model | Traits / interfaces | Translatable | Casts & API |
|---|---|---|---|
| `PublicPage` | HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia (HasMedia), LogsActivity | meta_title, meta_description | `key` → PublicPageKey, `is_indexable` bool; `sections(): HasMany` (ordered by sort_order, id); `visibleSections()`; `static for(PublicPageKey): self` (firstOrFail); `registerMediaCollections()` (`og_image`, conversions via `HasPublicImageConversions`) |
| `PageSection` | HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsActivity | heading, intro, seo_summary | `type` → SectionType, `content` array, `options` array, `empty_behaviour` → SectionEmptyBehaviour, `is_visible` bool; `page(): BelongsTo`; `contentValue(string $path, mixed $default = null): mixed` (`data_get`); `option(string $key, mixed $default = null)`; scopes `visible()`, `ordered()` |
| `SiteImage` | HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia | alt | `static forKey(string): ?self` |
| `FaqItem` | HasFactory, HasPublicUuid, HasTranslations, LogsActivity | question, answer | `category` → FaqCategory; scopes `published()`, `ordered()` (category order, sort_order, id) |
| `Testimonial` | HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsActivity, SoftDeletes | author_name, author_role, context, quote | `audience`, `status` enums; datetimes; `user()`, `organization()` (**P2**), `approver()`; scopes `approved()`, `forAudience()`; `hasConsent(): bool`; `canShowPhoto(): bool` (consent_photo && consent_given_at) |
| `TeamMember` | HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsActivity | role, bio | `group` → TeamGroup; scopes `published()`, `ordered()`; `canShowPhoto(): bool` (photo_consent_at set) |
| `MediaMention` | HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsActivity | outlet, title | `kind` → MediaMentionKind, `language` → Locale, `published_on` date; scopes `published()`, `latestFirst()` |
| `AppRelease` | HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsActivity | changelog | `status` enum; `static current(): ?self` (published, highest version_code, has `apk` media); `toPublicArray(): array{version: string, version_code: int, size_bytes: int\|null, sha256: string\|null, released_at: string\|null, min_android: string, download_url: string, changelog: string\|null}` (changelog resolved in the app locale, `released_at` ISO 8601) |
| `ContactMessage` | HasFactory, HasPublicUuid, LogsActivity, SoftDeletes | — | `category`, `status` enums; `user()`, `assignee()`; scope `open()` |
| `NewsletterSubscriber` | HasFactory, HasPublicUuid | — | `status`, `locale` enums; mutator lower-cases `email`; `confirmationUrl(): string` (temporary signed, `asr.privacy.newsletter_confirmation_hours`), `unsubscribeUrl(): string` (signed, no expiry); scopes `confirmed()`, `pending()` |
| `ConversionEvent` | — (no uuid, no factory states beyond default, `const UPDATED_AT = null`) | — | `event` → ConversionEventType |

Every model above implements the marker interface **`App\Models\Contracts\PlatformLevel`** (Core, empty interface; PHPDoc: "platform-level,
national-only data: never institution-scoped, activity entries carry no institution").

Activity log: content models log their translatable/visible fields (dirty only, no empty logs); `ContactMessage` logs only `status`,
`assigned_to` (never message text); `NewsletterSubscriber` and `ConversionEvent` are **not** logged (personal data / volume).
Institution of activity entries (P3-L, Phase 2 D10): the Phase 2 `creating` listener on the Activity model would otherwise stamp the
current institution (a national admin switched to B, or a signed-in B student whose contact message is logged). Core edits that listener
(Edit-only, `App\Providers\InstitutionServiceProvider`): when `$activity->subject instanceof PlatformLevel`, or when `$activity->log_name`
is in `config('asr.activity.platform_logs')` (`['settings', 'website', 'newsletter', 'engagement']`; subject-less entries such as settings
saves, the newsletter export and section reorders), `institution_id` stays **null**. Shared trait `App\Models\Concerns\LogsPlatformActivity`
(Core) wraps spatie's `LogsActivity` for Phase 3 models and also sets `institution_id = null` in `beforeActivityLogged(Activity $activity,
string $eventName)` (the activitylog 5 hook, verified in `vendor/spatie/laravel-activitylog/src/Actions/LogActivityAction.php:57-67`;
activitylog 5 has no `tapActivity`). If the merged Phase 2 code already exempts settings by another mechanism, Core extends that mechanism
instead and reports it. Institution admins therefore never see Phase 3 entries (the Activity `InstitutionScope` hides null rows from them).
Factories: every model; states — `PageSection::hidden()`, `forType(SectionType)`; `Testimonial::approved()`, `withConsent()`, `pending()`,
`rejected()`; `TeamMember::published()`; `FaqItem::unpublished()`, `category(FaqCategory)`; `AppRelease::published()`, `withApk()`
(fake file); `ContactMessage::status(ContactMessageStatus)`; `NewsletterSubscriber::confirmed()`; `MediaMention::unpublished()`.

Trait `App\Models\Concerns\HasPublicImageConversions` (Core): `registerPublicImageConversions(array $collections, bool $queued = true)`
(called once per model with every image collection, so conversion names never collide) registers conversions `webp` (`->format('webp')->fit(Fit::Max, 1920, 1920)->quality(80)->withResponsiveImages()`), `avif`
(`->format('avif')->fit(Fit::Max, 1920, 1920)->quality(60)->withResponsiveImages()`, only when `config('asr.images.avif')`), `thumb`
(`webp`, 480×480 max, for admin tables), `->performOnCollections(...$collections)`, `nonQueued()` when `$queued` is false
(verified: `Spatie\MediaLibrary\Conversions\Conversion::withResponsiveImages()`, `nonQueued()`, manipulations proxied by `__call`;
`Spatie\Image\Enums\Fit::Max`; GD driver supports `avif`). Extra conversions: `download` (`jpg`, `Fit::Max` 3000×3000, quality 90; press
photos only, the file journalists download) and `og` (`jpg`, `Fit::Crop` 1200×630, quality 85; `og_image` collection and the `og.default`
site image only, because social crawlers do not all read WebP/AVIF). Collections registered with the trait follow the image rule of §2.2
(`useDisk('local')`, `storeConversionsOnDisk('public')`; responsive images follow the conversions disk, verified
`vendor/spatie/laravel-medialibrary/src/MediaCollections/Filesystem.php:154-176`).

### 2.4 Support layer — `app/Support/PublicSite` (Core unless marked; "stub" = Core creates the final signature with a minimal body, the named owner replaces the body)

| Class | Owner | API |
|---|---|---|
| `Placeholder` | Core | `const TOKEN = '[TO FILL'`; `static contains(mixed $value): bool` (recursive); `static strip(mixed $value): mixed` (any string containing the token → null, recursive) |
| `LocalizedValue` | Core | `static isTranslations(mixed $v): bool` (non-empty array whose keys ⊆ {ar,fr,en}); `static resolve(mixed $value, string $locale): mixed` (recursive) and `static resolveWithLang(mixed $value, string $locale): ?array{text: string, lang: string}`. Order, per translation leaf: (1) unless `PublicSiteMode::showsPlaceholders()`, every locale value containing `[TO FILL` is removed first; (2) then requested locale → `ar` → first remaining filled locale; (3) nothing left → null. `lang` = the locale actually used |
| `PublicSiteMode` | Core | `static showcaseEnabled(): bool` (`app()->environment(config('asr.public_site.showcase_environments'))`); `static showsPlaceholders(): bool` (`app()->environment(config('asr.public_site.placeholder_environments'))`, default local + testing; tests of production behaviour set the config to `[]`); `static indexable(): bool` (config `asr.public_site.indexable` ?? production, AND `PublicSiteSettings.indexable`); `static isProduction(): bool` |
| `Showcase\ShowcaseRepository` | Core | `items(ShowcaseDataset $d): list<array<string,mixed>>` (empty when file missing or showcase disabled); `find(ShowcaseDataset $d, string $slug): ?array`; `static dateFromOffset(int $days): CarbonImmutable` (today 09:00 Africa/Algiers ± days); `const ENUM_FIELDS` (§2.1). Per-request memo (Octane-safe: no static mutable state) |
| `CompanyProfileManifest` | Core | reads `database/data/landing/company-profile.json` (byte-identical copy of the owner-approved file); `fields(): list<ManifestField>` (readonly DTO: `path` e.g. `company.mission`, `property`, `maps_to` ?string, `status`, `required` (bool\|`'when_signed'`), `type`, `label` translations, `placeholder` ?string, `usage` list<string>, `admin_location` string); `defaults(): array` (settings defaults per §2.6 rule P3-E); const `PROPERTY_MAP` (manifest path → property, or → an external target: `general.*` for GeneralSettings, `institution.primary.name`/`.website`/`.logo` for `university.name`/`university.website`/`university.logo`, `agreement.*` → the `AgreementSource` fields), const `USAGE` (property/target → list of SectionType values plus `footer` and `legal_privacy`), const `ADDITIONAL_FIELDS` (fields the platform needs that the manifest does not list, same DTO; Phase 3: `privacy.anpdp_reference`, §2.6), §2.6 |
| `CompanyProfile` | Core | placeholder-aware reader over `CompanyProfileSettings` + `GeneralSettings` + the primary institution: `text(string $property, ?string $locale = null): ?string`, `value(string $property): mixed`, `items(string $property, ?string $locale = null): list<array>` (resolved), `contact(): array{email:?string, phone:?string, address:?string, map_url:?string, press_email:?string}`, `social(): list<array{network:string,url:string}>` (only `SafeUrl` http/https values), `university(?string $locale = null): array{name: string, short_name: string\|null, url: string\|null, logo: string\|null}` (read from `Institution::primary()` inside `runUnrestricted`; `logo` = `logoUrl('card')`, null until uploaded; `url` through `SafeUrl`), `leadFaculty(?string $locale = null): ?array{name: string, short_name: string\|null}` (the faculty `university_lead_faculty_id`, loaded with `Faculty::withoutInstitutionScope()->where('institution_id', Institution::primaryId())`) |
| `SafeUrl` | Core | `static from(?string $url): ?string`: returns the value only when it is a site-relative path starting with `/` (not `//`) or `#`, or an absolute `http`/`https` URL (parsed with `parse_url`, scheme compared case-insensitively, control characters and whitespace refused); anything else (`javascript:`, `data:`, `vbscript:`, protocol-relative) → null. `static youtubeId(?string $url): ?string` (hosts `youtube.com`, `www.youtube.com`, `m.youtube.com`, `youtu.be`; 11-char id) |
| `SafeMarkdown` | Core | `static render(?string $markdown): ?string` = `Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false])` (league/commonmark 2.10 options); the **only** way any Markdown field reaches a page (`rich_text` body, `company_full_story`, FAQ answers, release changelogs) |
| `Agreements\AgreementSource` (interface) + `Agreements\AgreementSummary` (readonly DTO) + `Agreements\SettingsAgreementSource` | Core | P3-O. `current(?string $locale = null): ?AgreementSummary` (placeholder rule applied; null when no title survives); `requiredFields(): array<string, true\|'when_signed'>` (manifest path → rule); `rawValue(string $manifestPath): mixed` (stored value, unstripped, for `asr:content-check`). DTO: `title`, `status` (AgreementStatus), `type` (?AgreementType), `parties` list{name, represented_by}, `commitments` list{party, text, progress}, `objectives`, `reference`, `signedAt`, `startDate`, `endDate` (?CarbonImmutable), `signatories` list{party, name, title}. `SettingsAgreementSource` reads the `agreement_*` properties of `CompanyProfileSettings` |
| `Featured\FeaturedContent` + `Featured\FeaturedContentProvider` (interface) | Core | registry like `PublicStats::extend`: `extend(string $slot, class-string<FeaturedContentProvider> $provider): void`; `items(string $slot, string $locale, int $limit): list<array<string,mixed>>` (empty when no provider). Provider: `items(string $locale, int $limit): list<array<string,mixed>>`. Slots: `featured_now.events`, `featured_now.opportunities`, `featured_now.story`, `news_social.news`, `testimonials.reflections`. Phase 3 registers none; presenters ask it first (live), then showcase |
| `AppQrCode` | **stub** Core → **T4** | `static svg(string $url, int $size = 200): string` (stub returns `'<svg xmlns="http://www.w3.org/2000/svg"/>'`; T4 renders with bacon/bacon-qr-code like Fortify's `TwoFactorAuthenticatable`); used by T2 (`app_showcase`) and T4 (`app_download`) |
| `LocalizedRoutes` | Core | `static register(Closure $routes): void` (registers the closure's routes for ar/fr/en, §4.1); `static isPublicRoute(?Route $route): bool` (route has the `asr_public` default) |
| `LocalizedUrl` | Core | `route(string $name, array $params = [], ?Locale $locale = null): string` (public localized routes; `fr.`/`en.` prefixes); `page(PublicPageKey $key, ?Locale $l = null)`; `alternates(string $routeName, array $params = []): array<string,string>` (ar, fr, en, x-default); `localizeHref(string $href, Locale $l): string` (site-relative paths of public pages get the locale prefix; `/register`, `#anchor`, absolute URLs unchanged); `swap(string $url, Locale $l): string` (used by LocaleController) |
| `Modules` | Core | `available(string $feature): bool` = FeatureSettings flag on AND `config("asr.public_site.module_routes.$feature")` names an existing route (`Route::has`). Phase 3 map: all null (every module "coming soon") |
| `IconCatalog` | Core | `const NAMES` = the 49 Lucide names used by the content files (§10.5) + `circle-help` fallback; `options(): array<string,string>` for admin selects |
| `SiteImageCatalog` | Core | `entries(): array<string, array{group:string, default:string, width:int, height:int}>`; keys §9.4; `default` = `/images/site/<key with dots → dashes>.svg` |
| `ImageSource` | Core | readonly value object: `src`, `webpSrcset`, `avifSrcset`, `width`, `height`, `alt`; `static fromMedia(Media $m, string $alt): self` (srcsets from `getSrcset('webp'\|'avif')` with `data:` entries removed; never falls back to the original; null src when nothing is ready), `static fromAsset(string $path, int $w, int $h, string $alt): self`; `toArray(): array{src:string\|null, webp_srcset:string\|null, avif_srcset:string\|null, width:int\|null, height:int\|null, alt:string}`. **Never returns an original's URL** (originals are private): `src` = the largest `webp` conversion URL when generated, else null (callers then use the catalogue default) |
| `SiteImages` | Core | `get(string $key, ?string $alt = null): ImageSource` (uploaded media of `site_images` else catalogue default; unknown key → `InvalidArgumentException`) |
| `ContentVersion` | Core | cache key `asr.public_site.version`. `current(): int` = `Cache::rememberForever(key, fn () => (int) now()->timestamp)`; `bump(): void` = `Cache::add(key, (int) now()->timestamp)` (no TTL → stored forever) and, when the key already existed, `Cache::increment(key)`. Reason: the default store is `database`, whose `increment()` returns false on a missing key (verified `vendor/laravel/framework/src/Illuminate/Cache/DatabaseStore.php:244-298`); seeding with the timestamp means an evicted key jumps forward and never reuses an old version. Bumped on saved/deleted of PublicPage, PageSection, SiteImage, FaqItem, Testimonial, TeamMember, MediaMention, AppRelease, **P2** Organization, **P2** Institution, Faculty (lead faculty name), spatie `Media` whose `model_type` is one of these, after a section reorder (§9.2), and on `SettingsSaved` for groups `company_profile`, `public_site`, `general`, `branding`, `features`. Listeners are registered with string event names (`eloquent.saved: App\Models\PageSection`) so the provider never autoloads a model at boot |
| `Sections\SectionPresenter` (interface) | Core | `present(PageSection $section, SectionContext $context): ?SectionPayload` |
| `Sections\SectionPayload` | Core | readonly: `array $data`, `SectionSource $source`; `static live(array)`, `showcase(array)`, `static(array)`, `empty(array $data = [])` |
| `Sections\SectionContext` | Core | readonly: `PublicPageKey $page`, `Locale $locale`, `string $heroVariant` ('a'/'b'), `bool $preview`; helpers `text(mixed $translations): ?string` (LocalizedValue + placeholder rule; in preview a stripped leaf returns `__('website.preview.to_fill')`), `localized(mixed $translations): ?array{text: string, lang: string\|null}` (`lang` set only when the text came from another locale than the page's; presenters use it for long-form text — paragraphs, quotes, story, FAQ answers — and emit it as `<key>` + `<key>_lang`), `items(mixed $list): list<array>` (resolves every leaf), `href(?string $href): ?string` (`SafeUrl::from()` then `LocalizedUrl::localizeHref`; unsafe → null), `markdown(mixed $translations): ?string` (resolve then `SafeMarkdown::render`), `image(string $siteImageKey, ?string $alt = null): array` (SiteImages → toArray), `showcase(): ShowcaseRepository`, `featured(): FeaturedContent`, `stats(): StatsSnapshot` |
| `Sections\Presenters\FallbackPresenter` | Core | returns `SectionPayload::static(['content' => resolved content])` |
| `Sections\Presenters\<Studly>Presenter` | per §3.2 owner | one per SectionType; must not depend on the signed-in user (payloads are cached) |
| `Sections\SectionRegistry` | Core | `presenterFor(SectionType): SectionPresenter` (`class_exists` → container, else Fallback); `formFor(SectionType): class-string<SectionForm>`; `adminUrl(SectionType): ?string` (resource index used by preview hints) |
| `PublicPageBuilder` | Core | `build(PublicPageKey $key, Locale $locale, string $variant, bool $preview = false): array` → `['pageKey', 'sections', 'seo']` (§4.5); caches non-preview builds `asr.public_page.{version}.{key}.{locale}.{variant}` for `asr.public_site.page_cache_seconds` (300); the whole build (cached or preview) runs inside `runUnrestricted` (rule R1); the builder emits `heading_lang`/`intro_lang` when those came from another locale |
| `SiteChrome` | Core | `toArray(Request $request, string $locale): array` = shared prop `site` (§4.4); the request-independent part is computed inside `runUnrestricted` and cached per locale + content version for 300 s; `alternates`, `suggested_locale` and `analytics.consent` are computed per request |
| `Seo\SeoData` | Core | readonly DTO; `toArray()` shape §5.1 |
| `Seo\SeoBuilder` (interface) + `Seo\PageSeoBuilder` | interface Core; **stub** Core → **T6** | `forPage(PublicPage $page, array $sections, Locale $locale): SeoData`; `forLegal(LegalPageKey $key, Locale $locale): SeoData`; `forUtility(string $title, string $routeName, Locale $locale): SeoData` (noindex pages: fact sheet, newsletter status, preview) |
| `Seo\JsonLd` | **T6** | builders §5.3 |
| `Seo\OgImageRenderer` | **T6** | §5.4 |
| `Stats\PublicStats` (interface) + `Stats\CachedPublicStats` | interface + `StatsSnapshot` Core; implementation **stub** Core → **T6** | `snapshot(): StatsSnapshot`, `refresh(): StatsSnapshot`; `extend(PublicMetric $m, class-string<MetricProvider> $provider): void` (later modules register providers) |
| `Stats\StatsSnapshot` | Core | readonly; `metric(PublicMetric): ?int`, `metricSource(PublicMetric): string` (`live\|showcase\|unavailable`), `chart(PublicChart): array{source:string, series:list<array{key:string,label:string,value:int}>}`, `generatedAt(): CarbonImmutable`, `toArray(string $locale): array` (§6.3); the Core stub returns every metric/chart `unavailable` |
| `Stats\MetricProvider` (interface) | Core | `value(): ?int` |
| `Tracking\ConversionRecorder` (interface) + `Tracking\DatabaseConversionRecorder` | interface Core; **stub** (no-op) Core → **T6** | `record(ConversionEventType $type, Request $request, array $attributes = []): void` (attributes: page, placement, variant; no user id, P3-Q); never throws |
| `Tracking\HeroVariantResolver` (interface) + `Tracking\SettingsHeroVariantResolver` | interface Core; **stub** Core (returns `PublicSiteSettings.hero_active_variant` ?? 'a') → **T6** | `resolve(Request $request): string` |
| `Tracking\AnalyticsConsent` | Core | `fromRequest(Request): string` (`granted\|denied\|unset`; `Sec-GPC: 1` or `DNT: 1` ⇒ `denied`; cookie `asr_consent` = `<consent_version>:granted\|denied`, other versions ⇒ `unset`) |

Bindings (in `App\Providers\PublicSiteServiceProvider`, Core): `SeoBuilder → PageSeoBuilder`, `PublicStats → CachedPublicStats`
(singleton per request: `scoped`), `ConversionRecorder → DatabaseConversionRecorder`, `HeroVariantResolver → SettingsHeroVariantResolver`,
`AgreementSource → SettingsAgreementSource` (scoped), `FeaturedContent` (scoped). Owners replace the stub **bodies** without touching the provider.

**Rule R1 — public data is computed unrestricted (P3-M).** Phase 2 restricts every query on a `BelongsToInstitution` model as soon as a
user is authenticated (a student, teacher or institution admin of B, or a national admin switched to B), and the restriction is copied into
jobs dispatched from that request. Therefore these entry points wrap their whole body in
`app(CurrentInstitution::class)->runUnrestricted(fn () => …)`: `PublicPageBuilder::build()`, the cached part of `SiteChrome::toArray()`,
`CachedPublicStats::snapshot()`/`refresh()`, `PageSeoBuilder` (all three methods), `JsonLd` builders, `SitemapController`,
`OgImageRenderer`, `FactSheetController`, `PreviewController`, and `RefreshPublicStats::handle()` (the job is dispatched by the scheduler only,
never from a request). Presenters run inside the builder and must not open their own restricted context. Per-institution data names the
institution explicitly (`Institution::primaryId()`, `Faculty::withoutInstitutionScope()->where('institution_id', …)`). Platform-wide user
queries outside these entry points (contact notification recipients, the members metric) use `User::withoutInstitutionScope()`
(Phase 2 §7 "platform-wide invariants use unscoped queries"), each with a one-line PHPDoc saying why.

### 2.5 Config — `config/asr.php` additions (Core)

```php
'public_site' => [
    'showcase_environments' => ['local', 'demo'],
    'placeholder_environments' => ['local', 'testing'],   // P3-E: raw "[TO FILL" text only here; stripped everywhere else (demo included)
    'indexable' => env('ASR_SEO_INDEXABLE') === null ? null : (bool) env('ASR_SEO_INDEXABLE'), // null = production only
    'page_cache_seconds' => 300,
    'min_public_metric' => 1,           // metrics below this value are not shown publicly
    'module_routes' => ['community' => null, 'events' => null, 'initiatives' => null, 'projects' => null, 'incubator' => null,
        'talents' => null, 'academy' => null, 'messaging' => null, 'gamification' => null, 'partners' => null, 'news' => null,
        'agreements' => null, 'announcements' => null],
],
'images' => ['avif' => (bool) env('ASR_IMAGES_AVIF', true)],   // ignored (false) when the driver cannot write AVIF
'seo' => [
    'og_font_family' => env('ASR_OG_FONT', 'IBM Plex Sans Arabic'),
    'og_font_dir' => env('ASR_OG_FONT_DIR', resource_path('fonts/og')),   // holds fonts.conf + the committed brand WOFF files (§5.4)
],
'activity' => ['platform_logs' => ['settings', 'website', 'newsletter', 'engagement']],   // P3-L: entries always institution_id null
'tracking' => [
    'consent_cookie' => 'asr_consent', 'visitor_cookie' => 'asr_vid', 'variant_cookie' => 'asr_hv',
    'visitor_cookie_days' => 180, 'variant_cookie_days' => 30, 'consent_cookie_days' => 180,
    'bot_pattern' => '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|lighthouse|headless|curl|wget|python|monitor/i',
],
// privacy: add
'contact_consent_version' => '2026-11', 'newsletter_consent_version' => '2026-11', 'analytics_consent_version' => '2026-11',
'newsletter_confirmation_hours' => 48, 'newsletter_pending_days' => 7,
'contact_retention_days' => (int) env('ASR_CONTACT_RETENTION_DAYS', 365), 'contact_trash_days' => 30,
'conversion_retention_days' => 395,
'policy_updated_at' => '2026-11-18',   // shown as "last updated" on /privacy and /cookies (T6); change it with every notice change
// uploads: add
'site_image_max_kb' => 5120, 'photo_max_kb' => 3072, 'hero_video_max_kb' => 15360, 'report_max_kb' => 20480, 'apk_max_kb' => 102400,
```
`DemoUserSeeder::ENVIRONMENTS` becomes `['local', 'testing', 'demo']` (Core). Document `ASR_SEO_INDEXABLE`, `ASR_IMAGES_AVIF`,
`ASR_OG_FONT`, `ASR_OG_FONT_DIR`, `ASR_CONTACT_RETENTION_DAYS`, `MEDIA_MAX_FILE_SIZE` in `.env.example` (integrator).

**Upload ceiling (P3-P).** Measured today: `config/media-library.php:52` `max_file_size` = 10 MB (medialibrary throws `FileIsTooBig` above
it); Livewire's temporary upload rule defaults to `['required', 'file', 'max:12288']` because no `config/livewire.php` is published
(`vendor/livewire/livewire/src/Features/SupportFileUploads/FileUploadConfiguration.php:116`); WSL PHP has `upload_max_filesize` 20M and
`post_max_size` 25M. Core therefore:
- edits `config/media-library.php` (Edit-only): `'max_file_size' => (int) env('MEDIA_MAX_FILE_SIZE', 1024 * 1024 * 100)`;
- publishes `config/livewire.php` as a **full copy** of `vendor/livewire/livewire/config/livewire.php` (Laravel merges package config
  shallowly, so a partial `temporary_file_upload` array would drop its other keys) with only `temporary_file_upload.rules` =
  `['required', 'file', 'max:102400']` and `temporary_file_upload.max_upload_time` = 15 changed;
- every upload field keeps its own smaller `->maxSize(config('asr.uploads.<x>_max_kb'))` (Filament validates it with a translated message).
The integrator documents in `docs/development.md` and the deploy guide: PHP `upload_max_filesize` ≥ 110M and `post_max_size` ≥ 110M (local
`scripts/run php -d upload_max_filesize=110M -d post_max_size=110M artisan serve` for manual APK tests), nginx `client_max_body_size 110m`.
Automated tests use `UploadedFile::fake()` and do not depend on php.ini.

### 2.6 Settings — `app/Settings` (classes + `database/settings` migrations by Core; admin pages by T4/T6)

Rule P3-E for defaults: translatable text → `{ar,fr,en}` from the manifest (placeholders verbatim); non-translatable free text (`company_name_ar`,
`company_registration_number`, `agreement_reference`, `agreement_responsible_persons`) → manifest string; typed fields → `null`
(manifest placeholder becomes the admin hint); repeaters → manifest items. Defaults come from `CompanyProfileManifest::defaults()` so the
settings migration and `valueOrDefault()` share one source. Both classes extend `AsrSettings` (`resolveSafely`, `valueOrDefault`,
`translatedOrDefault`, `translated`).

**`CompanyProfileSettings`** (group `company_profile`; page `ManageCompanyProfileSettings`, T4)

| Property | Type | Manifest path | Usage (section types / footer) |
|---|---|---|---|
| `programme_name` | T | programme.name | footer, fact_sheet, JSON-LD |
| `programme_short_name` | string | programme.short_name | fact_sheet |
| `programme_description_short` / `_medium` / `_long` | T | programme.description_* | official_descriptions, fact_sheet, SEO defaults |
| `programme_concept` | list{title T, text T} | programme.concept_simple | asr_concept |
| `university_lead_faculty_id` | ?int (a faculty of the primary institution; default = the id of the faculty whose code is the manifest's `university.lead_faculty.code`, `FSECG`, looked up unscoped in the settings migration, else null) | university.lead_faculty | partnership, JSON-LD `department` |
| `company_name` | T | company.name | everywhere (required) |
| `company_name_ar` | ?string | company.name_ar | footer, story_timeline, official_descriptions |
| `company_legal_form` | T | company.legal_form | footer, story_timeline, official_descriptions (required) |
| `company_registration_number` | ?string | company.registration_number | footer, story_timeline |
| `company_founding_year` | ?int | company.founding_year | who_we_are, story_timeline, official_descriptions (required) |
| `company_headquarters` | T | company.headquarters | story_timeline, official_descriptions (required) |
| `company_tagline` | T | company.tagline | who_we_are, story_timeline |
| `company_summary` | T | company.summary | who_we_are, story_timeline, official_descriptions, fact_sheet (required) |
| `company_mission`, `company_vision` | T | company.mission / vision | who_we_are, mission_vision_values (required) |
| `company_values` | list{icon, title T, description T} (3–5) | company.values | who_we_are, mission_vision_values (required) |
| `company_founding_story` | T | company.founding_story | who_we_are, story_timeline (required) |
| `company_full_story` | T (Markdown) | company.full_story | story_timeline |
| `company_timeline` | list{date ?string, title T, description T} | company.timeline | story_timeline (required) |
| `company_awards` | list{year ?int, title T, issuer T, url ?string} | company.awards | story_timeline, official_descriptions |
| `company_website` | ?string | company.website | footer, story_timeline, official_descriptions |
| `agreement_title` | T | agreement.title | agreement (required) |
| `agreement_status` | ?string (AgreementStatus), default `proposed` | agreement.status | partnership, agreement (required) |
| `agreement_type` | ?string (AgreementType) | agreement.type | agreement |
| `agreement_parties` | list{name T, represented_by T} | agreement.parties | agreement |
| `agreement_commitments` | list{party string, text T, progress int 0–100} | agreement.commitments | agreement |
| `agreement_objectives` | T | agreement.objectives | agreement (required) |
| `agreement_reference` | ?string | agreement.reference_number | agreement |
| `agreement_signed_at`, `agreement_start_date`, `agreement_end_date` | ?string `Y-m-d` | agreement.* | partnership, agreement (signed_at/start required when status signed/active) |
| `agreement_signatories` | list{party string, name string, title T} | agreement.signatories | agreement (required when signed/active) |
| `agreement_responsible_persons` | ?string | agreement.responsible_persons | (admin only) |
| `contact_map_latitude`, `contact_map_longitude` | ?float | contact.map_coordinates | contact_details, footer |
| `contact_office_hours` | T | contact.office_hours | contact_details |
| `contact_response_time_note` | T | contact.response_time_note | contact_details (required) |
| `contact_press_email` | ?string | contact.press_email | contact_details (press), official_descriptions |
| `featured_video_url` | ?string (YouTube) | social_links.featured_youtube_video | news_social |
| `explainer_video_url` | ?string (YouTube) | social_links.explainer_video | how_it_works |
| `press_boilerplate_short` | T | press_kit.company_boilerplate_short | official_descriptions, fact_sheet (required) |
| `press_boilerplate_long` | T | press_kit.company_boilerplate_long | official_descriptions |
| `brand_colors` | list{token, hex, name T} | press_kit.brand_colors | brand_colors |
| `privacy_anpdp_reference` | ?string (typed → seeded null; hint "[TO FILL: ANPDP declaration/authorisation reference under Law 18-07]") | `privacy.anpdp_reference` (`CompanyProfileManifest::ADDITIONAL_FIELDS`, status to_fill, not required) | legal_privacy (`/privacy#law-18-07`) |

The `agreement_*` properties are read **only** through `AgreementSource` (P3-O); no presenter, JSON-LD builder or command reads them
directly. Phase 9 moves them to the agreements registry with a settings migration and rebinds the interface.

Manifest fields mapped to existing records are **not** duplicated (`CompanyProfileManifest::PROPERTY_MAP` targets):
- Phase 1 `GeneralSettings` (contact.email/phone/address, social_links.*), edited on its Phase 1 page (`general.contact_email` and
  `general.address` are required, used by `footer`);
- the Phase 2 primary institution: `university.name` → `institution.primary.name` (required; the institution's translatable name),
  `university.website` → `institution.primary.website` (typed, null + hint), `university.logo` → `institution.primary.logo` (media, optional;
  text fallback). Admin location in `docs/CONTENT_TO_FILL.md` and in content-check output: "Members → Institutions → Université de Ghardaïa".
Team placeholders are rows of `team_members` (§12); the agreement document and team press photos are deferred (listed in the doc as
"Phase 9" / "press_photos section").

**`PublicSiteSettings`** (group `public_site`; page `ManagePublicSiteSettings`, T6)

| Property | Type | Default |
|---|---|---|
| `default_meta_description` | T | `landing-copy.json > seo.home.description` |
| (no OG path property) | — | the default OG image is the site image `og.default` (uploadable, re-encoded, `og` conversion), so no raw file is ever served |
| `indexable` | bool | true (effective only where `asr.public_site.indexable` allows) |
| `analytics_enabled` | bool | true |
| `hero_experiment_mode` | string (HeroExperimentMode) | `single` |
| `hero_active_variant` | string `a`/`b` | `a` |
| `play_store_url` | ?string (`url:http,https`, host `play.google.com`) | null |
| `footer_about` | T | `landing-copy.json > footer.about` |
| `footer_partnership` | T | `landing-copy.json > footer.partnership` |

---

## 3. Section system

### 3.1 Rules
- A page renders its **visible** sections ordered by `sort_order`. Preview renders all sections (hidden ones flagged).
- Pinned types (`hero`) keep `sort_order` 0, cannot be moved, hidden or deleted; after every reorder the relation manager renormalises
  (pinned → 0, others → 1..n in the submitted order, §9.2), so a crafted Livewire call can never move the hero. Non-repeatable types appear
  at most once per page (validated by the add action and `PageSectionPolicy::create`); `rich_text` is the only repeatable type.
- Anchors are unique per page (unique index). `SectionType::defaultAnchor()` is the kebab of the value; for a repeatable type the add
  action appends `-2`, `-3`… to the first free anchor; `GenericSectionForm` validates `anchor` (slug) with `Rule::unique('page_sections',
  'anchor')->where('public_page_id', …)->ignore($record)` through `->unique(modifyRuleUsing: …)`.
- Columns `heading`, `intro`, `seo_summary` are generic (Core form); `content` holds the type's CMS keys (table below), `options`
  its non-translatable settings. Every translatable leaf is `{ar,fr,en}` (ar required in forms, others fall back to ar).
- `seo_summary` (≤ 160 chars per locale) is the section's own SEO text: used in the page's JSON-LD `hasPart` (`WebPageElement` with
  `name` = heading, `description` = seo_summary, `cssSelector` = `#<anchor>`) and as the page meta description fallback for the first
  section that has one. It is not hidden text on the page.
- UI chrome strings (button labels, aria labels, empty states, form labels, errors) are **not** CMS content: they live in the owner's
  vue-i18n namespace, copied verbatim from the content files (§11).
- Hrefs stored in content are site-relative (`/for-students`, `/register`, `#apply`) or absolute http/https; presenters pass **every**
  admin-entered URL (section hrefs such as `cta_href`, `primary_href`, `more_href`; media mention `url`; `linkedin_url`; award and company
  URLs; `play_store_url`) through `SectionContext::href()` / `SafeUrl::from()`, so `javascript:`/`data:` values become null before Vue's
  `:href` (Vue does not block them). Forms validate them too (§9.3). Video URLs render only through `VideoFacade` with an id from
  `SafeUrl::youtubeId()`. Markdown renders only through `SafeMarkdown` (`SectionContext::markdown()`); no component uses `v-html` on any
  other value.
- Long-form translatable text that fell back to another locale carries `<key>_lang` (§2.4 `SectionContext::localized()`); components and
  `SectionShell` then set `lang` and `dir` on that element (WCAG 3.1.2).
- Icons stored in content are Lucide names from `IconCatalog::NAMES`; images are site image keys (`placeholder.<key>`, …).

### 3.2 Section types (owner, pages, CMS content keys, data sources)

Legend — Source: where the landing-copy object comes from (`LC` = `landing-copy.json`, `FA` = `for-audiences.json`, `CP` = company profile).
`heading`/`intro` columns are seeded from the object's `heading`/`intro`; `content.eyebrow` from `eyebrow`.

| Type (value) | Owner | Pages (default) | Seed source | CMS `content` keys (besides `eyebrow`) | `options` | Data source |
|---|---|---|---|---|---|---|
| `hero` (pinned, not hideable; media `video`, `poster`, `captions`, `images`) | T2 | home | LC.hero | `variants.{a,b}.{headline, explanation, primary_cta}` (b.headline ← `headline_variant_b`, other b fields = a), `promise`, `primary_cta_signed_in`, `secondary_cta`, `secondary_cta_prerelease`, `video_label` | `show_counters` true, `counter_metrics` [members, verified_hours, initiatives_completed, partners], `mockup_screens` [feed, qr_ticket, hours_logging] | PublicStats, AppRelease, SiteImages `hero.poster`, `app.screen.*`, `CompanyProfile::university()` (name as text, logo when uploaded) |
| `who_we_are` | T2 | home | LC.who_we_are | `mission_label`, `vision_label`, `values_heading`, `story_heading`, `about_link` | — | CP company_* |
| `partnership` | T2 | home | LC.partnership | `diagram_label`, `parties.{faculty,algeriansor,students}.{name, role, detail, icon}`, `agreement_label`, `agreement_link` | `show_agreement_badge` true | `AgreementSource::current()` (status, signed date), `CompanyProfile::university()`, `leadFaculty()` |
| `feature_tour` | T2 | home, for_students, for_teachers | LC.feature_tour | `tablist_label`, `tabs[]{key, feature_flag, icon, href, label, title, bullets[]}` | `tab_keys` (null = all; for_students [community, events, initiatives_hours, projects_srfp, mfi, talents, badges_certificates]; for_teachers [community, events, initiatives_hours, projects_srfp, academy, messages]) | Modules::available, SiteImages `feature.<key>.web/app` |
| `audiences` | T2 | home | LC.audiences | `cards[]{key, icon, image, title, value, cta, cta_href, more_href}` | — | SiteImages |
| `how_it_works` | T2 | home, for_* (steps) | LC.how_it_works / FA.<a>.steps | `steps[]{key, icon, title, text}`, `video_heading` | `show_video` (home true, for_* false) | CP explainer_video_url, SiteImages `how_it_works.video_poster` |
| `live_impact` | T2 | home, impact | LC.impact | — | `metrics` (home [members, verified_hours, initiatives_completed, beneficiaries, partners]; impact: all), `charts` (all three), `show_report_link` (home true) | PublicStats |
| `featured_now` | T2 | home | LC.featured_now | — | `show_events`, `show_opportunities`, `show_story` (true), `limit` 3 | `FeaturedContent` slots `featured_now.*` (live, Phases 7/10/12) → showcase events/initiatives/impact-stories |
| `app_showcase` | T2 | home, app | LC.app_showcase | `screens[]{key, label}`, `advantages_heading`, `advantages[]{key, icon, title, text}`, `prerelease.{badge, heading, text, cta}` | — | AppRelease, PublicSiteSettings.play_store_url, SiteImages `app.screen.*`, `AppQrCode::svg()` (stub by Core, body by T4) |
| `final_cta` | T2 | every page | LC.final_cta / FA.<a>.cta | `text`, `join`, `download`, `download_prerelease`, `contact`, `primary_href`, `secondary_label`, `secondary_href` (LC: primary_href `/register`, secondary_* null; FA: `join` ← button, `primary_href` ← button_href, `secondary_label` ← secondary, `secondary_href` ← secondary_href, download/contact null → not rendered) | — | AppRelease |
| `values_block` | T2 | home (hidden), about | LC.pages.about.sections.values_block | — | — | `database/data/values.json` |
| `pillars` | T2 | about | LC.pillars | `items[]{key, code, icon, href, feature_flag, name, value}` | — | Modules::available |
| `page_hero` | T2 | every page except home | LC.pages.<page>.heading/intro; FA.<a>.hero (`headline` → heading column) | `primary_cta`, `primary_href`, `secondary_cta`, `secondary_href`, `image`, `note` (← FA teachers `approval_note`) | — | SiteImages |
| `use_cases` | T2 | for_* | FA.<a>.use_cases | `items[]{key, icon, image, cause, title, text}` | — | SiteImages, Cause names |
| `benefits` | T2 | for_* | FA.<a>.benefits | `items[]{key, icon, title, text}` | — | — |
| `rich_text` (repeatable) | T2 | impact (method) | LC.pages.impact.method_heading/method_text | `body` (Markdown T, rendered with `SafeMarkdown::render`) | — | — |
| `testimonials` | T3 | home, for_* | LC.testimonials / FA.<a>.testimonials.heading | — | `audiences` (home null; for_students [student, alumni]; for_teachers [teacher]; for_partners [partner]), `limit` 6, `show_consent_note` true | Testimonial approved (+ `FeaturedContent` slot `testimonials.reflections`, Phase 4) → showcase testimonials.json |
| `partners` | T3 | home, about, for_partners | LC.partners | — | `tiers` (all `PartnerTier` values), `show_agreements` true, `show_become_partner` true | **P2** `Organization::public()->ordered()` grouped by `tier` (groups ordered by `PartnerTier::rank()`), logo = `logoUrl('card')` else monogram tile → showcase partners.json (tier mapping §2.1) + agreements.json; "become a partner" links to `partners.apply.create` or `#apply` on for_partners |
| `team` (seeded hidden on home) | T3 | home, about | LC.team | — | `groups` [community, university] | TeamMember published |
| `media_mentions` | T3 | home | LC.media | — | `limit` 6 | MediaMention published → showcase media-mentions.json |
| `faq` | T3 | home, app, for_*, contact | LC.faq | — | `categories` (home null = all; app [app]; for_students [students]; for_teachers [teachers]; for_partners [partners]; contact [general, privacy]), `show_more_link` true | FaqItem published (answers via `SafeMarkdown`) |
| `story_timeline` | T4 | about | LC.pages.about.sections.story/timeline | `story_heading`, `timeline_heading` | — | CP company_* (`company_full_story` via `SafeMarkdown`), `CompanyProfile::university()` |
| `mission_vision_values` | T4 | about | LC.pages.about.sections.mission_vision_values + LC.who_we_are labels | `mission_label`, `vision_label`, `values_heading` | — | CP |
| `asr_concept` | T4 | about | LC.pages.about.sections.concept | — | — | CP programme_concept |
| `agreement` | T4 | about | LC.pages.about.sections.agreement | `link_label` | — | `AgreementSource::current()` |
| `app_download` | T4 | app | LC.pages.app (heading only) | — | — | AppRelease, play_store_url, QR (bacon) |
| `install_guide` | T4 | app | LC.pages.app.install_heading/install_steps | `steps[]{key, title, text}` | — | SiteImages `install.<key>` |
| `app_requirements` | T4 | app | LC.pages.app.requirements_heading/requirements | `items[]` (T) | — | AppRelease.min_android |
| `app_permissions` | T4 | app | LC.pages.app.permissions_* | `items[]{key, icon, title, text}`, `note` | — | — |
| `app_releases` | T4 | app | LC.pages.app.changelog_heading | — | `limit` 10 | AppRelease published (version, date, size, changelog, sha256) |
| `app_troubleshooting` | T4 | app | LC.pages.app.troubleshooting_* | `items[]{question, answer}` | — | — |
| `impact_reports` (media `reports`) | T4 | impact | LC.pages.impact.reports_heading | — | — | section media |
| `brand_assets` | T4 | media_kit | LC.pages.media_kit.logos | `usage_note` (← logo_usage) | — | BrandAssets, `CompanyProfile::university()` logo (display only, no download of the university's logo) |
| `brand_colors` | T4 | media_kit | LC.pages.media_kit.colors | — | — | CP brand_colors + BrandingSettings anchors |
| `official_descriptions` | T4 | media_kit | LC.pages.media_kit.descriptions | — | — | CP programme_description_*, press_boilerplate_*, company facts |
| `press_photos` (media `photos`) | T4 | media_kit | LC.pages.media_kit.team_photos | — | — | section media |
| `fact_sheet` | T4 | media_kit | LC.pages.media_kit.fact_sheet | — | — | PublicStats, route `media-kit.fact-sheet` |
| `contact_form` | T5 | contact | LC.pages.contact (heading/intro) | — | `categories` (all) | — |
| `contact_details` | T5 | contact, media_kit (press) | LC.pages.contact.map_heading/social_heading | `map_heading`, `social_heading` | `press` (media_kit true) | CompanyProfile::contact()/social(), SiteImages `contact.map` |
| `news_social` | T5 | home | LC.news + LC.newsletter + LC.social | `newsletter_heading`, `newsletter_intro`, `social_heading`, `social_intro` | `news_limit` 3, `show_latest_video` true | `FeaturedContent` slot `news_social.news` (live, Phase 9) → showcase news.json, GeneralSettings social, CP featured_video_url (manual) |
| `newsletter_signup` | T5 | none by default (addable on every page) | LC.newsletter heading/intro | — | `source` | — |
| `partner_application_form` | T5 | for_partners (anchor `apply`) | FA.partners.form heading/intro | — | — | **P2** props (§8.3), posts to `partners.apply.store` |

`SectionType::allowedPages()` = the pages listed above plus `rich_text`, `final_cta`, `newsletter_signup`, `faq` allowed on every page.

### 3.3 Default sections per page (seeded order; `PublicPageKey::defaultSections()`)
- **home** (16 + footer = the 17 of #2 §3.20.B): hero, who_we_are, partnership, feature_tour, audiences, how_it_works, live_impact,
  featured_now, app_showcase, testimonials, partners, team (hidden), media_mentions, news_social, faq, final_cta; then values_block (hidden).
- **about**: page_hero, asr_concept, story_timeline, mission_vision_values, pillars, team, partners, agreement, values_block, final_cta.
- **app**: page_hero, app_download, app_showcase, install_guide, app_requirements, app_permissions, app_releases, app_troubleshooting, faq, final_cta.
- **for_students / for_teachers**: page_hero, use_cases, benefits, how_it_works, feature_tour, testimonials, faq, final_cta.
- **for_partners**: page_hero, use_cases, benefits, how_it_works, partners, testimonials, partner_application_form, faq, final_cta.
- **impact**: page_hero, live_impact, rich_text (method), impact_reports, final_cta.
- **media_kit**: page_hero, official_descriptions, brand_assets, brand_colors, press_photos, fact_sheet, contact_details (press).
- **contact**: page_hero, contact_form, contact_details, faq.

### 3.4 Source and empty-state rule (every presenter)
1. Live data exists → `SectionPayload::live(...)`.
2. Else, if the type has a showcase dataset and `PublicSiteMode::showcaseEnabled()` → `SectionPayload::showcase(...)` (the Vue section shows
   `ui.demo_badge` + `ui.demo_notice`; showcase items are never links to non-existent pages).
3. Else → `SectionPayload::empty()`; the builder drops it when `empty_behaviour = hide` (unless preview), otherwise the component renders its
   empty-state text (owner namespace) with a next action (subscribe, contact, register). Seeded `empty_behaviour`: `empty_state` for
   live_impact, featured_now, news_social, testimonials, partners; `hide` for team, media_mentions, faq, impact_reports, press_photos,
   app_releases; others `hide` (static content always has data).
4. Static sections (CMS content only) → `SectionPayload::static(...)`; if every required field resolves to null (placeholders in production),
   return null.
5. Metrics: a metric whose value is null or `< asr.public_site.min_public_metric` is omitted; a chart with fewer than 2 points is omitted.
6. Preview adds `admin_hint` (translated `website.hints.<type>`) and `admin_url` (registry) to empty/hidden sections.

### 3.5 Payload shapes consumed across tracks
- Section array (builder output, every type): `{id: uuid, type, anchor, eyebrow: ?string, heading: ?string, heading_lang?: string,
  intro: ?string, intro_lang?: string, source: 'live'|'showcase'|'static'|'empty', empty_behaviour, data: object, hidden?: bool,
  admin_hint?: string, admin_url?: string}` (`*_lang` present only when the text fell back to another locale).
- `data` of each type is defined by its owner in the Vue component's `defineProps` type and documented in the presenter PHPDoc
  (`@return array{...}`); no other track reads it, except the hero variant handling done by Core (`SectionContext::$heroVariant`) and SEO (T6
  reads the database, never section payloads).

---

## 4. Routing, locale, controllers, props (Core)

### 4.1 Routes (`routes/web.php`; Core writes all of them; tracks never edit this file)
Localized group, registered by `App\Support\PublicSite\LocalizedRoutes::register(Closure $routes)` three times: ar (no prefix, names as
below), fr (prefix `fr`, names `fr.<name>`), en (prefix `en`, names `en.<name>`); route default `asr_public` = true; middleware
`public.locale:<code>`; the ar group runs `public.preferred-locale` **before** `public.locale` (otherwise the visit itself would become the
"explicit" Arabic choice).

| Method, path | Name | Controller (owner) |
|---|---|---|
| GET `/` | `home` | `PublicSite\PublicPageController` (Core), route default `page` = home |
| GET `/about`, `/app`, `/for-students`, `/for-teachers`, `/for-partners`, `/impact`, `/media-kit`, `/contact` | `about`, `app`, `for-students`, `for-teachers`, `for-partners`, `impact`, `media-kit`, `contact` | same, default `page` |
| GET `/media-kit/fact-sheet` | `media-kit.fact-sheet` | `PublicSite\FactSheetController` (stub Core → T4) |
| GET `/privacy`, `/terms`, `/cookies` | `privacy`, `terms`, `cookies` | `PublicSite\LegalPageController` (Core moves the Phase 1 closures; T6 owns the Vue pages) |

Not localized:

| Method, path | Name | Middleware | Controller (owner) |
|---|---|---|---|
| POST `/contact` | `contact.store` | `throttle:contact` | `PublicSite\ContactMessageController@store` (stub Core → T5), request `App\Http\Requests\PublicSite\StoreContactMessageRequest` |
| POST `/newsletter` | `newsletter.subscribe` | `throttle:newsletter` | `PublicSite\NewsletterController@subscribe` (stub → T5), request `SubscribeNewsletterRequest` |
| GET `/newsletter/confirm/{subscriber}` | `newsletter.confirm` | `signed` + `missing()` → invalid page | `NewsletterController@confirm` |
| GET `/newsletter/unsubscribe/{subscriber}` | `newsletter.unsubscribe` | `signed` + `missing()` | `NewsletterController@showUnsubscribe` |
| POST `/newsletter/unsubscribe/{subscriber}` | `newsletter.unsubscribe.store` | `signed` + `missing()`; **excluded from CSRF** (the signature is the protection; RFC 8058 one-click POSTs from mail clients carry no token) | `NewsletterController@unsubscribe` (also RFC 8058 one-click target for Phase 9) |
| GET `/app/download` | `app.download` | `throttle:downloads` | `PublicSite\AppDownloadController` (stub → T4) |
| POST `/_t` | `tracking.store` | `throttle:tracking` | `PublicSite\TrackConversionController` (stub → T6), request `TrackConversionRequest`. Path `/_t`, not `/t`: a robots `Disallow: /t` would also block `/terms` (prefix match) |
| GET `/sitemap.xml` | `sitemap` | — | `PublicSite\SitemapController` (stub → T6) |
| GET `/robots.txt` | `robots` | — | `PublicSite\RobotsController` (stub → T6); the integrator deletes `public/robots.txt` |
| GET `/og/{locale}/{page}.png` | `og.image` | `throttle:og` | `PublicSite\OgImageController` (stub → T6); `page` ∈ PublicPageKey ∪ LegalPageKey values |
| GET `/preview/{page}` | `public.preview` | `auth`, `signed` | `PublicSite\PreviewController` (Core; T4 builds the admin side); query `locale`, `variant` |
| GET/POST `/partners/apply` | `partners.apply.create` / `partners.apply.store` | (Phase 2, unchanged) | Phase 2 `PartnerApplicationController` (§1); Phase 3 adds no partner route |

Controllers live in `app/Http/Controllers/PublicSite/`. Form Requests in `app/Http/Requests/PublicSite/` (stubs with `authorize(): true` and
empty `rules()` by Core; owners fill them).

### 4.2 Middleware (Core)
- `App\Http\Middleware\UseRouteLocale` (alias `public.locale`, parameter = locale code): sets app + Carbon locale like `SetLocale`; before
  writing anything it computes `suggested_locale` (the `Accept-Language` best match when it differs from the URL locale **and** the session
  held no locale yet) and stores it as request attribute `asr.suggested_locale`; then, for guests, stores the code in session
  `SetLocale::SESSION_KEY`; never writes a member's preference.
- `App\Http\Middleware\RedirectToPreferredLocale` (alias `public.preferred-locale`): GET/HEAD only, not Inertia partial reloads, not
  `preview`; if the explicit preference (impersonation session choice → member locale → session locale) is fr/en, 302 to the same path with
  the prefix and the query string kept. No preference → no redirect.
- `App\Http\Middleware\AddRobotsTag` (appended to the web group after `HandleInertiaRequests`): `X-Robots-Tag: noindex, nofollow` on every
  web response unless the route is a localized public page or legal page **and** `PublicSiteMode::indexable()` and (for builder pages) the
  page's `is_indexable`. Filament panels do not run the `web` group, so Core also adds `AddRobotsTag` to the panel middleware list in
  `App\Filament\Concerns\ConfiguresAsrPanel` (Edit-only, appended to the existing `->middleware([...])` array); every panel response is
  then noindex.
- `bootstrap/app.php`: aliases above, web append `AddRobotsTag`, `$middleware->encryptCookies(except: ['asr_consent'])` and
  `$middleware->preventRequestForgery(except: ['newsletter/unsubscribe/*'])` (verified:
  `Illuminate\Foundation\Configuration\Middleware::encryptCookies(array $except = [])` line 650 and
  `preventRequestForgery(array $except = [], bool $originOnly = false, bool $allowSameSite = false)` line 665; if the merged
  `bootstrap/app.php` already calls `preventRequestForgery`/`validateCsrfTokens`, add the path to that call instead of a second call).
- `LocaleController` (Core edit): the redirect target goes through `LocalizedUrl::swap($url, $locale)` when it is a localized public page.

### 4.3 Rate limiters (`PublicSiteServiceProvider::boot`, Core; verified `Limit::perMinute/perHour/perDay`)
`contact`: 3/min and 20/day by IP; `newsletter`: 5/min by IP and 3/hour by lower-cased email; `tracking`: 120/min by IP (excess → 204, silently
dropped); `downloads`: 20/min by IP; `og`: 60/min by IP, applied only when the request is a cache miss for an unknown key (the controller
serves known page × locale keys without the limiter, §5.4). Form limiters respond with a redirect back and a validation error
`__('engagement.errors.rate_limited')` (ADR-032 pattern). Core creates `lang/{ar,fr,en}/engagement.php` as a stub holding only
`errors.rate_limited` (ar «محاولات كثيرة متتالية. أعيدوا المحاولة بعد قليل.», fr «Trop de tentatives. Réessayez dans quelques instants.»,
en «Too many attempts. Please try again shortly.», copied from `FA.partners.form.errors.rate_limited`); T5 owns the file from stage 2.

### 4.4 Shared prop `site` (HandleInertiaRequests, Core; lazy closure; `SiteChrome::toArray`)
```ts
site: {
  demo: boolean;                        // showcase enabled (shows the demo ribbon)
  indexable: boolean;
  urls: Record<'home'|'about'|'app'|'for_students'|'for_teachers'|'for_partners'|'impact'|'media_kit'|'contact'|'privacy'|'terms'|'cookies'|'fact_sheet'|'register'|'login', string>; // current locale
  alternates: Partial<Record<'ar'|'fr'|'en', string>>;  // current page in each locale (empty off public pages)
  suggested_locale: 'ar'|'fr'|'en'|null;  // T1 shows a dismissible "this page exists in …" link to locale.switch (dismissal kept in localStorage)
  nav: { key: 'about'|'for_students'|'for_teachers'|'for_partners'|'impact'|'app'|'contact'; url: string }[];
  module_nav: { key: 'community'|'events'|'initiatives'|'projects'|'incubator'|'talents'|'academy'|'partners'|'news'|'agreements'|'announcements';
                url: string }[];            // only modules where Modules::available() (empty in Phase 3); T1 renders them after `nav`
  contact: { email: string|null; phone: string|null; address: string|null; map_url: string|null };
  social: { network: 'email'|'youtube'|'facebook'|'x'|'instagram'|'tiktok'; url: string }[];
  company: { name: string; legal_form: string|null; registration_number: string|null; website: string|null;
             university: { name: string; short_name: string|null; url: string|null; logo: string|null } };  // CompanyProfile::university()
  footer: { about: string|null; partnership: string|null };
  app: { status: 'prerelease'|'available'; download_url: string|null; version: string|null; size_bytes: number|null;
         updated_at: string|null; play_store_url: string|null };
  features: Record<string, boolean>;     // FeatureSettings
  modules: Record<string, boolean>;      // Modules::available per feature
  analytics: { enabled: boolean; consent: 'granted'|'denied'|'unset'; consent_cookie: string; consent_version: string; consent_days: number };
}
```
`map_url` = `https://www.openstreetmap.org/?mlat=<lat>&mlon=<lng>#map=17/<lat>/<lng>` when coordinates are set (a plain link). Placeholder rule
applies; every URL passes `SafeUrl`. The module route map (`asr.public_site.module_routes`) gives `module_nav` its URLs (all null in Phase 3).
`types/index.d.ts` gains `site: SharedSite` in `SharedProps` (type in `types/public.d.ts`).

### 4.5 Public page response
`PublicPageController` resolves the page key from the route default, the variant through `HeroVariantResolver` (home only; else 'a'), then
`Inertia::render('public/Page', PublicPageBuilder::build(...))` with props (ADR-032 camelCase top level):
`pageKey: string`, `sections: Section[]`, `seo: SeoData`, `preview: null | { variant: 'a'|'b'; locale: string; hidden_count: number }`.
`PreviewController` authorizes `update` on the `PublicPage` (`PublicPagePolicy`), sets the locale from `?locale`, renders the same component
uncached with `preview` set, and the response is `noindex`. Legal pages render `legal/Privacy|Terms|Cookies` with their Phase 1 props plus
`seo` and `privacy: { updated_at: string; retention: { contact_days: number; contact_trash_days: number; newsletter_pending_days: number;
newsletter_confirmation_hours: number; conversion_days: number; visitor_cookie_days: number; variant_cookie_days: number;
consent_cookie_days: number }; anpdp_reference: string|null; controller: { name: string; email: string|null; address: string|null } }`
(values from `config('asr.privacy.*')`, `config('asr.tracking.*')`, `CompanyProfile`; `controller` = the University of Ghardaïa — name from
`CompanyProfile::university()`, e-mail/address from GeneralSettings — as the consent texts of the content files already state; placeholder
rule applies; Core passes them from
`LegalPageController`, T6 renders them, §10.8). Errors: unknown page row → 404 (seeder guarantees rows).

---

## 5. SEO (T6 unless marked)

### 5.1 `SeoData::toArray()` (Core DTO)
```ts
{ title: string;                    // without the site name; the client/SSR title template appends " · <short_name>"
  description: string|null; canonical: string; robots: 'index,follow'|'noindex,nofollow';
  alternates: { hreflang: 'ar'|'fr'|'en'|'x-default'; href: string }[];
  og: { type: 'website'|'article'; title: string; description: string|null; url: string; site_name: string;
        locale: 'ar_DZ'|'fr_DZ'|'en_US'; locale_alternates: string[];
        image: { url: string; width: number; height: number; alt: string } };
  twitter: { card: 'summary_large_image' };
  json_ld: string|null }            // JSON text of {"@context":"https://schema.org","@graph":[…]}, encoded with JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES
```
Title/description: `public_pages.meta_title/meta_description` (seeded from `LC.seo.<page>`) in the **current locale only** → for home the
title is used as is. When the current locale's value is empty or a placeholder, fall back to the first section `seo_summary` of that locale,
then `PublicSiteSettings.default_meta_description` of that locale, then the translated page name (`seo.pages.<key>`); never to another
locale's meta (duplicate content across the hreflang set). Canonical = the current locale URL without query. `x-default` → Arabic URL.
`og.image.url`: the page's uploaded `og_image` (`og` conversion) → else the cached generated file URL when it exists (direct public URL, no
redirect) → else `route('og.image', …)` (renders on first hit) → the `og.default` site image when rendering is unavailable.

### 5.2 `<SeoHead>` (`resources/js/components/seo/SeoHead.vue`, stub Core → T6)
Props `{ seo: SeoData }`. Renders inside Inertia `<Head :title="seo.title">`: `meta name=description`, `link rel=canonical`, one
`link rel=alternate hreflang` per alternate, `meta name=robots`, OG and Twitter metas (each with a `head-key`), and the JSON-LD as
`h('script', { type: 'application/ld+json', 'head-key': 'json-ld' }, seo.json_ld)` from a render function (Inertia's head renderer emits
string children verbatim — `node_modules/@inertiajs/vue3/dist/index.esm.js` `renderTagChildren` — and Vue templates drop `<script>` tags).
`public/Page.vue` and the legal/utility pages render `<SeoHead :seo="seo" />`.

### 5.3 JSON-LD (`App\Support\PublicSite\Seo\JsonLd`)
`organization()` (ALGERIANSOR COMMUNITY: name, alternateName when `company_name_ar` filled, url, logo absolute PNG, sameAs = filled social
links, contactPoint with email when filled, foundingDate when year filled; `parentOrganization` never invented), `educationalOrganization()`
(`CollegeOrUniversity` from `CompanyProfile::university()`: name, url when filled, logo when uploaded, `department` = `leadFaculty()` name),
`webSite()`, `webPage(PublicPage, sections)`
(type from `schemaType()`, `inLanguage`, `isPartOf`, `hasPart` from `seo_summary`), `breadcrumbs(PublicPage)`, `faqPage(Collection<FaqItem>)`
emitted **only on the canonical page of each category** (Google: mark up one instance): `FaqCategory::canonicalPage(): PublicPageKey`
(Core; General and Privacy → home, App → app, Students → for_students, Teachers → for_teachers, Partners → for_partners); a page's FAQPage
contains the published items of its visible faq section whose category's canonical page is that page; no item appears in two pages' JSON-LD
(contact emits none), `mobileApplication(AppRelease)` (only on `/app`
with a current release: operatingSystem "Android 8.0+", applicationCategory "EducationalApplication", softwareVersion, fileSize, downloadUrl,
datePublished, offers price 0 DZD), `event(array)` and `newsArticle(array)` (unit-tested now, wired by Phases 7/9). Rules: never emit a
property that is null or contains a placeholder; never emit showcase data.

### 5.4 OG images (`OgImageRenderer`, `OgImageController`)
1200×630 PNG: sand-50 background, low-opacity zellige pattern, primary-600 band, ALGERIANSOR logo (BrandAssets PNG), page title (and
the site name) set with Imagick `pango:` markup using `config('asr.seo.og_font_family')`, RTL for ar.
- **Fonts**: the server has no Arabic brand font (WSL fontconfig only has DejaVu Sans for Arabic; `@fontsource` ships only woff/woff2, no
  TTF). T6 copies `ibm-plex-sans-arabic-arabic-700-normal.woff` and `ibm-plex-sans-arabic-latin-700-normal.woff` from
  `node_modules/@fontsource/ibm-plex-sans-arabic/files/` into `config('asr.seo.og_font_dir')` (default `resources/fonts/og/`, committed with
  the font's OFL licence text) and writes `resources/fonts/og/fonts.conf` (`<dir prefix="relative">.</dir>`, `<cachedir>` under
  `storage/framework/fontconfig`). FreeType reads WOFF 1.0. The renderer sets `putenv('FONTCONFIG_FILE=<dir>/fonts.conf')` before creating the
  Imagick object.
- **Arabic probe**: once per deploy (cached forever under `asr.og.arabic_ok.<font files hash>`), render the string «بيت» and the string
  `"\u{E000}\u{E000}\u{E000}"` (private-use code points, always tofu) at the same size; if the two images have the same signature
  (`Imagick::getImageSignature()`), Arabic glyphs are missing → use the static fallback chain.
- **Escaping**: every admin-entered text is escaped with `htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8')` before it enters Pango
  markup.
- **Caching**: files on the public disk at `og/{locale}/{page}-{hash}.png` (hash of title + palette + logo mtime + font hash). `SeoData` points
  at the cached file URL directly when it exists (§5.1); the controller renders only on a miss and then redirects (302) to the file; requests
  for a known page × locale key bypass the `og` limiter (crawlers share IPs and arrive in bursts), unknown keys 404.
- **Fallback chain** (PANGO missing — `Imagick::queryFormats('PANGO')` empty — or the probe fails): the page's uploaded `og_image`, then the
  `og.default` site image (`og` conversion), then `public/images/site/og-default.png`. A page's uploaded `og_image` always wins. Optional
  command `asr:og-images` pre-renders all pages × locales.

### 5.5 Sitemap and robots
- `GET /sitemap.xml`: every PublicPageKey (only `is_indexable` pages) and LegalPageKey in the three locales, `<lastmod>` = latest `updated_at`
  of the page and its sections, `<xhtml:link rel="alternate" hreflang>` for ar/fr/en/x-default, `changefreq`/`priority` from the enum;
  `Content-Type: application/xml`; cached 1 h per content version. Fact sheet and utility pages excluded.
- `GET /robots.txt` (`text/plain`): indexable → `User-agent: *`, `Allow: /`, then one `Disallow:` per entry of
  `/admin/`, `/admin$`, `/teacher/`, `/teacher$`, `/student/`, `/student$`, `/partner/`, `/partner$` (trailing slash + `$` so `/partners/…`
  and a future `/partners` directory stay crawlable), `/preview/`, `/_t`, `/login`, `/register`, `/forgot-password`, `/reset-password`,
  `/two-factor-challenge`, `/email/`, `/user/`, `/account`, `/dashboard`, `/newsletter/`, `/locale/`, `/livewire`, then
  `Sitemap: <absolute sitemap URL>`; not indexable → `User-agent: *` / `Disallow: /`. Rules match by prefix (with `$` as end anchor), so the
  T6 test runs a small matcher over the generated file and asserts **every sitemap URL is allowed** and every panel/auth path is disallowed.

---

## 6. Live statistics (T6; contract and snapshot type by Core)

### 6.1 Service and job
- `CachedPublicStats::snapshot()` reads cache key `asr.public_stats.v1` (stored forever); on miss computes under
  `Cache::lock('asr.public_stats.lock', 30)` and stores. `refresh()` recomputes and stores. Both compute inside `runUnrestricted` (rule R1):
  a cold cache hit by a signed-in member of institution B must store the same platform-wide numbers a guest would get.
- Job `App\Jobs\RefreshPublicStats` (`ShouldQueue`, `ShouldBeUnique`, `uniqueFor` 240 s) calls `refresh()` inside `runUnrestricted` (a job
  hydrated with a restricted Context must still compute platform-wide). It is dispatched only by the scheduler, never from a request.
- Schedule (`routes/console.php`, Core writes): `Schedule::job(new RefreshPublicStats)->everyFiveMinutes()->onOneServer()->withoutOverlapping();`
  (verified `Schedule::job()` returns a `CallbackEvent` with `onOneServer`/`withoutOverlapping`).

### 6.2 Metric definitions
| Metric | Live definition (Phase 3) | Showcase fallback (local/demo) |
|---|---|---|
| members | users `status = active`, not trashed, email verified, **with a `user_profiles` row whose `member_type` is student, teacher, staff or alumni** (excludes P2 partner accounts, which have no profile, and administrators without a member profile); queried unscoped (`User::withoutInstitutionScope()`, `whereHas('profile', …)` with the profile's institution scope removed) inside `runUnrestricted` | — (live) |
| students / teachers / staff | members whose profile `member_type` is student / teacher / staff (P2 alumni counted in members only) | — |
| partners | **P2** `Organization::public()->count()` (active + is_public, so the number matches the logo marquee) | count of showcase partners |
| app_downloads | Σ `app_releases.download_count` | — (0 → hidden) |
| verified_hours, initiatives_completed, beneficiaries | unavailable until Phase 7 registers providers | Σ `verified_hours`, count `status = completed`, Σ `beneficiaries` of initiatives.json |
| projects_incubated | unavailable until Phase 8 | count of projects.json |
| chart members_by_faculty | members (definition above) of the primary institution grouped by faculty: faculties from `Faculty::withoutInstitutionScope()->where('institution_id', Institution::primaryId())` (label = faculty short_name/name per locale) | — |
| chart hours_per_month | unavailable until Phase 7 | initiatives.json `verified_hours` grouped by start month (last 12 months) |
| chart initiatives_per_sdg | unavailable until Phase 7 | initiatives.json grouped by cause with an `sdg_number` (label = cause short name) |

### 6.3 `StatsSnapshot::toArray(string $locale)`
`{ generated_at: ISO, metrics: { [metric]: { value: number|null, source: 'live'|'showcase'|'unavailable', label: string } },
   charts: { [chart]: { source, label: string, series: { key: string, label: string, value: number }[] } } }`.

---

## 7. Conversion tracking, consent, A/B (T6 unless marked)

### 7.1 Client (`resources/js/lib/tracking.ts`, stub Core with no-op bodies → T6)
```ts
export type TrackableEvent = 'page_view'|'hero_impression'|'cta_join'|'cta_download_app'|'cta_become_partner'|'cta_contact'|'cta_newsletter';
export function track(event: TrackableEvent, data?: { placement?: string; variant?: string }): void;
export function analyticsConsent(): 'granted'|'denied'|'unset';
export function setAnalyticsConsent(value: 'granted'|'denied'): void;   // writes asr_consent=<version>:<value>, Path=/, SameSite=Lax, Secure on https
```
`track()` sends `fetch('/_t', { method: 'POST', keepalive: true, headers: X-XSRF-TOKEN from the XSRF-TOKEN cookie, JSON })`, does nothing
when `site.analytics.enabled` is false, during SSR, or in preview. Payload: `event`, `page` (pageKey), `locale`, `placement`
(`/^[a-z_:]{1,40}$/`), `variant`, `referrer` (document.referrer), `utm_*` from the landing URL (first page only). `page_view` is sent by
`SeoHead.vue` (T6) on mount and whenever `seo.canonical` changes, so every public page counts once per visit and no shared file is edited.
Placements used by tracks: `hero`, `header`, `mobile_bar`, `audiences`, `app_showcase`, `final_cta`, `for_partners`, `footer`, `news_social`.

### 7.2 Server
- `TrackConversionRequest`: `event` in client-reportable values, other fields optional and length-limited; unknown keys ignored.
- `DatabaseConversionRecorder::record()`: drops bots (`asr.tracking.bot_pattern`, `Sec-Purpose: prefetch`, `Purpose: prefetch`); derives
  `device` from the user agent (not stored), `referrer_host` (host only, own host → null); with consent `granted` reads/sets the
  `asr_vid` cookie (UUID v4, HttpOnly, SameSite=Lax, Secure on https, 180 days) and stores it; without consent stores no identifier;
  **never** a user id (P3-Q). Returns 204.
- Server events: `apk_download` (T4 calls the recorder in `AppDownloadController`), `sign_up` (T6 listener `App\Listeners\PublicSite\RecordSignUpConversion`
  on `Illuminate\Auth\Events\Registered`, auto-discovered; stores only `variant` from the `asr_hv` cookie and `visitor_id` from `asr_vid`,
  both only when consent is granted; it never reads or queries the user), `newsletter_subscribed`/`newsletter_confirmed`/`contact_submitted` (T5 calls the recorder),
  `partner_application_submitted` (T5 class `App\Listeners\PublicSite\RecordPartnerApplicationConversion`, registered by Core in
  `PublicSiteServiceProvider` on `eloquent.created: App\Models\PartnerApplication`), `app_login` (Phase 17/18).
- Purge: `asr:purge-public-data` (T5) also deletes conversion events older than `asr.privacy.conversion_retention_days`.

### 7.3 Consent banner (`resources/js/components/consent/ConsentBanner.vue`, stub Core → T6; mounted by T1's layout)
Shown when analytics is enabled and consent is `unset` (never when GPC/DNT); fixed bottom sheet (no layout shift), equal-weight "Accept" /
"Refuse" buttons, link to `/cookies`; focus is not trapped; re-openable from the footer ("Cookie settings", T1 calls an exported
`openConsentSettings()` from the same file). The mobile CTA bar stays hidden while the banner is open.

### 7.4 A/B hero variant
`SettingsHeroVariantResolver::resolve()`: mode `single` → `hero_active_variant`; mode `split` → with consent, the `asr_hv` cookie (set 30 days)
or a fresh 50/50 draw; without consent a fresh draw per page view (no cookie). Hero (T2) sends `hero_impression` when visible and includes
the variant in `cta_join` events. Report: impressions, join clicks, CTR per variant; sign-ups per variant among consented visitors
(the `variant` stored on the `sign_up` row, else the same `visitor_id`'s last `hero_impression` before it; joins on `visitor_id` only).

### 7.5 Funnel report — Filament page `App\Filament\Admin\Pages\ConversionFunnel` (slug `reports/conversion-funnel`, nav group Website, permission `View:ConversionFunnel`)
Date range filter (default last 30 days); cached 10 min per range. Funnels: (1) public page views → `cta_join` clicks → sign-ups (users created
in range) → activated members (created in range, email verified and `onboarded_at` set); (2) page views of `/app` → `apk_download` →
app logins ("available with the Android app" until Phase 18); also counts of `cta_become_partner` → partner applications created (P2 table),
`cta_newsletter` → newsletter subscribed → confirmed, contact submissions; top referrer hosts and UTM sources; the A/B table. Labels in
`lang/*/analytics.php`. All numbers are counts; percentages guarded against division by zero.

---

## 8. Engagement (T5)

### 8.1 Contact
`StoreContactMessageRequest`: `name` required ≤150, `email` required email:rfc ≤255, `phone` nullable `AlgerianPhoneNumber`
(`App\Rules\AlgerianPhoneNumber`, ADR-038), `organization` nullable ≤150, `category` in ContactCategory, `subject` required ≤200, `message`
required 10–5000, `consent` accepted, honeypot `hp_field` must be empty (prohibited; rendered visually hidden with
`autocomplete="off"`, `tabindex="-1"`, `aria-hidden="true"` — not `website`, which browsers autofill). Stores `locale` (app locale),
`consent_version` (`asr.privacy.contact_consent_version`), `consented_at`, `user_id` when signed in. Then: database notification (Filament
`Notification::make()->…->sendToDatabase($users)`, verified) to `User::withoutInstitutionScope()->permission('ViewAny:ContactMessage')->active()->get()`
(unscoped: when the submitter is a signed-in member of institution B the scoped query would miss national admins; verified `User::active()`
scope and spatie `scopePermission`), `ConversionRecorder` `contact_submitted`, redirect back with `flash.success` = `__('engagement.contact.success')`.
Admin: `ContactMessageResource` (nav Communication; list with status/category filters, view page, actions: mark in progress / answered /
closed / spam, assign to me, internal note, `mailto:` reply link, delete/restore/force delete). Retention via `asr:purge-public-data`.

### 8.2 Newsletter (double opt-in, Law 18-07)
- `SubscribeNewsletterRequest`: `email` required email:rfc ≤255, `locale` in ar/fr/en, `consent` accepted, `source` nullable ≤40,
  honeypot `hp_field` prohibited. `user_id` is set only when the subscriber is the signed-in user subscribing their own account e-mail
  (`auth()->user()`, no query); no lookup of other users by e-mail.
- New email → pending row + `NewsletterConfirmation` notification (`ShouldQueue`, after commit, `Notification::route('mail', $email)`,
  `->locale($subscriber->locale)`) with `confirmationUrl()` (expires after `newsletter_confirmation_hours`). Existing pending → resend only
  if `confirmation_sent_at` older than 10 min. Existing confirmed → no mail. Always the same neutral success message (no enumeration).
  Feature flag `newsletter` off → 404 and forms hidden.
- Confirm (valid signature) → `confirmed`, `confirmed_at`, recorder `newsletter_confirmed`, page `public/NewsletterStatus` (`status: 'confirmed'`);
  invalid/expired/missing → `status: 'invalid'`. Unsubscribe GET → page with a confirm button (`status: 'unsubscribe'`); POST deletes the row
  → `status: 'unsubscribed'`. Pages are noindex.
- Purge: pending older than `newsletter_pending_days` deleted.
- Admin: `NewsletterSubscriberResource` (nav Communication; list/filter/search, view, delete; no create/edit) with a header action
  "Export confirmed (CSV)" requiring `Export:NewsletterSubscriber` (admin only, §9.5): streamed download (`response()->streamDownload`,
  league/csv `Writer` with the `League\Csv\EscapeFormula` formatter so cells starting with `=`, `+`, `-`, `@`, tab or CR are neutralised —
  RFC 5322 local parts may start with `=`; UTF-8 BOM; columns email, locale, confirmed_at, consent_version), nothing stored on disk, one
  activity entry (log `newsletter`, event `exported`, count only, `institution_id` null).
  *Amended at the Phase 3 gate (2026-11-17):* a fifth column `unsubscribe_url` (the subscriber's signed, non-expiring
  `unsubscribeUrl()`), so a mailing sent from the export can carry the one-click link the privacy notice promises.

### 8.3 Partner application
Section `partner_application_form` embeds the **Phase 2 form**; it does not define a second one.
- Presenter (T5) returns the same props Phase 2's `PartnerApplicationController@create` builds: `applicationsOpen` (FeatureSettings
  `partners`), `organizationTypes` and `interests` (SelectOption lists from `OrganizationType` and `PartnershipInterest`), `consentVersion`
  (`config('asr.privacy.consent_version')`); T5 extracts the shared building into a small invokable class
  `App\Support\Partners\PartnerApplicationFormProps` (T5, new) used by both the P2 controller (Edit-only) and the presenter, so they never drift.
- Vue: T5 moves the form body of P2's `pages/partners/Apply.vue` into `components/partners/PartnerApplicationForm.vue` (T5 owns
  `components/partners/**`, `pages/partners/**` and `partners.json` in Phase 3); `Apply.vue` and `PartnerApplicationFormSection.vue` both render
  it. It posts with Inertia `useForm().post(route 'partners.apply.store', { preserveScroll: true })` — fields exactly those of
  `StorePartnerApplicationRequest` (§1: … `interests[]`, `privacy_consent`, `terms`, honeypot `homepage`).
- Copy: section heading/intro and `success_title`/`success_text` come from `FA.partners.form`; field labels come from Phase 2's `partners.json`
  keys. FA labels are used only where Phase 2 has the same field (organization_name, organization_type, website, city, contact_name,
  contact_role, contact_email, contact_phone, message); FA's `causes`/`contributions` are **not** used (Phase 2 has `interests`).
- Success: Phase 2 redirects **back** (the previous URL = the localized `/for-partners` page) with the `success` flash; the component shows the
  thank-you state from the flash. If the merged P2 controller redirects elsewhere, T5 adds an optional `redirect_to` field (Edit-only in the
  P2 request + controller) accepted only when it equals one of `LocalizedUrl::page(PublicPageKey::ForPartners, <locale>)` for ar/fr/en.
- `track('cta_become_partner', {placement: 'for_partners'})` on CTA clicks; the server event `partner_application_submitted` comes from the
  listener of §7.2.

### 8.4 Command `asr:purge-public-data` (T5; scheduled daily 03:30 `onOneServer()->withoutOverlapping()` by Core)
Deletes: pending newsletter rows past retention; contact messages with status closed/answered/spam older than `contact_retention_days`
(force delete), **open ones (new/in_progress) older than 2 × `contact_retention_days`** (nothing is kept forever), and soft-deleted ones older
than `contact_trash_days`; conversion events older than `conversion_retention_days`. Prints counts.

### 8.5 Erasure and consent withdrawal (Law 18-07)
- Account deletion and purge (T5, Edit-only in `app/Actions/Account/**`): `DeleteAccount` also archives testimonials with that `user_id`
  (`status` → Archived, photo media deleted, activity entry); `PurgeDeletedAccount` (runs inside `runUnrestricted`, P2) force-deletes those
  testimonials (with their consent document), deletes contact messages and newsletter rows linked by `user_id` or the account e-mail;
  `ExportPersonalData` adds the member's contact messages, newsletter subscription and testimonials (quote, status, consent dates).
- "Withdraw consent" (T3) on Testimonial and TeamMember (table + edit page action, policy `update`): clears the consent fields
  (`consent_given_at`, `consent_photo`, `consent_video` / `photo_consent_at`), deletes the `photo` and `consent_document` media, unpublishes
  (testimonial → Archived; team member → `is_published` false), one activity entry (event `consent_withdrawn`), translated confirmation.
- Download count (T4): `GET /app/download` increments `download_count` and records `apk_download` only when the request has no `Range` header
  or `Range: bytes=0-` (download managers resume with further ranges).

---

## 9. Admin panel

### 9.1 Navigation (admin panel)
Group **Website** (after Program): Public pages (T4, sort 10), Company profile (T4, 20), Site images (T3, 30), FAQ (T3, 40), Testimonials (T3, 50),
Team (T3, 60), Media mentions (T3, 70), App releases (T4, 80), Public site settings (T6, 90), Conversion funnel (T6, 100).
Group **Communication**: Contact messages (T5), Newsletter subscribers (T5). Organizations keep their Phase 2 place and form unchanged
(`tier`, `is_public`, `sort_order` and `logo` already drive the public display).

### 9.2 Resources and pages
| Class | Owner | Slug | Notes |
|---|---|---|---|
| `App\Filament\Admin\Resources\PublicPages\PublicPageResource` (+ `Pages\ListPublicPages`, `EditPublicPage`, `PreviewPublicPage`; `RelationManagers\SectionsRelationManager`) | T4 | `public-pages` | edit: SEO tab (meta title/description side-by-side translations, `og_image` upload, `is_indexable`) + sections relation manager: table `->reorderable('sort_order')->authorizeReorder(fn () => Gate::allows('update', $this->getOwnerRecord()))->afterReordering(fn (array $order) => …)` (verified `vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php:37-69,122-133`). Filament's `reorderTable()` writes `sort_order` with one query-builder CASE `update()` limited to the relation's rows (`vendor/filament/tables/src/Concerns/CanReorderRecords.php:24-69`), so **no Eloquent event fires**; the `afterReordering` callback therefore (1) renormalises in a transaction: pinned types → `sort_order` 0, the others → 1..n in the submitted order (a crafted `reorderTable` call can never move the hero; both `reorderTable` and `moveTableRecord` are `#[Exposed]` Livewire methods), (2) sets `updated_by`, (3) calls `ContentVersion::bump()`, (4) writes one activity entry (log `website`, event `reordered`, subject the PublicPage, properties `{page: uuid, order: [section uuids]}`). `ToggleColumn` `is_visible` (disabled for non-hideable), columns type label / heading / source hint; header action "Add section" (select of allowed, not-yet-present types — repeatable types always offered; creates with seeded-like defaults and the next free anchor, §3.1); row actions Edit (slide-over: `GenericSectionForm` + the type's form class), **Move up / Move down** (visible buttons: the WCAG 2.5.7 single-pointer alternative to dragging — Filament's built-in move buttons are screen-reader-only (`fi-sr-only` in `vendor/filament/tables/resources/views/index.blade.php:1361-1374`) and work only in reorder mode; the actions compute the swapped order and call `$livewire->reorderTable($order)` so the same `afterReordering` path runs; hidden for the pinned row and at the ends), Preview, Delete (policy). `PreviewPublicPage`: iframe of the signed preview URL (`URL::temporarySignedRoute('public.preview', 60 min, …)`), switchers for locale (ar/fr/en), width (360/768/1280) and variant (a/b) |
| `App\Filament\Admin\Resources\PublicPages\Sections\SectionForm` (abstract), `GenericSectionForm` | Core | — | base for every type form (§9.3) |
| `…\Sections\<Studly>SectionForm` | type owner (§3.2) | — | `public static function components(): array` |
| `App\Filament\Admin\Pages\Settings\ManageCompanyProfileSettings` | T4 | `settings/company-profile` | extends `AsrSettingsPage` (ADR-037 pattern), nav group Website; sections Programme, University (only the lead-faculty select over the primary institution's faculties, loaded unscoped, plus a read-only line with the university name and a link "Edit the university's name, website and logo" to the Phase 2 institution edit page), Company, Values & story, Agreement, Contact extras, Press, Privacy (`privacy_anpdp_reference`); repeaters for lists; manifest placeholders as field hints; URL fields `url:http,https` (award/company URLs) and host allowlists for YouTube (`youtube.com`, `www.youtube.com`, `youtu.be`); `company_full_story` hint "limited Markdown (no HTML)"; a "To fill" badge per field still holding a placeholder/null required value; link to General settings for email/phone/address/social |
| `App\Filament\Admin\Widgets\ContentToFillWidget` | T4 | — | dashboard card: count of placeholders/missing required fields + link; visible with `View:ManageCompanyProfileSettings`; excluded from Shield widgets (Core adds it to `filament-shield.widgets.exclude`); **Core** adds it to `App\Filament\Admin\Pages\Dashboard::getWidgets()` (an explicit list, verified) as a stub widget (`canView()` false) that T4 completes |
| `App\Filament\Admin\Resources\AppReleases\AppReleaseResource` | T4 | `app-releases` | APK upload (`SpatieMediaLibraryFileUpload` collection `apk`, private disk, `->acceptedFileTypes([...4 mimes of §2.2])`, `->rules(['extensions:apk'])`, `->maxSize(config('asr.uploads.apk_max_kb'))`); on save checks the archive with `ZipArchive` (§2.2), computes `size_bytes` and `sha256` (`hash_file`); actions Publish / Withdraw; delete only drafts; changelog hint "limited Markdown" (rendered with `SafeMarkdown`) |
| `SiteImageResource` | T3 | `site-images` | list grouped by catalogue group with preview thumbnail (default asset or upload), edit: upload (`SpatieMediaLibraryFileUpload`, `->responsiveImages()` not needed: conversions do it), alt side-by-side translations (required when an image is uploaded), "reset to default" action |
| `FaqItemResource` | T3 | `faq` | reorderable by `sort_order` within category filter |
| `TestimonialResource` | T3 | `testimonials` | consent fields + private consent document — the `consent_document` field and its download route/action are `visible()`/authorized only with `ViewConsent:Testimonial` (admin only); actions Approve (policy), Reject (reason), Archive, Withdraw consent (§8.5); editing quote/author/photo of an approved testimonial sets it back to pending (logged); `video_url` `url:http,https` + YouTube host allowlist |
| `TeamMemberResource` | T3 | `team-members` | photo only with `photo_consent_at`; reorderable; `linkedin_url` `url:http,https` + host `linkedin.com`/`www.linkedin.com`; Withdraw consent (§8.5) |
| `MediaMentionResource` | T3 | `media-mentions` | `url` `url:http,https` |
| `ContactMessageResource` | T5 | `contact-messages` | §8.1 |
| `NewsletterSubscriberResource` | T5 | `newsletter-subscribers` | §8.2 |
| `App\Filament\Admin\Pages\Settings\ManagePublicSiteSettings` | T6 | `settings/public-site` | SEO defaults (default OG image = link to the `og.default` site image), indexable, analytics toggle, experiment mode + active variant (with a link to the funnel report), Play Store URL (`url:http,https`, host `play.google.com`), footer texts |
| `App\Filament\Admin\Pages\ConversionFunnel` | T6 | `reports/conversion-funnel` | §7.5 |
| `ManageHomepageSettings` | T4 deletes | — | P3-F |

### 9.2b `asr:content-check` and `asr:content-to-fill` (T4)
- `asr:content-check [--json] [--fail]` (runs inside `runUnrestricted`): scans (a) `company_profile`, `general`, `public_site` settings, the
  agreement fields through `AgreementSource::requiredFields()`/`rawValue()` (never the `agreement_*` properties directly), and the primary
  institution's `name`/`website`/`logo` (`maps_to` targets, admin location "Members → Institutions → Université de Ghardaïa"); (b) `public_pages` meta; (c) every
  section's `heading`, `intro`, `seo_summary`, `content`; (d) published FAQ items, approved testimonials, published team members and media
  mentions, site image alts, published release changelogs; (e) `lang/*/*.php` and the vue-i18n catalogues. A finding is **published** when
  it sits in a visible section of an indexable-or-not public page, in a published record, in a field whose `CompanyProfileManifest::USAGE`
  includes a visible section type or `footer`, or anywhere in (e). It also reports required fields (`required: true`, or `when_signed` with
  status signed/active) that are null or still a placeholder while used by a visible section/footer. Output: table (or JSON) of location,
  field, status (`placeholder`, `missing_required`, `hidden`); exit 1 when any published placeholder or missing required field exists and
  (`--fail` or production); hidden findings are informational. Run in CI in report mode and in the deploy checklist with `--fail`.
- `asr:content-to-fill [--check]`: renders `docs/CONTENT_TO_FILL.md` from the manifest plus `CompanyProfileManifest::ADDITIONAL_FIELDS`
  (one row per field with status `to_fill` or `confirm`: key, label (en + ar), where shown, required for production, type, admin location;
  fields with a `maps_to` target show that target, e.g. `university.logo → institution.primary.logo`, admin location "Members → Institutions →
  Université de Ghardaïa") plus the team placeholder rows and the site images still on defaults (static list of keys); `--check` exits 1 when
  the committed file differs. The output is deterministic (no dates, stable order).

### 9.3 `SectionForm` helpers (Core, `app/Filament/Admin/Resources/PublicPages/Sections/SectionForm.php`)
`static translatable(string $path, string $label, int $maxLength = 255, bool $multiline = false, bool $required = true): Fieldset`
(side-by-side ar/fr/en inputs with `lang`/`dir`, Arabic required — same behaviour as `AsrSettingsPage::translatableFieldset`, extracted to
`App\Filament\Support\TranslatableFieldset::make()`, Core), `static items(string $path, string $label, array $schema, int $min = 0, int $max = 12): Repeater`
(reorderable, collapsible, item label from the first translatable field), `static icon(string $path): Select` (IconCatalog),
`static siteImage(string $path): Select` (SiteImageCatalog keys), `static metrics(string $path): CheckboxList` (PublicMetric),
`static media(string $collection, array $mimes, int $maxKb, bool $multiple = false): SpatieMediaLibraryFileUpload` (on the PageSection record;
refuses `image/svg+xml` even if passed), `static image(string $collection, int $maxKb, bool $multiple = false)` (the raster mimes of §2.2),
`static href(string $path, string $label): TextInput` (rule: `SafeUrl::from($value) !== null`, translated error `website.errors.unsafe_url`;
accepts `/path`, `#anchor`, `http(s)://…`), `static url(string $path, string $label, array $hosts = []): TextInput` (`url:http,https` + optional
host allowlist, e.g. YouTube).
`GenericSectionForm::components()`: `heading`, `intro` (multiline), `seo_summary` (≤160), `anchor` (slug, unique per page, §3.1), `empty_behaviour`.
All type form paths start with `content.` or `options.`. Every href/URL field of every type form uses `href()`/`url()` (§3.1).

### 9.4 Site image catalogue keys (`SiteImageCatalog`, Core; default SVG artwork by T3 in `public/images/site/`)
`placeholder.{palms,water,heritage,desert,digital,solidarity,education,health,environment,culture,sport,entrepreneurship,conference,workshop,media,energy}`
(1600×1000), `hero.poster` (1920×1080), `app.screen.{feed,qr_ticket,hours_logging,chat,badges}` (1080×2340),
`feature.{community,events,initiatives_hours,projects_srfp,mfi,talents,academy,messages,badges_certificates}.{web,app}` (web 1600×1000, app
1080×2340), `how_it_works.video_poster` (1280×720), `contact.map` (1200×800), `about.story` (1600×1000),
`install.{download,allow,open,sign_in}` (1080×2340; identical to `LC.pages.app.install_steps[].key`, verified), `og.default` (1200×630, PNG
default `public/images/site/og-default.png` generated by T6). Default artwork:
brand-coloured abstract/zellige compositions with a Lucide-style pictogram, no text, no people, no stock photos; phone screens are neutral
wireframes clearly reading as illustrations.

### 9.5 Permissions (`config/asr-permissions.php`, Core) — exact names
New groups:
- `website`: `ViewAny:PublicPage`, `View:PublicPage`, `Update:PublicPage`; `ViewAny:SiteImage`, `View:SiteImage`, `Update:SiteImage`;
  `ViewAny:FaqItem`, `View:FaqItem`, `Create:FaqItem`, `Update:FaqItem`, `Delete:FaqItem`, `DeleteAny:FaqItem`;
  `ViewAny:Testimonial`, `View:Testimonial`, `Create:Testimonial`, `Update:Testimonial`, `Delete:Testimonial`, `Restore:Testimonial`,
  `ForceDelete:Testimonial`, `DeleteAny:Testimonial`, `RestoreAny:Testimonial`, `ForceDeleteAny:Testimonial`, `Approve:Testimonial`,
  `ViewConsent:Testimonial` (see and download the private consent document);
  `ViewAny:TeamMember`, `View:TeamMember`, `Create:TeamMember`, `Update:TeamMember`, `Delete:TeamMember`, `DeleteAny:TeamMember`;
  `ViewAny:MediaMention`, `View:MediaMention`, `Create:MediaMention`, `Update:MediaMention`, `Delete:MediaMention`, `DeleteAny:MediaMention`;
  `ViewAny:AppRelease`, `View:AppRelease`, `Create:AppRelease`, `Update:AppRelease`, `Delete:AppRelease`.
- `engagement`: `ViewAny:ContactMessage`, `View:ContactMessage`, `Update:ContactMessage`, `Delete:ContactMessage`, `Restore:ContactMessage`,
  `ForceDelete:ContactMessage`, `DeleteAny:ContactMessage`, `RestoreAny:ContactMessage`, `ForceDeleteAny:ContactMessage`;
  `ViewAny:NewsletterSubscriber`, `View:NewsletterSubscriber`, `Delete:NewsletterSubscriber`, `DeleteAny:NewsletterSubscriber`,
  `Export:NewsletterSubscriber`.
- `settings`: add `View:ManageCompanyProfileSettings`, `View:ManagePublicSiteSettings`; **remove** `View:ManageHomepageSettings`.
- `reports`: `View:ConversionFunnel`.

Roles (all public content, contact messages and subscribers are **platform-level**, P3-L / P2 D10–D11):

| Role | Phase 3 permissions |
|---|---|
| `admin` (national) | all (seeder syncs every permission) |
| **`institution_admin`** (P2) | **none** of the `website`, `engagement`, `reports` groups and none of the two new settings pages (stated in `config/asr-permissions.php` PHPDoc and in `docs/permissions.md` business rules) |
| `media_cell` (student sub-role, any institution) | `Access:AdminPanel` (P1) + the `website` group **except** AppRelease permissions, `ForceDelete`/`ForceDeleteAny:Testimonial` and `ViewConsent:Testimonial`; + `View:ManageCompanyProfileSettings`; + `View:ConversionFunnel` (counts only). **No** `NewsletterSubscriber` permission at all (a student must not read or bulk-export the national mailing list; Law 18-07 minimal access) and no `ContactMessage` permission |
| `teacher`, `student`, **P2** `partner` | none |

Shield (`config/filament-shield.php`, Core): `custom_permissions` += `Approve:Testimonial`, `ViewConsent:Testimonial`, `Export:NewsletterSubscriber`;
`resources.manage` entries for PublicPageResource [viewAny, view, update], SiteImageResource [viewAny, view, update], FaqItemResource,
TeamMemberResource, MediaMentionResource [viewAny, view, create, update, delete, deleteAny], TestimonialResource [all ten], AppReleaseResource
[viewAny, view, create, update, delete], ContactMessageResource [viewAny, view, update, delete, restore, forceDelete, deleteAny, restoreAny,
forceDeleteAny], NewsletterSubscriberResource [viewAny, view, delete, deleteAny]; `widgets.exclude` += ContentToFillWidget. `asr.permission_labels`
for every new name in `lang/*/asr.php`. Core regenerates `docs/permissions.md` (`asr:permissions-matrix`).
Removed permissions: `RolesAndPermissionsSeeder` only inserts missing permissions today, so `View:ManageHomepageSettings` would linger in
deployed databases. Core (Edit-only) makes the seeder delete permissions of guard `web` that are absent from `config/asr-permissions.php`
(after detaching them from roles), then `app(PermissionRegistrar::class)->forgetCachedPermissions()`; a test covers it.

### 9.6 Policies (`app/Policies`, Core; registered with `Gate::policy`; pattern `checkPermissionTo(...) && <rule>`)
- `PublicPagePolicy`: viewAny/view/update by permission; create/delete always false.
- `PageSectionPolicy`: viewAny/view ⇐ `View:PublicPage`; create/update/reorder ⇐ `Update:PublicPage`; `create` also refuses a non-repeatable type
  already on the page (method `createOfType(User, PublicPage, SectionType)`); `delete` ⇐ `Update:PublicPage` && not pinned; `toggleVisibility` ⇐
  `Update:PublicPage` && hideable.
- `SiteImagePolicy`: viewAny/view/update; create/delete false.
- `FaqItemPolicy`, `TeamMemberPolicy`, `MediaMentionPolicy`: CRUD by permission.
- `TestimonialPolicy`: CRUD + restore/forceDelete; `approve` ⇐ `Approve:Testimonial` && status pending|rejected && `consent_given_at` not null && not trashed;
  `viewConsent` ⇐ `ViewConsent:Testimonial` (consent document field and download); `withdrawConsent` ⇐ `Update:Testimonial`.
- `TeamMemberPolicy` also has `withdrawConsent` ⇐ `Update:TeamMember`.
- `AppReleasePolicy`: CRUD; `delete` only when status draft; `publish` ⇐ `Update:AppRelease` && has `apk` media && status draft|withdrawn.
- `ContactMessagePolicy`: viewAny/view/update/delete/restore/forceDelete; create false (public form only).
- `NewsletterSubscriberPolicy`: viewAny/view/delete/deleteAny; `export` ⇐ `Export:NewsletterSubscriber`; create/update false.
- Settings pages and the funnel page check `View:<PageClass>` in `canAccess()` (fail closed, ADR-037).
- No Phase 3 policy uses `ChecksInstitution`: Phase 3 records are platform-level; access is purely by permission, and institution admins hold
  none (§9.5).

---

## 10. Frontend

### 10.1 Structure (new or changed paths)
```
resources/js/
  pages/public/Page.vue                 Core   PublicLayout + SeoHead + sections loop (lazy section components, §10.2)
  pages/public/FactSheet.vue            T4     print layout (A4 @page CSS), "Print / save as PDF" (window.print)
  pages/public/NewsletterStatus.vue     T5     prop status: 'confirmed'|'invalid'|'unsubscribe'|'unsubscribed', unsubscribeUrl?
  pages/legal/{Privacy,Terms,Cookies}.vue  T6  (Privacy/Terms exist; Cookies new; all get SeoHead)
  pages/Home.vue                        Core deletes
  layouts/PublicLayout.vue              T1     header (site.nav, "For you" disclosure for the 3 audience pages), LocaleSwitcher, ThemeToggle,
                                               login/join, mobile menu; footer from site props (company, contact, legal + cookie settings,
                                               app download, social, language); demo ribbon (site.demo); sticky mobile CTA bar; ConsentBanner
  components/sections/FallbackSection.vue   Core
  components/sections/<Type>Section.vue     type owner (§3.2)
  components/site/*                     T1     UI kit (§10.3; Core stubs listed there)
  components/charts/{BarChart,LineChart}.vue  T1 (stubs Core)
  components/landing/*                  T2     private sub-components of T2 sections
  components/content/*                  T3     (TestimonialCard, TeamCard, PartnerTile, FaqAccordion…)
  components/pages/*                    T4
  components/engage/*                   T5     NewsletterForm.vue (props: source, compact?), ContactForm.vue
  components/partners/*                 T5     PartnerApplicationForm.vue (extracted from P2's Apply.vue, §8.3); pages/partners/Apply.vue (T5) reuses it
  components/seo/SeoHead.vue            T6 (stub Core)
  components/consent/ConsentBanner.vue  T6 (stub Core) — also exports openConsentSettings()
  composables/usePublicSite.ts          Core   typed accessors: site, urls, isAppAvailable, feature(), module()
  composables/useMotion.ts              T1 (stub Core): { reducedMotion: Ref<boolean>, reveal: Directive }
  lib/tracking.ts                       T6 (stub Core)
  lib/icons.ts                          Core   explicit imports of IconCatalog names → components; resolveIcon(name)
  lib/format.ts                         Core   formatNumber, formatCompact, formatDate, formatFileSize (Intl; ar uses 'ar-DZ' → Latin digits)
  lib/routes.ts                         T1     keeps Fortify paths; public URLs come from site.urls
  types/public.d.ts                     Core   ImageSource, PublicSection<TData>, SectionTypeValue, PublicPageKey, SeoData, SharedSite, StatsSnapshotArray
  i18n/index.ts, i18n/messages/{ar,fr,en}.ts   Core loader (§11.2); i18n/locales/{ar,fr,en}/<namespace>.json stay where Phase 2 put them
resources/css/brand/fonts.css           T1     subsets (§10.6)
resources/css/app.css                   T1     scroll-padding for sticky header/bar, marquee/reveal keyframes (motion-safe)
resources/views/app.blade.php           T1     Edit-only, `<head>` only: font preloads for the above-the-fold subset (arabic-400/700 woff2), nothing else
resources/fonts/og/**                   T6     OG renderer fonts (two WOFF files + OFL licence + fonts.conf, §5.4)
```

### 10.2 `public/Page.vue` (Core)
Builds a map `type → defineAsyncComponent({ loader, hydrate })` from `import.meta.glob('../../components/sections/*Section.vue')` (non-eager;
unknown type → FallbackSection). The first section hydrates immediately; the others use `hydrateOnVisible({ rootMargin: '200px' })`
(verified exported by `@vue/runtime-core` 3.5.45). Passes `:section`, `:page-key`, `:preview`. In preview, hidden sections render with a
"Hidden" overlay and empty ones show `admin_hint` + `admin_url` link. Every section component's root is
`<SectionShell>` (T1) so anchors, headings, demo badge and spacing are uniform.

### 10.3 Shared UI kit — `resources/js/components/site/` (T1; **Core creates stubs with these exact props**, simple but working)
| Component | Props / slots | Behaviour (T1 completes) |
|---|---|---|
| `SectionShell.vue` | `section: PublicSection`, `tone?: 'plain'\|'sand'\|'primary'\|'ink'`, `width?: 'narrow'\|'default'\|'wide'`, `centered?: boolean`, `headingLevel?: 1\|2` (default 2); slots default, `actions` | `<section :id="anchor" :aria-labelledby>`, eyebrow, heading, intro (with `lang`/`dir` from `heading_lang`/`intro_lang` when present), demo badge + notice when `source === 'showcase'` |
| `ResponsiveImage.vue` | `image: ImageSource`, `sizes?: string` ('100vw'), `loading?: 'lazy'\|'eager'`, `fetchpriority?: 'high'\|'auto'\|'low'`, `imgClass?`, `preload?: boolean` | `<picture>` with AVIF then WebP sources, `<img>` width/height (no CLS), `decoding="async"`; with `preload` it emits through `<Head>` one `<link rel="preload" as="image" fetchpriority="high" imagesrcset imagesizes type>` for the format the `<picture>` will pick first: `type="image/avif"` + the AVIF srcset when `avif_srcset` exists, else `type="image/webp"` + the WebP srcset (browsers skip a preload whose `type` they cannot decode, so the LCP image is never fetched twice) |
| `ScrollCarousel.vue` | `label: string`, `items: unknown[]`; slot `item` `{ item, index }` | CSS scroll-snap, prev/next buttons (mirrored icons in RTL), `aria-roledescription="carousel"`, slides `role="group" aria-roledescription="slide" aria-label` "n / m" (`ui.slide_status`), polite live status, arrow keys, swipe (`useSwipe`), no autoplay |
| `LogoMarquee.vue` | `label: string`, `items: { name: string; logo: ImageSource\|null; monogram: string; color: string; url: string\|null }[]` | duplicated track `aria-hidden` copy, pause/play button (`ui.pause_motion`/`resume_motion`), static wrapped grid under reduced motion |
| `AnimatedCounter.vue` | `value: number`, `label: string`, `format?: 'number'\|'compact'` | SSR prints the final value; animates from 0 only when first scrolled into view after hydration and motion is allowed (`useTransition`, ≤ 1 s), `tabular-nums` |
| `VideoFacade.vue` | `url: string` (YouTube), `title: string`, `poster: ImageSource\|null` | button with consent text (`ui.embed_consent.*`); on click inserts a `youtube-nocookie.com/embed/<id>?autoplay=1` iframe; link "Watch on YouTube" |
| `BackgroundVideo.vue` | `sources: { src: string; type: string }[]`, `poster: ImageSource`, `label: string`, `captions?: string\|null` | poster first (LCP); injects `<video muted loop playsinline preload="none">` after load+idle only when `!saveData`, `effectiveType` 4g (or unknown and ≥1024 px) and motion allowed; visible pause/play button |
| `PhoneMockup.vue` | `image: ImageSource`, `label?: string` | CSS phone frame |
| `EmptyState.vue` | `text: string`, `title?: string`, `icon?: string`, `action?: { label: string; href: string }` | |
| `IconBadge.vue` | `name: string`, `tone?` | `resolveIcon(name)` from `lib/icons.ts`; directional icons mirrored |
| `MapFacade.vue` | `image: ImageSource\|null`, `url: string\|null`, `label: string` | static image + external link; nothing loads from third parties |
| `charts/BarChart.vue` | `title: string`, `series: { key: string; label: string; value: number }[]`, `orientation?: 'vertical'\|'horizontal'` | inline SVG, brand colours, data table toggle (`ui.show_table`), `role="img"` + `aria-label` summary |
| `charts/LineChart.vue` | same `series` | inline SVG area/line + table toggle |

### 10.4 Performance budgets (integrator measures; owners keep them)
- Homepage, mobile, production build + SSR: Lighthouse performance ≥ 95; LCP ≤ 2.5 s, CLS ≤ 0.05, TBT ≤ 150 ms (simulated slow 4G).
- Initial JS on `/` ≤ 160 KB gzip (all chunks requested before `load`); CSS ≤ 45 KB gzip; no font file larger than needed (subsets only);
  hero poster ≤ 150 KB at 1080 px wide (AVIF/WebP), `fetchpriority="high"` + a single typed preload emitted by the hero through
  `ResponsiveImage` `preload` (AVIF when available, else WebP; §10.3).
- JS/CSS budgets are measured by the integrator from the Vite manifest (`public/build/manifest.json`: the entry and its static imports for
  `/`) with a gzip-size script (`node -e` + `zlib.gzipSync`), not from Lighthouse transfer sizes; the same script asserts that no other
  locale's message chunk is a static import of the entry (P3-K).
- No section below the fold hydrates before it is near the viewport; no layout shift from late content (fixed aspect ratios, reserved heights).
- No request to a third-party origin during page load (test §13.1 T1).

### 10.5 Icons
`IconCatalog::NAMES` and `lib/icons.ts` list exactly: award, badge-check, bell-ring, book-open-check, briefcase-business, building,
calendar-check, calendar-days, camera, chart-bar, chart-column, chart-column-increasing, clock, compass, droplets, eye, file-text,
fingerprint-pattern, globe, graduation-cap, hand-heart, handshake, heart-handshake, landmark, laptop, lightbulb, list-checks, mail-check,
map-pin, megaphone, message-circle, messages-square, newspaper, presentation, qr-code, radio-tower, scroll-text, send, shield-check, sparkles,
sprout, target, tree-palm, trophy, user-check, user-plus, users, users-round, wifi-off, circle-help (all present in `@lucide/vue` 1.73).
A Core test asserts the PHP and TS lists are identical. UI-only icons (menus, arrows) are imported directly by components.

### 10.6 Fonts (T1)
`resources/css/brand/fonts.css` imports only the `arabic-<w>.css` and `latin-<w>.css` subset files of IBM Plex Sans Arabic for the weights the
code uses (T1 greps the `font-*` utilities; drop unused weights), Inter variable `wght.css` (unicode-range limits downloads), Amiri
`arabic-400`, `arabic-700`, `latin-400` only. `font-display: swap` stays. No third-party font host.

### 10.7 Accessibility (WCAG 2.2 AA, every owner)
Landmarks and one `h1` per page (hero/page_hero headings are `h1`, section headings `h2`); visible focus; `scroll-padding-top/bottom` so the
sticky header and mobile bar never hide focus (2.4.11); targets ≥ 24×24 px (2.5.8); reka Tabs/Accordion/Dialog for tabs, FAQ and the video
dialog (keyboard built in); carousels per §10.3; every moving thing (marquee, background video, counters) pausable or static under
`prefers-reduced-motion`; forms with labels, `autocomplete` (name, email, organization, tel), errors linked by `aria-describedby`, focus on the
first invalid field (`components/ui/focus-first-invalid.ts`); `lang` attribute on content in another language (media mentions, names, and
every `<key>_lang` fallback text, with `dir="rtl"` for ar and `dir="ltr"` otherwise);
alt text on every meaningful image (site image `alt`), decorative images `alt=""`; contrast checked in light and dark modes; RTL: logical
utilities only (the RTL guard test must pass with an empty allowlist).

### 10.8 Legal pages and Law 18-07 information duties (T6)
Phase 3 adds processing of personal data, so the notices must describe it before the gate:
- `legal/Privacy.vue`: one section per new processing activity — contact messages, newsletter (double opt-in), consented analytics
  identifiers and the anonymous counts, testimonials (photos, consent documents), team member photos, partner applications (Phase 2) — each
  with purpose, legal basis (the explicit consent recorded with its version for every Phase 3 activity; anonymous counts process no
  personal data), data kept, **retention values read from the
  `privacy` prop** (§4.5, never typed in the copy), recipients (programme administrators only; no third party), rights (access, rectification,
  erasure, withdrawal of consent, objection) and how to exercise them (account privacy page, unsubscribe link, contact form category
  "technical"/e-mail). An anchored section `id="law-18-07"` "Data protection under Law 18-07": controller identity (`privacy.controller`),
  rights, contact, and the ANPDP declaration reference (`privacy.anpdp_reference`; the line is omitted while null — it is a `[TO FILL]`
  field, never invented). "Last updated" = `privacy.updated_at`.
- `legal/Cookies.vue`: a table of every client-side store: the Laravel session cookie (`config('session.cookie')`), `XSRF-TOKEN`, the theme
  preference in `localStorage` (Phase 1 key), `asr_consent`, `asr_vid` (consented only), `asr_hv` (consented only), and the language-suggestion
  dismissal in `localStorage` — name, purpose, lifetime (from the `privacy.retention` values or the session lifetime), first-party, and
  whether consent is needed.
- T1's footer links "Data protection (Law 18-07)" to `/privacy#law-18-07` (and its fr/en equivalents) next to privacy, terms, cookies and
  "Cookie settings".
- Consent version: `asr.privacy.consent_version` (members' privacy consent, Phase 1) is **not** bumped: members' own processing does not
  change in Phase 3; every new processing has its own consent with its own version (`contact_consent_version`, `newsletter_consent_version`,
  `analytics_consent_version`, the testimonial/team consent records). The notice change is dated with `asr.privacy.policy_updated_at`.
  The integrator records this reasoning in the ADR.

---

## 11. Translations

### 11.1 Laravel lang groups (`lang/{ar,fr,en}/<group>.php`, identical keys; one owner each)
| Group | Owner | Content |
|---|---|---|
| `enums.php`, `navigation.php`, `models.php`, `asr.php` (permission labels) | Core | new enum labels (from LC where present), `navigation.groups.website`, attribute labels of new models |
| `website.php` | Core | generic section form labels, section type descriptions for the add action, preview hints `website.hints.<type>` |
| `sections.php` | T2 | labels/help of T2 section forms |
| `site-content.php` | T3 | FAQ, testimonials (incl. withdraw consent), team, media mentions, site images |
| `pages.php` | T4 | public pages resource, preview page, company profile page, app releases, content check / content-to-fill command output, fact sheet server strings |
| `engagement.php` | Core stub (`errors.rate_limited` only, §4.3) → T5 | contact + newsletter server strings, mails (`{name}` → `:name`), admin resources, `errors.rate_limited`, `contact.success`, `newsletter.success` |
| `become-partner.php`, `partners.php` (P2) | T5 / unchanged | T5 Edit-only only if the shared form extraction needs a key |
| `seo.php` | T6 | legal/utility page titles and descriptions, OG alt texts |
| `analytics.php` | T6 | funnel report, public site settings page, consent server strings |

Arabic first, natural MSA; the I18n gates (parity, ≥ 85 % Arabic script, Arabic grammar: no unit noun after a variable number) apply.

### 11.2 vue-i18n (P3-K, amendment of ADR-046; Core changes the loader only)
- Files stay where Phase 2 put them: `resources/js/i18n/locales/{ar,fr,en}/<namespace>.json` (namespace = file name = top-level key).
  **No file moves, no key changes.** New: `i18n/messages/{ar,fr,en}.ts`, each `import.meta.glob('../locales/<locale>/*.json', { eager: true,
  import: 'default' })` of its own locale and exporting one merged object; `i18n/index.ts` keeps `createAppI18n`, `supportedLocales`,
  `isLocaleCode` and the `AppI18n` type, and adds `loadLocaleMessages(locale): Promise<…>` (dynamic `import('./messages/<locale>.ts')`, so each
  locale is its own chunk). `ssr.ts` loads the request's locale before rendering; `app.ts` awaits the initial locale before mounting and loads
  another locale on `navigate` before switching. Types: `MessageSchema` = merged Arabic messages.
- Tests: the PHP side reads the same directories, so P2's `tests/Feature/I18n/Support/TranslationCatalog.php` and the parity/keys/Arabic
  tests change only if the loader change requires it (Core, Edit-only); the integrator's manifest check (§10.4) proves `/` loads one locale.
- Namespaces created by Phase 2 and their Phase 3 owners: `app`, `nav`, `locale`, `theme`, `brand`, `footer` → **T1**; `auth`, `account` →
  Core (unchanged, no Phase 3 edits expected); `legal` → **T6**; `partners` → **T5**; `home` → deleted by Core with `Home.vue`.
  New Phase 3 namespaces (empty `{}` stubs by Core in three locales): `site`, `ui` → **T1** (`ui` holds `LC.common.*`, carousel, video, chart
  and counter strings; `footer`/`site` hold `LC.footer.*`, `LC.mobile_bar.*`); `landing` → **T2**; `content` → **T3**; `pages` → **T4**;
  `engage` → **T5** (`LC.newsletter.*` UI, `LC.pages.contact.*` UI); `consent` → **T6**. A track uses keys only from its namespaces plus
  `app.*` and `ui.*` (read-only for others; ask T1 through your report if a common key is missing — meanwhile keep the string in your own
  namespace).
- Copy strings verbatim from the content files (they are the owner-approved copy); keep `{name}` placeholders; write `@` as `{'@'}`.

---

## 12. Data and seeders (Core)

- Copy (byte-for-byte) from `scratchpad/phase2/content/` into the repo: `landing-copy.json`, `for-audiences.json`, `faq.json`,
  `company-profile-placeholders.json` → `database/data/landing/` (the last renamed `company-profile.json`); `events`, `initiatives`, `projects`,
  `news`, `impact-stories`, `partners`, `agreements`, `talents`, `testimonials`, `media-mentions` `.json` → `database/data/showcase/`.
- **Essential** (every environment, idempotent, never overwrites admin edits): `PublicSiteSeeder` called by `DatabaseSeeder` after the
  Phase 1/2 seeders:
  1. a `public_pages` row per PublicPageKey (meta from `LC.seo.<key>`) — created only when missing;
  2. default sections per §3.3 with content/heading/intro/options per §3.2 — only for pages that have **no** sections yet; visibility per §3.3;
     `empty_behaviour` per §3.4; `seo_summary` = `LC.seo.<page>.description` for the first section of each page, null elsewhere;
  3. a `site_images` row per catalogue key (no media);
  4. `faq_items` from `faq.json` when the table is empty (category = group, sort_order = sort);
  5. `team_members` placeholder rows from the manifest (`team.company_members` → group community, `team.university_coordinators` → university;
     `is_published` false, `linkedin_url` null) when the table is empty.
  The seeder runs with the activity log disabled and inside `runUnrestricted` (Phase 2 seeding rule). Settings come from the settings
  migrations (§2.6), not from the seeder. The Phase 2 demo seeder already creates a second institution (B) with an institution admin,
  a teacher and students, plus public organizations of tiers gold/silver/community: the isolation tests of §13 reuse them.
- **Demo**: no landing rows (showcase is read at runtime, P3-D). `DemoUserSeeder` runs in `local`, `testing`, `demo`.
- `docs/CONTENT_TO_FILL.md` is generated by T4's command from the manifest (§13 T4) and committed.

---

## 13. Tests required (Pest; each owner under its own directory; run the narrowest set)

### 13.1 Per owner
**Core** — `tests/Feature/PublicSite/Core/**`, `tests/Unit/PublicSite/**`:
enums (labels exist in 3 locales; `SectionType` helpers: pinned/hideable/repeatable/allowedPages/class names); schema (columns/indexes exist);
models (casts, translatable, uuid route keys, relations, scopes, factories and states, `AppRelease::current()/toPublicArray()`,
`NewsletterSubscriber` signed URLs); every policy incl. business rules (pinned delete, non-repeatable create, testimonial approve without
consent denied, release delete only draft, no create/update of subscribers, media_cell vs teacher/student); permissions config vs Shield
(`RoleAuditTest` equivalent + `asr:permissions-matrix --check`); `PublicSiteSeeder` idempotent and non-destructive (edit a section, reseed,
edit kept); routing: `/`, `/fr`, `/en/about` render `public/Page` with the right `app.locale`/`dir`, `/fr/privacy`; unknown prefix 404; redirect rule
(explicit session fr → `/about` 302 `/fr/about`; Accept-Language fr alone → 200 Arabic; member locale en → redirect); `locale.switch` maps
`/fr/about` → `/en/about`; shared `site` prop shape; `AddRobotsTag` (noindex outside indexable public pages and in non-indexable env);
`Placeholder`/`LocalizedValue` (production strips, local keeps); `ShowcaseRepository` enabled only in configured envs, offsets → dates;
`SectionRegistry` convention + fallbacks; `SiteImages` default vs uploaded (fake disk); `CompanyProfile` reader; `ContentVersion` bump on save
of each listed model and settings group; `PublicPageBuilder` cache hit/miss, preview bypass, hidden/empty dropping; preview route (signed +
authorized; expired/unsigned/teacher → 403); icon catalogue parity PHP/TS; I18n tests still green with the per-locale loader.
Core also covers: **role × permission matrix** (`RoleMatrixTest`: admin, institution_admin, media_cell, teacher, student, partner × every new
resource, page and custom action — institution_admin and partner get 403 everywhere; media_cell gets 403 on NewsletterSubscriber,
ContactMessage, AppRelease and the consent document) and `RoleAuditTest`/`RolesAndPermissionsTest` updated; seeder prunes
`View:ManageHomepageSettings` from an existing DB; **rule R1**: with an institution-B student `actingAs`, a cold-cache `GET /` stores
the same `site` chrome and page build as a guest (assert cached arrays equal), the same for a national admin switched to B, and
`PublicPageBuilder::build()` inside `runFor(B)` still returns platform-wide data; **activity**: a national admin switched to B edits a
FaqItem → the entry's `institution_id` is null and B's institution admin cannot list or view it; a section reorder entry likewise;
`ContentVersion` with the `database` cache store (first `bump()` stores a value; `current()` after a cache flush is greater than before);
`LocalizedValue`/`PublicSiteMode::showsPlaceholders()` (local keeps, `demo` and production strip; fr placeholder + filled ar → ar text with
`lang` ar; preview shows `website.preview.to_fill`); `SafeUrl` (`javascript:alert(1)`, `JaVaScRiPt:`, `data:`, `//evil.test`, `\x01/x` → null;
`/x`, `#y`, `https://a.test` kept); `SafeMarkdown` strips raw HTML and `javascript:` links; `ShowcaseRepository::ENUM_FIELDS` matches every
dataset; `CompanyProfile::university()` reads the primary institution and returns `logo` null until a logo exists; `AddRobotsTag` on a
Filament panel response (`/admin/login` carries `X-Robots-Tag: noindex, nofollow`); upload limits (`config('media-library.max_file_size')` =
100 MB, Livewire rules `max:102400`); `POST /newsletter/unsubscribe/{signed}` without a CSRF token is not 419; `site.module_nav` empty with
every module off.

**T1** — `tests/Feature/PublicSite/Frontend/**`: `NoThirdPartyRequestsTest` (scan `resources/js`, `resources/views`, `resources/css` for
`http(s)://` origins; allowlist: `www.youtube-nocookie.com` and `www.youtube.com` (click-only, in VideoFacade), `www.openstreetmap.org` (link),
`schema.org` (JSON-LD context) — each entry justified); `FontSubsetTest` (fonts.css imports only arabic-/latin- subset files and Inter `wght.css`);
`LogicalDirectionClassesTest` stays green; footer links `/privacy#law-18-07` (and `/fr/…`, `/en/…`) and "Cookie settings"; module nav entries
render only from `site.module_nav`; `app.blade.php` adds only font preloads of existing build files; `vue-tsc`, ESLint and Prettier clean on T1 files.

**T2** — `tests/Feature/PublicSite/Sections/Narrative/**`: one presenter test per T2 type: shape of `data` in ar and fr, live vs showcase vs empty
per §3.4, placeholders stripped in production, hrefs localized, metric hiding (< 1, null), hero variant a/b chosen from `SectionContext`, app
`prerelease` vs `available` (with an `AppRelease::factory()->published()->withApk()`), feature tour `coming soon` flags, `values_block` reads
`values.json`; a stored `javascript:` href comes out null; a long text filled only in Arabic is returned on the fr page with `<key>_lang` = ar;
featured_now/news_social read `FeaturedContent` first (a fake provider registered in the test wins over showcase); the hero preload is typed
AVIF when an AVIF srcset exists, else WebP; type forms instantiate (`components()` returns fields whose state paths start with `content.`/`options.`).

**T3** — `tests/Feature/PublicSite/Content/**`: resources (list/create/edit/delete per role: admin, media_cell allowed; teacher/student forbidden),
testimonial workflow (approve requires consent, reject needs reason, edit of an approved testimonial → pending, activity entries), photo shown only
with consent, consent document never public and hidden/forbidden without `ViewConsent:Testimonial` (media_cell), withdraw consent (fields
cleared, media deleted, unpublished, activity entry) for testimonials and team members, site image upload → `SiteImages::get()` returns srcsets,
reset to default, **an SVG upload is rejected**, **an uploaded JPEG with GPS EXIF yields public conversion files without EXIF**
(`exif_read_data` on every public file returns no `GPS*` key) and the original lives on the `local` disk, press photo `download` conversion is
a JPEG ≤ 3000 px, `javascript:` URLs refused by form rules (media mention url, linkedin_url, video_url), presenters for testimonials/partners
(live `Organization::public()->ordered()` grouped by tier `rank()`, non-public or inactive organizations excluded, showcase fallback with the
tier mapping strategic/partner/supporter/other → Strategic/Gold/Silver/Community, monogram tiles, logo `card` URL)/team (published only,
grouped)/media mentions (outlet types tv/radio/press/web all mapped, web → Online)/faq (grouped by category in enum order, anchors
`faq-<category>`, category filter, answers rendered by `SafeMarkdown`).

**T4** — `tests/Feature/PublicSite/Pages/**`: public pages resource (access per role, SEO save per locale, og upload), sections relation manager
(reorder **bumps `ContentVersion`** and writes one `reordered` activity entry; a crafted `reorderTable` order that puts the hero last leaves the
hero at `sort_order` 0 and first on `/`; move up/down actions; toggle visible, hero not hideable/deletable, add only allowed non-present types,
a second `rich_text` gets anchor `<anchor>-2`, duplicate anchor refused by the form, delete repeatable; a `javascript:` href in a section form
is refused), **`SectionFormsTest`**
iterating every `SectionType` case: the edit form renders and saves for the current record of that type (re-run by the integrator after all tracks),
preview page builds a signed URL per locale/width/variant, company profile page (save, validation, ar required, activity log `settings`), app releases
(upload computes size + sha256, publish/withdraw, delete only draft; a fake ZIP named `.apk` containing `AndroidManifest.xml` and
`classes.dex` is accepted; a PDF renamed `.apk` is rejected with the translated error; a file over `apk_max_kb` is rejected with a translated
message), `GET /app/download` (streams with the APK content type, increments `download_count` without `Range` and with `Range: bytes=0-`, not
with `Range: bytes=1000-`, calls the recorder, 404 without a published release), QR SVG for the download URL (`AppQrCode::svg()` returns a
non-empty `<svg` with a path), company profile page (lead faculty select lists only primary-institution faculties; the university link points to
the institution edit page), `asr:content-check` (exit 0 on a clean
production-like state; exit 1 when a visible section shows a placeholder in production; 0 when that section is hidden; 1 when a required field is
null and its section visible; agreement signed without `agreement_signed_at` → 1 (through `AgreementSource`); the primary institution's
`name` is checked and its null `website`/`logo` are reported as optional `maps_to` rows; `--json` output), `asr:content-to-fill --check` (fails when
`docs/CONTENT_TO_FILL.md` is stale; lists `university.logo → institution.primary.logo` with its admin location and `privacy.anpdp_reference`),
fact sheet page, presenters of T4 types, removal of `ManageHomepageSettings`.

**T5** — `tests/Feature/PublicSite/Engagement/**`: contact (validation, honeypot `hp_field`, throttle message, stored fields incl. consent
version, admin notification to `ViewAny:ContactMessage` holders only, recorder called; **a signed-in institution-B student submits → the
national admin receives the database notification and B's institution admin does not**), contact resource actions/status/restore/force delete; newsletter subscribe
(pending + queued notification with a valid temporary signed link in the subscriber's locale; same response for confirmed/pending/new; resend
throttle), confirm (valid → confirmed + recorder; tampered/expired/missing → invalid page), unsubscribe (GET page, POST deletes), feature flag off →
404; export (admin only — media_cell 403 —, CSV header + confirmed rows only, BOM, a subscriber `=cmd@example.com`-style cell is escaped by
`EscapeFormula`, activity entry with `institution_id` null, nothing written to disk); one-click unsubscribe POST without CSRF token works with
a valid signature and 403s without; `asr:purge-public-data` (each rule and boundary, incl. open contact messages older than 2 × retention);
partner form section: presenter props equal the P2 controller's props (`PartnerApplicationFormProps`), a valid payload with `interests[]`,
`privacy_consent`, `terms` posted to `partners.apply.store` from `/fr/for-partners` redirects back to `/fr/for-partners` with the success flash,
honeypot `homepage` stores nothing; P2's `tests/Feature/PartnerApplications/**` still green after the form extraction; erasure (§8.5:
account deletion archives the member's testimonials and deletes their photo; purge force-deletes them and deletes contact messages/newsletter
rows by user id or e-mail; export includes contact messages, subscription, testimonials); `news_social` and `contact_details` presenters (press
variant, social links only when filled and safe, map link from coordinates).

**T6** — `tests/Feature/PublicSite/Seo/**`, `…/Stats/**`, `…/Tracking/**`: `PageSeoBuilder` (titles/descriptions per locale, canonical, alternates +
x-default, og image URL — cached file URL when present —, robots by env and `is_indexable`, fr page with only Arabic meta falls back to the
fr default description, not the Arabic meta), JSON-LD (Organization omits placeholders, EducationalOrganization from the primary institution,
FAQPage only on each category's canonical page — no item id appears in two pages' JSON-LD, contact emits none —, MobileApplication only with a
current release, Event/NewsArticle unit shapes, valid JSON with `<` escaped), sitemap (every indexable URL × 3 locales, alternates, valid XML),
robots (both modes; **every sitemap URL is allowed by the generated rules** through a prefix/`$` matcher; `/terms`, `/partners/apply` allowed;
`/admin/x`, `/partner`, `/_t` disallowed), OG endpoint (PNG 1200×630 when PANGO available and the Arabic probe passes — the Arabic title render
differs from the tofu reference — else the fallback chain is asserted; a title with `<b>&` is escaped; known keys bypass the limiter; cache
reuse), PublicStats (live definitions with factories — a partner user, an institution admin without member profile and a non-public organization
are **not** counted —; showcase sums, unavailable null, cache + lock, `RefreshPublicStats` refreshes, schedule entry exists via `Schedule::events()`;
**cold cache under an institution-B student, under a national admin switched to B, and a refresh under a hydrated restricted Context all store
the guest's platform-wide numbers**), tracking endpoint at `/_t` (allowlist, invalid event 422, bots dropped, no cookie without consent, `asr_vid`
with consent, GPC/DNT → no identifier, throttle → 204, no `user_id` column), sign-up listener (variant + visitor id only with consent), hero variant
resolver (single, split, sticky with consent), funnel page (access, numbers on a seeded scenario, zero-division guard), public site settings page,
privacy page shows every retention value from config and the `#law-18-07` section (ANPDP line hidden while null), cookies page lists the session
cookie, `XSRF-TOKEN`, the theme key, `asr_consent`, `asr_vid`, `asr_hv` and the language-suggestion key.

**Integrator** — `tests/Feature/Integration/PublicSite/**`: home in demo mode renders the 16 sections with showcase badges; home in production mode
with seeded placeholders contains no `[TO FILL` and `asr:content-check` fails; section builder reorder/hide reflected on `/`; site image swap reflected;
newsletter journey (subscribe → mail → confirm → unsubscribe); contact journey (submit → admin notification → admin list); partner application from
`/for-partners#apply` → admin list (P2); tracking journey (page view, `cta_join`, registration → funnel numbers); A/B split → report per variant; locale
journey (`/fr/about` → switch to ar → `/about`; hreflang/canonical consistent; sitemap lists each); app release journey (upload → `/app` shows version,
size, checksum, QR → download counted). Updates of Phase 1 tests listed in §14.
**`tests/Feature/Integration/PublicSite/IsolationTest.php`** (two-institution scenario from the P2 demo data: institution B with its
institution admin, a teacher and students): B users browse every public page with a cold cache → public numbers, partner list and
members-by-faculty equal the guest's (platform-wide / primary institution); a B student submits the contact form and subscribes → rows stored,
national admin notified, activity entries with `institution_id` null; B's institution admin gets 403 on every Phase 3 admin resource, page and
widget, does not see Phase 3 activity entries, and no Phase 3 permission appears in their role; a national admin switched to B edits a section →
`/` reflects it for guests and the entry is national-only. Phase 2's `tests/Feature/Isolation/**` stays green.

### 13.2 Commands owners run (narrowest; private compiled views)
`wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run env VIEW_COMPILED_PATH=/tmp/asr-views-<agent> php artisan test --compact tests/Feature/PublicSite/<Area>`

---

## 14. File ownership (Phase 3)

Only the owner edits a file. Need a change elsewhere? Describe it in your final report. "Edit-only" = use the Edit tool for targeted changes,
never rewrite the file.

| Owner | Files |
|---|---|
| **Core-Domain** `p3-core-domain` (stage 1) | `app/Enums/{PublicPageKey,LegalPageKey,SectionType,SectionEmptyBehaviour,SectionSource,FaqCategory,TestimonialAudience,TestimonialStatus,TeamGroup,MediaMentionKind,AgreementStatus,AgreementType,AppReleaseStatus,ContactCategory,ContactMessageStatus,NewsletterSubscriptionStatus,PublicMetric,PublicChart,ConversionEventType,HeroExperimentMode,ShowcaseDataset}.php` (**not** `PartnerTier`: Phase 2's); `app/Filament/Navigation/NavigationGroup.php` (Edit-only); `app/Models/{PublicPage,PageSection,SiteImage,FaqItem,Testimonial,TeamMember,MediaMention,AppRelease,ContactMessage,NewsletterSubscriber,ConversionEvent}.php`, `app/Models/Contracts/PlatformLevel.php`, `app/Models/Concerns/{HasPublicImageConversions,LogsPlatformActivity}.php`; `app/Policies/{PublicPage,PageSection,SiteImage,FaqItem,Testimonial,TeamMember,MediaMention,AppRelease,ContactMessage,NewsletterSubscriber}Policy.php`; `app/Providers/AppServiceProvider.php` (Edit-only: `Gate::policy` lines), `app/Providers/InstitutionServiceProvider.php` (Edit-only: the Activity `creating` listener skips `PlatformLevel` subjects and `asr.activity.platform_logs`, §2.3); `app/Settings/{CompanyProfileSettings,PublicSiteSettings}.php`; `config/{asr,asr-permissions,filament-shield,settings,media-library}.php` (`settings`: register the two classes, auto-discovery is `[]`; `media-library`: Edit-only, `max_file_size`), `config/livewire.php` (new, full published copy, §2.5); `database/migrations/2026_11_18_3000*` (…300001–…300011; no organizations migration), `database/settings/2026_11_18_3001*`, `database/factories/{…new models…}Factory.php`, `database/seeders/{PublicSiteSeeder,DatabaseSeeder,DemoUserSeeder}.php`, `database/seeders/RolesAndPermissionsSeeder.php` (Edit-only: prune permissions absent from config, §9.5), `database/data/landing/**`, `database/data/showcase/**`; `lang/*/{enums,navigation,models,asr}.php`; `docs/permissions.md`; `tests/Pest.php` (Edit-only: helpers), `tests/Feature/PublicSite/Core/Domain/**`, `tests/Unit/PublicSite/Domain/**`, `tests/Feature/Core/{NavigationGroupTest,RolesAndPermissionsTest,SettingsTest,DatabaseSeederTest}.php` (Edit-only), `tests/Feature/Admin/RoleAuditTest.php` or its Phase 2 equivalent (Edit-only) |
| **Core-Platform** `p3-core-platform` (stage 1, parallel with Core-Domain) | `app/Providers/PublicSiteServiceProvider.php` (new), `bootstrap/providers.php`, `bootstrap/app.php` (Edit-only); `app/Support/PublicSite/**` **except** the T6 files below and `Sections/Presenters/*Presenter.php` other than `FallbackPresenter.php` (includes the stubs `AppQrCode.php` → T4 and `Seo/PageSeoBuilder.php`, `Stats/CachedPublicStats.php`, `Tracking/*` → T6, plus `SafeUrl`, `SafeMarkdown`, `Agreements/**`, `Featured/**`); `app/Http/Middleware/{UseRouteLocale,RedirectToPreferredLocale,AddRobotsTag}.php`, `app/Http/Middleware/HandleInertiaRequests.php` (Edit-only: `site` prop), `app/Http/Controllers/LocaleController.php` (Edit-only), `app/Http/Controllers/PublicSite/{PublicPageController,LegalPageController,PreviewController}.php` + the controller/request/job/listener/command stubs listed below; `app/Filament/Concerns/ConfiguresAsrPanel.php` (Edit-only: append `AddRobotsTag` to `->middleware([...])`); `app/Filament/Support/TranslatableFieldset.php`, `app/Filament/Admin/Pages/Settings/AsrSettingsPage.php` (Edit-only: `translatableFieldset()` delegates to `TranslatableFieldset::make()`); `app/Filament/Admin/Pages/Dashboard.php` (Edit-only: add `ContentToFillWidget` to `getWidgets()`), the stub `app/Filament/Admin/Widgets/ContentToFillWidget.php` (→ T4); `app/Filament/Admin/Resources/PublicPages/Sections/{SectionForm,GenericSectionForm}.php`; `routes/web.php`, `routes/console.php`; `lang/*/website.php`, `lang/*/engagement.php` (stub with `errors.rate_limited` only → T5); `resources/js/pages/public/Page.vue`, `resources/js/pages/Home.vue` (delete), `resources/js/components/sections/FallbackSection.vue`, `resources/js/composables/usePublicSite.ts`, `resources/js/lib/{icons,format}.ts`, `resources/js/types/{public.d.ts,index.d.ts}`, `resources/js/i18n/index.ts`, `resources/js/i18n/messages/*` (new), `resources/js/i18n/locales/*/home.json` (delete), the empty namespace stubs `resources/js/i18n/locales/*/{site,ui,landing,content,pages,engage,consent}.json`, `resources/js/app.ts`, `resources/js/ssr.ts` (locale loading only); the Vue/TS stubs listed below; `tests/Feature/PublicSite/Core/Platform/**`, `tests/Unit/PublicSite/Platform/**`, `tests/Feature/Core/LocaleControllerTest.php` (Edit-only), `tests/Feature/I18n/**` incl. `Support/TranslationCatalog.php` (Edit-only, only if the loader change requires it), `tests/Feature/Auth/TranslationFilesTest.php`, `tests/Feature/Auth/PublicPagesTest.php` (home now `public/Page`) |
| **T1** layout, design system, performance | `resources/js/layouts/PublicLayout.vue`, `resources/js/components/site/**`, `resources/js/components/charts/**`, `resources/js/components/ui/**`, `resources/js/components/brand/**`, `resources/js/components/{FlashMessages,LegalSection}.vue`, `resources/js/composables/{useMotion,useDirection,useLocale,useTheme}.ts`, `resources/js/lib/{routes,utils}.ts`, `resources/js/i18n/locales/*/{app,nav,locale,theme,brand,footer,site,ui}.json`, `resources/css/app.css`, `resources/css/brand/fonts.css`, `resources/css/brand/base.css` (Edit-only), `resources/views/app.blade.php` (Edit-only, `<head>` font preloads only), `tests/Feature/PublicSite/Frontend/**`, `tests/Feature/Auth/PublicLayoutNavigationTest.php` |
| **T2** narrative sections | for types hero, who_we_are, partnership, feature_tour, audiences, how_it_works, live_impact, featured_now, app_showcase, final_cta, values_block, pillars, page_hero, use_cases, benefits, rich_text: `app/Support/PublicSite/Sections/Presenters/<Studly>Presenter.php`, `app/Filament/Admin/Resources/PublicPages/Sections/<Studly>SectionForm.php`, `resources/js/components/sections/<Studly>Section.vue`; `resources/js/components/landing/**`; `resources/js/i18n/locales/*/landing.json`; `lang/*/sections.php`; `tests/Feature/PublicSite/Sections/Narrative/**` |
| **T3** content library | types testimonials, partners, team, media_mentions, faq (presenter, form, Vue as above); `app/Filament/Admin/Resources/{SiteImages,FaqItems,Testimonials,TeamMembers,MediaMentions}/**` (incl. the Withdraw consent actions and the consent-document download action); `public/images/site/**` except `og-default.png`; `resources/js/components/content/**`; `resources/js/i18n/locales/*/content.json`; `lang/*/site-content.php`; `tests/Feature/PublicSite/Content/**` |
| **T4** page builder, company profile, app, about/impact/media kit | types story_timeline, mission_vision_values, asr_concept, agreement, app_download, install_guide, app_requirements, app_permissions, app_releases, app_troubleshooting, impact_reports, brand_assets, brand_colors, official_descriptions, press_photos, fact_sheet (presenter, form, Vue); `app/Filament/Admin/Resources/PublicPages/{PublicPageResource.php,Pages/**,RelationManagers/**,Schemas/**,Tables/**}`, `app/Filament/Admin/Resources/AppReleases/**`, `app/Filament/Admin/Pages/Settings/ManageCompanyProfileSettings.php` (+ delete `ManageHomepageSettings.php`), `app/Filament/Admin/Widgets/ContentToFillWidget.php`, `resources/views/filament/admin/public-pages/**` (preview iframe view), `app/Http/Controllers/PublicSite/{FactSheetController,AppDownloadController}.php`, `app/Console/Commands/{ContentCheckCommand,ContentToFillCommand}.php` (`asr:content-check`, `asr:content-to-fill`), `app/Support/PublicSite/AppQrCode.php` (body of Core's stub), `docs/CONTENT_TO_FILL.md`, `resources/js/pages/public/FactSheet.vue`, `resources/js/components/pages/**`, `resources/js/i18n/locales/*/pages.json`, `lang/*/pages.php`, `tests/Feature/PublicSite/Pages/**`, `tests/Feature/Settings/ManageHomepageSettingsTest.php` (delete) |
| **T5** engagement | types contact_form, contact_details, news_social, newsletter_signup, partner_application_form (presenter, form, Vue); `app/Http/Controllers/PublicSite/{ContactMessageController,NewsletterController}.php`, `app/Http/Requests/PublicSite/{StoreContactMessageRequest,SubscribeNewsletterRequest}.php`, `app/Notifications/PublicSite/**`, `app/Listeners/PublicSite/RecordPartnerApplicationConversion.php`, `app/Console/Commands/PurgePublicDataCommand.php` (`asr:purge-public-data`), `app/Filament/Admin/Resources/{ContactMessages,NewsletterSubscribers}/**`, `resources/views/mail/public-site/**` (if a custom mail view is needed), `resources/js/pages/public/NewsletterStatus.vue`, `resources/js/components/engage/**`, `resources/js/i18n/locales/*/engage.json`, `lang/*/engagement.php` (after Core's stub); **Phase 2 partner form UI**: `app/Support/Partners/PartnerApplicationFormProps.php` (new), `app/Http/Controllers/PartnerApplicationController.php` and `app/Http/Requests/Partners/StorePartnerApplicationRequest.php` (Edit-only: use the props class; optional `redirect_to` allowlist only if needed, §8.3), `resources/js/pages/partners/**`, `resources/js/components/partners/**`, `resources/js/i18n/locales/*/partners.json`, `lang/*/become-partner.php` (Edit-only), `tests/Feature/PartnerApplications/**` (Edit-only); `tests/Feature/PublicSite/Engagement/**`; `app/Actions/Account/**` except `BuildProfileChecklist.php` (Edit-only, limited to Law 18-07 follow-through, §8.5: export includes contact messages, newsletter subscription and testimonials; `DeleteAccount` archives the member's testimonials and deletes their photos; `PurgeDeletedAccount` force-deletes them and deletes contact messages and newsletter rows linked by `user_id` or e-mail; tests in `tests/Feature/PublicSite/Engagement/`) |
| **T6** SEO, stats, measurement, legal | `app/Support/PublicSite/Seo/{PageSeoBuilder,JsonLd,OgImageRenderer}.php`, `app/Support/PublicSite/Stats/{CachedPublicStats}.php` + `Stats/Providers/**`, `app/Support/PublicSite/Tracking/{DatabaseConversionRecorder,SettingsHeroVariantResolver}.php`, `app/Jobs/RefreshPublicStats.php`, `app/Listeners/PublicSite/RecordSignUpConversion.php`, `app/Http/Controllers/PublicSite/{TrackConversionController,SitemapController,RobotsController,OgImageController}.php`, `app/Http/Requests/PublicSite/TrackConversionRequest.php`, `app/Console/Commands/GenerateOgImagesCommand.php` (`asr:og-images`), `app/Filament/Admin/Pages/{ConversionFunnel,Settings/ManagePublicSiteSettings}.php` + `resources/views/filament/admin/conversion-funnel/**`, `public/images/site/og-default.png`, `resources/fonts/og/**` (§5.4), `resources/js/components/seo/**`, `resources/js/components/consent/**`, `resources/js/lib/tracking.ts`, `resources/js/pages/legal/**`, `resources/js/i18n/locales/*/{consent,legal}.json`, `lang/*/{seo,analytics}.php`, `tests/Feature/PublicSite/{Seo,Stats,Tracking}/**` |
| **Integrator** (after tracks; reviews run alongside) | `tests/Feature/Integration/PublicSite/**`; Edit-only fixes in Phase 1 tests touched by the new home and the retired homepage page: `tests/Feature/Auth/RootViewTest.php`, `tests/Feature/Settings/{SettingsAccessTest,SettingsTranslationsTest,SettingsServiceProviderTest}.php`, `tests/Feature/Admin/RoleResourceTest.php`, `tests/Feature/Integration/{LocaleSwitchTest,CrossModuleConsistencyTest,MediaCellAccessTest}.php`; `scripts/smoke-test.sh`, `scripts/lighthouse.sh` (new), `scripts/budgets.mjs` (new, gzip budgets from the Vite manifest); `public/robots.txt` (delete); `.github/workflows/ci.yml`; `.env.example`; `CHANGELOG.md`, `docs/decisions.md`, `docs/development.md`, `docs/stack-compatibility.md`, `docs/ROADMAP.md` (Edit-only, Phase 9 line), `README.md`, `AGENTS.md`; `lang/*/settings.php` (Edit-only: drop homepage keys if unused); final builds |

**Stubs Core must create** (minimal, valid, type-checked; the owner replaces the body, never the signature):
- PHP: `Seo/PageSeoBuilder.php` (title/description/canonical/alternates from the page row, robots, `json_ld` null), `Stats/CachedPublicStats.php`
  (all unavailable), `Tracking/DatabaseConversionRecorder.php` (no-op), `Tracking/SettingsHeroVariantResolver.php` (settings value or 'a');
  controllers `FactSheetController`, `AppDownloadController` (404), `ContactMessageController` (back()), `NewsletterController` (back()/invalid page),
  `TrackConversionController` (204), `SitemapController` (empty urlset), `RobotsController` (`Disallow: /`), `OgImageController` (redirect to
  `og.default`); Form Requests `StoreContactMessageRequest`, `SubscribeNewsletterRequest`, `TrackConversionRequest`; `App\Jobs\RefreshPublicStats`
  (calls `PublicStats::refresh()` inside `runUnrestricted`); listeners `RecordSignUpConversion`, `RecordPartnerApplicationConversion` (no-op);
  commands `PurgePublicDataCommand` (`asr:purge-public-data`, prints 0) so `routes/console.php` can schedule them; `AppQrCode::svg()` (empty
  `<svg/>`, → T4); `App\Filament\Admin\Widgets\ContentToFillWidget` (`canView()` false, → T4); `lang/{ar,fr,en}/engagement.php` with
  `errors.rate_limited` only (→ T5).
- Vue/TS: `components/site/{SectionShell,ResponsiveImage,ScrollCarousel,LogoMarquee,AnimatedCounter,VideoFacade,BackgroundVideo,PhoneMockup,EmptyState,IconBadge,MapFacade}.vue`,
  `components/charts/{BarChart,LineChart}.vue`, `components/seo/SeoHead.vue`, `components/consent/ConsentBanner.vue` (renders nothing; exports
  `openConsentSettings`), `composables/useMotion.ts`, `lib/tracking.ts` (no-op), `pages/legal/Cookies.vue` (PublicLayout + heading),
  `pages/public/{FactSheet,NewsletterStatus}.vue` (minimal), and empty namespace files `{site,ui,landing,content,pages,engage,consent}.json` (`{}`)
  in the three locales.
- Every SectionType renders through the fallbacks until its owner adds the presenter/form/component, so the site stays bootable.

**Order of work**:
- **Stage 1 — Core, as two parallel agents with disjoint files** (or one agent holding both rows when the orchestrator runs a single Core):
  - *Core-Domain* first writes, in this order and before anything else, the enum classes and the model class skeletons of §2.1/§2.3
    (namespaces, interfaces, casts and the public method signatures with simple bodies) and `App\Models\Contracts\PlatformLevel`, then
    migrations, factories, policies, permissions/Shield/settings config, settings classes and migrations, `PublicSiteSeeder`, the Activity
    listener edit, domain tests.
  - *Core-Platform* codes against the signatures of §2 and starts at once on files that do not touch models (SafeUrl, SafeMarkdown,
    LocalizedValue, Placeholder, PublicSiteMode, LocalizedUrl/LocalizedRoutes, middleware, routes, Vue shell, types, i18n loader, stubs).
    Bootability rule (CLAUDE.md rule 9): until Core-Domain's skeletons exist, Core-Platform references Domain classes only inside method
    bodies or through string event names (`'eloquent.saved: App\Models\PageSection'`), never in code executed at boot (providers, route
    files, config). Its tests that need models run after Core-Domain reports its skeletons in place.
  - Stage-1 gate (both): own tests green, `php artisan route:list`, an in-memory `migrate --seed` test, full Phase 1–2 suite green, stubs in
    place.
- **Stage 2** — T1–T6 in parallel. T1 and T6 may start as soon as Core-Platform's Vue/TS stubs and `types/public.d.ts` exist (their first
  files depend on no model); the others start after the stage-1 gate.
- **Stage 3** — Integrator, while reviewers read the tracks' diffs.

**Integrator duties** (beyond the files above): run the full gate (§17.11); re-run T4's `SectionFormsTest`; update the Phase 1 tests and the smoke
test for the new home (component `public/Page`, hero headline from `LC.hero.headline`), the locale URLs (switching to fr then requesting `/`
now answers 302 to `/fr`; follow it) and SSR head checks (`<link rel="alternate" hreflang`, `application/ld+json`, `og:image`); add CI steps
(`asr:content-to-fill --check`, `asr:content-check` report mode, grep of `[TO FILL` in `public/build` + `bootstrap/ssr`, the gzip budget script of
§10.4, and a `lighthouse` job on ubuntu-latest: `sudo apt-get install -y nginx` (CI runner only), nginx serving `public/` with `gzip on` for
text/css/js/json/svg/xml (pre-compressed `gzip_static` for `public/build` when the build emits `.gz`, otherwise dynamic gzip) and proxying PHP
to `php-fpm` from setup-php (or to `php artisan serve` as upstream), the SSR server running, `ASR_SEO_INDEXABLE=true`; `npx --yes
lighthouse@13.5.0` against nginx with thresholds asserted by a small inline Node script) — `artisan serve` alone does not compress, which would
fail the ≥ 95 mobile gate for setup reasons; write `scripts/lighthouse.sh` for local runs from WSL (`CHROME_PATH="/mnt/c/Program Files
(x86)/Microsoft/Edge/Application/msedge.exe"`, `--chrome-flags="--headless=new"`, mobile and desktop presets, reports under
`storage/lighthouse/`) and state in `docs/development.md` that local WSL numbers (uncompressed `artisan serve`) are indicative and CI's are
binding; if the Windows Edge launch from WSL fails, rely on the CI job and say so in the summary; document the upload limits (§2.5) in
`docs/development.md` and the deploy checklist; coordinate fixes with owners when budgets fail; write the ADRs (§0.4 P3-A…P3-Q + the
Phase 2 name check + the P3-K amendment of ADR-046 + the consent-version reasoning of §10.8), add to `docs/ROADMAP.md` Phase 9 "rebind
`AgreementSource` to the registry and migrate the `agreement_*` settings", CHANGELOG and docs.

---

## 15. Working rules for parallel agents

1. **Read first**: CLAUDE.md, this contract, `docs/architecture/phase-1-contract.md`, `docs/architecture/phase-2-contract.md` (§1 of this
   contract lists what Phase 3 uses from it), `docs/decisions.md`, `.ai/rules` if present.
2. **Ownership**: edit only your files (§14). Shared files listed as Edit-only are edited with the Edit tool, in small hunks, never rewritten.
   Where this contract says "Core", the owning half (Core-Domain or Core-Platform) is the one whose §14 row lists the file; the two halves
   never edit each other's files and report cross-needs to each other through their final reports (or SendMessage when available).
   Phase 2 files reassigned in Phase 3 (T5: partner form UI; Core: `InstitutionServiceProvider`, `ConfiguresAsrPanel`, `Dashboard.php`,
   `RolesAndPermissionsSeeder`, `config/settings.php`) are Edit-only and keep every Phase 2 test green.
   Do not create files in another owner's directory. No track edits `routes/web.php`, `routes/console.php`, `bootstrap/*`, `config/*`,
   `database/**`, `HandleInertiaRequests.php`, `app.ts`, `ssr.ts`, `types/*.d.ts`, `lang/*/{enums,models,navigation,asr,website}.php` — report needs instead.
3. **No migrations by tracks.** A missing column is reported; the integrator adds an additive migration if the orchestrator agrees.
4. **No installs**: no `composer require`, `npm install`, downloading `npx` runs or global tools (running binaries already in
   `node_modules/.bin`, such as eslint, prettier and vue-tsc, is fine), except the integrator's `npx --yes lighthouse@13.5.0`
   (npm metadata checked 2026-11-16: lighthouse 13.x requires Node ≥ 22.19, Node 26 installed; it is a transient tool, not a project dependency).
5. **Commands**: through `scripts/run` (CLAUDE.md). Tests with a private compiled-view path (§13.2). Never run `npm run build`/`dev`,
   `migrate`/`migrate:fresh` on the dev database, `config:cache`, `route:cache`, `optimize`, `filament:optimize`, `lang:update`. Builds are the
   integrator's.
6. **Formatting/analysis on your own paths only**: `vendor/bin/pint --format agent <your files>` (never `--dirty`, it would touch other agents'
   files); `vendor/bin/phpstan analyse <your paths> --memory-limit=768M` clean at level 6; frontend: `npx eslint <your files>`,
   `npx prettier --check <your files>`, `npm run types` (fix only errors in your files; report others).
7. **Verify APIs** in `vendor/` / `node_modules/` before use (Filament docs in `vendor/filament/*/docs`). Never guess a method.
8. **Rules from CLAUDE.md** apply: translations in 3 languages with identical keys (Arabic first), logical RTL utilities only, policies + Form
   Requests, enums with labels, attribute-style models, Pest tests for every policy/endpoint/transition, privacy (no third-party requests on
   load, private disk for consent documents and APKs, signed URLs), Octane-safe code (no static mutable state; `scoped` bindings).
9. **Content honesty**: never type a company fact; use CMS fields. Demo copy only from `database/data/showcase/` and only behind
   `PublicSiteMode::showcaseEnabled()`.
10. **Final report** (each agent): files created/changed, tests run with results, deviations, requests for other owners, open risks.

---

## 16. Verified API references (checked 2026-11-16)
`vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php` (`reorderable($column)`), `vendor/filament/tables/src/Columns/ToggleColumn.php`,
`vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php`, `vendor/filament/forms/src/Components/{Repeater,Builder}.php`
(`reorderable()`), `vendor/filament/schemas/src/Components/{Section,Tabs,Fieldset,Grid,View}.php`, `vendor/filament/forms/src/Components/ViewField.php`,
`vendor/filament/spatie-laravel-media-library-plugin/src/Forms/Components/SpatieMediaLibraryFileUpload.php` (`collection`, `conversion`,
`customProperties`, `responsiveImages`), `vendor/filament/notifications/src/Notification.php` (`sendToDatabase`), `vendor/filament/actions/src/ExportAction.php`
(not used: streamed CSV instead), `vendor/solution-forest/filament-translate-field/src/Forms/Component/Translate.php` (child names `name.locale`),
`vendor/spatie/laravel-medialibrary/src/Conversions/Conversion.php` (`withResponsiveImages`, `nonQueued`, `queued`, `__call` manipulations),
`…/MediaCollections/Models/Media.php` (`getSrcset`, `hasGeneratedConversion`, `getAvailableUrl`), `…/MediaCollections/MediaCollection.php`
(`singleFile`, `acceptsMimeTypes`, `useDisk`, `storeConversionsOnDisk`, `useFallbackUrl`), `vendor/spatie/image/src/Enums/Fit.php` (`Max`),
`vendor/spatie/image/src/Drivers/Gd/GdDriver.php` (`avif`), `vendor/spatie/laravel-settings/src/Events/SettingsSaved.php`,
`vendor/spatie/laravel-settings/src/Migrations/SettingsMigrator.php` (`add`, `update`, `delete`), `vendor/spatie/laravel-permission/src/Traits/HasPermissions.php`
(`scopePermission`), `vendor/spatie/laravel-translatable/src/HasTranslations.php` (`getTranslation`, `setTranslation`, `getTranslations`),
`vendor/laravel/framework/src/Illuminate/Console/Scheduling/{Schedule,CallbackEvent}.php` (`job`, `onOneServer`, `withoutOverlapping`),
`vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php` (`encryptCookies`, `alias`),
`vendor/laravel/framework/src/Illuminate/Routing/UrlGenerator.php` (`signedRoute`, `temporarySignedRoute`, `hasValidSignature`),
`vendor/laravel/framework/src/Illuminate/Cache/RateLimiting/Limit.php` (`perMinute`, `perHour`, `perDay`), `vendor/laravel/framework/src/Illuminate/Cache/Repository.php`
(`lock` via stores), `vendor/laravel/framework/src/Illuminate/Support/Number.php` (`format`, `abbreviate`, `fileSize`),
`vendor/inertiajs/inertia-laravel/src/ResponseFactory.php` (`render`, `location`, `defer` — not used for SEO content),
`vendor/bacon/bacon-qr-code/src/{Writer.php,Renderer/Image/SvgImageBackEnd.php}` (copy the renderer setup from `vendor/laravel/fortify/src/TwoFactorAuthenticatable.php`),
`node_modules/@inertiajs/vue3/dist/index.esm.js` (Head renders string children verbatim), `node_modules/@inertiajs/vue3/types/index.d.ts`
(`Head`, `Link`, `useForm`, `Form`, `usePage`, `router`), `node_modules/@vue/runtime-core/dist/runtime-core.d.ts` (`hydrateOnVisible`, `hydrateOnIdle`,
`defineAsyncComponent({ hydrate })`), `node_modules/@vueuse/core/dist/index.d.ts` (functions of the header), `node_modules/reka-ui/dist/index.d.ts`
(Tabs*, Accordion*, Dialog*, VisuallyHidden), `node_modules/@fontsource/*/{arabic,latin}-<weight>.css`, PHP: `Imagick::queryFormats('PANGO')` = 1,
`function_exists('imageavif')` = true in WSL (production must be checked; `ASR_IMAGES_AVIF=false` otherwise).
Added by the review (checked 2026-11-16): `vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php` (`reorderable($column,
$condition, $direction)`, `beforeReordering`, `afterReordering`, `authorizeReorder`; callbacks receive `$order`),
`vendor/filament/tables/src/Concerns/CanReorderRecords.php` (`reorderTable` = one CASE `update()` without model events; `moveTableRecord`
only in reorder mode; both `#[Exposed]`), `vendor/filament/tables/resources/views/index.blade.php:1344-1374` (built-in move buttons are
`fi-sr-only`), `vendor/filament/forms/src/Components/Concerns/CanBeValidated.php:567` (`unique(..., ?Closure $modifyRuleUsing)`),
`vendor/laravel/framework/src/Illuminate/Cache/{Repository.php:477 (add; null TTL → forever), DatabaseStore.php:214-298 (add, increment → false
on a missing key)}`, `vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php:650,665` (`encryptCookies`,
`preventRequestForgery`), `vendor/livewire/livewire/src/Features/SupportFileUploads/FileUploadConfiguration.php:116` (default `max:12288`),
`vendor/livewire/livewire/config/livewire.php:131-141` (`temporary_file_upload` keys), `config/media-library.php:52` (10 MB) and `:245`
(`image_driver` gd), `vendor/spatie/laravel-activitylog/src/Actions/LogActivityAction.php:57-67` (`beforeActivityLogged`),
`vendor/spatie/laravel-medialibrary/src/MediaCollections/Filesystem.php:154-176` (responsive images on the conversions disk),
`vendor/league/csv/src/EscapeFormula.php`, `app/Models/User.php:162` (`#[Scope] active()`), `app/Filament/Admin/Pages/Dashboard.php:33`
(explicit `getWidgets()`), `app/Filament/Concerns/ConfiguresAsrPanel.php:75` (`->middleware([...])`),
`node_modules/@fontsource/ibm-plex-sans-arabic/files/ibm-plex-sans-arabic-{arabic,latin}-700-normal.woff`, PHP `zip` and `exif` extensions
loaded, `upload_max_filesize` 20M / `post_max_size` 25M in WSL.

---

## 17. Acceptance criteria (Phase 3 gate)

Product (#2 §3.20.E + #1 §8):
1. A first-time visitor can tell, from the homepage alone, who runs the platform (company + university partnership), what it does (feature tour),
   who it is for (audiences), what impact it has had (live numbers, or honest empty states), and how to join or get the app — in ar, fr and en,
   at 360 px and desktop, light and dark.
2. Every company fact and every section is editable by an admin without code: reorder (drag and keyboard), hide, edit content and SEO text,
   preview hidden sections/variants/locales/widths; images swappable; FAQ, testimonials (consent + approval + withdrawal), team, media mentions,
   app releases editable; the partner display follows the Phase 2 organization fields (`is_public`, `tier`, `sort_order`, logo) and the
   university's name/website/logo follow the Phase 2 primary institution (one source of truth each).
3. Production (and every environment outside `asr.public_site.placeholder_environments`, `demo` included) shows no `[TO FILL` text
   (runtime stripping before locale fallback) and `php artisan asr:content-check` exits 1 while any visible section would publish
   a placeholder or misses a required field; `docs/CONTENT_TO_FILL.md` matches the manifest (`asr:content-to-fill --check`); CI greps
   `public/build` and `bootstrap/ssr` for `[TO FILL` and fails on a match.
4. Demo showcase content appears only in `local`/`demo` (badged); production shows live data or empty states; the app sections say "coming soon"
   until a release is published, then the APK downloads from `/app` (QR, version, size, date, SHA-256, install guide).
5. Newsletter: consent unticked by default, double opt-in mail, confirm, unsubscribe deletes; admin CSV export of confirmed subscribers only.
   Contact submissions and partner applications land in admin.
6. Numbers come from the database through `PublicStats`, refreshed every 5 minutes by the queued scheduled job; they are platform-wide
   whoever triggers a cache miss (rule R1, isolation test), members exclude partner and admin-only accounts.
6b. Privacy: the privacy notice describes every Phase 3 processing with retention values from config and an anchored Law 18-07 section; the
   cookies page lists every client-side store; public image files carry no EXIF; institution admins and the media cell cannot read contact
   messages, subscribers or consent documents; account deletion and consent withdrawal remove testimonials/photos.

Technical:
7. Every public page: SSR markup (smoke test), per-locale `<title>`, description, canonical, hreflang ar/fr/en/x-default, OG/Twitter tags with a
   1200×630 image, JSON-LD (Organization + EducationalOrganization on every page; FAQPage only on each category's canonical page;
   MobileApplication on `/app` with a release); `sitemap.xml` and `robots.txt` correct for indexable and non-indexable modes (every sitemap URL
   allowed); non-public responses, Filament panels included, carry `X-Robots-Tag: noindex`.
8. Tracking is first-party; no cookie or identifier before consent; GPC/DNT honoured; the funnel report shows visits → sign-ups → activated and
   `/app` → APK downloads, plus the A/B table.
9. Lighthouse (production build, SSR on, `ASR_SEO_INDEXABLE=true`, the CI job behind nginx with compression is binding; `scripts/lighthouse.sh`
   locally is indicative): homepage mobile performance ≥ 95; ≥ 90 on performance, accessibility, best practices and SEO (mobile and desktop)
   for **every** PublicPageKey and LegalPageKey path in Arabic — `/`, `/about`, `/app`, `/for-students`, `/for-teachers`, `/for-partners`,
   `/impact`, `/media-kit`, `/contact`, `/privacy`, `/terms`, `/cookies` — plus `/fr` and `/en/about`; JS/CSS gzip budgets of §10.4 met
   (measured from the Vite manifest). Scores recorded in the phase summary.
10. Keyboard-only walkthrough of the homepage (tabs, carousels, accordion, consent banner, mobile menu, video facade) works; reduced-motion mode
    stops every animation; no physical-direction utilities (RTL guard green); no request to a third-party origin before a user click.
11. Gate: `migrate:fresh --seed` (local) succeeds; full Pest suite (SQLite and MySQL in CI) green; Pint, Larastan level 6, ESLint, Prettier,
    `vue-tsc` clean; `npm run build` (client + SSR) succeeds; `scripts/smoke-test.sh` green (updated for the new home, locale URLs and redirects);
    `asr:permissions-matrix --check` green; `CHANGELOG.md`, `docs/decisions.md` (the P3 ADRs + P2 mapping), `docs/development.md` updated.
12. Isolation: `tests/Feature/Integration/PublicSite/IsolationTest.php` and Phase 2's isolation suite green; institution admins and partners
    hold no Phase 3 permission; Phase 3 activity entries are national-only.

---

## 18. Revision log (review of 2026-11-16, applied before stage 1)

Applied: reuse of Phase 2 `PartnerTier`/`organizations` fields (no enum, no migration; showcase tier mapping; media partner = `OrganizationType::Media`);
upload ceiling (media-library, published Livewire config, PHP/nginx docs) and robust APK validation; rule R1 (`runUnrestricted` for every public
build, stats and the job); real Phase 2 names in §1 and the embedded Phase 2 partner form (no Phase 3 partner route); university data read from
the primary institution; role matrix (institution_admin/partner none, media_cell without subscribers or consent documents, `ViewConsent:Testimonial`);
national-only activity entries (`PlatformLevel`, listener edit); unscoped contact-notification recipients; `/_t` + robots matcher test; reorder
via `afterReordering` (renormalise, version bump, activity); `SafeUrl`/`SafeMarkdown`/no SVG; private originals + EXIF-free conversions;
privacy/cookies notice update with retention props and the Law 18-07 anchor; erasure and consent withdrawal for testimonials/team; no `user_id`
on conversion events; ownership gaps closed (config/settings, media-library, livewire, Dashboard widget, AsrSettingsPage, permission prune,
app.blade.php, TranslationCatalog, engagement stub, AppQrCode stub); Core split into Core-Domain and Core-Platform; `AgreementSource`; OG fonts
committed + Arabic probe + escaping + direct cached URL; Lighthouse behind nginx with compression, budgets from the Vite manifest, full page
list; `showsPlaceholders()` and strip-before-fallback; members metric; P3-K as an ADR-046 amendment; isolation tests; install keys; ContentVersion
add-then-increment; repeatable anchors; `<key>_lang`; canonical FAQPage; typed hero preload; named deferrals + `FeaturedContent`; open-message
purge, `EscapeFormula`, `hp_field`, Range-aware download count, CSRF exemption of one-click unsubscribe; showcase `web → Online`.

Adjusted while applying (reasons): activitylog 5 has no `tapActivity`, so the hook is `beforeActivityLogged` **plus** the Phase 2 listener edit
(the listener runs at save time and would overwrite a null); Filament's built-in move buttons are screen-reader-only and `moveTableRecord` works
only in reorder mode, so the visible Move up/down actions call `reorderTable()` (same `afterReordering` path) to satisfy WCAG 2.5.7;
`asr.privacy.consent_version` is not bumped (members' processing is unchanged and every new processing has its own versioned consent; the
notice carries `policy_updated_at`); `redirect_to` on the Phase 2 store is added only if the merged controller does not already redirect back;
the default OG image moved from a settings file path to the `og.default` site image so no raw upload is ever public; the Core split allows a
single Core agent when the orchestrator runs one.
