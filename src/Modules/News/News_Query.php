<?php
/**
 * Builds the Google News 48-hour post query.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Modules\News;

use TitanWorks\SeoEnhancerPlus\Settings\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query arguments for posts eligible for the news sitemap.
 */
final class News_Query {

	/**
	 * Google News only accepts articles published in the last two days.
	 */
	public const MAX_WINDOW_HOURS = 48;

	/**
	 * Google News allows at most 1,000 URLs per news sitemap.
	 */
	public const MAX_URLS = 1000;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( private Settings $settings ) {
	}

	/**
	 * Effective window in hours (filterable, clamped to 1..48).
	 */
	public static function window_hours(): int {
		/**
		 * Filter the news sitemap publication window in hours. Values above 48 are clamped.
		 *
		 * @param int $hours Hours.
		 */
		$hours = (int) apply_filters( 'twsep_news_window_hours', self::MAX_WINDOW_HOURS );
		return max( 1, min( self::MAX_WINDOW_HOURS, $hours ) );
	}

	/**
	 * Effective URL limit (filterable, clamped to 1..1000).
	 */
	public static function max_urls(): int {
		/**
		 * Filter the maximum number of URLs in the news sitemap. Values above 1,000 are clamped.
		 *
		 * @param int $max Maximum URLs.
		 */
		$max = (int) apply_filters( 'twsep_news_max_urls', self::MAX_URLS );
		return max( 1, min( self::MAX_URLS, $max ) );
	}

	/**
	 * Post types that are both selected and still public/viewable.
	 *
	 * @return array<int, string>
	 */
	public function post_types(): array {
		$selected = (array) $this->settings->get( 'news_post_types' );
		$eligible = array_keys( Settings::eligible_post_types() );
		return array_values( array_intersect( $selected, $eligible ) );
	}

	/**
	 * WP_Query arguments.
	 *
	 * @param int|null $now Unix timestamp to compute the window from (tests).
	 * @return array<string, mixed>
	 */
	public function args( ?int $now = null ): array {
		$now   = $now ?? time();
		$after = gmdate( 'Y-m-d H:i:s', $now - ( self::window_hours() * HOUR_IN_SECONDS ) );

		$args = array(
			'post_type'              => $this->post_types(),
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => self::max_urls(),
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'suppress_filters'       => false,
			'update_post_term_cache' => false,
			'update_post_meta_cache' => true,
			'date_query'             => array(
				array(
					'column'    => 'post_date_gmt',
					'after'     => $after,
					'inclusive' => true,
				),
			),
		);

		$include = (array) $this->settings->get( 'news_include_categories' );
		$exclude = (array) $this->settings->get( 'news_exclude_categories' );
		if ( array() !== $include ) {
			$args['category__in'] = array_map( 'intval', $include );
		}
		if ( array() !== $exclude ) {
			$args['category__not_in'] = array_map( 'intval', $exclude );
		}

		/**
		 * Filter the news sitemap WP_Query arguments.
		 *
		 * @param array<string, mixed> $args Query args.
		 */
		return (array) apply_filters( 'twsep_news_sitemap_query_args', $args );
	}

	/**
	 * Whether a post passes the include/exclude category settings.
	 *
	 * Mirrors `category__in` / `category__not_in`: only directly assigned categories count.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function allows_categories( \WP_Post $post ): bool {
		$include = array_map( 'intval', (array) $this->settings->get( 'news_include_categories' ) );
		$exclude = array_map( 'intval', (array) $this->settings->get( 'news_exclude_categories' ) );
		if ( array() === $include && array() === $exclude ) {
			return true;
		}
		$assigned = array_map( 'intval', wp_get_post_categories( $post->ID ) );
		if ( array() !== $include && array() === array_intersect( $include, $assigned ) ) {
			return false;
		}
		return array() === array_intersect( $exclude, $assigned );
	}
}
