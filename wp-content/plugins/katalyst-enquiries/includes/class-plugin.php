<?php
/**
 * Plugin orchestration.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

final class Plugin {
	public const RECIPIENT_OPTION = 'katalyst_enquiries_recipient_email';
	public const EMAIL_OPTION     = 'katalyst_enquiries_email_enabled';
	public const VERSION_OPTION   = 'katalyst_enquiries_version';

	/**
	 * Register all plugin hooks.
	 */
	public function register(): void {
		( new Enquiry_Post_Type() )->register();
		( new Enquiry_Form() )->register();
		( new Enquiry_Notification() )->register();
		( new Client_Post_Type() )->register();
		( new Client_Portal() )->register();
		( new Enquiry_Privacy() )->register();

		add_action( 'init', array( self::class, 'maybe_upgrade' ), 20 );
	}

	/**
	 * Install or upgrade stored plugin resources.
	 */
	public static function activate(): void {
		self::install();
	}

	/**
	 * Apply upgrades when an already-active plugin receives new files.
	 */
	public static function maybe_upgrade(): void {
		$installed_version = (string) get_option( self::VERSION_OPTION, '' );

		if (
			'' !== $installed_version
			&& version_compare( $installed_version, KATALYST_ENQUIRIES_VERSION, '>=' )
		) {
			return;
		}

		self::install();
	}

	/**
	 * Prepare administrator access, settings, and the public portal page.
	 */
	private static function install(): void {
		Enquiry_Post_Type::register_type();
		Enquiry_Post_Type::grant_administrator_capabilities();
		Client_Post_Type::register_type();
		Client_Post_Type::grant_administrator_capabilities();
		Client_Document_Store::install();

		add_option( self::RECIPIENT_OPTION, 'kats.com.ng@gmail.com' );
		add_option( self::EMAIL_OPTION, '0' );

		$page_id = Client_Portal::ensure_page();

		if ( is_wp_error( $page_id ) ) {
			wp_trigger_error(
				__METHOD__,
				sprintf(
					/* translators: %s: WordPress error message. */
					__( 'The client portal page could not be prepared: %s', 'katalyst-enquiries' ),
					$page_id->get_error_message()
				),
				E_USER_WARNING
			);
		}

		update_option( self::VERSION_OPTION, KATALYST_ENQUIRIES_VERSION, false );
	}
}
