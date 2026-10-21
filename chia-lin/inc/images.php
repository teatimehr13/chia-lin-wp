<?php
/**
 * 區塊圖片輸出：優先使用附件 ID，沒有附件時才使用主題內建的預設圖.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 主題內建預設圖的路徑（相對 assets/images），不存在時回傳空字串.
 *
 * @param string $fallback 預設圖檔名，例如 hero.webp、logos/partner.webp.
 * @return string
 */
function chln_fallback_image_path( $fallback ) {
	$fallback = ltrim( str_replace( '\\', '/', (string) $fallback ), '/' );
	if ( '' === $fallback || false !== strpos( $fallback, '..' ) || ! preg_match( '#^[a-z0-9/-]+\.(webp|png|jpe?g)$#', $fallback ) ) {
		return '';
	}
	return file_exists( get_theme_file_path( 'assets/images/' . $fallback ) ) ? $fallback : '';
}

/**
 * 輸出區塊圖片.
 *
 * @param array $image {
 *     區塊的圖片欄位.
 *
 *     @type int    $id       附件 ID.
 *     @type string $alt      替代文字（區塊中編輯）.
 *     @type string $fallback 主題預設圖檔名.
 * }
 * @param array $args {
 *     輸出選項.
 *
 *     @type string      $class    img 的 class.
 *     @type string      $size     附件尺寸.
 *     @type bool        $priority 首屏主圖：不延遲載入並提高優先順序.
 *     @type string|null $alt      覆寫替代文字（例如裝飾用圖片使用空字串）.
 *     @type array       $attributes 其他 img 屬性（例如 data-* 屬性）.
 * }
 * @return string
 */
function chln_image( $image, $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'class'      => '',
			'size'       => 'large',
			'priority'   => false,
			'alt'        => null,
			'attributes' => array(),
		)
	);
	$image = wp_parse_args(
		(array) $image,
		array(
			'id'       => 0,
			'alt'      => '',
			'fallback' => '',
		)
	);
	$alt   = null === $args['alt'] ? (string) $image['alt'] : (string) $args['alt'];

	$loading = $args['priority']
		? array(
			'loading'       => false,
			'fetchpriority' => 'high',
		)
		: array(
			'loading'  => 'lazy',
			'decoding' => 'async',
		);

	$id = absint( $image['id'] );
	if ( $id && wp_attachment_is_image( $id ) ) {
		$attributes = array_merge( array( 'alt' => $alt ), $loading, $args['attributes'] );
		if ( $args['class'] ) {
			$attributes['class'] = $args['class'];
		}
		return wp_get_attachment_image( $id, $args['size'], false, $attributes );
	}

	$fallback = chln_fallback_image_path( $image['fallback'] );
	if ( ! $fallback ) {
		return '';
	}

	$size       = wp_getimagesize( get_theme_file_path( 'assets/images/' . $fallback ) );
	$attributes = array(
		'src'    => get_theme_file_uri( 'assets/images/' . $fallback ),
		'width'  => $size ? $size[0] : '',
		'height' => $size ? $size[1] : '',
		'alt'    => $alt,
		'class'  => $args['class'],
	);
	foreach ( array_merge( $loading, $args['attributes'] ) as $name => $value ) {
		if ( false !== $value ) {
			$attributes[ $name ] = $value;
		}
	}

	$html = '<img';
	foreach ( $attributes as $name => $value ) {
		if ( '' === $value && 'alt' !== $name ) {
			continue;
		}
		$html .= sprintf( ' %s="%s"', $name, 'src' === $name ? esc_url( $value ) : esc_attr( $value ) );
	}
	return $html . '>';
}

/**
 * 關於嘉林的照片裁成正方形顯示：WordPress 會在延遲載入圖片的 sizes 前面加上 auto，
 * 瀏覽器只依顯示寬度挑檔，橫圖裁切後解析度不足，所以這張圖拿掉 auto，改用區塊指定的 sizes.
 *
 * @param string $image 圖片 HTML.
 * @return string
 */
function chln_about_image_sizes( $image ) {
	if ( ! str_contains( $image, 'about-image' ) ) {
		return $image;
	}
	$processor = new WP_HTML_Tag_Processor( $image );
	if ( $processor->next_tag( array( 'class_name' => 'about-image' ) ) ) {
		$sizes = (string) $processor->get_attribute( 'sizes' );
		$processor->set_attribute( 'sizes', preg_replace( '/^\s*auto\s*,\s*/i', '', $sizes ) );
		return $processor->get_updated_html();
	}
	return $image;
}
add_filter( 'wp_content_img_tag', 'chln_about_image_sizes' );
