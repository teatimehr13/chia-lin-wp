<?php
/**
 * 網站 Header：Logo、主選單（含產品分類下拉）、搜尋、語言切換（inc/i18n.php）；991px 以下改為左側 offcanvas 選單.
 *
 * 搜尋：放大鏡按鈕開啟原生 popover（Header 下方展開的搜尋列）；開關、Esc、點外面關閉與焦點由瀏覽器處理，不需要腳本.
 * 991px 以下：放大鏡與詢價清單留在 Header，語言切換移到 offcanvas 選單底部.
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
// 詢價清單（Interactivity API store「chln/inquiry」，inc/interactivity.php）：圖示＋件數（清單是空的時候隱藏）、
// 滑過時的清單預覽（只在可滑過的裝置）、加入後右下角的通知.
$chln_inquiry = chln_url( $attributes['inquiryUrl'] );
if ( $chln_inquiry ) {
	$chln_inquiry .= '#inquiry';
	chln_use_inquiry_list();
}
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
			<div class="offcanvas-lang">
				<?php echo chln_language_switcher(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inc/i18n.php 已跳脫. ?>
			</div>
		</nav>
		<?php echo chln_language_switcher(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inc/i18n.php 已跳脫. ?>
		<button class="header-search-toggle" type="button" popovertarget="header-search" aria-label="<?php esc_attr_e( '搜尋', 'chia-lin' ); ?>"><?php echo chln_line_icon( 'search', 'header-search-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		<?php if ( $chln_inquiry ) : ?>
			<div
				class="header-inquiry"
				data-wp-interactive="chln/inquiry"
				<?php
				echo wp_interactivity_data_wp_context( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					array(
						'label'     => wp_strip_all_tags( (string) $attributes['inquiryLabel'] ),
						'moreLabel' => wp_strip_all_tags( (string) $attributes['inquiryMoreLabel'] ),
					)
				);
				?>
				data-wp-init="callbacks.init"
				data-wp-bind--hidden="!state.hasItems"
				data-wp-on--mouseenter="actions.openPopover"
				data-wp-on--mouseleave="actions.closePopover"
				data-wp-on--focusin="actions.openPopover"
				data-wp-on--focusout="actions.closePopover"
				data-wp-on-document--keydown="actions.closeOnEscape"
			>
				<a class="header-inquiry-link" href="<?php echo esc_url( $chln_inquiry ); ?>" data-wp-bind--aria-label="state.linkLabel"><?php echo chln_line_icon( 'inquiry', 'header-inquiry-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="header-inquiry-count" data-wp-text="state.count">0</span></a>
				<div class="inquiry-popover" data-wp-bind--hidden="!state.popoverOpen">
					<ul class="inquiry-popover-list">
						<template data-wp-each--item="state.previewItems" data-wp-each-key="context.item.id">
							<li class="inquiry-popover-item">
								<span class="inquiry-popover-media"><img alt="" data-wp-bind--src="context.item.image" data-wp-bind--hidden="!context.item.image"></span>
								<span class="inquiry-popover-name" data-wp-text="context.item.title"></span>
								<span class="inquiry-popover-qty">× <span data-wp-text="context.item.qty"></span></span>
							</li>
						</template>
					</ul>
					<p class="inquiry-popover-more" data-wp-bind--hidden="!state.moreText" data-wp-text="state.moreText"></p>
					<a class="button inquiry-popover-go" href="<?php echo esc_url( $chln_inquiry ); ?>"><?php echo chln_text( $attributes['inquiryGoLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</div>
		<?php endif; ?>
		<button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="primary-nav" aria-label="<?php echo esc_attr( $chln_open ); ?>" data-label-open="<?php echo esc_attr( $chln_open ); ?>" data-label-close="<?php echo esc_attr( $chln_close ); ?>"><?php echo chln_line_icon( 'menu', 'nav-toggle-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		<button class="nav-scrim" type="button" data-nav-scrim tabindex="-1" aria-label="<?php echo esc_attr( $chln_close ); ?>"></button>
	</div>
	<div class="header-search" id="header-search" popover>
		<div class="header-search-inner">
			<?php echo chln_search_form( 'search-form search-form-panel', $chln_placeholder, true, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<button class="header-search-close" type="button" popovertarget="header-search" popovertargetaction="hide" aria-label="<?php esc_attr_e( '關閉', 'chia-lin' ); ?>"><?php echo chln_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
	</div>
	<?php if ( $chln_inquiry ) : ?>
		<div
			class="inquiry-toast"
			role="status"
			data-wp-interactive="chln/inquiry"
			data-wp-class--is-visible="state.toast.visible"
			data-wp-on--mouseenter="actions.pauseToast"
			data-wp-on--mouseleave="actions.resumeToast"
		>
			<span class="inquiry-toast-media"><img alt="" data-wp-bind--src="state.toast.image" data-wp-bind--hidden="!state.toast.image"></span>
			<div class="inquiry-toast-body">
				<p class="inquiry-toast-label"><?php echo chln_text( $attributes['inquiryAddedLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<p class="inquiry-toast-title" data-wp-text="state.toast.title"></p>
				<a class="arrow-link inquiry-toast-go" href="<?php echo esc_url( $chln_inquiry ); ?>"><?php echo chln_text( $attributes['inquiryGoLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>
			<button class="inquiry-toast-close" type="button" aria-label="<?php esc_attr_e( '關閉', 'chia-lin' ); ?>" data-wp-on--click="actions.dismissToast"><?php echo chln_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
	<?php endif; ?>
</header>
