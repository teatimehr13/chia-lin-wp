<?php
/**
 * 模板共用輸出：Logo、區段標題組、站內網址.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Logo（Header、Footer 共用同一個來源）：「網站 Logo」，未設定時顯示網站標題.
 *
 * @param string $css_class 外層連結的 class.
 * @return string
 */
function chln_site_logo( $css_class ) {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$name    = get_bloginfo( 'name' );
	$inner   = $logo_id && wp_attachment_is_image( $logo_id )
		? wp_get_attachment_image(
			$logo_id,
			'full',
			false,
			array(
				'class'   => 'site-logo-image',
				'alt'     => $name,
				'loading' => false,
			)
		)
		: '<span class="site-logo-text">' . esc_html( $name ) . '</span>';
	return '<a class="' . esc_attr( $css_class ) . '" href="' . esc_url( chln_home_url() ) . '" rel="home">' . $inner . '</a>';
}

/**
 * 站內網址：/ 開頭的路徑與 /#錨點 轉成完整網址（搬網域或子目錄安裝時仍正確），其餘原樣.
 *
 * @param string $url 欄位中的網址.
 * @return string
 */
function chln_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	return 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ? chln_localize_path( $url ) : $url;
}

/**
 * 區段標題組：英文眉標、標題（關於嘉林、服務項目、最新品項共用）.
 *
 * @param string $eyebrow 眉標.
 * @param string $heading 標題.
 * @param string $id      標題的 id（區段以 aria-labelledby 對應）.
 * @return string
 */
function chln_section_intro( $eyebrow, $heading, $id ) {
	$html = '<div class="section-intro">';
	if ( chln_has_text( $eyebrow ) ) {
		$html .= '<p class="section-eyebrow has-en-font-family">' . chln_text( $eyebrow ) . '</p>';
	}
	return $html . '<h2 class="section-title" id="' . esc_attr( $id ) . '">' . chln_text( $heading ) . '</h2></div>';
}

/**
 * 搜尋表單（Header、手機選單、藥品側欄、404 共用結構）.
 *
 * @param string $css_class       form 的 class.
 * @param string $placeholder 提示文字.
 * @param bool   $with_button 是否顯示搜尋按鈕.
 * @return string
 */
function chln_search_form( $css_class, $placeholder, $with_button = true ) {
	$id   = wp_unique_id( 'search-' );
	$html = '<form class="' . esc_attr( $css_class ) . '" role="search" method="get" action="' . esc_url( chln_home_url() ) . '">';
	// 搜尋只搜藥品（inc/drug.php）.
	$html .= '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( '搜尋產品', 'chia-lin' ) . '</label>';
	$html .= '<input class="search-input" type="search" id="' . esc_attr( $id ) . '" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
	if ( $with_button ) {
		$html .= '<button class="search-submit" type="submit" aria-label="' . esc_attr__( '搜尋', 'chia-lin' ) . '">' . chln_icon( 'search', 'search-icon' ) . '</button>';
	}
	return $html . '</form>';
}
