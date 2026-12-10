<?php
/**
 * Base contract for every dataset module.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A dataset is any machine-readable output the plugin produces (sitemap, JSON-LD graph, feed).
 *
 * Third parties register implementations through the `twsep_register_providers` action or the
 * `twsep_dataset_providers` filter. See docs/extending.md.
 */
interface Dataset_Provider {

	/**
	 * Unique, stable machine id (lowercase, hyphenated), e.g. `news-sitemap`.
	 */
	public function id(): string;

	/**
	 * Human-readable, translated label.
	 */
	public function label(): string;

	/**
	 * Whether runtime requirements are met (e.g. `class_exists( 'WooCommerce' )`).
	 */
	public function is_available(): bool;

	/**
	 * Whether the site owner has enabled this dataset.
	 */
	public function is_enabled(): bool;
}
