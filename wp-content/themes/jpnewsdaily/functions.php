<?php
/**
 * JPニュースデイリー テーマ機能定義
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * テーマ基本機能の有効化
 */
function jpnd_theme_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ) );

    add_image_size( 'jpnd-hero', 1200, 720, true );
    add_image_size( 'jpnd-card', 640, 400, true );
    add_image_size( 'jpnd-thumb', 240, 160, true );

    register_nav_menus( array(
        'primary' => 'メインナビゲーション',
        'footer'  => 'フッターナビゲーション',
    ) );
}
add_action( 'after_setup_theme', 'jpnd_theme_setup' );

/**
 * スタイルシート・フォント・JavaScriptの読み込み
 */
function jpnd_enqueue_assets() {
    wp_enqueue_style(
        'jpnd-google-fonts',
        'https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700;800;900&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'jpnd-theme-style',
        get_template_directory_uri() . '/assets/css/theme.css',
        array( 'jpnd-google-fonts' ),
        '1.1.0'
    );

    wp_enqueue_script(
        'jpnd-main-js',
        get_template_directory_uri() . '/assets/js/main.js',
        array(),
        '1.1.0',
        true
    );

    if ( is_singular( 'post' ) ) {
        wp_enqueue_script(
            'jpnd-single-js',
            get_template_directory_uri() . '/assets/js/single.js',
            array(),
            '1.1.0',
            true
        );
        wp_localize_script(
            'jpnd-single-js',
            'jpndSingle',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            )
        );
    }

    if ( is_singular() && comments_open() ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'jpnd_enqueue_assets' );

/**
 * 日本標準時（JST）の日本語日付文字列を返す
 */
function jpnd_get_jst_today() {
    $weekdays = array( '日', '月', '火', '水', '木', '金', '土' );
    $ts       = current_time( 'timestamp' );
    $w        = $weekdays[ (int) date( 'w', $ts ) ];
    return date( 'Y年n月j日', $ts ) . '（' . $w . '）';
}

/**
 * 相対時間（例: 18分前 / 2時間前 / 12/28 14:30）を日本語で返す
 */
function jpnd_time_ago( $post_id = null ) {
    $post_ts = get_post_time( 'U', false, $post_id );
    $now_ts  = current_time( 'timestamp' );
    $diff    = max( 0, $now_ts - $post_ts );

    if ( $diff < 60 ) {
        return 'たった今';
    }
    if ( $diff < 3600 ) {
        return floor( $diff / 60 ) . '分前';
    }
    if ( $diff < 86400 ) {
        return floor( $diff / 3600 ) . '時間前';
    }
    return get_the_date( 'n/j H:i', $post_id );
}

/**
 * 24時間以内の新着記事かどうか判定
 */
function jpnd_is_new_post( $post_id = null ) {
    $post_ts = get_post_time( 'U', false, $post_id );
    $now_ts  = current_time( 'timestamp' );
    return ( $now_ts - $post_ts ) < ( 24 * 3600 );
}

/**
 * 記事のサムネイルURLを安全に取得（メディアライブラリ未設定時はローカル画像へフォールバック）
 */
function jpnd_get_post_image_url( $post_id, $size = 'jpnd-card' ) {
    if ( has_post_thumbnail( $post_id ) ) {
        $url = get_the_post_thumbnail_url( $post_id, $size );
        if ( $url ) {
            return $url;
        }
    }
    $fallback = get_post_meta( $post_id, '_jpnd_fallback_img', true );
    if ( $fallback ) {
        return get_template_directory_uri() . '/assets/images/' . sanitize_file_name( $fallback );
    }
    return get_template_directory_uri() . '/assets/images/news-01.jpg';
}

/**
 * 記事の主要カテゴリー（最初に見つかったカテゴリー）を取得
 */
function jpnd_get_primary_category( $post_id = null ) {
    $cats = get_the_category( $post_id );
    if ( empty( $cats ) ) {
        return null;
    }
    // 「主要」以外の具体的な分野があればそちらを優先表示
    foreach ( $cats as $c ) {
        if ( $c->slug !== 'top' ) {
            return $c;
        }
    }
    return $cats[0];
}

/**
 * 記事閲覧数をカウントアップ
 */
function jpnd_track_post_views() {
    if ( is_singular( 'post' ) && ! is_admin() ) {
        $post_id = get_queried_object_id();
        if ( $post_id ) {
            $views = (int) get_post_meta( $post_id, '_jpnd_views', true );
            update_post_meta( $post_id, '_jpnd_views', $views + 1 );
        }
    }
}
add_action( 'wp_head', 'jpnd_track_post_views' );

/**
 * 閲覧数を読みやすくフォーマット
 */
function jpnd_format_views( $post_id ) {
    $views = (int) get_post_meta( $post_id, '_jpnd_views', true );
    if ( $views <= 0 ) {
        $views = 120;
    }
    return number_format_i18n( $views );
}

/**
 * ナビゲーション用の公式カテゴリーリストを取得
 */
function jpnd_get_nav_categories() {
    $slugs = array( 'top', 'domestic', 'world', 'business', 'entertainment', 'sports', 'tech', 'life' );
    $items = array();
    foreach ( $slugs as $slug ) {
        $term = get_term_by( 'slug', $slug, 'category' );
        if ( $term && ! is_wp_error( $term ) ) {
            $items[] = $term;
        }
    }
    return $items;
}

/**
 * HTML lang属性を常に ja に固定
 */
function jpnd_language_attributes( $output ) {
    return 'lang="ja"';
}
add_filter( 'language_attributes', 'jpnd_language_attributes' );

/**
 * 抜粋の末尾を日本語の三点リーダーに統一
 */
function jpnd_excerpt_more( $more ) {
    return '…';
}
add_filter( 'excerpt_more', 'jpnd_excerpt_more' );

/**
 * 検索フォームのデフォルトHTMLを100%日本語化
 */
function jpnd_custom_search_form( $form ) {
    $query = get_search_query();
    return '<form role="search" method="get" class="jpnd-search-form" action="' . esc_url( home_url( '/' ) ) . '">'
        . '<label class="screen-reader-text" for="jpnd-s">ニュースを検索</label>'
        . '<input id="jpnd-s" type="search" class="jpnd-search-input" placeholder="ニュースを検索..." value="' . esc_attr( $query ) . '" name="s" required>'
        . '<button type="submit" class="jpnd-search-btn" aria-label="検索を実行">検索</button>'
        . '</form>';
}
add_filter( 'get_search_form', 'jpnd_custom_search_form' );

/**
 * コメントフォームのCookie保存チェックボックスを日本語化し、英語の既定文言を出さない
 */
function jpnd_comment_form_defaults( $defaults ) {
    $defaults['comment_notes_before'] = '<p class="jpnd-comment-notes">メールアドレスが公開されることはありません。必須項目をご入力ください。</p>';
    $defaults['comment_notes_after']  = '';
    $defaults['label_submit']         = 'コメントを送信する';
    $defaults['title_reply']          = 'コメントを投稿する';
    $defaults['title_reply_to']       = '「%s」に返信する';
    $defaults['cancel_reply_link']    = 'キャンセル';
    return $defaults;
}
add_filter( 'comment_form_defaults', 'jpnd_comment_form_defaults' );

function jpnd_comment_form_fields( $fields ) {
    if ( isset( $fields['cookies'] ) ) {
        $fields['cookies'] = '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"> <label for="wp-comment-cookies-consent">次回のコメントで使用するため、ブラウザーに名前とメールアドレスを保存する。</label></p>';
    }
    if ( isset( $fields['url'] ) ) {
        unset( $fields['url'] );
    }
    return $fields;
}
add_filter( 'comment_form_default_fields', 'jpnd_comment_form_fields' );

/**
 * ページ送りの読み上げ見出しを日本語化
 */
function jpnd_pagination_args( $args ) {
    $args['screen_reader_text'] = 'ページ送り';
    $args['aria_label'] = 'ページ送り';
    return $args;
}
add_filter( 'navigation_markup_template', function( $template, $class ) {
    return str_replace( 'Posts navigation', 'ページ送り', $template );
}, 10, 2 );

/**
 * スレッドコメントを常に有効化し、深さは3以上にする
 */
function jpnd_force_thread_comments() {
    return 1;
}
add_filter( 'option_thread_comments', 'jpnd_force_thread_comments' );

function jpnd_thread_comments_depth( $depth ) {
    return max( 3, (int) $depth );
}
add_filter( 'option_thread_comments_depth', 'jpnd_thread_comments_depth' );

/**
 * 記事の共有バー（上部・本文末で共用）
 */
function jpnd_render_share_bar( $post_id = null, $comment_count = null, $extra_class = '' ) {
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    if ( $post_id <= 0 ) {
        return;
    }

    $permalink = get_permalink( $post_id );
    $title     = get_the_title( $post_id );
    if ( ! is_string( $permalink ) || $permalink === '' ) {
        return;
    }
    if ( ! is_string( $title ) ) {
        $title = '';
    }
    if ( $comment_count === null ) {
        $comment_count = (int) get_comments_number( $post_id );
    }

    $encoded_url   = rawurlencode( $permalink );
    $encoded_title = rawurlencode( $title );
    $encoded_wa    = rawurlencode( trim( $title . ' ' . $permalink ) );

    $line_url   = 'https://social-plugins.line.me/lineit/share?url=' . $encoded_url;
    $x_url      = 'https://x.com/intent/post?url=' . $encoded_url . '&text=' . $encoded_title;
    $fb_url     = 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url;
    $hatena_url = 'https://b.hatena.ne.jp/add?mode=confirm&url=' . $encoded_url;
    $wa_url     = 'https://wa.me/?text=' . $encoded_wa;

    $class = 'jpnd-share-bar';
    if ( is_string( $extra_class ) && $extra_class !== '' ) {
        $class .= ' ' . sanitize_html_class( $extra_class );
    }
    ?>
    <div class="<?php echo esc_attr( $class ); ?>">
        <button type="button" class="jpnd-copy-url-btn" data-copy-url="<?php echo esc_url( $permalink ); ?>">
            この記事のリンクをコピー
        </button>
        <a href="#comments" class="jpnd-jump-comment-btn">コメント欄へ移動（<?php echo (int) $comment_count; ?>）</a>
        <a class="jpnd-share-btn jpnd-share-line" href="<?php echo esc_url( $line_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
            <svg class="jpnd-share-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 3C6.5 3 2 6.7 2 11.2c0 4 3.6 7.4 8.4 8.1.3.1.8.2.9.5.1.3.1.7 0 1l-.2 1.1c0 .3-.2 1.2 1.1.6 1.3-.5 6.9-4.1 9.4-7C23.3 13.8 22 12.6 22 11.2 22 6.7 17.5 3 12 3z"/></svg>
            LINEで送る
        </a>
        <a class="jpnd-share-btn jpnd-share-x" href="<?php echo esc_url( $x_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
            <svg class="jpnd-share-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4 4h4.2l4 5.5L16.8 4H20l-6.3 7.3L20.2 20H16l-4.4-6-5 6H4.2l6.7-7.8L4 4z"/></svg>
            Xでポスト
        </a>
        <a class="jpnd-share-btn jpnd-share-facebook" href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
            <svg class="jpnd-share-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M14 9h3V6h-3c-2.2 0-4 1.8-4 4v2H8v3h2v7h3v-7h2.6l.4-3H13v-2c0-.6.4-1 1-1z"/></svg>
            Facebookでシェア
        </a>
        <a class="jpnd-share-btn jpnd-share-hatena" href="<?php echo esc_url( $hatena_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
            <svg class="jpnd-share-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 4h5.2c2.6 0 4.3 1.4 4.3 3.6 0 1.5-.8 2.6-2.1 3.1 1.7.5 2.8 1.8 2.8 3.6 0 2.5-1.9 4.2-4.8 4.2H7V4zm3.1 5.6h1.8c1.1 0 1.7-.5 1.7-1.4s-.6-1.4-1.7-1.4h-1.8v2.8zm0 6.2h2.1c1.2 0 1.9-.6 1.9-1.6s-.7-1.6-1.9-1.6h-2.1v3.2zM17.8 18.2a1.6 1.6 0 1 1 0 3.2 1.6 1.6 0 0 1 0-3.2z"/></svg>
            はてブ
        </a>
        <a class="jpnd-share-btn jpnd-share-whatsapp" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
            <svg class="jpnd-share-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 3.2A8.7 8.7 0 0 0 4.4 16.3L3.2 20.8l4.6-1.2A8.7 8.7 0 1 0 12 3.2zm0 15.8c-1.4 0-2.7-.4-3.8-1l-.3-.2-2.7.7.7-2.6-.2-.3A7.1 7.1 0 1 1 12 19zm4-5.3c-.2-.1-1.3-.6-1.5-.7-.2-.1-.4-.1-.5.1l-.7.9c-.1.1-.3.2-.5.1-1.4-.7-2.3-1.2-3.2-2.8-.2-.3.2-.3.6-1.1.1-.1 0-.3 0-.4l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 1.9s.8 2.2.9 2.3c.1.2 1.6 2.5 3.9 3.4 1.5.6 1.8.5 2.1.5.3 0 1.3-.5 1.5-1.1.2-.5.2-1 .1-1.1z"/></svg>
            WhatsAppで送る
        </a>
    </div>
    <?php
}

/**
 * コメントのいいね数を取得
 */
function jpnd_get_comment_like_count( $comment_id ) {
    return max( 0, (int) get_comment_meta( (int) $comment_id, 'jpnd_likes', true ) );
}

/**
 * リクエスト元IP（プロキシ経由も考慮）
 */
function jpnd_get_request_ip() {
    $candidates = array();
    if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
        $candidates[] = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
        $parts        = explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'] );
        $candidates[] = trim( $parts[0] );
    }
    if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
        $candidates[] = (string) $_SERVER['REMOTE_ADDR'];
    }
    foreach ( $candidates as $ip ) {
        $ip = sanitize_text_field( wp_unslash( $ip ) );
        if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            return $ip;
        }
    }
    return '0.0.0.0';
}

/**
 * 表示中コメントの最新いいね数を一括取得（ページキャッシュ対策）
 */
function jpnd_ajax_comment_likes() {
    $raw = isset( $_REQUEST['comment_ids'] ) ? wp_unslash( $_REQUEST['comment_ids'] ) : '';
    if ( is_array( $raw ) ) {
        $ids = $raw;
    } else {
        $ids = preg_split( '/[,\s]+/', (string) $raw );
    }
    if ( ! is_array( $ids ) ) {
        $ids = array();
    }

    $ids    = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 100 );
    $counts = array();
    foreach ( $ids as $id ) {
        $comment = get_comment( $id );
        if ( $comment && '1' === (string) $comment->comment_approved ) {
            $counts[ (string) $id ] = jpnd_get_comment_like_count( $id );
        }
    }

    wp_send_json_success( array( 'counts' => $counts ) );
}
add_action( 'wp_ajax_jpnd_comment_likes', 'jpnd_ajax_comment_likes' );
add_action( 'wp_ajax_nopriv_jpnd_comment_likes', 'jpnd_ajax_comment_likes' );

/**
 * コメントいいねを1加算。
 * フルページキャッシュで nonce が古くなり得るため、この加算では nonce を必須にせず
 * 承認済みコメント・IPハッシュによる24時間スロットルで制限する。
 */
function jpnd_ajax_comment_like() {
    $comment_id = isset( $_REQUEST['comment_id'] ) ? absint( wp_unslash( $_REQUEST['comment_id'] ) ) : 0;
    if ( $comment_id <= 0 ) {
        wp_send_json_error( array( 'message' => 'コメントが見つかりません。' ), 400 );
    }

    $comment = get_comment( $comment_id );
    if ( ! $comment || '1' !== (string) $comment->comment_approved ) {
        wp_send_json_error( array( 'message' => 'このコメントにはいいねできません。' ), 403 );
    }

    $current      = jpnd_get_comment_like_count( $comment_id );
    $ip_hash      = hash( 'sha256', jpnd_get_request_ip() . '|' . wp_salt( 'nonce' ) );
    $throttle_key = 'jpnd_clike_' . md5( $ip_hash . '|' . $comment_id );

    if ( get_transient( $throttle_key ) ) {
        wp_send_json_success(
            array(
                'comment_id' => $comment_id,
                'likes'      => $current,
                'already'    => true,
            )
        );
    }

    $new_count = $current + 1;
    update_comment_meta( $comment_id, 'jpnd_likes', $new_count );
    set_transient( $throttle_key, 1, DAY_IN_SECONDS );

    wp_send_json_success(
        array(
            'comment_id' => $comment_id,
            'likes'      => $new_count,
            'already'    => false,
        )
    );
}
add_action( 'wp_ajax_jpnd_comment_like', 'jpnd_ajax_comment_like' );
add_action( 'wp_ajax_nopriv_jpnd_comment_like', 'jpnd_ajax_comment_like' );
