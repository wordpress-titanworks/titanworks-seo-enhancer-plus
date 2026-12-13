<?php
/**
 * Versioned transient cache for rendered sitemaps.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Sitemaps;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache keys embed a version number; bumping it invalidates every sitemap at once
 * without scanning transients. Old entries simply expire.
 */
final class Cache {

	public const VERSION_OPTION   = 'twsep_cache_version';
	public const TRANSIENT_PREFIX = 'twsep_sm_';

	/**
	 * Register invalidation hooks.
	 */
	public function register_hooks(): void {
		add_action( 'transition_post_status', array( $this, 'on_transition' ), 10, 3 );
		add_action( 'save_post', array( $this, 'on_save_post' ), 10, 2 );
		add_action( 'deleted_post', array( self::class, 'bump' ) );
		add_action( 'updated_post_meta', array( $this, 'on_meta_change' ), 10, 3 );
		add_action( 'added_post_meta', array( $this, 'on_meta_change' ), 10, 3 );
		add_action( 'deleted_post_meta', array( $this, 'on_meta_change' ), 10, 3 );
		add_action( 'set_object_terms', array( self::class, 'bump' ) );
		add_action( 'update_option_blogname', array( self::class, 'bump' ) );
		add_action( 'update_option_WPLANG', array( self::class, 'bump' ) );
		foreach ( array( 'blog_public', 'rank-math-options-titles', 'wpseo_titles' ) as $option ) {
			add_action( 'update_option_' . $option, array( self::class, 'bump' ) );
			add_action( 'add_option_' . $option, array( self::class, 'bump' ) );
			add_action( 'delete_option_' . $option, array( self::class, 'bump' ) );
		}
	}

	/**
	 * Get a cached payload.
	 *
	 * @param string $slug Sitemap slug.
	 */
	public static function get( string $slug ): ?string {
		$value = get_transient( self::key( $slug ) );
		return is_string( $value ) ? $value : null;
	}

	/**
	 * Store a payload.
	 *
	 * @param string $slug Sitemap slug.
	 * @param string $xml  Rendered XML.
	 */
	public static function set( string $slug, string $xml ): void {
		/**
		 * Filter sitemap cache lifetime in seconds, capped at 300 because publication windows move continuously.
		 *
		 * @param int    $ttl  Seconds.
		 * @param string $slug Sitemap slug.
		 */
		$ttl = min( 300, (int) apply_filters( 'twsep_sitemap_cache_ttl', 5 * MINUTE_IN_SECONDS, $slug ) );
		if ( $ttl > 0 ) {
			set_transient( self::key( $slug ), $xml, $ttl );
		}
	}

	/**
	 * Invalidate every cached sitemap.
	 */
	public static function bump(): void {
		update_option( self::VERSION_OPTION, self::version() + 1, false );
	}

	/**
	 * Current cache version.
	 */
	public static function version(): int {
		return (int) get_option( self::VERSION_OPTION, 1 );
	}

	/**
	 * Transient key for a slug.
	 *
	 * @param string $slug Sitemap slug.
	 */
	public static function key( string $slug ): string {
		return self::TRANSIENT_PREFIX . md5( $slug . '|' . self::version() );
	}

	/**
	 * Bump when a post enters or leaves the published state.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 */
	public function on_transition( $new_status, $old_status, $post ): void {
		if ( 'publish' === $new_status || 'publish' === $old_status ) {
			if ( $post instanceof \WP_Post && ! wp_is_post_revision( $post ) ) {
				self::bump();
			}
		}
	}

	/**
	 * Bump when a published post is updated.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 */
	public function on_save_post( $post_id, $post ): void {
		if ( $post instanceof \WP_Post && 'publish' === $post->post_status && ! wp_is_post_revision( $post ) && ! wp_is_post_autosave( $post ) ) {
			self::bump();
		}
	}

	/**
	 * Bump when robots or exclusion meta changes.
	 *
	 * @param int|array<int, int> $meta_id  Meta id(s).
	 * @param int                 $post_id  Post id.
	 * @param string              $meta_key Meta key.
	 */
	public function on_meta_change( $meta_id, $post_id, $meta_key ): void {
		unset( $meta_id, $post_id );
		if ( in_array( $meta_key, array( 'rank_math_robots', '_yoast_wpseo_meta-robots-noindex', '_twsep_news_exclude' ), true ) ) {
			self::bump();
		}
	}
}
