<?php
/**
 * Uninstall handler.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'pdfr_settings', array() );

if ( empty( $settings['delete_data_on_uninstall'] ) || 'yes' !== $settings['delete_data_on_uninstall'] ) {
	return;
}

global $wpdb;

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}pdf_resource_subscribers" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}pdf_resource_downloads" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

delete_option( 'pdfr_settings' );
delete_option( 'pdfr_schema_version' );
