<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'BL_LINK_CLOAKING_DB_VERSION', '3.0.0' );

function bl_lc_create_tables() {
    global $wpdb;

    if ( get_option( 'bl_link_cloaking_db_version' ) === BL_LINK_CLOAKING_DB_VERSION ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset      = $wpdb->get_charset_collate();
    $clicks_table = $wpdb->prefix . 'bl_link_clicks';
    $views_table  = $wpdb->prefix . 'bl_review_views';

    $sql_clicks = "CREATE TABLE {$clicks_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        link_id BIGINT UNSIGNED NOT NULL,
        source_id BIGINT UNSIGNED NULL,
        source_type VARCHAR(40) NULL,
        source_review_id BIGINT UNSIGNED NULL,
        session_id CHAR(64) NULL,
        campaign_key VARCHAR(120) NULL,
        link_type VARCHAR(30) NOT NULL DEFAULT 'sales_page',
        cta_position VARCHAR(100) NULL,
        time_on_page INT UNSIGNED NULL,
        scroll_depth TINYINT UNSIGNED NULL,
        clicked_at DATETIME NOT NULL,
        referrer TEXT NULL,
        referrer_source VARCHAR(120) NULL,
        device_type VARCHAR(20) NULL,
        user_agent VARCHAR(255) NULL,
        ip_hash CHAR(64) NULL,
        is_bot TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        KEY link_id (link_id),
        KEY source_id (source_id),
        KEY source_type (source_type),
        KEY source_review_id (source_review_id),
        KEY session_id (session_id),
        KEY campaign_key (campaign_key),
        KEY link_type (link_type),
        KEY clicked_at (clicked_at),
        KEY is_bot (is_bot)
    ) {$charset};";

    $sql_views = "CREATE TABLE {$views_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        review_id BIGINT UNSIGNED NOT NULL,
        session_id CHAR(64) NULL,
        viewed_at DATETIME NOT NULL,
        referrer TEXT NULL,
        referrer_source VARCHAR(120) NULL,
        device_type VARCHAR(20) NULL,
        user_agent VARCHAR(255) NULL,
        ip_hash CHAR(64) NULL,
        is_bot TINYINT(1) NOT NULL DEFAULT 0,
        utm_source VARCHAR(120) NULL,
        utm_medium VARCHAR(120) NULL,
        utm_campaign VARCHAR(180) NULL,
        PRIMARY KEY (id),
        KEY review_id (review_id),
        KEY session_id (session_id),
        KEY viewed_at (viewed_at),
        KEY referrer_source (referrer_source),
        KEY device_type (device_type),
        KEY is_bot (is_bot)
    ) {$charset};";

    dbDelta( $sql_clicks );
    dbDelta( $sql_views );

    $wpdb->query( "UPDATE {$clicks_table} SET link_type = 'sales_page' WHERE link_type = 'normal' OR link_type IS NULL OR link_type = ''" );
    $wpdb->query( "UPDATE {$clicks_table} SET link_type = 'checkout' WHERE link_type = 'order'" );
    $wpdb->query( "UPDATE {$clicks_table} SET source_type = 'review', source_id = source_review_id WHERE source_id IS NULL AND source_review_id IS NOT NULL AND source_review_id > 0" );

    update_option( 'bl_link_cloaking_db_version', BL_LINK_CLOAKING_DB_VERSION );
}
add_action( 'admin_init', 'bl_lc_create_tables' );
add_action( 'init', 'bl_lc_create_tables', 5 );

function bl_lc_register_post_type() {
    register_post_type( 'cloaked_link', array(
        'labels' => array(
            'name'               => 'Links',
            'singular_name'      => 'Link',
            'add_new'            => 'Neuen Link hinzufügen',
            'add_new_item'       => 'Neuen Link hinzufügen',
            'edit_item'          => 'Link bearbeiten',
            'new_item'           => 'Neuer Link',
            'view_item'          => 'Link anzeigen',
            'search_items'       => 'Links durchsuchen',
            'not_found'          => 'Keine Links gefunden',
            'not_found_in_trash' => 'Keine Links im Papierkorb gefunden',
            'menu_name'          => 'Links',
            'all_items'          => 'Alle Links',
        ),
        'public'              => true,
        'publicly_queryable'  => true,
        'exclude_from_search' => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => true,
        'rewrite'             => array(
            'slug'       => 'go',
            'with_front' => false,
        ),
        'capability_type'     => 'post',
        'has_archive'         => false,
        'hierarchical'        => false,
        'menu_position'       => 25,
        'supports'            => array( 'title' ),
        'menu_icon'           => 'dashicons-admin-links',
        'show_in_rest'        => false,
    ) );
}
add_action( 'init', 'bl_lc_register_post_type' );

function bl_lc_add_rewrite_rules() {
    add_rewrite_rule(
        '^go/([^/]+)/checkout/?$',
        'index.php?post_type=cloaked_link&name=$matches[1]&bl_link_type=checkout',
        'top'
    );

    add_rewrite_rule(
        '^go/([^/]+)/bestellen/?$',
        'index.php?post_type=cloaked_link&name=$matches[1]&bl_link_type=checkout',
        'top'
    );
}
add_action( 'init', 'bl_lc_add_rewrite_rules' );

function bl_lc_query_vars( $vars ) {
    $vars[] = 'bl_link_type';
    return $vars;
}
add_filter( 'query_vars', 'bl_lc_query_vars' );

function bl_lc_get_settings() {
    return array(
        'affiliate_id'          => get_option( 'bl_lc_affiliate_id', '' ),
        'affiliate_placeholder' => 'AFFILIATE',
        'campaign_placeholder'  => 'CAMPAIGNKEY',
    );
}

function bl_lc_register_admin_menus() {
    add_submenu_page(
        'edit.php?post_type=cloaked_link',
        'Link Analytics',
        'Analytics',
        'manage_options',
        'bl-link-analytics',
        'bl_lc_render_analytics_page'
    );

    add_submenu_page(
        'edit.php?post_type=cloaked_link',
        'Link Einstellungen',
        'Einstellungen',
        'manage_options',
        'bl-link-settings',
        'bl_lc_render_settings_page'
    );
}
add_action( 'admin_menu', 'bl_lc_register_admin_menus' );

function bl_lc_save_settings() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( empty( $_POST['bl_lc_settings_nonce'] ) || ! wp_verify_nonce( $_POST['bl_lc_settings_nonce'], 'bl_lc_save_settings' ) ) {
        return;
    }

    $affiliate_id = isset( $_POST['bl_lc_affiliate_id'] )
        ? sanitize_text_field( wp_unslash( $_POST['bl_lc_affiliate_id'] ) )
        : '';

    update_option( 'bl_lc_affiliate_id', $affiliate_id );

    wp_safe_redirect( admin_url( 'edit.php?post_type=cloaked_link&page=bl-link-settings&updated=1' ) );
    exit;
}
add_action( 'admin_post_bl_lc_save_settings', 'bl_lc_save_settings' );

function bl_lc_render_settings_page() {
    $settings = bl_lc_get_settings();
    ?>
    <div class="wrap bl-admin-wrap">
        <h1>Link Einstellungen</h1>

        <?php if ( isset( $_GET['updated'] ) ) : ?>
            <div class="notice notice-success is-dismissible">
                <p>Einstellungen gespeichert.</p>
            </div>
        <?php endif; ?>

        <form method="post" class="bl-admin-card card" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="bl_lc_save_settings">
            <?php wp_nonce_field( 'bl_lc_save_settings', 'bl_lc_settings_nonce' ); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="bl_lc_affiliate_id">Globale Affiliate ID</label>
                    </th>
                    <td>
                        <input
                                type="text"
                                id="bl_lc_affiliate_id"
                                name="bl_lc_affiliate_id"
                                value="<?php echo esc_attr( $settings['affiliate_id'] ); ?>"
                                class="regular-text"
                                placeholder="z. B. deinname123"
                        >
                        <p class="description">
                            In deinen Ziel-URLs wird <code>AFFILIATE</code> automatisch durch diese ID ersetzt.
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Platzhalter</th>
                    <td>
                        <p><code>AFFILIATE</code> wird durch deine globale Affiliate ID ersetzt.</p>
                        <p><code>CAMPAIGNKEY</code> wird pro Klick automatisch eindeutig erzeugt.</p>
                        <p>Beispiel: <code>https://anbieter.de/?ref=AFFILIATE&cid=CAMPAIGNKEY</code></p>
                    </td>
                </tr>
            </table>

            <?php submit_button( 'Einstellungen speichern' ); ?>
        </form>
    </div>
    <?php
}

function bl_lc_admin_styles() {
    $screen = get_current_screen();

    if ( ! $screen ) {
        return;
    }

    if (
        $screen->post_type !== 'cloaked_link' &&
        $screen->id !== 'cloaked_link_page_bl-link-analytics' &&
        $screen->id !== 'cloaked_link_page_bl-link-settings'
    ) {
        return;
    }
    ?>
    <style>
        .bl-lc-badge {
            display: inline-block;
            padding: 3px 7px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .bl-lc-badge-sales {
            background: #e7f3ff;
            color: #135e96;
        }

        .bl-lc-badge-checkout {
            background: #ffe9e9;
            color: #b32d2e;
        }

        .bl-lc-copy {
            font-family: monospace;
            font-size: 12px;
            word-break: break-all;
        }

        .bl-admin-kpi small {
            display: block;
            margin-top: 5px;
            color: #646970;
            font-size: 11px;
            line-height: 1.35;
        }

        .bl-lc-filter-form {
            margin: 16px 0 18px;
        }
    </style>
    <?php
}
add_action( 'admin_head', 'bl_lc_admin_styles' );

function bl_lc_enqueue_chartjs( $hook ) {
    $screen = get_current_screen();

    if ( ! $screen ) {
        return;
    }

    if (
        $screen->id !== 'cloaked_link_page_bl-link-analytics' &&
        $screen->post_type !== 'cloaked_link'
    ) {
        return;
    }

    wp_enqueue_script(
        'bl-chartjs',
        'https://cdn.jsdelivr.net/npm/chart.js',
        array(),
        null,
        true
    );
}
add_action( 'admin_enqueue_scripts', 'bl_lc_enqueue_chartjs' );

function bl_lc_get_session_id() {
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

function bl_lc_get_user_agent() {
    if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
        return '';
    }

    $user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

    return function_exists( 'mb_substr' )
        ? mb_substr( $user_agent, 0, 255 )
        : substr( $user_agent, 0, 255 );
}

function bl_lc_is_bot( $user_agent = '' ) {
    if ( empty( $user_agent ) ) {
        $user_agent = bl_lc_get_user_agent();
    }

    $ua = strtolower( $user_agent );

    foreach ( array( 'bot', 'crawl', 'spider', 'slurp', 'ahrefs', 'semrush', 'mj12', 'screaming', 'facebookexternalhit', 'google-inspectiontool', 'bingpreview', 'preview', 'uptime', 'monitor' ) as $bot ) {
        if ( strpos( $ua, $bot ) !== false ) {
            return true;
        }
    }

    return false;
}

function bl_lc_get_device_type( $user_agent = '' ) {
    if ( empty( $user_agent ) ) {
        $user_agent = bl_lc_get_user_agent();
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

function bl_lc_get_ip_hash() {
    if ( empty( $_SERVER['REMOTE_ADDR'] ) ) {
        return '';
    }

    $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );

    return $ip ? hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ) : '';
}

function bl_lc_get_referrer() {
    $referrer = wp_get_raw_referer();
    return $referrer ? esc_url_raw( $referrer ) : '';
}

function bl_lc_get_referrer_source( $referrer = '' ) {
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

    if ( strpos( $host, 'linkedin.' ) !== false ) {
        return 'LinkedIn';
    }

    return $host;
}

function bl_lc_label_link_type( $type ) {
    return $type === 'checkout' ? 'Checkout-Link' : 'Verkaufsseite-Link';
}

function bl_lc_source_prefix( $source_type ) {
    $source_type = sanitize_key( $source_type );

    if ( $source_type === 'post' ) {
        return 'blog';
    }

    if ( in_array( $source_type, array( 'review', 'vendor', 'book', 'page', 'blog' ), true ) ) {
        return $source_type;
    }

    return 'unknown';
}

function bl_lc_generate_campaign_key( $source_type = 'unknown' ) {
    $page = 'website';
    $prefix = bl_lc_source_prefix( $source_type );
    $unique = strtolower( wp_generate_password( 10, false, false ) );

    return $page . '_' . $prefix . '_' . $unique;
}

function bl_lc_apply_placeholders( $url, $campaign_key ) {
    $settings = bl_lc_get_settings();

    $url = str_replace( 'AFFILIATE', rawurlencode( $settings['affiliate_id'] ), $url );
    $url = str_replace( 'CAMPAIGNKEY', rawurlencode( $campaign_key ), $url );

    return $url;
}

function bl_lc_percent( $part, $total ) {
    $part  = floatval( $part );
    $total = floatval( $total );

    if ( $total <= 0 ) {
        return 0;
    }

    return ( $part / $total ) * 100;
}

function bl_lc_format_percent( $value ) {
    return number_format_i18n( round( floatval( $value ), 1 ), 1 ) . ' %';
}

function bl_lc_build_where( $date_column, $period, $include_bots = false, $extra = array() ) {
    global $wpdb;

    $conditions = array();

    if ( $period !== 'all' ) {
        $conditions[] = $wpdb->prepare(
            "{$date_column} >= DATE_SUB(%s, INTERVAL %d DAY)",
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

    return $conditions ? 'WHERE ' . implode( ' AND ', $conditions ) : '';
}

function bl_lc_record_review_view() {
    if ( ! is_singular( 'review' ) ) {
        return;
    }

    global $post, $wpdb;

    if ( ! $post instanceof WP_Post ) {
        return;
    }

    $session_id = bl_lc_get_session_id();
    $review_id  = intval( $post->ID );
    $key        = 'bl_view_' . md5( $session_id . '_' . $review_id );

    if ( get_transient( $key ) ) {
        return;
    }

    set_transient( $key, 1, 30 * MINUTE_IN_SECONDS );

    $user_agent = bl_lc_get_user_agent();
    $referrer   = bl_lc_get_referrer();

    $wpdb->insert(
        $wpdb->prefix . 'bl_review_views',
        array(
            'review_id'       => $review_id,
            'session_id'      => $session_id,
            'viewed_at'       => current_time( 'mysql' ),
            'referrer'        => $referrer,
            'referrer_source' => bl_lc_get_referrer_source( $referrer ),
            'device_type'     => bl_lc_get_device_type( $user_agent ),
            'user_agent'      => $user_agent,
            'ip_hash'         => bl_lc_get_ip_hash(),
            'is_bot'          => bl_lc_is_bot( $user_agent ) ? 1 : 0,
            'utm_source'      => isset( $_GET['utm_source'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ) : '',
            'utm_medium'      => isset( $_GET['utm_medium'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_medium'] ) ) : '',
            'utm_campaign'    => isset( $_GET['utm_campaign'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_campaign'] ) ) : '',
        ),
        array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
    );
}
add_action( 'template_redirect', 'bl_lc_record_review_view', 5 );

function bl_lc_frontend_tracking_script() {
    if ( ! is_singular() ) {
        return;
    }

    $session_id = bl_lc_get_session_id();
    ?>
    <script>
        (function() {
            var sessionId = <?php echo wp_json_encode( $session_id ); ?>;
            var startedAt = Date.now();
            var maxScroll = 0;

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

            updateScrollDepth();
            window.addEventListener('scroll', updateScrollDepth, { passive: true });
            window.addEventListener('resize', updateScrollDepth);

            document.addEventListener('click', function(event) {
                var link = event.target.closest ? event.target.closest('a.bl-track-link') : null;

                if (!link || !link.href) {
                    return;
                }

                updateScrollDepth();

                var timeOnPage = Math.max(0, Math.round((Date.now() - startedAt) / 1000));
                var ctaPosition = link.getAttribute('data-cta-position') || 'unknown';

                try {
                    var url = new URL(link.href);
                    url.searchParams.set('bl_sid', sessionId);
                    url.searchParams.set('bl_time', timeOnPage);
                    url.searchParams.set('bl_scroll', maxScroll);
                    url.searchParams.set('bl_cta', ctaPosition);
                    link.href = url.toString();
                } catch (e) {}
            }, true);
        })();
    </script>
    <?php
}
add_action( 'wp_footer', 'bl_lc_frontend_tracking_script', 99 );

function bl_lc_add_meta_boxes() {
    add_meta_box(
        'bl_cloaked_link_meta_box',
        'Link-Einstellungen',
        'bl_lc_render_meta_box',
        'cloaked_link',
        'normal',
        'high'
    );

    add_meta_box(
        'bl_cloaked_link_analytics_meta_box',
        'Analytics',
        'bl_lc_render_link_analytics_meta_box',
        'cloaked_link',
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'bl_lc_add_meta_boxes' );

function bl_lc_render_meta_box( $post ) {
    $sales_url    = get_post_meta( $post->ID, '_bl_sales_page_url', true );
    $checkout_url = get_post_meta( $post->ID, '_bl_checkout_url', true );
    $old_target   = get_post_meta( $post->ID, '_bl_target_url', true );
    $old_order    = get_post_meta( $post->ID, '_bl_order_url', true );
    $nofollow     = get_post_meta( $post->ID, '_bl_nofollow', true );
    $note         = get_post_meta( $post->ID, '_bl_note', true );
    $slug         = $post->post_name;

    if ( ! $sales_url && $old_target ) {
        $sales_url = $old_target;
    }

    if ( ! $checkout_url && $old_order ) {
        $checkout_url = $old_order;
    }

    $base_url     = get_permalink( $post->ID );
    $checkout_url_preview = trailingslashit( $base_url ) . 'checkout/';

    wp_nonce_field( 'bl_lc_save_meta', 'bl_lc_nonce' );
    ?>

    <div class="bl-admin-card card">
        <div class="bl-admin-field">
            <label for="bl_cloaked_slug">Slug</label>
            <input type="text" id="bl_cloaked_slug" name="bl_cloaked_slug" value="<?php echo esc_attr( $slug ); ?>" placeholder="z. B. coachy">
            <span class="bl-admin-help">Wenn leer, wird automatisch ein eindeutiger Slug aus dem Titel erzeugt.</span>
        </div>

        <div class="bl-admin-field">
            <label for="bl_sales_page_url">Verkaufsseite-URL</label>
            <input type="url" id="bl_sales_page_url" name="bl_sales_page_url" value="<?php echo esc_attr( $sales_url ); ?>" placeholder="https://anbieter.de/?ref=AFFILIATE&cid=CAMPAIGNKEY">
            <span class="bl-admin-help">Wird über <code>/go/slug/</code> aufgerufen. Platzhalter: <code>AFFILIATE</code>, <code>CAMPAIGNKEY</code></span>
        </div>

        <div class="bl-admin-field">
            <label for="bl_checkout_url">Checkout-URL</label>
            <input type="url" id="bl_checkout_url" name="bl_checkout_url" value="<?php echo esc_attr( $checkout_url ); ?>" placeholder="https://anbieter.de/checkout/?ref=AFFILIATE&cid=CAMPAIGNKEY">
            <span class="bl-admin-help">Wird über <code>/go/slug/checkout/</code> aufgerufen. Platzhalter: <code>AFFILIATE</code>, <code>CAMPAIGNKEY</code></span>
        </div>

        <div class="bl-admin-field">
            <label>
                <input type="checkbox" id="bl_nofollow" name="bl_nofollow" value="1" <?php checked( $nofollow, '1' ); ?>>
                nofollow setzen
            </label>
        </div>

        <div class="bl-admin-field">
            <label for="bl_note">Interne Notiz</label>
            <textarea id="bl_note" name="bl_note" rows="5"><?php echo esc_textarea( $note ); ?></textarea>
        </div>

        <?php if ( $slug ) : ?>
            <div class="bl-admin-url-box">
                <strong>Verkaufsseite-Link:</strong><br>
                <a href="<?php echo esc_url( $base_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $base_url ); ?></a>
                <br><br>
                <strong>Checkout-Link:</strong><br>
                <a href="<?php echo esc_url( $checkout_url_preview ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $checkout_url_preview ); ?></a>
            </div>
        <?php endif; ?>
    </div>

    <?php
}

function bl_lc_save_meta( $post_id ) {
    if ( get_post_type( $post_id ) !== 'cloaked_link' ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( empty( $_POST['bl_lc_nonce'] ) || ! wp_verify_nonce( $_POST['bl_lc_nonce'], 'bl_lc_save_meta' ) ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $sales_url = isset( $_POST['bl_sales_page_url'] )
        ? esc_url_raw( wp_unslash( $_POST['bl_sales_page_url'] ) )
        : '';

    $checkout_url = isset( $_POST['bl_checkout_url'] )
        ? esc_url_raw( wp_unslash( $_POST['bl_checkout_url'] ) )
        : '';

    $nofollow = isset( $_POST['bl_nofollow'] ) ? '1' : '0';

    $note = isset( $_POST['bl_note'] )
        ? sanitize_textarea_field( wp_unslash( $_POST['bl_note'] ) )
        : '';

    update_post_meta( $post_id, '_bl_sales_page_url', $sales_url );
    update_post_meta( $post_id, '_bl_checkout_url', $checkout_url );
    update_post_meta( $post_id, '_bl_nofollow', $nofollow );
    update_post_meta( $post_id, '_bl_note', $note );

    $posted_slug = isset( $_POST['bl_cloaked_slug'] )
        ? sanitize_title( wp_unslash( $_POST['bl_cloaked_slug'] ) )
        : '';

    if ( ! $posted_slug ) {
        $posted_slug = sanitize_title( get_the_title( $post_id ) );
    }

    if ( $posted_slug ) {
        $unique_slug = wp_unique_post_slug(
            $posted_slug,
            $post_id,
            get_post_status( $post_id ),
            'cloaked_link',
            0
        );

        remove_action( 'save_post', 'bl_lc_save_meta' );

        wp_update_post( array(
            'ID'        => $post_id,
            'post_name' => $unique_slug,
        ) );

        add_action( 'save_post', 'bl_lc_save_meta' );
    }
}
add_action( 'save_post', 'bl_lc_save_meta' );

function bl_lc_get_source_from_request() {
    $source_type = '';
    $source_id   = 0;

    if ( isset( $_GET['src_type'] ) ) {
        $source_type = sanitize_key( wp_unslash( $_GET['src_type'] ) );
    }

    if ( isset( $_GET['src_id'] ) ) {
        $source_id = intval( $_GET['src_id'] );
    }

    if ( ! $source_id && isset( $_GET['src_review'] ) ) {
        $source_type = 'review';
        $source_id   = intval( $_GET['src_review'] );
    }

    if ( $source_id > 0 && ! $source_type ) {
        $post_type = get_post_type( $source_id );
        $source_type = $post_type ? $post_type : 'unknown';
    }

    if ( $source_type === 'post' ) {
        $source_type = 'blog';
    }

    return array(
        'source_type' => $source_type ? sanitize_key( $source_type ) : 'unknown',
        'source_id'   => max( 0, intval( $source_id ) ),
    );
}

function bl_lc_track_click( $link_id, $link_type = 'sales_page' ) {
    global $wpdb;

    $link_id = intval( $link_id );

    if ( $link_id <= 0 ) {
        return '';
    }

    if ( ! in_array( $link_type, array( 'sales_page', 'checkout' ), true ) ) {
        $link_type = 'sales_page';
    }

    $source = bl_lc_get_source_from_request();
    $campaign_key = bl_lc_generate_campaign_key( $source['source_type'] );

    $session_id = isset( $_GET['bl_sid'] )
        ? sanitize_text_field( wp_unslash( $_GET['bl_sid'] ) )
        : bl_lc_get_session_id();

    if ( ! preg_match( '/^[a-f0-9]{64}$/', $session_id ) ) {
        $session_id = bl_lc_get_session_id();
    }

    $time_on_page = isset( $_GET['bl_time'] )
        ? max( 0, intval( $_GET['bl_time'] ) )
        : null;

    $scroll_depth = isset( $_GET['bl_scroll'] )
        ? max( 0, min( 100, intval( $_GET['bl_scroll'] ) ) )
        : null;

    $cta_position = isset( $_GET['bl_cta'] )
        ? sanitize_key( wp_unslash( $_GET['bl_cta'] ) )
        : '';

    $user_agent = bl_lc_get_user_agent();
    $referrer   = bl_lc_get_referrer();

    $wpdb->insert(
        $wpdb->prefix . 'bl_link_clicks',
        array(
            'link_id'          => $link_id,
            'source_id'        => $source['source_id'],
            'source_type'      => $source['source_type'],
            'source_review_id' => $source['source_type'] === 'review' ? $source['source_id'] : 0,
            'session_id'       => $session_id,
            'campaign_key'     => $campaign_key,
            'link_type'        => $link_type,
            'cta_position'     => $cta_position,
            'time_on_page'     => $time_on_page,
            'scroll_depth'     => $scroll_depth,
            'clicked_at'       => current_time( 'mysql' ),
            'referrer'         => $referrer,
            'referrer_source'  => bl_lc_get_referrer_source( $referrer ),
            'device_type'      => bl_lc_get_device_type( $user_agent ),
            'user_agent'       => $user_agent,
            'ip_hash'          => bl_lc_get_ip_hash(),
            'is_bot'           => bl_lc_is_bot( $user_agent ) ? 1 : 0,
        ),
        array( '%d', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
    );

    return $campaign_key;
}

function bl_lc_handle_redirect() {
    if ( ! is_singular( 'cloaked_link' ) ) {
        return;
    }

    global $post;

    if ( ! $post instanceof WP_Post ) {
        return;
    }

    $link_type = get_query_var( 'bl_link_type' ) === 'checkout' ? 'checkout' : 'sales_page';

    if ( $link_type === 'checkout' ) {
        $target_url = get_post_meta( $post->ID, '_bl_checkout_url', true );

        if ( ! $target_url ) {
            $target_url = get_post_meta( $post->ID, '_bl_order_url', true );
        }

        if ( ! $target_url ) {
            wp_die( 'Für diesen Link wurde keine Checkout-URL hinterlegt.' );
        }
    } else {
        $target_url = get_post_meta( $post->ID, '_bl_sales_page_url', true );

        if ( ! $target_url ) {
            $target_url = get_post_meta( $post->ID, '_bl_target_url', true );
        }

        if ( ! $target_url ) {
            wp_die( 'Für diesen Link wurde keine Verkaufsseite-URL hinterlegt.' );
        }
    }

    $campaign_key = bl_lc_track_click( $post->ID, $link_type );
    $target_url   = bl_lc_apply_placeholders( $target_url, $campaign_key );
    $target_url   = esc_url_raw( $target_url );

    if ( ! $target_url ) {
        wp_die( 'Die hinterlegte Ziel-URL ist ungültig.' );
    }

    nocache_headers();

    header( 'X-Robots-Tag: noindex, nofollow', true );

    wp_redirect( $target_url, 302 );
    exit;
}
add_action( 'template_redirect', 'bl_lc_handle_redirect' );

function bl_get_tracking_link( $link_id, $source_id = null, $source_type = null, $link_type = 'sales_page', $cta_position = 'unknown' ) {
    $link_id = intval( $link_id );

    if ( $link_id <= 0 || get_post_type( $link_id ) !== 'cloaked_link' ) {
        return false;
    }

    if ( ! in_array( $link_type, array( 'sales_page', 'checkout' ), true ) ) {
        $link_type = 'sales_page';
    }

    if ( ! $source_id ) {
        $source_id = get_the_ID();
    }

    $source_id = intval( $source_id );

    if ( ! $source_type && $source_id > 0 ) {
        $source_type = get_post_type( $source_id );
    }

    if ( $source_type === 'post' ) {
        $source_type = 'blog';
    }

    $source_type = $source_type ? sanitize_key( $source_type ) : 'unknown';

    $base_url = get_permalink( $link_id );

    if ( ! $base_url ) {
        return false;
    }

    $url = $link_type === 'checkout'
        ? trailingslashit( $base_url ) . 'checkout/'
        : $base_url;

    $url = add_query_arg(
        array(
            'src_type' => $source_type,
            'src_id'   => $source_id,
        ),
        $url
    );

    $nofollow = get_post_meta( $link_id, '_bl_nofollow', true );

    $rel = 'noopener';

    if ( $nofollow === '1' ) {
        $rel .= ' nofollow';
    }

    return array(
        'id'           => $link_id,
        'title'        => get_the_title( $link_id ),
        'url'          => esc_url( $url ),
        'rel'          => esc_attr( $rel ),
        'link_type'    => esc_attr( $link_type ),
        'cta_position' => sanitize_key( $cta_position ),
    );
}

function bl_get_review_cloaked_link( $review_id = null, $link_type = 'sales_page', $cta_position = 'unknown' ) {
    if ( ! $review_id ) {
        $review_id = get_the_ID();
    }

    $review_id = intval( $review_id );

    if ( $review_id <= 0 ) {
        return false;
    }

    $link_id = get_post_meta( $review_id, '_bl_selected_cloaked_link', true );

    if ( ! $link_id ) {
        return false;
    }

    return bl_get_tracking_link( $link_id, $review_id, 'review', $link_type, $cta_position );
}

function bl_the_tracking_link( $link_id, $source_id, $source_type, $link_type, $text, $class = 'bl-track-link', $cta_position = 'unknown' ) {
    $link = bl_get_tracking_link( $link_id, $source_id, $source_type, $link_type, $cta_position );

    if ( ! $link ) {
        return;
    }

    echo '<a href="' . esc_url( $link['url'] ) . '" class="' . esc_attr( trim( $class . ' bl-track-link' ) ) . '" target="_blank" rel="' . esc_attr( $link['rel'] ) . '" data-cta-position="' . esc_attr( $link['cta_position'] ) . '" data-link-type="' . esc_attr( $link['link_type'] ) . '">';
    echo esc_html( $text );
    echo '</a>';
}

function bl_the_review_sales_page_link( $review_id = null, $link_text = 'Zur Verkaufsseite', $class = 'bl-track-link', $cta_position = 'unknown' ) {
    $link = bl_get_review_cloaked_link( $review_id, 'sales_page', $cta_position );

    if ( ! $link ) {
        return;
    }

    echo '<a href="' . esc_url( $link['url'] ) . '" class="' . esc_attr( trim( $class . ' bl-track-link' ) ) . '" target="_blank" rel="' . esc_attr( $link['rel'] ) . '" data-cta-position="' . esc_attr( $link['cta_position'] ) . '" data-link-type="sales_page">';
    echo esc_html( $link_text );
    echo '</a>';
}

function bl_the_review_checkout_link( $review_id = null, $link_text = 'Zum Checkout', $class = 'bl-track-link', $cta_position = 'unknown' ) {
    $link = bl_get_review_cloaked_link( $review_id, 'checkout', $cta_position );

    if ( ! $link ) {
        return;
    }

    echo '<a href="' . esc_url( $link['url'] ) . '" class="' . esc_attr( trim( $class . ' bl-track-link' ) ) . '" target="_blank" rel="' . esc_attr( $link['rel'] ) . '" data-cta-position="' . esc_attr( $link['cta_position'] ) . '" data-link-type="checkout">';
    echo esc_html( $link_text );
    echo '</a>';
}

function bl_the_review_cloaked_link( $review_id = null, $link_text = 'Zur Verkaufsseite', $class = 'bl-track-link' ) {
    bl_the_review_sales_page_link( $review_id, $link_text, $class, 'unknown' );
}

function bl_the_review_order_link( $review_id = null, $link_text = 'Zum Checkout', $class = 'bl-track-link' ) {
    bl_the_review_checkout_link( $review_id, $link_text, $class, 'unknown' );
}

function bl_lc_render_link_analytics_meta_box( $post ) {
    global $wpdb;

    $table   = $wpdb->prefix . 'bl_link_clicks';
    $link_id = intval( $post->ID );

    $sales_clicks = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE link_id = %d AND link_type = 'sales_page' AND is_bot = 0",
        $link_id
    ) ) );

    $checkout_clicks = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE link_id = %d AND link_type = 'checkout' AND is_bot = 0",
        $link_id
    ) ) );

    $unique_sessions = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(DISTINCT session_id) FROM {$table} WHERE link_id = %d AND is_bot = 0",
        $link_id
    ) ) );

    $avg_time = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT AVG(time_on_page) FROM {$table} WHERE link_id = %d AND time_on_page IS NOT NULL AND is_bot = 0",
        $link_id
    ) ) );

    $avg_scroll = intval( $wpdb->get_var( $wpdb->prepare(
        "SELECT AVG(scroll_depth) FROM {$table} WHERE link_id = %d AND scroll_depth IS NOT NULL AND is_bot = 0",
        $link_id
    ) ) );

    $last_click = $wpdb->get_var( $wpdb->prepare(
        "SELECT MAX(clicked_at) FROM {$table} WHERE link_id = %d AND is_bot = 0",
        $link_id
    ) );

    $top_sources = $wpdb->get_results( $wpdb->prepare(
        "SELECT source_type, source_id, COUNT(*) AS clicks
         FROM {$table}
         WHERE link_id = %d AND is_bot = 0
         GROUP BY source_type, source_id
         ORDER BY clicks DESC
         LIMIT 10",
        $link_id
    ) );

    $recent_clicks = $wpdb->get_results( $wpdb->prepare(
        "SELECT source_type, source_id, session_id, campaign_key, link_type, cta_position, time_on_page, scroll_depth, clicked_at, referrer_source, device_type
         FROM {$table}
         WHERE link_id = %d AND is_bot = 0
         ORDER BY clicked_at DESC
         LIMIT 15",
        $link_id
    ) );
    ?>

    <div class="bl-admin-kpis">
        <div class="bl-admin-kpi card"><strong>Verkaufsseite</strong><span><?php echo esc_html( number_format_i18n( $sales_clicks ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Checkout</strong><span><?php echo esc_html( number_format_i18n( $checkout_clicks ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Gesamt</strong><span><?php echo esc_html( number_format_i18n( $sales_clicks + $checkout_clicks ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Unique Sessions</strong><span><?php echo esc_html( number_format_i18n( $unique_sessions ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Ø Zeit bis Klick</strong><span><?php echo esc_html( $avg_time ? $avg_time . 's' : '—' ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Ø Scroll</strong><span><?php echo esc_html( $avg_scroll ? $avg_scroll . '%' : '—' ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Letzter Klick</strong><span style="font-size:16px;"><?php echo $last_click ? esc_html( mysql2date( 'd.m.Y H:i', $last_click ) ) : '—'; ?></span></div>
    </div>

    <h3>Top Quellen für diesen Link</h3>

    <table class="widefat striped">
        <thead>
        <tr>
            <th>Quelle</th>
            <th>Klicks</th>
        </tr>
        </thead>
        <tbody>
        <?php if ( $top_sources ) : ?>
            <?php foreach ( $top_sources as $item ) : ?>
                <?php
                $title = $item->source_id ? get_the_title( intval( $item->source_id ) ) : '';
                $label = $title ? $title . ' (' . $item->source_type . ')' : $item->source_type;
                ?>
                <tr>
                    <td><?php echo esc_html( $label ?: 'Unbekannt' ); ?></td>
                    <td><?php echo esc_html( number_format_i18n( intval( $item->clicks ) ) ); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr><td colspan="2">Noch keine Daten vorhanden.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <h3 style="margin-top:24px;">Letzte Klicks</h3>

    <table class="widefat striped">
        <thead>
        <tr>
            <th>Zeitpunkt</th>
            <th>Typ</th>
            <th>CampaignKey</th>
            <th>Quelle</th>
            <th>Session</th>
            <th>CTA</th>
            <th>Zeit</th>
            <th>Scroll</th>
            <th>Referrer</th>
            <th>Gerät</th>
        </tr>
        </thead>
        <tbody>
        <?php if ( $recent_clicks ) : ?>
            <?php foreach ( $recent_clicks as $click ) : ?>
                <?php
                $source_title = $click->source_id ? get_the_title( intval( $click->source_id ) ) : '';
                ?>
                <tr>
                    <td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $click->clicked_at ) ); ?></td>
                    <td>
                            <span class="bl-lc-badge <?php echo $click->link_type === 'checkout' ? 'bl-lc-badge-checkout' : 'bl-lc-badge-sales'; ?>">
                                <?php echo esc_html( bl_lc_label_link_type( $click->link_type ) ); ?>
                            </span>
                    </td>
                    <td><span class="bl-lc-copy"><?php echo esc_html( $click->campaign_key ?: '—' ); ?></span></td>
                    <td><?php echo esc_html( $source_title ?: $click->source_type ?: '—' ); ?></td>
                    <td><?php echo esc_html( $click->session_id ? substr( $click->session_id, 0, 8 ) : '—' ); ?></td>
                    <td><?php echo esc_html( $click->cta_position ?: '—' ); ?></td>
                    <td><?php echo esc_html( $click->time_on_page !== null ? intval( $click->time_on_page ) . 's' : '—' ); ?></td>
                    <td><?php echo esc_html( $click->scroll_depth !== null ? intval( $click->scroll_depth ) . '%' : '—' ); ?></td>
                    <td><?php echo esc_html( $click->referrer_source ?: '—' ); ?></td>
                    <td><?php echo esc_html( $click->device_type ?: '—' ); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr><td colspan="10">Noch keine Klicks vorhanden.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <?php
}

function bl_lc_chart_days( $period ) {
    return $period === 'all' ? 30 : min( 90, max( 7, intval( $period ) ) );
}

function bl_lc_render_line_chart( $daily_rows, $days ) {
    $dates = array();

    for ( $i = $days - 1; $i >= 0; $i-- ) {
        $date = date_i18n( 'Y-m-d', strtotime( '-' . $i . ' days', current_time( 'timestamp' ) ) );
        $dates[ $date ] = array(
            'sales_page' => 0,
            'checkout'   => 0,
        );
    }

    foreach ( $daily_rows as $row ) {
        if ( isset( $dates[ $row->click_date ] ) ) {
            $dates[ $row->click_date ]['sales_page'] = intval( $row->sales_clicks );
            $dates[ $row->click_date ]['checkout']   = intval( $row->checkout_clicks );
        }
    }

    $labels        = array_keys( $dates );
    $sales_data    = array();
    $checkout_data = array();

    foreach ( $dates as $values ) {
        $sales_data[]    = intval( $values['sales_page'] );
        $checkout_data[] = intval( $values['checkout'] );
    }

    $chart_id = 'bl_lc_line_chart_' . wp_rand( 1000, 999999 );
    ?>

    <div class="bl-admin-chart-box">
        <canvas id="<?php echo esc_attr( $chart_id ); ?>"></canvas>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var canvas = document.getElementById('<?php echo esc_js( $chart_id ); ?>');

            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: <?php echo wp_json_encode( $labels ); ?>,
                    datasets: [
                        {
                            label: 'Verkaufsseite-Link',
                            data: <?php echo wp_json_encode( $sales_data ); ?>,
                            borderColor: '#2271b1',
                            backgroundColor: 'rgba(34, 113, 177, 0.12)',
                            borderWidth: 3,
                            tension: 0.35,
                            fill: true,
                            pointRadius: 3
                        },
                        {
                            label: 'Checkout-Link',
                            data: <?php echo wp_json_encode( $checkout_data ); ?>,
                            borderColor: '#d63638',
                            backgroundColor: 'rgba(214, 54, 56, 0.10)',
                            borderWidth: 3,
                            tension: 0.35,
                            fill: true,
                            pointRadius: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.raw;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                maxTicksLimit: 8
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        });
    </script>

    <?php
}

function bl_lc_render_bar_chart( $items, $value_key, $label_callback, $bar_class = '' ) {
    if ( ! $items ) {
        echo '<p class="bl-admin-muted">Noch keine Daten vorhanden.</p>';
        return;
    }

    $labels = array();
    $values = array();

    foreach ( $items as $item ) {
        $labels[] = call_user_func( $label_callback, $item );
        $values[] = intval( $item->{$value_key} );
    }

    $chart_id = 'bl_lc_bar_chart_' . wp_rand( 1000, 999999 );
    $checkout_style = $bar_class === 'bl-lc-bar-checkout';
    ?>

    <div class="bl-admin-chart-box">
        <canvas id="<?php echo esc_attr( $chart_id ); ?>"></canvas>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var canvas = document.getElementById('<?php echo esc_js( $chart_id ); ?>');

            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: <?php echo wp_json_encode( $labels ); ?>,
                    datasets: [
                        {
                            label: 'Klicks',
                            data: <?php echo wp_json_encode( $values ); ?>,
                            backgroundColor: <?php echo wp_json_encode( $checkout_style ? 'rgba(214, 54, 56, 0.75)' : 'rgba(34, 113, 177, 0.75)' ); ?>,
                            borderColor: <?php echo wp_json_encode( $checkout_style ? '#d63638' : '#2271b1' ); ?>,
                            borderWidth: 1,
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Klicks: ' + context.raw;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                autoSkip: false,
                                callback: function(value) {
                                    var label = this.getLabelForValue(value);

                                    if (label.length > 28) {
                                        return label.substring(0, 28) + '...';
                                    }

                                    return label;
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>

    <?php
}

function bl_lc_render_analytics_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $wpdb;

    $clicks_table = $wpdb->prefix . 'bl_link_clicks';
    $views_table  = $wpdb->prefix . 'bl_review_views';
    $allowed      = array( '7', '30', '90', 'all' );

    $period = isset( $_GET['period'] )
        ? sanitize_text_field( wp_unslash( $_GET['period'] ) )
        : '30';

    if ( ! in_array( $period, $allowed, true ) ) {
        $period = '30';
    }

    $include_bots = isset( $_GET['include_bots'] ) && $_GET['include_bots'] === '1';

    $campaign_search = isset( $_GET['campaign_key'] )
        ? sanitize_text_field( wp_unslash( $_GET['campaign_key'] ) )
        : '';

    $clicks_where = bl_lc_build_where( 'clicked_at', $period, $include_bots );
    $views_where  = bl_lc_build_where( 'viewed_at', $period, $include_bots );

    $sales_where = bl_lc_build_where( 'clicked_at', $period, $include_bots, array( "link_type = 'sales_page'" ) );
    $checkout_where = bl_lc_build_where( 'clicked_at', $period, $include_bots, array( "link_type = 'checkout'" ) );

    if ( $campaign_search ) {
        $clicks_where = $wpdb->prepare( 'WHERE campaign_key = %s', $campaign_search );
        $sales_where = $wpdb->prepare( "WHERE campaign_key = %s AND link_type = 'sales_page'", $campaign_search );
        $checkout_where = $wpdb->prepare( "WHERE campaign_key = %s AND link_type = 'checkout'", $campaign_search );
    }

    $unique_visitors = intval( $wpdb->get_var( "SELECT COUNT(DISTINCT session_id) FROM {$views_table} {$views_where}" ) );
    $sales_clicks = intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$clicks_table} {$sales_where}" ) );
    $checkout_clicks = intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$clicks_table} {$checkout_where}" ) );
    $total_clicks = intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$clicks_table} {$clicks_where}" ) );
    $unique_clickers = intval( $wpdb->get_var( "SELECT COUNT(DISTINCT session_id) FROM {$clicks_table} {$clicks_where}" ) );

    $ctr = $campaign_search ? null : bl_lc_percent( $unique_clickers, $unique_visitors );
    $checkout_share = bl_lc_percent( $checkout_clicks, $total_clicks );

    $chart_days = bl_lc_chart_days( $period );
    $chart_where = bl_lc_build_where( 'clicked_at', strval( $chart_days ), $include_bots );

    $daily_rows = $wpdb->get_results(
        "SELECT DATE(clicked_at) AS click_date,
            SUM(CASE WHEN link_type = 'sales_page' THEN 1 ELSE 0 END) AS sales_clicks,
            SUM(CASE WHEN link_type = 'checkout' THEN 1 ELSE 0 END) AS checkout_clicks
         FROM {$clicks_table}
         {$chart_where}
         GROUP BY DATE(clicked_at)
         ORDER BY click_date ASC"
    );

    $top_links = $wpdb->get_results(
        "SELECT link_id,
            COUNT(*) AS total_clicks,
            SUM(CASE WHEN link_type = 'sales_page' THEN 1 ELSE 0 END) AS sales_clicks,
            SUM(CASE WHEN link_type = 'checkout' THEN 1 ELSE 0 END) AS checkout_clicks,
            MAX(clicked_at) AS last_click
         FROM {$clicks_table}
         {$clicks_where}
         GROUP BY link_id
         ORDER BY total_clicks DESC
         LIMIT 12"
    );

    $top_sources = $wpdb->get_results(
        "SELECT source_type, source_id,
            COUNT(*) AS total_clicks,
            SUM(CASE WHEN link_type = 'sales_page' THEN 1 ELSE 0 END) AS sales_clicks,
            SUM(CASE WHEN link_type = 'checkout' THEN 1 ELSE 0 END) AS checkout_clicks,
            MAX(clicked_at) AS last_click
         FROM {$clicks_table}
         {$clicks_where}
         GROUP BY source_type, source_id
         ORDER BY total_clicks DESC
         LIMIT 15"
    );

    $top_ctas = $wpdb->get_results(
        "SELECT cta_position, COUNT(*) AS clicks
         FROM {$clicks_table}
         {$clicks_where}
         GROUP BY cta_position
         ORDER BY clicks DESC
         LIMIT 8"
    );

    $top_referrers = $wpdb->get_results(
        "SELECT referrer_source, COUNT(*) AS clicks
         FROM {$clicks_table}
         {$clicks_where}
         GROUP BY referrer_source
         ORDER BY clicks DESC
         LIMIT 8"
    );

    $recent_clicks = $wpdb->get_results(
        "SELECT link_id, source_type, source_id, session_id, campaign_key, link_type, cta_position, time_on_page, scroll_depth, clicked_at, referrer_source, device_type
         FROM {$clicks_table}
         {$clicks_where}
         ORDER BY clicked_at DESC
         LIMIT 30"
    );
    ?>

    <div class="wrap bl-admin-wrap">
        <h1>Link Analytics</h1>

        <form method="get" class="bl-lc-filter-form">
            <input type="hidden" name="post_type" value="cloaked_link">
            <input type="hidden" name="page" value="bl-link-analytics">

            <div class="bl-admin-filter">
                <label for="period"><strong>Zeitraum:</strong></label>
                <select name="period" id="period">
                    <option value="7" <?php selected( $period, '7' ); ?>>Letzte 7 Tage</option>
                    <option value="30" <?php selected( $period, '30' ); ?>>Letzte 30 Tage</option>
                    <option value="90" <?php selected( $period, '90' ); ?>>Letzte 90 Tage</option>
                    <option value="all" <?php selected( $period, 'all' ); ?>>Gesamt</option>
                </select>

                <button type="submit" class="button button-primary">Anzeigen</button>

                <?php if ( $campaign_search || $include_bots || $period !== '30' ) : ?>
                    <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=cloaked_link&page=bl-link-analytics' ) ); ?>">Filter zurücksetzen</a>
                <?php endif; ?>
            </div>

            <details class="bl-admin-details" <?php echo ( $campaign_search || $include_bots ) ? 'open' : ''; ?>>
                <summary>Erweiterte Filter</summary>

                <div class="bl-admin-filter">
                    <label for="campaign_key"><strong>CampaignKey:</strong></label>
                    <input type="text" id="campaign_key" name="campaign_key" value="<?php echo esc_attr( $campaign_search ); ?>" placeholder="review_abc123">

                    <label>
                        <input type="checkbox" name="include_bots" value="1" <?php checked( $include_bots ); ?>>
                        Bots einbeziehen
                    </label>
                </div>
            </details>
        </form>

        <div class="bl-admin-kpis bl-admin-kpis-5">
            <div class="bl-admin-kpi card">
                <strong>Besucher</strong>
                <span><?php echo esc_html( number_format_i18n( $unique_visitors ) ); ?></span>
                <small>Unique Besucher</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Klicks gesamt</strong>
                <span><?php echo esc_html( number_format_i18n( $total_clicks ) ); ?></span>
                <small>Alle Linkklicks</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>CTR</strong>
                <span><?php echo esc_html( $ctr === null ? '—' : bl_lc_format_percent( $ctr ) ); ?></span>
                <small><?php echo esc_html( $ctr === null ? 'Nicht sinnvoll bei CampaignKey-Filter' : 'Unique Klicker / Besucher' ); ?></small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Checkout</strong>
                <span><?php echo esc_html( number_format_i18n( $checkout_clicks ) ); ?></span>
                <small>Direkte Kaufabsicht</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Checkout-Anteil</strong>
                <span><?php echo esc_html( bl_lc_format_percent( $checkout_share ) ); ?></span>
                <small>Checkout / Klicks</small>
            </div>
        </div>

        <div class="bl-admin-grid">
            <div class="bl-admin-card card">
                <h2>Klickverlauf</h2>
                <?php bl_lc_render_line_chart( $daily_rows, $chart_days ); ?>
            </div>

            <div class="bl-admin-card card">
                <h2>Top Quellen</h2>
                <?php
                bl_lc_render_bar_chart(
                    $top_sources,
                    'total_clicks',
                    function( $item ) {
                        $title = $item->source_id ? get_the_title( intval( $item->source_id ) ) : '';
                        return $title ? $title . ' (' . $item->source_type . ')' : ( $item->source_type ?: 'Unbekannt' );
                    }
                );
                ?>
            </div>
        </div>

        <div class="bl-admin-grid">
            <div class="bl-admin-card card">
                <h2>Top Links</h2>
                <?php
                bl_lc_render_bar_chart(
                    $top_links,
                    'total_clicks',
                    function( $item ) {
                        return get_the_title( intval( $item->link_id ) ) ?: 'Unbekannter Link';
                    }
                );
                ?>
            </div>

            <div class="bl-admin-card card">
                <h2>Top CTA Positionen</h2>
                <?php
                bl_lc_render_bar_chart(
                    $top_ctas,
                    'clicks',
                    function( $item ) {
                        return $item->cta_position ?: 'unknown';
                    },
                    'bl-lc-bar-checkout'
                );
                ?>
            </div>
        </div>

        <div class="bl-admin-card card">
            <h2>Lesart</h2>
            <p><strong>CTR:</strong> Anteil der Unique Besucher, die mindestens einmal geklickt haben.</p>
            <p><strong>Checkout-Anteil:</strong> Anteil der Checkout-Klicks an allen Linkklicks.</p>
            <p><strong>Verkaufsseite-Link:</strong> Klick über die Landingpage oder Verkaufsseite.</p>
            <p><strong>Checkout-Link:</strong> Direkter Klick ins Bestellformular.</p>
            <p><strong>CampaignKey und Bots:</strong> Liegen jetzt unter den erweiterten Filtern und sind vor allem für Debugging gedacht.</p>
        </div>

        <div class="bl-admin-card card">
            <h2>Performance nach Quelle</h2>

            <table class="widefat striped">
                <thead>
                <tr>
                    <th>Quelle</th>
                    <th>Typ</th>
                    <th>Gesamt</th>
                    <th>Verkaufsseite</th>
                    <th>Checkout</th>
                    <th>Checkout-Anteil</th>
                    <th>Letzter Klick</th>
                </tr>
                </thead>
                <tbody>
                <?php if ( $top_sources ) : ?>
                    <?php foreach ( $top_sources as $item ) : ?>
                        <?php
                        $title = $item->source_id ? get_the_title( intval( $item->source_id ) ) : '';
                        $source_checkout_share = bl_lc_percent( intval( $item->checkout_clicks ), intval( $item->total_clicks ) );
                        ?>
                        <tr>
                            <td>
                                <?php if ( $item->source_id && get_edit_post_link( intval( $item->source_id ) ) ) : ?>
                                    <a href="<?php echo esc_url( get_edit_post_link( intval( $item->source_id ) ) ); ?>">
                                        <?php echo esc_html( $title ?: 'Unbekannte Quelle' ); ?>
                                    </a>
                                <?php else : ?>
                                    <?php echo esc_html( $title ?: 'Unbekannt' ); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html( $item->source_type ?: '—' ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->total_clicks ) ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->sales_clicks ) ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->checkout_clicks ) ) ); ?></td>
                            <td><?php echo esc_html( bl_lc_format_percent( $source_checkout_share ) ); ?></td>
                            <td><?php echo esc_html( $item->last_click ? mysql2date( 'd.m.Y H:i', $item->last_click ) : '—' ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="7">Noch keine Daten vorhanden.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="bl-admin-card card">
            <h2>Performance nach Link</h2>

            <table class="widefat striped">
                <thead>
                <tr>
                    <th>Link</th>
                    <th>Gesamt</th>
                    <th>Verkaufsseite</th>
                    <th>Checkout</th>
                    <th>Checkout-Anteil</th>
                    <th>Letzter Klick</th>
                    <th>Bearbeiten</th>
                </tr>
                </thead>
                <tbody>
                <?php if ( $top_links ) : ?>
                    <?php foreach ( $top_links as $item ) : ?>
                        <?php
                        $link_id = intval( $item->link_id );
                        $link_checkout_share = bl_lc_percent( intval( $item->checkout_clicks ), intval( $item->total_clicks ) );
                        ?>
                        <tr>
                            <td><?php echo esc_html( get_the_title( $link_id ) ?: 'Unbekannter Link' ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->total_clicks ) ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->sales_clicks ) ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $item->checkout_clicks ) ) ); ?></td>
                            <td><?php echo esc_html( bl_lc_format_percent( $link_checkout_share ) ); ?></td>
                            <td><?php echo esc_html( $item->last_click ? mysql2date( 'd.m.Y H:i', $item->last_click ) : '—' ); ?></td>
                            <td>
                                <?php if ( get_edit_post_link( $link_id ) ) : ?>
                                    <a href="<?php echo esc_url( get_edit_post_link( $link_id ) ); ?>">Bearbeiten</a>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="7">Noch keine Daten vorhanden.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <details class="bl-admin-card card bl-admin-details">
            <summary>Optionale Auswertung: Referrer</summary>
            <div class="bl-admin-details-inner">
                <p class="bl-admin-muted">Nur nötig, wenn du diese Herkunftsdaten nicht schon über GA4 oder Matomo auswertest.</p>
                <?php
                bl_lc_render_bar_chart(
                    $top_referrers,
                    'clicks',
                    function( $item ) {
                        return $item->referrer_source ?: 'Unbekannt';
                    }
                );
                ?>
            </div>
        </details>

        <details class="bl-admin-card card bl-admin-details">
            <summary>Technische Details: Letzte Klicks</summary>
            <div class="bl-admin-details-inner">
                <p class="bl-admin-muted">Enthält Debug-Werte wie CampaignKey, Session, Zeit bis Klick, Scrolltiefe, Referrer und Gerät.</p>

                <table class="widefat striped">
                    <thead>
                    <tr>
                        <th>Zeitpunkt</th>
                        <th>Typ</th>
                        <th>CampaignKey</th>
                        <th>Link</th>
                        <th>Quelle</th>
                        <th>Session</th>
                        <th>CTA</th>
                        <th>Zeit</th>
                        <th>Scroll</th>
                        <th>Referrer</th>
                        <th>Gerät</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ( $recent_clicks ) : ?>
                        <?php foreach ( $recent_clicks as $click ) : ?>
                            <?php
                            $source_title = $click->source_id ? get_the_title( intval( $click->source_id ) ) : '';
                            ?>
                            <tr>
                                <td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $click->clicked_at ) ); ?></td>
                                <td>
                                        <span class="bl-lc-badge <?php echo $click->link_type === 'checkout' ? 'bl-lc-badge-checkout' : 'bl-lc-badge-sales'; ?>">
                                            <?php echo esc_html( bl_lc_label_link_type( $click->link_type ) ); ?>
                                        </span>
                                </td>
                                <td><span class="bl-lc-copy"><?php echo esc_html( $click->campaign_key ?: '—' ); ?></span></td>
                                <td><?php echo esc_html( get_the_title( intval( $click->link_id ) ) ?: 'Unbekannter Link' ); ?></td>
                                <td><?php echo esc_html( $source_title ?: $click->source_type ?: '—' ); ?></td>
                                <td><?php echo esc_html( $click->session_id ? substr( $click->session_id, 0, 8 ) : '—' ); ?></td>
                                <td><?php echo esc_html( $click->cta_position ?: '—' ); ?></td>
                                <td><?php echo esc_html( $click->time_on_page !== null ? intval( $click->time_on_page ) . 's' : '—' ); ?></td>
                                <td><?php echo esc_html( $click->scroll_depth !== null ? intval( $click->scroll_depth ) . '%' : '—' ); ?></td>
                                <td><?php echo esc_html( $click->referrer_source ?: '—' ); ?></td>
                                <td><?php echo esc_html( $click->device_type ?: '—' ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr><td colspan="11">Noch keine Klicks vorhanden.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </div>
    <?php
}
