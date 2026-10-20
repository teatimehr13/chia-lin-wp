<?php
/**
 * 單篇文章與一般頁面。設計稿沒有內頁時的基本版面，class 依需要補 CSS.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="chln-entry">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class(); ?>>
			<header class="chln-entry-header">
				<?php the_title( '<h1 class="chln-entry-title">', '</h1>' ); ?>
				<?php if ( 'post' === get_post_type() ) : ?>
					<p class="chln-entry-meta">
						<time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( get_the_date( 'Y.m.d' ) ); ?></time>
						<?php echo wp_kses_post( get_the_category_list( '、' ) ); ?>
					</p>
				<?php endif; ?>
			</header>
			<div class="chln-entry-content">
				<?php the_content(); ?>
			</div>
		</article>
		<?php
	endwhile;
	?>
</main>
<?php
get_footer();
