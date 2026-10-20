<?php
/**
 * 最新品項：標題列（區段標題組、說明｜輪播切換、按鈕），下方為最新上架藥品的輪播（assets/js/slider.js），
 * 輪播左側對齊內容寬、往右延伸到畫面邊緣.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_ids = get_posts(
	array(
		'post_type'      => 'drug',
		'posts_per_page' => max( 1, min( 12, (int) $attributes['postsToShow'] ) ),
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'orderby'        => 'ID',
		'order'          => 'DESC',
	)
);
$chln_url = chln_url( $attributes['ctaUrl'] );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'recent-products' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="products" aria-labelledby="products-title">
	<div class="recent-products-inner" data-slider data-motion>
		<div class="recent-products-head">
			<div class="recent-products-intro">
				<?php echo chln_section_intro( $attributes['eyebrow'], $attributes['heading'], 'products-title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
					<p class="recent-products-summary"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
			</div>
			<div class="recent-products-actions">
				<div class="product-slider-arrows">
					<button class="product-slider-arrow" type="button" data-slider-prev disabled><?php echo chln_icon( 'arrow-back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( '上一個', 'chia-lin' ); ?></button>
					<button class="product-slider-arrow" type="button" data-slider-next><?php esc_html_e( '下一個', 'chia-lin' ); ?><?php echo chln_icon( 'arrow-forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				</div>
				<?php if ( chln_has_text( $attributes['ctaLabel'] ) && $chln_url ) : ?>
					<a class="button arrow-link" href="<?php echo esc_url( $chln_url ); ?>"><?php echo chln_text( $attributes['ctaLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		</div>
		<ul class="product-slider-track" data-slider-track>
			<?php foreach ( $chln_ids as $chln_id ) : ?>
				<li class="product-slider-slide"><?php echo chln_drug_card( $chln_id, '', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
