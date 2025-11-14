<?php
/**
 * Single Event Template
 * A single event. This displays the event title, description, meta, and
 * optionally, the Google map for the event.
 * @template  config-events-calendar/views/single-event-no-mobile.php
 *
 * Override this template in your own theme by creating a file at [your-theme]/tribe-events/single-event.php
 *
 * @package TribeEventsCalendar
 *
 * Fallback template only if plugin Tribe__Tickets_Plus is active. Function of this plugin is broken with our overridden version with mobile support
 * @since 4.2.7
 */

if ( ! defined( 'ABSPATH' ) ) { die('-1'); }

// $event_id = get_the_ID();
    $event_id = Tribe__Events__Main::postIdHelper( get_the_ID() );

// Event has Tickets
    $_event_has_tickets = tribe_events_has_tickets( $event_id ) ;

$client_id = get_field('client_number', $event_id);
$update_status = update_option('custom_event_id', $client_id);
$cost  = tribe_get_formatted_cost( $event_id );

//echo('<pre>config-events-calendar\views\single-event-no-mobile.php</pre>');
?>
<div id="tribe-events-content" class="tribe-events-single">

	<p class="tribe-events-back"><a href="<?php echo tribe_get_events_link() ?>"> <?php _e( '&laquo; All Events', 'medahead' ) ?></a></p>

	<!-- Notices -->
	<?php
		if( function_exists( 'tribe_the_notices' ) )
		{
			tribe_the_notices();
		}
		else
		{
			tribe_events_the_notices();
		}
	    while ( have_posts() ) :  the_post();

			$default_heading = 'h2';
			$args = array(
						'heading'		=> $default_heading,
						'extra_class'	=> ''
					);

			/**
			 * @since 4.5.5
			 * @return array
			 */
			$args = apply_filters( 'avf_customize_heading_settings', $args, 'single-event-no-mobile', array() );

			$heading = ! empty( $args['heading'] ) ? $args['heading'] : $default_heading;
			$css = ! empty( $args['extra_class'] ) ? $args['extra_class'] : '';

	?>
		<div id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<!-- Event featured image, but exclude link -->
			<?php echo tribe_event_featured_image( $event_id, 'full', false ); ?>

			<div class="av-single-event-content">
				<?php
                    the_title( "<{$heading} class='tribe-events-single-event-title summary entry-title {$css}'>", "</{$heading}>" );

					// If Event has Tickets, display the Anchor Link
					// We don't display anything if there is no provider or tickets.
					if ( $_event_has_tickets)  {
                        echo ('<a href="#tribe-tickets__tickets-form" class="skip-to-ticket">&raquo;'. __ ('To the Registration', 'medahead').'</a>');
                    }
                ?>

				<div class="tribe-events-schedule updated published tribe-clearfix">
					<?php
						// Set to always display Year
						// 2024-07-17
						// Start Custom Proman
						add_filter(
							"tribe_events_event_schedule_details_use_yearless_format",
							function($use_yearless_format, $event){ return false;}, 10,2
						);
						// Add 'Uhr'
                        echo ('<h3>');
                        echo tribe_events_event_schedule_details( $event_id, '', '' );
						$current_locale = get_locale();
						if ( $current_locale != 'en'|| $current_locale != 'en_US')
						{
                            echo (' ' . esc_html__( "o'clock", 'medahead' ) );
                        } else
						{
    						$local_start_time     = tribe_get_start_date( $event_id, true, Tribe__Date_Utils::DBDATETIMEFORMAT );
    						$dateObject_Start = new DateTime($local_start_time);
    						$start_minutes = (int)$dateObject_Start->format('i'); // Get minutes (00-59)
						    if ($start_minutes === 0 ){
    							echo ( ' ' . esc_html__( "o'clock", 'medahead' ) );
	    					}
						}
                        echo ('</h3>');
						// End Custom Proman
                    ?>
					<?php  if ( tribe_get_cost() ) :  ?>
						<span class="tribe-events-divider">-</span>
                        <span class="tribe-events-cost"><?php echo esc_html( $cost ) ?></span>
					<?php endif; ?>
				</div>

				<!-- Event content -->
				<?php do_action( 'tribe_events_single_event_before_the_content' ) ?>
				<div class="tribe-events-single-event-description tribe-events-content entry-content description">
					<?php the_content(); ?>
				</div>
                <?php
                    // Move Subscribe to Calendar Button
                    // 2024-07-18
                    // Start Custom Proman
                    // remove_action( 'tribe_events_single_event_after_the_content', array('Tribe__Events__iCal','single_event_links' ) );
                    global $_ical_html;
	                function StoreandMoveIcalHtml($calendar_links){
                        global $_ical_html;
                        $_ical_html = $calendar_links;
                        // echo($calendar_links);
                        return '';
                    }
	                add_filter(
		                "tribe_events_ical_single_event_links",
		                "StoreandMoveIcalHtml", 21
	                );
                    // End Custom Proman

                    // Widgets
                    //echo ('<pre>widgets - start<br></pre>');
	               /* add_filter(
		                "tribe_template_before_include:tickets/v2/rsvp",
		                function($pre_html, $file, $name, $this ){ return false;}, 10,2
	                );*/
                    // remove rsvp template output
	                // apply_filters( 'tribe_tickets_rsvp_tickets_form_hook', string $ticket_form_hook, Tribe__Tickets__Tickets $this )
	                // https://docs.theeventscalendar.com/reference/hooks/tribe_tickets_rsvp_tickets_form_hook/

	                // add_filter( 'tribe_template_done', function() { return 'notnull'; } , 'tickets/v2/rsvp', '', false );
	                //remove_action( 'tribe_template_before_include:tickets/v2/rsvp',  10);

                    do_action( 'tribe_events_single_event_after_the_content');
                    // tribe_template_after_include
                   //  global $wp_actions;
	               //  echo '<pre>'.htmlspecialchars(print_r($wp_actions, true)).'</pre>';

	                // var_export(($wp_actions['tribe_events_single_event_after_the_content']),true) .'<br>';
                    // echo ('<pre>widgets - end<br></pre>');

					if( get_post_type() == Tribe__Events__Main::POSTTYPE && tribe_get_option( 'showComments', false ) )
					{
						comments_template();
					}

					// Output the "zum Kalender hinzufügen" Button
					// 2024-07-18
					// Start Custom Proman
					echo ('<div class="tribe-events-single-section tribe-clearfix tribe_subscribe">');
					echo ($_ical_html);
					echo ('</div>');
					// End Custom Proman

					// move Related Events to here
					// 2024-07-17
					// Start Custom Proman
                    echo ('<div class="tribe_events_related">');
                        $event_instance  = Tribe__Events__Pro__Main::instance();
                        $event_instance->register_related_events_view();
					echo ('</div>');
                    // End Custom Proman
				?>
			</div><!-- av-single-event-content -->

            <div class='av-single-event-meta-bar av-single-event-meta-bar-desktop av-event-tickets'>
                <div class='av-single-event-meta-bar-inner'>
                    <?php do_action( 'tribe_events_single_event_before_the_meta' ) ?>
                        <?php
                        /**
                         * The tribe_events_single_event_meta() function has been deprecated and has been
                         * left in place only to help customers with existing meta factory customizations
                         * to transition: if you are one of those users, please review the new meta templates
                         * and make the switch!
                         *
                         * Function was removed in version 3.11 on 22.7.2015
                         *
                         * To allow a more logical order of content on mobile/desktop we add 2 copies of the meta data
                         * and show/hide with CSS
                         */
                        if ( ! apply_filters( 'tribe_events_single_event_meta_legacy_mode', false ) )
                        {
                            tribe_get_template_part( 'modules/meta' );
                        }
                        else
                        {
                            echo tribe_events_single_event_meta();
                        }
                        ?>
                    <?php
                        // Remove Related Events from here
                        // 2024-07-17
                        // Start Custom Proman
                        // remove_action( 'tribe_events_single_event_after_the_meta', array($event_instance,'register_related_events_view' ) );
                        // End Custom Proman
                        do_action( 'tribe_events_single_event_after_the_meta' );
                        ?>
                </div>
            </div>
        </div> <!-- #post-x -->
	<?php endwhile; ?>

	<!-- Event footer -->
    <div id="tribe-events-footer">
		<!-- Navigation -->
		<!-- Navigation -->
		<h3 class="tribe-events-visuallyhidden"><?php _e( 'Event Navigation', 'avia_framework' ) ?></h3>
		<ul class="tribe-events-sub-nav">
			<li class="tribe-events-nav-previous"><?php tribe_the_prev_event_link( '<span>&laquo;</span> %title%' ) ?></li>
			<li class="tribe-events-nav-next"><?php tribe_the_next_event_link( '%title% <span>&raquo;</span>' ) ?></li>
		</ul><!-- .tribe-events-sub-nav -->
	</div><!-- #tribe-events-footer -->

</div><!-- #tribe-events-content -->


