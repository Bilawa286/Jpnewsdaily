<?php
/**
 * JPニュースデイリー 検索結果テンプレート
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
global $wp_query;
$query_str = get_search_query();
?>

<div class="jpnd-container jpnd-archive-wrap">
    <nav class="jpnd-breadcrumb" aria-label="パンくずリスト">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">トップ</a>
        <span aria-hidden="true">›</span>
        <span class="jpnd-breadcrumb-current">検索結果</span>
    </nav>

    <div class="jpnd-archive-header">
        <h1 class="jpnd-archive-title">「<?php echo esc_html( $query_str ); ?>」の検索結果</h1>
        <p class="jpnd-archive-count"><?php echo (int) $wp_query->found_posts; ?>件のニュースが見つかりました。</p>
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
            <p>「<?php echo esc_html( $query_str ); ?>」に一致するニュースが見つかりませんでした。別のキーワードでお試しください。</p>
            <div class="jpnd-empty-search">
                <?php get_search_form(); ?>
            </div>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="jpnd-btn-primary">トップページへ戻る</a>
        </div>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
