<?php
/**
 * 分類法列表：藥品分類（/products/<分類>/）的內容由樣板組件 parts/drug-archive.html（chln/drug-archive）輸出，固定文字在「外觀 → 編輯器 → 樣板組件」修改.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

// 其他分類法沿用一般文章列表.
if ( ! is_tax( 'drug_category' ) ) {
	get_template_part( 'index' );
	return;
}

get_header();
?>
<main id="main">
	<?php block_template_part( 'drug-archive' ); ?>
</main>
<?php
get_footer();
