<?php
/** Breadcrumb display module: shortcode and dynamic block rendering the schema trail. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

/** Builds the breadcrumb HTML from a list of label/URL pairs. */
function sseo_breadcrumb_render_html( $crumbs, $separator = '›', $home_label = '' ) {
	if ( ! is_array( $crumbs ) || count( $crumbs ) < 2 ) {
		return '';
	}
	$crumbs = array_values( $crumbs );
	if ( '' !== (string) $home_label && isset( $crumbs[0] ) && is_array( $crumbs[0] ) ) {
		$crumbs[0][0] = (string) $home_label;
	}
	$last  = count( $crumbs ) - 1;
	$items = '';
	foreach ( $crumbs as $i => $crumb ) {
		$label = isset( $crumb[0] ) ? (string) $crumb[0] : '';
		$url   = isset( $crumb[1] ) ? (string) $crumb[1] : '';
		$sep   = $i > 0 ? '<span class="sseo-breadcrumb-separator" aria-hidden="true">' . esc_html( $separator ) . '</span>' : '';
		if ( $i === $last ) {
			$items .= '<li>' . $sep . '<span aria-current="page">' . esc_html( $label ) . '</span></li>';
		} elseif ( '' !== $url ) {
			$items .= '<li>' . $sep . '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		} else {
			$items .= '<li>' . $sep . '<span>' . esc_html( $label ) . '</span></li>';
		}
	}
	return '<nav class="sseo-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'soradigital-seo-optimizer' ) . '"><ol>' . $items . '</ol></nav>';
}

/* WordPress context and output. */

/** Renders the breadcrumb for the current post; empty on the homepage. */
function sseo_breadcrumb_display( $args = array() ) {
	if ( function_exists( 'is_front_page' ) && is_front_page() ) {
		return '';
	}
	$args     = is_array( $args ) ? $args : array();
	$settings = sseo_settings();
	$separator = isset( $args['separator'] ) ? (string) $args['separator'] : '';
	if ( '' === $separator ) {
		$separator = isset( $settings['breadcrumb_separator'] ) && '' !== (string) $settings['breadcrumb_separator'] ? (string) $settings['breadcrumb_separator'] : '›';
	}
	$home_label = isset( $args['home_label'] ) ? (string) $args['home_label'] : '';
	if ( '' === $home_label ) {
		$home_label = isset( $settings['breadcrumb_home_label'] ) ? (string) $settings['breadcrumb_home_label'] : '';
	}
	global $post;
	$queried = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
	$current = ( $queried && isset( $queried->ID ) ) ? $queried : $post;
	if ( ! $current || ! isset( $current->ID ) || ! function_exists( 'sseo_breadcrumb_crumbs' ) ) {
		return '';
	}
	return sseo_breadcrumb_render_html( sseo_breadcrumb_crumbs( $current ), $separator, $home_label );
}

add_shortcode( 'sseo_breadcrumb', 'sseo_breadcrumb_shortcode_render' );
function sseo_breadcrumb_shortcode_render( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'separator'  => '',
			'home_label' => '',
		),
		is_array( $atts ) ? $atts : array(),
		'sseo_breadcrumb'
	);
	return sseo_breadcrumb_display( $atts );
}

function sseo_breadcrumb_block_render( $attributes = array() ) {
	$attributes = is_array( $attributes ) ? $attributes : array();
	return sseo_breadcrumb_display(
		array(
			'separator'  => isset( $attributes['separator'] ) ? (string) $attributes['separator'] : '',
			'home_label' => isset( $attributes['homeLabel'] ) ? (string) $attributes['homeLabel'] : '',
		)
	);
}

function sseo_breadcrumb_asset_url( $file ) {
	return plugin_dir_url( SSEO_DIR . 'soradigital-seo-optimizer.php' ) . 'assets/' . $file;
}

add_action( 'init', 'sseo_breadcrumb_init' );
function sseo_breadcrumb_init() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script( 'sseo-breadcrumb-block', sseo_breadcrumb_asset_url( 'breadcrumb-block.js' ), array( 'wp-blocks', 'wp-element' ), SSEO_VERSION, true );
	register_block_type(
		'sora-seo/breadcrumb',
		array(
			'editor_script'   => 'sseo-breadcrumb-block',
			'render_callback' => 'sseo_breadcrumb_block_render',
			'attributes'      => array(
				'separator' => array(
					'type'    => 'string',
					'default' => '',
				),
				'homeLabel' => array(
					'type'    => 'string',
					'default' => '',
				),
			),
		)
	);
}
