<?php
/**
 * JPニュースデイリー カテゴリー・アーカイブ一覧テンプレート
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

if ( is_category() ) {
    $archive_title = single_cat_title( '', false ) . 'のニュース';
    $archive_desc  = category_description();
} elseif ( is_tag() ) {
    $archive_title = 'タグ「' . single_tag_title( '', false ) . '」のニュース';
    $archive_desc  = tag_description();
} elseif ( is_date() ) {
    $archive_title = get_the_date( 'Y年n月' ) . 'のニュース';
    $archive_desc  = '';
} else {
    $archive_title = 'ニュース一覧';
    $archive_desc  = '';
}
?>

<div class="jpnd-container jpnd-archive-wrap">
    <nav class="jpnd-breadcrumb" aria-label="パンくずリスト">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">トップ</a>
        <span aria-hidden="true">›</span>
        <span class="jpnd-breadcrumb-current"><?php echo esc_html( $archive_title ); ?></span>
    </nav>

    <div class="jpnd-archive-header">
        <h1 class="jpnd-archive-title"><?php echo esc_html( $archive_title ); ?></h1>
        <?php if ( ! empty( $archive_desc ) ) : ?>
            <div class="jpnd-archive-desc"><?php echo wp_kses_post( $archive_desc ); ?></div>
        <?php endif; ?>
    </div>

    <?php if ( have_posts() ) : ?>
        <div class="jpnd-archive-grid">
            <?php while ( have_posts() ) : the_post();
                $pid     = get_the_ID();
                $pcat    = jpnd_get_primary_category( $pid );
                $img_url = jpnd_get_post_image_url( $pid, 'jpnd-card' );
            ?>
            <article class="jpnd-card">
                <a href="<?php the_permalink(); ?>" class="jpnd-card-media">
                    <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                    <?php if ( $pcat ) : ?>
                        <span class="jpnd-card-cat"><?php echo esc_html( $pcat->name ); ?></span>
                    <?php endif; ?>
                </a>
                <div class="jpnd-card-body">
                    <h2 class="jpnd-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <p class="jpnd-card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 42, '…' ) ); ?></p>
                    <div class="jpnd-meta-row">
                        <time class="jpnd-meta-time"><?php echo esc_html( jpnd_time_ago( $pid ) ); ?></time>
                        <span class="jpnd-comment-pill">💬 <?php echo (int) get_comments_number( $pid ); ?></span>
                    </div>
                </div>
            </article>
            <?php endwhile; ?>
        </div>

        <nav class="jpnd-pagination" aria-label="ページ送り">
            <?php
            the_posts_pagination( array(
                'mid_size'  => 2,
                'prev_text' => '‹ 前へ',
                'next_text' => '次へ ›',
            ) );
            ?>
        </nav>
    <?php else : ?>
        <div class="jpnd-empty-box">
            <p>このカテゴリーにはまだ記事がありません。</p>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="jpnd-btn-primary">トップページへ戻る</a>
        </div>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
