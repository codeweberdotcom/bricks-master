<?php
/**
 * CodeWeber Forms — protected access to uploaded files
 *
 * Files attached to form submissions (resumes, documents, photos) live in
 * uploads/codeweber-forms/. The folder is closed to the web: .htaccess denies
 * every request and index.php hides the listing. Files are given out only
 * through admin-post.php?action=codeweber_forms_file — to a user with the
 * manage_options capability and a valid nonce, so a copied link does not
 * work for anyone else.
 *
 * Servers that serve static files with nginx alone ignore .htaccess. For them
 * new files get random names (32 hex characters) that cannot be guessed, and
 * a deny rule for /wp-content/uploads/codeweber-forms/ should be added to the
 * nginx config.
 *
 * @package Codeweber
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Version of the protection files. Bump it to rewrite them on all sites.
 */
const CODEWEBER_FORMS_DIR_PROTECTION_VERSION = '1';

/**
 * Absolute path of the folder with form files (no trailing slash).
 *
 * @return string
 */
function codeweber_forms_files_base_dir() {
	return wp_normalize_path( wp_upload_dir()['basedir'] . '/codeweber-forms' );
}

/**
 * Write .htaccess and index.php into the form files folder and its temp folder.
 *
 * @param bool $force Rewrite even if the files are in place.
 * @return void
 */
function codeweber_forms_protect_files_dir( $force = false ) {
	$base = codeweber_forms_files_base_dir();

	if ( ! $force && file_exists( $base . '/.htaccess' ) && file_exists( $base . '/index.php' ) ) {
		return;
	}

	if ( ! is_dir( $base ) && ! wp_mkdir_p( $base ) ) {
		return;
	}

	$htaccess = "# CodeWeber Forms: files are given out only to administrators through WordPress.\n"
		. "<IfModule mod_authz_core.c>\n"
		. "\tRequire all denied\n"
		. "</IfModule>\n"
		. "<IfModule !mod_authz_core.c>\n"
		. "\tOrder deny,allow\n"
		. "\tDeny from all\n"
		. "</IfModule>\n";
	$index    = "<?php\n// Silence is golden.\n";

	foreach ( [ $base, $base . '/temp' ] as $dir ) {
		if ( ! is_dir( $dir ) ) {
			continue;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( $dir . '/.htaccess', $htaccess );
		if ( ! file_exists( $dir . '/index.php' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $dir . '/index.php', $index );
		}
	}
}

/**
 * Protect the folder once per protection version (sites that already have files).
 */
add_action( 'admin_init', function () {
	if ( get_option( 'codeweber_forms_dir_protection' ) === CODEWEBER_FORMS_DIR_PROTECTION_VERSION ) {
		return;
	}
	codeweber_forms_protect_files_dir( true );
	update_option( 'codeweber_forms_dir_protection', CODEWEBER_FORMS_DIR_PROTECTION_VERSION, false );
} );

/**
 * Random file name that keeps the extension: 9f86d081884c7d659a2feaa0c55ad015.pdf
 *
 * @param string $extension Extension without the dot.
 * @return string
 */
function codeweber_forms_random_file_name( $extension = '' ) {
	try {
		$name = bin2hex( random_bytes( 16 ) );
	} catch ( Exception $e ) {
		$name = strtolower( wp_generate_password( 32, false ) );
	}
	$extension = strtolower( preg_replace( '/[^A-Za-z0-9]/', '', (string) $extension ) );
	return $extension !== '' ? $name . '.' . $extension : $name;
}

/**
 * Flat list of files of a submission.
 *
 * files_data is either a list of files (CodeWeber Forms) or a map
 * field => list of files (Contact Form 7). The order matches the indexes used
 * by the download and delete actions.
 *
 * @param array|string|null $files_data Decoded or JSON files_data.
 * @return array
 */
function codeweber_forms_flatten_files( $files_data ) {
	if ( is_string( $files_data ) ) {
		$files_data = json_decode( $files_data, true );
	}
	if ( ! is_array( $files_data ) ) {
		return [];
	}

	$flat = [];
	foreach ( $files_data as $value ) {
		if ( is_array( $value ) && isset( $value[0] ) && is_array( $value[0] ) ) {
			foreach ( $value as $file ) {
				$flat[] = $file;
			}
		} elseif ( is_array( $value ) ) {
			$flat[] = $value;
		}
	}
	return $flat;
}

/**
 * Local path of a stored file, or '' if it is not inside the uploads folder.
 *
 * Order: file_rel (relative to uploads, new files) → file_path → file_url.
 *
 * @param array $file File entry from files_data.
 * @return string
 */
function codeweber_forms_resolve_file_path( $file ) {
	if ( ! is_array( $file ) ) {
		return '';
	}

	$upload_dir = wp_upload_dir();
	$basedir    = wp_normalize_path( $upload_dir['basedir'] );
	$path       = '';

	if ( ! empty( $file['file_rel'] ) ) {
		$path = $basedir . '/' . ltrim( wp_normalize_path( $file['file_rel'] ), '/' );
	} elseif ( ! empty( $file['file_path'] ) ) {
		$path = wp_normalize_path( $file['file_path'] );
	} elseif ( ! empty( $file['file_url'] ) ) {
		$path = wp_normalize_path( str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $file['file_url'] ) );
	}

	if ( $path === '' || ! file_exists( $path ) ) {
		return $path;
	}

	// The file must stay inside uploads — no ../ tricks.
	$real      = wp_normalize_path( (string) realpath( $path ) );
	$real_base = wp_normalize_path( (string) realpath( $basedir ) );
	if ( $real === '' || $real_base === '' || strpos( $real, trailingslashit( $real_base ) ) !== 0 ) {
		return '';
	}
	return $real;
}

/**
 * Admin link that gives out a submission file.
 *
 * @param int  $submission_id Submission ID.
 * @param int  $index         File index in codeweber_forms_flatten_files().
 * @param bool $inline        Show in the browser (image preview) instead of downloading.
 * @return string
 */
function codeweber_forms_file_download_url( $submission_id, $index, $inline = false ) {
	$submission_id = absint( $submission_id );
	$index         = absint( $index );
	$args          = [
		'action'     => 'codeweber_forms_file',
		'submission' => $submission_id,
		'file'       => $index,
		'_wpnonce'   => wp_create_nonce( 'codeweber_forms_file_' . $submission_id . '_' . $index ),
	];
	if ( $inline ) {
		$args['inline'] = 1;
	}
	return add_query_arg( $args, admin_url( 'admin-post.php' ) );
}

/**
 * Give out a submission file to an administrator.
 */
function codeweber_forms_handle_file_download() {
	$submission_id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0;
	$index         = isset( $_GET['file'] ) ? absint( $_GET['file'] ) : 0;

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to download this file.', 'codeweber' ), '', [ 'response' => 403 ] );
	}

	check_admin_referer( 'codeweber_forms_file_' . $submission_id . '_' . $index );

	if ( ! class_exists( 'CodeweberFormsDatabase' ) ) {
		wp_die( esc_html__( 'File not found', 'codeweber' ), '', [ 'response' => 404 ] );
	}

	$submission = ( new CodeweberFormsDatabase() )->get_submission( $submission_id );
	$files      = $submission ? codeweber_forms_flatten_files( $submission->files_data ) : [];
	$file       = $files[ $index ] ?? null;
	$path       = $file ? codeweber_forms_resolve_file_path( $file ) : '';

	if ( $path === '' || ! is_file( $path ) || ! is_readable( $path ) ) {
		wp_die( esc_html__( 'File not found', 'codeweber' ), '', [ 'response' => 404 ] );
	}

	$name = $file['file_name'] ?? $file['name'] ?? basename( $path );
	$name = str_replace( [ '"', "\r", "\n" ], '', wp_basename( (string) $name ) );
	$type = wp_check_filetype( $path );
	$mime = $type['type'] ?: ( $file['file_type'] ?? 'application/octet-stream' );

	// Only images and PDF open in the browser; everything else downloads.
	$inline_types = [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf' ];
	$disposition  = ( ! empty( $_GET['inline'] ) && in_array( $mime, $inline_types, true ) ) ? 'inline' : 'attachment';
	$ascii_name   = preg_replace( '/[^\x20-\x7E]/', '_', $name );

	while ( ob_get_level() ) {
		ob_end_clean();
	}

	nocache_headers();
	header( 'Content-Type: ' . $mime );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: ' . $disposition . '; filename="' . $ascii_name . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
	header( 'X-Content-Type-Options: nosniff' );

	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	exit;
}
add_action( 'admin_post_codeweber_forms_file', 'codeweber_forms_handle_file_download' );
