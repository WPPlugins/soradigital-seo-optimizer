<?php
/** Meta module: variable templates, per-post meta box and head output. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Template rendering. */

function sseo_render_template( $template, $vars ) {
	$map = array();
	foreach ( $vars as $key => $value ) {
		$map[ '%' . $key . '%' ] = (string) $value;
	}
	$out = strtr( (string) $template, $map );
	$out = preg_replace( '/[ \t]{2,}/', ' ', $out );
	return trim( $out );
}

function sseo_trim_text( $text, $max = 160 ) {
	$text = trim( preg_replace( '/\s+/', ' ', (string) $text ) );
	if ( strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = substr( $text, 0, $max );
	$pos = strrpos( $cut, ' ' );
	if ( $pos > 40 ) {
		$cut = substr( $cut, 0, $pos );
	}
	return rtrim( $cut, " \t.,;:" );
}

function sseo_parse_robots( $raw ) {
	$allowed = array( 'noindex', 'nofollow', 'noarchive', 'nosnippet', 'noimageindex' );
	$flags   = array();
	foreach ( explode( ',', (string) $raw ) as $piece ) {
		$piece = strtolower( trim( $piece ) );
		if ( in_array( $piece, $allowed, true ) ) {
			$flags[] = $piece;
		}
	}
	return array_values( array_unique( $flags ) );
}

/** Builds the robots meta string from a validated flag list. */
function sseo_robots_string( $flags ) {
	$flags  = is_array( $flags ) ? $flags : array();
	$robots = in_array( 'noindex', $flags, true ) ? 'noindex' : 'index';
	$robots .= in_array( 'nofollow', $flags, true ) ? ', nofollow' : ', follow';
	foreach ( array( 'noarchive', 'nosnippet', 'noimageindex' ) as $extra ) {
		if ( in_array( $extra, $flags, true ) ) {
			$robots .= ', ' . $extra;
		}
	}
	return $robots;
}

/** Forces noindex/nofollow into a robots string when the site discourages search engines. */
function sseo_robots_apply_visibility( $robots, $blog_public ) {
	if ( ! empty( $blog_public ) ) {
		return (string) $robots;
	}
	$keep = array();
	foreach ( explode( ',', (string) $robots ) as $piece ) {
		$piece = trim( $piece );
		if ( '' === $piece || in_array( strtolower( $piece ), array( 'index', 'follow', 'noindex', 'nofollow' ), true ) ) {
			continue;
		}
		$keep[] = $piece;
	}
	return implode( ', ', array_merge( array( 'noindex', 'nofollow' ), $keep ) );
}

/** Builds the advanced robots suffix (max-snippet, max-video-preview, max-image-preview). */
function sseo_robots_advanced_string( $settings, $meta = array() ) {
	$settings = is_array( $settings ) ? $settings : array();
	$meta     = is_array( $meta ) ? $meta : array();
	$parts    = array();
	foreach ( array( 'robots_max_snippet' => 'max-snippet', 'robots_max_video_preview' => 'max-video-preview' ) as $key => $directive ) {
		$value = isset( $settings[ $key ] ) ? $settings[ $key ] : -1;
		if ( isset( $meta[ $key ] ) && '' !== trim( (string) $meta[ $key ] ) ) {
			$value = $meta[ $key ];
		}
		if ( ! is_numeric( $value ) ) {
			continue;
		}
		$value = max( -1, (int) $value );
		if ( $value >= 0 ) {
			$parts[] = $directive . ':' . $value;
		}
	}
	$image = isset( $settings['robots_max_image_preview'] ) ? (string) $settings['robots_max_image_preview'] : '';
	if ( isset( $meta['robots_max_image_preview'] ) && '' !== trim( (string) $meta['robots_max_image_preview'] ) ) {
		$image = (string) $meta['robots_max_image_preview'];
	}
	$image = strtolower( trim( $image ) );
	if ( in_array( $image, array( 'none', 'standard', 'large' ), true ) ) {
		$parts[] = 'max-image-preview:' . $image;
	}
	return $parts ? ', ' . implode( ', ', $parts ) : '';
}

/** Resolves the robots flags for an archive context from settings and per-term overrides. */
function sseo_archive_robots_flags( $ctx, $settings, $overrides = array() ) {
	$context = isset( $ctx['context'] ) ? (string) $ctx['context'] : '';
	$flags   = array();
	if ( 'archive_term' === $context ) {
		$tax_slug = isset( $ctx['taxonomy_slug'] ) ? (string) $ctx['taxonomy_slug'] : '';
		$tax_map  = isset( $settings['tax_robots'] ) && is_array( $settings['tax_robots'] ) ? $settings['tax_robots'] : array();
		if ( '' !== $tax_slug && isset( $tax_map[ $tax_slug ] ) ) {
			$flags = sseo_parse_robots( (string) $tax_map[ $tax_slug ] );
		}
	} elseif ( 'author' === $context ) {
		$flags = sseo_parse_robots( isset( $settings['author_robots'] ) ? (string) $settings['author_robots'] : '' );
	}
	if ( ! empty( $overrides['noindex'] ) && ! in_array( 'noindex', $flags, true ) ) {
		$flags[] = 'noindex';
	}
	$paged = isset( $ctx['paged'] ) ? max( 1, (int) $ctx['paged'] ) : 1;
	if ( $paged > 1 && ! empty( $settings['noindex_subpages'] ) && ! in_array( 'noindex', $flags, true ) ) {
		$flags[] = 'noindex';
	}
	return $flags;
}

function sseo_normalize_canonical_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	$parts = parse_url( $url );
	if ( false === $parts ) {
		return $url;
	}
	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	if ( '' === $path ) {
		$path = '/';
	} elseif ( '/' !== substr( $path, -1 ) ) {
		$basename = basename( $path );
		if ( false === strpos( $basename, '.' ) ) {
			$path .= '/';
		}
	}

	$out = '';
	if ( isset( $parts['scheme'] ) ) {
		$out .= $parts['scheme'] . '://';
	}
	if ( isset( $parts['user'] ) ) {
		$out .= $parts['user'];
		if ( isset( $parts['pass'] ) ) {
			$out .= ':' . $parts['pass'];
		}
		$out .= '@';
	}
	if ( isset( $parts['host'] ) ) {
		$out .= $parts['host'];
	}
	if ( isset( $parts['port'] ) ) {
		$out .= ':' . $parts['port'];
	}
	$out .= $path;
	if ( isset( $parts['query'] ) ) {
		$out .= '?' . $parts['query'];
	}
	if ( isset( $parts['fragment'] ) ) {
		$out .= '#' . $parts['fragment'];
	}
	return $out;
}

function sseo_suppress_core_canonical() {
	remove_action( 'wp_head', 'rel_canonical' );
}

add_action( 'wp_head', 'sseo_maybe_suppress_core_robots', 0 );
/** Drops the core robots tag on pages where this plugin prints its own, so only one tag appears. */
function sseo_maybe_suppress_core_robots() {
	if ( ! sseo_head_enabled() ) {
		return;
	}
	if ( null !== sseo_current_singular_context() || null !== sseo_current_archive_data() ) {
		remove_action( 'wp_head', 'wp_robots' );
	}
}

function sseo_build_meta( $ctx ) {
	$settings = $ctx['settings'];
	$meta     = isset( $ctx['meta'] ) ? $ctx['meta'] : array();
	$excerpt  = '' !== trim( (string) $ctx['excerpt'] ) ? $ctx['excerpt'] : sseo_trim_text( $ctx['content_text'], 300 );

	$vars = array(
		'title'    => $ctx['post_title'],
		'sitename' => $ctx['sitename'],
		'site'     => $ctx['sitename'],
		'tagline'  => isset( $ctx['tagline'] ) ? $ctx['tagline'] : '',
		'sitedesc' => isset( $ctx['tagline'] ) ? $ctx['tagline'] : '',
		'sep'      => $settings['title_separator'],
		'excerpt'  => $excerpt,
		'category' => ! empty( $ctx['categories'] ) ? $ctx['categories'][0] : '',
		'tag'      => ! empty( $ctx['tags'] ) ? $ctx['tags'][0] : '',
		'author'   => $ctx['author'],
		'name'     => $ctx['author'],
		'date'     => $ctx['date'],
		'currentyear' => date( 'Y' ),
		'page'     => ( isset( $ctx['paged'] ) && (int) $ctx['paged'] > 1 ) ? sprintf( __( 'Page %d', 'soradigital-seo-optimizer' ), (int) $ctx['paged'] ) : '',
	);

	if ( ! empty( $meta['title'] ) ) {
		$title = sseo_render_template( $meta['title'], $vars );
	} else {
		$title = sseo_render_template( sseo_template_for( $settings, $ctx['post_type'], 'title' ), $vars );
	}

	if ( ! empty( $meta['desc'] ) ) {
		$desc = sseo_render_template( $meta['desc'], $vars );
	} else {
		$desc = sseo_render_template( sseo_template_for( $settings, $ctx['post_type'], 'desc' ), $vars );
		if ( '' === trim( $desc ) ) {
			$desc = sseo_trim_text( $ctx['content_text'], 160 );
		}
	}
	$desc = sseo_trim_text( $desc, 320 );

	$canonical = sseo_normalize_canonical_url( ! empty( $meta['canonical'] ) ? $meta['canonical'] : $ctx['permalink'] );

	$flags = sseo_parse_robots( isset( $meta['robots'] ) ? $meta['robots'] : '' );
	$noindex_password = ! isset( $settings['noindex_password'] ) || ! empty( $settings['noindex_password'] );
	if ( $noindex_password && ! empty( $ctx['post_password'] ) && ! in_array( 'noindex', $flags, true ) ) {
		$flags[] = 'noindex';
	}
	$single_page = isset( $ctx['page'] ) ? (int) $ctx['page'] : 1;
	if ( $single_page > 1 && ! empty( $settings['noindex_paginated_single'] ) && ! in_array( 'noindex', $flags, true ) ) {
		$flags[] = 'noindex';
	}
	$noindex = in_array( 'noindex', $flags, true );
	$robots  = sseo_robots_string( $flags ) . sseo_robots_advanced_string( $settings, $meta );

	return array(
		'title'       => $title,
		'description' => $desc,
		'canonical'   => $canonical,
		'robots'      => $robots,
		'noindex'     => $noindex,
	);
}

/* Non-singular context meta. */

function sseo_meta_context_data( $ctx, $settings, $overrides = array() ) {
	$context  = isset( $ctx['context'] ) ? (string) $ctx['context'] : '';
	$sitename = isset( $ctx['sitename'] ) ? (string) $ctx['sitename'] : '';
	$tagline  = isset( $ctx['tagline'] ) ? (string) $ctx['tagline'] : '';
	$paged    = isset( $ctx['paged'] ) ? max( 1, (int) $ctx['paged'] ) : 1;
	$sep      = isset( $settings['title_separator'] ) ? (string) $settings['title_separator'] : '–';

	$subject = '';
	if ( 'archive_term' === $context ) {
		$subject = isset( $ctx['term'] ) ? (string) $ctx['term'] : '';
	} elseif ( 'author' === $context ) {
		$subject = isset( $ctx['author'] ) ? (string) $ctx['author'] : '';
	} elseif ( 'archive_pt' === $context ) {
		$subject = isset( $ctx['posttype'] ) ? (string) $ctx['posttype'] : '';
	}

	$vars = array(
		'title'    => $subject,
		'sitename' => $sitename,
		'site'     => $sitename,
		'tagline'  => $tagline,
		'sitedesc' => $tagline,
		'sep'      => $sep,
		'term'     => $subject,
		'taxonomy' => isset( $ctx['taxonomy'] ) ? (string) $ctx['taxonomy'] : '',
		'term_description' => isset( $ctx['term_description'] ) ? trim( (string) $ctx['term_description'] ) : '',
		'search_query' => isset( $ctx['search_query'] ) ? trim( (string) $ctx['search_query'] ) : '',
		'author'   => isset( $ctx['author'] ) ? (string) $ctx['author'] : '',
		'name'     => isset( $ctx['author'] ) ? (string) $ctx['author'] : '',
		'posttype' => isset( $ctx['posttype'] ) ? (string) $ctx['posttype'] : '',
		'currentyear' => date( 'Y' ),
		'page'     => $paged > 1 ? sprintf( __( 'Page %d', 'soradigital-seo-optimizer' ), $paged ) : '',
		'excerpt'  => '',
		'category' => '',
		'tag'      => '',
		'date'     => '',
	);

	$is_blog_home = 'blog_home' === $context || ( 'home' === $context && ! empty( $ctx['page_for_posts'] ) );
	if ( $is_blog_home ) {
		$blog_meta = isset( $ctx['blog_meta'] ) && is_array( $ctx['blog_meta'] ) ? $ctx['blog_meta'] : array();
		$meta_title = '';
		if ( ! empty( $blog_meta['title'] ) ) {
			$meta_title = (string) $blog_meta['title'];
		} elseif ( ! empty( $overrides['title'] ) ) {
			$meta_title = (string) $overrides['title'];
		} elseif ( ! empty( $ctx['blog_title'] ) ) {
			$meta_title = (string) $ctx['blog_title'];
		}
		$meta_desc = '';
		if ( ! empty( $blog_meta['description'] ) ) {
			$meta_desc = (string) $blog_meta['description'];
		} elseif ( ! empty( $blog_meta['desc'] ) ) {
			$meta_desc = (string) $blog_meta['desc'];
		} elseif ( ! empty( $overrides['description'] ) ) {
			$meta_desc = (string) $overrides['description'];
		} elseif ( ! empty( $ctx['blog_description'] ) ) {
			$meta_desc = (string) $ctx['blog_description'];
		}
		$blog_vars = $vars;
		if ( ! empty( $ctx['blog_page_title'] ) ) {
			$blog_vars['title'] = (string) $ctx['blog_page_title'];
			$blog_vars['term']  = (string) $ctx['blog_page_title'];
		}
		if ( '' !== trim( $meta_title ) ) {
			$title = sseo_render_template( $meta_title, $blog_vars );
		} else {
			$title_tpl = isset( $settings['home_title'] ) ? trim( (string) $settings['home_title'] ) : '';
			if ( '' !== $title_tpl ) {
				$title = sseo_render_template( $title_tpl, $blog_vars );
			} else {
				$title = trim( $sitename . ( '' !== $tagline ? ' ' . $sep . ' ' . $tagline : '' ) );
			}
		}
		if ( '' !== trim( $meta_desc ) ) {
			$desc = sseo_render_template( $meta_desc, $blog_vars );
		} else {
			$desc_tpl = isset( $settings['home_description'] ) ? trim( (string) $settings['home_description'] ) : '';
			$desc     = '' !== $desc_tpl ? sseo_render_template( $desc_tpl, $vars ) : $tagline;
		}
		$url = '';
		if ( ! empty( $ctx['blog_url'] ) ) {
			$url = (string) $ctx['blog_url'];
		} elseif ( ! empty( $ctx['url'] ) ) {
			$url = (string) $ctx['url'];
		} elseif ( ! empty( $ctx['home_url'] ) ) {
			$url = (string) $ctx['home_url'];
		}
		return array(
			'context'     => 'blog_home',
			'title'       => $title,
			'description' => sseo_trim_text( $desc, 320 ),
			'canonical'   => sseo_normalize_canonical_url( $url ),
			'robots'      => 'index, follow' . sseo_robots_advanced_string( $settings ),
			'noindex'     => false,
			'og_type'     => 'website',
		);
	}

	if ( 'home' === $context ) {
		$title_tpl = isset( $settings['home_title'] ) ? trim( (string) $settings['home_title'] ) : '';
		if ( '' !== $title_tpl ) {
			$title = sseo_render_template( $title_tpl, $vars );
		} else {
			$title = trim( $sitename . ( '' !== $tagline ? ' ' . $sep . ' ' . $tagline : '' ) );
		}
		$desc_tpl = isset( $settings['home_description'] ) ? trim( (string) $settings['home_description'] ) : '';
		$desc     = '' !== $desc_tpl ? sseo_render_template( $desc_tpl, $vars ) : $tagline;
		$url      = isset( $ctx['url'] ) ? (string) $ctx['url'] : ( isset( $ctx['home_url'] ) ? (string) $ctx['home_url'] : '' );
		return array(
			'title'       => $title,
			'description' => sseo_trim_text( $desc, 320 ),
			'canonical'   => sseo_normalize_canonical_url( $url ),
			'robots'      => 'index, follow' . sseo_robots_advanced_string( $settings ),
			'noindex'     => false,
			'og_type'     => 'website',
		);
	}

	if ( in_array( $context, array( 'archive_term', 'archive_pt', 'author' ), true ) ) {
		$tax_slug  = isset( $ctx['taxonomy_slug'] ) ? (string) $ctx['taxonomy_slug'] : '';
		$tax_title = isset( $settings['tax_title'] ) && is_array( $settings['tax_title'] ) ? $settings['tax_title'] : array();
		$tax_desc  = isset( $settings['tax_description'] ) && is_array( $settings['tax_description'] ) ? $settings['tax_description'] : array();
		$title = '';
		if ( ! empty( $overrides['title'] ) ) {
			$title = sseo_render_template( (string) $overrides['title'], $vars );
		}
		if ( '' === $title && 'archive_term' === $context && '' !== $tax_slug && ! empty( $tax_title[ $tax_slug ] ) ) {
			$title = sseo_render_template( (string) $tax_title[ $tax_slug ], $vars );
		}
		if ( '' === $title && 'author' === $context && ! empty( $settings['author_title'] ) ) {
			$title = sseo_render_template( (string) $settings['author_title'], $vars );
		}
		if ( '' === $title ) {
			$tpl = isset( $settings['archive_title'] ) ? trim( (string) $settings['archive_title'] ) : '';
			if ( '' === $tpl ) {
				$tpl = '%term% — %site%';
			}
			$title = sseo_render_template( $tpl, $vars );
		}
		$desc = '';
		if ( ! empty( $overrides['description'] ) ) {
			$desc = sseo_render_template( (string) $overrides['description'], $vars );
		}
		if ( '' === $desc && 'archive_term' === $context && '' !== $tax_slug && ! empty( $tax_desc[ $tax_slug ] ) ) {
			$desc = sseo_render_template( (string) $tax_desc[ $tax_slug ], $vars );
		}
		if ( '' === $desc && 'author' === $context && ! empty( $settings['author_description'] ) ) {
			$desc = sseo_render_template( (string) $settings['author_description'], $vars );
		}
		if ( '' === $desc ) {
			$desc_tpl = isset( $settings['archive_description'] ) ? trim( (string) $settings['archive_description'] ) : '';
			if ( '' !== $desc_tpl ) {
				$desc = sseo_render_template( $desc_tpl, $vars );
			}
		}
		if ( '' === $desc && 'archive_term' === $context ) {
			$desc = isset( $ctx['term_description'] ) ? (string) $ctx['term_description'] : '';
		}
		$flags   = sseo_archive_robots_flags( $ctx, $settings, $overrides );
		$noindex = in_array( 'noindex', $flags, true );
		return array(
			'title'       => $title,
			'description' => sseo_trim_text( $desc, 320 ),
			'canonical'   => sseo_normalize_canonical_url( isset( $ctx['url'] ) ? (string) $ctx['url'] : '' ),
			'robots'      => sseo_robots_string( $flags ) . sseo_robots_advanced_string( $settings ),
			'noindex'     => $noindex,
			'og_type'     => 'website',
		);
	}

	if ( 'search' === $context ) {
		$query = isset( $ctx['search_query'] ) ? trim( (string) $ctx['search_query'] ) : '';
		$title_tpl = isset( $settings['title_search'] ) ? trim( (string) $settings['title_search'] ) : '';
		if ( '' !== $title_tpl ) {
			$title = sseo_render_template( $title_tpl, $vars );
		} else {
			$title = '' !== $query ? sprintf( __( 'Search results: %s', 'soradigital-seo-optimizer' ), $query ) : __( 'Search', 'soradigital-seo-optimizer' );
		}
		$noindex = ! isset( $settings['noindex_search'] ) || ! empty( $settings['noindex_search'] );
		return array(
			'title'       => $title,
			'description' => '',
			'canonical'   => '',
			'robots'      => ( $noindex ? 'noindex, follow' : 'index, follow' ) . sseo_robots_advanced_string( $settings ),
			'noindex'     => $noindex,
			'og_type'     => 'website',
		);
	}

	if ( 'notfound' === $context ) {
		$title_tpl = isset( $settings['title_404'] ) ? trim( (string) $settings['title_404'] ) : '';
		if ( '' !== $title_tpl ) {
			$title = sseo_render_template( $title_tpl, $vars );
		} else {
			$title = '' !== $sitename ? '404 ' . $sep . ' ' . $sitename : '404';
		}
		return array(
			'title'       => $title,
			'description' => '',
			'canonical'   => '',
			'robots'      => 'noindex, follow' . sseo_robots_advanced_string( $settings ),
			'noindex'     => true,
			'og_type'     => 'website',
		);
	}

	return null;
}

function sseo_paged_archive_url( $base, $paged ) {
	$base  = (string) $base;
	$paged = (int) $paged;
	if ( '' === $base || $paged <= 1 ) {
		return $base;
	}
	if ( get_option( 'permalink_structure' ) ) {
		return user_trailingslashit( trailingslashit( $base ) . 'page/' . $paged );
	}
	return add_query_arg( 'paged', $paged, $base );
}

function sseo_current_archive_context() {
	if ( is_singular() ) {
		return null;
	}
	$ctx = array(
		'sitename' => get_bloginfo( 'name' ),
		'tagline'  => get_bloginfo( 'description' ),
		'home_url' => home_url( '/' ),
		'paged'    => max( 1, (int) get_query_var( 'paged' ) ),
		'settings' => sseo_settings(),
	);
	$overrides = array();

	if ( is_front_page() ) {
		$ctx['context'] = 'home';
		$ctx['url']     = sseo_paged_archive_url( home_url( '/' ), $ctx['paged'] );
	} elseif ( is_home() ) {
		$blog_id = (int) get_option( 'page_for_posts' );
		$blog_link = $blog_id > 0 ? get_permalink( $blog_id ) : false;
		if ( $blog_id > 0 && $blog_link ) {
			$blog_meta_raw = sseo_post_meta_overrides( $blog_id );
			$ctx['context']         = 'blog_home';
			$ctx['page_for_posts']  = $blog_id;
			$ctx['blog_page_title'] = get_the_title( $blog_id );
			$ctx['blog_url']        = sseo_paged_archive_url( $blog_link, $ctx['paged'] );
			$ctx['url']             = $ctx['blog_url'];
			$ctx['blog_meta']       = array(
				'title'       => $blog_meta_raw['title'],
				'description' => $blog_meta_raw['desc'],
			);
			$overrides = array(
				'title'       => $blog_meta_raw['title'],
				'description' => $blog_meta_raw['desc'],
			);
		} else {
			$ctx['context'] = 'home';
			$ctx['url']     = sseo_paged_archive_url( home_url( '/' ), $ctx['paged'] );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( ! $term || ! isset( $term->term_id ) ) {
			return null;
		}
		$link = get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			return null;
		}
		$tax_obj            = get_taxonomy( $term->taxonomy );
		$ctx['context']     = 'archive_term';
		$ctx['term']        = (string) $term->name;
		$ctx['slug']        = isset( $term->slug ) ? (string) $term->slug : '';
		$ctx['taxonomy']    = $tax_obj ? (string) $tax_obj->label : (string) $term->taxonomy;
		$ctx['taxonomy_slug'] = (string) $term->taxonomy;
		$ctx['term_description'] = wp_strip_all_tags( (string) term_description( $term->term_id ) );
		$ctx['url']         = sseo_paged_archive_url( $link, $ctx['paged'] );
		$ctx['term_id']     = (int) $term->term_id;
		$saved              = get_term_meta( $term->term_id, 'sseo_term', true );
		if ( is_array( $saved ) ) {
			$overrides = array(
				'title'       => isset( $saved['title'] ) ? (string) $saved['title'] : '',
				'description' => isset( $saved['description'] ) ? (string) $saved['description'] : '',
				'noindex'     => ! empty( $saved['noindex'] ),
			);
		}
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( ! $author || ! isset( $author->ID ) ) {
			return null;
		}
		$ctx['context'] = 'author';
		$ctx['author']  = get_the_author_meta( 'display_name', (int) $author->ID );
		$ctx['slug']    = isset( $author->user_nicename ) ? (string) $author->user_nicename : '';
		$ctx['url']     = sseo_paged_archive_url( get_author_posts_url( (int) $author->ID ), $ctx['paged'] );
	} elseif ( is_post_type_archive() ) {
		$pt_obj = get_queried_object();
		if ( ! $pt_obj || ! isset( $pt_obj->name ) || ! isset( $pt_obj->label ) ) {
			return null;
		}
		$link = get_post_type_archive_link( $pt_obj->name );
		if ( ! $link ) {
			return null;
		}
		$ctx['context']  = 'archive_pt';
		$ctx['posttype'] = (string) $pt_obj->label;
		$ctx['slug']     = (string) $pt_obj->name;
		$ctx['url']      = sseo_paged_archive_url( $link, $ctx['paged'] );
	} elseif ( is_search() ) {
		$ctx['context']      = 'search';
		$ctx['search_query'] = get_search_query( false );
	} elseif ( is_404() ) {
		$ctx['context'] = 'notfound';
	} else {
		return null;
	}
	return array( 'ctx' => $ctx, 'overrides' => $overrides );
}

function sseo_current_archive_data() {
	$found = sseo_current_archive_context();
	if ( null === $found ) {
		return null;
	}
	$data = sseo_meta_context_data( $found['ctx'], $found['ctx']['settings'], $found['overrides'] );
	if ( null === $data ) {
		return null;
	}
	return array( 'ctx' => $found['ctx'], 'data' => $data );
}

/* Context from the WordPress post object. */

function sseo_post_meta_overrides( $post_id ) {
	return array(
		'title'     => (string) get_post_meta( $post_id, '_sseo_title', true ),
		'desc'      => (string) get_post_meta( $post_id, '_sseo_desc', true ),
		'canonical' => (string) get_post_meta( $post_id, '_sseo_canonical', true ),
		'robots'    => (string) get_post_meta( $post_id, '_sseo_robots', true ),
		'robots_max_snippet' => (string) get_post_meta( $post_id, '_sseo_robots_max_snippet', true ),
		'robots_max_video_preview' => (string) get_post_meta( $post_id, '_sseo_robots_max_video_preview', true ),
		'robots_max_image_preview' => (string) get_post_meta( $post_id, '_sseo_robots_max_image_preview', true ),
	);
}

function sseo_current_singular_context() {
	if ( ! is_singular() ) {
		return null;
	}
	$post = get_queried_object();
	if ( ! $post || ! isset( $post->ID ) ) {
		return null;
	}
	$cats = array();
	$tags = array();
	foreach ( wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) ) as $c ) {
		$cats[] = $c;
	}
	$tag_objs = wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) );
	if ( is_array( $tag_objs ) ) {
		$tags = $tag_objs;
	}
	$content_text = wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
	return array(
		'post_id'      => $post->ID,
		'post_type'    => $post->post_type,
		'post_title'   => get_the_title( $post ),
		'excerpt'      => has_excerpt( $post ) ? wp_strip_all_tags( $post->post_excerpt ) : '',
		'content_text' => $content_text,
		'content_html' => (string) $post->post_content,
		'permalink'    => get_permalink( $post ),
		'author'       => get_the_author_meta( 'display_name', (int) $post->post_author ),
		'author_id'    => (int) $post->post_author,
		'date'         => get_the_date( 'Y-m-d', $post ),
		'date_published' => get_the_date( 'c', $post ),
		'date_modified'  => get_the_modified_date( 'c', $post ),
		'categories'   => $cats,
		'tags'         => $tags,
		'sitename'     => get_bloginfo( 'name' ),
		'tagline'      => get_bloginfo( 'description' ),
		'post_password' => ! empty( $post->post_password ),
		'page'         => max( 1, (int) get_query_var( 'page' ) ),
		'paged'        => max( 1, (int) get_query_var( 'page' ), (int) get_query_var( 'paged' ) ),
		'meta'         => sseo_post_meta_overrides( $post->ID ),
		'featured_image' => get_the_post_thumbnail_url( $post, 'full' ) ?: '',
		'settings'     => sseo_settings(),
	);
}

/* Head output. */

add_filter( 'pre_get_document_title', 'sseo_filter_document_title', 15 );
function sseo_filter_document_title( $title ) {
	if ( is_admin() || ! sseo_head_enabled() ) {
		return $title;
	}
	$ctx = sseo_current_singular_context();
	if ( null !== $ctx ) {
		$meta = sseo_build_meta( $ctx );
		return $meta['title'];
	}
	$archive = sseo_current_archive_data();
	if ( null === $archive ) {
		return $title;
	}
	return $archive['data']['title'];
}

add_action( 'wp_head', 'sseo_output_meta_tags', 2 );
function sseo_output_meta_tags() {
	if ( ! sseo_head_enabled() ) {
		return;
	}
	$ctx = sseo_current_singular_context();
	if ( null !== $ctx ) {
		$meta = sseo_build_meta( $ctx );
		sseo_suppress_core_canonical();
		if ( '' !== $meta['description'] ) {
			echo '<meta name="description" content="' . esc_attr( $meta['description'] ) . '">' . "\n";
		}
		echo '<meta name="robots" content="' . esc_attr( sseo_robots_apply_visibility( $meta['robots'], get_option( 'blog_public', '1' ) ) ) . '">' . "\n";
		echo '<link rel="canonical" href="' . esc_url( $meta['canonical'] ) . '">' . "\n";
		return;
	}
	$archive = sseo_current_archive_data();
	if ( null === $archive ) {
		return;
	}
	$data = $archive['data'];
	sseo_suppress_core_canonical();
	if ( '' !== $data['description'] ) {
		echo '<meta name="description" content="' . esc_attr( $data['description'] ) . '">' . "\n";
	}
	echo '<meta name="robots" content="' . esc_attr( sseo_robots_apply_visibility( $data['robots'], get_option( 'blog_public', '1' ) ) ) . '">' . "\n";
	if ( '' !== $data['canonical'] ) {
		echo '<link rel="canonical" href="' . esc_url( $data['canonical'] ) . '">' . "\n";
	}
}

/* Webmaster verification tags. */

/** Extracts the verification code from a pasted meta tag or plain code. */
function sseo_verify_extract_code( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	if ( preg_match( '/content\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $raw, $m ) ) {
		$value = isset( $m[1] ) && '' !== $m[1] ? $m[1] : ( isset( $m[2] ) ? $m[2] : '' );
		return trim( $value );
	}
	if ( false !== strpos( $raw, '<' ) ) {
		return '';
	}
	return $raw;
}

/** Parses custom verification meta tags, one per line, into attribute pairs. */
function sseo_verify_custom_tags( $raw ) {
	$tags = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || 0 !== stripos( $line, '<meta' ) ) {
			continue;
		}
		if ( ! preg_match( '/\b(name|property)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $line, $m ) ) {
			continue;
		}
		$key = isset( $m[2] ) && '' !== $m[2] ? $m[2] : ( isset( $m[3] ) ? $m[3] : '' );
		$key = trim( $key );
		if ( '' === $key || ! preg_match( '/^[A-Za-z0-9:._-]+$/', $key ) ) {
			continue;
		}
		if ( ! preg_match( '/\bcontent\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $line, $c ) ) {
			continue;
		}
		$content = isset( $c[1] ) && '' !== $c[1] ? $c[1] : ( isset( $c[2] ) ? $c[2] : '' );
		$tags[]  = array(
			'attr'    => strtolower( $m[1] ),
			'key'     => $key,
			'content' => $content,
		);
	}
	return $tags;
}

add_action( 'wp_head', 'sseo_output_verification_tags', 2 );
function sseo_output_verification_tags() {
	if ( ! sseo_head_enabled() ) {
		return;
	}
	$settings = sseo_settings();
	$map      = array(
		'verify_google'    => 'google-site-verification',
		'verify_bing'      => 'msvalidate.01',
		'verify_baidu'     => 'baidu-site-verification',
		'verify_yandex'    => 'yandex-verification',
		'verify_pinterest' => 'p:domain_verify',
		'verify_norton'    => 'norton-safeweb-site-verification',
	);
	foreach ( $map as $key => $name ) {
		$code = isset( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
		if ( '' !== $code ) {
			echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $code ) . '">' . "\n";
		}
	}
	$custom = isset( $settings['verify_custom'] ) ? (string) $settings['verify_custom'] : '';
	foreach ( sseo_verify_custom_tags( $custom ) as $tag ) {
		echo '<meta ' . esc_attr( $tag['attr'] ) . '="' . esc_attr( $tag['key'] ) . '" content="' . esc_attr( $tag['content'] ) . '">' . "\n";
	}
}

/* Per-post meta box. */

add_action( 'add_meta_boxes', 'sseo_add_meta_box' );
function sseo_add_meta_box() {
	foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
		add_meta_box(
			'sseo_meta_box',
			'SoraDigital SEO Optimizer — Meta',
			'sseo_render_meta_box',
			$pt,
			'normal',
			'high'
		);
	}
}

function sseo_render_meta_box( $post ) {
	wp_nonce_field( 'sseo_meta_box', 'sseo_meta_nonce' );
	if ( function_exists( 'sseo_score_render_panel' ) ) {
		sseo_score_render_panel( $post );
	}
	$title     = (string) get_post_meta( $post->ID, '_sseo_title', true );
	$desc      = (string) get_post_meta( $post->ID, '_sseo_desc', true );
	$keyword   = (string) get_post_meta( $post->ID, '_sseo_keyword', true );
	$canonical = (string) get_post_meta( $post->ID, '_sseo_canonical', true );
	$robots    = sseo_parse_robots( (string) get_post_meta( $post->ID, '_sseo_robots', true ) );
	$robots_snippet = (string) get_post_meta( $post->ID, '_sseo_robots_max_snippet', true );
	$robots_video   = (string) get_post_meta( $post->ID, '_sseo_robots_max_video_preview', true );
	$robots_image   = (string) get_post_meta( $post->ID, '_sseo_robots_max_image_preview', true );
	$og_title  = (string) get_post_meta( $post->ID, '_sseo_og_title', true );
	$og_desc   = (string) get_post_meta( $post->ID, '_sseo_og_desc', true );
	$og_image  = (string) get_post_meta( $post->ID, '_sseo_og_image', true );
	$toc_mode  = (string) get_post_meta( $post->ID, '_sseo_toc', true );

	echo '<table class="form-table"><tbody>';
	echo '<tr><th><label for="sseo_f_title">' . esc_html__( 'SEO Title', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_f_title" type="text" name="sseo_title" class="large-text" value="' . esc_attr( $title ) . '" placeholder="' . esc_attr__( '(use the template)', 'soradigital-seo-optimizer' ) . '"><p class="description">' . esc_html__( 'You can use the variables %title% %sep% %sitename% etc. Empty = the global template.', 'soradigital-seo-optimizer' ) . ' <span id="sseo_title_count" style="font-weight:600;"></span></p></td></tr>';
	echo '<tr><th><label for="sseo_f_desc">Meta Description</label></th><td><textarea id="sseo_f_desc" name="sseo_desc" rows="3" class="large-text" placeholder="' . esc_attr__( '(use the template / a content excerpt)', 'soradigital-seo-optimizer' ) . '">' . esc_textarea( $desc ) . '</textarea><p class="description"><span id="sseo_desc_count" style="font-weight:600;"></span></p></td></tr>';
	echo '<tr><th><label for="sseo_f_kw">Focus Keyword</label></th><td><input id="sseo_f_kw" type="text" name="sseo_keyword" class="regular-text" value="' . esc_attr( $keyword ) . '"><p class="description">' . esc_html__( 'Used by the SEO Score panel above; not shown publicly.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_f_canon">Canonical Override</label></th><td><input id="sseo_f_canon" type="url" name="sseo_canonical" class="large-text" value="' . esc_attr( $canonical ) . '" placeholder="' . esc_attr( get_permalink( $post ) ) . '"></td></tr>';
	echo '<tr><th>Robots</th><td>';
	foreach ( array( 'noindex' => 'Noindex', 'nofollow' => 'Nofollow', 'noarchive' => 'Noarchive', 'nosnippet' => 'Nosnippet', 'noimageindex' => 'Noimageindex' ) as $flag => $label ) {
		echo '<label style="display:inline-flex;align-items:center;gap:6px;margin:0 16px 6px 0;"><input type="checkbox" name="sseo_robots[]" value="' . esc_attr( $flag ) . '"' . checked( true, in_array( $flag, $robots, true ), false ) . '> ' . esc_html( $label ) . '</label>';
	}
	echo '<p class="description">' . esc_html__( 'Noindex also removes this content from the SoraDigital SEO Optimizer sitemap.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_f_rsnippet">' . esc_html__( 'Max Snippet', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_f_rsnippet" type="number" name="sseo_robots_max_snippet" min="-1" step="1" class="small-text" value="' . esc_attr( $robots_snippet ) . '" placeholder="-1"><p class="description">' . esc_html__( 'Advanced robots directive max-snippet. Empty = the global setting; -1 = no directive for this post.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_f_rvideo">' . esc_html__( 'Max Video Preview', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_f_rvideo" type="number" name="sseo_robots_max_video_preview" min="-1" step="1" class="small-text" value="' . esc_attr( $robots_video ) . '" placeholder="-1"><p class="description">' . esc_html__( 'Advanced robots directive max-video-preview (seconds). Empty = the global setting; -1 = no directive for this post.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_f_rimage">' . esc_html__( 'Max Image Preview', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_f_rimage" name="sseo_robots_max_image_preview">';
	echo '<option value=""' . selected( '', $robots_image, false ) . '>' . esc_html__( 'Global setting', 'soradigital-seo-optimizer' ) . '</option>';
	foreach ( array( 'none' => __( 'None', 'soradigital-seo-optimizer' ), 'standard' => __( 'Standard', 'soradigital-seo-optimizer' ), 'large' => __( 'Large', 'soradigital-seo-optimizer' ) ) as $img_value => $img_label ) {
		echo '<option value="' . esc_attr( $img_value ) . '"' . selected( $img_value, $robots_image, false ) . '>' . esc_html( $img_label ) . '</option>';
	}
	echo '</select><p class="description">' . esc_html__( 'Advanced robots directive max-image-preview.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_f_ogt">OG Title Override</label></th><td><input id="sseo_f_ogt" type="text" name="sseo_og_title" class="large-text" value="' . esc_attr( $og_title ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_f_ogd">OG Description Override</label></th><td><textarea id="sseo_f_ogd" name="sseo_og_desc" rows="2" class="large-text">' . esc_textarea( $og_desc ) . '</textarea></td></tr>';
	echo '<tr><th><label for="sseo_f_ogi">OG Image Override (URL)</label></th><td><input id="sseo_f_ogi" type="url" name="sseo_og_image" class="large-text" value="' . esc_attr( $og_image ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_f_toc">' . esc_html__( 'Table of Contents (TOC)', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_f_toc" name="sseo_toc"><option value=""' . selected( '', $toc_mode, false ) . '>' . esc_html__( 'Follow the global setting', 'soradigital-seo-optimizer' ) . '</option><option value="on"' . selected( 'on', $toc_mode, false ) . '>' . esc_html__( 'Always show', 'soradigital-seo-optimizer' ) . '</option><option value="off"' . selected( 'off', $toc_mode, false ) . '>' . esc_html__( 'Never show', 'soradigital-seo-optimizer' ) . '</option></select><p class="description">' . esc_html__( 'The TOC is built from H2/H3 subheadings. Insert it manually with the [sora_toc] shortcode, the TOC button in the editor, or the Table of Contents block.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	if ( function_exists( 'sseo_hreflang_render_rows' ) ) {
		sseo_hreflang_render_rows( $post );
	}
	echo '</tbody></table>';
}

add_action( 'save_post', 'sseo_save_meta_box', 10, 2 );
function sseo_save_meta_box( $post_id, $post ) {
	if ( ! isset( $_POST['sseo_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sseo_meta_nonce'] ) ), 'sseo_meta_box' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	$map = array(
		'_sseo_title'     => isset( $_POST['sseo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['sseo_title'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'_sseo_desc'      => isset( $_POST['sseo_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sseo_desc'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'_sseo_keyword'   => isset( $_POST['sseo_keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['sseo_keyword'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'_sseo_canonical' => isset( $_POST['sseo_canonical'] ) ? esc_url_raw( wp_unslash( $_POST['sseo_canonical'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'_sseo_og_title'  => isset( $_POST['sseo_og_title'] ) ? sanitize_text_field( wp_unslash( $_POST['sseo_og_title'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'_sseo_og_desc'   => isset( $_POST['sseo_og_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sseo_og_desc'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'_sseo_og_image'  => isset( $_POST['sseo_og_image'] ) ? esc_url_raw( wp_unslash( $_POST['sseo_og_image'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
	);
	foreach ( $map as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
	$robots = array();
	if ( isset( $_POST['sseo_robots'] ) && is_array( $_POST['sseo_robots'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$robots = sseo_parse_robots( implode( ',', array_map( 'sanitize_key', wp_unslash( $_POST['sseo_robots'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	}
	if ( $robots ) {
		update_post_meta( $post_id, '_sseo_robots', implode( ',', $robots ) );
	} else {
		delete_post_meta( $post_id, '_sseo_robots' );
	}
	foreach ( array( '_sseo_robots_max_snippet' => 'sseo_robots_max_snippet', '_sseo_robots_max_video_preview' => 'sseo_robots_max_video_preview' ) as $meta_key => $field_name ) {
		$raw_value = isset( $_POST[ $field_name ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $raw_value || ! is_numeric( $raw_value ) ) {
			delete_post_meta( $post_id, $meta_key );
		} else {
			update_post_meta( $post_id, $meta_key, (string) max( -1, (int) $raw_value ) );
		}
	}
	$image_preview = isset( $_POST['sseo_robots_max_image_preview'] ) ? sanitize_key( wp_unslash( $_POST['sseo_robots_max_image_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $image_preview, array( 'none', 'standard', 'large' ), true ) ) {
		update_post_meta( $post_id, '_sseo_robots_max_image_preview', $image_preview );
	} else {
		delete_post_meta( $post_id, '_sseo_robots_max_image_preview' );
	}
	$toc_mode = isset( $_POST['sseo_toc'] ) ? sanitize_key( wp_unslash( $_POST['sseo_toc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $toc_mode, array( 'on', 'off' ), true ) ) {
		update_post_meta( $post_id, '_sseo_toc', $toc_mode );
	} else {
		delete_post_meta( $post_id, '_sseo_toc' );
	}
}

/* Per-term SEO fields. */

add_action( 'init', 'sseo_register_term_fields', 20 );
function sseo_register_term_fields() {
	foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $tax ) {
		add_action( $tax . '_add_form_fields', 'sseo_term_add_form_fields' );
		add_action( $tax . '_edit_form_fields', 'sseo_term_edit_form_fields', 10, 2 );
		add_action( 'created_' . $tax, 'sseo_save_term_fields' );
		add_action( 'edited_' . $tax, 'sseo_save_term_fields' );
	}
}

function sseo_term_add_form_fields( $taxonomy ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	wp_nonce_field( 'sseo_term_fields', 'sseo_term_nonce' );
	echo '<div class="form-field"><label for="sseo_term_title">' . esc_html__( 'SEO Title (SoraDigital SEO Optimizer)', 'soradigital-seo-optimizer' ) . '</label>';
	echo '<input id="sseo_term_title" type="text" name="sseo_term_title" value="">';
	echo '<p>' . esc_html__( 'Overrides the archive template for this term. Variables: %term% %taxonomy% %site% %sep% %page%. Empty = the global archive template.', 'soradigital-seo-optimizer' ) . '</p></div>';
	echo '<div class="form-field"><label for="sseo_term_description">Meta Description (SoraDigital SEO Optimizer)</label>';
	echo '<textarea id="sseo_term_description" name="sseo_term_description" rows="3"></textarea>';
	echo '<p>' . esc_html__( 'Empty = the archive template, then the term description.', 'soradigital-seo-optimizer' ) . '</p></div>';
	echo '<div class="form-field"><label><input type="checkbox" name="sseo_term_noindex" value="1"> ' . esc_html__( 'Noindex this term archive', 'soradigital-seo-optimizer' ) . '</label></div>';
}

function sseo_term_edit_form_fields( $term, $taxonomy ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	$saved = get_term_meta( $term->term_id, 'sseo_term', true );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$title   = isset( $saved['title'] ) ? (string) $saved['title'] : '';
	$desc    = isset( $saved['description'] ) ? (string) $saved['description'] : '';
	$noindex = ! empty( $saved['noindex'] );
	wp_nonce_field( 'sseo_term_fields', 'sseo_term_nonce' );
	echo '<tr class="form-field"><th scope="row"><label for="sseo_term_title">' . esc_html__( 'SEO Title (SoraDigital SEO Optimizer)', 'soradigital-seo-optimizer' ) . '</label></th><td>';
	echo '<input id="sseo_term_title" type="text" name="sseo_term_title" class="large-text" value="' . esc_attr( $title ) . '">';
	echo '<p class="description">' . esc_html__( 'Overrides the archive template for this term. Variables: %term% %taxonomy% %site% %sep% %page%. Empty = the global archive template.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr class="form-field"><th scope="row"><label for="sseo_term_description">Meta Description (SoraDigital SEO Optimizer)</label></th><td>';
	echo '<textarea id="sseo_term_description" name="sseo_term_description" rows="3" class="large-text">' . esc_textarea( $desc ) . '</textarea>';
	echo '<p class="description">' . esc_html__( 'Empty = the archive template, then the term description.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Indexing', 'soradigital-seo-optimizer' ) . '</th><td>';
	echo '<label><input type="checkbox" name="sseo_term_noindex" value="1"' . checked( true, $noindex, false ) . '> ' . esc_html__( 'Noindex this term archive', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
}

function sseo_save_term_fields( $term_id ) {
	if ( ! isset( $_POST['sseo_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sseo_term_nonce'] ) ), 'sseo_term_fields' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	$data = array(
		'title'       => isset( $_POST['sseo_term_title'] ) ? sanitize_text_field( wp_unslash( $_POST['sseo_term_title'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'description' => isset( $_POST['sseo_term_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sseo_term_description'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'noindex'     => isset( $_POST['sseo_term_noindex'] ) ? 1 : 0, // phpcs:ignore WordPress.Security.NonceVerification
	);
	if ( '' === $data['title'] && '' === $data['description'] && ! $data['noindex'] ) {
		delete_term_meta( $term_id, 'sseo_term' );
		return;
	}
	update_term_meta( $term_id, 'sseo_term', $data );
}
