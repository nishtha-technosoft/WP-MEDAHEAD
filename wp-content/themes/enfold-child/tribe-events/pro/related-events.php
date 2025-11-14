<?php
	/**
	 * @src enfold/child/tribe-events/pro/related-events.php
	 * Related Events Template
	 * The template for displaying related events on the single event page.
	 *
	 * You can recreate an ENTIRELY new related events view by doing a template override, and placing
	 * a related-events.php file in a tribe-events/pro/ directory within your theme directory, which
	 * will override the /views/pro/related-events.php.
	 *
	 * You can use any or all filters included in this file or create your own filters in
	 * your functions.php. In order to modify or extend a single filter, please see our
	 * readme on templates hooks and filters
	 *
	 * @package TribeEventsCalendarPro
	 * @version 4.4.28
	 *
	 */

	use TEC\Events_Pro\Custom_Tables\V1\Series\Post_Type;

	if (!defined('ABSPATH')) {
		die('-1');
	}

	// tribe-events-single-section
	$posts = tribe_get_related_posts();

	if (is_array($posts) && !empty($posts)) : ?>
        <div class="related-events">
			<?php

            $transl = tribe_get_event_label_plural();
            $transl = 	__( $transl, 'the-events-calendar' );
			?>
            <h2 class="tribe-events-related-events-title"><?php printf(__('Related %s', 'tribe-events-calendar-pro'), $transl ); ?></h2>
            <ul class="tribe-related-events tribe-clearfix">
            <?php
	            // Store Event Series IDs
	            $_event_series_ids = array();
                foreach ($posts as $post)
                {
	                // Get if Event is in a Series
	                $series = tec_event_series($post->ID);
                    $_isinserie = false;
	                if (!empty($series))
                    {
		                // Event is in a series already shown, skip it
		                if (in_array($series->ID, $_event_series_ids))
                        {
			                continue;
		                }
		                // Store shown Event Series ID
		                $_event_series_ids[] = $series->ID;
                        // Store original Post Object for a later use
                        $_postorigin = $post;
                        $post = $series;
	                    $_isinserie = true;
	                }
                ?>
                <li>
                    <?php $thumb = (has_post_thumbnail($post->ID)) ? get_the_post_thumbnail($post->ID, 'large') : '<img src="' . esc_url(trailingslashit(Tribe__Events__Pro__Main::instance()->pluginUrl) . 'src/resources/images/tribe-related-events-placeholder.png') . '" alt="' . esc_attr(get_the_title($post->ID)) . '" />'; ?>
                    <div class="tribe-related-events-thumbnail">
                        <a href="<?php echo esc_url(tribe_get_event_link($post)); ?>" class="url" rel="bookmark"
                           tabindex="-1"><?php echo $thumb ?></a>
                    </div>
                    <div class="tribe-related-event-info">
                        <h3 class="tribe-related-events-title"><a href="<?php echo tribe_get_event_link($post); ?>"
                                                                  class="tribe-event-url"
                                                                  rel="bookmark"><?php echo get_the_title($post->ID); ?></a>
                        </h3>
                        <?php
                            if ($post->post_type == Tribe__Events__Main::POSTTYPE)
                            {
                                echo tribe_events_event_schedule_details($post);
                            } else if ( $post->post_type == TEC\Events_Pro\Custom_Tables\V1\Series\Post_Type::POSTTYPE  )
                            {
	                            echo tribe_events_event_schedule_details($_postorigin);
                            }
                        ?>
                    </div>
                </li>
            <?php
                };
                ?>
            </ul>
        </div>
	<?php
	endif;
