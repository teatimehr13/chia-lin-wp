<?php
/**
 * Cloudflare Turnstile（選用）：表單內輸出驗證元件，送出時向 siteverify 確認.
 *
 * 金鑰寫在 wp-config.php（SITE_INQUIRY_TURNSTILE_SITE_KEY、SITE_INQUIRY_TURNSTILE_SECRET），兩個都有才啟用；
 * 沒有設定時不輸出元件、不載入 Cloudflare 的 JS、送出時不驗證.
 * Managed／Non-interactive／Invisible 在 Cloudflare 後台的 widget 設定切換，程式碼不用改.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turnstile 金鑰；沒有設定（或只設了一個）時回傳 null.
 *
 * @return array{site_key:string,secret:string}|null
 */
function site_inquiry_turnstile_config() {
	$site_key = defined( 'SITE_INQUIRY_TURNSTILE_SITE_KEY' ) ? trim( (string) constant( 'SITE_INQUIRY_TURNSTILE_SITE_KEY' ) ) : '';
	$secret   = defined( 'SITE_INQUIRY_TURNSTILE_SECRET' ) ? trim( (string) constant( 'SITE_INQUIRY_TURNSTILE_SECRET' ) ) : '';
	if ( '' === $site_key || '' === $secret ) {
		// 兩個都沒設定是正常的（不用 Turnstile）；只設了一個多半是漏了，留下紀錄.
		if ( '' !== $site_key . $secret ) {
			site_inquiry_log( 'wp-config.php 只設定了 SITE_INQUIRY_TURNSTILE_SITE_KEY／SITE_INQUIRY_TURNSTILE_SECRET 其中一個，略過 Turnstile' );
		}
		return null;
	}
	return array(
		'site_key' => $site_key,
		'secret'   => $secret,
	);
}

/**
 * 表單內的驗證元件（放在送出按鈕前）；只有呼叫的頁面會載入 Cloudflare 的 JS.
 * 外層 .inquiry-captcha 給主題排版；Invisible 模式下元件不佔空間.
 */
function site_inquiry_captcha() {
	$config = site_inquiry_turnstile_config();
	if ( ! $config ) {
		return;
	}
	// Cloudflare 要求直接從官方網址載入、不加版本參數.
	// phpcs:disable WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script(
		'site-inquiry-turnstile',
		'https://challenges.cloudflare.com/turnstile/v0/api.js',
		array(),
		null,
		array(
			'strategy'  => 'async',
			'in_footer' => true,
		)
	);
	// phpcs:enable
	// 語言跟著頁面（有 Polylang 時是目前語言），不跟瀏覽器：zh_TW → zh-TW.
	$language = str_replace( '_', '-', get_locale() );
	echo '<div class="inquiry-captcha"><div class="cf-turnstile" data-sitekey="' . esc_attr( $config['site_key'] ) . '" data-size="flexible" data-language="' . esc_attr( $language ) . '"></div></div>';
}

/**
 * 送出時驗證 Turnstile；沒有設定金鑰時一律通過.
 * siteverify 連不上或回應異常時寫 log、推 LINE 警告（一小時最多一則），並視為驗證失敗.
 *
 * @return bool
 */
function site_inquiry_turnstile_verify() {
	$config = site_inquiry_turnstile_config();
	if ( ! $config ) {
		return true;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- site_inquiry_handle() 已驗證 nonce.
	$token = isset( $_POST['cf-turnstile-response'] ) && is_string( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
	if ( '' === $token ) {
		return false;
	}

	$response = wp_remote_post(
		'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		array(
			'timeout' => 10,
			'body'    => array(
				'secret'   => $config['secret'],
				'response' => $token,
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		site_inquiry_turnstile_alert( 'WP_Error：' . $response->get_error_message() );
		return false;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code ) {
		site_inquiry_turnstile_alert( sprintf( 'HTTP %d：%s', $code, wp_remote_retrieve_body( $response ) ) );
		return false;
	}
	$result = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $result ) ) {
		site_inquiry_turnstile_alert( '回應不是 JSON：' . wp_remote_retrieve_body( $response ) );
		return false;
	}
	if ( empty( $result['success'] ) ) {
		site_inquiry_log( 'Turnstile 驗證未通過：' . implode( ', ', (array) ( $result['error-codes'] ?? array() ) ) );
		return false;
	}
	return true;
}

/**
 * Siteverify 連線失敗：寫 log；推 LINE 警告，一小時最多一則（Cloudflare 故障期間不會每次送出都推）.
 *
 * @param string $message 錯誤內容.
 */
function site_inquiry_turnstile_alert( $message ) {
	site_inquiry_log( 'Turnstile siteverify 失敗，詢價未送出（' . $message . '）' );
	if ( get_transient( 'site_inquiry_turnstile_alerted' ) ) {
		return;
	}
	set_transient( 'site_inquiry_turnstile_alerted', 1, HOUR_IN_SECONDS );
	site_inquiry_line_text( "⚠️ Turnstile 驗證服務連不上，詢價無法送出\n" . site_inquiry_line_clean( $message, 200 ) . "\n（一小時內不再重複通知，詳細記錄在 debug.log）" );
}
