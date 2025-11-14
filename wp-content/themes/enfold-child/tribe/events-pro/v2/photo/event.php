<?php
	/**
	 * View: Photo Event
     *
     * tribe\events-pro\v2\photo\event.php
	 *
	 * Override this template in your own theme by creating a file at:
	 * [your-theme]/tribe/events-pro/v2/photo/event.php
	 *
	 * See more documentation about our views templating system.
	 *
	 * @link https://evnt.is/1aiy
	 *
	 * @version 5.0.0
	 *
	 * @var WP_Post $event The event post object with properties added by the `tribe_get_event` function.
	 * @var string $placeholder_url The url for the placeholder image if a featured image does not exist.
	 *
	 * @see tribe_get_event() For the format of the event object.
	 */

	$classes = get_post_class( [ 'tribe-common-g-col', 'tribe-events-pro-photo__event' ], $event->ID );

	if ( ! empty( $event->featured ) ) {
		$classes[] = 'tribe-events-pro-photo__event--featured';
	}

    // Excerpt from Event
	if ( has_excerpt( $event->ID ) )
	{
		$event_excerpt = get_the_excerpt( $event->ID );
		//echo ('<div class="tribe-events-pro-photo__event-excerpt">' . $event_excerpt . '</div>');
	}

	// Check if event is in a Series
	// $event_id = get_the_ID();
	$series_title = '';
    $event_is_in_series = false;
	if ( !empty( $series ) )
	{
        // This is an Event in an Event Series CPT Context
        if ( $series->is_series ) {
	        // echo ( '$series->current_id: ' . $series->current_id .'<br />');
            // Replace Event Title with the Series Title
	        $series_title = $series->post_title;
	        $event_is_in_series = true;
	       	if ( has_excerpt( $series->ID ) ) {
		        $event_excerpt = get_the_excerpt($series->ID);
	        }
	        // $series_id = $series->ID;
	        // echo ( '$series_id: ' . $series_id .'<br />');
	        /*echo ('<pre>series data found: <br />>');
	        print_r ($series );
	        echo ('</pre>');*/
        }
	} else 
	{
		// $series = new stdClass();
	}
   // echo ('<pre>tribe/events-pro/v2/photo/event.php</pre>')
?>
<article <?php tribe_classes( $classes ) ?>>
    <div class="tribe-events-photo-event-wrap">
		<?php
            $this->template( 'photo/event/featured-image', [ 'event' => $event, 'series' => $series] );
            ?>
        <div class="tribe-events-pro-photo__event-details-wrapper">
            <div class="tribe-events-pro-photo__event-details">
				<?php
					/* if ( ! empty( $series_title ) ) {
						echo ('<h6 class="tribe-common-h6">' . $series_title . '</h6>');
					} */
					$this->template( 'photo/event/title', [ 'event' => $event, 'series' => $series] );
                    /// $this->template( 'photo/event/title', [ 'event' => $event ] );
					// $this->template('photo/event/date-tag', ['event' => $event]);
                    if ( !empty( $series->daterange))
                    {
                         echo ($series->daterange);
                    } else
                    {
					    $this->template( 'photo/event/date-time', [ 'event' => $event ] );
                    }
                    if ( !$event_is_in_series )
                    {
					    $this->template( 'photo/event/cost', [ 'event' => $event ] );
                    }
                    // Event has Excerpt
					if ( !empty( $event_excerpt) )
					{
						echo ('<div class="tribe-events-pro-photo__event-excerpt">' . $event_excerpt . '</div>');
					}
				?>
            </div>
        </div>
    </div>
</article>
<?php