<?php
/**
 * 自訂區塊註冊（build/blocks/* 為 src/blocks/* 的建置產物）.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		foreach ( glob( get_theme_file_path( 'build/blocks/*/block.json' ) ) as $metadata ) {
			register_block_type( dirname( $metadata ) );
		}
	}
);

add_filter(
	'block_categories_all',
	static function ( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'chln',
				'title' => __( '主題區塊', 'chia-lin' ),
			)
		);
		return $categories;
	}
);

/**
 * 區塊文字欄位輸出：RichText 只允許純文字與換行.
 *
 * 英文在 <br> 前補一個空格：手機版標題會隱藏 <br>（home.css），
 * 沒空格時前後兩個字會黏在一起（channels,<br>a → channels,a）；桌機換行前的空格看不見。中文不受影響.
 *
 * @param string $value 欄位值.
 * @return string
 */
function chln_text( $value ) {
	$html = wp_kses( (string) $value, array( 'br' => array() ) );
	return preg_replace( '/(?<=[!-~])(<br\s*\/?>)(?=[!-~])/', ' $1', $html );
}

/**
 * 欄位是否有可見文字.
 *
 * @param string $value 欄位值.
 * @return bool
 */
function chln_has_text( $value ) {
	return '' !== trim( wp_strip_all_tags( (string) $value ) );
}

/**
 * 詢價表單的隱私權說明：文字中第一個「隱私權政策」（英文頁為翻譯）換成連到隱私權政策頁的連結；沒有該頁時只輸出文字.
 *
 * @param string $value 欄位值.
 * @return string
 */
function chln_privacy_note( $value ) {
	$html  = chln_text( $value );
	$url   = get_privacy_policy_url();
	$label = esc_html__( '隱私權政策', 'chia-lin' );
	$at    = $url ? strpos( $html, $label ) : false;
	if ( false === $at ) {
		return $html;
	}
	return substr_replace( $html, '<a href="' . esc_url( $url ) . '">' . $label . '</a>', $at, strlen( $label ) );
}
