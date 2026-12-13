<?php
/**
 * Clears third-party sitemap index caches so they pick up our sitemaps.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Compat;

use TitanWorks\SeoEnhancerPlus\Contracts\Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rank Math and Yoast SEO store rendered sitemap indexes; LiteSpeed caches the response.
 */
final class Seo_Index_Cache {

	/**
	 * Clear every known sitemap index cache. Safe when none of the plugins is installed.
	 */
	public static function clear(): void {
		if ( class_exists( '\RankMath\Sitemap\Cache' ) && is_callable( array( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) ) {
			\RankMath\Sitemap\Cache::invalidate_storage();
		}
		if ( class_exists( '\WPSEO_Sitemaps_Cache' ) && is_callable( array( '\WPSEO_Sitemaps_Cache', 'clear' ) ) ) {
			\WPSEO_Sitemaps_Cache::clear();
		}

		do_action( 'litespeed_purge_url', home_url( '/sitemap_index.xml' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API hook.
		do_action( 'litespeed_purge_url', home_url( '/robots.txt' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API hook.
		$slugs = array();
		foreach ( Plugin::instance()->registry()->all() as $provider ) {
			if ( ! $provider instanceof Sitemap_Provider ) {
				continue;
			}
			$slug = $provider->slug();
			if ( 1 === preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
				$slugs[ $slug ] = true;
			}
		}
		foreach ( array_keys( $slugs ) as $slug ) {
			do_action( 'litespeed_purge_url', Router::url( $slug ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API hook.
		}

		/**
		 * Fires after third-party sitemap index caches were cleared.
		 */
		do_action( 'twsep_seo_index_cache_cleared' );
	}
}
