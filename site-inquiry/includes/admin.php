<?php
/**
 * 詢價後台：列表欄位、詳細資料 metabox（可編輯欄位、狀態與內部備註）、快速編輯狀態.
 *
 * @package site-inquiry
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'manage_inquiry_posts_columns',
	static function ( $columns ) {
		$out = array(
			'cb'    => $columns['cb'],
			'title' => '標題',
		);
		if ( site_inquiry_item_post_types() ) {
			$out['inquiry_items'] = '品項';
		}
		foreach ( site_inquiry_fields() as $name => $field ) {
			if ( $field['list'] ) {
				$out[ 'inquiry_' . $name ] = $field['label'];
			}
		}
		$out['inquiry_status'] = '狀態';
		$out['inquiry_time']   = '詢價時間';
		$out['date']           = '建立時間';
		return $out;
	}
);

add_action(
	'manage_inquiry_posts_custom_column',
	static function ( $column, $post_id ) {
		if ( ! str_starts_with( $column, 'inquiry_' ) ) {
			return;
		}
		$value = (string) get_post_meta( $post_id, $column, true );
		if ( 'inquiry_status' === $column ) {
			$status = $value ? $value : site_inquiry_statuses()[0];
			echo '<span class="site-inquiry-status" data-status="' . esc_attr( $status ) . '">' . esc_html( $status ) . '</span>';
			return;
		}
		if ( '' !== $value && is_email( $value ) ) {
			echo '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>';
			return;
		}
		echo '' !== $value ? esc_html( $value ) : '—';
	},
	10,
	2
);

add_action(
	'add_meta_boxes_inquiry',
	static function () {
		add_meta_box( 'site_inquiry_detail', '詢價內容', 'site_inquiry_render_metabox', 'inquiry', 'normal', 'high' );
	}
);

/**
 * 詢價內容 metabox：狀態、品項、各欄位、內部備註可編輯；詢價時間、來源頁面只顯示.
 *
 * @param WP_Post $post 詢價.
 */
function site_inquiry_render_metabox( $post ) {
	wp_nonce_field( 'site_inquiry_save', 'site_inquiry_detail_nonce' );
	$meta   = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, 'inquiry_' . $key, true );
	};
	$status = $meta( 'status' ) ? $meta( 'status' ) : site_inquiry_statuses()[0];
	$source = $meta( 'source' );
	$time   = $meta( 'time' );
	$rows   = array();
	if ( site_inquiry_item_post_types() ) {
		$rows['items'] = array(
			'label' => '品項',
			'type'  => 'text',
		);
	}
	$rows += site_inquiry_fields();
	?>
	<table class="form-table"><tbody>
		<tr>
			<th><label for="site_inquiry_status">狀態</label></th>
			<td>
				<select id="site_inquiry_status" name="site_inquiry_status">
					<?php foreach ( site_inquiry_statuses() as $option ) : ?>
						<option value="<?php echo esc_attr( $option ); ?>"<?php selected( $status, $option ); ?>><?php echo esc_html( $option ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<?php foreach ( $rows as $name => $field ) : ?>
			<tr>
				<th><label for="site_inquiry_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
				<td>
					<?php if ( 'textarea' === $field['type'] ) : ?>
						<textarea id="site_inquiry_<?php echo esc_attr( $name ); ?>" name="site_inquiry_<?php echo esc_attr( $name ); ?>" rows="5" class="large-text"><?php echo esc_textarea( $meta( $name ) ); ?></textarea>
					<?php else : ?>
						<input type="<?php echo 'email' === $field['type'] ? 'email' : 'text'; ?>" id="site_inquiry_<?php echo esc_attr( $name ); ?>" name="site_inquiry_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $meta( $name ) ); ?>" class="regular-text">
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<tr>
			<th><label for="site_inquiry_note">內部備註</label></th>
			<td><textarea id="site_inquiry_note" name="site_inquiry_note" rows="5" class="large-text" placeholder="例如：已電話聯繫、轉給負責人、客戶改約時間..."><?php echo esc_textarea( $meta( 'note' ) ); ?></textarea></td>
		</tr>
		<tr>
			<th>詢價時間</th>
			<td><?php echo esc_html( $time ? $time : '—' ); ?></td>
		</tr>
		<tr>
			<th>來源頁面</th>
			<td><?php echo $source ? '<a href="' . esc_url( $source ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $source ) . '</a>' : '—'; ?></td>
		</tr>
	</tbody></table>
	<?php
}

/**
 * 儲存詢價內容（metabox）與快速編輯的狀態，並依品項、姓名更新標題.
 *
 * @param int $post_id 詢價 ID.
 */
function site_inquiry_save( $post_id ) {
	static $saving = false;
	if ( $saving || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// 快速編輯：只改狀態.
	if ( isset( $_POST['site_inquiry_quick_status'], $_POST['_inline_edit'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {
		$status = sanitize_text_field( wp_unslash( $_POST['site_inquiry_quick_status'] ) );
		if ( in_array( $status, site_inquiry_statuses(), true ) ) {
			update_post_meta( $post_id, 'inquiry_status', $status );
		}
		return;
	}

	if ( ! isset( $_POST['site_inquiry_detail_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['site_inquiry_detail_nonce'] ) ), 'site_inquiry_save' ) ) {
		return;
	}

	if ( isset( $_POST['site_inquiry_status'] ) ) {
		$status = sanitize_text_field( wp_unslash( $_POST['site_inquiry_status'] ) );
		if ( in_array( $status, site_inquiry_statuses(), true ) ) {
			update_post_meta( $post_id, 'inquiry_status', $status );
		}
	}
	$types = array_map(
		static function ( $field ) {
			return $field['type'];
		},
		site_inquiry_fields()
	) + array(
		'items' => 'text',
		'note'  => 'textarea',
	);
	foreach ( $types as $name => $type ) {
		if ( isset( $_POST[ 'site_inquiry_' . $name ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 依欄位類型以 site_inquiry_sanitize() 處理.
			update_post_meta( $post_id, 'inquiry_' . $name, site_inquiry_sanitize( $type, wp_unslash( $_POST[ 'site_inquiry_' . $name ] ) ) );
		}
	}

	$saving = true;
	wp_update_post(
		array(
			'ID'         => $post_id,
			'post_title' => site_inquiry_title( (string) get_post_meta( $post_id, 'inquiry_items', true ), (string) get_post_meta( $post_id, 'inquiry_name', true ) ),
		)
	);
	$saving = false;
}
add_action( 'save_post_inquiry', 'site_inquiry_save' );

add_action(
	'quick_edit_custom_box',
	static function ( $column_name, $post_type ) {
		if ( 'inquiry' !== $post_type || 'inquiry_status' !== $column_name ) {
			return;
		}
		?>
		<fieldset class="inline-edit-col-right">
			<div class="inline-edit-col">
				<label>
					<span class="title">詢價狀態</span>
					<select name="site_inquiry_quick_status">
						<?php foreach ( site_inquiry_statuses() as $option ) : ?>
							<option value="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( $option ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
		</fieldset>
		<?php
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		$screen = get_current_screen();
		if ( 'edit.php' !== $hook || ! $screen || 'inquiry' !== $screen->post_type ) {
			return;
		}
		// 快速編輯打開時帶入目前的狀態.
		wp_add_inline_script(
			'inline-edit-post',
			'jQuery(function ($) {
				var original = inlineEditPost.edit;
				inlineEditPost.edit = function (id) {
					original.apply(this, arguments);
					var postId = typeof id === "object" ? parseInt(this.getId(id), 10) : 0;
					if (!postId) return;
					var status = $("#post-" + postId).find(".site-inquiry-status").data("status") || ' . wp_json_encode( site_inquiry_statuses()[0] ) . ';
					$("#edit-" + postId).find("select[name=\"site_inquiry_quick_status\"]").val(status);
				};
			});'
		);
	}
);
