<?php
/**
 * 首頁最新消息：與服務項目相同的左右版面，左邊區段標題組與按鈕，右邊最新幾則消息（日期｜標題｜箭頭）.
 * 沒有已發布的消息時整個區段不輸出.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_ids = get_posts(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => max( 1, min( 10, (int) $attributes['postsToShow'] ) ),
		'fields'              => 'ids',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	)
);
if ( ! $chln_ids ) {
	return;
}
$chln_url = chln_url( $attributes['ctaUrl'] );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'recent-news' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="news" aria-labelledby="news-title">
	<div class="recent-news-inner">
		<div class="recent-news-grid" data-motion>
			<div class="recent-news-intro">
				<?php echo chln_section_intro( $attributes['eyebrow'], $attributes['heading'], 'news-title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( chln_has_text( $attributes['ctaLabel'] ) && $chln_url ) : ?>
					<a class="button button-arrow recent-news-cta" href="<?php echo esc_url( $chln_url ); ?>"><?php echo chln_text( $attributes['ctaLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
			<ul class="news-list">
				<?php foreach ( $chln_ids as $chln_id ) : ?>
					<?php echo chln_news_item( $chln_id, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
