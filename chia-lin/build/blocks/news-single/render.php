<?php
/**
 * 最新消息內頁（樣板組件 parts/news-single.html）：麵包屑、日期、標題、內文（後台編輯的區塊內容），
 * 最下方上一則｜回列表｜下一則.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_id = get_queried_object_id();
if ( ! $chln_id || 'post' !== get_post_type( $chln_id ) ) {
	return;
}
$chln_list   = chln_news_url();
$chln_page   = (int) get_option( 'page_for_posts' );
$chln_page   = $chln_page && function_exists( 'pll_get_post' ) ? (int) pll_get_post( $chln_page ) : $chln_page;
$chln_crumbs = array(
	array(
		'label' => wp_strip_all_tags( (string) $attributes['homeLabel'] ),
		'url'   => chln_home_url(),
	),
);
if ( $chln_page ) {
	$chln_crumbs[] = array(
		'label' => get_the_title( $chln_page ),
		'url'   => $chln_list,
	);
}
$chln_crumbs[] = array(
	'label' => get_the_title( $chln_id ),
	'url'   => '',
);
// 上一則較舊、下一則較新（列表由新到舊）.
$chln_prev = get_previous_post();
$chln_next = get_next_post();

/**
 * 上一則／下一則連結；沒有時輸出空的佔位，讓「回列表」維持置中.
 *
 * @param WP_Post|null|string $post  文章.
 * @param string              $label 文字.
 * @param string              $dir   prev 或 next.
 * @return string
 */
$chln_adjacent = static function ( $post, $label, $dir ) {
	if ( ! $post instanceof WP_Post ) {
		return '<span class="news-nav-item is-' . $dir . '"></span>';
	}
	$icon = chln_icon( 'prev' === $dir ? 'arrow-back' : 'arrow-forward', 'news-nav-icon' );
	return '<a class="news-nav-item is-' . $dir . '" href="' . esc_url( get_permalink( $post ) ) . '" rel="' . $dir . '">'
		. ( 'prev' === $dir ? $icon : '' )
		. '<span class="news-nav-text"><span class="news-nav-label">' . esc_html( $label ) . '</span><span class="news-nav-title">' . esc_html( get_the_title( $post ) ) . '</span></span>'
		. ( 'next' === $dir ? $icon : '' )
		. '</a>';
};
?>
<article <?php echo get_block_wrapper_attributes( array( 'class' => 'news-single' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="news-single-inner">
		<?php echo chln_breadcrumbs( $chln_crumbs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<header class="news-single-header">
			<?php echo chln_news_date( $chln_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h1 class="news-single-title"><?php echo esc_html( get_the_title( $chln_id ) ); ?></h1>
		</header>
		<div class="news-single-content chln-entry-content">
			<?php
			// WordPress 核心的內文過濾器（區塊、短代碼、段落）.
			echo apply_filters( 'the_content', str_replace( ']]>', ']]&gt;', (string) get_post_field( 'post_content', $chln_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			?>
		</div>
		<nav class="news-nav" aria-label="<?php esc_attr_e( '其他消息', 'chia-lin' ); ?>">
			<?php echo $chln_adjacent( $chln_prev, wp_strip_all_tags( (string) $attributes['prevLabel'] ), 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<a class="button button-outline news-nav-back" href="<?php echo esc_url( $chln_list ); ?>"><?php echo chln_text( $attributes['backLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php echo $chln_adjacent( $chln_next, wp_strip_all_tags( (string) $attributes['nextLabel'] ), 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</nav>
	</div>
</article>
