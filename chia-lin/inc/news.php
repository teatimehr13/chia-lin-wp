<?php
/**
 * 最新消息：WordPress 原生文章（post），列表是「設定 → 閱讀」指定的文章頁（/news/）.
 * 列表（home.php → parts/news-archive.html）、單篇（single.php → parts/news-single.html）與首頁區塊共用的輸出.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * 最新消息列表頁（文章頁）的網址；沒有指定文章頁時為首頁.
 *
 * @return string
 */
function chln_news_url() {
	$page = (int) get_option( 'page_for_posts' );
	$page = $page && function_exists( 'pll_get_post' ) ? (int) pll_get_post( $page ) : $page;
	return $page ? (string) get_permalink( $page ) : chln_home_url();
}

/**
 * 各語言的消息列表頁標題（麵包屑用），給編輯器預覽：{ zh: '最新消息', en: 'News' }.
 *
 * @return array<string, string>
 */
function chln_editor_news_titles() {
	$page = (int) get_option( 'page_for_posts' );
	if ( ! $page ) {
		return array();
	}
	if ( ! function_exists( 'pll_get_post_translations' ) ) {
		return array( chln_default_lang() => get_the_title( $page ) );
	}
	return array_map( 'get_the_title', pll_get_post_translations( $page ) );
}

/**
 * 消息日期（2026.10.22）.
 *
 * @param int $post_id 文章 ID.
 * @return string
 */
function chln_news_date( $post_id ) {
	return '<time class="news-date has-en-font-family" datetime="' . esc_attr( (string) get_the_date( 'Y-m-d', $post_id ) ) . '">' . esc_html( (string) get_the_date( 'Y.m.d', $post_id ) ) . '</time>';
}

/**
 * 消息列表的一列：日期｜標題（列表頁另有摘要）｜箭頭，整列連到單篇.
 *
 * @param int  $post_id 文章 ID.
 * @param bool $excerpt 是否顯示摘要.
 * @return string
 */
function chln_news_item( $post_id, $excerpt ) {
	$html  = '<li class="news-item"><a class="news-link" href="' . esc_url( (string) get_permalink( $post_id ) ) . '">';
	$html .= chln_news_date( $post_id );
	$html .= '<span class="news-body"><span class="news-title">' . esc_html( get_the_title( $post_id ) ) . '</span>';
	if ( $excerpt ) {
		// 有填「摘要」用摘要，否則取內文開頭；不用 get_the_excerpt()，它結尾的「[&hellip;]」會被當成文字.
		$raw  = has_excerpt( $post_id ) ? (string) get_post_field( 'post_excerpt', $post_id ) : excerpt_remove_blocks( strip_shortcodes( (string) get_post_field( 'post_content', $post_id ) ) );
		$text = wp_trim_words( html_entity_decode( wp_strip_all_tags( $raw ), ENT_QUOTES, 'UTF-8' ), 60, '…' );
		if ( '' !== $text ) {
			$html .= '<span class="news-excerpt">' . esc_html( $text ) . '</span>';
		}
	}
	$html .= '</span>' . chln_icon( 'arrow-forward', 'news-arrow' ) . '</a></li>';
	return $html;
}
