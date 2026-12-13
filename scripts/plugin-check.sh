#!/usr/bin/env bash
# Runs WordPress Plugin Check (static + runtime checks) inside wp-env.
set -euo pipefail
plugin="${1:-titanworks-seo-enhancer-plus}"
if (($#)); then
	shift
fi
npx wp-env run cli wp plugin activate plugin-check > /dev/null
npx wp-env run cli wp plugin check "$plugin" \
	--require=./wp-content/plugins/plugin-check/cli.php \
	--exclude-directories=vendor,node_modules,tests,scripts,docs,releases,test-results,playwright-report \
	--exclude-files=.phpunit.result.cache,AGENTS.md,CLAUDE.md,TASKS.md,WORKLOG.md,CHANGELOG.md,composer.json,composer.lock,package.json,package-lock.json,phpcs.xml.dist,phpstan.neon.dist,phpunit.xml.dist,playwright.config.mjs,.wp-env.json,.gitignore,.gitattributes \
	"$@"
