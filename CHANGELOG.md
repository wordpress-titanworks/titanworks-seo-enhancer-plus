# Changelog

All notable changes to this project are documented here. The WordPress.org changelog lives in `readme.txt`.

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
