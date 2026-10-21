<?php
/**
 * 藥品列表（樣板組件 parts/drug-archive.html）：全部產品、藥品分類、搜尋結果共用.
 *
 * 內容來自主查詢（inc/drug.php 的 pre_get_posts：只搜藥品、每頁 12 篇、排序），
 * 區塊欄位只有固定文字. 分類側欄在 991px 以下改為橫向捲動的分類列.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;

$chln_current = chln_drug_current_term();
$chln_active  = $chln_current ? array_merge( array( $chln_current->term_id ), get_ancestors( $chln_current->term_id, 'drug_category', 'taxonomy' ) ) : array();
$chln_tree    = chln_drug_category_tree();
$chln_heading = is_search()
	? sprintf( wp_strip_all_tags( (string) $attributes['searchHeading'] ), get_search_query() )
	: wp_strip_all_tags( (string) $attributes['heading'] );
$chln_sort    = chln_drug_current_sort();
$chln_action  = strtok( get_pagenum_link( 1, false ), '?' );
$chln_ing     = wp_strip_all_tags( (string) $attributes['ingredientLabel'] );
$chln_pages   = paginate_links(
	array(
		'type'      => 'array',
		'mid_size'  => 2,
		'end_size'  => 1,
		'prev_text' => esc_html( wp_strip_all_tags( (string) $attributes['prevLabel'] ) ),
		'next_text' => esc_html( wp_strip_all_tags( (string) $attributes['nextLabel'] ) ),
	)
);
// 省略號固定輸出「…」（中文語系的翻譯是「...」），與編輯器預覽相同.
$chln_pages = $chln_pages ? preg_replace( '#<span class="page-numbers dots">.*?</span>#', '<span class="page-numbers dots">…</span>', $chln_pages ) : $chln_pages;
$chln_sorts = array(
	'newest' => $attributes['sortNewest'],
	'oldest' => $attributes['sortOldest'],
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'drug-archive' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="drug-archive-inner">
		<aside class="drug-sidebar" aria-labelledby="drug-sidebar-title">
			<p class="drug-sidebar-title" id="drug-sidebar-title"><?php echo chln_text( $attributes['sidebarTitle'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<ul class="drug-nav">
				<?php foreach ( $chln_tree as $chln_node ) : ?>
					<?php
					$chln_open     = in_array( $chln_node['term']->term_id, $chln_active, true );
					$chln_expanded = $chln_current && $chln_current->parent === $chln_node['term']->term_id;
					?>
					<li class="drug-nav-item">
						<a class="drug-nav-parent<?php echo $chln_open ? ' is-active' : ''; ?><?php echo $chln_expanded ? ' is-expanded' : ''; ?>" href="<?php echo esc_url( chln_term_url( $chln_node['term'] ) ); ?>"<?php echo $chln_current && $chln_current->term_id === $chln_node['term']->term_id ? ' aria-current="page"' : ''; ?>><?php echo chln_icon( 'chevron-right', 'drug-nav-icon' ) . esc_html( $chln_node['term']->name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						<?php if ( $chln_open && $chln_node['children'] ) : ?>
							<ul class="drug-nav-children">
								<?php foreach ( $chln_node['children'] as $chln_child ) : ?>
									<?php $chln_is_current = $chln_current->term_id === $chln_child->term_id; ?>
									<li><a class="drug-nav-child<?php echo $chln_is_current ? ' is-active' : ''; ?>" href="<?php echo esc_url( chln_term_url( $chln_child ) ); ?>"<?php echo $chln_is_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $chln_child->name ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<span class="drug-sidebar-rule" aria-hidden="true"></span>
			<?php echo chln_search_form( 'drug-search', wp_strip_all_tags( (string) $attributes['searchPlaceholder'] ), false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</aside>
		<div class="drug-main">
			<?php echo chln_breadcrumbs( chln_breadcrumb_items( wp_strip_all_tags( (string) $attributes['homeLabel'] ), wp_strip_all_tags( (string) $attributes['allLabel'] ), wp_strip_all_tags( (string) $attributes['searchLabel'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="drug-main-head">
				<div class="drug-main-intro">
					<?php if ( chln_has_text( $attributes['eyebrow'] ) ) : ?>
						<p class="section-eyebrow has-en-font-family"><?php echo chln_text( $attributes['eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					<?php endif; ?>
					<h1 class="section-title drug-main-title"><?php echo esc_html( $chln_heading ); ?></h1>
				</div>
				<form class="drug-sort" method="get" action="<?php echo esc_url( $chln_action ); ?>" data-drug-sort>
					<?php if ( is_search() ) : ?>
						<input type="hidden" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
					<?php endif; ?>
					<label class="screen-reader-text" for="drug-sort-select"><?php echo esc_html( wp_strip_all_tags( (string) $attributes['sortPlaceholder'] ) ); ?></label>
					<select class="drug-sort-select" id="drug-sort-select" name="sort">
						<option value=""><?php echo esc_html( wp_strip_all_tags( (string) $attributes['sortPlaceholder'] ) ); ?></option>
						<?php foreach ( $chln_sorts as $chln_value => $chln_label ) : ?>
							<option value="<?php echo esc_attr( $chln_value ); ?>"<?php selected( $chln_sort, $chln_value ); ?>><?php echo esc_html( wp_strip_all_tags( (string) $chln_label ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="screen-reader-text" type="submit"><?php esc_html_e( '套用排序', 'chia-lin' ); ?></button>
				</form>
			</div>
			<nav class="drug-pills" aria-label="<?php echo esc_attr( wp_strip_all_tags( (string) $attributes['sidebarTitle'] ) ); ?>" data-drug-pills>
				<ul class="drug-pills-list">
					<?php foreach ( $chln_tree as $chln_node ) : ?>
						<?php $chln_pill = in_array( $chln_node['term']->term_id, $chln_active, true ); ?>
						<li><a class="drug-pill<?php echo $chln_pill ? ' is-active' : ''; ?>" href="<?php echo esc_url( chln_term_url( $chln_node['term'] ) ); ?>"><?php echo esc_html( $chln_node['term']->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<?php if ( have_posts() ) : ?>
				<ul class="drug-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<li><?php echo chln_drug_card( get_the_ID(), $chln_ing ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
						<?php
					endwhile;
					?>
				</ul>
				<?php if ( $chln_pages ) : ?>
					<nav class="pagination" aria-label="<?php esc_attr_e( '分頁', 'chia-lin' ); ?>">
						<ul class="pagination-list">
							<?php foreach ( $chln_pages as $chln_page ) : ?>
								<li><?php echo $chln_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php endif; ?>
			<?php else : ?>
				<p class="drug-empty"><?php echo chln_text( $attributes['emptyText'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
		</div>
	</div>
</div>
