<?php
/**
 * JPニュースデイリー 404エラーページ（100%日本語）
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>
<div class="jpnd-container jpnd-archive-wrap">
    <div class="jpnd-empty-box jpnd-404-box">
        <div class="jpnd-404-code">404</div>
        <h1 class="jpnd-archive-title">お探しのページは見つかりませんでした</h1>
        <p>アクセスされたページは削除されたか、URLが変更された可能性があります。キーワード検索またはトップページからニュースをお探しください。</p>
        <div class="jpnd-empty-search">
            <?php get_search_form(); ?>
        </div>
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="jpnd-btn-primary">トップページへ戻る</a>
    </div>
</div>
<?php get_footer(); ?>
