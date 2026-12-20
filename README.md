# TitanWorks SEO Enhancer Plus

A lightweight, modular WordPress plugin that adds a **Google News XML sitemap** (`/news-sitemap.xml`), optional **`NewsArticle` JSON-LD** structured data, short-lived page-cache controls, and live admin diagnostics—with zero tracking, zero external requests, and zero duplicate schema graphs.

> **Latest Release (`v1.0.3`):** Coalesced LiteSpeed URL purges on content changes, strict Google News `news:language` XSD normalization, optional `<image:image>` tags for public featured images, `NewsArticle` `isAccessibleForFree` + `ImageObject` dimensions, live admin diagnostics (including empty-window Google Search Console guidance), **0 errors** in WordPress Plugin Check, **70 PHPUnit tests** (195 assertions), and **19 Playwright E2E tests** (0 axe WCAG A/AA violations).

## What It Does

### Google News XML Sitemap
- Served at `/news-sitemap.xml` (with `/?twsep_sitemap=news` fallback for plain permalinks).
- Strictly follows Google News requirements: **48-hour window** (`News_Query::MAX_WINDOW_HOURS = 48`) and **1,000-URL cap** (`News_Query::MAX_URLS = 1000`).
- Emits `<news:publication>` (`name`, normalized ISO 639 `language` with `zh-cn`/`zh-tw` exceptions), `<news:publication_date>` (UTC W3C), sanitized `<news:title>` (HTML decoded, tags stripped, whitespace collapsed, excessive trailing separators trimmed), and optional `<image:image><image:loc>` for public featured images (`twsep_news_sitemap_include_images`).
- Respects WordPress `blog_public`, Rank Math / Yoast SEO post-type & global noindex defaults (with per-post `index` taking precedence), password-protected and non-public posts, category include/exclude rules, and the per-post **Google News** exclusion checkbox (`_twsep_news_exclude`, REST-enabled).
- Sends `application/xml; charset=UTF-8` and `X-Robots-Tag: noindex, follow`, advertises itself in `robots.txt`, and registers in Rank Math and Yoast SEO sitemap indexes without ever overriding `/sitemap_index.xml` or `/wp-sitemap.xml`.

### `NewsArticle` JSON-LD Structured Data
- **Rank Math active:** upgrades `Article` / `BlogPosting` entities to `NewsArticle` in place via `rank_math/json_ld`.
- **Yoast SEO active:** sets `NewsArticle` via `wpseo_schema_article_type`.
- **No SEO plugin:** prints a standalone `NewsArticle` JSON-LD graph on single articles (`isAccessibleForFree: true`, `ImageObject` dimensions when available, `author` as `Person` or fallback `Organization`, `publisher` with `logo`).
- **Other SEO plugin active:** pauses output automatically so a duplicate graph is never printed.

### Cache Freshness & Invalidation
- Versioned transient cache capped at **300 seconds**, invalidated immediately on publish, update, unpublish, delete, exclusion/robots meta change, term assignment, or relevant option change.
- Page-cache safety (`Page_Cache`): `Cache-Control: public, max-age=300, s-maxage=300`, `X-LiteSpeed-Cache-Control: public,max-age=300`, LiteSpeed TTL/nocache hooks, WP Rocket URI rejection, and `DONOTCACHEPAGE` for WP Super Cache.
- Coalesced `shutdown` calls to `litespeed_purge_url` whenever sitemaps are invalidated so newly published articles appear immediately without redundant purges.
- Clears Rank Math and Yoast sitemap-index caches (`Seo_Index_Cache::clear()`) on activation, deactivation, plugin update, and sitemap-affecting settings changes.

### Admin Diagnostics
- **Settings → SEO Enhancer Plus** displays a live diagnostics table: eligible posts in the last 48 hours, last eligible post timestamp, active publication name and language, XML cache hit/TTL remaining, and page-cache max TTL.
- When 0 posts were published in the last 48 hours, explains clearly that Google Search Console may temporarily report *"Missing XML tag: url (parent tag: urlset)"* until the next article is published (expected per Google News spec—do not pad older URLs).

### Modular Provider Registry
- Core routing, caching, index/robots integration, and schema output operate exclusively through `Dataset_Provider`, `Sitemap_Provider`, and `Schema_Provider` contracts registered via `twsep_register_providers` / `twsep_dataset_providers`.
- See [docs/extending.md](docs/extending.md) for full hook reference and extension examples.

## Requirements & Compatibility

| Requirement | Supported Version |
| --- | --- |
| **WordPress** | 6.7 minimum (tested up to 7.2) |
| **PHP** | 8.1 minimum (tested through 8.6) |
| **SEO Plugins** | Standalone, Rank Math, Yoast SEO |
| **Page Caches** | LiteSpeed Cache, WP Rocket, WP Super Cache, standard HTTP/CDN caches |
| **Plugin Check** | 0 errors |
| **Accessibility** | 0 axe-core WCAG 2.1 A/AA violations on settings screen |
| **License** | GPL-2.0-or-later |

## Quick Installation

1. Download the latest ZIP from [`releases/`](releases/) or the [GitHub Releases](../../releases) page.
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin**, upload `titanworks-seo-enhancer-plus-1.0.3.zip`, and click **Activate**.
3. Open **Settings → SEO Enhancer Plus** to confirm the publication name, language, post types, and optional `NewsArticle` JSON-LD toggle.
4. Submit `/news-sitemap.xml` in Google Search Console.

## Releases

All distributable release ZIPs are tracked in [`releases/`](releases/) (built from git `HEAD` with `npm run package`, honoring `.gitattributes` `export-ignore`):

| Version | Date | Archive | Highlights |
| --- | --- | --- | --- |
| **1.0.3** (latest) | 2026-12-21 | [`releases/titanworks-seo-enhancer-plus-1.0.3.zip`](releases/titanworks-seo-enhancer-plus-1.0.3.zip) | Coalesced LiteSpeed URL purges on content changes, `news:language` XSD normalization, trailing separator trim, `<image:image>` extension, `NewsArticle` `isAccessibleForFree` + `ImageObject`, live admin diagnostics. |
| **1.0.2** | 2026-12-13 | [`releases/titanworks-seo-enhancer-plus-1.0.2.zip`](releases/titanworks-seo-enhancer-plus-1.0.2.zip) | 300 s cache TTL cap, page-cache headers/exclusions, Rank Math/Yoast sitemap-index cache clearing, global/post-type noindex handling. |
| **1.0.1** | 2026-12-10 | [`releases/titanworks-seo-enhancer-plus-1.0.1.zip`](releases/titanworks-seo-enhancer-plus-1.0.1.zip) | Immediate 200 after activation with Rank Math, authorless `Organization` fallback, editorial exclusions on schema, editor meta box. |
| **1.0.0** | 2026-12-10 | [`releases/titanworks-seo-enhancer-plus-1.0.0.zip`](releases/titanworks-seo-enhancer-plus-1.0.0.zip) | Initial release: news sitemap, `NewsArticle` JSON-LD, provider registry, settings screen, multisite uninstall. |

See [CHANGELOG.md](CHANGELOG.md) for full details.

## Privacy

This plugin does not track users, set cookies, run telemetry, or send data to any external service.

## Development & Testing

```bash
composer install && npm install
npm run check          # php -l, PHPCS (WordPress + PHPCompatibilityWP), PHPStan L6
npm run env:start      # wp-env: dev :8898, tests :8899 (admin / password)
npm run test:php       # PHPUnit in tests-cli (includes XSD validation)
npm run test:e2e       # Playwright + axe-core WCAG A/AA checks against :8898
npm run plugin-check   # WordPress Plugin Check (static + runtime)
npm run pot            # regenerate languages/titanworks-seo-enhancer-plus.pot
npm run package        # build releases/<slug>-<version>.zip from HEAD
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
