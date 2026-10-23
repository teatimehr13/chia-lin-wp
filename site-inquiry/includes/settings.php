<?php
/**
 * 詢價設定（網站設定 site_inquiry）：通知信收件人、送出成功的訊息.
 *
 * 開放給 REST API，主題的表單區塊在編輯器中以 useEntityProp( 'root', 'site', 'site_inquiry' ) 讀寫.
 * 有 Polylang 時，成功訊息在「語言 → 翻譯字串」翻譯，前台依目前語言顯示.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

/**
 * 設定的預設值（收件人預設為網站管理員 Email）.
 *
 * @return array{recipient:string,success:string}
 */
function site_inquiry_defaults() {
	return wp_parse_args(
		(array) apply_filters( 'site_inquiry_defaults', array() ),
		array(
			'recipient' => (string) get_option( 'admin_email' ),
			'success'   => '已收到您的訊息，我們將盡快回覆。',
		)
	);
}

/**
 * 設定的原文（預設語言，不翻譯）.
 *
 * @return array{recipient:string,success:string}
 */
function site_inquiry_raw_settings() {
	return wp_parse_args( (array) get_option( 'site_inquiry', array() ), site_inquiry_defaults() );
}

/**
 * 設定；前台在非預設語言時，成功訊息換成翻譯.
 *
 * @return array{recipient:string,success:string}
 */
function site_inquiry_settings() {
	$settings = site_inquiry_raw_settings();
	if ( function_exists( 'pll__' ) && function_exists( 'pll_current_language' ) && ! is_admin() && pll_current_language() !== pll_default_language() ) {
		$settings['success'] = pll__( $settings['success'] );
	}
	return $settings;
}

add_action(
	'init',
	static function () {
		register_setting(
			'site_inquiry',
			'site_inquiry',
			array(
				'type'              => 'object',
				'default'           => site_inquiry_defaults(),
				'sanitize_callback' => static function ( $value ) {
					$value = wp_parse_args( (array) $value, site_inquiry_defaults() );
					return array(
						'recipient' => sanitize_email( $value['recipient'] ),
						'success'   => sanitize_text_field( $value['success'] ),
					);
				},
				'show_in_rest'      => array(
					'schema' => array(
						'type'       => 'object',
						'properties' => array(
							'recipient' => array( 'type' => 'string' ),
							'success'   => array( 'type' => 'string' ),
						),
					),
				),
			)
		);

		// 成功訊息給「語言 → 翻譯字串」翻譯.
		$success = (string) site_inquiry_raw_settings()['success'];
		if ( function_exists( 'pll_register_string' ) && '' !== $success ) {
			pll_register_string( 'site_inquiry_success', $success, 'site-inquiry', true );
		}
	},
	20
);
