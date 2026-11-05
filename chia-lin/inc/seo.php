<?php
/**
 * 搜尋與分享：meta description、Open Graph（LINE、Facebook 的分享預覽）、網站小圖示.
 *
 * 沒裝 SEO 外掛，由主題輸出。網站小圖示在後台「外觀 → 自訂 → 網站識別」設定後改用設定的圖.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 目前頁面的說明文字（搜尋結果與分享預覽共用）.
 *
 * @return string
 */
function chln_meta_description() {
	$default = __( '結合台灣藥廠與生技公司產品的專業代理商，服務醫院、診所與藥局，持續開發自有學名藥。', 'chia-lin' );
	$text    = '';

	if ( is_singular( 'drug' ) ) {
		$id     = get_queried_object_id();
		$fields = chln_drug_fields();
		$parts  = array();
		foreach ( array( 'indication', 'ingredient' ) as $key ) {
			$value = trim( wp_strip_all_tags( (string) get_post_meta( $id, $key, true ) ) );
			if ( '' !== $value ) {
				/* translators: 1: 欄位名稱, 2: 欄位內容 */
				$parts[] = sprintf( __( '%1$s：%2$s', 'chia-lin' ), $fields[ $key ], $value );
			}
		}
		$text = implode( __( '；', 'chia-lin' ), $parts );
	} elseif ( is_singular() && ! is_front_page() ) {
		$post = get_queried_object();
		$text = has_excerpt( $post ) ? $post->post_excerpt : excerpt_remove_blocks( $post->post_content );
	} elseif ( is_tax() || is_category() ) {
		$text = term_description();
	}

	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );
	return '' === $text ? $default : wp_html_excerpt( $text, 110, '…' );
}

/**
 * 分享圖：有主圖的單篇（藥品、消息）用主圖，其他頁面用主題的預設圖（網站圖示，600×600）.
 *
 * @return array{url: string, width: int, height: int}
 */
function chln_share_image() {
	if ( is_singular() && ! is_front_page() && has_post_thumbnail() ) {
		$image = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
		if ( $image ) {
			return array(
				'url'    => $image[0],
				'width'  => (int) $image[1],
				'height' => (int) $image[2],
			);
		}
	}
	// 網址帶檔案修改時間：換圖後 Cloudflare 與 LINE 的快取會抓新的.
	return array(
		'url'    => add_query_arg( 'v', (string) filemtime( get_theme_file_path( 'assets/images/share.jpg' ) ), get_theme_file_uri( 'assets/images/share.jpg' ) ),
		'width'  => 600,
		'height' => 600,
	);
}

add_action(
	'wp_head',
	static function () {
		if ( is_404() ) {
			return;
		}
		$description = chln_meta_description();
		$image       = chln_share_image();
		$url         = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$tags        = array(
			'description'     => $description,
			'og:type'         => is_singular( array( 'post', 'drug' ) ) ? 'article' : 'website',
			'og:site_name'    => get_bloginfo( 'name' ),
			'og:title'        => wp_get_document_title(),
			'og:description'  => $description,
			'og:url'          => $url,
			'og:locale'       => 'en' === chln_lang() ? 'en_US' : 'zh_TW',
			'og:image'        => $image['url'],
			'og:image:width'  => (string) $image['width'],
			'og:image:height' => (string) $image['height'],
			'twitter:card'    => 'summary_large_image',
		);
		foreach ( $tags as $key => $value ) {
			$attr = str_starts_with( $key, 'og:' ) ? 'property' : 'name';
			printf( '<meta %s="%s" content="%s" />' . "\n", $attr, esc_attr( $key ), esc_attr( $value ) );
		}
	},
	2
);

add_action(
	'wp_head',
	static function () {
		if ( has_site_icon() ) {
			return;
		}
		printf( '<link rel="icon" href="%s" sizes="48x48" />' . "\n", esc_url( get_theme_file_uri( 'assets/images/favicon.ico' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s" />' . "\n", esc_url( get_theme_file_uri( 'assets/images/apple-touch-icon.png' ) ) );
	},
	99
);
