<footer class="text-white pt-5 pb-4">
    <div class="container">

        <div class="row pt-4 pb-5 align-items-start">

            <div class="col-12 col-lg-5 mb-5 mb-lg-0">
                <a class="navbar-brand me-0" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                    <img
                            src="<?php echo esc_url( get_template_directory_uri() . '/assets/media/img/businesslernen-logo-light.png' ); ?>"
                            alt="Business Lernen"
                            width="130"
                            class="img-fluid mb-4">
                </a>

                <p class="mb-0 small text-white" style="max-width: 420px;">
                    Seit 2023 schreiben wir Erfahrungsberichte zu den aktuellsten digitalen Produkten in der Coaching-Bubble im DACH-Raum.
                </p>
            </div>

            <div class="col-12 col-lg-7">
                <div class="d-flex justify-content-lg-end">
                    <div class="row g-5 text-start">

                        <div class="col-6 col-md-auto">
                            <p class="fw-bold text-uppercase mb-4">
                                Portal
                            </p>

                            <nav aria-label="Footer-Navigation Portal">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                                            Startseite
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/ueber-uns' ) ); ?>">
                                            Über uns
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/blog' ) ); ?>">
                                            Blog
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/berichte' ) ); ?>">
                                            Berichte
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>

                        <div class="col-6 col-md-auto">
                            <p class="fw-bold text-uppercase mb-4">
                                Ressourcen
                            </p>

                            <nav aria-label="Footer-Navigation Ressourcen">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/leitfaeden' ) ); ?>">
                                            Leitfäden
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/playbook' ) ); ?>">
                                            Playbook
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/youtube' ) ); ?>">
                                            YouTube
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>

                        <div class="col-6 col-md-auto">
                            <p class="fw-bold text-uppercase mb-4">
                                Kontakt
                            </p>

                            <nav aria-label="Footer-Navigation Kontakt">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="mailto:<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
                                            E-Mail
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/kontakt' ) ); ?>">
                                            Kontakt
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a class="text-white text-decoration-none" href="<?php echo esc_url( home_url( '/instagram' ) ); ?>">
                                            Instagram
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>

                    </div>
                </div>
            </div>

        </div>

        <div class="pt-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

            <p class="mb-0 small text-white">
                © <?php echo esc_html( date( 'Y' ) ); ?> Business-Lernen - DE
            </p>

            <nav aria-label="Footer-Navigation Rechtliches">
                <ul class="list-unstyled d-flex justify-content-center justify-content-md-end flex-wrap gap-4 mb-0">
                    <li>
                        <a class="text-white text-decoration-none small" href="<?php echo esc_url( home_url( '/impressum' ) ); ?>">
                            Impressum
                        </a>
                    </li>
                    <li>
                        <a class="text-white text-decoration-none small" href="<?php echo esc_url( home_url( '/datenschutz' ) ); ?>">
                            Datenschutz
                        </a>
                    </li>
                    <li>
                        <a class="text-white text-decoration-none small" href="<?php echo esc_url( home_url( '/agb' ) ); ?>">
                            AGB
                        </a>
                    </li>
                </ul>
            </nav>

        </div>

    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>