#!/usr/bin/env bash
# Deploy-path checks on a clean export of HEAD (QA plan §2), never in the working tree:
#   composer install --no-dev, npm ci + build (client and SSR), migrate:fresh --seed in production mode,
#   every production cache command, the mobile config type check, then every migration rolled back one step at a
#   time and migrated again. Uses the throw-away database asr_qa_build.
#
#   bash scripts/qa/build-check.sh        (composer qa step `build-check`)
set -uo pipefail
# shellcheck source=env.sh
source "$(dirname "${BASH_SOURCE[0]}")/env.sh"

COPY="$QA_RUN/build-copy"
SOCKET="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}/mysql-run/mysql.sock"
FAILED=0

check() {
    local title="$1"
    shift
    echo "── $title"
    if "$@"; then
        echo "   OK"
    else
        echo "   FAILED (exit $?)"
        FAILED=1
    fi
}

rm -rf "$COPY" && mkdir -p "$COPY"
git -C "$QA_APP" archive HEAD | tar -x -C "$COPY"
cd "$COPY" || exit 1

check "composer install --no-dev" composer install --no-dev --optimize-autoloader --no-interaction --no-progress
check "npm ci" npm ci --no-audit --no-fund
check "npm run build (client + SSR)" npm run build
check "SSR bundle exists" test -f bootstrap/ssr/ssr.js
check "mobile: capacitor.config.ts type-checks" bash -c 'cd mobile && npm ci --no-audit --no-fund >/dev/null && npx -p typescript@5 tsc --noEmit --skipLibCheck --module nodenext --moduleResolution nodenext --target es2022 capacitor.config.ts'

bash "$QA_APP/scripts/mysql-start.sh" >/dev/null
mysql --socket="$SOCKET" -uroot <<'SQL'
DROP DATABASE IF EXISTS asr_qa_build;
CREATE DATABASE asr_qa_build CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON asr_qa_build.* TO 'asr'@'localhost';
GRANT ALL PRIVILEGES ON asr_qa_build.* TO 'asr'@'127.0.0.1';
SQL

sed -e 's/^APP_ENV=.*/APP_ENV=production/' -e 's/^DB_DATABASE=.*/DB_DATABASE=asr_qa_build/' "$QA_APP/.env.qa" >.env

# The first deployment's sequence (deploy-hostinger.sh): production blocks migrate:fresh and rollbacks on purpose.
check "migrate (production, no dev packages)" php artisan migrate --force --no-interaction
check "db:seed (production: base data only, no demo)" php artisan db:seed --force --no-interaction
check "production seed created no account" test "$(mysql --socket="$SOCKET" -uroot -N -e 'SELECT COUNT(*) FROM asr_qa_build.users')" = 0
for command in optimize config:cache route:cache view:cache event:cache filament:optimize; do
    check "artisan $command" php artisan "$command" --no-interaction
done
check "the cached application boots" php artisan about --only=environment
php artisan optimize:clear --no-interaction >/dev/null
php artisan filament:optimize-clear --no-interaction >/dev/null 2>&1

# Rollbacks are prohibited in production (destructive-command guard): test them in the qa environment.
sed -i 's/^APP_ENV=.*/APP_ENV=qa/' .env
# Counted from migrate:status: the settings migrations live outside database/migrations.
total="$(php artisan migrate:status --no-interaction | grep -c ' Ran')"
echo "── rolling back $total migrations one step at a time"
step=0
rollback_failed=0
while php artisan migrate:status --no-interaction 2>/dev/null | grep -q ' Ran'; do
    step=$((step + 1))
    if ! output="$(php artisan migrate:rollback --step=1 --force --no-interaction 2>&1)"; then
        echo "   FAILED at rollback step $step:"
        printf '%s\n' "$output" | tail -15 | sed 's/^/     /'
        rollback_failed=1
        break
    fi
    [ "$step" -gt "$((total + 5))" ] && { echo "   FAILED: rollback does not converge"; rollback_failed=1; break; }
done
if [ "$rollback_failed" -eq 0 ] && [ "$step" -gt 0 ]; then
    echo "   OK: $step steps"
else
    [ "$step" -eq 0 ] && echo "   FAILED: nothing was migrated, nothing to roll back"
    FAILED=1
fi
check "migrate again after the full rollback" php artisan migrate --force --no-interaction

mysql --socket="$SOCKET" -uroot -e 'DROP DATABASE IF EXISTS asr_qa_build;'
exit "$FAILED"
