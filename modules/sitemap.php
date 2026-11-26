<?php
/** Sitemap module: sitemap index with per-type sub-sitemaps, plus image, video and news sitemaps. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_SITEMAP_PER_FILE', 1000 );

function sseo_filter_sitemap_items( $items, $limit = SSEO_SITEMAP_PER_FILE ) {
	$out = array();
	foreach ( $items as $item ) {
		if ( isset( $item['status'] ) && 'publish' !== $item['status'] ) {
			continue;
		}
		if ( ! empty( $item['noindex'] ) ) {
			continue;
		}
		if ( empty( $item['loc'] ) ) {
			continue;
		}
		$entry = array(
			'loc'     => $item['loc'],
			'lastmod' => isset( $item['lastmod'] ) ? $item['lastmod'] : '',
		);
		if ( isset( $item['images'] ) && is_array( $item['images'] ) ) {
			$images = array();
			foreach ( $item['images'] as $img ) {
				if ( is_array( $img ) && ! empty( $img['loc'] ) ) {
					$images[] = array(
						'loc'   => (string) $img['loc'],
						'title' => isset( $img['title'] ) ? (string) $img['title'] : '',
					);
				}
			}
			if ( $images ) {
				$entry['images'] = $images;
			}
		}
		$out[] = $entry;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

function sseo_sitemap_resolve_image_url( $src, $base_url ) {
	$src = trim( (string) $src );
	if ( '' === $src || 0 === stripos( $src, 'data:' ) || '#' === $src[0] ) {
		return '';
	}
	if ( 1 === preg_match( '#^https?://#i', $src ) ) {
		return $src;
	}
	$base = parse_url( (string) $base_url );
	if ( ! $base || empty( $base['host'] ) ) {
		return '';
	}
	$scheme = isset( $base['scheme'] ) && in_array( strtolower( (string) $base['scheme'] ), array( 'http', 'https' ), true ) ? strtolower( (string) $base['scheme'] ) : 'https';
	$origin = $scheme . '://' . $base['host'] . ( isset( $base['port'] ) ? ':' . $base['port'] : '' );
	if ( 0 === strpos( $src, '//' ) ) {
		return $scheme . ':' . $src;
	}
	if ( 0 === strpos( $src, '/' ) ) {
		return $origin . $src;
	}
	$dir = isset( $base['path'] ) ? (string) $base['path'] : '/';
	if ( '' === $dir || '/' !== substr( $dir, -1 ) ) {
		$slash = strrpos( $dir, '/' );
		$dir   = false === $slash ? '/' : substr( $dir, 0, $slash + 1 );
	}
	return $origin . $dir . $src;
}

function sseo_sitemap_img_attr( $tag, $name ) {
	if ( 1 === preg_match( '/\b' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))/i', (string) $tag, $m ) ) {
		for ( $i = 1; $i <= 3; $i++ ) {
			if ( isset( $m[ $i ] ) && '' !== $m[ $i ] ) {
				return html_entity_decode( $m[ $i ], ENT_QUOTES, 'UTF-8' );
			}
		}
	}
	return '';
}

function sseo_sitemap_collect_images( $html, $featured_url = null, $cap = 20, $base_url = '', $featured_title = '' ) {
	$cap  = max( 1, (int) $cap );
	$out  = array();
	$seen = array();
	$push = function ( $url, $title ) use ( &$out, &$seen, $cap ) {
		if ( '' === $url || isset( $seen[ $url ] ) || count( $out ) >= $cap ) {
			return;
		}
		$seen[ $url ] = true;
		$out[]        = array( 'loc' => $url, 'title' => trim( (string) $title ) );
	};

	if ( null !== $featured_url && '' !== trim( (string) $featured_url ) ) {
		$push( sseo_sitemap_resolve_image_url( (string) $featured_url, $base_url ), $featured_title );
	}
	if ( preg_match_all( '/<img\b[^>]*>/i', (string) $html, $tags ) ) {
		foreach ( $tags[0] as $tag ) {
			if ( count( $out ) >= $cap ) {
				break;
			}
			$src = sseo_sitemap_img_attr( $tag, 'src' );
			if ( '' === $src ) {
				continue;
			}
			$title = sseo_sitemap_img_attr( $tag, 'alt' );
			if ( '' === trim( $title ) ) {
				$title = sseo_sitemap_img_attr( $tag, 'title' );
			}
			$push( sseo_sitemap_resolve_image_url( $src, $base_url ), $title );
		}
	}
	return $out;
}

function sseo_sitemap_index_xml( $entries ) {
	$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	$xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ( $entries as $e ) {
		$xml .= "\t<sitemap>\n\t\t<loc>" . esc_xml( $e['loc'] ) . "</loc>\n";
		if ( ! empty( $e['lastmod'] ) ) {
			$xml .= "\t\t<lastmod>" . esc_xml( $e['lastmod'] ) . "</lastmod>\n";
		}
		$xml .= "\t</sitemap>\n";
	}
	$xml .= '</sitemapindex>' . "\n";
	return $xml;
}

function sseo_sitemap_urlset_xml( $items ) {
	$has_images = false;
	foreach ( $items as $item ) {
		if ( ! empty( $item['images'] ) ) {
			$has_images = true;
			break;
		}
	}
	$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"';
	if ( $has_images ) {
		$xml .= ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"';
	}
	$xml .= '>' . "\n";
	foreach ( $items as $item ) {
		$xml .= "\t<url>\n\t\t<loc>" . esc_xml( $item['loc'] ) . "</loc>\n";
		if ( ! empty( $item['lastmod'] ) ) {
			$xml .= "\t\t<lastmod>" . esc_xml( $item['lastmod'] ) . "</lastmod>\n";
		}
		if ( ! empty( $item['images'] ) && is_array( $item['images'] ) ) {
			foreach ( $item['images'] as $img ) {
				if ( ! is_array( $img ) || empty( $img['loc'] ) ) {
					continue;
				}
				$xml .= "\t\t<image:image>\n\t\t\t<image:loc>" . esc_xml( $img['loc'] ) . "</image:loc>\n";
				if ( ! empty( $img['title'] ) ) {
					$xml .= "\t\t\t<image:title>" . esc_xml( $img['title'] ) . "</image:title>\n";
				}
				$xml .= "\t\t</image:image>\n";
			}
		}
		$xml .= "\t</url>\n";
	}
	$xml .= '</urlset>' . "\n";
	return $xml;
}

/* Video and news sitemaps. */

function sseo_sitemap_extract_videos( $html ) {
	$html  = (string) $html;
	$found = array();
	$patterns = array(
		'youtube' => array(
			'#youtube\.com/watch\?[^\s"\'<>]*\bv=([A-Za-z0-9_-]{11})#i',
			'#youtu\.be/([A-Za-z0-9_-]{11})#i',
			'#youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})#i',
			'#youtube\.com/shorts/([A-Za-z0-9_-]{11})#i',
		),
		'vimeo'   => array(
			'#player\.vimeo\.com/video/(\d+)#i',
			'#vimeo\.com/video/(\d+)#i',
			'#(?<!player\.)vimeo\.com/(\d+)(?![0-9])#i',
		),
	);
	foreach ( $patterns as $provider => $provider_patterns ) {
		foreach ( $provider_patterns as $pattern ) {
			if ( ! preg_match_all( $pattern, $html, $m, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $m[1] as $i => $cap ) {
				$id        = $cap[0];
				$embed_url = 'youtube' === $provider
					? 'https://www.youtube.com/embed/' . $id
					: 'https://player.vimeo.com/video/' . $id;
				$found[]   = array(
					'pos'   => $m[0][ $i ][1],
					'video' => array( 'provider' => $provider, 'id' => $id, 'embed_url' => $embed_url ),
				);
			}
		}
	}
	if ( preg_match_all( '#<video\b[^>]*>.*?</video\s*>|<video\b[^>]*/?>#is', $html, $blocks, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $blocks[0] as $block ) {
			$markup = $block[0];
			$src    = '';
			if ( 1 === preg_match( '#<video\b[^>]*>#i', $markup, $tag_match ) ) {
				$src = sseo_sitemap_img_attr( $tag_match[0], 'src' );
			}
			if ( '' === $src && 1 === preg_match( '#<source\b[^>]*>#i', $markup, $source_match ) ) {
				$src = sseo_sitemap_img_attr( $source_match[0], 'src' );
			}
			$src = trim( $src );
			if ( '' === $src ) {
				continue;
			}
			$found[] = array(
				'pos'   => $block[1],
				'video' => array( 'provider' => 'file', 'id' => $src, 'embed_url' => $src ),
			);
		}
	}
	usort(
		$found,
		function ( $a, $b ) {
			return $a['pos'] <=> $b['pos'];
		}
	);
	$out  = array();
	$seen = array();
	foreach ( $found as $item ) {
		$k = $item['video']['provider'] . '|' . $item['video']['id'];
		if ( isset( $seen[ $k ] ) ) {
			continue;
		}
		$seen[ $k ] = true;
		$out[]      = $item['video'];
	}
	return $out;
}

function sseo_sitemap_youtube_thumbnail( $id ) {
	return 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
}

function sseo_sitemap_video_entry( $video, $page ) {
	if ( ! is_array( $video ) || empty( $video['provider'] ) || empty( $video['embed_url'] ) ) {
		return null;
	}
	$page  = is_array( $page ) ? $page : array();
	$title = isset( $page['title'] ) ? trim( (string) $page['title'] ) : '';
	$desc  = isset( $page['description'] ) ? trim( (string) $page['description'] ) : '';
	if ( '' === $desc ) {
		$desc = $title;
	}
	if ( function_exists( 'mb_substr' ) ) {
		$desc = mb_substr( $desc, 0, 2048, 'UTF-8' );
	} else {
		$desc = substr( $desc, 0, 2048 );
	}
	$thumb = '';
	if ( 'youtube' === $video['provider'] && ! empty( $video['id'] ) ) {
		$thumb = sseo_sitemap_youtube_thumbnail( $video['id'] );
	}
	if ( '' === $thumb && ! empty( $page['thumbnail'] ) ) {
		$thumb = trim( (string) $page['thumbnail'] );
	}
	if ( '' === $thumb || '' === $title ) {
		return null;
	}
	$entry = array(
		'thumbnail_loc' => $thumb,
		'title'         => $title,
		'description'   => $desc,
	);
	if ( 'file' === $video['provider'] ) {
		$entry['content_loc'] = (string) $video['embed_url'];
	} else {
		$entry['player_loc'] = (string) $video['embed_url'];
	}
	return $entry;
}

function sseo_sitemap_video_xml( $posts ) {
	$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
	foreach ( (array) $posts as $post ) {
		if ( ! is_array( $post ) || empty( $post['loc'] ) || empty( $post['videos'] ) || ! is_array( $post['videos'] ) ) {
			continue;
		}
		$xml .= "\t<url>\n\t\t<loc>" . esc_xml( $post['loc'] ) . "</loc>\n";
		foreach ( $post['videos'] as $v ) {
			if ( ! is_array( $v ) || empty( $v['thumbnail_loc'] ) || empty( $v['title'] ) ) {
				continue;
			}
			$xml .= "\t\t<video:video>\n";
			$xml .= "\t\t\t<video:thumbnail_loc>" . esc_xml( $v['thumbnail_loc'] ) . "</video:thumbnail_loc>\n";
			$xml .= "\t\t\t<video:title>" . esc_xml( $v['title'] ) . "</video:title>\n";
			if ( ! empty( $v['description'] ) ) {
				$xml .= "\t\t\t<video:description>" . esc_xml( $v['description'] ) . "</video:description>\n";
			}
			if ( ! empty( $v['player_loc'] ) ) {
				$xml .= "\t\t\t<video:player_loc>" . esc_xml( $v['player_loc'] ) . "</video:player_loc>\n";
			}
			if ( ! empty( $v['content_loc'] ) ) {
				$xml .= "\t\t\t<video:content_loc>" . esc_xml( $v['content_loc'] ) . "</video:content_loc>\n";
			}
			$xml .= "\t\t</video:video>\n";
		}
		$xml .= "\t</url>\n";
	}
	$xml .= '</urlset>' . "\n";
	return $xml;
}

function sseo_sitemap_news_language( $locale ) {
	$primary = strtolower( (string) strtok( str_replace( '_', '-', (string) $locale ), '-' ) );
	return '' !== $primary ? $primary : 'en';
}

function sseo_sitemap_filter_news_items( $items, $now_ts, $limit = 1000 ) {
	$window = 48 * HOUR_IN_SECONDS;
	$out    = array();
	if ( is_array( $items ) ) {
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['loc'] ) || ! isset( $item['ts'] ) ) {
				continue;
			}
			$ts = (int) $item['ts'];
			if ( $ts > (int) $now_ts || $ts < (int) $now_ts - $window ) {
				continue;
			}
			$out[] = $item;
		}
	}
	usort(
		$out,
		function ( $a, $b ) {
			return (int) $b['ts'] <=> (int) $a['ts'];
		}
	);
	return array_slice( $out, 0, max( 1, (int) $limit ) );
}

function sseo_sitemap_news_xml( $items, $publication_name, $language ) {
	$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
	foreach ( (array) $items as $item ) {
		if ( ! is_array( $item ) || empty( $item['loc'] ) ) {
			continue;
		}
		$xml .= "\t<url>\n\t\t<loc>" . esc_xml( $item['loc'] ) . "</loc>\n";
		$xml .= "\t\t<news:news>\n\t\t\t<news:publication>\n";
		$xml .= "\t\t\t\t<news:name>" . esc_xml( (string) $publication_name ) . "</news:name>\n";
		$xml .= "\t\t\t\t<news:language>" . esc_xml( (string) $language ) . "</news:language>\n";
		$xml .= "\t\t\t</news:publication>\n";
		if ( ! empty( $item['date'] ) ) {
			$xml .= "\t\t\t<news:publication_date>" . esc_xml( (string) $item['date'] ) . "</news:publication_date>\n";
		}
		$xml .= "\t\t\t<news:title>" . esc_xml( isset( $item['title'] ) ? (string) $item['title'] : '' ) . "</news:title>\n";
		$xml .= "\t\t</news:news>\n\t</url>\n";
	}
	$xml .= '</urlset>' . "\n";
	return $xml;
}

function sseo_sitemap_index_extra_entries( $video_count, $news_lastmod = '' ) {
	$entries = array();
	if ( (int) $video_count > 0 ) {
		$entries[] = array( 'loc' => home_url( '/sitemap-video.xml' ), 'lastmod' => '' );
	}
	$entries[] = array( 'loc' => home_url( '/sitemap-news.xml' ), 'lastmod' => (string) $news_lastmod );
	return $entries;
}

/** Filters the extra index entries by the video/news sitemap toggles; a missing toggle counts as enabled. */
function sseo_sitemap_index_extra_entries_for( $video_count, $news_lastmod, $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$out      = array();
	foreach ( sseo_sitemap_index_extra_entries( $video_count, $news_lastmod ) as $entry ) {
		if ( false !== strpos( (string) $entry['loc'], '/sitemap-video.xml' ) && isset( $settings['sitemap_video'] ) && empty( $settings['sitemap_video'] ) ) {
			continue;
		}
		if ( false !== strpos( (string) $entry['loc'], '/sitemap-news.xml' ) && isset( $settings['sitemap_news'] ) && empty( $settings['sitemap_news'] ) ) {
			continue;
		}
		$out[] = $entry;
	}
	return $out;
}

/* URL collection from WordPress. */

function sseo_sitemap_query_args( $base, $polylang_active ) {
	$args = is_array( $base ) ? $base : array();
	if ( $polylang_active ) {
		$args['lang'] = '';
	}
	return $args;
}

function sseo_sitemap_polylang_active() {
	return class_exists( 'Polylang' )
		|| function_exists( 'pll_current_language' )
		|| function_exists( 'pll_languages_list' )
		|| function_exists( 'pll_the_languages' );
}

function sseo_sitemap_post_items( $post_type ) {
	$ids = get_posts(
		sseo_sitemap_query_args(
			array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			),
			sseo_sitemap_polylang_active()
		)
	);
	$settings      = sseo_settings();
	$with_images   = ! empty( $settings['sitemap_images'] );
	$items = array();
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post || '' !== (string) $post->post_password ) {
			continue;
		}
		$robots = sseo_parse_robots( (string) get_post_meta( $id, '_sseo_robots', true ) );
		$item   = array(
			'loc'     => get_permalink( $id ),
			'lastmod' => get_post_modified_time( 'c', true, $post ),
			'status'  => 'publish',
			'noindex' => in_array( 'noindex', $robots, true ),
		);
		if ( $with_images ) {
			$featured       = get_the_post_thumbnail_url( $id, 'full' );
			$featured_title = '';
			$thumb_id       = get_post_thumbnail_id( $id );
			if ( $thumb_id ) {
				$featured_title = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
			}
			$images = sseo_sitemap_collect_images( (string) $post->post_content, $featured ? (string) $featured : null, 20, home_url( '/' ), $featured_title );
			if ( $images ) {
				$item['images'] = $images;
			}
		}
		$items[] = $item;
	}
	return $items;
}

function sseo_sitemap_term_items( $taxonomy ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'number'     => 0,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$items = array();
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		$items[] = array(
			'loc'     => $link,
			'lastmod' => '',
			'status'  => 'publish',
			'noindex' => false,
		);
	}
	return $items;
}

function sseo_sitemap_video_items() {
	$items = array();
	foreach ( get_post_types( array( 'public' => true ), 'names' ) as $pt ) {
		if ( 'attachment' === $pt ) {
			continue;
		}
		$ids = get_posts(
			sseo_sitemap_query_args(
				array(
					'post_type'      => $pt,
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'orderby'        => 'date',
					'order'          => 'DESC',
					'no_found_rows'  => true,
				),
				sseo_sitemap_polylang_active()
			)
		);
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || '' !== (string) $post->post_password ) {
				continue;
			}
			$robots = sseo_parse_robots( (string) get_post_meta( $id, '_sseo_robots', true ) );
			if ( in_array( 'noindex', $robots, true ) ) {
				continue;
			}
			$videos = sseo_sitemap_extract_videos( (string) $post->post_content );
			if ( ! $videos ) {
				continue;
			}
			$desc = (string) get_post_meta( $id, '_sseo_desc', true );
			if ( '' === trim( $desc ) ) {
				$desc = (string) $post->post_excerpt;
			}
			$page = array(
				'title'       => get_the_title( $id ),
				'description' => $desc,
				'thumbnail'   => (string) ( get_the_post_thumbnail_url( $id, 'full' ) ?: '' ),
			);
			$entries = array();
			foreach ( $videos as $video ) {
				$entry = sseo_sitemap_video_entry( $video, $page );
				if ( $entry ) {
					$entries[] = $entry;
				}
			}
			if ( $entries ) {
				$items[] = array( 'loc' => get_permalink( $id ), 'videos' => $entries );
			}
		}
	}
	return $items;
}

function sseo_sitemap_news_items() {
	$ids = get_posts(
		sseo_sitemap_query_args(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 1000,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			),
			sseo_sitemap_polylang_active()
		)
	);
	$raw = array();
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post || '' !== (string) $post->post_password ) {
			continue;
		}
		$robots = sseo_parse_robots( (string) get_post_meta( $id, '_sseo_robots', true ) );
		if ( in_array( 'noindex', $robots, true ) ) {
			continue;
		}
		$raw[] = array(
			'loc'   => get_permalink( $id ),
			'title' => get_the_title( $id ),
			'date'  => get_post_time( 'c', true, $post ),
			'ts'    => (int) get_post_time( 'U', true, $post ),
		);
	}
	return sseo_sitemap_filter_news_items( $raw, time() );
}

function sseo_sitemap_groups() {
	$groups = array();
	foreach ( get_post_types( array( 'public' => true ), 'names' ) as $pt ) {
		if ( 'attachment' === $pt ) {
			continue;
		}
		$items = sseo_sitemap_post_items( $pt );
		if ( $items ) {
			$groups[] = array( 'kind' => 'post', 'name' => $pt, 'items' => $items );
		}
	}
	foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $tax ) {
		if ( 'post_format' === $tax ) {
			continue;
		}
		$items = sseo_sitemap_term_items( $tax );
		if ( $items ) {
			$groups[] = array( 'kind' => 'tax', 'name' => $tax, 'items' => $items );
		}
	}
	return $groups;
}

function sseo_sitemap_file_url( $kind, $name, $page ) {
	return home_url( '/sseo-sitemap-' . $kind . '-' . $name . '-' . $page . '.xml' );
}

/* Routing and serving. */

add_action( 'init', 'sseo_sitemap_rewrite' );
function sseo_sitemap_rewrite() {
	add_rewrite_rule( '^sitemap\.xml$', 'index.php?sseo_sitemap=index', 'top' );
	add_rewrite_rule( '^sitemap-video\.xml$', 'index.php?sseo_sitemap=video', 'top' );
	add_rewrite_rule( '^sitemap-news\.xml$', 'index.php?sseo_sitemap=news', 'top' );
	add_rewrite_rule( '^sseo-sitemap-(post|tax)-([a-z0-9_-]+)-([0-9]+)\.xml$', 'index.php?sseo_sitemap=sub&sseo_kind=$matches[1]&sseo_name=$matches[2]&sseo_page=$matches[3]', 'top' );
}

add_filter( 'query_vars', 'sseo_sitemap_query_vars' );
function sseo_sitemap_query_vars( $vars ) {
	$vars[] = 'sseo_sitemap';
	$vars[] = 'sseo_kind';
	$vars[] = 'sseo_name';
	$vars[] = 'sseo_page';
	return $vars;
}

add_action( 'template_redirect', 'sseo_sitemap_serve', 0 );
function sseo_sitemap_serve() {
	$which = get_query_var( 'sseo_sitemap' );
	if ( '' === (string) $which ) {
		return;
	}
	if ( ! sseo_head_enabled() ) {
		return;
	}
	$settings = sseo_settings();
	$video_on = ! isset( $settings['sitemap_video'] ) || ! empty( $settings['sitemap_video'] );
	$news_on  = ! isset( $settings['sitemap_news'] ) || ! empty( $settings['sitemap_news'] );
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow' );

	if ( 'index' === $which ) {
		$entries = array();
		foreach ( sseo_sitemap_groups() as $g ) {
			$pages = (int) ceil( count( $g['items'] ) / SSEO_SITEMAP_PER_FILE );
			for ( $p = 1; $p <= $pages; $p++ ) {
				$last = end( $g['items'] );
				$entries[] = array(
					'loc'     => sseo_sitemap_file_url( $g['kind'], $g['name'], $p ),
					'lastmod' => $last ? $last['lastmod'] : '',
				);
			}
		}
		$video_items  = $video_on ? sseo_sitemap_video_items() : array();
		$news_items   = $news_on ? sseo_sitemap_news_items() : array();
		$news_lastmod = $news_items ? (string) $news_items[0]['date'] : '';
		foreach ( sseo_sitemap_index_extra_entries_for( count( $video_items ), $news_lastmod, $settings ) as $extra_entry ) {
			$entries[] = $extra_entry;
		}
		echo sseo_sitemap_index_xml( $entries ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	if ( 'video' === $which ) {
		echo sseo_sitemap_video_xml( $video_on ? sseo_sitemap_video_items() : array() ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	if ( 'news' === $which ) {
		echo sseo_sitemap_news_xml( $news_on ? sseo_sitemap_news_items() : array(), get_bloginfo( 'name' ), sseo_sitemap_news_language( get_locale() ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	if ( 'sub' === $which ) {
		$kind = sanitize_key( get_query_var( 'sseo_kind' ) );
		$name = sanitize_key( get_query_var( 'sseo_name' ) );
		$page = max( 1, (int) get_query_var( 'sseo_page' ) );
		$items = array();
		foreach ( sseo_sitemap_groups() as $g ) {
			if ( $g['kind'] === $kind && $g['name'] === $name ) {
				$items = $g['items'];
				break;
			}
		}
		$filtered = sseo_filter_sitemap_items( $items, PHP_INT_MAX );
		$chunk    = array_slice( $filtered, ( $page - 1 ) * SSEO_SITEMAP_PER_FILE, SSEO_SITEMAP_PER_FILE );
		echo sseo_sitemap_urlset_xml( $chunk ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}

/* Core WordPress sitemap handling. */

function sseo_core_sitemap_redirect_target( $path, $disable_core ) {
	if ( ! $disable_core ) {
		return null;
	}
	$path = (string) $path;
	$qpos = strpos( $path, '?' );
	if ( false !== $qpos ) {
		$path = substr( $path, 0, $qpos );
	}
	$base = basename( trim( $path ) );
	if ( 'sitemap.xml' === $base ) {
		return null;
	}
	if ( 1 === preg_match( '/^wp-sitemap(-[a-z0-9_-]+)?\.xml$/', $base ) ) {
		return home_url( '/sitemap.xml' );
	}
	return null;
}

add_filter( 'wp_sitemaps_enabled', 'sseo_maybe_disable_core_sitemaps' );
function sseo_maybe_disable_core_sitemaps( $enabled ) {
	if ( ! $enabled ) {
		return $enabled;
	}
	$settings = sseo_settings();
	if ( ! empty( $settings['sitemap_disable_core'] ) && sseo_head_enabled() ) {
		return false;
	}
	return $enabled;
}

add_action( 'template_redirect', 'sseo_redirect_core_sitemap', 0 );
function sseo_redirect_core_sitemap() {
	if ( ! sseo_head_enabled() ) {
		return;
	}
	$settings = sseo_settings();
	$uri      = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path     = (string) parse_url( $uri, PHP_URL_PATH );
	$target   = sseo_core_sitemap_redirect_target( $path, ! empty( $settings['sitemap_disable_core'] ) );
	if ( null === $target ) {
		return;
	}
	wp_redirect( $target, 301 ); // phpcs:ignore WordPress.Security.SafeRedirect
	exit;
}

add_filter( 'robots_txt', 'sseo_sitemap_robots_txt', 10, 2 );
function sseo_sitemap_robots_txt( $output, $public ) {
	if ( $public && sseo_head_enabled() ) {
		$output .= 'Sitemap: ' . home_url( '/sitemap.xml' ) . "\n";
	}
	return $output;
}
