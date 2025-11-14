<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MIST_FRB_Sync {

    const CRON_HOOK        = 'mist_frb_sync_event';
    const CRON_INTERVAL_ID = 'mist_frb_15min';
    const TRANSIENT_KEY    = 'mist_frb_api_cache';

    // TODO: replace this with the actual endpoint from the assignment doc.
    const API_ENDPOINT     = 'https://mocki.io/v1/0c7b33d3-2996-4d7f-a009-4ef34a27c7e9';
    // const API_ENDPOINT     = 'https://jsonplaceholder.typicode.com/posts';

    /**
     * Initialize sync-related hooks.
     */
    public static function init() {
    // Custom cron interval.
    add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_interval' ) );

    // Cron event handler.
    add_action( self::CRON_HOOK, array( __CLASS__, 'handle_sync' ) );

    // Debug trigger via URL (front-end only).
    if ( ! is_admin() && isset( $_GET['mist_sync_debug'] ) ) {
        add_action( 'init', array( __CLASS__, 'debug_run' ) );
    }
}

public static function debug_run() {
    self::handle_sync( true );
}


    /**
     * Add a 15-minute cron schedule.
     *
     * @param array $schedules
     * @return array
     */
    public static function add_cron_interval( $schedules ) {
        if ( ! isset( $schedules[ self::CRON_INTERVAL_ID ] ) ) {
            $schedules[ self::CRON_INTERVAL_ID ] = array(
                'interval' => 15 * 60,
                'display'  => __( 'Every 15 minutes (MIST FRB)', 'mist-frb' ),
            );
        }

        return $schedules;
    }

    /**
     * Activation: schedule cron event.
     */
    public static function activate() {
    if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
        // Use a core interval on activation so it always succeeds.
        wp_schedule_event( time(), 'hourly', self::CRON_HOOK );
    }
}


    /**
     * Deactivation: clear cron event.
     */
    public static function deactivate() {
        $timestamp = wp_next_scheduled( self::CRON_HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::CRON_HOOK );
        }
    }

    /**
     * Handle sync when cron fires.
     */
    public static function handle_sync( $debug = false ) {

    if ( $debug ) {
        echo '<pre>MIST_FRB_Sync: starting debug sync...' . "\n";
    }

    // Respect the Enable Sync option.
    $enabled = get_option( MIST_FRB_Settings::OPTION_ENABLE_SYNC, false );

    if ( $debug ) {
        echo 'Enable Sync option: ' . var_export( $enabled, true ) . "\n";
    }

    if ( ! $enabled ) {
        if ( $debug ) {
            echo "Sync is disabled, aborting.\n</pre>";
            wp_die(); // stop here in debug mode
        }
        return;
    }

    $data = self::get_api_data();

    if ( $debug ) {
        echo 'API data type: ' . gettype( $data ) . "\n";
        echo 'API data count (if array): ' . ( is_array( $data ) ? count( $data ) : 0 ) . "\n";
    }

    if ( empty( $data ) || ! is_array( $data ) ) {
        if ( $debug ) {
            echo "No valid data received from API.\n</pre>";
            wp_die();
        }
        return;
    }

    self::sync_resources_from_data( $data );

    if ( $debug ) {
        echo "Sync completed.\n</pre>";
        wp_die();
    }
}


    /**
     * Get API data, cached in transient for 5 minutes.
     *
     * @return array
     */
    protected static function get_api_data() {
        $cached = get_transient( self::TRANSIENT_KEY );
        if ( false !== $cached ) {
            return $cached;
        }

        $api_key = get_option( MIST_FRB_Settings::OPTION_API_KEY, '' );

        $args = array(
            'timeout' => 10,
        );

        // If API key needed for headers, we’re ready.
        if ( ! empty( $api_key ) ) {
            $args['headers'] = array(
                'Authorization' => 'Bearer ' . $api_key,
            );
        }

        $response = wp_remote_get( self::API_ENDPOINT, $args );

        if ( is_wp_error( $response ) ) {
            error_log( 'MIST_FRB_Sync: API request failed: ' . $response->get_error_message() );
            return array();
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            error_log( 'MIST_FRB_Sync: Unexpected response code: ' . $code );
            return array();
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! is_array( $data ) ) {
            error_log( 'MIST_FRB_Sync: Invalid JSON structure.' );
            return array();
        }

        // Cache the raw data for 5 minutes.
        set_transient( self::TRANSIENT_KEY, $data, 5 * MINUTE_IN_SECONDS );

        return $data;
    }

    /**
     * Create or update Resources based on API data.
     *
     * Assumes each item has at least:
     *  - title
     *  - url
     *  - excerpt (optional)
     *  - id (unique external ID, optional but recommended)
     *
     * @param array $data
     */
    protected static function sync_resources_from_data( array $data ) {
        foreach ( $data as $item ) {

            if ( ! is_array( $item ) ) {
                continue;
            }

            $title       = isset( $item['title'] ) ? sanitize_text_field( $item['title'] ) : '';
            $url         = isset( $item['url'] ) ? esc_url_raw( $item['url'] ) : '';
            $excerpt_raw = isset( $item['excerpt'] ) ? wp_kses_post( $item['excerpt'] ) : '';
            $external_id = isset( $item['id'] ) ? sanitize_text_field( $item['id'] ) : '';

            if ( '' === $title ) {
                continue;
            }

            $post_id = self::find_existing_resource( $external_id, $title );

            $post_data = array(
                'post_title'   => $title,
                'post_excerpt' => $excerpt_raw,
                'post_type'    => 'mist_resource',
                'post_status'  => 'publish',
            );

            if ( $post_id ) {
                $post_data['ID'] = $post_id;
                $post_id         = wp_update_post( $post_data, true );
            } else {
                $post_id = wp_insert_post( $post_data, true );
            }

            if ( is_wp_error( $post_id ) ) {
                error_log( 'MIST_FRB_Sync: Failed to save resource: ' . $post_id->get_error_message() );
                continue;
            }

            // Save URL meta.
            if ( $url ) {
                update_post_meta( $post_id, '_mist_resource_url', $url );
            }

            // Save external ID for future matching.
            if ( $external_id ) {
                update_post_meta( $post_id, '_mist_resource_external_id', $external_id );
            }

            // Optionally store the raw item for debugging / inspection.
            update_post_meta( $post_id, '_mist_resource_raw', wp_json_encode( $item ) );
        }
    }

    /**
     * Find an existing Resource by external ID or fallback to title.
     *
     * @param string $external_id
     * @param string $title
     * @return int|null
     */
    protected static function find_existing_resource( $external_id, $title ) {
        if ( $external_id ) {
            $query = new WP_Query(
                array(
                    'post_type'      => 'mist_resource',
                    'posts_per_page' => 1,
                    'post_status'    => 'any',
                    'meta_query'     => array(
                        array(
                            'key'   => '_mist_resource_external_id',
                            'value' => $external_id,
                        ),
                    ),
                    'fields' => 'ids',
                )
            );

            if ( $query->have_posts() ) {
                return (int) $query->posts[0];
            }
        }

        // Fallback: match by exact title.
        $existing = get_page_by_title( $title, OBJECT, 'mist_resource' );
        if ( $existing ) {
            return (int) $existing->ID;
        }

        return null;
    }
}
