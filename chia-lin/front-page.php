<?php
/**
 * 首頁：「設定 → 閱讀」指定的首頁頁面內容（以 chln/home Pattern 建立）.
 * 尚未指定靜態首頁時，改用文章列表（index.php）.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

if ( 'page' !== get_option( 'show_on_front' ) ) {
	get_template_part( 'index' );
	return;
}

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
