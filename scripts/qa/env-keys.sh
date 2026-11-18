#!/usr/bin/env bash
# Fails when the code reads an environment variable that .env.example does not list (set or commented out).
# Also prints the .env.example keys that no code reads (information only: framework and package keys are expected).
#
#   bash scripts/qa/env-keys.sh
set -uo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/../.."

used="$(
    {
        grep -rhoP "(?<![\w>:])env\(\s*['\"]\K[A-Z][A-Z0-9_]+" app bootstrap config routes database resources/views 2>/dev/null
        grep -rhoP "import\.meta\.env\.\K VITE_[A-Z0-9_]+" resources/js 2>/dev/null
        grep -rhoP "import\.meta\.env\.\KVITE_[A-Z0-9_]+" resources/js 2>/dev/null
    } | tr -d ' ' | sort -u
)"
listed="$(grep -oP '^#?\s*\K[A-Z][A-Z0-9_]+(?==)' .env.example | sort -u)"

missing="$(comm -23 <(printf '%s\n' "$used") <(printf '%s\n' "$listed"))"
unused="$(comm -13 <(printf '%s\n' "$used") <(printf '%s\n' "$listed"))"

echo "Variables read by the code: $(printf '%s\n' "$used" | grep -c .)"
echo "Variables in .env.example:  $(printf '%s\n' "$listed" | grep -c .)"
if [ -n "$missing" ]; then
    echo "Missing from .env.example ($(printf '%s\n' "$missing" | wc -l)):"
    printf '%s\n' "$missing" | sed 's/^/    /'
fi
if [ -n "$unused" ]; then
    echo "Listed but not read by app code (information): $(printf '%s\n' "$unused" | tr '\n' ' ')"
fi
[ -z "$missing" ]
