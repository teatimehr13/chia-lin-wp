<?php
/**
 * 服務卡片：右上角插圖（assets/images/services/*.svg）、左上角英文小標、名稱、說明.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_icon = in_array( $attributes['icon'], array( 'distribution', 'supplement', 'weight', 'oem' ), true ) ? $attributes['icon'] : '';
?>
<li <?php echo get_block_wrapper_attributes( array( 'class' => 'service-item' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="service-card">
		<?php if ( $chln_icon ) : ?>
			<img class="service-icon" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/services/' . $chln_icon . '.svg' ) ); ?>" alt="" width="160" height="120" loading="lazy" decoding="async">
		<?php endif; ?>
		<?php if ( chln_has_text( $attributes['eyebrow'] ) ) : ?>
			<p class="service-eyebrow has-en-font-family"><?php echo chln_text( $attributes['eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
		<h3 class="service-title"><?php echo chln_text( $attributes['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h3>
		<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
			<p class="service-summary"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
	</div>
</li>
