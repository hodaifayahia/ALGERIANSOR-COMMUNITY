#!/usr/bin/env bash
# Fails when production paths contain debugging calls, TODO markers, unfilled content placeholders or secrets.
# Production paths: app, bootstrap, config, routes, resources, lang and the non-demo seeders (they run in production).
# Comment lines are ignored. The `[TO FILL` check also ignores the files that implement the placeholder detector
# (PLACEHOLDER_TOOLING); whether placeholders reach the public site is checked on data by `asr:content-check`
# (composer qa step `content-check`).
#
#   bash scripts/qa/forbidden-strings.sh
set -uo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/../.."

PATHS=(app bootstrap config routes resources lang database/seeders)
EXCLUDES=(--exclude='Demo*Seeder.php' --exclude-dir=Support --exclude='*.min.js')
COMMENT_LINE='^[^:]+:[0-9]+:\s*(\*|//|#(?!\[)|/\*|<!--)'
PLACEHOLDER_TOOLING='^(app/Console/Commands/(ContentCheckCommand|ContentToFillCommand)\.php|app/Filament/Admin/Widgets/ContentToFillWidget\.php|config/asr\.php):'

declare -A CHECKS=(
    ['PHP debugging call']='(^|[^>:$\w])(dd|dump|var_dump|ray)\(|->(dd|dump)\('
    ['JS console call']='console\.(log|debug|trace)\('
    ['TODO marker']='\b(TODO|FIXME|XXX)\b'
    ['Unfilled placeholder']='\[TO FILL'
    ['Private key']='-----BEGIN ([A-Z]+ )?PRIVATE KEY-----'
    ['Cloud/API secret']='AKIA[0-9A-Z]{16}|AIza[0-9A-Za-z_-]{35}|ghp_[A-Za-z0-9]{36}|sk-[A-Za-z0-9]{32,}|xox[baprs]-[A-Za-z0-9-]{10,}'
)

failed=0
for name in "${!CHECKS[@]}"; do
    matches="$(grep -rnP "${EXCLUDES[@]}" -- "${CHECKS[$name]}" "${PATHS[@]}" 2>/dev/null | grep -vP "$COMMENT_LINE")"
    if [ "$name" = 'Unfilled placeholder' ]; then
        matches="$(printf '%s\n' "$matches" | grep -vP "$PLACEHOLDER_TOOLING" | grep -v '^$')"
    fi
    count=0
    [ -n "$matches" ] && count="$(printf '%s\n' "$matches" | wc -l)"
    printf '%-22s %s\n' "$name:" "$count"
    if [ "$count" -gt 0 ]; then
        failed=1
        printf '%s\n' "$matches" | head -40 | sed 's/^/    /'
        [ "$count" -gt 40 ] && echo "    ... $((count - 40)) more"
    fi
done
exit "$failed"
