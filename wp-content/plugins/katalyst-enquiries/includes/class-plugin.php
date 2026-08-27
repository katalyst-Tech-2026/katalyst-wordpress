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

	/**
	 * Register all plugin hooks.
	 */
	public function register(): void {
		( new Enquiry_Post_Type() )->register();
		( new Enquiry_Form() )->register();
		( new Enquiry_Privacy() )->register();
	}

	/**
	 * Prepare administrator access and future notification settings.
	 */
	public static function activate(): void {
		Enquiry_Post_Type::register_type();
		Enquiry_Post_Type::grant_administrator_capabilities();

		add_option( self::RECIPIENT_OPTION, 'kats.com.ng@gmail.com' );
		add_option( self::EMAIL_OPTION, '0' );
	}
}
