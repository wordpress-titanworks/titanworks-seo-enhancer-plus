<?php
/**
 * Detects third-party SEO plugins and reads their per-post robots settings.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Compat;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detection is constant/class based so it works regardless of plugin load order.
 */
final class Seo_Plugin_Detector {

	/**
	 * Rank Math (Free or Pro) is active.
	 */
	public function rank_math(): bool {
		$active = defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
		/** This filter is documented in docs/extending.md */
		return (bool) apply_filters( 'twsep_rank_math_active', $active );
	}

	/**
	 * Yoast SEO is active.
	 */
	public function yoast(): bool {
		$active = defined( 'WPSEO_VERSION' );
		/** This filter is documented in docs/extending.md */
		return (bool) apply_filters( 'twsep_yoast_active', $active );
	}

	/**
	 * Another SEO plugin that emits its own Article graph but offers no integration hook we support.
	 */
	public function other(): string {
		$label = '';
		if ( defined( 'AIOSEO_VERSION' ) ) {
			$label = 'All in One SEO';
		} elseif ( defined( 'SEOPRESS_VERSION' ) ) {
			$label = 'SEOPress';
		} elseif ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			$label = 'The SEO Framework';
		}
		/** This filter is documented in docs/extending.md */
		return (string) apply_filters( 'twsep_other_seo_plugin', $label );
	}

	/**
	 * Human label of the detected SEO plugin, or empty string.
	 */
	public function active_label(): string {
		if ( $this->rank_math() ) {
			return 'Rank Math';
		}
		if ( $this->yoast() ) {
			return 'Yoast SEO';
		}
		return $this->other();
	}

	/**
	 * Whether a post is noindex according to WordPress, Rank Math, Yoast SEO, or a filter.
	 *
	 * Per-post meta is read regardless of whether the SEO plugin is active, so a choice survives
	 * temporarily deactivating it. Post-type and site-wide defaults are only applied while the
	 * plugin that owns them is active. An explicit per-post "index" beats those defaults.
	 * "Discourage search engines" (blog_public = 0) makes every post noindex.
	 *
	 * @param int $post_id Post id.
	 */
	public function is_noindex( int $post_id ): bool {
		$post_type = (string) get_post_type( $post_id );
		$noindex   = '0' === (string) get_option( 'blog_public', '1' );
		if ( ! $noindex ) {
			$rank_math_robots = get_post_meta( $post_id, 'rank_math_robots', true );
			$yoast_robots     = (string) get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true );
			$explicit_noindex = ( is_array( $rank_math_robots ) && in_array( 'noindex', $rank_math_robots, true ) ) || '1' === $yoast_robots;
			$explicit_index   = ( is_array( $rank_math_robots ) && in_array( 'index', $rank_math_robots, true ) ) || '2' === $yoast_robots;

			if ( $explicit_noindex ) {
				$noindex = true;
			} elseif ( $explicit_index ) {
				// A per-post index setting takes precedence over either plugin's defaults.
				$noindex = false;
			} else {
				$noindex = $this->rank_math_default_noindex( $post_type ) || $this->yoast_default_noindex( $post_type );
			}
		}

		/**
		 * Filter whether a post is considered noindex.
		 *
		 * @param bool $noindex Whether the post is noindex.
		 * @param int  $post_id Post id.
		 */
		return (bool) apply_filters( 'twsep_is_post_noindex', $noindex, $post_id );
	}

	/**
	 * Rank Math post-type and global defaults.
	 *
	 * @param string $post_type Post type.
	 */
	private function rank_math_default_noindex( string $post_type ): bool {
		if ( ! $this->rank_math() ) {
			return false;
		}
		$titles = get_option( 'rank-math-options-titles', array() );
		$titles = is_array( $titles ) ? $titles : array();
		if ( ! empty( $titles[ 'pt_' . $post_type . '_custom_robots' ] ) && 'off' !== $titles[ 'pt_' . $post_type . '_custom_robots' ] ) {
			$robots = $titles[ 'pt_' . $post_type . '_robots' ] ?? array();
		} else {
			$robots = $titles['robots_global'] ?? array();
		}
		return is_array( $robots ) && in_array( 'noindex', $robots, true );
	}

	/**
	 * Yoast SEO post-type default.
	 *
	 * @param string $post_type Post type.
	 */
	private function yoast_default_noindex( string $post_type ): bool {
		if ( ! $this->yoast() ) {
			return false;
		}
		$titles = get_option( 'wpseo_titles', array() );
		return is_array( $titles ) && ! empty( $titles[ 'noindex-' . $post_type ] );
	}
}
