<?php
/**
 * 多語言（Polylang）：中文為預設語言（網址不加前綴），英文在 /en/.
 *
 * - 文章、頁面、藥品、藥品分類各語言是各自的內容，由 Polylang 互相連結；圖片不分語言.
 * - 樣板組件（parts/*.html）的固定文字是區塊欄位，各語言一份：parts/header.html（中文）、parts/header-en.html（英文），
 *   由 chln_template_part() 依目前語言挑選.
 * - 區塊欄位中的站內網址（/contact/、/products/、/#about）照中文版填寫，chln_url() 會換成目前語言的對應頁面.
 * - 寫在程式裡的字串用 __()，英文翻譯在 languages/chia-lin-en_US.po（.mo）.
 * - 聯絡資訊（網站設定）的地址等文字在「語言 → 翻譯字串」翻譯（chln_contact()）.
 *
 * 沒有安裝 Polylang 時，以下函式都退回單一語言（中文）的行為.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 目前語言的代碼（zh、en）.
 *
 * @return string
 */
function chln_lang() {
	$lang = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : '';
	return $lang ? $lang : chln_default_lang();
}

/**
 * 預設語言的代碼.
 *
 * @return string
 */
function chln_default_lang() {
	$lang = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : '';
	return $lang ? $lang : 'zh';
}

/**
 * 指定語言的查詢參數（WP_Query、get_terms 的 lang，Polylang 會依此過濾）；空字串或不存在的語言不加，沿用目前語言.
 * 用在沒有「目前語言」的 REST 請求，例如編輯器預覽（/chln/v1/drugs?lang=en）.
 *
 * @param string $lang 語言代碼.
 * @return array{lang?: string}
 */
function chln_lang_args( $lang ) {
	$lang = sanitize_key( (string) $lang );
	if ( '' === $lang || ! function_exists( 'pll_languages_list' ) || ! in_array( $lang, pll_languages_list(), true ) ) {
		return array();
	}
	return array( 'lang' => $lang );
}

/**
 * 各選單位置在各語言指定的選單（Polylang「選單」設定），例如 primary → { zh: 59, en: 211 }；沒有 Polylang 時為空.
 *
 * @return array<string, array<string, int>>
 */
function chln_language_menus() {
	$options = get_option( 'polylang' );
	$menus   = $options['nav_menus'][ get_stylesheet() ] ?? array();
	return is_array( $menus ) ? array_map( static fn( $by_lang ) => array_map( 'intval', (array) $by_lang ), $menus ) : array();
}

/**
 * 編輯器中正在編輯的文章語言（Polylang）；網站編輯器、沒有 Polylang 時為空，由編輯器腳本依範本組件名稱判斷.
 *
 * @return string
 */
function chln_editor_post_lang() {
	$post = get_post();
	if ( ! $post || ! function_exists( 'pll_get_post_language' ) ) {
		return '';
	}
	return (string) pll_get_post_language( $post->ID );
}

/**
 * 網站設定中依語言翻譯的文字（地址、詢價成功訊息），給編輯器顯示：{ en: { chln_contact: { address: … }, site_inquiry: { success: … } } }.
 * 這些欄位存的是預設語言的原文，其他語言在編輯器中唯讀，翻譯到「語言 → 翻譯字串」修改.
 *
 * @return array<string, array<string, array<string, string>>>
 */
function chln_editor_translated_settings() {
	if ( ! function_exists( 'pll_translate_string' ) || ! function_exists( 'pll_languages_list' ) ) {
		return array();
	}
	$contact = wp_parse_args( (array) get_option( 'chln_contact', array() ), chln_contact_defaults() );
	// 詢價成功訊息是外掛「詢價表單」的設定（site_inquiry），外掛沒有啟用時略過.
	$success = '';
	if ( function_exists( 'site_inquiry_raw_settings' ) ) {
		$success = (string) site_inquiry_raw_settings()['success'];
	}
	$out = array();
	foreach ( pll_languages_list() as $lang ) {
		if ( chln_default_lang() === $lang ) {
			continue;
		}
		foreach ( chln_translatable_contact_keys() as $key ) {
			$out[ $lang ]['chln_contact'][ $key ] = pll_translate_string( (string) $contact[ $key ], $lang );
		}
		if ( '' !== $success ) {
			$out[ $lang ]['site_inquiry']['success'] = pll_translate_string( $success, $lang );
		}
	}
	return $out;
}

/**
 * 目前語言的首頁網址（中文 /、英文 /en/）加上路徑.
 *
 * @param string $path 以 / 開頭的路徑，可含 #錨點.
 * @return string
 */
function chln_home_url( $path = '/' ) {
	$home = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	return trailingslashit( $home ) . ltrim( $path, '/' );
}

/**
 * 站內路徑換成目前語言的網址：頁面換成該語言的翻譯頁面，/products/ 換成該語言的產品列表，其餘接在該語言的首頁後.
 *
 * @param string $path 以 / 開頭的路徑（中文版的網址），可含 ?查詢 與 #錨點.
 * @return string
 */
function chln_localize_path( $path ) {
	if ( chln_lang() === chln_default_lang() ) {
		return home_url( $path );
	}
	$hash   = '';
	$hash_i = strpos( $path, '#' );
	if ( false !== $hash_i ) {
		$hash = substr( $path, $hash_i );
		$path = substr( $path, 0, $hash_i );
	}
	$slug = trim( (string) wp_parse_url( $path, PHP_URL_PATH ), '/' );
	if ( '' === $slug ) {
		return chln_home_url( '/' ) . $hash;
	}
	// 產品列表（藥品的彙整頁）.
	$drug = get_post_type_object( 'drug' );
	if ( $drug && $drug->has_archive ) {
		$archive = true === $drug->has_archive ? ( $drug->rewrite['slug'] ?? 'drug' ) : (string) $drug->has_archive;
		if ( trim( $archive, '/' ) === $slug ) {
			return (string) get_post_type_archive_link( 'drug' ) . $hash;
		}
	}
	$page = get_page_by_path( $slug );
	if ( $page && function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $page->ID );
		if ( $translated ) {
			return (string) get_permalink( $translated ) . $hash;
		}
	}
	return chln_home_url( $path ) . $hash;
}

/**
 * 依目前語言輸出樣板組件：有 {slug}-{語言} 的樣板組件（主題檔案或後台修改過的）就用它，否則用原本的.
 *
 * @param string $slug 樣板組件代稱（header、footer、drug-archive…）.
 */
function chln_template_part( $slug ) {
	$lang = chln_lang();
	if ( chln_default_lang() !== $lang ) {
		$localized = $slug . '-' . $lang;
		if ( file_exists( get_theme_file_path( 'parts/' . $localized . '.html' ) ) || get_block_template( get_stylesheet() . '//' . $localized, 'wp_template_part' ) ) {
			$slug = $localized;
		}
	}
	block_template_part( $slug );
}

/**
 * 語言切換上顯示的文字：中文「中文」、英文「EN」，其他語言用代碼大寫.
 *
 * @param string $slug 語言代碼.
 * @return string
 */
function chln_language_label( $slug ) {
	$labels = array(
		'zh' => '中文',
		'en' => 'EN',
	);
	return $labels[ $slug ] ?? strtoupper( $slug );
}

/**
 * 編輯器的語言切換預覽（src/blocks/site-header/edit.js）：各語言的代碼與顯示文字；少於兩種語言時為空.
 *
 * @return array<int, array{slug: string, label: string}>
 */
function chln_editor_languages() {
	$slugs = function_exists( 'pll_languages_list' ) ? pll_languages_list() : array();
	if ( count( $slugs ) < 2 ) {
		return array();
	}
	return array_map(
		static fn( $slug ) => array(
			'slug'  => $slug,
			'label' => chln_language_label( $slug ),
		),
		$slugs
	);
}

/**
 * 語言切換（頁首）：各語言連到目前頁面的翻譯，沒有翻譯時連到該語言的首頁.
 *
 * @return string
 */
function chln_language_switcher() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}
	$languages = pll_the_languages(
		array(
			'raw'                    => 1,
			'hide_if_empty'          => 0,
			'hide_if_no_translation' => 0,
		)
	);
	if ( ! is_array( $languages ) || count( $languages ) < 2 ) {
		return '';
	}
	$links = array();
	foreach ( $languages as $language ) {
		$label   = chln_language_label( $language['slug'] );
		$current = ! empty( $language['current_lang'] );
		$links[] = '<a class="lang-switch-link' . ( $current ? ' is-current' : '' ) . '" href="' . esc_url( $language['url'] ) . '" hreflang="' . esc_attr( $language['locale'] ) . '" lang="' . esc_attr( $language['locale'] ) . '"' . ( $current ? ' aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}
	return '<nav class="lang-switch" aria-label="' . esc_attr__( '語言', 'chia-lin' ) . '">' . implode( '', $links ) . '</nav>';
}

/**
 * 產品列表的頁面標題（瀏覽器分頁）：藥品的類型名稱在 ACF（外掛「型錄資料」）設定為中文，改用可翻譯的字串.
 */
add_filter(
	'post_type_archive_title',
	static function ( $title, $post_type ) {
		return 'drug' === $post_type ? __( '藥品', 'chia-lin' ) : $title;
	},
	10,
	2
);

/**
 * 藥品與藥品分類的類型名稱（ACF 設定為中文，出現在訂閱來源標題等處）：其他語言改用翻譯.
 */
add_action(
	'wp',
	static function () {
		if ( chln_lang() === chln_default_lang() ) {
			return;
		}
		$drug = get_post_type_object( 'drug' );
		if ( $drug ) {
			$drug->labels->name          = __( '藥品', 'chia-lin' );
			$drug->labels->singular_name = __( '藥品', 'chia-lin' );
			$drug->label                 = $drug->labels->name;
		}
		$category = get_taxonomy( 'drug_category' );
		if ( $category ) {
			$category->labels->name          = __( '藥品分類', 'chia-lin' );
			$category->labels->singular_name = __( '藥品分類', 'chia-lin' );
			$category->label                 = $category->labels->name;
		}
	}
);

/**
 * 聯絡資訊中要依語言翻譯的欄位（電話、Email 不分語言）.
 *
 * @return string[]
 */
function chln_translatable_contact_keys() {
	return array( 'address' );
}

/**
 * 網站設定的文字（聯絡資訊的地址）給「語言 → 翻譯字串」翻譯；chln_contact() 依目前語言取翻譯.
 * 詢價成功訊息由外掛「詢價表單」登記與翻譯.
 */
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		$contact = wp_parse_args( (array) get_option( 'chln_contact', array() ), chln_contact_defaults() );
		foreach ( chln_translatable_contact_keys() as $key ) {
			$value = (string) ( $contact[ $key ] ?? '' );
			if ( '' !== $value ) {
				pll_register_string( 'chln_contact_' . $key, $value, 'chia-lin', false );
			}
		}
	},
	20
);

/**
 * REST 文章列表依 ?lang= 過濾：Polylang 免費版的編輯器已自動在請求加上 lang（目前編輯的語言），
 * 但伺服器端只有付費版才處理。補上後，編輯器裡最新消息、產品等預覽只列同語言的內容.
 * 主題的預覽另外帶 chln_lang 並優先採用：網站編輯器沒有文章語言，Polylang 會再附加 lang=預設語言，蓋掉主題帶的 lang.
 */
add_action(
	'rest_api_init',
	static function () {
		if ( ! function_exists( 'pll_is_translated_post_type' ) ) {
			return;
		}
		foreach ( get_post_types( array( 'show_in_rest' => true ) ) as $post_type ) {
			if ( ! pll_is_translated_post_type( $post_type ) ) {
				continue;
			}
			add_filter(
				'rest_' . $post_type . '_query',
				static function ( $args, $request ) {
					return chln_lang_args( (string) ( $request['chln_lang'] ?? $request['lang'] ) ) + $args;
				},
				10,
				2
			);
		}
	}
);
