# Stack compatibility

Every component of master prompt §2 ("TECH STACK"), checked against Laravel 13 and Filament 5 on **2026-11-16**
(Packagist and npm). "Installed" versions come from `composer.lock` / `package-lock.json`; dependencies are fixed,
so adding a package needs the orchestrator's approval. Decisions referenced as ADR-xxx are in `docs/decisions.md`.

Phase 2 (v2 foundations: institutions, partners, alumni) added no dependency: everything it uses was already installed
and was checked in `vendor/` (Filament 5.11 render hooks, actions and table widgets, `EloquentUserProvider::withQuery()`,
Laravel Context, spatie activitylog 5 custom model, sluggable `extraScope`).

Phase 3 (public site, Landing v2) added no dependency either. It uses bacon/bacon-qr-code (APK QR code), league/commonmark
(`SafeMarkdown`), league/csv (`EscapeFormula` in the subscriber export), Imagick + Pango (Open Graph images), Vue 3.5 lazy
hydration, reka-ui tabs and accordion, @vueuse/core and the @fontsource subset files, all checked in `vendor/` and
`node_modules/` (contract §16). Carousels, motion and charts are built without swiper, motion-v/gsap or chart.js (CSS
scroll-snap, CSS animations behind `prefers-reduced-motion`, inline SVG charts with a data table). The CI Lighthouse job runs
`npx --yes lighthouse@13.5.0` as a transient tool (Node ≥ 22.19), not a project dependency.

Legend: ✅ installed and compatible · ⏳ compatible, installed in a later phase · ⚠️ installed with a caveat ·
❌ incompatible, replaced.

## Platform

| Component | Spec (§2) | In this repository | Latest checked | Status | Notes |
|---|---|---|---|---|---|
| PHP | 8.3+ | 8.5.12 (user-space toolchain, Herd Lite static build) | 8.5 | ⚠️ | Effective minimum **8.4** (translatable 6, activitylog 5, sluggable 6, Pest 5); CI runs 8.5 (ADR-004) |
| Composer | — | 2.11.2 | — | ✅ | User-space toolchain (ADR-001) |
| Node.js | — | 26.13.1 LTS | — | ✅ | User-space toolchain; CI uses Node 26 |
| laravel/framework | 13 | 13.42.0 | 13.42.0 | ✅ | |
| MySQL | 8 (or PostgreSQL 16) | SQLite in development | mysql-server 8.4.10 (Ubuntu 26.04); PostgreSQL 18 | ✅ | CI runs Pest on MySQL 8.4; `scripts/setup-wsl.sh` installs it (ADR-002) |
| Redis | cache, queues, sessions | database drivers in development | Valkey or Redis from Ubuntu 26.04 | ⏳ | `scripts/setup-wsl.sh` installs Valkey (preferred) or Redis (ADR-003) |
| Docker / Laravel Sail | dev environment (§15) | not used | — | ⏳ | WSL + user-space toolchain instead (ADR-001); production guide in Phase 10 |

## Back end

| Package | Spec (§2) | In this repository | Latest checked | Status | Notes |
|---|---|---|---|---|---|
| filament/filament | 5 (Livewire 4) | 5.11.4 (Livewire 4.4.8) | 5.11.4 | ✅ | Filament 4 API on Livewire 4: `Filament\Schemas\Schema`, `Filament\Actions`, `Heroicon` enum |
| inertiajs/inertia-laravel | v2, SSR | 2.0.28 | 3.7.0 | ✅ | v2 pinned (ADR-009) |
| laravel/fortify | (auth backend) | 1.42.0 | 1.42.0 | ✅ | Single Inertia login (ADR-005); passkeys off (ADR-015) |
| laravel/sanctum | API for a future mobile app | 4.4.0 | 4.4.0 | ✅ | |
| laravel/socialite | optional Google login | — | 5.32.0 | ⏳ | Optional; not planned before the auth hardening of Phase 10 |
| laravel/reverb | real time | — | 1.13.0 | ⏳ | Phase 4 (messaging, notifications) |
| laravel/horizon | queues on Redis | — | 5.51.0 | ⏳ | Phase 4–5, needs Redis |
| laravel/scout | search | — | 11.10.0 | ⏳ | Phase 10; database driver in development |
| meilisearch/meilisearch-php | Arabic-aware search | — | 1.17.0 (server v1.57.0) | ⏳ | Phase 10; the server binary is installed by `scripts/setup-wsl.sh` (telemetry off) |
| spatie/laravel-permission | roles and permissions | 8.5.0 | 8.5.0 | ✅ | |
| bezhansalleh/filament-shield | if compatible | 4.3.1 | 4.3.1 (filament ^4\|^5) | ✅ | Explicit admin permissions, no gate bypass (ADR-006) |
| spatie/laravel-medialibrary | media | 11.23.13 | 11.23.13 | ✅ | Avatar originals on the private disk (ADR-016) |
| filament/spatie-laravel-media-library-plugin | Filament media plugin | 5.11.4 | 5.11.4 | ✅ | |
| spatie/laravel-translatable | multilingual content | 6.15.0 | 6.15.0 (php ^8.4) | ✅ | Content falls back to Arabic (ADR-008) |
| Filament translatable plugin | Filament-5-compatible | solution-forest/filament-translate-field 3.1.0 | 3.1.0 | ✅ | `filament/spatie-laravel-translatable-plugin` is abandoned; official successor `lara-zeus/spatie-translatable` 2.0.1 kept as the alternative (ADR-007) |
| spatie/laravel-activitylog | audit trail | 5.1.5 | 5.1.5 (php ^8.4) | ⚠️ | v5 moved classes: `Spatie\Activitylog\Models\Concerns\LogsActivity`, `Spatie\Activitylog\Support\LogOptions`, `Spatie\Activitylog\Models\Activity`. Since Phase 2 the application model is `App\Models\Activity` (`activitylog.activity_model`, institution scope and tagging, ADR-041); v5 has no `table_name` key, the table stays `activity_log` |
| spatie/laravel-sluggable | slugs | 6.0.0 | 6.0.0 (php ^8.4, laravel ^13) | ✅ | Slugs generated once, never regenerated |
| spatie/laravel-settings | settings | 3.10.2 | 3.10.2 | ✅ | Settings classes registered explicitly |
| filament/spatie-laravel-settings-plugin | Filament settings plugin | 5.11.4 | 5.11.4 | ✅ | |
| spatie/laravel-pdf | Chromium PDFs (Arabic shaping) | — | 2.14.0 | ⏳ | Phase 9 (certificates, transcript); system libraries for headless Chromium and Arabic fonts installed by `scripts/setup-wsl.sh` |
| simplesoftwareio/simple-qrcode | QR codes | — | 4.2.0 (2021) | ❌ | Requires bacon/bacon-qr-code ^2; Fortify requires ^3. Use bacon/bacon-qr-code 3.1.1 (already installed via Fortify) or chillerlan/php-qrcode (5.0.5 is installed, required by Filament; not 6.0 as first noted, ADR-047); endroid/qr-code 6.2.0 needs PHP ^8.5. Decision in Phase 6 (ADR-012) |
| laravel-notification-channels/webpush | browser push | — | 13.0.1 | ⏳ | Phase 4–5 (urgent announcements) |
| stechstudio/filament-impersonate | (support impersonation) | 5.7.0 | 5.7.0 | ✅ | Without lab404/laravel-impersonate (ADR-017) |
| spatie/laravel-backup | daily encrypted backups (§12) | — | 10.4.0 | ⏳ | Phase 10 |

## Front end

| Package | Spec (§2) | In this repository | Latest checked | Status | Notes |
|---|---|---|---|---|---|
| vue | Vue 3 | 3.5.45 | 3.5.45 | ✅ | |
| typescript | TypeScript | ~5.9.3 | 7.0.2 | ⚠️ | typescript-eslint 8.72 supports TypeScript < 6.1 (ADR-010) |
| vue-tsc | — | 3.3.14 | 3.3.14 | ✅ | |
| @inertiajs/vue3 | Inertia v2 | 2.3.29 | 3.11.0 | ✅ | v2 pinned (ADR-009); SSR rendered without the `render` option because of Vue 3.5.45 (ADR-031) |
| tailwindcss + @tailwindcss/vite | Tailwind CSS v4 | 4.3.5 | 4.3.5 | ✅ | CSS-first `@theme` tokens shared with the Filament theme |
| vite + laravel-vite-plugin | — | 8.3.8 + 3.2.1 | 8.3.8 + 3.2.1 | ✅ | |
| vue-i18n | i18n | 11.4.20 | 11.4.20 | ✅ | Catalogues per namespace in `resources/js/i18n/locales/<locale>/<namespace>.json` (ADR-046), one dynamic chunk per locale (`i18n/messages/<locale>.ts`, ADR-058) |
| @vueuse/core | utilities | 15.0.0 | 15.0.0 | ✅ | |
| lucide-vue-next | icons | @lucide/vue 1.73.0 | lucide-vue-next 1.0.0 is deprecated | ✅ | Replaced by `@lucide/vue` (ADR-011) |
| reka-ui | headless components | 2.11.0 | 2.11.0 | ✅ | |
| motion-v or gsap | animation | — | motion-v 2.12.0 / gsap 3.15.1 | — | Not needed: Phase 3 uses CSS animations gated by `prefers-reduced-motion` and the `v-reveal` directive |
| swiper | carousels | — | 14.4.0 | — | Not needed: Phase 3 carousels use CSS scroll-snap with keyboard support (`ScrollCarousel.vue`) |
| chart.js | public impact charts | — | 4.6.1 | — | Not needed so far: Phase 3 charts are inline SVG with a data table (`components/charts`); reconsider in Phase 10 |
| laravel-echo | real time | — | 2.6.3 | ⏳ | Phase 4, with Reverb |
| @fontsource (IBM Plex Sans Arabic, Inter variable, Amiri) | self-hosted fonts | 5.3.x | — | ✅ | No third-party font requests (ADR-013); since Phase 3 only the Arabic and Latin subset files, declared face by face with `unicode-range` |

## Tooling

| Package | Spec (§2) | In this repository | Latest checked | Status | Notes |
|---|---|---|---|---|---|
| pestphp/pest | Pest | 5.3.6 (+ pest-plugin-laravel 5.0.1, pest-plugin-livewire 5.0.0) | 5.3.6 | ✅ | Requires PHP ^8.4 |
| larastan/larastan | level 6+ | 3.15.0 | 3.15.0 | ✅ | `phpstan.neon`, level 6 |
| laravel/pint | Pint | 1.32.3 | 1.32.3 | ✅ | `pint.json`, Laravel preset |
| eslint | ESLint | 10.15.0 | 10.15.0 | ✅ | Flat config; `@eslint/js` no longer bundled (ADR-021) |
| typescript-eslint, eslint-plugin-vue, @vue/eslint-config-typescript, eslint-config-prettier | — | 8.72.2, 10.12.1, 14.9.0, 10.1.8 | — | ✅ | `withVueTs()` API (14.9+) |
| prettier + prettier-plugin-tailwindcss | Prettier | 3.10.1 + 0.8.1 | 3.10.1 | ✅ | Tailwind class sorting from `resources/css/app.css` |
| GitHub Actions | CI | `.github/workflows/ci.yml` | checkout v7, setup-node v7, cache v6, setup-php v2 | ✅ | MySQL 8.4 job + fast SQLite job (ADR-023) |
| laravel/boost | (agent tooling) | 2.10.4 | 2.10.4 | ✅ | Development only |
| laravel-lang/common | (translations) | 6.9.0 | — | ⚠️ | Development only; do not run `lang:update` on the reviewed files (ADR-020) |
