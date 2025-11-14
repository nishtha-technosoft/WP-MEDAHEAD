<?php

	// Remove "Kostenlos" from Price
	add_filter('tribe_get_cost', 'custom_tribe_cost_filter', 10, 3);
	function custom_tribe_cost_filter($cost, $post_id, $with_currency_symbol) {
		// Modify cost here
		if (!empty($cost) && $cost = 'Kostenlos')
		{
			$cost = "";
		}
		return $cost;
	} // custom_tribe_cost_filter


	//  Limit the RSVP purchases to 1 in Event Tickets
	add_filter( 'tribe_tickets_get_ticket_max_purchase', 'et_set_max_rsvp_purchase_limit',10,4);
	function et_set_max_rsvp_purchase_limit( $available_at_a_time, $ticket, $event, $ticket_id  ) {
		if ( $available_at_a_time <= 1 || $ticket->provider_class != 'Tribe__Tickets__RSVP' ) {
			return $available_at_a_time;
		}
		return 1;
	} // et_set_max_rsvp_purchase_limit

	/*add_filter( 'tribe_tickets_get_ticket_max_purchase', function( $stock ) {		
    if ( $stock < 1 ) {
        return $stock;
    }
    return 1;
} );*/
	

	function MA_Limit_RSVP_per_email_Step_1 ( $args )
	{
		error_log('Limited RSVP: args_pre_proccessing');
		// error_log('$args: ');
		// error_log(print_r ($args, true) );

		$args['limit_rsvp'] = false;
		$first_attendee = [];
		if ( ! empty( $_POST['tribe_tickets'] ) ) {
			$first_ticket = current( $_POST['tribe_tickets'] );

			if ( ! empty( $first_ticket['attendees'] ) ) {
				$first_attendee = current( $first_ticket['attendees'] );
			}
		} elseif ( isset( $_POST['attendee'] ) ) {
			$first_attendee = $_POST['attendee'];
		}
		$attendee_email        = empty( $first_attendee['email'] ) ? null : sanitize_email( $first_attendee['email'] );
		// error_log('$attendee_email: ');
		// error_log(print_r ($attendee_email, true) );

		// Get Attendees for Event ID
		$tickets_view = Tribe__Tickets__Tickets_View::instance();
		$rsvp_attendees    = $tickets_view->get_event_rsvp_attendees( $args['post_id'] );
		// error_log ( print_r ($rsvp_attendees, true));
		foreach ( $rsvp_attendees  as $attendee ) {
			// product_id
		}

		$ticket = $args['rsvp'];
		// error_log('[RSVP]  Ticket: ');
		// error_log ( print_r ($ticket, true));

		// Get all Attendees for the order id
		// Get Data from RSVP class
		$rsvp_logic = new Tribe__Tickets__RSVP();
		
		$attendees_for_ticket = $rsvp_logic->get_attendees_by_id( $ticket->ID );
		
		// error_log('[RSVP]  Ticket - get_attendees_by_id: ');
		// error_log ( 'Ticket ID: ' . print_r ($ticket->ID, true));
		// error_log ( print_r ($attendees_for_ticket, true));

		$rsvp_attendees_emails =   wp_list_pluck( $attendees_for_ticket, 'holder_email' ) ;
		// error_log('[RSVP]  Ticket - attendees emails: ');
		// error_log ( print_r ($rsvp_attendees_emails, true));

		// Disable Processing Step
		// $args['step'] = 'error';
		// $args['limit_rsvp'] = true;

		if ( !empty ( $rsvp_attendees_emails ))
		{
			// error_log('$rsvp_attendees: ');
			if( in_array( $attendee_email, $rsvp_attendees_emails, true ) )
			{
				// Disable Processing Step
				$args['step'] = 'error';
				$args['limit_rsvp'] = true;
				error_log('Stop processing RSVP Ticket: ' . $ticket->ID);
			}
			// error_log(print_r ($rsvp_attendees_emails, true) );
		}
		return $args;
	} // MA_Limit_RSVP_per_email_Step_1
	add_filter( 'tribe_tickets_rsvp_render_step_template_args_pre_process', 'MA_Limit_RSVP_per_email_Step_1');


	function MA_Limit_RSVP_per_email_Step_2 ( $args )
	{
		if ( true === $args['limit_rsvp'] )
		{
			// error_log('Limited RSVP detected');
			$args['process_result']['success'] = false;
			$args['process_result']['limited_rsvp'] = true;
			$args['process_result']['errors'][] = __('Sie haben schon eine Reservierung auf diese Email Adresse');
			// error_log( print_r ($args['process_result'], true) );
		}
		return $args;
	} // MA_Limit_RSVP_per_email_Step_2
	add_filter( 'tribe_tickets_rsvp_render_step_template_args', 'MA_Limit_RSVP_per_email_Step_2');




add_filter('tribe_get_events_title', 'my_get_events_title');
	function my_get_events_title($title)
	{
	if( tribe_is_event() && !tribe_is_day() && !is_single() ) { // The Main Events List
	return 'Aktuelle Veranstaltungen';
	}
} // my_get_events_title


// Changes the text labels for Google Calendar and iCal buttons on a single event page
//remove_action( 'tribe_events_single_event_after_the_content', array( tribe( 'tec.iCal' ), 'single_event_links' ) );
if ( function_exists('tribe') ) {
// remove_action( 'tribe_events_single_event_after_the_content', array( tribe( 'tec.iCal' ), 'single_event_links' ) );
}

// Turns off the new dropdown and just shows the old download link.
 // add_filter( 'tec_views_v2_use_subscribe_links', '__return_false' );

// add_action( 'tribe_events_single_event_after_the_content', 'customized_tribe_single_event_links', 1 );
function customized_tribe_single_event_links()
{
	if ( is_single() && post_password_required() ) {
	return;
	}
	echo '<div class="tribe-events-cal-links">';
	echo '<a class="tribe-events-gcal tribe-events-button" href="' . tribe_get_gcal_link() . '" onclick="__gaTracker(\'send\', \'event\', \'Kalender\', \'Google Kalender\');" title="Zu Google Kalender hinzuf&uuml;gen">Zu Google Kalender hinzuf&uuml;gen </a>';
	echo '<a class="tribe-events-ical tribe-events-button" href="' . tribe_get_single_ical_link() . '" onclick="__gaTracker(\'send\', \'event\', \'Kalender\', \'iCal\');">Exportiere iCal </a>';
	echo '</div>';
} // customized_tribe_single_event_links



// Event Series Permalink Slug Change
// See: https://theeventscalendar.com/knowledgebase/how-to-change-the-series-slug/
add_filter( 'tribe_events_register_series_type_args',
	function ( $args ) {
		$args['rewrite']         = isset( $args['rewrite'] ) ? $args['rewrite'] : [];
		$args['rewrite']['slug'] = 'Veranstaltungs-Serien';
		return $args;
	}
);

// Change the Event Series Template to Photo Mode
// See: 	https://theeventscalendar.com/knowledgebase/changing-the-series-view/
add_filter(
	'tec_events_pro_custom_tables_v1_series_event_view_slug',
	function ( $view ) {
		return 'photo';
	}
);

//add_filter( 'tribe_events_views_v2_bootstrap_view_slug', 'xxx_events_views_v2_bootstrap_view_slug', 900, 3 );
function xxx_events_views_v2_bootstrap_view_slug( $view_slug, $context, $query ) {
	echo ('<pre>');
	print_r ($view_slug);
	// print_r ($context);
	echo ('</pre>');
	// $view_slug = 'default';
	// $view_slug = 'foto';
	return $view_slug;

}

// tribe_events_views_v2_tribe_organizer_title


use TEC\Events_Pro\Custom_Tables\V1\Series\Post_Type as Series;
// add Featured Image to the Events series CPT
add_post_type_support( Series::POSTTYPE, 'thumbnail' );
// add Excerpt to the Events series CPT
add_post_type_support( Series::POSTTYPE, 'excerpt' );

// Strange Things from Avia
add_action('init', function() {
	remove_action('tribe_display_settings_tab_fields', 'avia_events_display_tab', 10);
}, 10);
