<?php
/**
 * Plugin Name:       TitanWorks SEO Enhancer Plus
 * Plugin URI:        https://github.com/administrakt0r/titanworks-seo-enhancer-plus
 * Description:       News XML sitemap and NewsArticle structured data built on a modular dataset registry. Works standalone or alongside Rank Math and Yoast SEO.
 * Version:           1.0.3
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            TitanWorks
 * Author URI:        https://profiles.wordpress.org/titanworks/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       titanworks-seo-enhancer-plus
 * Domain Path:       /languages
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TWSEP_VERSION', '1.0.3' );
define( 'TWSEP_FILE', __FILE__ );
define( 'TWSEP_DIR', plugin_dir_path( __FILE__ ) );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'TitanWorks\\SeoEnhancerPlus\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = TWSEP_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( \TitanWorks\SeoEnhancerPlus\Lifecycle::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \TitanWorks\SeoEnhancerPlus\Lifecycle::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \TitanWorks\SeoEnhancerPlus\Plugin::class, 'boot' ) );
