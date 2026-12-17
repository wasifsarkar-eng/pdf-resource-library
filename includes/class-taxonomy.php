<?php
/**
 * Taxonomy registration.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Taxonomy {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'restrict_manage_posts', array( $this, 'admin_filter' ) );
		add_filter( 'parse_query', array( $this, 'filter_admin_query' ) );
	}

	/**
	 * Register taxonomy.
	 *
	 * @return void
	 */
	public function register(): void {
		register_taxonomy(
			'pdfr_category',
			array( 'pdf_resource' ),
			array(
				'labels'            => array(
					'name'          => __( 'PDF Categories', 'pdf-resource-library' ),
					'singular_name' => __( 'PDF Category', 'pdf-resource-library' ),
				),
				'public'            => true,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => array( 'slug' => 'pdf-category' ),
			)
		);
	}

	/**
	 * Admin dropdown.
	 *
	 * @return void
	 */
	public function admin_filter(): void {
		global $typenow;

		if ( 'pdf_resource' !== $typenow ) {
			return;
		}

		wp_dropdown_categories(
			array(
				'show_option_all' => __( 'All PDF Categories', 'pdf-resource-library' ),
				'taxonomy'        => 'pdfr_category',
				'name'            => 'pdfr_category',
				'orderby'         => 'name',
				'selected'        => isset( $_GET['pdfr_category'] ) ? absint( wp_unslash( $_GET['pdfr_category'] ) ) : 0,
				'hierarchical'    => true,
				'show_count'      => true,
				'hide_empty'      => false,
			)
		);
	}

	/**
	 * Filter admin query.
	 *
	 * @param WP_Query $query Query.
	 * @return WP_Query
	 */
	public function filter_admin_query( WP_Query $query ): WP_Query {
		global $pagenow;

		if ( ! is_admin() || 'edit.php' !== $pagenow || 'pdf_resource' !== $query->get( 'post_type' ) ) {
			return $query;
		}

		if ( empty( $_GET['pdfr_category'] ) ) {
			return $query;
		}

		$term_id = absint( wp_unslash( $_GET['pdfr_category'] ) );
		if ( $term_id ) {
			$query->set( 'tax_query', array(
				array(
					'taxonomy' => 'pdfr_category',
					'field'    => 'term_id',
					'terms'    => array( $term_id ),
				),
			) );
		}

		return $query;
	}
}
