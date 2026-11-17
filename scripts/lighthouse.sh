#!/usr/bin/env bash
# Lighthouse audit of every public page (Phase 3 contract §17.9): the twelve Arabic page paths plus /fr and /en/about,
# with the mobile and desktop presets, reports under storage/lighthouse/<timestamp>/ and the thresholds asserted:
# homepage mobile performance >= 95; performance, accessibility, best practices and SEO >= 90 everywhere.
#
# Two ways to run it:
#   bash scripts/lighthouse.sh               Local, indicative: starts the PHP built-in server (no compression) with
#                                            ASR_SEO_INDEXABLE=true and the SSR service, then audits it. Needs
#                                            `npm run build` and a seeded database. From WSL it drives the Windows Edge
#                                            browser (CHROME_PATH below); numbers are lower than behind nginx.
#   bash scripts/lighthouse.sh <base-url>    Audits a running site (the CI job puts nginx with gzip in front of the
#                                            app and the SSR service): these numbers are binding.
#
# Environment: CHROME_PATH (browser binary), LIGHTHOUSE_STRICT=0 to report without failing on thresholds.
# Lighthouse is fetched by `npx --yes lighthouse@13.5.0` (a transient tool, not a project dependency; Node >= 22.19).
#
# From Windows PowerShell: wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/lighthouse.sh
set -u
cd "$(dirname "$0")/.." || exit 1
# shellcheck source=scripts/toolchain-env.sh
source scripts/toolchain-env.sh

LIGHTHOUSE=lighthouse@13.5.0
PAGES=(/ /about /app /for-students /for-teachers /for-partners /impact /media-kit /contact /privacy /terms /cookies /fr /en/about)
export CHROME_PATH="${CHROME_PATH:-/mnt/c/Program Files (x86)/Microsoft/Edge/Application/msedge.exe}"
STRICT="${LIGHTHOUSE_STRICT:-1}"

mkdir -p storage/lighthouse
[ -f storage/lighthouse/.gitignore ] || printf '*\n!.gitignore\n' > storage/lighthouse/.gitignore
OUT="storage/lighthouse/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$OUT"

BASE="${1:-}"

if [ -z "$BASE" ]; then
    for required in public/build/manifest.json bootstrap/ssr/ssr.js; do
        if [ ! -f "$required" ]; then
            echo "Missing $required: run npm run build first." >&2
            exit 2
        fi
    done

    for port in 8000 13714; do
        if curl -s -o /dev/null "http://127.0.0.1:$port/"; then
            echo "Port $port is already in use: stop the server that listens on it first." >&2
            exit 2
        fi
    done

    BASE=http://127.0.0.1:8000

    cleanup() {
        [ -n "${SERVE_PID:-}" ] && kill -- -"$SERVE_PID" 2>/dev/null
        [ -n "${SSR_PID:-}" ] && kill -- -"$SSR_PID" 2>/dev/null
        sleep 1
        pkill -f 'php -S 127.0.0.1:8000' 2>/dev/null
        pkill -f 'bootstrap/ssr/ssr.js' 2>/dev/null
    }
    trap cleanup EXIT

    # The built-in server inherits this environment (real variables win over .env), so the pages are indexable.
    (cd public && ASR_SEO_INDEXABLE=true setsid php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php >"../$OUT/serve.log" 2>&1) &
    SERVE_PID=$!
    setsid php artisan inertia:start-ssr >"$OUT/ssr.log" 2>&1 &
    SSR_PID=$!

    for _ in $(seq 1 40); do
        if curl -s -o /dev/null "$BASE/up" && curl -s -o /dev/null http://127.0.0.1:13714/health; then
            break
        fi
        sleep 0.5
    done
fi

if ! curl -s -o /dev/null -w '%{http_code}' "$BASE/" | grep -q '^200$'; then
    echo "$BASE/ does not answer 200." >&2
    exit 2
fi

echo "Lighthouse $LIGHTHOUSE against $BASE (browser: $CHROME_PATH); reports in $OUT"

for preset in mobile desktop; do
    for page in "${PAGES[@]}"; do
        name=$(echo "$page" | sed 's#^/$#home#; s#^/##; s#/#-#g')
        extra=()
        [ "$preset" = desktop ] && extra=(--preset=desktop)

        npx --yes "$LIGHTHOUSE" "$BASE$page" \
            --quiet \
            --chrome-flags="--headless=new --no-sandbox" \
            --only-categories=performance,accessibility,best-practices,seo \
            --output=json --output=html \
            --output-path="$OUT/$preset-$name" \
            "${extra[@]}" \
            || echo "Lighthouse failed on $preset $page" >&2
    done
done

# Scores table and thresholds (homepage mobile performance >= 95, everything else >= 90).
LIGHTHOUSE_OUT="$OUT" LIGHTHOUSE_STRICT="$STRICT" node --input-type=module -e '
import { existsSync, readFileSync, writeFileSync } from "node:fs";

const out = process.env.LIGHTHOUSE_OUT;
const pages = ["home", "about", "app", "for-students", "for-teachers", "for-partners", "impact", "media-kit", "contact", "privacy", "terms", "cookies", "fr", "en-about"];
const categories = ["performance", "accessibility", "best-practices", "seo"];
const failures = [];
const lines = ["| Preset | Page | Performance | Accessibility | Best practices | SEO |", "|---|---|---|---|---|---|"];

for (const preset of ["mobile", "desktop"]) {
    for (const page of pages) {
        const file = `${out}/${preset}-${page}.report.json`;

        if (!existsSync(file)) {
            failures.push(`${preset} ${page}: no report`);
            lines.push(`| ${preset} | ${page} | – | – | – | – |`);
            continue;
        }

        const report = JSON.parse(readFileSync(file, "utf8"));
        const scores = categories.map((key) => Math.round((report.categories[key]?.score ?? 0) * 100));

        scores.forEach((score, index) => {
            const minimum = preset === "mobile" && page === "home" && index === 0 ? 95 : 90;

            if (score < minimum) {
                failures.push(`${preset} ${page} ${categories[index]}: ${score} < ${minimum}`);
            }
        });

        lines.push(`| ${preset} | ${page} | ${scores.join(" | ")} |`);
    }
}

const summary = lines.join("\n") + "\n\n" + (failures.length === 0 ? "All thresholds met." : "Below threshold:\n- " + failures.join("\n- ")) + "\n";
writeFileSync(`${out}/summary.md`, summary);
console.log(summary);

if (failures.length > 0 && process.env.LIGHTHOUSE_STRICT !== "0") {
    process.exit(1);
}
'
