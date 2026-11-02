<?php
/**
 * 配色：事先準備幾套品牌色，後台「外觀 → 配色」選平常用哪一套，或排定期間（例如節日）自動換過去、到期換回來.
 *
 * 只換品牌色（theme.json 色票的 primary、primary-dark、accent、navy、hero-badge），中性色（文字、底色、框線）不動.
 * 做法是蓋過 CSS 變數 --wp--preset--color--*，前台與編輯器一起換；CSS 寫死的顏色、圖片裡的顏色不會變.
 * 換配色時清整站頁面快取（Proxy Cache Purge）；排程的起訖日由 WP-Cron 在當天 0 點清快取.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

const CHLN_COLOR_SCHEME_OPTION = 'chln_color_scheme';
const CHLN_COLOR_SCHEME_ROWS   = 4; // 後台排程的列數.

/**
 * 可選的配色。'default' 是 theme.json 的顏色（不輸出任何覆寫）；其他配色只列要換的顏色.
 * 新增配色：加一項，顏色要和白字（按鈕）、白底（小字）都有 4.5:1 以上的對比.
 *
 * @return array<string,array{label:string,colors:array<string,string>}>
 */
function chln_color_schemes() {
	return apply_filters(
		'chln_color_schemes',
		array(
			'default'   => array(
				'label'  => __( '預設（藍）', 'chia-lin' ),
				'colors' => array(),
			),
			'new-year'  => array(
				'label'  => __( '新年（紅、金）', 'chia-lin' ),
				'colors' => array(
					'primary'      => '#b3202a',
					'primary-dark' => '#8c1820',
					'accent'       => '#9a6b14',
					'navy'         => '#3a0b0e',
					'hero-badge'   => '#9a6b14',
				),
			),
			'christmas' => array(
				'label'  => __( '聖誕（綠、紅）', 'chia-lin' ),
				'colors' => array(
					'primary'      => '#1d6b44',
					'primary-dark' => '#145233',
					'accent'       => '#a5232c',
					'navy'         => '#0e2a1c',
					'hero-badge'   => '#a5232c',
				),
			),
			'teal'      => array(
				'label'  => __( '綠色系', 'chia-lin' ),
				'colors' => array(
					'primary'      => '#0f7068',
					'primary-dark' => '#0a5650',
					'accent'       => '#0f7068',
					'navy'         => '#05272a',
					'hero-badge'   => '#0c3d3a',
				),
			),
		)
	);
}

/**
 * 儲存的設定，補齊預設值.
 *
 * @return array{default:string,schedule:array<int,array{scheme:string,start:string,end:string}>}
 */
function chln_color_scheme_settings() {
	$saved = get_option( CHLN_COLOR_SCHEME_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();
	return array(
		'default'  => isset( $saved['default'] ) ? (string) $saved['default'] : 'default',
		'schedule' => isset( $saved['schedule'] ) && is_array( $saved['schedule'] ) ? $saved['schedule'] : array(),
	);
}

/**
 * 今天（網站時區）該用的配色：排程中第一個涵蓋今天的優先，否則用平常的配色.
 *
 * @return string 配色代碼.
 */
function chln_active_color_scheme() {
	$settings = chln_color_scheme_settings();
	$schemes  = chln_color_schemes();
	$today    = wp_date( 'Y-m-d' );
	foreach ( $settings['schedule'] as $row ) {
		if ( isset( $schemes[ $row['scheme'] ] ) && $row['start'] <= $today && $today <= $row['end'] ) {
			return $row['scheme'];
		}
	}
	return isset( $schemes[ $settings['default'] ] ) ? $settings['default'] : 'default';
}

// 前台與編輯器（enqueue_block_assets 兩邊都會執行）：蓋過 theme.json 的色票變數。:root:root 提高權重，不受載入順序影響.
add_action(
	'enqueue_block_assets',
	static function () {
		$schemes = chln_color_schemes();
		$colors  = $schemes[ chln_active_color_scheme() ]['colors'];
		if ( ! $colors ) {
			return;
		}
		$css = '';
		foreach ( $colors as $slug => $color ) {
			$css .= '--wp--preset--color--' . sanitize_key( $slug ) . ':' . sanitize_hex_color( $color ) . ';';
		}
		wp_add_inline_style( 'chln-base', ':root:root{' . $css . '}' );
	},
	20
);

// 後台「外觀 → 配色」.
add_action(
	'admin_init',
	static function () {
		register_setting(
			'chln_color_scheme',
			CHLN_COLOR_SCHEME_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'chln_sanitize_color_scheme_settings',
				'default'           => array(),
			)
		);
	}
);

/**
 * 清理後台送出的設定：配色代碼要存在；排程要有配色與起訖日，起日晚於迄日時對調.
 *
 * @param mixed $input 表單送出的值.
 * @return array
 */
function chln_sanitize_color_scheme_settings( $input ) {
	$schemes  = chln_color_schemes();
	$input    = is_array( $input ) ? $input : array();
	$default  = isset( $input['default'] ) ? sanitize_key( $input['default'] ) : 'default';
	$schedule = array();
	$rows     = isset( $input['schedule'] ) && is_array( $input['schedule'] ) ? $input['schedule'] : array();
	foreach ( $rows as $row ) {
		$scheme = isset( $row['scheme'] ) ? sanitize_key( $row['scheme'] ) : '';
		$start  = isset( $row['start'] ) ? (string) $row['start'] : '';
		$end    = isset( $row['end'] ) ? (string) $row['end'] : '';
		if ( ! isset( $schemes[ $scheme ] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ) {
			continue;
		}
		if ( $start > $end ) {
			list( $start, $end ) = array( $end, $start );
		}
		$schedule[] = compact( 'scheme', 'start', 'end' );
	}
	return array(
		'default'  => isset( $schemes[ $default ] ) ? $default : 'default',
		'schedule' => $schedule,
	);
}

add_action(
	'admin_menu',
	static function () {
		add_theme_page( __( '配色', 'chia-lin' ), __( '配色', 'chia-lin' ), 'edit_theme_options', 'chln-color-scheme', 'chln_color_scheme_page' );
	}
);

// 設定頁只有 edit_theme_options 能存（預設 options.php 要 manage_options）.
add_filter(
	'option_page_capability_chln_color_scheme',
	static function () {
		return 'edit_theme_options';
	}
);

/**
 * 後台設定頁.
 */
function chln_color_scheme_page() {
	$settings = chln_color_scheme_settings();
	$schemes  = chln_color_schemes();
	$active   = chln_active_color_scheme();
	$options  = static function ( $selected, $blank ) use ( $schemes ) {
		$html = $blank ? '<option value="">' . esc_html__( '（不使用）', 'chia-lin' ) . '</option>' : '';
		foreach ( $schemes as $key => $scheme ) {
			$html .= '<option value="' . esc_attr( $key ) . '"' . selected( $selected, $key, false ) . '>' . esc_html( $scheme['label'] ) . '</option>';
		}
		return $html;
	};
	$name     = CHLN_COLOR_SCHEME_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( '配色', 'chia-lin' ); ?></h1>
		<?php settings_errors(); // 「外觀」底下的頁面不會自動顯示「設定已儲存」. ?>
		<p>
			<?php
			/* translators: %s: 配色名稱. */
			printf( esc_html__( '目前網站使用：%s', 'chia-lin' ), '<strong>' . esc_html( $schemes[ $active ]['label'] ) . '</strong>' );
			?>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'chln_color_scheme' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="chln-color-default"><?php esc_html_e( '平常的配色', 'chia-lin' ); ?></label></th>
					<td>
						<select id="chln-color-default" name="<?php echo esc_attr( $name ); ?>[default]"><?php echo $options( $settings['default'], false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已逐項跳脫. ?></select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( '排程', 'chia-lin' ); ?></th>
					<td>
						<p class="description"><?php esc_html_e( '期間內（含起訖兩天）改用指定的配色，結束後自動換回平常的配色。期間重疊時用上面那一列。日期依網站時區（設定 → 一般）。', 'chia-lin' ); ?></p>
						<table>
							<?php for ( $i = 0; $i < CHLN_COLOR_SCHEME_ROWS; $i++ ) : ?>
								<?php $row = isset( $settings['schedule'][ $i ] ) ? $settings['schedule'][ $i ] : array(); ?>
								<tr>
									<td>
										<select name="<?php echo esc_attr( $name . '[schedule][' . $i . '][scheme]' ); ?>" aria-label="<?php esc_attr_e( '配色', 'chia-lin' ); ?>"><?php echo $options( isset( $row['scheme'] ) ? $row['scheme'] : '', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已逐項跳脫. ?></select>
									</td>
									<td>
										<input type="date" name="<?php echo esc_attr( $name . '[schedule][' . $i . '][start]' ); ?>" value="<?php echo esc_attr( isset( $row['start'] ) ? $row['start'] : '' ); ?>" aria-label="<?php esc_attr_e( '開始日期', 'chia-lin' ); ?>">
										～
										<input type="date" name="<?php echo esc_attr( $name . '[schedule][' . $i . '][end]' ); ?>" value="<?php echo esc_attr( isset( $row['end'] ) ? $row['end'] : '' ); ?>" aria-label="<?php esc_attr_e( '結束日期', 'chia-lin' ); ?>">
									</td>
								</tr>
							<?php endfor; ?>
						</table>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

// Proxy Cache Purge 把 chln_color_scheme_changed 當成「整站清除」的時機（只由 chln_color_scheme_purge() 觸發）.
foreach ( array( 'varnish_http_purge_events', 'varnish_http_purge_events_full' ) as $chln_filter ) {
	add_filter(
		$chln_filter,
		static function ( $events ) {
			$events[] = 'chln_color_scheme_changed';
			return $events;
		}
	);
}

/**
 * 清整站頁面快取：觸發 Proxy Cache Purge 的整站清除.
 * 一定要帶一個參數：Proxy Cache Purge 的清除函式要求一個參數，WP-Cron 執行沒有參數的事件時會直接 Fatal error.
 */
function chln_color_scheme_purge() {
	do_action( 'chln_color_scheme_changed', 'all' );
}
add_action( 'chln_color_scheme_switch', 'chln_color_scheme_purge' );

/**
 * 設定改變後：馬上清快取，並在每個排程的起日、迄日隔天 0 點（網站時區）各排一次 chln_color_scheme_switch（換配色並清快取）.
 */
function chln_color_scheme_saved() {
	wp_unschedule_hook( 'chln_color_scheme_switch' );
	$now = time();
	foreach ( chln_color_scheme_settings()['schedule'] as $row ) {
		$start = new DateTimeImmutable( $row['start'], wp_timezone() );
		$after = ( new DateTimeImmutable( $row['end'], wp_timezone() ) )->modify( '+1 day' );
		foreach ( array( $start, $after ) as $day ) {
			$time = $day->getTimestamp();
			if ( $time > $now ) {
				wp_schedule_single_event( $time, 'chln_color_scheme_switch', array( $day->format( 'Y-m-d' ) ) );
			}
		}
	}
	chln_color_scheme_purge();
}
add_action( 'add_option_' . CHLN_COLOR_SCHEME_OPTION, 'chln_color_scheme_saved' );
add_action( 'update_option_' . CHLN_COLOR_SCHEME_OPTION, 'chln_color_scheme_saved' );
