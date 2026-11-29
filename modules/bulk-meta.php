<?php
/** Bulk Meta Editor: edit SEO titles, meta descriptions and focus keywords for many posts in one screen. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_BULK_META_PER_PAGE', 10 );

/* Pure helpers. */

function sseo_bulk_meta_changed_rows( $submitted, $current ) {
	$changed = array();
	if ( ! is_array( $submitted ) ) {
		return $changed;
	}
	foreach ( $submitted as $id => $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$row_changed = array();
		foreach ( array( 'title', 'desc', 'keyword' ) as $field ) {
			$new = isset( $row[ $field ] ) ? (string) $row[ $field ] : '';
			$old = ( is_array( $current ) && isset( $current[ $id ] ) && is_array( $current[ $id ] ) && isset( $current[ $id ][ $field ] ) ) ? (string) $current[ $id ][ $field ] : '';
			if ( $new !== $old ) {
				$row_changed[ $field ] = $new;
			}
		}
		if ( $row_changed ) {
			$changed[ (int) $id ] = $row_changed;
		}
	}
	return $changed;
}

/* Admin: menu and page. */

add_action( 'admin_menu', 'sseo_bulk_meta_menu', 20 );
function sseo_bulk_meta_menu() {
	add_submenu_page(
		'soradigital-seo-optimizer',
		__( 'Bulk Meta Editor — SoraDigital SEO Optimizer', 'soradigital-seo-optimizer' ),
		__( 'Bulk Meta Editor', 'soradigital-seo-optimizer' ),
		'edit_posts',
		'soradigital-seo-optimizer-bulk-meta',
		'sseo_render_bulk_meta_page'
	);
}

function sseo_bulk_meta_title_where( $where, $query ) {
	global $wpdb;
	$term = $query->get( 'sseo_title_search' );
	if ( is_string( $term ) && '' !== $term ) {
		$where .= $wpdb->prepare( ' AND ' . $wpdb->posts . '.post_title LIKE %s', '%' . $wpdb->esc_like( $term ) . '%' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	return $where;
}

function sseo_bulk_meta_handle_save() {
	if ( ! isset( $_POST['sseo_bulk_action'] ) || 'save' !== $_POST['sseo_bulk_action'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		return null;
	}
	check_admin_referer( 'sseo_bulk_meta' );
	$rows = isset( $_POST['sseo_bulk'] ) && is_array( $_POST['sseo_bulk'] ) ? wp_unslash( $_POST['sseo_bulk'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$submitted = array();
	$current   = array();
	foreach ( $rows as $id => $row ) {
		$id = (int) $id;
		if ( $id <= 0 || ! is_array( $row ) || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$submitted[ $id ] = array(
			'title'   => isset( $row['title'] ) && is_scalar( $row['title'] ) ? sanitize_text_field( (string) $row['title'] ) : '',
			'desc'    => isset( $row['desc'] ) && is_scalar( $row['desc'] ) ? sanitize_textarea_field( (string) $row['desc'] ) : '',
			'keyword' => isset( $row['keyword'] ) && is_scalar( $row['keyword'] ) ? sanitize_text_field( (string) $row['keyword'] ) : '',
		);
		$current[ $id ]   = array(
			'title'   => (string) get_post_meta( $id, '_sseo_title', true ),
			'desc'    => (string) get_post_meta( $id, '_sseo_desc', true ),
			'keyword' => (string) get_post_meta( $id, '_sseo_keyword', true ),
		);
	}
	$changed = sseo_bulk_meta_changed_rows( $submitted, $current );
	$meta_keys = array(
		'title'   => '_sseo_title',
		'desc'    => '_sseo_desc',
		'keyword' => '_sseo_keyword',
	);
	foreach ( $changed as $id => $fields ) {
		foreach ( $fields as $field => $value ) {
			update_post_meta( $id, $meta_keys[ $field ], $value );
		}
		if ( function_exists( 'sseo_score_recalculate' ) ) {
			sseo_score_recalculate( $id );
		}
	}
	return count( $changed );
}

function sseo_render_bulk_meta_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$updated = sseo_bulk_meta_handle_save();

	$types = get_post_types( array( 'public' => true ) );
	$type  = isset( $_GET['sseo_bulk_type'] ) ? sanitize_key( wp_unslash( $_GET['sseo_bulk_type'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'all' !== $type && ! in_array( $type, $types, true ) ) {
		$type = 'all';
	}
	$search = isset( $_GET['sseo_bulk_search'] ) ? sanitize_text_field( wp_unslash( $_GET['sseo_bulk_search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$paged  = isset( $_GET['sseo_paged'] ) ? max( 1, (int) $_GET['sseo_paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification

	$query_args = array(
		'post_type'      => 'all' === $type ? array_values( $types ) : array( $type ),
		'post_status'    => 'publish',
		'posts_per_page' => SSEO_BULK_META_PER_PAGE,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( '' !== $search ) {
		$query_args['sseo_title_search'] = $search;
		add_filter( 'posts_where', 'sseo_bulk_meta_title_where', 10, 2 );
	}
	$query = new WP_Query( $query_args );
	if ( '' !== $search ) {
		remove_filter( 'posts_where', 'sseo_bulk_meta_title_where', 10 );
	}

	echo '<div class="wrap"><h1>' . esc_html__( 'Bulk Meta Editor', 'soradigital-seo-optimizer' ) . '</h1>';
	if ( null !== $updated ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Bulk meta saved: %d updated.', 'soradigital-seo-optimizer' ), $updated ) ) . '</p></div>';
	}
	echo '<p style="color:#666;max-width:860px;">' . esc_html__( 'Edit the SEO title, meta description, and focus keyword of published content in bulk. Only rows you actually change are saved, and the SEO score of each changed item is recalculated right away.', 'soradigital-seo-optimizer' ) . '</p>';

	echo '<form method="get" style="margin:12px 0;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">';
	echo '<input type="hidden" name="page" value="soradigital-seo-optimizer-bulk-meta">';
	echo '<input type="search" name="sseo_bulk_search" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search titles…', 'soradigital-seo-optimizer' ) . '">';
	echo '<select name="sseo_bulk_type">';
	echo '<option value="all"' . selected( 'all', $type, false ) . '>' . esc_html__( 'All types', 'soradigital-seo-optimizer' ) . '</option>';
	foreach ( $types as $t ) {
		$obj = get_post_type_object( $t );
		echo '<option value="' . esc_attr( $t ) . '"' . selected( $t, $type, false ) . '>' . esc_html( $obj ? $obj->labels->singular_name : $t ) . '</option>';
	}
	echo '</select>';
	echo '<button class="button" type="submit">' . esc_html__( 'Filter', 'soradigital-seo-optimizer' ) . '</button></form>';

	if ( ! $query->have_posts() ) {
		echo '<p>' . esc_html__( 'No published content matches.', 'soradigital-seo-optimizer' ) . '</p></div>';
		return;
	}

	echo '<form method="post">';
	wp_nonce_field( 'sseo_bulk_meta' );
	echo '<input type="hidden" name="sseo_bulk_action" value="save">';
	echo '<div class="sseo-table-wrap"><table class="widefat striped sseo-bulk-meta-table"><thead><tr>';
	echo '<th style="width:16%;">' . esc_html__( 'Title', 'soradigital-seo-optimizer' ) . '</th>';
	echo '<th style="width:24%;">' . esc_html__( 'SEO Title', 'soradigital-seo-optimizer' ) . '</th>';
	echo '<th>' . esc_html__( 'Meta Description', 'soradigital-seo-optimizer' ) . '</th>';
	echo '<th style="width:16%;">' . esc_html__( 'Focus Keyword', 'soradigital-seo-optimizer' ) . '</th>';
	echo '<th style="width:64px;">' . esc_html__( 'Score', 'soradigital-seo-optimizer' ) . '</th>';
	echo '</tr></thead><tbody>';
	foreach ( $query->posts as $post ) {
		$id       = (int) $post->ID;
		$title_v  = (string) get_post_meta( $id, '_sseo_title', true );
		$desc_v   = (string) get_post_meta( $id, '_sseo_desc', true );
		$kw_v     = (string) get_post_meta( $id, '_sseo_keyword', true );
		$score_v  = get_post_meta( $id, '_sseo_score', true );
		echo '<tr>';
		echo '<td><strong>' . esc_html( get_the_title( $post ) ) . '</strong><br><a href="' . esc_url( (string) get_edit_post_link( $id, 'raw' ) ) . '">' . esc_html__( 'Edit', 'soradigital-seo-optimizer' ) . '</a> · <a href="' . esc_url( (string) get_permalink( $post ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'soradigital-seo-optimizer' ) . '</a></td>';
		echo '<td><input type="text" class="large-text" name="sseo_bulk[' . esc_attr( (string) $id ) . '][title]" value="' . esc_attr( $title_v ) . '"></td>';
		echo '<td><textarea rows="2" class="large-text" name="sseo_bulk[' . esc_attr( (string) $id ) . '][desc]">' . esc_textarea( $desc_v ) . '</textarea></td>';
		echo '<td><input type="text" class="large-text" name="sseo_bulk[' . esc_attr( (string) $id ) . '][keyword]" value="' . esc_attr( $kw_v ) . '"></td>';
		echo '<td>' . ( '' === $score_v || null === $score_v ? '—' : '<strong style="color:' . esc_attr( function_exists( 'sseo_score_color' ) ? sseo_score_color( (int) $score_v ) : '#333' ) . ';">' . esc_html( (string) (int) $score_v ) . '</strong>' ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table></div>';

	$links       = '';
	$total_pages = (int) $query->max_num_pages;
	if ( $total_pages > 1 ) {
		$base_args = array(
			'page' => 'soradigital-seo-optimizer-bulk-meta',
		);
		if ( 'all' !== $type ) {
			$base_args['sseo_bulk_type'] = $type;
		}
		if ( '' !== $search ) {
			$base_args['sseo_bulk_search'] = $search;
		}
		$links = paginate_links(
			array(
				'base'    => add_query_arg( array_merge( $base_args, array( 'sseo_paged' => '%#%' ) ), admin_url( 'admin.php' ) ),
				'format'  => '',
				'current' => $paged,
				'total'   => $total_pages,
			)
		);
	}

	echo '<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px;">';
	echo '<button class="button button-primary" type="submit">' . esc_html__( 'Save Changes', 'soradigital-seo-optimizer' ) . '</button>';
	if ( $links ) {
		echo '<div class="tablenav-pages sseo-pagination">' . wp_kses_post( $links ) . '</div>';
	}
	echo '</div>';
	echo '</form>';
	echo '</div>';
}
