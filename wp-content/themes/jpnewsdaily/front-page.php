<?php
/**
 * JPニュースデイリー トップページ（Yahoo!ニュース風・モダン3カラム＆カテゴリー構成）
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

// 1. ヒーローカルーセル用（注目記事4件）
$hero_query = new WP_Query( array(
    'post_type'      => 'post',
    'posts_per_page' => 4,
    'meta_key'       => '_jpnd_featured',
    'meta_value'     => '1',
    'orderby'        => 'date',
    'order'          => 'DESC',
) );
if ( ! $hero_query->have_posts() ) {
    $hero_query = new WP_Query( array(
        'post_type'      => 'post',
        'posts_per_page' => 4,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ) );
}

$hero_posts = array();
while ( $hero_query->have_posts() ) {
    $hero_query->the_post();
    $hero_posts[] = get_post();
}
wp_reset_postdata();

$hero_ids = wp_list_pluck( $hero_posts, 'ID' );

// 2. サブ注目カード（ヒーロー以外の最新4件）
$sub_query = new WP_Query( array(
    'post_type'      => 'post',
    'posts_per_page' => 4,
    'post__not_in'   => $hero_ids,
    'orderby'        => 'date',
    'order'          => 'DESC',
) );

// 3. 右カラム「主要トピックス」（最新8件）
$topics_query = new WP_Query( array(
    'post_type'      => 'post',
    'posts_per_page' => 8,
    'orderby'        => 'date',
    'order'          => 'DESC',
) );

// 4. 右カラム「アクセスランキング」（閲覧数順6件）
$ranking_query = new WP_Query( array(
    'post_type'      => 'post',
    'posts_per_page' => 6,
    'meta_key'       => '_jpnd_views',
    'orderby'        => 'meta_value_num',
    'order'          => 'DESC',
) );

// 5. 注目の読者コメント（最新3件）
$recent_comments = get_comments( array(
    'number'  => 3,
    'status'  => 'approve',
    'orderby' => 'comment_date',
    'order'   => 'DESC',
) );

// 6. フォトギャラリー（最新8件）
$gallery_query = new WP_Query( array(
    'post_type'      => 'post',
    'posts_per_page' => 8,
    'orderby'        => 'date',
    'order'          => 'DESC',
) );
?>

<div class="jpnd-container jpnd-front-wrap">

    <!-- メインコンテンツグリッド（左/中央：注目記事＋サブカード ／ 右：主要トピックス＋ランキング） -->
    <div class="jpnd-main-grid">

        <!-- 左・中央カラム：特大フィーチャー記事＆動くカルーセル -->
        <section class="jpnd-featured-col" aria-label="注目ニュース">
            <?php if ( ! empty( $hero_posts ) ) : ?>
            <div class="jpnd-hero-carousel" id="jpndHeroCarousel" data-autoplay="5500">
                <div class="jpnd-hero-slides">
                    <?php foreach ( $hero_posts as $index => $hpost ) :
                        $pid      = $hpost->ID;
                        $pcat     = jpnd_get_primary_category( $pid );
                        $img_url  = jpnd_get_post_image_url( $pid, 'jpnd-hero' );
                        $c_count  = get_comments_number( $pid );
                        $excerpt  = has_excerpt( $pid ) ? get_the_excerpt( $pid ) : wp_trim_words( wp_strip_all_tags( $hpost->post_content ), 56, '…' );
                    ?>
                    <article class="jpnd-hero-slide <?php echo $index === 0 ? 'is-active' : ''; ?>" data-slide="<?php echo (int) $index; ?>">
                        <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" class="jpnd-hero-media-link">
                            <div class="jpnd-hero-media">
                                <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( get_the_title( $pid ) ); ?>" class="jpnd-hero-img">
                                <div class="jpnd-hero-overlay"></div>
                                <div class="jpnd-hero-badges">
                                    <span class="jpnd-badge jpnd-badge-crimson">注目</span>
                                    <?php if ( $pcat ) : ?>
                                        <span class="jpnd-badge jpnd-badge-navy"><?php echo esc_html( $pcat->name ); ?></span>
                                    <?php endif; ?>
                                    <?php if ( jpnd_is_new_post( $pid ) ) : ?>
                                        <span class="jpnd-badge jpnd-badge-new">新着</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                        <div class="jpnd-hero-body">
                            <div class="jpnd-meta-row">
                                <time class="jpnd-meta-time" datetime="<?php echo esc_attr( get_the_date( 'c', $pid ) ); ?>">
                                    <?php echo esc_html( jpnd_time_ago( $pid ) ); ?>
                                </time>
                                <span class="jpnd-meta-sep">・</span>
                                <span class="jpnd-meta-comments">コメント <?php echo (int) $c_count; ?>件</span>
                            </div>
                            <?php if ( $index === 0 ) : ?>
                            <h1 class="jpnd-hero-title">
                                <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>">
                                    <?php echo esc_html( get_the_title( $pid ) ); ?>
                                </a>
                            </h1>
                            <?php else : ?>
                            <h2 class="jpnd-hero-title">
                                <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>">
                                    <?php echo esc_html( get_the_title( $pid ) ); ?>
                                </a>
                            </h2>
                            <?php endif; ?>
                            <p class="jpnd-hero-excerpt"><?php echo esc_html( $excerpt ); ?></p>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <!-- カルーセル操作ボタン＆インジケーター -->
                <div class="jpnd-hero-controls">
                    <div class="jpnd-hero-dots" role="tablist" aria-label="注目記事スライド切替">
                        <?php foreach ( $hero_posts as $index => $hpost ) : ?>
                            <button type="button"
                                class="jpnd-hero-dot <?php echo $index === 0 ? 'is-active' : ''; ?>"
                                data-slide-to="<?php echo (int) $index; ?>"
                                aria-label="スライド <?php echo (int) ( $index + 1 ); ?> へ移動"
                                aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="jpnd-hero-arrows">
                        <button type="button" class="jpnd-arrow-btn" data-hero-prev aria-label="前の記事へ">‹ 前へ</button>
                        <button type="button" class="jpnd-arrow-btn" data-hero-next aria-label="次の記事へ">次へ ›</button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- サブ注目ニュースカード（2列×2段） -->
            <div class="jpnd-section-head">
                <h2 class="jpnd-section-title">ピックアップニュース</h2>
            </div>
            <div class="jpnd-sub-grid">
                <?php
                while ( $sub_query->have_posts() ) :
                    $sub_query->the_post();
                    $pid     = get_the_ID();
                    $pcat    = jpnd_get_primary_category( $pid );
                    $img_url = jpnd_get_post_image_url( $pid, 'jpnd-card' );
                    $c_count = get_comments_number( $pid );
                ?>
                <article class="jpnd-card">
                    <a href="<?php the_permalink(); ?>" class="jpnd-card-media">
                        <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                        <?php if ( $pcat ) : ?>
                            <span class="jpnd-card-cat"><?php echo esc_html( $pcat->name ); ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="jpnd-card-body">
                        <h3 class="jpnd-card-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <div class="jpnd-meta-row">
                            <time class="jpnd-meta-time" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                                <?php echo esc_html( jpnd_time_ago( $pid ) ); ?>
                            </time>
                            <?php if ( $c_count > 0 ) : ?>
                                <span class="jpnd-comment-pill">💬 <?php echo (int) $c_count; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
        </section>

        <!-- 右カラム：主要トピックス（Yahoo!ニュース風）＋アクセスランキング＋注目コメント -->
        <aside class="jpnd-sidebar-col" aria-label="主要トピックスとランキング">

            <!-- 主要トピックス -->
            <section class="jpnd-panel">
                <div class="jpnd-panel-head">
                    <h2 class="jpnd-panel-title">主要トピックス</h2>
                    <span class="jpnd-panel-sub">最新一覧</span>
                </div>
                <ul class="jpnd-topics-list">
                    <?php
                    while ( $topics_query->have_posts() ) :
                        $topics_query->the_post();
                        $pid     = get_the_ID();
                        $c_count = get_comments_number( $pid );
                        $is_new  = jpnd_is_new_post( $pid );
                    ?>
                    <li class="jpnd-topic-item">
                        <a href="<?php the_permalink(); ?>" class="jpnd-topic-link">
                            <span class="jpnd-topic-title"><?php the_title(); ?></span>
                            <span class="jpnd-topic-meta">
                                <?php if ( $is_new ) : ?>
                                    <span class="jpnd-new-tag">新着</span>
                                <?php endif; ?>
                                <span class="jpnd-topic-time"><?php echo esc_html( jpnd_time_ago( $pid ) ); ?></span>
                                <span class="jpnd-topic-comments">💬 <?php echo (int) $c_count; ?>件</span>
                            </span>
                        </a>
                    </li>
                    <?php endwhile; wp_reset_postdata(); ?>
                </ul>
            </section>

            <!-- アクセスランキング -->
            <section class="jpnd-panel">
                <div class="jpnd-panel-head">
                    <h2 class="jpnd-panel-title">アクセスランキング</h2>
                    <span class="jpnd-panel-sub">人気記事</span>
                </div>
                <ol class="jpnd-ranking-list">
                    <?php
                    $rank = 1;
                    while ( $ranking_query->have_posts() ) :
                        $ranking_query->the_post();
                        $pid     = get_the_ID();
                        $img_url = jpnd_get_post_image_url( $pid, 'jpnd-thumb' );
                    ?>
                    <li class="jpnd-ranking-item">
                        <a href="<?php the_permalink(); ?>" class="jpnd-ranking-link">
                            <span class="jpnd-rank-num rank-<?php echo (int) $rank; ?>"><?php echo (int) $rank; ?></span>
                            <div class="jpnd-ranking-info">
                                <span class="jpnd-ranking-title"><?php the_title(); ?></span>
                                <span class="jpnd-ranking-meta">
                                    閲覧 <?php echo esc_html( jpnd_format_views( $pid ) ); ?>回・<?php echo esc_html( jpnd_time_ago( $pid ) ); ?>
                                </span>
                            </div>
                            <div class="jpnd-ranking-thumb">
                                <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                            </div>
                        </a>
                    </li>
                    <?php
                        $rank++;
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </ol>
            </section>

            <!-- 読者の最新コメント -->
            <?php if ( ! empty( $recent_comments ) ) : ?>
            <section class="jpnd-panel">
                <div class="jpnd-panel-head">
                    <h2 class="jpnd-panel-title">注目のコメント</h2>
                    <span class="jpnd-panel-sub">読者の声</span>
                </div>
                <ul class="jpnd-comment-preview-list">
                    <?php foreach ( $recent_comments as $rc ) : ?>
                    <li class="jpnd-comment-preview-item">
                        <a href="<?php echo esc_url( get_permalink( $rc->comment_post_ID ) . '#comments' ); ?>" class="jpnd-comment-preview-link">
                            <span class="jpnd-comment-preview-author"><?php echo esc_html( $rc->comment_author ); ?> さん</span>
                            <p class="jpnd-comment-preview-text">「<?php echo esc_html( wp_trim_words( $rc->comment_content, 32, '…' ) ); ?>」</p>
                            <span class="jpnd-comment-preview-post">記事：<?php echo esc_html( wp_trim_words( get_the_title( $rc->comment_post_ID ), 20, '…' ) ); ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endif; ?>

        </aside>
    </div>

    <!-- フォトギャラリー（インタラクティブ・ライトボックス対応） -->
    <?php if ( $gallery_query->have_posts() ) : ?>
    <section class="jpnd-gallery-section" aria-label="フォトギャラリー">
        <div class="jpnd-section-head">
            <h2 class="jpnd-section-title">フォトギャラリー</h2>
            <span class="jpnd-section-hint">写真をクリックして拡大表示</span>
        </div>
        <div class="jpnd-gallery-grid">
            <?php
            while ( $gallery_query->have_posts() ) :
                $gallery_query->the_post();
                $pid     = get_the_ID();
                $img_url = jpnd_get_post_image_url( $pid, 'jpnd-hero' );
                $thumb   = jpnd_get_post_image_url( $pid, 'jpnd-card' );
                $pcat    = jpnd_get_primary_category( $pid );
            ?>
            <button type="button"
                class="jpnd-gallery-card"
                data-lightbox-open
                data-img="<?php echo esc_url( $img_url ); ?>"
                data-title="<?php echo esc_attr( get_the_title() ); ?>"
                data-url="<?php echo esc_url( get_permalink() ); ?>"
                aria-label="写真を拡大：<?php the_title_attribute(); ?>">
                <span class="jpnd-gallery-thumb">
                    <img src="<?php echo esc_url( $thumb ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                    <?php if ( $pcat ) : ?>
                        <span class="jpnd-gallery-cat"><?php echo esc_html( $pcat->name ); ?></span>
                    <?php endif; ?>
                </span>
                <span class="jpnd-gallery-title"><?php the_title(); ?></span>
            </button>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 下部カテゴリー別ニュースセクション -->
    <section class="jpnd-categories-section" aria-label="カテゴリー別ニュース">
        <div class="jpnd-section-head">
            <h2 class="jpnd-section-title">カテゴリー別ニュース</h2>
        </div>

        <div class="jpnd-cat-blocks-grid">
            <?php
            $section_slugs = array( 'domestic', 'business', 'tech', 'entertainment', 'sports', 'world' );
            foreach ( $section_slugs as $slug ) :
                $term = get_term_by( 'slug', $slug, 'category' );
                if ( ! $term || is_wp_error( $term ) ) {
                    continue;
                }
                $cat_q = new WP_Query( array(
                    'post_type'      => 'post',
                    'cat'            => $term->term_id,
                    'posts_per_page' => 4,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                ) );
                if ( ! $cat_q->have_posts() ) {
                    continue;
                }
            ?>
            <div class="jpnd-cat-block">
                <div class="jpnd-cat-block-head">
                    <h3 class="jpnd-cat-block-title">
                        <a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>">
                            <?php echo esc_html( $term->name ); ?>
                        </a>
                    </h3>
                    <a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>" class="jpnd-more-link">
                        もっと見る ›
                    </a>
                </div>

                <?php
                $idx = 0;
                while ( $cat_q->have_posts() ) :
                    $cat_q->the_post();
                    $pid     = get_the_ID();
                    $img_url = jpnd_get_post_image_url( $pid, 'jpnd-card' );
                    if ( $idx === 0 ) :
                ?>
                    <article class="jpnd-cat-lead">
                        <a href="<?php the_permalink(); ?>" class="jpnd-cat-lead-media">
                            <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                        </a>
                        <div class="jpnd-cat-lead-body">
                            <h4 class="jpnd-cat-lead-title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h4>
                            <span class="jpnd-meta-time"><?php echo esc_html( jpnd_time_ago( $pid ) ); ?></span>
                        </div>
                    </article>
                    <ul class="jpnd-cat-sublist">
                <?php else : ?>
                        <li>
                            <a href="<?php the_permalink(); ?>" class="jpnd-cat-sublink">
                                <span class="jpnd-cat-subtitle"><?php the_title(); ?></span>
                                <span class="jpnd-cat-subtime"><?php echo esc_html( jpnd_time_ago( $pid ) ); ?></span>
                            </a>
                        </li>
                <?php
                    endif;
                    $idx++;
                endwhile;
                wp_reset_postdata();
                ?>
                    </ul>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

</div>

<?php get_footer(); ?>
