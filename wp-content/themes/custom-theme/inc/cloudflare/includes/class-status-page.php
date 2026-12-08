<?php
/**
 * Administrator status page for the Cloudflare integration.
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

use Katalyst\Enquiries\Client_Document_Store;

final class Status_Page {
	public function __construct(
		private readonly Worker_Client $client,
		private readonly Document_Storage $storage
	) {}

	/**
	 * Register the Tools menu page.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
	}

	/**
	 * Add Tools → Katalyst Cloudflare.
	 */
	public function add_page(): void {
		add_management_page(
			__( 'Katalyst Cloudflare', 'katalyst-cloudflare' ),
			__( 'Katalyst Cloudflare', 'katalyst-cloudflare' ),
			'manage_options',
			'katalyst-cloudflare',
			array( $this, 'render' )
		);
	}

	/**
	 * Render connection and storage status.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$configured = $this->client->is_configured();
		$health     = $configured ? $this->client->health() : null;
		$storage    = is_array( $health ) && isset( $health['storage'] ) && is_array( $health['storage'] ) ? $health['storage'] : array();
		$local      = class_exists( Client_Document_Store::class ) ? count( Client_Document_Store::local_client_ids() ) : 0;
		$rows       = array(
			__( 'Worker configured', 'katalyst-cloudflare' ) => $configured,
			__( 'Worker reachable', 'katalyst-cloudflare' )  => is_array( $health ) && 'ok' === ( $health['status'] ?? '' ),
			__( 'D1 database bound', 'katalyst-cloudflare' ) => ! empty( $storage['database'] ),
			__( 'R2 bucket bound', 'katalyst-cloudflare' )   => ! empty( $storage['documents'] ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Katalyst Cloudflare', 'katalyst-cloudflare' ); ?></h1>
			<p><?php esc_html_e( 'Client PDFs are stored privately in Cloudflare R2, with their records and simple activity logs in Cloudflare D1.', 'katalyst-cloudflare' ); ?></p>
			<table class="widefat striped" style="max-width:40rem">
				<tbody>
					<?php foreach ( $rows as $label => $ok ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><?php echo $ok ? '✅ ' . esc_html__( 'Yes', 'katalyst-cloudflare' ) : '❌ ' . esc_html__( 'No', 'katalyst-cloudflare' ); ?></td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Site identifier', 'katalyst-cloudflare' ); ?></th>
						<td><code><?php echo esc_html( $this->client->site() ); ?></code></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Client PDFs in R2', 'katalyst-cloudflare' ); ?></th>
						<td><?php echo esc_html( number_format_i18n( $this->storage->remote_count() ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Client PDFs still in MySQL', 'katalyst-cloudflare' ); ?></th>
						<td><?php echo esc_html( number_format_i18n( $local ) ); ?></td>
					</tr>
				</tbody>
			</table>
			<?php if ( is_wp_error( $health ) ) : ?>
				<p class="notice notice-error inline"><?php echo esc_html( $health->get_error_message() ); ?></p>
			<?php endif; ?>
			<?php if ( $local > 0 ) : ?>
				<p><?php esc_html_e( 'Move remaining PDFs with:', 'katalyst-cloudflare' ); ?> <code>wp katalyst-cloudflare migrate-documents</code></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
