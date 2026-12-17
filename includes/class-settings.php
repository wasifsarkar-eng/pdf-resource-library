<?php
/**
 * Admin settings and pages.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Settings {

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
	 * @param PDFR_Subscriber_Repository $repository Repository.
	 * @param PDFR_Download_Tracker      $tracker Tracker.
	 */
	public function __construct( PDFR_Subscriber_Repository $repository, PDFR_Download_Tracker $tracker ) {
		$this->repository = $repository;
		$this->tracker    = $tracker;

		add_action( 'admin_menu', array( $this, 'menus' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_pdfr_export_csv', array( $this, 'export_csv' ) );
		add_action( 'admin_post_pdfr_delete_subscribers', array( $this, 'handle_delete' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'default_posts_per_page'     => 12,
			'default_columns'            => 4,
			'default_image_ratio'        => '4:3',
			'show_excerpt'               => 'yes',
			'show_category'              => 'yes',
			'show_date'                  => 'yes',
			'default_placeholder_image'  => PDFR_PLUGIN_URL . 'assets/images/placeholder.svg',
			'enable_category_filters'    => 'yes',
			'enable_ajax_pagination'     => 'yes',
			'popup_heading'              => __( 'Download this PDF resource', 'pdf-resource-library' ),
			'popup_description'          => __( 'Enter your email to download this resource, or skip if allowed.', 'pdf-resource-library' ),
			'email_field_label'          => __( 'Email address', 'pdf-resource-library' ),
			'skip_button_text'           => __( 'Skip and Download', 'pdf-resource-library' ),
			'submit_button_text'         => __( 'Submit and Download', 'pdf-resource-library' ),
			'success_message'            => __( 'Your download is starting.', 'pdf-resource-library' ),
			'error_message'              => __( 'The request could not be completed. Please try again.', 'pdf-resource-library' ),
			'overlay_close'              => 'yes',
			'remember_email'             => 'yes',
			'allow_skip'                 => 'yes',
			'visitor_behavior'           => 'show_popup',
			'cookie_duration_days'       => 30,
			'primary_color'              => '#b33a3a',
			'primary_hover'              => '#8f2626',
			'text_color'                 => '#1f1f1f',
			'card_background_color'      => '#ffffff',
			'border_color'               => '#dedede',
			'button_radius'              => '8',
			'prevent_duplicates'         => 'yes',
			'store_anonymous_downloads'  => 'yes',
			'store_ip_address'           => 'no',
			'store_user_agent'           => 'no',
			'data_retention_days'        => 365,
			'delete_data_on_uninstall'   => 'no',
		);
	}

	/**
	 * Get settings.
	 *
	 * @return array<string,mixed>
	 */
	public function get(): array {
		return wp_parse_args( get_option( PDFR_OPTION_KEY, array() ), self::defaults() );
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public function get_setting( string $key ) {
		$settings = $this->get();

		return $settings[ $key ] ?? null;
	}

	/**
	 * Admin menus.
	 *
	 * @return void
	 */
	public function menus(): void {
		add_submenu_page(
			'edit.php?post_type=pdf_resource',
			__( 'Mailing List', 'pdf-resource-library' ),
			__( 'Mailing List', 'pdf-resource-library' ),
			'manage_options',
			'pdfr-mailing-list',
			array( $this, 'render_mailing_list' )
		);

		add_submenu_page(
			'edit.php?post_type=pdf_resource',
			__( 'Reports', 'pdf-resource-library' ),
			__( 'Reports', 'pdf-resource-library' ),
			'manage_options',
			'pdfr-reports',
			array( $this, 'render_reports' )
		);

		add_submenu_page(
			'edit.php?post_type=pdf_resource',
			__( 'Settings', 'pdf-resource-library' ),
			__( 'Settings', 'pdf-resource-library' ),
			'manage_options',
			'pdfr-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Register settings API.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting( 'pdfr_settings_group', PDFR_OPTION_KEY, array( $this, 'sanitize_settings' ) );

		$sections = array(
			'display' => __( 'Display Settings', 'pdf-resource-library' ),
			'popup'   => __( 'Popup Settings', 'pdf-resource-library' ),
			'styling' => __( 'Styling Settings', 'pdf-resource-library' ),
			'data'    => __( 'Data Settings', 'pdf-resource-library' ),
		);

		foreach ( $sections as $id => $title ) {
			add_settings_section( 'pdfr_section_' . $id, $title, '__return_empty_string', 'pdfr-settings' );
		}

		$fields = $this->fields();
		foreach ( $fields as $field ) {
			add_settings_field(
				$field['key'],
				$field['label'],
				array( $this, 'render_field' ),
				'pdfr-settings',
				'pdfr_section_' . $field['section'],
				$field
			);
		}
	}

	/**
	 * Field config.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function fields(): array {
		return array(
			array( 'section' => 'display', 'key' => 'default_posts_per_page', 'label' => __( 'Default posts per page', 'pdf-resource-library' ), 'type' => 'number' ),
			array( 'section' => 'display', 'key' => 'default_columns', 'label' => __( 'Default columns', 'pdf-resource-library' ), 'type' => 'number' ),
			array( 'section' => 'display', 'key' => 'default_image_ratio', 'label' => __( 'Default image ratio', 'pdf-resource-library' ), 'type' => 'text' ),
			array( 'section' => 'display', 'key' => 'show_excerpt', 'label' => __( 'Show excerpts', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'display', 'key' => 'show_category', 'label' => __( 'Show categories', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'display', 'key' => 'show_date', 'label' => __( 'Show dates', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'display', 'key' => 'default_placeholder_image', 'label' => __( 'Placeholder image URL', 'pdf-resource-library' ), 'type' => 'url' ),
			array( 'section' => 'display', 'key' => 'enable_category_filters', 'label' => __( 'Enable category filters', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'display', 'key' => 'enable_ajax_pagination', 'label' => __( 'Enable AJAX pagination', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'popup', 'key' => 'popup_heading', 'label' => __( 'Popup heading', 'pdf-resource-library' ), 'type' => 'text' ),
			array( 'section' => 'popup', 'key' => 'popup_description', 'label' => __( 'Popup description', 'pdf-resource-library' ), 'type' => 'textarea' ),
			array( 'section' => 'popup', 'key' => 'email_field_label', 'label' => __( 'Email field label', 'pdf-resource-library' ), 'type' => 'text' ),
			array( 'section' => 'popup', 'key' => 'skip_button_text', 'label' => __( 'Skip button text', 'pdf-resource-library' ), 'type' => 'text' ),
			array( 'section' => 'popup', 'key' => 'submit_button_text', 'label' => __( 'Submit button text', 'pdf-resource-library' ), 'type' => 'text' ),
			array( 'section' => 'popup', 'key' => 'success_message', 'label' => __( 'Success message', 'pdf-resource-library' ), 'type' => 'text' ),
			array( 'section' => 'popup', 'key' => 'error_message', 'label' => __( 'Error message', 'pdf-resource-library' ), 'type' => 'text' ),
			array( 'section' => 'popup', 'key' => 'overlay_close', 'label' => __( 'Close popup on overlay click', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'popup', 'key' => 'remember_email', 'label' => __( 'Remember submitted visitors', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'popup', 'key' => 'allow_skip', 'label' => __( 'Allow skipping email capture', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'popup', 'key' => 'visitor_behavior', 'label' => __( 'Returning visitor behavior', 'pdf-resource-library' ), 'type' => 'select', 'options' => array( 'show_popup' => __( 'Show popup again', 'pdf-resource-library' ), 'skip_email' => __( 'Show popup but skip email', 'pdf-resource-library' ), 'direct_download' => __( 'Download immediately', 'pdf-resource-library' ) ) ),
			array( 'section' => 'popup', 'key' => 'cookie_duration_days', 'label' => __( 'Visitor cookie duration (days)', 'pdf-resource-library' ), 'type' => 'number' ),
			array( 'section' => 'styling', 'key' => 'primary_color', 'label' => __( 'Primary color', 'pdf-resource-library' ), 'type' => 'color' ),
			array( 'section' => 'styling', 'key' => 'primary_hover', 'label' => __( 'Hover color', 'pdf-resource-library' ), 'type' => 'color' ),
			array( 'section' => 'styling', 'key' => 'text_color', 'label' => __( 'Text color', 'pdf-resource-library' ), 'type' => 'color' ),
			array( 'section' => 'styling', 'key' => 'card_background_color', 'label' => __( 'Card background color', 'pdf-resource-library' ), 'type' => 'color' ),
			array( 'section' => 'styling', 'key' => 'border_color', 'label' => __( 'Border color', 'pdf-resource-library' ), 'type' => 'color' ),
			array( 'section' => 'styling', 'key' => 'button_radius', 'label' => __( 'Button border radius', 'pdf-resource-library' ), 'type' => 'number' ),
			array( 'section' => 'data', 'key' => 'prevent_duplicates', 'label' => __( 'Prevent duplicate email/resource pairs', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'data', 'key' => 'store_anonymous_downloads', 'label' => __( 'Store anonymous download events', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'data', 'key' => 'store_ip_address', 'label' => __( 'Store IP address', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'data', 'key' => 'store_user_agent', 'label' => __( 'Store user agent', 'pdf-resource-library' ), 'type' => 'checkbox' ),
			array( 'section' => 'data', 'key' => 'data_retention_days', 'label' => __( 'Data retention period (days)', 'pdf-resource-library' ), 'type' => 'number' ),
			array( 'section' => 'data', 'key' => 'delete_data_on_uninstall', 'label' => __( 'Delete plugin data on uninstall', 'pdf-resource-library' ), 'type' => 'checkbox' ),
		);
	}

	/**
	 * Render a field.
	 *
	 * @param array<string,mixed> $field Field.
	 * @return void
	 */
	public function render_field( array $field ): void {
		$settings = $this->get();
		$key      = $field['key'];
		$value    = $settings[ $key ] ?? '';
		$name     = PDFR_OPTION_KEY . '[' . $key . ']';

		switch ( $field['type'] ) {
			case 'checkbox':
				?>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="yes" <?php checked( 'yes', $value ); ?> /> <?php esc_html_e( 'Enabled', 'pdf-resource-library' ); ?></label>
				<?php
				break;
			case 'textarea':
				printf( '<textarea class="large-text" rows="4" name="%1$s">%2$s</textarea>', esc_attr( $name ), esc_textarea( (string) $value ) );
				break;
			case 'select':
				echo '<select name="' . esc_attr( $name ) . '">';
				foreach ( $field['options'] as $option_value => $label ) {
					echo '<option value="' . esc_attr( $option_value ) . '" ' . selected( $value, $option_value, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			default:
				printf( '<input class="regular-text" type="%1$s" name="%2$s" value="%3$s" />', esc_attr( $field['type'] ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
		}
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>
	 */
	public function sanitize_settings( array $input ): array {
		$defaults = self::defaults();
		$output   = array();

		foreach ( $defaults as $key => $default ) {
			$value = $input[ $key ] ?? '';

			if ( is_numeric( $default ) ) {
				$output[ $key ] = max( 0, (int) $value );
			} elseif ( false !== strpos( $key, 'color' ) ) {
				$output[ $key ] = sanitize_hex_color( (string) $value ) ?: $default;
			} elseif ( in_array( $key, array( 'default_placeholder_image' ), true ) ) {
				$output[ $key ] = esc_url_raw( (string) $value );
			} elseif ( in_array( $value, array( 'yes', 'show_popup', 'skip_email', 'direct_download' ), true ) ) {
				$output[ $key ] = $value;
			} else {
				$output[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		foreach ( array( 'show_excerpt', 'show_category', 'show_date', 'enable_category_filters', 'enable_ajax_pagination', 'overlay_close', 'remember_email', 'allow_skip', 'prevent_duplicates', 'store_anonymous_downloads', 'store_ip_address', 'store_user_agent', 'delete_data_on_uninstall' ) as $checkbox ) {
			$output[ $checkbox ] = isset( $input[ $checkbox ] ) ? 'yes' : 'no';
		}

		return $output;
	}

	/**
	 * Settings page.
	 *
	 * @return void
	 */
	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'pdf-resource-library' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PDF Resource Library Settings', 'pdf-resource-library' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'pdfr_settings_group' );
				do_settings_sections( 'pdfr-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Mailing list page.
	 *
	 * @return void
	 */
	public function render_mailing_list(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'pdf-resource-library' ) );
		}

		$args   = array(
			'search'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'resource_id' => isset( $_GET['resource_id'] ) ? absint( wp_unslash( $_GET['resource_id'] ) ) : 0,
			'category'    => isset( $_GET['category_id'] ) ? absint( wp_unslash( $_GET['category_id'] ) ) : 0,
			'date_from'   => isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '',
			'date_to'     => isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '',
			'orderby'     => isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'submitted_at',
			'order'       => isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : 'DESC',
			'paged'       => isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1,
			'per_page'    => 20,
		);
		$result = $this->repository->query( $args );
		$total  = $result['total'];
		$items  = $result['items'];
		$pages  = (int) ceil( $total / 20 );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PDF Resource Mailing List', 'pdf-resource-library' ); ?></h1>
			<form method="get" class="pdfr-admin-filters">
				<input type="hidden" name="post_type" value="pdf_resource" />
				<input type="hidden" name="page" value="pdfr-mailing-list" />
				<input type="search" name="s" value="<?php echo esc_attr( $args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search email address', 'pdf-resource-library' ); ?>" />
				<?php
				$resources = get_posts(
					array(
						'post_type'      => 'pdf_resource',
						'post_status'    => 'publish',
						'numberposts'    => -1,
						'orderby'        => 'title',
						'order'          => 'ASC',
					)
				);
				echo '<select name="resource_id">';
				echo '<option value="0">' . esc_html__( 'All resources', 'pdf-resource-library' ) . '</option>';
				foreach ( $resources as $resource ) {
					echo '<option value="' . esc_attr( (string) $resource->ID ) . '" ' . selected( $args['resource_id'], $resource->ID, false ) . '>' . esc_html( get_the_title( $resource ) ) . '</option>';
				}
				echo '</select>';
				wp_dropdown_categories(
					array(
						'taxonomy'         => 'pdfr_category',
						'name'             => 'category_id',
						'show_option_all'  => __( 'All categories', 'pdf-resource-library' ),
						'hide_empty'       => false,
						'selected'         => $args['category'],
					)
				);
				echo '<input type="date" name="date_from" value="' . esc_attr( $args['date_from'] ) . '" />';
				echo '<input type="date" name="date_to" value="' . esc_attr( $args['date_to'] ) . '" />';
				submit_button( __( 'Filter', 'pdf-resource-library' ), 'secondary', '', false );
				$export_url = add_query_arg(
					array(
						'action'      => 'pdfr_export_csv',
						's'           => $args['search'],
						'resource_id' => $args['resource_id'],
						'category_id' => $args['category'],
						'date_from'   => $args['date_from'],
						'date_to'     => $args['date_to'],
						'orderby'     => $args['orderby'],
						'order'       => $args['order'],
					),
					admin_url( 'admin-post.php' )
				);
				echo '<a class="button" href="' . esc_url( wp_nonce_url( $export_url, 'pdfr_export_csv' ) ) . '">' . esc_html__( 'Export Filtered CSV', 'pdf-resource-library' ) . '</a>';
				echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pdfr_export_csv' ), 'pdfr_export_csv' ) ) . '">' . esc_html__( 'Export All CSV', 'pdf-resource-library' ) . '</a>';
				?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'pdfr_delete_subscribers' ); ?>
				<input type="hidden" name="action" value="pdfr_delete_subscribers" />
				<table class="widefat striped">
					<thead>
						<tr>
							<td><input type="checkbox" class="pdfr-select-all" /></td>
							<th><?php esc_html_e( 'Email', 'pdf-resource-library' ); ?></th>
							<th><?php esc_html_e( 'PDF Resource', 'pdf-resource-library' ); ?></th>
							<th><?php esc_html_e( 'Submission date', 'pdf-resource-library' ); ?></th>
							<th><?php esc_html_e( 'Source post', 'pdf-resource-library' ); ?></th>
							<th><?php esc_html_e( 'Count', 'pdf-resource-library' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $items ) ) : ?>
							<tr><td colspan="6"><?php esc_html_e( 'No subscribers found.', 'pdf-resource-library' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $items as $item ) : ?>
								<?php $source_post_id = absint( $item['source_post_id'] ?? 0 ); ?>
								<tr>
									<td><input type="checkbox" name="subscriber_ids[]" value="<?php echo esc_attr( (string) $item['id'] ); ?>" /></td>
									<td><?php echo esc_html( (string) $item['email'] ); ?></td>
									<td><?php echo esc_html( (string) $item['resource_title'] ); ?></td>
									<td><?php echo esc_html( (string) $item['submitted_at'] ); ?></td>
									<td>
										<?php if ( $source_post_id && get_post( $source_post_id ) ) : ?>
											<a href="<?php echo esc_url( get_edit_post_link( $source_post_id ) ); ?>"><?php echo esc_html( get_the_title( $source_post_id ) ); ?></a>
										<?php else : ?>
											<?php echo esc_html( (string) $item['source_page_url'] ); ?>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( (string) $item['submission_count'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
				<?php submit_button( __( 'Delete Selected', 'pdf-resource-library' ), 'delete' ); ?>
			</form>

			<?php
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg( 'paged', '%#%' ),
							'current'   => $args['paged'],
							'total'     => $pages,
							'prev_text' => __( 'Previous', 'pdf-resource-library' ),
							'next_text' => __( 'Next', 'pdf-resource-library' ),
						)
					)
				);
				echo '</div></div>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Delete selected subscribers.
	 *
	 * @return void
	 */
	public function handle_delete(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'pdf-resource-library' ) );
		}

		check_admin_referer( 'pdfr_delete_subscribers' );

		$ids = isset( $_POST['subscriber_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['subscriber_ids'] ) ) : array();
		$this->repository->delete_many( $ids );

		wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=pdf_resource&page=pdfr-mailing-list' ) );
		exit;
	}

	/**
	 * Export CSV.
	 *
	 * @return void
	 */
	public function export_csv(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export data.', 'pdf-resource-library' ) );
		}

		check_admin_referer( 'pdfr_export_csv' );

		$result = $this->repository->query(
			array(
				'search'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
				'resource_id' => isset( $_GET['resource_id'] ) ? absint( wp_unslash( $_GET['resource_id'] ) ) : 0,
				'category'    => isset( $_GET['category_id'] ) ? absint( wp_unslash( $_GET['category_id'] ) ) : 0,
				'date_from'   => isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '',
				'date_to'     => isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '',
				'orderby'     => isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'submitted_at',
				'order'       => isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : 'DESC',
				'paged'       => 1,
				'per_page'    => 5000,
			)
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=pdfr-subscribers-' . gmdate( 'Ymd-His' ) . '.csv' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array( 'Email', 'Resource', 'Submitted at', 'Source post', 'Source URL', 'Count' ) );

		foreach ( $result['items'] as $item ) {
			fputcsv(
				$output,
				array_map(
					array( $this, 'safe_csv_value' ),
					array(
						(string) $item['email'],
						(string) $item['resource_title'],
						(string) $item['submitted_at'],
						! empty( $item['source_post_id'] ) ? get_the_title( (int) $item['source_post_id'] ) : '',
						(string) $item['source_page_url'],
						(string) $item['submission_count'],
					)
				)
			);
		}

		fclose( $output );
		exit;
	}

	/**
	 * Prevent formula injection.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private function safe_csv_value( string $value ): string {
		if ( preg_match( '/^[=\+\-@]/', $value ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * Reports screen.
	 *
	 * @return void
	 */
	public function render_reports(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'pdf-resource-library' ) );
		}

		$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to   = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$report    = $this->tracker->report_summary( $date_from, $date_to );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PDF Resource Reports', 'pdf-resource-library' ); ?></h1>
			<form method="get">
				<input type="hidden" name="post_type" value="pdf_resource" />
				<input type="hidden" name="page" value="pdfr-reports" />
				<input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" />
				<input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" />
				<?php submit_button( __( 'Filter', 'pdf-resource-library' ), 'secondary', '', false ); ?>
			</form>
			<div class="pdfr-report-grid">
				<div class="pdfr-report-card"><strong><?php esc_html_e( 'Total popup actions', 'pdf-resource-library' ); ?></strong><span><?php echo esc_html( (string) $report['total'] ); ?></span></div>
				<div class="pdfr-report-card"><strong><?php esc_html_e( 'Email submissions', 'pdf-resource-library' ); ?></strong><span><?php echo esc_html( (string) $report['submitted'] ); ?></span></div>
				<div class="pdfr-report-card"><strong><?php esc_html_e( 'Skipped downloads', 'pdf-resource-library' ); ?></strong><span><?php echo esc_html( (string) $report['skipped'] ); ?></span></div>
				<div class="pdfr-report-card"><strong><?php esc_html_e( 'Conversion rate', 'pdf-resource-library' ); ?></strong><span><?php echo esc_html( (string) $report['conversion'] ); ?>%</span></div>
			</div>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Top resource', 'pdf-resource-library' ); ?></th><th><?php esc_html_e( 'Downloads', 'pdf-resource-library' ); ?></th></tr></thead>
				<tbody>
					<?php if ( empty( $report['top_resources'] ) ) : ?>
						<tr><td colspan="2"><?php esc_html_e( 'No download data found.', 'pdf-resource-library' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $report['top_resources'] as $row ) : ?>
							<tr>
								<td><?php echo esc_html( get_the_title( (int) $row['resource_id'] ) ); ?></td>
								<td><?php echo esc_html( (string) $row['total'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
