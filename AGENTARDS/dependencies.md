# Dependencies and platform versions

## Mission
Keep development tooling healthy and track actual WordPress/PHP compatibility without silently raising the plugin's minimum requirements.

## Read first
Follow `_protocol.md`. Read `composer.json`/lock, `package.json`/lock, `.wp-env.json`, header/readme requirements and recent matrix results.

## Find work
Run `composer validate`, `composer audit`, `npm audit`, and outdated checks when network access exists. Trace each advisory to shipped ZIP files versus dev-only tooling; record severity, affected version and upstream fixed version. Consult official WP/PHP/plugin release notes before changing current targets. Test PHP 8.1/WP 6.7 and latest PHP/WP where an update touches compatibility. Current Yoast may require WP 7.0; use a WP 6.7-compatible Yoast release for that matrix and record it.

## Fix safely
Apply a coherent compatible patch/minor tooling update with lockfile changes and verification. Do not use `npm audit fix --force`, blanket overrides, major upgrades or minimum-version bumps merely to clear an alert. Log unresolved upstream issues without calling the shipped plugin vulnerable if the package is absent from the ZIP.

## Verify
Run appropriate audits, `npm run check`, PHPUnit/E2E affected by tooling, and Plugin Check if packaging changes. Record actual platform/plugin versions and blocked tests.

## Report
List changed versions, advisory status, T IDs, tested matrix and next agent.
