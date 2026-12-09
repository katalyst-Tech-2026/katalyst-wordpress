<?php
/**
 * Admin metaboxes for the team member post type.
 *
 * Three metaboxes:
 *   1. Profile  — role, resume URL, bio mirror, social links
 *   2. Skills   — repeating rows with name + colour picker
 *   3. Experience — repeating cards with full job history fields
 *
 * @package KatalystTeam
 */

declare(strict_types=1);

namespace Katalyst\Team;

final class Team_Member_Meta {

	/** Nonce action/name used across all three metaboxes. */
	private const NONCE_ACTION = 'katalyst_member_meta_v2';
	private const NONCE_FIELD  = 'katalyst_member_meta_v2';

	/** Allowed employment type values. */
	private const EMPLOYMENT_TYPES = array( 'full-time', 'part-time', 'contract', 'freelance' );

	/** Static flag so the shared admin CSS is only printed once. */
	private static bool $styles_printed = false;

	// -------------------------------------------------------------------------
	// Registration
	// -------------------------------------------------------------------------

	/**
	 * Register all three metaboxes.
	 */
	public static function add_meta_boxes(): void {
		add_meta_box(
			'katalyst_member_profile',
			__( 'Profile', 'custom-theme' ),
			array( self::class, 'render_profile_box' ),
			Team_Member_Post_Type::TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'katalyst_member_skills',
			__( 'Skills', 'custom-theme' ),
			array( self::class, 'render_skills_box' ),
			Team_Member_Post_Type::TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'katalyst_member_experience',
			__( 'Experience', 'custom-theme' ),
			array( self::class, 'render_experience_box' ),
			Team_Member_Post_Type::TYPE,
			'normal',
			'default'
		);

		add_meta_box(
			'katalyst_member_projects',
			__( 'Projects', 'custom-theme' ),
			array( self::class, 'render_projects_box' ),
			Team_Member_Post_Type::TYPE,
			'normal',
			'default'
		);
	}

	// -------------------------------------------------------------------------
	// Shared styles
	// -------------------------------------------------------------------------

	/**
	 * Print the shared admin CSS once per page load.
	 */
	private static function print_styles(): void {
		if ( self::$styles_printed ) {
			return;
		}
		self::$styles_printed = true;
		?>
		<style>
			.katalyst-meta-row {
				position: relative;
				border: 1px solid #dcdcde;
				border-radius: 4px;
				padding: 1rem 2.5rem 1rem 1rem;
				margin-bottom: 0.75rem;
				background: #fff;
			}
			.katalyst-meta-row__remove {
				position: absolute;
				top: 0.5rem;
				right: 0.5rem;
				background: none;
				border: none;
				cursor: pointer;
				font-size: 1.1rem;
				line-height: 1;
				color: #757575;
				padding: 0.25rem 0.5rem;
			}
			.katalyst-meta-row__remove:hover {
				color: #d63638;
			}
			.katalyst-meta-skill-row {
				display: flex;
				align-items: center;
				gap: 0.75rem;
			}
			.katalyst-meta-skill-row input[type="text"] {
				flex: 1;
			}
			.katalyst-meta-skill-row input[type="color"] {
				width: 2.5rem;
				height: 2.5rem;
				padding: 0.1rem;
				border: 1px solid #dcdcde;
				border-radius: 4px;
				cursor: pointer;
			}
			.katalyst-meta-hidden {
				display: none !important;
			}
			.katalyst-meta-table {
				width: 100%;
				border-collapse: collapse;
			}
			.katalyst-meta-table th {
				text-align: left;
				font-weight: 600;
				padding: 0.4rem 0.5rem 0.4rem 0;
				vertical-align: top;
				width: 10rem;
				color: #1d2327;
			}
			.katalyst-meta-table td {
				padding: 0.4rem 0;
				vertical-align: top;
			}
			.katalyst-meta-table td input[type="text"],
			.katalyst-meta-table td input[type="url"],
			.katalyst-meta-table td input[type="date"],
			.katalyst-meta-table td select,
			.katalyst-meta-table td textarea {
				width: 100%;
			}
			.katalyst-meta-row-grid {
				display: grid;
				grid-template-columns: 1fr 1fr;
				gap: 0.5rem 1rem;
			}
			.katalyst-meta-row-grid .katalyst-meta-full {
				grid-column: 1 / -1;
			}
			.katalyst-meta-row-grid label {
				display: block;
				font-weight: 600;
				font-size: 0.8rem;
				margin-bottom: 0.25rem;
				color: #1d2327;
			}
			.katalyst-meta-row-grid input,
			.katalyst-meta-row-grid select,
			.katalyst-meta-row-grid textarea {
				width: 100%;
				box-sizing: border-box;
			}
			.katalyst-meta-add-btn {
				margin-top: 0.5rem;
			}
		</style>
		<?php
	}

	// -------------------------------------------------------------------------
	// Metabox 1 — Profile
	// -------------------------------------------------------------------------

	/**
	 * Render the Profile metabox.
	 */
	public static function render_profile_box( \WP_Post $post ): void {
		self::print_styles();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$role       = (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_ROLE, true );
		$resume_url = (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_RESUME_URL, true );
		$github     = (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_GITHUB, true );
		$linkedin   = (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_LINKEDIN, true );
		$twitter    = (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_TWITTER, true );
		?>
		<table class="katalyst-meta-table form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="katalyst_member_role"><?php esc_html_e( 'Role / job title', 'custom-theme' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="katalyst_member_role"
						name="katalyst_member_role"
						value="<?php echo esc_attr( $role ); ?>"
						class="regular-text"
						placeholder="<?php esc_attr_e( 'e.g. Lead Engineer', 'custom-theme' ); ?>"
					>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="katalyst_member_resume_url"><?php esc_html_e( 'Resume URL', 'custom-theme' ); ?></label>
				</th>
				<td>
					<input
						type="url"
						id="katalyst_member_resume_url"
						name="katalyst_member_resume_url"
						value="<?php echo esc_attr( $resume_url ); ?>"
						class="regular-text"
						placeholder="https://"
					>
					<p class="description"><?php esc_html_e( 'Link to a downloadable CV or résumé file.', 'custom-theme' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="katalyst_member_github"><?php esc_html_e( 'GitHub URL', 'custom-theme' ); ?></label>
				</th>
				<td>
					<input
						type="url"
						id="katalyst_member_github"
						name="katalyst_member_github"
						value="<?php echo esc_attr( $github ); ?>"
						class="regular-text"
						placeholder="https://github.com/username"
					>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="katalyst_member_linkedin"><?php esc_html_e( 'LinkedIn URL', 'custom-theme' ); ?></label>
				</th>
				<td>
					<input
						type="url"
						id="katalyst_member_linkedin"
						name="katalyst_member_linkedin"
						value="<?php echo esc_attr( $linkedin ); ?>"
						class="regular-text"
						placeholder="https://linkedin.com/in/username"
					>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="katalyst_member_twitter"><?php esc_html_e( 'Twitter / X URL', 'custom-theme' ); ?></label>
				</th>
				<td>
					<input
						type="url"
						id="katalyst_member_twitter"
						name="katalyst_member_twitter"
						value="<?php echo esc_attr( $twitter ); ?>"
						class="regular-text"
						placeholder="https://x.com/username"
					>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="katalyst_member_career_summary"><?php esc_html_e( 'Career summary', 'custom-theme' ); ?></label>
				</th>
				<td>
					<textarea
						id="katalyst_member_career_summary"
						name="katalyst_member_career_summary"
						class="large-text"
						rows="3"
						placeholder="<?php esc_attr_e( 'Leave blank to auto-generate from experience entries.', 'custom-theme' ); ?>"
					><?php echo esc_textarea( (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_CAREER_SUMMARY, true ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Shown after the bio. If blank, a sentence is auto-generated from the Experience entries below.', 'custom-theme' ); ?></p>
				</td>
			</tr>
		</table>
		<p class="description" style="margin-top:0.5rem;">
			<?php esc_html_e( 'The member\'s full bio is written in the main editor above. The profile photo uses the Featured Image.', 'custom-theme' ); ?>
		</p>
		<?php
	}

	// -------------------------------------------------------------------------
	// Metabox 2 — Skills
	// -------------------------------------------------------------------------

	/**
	 * Render the Skills repeating-rows metabox.
	 */
	public static function render_skills_box( \WP_Post $post ): void {
		self::print_styles();

		$raw    = (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_SKILLS, true );
		$skills = json_decode( $raw, true );
		if ( ! is_array( $skills ) ) {
			$skills = array();
		}
		?>
		<div id="katalyst-skills-wrap">
			<?php foreach ( $skills as $i => $skill ) : ?>
			<div class="katalyst-meta-row">
				<button type="button" class="katalyst-meta-row__remove" aria-label="<?php esc_attr_e( 'Remove skill', 'custom-theme' ); ?>">&#215;</button>
				<div class="katalyst-meta-skill-row">
					<input
						type="text"
						name="katalyst_skills[<?php echo (int) $i; ?>][name]"
						value="<?php echo esc_attr( (string) ( $skill['name'] ?? '' ) ); ?>"
						placeholder="<?php esc_attr_e( 'Skill name', 'custom-theme' ); ?>"
					>
					<input
						type="color"
						name="katalyst_skills[<?php echo (int) $i; ?>][color]"
						value="<?php echo esc_attr( (string) ( $skill['color'] ?? '#3b82f6' ) ); ?>"
						title="<?php esc_attr_e( 'Tag colour', 'custom-theme' ); ?>"
					>
				</div>
			</div>
			<?php endforeach; ?>

			<!-- hidden template row — cloned by JS -->
			<div class="katalyst-meta-row katalyst-meta-hidden" id="katalyst-skill-template" aria-hidden="true">
				<button type="button" class="katalyst-meta-row__remove" tabindex="-1">&#215;</button>
				<div class="katalyst-meta-skill-row">
					<input type="text" name="katalyst_skills[__IDX__][name]" placeholder="<?php esc_attr_e( 'Skill name', 'custom-theme' ); ?>">
					<input type="color" name="katalyst_skills[__IDX__][color]" value="#3b82f6" title="<?php esc_attr_e( 'Tag colour', 'custom-theme' ); ?>">
				</div>
			</div>
		</div>

		<button type="button" id="katalyst-add-skill" class="button katalyst-meta-add-btn">
			<?php esc_html_e( '+ Add skill', 'custom-theme' ); ?>
		</button>

		<script>
		(function () {
			var wrap     = document.getElementById('katalyst-skills-wrap');
			var template = document.getElementById('katalyst-skill-template');
			var addBtn   = document.getElementById('katalyst-add-skill');
			var idx      = <?php echo count( $skills ); ?>;

			addBtn.addEventListener('click', function () {
				var clone = template.cloneNode(true);
				clone.id  = '';
				clone.classList.remove('katalyst-meta-hidden');
				clone.removeAttribute('aria-hidden');
				clone.innerHTML = clone.innerHTML.replace(/__IDX__/g, idx);
				clone.querySelectorAll('[tabindex="-1"]').forEach(function (el) {
					el.removeAttribute('tabindex');
				});
				wrap.insertBefore(clone, template);
				idx++;
			});

			wrap.addEventListener('click', function (e) {
				var btn = e.target.closest('.katalyst-meta-row__remove');
				if (btn) {
					btn.closest('.katalyst-meta-row').remove();
				}
			});
		}());
		</script>
		<?php
	}

	// -------------------------------------------------------------------------
	// Metabox 3 — Experience
	// -------------------------------------------------------------------------

	/**
	 * Render the Experience repeating-rows metabox.
	 */
	public static function render_experience_box( \WP_Post $post ): void {
		self::print_styles();

		$raw     = (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_EXPERIENCE, true );
		$entries = json_decode( $raw, true );
		if ( ! is_array( $entries ) ) {
			$entries = array();
		}

		$emp_types = array(
			'full-time'  => __( 'Full-time', 'custom-theme' ),
			'part-time'  => __( 'Part-time', 'custom-theme' ),
			'contract'   => __( 'Contract', 'custom-theme' ),
			'freelance'  => __( 'Freelance', 'custom-theme' ),
		);
		?>
		<div id="katalyst-experience-wrap">
			<?php foreach ( $entries as $i => $entry ) :
				$job_title       = (string) ( $entry['jobTitle'] ?? '' );
				$company         = (string) ( $entry['company'] ?? '' );
				$location        = (string) ( $entry['location'] ?? '' );
				$employment_type = (string) ( $entry['employmentType'] ?? 'full-time' );
				$start_date      = (string) ( $entry['startDate'] ?? '' );
				$end_date        = (string) ( $entry['endDate'] ?? '' );
				$is_current      = ! empty( $entry['isCurrent'] );
				$description     = (string) ( $entry['description'] ?? '' );
				$skills_used     = (string) ( $entry['skills'] ?? '' );
			?>
			<div class="katalyst-meta-row">
				<button type="button" class="katalyst-meta-row__remove" aria-label="<?php esc_attr_e( 'Remove entry', 'custom-theme' ); ?>">&#215;</button>
				<div class="katalyst-meta-row-grid">
					<div>
						<label><?php esc_html_e( 'Job title', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[<?php echo (int) $i; ?>][jobTitle]" value="<?php echo esc_attr( $job_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Lead Engineer', 'custom-theme' ); ?>">
					</div>
					<div>
						<label><?php esc_html_e( 'Company', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[<?php echo (int) $i; ?>][company]" value="<?php echo esc_attr( $company ); ?>" placeholder="<?php esc_attr_e( 'Company name', 'custom-theme' ); ?>">
					</div>
					<div>
						<label><?php esc_html_e( 'Location', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[<?php echo (int) $i; ?>][location]" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'e.g. Remote', 'custom-theme' ); ?>">
					</div>
					<div>
						<label><?php esc_html_e( 'Employment type', 'custom-theme' ); ?></label>
						<select name="katalyst_experience[<?php echo (int) $i; ?>][employmentType]">
							<?php foreach ( $emp_types as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $employment_type, $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label><?php esc_html_e( 'Start date (YYYY-MM)', 'custom-theme' ); ?></label>
						<input type="month" name="katalyst_experience[<?php echo (int) $i; ?>][startDate]" value="<?php echo esc_attr( $start_date ); ?>">
					</div>
					<div>
						<label><?php esc_html_e( 'End date (YYYY-MM)', 'custom-theme' ); ?></label>
						<input type="month" name="katalyst_experience[<?php echo (int) $i; ?>][endDate]" value="<?php echo esc_attr( $end_date ); ?>"<?php echo $is_current ? ' disabled' : ''; ?>>
					</div>
					<div>
						<label>
							<input type="checkbox" name="katalyst_experience[<?php echo (int) $i; ?>][isCurrent]" value="1"<?php checked( $is_current ); ?>>
							<?php esc_html_e( 'Current role', 'custom-theme' ); ?>
						</label>
					</div>
					<div class="katalyst-meta-full">
						<label><?php esc_html_e( 'Description', 'custom-theme' ); ?></label>
						<textarea name="katalyst_experience[<?php echo (int) $i; ?>][description]" rows="3"><?php echo esc_textarea( $description ); ?></textarea>
					</div>
					<div class="katalyst-meta-full">
						<label><?php esc_html_e( 'Skills / tools used (comma-separated)', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[<?php echo (int) $i; ?>][skills]" value="<?php echo esc_attr( $skills_used ); ?>" placeholder="<?php esc_attr_e( 'PHP, React, Docker', 'custom-theme' ); ?>">
					</div>
				</div>
			</div>
			<?php endforeach; ?>

			<!-- hidden template row — cloned by JS -->
			<div class="katalyst-meta-row katalyst-meta-hidden" id="katalyst-experience-template" aria-hidden="true">
				<button type="button" class="katalyst-meta-row__remove" tabindex="-1">&#215;</button>
				<div class="katalyst-meta-row-grid">
					<div>
						<label><?php esc_html_e( 'Job title', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[__IDX__][jobTitle]" placeholder="<?php esc_attr_e( 'e.g. Lead Engineer', 'custom-theme' ); ?>">
					</div>
					<div>
						<label><?php esc_html_e( 'Company', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[__IDX__][company]" placeholder="<?php esc_attr_e( 'Company name', 'custom-theme' ); ?>">
					</div>
					<div>
						<label><?php esc_html_e( 'Location', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[__IDX__][location]" placeholder="<?php esc_attr_e( 'e.g. Remote', 'custom-theme' ); ?>">
					</div>
					<div>
						<label><?php esc_html_e( 'Employment type', 'custom-theme' ); ?></label>
						<select name="katalyst_experience[__IDX__][employmentType]">
							<?php foreach ( $emp_types as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label><?php esc_html_e( 'Start date (YYYY-MM)', 'custom-theme' ); ?></label>
						<input type="month" name="katalyst_experience[__IDX__][startDate]">
					</div>
					<div>
						<label><?php esc_html_e( 'End date (YYYY-MM)', 'custom-theme' ); ?></label>
						<input type="month" name="katalyst_experience[__IDX__][endDate]">
					</div>
					<div>
						<label>
							<input type="checkbox" name="katalyst_experience[__IDX__][isCurrent]" value="1" tabindex="-1">
							<?php esc_html_e( 'Current role', 'custom-theme' ); ?>
						</label>
					</div>
					<div class="katalyst-meta-full">
						<label><?php esc_html_e( 'Description', 'custom-theme' ); ?></label>
						<textarea name="katalyst_experience[__IDX__][description]" rows="3"></textarea>
					</div>
					<div class="katalyst-meta-full">
						<label><?php esc_html_e( 'Skills / tools used (comma-separated)', 'custom-theme' ); ?></label>
						<input type="text" name="katalyst_experience[__IDX__][skills]" placeholder="<?php esc_attr_e( 'PHP, React, Docker', 'custom-theme' ); ?>">
					</div>
				</div>
			</div>
		</div>

		<button type="button" id="katalyst-add-experience" class="button katalyst-meta-add-btn">
			<?php esc_html_e( '+ Add experience', 'custom-theme' ); ?>
		</button>

		<script>
		(function () {
			var wrap     = document.getElementById('katalyst-experience-wrap');
			var template = document.getElementById('katalyst-experience-template');
			var addBtn   = document.getElementById('katalyst-add-experience');
			var idx      = <?php echo count( $entries ); ?>;

			addBtn.addEventListener('click', function () {
				var clone = template.cloneNode(true);
				clone.id  = '';
				clone.classList.remove('katalyst-meta-hidden');
				clone.removeAttribute('aria-hidden');
				clone.innerHTML = clone.innerHTML.replace(/__IDX__/g, idx);
				clone.querySelectorAll('[tabindex="-1"]').forEach(function (el) {
					el.removeAttribute('tabindex');
				});
				wrap.insertBefore(clone, template);
				idx++;
				// attach current-role toggle to the newly cloned row
				attachCurrentToggle(clone);
			});

			wrap.addEventListener('click', function (e) {
				var btn = e.target.closest('.katalyst-meta-row__remove');
				if (btn) {
					btn.closest('.katalyst-meta-row').remove();
				}
			});

			function attachCurrentToggle(row) {
				var cb      = row.querySelector('input[type="checkbox"]');
				var endDate = row.querySelector('input[type="month"][name*="[endDate]"]');
				if (!cb || !endDate) return;
				cb.addEventListener('change', function () {
					endDate.disabled = cb.checked;
					if (cb.checked) endDate.value = '';
				});
			}

			// Attach toggle to all existing rows on load
			wrap.querySelectorAll('.katalyst-meta-row:not(#katalyst-experience-template)').forEach(function (row) {
				attachCurrentToggle(row);
			});
		}());
		</script>
		<?php
	}

	// -------------------------------------------------------------------------
	// Save
	// -------------------------------------------------------------------------

	/**
	 * Save all metabox fields.
	 *
	 * @param int $post_id Post being saved.
	 */
	public static function save( int $post_id ): void {
		// Nonce check.
		if (
			! isset( $_POST[ self::NONCE_FIELD ] )
			|| ! wp_verify_nonce(
				sanitize_key( $_POST[ self::NONCE_FIELD ] ),
				self::NONCE_ACTION
			)
		) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// ── Profile fields ────────────────────────────────────────────────────

		if ( isset( $_POST['katalyst_member_role'] ) ) {
			update_post_meta(
				$post_id,
				Team_Member_Post_Type::META_ROLE,
				sanitize_text_field( wp_unslash( $_POST['katalyst_member_role'] ) )
			);
		}

		if ( isset( $_POST['katalyst_member_resume_url'] ) ) {
			update_post_meta(
				$post_id,
				Team_Member_Post_Type::META_RESUME_URL,
				esc_url_raw( wp_unslash( $_POST['katalyst_member_resume_url'] ) )
			);
		}

		if ( isset( $_POST['katalyst_member_github'] ) ) {
			update_post_meta(
				$post_id,
				Team_Member_Post_Type::META_GITHUB,
				esc_url_raw( wp_unslash( $_POST['katalyst_member_github'] ) )
			);
		}

		if ( isset( $_POST['katalyst_member_linkedin'] ) ) {
			update_post_meta(
				$post_id,
				Team_Member_Post_Type::META_LINKEDIN,
				esc_url_raw( wp_unslash( $_POST['katalyst_member_linkedin'] ) )
			);
		}

		if ( isset( $_POST['katalyst_member_twitter'] ) ) {
			update_post_meta(
				$post_id,
				Team_Member_Post_Type::META_TWITTER,
				esc_url_raw( wp_unslash( $_POST['katalyst_member_twitter'] ) )
			);
		}

		if ( isset( $_POST['katalyst_member_career_summary'] ) ) {
			update_post_meta(
				$post_id,
				Team_Member_Post_Type::META_CAREER_SUMMARY,
				sanitize_textarea_field( wp_unslash( $_POST['katalyst_member_career_summary'] ) )
			);
		}

		// ── Skills JSON ───────────────────────────────────────────────────────

		$skills_raw = isset( $_POST['katalyst_skills'] ) ? (array) wp_unslash( $_POST['katalyst_skills'] ) : array();
		$skills     = array();

		foreach ( $skills_raw as $skill ) {
			if ( ! is_array( $skill ) ) {
				continue;
			}
			$name  = sanitize_text_field( (string) ( $skill['name'] ?? '' ) );
			$color = sanitize_hex_color( (string) ( $skill['color'] ?? '' ) );

			if ( '' === $name ) {
				continue;
			}

			$skills[] = array(
				'name'  => $name,
				'color' => $color ?: '#3b82f6',
			);
		}

		update_post_meta(
			$post_id,
			Team_Member_Post_Type::META_SKILLS,
			wp_json_encode( $skills )
		);

		// ── Experience JSON ───────────────────────────────────────────────────

		$experience_raw = isset( $_POST['katalyst_experience'] ) ? (array) wp_unslash( $_POST['katalyst_experience'] ) : array();
		$experience     = array();

		foreach ( $experience_raw as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$job_title       = sanitize_text_field( (string) ( $entry['jobTitle'] ?? '' ) );
			$company         = sanitize_text_field( (string) ( $entry['company'] ?? '' ) );
			$location        = sanitize_text_field( (string) ( $entry['location'] ?? '' ) );
			$employment_type = (string) ( $entry['employmentType'] ?? '' );
			$start_date      = (string) ( $entry['startDate'] ?? '' );
			$end_date        = (string) ( $entry['endDate'] ?? '' );
			$is_current      = ! empty( $entry['isCurrent'] );
			$description     = sanitize_textarea_field( (string) ( $entry['description'] ?? '' ) );
			$skills_used     = sanitize_text_field( (string) ( $entry['skills'] ?? '' ) );

			// Skip empty rows.
			if ( '' === $job_title && '' === $company ) {
				continue;
			}

			// Validate employment type against allowed list.
			if ( ! in_array( $employment_type, self::EMPLOYMENT_TYPES, true ) ) {
				$employment_type = 'full-time';
			}

			// Validate date format YYYY-MM.
			if ( '' !== $start_date && ! preg_match( '/^\d{4}-\d{2}$/', $start_date ) ) {
				$start_date = '';
			}
			if ( '' !== $end_date && ! preg_match( '/^\d{4}-\d{2}$/', $end_date ) ) {
				$end_date = '';
			}

			// End date must be empty when current.
			if ( $is_current ) {
				$end_date = '';
			}

			$experience[] = array(
				'jobTitle'       => $job_title,
				'company'        => $company,
				'location'       => $location,
				'employmentType' => $employment_type,
				'startDate'      => $start_date,
				'endDate'        => $end_date,
				'isCurrent'      => $is_current,
				'description'    => $description,
				'skills'         => $skills_used,
			);
		}

		update_post_meta(
			$post_id,
			Team_Member_Post_Type::META_EXPERIENCE,
			wp_json_encode( $experience )
		);

		// ── Projects ────────────────────────────────────────────────────────
		$projects    = array();
		$raw_projects = isset( $_POST['katalyst_projects'] ) && is_array( $_POST['katalyst_projects'] )
			? $_POST['katalyst_projects']
			: array();

		foreach ( $raw_projects as $entry ) {
			$project_id = absint( $entry['projectId'] ?? 0 );
			$role       = sanitize_text_field( wp_unslash( $entry['role'] ?? '' ) );

			if ( $project_id <= 0 ) {
				continue;
			}

			$projects[] = array(
				'projectId' => $project_id,
				'role'      => $role,
			);
		}

		update_post_meta(
			$post_id,
			Team_Member_Post_Type::META_PROJECTS,
			wp_json_encode( $projects )
		);
	}

	/**
	 * Render the Projects metabox.
	 */
	public static function render_projects_box( \WP_Post $post ): void {
		self::print_styles();

		$saved = json_decode( (string) get_post_meta( $post->ID, Team_Member_Post_Type::META_PROJECTS, true ), true ) ?: array();

		// Fetch all published projects for the dropdown.
		$all_projects = get_posts( array(
			'post_type'      => 'katalyst_project',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		) );
		?>
		<p class="description" style="margin-bottom:1rem;">
			<?php esc_html_e( 'Select projects this member was involved in and describe their role on each.', 'custom-theme' ); ?>
		</p>

		<div id="katalyst-projects-rows">
			<?php foreach ( $saved as $i => $entry ) :
				$pid  = (int) ( $entry['projectId'] ?? 0 );
				$role = (string) ( $entry['role'] ?? '' );
			?>
			<div class="katalyst-meta-row" style="display:grid;grid-template-columns:1fr 1fr auto;gap:0.75rem;align-items:start;padding:1rem;border:1px solid #ddd;margin-bottom:0.75rem;border-radius:4px;">
				<div>
					<label style="display:block;font-weight:600;margin-bottom:0.3rem;"><?php esc_html_e( 'Project', 'custom-theme' ); ?></label>
					<select name="katalyst_projects[<?php echo $i; ?>][projectId]" style="width:100%;">
						<option value=""><?php esc_html_e( '— Select project —', 'custom-theme' ); ?></option>
						<?php foreach ( $all_projects as $project ) : ?>
							<option value="<?php echo esc_attr( $project->ID ); ?>" <?php selected( $pid, $project->ID ); ?>>
								<?php echo esc_html( $project->post_title ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label style="display:block;font-weight:600;margin-bottom:0.3rem;"><?php esc_html_e( 'Role on project', 'custom-theme' ); ?></label>
					<input
						type="text"
						name="katalyst_projects[<?php echo $i; ?>][role]"
						value="<?php echo esc_attr( $role ); ?>"
						placeholder="<?php esc_attr_e( 'e.g. Lead Developer', 'custom-theme' ); ?>"
						style="width:100%;"
					>
				</div>
				<div style="padding-top:1.6rem;">
					<button type="button" class="button katalyst-remove-project" style="color:#b32d2e;"><?php esc_html_e( 'Remove', 'custom-theme' ); ?></button>
				</div>
			</div>
			<?php endforeach; ?>
		</div>

		<!-- Hidden template row -->
		<div id="katalyst-project-template" style="display:none;">
			<div class="katalyst-meta-row" style="display:grid;grid-template-columns:1fr 1fr auto;gap:0.75rem;align-items:start;padding:1rem;border:1px solid #ddd;margin-bottom:0.75rem;border-radius:4px;">
				<div>
					<label style="display:block;font-weight:600;margin-bottom:0.3rem;"><?php esc_html_e( 'Project', 'custom-theme' ); ?></label>
					<select name="__PROJECTS__[projectId]" style="width:100%;">
						<option value=""><?php esc_html_e( '— Select project —', 'custom-theme' ); ?></option>
						<?php foreach ( $all_projects as $project ) : ?>
							<option value="<?php echo esc_attr( $project->ID ); ?>"><?php echo esc_html( $project->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label style="display:block;font-weight:600;margin-bottom:0.3rem;"><?php esc_html_e( 'Role on project', 'custom-theme' ); ?></label>
					<input
						type="text"
						name="__PROJECTS__[role]"
						value=""
						placeholder="<?php esc_attr_e( 'e.g. Lead Developer', 'custom-theme' ); ?>"
						style="width:100%;"
					>
				</div>
				<div style="padding-top:1.6rem;">
					<button type="button" class="button katalyst-remove-project" style="color:#b32d2e;"><?php esc_html_e( 'Remove', 'custom-theme' ); ?></button>
				</div>
			</div>
		</div>

		<button type="button" id="katalyst-add-project" class="button button-secondary" style="margin-top:0.5rem;">
			<?php esc_html_e( '+ Add project', 'custom-theme' ); ?>
		</button>

		<script>
		(function() {
			var container = document.getElementById('katalyst-projects-rows');
			var template  = document.getElementById('katalyst-project-template');
			var addBtn    = document.getElementById('katalyst-add-project');
			var index     = <?php echo count( $saved ); ?>;

			addBtn.addEventListener('click', function() {
				var html = template.innerHTML.replace(/__PROJECTS__/g, 'katalyst_projects[' + index + ']');
				var div  = document.createElement('div');
				div.innerHTML = html;
				container.appendChild(div.firstElementChild);
				index++;
			});

			container.addEventListener('click', function(e) {
				if (e.target.classList.contains('katalyst-remove-project')) {
					e.target.closest('.katalyst-meta-row').remove();
				}
			});
		})();
		</script>
		<?php
	}
}
