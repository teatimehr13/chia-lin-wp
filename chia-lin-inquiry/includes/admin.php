<?php
/**
 * 詢價後台：列表欄位、詳細資料 metabox（可編輯狀態與內部備註）、快速編輯狀態.
 *
 * @package chia-lin-inquiry
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'manage_inquiry_posts_columns',
	static function ( $columns ) {
		return array(
			'cb'             => $columns['cb'],
			'title'          => '標題',
			'inquiry_drug'   => '品項',
			'inquiry_company' => '單位',
			'inquiry_name'   => '客戶',
			'inquiry_email'  => 'Email',
			'inquiry_phone'  => '電話',
			'inquiry_status' => '狀態',
			'inquiry_time'   => '詢價時間',
			'date'           => '建立時間',
		);
	}
);

add_action(
	'manage_inquiry_posts_custom_column',
	static function ( $column, $post_id ) {
		$value = (string) get_post_meta( $post_id, $column, true );
		switch ( $column ) {
			case 'inquiry_email':
				echo $value ? '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>' : '—';
				break;
			case 'inquiry_status':
				$status = $value ? $value : '待回覆';
				echo '<span class="chln-inquiry-status" data-status="' . esc_attr( $status ) . '">' . esc_html( $status ) . '</span>';
				break;
			case 'inquiry_drug':
			case 'inquiry_company':
			case 'inquiry_name':
			case 'inquiry_phone':
			case 'inquiry_time':
				echo $value ? esc_html( $value ) : '—';
				break;
		}
	},
	10,
	2
);

add_action(
	'add_meta_boxes_inquiry',
	static function () {
		add_meta_box( 'chln_inquiry_detail', '詢價內容', 'chln_inquiry_render_metabox', 'inquiry', 'normal', 'high' );
	}
);

/**
 * 詢價內容 metabox：品項、客戶、Email、電話、留言、狀態、內部備註可編輯；詢價時間、來源頁面只顯示.
 *
 * @param WP_Post $post 詢價.
 */
function chln_inquiry_render_metabox( $post ) {
	wp_nonce_field( 'chln_inquiry_save', 'chln_inquiry_detail_nonce' );
	$meta   = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $key, true );
	};
	$status = $meta( 'inquiry_status' ) ? $meta( 'inquiry_status' ) : '待回覆';
	$source = $meta( 'inquiry_source' );
	$time   = $meta( 'inquiry_time' );
	?>
	<table class="form-table"><tbody>
		<tr>
			<th><label for="chln_inquiry_status">狀態</label></th>
			<td>
				<select id="chln_inquiry_status" name="chln_inquiry_status">
					<?php foreach ( chln_inquiry_statuses() as $option ) : ?>
						<option value="<?php echo esc_attr( $option ); ?>"<?php selected( $status, $option ); ?>><?php echo esc_html( $option ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th><label for="chln_inquiry_drug">品項</label></th>
			<td><input type="text" id="chln_inquiry_drug" name="chln_inquiry_drug" value="<?php echo esc_attr( $meta( 'inquiry_drug' ) ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="chln_inquiry_company">單位</label></th>
			<td><input type="text" id="chln_inquiry_company" name="chln_inquiry_company" value="<?php echo esc_attr( $meta( 'inquiry_company' ) ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="chln_inquiry_name">客戶</label></th>
			<td><input type="text" id="chln_inquiry_name" name="chln_inquiry_name" value="<?php echo esc_attr( $meta( 'inquiry_name' ) ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="chln_inquiry_email">Email</label></th>
			<td><input type="email" id="chln_inquiry_email" name="chln_inquiry_email" value="<?php echo esc_attr( $meta( 'inquiry_email' ) ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="chln_inquiry_phone">電話</label></th>
			<td><input type="text" id="chln_inquiry_phone" name="chln_inquiry_phone" value="<?php echo esc_attr( $meta( 'inquiry_phone' ) ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="chln_inquiry_message">留言</label></th>
			<td><textarea id="chln_inquiry_message" name="chln_inquiry_message" rows="5" class="large-text"><?php echo esc_textarea( $meta( 'inquiry_message' ) ); ?></textarea></td>
		</tr>
		<tr>
			<th><label for="chln_inquiry_note">內部備註</label></th>
			<td><textarea id="chln_inquiry_note" name="chln_inquiry_note" rows="5" class="large-text" placeholder="例如：已電話聯繫、轉給老闆、客戶改約時間..."><?php echo esc_textarea( $meta( 'inquiry_note' ) ); ?></textarea></td>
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
 * 儲存詢價內容（metabox）與快速編輯的狀態，並依品項、客戶更新標題.
 *
 * @param int $post_id 詢價 ID.
 */
function chln_inquiry_save( $post_id ) {
	static $saving = false;
	if ( $saving || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// 快速編輯：只改狀態.
	if ( isset( $_POST['chln_inquiry_quick_status'], $_POST['_inline_edit'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {
		$status = sanitize_text_field( wp_unslash( $_POST['chln_inquiry_quick_status'] ) );
		if ( in_array( $status, chln_inquiry_statuses(), true ) ) {
			update_post_meta( $post_id, 'inquiry_status', $status );
		}
		return;
	}

	if ( ! isset( $_POST['chln_inquiry_detail_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['chln_inquiry_detail_nonce'] ) ), 'chln_inquiry_save' ) ) {
		return;
	}

	if ( isset( $_POST['chln_inquiry_status'] ) ) {
		$status = sanitize_text_field( wp_unslash( $_POST['chln_inquiry_status'] ) );
		if ( in_array( $status, chln_inquiry_statuses(), true ) ) {
			update_post_meta( $post_id, 'inquiry_status', $status );
		}
	}
	$fields = array(
		'drug'    => 'sanitize_text_field',
		'company' => 'sanitize_text_field',
		'name'    => 'sanitize_text_field',
		'email'   => 'sanitize_email',
		'phone'   => 'sanitize_text_field',
		'message' => 'sanitize_textarea_field',
		'note'    => 'sanitize_textarea_field',
	);
	foreach ( $fields as $key => $sanitize ) {
		if ( isset( $_POST[ 'chln_inquiry_' . $key ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- 依欄位以 $sanitize 處理.
			update_post_meta( $post_id, 'inquiry_' . $key, call_user_func( $sanitize, wp_unslash( $_POST[ 'chln_inquiry_' . $key ] ) ) );
		}
	}

	$drug = (string) get_post_meta( $post_id, 'inquiry_drug', true );
	$name = (string) get_post_meta( $post_id, 'inquiry_name', true );

	$saving = true;
	wp_update_post(
		array(
			'ID'         => $post_id,
			'post_title' => sprintf( '%s — %s', $drug ? $drug : '未指定品項', $name ? $name : '未具名' ),
		)
	);
	$saving = false;
}
add_action( 'save_post_inquiry', 'chln_inquiry_save' );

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
					<select name="chln_inquiry_quick_status">
						<?php foreach ( chln_inquiry_statuses() as $option ) : ?>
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
			"jQuery(function ($) {
				var original = inlineEditPost.edit;
				inlineEditPost.edit = function (id) {
					original.apply(this, arguments);
					var postId = typeof id === 'object' ? parseInt(this.getId(id), 10) : 0;
					if (!postId) return;
					var status = $('#post-' + postId).find('.chln-inquiry-status').data('status') || '待回覆';
					$('#edit-' + postId).find('select[name=\"chln_inquiry_quick_status\"]').val(status);
				};
			});"
		);
	}
);
