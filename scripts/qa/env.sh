#!/usr/bin/env bash
# Shell environment of the QA scripts (source it): toolchain, QA tools, Playwright host override.
# APP_ENV is NOT exported here: commands that must use .env.qa prefix it themselves (qa_artisan), so the Pest suite
# keeps phpunit.xml's testing environment.

QA_APP="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
# shellcheck source=../toolchain-env.sh
source "$QA_APP/scripts/toolchain-env.sh"

QA_TOOLS="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}/qa"
QA_RUN="$QA_APP/storage/qa"
QA_PORT="${QA_PORT:-8010}"
QA_URL="http://127.0.0.1:$QA_PORT"
export QA_APP QA_TOOLS QA_RUN QA_PORT QA_URL
# OWASP ZAP runs on the JDK installed for the Android build.
export JAVA_HOME="${JAVA_HOME:-${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}/android/jdk}"
export PATH="$QA_TOOLS/bin:$JAVA_HOME/bin:$PATH"
export PLAYWRIGHT_HOST_PLATFORM_OVERRIDE="${PLAYWRIGHT_HOST_PLATFORM_OVERRIDE:-ubuntu24.04-x64}"
mkdir -p "$QA_RUN"

# Runs artisan against .env.qa.
qa_artisan() {
    (cd "$QA_APP" && APP_ENV=qa php artisan "$@")
}

# Runs a command with the browser libraries extracted by scripts/qa/install-tools.sh.
with_browser_libs() {
    LD_LIBRARY_PATH="$QA_TOOLS/browser-libs/usr/lib/x86_64-linux-gnu:$QA_TOOLS/browser-libs/lib/x86_64-linux-gnu${LD_LIBRARY_PATH:+:$LD_LIBRARY_PATH}" "$@"
}
