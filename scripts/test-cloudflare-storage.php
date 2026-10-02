<?php
/**
 * End-to-end check of Cloudflare R2/D1 client PDF storage.
 *
 * Run with: docker compose --profile tools run --rm -T wpcli eval-file scripts/test-cloudflare-storage.php
 */

use Katalyst\Cloudflare\Document_Storage;
use Katalyst\Cloudflare\Worker_Client;
use Katalyst\Enquiries\Client_Document_Store;
use Katalyst\Enquiries\Client_Post_Type;

if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Cloudflare storage checks only run in the local environment.' );
}

$check = static function ( bool $condition, string $message ): void {
	if ( ! $condition ) {
		WP_CLI::error( $message );
	}

	WP_CLI::log( '✔ ' . $message );
};

$client_id = wp_insert_post(
	array(
		'post_type'   => Client_Post_Type::TYPE,
		'post_status' => 'draft',
		'post_title'  => 'Cloudflare storage test',
	),
	true
);
$check( is_int( $client_id ) && $client_id > 0, 'Created a test client' );

$pdf = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";

try {
	$check( true === Client_Document_Store::store_pdf_contents( $client_id, 'test-proposal.pdf', $pdf ), 'Stored a PDF' );
	$check( is_array( get_post_meta( $client_id, Document_Storage::META_KEY, true ) ), 'Record cached in post meta' );
	$check( null === Client_Document_Store::local_metadata( $client_id ), 'No copy left in MySQL' );
	$metadata = Client_Document_Store::metadata( $client_id );
	$check( 'test-proposal.pdf' === ( $metadata['filename'] ?? '' ) && strlen( $pdf ) === $metadata['file_size'], 'Metadata matches' );
	$check( $pdf === Client_Document_Store::content( $client_id ), 'PDF downloaded from R2 matches' );

	// Simulate a legacy MySQL document and migrate it.
	$check( true === Client_Document_Store::delete( $client_id ), 'Deleted the R2 PDF' );
	$check( null === Client_Document_Store::metadata( $client_id ), 'Metadata removed' );
	remove_all_filters( 'katalyst_enquiries_pre_store_document', 10 );
	Client_Document_Store::store_pdf_contents( $client_id, 'legacy.pdf', $pdf );
	$check( null !== Client_Document_Store::local_metadata( $client_id ), 'Legacy MySQL PDF prepared' );
	$check( true === ( new Document_Storage( new Worker_Client() ) )->migrate( $client_id ), 'Migrated the legacy PDF' );
	$check( null === Client_Document_Store::local_metadata( $client_id ), 'Legacy PDF moved out of MySQL' );
	$check( $pdf === Client_Document_Store::content( $client_id ), 'Migrated PDF downloaded from R2 matches' );
} finally {
	wp_delete_post( $client_id, true );
}

$check( null === Client_Document_Store::metadata( $client_id ), 'Deleting the client removed its PDF' );
WP_CLI::success( 'Cloudflare storage works end to end.' );
