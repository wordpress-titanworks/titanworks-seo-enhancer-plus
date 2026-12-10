<?php
/**
 * Shared base test case.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Cache;

/**
 * Base class: resets settings and the plugin's provider registry between tests.
 */
abstract class Test_Case extends \WP_UnitTestCase {

	/**
	 * Reset state.
	 */
	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION );
		Cache::bump();
	}

	/**
	 * Update plugin settings merged over defaults.
	 *
	 * @param array<string, mixed> $values Values.
	 */
	protected function set_settings( array $values ): void {
		update_option( Settings::OPTION, array_merge( Settings::defaults(), $values ) );
	}

	/**
	 * Create a published post at a given age.
	 *
	 * @param int                  $age_seconds Age relative to now.
	 * @param array<string, mixed> $args        Extra post args.
	 */
	protected function post_aged( int $age_seconds, array $args = array() ): int {
		$gmt = gmdate( 'Y-m-d H:i:s', time() - $age_seconds );
		return self::factory()->post->create(
			array_merge(
				array(
					'post_status'   => 'publish',
					'post_date_gmt' => $gmt,
					'post_date'     => get_date_from_gmt( $gmt ),
				),
				$args
			)
		);
	}

	/**
	 * IDs in the news sitemap right now.
	 *
	 * @return array<int, int>
	 */
	protected function news_ids(): array {
		$provider = Plugin::instance()->registry()->get( 'news-sitemap' );
		$this->assertNotNull( $provider );
		return array_map( static fn ( \WP_Post $p ): int => $p->ID, $provider->get_posts() );
	}
}
