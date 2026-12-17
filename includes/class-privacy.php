<?php
/**
 * Privacy exports and guide text.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Privacy {

	/**
	 * Repository.
	 *
	 * @var PDFR_Subscriber_Repository
	 */
	private PDFR_Subscriber_Repository $repository;

	/**
	 * Constructor.
	 *
	 * @param PDFR_Subscriber_Repository $repository Repository.
	 */
	public function __construct( PDFR_Subscriber_Repository $repository ) {
		$this->repository = $repository;

		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Register privacy exporters and policy text.
	 *
	 * @return void
	 */
	public function register(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				__( 'PDF Resource Library', 'pdf-resource-library' ),
				wp_kses_post( '<p>' . __( 'This site stores PDF resource download requests, including the submitted email address, selected resource, consent choice, and submission date.', 'pdf-resource-library' ) . '</p>' )
			);
		}

		add_filter(
			'wp_privacy_personal_data_exporters',
			function( array $exporters ): array {
				$exporters['pdf-resource-library'] = array(
					'exporter_friendly_name' => __( 'PDF Resource Library', 'pdf-resource-library' ),
					'callback'               => array( $this, 'export' ),
				);
				return $exporters;
			}
		);

		add_filter(
			'wp_privacy_personal_data_erasers',
			function( array $erasers ): array {
				$erasers['pdf-resource-library'] = array(
					'eraser_friendly_name' => __( 'PDF Resource Library', 'pdf-resource-library' ),
					'callback'             => array( $this, 'erase' ),
				);
				return $erasers;
			}
		);
	}

	/**
	 * Export personal data.
	 *
	 * @param string $email Email.
	 * @return array<string,mixed>
	 */
	public function export( string $email ): array {
		$rows  = $this->repository->find_by_email( $email );
		$data  = array();

		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'    => 'pdfr_downloads',
				'group_label' => __( 'PDF Resource Downloads', 'pdf-resource-library' ),
				'item_id'     => 'pdfr-subscriber-' . $row['id'],
				'data'        => array(
					array( 'name' => __( 'Email', 'pdf-resource-library' ), 'value' => $row['email'] ),
					array( 'name' => __( 'First name', 'pdf-resource-library' ), 'value' => $row['first_name'] ),
					array( 'name' => __( 'Resource', 'pdf-resource-library' ), 'value' => $row['resource_title'] ),
					array( 'name' => __( 'Consent', 'pdf-resource-library' ), 'value' => $row['consent_status'] ? __( 'Yes', 'pdf-resource-library' ) : __( 'No', 'pdf-resource-library' ) ),
					array( 'name' => __( 'Submitted at', 'pdf-resource-library' ), 'value' => $row['submitted_at'] ),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erase personal data.
	 *
	 * @param string $email Email.
	 * @return array<string,mixed>
	 */
	public function erase( string $email ): array {
		$count = $this->repository->erase_by_email( $email );

		return array(
			'items_removed'  => $count > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
