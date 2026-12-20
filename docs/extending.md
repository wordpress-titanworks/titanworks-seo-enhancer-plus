# Extending TitanWorks SEO Enhancer Plus

Every dataset is a provider registered with `Provider_Registry`. The plugin's routing (`Sitemaps\Router`), caching (`Sitemaps\Cache`), index/robots advertising (`Sitemaps\Index_Integration`) and JSON-LD output (`Schema\Schema_Output`) work only through the registry, so adding a dataset never touches core code.

Providers are collected lazily on `init` (priority 10). Register yours from `plugins_loaded` or earlier `init` priorities.

## Contracts (`src/Contracts/`)

| Interface | Purpose | Served by |
|---|---|---|
| `Dataset_Provider` | `id()`, `label()`, `is_available()`, `is_enabled()` | — |
| `Sitemap_Provider` | `slug()`, `namespaces()`, `get_entries()` | `/{slug}-sitemap.xml` |
| `Schema_Provider` | `applies()`, `get_graph_pieces()`, `filter_rank_math()`, `filter_yoast_article_type()` | `wp_head`, `rank_math/json_ld` or `wpseo_schema_article_type` |

## Example: WooCommerce product sitemap (gated)

```php
use TitanWorks\SeoEnhancerPlus\Contracts\Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry;

add_action( 'twsep_register_providers', function ( Provider_Registry $registry ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	$registry->register( new class() implements Sitemap_Provider {
		public function id(): string { return 'products-sitemap'; }
		public function label(): string { return 'Product sitemap'; }
		public function is_available(): bool { return class_exists( 'WooCommerce' ); }
		public function is_enabled(): bool { return true; }
		public function slug(): string { return 'products'; } // /products-sitemap.xml
		public function namespaces(): array { return array( 'image' => 'http://www.google.com/schemas/sitemap-image/1.1' ); }
		public function get_entries(): array {
			$entries = array();
			foreach ( wc_get_products( array( 'limit' => 1000, 'status' => 'publish' ) ) as $product ) {
				$entries[] = array(
					'loc'      => $product->get_permalink(),
					'children' => array(
						array( 'name' => 'lastmod', 'value' => $product->get_date_modified()?->date( DATE_W3C ) ?? '' ),
					),
				);
			}
			return $entries;
		}
	} );
} );
```

After registering a new sitemap slug, visit **Settings → Permalinks** and save once to flush rewrite rules.

## Example: LocalBusiness JSON-LD

Implement `Schema_Provider`: return `is_front_page()` from `applies()`, return a `LocalBusiness` entity from `get_graph_pieces()`, append it inside `filter_rank_math()` (e.g. `$data['localBusiness'] = ...`), and return `$type` unchanged from `filter_yoast_article_type()`.

## Hooks reference

| Hook | Type | Description |
|---|---|---|
| `twsep_register_providers` | action | Receives the `Provider_Registry`. |
| `twsep_dataset_providers` | filter | Array of providers keyed by id. |
| `twsep_news_sitemap_slug` | filter | Default `news`. |
| `twsep_news_window_hours` | filter | Default 48, clamped to 1–48. |
| `twsep_news_max_urls` | filter | Default 1000, clamped to 1–1000. |
| `twsep_news_sitemap_query_args` | filter | `WP_Query` args. |
| `twsep_news_sitemap_exclude_post` | filter | `(bool $excluded, WP_Post $post)`. |
| `twsep_news_sitemap_include_images` | filter | Emit `<image:image><image:loc>` for public featured images (default true). |
| `twsep_news_sitemap_entry` | filter | Entry tree for one URL. |
| `twsep_is_post_noindex` | filter | `(bool $noindex, int $post_id)`. |
| `twsep_sitemap_cache_ttl` | filter | Seconds, default and maximum 300; non-positive values disable storage. |
| `twsep_page_cache_ttl` | filter | Page/proxy cache lifetime of sitemap responses in seconds, default 300, clamped to 0–300 (0 = no-cache). |
| `twsep_seo_index_cache_cleared` | action | Fires after Rank Math/Yoast sitemap caches are cleared and LiteSpeed purge is requested. |
| `twsep_robots_txt_sitemaps` | filter | Add `Sitemap:` lines (default true). |
| `twsep_sitemap_index_entries` | filter | Add entries to Rank Math/Yoast index (default true). |
| `twsep_schema_output_mode` | filter | `rank_math`, `yoast`, `standalone`, `none`. |
| `twsep_news_article_schema` | filter | Standalone NewsArticle entity. |
| `twsep_rank_math_active`, `twsep_yoast_active`, `twsep_other_seo_plugin` | filter | Override detection. |
