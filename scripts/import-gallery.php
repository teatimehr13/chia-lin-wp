<?php
/**
 * 藥品相簿：把 extra_images 中的外部圖片網址（舊網站）下載進媒體庫，改存附件 ID 陣列.
 *
 * custom-gallery-metabox 與主題（chln_drug_gallery_ids）都讀附件 ID 陣列；匯入時留下的
 * 「網址|網址」字串主題不會顯示。已經是 ID 陣列的藥品不處理；可重複執行.
 *
 * 用法：wp eval-file import-gallery.php          （試跑，只列出要處理的項目）
 *       wp eval-file import-gallery.php run      （實際下載並更新）
 */

// phpcs:disable -- 一次性資料整理腳本，不隨主題打包.

require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$run = 'run' === ( $args[0] ?? '' );
global $wpdb;

$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'extra_images' AND meta_value LIKE 'http%'" );
echo ( $run ? '執行' : '試跑' ) . '：' . count( $rows ) . " 筆藥品\n";

foreach ( $rows as $row ) {
	$post_id = (int) $row->post_id;
	$urls    = array_values( array_filter( array_map( 'trim', explode( '|', $row->meta_value ) ) ) );
	echo "\n#{$post_id} " . get_the_title( $post_id ) . '（' . count( $urls ) . " 張）\n";

	$ids = array();
	foreach ( $urls as $index => $url ) {
		// 已經匯入過（以來源網址記錄）就沿用.
		$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_chln_source_url' AND meta_value = %s LIMIT 1", $url ) );
		if ( $existing ) {
			echo "  沿用 #{$existing} {$url}\n";
			$ids[] = $existing;
			continue;
		}
		if ( ! $run ) {
			echo "  下載 {$url}\n";
			continue;
		}
		$alt = get_the_title( $post_id ) . ' 圖片 ' . ( $index + 2 );
		$id  = media_sideload_image( $url, $post_id, $alt, 'id' );
		if ( is_wp_error( $id ) ) {
			echo '  失敗 ' . $url . '：' . $id->get_error_message() . "\n";
			continue 2; // 有一張失敗就不改這筆藥品，保留原本的網址.
		}
		update_post_meta( $id, '_chln_source_url', $url );
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		echo "  完成 #{$id} {$url}\n";
		$ids[] = (int) $id;
	}

	if ( $run && count( $ids ) === count( $urls ) ) {
		update_post_meta( $post_id, 'extra_images', $ids );
		echo '  extra_images → ' . wp_json_encode( $ids ) . "\n";
	}
}
