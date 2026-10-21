<?php
/**
 * 藥品內頁（樣板組件 parts/drug-single.html）：麵包屑、主圖與相簿（assets/js/lightbox.js 放大）、
 * 產品資訊（ACF 欄位，沒填的不顯示）、相關產品.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_id      = get_queried_object_id();
$chln_labels  = array(
	'ingredient'    => $attributes['ingredientField'],
	'specification' => $attributes['specificationField'],
	'nhi_code'      => $attributes['nhiCodeField'],
	'indication'    => $attributes['indicationField'],
	'notes'         => $attributes['notesField'],
	'dosage'        => $attributes['dosageField'],
);
$chln_thumb   = (int) get_post_thumbnail_id( $chln_id );
$chln_gallery = chln_drug_gallery_ids( $chln_id );
$chln_related = chln_drug_related_ids( $chln_id );
$chln_ing     = wp_strip_all_tags( (string) $attributes['ingredientLabel'] );
$chln_title   = get_the_title( $chln_id );
// 加入詢價清單（Interactivity API store「chln/inquiry」，inc/interactivity.php）；已加入時顯示提示與前往詢價表單的連結.
$chln_inquiry = chln_url( $attributes['inquiryUrl'] );
if ( $chln_inquiry && chln_has_text( $attributes['inquiryLabel'] ) ) {
	chln_use_inquiry_list();
}
// 多行欄位保留換行；詳細介紹的行高較寬.
$chln_classes = array(
	'notes'  => 'drug-field is-multiline',
	'dosage' => 'drug-field is-multiline is-long',
);

/**
 * 可放大的圖片連結.
 *
 * @param int    $id    附件 ID.
 * @param string $css_class 連結 class.
 * @param string $size  顯示尺寸.
 * @param bool   $first 是否為首屏主圖.
 * @return string
 */
$chln_zoom = static function ( $id, $css_class, $size, $first ) use ( $chln_title ) {
	$full = wp_get_attachment_image_src( $id, 'full' );
	if ( ! $full ) {
		return '';
	}
	$image = wp_get_attachment_image(
		$id,
		$size,
		false,
		array(
			'alt'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'loading' => $first ? false : 'lazy',
		)
	);
	/* translators: %s: 藥品名稱 */
	$label = sprintf( __( '放大檢視 %s 圖片', 'chia-lin' ), $chln_title );
	return '<a class="' . esc_attr( $css_class ) . '" href="' . esc_url( $full[0] ) . '" data-lightbox aria-label="' . esc_attr( $label ) . '">' . $image . '</a>';
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'drug-single' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="drug-detail">
		<div class="drug-detail-inner">
			<?php echo chln_breadcrumbs( chln_breadcrumb_items( wp_strip_all_tags( (string) $attributes['homeLabel'] ), '', '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="drug-detail-grid">
				<div class="drug-media">
					<div class="drug-media-main">
						<?php echo $chln_thumb ? $chln_zoom( $chln_thumb, 'drug-media-link', 'large', true ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<?php if ( $chln_gallery ) : ?>
						<ul class="drug-gallery">
							<?php foreach ( $chln_gallery as $chln_image_id ) : ?>
								<li><?php echo $chln_zoom( $chln_image_id, 'drug-gallery-link', 'medium_large', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
				<div class="drug-info">
					<h1 class="drug-title"><?php echo esc_html( $chln_title ); ?></h1>
					<dl class="drug-fields">
						<?php foreach ( $chln_labels as $chln_key => $chln_label ) : ?>
							<?php $chln_value = trim( (string) get_post_meta( $chln_id, $chln_key, true ) ); ?>
							<?php if ( '' !== $chln_value ) : ?>
								<div class="<?php echo esc_attr( $chln_classes[ $chln_key ] ?? 'drug-field' ); ?>">
									<dt class="drug-field-label"><?php echo chln_text( $chln_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dt>
									<dd class="drug-field-value"><?php echo esc_html( $chln_value ); ?></dd>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</dl>
					<?php if ( $chln_inquiry && chln_has_text( $attributes['inquiryLabel'] ) ) : ?>
						<div
							class="drug-inquiry"
							data-wp-interactive="chln/inquiry"
							<?php
							echo wp_interactivity_data_wp_context( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								array(
									'item' => array(
										'id'    => $chln_id,
										'title' => $chln_title,
										'url'   => get_permalink( $chln_id ),
										'image' => (string) get_the_post_thumbnail_url( $chln_id, 'thumbnail' ),
									),
								)
							);
							?>
							data-wp-init="callbacks.init"
						>
							<button class="button drug-inquiry-add" type="button" data-wp-on--click="actions.add"><?php echo chln_text( $attributes['inquiryLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
							<p class="drug-inquiry-status" data-wp-bind--hidden="!state.isInList"><?php echo chln_text( $attributes['inquiryAddedLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a class="arrow-link" href="<?php echo esc_url( $chln_inquiry . '#inquiry' ); ?>"><?php echo chln_text( $attributes['inquiryGoLabel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></p>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<?php if ( $chln_related ) : ?>
		<section class="drug-related" aria-labelledby="drug-related-title">
			<div class="drug-related-inner">
				<h2 class="drug-related-title" id="drug-related-title"><?php echo chln_text( $attributes['relatedHeading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				<ul class="drug-related-grid">
					<?php foreach ( $chln_related as $chln_related_id ) : ?>
						<li><?php echo chln_drug_card( $chln_related_id, $chln_ing ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>
</div>
