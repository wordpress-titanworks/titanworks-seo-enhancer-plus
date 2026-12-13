<?php
/**
 * 1.0.2 regressions: page-cache lifetime, third-party index cache, site/post-type noindex.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Compat\Seo_Index_Cache;
use TitanWorks\SeoEnhancerPlus\Lifecycle;
use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Cache;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Page_Cache;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Router;
use TitanWorks\SeoEnhancerPlus\Contracts\Sitemap_Provider;

/**
 * Release 1.0.2 fixes.
 */
final class Release102Test extends Test_Case {

	/**
	 * Reset globals touched by these tests.
	 */
	public function tear_down(): void {
		remove_all_filters( 'twsep_rank_math_active' );
		remove_all_filters( 'twsep_yoast_active' );
		remove_all_filters( 'twsep_page_cache_ttl' );
		remove_all_actions( 'litespeed_control_set_ttl' );
		remove_all_actions( 'litespeed_control_set_nocache' );
		remove_all_actions( 'litespeed_purge_url' );
		remove_all_actions( 'twsep_seo_index_cache_cleared' );
		delete_option( 'rank-math-options-titles' );
		delete_option( 'wpseo_titles' );
		update_option( 'blog_public', '1' );
		parent::tear_down();
	}

	public function test_page_cache_headers_are_short_lived(): void {
		$headers = Page_Cache::headers();
		$this->assertSame( 'public, max-age=300, s-maxage=300', $headers['Cache-Control'] );
		$this->assertSame( 'public,max-age=300', $headers['X-LiteSpeed-Cache-Control'] );
		$this->assertArrayHasKey( 'Expires', $headers );
	}

	public function test_page_cache_ttl_filter_is_clamped(): void {
		add_filter( 'twsep_page_cache_ttl', static fn () => 604800 );
		$this->assertSame( 300, Page_Cache::ttl() );
		add_filter( 'twsep_page_cache_ttl', static fn () => 60, 11 );
		$this->assertSame( 60, Page_Cache::ttl() );
	}

	public function test_litespeed_ttl_action_is_fired(): void {
		$seen = null;
		add_action(
			'litespeed_control_set_ttl',
			static function ( $ttl ) use ( &$seen ) {
				$seen = $ttl;
			}
		);
		Page_Cache::apply();
		$this->assertSame( 300, $seen );
	}

	public function test_page_cache_apply_without_litespeed_is_silent(): void {
		Page_Cache::apply();
		Page_Cache::apply_nocache();
		$this->assertFalse( has_action( 'litespeed_control_set_ttl' ) );
	}

	public function test_wp_rocket_reject_uri_contains_sitemap(): void {
		$uris = apply_filters( 'rocket_cache_reject_uri', array() );
		$this->assertContains( '/news-sitemap\.xml', $uris );
	}

	public function test_wp_super_cache_skips_known_sitemap_requests(): void {
		set_query_var( Router::QUERY_VAR, 'news' );
		$cache = new Page_Cache( \TitanWorks\SeoEnhancerPlus\Plugin::instance()->registry() );
		$cache->prevent_sitemap_cache();

		$this->assertTrue( defined( 'DONOTCACHEPAGE' ) );
	}

	public function test_sitemap_request_overrides_generic_seo_rewrite_vars(): void {
		$router      = new Router( \TitanWorks\SeoEnhancerPlus\Plugin::instance()->registry() );
		$wp          = new \WP();
		$wp->request = 'news-sitemap.xml';
		$query_vars  = $router->map_sitemap_request(
			array(
				'sitemap'   => 'news',
				'sitemap_n' => '',
			),
			$wp
		);

		$this->assertSame( array( 'twsep_sitemap' => 'news' ), $query_vars );
	}

	public function test_index_cache_clear_calls_rank_math_and_yoast(): void {
		if ( ! class_exists( '\RankMath\Sitemap\Cache' ) ) {
			require_once __DIR__ . '/fixtures/class-rank-math-sitemap-cache-stub.php';
		}
		if ( ! class_exists( 'WPSEO_Sitemaps_Cache' ) ) {
			require_once __DIR__ . '/fixtures/class-wpseo-sitemaps-cache-stub.php';
		}
		\RankMath\Sitemap\Cache::$calls = 0;
		\WPSEO_Sitemaps_Cache::$calls   = 0;
		Seo_Index_Cache::clear();
		$this->assertSame( 1, \RankMath\Sitemap\Cache::$calls );
		$this->assertSame( 1, \WPSEO_Sitemaps_Cache::$calls );
	}

	public function test_providers_are_collected_on_init_not_plugins_loaded(): void {
		$collected = false;
		$listener  = static function () use ( &$collected ) {
			$collected = true;
		};
		add_action( 'twsep_register_providers', $listener );
		Plugin::reset();
		$plugin = Plugin::instance();
		$plugin->register_hooks();

		$this->assertFalse( $collected );
		$plugin->on_init();
		$this->assertTrue( $collected );

		remove_action( 'twsep_register_providers', $listener );
		Plugin::reset();
	}

	public function test_index_cache_clear_purges_registered_sitemaps_even_when_disabled(): void {
		$registry = Plugin::instance()->registry();
		$registry->register(
			new class() implements Sitemap_Provider {
				public function id(): string {
					return 'custom-sitemap';
				}

				public function label(): string {
					return 'Custom';
				}

				public function is_available(): bool {
					return true;
				}

				public function is_enabled(): bool {
					return false;
				}

				public function slug(): string {
					return 'custom';
				}

				public function namespaces(): array {
					return array();
				}

				public function get_entries(): array {
					return array();
				}
			}
		);
		$purged = array();
		add_action(
			'litespeed_purge_url',
			static function ( $url ) use ( &$purged ) {
				$purged[] = $url;
			}
		);

		Seo_Index_Cache::clear();

		$this->assertContains( Router::url( 'custom' ), $purged );
	}

	public function test_sitemap_cache_bumps_when_seo_options_are_deleted(): void {
		$cache = new Cache();
		$cache->register_hooks();
		update_option( 'wpseo_titles', array( 'noindex-post' => true ) );
		$version = Cache::version();

		delete_option( 'wpseo_titles' );

		$this->assertSame( $version + 1, Cache::version() );
	}

	public function test_index_cache_cleared_on_lifecycle_and_settings(): void {
		$count = 0;
		add_action(
			'twsep_seo_index_cache_cleared',
			static function () use ( &$count ) {
				++$count;
			}
		);
		Lifecycle::deactivate();
		Lifecycle::activate();
		update_option( Lifecycle::VERSION_OPTION, '0.0.1' );
		Lifecycle::maybe_flush();
		update_option( Settings::OPTION, array_merge( Settings::defaults(), array( 'news_publication_name' => 'Changed' ) ) );
		$this->assertSame( 4, $count );
	}

	public function test_rank_math_post_type_noindex_excludes_posts(): void {
		add_filter( 'twsep_rank_math_active', '__return_true' );
		$id = $this->post_aged( 60 );
		update_option(
			'rank-math-options-titles',
			array(
				'pt_post_custom_robots' => 'on',
				'pt_post_robots'        => array( 'noindex' ),
			)
		);
		$this->assertNotContains( $id, $this->news_ids() );
	}

	public function test_rank_math_global_noindex_excludes_posts(): void {
		add_filter( 'twsep_rank_math_active', '__return_true' );
		$id = $this->post_aged( 60 );
		update_option( 'rank-math-options-titles', array( 'robots_global' => array( 'noindex' ) ) );
		$this->assertNotContains( $id, $this->news_ids() );
	}

	public function test_rank_math_per_post_index_wins(): void {
		add_filter( 'twsep_rank_math_active', '__return_true' );
		update_option( 'rank-math-options-titles', array( 'robots_global' => array( 'noindex' ) ) );
		$id = $this->post_aged( 60 );
		update_post_meta( $id, 'rank_math_robots', array( 'index' ) );
		$this->assertContains( $id, $this->news_ids() );
	}

	public function test_rank_math_settings_ignored_when_inactive(): void {
		add_filter( 'twsep_rank_math_active', '__return_false' );
		update_option( 'rank-math-options-titles', array( 'robots_global' => array( 'noindex' ) ) );
		$id = $this->post_aged( 60 );
		$this->assertContains( $id, $this->news_ids() );
	}

	public function test_yoast_post_type_noindex_excludes_posts(): void {
		add_filter( 'twsep_yoast_active', '__return_true' );
		$id = $this->post_aged( 60 );
		update_option( 'wpseo_titles', array( 'noindex-post' => true ) );
		$this->assertNotContains( $id, $this->news_ids() );
	}

	public function test_yoast_per_post_index_wins(): void {
		add_filter( 'twsep_yoast_active', '__return_true' );
		update_option( 'wpseo_titles', array( 'noindex-post' => true ) );
		$id = $this->post_aged( 60 );
		update_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', '2' );
		$this->assertContains( $id, $this->news_ids() );
	}

	public function test_per_post_index_wins_over_other_active_seo_plugin_defaults(): void {
		add_filter( 'twsep_rank_math_active', '__return_true' );
		add_filter( 'twsep_yoast_active', '__return_true' );
		update_option( 'rank-math-options-titles', array( 'robots_global' => array( 'noindex' ) ) );
		update_option( 'wpseo_titles', array( 'noindex-post' => true ) );
		$id = $this->post_aged( 60 );
		update_post_meta( $id, 'rank_math_robots', array( 'index' ) );
		$this->assertContains( $id, $this->news_ids() );
	}

	public function test_discouraged_site_excludes_posts(): void {
		$id = $this->post_aged( 60 );
		update_option( 'blog_public', '0' );
		$this->assertNotContains( $id, $this->news_ids() );
	}
}
