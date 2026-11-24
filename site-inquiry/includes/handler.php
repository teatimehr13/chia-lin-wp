<?php
/**
 * 表單送出（admin-post.php?action=site_inquiry）：驗證（nonce、防機器人欄位、Turnstile、欄位） → 建立詢價紀錄 → 寄通知信 → LINE 推播 → 導回原頁面.
 *
 * 導回時網址加上 ?inquiry=sent|invalid|captcha|error 與 #inquiry-form，主題依 site_inquiry_status() 顯示結果.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

/**
 * 表單的 action 網址.
 *
 * @return string
 */
function site_inquiry_form_action() {
	return admin_url( 'admin-post.php' );
}

/**
 * 表單內的隱藏欄位：action、nonce、防機器人欄位（name="website"，畫面上隱藏，有值就當作機器人）.
 *
 * @param string $trap_label 防機器人欄位的標籤（給讀屏軟體，請留空）.
 */
function site_inquiry_form_fields( $trap_label = '網站（請留空）' ) {
	echo '<input type="hidden" name="action" value="site_inquiry">';
	wp_nonce_field( 'site_inquiry', 'site_inquiry_nonce', false );
	echo '<div class="inquiry-trap" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">'
		. '<label for="inquiry-website">' . esc_html( $trap_label ) . '</label>'
		. '<input type="text" id="inquiry-website" name="website" tabindex="-1" autocomplete="off">'
		. '</div>';
}

/**
 * 送出結果：sent、invalid、captcha（Turnstile 驗證未通過）、error，沒有送出時為空字串.
 *
 * @return string
 */
function site_inquiry_status() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 只讀取送出結果顯示訊息.
	$status = isset( $_GET['inquiry'] ) ? sanitize_key( wp_unslash( $_GET['inquiry'] ) ) : '';
	return in_array( $status, array( 'sent', 'invalid', 'captcha', 'error' ), true ) ? $status : '';
}

/**
 * 詢價清單：表單每列送出 items[產品 ID]=數量.
 * 只接受 site_inquiry_item_post_types() 中已發布的產品，名稱一律由伺服器取得；
 * 有 Polylang 時名稱用預設語言（通知是給網站管理者看的），縮圖用訪客加入的那一筆.
 *
 * @param mixed $raw $_POST['items'].
 * @return array<int,array{id:int,title:string,qty:int,image:string}>
 */
function site_inquiry_parse_items( $raw ) {
	$types  = site_inquiry_item_post_types();
	$limits = site_inquiry_item_limits();
	$items  = array();
	if ( ! $types || ! is_array( $raw ) ) {
		return $items;
	}
	foreach ( $raw as $post_id => $qty ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! in_array( get_post_type( $post_id ), $types, true ) || 'publish' !== get_post_status( $post_id ) ) {
			continue;
		}
		$title_id = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $post_id, (string) pll_default_language() ) : 0;
		$items[]  = array(
			'id'    => $post_id,
			'title' => (string) get_post_field( 'post_title', $title_id ? $title_id : $post_id ),
			'qty'   => min( (int) $limits['qty'], max( 1, absint( $qty ) ) ),
			'image' => (string) get_the_post_thumbnail_url( $post_id, 'thumbnail' ),
		);
		if ( count( $items ) >= (int) $limits['items'] ) {
			break;
		}
	}
	return $items;
}

/**
 * 處理送出.
 */
function site_inquiry_handle() {
	$back = wp_get_referer();
	$back = remove_query_arg( 'inquiry', $back ? $back : home_url( '/' ) );

	$redirect = static function ( $status ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'inquiry', $status, $back ) . '#inquiry-form' );
		exit;
	};

	if ( ! isset( $_POST['site_inquiry_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['site_inquiry_nonce'] ) ), 'site_inquiry' ) ) {
		$redirect( 'error' );
	}
	// 防機器人：隱藏欄位有值就當作成功，不處理.
	if ( ! empty( $_POST['website'] ) ) {
		$redirect( 'sent' );
	}
	// Cloudflare Turnstile（沒有設定金鑰時略過）.
	if ( ! site_inquiry_turnstile_verify() ) {
		$redirect( 'captcha' );
	}

	$data  = array(
		'fields' => array(),
		'items'  => site_inquiry_parse_items( $_POST['items'] ?? null ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- 只取 ID 與數量，逐項以 absint 處理.
		'source' => esc_url_raw( $back ),
	);
	$valid = true;
	foreach ( site_inquiry_fields() as $name => $field ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 依欄位類型以 site_inquiry_sanitize() 處理.
		$value                   = isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? site_inquiry_sanitize( $field['type'], wp_unslash( $_POST[ $name ] ) ) : '';
		$data['fields'][ $name ] = $value;
		if ( ( $field['required'] && '' === $value ) || ( 'email' === $field['type'] && '' !== $value && ! is_email( $value ) ) ) {
			$valid = false;
		}
	}
	$data['items_text'] = implode(
		'、',
		array_map(
			static function ( $item ) {
				return $item['title'] . ' × ' . $item['qty'];
			},
			$data['items']
		)
	);

	/**
	 * 額外的驗證（例如至少要有一項詢價品項）.
	 *
	 * @param bool  $valid 欄位檢查的結果.
	 * @param array $data  送出的資料.
	 */
	if ( ! apply_filters( 'site_inquiry_is_valid', $valid, $data ) ) {
		$redirect( 'invalid' );
	}

	$post_id = site_inquiry_create_record( $data );
	site_inquiry_send_email( $data );
	if ( is_wp_error( $post_id ) ) {
		site_inquiry_line_text( "⚠️ 詢價寫入後台失敗\n" . $post_id->get_error_message() );
	} else {
		site_inquiry_line_card( $data );
	}

	/**
	 * 詢價送出後（已建立紀錄、寄信、推播）.
	 *
	 * @param array        $data    fields（欄位名稱 => 值）、items（id、title、qty、image）、items_text（「名稱 × 數量、…」）、source（送出頁面網址）.
	 * @param int|WP_Error $post_id 詢價紀錄 ID.
	 */
	do_action( 'site_inquiry_submitted', $data, $post_id );

	$redirect( 'sent' );
}
add_action( 'admin_post_site_inquiry', 'site_inquiry_handle' );
add_action( 'admin_post_nopriv_site_inquiry', 'site_inquiry_handle' );

/**
 * 建立詢價紀錄.
 *
 * @param array $data 送出的資料.
 * @return int|WP_Error
 */
function site_inquiry_create_record( $data ) {
	$meta = array(
		'inquiry_items'  => $data['items_text'],
		'inquiry_status' => site_inquiry_statuses()[0],
		'inquiry_note'   => '',
		'inquiry_time'   => current_time( 'mysql' ),
		'inquiry_source' => $data['source'],
	);
	foreach ( $data['fields'] as $name => $value ) {
		$meta[ 'inquiry_' . $name ] = $value;
	}
	$post_id = wp_insert_post(
		array(
			'post_type'   => 'inquiry',
			'post_status' => 'publish',
			'post_title'  => site_inquiry_title( $data['items_text'], (string) ( $data['fields']['name'] ?? '' ) ),
			'meta_input'  => $meta,
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		site_inquiry_log( '詢價紀錄建立失敗：' . $post_id->get_error_message() );
	}
	return $post_id;
}
