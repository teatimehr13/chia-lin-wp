<?php
/**
 * 詢價紀錄（文章類型 inquiry）：只在後台使用，前台不公開.
 *
 * 每筆的欄位存在 inquiry_{欄位名稱}，另外有 inquiry_items（詢價清單的一行文字「名稱 × 數量、…」）、
 * inquiry_status、inquiry_note（內部備註）、inquiry_time、inquiry_source（送出頁面）.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_post_type(
			'inquiry',
			array(
				'labels'              => array(
					'name'               => '詢價',
					'singular_name'      => '詢價',
					'menu_name'          => '詢價',
					'all_items'          => '所有詢價',
					'add_new'            => '新增詢價',
					'add_new_item'       => '新增詢價',
					'edit_item'          => '查看 / 編輯詢價',
					'new_item'           => '新增詢價',
					'view_item'          => '查看詢價',
					'search_items'       => '搜尋詢價',
					'not_found'          => '沒有找到詢價',
					'not_found_in_trash' => '垃圾桶中沒有詢價',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'menu_icon'           => 'dashicons-email-alt',
				'supports'            => array( 'title' ),
			)
		);
	}
);

/**
 * 詢價紀錄的標題：有詢價清單時「品項 — 姓名」，否則只有姓名.
 *
 * @param string $items 詢價清單文字.
 * @param string $name  姓名.
 * @return string
 */
function site_inquiry_title( $items, $name ) {
	$name = '' !== $name ? $name : '未具名';
	if ( ! site_inquiry_item_post_types() ) {
		return $name;
	}
	return sprintf( '%s — %s', '' !== $items ? $items : '未指定品項', $name );
}
