<?php
/**
 * Interactivity API：多個區塊共用的 store 模組（src/modules/*.js → build/modules/*.js，見 webpack.config.js）.
 *
 * 區塊的互動寫成 data-wp-* 指令（block.json 開啟 supports.interactivity），需要共用 store 的區塊在 render.php
 * 呼叫對應的 chln_use_*() 載入模組並輸出伺服器端的初始 state.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		$asset_file = get_theme_file_path( 'build/modules/inquiry.asset.php' );
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_register_script_module(
			'chln/inquiry',
			get_theme_file_uri( 'build/modules/inquiry.js' ),
			$asset['dependencies'],
			$asset['version']
		);
	}
);

/**
 * 詢價清單（store「chln/inquiry」：Header、產品頁、詢價表單共用）：載入模組並輸出初始 state.
 *
 * 清單存在瀏覽器，伺服器輸出時一律為空（載入後由 callbacks.init 讀出），所以件數、清單相關的元素一開始都是隱藏的.
 */
function chln_use_inquiry_list() {
	wp_enqueue_script_module( 'chln/inquiry' );
	wp_interactivity_state(
		'chln/inquiry',
		array(
			'items'       => array(),
			'popoverOpen' => false,
			'toast'       => array(
				'visible' => false,
				'title'   => '',
				'image'   => '',
			),
		)
	);
}
