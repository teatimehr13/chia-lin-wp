<?php
/**
 * 「外觀 → 選單」的輸出：主選單（可含一層下拉）與 Footer 選單（群組 + 連結）.
 *
 * Walker 不帶任何預設 class：設計稿的 class 由呼叫端以 wp_nav_menu() 的 item_classes 傳入，
 * 互動只依賴 data-nav-* 屬性（src/blocks/site-header/view.js），因此不會和設計稿的 class 衝突.
 * 設計的選單結構和這裡差很多時，直接改寫 walker；保留 data-nav-* 屬性與 aria 屬性即可.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

require_once get_theme_file_path( 'inc/class-chln-primary-menu-walker.php' );
require_once get_theme_file_path( 'inc/class-chln-footer-menu-walker.php' );

/**
 * 選單項目連結屬性；未填網址（空白或 #）時回傳空字串，呼叫端改輸出不可點的元素.
 *
 * @param WP_Post $item 選單項目.
 * @return string
 */
function chln_menu_link_attributes( $item ) {
	$url = trim( (string) ( $item->url ?? '' ) );
	if ( '' === $url || '#' === $url ) {
		return '';
	}
	$html   = ' href="' . esc_url( $url ) . '"';
	$target = (string) ( $item->target ?? '' );
	if ( '' !== $target ) {
		$html .= ' target="' . esc_attr( $target ) . '"';
	}
	$rel = trim( (string) ( $item->xfn ?? '' ) . ( '_blank' === $target ? ' noopener' : '' ) );
	if ( $rel ) {
		$html .= ' rel="' . esc_attr( $rel ) . '"';
	}
	// 頁內錨點（例如 /#about）連到的是首頁的區段，不是目前頁面；WordPress 會把它判為 current，這裡排除.
	if ( ! empty( $item->current ) && false === strpos( $url, '#' ) ) {
		$html .= ' aria-current="page"';
	}
	return $html;
}

/**
 * 選單項目標題（套用核心 filter，輸出前跳脫）.
 *
 * @param WP_Post  $item  選單項目.
 * @param stdClass $args  wp_nav_menu 參數.
 * @param int      $depth 深度.
 * @return string
 */
function chln_menu_item_title( $item, $args, $depth ) {
	/** This filter is documented in wp-includes/class-walker-nav-menu.php */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- 呼叫核心 filter，與 Walker_Nav_Menu 相同.
	$title = apply_filters( 'nav_menu_item_title', apply_filters( 'the_title', $item->title ?? '', $item->ID ), $item, $args, $depth );
	return wp_kses( $title, array() );
}

/**
 * 呼叫端以 item_classes 指定的 class 屬性；未指定時回傳空字串.
 *
 * @param stdClass|null $args wp_nav_menu 參數.
 * @param string        $key  位置名稱.
 * @return string
 */
function chln_menu_class( $args, $key ) {
	$classes = isset( $args->item_classes ) ? (array) $args->item_classes : array();
	return empty( $classes[ $key ] ) ? '' : ' class="' . esc_attr( $classes[ $key ] ) . '"';
}
