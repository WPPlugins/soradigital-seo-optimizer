<?php
/** .htaccess editor module: view/edit the site .htaccess with one-step backup and restore. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_HTACCESS_BACKUP_OPTION', 'sseo_htaccess_backup' );

/* Pure helpers. */

/** Returns true when the server software string indicates a server that reads .htaccess files. */
function sseo_htaccess_is_apache( $server_software ) {
	$software = strtolower( (string) $server_software );
	return false !== strpos( $software, 'apache' ) || false !== strpos( $software, 'litespeed' );
}

/** Normalizes .htaccess line endings without altering any directive. */
function sseo_htaccess_sanitize( $text ) {
	$text = is_scalar( $text ) ? (string) $text : '';
	$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$text = rtrim( $text, "\n" );
	return '' === $text ? '' : $text . "\n";
}

/* WordPress layer: file access, backup, restore. */

/** Returns the absolute path of the site .htaccess file. */
function sseo_htaccess_path() {
	return defined( 'ABSPATH' ) ? ABSPATH . '.htaccess' : '';
}

/** Returns the detected web server software string. */
function sseo_htaccess_server_software() {
	return isset( $_SERVER['SERVER_SOFTWARE'] ) && is_scalar( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

/** Reads the current .htaccess state: path, existence, writability and content. */
function sseo_htaccess_read() {
	$path   = sseo_htaccess_path();
	$exists = '' !== $path && file_exists( $path );
	return array(
		'path'     => $path,
		'exists'   => $exists,
		'writable' => '' !== $path && ( $exists ? is_writable( $path ) : is_writable( dirname( $path ) ) ),
		'content'  => $exists ? (string) file_get_contents( $path ) : '',
	);
}

/** Returns the stored .htaccess backup, or null when none exists yet. */
function sseo_htaccess_backup_get() {
	$backup = get_option( SSEO_HTACCESS_BACKUP_OPTION, null );
	return is_array( $backup ) && array_key_exists( 'content', $backup ) ? $backup : null;
}

/** Writes new .htaccess content after storing the previous content as the backup. */
function sseo_htaccess_write( $content ) {
	$state = sseo_htaccess_read();
	if ( '' === $state['path'] ) {
		return array( 'ok' => false, 'error' => __( 'The .htaccess path could not be determined.', 'soradigital-seo-optimizer' ) );
	}
	if ( ! $state['writable'] ) {
		return array( 'ok' => false, 'error' => __( 'The .htaccess file is not writable by the web server.', 'soradigital-seo-optimizer' ) );
	}
	update_option(
		SSEO_HTACCESS_BACKUP_OPTION,
		array(
			'existed' => $state['exists'],
			'content' => $state['content'],
			'time'    => current_time( 'mysql' ),
		)
	);
	$written = file_put_contents( $state['path'], sseo_htaccess_sanitize( $content ), LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $written ) {
		return array( 'ok' => false, 'error' => __( 'Writing the .htaccess file failed.', 'soradigital-seo-optimizer' ) );
	}
	return array( 'ok' => true, 'error' => '' );
}

/** Restores the backup .htaccess content, keeping the current content as the new backup. */
function sseo_htaccess_restore() {
	$backup = sseo_htaccess_backup_get();
	if ( null === $backup ) {
		return array( 'ok' => false, 'error' => __( 'There is no .htaccess backup to restore yet.', 'soradigital-seo-optimizer' ) );
	}
	$state = sseo_htaccess_read();
	if ( '' === $state['path'] ) {
		return array( 'ok' => false, 'error' => __( 'The .htaccess path could not be determined.', 'soradigital-seo-optimizer' ) );
	}
	if ( ! $state['writable'] ) {
		return array( 'ok' => false, 'error' => __( 'The .htaccess file is not writable by the web server.', 'soradigital-seo-optimizer' ) );
	}
	if ( empty( $backup['existed'] ) ) {
		if ( $state['exists'] && ! unlink( $state['path'] ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			return array( 'ok' => false, 'error' => __( 'Removing the .htaccess file failed.', 'soradigital-seo-optimizer' ) );
		}
	} elseif ( false === file_put_contents( $state['path'], sseo_htaccess_sanitize( (string) $backup['content'] ), LOCK_EX ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		return array( 'ok' => false, 'error' => __( 'Writing the .htaccess file failed.', 'soradigital-seo-optimizer' ) );
	}
	update_option(
		SSEO_HTACCESS_BACKUP_OPTION,
		array(
			'existed' => $state['exists'],
			'content' => $state['content'],
			'time'    => current_time( 'mysql' ),
		)
	);
	return array( 'ok' => true, 'error' => '' );
}

/* Admin. */

/** Renders the .htaccess editor section on the Status & Tools page. */
function sseo_htaccess_render_section() {
	echo '<h2>' . esc_html__( '.htaccess Editor', 'soradigital-seo-optimizer' ) . '</h2>';
	if ( ! current_user_can( 'manage_options' ) ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Only administrators can view or edit the .htaccess file.', 'soradigital-seo-optimizer' ) . '</p></div>';
		return;
	}
	$software = sseo_htaccess_server_software();
	if ( ! sseo_htaccess_is_apache( $software ) ) {
		$detected = '' !== $software ? $software : __( 'unknown', 'soradigital-seo-optimizer' );
		echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( 'This server does not use .htaccess files (detected web server: %s), so the editor is unavailable. .htaccess rules only take effect on Apache and LiteSpeed servers.', 'soradigital-seo-optimizer' ), $detected ) ) . '</p></div>';
		return;
	}
	$state = sseo_htaccess_read();
	echo '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'Warning:', 'soradigital-seo-optimizer' ) . '</strong> ' . esc_html__( 'invalid rules in .htaccess can take the whole site down with a 500 error. The previous content is stored as a backup on every save and can be restored below, but if the site breaks you may need FTP or your hosting file manager to fix the file.', 'soradigital-seo-optimizer' ) . '</p></div>';
	if ( ! $state['exists'] ) {
		echo '<p style="color:#666;">' . esc_html__( 'No .htaccess file exists yet — saving will create one in the site root.', 'soradigital-seo-optimizer' ) . '</p>';
	}
	if ( ! $state['writable'] ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The .htaccess file is not writable by the web server, so changes cannot be saved from here.', 'soradigital-seo-optimizer' ) . '</p></div>';
	}
	echo '<form method="post" class="sseo-tools-confirm" data-confirm="' . esc_attr__( 'Save these .htaccess rules? Invalid rules can break the site. A backup of the current content is kept.', 'soradigital-seo-optimizer' ) . '">';
	wp_nonce_field( 'sseo_tools' );
	echo '<input type="hidden" name="sseo_tools_action" value="save_htaccess">';
	echo '<p><label for="sseo_htaccess_content"><strong>' . esc_html__( '.htaccess content', 'soradigital-seo-optimizer' ) . '</strong></label></p>';
	echo '<textarea id="sseo_htaccess_content" name="htaccess_content" rows="16" class="large-text code"' . ( $state['writable'] ? '' : ' readonly' ) . '>' . esc_textarea( $state['content'] ) . '</textarea>';
	echo '<p><button class="button button-primary" type="submit"' . ( $state['writable'] ? '' : ' disabled' ) . '>' . esc_html__( 'Save .htaccess', 'soradigital-seo-optimizer' ) . '</button></p>';
	echo '</form>';

	$backup = sseo_htaccess_backup_get();
	if ( null !== $backup ) {
		echo '<h3>' . esc_html__( 'Backup', 'soradigital-seo-optimizer' ) . '</h3>';
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'Stored on %s, before the last save. Restoring swaps the backup with the current content, so a restore can itself be undone.', 'soradigital-seo-optimizer' ), isset( $backup['time'] ) ? (string) $backup['time'] : '' ) ) . '</p>';
		if ( empty( $backup['existed'] ) ) {
			echo '<p style="color:#666;">' . esc_html__( 'The backup records that no .htaccess file existed — restoring will delete the current file.', 'soradigital-seo-optimizer' ) . '</p>';
		} else {
			echo '<p><label for="sseo_htaccess_backup_preview"><strong>' . esc_html__( 'Backup content (read-only)', 'soradigital-seo-optimizer' ) . '</strong></label></p>';
			echo '<textarea id="sseo_htaccess_backup_preview" rows="10" class="large-text code" readonly>' . esc_textarea( (string) $backup['content'] ) . '</textarea>';
		}
		echo '<form method="post" class="sseo-tools-confirm" data-confirm="' . esc_attr__( 'Restore the backup .htaccess content? The current content becomes the new backup.', 'soradigital-seo-optimizer' ) . '">';
		wp_nonce_field( 'sseo_tools' );
		echo '<input type="hidden" name="sseo_tools_action" value="restore_htaccess">';
		echo '<p><button class="button" type="submit"' . ( $state['writable'] ? '' : ' disabled' ) . '>' . esc_html__( 'Restore Backup', 'soradigital-seo-optimizer' ) . '</button></p>';
		echo '</form>';
	}
}
