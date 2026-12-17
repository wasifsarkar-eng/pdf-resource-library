<?php
/**
 * Main plugin bootstrap.
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PDFR_Plugin {

	/**
	 * Instance.
	 *
	 * @var PDFR_Plugin|null
	 */
	private static ?PDFR_Plugin $instance = null;

	/**
	 * Database handler.
	 *
	 * @var PDFR_Database
	 */
	private PDFR_Database $database;

	/**
	 * Repository handler.
	 *
	 * @var PDFR_Subscriber_Repository
	 */
	private PDFR_Subscriber_Repository $repository;

	/**
	 * Tracker handler.
	 *
	 * @var PDFR_Download_Tracker
	 */
	private PDFR_Download_Tracker $tracker;

	/**
	 * Settings handler.
	 *
	 * @var PDFR_Settings
	 */
	private PDFR_Settings $settings;

	/**
	 * Assets handler.
	 *
	 * @var PDFR_Assets
	 */
	private PDFR_Assets $assets;

	/**
	 * Shortcode handler.
	 *
	 * @var PDFR_Shortcode
	 */
	private PDFR_Shortcode $shortcode;

	/**
	 * AJAX handler.
	 *
	 * @var PDFR_Ajax
	 */
	private PDFR_Ajax $ajax;

	/**
	 * Singleton.
	 *
	 * @return PDFR_Plugin
	 */
	public static function get_instance(): PDFR_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->database   = new PDFR_Database();
		$this->repository = new PDFR_Subscriber_Repository( $this->database );
		$this->tracker    = new PDFR_Download_Tracker( $this->database );
		$this->settings   = new PDFR_Settings( $this->repository, $this->tracker );
		$this->assets     = new PDFR_Assets( $this->settings );
		$this->shortcode  = new PDFR_Shortcode( $this->settings, $this->assets, $this->tracker );
		$this->ajax       = new PDFR_Ajax( $this->settings, $this->shortcode, $this->repository, $this->tracker );

		new PDFR_Post_Type( $this->tracker );
		new PDFR_Taxonomy();
		new PDFR_Meta_Boxes();
		new PDFR_Privacy( $this->repository );

		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'maybe_upgrade' ) );
	}

	/**
	 * Activation callback.
	 *
	 * @return void
	 */
	public static function activate(): void {
		$database = new PDFR_Database();

		$database->install();

		( new PDFR_Post_Type( new PDFR_Download_Tracker( $database ) ) )->register();
		( new PDFR_Taxonomy() )->register();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation callback.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'pdf-resource-library', false, dirname( plugin_basename( PDFR_PLUGIN_FILE ) ) . '/languages' );
	}

	/**
	 * Upgrade routine.
	 *
	 * @return void
	 */
	public function maybe_upgrade(): void {
		if ( get_option( 'pdfr_schema_version' ) !== PDFR_SCHEMA_VERSION ) {
			$this->database->install();
		}
	}
}
