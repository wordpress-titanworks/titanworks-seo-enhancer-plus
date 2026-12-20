# Tasks (`TASKS.md`)

Status values: `pending` | `in_progress` | `blocked` | `done`

| ID | Deps | Status | Area | Task & Observable Acceptance Criteria |
| --- | --- | --- | --- | --- |
| **T01** | — | `done` | Tooling | Git repo, `composer.json` (PHPCS WordPress + PHPCompatibilityWP, PHPStan L6 + `phpstan-wordpress`, PHPUnit 9 + polyfills), `package.json` scripts, `.wp-env.json` (PHP 8.6, latest WP, Plugin Check + Rank Math/Yoast/LiteSpeed mapped to canonical slugs), `.gitattributes` export-ignore. |
| **T02** | T01 | `done` | Core | Bootstrap, PSR-4-style autoloader, `Lifecycle` (flush only on activation/deactivation/flagged settings change), `Plugin` service container, `Provider_Registry` + `Dataset_Provider` / `Sitemap_Provider` / `Schema_Provider` contracts. |
| **T03** | T02 | `done` | News sitemap | `/news-sitemap.xml` (+ `?twsep_sitemap=news` fallback): 48 h window, ≤1,000 URLs, post type/category filters, excludes password/non-public/noindex (Rank Math, Yoast, per-post meta, filter). Correct headers, versioned transient cache invalidated on post/meta/term/settings changes. |
| **T04** | T02 | `done` | Schema | `NewsArticle` JSON-LD: upgrades Rank Math `Article` via `rank_math/json_ld`, Yoast via `wpseo_schema_article_type`, standalone graph when no SEO plugin, silent when another SEO plugin is active. |
| **T05** | T03 | `done` | Integration | robots.txt `Sitemap:` line, Rank Math / Yoast sitemap-index entry; never touches `/sitemap_index.xml` or `/wp-sitemap.xml`. |
| **T06** | T02 | `done` | Admin | Settings API page (`Settings → SEO Enhancer Plus`), `sanitize_callback`, `manage_options`, accessible fields; `uninstall.php` (multisite-aware). |
| **T07** | T02 | `done` | Extensibility | `docs/extending.md` with WooCommerce (gated on `class_exists( 'WooCommerce' )`) and LocalBusiness provider examples; no stub code shipped. |
| **T08** | T03–T06 | `done` | QA | `php -l`, PHPCS, PHPStan, Plugin Check, PHPUnit (34 tests), Playwright + axe (9 tests), empty `debug.log`, live Rank Math check. |
| **T09** | T08 | `done` | Release | `readme.txt`, `.pot`, `CHANGELOG.md`, release ZIP via `npm run package`. |
| **T10** | T09 | `done` | Compatibility | Live Yoast SEO 29.0 verification: sitemap index lists the news sitemap, post-type noindex is honored, and explicit per-post index takes precedence. |
| **T11** | T09 | `pending` | Future | WordPress.org SVN submission (assets/banners/icons, plugin review). |
| **T12** | T09 | `done` | Review fixes (1.0.1) | Sitemap 200 right after activation with Rank Math; one-time flush on update; valid `author`; editor exclusion box; schema follows news exclusions; `/releases export-ignore`. |
| **T13** | T12 | `done` | Release fixes (1.0.2) | Short page-cache lifetime and cache-plugin exclusions; Rank Math/Yoast sitemap-index cache invalidation; global/post-type noindex handling; SEO rewrite collision; provider-driven purge coverage; regression tests and docs. |
| **T14** | T13 | `done` | Compatibility matrix | PHP 8.6.0 + WP 7.2: 63 PHPUnit tests, 19 Playwright tests, Plugin Check, and POT passed with current Rank Math, Yoast, and LiteSpeed coverage. PHP 8.1.34 + WP 6.7.2: 63 PHPUnit tests, 19 Playwright tests, and Plugin Check on the final ZIP passed with Rank Math and LiteSpeed; Yoast 25.9 was used because current Yoast requires WP 7.0+. |
| **T15** | T14 | `blocked` | Release/deploy | Source and ZIP are committed/pushed and GitHub release v1.0.2 is published. Production install/backup/purge/verification await restored SSH authentication; current environment has no SSH key or agent and password auth is unavailable. |
| **T16** | — | `done` | Maintenance prompts | Curated plugin-specific AGENTARDS prompts and shared protocol; checked copy/paste entry points and release export exclusion. |
| **T17** | — | `pending` | Dev dependencies | Resolve or reassess 11 npm audit findings (5 high, 6 moderate) in `@wordpress/env` and transitive local tooling when compatible upstream fixes exist; verify the tooling and WP/PHP matrix after an update. These packages are absent from the shipped ZIP. |
| **T18** | T11 | `done` | Directory gate | Re-ran official Plugin Check static and runtime in wp-env for v1.0.3: "Checks complete. No errors found." |
| **T19** | T13 | `done` | Release 1.0.3 | Coalesced LiteSpeed URL purges on `Cache::bump()`, `Cache::status()`, `news:language` XSD normalization + trailing-separator `<news:title>` trim, `<image:image>` extension with `combined.xsd` validation, `NewsArticle` `isAccessibleForFree` + `ImageObject`, live admin diagnostics card explaining empty-window GSC message, docs/POT/readme/changelog, and packaged `releases/titanworks-seo-enhancer-plus-1.0.3.zip`. |
