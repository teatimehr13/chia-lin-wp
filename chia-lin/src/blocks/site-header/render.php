<?php
/**
 * 網站 Header：Logo、主選單（含產品分類下拉）、搜尋；991px 以下改為左側 offcanvas 選單.
 *
 * 保留 data-nav-* 與 aria 屬性（assets/js/navigation.js 依此運作），edit.js 輸出相同結構.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_open        = __( '開啟主選單', 'chia-lin' );
$chln_close       = __( '關閉主選單', 'chia-lin' );
$chln_placeholder = wp_strip_all_tags( (string) $attributes['searchPlaceholder'] );
// 詢價清單（assets/js/inquiry.js 顯示件數；清單是空的時候不顯示）.
$chln_inquiry     = chln_url( $attributes['inquiryUrl'] );
$chln_inquiry_lbl = wp_strip_all_tags( (string) $attributes['inquiryLabel'] );
$chln_wrapper     = get_block_wrapper_attributes(
	array(
		'class'            => 'site-header',
		'data-nav'         => '',
		'data-nav-desktop' => '(min-width: 992px)',
	)
);
$chln_menu        = wp_nav_menu(
	array(
		'theme_location' => 'primary',
		'container'      => '',
		'items_wrap'     => '<ul class="primary-nav-list">%3$s</ul>',
		'depth'          => 2,
		'fallback_cb'    => false,
		'echo'           => false,
		'walker'         => new Chln_Primary_Menu_Walker(),
		// 與 edit.js 的 MENU_CLASSES 相同.
		'item_classes'   => array(
			'item'         => 'primary-nav-item',
			'link'         => 'primary-nav-link',
			'trigger'      => 'primary-nav-trigger',
			'submenu'      => 'mega-menu',
			'submenu_list' => 'mega-menu-list',
			'subitem'      => 'mega-menu-item',
			'sublink'      => 'mega-menu-link',
		),
	)
);
?>
<header <?php echo $chln_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="site-header-inner">
		<?php echo chln_site_logo( 'site-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<nav class="primary-nav" id="primary-nav" data-nav-panel aria-label="<?php esc_attr_e( '主要導覽', 'chia-lin' ); ?>">
			<button class="primary-nav-close" type="button" data-nav-close aria-label="<?php echo esc_attr( $chln_close ); ?>"><?php echo chln_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php echo $chln_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="offcanvas-search">
				<?php echo chln_search_form( 'search-form search-form-offcanvas', $chln_placeholder ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</nav>
		<?php echo chln_search_form( 'search-form search-form-header', $chln_placeholder ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $chln_inquiry ) : ?>
			<a class="header-inquiry" href="<?php echo esc_url( $chln_inquiry . '#inquiry' ); ?>" data-inquiry-link data-label="<?php echo esc_attr( $chln_inquiry_lbl ); ?>" aria-label="<?php echo esc_attr( $chln_inquiry_lbl ); ?>" hidden><?php echo chln_icon( 'inquiry', 'header-inquiry-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="header-inquiry-count" data-inquiry-count>0</span></a>
		<?php endif; ?>
		<button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="primary-nav" aria-label="<?php echo esc_attr( $chln_open ); ?>" data-label-open="<?php echo esc_attr( $chln_open ); ?>" data-label-close="<?php echo esc_attr( $chln_close ); ?>"><?php echo chln_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		<button class="nav-scrim" type="button" data-nav-scrim tabindex="-1" aria-label="<?php echo esc_attr( $chln_close ); ?>"></button>
	</div>
</header>
