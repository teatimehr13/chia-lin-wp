<?php
/**
 * 數據項目：自動模式顯示已發布的藥品數量加「+」.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_value = ! empty( $attributes['autoCount'] )
	? number_format_i18n( (int) wp_count_posts( 'drug' )->publish ) . '+'
	: chln_text( $attributes['value'] );
?>
<li <?php echo get_block_wrapper_attributes( array( 'class' => 'stat' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-motion>
	<p class="stat-value has-en-font-family"><?php echo $chln_value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
	<p class="stat-label"><?php echo chln_text( $attributes['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
</li>
