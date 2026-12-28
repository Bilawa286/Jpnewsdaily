<?php
/**
 * JPニュースデイリー - 初期日本語ニュースデータ自動投入スクリプト
 * WP-CLI 経由で初回起動時に一度だけ実行されます（冪等設計）。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

// 既にシード済みの場合はスキップ
if ( get_option( 'jpnd_seeded_v1' ) ) {
    echo "[seed] すでに初期データは投入済みです。\n";
    return;
}

// WordPress標準の英語サンプル投稿・ページ・コメントを削除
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

// デフォルトカテゴリーを「主要」に変更
if ( ! empty( $cat_ids['top'] ) ) {
    update_option( 'default_category', $cat_ids['top'] );
}

// テーマ内のローカル画像をメディアライブラリへインポートするヘルパー
function jpnd_import_theme_image( $filename, $title ) {
    $src = get_template_directory() . '/assets/images/' . $filename;
    if ( ! file_exists( $src ) ) {
        return 0;
    }
    $upload_dir = wp_upload_dir();
    if ( ! empty( $upload_dir['error'] ) ) {
        return 0;
    }
    $dest = trailingslashit( $upload_dir['path'] ) . wp_unique_filename( $upload_dir['path'], $filename );
    if ( ! copy( $src, $dest ) ) {
        return 0;
    }
    $filetype   = wp_check_filetype( basename( $dest ), null );
    $attachment = array(
        'guid'           => trailingslashit( $upload_dir['url'] ) . basename( $dest ),
        'post_mime_type' => $filetype['type'] ? $filetype['type'] : 'image/jpeg',
        'post_title'     => $title,
        'post_content'   => '',
        'post_status'    => 'inherit',
    );
    $attach_id = wp_insert_attachment( $attachment, $dest );
    if ( is_wp_error( $attach_id ) || ! $attach_id ) {
        return 0;
    }
    $attach_data = wp_generate_attachment_metadata( $attach_id, $dest );
    if ( ! empty( $attach_data ) ) {
        wp_update_attachment_metadata( $attach_id, $attach_data );
    }
    return (int) $attach_id;
}

// 14本のリアルな日本語ニュース記事データ
$articles = array(
    array(
        'title'    => '東京都心で次世代スマート交通網が本格始動　AI信号制御で渋滞を最大3割削減へ',
        'slug'     => 'tokyo-smart-traffic-ai-launch',
        'cats'     => array( 'top', 'domestic', 'tech' ),
        'image'    => 'news-01.jpg',
        'featured' => 1,
        'breaking' => 1,
        'views'    => 48920,
        'mins_ago' => 18,
        'excerpt'  => '東京都は都心主要エリアでAIを活用したリアルタイム信号制御と自動運転シャトルの連携運用を開始しました。通勤時間帯の渋滞緩和と環境負荷の低減が期待されています。',
        'content'  => "<p>東京都は28日、都心主要幹線道路を対象とした次世代スマート交通システム「東京モビリティ・リンク」の本格運用を開始したと発表しました。交差点に設置された高精細センサーとAI解析基盤を組み合わせ、交通量に応じて信号の切り替えタイミングを秒単位で最適化します。</p><p>先行実証が行われた新宿・丸の内エリアでは、朝のラッシュ時間帯における平均通過時間が従来比で28%短縮され、二酸化炭素の排出量も大幅に減少しました。今後は渋谷や品川エリアへも順次対象を拡大し、2027年度までに都内主要300交差点への導入を目指します。</p><p>また、公共交通機関との連携も強化されます。専用アプリを通じてバスの混雑状況や最適な乗り換えルートをリアルタイムで案内する機能も同時公開され、利用者からは「朝の通勤ストレスが目に見えて減った」と歓迎の声が上がっています。</p>",
        'comments' => array(
            array( 'author' => '都内通勤者', 'text' => '実際に丸の内周辺の信号待ちが短くなった気がします。全国の大都市にもぜひ広げてほしいですね。' ),
            array( 'author' => '交通システム研究', 'text' => 'AI制御と緊急車両の優先通行が連動すれば、救急搬送の短縮にもつながるので非常に意義が大きいと思います。' ),
            array( 'author' => 'みらい東京', 'text' => '渋滞が減ると物流トラックの遅延も改善されるので、経済効果も大きそうですね。' ),
        ),
    ),
    array(
        'title'    => '渋谷・新宿エリアのナイトタイム経済が過去最高規模に　訪日客と国内消費が牽引',
        'slug'     => 'shibuya-shinjuku-night-economy-record',
        'cats'     => array( 'top', 'domestic', 'business' ),
        'image'    => 'news-02.jpg',
        'featured' => 1,
        'breaking' => 1,
        'views'    => 39410,
        'mins_ago' => 42,
        'excerpt'  => '東京の主要繁華街における夜間消費額が前年比18%増となり過去最高を更新しました。多言語対応のデジタル案内や夜間イベントの拡充が奏功しています。',
        'content'  => "<p>首都圏の商業調査機関がまとめた最新レポートによると、渋谷・新宿エリアを中心とした東京のナイトタイム経済（夜間消費市場）が今年、推計で過去最高規模に達したことが分かりました。訪日外国人旅行者の増加に加え、国内の若年層やビジネス層による夜間イベントへの参加が力強く伸びています。</p><p>特に注目を集めているのが、デジタルアートのライトアップや深夜営業の文化施設、地域食材を活かしたダイニング街の整備です。主要駅周辺ではキャッシュレス決済と多言語AIコンシェルジュの導入が進み、初めて訪れる観光客でも安心して街歩きを楽しめる環境が整いつつあります。</p><p>一方で、深夜帯の公共交通の確保や周辺住民への騒音配慮といった課題も指摘されており、自治体と地元商店街は持続可能な観光モデルづくりに向けて協議を続けています。</p>",
        'comments' => array(
            array( 'author' => '渋谷ウォッチャー', 'text' => '最近の渋谷は夜でも安全で明るいエリアが増えましたね。アートイベントも充実しています。' ),
            array( 'author' => '観光業界の現場より', 'text' => '多言語対応の案内が増えたことで、海外からの旅行客が商店街の小さなお店にも入ってくれるようになりました。' ),
        ),
    ),
    array(
        'title'    => '日経平均が大幅続伸　半導体・生成AI関連株に海外投資家からの買い集まる',
        'slug'     => 'nikkei-rally-semiconductor-ai-stocks',
        'cats'     => array( 'top', 'business' ),
        'image'    => 'news-05.jpg',
        'featured' => 1,
        'breaking' => 1,
        'views'    => 44150,
        'mins_ago' => 65,
        'excerpt'  => '東京株式市場で日経平均株価が大幅続伸しました。次世代半導体製造装置や国内データセンター関連銘柄を中心に、海外勢からの資金流入が鮮明となっています。',
        'content'  => "<p>28日の東京株式市場で、日経平均株価は前日比で大きく値を上げて取引を終えました。国内の半導体製造装置メーカーや素材関連企業が相次いで業績見通しを上方修正したことを受け、海外機関投資家からの買い注文が幅広い銘柄に波及しました。</p><p>市場関係者は「日本の半導体サプライチェーンの強固さと、企業統治改革による株主還元の強化が改めて評価されている」と分析しています。また、生成AI向けデータセンターの国内建設ラッシュに伴い、電力インフラや冷却技術を手掛ける中堅企業にも注目が集まっています。</p><p>外国為替市場では円相場が落ち着いた推移を見せており、輸出関連企業の収益見通しに対する安心感も相場を下支えしました。</p>",
        'comments' => array(
            array( 'author' => '個人投資家K', 'text' => '日本の素材・製造装置メーカーは世界シェアが高いので、長期目線でも期待しています。' ),
            array( 'author' => '経済ニュース好き', 'text' => '株高だけでなく、賃上げや実体経済の好循環にもつながってほしいところです。' ),
        ),
    ),
    array(
        'title'    => '国産次世代AI半導体チップの量産ラインが完成　消費電力を従来比40%低減',
        'slug'     => 'japan-nextgen-ai-chip-mass-production',
        'cats'     => array( 'top', 'tech' ),
        'image'    => 'news-07.jpg',
        'featured' => 1,
        'breaking' => 1,
        'views'    => 36780,
        'mins_ago' => 95,
        'excerpt'  => '国内半導体連合が進めていた次世代AIアクセラレータの量産ラインが稼働準備を完了しました。省電力性能に優れ、エッジAIや車載分野での採用が見込まれます。',
        'content'  => "<p>国内の主要電機メーカーと研究機関が共同開発した省電力型AI半導体チップの量産ラインが、九州および北海道の最新鋭工場で稼働準備を完了しました。光電融合技術を一部に取り入れることで、従来の同クラス製品と比べて消費電力を約40%抑えながら高い推論性能を実現しています。</p><p>データセンターの電力消費増大が世界的な課題となる中、環境性能に優れた日本発の半導体技術には国内外のクラウド事業者から強い引き合いが寄せられています。自動運転車や産業用ロボットへの搭載も予定されており、2027年春から本格的な出荷が始まる見通しです。</p><p>開発責任者は「日本の材料技術と微細加工の知見を結集できた。世界のAIインフラを支える新たな柱にしたい」と意気込みを語りました。</p>",
        'comments' => array(
            array( 'author' => '半導体エンジニア', 'text' => '消費電力40%減はデータセンター運用にとって革命的な数字です。量産歩留まりの安定に期待！' ),
            array( 'author' => 'テック未来図', 'text' => '光電融合の実装がいよいよ現実味を帯びてきましたね。日本の強みが活きる分野です。' ),
        ),
    ),
    array(
        'title'    => '京都の伝統街並み保全と観光分散へ新施策　予約制シャトルと夜間拝観を拡充',
        'slug'     => 'kyoto-heritage-tourism-new-plan',
        'cats'     => array( 'domestic', 'life' ),
        'image'    => 'news-03.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 28340,
        'mins_ago' => 130,
        'excerpt'  => '京都市は観光混雑の緩和と歴史的景観の保全を両立させるため、主要寺院を結ぶ予約制電動シャトルの増便と、早朝・夜間拝観エリアの拡大を発表しました。',
        'content'  => "<p>京都市は、人気観光地への過度な集中を緩和し、市民生活と歴史的景観を守るための新たな観光分散プランを発表しました。清水寺や嵐山などの定番スポットに加え、市北部の隠れた名刹や伝統工芸の工房を巡る専用電動シャトルを予約制で運行します。</p><p>さらに、観光客の行動時間を分散させる狙いから、早朝拝観とライトアップを伴う夜間特別拝観の実施施設を従来の1.5倍に増やします。地元住民からは「市バスの混雑が和らぐなら大歓迎」と期待の声が寄せられています。</p>",
        'comments' => array(
            array( 'author' => '京都ファン', 'text' => '早朝の京都は静かで本当に美しいので、早朝拝観が増えるのは嬉しいです。' ),
        ),
    ),
    array(
        'title'    => '富士山の環境保全へ新入山システムが好調　事前予約制で安全登山とゴミ削減を両立',
        'slug'     => 'mt-fuji-conservation-reservation-system',
        'cats'     => array( 'domestic', 'life' ),
        'image'    => 'news-04.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 24120,
        'mins_ago' => 175,
        'excerpt'  => '富士山の主要登山ルートで導入されたデジタル事前予約と安全講習システムにより、弾丸登山の減少と登山道の美化が大きく進展したことが報告されました。',
        'content'  => "<p>山梨・静岡両県は、富士山の環境保全と登山者の安全確保を目的とした統合型入山管理システムの運用成果を公表しました。スマートフォンでの事前予約と多言語による安全マナー動画の視聴を必須とした結果、軽装による深夜の弾丸登山が前年から大幅に減少しました。</p><p>また、入山料を原資とした環境整備により、山小屋のトイレ環境改善や登山道の補修も着実に進んでいます。関係者は「世界文化遺産としての価値を次世代へ引き継ぐ好事例となった」と評価しています。</p>",
        'comments' => array(
            array( 'author' => '山歩き愛好家', 'text' => 'ルールが明確になってから登山道のマナーがとても良くなりました。素晴らしい取り組みです。' ),
        ),
    ),
    array(
        'title'    => '東京・丸の内エリアで次世代グリーンオフィスビルの開業相次ぐ　脱炭素と働き方改革を両立',
        'slug'     => 'tokyo-marunouchi-green-office-opening',
        'cats'     => array( 'business' ),
        'image'    => 'news-06.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 19850,
        'mins_ago' => 210,
        'excerpt'  => '丸の内・大手町エリアで再生可能エネルギー100%稼働の次世代オフィスビルが相次いで開業。屋上緑化や柔軟な共創スペースが企業の誘致を後押ししています。',
        'content'  => "<p>東京・丸の内および大手町エリアで、環境性能を極限まで高めた次世代グリーンオフィスビルの開業が相次いでいます。最新の太陽光発電ガラスと高効率な地域冷暖房を組み合わせ、建物全体のエネルギー消費を実質ゼロに近づける設計が特徴です。</p><p>ハイブリッドワークの定着を受け、単なる執務空間ではなくスタートアップや研究者が交流できるオープンラウンジや託児施設を併設する動きも広がっています。不動産市場では環境認証を取得したビルの空室率が極めて低く、企業のESG意識の高まりを反映しています。</p>",
        'comments' => array(),
    ),
    array(
        'title'    => '介護・物流現場を支える国産ヒューマノイドロボットが実証段階へ　繊細な作業をAIで自律実行',
        'slug'     => 'japan-humanoid-robot-logistics-care',
        'cats'     => array( 'tech', 'top' ),
        'image'    => 'news-08.jpg',
        'featured' => 0,
        'breaking' => 1,
        'views'    => 33290,
        'mins_ago' => 250,
        'excerpt'  => '国内ロボティクス企業と大学が共同開発した二足歩行ロボットが、物流倉庫と介護施設での実証試験を開始しました。人手不足解消の切り札として期待が高まっています。',
        'content'  => "<p>国内のロボティクスベンチャーと国立大学の共同研究チームは、最新の視覚・触覚AIを搭載した国産ヒューマノイドロボットの現場実証を開始しました。従来の産業用ロボットでは難しかった「形の異なる日用品の仕分け」や「柔らかなタオルを畳む動作」を滑らかにこなせる点が最大の特長です。</p><p>少子高齢化による人手不足が深刻化する物流倉庫や介護施設では、スタッフの負担が大きい夜間作業や重量物の運搬をロボットがサポートすることで、人がより付加価値の高いケア業務に集中できる環境づくりを目指しています。</p>",
        'comments' => array(
            array( 'author' => '介護現場スタッフ', 'text' => '夜間の見守りや重い荷物の移動を助けてくれるだけでも、現場の負担は劇的に軽くなります。実用化を待っています！' ),
        ),
    ),
    array(
        'title'    => 'サッカー日本代表、新世代の躍動で強豪に快勝　スピード感あふれる攻撃陣に称賛の声',
        'slug'     => 'japan-national-football-team-victory',
        'cats'     => array( 'sports', 'top' ),
        'image'    => 'news-09.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 35900,
        'mins_ago' => 290,
        'excerpt'  => '国際親善試合に臨んだサッカー日本代表は、欧州組とJリーグの若手選手が噛み合い3対1で快勝。満員のスタジアムから大きな歓声が送られました。',
        'content'  => "<p>国立競技場で行われた国際親善試合で、サッカー日本代表は強豪国を相手に3対1で見事な勝利を収めました。前半から高い位置でのプレスが機能し、サイドからの高速カウンターで先制点を奪うと、後半には途中出場の20歳の新鋭が鮮やかなミドルシュートを叩き込みました。</p><p>試合後、監督は「選手一人ひとりが判断スピードを上げ、主体的にプレーしてくれた。チーム全体の選手層が確実に厚くなっている」と手応えを語りました。次戦に向けた期待が一層高まっています。</p>",
        'comments' => array(
            array( 'author' => 'サッカー観戦歴20年', 'text' => '若手の勢いが本当にすごいですね！後半のミドルシュートは鳥肌が立ちました。' ),
            array( 'author' => 'スタジアム組', 'text' => '現地で観ていましたが、選手同士の連携が過去最高レベルにスムーズでした。' ),
        ),
    ),
    array(
        'title'    => 'プロ野球・次世代スター候補が冬季キャンプで躍動　最新データ解析で打撃フォームを刷新',
        'slug'     => 'npb-young-stars-data-analytics-training',
        'cats'     => array( 'sports' ),
        'image'    => 'news-10.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 26450,
        'mins_ago' => 340,
        'excerpt'  => '来季の飛躍を目指すプロ野球の若手選手たちが、高速度カメラとバイオメカニクス解析を取り入れた自主トレーニングで目覚ましい成長を見せています。',
        'content'  => "<p>来シーズンに向けたプロ野球各球団の若手有望株たちが、最新のスポーツ科学を駆使したトレーニングで注目を集めています。スイング軌道や打球角度をミリ単位で可視化する解析システムを導入し、長打力と確実性を両立するフォーム改造に取り組んでいます。</p><p>実際に計測データでは、複数の若手打者で打球初速が平均時速5キロ以上向上しており、評論家からは「来季は世代交代が一気に進むシーズンになる」との声が多く聞かれます。</p>",
        'comments' => array(),
    ),
    array(
        'title'    => '日本の大型音楽フェス、アジア全域へ同時ライブ配信　世界40カ国から300万人が視聴',
        'slug'     => 'japan-music-festival-global-livestream',
        'cats'     => array( 'entertainment', 'top' ),
        'image'    => 'news-11.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 31120,
        'mins_ago' => 390,
        'excerpt'  => '東京で開催された大型音楽フェスティバルが最新立体音響技術で世界同時配信され、国内外から延べ300万人以上が熱狂。J-POPの世界的人気を改めて証明しました。',
        'content'  => "<p>東京湾岸エリアで開催された国内最大級の音楽フェスティバルが、今年は過去最大規模となる世界40カ国以上へ同時ライブ配信されました。臨場感あふれる立体音響とマルチアングル視聴機能により、会場に足を運べない海外ファンからも絶賛のコメントが相次ぎました。</p><p>近年、アニメ主題歌やSNSをきっかけに日本のアーティストの楽曲が海外チャートを席巻するケースが急増しており、音楽業界では国内公演とグローバル配信を組み合わせた新しいビジネスモデルが急速に広がっています。</p>",
        'comments' => array(
            array( 'author' => '音楽フェス大好き', 'text' => 'マルチアングル配信の画質と音質が最高でした！日本のバンドが海外で評価されているのを見ると嬉しいですね。' ),
        ),
    ),
    array(
        'title'    => '日本の最新長編アニメーション映画、国際映画祭で最優秀賞を受賞　繊細な映像美に絶賛',
        'slug'     => 'japanese-anime-film-international-award',
        'cats'     => array( 'entertainment' ),
        'image'    => 'news-12.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 27680,
        'mins_ago' => 450,
        'excerpt'  => '日本の若手監督が手掛けた長編アニメーション作品が国際映画祭で最優秀作品賞に輝きました。手描き作画の温かみと最新デジタル表現の融合が高く評価されました。',
        'content'  => "<p>欧州で開催された権威ある国際映画祭で、日本の気鋭のアニメーションスタジオが手掛けた最新長編作品が最優秀作品賞を受賞しました。審査員からは「光の表現と繊細な心理描写が圧倒的で、世代や国境を越えて心に響く傑作」と最大限の評価が贈られました。</p><p>監督は受賞スピーチで「現場のアニメーター一人ひとりのこだわりが世界に届いたことを誇りに思う」と感謝を述べ、会場は長いスタンディングオベーションに包まれました。来月からは世界25カ国での劇場公開も決定しています。</p>",
        'comments' => array(),
    ),
    array(
        'title'    => 'アジア太平洋クリーンエネルギー会議が開幕　水素・次世代電池の国際標準化で合意へ',
        'slug'     => 'asia-pacific-clean-energy-summit',
        'cats'     => array( 'world', 'business' ),
        'image'    => 'news-13.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 22540,
        'mins_ago' => 520,
        'excerpt'  => 'アジア太平洋各国の閣僚と専門家が参加するクリーンエネルギー国際会議が開幕しました。日本が提案した水素供給網と全固体電池の安全基準づくりが主要議題となっています。',
        'content'  => "<p>アジア太平洋地域の20カ国・地域が参加するクリーンエネルギー国際会議が開幕しました。脱炭素社会の実現とエネルギー安全保障の両立を目指し、液化水素の国際輸送ネットワーク構築や、次世代全固体電池のリサイクル規格の統一について集中的な議論が行われています。</p><p>日本代表団は、国内で培った高効率発電技術や蓄電システムの知見を参加国と共有する新たな支援枠組みを提案し、東南アジア諸国から高い支持を集めました。会議最終日には共同宣言が採択される見通しです。</p>",
        'comments' => array(),
    ),
    array(
        'title'    => 'ご当地ラーメンと発酵食が世界的ブーム　日本の職人技が生む新グルメスポットが人気',
        'slug'     => 'japanese-ramen-fermented-food-boom',
        'cats'     => array( 'life' ),
        'image'    => 'news-14.jpg',
        'featured' => 0,
        'breaking' => 0,
        'views'    => 25890,
        'mins_ago' => 600,
        'excerpt'  => '日本の地域色豊かなご当地ラーメンや、味噌・麹などの伝統的な発酵食品を取り入れた新世代の飲食店が国内外のグルメファンから熱い支持を集めています。',
        'content'  => "<p>日本各地の厳選素材を活かしたご当地ラーメンや、伝統的な発酵食を現代風にアレンジしたダイニングが、国内のみならず海外の旅行者の間でも大きなブームとなっています。化学調味料に頼らず、地元の魚介や野菜、熟成味噌から丁寧に旨味を引き出す職人技が「健康的で奥深い味」として高く評価されています。</p><p>東京や大阪では、生産者と料理人が直接連携して季節限定メニューを提供するポップアップイベントも盛況で、地域の食文化を再発見する動きが全国へ広がっています。</p>",
        'comments' => array(
            array( 'author' => 'グルメ巡り', 'text' => '発酵食品を使ったスープは本当にコクがあって美味しいですよね。週末に食べ歩きに行きたいです！' ),
        ),
    ),
);

$now_ts = current_time( 'timestamp' );

foreach ( $articles as $idx => $art ) {
    $post_ts   = $now_ts - ( $art['mins_ago'] * 60 );
    $post_date = date( 'Y-m-d H:i:s', $post_ts );

    $post_cat_ids = array();
    foreach ( $art['cats'] as $cslug ) {
        if ( isset( $cat_ids[ $cslug ] ) ) {
            $post_cat_ids[] = $cat_ids[ $cslug ];
        }
    }

    $post_id = wp_insert_post( array(
        'post_title'     => $art['title'],
        'post_name'      => $art['slug'],
        'post_content'   => $art['content'],
        'post_excerpt'   => $art['excerpt'],
        'post_status'    => 'publish',
        'post_type'      => 'post',
        'post_author'    => 1,
        'post_date'      => $post_date,
        'post_category'  => $post_cat_ids,
        'comment_status' => 'open',
    ), true );

    if ( is_wp_error( $post_id ) || ! $post_id ) {
        continue;
    }

    update_post_meta( $post_id, '_jpnd_views', (int) $art['views'] );
    update_post_meta( $post_id, '_jpnd_featured', (int) $art['featured'] );
    update_post_meta( $post_id, '_jpnd_breaking', (int) $art['breaking'] );
    update_post_meta( $post_id, '_jpnd_fallback_img', $art['image'] );

    // アイキャッチ画像をメディアライブラリにインポート
    $thumb_id = jpnd_import_theme_image( $art['image'], $art['title'] );
    if ( $thumb_id ) {
        set_post_thumbnail( $post_id, $thumb_id );
    }

    // サンプル日本語コメントを投入
    if ( ! empty( $art['comments'] ) ) {
        foreach ( $art['comments'] as $c_idx => $c ) {
            $c_ts = $post_ts + ( ( $c_idx + 1 ) * 5 * 60 );
            if ( $c_ts > $now_ts ) {
                $c_ts = $now_ts - 60;
            }
            wp_insert_comment( array(
                'comment_post_ID'      => $post_id,
                'comment_author'       => $c['author'],
                'comment_author_email' => 'reader' . ( $idx + 1 ) . '_' . ( $c_idx + 1 ) . '@example.jp',
                'comment_content'      => $c['text'],
                'comment_date'         => date( 'Y-m-d H:i:s', $c_ts ),
                'comment_approved'     => 1,
            ) );
        }
    }
}

// サイト紹介ページ（固定ページ）も日本語で作成
wp_insert_post( array(
    'post_title'   => 'JPニュースデイリーについて',
    'post_name'    => 'about',
    'post_content' => '<p>JPニュースデイリーは、日本国内および世界の主要ニュースを分かりやすく迅速にお届けする総合ニュースポータルです。主要・国内・国際・経済・エンタメ・スポーツ・IT・科学・ライフの各分野から、いま知っておきたい最新トピックスを毎日更新しています。</p>',
    'post_status'  => 'publish',
    'post_type'    => 'page',
    'post_author'  => 1,
) );

update_option( 'jpnd_seeded_v1', 1 );
echo "[seed] 日本語カテゴリー8件、ニュース記事14件、読者コメントの初期投入が完了しました。\n";
