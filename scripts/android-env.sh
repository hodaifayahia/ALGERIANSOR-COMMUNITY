#!/usr/bin/env bash
# Puts the user-space Android toolchain (Temurin JDK 21, Android SDK) and Node on PATH for the current shell:
#
#   source scripts/android-env.sh
#
# Installed by mobile/scripts/setup-android.sh under ~/.local/share/asr-toolchain/android (no sudo).
# This file never modifies shell startup files; source it whenever you need it.

_asr_env_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=scripts/toolchain-env.sh
source "$_asr_env_dir/toolchain-env.sh"
unset _asr_env_dir

export ASR_ANDROID_ROOT="${ASR_ANDROID_ROOT:-$HOME/.local/share/asr-toolchain/android}"
export ASR_ANDROID_BUILD_TOOLS="${ASR_ANDROID_BUILD_TOOLS:-35.0.0}"
export JAVA_HOME="$ASR_ANDROID_ROOT/jdk"
export ANDROID_HOME="$ASR_ANDROID_ROOT/sdk"
export ANDROID_SDK_ROOT="$ANDROID_HOME"

for _asr_dir in \
    "$ANDROID_HOME/build-tools/$ASR_ANDROID_BUILD_TOOLS" \
    "$ANDROID_HOME/platform-tools" \
    "$ANDROID_HOME/cmdline-tools/latest/bin" \
    "$JAVA_HOME/bin"; do
    case ":$PATH:" in
        *":$_asr_dir:"*) ;;
        *) export PATH="$_asr_dir:$PATH" ;;
    esac
done
unset _asr_dir
