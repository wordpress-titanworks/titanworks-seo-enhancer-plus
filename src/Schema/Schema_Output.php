<?php
/**
 * Chooses how JSON-LD is emitted: inside Rank Math's or Yoast's graph, or standalone.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Schema;

use TitanWorks\SeoEnhancerPlus\Compat\Seo_Plugin_Detector;
use TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Never prints a second `application/ld+json` graph when an SEO plugin owns structured data.
 */
final class Schema_Output {

	public const MODE_RANK_MATH  = 'rank_math';
	public const MODE_YOAST      = 'yoast';
	public const MODE_STANDALONE = 'standalone';
	public const MODE_NONE       = 'none';

	/**
	 * Constructor.
	 *
	 * @param Provider_Registry   $registry Registry.
	 * @param Seo_Plugin_Detector $detector Detector.
	 */
	public function __construct( private Provider_Registry $registry, private Seo_Plugin_Detector $detector ) {
	}

	/**
	 * Output mode for this request.
	 */
	public function mode(): string {
		if ( $this->detector->rank_math() ) {
			$mode = self::MODE_RANK_MATH;
		} elseif ( $this->detector->yoast() ) {
			$mode = self::MODE_YOAST;
		} elseif ( '' !== $this->detector->other() ) {
			$mode = self::MODE_NONE;
		} else {
			$mode = self::MODE_STANDALONE;
		}
		/**
		 * Filter the JSON-LD output mode: `rank_math`, `yoast`, `standalone` or `none`.
		 *
		 * @param string $mode Mode.
		 */
		return (string) apply_filters( 'twsep_schema_output_mode', $mode );
	}

	/**
	 * Register hooks for the current mode.
	 */
	public function register_hooks(): void {
		if ( array() === $this->registry->active_schemas() ) {
			return;
		}
		switch ( $this->mode() ) {
			case self::MODE_RANK_MATH:
				add_filter( 'rank_math/json_ld', array( $this, 'filter_rank_math' ), 99, 1 );
				break;
			case self::MODE_YOAST:
				add_filter( 'wpseo_schema_article_type', array( $this, 'filter_yoast_article_type' ), 20, 1 );
				break;
			case self::MODE_STANDALONE:
				add_action( 'wp_head', array( $this, 'print_standalone' ), 30 );
				break;
		}
	}

	/**
	 * Rank Math integration.
	 *
	 * @param mixed $data Rank Math data.
	 * @return mixed
	 */
	public function filter_rank_math( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		foreach ( $this->registry->active_schemas() as $provider ) {
			if ( $provider->applies() ) {
				$data = $provider->filter_rank_math( $data );
			}
		}
		return $data;
	}

	/**
	 * Yoast SEO integration.
	 *
	 * @param string|array<int, string> $type Article type(s).
	 * @return string|array<int, string>
	 */
	public function filter_yoast_article_type( $type ) {
		foreach ( $this->registry->active_schemas() as $provider ) {
			if ( $provider->applies() ) {
				$type = $provider->filter_yoast_article_type( $type );
			}
		}
		return $type;
	}

	/**
	 * Build the standalone graph document, or null when nothing applies.
	 *
	 * @return array<string, mixed>|null
	 */
	public function standalone_document(): ?array {
		$graph = array();
		foreach ( $this->registry->active_schemas() as $provider ) {
			if ( $provider->applies() ) {
				foreach ( $provider->get_graph_pieces() as $piece ) {
					$graph[] = $piece;
				}
			}
		}
		if ( array() === $graph ) {
			return null;
		}
		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);
	}

	/**
	 * Print standalone JSON-LD in wp_head.
	 */
	public function print_standalone(): void {
		$document = $this->standalone_document();
		if ( null === $document ) {
			return;
		}
		$json = wp_json_encode( $document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
		if ( false === $json ) {
			return;
		}
		wp_print_inline_script_tag(
			$json,
			array(
				'type'  => 'application/ld+json',
				'class' => 'twsep-schema',
			)
		);
	}
}
