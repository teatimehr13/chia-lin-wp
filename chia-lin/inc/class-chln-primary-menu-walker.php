<?php
/**
 * 主選單 walker（用法見 inc/navigation.php）.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 主選單。item_classes 可用的位置：
 * item、link（第一層）、trigger（有子項目的第一層按鈕）、submenu（下拉外框）、submenu_list、
 * subitem、sublink、description（子項目的「描述」）、all（「查看全部」連結）.
 * all_label：「查看全部」文字，連到父項目網址；空字串時不輸出.
 * 下拉按鈕帶一個箭頭圖示（nav-trigger-icon），手機選單展開子項目時使用.
 */
class Chln_Primary_Menu_Walker extends Walker_Nav_Menu {

	/**
	 * 目前展開中的父項目.
	 *
	 * @var WP_Post[]
	 */
	private $parents = array();

	/**
	 * 子層開始.
	 *
	 * @param string   $output 輸出.
	 * @param int      $depth  深度.
	 * @param stdClass $args   參數.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul' . chln_menu_class( $args, 'submenu_list' ) . '>';
	}

	/**
	 * 子層結束：「查看全部」連結（父項目網址）並關閉下拉外框.
	 *
	 * @param string   $output 輸出.
	 * @param int      $depth  深度.
	 * @param stdClass $args   參數.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
		$parent  = array_pop( $this->parents );
		$label   = isset( $args->all_label ) ? (string) $args->all_label : '';
		$link    = $parent ? chln_menu_link_attributes( $parent ) : '';
		if ( $label && $link ) {
			$output .= '<a' . chln_menu_class( $args, 'all' ) . $link . '>' . esc_html( $label ) . '</a>';
		}
		$output .= '</div>';
	}

	/**
	 * 項目開始.
	 *
	 * @param string   $output            輸出.
	 * @param WP_Post  $data_object       選單項目.
	 * @param int      $depth             深度.
	 * @param stdClass $args              參數.
	 * @param int      $current_object_id 目前物件 ID.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item  = $data_object;
		$title = chln_menu_item_title( $item, $args, $depth );
		$link  = chln_menu_link_attributes( $item );
		$tag   = $link ? 'a' : 'span';

		if ( $depth > 0 ) {
			$description = trim( (string) ( $item->description ?? '' ) );
			$output     .= '<li' . chln_menu_class( $args, 'subitem' ) . '><' . $tag . chln_menu_class( $args, 'sublink' ) . $link . '>' . $title;
			if ( '' !== $description ) {
				$output .= ' <span' . chln_menu_class( $args, 'description' ) . '>' . esc_html( $description ) . '</span>';
			}
			$output .= '</' . $tag . '>';
			return;
		}

		if ( ! in_array( 'menu-item-has-children', (array) ( $item->classes ?? array() ), true ) ) {
			$output .= '<li' . chln_menu_class( $args, 'item' ) . '><' . $tag . chln_menu_class( $args, 'link' ) . $link . '>' . $title . '</' . $tag . '>';
			return;
		}

		$this->parents[] = $item;
		$submenu_id      = 'nav-submenu-' . $item->ID;
		$output         .= '<li' . chln_menu_class( $args, 'item' ) . ' data-nav-item>';
		$output         .= '<button' . chln_menu_class( $args, 'trigger' ) . ' type="button" data-nav-trigger aria-expanded="false" aria-controls="' . esc_attr( $submenu_id ) . '" data-state="closed">' . $title . chln_icon( 'arrow-down', 'nav-trigger-icon' ) . '</button>';
		$output         .= '<div' . chln_menu_class( $args, 'submenu' ) . ' id="' . esc_attr( $submenu_id ) . '" data-nav-submenu data-state="closed" inert>';
	}

	/**
	 * 項目結束.
	 *
	 * @param string   $output      輸出.
	 * @param WP_Post  $data_object 選單項目.
	 * @param int      $depth       深度.
	 * @param stdClass $args        參數.
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}
