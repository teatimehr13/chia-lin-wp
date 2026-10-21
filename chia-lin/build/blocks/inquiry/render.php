<?php
/**
 * 詢價表單與地圖：表單送到 admin-post.php（chln_handle_inquiry），導回本頁並顯示結果.
 * 地圖以聯絡資訊的地址定位（Google 地圖嵌入，不需 API key）.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_contact  = chln_contact();
$chln_settings = chln_inquiry_settings();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 只讀取送出結果顯示訊息.
$chln_status   = isset( $_GET['inquiry'] ) ? sanitize_key( wp_unslash( $_GET['inquiry'] ) ) : '';
// 詢價清單（Interactivity API store「chln/inquiry」，inc/interactivity.php）.
chln_use_inquiry_list();
$chln_messages = array(
	'sent'    => $chln_settings['success'],
	'invalid' => $attributes['invalidMessage'],
	'error'   => $attributes['errorMessage'],
);
$chln_types    = array(
	'company' => 'text',
	'name'    => 'text',
	'phone'   => 'tel',
	'email'   => 'email',
	'message' => 'textarea',
);
$chln_auto     = array(
	'company' => 'organization',
	'name'    => 'name',
	'phone'   => 'tel',
	'email'   => 'email',
	'message' => 'off',
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'inquiry' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="inquiry" aria-label="<?php esc_attr_e( '詢價表單', 'chia-lin' ); ?>">
	<div class="inquiry-inner">
		<form class="inquiry-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="chln_inquiry">
			<?php wp_nonce_field( 'chln_inquiry', 'chln_inquiry_nonce', false ); ?>
			<?php // 詢價清單：每列送出 items[產品 ID]=數量；清單是空的時候隱藏. ?>
			<div
				class="inquiry-items"
				data-wp-interactive="chln/inquiry"
				<?php echo wp_interactivity_data_wp_context( array( 'removeLabel' => wp_strip_all_tags( (string) $attributes['removeLabel'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				data-wp-init="callbacks.init"
				data-wp-bind--hidden="!state.hasItems"
			>
				<p class="inquiry-items-title"><?php echo chln_text( $attributes['itemsLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<ul class="inquiry-items-list">
					<template data-wp-each--item="state.items" data-wp-each-key="context.item.id">
						<li class="inquiry-item">
							<span class="inquiry-item-media"><img alt="" loading="lazy" data-wp-bind--src="context.item.image" data-wp-bind--hidden="!context.item.image"></span>
							<a class="inquiry-item-name" data-wp-bind--href="context.item.url" data-wp-text="context.item.title"></a>
							<label class="inquiry-item-qty"><span><?php echo chln_text( $attributes['qtyLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><input type="number" min="1" max="9999" inputmode="numeric" data-wp-bind--name="state.qtyName" data-wp-bind--value="context.item.qty" data-wp-on--change="actions.setQty"></label>
							<button class="inquiry-item-remove" type="button" data-wp-bind--aria-label="state.removeText" data-wp-on--click="actions.remove"><?php echo chln_text( $attributes['removeLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
						</li>
					</template>
				</ul>
			</div>
			<?php foreach ( chln_inquiry_fields() as $chln_name => list( $chln_label_key, $chln_required ) ) : ?>
				<div class="inquiry-field">
					<label class="inquiry-label" for="inquiry-<?php echo esc_attr( $chln_name ); ?>"><span><?php echo chln_text( $attributes[ $chln_label_key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php if ( $chln_required ) : ?><span class="inquiry-required" aria-hidden="true">*</span><?php endif; ?></label>
					<?php if ( 'textarea' === $chln_types[ $chln_name ] ) : ?>
						<textarea class="inquiry-input inquiry-textarea" id="inquiry-<?php echo esc_attr( $chln_name ); ?>" name="<?php echo esc_attr( $chln_name ); ?>"<?php echo $chln_required ? ' required' : ''; ?>></textarea>
					<?php else : ?>
						<input class="inquiry-input" type="<?php echo esc_attr( $chln_types[ $chln_name ] ); ?>" id="inquiry-<?php echo esc_attr( $chln_name ); ?>" name="<?php echo esc_attr( $chln_name ); ?>" autocomplete="<?php echo esc_attr( $chln_auto[ $chln_name ] ); ?>"<?php echo $chln_required ? ' required' : ''; ?>>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<div class="inquiry-trap" aria-hidden="true">
				<label for="inquiry-website"><?php esc_html_e( '網站（請留空）', 'chia-lin' ); ?></label>
				<input type="text" id="inquiry-website" name="website" tabindex="-1" autocomplete="off">
			</div>
			<button class="inquiry-submit" type="submit"><?php echo chln_text( $attributes['submitLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php if ( isset( $chln_messages[ $chln_status ] ) ) : ?>
				<p class="inquiry-message <?php echo 'sent' === $chln_status ? 'is-success' : 'is-error'; ?>" role="status"><?php echo esc_html( wp_strip_all_tags( (string) $chln_messages[ $chln_status ] ) ); ?></p>
			<?php endif; ?>
		</form>
		<span class="inquiry-divider" aria-hidden="true"></span>
		<div class="inquiry-map">
			<?php if ( $chln_contact['address'] ) : ?>
				<iframe class="inquiry-map-frame" title="<?php esc_attr_e( '公司位置地圖', 'chia-lin' ); ?>" src="<?php echo esc_url( 'https://www.google.com/maps?q=' . rawurlencode( $chln_contact['address'] ) . '&output=embed' ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
			<?php endif; ?>
		</div>
	</div>
</section>
