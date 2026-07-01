<?php
/*
Template Name: Homepage
*/

get_header(); ?>

<main>
    <section class="hero-section" aria-labelledby="hero-title">
        <div class="hero-box text-white">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-7">
                        <div class="hero-content">
                            <h1 id="hero-title" class="hero-title mb-4">
                                Wir testen <span>Coachings, Kurse und Software.</span>
                                Damit du es nicht musst.
                            </h1>

                            <p class="hero-text mb-4">
                                Seit 2023 schreiben wir Erfahrungsberichte zu den aktuellsten
                                digitalen Produkten in der Coaching-Bubble im DACH-Raum.
                            </p>

                            <a href="<?php echo esc_url( home_url('/berichte') ); ?>" class="btn btn-primary" role="button">
                                Zu den Berichten
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="hero-visual">
                            <img
                                    src="<?php echo esc_url( get_template_directory_uri() . '/assets/media/img/hero-badge.png' ); ?>"
                                    alt="Bewertungsbadge"
                                    class="hero-image img-fluid">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 py-lg-6 bg-light" aria-labelledby="benefits-title">
        <div class="container py-4 py-lg-5">

            <div class="text-center mb-5">
                <span class="badge rounded-pill text-bg-dark px-4 py-2 fw-normal mb-3">
                    Worum es uns geht
                </span>
                <h2 class="font-weight-bolder mb-0">Für mehr Transparenz</h2>
            </div>

            <div class="row g-4 justify-content-center">

                <div class="col-12 col-lg-5">
                    <div class="bg-white rounded-4 shadow-sm h-100 p-4 d-flex flex-column overflow-hidden">
                        <h3 class="h4 fw-semibold mb-4">
                            Leere Versprechungen<br>endlich aufgedeckt
                        </h3>

                        <div class="mt-auto position-relative" style="height: 220px; margin-left: -1.5rem; margin-right: -1.5rem; margin-bottom: -1.5rem;">
                            <img
                                    src="<?php echo esc_url( get_template_directory_uri() . '/assets/media/img/marketing-reality-visual.png' ); ?>"
                                    alt="Marketing vs Realität"
                                    class="position-absolute bottom-0 start-0 img-fluid w-100">
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="bg-white rounded-4 shadow-sm h-100 p-4 d-flex flex-column overflow-hidden">
                        <h3 class="h4 fw-semibold mb-4">
                            Produkte mit Mehrwert<br>sofort erkennen
                        </h3>

                        <div class="mt-auto position-relative" style="height: 220px; margin-left: -1.5rem; margin-right: -1.5rem; margin-bottom: -1.5rem;">
                            <img
                                    src="<?php echo esc_url( get_template_directory_uri() . '/assets/media/img/products-chart.png' ); ?>"
                                    alt="Produkte mit Mehrwert erkennen"
                                    class="position-absolute bottom-0 start-0 img-fluid w-100">
                        </div>
                    </div>
                </div>

            </div>

            <div class="d-flex justify-content-center mt-4 mt-lg-5">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center position-relative">
            <span
                    class="rounded-circle bg-secondary-subtle d-inline-block position-relative"
                    style="width: 45px; height: 45px; z-index: 3;"></span>

                        <span
                                class="rounded-circle bg-secondary-subtle d-inline-block position-relative"
                                style="width: 45px; height: 45px; margin-left: -28px; z-index: 2;"></span>

                        <span
                                class="rounded-circle bg-secondary d-inline-block position-relative"
                                style="width: 45px; height: 45px; margin-left: -28px; z-index: 1;"></span>
                    </div>

                    <p class="mb-0 lh-sm text-dark">
                        <strong>Über 10.000€ in Digitale Produkte investiert</strong><br>
                        und über 1 Mio € Umsatz generiert
                    </p>
                </div>
            </div>

        </div>
    </section>

    <section class="bg-dark py-2" aria-labelledby="about-me-title">
        <div class="container py-4 py-lg-5">
            <div class="row align-items-center g-4 g-lg-5">

                <div class="col-lg-6">
                    <div class="position-relative">
                        <img
                                src="<?php echo esc_url( get_template_directory_uri() . '/assets/media/img/ben-willer-foto.png' ); ?>"
                                alt="Vision hinter Business Lernen"
                                class="img-fluid rounded-4 w-100">
                    </div>
                </div>

                <div class="col-lg-6 text-white">
                <span class="badge rounded-pill bg-white text-dark px-3 py-2 fw-normal mb-3">
                    Die Vision
                </span>

                    <h2 id="hero-title" class="hero-title mb-4">
                        Der Antrieb ist <span>schon lange nicht</span>
                        mehr das Geld.
                    </h2>

                    <p class="hero-text mb-4">
                        Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor invidunt
                        ut labore et dolore magna aliquyam erat, sed diam voluptua. At vero eos et accusam et justo duo
                        dolores et ea rebum. Stet clita kasd gubergren, no sea takimata sanctus est.
                    </p>

                    <p class="hero-text mb-4">
                        Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor.
                    </p>

                    <a
                            href="<?php echo esc_url( home_url('/ueber-uns') ); ?>"
                            class="link-light text-decoration-none fs-4">
                        Mehr dazu →
                    </a>
                </div>

            </div>
        </div>
    </section>

    <?php
    $berichte = [
        [
            'title' => 'Hivemind Business 1',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-1'),
        ],
        [
            'title' => 'Hivemind Business 2',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-2'),
        ],
        [
            'title' => 'Hivemind Business 3',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-3'),
        ],
        [
            'title' => 'Hivemind Business 4',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-4'),
        ],
        [
            'title' => 'Hivemind Business 5',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-5'),
        ],
        [
            'title' => 'Hivemind Business 6',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-6'),
        ],
        [
            'title' => 'Hivemind Business 7',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-7'),
        ],
        [
            'title' => 'Hivemind Business 8',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-8'),
        ],
    ];

    $per_page    = 4;
    $current     = 1;
    $total_items = count($berichte);
    $total_pages = (int) ceil($total_items / $per_page);
    $items       = array_slice($berichte, 0, $per_page);
    ?>

    <?php
    $berichte = [
        [
            'title' => 'Hivemind Business 1',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-1'),
        ],
        [
            'title' => 'Hivemind Business 2',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-2'),
        ],
        [
            'title' => 'Hivemind Business 3',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-3'),
        ],
        [
            'title' => 'Hivemind Business 4',
            'text'  => 'Das Hivemind Business ist ein neues Produkt von Jonathan Buter. Wir haben es einmal komplett für euch getestet.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-4'),
        ],
        [
            'title' => 'Hivemind Business 5',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-5'),
        ],
        [
            'title' => 'Hivemind Business 6',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-6'),
        ],
        [
            'title' => 'Hivemind Business 7',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-7'),
        ],
        [
            'title' => 'Hivemind Business 8',
            'text'  => 'Noch ein Bericht als Musterdatensatz für Seite 2.',
            'image' => get_template_directory_uri() . '/assets/media/img/report-placeholder.png',
            'url'   => home_url('/bericht-8'),
        ],
    ];

    $per_page     = 4;
    $current_page = isset($_GET['berichte-seite']) ? max(1, (int) $_GET['berichte-seite']) : 1;
    $total_items  = count($berichte);
    $total_pages  = (int) ceil($total_items / $per_page);
    $current_page = min($current_page, max(1, $total_pages));
    $offset       = ($current_page - 1) * $per_page;
    $items        = array_slice($berichte, $offset, $per_page);
    ?>

    <section id="berichte" class="py-5 bg-light" aria-labelledby="new-posts-review-title">
        <div class="container py-4">

            <div class="text-center mb-5">
            <span class="badge rounded-pill text-bg-dark px-3 py-2 fw-normal mb-3">
                Neue Berichte
            </span>
                <h2 class="fw-bold mb-0">Das ist aktuell relevant</h2>
            </div>

            <div
                    id="berichte-grid"
                    class="row g-4 justify-content-center"
                    data-per-page="<?php echo esc_attr($per_page); ?>"
                    data-current-page="<?php echo esc_attr($current_page); ?>">
                <?php foreach ($items as $bericht) : ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                            <a href="<?php echo esc_url($bericht['url']); ?>" class="text-decoration-none">
                                <img
                                        src="<?php echo esc_url($bericht['image']); ?>"
                                        alt="<?php echo esc_attr($bericht['title']); ?>"
                                        class="card-img-top img-fluid"
                                        style="height: 160px; object-fit: cover;">
                            </a>

                            <div class="card-body d-flex flex-column p-3 p-lg-4">
                                <h3 class="h5 fw-semibold mb-3 text-center text-lg-start">
                                    <a href="<?php echo esc_url($bericht['url']); ?>" class="text-dark text-decoration-none">
                                        <?php echo esc_html($bericht['title']); ?>
                                    </a>
                                </h3>

                                <p class="small text-body-secondary mb-4 text-center text-lg-start">
                                    <?php echo esc_html($bericht['text']); ?>
                                </p>

                                <div class="mt-auto">
                                    <a href="<?php echo esc_url($bericht['url']); ?>" class="btn btn-dark w-100 rounded-3">
                                        Zum Bericht
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex justify-content-center mt-4 mt-lg-5">
                <nav aria-label="Berichte Pagination">
                    <ul id="berichte-pagination" class="pagination mb-0 align-items-center gap-2">
                        <?php for ($page = 1; $page <= $total_pages; $page++) : ?>
                            <li class="page-item">
                                <button
                                        type="button"
                                        class="page-link rounded-2 border-0 <?php echo $page === $current_page ? 'bg-dark text-white' : 'bg-secondary-subtle text-dark'; ?>"
                                        data-berichte-page="<?php echo esc_attr($page); ?>">
                                    <?php echo esc_html($page); ?>
                                </button>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>

        </div>
    </section>

    <script>
        window.mockBerichteData = <?php echo wp_json_encode($berichte); ?>;
    </script>

    <section class="py-5 bg-light" aria-labelledby="new-posts-blog-title">
        <div class="container py-4">
            <div class="row g-4 align-items-stretch">

                <div class="col-lg-6">
                    <div class="bg-dark text-white rounded-4 h-100 p-4 p-lg-5 d-flex flex-column justify-content-between">

                        <div>
                        <span class="badge rounded-pill bg-white text-dark px-3 py-2 fw-normal mb-4">
                            Letzter Beitrag im Blog
                        </span>

                            <h2 class="fw-semibold lh-sm mb-3" style="max-width: 480px;">
                                Wie du mit Affiliate Marketing die 1.000€ Barriere durchbrichst
                            </h2>

                            <p class="text-white-50 mb-4 small" style="max-width: 460px;">
                                Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam
                                nonumy eirmod tempor invidunt ut labore et dolore magna aliquyam erat,
                                sed diam voluptua. At vero eos et accusam et justo duo dolores et ea rebum.
                                Stet clita kasd gubergren, no sea takimata sanctus est.
                            </p>
                        </div>

                        <div>
                            <a
                                    href="<?php echo esc_url( home_url('/blog') ); ?>"
                                    class="link-light text-decoration-none fw-medium">
                                Weiterlesen →
                            </a>
                        </div>

                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="bg-white rounded-4 h-100 p-4 p-lg-5 shadow-sm">

                        <h2 class="fw-semibold lh-sm mb-4" style="max-width: 430px;">
                            Alle Berichte basieren<br>
                            auf 4 Säulen, die wir prüfen
                        </h2>

                        <div class="row row-cols-4 g-3 align-items-end text-center">

                            <div class="col">
                                <div class="small fw-medium text-dark mb-2">Marketing</div>
                                <div class="bg-dark rounded-top-4 mx-auto" style="height: 92px; max-width: 64px;"></div>
                            </div>

                            <div class="col">
                                <div class="small fw-medium text-dark mb-2">Reputation</div>
                                <div class="bg-dark rounded-top-4 mx-auto" style="height: 108px; max-width: 64px;"></div>
                            </div>

                            <div class="col">
                                <div class="small fw-medium text-dark mb-2">Inhalte</div>
                                <div class="bg-dark rounded-top-4 mx-auto" style="height: 128px; max-width: 64px;"></div>
                            </div>

                            <div class="col">
                                <div class="small fw-medium text-dark mb-2">Praxistest</div>
                                <div class="bg-dark rounded-top-4 mx-auto" style="height: 138px; max-width: 64px;"></div>
                            </div>

                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>
</main>

<?php get_footer(); ?>
