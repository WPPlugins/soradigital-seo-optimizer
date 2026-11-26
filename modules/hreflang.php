<?php
/** Hreflang module: alternate-language link tags for posts with language counterparts. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

function sseo_hreflang_valid_lang( $lang ) {
	return is_string( $lang ) && 1 === preg_match( '/^[a-z]{2}(-[A-Za-z]{2,4})?$/', $lang );
}

function sseo_hreflang_clean_lang( $lang ) {
	$lang = trim( (string) $lang );
	if ( '' === $lang ) {
		return '';
	}
	$parts    = explode( '-', $lang );
	$parts[0] = strtolower( $parts[0] );
	$lang     = implode( '-', $parts );
	return sseo_hreflang_valid_lang( $lang ) ? $lang : '';
}

function sseo_hreflang_normalize_meta( $raw, $default_lang = 'id' ) {
	$default_lang = sseo_hreflang_clean_lang( $default_lang );
	if ( '' === $default_lang ) {
		$default_lang = 'id';
	}
	if ( ! is_array( $raw ) ) {
		$raw = array();
	}
	$lang = isset( $raw['lang'] ) ? sseo_hreflang_clean_lang( $raw['lang'] ) : '';
	if ( '' === $lang ) {
		$lang = $default_lang;
	}
	$pairs = array();
	if ( isset( $raw['pairs'] ) && is_array( $raw['pairs'] ) ) {
		foreach ( $raw['pairs'] as $pair ) {
			if ( ! is_array( $pair ) ) {
				continue;
			}
			$pair_lang = isset( $pair['lang'] ) ? sseo_hreflang_clean_lang( $pair['lang'] ) : '';
			$post_id   = isset( $pair['post_id'] ) ? (int) $pair['post_id'] : 0;
			$url       = isset( $pair['url'] ) ? trim( (string) $pair['url'] ) : '';
			if ( '' === $pair_lang || ( $post_id <= 0 && '' === $url ) ) {
				continue;
			}
			$pairs[] = array(
				'post_id' => max( 0, $post_id ),
				'url'     => $url,
				'lang'    => $pair_lang,
			);
			if ( count( $pairs ) >= 10 ) {
				break;
			}
		}
	}
	return array( 'lang' => $lang, 'pairs' => $pairs );
}

function sseo_hreflang_tags_for( $ctx ) {
	$default_lang = isset( $ctx['default_lang'] ) ? (string) $ctx['default_lang'] : 'id';
	$self_lang    = isset( $ctx['self_lang'] ) ? (string) $ctx['self_lang'] : '';
	$self_url     = isset( $ctx['self_url'] ) ? trim( (string) $ctx['self_url'] ) : '';
	if ( ! sseo_hreflang_valid_lang( $self_lang ) ) {
		$self_lang = sseo_hreflang_valid_lang( $default_lang ) ? $default_lang : '';
	}
	if ( '' === $self_lang || '' === $self_url ) {
		return array();
	}

	$tags    = array( array( 'hreflang' => $self_lang, 'href' => $self_url ) );
	$by_lang = array( $self_lang => $self_url );
	if ( isset( $ctx['pairs'] ) && is_array( $ctx['pairs'] ) ) {
		foreach ( $ctx['pairs'] as $pair ) {
			if ( ! is_array( $pair ) ) {
				continue;
			}
			$lang = isset( $pair['lang'] ) ? (string) $pair['lang'] : '';
			$url  = isset( $pair['url'] ) ? trim( (string) $pair['url'] ) : '';
			if ( ! sseo_hreflang_valid_lang( $lang ) || '' === $url || isset( $by_lang[ $lang ] ) ) {
				continue;
			}
			$by_lang[ $lang ] = $url;
			$tags[]           = array( 'hreflang' => $lang, 'href' => $url );
		}
	}

	$mode = isset( $ctx['xdefault'] ) ? (string) $ctx['xdefault'] : 'default';
	if ( 'home' === $mode ) {
		$home_url = isset( $ctx['home_url'] ) ? trim( (string) $ctx['home_url'] ) : '';
		if ( '' !== $home_url ) {
			$tags[] = array( 'hreflang' => 'x-default', 'href' => $home_url );
		}
	} elseif ( 'default' === $mode && isset( $by_lang[ $default_lang ] ) ) {
		$tags[] = array( 'hreflang' => 'x-default', 'href' => $by_lang[ $default_lang ] );
	}
	return $tags;
}

/* WordPress layer. */

function sseo_hreflang_post_data( $post_id ) {
	$settings = sseo_settings();
	$default  = isset( $settings['hreflang_default_lang'] ) ? (string) $settings['hreflang_default_lang'] : 'id';
	return sseo_hreflang_normalize_meta( get_post_meta( $post_id, '_sseo_hreflang', true ), $default );
}

function sseo_hreflang_resolve_pairs( $post_id, $data ) {
	$out = array();
	foreach ( $data['pairs'] as $pair ) {
		if ( $pair['post_id'] > 0 ) {
			if ( $pair['post_id'] === (int) $post_id ) {
				continue;
			}
			$target = get_post( $pair['post_id'] );
			if ( ! $target || 'publish' !== (string) $target->post_status ) {
				continue;
			}
			$url = get_permalink( $pair['post_id'] );
			if ( ! $url ) {
				continue;
			}
			$out[] = array( 'lang' => $pair['lang'], 'url' => (string) $url );
		} elseif ( '' !== $pair['url'] ) {
			$out[] = array( 'lang' => $pair['lang'], 'url' => $pair['url'] );
		}
	}
	return $out;
}

function sseo_hreflang_current_tags() {
	$settings = sseo_settings();
	if ( empty( $settings['hreflang_enabled'] ) || ! is_singular() ) {
		return array();
	}
	$post = get_queried_object();
	if ( ! $post || ! isset( $post->ID ) || 'publish' !== (string) $post->post_status ) {
		return array();
	}
	$data  = sseo_hreflang_post_data( $post->ID );
	$pairs = sseo_hreflang_resolve_pairs( $post->ID, $data );
	if ( ! $pairs ) {
		return array();
	}
	return sseo_hreflang_tags_for(
		array(
			'self_lang'    => $data['lang'],
			'self_url'     => (string) get_permalink( $post ),
			'pairs'        => $pairs,
			'default_lang' => isset( $settings['hreflang_default_lang'] ) ? (string) $settings['hreflang_default_lang'] : 'id',
			'xdefault'     => isset( $settings['hreflang_xdefault'] ) ? (string) $settings['hreflang_xdefault'] : 'default',
			'home_url'     => home_url( '/' ),
		)
	);
}

add_action( 'wp_head', 'sseo_hreflang_output', 3 );
function sseo_hreflang_output() {
	if ( ! sseo_head_enabled() ) {
		return;
	}
	foreach ( sseo_hreflang_current_tags() as $tag ) {
		echo '<link rel="alternate" hreflang="' . esc_attr( $tag['hreflang'] ) . '" href="' . esc_url( $tag['href'] ) . '">' . "\n";
	}
}

/* Meta box rows and saving. */

function sseo_hreflang_referrers( $post_id ) {
	$needle = '"post_id";i:' . (int) $post_id . ';';
	$found  = get_posts(
		array(
			'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
			'post_status'    => 'any',
			'posts_per_page' => 10,
			'exclude'        => array( (int) $post_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => '_sseo_hreflang',
					'value'   => $needle,
					'compare' => 'LIKE',
				),
			),
		)
	);
	$out = array();
	foreach ( $found as $other ) {
		$data = sseo_hreflang_post_data( $other->ID );
		foreach ( $data['pairs'] as $pair ) {
			if ( $pair['post_id'] === (int) $post_id ) {
				$out[] = array(
					'post_id' => (int) $other->ID,
					'title'   => get_the_title( $other ),
					'lang'    => $pair['lang'],
				);
				break;
			}
		}
	}
	return $out;
}

function sseo_hreflang_render_rows( $post ) {
	$settings = sseo_settings();
	$data     = sseo_hreflang_post_data( $post->ID );
	$slots    = $data['pairs'];
	while ( count( $slots ) < 3 ) {
		$slots[] = array( 'post_id' => 0, 'url' => '', 'lang' => '' );
	}
	$slots = array_slice( $slots, 0, 3 );

	echo '<tr><th>Hreflang</th><td>';
	echo '<label for="sseo_hf_lang">' . esc_html__( 'This post\'s language', 'soradigital-seo-optimizer' ) . '</label> ';
	echo '<input id="sseo_hf_lang" type="text" name="sseo_hreflang_lang" size="8" value="' . esc_attr( $data['lang'] ) . '" placeholder="' . esc_attr( isset( $settings['hreflang_default_lang'] ) ? $settings['hreflang_default_lang'] : 'id' ) . '">';
	echo '<p class="description">' . wp_kses_post( __( 'Language counterparts of this post. Each row: fill in the counterpart\'s <strong>post ID</strong> (its URL is taken from its permalink) <em>or</em> a raw <strong>URL</strong> for counterparts outside this site — if both are filled in, the ID wins — plus the <strong>language code</strong> (e.g. <code>en</code>, <code>en-US</code>). Hreflang tags only appear when this post is published and has at least one published/filled counterpart. Fill in the counterparts on both sides so the tags are reciprocal.', 'soradigital-seo-optimizer' ) ) . '</p>';
	foreach ( $slots as $i => $pair ) {
		echo '<p style="margin:6px 0;">';
		echo '<input type="number" min="0" name="sseo_hreflang_ids[]" value="' . esc_attr( $pair['post_id'] > 0 ? (string) $pair['post_id'] : '' ) . '" placeholder="' . esc_attr__( 'Post ID', 'soradigital-seo-optimizer' ) . '" style="width:100px;"> ';
		echo '<input type="url" name="sseo_hreflang_urls[]" value="' . esc_attr( $pair['url'] ) . '" placeholder="' . esc_attr__( 'or a raw URL https://…', 'soradigital-seo-optimizer' ) . '" style="width:300px;"> ';
		echo '<input type="text" name="sseo_hreflang_langs[]" value="' . esc_attr( $pair['lang'] ) . '" placeholder="' . esc_attr__( 'language (en)', 'soradigital-seo-optimizer' ) . '" style="width:110px;">';
		echo '</p>';
	}
	$referrers = sseo_hreflang_referrers( $post->ID );
	if ( $referrers ) {
		foreach ( $referrers as $ref ) {
			echo '<p class="description" style="color:#996800;">' . wp_kses_post( sprintf( __( 'Note: post #%1$d &ldquo;%2$s&rdquo; points to this post as its &lsquo;%3$s&rsquo; counterpart — make sure the list above also points back so the hreflang tags are reciprocal.', 'soradigital-seo-optimizer' ), (int) $ref['post_id'], esc_html( $ref['title'] ), esc_html( $ref['lang'] ) ) ) . '</p>';
		}
	}
	echo '</td></tr>';
}

add_action( 'save_post', 'sseo_hreflang_save_meta_box', 20, 2 );
function sseo_hreflang_save_meta_box( $post_id, $post ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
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
	$settings = sseo_settings();
	$default  = isset( $settings['hreflang_default_lang'] ) ? (string) $settings['hreflang_default_lang'] : 'id';

	$ids   = isset( $_POST['sseo_hreflang_ids'] ) && is_array( $_POST['sseo_hreflang_ids'] ) ? array_values( wp_unslash( $_POST['sseo_hreflang_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$urls  = isset( $_POST['sseo_hreflang_urls'] ) && is_array( $_POST['sseo_hreflang_urls'] ) ? array_values( wp_unslash( $_POST['sseo_hreflang_urls'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$langs = isset( $_POST['sseo_hreflang_langs'] ) && is_array( $_POST['sseo_hreflang_langs'] ) ? array_values( wp_unslash( $_POST['sseo_hreflang_langs'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput

	$pairs = array();
	$count = max( count( $ids ), count( $urls ), count( $langs ) );
	for ( $i = 0; $i < $count; $i++ ) {
		$pairs[] = array(
			'post_id' => isset( $ids[ $i ] ) ? (int) $ids[ $i ] : 0,
			'url'     => isset( $urls[ $i ] ) ? esc_url_raw( (string) $urls[ $i ] ) : '',
			'lang'    => isset( $langs[ $i ] ) ? sanitize_text_field( (string) $langs[ $i ] ) : '',
		);
	}
	$data = sseo_hreflang_normalize_meta(
		array(
			'lang'  => isset( $_POST['sseo_hreflang_lang'] ) ? sanitize_text_field( wp_unslash( $_POST['sseo_hreflang_lang'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'pairs' => $pairs,
		),
		$default
	);
	if ( ! $data['pairs'] && $data['lang'] === $default ) {
		delete_post_meta( $post_id, '_sseo_hreflang' );
		return;
	}
	update_post_meta( $post_id, '_sseo_hreflang', $data );
}
