<?php
/**
 * Activation and deactivation routines.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus;

use TitanWorks\SeoEnhancerPlus\Settings\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin lifecycle events. Rewrite rules are flushed here only, never on regular requests.
 */
final class Lifecycle {

	/**
	 * Option flag that requests a one-time rewrite flush on the next admin request.
	 */
	public const FLUSH_FLAG = 'twsep_flush_rewrite';

	/**
	 * Option storing the version whose rewrite rules were last flushed.
	 */
	public const VERSION_OPTION = 'twsep_version';

	/**
	 * Activation: register rewrite rules for enabled sitemaps, then flush once.
	 */
	public static function activate(): void {
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}
		// `init` ran before this plugin was loaded, so the router's own hooks are not registered yet.
		$router = Plugin::instance()->router();
		$router->restore_rewrite_rules();
		$router->add_rewrite_rules();
		add_filter( 'rewrite_rules_array', array( $router, 'prepend_rules' ), 999 );
		flush_rewrite_rules( false );
		delete_option( self::FLUSH_FLAG );
		update_option( self::VERSION_OPTION, TWSEP_VERSION );
		Compat\Seo_Index_Cache::clear();
	}

	/**
	 * Deactivation: drop our rules by flushing without them registered.
	 */
	public static function deactivate(): void {
		Plugin::instance()->router()->remove_rewrite_rules();
		flush_rewrite_rules( false );
		Sitemaps\Cache::bump();
		Compat\Seo_Index_Cache::clear();
	}

	/**
	 * Flush once if a settings change or a plugin update (which skips the activation hook) requires it.
	 */
	public static function maybe_flush(): void {
		if ( get_option( self::FLUSH_FLAG ) || TWSEP_VERSION !== get_option( self::VERSION_OPTION ) ) {
			delete_option( self::FLUSH_FLAG );
			update_option( self::VERSION_OPTION, TWSEP_VERSION );
			flush_rewrite_rules( false );
			Compat\Seo_Index_Cache::clear();
		}
	}
}
