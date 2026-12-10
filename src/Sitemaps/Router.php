<?php
/**
 * Generic sitemap routing for every registered Sitemap_Provider.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Sitemaps;

use TitanWorks\SeoEnhancerPlus\Contracts\Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serves `/{slug}-sitemap.xml` (or `?twsep_sitemap={slug}` with plain permalinks).
 */
final class Router {

	public const QUERY_VAR = 'twsep_sitemap';

	/**
	 * Whether rules are currently suppressed (during deactivation).
	 *
	 * @var bool
	 */
	private bool $suppressed = false;

	/**
	 * Constructor.
	 *
	 * @param Provider_Registry $registry Registry.
	 */
	public function __construct( private Provider_Registry $registry ) {
	}

	/**
	 * Register hooks. Called on `init`.
	 */
	public function register_hooks(): void {
		$this->add_rewrite_rules();
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_filter( 'rewrite_rules_array', array( $this, 'prepend_rules' ), 999 );
		add_filter( 'redirect_canonical', array( $this, 'redirect_canonical' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render' ), 0 );
	}

	/**
	 * Rewrite rules for active sitemaps.
	 *
	 * @return array<string, string>
	 */
	public function rules(): array {
		if ( $this->suppressed ) {
			return array();
		}
		$rules = array();
		foreach ( array_keys( $this->registry->active_sitemaps() ) as $slug ) {
			$rules[ '^' . preg_quote( $slug, '#' ) . '-sitemap\.xml$' ] = 'index.php?' . self::QUERY_VAR . '=' . $slug;
		}
		return $rules;
	}

	/**
	 * Add rules through the Rewrite API (used on init and before flushing on activation).
	 */
	public function add_rewrite_rules(): void {
		add_rewrite_tag( '%' . self::QUERY_VAR . '%', '([a-z0-9-]+)' );
		foreach ( $this->rules() as $regex => $query ) {
			add_rewrite_rule( $regex, $query, 'top' );
		}
	}

	/**
	 * Remove our rules before a flush on deactivation.
	 */
	public function remove_rewrite_rules(): void {
		global $wp_rewrite;
		$this->suppressed = true;
		if ( $wp_rewrite instanceof \WP_Rewrite ) {
			foreach ( array_keys( $wp_rewrite->extra_rules_top ) as $regex ) {
				if ( str_contains( (string) $wp_rewrite->extra_rules_top[ $regex ], self::QUERY_VAR . '=' ) ) {
					unset( $wp_rewrite->extra_rules_top[ $regex ] );
				}
			}
		}
	}

	/**
	 * Ensure our exact-match rules win over SEO plugins' generic `([^/]+?)-sitemap.xml` rules.
	 *
	 * @param array<string, string> $rules Generated rules.
	 * @return array<string, string>
	 */
	public function prepend_rules( $rules ): array {
		$rules = is_array( $rules ) ? $rules : array();
		$ours  = $this->rules();
		return array_merge( $ours, array_diff_key( $rules, $ours ) );
	}

	/**
	 * Register the query var.
	 *
	 * @param array<int, string> $vars Public query vars.
	 * @return array<int, string>
	 */
	public function query_vars( $vars ): array {
		$vars   = is_array( $vars ) ? $vars : array();
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Prevent trailing-slash canonical redirects on sitemap requests.
	 *
	 * @param string|false $redirect_url Redirect target.
	 * @return string|false
	 */
	public function redirect_canonical( $redirect_url ) {
		return '' !== (string) get_query_var( self::QUERY_VAR ) ? false : $redirect_url;
	}

	/**
	 * Public URL of a sitemap.
	 *
	 * @param string $slug Sitemap slug.
	 */
	public static function url( string $slug ): string {
		global $wp_rewrite;
		if ( $wp_rewrite instanceof \WP_Rewrite && $wp_rewrite->using_permalinks() ) {
			return home_url( '/' . $slug . '-sitemap.xml' );
		}
		return add_query_arg( self::QUERY_VAR, $slug, home_url( '/' ) );
	}

	/**
	 * Render the sitemap if requested.
	 */
	public function maybe_render(): void {
		$slug = (string) get_query_var( self::QUERY_VAR );
		if ( '' === $slug ) {
			return;
		}

		$sitemaps = $this->registry->active_sitemaps();
		if ( ! isset( $sitemaps[ $slug ] ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		$xml = $this->get_xml( $sitemaps[ $slug ] );

		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		header( 'Cache-Control: public, max-age=300' );

		// XML is fully escaped by Xml_Renderer.
		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Cached render of a provider.
	 *
	 * @param Sitemap_Provider $provider Provider.
	 */
	public function get_xml( Sitemap_Provider $provider ): string {
		$cached = Cache::get( $provider->slug() );
		if ( null !== $cached ) {
			return $cached;
		}
		$xml = Xml_Renderer::urlset( $provider->namespaces(), $provider->get_entries() );
		Cache::set( $provider->slug(), $xml );
		return $xml;
	}
}
