<?php
/**
 * JPニュースデイリー 汎用一覧テンプレート
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>
<div class="jpnd-container jpnd-archive-wrap">
    <div class="jpnd-archive-header">
        <h1 class="jpnd-archive-title">最新ニュース一覧</h1>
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
                    <p class="jpnd-card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 40, '…' ) ); ?></p>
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
            <p>現在表示できるニュース記事がありません。</p>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="jpnd-btn-primary">トップページへ戻る</a>
        </div>
    <?php endif; ?>
</div>
<?php get_footer(); ?>
