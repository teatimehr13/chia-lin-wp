<?php
/**
 * 主題支援、選單位置、Pattern 分類.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'chia-lin', get_theme_file_path( 'languages' ) );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		// Header、Footer 的 Logo：「外觀 → 自訂 → 網站識別」或網站編輯器的「網站 Logo」.
		add_theme_support(
			'custom-logo',
			array(
				'flex-width'  => true,
				'flex-height' => true,
			)
		);
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		// Header、Footer 以樣板組件（parts/*.html）維護，可在「外觀 → 樣板組件」編輯.
		add_theme_support( 'block-template-parts' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/editor.css' );
		remove_theme_support( 'core-block-patterns' );

		register_nav_menus(
			array(
				'primary' => __( '主選單', 'chia-lin' ),
				'footer'  => __( 'Footer 選單', 'chia-lin' ),
			)
		);
	}
);

add_action(
	'init',
	static function () {
		register_block_pattern_category(
			'chln',
			array( 'label' => __( '主題版面', 'chia-lin' ) )
		);
	}
);
