<?php
/** HowTo module: HowTo sections and HowTo schema from a single source in post content. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

function sseo_body_shortcode_atts( $attr_text ) {
	$atts      = array();
	$attr_text = trim( (string) $attr_text );
	if ( '' === $attr_text ) {
		return $atts;
	}
	if ( preg_match_all( '/([\w-]+)\s*=\s*"([^"]*)"|([\w-]+)\s*=\s*\'([^\']*)\'|([\w-]+)\s*=\s*([^\s\]]+)/', $attr_text, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $mm ) {
			if ( '' !== $mm[1] ) {
				$atts[ strtolower( $mm[1] ) ] = $mm[2];
			} elseif ( '' !== $mm[3] ) {
				$atts[ strtolower( $mm[3] ) ] = $mm[4];
			} elseif ( '' !== $mm[5] ) {
				$atts[ strtolower( $mm[5] ) ] = $mm[6];
			}
		}
	}
	return $atts;
}

function sseo_howto_plain_text( $text ) {
	$text = html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/', ' ', $text ) );
}

function sseo_howto_text_html( $text ) {
	$text = (string) $text;
	if ( function_exists( 'wp_kses_post' ) ) {
		return wp_kses_post( $text );
	}
	$html = strip_tags( $text, '<a><strong><b><em><i><u><ul><ol><li><br><p><code><span><blockquote>' );
	$html = (string) preg_replace( '/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html );
	$html = (string) preg_replace( '/\b(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $html );
	return $html;
}

function sseo_howto_normalize_text( $text ) {
	$text = (string) $text;
	$text = (string) preg_replace( '/<!--.*?-->/s', '', $text );
	$text = (string) preg_replace( '/<br\s*\/?>/i', "\n", $text );
	$text = (string) preg_replace( '/<\/p\s*>/i', "\n\n", $text );
	$text = (string) preg_replace( '/<p(?:\s[^>]*)?>/i', '', $text );
	return $text;
}

/** Parse steps in "S:" format: each "S:" line starts a step, following lines are its body. */
function sseo_howto_parse_steps( $text ) {
	$steps = array();
	$text  = trim( (string) $text );
	if ( '' === $text ) {
		return $steps;
	}
	$current = null;
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $raw_line ) {
		$line = trim( $raw_line );
		if ( 0 === stripos( $line, 'S:' ) ) {
			if ( null !== $current ) {
				$steps[] = $current;
			}
			$current = array( 'name' => trim( substr( $line, 2 ) ), 'text' => '' );
			continue;
		}
		if ( null === $current ) {
			continue;
		}
		if ( '' === $line ) {
			if ( '' !== $current['text'] && "\n\n" !== substr( $current['text'], -2 ) ) {
				$current['text'] .= "\n\n";
			}
			continue;
		}
		if ( '' === $current['text'] || "\n\n" === substr( $current['text'], -2 ) ) {
			$current['text'] .= $line;
		} else {
			$current['text'] .= ' ' . $line;
		}
	}
	if ( null !== $current ) {
		$steps[] = $current;
	}
	$out = array();
	foreach ( $steps as $s ) {
		$s['text'] = trim( $s['text'] );
		if ( '' === trim( strip_tags( $s['text'] ) ) ) {
			continue;
		}
		$out[] = $s;
	}
	return $out;
}

function sseo_howto_finalize_steps( $steps ) {
	$out = array();
	if ( ! is_array( $steps ) ) {
		return $out;
	}
	foreach ( $steps as $s ) {
		if ( ! is_array( $s ) ) {
			continue;
		}
		$text = isset( $s['text'] ) ? trim( (string) $s['text'] ) : '';
		if ( '' === trim( strip_tags( $text ) ) ) {
			continue;
		}
		$out[] = array(
			'name' => isset( $s['name'] ) ? trim( (string) $s['name'] ) : '',
			'text' => $text,
		);
	}
	foreach ( $out as $i => $s ) {
		if ( '' === trim( strip_tags( $s['name'] ) ) ) {
			$out[ $i ]['name'] = sprintf( __( 'Step %d', 'soradigital-seo-optimizer' ), $i + 1 );
		}
	}
	return $out;
}

function sseo_howto_steps_from_items( $items ) {
	$steps = array();
	if ( ! is_array( $items ) ) {
		return $steps;
	}
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$name = isset( $item['name'] ) ? (string) $item['name'] : '';
		$text = isset( $item['text'] ) ? (string) $item['text'] : '';
		if ( '' === trim( strip_tags( $text ) ) ) {
			continue;
		}
		$steps[] = array( 'name' => $name, 'text' => $text );
	}
	return $steps;
}

function sseo_howto_steps_for_schema( $steps ) {
	$out = array();
	foreach ( sseo_howto_finalize_steps( $steps ) as $s ) {
		$out[] = array(
			'name' => sseo_howto_plain_text( $s['name'] ),
			'text' => sseo_howto_plain_text( $s['text'] ),
		);
	}
	return $out;
}

function sseo_howto_extract_from_content( $content ) {
	$content = (string) $content;
	if ( '' === trim( $content ) ) {
		return null;
	}
	$events = array();

	if ( preg_match_all( '/\[(sora_howto|sseo_howto)((?:\s[^\]]*)?)\](.*?)\[\/\1\]/s', $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m as $mm ) {
			$atts  = sseo_body_shortcode_atts( $mm[2][0] );
			$steps = sseo_howto_finalize_steps( sseo_howto_parse_steps( sseo_howto_normalize_text( $mm[3][0] ) ) );
			if ( ! $steps ) {
				continue;
			}
			$events[] = array(
				(int) $mm[0][1],
				array(
					'title'       => isset( $atts['judul'] ) ? $atts['judul'] : '',
					'description' => isset( $atts['deskripsi'] ) ? $atts['deskripsi'] : '',
					'steps'       => $steps,
				),
			);
		}
	}

	$block_pattern = '/<!--\s+wp:sora-seo\/howto(?:\s+(\{(?:[^{}]|(?1))*\}))?\s*\/?-->/s';
	if ( preg_match_all( $block_pattern, $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m as $mm ) {
			if ( ! isset( $mm[1] ) || ! isset( $mm[1][1] ) || -1 === $mm[1][1] || '' === $mm[1][0] ) {
				continue;
			}
			$attrs = json_decode( $mm[1][0], true );
			if ( ! is_array( $attrs ) ) {
				continue;
			}
			$steps = sseo_howto_finalize_steps( sseo_howto_steps_from_items( isset( $attrs['steps'] ) ? $attrs['steps'] : array() ) );
			if ( ! $steps ) {
				continue;
			}
			$events[] = array(
				(int) $mm[0][1],
				array(
					'title'       => isset( $attrs['title'] ) ? (string) $attrs['title'] : '',
					'description' => isset( $attrs['description'] ) ? (string) $attrs['description'] : '',
					'steps'       => $steps,
				),
			);
		}
	}

	if ( ! $events ) {
		return null;
	}
	usort(
		$events,
		function ( $x, $y ) {
			return $x[0] <=> $y[0];
		}
	);
	return $events[0][1];
}

function sseo_howto_post_title() {
	if ( function_exists( 'get_the_ID' ) && function_exists( 'get_the_title' ) ) {
		$id = get_the_ID();
		if ( $id ) {
			return (string) get_the_title( $id );
		}
	}
	return '';
}

function sseo_howto_render_html( $data ) {
	$data  = is_array( $data ) ? $data : array();
	$steps = sseo_howto_finalize_steps( isset( $data['steps'] ) ? $data['steps'] : array() );
	if ( ! $steps ) {
		return '';
	}
	$title = isset( $data['title'] ) ? trim( (string) $data['title'] ) : '';
	$desc  = isset( $data['description'] ) ? trim( (string) $data['description'] ) : '';
	$out   = '<section class="sseo-howto">';
	if ( '' !== $title ) {
		$out .= '<h2 class="sseo-howto-title">' . esc_html( sseo_howto_plain_text( $title ) ) . '</h2>';
	}
	if ( '' !== $desc ) {
		$out .= '<p class="sseo-howto-desc">' . sseo_howto_text_html( $desc ) . '</p>';
	}
	$out .= '<ol class="sseo-howto-steps">';
	foreach ( $steps as $s ) {
		$out .= '<li class="sseo-howto-step">';
		$out .= '<h3 class="sseo-howto-step-name">' . esc_html( sseo_howto_plain_text( $s['name'] ) ) . '</h3>';
		foreach ( preg_split( '/\n\s*\n/', $s['text'] ) as $para ) {
			$para = trim( $para );
			if ( '' === $para ) {
				continue;
			}
			$out .= '<p class="sseo-howto-step-text">' . sseo_howto_text_html( $para ) . '</p>';
		}
		$out .= '</li>';
	}
	return $out . '</ol></section>';
}

function sseo_howto_schema_fields( $opts ) {
	$content = isset( $opts['content'] ) ? (string) $opts['content'] : '';
	$data    = sseo_howto_extract_from_content( $content );
	if ( null === $data ) {
		return null;
	}
	$steps = sseo_howto_steps_for_schema( $data['steps'] );
	if ( ! $steps ) {
		return null;
	}
	$name = sseo_howto_plain_text( $data['title'] );
	if ( '' === $name ) {
		$name = sseo_howto_plain_text( isset( $opts['post_title'] ) ? $opts['post_title'] : '' );
	}
	$howto = array(
		'name'  => $name,
		'steps' => $steps,
	);
	$desc = sseo_howto_plain_text( $data['description'] );
	if ( '' !== $desc ) {
		$howto['description'] = $desc;
	}
	return array( 'howto_data' => $howto );
}

/** Detect steps in one body section anchored by a steps heading; returns schema-ready steps or an empty array. */
function sseo_howto_detect_steps( $content ) {
	$content = (string) $content;
	if ( '' === trim( $content ) ) {
		return array();
	}
	if ( ! preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $content, $heads, PREG_OFFSET_CAPTURE ) ) {
		return array();
	}
	$section = null;
	foreach ( $heads[1] as $i => $inner ) {
		$heading_text = sseo_howto_plain_text( $inner[0] );
		if ( '' === $heading_text || ! preg_match( '/\b(?:langkah|cara|steps?|how\s+to|tutorial)\b/i', $heading_text ) ) {
			continue;
		}
		$rest = substr( $content, $heads[0][ $i ][1] + strlen( $heads[0][ $i ][0] ) );
		if ( preg_match( '/<h2\b/i', $rest, $next, PREG_OFFSET_CAPTURE ) ) {
			$rest = substr( $rest, 0, $next[0][1] );
		}
		$section = $rest;
		break;
	}
	if ( null === $section ) {
		return array();
	}
	$steps = array();
	if ( preg_match( '/<ol\b[^>]*>(.*?)<\/ol>/is', $section, $list ) ) {
		if ( preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $list[1], $items ) ) {
			foreach ( $items[1] as $item ) {
				if ( '' !== sseo_howto_plain_text( $item ) ) {
					$steps[] = array(
						'name' => '',
						'text' => $item,
					);
				}
			}
		}
	} elseif ( preg_match_all( '/<h3\b[^>]*>(.*?)<\/h3>/is', $section, $subs, PREG_OFFSET_CAPTURE ) ) {
		$count = count( $subs[0] );
		for ( $i = 0; $i < $count; $i++ ) {
			$body_start = $subs[0][ $i ][1] + strlen( $subs[0][ $i ][0] );
			$body_end   = ( $i + 1 < $count ) ? $subs[0][ $i + 1 ][1] : strlen( $section );
			$body       = substr( $section, $body_start, $body_end - $body_start );
			if ( '' === sseo_howto_plain_text( $body ) ) {
				continue;
			}
			$steps[] = array(
				'name' => $subs[1][ $i ][0],
				'text' => $body,
			);
		}
	}
	if ( count( $steps ) < 3 ) {
		return array();
	}
	return sseo_howto_steps_for_schema( $steps );
}

function sseo_howto_detected_schema_fields( $opts ) {
	$content = isset( $opts['content'] ) ? (string) $opts['content'] : '';
	$steps   = sseo_howto_detect_steps( $content );
	if ( ! $steps ) {
		return null;
	}
	return array(
		'howto_data' => array(
			'name'  => sseo_howto_plain_text( isset( $opts['post_title'] ) ? $opts['post_title'] : '' ),
			'steps' => $steps,
		),
	);
}

/* WordPress layer: styles, shortcode, block, editor buttons. */

function sseo_howto_css() {
	return '.sseo-howto{margin:0 0 24px}'
		. '.sseo-howto-title{margin:0 0 12px}'
		. '.sseo-howto-desc{margin:0 0 12px}'
		. '.sseo-howto-steps{margin:0 0 0 20px;padding:0}'
		. '.sseo-howto-step{margin:0 0 16px}'
		. '.sseo-howto-step-name{margin:0 0 6px}'
		. '.sseo-howto-step-text{margin:0 0 10px}'
		. '.sseo-howto-block-placeholder{border:1px dashed #949494;background:#f6f7f7;padding:16px}';
}

function sseo_howto_enqueue_styles() {
	if ( ! function_exists( 'wp_register_style' ) ) {
		return;
	}
	wp_register_style( 'sseo-howto', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-howto' );
	wp_add_inline_style( 'sseo-howto', sseo_howto_css() );
}

add_shortcode( 'sora_howto', 'sseo_howto_shortcode_render' );
add_shortcode( 'sseo_howto', 'sseo_howto_shortcode_render' );
function sseo_howto_shortcode_render( $atts = array(), $content = '' ) {
	$atts  = is_array( $atts ) ? $atts : array();
	$steps = sseo_howto_parse_steps( sseo_howto_normalize_text( (string) $content ) );
	if ( ! $steps ) {
		return '';
	}
	$title = isset( $atts['judul'] ) ? (string) $atts['judul'] : sseo_howto_post_title();
	$desc  = isset( $atts['deskripsi'] ) ? (string) $atts['deskripsi'] : '';
	sseo_howto_enqueue_styles();
	return sseo_howto_render_html(
		array(
			'title'       => $title,
			'description' => $desc,
			'steps'       => $steps,
		)
	);
}

function sseo_howto_block_render( $attributes = array() ) {
	$attributes = is_array( $attributes ) ? $attributes : array();
	$steps      = sseo_howto_steps_from_items( isset( $attributes['steps'] ) ? $attributes['steps'] : array() );
	if ( ! $steps ) {
		return '';
	}
	$title = isset( $attributes['title'] ) ? (string) $attributes['title'] : sseo_howto_post_title();
	$desc  = isset( $attributes['description'] ) ? (string) $attributes['description'] : '';
	sseo_howto_enqueue_styles();
	return sseo_howto_render_html(
		array(
			'title'       => $title,
			'description' => $desc,
			'steps'       => $steps,
		)
	);
}

function sseo_howto_asset_url( $file ) {
	return plugin_dir_url( SSEO_DIR . 'soradigital-seo-optimizer.php' ) . 'assets/' . $file;
}

add_action( 'init', 'sseo_howto_init' );
function sseo_howto_init() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script( 'sseo-howto-block', sseo_howto_asset_url( 'howto-block.js' ), array( 'wp-blocks', 'wp-element', 'wp-components' ), SSEO_VERSION, true );
	register_block_type(
		'sora-seo/howto',
		array(
			'editor_script'   => 'sseo-howto-block',
			'render_callback' => 'sseo_howto_block_render',
			'attributes'      => array(
				'title'       => array(
					'type'    => 'string',
					'default' => '',
				),
				'description' => array(
					'type'    => 'string',
					'default' => '',
				),
				'steps'       => array(
					'type'    => 'array',
					'default' => array(),
				),
			),
		)
	);
}

/* Classic editor: TinyMCE and QuickTags buttons. */

add_filter( 'mce_buttons', 'sseo_howto_mce_buttons' );
function sseo_howto_mce_buttons( $buttons ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $buttons;
	}
	if ( ! is_array( $buttons ) || in_array( 'sseo_howto', $buttons, true ) ) {
		return $buttons;
	}
	$pos = array_search( 'sseo_faq', $buttons, true );
	if ( false !== $pos ) {
		array_splice( $buttons, $pos + 1, 0, array( 'sseo_howto' ) );
	} else {
		$buttons[] = 'sseo_howto';
	}
	return $buttons;
}

add_filter( 'mce_external_plugins', 'sseo_howto_mce_plugins' );
function sseo_howto_mce_plugins( $plugins ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $plugins;
	}
	if ( ! is_array( $plugins ) ) {
		$plugins = array();
	}
	$plugins['sseo_howto'] = sseo_howto_asset_url( 'howto-tinymce.js' );
	return $plugins;
}

add_action( 'admin_enqueue_scripts', 'sseo_howto_admin_scripts' );
function sseo_howto_admin_scripts( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	wp_register_script( 'sseo-howto-admin', sseo_howto_asset_url( 'howto-admin.js' ), array( 'quicktags' ), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-howto-admin' );
}
