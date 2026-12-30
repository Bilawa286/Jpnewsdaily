<?php
/**
 * JPニュースデイリー 共通フッター
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$footer_cats = jpnd_get_nav_categories();
?>
</main>

<footer class="jpnd-footer">
    <div class="jpnd-container">
        <div class="jpnd-footer-grid">
            <div class="jpnd-footer-brand-col">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="jpnd-footer-logo">
                    <span class="jpnd-brand-mark" aria-hidden="true">JP</span>
                    <span>JPニュースデイリー</span>
                </a>
                <p class="jpnd-footer-desc">
                    日本国内および世界の最新ニュースを、見やすく分かりやすくお届けする総合ニュースポータルです。主要トピックスから経済・IT・スポーツ・エンタメまで毎日更新しています。
                </p>
            </div>

            <div class="jpnd-footer-links-col">
                <h2 class="jpnd-footer-heading">ニュースカテゴリー</h2>
                <ul class="jpnd-footer-cat-list">
                    <?php foreach ( $footer_cats as $cat ) : ?>
                        <li>
                            <a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
                                <?php echo esc_html( $cat->name ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="jpnd-footer-info-col">
                <h2 class="jpnd-footer-heading">サイト案内</h2>
                <ul class="jpnd-footer-info-list">
                    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">トップページ</a></li>
                    <?php
                    $about_page = get_page_by_path( 'about' );
                    if ( $about_page ) :
                    ?>
                        <li><a href="<?php echo esc_url( get_permalink( $about_page->ID ) ); ?>">JPニュースデイリーについて</a></li>
                    <?php endif; ?>
                        <li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">プライバシーポリシー</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">お問い合わせ</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>">利用規約・免責事項</a></li>
                    <li><a href="#main-content" class="jpnd-scroll-top">ページの先頭へ戻る</a></li>
                </ul>
            </div>
        </div>

        <div class="jpnd-footer-bottom">
            <p class="jpnd-copyright">&copy; <?php echo esc_html( date( 'Y' ) ); ?> JPニュースデイリー 無断転載を禁じます。</p>
        </div>
    </div>
</footer>

<!-- フォトギャラリー用ライトボックスモーダル -->
<div class="jpnd-lightbox" id="jpndLightbox" hidden role="dialog" aria-modal="true" aria-label="写真拡大表示">
    <div class="jpnd-lightbox-backdrop" data-lightbox-close></div>
    <div class="jpnd-lightbox-dialog">
        <button type="button" class="jpnd-lightbox-close" data-lightbox-close aria-label="閉じる">閉じる ×</button>
        <div class="jpnd-lightbox-media">
            <img src="" alt="" id="jpndLightboxImg">
        </div>
        <div class="jpnd-lightbox-caption">
            <p id="jpndLightboxTitle"></p>
            <a href="#" id="jpndLightboxLink" class="jpnd-lightbox-article-btn">この記事を読む</a>
        </div>
    </div>
</div>

<?php wp_footer(); ?>
</body>
</html>
