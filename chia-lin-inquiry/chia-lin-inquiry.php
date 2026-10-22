<?php
/**
 * Plugin Name: 嘉林藥品詢價
 * Description: 詢價紀錄（後台「詢價」）與 LINE 推播。接收主題 chia-lin 詢價表單送出的 chln_inquiry_submitted；取代原本 WPCode 片段「line notify + 詢價cpt」。
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * Text Domain: chia-lin-inquiry
 * License: GPLv2 or later
 *
 * LINE 設定寫在 wp-config.php（不要放進程式碼或資料庫）：
 *   define( 'CHLN_LINE_TOKEN', 'Messaging API 的 Channel access token' );
 *   define( 'CHLN_LINE_TO', '收件的 userId 或 groupId，多個以逗號分隔' );
 * 沒有設定時只建立詢價紀錄，不推播（會在 debug.log 留一行 [chln-inquiry] 紀錄）.
 *
 * @package chia-lin-inquiry
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/post-type.php';
require_once __DIR__ . '/includes/line.php';
require_once __DIR__ . '/includes/admin.php';

/**
 * 詢價狀態選項.
 *
 * @return string[]
 */
function chln_inquiry_statuses() {
	return array( '待回覆', '已回覆', '已成交', '無效詢價' );
}

/**
 * 主題詢價表單送出後：建立詢價紀錄並推播 LINE.
 *
 * @param array $data company（單位名稱）、name、phone、email、message、drug（詢價清單「名稱 × 數量、…」，沒有時為空）、
 *                    items（詢價清單：title、qty、image 縮圖網址）、source（送出頁面網址）.
 */
function chln_inquiry_record( $data ) {
	$data    = wp_parse_args(
		(array) $data,
		array(
			'company' => '',
			'name'    => '',
			'phone'   => '',
			'email'   => '',
			'message' => '',
			'drug'    => '',
			'items'   => array(),
			'source'  => '',
		)
	);
	$company = sanitize_text_field( $data['company'] );
	$name    = sanitize_text_field( $data['name'] );
	$email   = sanitize_email( $data['email'] );
	$phone   = sanitize_text_field( $data['phone'] );
	$message = sanitize_textarea_field( $data['message'] );
	$drug    = sanitize_text_field( $data['drug'] );
	$drug    = '' !== $drug ? $drug : '未指定品項';

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'inquiry',
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s — %s', $drug, $name ? $name : '未具名' ),
			'meta_input'  => array(
				'inquiry_drug'    => $drug,
				'inquiry_company' => $company,
				'inquiry_name'    => $name,
				'inquiry_email'   => $email,
				'inquiry_phone'   => $phone,
				'inquiry_message' => $message,
				'inquiry_status'  => '待回覆',
				'inquiry_note'    => '',
				'inquiry_time'    => current_time( 'mysql' ),
				'inquiry_source'  => esc_url_raw( $data['source'] ),
			),
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		chln_inquiry_line_text( "⚠️ 詢價寫入後台失敗\n" . $post_id->get_error_message() );
		return;
	}

	chln_inquiry_line_card(
		array(
			'items'   => is_array( $data['items'] ) ? $data['items'] : array(),
			'drug'    => $drug,
			'company' => $company,
			'name'    => $name,
			'email'   => $email,
			'phone'   => $phone,
			'message' => $message,
		)
	);
}
add_action( 'chln_inquiry_submitted', 'chln_inquiry_record' );

/**
 * 記錄錯誤到 debug.log（WP_DEBUG_LOG 開啟時）.
 *
 * @param string $message 訊息.
 */
function chln_inquiry_log( $message ) {
	error_log( '[chln-inquiry] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- 推播失敗需要留下紀錄供排查.
}
