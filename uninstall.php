<?php
/**
 * Removes New Post Alerts data when the plugin is deleted, but only if
 * "Delete all data when the plugin is deleted" is switched on.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! get_option( 'afpp_delete_data' ) ) {
	return;
}

global $wpdb;
foreach ( array( 'afpp_queue', 'afpp_broadcasts', 'afpp_subscribers' ) as $afpp_table ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $afpp_table ) ); // phpcs:ignore WordPress.DB
}
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'afpp\\_%'" ); // phpcs:ignore WordPress.DB
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_afpp\\_%'" ); // phpcs:ignore WordPress.DB
wp_clear_scheduled_hook( 'afpp_process_queue' );
