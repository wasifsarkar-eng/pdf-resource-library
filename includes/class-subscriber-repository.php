<?php
/**
 * Subscriber repository.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Subscriber_Repository {

	/**
	 * Database helper.
	 *
	 * @var PDFR_Database
	 */
	private PDFR_Database $database;

	/**
	 * Constructor.
	 *
	 * @param PDFR_Database $database Database helper.
	 */
	public function __construct( PDFR_Database $database ) {
		$this->database = $database;
	}

	/**
	 * Insert or update subscriber.
	 *
	 * @param array<string,mixed> $data Data.
	 * @param bool                $allow_duplicate Allow duplicate.
	 * @return array<string,mixed>|WP_Error
	 */
	public function upsert( array $data, bool $allow_duplicate = false ) {
		global $wpdb;

		$table = $this->database->subscribers_table();
		$now   = current_time( 'mysql' );

		$data = apply_filters( 'pdfr_subscriber_data', $data, $allow_duplicate );

		if ( ! $allow_duplicate ) {
			$existing = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE email = %s AND resource_id = %d LIMIT 1",
					$data['email'],
					(int) $data['resource_id']
				),
				ARRAY_A
			);

			if ( $existing ) {
				$wpdb->update(
					$table,
					array(
						'first_name'       => (string) $data['first_name'],
						'consent_status'   => (int) $data['consent_status'],
						'consent_text'     => (string) $data['consent_text'],
						'source_page_url'  => (string) $data['source_page_url'],
						'source_post_id'   => (int) $data['source_post_id'],
						'referrer_url'     => (string) $data['referrer_url'],
						'submission_status'=> 'duplicate',
						'submission_count' => (int) $existing['submission_count'] + 1,
						'updated_at'       => $now,
					),
					array( 'id' => (int) $existing['id'] ),
					array( '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%d', '%s' ),
					array( '%d' )
				);

				return array(
					'id'         => (int) $existing['id'],
					'is_new'     => false,
					'is_duplicate' => true,
				);
			}
		}

		do_action( 'pdfr_before_subscriber_insert', $data );

		$inserted = $wpdb->insert(
			$table,
			array(
				'email'             => (string) $data['email'],
				'first_name'        => (string) $data['first_name'],
				'resource_id'       => (int) $data['resource_id'],
				'resource_title'    => (string) $data['resource_title'],
				'pdf_url'           => (string) $data['pdf_url'],
				'submitted_at'      => $now,
				'ip_address'        => (string) $data['ip_address'],
				'user_agent'        => (string) $data['user_agent'],
				'consent_status'    => (int) $data['consent_status'],
				'consent_text'      => (string) $data['consent_text'],
				'source_page_url'   => (string) $data['source_page_url'],
				'source_post_id'    => (int) $data['source_post_id'],
				'referrer_url'      => (string) $data['referrer_url'],
				'submission_status' => 'submitted',
				'created_at'        => $now,
				'updated_at'        => $now,
			),
			array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'pdfr_insert_failed', __( 'Subscriber could not be saved.', 'pdf-resource-library' ) );
		}

		$id = (int) $wpdb->insert_id;

		do_action( 'pdfr_subscriber_created', $id, $data, (int) $data['resource_id'] );

		return array(
			'id'           => $id,
			'is_new'       => true,
			'is_duplicate' => false,
		);
	}

	/**
	 * Query subscribers.
	 *
	 * @param array<string,mixed> $args Filters.
	 * @return array{items: array<int,array<string,mixed>>, total:int}
	 */
	public function query( array $args ): array {
		global $wpdb;

		$table      = $this->database->subscribers_table();
		$where      = array( '1=1' );
		$values     = array();
		$page       = max( 1, (int) ( $args['paged'] ?? 1 ) );
		$per_page   = max( 1, (int) ( $args['per_page'] ?? 20 ) );
		$offset     = ( $page - 1 ) * $per_page;
		$allowed    = array( 'email', 'resource_title', 'submitted_at' );
		$orderby    = in_array( $args['orderby'] ?? 'submitted_at', $allowed, true ) ? $args['orderby'] : 'submitted_at';
		$order      = 'ASC' === strtoupper( (string) ( $args['order'] ?? 'DESC' ) ) ? 'ASC' : 'DESC';

		if ( ! empty( $args['search'] ) ) {
			$where[]  = 'email LIKE %s';
			$values[] = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
		}

		if ( ! empty( $args['resource_id'] ) ) {
			$where[]  = 'resource_id = %d';
			$values[] = (int) $args['resource_id'];
		}

		if ( ! empty( $args['date_from'] ) ) {
			$where[]  = 'DATE(submitted_at) >= %s';
			$values[] = (string) $args['date_from'];
		}

		if ( ! empty( $args['date_to'] ) ) {
			$where[]  = 'DATE(submitted_at) <= %s';
			$values[] = (string) $args['date_to'];
		}

		if ( ! empty( $args['category'] ) ) {
			$post_ids = get_posts(
				array(
					'post_type'      => 'pdf_resource',
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'tax_query'      => array(
						array(
							'taxonomy' => 'pdfr_category',
							'field'    => 'term_id',
							'terms'    => array( (int) $args['category'] ),
						),
					),
				)
			);
			$post_ids = array_map( 'intval', $post_ids );
			if ( empty( $post_ids ) ) {
				return array( 'items' => array(), 'total' => 0 );
			}
			$where[] = 'resource_id IN (' . implode( ',', $post_ids ) . ')';
		}

		$where_sql = implode( ' AND ', $where );

		$total_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		if ( ! empty( $values ) ) {
			$total_sql = $wpdb->prepare( $total_sql, $values );
		}
		$total = (int) $wpdb->get_var( $total_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$item_values = array_merge( $values, array( $per_page, $offset ) );
		$items_sql   = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$items_sql   = $wpdb->prepare( $items_sql, $item_values );
		$items       = $wpdb->get_results( $items_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Delete subscribers.
	 *
	 * @param array<int> $ids IDs.
	 * @return void
	 */
	public function delete_many( array $ids ): void {
		global $wpdb;

		$ids = array_filter( array_map( 'absint', $ids ) );
		if ( empty( $ids ) ) {
			return;
		}

		$table = $this->database->subscribers_table();
		$wpdb->query( "DELETE FROM {$table} WHERE id IN (" . implode( ',', $ids ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Find records for privacy export.
	 *
	 * @param string $email Email.
	 * @return array<int,array<string,mixed>>
	 */
	public function find_by_email( string $email ): array {
		global $wpdb;

		$table = $this->database->subscribers_table();
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE email = %s ORDER BY submitted_at DESC",
				$email
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Erase records by email.
	 *
	 * @param string $email Email.
	 * @return int
	 */
	public function erase_by_email( string $email ): int {
		global $wpdb;

		$table = $this->database->subscribers_table();
		return (int) $wpdb->delete( $table, array( 'email' => $email ), array( '%s' ) );
	}
}
