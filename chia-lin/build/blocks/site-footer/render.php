<?php
/**
 * 網站 Footer：Logo、聯絡資訊（與聯絡頁共用）、頁尾選單、QR code、社群圖示（裝飾）、版權.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_contact = chln_contact();
$chln_tel     = chln_tel_url( $chln_contact['phone'] );
$chln_menu    = wp_nav_menu(
	array(
		'theme_location' => 'footer',
		'container'      => '',
		'items_wrap'     => '%3$s',
		'depth'          => 2,
		'fallback_cb'    => false,
		'echo'           => false,
		'walker'         => new Chln_Footer_Menu_Walker(),
		// 與 edit.js 的 MENU_CLASSES 相同.
		'item_classes'   => array(
			'group' => 'footer-col',
			'title' => 'footer-title',
			'list'  => 'footer-list',
		),
	)
);
$chln_qrs     = array_filter(
	array(
		chln_image( $attributes['qrCode'], array( 'class' => 'footer-qr-image' ) ),
		chln_image( $attributes['qrLine'], array( 'class' => 'footer-qr-image' ) ),
	)
);
?>
<footer <?php echo get_block_wrapper_attributes( array( 'class' => 'site-footer' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="site-footer-inner">
		<div class="site-footer-top">
			<?php echo chln_site_logo( 'site-logo site-logo-footer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<div class="site-footer-middle">
			<div class="footer-col">
				<p class="footer-title"><?php echo chln_text( $attributes['contactTitle'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<ul class="footer-list">
					<?php if ( $chln_contact['phone'] ) : ?>
						<li><?php echo $chln_tel ? '<a href="' . esc_url( $chln_tel ) . '">' . esc_html( $chln_contact['phone'] ) . '</a>' : esc_html( $chln_contact['phone'] ); ?></li>
					<?php endif; ?>
					<?php if ( $chln_contact['email'] ) : ?>
						<li><a href="<?php echo esc_url( 'mailto:' . $chln_contact['email'] ); ?>"><?php echo esc_html( $chln_contact['email'] ); ?></a></li>
					<?php endif; ?>
					<?php if ( $chln_contact['address'] ) : ?>
						<li><span><?php echo esc_html( $chln_contact['address'] ); ?></span></li>
					<?php endif; ?>
				</ul>
			</div>
			<span class="footer-spacer" aria-hidden="true"></span>
			<?php if ( $chln_menu ) : ?>
				<nav class="footer-nav" aria-label="<?php esc_attr_e( '頁尾導覽', 'chia-lin' ); ?>">
					<?php echo $chln_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</nav>
			<?php endif; ?>
			<div class="footer-qr">
				<?php echo implode( '', $chln_qrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
		<div class="site-footer-bottom">
			<ul class="social-icons" aria-hidden="true">
				<li><?php echo chln_icon( 'x', 'social-icon social-icon-x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
				<li><?php echo chln_icon( 'facebook', 'social-icon social-icon-facebook' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
				<li><?php echo chln_icon( 'instagram', 'social-icon social-icon-instagram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
				<li><?php echo chln_icon( 'line', 'social-icon social-icon-line' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			</ul>
			<div class="footer-legal">
				<?php // 隱私權政策：「設定 → 隱私權」指定的已發佈頁面（Polylang 依語言換成翻譯）；沒有時不顯示. ?>
				<?php if ( get_privacy_policy_url() ) : ?>
					<a class="footer-privacy" href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( '隱私權政策', 'chia-lin' ); ?></a>
				<?php endif; ?>
				<?php if ( chln_has_text( $attributes['copyright'] ) ) : ?>
					<p class="copyright"><?php echo chln_text( $attributes['copyright'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
				<?php // 作品集聲明：用了真實公司的名稱，避免被誤認成官方網站；固定文字，不開放在編輯器修改. ?>
				<p class="footer-disclaimer"><?php esc_html_e( '作品集展示，非官方網站。', 'chia-lin' ); ?></p>
			</div>
		</div>
	</div>
</footer>
