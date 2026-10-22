<?php
/**
 * 藥品（CPT drug、分類 drug_category）：列表頁、查詢、卡片、麵包屑、相關產品與編輯器預覽資料.
 *
 * 文章類型與分類由 Custom Post Type UI 外掛註冊；這裡只處理前台呈現：
 * 開啟 /products/ 全部產品列表、網站搜尋只搜藥品、每頁 24 篇（4 欄 × 6 列）、排序、相關產品.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

const CHLN_DRUG_PER_PAGE = 24;

/**
 * 主成分的 ACF 欄位與其他產品資訊欄位（依前台顯示順序）.
 *
 * @return array<string,string> meta key => 預設標籤.
 */
function chln_drug_fields() {
	return array(
		'ingredient'    => __( '主成分', 'chia-lin' ),
		'specification' => __( '規格', 'chia-lin' ),
		'nhi_code'      => __( '健保碼', 'chia-lin' ),
		'indication'    => __( '適應症', 'chia-lin' ),
		'notes'         => __( '其他', 'chia-lin' ),
		'dosage'        => __( '詳細介紹', 'chia-lin' ),
	);
}

add_filter(
	'register_post_type_args',
	static function ( $args, $post_type ) {
		if ( 'drug' === $post_type ) {
			// 全部產品列表 /products/；分類網址 /products/<分類>/ 由 CPT UI 設定.
			$args['has_archive'] = 'products';
		}
		return $args;
	},
	10,
	2
);

/**
 * 是否為藥品列表類頁面（全部產品、藥品分類、網站搜尋）.
 *
 * @param WP_Query|null $query 查詢，預設為主查詢.
 * @return bool
 */
function chln_is_drug_listing( $query = null ) {
	$query = $query ? $query : $GLOBALS['wp_query'];
	return $query->is_post_type_archive( 'drug' ) || $query->is_tax( 'drug_category' ) || $query->is_search();
}

/**
 * 排序選項：網址參數 sort 的值 => 顯示文字預設值與查詢方式.
 *
 * @return array<string,array{order:string}>
 */
function chln_drug_sort_options() {
	return array(
		'newest' => array( 'order' => 'DESC' ),
		'oldest' => array( 'order' => 'ASC' ),
	);
}

/**
 * 目前的排序（網址參數 sort），不在選項內時回傳空字串.
 *
 * @return string
 */
function chln_drug_current_sort() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 只讀取排序參數，不寫入資料.
	$sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : '';
	return array_key_exists( $sort, chln_drug_sort_options() ) ? $sort : '';
}

add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! chln_is_drug_listing( $query ) ) {
			return;
		}
		if ( $query->is_search() ) {
			$query->set( 'post_type', 'drug' );
		}
		$query->set( 'posts_per_page', CHLN_DRUG_PER_PAGE );

		$sort = chln_drug_current_sort();
		if ( $sort ) {
			// 上架時間依 ACF「產品ID」（product_id）排序，與原網站相同.
			$query->set( 'meta_key', 'product_id' );
			$query->set( 'orderby', 'meta_value_num' );
			$query->set( 'order', chln_drug_sort_options()[ $sort ]['order'] );
		} elseif ( ! $query->is_search() ) {
			$query->set( 'orderby', 'ID' );
			$query->set( 'order', 'DESC' );
		}
	}
);

/**
 * 藥品最深一層的分類（有子分類時取子分類）.
 *
 * @param int $post_id 藥品 ID.
 * @return WP_Term|null
 */
function chln_drug_primary_term( $post_id ) {
	$terms = get_the_terms( $post_id, 'drug_category' );
	if ( ! is_array( $terms ) || ! $terms ) {
		return null;
	}
	foreach ( $terms as $term ) {
		if ( $term->parent ) {
			return $term;
		}
	}
	return $terms[0];
}

/**
 * 目前頁面對應的分類（分類頁：該分類；藥品內頁：最深一層分類），用於側欄與分類列標示.
 *
 * @return WP_Term|null
 */
function chln_drug_current_term() {
	if ( is_tax( 'drug_category' ) ) {
		$term = get_queried_object();
		return $term instanceof WP_Term ? $term : null;
	}
	if ( is_singular( 'drug' ) ) {
		return chln_drug_primary_term( get_queried_object_id() );
	}
	return null;
}

/**
 * 分類網址（取不到時回傳空字串）.
 *
 * @param WP_Term $term 分類.
 * @return string
 */
function chln_term_url( $term ) {
	$url = get_term_link( $term );
	return is_wp_error( $url ) ? '' : $url;
}

/**
 * 第一層藥品分類（依名稱排序），含各自的子分類.
 *
 * @param string $lang 語言代碼（編輯器預覽用）；空字串為目前語言.
 * @return array<int,array{term:WP_Term,children:WP_Term[]}>
 */
function chln_drug_category_tree( $lang = '' ) {
	$parents = get_terms(
		chln_lang_args( $lang ) + array(
			'taxonomy'   => 'drug_category',
			'parent'     => 0,
			'orderby'    => 'name',
			'hide_empty' => false,
		)
	);
	if ( ! is_array( $parents ) ) {
		return array();
	}
	$tree = array();
	foreach ( $parents as $parent ) {
		$children = get_terms(
			chln_lang_args( $lang ) + array(
				'taxonomy'   => 'drug_category',
				'parent'     => $parent->term_id,
				'orderby'    => 'name',
				'hide_empty' => false,
			)
		);
		$tree[]   = array(
			'term'     => $parent,
			'children' => is_array( $children ) ? $children : array(),
		);
	}
	return $tree;
}

/**
 * 藥品卡片（首頁最新品項、列表、相關產品共用）.
 *
 * 整張卡由名稱連結延伸覆蓋（點卡片任何位置都進產品頁）；加入詢價按鈕疊在連結上方.
 *
 * @param int    $post_id          藥品 ID.
 * @param string $ingredient_label 主成分前綴文字.
 * @param bool   $lazy             圖片是否延遲載入（首頁輪播只有幾張，且卡片會從畫面外滑入，不延遲）.
 * @param string $inquiry_label    卡片底部「加入詢價」按鈕文字（Interactivity API store「chln/inquiry」，
 *                                 呼叫端須先 chln_use_inquiry_list()）；空字串時不輸出按鈕.
 * @return string
 */
function chln_drug_card( $post_id, $ingredient_label, $lazy = true, $inquiry_label = '' ) {
	$link       = get_permalink( $post_id );
	$title      = get_the_title( $post_id );
	$ingredient = trim( (string) get_post_meta( $post_id, 'ingredient', true ) );
	$image      = get_the_post_thumbnail(
		$post_id,
		'large',
		array(
			'alt'      => '',
			'loading'  => $lazy ? 'lazy' : 'eager',
			'decoding' => 'async',
		)
	);

	$html  = '<article class="drug-card" data-title="' . esc_attr( $title ) . '">';
	$html .= '<a class="drug-card-media" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>';
	$html .= '<div class="drug-card-body">';
	$html .= '<h3 class="drug-card-title"><a class="drug-card-title-link" href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a></h3>';
	// 英文前綴（Ingredients:）與內容之間空一格；中文前綴（【主成分】）直接接上.
	$separator = preg_match( '/[A-Za-z:]$/', $ingredient_label ) ? ' ' : '';
	$html     .= '<p class="drug-card-ingredient">' . esc_html( $ingredient_label . $separator . $ingredient ) . '</p>';
	if ( '' !== $inquiry_label ) {
		$context = array(
			'item' => array(
				'id'    => (int) $post_id,
				'title' => $title,
				'url'   => $link,
				'image' => (string) get_the_post_thumbnail_url( $post_id, 'thumbnail' ),
			),
		);
		/* translators: %s: 藥品名稱 */
		$aria  = sprintf( __( '將 %s 加入詢價清單', 'chia-lin' ), $title );
		$html .= '<button class="drug-card-add" type="button" data-wp-interactive="chln/inquiry" ' . wp_interactivity_data_wp_context( $context ) . ' data-wp-init="callbacks.init" data-wp-on--click="actions.add" aria-label="' . esc_attr( $aria ) . '">' . esc_html( $inquiry_label ) . '</button>';
	}
	$html .= '</div></article>';
	return $html;
}

/**
 * 相關產品：同一子分類，不足時補上層分類，依上架時間（新→舊）.
 *
 * @param int $post_id 藥品 ID.
 * @param int $count   篇數.
 * @return int[]
 */
function chln_drug_related_ids( $post_id, $count = 4 ) {
	$term = chln_drug_primary_term( $post_id );
	if ( ! $term ) {
		return array();
	}
	$ids = array();
	foreach ( array_filter( array( $term->term_id, $term->parent ) ) as $term_id ) {
		if ( count( $ids ) >= $count ) {
			break;
		}
		$found = get_posts(
			array(
				'post_type'      => 'drug',
				'posts_per_page' => $count - count( $ids ),
				'post__not_in'   => array_merge( array( $post_id ), $ids ),
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'ID',
				'order'          => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- 依分類查相關產品.
				'tax_query'      => array(
					array(
						'taxonomy' => 'drug_category',
						'terms'    => $term_id,
					),
				),
			)
		);
		$ids = array_merge( $ids, array_map( 'intval', $found ) );
	}
	return $ids;
}

/**
 * 藥品相簿（custom-gallery-metabox 外掛的 extra_images，只取媒體庫附件）.
 *
 * @param int $post_id 藥品 ID.
 * @return int[]
 */
function chln_drug_gallery_ids( $post_id ) {
	$value = get_post_meta( $post_id, 'extra_images', true );
	if ( ! is_array( $value ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'absint', $value ), 'wp_attachment_is_image' ) );
}

/**
 * 已發布的藥品數（只算目前語言：Polylang 會依語言篩選查詢；wp_count_posts() 會把各語言加總）.
 *
 * @param string $lang 語言代碼（編輯器預覽用）；空字串為目前語言.
 * @return int
 */
function chln_drug_count( $lang = '' ) {
	$query = new WP_Query(
		chln_lang_args( $lang ) + array(
			'post_type'              => 'drug',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	return (int) $query->found_posts;
}

/**
 * 麵包屑項目：首頁 →（全部產品／上層分類／分類）→ 目前頁面.
 *
 * @param string $home_label 首頁文字.
 * @param string $all_label  全部產品文字.
 * @param string $search_label 搜尋結果文字.
 * @return array<int,array{label:string,url:string}> 最後一項為目前頁面（url 空字串）.
 */
function chln_breadcrumb_items( $home_label, $all_label, $search_label ) {
	$items = array(
		array(
			'label' => $home_label,
			'url'   => chln_home_url(),
		),
	);
	if ( is_search() ) {
		$items[] = array(
			'label' => $search_label,
			'url'   => '',
		);
	} elseif ( is_post_type_archive( 'drug' ) ) {
		$items[] = array(
			'label' => $all_label,
			'url'   => '',
		);
	} elseif ( is_tax( 'drug_category' ) || is_singular( 'drug' ) ) {
		$term = chln_drug_current_term();
		if ( $term ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, 'drug_category', 'taxonomy' ) ) as $ancestor_id ) {
				$ancestor = get_term( $ancestor_id, 'drug_category' );
				if ( $ancestor instanceof WP_Term ) {
					$items[] = array(
						'label' => $ancestor->name,
						'url'   => chln_term_url( $ancestor ),
					);
				}
			}
			$items[] = array(
				'label' => $term->name,
				'url'   => is_singular( 'drug' ) ? chln_term_url( $term ) : '',
			);
		}
		if ( is_singular( 'drug' ) ) {
			$items[] = array(
				'label' => get_the_title( get_queried_object_id() ),
				'url'   => '',
			);
		}
	}
	return $items;
}

/**
 * 輸出麵包屑.
 *
 * @param array<int,array{label:string,url:string}> $items 項目.
 * @return string
 */
function chln_breadcrumbs( $items ) {
	$html  = '<nav class="breadcrumbs" aria-label="' . esc_attr__( '麵包屑', 'chia-lin' ) . '"><ol>';
	$last  = count( $items ) - 1;
	$index = 0;
	foreach ( $items as $item ) {
		$icon  = 0 === $index ? chln_icon( 'home', 'breadcrumbs-home' ) : '';
		$html .= '<li>';
		if ( $index === $last || '' === $item['url'] ) {
			$html .= '<span aria-current="page">' . $icon . esc_html( $item['label'] ) . '</span>';
		} else {
			$html .= '<a href="' . esc_url( $item['url'] ) . '">' . $icon . esc_html( $item['label'] ) . '</a>';
		}
		$html .= '</li>';
		++$index;
	}
	return $html . '</ol></nav>';
}

add_action(
	'rest_api_init',
	static function () {
		// 編輯器預覽用（首頁最新品項、藥品列表與內頁的樣板組件）：公開資料，與前台卡片內容相同.
		register_rest_route(
			'chln/v1',
			'/drugs',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'per_page' => array(
						'type'    => 'integer',
						'default' => CHLN_DRUG_PER_PAGE,
					),
					'detail'   => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'lang'     => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					$lang     = (string) $request['lang'];
					$ids      = get_posts(
						chln_lang_args( $lang ) + array(
							'post_type'      => 'drug',
							'posts_per_page' => max( 1, min( 24, (int) $request['per_page'] ) ),
							'fields'         => 'ids',
							'orderby'        => 'ID',
							'order'          => 'DESC',
						)
					);
					$response = rest_ensure_response( array_map( $request['detail'] ? 'chln_drug_preview' : 'chln_drug_preview_card', $ids ) );
					// 已發布的藥品總數：編輯器預覽分頁用.
					$response->header( 'X-Chln-Total', (string) chln_drug_count( $lang ) );
					return $response;
				},
			)
		);
		register_rest_route(
			'chln/v1',
			'/drug-categories',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'lang' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					$tree = array();
					foreach ( chln_drug_category_tree( (string) $request['lang'] ) as $node ) {
						$tree[] = array(
							'id'       => $node['term']->term_id,
							'name'     => $node['term']->name,
							'children' => array_map(
								static function ( $child ) {
									return array(
										'id'   => $child->term_id,
										'name' => $child->name,
									);
								},
								$node['children']
							),
						);
					}
					return rest_ensure_response( $tree );
				},
			)
		);
	}
);

/**
 * 分類名稱（取不到時回傳空字串）.
 *
 * @param int $term_id 分類 ID.
 * @return string
 */
function chln_term_name( $term_id ) {
	$term = get_term( $term_id, 'drug_category' );
	return $term instanceof WP_Term ? $term->name : '';
}

/**
 * 編輯器預覽用的藥品資料.
 *
 * @param int $post_id 藥品 ID.
 * @return array<string,mixed>
 */
function chln_drug_preview( $post_id ) {
	$image  = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $post_id ), 'large' );
	$fields = array();
	foreach ( array_keys( chln_drug_fields() ) as $key ) {
		$fields[ $key ] = trim( (string) get_post_meta( $post_id, $key, true ) );
	}
	$term = chln_drug_primary_term( $post_id );
	return array(
		'id'      => $post_id,
		'title'   => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
		'link'    => get_permalink( $post_id ),
		'image'   => $image ? array(
			'src'    => $image[0],
			'width'  => $image[1],
			'height' => $image[2],
		) : null,
		'fields'  => $fields,
		'term'    => $term ? array(
			'id'     => $term->term_id,
			'name'   => $term->name,
			'parent' => $term->parent ? chln_term_name( $term->parent ) : '',
		) : null,
		'gallery' => array_values(
			array_filter(
				array_map(
					static function ( $id ) {
						$src = wp_get_attachment_image_src( $id, 'medium_large' );
						return $src ? array(
							'src'    => $src[0],
							'width'  => $src[1],
							'height' => $src[2],
						) : null;
					},
					chln_drug_gallery_ids( $post_id )
				)
			)
		),
		'related' => array_map( 'chln_drug_preview_card', chln_drug_related_ids( $post_id ) ),
	);
}

/**
 * 編輯器預覽用的卡片資料（相關產品）.
 *
 * @param int $post_id 藥品 ID.
 * @return array<string,mixed>
 */
function chln_drug_preview_card( $post_id ) {
	$image = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $post_id ), 'large' );
	return array(
		'id'     => $post_id,
		'title'  => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
		'fields' => array( 'ingredient' => trim( (string) get_post_meta( $post_id, 'ingredient', true ) ) ),
		'image'  => $image ? array(
			'src'    => $image[0],
			'width'  => $image[1],
			'height' => $image[2],
		) : null,
	);
}
