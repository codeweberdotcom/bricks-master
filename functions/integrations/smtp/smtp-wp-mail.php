<?php
/**
 * Theme SMTP for wp_mail()
 *
 * CodeWeber Forms and the Redux "Send test email" button build their own
 * PHPMailer instance from Redux → SMTP. Everything else goes through wp_mail():
 * event registration notices, newsletter, testimonials, documents, WordPress
 * core mail (password reset, new user, etc.). Without this hook those messages
 * bypass the configured SMTP server and are sent via PHP mail() from the admin
 * email, which SMTP hosts such as Beget reject (550 "send from local domains").
 *
 * When Redux → SMTP is enabled, this applies the same server, credentials and
 * sender (smtp_from_email / smtp_from_name) to every wp_mail() call.
 *
 * Filter `codeweber_smtp_wp_mail_enabled` (bool, PHPMailer) disables it.
 * It also steps aside when a dedicated SMTP plugin is active.
 *
 * @package Codeweber
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a dedicated SMTP plugin already configures PHPMailer.
 *
 * @return bool
 */
function codeweber_smtp_other_plugin_active() {
	return defined( 'WPMS_PLUGIN_VER' )      // WP Mail SMTP
		|| defined( 'POST_SMTP_VER' )         // Post SMTP
		|| defined( 'FLUENTMAIL' )            // FluentSMTP
		|| class_exists( 'EasyWPSMTP' );      // Easy WP SMTP
}

/**
 * Configure wp_mail()'s PHPMailer from Redux → SMTP.
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer PHPMailer instance used by wp_mail().
 */
function codeweber_smtp_configure_wp_mail( $phpmailer ) {
	if ( ! class_exists( 'Redux' ) ) {
		return;
	}

	global $opt_name;
	$opt = ! empty( $opt_name ) ? $opt_name : 'redux_demo';

	if ( ! Redux::get_option( $opt, 'smtp_enabled' ) ) {
		return;
	}
	if ( codeweber_smtp_other_plugin_active() ) {
		return;
	}
	if ( ! apply_filters( 'codeweber_smtp_wp_mail_enabled', true, $phpmailer ) ) {
		return;
	}

	$host = trim( (string) Redux::get_option( $opt, 'smtp_host' ) );
	if ( '' === $host ) {
		return;
	}

	$username = (string) Redux::get_option( $opt, 'smtp_username' );
	$port     = (int) Redux::get_option( $opt, 'smtp_port' );

	$phpmailer->isSMTP();
	$phpmailer->Host     = $host;
	$phpmailer->Port     = $port > 0 ? $port : 587;
	$phpmailer->SMTPAuth = ( '' !== $username );
	$phpmailer->Username = $username;
	$phpmailer->Password = (string) Redux::get_option( $opt, 'smtp_password' );

	$encryption = Redux::get_option( $opt, 'smtp_encryption' );
	if ( 'ssl' === $encryption ) {
		$phpmailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
	} elseif ( 'tls' === $encryption ) {
		$phpmailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
	}

	// The SMTP server accepts only its own mailbox as sender: always send from it.
	$from_email = sanitize_email( (string) Redux::get_option( $opt, 'smtp_from_email' ) );
	if ( ! $from_email && is_email( $username ) ) {
		$from_email = $username;
	}
	if ( $from_email ) {
		$from_name = (string) Redux::get_option( $opt, 'smtp_from_name' );
		if ( '' === $from_name ) {
			$from_name = $phpmailer->FromName;
		}
		$phpmailer->setFrom( $from_email, $from_name, false );
	}
}
add_action( 'phpmailer_init', 'codeweber_smtp_configure_wp_mail', 20 );
