<?php
/**
 * 文件開頭與 Header（樣板組件 parts/header.html）.
 *
 * @package chia-lin
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="chln-skip-link" href="#main"><?php esc_html_e( '跳到主要內容', 'chia-lin' ); ?></a>
<?php block_template_part( 'header' ); ?>
