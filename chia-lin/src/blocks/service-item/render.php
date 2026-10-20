<?php
/**
 * 服務：編號（.services-list 的 CSS counter，產生於 .service-row::before）、名稱、說明.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;
?>
<li <?php echo get_block_wrapper_attributes( array( 'class' => 'service-item has-en-font-family' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="service-row">
		<span class="service-title has-body-font-family"><?php echo chln_text( $attributes['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
			<span class="service-summary has-body-font-family"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<?php endif; ?>
	</div>
</li>
