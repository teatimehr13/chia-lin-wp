<?php
/**
 * 服務項目：區段標題組、說明、服務卡片（子區塊 chln/service-item）.
 *
 * @package chia-lin
 *
 * @var array  $attributes 區塊欄位.
 * @var string $content    子區塊.
 */

defined( 'ABSPATH' ) || exit;
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'services' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="service" aria-labelledby="service-title">
	<div class="services-inner">
		<div class="services-grid" data-motion>
			<div class="services-intro">
				<?php echo chln_section_intro( $attributes['eyebrow'], $attributes['heading'], 'service-title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
					<p class="services-summary"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
			</div>
			<ol class="services-list"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></ol>
		</div>
	</div>
</section>
