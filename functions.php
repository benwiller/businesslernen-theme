<?php

function load_stylesheet() {
    wp_register_style("bootstrap5", get_template_directory_uri() . '/assets/bootstrap/css/bootstrap.min.css');
    wp_enqueue_style('bootstrap5');
    wp_register_style("bootstrap-icons", get_template_directory_uri() . '/assets/bootstrap/css/bootstrap-icons.css');
    wp_enqueue_style('bootstrap-icons');
    wp_register_style("bl-styles", get_template_directory_uri() . '/assets/css/style.css', array(), false, 'all');
    wp_enqueue_style('bl-styles');
}
add_action('wp_enqueue_scripts', 'load_stylesheet');

function bl_load_admin_stylesheet() {
    wp_enqueue_style(
        'bl-admin-styles',
        get_template_directory_uri() . '/assets/css/admin-style.css',
        array(),
        filemtime(get_template_directory() . '/assets/css/admin-style.css'),
        'all'
    );
}
add_action('admin_head', 'bl_load_admin_stylesheet');

function load_javascript() {
    wp_dequeue_script('jquery');

    wp_enqueue_script(
        "jquery",
        get_template_directory_uri() . '/assets/vendor/jquery/jquery-3.7.1.min.js',
        array(),
        '5.3.3'
    );

    wp_enqueue_script(
        'bootstrap-js',
        get_template_directory_uri() . '/assets/bootstrap/js/bootstrap.min.js',
        array(),
        '5.3.3',
        true
    );

    wp_enqueue_script(
        'bl-scripts',
        get_template_directory_uri() . '/assets/js/scripts.js',
        array(),
        '1.0.0',
        true
    );
}
add_action('wp_enqueue_scripts', 'load_javascript');

function wpse27856_set_content_type(){
    return "text/html";
}
add_filter('wp_mail_content_type','wpse27856_set_content_type');

function remove_admin_bar() {
    show_admin_bar(false);
}
add_action('after_setup_theme', 'remove_admin_bar');

function admin_bar_navbar_offset() {
    if (!is_admin_bar_showing()) {
        return;
    }
    ?>
    <style>
        .navbar {
            top: 32px;
        }

        @media screen and (max-width: 782px) {
            .navbar {
                top: 46px;
            }
        }
    </style>
    <?php
}
add_action('wp_head', 'admin_bar_navbar_offset');

function remove_img_attr ($html) {
    return preg_replace('/(width|height)="\d+"\s/', "", $html);
}
add_filter('post_thumbnail_html', 'remove_img_attr');

add_theme_support('post-thumbnails');

require_once get_template_directory() . "/inc/anbieter-cpt.php";
require_once get_template_directory() . "/inc/erfahrungen-cpt.php";
require_once get_template_directory() . "/inc/vergleiche-cpt.php";
require_once get_template_directory() . "/inc/link-cloaking.php";
require_once get_template_directory() . '/inc/bounces.php';
require_once get_template_directory() . '/inc/tasks.php';
require_once get_template_directory() . '/inc/internal-linking.php';
require_once get_template_directory() . '/inc/digistore24-api-attribution.php';

function gr_get_mock_berichte_data() {
    return [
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
}

function gr_render_mock_berichte_cards($items) {
    ob_start();

    foreach ($items as $bericht) : ?>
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
    <?php endforeach;

    return ob_get_clean();
}

function gr_ajax_load_mock_berichte() {
    $page      = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
    $per_page  = 4;
    $berichte  = gr_get_mock_berichte_data();
    $total     = count($berichte);
    $pages     = (int) ceil($total / $per_page);
    $page      = min($page, max(1, $pages));
    $offset    = ($page - 1) * $per_page;
    $items     = array_slice($berichte, $offset, $per_page);
    $html      = gr_render_mock_berichte_cards($items);

    wp_send_json_success([
        'html'         => $html,
        'current_page' => $page,
        'total_pages'  => $pages,
    ]);
}

add_action('wp_ajax_gr_load_mock_berichte', 'gr_ajax_load_mock_berichte');
add_action('wp_ajax_nopriv_gr_load_mock_berichte', 'gr_ajax_load_mock_berichte');

function bq_ajax_comments_enqueue_assets() {
    if (!is_singular() || (!comments_open() && !get_comments_number())) {
        return;
    }

    $dependencies = [];

    if (get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
        $dependencies[] = 'comment-reply';
    }

    $script_path = get_stylesheet_directory() . '/assets/js/ajax-comments.js';
    $script_uri  = get_stylesheet_directory_uri() . '/assets/js/ajax-comments.js';

    wp_enqueue_script(
        'bq-ajax-comments',
        $script_uri,
        $dependencies,
        file_exists($script_path) ? filemtime($script_path) : '1.0.0',
        true
    );

    wp_localize_script('bq-ajax-comments', 'bqAjaxComments', [
        'ajaxUrl'      => admin_url('admin-ajax.php'),
        'loadingText'  => esc_html__('Kommentar wird gesendet...', 'textdomain'),
        'successText'  => esc_html__('Danke. Dein Kommentar wurde gespeichert.', 'textdomain'),
        'errorText'    => esc_html__('Der Kommentar konnte nicht gesendet werden.', 'textdomain'),
    ]);
}
add_action('wp_enqueue_scripts', 'bq_ajax_comments_enqueue_assets');


/**
 * Nonce in WordPress Kommentarformular einfügen
 */
function bq_ajax_comments_add_nonce($post_id) {
    wp_nonce_field(
        'bq_ajax_comment_' . absint($post_id),
        'bq_ajax_comment_nonce',
        false
    );
}
add_action('comment_form', 'bq_ajax_comments_add_nonce');


/**
 * Einzelnen Kommentar rendern
 */
function bq_review_comment_callback($comment, $args, $depth) {
    $GLOBALS['comment'] = $comment;

    $tag = ('div' === $args['style']) ? 'div' : 'li';
    ?>

    <<?php echo esc_attr($tag); ?> id="comment-<?php comment_ID(); ?>" <?php comment_class('comment-item', $comment); ?>>

    <article
            id="div-comment-<?php comment_ID(); ?>"
            class="comment-body"
            itemscope
            itemtype="https://schema.org/Comment"
    >

        <div class="comment-meta">
            <div class="comment-author vcard">
                <?php
                echo get_avatar(
                    $comment,
                    isset($args['avatar_size']) ? (int) $args['avatar_size'] : 56,
                    '',
                    '',
                    [
                        'class' => 'comment-avatar',
                    ]
                );
                ?>

                <b class="fn" itemprop="author">
                    <?php comment_author_link(); ?>
                </b>
            </div>

            <div class="comment-metadata">
                <a href="<?php echo esc_url(get_comment_link($comment)); ?>">
                    <time datetime="<?php echo esc_attr(get_comment_date('c', $comment)); ?>" itemprop="datePublished">
                        <?php
                        printf(
                            esc_html__('%1$s um %2$s', 'textdomain'),
                            esc_html(get_comment_date('', $comment)),
                            esc_html(get_comment_time())
                        );
                        ?>
                    </time>
                </a>

                <?php edit_comment_link(esc_html__('Bearbeiten', 'textdomain'), '<span class="edit-link">', '</span>'); ?>
            </div>
        </div>

        <?php if ('0' === $comment->comment_approved) : ?>
            <p class="comment-awaiting-moderation">
                <?php esc_html_e('Dein Kommentar wartet auf Freigabe.', 'textdomain'); ?>
            </p>
        <?php endif; ?>

        <div class="comment-content" itemprop="text">
            <?php comment_text(); ?>
        </div>

        <div class="reply">
            <?php
            comment_reply_link(
                array_merge(
                    $args,
                    [
                        'add_below' => 'div-comment',
                        'depth'     => $depth,
                        'max_depth' => isset($args['max_depth']) ? (int) $args['max_depth'] : (int) get_option('thread_comments_depth'),
                        'reply_text'=> esc_html__('Antworten', 'textdomain'),
                        'login_text'=> esc_html__('Zum Antworten anmelden', 'textdomain'),
                    ]
                ),
                $comment,
                get_the_ID()
            );
            ?>
        </div>

    </article>

    <?php
}


/**
 * Kommentar Tag schließen
 */
function bq_review_comment_end_callback($comment, $args, $depth) {
    $tag = ('div' === $args['style']) ? 'div' : 'li';

    echo '</' . esc_html($tag) . '>';
}


/**
 * Tiefe eines Kommentars berechnen
 */
function bq_review_get_comment_depth($comment_id) {
    $depth   = 1;
    $comment = get_comment($comment_id);

    while ($comment && !empty($comment->comment_parent)) {
        $depth++;
        $comment = get_comment($comment->comment_parent);
    }

    return $depth;
}


/**
 * Kommentar HTML für AJAX Antwort erzeugen
 */
function bq_review_render_single_comment($comment) {
    $depth = bq_review_get_comment_depth($comment->comment_ID);

    $args = [
        'style'       => 'ol',
        'avatar_size' => 56,
        'max_depth'   => (int) get_option('thread_comments_depth'),
        'reply_text'  => esc_html__('Antworten', 'textdomain'),
    ];

    ob_start();

    bq_review_comment_callback($comment, $args, $depth);
    bq_review_comment_end_callback($comment, $args, $depth);

    return ob_get_clean();
}


/**
 * AJAX Kommentar absenden
 */
function bq_ajax_comments_submit() {
    $post_id = isset($_POST['comment_post_ID']) ? absint($_POST['comment_post_ID']) : 0;

    if (!$post_id) {
        wp_send_json_error([
            'message' => esc_html__('Ungültiger Beitrag.', 'textdomain'),
        ], 400);
    }

    $nonce = isset($_POST['bq_ajax_comment_nonce'])
        ? sanitize_text_field(wp_unslash($_POST['bq_ajax_comment_nonce']))
        : '';

    if (!wp_verify_nonce($nonce, 'bq_ajax_comment_' . $post_id)) {
        wp_send_json_error([
            'message' => esc_html__('Die Sicherheitsprüfung ist fehlgeschlagen. Bitte lade die Seite neu.', 'textdomain'),
        ], 403);
    }

    $comment_data = wp_unslash($_POST);

    unset($comment_data['action']);
    unset($comment_data['bq_ajax_comment_nonce']);

    $comment = wp_handle_comment_submission($comment_data);

    if (is_wp_error($comment)) {
        wp_send_json_error([
            'message' => $comment->get_error_message(),
        ], 400);
    }

    $user = wp_get_current_user();

    do_action('set_comment_cookies', $comment, $user);

    $approved = (string) $comment->comment_approved;

    if ('1' === $approved) {
        $message = esc_html__('Danke. Dein Kommentar wurde veröffentlicht.', 'textdomain');
    } else {
        $message = esc_html__('Danke. Dein Kommentar wurde gespeichert und wartet auf Freigabe.', 'textdomain');
    }

    wp_send_json_success([
        'message'    => $message,
        'commentId'  => (int) $comment->comment_ID,
        'parentId'   => (int) $comment->comment_parent,
        'approved'   => $approved,
        'html'       => bq_review_render_single_comment($comment),
    ]);
}
add_action('wp_ajax_bq_submit_comment', 'bq_ajax_comments_submit');
add_action('wp_ajax_nopriv_bq_submit_comment', 'bq_ajax_comments_submit');