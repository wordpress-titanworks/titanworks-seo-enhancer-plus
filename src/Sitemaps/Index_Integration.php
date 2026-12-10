<?php
/**
 * Advertises sitemaps in robots.txt and in third-party sitemap indexes.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Sitemaps;

use TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds `Sitemap:` lines to robots.txt and `<sitemap>` entries to the Rank Math / Yoast SEO indexes.
 * Never registers or overrides `/sitemap_index.xml` itself.
 */
final class Index_Integration {

	/**
	 * Constructor.
	 *
	 * @param Provider_Registry $registry Registry.
	 */
	public function __construct( private Provider_Registry $registry ) {
	}

	/**
	 * Register hooks.
	 */
	public function register_hooks(): void {
		add_filter( 'robots_txt', array( $this, 'robots_txt' ), 20, 2 );
		add_filter( 'rank_math/sitemap/index', array( $this, 'index_entries' ), 20 );
		add_filter( 'wpseo_sitemap_index', array( $this, 'index_entries' ), 20 );
	}

	/**
	 * URLs of active sitemaps.
	 *
	 * @return array<int, string>
	 */
	public function urls(): array {
		$urls = array();
		foreach ( array_keys( $this->registry->active_sitemaps() ) as $slug ) {
			$urls[] = Router::url( $slug );
		}
		return $urls;
	}

	/**
	 * Append `Sitemap:` lines for public sites.
	 *
	 * @param string     $output    robots.txt body.
	 * @param string|int $is_public Site visibility.
	 */
	public function robots_txt( $output, $is_public ): string {
		$output = (string) $output;
		if ( ! $is_public ) {
			return $output;
		}
		/**
		 * Whether to add sitemap lines to robots.txt.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'twsep_robots_txt_sitemaps', true ) ) {
			return $output;
		}
		foreach ( $this->urls() as $url ) {
			$line = 'Sitemap: ' . esc_url_raw( $url );
			if ( ! str_contains( $output, $line ) ) {
				$output = rtrim( $output ) . "\n" . $line . "\n";
			}
		}
		return $output;
	}

	/**
	 * Append `<sitemap>` entries to an SEO plugin's sitemap index.
	 *
	 * @param string $xml Existing extra index XML.
	 */
	public function index_entries( $xml ): string {
		$xml = (string) $xml;
		/**
		 * Whether to add our sitemaps to the Rank Math / Yoast SEO sitemap index.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'twsep_sitemap_index_entries', true ) ) {
			return $xml;
		}
		foreach ( $this->urls() as $url ) {
			$xml .= "\t<sitemap>\n\t\t<loc>" . Xml_Renderer::text( esc_url_raw( $url ) ) . "</loc>\n\t</sitemap>\n";
		}
		return $xml;
	}
}
