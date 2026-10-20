<?php
/**
 * 頁面標題：英文眉標、h1、分隔線（左側藍色短線）.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;
?>
<header <?php echo get_block_wrapper_attributes( array( 'class' => 'page-heading' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="page-heading-inner">
		<?php if ( chln_has_text( $attributes['eyebrow'] ) ) : ?>
			<p class="page-heading-eyebrow has-en-font-family"><?php echo chln_text( $attributes['eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
		<h1 class="page-heading-title"><?php echo chln_text( $attributes['heading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
		<span class="page-heading-rule" aria-hidden="true"></span>
	</div>
</header>
