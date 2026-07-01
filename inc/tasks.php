<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function bl_tasks_register_menu() {
    add_management_page(
        'Performance Tasks',
        'Performance Tasks',
        'manage_options',
        'bl-business-tasks',
        'bl_tasks_render_page'
    );
}
add_action( 'admin_menu', 'bl_tasks_register_menu' );


function bl_tasks_table_exists( $table_name ) {
    global $wpdb;

    return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;
}

function bl_tasks_first_existing_table( $tables ) {
    foreach ( $tables as $table ) {
        if ( bl_tasks_table_exists( $table ) ) {
            return $table;
        }
    }

    return '';
}

function bl_tasks_get_tables() {
    global $wpdb;

    return array(
        'clicks'      => bl_tasks_first_existing_table( array(
            $wpdb->prefix . 'bq_link_clicks',
            $wpdb->prefix . 'bl_link_clicks',
        ) ),
        'views'       => bl_tasks_first_existing_table( array(
            $wpdb->prefix . 'bq_review_views',
            $wpdb->prefix . 'bl_review_views',
        ) ),
        'events'      => bl_tasks_first_existing_table( array(
            $wpdb->prefix . 'bq_funnel_events',
            $wpdb->prefix . 'bl_funnel_events',
        ) ),
        'conversions' => bl_tasks_first_existing_table( array(
            $wpdb->prefix . 'bq_affiliate_conversions',
            $wpdb->prefix . 'bl_affiliate_conversions',
        ) ),
        'bounces'     => bl_tasks_first_existing_table( array(
            $wpdb->prefix . 'bq_bounce_events',
            $wpdb->prefix . 'bl_bounce_events',
        ) ),
    );
}

function bl_tasks_get_period() {
    $allowed = array( '1', '7', '14', '30', '90' );

    $period = isset( $_GET['period'] )
        ? sanitize_text_field( wp_unslash( $_GET['period'] ) )
        : '7';

    return in_array( $period, $allowed, true ) ? $period : '7';
}

function bl_tasks_get_stale_days() {
    $days = isset( $_GET['stale_days'] )
        ? intval( $_GET['stale_days'] )
        : 90;

    return max( 14, min( 365, $days ) );
}

function bl_tasks_period_sql( $column, $period ) {
    global $wpdb;

    return $wpdb->prepare(
        "{$column} >= DATE_SUB(%s, INTERVAL %d DAY)",
        current_time( 'mysql' ),
        max( 1, intval( $period ) )
    );
}

function bl_tasks_percent( $part, $total ) {
    $part = floatval( $part );
    $total = floatval( $total );

    if ( $total <= 0 ) {
        return 0;
    }

    return ( $part / $total ) * 100;
}

function bl_tasks_format_percent( $value ) {
    return number_format_i18n( round( floatval( $value ), 1 ), 1 ) . ' %';
}

function bl_tasks_review_title( $post_id ) {
    $title = get_the_title( $post_id );

    return $title ? $title : 'Unbekannter Beitrag #' . intval( $post_id );
}

function bl_tasks_priority_badge( $priority ) {
    $priority = sanitize_key( $priority );

    if ( $priority === 'high' ) {
        return '<span class="bl-tasks-badge bl-tasks-high">Hoch</span>';
    }

    if ( $priority === 'medium' ) {
        return '<span class="bl-tasks-badge bl-tasks-medium">Mittel</span>';
    }

    return '<span class="bl-tasks-badge bl-tasks-low">Niedrig</span>';
}

function bl_tasks_get_review_metrics( $period ) {
    global $wpdb;

    $tables = bl_tasks_get_tables();
    $metrics = array();

    if ( $tables['views'] ) {
        $where = bl_tasks_period_sql( 'viewed_at', $period );

        $rows = $wpdb->get_results(
            "SELECT review_id AS source_id,
                COUNT(*) AS views,
                COUNT(DISTINCT session_id) AS unique_views,
                AVG(CASE WHEN is_bot = 0 THEN 0 ELSE 1 END) AS bot_ratio
             FROM {$tables['views']}
             WHERE {$where} AND is_bot = 0
             GROUP BY review_id"
        );

        foreach ( $rows as $row ) {
            $id = intval( $row->source_id );

            if ( $id <= 0 ) {
                continue;
            }

            $metrics[ $id ] = bl_tasks_default_metric_row( $id );
            $metrics[ $id ]['views'] = intval( $row->views );
            $metrics[ $id ]['unique_views'] = intval( $row->unique_views );
        }
    }

    if ( $tables['events'] ) {
        $where = bl_tasks_period_sql( 'created_at', $period );

        $rows = $wpdb->get_results(
            "SELECT object_id AS source_id,
                COUNT(CASE WHEN event_name = 'page_view' THEN 1 END) AS views,
                COUNT(DISTINCT CASE WHEN event_name = 'page_view' THEN session_id END) AS unique_views,
                COUNT(DISTINCT CASE WHEN event_name IN ('engaged_30','engaged_60','engaged_120','scroll_50','scroll_75','scroll_90') THEN session_id END) AS engaged_sessions,
                COUNT(CASE WHEN event_name = 'cta_impression' THEN 1 END) AS cta_impressions,
                COUNT(CASE WHEN event_name = 'cta_click_intent' THEN 1 END) AS cta_click_intents,
                AVG(scroll_depth) AS avg_scroll,
                AVG(CASE WHEN event_name = 'page_exit' THEN time_on_page END) AS avg_time_on_page
             FROM {$tables['events']}
             WHERE {$where} AND is_bot = 0 AND object_type = 'review'
             GROUP BY object_id"
        );

        foreach ( $rows as $row ) {
            $id = intval( $row->source_id );

            if ( $id <= 0 ) {
                continue;
            }

            if ( ! isset( $metrics[ $id ] ) ) {
                $metrics[ $id ] = bl_tasks_default_metric_row( $id );
            }

            $metrics[ $id ]['views'] = max( $metrics[ $id ]['views'], intval( $row->views ) );
            $metrics[ $id ]['unique_views'] = max( $metrics[ $id ]['unique_views'], intval( $row->unique_views ) );
            $metrics[ $id ]['engaged_sessions'] = intval( $row->engaged_sessions );
            $metrics[ $id ]['cta_impressions'] = intval( $row->cta_impressions );
            $metrics[ $id ]['cta_click_intents'] = intval( $row->cta_click_intents );
            $metrics[ $id ]['avg_scroll'] = intval( $row->avg_scroll );
            $metrics[ $id ]['avg_time_on_page'] = intval( $row->avg_time_on_page );
        }
    }

    if ( $tables['clicks'] ) {
        $where = bl_tasks_period_sql( 'clicked_at', $period );

        $rows = $wpdb->get_results(
            "SELECT source_id,
                COUNT(*) AS clicks,
                COUNT(DISTINCT session_id) AS unique_clickers,
                SUM(CASE WHEN link_type = 'sales_page' THEN 1 ELSE 0 END) AS sales_page_clicks,
                SUM(CASE WHEN link_type = 'checkout' THEN 1 ELSE 0 END) AS checkout_clicks,
                AVG(time_on_page) AS avg_time_to_click,
                AVG(scroll_depth) AS avg_scroll_to_click
             FROM {$tables['clicks']}
             WHERE {$where} AND is_bot = 0 AND source_type IN ('review','post','page','vendor','blog')
             GROUP BY source_id"
        );

        foreach ( $rows as $row ) {
            $id = intval( $row->source_id );

            if ( $id <= 0 ) {
                continue;
            }

            if ( ! isset( $metrics[ $id ] ) ) {
                $metrics[ $id ] = bl_tasks_default_metric_row( $id );
            }

            $metrics[ $id ]['clicks'] = intval( $row->clicks );
            $metrics[ $id ]['unique_clickers'] = intval( $row->unique_clickers );
            $metrics[ $id ]['sales_page_clicks'] = intval( $row->sales_page_clicks );
            $metrics[ $id ]['checkout_clicks'] = intval( $row->checkout_clicks );
            $metrics[ $id ]['avg_time_to_click'] = intval( $row->avg_time_to_click );
            $metrics[ $id ]['avg_scroll_to_click'] = intval( $row->avg_scroll_to_click );
        }
    }

    if ( $tables['conversions'] ) {
        $where = bl_tasks_period_sql( 'converted_at', $period );

        $rows = $wpdb->get_results(
            "SELECT source_id,
                COUNT(*) AS conversions,
                SUM(conversion_value) AS revenue
             FROM {$tables['conversions']}
             WHERE {$where} AND status IN ('approved','paid','confirmed')
             GROUP BY source_id"
        );

        foreach ( $rows as $row ) {
            $id = intval( $row->source_id );

            if ( $id <= 0 ) {
                continue;
            }

            if ( ! isset( $metrics[ $id ] ) ) {
                $metrics[ $id ] = bl_tasks_default_metric_row( $id );
            }

            $metrics[ $id ]['conversions'] = intval( $row->conversions );
            $metrics[ $id ]['revenue'] = floatval( $row->revenue );
        }
    }

    if ( $tables['bounces'] ) {
        $where = bl_tasks_period_sql( 'created_at', $period );

        $rows = $wpdb->get_results(
            "SELECT source_id,
                COUNT(CASE WHEN event_name = 'armed' THEN 1 END) AS bounce_armed,
                COUNT(CASE WHEN event_name = 'redirect' THEN 1 END) AS bounce_redirects
             FROM {$tables['bounces']}
             WHERE {$where} AND is_bot = 0
             GROUP BY source_id"
        );

        foreach ( $rows as $row ) {
            $id = intval( $row->source_id );

            if ( $id <= 0 ) {
                continue;
            }

            if ( ! isset( $metrics[ $id ] ) ) {
                $metrics[ $id ] = bl_tasks_default_metric_row( $id );
            }

            $metrics[ $id ]['bounce_armed'] = intval( $row->bounce_armed );
            $metrics[ $id ]['bounce_redirects'] = intval( $row->bounce_redirects );
        }
    }

    foreach ( $metrics as $id => $row ) {
        if ( get_post_status( $id ) === false ) {
            unset( $metrics[ $id ] );
        }
    }

    return $metrics;
}

function bl_tasks_default_metric_row( $post_id ) {
    return array(
        'post_id'             => intval( $post_id ),
        'views'               => 0,
        'unique_views'        => 0,
        'engaged_sessions'    => 0,
        'cta_impressions'     => 0,
        'cta_click_intents'   => 0,
        'clicks'              => 0,
        'unique_clickers'     => 0,
        'sales_page_clicks'   => 0,
        'checkout_clicks'     => 0,
        'avg_time_to_click'   => 0,
        'avg_scroll_to_click' => 0,
        'avg_time_on_page'    => 0,
        'avg_scroll'          => 0,
        'conversions'         => 0,
        'revenue'             => 0,
        'bounce_armed'        => 0,
        'bounce_redirects'    => 0,
    );
}

function bl_tasks_build_conversion_tasks( $period ) {
    $metrics = bl_tasks_get_review_metrics( $period );
    $tasks = array();

    foreach ( $metrics as $row ) {
        $post_id = intval( $row['post_id'] );
        $views = intval( $row['views'] );
        $unique_views = max( 1, intval( $row['unique_views'] ) );
        $clicks = intval( $row['clicks'] );
        $cta_impressions = intval( $row['cta_impressions'] );
        $conversions = intval( $row['conversions'] );
        $avg_scroll = intval( $row['avg_scroll'] );
        $bounce_redirects = intval( $row['bounce_redirects'] );
        $ctr = bl_tasks_percent( $clicks, $unique_views );
        $cta_visibility = bl_tasks_percent( $cta_impressions, $unique_views );

        if ( $views >= 50 && $clicks <= max( 1, floor( $unique_views * 0.02 ) ) ) {
            $tasks[] = bl_tasks_make_task(
                'high',
                $post_id,
                'Traffic ohne Klicks',
                number_format_i18n( $views ) . ' Views, aber nur ' . number_format_i18n( $clicks ) . ' Affiliate Klicks.',
                'Einleitung stärker machen, Nutzenversprechen früher zeigen und ersten CTA nach der Einleitung einbauen.',
                $row
            );
        }

        if ( $views >= 50 && $cta_impressions > 0 && $cta_visibility < 35 ) {
            $tasks[] = bl_tasks_make_task(
                'high',
                $post_id,
                'CTA wird zu selten gesehen',
                'Nur ' . bl_tasks_format_percent( $cta_visibility ) . ' der Besucher sehen einen CTA.',
                'CTA weiter nach oben setzen. Empfehlungsbox oder Button nach den ersten 2 bis 3 Absätzen einbauen.',
                $row
            );
        }

        if ( $views >= 50 && $avg_scroll > 0 && $avg_scroll < 40 && $clicks < 5 ) {
            $tasks[] = bl_tasks_make_task(
                'medium',
                $post_id,
                'Niedrige Scrolltiefe',
                'Ø Scrolltiefe liegt bei ' . intval( $avg_scroll ) . '%. Nutzer steigen wahrscheinlich früh aus.',
                'Above the Fold verbessern, Einstieg kürzen, klare Kurzempfehlung direkt oben zeigen.',
                $row
            );
        }

        if ( $clicks >= 10 && $conversions === 0 ) {
            $tasks[] = bl_tasks_make_task(
                'medium',
                $post_id,
                'Klicks ohne Sales',
                number_format_i18n( $clicks ) . ' Klicks, aber keine gemessene Conversion.',
                'Pre-Sell Abschnitt, Zielseite, Produktfit und Affiliate Tracking prüfen.',
                $row
            );
        }

        if ( $views < 50 && $clicks >= 5 && $ctr >= 10 ) {
            $tasks[] = bl_tasks_make_task(
                'medium',
                $post_id,
                'Hohe Klickrate, wenig Traffic',
                'CTR liegt bei ' . bl_tasks_format_percent( $ctr ) . ', aber die Seite hat wenig Traffic.',
                'Mehr interne Links auf diese Seite setzen und ähnliche Keywords abdecken.',
                $row
            );
        }

        if ( $bounce_redirects >= 10 && $clicks < 5 ) {
            $tasks[] = bl_tasks_make_task(
                'low',
                $post_id,
                'Viele Bounces',
                number_format_i18n( $bounce_redirects ) . ' Bounce Weiterleitungen, aber wenige Affiliate Klicks.',
                'Prüfen, ob der Artikel das Suchversprechen erfüllt und ob das Bounce Ziel besser passen kann.',
                $row
            );
        }
    }

    usort( $tasks, function( $a, $b ) {
        $weights = array(
            'high'   => 3,
            'medium' => 2,
            'low'    => 1,
        );

        if ( $weights[ $a['priority'] ] !== $weights[ $b['priority'] ] ) {
            return $weights[ $b['priority'] ] <=> $weights[ $a['priority'] ];
        }

        return intval( $b['metrics']['views'] ) <=> intval( $a['metrics']['views'] );
    } );

    return $tasks;
}

function bl_tasks_make_task( $priority, $post_id, $problem, $why, $action, $metrics ) {
    return array(
        'priority' => $priority,
        'post_id'  => intval( $post_id ),
        'problem'  => $problem,
        'why'      => $why,
        'action'   => $action,
        'metrics'  => $metrics,
    );
}

function bl_tasks_get_update_reminders( $stale_days ) {
    $posts = get_posts( array(
        'post_type'      => 'review',
        'post_status'    => array( 'publish', 'draft', 'pending' ),
        'posts_per_page' => -1,
        'orderby'        => 'modified',
        'order'          => 'ASC',
    ) );

    $items = array();
    $now = current_time( 'timestamp' );

    foreach ( $posts as $post ) {
        $issues = array();
        $priority_score = 0;

        $modified = get_post_modified_time( 'U', false, $post );

        if ( $modified && ( $now - $modified ) > ( $stale_days * DAY_IN_SECONDS ) ) {
            $issues[] = 'Seit ' . intval( floor( ( $now - $modified ) / DAY_IN_SECONDS ) ) . ' Tagen nicht aktualisiert';
            $priority_score += 3;
        }

        if ( ! has_post_thumbnail( $post->ID ) ) {
            $issues[] = 'Kein Beitragsbild';
            $priority_score += 2;
        }

        if ( trim( get_post_meta( $post->ID, 'product_price', true ) ) === '' ) {
            $issues[] = 'Preis fehlt';
            $priority_score += 2;
        }

        if ( ! get_post_meta( $post->ID, '_bq_selected_cloaked_link', true ) && ! get_post_meta( $post->ID, '_bl_selected_cloaked_link', true ) ) {
            $issues[] = 'Affiliate Link fehlt';
            $priority_score += 3;
        }

        $faqs = get_post_meta( $post->ID, 'faqs', true );

        if ( ! is_array( $faqs ) || count( $faqs ) < 3 ) {
            $issues[] = 'Zu wenige FAQs';
            $priority_score += 1;
        }

        $vendor_ids = get_post_meta( $post->ID, '_vendor_id', true );

        if ( empty( $vendor_ids ) ) {
            $issues[] = 'Anbieter fehlt';
            $priority_score += 1;
        }

        $benefit_count = 0;

        for ( $i = 1; $i <= 4; $i++ ) {
            if ( trim( get_post_meta( $post->ID, 'benefit_' . $i, true ) ) !== '' ) {
                $benefit_count++;
            }
        }

        if ( $benefit_count < 3 ) {
            $issues[] = 'Zu wenige Benefits';
            $priority_score += 1;
        }

        if ( ! has_excerpt( $post->ID ) ) {
            $issues[] = 'Auszug fehlt';
            $priority_score += 1;
        }

        if ( str_word_count( wp_strip_all_tags( $post->post_content ) ) < 700 ) {
            $issues[] = 'Artikel wirkt kurz';
            $priority_score += 1;
        }

        $webinar_enabled = get_post_meta( $post->ID, '_webinar_enabled', true );
        $webinar_date = get_post_meta( $post->ID, '_webinar_date', true );

        if ( $webinar_enabled === '1' && $webinar_date ) {
            $webinar_timestamp = strtotime( $webinar_date . ' 23:59:59' );

            if ( $webinar_timestamp && $webinar_timestamp < $now ) {
                $issues[] = 'Webinar Datum ist abgelaufen';
                $priority_score += 3;
            }
        }

        if ( empty( $issues ) ) {
            continue;
        }

        if ( $priority_score >= 6 ) {
            $priority = 'high';
        } elseif ( $priority_score >= 3 ) {
            $priority = 'medium';
        } else {
            $priority = 'low';
        }

        $items[] = array(
            'post_id'        => $post->ID,
            'title'          => get_the_title( $post->ID ),
            'status'         => get_post_status( $post->ID ),
            'modified'       => get_post_modified_time( 'd.m.Y', false, $post ),
            'priority'       => $priority,
            'priority_score' => $priority_score,
            'issues'         => $issues,
        );
    }

    usort( $items, function( $a, $b ) {
        if ( $a['priority_score'] !== $b['priority_score'] ) {
            return $b['priority_score'] <=> $a['priority_score'];
        }

        return strcmp( $a['modified'], $b['modified'] );
    } );

    return $items;
}

function bl_tasks_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $view = isset( $_GET['view'] )
        ? sanitize_key( wp_unslash( $_GET['view'] ) )
        : 'conversion';

    if ( ! in_array( $view, array( 'conversion', 'updates' ), true ) ) {
        $view = 'conversion';
    }

    $base_url = admin_url( 'tools.php?page=bl-business-tasks' );
    ?>
    <div class="wrap bl-admin-wrap">
        <h1>Performance Tasks</h1>

        <div class="bl-admin-tabs">
            <a class="bl-admin-tab <?php echo $view === 'conversion' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'view', 'conversion', $base_url ) ); ?>">Conversion Aufgaben</a>
            <a class="bl-admin-tab <?php echo $view === 'updates' ? 'bl-admin-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'view', 'updates', $base_url ) ); ?>">Update Reminder</a>
        </div>

        <?php
        if ( $view === 'updates' ) {
            bl_tasks_render_update_reminders();
        } else {
            bl_tasks_render_conversion_tasks();
        }
        ?>
    </div>
    <?php
}

function bl_tasks_render_conversion_tasks() {
    $period = bl_tasks_get_period();
    $tasks = bl_tasks_build_conversion_tasks( $period );
    $metrics = bl_tasks_get_review_metrics( $period );

    $total_views = 0;
    $total_clicks = 0;
    $total_conversions = 0;
    $total_revenue = 0;
    $high_tasks = 0;

    foreach ( $metrics as $row ) {
        $total_views += intval( $row['views'] );
        $total_clicks += intval( $row['clicks'] );
        $total_conversions += intval( $row['conversions'] );
        $total_revenue += floatval( $row['revenue'] );
    }

    foreach ( $tasks as $task ) {
        if ( $task['priority'] === 'high' ) {
            $high_tasks++;
        }
    }
    ?>

    <form method="get" class="bl-admin-filter">
        <input type="hidden" name="page" value="bl-business-tasks">
        <input type="hidden" name="view" value="conversion">

        <label for="period"><strong>Zeitraum:</strong></label>
        <select name="period" id="period">
            <option value="1" <?php selected( $period, '1' ); ?>>Heute</option>
            <option value="7" <?php selected( $period, '7' ); ?>>Letzte 7 Tage</option>
            <option value="14" <?php selected( $period, '14' ); ?>>Letzte 14 Tage</option>
            <option value="30" <?php selected( $period, '30' ); ?>>Letzte 30 Tage</option>
            <option value="90" <?php selected( $period, '90' ); ?>>Letzte 90 Tage</option>
        </select>

        <button type="submit" class="button button-primary">Aktualisieren</button>
    </form>

    <div class="bl-admin-kpis">
        <div class="bl-admin-kpi card"><strong>Views</strong><span><?php echo esc_html( number_format_i18n( $total_views ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Affiliate Klicks</strong><span><?php echo esc_html( number_format_i18n( $total_clicks ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Klickrate</strong><span><?php echo esc_html( bl_tasks_format_percent( bl_tasks_percent( $total_clicks, $total_views ) ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Conversions</strong><span><?php echo esc_html( number_format_i18n( $total_conversions ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Umsatz</strong><span><?php echo esc_html( number_format_i18n( $total_revenue, 2 ) . ' €' ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Hohe Priorität</strong><span><?php echo esc_html( number_format_i18n( $high_tasks ) ); ?></span></div>
    </div>

    <div class="bl-admin-card card">
        <h2>Heutige Optimierungsaufgaben</h2>

        <table class="widefat striped">
            <thead>
            <tr>
                <th>Priorität</th>
                <th>Beitrag</th>
                <th>Problem</th>
                <th>Warum</th>
                <th>Konkrete Aktion</th>
                <th>Views</th>
                <th>Klicks</th>
                <th>CTR</th>
                <th>Bearbeiten</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( $tasks ) : ?>
                <?php foreach ( array_slice( $tasks, 0, 50 ) as $task ) : ?>
                    <?php
                    $row = $task['metrics'];
                    $ctr = bl_tasks_percent( $row['clicks'], max( 1, $row['unique_views'] ) );
                    ?>
                    <tr>
                        <td><?php echo wp_kses_post( bl_tasks_priority_badge( $task['priority'] ) ); ?></td>
                        <td>
                            <strong><?php echo esc_html( bl_tasks_review_title( $task['post_id'] ) ); ?></strong>
                            <div class="bl-admin-small">ID: <?php echo esc_html( intval( $task['post_id'] ) ); ?></div>
                        </td>
                        <td><?php echo esc_html( $task['problem'] ); ?></td>
                        <td><?php echo esc_html( $task['why'] ); ?></td>
                        <td class="bl-tasks-action"><?php echo esc_html( $task['action'] ); ?></td>
                        <td><?php echo esc_html( number_format_i18n( intval( $row['views'] ) ) ); ?></td>
                        <td><?php echo esc_html( number_format_i18n( intval( $row['clicks'] ) ) ); ?></td>
                        <td><?php echo esc_html( bl_tasks_format_percent( $ctr ) ); ?></td>
                        <td>
                            <?php if ( get_edit_post_link( $task['post_id'] ) ) : ?>
                                <a class="button" href="<?php echo esc_url( get_edit_post_link( $task['post_id'] ) ); ?>">Öffnen</a>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="9">Aktuell keine klaren Conversion Aufgaben gefunden. Entweder läuft alles solide oder es gibt noch zu wenig Daten.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bl-admin-grid">
        <div class="bl-admin-card card">
            <h2>Wie du die Aufgaben liest</h2>
            <p><strong>Traffic ohne Klicks:</strong> Der Artikel bekommt Aufmerksamkeit, überzeugt aber nicht stark genug.</p>
            <p><strong>CTA wird selten gesehen:</strong> Dein Button oder deine Empfehlung ist zu weit unten oder zu unauffällig.</p>
            <p><strong>Klicks ohne Sales:</strong> Nutzer gehen weiter, aber das Angebot, die Zielseite oder das Tracking muss geprüft werden.</p>
            <p><strong>Hohe Klickrate, wenig Traffic:</strong> Das ist ein Gewinner. Mehr interne Links und ähnliche Artikel bauen.</p>
        </div>

        <div class="bl-admin-card card">
            <h2>Beste Tagesroutine</h2>
            <p>Öffne diese Seite täglich und bearbeite zuerst die Aufgaben mit hoher Priorität.</p>
            <p>Ändere pro Beitrag nur 1 bis 2 Dinge, damit du später erkennst, was geholfen hat.</p>
            <p>Typische schnelle Gewinne: erster CTA höher, bessere Kurzempfehlung, bessere Preisbox, klarere Benefits, kaufnähere FAQs.</p>
        </div>
    </div>
    <?php
}

function bl_tasks_render_update_reminders() {
    $stale_days = bl_tasks_get_stale_days();
    $items = bl_tasks_get_update_reminders( $stale_days );

    $high = 0;
    $medium = 0;
    $low = 0;

    foreach ( $items as $item ) {
        if ( $item['priority'] === 'high' ) {
            $high++;
        } elseif ( $item['priority'] === 'medium' ) {
            $medium++;
        } else {
            $low++;
        }
    }
    ?>

    <form method="get" class="bl-admin-filter">
        <input type="hidden" name="page" value="bl-business-tasks">
        <input type="hidden" name="view" value="updates">

        <label for="stale_days"><strong>Veraltet ab Tagen:</strong></label>
        <input type="number" id="stale_days" name="stale_days" value="<?php echo esc_attr( $stale_days ); ?>" min="14" max="365">

        <button type="submit" class="button button-primary">Aktualisieren</button>
    </form>

    <div class="bl-admin-kpis bl-admin-kpis-5">
        <div class="bl-admin-kpi card"><strong>Offene Hinweise</strong><span><?php echo esc_html( number_format_i18n( count( $items ) ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Hohe Priorität</strong><span><?php echo esc_html( number_format_i18n( $high ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Mittlere Priorität</strong><span><?php echo esc_html( number_format_i18n( $medium ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Niedrige Priorität</strong><span><?php echo esc_html( number_format_i18n( $low ) ); ?></span></div>
        <div class="bl-admin-kpi card"><strong>Veraltet ab</strong><span><?php echo esc_html( intval( $stale_days ) ); ?> Tagen</span></div>
    </div>

    <div class="bl-admin-card card">
        <h2>Update Reminder</h2>

        <table class="widefat striped">
            <thead>
            <tr>
                <th>Priorität</th>
                <th>Bericht</th>
                <th>Status</th>
                <th>Zuletzt geändert</th>
                <th>Was fehlt oder geprüft werden sollte</th>
                <th>Empfohlene Aktion</th>
                <th>Bearbeiten</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( $items ) : ?>
                <?php foreach ( $items as $item ) : ?>
                    <tr>
                        <td><?php echo wp_kses_post( bl_tasks_priority_badge( $item['priority'] ) ); ?></td>
                        <td>
                            <strong><?php echo esc_html( $item['title'] ); ?></strong>
                            <div class="bl-admin-small">ID: <?php echo esc_html( intval( $item['post_id'] ) ); ?></div>
                        </td>
                        <td><?php echo esc_html( $item['status'] ); ?></td>
                        <td><?php echo esc_html( $item['modified'] ); ?></td>
                        <td>
                            <ul>
                                <?php foreach ( $item['issues'] as $issue ) : ?>
                                    <li><?php echo esc_html( $issue ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                        <td class="bl-tasks-action">
                            <?php echo esc_html( bl_tasks_update_action_text( $item['issues'] ) ); ?>
                        </td>
                        <td>
                            <?php if ( get_edit_post_link( $item['post_id'] ) ) : ?>
                                <a class="button" href="<?php echo esc_url( get_edit_post_link( $item['post_id'] ) ); ?>">Öffnen</a>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="7">Alles sieht aktuell sauber aus.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bl-admin-grid">
        <div class="bl-admin-card card">
            <h2>Warum das wichtig ist</h2>
            <p>Veraltete Preise, fehlende Links, alte Webinar Daten oder fehlende FAQs kosten Vertrauen und Klicks.</p>
            <p>Diese Liste zeigt dir nicht nur alte Inhalte, sondern alles, was deine Review Seiten schwächer macht.</p>
        </div>

        <div class="bl-admin-card card">
            <h2>Empfohlene Reihenfolge</h2>
            <p>Erst hohe Priorität bearbeiten, besonders fehlende Affiliate Links, veraltete Webinare und lange nicht aktualisierte Money Pages.</p>
            <p>Danach fehlende Bilder, Benefits, FAQs und Anbieterzuordnungen nachziehen.</p>
        </div>
    </div>
    <?php
}

function bl_tasks_update_action_text( $issues ) {
    $joined = implode( ' ', $issues );

    if ( strpos( $joined, 'Affiliate Link fehlt' ) !== false ) {
        return 'Link auswählen, CTA prüfen und danach veröffentlichte Seite testen.';
    }

    if ( strpos( $joined, 'Webinar Datum ist abgelaufen' ) !== false ) {
        return 'Webinar Datum aktualisieren oder Webinar Modus deaktivieren.';
    }

    if ( strpos( $joined, 'nicht aktualisiert' ) !== false ) {
        return 'Preis, Anbieter, CTA, FAQs und Fazit prüfen und Aktualisierungsdatum erneuern.';
    }

    if ( strpos( $joined, 'Preis fehlt' ) !== false ) {
        return 'Preis oder Hinweis auf kostenloses Angebot ergänzen.';
    }

    if ( strpos( $joined, 'Kein Beitragsbild' ) !== false ) {
        return 'Beitragsbild setzen und eventuell zusätzliche Bilder ergänzen.';
    }

    if ( strpos( $joined, 'Zu wenige FAQs' ) !== false ) {
        return 'Kaufnahe FAQs ergänzen, besonders Preis, Zielgruppe, Seriosität und Eignung.';
    }

    return 'Beitrag öffnen, fehlende Felder ergänzen und kurz auf Aktualität prüfen.';
}