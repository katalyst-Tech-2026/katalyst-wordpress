<?php
/**
 * Gutenberg writing assistant sidebar.
 *
 * @package KatalystAI
 */

declare(strict_types=1);

namespace Katalyst\AI;

final class Editor {
	public function __construct( private readonly Cloudflare_Client $client ) {}

	/**
	 * Register block editor assets.
	 */
	public function register(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Load the assistant only for users who can edit posts.
	 */
	public function enqueue_assets(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}

		$script_handle = 'katalyst-ai-editor';
		$script_path   = KATALYST_AI_PATH . 'assets/editor.js';
		$style_path    = KATALYST_AI_PATH . 'assets/editor.css';

		wp_enqueue_script(
			$script_handle,
			KATALYST_AI_URL . 'assets/editor.js',
			array(
				'wp-api-fetch',
				'wp-blocks',
				'wp-components',
				'wp-data',
				'wp-edit-post',
				'wp-element',
				'wp-i18n',
				'wp-plugins',
			),
			(string) filemtime( $script_path ),
			true
		);

		wp_add_inline_script(
			$script_handle,
			'window.katalystAiEditorSettings = ' . wp_json_encode(
				array(
					'path'       => '/katalyst-ai/v1/write',
					'configured' => $this->client->is_configured(),
				)
			) . ';',
			'before'
		);

		wp_set_script_translations( $script_handle, 'katalyst-ai' );

		wp_enqueue_style(
			'katalyst-ai-editor',
			KATALYST_AI_URL . 'assets/editor.css',
			array( 'wp-components' ),
			(string) filemtime( $style_path )
		);
	}
}
