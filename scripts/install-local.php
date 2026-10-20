<?php
/**
 * 把 chia-lin 主題套用到由 Bricks 網站搬來的資料庫（wp eval-file 執行，可重複執行）.
 *
 * 1. 啟用主題，Logo 沿用原網站的附件.
 * 2. 建立「主選單」與「頁尾選單」並指定位置（產品介紹的子項目：全部第一層藥品分類，依名稱排序）.
 * 3. 首頁與聯絡頁改用主題的 Pattern（圖片用媒體庫中原網站的附件）；Bricks 的頁面資料保留不動.
 * 4. WPCode 片段「line notify + 詢價cpt」改接主題的 chln_inquiry_submitted（原程式碼另存 meta）.
 * 5. 重新產生網址規則（/products/ 全部產品）.
 *
 * 用法：wp eval-file install-local.php [home_id] [contact_id]
 */

// phpcs:disable -- 一次性部署腳本，不隨主題打包.

$home_id    = (int) ( $args[0] ?? 447 );
$contact_id = (int) ( $args[1] ?? 555 );
$theme_dir  = get_theme_root() . '/chia-lin';

// 1. 主題與 Logo.
switch_theme( 'chia-lin' );
$logo = (int) get_option( 'chln_install_logo', 0 );
if ( ! $logo ) {
	global $wpdb;
	$logo = (int) $wpdb->get_var( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = '2026/05/logo-1.png' LIMIT 1" );
}
if ( $logo ) {
	set_theme_mod( 'custom_logo', $logo );
	update_option( 'site_logo', $logo );
}
echo "theme: chia-lin, logo: {$logo}\n";

// 2. 選單.
function chln_install_menu( $name ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu ) {
		foreach ( wp_get_nav_menu_items( $menu->term_id ) ?: array() as $item ) {
			wp_delete_post( $item->ID, true );
		}
		return $menu->term_id;
	}
	return wp_create_nav_menu( $name );
}

function chln_install_item( $menu_id, $args ) {
	return wp_update_nav_menu_item(
		$menu_id,
		0,
		array_merge(
			array(
				'menu-item-status' => 'publish',
				'menu-item-type'   => 'custom',
			),
			$args
		)
	);
}

$primary = chln_install_menu( '主選單' );
chln_install_item( $primary, array( 'menu-item-title' => '關於我們', 'menu-item-url' => '/#about', 'menu-item-position' => 1 ) );
$products = chln_install_item( $primary, array( 'menu-item-title' => '產品介紹', 'menu-item-url' => '/products/', 'menu-item-position' => 2 ) );
$position = 3;
foreach ( get_terms( array( 'taxonomy' => 'drug_category', 'parent' => 0, 'orderby' => 'name', 'hide_empty' => false ) ) as $term ) {
	chln_install_item(
		$primary,
		array(
			'menu-item-type'      => 'taxonomy',
			'menu-item-object'    => 'drug_category',
			'menu-item-object-id' => $term->term_id,
			'menu-item-parent-id' => $products,
			'menu-item-position'  => $position++,
		)
	);
}
chln_install_item( $primary, array( 'menu-item-title' => '服務項目', 'menu-item-url' => '/#service', 'menu-item-position' => $position++ ) );
chln_install_item( $primary, array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $contact_id, 'menu-item-title' => '聯絡我們', 'menu-item-position' => $position++ ) );

$footer = chln_install_menu( '頁尾選單' );
$about  = chln_install_item( $footer, array( 'menu-item-title' => '關於嘉林', 'menu-item-url' => '#', 'menu-item-position' => 1 ) );
chln_install_item( $footer, array( 'menu-item-title' => '關於我們', 'menu-item-url' => '/#about', 'menu-item-parent-id' => $about, 'menu-item-position' => 2 ) );
chln_install_item( $footer, array( 'menu-item-title' => '產品介紹', 'menu-item-url' => '/products/', 'menu-item-parent-id' => $about, 'menu-item-position' => 3 ) );
chln_install_item( $footer, array( 'menu-item-title' => '服務項目', 'menu-item-url' => '/#service', 'menu-item-parent-id' => $about, 'menu-item-position' => 4 ) );
$support = chln_install_item( $footer, array( 'menu-item-title' => '服務與支援', 'menu-item-url' => '#', 'menu-item-position' => 5 ) );
chln_install_item( $footer, array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $contact_id, 'menu-item-title' => '聯絡我們', 'menu-item-parent-id' => $support, 'menu-item-position' => 6 ) );

set_theme_mod( 'nav_menu_locations', array( 'primary' => $primary, 'footer' => $footer ) );
echo "menus: primary {$primary}, footer {$footer}\n";

// 3. 首頁與聯絡頁.
function chln_install_pattern( $file ) {
	$source = file_get_contents( $file );
	return trim( preg_replace( '/^<\?php.*?\?>\s*/s', '', $source ) );
}

function chln_install_attachment( $file ) {
	global $wpdb;
	// 以 _wp_attached_file 的完整路徑比對（同名前綴的圖片很多，不能用模糊比對）.
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1", $file ) );
}

$images = array(
	'hero'        => chln_install_attachment( '2026/07/ChatGPT-Image-2026年7月28日-下午02_26_51.webp' ),
	'aboutMain'   => chln_install_attachment( '2026/05/73c9c046-af47-42a2-89c3-d25d20c2f0da-1.jpg' ),
	'aboutDetail' => chln_install_attachment( '2026/05/57929e8b-e862-4415-abfa-8a32f240b93d-1.jpg' ),
	'cta'         => chln_install_attachment( '2026/07/bc603836-d412-462e-961e-2ba9311555a6.webp' ),
);
$home = chln_install_pattern( "{$theme_dir}/patterns/home.php" );
$home = str_replace(
	array(
		'<!-- wp:chln/hero {"lock":{"move":true,"remove":true}} -->',
		'<!-- wp:chln/about {"lock":{"move":true,"remove":true}} /-->',
		'<!-- wp:chln/cta {"lock":{"move":true,"remove":true}} /-->',
	),
	array(
		'<!-- wp:chln/hero {"image":{"id":' . $images['hero'] . ',"alt":"","fallback":"hero.webp"},"lock":{"move":true,"remove":true}} -->',
		'<!-- wp:chln/about {"imageMain":{"id":' . $images['aboutMain'] . ',"alt":"生產線上的藥瓶","fallback":"about-main.webp"},"imageDetail":{"id":' . $images['aboutDetail'] . ',"alt":"藥廠自動化設備","fallback":"about-detail.webp"},"lock":{"move":true,"remove":true}} /-->',
		'<!-- wp:chln/cta {"image":{"id":' . $images['cta'] . ',"alt":"","fallback":"cta.webp"},"lock":{"move":true,"remove":true}} /-->',
	),
	$home
);
wp_update_post( array( 'ID' => $home_id, 'post_content' => $home ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );

wp_update_post( array( 'ID' => $contact_id, 'post_content' => chln_install_pattern( "{$theme_dir}/patterns/page-contact.php" ) ) );
update_post_meta( $contact_id, '_wp_page_template', 'page-templates/design.php' );
echo 'pages: home ' . $home_id . ' (images ' . wp_json_encode( $images ) . "), contact {$contact_id}\n";

// 4. WPCode 詢價片段改接主題 action.
$snippet = get_posts( array( 'post_type' => 'wpcode', 'post_status' => 'any', 'title' => 'line notify + 詢價cpt', 'numberposts' => 1 ) )[0] ?? null;
if ( $snippet && false !== strpos( $snippet->post_content, "add_action('bricks/form/custom_action'" ) ) {
	if ( ! get_post_meta( $snippet->ID, '_chln_bricks_backup', true ) ) {
		update_post_meta( $snippet->ID, '_chln_bricks_backup', wp_slash( $snippet->post_content ) );
	}
	// 片段以 CRLF 換行；保留原本的換行字元.
	$code = preg_replace_callback(
		'/add_action\(\'bricks\/form\/custom_action\', function \(\$form\) \{(\r?\n)    \$fields = \$form->get_fields\(\);/',
		static function ( $match ) {
			return implode(
				$match[1],
				array(
					'// 詢價表單改由主題 chia-lin 送出（chln_inquiry_submitted），沿用原本以 Bricks 欄位 ID 取值的程式.',
					"add_action('chln_inquiry_submitted', function (\$data) {",
					'    $fields = [',
					"        JIALIN_FIELD['marker']  => 'jialin',",
					"        JIALIN_FIELD['name']    => \$data['name'],",
					"        JIALIN_FIELD['email']   => \$data['email'],",
					"        JIALIN_FIELD['phone']   => \$data['phone'],",
					"        JIALIN_FIELD['message'] => \$data['message'],",
					"        'referrer'              => \$data['source'],",
					'    ];',
				)
			);
		},
		$snippet->post_content,
		1
	);
	if ( $code !== $snippet->post_content ) {
		// 直接寫入資料表：wp_update_post 在沒有登入者時會經過 kses 過濾，可能改壞 PHP 程式碼.
		$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_content' => $code ), array( 'ID' => $snippet->ID ) );
		clean_post_cache( $snippet->ID );
		echo "snippet {$snippet->ID}: hooked to chln_inquiry_submitted\n";
	} else {
		echo "snippet {$snippet->ID}: pattern not found, unchanged\n";
	}
}
if ( function_exists( 'wpcode' ) && isset( wpcode()->cache ) ) {
	wpcode()->cache->cache_all_loaded_snippets();
	echo "wpcode cache rebuilt\n";
}

// 5. 網址規則.
flush_rewrite_rules();
echo "rewrite rules flushed\n";
