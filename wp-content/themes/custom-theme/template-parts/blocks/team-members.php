<?php
/**
 * Live team member arch-card grid.
 *
 * Always queries the database so changes to featured images, roles and names
 * are reflected immediately without re-running the page migration.
 *
 * @package CustomTheme
 */

$members = \Katalyst\Team\Team_Member_Post_Type::get_members();

$dummy_photos = array(
	'https://picsum.photos/seed/member1/400/600',
	'https://picsum.photos/seed/member2/400/600',
	'https://picsum.photos/seed/member3/400/600',
	'https://picsum.photos/seed/member4/400/600',
	'https://picsum.photos/seed/member5/400/600',
	'https://picsum.photos/seed/member6/400/600',
);

if ( ! $members ) {
	return;
}
?>
<section class="katalyst-team-arch-section" id="members" aria-label="<?php esc_attr_e( 'Team members', 'custom-theme' ); ?>">
	<div class="katalyst-team-arch-row">
		<?php foreach ( $members as $index => $member ) :
			$role      = (string) get_post_meta( $member->ID, '_katalyst_member_role', true );
			$has_photo = has_post_thumbnail( $member->ID );
			$photo_url = $has_photo
				? get_the_post_thumbnail_url( $member->ID, 'large' )
				: ( $dummy_photos[ $index % count( $dummy_photos ) ] ?? '' );
			$initial   = mb_strtoupper( mb_substr( $member->post_title, 0, 1 ) );
		?>
		<a class="katalyst-team-arch-card katalyst-block-reveal" href="<?php echo esc_url( get_permalink( $member->ID ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'View %s\'s profile', 'custom-theme' ), $member->post_title ) ); ?>">
			<div class="katalyst-team-arch-card__info">
				<h3><?php echo esc_html( $member->post_title ); ?></h3>
				<?php if ( $role ) : ?>
				<p><?php echo esc_html( $role ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $photo_url ) : ?>
			<div class="katalyst-team-arch-card__photo">
				<img
					src="<?php echo esc_url( $photo_url ); ?>"
					alt="<?php echo esc_attr( $member->post_title ); ?>"
					loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>"
					width="400"
					height="600"
				>
			</div>
			<?php else : ?>
			<div class="katalyst-team-arch-card__initial" aria-hidden="true"><?php echo esc_html( $initial ); ?></div>
			<?php endif; ?>
		</a>
		<?php endforeach; ?>
	</div>
</section>
