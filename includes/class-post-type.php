<?php
/**
 * Custom post type registration.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Post_Type {

	/**
	 * Tracker.
	 *
	 * @var PDFR_Download_Tracker
	 */
	private PDFR_Download_Tracker $tracker;

	/**
	 * Constructor.
	 *
	 * @param PDFR_Download_Tracker $tracker Tracker.
	 */
	public function __construct( PDFR_Download_Tracker $tracker ) {
		$this->tracker = $tracker;

		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'manage_pdf_resource_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_pdf_resource_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
	}

	/**
	 * Register post type.
	 *
	 * @return void
	 */
	public function register(): void {
		$labels = array(
			'name'               => __( 'PDF Resources', 'pdf-resource-library' ),
			'singular_name'      => __( 'PDF Resource', 'pdf-resource-library' ),
			'add_new'            => __( 'Add New', 'pdf-resource-library' ),
			'add_new_item'       => __( 'Add New PDF Resource', 'pdf-resource-library' ),
			'edit_item'          => __( 'Edit PDF Resource', 'pdf-resource-library' ),
			'new_item'           => __( 'New PDF Resource', 'pdf-resource-library' ),
			'view_item'          => __( 'View PDF Resource', 'pdf-resource-library' ),
			'search_items'       => __( 'Search PDF Resources', 'pdf-resource-library' ),
			'not_found'          => __( 'No PDF Resources found.', 'pdf-resource-library' ),
			'not_found_in_trash' => __( 'No PDF Resources found in Trash.', 'pdf-resource-library' ),
			'menu_name'          => __( 'PDF Resources', 'pdf-resource-library' ),
		);

		register_post_type(
			'pdf_resource',
			array(
				'labels'             => $labels,
				'public'             => true,
				'show_in_rest'       => true,
				'has_archive'        => true,
				'menu_icon'          => 'dashicons-media-document',
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'rewrite'            => array( 'slug' => 'pdf-resources' ),
				'taxonomies'         => array( 'pdfr_category', 'post_tag' ),
				'exclude_from_search'=> false,
			)
		);
	}

	/**
	 * Add admin columns.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public function columns( array $columns ): array {
		$columns['pdfr_pdf_url']   = __( 'PDF URL', 'pdf-resource-library' );
		$columns['pdfr_downloads'] = __( 'Downloads', 'pdf-resource-library' );

		return $columns;
	}

	/**
	 * Render custom column content.
	 *
	 * @param string $column Column key.
	 * @param int    $post_id Post id.
	 * @return void
	 */
	public function column_content( string $column, int $post_id ): void {
		if ( 'pdfr_pdf_url' === $column ) {
			$url = get_post_meta( $post_id, '_pdfr_pdf_url', true );
			echo $url ? esc_html( wp_parse_url( $url, PHP_URL_PATH ) ?: $url ) : '&mdash;';
		}

		if ( 'pdfr_downloads' === $column ) {
			echo esc_html( (string) $this->tracker->get_total_for_resource( $post_id ) );
		}
	}
}
