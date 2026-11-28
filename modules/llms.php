<?php
/** llms.txt module: serves a Markdown site map for AI crawlers at /llms.txt. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_LLMS_TRANSIENT', 'sseo_llms_cache' );
define( 'SSEO_LLMS_MAX_ITEMS_CAP', 1000 );

/* Pure helpers. */

/** Normalizes the llms.txt settings subset into safe values. */
function sseo_llms_sanitize_settings( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$clean_list = function ( $raw ) {
		$out = array();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $slug ) {
				if ( is_scalar( $slug ) && '' !== sanitize_key( (string) $slug ) ) {
					$out[] = sanitize_key( (string) $slug );
				}
			}
		}
		return array_values( array_unique( $out ) );
	};
	$max = isset( $settings['llms_max_items'] ) && is_numeric( $settings['llms_max_items'] ) ? (int) $settings['llms_max_items'] : 100;
	return array(
		'llms_enabled'         => ! empty( $settings['llms_enabled'] ) ? 1 : 0,
		'llms_post_types'      => $clean_list( isset( $settings['llms_post_types'] ) ? $settings['llms_post_types'] : array() ),
		'llms_taxonomies'      => $clean_list( isset( $settings['llms_taxonomies'] ) ? $settings['llms_taxonomies'] : array() ),
		'llms_max_items'       => max( 1, min( SSEO_LLMS_MAX_ITEMS_CAP, $max ) ),
		'llms_include_excerpt' => ! isset( $settings['llms_include_excerpt'] ) || ! empty( $settings['llms_include_excerpt'] ) ? 1 : 0,
	);
}

/** Escapes a title for safe use as Markdown link text. */
function sseo_llms_escape_md( $text ) {
	$text = preg_replace( '/\s+/', ' ', (string) $text );
	$text = str_replace( array( '[', ']' ), array( '\\[', '\\]' ), trim( (string) $text ) );
	return $text;
}

/** Trims plain text to a word limit for use as a one-line excerpt. */
function sseo_llms_trim_excerpt( $text, $words = 30 ) {
	$text = preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) );
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return '';
	}
	$parts = explode( ' ', $text );
	if ( count( $parts ) <= $words ) {
		return $text;
	}
	return implode( ' ', array_slice( $parts, 0, $words ) ) . '…';
}

/** Builds the llms.txt Markdown document from site info and link sections. */
function sseo_llms_build_markdown( $site_name, $site_desc, $sections ) {
	$lines   = array();
	$lines[] = '# ' . sseo_llms_escape_md( $site_name );
	$site_desc = preg_replace( '/\s+/', ' ', trim( strip_tags( (string) $site_desc ) ) );
	if ( '' !== (string) $site_desc ) {
		$lines[] = '';
		$lines[] = '> ' . $site_desc;
	}
	foreach ( (array) $sections as $section ) {
		$items = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
		$items = array_values( array_filter( $items, function ( $item ) {
			return is_array( $item ) && ! empty( $item['url'] );
		} ) );
		if ( ! $items ) {
			continue;
		}
		$lines[] = '';
		$lines[] = '## ' . sseo_llms_escape_md( isset( $section['title'] ) ? $section['title'] : '' );
		$lines[] = '';
		foreach ( $items as $item ) {
			$line = '- [' . sseo_llms_escape_md( isset( $item['title'] ) ? $item['title'] : '' ) . '](' . (string) $item['url'] . ')';
			$excerpt = isset( $item['excerpt'] ) ? preg_replace( '/\s+/', ' ', trim( strip_tags( (string) $item['excerpt'] ) ) ) : '';
			if ( '' !== (string) $excerpt ) {
				$line .= ': ' . $excerpt;
			}
			$lines[] = $line;
		}
	}
	return implode( "\n", $lines ) . "\n";
}

/** Returns the cache hash for the normalized llms settings. */
function sseo_llms_settings_hash( $settings ) {
	return md5( wp_json_encode( sseo_llms_sanitize_settings( $settings ) ) );
}

/* WordPress layer: collection, caching, serving. */

/** Builds one llms.txt link item from a post object. */
function sseo_llms_post_item( $post, $include_excerpt ) {
	$excerpt = '';
	if ( $include_excerpt ) {
		$excerpt = trim( (string) $post->post_excerpt );
		if ( '' === $excerpt ) {
			$excerpt = sseo_llms_trim_excerpt( (string) $post->post_content );
		} else {
			$excerpt = sseo_llms_trim_excerpt( $excerpt );
		}
	}
	return array(
		'title'   => get_the_title( $post ),
		'url'     => get_permalink( $post ),
		'excerpt' => $excerpt,
	);
}

/** Collects the llms.txt sections for the selected post types and taxonomies. */
function sseo_llms_collect_sections( $settings ) {
	$llms     = sseo_llms_sanitize_settings( $settings );
	$sections = array();
	foreach ( $llms['llms_post_types'] as $pt ) {
		if ( 'attachment' === $pt ) {
			continue;
		}
		$obj = get_post_type_object( $pt );
		if ( ! $obj || empty( $obj->public ) ) {
			continue;
		}
		$ids = get_posts(
			array(
				'post_type'      => $pt,
				'post_status'    => 'publish',
				'posts_per_page' => $llms['llms_max_items'],
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		$items = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || '' !== (string) $post->post_password ) {
				continue;
			}
			$robots = function_exists( 'sseo_parse_robots' ) ? sseo_parse_robots( (string) get_post_meta( $id, '_sseo_robots', true ) ) : array();
			if ( in_array( 'noindex', $robots, true ) ) {
				continue;
			}
			$items[] = sseo_llms_post_item( $post, ! empty( $llms['llms_include_excerpt'] ) );
		}
		if ( $items ) {
			$label = isset( $obj->labels->name ) ? (string) $obj->labels->name : ( isset( $obj->labels->singular_name ) ? (string) $obj->labels->singular_name : $pt );
			$sections[] = array( 'title' => $label, 'items' => $items );
		}
	}
	foreach ( $llms['llms_taxonomies'] as $tax ) {
		if ( 'post_format' === $tax ) {
			continue;
		}
		$tax_obj = function_exists( 'get_taxonomy' ) ? get_taxonomy( $tax ) : null;
		if ( ! $tax_obj || empty( $tax_obj->public ) ) {
			continue;
		}
		$terms = function_exists( 'get_terms' ) ? get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
				'number'     => $llms['llms_max_items'],
			)
		) : array();
		if ( ! is_array( $terms ) ) {
			continue;
		}
		$items = array();
		foreach ( $terms as $term ) {
			if ( ! is_object( $term ) || ! isset( $term->term_id ) ) {
				continue;
			}
			$items[] = array(
				'title'   => isset( $term->name ) ? (string) $term->name : '',
				'url'     => get_term_link( $term ),
				'excerpt' => ! empty( $llms['llms_include_excerpt'] ) && isset( $term->description ) ? sseo_llms_trim_excerpt( (string) $term->description ) : '',
			);
		}
		if ( $items ) {
			$label = isset( $tax_obj->labels->name ) ? (string) $tax_obj->labels->name : ( isset( $tax_obj->label ) ? (string) $tax_obj->label : $tax );
			$sections[] = array( 'title' => $label, 'items' => $items );
		}
	}
	return $sections;
}

/** Returns the llms.txt body, using the transient cache when the settings hash matches. */
function sseo_llms_get_body( $settings ) {
	$hash   = sseo_llms_settings_hash( $settings );
	$cached = get_transient( SSEO_LLMS_TRANSIENT );
	if ( is_array( $cached ) && isset( $cached['hash'], $cached['body'] ) && hash_equals( $hash, (string) $cached['hash'] ) ) {
		return (string) $cached['body'];
	}
	$body = sseo_llms_build_markdown( get_bloginfo( 'name' ), get_bloginfo( 'description' ), sseo_llms_collect_sections( $settings ) );
	set_transient(
		SSEO_LLMS_TRANSIENT,
		array(
			'hash' => $hash,
			'body' => $body,
		),
		HOUR_IN_SECONDS
	);
	return $body;
}

/** Drops the cached llms.txt body when content changes. */
function sseo_llms_flush_cache() {
	delete_transient( SSEO_LLMS_TRANSIENT );
}
add_action( 'save_post', 'sseo_llms_flush_cache' );
add_action( 'deleted_post', 'sseo_llms_flush_cache' );
add_action( 'created_term', 'sseo_llms_flush_cache' );
add_action( 'edited_term', 'sseo_llms_flush_cache' );
add_action( 'delete_term', 'sseo_llms_flush_cache' );

function sseo_llms_rewrite() {
	add_rewrite_rule( '^llms\.txt$', 'index.php?sseo_llms=1', 'top' );
}
add_action( 'init', 'sseo_llms_rewrite' );

add_filter( 'query_vars', 'sseo_llms_query_vars' );
function sseo_llms_query_vars( $vars ) {
	$vars[] = 'sseo_llms';
	return $vars;
}

add_action( 'template_redirect', 'sseo_llms_serve', 0 );
function sseo_llms_serve() {
	if ( '' === (string) get_query_var( 'sseo_llms' ) ) {
		return;
	}
	$settings = sseo_settings();
	if ( empty( $settings['llms_enabled'] ) || ! sseo_head_enabled() ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo sseo_llms_get_body( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
