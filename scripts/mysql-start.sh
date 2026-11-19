#!/usr/bin/env bash
# Starts the user-space MySQL 8.4 LTS server used for local development and tests (no sudo).
#
#   bash scripts/mysql-start.sh        (from Windows: wsl -d Ubuntu --cd /home/houdaifa/app -- bash scripts/mysql-start.sh)
#
# Binaries:  ~/.local/share/asr-toolchain/mysql      (official generic "minimal" tarball, MD5-verified)
# Libraries: ~/.local/share/asr-toolchain/mysql-libs (libaio/libnuma/libncurses extracted from Ubuntu .debs)
# Data:      ~/.local/share/asr-toolchain/mysql-data
# Listens on 127.0.0.1:${ASR_MYSQL_PORT:-3306}, socket in the toolchain directory, utf8mb4_unicode_ci.
#
# On the first run it initialises the data directory (root without password, local only) and creates
# the databases `asr` (dev) and `asr_testing` (tests) plus the user `asr` (password: ${ASR_MYSQL_PASSWORD:-asr-local-dev}),
# which may also create/drop `asr_testing*` databases for parallel test runs. Stop it with scripts/mysql-stop.sh.
set -euo pipefail

TC="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}"
BASE="$TC/mysql"
DATA="$TC/mysql-data"
RUN="$TC/mysql-run"
PORT="${ASR_MYSQL_PORT:-3306}"
PASSWORD="${ASR_MYSQL_PASSWORD:-asr-local-dev}"
export LD_LIBRARY_PATH="$TC/mysql-libs${LD_LIBRARY_PATH:+:$LD_LIBRARY_PATH}"

if [ ! -x "$BASE/bin/mysqld" ]; then
    echo "MySQL is not installed in $BASE (see docs/decisions.md, ADR on MySQL)." >&2
    exit 1
fi

mkdir -p "$RUN"
cat > "$RUN/my.cnf" <<EOF
[mysqld]
basedir=$BASE
datadir=$DATA
socket=$RUN/mysql.sock
pid-file=$RUN/mysqld.pid
log-error=$RUN/mysqld.err
bind-address=127.0.0.1
port=$PORT
mysqlx=OFF
skip-log-bin
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
default-time-zone=+00:00
innodb_buffer_pool_size=256M
innodb_flush_log_at_trx_commit=2
innodb_doublewrite=OFF
max_connections=100
performance_schema=OFF

[client]
socket=$RUN/mysql.sock
port=$PORT
host=127.0.0.1
EOF

if [ -f "$RUN/mysqld.pid" ] && kill -0 "$(cat "$RUN/mysqld.pid")" 2>/dev/null; then
    echo "MySQL is already running (pid $(cat "$RUN/mysqld.pid")) on 127.0.0.1:$PORT."
    exit 0
fi

FIRST_RUN=0
if [ ! -d "$DATA/mysql" ]; then
    FIRST_RUN=1
    mkdir -p "$DATA"
    "$BASE/bin/mysqld" --defaults-file="$RUN/my.cnf" --initialize-insecure
fi

"$BASE/bin/mysqld" --defaults-file="$RUN/my.cnf" --daemonize >/dev/null

for _ in $(seq 1 30); do
    if "$BASE/bin/mysqladmin" --defaults-file="$RUN/my.cnf" -uroot ping >/dev/null 2>&1; then
        break
    fi
    sleep 1
done

if [ "$FIRST_RUN" = 1 ]; then
    "$BASE/bin/mysql" --defaults-file="$RUN/my.cnf" -uroot <<SQL
CREATE DATABASE IF NOT EXISTS asr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS asr_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'asr'@'127.0.0.1' IDENTIFIED BY '$PASSWORD';
CREATE USER IF NOT EXISTS 'asr'@'localhost' IDENTIFIED BY '$PASSWORD';
GRANT ALL PRIVILEGES ON asr.* TO 'asr'@'127.0.0.1', 'asr'@'localhost';
GRANT ALL PRIVILEGES ON \`asr\_testing%\`.* TO 'asr'@'127.0.0.1', 'asr'@'localhost';
FLUSH PRIVILEGES;
SQL
fi

echo "MySQL $("$BASE/bin/mysqld" --version | sed -E 's/.*Ver ([^ ]+).*/\1/') running on 127.0.0.1:$PORT (socket $RUN/mysql.sock)."
