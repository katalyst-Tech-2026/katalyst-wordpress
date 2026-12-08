<?php
/**
 * WordPress privacy-tool integration.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

use WP_Query;

final class Enquiry_Privacy {
	/**
	 * Register privacy hooks.
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
	}

	/**
	 * Add suggested privacy-policy wording.
	 */
	public function add_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			__( 'Katalyst enquiries and client projects', 'katalyst-enquiries' ),
			wp_kses_post(
				'<p>' .
				__( 'When someone submits the project enquiry form, we store their name, email address, company, service interest, budget range, timeline, project details, consent record and source page privately in WordPress. Cloudflare Turnstile processes browser and interaction signals to protect the form from abuse. Email delivery is currently disabled. Enquiries are retained until an administrator deletes them or a verified erasure request is completed.', 'katalyst-enquiries' ) .
				'</p><p>' .
				__( 'When Katalyst prepares a client project page, we may store the client contact name, email address, organisation, project status, milestones, updates and a private PDF in WordPress. The client access code is stored only as a one-way fingerprint. Failed access attempts are counted temporarily using a privacy-preserving connection identifier. Client project records are retained until an administrator deletes them or a verified erasure request is completed.', 'katalyst-enquiries' ) .
				'</p>'
			)
		);
	}

	/**
	 * Register the enquiry personal-data exporter.
	 *
	 * @param array<string, array<string, mixed>> $exporters Existing exporters.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_exporter( array $exporters ): array {
		$exporters['katalyst-enquiries'] = array(
			'exporter_friendly_name' => __( 'Katalyst project enquiries', 'katalyst-enquiries' ),
			'callback'               => array( $this, 'export_personal_data' ),
		);
		$exporters['katalyst-client-projects'] = array(
			'exporter_friendly_name' => __( 'Katalyst client projects', 'katalyst-enquiries' ),
			'callback'               => array( $this, 'export_client_personal_data' ),
		);

		return $exporters;
	}

	/**
	 * Export client projects matching a verified email address.
	 *
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export_client_personal_data( string $email_address, int $page = 1 ): array {
		$query = $this->query_clients_by_email( $email_address, $page );
		$data  = array();

		foreach ( $query->posts as $post_id ) {
			$status        = (string) get_post_meta( $post_id, Client_Post_Type::META_STATUS, true );
			$status_labels = Client_Post_Type::status_options();
			$document      = Client_Document_Store::metadata( (int) $post_id );

			$data[] = array(
				'group_id'    => 'katalyst-client-projects',
				'group_label' => __( 'Client projects', 'katalyst-enquiries' ),
				'item_id'     => 'katalyst-client-project-' . $post_id,
				'data'        => array(
					array(
						'name'  => __( 'Contact name', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Client_Post_Type::META_CONTACT_NAME, true ),
					),
					array(
						'name'  => __( 'Email', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Client_Post_Type::META_EMAIL, true ),
					),
					array(
						'name'  => __( 'Organisation', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Client_Post_Type::META_COMPANY, true ),
					),
					array(
						'name'  => __( 'Project title', 'katalyst-enquiries' ),
						'value' => get_the_title( $post_id ),
					),
					array(
						'name'  => __( 'Project status', 'katalyst-enquiries' ),
						'value' => $status_labels[ $status ] ?? $status_labels[ Client_Post_Type::STATUS_PROPOSAL ],
					),
					array(
						'name'  => __( 'Target date', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Client_Post_Type::META_TARGET_DATE, true ),
					),
					array(
						'name'  => __( 'Current update', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Client_Post_Type::META_NEXT_UPDATE, true ),
					),
					array(
						'name'  => __( 'Milestones', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Client_Post_Type::META_MILESTONES, true ),
					),
					array(
						'name'  => __( 'PDF filename', 'katalyst-enquiries' ),
						'value' => $document['filename'] ?? '',
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => $page >= (int) $query->max_num_pages,
		);
	}

	/**
	 * Export enquiries matching a verified email address.
	 *
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export_personal_data( string $email_address, int $page = 1 ): array {
		$query = $this->query_by_email( $email_address, $page );
		$data  = array();

		foreach ( $query->posts as $post_id ) {
			$data[] = array(
				'group_id'    => 'katalyst-enquiries',
				'group_label' => __( 'Project enquiries', 'katalyst-enquiries' ),
				'item_id'     => 'katalyst-enquiry-' . $post_id,
				'data'        => array(
					array(
						'name'  => __( 'Name', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Enquiry_Post_Type::META_NAME, true ),
					),
					array(
						'name'  => __( 'Email', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Enquiry_Post_Type::META_EMAIL, true ),
					),
					array(
						'name'  => __( 'Company', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Enquiry_Post_Type::META_COMPANY, true ),
					),
					array(
						'name'  => __( 'Service', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Enquiry_Post_Type::META_SERVICE, true ),
					),
					array(
						'name'  => __( 'Budget', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Enquiry_Post_Type::META_BUDGET, true ),
					),
					array(
						'name'  => __( 'Timeline', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Enquiry_Post_Type::META_TIMELINE, true ),
					),
					array(
						'name'  => __( 'Project details', 'katalyst-enquiries' ),
						'value' => get_post_field( 'post_content', $post_id ),
					),
					array(
						'name'  => __( 'Consent', 'katalyst-enquiries' ),
						'value' => get_post_meta( $post_id, Enquiry_Post_Type::META_CONSENT, true ),
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => $page >= (int) $query->max_num_pages,
		);
	}

	/**
	 * Register the enquiry personal-data eraser.
	 *
	 * @param array<string, array<string, mixed>> $erasers Existing erasers.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_eraser( array $erasers ): array {
		$erasers['katalyst-enquiries'] = array(
			'eraser_friendly_name' => __( 'Katalyst project enquiries', 'katalyst-enquiries' ),
			'callback'             => array( $this, 'erase_personal_data' ),
		);
		$erasers['katalyst-client-projects'] = array(
			'eraser_friendly_name' => __( 'Katalyst client projects', 'katalyst-enquiries' ),
			'callback'             => array( $this, 'erase_client_personal_data' ),
		);

		return $erasers;
	}

	/**
	 * Permanently erase client projects for a verified address.
	 *
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase_client_personal_data( string $email_address, int $page = 1 ): array {
		$query   = $this->query_clients_by_email( $email_address, 1 );
		$removed = false;

		foreach ( $query->posts as $post_id ) {
			$removed = (bool) wp_delete_post( $post_id, true ) || $removed;
		}

		$remaining = $this->query_clients_by_email( $email_address, 1 );

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => ! $remaining->have_posts(),
		);
	}

	/**
	 * Permanently erase enquiries for a verified address.
	 *
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase_personal_data( string $email_address, int $page = 1 ): array {
		$query   = $this->query_by_email( $email_address, 1 );
		$removed = false;

		foreach ( $query->posts as $post_id ) {
			$removed = (bool) wp_delete_post( $post_id, true ) || $removed;
		}

		$remaining = $this->query_by_email( $email_address, 1 );

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => ! $remaining->have_posts(),
		);
	}

	/**
	 * Query private enquiries by normalized email.
	 */
	private function query_by_email( string $email_address, int $page ): WP_Query {
		return new WP_Query(
			array(
				'post_type'      => Enquiry_Post_Type::TYPE,
				'post_status'    => 'private',
				'fields'         => 'ids',
				'posts_per_page' => 50,
				'paged'          => max( 1, $page ),
				'meta_key'       => Enquiry_Post_Type::META_EMAIL,
				'meta_value'     => sanitize_email( $email_address ),
			)
		);
	}

	/**
	 * Query client projects by normalized email.
	 */
	private function query_clients_by_email( string $email_address, int $page ): WP_Query {
		return new WP_Query(
			array(
				'post_type'      => Client_Post_Type::TYPE,
				'post_status'    => array( 'draft', 'pending', 'private', 'publish', 'future', 'trash' ),
				'fields'         => 'ids',
				'posts_per_page' => 50,
				'paged'          => max( 1, $page ),
				'meta_key'       => Client_Post_Type::META_EMAIL,
				'meta_value'     => sanitize_email( $email_address ),
			)
		);
	}
}
