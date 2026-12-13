#!/usr/bin/env bash
# Runs after `wp-env start`: pretty permalinks, compatibility plugins inactive (tests toggle them), our plugin active.
set -euo pipefail
for env in cli tests-cli; do
	npx wp-env run "$env" wp core update-db --quiet > /dev/null
	npx wp-env run "$env" wp rewrite structure '/%postname%/' --hard > /dev/null
	npx wp-env run "$env" wp plugin deactivate seo-by-rank-math wordpress-seo litespeed-cache --quiet > /dev/null
	npx wp-env run "$env" wp plugin activate titanworks-seo-enhancer-plus --quiet > /dev/null
	npx wp-env run "$env" wp option update blog_public 1 > /dev/null
done
