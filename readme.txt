=== TitanWorks SEO Enhancer Plus ===
Contributors: titanworks
Tags: news sitemap, google news, structured data, schema, newsarticle
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

News XML sitemap and NewsArticle structured data for publishers. Works standalone or alongside Rank Math and Yoast SEO.

== Description ==

TitanWorks SEO Enhancer Plus adds a news sitemap that follows the Google News sitemap format, plus optional NewsArticle JSON-LD for your articles. It is built on a small, modular dataset registry, so developers can add more datasets through hooks.

= News sitemap =

* Served at `/news-sitemap.xml` (or `/?twsep_sitemap=news` with plain permalinks).
* Lists only articles published in the last 48 hours, up to 1,000 URLs, as the Google News specification requires.
* Includes `<news:publication>` (name and language), `<news:publication_date>` (W3C date-time) and `<news:title>` for every URL.
* Lets you choose the post types and include or exclude categories.
* Always excludes password-protected, non-public and noindex posts (Rank Math and Yoast SEO noindex settings are respected). Editors can also exclude a single post.
* Sends `application/xml; charset=UTF-8` and `X-Robots-Tag: noindex, follow` headers.
* Cached output is invalidated as soon as articles are published, updated, unpublished or deleted.
* Listed automatically in `robots.txt` and, when Rank Math or Yoast SEO is active, in their sitemap index. It never replaces or overrides `/sitemap_index.xml`.

= NewsArticle structured data =

* With **Rank Math** active, its Article or BlogPosting entity is upgraded to NewsArticle inside Rank Math's own graph.
* With **Yoast SEO** active, its article type is set to NewsArticle.
* With no SEO plugin, a standalone NewsArticle JSON-LD block is printed on single articles.
* A second, duplicate graph is never printed.

= Privacy =

This plugin does not track users, set cookies, or send any data to external services.

= For developers =

Every dataset implements the `Dataset_Provider` interface (or its `Sitemap_Provider` and `Schema_Provider` variants) and is registered through the `twsep_register_providers` action. The plugin's own routing, caching and output code serves any provider you register. See `docs/extending.md` in the source repository for examples, including a WooCommerce-gated provider.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin.
3. Go to **Settings → SEO Enhancer Plus**, check the publication name and language, then save.
4. Submit the news sitemap URL shown on the settings screen in Google Search Console.

== Frequently Asked Questions ==

= Do I need Rank Math or Yoast SEO? =

No. The plugin works on its own. If either one is active, it integrates with that plugin instead of printing duplicate structured data.

= Why is my news sitemap empty? =

Google News sitemaps only list articles published in the last 48 hours. If you have not published anything recently, the sitemap is valid but empty.

= Does the plugin ping search engines? =

No. Google retired its sitemap ping endpoint in 2023. Submit the sitemap once in Google Search Console. It is also listed in robots.txt, so crawlers can find it.

= The sitemap URL returns a 404 =

Go to **Settings → Permalinks** and click **Save Changes** to refresh rewrite rules. The `?twsep_sitemap=news` URL always works.

= How do I exclude a single post? =

Tick "Exclude from news sitemap and NewsArticle markup" in the Google News box in the editor sidebar. You can also set the `_twsep_news_exclude` post meta (available in the REST API), mark the post noindex in your SEO plugin, or use the `twsep_news_sitemap_exclude_post` filter (sitemap only).

= Do exclusions affect the NewsArticle markup too? =

Yes. The editor checkbox, noindex and the category include/exclude settings apply to both. The 48-hour window only applies to the sitemap, and the `twsep_news_sitemap_*` filters do not change the markup. With Rank Math or Yoast SEO, an excluded post keeps their own Article markup.

== Changelog ==

= 1.0.2 =
* Cap the internal rendered XML cache at five minutes, including filtered lifetimes.
* Fix: the news sitemap is cached for at most 5 minutes by page caches (LiteSpeed Cache, WP Rocket and standard HTTP caches), so it no longer goes stale.
* Fix: Rank Math and Yoast SEO sitemap index caches are cleared on activation, deactivation, update and relevant setting changes, so the news sitemap shows up in sitemap_index.xml right away.
* Fix: posts hidden from search by a Rank Math or Yoast SEO post type or site-wide noindex setting, or by "Discourage search engines", are left out of the news sitemap. A per-post "index" setting still wins.

= 1.0.1 =
* Fix: the news sitemap returned 404 right after activation when Rank Math was active.
* Fix: posts without a named author no longer output an empty author name.
* Fix: posts excluded from news (checkbox or category filters) no longer get NewsArticle markup.
* New: "Google News" editor box to exclude a single post.

= 1.0.0 =
* Initial release: news sitemap, NewsArticle JSON-LD with Rank Math and Yoast SEO integration, and a modular dataset provider registry.

== Upgrade Notice ==

= 1.0.2 =
Fixes stale news sitemaps under page caching, refreshes the Rank Math/Yoast sitemap index, and respects SEO plugin noindex settings.

= 1.0.1 =
Fixes a 404 on the news sitemap after activation with Rank Math.

= 1.0.0 =
Initial release.
