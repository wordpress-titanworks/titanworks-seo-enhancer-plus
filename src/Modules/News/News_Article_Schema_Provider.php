<?php
/**
 * NewsArticle JSON-LD dataset.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Modules\News;

use TitanWorks\SeoEnhancerPlus\Compat\Seo_Plugin_Detector;
use TitanWorks\SeoEnhancerPlus\Contracts\Schema_Provider;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Marks single news posts as schema.org NewsArticle.
 */
final class News_Article_Schema_Provider implements Schema_Provider {

	/**
	 * Types an SEO plugin may use for a post that we upgrade to NewsArticle.
	 */
	private const UPGRADABLE_TYPES = array( 'Article', 'BlogPosting' );

	/**
	 * Constructor.
	 *
	 * @param Settings            $settings Settings.
	 * @param Seo_Plugin_Detector $detector Detector.
	 */
	public function __construct( private Settings $settings, private Seo_Plugin_Detector $detector ) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'news-article-schema';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'NewsArticle structured data', 'titanworks-seo-enhancer-plus' );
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
		return (bool) $this->settings->get( 'news_article_schema_enabled' );
	}

	/**
	 * Current post when it qualifies.
	 *
	 * Editorial exclusions (per-post meta and category filters) apply here as well as in the sitemap.
	 * The sitemap's 48-hour window does not: an older article is still a NewsArticle.
	 */
	private function current_post(): ?\WP_Post {
		$types = (array) $this->settings->get( 'news_post_types' );
		if ( array() === $types || ! is_singular( $types ) ) {
			return null;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return null;
		}
		if ( $this->detector->is_noindex( $post->ID ) ) {
			return null;
		}
		if ( get_post_meta( $post->ID, News_Sitemap_Provider::EXCLUDE_META, true ) || ! ( new News_Query( $this->settings ) )->allows_categories( $post ) ) {
			return null;
		}
		return $post;
	}

	/**
	 * {@inheritDoc}
	 */
	public function applies(): bool {
		return null !== $this->current_post();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_graph_pieces(): array {
		$post = $this->current_post();
		if ( null === $post ) {
			return array();
		}
		return array( $this->build( $post ) );
	}

	/**
	 * Build the NewsArticle entity.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	public function build( \WP_Post $post ): array {
		$url      = (string) get_permalink( $post );
		$headline = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
		if ( mb_strlen( $headline ) > 110 ) {
			$headline = rtrim( mb_substr( $headline, 0, 109 ) ) . '…';
		}

		$piece = array(
			'@type'               => 'NewsArticle',
			'@id'                 => $url . '#newsarticle',
			'headline'            => $headline,
			'datePublished'       => (string) get_post_time( DATE_W3C, true, $post ),
			'dateModified'        => (string) get_post_modified_time( DATE_W3C, true, $post ),
			'mainEntityOfPage'    => array(
				'@type' => 'WebPage',
				'@id'   => $url,
			),
			'inLanguage'          => str_replace( '_', '-', get_locale() ),
			'isAccessibleForFree' => true,
			'author'              => $this->author( $post ),
			'publisher'           => $this->publisher(),
		);

		$excerpt = wp_strip_all_tags( get_the_excerpt( $post ) );
		if ( '' !== $excerpt ) {
			$piece['description'] = $excerpt;
		}

		$images = $this->images( $post );
		if ( array() !== $images ) {
			$piece['image'] = $images;
		}

		/**
		 * Filter the standalone NewsArticle entity.
		 *
		 * @param array<string, mixed> $piece Entity.
		 * @param \WP_Post             $post  Post.
		 */
		return (array) apply_filters( 'twsep_news_article_schema', $piece, $post );
	}

	/**
	 * Author entity. Falls back to the publishing organization when there is no named author.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, string>
	 */
	private function author( \WP_Post $post ): array {
		$author_id = (int) $post->post_author;
		$name      = $author_id > 0 ? trim( (string) get_the_author_meta( 'display_name', $author_id ) ) : '';
		if ( '' === $name ) {
			return array(
				'@type' => 'Organization',
				'name'  => $this->settings->publication_name(),
				'url'   => home_url( '/' ),
			);
		}
		return array(
			'@type' => 'Person',
			'name'  => $name,
			'url'   => get_author_posts_url( $author_id ),
		);
	}

	/**
	 * Publisher entity.
	 *
	 * @return array<string, mixed>
	 */
	private function publisher(): array {
		$publisher = array(
			'@type' => 'Organization',
			'name'  => $this->settings->publication_name(),
			'url'   => home_url( '/' ),
		);
		$logo_id   = (int) get_theme_mod( 'custom_logo' );
		if ( $logo_id <= 0 ) {
			$logo_id = (int) get_option( 'site_icon' );
		}
		if ( $logo_id > 0 ) {
			$src = wp_get_attachment_image_src( $logo_id, 'full' );
			if ( is_array( $src ) ) {
				$publisher['logo'] = array(
					'@type'  => 'ImageObject',
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
				);
			}
		}
		return $publisher;
	}

	/**
	 * Featured image entities with dimensions when available.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<int, array<string, int|string>>
	 */
	private function images( \WP_Post $post ): array {
		$thumb_id = (int) get_post_thumbnail_id( $post );
		if ( $thumb_id <= 0 ) {
			return array();
		}
		$src = wp_get_attachment_image_src( $thumb_id, 'full' );
		if ( ! is_array( $src ) || '' === $src[0] ) {
			return array();
		}
		$image = array(
			'@type' => 'ImageObject',
			'url'   => $src[0],
		);
		if ( (int) $src[1] > 0 && (int) $src[2] > 0 ) {
			$image['width']  = (int) $src[1];
			$image['height'] = (int) $src[2];
		}
		return array( $image );
	}

	/**
	 * Upgrade Rank Math's Article/BlogPosting entity to NewsArticle, or add ours if none exists.
	 *
	 * @param array<string, mixed> $data Rank Math entities keyed by Rank Math id.
	 * @return array<string, mixed>
	 */
	public function filter_rank_math( array $data ): array {
		$post = $this->current_post();
		if ( null === $post ) {
			return $data;
		}

		$upgraded = false;
		foreach ( $data as $key => $entity ) {
			if ( ! is_array( $entity ) || ! isset( $entity['@type'] ) ) {
				continue;
			}
			$types = (array) $entity['@type'];
			if ( array() !== array_intersect( $types, self::UPGRADABLE_TYPES ) || in_array( 'NewsArticle', $types, true ) ) {
				$entity['@type'] = 'NewsArticle';
				$data[ $key ]    = $entity;
				$upgraded        = true;
			}
		}

		if ( ! $upgraded ) {
			// Rank Math article schema is disabled for this post; add ours into the same graph.
			$data['twsepNewsArticle'] = $this->build( $post );
		}

		return $data;
	}

	/**
	 * Replace Yoast SEO's Article type with NewsArticle.
	 *
	 * @param string|array<int, string> $type Current type(s).
	 * @return string|array<int, string>
	 */
	public function filter_yoast_article_type( $type ) {
		if ( null === $this->current_post() ) {
			return $type;
		}
		if ( is_array( $type ) ) {
			$type = array_values( array_diff( $type, self::UPGRADABLE_TYPES ) );
			if ( ! in_array( 'NewsArticle', $type, true ) ) {
				$type[] = 'NewsArticle';
			}
			return $type;
		}
		return 'NewsArticle';
	}
}
