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
	 * Whether a post is marked noindex by Rank Math, Yoast SEO, or a filter.
	 *
	 * Meta is read regardless of whether the SEO plugin is currently active, so a noindex choice
	 * survives temporarily deactivating that plugin.
	 *
	 * @param int $post_id Post id.
	 */
	public function is_noindex( int $post_id ): bool {
		$noindex = false;

		$rank_math = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( is_array( $rank_math ) && in_array( 'noindex', $rank_math, true ) ) {
			$noindex = true;
		}

		if ( '1' === (string) get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			$noindex = true;
		}

		/**
		 * Filter whether a post is considered noindex.
		 *
		 * @param bool $noindex Whether the post is noindex.
		 * @param int  $post_id Post id.
		 */
		return (bool) apply_filters( 'twsep_is_post_noindex', $noindex, $post_id );
	}
}
