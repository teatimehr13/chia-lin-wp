<?php
/**
 * 數據列：子區塊 chln/stat.
 *
 * @package chia-lin
 *
 * @var string $content 子區塊.
 */

defined( 'ABSPATH' ) || exit;
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'stats' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-label="<?php esc_attr_e( '數據', 'chia-lin' ); ?>">
	<div class="stats-inner">
		<ul class="stats-list"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></ul>
	</div>
</section>
