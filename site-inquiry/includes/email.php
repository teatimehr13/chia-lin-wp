<?php
/**
 * 通知信：寄到設定的收件人，Reply-To 是詢價者，直接回覆即可回給客戶.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

/**
 * 寄出通知信；收件人不是有效 Email 時不寄.
 *
 * @param array $data 送出的資料（site_inquiry_handle() 的 $data）.
 * @return bool 是否寄出成功.
 */
function site_inquiry_send_email( $data ) {
	$recipient = (string) site_inquiry_raw_settings()['recipient'];
	if ( ! is_email( $recipient ) ) {
		site_inquiry_log( '通知信收件人不是有效的 Email，略過寄信' );
		return false;
	}
	$name    = (string) ( $data['fields']['name'] ?? '' );
	$email   = (string) ( $data['fields']['email'] ?? '' );
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	// 只放 Email：wp_mail() 會先用逗號切開 Reply-To 再解析名稱，姓名有逗號時回覆對象會錯（加引號也一樣）.
	if ( is_email( $email ) ) {
		$headers[] = 'Reply-To: ' . $email;
	}
	$sent = wp_mail(
		$recipient,
		sprintf( '【新詢價】%1$s｜%2$s網站', '' !== $name ? $name : '未具名', site_inquiry_brand()['name'] ),
		site_inquiry_email_body( $data ),
		$headers
	);
	if ( ! $sent ) {
		site_inquiry_log( '通知信寄送失敗' );
	}
	return $sent;
}

/**
 * 通知信內容：標題列、詢價品項（縮圖＋名稱 × 數量）、各欄位.
 *
 * @param array $data 送出的資料.
 * @return string
 */
function site_inquiry_email_body( $data ) {
	$brand = site_inquiry_brand();
	$row   = static function ( $label, $value ) {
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
	$rows  = $items ? $row( '詢價品項', '<table cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">' . implode( '', $items ) . '</table>' ) : '';
	foreach ( site_inquiry_fields() as $name => $field ) {
		$value = (string) ( $data['fields'][ $name ] ?? '' );
		if ( '' === $value && ! $field['required'] ) {
			continue;
		}
		if ( 'email' === $field['type'] ) {
			$html = '<a href="mailto:' . esc_attr( $value ) . '" style="color:#2563eb;text-decoration:none;">' . esc_html( $value ) . '</a>';
		} elseif ( 'name' === $name ) {
			$html = '<strong>' . esc_html( $value ) . '</strong>';
		} else {
			$html = nl2br( esc_html( $value ) );
		}
		$rows .= $row( $field['label'], $html );
	}

	return '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f5f5f5;padding:20px 0;font-family:Arial,\'Noto Sans TC\',sans-serif;"><tr><td align="center">'
		. '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border:1px solid #e5e5e5;border-collapse:collapse;">'
		. '<tr><td style="background:' . esc_attr( $brand['email_color'] ) . ';color:#ffffff;padding:18px 22px;font-size:22px;font-weight:700;line-height:1.4;">新詢價通知</td></tr>'
		. '<tr><td style="padding:22px;"><table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">' . $rows . '</table></td></tr>'
		. '<tr><td style="padding:16px 22px;background:#fafafa;color:#777777;font-size:13px;line-height:1.6;">' . esc_html( sprintf( '此信件由%s網站詢價表單自動寄出。', $brand['name'] ) ) . '<br>請直接回覆此信，即可回覆客戶。</td></tr>'
		. '</table></td></tr></table>';
}
