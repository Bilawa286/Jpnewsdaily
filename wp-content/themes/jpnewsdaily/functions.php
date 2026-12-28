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
        '1.0.0'
    );

    wp_enqueue_script(
        'jpnd-main-js',
        get_template_directory_uri() . '/assets/js/main.js',
        array(),
        '1.0.0',
        true
    );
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
    $defaults['cancel_reply_link']    = '返信をキャンセル';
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
