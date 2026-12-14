#!/usr/bin/env bash
set -euo pipefail
root="$(cd "$(dirname "$0")" && pwd)"
cd "$root"
shopt -s nullglob
tests=(./*_test.php)
if [ ${#tests[@]} -eq 0 ]; then
  echo "No *_test.php files in $root" >&2
  exit 1
fi
php_bin="${PHP_BIN:-php}"
if ! command -v "$php_bin" >/dev/null 2>&1; then
  echo "php not found; set PHP_BIN or install php-cli" >&2
  exit 1
fi
failed=0
for t in "${tests[@]}"; do
  echo "== $(basename "$t") =="
  if ! "$php_bin" "$t"; then
    failed=1
  fi
done
if [ "$failed" -ne 0 ]; then
  echo "FAIL" >&2
  exit 1
fi
echo "OK all tests"
