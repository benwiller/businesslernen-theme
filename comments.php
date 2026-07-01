<?php
/**
 * Kommentare Template mit AJAX Support
 */

if (post_password_required()) {
    return;
}

$comment_count = (int) get_comments_number();
$has_comments  = have_comments();
?>

<section id="comments" class="comments-area bl-comments" aria-labelledby="comments-title">
    <ol id="comments-list" class="comment-list" aria-label="<?php esc_attr_e('Kommentare', 'textdomain'); ?>">
        <?php
        if ($has_comments) {
            wp_list_comments([
                'style'        => 'ol',
                'type'         => 'comment',
                'short_ping'   => true,
                'avatar_size'  => 56,
                'callback'     => 'bq_review_comment_callback',
                'end-callback' => 'bq_review_comment_end_callback',
                'max_depth'    => (int) get_option('thread_comments_depth'),
                'reply_text'   => esc_html__('Antworten', 'textdomain'),
            ]);
        }
        ?>
    </ol>

    <?php if (!$has_comments) : ?>
        <div id="comments-empty" class="bl-comments-empty">
            <span class="bl-comments-empty__icon" aria-hidden="true">
                <i class="bi bi-chat-dots"></i>
            </span>

            <h3 class="bl-comments-empty__title">
                <?php esc_html_e('Noch keine Kommentare', 'textdomain'); ?>
            </h3>

            <p class="bl-comments-empty__text">
                <?php esc_html_e('Teile deine Gedanken, stelle eine Frage oder gib Feedback zu diesem Bericht.', 'textdomain'); ?>
            </p>
        </div>
    <?php endif; ?>

    <?php if ($has_comments) : ?>
        <div class="bl-comments-nav">
            <?php
            the_comments_navigation([
                'prev_text' => esc_html__('Ältere Kommentare', 'textdomain'),
                'next_text' => esc_html__('Neuere Kommentare', 'textdomain'),
            ]);
            ?>
        </div>
    <?php endif; ?>

    <?php if (!comments_open() && $comment_count > 0) : ?>
        <p class="no-comments">
            <?php esc_html_e('Kommentare sind geschlossen.', 'textdomain'); ?>
        </p>
    <?php endif; ?>

    <?php if (comments_open()) : ?>

        <div id="ajax-comment-message" class="ajax-comment-message" role="status" aria-live="polite"></div>

        <?php
        $commenter = wp_get_current_commenter();
        $required  = (bool) get_option('require_name_email');

        $required_attr = $required ? ' required aria-required="true"' : '';
        $required_mark = $required ? ' <span aria-hidden="true">*</span>' : '';

        $comment_notes_before = is_user_logged_in()
            ? '<p class="comment-notes">' . esc_html__('Erforderliche Felder sind mit * markiert.', 'textdomain') . '</p>'
            : '<p class="comment-notes">' . esc_html__('Deine E-Mail-Adresse wird nicht veröffentlicht. Erforderliche Felder sind mit * markiert.', 'textdomain') . '</p>';

        $logged_in_as = '';

        if (is_user_logged_in()) {
            $current_user      = wp_get_current_user();
            $current_user_name = $current_user->display_name ? $current_user->display_name : $current_user->user_login;

            $initial = function_exists('mb_substr')
                ? mb_substr($current_user_name, 0, 1)
                : substr($current_user_name, 0, 1);

            $initial = function_exists('mb_strtoupper')
                ? mb_strtoupper($initial)
                : strtoupper($initial);

            $logged_in_as = sprintf(
                '<p class="logged-in-as bl-comment-login">
                    <span class="bl-comment-login__avatar" aria-hidden="true">%1$s</span>
                    <span>%2$s <strong>%3$s</strong>. <a href="%4$s">%5$s</a> <a href="%6$s">%7$s</a></span>
                </p>',
                esc_html($initial),
                esc_html__('Angemeldet als', 'textdomain'),
                esc_html($current_user_name),
                esc_url(admin_url('profile.php')),
                esc_html__('Profil bearbeiten', 'textdomain'),
                esc_url(wp_logout_url(get_permalink())),
                esc_html__('Abmelden?', 'textdomain')
            );
        }

        $fields = [
            'author' =>
                '<p class="comment-form-author">
                    <label for="author">' . esc_html__('Name', 'textdomain') . $required_mark . '</label>
                    <input
                        id="author"
                        name="author"
                        class="form-control"
                        type="text"
                        value="' . esc_attr($commenter['comment_author']) . '"
                        autocomplete="name"' . $required_attr . '
                    >
                </p>',

            'email' =>
                '<p class="comment-form-email">
                    <label for="email">' . esc_html__('E-Mail', 'textdomain') . $required_mark . '</label>
                    <input
                        id="email"
                        name="email"
                        class="form-control"
                        type="email"
                        value="' . esc_attr($commenter['comment_author_email']) . '"
                        autocomplete="email"' . $required_attr . '
                    >
                </p>',

            'url' =>
                '<p class="comment-form-url">
                    <label for="url">' . esc_html__('Website', 'textdomain') . '</label>
                    <input
                        id="url"
                        name="url"
                        class="form-control"
                        type="url"
                        value="' . esc_attr($commenter['comment_author_url']) . '"
                        autocomplete="url"
                    >
                </p>',
        ];

        if (get_option('show_comments_cookies_opt_in')) {
            $fields['cookies'] =
                '<p class="comment-form-cookies-consent">
                    <input
                        id="wp-comment-cookies-consent"
                        name="wp-comment-cookies-consent"
                        type="checkbox"
                        value="yes"
                    >
                    <label for="wp-comment-cookies-consent">
                        ' . esc_html__('Meinen Namen, meine E-Mail-Adresse und meine Website in diesem Browser speichern.', 'textdomain') . '
                    </label>
                </p>';
        }

        comment_form([
            'format'               => 'html5',
            'class_container'      => 'comment-respond bl-comment-respond',
            'class_form'           => 'comment-form ajax-comment-form',
            'title_reply'          => esc_html__('Kommentar schreiben', 'textdomain'),
            'title_reply_to'       => esc_html__('Antwort an %s schreiben', 'textdomain'),
            'cancel_reply_link'    => esc_html__('Antwort abbrechen', 'textdomain'),
            'label_submit'         => esc_html__('Kommentar absenden', 'textdomain'),
            'logged_in_as'         => $logged_in_as,
            'must_log_in'          => sprintf(
                '<p class="must-log-in bl-comment-login-required">%1$s <a href="%2$s">%3$s</a></p>',
                esc_html__('Du musst angemeldet sein, um zu kommentieren.', 'textdomain'),
                esc_url(wp_login_url(get_permalink())),
                esc_html__('Jetzt einloggen', 'textdomain')
            ),
            'comment_notes_before' => $comment_notes_before,
            'comment_notes_after'  => '',
            'title_reply_before'   => '<h3 id="reply-title" class="comment-reply-title bl-comment-form-title">',
            'title_reply_after'    => '</h3>',
            'cancel_reply_before'  => '<small>',
            'cancel_reply_after'   => '</small>',
            'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="%3$s"><i class="bi bi-send" aria-hidden="true"></i><span>%4$s</span></button>',
            'submit_field'         => '<p class="form-submit">%1$s %2$s</p>',
            'class_submit'         => 'btn btn-primary btn-lg px-5',
            'comment_field'        =>
                '<p class="comment-form-comment">
                    <label for="comment">' . esc_html__('Dein Kommentar', 'textdomain') . ' <span aria-hidden="true">*</span></label>
                    <textarea
                        id="comment"
                        name="comment"
                        class="form-control bl-comment-textarea"
                        rows="5"
                        placeholder="' . esc_attr__('Schreibe hier deinen Kommentar...', 'textdomain') . '"
                        required
                        aria-required="true"
                    ></textarea>
                </p>',
            'fields'               => $fields,
        ]);
        ?>

    <?php endif; ?>

</section>