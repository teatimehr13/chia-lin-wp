<?php
/**
 * 主視覺：背景圖、標題（h1）、說明、認證標章（子區塊 chln/hero-badge）.
 *
 * @package chia-lin
 *
 * @var array  $attributes 區塊欄位.
 * @var string $content    子區塊（標章）.
 */

defined( 'ABSPATH' ) || exit;

// 首屏主圖：不延遲載入；裝飾性背景，alt 以欄位為準（預設空字串）.
$chln_image = chln_image(
	$attributes['image'],
	array(
		'class'    => 'hero-image',
		'size'     => 'full',
		'priority' => true,
	)
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'hero' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php echo $chln_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<div class="hero-inner">
		<div class="hero-content" data-motion>
			<h1 class="hero-title"><?php echo chln_text( $attributes['heading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
			<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
				<p class="hero-summary"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
			<?php if ( trim( $content ) ) : ?>
				<ul class="hero-badges"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></ul>
			<?php endif; ?>
		</div>
	</div>
</section>
