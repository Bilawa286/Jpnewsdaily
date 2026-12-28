<?php
/**
 * JPニュースデイリー 固定ページテンプレート
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>
<div class="jpnd-container jpnd-page-wrap">
    <?php while ( have_posts() ) : the_post(); ?>
        <nav class="jpnd-breadcrumb" aria-label="パンくずリスト">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">トップ</a>
            <span aria-hidden="true">›</span>
            <span class="jpnd-breadcrumb-current"><?php the_title(); ?></span>
        </nav>
        <article class="jpnd-page-card">
            <h1 class="jpnd-article-title"><?php the_title(); ?></h1>
            <div class="jpnd-article-content">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</div>
<?php get_footer(); ?>
