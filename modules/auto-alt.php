<?php
/** Auto Alt Text module: generates image alt text from attachment titles and file names. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_AUTO_ALT_BATCH_MAX', 200 );

/* Pure helpers. */

// Cleans a title or file name into candidate alt text, or '' when it carries no meaning.
function sseo_auto_alt_clean( $text, $is_filename ) {
	$t = trim( (string) $text );
	if ( '' === $t ) {
		return '';
	}
	$t = (string) preg_replace( '/\.[a-zA-Z][a-zA-Z0-9]{1,4}$/', '', $t );
	if ( $is_filename ) {
		$t = (string) preg_replace( '/-scaled$/i', '', $t );
		$t = (string) preg_replace( '/-\d+x\d+$/', '', $t );
		$t = (string) preg_replace( '/-scaled$/i', '', $t );
		$t = str_replace( array( '-', '_' ), ' ', $t );
	} else {
		$t = str_replace( '_', ' ', $t );
		if ( false === strpos( $t, ' ' ) ) {
			$t = str_replace( '-', ' ', $t );
		}
	}
	$t = trim( (string) preg_replace( '/\s+/u', ' ', $t ) );
	if ( '' === $t ) {
		return '';
	}
	if ( preg_match( '/^\d+$/', $t ) ) {
		return '';
	}
	if ( preg_match( '/^[a-f0-9]{8,}$/i', $t ) ) {
		return '';
	}
	if ( preg_match( '/^(img|dsc|pxl|screenshot|screen shot|whatsapp image)[\s_-]*\d/i', $t ) ) {
		return '';
	}
	if ( in_array( strtolower( $t ), array( 'img', 'dsc', 'pxl', 'screenshot', 'screen shot', 'whatsapp image' ), true ) ) {
		return '';
	}
	return $t;
}

// Sentence-cases the candidate and caps it at 125 characters on a word boundary.
function sseo_auto_alt_finish( $text ) {
	$t = (string) $text;
	if ( function_exists( 'mb_substr' ) ) {
		$t = mb_strtoupper( mb_substr( $t, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $t, 1, null, 'UTF-8' );
		if ( mb_strlen( $t, 'UTF-8' ) > 125 ) {
			$next = mb_substr( $t, 125, 1, 'UTF-8' );
			$t    = rtrim( mb_substr( $t, 0, 125, 'UTF-8' ) );
			if ( ' ' !== $next ) {
				$cut = mb_strrpos( $t, ' ', 0, 'UTF-8' );
				if ( false !== $cut && $cut > 0 ) {
					$t = mb_substr( $t, 0, $cut, 'UTF-8' );
				}
			}
		}
		return $t;
	}
	$t = ucfirst( $t );
	if ( strlen( $t ) > 125 ) {
		$next = substr( $t, 125, 1 );
		$t    = rtrim( substr( $t, 0, 125 ) );
		if ( ' ' !== $next ) {
			$cut = strrpos( $t, ' ' );
			if ( false !== $cut && $cut > 0 ) {
				$t = substr( $t, 0, $cut );
			}
		}
	}
	return $t;
}

// Builds alt text from an attachment title or file name, or '' when nothing meaningful.
function sseo_auto_alt_generate( $title, $filename ) {
	$candidate = sseo_auto_alt_clean( $title, false );
	if ( '' === $candidate ) {
		$candidate = sseo_auto_alt_clean( $filename, true );
	}
	if ( '' === $candidate ) {
		return '';
	}
	return sseo_auto_alt_finish( $candidate );
}

/* WordPress layer. */

// IDs of image attachments whose alt text meta is missing or empty, ascending.
function sseo_auto_alt_missing_ids() {
	global $wpdb;
	$like = $wpdb->esc_like( 'image/' ) . '%';
	$sql  = "SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_wp_attachment_image_alt' WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE %s AND p.post_status IN ('inherit','publish') AND ( pm.meta_id IS NULL OR pm.meta_value = '' ) ORDER BY p.ID ASC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$ids  = $wpdb->get_col( $wpdb->prepare( $sql, $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	return array_map( 'intval', is_array( $ids ) ? $ids : array() );
}

// Total count of images without alt text plus up to 10 preview rows.
function sseo_auto_alt_preview() {
	$ids     = sseo_auto_alt_missing_ids();
	$samples = array();
	foreach ( array_slice( $ids, 0, 10 ) as $id ) {
		$post      = get_post( $id );
		$file      = basename( (string) get_post_meta( $id, '_wp_attached_file', true ) );
		$samples[] = array(
			'id'       => (int) $id,
			'filename' => $file,
			'alt'      => sseo_auto_alt_generate( $post ? $post->post_title : '', $file ),
			'thumb'    => function_exists( 'wp_get_attachment_image_url' ) ? (string) ( wp_get_attachment_image_url( $id, 'thumbnail' ) ?: '' ) : '',
		);
	}
	return array(
		'total'   => count( $ids ),
		'samples' => $samples,
	);
}

// Fills missing alt text in one batch; the quota counts only images actually filled.
function sseo_auto_alt_run( $batch_max = 0 ) {
	$batch_max = $batch_max > 0 ? (int) $batch_max : SSEO_AUTO_ALT_BATCH_MAX;
	$result    = array(
		'filled'    => 0,
		'skipped'   => 0,
		'scanned'   => 0,
		'remaining' => 0,
	);
	foreach ( sseo_auto_alt_missing_ids() as $id ) {
		if ( $result['filled'] >= $batch_max ) {
			break;
		}
		$result['scanned']++;
		$post = get_post( $id );
		$file = basename( (string) get_post_meta( $id, '_wp_attached_file', true ) );
		$alt  = sseo_auto_alt_generate( $post ? $post->post_title : '', $file );
		if ( '' === $alt ) {
			$result['skipped']++;
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		$result['filled']++;
	}
	$result['remaining'] = count( sseo_auto_alt_missing_ids() );
	return $result;
}

// Fills alt text for a newly uploaded image when the setting is on and alt is empty.
function sseo_auto_alt_on_upload( $post_id ) {
	$settings = sseo_settings();
	if ( empty( $settings['auto_alt_on_upload'] ) ) {
		return;
	}
	if ( ! function_exists( 'wp_attachment_is_image' ) || ! wp_attachment_is_image( $post_id ) ) {
		return;
	}
	if ( '' !== trim( (string) get_post_meta( $post_id, '_wp_attachment_image_alt', true ) ) ) {
		return;
	}
	$post = get_post( $post_id );
	$file = basename( (string) get_post_meta( $post_id, '_wp_attached_file', true ) );
	$alt  = sseo_auto_alt_generate( $post ? $post->post_title : '', $file );
	if ( '' !== $alt ) {
		update_post_meta( $post_id, '_wp_attachment_image_alt', $alt );
	}
}
add_action( 'add_attachment', 'sseo_auto_alt_on_upload' );
