<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MIST_FRB_Elementor {

    /**
     * Hook Elementor widgets registration.
     */
    public static function init() {
        // When Elementor is registering widgets, call our method.
        add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
    }

    /**
     * Register our custom widgets.
     *
     * @param \Elementor\Widgets_Manager $widgets_manager
     */
    public static function register_widgets( $widgets_manager ) {

        // Include the widget class file.
        require_once MIST_FRB_PLUGIN_PATH . 'includes/elementor/class-mist-frb-elementor-widget.php';

        // Register the widget instance.
        $widgets_manager->register( new \MIST_FRB_Elementor_Widget() );
    }
}
