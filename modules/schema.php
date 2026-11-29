<?php
/** Schema module: JSON-LD @graph output with automatic nodes, per-post schema types and a guided builder. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_SCHEMA_EXTRA_MAX', 5 );

/* Type and field definitions. */

function sseo_schema_types() {
	$text     = 'text';
	$area     = 'textarea';
	$num      = 'number';
	$url      = 'url';
	$lines    = 'lines';
	$avail    = array( 'type' => 'select', 'options' => array( 'https://schema.org/InStock' => 'In Stock', 'https://schema.org/OutOfStock' => 'Out of Stock', 'https://schema.org/PreOrder' => 'Pre-Order' ) );
	return array(
		'Article' => array( 'label' => 'Article', 'status' => 'semantic', 'status_note' => __( 'Semantic: helps search engines understand the article\'s content, author, and publisher — no special rich result.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'headline'    => array( 'label' => __( 'Headline (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description' => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'author_name' => array( 'label' => __( 'Author name (empty = the post author)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'image'       => array( 'label' => __( 'Image URL (empty = the featured image)', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'BlogPosting' => array( 'label' => 'Blog Posting', 'status' => 'semantic', 'status_note' => __( 'Semantic: helps search engines understand the blog post\'s content — no special rich result.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'headline'    => array( 'label' => __( 'Headline (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description' => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'author_name' => array( 'label' => __( 'Author name (empty = the post author)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'image'       => array( 'label' => __( 'Image URL (empty = the featured image)', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'NewsArticle' => array( 'label' => 'News Article', 'status' => 'conditional', 'status_note' => __( 'Eligible to appear in Top Stories; not a general rich result.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'headline'    => array( 'label' => __( 'Headline (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description' => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'author_name' => array( 'label' => __( 'Author name (empty = the post author)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'image'       => array( 'label' => __( 'Image URL (empty = the featured image)', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'FAQPage' => array( 'label' => 'FAQ Page', 'status' => 'conditional', 'status_note' => __( 'Google limits the FAQ rich result to government & health sites; on other sites the schema still helps search engines understand the content.', 'soradigital-seo-optimizer' ), 'fields' => array() ),
		'HowTo' => array( 'label' => 'HowTo', 'status' => 'semantic', 'status_note' => __( 'Google discontinued the HowTo rich result in 2023; the schema still helps search engines understand the content.', 'soradigital-seo-optimizer' ), 'fields' => array() ),
		'Product' => array( 'label' => 'Product', 'status' => 'rich', 'status_note' => __( 'Rich result active: product price, availability & rating can appear in search results.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'         => array( 'label' => __( 'Product name (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description'  => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'image'        => array( 'label' => __( 'Image URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
			'brand'        => array( 'label' => 'Brand', 'type' => $text ),
			'sku'          => array( 'label' => 'SKU', 'type' => $text ),
			'price'        => array( 'label' => __( 'Price', 'soradigital-seo-optimizer' ), 'type' => $num ),
			'currency'     => array( 'label' => __( 'Currency', 'soradigital-seo-optimizer' ), 'type' => $text, 'default' => 'IDR' ),
			'availability' => array( 'label' => __( 'Availability', 'soradigital-seo-optimizer' ), 'type' => 'select', 'options' => $avail['options'] ),
			'rating_value' => array( 'label' => __( 'Rating (e.g. 4.8)', 'soradigital-seo-optimizer' ), 'type' => $num ),
			'review_count' => array( 'label' => __( 'Review count', 'soradigital-seo-optimizer' ), 'type' => $num ),
		) ),
		'Recipe' => array( 'label' => 'Recipe', 'status' => 'rich', 'status_note' => __( 'Rich result active: ingredients, cooking time & recipe rating can appear in search results.', 'soradigital-seo-optimizer' ), 'fields' => array() ),
		'Event' => array( 'label' => 'Event', 'status' => 'rich', 'status_note' => __( 'Rich result active: event date, time & location can appear in search results.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'            => array( 'label' => __( 'Event name (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description'     => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'start_date'      => array( 'label' => __( 'Start (YYYY-MM-DD or ISO 8601)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'end_date'        => array( 'label' => __( 'End', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'location_name'   => array( 'label' => __( 'Location name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'location_address' => array( 'label' => __( 'Location address', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'image'           => array( 'label' => __( 'Image URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'VideoObject' => array( 'label' => 'Video Object', 'status' => 'rich', 'status_note' => __( 'Rich result active: the video can stand out in search results and the Video tab.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'         => array( 'label' => __( 'Video title (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description'  => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'thumbnail'    => array( 'label' => __( 'Thumbnail URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
			'upload_date'  => array( 'label' => __( 'Upload date (YYYY-MM-DD)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'duration'     => array( 'label' => __( 'ISO 8601 duration (e.g. PT5M30S)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'content_url'  => array( 'label' => __( 'Video file URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
			'embed_url'    => array( 'label' => __( 'Embed URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'LocalBusiness' => array( 'label' => 'Local Business', 'status' => 'rich', 'status_note' => __( 'Rich result active: the business profile can appear in local search results & Maps.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'          => array( 'label' => __( 'Business name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description'   => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'address'       => array( 'label' => __( 'Full address', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'telephone'     => array( 'label' => __( 'Phone', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'opening_hours' => array( 'label' => __( 'Opening hours (e.g. Mo-Su 09:00-21:00)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'price_range'   => array( 'label' => __( 'Price range (e.g. Rp50rb-Rp200rb)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'image'         => array( 'label' => __( 'Image URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'Person' => array( 'label' => 'Person', 'status' => 'semantic', 'status_note' => __( 'Semantic: helps search engines understand this person\'s profile — no special rich result.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'        => array( 'label' => __( 'Name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'job_title'   => array( 'label' => __( 'Job title', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description' => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'url'         => array( 'label' => __( 'Profile URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
			'image'       => array( 'label' => __( 'Photo URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'Service' => array( 'label' => 'Service', 'status' => 'semantic', 'status_note' => __( 'Semantic: helps search engines understand the service & its provider — no special rich result.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'          => array( 'label' => __( 'Service name (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description'   => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'provider_name' => array( 'label' => __( 'Provider name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'area_served'   => array( 'label' => __( 'Area served', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'service_type'  => array( 'label' => __( 'Service type', 'soradigital-seo-optimizer' ), 'type' => $text ),
		) ),
		'Restaurant' => array( 'label' => 'Restaurant', 'status' => 'rich', 'status_note' => __( 'Rich result active: the restaurant profile can appear in local search results & Maps.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'          => array( 'label' => __( 'Restaurant name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'serves_cuisine' => array( 'label' => __( 'Cuisine type', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'price_range'   => array( 'label' => __( 'Price range', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'address'       => array( 'label' => __( 'Address', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'telephone'     => array( 'label' => __( 'Phone', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'image'         => array( 'label' => __( 'Image URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'Course' => array( 'label' => 'Course', 'status' => 'semantic', 'status_note' => __( 'Google discontinued the course rich result feature; the schema still helps search engines understand the content.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'          => array( 'label' => __( 'Course name (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description'   => array( 'label' => __( 'Description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'provider_name' => array( 'label' => __( 'Organizer name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'provider_url'  => array( 'label' => __( 'Provider URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'Book' => array( 'label' => 'Book', 'status' => 'semantic', 'status_note' => __( 'Google discontinued the book actions feature; the schema still helps search engines understand the content.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'          => array( 'label' => __( 'Book title (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'author'        => array( 'label' => __( 'Author', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'isbn'          => array( 'label' => 'ISBN', 'type' => $text ),
			'publisher'     => array( 'label' => __( 'Publisher', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'date_published' => array( 'label' => __( 'Publication date (YYYY-MM-DD)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'in_language'   => array( 'label' => __( 'Language (e.g. id / en)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'image'         => array( 'label' => __( 'Cover URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'JobPosting' => array( 'label' => 'Job Posting', 'status' => 'rich', 'status_note' => __( 'Rich result active: the vacancy appears in Google\'s job feature (Google for Jobs).', 'soradigital-seo-optimizer' ), 'fields' => array(
			'title'           => array( 'label' => __( 'Job title (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'description'     => array( 'label' => __( 'Job description', 'soradigital-seo-optimizer' ), 'type' => $area ),
			'date_posted'     => array( 'label' => __( 'Posting date (YYYY-MM-DD)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'valid_through'   => array( 'label' => __( 'Valid through (YYYY-MM-DD)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'employment_type' => array( 'label' => __( 'Employment type', 'soradigital-seo-optimizer' ), 'type' => 'select', 'options' => array( 'FULL_TIME' => 'Full-time', 'PART_TIME' => 'Part-time', 'CONTRACTOR' => __( 'Contract', 'soradigital-seo-optimizer' ), 'TEMPORARY' => __( 'Temporary', 'soradigital-seo-optimizer' ), 'INTERN' => __( 'Internship', 'soradigital-seo-optimizer' ), 'VOLUNTEER' => __( 'Volunteer', 'soradigital-seo-optimizer' ), 'PER_DIEM' => __( 'Per diem', 'soradigital-seo-optimizer' ), 'OTHER' => __( 'Other', 'soradigital-seo-optimizer' ) ) ),
			'org_name'        => array( 'label' => __( 'Company name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'org_url'         => array( 'label' => __( 'Company URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
			'location'        => array( 'label' => __( 'Location (city/address)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'salary_value'    => array( 'label' => __( 'Salary (number)', 'soradigital-seo-optimizer' ), 'type' => $num ),
			'salary_currency' => array( 'label' => __( 'Salary currency', 'soradigital-seo-optimizer' ), 'type' => $text, 'default' => 'IDR' ),
			'salary_unit'     => array( 'label' => __( 'Salary unit', 'soradigital-seo-optimizer' ), 'type' => 'select', 'options' => array( 'MONTH' => __( 'Per month', 'soradigital-seo-optimizer' ), 'YEAR' => __( 'Per year', 'soradigital-seo-optimizer' ), 'HOUR' => __( 'Per hour', 'soradigital-seo-optimizer' ), 'WEEK' => __( 'Per week', 'soradigital-seo-optimizer' ), 'DAY' => __( 'Per day', 'soradigital-seo-optimizer' ) ) ),
		) ),
		'SoftwareApplication' => array( 'label' => 'Software Application', 'status' => 'conditional', 'status_note' => __( 'App result display is limited to certain contexts.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'name'         => array( 'label' => __( 'App name (empty = the post title)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'category'     => array( 'label' => __( 'Category (e.g. BusinessApplication)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'os'           => array( 'label' => __( 'Operating system (e.g. Web, Android)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'price'        => array( 'label' => __( 'Price (0 = free)', 'soradigital-seo-optimizer' ), 'type' => $num ),
			'currency'     => array( 'label' => __( 'Currency', 'soradigital-seo-optimizer' ), 'type' => $text, 'default' => 'IDR' ),
			'rating_value' => array( 'label' => __( 'Rating (e.g. 4.7)', 'soradigital-seo-optimizer' ), 'type' => $num ),
			'review_count' => array( 'label' => __( 'Review count', 'soradigital-seo-optimizer' ), 'type' => $num ),
			'url'          => array( 'label' => __( 'App URL', 'soradigital-seo-optimizer' ), 'type' => $url ),
		) ),
		'Review' => array( 'label' => 'Review', 'status' => 'conditional', 'status_note' => __( 'Stars only appear attached to supporting types; self-reviews for organizations/local businesses are not shown.', 'soradigital-seo-optimizer' ), 'fields' => array(
			'item_name'   => array( 'label' => __( 'Reviewed item name', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'item_type'   => array( 'label' => __( 'Item type', 'soradigital-seo-optimizer' ), 'type' => 'select', 'options' => array( 'Product' => 'Product', 'LocalBusiness' => 'LocalBusiness', 'Book' => 'Book', 'Movie' => 'Movie', 'Course' => 'Course', 'SoftwareApplication' => 'SoftwareApplication', 'Restaurant' => 'Restaurant' ) ),
			'rating_value' => array( 'label' => __( 'Rating value', 'soradigital-seo-optimizer' ), 'type' => $num ),
			'rating_best' => array( 'label' => __( 'Maximum rating', 'soradigital-seo-optimizer' ), 'type' => $num, 'default' => '5' ),
			'author'      => array( 'label' => __( 'Review author (empty = the post author)', 'soradigital-seo-optimizer' ), 'type' => $text ),
			'review_body' => array( 'label' => __( 'Review body', 'soradigital-seo-optimizer' ), 'type' => $area ),
		) ),
	);
}

function sseo_schema_status_suffix( $status ) {
	switch ( $status ) {
		case 'rich':
			return __( ' — Rich result active', 'soradigital-seo-optimizer' );
		case 'conditional':
			return __( ' — Conditional', 'soradigital-seo-optimizer' );
		case 'semantic':
			return __( ' — Semantic', 'soradigital-seo-optimizer' );
	}
	return '';
}

function sseo_schema_builder_types() {
	$out = array();
	foreach ( sseo_schema_types() as $slug => $def ) {
		if ( ! empty( $def['fields'] ) ) {
			$out[ $slug ] = $def;
		}
	}
	return $out;
}

function sseo_schema_match_type( $raw_type ) {
	$key = sanitize_key( (string) $raw_type );
	foreach ( sseo_schema_types() as $slug => $def ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( strtolower( $slug ) === $key ) {
			return $slug;
		}
	}
	return '';
}

/* Global schema templates per post type. */

function sseo_schema_template_for( $post_type, $templates ) {
	if ( ! is_array( $templates ) || ! isset( $templates[ $post_type ] ) || ! is_scalar( $templates[ $post_type ] ) ) {
		return '';
	}
	$type = sseo_schema_match_type( (string) $templates[ $post_type ] );
	if ( '' === $type ) {
		return '';
	}
	$builder = sseo_schema_builder_types();
	return isset( $builder[ $type ] ) ? $type : '';
}

function sseo_schema_resolve_primary_type( $saved, $post_type, $templates ) {
	if ( is_array( $saved ) && isset( $saved['type'] ) && '' !== trim( (string) $saved['type'] ) ) {
		return (string) $saved['type'];
	}
	$template = sseo_schema_template_for( $post_type, $templates );
	return '' !== $template ? $template : 'Article';
}

/** Whether a primary schema type blocks an auto-detected HowTo node. */
function sseo_schema_howto_detect_blocked( $type ) {
	return in_array( (string) $type, array( 'Product', 'Recipe' ), true );
}

function sseo_schema_sanitize_templates( $raw ) {
	$out = array();
	if ( ! is_array( $raw ) ) {
		return $out;
	}
	$builder = sseo_schema_builder_types();
	foreach ( $raw as $pt => $type ) {
		if ( ! is_scalar( $pt ) || ! is_scalar( $type ) ) {
			continue;
		}
		$matched = sseo_schema_match_type( (string) $type );
		if ( '' !== $matched && isset( $builder[ $matched ] ) ) {
			$out[ sanitize_key( (string) $pt ) ] = $matched;
		}
	}
	return $out;
}

/* Field sanitization (shared: main type and Builder). */

function sseo_schema_sanitize_field_value( $fdef, $v ) {
	if ( ! is_scalar( $v ) ) {
		return '';
	}
	switch ( isset( $fdef['type'] ) ? $fdef['type'] : 'text' ) {
		case 'url':
			return esc_url_raw( $v );
		case 'number':
			return is_numeric( $v ) ? (string) $v : '';
		case 'select':
			return isset( $fdef['options'][ $v ] ) ? $v : '';
		case 'textarea':
		case 'lines':
		case 'steps':
			return sanitize_textarea_field( $v );
		default:
			return sanitize_text_field( $v );
	}
}

function sseo_schema_sanitize_values( $def, $raw_values ) {
	$out = array();
	if ( ! is_array( $raw_values ) ) {
		return $out;
	}
	foreach ( ( isset( $def['fields'] ) && is_array( $def['fields'] ) ? $def['fields'] : array() ) as $key => $fdef ) {
		if ( ! isset( $raw_values[ $key ] ) ) {
			continue;
		}
		$v = sseo_schema_sanitize_field_value( $fdef, $raw_values[ $key ] );
		if ( '' !== $v ) {
			$out[ $key ] = $v;
		}
	}
	return $out;
}

/* Additional schema (Builder). */

function sseo_schema_sanitize_extra_item( $raw_item ) {
	if ( ! is_array( $raw_item ) || ! isset( $raw_item['type'] ) ) {
		return null;
	}
	$type = sseo_schema_match_type( $raw_item['type'] );
	if ( '' === $type ) {
		return null;
	}
	$builder = sseo_schema_builder_types();
	if ( ! isset( $builder[ $type ] ) ) {
		return null;
	}
	$values = sseo_schema_sanitize_values(
		$builder[ $type ],
		( isset( $raw_item['values'] ) && is_array( $raw_item['values'] ) ) ? $raw_item['values'] : array()
	);
	return array( 'type' => $type, 'values' => $values );
}

function sseo_schema_sanitize_extra( $raw ) {
	$out = array();
	if ( ! is_array( $raw ) ) {
		return $out;
	}
	foreach ( $raw as $item ) {
		$clean = sseo_schema_sanitize_extra_item( $item );
		if ( null !== $clean ) {
			$out[] = $clean;
		}
		if ( count( $out ) >= SSEO_SCHEMA_EXTRA_MAX ) {
			break;
		}
	}
	return $out;
}

function sseo_schema_extra_summary( $item ) {
	if ( ! is_array( $item ) ) {
		return '';
	}
	$values = ( isset( $item['values'] ) && is_array( $item['values'] ) ) ? $item['values'] : array();
	$pick   = '';
	foreach ( array( 'name', 'headline', 'title', 'item_name' ) as $key ) {
		if ( ! empty( $values[ $key ] ) && is_scalar( $values[ $key ] ) ) {
			$pick = trim( (string) $values[ $key ] );
			break;
		}
	}
	if ( '' === $pick ) {
		foreach ( $values as $v ) {
			if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) {
				$pick = trim( (string) $v );
				break;
			}
		}
	}
	if ( '' === $pick ) {
		return __( '(empty — the name uses the post title)', 'soradigital-seo-optimizer' );
	}
	if ( strlen( $pick ) > 90 ) {
		$pick = substr( $pick, 0, 90 ) . '…';
	}
	return $pick;
}

/* Field parsing helpers. */

function sseo_lines( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$out[] = $line;
		}
	}
	return $out;
}

/** Parse FAQ text in "Q:" / "A:" format; blank lines separate blocks. */
function sseo_parse_faq_text( $text ) {
	$pairs = array();
	$blocks = preg_split( '/\n\s*\n/', trim( (string) $text ) );
	foreach ( $blocks as $block ) {
		$q = '';
		$a = '';
		foreach ( preg_split( '/\r\n|\r|\n/', $block ) as $line ) {
			$line = trim( $line );
			if ( 0 === stripos( $line, 'Q:' ) ) {
				$q = trim( substr( $line, 2 ) );
			} elseif ( 0 === stripos( $line, 'A:' ) ) {
				$a = trim( substr( $line, 2 ) );
			} elseif ( '' !== $a ) {
				$a .= ' ' . $line;
			} elseif ( '' !== $q ) {
				$q .= ' ' . $line;
			}
		}
		if ( '' !== $q && '' !== $a ) {
			$pairs[] = array( 'q' => $q, 'a' => $a );
		}
	}
	return $pairs;
}

/** Parse steps: one per line, in "Title | Body" format or plain text. */
function sseo_parse_steps( $text ) {
	$steps = array();
	foreach ( sseo_lines( $text ) as $i => $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( 2 === count( $parts ) ) {
			$steps[] = array( 'name' => $parts[0], 'text' => $parts[1] );
		} else {
			$steps[] = array( 'name' => sprintf( __( 'Step %d', 'soradigital-seo-optimizer' ), $i + 1 ), 'text' => $parts[0] );
		}
	}
	return $steps;
}

function sseo_minutes_to_iso8601( $minutes ) {
	$m = (int) $minutes;
	if ( $m <= 0 ) {
		return '';
	}
	$h = intdiv( $m, 60 );
	$r = $m % 60;
	$out = 'PT';
	if ( $h > 0 ) {
		$out .= $h . 'H';
	}
	if ( $r > 0 ) {
		$out .= $r . 'M';
	}
	return 'PT0M' === $out ? '' : $out;
}

/* Schema node building. */

function sseo_f( $fields, $key ) {
	return isset( $fields[ $key ] ) ? trim( (string) $fields[ $key ] ) : '';
}

// True when a stored value still holds an unexpanded template variable.
function sseo_schema_has_template_var( $value ) {
	return 1 === preg_match( '/%[a-z0-9_]+%/i', (string) $value );
}

function sseo_rating_node( $fields ) {
	$value = sseo_f( $fields, 'rating_value' );
	$count = sseo_f( $fields, 'review_count' );
	if ( '' === $value ) {
		return null;
	}
	$node = array(
		'@type'       => 'AggregateRating',
		'ratingValue' => (float) $value,
		'bestRating'  => isset( $fields['rating_best'] ) && '' !== sseo_f( $fields, 'rating_best' ) ? (float) sseo_f( $fields, 'rating_best' ) : 5,
	);
	if ( '' !== $count ) {
		$node['reviewCount'] = (int) $count;
	}
	return $node;
}

function sseo_schema_build_node( $type, $fields, $ctx ) {
	$f = is_array( $fields ) ? $fields : array();
	$name = sseo_f( $f, 'name' );
	if ( '' === $name || sseo_schema_has_template_var( $name ) ) {
		$name = sseo_f( $f, 'headline' );
	}
	if ( '' === $name || sseo_schema_has_template_var( $name ) ) {
		$name = sseo_f( $f, 'title' );
	}
	if ( '' === $name || sseo_schema_has_template_var( $name ) ) {
		$name = $ctx['post_title'];
	}
	$node = array( '@type' => $type );

	switch ( $type ) {
		case 'Article':
		case 'BlogPosting':
		case 'NewsArticle':
			$node['headline']      = $name;
			$article_desc          = sseo_f( $f, 'description' );
			$node['description']   = ( '' !== $article_desc && ! sseo_schema_has_template_var( $article_desc ) ) ? $article_desc : $ctx['excerpt'];
			$node['datePublished'] = $ctx['date_published'];
			$node['dateModified']  = $ctx['date_modified'];
			$author = sseo_f( $f, 'author_name' ) ?: $ctx['author_name'];
			if ( '' !== $author ) {
				$node['author'] = array( '@type' => 'Person', 'name' => $author );
			}
			$img = sseo_f( $f, 'image' ) ?: $ctx['featured_image'];
			if ( '' !== $img ) {
				$node['image'] = $img;
			}
			if ( ! empty( $ctx['org_id'] ) ) {
				$node['publisher'] = array( '@id' => $ctx['org_id'] );
			}
			break;

		case 'FAQPage':
			$pairs = isset( $f['faq_pairs'] ) && is_array( $f['faq_pairs'] ) ? $f['faq_pairs'] : sseo_parse_faq_text( isset( $f['faq_text'] ) ? $f['faq_text'] : '' );
			$entities = array();
			foreach ( $pairs as $p ) {
				$entities[] = array(
					'@type'          => 'Question',
					'name'           => $p['q'],
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $p['a'] ),
				);
			}
			if ( ! $entities ) {
				return null;
			}
			$node['mainEntity'] = $entities;
			break;

		case 'HowTo':
			if ( isset( $f['howto_data'] ) && is_array( $f['howto_data'] ) ) {
				$hd           = $f['howto_data'];
				$node['name'] = sseo_f( $hd, 'name' ) ?: $name;
				if ( sseo_f( $hd, 'description' ) ) {
					$node['description'] = sseo_f( $hd, 'description' );
				}
				$steps = array();
				foreach ( ( isset( $hd['steps'] ) && is_array( $hd['steps'] ) ? $hd['steps'] : array() ) as $s ) {
					if ( ! is_array( $s ) ) {
						continue;
					}
					$steps[] = array(
						'@type'    => 'HowToStep',
						'position' => count( $steps ) + 1,
						'name'     => isset( $s['name'] ) ? (string) $s['name'] : '',
						'text'     => isset( $s['text'] ) ? (string) $s['text'] : '',
					);
				}
				if ( ! $steps ) {
					return null;
				}
				$node['step'] = $steps;
				break;
			}
			$node['name'] = $name;
			if ( sseo_f( $f, 'description' ) ) {
				$node['description'] = sseo_f( $f, 'description' );
			}
			$steps = array();
			foreach ( sseo_parse_steps( isset( $f['steps_text'] ) ? $f['steps_text'] : '' ) as $i => $s ) {
				$steps[] = array(
					'@type'    => 'HowToStep',
					'position' => $i + 1,
					'name'     => $s['name'],
					'text'     => $s['text'],
				);
			}
			if ( $steps ) {
				$node['step'] = $steps;
			}
			break;

		case 'Product':
			$node['name'] = $name;
			$product_desc = sseo_f( $f, 'description' );
			if ( '' !== $product_desc && ! sseo_schema_has_template_var( $product_desc ) ) {
				$node['description'] = $product_desc;
			}
			$img = sseo_f( $f, 'image' ) ?: $ctx['featured_image'];
			if ( '' !== $img ) {
				$node['image'] = $img;
			}
			if ( sseo_f( $f, 'brand' ) ) {
				$node['brand'] = array( '@type' => 'Brand', 'name' => sseo_f( $f, 'brand' ) );
			}
			if ( sseo_f( $f, 'sku' ) ) {
				$node['sku'] = sseo_f( $f, 'sku' );
			}
			if ( '' !== sseo_f( $f, 'price' ) ) {
				$node['offers'] = array(
					'@type'         => 'Offer',
					'url'           => $ctx['permalink'],
					'priceCurrency' => sseo_f( $f, 'currency' ) ?: 'IDR',
					'price'         => (float) sseo_f( $f, 'price' ),
					'availability'  => sseo_f( $f, 'availability' ) ?: 'https://schema.org/InStock',
				);
			}
			$rating = sseo_rating_node( $f );
			if ( $rating ) {
				$node['aggregateRating'] = $rating;
			}
			break;

		case 'Recipe':
			if ( isset( $f['recipe_data'] ) && is_array( $f['recipe_data'] ) ) {
				$rd           = $f['recipe_data'];
				$node['name'] = sseo_f( $rd, 'name' ) ?: $name;
				if ( sseo_f( $rd, 'description' ) ) {
					$node['description'] = sseo_f( $rd, 'description' );
				}
				$img = sseo_f( $rd, 'image' ) ?: $ctx['featured_image'];
				if ( '' !== $img ) {
					$node['image'] = $img;
				}
				$prep_min = isset( $rd['prep_minutes'] ) ? (int) $rd['prep_minutes'] : 0;
				$cook_min = isset( $rd['cook_minutes'] ) ? (int) $rd['cook_minutes'] : 0;
				$prep     = sseo_minutes_to_iso8601( $prep_min );
				$cook     = sseo_minutes_to_iso8601( $cook_min );
				if ( $prep ) {
					$node['prepTime'] = $prep;
				}
				if ( $cook ) {
					$node['cookTime'] = $cook;
				}
				if ( $prep && $cook ) {
					$total = sseo_minutes_to_iso8601( $prep_min + $cook_min );
					if ( $total ) {
						$node['totalTime'] = $total;
					}
				}
				if ( sseo_f( $rd, 'recipe_yield' ) ) {
					$node['recipeYield'] = sseo_f( $rd, 'recipe_yield' );
				}
				$ing = array();
				foreach ( ( isset( $rd['ingredients'] ) && is_array( $rd['ingredients'] ) ? $rd['ingredients'] : array() ) as $line ) {
					$line = trim( (string) $line );
					if ( '' !== $line ) {
						$ing[] = $line;
					}
				}
				if ( $ing ) {
					$node['recipeIngredient'] = $ing;
				}
				$steps = array();
				foreach ( ( isset( $rd['steps'] ) && is_array( $rd['steps'] ) ? $rd['steps'] : array() ) as $s ) {
					if ( ! is_array( $s ) ) {
						continue;
					}
					$steps[] = array(
						'@type'    => 'HowToStep',
						'position' => count( $steps ) + 1,
						'name'     => isset( $s['name'] ) ? (string) $s['name'] : '',
						'text'     => isset( $s['text'] ) ? (string) $s['text'] : '',
					);
				}
				if ( $steps ) {
					$node['recipeInstructions'] = $steps;
				}
				if ( ! $ing && ! $steps ) {
					return null;
				}
				break;
			}
			$node['name'] = $name;
			if ( sseo_f( $f, 'description' ) ) {
				$node['description'] = sseo_f( $f, 'description' );
			}
			$img = sseo_f( $f, 'image' ) ?: $ctx['featured_image'];
			if ( '' !== $img ) {
				$node['image'] = $img;
			}
			$prep = sseo_minutes_to_iso8601( sseo_f( $f, 'prep_minutes' ) );
			$cook = sseo_minutes_to_iso8601( sseo_f( $f, 'cook_minutes' ) );
			if ( $prep ) {
				$node['prepTime'] = $prep;
			}
			if ( $cook ) {
				$node['cookTime'] = $cook;
			}
			if ( sseo_f( $f, 'recipe_yield' ) ) {
				$node['recipeYield'] = sseo_f( $f, 'recipe_yield' );
			}
			$ing = sseo_lines( isset( $f['ingredients'] ) ? $f['ingredients'] : '' );
			if ( $ing ) {
				$node['recipeIngredient'] = $ing;
			}
			$steps = array();
			foreach ( sseo_parse_steps( isset( $f['instructions'] ) ? $f['instructions'] : '' ) as $s ) {
				$steps[] = array( '@type' => 'HowToStep', 'name' => $s['name'], 'text' => $s['text'] );
			}
			if ( $steps ) {
				$node['recipeInstructions'] = $steps;
			}
			break;

		case 'Event':
			$node['name'] = $name;
			if ( sseo_f( $f, 'description' ) ) {
				$node['description'] = sseo_f( $f, 'description' );
			}
			if ( sseo_f( $f, 'start_date' ) ) {
				$node['startDate'] = sseo_f( $f, 'start_date' );
			}
			if ( sseo_f( $f, 'end_date' ) ) {
				$node['endDate'] = sseo_f( $f, 'end_date' );
			}
			if ( sseo_f( $f, 'location_name' ) || sseo_f( $f, 'location_address' ) ) {
				$node['location'] = array(
					'@type'   => 'Place',
					'name'    => sseo_f( $f, 'location_name' ) ?: $name,
					'address' => sseo_f( $f, 'location_address' ),
				);
			}
			$node['eventStatus'] = 'https://schema.org/EventScheduled';
			break;

		case 'VideoObject':
			$node['name'] = $name;
			$node['description'] = sseo_f( $f, 'description' ) ?: $ctx['excerpt'];
			$thumb = sseo_f( $f, 'thumbnail' ) ?: $ctx['featured_image'];
			if ( '' !== $thumb ) {
				$node['thumbnailUrl'] = $thumb;
			}
			$node['uploadDate'] = sseo_f( $f, 'upload_date' ) ?: $ctx['date_published'];
			if ( sseo_f( $f, 'duration' ) ) {
				$node['duration'] = sseo_f( $f, 'duration' );
			}
			if ( sseo_f( $f, 'content_url' ) ) {
				$node['contentUrl'] = sseo_f( $f, 'content_url' );
			}
			if ( sseo_f( $f, 'embed_url' ) ) {
				$node['embedUrl'] = sseo_f( $f, 'embed_url' );
			}
			break;

		case 'LocalBusiness':
			$node['name'] = $name;
			foreach ( array( 'description' => 'description', 'telephone' => 'telephone', 'price_range' => 'priceRange', 'opening_hours' => 'openingHours' ) as $key => $prop ) {
				if ( sseo_f( $f, $key ) ) {
					$node[ $prop ] = sseo_f( $f, $key );
				}
			}
			if ( sseo_f( $f, 'address' ) ) {
				$node['address'] = array( '@type' => 'PostalAddress', 'streetAddress' => sseo_f( $f, 'address' ) );
			}
			$img = sseo_f( $f, 'image' ) ?: $ctx['featured_image'];
			if ( '' !== $img ) {
				$node['image'] = $img;
			}
			break;

		case 'Person':
			$node['name'] = $name;
			foreach ( array( 'job_title' => 'jobTitle', 'description' => 'description', 'url' => 'url', 'image' => 'image' ) as $key => $prop ) {
				if ( sseo_f( $f, $key ) ) {
					$node[ $prop ] = sseo_f( $f, $key );
				}
			}
			break;

		case 'Service':
			$node['name'] = $name;
			if ( sseo_f( $f, 'description' ) ) {
				$node['description'] = sseo_f( $f, 'description' );
			}
			if ( sseo_f( $f, 'service_type' ) ) {
				$node['serviceType'] = sseo_f( $f, 'service_type' );
			}
			if ( sseo_f( $f, 'area_served' ) ) {
				$node['areaServed'] = sseo_f( $f, 'area_served' );
			}
			if ( sseo_f( $f, 'provider_name' ) ) {
				$node['provider'] = array( '@type' => 'Organization', 'name' => sseo_f( $f, 'provider_name' ) );
			} elseif ( ! empty( $ctx['org_id'] ) ) {
				$node['provider'] = array( '@id' => $ctx['org_id'] );
			}
			break;

		case 'Restaurant':
			$node['name'] = $name;
			foreach ( array( 'serves_cuisine' => 'servesCuisine', 'price_range' => 'priceRange', 'telephone' => 'telephone' ) as $key => $prop ) {
				if ( sseo_f( $f, $key ) ) {
					$node[ $prop ] = sseo_f( $f, $key );
				}
			}
			if ( sseo_f( $f, 'address' ) ) {
				$node['address'] = array( '@type' => 'PostalAddress', 'streetAddress' => sseo_f( $f, 'address' ) );
			}
			$img = sseo_f( $f, 'image' ) ?: $ctx['featured_image'];
			if ( '' !== $img ) {
				$node['image'] = $img;
			}
			break;

		case 'Course':
			$node['name'] = $name;
			if ( sseo_f( $f, 'description' ) ) {
				$node['description'] = sseo_f( $f, 'description' );
			}
			$provider = array( '@type' => 'Organization' );
			if ( sseo_f( $f, 'provider_name' ) ) {
				$provider['name'] = sseo_f( $f, 'provider_name' );
			}
			if ( sseo_f( $f, 'provider_url' ) ) {
				$provider['url'] = sseo_f( $f, 'provider_url' );
			}
			if ( count( $provider ) > 1 ) {
				$node['provider'] = $provider;
			} elseif ( ! empty( $ctx['org_id'] ) ) {
				$node['provider'] = array( '@id' => $ctx['org_id'] );
			}
			break;

		case 'Book':
			$node['name'] = $name;
			if ( sseo_f( $f, 'author' ) ) {
				$node['author'] = array( '@type' => 'Person', 'name' => sseo_f( $f, 'author' ) );
			}
			foreach ( array( 'isbn' => 'isbn', 'date_published' => 'datePublished', 'in_language' => 'inLanguage' ) as $key => $prop ) {
				if ( sseo_f( $f, $key ) ) {
					$node[ $prop ] = sseo_f( $f, $key );
				}
			}
			if ( sseo_f( $f, 'publisher' ) ) {
				$node['publisher'] = array( '@type' => 'Organization', 'name' => sseo_f( $f, 'publisher' ) );
			}
			$img = sseo_f( $f, 'image' ) ?: $ctx['featured_image'];
			if ( '' !== $img ) {
				$node['image'] = $img;
			}
			break;

		case 'JobPosting':
			$node['title'] = $name;
			$node['description'] = sseo_f( $f, 'description' ) ?: $ctx['excerpt'];
			$node['datePosted'] = sseo_f( $f, 'date_posted' ) ?: substr( (string) $ctx['date_published'], 0, 10 );
			if ( sseo_f( $f, 'valid_through' ) ) {
				$node['validThrough'] = sseo_f( $f, 'valid_through' );
			}
			if ( sseo_f( $f, 'employment_type' ) ) {
				$node['employmentType'] = sseo_f( $f, 'employment_type' );
			}
			$org = array( '@type' => 'Organization', 'name' => sseo_f( $f, 'org_name' ) );
			if ( sseo_f( $f, 'org_url' ) ) {
				$org['sameAs'] = sseo_f( $f, 'org_url' );
			}
			if ( '' !== $org['name'] ) {
				$node['hiringOrganization'] = $org;
			}
			if ( sseo_f( $f, 'location' ) ) {
				$node['jobLocation'] = array(
					'@type'   => 'Place',
					'address' => array( '@type' => 'PostalAddress', 'addressLocality' => sseo_f( $f, 'location' ) ),
				);
			}
			if ( '' !== sseo_f( $f, 'salary_value' ) ) {
				$node['baseSalary'] = array(
					'@type'    => 'MonetaryAmount',
					'currency' => sseo_f( $f, 'salary_currency' ) ?: 'IDR',
					'value'    => array(
						'@type'    => 'QuantitativeValue',
						'value'    => (float) sseo_f( $f, 'salary_value' ),
						'unitText' => sseo_f( $f, 'salary_unit' ) ?: 'MONTH',
					),
				);
			}
			break;

		case 'SoftwareApplication':
			$node['name'] = $name;
			if ( sseo_f( $f, 'category' ) ) {
				$node['applicationCategory'] = sseo_f( $f, 'category' );
			}
			if ( sseo_f( $f, 'os' ) ) {
				$node['operatingSystem'] = sseo_f( $f, 'os' );
			}
			if ( sseo_f( $f, 'url' ) ) {
				$node['url'] = sseo_f( $f, 'url' );
			}
			if ( '' !== sseo_f( $f, 'price' ) ) {
				$node['offers'] = array(
					'@type'         => 'Offer',
					'price'         => (float) sseo_f( $f, 'price' ),
					'priceCurrency' => sseo_f( $f, 'currency' ) ?: 'IDR',
				);
			}
			$rating = sseo_rating_node( $f );
			if ( $rating ) {
				$node['aggregateRating'] = $rating;
			}
			break;

		case 'Review':
			$item_type = sseo_f( $f, 'item_type' ) ?: 'Product';
			$node['itemReviewed'] = array( '@type' => $item_type, 'name' => sseo_f( $f, 'item_name' ) ?: $name );
			if ( '' !== sseo_f( $f, 'rating_value' ) ) {
				$node['reviewRating'] = array(
					'@type'       => 'Rating',
					'ratingValue' => (float) sseo_f( $f, 'rating_value' ),
					'bestRating'  => '' !== sseo_f( $f, 'rating_best' ) ? (float) sseo_f( $f, 'rating_best' ) : 5,
				);
			}
			$author = sseo_f( $f, 'author' ) ?: $ctx['author_name'];
			if ( '' !== $author ) {
				$node['author'] = array( '@type' => 'Person', 'name' => $author );
			}
			if ( sseo_f( $f, 'review_body' ) ) {
				$node['reviewBody'] = sseo_f( $f, 'review_body' );
			}
			$node['datePublished'] = $ctx['date_published'];
			break;

		default:
			return null;
	}
	return $node;
}

function sseo_schema_build_extra_nodes( $items, $ctx ) {
	$nodes = array();
	if ( ! is_array( $items ) ) {
		return $nodes;
	}
	$builder   = sseo_schema_builder_types();
	$permalink = isset( $ctx['permalink'] ) ? (string) $ctx['permalink'] : '';
	foreach ( $items as $item ) {
		if ( count( $nodes ) >= SSEO_SCHEMA_EXTRA_MAX ) {
			break;
		}
		if ( ! is_array( $item ) || ! isset( $item['type'] ) ) {
			continue;
		}
		$type = sseo_schema_match_type( $item['type'] );
		if ( '' === $type || ! isset( $builder[ $type ] ) ) {
			continue;
		}
		$values = ( isset( $item['values'] ) && is_array( $item['values'] ) ) ? $item['values'] : array();
		$node   = sseo_schema_build_node( $type, $values, $ctx );
		if ( ! is_array( $node ) || empty( $node['@type'] ) ) {
			continue;
		}
		if ( '' !== $permalink && ! isset( $node['@id'] ) ) {
			$node = array_merge( array( '@id' => $permalink . '#extra-' . ( count( $nodes ) + 1 ) ), $node );
		}
		$nodes[] = $node;
	}
	return $nodes;
}

/* Raw custom JSON-LD. */

function sseo_validate_custom_jsonld( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return array( 'valid' => true, 'nodes' => array(), 'error' => '' );
	}
	$data = json_decode( $raw, true );
	if ( null === $data || JSON_ERROR_NONE !== json_last_error() ) {
		return array( 'valid' => false, 'nodes' => array(), 'error' => sprintf( __( 'Invalid JSON: %s', 'soradigital-seo-optimizer' ), json_last_error_msg() ) );
	}
	$nodes = array();
	if ( isset( $data['@graph'] ) && is_array( $data['@graph'] ) ) {
		foreach ( $data['@graph'] as $n ) {
			if ( is_array( $n ) ) {
				unset( $n['@context'] );
				$nodes[] = $n;
			}
		}
	} elseif ( isset( $data['@type'] ) ) {
		unset( $data['@context'] );
		$nodes[] = $data;
	} elseif ( array_values( $data ) === $data ) {
		foreach ( $data as $n ) {
			if ( is_array( $n ) && isset( $n['@type'] ) ) {
				unset( $n['@context'] );
				$nodes[] = $n;
			}
		}
	}
	if ( ! $nodes ) {
		return array( 'valid' => false, 'nodes' => array(), 'error' => __( 'The JSON is valid but contains no schema nodes (no @type/@graph found).', 'soradigital-seo-optimizer' ) );
	}
	return array( 'valid' => true, 'nodes' => $nodes, 'error' => '' );
}

/* @graph assembly. */

function sseo_assemble_graph( $site, $page, $content_nodes, $custom_nodes = array() ) {
	$home    = rtrim( $site['home_url'], '/' ) . '/';
	$org_id  = $home . '#organization';
	$web_id  = $home . '#website';
	$graph   = array();

	$org = array(
		'@type' => 'Organization',
		'@id'   => $org_id,
		'name'  => '' !== $site['org_name'] ? $site['org_name'] : $site['sitename'],
		'url'   => $home,
	);
	if ( '' !== $site['org_logo'] ) {
		$org['logo'] = array( '@type' => 'ImageObject', 'url' => $site['org_logo'] );
	}
	if ( ! empty( $site['sameas'] ) ) {
		$org['sameAs'] = array_values( $site['sameas'] );
	}
	$graph[] = $org;

	if ( ! empty( $site['local_business'] ) && is_array( $site['local_business'] ) && ! empty( $site['local_business']['@type'] ) ) {
		$local = $site['local_business'];
		if ( ! isset( $local['@id'] ) ) {
			$local['@id'] = $home . '#localbusiness';
		}
		$graph[] = $local;
	}

	$graph[] = array(
		'@type'     => 'WebSite',
		'@id'       => $web_id,
		'url'       => $home,
		'name'      => $site['sitename'],
		'publisher' => array( '@id' => $org_id ),
	);

	if ( ! empty( $page ) ) {
		$webpage = array(
			'@type'   => isset( $page['type'] ) && '' !== (string) $page['type'] ? (string) $page['type'] : 'WebPage',
			'@id'     => $page['permalink'],
			'url'     => $page['permalink'],
			'name'    => $page['title'],
			'isPartOf' => array( '@id' => $web_id ),
		);
		if ( ! empty( $page['crumbs'] ) ) {
			$webpage['breadcrumb'] = array( '@id' => $page['permalink'] . '#breadcrumb' );
		}
		$graph[] = $webpage;

		if ( ! empty( $page['crumbs'] ) ) {
			$items = array();
			foreach ( array_values( $page['crumbs'] ) as $i => $crumb ) {
				$item = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => $crumb[0],
				);
				if ( ! empty( $crumb[1] ) ) {
					$item['item'] = $crumb[1];
				}
				$items[] = $item;
			}
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page['permalink'] . '#breadcrumb',
				'itemListElement' => $items,
			);
		}
	}

	foreach ( $content_nodes as $node ) {
		if ( is_array( $node ) && ! empty( $node['@type'] ) ) {
			if ( ! empty( $page ) && ! isset( $node['@id'] ) ) {
				$node = array_merge( array( '@id' => $page['permalink'] . '#' . strtolower( $node['@type'] ) ), $node );
			}
			$graph[] = $node;
		}
	}
	foreach ( $custom_nodes as $node ) {
		if ( is_array( $node ) ) {
			$graph[] = $node;
		}
	}

	return array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);
}

function sseo_archive_graph_allowed_context( $context ) {
	return in_array( (string) $context, array( 'archive_term', 'archive_pt', 'author' ), true );
}

/** Returns false when archive schema output is disabled for the current taxonomy. */
function sseo_archive_schema_allowed( $ctx, $settings ) {
	$ctx      = is_array( $ctx ) ? $ctx : array();
	$settings = is_array( $settings ) ? $settings : array();
	if ( 'archive_term' !== ( isset( $ctx['context'] ) ? (string) $ctx['context'] : '' ) ) {
		return true;
	}
	$tax_slug = isset( $ctx['taxonomy_slug'] ) ? (string) $ctx['taxonomy_slug'] : '';
	$off_list = isset( $settings['tax_schema_off'] ) && is_array( $settings['tax_schema_off'] ) ? $settings['tax_schema_off'] : array();
	return '' === $tax_slug || ! in_array( $tax_slug, $off_list, true );
}

function sseo_assemble_archive_graph( $site, $archive ) {
	$name = isset( $archive['name'] ) ? trim( (string) $archive['name'] ) : '';
	$home = rtrim( isset( $site['home_url'] ) ? (string) $site['home_url'] : '', '/' ) . '/';
	$url  = isset( $archive['url'] ) ? trim( (string) $archive['url'] ) : '';
	if ( '' === $url && ! empty( $archive['slug'] ) && '/' !== $home ) {
		$url = $home . trim( (string) $archive['slug'], '/' ) . '/';
	}
	if ( '' === $name || '' === $url ) {
		return null;
	}
	$page = array(
		'permalink' => $url,
		'title'     => $name,
		'type'      => 'CollectionPage',
		'crumbs'    => array(
			array( isset( $site['sitename'] ) ? (string) $site['sitename'] : '', $home ),
			array( $name, '' ),
		),
	);
	return sseo_assemble_graph( $site, $page, array(), array() );
}

/* WordPress context and output. */

function sseo_breadcrumb_crumbs( $post ) {
	$crumbs = array( array( get_bloginfo( 'name' ), home_url( '/' ) ) );
	if ( 'page' === $post->post_type ) {
		$ancestors = array_reverse( get_post_ancestors( $post ) );
		foreach ( $ancestors as $aid ) {
			$crumbs[] = array( get_the_title( $aid ), get_permalink( $aid ) );
		}
	} else {
		$cats = get_the_category( $post->ID );
		if ( $cats ) {
			$cat = $cats[0];
			$parents = array_reverse( get_ancestors( $cat->term_id, 'category' ) );
			foreach ( $parents as $pid ) {
				$p = get_term( $pid, 'category' );
				if ( $p && ! is_wp_error( $p ) ) {
					$crumbs[] = array( $p->name, get_term_link( $p ) );
				}
			}
			$crumbs[] = array( $cat->name, get_term_link( $cat ) );
		}
	}
	$crumbs[] = array( get_the_title( $post ), '' );
	return $crumbs;
}

/** Encodes a schema graph as JSON that cannot break out of its script tag. */
function sseo_jsonld_encode( $graph ) {
	return wp_json_encode( $graph, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}

add_action( 'wp_head', 'sseo_output_schema', 20 );
function sseo_output_schema() {
	if ( ! sseo_head_enabled() ) {
		return;
	}
	$ctx = sseo_current_singular_context();
	if ( null === $ctx ) {
		sseo_output_archive_schema();
		return;
	}
	$settings = $ctx['settings'];
	$meta     = sseo_build_meta( $ctx );
	$home     = home_url( '/' );
	$org_id   = rtrim( $home, '/' ) . '/#organization';

	$schema_ctx = array(
		'permalink'      => $meta['canonical'],
		'post_title'     => $ctx['post_title'],
		'excerpt'        => '' !== $ctx['excerpt'] ? $ctx['excerpt'] : $meta['description'],
		'featured_image' => $ctx['featured_image'],
		'date_published' => $ctx['date_published'],
		'date_modified'  => $ctx['date_modified'],
		'author_name'    => $ctx['author'],
		'org_id'         => $org_id,
	);

	$saved = get_post_meta( $ctx['post_id'], '_sseo_schema', true );
	$saved = is_array( $saved ) ? $saved : array();
	$type  = sseo_schema_resolve_primary_type( $saved, $ctx['post_type'], isset( $settings['schema_templates'] ) && is_array( $settings['schema_templates'] ) ? $settings['schema_templates'] : array() );
	$all_fields = isset( $saved['fields'] ) && is_array( $saved['fields'] ) ? $saved['fields'] : array();

	$raw_content = isset( $ctx['content_html'] ) ? (string) $ctx['content_html'] : '';

	$content_nodes = array();
	$primary_fields = isset( $all_fields[ $type ] ) ? $all_fields[ $type ] : array();
	if ( 'FAQPage' === $type ) {
		$faq_fields = sseo_faq_schema_fields( array( 'content' => $raw_content ) );
		if ( is_array( $faq_fields ) && isset( $faq_fields['faq_pairs'] ) ) {
			$primary_fields['faq_pairs'] = $faq_fields['faq_pairs'];
		}
	}
	if ( 'HowTo' === $type ) {
		$howto_fields = sseo_howto_schema_fields( array( 'content' => $raw_content, 'post_title' => $ctx['post_title'] ) );
		if ( is_array( $howto_fields ) && isset( $howto_fields['howto_data'] ) ) {
			$primary_fields['howto_data'] = $howto_fields['howto_data'];
		} else {
			$detected_fields = sseo_howto_detected_schema_fields( array( 'content' => $raw_content, 'post_title' => $ctx['post_title'] ) );
			if ( is_array( $detected_fields ) && isset( $detected_fields['howto_data'] ) ) {
				$primary_fields['howto_data'] = $detected_fields['howto_data'];
			}
		}
	}
	if ( 'Recipe' === $type ) {
		$recipe_fields = sseo_recipe_schema_fields( array( 'content' => $raw_content, 'post_title' => $ctx['post_title'], 'featured_image' => $ctx['featured_image'] ) );
		if ( is_array( $recipe_fields ) && isset( $recipe_fields['recipe_data'] ) ) {
			$primary_fields['recipe_data'] = $recipe_fields['recipe_data'];
		}
	}
	$node = sseo_schema_build_node( $type, $primary_fields, $schema_ctx );
	if ( $node ) {
		$content_nodes[] = $node;
	}
	if ( 'FAQPage' !== $type ) {
		$faq_fields = sseo_faq_schema_fields( array( 'content' => $raw_content ) );
		if ( is_array( $faq_fields ) ) {
			$faq_node = sseo_schema_build_node( 'FAQPage', $faq_fields, $schema_ctx );
			if ( $faq_node ) {
				$content_nodes[] = $faq_node;
			}
		}
	}
	if ( 'HowTo' !== $type ) {
		$howto_fields = sseo_howto_schema_fields( array( 'content' => $raw_content, 'post_title' => $ctx['post_title'] ) );
		if ( ! is_array( $howto_fields ) && ! sseo_schema_howto_detect_blocked( $type ) ) {
			$howto_fields = sseo_howto_detected_schema_fields( array( 'content' => $raw_content, 'post_title' => $ctx['post_title'] ) );
		}
		if ( is_array( $howto_fields ) ) {
			$howto_node = sseo_schema_build_node( 'HowTo', $howto_fields, $schema_ctx );
			if ( $howto_node ) {
				$content_nodes[] = $howto_node;
			}
		}
	}
	if ( 'Recipe' !== $type ) {
		$recipe_fields = sseo_recipe_schema_fields( array( 'content' => $raw_content, 'post_title' => $ctx['post_title'], 'featured_image' => $ctx['featured_image'] ) );
		if ( is_array( $recipe_fields ) ) {
			$recipe_node = sseo_schema_build_node( 'Recipe', $recipe_fields, $schema_ctx );
			if ( $recipe_node ) {
				$content_nodes[] = $recipe_node;
			}
		}
	}

	$extra_saved = get_post_meta( $ctx['post_id'], '_sseo_schema_extra', true );
	foreach ( sseo_schema_build_extra_nodes( is_array( $extra_saved ) ? $extra_saved : array(), $schema_ctx ) as $extra_node ) {
		$content_nodes[] = $extra_node;
	}

	$custom_raw = (string) get_post_meta( $ctx['post_id'], '_sseo_schema_custom', true );
	$custom = sseo_validate_custom_jsonld( $custom_raw );

	$site = array(
		'home_url' => $home,
		'sitename' => $ctx['sitename'],
		'org_name' => $settings['org_name'],
		'org_logo' => $settings['org_logo'],
		'sameas'   => sseo_lines( $settings['org_sameas'] ),
		'local_business' => function_exists( 'sseo_local_business_schema' ) ? sseo_local_business_schema( $settings ) : null,
	);
	$post = get_queried_object();
	$page = array(
		'permalink' => $meta['canonical'],
		'title'     => $meta['title'],
		'crumbs'    => $post ? sseo_breadcrumb_crumbs( $post ) : array(),
	);
	$graph = sseo_assemble_graph( $site, $page, $content_nodes, $custom['nodes'] );
	$json  = sseo_jsonld_encode( $graph );
	if ( $json ) {
		echo '<script type="application/ld+json" class="sseo-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

function sseo_output_archive_schema() {
	$archive = sseo_current_archive_data();
	if ( null === $archive ) {
		return;
	}
	$ctx = $archive['ctx'];
	if ( ! sseo_archive_graph_allowed_context( isset( $ctx['context'] ) ? $ctx['context'] : '' ) ) {
		return;
	}
	$ctx_settings = isset( $ctx['settings'] ) && is_array( $ctx['settings'] ) ? $ctx['settings'] : sseo_settings();
	if ( ! sseo_archive_schema_allowed( $ctx, $ctx_settings ) ) {
		return;
	}
	$name = '';
	if ( 'archive_term' === $ctx['context'] ) {
		$name = isset( $ctx['term'] ) ? (string) $ctx['term'] : '';
	} elseif ( 'author' === $ctx['context'] ) {
		$name = isset( $ctx['author'] ) ? (string) $ctx['author'] : '';
	} elseif ( 'archive_pt' === $ctx['context'] ) {
		$name = isset( $ctx['posttype'] ) ? (string) $ctx['posttype'] : '';
	}
	$url = '';
	if ( ! empty( $archive['data']['canonical'] ) ) {
		$url = (string) $archive['data']['canonical'];
	} elseif ( ! empty( $ctx['url'] ) ) {
		$url = (string) $ctx['url'];
	}
	$settings = isset( $ctx['settings'] ) && is_array( $ctx['settings'] ) ? $ctx['settings'] : sseo_settings();
	$site = array(
		'home_url' => home_url( '/' ),
		'sitename' => isset( $ctx['sitename'] ) ? (string) $ctx['sitename'] : get_bloginfo( 'name' ),
		'org_name' => isset( $settings['org_name'] ) ? (string) $settings['org_name'] : '',
		'org_logo' => isset( $settings['org_logo'] ) ? (string) $settings['org_logo'] : '',
		'sameas'   => isset( $settings['org_sameas'] ) ? sseo_lines( $settings['org_sameas'] ) : array(),
		'local_business' => function_exists( 'sseo_local_business_schema' ) ? sseo_local_business_schema( $settings ) : null,
	);
	$graph = sseo_assemble_archive_graph(
		$site,
		array(
			'name' => $name,
			'url'  => $url,
			'slug' => isset( $ctx['slug'] ) ? (string) $ctx['slug'] : '',
		)
	);
	if ( null === $graph ) {
		return;
	}
	$json = sseo_jsonld_encode( $graph );
	if ( $json ) {
		echo '<script type="application/ld+json" class="sseo-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/* Schema meta box. */

/** Builds the Google Rich Results Test URL for a public post URL. */
function sseo_schema_rich_results_url( $permalink ) {
	$permalink = trim( (string) $permalink );
	if ( '' === $permalink ) {
		return '';
	}
	return 'https://search.google.com/test/rich-results?url=' . rawurlencode( $permalink );
}

/** Renders the Rich Results Test link for a post, disabled until the post is published. */
function sseo_schema_validate_link_html( $post ) {
	$label = __( 'Validate with Google Rich Results Test', 'soradigital-seo-optimizer' );
	if ( $post && 'publish' === $post->post_status ) {
		$url = sseo_schema_rich_results_url( get_permalink( $post ) );
		if ( '' !== $url ) {
			return '<a class="button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a>';
		}
	}
	return '<button type="button" class="button" disabled title="' . esc_attr__( 'Publish the post first — Google can only test live URLs.', 'soradigital-seo-optimizer' ) . '">' . esc_html( $label ) . '</button>';
}

add_action( 'add_meta_boxes', 'sseo_add_schema_meta_box' );
function sseo_add_schema_meta_box() {
	foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
		add_meta_box(
			'sseo_schema_box',
			'SoraDigital SEO Optimizer — Schema',
			'sseo_render_schema_box',
			$pt,
			'normal',
			'default'
		);
	}
}

function sseo_schema_render_field_rows( $def, $values, $name_prefix ) {
	$html   = '';
	$values = is_array( $values ) ? $values : array();
	foreach ( ( isset( $def['fields'] ) && is_array( $def['fields'] ) ? $def['fields'] : array() ) as $key => $fdef ) {
		$val  = isset( $values[ $key ] ) ? $values[ $key ] : ( isset( $fdef['default'] ) ? $fdef['default'] : '' );
		$name = $name_prefix . '[' . $key . ']';
		$html .= '<tr><th><label>' . esc_html( $fdef['label'] ) . '</label></th><td>';
		if ( 'select' === $fdef['type'] ) {
			$html .= '<select name="' . esc_attr( $name ) . '">';
			foreach ( $fdef['options'] as $ov => $ol ) {
				$html .= '<option value="' . esc_attr( $ov ) . '"' . selected( $val, $ov, false ) . '>' . esc_html( $ol ) . '</option>';
			}
			$html .= '</select>';
		} elseif ( in_array( $fdef['type'], array( 'textarea', 'lines', 'steps' ), true ) ) {
			$html .= '<textarea name="' . esc_attr( $name ) . '" rows="4" class="large-text">' . esc_textarea( $val ) . '</textarea>';
		} else {
			$html .= '<input type="text" name="' . esc_attr( $name ) . '" class="large-text" value="' . esc_attr( $val ) . '">';
		}
		$html .= '</td></tr>';
	}
	return $html;
}

function sseo_render_schema_box( $post ) {
	wp_nonce_field( 'sseo_schema_box', 'sseo_schema_nonce' );
	$saved = get_post_meta( $post->ID, '_sseo_schema', true );
	$saved = is_array( $saved ) ? $saved : array();
	$type  = isset( $saved['type'] ) ? $saved['type'] : 'Article';
	$all_fields = isset( $saved['fields'] ) && is_array( $saved['fields'] ) ? $saved['fields'] : array();
	$custom   = (string) get_post_meta( $post->ID, '_sseo_schema_custom', true );
	$warn     = (string) get_post_meta( $post->ID, '_sseo_schema_warn', true );
	$types    = sseo_schema_types();

	if ( '' !== $warn ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html( $warn ) . '</p></div>';
	}
	echo '<p><label for="sseo_schema_type"><strong>' . esc_html__( 'Primary schema type:', 'soradigital-seo-optimizer' ) . '</strong></label> ';
	echo '<select id="sseo_schema_type" name="sseo_schema[type]">';
	foreach ( $types as $slug => $def ) {
		$suffix = isset( $def['status'] ) ? sseo_schema_status_suffix( $def['status'] ) : '';
		echo '<option value="' . esc_attr( $slug ) . '"' . selected( $type, $slug, false ) . '>' . esc_html( $def['label'] . $suffix ) . '</option>';
	}
	echo '</select></p>';
	$current_note = isset( $types[ $type ]['status_note'] ) ? $types[ $type ]['status_note'] : '';
	echo '<p class="description" id="sseo_schema_status_note" style="margin-top:-6px;">' . esc_html( $current_note ) . '</p>';
	echo '<p>' . sseo_schema_validate_link_html( $post ) . ' <span class="description">' . esc_html__( 'Opens Google\'s Rich Results Test for this post\'s live URL in a new tab.', 'soradigital-seo-optimizer' ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput

	foreach ( $types as $slug => $def ) {
		if ( empty( $def['fields'] ) ) {
			continue;
		}
		$values = isset( $all_fields[ $slug ] ) ? $all_fields[ $slug ] : array();
		echo '<div class="sseo-schema-group" data-schema-type="' . esc_attr( $slug ) . '" style="' . ( $slug === $type ? '' : 'display:none;' ) . '">';
		echo '<table class="form-table"><tbody>';
		echo sseo_schema_render_field_rows( $def, $values, 'sseo_schema[fields][' . $slug . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</tbody></table></div>';
	}

	echo '<hr><p><strong>FAQ (schema FAQPage)</strong></p>';
	echo '<p class="description">' . wp_kses_post( __( 'The FAQ is no longer filled in in this box (the FAQ meta box fields were removed in v1.6.1). Write the FAQ <strong>only once in the article body</strong> via the <code>[sora_faq]...[/sora_faq]</code> shortcode (line format <code>Q: question</code> then <code>A: answer</code>, separate each pair with a blank line) or the <strong>FAQ</strong> block — the FAQ section display and the FAQPage schema use exactly the same body source.', 'soradigital-seo-optimizer' ) ) . '</p>';

	echo '<hr><p><strong>HowTo (schema HowTo)</strong></p>';
	echo '<p class="description">' . wp_kses_post( __( 'The HowTo is no longer filled in in this box (the HowTo meta box fields were removed in v1.7.0). Write the guide <strong>only once in the article body</strong> via the <code>[sora_howto]...[/sora_howto]</code> shortcode (each step starts with an <code>S: Step title</code> line, the step content on the following lines; optional <code>judul</code>/<code>deskripsi</code> attributes on the opening tag) or the <strong>HowTo</strong> block — the guide section display and the HowTo schema use exactly the same body source.', 'soradigital-seo-optimizer' ) ) . '</p>';

	echo '<hr><p><strong>Recipe (schema Recipe)</strong></p>';
	echo '<p class="description">' . wp_kses_post( __( 'The Recipe is no longer filled in in this box (the Recipe meta box fields were removed in v1.7.0). Write the recipe <strong>only once in the article body</strong> via the <code>[sora_recipe]...[/sora_recipe]</code> shortcode (a <code>Bahan:</code> line then one ingredient per line, then a <code>Langkah:</code> line with <code>S:</code>-format steps like HowTo; <code>judul</code>/<code>deskripsi</code>/<code>prep</code>/<code>cook</code>/<code>hasil</code>/<code>gambar</code> attributes on the opening tag) or the <strong>Recipe</strong> block — the recipe section display and the Recipe schema use exactly the same body source.', 'soradigital-seo-optimizer' ) ) . '</p>';

	$extra_saved   = get_post_meta( $post->ID, '_sseo_schema_extra', true );
	$extra_items   = sseo_schema_sanitize_extra( is_array( $extra_saved ) ? $extra_saved : array() );
	$builder_types = sseo_schema_builder_types();
	echo '<hr><p><strong>' . esc_html__( 'Additional Schema (Builder)', 'soradigital-seo-optimizer' ) . '</strong></p>';
	echo '<p class="description">' . wp_kses_post( sprintf( __( 'Add up to %s more schema nodes beyond the primary type — for example a second Product, a Person, or an Event — through a guided form, without writing JSON. The nodes are assembled into the same @graph after the primary node &amp; the body-sourced schema. The Delete and Add Schema buttons in this section also save the post.', 'soradigital-seo-optimizer' ), esc_html( (string) SSEO_SCHEMA_EXTRA_MAX ) ) ) . '</p>';
	if ( $extra_items ) {
		echo '<div class="sseo-table-wrap"><table class="widefat striped" style="margin:8px 0 12px;"><tbody>';
		foreach ( $extra_items as $extra_i => $extra_item ) {
			$extra_label = isset( $builder_types[ $extra_item['type'] ]['label'] ) ? $builder_types[ $extra_item['type'] ]['label'] : $extra_item['type'];
			echo '<tr><td><strong>' . esc_html( $extra_label ) . '</strong> — ' . esc_html( sseo_schema_extra_summary( $extra_item ) ) . '</td>';
			echo '<td style="width:80px;text-align:right;"><button type="submit" class="button button-small" name="sseo_schema_extra_delete[]" value="' . esc_attr( (string) $extra_i ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this additional schema?', 'soradigital-seo-optimizer' ) ) . '\');">' . esc_html__( 'Delete', 'soradigital-seo-optimizer' ) . '</button></td></tr>';
		}
		echo '</tbody></table></div>';
	} else {
		echo '<p class="description">' . esc_html__( 'No additional schema yet.', 'soradigital-seo-optimizer' ) . '</p>';
	}
	if ( count( $extra_items ) < SSEO_SCHEMA_EXTRA_MAX ) {
		$extra_type_keys = array_keys( $builder_types );
		$extra_default   = $extra_type_keys[0];
		echo '<p><label for="sseo_schema_extra_type"><strong>' . esc_html__( 'Add schema:', 'soradigital-seo-optimizer' ) . '</strong></label> ';
		echo '<select id="sseo_schema_extra_type" name="sseo_schema_extra_new_type">';
		foreach ( $builder_types as $slug => $def ) {
			$suffix = isset( $def['status'] ) ? sseo_schema_status_suffix( $def['status'] ) : '';
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $extra_default, $slug, false ) . '>' . esc_html( $def['label'] . $suffix ) . '</option>';
		}
		echo '</select></p>';
		$extra_note = isset( $builder_types[ $extra_default ]['status_note'] ) ? $builder_types[ $extra_default ]['status_note'] : '';
		echo '<p class="description" id="sseo_schema_extra_status_note" style="margin-top:-6px;">' . esc_html( $extra_note ) . '</p>';
		foreach ( $builder_types as $slug => $def ) {
			echo '<div class="sseo-schema-extra-group" data-schema-extra-type="' . esc_attr( $slug ) . '" style="' . ( $slug === $extra_default ? '' : 'display:none;' ) . '">';
			echo '<table class="form-table"><tbody>';
			echo sseo_schema_render_field_rows( $def, array(), 'sseo_schema_extra_new[' . $slug . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</tbody></table></div>';
		}
		echo '<p><button type="submit" class="button" name="sseo_schema_extra_add" value="1">' . esc_html__( 'Add Schema', 'soradigital-seo-optimizer' ) . '</button> <span class="description">' . esc_html__( 'The item is added when the post is saved (this button also saves the post). FAQ, HowTo & Recipe are not offered here because all three are written once in the article body.', 'soradigital-seo-optimizer' ) . '</span></p>';
	} else {
		echo '<p class="description">' . esc_html( sprintf( __( 'The limit of %s additional schemas has been reached — delete one of the items above to add more.', 'soradigital-seo-optimizer' ), (string) SSEO_SCHEMA_EXTRA_MAX ) ) . '</p>';
	}

	echo '<hr><p><strong>' . esc_html__( 'Raw Custom JSON-LD', 'soradigital-seo-optimizer' ) . '</strong> ' . esc_html__( '(advanced)', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<p class="description">' . esc_html__( 'Additional JSON-LD will be merged into the same @graph. Invalid JSON is not saved; a warning shown here explains why.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<textarea name="sseo_schema_custom" rows="6" class="large-text" style="font-family:monospace;" placeholder=\'{"@type":"Dataset","name":"..."}\'>' . esc_textarea( $custom ) . '</textarea>';
}

/** Enqueues the schema meta box type-switcher script on post edit screens. */
add_action( 'admin_enqueue_scripts', 'sseo_schema_box_admin_js' );
function sseo_schema_box_admin_js( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	$status_notes = array();
	foreach ( sseo_schema_types() as $slug => $def ) {
		$status_notes[ $slug ] = isset( $def['status_note'] ) ? $def['status_note'] : '';
	}
	wp_register_script( 'sseo-schema-box', false, array(), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-schema-box' );
	wp_add_inline_script( 'sseo-schema-box', 'var sseoSchemaStatusNotes = ' . wp_json_encode( $status_notes ) . ';', 'before' );
	$js = <<<'JS'
(function () {
	var notes = window.sseoSchemaStatusNotes || {};
	var sel = document.getElementById('sseo_schema_type');
	if (sel) {
		var noteEl = document.getElementById('sseo_schema_status_note');
		sel.addEventListener('change', function () {
			document.querySelectorAll('.sseo-schema-group').forEach(function (g) {
				g.style.display = (g.getAttribute('data-schema-type') === sel.value) ? '' : 'none';
			});
			if (noteEl && Object.prototype.hasOwnProperty.call(notes, sel.value)) {
				noteEl.textContent = notes[sel.value];
			}
		});
	}
	var xsel = document.getElementById('sseo_schema_extra_type');
	if (xsel) {
		var xnote = document.getElementById('sseo_schema_extra_status_note');
		xsel.addEventListener('change', function () {
			document.querySelectorAll('.sseo-schema-extra-group').forEach(function (g) {
				g.style.display = (g.getAttribute('data-schema-extra-type') === xsel.value) ? '' : 'none';
			});
			if (xnote && Object.prototype.hasOwnProperty.call(notes, xsel.value)) {
				xnote.textContent = notes[xsel.value];
			}
		});
	}
})();
JS;
	wp_add_inline_script( 'sseo-schema-box', $js );
}

add_action( 'save_post', 'sseo_save_schema_box', 11, 2 );
function sseo_save_schema_box( $post_id, $post ) {
	if ( ! isset( $_POST['sseo_schema_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sseo_schema_nonce'] ) ), 'sseo_schema_box' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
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
	$types = sseo_schema_types();
	$raw   = isset( $_POST['sseo_schema'] ) && is_array( $_POST['sseo_schema'] ) ? wp_unslash( $_POST['sseo_schema'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$type  = isset( $raw['type'] ) ? sanitize_key( $raw['type'] ) : 'Article';
	$matched = sseo_schema_match_type( $type );
	$type    = '' !== $matched ? $matched : 'Article';

	$fields_out = array();
	if ( isset( $raw['fields'] ) && is_array( $raw['fields'] ) ) {
		foreach ( $types as $slug => $def ) {
			if ( ! isset( $raw['fields'][ $slug ] ) || ! is_array( $raw['fields'][ $slug ] ) ) {
				continue;
			}
			$clean = sseo_schema_sanitize_values( $def, $raw['fields'][ $slug ] );
			if ( $clean ) {
				$fields_out[ $slug ] = $clean;
			}
		}
	}

	$data = array(
		'type'   => $type,
		'fields' => $fields_out,
	);
	$existing_schema = get_post_meta( $post_id, '_sseo_schema', true );
	if ( is_array( $existing_schema ) ) {
		foreach ( array( 'faq_text', 'add_faq' ) as $legacy_key ) {
			if ( array_key_exists( $legacy_key, $existing_schema ) ) {
				$data[ $legacy_key ] = $existing_schema[ $legacy_key ];
			}
		}
		if ( isset( $existing_schema['fields'] ) && is_array( $existing_schema['fields'] ) ) {
			foreach ( array( 'HowTo', 'Recipe' ) as $legacy_type ) {
				if ( isset( $existing_schema['fields'][ $legacy_type ] ) && is_array( $existing_schema['fields'][ $legacy_type ] ) ) {
					$data['fields'][ $legacy_type ] = $existing_schema['fields'][ $legacy_type ];
				}
			}
		}
	}
	update_post_meta( $post_id, '_sseo_schema', $data );

	$extra_items = sseo_schema_sanitize_extra( get_post_meta( $post_id, '_sseo_schema_extra', true ) );
	$extra_delete = isset( $_POST['sseo_schema_extra_delete'] ) && is_array( $_POST['sseo_schema_extra_delete'] ) ? array_map( 'intval', wp_unslash( $_POST['sseo_schema_extra_delete'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( $extra_delete ) {
		$extra_items = array_values(
			array_filter(
				$extra_items,
				function ( $item, $idx ) use ( $extra_delete ) {
					return ! in_array( $idx, $extra_delete, true );
				},
				ARRAY_FILTER_USE_BOTH
			)
		);
	}
	if ( isset( $_POST['sseo_schema_extra_add'] ) && count( $extra_items ) < SSEO_SCHEMA_EXTRA_MAX ) { // phpcs:ignore WordPress.Security.NonceVerification
		$new_type    = isset( $_POST['sseo_schema_extra_new_type'] ) ? sanitize_text_field( wp_unslash( $_POST['sseo_schema_extra_new_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$new_raw     = isset( $_POST['sseo_schema_extra_new'] ) && is_array( $_POST['sseo_schema_extra_new'] ) ? wp_unslash( $_POST['sseo_schema_extra_new'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$matched_new = sseo_schema_match_type( $new_type );
		$new_values  = ( '' !== $matched_new && isset( $new_raw[ $matched_new ] ) && is_array( $new_raw[ $matched_new ] ) ) ? $new_raw[ $matched_new ] : array();
		$candidate   = sseo_schema_sanitize_extra( array( array( 'type' => $matched_new, 'values' => $new_values ) ) );
		if ( $candidate ) {
			$extra_items[] = $candidate[0];
		}
	}
	if ( $extra_items ) {
		update_post_meta( $post_id, '_sseo_schema_extra', $extra_items );
	} else {
		delete_post_meta( $post_id, '_sseo_schema_extra' );
	}

	$custom = isset( $_POST['sseo_schema_custom'] ) ? wp_unslash( $_POST['sseo_schema_custom'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$custom = is_string( $custom ) ? trim( $custom ) : '';
	if ( '' === $custom ) {
		delete_post_meta( $post_id, '_sseo_schema_custom' );
		delete_post_meta( $post_id, '_sseo_schema_warn' );
	} else {
		$check = sseo_validate_custom_jsonld( $custom );
		if ( $check['valid'] ) {
			update_post_meta( $post_id, '_sseo_schema_custom', $custom );
			delete_post_meta( $post_id, '_sseo_schema_warn' );
		} else {
			delete_post_meta( $post_id, '_sseo_schema_custom' );
			update_post_meta( $post_id, '_sseo_schema_warn', sprintf( __( 'The custom JSON-LD was invalid and was not saved: %s', 'soradigital-seo-optimizer' ), $check['error'] ) );
		}
	}
}
