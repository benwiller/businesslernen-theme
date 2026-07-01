<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Digistore24 Affiliate Tracking + Umsatz Attribution
 *
 * Datenquelle: listTransactions()
 * Brutto: amount
 * Provision: affiliate_amount
 * Datum der Zahlung: transaction_created_at
 * Testzahlungen und Nicht-EUR-Zahlungen werden nicht importiert.
 *
 * Erwartet die offizielle DigistoreApi Connector Klasse in:
 * /inc/ds24_api.php
 */

if ( ! defined( 'BL_DS24_DB_VERSION' ) ) {
    define( 'BL_DS24_DB_VERSION', '3.3.0' );
}

if ( ! defined( 'BL_DS24_OPTIONS_KEY' ) ) {
    define( 'BL_DS24_OPTIONS_KEY', 'bl_ds24_options' );
}

function bl_ds24_connector_path() {
    return get_template_directory() . '/inc/ds24_api.php';
}

function bl_ds24_load_connector() {
    if ( class_exists( 'DigistoreApi' ) ) {
        return true;
    }

    $path = bl_ds24_connector_path();

    if ( file_exists( $path ) ) {
        require_once $path;
    }

    return class_exists( 'DigistoreApi' );
}

function bl_ds24_tables() {
    global $wpdb;

    return array(
        'purchases'    => $wpdb->prefix . 'bl_ds24_purchases',
        'transactions' => $wpdb->prefix . 'bl_ds24_transactions',
        'attribution'  => $wpdb->prefix . 'bl_ds24_attribution',
        'clicks'       => $wpdb->prefix . 'bl_link_clicks',
    );
}

function bl_ds24_create_tables() {
    global $wpdb;

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $tables  = bl_ds24_tables();
    $charset = $wpdb->get_charset_collate();

    $sql_purchases = "CREATE TABLE {$tables['purchases']} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        purchase_id VARCHAR(80) NOT NULL,
        product_id BIGINT UNSIGNED NULL,
        product_name VARCHAR(255) NULL,
        billing_type VARCHAR(60) NULL,
        billing_status VARCHAR(80) NULL,
        amount_brutto DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        amount_affiliate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        currency VARCHAR(10) NULL,
        campaign_key VARCHAR(255) NULL,
        click_id VARCHAR(255) NULL,
        sub_ids LONGTEXT NULL,
        raw_json LONGTEXT NULL,
        created_at DATETIME NULL,
        imported_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY purchase_id (purchase_id),
        KEY campaign_key (campaign_key),
        KEY currency (currency),
        KEY created_at (created_at)
    ) {$charset};";

    $sql_transactions = "CREATE TABLE {$tables['transactions']} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        transaction_id VARCHAR(120) NOT NULL,
        purchase_id VARCHAR(80) NULL,
        product_id BIGINT UNSIGNED NULL,
        product_name VARCHAR(255) NULL,
        transaction_type VARCHAR(50) NULL,
        transaction_type_msg VARCHAR(120) NULL,
        status VARCHAR(80) NULL,
        pay_method VARCHAR(80) NULL,
        amount_raw DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        amount_brutto DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        amount_affiliate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        amount_affiliate_effect DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        commission_source VARCHAR(80) NULL,
        currency VARCHAR(10) NULL,
        campaign_key VARCHAR(255) NULL,
        click_id VARCHAR(255) NULL,
        is_negative TINYINT(1) NOT NULL DEFAULT 0,
        is_test TINYINT(1) NOT NULL DEFAULT 0,
        raw_json LONGTEXT NULL,
        created_at DATETIME NULL,
        purchase_created_at DATETIME NULL,
        imported_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY transaction_id (transaction_id),
        KEY purchase_id (purchase_id),
        KEY transaction_type (transaction_type),
        KEY campaign_key (campaign_key),
        KEY currency (currency),
        KEY created_at (created_at)
    ) {$charset};";

    $sql_attribution = "CREATE TABLE {$tables['attribution']} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        transaction_id VARCHAR(120) NOT NULL,
        purchase_id VARCHAR(80) NULL,
        campaign_key VARCHAR(255) NULL,
        link_click_id BIGINT UNSIGNED NULL,
        link_id BIGINT UNSIGNED NULL,
        source_id BIGINT UNSIGNED NULL,
        source_type VARCHAR(60) NULL,
        session_id CHAR(64) NULL,
        cta_position VARCHAR(120) NULL,
        link_type VARCHAR(60) NULL,
        match_status VARCHAR(40) NOT NULL DEFAULT 'unmatched',
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY transaction_id (transaction_id),
        KEY campaign_key (campaign_key),
        KEY link_click_id (link_click_id),
        KEY match_status (match_status)
    ) {$charset};";

    dbDelta( $sql_purchases );
    dbDelta( $sql_transactions );
    dbDelta( $sql_attribution );

    update_option( 'bl_ds24_db_version', BL_DS24_DB_VERSION, false );
}
add_action( 'admin_init', 'bl_ds24_create_tables' );

function bl_ds24_get_options() {
    $defaults = array(
        'api_key'          => '',
        'start_from'       => '2000-01-01 00:00:00',
        'account_mode'     => 'affiliate',
        'last_sync_at'     => '',
        'last_sync_counts' => array(),
        'last_auto_historical_sync_at' => '',
        'last_auto_historical_sync_counts' => array(),
        'goal_label'       => 'Provisionsziel',
        'goal_amount'      => '',
        'goal_start'       => '',
        'goal_end'         => '',
        'last_error'       => '',
        'last_debug'       => array(),
    );

    $options = get_option( BL_DS24_OPTIONS_KEY, array() );

    if ( ! is_array( $options ) ) {
        $options = array();
    }

    return wp_parse_args( $options, $defaults );
}

function bl_ds24_update_options( $updates ) {
    $options = bl_ds24_get_options();
    $options = array_merge( $options, $updates );
    update_option( BL_DS24_OPTIONS_KEY, $options, false );
}

function bl_ds24_admin_menu() {
    add_management_page(
        'Digistore24',
        'Digistore24',
        'manage_options',
        'bl-digistore24',
        'bl_ds24_render_admin_page'
    );
}
add_action( 'admin_menu', 'bl_ds24_admin_menu' );


function bl_ds24_register_wp_dashboard_widget() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    wp_add_dashboard_widget(
        'bl_ds24_wp_dashboard_kpis',
        'Digistore24 KPIs',
        'bl_ds24_render_wp_dashboard_widget'
    );
}
add_action( 'wp_dashboard_setup', 'bl_ds24_register_wp_dashboard_widget' );

function bl_ds24_render_wp_dashboard_widget() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    bl_ds24_create_tables();

    $kpi_7   = bl_ds24_get_kpi_stats( 7 );
    $kpi_30  = bl_ds24_get_kpi_stats( 30 );
    $kpi_all = bl_ds24_get_kpi_stats( 'all' );
    $sync_at = bl_ds24_get_options()['last_sync_at'];

    ?>
    <div class="bl-ds24-wp-dashboard-widget">
        <style>
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 10px;
                margin: 0 0 12px;
            }
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-kpi {
                border: 1px solid #dcdcde;
                background: #fff;
                padding: 10px 12px;
                border-radius: 4px;
            }
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-kpi strong {
                display: block;
                color: #646970;
                font-size: 12px;
                margin-bottom: 4px;
            }
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-kpi span {
                display: block;
                font-weight: 700;
                font-size: 18px;
                color: #1d2327;
            }
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 8px;
            }
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-table th,
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-table td {
                padding: 6px 0;
                border-bottom: 1px solid #f0f0f1;
                text-align: left;
            }
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-table td:last-child,
            .bl-ds24-wp-dashboard-widget .bl-ds24-mini-table th:last-child {
                text-align: right;
            }
            @media (max-width: 782px) {
                .bl-ds24-wp-dashboard-widget .bl-ds24-mini-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>

        <div class="bl-ds24-mini-grid">
            <div class="bl-ds24-mini-kpi">
                <strong>Provision 7 Tage</strong>
                <span><?php echo esc_html( bl_ds24_money( $kpi_7['commission'] ) ); ?></span>
            </div>
            <div class="bl-ds24-mini-kpi">
                <strong>Zahlungen 7 Tage</strong>
                <span><?php echo esc_html( number_format_i18n( $kpi_7['payments'] ) ); ?></span>
            </div>
            <div class="bl-ds24-mini-kpi">
                <strong>Gesamt Provision</strong>
                <span><?php echo esc_html( bl_ds24_money( $kpi_all['commission'] ) ); ?></span>
            </div>
        </div>

        <table class="bl-ds24-mini-table">
            <thead>
            <tr>
                <th>Zeitraum</th>
                <th>Brutto</th>
                <th>Provision</th>
                <th>Zahlungen</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>Letzte 7 Tage</td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_7['gross_sales'] ) ); ?></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_7['commission'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_7['payments'] ) ); ?></td>
            </tr>
            <tr>
                <td>Letzte 30 Tage</td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_30['gross_sales'] ) ); ?></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_30['commission'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_30['payments'] ) ); ?></td>
            </tr>
            <tr>
                <td>Gesamt</td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_all['gross_sales'] ) ); ?></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_all['commission'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_all['payments'] ) ); ?></td>
            </tr>
            </tbody>
        </table>

        <?php $goal = bl_ds24_get_goal_status(); ?>
        <?php if ( ! empty( $goal['active'] ) ) : ?>
            <div style="margin-top:12px;padding:10px 12px;border:1px solid #dcdcde;background:#fff;border-radius:4px;">
                <strong><?php echo esc_html( $goal['label'] ); ?></strong><br>
                <span><?php echo esc_html( bl_ds24_money( $goal['current'] ) ); ?> von <?php echo esc_html( bl_ds24_money( $goal['target'] ) ); ?> · <?php echo esc_html( number_format_i18n( $goal['progress'], 1 ) ); ?> %</span><br>
                <span class="description"><?php echo esc_html( number_format_i18n( $goal['days_left'] ) ); ?> Tage übrig · nötig pro Tag: <?php echo esc_html( bl_ds24_money( $goal['required_daily'] ) ); ?></span>
            </div>
        <?php endif; ?>

        <p style="margin-bottom:0;">
            <a href="<?php echo esc_url( admin_url( 'tools.php?page=bl-digistore24&tab=analytics&period=7' ) ); ?>">Digistore24 Analytics öffnen</a>
            <?php if ( $sync_at ) : ?>
                <span class="description"> · Letzter Sync: <?php echo esc_html( $sync_at ); ?></span>
            <?php endif; ?>
        </p>
    </div>
    <?php
}

function bl_ds24_enqueue_admin_styles( $hook ) {
    $screen = get_current_screen();

    if ( ! $screen || $screen->id !== 'tools_page_bl-digistore24' ) {
        return;
    }

    $path = get_template_directory() . '/assets/css/admin-style.css';

    if ( file_exists( $path ) ) {
        wp_enqueue_style(
            'bl-admin-styles',
            get_template_directory_uri() . '/assets/css/admin-style.css',
            array(),
            filemtime( $path )
        );
    }
}
add_action( 'admin_enqueue_scripts', 'bl_ds24_enqueue_admin_styles' );


function bl_ds24_enqueue_auto_historical_sync_script() {
    if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $options = bl_ds24_get_options();

    if ( empty( $options['api_key'] ) ) {
        return;
    }

    wp_enqueue_script( 'jquery' );

    $data = array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'bl_ds24_auto_historical_sync' ),
        'action'  => 'bl_ds24_auto_historical_sync',
    );

    wp_add_inline_script(
        'jquery',
        'window.blDs24AutoHistoricalSync = ' . wp_json_encode( $data ) . ';' . "\n" .
        "jQuery(function($){\n" .
        "    if (!window.blDs24AutoHistoricalSync || window.blDs24AutoHistoricalSyncRunning) { return; }\n" .
        "    window.blDs24AutoHistoricalSyncRunning = true;\n" .
        "    $.post(window.blDs24AutoHistoricalSync.ajaxUrl, {\n" .
        "        action: window.blDs24AutoHistoricalSync.action,\n" .
        "        nonce: window.blDs24AutoHistoricalSync.nonce\n" .
        "    }).always(function(){\n" .
        "        window.blDs24AutoHistoricalSyncRunning = false;\n" .
        "    });\n" .
        "});\n"
    );
}
add_action( 'admin_enqueue_scripts', 'bl_ds24_enqueue_auto_historical_sync_script', 20 );

function bl_ds24_handle_auto_historical_sync_ajax() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Keine Berechtigung.' ), 403 );
    }

    check_ajax_referer( 'bl_ds24_auto_historical_sync', 'nonce' );

    $lock_key = 'bl_ds24_historical_sync_running';

    if ( get_transient( $lock_key ) ) {
        wp_send_json_success( array(
            'message' => 'Historischer Sync läuft bereits.',
            'locked'  => true,
        ) );
    }

    set_transient( $lock_key, 1, 15 * MINUTE_IN_SECONDS );

    try {
        $result = bl_ds24_run_historical_sync();
        delete_transient( $lock_key );

        if ( ! empty( $result['success'] ) ) {
            bl_ds24_update_options( array(
                'last_auto_historical_sync_at'     => current_time( 'mysql' ),
                'last_auto_historical_sync_counts' => isset( $result['counts'] ) && is_array( $result['counts'] ) ? $result['counts'] : array(),
            ) );

            wp_send_json_success( array(
                'message' => 'Automatischer historischer Sync abgeschlossen.',
                'counts'  => isset( $result['counts'] ) ? $result['counts'] : array(),
            ) );
        }

        wp_send_json_error( array(
            'message' => isset( $result['error'] ) ? $result['error'] : 'Automatischer historischer Sync fehlgeschlagen.',
            'counts'  => isset( $result['counts'] ) ? $result['counts'] : array(),
        ), 500 );
    } catch ( Exception $e ) {
        delete_transient( $lock_key );

        bl_ds24_update_options( array(
            'last_auto_historical_sync_at' => current_time( 'mysql' ),
            'last_error'                   => $e->getMessage(),
        ) );

        wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
    }
}
add_action( 'wp_ajax_bl_ds24_auto_historical_sync', 'bl_ds24_handle_auto_historical_sync_ajax' );

function bl_ds24_handle_actions() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( isset( $_POST['bl_ds24_save_settings'] ) ) {
        check_admin_referer( 'bl_ds24_save_settings', 'bl_ds24_nonce' );

        $api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
        $start   = isset( $_POST['start_from'] ) ? sanitize_text_field( wp_unslash( $_POST['start_from'] ) ) : '2000-01-01 00:00:00';
        $mode    = isset( $_POST['account_mode'] ) ? sanitize_key( wp_unslash( $_POST['account_mode'] ) ) : 'affiliate';

        if ( ! in_array( $mode, array( 'affiliate', 'vendor' ), true ) ) {
            $mode = 'affiliate';
        }

        bl_ds24_update_options( array(
            'api_key'      => $api_key,
            'start_from'   => $start ?: '2000-01-01 00:00:00',
            'account_mode' => $mode,
            'last_error'   => '',
        ) );

        wp_safe_redirect( admin_url( 'tools.php?page=bl-digistore24&tab=connection&saved=1' ) );
        exit;
    }


    if ( isset( $_POST['bl_ds24_save_goal'] ) ) {
        check_admin_referer( 'bl_ds24_save_goal', 'bl_ds24_goal_nonce' );

        $goal_label  = isset( $_POST['goal_label'] ) ? sanitize_text_field( wp_unslash( $_POST['goal_label'] ) ) : 'Provisionsziel';
        $goal_amount = isset( $_POST['goal_amount'] ) ? bl_ds24_number( wp_unslash( $_POST['goal_amount'] ) ) : 0;
        $goal_start  = isset( $_POST['goal_start'] ) ? sanitize_text_field( wp_unslash( $_POST['goal_start'] ) ) : '';
        $goal_end    = isset( $_POST['goal_end'] ) ? sanitize_text_field( wp_unslash( $_POST['goal_end'] ) ) : '';

        if ( ! $goal_label ) {
            $goal_label = 'Provisionsziel';
        }

        if ( ! $goal_start ) {
            $goal_start = current_time( 'Y-m-d' );
        }

        if ( ! $goal_end ) {
            $goal_end = date( 'Y-m-d', strtotime( '+3 months', current_time( 'timestamp' ) ) );
        }

        bl_ds24_update_options( array(
            'goal_label'  => $goal_label,
            'goal_amount' => $goal_amount > 0 ? (string) $goal_amount : '',
            'goal_start'  => $goal_start,
            'goal_end'    => $goal_end,
        ) );

        wp_safe_redirect( admin_url( 'tools.php?page=bl-digistore24&tab=goals&saved=1' ) );
        exit;
    }

    if ( isset( $_POST['bl_ds24_run_sync'] ) ) {
        check_admin_referer( 'bl_ds24_run_sync', 'bl_ds24_nonce' );

        $result = bl_ds24_run_historical_sync();
        $args = array(
            'page'   => 'bl-digistore24',
            'tab'    => 'sync',
            'synced' => $result['success'] ? '1' : '0',
        );

        wp_safe_redirect( add_query_arg( $args, admin_url( 'tools.php' ) ) );
        exit;
    }
}
add_action( 'admin_init', 'bl_ds24_handle_actions' );

function bl_ds24_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    bl_ds24_create_tables();

    $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'analytics';

    if ( ! in_array( $tab, array( 'analytics', 'transactions', 'attribution', 'goals', 'sync', 'connection' ), true ) ) {
        $tab = 'analytics';
    }

    $base_url = admin_url( 'tools.php?page=bl-digistore24' );
    ?>
    <div class="wrap bl-admin-wrap">
        <h1>Digistore24</h1>

        <div class="bl-admin-tabs">
            <a class="bl-admin-tab <?php echo $tab === 'analytics' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'analytics', $base_url ) ); ?>">Analytics</a>
            <a class="bl-admin-tab <?php echo $tab === 'transactions' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'transactions', $base_url ) ); ?>">Transaktionen</a>
            <a class="bl-admin-tab <?php echo $tab === 'attribution' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'attribution', $base_url ) ); ?>">Umsatz-Zuordnung</a>
            <a class="bl-admin-tab <?php echo $tab === 'goals' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'goals', $base_url ) ); ?>">Ziele</a>
            <a class="bl-admin-tab <?php echo $tab === 'sync' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'sync', $base_url ) ); ?>">Sync</a>
            <a class="bl-admin-tab <?php echo $tab === 'connection' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'connection', $base_url ) ); ?>">Verbindung</a>
        </div>

        <?php
        if ( $tab === 'transactions' ) {
            bl_ds24_render_transactions_tab();
        } elseif ( $tab === 'attribution' ) {
            bl_ds24_render_attribution_tab();
        } elseif ( $tab === 'goals' ) {
            bl_ds24_render_goals_tab();
        } elseif ( $tab === 'sync' ) {
            bl_ds24_render_sync_tab();
        } elseif ( $tab === 'connection' ) {
            bl_ds24_render_connection_tab();
        } else {
            bl_ds24_render_analytics_tab();
        }
        ?>
    </div>
    <?php
}

function bl_ds24_get_period() {
    $allowed = array( '7', '14', '30', '90', '180', '365', 'all' );
    $period = isset( $_GET['period'] ) ? sanitize_text_field( wp_unslash( $_GET['period'] ) ) : 'all';
    return in_array( $period, $allowed, true ) ? $period : 'all';
}

function bl_ds24_period_where_sql( $alias = 't' ) {
    $period = bl_ds24_get_period();

    if ( $period === 'all' ) {
        return array( '', array() );
    }

    return array(
        "WHERE {$alias}.created_at >= DATE_SUB(%s, INTERVAL %d DAY)",
        array( current_time( 'mysql' ), intval( $period ) ),
    );
}


function bl_ds24_add_currency_where_sql( $where, $params, $alias = 't' ) {
    $condition = "{$alias}.currency = %s";
    $params[] = 'EUR';

    if ( $where ) {
        return array( $where . ' AND ' . $condition, $params );
    }

    return array( 'WHERE ' . $condition, $params );
}

function bl_ds24_is_eur_transaction( $transaction ) {
    $currency = bl_ds24_first_value( $transaction, array( 'currency', 'transaction_currency', 'amount_currency' ) );
    $currency = strtoupper( trim( (string) $currency ) );

    if ( $currency === 'EUR' ) {
        return true;
    }

    /**
     * Digistore24 sometimes returns free transactions with amount 0 and an empty
     * currency field. Since this integration is EUR-only, keep those 0.00 rows
     * as EUR instead of dropping them as "Nicht-EUR".
     */
    if ( $currency === '' ) {
        $amount = bl_ds24_number( bl_ds24_first_value( $transaction, array( 'amount', 'transaction_amount' ) ) );
        $affiliate = bl_ds24_number( bl_ds24_first_value( $transaction, array( 'affiliate_amount', 'earned_amount', 'earned_amount_of_transaction' ) ) );

        if ( abs( $amount ) < 0.00001 && abs( $affiliate ) < 0.00001 ) {
            return true;
        }
    }

    return false;
}


function bl_ds24_normalize_currency_for_storage( $transaction ) {
    $currency = bl_ds24_first_value( $transaction, array( 'currency', 'transaction_currency', 'amount_currency' ) );
    $currency = strtoupper( trim( (string) $currency ) );

    if ( $currency === '' && bl_ds24_is_eur_transaction( $transaction ) ) {
        return 'EUR';
    }

    return $currency ?: 'EUR';
}

function bl_ds24_prepare_sql( $sql, $params = array() ) {
    global $wpdb;

    if ( empty( $params ) ) {
        return $sql;
    }

    return $wpdb->prepare( $sql, $params );
}

function bl_ds24_render_period_filter( $tab ) {
    $period = bl_ds24_get_period();
    ?>
    <form method="get" class="bl-admin-filter">
        <input type="hidden" name="page" value="bl-digistore24">
        <input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
        <label for="period"><strong>Zeitraum:</strong></label>
        <select name="period" id="period">
            <option value="7" <?php selected( $period, '7' ); ?>>Letzte 7 Tage</option>
            <option value="14" <?php selected( $period, '14' ); ?>>Letzte 14 Tage</option>
            <option value="30" <?php selected( $period, '30' ); ?>>Letzte 30 Tage</option>
            <option value="90" <?php selected( $period, '90' ); ?>>Letzte 90 Tage</option>
            <option value="180" <?php selected( $period, '180' ); ?>>Letzte 180 Tage</option>
            <option value="365" <?php selected( $period, '365' ); ?>>Letzte 365 Tage</option>
            <option value="all" <?php selected( $period, 'all' ); ?>>Gesamt</option>
        </select>
        <button type="submit" class="button button-primary">Anzeigen</button>
    </form>
    <?php
}


function bl_ds24_get_kpi_stats( $days = 'all' ) {
    global $wpdb;

    $tables = bl_ds24_tables();
    $where  = 'WHERE t.currency = %s';
    $params = array( 'EUR' );

    if ( $days !== 'all' ) {
        $where .= ' AND t.created_at >= DATE_SUB(%s, INTERVAL %d DAY)';
        $params[] = current_time( 'mysql' );
        $params[] = intval( $days );
    }

    $row = $wpdb->get_row( bl_ds24_prepare_sql(
        "SELECT
            COALESCE(SUM(CASE WHEN t.is_negative = 0 THEN t.amount_brutto ELSE 0 END),0) AS gross_sales,
            COALESCE(SUM(CASE WHEN t.is_negative = 1 THEN ABS(t.amount_brutto) ELSE 0 END),0) AS refunds,
            COALESCE(SUM(t.amount_brutto),0) AS net_gross,
            COALESCE(SUM(t.amount_affiliate_effect),0) AS commission,
            COUNT(*) AS total_transactions,
            SUM(CASE WHEN t.is_negative = 0 THEN 1 ELSE 0 END) AS payments,
            SUM(CASE WHEN t.is_negative = 1 THEN 1 ELSE 0 END) AS negative_transactions,
            SUM(CASE WHEN t.is_negative = 0 AND ABS(t.amount_brutto) < 0.00001 THEN 1 ELSE 0 END) AS free_transactions
         FROM {$tables['transactions']} t {$where}",
        $params
    ), ARRAY_A );

    if ( ! is_array( $row ) ) {
        $row = array();
    }

    $matched = (int) $wpdb->get_var( bl_ds24_prepare_sql(
        "SELECT COUNT(*)
         FROM {$tables['transactions']} t
         INNER JOIN {$tables['attribution']} a ON a.transaction_id = t.transaction_id
         {$where} AND a.match_status = 'matched'",
        $params
    ) );

    $campaign_count = (int) $wpdb->get_var( bl_ds24_prepare_sql(
        "SELECT COUNT(*)
         FROM {$tables['transactions']} t
         {$where} AND t.campaign_key <> ''",
        $params
    ) );

    $payments = (int) ( $row['payments'] ?? 0 );

    return array(
        'gross_sales'           => (float) ( $row['gross_sales'] ?? 0 ),
        'refunds'               => (float) ( $row['refunds'] ?? 0 ),
        'net_gross'             => (float) ( $row['net_gross'] ?? 0 ),
        'commission'            => (float) ( $row['commission'] ?? 0 ),
        'total_transactions'    => (int) ( $row['total_transactions'] ?? 0 ),
        'payments'              => $payments,
        'negative_transactions' => (int) ( $row['negative_transactions'] ?? 0 ),
        'free_transactions'     => (int) ( $row['free_transactions'] ?? 0 ),
        'matched'               => $matched,
        'campaign_count'        => $campaign_count,
        'avg_commission'        => $payments > 0 ? (float) ( $row['commission'] ?? 0 ) / $payments : 0,
        'match_rate'            => $campaign_count > 0 ? ( $matched / $campaign_count ) * 100 : 0,
    );
}

function bl_ds24_money( $amount ) {
    return number_format_i18n( (float) $amount, 2 ) . ' €';
}

function bl_ds24_goal_date_mysql_start( $date ) {
    if ( empty( $date ) ) {
        return '';
    }

    $timestamp = strtotime( (string) $date );

    if ( ! $timestamp ) {
        return '';
    }

    return date( 'Y-m-d 00:00:00', $timestamp );
}

function bl_ds24_goal_date_mysql_end( $date ) {
    if ( empty( $date ) ) {
        return '';
    }

    $timestamp = strtotime( (string) $date );

    if ( ! $timestamp ) {
        return '';
    }

    return date( 'Y-m-d 23:59:59', $timestamp );
}

function bl_ds24_get_goal_status() {
    global $wpdb;

    $options = bl_ds24_get_options();
    $target  = isset( $options['goal_amount'] ) ? bl_ds24_number( $options['goal_amount'] ) : 0;
    $start   = isset( $options['goal_start'] ) ? trim( (string) $options['goal_start'] ) : '';
    $end     = isset( $options['goal_end'] ) ? trim( (string) $options['goal_end'] ) : '';
    $label   = isset( $options['goal_label'] ) && $options['goal_label'] ? $options['goal_label'] : 'Provisionsziel';

    if ( $target <= 0 || ! $start || ! $end ) {
        return array(
            'active' => false,
            'label'  => $label,
            'target' => $target,
            'start'  => $start,
            'end'    => $end,
        );
    }

    $start_sql = bl_ds24_goal_date_mysql_start( $start );
    $end_sql   = bl_ds24_goal_date_mysql_end( $end );

    if ( ! $start_sql || ! $end_sql || strtotime( $end_sql ) < strtotime( $start_sql ) ) {
        return array(
            'active' => false,
            'label'  => $label,
            'target' => $target,
            'start'  => $start,
            'end'    => $end,
        );
    }

    $tables = bl_ds24_tables();
    $current = (float) $wpdb->get_var( $wpdb->prepare(
        "SELECT COALESCE(SUM(t.amount_affiliate_effect),0)
         FROM {$tables['transactions']} t
         WHERE t.currency = %s
           AND t.created_at >= %s
           AND t.created_at <= %s",
        'EUR',
        $start_sql,
        $end_sql
    ) );

    $now_ts   = current_time( 'timestamp' );
    $start_ts = strtotime( $start_sql );
    $end_ts   = strtotime( $end_sql );
    $day      = DAY_IN_SECONDS;

    $total_days = max( 1, (int) ceil( ( $end_ts - $start_ts + 1 ) / $day ) );

    if ( $now_ts < $start_ts ) {
        $elapsed_days = 0;
        $days_left    = $total_days;
    } elseif ( $now_ts > $end_ts ) {
        $elapsed_days = $total_days;
        $days_left    = 0;
    } else {
        $elapsed_days = max( 1, (int) ceil( ( $now_ts - $start_ts + 1 ) / $day ) );
        $days_left    = max( 0, (int) ceil( ( $end_ts - $now_ts ) / $day ) );
    }

    $remaining      = max( 0, $target - $current );
    $progress       = $target > 0 ? ( $current / $target ) * 100 : 0;
    $actual_daily   = $elapsed_days > 0 ? $current / $elapsed_days : 0;
    $required_daily = $days_left > 0 ? $remaining / $days_left : $remaining;
    $projected      = $actual_daily * $total_days;
    $projected_gap  = $projected - $target;

    return array(
        'active'         => true,
        'label'          => $label,
        'target'         => $target,
        'current'        => $current,
        'remaining'      => $remaining,
        'progress'       => $progress,
        'start'          => $start,
        'end'            => $end,
        'start_sql'      => $start_sql,
        'end_sql'        => $end_sql,
        'total_days'     => $total_days,
        'elapsed_days'   => $elapsed_days,
        'days_left'      => $days_left,
        'actual_daily'   => $actual_daily,
        'required_daily' => $required_daily,
        'projected'      => $projected,
        'projected_gap'  => $projected_gap,
        'is_reached'     => $current >= $target,
        'is_expired'     => $now_ts > $end_ts,
    );
}

function bl_ds24_render_goal_progress_card( $context = 'analytics' ) {
    $goal = bl_ds24_get_goal_status();

    if ( empty( $goal['active'] ) ) {
        ?>
        <div class="bl-admin-card card">
            <h2>Ziel Tracking</h2>
            <p>Noch kein Ziel gesetzt. Lege zum Beispiel fest: 10.000 € Provision in 3 Monaten.</p>
            <p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'tools.php?page=bl-digistore24&tab=goals' ) ); ?>">Ziel setzen</a></p>
        </div>
        <?php
        return;
    }

    $progress_bar = max( 0, min( 100, (float) $goal['progress'] ) );
    ?>
    <div class="bl-admin-card card">
        <h2><?php echo esc_html( $goal['label'] ); ?></h2>
        <div style="display:flex;justify-content:space-between;gap:16px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px;">
            <div>
                <p style="margin:0 0 6px;"><strong><?php echo esc_html( bl_ds24_money( $goal['current'] ) ); ?></strong> von <?php echo esc_html( bl_ds24_money( $goal['target'] ) ); ?> erreicht</p>
                <p class="bl-admin-small" style="margin:0;">Zeitraum: <?php echo esc_html( mysql2date( 'd.m.Y', $goal['start_sql'] ) ); ?> bis <?php echo esc_html( mysql2date( 'd.m.Y', $goal['end_sql'] ) ); ?></p>
            </div>
            <div style="font-size:24px;font-weight:700;">
                <?php echo esc_html( number_format_i18n( $goal['progress'], 1 ) ); ?> %
            </div>
        </div>

        <div style="height:14px;background:#f0f0f1;border:1px solid #dcdcde;border-radius:999px;overflow:hidden;margin-bottom:16px;">
            <div style="height:100%;width:<?php echo esc_attr( $progress_bar ); ?>%;background:var(--wp-admin-theme-color,#2271b1);"></div>
        </div>

        <div class="bl-admin-kpis bl-admin-kpis-4">
            <div class="bl-admin-kpi card">
                <strong>Rest zum Ziel</strong>
                <span><?php echo esc_html( bl_ds24_money( $goal['remaining'] ) ); ?></span>
                <small><?php echo esc_html( number_format_i18n( $goal['days_left'] ) ); ?> Tage übrig</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Nötig pro Tag</strong>
                <span><?php echo esc_html( bl_ds24_money( $goal['required_daily'] ) ); ?></span>
                <small>Ab heute bis Zielende</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Aktuell pro Tag</strong>
                <span><?php echo esc_html( bl_ds24_money( $goal['actual_daily'] ) ); ?></span>
                <small><?php echo esc_html( number_format_i18n( $goal['elapsed_days'] ) ); ?> Tage gelaufen</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Prognose</strong>
                <span><?php echo esc_html( bl_ds24_money( $goal['projected'] ) ); ?></span>
                <small><?php echo $goal['projected_gap'] >= 0 ? 'Voraussichtlich im Ziel' : 'Aktuell unter Zielkurs'; ?></small>
            </div>
        </div>

        <?php if ( $context !== 'goals' ) : ?>
            <p style="margin-bottom:0;"><a class="button" href="<?php echo esc_url( admin_url( 'tools.php?page=bl-digistore24&tab=goals' ) ); ?>">Ziel bearbeiten</a></p>
        <?php endif; ?>
    </div>
    <?php
}

function bl_ds24_render_goals_tab() {
    $options = bl_ds24_get_options();
    $today   = current_time( 'Y-m-d' );
    $in_3_months = date( 'Y-m-d', strtotime( '+3 months', current_time( 'timestamp' ) ) );

    $goal_label  = ! empty( $options['goal_label'] ) ? $options['goal_label'] : '10.000 € Provision in 3 Monaten';
    $goal_amount = ! empty( $options['goal_amount'] ) ? $options['goal_amount'] : '10000';
    $goal_start  = ! empty( $options['goal_start'] ) ? $options['goal_start'] : $today;
    $goal_end    = ! empty( $options['goal_end'] ) ? $options['goal_end'] : $in_3_months;

    if ( isset( $_GET['saved'] ) ) {
        echo '<div class="notice notice-success is-dismissible"><p>Ziel gespeichert.</p></div>';
    }

    bl_ds24_render_goal_progress_card( 'goals' );
    ?>
    <form method="post">
        <?php wp_nonce_field( 'bl_ds24_save_goal', 'bl_ds24_goal_nonce' ); ?>
        <div class="bl-admin-card card">
            <h2>Ziel setzen</h2>
            <p>Beispiel: Du willst 10.000 € Provision in 3 Monaten erreichen. Das Ziel wird mit echten EUR-Provisionen aus <code>amount_affiliate_effect</code> gegen deinen Zeitraum getrackt.</p>

            <div class="bl-admin-field">
                <label for="goal_label">Name des Ziels</label>
                <input type="text" id="goal_label" name="goal_label" value="<?php echo esc_attr( $goal_label ); ?>" class="regular-text">
            </div>

            <div class="bl-admin-field">
                <label for="goal_amount">Ziel Provision in EUR</label>
                <input type="number" id="goal_amount" name="goal_amount" value="<?php echo esc_attr( $goal_amount ); ?>" class="regular-text" min="0" step="0.01">
            </div>

            <div class="bl-admin-grid">
                <div class="bl-admin-field">
                    <label for="goal_start">Startdatum</label>
                    <input type="date" id="goal_start" name="goal_start" value="<?php echo esc_attr( $goal_start ); ?>">
                </div>
                <div class="bl-admin-field">
                    <label for="goal_end">Zieldatum</label>
                    <input type="date" id="goal_end" name="goal_end" value="<?php echo esc_attr( $goal_end ); ?>">
                </div>
            </div>

            <button type="submit" name="bl_ds24_save_goal" class="button button-primary">Ziel speichern</button>
        </div>
    </form>
    <?php
}

function bl_ds24_render_dashboard_kpi_widget() {
    $kpi_7   = bl_ds24_get_kpi_stats( 7 );
    $kpi_30  = bl_ds24_get_kpi_stats( 30 );
    $kpi_all = bl_ds24_get_kpi_stats( 'all' );
    ?>
    <div class="bl-admin-card card">
        <h2>Wichtige KPIs</h2>
        <div class="bl-admin-kpis bl-admin-kpis-4">
            <div class="bl-admin-kpi card">
                <strong>Provision 7 Tage</strong>
                <span><?php echo esc_html( bl_ds24_money( $kpi_7['commission'] ) ); ?></span>
                <small><?php echo esc_html( number_format_i18n( $kpi_7['payments'] ) ); ?> Zahlungen</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Brutto 7 Tage</strong>
                <span><?php echo esc_html( bl_ds24_money( $kpi_7['gross_sales'] ) ); ?></span>
                <small>Nur EUR, ohne Tests</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Ø Provision</strong>
                <span><?php echo esc_html( bl_ds24_money( $kpi_7['avg_commission'] ) ); ?></span>
                <small>Pro Zahlung, 7 Tage</small>
            </div>
            <div class="bl-admin-kpi card">
                <strong>Zuordnungsrate</strong>
                <span><?php echo esc_html( number_format_i18n( $kpi_7['match_rate'], 1 ) ); ?> %</span>
                <small>CampaignKey Matches, 7 Tage</small>
            </div>
        </div>

        <table class="widefat striped">
            <thead>
            <tr>
                <th>Zeitraum</th>
                <th>Brutto</th>
                <th>Provision</th>
                <th>Zahlungen</th>
                <th>Rückgaben</th>
                <th>Gratis</th>
                <th>Zugeordnet</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td><strong>Letzte 7 Tage</strong></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_7['gross_sales'] ) ); ?></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_7['commission'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_7['payments'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_7['negative_transactions'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_7['free_transactions'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_7['matched'] ) ); ?></td>
            </tr>
            <tr>
                <td><strong>Letzte 30 Tage</strong></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_30['gross_sales'] ) ); ?></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_30['commission'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_30['payments'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_30['negative_transactions'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_30['free_transactions'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_30['matched'] ) ); ?></td>
            </tr>
            <tr>
                <td><strong>Gesamt</strong></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_all['gross_sales'] ) ); ?></td>
                <td><?php echo esc_html( bl_ds24_money( $kpi_all['commission'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_all['payments'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_all['negative_transactions'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_all['free_transactions'] ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $kpi_all['matched'] ) ); ?></td>
            </tr>
            </tbody>
        </table>
    </div>
    <?php
}

function bl_ds24_render_analytics_tab() {
    global $wpdb;

    $tables = bl_ds24_tables();
    list( $where, $params ) = bl_ds24_period_where_sql( 't' );
    list( $where, $params ) = bl_ds24_add_currency_where_sql( $where, $params, 't' );

    $gross_sales = floatval( $wpdb->get_var( bl_ds24_prepare_sql(
        "SELECT COALESCE(SUM(CASE WHEN t.is_negative = 0 THEN t.amount_brutto ELSE 0 END),0) FROM {$tables['transactions']} t {$where}",
        $params
    ) ) );

    $refunds = floatval( $wpdb->get_var( bl_ds24_prepare_sql(
        "SELECT COALESCE(SUM(CASE WHEN t.is_negative = 1 THEN ABS(t.amount_brutto) ELSE 0 END),0) FROM {$tables['transactions']} t {$where}",
        $params
    ) ) );

    $commission = floatval( $wpdb->get_var( bl_ds24_prepare_sql(
        "SELECT COALESCE(SUM(t.amount_affiliate_effect),0) FROM {$tables['transactions']} t {$where}",
        $params
    ) ) );

    $sales_count = intval( $wpdb->get_var( bl_ds24_prepare_sql(
        "SELECT COUNT(*) FROM {$tables['transactions']} t {$where}" . ( $where ? ' AND ' : ' WHERE ' ) . "t.is_negative = 0",
        $params
    ) ) );

    $attributed_count = intval( $wpdb->get_var( bl_ds24_prepare_sql(
        "SELECT COUNT(*) FROM {$tables['transactions']} t INNER JOIN {$tables['attribution']} a ON a.transaction_id = t.transaction_id {$where}" . ( $where ? ' AND ' : ' WHERE ' ) . "a.match_status = 'matched'",
        $params
    ) ) );

    bl_ds24_render_period_filter( 'analytics' );
    bl_ds24_render_goal_progress_card( 'analytics' );
    bl_ds24_render_dashboard_kpi_widget();
    ?>
    <div class="bl-admin-kpis bl-admin-kpis-5">
        <div class="bl-admin-kpi card"><strong>Brutto Umsatz</strong><span><?php echo esc_html( number_format_i18n( $gross_sales, 2 ) ); ?> €</span><small>amount, ohne Testzahlungen</small></div>
        <div class="bl-admin-kpi card"><strong>Provision Effekt</strong><span><?php echo esc_html( number_format_i18n( $commission, 2 ) ); ?> €</span><small>affiliate_amount inkl. Refunds</small></div>
        <div class="bl-admin-kpi card"><strong>Rückgaben</strong><span><?php echo esc_html( number_format_i18n( $refunds, 2 ) ); ?> €</span><small>Refunds und Chargebacks</small></div>
        <div class="bl-admin-kpi card"><strong>Zahlungen</strong><span><?php echo esc_html( number_format_i18n( $sales_count ) ); ?></span><small>Payment, Rebilling, Raten</small></div>
        <div class="bl-admin-kpi card"><strong>Zugeordnet</strong><span><?php echo esc_html( number_format_i18n( $attributed_count ) ); ?></span><small>CampaignKey Match</small></div>
    </div>

    <div class="bl-admin-grid">
        <div class="bl-admin-card card">
            <h2>Top Quellen nach Provision</h2>
            <?php bl_ds24_render_top_sources_table(); ?>
        </div>
        <div class="bl-admin-card card">
            <h2>Top Links nach Provision</h2>
            <?php bl_ds24_render_top_links_table(); ?>
        </div>
    </div>
    <?php
}

function bl_ds24_render_top_sources_table() {
    global $wpdb;

    $tables = bl_ds24_tables();
    $rows = $wpdb->get_results(
        "SELECT a.source_id, a.source_type, SUM(t.amount_affiliate_effect) AS commission, COUNT(*) AS transactions
         FROM {$tables['transactions']} t
         INNER JOIN {$tables['attribution']} a ON a.transaction_id = t.transaction_id
         WHERE a.match_status = 'matched'
           AND t.currency = 'EUR'
         GROUP BY a.source_id, a.source_type
         ORDER BY commission DESC
         LIMIT 10"
    );

    bl_ds24_render_simple_commission_table( $rows );
}

function bl_ds24_render_top_links_table() {
    global $wpdb;

    $tables = bl_ds24_tables();
    $rows = $wpdb->get_results(
        "SELECT a.link_id AS source_id, 'link' AS source_type, SUM(t.amount_affiliate_effect) AS commission, COUNT(*) AS transactions
         FROM {$tables['transactions']} t
         INNER JOIN {$tables['attribution']} a ON a.transaction_id = t.transaction_id
         WHERE a.match_status = 'matched'
           AND t.currency = 'EUR'
         GROUP BY a.link_id
         ORDER BY commission DESC
         LIMIT 10"
    );

    bl_ds24_render_simple_commission_table( $rows );
}

function bl_ds24_render_simple_commission_table( $rows ) {
    ?>
    <table class="widefat striped">
        <thead><tr><th>Name</th><th>Zahlungen</th><th>Provision</th></tr></thead>
        <tbody>
        <?php if ( $rows ) : ?>
            <?php foreach ( $rows as $row ) : ?>
                <tr>
                    <td><?php echo esc_html( $row->source_id ? get_the_title( intval( $row->source_id ) ) : 'Unbekannt' ); ?></td>
                    <td><?php echo esc_html( number_format_i18n( intval( $row->transactions ) ) ); ?></td>
                    <td><?php echo esc_html( number_format_i18n( floatval( $row->commission ), 2 ) ); ?> €</td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr><td colspan="3">Noch keine zugeordneten Daten vorhanden.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?php
}

function bl_ds24_render_transactions_tab() {
    global $wpdb;

    $tables = bl_ds24_tables();
    bl_ds24_render_period_filter( 'transactions' );

    list( $where, $params ) = bl_ds24_period_where_sql( 't' );
    list( $where, $params ) = bl_ds24_add_currency_where_sql( $where, $params, 't' );

    $rows = $wpdb->get_results( bl_ds24_prepare_sql(
        "SELECT t.*
         FROM {$tables['transactions']} t
         {$where}
         ORDER BY t.created_at DESC
         LIMIT 500",
        $params
    ) );
    ?>
    <div class="bl-admin-card card">
        <h2>Transaktionen</h2>
        <table class="widefat striped">
            <thead>
            <tr>
                <th>Zahlungszeitpunkt</th>
                <th>Typ</th>
                <th>Produkt</th>
                <th>Brutto</th>
                <th>Provision</th>
                <th>Zahlart</th>
                <th>CampaignKey</th>
                <th>Purchase ID</th>
                <th>Transaction ID</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( $rows ) : ?>
                <?php foreach ( $rows as $row ) : ?>
                    <tr>
                        <td><?php echo esc_html( $row->created_at ? mysql2date( 'd.m.Y H:i', $row->created_at ) : '—' ); ?></td>
                        <td><?php echo esc_html( $row->transaction_type_msg ?: $row->transaction_type ?: '—' ); ?></td>
                        <td><?php echo esc_html( $row->product_name ?: '—' ); ?></td>
                        <td><?php echo esc_html( number_format_i18n( floatval( $row->amount_brutto ), 2 ) ); ?> <?php echo esc_html( $row->currency ?: 'EUR' ); ?></td>
                        <td><strong><?php echo esc_html( number_format_i18n( floatval( $row->amount_affiliate_effect ), 2 ) ); ?> <?php echo esc_html( $row->currency ?: 'EUR' ); ?></strong></td>
                        <td><?php echo esc_html( $row->pay_method ?: '—' ); ?></td>
                        <td><span class="bl-lc-copy"><?php echo esc_html( $row->campaign_key ?: '—' ); ?></span></td>
                        <td><span class="bl-lc-copy"><?php echo esc_html( $row->purchase_id ?: '—' ); ?></span></td>
                        <td><span class="bl-lc-copy"><?php echo esc_html( $row->transaction_id ?: '—' ); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr><td colspan="9">Keine Transaktionen gefunden. Starte im Tab Sync einen neuen historischen Sync. Falls dort Zahlungen importiert wurden, prüfe den Zeitraumfilter oben.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function bl_ds24_render_attribution_tab() {
    global $wpdb;

    $tables = bl_ds24_tables();
    $rows = $wpdb->get_results(
        "SELECT a.*, t.amount_affiliate_effect, t.amount_brutto, t.created_at, t.product_name
         FROM {$tables['attribution']} a
         LEFT JOIN {$tables['transactions']} t ON t.transaction_id = a.transaction_id
         ORDER BY t.created_at DESC
         LIMIT 500"
    );
    ?>
    <div class="bl-admin-card card">
        <h2>Umsatz-Zuordnung</h2>
        <table class="widefat striped">
            <thead><tr><th>Zeitpunkt</th><th>Status</th><th>Produkt</th><th>CampaignKey</th><th>Klick</th><th>Quelle</th><th>CTA</th><th>Provision</th></tr></thead>
            <tbody>
            <?php if ( $rows ) : ?>
                <?php foreach ( $rows as $row ) : ?>
                    <tr>
                        <td><?php echo esc_html( $row->created_at ? mysql2date( 'd.m.Y H:i', $row->created_at ) : '—' ); ?></td>
                        <td><?php echo esc_html( $row->match_status ); ?></td>
                        <td><?php echo esc_html( $row->product_name ?: '—' ); ?></td>
                        <td><span class="bl-lc-copy"><?php echo esc_html( $row->campaign_key ?: '—' ); ?></span></td>
                        <td><?php echo esc_html( $row->link_click_id ?: '—' ); ?></td>
                        <td><?php echo esc_html( $row->source_id ? get_the_title( intval( $row->source_id ) ) : '—' ); ?></td>
                        <td><?php echo esc_html( $row->cta_position ?: '—' ); ?></td>
                        <td><?php echo esc_html( number_format_i18n( floatval( $row->amount_affiliate_effect ), 2 ) ); ?> €</td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr><td colspan="8">Noch keine Zuordnungen vorhanden.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function bl_ds24_render_sync_tab() {
    $options = bl_ds24_get_options();

    if ( isset( $_GET['synced'] ) ) {
        if ( $_GET['synced'] === '1' ) {
            echo '<div class="notice notice-success is-dismissible"><p>Historischer Sync abgeschlossen.</p></div>';
        } else {
            echo '<div class="notice notice-error is-dismissible"><p>Sync fehlgeschlagen. Siehe letzter Hinweis unten.</p></div>';
        }
    }
    ?>
    <div class="bl-admin-card card">
        <h2>Historischen Sync starten</h2>
        <p>Der Sync löscht zuerst die importierten Digistore24 Daten und lädt danach alle echten Zahlungen über <code>listTransactions()</code> neu. Testzahlungen mit Zahlart <code>Test</code> und Nicht-EUR-Zahlungen werden übersprungen. Gratisprodukte mit 0,00 EUR werden importiert. Deine Link Klicks bleiben erhalten.</p>
        <p class="bl-admin-small"><strong>Automatischer historischer Reload ist aktiv:</strong> Bei jedem Laden einer WordPress Admin Seite wird derselbe historische Reload im Hintergrund per Ajax gestartet.</p>
        <form method="post">
            <?php wp_nonce_field( 'bl_ds24_run_sync', 'bl_ds24_nonce' ); ?>
            <button type="submit" name="bl_ds24_run_sync" class="button button-primary">Alle historischen Transaktionen synchronisieren</button>
        </form>

        <?php if ( ! empty( $options['last_sync_at'] ) ) : ?>
            <p class="bl-admin-small" style="margin-top:16px;">
                Letzter Sync: <?php echo esc_html( $options['last_sync_at'] ); ?>
                <?php if ( ! empty( $options['last_sync_counts'] ) && is_array( $options['last_sync_counts'] ) ) : ?>
                    · Käufe: <?php echo esc_html( intval( $options['last_sync_counts']['purchases'] ?? 0 ) ); ?>
                    · Zahlungen: <?php echo esc_html( intval( $options['last_sync_counts']['transactions'] ?? 0 ) ); ?>
                    · Test übersprungen: <?php echo esc_html( intval( $options['last_sync_counts']['skipped_tests'] ?? 0 ) ); ?>
                    · Nicht-EUR übersprungen: <?php echo esc_html( intval( $options['last_sync_counts']['skipped_currency'] ?? 0 ) ); ?>
                    · Zugeordnet: <?php echo esc_html( intval( $options['last_sync_counts']['attributed'] ?? 0 ) ); ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <?php if ( ! empty( $options['last_auto_historical_sync_at'] ) ) : ?>
            <p class="bl-admin-small" style="margin-top:8px;">
                Letzter automatischer historischer Reload: <?php echo esc_html( $options['last_auto_historical_sync_at'] ); ?>
                <?php if ( ! empty( $options['last_auto_historical_sync_counts'] ) && is_array( $options['last_auto_historical_sync_counts'] ) ) : ?>
                    · Käufe: <?php echo esc_html( intval( $options['last_auto_historical_sync_counts']['purchases'] ?? 0 ) ); ?>
                    · Zahlungen: <?php echo esc_html( intval( $options['last_auto_historical_sync_counts']['transactions'] ?? 0 ) ); ?>
                    · Test übersprungen: <?php echo esc_html( intval( $options['last_auto_historical_sync_counts']['skipped_tests'] ?? 0 ) ); ?>
                    · Nicht-EUR übersprungen: <?php echo esc_html( intval( $options['last_auto_historical_sync_counts']['skipped_currency'] ?? 0 ) ); ?>
                    · Zugeordnet: <?php echo esc_html( intval( $options['last_auto_historical_sync_counts']['attributed'] ?? 0 ) ); ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <?php if ( ! empty( $options['last_error'] ) ) : ?>
            <p class="notice notice-warning" style="padding:12px;margin-top:16px;"><strong>Letzter Hinweis:</strong> <?php echo esc_html( $options['last_error'] ); ?></p>
        <?php endif; ?>
    </div>

    <?php if ( ! empty( $options['last_debug'] ) && is_array( $options['last_debug'] ) ) : ?>
        <details class="bl-admin-details">
            <summary>Debug Informationen anzeigen</summary>
            <div class="bl-admin-card card">
                <pre style="white-space:pre-wrap;max-height:360px;overflow:auto;"><?php echo esc_html( print_r( $options['last_debug'], true ) ); ?></pre>
            </div>
        </details>
    <?php endif; ?>
    <?php
}

function bl_ds24_render_connection_tab() {
    $options = bl_ds24_get_options();

    if ( isset( $_GET['saved'] ) ) {
        echo '<div class="notice notice-success is-dismissible"><p>Einstellungen gespeichert.</p></div>';
    }
    ?>
    <form method="post">
        <?php wp_nonce_field( 'bl_ds24_save_settings', 'bl_ds24_nonce' ); ?>
        <div class="bl-admin-card card">
            <h2>Verbindung</h2>

            <div class="bl-admin-field">
                <label for="api_key">Digistore24 API Key</label>
                <input type="text" id="api_key" name="api_key" value="<?php echo esc_attr( $options['api_key'] ); ?>" class="regular-text" autocomplete="off">
                <span class="bl-admin-help">Readonly reicht zum Auslesen. Der Key wird in der WordPress Datenbank gespeichert.</span>
            </div>

            <div class="bl-admin-field">
                <label for="account_mode">Verbundener Account</label>
                <select id="account_mode" name="account_mode">
                    <option value="affiliate" <?php selected( $options['account_mode'], 'affiliate' ); ?>>Affiliate Account</option>
                    <option value="vendor" <?php selected( $options['account_mode'], 'vendor' ); ?>>Vendor Account</option>
                </select>
                <span class="bl-admin-help">Für dein Setup sollte Affiliate Account aktiv sein.</span>
            </div>

            <div class="bl-admin-field">
                <label for="start_from">Historischer Sync ab</label>
                <input type="text" id="start_from" name="start_from" value="<?php echo esc_attr( $options['start_from'] ); ?>" class="regular-text" placeholder="2000-01-01 00:00:00">
                <span class="bl-admin-help">Für alles: 2000-01-01 00:00:00.</span>
            </div>

            <button type="submit" name="bl_ds24_save_settings" class="button button-primary">Einstellungen speichern</button>
        </div>
    </form>
    <?php
}

function bl_ds24_reset_import_tables() {
    global $wpdb;

    $tables = bl_ds24_tables();
    bl_ds24_create_tables();

    $wpdb->query( "DELETE FROM {$tables['attribution']}" );
    $wpdb->query( "DELETE FROM {$tables['transactions']}" );
    $wpdb->query( "DELETE FROM {$tables['purchases']}" );
}

function bl_ds24_connect_api() {
    $options = bl_ds24_get_options();

    if ( empty( $options['api_key'] ) ) {
        throw new Exception( 'Kein Digistore24 API Key gespeichert.' );
    }

    if ( ! bl_ds24_load_connector() ) {
        throw new Exception( 'DigistoreApi Connector nicht gefunden. Erwartet: ' . bl_ds24_connector_path() );
    }

    $api = DigistoreApi::connect( $options['api_key'] );

    if ( method_exists( $api, 'setLanguage' ) ) {
        $api->setLanguage( 'de' );
    }

    if ( method_exists( $api, 'setOperator' ) ) {
        $api->setOperator( 'WordPress Digistore24 Sync' );
    }

    return $api;
}

function bl_ds24_run_historical_sync() {
    $options = bl_ds24_get_options();
    $counts = array(
        'purchases'      => 0,
        'transactions'   => 0,
        'skipped_tests'    => 0,
        'skipped_currency' => 0,
        'attributed'     => 0,
    );
    $debug = array();
    $errors = array();

    try {
        bl_ds24_reset_import_tables();
        $api = bl_ds24_connect_api();

        $transactions_result = bl_ds24_import_transactions( $api, $options, $debug, $errors );
        $counts['transactions']  = $transactions_result['count'];
        $counts['skipped_tests']    = $transactions_result['skipped_tests'];
        $counts['skipped_currency'] = $transactions_result['skipped_currency'];
        $counts['purchases']     = bl_ds24_count_purchases();

        $counts['attributed'] = bl_ds24_build_attribution( $debug, $errors );

        bl_ds24_update_options( array(
            'last_sync_at'     => current_time( 'mysql' ),
            'last_sync_counts' => $counts,
            'last_error'       => implode( ' | ', array_filter( $errors ) ),
            'last_debug'       => $debug,
        ) );

        return array( 'success' => true, 'counts' => $counts );
    } catch ( Exception $e ) {
        $errors[] = $e->getMessage();

        bl_ds24_update_options( array(
            'last_sync_at'     => current_time( 'mysql' ),
            'last_sync_counts' => $counts,
            'last_error'       => implode( ' | ', array_filter( $errors ) ),
            'last_debug'       => $debug,
        ) );

        return array( 'success' => false, 'counts' => $counts, 'error' => $e->getMessage() );
    }
}

function bl_ds24_count_purchases() {
    global $wpdb;

    $tables = bl_ds24_tables();
    return intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['purchases']}" ) );
}

function bl_ds24_import_transactions( $api, $options, &$debug, &$errors ) {
    $page = 1;
    $page_size = 500;
    $count = 0;
    $skipped_tests = 0;
    $skipped_currency = 0;
    $max_pages = 500;

    while ( $page <= $max_pages ) {
        try {
            $response = bl_ds24_call_list_transactions( $api, $options['start_from'], 'now', $page, $page_size );
        } catch ( Exception $e ) {
            $errors[] = 'listTransactions: ' . $e->getMessage();
            break;
        }

        $items = bl_ds24_extract_items( $response, array( 'transaction_list', 'transactions', 'items', 'list' ) );
        $page_count = bl_ds24_response_int( $response, array( 'page_count' ), 0 );
        $item_count = bl_ds24_response_int( $response, array( 'item_count', 'total', 'count' ), 0 );

        $debug['listTransactions_page_' . $page] = array(
            'items'      => count( $items ),
            'page_count' => $page_count,
            'item_count' => $item_count,
            'keys'       => bl_ds24_object_keys( $response ),
        );

        if ( empty( $items ) ) {
            break;
        }

        foreach ( $items as $item ) {
            $transaction = bl_ds24_to_array( $item );

            if ( bl_ds24_is_test_transaction( $transaction ) ) {
                $skipped_tests++;
                continue;
            }

            if ( ! bl_ds24_is_eur_transaction( $transaction ) ) {
                $skipped_currency++;
                continue;
            }

            bl_ds24_upsert_purchase_from_transaction( $transaction );

            if ( bl_ds24_insert_transaction( $transaction, $options ) ) {
                $count++;
            }
        }

        if ( $page_count > 0 ) {
            if ( $page >= $page_count ) {
                break;
            }
        } elseif ( count( $items ) < $page_size ) {
            break;
        }

        $page++;
    }

    if ( $count === 0 ) {
        $errors[] = 'Keine echten Transaktionen importiert. Prüfe API Key, Zeitraum und ob Digistore24 nur Testzahlungen oder Nicht-EUR-Zahlungen geliefert hat. Gratisprodukte mit 0,00 EUR werden nicht übersprungen.';
    }

    return array(
        'count'         => $count,
        'skipped_tests'    => $skipped_tests,
        'skipped_currency' => $skipped_currency,
    );
}

function bl_ds24_call_list_transactions( $api, $from, $to, $page, $page_size ) {
    $search = array();

    $attempts = array(
        array( $from, $to, $search, 'date', 'asc', $page, $page_size ),
        array( $from, $to, $search, 'transaction_created_at', 'asc', $page, $page_size ),
        array( $from, $to, $search, $page, $page_size ),
        array( $from, $to, $search ),
        array( $from, $to ),
    );

    return bl_ds24_try_api_attempts( $api, 'listTransactions', $attempts );
}

function bl_ds24_try_api_attempts( $api, $function, $attempts ) {
    $messages = array();

    foreach ( $attempts as $args ) {
        try {
            return call_user_func_array( array( $api, $function ), $args );
        } catch ( Exception $e ) {
            $messages[] = $e->getMessage();
        }
    }

    throw new Exception( implode( ' || ', array_slice( $messages, 0, 5 ) ) );
}

function bl_ds24_upsert_purchase_from_transaction( $transaction ) {
    global $wpdb;

    $tables = bl_ds24_tables();

    $purchase_id = bl_ds24_first_value( $transaction, array( 'purchase_id', 'purchaseId', 'order_id', 'orderId' ) );

    if ( ! $purchase_id ) {
        return false;
    }

    $tracking = bl_ds24_extract_campaign_from_array( $transaction );

    $result = $wpdb->replace(
        $tables['purchases'],
        array(
            'purchase_id'      => sanitize_text_field( $purchase_id ),
            'product_id'       => intval( bl_ds24_first_value( $transaction, array( 'main_product_id', 'product_id', 'productId' ) ) ),
            'product_name'     => sanitize_text_field( bl_ds24_first_value( $transaction, array( 'main_product_name', 'product_name', 'productName' ) ) ),
            'billing_type'     => sanitize_text_field( bl_ds24_first_value( $transaction, array( 'billing_type', 'billingType' ) ) ),
            'billing_status'   => sanitize_text_field( bl_ds24_first_value( $transaction, array( 'billing_status', 'billingStatus', 'status' ) ) ),
            'amount_brutto'    => bl_ds24_number( bl_ds24_first_value( $transaction, array( 'amount' ) ) ),
            'amount_affiliate' => bl_ds24_number( bl_ds24_first_value( $transaction, array( 'affiliate_amount' ) ) ),
            'currency'         => sanitize_text_field( bl_ds24_normalize_currency_for_storage( $transaction ) ),
            'campaign_key'     => sanitize_text_field( $tracking['campaign_key'] ),
            'click_id'         => sanitize_text_field( $tracking['click_id'] ),
            'sub_ids'          => wp_json_encode( $tracking['sub_ids'] ),
            'raw_json'         => wp_json_encode( $transaction ),
            'created_at'       => bl_ds24_date_mysql( bl_ds24_first_value( $transaction, array( 'created_at', 'createdAt' ) ) ),
            'imported_at'      => current_time( 'mysql' ),
        )
    );

    return $result !== false;
}

function bl_ds24_insert_transaction( $transaction, $options ) {
    global $wpdb;

    if ( ! bl_ds24_is_eur_transaction( $transaction ) ) {
        return false;
    }

    $tables = bl_ds24_tables();
    $tracking = bl_ds24_extract_campaign_from_array( $transaction );

    $purchase_id = bl_ds24_first_value( $transaction, array( 'purchase_id', 'purchaseId', 'order_id', 'orderId' ) );
    $transaction_id = bl_ds24_first_value( $transaction, array( 'transaction_id', 'transactionId', 'id' ) );

    $type = bl_ds24_normalize_transaction_type( bl_ds24_first_value( $transaction, array( 'transaction_type', 'transactionType', 'type', 'event', 'event_name' ) ) );
    $type_msg = bl_ds24_first_value( $transaction, array( 'transaction_type_msg', 'transactionTypeMsg' ) );
    $payment_date = bl_ds24_first_value( $transaction, array( 'transaction_created_at', 'transactionCreatedAt', 'transaction_pay_date', 'transactionPayDate', 'created_at', 'createdAt' ) );
    $created_at = bl_ds24_date_mysql( $payment_date );
    $purchase_created_at = bl_ds24_date_mysql( bl_ds24_first_value( $transaction, array( 'created_at', 'createdAt' ) ) );

    $amount_raw = bl_ds24_number( bl_ds24_first_value( $transaction, array( 'amount' ) ) );
    $brutto = $amount_raw;
    $affiliate = bl_ds24_number( bl_ds24_first_value( $transaction, array( 'affiliate_amount' ) ) );

    $is_negative = bl_ds24_is_negative_transaction( $type, $transaction );

    if ( $is_negative ) {
        $brutto = -abs( $brutto );
        $affiliate = -abs( $affiliate );
    }

    if ( ! $transaction_id ) {
        $transaction_id = sha1( $purchase_id . '|' . $type . '|' . $created_at . '|' . $amount_raw . '|' . wp_json_encode( $transaction ) );
    }

    $currency = bl_ds24_normalize_currency_for_storage( $transaction );
    $product_id = intval( bl_ds24_first_value( $transaction, array( 'main_product_id', 'product_id', 'productId' ) ) );
    $product_name = bl_ds24_first_value( $transaction, array( 'main_product_name', 'product_name', 'productName' ) );
    $pay_method = bl_ds24_first_value( $transaction, array( 'transaction_pay_method_msg', 'transaction_pay_method', 'pay_method', 'payMethod' ) );

    $result = $wpdb->replace(
        $tables['transactions'],
        array(
            'transaction_id'          => sanitize_text_field( $transaction_id ),
            'purchase_id'             => sanitize_text_field( $purchase_id ),
            'product_id'              => $product_id,
            'product_name'            => sanitize_text_field( $product_name ),
            'transaction_type'        => sanitize_text_field( $type ),
            'transaction_type_msg'    => sanitize_text_field( $type_msg ),
            'status'                  => sanitize_text_field( bl_ds24_first_value( $transaction, array( 'billing_status', 'status', 'transaction_status', 'payment_status' ) ) ),
            'pay_method'              => sanitize_text_field( $pay_method ),
            'amount_raw'              => $amount_raw,
            'amount_brutto'           => $brutto,
            'amount_affiliate'        => $affiliate,
            'amount_affiliate_effect' => $affiliate,
            'commission_source'       => 'affiliate_amount',
            'currency'                => sanitize_text_field( $currency ?: 'EUR' ),
            'campaign_key'            => sanitize_text_field( $tracking['campaign_key'] ),
            'click_id'                => sanitize_text_field( $tracking['click_id'] ),
            'is_negative'             => $is_negative ? 1 : 0,
            'is_test'                 => 0,
            'raw_json'                => wp_json_encode( $transaction ),
            'created_at'              => $created_at,
            'purchase_created_at'     => $purchase_created_at,
            'imported_at'             => current_time( 'mysql' ),
        )
    );

    return $result !== false;
}

function bl_ds24_build_attribution( &$debug, &$errors ) {
    global $wpdb;

    $tables = bl_ds24_tables();
    $count = 0;

    $clicks_exist = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tables['clicks'] ) );

    if ( $clicks_exist !== $tables['clicks'] ) {
        $errors[] = 'Klicktabelle nicht gefunden: ' . $tables['clicks'];
        return 0;
    }

    $order_column = bl_ds24_table_has_column( $tables['clicks'], 'clicked_at' ) ? 'clicked_at' : 'id';
    $transactions = $wpdb->get_results( "SELECT transaction_id, purchase_id, campaign_key FROM {$tables['transactions']} ORDER BY created_at ASC" );
    $status_counts = array(
        'matched'              => 0,
        'no_click_match'       => 0,
        'missing_campaign_key' => 0,
    );

    foreach ( $transactions as $transaction ) {
        $campaign_key = trim( (string) $transaction->campaign_key );
        $click = null;
        $match_status = 'missing_campaign_key';

        if ( $campaign_key !== '' ) {
            $sql = "SELECT * FROM {$tables['clicks']} WHERE campaign_key = %s ORDER BY {$order_column} DESC LIMIT 1";
            $click = $wpdb->get_row( $wpdb->prepare( $sql, $campaign_key ) );
            $match_status = $click ? 'matched' : 'no_click_match';
        }

        $wpdb->replace(
            $tables['attribution'],
            array(
                'transaction_id' => $transaction->transaction_id,
                'purchase_id'    => $transaction->purchase_id,
                'campaign_key'   => sanitize_text_field( $campaign_key ),
                'link_click_id'  => $click ? intval( $click->id ) : null,
                'link_id'        => $click && isset( $click->link_id ) ? intval( $click->link_id ) : null,
                'source_id'      => $click && isset( $click->source_id ) ? intval( $click->source_id ) : null,
                'source_type'    => $click && isset( $click->source_type ) ? sanitize_text_field( $click->source_type ) : '',
                'session_id'     => $click && isset( $click->session_id ) ? sanitize_text_field( $click->session_id ) : '',
                'cta_position'   => $click && isset( $click->cta_position ) ? sanitize_text_field( $click->cta_position ) : '',
                'link_type'      => $click && isset( $click->link_type ) ? sanitize_text_field( $click->link_type ) : '',
                'match_status'   => $match_status,
                'created_at'     => current_time( 'mysql' ),
            )
        );

        if ( isset( $status_counts[ $match_status ] ) ) {
            $status_counts[ $match_status ]++;
        }

        if ( $click ) {
            $count++;
        }
    }

    $debug['attribution'] = $status_counts;

    return $count;
}

function bl_ds24_extract_items( $response, $keys ) {
    $data = bl_ds24_to_array( $response );

    if ( bl_ds24_is_list_array( $data ) ) {
        return $data;
    }

    foreach ( $keys as $key ) {
        if ( isset( $data[ $key ] ) && is_array( $data[ $key ] ) ) {
            return $data[ $key ];
        }
    }

    if ( isset( $data['data'] ) && is_array( $data['data'] ) ) {
        foreach ( $keys as $key ) {
            if ( isset( $data['data'][ $key ] ) && is_array( $data['data'][ $key ] ) ) {
                return $data['data'][ $key ];
            }
        }
    }

    return array();
}

function bl_ds24_response_int( $response, $keys, $default = 0 ) {
    $data = bl_ds24_to_array( $response );

    foreach ( $keys as $key ) {
        if ( isset( $data[ $key ] ) ) {
            return intval( $data[ $key ] );
        }
    }

    if ( isset( $data['data'] ) && is_array( $data['data'] ) ) {
        foreach ( $keys as $key ) {
            if ( isset( $data['data'][ $key ] ) ) {
                return intval( $data['data'][ $key ] );
            }
        }
    }

    return intval( $default );
}

function bl_ds24_to_array( $value ) {
    if ( is_array( $value ) ) {
        return $value;
    }

    if ( is_object( $value ) ) {
        return json_decode( wp_json_encode( $value ), true );
    }

    return array();
}

function bl_ds24_is_list_array( $array ) {
    if ( ! is_array( $array ) || empty( $array ) ) {
        return false;
    }

    return array_keys( $array ) === range( 0, count( $array ) - 1 );
}

function bl_ds24_first_value( $array, $keys, $default = '' ) {
    if ( ! is_array( $array ) ) {
        return $default;
    }

    foreach ( $keys as $key ) {
        if ( array_key_exists( $key, $array ) && $array[ $key ] !== null && $array[ $key ] !== '' ) {
            return $array[ $key ];
        }
    }

    return $default;
}

function bl_ds24_recursive_find( $array, $keys ) {
    if ( ! is_array( $array ) ) {
        return null;
    }

    foreach ( $keys as $key ) {
        if ( array_key_exists( $key, $array ) && $array[ $key ] !== null && $array[ $key ] !== '' ) {
            return array( 'key' => $key, 'value' => $array[ $key ] );
        }
    }

    foreach ( $array as $value ) {
        if ( is_array( $value ) ) {
            $found = bl_ds24_recursive_find( $value, $keys );

            if ( $found !== null ) {
                return $found;
            }
        }
    }

    return null;
}

function bl_ds24_extract_campaign_from_array( $array ) {
    $tracking = array(
        'campaign_key' => '',
        'click_id'     => '',
        'sub_ids'      => array(),
    );

    $campaign = bl_ds24_recursive_find( $array, array( 'campaignkey', 'campaign_key', 'campaignKey' ) );
    $click_id = bl_ds24_recursive_find( $array, array( 'click_id', 'clickId' ) );
    $sub_ids  = bl_ds24_recursive_find( $array, array( 'sub_ids', 'subIds', 'subids' ) );

    if ( $campaign ) {
        $tracking['campaign_key'] = is_scalar( $campaign['value'] ) ? (string) $campaign['value'] : '';
    }

    if ( $click_id ) {
        $tracking['click_id'] = is_scalar( $click_id['value'] ) ? (string) $click_id['value'] : '';
    }

    if ( $sub_ids && is_array( $sub_ids['value'] ) ) {
        $tracking['sub_ids'] = $sub_ids['value'];
    }

    return $tracking;
}

function bl_ds24_number( $value ) {
    if ( is_numeric( $value ) ) {
        return floatval( $value );
    }

    if ( ! is_string( $value ) ) {
        return 0.0;
    }

    $value = trim( $value );
    $value = str_replace( array( '€', 'EUR', 'CHF', ' ' ), '', $value );

    if ( strpos( $value, ',' ) !== false && strpos( $value, '.' ) !== false ) {
        $value = str_replace( '.', '', $value );
        $value = str_replace( ',', '.', $value );
    } elseif ( strpos( $value, ',' ) !== false ) {
        $value = str_replace( ',', '.', $value );
    }

    return is_numeric( $value ) ? floatval( $value ) : 0.0;
}

function bl_ds24_date_mysql( $value ) {
    if ( empty( $value ) ) {
        return current_time( 'mysql' );
    }

    $value = trim( (string) $value );

    if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
        $value .= ' 00:00:00';
    }

    $timestamp = strtotime( $value );

    if ( ! $timestamp ) {
        return current_time( 'mysql' );
    }

    return date( 'Y-m-d H:i:s', $timestamp );
}

function bl_ds24_normalize_transaction_type( $value ) {
    $value = strtolower( trim( (string) $value ) );

    if ( $value === '' ) {
        return 'payment';
    }

    if ( strpos( $value, 'chargeback' ) !== false || strpos( $value, 'rücklast' ) !== false ) {
        return 'chargeback';
    }

    if ( strpos( $value, 'refund' ) !== false || strpos( $value, 'rückgabe' ) !== false || strpos( $value, 'storno' ) !== false ) {
        return 'refund';
    }

    if ( strpos( $value, 'rebill' ) !== false ) {
        return 'rebilling';
    }

    if ( strpos( $value, 'payment' ) !== false || strpos( $value, 'zahlung' ) !== false ) {
        return 'payment';
    }

    return sanitize_key( $value );
}

function bl_ds24_is_negative_transaction( $type, $transaction ) {
    if ( in_array( $type, array( 'refund', 'chargeback', 'reversal', 'cancelled' ), true ) ) {
        return true;
    }

    $type_msg = strtolower( (string) bl_ds24_first_value( $transaction, array( 'transaction_type_msg', 'transactionTypeMsg' ) ) );

    if ( strpos( $type_msg, 'rückgabe' ) !== false || strpos( $type_msg, 'rücklast' ) !== false || strpos( $type_msg, 'refund' ) !== false || strpos( $type_msg, 'chargeback' ) !== false ) {
        return true;
    }

    $status = strtolower( (string) bl_ds24_first_value( $transaction, array( 'status', 'transaction_status', 'payment_status', 'billing_status' ) ) );

    return in_array( $status, array( 'refunded', 'chargeback', 'cancelled', 'canceled' ), true );
}

function bl_ds24_is_test_transaction( $transaction ) {
    $pay_method = strtolower( trim( (string) bl_ds24_first_value( $transaction, array( 'transaction_pay_method', 'pay_method', 'payment_method' ) ) ) );
    $pay_msg = strtolower( trim( (string) bl_ds24_first_value( $transaction, array( 'transaction_pay_method_msg', 'pay_method_msg', 'payment_method_msg' ) ) ) );
    $order_type = strtolower( trim( (string) bl_ds24_first_value( $transaction, array( 'order_type', 'orderType' ) ) ) );

    if ( $pay_method === 'test' || $pay_msg === 'test' || $order_type === 'test' ) {
        return true;
    }

    if ( isset( $transaction['is_test'] ) && in_array( strtoupper( (string) $transaction['is_test'] ), array( 'Y', 'YES', '1', 'TRUE' ), true ) ) {
        return true;
    }

    return false;
}

function bl_ds24_table_has_column( $table, $column ) {
    global $wpdb;

    $found = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$table} LIKE %s", $column ) );
    return ! empty( $found );
}

function bl_ds24_object_keys( $value ) {
    $array = bl_ds24_to_array( $value );

    if ( isset( $array['data'] ) && is_array( $array['data'] ) ) {
        return array_slice( array_keys( $array['data'] ), 0, 20 );
    }

    if ( ! is_array( $array ) ) {
        return array();
    }

    return array_slice( array_keys( $array ), 0, 20 );
}
