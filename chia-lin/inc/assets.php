<?php
/**
 * 樣式與腳本載入.
 *
 * 前台與編輯器 iframe 共用 assets/css/ 的樣式（以 enqueue_block_assets 依序載入，依區域分檔方便維護）；
 * 互動腳本只在前台載入。新增前台腳本時加進 $scripts.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 主題檔案的版本字串（檔案修改時間），避免快取舊檔.
 *
 * @param string $file 相對主題根目錄的路徑.
 * @return string
 */
function chln_asset_version( $file ) {
	$path = get_theme_file_path( $file );
	return file_exists( $path ) ? CHLN_VERSION . '.' . filemtime( $path ) : CHLN_VERSION;
}

add_action(
	'enqueue_block_assets',
	static function () {
		// 網頁字體（theme.json 的 fontFamilies）：Noto Sans TC 與 Roboto Condensed，放在主題內（assets/fonts，Google Fonts 的切片），
		// 不用連到 Google；font-display: swap，字體下載完成前先用系統字體顯示.
		wp_enqueue_style( 'chln-fonts', get_theme_file_uri( 'assets/fonts/fonts.css' ), array(), chln_asset_version( 'assets/fonts/fonts.css' ) );
		// 依區域分檔，順序即原本單一檔案的頁面順序（後面的檔案可覆寫前面的規則）.
		$styles   = array( 'base', 'header', 'home', 'contact', 'drug', 'news', 'pages', 'footer', 'motion' );
		$previous = 'chln-fonts';
		foreach ( $styles as $style ) {
			$file = 'assets/css/' . $style . '.css';
			wp_enqueue_style( 'chln-' . $style, get_theme_file_uri( $file ), array( $previous ), chln_asset_version( $file ) );
			$previous = 'chln-' . $style;
		}

		// 首頁與「設計版面」頁面的前台不顯示頁面標題，編輯器也隱藏標題欄位，讓編輯畫面與前台一致（標題仍可在右側「頁面」設定修改）.
		$chln_post = is_admin() ? get_post() : null;
		if ( $chln_post && ( (int) get_option( 'page_on_front' ) === $chln_post->ID || 'page-templates/design.php' === get_page_template_slug( $chln_post ) ) ) {
			wp_add_inline_style( 'chln-base', '.editor-visual-editor__post-title-wrapper { display: none; }' );
		}
	}
);

// 前台的字體樣式不擋住畫面：先以 media="print" 載入、載完再套用，期間用系統字體顯示（字體本身也是 font-display: swap）.
add_filter(
	'style_loader_tag',
	static function ( $tag, $handle ) {
		if ( 'chln-fonts' !== $handle || is_admin() ) {
			return $tag;
		}
		return str_replace( " media='all'", " media='print' onload=\"this.media='all'\"", $tag ) . '<noscript>' . $tag . '</noscript>';
	},
	10,
	2
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		// 首頁最新品項輪播（Script Module，src/modules/slider.js，Swiper 由 npm 安裝並打包進來）只註冊，
		// 由區塊 render.php 呼叫 chln_use_slider() 載入，只出現在有最新品項區塊的頁面.
		$asset_file = get_theme_file_path( 'build/modules/slider.asset.php' );
		if ( file_exists( $asset_file ) ) {
			$asset = require $asset_file;
			wp_register_script_module( 'chln/slider', get_theme_file_uri( 'build/modules/slider.js' ), $asset['dependencies'], $asset['version'] );
		}
		$scripts = array( 'motion', 'drug-card' );
		foreach ( $scripts as $script ) {
			$file = 'assets/js/' . $script . '.js';
			wp_enqueue_script(
				'chln-' . $script,
				get_theme_file_uri( $file ),
				array(),
				chln_asset_version( $file ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}
);

/**
 * 載入輪播腳本（區塊的 render.php 呼叫；同一頁多次呼叫只載入一次）.
 */
function chln_use_slider() {
	wp_enqueue_script_module( 'chln/slider' );
}

add_action(
	'enqueue_block_editor_assets',
	static function () {
		// 編輯器腳本以此取得主題內建預設圖的網址（src/shared/image.js）、各語言的選單（src/shared/menu.js）、語言切換預覽（site-header）.
		wp_register_script( 'chln-editor-data', false, array(), CHLN_VERSION, true );
		wp_add_inline_script(
			'chln-editor-data',
			'window.chlnEditor = ' . wp_json_encode(
				array(
					'imagesUrl'    => trailingslashit( get_theme_file_uri( 'assets/images' ) ),
					'defaultLang'  => chln_default_lang(),
					'postLang'     => chln_editor_post_lang(),
					'menus'        => (object) chln_language_menus(),
					'languages'    => chln_editor_languages(),
					'translated'   => (object) chln_editor_translated_settings(),
					'newsTitles'   => (object) chln_editor_news_titles(),
					'serviceIcons' => (object) chln_service_icons(),
				)
			) . ';'
		);
		wp_enqueue_script( 'chln-editor-data' );
	}
);

add_action(
	'wp_head',
	static function () {
		// 進場動效（assets/js/motion.js）：在畫面繪製前標記，避免元素先出現再隱藏；偏好減少動態時不啟用.
		wp_print_inline_script_tag( "if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches){document.documentElement.classList.add('motion-ready');}" );
	},
	1
);
