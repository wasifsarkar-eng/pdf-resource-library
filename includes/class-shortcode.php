<?php
/**
 * Frontend shortcode renderer.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Shortcode {

	/**
	 * Settings.
	 *
	 * @var PDFR_Settings
	 */
	private PDFR_Settings $settings;

	/**
	 * Assets.
	 *
	 * @var PDFR_Assets
	 */
	private PDFR_Assets $assets;

	/**
	 * Tracker.
	 *
	 * @var PDFR_Download_Tracker
	 */
	private PDFR_Download_Tracker $tracker;

	/**
	 * Constructor.
	 *
	 * @param PDFR_Settings         $settings Settings.
	 * @param PDFR_Assets           $assets Assets.
	 * @param PDFR_Download_Tracker $tracker Tracker.
	 */
	public function __construct( PDFR_Settings $settings, PDFR_Assets $assets, PDFR_Download_Tracker $tracker ) {
		$this->settings = $settings;
		$this->assets   = $assets;
		$this->tracker  = $tracker;

		add_shortcode( 'pdf_resource_library', array( $this, 'render' ) );
	}

	/**
	 * Render shortcode.
	 *
	 * @param array<string,string> $atts Attributes.
	 * @return string
	 */
	public function render( array $atts = array() ): string {
		$this->assets->require_frontend_assets();

		$instance = wp_unique_id( 'pdfr-library-' );
		$args     = $this->normalized_args( $atts );
		$paged    = isset( $_GET[ $instance . '_page' ] ) ? absint( wp_unslash( $_GET[ $instance . '_page' ] ) ) : 1;
		$args['paged']       = max( 1, $paged );
		$args['instance_id'] = $instance;

		return $this->render_instance( $instance, $args );
	}

	/**
	 * Normalize attributes.
	 *
	 * @param array<string,string> $atts Attributes.
	 * @return array<string,mixed>
	 */
	public function normalized_args( array $atts ): array {
		$settings = $this->settings->get();
		$args     = shortcode_atts(
			array(
				'posts_per_page' => (string) $settings['default_posts_per_page'],
				'columns'        => (string) $settings['default_columns'],
				'category'       => '',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'show_excerpt'   => $settings['show_excerpt'],
				'show_category'  => $settings['show_category'],
				'show_date'      => $settings['show_date'],
				'show_filters'   => $settings['enable_category_filters'],
				'pagination'     => 'yes' === $settings['enable_ajax_pagination'] ? 'ajax' : 'standard',
			),
			$atts,
			'pdf_resource_library'
		);

		$args['posts_per_page'] = max( 1, absint( $args['posts_per_page'] ) );
		$args['columns']        = in_array( (int) $args['columns'], array( 3, 4 ), true ) ? (int) $args['columns'] : 4;
		$args['orderby']        = in_array( $args['orderby'], array( 'date', 'title', 'menu_order' ), true ) ? $args['orderby'] : 'date';
		$args['order']          = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
		$args['paged']          = max( 1, (int) ( $args['paged'] ?? 1 ) );

		return $args;
	}

	/**
	 * Render one grid instance.
	 *
	 * @param string              $instance_id Instance id.
	 * @param array<string,mixed> $args Query args.
	 * @return string
	 */
	public function render_instance( string $instance_id, array $args ): string {
		$query_args = array(
			'post_type'           => 'pdf_resource',
			'post_status'         => 'publish',
			'posts_per_page'      => $args['posts_per_page'],
			'paged'               => $args['paged'],
			'orderby'             => $args['orderby'],
			'order'               => $args['order'],
			'ignore_sticky_posts' => true,
		);

		if ( ! empty( $args['category'] ) ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'pdfr_category',
					'field'    => is_numeric( $args['category'] ) ? 'term_id' : 'slug',
					'terms'    => array( $args['category'] ),
				),
			);
		}

		$query_args = apply_filters( 'pdfr_resource_query_args', $query_args, $args, $instance_id );
		$query      = new WP_Query( $query_args );

		ob_start();

		do_action( 'pdfr_before_resource_grid', $instance_id, $args );
		?>
		<div class="pdfr-library" id="<?php echo esc_attr( $instance_id ); ?>" data-instance-id="<?php echo esc_attr( $instance_id ); ?>" data-columns="<?php echo esc_attr( (string) $args['columns'] ); ?>" data-pagination="<?php echo esc_attr( (string) $args['pagination'] ); ?>" data-query="<?php echo esc_attr( wp_json_encode( $args ) ); ?>">
			<?php if ( 'yes' === $args['show_filters'] ) : ?>
				<?php $this->render_filters( $args ); ?>
			<?php endif; ?>
			<div class="pdfr-live-region screen-reader-text" aria-live="polite"></div>
			<div class="pdfr-grid-wrap">
				<?php $this->render_grid( $query, $args, $instance_id ); ?>
			</div>
			<?php
			// The modal contains intentionally rendered form controls. Every dynamic
			// value is escaped in render_modal(), so do not send it through the
			// post-content KSES filter which can remove those controls.
			echo $this->render_modal( $instance_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</div>
		<?php
		do_action( 'pdfr_after_resource_grid', $instance_id, $args );
		wp_reset_postdata();

		return (string) ob_get_clean();
	}

	/**
	 * Render filters.
	 *
	 * @param array<string,mixed> $args Args.
	 * @return void
	 */
	private function render_filters( array $args ): void {
		$terms = get_terms(
			array(
				'taxonomy'   => 'pdfr_category',
				'hide_empty' => true,
			)
		);
		?>
		<div class="pdfr-toolbar">
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Filter by category', 'pdf-resource-library' ); ?></span>
				<select class="pdfr-filter-category">
					<option value=""><?php esc_html_e( 'All categories', 'pdf-resource-library' ); ?></option>
					<?php foreach ( $terms as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $args['category'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Sort resources', 'pdf-resource-library' ); ?></span>
				<select class="pdfr-filter-orderby">
					<option value="date" <?php selected( $args['orderby'], 'date' ); ?>><?php esc_html_e( 'Newest first', 'pdf-resource-library' ); ?></option>
					<option value="title" <?php selected( $args['orderby'], 'title' ); ?>><?php esc_html_e( 'Title', 'pdf-resource-library' ); ?></option>
					<option value="menu_order" <?php selected( $args['orderby'], 'menu_order' ); ?>><?php esc_html_e( 'Menu order', 'pdf-resource-library' ); ?></option>
				</select>
			</label>
		</div>
		<?php
	}

	/**
	 * Render grid and pagination.
	 *
	 * @param WP_Query            $query Query.
	 * @param array<string,mixed> $args Args.
	 * @return void
	 */
	private function render_grid( WP_Query $query, array $args, string $instance_id ): void {
		if ( ! $query->have_posts() ) {
			echo '<div class="pdfr-empty">' . esc_html__( 'No PDF Resources found.', 'pdf-resource-library' ) . '</div>';
			return;
		}

		echo '<div class="pdfr-grid pdfr-columns-' . esc_attr( (string) $args['columns'] ) . '">';
		while ( $query->have_posts() ) {
			$query->the_post();
			$this->render_card( get_post(), $args );
		}
		echo '</div>';

		$this->render_pagination( $query, $args, $instance_id );
	}

	/**
	 * Render one card.
	 *
	 * @param WP_Post             $post Post.
	 * @param array<string,mixed> $args Args.
	 * @return void
	 */
	private function render_card( WP_Post $post, array $args ): void {
		$resource_id = $post->ID;
		$pdf_url     = apply_filters( 'pdfr_pdf_url', (string) get_post_meta( $resource_id, '_pdfr_pdf_url', true ), $resource_id );
		$image       = has_post_thumbnail( $resource_id ) ? get_the_post_thumbnail( $resource_id, 'medium_large', array( 'class' => 'pdfr-card-image', 'loading' => 'lazy' ) ) : '<img class="pdfr-card-image" src="' . esc_url( (string) $this->settings->get_setting( 'default_placeholder_image' ) ) . '" alt="' . esc_attr__( 'Placeholder image', 'pdf-resource-library' ) . '" loading="lazy" />';
		$permalink   = get_permalink( $resource_id );
		$description = wp_trim_words( wp_strip_all_tags( get_the_excerpt( $resource_id ) ?: $post->post_content ), 28 );
		$terms       = get_the_terms( $resource_id, 'pdfr_category' );
		$term_name   = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
		$classes     = apply_filters( 'pdfr_card_classes', array( 'pdfr-card' ), $resource_id );
		ob_start();
		?>
		<article class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<a class="pdfr-card-surface <?php echo $pdf_url ? 'pdfr-card-trigger' : 'pdfr-card-unavailable'; ?>" href="<?php echo esc_url( $permalink ); ?>" data-resource-id="<?php echo esc_attr( (string) $resource_id ); ?>" data-title="<?php echo esc_attr( get_the_title( $resource_id ) ); ?>" data-description="<?php echo esc_attr( $description ); ?>" data-thumbnail="<?php echo esc_attr( get_the_post_thumbnail_url( $resource_id, 'medium_large' ) ?: '' ); ?>">
				<span class="pdfr-card-media"><?php echo wp_kses_post( $image ); ?></span>
				<span class="pdfr-card-body">
					<span class="pdfr-card-title"><?php echo esc_html( get_the_title( $resource_id ) ); ?></span>
					<?php if ( 'yes' === $args['show_category'] && $term_name ) : ?>
						<span class="pdfr-card-category"><?php echo esc_html( $term_name ); ?></span>
					<?php endif; ?>
					<?php if ( 'yes' === $args['show_excerpt'] ) : ?>
						<span class="pdfr-card-excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $resource_id ) ) ); ?></span>
					<?php endif; ?>
					<?php if ( 'yes' === $args['show_date'] ) : ?>
						<span class="pdfr-card-date"><?php echo esc_html( get_the_date( '', $resource_id ) ); ?></span>
					<?php endif; ?>
					<?php if ( $pdf_url ) : ?>
						<span class="pdfr-card-open-label"><?php esc_html_e( 'Open resource', 'pdf-resource-library' ); ?><span aria-hidden="true">&#8594;</span></span>
					<?php endif; ?>
				</span>
			</a>
		</article>
		<?php
		$html = (string) ob_get_clean();
		echo wp_kses_post( apply_filters( 'pdfr_card_html', $html, $resource_id, $args ) );
	}

	/**
	 * Render pagination.
	 *
	 * @param WP_Query            $query Query.
	 * @param array<string,mixed> $args Args.
	 * @return void
	 */
	private function render_pagination( WP_Query $query, array $args, string $instance_id ): void {
		if ( $query->max_num_pages <= 1 ) {
			return;
		}

		$current = max( 1, (int) $args['paged'] );
		$links   = paginate_links(
			array(
				'base'      => esc_url_raw( add_query_arg( $instance_id . '_page', '%#%' ) ),
				'format'    => '',
				'current'   => $current,
				'total'     => (int) $query->max_num_pages,
				'type'      => 'array',
				'prev_text' => __( 'Previous', 'pdf-resource-library' ),
				'next_text' => __( 'Next', 'pdf-resource-library' ),
			)
		);

		if ( empty( $links ) ) {
			return;
		}

		echo '<nav class="pdfr-pagination" aria-label="' . esc_attr__( 'PDF Resource pagination', 'pdf-resource-library' ) . '">';
		foreach ( $links as $link ) {
			$label = wp_strip_all_tags( $link );
			if ( false !== strpos( $link, 'current' ) ) {
				echo '<span class="page-numbers current">' . esc_html( $label ) . '</span>';
			} else {
				preg_match( '/' . preg_quote( $instance_id . '_page', '/' ) . '=(\d+)/', $link, $matches );
				$page = isset( $matches[1] ) ? (int) $matches[1] : 1;
				if ( 'ajax' === $args['pagination'] ) {
					echo '<button type="button" class="page-numbers pdfr-page-trigger" data-page="' . esc_attr( (string) $page ) . '">' . esc_html( $label ) . '</button>';
				} else {
					echo '<a class="page-numbers" href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a>';
				}
			}
		}
		echo '</nav>';
	}

	/**
	 * Render modal.
	 *
	 * @param string $instance_id Instance id.
	 * @return string
	 */
	private function render_modal( string $instance_id ): string {
		$settings = $this->settings->get();

		ob_start();
		?>
		<div class="pdfr-modal" hidden aria-hidden="true" data-instance-modal="<?php echo esc_attr( $instance_id ); ?>">
			<div class="pdfr-modal-overlay"></div>
			<div class="pdfr-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-title">
				<button type="button" class="pdfr-modal-close" aria-label="<?php esc_attr_e( 'Close popup', 'pdf-resource-library' ); ?>">&times;</button>
				<div class="pdfr-modal-content">
					<h2 id="<?php echo esc_attr( $instance_id ); ?>-title"><?php echo esc_html( (string) apply_filters( 'pdfr_popup_content', $settings['popup_heading'], 'heading' ) ); ?></h2>
					<p class="pdfr-modal-description"><?php echo esc_html( (string) apply_filters( 'pdfr_popup_content', $settings['popup_description'], 'description' ) ); ?></p>
					<div class="pdfr-resource-preview">
						<div class="pdfr-modal-thumb" hidden><img alt="" /></div>
						<div class="pdfr-resource-preview-copy">
							<p class="pdfr-resource-preview-label"><?php esc_html_e( 'Selected resource', 'pdf-resource-library' ); ?></p>
							<h3 class="pdfr-modal-resource"></h3>
							<p class="pdfr-modal-resource-description"></p>
						</div>
					</div>
					<div class="pdfr-modal-message" aria-live="polite"></div>
					<form class="pdfr-modal-form">
						<input type="hidden" name="resource_id" value="" />
						<input type="text" class="pdfr-honeypot" name="company" value="" tabindex="-1" autocomplete="off" />
						<label class="pdfr-field">
							<span><?php echo esc_html( $settings['email_field_label'] ); ?></span>
							<input type="email" name="email" autocomplete="email" placeholder="<?php esc_attr_e( 'you@example.com', 'pdf-resource-library' ); ?>" aria-describedby="<?php echo esc_attr( $instance_id ); ?>-email-help" />
						</label>
						<p id="<?php echo esc_attr( $instance_id ); ?>-email-help" class="pdfr-email-help"><?php esc_html_e( 'Enter your email to receive this resource, or continue without one.', 'pdf-resource-library' ); ?></p>
						<input type="hidden" name="source_page" value="<?php echo esc_url( home_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ) ); ?>" />
						<input type="hidden" name="source_post_id" value="<?php echo esc_attr( (string) get_queried_object_id() ); ?>" />
						<div class="pdfr-modal-actions">
							<button type="submit" class="button button-primary pdfr-download-action" data-skip-label="<?php echo esc_attr( $settings['skip_button_text'] ); ?>" data-submit-label="<?php echo esc_attr( $settings['submit_button_text'] ); ?>"><?php echo esc_html( $settings['skip_button_text'] ); ?></button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
