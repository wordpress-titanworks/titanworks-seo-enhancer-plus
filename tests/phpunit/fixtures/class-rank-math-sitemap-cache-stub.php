<?php
/**
 * Stand-in for Rank Math's sitemap cache class.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace RankMath\Sitemap;

/**
 * Records invalidations.
 */
class Cache {

	/**
	 * Invalidation count.
	 *
	 * @var int
	 */
	public static int $calls = 0;

	/**
	 * Record a call.
	 *
	 * @param string|null $type Sitemap type.
	 */
	public static function invalidate_storage( $type = null ): void {
		unset( $type );
		++self::$calls;
	}
}
