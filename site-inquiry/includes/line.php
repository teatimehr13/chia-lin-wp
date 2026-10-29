<?php
/**
 * LINE Messaging API 推播：詢價 Flex 卡片與純文字錯誤通知.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

/**
 * 推播設定（wp-config.php 的 SITE_INQUIRY_LINE_TOKEN、SITE_INQUIRY_LINE_TO）；沒有設定時回傳 null.
 *
 * @return array{token:string,to:string[]}|null
 */
function site_inquiry_line_config() {
	$token = defined( 'SITE_INQUIRY_LINE_TOKEN' ) ? trim( (string) constant( 'SITE_INQUIRY_LINE_TOKEN' ) ) : '';
	$to    = defined( 'SITE_INQUIRY_LINE_TO' ) ? array_filter( array_map( 'trim', explode( ',', (string) constant( 'SITE_INQUIRY_LINE_TO' ) ) ) ) : array();
	if ( '' === $token || ! $to ) {
		site_inquiry_log( 'wp-config.php 沒有設定 SITE_INQUIRY_LINE_TOKEN／SITE_INQUIRY_LINE_TO，略過 LINE 推播' );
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
function site_inquiry_line_send( $message, $channel ) {
	$config = site_inquiry_line_config();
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
			site_inquiry_log( sprintf( '[%s] %s 失敗（WP_Error）：%s', $channel, $to, $response->get_error_message() ) );
			continue;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			site_inquiry_log( sprintf( '[%s] %s 失敗（HTTP %d）：%s', $channel, $to, $code, wp_remote_retrieve_body( $response ) ) );
		}
	}
}

/**
 * 純文字通知（錯誤通知用）.
 *
 * @param string $text 內容.
 */
function site_inquiry_line_text( $text ) {
	site_inquiry_line_send(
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
function site_inquiry_line_clean( $text, $max_length = 80 ) {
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
function site_inquiry_line_row( $label, $value ) {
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
 * 詢價品項清單：每項一列 48px 縮圖＋「名稱 × 數量」；最多列 10 項，其餘以「另 N 項」帶過（Flex 訊息有 30KB 上限）.
 * LINE 只接受 https 的 JPEG／PNG，其他格式或沒有精選圖片時顯示灰底方塊.
 *
 * @param array $items title、qty、image.
 * @return array
 */
function site_inquiry_line_items( $items ) {
	$max      = 10;
	$contents = array(
		array(
			'type'  => 'text',
			'text'  => '品項',
			'size'  => 'sm',
			'color' => '#777777',
		),
	);
	foreach ( array_slice( $items, 0, $max ) as $item ) {
		$image = (string) ( $item['image'] ?? '' );
		$has_thumb = str_starts_with( $image, 'https://' ) && preg_match( '/\.(jpe?g|png)$/i', (string) wp_parse_url( $image, PHP_URL_PATH ) );
		$thumb     = $has_thumb
			? array(
				'type'        => 'image',
				'url'         => $image,
				'size'        => 'full',
				'aspectMode'  => 'cover',
				'aspectRatio' => '1:1',
			)
			: array(
				'type' => 'filler',
			);

		// 縮圖框只固定寬度，高度由 1:1 的圖片撐開；框固定高度時電腦版 LINE 只顯示灰底、不顯示圖片（手機正常）.
		// 沒有圖片時才固定高度，讓灰底方塊維持正方形.
		$frame = array(
			'type'            => 'box',
			'layout'          => 'vertical',
			'width'           => '48px',
			'flex'            => 0,
			'backgroundColor' => '#f2f2f2',
			'borderColor'     => '#e5e5e5',
			'borderWidth'     => '1px',
			'contents'        => array( $thumb ),
		);
		if ( ! $has_thumb ) {
			$frame['height'] = '48px';
		}

		$contents[] = array(
			'type'     => 'box',
			'layout'   => 'horizontal',
			'spacing'  => 'md',
			'margin'   => 'sm',
			'contents' => array(
				$frame,
				array(
					'type'    => 'text',
					'text'    => site_inquiry_line_clean( $item['title'] ?? '', 60 ) . ' × ' . absint( $item['qty'] ?? 1 ),
					'size'    => 'md',
					'color'   => '#111111',
					'wrap'    => true,
					'gravity' => 'center',
				),
			),
		);
	}
	if ( count( $items ) > $max ) {
		$contents[] = array(
			'type'   => 'text',
			'text'   => sprintf( '…另 %d 項，詳見信件或後台', count( $items ) - $max ),
			'size'   => 'sm',
			'color'  => '#777777',
			'margin' => 'sm',
		);
	}
	return array(
		'type'     => 'box',
		'layout'   => 'vertical',
		'contents' => $contents,
	);
}

/**
 * 一個欄位在卡片中的區塊：多行文字（textarea）標籤在上、內容在下並截短；其他欄位為一列.
 *
 * @param array  $field 欄位定義.
 * @param string $value 內容.
 * @return array
 */
function site_inquiry_line_field( $field, $value ) {
	if ( 'textarea' !== $field['type'] ) {
		return site_inquiry_line_row( $field['label'], site_inquiry_line_clean( $value, 120 ) );
	}
	return array(
		'type'     => 'box',
		'layout'   => 'vertical',
		'margin'   => 'md',
		'contents' => array(
			array(
				'type'  => 'text',
				'text'  => $field['label'],
				'size'  => 'sm',
				'color' => '#777777',
			),
			array(
				'type'   => 'text',
				'text'   => site_inquiry_line_clean( $value, 50 ),
				'size'   => 'md',
				'color'  => '#111111',
				'wrap'   => true,
				'margin' => 'sm',
			),
		),
	);
}

/**
 * 新詢價通知卡片：標題列（品牌名稱）、品項（有詢價清單時為縮圖清單）、各欄位.
 *
 * @param array $data 送出的資料（site_inquiry_handle() 的 $data）.
 */
function site_inquiry_line_card( $data ) {
	$brand    = site_inquiry_brand();
	$items    = array_values( (array) ( $data['items'] ?? array() ) );
	$contents = array(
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
	);
	if ( site_inquiry_item_post_types() ) {
		$contents[] = $items ? site_inquiry_line_items( $items ) : site_inquiry_line_row( '品項', '未指定品項' );
	}
	foreach ( site_inquiry_fields() as $name => $field ) {
		$contents[] = site_inquiry_line_field( $field, (string) ( $data['fields'][ $name ] ?? '' ) );
	}

	$bubble = array(
		'type'   => 'bubble',
		'size'   => 'mega',
		'header' => array(
			'type'            => 'box',
			'layout'          => 'vertical',
			'backgroundColor' => $brand['line_color'],
			'paddingAll'      => '20px',
			'contents'        => array(
				array(
					'type'  => 'text',
					'text'  => '' !== $brand['name'] ? $brand['name'] : '網站',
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
			'contents' => $contents,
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

	site_inquiry_line_send(
		array(
			'type'     => 'flex',
			'altText'  => '新詢價通知',
			'contents' => $bubble,
		),
		'line-flex'
	);
}
