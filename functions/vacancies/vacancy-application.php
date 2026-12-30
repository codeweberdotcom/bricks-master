<?php
/**
 * Vacancy application — built-in resume form for vacancies
 *
 * - Modal endpoint: GET wp/v2/modal/vacancy-apply-{id} (id = 0 — general resume).
 * - The form: CodeweberFormsDefaultForms::get_default_vacancy_application_form_html().
 * - Submissions go to the common CodeWeber Forms API (form_id = 'resume', type «Resume»):
 *   here the vacancy is checked on the server, its title is put into the application,
 *   the email subject and the recipient; required consents, the resume file and its
 *   type are checked.
 *
 * Settings: Vacancies → Settings (functions/admin/vacancies-settings.php).
 *
 * @package Codeweber
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extensions accepted for a resume file.
 *
 * @return string[]
 */
function codeweber_vacancy_resume_extensions(): array {
	return (array) apply_filters( 'codeweber_vacancy_resume_extensions', [ 'pdf', 'doc', 'docx', 'rtf', 'odt' ] );
}

/**
 * Is the built-in application form turned on (Vacancies → Settings)?
 *
 * @return bool
 */
function codeweber_vacancy_apply_form_enabled(): bool {
	$options = get_option( 'codeweber_vacancies_settings', [] );
	return is_array( $options ) && ( $options['apply_form'] ?? '0' ) === '1';
}

/**
 * Published vacancy that accepts applications, or null.
 *
 * @param int $vacancy_id Vacancy ID.
 * @return WP_Post|null
 */
function codeweber_vacancy_get_open( $vacancy_id ) {
	$post = $vacancy_id ? get_post( absint( $vacancy_id ) ) : null;
	if ( ! $post || $post->post_type !== 'vacancies' || $post->post_status !== 'publish' ) {
		return null;
	}
	if ( get_post_meta( $post->ID, '_vacancy_status', true ) === 'closed' ) {
		return null;
	}
	return $post;
}

/**
 * Modal value of the built-in form for a vacancy (0 — general resume).
 *
 * @param int $vacancy_id Vacancy ID.
 * @return string
 */
function codeweber_vacancy_apply_modal_value( $vacancy_id = 0 ): string {
	return 'vacancy-apply-' . absint( $vacancy_id );
}

// ---------------------------------------------------------------------------
// Modal endpoint
// ---------------------------------------------------------------------------

add_action( 'rest_api_init', function () {
	register_rest_route( 'wp/v2', '/modal/vacancy-apply-(?P<id>\d+)', [
		'methods'             => 'GET',
		'callback'            => 'codeweber_vacancy_apply_modal_response',
		'permission_callback' => '__return_true',
		'args'                => [
			'id' => [
				'required'          => true,
				'validate_callback' => function ( $v ) {
					return is_numeric( $v ) && $v >= 0;
				},
			],
		],
	] );
} );

/**
 * GET wp/v2/modal/vacancy-apply-{id}
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function codeweber_vacancy_apply_modal_response( WP_REST_Request $request ) {
	$vacancy_id = absint( $request->get_param( 'id' ) );

	if ( ! class_exists( 'CodeweberFormsDefaultForms' ) ) {
		return new WP_REST_Response( [ 'content' => [ 'rendered' => '<p>' . esc_html__( 'Form is not available.', 'codeweber' ) . '</p>' ] ], 200 );
	}

	$vacancy = null;
	if ( $vacancy_id ) {
		$vacancy = codeweber_vacancy_get_open( $vacancy_id );
		if ( ! $vacancy ) {
			return new WP_REST_Response( [ 'content' => [ 'rendered' => '<p>' . esc_html__( 'This vacancy is closed.', 'codeweber' ) . '</p>' ] ], 200 );
		}
		$heading = '<h3 class="mb-1">' . esc_html__( 'Apply for the vacancy', 'codeweber' ) . '</h3>'
			. '<p class="text-muted mb-4">' . esc_html( get_the_title( $vacancy ) ) . '</p>';
	} else {
		$heading = '<h3 class="mb-4">' . esc_html__( 'Send resume', 'codeweber' ) . '</h3>';
	}

	$forms = new CodeweberFormsDefaultForms();
	$html  = '<div class="vacancy-application-wrap">' . $heading . $forms->get_default_vacancy_application_form_html( $vacancy ? $vacancy->ID : 0 ) . '</div>';

	return new WP_REST_Response( [ 'content' => [ 'rendered' => $html ] ], 200 );
}

// ---------------------------------------------------------------------------
// Submission checks (CodeWeber Forms API)
// ---------------------------------------------------------------------------

/**
 * Check the built-in resume form and set the email subject and recipient.
 *
 * @param array|WP_Error $form_settings Form settings.
 * @param string|int     $form_id       Form ID.
 * @param array          $context       fields, form_type, file_ids, consents.
 * @return array|WP_Error
 */
function codeweber_vacancy_submit_settings( $form_settings, $form_id, $context ) {
	if ( is_wp_error( $form_settings ) || (string) $form_id !== 'resume' ) {
		return $form_settings;
	}

	$fields   = $context['fields'] ?? [];
	$file_ids = array_filter( (array) ( $context['file_ids'] ?? [] ) );
	$consents = (array) ( $context['consents'] ?? [] );
	$options  = get_option( 'codeweber_vacancies_settings', [] );
	$options  = is_array( $options ) ? $options : [];

	// Required consents (the form checks them in the browser too)
	$builtin = get_option( 'builtin_form_consents', [] );
	foreach ( (array) ( $builtin['resume'] ?? [] ) as $consent ) {
		if ( empty( $consent['required'] ) || empty( $consent['document_id'] ) ) {
			continue;
		}
		$doc_id = (int) $consent['document_id'];
		$given  = ( $consents[ $doc_id ] ?? '' ) === '1' || ( $fields[ 'form_consents_' . $doc_id ] ?? '' ) === '1';
		if ( ! $given ) {
			return new WP_Error( 'consent_required', __( 'Please accept all required consents.', 'codeweber' ), [ 'status' => 400 ] );
		}
	}

	// Resume file: required or not, and only document types
	if ( ( $options['file_required'] ?? '0' ) === '1' && empty( $file_ids ) ) {
		return new WP_Error( 'file_required', __( 'Please attach your resume file.', 'codeweber' ), [ 'status' => 400 ] );
	}
	if ( ! empty( $file_ids ) && class_exists( 'CodeweberFormsTempFiles' ) ) {
		$temp_files = new CodeweberFormsTempFiles();
		$allowed    = codeweber_vacancy_resume_extensions();
		foreach ( $file_ids as $file_id ) {
			$file = $temp_files->get_temp_file( sanitize_text_field( (string) $file_id ) );
			$ext  = $file ? strtolower( pathinfo( (string) $file->file_name, PATHINFO_EXTENSION ) ) : '';
			if ( $file && ! in_array( $ext, $allowed, true ) ) {
				return new WP_Error( 'invalid_file_type', __( 'The resume must be a PDF, DOC, DOCX, RTF or ODT file.', 'codeweber' ), [ 'status' => 400 ] );
			}
		}
	}

	// Vacancy: subject and recipient
	$vacancy = codeweber_vacancy_get_open( absint( $fields['vacancy_id'] ?? 0 ) );
	if ( $vacancy ) {
		$form_settings['formTitle'] = sprintf( __( 'Vacancy application: %s', 'codeweber' ), get_the_title( $vacancy ) );
	} else {
		$form_settings['formTitle'] = __( 'Resume', 'codeweber' );
	}
	// Name of the application in the list — from the server, not from the browser
	$form_settings['submissionName'] = $form_settings['formTitle'];

	$recipient = '';
	if ( $vacancy ) {
		$vacancy_email = trim( (string) get_post_meta( $vacancy->ID, '_vacancy_email', true ) );
		if ( $vacancy_email && is_email( $vacancy_email ) ) {
			$recipient = $vacancy_email;
		}
	}
	if ( ! $recipient && ! empty( $options['notify_email'] ) ) {
		$recipient = $options['notify_email'];
	}
	if ( $recipient ) {
		$form_settings['recipientEmail'] = $recipient;
	}

	return $form_settings;
}
add_filter( 'codeweber_forms_submit_settings', 'codeweber_vacancy_submit_settings', 10, 3 );

/**
 * Put the vacancy title checked on the server into the application.
 *
 * @param array      $fields  Sanitized fields.
 * @param string|int $form_id Form ID.
 * @return array
 */
function codeweber_vacancy_submit_fields( $fields, $form_id ) {
	if ( (string) $form_id !== 'resume' || ! is_array( $fields ) ) {
		return $fields;
	}

	$vacancy = codeweber_vacancy_get_open( absint( $fields['vacancy_id'] ?? 0 ) );
	unset( $fields['vacancy_id'] );

	// First key — so the vacancy is visible in the submissions list preview
	$vacancy_title = $vacancy ? get_the_title( $vacancy ) : __( 'General resume', 'codeweber' );
	return [ 'vacancy' => $vacancy_title ] + $fields;
}
add_filter( 'codeweber_forms_submit_fields', 'codeweber_vacancy_submit_fields', 10, 2 );
