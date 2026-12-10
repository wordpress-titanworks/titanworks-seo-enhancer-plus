#!/usr/bin/env bash
# Lint every first-party PHP file.
set -euo pipefail
cd "$(dirname "$0")/.."
count=0
while IFS= read -r -d '' file; do
	php -l "$file" > /dev/null
	count=$((count + 1))
done < <(find . -name '*.php' -not -path './vendor/*' -not -path './node_modules/*' -print0)
echo "php -l: ${count} files OK"
