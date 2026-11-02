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

/**
 * 線條圖示（24×24、1.6px 線、主題色由 CSS 的 color 決定）：聯絡資訊用.
 * 與 assets/icons 的實心圖示不同，這組是多段線條，資料直接寫在這裡；編輯器的 LineIcon（src/shared/icons.js）同一份.
 *
 * @param string $name      phone、fax、email、address.
 * @param string $css_class svg 的 class.
 * @return string
 */
function chln_line_icon( $name, $css_class = '' ) {
	$icons = array(
		'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'fax'     => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="9" rx="2"/><path d="M7 14h10v7H7z"/>',
		'email'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'address' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'inquiry' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1"/><path d="M9 10h6M9 14h6M9 18h3"/>',
	);
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg' . ( $css_class ? ' class="' . esc_attr( $css_class ) . '"' : '' ) . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * 服務卡片插圖（assets/images/services/*.svg）的內容：以 inline SVG 輸出，顏色才會跟著配色（inc/color-schemes.php）改變.
 * 檔案裡的顏色寫成 style（CSS 變數帶預設值），漸層 id 以檔名為前綴，同一頁放多張不會衝突.
 *
 * @return array<string,array{viewBox:string,inner:string}> 檔名 => viewBox 與 <svg> 內的標記.
 */
function chln_service_icons() {
	static $icons = null;
	if ( null === $icons ) {
		$icons = array();
		foreach ( array( 'distribution', 'supplement', 'weight', 'oem' ) as $name ) {
			$svg = (string) file_get_contents( get_theme_file_path( 'assets/images/services/' . $name . '.svg' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- 讀取主題內的 SVG 檔.
			if ( preg_match( '#<svg[^>]*viewBox="([^"]+)"[^>]*>(.*)</svg>#s', $svg, $match ) ) {
				$icons[ $name ] = array(
					'viewBox' => $match[1],
					'inner'   => $match[2],
				);
			}
		}
	}
	return $icons;
}

/**
 * 輸出服務卡片插圖（裝飾用，aria-hidden）；編輯器的 service-item/edit.js 用 window.chlnEditor.serviceIcons 輸出相同結構.
 *
 * @param string $name 插圖檔名（不含副檔名）.
 * @return string
 */
function chln_service_icon( $name ) {
	$icons = chln_service_icons();
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="service-icon" xmlns="http://www.w3.org/2000/svg" viewBox="' . esc_attr( $icons[ $name ]['viewBox'] ) . '" width="160" height="120" aria-hidden="true" focusable="false">' . $icons[ $name ]['inner'] . '</svg>';
}
