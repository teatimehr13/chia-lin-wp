<?php
/**
 * 網站資訊：聯絡資訊（Footer 與聯絡頁共用，只有一個來源）、詢價表單設定與送出處理.
 *
 * 聯絡資訊與詢價設定存成網站設定（option），並開放給 REST API，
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

/**
 * 詢價表單設定的預設值.
 *
 * @return array<string,string>
 */
function chln_inquiry_defaults() {
	return array(
		'recipient' => 'itsmehenryleee@gmail.com',
		'success'   => '已收到您的訊息，我們將於兩個工作日內回覆。',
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
		register_setting(
			'chln',
			'chln_inquiry',
			array(
				'type'              => 'object',
				'default'           => chln_inquiry_defaults(),
				'sanitize_callback' => static function ( $value ) {
					$value = wp_parse_args( (array) $value, chln_inquiry_defaults() );
					return array(
						'recipient' => sanitize_email( $value['recipient'] ),
						'success'   => sanitize_text_field( $value['success'] ),
					);
				},
				'show_in_rest'      => array(
					'schema' => array(
						'type'       => 'object',
						'properties' => $string_schema( array_keys( chln_inquiry_defaults() ) ),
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
 * 詢價表單設定.
 *
 * @return array<string,string>
 */
function chln_inquiry_settings() {
	$settings = wp_parse_args( (array) get_option( 'chln_inquiry', array() ), chln_inquiry_defaults() );
	// 成功訊息的英文版在「語言 → 翻譯字串」（inc/i18n.php）.
	if ( function_exists( 'pll__' ) && ! is_admin() && chln_lang() !== chln_default_lang() ) {
		$settings['success'] = pll__( $settings['success'] );
	}
	return $settings;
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
 * 詢價表單欄位（name 屬性 => [ 標籤欄位名稱, 是否必填 ]），依表單順序；單位名稱選填.
 *
 * @return array<string,array{0:string,1:bool}>
 */
function chln_inquiry_fields() {
	return array(
		'company' => array( 'companyLabel', false ),
		'name'    => array( 'nameLabel', true ),
		'phone'   => array( 'phoneLabel', true ),
		'email'   => array( 'emailLabel', true ),
		'message' => array( 'messageLabel', true ),
	);
}

/**
 * 詢價表單送出：驗證 → 寄通知信 → 觸發 chln_inquiry_submitted（WPCode 片段以此建立詢價紀錄、推播 LINE）→ 導回原頁面.
 */
function chln_handle_inquiry() {
	$back = wp_get_referer();
	$back = $back ? $back : home_url( '/' );
	$back = remove_query_arg( 'inquiry', $back );

	$redirect = static function ( $status ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'inquiry', $status, $back ) . '#inquiry-form' );
		exit;
	};

	if ( ! isset( $_POST['chln_inquiry_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['chln_inquiry_nonce'] ) ), 'chln_inquiry' ) ) {
		$redirect( 'error' );
	}
	// 防機器人：隱藏欄位有值就當作成功，不寄信.
	if ( ! empty( $_POST['website'] ) ) {
		$redirect( 'sent' );
	}

	$data = array(
		'company' => isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '',
		'name'    => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
		'phone'   => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
		'email'   => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'message' => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
		'items'   => array(),
		'drug'    => '',
		'source'  => esc_url_raw( $back ),
	);
	// 詢價清單（src/modules/inquiry.js，表單每列送出 items[產品 ID]=數量）：只接受已發布的藥品，名稱一律由伺服器取得，
	// 數量 1–9999，最多 50 項.
	$items = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 下方逐項以 absint 處理.
	foreach ( $items as $drug_id => $qty ) {
		$drug_id = absint( $drug_id );
		if ( ! $drug_id || 'drug' !== get_post_type( $drug_id ) || 'publish' !== get_post_status( $drug_id ) ) {
			continue;
		}
		// 英文頁面加入的是英文版藥品：通知信與 LINE 給嘉林員工看，名稱用中文版（預設語言）.
		$zh_id           = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $drug_id, chln_default_lang() ) : 0;
		$data['items'][] = array(
			'title' => get_the_title( $zh_id ? $zh_id : $drug_id ),
			'qty'   => min( 9999, max( 1, absint( $qty ) ) ),
			'image' => (string) get_the_post_thumbnail_url( $drug_id, 'thumbnail' ),
		);
		if ( count( $data['items'] ) >= 50 ) {
			break;
		}
	}
	$data['drug'] = implode(
		'、',
		array_map(
			static function ( $item ) {
				return $item['title'] . ' × ' . $item['qty'];
			},
			$data['items']
		)
	);
	if ( '' === $data['name'] || '' === $data['phone'] || ! is_email( $data['email'] ) || '' === $data['message'] ) {
		$redirect( 'invalid' );
	}

	// 通知信與 LINE 一律用中文（網站預設語系），不論訪客在哪個語言的頁面送出.
	$switched = switch_to_locale( (string) get_option( 'WPLANG', 'zh_TW' ) );
	$settings = chln_inquiry_settings();
	if ( is_email( $settings['recipient'] ) ) {
		wp_mail(
			$settings['recipient'],
			/* translators: %s: 詢價者姓名 */
			sprintf( __( '【新詢價】%s｜嘉林藥品網站', 'chia-lin' ), $data['name'] ),
			chln_inquiry_email( $data ),
			array(
				'Content-Type: text/html; charset=UTF-8',
				'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>',
			)
		);
	}

	/**
	 * 詢價表單送出成功後.
	 *
	 * @param array $data company（單位名稱，選填）、name、phone、email、message、
	 *                    items（詢價清單：title、qty、image 縮圖網址，沒有精選圖片時為空字串）、drug（清單的一行文字「名稱 × 數量、…」，沒有時為空字串）、source（送出頁面網址）.
	 */
	do_action( 'chln_inquiry_submitted', $data );
	if ( $switched ) {
		restore_previous_locale();
	}

	$redirect( 'sent' );
}
add_action( 'admin_post_chln_inquiry', 'chln_handle_inquiry' );
add_action( 'admin_post_nopriv_chln_inquiry', 'chln_handle_inquiry' );

/**
 * 通知信內容（沿用原網站 Bricks 表單的信件版面）.
 *
 * @param array<string,string> $data 表單資料.
 * @return string
 */
function chln_inquiry_email( $data ) {
	$row  = static function ( $label, $value ) {
		return '<tr><td style="width:110px;padding:12px 0;border-bottom:1px solid #eeeeee;color:#777777;font-size:14px;vertical-align:top;">' . esc_html( $label ) . '</td><td style="padding:12px 0;border-bottom:1px solid #eeeeee;color:#111111;font-size:15px;line-height:1.7;vertical-align:top;">' . $value . '</td></tr>';
	};
	// 每個品項一列：56px 縮圖（沒有精選圖片時為灰底方塊）＋名稱 × 數量.
	$items = array_map(
		static function ( $item ) {
			$thumb = empty( $item['image'] )
				? '<div style="width:56px;height:56px;background:#f2f2f2;border:1px solid #e5e5e5;"></div>'
				: '<img src="' . esc_url( $item['image'] ) . '" width="56" height="56" alt="" style="display:block;width:56px;height:56px;object-fit:cover;border:1px solid #e5e5e5;">';
			return '<tr><td style="width:56px;padding:4px 12px 4px 0;vertical-align:middle;">' . $thumb . '</td>'
				. '<td style="padding:4px 0;color:#111111;font-size:15px;line-height:1.5;vertical-align:middle;">' . esc_html( $item['title'] ) . '　×　<strong>' . esc_html( (string) $item['qty'] ) . '</strong></td></tr>';
		},
		(array) ( $data['items'] ?? array() )
	);
	$rows  = ( $items ? $row( __( '詢價品項', 'chia-lin' ), '<table cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">' . implode( '', $items ) . '</table>' ) : '' )
		. ( empty( $data['company'] ) ? '' : $row( __( '單位名稱', 'chia-lin' ), esc_html( $data['company'] ) ) )
		. $row( __( '姓名', 'chia-lin' ), '<strong>' . esc_html( $data['name'] ) . '</strong>' )
		. $row( __( '聯絡電話', 'chia-lin' ), esc_html( $data['phone'] ) )
		. $row( 'Email', '<a href="mailto:' . esc_attr( $data['email'] ) . '" style="color:#2563eb;text-decoration:none;">' . esc_html( $data['email'] ) . '</a>' )
		. $row( __( '留言內容', 'chia-lin' ), nl2br( esc_html( $data['message'] ) ) );

	return '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f5f5f5;padding:20px 0;font-family:Arial,\'Noto Sans TC\',sans-serif;"><tr><td align="center">'
		. '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border:1px solid #e5e5e5;border-collapse:collapse;">'
		. '<tr><td style="background:#f97316;color:#ffffff;padding:18px 22px;font-size:22px;font-weight:700;line-height:1.4;">' . esc_html__( '新詢價通知', 'chia-lin' ) . '</td></tr>'
		. '<tr><td style="padding:22px;"><table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">' . $rows . '</table></td></tr>'
		. '<tr><td style="padding:16px 22px;background:#fafafa;color:#777777;font-size:13px;line-height:1.6;">' . esc_html__( '此信件由嘉林藥品網站詢價表單自動寄出。', 'chia-lin' ) . '<br>' . esc_html__( '請直接回覆此信，即可回覆客戶。', 'chia-lin' ) . '</td></tr>'
		. '</table></td></tr></table>';
}
