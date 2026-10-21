<?php
/**
 * LINE Messaging API 推播：詢價 Flex 卡片與純文字錯誤通知.
 *
 * @package chia-lin-inquiry
 */

defined( 'ABSPATH' ) || exit;

/**
 * 推播設定（wp-config.php 的 CHLN_LINE_TOKEN、CHLN_LINE_TO）；沒有設定時回傳 null.
 *
 * @return array{token:string,to:string[]}|null
 */
function chln_inquiry_line_config() {
	$token = defined( 'CHLN_LINE_TOKEN' ) ? trim( (string) constant( 'CHLN_LINE_TOKEN' ) ) : '';
	$to    = defined( 'CHLN_LINE_TO' ) ? array_filter( array_map( 'trim', explode( ',', (string) constant( 'CHLN_LINE_TO' ) ) ) ) : array();
	if ( '' === $token || ! $to ) {
		chln_inquiry_log( 'wp-config.php 沒有設定 CHLN_LINE_TOKEN／CHLN_LINE_TO，略過 LINE 推播' );
		return null;
	}
	return array(
		'token' => $token,
		'to'    => array_values( $to ),
	);
}

/**
 * 送出一則訊息給每個收件者.
 *
 * @param array  $message LINE message 物件.
 * @param string $channel 記錄用名稱.
 */
function chln_inquiry_line_send( $message, $channel ) {
	$config = chln_inquiry_line_config();
	if ( ! $config ) {
		return;
	}
	foreach ( $config['to'] as $to ) {
		$response = wp_remote_post(
			'https://api.line.me/v2/bot/message/push',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $config['token'],
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'to'       => $to,
						'messages' => array( $message ),
					),
					JSON_UNESCAPED_UNICODE
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			chln_inquiry_log( sprintf( '[%s] %s 失敗（WP_Error）：%s', $channel, $to, $response->get_error_message() ) );
			continue;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			chln_inquiry_log( sprintf( '[%s] %s 失敗（HTTP %d）：%s', $channel, $to, $code, wp_remote_retrieve_body( $response ) ) );
		}
	}
}

/**
 * 純文字通知（錯誤通知用）.
 *
 * @param string $text 內容.
 */
function chln_inquiry_line_text( $text ) {
	chln_inquiry_line_send(
		array(
			'type' => 'text',
			'text' => $text,
		),
		'line'
	);
}

/**
 * 推播用文字：去除標籤、合併空白、超過長度加「…」.
 *
 * @param string $text       文字.
 * @param int    $max_length 最大長度.
 * @return string
 */
function chln_inquiry_line_clean( $text, $max_length = 80 ) {
	$text = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );
	if ( '' === $text ) {
		return '—';
	}
	return mb_strlen( $text ) > $max_length ? mb_substr( $text, 0, $max_length ) . '…' : $text;
}

/**
 * Flex 卡片的一列（標籤＋內容）.
 *
 * @param string $label 標籤.
 * @param string $value 內容.
 * @return array
 */
function chln_inquiry_line_row( $label, $value ) {
	return array(
		'type'     => 'box',
		'layout'   => 'baseline',
		'spacing'  => 'sm',
		'contents' => array(
			array(
				'type'  => 'text',
				'text'  => $label,
				'size'  => 'sm',
				'color' => '#777777',
				'flex'  => 2,
			),
			array(
				'type'  => 'text',
				'text'  => $value ? $value : '—',
				'size'  => 'md',
				'color' => '#111111',
				'wrap'  => true,
				'flex'  => 5,
			),
		),
	);
}

/**
 * 新詢價通知卡片（與原 WPCode 片段相同的版面）.
 *
 * @param array $data drug、company、name、email、phone、message.
 */
function chln_inquiry_line_card( $data ) {
	$message = chln_inquiry_line_clean( $data['message'] ?? '', 50 );
	$bubble  = array(
		'type'   => 'bubble',
		'size'   => 'mega',
		'header' => array(
			'type'            => 'box',
			'layout'          => 'vertical',
			'backgroundColor' => '#1956af',
			'paddingAll'      => '20px',
			'contents'        => array(
				array(
					'type'  => 'text',
					'text'  => '嘉林藥品',
					'color' => '#FFFFFF',
					'size'  => 'sm',
				),
				array(
					'type'   => 'text',
					'text'   => '新詢價通知',
					'color'  => '#FFFFFF',
					'size'   => 'xl',
					'weight' => 'bold',
					'margin' => 'sm',
				),
			),
		),
		'body'   => array(
			'type'     => 'box',
			'layout'   => 'vertical',
			'spacing'  => 'md',
			'contents' => array(
				array(
					'type'   => 'text',
					'text'   => '詢價資料',
					'weight' => 'bold',
					'size'   => 'lg',
					'color'  => '#111111',
				),
				array(
					'type'   => 'separator',
					'margin' => 'md',
				),
				chln_inquiry_line_row( '品項', chln_inquiry_line_clean( $data['drug'] ?? '未指定品項', 200 ) ),
				chln_inquiry_line_row( '單位', chln_inquiry_line_clean( $data['company'] ?? '', 80 ) ),
				chln_inquiry_line_row( '客戶', chln_inquiry_line_clean( $data['name'] ?? '未具名', 80 ) ),
				chln_inquiry_line_row( 'Email', chln_inquiry_line_clean( $data['email'] ?? '未留', 120 ) ),
				chln_inquiry_line_row( '電話', chln_inquiry_line_clean( $data['phone'] ?? '未留', 40 ) ),
				array(
					'type'     => 'box',
					'layout'   => 'vertical',
					'margin'   => 'md',
					'contents' => array(
						array(
							'type'  => 'text',
							'text'  => '留言',
							'size'  => 'sm',
							'color' => '#777777',
						),
						array(
							'type'   => 'text',
							'text'   => $message,
							'size'   => 'md',
							'color'  => '#111111',
							'wrap'   => true,
							'margin' => 'sm',
						),
					),
				),
			),
		),
		'footer' => array(
			'type'     => 'box',
			'layout'   => 'vertical',
			'spacing'  => 'sm',
			'contents' => array(
				array(
					'type'  => 'text',
					'text'  => '已同步寄到公司信箱，並存入網站後台。',
					'size'  => 'sm',
					'color' => '#777777',
					'align' => 'center',
					'wrap'  => true,
				),
			),
		),
	);

	chln_inquiry_line_send(
		array(
			'type'     => 'flex',
			'altText'  => '新詢價通知',
			'contents' => $bubble,
		),
		'line-flex'
	);
}
