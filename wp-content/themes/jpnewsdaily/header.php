<?php
/**
 * JPニュースデイリー 共通ヘッダー
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$nav_cats      = jpnd_get_nav_categories();
$current_cat   = is_category() ? get_queried_object() : null;
$breaking_news = new WP_Query( array(
    'post_type'      => 'post',
    'posts_per_page' => 6,
    'meta_key'       => '_jpnd_breaking',
    'meta_value'     => '1',
    'orderby'        => 'date',
    'order'          => 'DESC',
) );
if ( ! $breaking_news->have_posts() ) {
    $breaking_news = new WP_Query( array(
        'post_type'      => 'post',
        'posts_per_page' => 6,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ) );
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="jpnd-header">
    <!-- トップユーティリティバー -->
    <div class="jpnd-topbar">
        <div class="jpnd-container jpnd-topbar-inner">
            <div class="jpnd-topbar-date">
                <span class="jpnd-live-dot" aria-hidden="true"></span>
                <span><?php echo esc_html( jpnd_get_jst_today() ); ?>（日本標準時）</span>
            </div>
            <div class="jpnd-topbar-tagline">日本の最新ニュースをリアルタイムでお届け</div>
        </div>
    </div>

    <!-- ブランドロゴ＆検索バー -->
    <div class="jpnd-header-main">
        <div class="jpnd-container jpnd-header-main-inner">
            <div class="jpnd-brand-wrap">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="jpnd-brand" aria-label="JPニュースデイリー トップページへ">
                    <span class="jpnd-brand-mark" aria-hidden="true">JP</span>
                    <span class="jpnd-brand-text">
                        <span class="jpnd-brand-name">JPニュースデイリー</span>
                        <span class="jpnd-brand-sub">総合ニュースポータル</span>
                    </span>
                </a>
                <button type="button" class="jpnd-mobile-menu-btn" id="jpndMenuToggle" aria-expanded="false" aria-controls="jpndCategoryNav" aria-label="メニューを開く">
                    <span>メニュー</span>
                </button>
            </div>

            <div class="jpnd-header-search">
                <?php get_search_form(); ?>
            </div>
        </div>
    </div>

    <!-- カテゴリーナビゲーションバー -->
    <nav class="jpnd-catnav" id="jpndCategoryNav" aria-label="ニュースカテゴリー">
        <div class="jpnd-container">
            <ul class="jpnd-catnav-list">
                <li>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="jpnd-catnav-link <?php echo ( is_front_page() || is_home() ) ? 'is-active' : ''; ?>">
                        トップ
                    </a>
                </li>
                <?php foreach ( $nav_cats as $cat ) : ?>
                    <?php $is_active = ( $current_cat && (int) $current_cat->term_id === (int) $cat->term_id ); ?>
                    <li>
                        <a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="jpnd-catnav-link <?php echo $is_active ? 'is-active' : ''; ?>">
                            <?php echo esc_html( $cat->name ); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>

    <!-- 速報スクロールティッカー -->
    <?php if ( $breaking_news->have_posts() ) : ?>
    <div class="jpnd-ticker" role="region" aria-label="速報ニュース">
        <div class="jpnd-container jpnd-ticker-inner">
            <span class="jpnd-ticker-badge">速報</span>
            <div class="jpnd-ticker-viewport">
                <div class="jpnd-ticker-track">
                    <?php
                    $ticker_items = array();
                    while ( $breaking_news->have_posts() ) :
                        $breaking_news->the_post();
                        $ticker_items[] = array(
                            'url'   => get_permalink(),
                            'title' => get_the_title(),
                            'time'  => jpnd_time_ago( get_the_ID() ),
                        );
                    endwhile;
                    wp_reset_postdata();

                    // シームレスループ用に2周出力
                    for ( $loop = 0; $loop < 2; $loop++ ) :
                        foreach ( $ticker_items as $item ) :
                    ?>
                        <a href="<?php echo esc_url( $item['url'] ); ?>" class="jpnd-ticker-item">
                            <span class="jpnd-ticker-time"><?php echo esc_html( $item['time'] ); ?></span>
                            <span class="jpnd-ticker-title"><?php echo esc_html( $item['title'] ); ?></span>
                        </a>
                    <?php
                        endforeach;
                    endfor;
                    ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</header>

<main class="jpnd-main" id="main-content">
