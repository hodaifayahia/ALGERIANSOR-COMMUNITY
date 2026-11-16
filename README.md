<div dir="rtl" lang="ar">

# منصة المسؤولية الاجتماعية الجزائرية (ASR)

**جامعة غرداية × ALGERIANSOR COMMUNITY** — [English version below](#asr--algerian-social-responsibility-platform)

## ما هي المنصة؟

منصة ASR هي الفضاء الرقمي لبرنامج «المسؤولية الاجتماعية الجزائرية»، الذي يُنفَّذ في إطار اتفاقية تعاون مقترحة بين جامعة غرداية
(بقيادة كلية العلوم الاقتصادية والتجارية وعلوم التسيير) ومجتمع ALGERIANSOR. هدفها أن تتحول المسؤولية الاجتماعية من فكرة نظرية إلى
ممارسة يومية للطلبة والأساتذة والموظفين.

شعارها: **«تعلَّمها، عِشها، أثبِتها»** — اكتشف المبادرات، وانضم إلى مجتمع، واعمل في الميدان، واحصل على اعتراف موثَّق بأثرك.

- موقع عام (Vue + Inertia مع العرض من جهة الخادم) يعرّف بالبرنامج ومبادراته وأرقام أثره.
- ثلاث مساحات عمل مبنية على Filament: الإدارة (`/admin`)، والأستاذ (`/teacher`)، والطالب (`/student`).
- واجهة عربية أولًا (من اليمين إلى اليسار) مع الفرنسية والإنجليزية، ووضع داكن، وتصميم يعمل على الهاتف.
- احترام القانون 18-07 المتعلق بحماية المعطيات الشخصية: موافقة صريحة، وأقل قدر من البيانات، وتصدير البيانات وحذف الحساب، ولا طلبات إلى جهات خارجية (الخطوط والصور الرمزية محلية).

## التقنيات

| المجال | التقنية |
|---|---|
| الخادم | PHP 8.5، Laravel 13، Fortify (تسجيل دخول موحّد)، Sanctum |
| لوحات التحكم | Filament 5 (Livewire 4)، Filament Shield، spatie/laravel-permission |
| الموقع العام | Vue 3، TypeScript 5.9، Inertia v2 (SSR)، Tailwind CSS v4، vue-i18n، Reka UI |
| المحتوى والبيانات | spatie: medialibrary وtranslatable وactivitylog وsluggable وsettings |
| قاعدة البيانات | SQLite أثناء التطوير، وMySQL 8.4 مع Redis/Valkey في الإنتاج |
| الجودة | Pest، Larastan (المستوى 6)، Pint، ESLint، Prettier، GitHub Actions |

تفاصيل التوافق والإصدارات في [`docs/stack-compatibility.md`](docs/stack-compatibility.md).

## المتطلبات

- Windows مع WSL (Ubuntu 26.04) أو أي نظام Linux.
- PHP 8.4 على الأقل (الإصدار المُختبَر 8.5) مع الامتدادات: intl وgd وpdo_sqlite وpdo_mysql وmbstring وzip وbcmath وexif، وComposer 2، وNode 26.
- لا حاجة إلى صلاحيات sudo للتطوير: الأدوات مثبتة في مساحة المستخدم داخل `~/.local/share/asr-toolchain`.
- اختياريًا: MySQL 8.4 وValkey/Redis وMeilisearch عبر `sudo bash scripts/setup-wsl.sh`.

## البدء السريع (WSL)

<div dir="ltr">

```bash
cd ~/app
source scripts/toolchain-env.sh      # يضع PHP 8.5 وComposer وNode على PATH لهذه الجلسة
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm run build
composer dev                         # الخادم + الطوابير + السجلات + Vite
```

</div>

ثم افتح <span dir="ltr">http://localhost:8000</span>. لتجربة العرض من جهة الخادم (SSR) بعد `npm run build`، شغّل
<span dir="ltr">`php artisan inertia:start-ssr`</span> في نافذة أخرى؛ ومن دونه تُعرض الصفحات في المتصفح كالمعتاد.
ولتنفيذ أمر واحد من PowerShell في Windows:

<div dir="ltr">

```powershell
wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run php artisan migrate --seed
```

</div>

## الحسابات التجريبية

تُنشأ هذه الحسابات في البيئة المحلية فقط (لا يعمل مُولِّد البيانات التجريبية في الإنتاج)، وكلمة مرور جميعها: `password`.

| البريد الإلكتروني | الوصف |
|---|---|
| `admin@univ-ghardaia.dz` | مدير المنصة — يُطلب منه تفعيل التحقق بخطوتين عند أول دخول |
| `teacher@univ-ghardaia.dz` | أستاذ |
| `student@univ-ghardaia.dz` | طالب في السنة الثالثة ليسانس (كلية العلوم الاقتصادية والتجارية وعلوم التسيير) |
| `newstudent@univ-ghardaia.dz` | طالب جديد في السنة الأولى لم يُكمل إعداد حسابه بعد |
| `pending.teacher@univ-ghardaia.dz` | أستاذ حسابه قيد المراجعة |
| `media@univ-ghardaia.dz` | طالب عضو في خلية الإعلام والاتصال |
| `staff@univ-ghardaia.dz` | موظف |

لا يملك حساب المدير تحققًا بخطوتين بعد، لذا تُفتح له صفحة «الأمان» وحدها حتى يمسح رمز QR بتطبيق مصادقة. ويمكن للمطوّرين
تعطيل هذا الشرط محليًا بالسطر <span dir="ltr">`ASR_ADMIN_2FA_REQUIRED=false`</span> في ملف `.env` (لا يُعطَّل أبدًا في الإنتاج).

## الأوامر الأساسية

| الأمر | الوظيفة |
|---|---|
| `composer dev` | يشغّل الخادم وطابور المهام وسجلات Pail وخادم Vite معًا (`php artisan dev`) |
| `composer test` | يشغّل اختبارات Pest |
| `composer lint` / `composer format` | يفحص تنسيق PHP بـ Pint / يصلحه |
| `composer analyse` | التحليل الساكن بـ Larastan (المستوى 6) |
| `composer ci` | الفحص والتحليل والاختبارات، كما في التكامل المستمر |
| `npm run lint` | فحص شيفرة الواجهة (Vue وTypeScript) بـ ESLint |
| `npm run format:check` | فحص تنسيق شيفرة الواجهة بـ Prettier |
| `npm run types` | فحص أنواع TypeScript بـ vue-tsc |
| `npm run build` | بناء ملفات الواجهة وحزمة العرض من جهة الخادم (`bootstrap/ssr`) |
| `php artisan inertia:start-ssr` | يشغّل خدمة العرض من جهة الخادم بعد البناء |
| `php artisan asr:permissions-matrix` | يُحدّث جدول الصلاحيات في `docs/permissions.md` |

دليل التطوير الكامل (الاصطلاحات، الاختبارات، سير عمل الترجمة، إضافة وحدة جديدة): [`docs/development.md`](docs/development.md).

## بنية المشروع

<div dir="ltr">

```text
app/Enums                  حالات وأنواع (enums) بتسميات مترجمة
app/Models, app/Policies   النماذج وسياسات الصلاحيات
app/Filament/{Admin,Teacher,Student,Shared}   لوحات Filament الثلاث والصفحات المشتركة
app/Settings               إعدادات المنصة (spatie/laravel-settings)
resources/js               الموقع العام (Vue 3 + Inertia + TypeScript)
resources/css              رموز الهوية البصرية المشتركة وثيم Filament
lang/{ar,fr,en}            ملفات الترجمة (العربية أولًا)
database                   الترحيلات والمصانع والبيانات التجريبية
tests                      اختبارات Pest (Feature وUnit، ومنها بوابات جودة الترجمة)
docs                       المواصفات والعقود وسجل القرارات
scripts                    أدوات بيئة WSL
```

</div>

## خارطة الطريق

| المرحلة | المحتوى | الحالة |
|---|---|---|
| 1 | الأساس: التقنيات، المصادقة، الأدوار، اللوحات الثلاث، الثيم المشترك (RTL + الوضع الداكن)، الكليات، الملفات الشخصية، معالج الإعداد، الإعدادات، المستخدمون التجريبيون | مكتملة، بانتظار المراجعة |
| 2 | الموقع العام بكل أقسامه، الترجمة، العرض من جهة الخادم، تحسين محركات البحث | مخطَّط |
| 3 | المجتمع: المساحات، المنشورات، التعليقات، التفاعلات، الاستطلاعات، الإشراف | مخطَّط |
| 4 | المراسلة الفورية ومركز الإشعارات والتفضيلات | مخطَّط |
| 5 | الإعلانات: الاستهداف، الجدولة، الإقرار بالاطلاع، الإحصاءات | مخطَّط |
| 6 | الفعاليات (التسجيل، قائمة الانتظار، الحضور برمز QR) والمبادرات وساعات التطوع | مخطَّط |
| 7 | المشاريع المستقبلية SRFP ومسار «استثماري المستقبلي» MFI | مخطَّط |
| 8 | المواهب، الشركاء، الاتفاقيات، خلية الإعلام، النشرة الإخبارية | مخطَّط |
| 9 | التحفيز، الشهادات، كشف المشاركة، صفحة التحقق وصفحة الأثر | مخطَّط |
| 10 | البحث، لوحات التحليل، التصدير، التأمين، الأداء، وثائق النشر | مخطَّط |

## الوثائق

- المواصفات المرجعية: [`docs/spec/master-prompt.md`](docs/spec/master-prompt.md)
- عقد المرحلة الأولى: [`docs/architecture/phase-1-contract.md`](docs/architecture/phase-1-contract.md)
- سجل القرارات: [`docs/decisions.md`](docs/decisions.md)
- جدول الصلاحيات: [`docs/permissions.md`](docs/permissions.md)
- ملخص القانون 18-07: [`docs/research/law-18-07.md`](docs/research/law-18-07.md)

</div>

---

# ASR — Algerian Social Responsibility Platform

**Université de Ghardaïa × ALGERIANSOR COMMUNITY** — [النسخة العربية أعلاه](#منصة-المسؤولية-الاجتماعية-الجزائرية-asr)

## What is ASR?

ASR is the digital home of the "Algerian Social Responsibility" programme, run under a proposed cooperation agreement
between the University of Ghardaïa (led by the Faculty of Economic, Commercial and Management Sciences) and
ALGERIANSOR COMMUNITY. It turns social responsibility from a theory into daily practice for students, teachers and staff.

Its promise: **"Learn it, live it, prove it"** — discover initiatives, join a community, act on the ground and earn
verified recognition for your impact.

- A public site (Vue + Inertia, server-side rendered) presenting the programme, its initiatives and its impact.
- Three Filament workspaces: administration (`/admin`), teachers (`/teacher`) and students (`/student`).
- Arabic-first, right-to-left interface with French and English, dark mode and mobile layouts.
- Built for Algeria's personal data protection law (Law 18-07): explicit consent, minimal data, data export and account
  deletion, no third-party requests (fonts and avatars are served locally).

## Stack

| Area | Technology |
|---|---|
| Back end | PHP 8.5, Laravel 13, Fortify (single login), Sanctum |
| Dashboards | Filament 5 (Livewire 4), Filament Shield, spatie/laravel-permission |
| Public site | Vue 3, TypeScript 5.9, Inertia v2 (SSR), Tailwind CSS v4, vue-i18n, Reka UI |
| Content and data | spatie medialibrary, translatable, activitylog, sluggable, settings |
| Database | SQLite in development; MySQL 8.4 with Redis/Valkey in production |
| Quality | Pest, Larastan (level 6), Pint, ESLint, Prettier, GitHub Actions |

Versions and compatibility notes: [`docs/stack-compatibility.md`](docs/stack-compatibility.md).

## Requirements

- Windows with WSL (Ubuntu 26.04), or any Linux system.
- PHP ≥ 8.4 (8.5 tested) with intl, gd, pdo_sqlite, pdo_mysql, mbstring, zip, bcmath and exif; Composer 2; Node 26.
- No sudo needed for development: the toolchain is installed in user space (`~/.local/share/asr-toolchain`).
- Optional: MySQL 8.4, Valkey/Redis and Meilisearch through `sudo bash scripts/setup-wsl.sh`.

## Quick start (WSL)

```bash
cd ~/app
source scripts/toolchain-env.sh      # PHP 8.5, Composer and Node on PATH for this shell
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm run build
composer dev                         # PHP server + queue + logs + Vite
```

Then open http://localhost:8000. To try server-side rendering after `npm run build`, run `php artisan inertia:start-ssr`
in another terminal; without it, pages render in the browser as usual. To run a single command from Windows PowerShell:

```powershell
wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/run php artisan migrate --seed
```

## Demo accounts

Created in local environments only (the demo seeder never runs in production). The password of every account is
`password`.

| E-mail | Description |
|---|---|
| `admin@univ-ghardaia.dz` | Platform administrator — must set up two-factor authentication on first sign-in |
| `teacher@univ-ghardaia.dz` | Teacher |
| `student@univ-ghardaia.dz` | Third-year licence student (Faculty of Economic, Commercial and Management Sciences) |
| `newstudent@univ-ghardaia.dz` | New first-year student who has not completed onboarding |
| `pending.teacher@univ-ghardaia.dz` | Teacher whose account awaits approval |
| `media@univ-ghardaia.dz` | Student who belongs to the Media & Communication cell |
| `staff@univ-ghardaia.dz` | Staff member |

The administrator account has no two-factor authentication yet, so only its Security page opens until it scans the QR
code with an authenticator app. Developers can lift the requirement locally with `ASR_ADMIN_2FA_REQUIRED=false` in
`.env` (never in production).

## Commands

| Command | Purpose |
|---|---|
| `composer dev` | Runs the PHP server, a queue listener, Pail log tailing and the Vite dev server together (`php artisan dev`) |
| `composer test` | Runs the Pest suite |
| `composer lint` / `composer format` | Checks / fixes the PHP code style with Pint |
| `composer analyse` | Static analysis with Larastan (level 6) |
| `composer ci` | Lint, analysis and tests, like CI |
| `npm run lint` | Lints the Vue/TypeScript front end with ESLint |
| `npm run format:check` | Checks the front-end formatting with Prettier |
| `npm run types` | Type-checks the front end with vue-tsc |
| `npm run build` | Builds the front end and the server-side rendering bundle (`bootstrap/ssr`) |
| `php artisan inertia:start-ssr` | Starts the server-side rendering service after a build |
| `php artisan asr:permissions-matrix` | Regenerates the permissions table in `docs/permissions.md` |

Full development guide (conventions, tests, translation workflow, adding a module): [`docs/development.md`](docs/development.md).

## Project structure

```text
app/Enums                  statuses and types (enums) with translated labels
app/Models, app/Policies   models and authorization policies
app/Filament/{Admin,Teacher,Student,Shared}   the three Filament panels and shared pages
app/Settings               platform settings (spatie/laravel-settings)
resources/js               public site (Vue 3 + Inertia + TypeScript)
resources/css              shared brand tokens and the Filament theme
lang/{ar,fr,en}            translations (Arabic first)
database                   migrations, factories, seeders and demo data
tests                      Pest suites (Feature and Unit, including the translation quality gates)
docs                       specification, contracts and decision log
scripts                    WSL environment helpers
```

## Roadmap

| Phase | Scope | Status |
|---|---|---|
| 1 | Foundation: stack, authentication, roles, three panels, shared theme (RTL + dark), faculties, profiles, onboarding wizard, settings, demo users | Complete, awaiting review |
| 2 | Public site: all landing sections, i18n, SSR, SEO | Planned |
| 3 | Community: spaces, posts, comments, reactions, polls, moderation | Planned |
| 4 | Real-time messaging, notification centre and preferences | Planned |
| 5 | Announcements: targeting, scheduling, acknowledgement, analytics | Planned |
| 6 | Events (RSVP, waitlist, QR check-in) and initiatives with volunteer hours | Planned |
| 7 | SRFP projects and the MFI "My Future Investment" journey | Planned |
| 8 | Talents, partners, agreements, media cell, newsletter | Planned |
| 9 | Gamification, certificates, transcript, verification and impact pages | Planned |
| 10 | Search, analytics, exports, security hardening, performance, deployment guide | Planned |

## Documentation

- Specification: [`docs/spec/master-prompt.md`](docs/spec/master-prompt.md)
- Phase 1 contract: [`docs/architecture/phase-1-contract.md`](docs/architecture/phase-1-contract.md)
- Decision log: [`docs/decisions.md`](docs/decisions.md)
- Permissions matrix: [`docs/permissions.md`](docs/permissions.md)
- Law 18-07 summary: [`docs/research/law-18-07.md`](docs/research/law-18-07.md)
