<?php
/**
 * 表單欄位與詢價清單.
 *
 * 欄位以 site_inquiry_fields 調整（增減、改必填）；每個欄位存成詢價紀錄的 inquiry_{name}，
 * 後台列表、詳細資料、通知信、LINE 都依這份清單.
 * 詢價清單（訪客把產品加入清單後一起詢價）以 site_inquiry_item_post_types 指定產品的文章類型，預設沒有.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

/**
 * 表單欄位，依表單順序.
 *
 * - label：後台、通知信、LINE 的欄位名稱（前台的欄位名稱由主題決定）.
 * - type：text、tel、email、textarea；email 會檢查格式.
 * - required：是否必填.
 * - autocomplete：前台 input 的 autocomplete.
 * - list：是否顯示在後台列表.
 *
 * @return array<string,array{label:string,type:string,required:bool,autocomplete:string,list:bool}>
 */
function site_inquiry_fields() {
	$fields = (array) apply_filters(
		'site_inquiry_fields',
		array(
			'company' => array(
				'label'        => '單位名稱',
				'type'         => 'text',
				'required'     => false,
				'autocomplete' => 'organization',
				'list'         => true,
			),
			'name'    => array(
				'label'        => '姓名',
				'type'         => 'text',
				'required'     => true,
				'autocomplete' => 'name',
				'list'         => true,
			),
			'phone'   => array(
				'label'        => '聯絡電話',
				'type'         => 'tel',
				'required'     => true,
				'autocomplete' => 'tel',
				'list'         => true,
			),
			'email'   => array(
				'label'        => 'Email',
				'type'         => 'email',
				'required'     => true,
				'autocomplete' => 'email',
				'list'         => true,
			),
			'message' => array(
				'label'        => '留言內容',
				'type'         => 'textarea',
				'required'     => true,
				'autocomplete' => 'off',
				'list'         => false,
			),
		)
	);
	foreach ( $fields as $name => $field ) {
		$fields[ $name ] = wp_parse_args(
			(array) $field,
			array(
				'label'        => $name,
				'type'         => 'text',
				'required'     => false,
				'autocomplete' => 'off',
				'list'         => false,
			)
		);
	}
	return $fields;
}

/**
 * 依欄位類型清理輸入.
 *
 * @param string $type  欄位類型.
 * @param mixed  $value 輸入.
 * @return string
 */
function site_inquiry_sanitize( $type, $value ) {
	if ( 'email' === $type ) {
		return sanitize_email( (string) $value );
	}
	if ( 'textarea' === $type ) {
		return sanitize_textarea_field( (string) $value );
	}
	return sanitize_text_field( (string) $value );
}

/**
 * 詢價清單接受的產品文章類型；空陣列表示沒有詢價清單.
 *
 * @return string[]
 */
function site_inquiry_item_post_types() {
	return (array) apply_filters( 'site_inquiry_item_post_types', array() );
}

/**
 * 詢價清單的上限：最多幾項、每項最大數量.
 *
 * @return array{items:int,qty:int}
 */
function site_inquiry_item_limits() {
	return wp_parse_args(
		(array) apply_filters( 'site_inquiry_item_limits', array() ),
		array(
			'items' => 50,
			'qty'   => 9999,
		)
	);
}
