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
	 * Activation: register rewrite rules for enabled sitemaps, then flush once.
	 */
	public static function activate(): void {
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}
		Plugin::instance()->router()->add_rewrite_rules();
		flush_rewrite_rules( false );
		delete_option( self::FLUSH_FLAG );
	}

	/**
	 * Deactivation: drop our rules by flushing without them registered.
	 */
	public static function deactivate(): void {
		Plugin::instance()->router()->remove_rewrite_rules();
		flush_rewrite_rules( false );
		Sitemaps\Cache::bump();
	}

	/**
	 * Flush once if a settings change requested it.
	 */
	public static function maybe_flush(): void {
		if ( get_option( self::FLUSH_FLAG ) ) {
			delete_option( self::FLUSH_FLAG );
			flush_rewrite_rules( false );
		}
	}
}
