<?php
/**
 * 詢價文章類型（inquiry）：只在後台使用，前台不公開.
 *
 * @package chia-lin-inquiry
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
