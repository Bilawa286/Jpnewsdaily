<?php
/**
 * JPニュースデイリー 記事詳細テンプレート
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>

<div class="jpnd-container jpnd-single-wrap">
    <?php while ( have_posts() ) : the_post();
        $pid     = get_the_ID();
        $pcat    = jpnd_get_primary_category( $pid );
        $img_url = jpnd_get_post_image_url( $pid, 'jpnd-hero' );
        $c_count = get_comments_number( $pid );
    ?>

    <!-- パンくずリスト -->
    <nav class="jpnd-breadcrumb" aria-label="パンくずリスト">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">トップ</a>
        <span aria-hidden="true">›</span>
        <?php if ( $pcat ) : ?>
            <a href="<?php echo esc_url( get_category_link( $pcat->term_id ) ); ?>"><?php echo esc_html( $pcat->name ); ?></a>
            <span aria-hidden="true">›</span>
        <?php endif; ?>
        <span class="jpnd-breadcrumb-current"><?php echo esc_html( wp_trim_words( get_the_title(), 18, '…' ) ); ?></span>
    </nav>

    <div class="jpnd-main-grid">
        <article class="jpnd-article-main">
            <header class="jpnd-article-header">
                <div class="jpnd-article-badges">
                    <?php if ( $pcat ) : ?>
                        <a href="<?php echo esc_url( get_category_link( $pcat->term_id ) ); ?>" class="jpnd-badge jpnd-badge-navy">
                            <?php echo esc_html( $pcat->name ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( jpnd_is_new_post( $pid ) ) : ?>
                        <span class="jpnd-badge jpnd-badge-new">新着</span>
                    <?php endif; ?>
                </div>

                <h1 class="jpnd-article-title"><?php the_title(); ?></h1>

                <div class="jpnd-article-meta">
                    <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                        配信：<?php echo esc_html( get_the_date( 'Y年n月j日 H:i' ) ); ?>（<?php echo esc_html( jpnd_time_ago( $pid ) ); ?>）
                    </time>
                    <span>・閲覧 <?php echo esc_html( jpnd_format_views( $pid ) ); ?>回</span>
                    <span>・<a href="#comments">コメント <?php echo (int) $c_count; ?>件</a></span>
                </div>

                <div class="jpnd-share-bar">
                    <button type="button" class="jpnd-copy-url-btn" data-copy-url="<?php echo esc_url( get_permalink() ); ?>">
                        この記事のリンクをコピー
                    </button>
                    <a href="#comments" class="jpnd-jump-comment-btn">コメント欄へ移動（<?php echo (int) $c_count; ?>）</a>
                </div>
            </header>

            <figure class="jpnd-article-hero">
                <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php the_title_attribute(); ?>">
            </figure>

            <div class="jpnd-article-content">
                <?php the_content(); ?>
            </div>

            <!-- 関連記事 -->
            <?php
            $rel_args = array(
                'post_type'      => 'post',
                'posts_per_page' => 4,
                'post__not_in'   => array( $pid ),
                'orderby'        => 'date',
                'order'          => 'DESC',
            );
            if ( $pcat ) {
                $rel_args['cat'] = $pcat->term_id;
            }
            $related_q = new WP_Query( $rel_args );
            if ( $related_q->have_posts() ) :
            ?>
            <section class="jpnd-related-section" aria-label="関連記事">
                <h2 class="jpnd-section-title">関連ニュース</h2>
                <div class="jpnd-sub-grid">
                    <?php while ( $related_q->have_posts() ) : $related_q->the_post();
                        $rpid = get_the_ID();
                        $rimg = jpnd_get_post_image_url( $rpid, 'jpnd-card' );
                    ?>
                    <article class="jpnd-card">
                        <a href="<?php the_permalink(); ?>" class="jpnd-card-media">
                            <img src="<?php echo esc_url( $rimg ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                        </a>
                        <div class="jpnd-card-body">
                            <h3 class="jpnd-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                            <div class="jpnd-meta-row">
                                <time class="jpnd-meta-time"><?php echo esc_html( jpnd_time_ago( $rpid ) ); ?></time>
                            </div>
                        </div>
                    </article>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- 読者コメントセクション -->
            <?php
            if ( comments_open() || get_comments_number() ) {
                comments_template();
            }
            ?>
        </article>

        <!-- サイドバー：アクセスランキング -->
        <aside class="jpnd-sidebar-col" aria-label="アクセスランキング">
            <?php
            $side_rank = new WP_Query( array(
                'post_type'      => 'post',
                'posts_per_page' => 6,
                'meta_key'       => '_jpnd_views',
                'orderby'        => 'meta_value_num',
                'order'          => 'DESC',
            ) );
            ?>
            <section class="jpnd-panel">
                <div class="jpnd-panel-head">
                    <h2 class="jpnd-panel-title">アクセスランキング</h2>
                    <span class="jpnd-panel-sub">人気記事</span>
                </div>
                <ol class="jpnd-ranking-list">
                    <?php
                    $rank = 1;
                    while ( $side_rank->have_posts() ) : $side_rank->the_post();
                        $spid = get_the_ID();
                        $simg = jpnd_get_post_image_url( $spid, 'jpnd-thumb' );
                    ?>
                    <li class="jpnd-ranking-item">
                        <a href="<?php the_permalink(); ?>" class="jpnd-ranking-link">
                            <span class="jpnd-rank-num rank-<?php echo (int) $rank; ?>"><?php echo (int) $rank; ?></span>
                            <div class="jpnd-ranking-info">
                                <span class="jpnd-ranking-title"><?php the_title(); ?></span>
                                <span class="jpnd-ranking-meta">閲覧 <?php echo esc_html( jpnd_format_views( $spid ) ); ?>回</span>
                            </div>
                            <div class="jpnd-ranking-thumb">
                                <img src="<?php echo esc_url( $simg ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                            </div>
                        </a>
                    </li>
                    <?php $rank++; endwhile; wp_reset_postdata(); ?>
                </ol>
            </section>
        </aside>
    </div>

    <?php endwhile; ?>
</div>

<?php get_footer(); ?>
