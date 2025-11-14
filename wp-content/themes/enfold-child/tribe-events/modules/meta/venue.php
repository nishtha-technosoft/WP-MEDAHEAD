<?php
/**
 * Single Event Meta (Venue) Template
 *
 * @src /enfold-child/tribe-events/modules/meta/venue.php
 * @author fnsch PROMAN
 * @desc  Handles Venue Details for a single Event
 * @since
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe-events/modules/meta/venue.php
 *
 * @package TribeEventsCalendar
 * @changes
 */

if ( ! tribe_get_venue_id() ) {
	return;
}

$transl = tribe_get_venue_label_singular();
$transl = 	__( $transl, 'the-events-calendar' );

$phone   = tribe_get_phone();
$website = tribe_get_venue_website_link();


?>
<div class="tribe-events-meta-group tribe-events-meta-group-venue">
	<dl>
        <dt class="tribe-events-single-section-title"><?php esc_html_e( $transl, 'the-events-calendar' ) ?>:</dt>
		<?php do_action( 'tribe_events_single_meta_venue_section_start' ) ?>
		<dd class="tribe-venue">
            <?php
                // Remove Link to Venue
	            $venue_id = tribe_get_venue_id( );
	            $venue    = ( $venue_id > 0 ) ? esc_html( get_the_title( $venue_id ) ) : null;
                echo ( $venue );
                // echo tribe_get_venue();
            ?>
        </dd>
		<?php if ( tribe_address_exists() ) : ?>
			<dd class="tribe-venue-location">
				<address class="tribe-events-address">
					<?php echo tribe_get_full_address(); ?>

					<?php if ( tribe_show_google_map_link() ) : ?>
						<?php echo tribe_get_map_link_html(); ?>
					<?php endif; ?>
				</address>
			</dd>
		<?php endif; ?>

		<?php if ( ! empty( $phone ) ): ?>
			<dt> <?php esc_html_e( 'Phone:', 'the-events-calendar' ) ?> </dt>
			<dd class="tribe-venue-tel"> <?php echo $phone ?> </dd>
		<?php endif ?>

		<?php if ( ! empty( $website ) ): ?>
			<dt> <?php esc_html_e( 'Website:', 'the-events-calendar' ) ?> </dt>
			<dd class="url"> <?php echo $website ?> </dd>
		<?php endif ?>


		<?php do_action( 'tribe_events_single_meta_venue_section_end' ) ?>
	</dl>
</div>
