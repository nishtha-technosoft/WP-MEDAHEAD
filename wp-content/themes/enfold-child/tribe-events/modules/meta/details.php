<?php
	/**
	 * Single Event Meta (Details) Template
	 * tribe-events/modules/meta/details.php
	 *
	 * Override this template in your own theme by creating a file at:
	 * [your-theme]/tribe-events/modules/meta/details.php
	 * @link http://evnt.is/1aiy
	 * @package TribeEventsCalendar
	 * @version 4.6.19
	 * @changes
	 *      2025-02-06 Added Break divs in Details, so Elements can display in a row and seperate nicely
	 */


	$event_id             = Tribe__Main::post_id_helper();
	$time_format          = get_option( 'time_format', Tribe__Date_Utils::TIMEFORMAT );
	$time_range_separator = tribe_get_option( 'timeRangeSeparator', ' - ' );
	$show_time_zone       = tribe_get_option( 'tribe_events_timezones_show_zone', false );
	$local_start_time     = tribe_get_start_date( $event_id, true, Tribe__Date_Utils::DBDATETIMEFORMAT );
	$time_zone_label      = Tribe__Events__Timezones::is_mode( 'site' ) ? Tribe__Events__Timezones::wp_timezone_abbr( $local_start_time ) : Tribe__Events__Timezones::get_event_timezone_abbr( $event_id );

    $current_locale = get_locale();
	$start_datetime = tribe_get_start_date();
	$start_date = tribe_get_start_date( null, false, 'd. F Y');
    $end_date = tribe_get_end_date( null, false, 'd. F Y');
    // echo ( $local_start_time );

	// Create a DateTime object from the timestamp string
	$dateObject_Start = new DateTime($local_start_time);
	// Format the DateTime object to get the full month name ('F')
	$start_date_full = $dateObject_Start->format('d. F Y');
        $start_minutes = (int)$dateObject_Start->format('i'); // Get minutes (00-59)
	$start_time =  $start_time_full = tribe_get_start_date( null, false, $time_format );

	$start_time = tribe_get_start_date( null, false, $time_format );
    // Timestamps
	$start_ts = tribe_get_start_date( null, false, 'd-m-Y'); //  Tribe__Date_Utils::DBDATEFORMAT
	$end_ts = tribe_get_end_date( null, false, Tribe__Date_Utils::DBDATEFORMAT );

	$end_datetime = tribe_get_end_date( $event_id, true, Tribe__Date_Utils::DBDATETIMEFORMAT  );
	// Create a DateTime object from the timestamp string
	$dateObject_End = new DateTime($end_datetime);
	// Format the DateTime object to get the full month name ('F')
	$end_date_full = $dateObject_Start->format('d. F Y');

	$end_date = tribe_get_display_end_date( null, false, 'd. F Y');
	$end_time = $end_time_full = tribe_get_end_date( null, false, $time_format );
	    $end_minutes = (int)$dateObject_End->format('i'); // Get minutes (00-59)

	if ( $current_locale != 'en'|| $current_locale != 'en_US')
	{
		$start_date_full = $start_date;
		$end_date_full = $end_date;
		$start_time_full  .= ' ' . esc_html__( "o'clock", 'medahead' );
		$end_time_full  .= ' ' . esc_html__( "o'clock", 'medahead' );
	} else {
		if ($start_minutes === 0 ){
			$start_time_full .= ' ' . esc_html__( "o'clock", 'medahead' );
		}
		if ($end_minutes === 0 ){
			$end_time_full  .= ' ' . esc_html__( "o'clock", 'medahead' );
		}
	}
	$time_formatted = null;
	if ( $start_time == $end_time ) {
		$time_formatted = esc_html( $start_time_full );
	} else {
		$time_formatted = esc_html( $start_time . $time_range_separator . $end_time_full );
	}

	/**
	 * Returns a formatted time for a single event
	 *
	 * @var string Formatted time string
	 * @var int Event post id
	 */
	$time_formatted = apply_filters( 'tribe_events_single_event_time_formatted', $time_formatted, $event_id );

	/**
	 * Returns the title of the "Time" section of event details
	 *
	 * @var string Time title
	 * @var int Event post id
	 */
	$time_title = apply_filters( 'tribe_events_single_event_time_title', __( 'Time:', 'medahead' ), $event_id );


	$cost    = tribe_get_formatted_cost();
	$website = tribe_get_event_website_link( $event_id );
	$website_title = tribe_events_get_event_website_title();
	//echo ('<pre>tribe-events/modules/meta/details.php v.0.0.1</pre>');
?>
    <div class="tribe-events-meta-group tribe-events-meta-group-details">
		<?php // echo ('<h2 class="tribe-events-single-section-title">'. esc_html_e( 'Details', 'the-events-calendar' ) .'</h2>'); ?>
        <dl>
			<?php
				do_action( 'tribe_events_single_meta_details_section_start' );
				// All day (multiday) events
				if ( tribe_event_is_all_day() && tribe_event_is_multiday() ) :
					?>
                    <dt class="tribe-events-start-date-label"> <?php esc_html_e( 'Start', 'the-events-calendar' ); ?>: </dt>
                    <dd>
                        <abbr class="tribe-events-abbr tribe-events-start-date published dtstart" title="<?php echo esc_attr( $start_ts ); ?>"> <?php echo esc_html( $start_date_full ); ?> </abbr>
                    </dd>
                    <dt class="tribe-events-end-date-label"> <?php esc_html_e( 'Ends', 'the-events-calendar' ); ?>: </dt>
                    <dd>
                        <abbr class="tribe-events-abbr tribe-events-end-date dtend" title="<?php echo esc_attr( $end_ts ); ?>"> <?php echo esc_html( $end_date_full ); ?> </abbr>
                    </dd>

				<?php
				// All day (single day) events
                elseif ( tribe_event_is_all_day() ):
					?>
                    <dt class="tribe-events-start-date-label"> <?php esc_html_e( 'Date:', 'medahead' ); ?> </dt>
                    <dd>
                        <abbr class="tribe-events-abbr tribe-events-start-date published dtstart" title="<?php echo esc_attr( $start_ts ); ?>"> <?php echo esc_html( $start_date_full ); ?> </abbr>
                    </dd>

				<?php
				// Multiday events
                elseif ( tribe_event_is_multiday() ) :
					?>
                    <dt class="tribe-events-start-datetime-label"> <?php esc_html_e( 'Start', 'the-events-calendar' ); ?>: </dt>
                    <dd>
                        <abbr class="tribe-events-abbr tribe-events-start-datetime updated published dtstart" title="<?php echo esc_attr( $start_ts ); ?>">
							<?php echo esc_html( $start_date_full . ' ' . $start_time_full);?>
							</abbr>
						<?php if ( $show_time_zone ) : ?>
                            <span class="tribe-events-abbr tribe-events-time-zone published "><?php echo esc_html( $time_zone_label ); ?></span>
						<?php endif; ?>
                    </dd>

                    <dt class="tribe-events-end-datetime-label"> <?php esc_html_e( 'Ends', 'the-events-calendar' ); ?>: </dt>
                    <dd>
                        <abbr class="tribe-events-abbr tribe-events-end-datetime dtend" title="<?php echo esc_attr( $end_ts ); ?>">
							<?php
								//  echo esc_html( $end_datetime );
								echo esc_html($end_date_full. ' ' .$end_time_full);
							?>  
                        </abbr>
						<?php if ( $show_time_zone ) : ?>
                            <span class="tribe-events-abbr tribe-events-time-zone published "><?php echo esc_html( $time_zone_label ); ?></span>
						<?php endif; ?>
                    </dd>

				<?php
				// Single day events
				else :
					?>
                    <dt class="tribe-events-start-date-label"> <?php esc_html_e( 'Date:', 'medahead' ); ?> </dt>
                    <dd>
                        <abbr class="tribe-events-abbr tribe-events-start-date published dtstart" title="<?php echo esc_attr( $start_ts ); ?>">
                            <?php
	                             esc_html_e ( $start_date_full );
                                ?>
                        </abbr>
                    </dd>
                    <dt class="tribe-events-start-time-label"> <?php echo esc_html( $time_title ); ?> </dt>
                    <dd>
                        <div class="tribe-events-abbr tribe-events-start-time published dtstart" title="<?php echo esc_attr( $end_ts ); ?>">
							<?php echo $time_formatted; ?>
							<?php if ( $show_time_zone ) : ?>
                                <span class="tribe-events-abbr tribe-events-time-zone published "><?php echo esc_html( $time_zone_label ); ?></span>
							<?php endif; ?>
                        </div>
                    </dd>		<?php
				endif;
				/**
				 * Included an action where we inject Series information about the event.
				 *
				 * @since 6.0.0
				 */
				do_action( 'tribe_events_single_meta_details_section_after_datetime' );

				// Event Cost
				if ( ! empty( $cost ) ) : ?>

                    <dt class="tribe-events-event-cost-label"> <?php esc_html_e( 'Cost:', 'medahead' ); ?> </dt>
                    <dd class="tribe-events-event-cost"> <?php echo esc_html( $cost ); ?> </dd>
				<?php endif;

				/* Remove Tags
				 Translators: %s: Event (singular)
				tribe_meta_event_archive_tags(
					sprintf(
						esc_html__( '%s Tags:', 'the-events-calendar' ),
						tribe_get_event_label_singular()
					),
					', ',
					true
				); */

				// Event Website
				if ( ! empty( $website ) ) : ?>
					<?php if ( ! empty( $website_title ) ): ?>
                        <dt class="tribe-events-event-url-label"> <?php echo esc_html( $website_title ); ?> </dt>
					<?php endif; ?>
                    <dd class="tribe-events-event-url"> <?php echo $website; ?> </dd>
				<?php endif ?>

			<?php do_action( 'tribe_events_single_meta_details_section_end' ); ?>
        </dl>
    </div>
<?php
	// Additional Fields

	$fields      = tribe_get_custom_fields( get_the_ID() );
	$boolean_do_output = true;
	if ( ! isset( $fields ) || empty( $fields ) || ! is_array( $fields ) ) {
		$boolean_do_output = false;
	}
	if ( $boolean_do_output)
	{
		?>
        <div class="tribe-events-meta-group tribe-events-meta-group-other">
            <h2 class="tribe-events-single-section-title"><?php esc_html_e( 'Other', 'avia_framework' ) ?></h2>
            <dl>
				<?php
					// Save the Names for Translations
					// $_title_event_type =  __( 'Event Type', 'medahead' ); // Deprecated
					// $_title_event_typ =  __( 'Event Typ', 'medahead' ); // Deprecated
					$_title_dfp_points  =  __( 'DFP Punkte ', 'medahead' );

					foreach ( $fields as $name => $value )
					{
						/* if ( $name == 'Event Type')
						{
							$name = 'Event Typ';
						} */
						// Remove Heading for the custom "Textfeld"
						if ( $name != 'Textfeld') {
							echo('<dt>' . esc_html__($name, 'medahead') . ': </dt>');
						} else
						{
							echo('<dt> </dt>');
						}
						?>
                        <dd class="tribe-meta-value">
							<?php
								// This can hold HTML. The values are cleansed upstream
								echo $value;
							?>
                        </dd>
					<?php } ?>
            </dl>
        </div>
		<?php
	}