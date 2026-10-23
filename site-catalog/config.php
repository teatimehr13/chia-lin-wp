<?php
/**
 * 這個網站的設定（每個案子各自修改）.
 *
 * 相簿欄位 galleries（ACF 免費版沒有相簿）：在編輯畫面多一個「可多選、拖拉排序」的圖片欄位，
 * 存成附件 ID 陣列（meta_key 的值），主題以 site_catalog_gallery_ids( $post_id, $meta_key ) 讀取.
 * 例：array( 'post_type' => 'product', 'meta_key' => 'gallery', 'label' => '產品圖片' ).
 *
 * @package site-catalog
 */

defined( 'ABSPATH' ) || exit;

return array(
	'galleries' => array(
		array(
			'post_type' => 'drug',
			'meta_key'  => 'extra_images',
			'label'     => '額外圖片',
		),
	),
);
