<?php
/**
 * Plugin Name: Multi Point Map
 * Description: Elementor widget to add a Leaflet map with multiple markers. Point data comes from widget repeater (title, lat, lng, description, icon).
 * Version: 1.0.0
 * Author: ASRAFUL ISLAM
 * Author URI: https://asraful.com.bd
 * License: GPL2+
 * Text Domain: multi-point-map
 * Domain Path: /languages
 * GitHub Plugin URI: https://github.com/AsrafulDev/multi-point-map
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MPM_VERSION', '1.0.0' );
define( 'MPM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MPM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MPM_PLUGIN_FILE', __FILE__ );
define( 'MPM_ASSETS_URL', MPM_PLUGIN_URL . 'assets/' );

final class MPM {

    /**
     * Constructor
     */ 

    public function __construct() {
        // Check if Elementor is active
        if ( ! $this->mpm_check_elementor_active() ) {
            return;
        }
        // Initialize plugin
        add_action( 'init', [ $this, 'mpm_init' ] );
    }

    /**
     * Check Elementor is active
     */
    public function mpm_check_elementor_active() {
        if ( ! did_action( 'elementor/loaded' ) ) {
            add_action( 'admin_notices', function() {
                ?>
                <div class="notice notice-error">
                    <p><?php esc_html_e( 'Multi Point Map requires Elementor to be installed and activated.', 'multi-point-map' ); ?></p>
                </div>
                <?php
            } );
            return false;
        }
    }
    /**
     * initialize the plugin
     * @return void
     * 
     */
    public function mpm_init() {
        // Load text domain for translations
        load_plugin_textdomain( 'multi-point-map', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
        // Enqueue assets
        add_action( 'wp_enqueue_scripts', [ $this, 'mpm_enqueue_assets' ] );
        // Register Elementor widget
        add_action( 'elementor/widgets/register', [ $this, 'mpm_register_elementor_widget' ] );
    }

    /**
     * Enqueue front-end assets (Leaflet)
     */
    public function mpm_enqueue_assets() {
        // Leaflet CSS & JS (from CDN)
        wp_register_style( 'mpm-leaflet-css', MPM_ASSETS_URL . 'leaflet.css', [], '1.7.1' );
        wp_register_script( 'mpm-leaflet-js', MPM_ASSETS_URL . 'leaflet.js', [], '1.7.1', true );

        // Some small CSS for popup content
        wp_register_style( 'mpm-style', false );
        wp_add_inline_style( 'mpm-style', "
        .mpm-map { width: 100%; height: 450px; }
        .mpm-popup-title { font-weight: bold; margin:0; font-size: 16px; color:#e71313; }
        .mpm-popup-desc { margin-top:6px; font-size:14px; color:#222; }
        .mpm-marker-icon { display:block; max-width:120px; height:auto; margin-top:6px; }
        " );
    }

    /**
     * Register Elementor widget
     */
    public function mpm_register_elementor_widget() {
        // Load widget class only when Elementor loads widgets
        add_action( 'elementor/widgets/register', function( $widgets_manager ) {
            require_once( MPM_PLUGIN_DIR . '/widgets/mpmap.php' );
            // Register widget with Elementor
            $widgets_manager->register( new MPM_Multi_Point_Map_Widget() );
        } );
    }

}
new MPM();
