# Changelog

All notable changes to this project are documented here. The WordPress.org changelog lives in `readme.txt`.

## 1.0.3 — 2026-12-21

### Added
- Live diagnostics table on **Settings → SEO Enhancer Plus** showing eligible 48-hour post count (with an explicit empty-window note), last eligible post timestamp, active publication name and language, XML transient cache hit/TTL status, and page-cache max TTL.
- Optional `<image:image><image:loc>` tags for public featured images in the news sitemap (`xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"`), filterable via `twsep_news_sitemap_include_images`.
- `Cache::status( string $slug )` and `Page_Cache::purge_urls( array $slugs )` helpers.
- `NewsArticle` JSON-LD `isAccessibleForFree: true` and `ImageObject` metadata (`url`, `width`, `height`) when featured image dimensions are available.

### Fixed
- `Cache::bump()` now queues a single coalesced `shutdown` call to `Page_Cache::purge_urls()`, firing `litespeed_purge_url` when posts are published, updated, unpublished, deleted, or excluded so newly published articles appear immediately.
- `Settings::sanitize()`, `Settings::publication_language()`, and `Settings::locale_to_news_language()` now normalize regional subtags (e.g. `en-US` → `en`, `zh_HK`/`zh-hant` → `zh-tw`, `zh-hans` → `zh-cn`) so `<news:language>` always satisfies Google News XSD validation.
- `<news:title>` now strips excessive trailing separators (`|`, `:`, `-`, `–`, `—`) without altering internal punctuation or emptying punctuation-only titles.

## 1.0.2 — 2026-12-13

### Fixed
- Rendered XML transients now default to and are capped at 300 seconds; TTL filters cannot extend the freshness limit.
- Page caches kept `/news-sitemap.xml` for days (LiteSpeed sent `max-age=604800`). New `Page_Cache` caps the lifetime at 300 s: `Cache-Control` with `s-maxage`, `X-LiteSpeed-Cache-Control`, the `litespeed_control_set_ttl` / `litespeed_control_set_nocache` actions, a WP Rocket `rocket_cache_reject_uri` exclusion, and `DONOTCACHEPAGE` for WP Super Cache. Filter: `twsep_page_cache_ttl`.
- Rank Math's cached `sitemap_index.xml` did not list the news sitemap after activation. New `Seo_Index_Cache::clear()` invalidates the Rank Math and Yoast sitemap caches and purges the index URLs in LiteSpeed on activation, deactivation, version update and sitemap-affecting setting changes. Action: `twsep_seo_index_cache_cleared`.
- Rank Math / Yoast post type and global noindex, and `blog_public = 0`, were ignored. Per-post index/noindex still takes precedence. The sitemap cache is bumped when those options change.
- Re-activation in the same request after deactivation no longer leaves the rewrite rules suppressed.

## 1.0.1 — 2026-12-10

### Fixed
- `/news-sitemap.xml` returned 404 after activation with Rank Math active: `Router::prepend_rules()` is now hooked during activation, and a version change triggers one rewrite flush on `admin_init` (updates skip the activation hook).
- Authorless posts use the publisher Organization as `author` instead of an empty Person name.
- `NewsArticle` output follows `_twsep_news_exclude` and the category filters.
- `/releases` is excluded from `git archive`.

### Added
- "Google News" editor meta box for `_twsep_news_exclude`.

## 1.0.0 — 2026-12-10

### Added
- News sitemap at `/news-sitemap.xml` (`?twsep_sitemap=news` fallback): 48-hour window, 1,000-URL cap, post type and category filters, noindex/password/non-public exclusion, per-post exclusion meta, `X-Robots-Tag: noindex, follow`, versioned transient cache invalidated on publish/update/unpublish/delete/meta/settings changes.
- Listing in robots.txt and in Rank Math / Yoast SEO sitemap indexes; rules prepended so generic `*-sitemap.xml` rules cannot shadow ours.
- Optional NewsArticle JSON-LD: upgrades Rank Math's Article/BlogPosting entity via `rank_math/json_ld`, sets Yoast's `wpseo_schema_article_type`, prints a standalone graph only when no SEO plugin is active, pauses when another SEO plugin is active.
- Provider registry (`Dataset_Provider`, `Sitemap_Provider`, `Schema_Provider`) with `twsep_register_providers` / `twsep_dataset_providers` hooks.
- Settings screen (Settings API, sanitized option, capability checks), multisite-aware `uninstall.php`.
