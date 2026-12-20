<?php
/**
 * Cache invalidation.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Cache;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Router;

/**
 * @covers \TitanWorks\SeoEnhancerPlus\Sitemaps\Cache
 */
class CacheTest extends Test_Case {

	public function tear_down(): void {
		remove_all_actions( 'litespeed_purge_url' );
		remove_action( 'shutdown', array( Cache::class, 'purge_page_caches' ) );
		parent::tear_down();
	}

	private function xml(): string {
		$provider = Plugin::instance()->registry()->active_sitemaps()['news'];
		return Plugin::instance()->router()->get_xml( $provider );
	}

	public function test_render_is_cached(): void {
		$this->assertFalse( Cache::status( 'news' )['hit'] );
		$this->xml();
		$this->assertNotNull( Cache::get( 'news' ) );
		$status = Cache::status( 'news' );
		$this->assertTrue( $status['hit'] );
		$this->assertGreaterThan( 0, $status['ttl_remaining'] );
		$this->assertLessThanOrEqual( 300, $status['ttl_remaining'] );
	}

	public function test_bump_queues_single_page_cache_purge(): void {
		$purged = array();
		add_action(
			'litespeed_purge_url',
			static function ( $url ) use ( &$purged ) {
				$purged[] = $url;
			}
		);

		Cache::bump();
		Cache::bump();
		$this->assertSame( array(), $purged );
		$this->assertNotFalse( has_action( 'shutdown', array( Cache::class, 'purge_page_caches' ) ) );

		Cache::purge_page_caches();
		$this->assertSame( array( Router::url( 'news' ) ), $purged );
	}

	public function test_publish_triggers_page_cache_purge(): void {
		$purged = array();
		add_action(
			'litespeed_purge_url',
			static function ( $url ) use ( &$purged ) {
				$purged[] = $url;
			}
		);

		$this->post_aged( 60, array( 'post_title' => 'Purge me' ) );
		Cache::purge_page_caches();
		$this->assertContains( Router::url( 'news' ), $purged );
	}

	public function test_rendered_xml_cache_expires_within_five_minutes(): void {
		$before = time();
		Cache::set( 'news', '<xml />' );
		$timeout = (int) get_option( '_transient_timeout_' . Cache::key( 'news' ) );
		$this->assertGreaterThan( $before, $timeout );
		$this->assertLessThanOrEqual( time() + 300, $timeout );
	}

	public function test_rendered_xml_cache_filter_cannot_extend_freshness_limit(): void {
		$filter = static fn () => 604800;
		add_filter( 'twsep_sitemap_cache_ttl', $filter );
		try {
			Cache::set( 'news', '<xml />' );
			$this->assertLessThanOrEqual( time() + 300, (int) get_option( '_transient_timeout_' . Cache::key( 'news' ) ) );
		} finally {
			remove_filter( 'twsep_sitemap_cache_ttl', $filter );
		}
	}

	public function test_publish_invalidates(): void {
		$this->assertStringNotContainsString( '<url>', $this->xml() );
		$id = $this->post_aged( 60, array( 'post_title' => 'Fresh story' ) );
		$this->assertNull( Cache::get( 'news' ) );
		$this->assertStringContainsString( 'Fresh story', $this->xml() );
		unset( $id );
	}

	public function test_update_invalidates(): void {
		$id = $this->post_aged( 60, array( 'post_title' => 'Before' ) );
		$this->assertStringContainsString( 'Before', $this->xml() );
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => 'After',
			)
		);
		$this->assertStringContainsString( 'After', $this->xml() );
	}

	public function test_unpublish_and_delete_invalidate(): void {
		$a = $this->post_aged( 60, array( 'post_title' => 'Alpha' ) );
		$b = $this->post_aged( 60, array( 'post_title' => 'Bravo' ) );
		$this->assertStringContainsString( 'Alpha', $this->xml() );

		wp_update_post(
			array(
				'ID'          => $a,
				'post_status' => 'draft',
			)
		);
		$this->assertStringNotContainsString( 'Alpha', $this->xml() );

		wp_delete_post( $b, true );
		$this->assertStringNotContainsString( 'Bravo', $this->xml() );
	}

	public function test_exclusion_meta_invalidates(): void {
		$id = $this->post_aged( 60, array( 'post_title' => 'Meta story' ) );
		$this->assertStringContainsString( 'Meta story', $this->xml() );
		update_post_meta( $id, News_Sitemap_Provider::EXCLUDE_META, true );
		$this->assertStringNotContainsString( 'Meta story', $this->xml() );
	}

	public function test_settings_change_invalidates(): void {
		$this->post_aged( 60, array( 'post_title' => 'Settings story' ) );
		$this->assertStringNotContainsString( 'New name', $this->xml() );
		$version = Cache::version();
		update_option( Settings::OPTION, array_merge( Settings::defaults(), array( 'news_publication_name' => 'New name' ) ) );
		$this->assertGreaterThan( $version, Cache::version() );
		$this->assertStringContainsString( 'New name', $this->xml() );
	}
}
