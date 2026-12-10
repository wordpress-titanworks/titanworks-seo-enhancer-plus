<?php
/**
 * PHPUnit bootstrap (runs inside wp-env tests-cli).
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

$twsep_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( false === $twsep_tests_dir || '' === $twsep_tests_dir ) {
	$twsep_tests_dir = '/wordpress-phpunit';
}

if ( ! file_exists( $twsep_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "WordPress test library not found in {$twsep_tests_dir}. Run tests via `npm run test:php`.\n" );
	exit( 1 );
}

$twsep_polyfills = dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills';
if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) && is_dir( $twsep_polyfills ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $twsep_polyfills );
}

require_once $twsep_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require dirname( __DIR__, 2 ) . '/titanworks-seo-enhancer-plus.php';
	}
);

require $twsep_tests_dir . '/includes/bootstrap.php';
require_once __DIR__ . '/class-test-case.php';
