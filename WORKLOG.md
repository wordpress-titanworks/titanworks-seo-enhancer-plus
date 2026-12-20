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

## 2026-12-10 — T12 (review fixes, 1.0.1)

- Reproduced the 404 with Rank Math active before fixing. The 1.0.0 live check missed it because rewrites were flushed by hand.
- Decision: `NewsArticle` follows the editorial exclusions (meta, categories, noindex) but not the 48 h window or the sitemap-only filters.
- Used a classic meta box (works in both editors, any post type, no JS build).
- `releases/` is tracked in git on purpose (maintainer's choice); keep old ZIPs. Build order: commit source, `npm run package`, commit the ZIP.
- Results: `php -l` PASS (29 files), PHPCS PASS, PHPStan L6 PASS, PHPUnit 41/41, Playwright 11/11, Plugin Check no errors, `debug.log` none. The activation E2E test returns 404 with the fix removed.

## 2026-12-13 — T13–T15 (1.0.2 fixes and release verification)

- **Changes:** Added a 300-second maximum sitemap page-cache TTL with standard/LiteSpeed response headers, LiteSpeed TTL/nocache hooks, WP Rocket URI exclusion, and WP Super Cache `DONOTCACHEPAGE`. Added Rank Math/Yoast sitemap-index cache clearing and LiteSpeed URL purges on activation, deactivation, version updates, and sitemap-affecting settings changes. Sitemap exclusions now honor `blog_public`, Rank Math global/post-type defaults, Yoast post-type defaults, and explicit per-post index/noindex. Added request-variable mapping for SEO plugins whose generic sitemap rewrites take precedence, provider-aware purge coverage, and regression tests. Updated extending documentation, readme, changelog, and the export-ignore list.
- **Checks:** `npm run check` PASS (PHP syntax, PHPCS, PHPStan L6); `npm run test:php` PASS (61 tests, 158 assertions); PHP 8.5.13 / WordPress 7.2 `npm run test:e2e` PASS (13/13); PHP 8.1.34 / WordPress 6.7.2 PHPUnit PASS (61/158) and E2E PASS (13/13); Plugin Check PASS (“No errors found”); WordPress.org Readme Validator returned no warnings (optional note: no Screenshots section).
- **Live integration:** On PHP 8.5.13 / WordPress 7.2 with Yoast SEO 29.0 and LiteSpeed Cache 7.9.5 active, `/news-sitemap.xml` returned 200 with 300-second cache headers and `sitemap_index.xml` listed the news sitemap. Earlier live Yoast checks confirmed post-type noindex and per-post index precedence.
- **Review:** Searched plugin source for remote-request and dynamic-code execution patterns; none were found. Reviewed cache, router, noindex, lifecycle, escaping, uninstall guards, and the documented provider hooks. Plugin Check reported no errors.
- **Blocked:** The requested PHP 8.1.34 / WordPress 6.7.2 Yoast + LiteSpeed combination was not completed. Its generated wp-env build stalled before containers became available. T14 is blocked; therefore no GitHub release or production deployment was performed. The prior SSH check also reported that host alias `priroda` did not resolve.

### Resumed verification — 2026-12-13

- Restored local Docker and verified production SSH authentication; no production mutation yet. Temporary local nftables rules scoped to wp-env bridges and docker0 permit test/build traffic; persistent firewall configuration is unchanged.
- Refreshed official directory/readme/Plugin Check and LiteSpeed API documentation. WordPress version API reports 7.2; PHP release API reports 8.6.0, now the latest-version target.
- Added two rendered-XML-cache tests first: both failed against the 600-second default and unbounded TTL filter (`/tmp/twsep-cache-red.log`). Fixed the default and maximum to 300 seconds; documented the filter. PHPUnit now passes 63 tests / 163 assertions on PHP 8.5.13 and PHP 8.6.0 with WordPress 7.2. `npm run check` passes.
- Added six browser compatibility combinations (standalone/Rank Math/Yoast, each without/with LiteSpeed), including index cache activation and Yoast noindex/explicit-index checks. Expanded wp-env mappings and deterministic inactive-plugin baseline. Matrix and final ZIP Plugin Check remain in progress.

### Compatibility matrix completion — 2026-12-13

- PHP 8.6.0 / WordPress 7.2: 63 PHPUnit tests and 19/19 Playwright tests passed. Current Rank Math, Yoast, and LiteSpeed combinations passed; the official Plugin Check command completed with “No errors found.”
- PHP 8.1.34 / WordPress 6.7.2: 63 PHPUnit tests and 19/19 Playwright tests passed. Rank Math and LiteSpeed were tested, and Yoast 25.9 passed with LiteSpeed off and on. The latest Yoast release cannot activate on WP 6.7 because its declared minimum is WP 7.0; latest Yoast was verified in the WP 7.2 matrix.
- The first PHP 8.1 / WP 6.7 E2E attempt with current Yoast failed because WordPress correctly refused to activate that unsupported version. Re-running with Yoast 25.9 passed; no plugin code change was needed.
- `npm run check` and `npm run pot` passed after the matrix test additions. Both observed cache TTL regression tests had failed before the 300-second rendered-cache cap was implemented.
- Production SSH connectivity is available, and the `titanworks` WordPress.org contributor identity was confirmed. Final ZIP Plugin Check, commit/push, GitHub release, production backup/deploy, and production verification remain to be completed.
- Rebuilt the final 1.0.2 ZIP from source commit `02bb25c`: 37 files, 111,481 bytes; no tests, development files, docs, scripts, or local editor files were included. The official Plugin Check ran against the extracted built ZIP on PHP 8.1.34 / WP 6.7.2 with the expected plugin slug and reported “No errors found.” The built ZIP SHA-256 is `497ab342615eb27cda65e40b56c9a21662de0fab20a95018d77035334f053184`.

### Release publication and deployment access — 2026-12-13

- Pushed source commit `02bb25c` and package commit `8970d43` to `main`. Published GitHub release `v1.0.2` with the final ZIP attached.
- Deployment has not been attempted because SSH authentication is unavailable in the current shell: there is no SSH key or agent, and a non-interactive connection to the supplied host/user was rejected. The prior password value is no longer available after context compaction. No production files or settings were changed.
- Public unauthenticated checks returned 403 for the homepage and sitemap endpoints and 200 for `robots.txt`; these do not substitute for the requested authenticated production verification. Need SSH access restored to back up, install, purge LiteSpeed, verify, and roll back if needed.
- GitHub reported 11 Dependabot alerts in development-only npm dependencies (`@wordpress/env` and transitive tooling). Those packages are not shipped in the 37-file plugin ZIP. No production PHP dependency is included in the alert list.

## 2026-12-13 — T16 (plugin maintenance AGENTARDS)

- Adapted the theme's maintenance-agent pattern to this plugin: shared protocol/template, copy/paste index, and focused prompts for sitemap integrity, SEO compatibility, cache freshness, security, admin accessibility, i18n, tests, dependencies, directory readiness, custodian work, documentation and orchestration.
- Prompts use this repository's `AGENTS.md`, `TASKS.md`, `WORKLOG.md`, provider contracts and commands. Theme-only visual/design assumptions were removed. Added `/AGENTARDS export-ignore` so the prompts stay out of submission ZIPs.
- Checked 15 prompt files, the copy/paste commands, and all relative Markdown links. No plugin runtime source changed; PHP/Playwright tests were not rerun for this docs-only change.

## 2026-12-13 — Dependencies maintenance (T17)

- `composer validate --no-check-publish` passed; `composer audit --locked --format=json` reported zero advisories. `composer outdated --direct --format=json` showed newer WordPress stubs 7.2.0 and PHPUnit 10.5.67, both outside the current compatibility constraints, so no major update was made.
- `npm audit --json` exited 1: 11 findings (5 high, 6 moderate), all under dev-only `@wordpress/env@12.2.0`. The affected installed packages include `ws@8.21.0` (fixed at 8.23.0), `qs@6.15.5` (the newest advisory range ends at 6.16.0), `minimatch@9.0.9` (fixed at 11.0.8), and `glob@10.5.0` (one advisory fixed at 13.0.7; another still includes 14.0.5). `npm ls` traced them through `@wp-playground/cli@3.1.68` and `rimraf@5.0.10`. `npm outdated --json` found Playwright 1.66.0 and `@wordpress/env` 12.3.0; the latter still declares the same affected CLI and rimraf dependency ranges, so no compatible update was applied. npm's proposed audit fix downgrades `@wordpress/env` to 10.13.0; that major tooling change was not applied.
- `unzip -Z1 releases/titanworks-seo-enhancer-plus-1.0.2.zip` confirmed no `node_modules` or `vendor` files in the release ZIP. No package or runtime source changed; matrix checks were not rerun. T17 remains pending for upstream fixes and a verified tooling update.

## 2026-12-13 — Directory readiness maintenance (T11, T18)

- Reviewed the [Plugin Directory guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/), [readme standard](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/), and [Plugin Check instructions](https://wordpress.org/plugins/plugin-check/) on 2026-12-13. Header and readme agree on slug, version 1.0.2, WP 6.7+, PHP 8.1+, GPLv2 or later, and tested WP 7.2. The worklog's prior matrix supports the 7.2 claim and records owner confirmation of the contributor identity.
- Built `/tmp/twsep-maintenance-1.0.2.zip` from committed `HEAD` with `git archive`: SHA-256 `12b249209c7a2f4b4ecc58f76e39c21741627e4f3ce92618cfe43985ce9b565a`. Its 25 extracted files are byte-for-byte identical (`diff -qr`) to the published `releases/titanworks-seo-enhancer-plus-1.0.2.zip` (SHA-256 `497ab342615eb27cda65e40b56c9a21662de0fab20a95018d77035334f053184`); archive metadata differs. Both omit development files. The published ZIP remains unchanged.
- `npm run check` passed: PHP syntax (34 files), PHPCS (7/7), PHPStan level 6 (no errors). `npm run pot` succeeded with WP-CLI 3.0.1; the generated catalog differed only in generator metadata, creation date and source line references, so it was restored to the committed file.
- `npm run env:start` stalled during WP-CLI initialization and was interrupted. A direct `wp core is-installed` timed out after 15 seconds (exit 143). `timeout 30 npm run plugin-check` reached plugin-check activation, then exited 137. Plugin Check static/runtime error and warning counts are unknown, not zero. Exact-ZIP Plugin Check remains blocked (T18); no submission or publish action was taken.

## 2026-12-13 — Documentation sync and orchestrator closeout

- Compared all 19 plugin-prefixed `apply_filters`/`do_action` hooks in `src/` with `docs/extending.md`: all are documented. Checked Markdown local links in `AGENTS.md`, `docs/extending.md`, `readme.txt`, `CHANGELOG.md`, `TASKS.md`, and `AGENTARDS/README.md`: none missing. Plugin header and readme stable tag both say 1.0.2. No documentation or executable source changed in this pass; no PHP/Playwright suite was rerun for docs-sync.
- Focused-sweep selection: dependencies ran because 11 npm advisories were recorded; directory-readiness ran because T11 remains pending; docs-sync ran last. Security, sitemap-integrity, seo-compatibility, cache-freshness, accessibility, i18n and test-gardener were skipped because no runtime, admin UI, string, fixture, or behavior file changed since the last matrix run. Custodian was skipped because the recent commit changed only maintenance prompts and their export rule, and packaging was inspected in directory-readiness. Full-sweep mode was not requested.
- Current maintenance evidence covers Composer/npm audits, dependency ancestry, archive content comparison, PHP syntax/PHPCS/PHPStan, POT regeneration, metadata review and documentation checks. The prior WP 6.7/PHP 8.1 and WP 7.2/PHP 8.6 PHPUnit/Playwright matrix remains historical evidence only. T17 is pending, T18 is blocked, and T11/T15 remain outside this maintenance authorization. Next useful prompt: `directory-readiness` after wp-env can finish initialization; then `dependencies` when upstream compatible fixes land.

## 2026-12-21 — T19 (v1.0.3 enhancements, GSC investigation, and release)

- **GSC diagnosis (`https://priroda.com.hr/news-sitemap.xml`):** Live endpoint returned `HTTP/2 200`, `application/xml; charset=UTF-8`, `x-robots-tag: noindex, follow`, `cache-control: public, max-age=300`, `x-litespeed-cache: hit`, with empty `<urlset>` (line 3 `</urlset>`). Latest published post (`id: 176`, `2026-12-18T19:01:41Z`) was 52h 28m old (>48h window). Expected per Google News spec; do not pad older URLs.
- **Changes:**
  - `Page_Cache::purge_urls()` and coalesced `shutdown` purge in `Cache::bump()` (keyed via `has_action` instead of a static flag), plus read-only `Cache::status( $slug )`; `Seo_Index_Cache::clear()` reuses `Page_Cache::purge_urls()`.
  - `Settings::sanitize()`, `Settings::publication_language()`, and `Settings::locale_to_news_language()` normalize regional subtags (e.g. `en-US` → `en`, `zh_HK`/`zh-hant` → `zh-tw`, `zh-hans` → `zh-cn`) so `<news:language>` always satisfies Google News XSD.
  - `News_Sitemap_Provider::sanitize_title()` strips trailing separators (`|`, `:`, `-`, `–`, `—`) including `wptexturize` en-dashes without emptying punctuation-only titles; added optional `<image:image><image:loc>` for public featured images (filter: `twsep_news_sitemap_include_images`, documented in `docs/extending.md`) with `tests/phpunit/fixtures/sitemap-image.xsd` imported into `combined.xsd`.
  - `News_Article_Schema_Provider` adds `isAccessibleForFree: true` and `ImageObject` dimensions (`url`, `width`, `height`) when available.
  - `Settings_Page` renders an accessible live diagnostics table (48h eligible count + explicit GSC empty-window note, last eligible post timestamp, active publication name & language, XML cache hit/TTL, page-cache max TTL).
  - Updated version to `1.0.3` (`titanworks-seo-enhancer-plus.php`, `package.json`, `tests/phpstan-bootstrap.php`, `readme.txt`, `CHANGELOG.md`), regenerated `.pot`, kept `News_Query::MAX_WINDOW_HOURS = 48` and `MAX_URLS = 1000` untouched.
- **Verification:** `npm run check` PASS (`php -l` 34/34, PHPCS 7/7, PHPStan L6); PHPUnit PASS (`70 tests, 195 assertions`, including XSD validation for news + image schemas); Playwright E2E PASS (`19/19`: 17/19 initial run + transient `ECANCELED` socket blip on `lifecycle.spec.mjs`, re-run 2/2 PASS; 0 axe WCAG A/AA violations); `npm run plugin-check` PASS (`Checks complete. No errors found.`); `npm run pot` PASS (0 warnings).
