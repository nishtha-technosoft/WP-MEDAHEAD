<?php
	/**
	 * View: Photo View Nav Previous Button
	 *
	 * Override this template in your own theme by creating a file at:
	 * [your-theme]/tribe/events-pro/v2/photo/nav/prev.php
	 *
	 * See more documentation about our views templating system.
	 *
	 * @link https://evnt.is/1aiy
	 *
	 * @var string $link The URL to the previous page, if any, or an empty string.
	 *
	 * @version 5.2.0
	 *
	 */

	// $event_label = tribe_get_event_label_plural();
	// $event_label_translated = __($event_label, 'tribe-events-calendar-pro');
	$event_label_translated = esc_html_x( 'Trainings', 'Label for the Events, customized for the Navigation', 'medahead' );
?>
<li class="tribe-events-c-nav__list-item tribe-events-c-nav__list-item--prev">
    <a
            href="<?php echo esc_url( $link ); ?>"
            rel="prev"
            class="tribe-events-c-nav__prev tribe-common-b2 tribe-common-b1--min-medium"
            data-js="tribe-events-view-link"
            aria-label="<?php echo esc_attr( sprintf( __( 'Previous %1$s', 'tribe-events-calendar-pro' ), $event_label_translated ) ); ?>"
            title="<?php echo esc_attr( sprintf( __( 'Previous %1$s', 'tribe-events-calendar-pro' ), $event_label_translated)  ); ?>"
    >
		<?php $this->template( 'components/icons/caret-left', [ 'classes' => [ 'tribe-events-c-nav__prev-icon-svg' ] ] ); ?>
        <span class="tribe-events-c-nav__prev-label">
			<?php
				$events_label = '<span class="tribe-events-c-nav__prev-label-plural tribe-common-a11y-visual-hide">' . $event_label_translated . '</span>';
				echo wp_kses(
				/* translators: %s: Event (plural or singular). */
					sprintf( __( 'Previous %1$s', 'tribe-events-calendar-pro' ), $events_label ),
					[ 'span' => [ 'class' => [] ] ]
				);
			?>
		</span>
    </a>
</li>
