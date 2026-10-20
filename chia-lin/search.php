<?php
/**
 * 網站搜尋結果（只搜藥品），版面與藥品列表相同：內容由樣板組件 parts/drug-archive.html（chln/drug-archive）輸出，固定文字在「外觀 → 編輯器 → 樣板組件」修改.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php block_template_part( 'drug-archive' ); ?>
</main>
<?php
get_footer();
