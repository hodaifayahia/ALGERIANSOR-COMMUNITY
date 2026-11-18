#!/usr/bin/env bash
# Starts the QA services in the background: MySQL, Mailpit (SMTP 1025, inbox http://127.0.0.1:8025), the web server
# (http://127.0.0.1:8010), a queue worker and the scheduler. Logs and PIDs go to storage/qa. Stop with down.sh.
#
#   bash scripts/qa/up.sh
set -euo pipefail
# shellcheck source=env.sh
source "$(dirname "${BASH_SOURCE[0]}")/env.sh"
cd "$QA_APP"

[ -f .env.qa ] || { echo "Run bash scripts/qa/setup.sh first." >&2; exit 1; }
bash scripts/mysql-start.sh >/dev/null

start() {
    local name="$1"
    shift
    if [ -f "$QA_RUN/$name.pid" ] && kill -0 "$(cat "$QA_RUN/$name.pid")" 2>/dev/null; then
        echo "$name: already running"
        return
    fi
    # Own session and no terminal input: the services outlive the shell (and the `wsl` call) that started them.
    setsid nohup "$@" </dev/null >"$QA_RUN/$name.log" 2>&1 &
    echo $! >"$QA_RUN/$name.pid"
    echo "$name: started (pid $!)"
}

start mailpit mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 --database "$QA_RUN/mailpit.db"
start web env APP_ENV=qa php artisan serve --host=127.0.0.1 --port="$QA_PORT" --no-reload
start queue env APP_ENV=qa php artisan queue:work --sleep=1 --tries=3 --max-time=3600
start scheduler env APP_ENV=qa php artisan schedule:work

for _ in $(seq 1 30); do
    if curl -fs -o /dev/null "$QA_URL/up"; then
        echo "QA ready: $QA_URL (mail: http://127.0.0.1:8025)"
        exit 0
    fi
    sleep 1
done
echo "The web server did not answer on $QA_URL/up: see $QA_RUN/web.log" >&2
exit 1
