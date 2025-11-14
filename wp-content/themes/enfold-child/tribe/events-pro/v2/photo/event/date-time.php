<?php
	/**
	 * View: Photo View - Single Event Date Time
	 *
	 * Override this template in your own theme by creating a file at:
	 * [your-theme]/tribe/events-pro/v2/photo/event/date-time.php
	 *
	 * See more documentation about our views templating system.
	 *
	 * @link https://evnt.is/1aiy
	 *
	 * @since 5.0.0
	 * @since 5.1.1 Moved icons out to separate templates.
	 * @since 5.9.1
	 *
	 * @var WP_Post $event The event post object with properties added by the `tribe_get_event` function.
	 * @var obj     $date_formats Object containing the date formats.
	 *
	 * @see tribe_get_event() For the format of the event object.
	 *
	 * @version 5.9.1
	 */

	$time_format = tribe_get_time_format();
	$display_end_date = $event->dates->start_display->format( 'H:i' ) !== $event->dates->end_display->format( 'H:i' );
	// echo ('<pre>/tribe/events-pro/v2/photo/event/date-time.php</pre>');
?>
<?php
	use Tribe__Date_Utils as Dates;


	$display_date = empty( $is_past ) && ! empty( $request_date )
		? max( $event->dates->start_display, $request_date )
		: $event->dates->start_display;

	$event_month     = $display_date->format_i18n( 'F' );
	$event_year     = $display_date->format_i18n( 'Y' );
	$event_day_num   = $display_date->format_i18n( 'j' );
	$event_date_attr = $display_date->format( Dates::DBDATEFORMAT );

    ?>
    <div class="tribe-events-pro-photo__event-date-date-wrapper">
    <?php
	if ( !$event->multiday )
    {
        ?>        
        <div class="tribe-events-pro-photo__event-date-date-tag">
            <time class="tribe-events-pro-photo__event-date-date-tag-datetime" datetime="<?php echo esc_attr( $event_date_attr ); ?>">
                 <span class="tribe-events-pro-photo__date-date-tag-daynum">
                    <?php echo esc_html( $event_day_num ); ?>.
                </span>
                <span class="tribe-events-pro-photo__date-date-tag-month">
                    <?php echo esc_html( $event_month ); ?>
                </span>
                <span class="tribe-events-pro-photo__date-date-tag-year">
                    <?php echo esc_html( $event_year ); ?>
                </span>
            </time>
        </div>
    <?php
    } else
	{
		echo $event->schedule_details->value();
    }
    ?>
    </div>

<div class="tribe-events-pro-photo__event-datetime tribe-common-b2">
	<?php $this->template( 'photo/event/date-time/featured' ); ?>
	<?php if ( $event->multiday ) : ?>
		<?php
		// echo $event->schedule_details->value();
		?>
	<?php elseif ( $event->all_day ) : ?>
		<time datetime="<?php echo esc_attr( $event->dates->start_display->format( 'Y-m-d' ) ) ?>">
			<?php // esc_attr_e( 'All day', 'tribe-events-calendar-pro' ); ?>
		</time>
	<?php else : ?>
		<time datetime="<?php echo esc_attr( $event->dates->start_display->format( 'H:i' ) ) ?>">
			<?php
				echo esc_html( $event->dates->start_display->format( $time_format ) );
				?>
		</time>
		<?php if ( $display_end_date ) : ?>
			<span class="tribe-events-events-pro-photo__event-datetime-separator"><?php echo esc_html( $date_formats->time_range_separator ); ?></span>
			<time datetime="<?php echo esc_attr( $event->dates->end_display->format( 'H:i' ) ) ?>">
				<?php
					echo esc_html( $event->dates->end_display->format( $time_format ) );
				echo (' ');
				echo ( esc_html__( 'Uhr', 'the-events-calendar' ) );
				?>
			</time>
		<?php endif; ?>
	<?php endif;

    $this->template( 'photo/event/date-time/recurring', [ 'event' => $event ] );

    ?>
</div>
