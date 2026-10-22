<?php
/**
 * 藥品內頁（樣板組件 parts/drug-single.html）：麵包屑、圖片（左側直排縮圖切換主圖，view.js；
 * assets/js/lightbox.js 放大）、右側摘要（分類、名稱、規格與健保碼、加入詢價）、
 * 下方產品資訊（主成分等較長的欄位）、相關產品。ACF 欄位沒填的不顯示.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

$chln_id     = get_queried_object_id();
$chln_labels = array(
	'ingredient'    => $attributes['ingredientField'],
	'specification' => $attributes['specificationField'],
	'nhi_code'      => $attributes['nhiCodeField'],
	'indication'    => $attributes['indicationField'],
	'notes'         => $attributes['notesField'],
	'dosage'        => $attributes['dosageField'],
);
// 右側摘要只放短欄位，其餘放在下方產品資訊.
$chln_summary_keys = array( 'specification', 'nhi_code' );
$chln_values       = array();
foreach ( $chln_labels as $chln_key => $chln_label ) {
	$chln_value = trim( (string) get_post_meta( $chln_id, $chln_key, true ) );
	if ( '' !== $chln_value ) {
		$chln_values[ $chln_key ] = $chln_value;
	}
}
$chln_summary = array_intersect_key( $chln_values, array_flip( $chln_summary_keys ) );
$chln_details = array_diff_key( $chln_values, $chln_summary );

$chln_related = chln_drug_related_ids( $chln_id );
$chln_ing     = wp_strip_all_tags( (string) $attributes['ingredientLabel'] );
$chln_title   = get_the_title( $chln_id );
$chln_term    = chln_drug_current_term();
// 加入詢價清單（Interactivity API store「chln/inquiry」，inc/interactivity.php）；已加入時顯示提示與前往詢價表單的連結.
$chln_inquiry = chln_url( $attributes['inquiryUrl'] );
if ( $chln_inquiry && chln_has_text( $attributes['inquiryLabel'] ) ) {
	chln_use_inquiry_list();
}
// 圖片：主圖＋相簿。主圖由 store「chln/drug-media」（view.js）依目前的縮圖切換 src、srcset 與放大連結.
$chln_images = array();
foreach ( array_merge( array( (int) get_post_thumbnail_id( $chln_id ) ), chln_drug_gallery_ids( $chln_id ) ) as $chln_image_id ) {
	$chln_full = $chln_image_id ? wp_get_attachment_image_src( $chln_image_id, 'full' ) : false;
	$chln_main = $chln_full ? wp_get_attachment_image_src( $chln_image_id, 'large' ) : false;
	if ( $chln_main ) {
		$chln_images[] = array(
			'id'     => $chln_image_id,
			'src'    => $chln_main[0],
			'srcset' => (string) wp_get_attachment_image_srcset( $chln_image_id, 'large' ),
			'full'   => $chln_full[0],
			'alt'    => (string) get_post_meta( $chln_image_id, '_wp_attachment_image_alt', true ),
		);
	}
}
if ( count( $chln_images ) > 1 ) {
	wp_interactivity_state(
		'chln/drug-media',
		array(
			'image'     => static function () {
				$context = wp_interactivity_get_context();
				return $context['images'][ $context['current'] ];
			},
			'isCurrent' => static function () {
				$context = wp_interactivity_get_context();
				return $context['current'] === $context['index'];
			},
		)
	);
}
/* translators: %s: 藥品名稱 */
$chln_zoom_label = sprintf( __( '放大檢視 %s 圖片', 'chia-lin' ), $chln_title );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'drug-single' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="drug-detail">
		<div class="drug-detail-inner">
			<?php echo chln_breadcrumbs( chln_breadcrumb_items( wp_strip_all_tags( (string) $attributes['homeLabel'] ), '', '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="drug-detail-grid">
				<?php if ( $chln_images ) : ?>
					<?php $chln_multi = count( $chln_images ) > 1; ?>
					<div
						class="drug-media<?php echo $chln_multi ? ' has-thumbs' : ''; ?>"
						<?php if ( $chln_multi ) : ?>
							data-wp-interactive="chln/drug-media"
							<?php
							echo wp_interactivity_data_wp_context( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								array(
									'current' => 0,
									'images'  => $chln_images,
								)
							);
							?>
						<?php endif; ?>
					>
						<a class="drug-media-link" href="<?php echo esc_url( $chln_images[0]['full'] ); ?>" data-lightbox aria-label="<?php echo esc_attr( $chln_zoom_label ); ?>"<?php echo $chln_multi ? ' data-wp-bind--href="state.image.full"' : ''; ?>>
							<?php
							echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								$chln_images[0]['id'],
								'large',
								false,
								array_merge(
									array(
										'alt'     => $chln_images[0]['alt'],
										'loading' => false,
									),
									$chln_multi
										? array(
											'data-wp-bind--src'    => 'state.image.src',
											'data-wp-bind--srcset' => 'state.image.srcset',
											'data-wp-bind--alt'    => 'state.image.alt',
										)
										: array()
								)
							);
							?>
						</a>
						<?php if ( $chln_multi ) : ?>
							<ul class="drug-thumbs">
								<?php foreach ( $chln_images as $chln_index => $chln_image ) : ?>
									<li>
										<?php /* translators: %d: 第幾張圖片 */ ?>
										<button class="drug-thumb" type="button" aria-label="<?php echo esc_attr( sprintf( __( '顯示第 %d 張圖片', 'chia-lin' ), $chln_index + 1 ) ); ?>" <?php echo wp_interactivity_data_wp_context( array( 'index' => $chln_index ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-wp-on--click="actions.show" data-wp-bind--aria-pressed="state.isCurrent" data-wp-class--is-current="state.isCurrent">
											<?php echo wp_get_attachment_image( $chln_image['id'], 'medium', false, array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<div class="drug-info">
					<?php if ( $chln_term ) : ?>
						<p class="drug-eyebrow"><?php echo esc_html( $chln_term->name ); ?></p>
					<?php endif; ?>
					<h1 class="drug-title"><?php echo esc_html( $chln_title ); ?></h1>
					<?php if ( $chln_summary ) : ?>
						<dl class="drug-fields drug-summary">
							<?php foreach ( $chln_summary as $chln_key => $chln_value ) : ?>
								<div class="drug-field">
									<dt class="drug-field-label"><?php echo chln_text( $chln_labels[ $chln_key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dt>
									<dd class="drug-field-value"><?php echo esc_html( $chln_value ); ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>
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
			<?php if ( $chln_details ) : ?>
				<section class="drug-details" aria-labelledby="drug-details-title">
					<h2 class="drug-details-title" id="drug-details-title"><?php echo chln_text( $attributes['detailsHeading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
					<dl class="drug-fields">
						<?php foreach ( $chln_details as $chln_key => $chln_value ) : ?>
							<div class="drug-field">
								<dt class="drug-field-label"><?php echo chln_text( $chln_labels[ $chln_key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dt>
								<dd class="drug-field-value"><?php echo esc_html( $chln_value ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</section>
			<?php endif; ?>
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
