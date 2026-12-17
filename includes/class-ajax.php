<?php
/**
 * AJAX endpoints.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Ajax {

	/**
	 * Settings.
	 *
	 * @var PDFR_Settings
	 */
	private PDFR_Settings $settings;

	/**
	 * Shortcode.
	 *
	 * @var PDFR_Shortcode
	 */
	private PDFR_Shortcode $shortcode;

	/**
	 * Repository.
	 *
	 * @var PDFR_Subscriber_Repository
	 */
	private PDFR_Subscriber_Repository $repository;

	/**
	 * Tracker.
	 *
	 * @var PDFR_Download_Tracker
	 */
	private PDFR_Download_Tracker $tracker;

	/**
	 * Constructor.
	 *
	 * @param PDFR_Settings              $settings Settings.
	 * @param PDFR_Shortcode             $shortcode Shortcode.
	 * @param PDFR_Subscriber_Repository $repository Repository.
	 * @param PDFR_Download_Tracker      $tracker Tracker.
	 */
	public function __construct( PDFR_Settings $settings, PDFR_Shortcode $shortcode, PDFR_Subscriber_Repository $repository, PDFR_Download_Tracker $tracker ) {
		$this->settings   = $settings;
		$this->shortcode  = $shortcode;
		$this->repository = $repository;
		$this->tracker    = $tracker;

		add_action( 'wp_ajax_pdfr_paginate_resources', array( $this, 'paginate' ) );
		add_action( 'wp_ajax_nopriv_pdfr_paginate_resources', array( $this, 'paginate' ) );
		add_action( 'wp_ajax_pdfr_submit_download', array( $this, 'submit_download' ) );
		add_action( 'wp_ajax_nopriv_pdfr_submit_download', array( $this, 'submit_download' ) );
		add_action( 'wp_ajax_pdfr_skip_download', array( $this, 'skip_download' ) );
		add_action( 'wp_ajax_nopriv_pdfr_skip_download', array( $this, 'skip_download' ) );
	}

	/**
	 * AJAX pagination.
	 *
	 * @return void
	 */
	public function paginate(): void {
		$this->verify_nonce();

		$instance_id = sanitize_text_field( wp_unslash( $_POST['instance_id'] ?? '' ) );
		$args        = json_decode( wp_unslash( $_POST['query'] ?? '{}' ), true );

		if ( ! is_array( $args ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'pdf-resource-library' ) ), 400 );
		}

		$args['paged']       = max( 1, absint( wp_unslash( $_POST['page'] ?? 1 ) ) );
		$args['category']    = sanitize_text_field( wp_unslash( $_POST['category'] ?? ( $args['category'] ?? '' ) ) );
		$args['orderby']     = sanitize_text_field( wp_unslash( $_POST['orderby'] ?? ( $args['orderby'] ?? 'date' ) ) );
		$args['instance_id'] = $instance_id;

		wp_send_json_success(
			array(
				'html' => $this->shortcode->render_instance( $instance_id, $this->shortcode->normalized_args( $args ) ),
			)
		);
	}

	/**
	 * Submit and download.
	 *
	 * @return void
	 */
	public function submit_download(): void {
		$this->verify_nonce();

		$resource_id = absint( wp_unslash( $_POST['resource_id'] ?? 0 ) );
		$email       = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$honeypot    = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );

		if ( $honeypot ) {
			wp_send_json_error( array( 'message' => __( 'Spam check failed.', 'pdf-resource-library' ) ), 400 );
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'pdf-resource-library' ) ), 422 );
		}

		$pdf_url = $this->resource_pdf_url( $resource_id );
		if ( ! $pdf_url ) {
			wp_send_json_error( array( 'message' => __( 'PDF unavailable.', 'pdf-resource-library' ) ), 404 );
		}

		if ( $this->is_rate_limited( $resource_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please wait a moment before trying again.', 'pdf-resource-library' ) ), 429 );
		}

		$settings = $this->settings->get();
		$source_post_id = absint( wp_unslash( $_POST['source_post_id'] ?? 0 ) );
		$source_page_url = esc_url_raw( wp_unslash( $_POST['source_page'] ?? '' ) );
		if ( $source_post_id && 'publish' === get_post_status( $source_post_id ) ) {
			$source_page_url = (string) get_permalink( $source_post_id );
		} else {
			$source_post_id = 0;
		}
		$data     = array(
			'email'          => $email,
			'first_name'     => '',
			'resource_id'    => $resource_id,
			'resource_title' => get_the_title( $resource_id ),
			'pdf_url'        => $pdf_url,
			'ip_address'     => 'yes' === $settings['store_ip_address'] ? $this->visitor_ip() : '',
			'user_agent'     => 'yes' === $settings['store_user_agent'] ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) : '',
			'consent_status' => 0,
			'consent_text'   => '',
			'source_page_url'=> $source_page_url,
			'source_post_id' => $source_post_id,
			'referrer_url'   => esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) ),
		);

		$result = $this->repository->upsert( $data, 'yes' !== $settings['prevent_duplicates'] );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		$subscriber_id = (int) $result['id'];
		$this->tracker->record( $resource_id, $subscriber_id, 'submit', $data['source_page_url'], $data['referrer_url'] );
		do_action( 'pdfr_before_pdf_open', $resource_id, $subscriber_id );

		wp_send_json_success(
			array(
				'message'        => $result['is_duplicate'] ? __( 'You already requested this resource. Your download is starting.', 'pdf-resource-library' ) : (string) $settings['success_message'],
				'pdfUrl'         => $pdf_url,
				'rememberVisitor'=> 'yes' === $settings['remember_email'],
			)
		);
	}

	/**
	 * Skip download.
	 *
	 * @return void
	 */
	public function skip_download(): void {
		$this->verify_nonce();

		$resource_id = absint( wp_unslash( $_POST['resource_id'] ?? 0 ) );
		$pdf_url     = $this->resource_pdf_url( $resource_id );
		$settings    = $this->settings->get();

		if ( ! $pdf_url ) {
			wp_send_json_error( array( 'message' => __( 'PDF unavailable.', 'pdf-resource-library' ) ), 404 );
		}

		if ( 'yes' === $settings['store_anonymous_downloads'] ) {
			$this->tracker->record(
				$resource_id,
				0,
				'skip',
				esc_url_raw( wp_unslash( $_POST['source_page'] ?? '' ) ),
				esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) )
			);
		}

		wp_send_json_success(
			array(
				'message'        => __( 'Your download is starting.', 'pdf-resource-library' ),
				'pdfUrl'         => $pdf_url,
				'rememberVisitor'=> false,
			)
		);
	}

	/**
	 * Verify request nonce.
	 *
	 * @return void
	 */
	private function verify_nonce(): void {
		check_ajax_referer( 'pdfr_frontend', 'nonce' );
	}

	/**
	 * Get secure PDF URL.
	 *
	 * @param int $resource_id Resource id.
	 * @return string
	 */
	private function resource_pdf_url( int $resource_id ): string {
		if ( 'pdf_resource' !== get_post_type( $resource_id ) || 'publish' !== get_post_status( $resource_id ) ) {
			return '';
		}

		$url = (string) get_post_meta( $resource_id, '_pdfr_pdf_url', true );
		if ( ! $url || ! preg_match( '/\.pdf($|\?)/i', $url ) ) {
			return '';
		}

		$allow = apply_filters( 'pdfr_allow_download', true, $resource_id, $url );
		if ( ! $allow ) {
			return '';
		}

		return esc_url_raw( (string) apply_filters( 'pdfr_pdf_url', $url, $resource_id ) );
	}

	/**
	 * Very small rate limit.
	 *
	 * @param int $resource_id Resource id.
	 * @return bool
	 */
	private function is_rate_limited( int $resource_id ): bool {
		$key = 'pdfr_rate_' . md5( $this->visitor_ip() . ':' . $resource_id );
		if ( get_transient( $key ) ) {
			return true;
		}

		set_transient( $key, 1, 20 );

		return false;
	}

	/**
	 * Visitor IP.
	 *
	 * @return string
	 */
	private function visitor_ip(): string {
		return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	}
}
