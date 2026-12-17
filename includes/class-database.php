<?php
/**
 * Database installer and helpers.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Database {

	/**
	 * Subscribers table.
	 *
	 * @return string
	 */
	public function subscribers_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'pdf_resource_subscribers';
	}

	/**
	 * Downloads table.
	 *
	 * @return string
	 */
	public function downloads_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'pdf_resource_downloads';
	}

	/**
	 * Install or upgrade schema.
	 *
	 * @return void
	 */
	public function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$subscribers     = $this->subscribers_table();
		$downloads       = $this->downloads_table();

		$sql_subscribers = "CREATE TABLE {$subscribers} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			first_name varchar(100) DEFAULT '' NOT NULL,
			resource_id bigint(20) unsigned NOT NULL,
			resource_title varchar(255) DEFAULT '' NOT NULL,
			pdf_url text NOT NULL,
			submitted_at datetime NOT NULL,
			ip_address varchar(100) DEFAULT '' NOT NULL,
			user_agent text NULL,
			consent_status tinyint(1) unsigned DEFAULT 0 NOT NULL,
			consent_text text NULL,
			source_page_url text NULL,
			source_post_id bigint(20) unsigned DEFAULT 0 NOT NULL,
			referrer_url text NULL,
			submission_status varchar(30) DEFAULT 'submitted' NOT NULL,
			submission_count bigint(20) unsigned DEFAULT 1 NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email_resource (email,resource_id),
			KEY resource_id (resource_id),
			KEY source_post_id (source_post_id),
			KEY submitted_at (submitted_at),
			KEY email (email)
		) {$charset_collate};";

		$sql_downloads = "CREATE TABLE {$downloads} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			resource_id bigint(20) unsigned NOT NULL,
			subscriber_id bigint(20) unsigned DEFAULT 0 NOT NULL,
			submission_type varchar(20) DEFAULT 'skip' NOT NULL,
			source_page_url text NULL,
			referrer_url text NULL,
			downloaded_at datetime NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY resource_id (resource_id),
			KEY subscriber_id (subscriber_id),
			KEY downloaded_at (downloaded_at),
			KEY submission_type (submission_type)
		) {$charset_collate};";

		dbDelta( $sql_subscribers );
		dbDelta( $sql_downloads );

		update_option( 'pdfr_schema_version', PDFR_SCHEMA_VERSION );
		if ( ! get_option( PDFR_OPTION_KEY ) ) {
			add_option( PDFR_OPTION_KEY, PDFR_Settings::defaults() );
		}
	}
}
