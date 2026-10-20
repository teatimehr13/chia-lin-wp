<?php
/**
 * Footer 選單 walker（用法見 inc/navigation.php）.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Footer 選單：第一層為群組標題，第二層為連結。item_classes 可用的位置：
 * group、title、list、item、link.
 */
class Chln_Footer_Menu_Walker extends Walker_Nav_Menu {

	/**
	 * 子層開始.
	 *
	 * @param string   $output 輸出.
	 * @param int      $depth  深度.
	 * @param stdClass $args   參數.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul' . chln_menu_class( $args, 'list' ) . '>';
	}

	/**
	 * 子層結束.
	 *
	 * @param string   $output 輸出.
	 * @param int      $depth  深度.
	 * @param stdClass $args   參數.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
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
		$title = chln_menu_item_title( $data_object, $args, $depth );
		if ( 0 === $depth ) {
			$output .= '<div' . chln_menu_class( $args, 'group' ) . '><p' . chln_menu_class( $args, 'title' ) . '>' . $title . '</p>';
			return;
		}
		$link    = chln_menu_link_attributes( $data_object );
		$tag     = $link ? 'a' : 'span';
		$output .= '<li' . chln_menu_class( $args, 'item' ) . '><' . $tag . chln_menu_class( $args, 'link' ) . $link . '>' . $title . '</' . $tag . '>';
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
		$output .= 0 === $depth ? '</div>' : '</li>';
	}
}
