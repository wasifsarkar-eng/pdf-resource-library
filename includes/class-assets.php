<?php
/**
 * Asset loading.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Assets {

	/**
	 * Settings.
	 *
	 * @var PDFR_Settings
	 */
	private PDFR_Settings $settings;

	/**
	 * Whether frontend assets are needed.
	 *
	 * @var bool
	 */
	private bool $enqueue_frontend = false;

	/**
	 * Constructor.
	 *
	 * @param PDFR_Settings $settings Settings.
	 */
	public function __construct( PDFR_Settings $settings ) {
		$this->settings = $settings;

		add_action( 'wp', array( $this, 'detect_frontend_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin' ) );
	}

	/**
	 * Mark frontend needed.
	 *
	 * @return void
	 */
	public function require_frontend_assets(): void {
		$this->enqueue_frontend = true;

		// Shortcodes can be rendered after wp_enqueue_scripts. Enqueue here as a
		// fallback for programmatic shortcode use (widgets, builders, and blocks).
		if ( did_action( 'wp_enqueue_scripts' ) ) {
			$this->frontend();
		}
	}

	/**
	 * Detect shortcode use before the page head is printed.
	 *
	 * @return void
	 */
	public function detect_frontend_assets(): void {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'pdf_resource_library' ) ) {
			$this->require_frontend_assets();
		}
	}

	/**
	 * Enqueue frontend.
	 *
	 * @return void
	 */
	public function frontend(): void {
		if ( ! $this->enqueue_frontend ) {
			return;
		}

		$settings = $this->settings->get();

		wp_enqueue_style(
			'pdfr-public',
			PDFR_PLUGIN_URL . 'public/css/pdf-resource-library.css',
			array(),
			PDFR_VERSION
		);
		wp_enqueue_script(
			'pdfr-public',
			PDFR_PLUGIN_URL . 'public/js/pdf-resource-library.js',
			array(),
			PDFR_VERSION,
			true
		);
		wp_localize_script(
			'pdfr-public',
			'pdfrFrontend',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'nonce'             => wp_create_nonce( 'pdfr_frontend' ),
				'settings'          => array(
					'allowSkip'      => 'yes' === $settings['allow_skip'],
					'overlayClose'   => 'yes' === $settings['overlay_close'],
					'rememberEmail'  => 'yes' === $settings['remember_email'],
					'visitorBehavior'=> $settings['visitor_behavior'],
					'cookieDays'     => (int) $settings['cookie_duration_days'],
				),
				'labels'            => array(
					'loading' => __( 'Loading resources…', 'pdf-resource-library' ),
					'error'   => __( 'Something went wrong. Please try again.', 'pdf-resource-library' ),
				),
			)
		);

		$css = ':root{--pdfr-primary-color:' . esc_attr( $settings['primary_color'] ) . ';--pdfr-primary-hover:' . esc_attr( $settings['primary_hover'] ) . ';--pdfr-text-color:' . esc_attr( $settings['text_color'] ) . ';--pdfr-background-color:' . esc_attr( $settings['card_background_color'] ) . ';--pdfr-border-color:' . esc_attr( $settings['border_color'] ) . ';--pdfr-button-radius:' . absint( $settings['button_radius'] ) . 'px;}';
		wp_add_inline_style( 'pdfr-public', $css );
	}

	/**
	 * Admin assets.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function admin( string $hook ): void {
		if ( false === strpos( $hook, 'pdf_resource' ) && false === strpos( $hook, 'pdfr-' ) ) {
			return;
		}

		wp_enqueue_style(
			'pdfr-admin',
			PDFR_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			PDFR_VERSION
		);
		wp_enqueue_script(
			'pdfr-admin-helpers',
			PDFR_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			PDFR_VERSION,
			true
		);
	}
}
