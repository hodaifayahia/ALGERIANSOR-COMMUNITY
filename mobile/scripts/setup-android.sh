#!/usr/bin/env bash
# Installs the user-space Android toolchain for the ASR app (idempotent, no sudo, no profile edits):
#   - Eclipse Temurin JDK 21 (checked against the pinned SHA-256 and the published .sha256.txt)
#   - Android command-line tools (checked against the SHA-256 published on developer.android.com/studio)
#   - SDK licences accepted non-interactively, then platform-tools, the platform and build-tools of the
#     Capacitor 8 template (compileSdk 36).
#
# Usage: bash mobile/scripts/setup-android.sh
# Then:  source scripts/android-env.sh
set -euo pipefail

JDK_VERSION="21.0.13+9"
JDK_FILE="OpenJDK21U-jdk_x64_linux_hotspot_21.0.13_9.tar.gz"
JDK_URL="https://github.com/adoptium/temurin21-binaries/releases/download/jdk-21.0.13%2B9/${JDK_FILE}"
JDK_SHA256="d7f5d5cf865a2902b70ff549b97586a7d3f234e016f041ab447ea740c7d66d1c"

CMDLINE_FILE="commandlinetools-linux-15859902_latest.zip"
CMDLINE_URL="https://dl.google.com/android/repository/${CMDLINE_FILE}"
CMDLINE_SHA256="4e4c464f145a7512b57d088ac6c278c03c9eea610886b35a5e0804e74eedf583"

COMPILE_SDK="36"
BUILD_TOOLS="35.0.0" # default of the Android Gradle Plugin 8.13 used by the template

ROOT="${ASR_ANDROID_ROOT:-$HOME/.local/share/asr-toolchain/android}"
mkdir -p "$ROOT" "$ROOT/keys"
chmod 700 "$ROOT/keys"

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

verify() { # file expected-sha256
    local actual
    actual="$(sha256sum "$1" | cut -d' ' -f1)"
    if [ "$actual" != "$2" ]; then
        echo "Checksum mismatch for $1: expected $2, got $actual" >&2
        exit 1
    fi
}

if [ -x "$ROOT/jdk/bin/java" ] && "$ROOT/jdk/bin/java" -version 2>&1 | grep -q "21\."; then
    echo "JDK already installed: $ROOT/jdk"
else
    echo "Downloading Temurin JDK $JDK_VERSION"
    curl -fsSL -o "$WORK/$JDK_FILE" "$JDK_URL"
    curl -fsSL -o "$WORK/jdk.sha256.txt" "$JDK_URL.sha256.txt"
    verify "$WORK/$JDK_FILE" "$JDK_SHA256"
    if [ "$(cut -d' ' -f1 "$WORK/jdk.sha256.txt")" != "$JDK_SHA256" ]; then
        echo "Published JDK checksum differs from the pinned one" >&2
        exit 1
    fi
    mkdir -p "$WORK/jdk"
    tar -xzf "$WORK/$JDK_FILE" -C "$WORK/jdk" --strip-components=1
    rm -rf "$ROOT/jdk"
    mv "$WORK/jdk" "$ROOT/jdk"
fi

SDK="$ROOT/sdk"
if [ -x "$SDK/cmdline-tools/latest/bin/sdkmanager" ]; then
    echo "Command-line tools already installed"
else
    echo "Downloading Android command-line tools"
    curl -fsSL -o "$WORK/$CMDLINE_FILE" "$CMDLINE_URL"
    verify "$WORK/$CMDLINE_FILE" "$CMDLINE_SHA256"
    mkdir -p "$WORK/cmdline" "$SDK/cmdline-tools"
    if command -v unzip >/dev/null 2>&1; then
        unzip -q "$WORK/$CMDLINE_FILE" -d "$WORK/cmdline"
    else
        python3 -I -m zipfile -e "$WORK/$CMDLINE_FILE" "$WORK/cmdline"
        chmod +x "$WORK/cmdline/cmdline-tools/bin/"*
    fi
    rm -rf "$SDK/cmdline-tools/latest"
    mv "$WORK/cmdline/cmdline-tools" "$SDK/cmdline-tools/latest"
fi

export JAVA_HOME="$ROOT/jdk"
export ANDROID_HOME="$SDK"
export ANDROID_SDK_ROOT="$SDK"
SDKMANAGER="$SDK/cmdline-tools/latest/bin/sdkmanager"

# `yes` ends with SIGPIPE once sdkmanager exits: judge the pipeline by sdkmanager's status only.
set +o pipefail
yes | "$SDKMANAGER" --sdk_root="$SDK" --licenses >/dev/null
set -o pipefail
"$SDKMANAGER" --sdk_root="$SDK" "platform-tools" "platforms;android-${COMPILE_SDK}" "build-tools;${BUILD_TOOLS}"

echo "Android toolchain ready in $ROOT (source scripts/android-env.sh)"
