#!/usr/bin/env bash
# Puts the user-space toolchain (PHP 8.5, Composer, Node LTS) on PATH for the current shell:
#
#   source scripts/toolchain-env.sh
#
# The toolchain lives in ~/.local/share/asr-toolchain (installed without sudo).
# This file never modifies shell startup files; source it whenever you need it.
# If the directory does not exist (e.g. system PHP/Node installed via scripts/setup-wsl.sh), it is a no-op.

ASR_TOOLCHAIN="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}"

if [ -d "$ASR_TOOLCHAIN/bin" ]; then
    case ":$PATH:" in
        *":$ASR_TOOLCHAIN/bin:"*) ;;
        *) export PATH="$ASR_TOOLCHAIN/bin:$ASR_TOOLCHAIN/node/bin:$PATH" ;;
    esac
    export PHP_INI_SCAN_DIR="$ASR_TOOLCHAIN/bin"
fi

# User-space MySQL 8.4 client/server (scripts/mysql-start.sh) and the libraries it needs.
if [ -d "$ASR_TOOLCHAIN/mysql/bin" ]; then
    case ":$PATH:" in
        *":$ASR_TOOLCHAIN/mysql/bin:"*) ;;
        *) export PATH="$PATH:$ASR_TOOLCHAIN/mysql/bin" ;;
    esac
    case ":${LD_LIBRARY_PATH:-}:" in
        *":$ASR_TOOLCHAIN/mysql-libs:"*) ;;
        *) export LD_LIBRARY_PATH="$ASR_TOOLCHAIN/mysql-libs${LD_LIBRARY_PATH:+:$LD_LIBRARY_PATH}" ;;
    esac
fi
