<?php
/** Recipe module: Recipe sections and Recipe schema from a single source in post content. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

function sseo_recipe_lines( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$out[] = $line;
		}
	}
	return $out;
}

function sseo_recipe_ingredients_from_items( $items ) {
	$out = array();
	if ( ! is_array( $items ) ) {
		return $out;
	}
	foreach ( $items as $item ) {
		if ( is_array( $item ) ) {
			continue;
		}
		$line = trim( (string) $item );
		if ( '' !== $line ) {
			$out[] = $line;
		}
	}
	return $out;
}

/** Parse recipe body text into ingredients and steps from its labeled sections. */
function sseo_recipe_parse_body( $text ) {
	$result = array(
		'ingredients' => array(),
		'steps'       => array(),
	);
	$text   = (string) $text;
	if ( '' === trim( $text ) ) {
		return $result;
	}
	$section    = '';
	$step_lines = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $raw_line ) {
		$line = trim( $raw_line );
		if ( 0 === stripos( $line, 'Bahan:' ) ) {
			$section = 'ingredients';
			$rest    = trim( substr( $line, strlen( 'Bahan:' ) ) );
			if ( '' !== $rest ) {
				$result['ingredients'][] = $rest;
			}
			continue;
		}
		if ( 0 === stripos( $line, 'Langkah:' ) ) {
			$section = 'steps';
			$rest    = trim( substr( $line, strlen( 'Langkah:' ) ) );
			if ( '' !== $rest ) {
				$step_lines[] = $rest;
			}
			continue;
		}
		if ( 'ingredients' === $section ) {
			if ( '' !== $line ) {
				$result['ingredients'][] = $line;
			}
		} elseif ( 'steps' === $section ) {
			$step_lines[] = $raw_line;
		}
	}
	if ( $step_lines ) {
		$result['steps'] = sseo_howto_parse_steps( implode( "\n", $step_lines ) );
	}
	return $result;
}

function sseo_recipe_extract_from_content( $content ) {
	$content = (string) $content;
	if ( '' === trim( $content ) ) {
		return null;
	}
	$events = array();

	if ( preg_match_all( '/\[(sora_recipe|sseo_recipe)((?:\s[^\]]*)?)\](.*?)\[\/\1\]/s', $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m as $mm ) {
			$atts  = sseo_body_shortcode_atts( $mm[2][0] );
			$body  = sseo_recipe_parse_body( sseo_howto_normalize_text( $mm[3][0] ) );
			$steps = sseo_howto_finalize_steps( $body['steps'] );
			if ( ! $body['ingredients'] && ! $steps ) {
				continue;
			}
			$events[] = array(
				(int) $mm[0][1],
				array(
					'title'        => isset( $atts['judul'] ) ? $atts['judul'] : '',
					'description'  => isset( $atts['deskripsi'] ) ? $atts['deskripsi'] : '',
					'prep_minutes' => isset( $atts['prep'] ) ? (int) $atts['prep'] : 0,
					'cook_minutes' => isset( $atts['cook'] ) ? (int) $atts['cook'] : 0,
					'yield'        => isset( $atts['hasil'] ) ? $atts['hasil'] : '',
					'image'        => isset( $atts['gambar'] ) ? $atts['gambar'] : '',
					'ingredients'  => $body['ingredients'],
					'steps'        => $steps,
				),
			);
		}
	}

	$block_pattern = '/<!--\s+wp:sora-seo\/recipe(?:\s+(\{(?:[^{}]|(?1))*\}))?\s*\/?-->/s';
	if ( preg_match_all( $block_pattern, $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m as $mm ) {
			if ( ! isset( $mm[1] ) || ! isset( $mm[1][1] ) || -1 === $mm[1][1] || '' === $mm[1][0] ) {
				continue;
			}
			$attrs = json_decode( $mm[1][0], true );
			if ( ! is_array( $attrs ) ) {
				continue;
			}
			$ingredients = array();
			if ( isset( $attrs['ingredientsText'] ) ) {
				$ingredients = sseo_recipe_lines( $attrs['ingredientsText'] );
			} elseif ( isset( $attrs['ingredients'] ) ) {
				$ingredients = sseo_recipe_ingredients_from_items( $attrs['ingredients'] );
			}
			$steps = sseo_howto_finalize_steps( sseo_howto_steps_from_items( isset( $attrs['steps'] ) ? $attrs['steps'] : array() ) );
			if ( ! $ingredients && ! $steps ) {
				continue;
			}
			$events[] = array(
				(int) $mm[0][1],
				array(
					'title'        => isset( $attrs['title'] ) ? (string) $attrs['title'] : '',
					'description'  => isset( $attrs['description'] ) ? (string) $attrs['description'] : '',
					'prep_minutes' => isset( $attrs['prep'] ) ? (int) $attrs['prep'] : 0,
					'cook_minutes' => isset( $attrs['cook'] ) ? (int) $attrs['cook'] : 0,
					'yield'        => isset( $attrs['yield'] ) ? (string) $attrs['yield'] : '',
					'image'        => isset( $attrs['image'] ) ? (string) $attrs['image'] : '',
					'ingredients'  => $ingredients,
					'steps'        => $steps,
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

function sseo_recipe_render_html( $data ) {
	$data        = is_array( $data ) ? $data : array();
	$ingredients = sseo_recipe_ingredients_from_items( isset( $data['ingredients'] ) ? $data['ingredients'] : array() );
	$steps       = sseo_howto_finalize_steps( isset( $data['steps'] ) ? $data['steps'] : array() );
	if ( ! $ingredients && ! $steps ) {
		return '';
	}
	$title = isset( $data['title'] ) ? trim( (string) $data['title'] ) : '';
	$desc  = isset( $data['description'] ) ? trim( (string) $data['description'] ) : '';
	$out   = '<section class="sseo-recipe">';
	if ( '' !== $title ) {
		$out .= '<h2 class="sseo-recipe-title">' . esc_html( sseo_howto_plain_text( $title ) ) . '</h2>';
	}
	if ( '' !== $desc ) {
		$out .= '<p class="sseo-recipe-desc">' . sseo_howto_text_html( $desc ) . '</p>';
	}
	$meta = array();
	$prep = isset( $data['prep_minutes'] ) ? (int) $data['prep_minutes'] : 0;
	$cook = isset( $data['cook_minutes'] ) ? (int) $data['cook_minutes'] : 0;
	if ( $prep > 0 ) {
		$meta[] = sprintf( __( 'Prep %d min', 'soradigital-seo-optimizer' ), $prep );
	}
	if ( $cook > 0 ) {
		$meta[] = sprintf( __( 'Cook %d min', 'soradigital-seo-optimizer' ), $cook );
	}
	if ( isset( $data['yield'] ) && '' !== trim( (string) $data['yield'] ) ) {
		$meta[] = sprintf( __( 'Yield %s', 'soradigital-seo-optimizer' ), esc_html( sseo_howto_plain_text( (string) $data['yield'] ) ) );
	}
	if ( $meta ) {
		$out .= '<p class="sseo-recipe-meta">' . implode( ' · ', $meta ) . '</p>';
	}
	if ( $ingredients ) {
		$out .= '<h3 class="sseo-recipe-ingredients-title">' . esc_html__( 'Ingredients', 'soradigital-seo-optimizer' ) . '</h3>';
		$out .= '<ul class="sseo-recipe-ingredients">';
		foreach ( $ingredients as $ing ) {
			$out .= '<li>' . esc_html( sseo_howto_plain_text( $ing ) ) . '</li>';
		}
		$out .= '</ul>';
	}
	if ( $steps ) {
		$out .= '<h3 class="sseo-recipe-steps-title">' . esc_html__( 'Instructions', 'soradigital-seo-optimizer' ) . '</h3>';
		$out .= '<ol class="sseo-recipe-steps">';
		foreach ( $steps as $s ) {
			$out .= '<li class="sseo-recipe-step">';
			$out .= '<h4 class="sseo-recipe-step-name">' . esc_html( sseo_howto_plain_text( $s['name'] ) ) . '</h4>';
			foreach ( preg_split( '/\n\s*\n/', $s['text'] ) as $para ) {
				$para = trim( $para );
				if ( '' === $para ) {
					continue;
				}
				$out .= '<p class="sseo-recipe-step-text">' . sseo_howto_text_html( $para ) . '</p>';
			}
			$out .= '</li>';
		}
		$out .= '</ol>';
	}
	return $out . '</section>';
}

function sseo_recipe_schema_fields( $opts ) {
	$content = isset( $opts['content'] ) ? (string) $opts['content'] : '';
	$data    = sseo_recipe_extract_from_content( $content );
	if ( null === $data ) {
		return null;
	}
	$ingredients = array();
	foreach ( $data['ingredients'] as $ing ) {
		$plain = sseo_howto_plain_text( $ing );
		if ( '' !== $plain ) {
			$ingredients[] = $plain;
		}
	}
	$steps = sseo_howto_steps_for_schema( $data['steps'] );
	if ( ! $ingredients && ! $steps ) {
		return null;
	}
	$name = sseo_howto_plain_text( $data['title'] );
	if ( '' === $name ) {
		$name = sseo_howto_plain_text( isset( $opts['post_title'] ) ? $opts['post_title'] : '' );
	}
	$recipe = array(
		'name'        => $name,
		'ingredients' => $ingredients,
		'steps'       => $steps,
	);
	$desc = sseo_howto_plain_text( $data['description'] );
	if ( '' !== $desc ) {
		$recipe['description'] = $desc;
	}
	$image = trim( (string) $data['image'] );
	if ( '' === $image && isset( $opts['featured_image'] ) ) {
		$image = trim( (string) $opts['featured_image'] );
	}
	if ( '' !== $image ) {
		$recipe['image'] = $image;
	}
	if ( $data['prep_minutes'] > 0 ) {
		$recipe['prep_minutes'] = $data['prep_minutes'];
	}
	if ( $data['cook_minutes'] > 0 ) {
		$recipe['cook_minutes'] = $data['cook_minutes'];
	}
	$yield = sseo_howto_plain_text( $data['yield'] );
	if ( '' !== $yield ) {
		$recipe['recipe_yield'] = $yield;
	}
	return array( 'recipe_data' => $recipe );
}

/* WordPress layer: styles, shortcode, block, editor buttons. */

function sseo_recipe_css() {
	return '.sseo-recipe{margin:0 0 24px}'
		. '.sseo-recipe-title{margin:0 0 12px}'
		. '.sseo-recipe-desc{margin:0 0 12px}'
		. '.sseo-recipe-meta{margin:0 0 14px;color:#555}'
		. '.sseo-recipe-ingredients{margin:0 0 16px 20px;padding:0}'
		. '.sseo-recipe-steps{margin:0 0 0 20px;padding:0}'
		. '.sseo-recipe-step{margin:0 0 16px}'
		. '.sseo-recipe-step-name{margin:0 0 6px}'
		. '.sseo-recipe-step-text{margin:0 0 10px}'
		. '.sseo-recipe-block-placeholder{border:1px dashed #949494;background:#f6f7f7;padding:16px}';
}

function sseo_recipe_enqueue_styles() {
	if ( ! function_exists( 'wp_register_style' ) ) {
		return;
	}
	wp_register_style( 'sseo-recipe', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-recipe' );
	wp_add_inline_style( 'sseo-recipe', sseo_recipe_css() );
}

add_shortcode( 'sora_recipe', 'sseo_recipe_shortcode_render' );
add_shortcode( 'sseo_recipe', 'sseo_recipe_shortcode_render' );
function sseo_recipe_shortcode_render( $atts = array(), $content = '' ) {
	$atts = is_array( $atts ) ? $atts : array();
	$body = sseo_recipe_parse_body( sseo_howto_normalize_text( (string) $content ) );
	if ( ! $body['ingredients'] && ! $body['steps'] ) {
		return '';
	}
	$title = isset( $atts['judul'] ) ? (string) $atts['judul'] : sseo_howto_post_title();
	sseo_recipe_enqueue_styles();
	return sseo_recipe_render_html(
		array(
			'title'        => $title,
			'description'  => isset( $atts['deskripsi'] ) ? (string) $atts['deskripsi'] : '',
			'prep_minutes' => isset( $atts['prep'] ) ? (int) $atts['prep'] : 0,
			'cook_minutes' => isset( $atts['cook'] ) ? (int) $atts['cook'] : 0,
			'yield'        => isset( $atts['hasil'] ) ? (string) $atts['hasil'] : '',
			'ingredients'  => $body['ingredients'],
			'steps'        => $body['steps'],
		)
	);
}

function sseo_recipe_block_render( $attributes = array() ) {
	$attributes  = is_array( $attributes ) ? $attributes : array();
	$ingredients = array();
	if ( isset( $attributes['ingredientsText'] ) ) {
		$ingredients = sseo_recipe_lines( $attributes['ingredientsText'] );
	} elseif ( isset( $attributes['ingredients'] ) ) {
		$ingredients = sseo_recipe_ingredients_from_items( $attributes['ingredients'] );
	}
	$steps = sseo_howto_steps_from_items( isset( $attributes['steps'] ) ? $attributes['steps'] : array() );
	if ( ! $ingredients && ! $steps ) {
		return '';
	}
	$title = isset( $attributes['title'] ) ? (string) $attributes['title'] : sseo_howto_post_title();
	sseo_recipe_enqueue_styles();
	return sseo_recipe_render_html(
		array(
			'title'        => $title,
			'description'  => isset( $attributes['description'] ) ? (string) $attributes['description'] : '',
			'prep_minutes' => isset( $attributes['prep'] ) ? (int) $attributes['prep'] : 0,
			'cook_minutes' => isset( $attributes['cook'] ) ? (int) $attributes['cook'] : 0,
			'yield'        => isset( $attributes['yield'] ) ? (string) $attributes['yield'] : '',
			'ingredients'  => $ingredients,
			'steps'        => $steps,
		)
	);
}

function sseo_recipe_asset_url( $file ) {
	return plugin_dir_url( SSEO_DIR . 'soradigital-seo-optimizer.php' ) . 'assets/' . $file;
}

add_action( 'init', 'sseo_recipe_init' );
function sseo_recipe_init() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script( 'sseo-recipe-block', sseo_recipe_asset_url( 'recipe-block.js' ), array( 'wp-blocks', 'wp-element', 'wp-components' ), SSEO_VERSION, true );
	register_block_type(
		'sora-seo/recipe',
		array(
			'editor_script'   => 'sseo-recipe-block',
			'render_callback' => 'sseo_recipe_block_render',
			'attributes'      => array(
				'title'           => array(
					'type'    => 'string',
					'default' => '',
				),
				'description'     => array(
					'type'    => 'string',
					'default' => '',
				),
				'prep'            => array(
					'type'    => 'string',
					'default' => '',
				),
				'cook'            => array(
					'type'    => 'string',
					'default' => '',
				),
				'yield'           => array(
					'type'    => 'string',
					'default' => '',
				),
				'image'           => array(
					'type'    => 'string',
					'default' => '',
				),
				'ingredientsText' => array(
					'type'    => 'string',
					'default' => '',
				),
				'steps'           => array(
					'type'    => 'array',
					'default' => array(),
				),
			),
		)
	);
}

/* Classic editor: TinyMCE and QuickTags buttons. */

add_filter( 'mce_buttons', 'sseo_recipe_mce_buttons' );
function sseo_recipe_mce_buttons( $buttons ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $buttons;
	}
	if ( ! is_array( $buttons ) || in_array( 'sseo_recipe', $buttons, true ) ) {
		return $buttons;
	}
	$pos = array_search( 'sseo_howto', $buttons, true );
	if ( false === $pos ) {
		$pos = array_search( 'sseo_faq', $buttons, true );
	}
	if ( false !== $pos ) {
		array_splice( $buttons, $pos + 1, 0, array( 'sseo_recipe' ) );
	} else {
		$buttons[] = 'sseo_recipe';
	}
	return $buttons;
}

add_filter( 'mce_external_plugins', 'sseo_recipe_mce_plugins' );
function sseo_recipe_mce_plugins( $plugins ) {
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return $plugins;
	}
	if ( ! is_array( $plugins ) ) {
		$plugins = array();
	}
	$plugins['sseo_recipe'] = sseo_recipe_asset_url( 'recipe-tinymce.js' );
	return $plugins;
}

add_action( 'admin_enqueue_scripts', 'sseo_recipe_admin_scripts' );
function sseo_recipe_admin_scripts( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	wp_register_script( 'sseo-recipe-admin', sseo_recipe_asset_url( 'recipe-admin.js' ), array( 'quicktags' ), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-recipe-admin' );
}
