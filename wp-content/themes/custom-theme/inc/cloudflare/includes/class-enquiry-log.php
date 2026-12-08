<?php
/**
 * Privacy-preserving enquiry activity log in Cloudflare D1.
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

use Katalyst\Enquiries\Enquiry_Post_Type;

final class Enquiry_Log {
	public function __construct( private readonly Worker_Client $client ) {}

	/**
	 * Log each stored enquiry after WordPress has saved it.
	 */
	public function register(): void {
		add_action( 'katalyst_enquiry_created', array( $this, 'record' ), 20, 2 );
	}

	/**
	 * Send enquiry categories only; names, emails, and messages stay in WordPress.
	 *
	 * @param array<string, string> $values Validated enquiry values.
	 */
	public function record( int $post_id, array $values ): void {
		if ( ! $this->client->is_configured() ) {
			return;
		}

		$source = class_exists( Enquiry_Post_Type::class )
			? (string) get_post_meta( $post_id, Enquiry_Post_Type::META_SOURCE, true )
			: '';
		$path   = (string) wp_parse_url( $source, PHP_URL_PATH );

		$this->client->record_enquiry(
			array(
				'enquiryId'  => $post_id,
				'service'    => sanitize_key( $values['service'] ?? '' ),
				'budget'     => sanitize_key( $values['budget'] ?? '' ),
				'timeline'   => sanitize_key( $values['timeline'] ?? '' ),
				'sourcePath' => str_starts_with( $path, '/' ) ? substr( $path, 0, 500 ) : '/',
			)
		);
	}
}
