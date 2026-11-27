#!/usr/bin/env bash
# One-command deployment of the ASR platform to Hostinger (shared/cloud hosting with SSH, or a VPS).
# Full guide: deploy.md
#
# Usage (from the project folder, in WSL / Linux / macOS):
#   bash deploy-hostinger.sh check      # test the SSH connection and the server's PHP / Composer
#   bash deploy-hostinger.sh setup      # first time: folders, .env, public_html link, database, seed
#   bash deploy-hostinger.sh deploy     # build, upload and switch to a new release (default)
#   bash deploy-hostinger.sh admin      # create the first administrator (interactive)
#   bash deploy-hostinger.sh rollback   # switch back to the previous release
#   bash deploy-hostinger.sh cron       # print the two cron jobs to add in hPanel
#
# Settings are read from deploy.env (copy deploy.env.example, never commit deploy.env).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

if [[ ! -f deploy.env ]]; then
    echo "deploy.env is missing: copy deploy.env.example to deploy.env and fill it in (see deploy.md)." >&2
    exit 1
fi
# shellcheck disable=SC1091
source deploy.env

: "${SSH_HOST:?set SSH_HOST in deploy.env}"
: "${SSH_USER:?set SSH_USER in deploy.env}"
: "${APP_DIR:?set APP_DIR in deploy.env}"
: "${PUBLIC_HTML:?set PUBLIC_HTML in deploy.env}"
SSH_PORT="${SSH_PORT:-65002}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
KEEP_RELEASES="${KEEP_RELEASES:-3}"

SSH_OPTS=(-p "$SSH_PORT" -o ServerAliveInterval=30)
[[ -n "${SSH_KEY:-}" ]] && SSH_OPTS+=(-i "$SSH_KEY")
SCP_OPTS=(-P "$SSH_PORT")
[[ -n "${SSH_KEY:-}" ]] && SCP_OPTS+=(-i "$SSH_KEY")
TARGET="$SSH_USER@$SSH_HOST"

say() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
remote() { ssh "${SSH_OPTS[@]}" "$TARGET" "$@"; }

# Remote shell prelude: settings exported to every remote script.
prelude() {
    cat <<EOF
set -euo pipefail
cd ~
APP_DIR='$APP_DIR'
PUBLIC_HTML='$PUBLIC_HTML'
PHP='$PHP_BIN'
COMPOSER='$COMPOSER_BIN'
KEEP=$KEEP_RELEASES
EOF
}

cmd_check() {
    say "Connecting to $TARGET (port $SSH_PORT)"
    { prelude; cat <<'EOF'
echo "home: $HOME"
echo -n "PHP: "; $PHP -r 'echo PHP_VERSION, PHP_EOL;'
$PHP -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);' || { echo "PHP 8.4.1 or newer is required: choose PHP 8.4+ in hPanel and set PHP_BIN in deploy.env"; exit 1; }
missing=""
for ext in bcmath ctype curl dom fileinfo intl mbstring openssl pdo_mysql zip; do
    $PHP -m | grep -qi "^$ext\$" || missing="$missing $ext"
done
$PHP -m | grep -qiE '^(gd|imagick)$' || missing="$missing gd/imagick"
[ -z "$missing" ] && echo "PHP extensions: OK" || echo "MISSING PHP extensions:$missing (enable them in hPanel > PHP configuration)"
echo -n "Composer: "; $COMPOSER --version 2>/dev/null | head -1 || echo "not found: set COMPOSER_BIN in deploy.env"
echo -n "MySQL client: "; command -v mysql >/dev/null && mysql --version || echo "not found (not required)"
[ -d "$APP_DIR" ] && echo "APP_DIR exists: $APP_DIR" || echo "APP_DIR does not exist yet (run: setup)"
EOF
    } | remote bash -s
}

cmd_setup() {
    say "Preparing folders on the server"
    { prelude; cat <<'EOF'
mkdir -p "$APP_DIR/releases" "$APP_DIR/shared/storage/app/public" "$APP_DIR/shared/storage/app/private" \
         "$APP_DIR/shared/storage/framework/cache/data" "$APP_DIR/shared/storage/framework/sessions" \
         "$APP_DIR/shared/storage/framework/views" "$APP_DIR/shared/storage/logs"
chmod -R u+rwX "$APP_DIR/shared/storage"
if [ ! -f "$APP_DIR/shared/.env" ]; then
    echo "ENV_MISSING"
else
    echo "ENV_PRESENT"
fi
EOF
    } | remote bash -s | tee /tmp/asr-setup.out

    if grep -q ENV_MISSING /tmp/asr-setup.out; then
        if [[ ! -f .env.hostinger ]]; then
            echo
            echo "No .env on the server yet. Create it locally first:"
            echo "  cp .env.hostinger.example .env.hostinger   # then fill in the database, domain and mail values"
            echo "and run 'bash deploy-hostinger.sh setup' again. (.env.hostinger is git-ignored.)"
            exit 1
        fi
        say "Uploading .env.hostinger as the server .env"
        scp "${SCP_OPTS[@]}" .env.hostinger "$TARGET:$APP_DIR/shared/.env"
        remote "chmod 600 '$APP_DIR/shared/.env'"
    fi

    say "First release"
    FIRST_DEPLOY=1 cmd_deploy

    say "Linking $PUBLIC_HTML to the application's public folder"
    { prelude; cat <<'EOF'
if [ -L "$PUBLIC_HTML" ]; then
    echo "public_html is already a link"
else
    if [ -d "$PUBLIC_HTML" ]; then
        backup="${PUBLIC_HTML}.backup-$(date +%Y%m%d%H%M%S)"
        mv "$PUBLIC_HTML" "$backup"
        echo "Old public_html moved to $backup"
    fi
    ln -s "$HOME/$APP_DIR/current/public" "$PUBLIC_HTML"
    echo "public_html -> $HOME/$APP_DIR/current/public"
fi
EOF
    } | remote bash -s

    cmd_cron
    echo
    echo "Next: bash deploy-hostinger.sh admin   (creates the first administrator)"
}

cmd_deploy() {
    local stamp build pkg
    stamp="$(date +%Y%m%d%H%M%S)"
    build="$(mktemp -d)"
    pkg="/tmp/asr-release-$stamp.tar.gz"

    if [[ -n "$(git status --porcelain)" ]]; then
        echo "Warning: you have uncommitted changes; only COMMITTED code is deployed." >&2
    fi

    say "Building front-end assets (npm run build)"
    if [[ -f scripts/toolchain-env.sh ]]; then
        # shellcheck disable=SC1091
        source scripts/toolchain-env.sh
    fi
    [[ -d node_modules ]] || npm ci
    npm run build

    say "Packaging commit $(git rev-parse --short HEAD)"
    git archive --format=tar HEAD | tar -x -C "$build"
    rm -rf "$build/mobile" "$build/tests" "$build/.github" "$build/docs/spec" \
           "$build/deploy.env.example" "$build/.env.hostinger.example"
    mkdir -p "$build/public"
    cp -r public/build "$build/public/build"
    [[ -d bootstrap/ssr ]] && mkdir -p "$build/bootstrap" && cp -r bootstrap/ssr "$build/bootstrap/ssr"
    git rev-parse HEAD > "$build/REVISION"
    tar -czf "$pkg" -C "$build" .
    rm -rf "$build"
    echo "Package: $pkg ($(du -h "$pkg" | cut -f1))"

    say "Uploading"
    remote "mkdir -p '$APP_DIR/releases/$stamp'"
    scp "${SCP_OPTS[@]}" "$pkg" "$TARGET:$APP_DIR/releases/$stamp.tar.gz"
    rm -f "$pkg"

    say "Installing release $stamp on the server"
    { prelude; echo "STAMP='$stamp'"; echo "FIRST_DEPLOY='${FIRST_DEPLOY:-0}'"; cat <<'EOF'
REL="$APP_DIR/releases/$STAMP"
tar -xzf "$REL.tar.gz" -C "$REL" && rm -f "$REL.tar.gz"
cd "$REL"

# Shared files: .env and storage survive between releases.
rm -rf storage && ln -s "$HOME/$APP_DIR/shared/storage" storage
ln -sfn "$HOME/$APP_DIR/shared/.env" .env
mkdir -p bootstrap/cache && chmod -R u+rwX bootstrap/cache

$PHP $COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress 2>/dev/null \
  || $COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress

grep -q '^APP_KEY=base64:' .env || $PHP artisan key:generate --force

# Maintenance mode on the running release while the database changes.
if [ -L "$HOME/$APP_DIR/current" ]; then
    (cd "$HOME/$APP_DIR/current" && $PHP artisan down --retry=30) || true
fi

$PHP artisan migrate --force
if [ "$FIRST_DEPLOY" = "1" ]; then
    $PHP artisan db:seed --force   # roles, permissions, primary institution, faculties, causes, badges (no demo data in production)
fi
# Settings are cached without expiry: drop the cache so settings migrations reach the site (QA-008).
$PHP artisan settings:clear-cache

# public/storage link (shell ln: PHP's symlink() is often disabled on shared hosting).
rm -rf public/storage && ln -s "$HOME/$APP_DIR/shared/storage/app/public" public/storage

# Uploaded files must never run as code: LiteSpeed/Apache execute any .php under the web root, and SVG/HTML could
# run scripts on the site's origin. Refuse scripts and sandbox markup in the public disk.
cat > "$HOME/$APP_DIR/shared/storage/app/public/.htaccess" <<'HTACCESS'
Options -Indexes -ExecCGI
RemoveHandler .php .php3 .php4 .php5 .php7 .php8 .phtml .pht .phar .phps
RemoveType .php .php3 .php4 .php5 .php7 .php8 .phtml .pht .phar .phps
<FilesMatch "(?i)\.(php\d?|phtml|pht|phar|phps|cgi|pl|py|sh|bash|asp|aspx|jsp|shtml|htaccess|user\.ini)$">
    Require all denied
</FilesMatch>
<FilesMatch "(?i)\.(svgz?|html?|xhtml|xml)$">
    Header always set Content-Security-Policy "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox"
    Header always set X-Content-Type-Options "nosniff"
</FilesMatch>
HTACCESS

$PHP artisan optimize
$PHP artisan filament:optimize
$PHP artisan asr:og-images || echo "Note: Open Graph images were not generated (needs Imagick with Pango); pages still work."

# Switch atomically to the new release.
ln -sfn "$HOME/$REL" "$HOME/$APP_DIR/current.tmp" && mv -Tf "$HOME/$APP_DIR/current.tmp" "$HOME/$APP_DIR/current"
cd "$HOME/$APP_DIR/current"
$PHP artisan up || true
$PHP artisan queue:restart || true

# Keep the newest releases only (on the first release grep finds nothing: not an error under pipefail).
cd "$HOME/$APP_DIR/releases"
{ ls -1d */ 2>/dev/null | sed 's#/##' | sort | grep -v "^$STAMP\$" | head -n -"$((KEEP - 1))" | xargs -r rm -rf; } || true
echo "Live release: $STAMP ($(cat "$HOME/$APP_DIR/current/REVISION" | cut -c1-7))"
EOF
    } | remote bash -s

    say "Done. Open ${SITE_URL:-your site} and check the home page, sign-in and /help."
}

cmd_admin() {
    say "Creating the first administrator (you will be asked for name, e-mail and password)"
    ssh -t "${SSH_OPTS[@]}" "$TARGET" "cd '$APP_DIR/current' && $PHP_BIN artisan asr:create-admin"
}

cmd_rollback() {
    say "Rolling back to the previous release"
    { prelude; cat <<'EOF'
cd "$HOME/$APP_DIR/releases"
current="$(basename "$(readlink -f "$HOME/$APP_DIR/current")")"
previous="$(ls -1d */ | sed 's#/##' | sort | awk -v c="$current" '$0 < c' | tail -1)"
[ -n "$previous" ] || { echo "No previous release to roll back to."; exit 1; }
ln -sfn "$HOME/$APP_DIR/releases/$previous" "$HOME/$APP_DIR/current.tmp" && mv -Tf "$HOME/$APP_DIR/current.tmp" "$HOME/$APP_DIR/current"
cd "$HOME/$APP_DIR/current" && $PHP artisan optimize && $PHP artisan settings:clear-cache && $PHP artisan queue:restart || true
echo "Now live: $previous (was $current). Database migrations are NOT rolled back."
EOF
    } | remote bash -s
}

cmd_cron() {
    local home
    home="$(remote 'echo $HOME')"
    cat <<EOF

Add these two cron jobs in hPanel > Advanced > Cron Jobs ("Custom", every minute: * * * * *):

  1) Scheduler (reminders, announcements, purges, statistics):
     cd $home/$APP_DIR/current && $PHP_BIN artisan schedule:run >> /dev/null 2>&1

  2) Queue (e-mails, notifications, newsletter, exports):
     cd $home/$APP_DIR/current && $PHP_BIN artisan queue:work --stop-when-empty --max-time=55 --tries=3 >> /dev/null 2>&1
EOF
}

case "${1:-deploy}" in
    check) cmd_check ;;
    setup) cmd_setup ;;
    deploy) cmd_deploy ;;
    admin) cmd_admin ;;
    rollback) cmd_rollback ;;
    cron) cmd_cron ;;
    *) echo "Unknown command: $1 (use check, setup, deploy, admin, rollback or cron)" >&2; exit 1 ;;
esac
