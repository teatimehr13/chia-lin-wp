<?php
/**
 * 關閉用不到、但會被機器人利用的功能：留言、pingback、未登入者查詢使用者.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

// 網站沒有留言區：已發布、狀態仍是 open 的文章也一起關，wp-comments-post.php 與 REST 新增留言都會被擋.
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );

/**
 * 未登入時拿掉 /wp/v2/users（會列出管理員的名稱與網址代稱）；登入後編輯器要用，保留.
 */
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( str_starts_with( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}
);

// 網站地圖不列作者頁.
add_filter(
	'wp_sitemaps_add_provider',
	static function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

/**
 * 作者頁（含 ?author=ID）導回首頁：主題沒有作者頁，留著只會洩漏網址代稱.
 * 優先順序 1：要早於 redirect_canonical()（它會把 ?author=ID 轉到 /author/代稱/）.
 */
add_action(
	'template_redirect',
	static function () {
		if ( is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);
