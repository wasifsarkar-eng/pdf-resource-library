<?php
/**
 * Meta boxes.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Meta_Boxes {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register' ) );
		add_action( 'save_post_pdf_resource', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register meta box.
	 *
	 * @return void
	 */
	public function register(): void {
		add_meta_box(
			'pdfr_pdf_url',
			__( 'PDF Resource File', 'pdf-resource-library' ),
			array( $this, 'render' ),
			'pdf_resource',
			'normal',
			'high'
		);
	}

	/**
	 * Enqueue admin media assets.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue( string $hook ): void {
		global $post_type;

		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'pdf_resource' === $post_type ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'pdfr-admin-meta',
				PDFR_PLUGIN_URL . 'admin/js/admin.js',
				array( 'jquery' ),
				PDFR_VERSION,
				true
			);
			wp_localize_script(
				'pdfr-admin-meta',
				'pdfrAdmin',
				array(
					'selectPdf' => __( 'Select PDF', 'pdf-resource-library' ),
					'usePdf'    => __( 'Use this PDF', 'pdf-resource-library' ),
				)
			);
		}
	}

	/**
	 * Render box.
	 *
	 * @param WP_Post $post Post.
	 * @return void
	 */
	public function render( WP_Post $post ): void {
		$url      = (string) get_post_meta( $post->ID, '_pdfr_pdf_url', true );
		$filename = $url ? wp_basename( wp_parse_url( $url, PHP_URL_PATH ) ?: $url ) : '';

		wp_nonce_field( 'pdfr_save_pdf_meta', 'pdfr_pdf_meta_nonce' );
		?>
		<div class="pdfr-meta-wrap">
			<p>
				<label for="pdfr_pdf_url"><strong><?php esc_html_e( 'PDF URL', 'pdf-resource-library' ); ?></strong></label>
			</p>
			<input type="url" class="widefat" id="pdfr_pdf_url" name="pdfr_pdf_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://example.com/resource.pdf" />
			<p class="description"><?php esc_html_e( 'Select a PDF from the media library or enter an external PDF URL.', 'pdf-resource-library' ); ?></p>
			<p>
				<button type="button" class="button pdfr-select-pdf"><?php esc_html_e( 'Select PDF', 'pdf-resource-library' ); ?></button>
				<button type="button" class="button pdfr-remove-pdf"><?php esc_html_e( 'Remove PDF', 'pdf-resource-library' ); ?></button>
			</p>
			<div class="pdfr-selected-file">
				<?php if ( $filename ) : ?>
					<span class="pdfr-selected-name"><?php echo esc_html( $filename ); ?></span>
				<?php else : ?>
					<span class="pdfr-selected-name"><?php esc_html_e( 'No PDF selected.', 'pdf-resource-library' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Save metadata.
	 *
	 * @param int $post_id Post id.
	 * @return void
	 */
	public function save( int $post_id ): void {
		if ( ! isset( $_POST['pdfr_pdf_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pdfr_pdf_meta_nonce'] ) ), 'pdfr_save_pdf_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$url = isset( $_POST['pdfr_pdf_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['pdfr_pdf_url'] ) ) ) : '';
		if ( $url && ! preg_match( '/\.pdf($|\?)/i', $url ) ) {
			return;
		}

		if ( $url ) {
			update_post_meta( $post_id, '_pdfr_pdf_url', $url );
		} else {
			delete_post_meta( $post_id, '_pdfr_pdf_url' );
		}
	}
}
