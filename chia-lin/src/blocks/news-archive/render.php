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
$chln_crumbs = array(
	array(
		'label' => wp_strip_all_tags( (string) $attributes['homeLabel'] ),
		'url'   => chln_home_url(),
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
			<?php echo chln_pagination( $attributes['prevLabel'], $attributes['nextLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php else : ?>
			<p class="news-empty"><?php echo chln_text( $attributes['emptyText'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
	</div>
</div>
