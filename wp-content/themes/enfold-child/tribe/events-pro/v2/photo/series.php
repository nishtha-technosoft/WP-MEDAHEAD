<?php
	/**
	 * View: Photo Event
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

	// Check if event is in a Series
	$event_id = get_the_ID();
	$series_title = '';
	if ( ! empty( $series ) )
	{

		$series_title = $series->post_title;
		$series_ID = $series->ID;
		//echo ('<pre>series data found: <br />>');
		//print_r ($series );
		//echo ('</pre>');
	}
?>
<article <?php tribe_classes( $classes ) ?>>
	<div class="tribe-events-photo-event-wrap">
		<?php $this->template( 'photo/event/featured-image', [ 'event' => $event ] ); ?>
		<div class="tribe-events-pro-photo__event-details-wrapper">
			<?php
				// $this->template( 'photo/event/date-tag', [ 'event' => $event ] );
			?>
			<div class="tribe-events-pro-photo__event-details">
				<?php
					// Echo the Title of the Series if not a Event Series Post
					if ( ! empty( $series_title ) ) {
						echo ('<h4>' . $series_title . '</h4>');
					}
					$this->template( 'photo/event/title', [ 'event' => $event ] );
					$this->template( 'photo/event/date-time', [ 'event' => $event ] );
					$this->template( 'photo/event/cost', [ 'event' => $event ] );
				?>
			</div>
		</div>
	</div>
</article>
