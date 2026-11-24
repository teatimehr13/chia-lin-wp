<?php
/**
 * Plugin Name: 詢價表單
 * Description: 詢價表單的送出處理：驗證（可加 Cloudflare Turnstile）、寄通知信、後台詢價紀錄（可改狀態與內部備註）、LINE 推播。表單外觀由主題的區塊負責，外掛只處理送出與資料。
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * Text Domain: site-inquiry
 * License: GPLv2 or later
 *
 * 主題的表單送到 site_inquiry_form_action()，表單內呼叫 site_inquiry_form_fields() 輸出隱藏欄位；
 * 欄位、詢價清單的產品類型、通知信與 LINE 的品牌都以 filter 調整，說明見 README.md.
 *
 * LINE 設定寫在 wp-config.php（不要放進程式碼或資料庫）：
 *   define( 'SITE_INQUIRY_LINE_TOKEN', 'Messaging API 的 Channel access token' );
 *   define( 'SITE_INQUIRY_LINE_TO', '收件的 userId 或 groupId，多個以逗號分隔' );
 * 沒有設定時只寄信、建立詢價紀錄，不推播.
 *
 * Cloudflare Turnstile（選用）也寫在 wp-config.php，主題在送出按鈕前呼叫 site_inquiry_captcha()：
 *   define( 'SITE_INQUIRY_TURNSTILE_SITE_KEY', 'Site key' );
 *   define( 'SITE_INQUIRY_TURNSTILE_SECRET', 'Secret key' );
 * 沒有設定時不輸出驗證元件、不驗證.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/fields.php';
require_once __DIR__ . '/includes/post-type.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/email.php';
require_once __DIR__ . '/includes/line.php';
require_once __DIR__ . '/includes/turnstile.php';
require_once __DIR__ . '/includes/handler.php';

/**
 * 詢價狀態選項（第一個是新詢價的狀態）.
 *
 * @return string[]
 */
function site_inquiry_statuses() {
	return (array) apply_filters( 'site_inquiry_statuses', array( '待回覆', '已回覆', '已成交', '無效詢價' ) );
}

/**
 * 通知信與 LINE 卡片的品牌：名稱（預設為網站標題）、通知信標題列顏色、LINE 卡片標題列顏色.
 *
 * @return array{name:string,email_color:string,line_color:string}
 */
function site_inquiry_brand() {
	return wp_parse_args(
		(array) apply_filters( 'site_inquiry_brand', array() ),
		array(
			'name'        => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'email_color' => '#333333',
			'line_color'  => '#333333',
		)
	);
}

/**
 * 記錄錯誤到 debug.log（WP_DEBUG_LOG 開啟時）.
 *
 * @param string $message 訊息.
 */
function site_inquiry_log( $message ) {
	error_log( '[site-inquiry] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- 寄信、推播失敗需要留下紀錄供排查.
}
