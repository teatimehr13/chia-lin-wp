<?php
/**
 * 相簿欄位（config.php 的 galleries）：編輯畫面的 meta box，可從媒體庫多選、拖拉排序、移除；
 * 存成附件 ID 陣列（與 dev-tools/wp-import 匯入的格式相同）.
 *
 * @package site-catalog
 */

defined( 'ABSPATH' ) || exit;

/**
 * 相簿的圖片 ID（只回傳仍存在的圖片附件，依排序）.
 *
 * @param int    $post_id  文章 ID.
 * @param string $meta_key 欄位名稱.
 * @return int[]
 */
function site_catalog_gallery_ids( $post_id, $meta_key ) {
	$value = get_post_meta( $post_id, $meta_key, true );
	if ( is_string( $value ) && '' !== $value ) {
		// 舊格式：以逗號或 | 分隔的 ID.
		$value = preg_split( '/[,|]/', $value );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'absint', $value ), 'wp_attachment_is_image' ) );
}

/**
 * 某個文章類型的相簿欄位.
 *
 * @param string $post_type 文章類型.
 * @return array<int,array{post_type:string,meta_key:string,label:string}>
 */
function site_catalog_galleries_for( $post_type ) {
	return array_values(
		array_filter(
			(array) site_catalog_config()['galleries'],
			static function ( $gallery ) use ( $post_type ) {
				return isset( $gallery['post_type'], $gallery['meta_key'] ) && $post_type === $gallery['post_type'];
			}
		)
	);
}

add_action(
	'add_meta_boxes',
	static function ( $post_type ) {
		foreach ( site_catalog_galleries_for( $post_type ) as $gallery ) {
			add_meta_box(
				'site_catalog_gallery_' . $gallery['meta_key'],
				$gallery['label'] ?? $gallery['meta_key'],
				'site_catalog_render_gallery',
				$post_type,
				'normal',
				'default',
				$gallery
			);
		}
	}
);

/**
 * 相簿 meta box.
 *
 * @param WP_Post $post 文章.
 * @param array   $box  meta box（args 為相簿設定）.
 */
function site_catalog_render_gallery( $post, $box ) {
	$key = (string) $box['args']['meta_key'];
	$ids = site_catalog_gallery_ids( $post->ID, $key );
	wp_nonce_field( 'site_catalog_gallery_' . $key, 'site_catalog_gallery_nonce_' . $key );
	?>
	<div class="site-catalog-gallery" data-title="<?php echo esc_attr( $box['args']['label'] ?? $key ); ?>">
		<ul class="site-catalog-gallery-list">
			<?php foreach ( $ids as $id ) : ?>
				<li data-id="<?php echo esc_attr( (string) $id ); ?>">
					<?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?>
					<a class="site-catalog-gallery-edit" href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>" target="_blank" rel="noopener">編輯</a>
					<button type="button" class="site-catalog-gallery-remove" aria-label="移除">×</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<input type="hidden" name="site_catalog_gallery[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
		<p>
			<button type="button" class="button site-catalog-gallery-add">新增圖片</button>
			<span class="description">可多選；拖拉縮圖調整順序；「編輯」可修改替代文字等圖片資訊。</span>
		</p>
	</div>
	<?php
}

add_action(
	'save_post',
	static function ( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( site_catalog_galleries_for( $post->post_type ) as $gallery ) {
			$key   = (string) $gallery['meta_key'];
			$nonce = 'site_catalog_gallery_nonce_' . $key;
			if ( ! isset( $_POST[ $nonce ], $_POST['site_catalog_gallery'][ $key ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ $nonce ] ) ), 'site_catalog_gallery_' . $key ) ) {
				continue;
			}
			$raw = sanitize_text_field( wp_unslash( $_POST['site_catalog_gallery'][ $key ] ) );
			$ids = array_values( array_filter( array_map( 'absint', explode( ',', $raw ) ), 'wp_attachment_is_image' ) );
			update_post_meta( $post_id, $key, $ids );
		}
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || ! site_catalog_galleries_for( (string) $screen->post_type ) ) {
			return;
		}
		$url = plugin_dir_url( __DIR__ ) . 'assets/';
		$ver = (string) filemtime( dirname( __DIR__ ) . '/assets/gallery.js' );
		wp_enqueue_media();
		wp_enqueue_style( 'site-catalog-gallery', $url . 'gallery.css', array(), $ver );
		wp_enqueue_script( 'site-catalog-gallery', $url . 'gallery.js', array( 'jquery', 'jquery-ui-sortable' ), $ver, true );
	}
);
