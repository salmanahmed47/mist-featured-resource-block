<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Use Elementor controls.
use Elementor\Controls_Manager;

class MIST_FRB_Elementor_Widget extends \Elementor\Widget_Base {

    /**
     * Widget slug (unique ID).
     */
    public function get_name() {
        return 'mist_featured_resource';
    }

    /**
     * Widget label in Elementor.
     */
    public function get_title() {
        return __( 'Featured Resource Block', 'mist-frb' );
    }

    /**
     * Icon in Elementor panel.
     */
    public function get_icon() {
        return 'eicon-post-list';
    }

    /**
     * Category in Elementor panel.
     */
    public function get_categories() {
        // For now use default 'general' category.
        return array( 'general' );
    }

    /**
     * Register widget controls.
     */
    protected function register_controls() {

        $this->start_controls_section(
            'section_content',
            array(
                'label' => __( 'Content', 'mist-frb' ),
            )
        );

        // Build options for the Resource selector.
        $resource_options = array();
        $resources        = get_posts(
            array(
                'post_type'      => 'mist_resource',
                'posts_per_page' => 50,
                'post_status'    => 'publish',
                'orderby'        => 'title',
                'order'          => 'ASC',
            )
        );

        if ( ! empty( $resources ) && ! is_wp_error( $resources ) ) {
            foreach ( $resources as $resource ) {
                $resource_options[ $resource->ID ] = $resource->post_title;
            }
        }

        $this->add_control(
            'resource_id',
            array(
                'label'       => __( 'Select Resource', 'mist-frb' ),
                'type'        => Controls_Manager::SELECT,
                'options'     => $resource_options,
                'label_block' => true,
                'description' => __( 'Choose which Resource to feature.', 'mist-frb' ),
            )
        );

        $this->add_control(
            'layout_style',
            array(
                'label'   => __( 'Layout Style', 'mist-frb' ),
                'type'    => Controls_Manager::SELECT,
                'options' => array(
                    'card'    => __( 'Card', 'mist-frb' ),
                    'minimal' => __( 'Minimal', 'mist-frb' ),
                ),
                'default' => 'card',
            )
        );

        $this->add_control(
            'button_text',
            array(
                'label'       => __( 'Button Text', 'mist-frb' ),
                'type'        => Controls_Manager::TEXT,
                'default'     => __( 'Learn more', 'mist-frb' ),
                'placeholder' => __( 'Learn more', 'mist-frb' ),
            )
        );

        $this->add_control(
            'gradient_background',
            array(
                'label'        => __( 'Gradient Background', 'mist-frb' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __( 'Yes', 'mist-frb' ),
                'label_off'    => __( 'No', 'mist-frb' ),
                'return_value' => 'yes',
                'default'      => '',
            )
        );

        $this->add_control(
            'image_size',
            array(
                'label'   => __( 'Image Size', 'mist-frb' ),
                'type'    => Controls_Manager::SELECT,
                'options' => array(
                    'thumbnail' => __( 'Thumbnail', 'mist-frb' ),
                    'medium'    => __( 'Medium', 'mist-frb' ),
                    'large'     => __( 'Large', 'mist-frb' ),
                    'full'      => __( 'Full', 'mist-frb' ),
                ),
                'default' => 'medium',
            )
        );

        $this->end_controls_section();
    }

    /**
     * Frontend output.
     */
    protected function render() {
        $settings    = $this->get_settings_for_display();
        $resource_id = ! empty( $settings['resource_id'] ) ? (int) $settings['resource_id'] : 0;

        if ( ! $resource_id ) {
            echo '<div class="mist-frb-notice">';
            echo esc_html__( 'Please select a Resource in the widget settings.', 'mist-frb' );
            echo '</div>';
            return;
        }

        $post = get_post( $resource_id );

        if ( ! $post || 'mist_resource' !== $post->post_type ) {
            echo '<div class="mist-frb-notice">';
            echo esc_html__( 'Selected Resource is not available.', 'mist-frb' );
            echo '</div>';
            return;
        }

        $title        = get_the_title( $post );
        $excerpt      = $post->post_excerpt ? $post->post_excerpt : wp_trim_words( $post->post_content, 25 );
        $resource_url = get_post_meta( $resource_id, '_mist_resource_url', true );
        $image_size   = ! empty( $settings['image_size'] ) ? $settings['image_size'] : 'medium';
        $layout       = ! empty( $settings['layout_style'] ) ? $settings['layout_style'] : 'card';
        $button_text  = ! empty( $settings['button_text'] ) ? $settings['button_text'] : '';
        $has_gradient = ( isset( $settings['gradient_background'] ) && 'yes' === $settings['gradient_background'] );

        $image_html = get_the_post_thumbnail(
            $resource_id,
            $image_size,
            array(
                'class' => 'mist-frb-image',
                'alt'   => esc_attr( $title ),
            )
        );

        $wrapper_classes   = array( 'mist-frb', 'mist-frb--' . $layout );
        if ( $has_gradient ) {
            $wrapper_classes[] = 'mist-frb--gradient';
        }
        $wrapper_class_str = implode( ' ', array_map( 'sanitize_html_class', $wrapper_classes ) );

        // Print a small CSS block once (for demo/assignment purposes).
        static $printed_style = false;
        if ( ! $printed_style ) {
            $printed_style = true;
            ?>
            <style>
                .mist-frb {
                    border-radius: 12px;
                    padding: 16px;
                    border: 1px solid #e2e8f0;
                    background: #ffffff;
                    display: flex;
                    gap: 16px;
                    align-items: flex-start;
                }
                .mist-frb--gradient {
                    background: linear-gradient(135deg, #f5f7ff, #e0f4ff);
                }
                .mist-frb .mist-frb-image {
                    border-radius: 10px;
                    max-width: 160px;
                    height: auto;
                    object-fit: cover;
                    flex-shrink: 0;
                }
                .mist-frb-content {
                    flex: 1;
                }
                .mist-frb-title {
                    font-size: 1.1rem;
                    font-weight: 600;
                    margin: 0 0 8px;
                }
                .mist-frb-excerpt {
                    margin: 0 0 12px;
                    color: #4a5568;
                }
                .mist-frb-button {
                    display: inline-block;
                    padding: 8px 14px;
                    border-radius: 999px;
                    font-size: 0.9rem;
                    text-decoration: none;
                    background: #2563eb;
                    color: #ffffff;
                    font-weight: 500;
                }
                .mist-frb-button:hover {
                    background: #1d4ed8;
                }
                .mist-frb--minimal {
                    border-radius: 0;
                    border-left: 3px solid #2563eb;
                    padding: 10px 14px;
                    background: #f9fafb;
                    display: block;
                }
                .mist-frb--minimal .mist-frb-image {
                    display: none;
                }
                .mist-frb--minimal .mist-frb-title {
                    margin-bottom: 4px;
                }
                .mist-frb--minimal .mist-frb-button {
                    padding: 0;
                    background: none;
                    color: #2563eb;
                    border-radius: 0;
                }
                .mist-frb-notice {
                    padding: 10px 12px;
                    border-radius: 6px;
                    background: #fef3c7;
                    color: #92400e;
                    font-size: 0.9rem;
                }
            </style>
            <?php
        }

        ?>
        <div class="<?php echo esc_attr( $wrapper_class_str ); ?>">
            <?php if ( 'card' === $layout && $image_html ) : ?>
                <div class="mist-frb-image-wrap">
                    <?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            <?php endif; ?>

            <div class="mist-frb-content">
                <?php if ( $title ) : ?>
                    <h3 class="mist-frb-title">
                        <?php echo esc_html( $title ); ?>
                    </h3>
                <?php endif; ?>

                <?php if ( $excerpt ) : ?>
                    <div class="mist-frb-excerpt">
                        <?php echo esc_html( $excerpt ); ?>
                    </div>
                <?php endif; ?>

                <?php if ( $resource_url && $button_text ) : ?>
                    <a class="mist-frb-button" href="<?php echo esc_url( $resource_url ); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo esc_html( $button_text ); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
