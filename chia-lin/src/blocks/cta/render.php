<?php
/**
 * 行動呼籲：背景圖、標題、說明、按鈕.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_image = chln_image(
	$attributes['image'],
	array(
		'class' => 'cta-image',
		'size'  => 'full',
	)
);
$chln_url   = chln_url( $attributes['ctaUrl'] );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'cta' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-labelledby="cta-title">
	<div class="cta-inner">
		<div class="cta-panel" data-motion>
			<?php echo $chln_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( chln_has_text( $attributes['ctaLabel'] ) && $chln_url ) : ?>
				<a class="cta-cover" href="<?php echo esc_url( $chln_url ); ?>" tabindex="-1" aria-hidden="true"></a>
			<?php endif; ?>
			<div class="cta-content">
				<h2 class="cta-title has-en-font-family" id="cta-title"><?php echo chln_text( $attributes['heading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
					<p class="cta-summary"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
				<?php if ( chln_has_text( $attributes['ctaLabel'] ) && $chln_url ) : ?>
					<a class="button button-light arrow-link" href="<?php echo esc_url( $chln_url ); ?>"><?php echo chln_text( $attributes['ctaLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
