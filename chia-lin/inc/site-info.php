<?php
/**
 * 網站資訊：聯絡資訊（Footer 與聯絡頁共用，只有一個來源）、詢價表單外掛的設定.
 *
 * 聯絡資訊存成網站設定（option），並開放給 REST API，
 * 區塊在編輯器中以 useEntityProp( 'root', 'site', … ) 讀寫，和網站標題相同：
 * 在 Footer 或聯絡頁任一處修改，存檔後兩邊同步.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 聯絡資訊欄位與預設值.
 *
 * @return array<string,string>
 */
function chln_contact_defaults() {
	return array(
		'phone'   => '02-8511-0508',
		'fax'     => '02-8511-0506',
		'email'   => 'chialin50@kimo.com',
		'address' => '新北市三重區新北大道二段139巷29號',
	);
}

add_action(
	'init',
	static function () {
		$string_schema = static function ( $keys ) {
			return array_fill_keys( $keys, array( 'type' => 'string' ) );
		};
		register_setting(
			'chln',
			'chln_contact',
			array(
				'type'              => 'object',
				'default'           => chln_contact_defaults(),
				'sanitize_callback' => static function ( $value ) {
					$value = wp_parse_args( (array) $value, chln_contact_defaults() );
					return array(
						'phone'   => sanitize_text_field( $value['phone'] ),
						'fax'     => sanitize_text_field( $value['fax'] ),
						'email'   => sanitize_email( $value['email'] ),
						'address' => sanitize_text_field( $value['address'] ),
					);
				},
				'show_in_rest'      => array(
					'schema' => array(
						'type'       => 'object',
						'properties' => $string_schema( array_keys( chln_contact_defaults() ) ),
					),
				),
			)
		);
	}
);

/**
 * 聯絡資訊.
 *
 * @return array<string,string>
 */
function chln_contact() {
	$contact = wp_parse_args( (array) get_option( 'chln_contact', array() ), chln_contact_defaults() );
	// 地址等文字的英文版在「語言 → 翻譯字串」（inc/i18n.php）.
	if ( function_exists( 'pll__' ) && ! is_admin() && chln_lang() !== chln_default_lang() ) {
		foreach ( chln_translatable_contact_keys() as $key ) {
			$contact[ $key ] = pll__( $contact[ $key ] );
		}
	}
	return $contact;
}

/**
 * 電話號碼的 tel: 連結.
 *
 * @param string $phone 電話.
 * @return string
 */
function chln_tel_url( $phone ) {
	$number = preg_replace( '/[^0-9+]/', '', (string) $phone );
	return $number ? 'tel:' . $number : '';
}

/**
 * 詢價表單（外掛「詢價表單」site-inquiry 處理送出、通知信、詢價紀錄、LINE）：詢價清單接受藥品，通知的品牌與顏色.
 */
add_filter(
	'site_inquiry_item_post_types',
	static function () {
		return array( 'drug' );
	}
);
add_filter(
	'site_inquiry_brand',
	static function () {
		return array(
			'name'        => '嘉林藥品',
			'email_color' => '#1956af',
			'line_color'  => '#1956af',
		);
	}
);
add_filter(
	'site_inquiry_defaults',
	static function ( $defaults ) {
		$defaults['success'] = '已收到您的訊息，我們將於兩個工作日內回覆。';
		return $defaults;
	}
);

/**
 * 有詢價表單的頁面不給快取：表單的 nonce 12～24 小時就過期，被整頁快取後訪客會送出失敗.
 * 主機的快取排除（例如 Cloudways 的 Varnish 設定）是另一層，換主機或推送時可能漏掉.
 */
add_action(
	'template_redirect',
	static function () {
		if ( is_singular() && has_block( 'chln/inquiry' ) ) {
			nocache_headers();
		}
	}
);
