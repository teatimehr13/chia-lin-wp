<?php
/**
 * Template Name: 設計版面
 * Template Post Type: page
 *
 * 設計稿中有完整版面的內頁（例如「關於我們」頁）：只輸出頁面內容（以 patterns/page-*.php 建立），
 * 不加頁面標題與內文外框，和首頁（front-page.php）相同。一般內頁不選這個模板，沿用 singular.php.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();
