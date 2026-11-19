#!/usr/bin/env bash
# Stops the QA services started by up.sh (MySQL keeps running: stop it with scripts/mysql-stop.sh).
set -uo pipefail
# shellcheck source=env.sh
source "$(dirname "${BASH_SOURCE[0]}")/env.sh"

for name in scheduler queue web mailpit; do
    pidfile="$QA_RUN/$name.pid"
    if [ -f "$pidfile" ]; then
        pid="$(cat "$pidfile")"
        # Each service leads its own session (up.sh uses setsid): stop the whole group, children included.
        kill -TERM -- "-$pid" 2>/dev/null || kill "$pid" 2>/dev/null
        # Wait for the ports to be released before a following up.sh binds them again.
        for _ in $(seq 1 20); do
            kill -0 "$pid" 2>/dev/null || break
            sleep 0.5
        done
        echo "$name: stopped"
        rm -f "$pidfile"
    fi
done
