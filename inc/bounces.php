<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'BL_BOUNCES_DB_VERSION', '1.0.0' );

function bl_bounces_create_tables() {
    global $wpdb;

    if ( get_option( 'bl_bounces_db_version' ) === BL_BOUNCES_DB_VERSION ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $table   = $wpdb->prefix . 'bl_bounce_events';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        bounce_id BIGINT UNSIGNED NOT NULL,
        source_id BIGINT UNSIGNED NULL,
        source_type VARCHAR(40) NULL,
        session_id CHAR(64) NULL,
        event_name VARCHAR(40) NOT NULL,
        target_type VARCHAR(40) NULL,
        target_url TEXT NULL,
        link_id BIGINT UNSIGNED NULL,
        link_type VARCHAR(30) NULL,
        time_on_page INT UNSIGNED NULL,
        scroll_depth TINYINT UNSIGNED NULL,
        referrer TEXT NULL,
        referrer_source VARCHAR(120) NULL,
        device_type VARCHAR(20) NULL,
        user_agent VARCHAR(255) NULL,
        ip_hash CHAR(64) NULL,
        is_bot TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY bounce_id (bounce_id),
        KEY source_id (source_id),
        KEY source_type (source_type),
        KEY session_id (session_id),
        KEY event_name (event_name),
        KEY link_id (link_id),
        KEY link_type (link_type),
        KEY created_at (created_at),
        KEY is_bot (is_bot)
    ) {$charset};";

    dbDelta( $sql );

    update_option( 'bl_bounces_db_version', BL_BOUNCES_DB_VERSION, false );
}
add_action( 'init', 'bl_bounces_create_tables', 7 );
add_action( 'admin_init', 'bl_bounces_create_tables' );

function bl_bounces_register_post_type() {
    register_post_type( 'bl_bounce', array(
        'labels' => array(
            'name'               => 'Bounces',
            'singular_name'      => 'Bounce',
            'add_new'            => 'Neuen Bounce hinzufügen',
            'add_new_item'       => 'Neuen Bounce hinzufügen',
            'edit_item'          => 'Bounce bearbeiten',
            'new_item'           => 'Neuer Bounce',
            'view_item'          => 'Bounce anzeigen',
            'search_items'       => 'Bounces durchsuchen',
            'not_found'          => 'Keine Bounces gefunden',
            'not_found_in_trash' => 'Keine Bounces im Papierkorb gefunden',
            'menu_name'          => 'Bounces',
            'all_items'          => 'Alle Bounces',
        ),
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => false,
        'capability_type'     => 'post',
        'has_archive'         => false,
        'hierarchical'        => false,
        'menu_position'       => 27,
        'supports'            => array( 'title' ),
        'menu_icon'           => 'dashicons-randomize',
        'show_in_rest'        => false,
    ) );
}
add_action( 'init', 'bl_bounces_register_post_type' );

function bl_bounces_register_admin_menu() {
    add_submenu_page(
        'edit.php?post_type=bl_bounce',
        'Bounce Analytics',
        'Analytics',
        'manage_options',
        'bl-bounce-analytics',
        'bl_bounces_render_analytics_page'
    );
}
add_action( 'admin_menu', 'bl_bounces_register_admin_menu' );

function bl_bounces_admin_assets() {
    $screen = get_current_screen();

    if ( ! $screen ) {
        return;
    }

    if ( $screen->post_type !== 'bl_bounce' && $screen->id !== 'bl_bounce_page_bl-bounce-analytics' ) {
        return;
    }

    wp_enqueue_script(
        'bl-bounces-chartjs',
        'https://cdn.jsdelivr.net/npm/chart.js',
        array(),
        null,
        true
    );
}
add_action( 'admin_enqueue_scripts', 'bl_bounces_admin_assets' );

function bl_bounces_admin_styles() {
    $screen = get_current_screen();

    if ( ! $screen ) {
        return;
    }

    if ( $screen->post_type !== 'bl_bounce' && $screen->id !== 'bl_bounce_page_bl-bounce-analytics' ) {
        return;
    }
    ?>
    <style>
        .bl-bounce-card-full {
            grid-column: 1 / -1;
        }

        .bl-bounce-field {
            margin-bottom: 16px;
        }

        .bl-bounce-field:last-child {
            margin-bottom: 0;
        }

        .bl-bounce-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .bl-bounce-field input[type="text"],
        .bl-bounce-field input[type="url"],
        .bl-bounce-field input[type="number"],
        .bl-bounce-field select,
        .bl-bounce-field textarea {
            width: 100%;
            max-width: 100%;
        }

        .bl-bounce-help {
            display: block;
            margin-top: 6px;
            color: #646970;
            font-size: 12px;
        }

        .bl-bounce-checks label {
            display: inline-block;
            font-weight: 400;
            margin-right: 16px;
            margin-bottom: 8px;
        }

        .bl-bounce-url-box {
            background: #f6f7f7;
            border: 1px solid #dcdcde;
            padding: 12px 14px;
            word-break: break-word;
        }

        .bl-bounce-chart-box {
            height: 320px;
            position: relative;
        }

        .bl-bounce-details {
            margin-top: 20px;
        }

        .bl-bounce-details summary {
            cursor: pointer;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .bl-bounce-details[open] summary {
            margin-bottom: 16px;
        }

        .bl-bounce-muted {
            color: #646970;
        }

        .bl-bounce-rule-main {
            grid-template-columns: 0.7fr 1.3fr;
        }

        .bl-bounce-inline-note {
            margin: 8px 0 16px;
            color: #646970;
        }

        @media (max-width: 1100px) {
            .bl-bounce-rule-main {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <?php
}
add_action( 'admin_head', 'bl_bounces_admin_styles' );

function bl_bounces_add_meta_boxes() {
    add_meta_box(
        'bl_bounce_rules_meta_box',
        'Bounce Regeln',
        'bl_bounces_render_rules_meta_box',
        'bl_bounce',
        'normal',
        'high'
    );

    add_meta_box(
        'bl_bounce_analytics_meta_box',
        'Analytics',
        'bl_bounces_render_single_analytics_meta_box',
        'bl_bounce',
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'bl_bounces_add_meta_boxes' );

function bl_bounces_get_available_post_types() {
    $types = array(
        'review' => 'Berichte',
        'post'   => 'Beiträge',
        'page'   => 'Seiten',
    );

    if ( post_type_exists( 'vendor' ) ) {
        $types['vendor'] = 'Anbieter';
    }

    if ( post_type_exists( 'book' ) ) {
        $types['book'] = 'Books';
    }

    return $types;
}

function bl_bounces_get_links() {
    if ( ! post_type_exists( 'cloaked_link' ) ) {
        return array();
    }

    return get_posts( array(
        'post_type'      => 'cloaked_link',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );
}

function bl_bounces_render_rules_meta_box( $post ) {
    wp_nonce_field( 'bl_bounces_save_meta', 'bl_bounces_nonce' );

    $active          = get_post_meta( $post->ID, '_bl_bounce_active', true );
    $priority        = get_post_meta( $post->ID, '_bl_bounce_priority', true );
    $post_types      = get_post_meta( $post->ID, '_bl_bounce_post_types', true );
    $include_posts   = get_post_meta( $post->ID, '_bl_bounce_include_posts', true );
    $exclude_posts   = get_post_meta( $post->ID, '_bl_bounce_exclude_posts', true );
    $categories      = get_post_meta( $post->ID, '_bl_bounce_categories', true );
    $tags            = get_post_meta( $post->ID, '_bl_bounce_tags', true );
    $referrer_source = get_post_meta( $post->ID, '_bl_bounce_referrer_source', true );
    $device_type     = get_post_meta( $post->ID, '_bl_bounce_device_type', true );
    $min_time        = get_post_meta( $post->ID, '_bl_bounce_min_time', true );
    $min_scroll      = get_post_meta( $post->ID, '_bl_bounce_min_scroll', true );
    $frequency       = get_post_meta( $post->ID, '_bl_bounce_frequency', true );
    $target_type     = get_post_meta( $post->ID, '_bl_bounce_target_type', true );
    $link_id         = get_post_meta( $post->ID, '_bl_bounce_link_id', true );
    $link_type       = get_post_meta( $post->ID, '_bl_bounce_link_type', true );
    $custom_url      = get_post_meta( $post->ID, '_bl_bounce_custom_url', true );
    $note            = get_post_meta( $post->ID, '_bl_bounce_note', true );

    if ( ! is_array( $post_types ) ) {
        $post_types = array( 'review' );
    }

    if ( $active === '' ) {
        $active = '1';
    }

    if ( $priority === '' ) {
        $priority = 10;
    }

    if ( $min_time === '' ) {
        $min_time = 10;
    }

    if ( $min_scroll === '' ) {
        $min_scroll = 0;
    }

    if ( $frequency === '' ) {
        $frequency = 'session';
    }

    if ( $target_type === '' ) {
        $target_type = 'review_link';
    }

    if ( $link_type === '' ) {
        $link_type = 'sales_page';
    }

    if ( $referrer_source === '' ) {
        $referrer_source = 'all';
    }

    if ( $device_type === '' ) {
        $device_type = 'all';
    }

    $available_post_types = bl_bounces_get_available_post_types();
    $links = bl_bounces_get_links();
    ?>

    <div class="bl-admin-grid bl-bounce-rule-main">
        <div class="bl-admin-card card">
            <h2>Status</h2>

            <div class="bl-bounce-field">
                <label>
                    <input type="checkbox" name="bl_bounce_active" value="1" <?php checked( $active, '1' ); ?>>
                    Bounce ist aktiv
                </label>
            </div>

            <div class="bl-bounce-field">
                <label for="bl_bounce_frequency">Frequenz</label>
                <select id="bl_bounce_frequency" name="bl_bounce_frequency">
                    <option value="always" <?php selected( $frequency, 'always' ); ?>>Immer</option>
                    <option value="session" <?php selected( $frequency, 'session' ); ?>>Einmal pro Session</option>
                    <option value="day" <?php selected( $frequency, 'day' ); ?>>Einmal pro Tag</option>
                    <option value="week" <?php selected( $frequency, 'week' ); ?>>Einmal pro 7 Tage</option>
                </select>
                <span class="bl-bounce-help">Für Affiliate Seiten ist „Einmal pro Session“ meistens der beste Standard.</span>
            </div>
        </div>

        <div class="bl-admin-card card">
            <h2>Auslösung</h2>

            <div class="bl-admin-grid">
                <div class="bl-bounce-field">
                    <label for="bl_bounce_min_time">Mindestzeit auf Seite in Sekunden</label>
                    <input type="number" id="bl_bounce_min_time" name="bl_bounce_min_time" value="<?php echo esc_attr( intval( $min_time ) ); ?>" min="0" step="1">
                </div>

                <div class="bl-bounce-field">
                    <label for="bl_bounce_min_scroll">Mindestscrolltiefe in Prozent</label>
                    <input type="number" id="bl_bounce_min_scroll" name="bl_bounce_min_scroll" value="<?php echo esc_attr( intval( $min_scroll ) ); ?>" min="0" max="100" step="1">
                    <span class="bl-bounce-help">0 bedeutet: Scrolltiefe ist egal.</span>
                </div>
            </div>
        </div>

        <div class="bl-admin-card card bl-bounce-card-full">
            <h2>Ziel</h2>

            <div class="bl-admin-grid">
                <div class="bl-bounce-field">
                    <label for="bl_bounce_target_type">Zieltyp</label>
                    <select id="bl_bounce_target_type" name="bl_bounce_target_type">
                        <option value="review_link" <?php selected( $target_type, 'review_link' ); ?>>Jeweiliger Beitrags-Link</option>
                        <option value="cloaked_link" <?php selected( $target_type, 'cloaked_link' ); ?>>Fester Link aus „Links“</option>
                        <option value="custom" <?php selected( $target_type, 'custom' ); ?>>Custom URL</option>
                    </select>
                    <span class="bl-bounce-help">„Jeweiliger Beitrags-Link“ nutzt automatisch den Link, der im aktuellen Erfahrungsbericht hinterlegt ist.</span>
                </div>

                <div class="bl-bounce-field">
                    <label for="bl_bounce_link_type">Linktyp</label>
                    <select id="bl_bounce_link_type" name="bl_bounce_link_type">
                        <option value="sales_page" <?php selected( $link_type, 'sales_page' ); ?>>Verkaufsseite-Link</option>
                        <option value="checkout" <?php selected( $link_type, 'checkout' ); ?>>Checkout-Link</option>
                    </select>
                </div>
            </div>

            <div class="bl-admin-grid">
                <div class="bl-bounce-field">
                    <label for="bl_bounce_link_id">Festen Link auswählen</label>
                    <select id="bl_bounce_link_id" name="bl_bounce_link_id">
                        <option value="0">Keinen Link auswählen</option>
                        <?php foreach ( $links as $link ) : ?>
                            <option value="<?php echo esc_attr( $link->ID ); ?>" <?php selected( intval( $link_id ), $link->ID ); ?>>
                                <?php echo esc_html( get_the_title( $link->ID ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="bl-bounce-help">Nur nötig, wenn „Fester Link aus Links“ gewählt ist.</span>
                </div>

                <div class="bl-bounce-field">
                    <label for="bl_bounce_custom_url">Custom URL</label>
                    <input type="url" id="bl_bounce_custom_url" name="bl_bounce_custom_url" value="<?php echo esc_attr( $custom_url ); ?>" placeholder="https://...">
                    <span class="bl-bounce-help">Nur nötig, wenn „Custom URL“ gewählt ist.</span>
                </div>
            </div>

            <?php $preview = bl_bounces_get_target_url_for_bounce( $post->ID, 0 ); ?>

            <?php if ( $preview ) : ?>
                <div class="bl-bounce-url-box">
                    <strong>Aktuelles Ziel:</strong><br>
                    <a href="<?php echo esc_url( $preview['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $preview['url'] ); ?></a>
                </div>
            <?php endif; ?>
        </div>

        <div class="bl-admin-card card bl-bounce-card-full">
            <details class="bl-bounce-details">
                <summary>Erweiterte Regeln</summary>

                <div class="bl-admin-grid">
                    <div class="bl-bounce-field">
                        <label for="bl_bounce_priority">Priorität</label>
                        <input type="number" id="bl_bounce_priority" name="bl_bounce_priority" value="<?php echo esc_attr( intval( $priority ) ); ?>" min="0" step="1">
                        <span class="bl-bounce-help">Höhere Zahl gewinnt, wenn mehrere Bounces passen.</span>
                    </div>

                    <div class="bl-bounce-field">
                        <label>Beitragstypen</label>
                        <div class="bl-bounce-checks">
                            <?php foreach ( $available_post_types as $type => $label ) : ?>
                                <label>
                                    <input type="checkbox" name="bl_bounce_post_types[]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, $post_types, true ) ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="bl-admin-grid">
                    <div class="bl-bounce-field">
                        <label for="bl_bounce_include_posts">Nur diese Beitrags-IDs</label>
                        <input type="text" id="bl_bounce_include_posts" name="bl_bounce_include_posts" value="<?php echo esc_attr( $include_posts ); ?>" placeholder="z. B. 12, 45, 88">
                        <span class="bl-bounce-help">Leer lassen, wenn alle passenden Seiten erlaubt sind.</span>
                    </div>

                    <div class="bl-bounce-field">
                        <label for="bl_bounce_exclude_posts">Diese Beitrags-IDs ausschließen</label>
                        <input type="text" id="bl_bounce_exclude_posts" name="bl_bounce_exclude_posts" value="<?php echo esc_attr( $exclude_posts ); ?>" placeholder="z. B. 33, 34">
                    </div>
                </div>

                <div class="bl-admin-grid">
                    <div class="bl-bounce-field">
                        <label for="bl_bounce_categories">Kategorie-IDs</label>
                        <input type="text" id="bl_bounce_categories" name="bl_bounce_categories" value="<?php echo esc_attr( $categories ); ?>" placeholder="optional, z. B. 4, 9">
                    </div>

                    <div class="bl-bounce-field">
                        <label for="bl_bounce_tags">Tag-IDs</label>
                        <input type="text" id="bl_bounce_tags" name="bl_bounce_tags" value="<?php echo esc_attr( $tags ); ?>" placeholder="optional, z. B. 7, 12">
                    </div>
                </div>

                <div class="bl-admin-grid">
                    <div class="bl-bounce-field">
                        <label for="bl_bounce_referrer_source">Referrer Quelle</label>
                        <select id="bl_bounce_referrer_source" name="bl_bounce_referrer_source">
                            <option value="all" <?php selected( $referrer_source, 'all' ); ?>>Alle</option>
                            <option value="Direkt" <?php selected( $referrer_source, 'Direkt' ); ?>>Direkt</option>
                            <option value="Google" <?php selected( $referrer_source, 'Google' ); ?>>Google</option>
                            <option value="Bing" <?php selected( $referrer_source, 'Bing' ); ?>>Bing</option>
                            <option value="Meta" <?php selected( $referrer_source, 'Meta' ); ?>>Meta</option>
                            <option value="YouTube" <?php selected( $referrer_source, 'YouTube' ); ?>>YouTube</option>
                            <option value="TikTok" <?php selected( $referrer_source, 'TikTok' ); ?>>TikTok</option>
                            <option value="Intern" <?php selected( $referrer_source, 'Intern' ); ?>>Intern</option>
                        </select>
                    </div>

                    <div class="bl-bounce-field">
                        <label for="bl_bounce_device_type">Gerät</label>
                        <select id="bl_bounce_device_type" name="bl_bounce_device_type">
                            <option value="all" <?php selected( $device_type, 'all' ); ?>>Alle</option>
                            <option value="desktop" <?php selected( $device_type, 'desktop' ); ?>>Desktop</option>
                            <option value="mobile" <?php selected( $device_type, 'mobile' ); ?>>Mobile</option>
                            <option value="tablet" <?php selected( $device_type, 'tablet' ); ?>>Tablet</option>
                        </select>
                    </div>
                </div>

                <div class="bl-bounce-field">
                    <label for="bl_bounce_note">Interne Notiz</label>
                    <textarea id="bl_bounce_note" name="bl_bounce_note" rows="4"><?php echo esc_textarea( $note ); ?></textarea>
                </div>
            </details>
        </div>
    </div>

    <?php
}

function bl_bounces_save_meta( $post_id ) {
    if ( get_post_type( $post_id ) !== 'bl_bounce' ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( empty( $_POST['bl_bounces_nonce'] ) || ! wp_verify_nonce( $_POST['bl_bounces_nonce'], 'bl_bounces_save_meta' ) ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $post_types = isset( $_POST['bl_bounce_post_types'] ) && is_array( $_POST['bl_bounce_post_types'] )
        ? array_values( array_unique( array_filter( array_map( 'sanitize_key', wp_unslash( $_POST['bl_bounce_post_types'] ) ) ) ) )
        : array();

    if ( empty( $post_types ) ) {
        $post_types = array( 'review' );
    }

    $frequency = isset( $_POST['bl_bounce_frequency'] )
        ? sanitize_key( wp_unslash( $_POST['bl_bounce_frequency'] ) )
        : 'session';

    if ( ! in_array( $frequency, array( 'always', 'session', 'day', 'week' ), true ) ) {
        $frequency = 'session';
    }

    $target_type = isset( $_POST['bl_bounce_target_type'] )
        ? sanitize_key( wp_unslash( $_POST['bl_bounce_target_type'] ) )
        : 'review_link';

    if ( ! in_array( $target_type, array( 'review_link', 'cloaked_link', 'custom' ), true ) ) {
        $target_type = 'review_link';
    }

    $link_type = isset( $_POST['bl_bounce_link_type'] )
        ? sanitize_key( wp_unslash( $_POST['bl_bounce_link_type'] ) )
        : 'sales_page';

    if ( ! in_array( $link_type, array( 'sales_page', 'checkout' ), true ) ) {
        $link_type = 'sales_page';
    }

    update_post_meta( $post_id, '_bl_bounce_active', isset( $_POST['bl_bounce_active'] ) ? '1' : '0' );
    update_post_meta( $post_id, '_bl_bounce_priority', isset( $_POST['bl_bounce_priority'] ) ? intval( $_POST['bl_bounce_priority'] ) : 10 );
    update_post_meta( $post_id, '_bl_bounce_post_types', $post_types );
    update_post_meta( $post_id, '_bl_bounce_include_posts', isset( $_POST['bl_bounce_include_posts'] ) ? sanitize_text_field( wp_unslash( $_POST['bl_bounce_include_posts'] ) ) : '' );
    update_post_meta( $post_id, '_bl_bounce_exclude_posts', isset( $_POST['bl_bounce_exclude_posts'] ) ? sanitize_text_field( wp_unslash( $_POST['bl_bounce_exclude_posts'] ) ) : '' );
    update_post_meta( $post_id, '_bl_bounce_categories', isset( $_POST['bl_bounce_categories'] ) ? sanitize_text_field( wp_unslash( $_POST['bl_bounce_categories'] ) ) : '' );
    update_post_meta( $post_id, '_bl_bounce_tags', isset( $_POST['bl_bounce_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['bl_bounce_tags'] ) ) : '' );
    update_post_meta( $post_id, '_bl_bounce_referrer_source', isset( $_POST['bl_bounce_referrer_source'] ) ? sanitize_text_field( wp_unslash( $_POST['bl_bounce_referrer_source'] ) ) : 'all' );
    update_post_meta( $post_id, '_bl_bounce_device_type', isset( $_POST['bl_bounce_device_type'] ) ? sanitize_key( wp_unslash( $_POST['bl_bounce_device_type'] ) ) : 'all' );
    update_post_meta( $post_id, '_bl_bounce_min_time', isset( $_POST['bl_bounce_min_time'] ) ? max( 0, intval( $_POST['bl_bounce_min_time'] ) ) : 10 );
    update_post_meta( $post_id, '_bl_bounce_min_scroll', isset( $_POST['bl_bounce_min_scroll'] ) ? max( 0, min( 100, intval( $_POST['bl_bounce_min_scroll'] ) ) ) : 0 );
    update_post_meta( $post_id, '_bl_bounce_frequency', $frequency );
    update_post_meta( $post_id, '_bl_bounce_target_type', $target_type );
    update_post_meta( $post_id, '_bl_bounce_link_id', isset( $_POST['bl_bounce_link_id'] ) ? intval( $_POST['bl_bounce_link_id'] ) : 0 );
    update_post_meta( $post_id, '_bl_bounce_link_type', $link_type );
    update_post_meta( $post_id, '_bl_bounce_custom_url', isset( $_POST['bl_bounce_custom_url'] ) ? esc_url_raw( wp_unslash( $_POST['bl_bounce_custom_url'] ) ) : '' );
    update_post_meta( $post_id, '_bl_bounce_note', isset( $_POST['bl_bounce_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bl_bounce_note'] ) ) : '' );
}
add_action( 'save_post', 'bl_bounces_save_meta' );

function bl_bounces_csv_to_ids( $value ) {
    if ( empty( $value ) ) {
        return array();
    }

    return array_values( array_unique( array_filter( array_map( 'intval', explode( ',', $value ) ) ) ) );
}

function bl_bounces_get_referrer() {
    $referrer = wp_get_raw_referer();
    return $referrer ? esc_url_raw( $referrer ) : '';
}

function bl_bounces_get_referrer_source( $referrer = '' ) {
    if ( function_exists( 'bl_lc_get_referrer_source' ) ) {
        return bl_lc_get_referrer_source( $referrer );
    }

    if ( function_exists( 'bq_lc_get_referrer_source' ) ) {
        return bq_lc_get_referrer_source( $referrer );
    }

    if ( empty( $referrer ) ) {
        return 'Direkt';
    }

    $host = wp_parse_url( $referrer, PHP_URL_HOST );

    if ( empty( $host ) ) {
        return 'Unbekannt';
    }

    $host = strtolower( preg_replace( '/^www\./', '', $host ) );
    $site = wp_parse_url( home_url(), PHP_URL_HOST );
    $site = strtolower( preg_replace( '/^www\./', '', $site ) );

    if ( $host === $site ) {
        return 'Intern';
    }

    if ( strpos( $host, 'google.' ) !== false ) {
        return 'Google';
    }

    if ( strpos( $host, 'bing.' ) !== false ) {
        return 'Bing';
    }

    if ( strpos( $host, 'facebook.' ) !== false || strpos( $host, 'instagram.' ) !== false ) {
        return 'Meta';
    }

    if ( strpos( $host, 'youtube.' ) !== false || strpos( $host, 'youtu.be' ) !== false ) {
        return 'YouTube';
    }

    if ( strpos( $host, 'tiktok.' ) !== false ) {
        return 'TikTok';
    }

    return $host;
}

function bl_bounces_get_user_agent() {
    if ( function_exists( 'bl_lc_get_user_agent' ) ) {
        return bl_lc_get_user_agent();
    }

    if ( function_exists( 'bq_lc_get_user_agent' ) ) {
        return bq_lc_get_user_agent();
    }

    if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
        return '';
    }

    $user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

    return function_exists( 'mb_substr' )
        ? mb_substr( $user_agent, 0, 255 )
        : substr( $user_agent, 0, 255 );
}

function bl_bounces_is_bot( $user_agent = '' ) {
    if ( function_exists( 'bl_lc_is_bot' ) ) {
        return bl_lc_is_bot( $user_agent );
    }

    if ( function_exists( 'bq_lc_is_bot' ) ) {
        return bq_lc_is_bot( $user_agent );
    }

    if ( empty( $user_agent ) ) {
        $user_agent = bl_bounces_get_user_agent();
    }

    $ua = strtolower( $user_agent );

    foreach ( array( 'bot', 'crawl', 'spider', 'slurp', 'ahrefs', 'semrush', 'mj12', 'screaming', 'facebookexternalhit', 'google-inspectiontool', 'bingpreview', 'preview', 'uptime', 'monitor' ) as $bot ) {
        if ( strpos( $ua, $bot ) !== false ) {
            return true;
        }
    }

    return false;
}

function bl_bounces_get_device_type( $user_agent = '' ) {
    if ( function_exists( 'bl_lc_get_device_type' ) ) {
        return bl_lc_get_device_type( $user_agent );
    }

    if ( function_exists( 'bq_lc_get_device_type' ) ) {
        return bq_lc_get_device_type( $user_agent );
    }

    if ( empty( $user_agent ) ) {
        $user_agent = bl_bounces_get_user_agent();
    }

    $ua = strtolower( $user_agent );

    if ( strpos( $ua, 'ipad' ) !== false || strpos( $ua, 'tablet' ) !== false ) {
        return 'tablet';
    }

    if ( strpos( $ua, 'mobile' ) !== false || strpos( $ua, 'iphone' ) !== false || strpos( $ua, 'android' ) !== false ) {
        return 'mobile';
    }

    return 'desktop';
}

function bl_bounces_get_ip_hash() {
    if ( function_exists( 'bl_lc_get_ip_hash' ) ) {
        return bl_lc_get_ip_hash();
    }

    if ( function_exists( 'bq_lc_get_ip_hash' ) ) {
        return bq_lc_get_ip_hash();
    }

    if ( empty( $_SERVER['REMOTE_ADDR'] ) ) {
        return '';
    }

    $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );

    return $ip ? hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ) : '';
}

function bl_bounces_get_session_id() {
    if ( function_exists( 'bl_lc_get_session_id' ) ) {
        return bl_lc_get_session_id();
    }

    if ( function_exists( 'bq_lc_get_session_id' ) ) {
        return bq_lc_get_session_id();
    }

    $cookie_name = 'bl_analytics_sid';

    if ( isset( $_COOKIE[ $cookie_name ] ) ) {
        $session_id = sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) );

        if ( preg_match( '/^[a-f0-9]{64}$/', $session_id ) ) {
            return $session_id;
        }
    }

    $session_id = hash( 'sha256', wp_generate_uuid4() . microtime( true ) . wp_rand() );

    if ( ! headers_sent() ) {
        setcookie(
            $cookie_name,
            $session_id,
            time() + MONTH_IN_SECONDS,
            COOKIEPATH ? COOKIEPATH : '/',
            COOKIE_DOMAIN,
            is_ssl(),
            true
        );
    }

    $_COOKIE[ $cookie_name ] = $session_id;

    return $session_id;
}

function bl_bounces_cookie_name( $bounce_id ) {
    return 'bl_bounce_seen_' . intval( $bounce_id );
}

function bl_bounces_frequency_allows( $bounce_id, $frequency ) {
    if ( $frequency === 'always' ) {
        return true;
    }

    $cookie_name = bl_bounces_cookie_name( $bounce_id );

    return empty( $_COOKIE[ $cookie_name ] );
}

function bl_bounces_get_selected_link_id_from_source( $source_id ) {
    $source_id = intval( $source_id );

    if ( $source_id <= 0 ) {
        return 0;
    }

    $possible_meta_keys = array(
        '_bl_selected_cloaked_link',
        '_bq_selected_cloaked_link',
        'bl_selected_cloaked_link',
        'bq_selected_cloaked_link',
    );

    foreach ( $possible_meta_keys as $meta_key ) {
        $link_id = intval( get_post_meta( $source_id, $meta_key, true ) );

        if ( $link_id > 0 && get_post_type( $link_id ) === 'cloaked_link' ) {
            return $link_id;
        }
    }

    return 0;
}

function bl_bounces_get_matching_bounce( $source_id ) {
    $source_id = intval( $source_id );

    if ( $source_id <= 0 ) {
        return false;
    }

    $source_type = get_post_type( $source_id );

    if ( ! $source_type ) {
        return false;
    }

    $referrer = bl_bounces_get_referrer();
    $referrer_source = bl_bounces_get_referrer_source( $referrer );
    $user_agent = bl_bounces_get_user_agent();
    $device_type = bl_bounces_get_device_type( $user_agent );

    $bounces = get_posts( array(
        'post_type'      => 'bl_bounce',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_bl_bounce_priority',
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC',
    ) );

    foreach ( $bounces as $bounce ) {
        $bounce_id = intval( $bounce->ID );

        if ( get_post_meta( $bounce_id, '_bl_bounce_active', true ) !== '1' ) {
            continue;
        }

        $post_types = get_post_meta( $bounce_id, '_bl_bounce_post_types', true );

        if ( ! is_array( $post_types ) || ! in_array( $source_type, $post_types, true ) ) {
            continue;
        }

        $include_posts = bl_bounces_csv_to_ids( get_post_meta( $bounce_id, '_bl_bounce_include_posts', true ) );

        if ( ! empty( $include_posts ) && ! in_array( $source_id, $include_posts, true ) ) {
            continue;
        }

        $exclude_posts = bl_bounces_csv_to_ids( get_post_meta( $bounce_id, '_bl_bounce_exclude_posts', true ) );

        if ( ! empty( $exclude_posts ) && in_array( $source_id, $exclude_posts, true ) ) {
            continue;
        }

        $categories = bl_bounces_csv_to_ids( get_post_meta( $bounce_id, '_bl_bounce_categories', true ) );

        if ( ! empty( $categories ) ) {
            $post_categories = wp_get_post_categories( $source_id );

            if ( empty( array_intersect( $categories, $post_categories ) ) ) {
                continue;
            }
        }

        $tags = bl_bounces_csv_to_ids( get_post_meta( $bounce_id, '_bl_bounce_tags', true ) );

        if ( ! empty( $tags ) ) {
            $post_tags = wp_get_post_tags( $source_id, array( 'fields' => 'ids' ) );

            if ( empty( array_intersect( $tags, $post_tags ) ) ) {
                continue;
            }
        }

        $wanted_referrer = get_post_meta( $bounce_id, '_bl_bounce_referrer_source', true );

        if ( $wanted_referrer && $wanted_referrer !== 'all' && $wanted_referrer !== $referrer_source ) {
            continue;
        }

        $wanted_device = get_post_meta( $bounce_id, '_bl_bounce_device_type', true );

        if ( $wanted_device && $wanted_device !== 'all' && $wanted_device !== $device_type ) {
            continue;
        }

        $frequency = get_post_meta( $bounce_id, '_bl_bounce_frequency', true );

        if ( ! bl_bounces_frequency_allows( $bounce_id, $frequency ) ) {
            continue;
        }

        $target = bl_bounces_get_target_url_for_bounce( $bounce_id, $source_id );

        if ( ! $target ) {
            continue;
        }

        return array(
            'bounce_id'       => $bounce_id,
            'source_id'       => $source_id,
            'source_type'     => $source_type,
            'target'          => $target,
            'min_time'        => max( 0, intval( get_post_meta( $bounce_id, '_bl_bounce_min_time', true ) ) ),
            'min_scroll'      => max( 0, min( 100, intval( get_post_meta( $bounce_id, '_bl_bounce_min_scroll', true ) ) ) ),
            'frequency'       => $frequency ? $frequency : 'session',
            'referrer'        => $referrer,
            'referrer_source' => $referrer_source,
            'device_type'     => $device_type,
        );
    }

    return false;
}

function bl_bounces_get_target_url_for_bounce( $bounce_id, $source_id = 0 ) {
    $bounce_id = intval( $bounce_id );
    $source_id = intval( $source_id );

    if ( $bounce_id <= 0 ) {
        return false;
    }

    $target_type = get_post_meta( $bounce_id, '_bl_bounce_target_type', true );

    if ( ! in_array( $target_type, array( 'review_link', 'cloaked_link', 'custom' ), true ) ) {
        $target_type = 'review_link';
    }

    $link_type = get_post_meta( $bounce_id, '_bl_bounce_link_type', true );

    if ( ! in_array( $link_type, array( 'sales_page', 'checkout' ), true ) ) {
        $link_type = 'sales_page';
    }

    if ( $target_type === 'custom' ) {
        $custom_url = get_post_meta( $bounce_id, '_bl_bounce_custom_url', true );

        if ( ! $custom_url ) {
            return false;
        }

        return array(
            'url'         => esc_url_raw( $custom_url ),
            'target_type' => 'custom',
            'link_id'     => 0,
            'link_type'   => '',
        );
    }

    if ( $target_type === 'review_link' ) {
        $link_id = bl_bounces_get_selected_link_id_from_source( $source_id );

        if ( $link_id <= 0 ) {
            return false;
        }
    } else {
        $link_id = intval( get_post_meta( $bounce_id, '_bl_bounce_link_id', true ) );

        if ( $link_id <= 0 || get_post_type( $link_id ) !== 'cloaked_link' ) {
            return false;
        }
    }

    if ( function_exists( 'bl_get_tracking_link' ) ) {
        $source_type = $source_id ? get_post_type( $source_id ) : 'unknown';
        $tracking = bl_get_tracking_link( $link_id, $source_id, $source_type, $link_type, 'bounce' );

        if ( $tracking && ! empty( $tracking['url'] ) ) {
            return array(
                'url'         => esc_url_raw( $tracking['url'] ),
                'target_type' => $target_type,
                'link_id'     => $link_id,
                'link_type'   => $link_type,
            );
        }
    }

    if ( function_exists( 'bq_get_tracking_link' ) ) {
        $source_type = $source_id ? get_post_type( $source_id ) : 'unknown';
        $tracking = bq_get_tracking_link( $link_id, $source_id, $source_type, $link_type, 'bounce' );

        if ( $tracking && ! empty( $tracking['url'] ) ) {
            return array(
                'url'         => esc_url_raw( $tracking['url'] ),
                'target_type' => $target_type,
                'link_id'     => $link_id,
                'link_type'   => $link_type,
            );
        }
    }

    $base_url = get_permalink( $link_id );

    if ( ! $base_url ) {
        return false;
    }

    $url = $link_type === 'checkout'
        ? trailingslashit( $base_url ) . 'checkout/'
        : $base_url;

    if ( $source_id > 0 ) {
        $url = add_query_arg( array(
            'src_type' => get_post_type( $source_id ),
            'src_id'   => $source_id,
        ), $url );
    }

    return array(
        'url'         => esc_url_raw( $url ),
        'target_type' => $target_type,
        'link_id'     => $link_id,
        'link_type'   => $link_type,
    );
}

function bl_bounces_frontend_script() {
    if ( ! is_singular() ) {
        return;
    }

    global $post;

    if ( ! $post instanceof WP_Post ) {
        return;
    }

    if ( is_singular( 'bl_bounce' ) || is_singular( 'cloaked_link' ) ) {
        return;
    }

    $match = bl_bounces_get_matching_bounce( $post->ID );

    if ( ! $match ) {
        return;
    }

    $session_id = bl_bounces_get_session_id();
    $nonce = wp_create_nonce( 'bl_bounces_track' );
    ?>
    <script>
        (function() {
            var config = <?php echo wp_json_encode( array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => $nonce,
                'bounceId'   => intval( $match['bounce_id'] ),
                'sourceId'   => intval( $match['source_id'] ),
                'sourceType' => $match['source_type'],
                'targetUrl'  => $match['target']['url'],
                'targetType' => $match['target']['target_type'],
                'linkId'     => intval( $match['target']['link_id'] ),
                'linkType'   => $match['target']['link_type'],
                'minTime'    => intval( $match['min_time'] ),
                'minScroll'  => intval( $match['min_scroll'] ),
                'frequency'  => $match['frequency'],
                'sessionId'  => $session_id,
            ) ); ?>;

            var initialUrl = window.location.href.split('#')[0];
            var startedAt = Date.now();
            var maxScroll = 0;
            var armed = false;
            var historyPushed = false;
            var redirected = false;

            function getTimeOnPage() {
                return Math.max(0, Math.round((Date.now() - startedAt) / 1000));
            }

            function updateScrollDepth() {
                var doc = document.documentElement;
                var body = document.body;
                var scrollTop = window.pageYOffset || doc.scrollTop || body.scrollTop || 0;
                var scrollHeight = Math.max(body.scrollHeight, body.offsetHeight, doc.clientHeight, doc.scrollHeight, doc.offsetHeight);
                var viewport = window.innerHeight || doc.clientHeight || 0;
                var scrollable = scrollHeight - viewport;

                if (scrollable <= 0) {
                    maxScroll = 100;
                    return;
                }

                var depth = Math.round((scrollTop / scrollable) * 100);
                maxScroll = Math.max(maxScroll, Math.min(100, Math.max(0, depth)));
            }

            function canArm() {
                updateScrollDepth();

                if (getTimeOnPage() < config.minTime) {
                    return false;
                }

                if (config.minScroll > 0 && maxScroll < config.minScroll) {
                    return false;
                }

                return true;
            }

            function setSeenCookie() {
                if (config.frequency === 'always') {
                    return;
                }

                var cookieName = 'bl_bounce_seen_' + config.bounceId;
                var expires = '';

                if (config.frequency === 'day') {
                    expires = '; max-age=' + (24 * 60 * 60);
                }

                if (config.frequency === 'week') {
                    expires = '; max-age=' + (7 * 24 * 60 * 60);
                }

                document.cookie = cookieName + '=1; path=/' + expires + '; SameSite=Lax';
            }

            function buildPayload(eventName) {
                updateScrollDepth();

                return {
                    action: 'bl_bounces_track',
                    nonce: config.nonce,
                    bounce_id: config.bounceId,
                    source_id: config.sourceId,
                    source_type: config.sourceType,
                    session_id: config.sessionId,
                    event_name: eventName,
                    target_type: config.targetType,
                    target_url: config.targetUrl,
                    link_id: config.linkId,
                    link_type: config.linkType,
                    time_on_page: getTimeOnPage(),
                    scroll_depth: maxScroll,
                    referrer: document.referrer || ''
                };
            }

            function track(eventName, beacon) {
                var data = buildPayload(eventName);
                var formData = new FormData();

                Object.keys(data).forEach(function(key) {
                    formData.append(key, data[key]);
                });

                if (beacon && navigator.sendBeacon) {
                    navigator.sendBeacon(config.ajaxUrl, formData);
                    return;
                }

                fetch(config.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                }).catch(function() {});
            }

            function buildRedirectUrl() {
                if (!config.linkId) {
                    return config.targetUrl;
                }

                try {
                    var url = new URL(config.targetUrl, window.location.href);
                    url.searchParams.set('bl_sid', config.sessionId);
                    url.searchParams.set('bl_time', getTimeOnPage());
                    url.searchParams.set('bl_scroll', maxScroll);
                    url.searchParams.set('bl_cta', 'bounce');
                    return url.toString();
                } catch (e) {
                    return config.targetUrl;
                }
            }

            function armBounce() {
                if (armed || historyPushed || !canArm()) {
                    return;
                }

                armed = true;
                historyPushed = true;

                try {
                    window.history.pushState({blBounce: true}, '', window.location.href);
                    track('armed', true);
                } catch (e) {}
            }

            function redirectToBounce() {
                if (redirected) {
                    return;
                }

                redirected = true;
                updateScrollDepth();
                setSeenCookie();
                track('redirect', true);
                window.location.href = buildRedirectUrl();
            }

            window.addEventListener('scroll', function() {
                updateScrollDepth();
                armBounce();
            }, { passive: true });

            window.addEventListener('resize', function() {
                updateScrollDepth();
                armBounce();
            });

            window.addEventListener('load', function() {
                updateScrollDepth();

                var interval = setInterval(function() {
                    if (armed) {
                        clearInterval(interval);
                        return;
                    }

                    armBounce();
                }, 1000);
            });

            window.addEventListener('popstate', function() {
                if (!armed || redirected) {
                    return;
                }

                if (window.location.hash !== '') {
                    return;
                }

                if (window.location.href.split('#')[0] === initialUrl) {
                    redirectToBounce();
                }
            });
        })();
    </script>
    <?php
}
add_action( 'wp_footer', 'bl_bounces_frontend_script', 97 );

function bl_bounces_track_ajax() {
    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'bl_bounces_track' ) ) {
        wp_send_json_error( array( 'message' => 'invalid_nonce' ), 403 );
    }

    global $wpdb;

    $table = $wpdb->prefix . 'bl_bounce_events';

    $event_name = isset( $_POST['event_name'] ) ? sanitize_key( wp_unslash( $_POST['event_name'] ) ) : '';

    if ( ! in_array( $event_name, array( 'armed', 'redirect' ), true ) ) {
        wp_send_json_error( array( 'message' => 'invalid_event' ), 400 );
    }

    $session_id = isset( $_POST['session_id'] ) ? sanitize_text_field( wp_unslash( $_POST['session_id'] ) ) : bl_bounces_get_session_id();

    if ( ! preg_match( '/^[a-f0-9]{64}$/', $session_id ) ) {
        $session_id = bl_bounces_get_session_id();
    }

    $user_agent = bl_bounces_get_user_agent();
    $referrer = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';

    $wpdb->insert(
        $table,
        array(
            'bounce_id'       => isset( $_POST['bounce_id'] ) ? intval( $_POST['bounce_id'] ) : 0,
            'source_id'       => isset( $_POST['source_id'] ) ? intval( $_POST['source_id'] ) : 0,
            'source_type'     => isset( $_POST['source_type'] ) ? sanitize_key( wp_unslash( $_POST['source_type'] ) ) : '',
            'session_id'      => $session_id,
            'event_name'      => $event_name,
            'target_type'     => isset( $_POST['target_type'] ) ? sanitize_key( wp_unslash( $_POST['target_type'] ) ) : '',
            'target_url'      => isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : '',
            'link_id'         => isset( $_POST['link_id'] ) ? intval( $_POST['link_id'] ) : 0,
            'link_type'       => isset( $_POST['link_type'] ) ? sanitize_key( wp_unslash( $_POST['link_type'] ) ) : '',
            'time_on_page'    => isset( $_POST['time_on_page'] ) ? max( 0, intval( $_POST['time_on_page'] ) ) : null,
            'scroll_depth'    => isset( $_POST['scroll_depth'] ) ? max( 0, min( 100, intval( $_POST['scroll_depth'] ) ) ) : null,
            'referrer'        => $referrer,
            'referrer_source' => bl_bounces_get_referrer_source( $referrer ),
            'device_type'     => bl_bounces_get_device_type( $user_agent ),
            'user_agent'      => $user_agent,
            'ip_hash'         => bl_bounces_get_ip_hash(),
            'is_bot'          => bl_bounces_is_bot( $user_agent ) ? 1 : 0,
            'created_at'      => current_time( 'mysql' ),
        ),
        array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
    );

    wp_send_json_success( array( 'tracked' => true ) );
}
add_action( 'wp_ajax_bl_bounces_track', 'bl_bounces_track_ajax' );
add_action( 'wp_ajax_nopriv_bl_bounces_track', 'bl_bounces_track_ajax' );

function bl_bounces_build_where( $period, $include_bots = false ) {
    global $wpdb;

    $conditions = array();

    if ( $period !== 'all' ) {
        $conditions[] = $wpdb->prepare(
            'created_at >= DATE_SUB(%s, INTERVAL %d DAY)',
            current_time( 'mysql' ),
            max( 1, intval( $period ) )
        );
    }

    if ( ! $include_bots ) {
        $conditions[] = 'is_bot = 0';
    }

    return $conditions ? 'WHERE ' . implode( ' AND ', $conditions ) : '';
}

function bl_bounces_get_period() {
    $allowed = array( '7', '30', '90', '180', 'all' );

    $period = isset( $_GET['period'] )
        ? sanitize_text_field( wp_unslash( $_GET['period'] ) )
        : '30';

    if ( ! in_array( $period, $allowed, true ) ) {
        return '30';
    }

    return $period;
}

function bl_bounces_include_bots() {
    return isset( $_GET['include_bots'] ) && $_GET['include_bots'] === '1';
}

function bl_bounces_render_period_filter() {
    $period = bl_bounces_get_period();
    $include_bots = bl_bounces_include_bots();
    ?>
    <form method="get" class="bl-admin-filter">
        <input type="hidden" name="post_type" value="bl_bounce">
        <input type="hidden" name="page" value="bl-bounce-analytics">

        <label for="period"><strong>Zeitraum:</strong></label>
        <select name="period" id="period">
            <option value="7" <?php selected( $period, '7' ); ?>>Letzte 7 Tage</option>
            <option value="30" <?php selected( $period, '30' ); ?>>Letzte 30 Tage</option>
            <option value="90" <?php selected( $period, '90' ); ?>>Letzte 90 Tage</option>
            <option value="180" <?php selected( $period, '180' ); ?>>Letzte 180 Tage</option>
            <option value="all" <?php selected( $period, 'all' ); ?>>Gesamt</option>
        </select>

        <button type="submit" class="button button-primary">Anzeigen</button>

        <details>
            <summary>Erweiterte Filter</summary>
            <label>
                <input type="checkbox" name="include_bots" value="1" <?php checked( $include_bots ); ?>>
                Bots einbeziehen
            </label>
        </details>
    </form>
    <?php
}

function bl_bounces_percent( $part, $total ) {
    $part = floatval( $part );
    $total = floatval( $total );

    if ( $total <= 0 ) {
        return 0;
    }

    return ( $part / $total ) * 100;
}

function bl_bounces_format_percent( $value ) {
    return number_format_i18n( round( floatval( $value ), 1 ), 1 ) . ' %';
}

function bl_bounces_source_label( $source_type, $source_id ) {
    $source_id = intval( $source_id );

    if ( $source_id > 0 ) {
        $title = get_the_title( $source_id );

        if ( $title ) {
            return $title . ' (' . $source_type . ')';
        }
    }

    return $source_type ? $source_type : 'Unbekannt';
}

function bl_bounces_top_title( $items, $label_callback ) {
    if ( empty( $items ) ) {
        return '—';
    }

    $first = reset( $items );
    $label = call_user_func( $label_callback, $first );

    return $label ? $label : '—';
}

function bl_bounces_link_clicks_available() {
    global $wpdb;

    $table = $wpdb->prefix . 'bl_link_clicks';

    return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
}

function bl_bounces_build_link_click_where( $period, $include_bots = false, $extra = array() ) {
    global $wpdb;

    $conditions = array( "cta_position = 'bounce'" );

    if ( $period !== 'all' ) {
        $conditions[] = $wpdb->prepare(
            'clicked_at >= DATE_SUB(%s, INTERVAL %d DAY)',
            current_time( 'mysql' ),
            max( 1, intval( $period ) )
        );
    }

    if ( ! $include_bots ) {
        $conditions[] = 'is_bot = 0';
    }

    foreach ( $extra as $condition ) {
        if ( $condition ) {
            $conditions[] = $condition;
        }
    }

    return 'WHERE ' . implode( ' AND ', $conditions );
}

function bl_bounces_get_bounce_link_clicks( $period, $include_bots = false ) {
    global $wpdb;

    if ( ! bl_bounces_link_clicks_available() ) {
        return array(
            'sales_page' => 0,
            'checkout'   => 0,
            'total'      => 0,
        );
    }

    $table = $wpdb->prefix . 'bl_link_clicks';
    $where = bl_bounces_build_link_click_where( $period, $include_bots );

    $row = $wpdb->get_row(
        "SELECT
            SUM(CASE WHEN link_type = 'sales_page' THEN 1 ELSE 0 END) AS sales_page,
            SUM(CASE WHEN link_type = 'checkout' THEN 1 ELSE 0 END) AS checkout,
            COUNT(*) AS total
         FROM {$table}
         {$where}"
    );

    return array(
        'sales_page' => $row ? intval( $row->sales_page ) : 0,
        'checkout'   => $row ? intval( $row->checkout ) : 0,
        'total'      => $row ? intval( $row->total ) : 0,
    );
}

function bl_bounces_render_analytics_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $wpdb;

    $table = $wpdb->prefix . 'bl_bounce_events';
    $period = bl_bounces_get_period();
    $include_bots = bl_bounces_include_bots();
    $where = bl_bounces_build_where( $period, $include_bots );

    $armed = intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where}" . ( $where ? " AND event_name = 'armed'" : " WHERE event_name = 'armed'" ) ) );
    $redirects = intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where}" . ( $where ? " AND event_name = 'redirect'" : " WHERE event_name = 'redirect'" ) ) );
    $avg_time = intval( $wpdb->get_var( "SELECT AVG(time_on_page) FROM {$table} {$where}" . ( $where ? " AND event_name = 'redirect' AND time_on_page IS NOT NULL" : " WHERE event_name = 'redirect' AND time_on_page IS NOT NULL" ) ) );
    $avg_scroll = intval( $wpdb->get_var( "SELECT AVG(scroll_depth) FROM {$table} {$where}" . ( $where ? " AND event_name = 'redirect' AND scroll_depth IS NOT NULL" : " WHERE event_name = 'redirect' AND scroll_depth IS NOT NULL" ) ) );
    $bounce_link_clicks = bl_bounces_get_bounce_link_clicks( $period, $include_bots );

    $top_bounces = $wpdb->get_results(
        "SELECT bounce_id,
            COUNT(CASE WHEN event_name = 'armed' THEN 1 END) AS armed_count,
            COUNT(CASE WHEN event_name = 'redirect' THEN 1 END) AS redirect_count,
            COUNT(DISTINCT session_id) AS unique_sessions,
            AVG(CASE WHEN event_name = 'redirect' THEN time_on_page END) AS avg_time,
            AVG(CASE WHEN event_name = 'redirect' THEN scroll_depth END) AS avg_scroll
         FROM {$table}
         {$where}
         GROUP BY bounce_id
         ORDER BY redirect_count DESC
         LIMIT 20"
    );

    $top_sources = $wpdb->get_results(
        "SELECT source_type, source_id,
            COUNT(CASE WHEN event_name = 'armed' THEN 1 END) AS armed_count,
            COUNT(CASE WHEN event_name = 'redirect' THEN 1 END) AS redirect_count
         FROM {$table}
         {$where}
         GROUP BY source_type, source_id
         ORDER BY redirect_count DESC
         LIMIT 20"
    );

    $top_devices = $wpdb->get_results(
        "SELECT device_type, COUNT(*) AS redirects
         FROM {$table}
         {$where}" . ( $where ? " AND event_name = 'redirect'" : " WHERE event_name = 'redirect'" ) . "
         GROUP BY device_type
         ORDER BY redirects DESC
         LIMIT 8"
    );

    $top_referrers = $wpdb->get_results(
        "SELECT referrer_source, COUNT(*) AS redirects
         FROM {$table}
         {$where}" . ( $where ? " AND event_name = 'redirect'" : " WHERE event_name = 'redirect'" ) . "
         GROUP BY referrer_source
         ORDER BY redirects DESC
         LIMIT 8"
    );

    $top_bounce_name = bl_bounces_top_title( $top_bounces, function( $item ) {
        return get_the_title( intval( $item->bounce_id ) ) ?: 'Unbekannt';
    } );

    $top_source_name = bl_bounces_top_title( $top_sources, function( $item ) {
        return bl_bounces_source_label( $item->source_type, $item->source_id );
    } );
    ?>

    <div class="wrap bl-admin-wrap">
        <h1>Bounce Analytics</h1>

        <?php bl_bounces_render_period_filter(); ?>

        <div class="bl-admin-kpis bl-admin-kpis-5">
            <div class="bl-admin-kpi card"><strong>Bounce bereit</strong><span><?php echo esc_html( number_format_i18n( $armed ) ); ?></span></div>
            <div class="bl-admin-kpi card"><strong>Weiterleitungen</strong><span><?php echo esc_html( number_format_i18n( $redirects ) ); ?></span></div>
            <div class="bl-admin-kpi card"><strong>Redirect Rate</strong><span><?php echo esc_html( bl_bounces_format_percent( bl_bounces_percent( $redirects, $armed ) ) ); ?></span></div>
            <div class="bl-admin-kpi card"><strong>Verkaufsseite-Klicks</strong><span><?php echo esc_html( number_format_i18n( $bounce_link_clicks['sales_page'] ) ); ?></span></div>
            <div class="bl-admin-kpi card"><strong>Checkout-Klicks</strong><span><?php echo esc_html( number_format_i18n( $bounce_link_clicks['checkout'] ) ); ?></span></div>
        </div>

        <div class="bl-admin-grid">
            <div class="bl-admin-card card">
                <h2>Top Bounces</h2>
                <p class="bl-bounce-inline-note"><strong><?php echo esc_html( $top_bounce_name ); ?></strong></p>
                <div class="bl-bounce-chart-box">
                    <canvas id="blBounceTopChart"></canvas>
                </div>
            </div>

            <div class="bl-admin-card card">
                <h2>Top Quellen</h2>
                <p class="bl-bounce-inline-note"><strong><?php echo esc_html( $top_source_name ); ?></strong></p>
                <div class="bl-bounce-chart-box">
                    <canvas id="blBounceSourcesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="bl-admin-card card bl-bounce-card-full" style="margin-top:18px;">
            <h2>Performance nach Bounce</h2>

            <table class="widefat striped">
                <thead>
                <tr>
                    <th>Bounce</th>
                    <th>Bounce bereit</th>
                    <th>Weiterleitungen</th>
                    <th>Redirect Rate</th>
                    <th>Bearbeiten</th>
                </tr>
                </thead>
                <tbody>
                <?php if ( $top_bounces ) : ?>
                    <?php foreach ( $top_bounces as $item ) : ?>
                        <?php $rate = bl_bounces_percent( $item->redirect_count, $item->armed_count ); ?>
                        <tr>
                            <td><?php echo esc_html( get_the_title( intval( $item->bounce_id ) ) ?: 'Unbekannt' ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->armed_count ) ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->redirect_count ) ) ); ?></td>
                            <td><?php echo esc_html( bl_bounces_format_percent( $rate ) ); ?></td>
                            <td>
                                <?php if ( get_edit_post_link( intval( $item->bounce_id ) ) ) : ?>
                                    <a href="<?php echo esc_url( get_edit_post_link( intval( $item->bounce_id ) ) ); ?>">Bearbeiten</a>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="5">Noch keine Daten vorhanden.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="bl-admin-card card bl-bounce-card-full" style="margin-top:18px;">
            <h2>Performance nach Quelle</h2>

            <table class="widefat striped">
                <thead>
                <tr>
                    <th>Quelle</th>
                    <th>Bounce bereit</th>
                    <th>Weiterleitungen</th>
                    <th>Redirect Rate</th>
                    <th>Bearbeiten</th>
                </tr>
                </thead>
                <tbody>
                <?php if ( $top_sources ) : ?>
                    <?php foreach ( $top_sources as $item ) : ?>
                        <?php $rate = bl_bounces_percent( $item->redirect_count, $item->armed_count ); ?>
                        <tr>
                            <td><?php echo esc_html( bl_bounces_source_label( $item->source_type, $item->source_id ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->armed_count ) ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->redirect_count ) ) ); ?></td>
                            <td><?php echo esc_html( bl_bounces_format_percent( $rate ) ); ?></td>
                            <td>
                                <?php if ( $item->source_id && get_edit_post_link( intval( $item->source_id ) ) ) : ?>
                                    <a href="<?php echo esc_url( get_edit_post_link( intval( $item->source_id ) ) ); ?>">Bearbeiten</a>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="5">Noch keine Daten vorhanden.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <details class="bl-bounce-details">
            <summary>Technische Details</summary>

            <div class="bl-admin-grid">
                <div class="bl-admin-card card">
                    <h2>Geräte</h2>
                    <div class="bl-bounce-chart-box">
                        <canvas id="blBounceDevicesChart"></canvas>
                    </div>
                </div>

                <div class="bl-admin-card card">
                    <h2>Referrer</h2>
                    <div class="bl-bounce-chart-box">
                        <canvas id="blBounceReferrersChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="bl-admin-card card bl-bounce-card-full" style="margin-top:18px;">
                <h2>Debug Werte</h2>
                <p><strong>Ø Zeit bis Bounce:</strong> <?php echo esc_html( $avg_time ? $avg_time . 's' : '—' ); ?></p>
                <p><strong>Ø Scroll:</strong> <?php echo esc_html( $avg_scroll ? $avg_scroll . '%' : '—' ); ?></p>
                <p class="bl-bounce-muted">Diese Werte beziehen sich nur auf tatsächliche Bounce-Weiterleitungen und sind deshalb bewusst nicht in der Hauptansicht.</p>
            </div>
        </details>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Chart === 'undefined') {
                return;
            }

            var topCanvas = document.getElementById('blBounceTopChart');

            if (topCanvas) {
                new Chart(topCanvas, {
                    type: 'bar',
                    data: {
                        labels: <?php echo wp_json_encode( array_map( function( $item ) { return get_the_title( intval( $item->bounce_id ) ) ?: 'Unbekannt'; }, array_slice( $top_bounces, 0, 8 ) ) ); ?>,
                        datasets: [{
                            label: 'Weiterleitungen',
                            data: <?php echo wp_json_encode( array_map( function( $item ) { return intval( $item->redirect_count ); }, array_slice( $top_bounces, 0, 8 ) ) ); ?>,
                            backgroundColor: 'rgba(34, 113, 177, 0.75)',
                            borderColor: '#2271b1',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }

            var sourceCanvas = document.getElementById('blBounceSourcesChart');

            if (sourceCanvas) {
                new Chart(sourceCanvas, {
                    type: 'bar',
                    data: {
                        labels: <?php echo wp_json_encode( array_map( function( $item ) { return bl_bounces_source_label( $item->source_type, $item->source_id ); }, array_slice( $top_sources, 0, 8 ) ) ); ?>,
                        datasets: [{
                            label: 'Weiterleitungen',
                            data: <?php echo wp_json_encode( array_map( function( $item ) { return intval( $item->redirect_count ); }, array_slice( $top_sources, 0, 8 ) ) ); ?>,
                            backgroundColor: 'rgba(34, 113, 177, 0.75)',
                            borderColor: '#2271b1',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }

            var deviceCanvas = document.getElementById('blBounceDevicesChart');

            if (deviceCanvas) {
                new Chart(deviceCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: <?php echo wp_json_encode( array_map( function( $item ) { return $item->device_type ?: 'Unbekannt'; }, $top_devices ) ); ?>,
                        datasets: [{
                            data: <?php echo wp_json_encode( array_map( function( $item ) { return intval( $item->redirects ); }, $top_devices ) ); ?>,
                            backgroundColor: [
                                'rgba(34, 113, 177, 0.75)',
                                'rgba(214, 54, 56, 0.75)',
                                'rgba(0, 138, 32, 0.75)',
                                'rgba(153, 104, 0, 0.75)',
                                'rgba(80, 87, 94, 0.75)'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            }

            var referrerCanvas = document.getElementById('blBounceReferrersChart');

            if (referrerCanvas) {
                new Chart(referrerCanvas, {
                    type: 'bar',
                    data: {
                        labels: <?php echo wp_json_encode( array_map( function( $item ) { return $item->referrer_source ?: 'Unbekannt'; }, $top_referrers ) ); ?>,
                        datasets: [{
                            label: 'Weiterleitungen',
                            data: <?php echo wp_json_encode( array_map( function( $item ) { return intval( $item->redirects ); }, $top_referrers ) ); ?>,
                            backgroundColor: 'rgba(34, 113, 177, 0.75)',
                            borderColor: '#2271b1',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }
        });
    </script>

    <?php
}

function bl_bounces_render_single_analytics_meta_box( $post ) {
    global $wpdb;

    $table = $wpdb->prefix . 'bl_bounce_events';
    $bounce_id = intval( $post->ID );

    $armed = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE bounce_id = %d AND event_name = 'armed' AND is_bot = 0",
        $bounce_id
    ) ) );

    $redirects = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE bounce_id = %d AND event_name = 'redirect' AND is_bot = 0",
        $bounce_id
    ) ) );

    $avg_time = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT AVG(time_on_page) FROM {$table} WHERE bounce_id = %d AND event_name = 'redirect' AND time_on_page IS NOT NULL AND is_bot = 0",
        $bounce_id
    ) ) );

    $avg_scroll = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT AVG(scroll_depth) FROM {$table} WHERE bounce_id = %d AND event_name = 'redirect' AND scroll_depth IS NOT NULL AND is_bot = 0",
        $bounce_id
    ) ) );

    $recent = $wpdb->get_results( $wpdb->prepare(
        "SELECT source_type, source_id, event_name, time_on_page, scroll_depth, referrer_source, device_type, created_at
         FROM {$table}
         WHERE bounce_id = %d AND is_bot = 0
         ORDER BY created_at DESC
         LIMIT 15",
        $bounce_id
    ) );
    ?>

    <div class="bl-admin-kpis bl-admin-kpis-3">
        <div class="bl-admin-kpi card"><strong>Bounce bereit</strong><span><?php echo esc_html( number_format_i18n( $armed ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Weiterleitungen</strong><span><?php echo esc_html( number_format_i18n( $redirects ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Redirect Rate</strong><span><?php echo esc_html( bl_bounces_format_percent( bl_bounces_percent( $redirects, $armed ) ) ); ?></span></div>
    </div>

    <details class="bl-bounce-details">
        <summary>Technische Details</summary>

        <p><strong>Ø Zeit bis Bounce:</strong> <?php echo esc_html( $avg_time ? $avg_time . 's' : '—' ); ?></p>
        <p><strong>Ø Scroll:</strong> <?php echo esc_html( $avg_scroll ? $avg_scroll . '%' : '—' ); ?></p>

        <h3>Letzte Events</h3>

        <table class="widefat striped">
            <thead>
            <tr>
                <th>Zeitpunkt</th>
                <th>Event</th>
                <th>Quelle</th>
                <th>Zeit</th>
                <th>Scroll</th>
                <th>Referrer</th>
                <th>Gerät</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( $recent ) : ?>
                <?php foreach ( $recent as $event ) : ?>
                    <tr>
                        <td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $event->created_at ) ); ?></td>
                        <td><?php echo esc_html( $event->event_name ); ?></td>
                        <td><?php echo esc_html( bl_bounces_source_label( $event->source_type, $event->source_id ) ); ?></td>
                        <td><?php echo esc_html( $event->time_on_page !== null ? intval( $event->time_on_page ) . 's' : '—' ); ?></td>
                        <td><?php echo esc_html( $event->scroll_depth !== null ? intval( $event->scroll_depth ) . '%' : '—' ); ?></td>
                        <td><?php echo esc_html( $event->referrer_source ?: '—' ); ?></td>
                        <td><?php echo esc_html( $event->device_type ?: '—' ); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr><td colspan="7">Noch keine Daten vorhanden.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </details>

    <?php
}

