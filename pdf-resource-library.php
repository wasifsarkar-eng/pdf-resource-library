<?php
/**
 * Plugin Name: PDF Resource Library
 * Plugin URI: https://example.com/pdf-resource-library
 * Description: Publish downloadable PDF resources with a responsive frontend library, gated download modal, subscriber capture, and download tracking.
 * Version: 1.1.4
 * Author: Muhammad Wasif
 * Text Domain: pdf-resource-library
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 8.1
 *
 * @package PDFResourceLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PDFR_VERSION', '1.1.4' );
define( 'PDFR_PLUGIN_FILE', __FILE__ );
define( 'PDFR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PDFR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PDFR_OPTION_KEY', 'pdfr_settings' );
define( 'PDFR_SCHEMA_VERSION', '1.1.4' );

require_once PDFR_PLUGIN_DIR . 'includes/class-database.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-post-type.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-taxonomy.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-meta-boxes.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-subscriber-repository.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-download-tracker.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-settings.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-assets.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-ajax.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-privacy.php';
require_once PDFR_PLUGIN_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'PDFR_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PDFR_Plugin', 'deactivate' ) );

PDFR_Plugin::get_instance();
