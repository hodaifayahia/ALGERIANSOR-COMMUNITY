#!/usr/bin/env bash
# Runs the Pest suite with line coverage on the pcov PHP (scripts/qa/install-coverage-php.sh) and prints the coverage
# of the whole app and of the directories the QA plan targets (≥ 80%: app/Policies, app/Actions; app/Domain does
# not exist in this code base).
#
# PHPUnit keeps per-test coverage data, so one run of the whole suite exhausts WSL's memory while the workers write
# their reports. The suite therefore runs one test directory at a time (each with its own clover report), and the
# reports are merged: a line is covered when any run covered it. Reports: storage/qa/coverage/*.xml.
#
#   bash scripts/qa/coverage.sh        (composer qa step `coverage`)
set -uo pipefail
# shellcheck source=env.sh
source "$(dirname "${BASH_SOURCE[0]}")/env.sh"
cd "$QA_APP"
unset APP_ENV

PHP="$QA_APP/scripts/qa/coverage-php"
PHPRC_FILE="${ASR_TOOLCHAIN:-$HOME/.local/share/asr-toolchain}/qa/php/php.ini"
OUT="$QA_RUN/coverage"
TARGET="${QA_COVERAGE_TARGET:-80}"
rm -rf "$OUT" && mkdir -p "$OUT"

"$PHP" -r 'exit(extension_loaded("pcov") ? 0 : 1);' || { echo "pcov PHP missing: bash scripts/qa/install-coverage-php.sh" >&2; exit 2; }

chunks=(tests/Unit)
for dir in tests/Feature/*/; do
    chunks+=("${dir%/}")
done
loose=(tests/Feature/*.php)

failed=0
total_tests=0
run_chunk() {
    local name="$1"
    shift
    local log="$OUT/$name.log"
    # Two workers: a worker that receives no test writes no coverage file and paratest then fails the merge.
    "$PHP" vendor/bin/pest --parallel --processes=2 --passthru-php="'-c' '$PHPRC_FILE'" \
        --coverage-clover "$OUT/$name.xml" --colors=never "$@" >"$log" 2>&1
    local status=$?
    local summary
    summary="$(grep -oP 'Tests:\s+\K.*' "$log" | tail -1)"
    printf '%-28s %s%s\n' "$name" "${summary:-no summary}" "$([ "$status" -ne 0 ] && echo "  FAILED (exit $status, see $log)")"
    [ "$status" -eq 0 ] || failed=1
    total_tests=$((total_tests + $(grep -oP 'Tests:\s+(\d+ \w+, )*\K\d+(?= passed)' "$log" | tail -1 || echo 0)))
}

for chunk in "${chunks[@]}"; do
    run_chunk "$(echo "$chunk" | tr '/' '-')" "$chunk"
done
[ -e "${loose[0]}" ] && run_chunk "tests-Feature-root" "${loose[@]}"
echo "Tests passed across chunks: $total_tests"

"$PHP" -r '
    [$script, $dir, $root, $target] = $argv;
    $root = realpath($root) . "/";
    $lines = [];
    foreach (glob("$dir/*.xml") as $report) {
        $xml = simplexml_load_file($report);
        foreach ($xml->xpath("//file") as $file) {
            $path = str_replace($root, "", (string) $file["name"]);
            foreach ($file->line as $line) {
                if ((string) $line["type"] !== "stmt") {
                    continue;
                }
                $number = (int) $line["num"];
                $lines[$path][$number] = ($lines[$path][$number] ?? false) || (int) $line["count"] > 0;
            }
        }
    }
    $groups = ["app (all)" => "app/", "app/Policies" => "app/Policies/", "app/Actions" => "app/Actions/"];
    $failed = false;
    foreach ($groups as $label => $prefix) {
        $covered = $all = 0;
        foreach ($lines as $path => $statements) {
            if (str_starts_with($path, $prefix)) {
                $all += count($statements);
                $covered += count(array_filter($statements));
            }
        }
        $percent = $all ? 100 * $covered / $all : 0;
        $targeted = $label !== "app (all)";
        $failed = $failed || ($targeted && $percent < (float) $target);
        printf("%-14s %6.2f%%  (%d / %d lines)%s\n", $label, $percent, $covered, $all, $targeted ? "  target $target%" : "");
    }
    exit($failed ? 1 : 0);
' "$OUT" "$QA_APP" "$TARGET"
coverage_status=$?

[ "$failed" -eq 0 ] || exit 1
exit "$coverage_status"
