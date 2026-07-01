<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function create_vendor_post_type() {
    $labels = array(
        'name'               => 'Anbieter',
        'singular_name'      => 'Anbieter',
        'add_new'            => 'Neuen Anbieter hinzufügen',
        'add_new_item'       => 'Neuen Anbieter hinzufügen',
        'edit_item'          => 'Anbieter bearbeiten',
        'new_item'           => 'Neuer Anbieter',
        'view_item'          => 'Anbieter anzeigen',
        'search_items'       => 'Anbieter durchsuchen',
        'not_found'          => 'Keine Anbieter gefunden',
        'not_found_in_trash' => 'Keine Anbieter im Papierkorb gefunden',
        'parent_item_colon'  => '',
        'menu_name'          => 'Anbieter',
        'all_items'          => 'Alle Anbieter',
    );

    $args = array(
        'labels'              => $labels,
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => true,
        'rewrite'             => array(
            'slug'       => 'vendor',
            'with_front' => false,
        ),
        'capability_type'     => 'post',
        'has_archive'         => true,
        'hierarchical'        => false,
        'menu_position'       => null,
        'supports'            => array( 'title', 'editor', 'thumbnail' ),
        'menu_icon'           => 'dashicons-admin-users',
        'show_in_rest'        => false,
    );

    register_post_type( 'vendor', $args );
}
add_action( 'init', 'create_vendor_post_type' );

function bq_vendor_admin_styles() {
    global $post_type;

    if ( $post_type !== 'vendor' && $post_type !== 'review' && $post_type !== 'book' ) {
        return;
    }
    ?>
    <style>
        .bq-vendor-card {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 8px;
            padding: 16px;
        }

        .bq-vendor-card h3 {
            margin-top: 0;
            margin-bottom: 14px;
            font-size: 15px;
        }

        .bq-vendor-field {
            margin-bottom: 14px;
        }

        .bq-vendor-field:last-child {
            margin-bottom: 0;
        }

        .bq-vendor-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .bq-vendor-field input[type="text"],
        .bq-vendor-field input[type="url"],
        .bq-vendor-field input[type="number"],
        .bq-vendor-field textarea {
            width: 100%;
            max-width: 100%;
        }

        .bq-vendor-help {
            display: block;
            margin-top: 4px;
            color: #646970;
            font-size: 12px;
        }

        .bq-vendor-rating-row {
            display: grid;
            grid-template-columns: 110px 1fr 55px;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .bq-vendor-rating-row input[type="range"] {
            width: 100%;
        }

        .bq-vendor-rating-value {
            font-weight: 700;
            text-align: right;
        }

        .bq-vendor-selector-search {
            margin-bottom: 10px;
        }

        .bq-vendor-selector-search input {
            width: 100%;
        }

        .bq-vendor-checklist {
            max-height: 220px;
            overflow: auto;
            border: 1px solid #dcdcde;
            background: #fff;
            padding: 8px;
            margin: 0;
        }

        .bq-vendor-checklist li {
            margin-bottom: 7px;
        }

        .bq-vendor-add-box {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #dcdcde;
        }

        .bq-vendor-add-row {
            display: flex;
            gap: 6px;
        }

        .bq-vendor-add-row input[type="text"] {
            flex: 1;
        }

        .bq-vendor-message {
            display: block;
            margin-top: 8px;
            font-size: 12px;
        }

        .bq-vendor-message-success {
            color: #008a20;
        }

        .bq-vendor-message-error {
            color: #d63638;
        }

        @media (max-width: 1100px) {
            .bq-vendor-rating-row {
                grid-template-columns: 1fr;
            }

            .bq-vendor-rating-value {
                text-align: left;
            }

            .bq-vendor-add-row {
                display: block;
            }

            .bq-vendor-add-row .button {
                margin-top: 6px;
            }
        }
    </style>
    <?php
}
add_action( 'admin_head', 'bq_vendor_admin_styles' );

function add_vendor_details_meta_box() {
    add_meta_box(
        'vendor_details_meta_box',
        'Anbieter-Daten',
        'show_vendor_details_meta_box',
        'vendor',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'add_vendor_details_meta_box' );

function show_vendor_details_meta_box( $post ) {
    $website = get_post_meta( $post->ID, '_vendor_website', true );

    wp_nonce_field( 'save_vendor_details_meta_box', 'vendor_details_nonce' );
    ?>

    <div class="bq-vendor-card">
        <h3>Basisdaten</h3>

        <div class="bq-vendor-field">
            <label for="vendor_website">Website</label>
            <input
                    type="url"
                    id="vendor_website"
                    name="vendor_website"
                    value="<?php echo esc_attr( $website ); ?>"
                    placeholder="https://example.com"
            >
            <span class="bq-vendor-help">
                Offizielle Website des Anbieters.
            </span>
        </div>

        <?php if ( ! empty( $website ) ) : ?>
            <p>
                <a href="<?php echo esc_url( $website ); ?>" class="button" target="_blank" rel="noopener">
                    Website öffnen
                </a>
            </p>
        <?php endif; ?>
    </div>

    <?php
}

function save_vendor_details_meta_box( $post_id ) {
    if ( get_post_type( $post_id ) !== 'vendor' ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if (
        ! isset( $_POST['vendor_details_nonce'] ) ||
        ! wp_verify_nonce( $_POST['vendor_details_nonce'], 'save_vendor_details_meta_box' )
    ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $website = isset( $_POST['vendor_website'] )
        ? esc_url_raw( wp_unslash( $_POST['vendor_website'] ) )
        : '';

    update_post_meta( $post_id, '_vendor_website', $website );
}
add_action( 'save_post', 'save_vendor_details_meta_box' );

function add_vendor_meta_box() {
    add_meta_box(
        'vendor_meta_box',
        'Anbieter',
        'show_vendor_meta_box',
        array( 'review', 'book' ),
        'side',
        'default'
    );
}
add_action( 'add_meta_boxes', 'add_vendor_meta_box' );

function show_vendor_meta_box( $post ) {
    $vendor_ids = get_post_meta( $post->ID, '_vendor_id', true );

    if ( ! is_array( $vendor_ids ) ) {
        $vendor_ids = array();
    }

    $vendor_ids = array_filter( array_map( 'intval', $vendor_ids ) );

    $vendors = get_posts( array(
        'post_type'      => 'vendor',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    wp_nonce_field( 'save_vendor_meta_box', 'vendor_meta_nonce' );
    ?>

    <div class="bq-vendor-selector">
        <div class="bq-vendor-selector-search">
            <input type="text" id="bq_vendor_search" placeholder="Anbieter suchen...">
        </div>

        <input type="hidden" name="vendor_post_category[]" value="0">

        <ul id="vendor-categorychecklist" class="bq-vendor-checklist">
            <?php foreach ( $vendors as $vendor ) : ?>
                <?php
                $vendor_id = intval( $vendor->ID );
                $website   = get_post_meta( $vendor_id, '_vendor_website', true );
                ?>
                <li id="vendor-category-<?php echo esc_attr( $vendor_id ); ?>" data-title="<?php echo esc_attr( strtolower( $vendor->post_title ) ); ?>">
                    <label>
                        <input
                                id="in-vendor-category-<?php echo esc_attr( $vendor_id ); ?>"
                                type="checkbox"
                                name="vendor_post_category[]"
                                value="<?php echo esc_attr( $vendor_id ); ?>"
                            <?php checked( in_array( $vendor_id, $vendor_ids, true ) ); ?>
                        >
                        <?php echo esc_html( $vendor->post_title ); ?>
                    </label>

                    <?php if ( ! empty( $website ) ) : ?>
                        <br>
                        <small>
                            <a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener">
                                Website
                            </a>
                        </small>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="bq-vendor-add-box">
            <strong>Neuen Anbieter erstellen</strong>

            <div class="bq-vendor-add-row" style="margin-top:8px;">
                <input type="text" name="newvendorcategory" id="newvendorcategory" placeholder="Name des Anbieters">
                <input type="button" id="vendor-category-add-submit" class="button" value="Erstellen">
            </div>

            <span id="vendor-category-ajax-response" class="bq-vendor-message"></span>
        </div>
    </div>

    <script>
        jQuery(document).ready(function($) {
            $('#bq_vendor_search').on('input', function() {
                var search = $(this).val().toLowerCase();

                $('#vendor-categorychecklist li').each(function() {
                    var title = $(this).data('title') || '';

                    if (title.indexOf(search) !== -1) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            });

            $('#vendor-category-add-submit').on('click', function(e) {
                e.preventDefault();

                var button = $(this);
                var newVendorName = $('#newvendorcategory').val();
                var responseBox = $('#vendor-category-ajax-response');

                responseBox
                    .removeClass('bq-vendor-message-success bq-vendor-message-error')
                    .text('');

                if (!newVendorName.trim()) {
                    responseBox
                        .addClass('bq-vendor-message-error')
                        .text('Bitte einen Namen eingeben.');
                    return;
                }

                button.prop('disabled', true);

                $.ajax({
                    type: 'POST',
                    url: ajaxurl,
                    data: {
                        action: 'add_new_vendor',
                        vendor_name: newVendorName,
                        security: '<?php echo esc_js( wp_create_nonce( 'add_new_vendor_nonce' ) ); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            var vendorId = response.data.vendor_id;
                            var vendorTitle = response.data.vendor_title;

                            if ($('#vendor-category-' + vendorId).length === 0) {
                                $('#vendor-categorychecklist').append(
                                    '<li id="vendor-category-' + vendorId + '" data-title="' + vendorTitle.toLowerCase() + '">' +
                                    '<label>' +
                                    '<input id="in-vendor-category-' + vendorId + '" type="checkbox" name="vendor_post_category[]" value="' + vendorId + '" checked="checked"> ' +
                                    vendorTitle +
                                    '</label>' +
                                    '</li>'
                                );
                            } else {
                                $('#in-vendor-category-' + vendorId).prop('checked', true);
                            }

                            $('#newvendorcategory').val('');

                            responseBox
                                .addClass('bq-vendor-message-success')
                                .text('Anbieter wurde erstellt und ausgewählt.');
                        } else {
                            responseBox
                                .addClass('bq-vendor-message-error')
                                .text(response.data.message || 'Anbieter konnte nicht erstellt werden.');
                        }
                    },
                    error: function() {
                        responseBox
                            .addClass('bq-vendor-message-error')
                            .text('Ein Fehler ist aufgetreten.');
                    },
                    complete: function() {
                        button.prop('disabled', false);
                    }
                });
            });
        });
    </script>
    <?php
}

function save_vendor_meta_box( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( ! in_array( get_post_type( $post_id ), array( 'review', 'book' ), true ) ) {
        return;
    }

    if (
        ! isset( $_POST['vendor_meta_nonce'] ) ||
        ! wp_verify_nonce( $_POST['vendor_meta_nonce'], 'save_vendor_meta_box' )
    ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $vendor_ids = isset( $_POST['vendor_post_category'] )
        ? array_map( 'intval', wp_unslash( $_POST['vendor_post_category'] ) )
        : array();

    $vendor_ids = array_values( array_unique( array_filter( $vendor_ids ) ) );

    $existing_vendor_ids = get_post_meta( $post_id, '_vendor_id', true );

    if ( ! is_array( $existing_vendor_ids ) ) {
        $existing_vendor_ids = array();
    }

    $existing_vendor_ids = array_values( array_unique( array_filter( array_map( 'intval', $existing_vendor_ids ) ) ) );

    foreach ( $existing_vendor_ids as $existing_vendor_id ) {
        $existing_review_ids = get_post_meta( $existing_vendor_id, '_review_ids', true );

        if ( ! is_array( $existing_review_ids ) ) {
            $existing_review_ids = array();
        }

        $existing_review_ids = array_values( array_diff( array_map( 'intval', $existing_review_ids ), array( intval( $post_id ) ) ) );

        if ( ! empty( $existing_review_ids ) ) {
            update_post_meta( $existing_vendor_id, '_review_ids', $existing_review_ids );
        } else {
            delete_post_meta( $existing_vendor_id, '_review_ids' );
        }
    }

    if ( ! empty( $vendor_ids ) ) {
        update_post_meta( $post_id, '_vendor_id', $vendor_ids );
    } else {
        delete_post_meta( $post_id, '_vendor_id' );
    }

    foreach ( $vendor_ids as $vendor_id ) {
        if ( get_post_type( $vendor_id ) !== 'vendor' ) {
            continue;
        }

        $existing_review_ids = get_post_meta( $vendor_id, '_review_ids', true );

        if ( ! is_array( $existing_review_ids ) ) {
            $existing_review_ids = array();
        }

        $existing_review_ids = array_map( 'intval', $existing_review_ids );

        if ( ! in_array( intval( $post_id ), $existing_review_ids, true ) ) {
            $existing_review_ids[] = intval( $post_id );
        }

        $existing_review_ids = array_values( array_unique( array_filter( $existing_review_ids ) ) );

        update_post_meta( $vendor_id, '_review_ids', $existing_review_ids );
    }
}
add_action( 'save_post', 'save_vendor_meta_box' );

function add_new_vendor_callback() {
    check_ajax_referer( 'add_new_vendor_nonce', 'security' );

    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( array(
            'message' => 'Keine Berechtigung.',
        ) );
    }

    $vendor_name = isset( $_POST['vendor_name'] )
        ? sanitize_text_field( wp_unslash( $_POST['vendor_name'] ) )
        : '';

    if ( empty( $vendor_name ) ) {
        wp_send_json_error( array(
            'message' => 'Anbieter-Name darf nicht leer sein.',
        ) );
    }

    $existing_vendor = get_page_by_title( $vendor_name, OBJECT, 'vendor' );

    if ( $existing_vendor ) {
        wp_send_json_success( array(
            'vendor_id'    => intval( $existing_vendor->ID ),
            'vendor_title' => get_the_title( $existing_vendor->ID ),
            'message'      => 'Anbieter existiert bereits und wurde ausgewählt.',
        ) );
    }

    $vendor_id = wp_insert_post( array(
        'post_title'  => $vendor_name,
        'post_type'   => 'vendor',
        'post_status' => 'publish',
    ) );

    if ( is_wp_error( $vendor_id ) || ! $vendor_id ) {
        wp_send_json_error( array(
            'message' => 'Fehler beim Erstellen des Anbieters.',
        ) );
    }

    wp_send_json_success( array(
        'vendor_id'    => intval( $vendor_id ),
        'vendor_title' => get_the_title( $vendor_id ),
        'message'      => 'Anbieter erfolgreich erstellt.',
    ) );
}
add_action( 'wp_ajax_add_new_vendor', 'add_new_vendor_callback' );

function add_vendor_rating_meta_box() {
    add_meta_box(
        'vendor_rating_meta_box',
        'Anbieter-Bewertung',
        'show_vendor_rating_meta_box',
        'vendor',
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'add_vendor_rating_meta_box' );

function show_vendor_rating_meta_box( $post ) {
    $seriositaet = get_post_meta( $post->ID, '_vendor_seriositaet', true );
    $qualitaet   = get_post_meta( $post->ID, '_vendor_qualitaet', true );
    $erfahrung   = get_post_meta( $post->ID, '_vendor_erfahrung', true );

    $ratings = array(
        'vendor_seriositaet' => array(
            'label' => 'Seriosität',
            'value' => $seriositaet,
        ),
        'vendor_qualitaet' => array(
            'label' => 'Qualität',
            'value' => $qualitaet,
        ),
        'vendor_erfahrung' => array(
            'label' => 'Erfahrung',
            'value' => $erfahrung,
        ),
    );

    wp_nonce_field( 'save_vendor_rating_meta_box', 'vendor_rating_nonce' );
    ?>

    <div class="bq-vendor-card">
        <h3>Bewertung</h3>

        <?php foreach ( $ratings as $key => $rating ) : ?>
            <?php
            $value = $rating['value'];

            if ( $value === '' ) {
                $value = 0;
            }

            $value = max( 0, min( 100, intval( $value ) ) );
            ?>

            <div class="bq-vendor-rating-row">
                <label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $rating['label'] ); ?></label>

                <input
                        type="range"
                        id="<?php echo esc_attr( $key ); ?>"
                        name="<?php echo esc_attr( $key ); ?>"
                        value="<?php echo esc_attr( $value ); ?>"
                        min="0"
                        max="100"
                        step="1"
                        class="bq-vendor-rating-input"
                        data-target="<?php echo esc_attr( $key ); ?>_value"
                >

                <span class="bq-vendor-rating-value">
                    <span id="<?php echo esc_attr( $key ); ?>_value"><?php echo esc_html( $value ); ?></span> %
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <script>
        jQuery(document).ready(function($) {
            $('.bq-vendor-rating-input').on('input change', function() {
                var target = $(this).data('target');
                $('#' + target).text($(this).val());
            });
        });
    </script>
    <?php
}

function save_vendor_rating_meta_box( $post_id ) {
    if ( get_post_type( $post_id ) !== 'vendor' ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if (
        ! isset( $_POST['vendor_rating_nonce'] ) ||
        ! wp_verify_nonce( $_POST['vendor_rating_nonce'], 'save_vendor_rating_meta_box' )
    ) {
        return;
    }

    $fields = array(
        '_vendor_seriositaet' => 'vendor_seriositaet',
        '_vendor_qualitaet'   => 'vendor_qualitaet',
        '_vendor_erfahrung'   => 'vendor_erfahrung',
    );

    foreach ( $fields as $meta_key => $post_key ) {
        $value = isset( $_POST[ $post_key ] )
            ? max( 0, min( 100, intval( $_POST[ $post_key ] ) ) )
            : 0;

        update_post_meta( $post_id, $meta_key, $value );
    }
}
add_action( 'save_post', 'save_vendor_rating_meta_box' );

function get_reviews_by_vendor( $vendor_post_id ) {
    $vendor_post_id = intval( $vendor_post_id );

    if ( $vendor_post_id <= 0 ) {
        return array();
    }

    $review_ids = get_post_meta( $vendor_post_id, '_review_ids', true );

    if ( empty( $review_ids ) || ! is_array( $review_ids ) ) {
        return array();
    }

    $review_ids = array_values( array_unique( array_filter( array_map( 'intval', $review_ids ) ) ) );

    if ( empty( $review_ids ) ) {
        return array();
    }

    return get_posts( array(
        'post_type'      => 'review',
        'post_status'    => 'publish',
        'post__in'       => $review_ids,
        'orderby'        => 'post__in',
        'posts_per_page' => -1,
    ) );
}

function get_vendor_by_review( $review_id ) {
    $review_id = intval( $review_id );

    if ( $review_id <= 0 ) {
        return array();
    }

    $vendor_ids = get_post_meta( $review_id, '_vendor_id', true );

    if ( empty( $vendor_ids ) || ! is_array( $vendor_ids ) ) {
        return array();
    }

    $vendor_ids = array_values( array_unique( array_filter( array_map( 'intval', $vendor_ids ) ) ) );

    $vendor_posts = array();

    foreach ( $vendor_ids as $vendor_id ) {
        $vendor_post = get_post( $vendor_id );

        if ( $vendor_post && $vendor_post->post_type === 'vendor' ) {
            $vendor_posts[] = $vendor_post;
        }
    }

    return $vendor_posts;
}

function bq_get_vendor_website( $vendor_id ) {
    $vendor_id = intval( $vendor_id );

    if ( $vendor_id <= 0 || get_post_type( $vendor_id ) !== 'vendor' ) {
        return '';
    }

    return get_post_meta( $vendor_id, '_vendor_website', true );
}

function bq_get_vendor_rating_data( $vendor_id ) {
    $vendor_id = intval( $vendor_id );

    if ( $vendor_id <= 0 || get_post_type( $vendor_id ) !== 'vendor' ) {
        return false;
    }

    $seriositaet = intval( get_post_meta( $vendor_id, '_vendor_seriositaet', true ) );
    $qualitaet   = intval( get_post_meta( $vendor_id, '_vendor_qualitaet', true ) );
    $erfahrung   = intval( get_post_meta( $vendor_id, '_vendor_erfahrung', true ) );

    $average = round( ( $seriositaet + $qualitaet + $erfahrung ) / 3 );

    return array(
        'seriositaet' => $seriositaet,
        'qualitaet'   => $qualitaet,
        'erfahrung'   => $erfahrung,
        'average'     => $average,
    );
}