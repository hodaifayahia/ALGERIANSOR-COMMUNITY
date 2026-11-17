#!/usr/bin/env bash
# Builds the ASR Android app (see docs/mobile.md).
#
#   bash scripts/build.sh debug     -> dist/asr-<version>-debug.apk     (server http://10.0.2.2:8000 unless ASR_SERVER_URL is set)
#   bash scripts/build.sh release   -> dist/asr-<version>-release.apk + dist/asr-<version>-release.aab (signed with the upload key)
#
# Env: ASR_SERVER_URL, ASR_APP_ID, ASR_VERSION_CODE, ASR_KEYSTORE_PROPERTIES.
# Never run Gradle while Pest or Larastan runs (WSL memory).
set -euo pipefail

VARIANT="${1:-}"
if [ "$VARIANT" != "debug" ] && [ "$VARIANT" != "release" ]; then
    echo "Usage: bash scripts/build.sh debug|release" >&2
    exit 1
fi

MOBILE="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# shellcheck source=scripts/android-env.sh
source "$MOBILE/../scripts/android-env.sh"
cd "$MOBILE"

if [ "$VARIANT" = "debug" ]; then
    export ASR_SERVER_URL="${ASR_SERVER_URL:-http://10.0.2.2:8000}"
    export ASR_DEV=1
else
    export ASR_SERVER_URL="${ASR_SERVER_URL:-https://asr.univ-ghardaia.dz}"
    export ASR_DEV=0
    PROPERTIES="${ASR_KEYSTORE_PROPERTIES:-$ASR_ANDROID_ROOT/keys/asr-upload.properties}"
    if [ ! -f "$PROPERTIES" ]; then
        echo "No upload key properties at $PROPERTIES: run scripts/create-upload-key.sh first." >&2
        exit 1
    fi
fi
export ASR_SERVER_URL="${ASR_SERVER_URL%/}"
ASR_APP_ID="${ASR_APP_ID:-dz.univghardaia.asr}"

HOST="${ASR_SERVER_URL#*://}"
HOST="${HOST%%/*}"
HOST="${HOST%%:*}"
VERSION="$(node -p "require('./package.json').version")"

echo "Building $VARIANT $VERSION ($ASR_APP_ID) for $ASR_SERVER_URL"

npx cap sync android

# The offline screen's retry button targets the server URL: patch the synced copy only (www/ keeps the placeholder).
OFFLINE="android/app/src/main/assets/public/offline.html"
ESCAPED_URL="$(printf '%s' "$ASR_SERVER_URL" | sed 's/[&|\\]/\\&/g')"
sed -i "s|__ASR_SERVER_URL__|$ESCAPED_URL|g" "$OFFLINE"

mkdir -p dist
cd android
GRADLE_ARGS=(--no-daemon "-PasrHost=$HOST" "-PasrAppId=$ASR_APP_ID")

if [ "$VARIANT" = "debug" ]; then
    ./gradlew "${GRADLE_ARGS[@]}" assembleDebug
    cp app/build/outputs/apk/debug/app-debug.apk "../dist/asr-$VERSION-debug.apk"
    echo "dist/asr-$VERSION-debug.apk"
else
    ./gradlew "${GRADLE_ARGS[@]}" assembleRelease bundleRelease
    APK="app/build/outputs/apk/release/app-release.apk"
    if [ ! -f "$APK" ]; then
        echo "Release APK is unsigned (app-release-unsigned.apk): check the keystore properties." >&2
        exit 1
    fi
    apksigner verify --print-certs "$APK"
    cp "$APK" "../dist/asr-$VERSION-release.apk"
    cp app/build/outputs/bundle/release/app-release.aab "../dist/asr-$VERSION-release.aab"
    echo "dist/asr-$VERSION-release.apk"
    echo "dist/asr-$VERSION-release.aab"
fi
