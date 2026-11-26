<?php
/** FAQ module: FAQ sections and FAQPage schema from a single source in post content. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

function sseo_faq_default_title() {
	return __( 'Frequently Asked Questions', 'soradigital-seo-optimizer' );
}

/** Parse FAQ text in "Q:" / "A:" format; each "Q:" line starts a new pair. */
function sseo_faq_parse( $text ) {
	$pairs = array();
	$text  = trim( (string) $text );
	if ( '' === $text ) {
		return $pairs;
	}
	$cur   = null;
	$break = false;
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $raw_line ) {
		$line = trim( $raw_line );
		if ( '' === $line ) {
			$break = true;
			continue;
		}
		if ( 0 === stripos( $line, 'Q:' ) ) {
			if ( null !== $cur && '' !== $cur['q'] && '' !== $cur['a'] ) {
				$pairs[] = $cur;
			}
			$cur   = array(
				'q' => trim( substr( $line, 2 ) ),
				'a' => '',
			);
			$break = false;
			continue;
		}
		if ( 0 === stripos( $line, 'A:' ) ) {
			$value = trim( substr( $line, 2 ) );
			if ( null !== $cur && '' === $cur['a'] ) {
				$cur['a'] = $value;
			} elseif ( null !== $cur && '' !== $cur['q'] ) {
				$cur['a'] .= "\n\n" . $value;
			} elseif ( $pairs ) {
				$pairs[ count( $pairs ) - 1 ]['a'] .= "\n\n" . $value;
			}
			$break = false;
			continue;
		}
		if ( null !== $cur && '' !== $cur['a'] ) {
			$cur['a'] .= $break ? "\n\n" . $line : ' ' . $line;
		} elseif ( null !== $cur && '' !== $cur['q'] ) {
			$cur['q'] .= ' ' . $line;
		} elseif ( $pairs ) {
			$last           = count( $pairs ) - 1;
			$pairs[ $last ]['a'] .= $break ? "\n\n" . $line : ' ' . $line;
		}
		$break = false;
	}
	if ( null !== $cur && '' !== $cur['q'] && '' !== $cur['a'] ) {
		$pairs[] = $cur;
	}
	return $pairs;
}

function sseo_faq_plain_text( $text ) {
	$text = html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/', ' ', $text ) );
}

function sseo_faq_answer_html( $text ) {
	$text = (string) $text;
	if ( function_exists( 'wp_kses_post' ) ) {
		return wp_kses_post( $text );
	}
	$html = strip_tags( $text, '<a><strong><b><em><i><u><ul><ol><li><br><p><code><span><blockquote>' );
	$html = (string) preg_replace( '/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html );
	$html = (string) preg_replace( '/\b(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $html );
	return $html;
}

/** Normalize shortcode content: strip wpautop markup so the Q:/A: parser sees plain lines. */
function sseo_faq_normalize_shortcode_text( $text ) {
	$text = (string) $text;
	$text = (string) preg_replace( '/<!--.*?-->/s', '', $text );
	$text = (string) preg_replace( '/<br\b[^>]*>(?:\r\n|\n)?/i', "\n", $text );
	$text = (string) preg_replace( '/<\/p\s*>/i', "\n\n", $text );
	$text = (string) preg_replace( '/<p(?:\s[^>]*)?>/i', '', $text );
	return $text;
}

function sseo_faq_pairs_from_items( $items ) {
	$pairs = array();
	if ( ! is_array( $items ) ) {
		return $pairs;
	}
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$q = isset( $item['q'] ) ? (string) $item['q'] : '';
		$a = isset( $item['a'] ) ? (string) $item['a'] : '';
		if ( '' === trim( strip_tags( $q ) ) || '' === trim( strip_tags( $a ) ) ) {
			continue;
		}
		$pairs[] = array( 'q' => $q, 'a' => $a );
	}
	return $pairs;
}

function sseo_faq_extract_from_content( $content ) {
	$content = (string) $content;
	if ( '' === trim( $content ) ) {
		return array();
	}
	$events = array();

	if ( preg_match_all( '/\[(sora_faq|sseo_faq)(?:\s[^\]]*)?\](.*?)\[\/\1\]/s', $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m as $mm ) {
			$pairs = sseo_faq_parse( sseo_faq_normalize_shortcode_text( $mm[2][0] ) );
			if ( $pairs ) {
				$events[] = array( (int) $mm[0][1], $pairs );
			}
		}
	}

	$block_pattern = '/<!--\s+wp:sora-seo\/faq(?:\s+(\{(?:[^{}]|(?1))*\}))?\s*\/?-->/s';
	if ( preg_match_all( $block_pattern, $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m as $mm ) {
			if ( ! isset( $mm[1] ) || ! isset( $mm[1][1] ) || -1 === $mm[1][1] || '' === $mm[1][0] ) {
				continue;
			}
			$attrs = json_decode( $mm[1][0], true );
			$pairs = sseo_faq_pairs_from_items( is_array( $attrs ) && isset( $attrs['items'] ) ? $attrs['items'] : array() );
			if ( $pairs ) {
				$events[] = array( (int) $mm[0][1], $pairs );
			}
		}
	}

	usort(
		$events,
		function ( $x, $y ) {
			return $x[0] <=> $y[0];
		}
	);
	$out = array();
	foreach ( $events as $event ) {
		foreach ( $event[1] as $pair ) {
			$out[] = $pair;
		}
	}
	return $out;
}

function sseo_faq_render_html( $pairs, $opts = array() ) {
	if ( ! is_array( $pairs ) || ! $pairs ) {
		return '';
	}
	$title = array_key_exists( 'title', $opts ) ? (string) $opts['title'] : sseo_faq_default_title();
	$out   = '<section class="sseo-faq">';
	if ( '' !== trim( $title ) ) {
		$out .= '<h2 class="sseo-faq-title">' . esc_html( $title ) . '</h2>';
	}
	foreach ( $pairs as $p ) {
		$out .= '<h3 class="sseo-faq-q">' . esc_html( sseo_faq_plain_text( isset( $p['q'] ) ? $p['q'] : '' ) ) . '</h3>';
		foreach ( preg_split( '/\n\s*\n/', (string) ( isset( $p['a'] ) ? $p['a'] : '' ) ) as $para ) {
			$para = trim( $para );
			if ( '' === $para ) {
				continue;
			}
			$out .= '<p class="sseo-faq-a">' . sseo_faq_answer_html( $para ) . '</p>';
		}
	}
	return $out . '</section>';
}

function sseo_faq_pairs_for_schema( $pairs ) {
	$out = array();
	if ( ! is_array( $pairs ) ) {
		return $out;
	}
	foreach ( $pairs as $p ) {
		$q = sseo_faq_plain_text( isset( $p['q'] ) ? $p['q'] : '' );
		$a = sseo_faq_plain_text( isset( $p['a'] ) ? $p['a'] : '' );
		if ( '' === $q || '' === $a ) {
			continue;
		}
		$out[] = array( 'q' => $q, 'a' => $a );
	}
	return $out;
}

function sseo_faq_schema_fields( $opts ) {
	$content = isset( $opts['content'] ) ? (string) $opts['content'] : '';
	$pairs   = sseo_faq_pairs_for_schema( sseo_faq_extract_from_content( $content ) );
	if ( ! $pairs ) {
		return null;
	}
	return array( 'faq_pairs' => $pairs );
}

/* WordPress layer: styles, shortcode, block, editor buttons. */

function sseo_faq_css() {
	return '.sseo-faq{margin:0 0 24px}'
		. '.sseo-faq-title{margin:0 0 12px}'
		. '.sseo-faq-q{margin:20px 0 8px}'
		. '.sseo-faq-a{margin:0 0 10px}'
		. '.sseo-faq-block-placeholder{border:1px dashed #949494;background:#f6f7f7;padding:16px}';
}

function sseo_faq_enqueue_styles() {
	if ( ! function_exists( 'wp_register_style' ) ) {
		return;
	}
	wp_register_style( 'sseo-faq', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-faq' );
	wp_add_inline_style( 'sseo-faq', sseo_faq_css() );
}

add_shortcode( 'sora_faq', 'sseo_faq_shortcode_render' );
add_shortcode( 'sseo_faq', 'sseo_faq_shortcode_render' );
function sseo_faq_shortcode_render( $atts = array(), $content = '' ) {
	$atts  = is_array( $atts ) ? $atts : array();
	$title = sseo_faq_default_title();
	if ( isset( $atts['judul'] ) && '' !== trim( (string) $atts['judul'] ) ) {
		$title = (string) $atts['judul'];
	}
	$pairs = sseo_faq_parse( sseo_faq_normalize_shortcode_text( (string) $content ) );
	if ( ! $pairs ) {
		return '';
	}
	sseo_faq_enqueue_styles();
	return sseo_faq_render_html( $pairs, array( 'title' => $title ) );
}

function sseo_faq_block_render( $attributes = array() ) {
	$attributes = is_array( $attributes ) ? $attributes : array();
	$pairs      = sseo_faq_pairs_from_items( isset( $attributes['items'] ) ? $attributes['items'] : array() );
	if ( ! $pairs ) {
		return '';
	}
	$title = isset( $attributes['title'] ) ? (string) $attributes['title'] : sseo_faq_default_title();
	sseo_faq_enqueue_styles();
	return sseo_faq_render_html( $pairs, array( 'title' => $title ) );
}

function sseo_faq_asset_url( $file ) {
	return plugin_dir_url( SSEO_DIR . 'soradigital-seo-optimizer.php' ) . 'assets/' . $file;
}

add_action( 'init', 'sseo_faq_init' );
function sseo_faq_init() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script( 'sseo-faq-block', sseo_faq_asset_url( 'faq-block.js' ), array( 'wp-blocks', 'wp-element', 'wp-components' ), SSEO_VERSION, true );
	register_block_type(
		'sora-seo/faq',
		array(
			'editor_script'   => 'sseo-faq-block',
			'render_callback' => 'sseo_faq_block_render',
			'attributes'      => array(
				'title' => array(
					'type'    => 'string',
					'default' => sseo_faq_default_title(),
				),
				'items' => array(
					'type'    => 'array',
					'default' => array(),
				),
			),
		)
	);
}

/* Classic editor: TinyMCE and QuickTags buttons. */

add_filter( 'mce_buttons', 'sseo_faq_mce_buttons' );
function sseo_faq_mce_buttons( $buttons ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $buttons;
	}
	if ( ! is_array( $buttons ) || in_array( 'sseo_faq', $buttons, true ) ) {
		return $buttons;
	}
	$pos = array_search( 'sseo_toc', $buttons, true );
	if ( false !== $pos ) {
		array_splice( $buttons, $pos + 1, 0, array( 'sseo_faq' ) );
	} else {
		$buttons[] = 'sseo_faq';
	}
	return $buttons;
}

add_filter( 'mce_external_plugins', 'sseo_faq_mce_plugins' );
function sseo_faq_mce_plugins( $plugins ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $plugins;
	}
	if ( ! is_array( $plugins ) ) {
		$plugins = array();
	}
	$plugins['sseo_faq'] = sseo_faq_asset_url( 'faq-tinymce.js' );
	return $plugins;
}

add_action( 'admin_enqueue_scripts', 'sseo_faq_admin_scripts' );
function sseo_faq_admin_scripts( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	wp_register_script( 'sseo-faq-admin', sseo_faq_asset_url( 'faq-admin.js' ), array( 'quicktags' ), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-faq-admin' );
}
