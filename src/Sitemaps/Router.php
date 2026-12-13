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
		add_filter( 'request', array( $this, 'map_sitemap_request' ), 0 );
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
	 * Re-enable our rules (activation after a deactivation in the same request).
	 */
	public function restore_rewrite_rules(): void {
		$this->suppressed = false;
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
	 * Prefer our sitemap route when an SEO plugin's generic sitemap rule matched first.
	 *
	 * @param array<string, mixed> $query_vars Parsed request variables.
	 * @param \WP|null             $request    Optional request, used for tests.
	 * @return array<string, mixed>
	 */
	public function map_sitemap_request( $query_vars, ?\WP $request = null ): array {
		$query_vars = is_array( $query_vars ) ? $query_vars : array();
		if ( null === $request ) {
			global $wp;
			$request = $wp instanceof \WP ? $wp : null;
		}
		if ( null === $request ) {
			return $query_vars;
		}
		$request_path = trim( (string) $request->request, '/' );

		if ( ! preg_match( '/^([a-z0-9-]+)-sitemap\.xml$/', $request_path, $matches ) ) {
			return $query_vars;
		}

		$slug = $matches[1];
		if ( ! isset( $this->registry->active_sitemaps()[ $slug ] ) ) {
			return $query_vars;
		}

		$query_vars[ self::QUERY_VAR ] = $slug;
		unset( $query_vars['sitemap'], $query_vars['sitemap_n'] );

		return $query_vars;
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
			Page_Cache::apply_nocache();
			return;
		}

		$xml = $this->get_xml( $sitemaps[ $slug ] );

		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		Page_Cache::apply();
		Page_Cache::send_headers();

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
