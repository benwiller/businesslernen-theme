<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function create_review_post_type() {
    $labels = array(
        'name'               => 'Berichte',
        'singular_name'      => 'Bericht',
        'add_new'            => 'Neuen Bericht hinzufügen',
        'add_new_item'       => 'Neuen Bericht hinzufügen',
        'edit_item'          => 'Bericht bearbeiten',
        'new_item'           => 'Neuer Bericht',
        'view_item'          => 'Bericht anzeigen',
        'search_items'       => 'Berichte durchsuchen',
        'not_found'          => 'Keine Berichte gefunden',
        'not_found_in_trash' => 'Keine Berichte im Papierkorb gefunden',
        'parent_item_colon'  => '',
        'menu_name'          => 'Berichte',
        'all_items'          => 'Alle Berichte',
    );

    $args = array(
        'labels'              => $labels,
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => true,
        'rewrite'             => array(
            'slug'       => 'erfahrung',
            'with_front' => false,
        ),
        'capability_type'     => 'post',
        'has_archive'         => true,
        'hierarchical'        => false,
        'menu_position'       => null,
        'supports'            => array(
            'title',
            'editor',
            'thumbnail',
            'excerpt',
            'comments'
        ),
        'taxonomies'          => array( 'category', 'post_tag' ),
        'menu_icon'           => 'dashicons-star-filled',
        'show_in_rest'        => false,
    );

    register_post_type( 'review', $args );
}
add_action( 'init', 'create_review_post_type' );

function bq_review_enqueue_admin_media( $hook ) {
    global $post_type;

    if ( $post_type !== 'review' ) {
        return;
    }

    wp_enqueue_media();
}
add_action( 'admin_enqueue_scripts', 'bq_review_enqueue_admin_media' );

function bq_review_admin_styles() {
    global $post_type;

    if ( $post_type !== 'review' ) {
        return;
    }
    ?>
    <style>
        .bq-review-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-top: 10px;
        }

        .bq-review-card {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 8px;
            padding: 16px;
        }

        .bq-review-card-full {
            grid-column: 1 / -1;
        }

        .bq-review-card h3 {
            margin-top: 0;
            margin-bottom: 14px;
            font-size: 15px;
        }

        .bq-review-field {
            margin-bottom: 14px;
        }

        .bq-review-field:last-child {
            margin-bottom: 0;
        }

        .bq-review-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .bq-review-field input[type="text"],
        .bq-review-field input[type="url"],
        .bq-review-field input[type="number"],
        .bq-review-field input[type="date"],
        .bq-review-field input[type="time"],
        .bq-review-field select,
        .bq-review-field textarea {
            width: 100%;
            max-width: 100%;
        }

        .bq-review-help {
            display: block;
            margin-top: 4px;
            color: #646970;
            font-size: 12px;
        }

        .bq-rating-row {
            display: grid;
            grid-template-columns: 160px 1fr 55px;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .bq-rating-row input[type="range"] {
            width: 100%;
        }

        .bq-rating-value {
            font-weight: 700;
            text-align: right;
        }

        .bq-inline-options label {
            display: inline-block;
            margin-right: 18px;
            font-weight: 400;
        }

        .bq-repeatable-item {
            background: #f6f7f7;
            border: 1px solid #dcdcde;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 12px;
        }

        .bq-repeatable-actions {
            margin-top: 8px;
        }

        .bq-link-preview {
            background: #f6f7f7;
            padding: 10px;
            border-radius: 6px;
            margin-top: 8px;
            word-break: break-word;
        }

        .bq-webinar-box-active {
            border-color: #2271b1;
        }

        .bq-gallery-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 12px;
        }

        .bq-gallery-item {
            position: relative;
            width: 110px;
            height: 110px;
            border: 1px solid #dcdcde;
            border-radius: 6px;
            overflow: hidden;
            background: #f6f7f7;
        }

        .bq-gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .bq-gallery-remove {
            position: absolute;
            top: 4px;
            right: 4px;
            background: #d63638;
            color: #fff;
            border: 0;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            cursor: pointer;
            line-height: 22px;
            text-align: center;
            padding: 0;
        }

        .bq-gallery-remove:hover {
            background: #b32d2e;
        }

        @media (max-width: 1100px) {
            .bq-review-grid {
                grid-template-columns: 1fr;
            }

            .bq-rating-row {
                grid-template-columns: 1fr;
            }

            .bq-rating-value {
                text-align: left;
            }
        }
    </style>
    <?php
}
add_action( 'admin_head', 'bq_review_admin_styles' );

function add_benefits_meta_box() {
    add_meta_box(
        'benefit_meta_box',
        'Berichtsdaten',
        'show_benefits_meta_box',
        'review',
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'add_benefits_meta_box' );

function show_benefits_meta_box( $post ) {
    wp_nonce_field( 'bq_save_review_meta', 'bq_review_meta_nonce' );

    $product_name              = get_post_meta( $post->ID, 'product_name', true );
    $product_price             = get_post_meta( $post->ID, 'product_price', true );
    $billing_cycle             = get_post_meta( $post->ID, 'billing_cycle', true );
    $exkl_mwst                 = get_post_meta( $post->ID, 'exkl_mwst', true );
    $limited_deal              = get_post_meta( $post->ID, 'limited_deal', true );
    $quality                   = get_post_meta( $post->ID, 'quality', true );
    $price_performance         = get_post_meta( $post->ID, 'price_performance', true );
    $current_relevance         = get_post_meta( $post->ID, 'current_relevance', true );
    $selected_link_id          = get_post_meta( $post->ID, '_bq_selected_cloaked_link', true );
    $webinar_enabled           = get_post_meta( $post->ID, '_webinar_enabled', true );
    $webinar_date              = get_post_meta( $post->ID, '_webinar_date', true );
    $webinar_time              = get_post_meta( $post->ID, '_webinar_time', true );
    $webinar_countdown_enabled = get_post_meta( $post->ID, '_webinar_countdown_enabled', true );
    $webinar_note              = get_post_meta( $post->ID, '_webinar_note', true );
    $gallery_images            = get_post_meta( $post->ID, '_bq_review_gallery_images', true );

    if ( $billing_cycle === '' ) {
        $billing_cycle = 'one_time';
    }

    if ( ! is_array( $gallery_images ) ) {
        $gallery_images = array();
    }

    $gallery_images = array_filter( array_map( 'intval', $gallery_images ) );

    $ratings = array(
        'quality' => array(
            'label' => 'Qualität',
            'value' => $quality,
        ),
        'price_performance' => array(
            'label' => 'Preis Leistung',
            'value' => $price_performance,
        ),
        'current_relevance' => array(
            'label' => 'Aktualität',
            'value' => $current_relevance,
        ),
    );

    $links = array();

    if ( post_type_exists( 'cloaked_link' ) ) {
        $links = get_posts( array(
            'post_type'      => 'cloaked_link',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
    }

    $faqs = get_post_meta( $post->ID, 'faqs', true );

    if ( ! is_array( $faqs ) ) {
        $faqs = array();
    }
    ?>

    <div class="bq-review-grid">

        <div class="bq-review-card">
            <h3>Produkt</h3>

            <div class="bq-review-field">
                <label for="product_name">Produktname</label>
                <input type="text" id="product_name" name="product_name" value="<?php echo esc_attr( $product_name ); ?>" placeholder="z. B. Coachy">
            </div>

            <div class="bq-review-field">
                <label for="product_price">Letzter Preis</label>
                <input type="text" id="product_price" name="product_price" value="<?php echo esc_attr( $product_price ); ?>" placeholder="z. B. 1.200,99 oder 0">
                <span class="bq-review-help">Bitte im deutschen Format eingeben, z. B. 1.200,99 oder 0.</span>
            </div>

            <div class="bq-review-field">
                <label>Abrechnungszeitraum</label>

                <div class="bq-inline-options">
                    <label>
                        <input type="radio" name="billing_cycle" value="one_time" <?php checked( $billing_cycle, 'one_time' ); ?>>
                        Einmalzahlung
                    </label>

                    <label>
                        <input type="radio" name="billing_cycle" value="monthly" <?php checked( $billing_cycle, 'monthly' ); ?>>
                        Monatlich
                    </label>

                    <label>
                        <input type="radio" name="billing_cycle" value="yearly" <?php checked( $billing_cycle, 'yearly' ); ?>>
                        Jährlich
                    </label>
                </div>
            </div>

            <div class="bq-review-field">
                <label>
                    <input type="checkbox" id="exkl_mwst" name="exkl_mwst" value="1" <?php checked( $exkl_mwst, '1' ); ?>>
                    Exklusive Mehrwertsteuer
                </label>
            </div>

            <div class="bq-review-field">
                <label>
                    <input type="checkbox" id="limited_deal" name="limited_deal" value="1" <?php checked( $limited_deal, '1' ); ?>>
                    Limitiertes Angebot
                </label>
            </div>
        </div>

        <div class="bq-review-card">
            <h3>Link</h3>

            <?php if ( ! post_type_exists( 'cloaked_link' ) ) : ?>
                <p>Das Link-Modul ist noch nicht aktiv. Bitte zuerst <code>link-cloaking.php</code> einbinden.</p>
            <?php else : ?>
                <div class="bq-review-field">
                    <label for="bq_selected_cloaked_link">Link auswählen</label>

                    <select name="bq_selected_cloaked_link" id="bq_selected_cloaked_link">
                        <option value="">Keinen Link auswählen</option>

                        <?php foreach ( $links as $link ) : ?>
                            <option
                                    value="<?php echo esc_attr( $link->ID ); ?>"
                                <?php selected( intval( $selected_link_id ), $link->ID ); ?>
                            >
                                <?php echo esc_html( get_the_title( $link->ID ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <span class="bq-review-help">Der Link wird aus dem Menüpunkt „Links“ geladen.</span>
                </div>

                <?php if ( ! empty( $selected_link_id ) && get_post_type( $selected_link_id ) === 'cloaked_link' ) : ?>
                    <?php
                    $normal_link = get_permalink( $selected_link_id );
                    $order_link  = trailingslashit( $normal_link ) . 'checkout/';
                    ?>
                    <div class="bq-link-preview">
                        <strong>Verkaufsseite-Link:</strong><br>
                        <a href="<?php echo esc_url( $normal_link ); ?>" target="_blank" rel="noopener">
                            <?php echo esc_html( $normal_link ); ?>
                        </a>
                        <br><br>
                        <strong>Checkout-Link:</strong><br>
                        <a href="<?php echo esc_url( $order_link ); ?>" target="_blank" rel="noopener">
                            <?php echo esc_html( $order_link ); ?>
                        </a>
                    </div>
                <?php endif; ?>

                <p style="margin-top:12px;">
                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=cloaked_link' ) ); ?>" class="button" target="_blank">
                        Neuen Link anlegen
                    </a>
                </p>
            <?php endif; ?>
        </div>

        <div class="bq-review-card bq-review-card-full">
            <h3>Bewertung</h3>

            <?php foreach ( $ratings as $key => $rating ) : ?>
                <?php
                $rating_value = $rating['value'];

                if ( $rating_value === '' ) {
                    $rating_value = 0;
                }

                $rating_value = max( 0, min( 100, intval( $rating_value ) ) );
                ?>

                <div class="bq-rating-row">
                    <label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $rating['label'] ); ?></label>

                    <input
                            type="range"
                            id="<?php echo esc_attr( $key ); ?>"
                            name="<?php echo esc_attr( $key ); ?>"
                            min="0"
                            max="100"
                            step="1"
                            value="<?php echo esc_attr( $rating_value ); ?>"
                            class="bq-rating-input"
                            data-target="<?php echo esc_attr( $key ); ?>_value"
                    >

                    <span class="bq-rating-value">
                        <span id="<?php echo esc_attr( $key ); ?>_value"><?php echo esc_html( $rating_value ); ?></span> %
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="bq-review-card bq-review-card-full <?php echo $webinar_enabled === '1' ? 'bq-webinar-box-active' : ''; ?>">
            <h3>Webinar</h3>

            <div class="bq-review-field">
                <label>
                    <input type="checkbox" id="webinar_enabled" name="webinar_enabled" value="1" <?php checked( $webinar_enabled, '1' ); ?>>
                    Dieser Bericht ist für ein Webinar
                </label>
            </div>

            <div class="bq-review-grid">
                <div class="bq-review-field">
                    <label for="webinar_date">Webinar-Datum</label>
                    <input type="date" id="webinar_date" name="webinar_date" value="<?php echo esc_attr( $webinar_date ); ?>">
                </div>

                <div class="bq-review-field">
                    <label for="webinar_time">Webinar-Uhrzeit</label>
                    <input type="time" id="webinar_time" name="webinar_time" value="<?php echo esc_attr( $webinar_time ); ?>">
                </div>
            </div>

            <div class="bq-review-field">
                <label>
                    <input type="checkbox" id="webinar_countdown_enabled" name="webinar_countdown_enabled" value="1" <?php checked( $webinar_countdown_enabled, '1' ); ?>>
                    Countdown anzeigen
                </label>
            </div>

            <div class="bq-review-field">
                <label for="webinar_note">Countdown-Hinweistext</label>
                <input
                        type="text"
                        id="webinar_note"
                        name="webinar_note"
                        value="<?php echo esc_attr( $webinar_note ); ?>"
                        placeholder="z. B. Das kostenlose Webinar startet bald"
                >
            </div>
        </div>

        <div class="bq-review-card bq-review-card-full">
            <h3>Weitere Bilder</h3>

            <p class="description">
                Das Beitragsbild bleibt dein Hauptbild. Hier kannst du zusätzliche Bilder speichern.
            </p>

            <input
                    type="hidden"
                    id="bq_review_gallery_images"
                    name="bq_review_gallery_images"
                    value="<?php echo esc_attr( implode( ',', $gallery_images ) ); ?>"
            >

            <button type="button" class="button" id="bq_add_gallery_images">Bilder hinzufügen</button>
            <button type="button" class="button" id="bq_clear_gallery_images">Alle entfernen</button>

            <div class="bq-gallery-preview" id="bq_gallery_preview">
                <?php foreach ( $gallery_images as $image_id ) : ?>
                    <?php
                    $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );

                    if ( ! $image_url ) {
                        continue;
                    }
                    ?>

                    <div class="bq-gallery-item" data-id="<?php echo esc_attr( $image_id ); ?>">
                        <img src="<?php echo esc_url( $image_url ); ?>" alt="">
                        <button type="button" class="bq-gallery-remove" aria-label="Bild entfernen">×</button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bq-review-card bq-review-card-full">
            <h3>Benefits</h3>

            <div class="bq-review-grid">
                <?php for ( $i = 1; $i <= 4; $i++ ) : ?>
                    <?php $benefit_value = get_post_meta( $post->ID, 'benefit_' . $i, true ); ?>

                    <div class="bq-review-field">
                        <label for="benefit_<?php echo esc_attr( $i ); ?>">Benefit <?php echo esc_html( $i ); ?></label>
                        <input
                                type="text"
                                id="benefit_<?php echo esc_attr( $i ); ?>"
                                name="benefit_<?php echo esc_attr( $i ); ?>"
                                value="<?php echo esc_attr( $benefit_value ); ?>"
                                placeholder="z. B. Einfache Bedienung"
                        >
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="bq-review-card bq-review-card-full">
            <h3>FAQs</h3>

            <p class="description">FAQs kannst du später im Frontend und für strukturierte Daten verwenden.</p>

            <div id="faq-fields-container">
                <?php foreach ( $faqs as $index => $faq ) : ?>
                    <?php
                    $question = isset( $faq['question'] ) ? $faq['question'] : '';
                    $answer   = isset( $faq['answer'] ) ? $faq['answer'] : '';
                    ?>

                    <div class="faq-field bq-repeatable-item">
                        <div class="bq-review-field">
                            <label for="faq_question_<?php echo esc_attr( $index ); ?>">Frage</label>
                            <input
                                    type="text"
                                    id="faq_question_<?php echo esc_attr( $index ); ?>"
                                    name="faqs[<?php echo esc_attr( $index ); ?>][question]"
                                    value="<?php echo esc_attr( $question ); ?>"
                                    placeholder="z. B. Ist das Produkt seriös?"
                            >
                        </div>

                        <div class="bq-review-field">
                            <label for="faq_answer_<?php echo esc_attr( $index ); ?>">Antwort</label>
                            <textarea
                                    id="faq_answer_<?php echo esc_attr( $index ); ?>"
                                    name="faqs[<?php echo esc_attr( $index ); ?>][answer]"
                                    rows="4"
                                    placeholder="Antwort eingeben..."
                            ><?php echo esc_textarea( $answer ); ?></textarea>
                        </div>

                        <div class="bq-repeatable-actions">
                            <button class="remove-faq button" type="button">FAQ entfernen</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button id="add-faq" class="button" type="button">+ FAQ hinzufügen</button>
        </div>

    </div>

    <script>
        (function($) {
            $(document).ready(function() {
                $('.bq-rating-input').on('input change', function() {
                    var target = $(this).data('target');
                    $('#' + target).text($(this).val());
                });

                var faqCount = <?php echo intval( count( $faqs ) ); ?>;

                $('#add-faq').on('click', function(e) {
                    e.preventDefault();

                    var faqField = ''
                        + '<div class="faq-field bq-repeatable-item">'
                        + '<div class="bq-review-field">'
                        + '<label for="faq_question_' + faqCount + '">Frage</label>'
                        + '<input type="text" id="faq_question_' + faqCount + '" name="faqs[' + faqCount + '][question]" placeholder="z. B. Ist das Produkt seriös?">'
                        + '</div>'
                        + '<div class="bq-review-field">'
                        + '<label for="faq_answer_' + faqCount + '">Antwort</label>'
                        + '<textarea id="faq_answer_' + faqCount + '" name="faqs[' + faqCount + '][answer]" rows="4" placeholder="Antwort eingeben..."></textarea>'
                        + '</div>'
                        + '<div class="bq-repeatable-actions">'
                        + '<button class="remove-faq button" type="button">FAQ entfernen</button>'
                        + '</div>'
                        + '</div>';

                    $('#faq-fields-container').append(faqField);
                    faqCount++;
                });

                $('#faq-fields-container').on('click', '.remove-faq', function(e) {
                    e.preventDefault();
                    $(this).closest('.faq-field').remove();
                });

                var galleryFrame;

                function updateGalleryInput() {
                    var ids = [];

                    $('#bq_gallery_preview .bq-gallery-item').each(function() {
                        ids.push($(this).data('id'));
                    });

                    $('#bq_review_gallery_images').val(ids.join(','));
                }

                $('#bq_add_gallery_images').on('click', function(e) {
                    e.preventDefault();

                    if (galleryFrame) {
                        galleryFrame.open();
                        return;
                    }

                    galleryFrame = wp.media({
                        title: 'Weitere Bilder auswählen',
                        button: {
                            text: 'Bilder übernehmen'
                        },
                        multiple: true
                    });

                    galleryFrame.on('select', function() {
                        var attachments = galleryFrame.state().get('selection').toJSON();

                        attachments.forEach(function(attachment) {
                            var imageId = attachment.id;
                            var imageUrl = attachment.sizes && attachment.sizes.thumbnail
                                ? attachment.sizes.thumbnail.url
                                : attachment.url;

                            if ($('#bq_gallery_preview .bq-gallery-item[data-id="' + imageId + '"]').length) {
                                return;
                            }

                            var item = ''
                                + '<div class="bq-gallery-item" data-id="' + imageId + '">'
                                + '<img src="' + imageUrl + '" alt="">'
                                + '<button type="button" class="bq-gallery-remove" aria-label="Bild entfernen">×</button>'
                                + '</div>';

                            $('#bq_gallery_preview').append(item);
                        });

                        updateGalleryInput();
                    });

                    galleryFrame.open();
                });

                $('#bq_gallery_preview').on('click', '.bq-gallery-remove', function(e) {
                    e.preventDefault();
                    $(this).closest('.bq-gallery-item').remove();
                    updateGalleryInput();
                });

                $('#bq_clear_gallery_images').on('click', function(e) {
                    e.preventDefault();
                    $('#bq_gallery_preview').empty();
                    updateGalleryInput();
                });
            });
        })(jQuery);
    </script>
    <?php
}

function save_benefits_and_link( $post_id ) {
    if ( get_post_type( $post_id ) !== 'review' ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if (
        ! isset( $_POST['bq_review_meta_nonce'] ) ||
        ! wp_verify_nonce( $_POST['bq_review_meta_nonce'], 'bq_save_review_meta' )
    ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $quality = isset( $_POST['quality'] )
        ? max( 0, min( 100, intval( $_POST['quality'] ) ) )
        : 0;

    $price_performance = isset( $_POST['price_performance'] )
        ? max( 0, min( 100, intval( $_POST['price_performance'] ) ) )
        : 0;

    $current_relevance = isset( $_POST['current_relevance'] )
        ? max( 0, min( 100, intval( $_POST['current_relevance'] ) ) )
        : 0;

    $product_name = isset( $_POST['product_name'] )
        ? sanitize_text_field( wp_unslash( $_POST['product_name'] ) )
        : '';

    $product_price_raw = isset( $_POST['product_price'] )
        ? sanitize_text_field( wp_unslash( $_POST['product_price'] ) )
        : '';

    $product_price_raw     = trim( $product_price_raw );
    $product_price_decimal = bq_parse_german_price_to_decimal( $product_price_raw );
    $product_price         = bq_format_german_price_input( $product_price_decimal );

    $billing_cycle = isset( $_POST['billing_cycle'] )
        ? sanitize_text_field( wp_unslash( $_POST['billing_cycle'] ) )
        : 'one_time';

    $allowed_billing_cycles = array( 'one_time', 'monthly', 'yearly' );

    if ( ! in_array( $billing_cycle, $allowed_billing_cycles, true ) ) {
        $billing_cycle = 'one_time';
    }

    $exkl_mwst    = isset( $_POST['exkl_mwst'] ) ? '1' : '0';
    $limited_deal = isset( $_POST['limited_deal'] ) ? '1' : '0';

    update_post_meta( $post_id, 'quality', $quality );
    update_post_meta( $post_id, 'price_performance', $price_performance );
    update_post_meta( $post_id, 'current_relevance', $current_relevance );
    update_post_meta( $post_id, 'product_name', $product_name );
    update_post_meta( $post_id, 'product_price', $product_price );

    if ( $product_price_decimal !== '' ) {
        update_post_meta( $post_id, 'product_price_decimal', $product_price_decimal );
    } else {
        delete_post_meta( $post_id, 'product_price_decimal' );
    }

    update_post_meta( $post_id, 'billing_cycle', $billing_cycle );
    update_post_meta( $post_id, 'exkl_mwst', $exkl_mwst );
    update_post_meta( $post_id, 'limited_deal', $limited_deal );

    for ( $i = 1; $i <= 4; $i++ ) {
        $key = 'benefit_' . $i;

        $value = isset( $_POST[ $key ] )
            ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) )
            : '';

        update_post_meta( $post_id, $key, $value );
    }

    $selected_link_id = isset( $_POST['bq_selected_cloaked_link'] )
        ? intval( $_POST['bq_selected_cloaked_link'] )
        : 0;

    if ( $selected_link_id > 0 && get_post_type( $selected_link_id ) === 'cloaked_link' ) {
        update_post_meta( $post_id, '_bq_selected_cloaked_link', $selected_link_id );
    } else {
        delete_post_meta( $post_id, '_bq_selected_cloaked_link' );
    }

    $webinar_enabled = isset( $_POST['webinar_enabled'] ) ? '1' : '0';

    $webinar_date = isset( $_POST['webinar_date'] )
        ? sanitize_text_field( wp_unslash( $_POST['webinar_date'] ) )
        : '';

    $webinar_time = isset( $_POST['webinar_time'] )
        ? sanitize_text_field( wp_unslash( $_POST['webinar_time'] ) )
        : '';

    $webinar_countdown_enabled = isset( $_POST['webinar_countdown_enabled'] ) ? '1' : '0';

    $webinar_note = isset( $_POST['webinar_note'] )
        ? sanitize_text_field( wp_unslash( $_POST['webinar_note'] ) )
        : '';

    if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $webinar_date ) ) {
        $webinar_date = '';
    }

    if ( ! preg_match( '/^\d{2}:\d{2}$/', $webinar_time ) ) {
        $webinar_time = '';
    }

    update_post_meta( $post_id, '_webinar_enabled', $webinar_enabled );
    update_post_meta( $post_id, '_webinar_date', $webinar_date );
    update_post_meta( $post_id, '_webinar_time', $webinar_time );
    update_post_meta( $post_id, '_webinar_countdown_enabled', $webinar_countdown_enabled );
    update_post_meta( $post_id, '_webinar_note', $webinar_note );

    $gallery_images_raw = isset( $_POST['bq_review_gallery_images'] )
        ? sanitize_text_field( wp_unslash( $_POST['bq_review_gallery_images'] ) )
        : '';

    $gallery_images = array();

    if ( ! empty( $gallery_images_raw ) ) {
        $gallery_images = array_filter( array_map( 'intval', explode( ',', $gallery_images_raw ) ) );
        $gallery_images = array_values( array_unique( $gallery_images ) );
    }

    if ( ! empty( $gallery_images ) ) {
        update_post_meta( $post_id, '_bq_review_gallery_images', $gallery_images );
    } else {
        delete_post_meta( $post_id, '_bq_review_gallery_images' );
    }

    if ( isset( $_POST['faqs'] ) && is_array( $_POST['faqs'] ) ) {
        $clean_faqs = array();

        foreach ( $_POST['faqs'] as $faq ) {
            if ( ! is_array( $faq ) ) {
                continue;
            }

            $question = isset( $faq['question'] )
                ? sanitize_text_field( wp_unslash( $faq['question'] ) )
                : '';

            $answer = isset( $faq['answer'] )
                ? wp_kses_post( wp_unslash( $faq['answer'] ) )
                : '';

            if ( $question === '' && $answer === '' ) {
                continue;
            }

            $clean_faqs[] = array(
                'question' => $question,
                'answer'   => $answer,
            );
        }

        if ( ! empty( $clean_faqs ) ) {
            update_post_meta( $post_id, 'faqs', $clean_faqs );
        } else {
            delete_post_meta( $post_id, 'faqs' );
        }
    } else {
        delete_post_meta( $post_id, 'faqs' );
    }
}
add_action( 'save_post', 'save_benefits_and_link' );

function bq_parse_german_price_to_decimal( $price ) {
    $price = trim( (string) $price );

    if ( $price === '' ) {
        return '';
    }

    $price = str_replace( array( '€', 'EUR', 'eur', ' ' ), '', $price );
    $price = preg_replace( '/[^0-9.,]/', '', $price );

    if ( $price === '' ) {
        return '';
    }

    if ( strpos( $price, ',' ) !== false ) {
        $price = str_replace( '.', '', $price );
        $price = str_replace( ',', '.', $price );
    }

    if ( ! is_numeric( $price ) ) {
        return '';
    }

    return round( floatval( $price ), 2 );
}

function bq_format_german_price_input( $decimal ) {
    if ( $decimal === '' || $decimal === null ) {
        return '';
    }

    $decimal = floatval( $decimal );

    if ( $decimal <= 0 ) {
        return '0';
    }

    return number_format( $decimal, 2, ',', '.' );
}

function bq_get_review_price_decimal( $review_id = null ) {
    if ( ! $review_id ) {
        $review_id = get_the_ID();
    }

    $review_id = intval( $review_id );

    if ( $review_id <= 0 ) {
        return '';
    }

    return get_post_meta( $review_id, 'product_price_decimal', true );
}

function bq_get_review_price_formatted( $review_id = null, $with_currency = true ) {
    if ( ! $review_id ) {
        $review_id = get_the_ID();
    }

    $review_id = intval( $review_id );

    if ( $review_id <= 0 ) {
        return '';
    }

    $price = get_post_meta( $review_id, 'product_price', true );

    if ( $price === '' ) {
        return '';
    }

    if ( $with_currency ) {
        return $price . ' €';
    }

    return $price;
}

function bq_get_review_webinar_data( $review_id = null ) {
    if ( ! $review_id ) {
        $review_id = get_the_ID();
    }

    $review_id = intval( $review_id );

    if ( $review_id <= 0 ) {
        return false;
    }

    $enabled = get_post_meta( $review_id, '_webinar_enabled', true );

    if ( $enabled !== '1' ) {
        return false;
    }

    $date = get_post_meta( $review_id, '_webinar_date', true );
    $time = get_post_meta( $review_id, '_webinar_time', true );

    if ( empty( $date ) || empty( $time ) ) {
        return false;
    }

    $timezone = wp_timezone();
    $datetime = DateTime::createFromFormat( 'Y-m-d H:i', $date . ' ' . $time, $timezone );

    if ( ! $datetime ) {
        return false;
    }

    return array(
        'enabled'           => true,
        'date'              => $date,
        'time'              => $time,
        'timestamp'         => $datetime->getTimestamp(),
        'iso'               => $datetime->format( DATE_ATOM ),
        'countdown_enabled' => get_post_meta( $review_id, '_webinar_countdown_enabled', true ) === '1',
        'note'              => get_post_meta( $review_id, '_webinar_note', true ),
    );
}

function bq_the_review_webinar_countdown( $review_id = null, $class = 'webinar-countdown' ) {
    $webinar = bq_get_review_webinar_data( $review_id );

    if ( ! $webinar || ! $webinar['countdown_enabled'] ) {
        return;
    }

    $id = 'webinar-countdown-' . wp_rand( 1000, 999999 );
    ?>
    <div id="<?php echo esc_attr( $id ); ?>" class="<?php echo esc_attr( $class ); ?>" data-webinar-date="<?php echo esc_attr( $webinar['iso'] ); ?>">
        <?php if ( ! empty( $webinar['note'] ) ) : ?>
            <p class="webinar-countdown-note"><?php echo esc_html( $webinar['note'] ); ?></p>
        <?php endif; ?>

        <div class="webinar-countdown-values">
            <span><strong data-days>0</strong> Tage</span>
            <span><strong data-hours>0</strong> Stunden</span>
            <span><strong data-minutes>0</strong> Minuten</span>
            <span><strong data-seconds>0</strong> Sekunden</span>
        </div>
    </div>

    <script>
        (function() {
            var countdown = document.getElementById('<?php echo esc_js( $id ); ?>');

            if (!countdown) {
                return;
            }

            var targetDate = new Date(countdown.getAttribute('data-webinar-date')).getTime();
            var values = countdown.querySelector('.webinar-countdown-values');

            function updateCountdown() {
                var now = new Date().getTime();
                var distance = targetDate - now;

                if (distance <= 0) {
                    if (values) {
                        values.innerHTML = '<span>Das Webinar hat bereits gestartet.</span>';
                    }
                    return;
                }

                var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                var daysEl = countdown.querySelector('[data-days]');
                var hoursEl = countdown.querySelector('[data-hours]');
                var minutesEl = countdown.querySelector('[data-minutes]');
                var secondsEl = countdown.querySelector('[data-seconds]');

                if (daysEl) {
                    daysEl.textContent = days;
                }

                if (hoursEl) {
                    hoursEl.textContent = hours;
                }

                if (minutesEl) {
                    minutesEl.textContent = minutes;
                }

                if (secondsEl) {
                    secondsEl.textContent = seconds;
                }
            }

            updateCountdown();
            setInterval(updateCountdown, 1000);
        })();
    </script>
    <?php
}

function bq_get_review_gallery_images( $review_id = null, $size = 'large' ) {
    if ( ! $review_id ) {
        $review_id = get_the_ID();
    }

    $review_id = intval( $review_id );

    if ( $review_id <= 0 ) {
        return array();
    }

    $image_ids = get_post_meta( $review_id, '_bq_review_gallery_images', true );

    if ( ! is_array( $image_ids ) ) {
        return array();
    }

    $images = array();

    foreach ( $image_ids as $image_id ) {
        $image_id = intval( $image_id );

        if ( $image_id <= 0 ) {
            continue;
        }

        $url = wp_get_attachment_image_url( $image_id, $size );

        if ( ! $url ) {
            continue;
        }

        $images[] = array(
            'id'    => $image_id,
            'url'   => esc_url( $url ),
            'alt'   => get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
            'title' => get_the_title( $image_id ),
        );
    }

    return $images;
}

function bq_the_review_gallery( $review_id = null, $size = 'large', $class = 'review-gallery' ) {
    $images = bq_get_review_gallery_images( $review_id, $size );

    if ( empty( $images ) ) {
        return;
    }

    echo '<div class="' . esc_attr( $class ) . '">';

    foreach ( $images as $image ) {
        echo '<figure class="' . esc_attr( $class . '__item' ) . '">';
        echo '<img src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( $image['alt'] ) . '">';
        echo '</figure>';
    }

    echo '</div>';
}