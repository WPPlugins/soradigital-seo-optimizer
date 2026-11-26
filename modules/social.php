<?php
/** Social module: Open Graph and Twitter Card tags. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sseo_first_content_image( $html ) {
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $html, $m ) ) {
		return $m[1];
	}
	return '';
}

function sseo_pick_og_image( $ctx ) {
	$settings = $ctx['settings'];
	if ( ! empty( $ctx['og_image'] ) ) {
		return $ctx['og_image'];
	}
	if ( ! empty( $ctx['featured_image'] ) ) {
		return $ctx['featured_image'];
	}
	$from_content = sseo_first_content_image( isset( $ctx['content_html'] ) ? $ctx['content_html'] : '' );
	if ( '' !== $from_content ) {
		return $from_content;
	}
	if ( ! empty( $settings['default_og_image'] ) ) {
		return $settings['default_og_image'];
	}
	if ( ! empty( $settings['org_logo'] ) ) {
		return $settings['org_logo'];
	}
	return '';
}

function sseo_build_social_tags( $ctx, $meta ) {
	$settings = $ctx['settings'];
	$og_title = ! empty( $ctx['og_title'] ) ? $ctx['og_title'] : $meta['title'];
	$og_desc  = ! empty( $ctx['og_desc'] ) ? $ctx['og_desc'] : $meta['description'];
	$image    = sseo_pick_og_image( $ctx );
	$type     = 'post' === $ctx['post_type'] ? 'article' : 'website';

	$tags = array(
		array( 'property', 'og:type', $type ),
		array( 'property', 'og:title', $og_title ),
		array( 'property', 'og:description', $og_desc ),
		array( 'property', 'og:url', $meta['canonical'] ),
		array( 'property', 'og:site_name', $ctx['sitename'] ),
		array( 'name', 'twitter:card', 'summary_large_image' ),
		array( 'name', 'twitter:title', $og_title ),
		array( 'name', 'twitter:description', $og_desc ),
	);
	if ( '' !== $image ) {
		$tags[] = array( 'property', 'og:image', $image );
		$tags[] = array( 'name', 'twitter:image', $image );
	}
	$tw = trim( (string) $settings['twitter_username'] );
	if ( '' !== $tw ) {
		if ( '@' !== $tw[0] ) {
			$tw = '@' . $tw;
		}
		$tags[] = array( 'name', 'twitter:site', $tw );
	}
	if ( 'article' === $type ) {
		if ( ! empty( $ctx['date_published'] ) ) {
			$tags[] = array( 'property', 'article:published_time', $ctx['date_published'] );
		}
		if ( ! empty( $ctx['date_modified'] ) ) {
			$tags[] = array( 'property', 'article:modified_time', $ctx['date_modified'] );
		}
		if ( ! empty( $ctx['author'] ) ) {
			$tags[] = array( 'property', 'article:author', $ctx['author'] );
		}
	}
	$out = array();
	foreach ( $tags as $t ) {
		if ( '' === (string) $t[2] && 'twitter:card' !== $t[1] ) {
			continue;
		}
		$out[] = $t;
	}
	return $out;
}

function sseo_build_archive_social_tags( $ctx, $data ) {
	$settings = $ctx['settings'];
	$image    = '';
	if ( ! empty( $settings['default_og_image'] ) ) {
		$image = (string) $settings['default_og_image'];
	} elseif ( ! empty( $settings['org_logo'] ) ) {
		$image = (string) $settings['org_logo'];
	}
	$tags = array(
		array( 'property', 'og:type', $data['og_type'] ),
		array( 'property', 'og:title', $data['title'] ),
		array( 'property', 'og:description', $data['description'] ),
		array( 'property', 'og:url', $data['canonical'] ),
		array( 'property', 'og:site_name', $ctx['sitename'] ),
		array( 'name', 'twitter:card', 'summary_large_image' ),
		array( 'name', 'twitter:title', $data['title'] ),
		array( 'name', 'twitter:description', $data['description'] ),
	);
	if ( '' !== $image ) {
		$tags[] = array( 'property', 'og:image', $image );
		$tags[] = array( 'name', 'twitter:image', $image );
	}
	$tw = trim( (string) $settings['twitter_username'] );
	if ( '' !== $tw ) {
		if ( '@' !== $tw[0] ) {
			$tw = '@' . $tw;
		}
		$tags[] = array( 'name', 'twitter:site', $tw );
	}
	$out = array();
	foreach ( $tags as $t ) {
		if ( '' === (string) $t[2] && 'twitter:card' !== $t[1] ) {
			continue;
		}
		$out[] = $t;
	}
	return $out;
}

add_action( 'wp_head', 'sseo_output_social_tags', 3 );
function sseo_output_social_tags() {
	if ( ! sseo_head_enabled() ) {
		return;
	}
	$ctx = sseo_current_singular_context();
	if ( null === $ctx ) {
		$archive = sseo_current_archive_data();
		if ( null === $archive ) {
			return;
		}
		if ( in_array( $archive['ctx']['context'], array( 'search', 'notfound' ), true ) ) {
			return;
		}
		foreach ( sseo_build_archive_social_tags( $archive['ctx'], $archive['data'] ) as $t ) {
			echo '<meta ' . esc_attr( $t[0] ) . '="' . esc_attr( $t[1] ) . '" content="' . esc_attr( $t[2] ) . '">' . "\n";
		}
		return;
	}
	$ctx['og_title'] = (string) get_post_meta( $ctx['post_id'], '_sseo_og_title', true );
	$ctx['og_desc']  = (string) get_post_meta( $ctx['post_id'], '_sseo_og_desc', true );
	$ctx['og_image'] = (string) get_post_meta( $ctx['post_id'], '_sseo_og_image', true );
	$meta = sseo_build_meta( $ctx );
	foreach ( sseo_build_social_tags( $ctx, $meta ) as $t ) {
		echo '<meta ' . esc_attr( $t[0] ) . '="' . esc_attr( $t[1] ) . '" content="' . esc_attr( $t[2] ) . '">' . "\n";
	}
}
