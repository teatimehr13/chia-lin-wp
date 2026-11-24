<?php
/**
 * 詢價與聯絡：左欄說明與聯絡資訊（網站設定的聯絡資訊，與 Footer 共用），右欄詢價表單.
 * 表單每列「欄位名稱｜輸入」，第一列為詢價清單（有加入產品時才顯示）；送出由外掛「詢價表單」（site-inquiry）處理，導回本頁 #inquiry-form：
 * 成功時右欄改為完成區塊（成功訊息、繼續瀏覽產品、再填寫一份），失敗或欄位不完整時訊息顯示在表單上方.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

// 外掛沒有啟用時不輸出（表單無法送出）.
if ( ! function_exists( 'site_inquiry_fields' ) ) {
	return;
}

$chln_contact  = chln_contact();
$chln_settings = site_inquiry_settings();
$chln_status   = site_inquiry_status();
// 詢價清單（Interactivity API store「chln/inquiry」，inc/interactivity.php）.
chln_use_inquiry_list();
// 失敗與欄位不完整的訊息（成功時改顯示完成區塊）.
$chln_messages = array(
	'invalid' => $attributes['invalidMessage'],
	'captcha' => $attributes['captchaMessage'],
	'error'   => $attributes['errorMessage'],
);
$chln_tel      = chln_tel_url( $chln_contact['phone'] );
$chln_infos    = array(
	// 圖示、標籤、內容、連結、是否附上「在 Google 地圖開啟」.
	array( 'phone', $attributes['infoPhoneLabel'], $chln_contact['phone'], $chln_tel, false ),
	array( 'fax', $attributes['infoFaxLabel'], $chln_contact['fax'], '', false ),
	array( 'email', $attributes['infoEmailLabel'], $chln_contact['email'], $chln_contact['email'] ? 'mailto:' . $chln_contact['email'] : '', false ),
	array( 'address', $attributes['infoAddressLabel'], $chln_contact['address'], '', true ),
);
$chln_required = chln_text( $attributes['requiredLabel'] );
$chln_done_url = chln_url( $attributes['doneLinkUrl'] );
$chln_again    = get_permalink() ? get_permalink() . '#inquiry-form' : '';
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'inquiry' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="inquiry" aria-labelledby="inquiry-title">
	<div class="inquiry-inner">
		<div class="inquiry-side">
			<h2 class="inquiry-side-title" id="inquiry-title"><?php echo chln_text( $attributes['sideHeading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			<?php if ( chln_has_text( $attributes['sideIntro'] ) ) : ?>
				<p class="inquiry-side-intro"><?php echo chln_text( $attributes['sideIntro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
			<ul class="inquiry-contact">
				<?php foreach ( $chln_infos as list( $chln_icon, $chln_label, $chln_value, $chln_url, $chln_is_address ) ) : ?>
					<?php if ( '' !== $chln_value ) : ?>
						<li>
							<?php echo chln_line_icon( $chln_icon, 'inquiry-contact-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span class="screen-reader-text"><?php echo chln_text( $chln_label ) . esc_html__( '：', 'chia-lin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="inquiry-contact-value">
								<?php echo $chln_url ? '<a href="' . esc_url( $chln_url ) . '">' . esc_html( $chln_value ) . '</a>' : '<span>' . esc_html( $chln_value ) . '</span>'; ?>
								<?php if ( $chln_is_address && chln_has_text( $attributes['mapLinkLabel'] ) ) : ?>
									<a class="inquiry-map-link" href="<?php echo esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $chln_contact['address'] ) ); ?>" target="_blank" rel="noopener"><?php echo chln_text( $attributes['mapLinkLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> →</a>
								<?php endif; ?>
							</span>
						</li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php if ( 'sent' === $chln_status ) : ?>
			<div class="inquiry-done" id="inquiry-form" role="status">
				<?php echo chln_icon( 'check-circle', 'inquiry-done-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<h3 class="inquiry-done-title"><?php echo chln_text( $attributes['doneTitle'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h3>
				<p class="inquiry-done-text"><?php echo esc_html( wp_strip_all_tags( (string) $chln_settings['success'] ) ); ?></p>
				<div class="inquiry-done-actions">
					<?php if ( $chln_done_url && chln_has_text( $attributes['doneLinkLabel'] ) ) : ?>
						<a class="button button-arrow" href="<?php echo esc_url( $chln_done_url ); ?>"><?php echo chln_text( $attributes['doneLinkLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<?php if ( $chln_again && chln_has_text( $attributes['againLabel'] ) ) : ?>
						<a class="inquiry-done-again" href="<?php echo esc_url( $chln_again ); ?>"><?php echo chln_text( $attributes['againLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
				</div>
			</div>
		<?php else : ?>
		<?php // 必填檢查由 view.js 處理（novalidate 關掉瀏覽器預設提示）：未填或格式錯誤時框線變紅，欄位下方顯示提示. ?>
		<form class="inquiry-form" id="inquiry-form" method="post" action="<?php echo esc_url( site_inquiry_form_action() ); ?>" novalidate data-required-error="<?php echo esc_attr( wp_strip_all_tags( (string) $attributes['requiredError'] ) ); ?>" data-email-error="<?php echo esc_attr( wp_strip_all_tags( (string) $attributes['emailError'] ) ); ?>" data-captcha-error="<?php echo esc_attr( wp_strip_all_tags( (string) $attributes['captchaPending'] ) ); ?>">
			<?php site_inquiry_form_fields( __( '網站（請留空）', 'chia-lin' ) ); ?>
			<?php if ( isset( $chln_messages[ $chln_status ] ) ) : ?>
				<p class="inquiry-message" role="alert"><?php echo esc_html( wp_strip_all_tags( (string) $chln_messages[ $chln_status ] ) ); ?></p>
			<?php endif; ?>
			<?php // 詢價清單：每列送出 items[產品 ID]=數量；清單是空的時候隱藏；超過 3 項時其餘先收合（收合的列仍會送出）. ?>
			<div
				class="inquiry-field inquiry-items"
				data-wp-interactive="chln/inquiry"
				<?php
				echo wp_interactivity_data_wp_context( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					array(
						'removeLabel'   => wp_strip_all_tags( (string) $attributes['removeLabel'] ),
						'showAllLabel'  => wp_strip_all_tags( (string) $attributes['showAllLabel'] ),
						'collapseLabel' => wp_strip_all_tags( (string) $attributes['collapseLabel'] ),
						'expanded'      => false,
					)
				);
				?>
				data-wp-init="callbacks.init"
				data-wp-bind--hidden="!state.hasItems"
			>
				<p class="inquiry-label"><span><?php echo chln_text( $attributes['itemsLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span class="inquiry-items-count"><?php esc_html_e( '（', 'chia-lin' ); ?><span data-wp-text="state.count">0</span><?php esc_html_e( '）', 'chia-lin' ); ?></span></p>
				<div class="inquiry-items-body">
					<ul class="inquiry-items-list" id="inquiry-items-list">
						<template data-wp-each--item="state.items" data-wp-each-key="context.item.id">
							<li class="inquiry-item" data-wp-bind--hidden="state.isCollapsedItem">
								<span class="inquiry-item-media"><img alt="" loading="lazy" data-wp-bind--src="context.item.image" data-wp-bind--hidden="!context.item.image"></span>
								<a class="inquiry-item-name" data-wp-bind--href="context.item.url" data-wp-text="context.item.title"></a>
								<label class="inquiry-item-qty"><span><?php echo chln_text( $attributes['qtyLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><input type="number" min="1" max="9999" inputmode="numeric" data-wp-bind--name="state.qtyName" data-wp-bind--value="context.item.qty" data-wp-on--change="actions.setQty"></label>
								<button class="inquiry-item-remove" type="button" data-wp-bind--aria-label="state.removeText" data-wp-on--click="actions.remove"><?php echo chln_text( $attributes['removeLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
							</li>
						</template>
					</ul>
					<button class="inquiry-items-toggle" type="button" aria-controls="inquiry-items-list" data-wp-bind--hidden="!state.hasMore" data-wp-bind--aria-expanded="context.expanded" data-wp-on--click="actions.toggleItems" data-wp-text="state.toggleText"></button>
				</div>
			</div>
			<?php // 欄位依外掛的 site_inquiry_fields()；欄位名稱是區塊的 {name}Label，沒有時用外掛的名稱. ?>
			<?php foreach ( site_inquiry_fields() as $chln_name => $chln_field ) : ?>
				<?php
				$chln_is_required = (bool) $chln_field['required'];
				$chln_label       = $attributes[ $chln_name . 'Label' ] ?? $chln_field['label'];
				?>
				<div class="inquiry-field">
					<label class="inquiry-label" for="inquiry-<?php echo esc_attr( $chln_name ); ?>"><span><?php echo chln_text( $chln_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php if ( $chln_is_required && $chln_required ) : ?><span class="inquiry-required" aria-hidden="true"><?php echo $chln_required; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?></label>
					<div class="inquiry-control">
						<?php if ( 'textarea' === $chln_field['type'] ) : ?>
							<textarea class="inquiry-input inquiry-textarea" id="inquiry-<?php echo esc_attr( $chln_name ); ?>" name="<?php echo esc_attr( $chln_name ); ?>"<?php echo $chln_is_required ? ' required aria-describedby="inquiry-' . esc_attr( $chln_name ) . '-error"' : ''; ?>></textarea>
						<?php else : ?>
							<input class="inquiry-input" type="<?php echo esc_attr( $chln_field['type'] ); ?>" id="inquiry-<?php echo esc_attr( $chln_name ); ?>" name="<?php echo esc_attr( $chln_name ); ?>" autocomplete="<?php echo esc_attr( $chln_field['autocomplete'] ); ?>"<?php echo $chln_is_required ? ' required aria-describedby="inquiry-' . esc_attr( $chln_name ) . '-error"' : ''; ?>>
						<?php endif; ?>
						<?php if ( $chln_is_required ) : ?>
							<p class="inquiry-error" id="inquiry-<?php echo esc_attr( $chln_name ); ?>-error" hidden></p>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
			<?php // Cloudflare Turnstile（外掛有設定金鑰時才輸出）；還沒完成驗證時 view.js 先擋下送出. ?>
			<?php if ( function_exists( 'site_inquiry_captcha' ) ) : ?>
				<?php site_inquiry_captcha(); ?>
			<?php endif; ?>
			<button class="button inquiry-submit" type="submit"><?php echo chln_text( $attributes['submitLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php if ( chln_has_text( $attributes['privacyNote'] ) ) : ?>
				<p class="inquiry-privacy"><?php echo chln_privacy_note( $attributes['privacyNote'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
		</form>
		<?php endif; ?>
	</div>
</section>
