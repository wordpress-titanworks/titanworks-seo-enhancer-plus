#!/usr/bin/env bash
# Runs after `wp-env start`: pretty permalinks, Rank Math inactive by default (tests toggle it), our plugin active.
set -euo pipefail
for env in cli tests-cli; do
	npx wp-env run "$env" wp rewrite structure '/%postname%/' --hard > /dev/null
	npx wp-env run "$env" wp plugin deactivate seo-by-rank-math --quiet > /dev/null 2>&1 || true
	npx wp-env run "$env" wp plugin activate titanworks-seo-enhancer-plus --quiet > /dev/null
	npx wp-env run "$env" wp option update blog_public 1 > /dev/null
done
