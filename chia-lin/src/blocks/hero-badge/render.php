<?php
/**
 * 主視覺標章.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

if ( ! chln_has_text( $attributes['label'] ) ) {
	return;
}
?>
<li <?php echo get_block_wrapper_attributes( array( 'class' => 'hero-badge' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<span class="hero-badge-label"><?php echo chln_text( $attributes['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php echo chln_icon( 'check-circle', 'hero-badge-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</li>
