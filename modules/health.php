<?php
/** Content Health module: scans for orphan content, duplicate featured images, duplicate titles/descriptions and images without alt text. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_HEALTH_CACHE_KEY', 'sseo_health_scan' );
define( 'SSEO_HEALTH_MAX_POSTS', 1000 );
define( 'SSEO_HEALTH_PER_PAGE', 20 );

function sseo_count_inbound_links( $posts ) {
	$path_to_id = array();
	foreach ( $posts as $p ) {
		$path_to_id[ sseo_normalize_path( $p['path'] ) ] = (int) $p['id'];
	}
	$counts = array();
	foreach ( $posts as $p ) {
		$counts[ (int) $p['id'] ] = 0;
	}
	foreach ( $posts as $p ) {
		if ( ! preg_match_all( '/href\s*=\s*["\']([^"\']+)["\']/i', (string) $p['content'], $m ) ) {
			continue;
		}
		$seen_targets = array();
		foreach ( $m[1] as $href ) {
			$path = sseo_normalize_path( $href );
			if ( ! isset( $path_to_id[ $path ] ) ) {
				continue;
			}
			$target_id = $path_to_id[ $path ];
			if ( $target_id === (int) $p['id'] ) {
				continue;
			}
			if ( isset( $seen_targets[ $target_id ] ) ) {
				continue;
			}
			$seen_targets[ $target_id ] = true;
			$counts[ $target_id ]++;
		}
	}
	return $counts;
}

function sseo_featured_duplicate_groups( $map ) {
	$by_thumb = array();
	foreach ( $map as $post_id => $thumb_id ) {
		if ( ! $thumb_id ) {
			continue;
		}
		$by_thumb[ (int) $thumb_id ][] = (int) $post_id;
	}
	$out = array();
	foreach ( $by_thumb as $thumb_id => $ids ) {
		if ( count( $ids ) > 1 ) {
			$out[ $thumb_id ] = $ids;
		}
	}
	return $out;
}

/* Additional scans: duplicate titles/descriptions, missing alt text. */

function sseo_health_effective_title( $seo_title, $wp_title ) {
	$seo = trim( (string) $seo_title );
	if ( '' !== $seo ) {
		return array( 'text' => $seo, 'source' => 'seo' );
	}
	$wp = trim( (string) $wp_title );
	if ( '' !== $wp ) {
		return array( 'text' => $wp, 'source' => 'wp' );
	}
	return array( 'text' => '', 'source' => '' );
}

function sseo_health_normalize_compare_text( $text ) {
	$t = preg_replace( '/\s+/u', ' ', trim( (string) $text ) );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $t, 'UTF-8' ) : strtolower( (string) $t );
}

function sseo_health_duplicate_groups( $map ) {
	$groups = array();
	if ( is_array( $map ) ) {
		foreach ( $map as $id => $text ) {
			if ( ! is_scalar( $text ) ) {
				continue;
			}
			$norm = sseo_health_normalize_compare_text( $text );
			if ( '' === $norm ) {
				continue;
			}
			if ( ! isset( $groups[ $norm ] ) ) {
				$groups[ $norm ] = array( 'text' => trim( (string) $text ), 'ids' => array() );
			}
			$groups[ $norm ]['ids'][] = (int) $id;
		}
	}
	$out = array();
	foreach ( $groups as $g ) {
		if ( count( $g['ids'] ) > 1 ) {
			$out[] = $g;
		}
	}
	usort(
		$out,
		function ( $a, $b ) {
			$c = count( $b['ids'] ) <=> count( $a['ids'] );
			return 0 !== $c ? $c : strcmp( $a['text'], $b['text'] );
		}
	);
	return $out;
}

function sseo_health_missing_alt_srcs( $html ) {
	$out = array();
	if ( preg_match_all( '/<img\b[^>]*>/i', (string) $html, $tags ) ) {
		foreach ( $tags[0] as $tag ) {
			if ( '' === trim( sseo_sitemap_img_attr( $tag, 'alt' ) ) ) {
				$out[] = sseo_sitemap_img_attr( $tag, 'src' );
			}
		}
	}
	return $out;
}

function sseo_health_missing_alt_count( $html, $featured_alt = null ) {
	$count = count( sseo_health_missing_alt_srcs( $html ) );
	if ( null !== $featured_alt && '' === trim( (string) $featured_alt ) ) {
		$count++;
	}
	return $count;
}

function sseo_health_rank_missing_alt( $rows, $limit = 20 ) {
	$clean = array();
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			if ( is_array( $row ) && isset( $row['count'] ) && (int) $row['count'] > 0 ) {
				$clean[] = $row;
			}
		}
	}
	usort(
		$clean,
		function ( $a, $b ) {
			return (int) $b['count'] <=> (int) $a['count'];
		}
	);
	return array_slice( $clean, 0, max( 1, (int) $limit ) );
}

/* WordPress scan. */

// Dotted paths of saved schema fields whose string values hold a template variable.
function sseo_health_schema_var_fields( $schema ) {
	$found = array();
	if ( ! is_array( $schema ) || ! isset( $schema['fields'] ) || ! is_array( $schema['fields'] ) ) {
		return $found;
	}
	foreach ( $schema['fields'] as $type => $fields ) {
		if ( ! is_array( $fields ) ) {
			continue;
		}
		foreach ( $fields as $key => $value ) {
			sseo_health_schema_var_walk( $value, $type . '.' . $key, $found );
		}
	}
	return $found;
}

// Recursive walker for sseo_health_schema_var_fields().
function sseo_health_schema_var_walk( $value, $path, &$found ) {
	if ( is_string( $value ) ) {
		if ( sseo_schema_has_template_var( $value ) ) {
			$found[] = $path;
		}
		return;
	}
	if ( is_array( $value ) ) {
		foreach ( $value as $key => $item ) {
			sseo_health_schema_var_walk( $item, $path . '.' . $key, $found );
		}
	}
}

function sseo_health_run_scan() {
	$types = array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) );
	$ids   = get_posts(
		array(
			'post_type'      => array_values( $types ),
			'post_status'    => 'publish',
			'posts_per_page' => SSEO_HEALTH_MAX_POSTS,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);
	$posts = array();
	$thumb_map = array();
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$posts[] = array(
			'id'      => (int) $id,
			'path'    => (string) parse_url( get_permalink( $id ), PHP_URL_PATH ),
			'content' => (string) $post->post_content,
			'title'   => get_the_title( $id ),
			'edit'    => get_edit_post_link( $id, 'raw' ),
			'seo_title' => (string) get_post_meta( $id, '_sseo_title', true ),
			'seo_desc'  => (string) get_post_meta( $id, '_sseo_desc', true ),
			'schema'    => get_post_meta( $id, '_sseo_schema', true ),
		);
		$thumb_map[ (int) $id ] = (int) get_post_thumbnail_id( $id );
	}

	$counts  = sseo_count_inbound_links( $posts );
	$orphans = array();
	foreach ( $posts as $p ) {
		$c = isset( $counts[ $p['id'] ] ) ? $counts[ $p['id'] ] : 0;
		if ( $c < 2 ) {
			$orphans[] = array(
				'id'      => $p['id'],
				'title'   => $p['title'],
				'path'    => $p['path'],
				'edit'    => $p['edit'],
				'inbound' => $c,
			);
		}
	}
	usort( $orphans, function ( $a, $b ) {
		return $a['inbound'] <=> $b['inbound'];
	} );

	$dupes = array();
	foreach ( sseo_featured_duplicate_groups( $thumb_map ) as $thumb_id => $post_ids ) {
		$group = array(
			'thumb_id'  => $thumb_id,
			'thumb_url' => wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) ?: '',
			'posts'     => array(),
		);
		foreach ( $post_ids as $pid ) {
			$group['posts'][] = array(
				'id'    => $pid,
				'title' => get_the_title( $pid ),
				'edit'  => get_edit_post_link( $pid, 'raw' ),
			);
		}
		$dupes[] = $group;
	}

	$by_id         = array();
	$title_map     = array();
	$title_sources = array();
	$desc_map      = array();
	$alt_rows      = array();
	foreach ( $posts as $p ) {
		$by_id[ $p['id'] ] = $p;
		$effective = sseo_health_effective_title( $p['seo_title'], $p['title'] );
		if ( '' !== $effective['text'] ) {
			$title_map[ $p['id'] ]     = $effective['text'];
			$title_sources[ $p['id'] ] = $effective['source'];
		}
		if ( '' !== trim( $p['seo_desc'] ) ) {
			$desc_map[ $p['id'] ] = $p['seo_desc'];
		}
		$thumb_id     = isset( $thumb_map[ $p['id'] ] ) ? $thumb_map[ $p['id'] ] : 0;
		$featured_alt = null;
		if ( $thumb_id ) {
			$featured_alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
		}
		$missing = sseo_health_missing_alt_count( $p['content'], $featured_alt );
		if ( $missing > 0 ) {
			$alt_rows[] = array(
				'id'    => $p['id'],
				'title' => $p['title'],
				'edit'  => $p['edit'],
				'count' => $missing,
			);
		}
	}
	$dup_titles = array();
	foreach ( sseo_health_duplicate_groups( $title_map ) as $g ) {
		$group = array( 'text' => $g['text'], 'posts' => array() );
		foreach ( $g['ids'] as $pid ) {
			$group['posts'][] = array(
				'id'     => $pid,
				'title'  => isset( $by_id[ $pid ] ) ? $by_id[ $pid ]['title'] : '',
				'edit'   => isset( $by_id[ $pid ] ) ? $by_id[ $pid ]['edit'] : '',
				'source' => isset( $title_sources[ $pid ] ) ? $title_sources[ $pid ] : '',
			);
		}
		$dup_titles[] = $group;
	}
	$dup_descs = array();
	foreach ( sseo_health_duplicate_groups( $desc_map ) as $g ) {
		$group = array( 'text' => $g['text'], 'posts' => array() );
		foreach ( $g['ids'] as $pid ) {
			$group['posts'][] = array(
				'id'    => $pid,
				'title' => isset( $by_id[ $pid ] ) ? $by_id[ $pid ]['title'] : '',
				'edit'  => isset( $by_id[ $pid ] ) ? $by_id[ $pid ]['edit'] : '',
			);
		}
		$dup_descs[] = $group;
	}

	$schema_var_rows = array();
	foreach ( $posts as $p ) {
		$hit_fields = sseo_health_schema_var_fields( isset( $p['schema'] ) ? $p['schema'] : null );
		if ( $hit_fields ) {
			$schema_var_rows[] = array(
				'id'     => $p['id'],
				'title'  => $p['title'],
				'path'   => $p['path'],
				'edit'   => $p['edit'],
				'fields' => $hit_fields,
			);
		}
	}

	$result = array(
		'scanned'   => count( $posts ),
		'scanned_at' => current_time( 'mysql' ),
		'orphans'   => $orphans,
		'dupes'     => $dupes,
		'dup_titles' => $dup_titles,
		'dup_descs'  => $dup_descs,
		'missing_alt' => sseo_health_rank_missing_alt( $alt_rows, 20 ),
		'schema_template_vars' => $schema_var_rows,
		'capped'    => count( $ids ) >= SSEO_HEALTH_MAX_POSTS,
	);
	set_transient( SSEO_HEALTH_CACHE_KEY, $result, 12 * HOUR_IN_SECONDS );
	return $result;
}

/* Admin. */

add_action( 'admin_menu', 'sseo_health_menu', 20 );
function sseo_health_menu() {
	add_submenu_page(
		'soradigital-seo-optimizer',
		__( 'Content Health — SoraDigital SEO Optimizer', 'soradigital-seo-optimizer' ),
		__( 'Content Health', 'soradigital-seo-optimizer' ),
		sseo_admin_capability(),
		'soradigital-seo-optimizer-health',
		'sseo_render_health_page'
	);
}

/** Reads and clamps the per-section page numbers for the Content Health lists. */
function sseo_health_section_pages( $sections ) {
	$pages = array();
	foreach ( $sections as $slug => $rows ) {
		$total_pages    = max( 1, (int) ceil( count( $rows ) / SSEO_HEALTH_PER_PAGE ) );
		$param          = 'sseo_hp_' . $slug;
		$paged          = isset( $_GET[ $param ] ) ? absint( $_GET[ $param ] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$pages[ $slug ] = min( max( 1, $paged ), $total_pages );
	}
	return $pages;
}

/** Returns the page slice and pagination links for one Content Health section. */
function sseo_health_paginate( $rows, $slug, $section_pages ) {
	$total_pages = max( 1, (int) ceil( count( $rows ) / SSEO_HEALTH_PER_PAGE ) );
	$paged       = isset( $section_pages[ $slug ] ) ? (int) $section_pages[ $slug ] : 1;
	$links       = '';
	if ( $total_pages > 1 ) {
		$base = admin_url( 'admin.php?page=soradigital-seo-optimizer-health' );
		foreach ( $section_pages as $other_slug => $other_page ) {
			if ( $other_slug !== $slug && (int) $other_page > 1 ) {
				$base .= '&sseo_hp_' . $other_slug . '=' . (int) $other_page;
			}
		}
		$base .= '&sseo_hp_' . $slug . '=%#%#sseo-tab-' . $slug;
		$links = paginate_links(
			array(
				'base'      => $base,
				'format'    => '',
				'current'   => $paged,
				'total'     => $total_pages,
				'prev_text' => __( '« Previous', 'soradigital-seo-optimizer' ),
				'next_text' => __( 'Next »', 'soradigital-seo-optimizer' ),
				'type'      => 'plain',
			)
		);
	}
	return array( array_slice( $rows, ( $paged - 1 ) * SSEO_HEALTH_PER_PAGE, SSEO_HEALTH_PER_PAGE ), $links );
}

function sseo_render_health_page() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$notice = null;
	if ( isset( $_POST['sseo_health_action'] ) && 'rescan' === $_POST['sseo_health_action'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'sseo_health' );
		delete_transient( SSEO_HEALTH_CACHE_KEY );
		$result = sseo_health_run_scan();
		$notice = sprintf( __( 'Scan complete: %d posts checked.', 'soradigital-seo-optimizer' ), $result['scanned'] );
	} elseif ( isset( $_POST['sseo_health_action'] ) && 'auto_alt' === $_POST['sseo_health_action'] && function_exists( 'sseo_auto_alt_run' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'sseo_health' );
		$run    = sseo_auto_alt_run();
		$notice = sprintf( __( 'Alt text generated for %1$d images, %2$d skipped (of %3$d scanned); %4$d remaining.', 'soradigital-seo-optimizer' ), $run['filled'], $run['skipped'], $run['scanned'], $run['remaining'] );
		$result = get_transient( SSEO_HEALTH_CACHE_KEY );
	} else {
		$result = get_transient( SSEO_HEALTH_CACHE_KEY );
	}

	echo '<div class="wrap">';
	sseo_page_header( __( 'Content Health', 'soradigital-seo-optimizer' ), __( 'Orphan content, duplicates and missing alt text at a glance.', 'soradigital-seo-optimizer' ) );
	if ( $notice ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
	}
	echo '<form method="post" style="margin:12px 0;">';
	wp_nonce_field( 'sseo_health' );
	echo '<input type="hidden" name="sseo_health_action" value="rescan">';
	echo '<button class="button button-primary" type="submit">' . esc_html__( 'Scan Now', 'soradigital-seo-optimizer' ) . '</button></form>';
	echo '<p style="color:#666;">' . wp_kses_post( sprintf( __( 'Method: inbound internal links are counted from <code>href</code> attributes in the <code>post_content</code> of published posts (one source post contributes at most 1 per target; self-links are ignored). At most %s of the newest posts are scanned. Results are cached for 12 hours. Links from menus/widgets/sidebars are not counted — this list holds candidates for contextual link stitching, not a verdict.', 'soradigital-seo-optimizer' ), esc_html( (string) SSEO_HEALTH_MAX_POSTS ) ) ) . '</p>';
	echo '<p style="color:#666;">' . esc_html__( 'The duplicate checks compare the effective SEO title (the SEO title meta, falling back to the WordPress post title) and the meta description across all scanned posts. The alt-text check counts body images with a missing or empty alt attribute, plus a featured image without alt text.', 'soradigital-seo-optimizer' ) . '</p>';

	if ( ! is_array( $result ) ) {
		echo '<p>' . wp_kses_post( sprintf( __( 'No scan results yet. Click %s.', 'soradigital-seo-optimizer' ), '<strong>' . esc_html__( 'Scan Now', 'soradigital-seo-optimizer' ) . '</strong>' ) ) . '</p></div>';
		return;
	}

	echo '<p>' . sprintf( esc_html__( 'Scan results from %1$s — %2$s posts checked', 'soradigital-seo-optimizer' ), esc_html( $result['scanned_at'] ), esc_html( (string) $result['scanned'] ) ) . ( $result['capped'] ? esc_html__( ' (maximum limit reached; older posts were not included)', 'soradigital-seo-optimizer' ) : '' ) . '.</p>';

	$dup_titles        = isset( $result['dup_titles'] ) && is_array( $result['dup_titles'] ) ? $result['dup_titles'] : array();
	$dup_descs         = isset( $result['dup_descs'] ) && is_array( $result['dup_descs'] ) ? $result['dup_descs'] : array();
	$missing_alt       = isset( $result['missing_alt'] ) && is_array( $result['missing_alt'] ) ? $result['missing_alt'] : array();
	$schema_vars       = isset( $result['schema_template_vars'] ) && is_array( $result['schema_template_vars'] ) ? $result['schema_template_vars'] : array();
	$sseo_health_pages = sseo_health_section_pages(
		array(
			'inbound'          => $result['orphans'],
			'dup-images'       => $result['dupes'],
			'dup-titles'       => $dup_titles,
			'dup-descriptions' => $dup_descs,
			'missing-alt'      => $missing_alt,
			'schema-vars'      => $schema_vars,
		)
	);

	$sseo_health_tabs = array(
		'inbound'          => array( 'dashicons-admin-links', __( 'Inbound Links', 'soradigital-seo-optimizer' ) ),
		'dup-images'       => array( 'dashicons-format-image', __( 'Duplicate Featured Images', 'soradigital-seo-optimizer' ) ),
		'dup-titles'       => array( 'dashicons-editor-alignleft', __( 'Duplicate SEO Titles', 'soradigital-seo-optimizer' ) ),
		'dup-descriptions' => array( 'dashicons-editor-paragraph', __( 'Duplicate Meta Descriptions', 'soradigital-seo-optimizer' ) ),
		'missing-alt'      => array( 'dashicons-images-alt2', __( 'Images Without Alt Text', 'soradigital-seo-optimizer' ) ),
		'schema-vars'      => array( 'dashicons-editor-code', __( 'Schema Template Variables', 'soradigital-seo-optimizer' ) ),
	);
	echo '<div class="sseo-settings-tabs" id="sseo-health-tabs">';
	echo '<div class="sseo-tabs-nav" role="tablist" aria-label="' . esc_attr__( 'Content Health', 'soradigital-seo-optimizer' ) . '">';
	$sseo_first_tab = true;
	foreach ( $sseo_health_tabs as $sseo_tab_slug => $sseo_tab_def ) {
		echo '<button type="button" role="tab" id="sseo-tab-' . esc_attr( $sseo_tab_slug ) . '" aria-controls="sseo-panel-' . esc_attr( $sseo_tab_slug ) . '" aria-selected="' . ( $sseo_first_tab ? 'true' : 'false' ) . '" class="sseo-tab' . ( $sseo_first_tab ? ' is-active' : '' ) . '" data-sseo-tab="' . esc_attr( $sseo_tab_slug ) . '"><span class="dashicons ' . esc_attr( $sseo_tab_def[0] ) . '" aria-hidden="true"></span>' . esc_html( $sseo_tab_def[1] ) . '</button>';
		$sseo_first_tab = false;
	}
	echo '</div>';
	echo '<div class="sseo-tabs-panels">';
	echo '<section role="tabpanel" id="sseo-panel-inbound" aria-labelledby="sseo-tab-inbound" class="sseo-tab-panel is-active">';
	echo '<h2>' . sprintf( esc_html__( 'Posts with Inbound Links < 2 (%d)', 'soradigital-seo-optimizer' ), count( $result['orphans'] ) ) . '</h2>';
	if ( ! $result['orphans'] ) {
		echo '<p>' . esc_html__( 'Clean — every post has at least 2 inbound internal links.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		list( $sseo_page_rows, $sseo_page_links ) = sseo_health_paginate( $result['orphans'], 'inbound', $sseo_health_pages );
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
		echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Title', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Path', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Inbound Links', 'soradigital-seo-optimizer' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $sseo_page_rows as $o ) {
			echo '<tr><td>' . esc_html( $o['title'] ) . '</td><td>' . esc_html( $o['path'] ) . '</td><td>' . esc_html( (string) $o['inbound'] ) . '</td><td><a class="button button-small" href="' . esc_url( $o['edit'] ) . '">' . esc_html__( 'Edit', 'soradigital-seo-optimizer' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
	}

	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-dup-images" aria-labelledby="sseo-tab-dup-images" class="sseo-tab-panel">';
	echo '<h2 style="margin-top:26px;">' . sprintf( esc_html__( 'Duplicate Featured Images (%d images)', 'soradigital-seo-optimizer' ), count( $result['dupes'] ) ) . '</h2>';
	if ( ! $result['dupes'] ) {
		echo '<p>' . esc_html__( 'Clean — no featured image is used by more than one post.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		list( $sseo_page_rows, $sseo_page_links ) = sseo_health_paginate( $result['dupes'], 'dup-images', $sseo_health_pages );
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
		echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Image', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Used by', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
		foreach ( $sseo_page_rows as $d ) {
			echo '<tr><td>';
			if ( $d['thumb_url'] ) {
				echo '<img src="' . esc_url( $d['thumb_url'] ) . '" style="max-width:120px;height:auto;" alt="">';
			}
			echo '<br><span style="color:#666;">' . sprintf( esc_html__( 'Attachment #%s', 'soradigital-seo-optimizer' ), esc_html( (string) $d['thumb_id'] ) ) . '</span></td><td>';
			foreach ( $d['posts'] as $p ) {
				echo '<a href="' . esc_url( $p['edit'] ) . '">' . esc_html( $p['title'] ) . '</a><br>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
	}

	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-dup-titles" aria-labelledby="sseo-tab-dup-titles" class="sseo-tab-panel">';
	echo '<h2 style="margin-top:26px;">' . sprintf( esc_html__( 'Duplicate SEO Titles (%d groups)', 'soradigital-seo-optimizer' ), count( $dup_titles ) ) . '</h2>';
	if ( ! $dup_titles ) {
		echo '<p>' . esc_html__( 'Clean — no SEO title is shared by more than one post.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		list( $sseo_page_rows, $sseo_page_links ) = sseo_health_paginate( $dup_titles, 'dup-titles', $sseo_health_pages );
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
		echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Duplicated Title', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Used by', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
		foreach ( $sseo_page_rows as $g ) {
			echo '<tr><td>' . esc_html( $g['text'] ) . '</td><td>';
			foreach ( $g['posts'] as $p ) {
				$source_label = 'seo' === $p['source'] ? __( 'SEO title', 'soradigital-seo-optimizer' ) : __( 'Post title', 'soradigital-seo-optimizer' );
				echo '<a href="' . esc_url( $p['edit'] ) . '">' . esc_html( $p['title'] ) . '</a> <span style="color:#666;">(' . esc_html( $source_label ) . ')</span><br>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
	}

	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-dup-descriptions" aria-labelledby="sseo-tab-dup-descriptions" class="sseo-tab-panel">';
	echo '<h2 style="margin-top:26px;">' . sprintf( esc_html__( 'Duplicate Meta Descriptions (%d groups)', 'soradigital-seo-optimizer' ), count( $dup_descs ) ) . '</h2>';
	if ( ! $dup_descs ) {
		echo '<p>' . esc_html__( 'Clean — no meta description is shared by more than one post.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		list( $sseo_page_rows, $sseo_page_links ) = sseo_health_paginate( $dup_descs, 'dup-descriptions', $sseo_health_pages );
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
		echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Duplicated Description', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Used by', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
		foreach ( $sseo_page_rows as $g ) {
			echo '<tr><td>' . esc_html( $g['text'] ) . '</td><td>';
			foreach ( $g['posts'] as $p ) {
				echo '<a href="' . esc_url( $p['edit'] ) . '">' . esc_html( $p['title'] ) . '</a><br>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
	}

	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-missing-alt" aria-labelledby="sseo-tab-missing-alt" class="sseo-tab-panel">';
	if ( function_exists( 'sseo_auto_alt_preview' ) ) {
		$auto_alt = sseo_auto_alt_preview();
		echo '<h3>' . esc_html__( 'Auto Alt Text', 'soradigital-seo-optimizer' ) . '</h3>';
		echo '<p style="color:#666;max-width:860px;">' . esc_html__( 'Generate alt text for media-library images that have none, from the attachment title or file name. Existing alt text is never overwritten, and camera-style or hash-like file names are skipped.', 'soradigital-seo-optimizer' ) . '</p>';
		echo '<p>' . sprintf( esc_html__( 'Images without alt text in the media library: %d', 'soradigital-seo-optimizer' ), (int) $auto_alt['total'] ) . '</p>';
		if ( $auto_alt['samples'] ) {
			echo '<p style="color:#666;">' . esc_html__( 'Preview:', 'soradigital-seo-optimizer' ) . '</p>';
			echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:860px;"><thead><tr><th>' . esc_html__( 'Image', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'File Name', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Generated Alt Text', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
			foreach ( $auto_alt['samples'] as $sample ) {
				echo '<tr><td>';
				if ( $sample['thumb'] ) {
					echo '<img src="' . esc_url( $sample['thumb'] ) . '" style="max-width:80px;height:auto;" alt="">';
				}
				echo '</td><td>' . esc_html( $sample['filename'] ) . '</td><td>' . ( '' !== $sample['alt'] ? esc_html( $sample['alt'] ) : '<span style="color:#666;">' . esc_html__( '(skipped — meaningless file name)', 'soradigital-seo-optimizer' ) . '</span>' ) . '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		echo '<form method="post" style="margin:12px 0;">';
		wp_nonce_field( 'sseo_health' );
		echo '<input type="hidden" name="sseo_health_action" value="auto_alt">';
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'One run fills at most %d images that still need alt text; images with meaningless file names are skipped without using up the batch, so repeated runs always move forward.', 'soradigital-seo-optimizer' ), SSEO_AUTO_ALT_BATCH_MAX ) ) . '</p>';
		echo '<button class="button button-primary" type="submit">' . esc_html__( 'Generate Alt Text', 'soradigital-seo-optimizer' ) . '</button></form>';
	}
	echo '<h2 style="margin-top:26px;">' . sprintf( esc_html__( 'Images Without Alt Text (%d posts)', 'soradigital-seo-optimizer' ), count( $missing_alt ) ) . '</h2>';
	if ( ! $missing_alt ) {
		echo '<p>' . esc_html__( 'Clean — every image in the scanned posts has alt text.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		list( $sseo_page_rows, $sseo_page_links ) = sseo_health_paginate( $missing_alt, 'missing-alt', $sseo_health_pages );
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
		echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Title', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Images missing alt', 'soradigital-seo-optimizer' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $sseo_page_rows as $row ) {
			echo '<tr><td>' . esc_html( $row['title'] ) . '</td><td>' . esc_html( (string) $row['count'] ) . '</td><td><a class="button button-small" href="' . esc_url( $row['edit'] ) . '">' . esc_html__( 'Edit', 'soradigital-seo-optimizer' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
	}

	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-schema-vars" aria-labelledby="sseo-tab-schema-vars" class="sseo-tab-panel">';
	echo '<h2 style="margin-top:26px;">' . sprintf( esc_html__( 'Schema Fields with Template Variables (%d posts)', 'soradigital-seo-optimizer' ), count( $schema_vars ) ) . '</h2>';
	if ( ! $schema_vars ) {
		echo '<p>' . esc_html__( 'Clean — no saved schema field contains a template variable.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		list( $sseo_page_rows, $sseo_page_links ) = sseo_health_paginate( $schema_vars, 'schema-vars', $sseo_health_pages );
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
		echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Title', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Path', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Fields', 'soradigital-seo-optimizer' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $sseo_page_rows as $row ) {
			echo '<tr><td>' . esc_html( $row['title'] ) . '</td><td>' . esc_html( $row['path'] ) . '</td><td>' . esc_html( implode( ', ', $row['fields'] ) ) . '</td><td><a class="button button-small" href="' . esc_url( $row['edit'] ) . '">' . esc_html__( 'Edit', 'soradigital-seo-optimizer' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
		if ( $sseo_page_links ) {
			echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $sseo_page_links ) . '</div></div>';
		}
	}
	echo '</section></div></div></div>';
}
