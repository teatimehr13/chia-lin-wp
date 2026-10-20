<?php
/**
 * 聯絡資訊卡：內容為網站設定的聯絡資訊（與 Footer 共用），標籤為區塊欄位.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_contact = chln_contact();
$chln_cards   = array(
	array(
		'label' => $attributes['phoneLabel'],
		'value' => $chln_contact['phone'],
		'url'   => chln_tel_url( $chln_contact['phone'] ),
	),
	array(
		'label' => $attributes['faxLabel'],
		'value' => $chln_contact['fax'],
		'url'   => '',
	),
	array(
		'label' => $attributes['emailLabel'],
		'value' => $chln_contact['email'],
		'url'   => $chln_contact['email'] ? 'mailto:' . $chln_contact['email'] : '',
	),
	array(
		'label' => $attributes['addressLabel'],
		'value' => $chln_contact['address'],
		'url'   => '',
	),
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'contact-info' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-label="<?php esc_attr_e( '聯絡資訊', 'chia-lin' ); ?>">
	<div class="contact-info-inner">
		<ul class="contact-info-list">
			<?php foreach ( $chln_cards as $chln_card ) : ?>
				<li class="contact-card">
					<p class="contact-card-label"><?php echo chln_text( $chln_card['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					<p class="contact-card-value">
						<?php if ( $chln_card['url'] ) : ?>
							<a href="<?php echo esc_url( $chln_card['url'] ); ?>"><?php echo esc_html( $chln_card['value'] ); ?></a>
						<?php else : ?>
							<span><?php echo esc_html( $chln_card['value'] ); ?></span>
						<?php endif; ?>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
