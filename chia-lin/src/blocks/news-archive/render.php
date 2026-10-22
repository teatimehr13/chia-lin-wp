<?php
/**
 * 最新消息列表（樣板組件 parts/news-archive.html，文章頁 /news/）.
 *
 * 內容來自主查詢（每頁篇數為「設定 → 閱讀」的值），區塊欄位只有固定文字.
 * 上方標題區與產品列表相同（.page-heading-inner＋麵包屑）；每則一列：日期｜標題與摘要｜箭頭.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_heading = wp_strip_all_tags( (string) $attributes['heading'] );
$chln_pages   = paginate_links(
	array(
		'type'      => 'array',
		'mid_size'  => 2,
		'end_size'  => 1,
		'prev_text' => esc_html( wp_strip_all_tags( (string) $attributes['prevLabel'] ) ),
		'next_text' => esc_html( wp_strip_all_tags( (string) $attributes['nextLabel'] ) ),
	)
);
// 省略號固定輸出「…」，與產品列表相同.
$chln_pages  = $chln_pages ? preg_replace( '#<span class="page-numbers dots">.*?</span>#', '<span class="page-numbers dots">…</span>', $chln_pages ) : $chln_pages;
$chln_crumbs = array(
	array(
		'label' => wp_strip_all_tags( (string) $attributes['homeLabel'] ),
		'url'   => home_url( '/' ),
	),
	array(
		'label' => $chln_heading,
		'url'   => '',
	),
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'news-archive' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<header class="page-heading-inner news-archive-heading">
		<?php echo chln_breadcrumbs( $chln_crumbs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( chln_has_text( $attributes['eyebrow'] ) ) : ?>
			<p class="page-heading-eyebrow has-en-font-family"><?php echo chln_text( $attributes['eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
		<h1 class="page-heading-title"><?php echo esc_html( $chln_heading ); ?></h1>
	</header>
	<div class="news-archive-inner">
		<?php if ( have_posts() ) : ?>
			<ul class="news-list">
				<?php
				while ( have_posts() ) :
					the_post();
					echo chln_news_item( get_the_ID(), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				endwhile;
				wp_reset_postdata();
				?>
			</ul>
			<?php if ( $chln_pages ) : ?>
				<nav class="pagination" aria-label="<?php esc_attr_e( '分頁', 'chia-lin' ); ?>">
					<ul class="pagination-list">
						<?php foreach ( $chln_pages as $chln_page ) : ?>
							<li><?php echo $chln_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<p class="news-empty"><?php echo chln_text( $attributes['emptyText'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
	</div>
</div>
