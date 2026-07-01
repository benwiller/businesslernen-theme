<?php
get_header();

$archive_title       = post_type_archive_title( '', false );
$archive_description = get_the_archive_description();

if ( empty( $archive_title ) ) {
    $archive_title = 'Erfahrungsberichte';
}
?>

    <main id="main-content" class="bg-light-subtle" aria-label="Hauptinhalt">
        <section class="container py-4 py-lg-5">

            <header class="bl-archive-header mb-4 mb-lg-5">
            <span class="badge rounded-pill text-bg-dark px-3 py-2">
                Business Lernen
            </span>

                <h1 class="lh-1 mt-3 mb-2">
                    <?php echo esc_html( $archive_title ); ?>
                </h1>

                <?php if ( ! empty( $archive_description ) ) : ?>
                    <div class="bl-archive-description text-body-secondary">
                        <?php echo wp_kses_post( wpautop( $archive_description ) ); ?>
                    </div>
                <?php else : ?>
                    <p class="text-body-secondary mb-0">
                        Entdecke aktuelle Erfahrungsberichte, Bewertungen und Auswertungen zu Online Business Angeboten.
                    </p>
                <?php endif; ?>
            </header>

            <?php if ( have_posts() ) : ?>

                <div class="row g-4">

                    <?php
                    while ( have_posts() ) :
                        the_post();

                        $post_id = get_the_ID();

                        $product_name = get_post_meta( $post_id, 'product_name', true );

                        if ( empty( $product_name ) ) {
                            $product_name = get_the_title();
                        }

                        $product_price_decimal = get_post_meta( $post_id, 'product_price_decimal', true );
                        $product_price         = get_post_meta( $post_id, 'product_price', true );
                        $is_tax_excluded       = get_post_meta( $post_id, 'exkl_mwst', true ) === '1';
                        $is_limited_deal       = get_post_meta( $post_id, 'limited_deal', true ) === '1';
                        $quality               = (int) get_post_meta( $post_id, 'quality', true );
                        $price_performance     = (int) get_post_meta( $post_id, 'price_performance', true );
                        $current_relevance     = (int) get_post_meta( $post_id, 'current_relevance', true );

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

                        $rating_values = array_filter(
                            array( $quality, $price_performance, $current_relevance ),
                            function ( $value ) {
                                return $value > 0;
                            }
                        );

                        $average_rating = ! empty( $rating_values )
                            ? round( array_sum( $rating_values ) / count( $rating_values ) )
                            : 0;

                        $category      = get_the_category( $post_id );
                        $category_name = ! empty( $category ) ? $category[0]->name : 'Bericht';

                        $excerpt = get_the_excerpt();

                        if ( empty( $excerpt ) ) {
                            $excerpt = wp_trim_words( wp_strip_all_tags( get_the_content() ), 24 );
                        }
                        ?>

                        <div class="col-md-4 col-xl-3">
                            <article <?php post_class( 'card h-100 border-0 shadow-lg bl-archive-card' ); ?>>

                                <a class="bl-archive-card__media" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( $product_name . ' Erfahrungsbericht lesen' ); ?>">
                                    <?php if ( has_post_thumbnail() ) : ?>
                                        <?php
                                        the_post_thumbnail(
                                            'medium_large',
                                            array(
                                                'class'   => 'bl-archive-card__image',
                                                'alt'     => esc_attr( $product_name . ' Produktbild' ),
                                                'loading' => 'lazy',
                                            )
                                        );
                                        ?>
                                    <?php else : ?>
                                        <div class="bl-archive-card__placeholder">
                                            <?php echo esc_html( $product_name ); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ( $is_limited_deal ) : ?>
                                        <span class="bl-archive-card__deal">
                                        Deal
                                    </span>
                                    <?php endif; ?>
                                </a>

                                <div class="card-body bl-archive-card__body">

                                    <div class="bl-archive-card__meta">
                                        <span><?php echo esc_html( $category_name ); ?></span>

                                        <?php if ( $average_rating > 0 ) : ?>
                                            <span>
                                            <i class="bi bi-stars"></i>
                                            <?php echo esc_html( $average_rating ); ?>%
                                        </span>
                                        <?php endif; ?>
                                    </div>

                                    <h2 class="bl-archive-card__title">
                                        <a href="<?php the_permalink(); ?>">
                                            <?php echo esc_html( $product_name ); ?> Erfahrungen
                                        </a>
                                    </h2>

                                    <p class="bl-archive-card__excerpt">
                                        <?php echo esc_html( wp_trim_words( $excerpt, 24 ) ); ?>
                                    </p>

                                    <div class="bl-archive-card__footer">

                                        <a class="bl-archive-card__button" href="<?php the_permalink(); ?>">
                                            Bericht lesen
                                            <i class="bi bi-arrow-right"></i>
                                        </a>

                                    </div>

                                </div>

                            </article>
                        </div>

                    <?php endwhile; ?>

                </div>

                <?php
                $pagination = paginate_links(
                    array(
                        'type'      => 'array',
                        'prev_text' => '<i class="bi bi-chevron-left"></i><span class="visually-hidden">Vorherige Seite</span>',
                        'next_text' => '<span class="visually-hidden">Nächste Seite</span><i class="bi bi-chevron-right"></i>',
                    )
                );
                ?>

                <?php if ( ! empty( $pagination ) ) : ?>
                    <nav class="bl-archive-pagination mt-5" aria-label="Seitennavigation">
                        <ul class="pagination justify-content-center mb-0">
                            <?php foreach ( $pagination as $pagination_item ) : ?>
                                <li class="page-item">
                                    <?php echo wp_kses_post( $pagination_item ); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else : ?>

                <div class="card border-0 shadow-lg bl-empty-state">
                    <div class="card-body p-4 p-lg-5 text-center">
                    <span class="bl-empty-state__icon">
                        <i class="bi bi-search"></i>
                    </span>

                        <h2 class="h3 fw-bold mb-2">
                            Keine Berichte gefunden
                        </h2>

                        <p class="text-body-secondary mb-4">
                            Aktuell sind noch keine Erfahrungsberichte verfügbar.
                        </p>

                        <a class="btn btn-dark" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                            Zur Startseite
                        </a>
                    </div>
                </div>

            <?php endif; ?>

        </section>
    </main>

<?php
get_footer();
?>