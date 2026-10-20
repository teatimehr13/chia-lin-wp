<?php
/**
 * 藥品內頁：內容由樣板組件 parts/drug-single.html（chln/drug-single）輸出，固定文字在「外觀 → 編輯器 → 樣板組件」修改.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php block_template_part( 'drug-single' ); ?>
</main>
<?php
get_footer();
