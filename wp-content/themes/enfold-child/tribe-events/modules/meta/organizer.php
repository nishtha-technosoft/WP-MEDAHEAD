<?php
/**
 * @src /enfold-child/tribe-events/modules/meta/organizer.php
 * Single Event Meta (Organizer) Template
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe-events/modules/meta/organizer.php
 *
 * @package TribeEventsCalendar
 * @version 4.4
 */

$organizer_ids = tribe_get_organizer_ids();
$multiple = count( $organizer_ids ) > 1;

$phone = tribe_get_organizer_phone();
$email = tribe_get_organizer_email();
$website = tribe_get_organizer_website_link();

$organizer_label = tribe_get_organizer_label(! $multiple);
$organizer_label = 	__( $organizer_label, 'the-events-calendar' );
?>

<div class="tribe-events-meta-group tribe-events-meta-group-organizer">
	<dl>
        <dt class="tribe-events-single-section-title"><?php esc_html_e( $organizer_label, 'the-events-calendar' ) ?>: </dt>
		<?php
		do_action( 'tribe_events_single_meta_organizer_section_start' );

		foreach ( $organizer_ids as $organizer ) {
			if ( ! $organizer ) {
				continue;
			}
            // <dt style="display:none;"> // This element is just to make sure we have a valid HTML ></dt>
			?>
			<dd class="tribe-organizer">
				<?php
					echo (tribe_get_organizer( $organizer));
                    // echo tribe_get_organizer_link( $organizer );
                    ?>
			</dd>
			<?php
		}

		if ( ! $multiple ) { // only show organizer details if there is one
			/* if ( ! empty( $phone ) ) {
				?>
				<dt>
					<?php esc_html_e( 'Phone:', 'the-events-calendar' ) ?>
				</dt>
				<dd class="tribe-organizer-tel">
					<?php echo esc_html( $phone ); ?>
				</dd>
				<?php
			}//end if
			*/

	/*		if ( ! empty( $email ) ) {
				?>
				<dt>
					<?php esc_html_e( 'Email:', 'the-events-calendar' ) ?>
				</dt>
				<dd class="tribe-organizer-email">
					<?php echo esc_html( $email ); ?>
				</dd>
				<?php
			}//end if
*/
			/*if ( ! empty( $website ) ) {
				?>
				<dt>
					<?php esc_html_e( 'Website:', 'the-events-calendar' ) ?>
				</dt>
				<dd class="tribe-organizer-url">
					<?php echo $website; ?>
				</dd>
				<?php
			}//end if */
		}//end if

        // Event Categories
       /* echo tribe_get_event_categories(
            get_the_id(),
            [
                'before'       => '',
                'sep'          => ', ',
                'after'        => '',
                'label'        => null, // An appropriate plural/singular label will be provided
                'label_before' => '<dt class="tribe-events-event-categories-label">',
                'label_after'  => '</dt>',
                'wrap_before'  => '<dd class="tribe-events-event-categories">',
                'wrap_after'   => '</dd>',
            ]
        ); */

		do_action( 'tribe_events_single_meta_organizer_section_end' );
		?>
	</dl>
</div>
