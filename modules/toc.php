<?php
/** TOC module: automatic table of contents generated from post headings. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

function sseo_toc_slugify( $text, &$used ) {
	if ( ! is_array( $used ) ) {
		$used = array();
	}
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = strtolower( $text );
	$text = strtr(
		$text,
		array(
			'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
			'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
			'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
			'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
			'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
			'ý' => 'y', 'ÿ' => 'y', 'ñ' => 'n', 'ç' => 'c',
		)
	);
	$slug = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', $text ), '-' );
	if ( '' === $slug ) {
		$slug = __( 'section', 'soradigital-seo-optimizer' );
	}
	$base = $slug;
	$n    = 2;
	while ( in_array( $slug, $used, true ) ) {
		$slug = $base . '-' . $n;
		$n++;
	}
	$used[] = $slug;
	return $slug;
}

function sseo_toc_heading_pattern() {
	return '/<h([1-6])\b([^>]*)>(.*?)<\/h\1>/is';
}

function sseo_toc_detect_existing( $html ) {
	$html = (string) $html;
	if ( '' === trim( $html ) ) {
		return false;
	}
	$scan = str_ireplace( array( 'sseo-toc', '[sora_toc', '[sseo_toc' ), '', $html );
	if ( false !== stripos( $scan, '<!-- wp:toc' ) || false !== stripos( $scan, 'wp-block-table-of-contents' ) ) {
		return true;
	}
	if ( preg_match( '/\[toc(?=[\s\]\/])/', $scan ) ) {
		return true;
	}
	$attr_values = array();
	if ( preg_match_all( '/\b(?:class|id)\s*=\s*"([^"]*)"/i', $scan, $m1 ) ) {
		$attr_values = array_merge( $attr_values, $m1[1] );
	}
	if ( preg_match_all( "/\\b(?:class|id)\\s*=\\s*'([^']*)'/i", $scan, $m2 ) ) {
		$attr_values = array_merge( $attr_values, $m2[1] );
	}
	foreach ( $attr_values as $value ) {
		if ( false !== stripos( $value, 'daftar-isi' ) || false !== stripos( $value, 'daftar_isi' ) ) {
			return true;
		}
		$tokens = preg_split( '/[\s\-_]+/', strtolower( trim( $value ) ) );
		if ( $tokens && in_array( 'toc', $tokens, true ) ) {
			return true;
		}
	}
	return false;
}

function sseo_toc_count_existing( $contents ) {
	$count = 0;
	foreach ( (array) $contents as $content ) {
		if ( sseo_toc_detect_existing( $content ) ) {
			$count++;
		}
	}
	return $count;
}

function sseo_toc_detect_link_toc( $html, $max_depth = 2 ) {
	$html = (string) $html;
	if ( false === stripos( $html, 'href="#' ) && false === stripos( $html, "href='#" ) ) {
		return false;
	}
	$heading_keys = array();
	foreach ( sseo_toc_parse_headings( $html, 2, $max_depth ) as $h ) {
		$key = sseo_toc_anchor_key( $h['text'] );
		if ( '' !== $key ) {
			$heading_keys[ $key ] = true;
		}
	}
	if ( ! $heading_keys ) {
		return false;
	}
	if ( ! preg_match_all( '/<(ul|ol)\b[^>]*>/i', $html, $opens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return false;
	}
	foreach ( $opens as $o ) {
		$span = sseo_toc_list_span( $html, (int) $o[0][1] );
		if ( null === $span ) {
			continue;
		}
		$matched = 0;
		foreach ( sseo_toc_list_items( $html, $span ) as $item ) {
			if ( ! preg_match_all( '/<a\b[^>]*\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\')[^>]*>(.*?)<\/a>/is', $item['inner'], $links, PREG_SET_ORDER ) ) {
				continue;
			}
			foreach ( $links as $l ) {
				$href = '' !== $l[1] ? $l[1] : $l[2];
				if ( '' === $href || '#' !== $href[0] ) {
					continue;
				}
				if ( isset( $heading_keys[ sseo_toc_anchor_key( $l[3] ) ] ) ) {
					$matched++;
					break;
				}
			}
			if ( $matched >= 2 ) {
				return true;
			}
		}
	}
	return false;
}

function sseo_toc_title_for_lang( $lang, $configured ) {
	$lang = strtolower( trim( (string) $lang ) );
	$lang = (string) preg_replace( '/[_-].*$/', '', $lang );
	if ( 'id' === $lang ) {
		return 'Daftar Isi';
	}
	if ( 'en' === $lang ) {
		return __( 'Table of Contents', 'soradigital-seo-optimizer' );
	}
	return (string) $configured;
}

function sseo_toc_faq_spans( $html ) {
	$html  = (string) $html;
	$spans = array();
	if ( false === strpos( $html, 'sseo-faq' ) ) {
		return $spans;
	}
	if ( ! preg_match_all( '/<([a-zA-Z][a-zA-Z0-9-]*)\b([^>]*)>/s', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return $spans;
	}
	foreach ( $tags as $t ) {
		$class = '';
		if ( preg_match( '/\bclass\s*=\s*"([^"]*)"/i', $t[2][0], $cm ) || preg_match( "/\\bclass\\s*=\\s*'([^']*)'/i", $t[2][0], $cm ) ) {
			$class = $cm[1];
		}
		$tokens = '' !== $class ? preg_split( '/\s+/', trim( $class ) ) : array();
		if ( ! $tokens || ! in_array( 'sseo-faq', $tokens, true ) ) {
			continue;
		}
		$tag   = strtolower( $t[1][0] );
		$start = (int) $t[0][1];
		$end   = strlen( $html );
		$depth = 1;
		$from  = $start + strlen( $t[0][0] );
		if ( preg_match_all( '/<(\/?)' . $tag . '\b[^>]*>/is', $html, $subs, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $from ) ) {
			foreach ( $subs as $s ) {
				if ( '/' === $s[1][0] ) {
					$depth--;
					if ( 0 === $depth ) {
						$end = (int) $s[0][1] + strlen( $s[0][0] );
						break;
					}
				} elseif ( '/' !== substr( $s[0][0], -2, 1 ) ) {
					$depth++;
				}
			}
		}
		$spans[] = array( $start, $end );
	}
	return $spans;
}

function sseo_toc_offset_in_spans( $offset, $spans ) {
	foreach ( (array) $spans as $span ) {
		if ( $offset >= $span[0] && $offset < $span[1] ) {
			return true;
		}
	}
	return false;
}

function sseo_toc_is_faq_title( $attrs ) {
	$class = '';
	if ( preg_match( '/\bclass\s*=\s*"([^"]*)"/i', (string) $attrs, $cm ) || preg_match( "/\\bclass\\s*=\\s*'([^']*)'/i", (string) $attrs, $cm ) ) {
		$class = $cm[1];
	}
	if ( '' === $class ) {
		return false;
	}
	$tokens = preg_split( '/\s+/', trim( $class ) );
	return $tokens && in_array( 'sseo-faq-title', $tokens, true );
}

function sseo_toc_existing_id( $attrs ) {
	if ( preg_match( '/\bid\s*=\s*"([^"]+)"/i', (string) $attrs, $m ) ) {
		return $m[1];
	}
	if ( preg_match( "/\\bid\\s*=\\s*'([^']+)'/i", (string) $attrs, $m ) ) {
		return $m[1];
	}
	return '';
}

function sseo_toc_parse_headings( $html, $min_level = 2, $max_level = 3 ) {
	$min_level = max( 1, min( 6, (int) $min_level ) );
	$max_level = max( $min_level, min( 6, (int) $max_level ) );
	$items     = array();
	$used      = array();
	$html      = (string) $html;
	$faq_spans = sseo_toc_faq_spans( $html );
	if ( ! preg_match_all( sseo_toc_heading_pattern(), $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return $items;
	}
	foreach ( $matches as $m ) {
		$level = (int) $m[1][0];
		if ( $level < $min_level || $level > $max_level ) {
			continue;
		}
		if ( $faq_spans && sseo_toc_offset_in_spans( (int) $m[0][1], $faq_spans ) && ! sseo_toc_is_faq_title( $m[2][0] ) ) {
			continue;
		}
		$text = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $m[3][0] ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( '' === $text ) {
			continue;
		}
		$id = sseo_toc_existing_id( $m[2][0] );
		if ( '' !== $id ) {
			if ( ! in_array( $id, $used, true ) ) {
				$used[] = $id;
			}
		} else {
			$id = sseo_toc_slugify( $text, $used );
		}
		$items[] = array(
			'level' => $level,
			'text'  => $text,
			'id'    => $id,
		);
	}
	return $items;
}

function sseo_toc_anchor_key( $inner_html ) {
	return strtolower( sseo_toc_manual_item_text( $inner_html ) );
}

function sseo_toc_stored_anchors( $html ) {
	$map  = array();
	$html = (string) $html;
	if ( ! preg_match_all( '/<a\b[^>]*\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\')[^>]*>(.*?)<\/a>/is', $html, $links, PREG_SET_ORDER ) ) {
		return $map;
	}
	foreach ( $links as $l ) {
		$href = '' !== $l[1] ? $l[1] : $l[2];
		if ( '' === $href || '#' !== $href[0] ) {
			continue;
		}
		$slug = trim( html_entity_decode( substr( $href, 1 ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $slug ) {
			continue;
		}
		$key = sseo_toc_anchor_key( $l[3] );
		if ( '' === $key ) {
			continue;
		}
		$map[ $key ][] = $slug;
	}
	return $map;
}

function sseo_toc_add_heading_ids( $html, $min = 2, $max = 3, $preferred = array() ) {
	$min       = max( 1, min( 6, (int) $min ) );
	$max       = max( $min, min( 6, (int) $max ) );
	$used      = array();
	$preferred = is_array( $preferred ) ? $preferred : array();
	$html      = (string) $html;
	$faq_spans = sseo_toc_faq_spans( $html );
	return (string) preg_replace_callback(
		sseo_toc_heading_pattern(),
		function ( $m ) use ( $min, $max, &$used, $faq_spans, &$preferred ) {
			$whole = $m[0][0];
			$level = (int) $m[1][0];
			if ( $level < $min || $level > $max ) {
				return $whole;
			}
			if ( $faq_spans && sseo_toc_offset_in_spans( (int) $m[0][1], $faq_spans ) && ! sseo_toc_is_faq_title( $m[2][0] ) ) {
				return $whole;
			}
			$text = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $m[3][0] ), ENT_QUOTES, 'UTF-8' ) ) );
			if ( '' === $text ) {
				return $whole;
			}
			$existing = sseo_toc_existing_id( $m[2][0] );
			if ( '' !== $existing ) {
				if ( ! in_array( $existing, $used, true ) ) {
					$used[] = $existing;
				}
				return $whole;
			}
			$slug = '';
			if ( $preferred ) {
				$key = sseo_toc_anchor_key( $m[3][0] );
				while ( ! empty( $preferred[ $key ] ) ) {
					$candidate = array_shift( $preferred[ $key ] );
					if ( ! in_array( $candidate, $used, true ) ) {
						$slug   = $candidate;
						$used[] = $slug;
						break;
					}
				}
			}
			if ( '' === $slug ) {
				$slug = sseo_toc_slugify( $text, $used );
			}
			return '<h' . $level . ' id="' . esc_attr( $slug ) . '"' . $m[2][0] . '>' . $m[3][0] . '</h' . $level . '>';
		},
		$html,
		-1,
		$count,
		PREG_OFFSET_CAPTURE
	);
}

function sseo_toc_manual_titles() {
	return array( 'daftar isi', 'table of contents', 'isi artikel', 'contents', 'daftar konten' );
}

function sseo_toc_is_manual_title( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = strtolower( trim( (string) preg_replace( '/\s+/', ' ', $text ) ) );
	$text = rtrim( $text, ':.' );
	return in_array( $text, sseo_toc_manual_titles(), true );
}

function sseo_toc_manual_item_text( $inner_html ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $inner_html ), ENT_QUOTES, 'UTF-8' );
	$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
	$text = (string) preg_replace( '/^\d+[.)]\s*/', '', $text );
	$text = (string) preg_replace( '/^[-*•]\s+/u', '', $text );
	return trim( $text );
}

function sseo_toc_list_span( $html, $offset ) {
	$html = (string) $html;
	if ( ! preg_match( '/<(ul|ol)\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE, (int) $offset ) ) {
		return null;
	}
	$tag   = strtolower( $m[1][0] );
	$start = (int) $m[0][1];
	$depth = 0;
	if ( preg_match_all( '/<(\/?)' . $tag . '\b[^>]*>/i', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $start ) ) {
		foreach ( $tags as $t ) {
			if ( '/' === $t[1][0] ) {
				$depth--;
				if ( 0 === $depth ) {
					return array( $start, (int) $t[0][1] + strlen( $t[0][0] ) );
				}
			} elseif ( '/' !== substr( $t[0][0], -2, 1 ) ) {
				$depth++;
			}
		}
	}
	return null;
}

function sseo_toc_list_items( $html, $span ) {
	$items = array();
	$html  = (string) $html;
	$from  = (int) $span[0];
	$to    = (int) $span[1];
	if ( ! preg_match_all( '/<li\b[^>]*>/i', $html, $opens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $from ) ) {
		return $items;
	}
	foreach ( $opens as $o ) {
		$open_start = (int) $o[0][1];
		if ( $open_start >= $to ) {
			break;
		}
		$inner_start = $open_start + strlen( $o[0][0] );
		$depth       = 1;
		$inner_end   = null;
		if ( preg_match_all( '/<(\/?)li\b[^>]*>/i', $html, $subs, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $inner_start ) ) {
			foreach ( $subs as $s ) {
				if ( '/' === $s[1][0] ) {
					$depth--;
					if ( 0 === $depth ) {
						$inner_end = (int) $s[0][1];
						break;
					}
				} elseif ( '/' !== substr( $s[0][0], -2, 1 ) ) {
					$depth++;
				}
			}
		}
		if ( null === $inner_end || $inner_end > $to ) {
			continue;
		}
		$inner   = substr( $html, $inner_start, $inner_end - $inner_start );
		$items[] = array(
			'start' => $inner_start,
			'end'   => $inner_end,
			'inner' => $inner,
			'plain' => ( false === strpos( $inner, '<' ) ),
		);
	}
	return $items;
}

function sseo_toc_migrate_manual( $html, $max_depth = 3 ) {
	$html    = (string) $html;
	$pattern = '/<h([23])\b([^>]*)>(.*?)<\/h\1>(?:\s|<!--.*?-->)*(<(ul|ol)\b[^>]*>)/is';
	if ( ! preg_match_all( $pattern, $html, $cands, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return null;
	}
	foreach ( $cands as $c ) {
		if ( ! sseo_toc_is_manual_title( $c[3][0] ) ) {
			continue;
		}
		$span = sseo_toc_list_span( $html, (int) $c[4][1] );
		if ( null === $span ) {
			continue;
		}
		$items = sseo_toc_list_items( $html, $span );
		if ( ! $items ) {
			continue;
		}
		$toc_id = sseo_toc_existing_id( $c[2][0] );
		$queues = array();
		foreach ( sseo_toc_parse_headings( $html, 2, $max_depth ) as $h ) {
			if ( '' !== $toc_id && $h['id'] === $toc_id ) {
				$toc_id = '';
				continue;
			}
			$throw = array();
			$queues[ sseo_toc_slugify( $h['text'], $throw ) ][] = $h['id'];
		}
		$matched = 0;
		$wraps   = array();
		foreach ( $items as $it ) {
			$text = sseo_toc_manual_item_text( $it['inner'] );
			if ( '' === $text ) {
				continue;
			}
			$throw = array();
			$key   = sseo_toc_slugify( $text, $throw );
			if ( empty( $queues[ $key ] ) ) {
				continue;
			}
			$id = array_shift( $queues[ $key ] );
			$matched++;
			if ( $it['plain'] ) {
				$wraps[] = array( $it['start'], $it['end'], $it['inner'], $id );
			}
		}
		if ( $matched < 2 ) {
			continue;
		}
		for ( $i = count( $wraps ) - 1; $i >= 0; $i-- ) {
			$inner = $wraps[ $i ][2];
			$lead  = '';
			$trail = '';
			$core  = $inner;
			if ( preg_match( '/^(\s*)(.*?)(\s*)$/s', $inner, $mm ) ) {
				$lead  = $mm[1];
				$core  = $mm[2];
				$trail = $mm[3];
			}
			$repl = $lead . '<a href="#' . esc_attr( $wraps[ $i ][3] ) . '">' . $core . '</a>' . $trail;
			$html = substr( $html, 0, $wraps[ $i ][0] ) . $repl . substr( $html, $wraps[ $i ][1] );
		}
		return $html;
	}
	return null;
}

function sseo_toc_render_html( $headings, $opts = array() ) {
	if ( ! is_array( $headings ) || ! $headings ) {
		return '';
	}
	$title     = array_key_exists( 'title', $opts ) ? (string) $opts['title'] : __( 'Table of Contents', 'soradigital-seo-optimizer' );
	if ( 'Table of Contents' === $title ) {
		$title = __( 'Table of Contents', 'soradigital-seo-optimizer' );
	}
	$numbering = ! empty( $opts['numbering'] );
	$collapse  = ! empty( $opts['collapse'] );

	$base = 6;
	foreach ( $headings as $h ) {
		$base = min( $base, (int) $h['level'] );
	}

	$list       = '';
	$prev_depth = -1;
	$counters   = array();
	foreach ( $headings as $h ) {
		$depth = (int) $h['level'] - $base;
		if ( $depth > $prev_depth + 1 ) {
			$depth = $prev_depth + 1;
		}
		$counters = array_slice( $counters, 0, $depth + 1 );
		$counters[ $depth ] = isset( $counters[ $depth ] ) ? $counters[ $depth ] + 1 : 1;
		$label = (string) $h['text'];
		if ( $numbering ) {
			$label = implode( '.', $counters ) . '. ' . $label;
		}
		if ( $depth > $prev_depth ) {
			for ( $i = $prev_depth + 1; $i <= $depth; $i++ ) {
				$list .= '<ul>';
			}
		} elseif ( $depth === $prev_depth ) {
			$list .= '</li>';
		} else {
			$list .= '</li>';
			for ( $i = $depth + 1; $i <= $prev_depth; $i++ ) {
				$list .= '</ul></li>';
			}
		}
		$list .= '<li><a href="#' . esc_attr( (string) $h['id'] ) . '">' . esc_html( $label ) . '</a>';
		$prev_depth = $depth;
	}
	if ( $prev_depth >= 0 ) {
		$list .= '</li>';
		for ( $i = $prev_depth; $i > 0; $i-- ) {
			$list .= '</ul></li>';
		}
		$list .= '</ul>';
	}

	if ( $collapse ) {
		$summary = '' !== $title ? $title : __( 'Table of Contents', 'soradigital-seo-optimizer' );
		return '<nav class="sseo-toc"><details class="sseo-toc-details"><summary>' . esc_html( $summary ) . '</summary>' . $list . '</details></nav>';
	}
	$title_html = '' !== $title ? '<p class="sseo-toc-title">' . esc_html( $title ) . '</p>' : '';
	return '<nav class="sseo-toc">' . $title_html . $list . '</nav>';
}

function sseo_toc_block_elements() {
	return array(
		'address' => 1, 'article' => 1, 'aside' => 1, 'blockquote' => 1,
		'caption' => 1, 'colgroup' => 1, 'dd' => 1, 'details' => 1,
		'dialog' => 1, 'div' => 1, 'dl' => 1, 'dt' => 1, 'fieldset' => 1,
		'figcaption' => 1, 'figure' => 1, 'footer' => 1, 'form' => 1,
		'h1' => 1, 'h2' => 1, 'h3' => 1, 'h4' => 1, 'h5' => 1, 'h6' => 1,
		'header' => 1, 'hgroup' => 1, 'li' => 1, 'main' => 1, 'nav' => 1,
		'ol' => 1, 'p' => 1, 'pre' => 1, 'section' => 1, 'summary' => 1,
		'table' => 1, 'tbody' => 1, 'td' => 1, 'tfoot' => 1, 'th' => 1,
		'thead' => 1, 'tr' => 1, 'ul' => 1,
	);
}

function sseo_toc_top_ancestor_offset( $html, $heading_offset ) {
	$html           = (string) $html;
	$heading_offset = (int) $heading_offset;
	$blocks         = sseo_toc_block_elements();
	$void           = array( 'area' => 1, 'base' => 1, 'br' => 1, 'col' => 1, 'embed' => 1, 'hr' => 1, 'img' => 1, 'input' => 1, 'link' => 1, 'meta' => 1, 'param' => 1, 'source' => 1, 'track' => 1, 'wbr' => 1 );
	$raw            = array( 'script' => 1, 'style' => 1, 'textarea' => 1, 'title' => 1 );
	$pattern        = '/<!--.*?-->|<!\[CDATA\[.*?\]\]>|<![^>]*>|<\?.*?\?>|<(\/?)([a-zA-Z][a-zA-Z0-9-]*)\b([^>]*?)(\/?)>/s';
	if ( ! preg_match_all( $pattern, $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return $heading_offset;
	}
	$stack      = array();
	$skip_until = -1;
	foreach ( $matches as $m ) {
		$off = (int) $m[0][1];
		if ( $off >= $heading_offset ) {
			break;
		}
		if ( $off < $skip_until ) {
			continue;
		}
		if ( ! isset( $m[2] ) || ! isset( $m[2][1] ) || -1 === $m[2][1] || '' === $m[2][0] ) {
			continue;
		}
		$name    = strtolower( $m[2][0] );
		$closing = '/' === $m[1][0];
		if ( ! $closing && isset( $raw[ $name ] ) ) {
			if ( preg_match( '/<\/' . $name . '\s*>/i', $html, $cm, PREG_OFFSET_CAPTURE, $off + strlen( $m[0][0] ) ) ) {
				$skip_until = (int) $cm[0][1] + strlen( $cm[0][0] );
				if ( $skip_until > $heading_offset ) {
					return $heading_offset;
				}
				continue;
			}
			return $heading_offset;
		}
		if ( ! isset( $blocks[ $name ] ) || isset( $void[ $name ] ) ) {
			continue;
		}
		if ( $closing ) {
			$found = -1;
			for ( $i = count( $stack ) - 1; $i >= 0; $i-- ) {
				if ( $stack[ $i ]['name'] === $name ) {
					$found = $i;
					break;
				}
			}
			if ( -1 === $found ) {
				return $heading_offset;
			}
			array_splice( $stack, $found );
			continue;
		}
		if ( '/' === $m[4][0] ) {
			continue;
		}
		$stack[] = array( 'name' => $name, 'offset' => $off );
	}
	if ( ! $stack ) {
		return $heading_offset;
	}
	return $stack[0]['offset'];
}

function sseo_toc_insert( $content_html_with_ids, $toc_html, $position ) {
	$content = (string) $content_html_with_ids;
	if ( '' === (string) $toc_html ) {
		return $content;
	}
	if ( false !== strpos( $content, 'sseo-toc' ) || false !== strpos( $content, '[sora_toc' ) || false !== strpos( $content, '[sseo_toc' ) ) {
		return $content;
	}
	switch ( $position ) {
		case 'manual':
			return $content;
		case 'top':
			return $toc_html . $content;
		case 'after_paragraph':
			$pos = stripos( $content, '</p>' );
			if ( false === $pos ) {
				return $toc_html . $content;
			}
			$cut = $pos + 4;
			return substr( $content, 0, $cut ) . $toc_html . substr( $content, $cut );
		case 'before_heading':
		default:
			if ( preg_match( '/<h[1-6]\b/i', $content, $m, PREG_OFFSET_CAPTURE ) ) {
				$cut = sseo_toc_top_ancestor_offset( $content, (int) $m[0][1] );
				return substr( $content, 0, $cut ) . $toc_html . substr( $content, $cut );
			}
			return $toc_html . $content;
	}
}

/* WordPress layer: settings, state, content filter. */

function sseo_toc_resolve_options( $post = null ) {
	$s        = function_exists( 'sseo_settings' ) ? sseo_settings() : array();
	$enabled  = ! empty( $s['toc_enabled'] );
	$override = '';
	if ( $post && isset( $post->ID ) ) {
		$override = (string) get_post_meta( (int) $post->ID, '_sseo_toc', true );
	}
	if ( 'off' === $override ) {
		$enabled = false;
	} elseif ( 'on' === $override ) {
		$enabled = true;
	}
	$max_depth = isset( $s['toc_max_depth'] ) ? (int) $s['toc_max_depth'] : 2;
	if ( ! in_array( $max_depth, array( 2, 3 ), true ) ) {
		$max_depth = 2;
	}
	$position = isset( $s['toc_position'] ) ? (string) $s['toc_position'] : 'before_heading';
	if ( ! in_array( $position, array( 'top', 'before_heading', 'after_paragraph', 'manual' ), true ) ) {
		$position = 'before_heading';
	}
	$title = isset( $s['toc_title'] ) ? (string) $s['toc_title'] : __( 'Table of Contents', 'soradigital-seo-optimizer' );
	if ( $post && isset( $post->ID ) ) {
		$lang = '';
		if ( function_exists( 'pll_get_post_language' ) ) {
			$lang = (string) pll_get_post_language( (int) $post->ID );
		}
		if ( '' === $lang && function_exists( 'pll_current_language' ) ) {
			$lang = (string) pll_current_language();
		}
		if ( '' !== $lang ) {
			$title = sseo_toc_title_for_lang( $lang, $title );
		}
	}
	if ( '' === $title || 'Table of Contents' === $title ) {
		$title = __( 'Table of Contents', 'soradigital-seo-optimizer' );
	}
	return array(
		'enabled'   => $enabled,
		'title'     => $title,
		'max_depth' => $max_depth,
		'position'  => $position,
		'numbering' => ! empty( $s['toc_numbering'] ),
		'collapse'  => ! empty( $s['toc_collapse'] ),
	);
}

function sseo_toc_existing_sample( $limit = 10 ) {
	$posts    = get_posts(
		array(
			'post_type'      => get_post_types( array( 'public' => true ) ),
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) $limit ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	$contents = array();
	foreach ( (array) $posts as $p ) {
		$contents[] = isset( $p->post_content ) ? (string) $p->post_content : '';
	}
	return array(
		'scanned' => count( $contents ),
		'found'   => sseo_toc_count_existing( $contents ),
	);
}

function sseo_toc_state( $post_id, $set = null ) {
	if ( ! isset( $GLOBALS['sseo_toc_state'] ) || ! is_array( $GLOBALS['sseo_toc_state'] ) ) {
		$GLOBALS['sseo_toc_state'] = array();
	}
	if ( null !== $set ) {
		$GLOBALS['sseo_toc_state'][ (int) $post_id ] = $set;
	}
	return isset( $GLOBALS['sseo_toc_state'][ (int) $post_id ] ) ? $GLOBALS['sseo_toc_state'][ (int) $post_id ] : null;
}

function sseo_toc_context_ok() {
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return false;
	}
	if ( function_exists( 'is_feed' ) && is_feed() ) {
		return false;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}
	if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
		return false;
	}
	global $post;
	if ( ! $post || ! isset( $post->ID ) ) {
		return false;
	}
	$type = function_exists( 'get_post_type_object' ) ? get_post_type_object( $post->post_type ) : null;
	if ( ! $type || empty( $type->public ) ) {
		return false;
	}
	return true;
}

function sseo_toc_auto_excluded( $post ) {
	if ( ! $post || ! isset( $post->ID ) ) {
		return false;
	}
	$excluded = ( function_exists( 'is_front_page' ) && is_front_page() )
		|| ( function_exists( 'is_home' ) && is_home() )
		|| ( isset( $post->post_type ) && 'page' === $post->post_type );
	if ( ! $excluded ) {
		return false;
	}
	return 'on' !== (string) get_post_meta( (int) $post->ID, '_sseo_toc', true );
}

function sseo_toc_css() {
	return '.sseo-toc{border:1px solid #dcdcde;background:#f6f7f7;border-radius:4px;padding:16px 20px;margin:0 0 24px;max-width:640px;font-size:.9375rem}'
		. '.sseo-toc-title{font-weight:600;font-size:1rem;margin:0 0 8px}'
		. '.sseo-toc summary{font-weight:600;cursor:pointer}'
		. '.sseo-toc ul{list-style:none;margin:0;padding:0}'
		. '.sseo-toc ul ul{margin-left:18px}'
		. '.sseo-toc li{list-style:none;margin:0;padding:3px 0;line-height:1.3;border-bottom:1px solid #e8ebee}'
		. '.sseo-toc li::marker{content:none}'
		. '.sseo-toc li:last-child{border-bottom:0}'
		. '.sseo-toc ul ul a{font-size:.875rem}'
		. '.sseo-toc a{text-decoration:none;line-height:1.3}'
		. '.sseo-toc a:hover{text-decoration:underline}'
		. '.sseo-toc-block-placeholder{border:1px dashed #949494;background:#f6f7f7;padding:16px}';
}

function sseo_toc_enqueue_styles() {
	if ( ! function_exists( 'wp_register_style' ) ) {
		return;
	}
	wp_register_style( 'sseo-toc', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-toc' );
	wp_add_inline_style( 'sseo-toc', sseo_toc_css() );
}

add_filter( 'the_content', 'sseo_toc_prepare_content', 9 );
function sseo_toc_prepare_content( $content ) {
	if ( ! sseo_toc_context_ok() ) {
		return $content;
	}
	global $post;
	$post_id = (int) $post->ID;
	$opts    = sseo_toc_resolve_options( $post );
	if ( ! $opts['enabled'] ) {
		sseo_toc_state( $post_id, array( 'enabled' => false ) );
		return $content;
	}
	$manual = ( false !== strpos( (string) $content, '[sora_toc' ) )
		|| ( false !== strpos( (string) $content, '[sseo_toc' ) )
		|| ( false !== strpos( (string) $content, '<!-- wp:sora-seo/toc' ) );
	if ( ! $manual && sseo_toc_auto_excluded( $post ) ) {
		return $content;
	}
	if ( sseo_toc_detect_existing( (string) $content ) || sseo_toc_detect_link_toc( (string) $content, $opts['max_depth'] ) ) {
		sseo_toc_state( $post_id, array( 'enabled' => true, 'headings' => array(), 'toc_html' => '', 'manual' => true, 'rendered' => false, 'existing_toc' => true ) );
		return sseo_toc_add_heading_ids( (string) $content, 2, $opts['max_depth'], sseo_toc_stored_anchors( (string) $content ) );
	}
	$with_ids = sseo_toc_add_heading_ids( (string) $content, 2, $opts['max_depth'] );
	$migrated = sseo_toc_migrate_manual( $with_ids, $opts['max_depth'] );
	if ( null !== $migrated ) {
		sseo_toc_state( $post_id, array( 'enabled' => true, 'headings' => array(), 'toc_html' => '', 'manual' => true, 'rendered' => false, 'existing_toc' => true ) );
		return $migrated;
	}
	$headings = sseo_toc_parse_headings( (string) $content, 2, $opts['max_depth'] );
	if ( count( $headings ) < 2 ) {
		sseo_toc_state( $post_id, array( 'enabled' => true, 'headings' => $headings, 'toc_html' => '', 'manual' => $manual, 'rendered' => false ) );
		return $content;
	}
	$toc_html = sseo_toc_render_html( $headings, $opts );
	sseo_toc_state(
		$post_id,
		array(
			'enabled'  => true,
			'headings' => $headings,
			'toc_html' => $toc_html,
			'manual'   => $manual,
			'rendered' => false,
		)
	);
	sseo_toc_enqueue_styles();
	return $with_ids;
}

add_filter( 'the_content', 'sseo_toc_insert_content', 20 );
function sseo_toc_insert_content( $content ) {
	if ( ! sseo_toc_context_ok() ) {
		return $content;
	}
	global $post;
	$state = sseo_toc_state( (int) $post->ID );
	if ( ! $state || empty( $state['toc_html'] ) || ! empty( $state['manual'] ) ) {
		return $content;
	}
	$opts = sseo_toc_resolve_options( $post );
	return sseo_toc_insert( (string) $content, $state['toc_html'], $opts['position'] );
}

function sseo_toc_render_for_post( $post ) {
	if ( ! $post || ! isset( $post->ID ) ) {
		return '';
	}
	$opts = sseo_toc_resolve_options( $post );
	if ( ! $opts['enabled'] ) {
		return '';
	}
	$state = sseo_toc_state( (int) $post->ID );
	if ( $state && isset( $state['toc_html'] ) ) {
		if ( '' === $state['toc_html'] || ! empty( $state['rendered'] ) ) {
			return '';
		}
		$state['rendered'] = true;
		sseo_toc_state( (int) $post->ID, $state );
		sseo_toc_enqueue_styles();
		return $state['toc_html'];
	}
	$headings = sseo_toc_parse_headings( (string) $post->post_content, 2, $opts['max_depth'] );
	if ( count( $headings ) < 2 ) {
		return '';
	}
	sseo_toc_enqueue_styles();
	return sseo_toc_render_html( $headings, $opts );
}

/* Shortcode and Gutenberg block. */

add_shortcode( 'sora_toc', 'sseo_toc_shortcode_render' );
add_shortcode( 'sseo_toc', 'sseo_toc_shortcode_render' );
function sseo_toc_shortcode_render( $atts = array() ) {
	global $post;
	return sseo_toc_render_for_post( $post );
}

function sseo_toc_block_render( $attributes = array() ) {
	global $post;
	return sseo_toc_render_for_post( $post );
}

function sseo_toc_asset_url( $file ) {
	return plugin_dir_url( SSEO_DIR . 'soradigital-seo-optimizer.php' ) . 'assets/' . $file;
}

add_action( 'init', 'sseo_toc_init' );
function sseo_toc_init() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script( 'sseo-toc-block', sseo_toc_asset_url( 'toc-block.js' ), array( 'wp-blocks', 'wp-element' ), SSEO_VERSION, true );
	register_block_type(
		'sora-seo/toc',
		array(
			'editor_script'   => 'sseo-toc-block',
			'render_callback' => 'sseo_toc_block_render',
		)
	);
}

/* Classic editor: TinyMCE and QuickTags buttons. */

add_filter( 'mce_buttons', 'sseo_toc_mce_buttons' );
function sseo_toc_mce_buttons( $buttons ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $buttons;
	}
	if ( ! is_array( $buttons ) || in_array( 'sseo_toc', $buttons, true ) ) {
		return $buttons;
	}
	$pos = array_search( 'wp_more', $buttons, true );
	if ( false !== $pos ) {
		array_splice( $buttons, $pos + 1, 0, array( 'sseo_toc' ) );
	} else {
		$buttons[] = 'sseo_toc';
	}
	return $buttons;
}

add_filter( 'mce_external_plugins', 'sseo_toc_mce_plugins' );
function sseo_toc_mce_plugins( $plugins ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $plugins;
	}
	if ( ! is_array( $plugins ) ) {
		$plugins = array();
	}
	$plugins['sseo_toc'] = sseo_toc_asset_url( 'toc-tinymce.js' );
	return $plugins;
}

add_action( 'admin_enqueue_scripts', 'sseo_toc_admin_scripts' );
function sseo_toc_admin_scripts( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	wp_register_script( 'sseo-toc-admin', sseo_toc_asset_url( 'toc-admin.js' ), array( 'quicktags' ), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-toc-admin' );
}
