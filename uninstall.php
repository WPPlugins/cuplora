<?php
/**
 * Removes plugin data when the plugin is deleted from the Plugins screen.
 *
 * @package Cuplora
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'cuplora_settings' );
delete_option( 'cuplora_db_version' );
delete_option( 'cuplora_setup_done' );
delete_option( 'cuplora_page_id' );
delete_option( 'cuplora_activation_redirect' );
delete_option( 'cuplora_seen_live' );
wp_clear_scheduled_hook( 'cuplora_cleanup' );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own analytics table on uninstall.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'cuplora_events' ) );
delete_transient( 'cuplora_catalog' );
delete_metadata( 'user', 0, 'cuplora_dismissed_wc_notice', '', true );

foreach ( array( 'type', 'flavor', 'strength', 'caffeine', 'brew' ) as $cuplora_key ) {
	delete_post_meta_by_key( '_cuplora_' . $cuplora_key );
}

// Recommendation and rate-limit transients expire on their own within hours.
