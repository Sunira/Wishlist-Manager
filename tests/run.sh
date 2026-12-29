#!/usr/bin/env bash
# WP_LOCAL_ROOT points to WordPress core. Do not load the site's wp-config.php.
set -euo pipefail
: "${WP_LOCAL_ROOT:?Set WP_LOCAL_ROOT to the folder containing wp-settings.php}"
export WP_LOCAL_ROOT="$(cd "$WP_LOCAL_ROOT" && pwd)"
test -f "$WP_LOCAL_ROOT/wp-settings.php"
php_bin="${PWM_PHP:-php}"
source_dir="$(cd "$(dirname "$0")/.." && pwd)"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
export PWM_TEST_DIR="$tmp"
mkdir "$tmp/personal-wishlist-manager"
cp -R "$source_dir/tests" "$tmp/.pwm-test"
cd "$source_dir"
cp -R admin blocks includes public templates *.php "$tmp/personal-wishlist-manager/"
cd "$tmp/personal-wishlist-manager"
suite=../.pwm-test
find . -name '*.php' -exec "$php_bin" -l '{}' \; > "$suite/lint"
if grep -v 'No syntax errors' "$suite/lint"; then exit 1; fi
while IFS= read -r file; do node --check "$file"; done < <(find . -name '*.js')
run_wp() {
    "$php_bin" -d display_errors=1 "$suite/test.php" "$@" 2>"$suite/log" || { cat "$suite/log" >&2; return 1; }
    if grep -Eiv '^PASS ' "$suite/log" >&2; then return 1; fi
}
for format in csv json; do
    run_wp "$format" > "$suite/items.$format"
done
python3 - <<'PY'
import csv, json
with open('../.pwm-test/items.csv') as stream:
    rows = list(csv.DictReader(stream))
with open('../.pwm-test/items.json') as stream:
    data = json.load(stream)
assert len(rows) == len(data) == 4
assert rows[0]['Title'] == data[0]['title'] and rows[0]['Reason'] == 'nice, "pen"'
print('PASS CSV and JSON downloads')
PY
run_wp > "$suite/output"
if test -s "$suite/output"; then cat "$suite/output"; exit 1; fi
cat "$suite/log"
run_wp bookmark > "$suite/bookmark"
node "$suite/prices.js" < "$suite/bookmark"
node "$suite/lists.js"
node "$suite/block.js"
