<?php
/**
 * 藥品列表（樣板組件 parts/drug-archive.html）：全部產品、藥品分類、搜尋結果共用.
 *
 * 內容來自主查詢（inc/drug.php 的 pre_get_posts：只搜藥品、每頁 24 篇、排序），
 * 區塊欄位只有固定文字. 上方標題區與聯絡我們的「頁面標題」區塊相同（.page-heading-inner），多了麵包屑；
 * 分類側欄（全部產品＋第一層分類，含子分類的品項數）在 991px 以下改為橫向捲動的分類列；
 * 卡片底部「加入詢價」使用詢價清單 store（inc/interactivity.php）.
 * 整個區塊是 Interactivity Router 的替換範圍（view.js）：點分類、分頁、排序時只換掉這一塊，不重新載入頁面.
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
// 「全部產品」：全部產品列表（不含搜尋）時為目前項目.
$chln_all_url     = (string) get_post_type_archive_link( 'drug' );
$chln_all_current = is_post_type_archive( 'drug' ) && ! is_search();
$chln_all_label   = wp_strip_all_tags( (string) $attributes['allLabel'] );
// 件數：「共 %s 項產品」，數字加粗.
$chln_count_parts = explode( '%s', wp_strip_all_tags( (string) $attributes['countLabel'] ), 2 );
$chln_count       = esc_html( $chln_count_parts[0] ) . ( isset( $chln_count_parts[1] ) ? '<strong>' . esc_html( number_format_i18n( (int) $wp_query->found_posts ) ) . '</strong>' . esc_html( $chln_count_parts[1] ) : '' );
$chln_inquiry     = wp_strip_all_tags( (string) $attributes['inquiryLabel'] );
if ( '' !== $chln_inquiry ) {
	chln_use_inquiry_list();
}
?>
<div
	<?php
	echo get_block_wrapper_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		array(
			'class'                 => 'drug-archive',
			'data-wp-interactive'   => 'chln/drug-archive',
			'data-wp-router-region' => 'chln/drug-archive',
			'data-wp-on--click'     => 'actions.navigate',
			'data-wp-on--mouseover' => 'actions.prefetch',
		)
	);
	?>
>
	<header class="page-heading-inner drug-archive-heading">
		<?php echo chln_breadcrumbs( chln_breadcrumb_items( wp_strip_all_tags( (string) $attributes['homeLabel'] ), $chln_all_label, wp_strip_all_tags( (string) $attributes['searchLabel'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( chln_has_text( $attributes['eyebrow'] ) ) : ?>
			<p class="page-heading-eyebrow has-en-font-family"><?php echo chln_text( $attributes['eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
		<h1 class="page-heading-title"><?php echo esc_html( $chln_heading ); ?></h1>
	</header>
	<div class="drug-archive-inner">
		<aside class="drug-sidebar" aria-labelledby="drug-sidebar-title">
			<p class="drug-sidebar-title" id="drug-sidebar-title"><?php echo chln_text( $attributes['sidebarTitle'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<ul class="drug-nav">
				<?php if ( $chln_all_url && '' !== $chln_all_label ) : ?>
					<li class="drug-nav-item">
						<a class="drug-nav-parent<?php echo $chln_all_current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $chln_all_url ); ?>"<?php echo $chln_all_current ? ' aria-current="page"' : ''; ?>><?php echo chln_icon( 'chevron-right', 'drug-nav-icon' ) . esc_html( $chln_all_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="drug-nav-count"><?php echo esc_html( number_format_i18n( (int) wp_count_posts( 'drug' )->publish ) ); ?></span></a>
					</li>
				<?php endif; ?>
				<?php foreach ( $chln_tree as $chln_node ) : ?>
					<?php
					$chln_open     = in_array( $chln_node['term']->term_id, $chln_active, true );
					$chln_expanded = $chln_current && $chln_current->parent === $chln_node['term']->term_id;
					?>
					<li class="drug-nav-item">
						<a class="drug-nav-parent<?php echo $chln_open ? ' is-active' : ''; ?><?php echo $chln_expanded ? ' is-expanded' : ''; ?>" href="<?php echo esc_url( chln_term_url( $chln_node['term'] ) ); ?>"<?php echo $chln_current && $chln_current->term_id === $chln_node['term']->term_id ? ' aria-current="page"' : ''; ?>><?php echo chln_icon( 'chevron-right', 'drug-nav-icon' ) . esc_html( $chln_node['term']->name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="drug-nav-count"><?php echo esc_html( number_format_i18n( chln_drug_term_total( $chln_node['term'] ) ) ); ?></span></a>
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
		</aside>
		<div class="drug-main">
			<div class="drug-main-head">
				<p class="drug-count"><?php echo $chln_count; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 上方已逐段跳脫. ?></p>
				<form class="drug-sort" method="get" action="<?php echo esc_url( $chln_action ); ?>">
					<?php if ( is_search() ) : ?>
						<input type="hidden" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
					<?php endif; ?>
					<label class="screen-reader-text" for="drug-sort-select"><?php echo esc_html( wp_strip_all_tags( (string) $attributes['sortPlaceholder'] ) ); ?></label>
					<select class="drug-sort-select" id="drug-sort-select" name="sort" data-wp-on--change="actions.sort">
						<option value=""><?php echo esc_html( wp_strip_all_tags( (string) $attributes['sortPlaceholder'] ) ); ?></option>
						<?php foreach ( $chln_sorts as $chln_value => $chln_label ) : ?>
							<option value="<?php echo esc_attr( $chln_value ); ?>"<?php selected( $chln_sort, $chln_value ); ?>><?php echo esc_html( wp_strip_all_tags( (string) $chln_label ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="screen-reader-text" type="submit"><?php esc_html_e( '套用排序', 'chia-lin' ); ?></button>
				</form>
			</div>
			<nav class="drug-pills" aria-label="<?php echo esc_attr( wp_strip_all_tags( (string) $attributes['sidebarTitle'] ) ); ?>" data-wp-init="callbacks.initPills">
				<ul class="drug-pills-list">
					<?php if ( $chln_all_url && '' !== $chln_all_label ) : ?>
						<li><a class="drug-pill<?php echo $chln_all_current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $chln_all_url ); ?>"><?php echo esc_html( $chln_all_label ); ?></a></li>
					<?php endif; ?>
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
						<li><?php echo chln_drug_card( get_the_ID(), $chln_ing, true, $chln_inquiry ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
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
