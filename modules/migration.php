<?php
/** Migration module: import meta, redirects and schema from a previous SEO plugin. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_MIGRATION_LOG_OPTION', 'sseo_migration_log' );
define( 'SSEO_MIGRATION_BATCH_MAX', 500 );
define( 'SSEO_MIGRATION_SCHEMA_BATCH_MAX', 200 );

/* Meta mapping. */

function sseo_migrate_primary_prefix() {
	return 'rank_math';
}

function sseo_migrate_key_map() {
	return array(
		'_sseo_title'     => array( 'rank_math_title', '_yoast_wpseo_title', '_aioseo_title' ),
		'_sseo_desc'      => array( 'rank_math_description', '_yoast_wpseo_metadesc', '_aioseo_description' ),
		'_sseo_keyword'   => array( 'rank_math_focus_keyword', '_yoast_wpseo_focuskw', '_aioseo_keywords' ),
		'_sseo_canonical' => array( 'rank_math_canonical_url', '_yoast_wpseo_canonical', '_aioseo_canonical' ),
		'_sseo_robots'    => array( 'rank_math_robots', null, '_aioseo_robots' ),
		'_sseo_og_title'  => array( 'rank_math_facebook_title', '_yoast_wpseo_opengraph-title', '_aioseo_og_title' ),
		'_sseo_og_desc'   => array( 'rank_math_facebook_description', '_yoast_wpseo_opengraph-description', '_aioseo_og_description' ),
		'_sseo_og_image'  => array( 'rank_math_facebook_image', '_yoast_wpseo_opengraph-image', '_aioseo_og_image' ),
	);
}

function sseo_migrate_source_keys() {
	$keys = array();
	foreach ( sseo_migrate_key_map() as $pair ) {
		foreach ( $pair as $key ) {
			if ( null !== $key && '' !== $key ) {
				$keys[] = $key;
			}
		}
	}
	return array_values( array_unique( $keys ) );
}

function sseo_migrate_first_value( $src, $keys ) {
	foreach ( $keys as $key ) {
		if ( null === $key || ! array_key_exists( $key, $src ) ) {
			continue;
		}
		$value = $src[ $key ];
		if ( is_array( $value ) ) {
			if ( ! empty( $value ) ) {
				return $value;
			}
			continue;
		}
		if ( '' !== trim( (string) $value ) ) {
			return $value;
		}
	}
	return null;
}

function sseo_migrate_map_robots( $raw ) {
	$allowed = array( 'noindex', 'nofollow', 'noarchive', 'nosnippet', 'noimageindex' );
	$pieces  = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
	$flags   = array();
	foreach ( $pieces as $piece ) {
		$piece = strtolower( trim( (string) $piece ) );
		if ( in_array( $piece, $allowed, true ) && ! in_array( $piece, $flags, true ) ) {
			$flags[] = $piece;
		}
	}
	return implode( ',', $flags );
}

function sseo_migrate_aioseo_truthy( $value ) {
	return in_array( $value, array( 1, '1', true, 'true', 'yes' ), true );
}

function sseo_migrate_aioseo_keywords_string( $raw ) {
	if ( is_array( $raw ) ) {
		$list = $raw;
	} elseif ( is_string( $raw ) && '' !== trim( $raw ) ) {
		$trimmed = trim( $raw );
		$list    = null;
		if ( '[' === substr( $trimmed, 0, 1 ) ) {
			$decoded = json_decode( $trimmed, true );
			if ( is_array( $decoded ) ) {
				$list = $decoded;
			}
		}
		if ( null === $list && 0 === strpos( $trimmed, 'a:' ) ) {
			$un = @unserialize( $trimmed, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
			if ( is_array( $un ) ) {
				$list = $un;
			}
		}
		if ( null === $list ) {
			$list = explode( ',', $trimmed );
		}
	} else {
		return '';
	}
	$phrases = array();
	foreach ( (array) $list as $item ) {
		if ( is_array( $item ) ) {
			$item = isset( $item['label'] ) ? $item['label'] : ( isset( $item['keyword'] ) ? $item['keyword'] : '' );
		}
		$item = trim( (string) $item );
		if ( '' !== $item ) {
			$phrases[] = $item;
		}
	}
	return implode( ', ', $phrases );
}

function sseo_migrate_normalize_aioseo_row( array $row ): array {
	$out = array();
	$get = function ( $key ) use ( $row ) {
		return isset( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : '';
	};
	if ( '' !== $get( 'title' ) ) {
		$out['_aioseo_title'] = $get( 'title' );
	}
	if ( '' !== $get( 'description' ) ) {
		$out['_aioseo_description'] = $get( 'description' );
	}
	$keywords = sseo_migrate_aioseo_keywords_string( isset( $row['keywords'] ) ? $row['keywords'] : '' );
	if ( '' !== $keywords ) {
		$out['_aioseo_keywords'] = $keywords;
	}
	if ( '' !== $get( 'canonical_url' ) ) {
		$out['_aioseo_canonical'] = $get( 'canonical_url' );
	}
	$og_title = '' !== $get( 'og_title' ) ? $get( 'og_title' ) : $get( 'twitter_title' );
	if ( '' !== $og_title ) {
		$out['_aioseo_og_title'] = $og_title;
	}
	$og_desc = '' !== $get( 'og_description' ) ? $get( 'og_description' ) : $get( 'twitter_description' );
	if ( '' !== $og_desc ) {
		$out['_aioseo_og_description'] = $og_desc;
	}
	if ( '' !== $get( 'og_image_url' ) ) {
		$out['_aioseo_og_image'] = $get( 'og_image_url' );
	}
	if ( ! sseo_migrate_aioseo_truthy( isset( $row['robots_default'] ) ? $row['robots_default'] : 0 ) ) {
		$flags    = array();
		$flag_map = array(
			'robots_noindex'      => 'noindex',
			'robots_nofollow'     => 'nofollow',
			'robots_noarchive'    => 'noarchive',
			'robots_nosnippet'    => 'nosnippet',
			'robots_noimageindex' => 'noimageindex',
		);
		foreach ( $flag_map as $col => $flag ) {
			if ( isset( $row[ $col ] ) && sseo_migrate_aioseo_truthy( $row[ $col ] ) ) {
				$flags[] = $flag;
			}
		}
		if ( $flags ) {
			$out['_aioseo_robots'] = $flags;
		}
	}
	return $out;
}

function sseo_migrate_map_post( array $src ): array {
	$out = array();
	foreach ( sseo_migrate_key_map() as $target => $pair ) {
		$value = sseo_migrate_first_value( $src, $pair );
		if ( null === $value ) {
			continue;
		}
		if ( '_sseo_robots' === $target ) {
			$robots = sseo_migrate_map_robots( $value );
			if ( '' !== $robots ) {
				$out[ $target ] = $robots;
			}
			continue;
		}
		if ( is_array( $value ) ) {
			$value = reset( $value );
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			continue;
		}
		if ( '_sseo_keyword' === $target ) {
			$parts = explode( ',', $value );
			$value = trim( (string) $parts[0] );
			if ( '' === $value ) {
				continue;
			}
		}
		$out[ $target ] = $value;
	}
	return $out;
}

function sseo_migrate_detect_sources( array $src ): array {
	$labels = array();
	foreach ( sseo_migrate_key_map() as $pair ) {
		if ( isset( $pair[0] ) && null !== sseo_migrate_first_value( $src, array( $pair[0] ) ) && ! in_array( __( 'primary', 'soradigital-seo-optimizer' ), $labels, true ) ) {
			$labels[] = __( 'primary', 'soradigital-seo-optimizer' );
		}
		if ( isset( $pair[1] ) && null !== $pair[1] && null !== sseo_migrate_first_value( $src, array( $pair[1] ) ) && ! in_array( 'Yoast', $labels, true ) ) {
			$labels[] = 'Yoast';
		}
		if ( isset( $pair[2] ) && null !== $pair[2] && null !== sseo_migrate_first_value( $src, array( $pair[2] ) ) && ! in_array( 'AIOSEO', $labels, true ) ) {
			$labels[] = 'AIOSEO';
		}
	}
	return $labels;
}

/* Redirect mapping. */

function sseo_migrate_redirect_source_table() {
	global $wpdb;
	return $wpdb->prefix . 'rank_math_redirections';
}

function sseo_migrate_aioseo_table() {
	global $wpdb;
	return $wpdb->prefix . 'aioseo_posts';
}

function sseo_migrate_supported_redirect_types() {
	return array( 301, 302, 307, 410, 451 );
}

function sseo_migrate_redirect_patterns( $sources_raw ) {
	$data = $sources_raw;
	if ( is_string( $data ) && '' !== trim( $data ) ) {
		$un   = @unserialize( $data, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
		$data = is_array( $un ) ? $un : array();
	}
	if ( ! is_array( $data ) ) {
		return array();
	}
	if ( isset( $data['pattern'] ) ) {
		$data = array( $data );
	}
	$out = array();
	foreach ( $data as $p ) {
		if ( ! is_array( $p ) ) {
			continue;
		}
		$pattern    = isset( $p['pattern'] ) ? trim( (string) $p['pattern'] ) : '';
		$comparison = isset( $p['comparison'] ) ? strtolower( trim( (string) $p['comparison'] ) ) : '';
		if ( '' === $pattern ) {
			continue;
		}
		$out[] = array(
			'pattern'    => $pattern,
			'comparison' => '' !== $comparison ? $comparison : 'exact',
		);
	}
	return $out;
}

function sseo_migrate_redirect_key( $source, $target ) {
	$src = sseo_normalize_path( $source );
	$tgt = trim( (string) $target );
	if ( '' !== $tgt && false === strpos( $tgt, '://' ) ) {
		$tgt = sseo_normalize_path( $tgt );
	}
	return $src . '|' . $tgt;
}

function sseo_migrate_map_redirect( array $row, array $existing_keys, array $supported_types, array $opts = array() ): array {
	$skip = function ( $reason ) {
		return array( 'action' => 'skip', 'reason' => $reason, 'data' => null );
	};
	$pattern     = isset( $row['pattern'] ) ? trim( (string) $row['pattern'] ) : '';
	$comparison  = isset( $row['comparison'] ) ? strtolower( trim( (string) $row['comparison'] ) ) : 'exact';
	$destination = isset( $row['destination'] ) ? trim( (string) $row['destination'] ) : '';
	$type        = isset( $row['type'] ) ? (int) $row['type'] : 0;
	$status      = isset( $row['status'] ) ? strtolower( trim( (string) $row['status'] ) ) : 'active';

	if ( '' === $pattern ) {
		return $skip( 'empty_source' );
	}
	$supported = array_map( 'intval', $supported_types );
	if ( ! in_array( $type, $supported, true ) ) {
		return $skip( 'type_unsupported' );
	}
	if ( '' === $destination && ! in_array( $type, array( 410, 451 ), true ) ) {
		return $skip( 'empty_destination' );
	}
	$active = 1;
	if ( 'active' !== $status ) {
		if ( empty( $opts['include_inactive'] ) ) {
			return $skip( 'inactive' );
		}
		$active = 0;
	}
	$is_wildcard = 0;
	if ( 'exact' === $comparison ) {
		$source = sseo_normalize_path( $pattern );
	} elseif ( 'start' === $comparison ) {
		$base        = sseo_normalize_path( $pattern );
		$source      = ( '/*' === substr( $base, -2 ) ) ? $base : rtrim( $base, '/' ) . '/*';
		$is_wildcard = 1;
	} else {
		return $skip( 'comparison_unsupported' );
	}
	if ( '/' === $source ) {
		return $skip( 'empty_source' );
	}
	if ( strlen( $source ) > SSEO_REDIRECT_KEY_MAX ) {
		return $skip( 'source_too_long' );
	}
	$validation = sseo_redirect_validate( $source, $destination, $type );
	if ( null !== $validation ) {
		return array( 'action' => 'skip', 'reason' => 'invalid', 'detail' => $validation, 'data' => null );
	}
	if ( in_array( sseo_migrate_redirect_key( $source, $destination ), $existing_keys, true ) ) {
		return $skip( 'duplicate' );
	}
	return array(
		'action' => 'insert',
		'reason' => 'ok',
		'data'   => array(
			'source'      => $source,
			'target'      => $destination,
			'type'        => $type,
			'hits'        => isset( $row['hits'] ) ? max( 0, (int) $row['hits'] ) : 0,
			'active'      => $active,
			'is_wildcard' => $is_wildcard,
			'origin'      => 'import',
		),
	);
}

function sseo_migrate_redirect_reason_labels() {
	return array(
		'empty_source'           => __( 'Empty source / could not be parsed', 'soradigital-seo-optimizer' ),
		'empty_destination'      => __( 'Empty destination', 'soradigital-seo-optimizer' ),
		'comparison_unsupported' => __( 'Unsupported match type (contains/end/regex)', 'soradigital-seo-optimizer' ),
		'type_unsupported'       => __( 'Unsupported status code', 'soradigital-seo-optimizer' ),
		'inactive'               => __( 'Inactive rule (not included)', 'soradigital-seo-optimizer' ),
		'duplicate'              => __( 'Duplicate (already in the SoraDigital SEO Optimizer table)', 'soradigital-seo-optimizer' ),
		'source_too_long'        => __( 'Source exceeds 191 characters (database column limit)', 'soradigital-seo-optimizer' ),
		'invalid'                => __( 'Failed redirect validation', 'soradigital-seo-optimizer' ),
	);
}

/* Schema mapping. */

function sseo_migrate_schema_source_key( $type ) {
	return 'rank_math_schema_' . $type;
}

function sseo_migrate_schema_simple_types() {
	return array( 'Article', 'BlogPosting', 'NewsArticle', 'Product' );
}

function sseo_migrate_schema_body_types() {
	return array( 'FAQPage', 'HowTo' );
}

function sseo_migrate_schema_unwrap( $raw ) {
	if ( is_array( $raw ) ) {
		return $raw;
	}
	if ( is_string( $raw ) && '' !== trim( $raw ) ) {
		$un = @unserialize( $raw, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
		if ( is_array( $un ) ) {
			return $un;
		}
	}
	return array();
}

function sseo_migrate_clean_line( $text ) {
	return trim( (string) preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
}

function sseo_migrate_extract_faq_questions( $data ): array {
	$data = sseo_migrate_schema_unwrap( $data );
	$list = array();
	if ( isset( $data['mainEntity'] ) && is_array( $data['mainEntity'] ) ) {
		$list = $data['mainEntity'];
	} elseif ( isset( $data['questions'] ) && is_array( $data['questions'] ) ) {
		$list = $data['questions'];
	}
	if ( isset( $list['name'] ) || isset( $list['acceptedAnswer'] ) ) {
		$list = array( $list );
	}
	$out = array();
	foreach ( $list as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$q = sseo_migrate_clean_line( isset( $item['name'] ) ? $item['name'] : ( isset( $item['q'] ) ? $item['q'] : '' ) );
		$a = '';
		if ( isset( $item['acceptedAnswer'] ) ) {
			$ans = $item['acceptedAnswer'];
			$a   = is_array( $ans ) ? ( isset( $ans['text'] ) ? $ans['text'] : '' ) : $ans;
		} elseif ( isset( $item['answer'] ) ) {
			$a = $item['answer'];
		} elseif ( isset( $item['a'] ) ) {
			$a = $item['a'];
		} elseif ( isset( $item['text'] ) ) {
			$a = $item['text'];
		}
		$a = sseo_migrate_clean_line( $a );
		if ( '' === $q || '' === $a ) {
			continue;
		}
		$out[] = array( 'q' => $q, 'a' => $a );
	}
	return $out;
}

function sseo_migrate_faq_shortcode( array $questions ): string {
	$blocks = array();
	foreach ( $questions as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$q = sseo_migrate_clean_line( isset( $item['q'] ) ? $item['q'] : ( isset( $item['name'] ) ? $item['name'] : '' ) );
		$a = sseo_migrate_clean_line( isset( $item['a'] ) ? $item['a'] : ( isset( $item['text'] ) ? $item['text'] : '' ) );
		if ( '' === $q || '' === $a ) {
			continue;
		}
		$blocks[] = 'Q: ' . $q . "\n" . 'A: ' . $a;
	}
	if ( ! $blocks ) {
		return '';
	}
	return "[sora_faq]\n" . implode( "\n\n", $blocks ) . "\n[/sora_faq]";
}

function sseo_migrate_extract_howto( $data ): array {
	$data  = sseo_migrate_schema_unwrap( $data );
	$out   = array(
		'title'       => sseo_migrate_clean_line( isset( $data['name'] ) ? $data['name'] : '' ),
		'description' => sseo_migrate_clean_line( isset( $data['description'] ) ? $data['description'] : '' ),
		'steps'       => array(),
	);
	$list = array();
	if ( isset( $data['step'] ) && is_array( $data['step'] ) ) {
		$list = $data['step'];
	} elseif ( isset( $data['itemListElement'] ) && is_array( $data['itemListElement'] ) ) {
		$list = $data['itemListElement'];
	}
	if ( isset( $list['name'] ) || isset( $list['text'] ) ) {
		$list = array( $list );
	}
	foreach ( $list as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$name = sseo_migrate_clean_line( isset( $item['name'] ) ? $item['name'] : '' );
		$text = sseo_migrate_clean_line( isset( $item['text'] ) ? $item['text'] : '' );
		if ( '' === $text ) {
			continue;
		}
		$out['steps'][] = array( 'name' => $name, 'text' => $text );
	}
	return $out;
}

function sseo_migrate_shortcode_attr( $value ) {
	return str_replace( array( '"', "\r", "\n" ), array( '&quot;', ' ', ' ' ), trim( (string) $value ) );
}

function sseo_migrate_howto_shortcode( array $steps, $title = '', $description = '' ): string {
	$blocks = array();
	foreach ( $steps as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$name = sseo_migrate_clean_line( isset( $item['name'] ) ? $item['name'] : '' );
		$text = sseo_migrate_clean_line( isset( $item['text'] ) ? $item['text'] : '' );
		if ( '' === $text ) {
			continue;
		}
		$blocks[] = 'S: ' . $name . "\n" . $text;
	}
	if ( ! $blocks ) {
		return '';
	}
	$open = '[sora_howto';
	$title = trim( (string) $title );
	if ( '' !== $title ) {
		$open .= ' judul="' . sseo_migrate_shortcode_attr( $title ) . '"';
	}
	$description = trim( (string) $description );
	if ( '' !== $description ) {
		$open .= ' deskripsi="' . sseo_migrate_shortcode_attr( $description ) . '"';
	}
	$open .= ']';
	return $open . "\n" . implode( "\n\n", $blocks ) . "\n[/sora_howto]";
}

// Expand known template variables; a value still holding a variable pattern is dropped.
function sseo_migrate_expand_vars( $value, $vars = array() ) {
	$value = str_replace( '%currentyear%', date( 'Y' ), (string) $value );
	$map   = array(
		'%seo_title%'       => 'seo_title',
		'%seo_description%' => 'seo_description',
		'%title%'           => 'title',
		'%excerpt%'         => 'excerpt',
	);
	foreach ( $map as $token => $key ) {
		if ( false !== strpos( $value, $token ) ) {
			$value = str_replace( $token, isset( $vars[ $key ] ) ? (string) $vars[ $key ] : '', $value );
		}
	}
	if ( preg_match( '/%[a-z0-9_]+%/i', $value ) ) {
		return '';
	}
	return $value;
}

function sseo_migrate_map_simple_schema( $type, $data, $vars = array() ): ?array {
	if ( ! in_array( $type, sseo_migrate_schema_simple_types(), true ) ) {
		return null;
	}
	$data   = sseo_migrate_schema_unwrap( $data );
	$fields = array();
	$name   = sseo_migrate_clean_line( sseo_migrate_expand_vars( isset( $data['headline'] ) ? $data['headline'] : ( isset( $data['name'] ) ? $data['name'] : '' ), $vars ) );
	if ( '' !== $name ) {
		$fields[ 'Product' === $type ? 'name' : 'headline' ] = $name;
	}
	$desc = sseo_migrate_clean_line( sseo_migrate_expand_vars( isset( $data['description'] ) ? $data['description'] : '', $vars ) );
	if ( '' !== $desc ) {
		$fields['description'] = $desc;
	}
	$image = isset( $data['image'] ) ? $data['image'] : '';
	if ( is_array( $image ) ) {
		$image = isset( $image['url'] ) ? $image['url'] : '';
	}
	$image = trim( (string) $image );
	if ( '' !== $image && false !== strpos( $image, '://' ) ) {
		$fields['image'] = $image;
	}
	if ( 'Product' === $type && isset( $data['offers'] ) && is_array( $data['offers'] ) && ! isset( $data['offers'][0] ) ) {
		$offers = $data['offers'];
		if ( isset( $offers['price'] ) && is_numeric( $offers['price'] ) ) {
			$fields['price'] = (string) $offers['price'];
			if ( isset( $offers['priceCurrency'] ) && '' !== trim( (string) $offers['priceCurrency'] ) ) {
				$fields['currency'] = trim( (string) $offers['priceCurrency'] );
			}
		}
	}
	if ( ! $fields ) {
		return null;
	}
	return array(
		'type'   => $type,
		'fields' => array( $type => $fields ),
	);
}

/* Global option mapping (identity, templates, robots switches, local profile). */

function sseo_migrate_legacy_on( $value ) {
	return true === $value || 1 === $value || '1' === $value || ( is_string( $value ) && 'on' === strtolower( trim( $value ) ) );
}

function sseo_migrate_legacy_url_lines( $raw ) {
	$lines = is_array( $raw ) ? $raw : preg_split( '/\r\n|\r|\n/', (string) $raw );
	$out   = array();
	foreach ( (array) $lines as $line ) {
		if ( ! is_scalar( $line ) ) {
			continue;
		}
		$line = trim( (string) $line );
		if ( '' === $line || false === strpos( $line, '://' ) || preg_match( '/\s/', $line ) ) {
			continue;
		}
		$url = esc_url_raw( $line );
		if ( '' !== $url && false !== strpos( $url, '://' ) ) {
			$out[] = $url;
		}
	}
	return $out;
}

function sseo_migrate_legacy_identity( array $titles ) {
	$name = isset( $titles['knowledgegraph_name'] ) && is_scalar( $titles['knowledgegraph_name'] ) ? sanitize_text_field( (string) $titles['knowledgegraph_name'] ) : '';
	$logo = isset( $titles['knowledgegraph_logo'] ) && is_scalar( $titles['knowledgegraph_logo'] ) ? esc_url_raw( (string) $titles['knowledgegraph_logo'] ) : '';
	$urls = array();
	foreach ( $titles as $key => $value ) {
		if ( 0 === strpos( (string) $key, 'social_url_' ) ) {
			$urls = array_merge( $urls, sseo_migrate_legacy_url_lines( $value ) );
		}
	}
	if ( isset( $titles['social_additional_profiles'] ) ) {
		$urls = array_merge( $urls, sseo_migrate_legacy_url_lines( $titles['social_additional_profiles'] ) );
	}
	return array(
		'org_name'   => $name,
		'org_logo'   => $logo,
		'org_sameas' => implode( "\n", array_values( array_unique( $urls ) ) ),
	);
}

function sseo_migrate_legacy_hours_lines( $opening_hours ) {
	$days = array(
		'monday'    => 'Mo',
		'tuesday'   => 'Tu',
		'wednesday' => 'We',
		'thursday'  => 'Th',
		'friday'    => 'Fr',
		'saturday'  => 'Sa',
		'sunday'    => 'Su',
	);
	$out  = array();
	if ( ! is_array( $opening_hours ) ) {
		return $out;
	}
	foreach ( $opening_hours as $entry ) {
		if ( ! is_array( $entry ) ) {
			continue;
		}
		$day  = isset( $entry['day'] ) && is_scalar( $entry['day'] ) ? strtolower( trim( (string) $entry['day'] ) ) : '';
		$time = isset( $entry['time'] ) && is_scalar( $entry['time'] ) ? trim( (string) $entry['time'] ) : '';
		if ( ! isset( $days[ $day ] ) || ! preg_match( '/\d{1,2}:\d{2}/', $time ) ) {
			continue;
		}
		$out[] = $days[ $day ] . ' ' . $time;
	}
	return $out;
}

function sseo_migrate_map_global_options( array $titles, array $general = array() ) {
	$patch = array();
	$str   = function ( $key ) use ( $titles ) {
		return isset( $titles[ $key ] ) && is_scalar( $titles[ $key ] ) ? trim( (string) $titles[ $key ] ) : '';
	};

	if ( isset( $titles['title_separator'] ) && is_scalar( $titles['title_separator'] ) ) {
		$sep = sanitize_text_field( html_entity_decode( (string) $titles['title_separator'], ENT_QUOTES, 'UTF-8' ) );
		if ( '' !== $sep ) {
			$patch['title_separator'] = $sep;
		}
	}

	foreach ( sseo_migrate_legacy_identity( $titles ) as $key => $value ) {
		if ( '' !== $value ) {
			$patch[ $key ] = $value;
		}
	}

	$text_map = array(
		'home_title'        => 'homepage_title',
		'title_search'      => 'search_title',
		'title_404'         => '404_title',
		'author_title'      => 'author_archive_title',
	);
	foreach ( $text_map as $target => $source ) {
		$value = $str( $source );
		if ( '' !== $value ) {
			$patch[ $target ] = sanitize_text_field( $value );
		}
	}
	$area_map = array(
		'home_description'   => 'homepage_description',
		'author_description' => 'author_archive_description',
	);
	foreach ( $area_map as $target => $source ) {
		$value = $str( $source );
		if ( '' !== $value ) {
			$patch[ $target ] = sanitize_textarea_field( $value );
		}
	}

	$switch_map = array(
		'noindex_search'           => 'noindex_search',
		'noindex_subpages'         => 'noindex_archive_subpages',
		'noindex_password'         => 'noindex_password_protected',
		'noindex_paginated_single' => 'noindex_paginated_pages',
	);
	foreach ( $switch_map as $target => $source ) {
		if ( array_key_exists( $source, $titles ) ) {
			$patch[ $target ] = sseo_migrate_legacy_on( $titles[ $source ] ) ? 1 : 0;
		}
	}
	foreach ( array( 'disable_date_archives', 'disable_author_archives' ) as $key ) {
		if ( isset( $titles[ $key ] ) && sseo_migrate_legacy_on( $titles[ $key ] ) ) {
			$patch[ $key ] = 1;
		}
	}

	if ( isset( $titles['author_custom_robots'] ) && sseo_migrate_legacy_on( $titles['author_custom_robots'] ) && isset( $titles['author_robots'] ) ) {
		$robots = sseo_migrate_map_robots( $titles['author_robots'] );
		if ( '' !== $robots ) {
			$patch['author_robots'] = $robots;
		}
	}

	if ( isset( $titles['advanced_robots_global'] ) && is_array( $titles['advanced_robots_global'] ) ) {
		$advanced = $titles['advanced_robots_global'];
		foreach ( array( 'max-snippet' => 'robots_max_snippet', 'max-video-preview' => 'robots_max_video_preview' ) as $source => $target ) {
			if ( isset( $advanced[ $source ] ) && is_numeric( $advanced[ $source ] ) ) {
				$patch[ $target ] = max( -1, (int) $advanced[ $source ] );
			}
		}
		if ( isset( $advanced['max-image-preview'] ) && is_scalar( $advanced['max-image-preview'] ) ) {
			$image = sanitize_key( (string) $advanced['max-image-preview'] );
			if ( in_array( $image, array( 'none', 'standard', 'large' ), true ) ) {
				$patch['robots_max_image_preview'] = $image;
			}
		}
	}

	$tax_slugs = array();
	foreach ( array_keys( $titles ) as $key ) {
		if ( preg_match( '/^tax_(.+)_(custom_robots|robots|title|description|advanced_robots)$/', (string) $key, $m ) ) {
			$tax_slugs[ $m[1] ] = true;
		}
	}
	foreach ( array_keys( $tax_slugs ) as $tax ) {
		$tax = sanitize_key( $tax );
		if ( '' === $tax ) {
			continue;
		}
		if ( isset( $titles[ 'tax_' . $tax . '_custom_robots' ] ) && sseo_migrate_legacy_on( $titles[ 'tax_' . $tax . '_custom_robots' ] ) && isset( $titles[ 'tax_' . $tax . '_robots' ] ) ) {
			$robots = sseo_migrate_map_robots( $titles[ 'tax_' . $tax . '_robots' ] );
			if ( '' !== $robots ) {
				$patch['tax_robots'][ $tax ] = $robots;
			}
		}
		$tax_title = $str( 'tax_' . $tax . '_title' );
		if ( '' !== $tax_title ) {
			$patch['tax_title'][ $tax ] = sanitize_text_field( $tax_title );
		}
		$tax_desc = $str( 'tax_' . $tax . '_description' );
		if ( '' !== $tax_desc ) {
			$patch['tax_description'][ $tax ] = sanitize_textarea_field( $tax_desc );
		}
	}
	foreach ( $titles as $key => $value ) {
		if ( preg_match( '/^remove_(.+)_snippet_data$/', (string) $key, $m ) && sseo_migrate_legacy_on( $value ) ) {
			$tax = sanitize_key( $m[1] );
			if ( '' !== $tax ) {
				$patch['tax_schema_off'][] = $tax;
			}
		}
	}
	if ( isset( $patch['tax_schema_off'] ) ) {
		$patch['tax_schema_off'] = array_values( array_unique( $patch['tax_schema_off'] ) );
	}

	foreach ( $titles as $key => $value ) {
		if ( ! is_scalar( $value ) || ! preg_match( '/^pt_(.+)_(title|description)$/', (string) $key, $m ) ) {
			continue;
		}
		$type  = sanitize_key( $m[1] );
		$which = 'title' === $m[2] ? 'title' : 'desc';
		$tpl   = trim( (string) $value );
		if ( '' !== $type && '' !== $tpl ) {
			$patch['templates'][ $type ][ $which ] = sanitize_text_field( $tpl );
		}
	}

	$local_type = $str( 'local_business_type' );
	if ( '' !== $local_type ) {
		$types = function_exists( 'sseo_local_business_types' ) ? sseo_local_business_types() : array();
		$patch['local_business_type'] = isset( $types[ $local_type ] ) ? $local_type : 'LocalBusiness';
	}
	if ( isset( $titles['opening_hours'] ) ) {
		$hours = sseo_migrate_legacy_hours_lines( $titles['opening_hours'] );
		if ( $hours ) {
			$patch['local_hours'] = implode( "\n", $hours );
		}
	}
	$email_raw = $str( 'email' );
	if ( '' !== $email_raw ) {
		$email = function_exists( 'sseo_local_sanitize_email' ) ? sseo_local_sanitize_email( $email_raw ) : sanitize_email( $email_raw );
		if ( '' !== $email ) {
			$patch['local_email'] = $email;
		}
	}

	return $patch;
}

function sseo_migration_apply_global_patch( $settings, $patch, $defaults ) {
	$settings = is_array( $settings ) ? $settings : array();
	$patch    = is_array( $patch ) ? $patch : array();
	$defaults = is_array( $defaults ) ? $defaults : array();
	$applied  = array();
	$skipped  = array();
	$same     = function ( $a, $b ) {
		return $a === $b || ( is_scalar( $a ) && is_scalar( $b ) && (string) $a === (string) $b );
	};
	foreach ( $patch as $key => $value ) {
		if ( in_array( $key, array( 'tax_robots', 'tax_title', 'tax_description' ), true ) ) {
			$current = isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array();
			foreach ( (array) $value as $slug => $sub ) {
				if ( ! isset( $current[ $slug ] ) || '' === trim( (string) $current[ $slug ] ) ) {
					$current[ $slug ] = $sub;
					$applied[]        = $key . '[' . $slug . ']';
				} else {
					$skipped[] = $key . '[' . $slug . ']';
				}
			}
			$settings[ $key ] = $current;
			continue;
		}
		if ( 'tax_schema_off' === $key ) {
			$current = isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array();
			foreach ( (array) $value as $slug ) {
				if ( ! in_array( $slug, $current, true ) ) {
					$current[] = $slug;
					$applied[] = 'tax_schema_off[' . $slug . ']';
				} else {
					$skipped[] = 'tax_schema_off[' . $slug . ']';
				}
			}
			$settings[ $key ] = array_values( array_unique( $current ) );
			continue;
		}
		if ( 'templates' === $key ) {
			$current = isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array();
			foreach ( (array) $value as $pt => $pair ) {
				foreach ( (array) $pair as $which => $tpl ) {
					$existing = isset( $current[ $pt ][ $which ] ) ? trim( (string) $current[ $pt ][ $which ] ) : '';
					if ( '' === $existing ) {
						if ( ! isset( $current[ $pt ] ) || ! is_array( $current[ $pt ] ) ) {
							$current[ $pt ] = array( 'title' => '', 'desc' => '' );
						}
						$current[ $pt ][ $which ] = $tpl;
						$applied[]                = 'templates[' . $pt . '][' . $which . ']';
					} else {
						$skipped[] = 'templates[' . $pt . '][' . $which . ']';
					}
				}
			}
			$settings[ $key ] = $current;
			continue;
		}
		$current = array_key_exists( $key, $settings ) ? $settings[ $key ] : ( array_key_exists( $key, $defaults ) ? $defaults[ $key ] : null );
		$default = array_key_exists( $key, $defaults ) ? $defaults[ $key ] : null;
		if ( $same( $value, $current ) ) {
			continue;
		}
		if ( $same( $current, $default ) ) {
			$settings[ $key ] = $value;
			$applied[]        = $key;
		} else {
			$skipped[] = $key;
		}
	}
	return array(
		'settings' => $settings,
		'applied'  => $applied,
		'skipped'  => $skipped,
	);
}

/* WordPress layer: scan, preview, run. */

function sseo_migration_log_update( $section, array $data ) {
	$log = get_option( SSEO_MIGRATION_LOG_OPTION, array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	if ( 'meta' === $section ) {
		$log = array_merge( $log, $data );
	} else {
		$log[ $section ] = $data;
	}
	update_option( SSEO_MIGRATION_LOG_OPTION, $log );
}

function sseo_migration_table_exists( $table ) {
	global $wpdb;
	if ( ! $table ) {
		return false;
	}
	return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
}

function sseo_migration_aioseo_source_for_post( $post_id ) {
	global $wpdb;
	$table = sseo_migrate_aioseo_table();
	if ( ! sseo_migration_table_exists( $table ) ) {
		return array();
	}
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d LIMIT 1", (int) $post_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! is_array( $row ) ) {
		return array();
	}
	return sseo_migrate_normalize_aioseo_row( $row );
}

function sseo_migration_collect_source( $post_id ) {
	$src = array();
	foreach ( sseo_migrate_source_keys() as $key ) {
		$value = get_post_meta( $post_id, $key, true );
		if ( '' === $value || null === $value || array() === $value ) {
			continue;
		}
		$src[ $key ] = $value;
	}
	foreach ( sseo_migration_aioseo_source_for_post( $post_id ) as $key => $value ) {
		$src[ $key ] = $value;
	}
	return $src;
}

function sseo_migration_candidate_ids( $limit = 0 ) {
	global $wpdb;
	$types = array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) );
	if ( ! $types ) {
		return array();
	}
	$source_keys = sseo_migrate_source_keys();
	$meta_ph     = implode( ',', array_fill( 0, count( $source_keys ), '%s' ) );
	$type_ph     = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$sql         = "SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key IN ($meta_ph) AND pm.meta_value <> '' AND p.post_status IN ('publish','draft') AND p.post_type IN ($type_ph) ORDER BY pm.post_id ASC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$args        = array_merge( $source_keys, array_values( $types ) );
	$ids         = $wpdb->get_col( $wpdb->prepare( $sql, ...$args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	$ids         = array_map( 'intval', is_array( $ids ) ? $ids : array() );

	$aioseo_table = sseo_migrate_aioseo_table();
	if ( sseo_migration_table_exists( $aioseo_table ) ) {
		$sql_a  = "SELECT DISTINCT a.post_id FROM {$aioseo_table} a INNER JOIN {$wpdb->posts} p ON p.ID = a.post_id WHERE (a.title <> '' OR a.description <> '') AND p.post_status IN ('publish','draft') AND p.post_type IN ($type_ph) ORDER BY a.post_id ASC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$ids_a  = $wpdb->get_col( $wpdb->prepare( $sql_a, array_values( $types ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		$ids    = array_values( array_unique( array_merge( $ids, array_map( 'intval', is_array( $ids_a ) ? $ids_a : array() ) ) ) );
		sort( $ids );
	}
	if ( $limit > 0 ) {
		$ids = array_slice( $ids, 0, $limit );
	}
	return $ids;
}

function sseo_migration_target_filled( $post_id, $target_key ) {
	$existing = get_post_meta( $post_id, $target_key, true );
	return ! ( '' === $existing || null === $existing || array() === $existing );
}

function sseo_migration_preview() {
	$preview = array(
		'total'     => 0,
		'will_fill' => 0,
		'will_skip' => 0,
	);
	foreach ( sseo_migration_candidate_ids() as $post_id ) {
		$mapped = sseo_migrate_map_post( sseo_migration_collect_source( $post_id ) );
		if ( ! $mapped ) {
			continue;
		}
		$preview['total']++;
		$has_empty = false;
		foreach ( array_keys( $mapped ) as $target ) {
			if ( ! sseo_migration_target_filled( $post_id, $target ) ) {
				$has_empty = true;
				break;
			}
		}
		if ( $has_empty ) {
			$preview['will_fill']++;
		} else {
			$preview['will_skip']++;
		}
	}
	return $preview;
}

function sseo_migration_run( $batch_max = 0 ) {
	$batch_max = $batch_max > 0 ? (int) $batch_max : SSEO_MIGRATION_BATCH_MAX;
	$result    = array(
		'scanned'  => 0,
		'migrated' => 0,
		'skipped'  => 0,
		'source'   => '',
	);
	$sources = array();
	foreach ( sseo_migration_candidate_ids() as $post_id ) {
		if ( $result['migrated'] >= $batch_max ) {
			break;
		}
		$src    = sseo_migration_collect_source( $post_id );
		$mapped = sseo_migrate_map_post( $src );
		if ( ! $mapped ) {
			continue;
		}
		$result['scanned']++;
		foreach ( sseo_migrate_detect_sources( $src ) as $label ) {
			if ( ! in_array( $label, $sources, true ) ) {
				$sources[] = $label;
			}
		}
		$filled = 0;
		foreach ( $mapped as $target => $value ) {
			if ( sseo_migration_target_filled( $post_id, $target ) ) {
				continue;
			}
			update_post_meta( $post_id, $target, $value );
			$filled++;
		}
		if ( $filled > 0 ) {
			$result['migrated']++;
		} else {
			$result['skipped']++;
		}
	}
	$result['source'] = $sources ? implode( ', ', $sources ) : '-';
	sseo_migration_log_update(
		'meta',
		array(
			'time'     => current_time( 'mysql' ),
			'source'   => $result['source'],
			'migrated' => $result['migrated'],
			'skipped'  => $result['skipped'],
			'scanned'  => $result['scanned'],
		)
	);
	return $result;
}

/* WordPress layer: redirect migration. */

function sseo_migration_redirect_existing_keys() {
	global $wpdb;
	$tables = sseo_redirects_table_names();
	$rows   = $wpdb->get_results( "SELECT source, target FROM {$tables['redirects']}", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$keys   = array();
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$keys[] = sseo_migrate_redirect_key( isset( $row['source'] ) ? $row['source'] : '', isset( $row['target'] ) ? $row['target'] : '' );
	}
	return $keys;
}

function sseo_migration_redirect_decisions( $include_inactive = false ) {
	global $wpdb;
	$empty = array(
		'found'     => false,
		'decisions' => array(),
		'counts'    => array( 'total' => 0, 'insert' => 0, 'skip' => 0, 'reasons' => array() ),
	);
	$table = sseo_migrate_redirect_source_table();
	if ( ! sseo_migration_table_exists( $table ) ) {
		return $empty;
	}
	$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! is_array( $rows ) ) {
		$rows = array();
	}
	$existing      = sseo_migration_redirect_existing_keys();
	$used_sources  = array();
	foreach ( $existing as $key ) {
		$used_sources[ explode( '|', $key, 2 )[0] ] = true;
	}
	$supported  = sseo_migrate_supported_redirect_types();
	$opts       = array( 'include_inactive' => (bool) $include_inactive );
	$decisions  = array();
	$counts     = array( 'total' => 0, 'insert' => 0, 'skip' => 0, 'reasons' => array() );
	$add_counts = function ( $decision ) use ( &$counts ) {
		$counts['total']++;
		if ( 'insert' === $decision['action'] ) {
			$counts['insert']++;
			return;
		}
		$counts['skip']++;
		$reason = $decision['reason'];
		$counts['reasons'][ $reason ] = isset( $counts['reasons'][ $reason ] ) ? $counts['reasons'][ $reason ] + 1 : 1;
	};
	foreach ( $rows as $row ) {
		$sources_raw = isset( $row['sources'] ) ? $row['sources'] : ( isset( $row['source'] ) ? $row['source'] : '' );
		$patterns    = sseo_migrate_redirect_patterns( $sources_raw );
		if ( ! $patterns ) {
			$decision    = array( 'action' => 'skip', 'reason' => 'empty_source', 'data' => null );
			$decisions[] = $decision;
			$add_counts( $decision );
			continue;
		}
		foreach ( $patterns as $pattern ) {
			$prow     = array(
				'pattern'     => $pattern['pattern'],
				'comparison'  => $pattern['comparison'],
				'destination' => isset( $row['url_to'] ) ? $row['url_to'] : ( isset( $row['destination'] ) ? $row['destination'] : '' ),
				'type'        => isset( $row['header_code'] ) ? $row['header_code'] : ( isset( $row['type'] ) ? $row['type'] : 301 ),
				'status'      => isset( $row['status'] ) ? $row['status'] : 'active',
				'hits'        => isset( $row['hits'] ) ? $row['hits'] : 0,
			);
			$decision = sseo_migrate_map_redirect( $prow, $existing, $supported, $opts );
			if ( 'insert' === $decision['action'] && isset( $used_sources[ $decision['data']['source'] ] ) ) {
				$decision = array( 'action' => 'skip', 'reason' => 'duplicate', 'data' => null );
			}
			if ( 'insert' === $decision['action'] ) {
				$existing[] = sseo_migrate_redirect_key( $decision['data']['source'], $decision['data']['target'] );
				$used_sources[ $decision['data']['source'] ] = true;
			}
			$decisions[] = $decision;
			$add_counts( $decision );
		}
	}
	return array(
		'found'     => true,
		'decisions' => $decisions,
		'counts'    => $counts,
	);
}

function sseo_migration_redirect_preview( $include_inactive = false ) {
	$result = sseo_migration_redirect_decisions( $include_inactive );
	return array(
		'found'  => $result['found'],
		'counts' => $result['counts'],
	);
}

function sseo_migration_redirect_run( $include_inactive = false ) {
	global $wpdb;
	$result = sseo_migration_redirect_decisions( $include_inactive );
	$out    = array(
		'found'    => $result['found'],
		'inserted' => 0,
		'skipped'  => $result['counts']['skip'],
		'total'    => $result['counts']['total'],
		'reasons'  => $result['counts']['reasons'],
	);
	if ( ! $result['found'] ) {
		return $out;
	}
	$tables = sseo_redirects_table_names();
	$now    = current_time( 'mysql' );
	foreach ( $result['decisions'] as $decision ) {
		if ( 'insert' !== $decision['action'] ) {
			continue;
		}
		if ( $out['inserted'] >= SSEO_MIGRATION_BATCH_MAX ) {
			$out['skipped']++;
			$out['reasons']['batch_limit'] = isset( $out['reasons']['batch_limit'] ) ? $out['reasons']['batch_limit'] + 1 : 1;
			continue;
		}
		$d  = $decision['data'];
		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$tables['redirects'],
			array(
				'source'      => $d['source'],
				'target'      => $d['target'],
				'type'        => $d['type'],
				'hits'        => $d['hits'],
				'active'      => $d['active'],
				'is_wildcard' => $d['is_wildcard'],
				'origin'      => 'import',
				'created_at'  => $now,
				'updated_at'  => $now,
			),
			array( '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s' )
		);
		if ( false === $ok ) {
			$out['skipped']++;
			$out['reasons']['db_error'] = isset( $out['reasons']['db_error'] ) ? $out['reasons']['db_error'] + 1 : 1;
			continue;
		}
		$out['inserted']++;
	}
	sseo_migration_log_update(
		'redirect',
		array(
			'time'     => $now,
			'inserted' => $out['inserted'],
			'skipped'  => $out['skipped'],
			'total'    => $out['total'],
			'reasons'  => $out['reasons'],
		)
	);
	return $out;
}

/* WordPress layer: schema migration. */

function sseo_migration_schema_candidate_ids( $limit = 0 ) {
	global $wpdb;
	$types = array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) );
	if ( ! $types ) {
		return array();
	}
	$type_ph = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$like    = $wpdb->esc_like( 'rank_math_schema_' ) . '%';
	$sql     = "SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key LIKE %s AND pm.meta_value <> '' AND p.post_status IN ('publish','draft') AND p.post_type IN ($type_ph) ORDER BY pm.post_id ASC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$args    = array_merge( array( $like ), array_values( $types ) );
	if ( $limit > 0 ) {
		$sql   .= ' LIMIT %d';
		$args[] = (int) $limit;
	}
	$ids = $wpdb->get_col( $wpdb->prepare( $sql, ...$args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	return array_map( 'intval', is_array( $ids ) ? $ids : array() );
}

function sseo_migration_schema_empty_counts() {
	return array(
		'faq_appended'        => 0,
		'faq_skipped_body'    => 0,
		'faq_skipped_empty'   => 0,
		'howto_appended'      => 0,
		'howto_skipped_body'  => 0,
		'howto_skipped_empty' => 0,
		'type_set'            => 0,
		'type_skipped_filled' => 0,
		'other_type_posts'    => 0,
	);
}

function sseo_migration_append_shortcode( $post_id, $content, $shortcode_text ) {
	$new = rtrim( (string) $content );
	$new = ( '' === $new ? '' : $new . "\n\n" ) . $shortcode_text . "\n";
	wp_update_post( wp_slash( array( 'ID' => (int) $post_id, 'post_content' => $new ) ) );
	return $new;
}

function sseo_migration_schema_process_post( $post_id, $dry ) {
	$counts = sseo_migration_schema_empty_counts();
	$post   = get_post( $post_id );
	if ( ! $post ) {
		return $counts;
	}
	$content = (string) $post->post_content;

	$faq_raw = get_post_meta( $post_id, 'rank_math_schema_FAQPage', true );
	if ( '' !== $faq_raw && null !== $faq_raw && array() !== $faq_raw ) {
		$questions = sseo_migrate_extract_faq_questions( $faq_raw );
		if ( ! $questions ) {
			$counts['faq_skipped_empty']++;
		} elseif ( function_exists( 'sseo_faq_extract_from_content' ) && sseo_faq_extract_from_content( $content ) ) {
			$counts['faq_skipped_body']++;
		} else {
			$shortcode = sseo_migrate_faq_shortcode( $questions );
			if ( '' !== $shortcode ) {
				if ( ! $dry ) {
					$content = sseo_migration_append_shortcode( $post_id, $content, $shortcode );
				}
				$counts['faq_appended']++;
			} else {
				$counts['faq_skipped_empty']++;
			}
		}
	}

	$howto_raw = get_post_meta( $post_id, 'rank_math_schema_HowTo', true );
	if ( '' !== $howto_raw && null !== $howto_raw && array() !== $howto_raw ) {
		$howto = sseo_migrate_extract_howto( $howto_raw );
		if ( ! $howto['steps'] ) {
			$counts['howto_skipped_empty']++;
		} elseif ( function_exists( 'sseo_howto_extract_from_content' ) && null !== sseo_howto_extract_from_content( $content ) ) {
			$counts['howto_skipped_body']++;
		} else {
			$shortcode = sseo_migrate_howto_shortcode( $howto['steps'], $howto['title'], $howto['description'] );
			if ( '' !== $shortcode ) {
				if ( ! $dry ) {
					$content = sseo_migration_append_shortcode( $post_id, $content, $shortcode );
				}
				$counts['howto_appended']++;
			} else {
				$counts['howto_skipped_empty']++;
			}
		}
	}

	$seo_title   = trim( (string) get_post_meta( $post_id, '_sseo_title', true ) );
	$seo_desc    = trim( (string) get_post_meta( $post_id, '_sseo_desc', true ) );
	$excerpt     = '' !== trim( (string) $post->post_excerpt ) ? wp_strip_all_tags( $post->post_excerpt ) : '';
	$schema_vars = array(
		'seo_title'       => '' !== $seo_title ? $seo_title : (string) $post->post_title,
		'seo_description' => '' !== $seo_desc ? $seo_desc : $excerpt,
		'title'           => (string) $post->post_title,
		'excerpt'         => $excerpt,
	);
	foreach ( sseo_migrate_schema_simple_types() as $type ) {
		$raw = get_post_meta( $post_id, 'rank_math_schema_' . $type, true );
		if ( '' === $raw || null === $raw || array() === $raw ) {
			continue;
		}
		$mapped = sseo_migrate_map_simple_schema( $type, $raw, $schema_vars );
		if ( null === $mapped ) {
			continue;
		}
		$existing = get_post_meta( $post_id, '_sseo_schema', true );
		if ( is_array( $existing ) && ! empty( $existing['type'] ) ) {
			$counts['type_skipped_filled']++;
		} else {
			if ( ! $dry ) {
				update_post_meta( $post_id, '_sseo_schema', $mapped );
			}
			$counts['type_set']++;
		}
		break;
	}

	$known      = array_merge( sseo_migrate_schema_body_types(), sseo_migrate_schema_simple_types() );
	$key_prefix = 'rank_math_schema_';
	$all_meta   = get_post_meta( $post_id );
	if ( is_array( $all_meta ) ) {
		foreach ( array_keys( $all_meta ) as $meta_key ) {
			if ( 0 === strpos( (string) $meta_key, $key_prefix ) ) {
				$found_type = substr( (string) $meta_key, strlen( $key_prefix ) );
				if ( ! in_array( $found_type, $known, true ) ) {
					$counts['other_type_posts'] = 1;
					break;
				}
			}
		}
	}
	return $counts;
}

function sseo_migration_schema_preview() {
	$totals = sseo_migration_schema_empty_counts();
	$posts  = 0;
	foreach ( sseo_migration_schema_candidate_ids() as $post_id ) {
		$posts++;
		foreach ( sseo_migration_schema_process_post( $post_id, true ) as $key => $n ) {
			$totals[ $key ] += $n;
		}
	}
	$totals['posts'] = $posts;
	return $totals;
}

function sseo_migration_schema_run() {
	$totals  = sseo_migration_schema_empty_counts();
	$posts   = 0;
	$changed = 0;
	foreach ( sseo_migration_schema_candidate_ids() as $post_id ) {
		if ( $changed >= SSEO_MIGRATION_SCHEMA_BATCH_MAX ) {
			break;
		}
		$posts++;
		$counts = sseo_migration_schema_process_post( $post_id, false );
		foreach ( $counts as $key => $n ) {
			$totals[ $key ] += $n;
		}
		if ( ( $counts['faq_appended'] + $counts['howto_appended'] + $counts['type_set'] ) > 0 ) {
			$changed++;
		}
	}
	$totals['posts'] = $posts;
	sseo_migration_log_update( 'schema', array_merge( array( 'time' => current_time( 'mysql' ) ), $totals ) );
	return $totals;
}

/* WordPress layer: global option migration. */

function sseo_migration_legacy_options() {
	$titles  = get_option( 'rank-math-options-titles', array() );
	$general = get_option( 'rank-math-options-general', array() );
	return array(
		'titles'  => is_array( $titles ) ? $titles : array(),
		'general' => is_array( $general ) ? $general : array(),
	);
}

function sseo_migration_legacy_identity() {
	$legacy = sseo_migration_legacy_options();
	return sseo_migrate_legacy_identity( $legacy['titles'] );
}

function sseo_migration_global_preview() {
	$legacy = sseo_migration_legacy_options();
	$found  = ! empty( $legacy['titles'] );
	$patch  = $found ? sseo_migrate_map_global_options( $legacy['titles'], $legacy['general'] ) : array();
	$result = sseo_migration_apply_global_patch( sseo_settings(), $patch, sseo_default_settings() );
	return array(
		'found'     => $found,
		'will_fill' => count( $result['applied'] ),
		'keys'      => $result['applied'],
		'skipped'   => count( $result['skipped'] ),
	);
}

function sseo_migration_global_run() {
	$legacy = sseo_migration_legacy_options();
	$found  = ! empty( $legacy['titles'] );
	$out    = array(
		'found'   => $found,
		'applied' => 0,
		'keys'    => array(),
		'skipped' => 0,
	);
	if ( ! $found ) {
		return $out;
	}
	$patch  = sseo_migrate_map_global_options( $legacy['titles'], $legacy['general'] );
	$result = sseo_migration_apply_global_patch( sseo_settings(), $patch, sseo_default_settings() );
	if ( $result['applied'] ) {
		update_option( SSEO_OPTION_SETTINGS, $result['settings'] );
	}
	$out['applied'] = count( $result['applied'] );
	$out['keys']    = $result['applied'];
	$out['skipped'] = count( $result['skipped'] );
	sseo_migration_log_update(
		'global',
		array(
			'time'    => current_time( 'mysql' ),
			'applied' => $out['applied'],
			'skipped' => $out['skipped'],
			'keys'    => $out['keys'],
		)
	);
	return $out;
}

/* robots.txt sitemap line cleanup. */

/**
 * Normalizes the Sitemap: lines in robots.txt content: keeps exactly one
 * canonical line, drops every other Sitemap: line (leftovers from a previous
 * SEO plugin), and appends the canonical line when none is present. All other
 * lines are preserved untouched.
 */
function sseo_robots_clean_sitemap_lines( $content, $canonical_url ) {
	$canonical_url = trim( (string) $canonical_url );
	$text          = str_replace( array( "\r\n", "\r" ), "\n", (string) $content );
	$out           = array();
	$removed       = array();
	$kept          = false;
	foreach ( explode( "\n", $text ) as $line ) {
		if ( 1 === preg_match( '/^\s*Sitemap\s*:\s*(\S+)\s*$/i', $line, $m ) ) {
			if ( $m[1] === $canonical_url && ! $kept ) {
				$out[] = 'Sitemap: ' . $canonical_url;
				$kept  = true;
			} else {
				$removed[] = $m[1];
			}
			continue;
		}
		$out[] = $line;
	}
	while ( $out && '' === trim( (string) end( $out ) ) ) {
		array_pop( $out );
	}
	if ( ! $kept && '' !== $canonical_url ) {
		$out[] = 'Sitemap: ' . $canonical_url;
	}
	$cleaned    = implode( "\n", $out ) . "\n";
	$normalized = rtrim( $text, "\n" ) . "\n";
	return array(
		'content'           => $cleaned,
		'removed'           => $removed,
		'canonical_present' => $kept,
		'changed'           => $cleaned !== $normalized,
	);
}

function sseo_migration_robots_preview() {
	$canonical = home_url( '/sitemap.xml' );
	$physical  = function_exists( 'sseo_robots_txt_physical_exists' ) ? sseo_robots_txt_physical_exists() : false;
	if ( $physical ) {
		return array(
			'physical'          => true,
			'canonical'         => $canonical,
			'stale'             => array(),
			'canonical_present' => false,
			'changed'           => false,
		);
	}
	$effective = function_exists( 'sseo_robots_txt_effective_output' ) ? sseo_robots_txt_effective_output() : '';
	$clean     = sseo_robots_clean_sitemap_lines( $effective, $canonical );
	return array(
		'physical'          => false,
		'canonical'         => $canonical,
		'stale'             => $clean['removed'],
		'canonical_present' => $clean['canonical_present'],
		'changed'           => $clean['changed'],
	);
}

function sseo_migration_robots_run() {
	$canonical = home_url( '/sitemap.xml' );
	$out       = array(
		'physical' => false,
		'removed'  => array(),
		'canonical' => $canonical,
		'changed'  => false,
	);
	if ( function_exists( 'sseo_robots_txt_physical_exists' ) && sseo_robots_txt_physical_exists() ) {
		$out['physical'] = true;
		sseo_migration_log_update(
			'robots',
			array(
				'time'     => current_time( 'mysql' ),
				'physical' => 1,
				'removed'  => array(),
				'changed'  => 0,
			)
		);
		return $out;
	}
	$settings = sseo_settings();
	$custom   = isset( $settings['robots_txt_custom'] ) ? (string) $settings['robots_txt_custom'] : '';
	$source   = '' !== trim( $custom ) ? $custom : ( function_exists( 'sseo_robots_txt_effective_output' ) ? sseo_robots_txt_effective_output() : '' );
	$clean    = sseo_robots_clean_sitemap_lines( $source, $canonical );
	$out['removed'] = $clean['removed'];
	$out['changed'] = $clean['changed'];
	if ( $clean['changed'] ) {
		$settings['robots_txt_custom'] = function_exists( 'sseo_robots_txt_sanitize' ) ? sseo_robots_txt_sanitize( $clean['content'] ) : trim( $clean['content'] );
		update_option( SSEO_OPTION_SETTINGS, $settings );
	}
	sseo_migration_log_update(
		'robots',
		array(
			'time'     => current_time( 'mysql' ),
			'physical' => 0,
			'removed'  => $out['removed'],
			'changed'  => $out['changed'] ? 1 : 0,
		)
	);
	return $out;
}

/* Admin. */

add_action( 'admin_menu', 'sseo_migration_menu', 20 );
function sseo_migration_menu() {
	add_submenu_page(
		'soradigital-seo-optimizer',
		__( 'Migration — SoraDigital SEO Optimizer', 'soradigital-seo-optimizer' ),
		__( 'Migration', 'soradigital-seo-optimizer' ),
		sseo_admin_capability(),
		'soradigital-seo-optimizer-migration',
		'sseo_render_migration_page'
	);
}

function sseo_render_migration_page() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$notice           = null;
	$include_inactive = ! empty( $_POST['sseo_redirect_include_inactive'] ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_POST['sseo_migration_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'sseo_migration' );
		$action = sanitize_text_field( wp_unslash( $_POST['sseo_migration_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'run' === $action ) {
			$run    = sseo_migration_run();
			$notice = sprintf( __( 'Meta migration finished: %1$d posts migrated, %2$d posts skipped (of %3$d posts scanned).', 'soradigital-seo-optimizer' ), $run['migrated'], $run['skipped'], $run['scanned'] );
		} elseif ( 'run_redirects' === $action ) {
			$run    = sseo_migration_redirect_run( $include_inactive );
			$notice = $run['found']
				? sprintf( __( 'Redirect migration finished: %1$d rules inserted, %2$d skipped (of %3$d patterns evaluated).', 'soradigital-seo-optimizer' ), $run['inserted'], $run['skipped'], $run['total'] )
				: __( 'The old SEO plugin\'s redirect table was not found — nothing was migrated.', 'soradigital-seo-optimizer' );
		} elseif ( 'run_schema' === $action ) {
			$run    = sseo_migration_schema_run();
			$notice = sprintf( __( 'Schema migration finished: FAQ appended %1$d, HowTo appended %2$d, primary type set %3$d (of %4$d posts scanned).', 'soradigital-seo-optimizer' ), $run['faq_appended'], $run['howto_appended'], $run['type_set'], $run['posts'] );
		} elseif ( 'run_global' === $action ) {
			$run    = sseo_migration_global_run();
			$notice = $run['found']
				? sprintf( __( 'Global settings migration finished: %1$d settings filled, %2$d skipped (already customized in SoraDigital SEO Optimizer).', 'soradigital-seo-optimizer' ), $run['applied'], $run['skipped'] )
				: __( 'No settings from the old SEO plugin were found — nothing was migrated.', 'soradigital-seo-optimizer' );
		} elseif ( 'run_robots' === $action ) {
			$run    = sseo_migration_robots_run();
			$notice = $run['physical']
				? __( 'A physical robots.txt file exists in the site root, so the virtual robots.txt cannot be cleaned up here — remove the physical file first, then run the cleanup again.', 'soradigital-seo-optimizer' )
				: ( $run['changed']
					/* translators: %1$d is the number of removed lines, %2$s is the canonical sitemap URL. */
					? sprintf( __( 'robots.txt cleanup finished: %1$d stale sitemap line(s) removed; the canonical line now points to %2$s.', 'soradigital-seo-optimizer' ), count( $run['removed'] ), $run['canonical'] )
					: __( 'robots.txt cleanup finished: no stale sitemap lines found — nothing to change.', 'soradigital-seo-optimizer' ) );
		}
	}
	$preview  = sseo_migration_preview();
	$log      = get_option( SSEO_MIGRATION_LOG_OPTION, null );
	$log      = is_array( $log ) ? $log : array();
	$redir    = sseo_migration_redirect_preview( $include_inactive );
	$schema_p = sseo_migration_schema_preview();
	$global_p = sseo_migration_global_preview();
	$robots_p = sseo_migration_robots_preview();

	echo '<div class="wrap">';
	sseo_page_header( __( 'Migration from the Old SEO Plugin', 'soradigital-seo-optimizer' ), __( 'Bring meta, redirects and schema over from your previous SEO plugin.', 'soradigital-seo-optimizer' ) );
	if ( $notice ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
	}
	echo '<p style="color:#666;max-width:760px;">' . wp_kses_post( __( 'This page moves data from the old SEO plugin into SoraDigital SEO Optimizer in five independent sections: per-post <strong>meta</strong> (SEO title, meta description, focus keyword, canonical, robots, Open Graph), <strong>redirects</strong>, <strong>schema</strong> (a subset), <strong>global settings</strong> (organization identity, title templates, robots switches, per-taxonomy and author archive controls, and the Local SEO profile), and a <strong>robots.txt cleanup</strong> that removes stale <code>Sitemap:</code> lines left behind by the old plugin. Meta sources are read in priority order: the primary source, then Yoast, then AIOSEO (the <code>aioseo_posts</code> table or legacy <code>_aioseo_*</code> postmeta). Compatible template variables (e.g. <code>%title% %sep% %sitename%</code>) are left as-is.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<div class="notice notice-info" style="max-width:760px;"><p>' . wp_kses_post( __( '<strong>Safe:</strong> SoraDigital SEO Optimizer data that is already filled in is <strong>never overwritten</strong>, and source data is <strong>not deleted</strong> — the old data stays intact, so rolling back is just a matter of ignoring the migration results or deactivating SoraDigital SEO Optimizer.', 'soradigital-seo-optimizer' ) ) . '</p></div>';

	$sseo_migration_tabs = array(
		'meta'      => array( 'dashicons-admin-generic', __( 'Meta Migration', 'soradigital-seo-optimizer' ) ),
		'redirects' => array( 'dashicons-randomize', __( 'Redirect Migration', 'soradigital-seo-optimizer' ) ),
		'schema'    => array( 'dashicons-editor-code', __( 'Schema Migration', 'soradigital-seo-optimizer' ) ),
		'global'    => array( 'dashicons-admin-settings', __( 'Global Settings', 'soradigital-seo-optimizer' ) ),
		'robots'    => array( 'dashicons-editor-code', __( 'robots.txt Cleanup', 'soradigital-seo-optimizer' ) ),
	);
	echo '<div class="sseo-settings-tabs" id="sseo-migration-tabs">';
	echo '<div class="sseo-tabs-nav" role="tablist" aria-label="' . esc_attr__( 'Migration', 'soradigital-seo-optimizer' ) . '">';
	$sseo_first_tab = true;
	foreach ( $sseo_migration_tabs as $sseo_tab_slug => $sseo_tab_def ) {
		echo '<button type="button" role="tab" id="sseo-tab-' . esc_attr( $sseo_tab_slug ) . '" aria-controls="sseo-panel-' . esc_attr( $sseo_tab_slug ) . '" aria-selected="' . ( $sseo_first_tab ? 'true' : 'false' ) . '" class="sseo-tab' . ( $sseo_first_tab ? ' is-active' : '' ) . '" data-sseo-tab="' . esc_attr( $sseo_tab_slug ) . '"><span class="dashicons ' . esc_attr( $sseo_tab_def[0] ) . '" aria-hidden="true"></span>' . esc_html( $sseo_tab_def[1] ) . '</button>';
		$sseo_first_tab = false;
	}
	echo '</div>';
	echo '<div class="sseo-tabs-panels">';

	/* Meta section. */
	echo '<section role="tabpanel" id="sseo-panel-meta" aria-labelledby="sseo-tab-meta" class="sseo-tab-panel is-active">';
	echo '<h2>' . esc_html__( '1. Meta Migration', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:560px;"><tbody>';
	echo '<tr><td>' . esc_html__( 'Posts with mappable source data', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $preview['total'] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'Will be filled (at least one field still empty)', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $preview['will_fill'] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'Skipped (all fields already filled by SoraDigital SEO Optimizer)', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $preview['will_skip'] ) . '</strong></td></tr>';
	echo '</tbody></table></div>';
	echo '<p style="color:#666;">' . esc_html( sprintf( __( 'One run fills at most %d posts that still need data (published & draft posts, all public content types); posts that are already filled are skipped without using up the batch, so repeated runs always move forward. Run it again if the preview still shows a remainder.', 'soradigital-seo-optimizer' ), SSEO_MIGRATION_BATCH_MAX ) ) . '</p>';
	echo '<form method="post" style="margin:12px 0;">';
	wp_nonce_field( 'sseo_migration' );
	echo '<input type="hidden" name="sseo_migration_action" value="run">';
	echo '<button class="button button-primary" type="submit">' . esc_html__( 'Run Meta Migration', 'soradigital-seo-optimizer' ) . '</button></form>';
	if ( isset( $log['time'] ) ) {
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'Last meta log: %1$s — source: %2$s; migrated: %3$s posts; skipped: %4$s posts; scanned: %5$s posts.', 'soradigital-seo-optimizer' ), (string) $log['time'], (string) $log['source'], (string) $log['migrated'], (string) $log['skipped'], (string) $log['scanned'] ) ) . '</p>';
	}

	/* Redirect section. */
	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-redirects" aria-labelledby="sseo-tab-redirects" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( '2. Redirect Migration', 'soradigital-seo-optimizer' ) . '</h2>';
	if ( ! $redir['found'] ) {
		echo '<div class="notice notice-warning inline" style="max-width:760px;"><p>' . wp_kses_post( __( 'The old plugin\'s redirect table was <strong>not found</strong> in this database — the redirect migration feature is unavailable (the old plugin may not be installed / may never have created a redirect).', 'soradigital-seo-optimizer' ) ) . '</p></div>';
	} else {
		$counts = $redir['counts'];
		echo '<p style="color:#666;max-width:760px;">' . wp_kses_post( __( 'Source patterns are read from the old plugin\'s redirect table: <code>exact</code> matches become exact rules, <code>start</code> becomes a prefix wildcard (pattern + <code>/*</code>); <code>contains</code>/<code>end</code>/<code>regex</code> are skipped. Resulting rules have the <code>import</code> origin; hit counts are carried over. Duplicates (same source + destination, normalized form) are skipped.', 'soradigital-seo-optimizer' ) ) . '</p>';
		echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:560px;"><tbody>';
		echo '<tr><td>' . esc_html__( 'Redirect patterns evaluated', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $counts['total'] ) . '</strong></td></tr>';
		echo '<tr><td>' . esc_html__( 'Will be inserted', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $counts['insert'] ) . '</strong></td></tr>';
		echo '<tr><td>' . esc_html__( 'Skipped', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $counts['skip'] ) . '</strong></td></tr>';
		$labels = sseo_migrate_redirect_reason_labels();
		foreach ( $counts['reasons'] as $reason => $n ) {
			$label = isset( $labels[ $reason ] ) ? $labels[ $reason ] : $reason;
			echo '<tr><td style="padding-left:24px;">— ' . esc_html( $label ) . '</td><td>' . esc_html( (string) $n ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		echo '<form method="post" style="margin:12px 0;">';
		wp_nonce_field( 'sseo_migration' );
		echo '<input type="hidden" name="sseo_migration_action" value="run_redirects">';
		echo '<p><label><input type="checkbox" name="sseo_redirect_include_inactive" value="1"' . checked( $include_inactive, true, false ) . '> ' . esc_html__( 'Include inactive rules (added as inactive rules)', 'soradigital-seo-optimizer' ) . '</label></p>';
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'One run inserts at most %d rules. The preview above follows the checkbox state when the page was loaded.', 'soradigital-seo-optimizer' ), SSEO_MIGRATION_BATCH_MAX ) ) . '</p>';
		echo '<button class="button button-primary" type="submit">' . esc_html__( 'Run Redirect Migration', 'soradigital-seo-optimizer' ) . '</button></form>';
	}
	if ( isset( $log['redirect'] ) && is_array( $log['redirect'] ) ) {
		$rl = $log['redirect'];
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'Last redirect log: %1$s — inserted: %2$s; skipped: %3$s; evaluated: %4$s patterns.', 'soradigital-seo-optimizer' ), (string) $rl['time'], (string) $rl['inserted'], (string) $rl['skipped'], (string) $rl['total'] ) ) . '</p>';
	}

	/* Schema section. */
	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-schema" aria-labelledby="sseo-tab-schema" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( '3. Schema Migration (Subset)', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;max-width:760px;">' . wp_kses_post( __( 'The subset migrated from the old plugin\'s schema: <strong>FAQPage</strong> becomes a <code>[sora_faq]</code> shortcode and <strong>HowTo</strong> becomes <code>[sora_howto]</code>, appended at the end of the article body (only when the body does not already contain its own FAQ/HowTo); <strong>Article / BlogPosting / NewsArticle / Product</strong> become the SoraDigital SEO Optimizer primary schema type with simple equivalent fields (headline/name, description, image; Product: price &amp; currency from a single offers object). Other types are not migrated. The primary type is only set when the post\'s SoraDigital SEO Optimizer schema is still empty.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:560px;"><tbody>';
	echo '<tr><td>' . esc_html__( 'Posts with source schema', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $schema_p['posts'] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'FAQ will be appended to the body', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $schema_p['faq_appended'] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'FAQ skipped (body already has a FAQ / empty data)', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) ( $schema_p['faq_skipped_body'] + $schema_p['faq_skipped_empty'] ) ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'HowTo will be appended to the body', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $schema_p['howto_appended'] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'HowTo skipped (body already has a HowTo / empty data)', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) ( $schema_p['howto_skipped_body'] + $schema_p['howto_skipped_empty'] ) ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'Primary type will be set', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $schema_p['type_set'] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'Primary type skipped (SoraDigital SEO Optimizer schema already filled)', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $schema_p['type_skipped_filled'] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'Posts with other schema types (not migrated)', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $schema_p['other_type_posts'] ) . '</strong></td></tr>';
	echo '</tbody></table></div>';
	echo '<form method="post" style="margin:12px 0;">';
	wp_nonce_field( 'sseo_migration' );
	echo '<input type="hidden" name="sseo_migration_action" value="run_schema">';
	echo '<p style="color:#666;">' . esc_html( sprintf( __( 'One run fills at most %d posts that still need changes (a smaller batch because some touch article bodies); posts that are already done are skipped without using up the batch, so repeated runs always move forward. Run it again if the preview still shows a remainder.', 'soradigital-seo-optimizer' ), SSEO_MIGRATION_SCHEMA_BATCH_MAX ) ) . '</p>';
	echo '<button class="button button-primary" type="submit">' . esc_html__( 'Run Schema Migration', 'soradigital-seo-optimizer' ) . '</button></form>';
	if ( isset( $log['schema'] ) && is_array( $log['schema'] ) ) {
		$sl = $log['schema'];
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'Last schema log: %1$s — FAQ appended: %2$s; HowTo appended: %3$s; types set: %4$s; scanned: %5$s posts.', 'soradigital-seo-optimizer' ), (string) $sl['time'], (string) $sl['faq_appended'], (string) $sl['howto_appended'], (string) $sl['type_set'], (string) $sl['posts'] ) ) . '</p>';
	}

	/* Global settings section. */
	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-global" aria-labelledby="sseo-tab-global" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( '4. Global Settings Migration', 'soradigital-seo-optimizer' ) . '</h2>';
	if ( ! $global_p['found'] ) {
		echo '<div class="notice notice-warning inline" style="max-width:760px;"><p>' . wp_kses_post( __( 'No settings from the old SEO plugin were <strong>found</strong> in this database — the global settings migration is unavailable (the old plugin may not be installed).', 'soradigital-seo-optimizer' ) ) . '</p></div>';
	} else {
		echo '<p style="color:#666;max-width:760px;">' . wp_kses_post( __( 'Site-wide settings are mapped from the old plugin: organization identity (name, logo, social profiles), the title separator, homepage/search/404 templates, per-post-type templates, noindex switches, disabled date/author archives, advanced robots directives, per-taxonomy and author archive titles, descriptions, robots flags and schema switches, and the Local SEO profile (business type, opening hours, email). Only settings that are still at their SoraDigital SEO Optimizer default are filled — anything you already customized is left untouched.', 'soradigital-seo-optimizer' ) ) . '</p>';
		echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:560px;"><tbody>';
		echo '<tr><td>' . esc_html__( 'Settings that will be filled', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $global_p['will_fill'] ) . '</strong></td></tr>';
		echo '<tr><td>' . esc_html__( 'Skipped (already customized in SoraDigital SEO Optimizer)', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) $global_p['skipped'] ) . '</strong></td></tr>';
		echo '</tbody></table></div>';
		if ( $global_p['keys'] ) {
			echo '<p style="color:#666;max-width:760px;">' . esc_html__( 'Will be filled:', 'soradigital-seo-optimizer' ) . ' <code>' . esc_html( implode( ', ', $global_p['keys'] ) ) . '</code></p>';
		}
		echo '<form method="post" style="margin:12px 0;">';
		wp_nonce_field( 'sseo_migration' );
		echo '<input type="hidden" name="sseo_migration_action" value="run_global">';
		echo '<button class="button button-primary" type="submit">' . esc_html__( 'Run Global Settings Migration', 'soradigital-seo-optimizer' ) . '</button></form>';
	}
	if ( isset( $log['global'] ) && is_array( $log['global'] ) ) {
		$gl = $log['global'];
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'Last global settings log: %1$s — filled: %2$s; skipped: %3$s.', 'soradigital-seo-optimizer' ), (string) $gl['time'], (string) $gl['applied'], (string) $gl['skipped'] ) ) . '</p>';
	}

	/* robots.txt cleanup section. */
	echo '</section>';
	echo '<section role="tabpanel" id="sseo-panel-robots" aria-labelledby="sseo-tab-robots" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( '5. robots.txt Sitemap Cleanup', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;max-width:760px;">' . wp_kses_post( __( 'A previous SEO plugin often leaves its own <code>Sitemap:</code> line in robots.txt (for example <code>sitemap_index.xml</code> or <code>wp-sitemap.xml</code>), which keeps pointing search engines at a sitemap that no longer exists after switching. This cleanup keeps exactly one canonical line for this plugin\'s sitemap, removes every other <code>Sitemap:</code> line, and leaves the rest of robots.txt untouched. The cleaned content is saved as the custom robots.txt (see Status &amp; Tools → robots.txt Editor). The setup wizard runs this cleanup automatically as part of its import step.', 'soradigital-seo-optimizer' ) ) . '</p>';
	if ( $robots_p['physical'] ) {
		echo '<div class="notice notice-warning inline" style="max-width:760px;"><p>' . wp_kses_post( __( 'A physical robots.txt file exists in the site root, so the server serves that file and the virtual cleanup has no effect. Remove the physical file to use this cleanup.', 'soradigital-seo-optimizer' ) ) . '</p></div>';
	} else {
		echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:560px;"><tbody>';
		echo '<tr><td>' . esc_html__( 'Canonical sitemap line', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( $robots_p['canonical_present'] ? __( 'Present', 'soradigital-seo-optimizer' ) : __( 'Missing (will be added)', 'soradigital-seo-optimizer' ) ) . '</strong></td></tr>';
		echo '<tr><td>' . esc_html__( 'Stale sitemap lines that will be removed', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( (string) count( $robots_p['stale'] ) ) . '</strong></td></tr>';
		foreach ( $robots_p['stale'] as $stale_url ) {
			echo '<tr><td style="padding-left:24px;">— <code>' . esc_html( $stale_url ) . '</code></td><td></td></tr>';
		}
		echo '</tbody></table></div>';
		echo '<form method="post" style="margin:12px 0;">';
		wp_nonce_field( 'sseo_migration' );
		echo '<input type="hidden" name="sseo_migration_action" value="run_robots">';
		echo '<button class="button button-primary" type="submit">' . esc_html__( 'Run robots.txt Cleanup', 'soradigital-seo-optimizer' ) . '</button></form>';
	}
	if ( isset( $log['robots'] ) && is_array( $log['robots'] ) ) {
		$rl2 = $log['robots'];
		/* translators: %1$s is the date/time of the last run, %2$s is the number of removed lines, %3$s is yes/no. */
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'Last robots.txt cleanup log: %1$s — removed: %2$s line(s); changed: %3$s.', 'soradigital-seo-optimizer' ), (string) $rl2['time'], (string) ( isset( $rl2['removed'] ) && is_array( $rl2['removed'] ) ? count( $rl2['removed'] ) : 0 ), ! empty( $rl2['changed'] ) ? __( 'yes', 'soradigital-seo-optimizer' ) : __( 'no', 'soradigital-seo-optimizer' ) ) ) . '</p>';
	}
	echo '</section></div></div></div>';
}
