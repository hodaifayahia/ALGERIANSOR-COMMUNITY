#!/usr/bin/env bash
#
# scripts/setup-wsl.sh - installs the full local stack of the ASR platform in WSL Ubuntu (26.04).
#
#   sudo bash scripts/setup-wsl.sh          install everything
#   sudo bash scripts/setup-wsl.sh --help   show the options
#
# The project runs without this script: the user-space toolchain (scripts/run, scripts/toolchain-env.sh)
# provides PHP 8.5, Composer and Node, and development uses SQLite with database-backed cache, sessions
# and queues. Run this script when you want the production-like stack locally:
#
#   1. PHP 8.5 CLI + FPM with the extensions the platform needs (Ubuntu archive packages).
#   2. MySQL 8.4: creates the application database, its _testing twin and a dedicated user from .env
#      (DB_DATABASE, DB_USERNAME, DB_PASSWORD), with defaults when .env still points to SQLite.
#   3. Valkey (preferred, BSD licence, drop-in for Redis) or Redis, whichever the archive offers.
#   4. Meilisearch (pinned release binary) as a local-only service, for Laravel Scout in a later phase.
#   5. System libraries for headless Chromium (Puppeteer), used by spatie/laravel-pdf for Arabic PDFs,
#      plus fonts with Arabic coverage.
#   6. Supervisor, to keep queue workers (later Horizon and Reverb) running.
#
# Every step is idempotent: running the script again only installs what is missing. It never edits the
# project files or .env; at the end it prints the .env lines that switch the app to MySQL and Redis.
#
# Skip steps with environment variables, e.g.:  sudo SKIP_MEILISEARCH=1 bash scripts/setup-wsl.sh
#   SKIP_PHP, SKIP_MYSQL, SKIP_REDIS, SKIP_MEILISEARCH, SKIP_PDF_LIBS, SKIP_SUPERVISOR
# Other overrides: MEILISEARCH_VERSION (default below), MYSQL_APP_PASSWORD (forces the user's password).

set -euo pipefail

PHP_VERSION="8.5"
MEILISEARCH_VERSION="${MEILISEARCH_VERSION:-v1.57.0}"
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${PROJECT_DIR}/.env"

# Values printed in the summary.
DB_NAME=""
DB_USER=""
DB_PASS_SUMMARY=""
KV_SERVICE=""

# -----------------------------------------------------------------------------
# Helpers
# -----------------------------------------------------------------------------

info() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }
note() { printf '    %s\n' "$*"; }
warn() { printf '\033[1;33m    warning: %s\033[0m\n' "$*" >&2; }
die() { printf '\033[1;31merror: %s\033[0m\n' "$*" >&2; exit 1; }

usage() {
    sed -n '2,27p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

APT_UPDATED=""
apt_update_once() {
    if [ -z "${APT_UPDATED}" ]; then
        apt-get update -y
        APT_UPDATED=1
    fi
}

# True when the archive has an installable candidate for the package.
pkg_available() {
    apt-cache policy "$1" 2>/dev/null | grep -q 'Candidate: [^(]'
}

pkg_installed() {
    dpkg-query -W -f='${Status}' "$1" 2>/dev/null | grep -q 'install ok installed'
}

# Prints the first package of the list that the archive offers.
first_available() {
    local package
    for package in "$@"; do
        if pkg_available "${package}"; then
            printf '%s\n' "${package}"
            return 0
        fi
    done
    return 1
}

# Installs the packages that are missing; packages the archive does not offer are reported and skipped.
install_packages() {
    local wanted=() package
    apt_update_once
    for package in "$@"; do
        [ -n "${package}" ] || continue
        if pkg_installed "${package}"; then
            continue
        fi
        if pkg_available "${package}"; then
            wanted+=("${package}")
        else
            warn "${package} is not available in the configured apt sources, skipped."
        fi
    done
    if [ "${#wanted[@]}" -gt 0 ]; then
        DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends "${wanted[@]}"
    else
        note "already installed: $*"
    fi
}

has_systemd() {
    [ "$(ps -p 1 -o comm= 2>/dev/null)" = "systemd" ]
}

start_service() {
    local service="$1"
    if has_systemd; then
        systemctl enable --now "${service}" || warn "could not start ${service}; check: systemctl status ${service}"
    else
        service "${service}" start || warn "could not start ${service}; start it manually."
    fi
}

# Reads KEY=value from .env (uncommented lines only, surrounding quotes removed).
env_value() {
    local key="$1"
    [ -f "${ENV_FILE}" ] || return 0
    sed -n -E "s/^${key}=[\"']?([^\"'#]*)[\"']?[[:space:]]*\$/\\1/p" "${ENV_FILE}" | tail -n 1
}

# Escapes a value for a single-quoted SQL string literal.
sql_quote() {
    printf '%s' "$1" | sed -e 's/\\/\\\\/g' -e "s/'/''/g"
}

# -----------------------------------------------------------------------------
# Steps
# -----------------------------------------------------------------------------

install_base_tools() {
    info "Base tools"
    install_packages ca-certificates curl git unzip openssl lsb-release
}

install_php() {
    info "PHP ${PHP_VERSION} and extensions"
    local p="php${PHP_VERSION}"
    install_packages \
        "${p}-cli" "${p}-fpm" "${p}-common" "${p}-mysql" "${p}-sqlite3" "${p}-intl" "${p}-gd" \
        "${p}-mbstring" "${p}-xml" "${p}-curl" "${p}-zip" "${p}-bcmath" "${p}-readline" \
        "$(first_available "${p}-imagick" php-imagick || true)" \
        "$(first_available "${p}-redis" php-redis || true)" \
        "$(first_available "${p}-igbinary" php-igbinary || true)"
    # exif, fileinfo, pcntl, sodium and tokenizer ship with php-common / php-cli; OPcache is built into PHP 8.5.
    if command -v "php${PHP_VERSION}" >/dev/null 2>&1; then
        note "$("php${PHP_VERSION}" -r 'echo PHP_VERSION;') installed at $(command -v "php${PHP_VERSION}")."
        note "The user-space toolchain still comes first on PATH after 'source scripts/toolchain-env.sh'."
    fi
}

setup_mysql() {
    info "MySQL 8.4"
    install_packages mysql-server
    start_service mysql

    DB_NAME="$(env_value DB_DATABASE)"
    DB_USER="$(env_value DB_USERNAME)"
    local password="${MYSQL_APP_PASSWORD:-$(env_value DB_PASSWORD)}"

    # .env may still describe SQLite (a file path) or the root user: fall back to safe defaults.
    if [[ ! "${DB_NAME}" =~ ^[A-Za-z0-9_]{1,48}$ ]]; then
        DB_NAME="asr_platform"
    fi
    if [[ ! "${DB_USER}" =~ ^[A-Za-z0-9_]{1,32}$ ]] || [ "${DB_USER}" = "root" ]; then
        DB_USER="asr"
    fi
    if [ "${password}" = "null" ]; then
        password=""
    fi

    local user_exists
    user_exists="$(mysql --protocol=socket -uroot -N -e \
        "SELECT COUNT(*) FROM mysql.user WHERE user = '$(sql_quote "${DB_USER}")' AND host = 'localhost';")"

    local sql="
        CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
        CREATE DATABASE IF NOT EXISTS \`${DB_NAME}_testing\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

    if [ -z "${password}" ] && [ "${user_exists}" = "0" ]; then
        password="$(openssl rand -hex 16)"
        note "Generated a password for the new MySQL user ${DB_USER} (shown in the summary only)."
    fi

    if [ -n "${password}" ]; then
        local quoted
        quoted="$(sql_quote "${password}")"
        sql+="
        CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${quoted}';
        CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${quoted}';
        ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${quoted}';
        ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${quoted}';"
        DB_PASS_SUMMARY="${password}"
    else
        warn "MySQL user ${DB_USER} exists and no password was given: its password is left unchanged."
        warn "Set DB_PASSWORD in .env (or MYSQL_APP_PASSWORD) and run the script again to reset it."
        DB_PASS_SUMMARY="<unchanged>"
    fi

    sql+="
        GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost', '${DB_USER}'@'127.0.0.1';
        GRANT ALL PRIVILEGES ON \`${DB_NAME}_testing\`.* TO '${DB_USER}'@'localhost', '${DB_USER}'@'127.0.0.1';
        FLUSH PRIVILEGES;"

    mysql --protocol=socket -uroot -e "${sql}"
    note "Databases ${DB_NAME} and ${DB_NAME}_testing are ready for user ${DB_USER}."
}

setup_key_value_store() {
    info "Valkey or Redis"
    local package
    if package="$(first_available valkey-server)"; then
        KV_SERVICE="valkey-server"
    elif package="$(first_available redis-server)"; then
        KV_SERVICE="redis-server"
    else
        warn "neither valkey-server nor redis-server is available; skipped."
        return 0
    fi
    install_packages "${package}"
    start_service "${KV_SERVICE}"
    note "${package} listens on 127.0.0.1:6379 (phpredis works with both)."
}

setup_meilisearch() {
    info "Meilisearch ${MEILISEARCH_VERSION}"
    local arch
    case "$(uname -m)" in
        x86_64) arch="amd64" ;;
        aarch64 | arm64) arch="aarch64" ;;
        *) warn "unsupported architecture $(uname -m); skipped."; return 0 ;;
    esac

    local binary="/usr/local/bin/meilisearch"
    local wanted="${MEILISEARCH_VERSION#v}"
    if [ -x "${binary}" ] && "${binary}" --version 2>/dev/null | grep -q " ${wanted}\$"; then
        note "meilisearch ${wanted} already installed."
    else
        local url="https://github.com/meilisearch/meilisearch/releases/download/${MEILISEARCH_VERSION}/meilisearch-linux-${arch}"
        local tmp
        tmp="$(mktemp)"
        curl --fail --location --silent --show-error --output "${tmp}" "${url}"
        install -m 0755 "${tmp}" "${binary}"
        rm -f "${tmp}"
        note "installed $("${binary}" --version)."
    fi

    if ! id meilisearch >/dev/null 2>&1; then
        useradd --system --home-dir /var/lib/meilisearch --shell /usr/sbin/nologin meilisearch
    fi
    install -d -o meilisearch -g meilisearch -m 0750 /var/lib/meilisearch

    # Master key generated once, readable by root and the service only.
    if [ ! -f /etc/meilisearch.env ]; then
        umask 077
        printf 'MEILI_MASTER_KEY=%s\n' "$(openssl rand -hex 24)" > /etc/meilisearch.env
        umask 022
    fi

    if has_systemd; then
        cat > /etc/systemd/system/meilisearch.service <<'UNIT'
[Unit]
Description=Meilisearch (ASR platform, local only)
After=network.target

[Service]
User=meilisearch
Group=meilisearch
WorkingDirectory=/var/lib/meilisearch
EnvironmentFile=/etc/meilisearch.env
Environment=MEILI_ENV=development
Environment=MEILI_HTTP_ADDR=127.0.0.1:7700
Environment=MEILI_DB_PATH=/var/lib/meilisearch/data.ms
Environment=MEILI_DUMP_DIR=/var/lib/meilisearch/dumps
Environment=MEILI_NO_ANALYTICS=true
ExecStart=/usr/local/bin/meilisearch
Restart=on-failure

[Install]
WantedBy=multi-user.target
UNIT
        systemctl daemon-reload
        systemctl enable --now meilisearch
        note "Meilisearch listens on 127.0.0.1:7700; its master key is in /etc/meilisearch.env."
    else
        warn "systemd is not running: start Meilisearch manually with"
        note "sudo -u meilisearch env \$(sudo cat /etc/meilisearch.env) MEILI_NO_ANALYTICS=true MEILI_HTTP_ADDR=127.0.0.1:7700 MEILI_DB_PATH=/var/lib/meilisearch/data.ms /usr/local/bin/meilisearch"
    fi
}

install_pdf_libraries() {
    info "Headless Chromium libraries (spatie/laravel-pdf) and Arabic fonts"
    # Ubuntu 24.04+ renamed several libraries with a t64 suffix (64-bit time_t); take whichever exists.
    install_packages \
        fonts-liberation libnss3 libnspr4 libdbus-1-3 libdrm2 libexpat1 libfontconfig1 libgbm1 \
        libpango-1.0-0 libpangocairo-1.0-0 libcairo2 libx11-6 libx11-xcb1 libxcb1 libxcomposite1 \
        libxcursor1 libxdamage1 libxext6 libxfixes3 libxi6 libxkbcommon0 libxrandr2 libxrender1 \
        libxshmfence1 libxss1 libxtst6 xdg-utils \
        "$(first_available libasound2t64 libasound2 || true)" \
        "$(first_available libatk1.0-0t64 libatk1.0-0 || true)" \
        "$(first_available libatk-bridge2.0-0t64 libatk-bridge2.0-0 || true)" \
        "$(first_available libcups2t64 libcups2 || true)" \
        "$(first_available libglib2.0-0t64 libglib2.0-0 || true)" \
        "$(first_available libgtk-3-0t64 libgtk-3-0 || true)" \
        fonts-noto-core fonts-noto-color-emoji fonts-hosny-amiri
    note "Chromium itself is downloaded by Puppeteer when spatie/laravel-pdf is installed (Phase 9):"
    note "  bash scripts/run npx puppeteer browsers install chrome-headless-shell"
}

install_supervisor() {
    info "Supervisor"
    install_packages supervisor
    start_service supervisor
    local app_user="${SUDO_USER:-$(id -un)}"
    note "Example worker, to save as /etc/supervisor/conf.d/asr-worker.conf (then: sudo supervisorctl reread && sudo supervisorctl update):"
    cat <<CONF
    [program:asr-worker]
    command=/usr/bin/php${PHP_VERSION} ${PROJECT_DIR}/artisan queue:work --sleep=3 --tries=3 --max-time=3600
    user=${app_user}
    numprocs=1
    autostart=true
    autorestart=true
    stopwaitsecs=3600
    redirect_stderr=true
    stdout_logfile=${PROJECT_DIR}/storage/logs/worker.log
CONF
}

print_summary() {
    info "Done. Switch the application to MySQL and Redis/Valkey in .env:"
    if [ -n "${DB_NAME}" ]; then
        cat <<ENV
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=${DB_NAME}
    DB_USERNAME=${DB_USER}
    DB_PASSWORD=${DB_PASS_SUMMARY}
ENV
    fi
    if [ -n "${KV_SERVICE}" ]; then
        cat <<'ENV'
    REDIS_CLIENT=phpredis
    REDIS_HOST=127.0.0.1
    REDIS_PORT=6379
    CACHE_STORE=redis
    QUEUE_CONNECTION=redis
    SESSION_DRIVER=redis
ENV
    fi
    cat <<'NEXT'

    Then, as your normal user (not root):
      bash scripts/run php artisan config:clear
      bash scripts/run php artisan migrate --seed
      bash scripts/run php artisan storage:link

    Run the tests against MySQL (they use SQLite in memory by default):
      bash scripts/run env DB_CONNECTION=mysql DB_DATABASE=<database>_testing DB_USERNAME=<user> DB_PASSWORD=<password> php artisan test --compact

    Meilisearch is used from the search phase on (Laravel Scout):
      SCOUT_DRIVER=meilisearch  MEILISEARCH_HOST=http://127.0.0.1:7700  MEILISEARCH_KEY=<MEILI_MASTER_KEY from /etc/meilisearch.env>
NEXT
}

# -----------------------------------------------------------------------------
# Main
# -----------------------------------------------------------------------------

if [ "${1:-}" = "--help" ] || [ "${1:-}" = "-h" ]; then
    usage
    exit 0
fi

[ "$(id -u)" -eq 0 ] || die "run this script with sudo: sudo bash scripts/setup-wsl.sh"
command -v apt-get >/dev/null 2>&1 || die "apt-get not found: this script targets Ubuntu (WSL)."

if [ -r /etc/os-release ]; then
    # shellcheck source=/dev/null
    . /etc/os-release
    note "Detected ${PRETTY_NAME:-unknown system}."
    [ "${ID:-}" = "ubuntu" ] || warn "this script is written for Ubuntu 26.04; package names may differ."
fi

install_base_tools
[ -n "${SKIP_PHP:-}" ] || install_php
[ -n "${SKIP_MYSQL:-}" ] || setup_mysql
[ -n "${SKIP_REDIS:-}" ] || setup_key_value_store
[ -n "${SKIP_MEILISEARCH:-}" ] || setup_meilisearch
[ -n "${SKIP_PDF_LIBS:-}" ] || install_pdf_libraries
[ -n "${SKIP_SUPERVISOR:-}" ] || install_supervisor
print_summary
