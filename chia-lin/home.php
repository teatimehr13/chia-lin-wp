<?php
/**
 * 最新消息列表（文章頁 /news/）：內容由樣板組件 parts/news-archive.html（chln/news-archive）輸出，固定文字在「外觀 → 編輯器 → 樣板組件」修改.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php block_template_part( 'news-archive' ); ?>
</main>
<?php
get_footer();
