<?php
/**
 * JPニュースデイリー 100%日本語コメントテンプレート
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( post_password_required() ) {
    return;
}

$comment_count = get_comments_number();
$thread_depth  = max( 3, (int) get_option( 'thread_comments_depth' ) );
?>

<section id="comments" class="jpnd-comments-section" aria-label="読者のコメント">
    <div class="jpnd-section-head">
        <h2 class="jpnd-section-title">読者のコメント（<?php echo (int) $comment_count; ?>件）</h2>
    </div>

    <?php if ( have_comments() ) : ?>
        <ol class="jpnd-comment-list">
            <?php
            wp_list_comments( array(
                'style'       => 'ol',
                'short_ping'  => true,
                'avatar_size' => 40,
                'max_depth'   => $thread_depth,
                'callback'    => function( $comment, $args, $depth ) {
                    $comment_id = isset( $comment->comment_ID ) ? (int) $comment->comment_ID : 0;
                    $approved   = ( isset( $comment->comment_approved ) && '1' === (string) $comment->comment_approved );
                    $likes      = ( $approved && $comment_id ) ? jpnd_get_comment_like_count( $comment_id ) : 0;
                    $max_depth  = isset( $args['max_depth'] ) ? (int) $args['max_depth'] : 3;
                    ?>
                    <li <?php comment_class( 'jpnd-comment-item' ); ?> id="comment-<?php comment_ID(); ?>">
                        <div class="jpnd-comment-head">
                            <strong class="jpnd-comment-author"><?php echo esc_html( get_comment_author( $comment ) ); ?></strong>
                            <time class="jpnd-comment-date" datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
                                <?php echo esc_html( get_comment_date( 'Y年n月j日 H:i', $comment ) ); ?>
                            </time>
                        </div>
                        <div class="jpnd-comment-body">
                            <?php if ( '0' === $comment->comment_approved ) : ?>
                                <p class="jpnd-comment-awaiting">このコメントは承認待ちです。</p>
                            <?php endif; ?>
                            <?php comment_text(); ?>
                        </div>
                        <div class="jpnd-comment-actions">
                            <?php if ( $approved && $comment_id ) : ?>
                                <button type="button" class="jpnd-like-btn" data-comment-id="<?php echo (int) $comment_id; ?>" aria-pressed="false">
                                    👍 いいね <span class="jpnd-like-count"><?php echo (int) $likes; ?></span>
                                </button>
                            <?php endif; ?>
                            <?php
                            comment_reply_link(
                                array_merge(
                                    is_array( $args ) ? $args : array(),
                                    array(
                                        'reply_text'    => '返信',
                                        'reply_to_text' => '「%s」に返信する',
                                        'depth'         => (int) $depth,
                                        'max_depth'  => $max_depth,
                                        'before'     => '',
                                        'after'      => '',
                                    )
                                )
                            );
                            ?>
                        </div>
                    <?php
                },
            ) );
            ?>
        </ol>
    <?php else : ?>
        <p class="jpnd-no-comments">まだコメントはありません。最初のコメントを投稿してみましょう。</p>
    <?php endif; ?>

    <?php if ( comments_open() ) : ?>
        <div class="jpnd-comment-form-wrap">
            <?php
            comment_form( array(
                'title_reply'          => 'コメントを投稿する',
                'title_reply_to'       => '「%s」に返信する',
                'title_reply_before'   => '<h3 id="reply-title" class="jpnd-comment-form-title">',
                'title_reply_after'    => '</h3>',
                'comment_notes_before' => '<p class="jpnd-comment-notes">メールアドレスが公開されることはありません。必須項目をご入力ください。</p>',
                'comment_notes_after'  => '',
                'label_submit'         => 'コメントを送信する',
                'class_submit'         => 'jpnd-btn-primary',
                'cancel_reply_link'    => 'キャンセル',
                'comment_field'        => '<div class="jpnd-form-group"><label for="comment">コメント内容（必須）</label><textarea id="comment" name="comment" rows="4" required placeholder="この記事へのご意見や感想をご記入ください..."></textarea></div>',
                'fields'               => array(
                    'author' => '<div class="jpnd-form-row"><div class="jpnd-form-group"><label for="author">お名前（必須）</label><input id="author" name="author" type="text" required placeholder="例：東京在住の読者"></div>',
                    'email'  => '<div class="jpnd-form-group"><label for="email">メールアドレス（必須・非公開）</label><input id="email" name="email" type="email" required placeholder="メールアドレスを入力"></div></div>',
                ),
            ) );
            ?>
        </div>
    <?php else : ?>
        <p class="jpnd-no-comments">この記事へのコメント受付は終了しました。</p>
    <?php endif; ?>
</section>
