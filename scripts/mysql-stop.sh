#!/usr/bin/env bash
# Stops the user-space MySQL server started by scripts/mysql-start.sh (clean shutdown).
#
#   bash scripts/mysql-stop.sh
set -euo pipefail

TC="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}"
RUN="$TC/mysql-run"
export LD_LIBRARY_PATH="$TC/mysql-libs${LD_LIBRARY_PATH:+:$LD_LIBRARY_PATH}"

if [ ! -f "$RUN/mysqld.pid" ] || ! kill -0 "$(cat "$RUN/mysqld.pid")" 2>/dev/null; then
    echo "MySQL is not running."
    exit 0
fi

"$TC/mysql/bin/mysqladmin" --defaults-file="$RUN/my.cnf" -uroot shutdown
echo "MySQL stopped."
