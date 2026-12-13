<?php
/**
 * Stand-in for Yoast SEO's sitemap cache class.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

/**
 * Records clears.
 */
class WPSEO_Sitemaps_Cache {

	/**
	 * Clear count.
	 *
	 * @var int
	 */
	public static int $calls = 0;

	/**
	 * Record a call.
	 *
	 * @param array<int, string> $types Sitemap types.
	 */
	public static function clear( $types = array() ): void {
		unset( $types );
		++self::$calls;
	}
}
