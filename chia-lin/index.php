<?php
/**
 * 文章列表（文章頁、分類、搜尋、404 等）。設計稿沒有內頁時的基本版面，class 依需要補 CSS.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_home() ) {
	$chln_title = get_option( 'page_for_posts' ) ? get_the_title( get_option( 'page_for_posts' ) ) : get_bloginfo( 'name' );
} elseif ( is_search() ) {
	/* translators: %s: search keywords */
	$chln_title = sprintf( __( '搜尋：%s', 'chia-lin' ), get_search_query() );
} elseif ( is_404() ) {
	$chln_title = __( '找不到頁面', 'chia-lin' );
} else {
	$chln_title = wp_strip_all_tags( get_the_archive_title() );
}
?>
<main id="main" class="chln-entry">
	<header class="chln-entry-header">
		<h1 class="chln-entry-title"><?php echo esc_html( $chln_title ); ?></h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<ul class="chln-entry-list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<li <?php post_class(); ?>>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p class="chln-entry-meta"><time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d' ) ); ?></time></p>
					<?php the_excerpt(); ?>
				</li>
				<?php
			endwhile;
			?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( '目前沒有內容。', 'chia-lin' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
