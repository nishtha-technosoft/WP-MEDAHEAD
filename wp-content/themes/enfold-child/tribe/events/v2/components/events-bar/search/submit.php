<?php
	/**
	 * View: Events Bar Search Submit Input
	 *
	 * Override this template in your own theme by creating a file at:
	 * [your-theme]/tribe/events/v2/components/events-bar/search/submit.php
	 *
	 * See more documentation about our views templating system.
	 *
	 * @link http://evnt.is/1aiy
	 *
	 * @version 4.9.10
	 *
	 */
	$_events_label = tribe_get_event_label_plural();
	$events_label_translated = __($_events_label, 'tribe-events-calendar-pro');
?>
<button
	class="tribe-common-c-btn tribe-events-c-search__button"
	type="submit"
	name="submit-bar"
>
	<?php printf( esc_html__( 'Find %s', 'the-events-calendar' ), $events_label_translated ); ?>
</button>
