<?php
/**
 * 找不到頁面（樣板組件 parts/not-found.html）：標題與搜尋框.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'not-found' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<h1 class="not-found-title"><?php echo chln_text( $attributes['heading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
	<?php echo chln_search_form( 'not-found-search', wp_strip_all_tags( (string) $attributes['searchPlaceholder'] ), false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
