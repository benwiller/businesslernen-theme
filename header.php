<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="bl-site-header sticky-top">
    <nav id="siteNavbar" class="navbar navbar-expand-lg bg-white py-2 shadow-sm">
        <div class="container">
            <a class="navbar-brand me-0" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                <img
                        src="<?php echo esc_url( get_template_directory_uri() . '/assets/media/img/businesslernen-logo.png' ); ?>"
                        alt="Business Lernen"
                        width="130"
                        class="img-fluid">
            </a>

            <button
                    class="navbar-toggler border-0 shadow-none px-0 d-lg-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar"
                    aria-label="Menü öffnen">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="d-none d-lg-flex align-items-center ms-auto gap-3">
                <ul class="navbar-nav align-items-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                            Startseite
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo esc_url( home_url( '/ueber-uns' ) ); ?>">
                            Über uns
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo esc_url( home_url( '/blog' ) ); ?>">
                            Blog
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo esc_url( home_url( '/berichte' ) ); ?>">
                            Berichte
                        </a>
                    </li>
                </ul>

                <div class="dropdown bl-profile-menu">
                    <button
                            class="bl-profile-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Profilmenü öffnen">
                        <i class="bi bi-person"></i>
                        <span>Profil</span>
                        <i class="bi bi-chevron-down bl-profile-toggle__chevron"></i>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end bl-profile-dropdown">
                        <?php if ( is_user_logged_in() ) : ?>
                            <a class="dropdown-item" href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>">
                                <i class="bi bi-person-circle"></i>
                                Mein Profil
                            </a>

                            <a class="dropdown-item" href="<?php echo esc_url( admin_url() ); ?>">
                                <i class="bi bi-speedometer2"></i>
                                Dashboard
                            </a>

                            <div class="dropdown-divider"></div>

                            <a class="bl-login-button" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
                                Abmelden
                            </a>
                        <?php else : ?>
                            <p class="bl-profile-dropdown__text">
                                Melde dich an, um deine gespeicherten Berichte zu verwalten.
                            </p>

                            <a class="bl-login-button" href="<?php echo esc_url( wp_login_url() ); ?>">
                                Login
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div
            class="offcanvas offcanvas-end d-lg-none"
            tabindex="-1"
            id="mainNavbar"
            aria-labelledby="mainNavbarLabel"
            style="--bs-offcanvas-width: 320px;">

        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5" id="mainNavbarLabel">Menü</h2>

            <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="offcanvas"
                    aria-label="Schließen"></button>
        </div>

        <div class="offcanvas-body">
            <ul class="navbar-nav gap-2">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                        Startseite
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?php echo esc_url( home_url( '/ueber-uns' ) ); ?>">
                        Über uns
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?php echo esc_url( home_url( '/blog' ) ); ?>">
                        Blog
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?php echo esc_url( home_url( '/berichte' ) ); ?>">
                        Berichte
                    </a>
                </li>
            </ul>

            <div class="bl-mobile-profile mt-4 pt-4 border-top">
                <?php if ( is_user_logged_in() ) : ?>
                    <a class="bl-login-button w-100" href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>">
                        Mein Profil
                    </a>

                    <a class="bl-mobile-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
                        Abmelden
                    </a>
                <?php else : ?>
                    <a class="bl-login-button w-100" href="<?php echo esc_url( wp_login_url() ); ?>">
                        Login
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>