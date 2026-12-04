<?php
/** SEO Score module: deterministic on-page content analysis in the editor. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Scoring engine. */

function sseo_score_char_len( $text ) {
	$text = (string) $text;
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}

function sseo_score_char_sub( $text, $start, $length ) {
	$text = (string) $text;
	return function_exists( 'mb_substr' ) ? mb_substr( $text, $start, $length, 'UTF-8' ) : substr( $text, $start, $length );
}

// Strip apostrophes so possessive forms match their base keyword.
function sseo_score_strip_apostrophes( $text ) {
	return str_replace( array( "'", "\u{2019}", '`' ), '', (string) $text );
}

function sseo_score_contains( $haystack, $needle ) {
	$haystack = trim( preg_replace( '/\s+/u', ' ', sseo_score_strip_apostrophes( $haystack ) ) );
	$needle   = trim( preg_replace( '/\s+/u', ' ', sseo_score_strip_apostrophes( $needle ) ) );
	if ( '' === $needle || '' === $haystack ) {
		return false;
	}
	if ( function_exists( 'mb_stripos' ) ) {
		return false !== mb_stripos( $haystack, $needle, 0, 'UTF-8' );
	}
	return false !== stripos( $haystack, $needle );
}

function sseo_score_word_count( $text ) {
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return 0;
	}
	$parts = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	return is_array( $parts ) ? count( $parts ) : 0;
}

function sseo_score_extract_headings( $html ) {
	$out = array();
	if ( preg_match_all( '/<h[23]\b[^>]*>(.*?)<\/h[23]>/is', (string) $html, $m ) ) {
		foreach ( $m[1] as $inner ) {
			$out[] = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $inner ) ) );
		}
	}
	return $out;
}

function sseo_score_extract_images( $html ) {
	$total    = 0;
	$with_alt = 0;
	if ( preg_match_all( '/<img\b[^>]*>/i', (string) $html, $m ) ) {
		foreach ( $m[0] as $tag ) {
			$total++;
			if ( preg_match( '/\balt\s*=\s*"([^"]*)"/i', $tag, $a ) || preg_match( "/\\balt\\s*=\\s*'([^']*)'/i", $tag, $a ) ) {
				if ( '' !== trim( $a[1] ) ) {
					$with_alt++;
				}
			}
		}
	}
	return array( 'total' => $total, 'with_alt' => $with_alt );
}

function sseo_score_extract_links( $html, $home_url ) {
	$internal  = 0;
	$external  = 0;
	$home_url  = rtrim( (string) $home_url, '/' );
	$home_host = (string) parse_url( $home_url, PHP_URL_HOST );
	if ( preg_match_all( '/<a\b[^>]*\bhref\s*=\s*"([^"]*)"/i', (string) $html, $m ) + preg_match_all( "/<a\\b[^>]*\\bhref\\s*=\\s*'([^']*)'/i", (string) $html, $m2 ) ) {
		$hrefs = array_merge( $m[1], isset( $m2[1] ) ? $m2[1] : array() );
		foreach ( $hrefs as $href ) {
			$href = trim( $href );
			if ( '' === $href || '#' === $href[0] ) {
				continue;
			}
			if ( preg_match( '#^https?://#i', $href ) ) {
				$host = (string) parse_url( $href, PHP_URL_HOST );
				if ( '' !== $home_host && strtolower( $host ) === strtolower( $home_host ) ) {
					$internal++;
				} else {
					$external++;
				}
			} elseif ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $href ) ) {
				continue;
			} else {
				$internal++;
			}
		}
	}
	return array( 'internal' => $internal, 'external' => $external );
}

function sseo_score_title_length_points( $len ) {
	if ( $len >= 30 && $len <= 60 ) {
		return 10;
	}
	if ( ( $len >= 20 && $len < 30 ) || ( $len > 60 && $len <= 70 ) ) {
		return 6;
	}
	if ( ( $len >= 10 && $len < 20 ) || ( $len > 70 && $len <= 80 ) ) {
		return 3;
	}
	return 0;
}

function sseo_score_desc_length_points( $len ) {
	if ( $len >= 120 && $len <= 160 ) {
		return 10;
	}
	if ( ( $len >= 100 && $len < 120 ) || ( $len > 160 && $len <= 180 ) ) {
		return 6;
	}
	if ( ( $len >= 60 && $len < 100 ) || ( $len > 180 && $len <= 200 ) ) {
		return 3;
	}
	return 0;
}

function sseo_score_content_length_points( $words ) {
	if ( $words >= 600 ) {
		return 10;
	}
	if ( $words >= 300 ) {
		return 5;
	}
	if ( $words >= 150 ) {
		return 2;
	}
	return 0;
}

function sseo_score_analyze( $input ) {
	$keyword      = isset( $input['keyword'] ) ? trim( (string) $input['keyword'] ) : '';
	$seo_title    = isset( $input['seo_title'] ) ? (string) $input['seo_title'] : '';
	$meta_desc    = isset( $input['meta_desc'] ) ? (string) $input['meta_desc'] : '';
	$slug         = isset( $input['slug'] ) ? (string) $input['slug'] : '';
	$content_html = isset( $input['content_html'] ) ? (string) $input['content_html'] : '';
	$content_text = isset( $input['content_text'] ) ? (string) $input['content_text'] : '';
	$home_url     = isset( $input['home_url'] ) ? (string) $input['home_url'] : '';

	$has_keyword = '' !== $keyword;
	$checks      = array();
	$add         = function ( $id, $label, $points, $max, $message ) use ( &$checks ) {
		$checks[] = array(
			'id'      => $id,
			'label'   => $label,
			'points'  => $points,
			'max'     => $max,
			'passed'  => $points === $max,
			'message' => $message,
		);
	};
	$kw_skip = __( 'No focus keyword set yet — this check is not scored.', 'soradigital-seo-optimizer' );

	if ( ! $has_keyword ) {
		$add( 'kw_title', __( 'Focus keyword in the SEO title', 'soradigital-seo-optimizer' ), 0, 15, $kw_skip );
	} else {
		$hit = sseo_score_contains( $seo_title, $keyword );
		$add( 'kw_title', __( 'Focus keyword in the SEO title', 'soradigital-seo-optimizer' ), $hit ? 15 : 0, 15, $hit ? __( 'The keyword appears in the SEO title.', 'soradigital-seo-optimizer' ) : __( 'The keyword does not appear in the SEO title yet.', 'soradigital-seo-optimizer' ) );
	}

	if ( ! $has_keyword ) {
		$add( 'kw_desc', __( 'Focus keyword in the meta description', 'soradigital-seo-optimizer' ), 0, 10, $kw_skip );
	} else {
		$hit = sseo_score_contains( $meta_desc, $keyword );
		$add( 'kw_desc', __( 'Focus keyword in the meta description', 'soradigital-seo-optimizer' ), $hit ? 10 : 0, 10, $hit ? __( 'The keyword appears in the meta description.', 'soradigital-seo-optimizer' ) : __( 'The keyword does not appear in the meta description yet.', 'soradigital-seo-optimizer' ) );
	}

	if ( ! $has_keyword ) {
		$add( 'kw_slug', __( 'Focus keyword in the URL slug', 'soradigital-seo-optimizer' ), 0, 10, $kw_skip );
	} else {
		$slug_text = str_replace( array( '-', '_' ), ' ', urldecode( $slug ) );
		$hit       = sseo_score_contains( $slug_text, $keyword );
		$add( 'kw_slug', __( 'Focus keyword in the URL slug', 'soradigital-seo-optimizer' ), $hit ? 10 : 0, 10, $hit ? __( 'The keyword appears in the URL slug.', 'soradigital-seo-optimizer' ) : __( 'The keyword does not appear in the URL slug yet.', 'soradigital-seo-optimizer' ) );
	}

	if ( ! $has_keyword ) {
		$add( 'kw_intro', __( 'Focus keyword at the start of the content', 'soradigital-seo-optimizer' ), 0, 10, $kw_skip );
	} else {
		$text_len  = sseo_score_char_len( $content_text );
		$intro_len = max( 1, (int) ceil( $text_len * 0.10 ) );
		$intro     = sseo_score_char_sub( $content_text, 0, $intro_len );
		$hit       = sseo_score_contains( $intro, $keyword );
		$add( 'kw_intro', __( 'Focus keyword at the start of the content', 'soradigital-seo-optimizer' ), $hit ? 10 : 0, 10, $hit ? __( 'The keyword appears in the first 10% of the content.', 'soradigital-seo-optimizer' ) : __( 'The keyword does not appear in the first 10% of the content yet.', 'soradigital-seo-optimizer' ) );
	}

	if ( ! $has_keyword ) {
		$add( 'kw_heading', __( 'Focus keyword in a subheading (H2/H3)', 'soradigital-seo-optimizer' ), 0, 10, $kw_skip );
	} else {
		$hit = false;
		foreach ( sseo_score_extract_headings( $content_html ) as $heading ) {
			if ( sseo_score_contains( $heading, $keyword ) ) {
				$hit = true;
				break;
			}
		}
		$add( 'kw_heading', __( 'Focus keyword in a subheading (H2/H3)', 'soradigital-seo-optimizer' ), $hit ? 10 : 0, 10, $hit ? __( 'The keyword appears in at least one H2/H3 subheading.', 'soradigital-seo-optimizer' ) : __( 'The keyword does not appear in any H2/H3 subheading yet.', 'soradigital-seo-optimizer' ) );
	}

	$title_len    = sseo_score_char_len( trim( $seo_title ) );
	$title_points = sseo_score_title_length_points( $title_len );
	$add( 'title_len', __( 'Ideal SEO title length (30–60 characters)', 'soradigital-seo-optimizer' ), $title_points, 10, sprintf( __( 'The SEO title is currently %d characters.', 'soradigital-seo-optimizer' ), $title_len ) . ( 10 === $title_points ? __( ' Already ideal.', 'soradigital-seo-optimizer' ) : __( ' Ideally 30–60 characters.', 'soradigital-seo-optimizer' ) ) );

	$desc_len    = sseo_score_char_len( trim( $meta_desc ) );
	$desc_points = sseo_score_desc_length_points( $desc_len );
	$add( 'desc_len', __( 'Ideal meta description length (120–160 characters)', 'soradigital-seo-optimizer' ), $desc_points, 10, sprintf( __( 'The meta description is currently %d characters.', 'soradigital-seo-optimizer' ), $desc_len ) . ( 10 === $desc_points ? __( ' Already ideal.', 'soradigital-seo-optimizer' ) : __( ' Ideally 120–160 characters.', 'soradigital-seo-optimizer' ) ) );

	$words          = sseo_score_word_count( $content_text );
	$content_points = sseo_score_content_length_points( $words );
	$add( 'content_len', __( 'Content length (full points at ≥600 words)', 'soradigital-seo-optimizer' ), $content_points, 10, sprintf( __( 'The content is currently about %d words.', 'soradigital-seo-optimizer' ), $words ) . ( 10 === $content_points ? __( ' Target met.', 'soradigital-seo-optimizer' ) : __( ' Full target is 600 words; 300 words earns partial points.', 'soradigital-seo-optimizer' ) ) );

	$images       = sseo_score_extract_images( $content_html );
	$image_points = 0 === $images['total'] ? 0 : ( $images['with_alt'] > 0 ? 5 : 2 );
	$image_msg    = 0 === $images['total'] ? __( 'There are no images in the content yet.', 'soradigital-seo-optimizer' ) : ( $images['with_alt'] > 0 ? sprintf( __( '%1$d of %2$d images have alt text.', 'soradigital-seo-optimizer' ), $images['with_alt'], $images['total'] ) : sprintf( __( 'There are %d images but none of them has alt text yet.', 'soradigital-seo-optimizer' ), $images['total'] ) );
	$add( 'image_alt', __( 'Images in the content with alt text', 'soradigital-seo-optimizer' ), $image_points, 5, $image_msg );

	$links = sseo_score_extract_links( $content_html, $home_url );
	$add( 'link_internal', __( 'Internal links ≥ 1', 'soradigital-seo-optimizer' ), $links['internal'] > 0 ? 5 : 0, 5, $links['internal'] > 0 ? sprintf( __( 'Found %d internal links.', 'soradigital-seo-optimizer' ), $links['internal'] ) : __( 'No links to other content on this site yet.', 'soradigital-seo-optimizer' ) );
	$add( 'link_external', __( 'External links ≥ 1', 'soradigital-seo-optimizer' ), $links['external'] > 0 ? 5 : 0, 5, $links['external'] > 0 ? sprintf( __( 'Found %d external links.', 'soradigital-seo-optimizer' ), $links['external'] ) : __( 'No links to other sites yet.', 'soradigital-seo-optimizer' ) );

	$score = 0;
	foreach ( $checks as $check ) {
		$score += $check['points'];
	}

	return array(
		'score'       => $score,
		'has_keyword' => $has_keyword,
		'checks'      => $checks,
	);
}

function sseo_score_color( $score ) {
	$score = (int) $score;
	if ( $score >= 80 ) {
		return '#00a32a';
	}
	if ( $score >= 50 ) {
		return '#d99600';
	}
	return '#d63638';
}

/* WordPress integration. */

function sseo_score_input_for_post( $post ) {
	$cats = array();
	$tags = array();
	if ( function_exists( 'wp_get_post_categories' ) ) {
		foreach ( (array) wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) ) as $c ) {
			$cats[] = $c;
		}
	}
	if ( function_exists( 'wp_get_post_tags' ) ) {
		$tag_objs = wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) );
		if ( is_array( $tag_objs ) ) {
			$tags = $tag_objs;
		}
	}
	$content_html = (string) $post->post_content;
	$content_text = wp_strip_all_tags( strip_shortcodes( $content_html ) );
	$ctx          = array(
		'settings'     => sseo_settings(),
		'post_type'    => $post->post_type,
		'post_title'   => get_the_title( $post ),
		'excerpt'      => ( function_exists( 'has_excerpt' ) && has_excerpt( $post ) ) ? wp_strip_all_tags( $post->post_excerpt ) : '',
		'content_text' => $content_text,
		'permalink'    => get_permalink( $post ),
		'author'       => get_the_author_meta( 'display_name', (int) $post->post_author ),
		'date'         => get_the_date( 'Y-m-d', $post ),
		'categories'   => $cats,
		'tags'         => $tags,
		'sitename'     => get_bloginfo( 'name' ),
		'paged'        => 1,
		'meta'         => sseo_post_meta_overrides( $post->ID ),
	);
	$meta = sseo_build_meta( $ctx );
	return array(
		'keyword'      => (string) get_post_meta( $post->ID, '_sseo_keyword', true ),
		'seo_title'    => $meta['title'],
		'meta_desc'    => $meta['description'],
		'slug'         => (string) $post->post_name,
		'content_html' => $content_html,
		'content_text' => $content_text,
		'home_url'     => home_url( '/' ),
	);
}

function sseo_score_recalculate( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return null;
	}
	$result = sseo_score_analyze( sseo_score_input_for_post( $post ) );
	update_post_meta( $post_id, '_sseo_score', $result['score'] );
	update_post_meta( $post_id, '_sseo_score_checks', $result['checks'] );
	return $result;
}

add_action( 'save_post', 'sseo_score_on_save', 20, 2 );
function sseo_score_on_save( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! $post || ! isset( $post->post_type ) ) {
		return;
	}
	if ( in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return;
	}
	$type = get_post_type_object( $post->post_type );
	if ( ! $type || empty( $type->public ) ) {
		return;
	}
	sseo_score_recalculate( $post_id );
}

function sseo_score_for_post( $post ) {
	$saved = get_post_meta( $post->ID, '_sseo_score', true );
	if ( '' !== $saved && null !== $saved && false !== $saved ) {
		return (int) $saved;
	}
	$result = sseo_score_analyze( sseo_score_input_for_post( $post ) );
	return $result['score'];
}

/* Post list column. */

add_action( 'admin_init', 'sseo_score_register_columns' );
function sseo_score_register_columns() {
	foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
		add_filter( 'manage_' . $pt . '_posts_columns', 'sseo_score_columns' );
		add_action( 'manage_' . $pt . '_posts_custom_column', 'sseo_score_column_content', 10, 2 );
	}
}

function sseo_score_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['sseo_score'] = __( 'SEO Score', 'soradigital-seo-optimizer' );
		}
	}
	if ( ! isset( $out['sseo_score'] ) ) {
		$out['sseo_score'] = __( 'SEO Score', 'soradigital-seo-optimizer' );
	}
	return $out;
}

function sseo_score_column_content( $column, $post_id ) {
	if ( 'sseo_score' !== $column ) {
		return;
	}
	$post = get_post( $post_id );
	if ( ! $post ) {
		echo '—';
		return;
	}
	$score = sseo_score_for_post( $post );
	echo '<span style="font-weight:700;color:' . esc_attr( sseo_score_color( $score ) ) . ';">' . esc_html( (string) $score ) . '</span><span style="color:#999;"> / 100</span>';
}

/* Score panel in the meta box. */

function sseo_score_render_panel( $post ) {
	$result = sseo_score_analyze( sseo_score_input_for_post( $post ) );
	$score  = $result['score'];
	$color  = sseo_score_color( $score );

	echo '<div style="border:1px solid #dcdcde;background:#fff;padding:12px 14px;margin-bottom:14px;">';
	echo '<div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">';
	echo '<div style="font-size:34px;font-weight:700;line-height:1;color:' . esc_attr( $color ) . ';">' . esc_html( (string) $score ) . '<span style="font-size:15px;color:#666;"> / 100</span></div>';
	echo '<div style="flex:1;min-width:180px;"><div style="background:#f0f0f1;height:10px;border-radius:5px;overflow:hidden;"><div style="background:' . esc_attr( $color ) . ';height:10px;width:' . esc_attr( (string) $score ) . '%;"></div></div>';
	echo '<p style="margin:6px 0 0;color:#666;font-size:12px;">' . esc_html__( 'SEO Score — a writing-aid heuristic from the last saved data, not a ranking guarantee. Change a field and save the post to refresh the number.', 'soradigital-seo-optimizer' ) . '</p></div>';
	echo '</div>';

	if ( ! $result['has_keyword'] ) {
		echo '<div style="background:#fcf9e8;border:1px solid #dba617;padding:8px 10px;margin-top:10px;">' . wp_kses_post( __( '<strong>The focus keyword is still empty.</strong> Fill in the Focus Keyword field below to unlock the 55 keyword-check points — without a keyword, the maximum score is only 45.', 'soradigital-seo-optimizer' ) ) . '</div>';
	}

	echo '<ul style="margin:10px 0 0;">';
	foreach ( $result['checks'] as $check ) {
		$mark  = $check['passed'] ? '<span style="color:#00a32a;font-weight:700;">&#10003;</span>' : '<span style="color:#d63638;font-weight:700;">&#10007;</span>';
		$pts   = '<span style="color:#666;">(' . esc_html( (string) $check['points'] ) . '/' . esc_html( (string) $check['max'] ) . ')</span>';
		echo '<li style="margin:4px 0;">' . $mark . ' <strong>' . esc_html( $check['label'] ) . '</strong> ' . $pts . '<br><span style="color:#666;font-size:12px;margin-left:18px;">' . esc_html( $check['message'] ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $mark/$pts markup internal aman.
	}
	echo '</ul></div>';
}

/* Live character counter. */

add_action( 'admin_enqueue_scripts', 'sseo_score_admin_js' );
function sseo_score_admin_js( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	wp_register_script( 'sseo-admin', false, array(), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-admin' );
	$js = <<<'JS'
(function () {
	function bindCounter(fieldId, counterId, min, max) {
		var field = document.getElementById(fieldId);
		var counter = document.getElementById(counterId);
		if (!field || !counter) { return; }
		function update() {
			var len = field.value.length;
			var ideal = len >= min && len <= max;
			counter.textContent = len + ' __SSEO_CHARS__' + (ideal ? ' — ideal (' + min + '\u2013' + max + ')' : ' — ideal ' + min + '\u2013' + max);
			counter.style.color = ideal ? '#00a32a' : '#d99600';
		}
		field.addEventListener('input', update);
		update();
	}
	bindCounter('sseo_f_title', 'sseo_title_count', 30, 60);
	bindCounter('sseo_f_desc', 'sseo_desc_count', 120, 160);
})();
JS;
	$js = str_replace( '__SSEO_CHARS__', __( 'characters', 'soradigital-seo-optimizer' ), $js );
	wp_add_inline_script( 'sseo-admin', $js );
}
