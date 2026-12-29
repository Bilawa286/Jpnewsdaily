<?php
/**
 * JPニュースデイリー - 初期カテゴリー・固定ページ設定スクリプト
 * WP-CLI 経由で初回起動時に一度だけ実行されます（冪等設計）。
 * サンプル記事は投入しません。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( get_option( 'jpnd_seeded_v1' ) ) {
    echo "[seed] すでに初期設定は完了しています。\n";
    return;
}

// WordPress標準の英語サンプル投稿・ページを削除
$default_posts = get_posts( array(
    'post_type'   => array( 'post', 'page' ),
    'post_status' => 'any',
    'numberposts' => -1,
) );
foreach ( $default_posts as $dp ) {
    wp_delete_post( $dp->ID, true );
}

// カテゴリー作成
$categories_def = array(
    'top'           => array( 'name' => '主要',      'desc' => 'いま注目されている主要ニュースをお届けします。' ),
    'domestic'      => array( 'name' => '国内',      'desc' => '日本国内の政治・社会・地域の最新動向。' ),
    'world'         => array( 'name' => '国際',      'desc' => '世界各国の外交・経済・最新トピックス。' ),
    'business'      => array( 'name' => '経済',      'desc' => '株式市場・企業動向・金融政策の最新ニュース。' ),
    'entertainment' => array( 'name' => 'エンタメ',  'desc' => '音楽・映画・アニメ・テレビの最新情報。' ),
    'sports'        => array( 'name' => 'スポーツ',  'desc' => '野球・サッカー・国内外スポーツ速報。' ),
    'tech'          => array( 'name' => 'IT・科学',  'desc' => 'AI・半導体・宇宙・次世代テクノロジー。' ),
    'life'          => array( 'name' => 'ライフ',    'desc' => 'グルメ・観光・暮らしのトレンド情報。' ),
);

$cat_ids = array();
foreach ( $categories_def as $slug => $info ) {
    $existing = get_term_by( 'slug', $slug, 'category' );
    if ( $existing && ! is_wp_error( $existing ) ) {
        $cat_ids[ $slug ] = (int) $existing->term_id;
    } else {
        $created = wp_insert_term( $info['name'], 'category', array(
            'slug'        => $slug,
            'description' => $info['desc'],
        ) );
        if ( ! is_wp_error( $created ) ) {
            $cat_ids[ $slug ] = (int) $created['term_id'];
        }
    }
}

if ( ! empty( $cat_ids['top'] ) ) {
    update_option( 'default_category', $cat_ids['top'] );
}

// サイト紹介ページ（固定ページ）
wp_insert_post( array(
    'post_title'   => 'JPニュースデイリーについて',
    'post_name'    => 'about',
    'post_content' => '<p>JPニュースデイリーは、日本国内および世界の主要ニュースを分かりやすく迅速にお届けする総合ニュースポータルです。主要・国内・国際・経済・エンタメ・スポーツ・IT・科学・ライフの各分野から、いま知っておきたい最新トピックスを毎日更新しています。</p>',
    'post_status'  => 'publish',
    'post_type'    => 'page',
    'post_author'  => 1,
) );

update_option( 'jpnd_seeded_v1', 1 );
echo "[seed] 日本語カテゴリー8件と固定ページの初期設定が完了しました（サンプル記事なし）。\n";
