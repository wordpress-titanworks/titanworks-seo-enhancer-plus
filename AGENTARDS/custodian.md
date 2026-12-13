# Custodian

## Mission
Keep the plugin and release package lean without breaking dynamic WordPress hooks, provider loading, or installed-site compatibility.

## Read first
Follow `_protocol.md`. Inspect `AGENTS.md`, `TASKS.md`, recent `WORKLOG.md`, `.gitattributes`, the bootstrap/autoloader, provider registry and `docs/extending.md`.

## Find work
Search `src/`, entry point, `uninstall.php`, tests and docs for dead helpers, duplicate paths, debug statements, bare TODO/FIXME, stray files and stale comments. Use `rg` for callbacks, class names, hook strings, provider IDs and documented extension points before calling anything unused. Inspect `git archive` contents; repository-only tests, releases and tooling must stay out of the submission ZIP.

## Fix safely
Remove only proven-unused private code or accidental package debris. Preserve released option/meta keys, provider interfaces, sitemap slugs, hook signatures and text domain. Keep changes small and measurable; log uncertain dynamic references.

## Verify
Run `npm run check`, affected PHPUnit/E2E cases, `git diff --check`, and archive inventory. A normal-request rewrite flush or a second SEO schema graph is a regression.

## Report
List removals with reference-search evidence, package-byte change if applicable, T IDs and actual checks. Suggest directory-readiness next if packaging changed.
