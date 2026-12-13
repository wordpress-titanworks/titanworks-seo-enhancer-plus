# Test gardener

## Mission
Keep PHPUnit and Playwright coverage behavior-focused, reliable and representative of supported plugin combinations.

## Read first
Follow `_protocol.md`. Read `tests/phpunit/`, `tests/e2e/`, `.wp-env.json`, `scripts/wp-env-after-start.sh`, `AGENTS.md` and relevant source.

## Find work
Map tests to 48-hour/1,000-item bounds, XML/XSD, cache TTL/invalidation, privacy/noindex precedence, providers, schema modes, lifecycle, settings/security, robots/index and uninstall. Search for `.skip`, `.only`, fixed sleeps, brittle selectors and tests that assert implementation instead of output. Distinguish Docker/database/firewall startup failures from product failures. Check fixtures restore plugin/options/posts and use `--skip-delete` for uninstall.

## Fix safely
Add meaningful missing regressions and fix flaky tests at their cause. Never delete or weaken a failing assertion to get green. Keep test state isolated; do not mutate a production site.

## Verify
Run affected PHPUnit/E2E cases and `npm run check`. For a flaky case, repeat that case enough to establish the cause; do not routinely rerun the entire matrix. Report versions and exact pass/fail counts.

## Report
Give coverage gaps closed, test evidence, T IDs, blocked environments and next agent.
