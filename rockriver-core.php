<?php
/**
 * Plugin Name: Rock River Core
 * Description: Custom content for the Rock River Outfitters site.
 * Version: 1.0
 * Author: Travis Vogel
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Stop if this file is opened directly.
}

add_action( 'init', 'rockriver_register_content' );

function rockriver_register_content() {

    // 1. Post type
    register_post_type( 'trip', array(
        'labels'       => array(
            'name'          => 'Trips',
            'singular_name' => 'Trip',
            'add_new_item'  => 'Add New Trip',
            'edit_item'     => 'Edit Trip',
            'all_items'     => 'All Trips',
        ),
        'public'       => true,
        'has_archive'  => true,
        'show_in_rest' => true,
        'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
        'rewrite'      => array( 'slug' => 'trips' ),
        'menu_icon'    => 'dashicons-location-alt',
    ) );

    // 2. Taxonomy
    register_taxonomy( 'difficulty', 'trip', array(
        'labels'            => array(
            'name'          => 'Difficulty Levels',
            'singular_name' => 'Difficulty Level',
            'add_new_item'  => 'Add New Difficulty Level',
        ),
        'hierarchical'      => false,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'rewrite'           => array( 'slug' => 'difficulty' ),
    ) );

    // 3. Custom fields (key => type, from my content model)
    $fields = array(
        'launch_site'    => 'string',
        'takeout_site'   => 'string',
        'distance_miles' => 'number',
        'paddle_time'    => 'string',
        'price'          => 'number',
        'min_age'        => 'number',
        'start_times'    => 'string',
        'season'         => 'string',
        'is_guided'      => 'boolean',
    );

    foreach ( $fields as $key => $type ) {
        $sanitize = 'sanitize_text_field';
        if ( 'number' === $type ) {
            $sanitize = 'rockriver_sanitize_number';
        } elseif ( 'boolean' === $type ) {
            $sanitize = 'rockriver_sanitize_yes_no';
        }

        register_post_meta( 'trip', $key, array(
            'type'              => $type,
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => $sanitize,
        ) );
    }
}

// Numbers like price and distance. Anything that isn't a number saves as 0.
function rockriver_sanitize_number( $value ) {
    return is_numeric( $value ) ? $value + 0 : 0;
}

// Saves is_guided as 1 or 0 so it shows up clearly in the Custom Fields panel.
function rockriver_sanitize_yes_no( $value ) {
    return rest_sanitize_boolean( $value ) ? '1' : '0';
}

// 4. Bound fields on the front end. The fields store plain numbers, so this adds
// the dollar sign and the words around them, and turns is_guided into a label.
add_filter( 'block_bindings_source_value', 'rockriver_format_trip_values', 10, 4 );

function rockriver_format_trip_values( $value, $source, $args, $block ) {
    if ( 'core/post-meta' !== $source || empty( $args['key'] ) || '' === $value || null === $value ) {
        return $value;
    }
    if ( empty( $block->context['postType'] ) || 'trip' !== $block->context['postType'] ) {
        return $value;
    }

    switch ( $args['key'] ) {
        case 'price':
            return '$' . $value . ' per person';
        case 'distance_miles':
            return $value . ' miles';
        case 'min_age':
            return 'Ages ' . $value . ' and up';
        case 'is_guided':
            return rest_sanitize_boolean( $value ) ? 'Guided trip' : 'Self-guided with shuttle';
    }

    return $value;
}

// 5. List trips from shortest to longest on the Trips archive and the difficulty pages.
add_action( 'pre_get_posts', 'rockriver_sort_trips' );

function rockriver_sort_trips( $query ) {
    if ( is_admin() || ! $query->is_main_query() ) {
        return;
    }
    if ( $query->is_post_type_archive( 'trip' ) || $query->is_tax( 'difficulty' ) ) {
        $query->set( 'meta_key', 'distance_miles' );
        $query->set( 'orderby', array( 'meta_value_num' => 'ASC', 'date' => 'ASC' ) );
    }
}

// 6. Enqueue plugin styles and script on pages that use a Rock River shortcode.
add_action( 'wp_enqueue_scripts', 'rockriver_register_assets' );

function rockriver_register_assets() {
    $css_path = plugin_dir_path( __FILE__ ) . 'assets/rockriver-core.css';
    $js_path  = plugin_dir_path( __FILE__ ) . 'assets/rockriver-core.js';

    wp_register_style(
        'rockriver-core',
        plugin_dir_url( __FILE__ ) . 'assets/rockriver-core.css',
        array(),
        file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0'
    );

    wp_register_script(
        'rockriver-core',
        plugin_dir_url( __FILE__ ) . 'assets/rockriver-core.js',
        array(),
        file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0',
        true
    );
}

// 7. Shortcode: [rockriver_trips difficulty="" limit="6"]
add_shortcode( 'rockriver_trips', 'rockriver_trips_shortcode' );

function rockriver_trips_shortcode( $atts ) {
    wp_enqueue_style( 'rockriver-core' );
    wp_enqueue_script( 'rockriver-core' );

    $atts = shortcode_atts(
        array(
            'difficulty' => '',
            'limit'      => 6,
            'filters'    => 'yes',
        ),
        $atts,
        'rockriver_trips'
    );

    $limit = max( 1, min( 24, absint( $atts['limit'] ) ) );
    $level = sanitize_title( $atts['difficulty'] );

    $query_args = array(
        'post_type'      => 'trip',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'meta_key'       => 'distance_miles',
        'orderby'        => array( 'meta_value_num' => 'ASC', 'date' => 'ASC' ),
    );

    if ( '' !== $level ) {
        $query_args['tax_query'] = array(
            array(
                'taxonomy' => 'difficulty',
                'field'    => 'slug',
                'terms'    => $level,
            ),
        );
    }

    $trips = new WP_Query( $query_args );
    if ( ! $trips->have_posts() ) {
        return '<p class="rr-notice">' . esc_html__( 'No trips are posted yet. Check back soon for this season\'s routes.', 'rockriver-core' ) . '</p>';
    }

    $terms = get_terms( array(
        'taxonomy'   => 'difficulty',
        'hide_empty' => true,
    ) );

    ob_start();
    echo '<div class="rr-trips-wrap">';

    if ( '' === $level && 'no' !== strtolower( $atts['filters'] ) && ! is_wp_error( $terms ) && ! empty( $terms ) ) {
        echo '<div class="rr-trips-controls" role="group" aria-label="' . esc_attr__( 'Filter trips by difficulty', 'rockriver-core' ) . '">';
        echo '<button type="button" class="rr-filter-btn is-active" data-level="all" aria-pressed="true">' . esc_html__( 'All trips', 'rockriver-core' ) . '</button>';
        foreach ( $terms as $term ) {
            echo '<button type="button" class="rr-filter-btn" data-level="' . esc_attr( $term->slug ) . '" aria-pressed="false">' . esc_html( $term->name ) . '</button>';
        }
        $total = (int) $trips->post_count;
        $label = 1 === $total ? '1 trip shown' : $total . ' trips shown';
        echo '<span class="rr-trips-count" aria-live="polite">' . esc_html( $label ) . '</span>';
        echo '</div>';
    }

    echo '<div class="rr-trips-grid">';

    while ( $trips->have_posts() ) {
        $trips->the_post();
        $post_id     = get_the_ID();
        $post_terms  = get_the_terms( $post_id, 'difficulty' );
        $term_slug   = ( ! is_wp_error( $post_terms ) && ! empty( $post_terms ) ) ? $post_terms[0]->slug : '';
        $term_name   = ( ! is_wp_error( $post_terms ) && ! empty( $post_terms ) ) ? $post_terms[0]->name : '';
        $distance    = get_post_meta( $post_id, 'distance_miles', true );
        $paddle_time = get_post_meta( $post_id, 'paddle_time', true );
        $launch      = get_post_meta( $post_id, 'launch_site', true );
        $takeout     = get_post_meta( $post_id, 'takeout_site', true );
        $price       = get_post_meta( $post_id, 'price', true );
        $min_age     = get_post_meta( $post_id, 'min_age', true );
        $is_guided   = get_post_meta( $post_id, 'is_guided', true );

        echo '<article class="rr-trip-card" data-level="' . esc_attr( $term_slug ) . '">';
        if ( '' !== $term_name ) {
            echo '<p class="rr-trip-level">' . esc_html( $term_name ) . '</p>';
        }
        echo '<h3 class="rr-trip-title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>';

        echo '<ul class="rr-trip-meta">';
        if ( '' !== $distance || '' !== $paddle_time ) {
            $summary = trim( ( '' !== $distance ? $distance . ' miles' : '' ) . ( '' !== $distance && '' !== $paddle_time ? ', ' : '' ) . $paddle_time );
            echo '<li>' . esc_html( $summary ) . '</li>';
        }
        if ( '' !== $launch && '' !== $takeout ) {
            echo '<li>' . esc_html( $launch . ' to ' . $takeout ) . '</li>';
        }
        $guided_label = rest_sanitize_boolean( $is_guided ) ? 'Guided trip' : 'Self-guided with shuttle';
        echo '<li>' . esc_html( $guided_label ) . '</li>';
        echo '</ul>';

        if ( '' !== $price ) {
            $price_line = '$' . $price . ' per person';
            if ( '' !== $min_age ) {
                $price_line .= ', ages ' . $min_age . ' and up';
            }
            echo '<p class="rr-trip-price">' . esc_html( $price_line ) . '</p>';
        }

        echo '<a class="rr-trip-link" href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'See trip details', 'rockriver-core' ) . '</a>';
        echo '</article>';
    }

    echo '</div></div>';
    wp_reset_postdata();

    return ob_get_clean();
}

// 8. Shortcode: [rockriver_group_form] for scout troops and team outings.
add_shortcode( 'rockriver_group_form', 'rockriver_group_form_shortcode' );

function rockriver_group_form_shortcode() {
    wp_enqueue_style( 'rockriver-core' );
    wp_enqueue_script( 'rockriver-core' );

    $notice      = '';
    $is_error    = false;
    $group_name  = '';
    $contact     = '';
    $email       = '';
    $group_size  = '';
    $target_date = '';
    $notes       = '';

    if ( isset( $_POST['rr_group_submit'] ) ) {
        $nonce = isset( $_POST['rr_group_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['rr_group_nonce'] ) ) : '';

        if ( ! wp_verify_nonce( $nonce, 'rr_group_request' ) ) {
            $notice   = 'Security check failed. Please reload the page and try again.';
            $is_error = true;
        } else {
            $group_name  = isset( $_POST['rr_group_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rr_group_name'] ) ) : '';
            $contact     = isset( $_POST['rr_contact_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rr_contact_name'] ) ) : '';
            $email       = isset( $_POST['rr_contact_email'] ) ? sanitize_email( wp_unslash( $_POST['rr_contact_email'] ) ) : '';
            $group_size  = isset( $_POST['rr_group_size'] ) ? absint( $_POST['rr_group_size'] ) : 0;
            $target_date = isset( $_POST['rr_target_date'] ) ? sanitize_text_field( wp_unslash( $_POST['rr_target_date'] ) ) : '';
            $notes       = isset( $_POST['rr_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['rr_notes'] ) ) : '';

            if ( '' === $group_name || '' === $contact || ! is_email( $email ) || $group_size < 1 ) {
                $notice   = 'Please fill in your group name, contact name, a valid email, and estimated headcount.';
                $is_error = true;
            } else {
                $body = sprintf(
                    "Group: %s\nContact: %s (%s)\nEstimated paddlers: %d\nPreferred date: %s\nNotes:\n%s",
                    $group_name,
                    $contact,
                    $email,
                    $group_size,
                    $target_date,
                    $notes
                );
                wp_mail( get_option( 'admin_email' ), 'Rock River Group Request: ' . $group_name, $body );

                $notice      = sprintf( 'Thanks, %s! We received your request for %s (%d paddlers) and will follow up within one business day.', $contact, $group_name, $group_size );
                $group_name  = '';
                $contact     = '';
                $email       = '';
                $group_size  = '';
                $target_date = '';
                $notes       = '';
            }
        }
    }

    ob_start();
    echo '<div class="rr-group-form">';

    if ( '' !== $notice ) {
        echo '<p class="rr-notice' . ( $is_error ? ' is-error' : '' ) . '" role="status">' . esc_html( $notice ) . '</p>';
    }

    echo '<form method="post" action="">';
    wp_nonce_field( 'rr_group_request', 'rr_group_nonce' );

    echo '<div class="rr-form-row"><label for="rr-group-name">Group or organization name</label>';
    echo '<input id="rr-group-name" name="rr_group_name" type="text" required value="' . esc_attr( $group_name ) . '" placeholder="Troop 42 or Acme Team"></div>';

    echo '<div class="rr-form-row"><label for="rr-contact-name">Your name</label>';
    echo '<input id="rr-contact-name" name="rr_contact_name" type="text" required value="' . esc_attr( $contact ) . '"></div>';

    echo '<div class="rr-form-row"><label for="rr-contact-email">Email address</label>';
    echo '<input id="rr-contact-email" name="rr_contact_email" type="email" required value="' . esc_attr( $email ) . '"></div>';

    echo '<div class="rr-form-row"><label for="rr-group-size">Estimated number of paddlers</label>';
    echo '<input id="rr-group-size" name="rr_group_size" type="number" min="1" max="100" required value="' . esc_attr( (string) $group_size ) . '">';
    echo '<p id="rr-group-size-hint" class="rr-form-hint">Groups of 10 or more get 15% off and a dedicated shuttle.</p></div>';

    echo '<div class="rr-form-row"><label for="rr-target-date">Preferred date or month</label>';
    echo '<input id="rr-target-date" name="rr_target_date" type="text" value="' . esc_attr( $target_date ) . '" placeholder="Saturday in July"></div>';

    echo '<div class="rr-form-row"><label for="rr-notes">Trip notes (ages, canoes vs. kayaks, guide needed)</label>';
    echo '<textarea id="rr-notes" name="rr_notes" rows="4">' . esc_textarea( $notes ) . '</textarea></div>';

    echo '<button type="submit" name="rr_group_submit" value="1" class="rr-form-submit">Request group dates</button>';
    echo '</form></div>';

    return ob_get_clean();
}
