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
// 從產品頁「詢問此產品」進來時（?product=產品 ID），表單上方顯示品項並以隱藏欄位送出.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 只讀取要預先帶入的產品 ID.
$chln_drug_id  = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0;
$chln_drug_id  = $chln_drug_id && 'drug' === get_post_type( $chln_drug_id ) && 'publish' === get_post_status( $chln_drug_id ) ? $chln_drug_id : 0;
$chln_messages = array(
	'sent'    => $chln_settings['success'],
	'invalid' => $attributes['invalidMessage'],
	'error'   => $attributes['errorMessage'],
);
$chln_types    = array(
	'name'    => 'text',
	'phone'   => 'tel',
	'email'   => 'email',
	'message' => 'textarea',
);
$chln_auto     = array(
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
			<?php if ( $chln_drug_id ) : ?>
				<input type="hidden" name="drug_id" value="<?php echo esc_attr( (string) $chln_drug_id ); ?>">
				<p class="inquiry-drug"><span class="inquiry-drug-label"><?php echo chln_text( $attributes['drugLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><a class="inquiry-drug-name" href="<?php echo esc_url( get_permalink( $chln_drug_id ) ); ?>"><?php echo esc_html( get_the_title( $chln_drug_id ) ); ?></a></p>
			<?php endif; ?>
			<?php foreach ( chln_inquiry_fields() as $chln_name => $chln_label_key ) : ?>
				<div class="inquiry-field">
					<label class="inquiry-label" for="inquiry-<?php echo esc_attr( $chln_name ); ?>"><span><?php echo chln_text( $attributes[ $chln_label_key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span class="inquiry-required" aria-hidden="true">*</span></label>
					<?php if ( 'textarea' === $chln_types[ $chln_name ] ) : ?>
						<textarea class="inquiry-input inquiry-textarea" id="inquiry-<?php echo esc_attr( $chln_name ); ?>" name="<?php echo esc_attr( $chln_name ); ?>" required></textarea>
					<?php else : ?>
						<input class="inquiry-input" type="<?php echo esc_attr( $chln_types[ $chln_name ] ); ?>" id="inquiry-<?php echo esc_attr( $chln_name ); ?>" name="<?php echo esc_attr( $chln_name ); ?>" autocomplete="<?php echo esc_attr( $chln_auto[ $chln_name ] ); ?>" required>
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
