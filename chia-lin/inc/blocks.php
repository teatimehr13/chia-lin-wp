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
 * @param string $value 欄位值.
 * @return string
 */
function chln_text( $value ) {
	return wp_kses( (string) $value, array( 'br' => array() ) );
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
