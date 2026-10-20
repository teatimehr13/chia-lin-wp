<?php
/**
 * 找不到頁面：內容由樣板組件 parts/not-found.html（chln/not-found）輸出，固定文字在「外觀 → 編輯器 → 樣板組件」修改.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php block_template_part( 'not-found' ); ?>
</main>
<?php
get_footer();
