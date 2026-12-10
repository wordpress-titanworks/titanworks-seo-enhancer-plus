<?php
/**
 * Contract for JSON-LD structured data datasets.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A schema provider contributes schema.org entities for the current request.
 */
interface Schema_Provider extends Dataset_Provider {

	/**
	 * Whether this provider has output for the current request.
	 */
	public function applies(): bool;

	/**
	 * Standalone schema.org entities (without `@context`), used when no SEO plugin owns the graph.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_graph_pieces(): array;

	/**
	 * Adjust a Rank Math JSON-LD data array in place (called from `rank_math/json_ld`).
	 *
	 * @param array<string, mixed> $data Rank Math entities keyed by Rank Math id.
	 * @return array<string, mixed>
	 */
	public function filter_rank_math( array $data ): array;

	/**
	 * Adjust the Yoast SEO article type (called from `wpseo_schema_article_type`).
	 *
	 * @param string|array<int, string> $type Current type(s).
	 * @return string|array<int, string>
	 */
	public function filter_yoast_article_type( $type );
}
