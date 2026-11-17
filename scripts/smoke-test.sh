#!/usr/bin/env bash
# Smoke test of a built, seeded local install (Phases 1–11): starts `php artisan serve` and the Inertia SSR service in
# the background, checks the public site (server-rendered Arabic pages with their SEO head tags, the French and English
# URLs and the language redirects, sitemap and robots, the "Become a partner" form) and the
# sign-in of the demo accounts (administrators, members, partner, graduate) with curl (cookie jars + CSRF token), then
# stops both servers.
#
# Prerequisites: `npm run build` (client + SSR bundle) and `php artisan migrate --seed` (demo accounts) on the local
# database; ports 8000 (or SMOKE_PORT) and 13714 free. Signing in updates last_login_at and the sessions table of that database.
#
# Inside WSL:              bash scripts/smoke-test.sh
# From Windows PowerShell: wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/smoke-test.sh
set -u
cd "$(dirname "$0")/.." || exit 1
# shellcheck source=scripts/toolchain-env.sh
source scripts/toolchain-env.sh

for required in public/build/manifest.json bootstrap/ssr/ssr.js; do
    if [ ! -f "$required" ]; then
        echo "Missing $required: run npm run build first." >&2
        exit 2
    fi
done

PORT="${SMOKE_PORT:-8000}"

for port in "$PORT" 13714; do
    if curl -s -o /dev/null "http://127.0.0.1:$port/"; then
        echo "Port $port is already in use: stop the server that listens on it first." >&2
        exit 2
    fi
done

BASE="http://127.0.0.1:$PORT"
WORK=$(mktemp -d)
PASS=0
FAIL=0

cleanup() {
    [ -n "${SERVE_PID:-}" ] && kill -- -"$SERVE_PID" 2>/dev/null
    [ -n "${SSR_PID:-}" ] && kill -- -"$SSR_PID" 2>/dev/null
    sleep 1
    pkill -f "php -S 127.0.0.1:$PORT" 2>/dev/null
    pkill -f 'bootstrap/ssr/ssr.js' 2>/dev/null
    rm -rf "$WORK"
}
trap cleanup EXIT

# The Inertia root element holds server-rendered markup (it is empty when the page falls back to client rendering).
ssr_rendered() {
    grep -qE '<div id="app" data-page="[^"]*"><!--\[-->' "$1"
}

# The page markup without the JSON page object, so texts are only found when they are rendered.
rendered_text() {
    sed 's/data-page="[^"]*"//' "$1"
}

check() {
    local label=$1 condition=$2
    if eval "$condition"; then
        echo "PASS  $label"
        PASS=$((PASS + 1))
    else
        echo "FAIL  $label"
        FAIL=$((FAIL + 1))
    fi
}

login() {
    local email=$1 jar=$2
    curl -s -o "$WORK/login-form.html" -c "$jar" -b "$jar" "$BASE/login"
    local token
    token=$(grep -o '<meta name="csrf-token" content="[^"]*"' "$WORK/login-form.html" | sed 's/.*content="\([^"]*\)"/\1/')
    curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$jar" -b "$jar" \
        --data-urlencode "_token=$token" \
        --data-urlencode "email=$email" \
        --data-urlencode "password=password" \
        "$BASE/login"
}

setsid php artisan serve --host=127.0.0.1 --port="$PORT" --no-reload >"$WORK/serve.log" 2>&1 &
SERVE_PID=$!
setsid php artisan inertia:start-ssr >"$WORK/ssr.log" 2>&1 &
SSR_PID=$!

for _ in $(seq 1 40); do
    if curl -s -o /dev/null "$BASE/up" && curl -s -o /dev/null http://127.0.0.1:13714/health; then
        break
    fi
    sleep 0.5
done

echo "--- servers"
check "php artisan serve answers /up" '[ "$(curl -s -o /dev/null -w "%{http_code}" "$BASE/up")" = "200" ]'
check "Inertia SSR service is healthy" '[ "$(curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:13714/health)" = "200" ]'

echo "--- public site home (guest, no Accept-Language: default Arabic)"
HOME_CODE=$(curl -s -o "$WORK/home.html" -w '%{http_code}' "$BASE/")
check "GET / returns 200" '[ "$HOME_CODE" = "200" ]'
check "GET / is Arabic and right-to-left" 'grep -q "<html lang=\"ar\" dir=\"rtl\">" "$WORK/home.html"'
check "GET / renders the section builder page (public/Page)" 'grep -qE "component&quot;:&quot;public.{0,2}/Page&quot;" "$WORK/home.html"'
check "GET / is server-rendered (SSR markup)" 'ssr_rendered "$WORK/home.html"'
check "GET / server-rendered hero headline in Arabic (one h1)" 'rendered_text "$WORK/home.html" | grep -q "تعلَّمها، عِشها، أثبِتها" && [ "$(rendered_text "$WORK/home.html" | grep -o "<h1" | wc -l)" = "1" ]'
check "GET / loads the built assets" 'grep -q "/build/assets/app-" "$WORK/home.html"'
check "GET / has a canonical URL in the SSR head" 'grep -qE "<link[^>]*rel=\"canonical\"[^>]*href=\"https?://[^/\"]+/?\"" "$WORK/home.html"'
check "GET / has hreflang alternates ar, fr, en and x-default" '( for lang in ar fr en x-default; do grep -qE "<link[^>]*rel=\"alternate\"[^>]*hreflang=\"$lang\"" "$WORK/home.html" || exit 1; done )'
check "GET / has Open Graph and Twitter tags" 'grep -qE "<meta[^>]*property=\"og:image\"" "$WORK/home.html" && grep -qE "<meta[^>]*name=\"twitter:card\"" "$WORK/home.html"'
check "GET / has schema.org JSON-LD" 'grep -q "application/ld+json" "$WORK/home.html"'

echo "--- public site pages (Arabic, unprefixed)"
for page in about app for-students for-teachers for-partners impact media-kit contact privacy terms cookies forgot-password; do
    CODE=$(curl -s -o "$WORK/$page.html" -w '%{http_code}' "$BASE/$page")
    check "GET /$page returns 200 with SSR markup" '[ "$CODE" = "200" ] && ssr_rendered "$WORK/$page.html"'
done
check "GET /for-partners embeds the partner form at #apply" 'rendered_text "$WORK/for-partners.html" | grep -q "id=\"apply\"" && rendered_text "$WORK/for-partners.html" | grep -q "name=\"homepage\""'
check "GET /media-kit/fact-sheet returns 200" '[ "$(curl -s -o /dev/null -w "%{http_code}" "$BASE/media-kit/fact-sheet")" = "200" ]'

echo "--- localized URLs (French /fr, English /en)"
for url in /fr /fr/about /fr/contact /en /en/about /en/privacy; do
    LANG_CODE=${url:1:2}
    CODE=$(curl -s -o "$WORK/localized.html" -w '%{http_code}' "$BASE$url")
    check "GET $url returns 200, lang=$LANG_CODE dir=ltr, SSR markup" '[ "$CODE" = "200" ] && grep -q "<html lang=\"$LANG_CODE\" dir=\"ltr\">" "$WORK/localized.html" && ssr_rendered "$WORK/localized.html"'
done
curl -s -o "$WORK/fr-about.html" "$BASE/fr/about"
check "GET /fr/about canonical is /fr/about" 'grep -qE "<link[^>]*rel=\"canonical\"[^>]*href=\"https?://[^/\"]+/fr/about\"" "$WORK/fr-about.html"'
check "GET /, /fr/about and /privacy have exactly one <title> in the head (the SSR one)" '( for file in home fr-about privacy; do [ "$(sed -n "1,/<\/head>/p" "$WORK/$file.html" | grep -o "<title" | wc -l)" = "1" ] || exit 1; done )'

echo "--- sitemap, robots, noindex"
SITEMAP_CODE=$(curl -s -o "$WORK/sitemap.xml" -w '%{http_code}' "$BASE/sitemap.xml")
check "GET /sitemap.xml returns 200 with the localized URLs" '[ "$SITEMAP_CODE" = "200" ] && grep -q "<loc>$BASE/fr/about</loc>" "$WORK/sitemap.xml" && grep -q "hreflang=\"x-default\"" "$WORK/sitemap.xml"'
ROBOTS_CODE=$(curl -s -o "$WORK/robots.txt" -w '%{http_code}' "$BASE/robots.txt")
check "GET /robots.txt is generated (200, User-agent line)" '[ "$ROBOTS_CODE" = "200" ] && grep -q "^User-agent:" "$WORK/robots.txt"'
check "GET /admin carries X-Robots-Tag: noindex" 'curl -s -o /dev/null -D - "$BASE/admin" | grep -qi "^x-robots-tag: noindex"'
check "GET /app/download answers 404 while no APK is published, or the APK" 'case "$(curl -s -o /dev/null -w "%{http_code}" "$BASE/app/download")" in 404|200) true ;; *) false ;; esac'

for page in login register; do
    CODE=$(curl -s -o "$WORK/$page.html" -w '%{http_code}' "$BASE/$page")
    check "GET /$page returns 200" '[ "$CODE" = "200" ]'
    check "GET /$page is server-rendered" 'ssr_rendered "$WORK/$page.html"'
    check "GET /$page renders its form on the server" 'rendered_text "$WORK/$page.html" | grep -q "<form"'
done
echo "--- become a partner (Phase 2)"
APPLY_CODE=$(curl -s -o "$WORK/apply.html" -w '%{http_code}' "$BASE/partners/apply")
check "GET /partners/apply returns 200" '[ "$APPLY_CODE" = "200" ]'
check "GET /partners/apply is Arabic and right-to-left" 'grep -q "<html lang=\"ar\" dir=\"rtl\">" "$WORK/apply.html"'
check "GET /partners/apply is server-rendered (SSR markup)" 'ssr_rendered "$WORK/apply.html"'
check "GET /partners/apply renders its form on the server" 'rendered_text "$WORK/apply.html" | grep -q "<form"'
check "GET /partners/apply renders the hidden honeypot field" 'rendered_text "$WORK/apply.html" | grep -q "name=\"homepage\""'
check "public pages load no third-party fonts, avatars, maps or video embeds" '! grep -qE "fonts\.(bunny\.net|googleapis\.com)|ui-avatars\.com|<iframe|tile\.openstreetmap|i\.ytimg\.com" "$WORK/home.html" "$WORK/login.html" "$WORK/register.html" "$WORK/apply.html" "$WORK/contact.html"'

echo "--- language switch (cookie jar)"
JAR="$WORK/locale.jar"
curl -s -o /dev/null -c "$JAR" -b "$JAR" "$BASE/"
SWITCH=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$JAR" -b "$JAR" -H "Referer: $BASE/about" "$BASE/locale/fr")
check "GET /locale/fr from /about redirects to /fr/about ($SWITCH)" '[ "$SWITCH" = "302 $BASE/fr/about" ]'
ROOT_REDIRECT=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$JAR" -b "$JAR" "$BASE/")
check "GET / then redirects the visitor who chose French to /fr ($ROOT_REDIRECT)" '[ "$ROOT_REDIRECT" = "302 $BASE/fr" ]'
curl -s -o "$WORK/home-fr.html" -c "$JAR" -b "$JAR" -L "$BASE/"
check "following it renders lang=fr dir=ltr" 'grep -q "<html lang=\"fr\" dir=\"ltr\">" "$WORK/home-fr.html"'
check "the French hero headline is server-rendered" 'rendered_text "$WORK/home-fr.html" | grep -q "la vivre, la prouver"'
NO_SESSION=$(curl -s -o /dev/null -w '%{http_code}' -H "Accept-Language: fr" "$BASE/")
check "GET / without a session is never redirected, even for a French browser ($NO_SESSION)" '[ "$NO_SESSION" = "200" ]'

echo "--- panels need a session"
ADMIN_LOCATION=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE/admin")
check "GET /admin as a guest redirects to /login ($ADMIN_LOCATION)" '[ "$ADMIN_LOCATION" = "302 $BASE/login" ]'

echo "--- sign-in as student@univ-ghardaia.dz"
STUDENT_JAR="$WORK/student.jar"
STUDENT_LOGIN=$(login student@univ-ghardaia.dz "$STUDENT_JAR")
check "POST /login redirects the student to /student ($STUDENT_LOGIN)" '[ "$STUDENT_LOGIN" = "302 $BASE/student" ]'
STUDENT_PANEL=$(curl -s -o "$WORK/student.html" -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE/student")
check "GET /student returns 200 for the onboarded student" '[ "$STUDENT_PANEL" = "200" ]'
check "the student hub is Arabic and right-to-left" 'grep -q "<html" "$WORK/student.html" && grep -q "dir=\"rtl\"" "$WORK/student.html"'
check "the student hub loads the shared Filament theme" 'grep -q "/build/assets/theme-" "$WORK/student.html"'
check "the student hub uses no third-party avatar service" '! grep -q "ui-avatars.com" "$WORK/student.html"'
WRONG_PANEL=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE/admin")
check "GET /admin sends the student back to /student ($WRONG_PANEL)" '[ "$WRONG_PANEL" = "302 $BASE/student" ]'

echo "--- sign-in as newstudent@univ-ghardaia.dz (not onboarded)"
NEW_JAR="$WORK/new.jar"
NEW_LOGIN=$(login newstudent@univ-ghardaia.dz "$NEW_JAR")
check "POST /login redirects the new student to /student ($NEW_LOGIN)" '[ "$NEW_LOGIN" = "302 $BASE/student" ]'
NEW_PANEL=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$NEW_JAR" -b "$NEW_JAR" "$BASE/student")
check "GET /student sends the new student to the onboarding ($NEW_PANEL)" '[ "$NEW_PANEL" = "302 $BASE/student/onboarding" ]'
ONBOARDING=$(curl -s -o "$WORK/onboarding.html" -w '%{http_code}' -c "$NEW_JAR" -b "$NEW_JAR" "$BASE/student/onboarding")
check "GET /student/onboarding returns 200" '[ "$ONBOARDING" = "200" ]'
check "the onboarding wizard welcomes the member in Arabic" 'grep -q "مرحبًا بك في المنصة" "$WORK/onboarding.html"'

echo "--- sign-in as admin@univ-ghardaia.dz (no two-factor authentication yet)"
ADMIN_JAR="$WORK/admin.jar"
ADMIN_LOGIN=$(login admin@univ-ghardaia.dz "$ADMIN_JAR")
check "POST /login redirects the admin to /admin ($ADMIN_LOGIN)" '[ "$ADMIN_LOGIN" = "302 $BASE/admin" ]'
ADMIN_PANEL=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/admin")
check "GET /admin forces the admin to the 2FA security page ($ADMIN_PANEL)" '[ "$ADMIN_PANEL" = "302 $BASE/admin/security" ]'
SECURITY=$(curl -s -o "$WORK/security.html" -w '%{http_code}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/admin/security")
check "GET /admin/security returns 200" '[ "$SECURITY" = "200" ]'
check "the security page explains that 2FA is mandatory for admins" 'grep -q "التحقق بخطوتين إلزامي لحسابات مديري المنصة" "$WORK/security.html"'

echo "--- sign-in as institution.admin@univ-ghardaia.dz (institution administrator, no 2FA yet)"
INSTITUTION_JAR="$WORK/institution.jar"
INSTITUTION_LOGIN=$(login institution.admin@univ-ghardaia.dz "$INSTITUTION_JAR")
check "POST /login redirects the institution administrator to /admin ($INSTITUTION_LOGIN)" '[ "$INSTITUTION_LOGIN" = "302 $BASE/admin" ]'
INSTITUTION_PANEL=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$INSTITUTION_JAR" -b "$INSTITUTION_JAR" "$BASE/admin")
check "GET /admin forces the institution administrator to the 2FA security page ($INSTITUTION_PANEL)" '[ "$INSTITUTION_PANEL" = "302 $BASE/admin/security" ]'

echo "--- sign-in as partner@example.com (Phase 2)"
PARTNER_JAR="$WORK/partner.jar"
PARTNER_LOGIN=$(login partner@example.com "$PARTNER_JAR")
check "POST /login redirects the partner to /partner ($PARTNER_LOGIN)" '[ "$PARTNER_LOGIN" = "302 $BASE/partner" ]'
PARTNER_PANEL=$(curl -s -o "$WORK/partner.html" -w '%{http_code}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/partner")
check "GET /partner returns 200 for the partner" '[ "$PARTNER_PANEL" = "200" ]'
check "the partner dashboard is right-to-left and uses the shared theme" 'grep -q "dir=\"rtl\"" "$WORK/partner.html" && grep -q "/build/assets/theme-" "$WORK/partner.html"'
PARTNER_ORGANIZATION=$(curl -s -o /dev/null -w '%{http_code}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/partner/organization")
check "GET /partner/organization returns 200" '[ "$PARTNER_ORGANIZATION" = "200" ]'
PARTNER_WRONG=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/admin")
check "GET /admin sends the partner back to /partner ($PARTNER_WRONG)" '[ "$PARTNER_WRONG" = "302 $BASE/partner" ]'

echo "--- sign-in as alumni@univ-ghardaia.dz (Phase 2)"
ALUMNI_JAR="$WORK/alumni.jar"
ALUMNI_LOGIN=$(login alumni@univ-ghardaia.dz "$ALUMNI_JAR")
check "POST /login redirects the graduate to /student ($ALUMNI_LOGIN)" '[ "$ALUMNI_LOGIN" = "302 $BASE/student" ]'
ALUMNI_PANEL=$(curl -s -o /dev/null -w '%{http_code}' -c "$ALUMNI_JAR" -b "$ALUMNI_JAR" "$BASE/student")
check "GET /student returns 200 for the graduate" '[ "$ALUMNI_PANEL" = "200" ]'

echo "--- community (Phase 4): the 8 member pages and the admin resources"
TEACHER_JAR="$WORK/teacher.jar"
TEACHER_LOGIN=$(login teacher@univ-ghardaia.dz "$TEACHER_JAR")
check "POST /login redirects the teacher to /teacher ($TEACHER_LOGIN)" '[ "$TEACHER_LOGIN" = "302 $BASE/teacher" ]'
for panel in student teacher; do
    JAR_VAR="$WORK/$panel.jar"
    FEED=$(curl -s -o "$WORK/$panel-feed.html" -w '%{http_code}' -c "$JAR_VAR" -b "$JAR_VAR" "$BASE/$panel/community")
    check "GET /$panel/community returns 200 with seeded posts" '[ "$FEED" = "200" ] && grep -qE "/$panel/community/posts/[0-9a-f-]{36}" "$WORK/$panel-feed.html"'
    SPACES=$(curl -s -o "$WORK/$panel-spaces.html" -w '%{http_code}' -c "$JAR_VAR" -b "$JAR_VAR" "$BASE/$panel/community/spaces")
    check "GET /$panel/community/spaces returns 200 with seeded spaces" '[ "$SPACES" = "200" ] && grep -qE "/$panel/community/spaces/[0-9a-f-]{36}" "$WORK/$panel-spaces.html"'
    SPACE_URL=$(grep -oE "/$panel/community/spaces/[0-9a-f-]{36}" "$WORK/$panel-spaces.html" | head -n 1)
    POST_URL=$(grep -oE "/$panel/community/posts/[0-9a-f-]{36}" "$WORK/$panel-feed.html" | head -n 1)
    SPACE_CODE=$(curl -s -o "$WORK/$panel-space.html" -w '%{http_code}' -c "$JAR_VAR" -b "$JAR_VAR" "$BASE$SPACE_URL")
    check "GET ${SPACE_URL:-/$panel/community/spaces/<uuid>} returns 200" '[ -n "$SPACE_URL" ] && [ "$SPACE_CODE" = "200" ]'
    POST_CODE=$(curl -s -o "$WORK/$panel-post.html" -w '%{http_code}' -c "$JAR_VAR" -b "$JAR_VAR" "$BASE$POST_URL")
    check "GET ${POST_URL:-/$panel/community/posts/<uuid>} returns 200 and renders no script from content" '[ -n "$POST_URL" ] && [ "$POST_CODE" = "200" ] && ! grep -q "<script>alert" "$WORK/$panel-post.html"'
done
MISSING_POST=$(curl -s -o /dev/null -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE/student/community/posts/00000000-0000-0000-0000-000000000000")
check "GET an unknown post answers 404 ($MISSING_POST)" '[ "$MISSING_POST" = "404" ]'
PARTNER_COMMUNITY=$(curl -s -o /dev/null -w '%{http_code}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/student/community")
check "GET /student/community never opens to the partner ($PARTNER_COMMUNITY)" '[ "$PARTNER_COMMUNITY" != "200" ]'
for resource in spaces community-reports settings/community; do
    ADMIN_RESOURCE=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/admin/$resource")
    check "GET /admin/$resource is behind the admin 2FA requirement ($ADMIN_RESOURCE)" '[ "$ADMIN_RESOURCE" = "302 $BASE/admin/security" ]'
done

echo "--- campus (Phases 5-6): messages, notifications, announcements, events, volunteering, calendar"
for panel in student teacher; do
    JAR_VAR="$WORK/$panel.jar"
    for page in messages notifications notifications/settings announcements events calendar volunteering; do
        PAGE_CODE=$(curl -s -o "$WORK/$panel-campus.html" -w '%{http_code}' -c "$JAR_VAR" -b "$JAR_VAR" "$BASE/$panel/$page")
        check "GET /$panel/$page returns 200" '[ "$PAGE_CODE" = "200" ]'
    done
    EVENTS_CODE=$(curl -s -o "$WORK/$panel-events.html" -w '%{http_code}' -c "$JAR_VAR" -b "$JAR_VAR" "$BASE/$panel/events")
    EVENT_URL=$(grep -oE "/$panel/events/[0-9a-f-]{36}" "$WORK/$panel-events.html" | head -n 1)
    EVENT_CODE=$(curl -s -o /dev/null -w '%{http_code}' -c "$JAR_VAR" -b "$JAR_VAR" "$BASE$EVENT_URL")
    check "GET ${EVENT_URL:-/$panel/events/<uuid>} (a seeded event) returns 200" '[ "$EVENTS_CODE" = "200" ] && [ -n "$EVENT_URL" ] && [ "$EVENT_CODE" = "200" ]'
done
for resource in events announcements initiatives; do
    MANAGE_CODE=$(curl -s -o /dev/null -w '%{http_code}' -c "$TEACHER_JAR" -b "$TEACHER_JAR" "$BASE/teacher/manage/$resource")
    check "GET /teacher/manage/$resource returns 200" '[ "$MANAGE_CODE" = "200" ]'
done
STUDENT_MANAGE=$(curl -s -o /dev/null -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE/teacher/manage/events")
check "GET /teacher/manage/events never opens to the student ($STUDENT_MANAGE)" '[ "$STUDENT_MANAGE" != "200" ]'
PARTNER_NOTIFICATIONS=$(curl -s -o /dev/null -w '%{http_code}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/partner/notifications")
check "GET /partner/notifications returns 200 for the partner" '[ "$PARTNER_NOTIFICATIONS" = "200" ]'
PARTNER_MESSAGES=$(curl -s -o /dev/null -w '%{http_code}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/partner/messages")
check "GET /partner/messages never opens to the partner ($PARTNER_MESSAGES)" '[ "$PARTNER_MESSAGES" != "200" ]'
for path in events fr/events en/events; do
    PUBLIC_EVENTS=$(curl -s -o "$WORK/public-events.html" -w '%{http_code}' "$BASE/$path")
    check "GET /$path returns 200 with SSR markup" '[ "$PUBLIC_EVENTS" = "200" ] && ssr_rendered "$WORK/public-events.html"'
done
check "GET /en/events is English and left-to-right" 'grep -q "<html lang=\"en\" dir=\"ltr\">" "$WORK/public-events.html"'
for resource in manage/announcements manage/events manage/initiatives settings/messaging; do
    ADMIN_RESOURCE=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/admin/$resource")
    check "GET /admin/$resource is behind the admin 2FA requirement ($ADMIN_RESOURCE)" '[ "$ADMIN_RESOURCE" = "302 $BASE/admin/security" ]'
done

echo "--- projects (Phase 7): SRFP projects, reviews and voting; MFI journey, mentees and pitch jury"
for page in projects project-voting incubator; do
    PAGE_CODE=$(curl -s -o "$WORK/student-$page.html" -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE/student/$page")
    check "GET /student/$page returns 200" '[ "$PAGE_CODE" = "200" ]'
done
WORKSPACE_URL=$(grep -oE "/student/projects/[0-9a-f-]{36}" "$WORK/student-projects.html" | head -n 1)
WORKSPACE_CODE=$(curl -s -o /dev/null -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE$WORKSPACE_URL")
check "GET ${WORKSPACE_URL:-/student/projects/<uuid>} (a seeded project workspace) returns 200" '[ -n "$WORKSPACE_URL" ] && [ "$WORKSPACE_CODE" = "200" ]'
for page in project-reviews project-voting mentees pitch-jury; do
    PAGE_CODE=$(curl -s -o "$WORK/teacher-$page.html" -w '%{http_code}' -c "$TEACHER_JAR" -b "$TEACHER_JAR" "$BASE/teacher/$page")
    check "GET /teacher/$page returns 200" '[ "$PAGE_CODE" = "200" ]'
done
MENTEE_URL=$(grep -oE "/teacher/mentees/[0-9a-f-]{36}" "$WORK/teacher-mentees.html" | head -n 1)
MENTEE_CODE=$(curl -s -o /dev/null -w '%{http_code}' -c "$TEACHER_JAR" -b "$TEACHER_JAR" "$BASE$MENTEE_URL")
check "GET ${MENTEE_URL:-/teacher/mentees/<uuid>} (a seeded mentee journey) returns 200" '[ -n "$MENTEE_URL" ] && [ "$MENTEE_CODE" = "200" ]'
STUDENT_REVIEWS=$(curl -s -o /dev/null -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE/teacher/project-reviews")
check "GET /teacher/project-reviews never opens to the student ($STUDENT_REVIEWS)" '[ "$STUDENT_REVIEWS" != "200" ]'
for path in projects fr/projects en/projects incubator fr/incubator en/incubator; do
    PUBLIC_CODE=$(curl -s -o "$WORK/public-module.html" -w '%{http_code}' "$BASE/$path")
    check "GET /$path returns 200 with SSR markup" '[ "$PUBLIC_CODE" = "200" ] && ssr_rendered "$WORK/public-module.html"'
done
for resource in srfp-projects incubator-journeys pitch-days settings/projects; do
    ADMIN_RESOURCE=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/admin/$resource")
    check "GET /admin/$resource is behind the admin 2FA requirement ($ADMIN_RESOURCE)" '[ "$ADMIN_RESOURCE" = "302 $BASE/admin/security" ]'
done

echo "--- outreach (Phase 8): talents, certificates, recognition, agreements, news and /verify"
for page in talent-profile talents certificates achievements leaderboard; do
    PAGE_CODE=$(curl -s -o "$WORK/student-$page.html" -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE/student/$page")
    check "GET /student/$page returns 200" '[ "$PAGE_CODE" = "200" ]'
done
for page in talents certificates achievements leaderboard; do
    PAGE_CODE=$(curl -s -o /dev/null -w '%{http_code}' -c "$TEACHER_JAR" -b "$TEACHER_JAR" "$BASE/teacher/$page")
    check "GET /teacher/$page returns 200" '[ "$PAGE_CODE" = "200" ]'
done
for page in talents agreements; do
    PAGE_CODE=$(curl -s -o /dev/null -w '%{http_code}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/partner/$page")
    check "GET /partner/$page returns 200" '[ "$PAGE_CODE" = "200" ]'
done
PRINT_URL=$(grep -oE "/certificates/[0-9a-f-]{36}/print" "$WORK/student-certificates.html" | head -n 1)
PRINT_CODE=$(curl -s -o "$WORK/print.html" -D "$WORK/print.headers" -w '%{http_code}' -c "$STUDENT_JAR" -b "$STUDENT_JAR" "$BASE$PRINT_URL")
check "GET ${PRINT_URL:-/certificates/<uuid>/print} (a seeded certificate) returns 200 with noindex" '[ -n "$PRINT_URL" ] && [ "$PRINT_CODE" = "200" ] && grep -qi "^x-robots-tag: noindex" "$WORK/print.headers"'
GUEST_PRINT=$(curl -s -o /dev/null -w '%{http_code}' "$BASE${PRINT_URL:-/certificates/00000000-0000-0000-0000-000000000000/print}")
check "GET the print page as a guest never returns 200 ($GUEST_PRINT)" '[ "$GUEST_PRINT" != "200" ]'
for path in talents fr/talents en/talents news fr/news en/news news/launch-of-the-asr-platform verify fr/verify en/verify; do
    PUBLIC_CODE=$(curl -s -o "$WORK/public-module.html" -w '%{http_code}' "$BASE/$path")
    check "GET /$path returns 200 with SSR markup" '[ "$PUBLIC_CODE" = "200" ] && ssr_rendered "$WORK/public-module.html"'
done
VERIFY_HEADERS=$(curl -s -o /dev/null -D - "$BASE/verify/ASR-0000-0000")
check "GET /verify/{code} answers 200 with X-Robots-Tag: noindex" 'printf "%s" "$VERIFY_HEADERS" | grep -q " 200" && printf "%s" "$VERIFY_HEADERS" | grep -qi "^x-robots-tag: noindex"'
for resource in agreements news newsletter-issues badges point-entries issued-certificates; do
    ADMIN_RESOURCE=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/admin/$resource")
    check "GET /admin/$resource is behind the admin 2FA requirement ($ADMIN_RESOURCE)" '[ "$ADMIN_RESOURCE" = "302 $BASE/admin/security" ]'
done

echo "--- quality (Phase 9): search, reports, security headers and the mobile API"
for panel in student teacher partner; do
    JAR_VAR="$(printf '%s' "$panel" | tr '[:lower:]' '[:upper:]')_JAR"
    SEARCH_CODE=$(curl -s -o /dev/null -D "$WORK/$panel-search.headers" -w '%{http_code}' -c "${!JAR_VAR}" -b "${!JAR_VAR}" "$BASE/$panel/search?q=ASR")
    check "GET /$panel/search?q=ASR returns 200 with a content security policy" '[ "$SEARCH_CODE" = "200" ] && grep -qi "^content-security-policy: default-src '"'"'self'"'"'" "$WORK/$panel-search.headers"'
done
ADMIN_RESOURCE=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/admin/reports")
check "GET /admin/reports is behind the admin 2FA requirement ($ADMIN_RESOURCE)" '[ "$ADMIN_RESOURCE" = "302 $BASE/admin/security" ]'
API_GUEST=$(curl -s -o /dev/null -D "$WORK/api-me.headers" -w '%{http_code}' -H 'Accept: application/json' "$BASE/api/v1/me")
check "GET /api/v1/me without a token answers 401 with the security headers ($API_GUEST)" '[ "$API_GUEST" = "401" ] && grep -qi "^x-content-type-options: nosniff" "$WORK/api-me.headers"'
API_LOGIN=$(curl -s -o /dev/null -w '%{http_code}' -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"email":"nobody@example.org","password":"wrong","device_name":"smoke"}' "$BASE/api/v1/tokens")
check "POST /api/v1/tokens with wrong credentials answers 422 ($API_LOGIN)" '[ "$API_LOGIN" = "422" ]'

echo "--- Android app and help centre (Phases 10-11)"
for path in help fr/help en/help help/student fr/help/student en/help/partner; do
    HELP_CODE=$(curl -s -o "$WORK/help.html" -w '%{http_code}' "$BASE/$path")
    check "GET /$path returns 200 with SSR markup" '[ "$HELP_CODE" = "200" ] && ssr_rendered "$WORK/help.html"'
done
HELP_SEARCH=$(curl -s -o "$WORK/help-search.html" -w '%{http_code}' -G --data-urlencode 'q=اتفاقية' "$BASE/help")
check "GET /help?q=اتفاقية returns 200 and finds the partner guide" '[ "$HELP_SEARCH" = "200" ] && grep -q "/help/partner" "$WORK/help-search.html"'
PRINT_CODE=$(curl -s -o "$WORK/help-print.html" -D "$WORK/help-print.headers" -w '%{http_code}' "$BASE/help/student/print")
check "GET /help/student/print returns 200, A4, noindex, with the QR code" '[ "$PRINT_CODE" = "200" ] && grep -q "size: A4" "$WORK/help-print.html" && grep -q "<svg" "$WORK/help-print.html" && grep -qi "^x-robots-tag: noindex" "$WORK/help-print.headers"'
check "GET /help/community/print (topic guide) answers 404" '[ "$(curl -s -o /dev/null -w "%{http_code}" "$BASE/help/community/print")" = "404" ]'
LINKS_CODE=$(curl -s -o "$WORK/assetlinks.json" -D "$WORK/assetlinks.headers" -w '%{http_code}' -H 'Accept-Language: fr' "$BASE/.well-known/assetlinks.json")
check "GET /.well-known/assetlinks.json answers 200 JSON under any language" '[ "$LINKS_CODE" = "200" ] && grep -qi "^content-type: application/json" "$WORK/assetlinks.headers" && grep -q "^\[" "$WORK/assetlinks.json"'
NATIVE_GUEST=$(curl -s -o /dev/null -w '%{http_code}' -X POST -H 'Accept: application/json' "$BASE/native/devices")
check "POST /native/devices as a guest is refused ($NATIVE_GUEST)" 'case "$NATIVE_GUEST" in 401|419) true ;; *) false ;; esac'
PARTNER_PANEL=$(curl -s -o "$WORK/partner-panel.html" -w '%{http_code}' -c "$PARTNER_JAR" -b "$PARTNER_JAR" "$BASE/partner")
check "GET /partner links the partner guide in the user menu and loads the app bridge" '[ "$PARTNER_PANEL" = "200" ] && grep -q "href=\"$BASE/help/partner\"" "$WORK/partner-panel.html" && grep -q "/js/asr-native.js" "$WORK/partner-panel.html"'

echo "--- pending teacher"
PENDING_JAR="$WORK/pending.jar"
PENDING_LOGIN=$(login pending.teacher@univ-ghardaia.dz "$PENDING_JAR")
check "POST /login sends the pending teacher to /account/pending ($PENDING_LOGIN)" '[ "$PENDING_LOGIN" = "302 $BASE/account/pending" ]'
PENDING_PAGE=$(curl -s -o "$WORK/pending.html" -w '%{http_code}' -c "$PENDING_JAR" -b "$PENDING_JAR" "$BASE/account/pending")
check "GET /account/pending returns 200 with SSR markup" '[ "$PENDING_PAGE" = "200" ] && ssr_rendered "$WORK/pending.html"'

echo
echo "Smoke test: $PASS passed, $FAIL failed"
if [ "$FAIL" -gt 0 ]; then
    echo "--- serve.log"; tail -n 20 "$WORK/serve.log"
    echo "--- ssr.log"; tail -n 20 "$WORK/ssr.log"
    exit 1
fi
