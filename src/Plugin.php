<?php
/**
 * Plugin service container.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus;

use TitanWorks\SeoEnhancerPlus\Admin\Exclude_Meta_Box;
use TitanWorks\SeoEnhancerPlus\Admin\Settings_Page;
use TitanWorks\SeoEnhancerPlus\Compat\Seo_Plugin_Detector;
use TitanWorks\SeoEnhancerPlus\Modules\News\News_Article_Schema_Provider;
use TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry;
use TitanWorks\SeoEnhancerPlus\Schema\Schema_Output;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Cache;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Index_Integration;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires services together and registers hooks.
 */
final class Plugin {

	/**
	 * Shared instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Whether hooks have been registered.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Detector service.
	 *
	 * @var Seo_Plugin_Detector
	 */
	private Seo_Plugin_Detector $detector;

	/**
	 * Provider registry (built lazily so third parties can hook in first).
	 *
	 * @var Provider_Registry|null
	 */
	private ?Provider_Registry $registry = null;

	/**
	 * Router.
	 *
	 * @var Router|null
	 */
	private ?Router $router = null;

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = new Settings();
		$this->detector = new Seo_Plugin_Detector();
	}

	/**
	 * Shared instance accessor.
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook callback for plugins_loaded.
	 */
	public static function boot(): void {
		self::instance()->register_hooks();
	}

	/**
	 * Reset the shared instance (tests only).
	 */
	public static function reset(): void {
		self::$instance = null;
	}

	/**
	 * Register all runtime hooks.
	 */
	public function register_hooks(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		$this->settings->register_hooks();
		( new Cache() )->register_hooks();
		add_action( 'init', array( $this, 'on_init' ) );
		add_action( 'admin_init', array( Lifecycle::class, 'maybe_flush' ) );

		if ( is_admin() ) {
			( new Settings_Page( $this->settings, $this->detector ) )->register_hooks();
			( new Exclude_Meta_Box( $this->settings ) )->register_hooks();
		}
	}

	/**
	 * Init-time wiring (post types and taxonomies exist by now).
	 */
	public function on_init(): void {
		$this->router()->register_hooks();
		( new Sitemaps\Page_Cache( $this->registry() ) )->register_hooks();
		( new Index_Integration( $this->registry() ) )->register_hooks();
		( new Schema_Output( $this->registry(), $this->detector ) )->register_hooks();
		News_Sitemap_Provider::register_post_meta( $this->settings );
	}

	/**
	 * Settings accessor.
	 */
	public function settings(): Settings {
		return $this->settings;
	}

	/**
	 * Detector accessor.
	 */
	public function detector(): Seo_Plugin_Detector {
		return $this->detector;
	}

	/**
	 * Lazily build the provider registry.
	 */
	public function registry(): Provider_Registry {
		if ( null === $this->registry ) {
			$this->registry = new Provider_Registry();
			$this->registry->register( new News_Sitemap_Provider( $this->settings, $this->detector ) );
			$this->registry->register( new News_Article_Schema_Provider( $this->settings, $this->detector ) );
			$this->registry->collect();
		}
		return $this->registry;
	}

	/**
	 * Router accessor.
	 */
	public function router(): Router {
		if ( null === $this->router ) {
			$this->router = new Router( $this->registry() );
		}
		return $this->router;
	}
}
