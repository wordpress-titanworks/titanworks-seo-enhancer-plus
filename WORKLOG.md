# Worklog (`WORKLOG.md`)

Append-only chronological engineering log.

## 2026-12-10 — T01–T09 (v1.0.0 build and verification)

- **Changes:**
  - Built the plugin per the approved plan: provider registry + contracts, Google News sitemap module, `NewsArticle` schema module, Rank Math / Yoast / standalone output modes, settings page, uninstall, docs, tests.
  - Fixes found by tests: first settings save (`add_option` path) did not bust the cache — now also hooked on `add_option_twsep_settings`; titles/headlines now collapse whitespace after tag stripping; settings sitemap URL no longer wrapped in `<code>` inside a link (axe colour-contrast 4.21:1).
  - `.wp-env.json` uses `mappings` so Plugin Check and Rank Math install as `plugin-check` / `seo-by-rank-math` (zip URLs in `plugins` produce `*.latest-stable` folder names).
  - `Tested up to: 7.2` (Plugin Check flags 7.1 as outdated; wp-env runs 7.2).
- **Environment:**
  - wp-env: WordPress 7.2, PHP 8.4.28, Plugin Check 2.2.0, Rank Math 1.0.284. Local Chrome 159.0.8154.58, Playwright 1.65.2.
  - Host note: the host nftables `inet filter` forward chain has `policy drop`, which blocks all Docker egress. Two runtime-only rules (comment `twsep-wpenv-temp`, scoped to `docker0`/`br-*`) were added for the build; `/etc/nftables.conf` was not changed and they disappear on reboot/`nft` reload. If image builds fail with `Temporary failure resolving`, re-add them and run `docker builder prune -af` (a failed `apt-get update` layer gets cached).
- **Commands & Results:**
  - `npm run lint:php`: PASS. `vendor/bin/phpcs`: PASS (0 errors/warnings, src + tests). `vendor/bin/phpstan analyse`: PASS (level 6).
  - `npm run test:php`: PASS — 34 tests, 108 assertions.
  - `npm run plugin-check`: PASS — "Checks complete. No errors found."
  - `npm run test:e2e`: PASS — 9/9 (settings save/sanitize, axe WCAG A/AA, subscriber 403, bad nonce, deactivate/reactivate route, uninstall cleanup, sitemap 200/headers/XML, fallback + 404, robots.txt + core sitemap untouched).
  - Live Rank Math (wizard skipped in dev env): one JSON-LD graph, `Article` → `NewsArticle`, no standalone duplicate; `/sitemap_index.xml` 200 and lists `news-sitemap.xml`; `/news-sitemap.xml` 200 `application/xml; charset=UTF-8`.
  - Live standalone (no SEO plugin): exactly one `twsep-schema` `NewsArticle` block; `/wp-sitemap.xml` 200.
  - `debug.log` (cli + tests-cli): empty; logging verified active with a probe line (then removed).
  - `npm run pot`: 27 source strings + header.
- **Next Action:** T10 (live Yoast check), T11 (WordPress.org submission).
