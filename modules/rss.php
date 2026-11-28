<?php
/** RSS module: optional content before/after each feed item. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

/** Replaces the %title%, %url% and %site% variables in an RSS content template. */
function sseo_rss_render_vars( $template, $vars ) {
	$vars = is_array( $vars ) ? $vars : array();
	return strtr(
		(string) $template,
		array(
			'%title%' => isset( $vars['title'] ) ? (string) $vars['title'] : '',
			'%url%'   => isset( $vars['url'] ) ? (string) $vars['url'] : '',
			'%site%'  => isset( $vars['site'] ) ? (string) $vars['site'] : '',
		)
	);
}

/** Wraps a plain-text RSS block in a paragraph, leaving HTML blocks untouched. */
function sseo_rss_wrap_block( $html ) {
	$html = trim( (string) $html );
	if ( '' === $html ) {
		return '';
	}
	return '<' === substr( $html, 0, 1 ) ? $html : '<p>' . $html . '</p>';
}

/** Applies the before/after RSS templates to one feed item's content. */
function sseo_rss_apply( $content, $settings, $vars ) {
	$settings = is_array( $settings ) ? $settings : array();
	$before   = isset( $settings['rss_before'] ) ? trim( (string) $settings['rss_before'] ) : '';
	$after    = isset( $settings['rss_after'] ) ? trim( (string) $settings['rss_after'] ) : '';
	if ( '' === $before && '' === $after ) {
		return $content;
	}
	$out = (string) $content;
	if ( '' !== $before ) {
		$out = sseo_rss_wrap_block( sseo_rss_render_vars( $before, $vars ) ) . "\n" . $out;
	}
	if ( '' !== $after ) {
		$out = $out . "\n" . sseo_rss_wrap_block( sseo_rss_render_vars( $after, $vars ) );
	}
	return $out;
}

/* WordPress layer: feed filters. */

/** Returns the RSS template variables for the current post in the feed loop. */
function sseo_rss_current_vars() {
	global $post;
	return array(
		'title' => $post ? get_the_title( $post ) : '',
		'url'   => $post ? get_permalink( $post ) : '',
		'site'  => get_bloginfo( 'name' ),
	);
}

add_filter( 'the_content_feed', 'sseo_rss_content_feed' );
function sseo_rss_content_feed( $content ) {
	return sseo_rss_apply( $content, sseo_settings(), sseo_rss_current_vars() );
}

add_filter( 'the_excerpt_rss', 'sseo_rss_excerpt_feed' );
function sseo_rss_excerpt_feed( $excerpt ) {
	return sseo_rss_apply( $excerpt, sseo_settings(), sseo_rss_current_vars() );
}
