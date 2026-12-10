<?php
/**
 * Contract for XML sitemap datasets.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A sitemap provider is served at `/{slug}-sitemap.xml` by the shared router.
 */
interface Sitemap_Provider extends Dataset_Provider {

	/**
	 * URL slug; the sitemap is served at `/{slug}-sitemap.xml`. Lowercase letters, digits and hyphens only.
	 */
	public function slug(): string;

	/**
	 * Extra XML namespaces declared on `<urlset>`, keyed by prefix (e.g. `news` => URI).
	 *
	 * @return array<string, string>
	 */
	public function namespaces(): array;

	/**
	 * Entries for the urlset. Each entry is a nested element tree:
	 * `array{ loc: string, children?: array<int, array{name: string, value?: string, children?: array<int, mixed>}> }`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_entries(): array;
}
