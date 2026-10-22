<?php
/**
 * 最新消息內頁（單篇文章）：內容由樣板組件 parts/news-single.html（chln/news-single）輸出，固定文字在「外觀 → 編輯器 → 樣板組件」修改.
 * 藥品內頁另有 single-drug.php；一般頁面用 singular.php.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php block_template_part( 'news-single' ); ?>
</main>
<?php
get_footer();
