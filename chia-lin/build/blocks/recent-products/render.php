<?php
/**
 * 最新品項：標題列（區段標題組、說明｜按鈕），下方為最新上架藥品的輪播（assets/js/slider.js），
 * 輪播左右延伸到畫面邊緣、停下的卡片對齊內容寬左緣.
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
$chln_ing = wp_strip_all_tags( (string) $attributes['ingredientLabel'] );

// 輪播腳本（Swiper＋assets/js/slider.js）只在有這個區塊的頁面載入（inc/assets.php 只註冊）.
wp_enqueue_script( 'chln-slider' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'recent-products' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="products" aria-labelledby="products-title">
	<div class="recent-products-inner" data-motion>
		<div class="recent-products-head">
			<div class="recent-products-intro">
				<?php echo chln_section_intro( $attributes['eyebrow'], $attributes['heading'], 'products-title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
					<p class="recent-products-summary"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
			</div>
			<?php if ( chln_has_text( $attributes['ctaLabel'] ) && $chln_url ) : ?>
				<div class="recent-products-actions">
					<a class="button button-arrow" href="<?php echo esc_url( $chln_url ); ?>"><?php echo chln_text( $attributes['ctaLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php endif; ?>
		</div>
		<div class="product-slider" data-slider>
			<ul class="product-slider-track">
				<?php foreach ( $chln_ids as $chln_id ) : ?>
					<li class="product-slider-slide"><?php echo chln_drug_card( $chln_id, $chln_ing, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
