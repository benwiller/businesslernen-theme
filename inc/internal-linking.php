<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'BL_INTERNAL_LINKING_DB_VERSION', '1.0.0' );
define( 'BL_INTERNAL_LINKING_RULES_KEY', 'bl_internal_linking_rules' );
define( 'BL_INTERNAL_LINKING_SETTINGS_KEY', 'bl_internal_linking_settings' );

function bl_il_create_tables() {
    global $wpdb;

    if ( get_option( 'bl_internal_linking_db_version' ) === BL_INTERNAL_LINKING_DB_VERSION ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $table   = $wpdb->prefix . 'bl_internal_link_clicks';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        rule_id VARCHAR(80) NOT NULL,
        source_id BIGINT UNSIGNED NULL,
        source_type VARCHAR(40) NULL,
        target_id BIGINT UNSIGNED NULL,
        target_type VARCHAR(40) NULL,
        keyword VARCHAR(255) NULL,
        session_id CHAR(64) NULL,
        clicked_at DATETIME NOT NULL,
        referrer TEXT NULL,
        device_type VARCHAR(20) NULL,
        user_agent VARCHAR(255) NULL,
        ip_hash CHAR(64) NULL,
        is_bot TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        KEY rule_id (rule_id),
        KEY source_id (source_id),
        KEY source_type (source_type),
        KEY target_id (target_id),
        KEY target_type (target_type),
        KEY session_id (session_id),
        KEY clicked_at (clicked_at),
        KEY is_bot (is_bot)
    ) {$charset};";

    dbDelta( $sql );

    update_option( 'bl_internal_linking_db_version', BL_INTERNAL_LINKING_DB_VERSION, false );
}
add_action( 'init', 'bl_il_create_tables', 8 );
add_action( 'admin_init', 'bl_il_create_tables' );

function bl_il_default_settings() {
    return array(
        'enabled'              => '1',
        'max_links_per_post'   => 5,
        'max_links_per_target' => 1,
        'open_new_tab'         => '0',
        'track_clicks'         => '1',
        'post_types'           => array( 'review', 'post', 'page' ),
    );
}

function bl_il_get_settings() {
    $settings = get_option( BL_INTERNAL_LINKING_SETTINGS_KEY, array() );

    if ( ! is_array( $settings ) ) {
        $settings = array();
    }

    return wp_parse_args( $settings, bl_il_default_settings() );
}

function bl_il_get_rules() {
    $rules = get_option( BL_INTERNAL_LINKING_RULES_KEY, array() );

    if ( ! is_array( $rules ) ) {
        return array();
    }

    uasort( $rules, function( $a, $b ) {
        $a_priority = isset( $a['priority'] ) ? intval( $a['priority'] ) : 10;
        $b_priority = isset( $b['priority'] ) ? intval( $b['priority'] ) : 10;

        return $b_priority <=> $a_priority;
    } );

    return $rules;
}

function bl_il_save_rules( $rules ) {
    if ( ! is_array( $rules ) ) {
        $rules = array();
    }

    update_option( BL_INTERNAL_LINKING_RULES_KEY, $rules, false );
}

function bl_il_available_post_types() {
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

function bl_il_register_menu() {
    add_management_page(
        'Interne Verlinkung',
        'Interne Verlinkung',
        'manage_options',
        'bl-internal-linking',
        'bl_il_render_admin_page'
    );
}
add_action( 'admin_menu', 'bl_il_register_menu' );

function bl_il_admin_styles() {
    $screen = get_current_screen();

    if ( ! $screen || $screen->id !== 'tools_page_bl-internal-linking' ) {
        return;
    }
    ?>
    <style>
        .bl-il-badge {
            display: inline-block;
            border-radius: 999px;
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .bl-il-badge-active {
            background: #edfaef;
            color: #008a20;
        }

        .bl-il-badge-inactive {
            background: #f0f0f1;
            color: #50575e;
        }

        .bl-il-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .bl-il-copy {
            font-family: monospace;
            font-size: 12px;
            word-break: break-all;
        }
    </style>
    <?php
}
add_action( 'admin_head', 'bl_il_admin_styles' );

function bl_il_admin_assets() {
    $screen = get_current_screen();

    if ( ! $screen || $screen->id !== 'tools_page_bl-internal-linking' ) {
        return;
    }

    wp_enqueue_script(
        'bl-il-chartjs',
        'https://cdn.jsdelivr.net/npm/chart.js',
        array(),
        null,
        true
    );
}
add_action( 'admin_enqueue_scripts', 'bl_il_admin_assets' );

function bl_il_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'rules';

    if ( ! in_array( $tab, array( 'rules', 'edit', 'suggestions', 'analytics', 'settings' ), true ) ) {
        $tab = 'rules';
    }

    $base_url = admin_url( 'tools.php?page=bl-internal-linking' );
    ?>
    <div class="wrap bl-admin-wrap">
        <h1>Interne Verlinkung</h1>

        <?php if ( isset( $_GET['saved'] ) ) : ?>
            <div class="notice notice-success is-dismissible"><p>Gespeichert.</p></div>
        <?php endif; ?>

        <?php if ( isset( $_GET['deleted'] ) ) : ?>
            <div class="notice notice-success is-dismissible"><p>Regel gelöscht.</p></div>
        <?php endif; ?>

        <div class="bl-admin-tabs">
            <a class="bl-admin-tab <?php echo $tab === 'rules' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'rules', $base_url ) ); ?>">Regeln</a>
            <a class="bl-admin-tab <?php echo $tab === 'edit' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'edit', $base_url ) ); ?>">Neue Regel</a>
            <a class="bl-admin-tab <?php echo $tab === 'suggestions' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'suggestions', $base_url ) ); ?>">Vorschläge</a>
            <a class="bl-admin-tab <?php echo $tab === 'analytics' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'analytics', $base_url ) ); ?>">Analytics</a>
            <a class="bl-admin-tab <?php echo $tab === 'settings' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base_url ) ); ?>">Einstellungen</a>
        </div>

        <?php
        if ( $tab === 'edit' ) {
            bl_il_render_edit_page();
        } elseif ( $tab === 'suggestions' ) {
            bl_il_render_suggestions_page();
        } elseif ( $tab === 'analytics' ) {
            bl_il_render_analytics_page();
        } elseif ( $tab === 'settings' ) {
            bl_il_render_settings_page();
        } else {
            bl_il_render_rules_page();
        }
        ?>
    </div>
    <?php
}

function bl_il_empty_rule() {
    return array(
        'id'                => '',
        'title'             => '',
        'active'            => '1',
        'keywords'          => '',
        'target_type'       => 'post',
        'target_post_id'    => 0,
        'custom_url'        => '',
        'priority'          => 10,
        'max_per_post'      => 1,
        'post_types'        => array( 'review', 'post', 'page' ),
        'exclude_post_ids'  => '',
        'nofollow'          => '0',
        'new_tab'           => '0',
        'case_sensitive'    => '0',
        'note'              => '',
    );
}

function bl_il_get_rule( $rule_id ) {
    $rules = bl_il_get_rules();

    if ( isset( $rules[ $rule_id ] ) && is_array( $rules[ $rule_id ] ) ) {
        return wp_parse_args( $rules[ $rule_id ], bl_il_empty_rule() );
    }

    return bl_il_empty_rule();
}

function bl_il_render_rules_page() {
    $rules = bl_il_get_rules();
    ?>
    <div class="bl-admin-card card">
        <h2>Automatische Link-Regeln</h2>

        <p>Diese Regeln verlinken passende Begriffe automatisch beim Anzeigen des Inhalts. Der gespeicherte Beitragstext bleibt unverändert.</p>

        <table class="widefat striped">
            <thead>
            <tr>
                <th>Status</th>
                <th>Titel</th>
                <th>Keywords</th>
                <th>Ziel</th>
                <th>Post Types</th>
                <th>Priorität</th>
                <th>Max.</th>
                <th>Aktionen</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( $rules ) : ?>
                <?php foreach ( $rules as $rule_id => $rule ) : ?>
                    <?php $rule = wp_parse_args( $rule, bl_il_empty_rule() ); ?>
                    <tr>
                        <td>
                            <?php if ( $rule['active'] === '1' ) : ?>
                                <span class="bl-il-badge bl-il-badge-active">Aktiv</span>
                            <?php else : ?>
                                <span class="bl-il-badge bl-il-badge-inactive">Inaktiv</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo esc_html( $rule['title'] ); ?></strong></td>
                        <td><?php echo esc_html( bl_il_short_text( $rule['keywords'], 80 ) ); ?></td>
                        <td><?php echo wp_kses_post( bl_il_rule_target_label( $rule ) ); ?></td>
                        <td><?php echo esc_html( implode( ', ', (array) $rule['post_types'] ) ); ?></td>
                        <td><?php echo esc_html( intval( $rule['priority'] ) ); ?></td>
                        <td><?php echo esc_html( intval( $rule['max_per_post'] ) ); ?></td>
                        <td>
                            <div class="bl-il-actions">
                                <a class="button" href="<?php echo esc_url( admin_url( 'tools.php?page=bl-internal-linking&tab=edit&rule_id=' . rawurlencode( $rule_id ) ) ); ?>">Bearbeiten</a>

                                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Regel wirklich löschen?');">
                                    <input type="hidden" name="action" value="bl_il_delete_rule">
                                    <input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule_id ); ?>">
                                    <?php wp_nonce_field( 'bl_il_delete_rule', 'bl_il_delete_nonce' ); ?>
                                    <button type="submit" class="button">Löschen</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr><td colspan="8">Noch keine Regeln vorhanden.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function bl_il_render_edit_page() {
    $rule_id = isset( $_GET['rule_id'] ) ? sanitize_key( wp_unslash( $_GET['rule_id'] ) ) : '';
    $rule = $rule_id ? bl_il_get_rule( $rule_id ) : bl_il_empty_rule();

    if ( empty( $rule['id'] ) ) {
        $rule['id'] = $rule_id;
    }

    $available_post_types = bl_il_available_post_types();
    $target_posts = bl_il_get_target_posts();

    if ( isset( $_GET['prefill_keyword'] ) ) {
        $rule['keywords'] = sanitize_text_field( wp_unslash( $_GET['prefill_keyword'] ) );
    }

    if ( isset( $_GET['prefill_target_id'] ) ) {
        $rule['target_post_id'] = intval( $_GET['prefill_target_id'] );
        $rule['target_type'] = 'post';
    }

    if ( isset( $_GET['prefill_title'] ) ) {
        $rule['title'] = sanitize_text_field( wp_unslash( $_GET['prefill_title'] ) );
    }
    ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="bl_il_save_rule">
        <input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule['id'] ); ?>">
        <?php wp_nonce_field( 'bl_il_save_rule', 'bl_il_rule_nonce' ); ?>

        <div class="bl-admin-grid">
            <div class="bl-admin-card card">
                <h2>Regel</h2>

                <div class="bl-admin-field">
                    <label>
                        <input type="checkbox" name="active" value="1" <?php checked( $rule['active'], '1' ); ?>>
                        Aktiv
                    </label>
                </div>

                <div class="bl-admin-field">
                    <label for="bl_il_title">Titel</label>
                    <input type="text" id="bl_il_title" name="title" value="<?php echo esc_attr( $rule['title'] ); ?>" placeholder="z. B. Onlinekurs erstellen" required>
                </div>

                <div class="bl-admin-field">
                    <label for="bl_il_keywords">Keywords und Synonyme</label>
                    <textarea id="bl_il_keywords" name="keywords" rows="8" placeholder="Ein Begriff pro Zeile"><?php echo esc_textarea( $rule['keywords'] ); ?></textarea>
                    <span class="bl-admin-help">Ein Begriff pro Zeile. Der erste passende Begriff wird automatisch verlinkt.</span>
                </div>

                <div class="bl-admin-field">
                    <label for="bl_il_priority">Priorität</label>
                    <input type="number" id="bl_il_priority" name="priority" value="<?php echo esc_attr( intval( $rule['priority'] ) ); ?>" min="0" step="1">
                    <span class="bl-admin-help">Höhere Zahl gewinnt, wenn mehrere Regeln passen.</span>
                </div>

                <div class="bl-admin-field">
                    <label for="bl_il_max_per_post">Maximale Links pro Beitrag für diese Regel</label>
                    <input type="number" id="bl_il_max_per_post" name="max_per_post" value="<?php echo esc_attr( intval( $rule['max_per_post'] ) ); ?>" min="1" max="10" step="1">
                </div>
            </div>

            <div class="bl-admin-card card">
                <h2>Ziel</h2>

                <div class="bl-admin-field">
                    <label for="bl_il_target_type">Zieltyp</label>
                    <select id="bl_il_target_type" name="target_type">
                        <option value="post" <?php selected( $rule['target_type'], 'post' ); ?>>Beitrag, Bericht, Seite oder Anbieter</option>
                        <option value="custom" <?php selected( $rule['target_type'], 'custom' ); ?>>Custom URL</option>
                    </select>
                </div>

                <div class="bl-admin-field">
                    <label for="bl_il_target_post_id">Ziel auswählen</label>
                    <select id="bl_il_target_post_id" name="target_post_id">
                        <option value="0">Kein Ziel auswählen</option>
                        <?php foreach ( $target_posts as $target_post ) : ?>
                            <option value="<?php echo esc_attr( $target_post->ID ); ?>" <?php selected( intval( $rule['target_post_id'] ), $target_post->ID ); ?>>
                                <?php echo esc_html( get_the_title( $target_post->ID ) . ' [' . get_post_type( $target_post->ID ) . '] #' . $target_post->ID ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="bl-admin-field">
                    <label for="bl_il_custom_url">Custom URL</label>
                    <input type="url" id="bl_il_custom_url" name="custom_url" value="<?php echo esc_attr( $rule['custom_url'] ); ?>" placeholder="https://...">
                </div>

                <div class="bl-admin-field">
                    <label>
                        <input type="checkbox" name="nofollow" value="1" <?php checked( $rule['nofollow'], '1' ); ?>>
                        nofollow setzen
                    </label>
                </div>

                <div class="bl-admin-field">
                    <label>
                        <input type="checkbox" name="new_tab" value="1" <?php checked( $rule['new_tab'], '1' ); ?>>
                        In neuem Tab öffnen
                    </label>
                </div>
            </div>

            <div class="bl-admin-card card bl-admin-grid-full">
                <h2>Gültigkeit</h2>

                <div class="bl-admin-field">
                    <label>In diesen Beitragstypen automatisch verlinken</label>
                    <div class="bl-admin-checks">
                        <?php foreach ( $available_post_types as $type => $label ) : ?>
                            <label>
                                <input type="checkbox" name="post_types[]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, (array) $rule['post_types'], true ) ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bl-admin-grid">
                    <div class="bl-admin-field">
                        <label for="bl_il_exclude_post_ids">Beitrags-IDs ausschließen</label>
                        <input type="text" id="bl_il_exclude_post_ids" name="exclude_post_ids" value="<?php echo esc_attr( $rule['exclude_post_ids'] ); ?>" placeholder="z. B. 12, 45, 88">
                    </div>

                    <div class="bl-admin-field">
                        <label>
                            <input type="checkbox" name="case_sensitive" value="1" <?php checked( $rule['case_sensitive'], '1' ); ?>>
                            Groß- und Kleinschreibung beachten
                        </label>
                    </div>
                </div>
            </div>

            <div class="bl-admin-card card bl-admin-grid-full">
                <h2>Notiz</h2>

                <div class="bl-admin-field">
                    <label for="bl_il_note">Interne Notiz</label>
                    <textarea id="bl_il_note" name="note" rows="5"><?php echo esc_textarea( $rule['note'] ); ?></textarea>
                </div>
            </div>
        </div>

        <?php submit_button( 'Regel speichern' ); ?>
    </form>
    <?php
}

function bl_il_get_target_posts() {
    $post_types = array( 'review', 'post', 'page' );

    if ( post_type_exists( 'vendor' ) ) {
        $post_types[] = 'vendor';
    }

    if ( post_type_exists( 'book' ) ) {
        $post_types[] = 'book';
    }

    return get_posts( array(
        'post_type'      => $post_types,
        'post_status'    => array( 'publish', 'draft', 'pending' ),
        'posts_per_page' => 300,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );
}

function bl_il_save_rule() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Keine Berechtigung.' );
    }

    if ( empty( $_POST['bl_il_rule_nonce'] ) || ! wp_verify_nonce( $_POST['bl_il_rule_nonce'], 'bl_il_save_rule' ) ) {
        wp_die( 'Ungültige Anfrage.' );
    }

    $rules = bl_il_get_rules();

    $rule_id = isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';

    if ( empty( $rule_id ) ) {
        $rule_id = 'rule_' . strtolower( wp_generate_password( 12, false, false ) );
    }

    $post_types = isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] )
        ? array_values( array_unique( array_filter( array_map( 'sanitize_key', wp_unslash( $_POST['post_types'] ) ) ) ) )
        : array();

    if ( empty( $post_types ) ) {
        $post_types = array( 'review', 'post', 'page' );
    }

    $target_type = isset( $_POST['target_type'] ) ? sanitize_key( wp_unslash( $_POST['target_type'] ) ) : 'post';

    if ( ! in_array( $target_type, array( 'post', 'custom' ), true ) ) {
        $target_type = 'post';
    }

    $rules[ $rule_id ] = array(
        'id'                => $rule_id,
        'title'             => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
        'active'            => isset( $_POST['active'] ) ? '1' : '0',
        'keywords'          => isset( $_POST['keywords'] ) ? sanitize_textarea_field( wp_unslash( $_POST['keywords'] ) ) : '',
        'target_type'       => $target_type,
        'target_post_id'    => isset( $_POST['target_post_id'] ) ? intval( $_POST['target_post_id'] ) : 0,
        'custom_url'        => isset( $_POST['custom_url'] ) ? esc_url_raw( wp_unslash( $_POST['custom_url'] ) ) : '',
        'priority'          => isset( $_POST['priority'] ) ? intval( $_POST['priority'] ) : 10,
        'max_per_post'      => isset( $_POST['max_per_post'] ) ? max( 1, min( 10, intval( $_POST['max_per_post'] ) ) ) : 1,
        'post_types'        => $post_types,
        'exclude_post_ids'  => isset( $_POST['exclude_post_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['exclude_post_ids'] ) ) : '',
        'nofollow'          => isset( $_POST['nofollow'] ) ? '1' : '0',
        'new_tab'           => isset( $_POST['new_tab'] ) ? '1' : '0',
        'case_sensitive'    => isset( $_POST['case_sensitive'] ) ? '1' : '0',
        'note'              => isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '',
    );

    bl_il_save_rules( $rules );

    wp_safe_redirect( admin_url( 'tools.php?page=bl-internal-linking&tab=rules&saved=1' ) );
    exit;
}
add_action( 'admin_post_bl_il_save_rule', 'bl_il_save_rule' );

function bl_il_delete_rule() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Keine Berechtigung.' );
    }

    if ( empty( $_POST['bl_il_delete_nonce'] ) || ! wp_verify_nonce( $_POST['bl_il_delete_nonce'], 'bl_il_delete_rule' ) ) {
        wp_die( 'Ungültige Anfrage.' );
    }

    $rule_id = isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';

    $rules = bl_il_get_rules();

    if ( isset( $rules[ $rule_id ] ) ) {
        unset( $rules[ $rule_id ] );
        bl_il_save_rules( $rules );
    }

    wp_safe_redirect( admin_url( 'tools.php?page=bl-internal-linking&tab=rules&deleted=1' ) );
    exit;
}
add_action( 'admin_post_bl_il_delete_rule', 'bl_il_delete_rule' );

function bl_il_save_settings() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Keine Berechtigung.' );
    }

    if ( empty( $_POST['bl_il_settings_nonce'] ) || ! wp_verify_nonce( $_POST['bl_il_settings_nonce'], 'bl_il_save_settings' ) ) {
        wp_die( 'Ungültige Anfrage.' );
    }

    $post_types = isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] )
        ? array_values( array_unique( array_filter( array_map( 'sanitize_key', wp_unslash( $_POST['post_types'] ) ) ) ) )
        : array();

    if ( empty( $post_types ) ) {
        $post_types = array( 'review', 'post', 'page' );
    }

    $settings = array(
        'enabled'              => isset( $_POST['enabled'] ) ? '1' : '0',
        'max_links_per_post'   => isset( $_POST['max_links_per_post'] ) ? max( 1, min( 20, intval( $_POST['max_links_per_post'] ) ) ) : 5,
        'max_links_per_target' => isset( $_POST['max_links_per_target'] ) ? max( 1, min( 10, intval( $_POST['max_links_per_target'] ) ) ) : 1,
        'open_new_tab'         => isset( $_POST['open_new_tab'] ) ? '1' : '0',
        'track_clicks'         => isset( $_POST['track_clicks'] ) ? '1' : '0',
        'post_types'           => $post_types,
    );

    update_option( BL_INTERNAL_LINKING_SETTINGS_KEY, $settings, false );

    wp_safe_redirect( admin_url( 'tools.php?page=bl-internal-linking&tab=settings&saved=1' ) );
    exit;
}
add_action( 'admin_post_bl_il_save_settings', 'bl_il_save_settings' );

function bl_il_render_settings_page() {
    $settings = bl_il_get_settings();
    $available_post_types = bl_il_available_post_types();
    ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="bl_il_save_settings">
        <?php wp_nonce_field( 'bl_il_save_settings', 'bl_il_settings_nonce' ); ?>

        <div class="bl-admin-card card">
            <h2>Einstellungen</h2>

            <div class="bl-admin-field">
                <label>
                    <input type="checkbox" name="enabled" value="1" <?php checked( $settings['enabled'], '1' ); ?>>
                    Automatische interne Verlinkung aktivieren
                </label>
            </div>

            <div class="bl-admin-grid">
                <div class="bl-admin-field">
                    <label for="max_links_per_post">Maximale automatische Links pro Beitrag</label>
                    <input type="number" id="max_links_per_post" name="max_links_per_post" value="<?php echo esc_attr( intval( $settings['max_links_per_post'] ) ); ?>" min="1" max="20">
                </div>

                <div class="bl-admin-field">
                    <label for="max_links_per_target">Maximal pro Ziel</label>
                    <input type="number" id="max_links_per_target" name="max_links_per_target" value="<?php echo esc_attr( intval( $settings['max_links_per_target'] ) ); ?>" min="1" max="10">
                </div>
            </div>

            <div class="bl-admin-field">
                <label>Global erlaubte Beitragstypen</label>
                <div class="bl-admin-checks">
                    <?php foreach ( $available_post_types as $type => $label ) : ?>
                        <label>
                            <input type="checkbox" name="post_types[]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, (array) $settings['post_types'], true ) ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bl-admin-field">
                <label>
                    <input type="checkbox" name="open_new_tab" value="1" <?php checked( $settings['open_new_tab'], '1' ); ?>>
                    Automatische Links standardmäßig in neuem Tab öffnen
                </label>
            </div>

            <div class="bl-admin-field">
                <label>
                    <input type="checkbox" name="track_clicks" value="1" <?php checked( $settings['track_clicks'], '1' ); ?>>
                    Klicks auf automatische interne Links tracken
                </label>
            </div>
        </div>

        <?php submit_button( 'Einstellungen speichern' ); ?>
    </form>
    <?php
}

function bl_il_render_suggestions_page() {
    $suggestions = bl_il_generate_suggestions();
    ?>
    <div class="bl-admin-card card">
        <h2>Automatische Vorschläge</h2>

        <p>Diese Vorschläge basieren auf Titeln, Slugs und Produktnamen deiner vorhandenen Inhalte. Du prüfst sie einmal und kannst daraus direkt Regeln erstellen.</p>

        <table class="widefat striped">
            <thead>
            <tr>
                <th>Keyword</th>
                <th>Ziel</th>
                <th>Gefunden in</th>
                <th>Aktion</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( $suggestions ) : ?>
                <?php foreach ( $suggestions as $item ) : ?>
                    <tr>
                        <td><strong><?php echo esc_html( $item['keyword'] ); ?></strong></td>
                        <td>
                            <a href="<?php echo esc_url( get_edit_post_link( $item['target_id'] ) ); ?>">
                                <?php echo esc_html( get_the_title( $item['target_id'] ) ); ?>
                            </a>
                            <div class="bl-admin-small">#<?php echo esc_html( intval( $item['target_id'] ) ); ?> <?php echo esc_html( get_post_type( $item['target_id'] ) ); ?></div>
                        </td>
                        <td>
                            <?php foreach ( array_slice( $item['sources'], 0, 5 ) as $source_id ) : ?>
                                <div>
                                    <a href="<?php echo esc_url( get_edit_post_link( $source_id ) ); ?>">
                                        <?php echo esc_html( get_the_title( $source_id ) ); ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <a class="button button-primary" href="<?php echo esc_url( admin_url( 'tools.php?page=bl-internal-linking&tab=edit&prefill_keyword=' . rawurlencode( $item['keyword'] ) . '&prefill_target_id=' . intval( $item['target_id'] ) . '&prefill_title=' . rawurlencode( $item['keyword'] . ' verlinken' ) ) ); ?>">
                                Regel erstellen
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr><td colspan="4">Keine Vorschläge gefunden.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function bl_il_generate_suggestions() {
    $targets = bl_il_get_target_posts();
    $sources = get_posts( array(
        'post_type'      => array_keys( bl_il_available_post_types() ),
        'post_status'    => 'publish',
        'posts_per_page' => 200,
        'orderby'        => 'modified',
        'order'          => 'DESC',
    ) );

    $existing_keywords = array();

    foreach ( bl_il_get_rules() as $rule ) {
        $keywords = bl_il_keywords_to_array( isset( $rule['keywords'] ) ? $rule['keywords'] : '' );

        foreach ( $keywords as $keyword ) {
            $existing_keywords[ mb_strtolower( $keyword ) ] = true;
        }
    }

    $suggestions = array();

    foreach ( $targets as $target ) {
        $terms = bl_il_candidate_terms_for_post( $target->ID );

        foreach ( $terms as $term ) {
            $term_key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $term ) : strtolower( $term );

            if ( isset( $existing_keywords[ $term_key ] ) ) {
                continue;
            }

            $matched_sources = array();

            foreach ( $sources as $source ) {
                if ( intval( $source->ID ) === intval( $target->ID ) ) {
                    continue;
                }

                $content = wp_strip_all_tags( strip_shortcodes( $source->post_content ) );

                if ( bl_il_text_contains_keyword( $content, $term, false ) ) {
                    $matched_sources[] = $source->ID;
                }

                if ( count( $matched_sources ) >= 5 ) {
                    break;
                }
            }

            if ( ! empty( $matched_sources ) ) {
                $suggestions[] = array(
                    'keyword'   => $term,
                    'target_id' => $target->ID,
                    'sources'   => $matched_sources,
                );
            }

            if ( count( $suggestions ) >= 50 ) {
                break 2;
            }
        }
    }

    return $suggestions;
}

function bl_il_candidate_terms_for_post( $post_id ) {
    $terms = array();

    $title = get_the_title( $post_id );

    if ( $title ) {
        $terms[] = trim( $title );
    }

    $product_name = get_post_meta( $post_id, 'product_name', true );

    if ( $product_name ) {
        $terms[] = trim( $product_name );
    }

    $vendor_website = get_post_meta( $post_id, '_vendor_website', true );

    if ( $vendor_website ) {
        $host = wp_parse_url( $vendor_website, PHP_URL_HOST );

        if ( $host ) {
            $host = preg_replace( '/^www\./', '', strtolower( $host ) );
            $host = preg_replace( '/\.[a-z]{2,}$/', '', $host );
            $terms[] = $host;
        }
    }

    $slug = get_post_field( 'post_name', $post_id );

    if ( $slug ) {
        $slug_term = str_replace( array( '-', '_' ), ' ', $slug );

        if ( str_word_count( $slug_term ) <= 4 ) {
            $terms[] = trim( $slug_term );
        }
    }

    $terms = array_filter( array_unique( array_map( 'trim', $terms ) ) );

    return array_values( array_filter( $terms, function( $term ) {
        return function_exists( 'mb_strlen' ) ? mb_strlen( $term ) >= 4 : strlen( $term ) >= 4;
    } ) );
}

function bl_il_text_contains_keyword( $text, $keyword, $case_sensitive ) {
    if ( $keyword === '' || $text === '' ) {
        return false;
    }

    $pattern = '/(?<![\pL\pN])' . preg_quote( $keyword, '/' ) . '(?![\pL\pN])/u';

    if ( ! $case_sensitive ) {
        $pattern .= 'i';
    }

    return preg_match( $pattern, $text ) === 1;
}

function bl_il_render_analytics_page() {
    global $wpdb;

    $table = $wpdb->prefix . 'bl_internal_link_clicks';

    $period = isset( $_GET['period'] ) ? sanitize_text_field( wp_unslash( $_GET['period'] ) ) : '30';

    if ( ! in_array( $period, array( '7', '30', '90', '180', 'all' ), true ) ) {
        $period = '30';
    }

    $where = '';

    if ( $period !== 'all' ) {
        $where = $wpdb->prepare(
            'WHERE clicked_at >= DATE_SUB(%s, INTERVAL %d DAY) AND is_bot = 0',
            current_time( 'mysql' ),
            intval( $period )
        );
    } else {
        $where = 'WHERE is_bot = 0';
    }

    $total_clicks = intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where}" ) );
    $unique_sessions = intval( $wpdb->get_var( "SELECT COUNT(DISTINCT session_id) FROM {$table} {$where}" ) );
    $top_rules = $wpdb->get_results(
        "SELECT rule_id, keyword, COUNT(*) AS clicks
         FROM {$table}
         {$where}
         GROUP BY rule_id, keyword
         ORDER BY clicks DESC
         LIMIT 20"
    );

    $top_sources = $wpdb->get_results(
        "SELECT source_id, source_type, COUNT(*) AS clicks
         FROM {$table}
         {$where}
         GROUP BY source_id, source_type
         ORDER BY clicks DESC
         LIMIT 20"
    );

    $top_targets = $wpdb->get_results(
        "SELECT target_id, target_type, COUNT(*) AS clicks
         FROM {$table}
         {$where}
         GROUP BY target_id, target_type
         ORDER BY clicks DESC
         LIMIT 20"
    );

    $recent = $wpdb->get_results(
        "SELECT rule_id, source_id, source_type, target_id, target_type, keyword, session_id, clicked_at, device_type
         FROM {$table}
         {$where}
         ORDER BY clicked_at DESC
         LIMIT 30"
    );
    ?>
    <form method="get" class="bl-admin-filter">
        <input type="hidden" name="page" value="bl-internal-linking">
        <input type="hidden" name="tab" value="analytics">

        <label for="period"><strong>Zeitraum:</strong></label>
        <select id="period" name="period">
            <option value="7" <?php selected( $period, '7' ); ?>>Letzte 7 Tage</option>
            <option value="30" <?php selected( $period, '30' ); ?>>Letzte 30 Tage</option>
            <option value="90" <?php selected( $period, '90' ); ?>>Letzte 90 Tage</option>
            <option value="180" <?php selected( $period, '180' ); ?>>Letzte 180 Tage</option>
            <option value="all" <?php selected( $period, 'all' ); ?>>Gesamt</option>
        </select>

        <button type="submit" class="button button-primary">Anzeigen</button>
    </form>

    <div class="bl-admin-kpis bl-admin-kpis-3">
        <div class="bl-admin-kpi card"><strong>Klicks</strong><span><?php echo esc_html( number_format_i18n( $total_clicks ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Unique Sessions</strong><span><?php echo esc_html( number_format_i18n( $unique_sessions ) ); ?></span></div>
    </div>

    <div class="bl-admin-grid">
        <div class="bl-admin-card card">
            <h2>Top Regeln</h2>
            <table class="widefat striped">
                <thead><tr><th>Regel</th><th>Keyword</th><th>Klicks</th></tr></thead>
                <tbody>
                <?php if ( $top_rules ) : ?>
                    <?php foreach ( $top_rules as $row ) : ?>
                        <tr>
                            <td><?php echo esc_html( bl_il_rule_title_by_id( $row->rule_id ) ); ?></td>
                            <td><?php echo esc_html( $row->keyword ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $row->clicks ) ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="3">Noch keine Klicks vorhanden.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="bl-admin-card card">
            <h2>Top Ziele</h2>
            <table class="widefat striped">
                <thead><tr><th>Ziel</th><th>Klicks</th></tr></thead>
                <tbody>
                <?php if ( $top_targets ) : ?>
                    <?php foreach ( $top_targets as $row ) : ?>
                        <tr>
                            <td><?php echo esc_html( bl_il_post_label( $row->target_id, $row->target_type ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( intval( $row->clicks ) ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="2">Noch keine Klicks vorhanden.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bl-admin-card card">
        <h2>Top Quellen</h2>
        <table class="widefat striped">
            <thead><tr><th>Quelle</th><th>Klicks</th><th>Bearbeiten</th></tr></thead>
            <tbody>
            <?php if ( $top_sources ) : ?>
                <?php foreach ( $top_sources as $row ) : ?>
                    <tr>
                        <td><?php echo esc_html( bl_il_post_label( $row->source_id, $row->source_type ) ); ?></td>
                        <td><?php echo esc_html( number_format_i18n( intval( $row->clicks ) ) ); ?></td>
                        <td>
                            <?php if ( get_edit_post_link( intval( $row->source_id ) ) ) : ?>
                                <a href="<?php echo esc_url( get_edit_post_link( intval( $row->source_id ) ) ); ?>">Öffnen</a>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr><td colspan="3">Noch keine Klicks vorhanden.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bl-admin-card card">
        <h2>Letzte Klicks</h2>
        <table class="widefat striped">
            <thead>
            <tr>
                <th>Zeitpunkt</th>
                <th>Keyword</th>
                <th>Quelle</th>
                <th>Ziel</th>
                <th>Session</th>
                <th>Gerät</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( $recent ) : ?>
                <?php foreach ( $recent as $row ) : ?>
                    <tr>
                        <td><?php echo esc_html( mysql2date( 'd.m.Y H:i', $row->clicked_at ) ); ?></td>
                        <td><?php echo esc_html( $row->keyword ); ?></td>
                        <td><?php echo esc_html( bl_il_post_label( $row->source_id, $row->source_type ) ); ?></td>
                        <td><?php echo esc_html( bl_il_post_label( $row->target_id, $row->target_type ) ); ?></td>
                        <td><span class="bl-il-copy"><?php echo esc_html( $row->session_id ? substr( $row->session_id, 0, 10 ) : '—' ); ?></span></td>
                        <td><?php echo esc_html( $row->device_type ?: '—' ); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr><td colspan="6">Noch keine Klicks vorhanden.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function bl_il_rule_title_by_id( $rule_id ) {
    $rules = bl_il_get_rules();

    if ( isset( $rules[ $rule_id ]['title'] ) ) {
        return $rules[ $rule_id ]['title'];
    }

    return $rule_id;
}

function bl_il_post_label( $post_id, $post_type = '' ) {
    $post_id = intval( $post_id );

    if ( $post_id > 0 ) {
        $title = get_the_title( $post_id );

        if ( $title ) {
            return $title . ' (' . get_post_type( $post_id ) . ')';
        }
    }

    return $post_type ? $post_type : 'Unbekannt';
}

function bl_il_rule_target_label( $rule ) {
    if ( $rule['target_type'] === 'custom' ) {
        return '<span class="bl-il-copy">' . esc_html( $rule['custom_url'] ) . '</span>';
    }

    $target_id = intval( $rule['target_post_id'] );

    if ( $target_id > 0 && get_post( $target_id ) ) {
        return '<a href="' . esc_url( get_edit_post_link( $target_id ) ) . '">' . esc_html( get_the_title( $target_id ) ) . '</a>';
    }

    return '<span class="bl-admin-muted">Kein Ziel</span>';
}

function bl_il_short_text( $text, $limit = 80 ) {
    $text = trim( preg_replace( '/\s+/', ' ', (string) $text ) );

    if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $limit ) {
        return mb_substr( $text, 0, $limit ) . '...';
    }

    if ( strlen( $text ) > $limit ) {
        return substr( $text, 0, $limit ) . '...';
    }

    return $text;
}

function bl_il_keywords_to_array( $keywords ) {
    $lines = preg_split( '/\r\n|\r|\n/', (string) $keywords );
    $lines = array_filter( array_map( 'trim', $lines ) );

    usort( $lines, function( $a, $b ) {
        return strlen( $b ) <=> strlen( $a );
    } );

    return array_values( array_unique( $lines ) );
}

function bl_il_csv_to_ids( $value ) {
    if ( empty( $value ) ) {
        return array();
    }

    return array_values( array_unique( array_filter( array_map( 'intval', explode( ',', $value ) ) ) ) );
}

function bl_il_target_url( $rule ) {
    if ( $rule['target_type'] === 'custom' ) {
        return esc_url_raw( $rule['custom_url'] );
    }

    $target_id = intval( $rule['target_post_id'] );

    if ( $target_id <= 0 ) {
        return '';
    }

    return get_permalink( $target_id );
}

function bl_il_filter_content( $content ) {
    if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    global $post;

    if ( ! $post instanceof WP_Post ) {
        return $content;
    }

    $settings = bl_il_get_settings();

    if ( $settings['enabled'] !== '1' ) {
        return $content;
    }

    $post_type = get_post_type( $post );

    if ( ! in_array( $post_type, (array) $settings['post_types'], true ) ) {
        return $content;
    }

    $rules = bl_il_get_rules();

    if ( empty( $rules ) ) {
        return $content;
    }

    libxml_use_internal_errors( true );

    $document = new DOMDocument( '1.0', get_bloginfo( 'charset' ) );
    $html = '<div id="bl-il-root">' . $content . '</div>';

    $document->loadHTML( '<?xml encoding="' . esc_attr( get_bloginfo( 'charset' ) ) . '">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );

    $root = $document->getElementById( 'bl-il-root' );

    if ( ! $root ) {
        return $content;
    }

    $state = array(
        'total_links'       => 0,
        'target_counts'     => array(),
        'linked_rule_count' => array(),
        'source_id'         => intval( $post->ID ),
        'settings'          => $settings,
    );

    foreach ( $rules as $rule_id => $rule ) {
        $rule = wp_parse_args( $rule, bl_il_empty_rule() );
        $rule['id'] = $rule_id;

        if ( ! bl_il_rule_can_apply( $rule, $post, $settings ) ) {
            continue;
        }

        $keywords = bl_il_keywords_to_array( $rule['keywords'] );

        if ( empty( $keywords ) ) {
            continue;
        }

        $target_url = bl_il_target_url( $rule );

        if ( empty( $target_url ) ) {
            continue;
        }

        foreach ( $keywords as $keyword ) {
            if ( $state['total_links'] >= intval( $settings['max_links_per_post'] ) ) {
                break 2;
            }

            $target_key = $rule['target_type'] === 'post'
                ? 'post_' . intval( $rule['target_post_id'] )
                : 'url_' . md5( $target_url );

            if ( isset( $state['target_counts'][ $target_key ] ) && $state['target_counts'][ $target_key ] >= intval( $settings['max_links_per_target'] ) ) {
                continue;
            }

            if ( isset( $state['linked_rule_count'][ $rule_id ] ) && $state['linked_rule_count'][ $rule_id ] >= intval( $rule['max_per_post'] ) ) {
                continue;
            }

            $changed = bl_il_link_keyword_in_node( $document, $root, $keyword, $rule, $target_url, $state );

            if ( $changed ) {
                $state['total_links']++;
                $state['target_counts'][ $target_key ] = isset( $state['target_counts'][ $target_key ] ) ? $state['target_counts'][ $target_key ] + 1 : 1;
                $state['linked_rule_count'][ $rule_id ] = isset( $state['linked_rule_count'][ $rule_id ] ) ? $state['linked_rule_count'][ $rule_id ] + 1 : 1;
            }
        }
    }

    $new_content = '';

    foreach ( $root->childNodes as $child ) {
        $new_content .= $document->saveHTML( $child );
    }

    libxml_clear_errors();

    return $new_content ?: $content;
}
add_filter( 'the_content', 'bl_il_filter_content', 20 );

function bl_il_rule_can_apply( $rule, $post, $settings ) {
    if ( $rule['active'] !== '1' ) {
        return false;
    }

    $post_type = get_post_type( $post );

    if ( ! in_array( $post_type, (array) $rule['post_types'], true ) ) {
        return false;
    }

    $exclude_ids = bl_il_csv_to_ids( $rule['exclude_post_ids'] );

    if ( in_array( intval( $post->ID ), $exclude_ids, true ) ) {
        return false;
    }

    if ( $rule['target_type'] === 'post' && intval( $rule['target_post_id'] ) === intval( $post->ID ) ) {
        return false;
    }

    return true;
}

function bl_il_link_keyword_in_node( $document, $root, $keyword, $rule, $target_url, $state ) {
    $xpath = new DOMXPath( $document );
    $text_nodes = $xpath->query( './/text()[normalize-space(.) != ""]', $root );

    if ( ! $text_nodes ) {
        return false;
    }

    foreach ( $text_nodes as $text_node ) {
        if ( ! bl_il_node_is_allowed( $text_node ) ) {
            continue;
        }

        $text = $text_node->nodeValue;

        if ( ! bl_il_text_contains_keyword( $text, $keyword, $rule['case_sensitive'] === '1' ) ) {
            continue;
        }

        $pattern = '/(?<![\pL\pN])(' . preg_quote( $keyword, '/' ) . ')(?![\pL\pN])/u';

        if ( $rule['case_sensitive'] !== '1' ) {
            $pattern .= 'i';
        }

        $parts = preg_split( $pattern, $text, 2, PREG_SPLIT_DELIM_CAPTURE );

        if ( ! is_array( $parts ) || count( $parts ) < 3 ) {
            continue;
        }

        $before = $parts[0];
        $match = $parts[1];
        $after = $parts[2];

        $fragment = $document->createDocumentFragment();

        if ( $before !== '' ) {
            $fragment->appendChild( $document->createTextNode( $before ) );
        }

        $link = $document->createElement( 'a', $match );
        $link->setAttribute( 'href', esc_url( $target_url ) );
        $link->setAttribute( 'class', 'bl-internal-link' );
        $link->setAttribute( 'data-rule-id', $rule['id'] );
        $link->setAttribute( 'data-keyword', $match );
        $link->setAttribute( 'data-source-id', intval( $state['source_id'] ) );

        if ( $rule['target_type'] === 'post' ) {
            $link->setAttribute( 'data-target-id', intval( $rule['target_post_id'] ) );
            $link->setAttribute( 'data-target-type', get_post_type( intval( $rule['target_post_id'] ) ) );
        } else {
            $link->setAttribute( 'data-target-id', 0 );
            $link->setAttribute( 'data-target-type', 'custom' );
        }

        $rel = array();

        if ( $rule['nofollow'] === '1' ) {
            $rel[] = 'nofollow';
        }

        $open_new_tab = $rule['new_tab'] === '1' || $state['settings']['open_new_tab'] === '1';

        if ( $open_new_tab ) {
            $link->setAttribute( 'target', '_blank' );
            $rel[] = 'noopener';
        }

        if ( ! empty( $rel ) ) {
            $link->setAttribute( 'rel', implode( ' ', array_unique( $rel ) ) );
        }

        $fragment->appendChild( $link );

        if ( $after !== '' ) {
            $fragment->appendChild( $document->createTextNode( $after ) );
        }

        $text_node->parentNode->replaceChild( $fragment, $text_node );

        return true;
    }

    return false;
}

function bl_il_node_is_allowed( $node ) {
    $blocked = array( 'a', 'script', 'style', 'textarea', 'button', 'select', 'option', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'code', 'pre' );

    while ( $node && $node->parentNode ) {
        $node = $node->parentNode;

        if ( ! isset( $node->nodeName ) ) {
            continue;
        }

        if ( in_array( strtolower( $node->nodeName ), $blocked, true ) ) {
            return false;
        }
    }

    return true;
}

function bl_il_frontend_tracking_script() {
    if ( is_admin() || ! is_singular() ) {
        return;
    }

    $settings = bl_il_get_settings();

    if ( $settings['track_clicks'] !== '1' ) {
        return;
    }

    $session_id = bl_il_get_session_id();
    $nonce = wp_create_nonce( 'bl_il_track_click' );
    ?>
    <script>
        (function() {
            document.addEventListener('click', function(event) {
                var link = event.target.closest ? event.target.closest('a.bl-internal-link') : null;

                if (!link) {
                    return;
                }

                var formData = new FormData();
                formData.append('action', 'bl_il_track_click');
                formData.append('nonce', <?php echo wp_json_encode( $nonce ); ?>);
                formData.append('session_id', <?php echo wp_json_encode( $session_id ); ?>);
                formData.append('rule_id', link.getAttribute('data-rule-id') || '');
                formData.append('keyword', link.getAttribute('data-keyword') || '');
                formData.append('source_id', link.getAttribute('data-source-id') || '');
                formData.append('target_id', link.getAttribute('data-target-id') || '');
                formData.append('target_type', link.getAttribute('data-target-type') || '');
                formData.append('referrer', document.referrer || '');

                if (navigator.sendBeacon) {
                    navigator.sendBeacon(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, formData);
                    return;
                }

                fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                }).catch(function() {});
            }, true);
        })();
    </script>
    <?php
}
add_action( 'wp_footer', 'bl_il_frontend_tracking_script', 96 );

function bl_il_track_click_ajax() {
    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'bl_il_track_click' ) ) {
        wp_send_json_error( array( 'message' => 'invalid_nonce' ), 403 );
    }

    global $wpdb;

    $table = $wpdb->prefix . 'bl_internal_link_clicks';

    $session_id = isset( $_POST['session_id'] ) ? sanitize_text_field( wp_unslash( $_POST['session_id'] ) ) : bl_il_get_session_id();

    if ( ! preg_match( '/^[a-f0-9]{64}$/', $session_id ) ) {
        $session_id = bl_il_get_session_id();
    }

    $source_id = isset( $_POST['source_id'] ) ? intval( $_POST['source_id'] ) : 0;
    $target_id = isset( $_POST['target_id'] ) ? intval( $_POST['target_id'] ) : 0;
    $user_agent = bl_il_get_user_agent();

    $wpdb->insert(
        $table,
        array(
            'rule_id'     => isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '',
            'source_id'   => $source_id,
            'source_type' => $source_id ? get_post_type( $source_id ) : '',
            'target_id'   => $target_id,
            'target_type' => isset( $_POST['target_type'] ) ? sanitize_key( wp_unslash( $_POST['target_type'] ) ) : '',
            'keyword'     => isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '',
            'session_id'  => $session_id,
            'clicked_at'  => current_time( 'mysql' ),
            'referrer'    => isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '',
            'device_type' => bl_il_get_device_type( $user_agent ),
            'user_agent'  => $user_agent,
            'ip_hash'     => bl_il_get_ip_hash(),
            'is_bot'      => bl_il_is_bot( $user_agent ) ? 1 : 0,
        ),
        array( '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
    );

    wp_send_json_success( array( 'tracked' => true ) );
}
add_action( 'wp_ajax_bl_il_track_click', 'bl_il_track_click_ajax' );
add_action( 'wp_ajax_nopriv_bl_il_track_click', 'bl_il_track_click_ajax' );

function bl_il_get_session_id() {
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

function bl_il_get_user_agent() {
    if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
        return '';
    }

    $user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

    return function_exists( 'mb_substr' )
        ? mb_substr( $user_agent, 0, 255 )
        : substr( $user_agent, 0, 255 );
}

function bl_il_is_bot( $user_agent = '' ) {
    if ( empty( $user_agent ) ) {
        $user_agent = bl_il_get_user_agent();
    }

    $ua = strtolower( $user_agent );

    foreach ( array( 'bot', 'crawl', 'spider', 'slurp', 'ahrefs', 'semrush', 'mj12', 'screaming', 'facebookexternalhit', 'google-inspectiontool', 'bingpreview', 'preview', 'uptime', 'monitor' ) as $bot ) {
        if ( strpos( $ua, $bot ) !== false ) {
            return true;
        }
    }

    return false;
}

function bl_il_get_device_type( $user_agent = '' ) {
    if ( empty( $user_agent ) ) {
        $user_agent = bl_il_get_user_agent();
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

function bl_il_get_ip_hash() {
    if ( empty( $_SERVER['REMOTE_ADDR'] ) ) {
        return '';
    }

    $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );

    return $ip ? hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ) : '';
}