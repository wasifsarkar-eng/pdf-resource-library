<?php
/**
 * Download tracking.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Download_Tracker {

	/**
	 * Database helper.
	 *
	 * @var PDFR_Database
	 */
	private PDFR_Database $database;

	/**
	 * Constructor.
	 *
	 * @param PDFR_Database $database Database.
	 */
	public function __construct( PDFR_Database $database ) {
		$this->database = $database;
	}

	/**
	 * Record event.
	 *
	 * @param int    $resource_id Resource id.
	 * @param int    $subscriber_id Subscriber id.
	 * @param string $submission_type submit|skip.
	 * @param string $source_page Source page.
	 * @param string $referrer Referrer.
	 * @return void
	 */
	public function record( int $resource_id, int $subscriber_id, string $submission_type, string $source_page, string $referrer ): void {
		global $wpdb;

		$table = $this->database->downloads_table();
		$now   = current_time( 'mysql' );

		$wpdb->insert(
			$table,
			array(
				'resource_id'      => $resource_id,
				'subscriber_id'    => $subscriber_id,
				'submission_type'  => $submission_type,
				'source_page_url'  => $source_page,
				'referrer_url'     => $referrer,
				'downloaded_at'    => $now,
				'created_at'       => $now,
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		update_post_meta( $resource_id, '_pdfr_total_downloads', $this->get_total_for_resource( $resource_id, true ) );

		do_action( 'pdfr_download_recorded', $resource_id, $subscriber_id, $submission_type );
	}

	/**
	 * Get total for one resource.
	 *
	 * @param int  $resource_id Resource id.
	 * @param bool $refresh Refresh.
	 * @return int
	 */
	public function get_total_for_resource( int $resource_id, bool $refresh = false ): int {
		if ( ! $refresh ) {
			$cached = get_post_meta( $resource_id, '_pdfr_total_downloads', true );
			if ( '' !== $cached ) {
				return (int) $cached;
			}
		}

		global $wpdb;
		$table = $this->database->downloads_table();

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE resource_id = %d",
				$resource_id
			)
		);
	}

	/**
	 * Report summary.
	 *
	 * @param string $from Date.
	 * @param string $to Date.
	 * @return array<string,mixed>
	 */
	public function report_summary( string $from = '', string $to = '' ): array {
		global $wpdb;

		$table = $this->database->downloads_table();
		$where = array( '1=1' );
		$args  = array();

		if ( $from ) {
			$where[] = 'DATE(downloaded_at) >= %s';
			$args[]  = $from;
		}
		if ( $to ) {
			$where[] = 'DATE(downloaded_at) <= %s';
			$args[]  = $to;
		}

		$where_sql = implode( ' AND ', $where );
		$total_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		if ( ! empty( $args ) ) {
			$total_sql = $wpdb->prepare( $total_sql, $args );
		}
		$total = (int) $wpdb->get_var( $total_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$skip_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql} AND submission_type = %s";
		$skip_sql = $wpdb->prepare( $skip_sql, array_merge( $args, array( 'skip' ) ) );
		$skipped  = (int) $wpdb->get_var( $skip_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$submit_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql} AND submission_type = %s";
		$submit_sql = $wpdb->prepare( $submit_sql, array_merge( $args, array( 'submit' ) ) );
		$submitted  = (int) $wpdb->get_var( $submit_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$top_sql = "SELECT resource_id, COUNT(*) AS total FROM {$table} WHERE {$where_sql} GROUP BY resource_id ORDER BY total DESC LIMIT 10";
		if ( ! empty( $args ) ) {
			$top_sql = $wpdb->prepare( $top_sql, $args );
		}
		$top = $wpdb->get_results( $top_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'total'          => $total,
			'skipped'        => $skipped,
			'submitted'      => $submitted,
			'conversion'     => $total > 0 ? round( ( $submitted / $total ) * 100, 2 ) : 0,
			'top_resources'  => is_array( $top ) ? $top : array(),
		);
	}
}
