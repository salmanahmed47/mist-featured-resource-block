<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MIST_FRB_Plugin {

    /**
     * Single instance.
     *
     * @var MIST_FRB_Plugin|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return MIST_FRB_Plugin
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        // Load dependencies.
        require_once MIST_FRB_PLUGIN_PATH . 'includes/class-mist-frb-cpt.php';
        require_once MIST_FRB_PLUGIN_PATH . 'includes/class-mist-frb-elementor.php';
        require_once MIST_FRB_PLUGIN_PATH . 'includes/class-mist-frb-settings.php';
        require_once MIST_FRB_PLUGIN_PATH . 'includes/class-mist-frb-sync.php';

        // Hooks.
        add_action( 'init', array( $this, 'register_post_types' ) );

        // Elementor integration (widget registration hook).
        MIST_FRB_Elementor::init();

        // Admin settings.
        MIST_FRB_Settings::init();

        // Sync (cron + API).
        MIST_FRB_Sync::init();
    }

    /**
     * Register custom post types.
     */
    public function register_post_types() {
        MIST_FRB_CPT::register();
    }
}
