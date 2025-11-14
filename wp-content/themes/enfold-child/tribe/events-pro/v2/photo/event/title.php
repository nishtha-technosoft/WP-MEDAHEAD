<?php
/**
 * View: Photo View - Single Event Title
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe/events-pro/v2/photo/event/title.php
 *
 * See more documentation about our views templating system.
 *
 * @link https://evnt.is/1aiy
 *
 * @version 5.0.0
 *
 * @var WP_Post $event The event post object with properties added by the `tribe_get_event` function.
 *
 * @see tribe_get_event() For the format of the event object.
 */
    if (!empty($series) && !$series->in_series_overview  && $series->is_series )
    {
        ?>
        <h3 class="tribe-events-pro-photo__event-title tribe-common-h5">
        <a
            href="<?php echo esc_url( $series->permalink ); ?>"
            title="<?php the_title_attribute( $series->ID ); ?>"
            rel="bookmark"
            class="evnt-title"
        >
        <?php echo wp_kses_post( get_the_title( $series->ID ) ); ?>
        </a>
        </h3>
<?php
    } else
    { ?>
        <h3 class="tribe-events-pro-photo__event-title tribe-common-h5">
        <a
            href="<?php echo esc_url( $event->permalink ); ?>"
            title="<?php the_title_attribute( $event->ID ); ?>"
            rel="bookmark"
            class="evnt-title"
        >
        <?php echo wp_kses_post( get_the_title( $event->ID ) ); ?>
        </a>
        </h3>
        <?php
    }
