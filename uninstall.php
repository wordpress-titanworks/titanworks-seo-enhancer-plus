<?php
/**
 * Uninstall: remove every option and transient the plugin created.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove plugin data for the current site.
 */
function twsep_uninstall_site(): void {
	global $wpdb;

	delete_option( 'twsep_settings' );
	delete_option( 'twsep_cache_version' );
	delete_option( 'twsep_flush_rewrite' );
	delete_option( 'twsep_version' );
	delete_post_meta_by_key( '_twsep_news_exclude' );

	// Sitemap transients use hashed keys, so remove them by prefix.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
	$names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( '_transient_twsep_sm_' ) . '%'
		)
	);
	foreach ( $names as $name ) {
		delete_transient( substr( (string) $name, strlen( '_transient_' ) ) );
	}

	// Our rewrite rules are no longer registered at this point; regenerate without them.
	flush_rewrite_rules( false );
}

if ( is_multisite() ) {
	$twsep_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $twsep_site_ids as $twsep_site_id ) {
		switch_to_blog( (int) $twsep_site_id );
		twsep_uninstall_site();
		restore_current_blog();
	}
} else {
	twsep_uninstall_site();
}
