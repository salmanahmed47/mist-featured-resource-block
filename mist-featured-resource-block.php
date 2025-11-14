<?php
/**
 * Plugin Name: MIST Featured Resource Block
 * Description: Assignment plugin for Mirasee. Adds a Resources custom post type, Elementor widget, and API sync.
 * Version: 1.0.0
 * Author: Salman Ahmed
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MIST_FRB_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'MIST_FRB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Load the main plugin class (which loads all other classes).
require_once MIST_FRB_PLUGIN_PATH . 'includes/class-mist-frb-plugin.php';
require_once MIST_FRB_PLUGIN_PATH . 'includes/class-mist-frb-sync.php';

// Activation / deactivation hooks for cron.
register_activation_hook( __FILE__, array( 'MIST_FRB_Sync', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MIST_FRB_Sync', 'deactivate' ) );

// Bootstrap the plugin.
add_action( 'plugins_loaded', function() {
    MIST_FRB_Plugin::instance();
} );
