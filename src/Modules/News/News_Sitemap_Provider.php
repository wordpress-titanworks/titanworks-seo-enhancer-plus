<?php
/**
 * Google News XML sitemap dataset.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Modules\News;

use TitanWorks\SeoEnhancerPlus\Compat\Seo_Plugin_Detector;
use TitanWorks\SeoEnhancerPlus\Contracts\Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serves `/news-sitemap.xml` following the Google News sitemap specification.
 */
final class News_Sitemap_Provider implements Sitemap_Provider {

	public const NEWS_NS      = 'http://www.google.com/schemas/sitemap-news/0.9';
	public const EXCLUDE_META = '_twsep_news_exclude';

	/**
	 * Constructor.
	 *
	 * @param Settings            $settings Settings.
	 * @param Seo_Plugin_Detector $detector Detector.
	 */
	public function __construct( private Settings $settings, private Seo_Plugin_Detector $detector ) {
	}

	/**
	 * Register the per-post exclusion meta for the block editor and REST.
	 *
	 * @param Settings $settings Settings.
	 */
	public static function register_post_meta( Settings $settings ): void {
		foreach ( (array) $settings->get( 'news_post_types' ) as $post_type ) {
			if ( ! is_string( $post_type ) || ! post_type_exists( $post_type ) ) {
				continue;
			}
			register_post_meta(
				$post_type,
				self::EXCLUDE_META,
				array(
					'type'              => 'boolean',
					'single'            => true,
					'default'           => false,
					'show_in_rest'      => true,
					'sanitize_callback' => 'rest_sanitize_boolean',
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ): bool {
						unset( $allowed, $meta_key );
						return current_user_can( 'edit_post', (int) $post_id );
					},
				)
			);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'news-sitemap';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'News sitemap', 'titanworks-seo-enhancer-plus' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_available(): bool {
		return true;
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_enabled(): bool {
		return (bool) $this->settings->get( 'news_sitemap_enabled' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		/**
		 * Filter the news sitemap slug; the sitemap is served at `/{slug}-sitemap.xml`.
		 * Changing it requires re-saving permalinks.
		 *
		 * @param string $slug Default `news`.
		 */
		$slug = (string) apply_filters( 'twsep_news_sitemap_slug', 'news' );
		return 1 === preg_match( '/^[a-z0-9-]+$/', $slug ) ? $slug : 'news';
	}

	/**
	 * {@inheritDoc}
	 */
	public function namespaces(): array {
		return array( 'news' => self::NEWS_NS );
	}

	/**
	 * Eligible posts after exclusion rules.
	 *
	 * @param int|null $now Reference timestamp (tests).
	 * @return array<int, \WP_Post>
	 */
	public function get_posts( ?int $now = null ): array {
		$query = new News_Query( $this->settings );
		if ( array() === $query->post_types() ) {
			return array();
		}

		$wp_query = new \WP_Query( $query->args( $now ) );
		$posts    = array();
		foreach ( $wp_query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			if ( $this->is_excluded( $post ) ) {
				continue;
			}
			$posts[] = $post;
		}
		return $posts;
	}

	/**
	 * Whether a post must be left out.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function is_excluded( \WP_Post $post ): bool {
		$excluded = '' !== $post->post_password
			|| 'publish' !== $post->post_status
			|| ! is_post_publicly_viewable( $post )
			|| (bool) get_post_meta( $post->ID, self::EXCLUDE_META, true )
			|| $this->detector->is_noindex( $post->ID );

		/**
		 * Filter whether a post is excluded from the news sitemap.
		 *
		 * @param bool     $excluded Whether excluded.
		 * @param \WP_Post $post     Post.
		 */
		return (bool) apply_filters( 'twsep_news_sitemap_exclude_post', $excluded, $post );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_entries(): array {
		$name     = $this->settings->publication_name();
		$language = $this->settings->publication_language();
		$entries  = array();

		foreach ( $this->get_posts() as $post ) {
			$title = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
			$entry = array(
				'loc'      => (string) get_permalink( $post ),
				'children' => array(
					array(
						'name'     => 'news:news',
						'children' => array(
							array(
								'name'     => 'news:publication',
								'children' => array(
									array(
										'name'  => 'news:name',
										'value' => $name,
									),
									array(
										'name'  => 'news:language',
										'value' => $language,
									),
								),
							),
							array(
								'name'  => 'news:publication_date',
								'value' => (string) get_post_time( DATE_W3C, true, $post ),
							),
							array(
								'name'  => 'news:title',
								'value' => $title,
							),
						),
					),
				),
			);

			/**
			 * Filter a single news sitemap entry.
			 *
			 * @param array<string, mixed> $entry Entry tree.
			 * @param \WP_Post             $post  Post.
			 */
			$entries[] = (array) apply_filters( 'twsep_news_sitemap_entry', $entry, $post );
		}//end foreach

		return $entries;
	}
}
