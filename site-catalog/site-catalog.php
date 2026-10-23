<?php
/**
 * Plugin Name: 型錄資料
 * Description: 網站的資料結構（產品等文章類型、分類、自訂欄位）與相簿欄位。結構由 ACF 管理並存成本外掛 acf-json/ 裡的檔案，跟著程式碼版本控制；換主題資料結構不變。需要 ACF（免費版即可）。
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * Requires Plugins: advanced-custom-fields
 * Text Domain: site-catalog
 * License: GPLv2 or later
 *
 * 每個案子：在 ACF 後台建立或修改文章類型、分類、欄位群組，存檔時自動寫進 acf-json/；
 * 相簿欄位（ACF 免費版沒有）寫在 config.php. 說明見 README.md.
 *
 * @package site-catalog
 */

defined( 'ABSPATH' ) || exit;

/**
 * 本外掛的 acf-json 資料夾.
 *
 * @return string
 */
function site_catalog_json_dir() {
	return __DIR__ . '/acf-json';
}

/**
 * 設定（config.php）：galleries（相簿欄位：post_type、meta_key、label）.
 *
 * @return array{galleries:array<int,array{post_type:string,meta_key:string,label:string}>}
 */
function site_catalog_config() {
	static $config = null;
	if ( null === $config ) {
		$file   = __DIR__ . '/config.php';
		$config = wp_parse_args(
			is_readable( $file ) ? (array) require $file : array(),
			array( 'galleries' => array() )
		);
	}
	return $config;
}

// ACF 的文章類型、分類、欄位群組：從本外掛讀取，後台修改後存回本外掛（取代 ACF 預設的主題 acf-json）.
add_filter(
	'acf/settings/save_json',
	static function () {
		return site_catalog_json_dir();
	}
);
add_filter(
	'acf/settings/load_json',
	static function ( $paths ) {
		$paths[] = site_catalog_json_dir();
		return $paths;
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( function_exists( 'acf_get_setting' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>「型錄資料」外掛需要 Advanced Custom Fields：沒有啟用時，產品等文章類型、分類與欄位都不會載入。</p></div>';
	}
);

require_once __DIR__ . '/includes/gallery.php';
