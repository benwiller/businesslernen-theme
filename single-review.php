<?php
get_header();

if ( have_posts() ) :
    while ( have_posts() ) :
        the_post();

        $post_id = get_the_ID();

        $product_name = get_post_meta( $post_id, 'product_name', true );

        if ( empty( $product_name ) ) {
            $product_name = get_the_title();
        }

        $product_price         = get_post_meta( $post_id, 'product_price', true );
        $product_price_decimal = get_post_meta( $post_id, 'product_price_decimal', true );
        $billing_cycle         = get_post_meta( $post_id, 'billing_cycle', true );
        $is_tax_excluded       = get_post_meta( $post_id, 'exkl_mwst', true ) === '1';
        $is_limited_deal       = get_post_meta( $post_id, 'limited_deal', true ) === '1';
        $quality               = (int) get_post_meta( $post_id, 'quality', true );
        $price_performance     = (int) get_post_meta( $post_id, 'price_performance', true );
        $current_relevance     = (int) get_post_meta( $post_id, 'current_relevance', true );
        $selected_link_id      = (int) get_post_meta( $post_id, '_bq_selected_cloaked_link', true );
        $faqs                  = get_post_meta( $post_id, 'faqs', true );

        $billing_cycle_labels = array(
            'one_time' => 'Einmalzahlung',
            'monthly'  => 'Monatlich',
            'yearly'   => 'Jährlich',
            'annual'   => 'Jährlich',
            'weekly'   => 'Wöchentlich',
            'daily'    => 'Täglich',
        );

        $billing_cycle_display = '';

        if ( ! empty( $billing_cycle ) ) {
            $billing_cycle_display = isset( $billing_cycle_labels[ $billing_cycle ] )
                ? $billing_cycle_labels[ $billing_cycle ]
                : $billing_cycle;
        }

        if ( ! is_array( $faqs ) ) {
            $faqs = array();
        }

        $benefits = array();

        for ( $i = 1; $i <= 4; $i++ ) {
            $benefit = get_post_meta( $post_id, 'benefit_' . $i, true );

            if ( ! empty( $benefit ) ) {
                $benefits[] = $benefit;
            }
        }

        $category      = get_the_category( $post_id );
        $category_name = ! empty( $category ) ? $category[0]->name : 'Berichte';

        $author_id          = (int) get_the_author_meta( 'ID' );
        $author_name        = get_the_author_meta( 'display_name', $author_id );
        $author_description = get_the_author_meta( 'description', $author_id );
        $author_avatar      = get_avatar_url(
            $author_id,
            array(
                'size' => 160,
            )
        );
        $author_url     = get_author_posts_url( $author_id );
        $author_website = get_the_author_meta( 'user_url', $author_id );

        if ( empty( $author_name ) ) {
            $author_name = get_the_author();
        }

        if ( empty( $author_description ) ) {
            $author_description = 'Verfasst von ' . $author_name . '. Auf business-lernen.de findest du Erfahrungsberichte, Einschätzungen und Analysen zu Online Business Angeboten.';
        }

        $modified_iso = get_the_modified_date( 'c' );
        $excerpt      = get_the_excerpt();

        if ( empty( $excerpt ) ) {
            $excerpt = wp_trim_words( wp_strip_all_tags( get_the_content() ), 28 );
        }

        $affiliate_url = '';

        if ( $selected_link_id > 0 && get_post_type( $selected_link_id ) === 'cloaked_link' ) {
            $affiliate_url = get_permalink( $selected_link_id );
        }

        $raw_price     = '';
        $price_display = '';
        $tax_display   = $is_tax_excluded ? 'exkl. MwSt' : 'inkl. MwSt';

        if ( $product_price_decimal !== '' ) {
            $raw_price = (float) str_replace( ',', '.', $product_price_decimal );
        } elseif ( $product_price !== '' ) {
            $raw_price = (float) str_replace( ',', '.', $product_price );
        }

        if ( $raw_price !== '' && $raw_price > 0 ) {
            $is_full_amount = floor( $raw_price ) == $raw_price;

            $price_display = $is_full_amount
                ? number_format( $raw_price, 0, ',', '.' ) . ',-€'
                : number_format( $raw_price, 2, ',', '.' ) . ' €';
        }

        $rating_items = array(
            array(
                'label' => 'Qualität',
                'value' => $quality,
            ),
            array(
                'label' => 'Preis Leistung',
                'value' => $price_performance,
            ),
            array(
                'label' => 'Aktualität',
                'value' => $current_relevance,
            ),
        );

        $valid_rating_values = array_filter(
            wp_list_pluck( $rating_items, 'value' ),
            function ( $value ) {
                return $value > 0;
            }
        );

        $average_rating = ! empty( $valid_rating_values )
            ? round( array_sum( $valid_rating_values ) / count( $valid_rating_values ) )
            : 0;

        $post_content           = apply_filters( 'the_content', get_the_content() );
        $table_of_content_items = array();
        $used_heading_ids       = array();
        $heading_pattern        = '/<h([2-6])([^>]*)>(.*?)<\/h\1>/is';

        $post_content = preg_replace_callback(
            $heading_pattern,
            function ( $heading_matches ) use ( &$table_of_content_items, &$used_heading_ids ) {
                $heading_level      = $heading_matches[1];
                $heading_attributes = $heading_matches[2];
                $heading_html       = $heading_matches[3];
                $heading_title      = trim( wp_strip_all_tags( $heading_html ) );

                if ( $heading_title === '' ) {
                    return $heading_matches[0];
                }

                if ( preg_match( '/\sid=["\']([^"\']+)["\']/i', $heading_attributes, $existing_id_match ) ) {
                    $heading_id = sanitize_title_with_dashes( $existing_id_match[1] );
                } else {
                    $heading_id = sanitize_title_with_dashes( $heading_title );
                }

                $base_heading_id  = $heading_id;
                $heading_id_count = 2;

                while ( in_array( $heading_id, $used_heading_ids, true ) ) {
                    $heading_id = $base_heading_id . '-' . $heading_id_count;
                    $heading_id_count++;
                }

                $used_heading_ids[] = $heading_id;

                $table_of_content_items[] = array(
                    'id'    => $heading_id,
                    'title' => $heading_title,
                    'level' => (int) $heading_level,
                );

                $heading_attributes = preg_replace( '/\s+id\s*=\s*(["\']).*?\1/i', '', $heading_attributes );
                $heading_attributes = rtrim( $heading_attributes );
                $heading_attributes .= ' id="' . esc_attr( $heading_id ) . '"';

                return '<h' . esc_attr( $heading_level ) . $heading_attributes . '>' . $heading_html . '</h' . esc_attr( $heading_level ) . '>';
            },
            $post_content
        );

        $link_counter = 1;
        $link_pattern = '/<a\b([^>]*)href=(["\'])(.*?)\2([^>]*)>(.*?)<\/a>/is';

        $post_content = preg_replace_callback(
            $link_pattern,
            function ( $link_matches ) use ( &$link_counter ) {
                $before_link_attributes = $link_matches[1];
                $href                   = str_replace( 'CAMPAIGNKEY', 'inpost-cta-' . $link_counter, $link_matches[3] );
                $after_link_attributes  = $link_matches[4];
                $link_text              = $link_matches[5];

                $home_host = wp_parse_url( home_url(), PHP_URL_HOST );
                $link_host = wp_parse_url( $href, PHP_URL_HOST );

                $is_external_link = ! empty( $link_host ) && ! empty( $home_host ) && strtolower( $link_host ) !== strtolower( $home_host );

                if ( $is_external_link && substr( trim( wp_strip_all_tags( $link_text ) ), -1 ) !== '*' ) {
                    $link_text .= '*';
                }

                $link_attributes = trim( $before_link_attributes . ' ' . $after_link_attributes );
                $link_attributes = preg_replace( '/\s*(href|rel|target)\s*=\s*(["\']).*?\2/i', '', $link_attributes );
                $link_attributes = trim( $link_attributes );

                $output_link = '<a';

                if ( $link_attributes !== '' ) {
                    $output_link .= ' ' . $link_attributes;
                }

                $output_link .= ' href="' . esc_url( $href ) . '"';

                if ( $is_external_link ) {
                    $output_link .= ' target="_blank" rel="sponsored nofollow noopener"';
                }

                $output_link .= '>' . $link_text . '</a>';

                $link_counter++;

                return $output_link;
            },
            $post_content
        );

        if ( ! empty( $faqs ) ) {
            $table_of_content_items[] = array(
                'id'    => 'faq',
                'title' => 'Häufige Fragen',
                'level' => 2,
            );
        }
        ?>

        <main id="main-content" class="bg-light-subtle bl-review-page" aria-label="Hauptinhalt">
            <article>
                <section id="ueberblick" class="mb-4 mb-lg-5 py-5 bg-secondary" aria-labelledby="overview-heading">
                    <div class="container">
                        <header class="mb-4">
                        <span class="badge rounded-pill text-bg-dark px-3 py-2">
                            <?php echo esc_html( $category_name ); ?>
                        </span>

                            <h1 class="lh-1 mt-3 mb-2">
                                <?php echo esc_html( sprintf( '%s Erfahrungen', $product_name ) ); ?>
                            </h1>

                            <p class="small text-body-secondary mb-0">
                        <span>
                            <i class="bi bi-person" aria-hidden="true"></i>
                            Anbieter: <a href="<?php echo get_vendor_by_review($post_id)[0]->guid; ?>"><?php echo esc_html( get_vendor_by_review($post_id)[0]->post_title); ?></a>
                        </span>

                                <span class="mx-1">|</span>

                                <span>
                            <i class="bi bi-calendar" aria-hidden="true"></i>
                            Aktualisiert am
                            <time datetime="<?php echo esc_attr( $modified_iso ); ?>">
                                <?php echo esc_html( get_the_modified_date( 'j. F Y' ) ); ?>
                            </time>
                        </span>
                            </p>
                        </header>
                        <div class="row g-4 g-xl-5 align-items-stretch">

                            <div class="col-lg-7">
                                <figure class="card border-0 overflow-hidden h-100 mb-0 bl-hero-media-card">
                                    <?php if ( has_post_thumbnail() ) : ?>
                                        <?php
                                        the_post_thumbnail(
                                            'large',
                                            array(
                                                'class'         => 'w-100 h-100 object-fit-cover bl-hero-image',
                                                'alt'           => esc_attr( $product_name . ' Erfahrungsbericht' ),
                                                'loading'       => 'eager',
                                                'fetchpriority' => 'high',
                                            )
                                        );
                                        ?>
                                    <?php else : ?>
                                        <div class="d-flex align-items-center justify-content-center h-100 bg-dark text-white bl-hero-image">
                                            <?php echo esc_html( $product_name ); ?>
                                        </div>
                                    <?php endif; ?>

                                    <figcaption class="visually-hidden">
                                        Erfahrungsbericht zu <?php echo esc_html( $product_name ); ?>
                                    </figcaption>
                                </figure>
                            </div>

                            <div class="col-lg-5">
                                <div class="card border-0 shadow-lg h-100 bl-summary-card">
                                    <div class="card-header">
                                        <nav role="navigation" aria-label="breadcrumb" class="breadcrumb-list breadcrumbs" itemprop="breadcrumb">
                                            <ul class="list-items" itemscope="" itemtype="http://schema.org/BreadcrumbList"><meta name="numberOfItems" content="4">
                                                <li itemprop="itemListElement" itemscope="" itemtype="http://schema.org/ListItem" class="list-item">
                                                    <a href="<?php echo get_home_url(); ?>/erfahrung" itemprop="item">
                                                        <span itemprop="name">Erfahrungen</span>
                                                    </a>
                                                    <meta itemprop="position" content="2">
                                                </li>
                                                <li itemprop="itemListElement" itemscope="" itemtype="http://schema.org/ListItem" class="list-item">
                                                    <?php
                                                    $categories = get_the_category();
                                                    $category_id = $categories[0]->cat_ID;
                                                    ?>
                                                    <a href="<?php echo get_category_link($category_id); ?>" itemprop="item">
                                                        <span itemprop="name"><?php echo get_cat_name($category_id); ?></span>
                                                    </a>
                                                    <meta itemprop="position" content="3">
                                                </li>
                                                <li itemprop="itemListElement" itemscope="" itemtype="http://schema.org/ListItem" class="list-item list-end">
                                                    <span itemprop="name">Produkt</span>
                                                    <meta itemprop="position" content="4">
                                                </li>
                                            </ul>
                                        </nav>
                                    </div>
                                    <div class="card-body d-flex flex-column">

                                        <h2 id="overview-heading" class="mb-3">
                                            <?php echo esc_html( $product_name ); ?>
                                        </h2>

                                        <?php if ( $is_limited_deal ) : ?>
                                            <p class="mb-3">
                                                <span class="badge text-bg-warning">Limitiertes Angebot</span>
                                            </p>
                                        <?php endif; ?>

                                        <?php if ( ! empty( $excerpt ) ) : ?>
                                            <p class="lh-base mb-4">
                                                <?php echo esc_html( $excerpt ); ?>
                                            </p>
                                        <?php endif; ?>

                                        <?php if ( ! empty( $benefits ) ) : ?>
                                            <section id="vorteile" aria-label="Vorteile">
                                                <ul class="list-unstyled d-grid gap-1 mb-4">
                                                    <?php foreach ( $benefits as $benefit ) : ?>
                                                        <li class="mb-1 fw-medium">
                                                            <i class="bi bi-check-circle-fill fs-6 mx-1" aria-hidden="true"></i>
                                                            <?php echo wp_kses_post( $benefit ); ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </section>
                                        <?php endif; ?>

                                        <div>
                                            <?php if ( ! empty( $price_display ) ) : ?>
                                                <div id="preis" class="bl-price-box mb-4">
                                                    <div class="bl-price-topline">
                                                        <?php if ( ! empty( $billing_cycle_display ) ) : ?>
                                                            <span class="bl-price-label">
                                                            <?php echo esc_html( $billing_cycle_display ); ?>
                                                        </span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="bl-price-row">
                                                        <strong class="bl-price-value">
                                                            <data value="<?php echo esc_attr( $raw_price ); ?>">
                                                                <?php echo esc_html( $price_display ); ?>
                                                            </data>
                                                        </strong>

                                                        <span class="bl-price-tax">
                                                        <?php echo esc_html( $tax_display ); ?>
                                                    </span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <?php if ( ! empty( $affiliate_url ) ) : ?>
                                                    <a
                                                            class="btn btn-primary btn-lg px-5"
                                                            href="<?php echo esc_url( $affiliate_url ); ?>"
                                                            target="_blank"
                                                            rel="sponsored nofollow noopener"
                                                            aria-describedby="preis"
                                                    >
                                                        Preis überprüfen*
                                                    </a>
                                                <?php endif; ?>

                                                <button class="btn btn-secondary btn-lg bl-icon-btn" type="button" aria-label="Bericht merken">
                                                    <i class="bi bi-bookmark" aria-hidden="true"></i>
                                                </button>

                                                <button class="btn btn-success btn-lg bl-icon-btn" type="button" aria-label="Benachrichtigung aktivieren">
                                                    <i class="bi bi-bell" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <?php if ( function_exists( 'bq_the_review_webinar_countdown' ) ) : ?>
                    <?php bq_the_review_webinar_countdown( $post_id ); ?>
                <?php endif; ?>

                <section class="container">
                    <nav class="border-bottom mb-4" aria-label="Inhaltsbereiche des Erfahrungsberichts">
                        <ul class="nav nav-tabs border-0" id="review-tabs" role="tablist">

                            <li class="nav-item" role="presentation">
                                <button
                                        class="nav-link active bl-tab-btn"
                                        id="bericht-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#bericht-panel"
                                        type="button"
                                        role="tab"
                                        aria-controls="bericht-panel"
                                        aria-selected="true"
                                >
                                    Bericht
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                        class="nav-link bl-tab-btn"
                                        id="kommentare-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#kommentare-panel"
                                        type="button"
                                        role="tab"
                                        aria-controls="kommentare-panel"
                                        aria-selected="false"
                                >
                                    Kommentare
                                </button>
                            </li>

                            <li class="nav-item" role="presentation">
                                <button
                                        class="nav-link bl-tab-btn"
                                        id="ki-metrik-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#ki-metrik-panel"
                                        type="button"
                                        role="tab"
                                        aria-controls="ki-metrik-panel"
                                        aria-selected="false"
                                >
                                    KI Metrik
                                </button>
                            </li>

                        </ul>
                    </nav>
                </section>

                <div class="tab-content container" id="review-tabs-content">

                    <section
                            class="tab-pane fade show active"
                            id="bericht-panel"
                            role="tabpanel"
                            aria-labelledby="bericht-tab"
                            tabindex="0"
                    >

                        <div class="bl-article-layout mb-5">

                            <?php if ( ! empty( $table_of_content_items ) ) : ?>
                                <aside class="bl-article-sidebar">
                                    <nav class="bl-article-toc" aria-labelledby="toc-heading">
                                        <h2 id="toc-heading" class="bl-article-toc__title">
                                            Inhaltsverzeichnis
                                        </h2>

                                        <ol class="bl-article-toc__list">
                                            <?php foreach ( $table_of_content_items as $toc_index => $toc_item ) : ?>
                                                <li class="bl-article-toc__item">
                                                    <a class="bl-article-toc__link" href="#<?php echo esc_attr( $toc_item['id'] ); ?>">
                                                        <span class="bl-article-toc__number">
                                                            <?php echo esc_html( $toc_index + 1 ); ?>.
                                                        </span>

                                                        <span>
                                                            <?php echo esc_html( $toc_item['title'] ); ?>
                                                        </span>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ol>
                                    </nav>
                                </aside>
                            <?php endif; ?>

                            <div>
                                <div class="entry-content bl-article-body">
                                    <?php echo $post_content; ?>
                                </div>
                                <section class="author-section p-4" aria-labelledby="author-section-heading">
                                    <div class="d-flex flex-column flex-md-row align-items-start gap-4">
                                        <div class="flex-shrink-0">
                                            <?php if ( ! empty( $author_avatar ) ) : ?>
                                                <img
                                                        src="<?php echo esc_url( $author_avatar ); ?>"
                                                        alt="<?php echo esc_attr( $author_name ); ?>"
                                                        class="rounded-circle object-fit-cover"
                                                        width="96"
                                                        height="96"
                                                        loading="lazy"
                                                >
                                            <?php else : ?>
                                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center fw-bold fs-2"
                                                     style="width:96px;height:96px;">
                                                    <?php echo esc_html( strtoupper( substr( $author_name, 0, 1 ) ) ); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div>
            <span class="d-block text-muted small mb-1">
                Geschrieben von
            </span>

                                            <h2 id="author-section-heading" class="h4 mb-2">
                                                <?php echo esc_html( $author_name ); ?>
                                            </h2>

                                            <?php if ( ! empty( $author_description ) ) : ?>
                                                <p class="mb-3">
                                                    <?php echo esc_html( $author_description ); ?>
                                                </p>
                                            <?php endif; ?>

                                            <a href="<?php echo esc_url( $author_url ); ?>" class="btn btn-outline-primary btn-sm">
                                                Weitere Beiträge
                                            </a>
                                        </div>
                                    </div>
                                </section>
                            </div>

                        </div>
                        <div class="row g-4">

                            <div class="col-lg-6">
                                <section id="faq" class="bl-info-card bl-faq-card" aria-labelledby="faq-heading">
                                    <div class="bl-info-card__body">
                                        <span class="badge rounded-pill text-bg-dark px-3 py-2 mb-3">FAQ</span>

                                        <h2 id="faq-heading" class="bl-info-card__title">
                                            Häufige Fragen
                                        </h2>

                                        <?php if ( ! empty( $faqs ) ) : ?>
                                            <div class="accordion bl-faq-accordion" id="faq-accordion">
                                                <?php foreach ( $faqs as $index => $faq ) : ?>
                                                    <?php
                                                    $question = isset( $faq['question'] ) ? trim( $faq['question'] ) : '';
                                                    $answer   = isset( $faq['answer'] ) ? trim( $faq['answer'] ) : '';

                                                    if ( $question === '' || $answer === '' ) {
                                                        continue;
                                                    }

                                                    $heading_id  = 'faq-heading-' . $index;
                                                    $panel_id    = 'faq-panel-' . $index;
                                                    $is_expanded = $index === 0;
                                                    ?>

                                                    <div class="accordion-item">
                                                        <h3 class="accordion-header" id="<?php echo esc_attr( $heading_id ); ?>">
                                                            <button
                                                                    class="accordion-button <?php echo $is_expanded ? '' : 'collapsed'; ?>"
                                                                    type="button"
                                                                    data-bs-toggle="collapse"
                                                                    data-bs-target="#<?php echo esc_attr( $panel_id ); ?>"
                                                                    aria-expanded="<?php echo $is_expanded ? 'true' : 'false'; ?>"
                                                                    aria-controls="<?php echo esc_attr( $panel_id ); ?>"
                                                            >
                                                                <?php echo esc_html( $question ); ?>
                                                            </button>
                                                        </h3>

                                                        <div
                                                                id="<?php echo esc_attr( $panel_id ); ?>"
                                                                class="accordion-collapse collapse <?php echo $is_expanded ? 'show' : ''; ?>"
                                                                aria-labelledby="<?php echo esc_attr( $heading_id ); ?>"
                                                                data-bs-parent="#faq-accordion"
                                                        >
                                                            <div class="accordion-body">
                                                                <?php echo wp_kses_post( wpautop( $answer ) ); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else : ?>
                                            <p class="bl-info-card__text mb-0">
                                                Zu diesem Produkt sind aktuell noch keine häufigen Fragen hinterlegt.
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </section>
                            </div>

                            <div class="col-lg-6">
                                <section class="bl-info-card bl-evaluation-card" aria-labelledby="evaluation-heading">
                                    <div class="bl-info-card__body">
                                        <span class="badge rounded-pill text-bg-dark px-3 py-2 mb-3">Auswertung</span>

                                        <h2 id="evaluation-heading" class="bl-info-card__title">
                                            Unsere Einschätzung
                                        </h2>

                                        <p class="bl-info-card__text">
                                            Die Auswertung basiert auf Qualität, Preis Leistung und aktueller Relevanz des Angebots.
                                        </p>

                                        <div class="bl-score-list">
                                            <?php foreach ( $rating_items as $rating_item ) : ?>
                                                <?php
                                                $rating_value = max( 0, min( 100, (int) $rating_item['value'] ) );
                                                ?>

                                                <div class="bl-score-item">
                                                    <div class="bl-score-item__head">
                                                        <span><?php echo esc_html( $rating_item['label'] ); ?></span>
                                                        <strong><?php echo esc_html( $rating_value ); ?>%</strong>
                                                    </div>

                                                    <div class="bl-score-bar" aria-hidden="true">
                                                        <span style="--bl-score: <?php echo esc_attr( $rating_value ); ?>%;"></span>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <?php if ( $average_rating > 0 ) : ?>
                                            <div class="bl-total-score">
                                                <span>Gesamtbewertung</span>
                                                <strong><?php echo esc_html( $average_rating ); ?>%</strong>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </section>

                    <section
                            class="tab-pane fade"
                            id="kommentare-panel"
                            role="tabpanel"
                            aria-labelledby="kommentare-tab"
                            tabindex="0"
                    >
                        <h2 class="h3 fw-bold mb-4">Kommentare</h2>

                        <?php
                        if ( comments_open() || get_comments_number() ) {
                            comments_template();
                        } else {
                            echo '<p class="mb-0">Kommentare sind aktuell geschlossen.</p>';
                        }
                        ?>
                    </section>

                    <section
                            class="tab-pane fade"
                            id="ki-metrik-panel"
                            role="tabpanel"
                            aria-labelledby="ki-metrik-tab"
                            tabindex="0"
                    >
                        <div class="card border-0 shadow-lg bl-content-card">
                            <div class="card-body p-4 p-lg-5">
                                <h2 class="h3 fw-bold mb-4">
                                    KI Metrik zu <?php echo esc_html( $product_name ); ?>
                                </h2>

                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0">
                                        <caption class="visually-hidden">
                                            KI Metrik zu <?php echo esc_html( $product_name ); ?>
                                        </caption>

                                        <thead>
                                        <tr>
                                            <th scope="col">Kriterium</th>
                                            <th scope="col">Bewertung</th>
                                        </tr>
                                        </thead>

                                        <tbody>
                                        <?php foreach ( $rating_items as $rating_item ) : ?>
                                            <tr>
                                                <th scope="row"><?php echo esc_html( $rating_item['label'] ); ?></th>
                                                <td><?php echo esc_html( $rating_item['value'] ); ?> %</td>
                                            </tr>
                                        <?php endforeach; ?>

                                        <?php if ( $average_rating > 0 ) : ?>
                                            <tr>
                                                <th scope="row">Gesamtbewertung</th>
                                                <td><strong><?php echo esc_html( $average_rating ); ?> %</strong></td>
                                            </tr>
                                        <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </section>
                </div>

                <section>

                    <?php if ( function_exists( 'bq_the_review_gallery' ) ) : ?>
                        <?php bq_the_review_gallery( $post_id, 'large', 'bl-review-gallery' ); ?>
                    <?php endif; ?>

                    <div class="bl-review-after-content py-3">

                        <div class="container">

                            <section class="bl-bonus-section" aria-labelledby="bonus-heading">
                                <div class="bl-bonus-section__content">
                                    <span class="bl-info-card__eyebrow">
                                        Bonus sichern
                                    </span>

                                    <h2 id="bonus-heading" class="bl-bonus-section__title">
                                        So erhältst du deinen Bonus
                                    </h2>

                                    <p class="bl-bonus-section__text">
                                        Wenn du <?php echo esc_html( $product_name ); ?> über unseren speziellen Link kaufst, können wir deinen Kauf korrekt zuordnen. Danach bekommst du Zugriff auf den hinterlegten Bonus oder weitere Informationen zur Freischaltung.
                                    </p>

                                    <ol class="bl-bonus-steps">
                                        <li>Klicke auf den Bonus Link.</li>
                                        <li>Kaufe das Produkt über die verlinkte Seite.</li>
                                        <li>Bewahre deine Bestellbestätigung auf, falls eine Prüfung nötig ist.</li>
                                    </ol>
                                </div>

                                <div class="bl-bonus-section__action">
                                    <?php if ( ! empty( $affiliate_url ) ) : ?>
                                        <a
                                                class="bl-bonus-button"
                                                href="<?php echo esc_url( $affiliate_url ); ?>"
                                                target="_blank"
                                                rel="sponsored nofollow noopener"
                                        >
                                            Über Bonus Link kaufen*
                                        </a>

                                        <p class="bl-bonus-section__hint">
                                            Der Bonus kann nur zugeordnet werden, wenn du über diesen Link kaufst.
                                        </p>
                                    <?php else : ?>
                                        <span class="bl-bonus-button is-disabled">
                                            Bonus Link aktuell nicht verfügbar
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </section>
                        </div>

                    </div>
                </section>

            </article>
        </main>

    <?php
    endwhile;
endif;

get_footer();