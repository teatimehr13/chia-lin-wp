<?php
/**
 * 關於嘉林：區段標題組、內文、據點地圖（漸層台灣剪影＋總部到中、南部的連線）、主圖.
 *
 * 地圖由 scripts/taiwan-map/build.mjs 產生；連線、據點與標籤位置與該圖同一座標系（viewBox -1 -1 37.47 72），
 * 改據點時重跑腳本並同步 edit.js 與 home.css 的標籤位置.
 *
 * @package chia-lin
 *
 * @var array $attributes 區塊欄位.
 */

defined( 'ABSPATH' ) || exit;

// 圖片裁成正方形顯示，橫圖需要的寬度比顯示寬度大，所以指定較大的 sizes，避免瀏覽器選到太小的檔案而被放大（另見 inc/images.php 的 chln_about_image_sizes）.
$chln_main = chln_image(
	$attributes['imageMain'],
	array(
		'class'      => 'about-image',
		'attributes' => array( 'sizes' => '(max-width: 767px) 100vw, 600px' ),
	)
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'about' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="about" aria-labelledby="about-title">
	<div class="about-inner">
		<div class="about-grid" data-motion>
			<div class="about-text">
				<?php echo chln_section_intro( $attributes['eyebrow'], $attributes['heading'], 'about-title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( chln_has_text( $attributes['summary'] ) ) : ?>
					<p class="about-summary"><?php echo chln_text( $attributes['summary'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
			</div>
			<div class="about-visual">
				<div class="about-map" role="img" aria-label="<?php esc_attr_e( '嘉林藥品據點：三重總部、台中、高雄', 'chia-lin' ); ?>" data-motion>
					<img class="about-map-shape" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/taiwan-map.svg' ) ); ?>" alt="" width="375" height="720" loading="lazy" decoding="async">
					<svg class="about-map-routes" viewBox="-1 -1 37.47 72" aria-hidden="true" focusable="false">
						<defs>
							<linearGradient id="chln-route-1" gradientUnits="userSpaceOnUse" x1="27.04" y1="4.55" x2="11.47" y2="23.78">
								<stop class="about-map-stop-fade" offset="0" /><stop class="about-map-stop" offset="0.12" /><stop class="about-map-stop" offset="0.88" /><stop class="about-map-stop-fade" offset="1" />
							</linearGradient>
							<linearGradient id="chln-route-2" gradientUnits="userSpaceOnUse" x1="27.04" y1="4.55" x2="4.35" y2="55.47">
								<stop class="about-map-stop-fade" offset="0" /><stop class="about-map-stop" offset="0.08" /><stop class="about-map-stop" offset="0.92" /><stop class="about-map-stop-fade" offset="1" />
							</linearGradient>
						</defs>
						<path class="about-map-route" pathLength="1" stroke="url(#chln-route-1)" d="M27.04 4.55 Q12.5 8.7 11.47 23.78" />
						<path class="about-map-route" pathLength="1" stroke="url(#chln-route-2)" d="M27.04 4.55 Q26.7 34.9 4.35 55.47" />
						<circle class="about-map-pulse" cx="27.04" cy="4.55" r="0.55" />
						<circle class="about-map-pulse" cx="11.47" cy="23.78" r="0.4" />
						<circle class="about-map-pulse" cx="4.35" cy="55.47" r="0.4" />
						<circle class="about-map-pin" cx="27.04" cy="4.55" r="0.55" />
						<circle class="about-map-pin" cx="11.47" cy="23.78" r="0.4" />
						<circle class="about-map-pin" cx="4.35" cy="55.47" r="0.4" />
					</svg>
					<span class="about-map-label about-map-label-hq" aria-hidden="true"><?php esc_html_e( '三重總部', 'chia-lin' ); ?></span>
					<span class="about-map-label about-map-label-taichung" aria-hidden="true"><?php esc_html_e( '台中', 'chia-lin' ); ?></span>
					<span class="about-map-label about-map-label-kaohsiung" aria-hidden="true"><?php esc_html_e( '高雄', 'chia-lin' ); ?></span>
				</div>
				<?php echo $chln_main; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
	</div>
</section>
