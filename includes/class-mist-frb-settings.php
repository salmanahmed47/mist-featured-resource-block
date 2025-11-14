<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MIST_FRB_Settings {

    /**
     * Option names.
     */
    const OPTION_API_KEY     = 'mist_frb_api_key';
    const OPTION_ENABLE_SYNC = 'mist_frb_enable_sync';

    /**
     * Initialize hooks.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
    }

    /**
     * Add settings page under Settings menu.
     */
    public static function add_settings_page() {
        add_options_page(
            __( 'Resource Sync Settings', 'mist-frb' ),
            __( 'Resource Sync', 'mist-frb' ),
            'manage_options',
            'mist-frb-resource-sync',
            array( __CLASS__, 'render_settings_page' )
        );
    }

    /**
     * Register settings and fields.
     */
    public static function register_settings() {

        // Register options.
        register_setting(
            'mist_frb_settings_group',
            self::OPTION_API_KEY,
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '',
            )
        );

        register_setting(
            'mist_frb_settings_group',
            self::OPTION_ENABLE_SYNC,
            array(
                'type'              => 'boolean',
                'sanitize_callback' => array( __CLASS__, 'sanitize_enable_sync' ),
                'default'           => false,
            )
        );

        // Settings section.
        add_settings_section(
            'mist_frb_settings_section',
            __( 'Resource Sync Settings', 'mist-frb' ),
            array( __CLASS__, 'render_settings_section_intro' ),
            'mist-frb-resource-sync'
        );

        // API key field.
        add_settings_field(
            'mist_frb_api_key_field',
            __( 'API Key', 'mist-frb' ),
            array( __CLASS__, 'render_api_key_field' ),
            'mist-frb-resource-sync',
            'mist_frb_settings_section'
        );

        // Enable sync field.
        add_settings_field(
            'mist_frb_enable_sync_field',
            __( 'Enable Sync', 'mist-frb' ),
            array( __CLASS__, 'render_enable_sync_field' ),
            'mist-frb-resource-sync',
            'mist_frb_settings_section'
        );
    }

    /**
     * Sanitize enable sync value as boolean.
     *
     * @param mixed $value Raw value.
     * @return bool
     */
    public static function sanitize_enable_sync( $value ) {
        return (bool) $value;
    }

    /**
     * Section intro text.
     */
    public static function render_settings_section_intro() {
        echo '<p>';
        esc_html_e( 'Configure how external resources are synchronized into the Resources post type.', 'mist-frb' );
        echo '</p>';
    }

    /**
     * Render API key field.
     */
    public static function render_api_key_field() {
        $value = get_option( self::OPTION_API_KEY, '' );
        ?>
        <input
            type="text"
            name="<?php echo esc_attr( self::OPTION_API_KEY ); ?>"
            id="mist_frb_api_key"
            value="<?php echo esc_attr( $value ); ?>"
            class="regular-text"
        />
        <p class="description">
            <?php esc_html_e( 'API key used for authenticating with the external resource API.', 'mist-frb' ); ?>
        </p>
        <?php
    }

    /**
     * Render Enable Sync field.
     */
    public static function render_enable_sync_field() {
        $value = get_option( self::OPTION_ENABLE_SYNC, false );
        ?>
        <label for="mist_frb_enable_sync">
            <input
                type="checkbox"
                name="<?php echo esc_attr( self::OPTION_ENABLE_SYNC ); ?>"
                id="mist_frb_enable_sync"
                value="1"
                <?php checked( $value, true ); ?>
            />
            <?php esc_html_e( 'Enable automatic syncing of resources from the external API.', 'mist-frb' ); ?>
        </label>
        <?php
    }

    /**
     * Render the settings page.
     */
    public static function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Resource Sync Settings', 'mist-frb' ); ?></h1>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'mist_frb_settings_group' );
                do_settings_sections( 'mist-frb-resource-sync' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}
