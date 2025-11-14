<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MIST_FRB_CPT {

    /**
     * Register the "Resource" custom post type and related hooks.
     */
    public static function register() {

        $labels = array(
            'name'               => __( 'Resources', 'mist-frb' ),
            'singular_name'      => __( 'Resource', 'mist-frb' ),
            'add_new'            => __( 'Add New', 'mist-frb' ),
            'add_new_item'       => __( 'Add New Resource', 'mist-frb' ),
            'edit_item'          => __( 'Edit Resource', 'mist-frb' ),
            'new_item'           => __( 'New Resource', 'mist-frb' ),
            'view_item'          => __( 'View Resource', 'mist-frb' ),
            'search_items'       => __( 'Search Resources', 'mist-frb' ),
            'not_found'          => __( 'No resources found', 'mist-frb' ),
            'not_found_in_trash' => __( 'No resources found in Trash', 'mist-frb' ),
            'menu_name'          => __( 'Resources', 'mist-frb' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'show_in_menu'       => true,
            'show_in_rest'       => true,
            'has_archive'        => false,
            'supports'           => array( 'title', 'excerpt', 'thumbnail' ),
            'menu_position'      => 20,
            'menu_icon'          => 'dashicons-book',
        );

        register_post_type( 'mist_resource', $args );

        // Add meta box for Resource URL on the Resource edit screen.
        add_action( 'add_meta_boxes_mist_resource', array( __CLASS__, 'add_meta_box' ) );

        // Handle saving of the Resource URL meta.
        add_action( 'save_post_mist_resource', array( __CLASS__, 'save_meta' ), 10, 2 );
    }

    /**
     * Register the Resource URL meta box.
     */
    public static function add_meta_box() {
        add_meta_box(
            'mist_resource_url',
            __( 'Resource URL', 'mist-frb' ),
            array( __CLASS__, 'render_meta_box' ),
            'mist_resource',
            'normal',
            'default'
        );
    }

    /**
     * Render the Resource URL meta box field.
     *
     * @param WP_Post $post The current post object.
     */
    public static function render_meta_box( $post ) {

        // Security nonce.
        wp_nonce_field( 'mist_resource_url_nonce_action', 'mist_resource_url_nonce' );

        // Get existing value (if any).
        $value = get_post_meta( $post->ID, '_mist_resource_url', true );
        ?>
        <p>
            <label for="mist_resource_url_field">
                <?php esc_html_e( 'Enter the URL for this resource:', 'mist-frb' ); ?>
            </label>
            <br />
            <input
                type="url"
                name="mist_resource_url_field"
                id="mist_resource_url_field"
                value="<?php echo esc_attr( $value ); ?>"
                class="widefat"
                placeholder="https://example.com/resource"
            />
        </p>
        <?php
    }

    /**
     * Save the Resource URL meta value.
     *
     * @param int     $post_id The ID of the post being saved.
     * @param WP_Post $post    The post object.
     */
    public static function save_meta( $post_id, $post ) {

        // Check nonce.
        if ( ! isset( $_POST['mist_resource_url_nonce'] ) ||
             ! wp_verify_nonce( $_POST['mist_resource_url_nonce'], 'mist_resource_url_nonce_action' ) ) {
            return;
        }

        // Avoid autosave and revisions.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( 'mist_resource' !== $post->post_type ) {
            return;
        }

        // Check capabilities.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Get submitted value.
        $url = isset( $_POST['mist_resource_url_field'] )
            ? trim( wp_unslash( $_POST['mist_resource_url_field'] ) )
            : '';

        // If empty, delete meta to keep DB clean.
        if ( $url === '' ) {
            delete_post_meta( $post_id, '_mist_resource_url' );
            return;
        }

        // Sanitize URL.
        $sanitized_url = esc_url_raw( $url );

        // Save.
        update_post_meta( $post_id, '_mist_resource_url', $sanitized_url );
    }
}
