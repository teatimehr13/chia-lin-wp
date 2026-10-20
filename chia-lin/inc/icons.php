<?php
/**
 * 圖示：assets/icons/*.svg（取自原網站使用的 Font Awesome、Ionicons 字型）以 inline SVG 輸出.
 * 編輯器端為 src/shared/icons.js，兩邊輸出相同結構.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 輸出圖示（裝飾用，aria-hidden）.
 *
 * @param string $name  圖示檔名（不含副檔名）.
 * @param string $css_class svg 的 class.
 * @return string
 */
function chln_icon( $name, $css_class = '' ) {
	static $cache = array();
	if ( ! isset( $cache[ $name ] ) ) {
		$path           = get_theme_file_path( 'assets/icons/' . sanitize_file_name( $name ) . '.svg' );
		$svg            = file_exists( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- 讀取主題內的 SVG 檔.
		$cache[ $name ] = preg_match( '#viewBox="([^"]+)"><path d="([^"]+)"#', $svg, $match ) ? $match : array();
	}
	if ( ! $cache[ $name ] ) {
		return '';
	}
	return sprintf(
		'<svg%s xmlns="http://www.w3.org/2000/svg" viewBox="%s" aria-hidden="true" focusable="false"><path d="%s" fill="currentColor"></path></svg>',
		$css_class ? ' class="' . esc_attr( $css_class ) . '"' : '',
		esc_attr( $cache[ $name ][1] ),
		esc_attr( $cache[ $name ][2] )
	);
}
