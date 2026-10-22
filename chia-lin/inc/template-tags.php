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
 * @param bool   $autofocus   輸入框加 autofocus（Header 的搜尋 popover：打開時游標直接在輸入框）.
 * @return string
 */
function chln_search_form( $css_class, $placeholder, $with_button = true, $autofocus = false ) {
	$id   = wp_unique_id( 'search-' );
	$html = '<form class="' . esc_attr( $css_class ) . '" role="search" method="get" action="' . esc_url( chln_home_url() ) . '">';
	// 搜尋只搜藥品（inc/drug.php）.
	$html .= '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( '搜尋產品', 'chia-lin' ) . '</label>';
	$html .= '<input class="search-input" type="search" id="' . esc_attr( $id ) . '" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . ( $autofocus ? ' autofocus' : '' ) . '>';
	if ( $with_button ) {
		$html .= '<button class="search-submit" type="submit" aria-label="' . esc_attr__( '搜尋', 'chia-lin' ) . '">' . chln_icon( 'search', 'search-icon' ) . '</button>';
	}
	return $html . '</form>';
}

/**
 * 主查詢的分頁（產品列表、消息列表共用）：paginate_links() 的頁碼，上一頁、下一頁固定顯示，
 * 第一頁的上一頁、最後一頁的下一頁為停用（不是連結）；只有一頁時不輸出.
 *
 * @param string $prev_label 上一頁文字.
 * @param string $next_label 下一頁文字.
 * @return string
 */
function chln_pagination( $prev_label, $next_label ) {
	global $wp_query;
	$total   = (int) $wp_query->max_num_pages;
	$current = max( 1, (int) get_query_var( 'paged' ) );
	if ( $total < 2 ) {
		return '';
	}
	$prev_label = esc_html( wp_strip_all_tags( (string) $prev_label ) );
	$next_label = esc_html( wp_strip_all_tags( (string) $next_label ) );
	$pages      = (array) paginate_links(
		array(
			'type'      => 'array',
			'mid_size'  => 2,
			'end_size'  => 1,
			'prev_text' => $prev_label,
			'next_text' => $next_label,
		)
	);
	// 省略號固定輸出「…」（中文語系的翻譯是「...」），與編輯器預覽相同.
	$pages = preg_replace( '#<span class="page-numbers dots">.*?</span>#', '<span class="page-numbers dots">…</span>', $pages );
	if ( 1 === $current ) {
		array_unshift( $pages, '<span class="prev page-numbers is-disabled" aria-disabled="true">' . $prev_label . '</span>' );
	}
	if ( $current >= $total ) {
		$pages[] = '<span class="next page-numbers is-disabled" aria-disabled="true">' . $next_label . '</span>';
	}
	$html = '<nav class="pagination" aria-label="' . esc_attr__( '分頁', 'chia-lin' ) . '"><ul class="pagination-list">';
	foreach ( $pages as $page ) {
		$html .= '<li>' . $page . '</li>';
	}
	return $html . '</ul></nav>';
}
