#!/usr/bin/env bash
# Prepares (or resets) the QA environment: .env.qa, the asr_qa MySQL database, a fresh migration with the full demo
# data and the QA accounts (docs/qa/ACCOUNTS.md), the storage link and the front-end build.
#
#   bash scripts/qa/setup.sh
set -euo pipefail
# shellcheck source=env.sh
source "$(dirname "${BASH_SOURCE[0]}")/env.sh"
cd "$QA_APP"

[ -f .env.qa ] || cp .env.qa.example .env.qa
grep -q '^APP_KEY=base64:' .env.qa || qa_artisan key:generate --force --no-interaction

bash scripts/mysql-start.sh >/dev/null
SOCKET="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}/mysql-run/mysql.sock"
mysql --socket="$SOCKET" -uroot <<'SQL'
CREATE DATABASE IF NOT EXISTS asr_qa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON asr_qa.* TO 'asr'@'localhost';
GRANT ALL PRIVILEGES ON asr_qa.* TO 'asr'@'127.0.0.1';
SQL

qa_artisan migrate:fresh --seed --force --no-interaction
qa_artisan storage:link --force --no-interaction >/dev/null 2>&1 || true
[ -f public/build/manifest.json ] || npm run build

echo "QA environment ready: start it with bash scripts/qa/up.sh ($QA_URL)."
