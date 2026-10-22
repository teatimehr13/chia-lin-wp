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
 * 品項記錄加入時的語言；在其他語言的頁面開啟時，由 itemsUrl（下方 REST）換成該語言的名稱、網址與產品 ID.
 */
function chln_use_inquiry_list() {
	wp_enqueue_script_module( 'chln/inquiry' );
	wp_interactivity_state(
		'chln/inquiry',
		array(
			'lang'        => chln_lang(),
			'itemsUrl'    => rest_url( 'chln/v1/inquiry-items' ),
			/* translators: 1: 詢價清單, 2: 件數 */
			'labelFormat' => __( '%1$s（%2$d）', 'chia-lin' ),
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

/**
 * 詢價清單換語言（src/modules/inquiry.js）：GET /chln/v1/inquiry-items?ids=1,2&lang=en，
 * 回傳各產品在該語言的 ID、名稱、網址、縮圖；沒有該語言版本時用原本的產品.
 */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'chln/v1',
			'/inquiry-items',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids'  => array(
						'type'     => 'string',
						'required' => true,
					),
					'lang' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					$lang  = sanitize_key( (string) $request['lang'] );
					$ids   = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $request['ids'] ) ) ), 0, 50 );
					$items = array();
					foreach ( $ids as $id ) {
						if ( 'drug' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
							continue;
						}
						$target = $lang && function_exists( 'pll_get_post' ) ? (int) pll_get_post( $id, $lang ) : 0;
						$target = $target && 'publish' === get_post_status( $target ) ? $target : $id;
						$items[] = array(
							'source' => $id,
							'id'     => $target,
							'title'  => get_the_title( $target ),
							'url'    => (string) get_permalink( $target ),
							'image'  => (string) get_the_post_thumbnail_url( $target, 'thumbnail' ),
						);
					}
					return rest_ensure_response( $items );
				},
			)
		);
	}
);
