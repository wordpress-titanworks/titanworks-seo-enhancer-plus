<?php
/**
 * Keeps full-page caches from holding sitemaps longer than the news window allows.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Sitemaps;

use TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends short cache lifetimes through standard headers and the documented hooks of common cache plugins.
 */
final class Page_Cache {

	/**
	 * Hard upper bound for any page-cache lifetime, in seconds.
	 */
	public const MAX_TTL = 300;

	/**
	 * Constructor.
	 *
	 * @param Provider_Registry $registry Registry.
	 */
	public function __construct( private Provider_Registry $registry ) {
	}

	/**
	 * Register hooks for cache plugins that decide before our response is built.
	 */
	public function register_hooks(): void {
		add_filter( 'rocket_cache_reject_uri', array( $this, 'rocket_reject_uri' ) );
		add_action( 'template_redirect', array( $this, 'prevent_sitemap_cache' ), -1 );
	}

	/**
	 * Keep WP Super Cache and compatible page caches from storing sitemap output.
	 */
	public function prevent_sitemap_cache(): void {
		$slug = (string) get_query_var( Router::QUERY_VAR );
		if ( '' !== $slug && isset( $this->registry->active_sitemaps()[ $slug ] ) && ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WP Super Cache API constant.
		}
	}

	/**
	 * Keep WP Rocket from writing sitemaps to its static cache, which ignores response headers.
	 *
	 * @param mixed $uris URI patterns.
	 * @return array<int, string>
	 */
	public function rocket_reject_uri( $uris ): array {
		$uris = is_array( $uris ) ? array_values( $uris ) : array();
		foreach ( array_keys( $this->registry->active_sitemaps() ) as $slug ) {
			$uris[] = '/' . preg_quote( $slug, '#' ) . '-sitemap\.xml';
		}
		return $uris;
	}

	/**
	 * Page-cache lifetime in seconds, between 0 and MAX_TTL.
	 */
	public static function ttl(): int {
		/**
		 * Filter the full-page cache lifetime of sitemap responses. Values above 300 are capped.
		 *
		 * @param int $ttl Seconds.
		 */
		$ttl = (int) apply_filters( 'twsep_page_cache_ttl', self::MAX_TTL );
		return max( 0, min( self::MAX_TTL, $ttl ) );
	}

	/**
	 * Headers for a cacheable sitemap response.
	 *
	 * @return array<string, string>
	 */
	public static function headers(): array {
		$ttl = self::ttl();
		if ( 0 === $ttl ) {
			return array(
				'Cache-Control'             => 'no-cache, must-revalidate, max-age=0',
				'X-LiteSpeed-Cache-Control' => 'no-cache',
				'Expires'                   => gmdate( 'D, d M Y H:i:s', 0 ) . ' GMT',
			);
		}
		return array(
			'Cache-Control'             => sprintf( 'public, max-age=%1$d, s-maxage=%1$d', $ttl ),
			'X-LiteSpeed-Cache-Control' => sprintf( 'public,max-age=%d', $ttl ),
			'Expires'                   => gmdate( 'D, d M Y H:i:s', time() + $ttl ) . ' GMT',
		);
	}

	/**
	 * Tell cache plugins about the lifetime. Hooks without listeners are no-ops.
	 */
	public static function apply(): void {
		$ttl = self::ttl();
		if ( 0 === $ttl ) {
			self::apply_nocache();
			return;
		}
		// LiteSpeed Cache API: https://docs.litespeedtech.com/lscache/lscwp/api/ .
		do_action( 'litespeed_control_set_ttl', $ttl ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API hook.
	}

	/**
	 * Mark the response as uncacheable (404s, disabled sitemaps).
	 */
	public static function apply_nocache(): void {
		do_action( 'litespeed_control_set_nocache', 'twsep sitemap not available' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API hook.
	}

	/**
	 * Send the headers.
	 */
	public static function send_headers(): void {
		if ( headers_sent() ) {
			return;
		}
		foreach ( self::headers() as $name => $value ) {
			header( $name . ': ' . $value, true );
		}
	}

	/**
	 * Ask upstream page caches (e.g. LiteSpeed) to purge the given sitemap URLs.
	 *
	 * @param array<int, string> $slugs Sitemap slugs.
	 */
	public static function purge_urls( array $slugs ): void {
		foreach ( array_unique( $slugs ) as $slug ) {
			if ( 1 === preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
				do_action( 'litespeed_purge_url', Router::url( $slug ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API hook.
			}
		}
	}
}
