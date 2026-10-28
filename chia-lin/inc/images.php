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

/**
 * 正在產生的縮圖是不是 thumbnail 尺寸（chln_png_to_webp 用）.
 *
 * WordPress 產生各尺寸時，每張都是先縮放（觸發 image_resize_dimensions）、再存檔（觸發 image_editor_output_format），
 * 存檔的 filter 拿不到尺寸名稱，所以在縮放時先記下來.
 *
 * @param bool|null $is_thumbnail 傳入時更新.
 * @return bool
 */
function chln_resizing_thumbnail( $is_thumbnail = null ) {
	static $current = false;
	if ( null !== $is_thumbnail ) {
		$current = $is_thumbnail;
	}
	return $current;
}

/**
 * 記下這次縮放是不是 thumbnail 尺寸.
 *
 * @param null|mixed $output 縮放結果（不修改）.
 * @param int        $orig_w 原圖寬.
 * @param int        $orig_h 原圖高.
 * @param int        $dest_w 目標寬.
 * @param int        $dest_h 目標高.
 * @param bool|array $crop   是否裁切.
 * @return null|mixed
 */
function chln_track_thumbnail_resize( $output, $orig_w, $orig_h, $dest_w, $dest_h, $crop ) {
	$thumbnail = wp_get_registered_image_subsizes()['thumbnail'] ?? array();
	chln_resizing_thumbnail(
		$thumbnail
		&& (int) $dest_w === (int) $thumbnail['width']
		&& (int) $dest_h === (int) $thumbnail['height']
		&& (bool) $crop === (bool) $thumbnail['crop']
	);
	return $output;
}
add_filter( 'image_resize_dimensions', 'chln_track_thumbnail_resize', 10, 6 );

/**
 * PNG 上傳後改存 WebP：產品照存成 PNG 時，卡片用的圖會到 0.2～1MB.
 *
 * WordPress 會另存一份 WebP 當「原尺寸」，上傳的 PNG 留在主機上（附件的 original_image），各尺寸從 PNG 產生；
 * thumbnail 維持 PNG，因為詢價通知信與 LINE 用它當產品縮圖，LINE 不支援 WebP.
 * 已上傳的圖片用 `wp media regenerate <ID>` 重新產生.
 *
 * @param array<string,string> $formats   來源格式 => 輸出格式.
 * @param string|null          $filename  存檔路徑；產生各尺寸時是 null（剛縮放完，用 chln_resizing_thumbnail 判斷尺寸）.
 * @param string|null          $mime_type 來源格式.
 * @return array<string,string>
 */
function chln_png_to_webp( $formats, $filename, $mime_type ) {
	if ( 'image/png' !== $mime_type ) {
		return $formats;
	}
	$convert = null === $filename ? ! chln_resizing_thumbnail() : ! chln_is_gd_palette_png( $filename );
	if ( $convert ) {
		$formats['image/png'] = 'image/webp';
	}
	return $formats;
}

/**
 * 主機用 GD 處理圖片、而且這張 PNG 是索引色（調色盤）時，GD 存不了 WebP：只出警告、寫出 0 位元組的檔案，
 * WordPress 不會發現. 縮放後的尺寸已經是全彩，不受影響；只有原尺寸要維持 PNG.
 * 測試站與正式站（Cloudways）用 Imagick，沒有這個問題；Local 用 GD.
 *
 * @param string $file PNG 路徑.
 * @return bool
 */
function chln_is_gd_palette_png( $file ) {
	if ( ! is_readable( $file ) || 'WP_Image_Editor_GD' !== _wp_image_editor_choose( array( 'mime_type' => 'image/png' ) ) ) {
		return false;
	}
	// PNG 檔頭第 26 個位元組是色彩類型，3 是索引色.
	$header = (string) file_get_contents( $file, false, null, 0, 26 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	return 26 === strlen( $header ) && 3 === ord( $header[25] );
}
add_filter( 'image_editor_output_format', 'chln_png_to_webp', 10, 3 );
