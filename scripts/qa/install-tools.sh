#!/usr/bin/env bash
# Installs the QA tools in user space (no sudo), checksum-verified (docs/qa/README.md).
#
#   bash scripts/qa/install-tools.sh
#
# Into ~/.local/share/asr-toolchain/qa:
#   bin/mailpit   SMTP catcher (axllent/mailpit)         bin/k6   load tests (grafana/k6)
#   zap/          OWASP ZAP (zaproxy/zaproxy, runs on the Android JDK)
#   browser-libs/ shared libraries Playwright's browsers need that the system lacks (extracted from Ubuntu .debs)
# Playwright's Chromium and Firefox go to ~/.cache/ms-playwright (npm devDependency @playwright/test).
# Every GitHub download is checked against the SHA-256 digest GitHub publishes for the release asset.
set -euo pipefail

APP="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
# shellcheck source=../toolchain-env.sh
source "$APP/scripts/toolchain-env.sh"

TC="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}"
QA="$TC/qa"
mkdir -p "$QA/bin" "$QA/downloads" "$QA/browser-libs"

# github_asset <owner/repo> <tag|latest> <asset-name-regex> -> prints "<url> <sha256> <name>"
github_asset() {
    local api="https://api.github.com/repos/$1/releases/$2"
    [ "$2" = "latest" ] || api="https://api.github.com/repos/$1/releases/tags/$2"
    curl -fsSL -H 'Accept: application/vnd.github+json' "$api" | node -e '
        let s = ""; process.stdin.on("data", (d) => (s += d)).on("end", () => {
            const release = JSON.parse(s);
            const asset = release.assets.find((a) => new RegExp(process.argv[1]).test(a.name));
            if (!asset || !asset.digest || !asset.digest.startsWith("sha256:")) {
                console.error("No asset with a SHA-256 digest matching " + process.argv[1] + " in " + release.tag_name);
                process.exit(1);
            }
            console.log(asset.browser_download_url, asset.digest.slice(7), asset.name);
        });' "$3"
}

# fetch_verified <owner/repo> <tag> <regex> -> prints the local path of the verified download
fetch_verified() {
    local url sha name
    read -r url sha name < <(github_asset "$1" "$2" "$3")
    local file="$QA/downloads/$name"
    [ -f "$file" ] || curl -fsSL -o "$file" "$url"
    echo "$sha  $file" | sha256sum -c --quiet - >&2 || { rm -f "$file"; echo "Checksum mismatch: $name" >&2; exit 1; }
    echo "$file"
}

if [ ! -x "$QA/bin/mailpit" ]; then
    file="$(fetch_verified axllent/mailpit latest '^mailpit-linux-amd64\.tar\.gz$')"
    tar -xzf "$file" -C "$QA/bin" mailpit
fi
echo "mailpit: $("$QA/bin/mailpit" version 2>/dev/null | head -1)"

if [ ! -x "$QA/bin/k6" ]; then
    file="$(fetch_verified grafana/k6 latest '^k6-v[0-9.]+-linux-amd64\.tar\.gz$')"
    tar -xzf "$file" -C "$QA/downloads"
    cp "$QA"/downloads/k6-v*-linux-amd64/k6 "$QA/bin/k6"
fi
echo "k6: $("$QA/bin/k6" version | head -1)"

if [ ! -x "$QA/zap/zap.sh" ]; then
    file="$(fetch_verified zaproxy/zaproxy latest '^ZAP_[0-9.]+_Crossplatform\.zip$')"
    rm -rf "$QA/zap" "$QA/zap-extract" && mkdir -p "$QA/zap-extract"
    (cd "$QA/zap-extract" && "$TC/android/jdk/bin/jar" xf "$file")
    mv "$QA"/zap-extract/ZAP_* "$QA/zap" && rm -rf "$QA/zap-extract"
    chmod +x "$QA/zap/zap.sh"
fi
echo "zap: $(ls "$QA"/zap/zap-*.jar 2>/dev/null | head -1 | xargs -r basename)"

cd "$APP"
# Playwright does not know Ubuntu 26.04 yet: use its Ubuntu 24.04 builds (same libraries, extracted below if missing).
export PLAYWRIGHT_HOST_PLATFORM_OVERRIDE="${PLAYWRIGHT_HOST_PLATFORM_OVERRIDE:-ubuntu24.04-x64}"
# `playwright install` hangs while unzipping under Node 26, so the browsers are downloaded from the URLs Playwright
# prints and unpacked with Python (permissions kept), then marked installed the way Playwright marks them.
# Only full Chromium (headless runs use it through `channel: 'chromium'`, playwright.config.ts) and Firefox.
# Playwright's CDN publishes no checksums: the downloads are verified by HTTPS only.
install_browser() {
    local browser="$1" url="$2" location="$3"
    if [ -f "$location/INSTALLATION_COMPLETE" ]; then
        echo "$browser: installed"
        return
    fi
    local file="$QA/downloads/$(basename "$location").zip"
    [ -s "$file" ] || curl -fsSL --retry 3 -o "$file" "$url"
    rm -rf "$location" && mkdir -p "$location"
    python3 -I - "$file" "$location" <<'PY'
import os, sys, zipfile
archive, destination = sys.argv[1], sys.argv[2]
with zipfile.ZipFile(archive) as bundle:
    for entry in bundle.infolist():
        path = bundle.extract(entry, destination)
        mode = (entry.external_attr >> 16) & 0o777
        if mode:
            os.chmod(path, mode)
PY
    touch "$location/INSTALLATION_COMPLETE" "$location/DEPENDENCIES_VALIDATED"
    echo "$browser: installed in $location"
}

dry_run="$(npx playwright install --dry-run chromium firefox)"
for browser in chromium firefox; do
    block="$(printf '%s\n' "$dry_run" | awk -v name="browser: $browser version" 'index($0, name) == 1 {found = 1; next} /^browser:/ {found = 0} found')"
    url="$(printf '%s\n' "$block" | awk '/Download url:/ {print $3; exit}')"
    location="$(printf '%s\n' "$block" | awk '/Install location:/ {print $3; exit}')"
    install_browser "$browser" "$url" "$location"
done

# Shared libraries the browsers need: the packages Playwright would apt-install, extracted without root.
packages="$(npx playwright install-deps --dry-run chromium firefox 2>/dev/null | grep -o 'apt-get install.*' | sed 's/apt-get install -y --no-install-recommends//' | tr -d '"' | tr ' ' '\n' | grep -v '^$' | sort -u)"
cd "$QA/downloads"
for package in $packages; do
    if dpkg -s "$package" >/dev/null 2>&1; then
        continue
    fi
    if ! ls "${package}"_*.deb >/dev/null 2>&1; then
        apt-get download "$package" >/dev/null 2>&1 || echo "apt-get download failed: $package" >&2
    fi
done
for deb in "$QA"/downloads/*.deb; do
    [ -e "$deb" ] && dpkg-deb -x "$deb" "$QA/browser-libs"
done
echo "browser libraries: $(find "$QA/browser-libs" -name '*.so*' | wc -l) files"
