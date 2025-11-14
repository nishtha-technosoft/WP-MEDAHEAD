<?php
	/**
	 * @src /enfold-child/functions/Tribe/functions_Tribe.php
	 * @desc Diverse Functions and Filters for Tribe Plugins (Events Calandar/Pro, Event Tickets/Pro))
	 * @since 2024-XX-XX
	 * @changes
	 *      2025-03-25 Added Filter to remove iCalendar body
	 * @author fnsch, diverse
	 *
	 */


	/**
	 * Custom action handler for when an RSVP attendee is created.
	 *
	 * This function hooks into the 'event_tickets_rsvp_attendee_created' action.
	 *
	 * @param int    $attendee_id The ID of the newly created attendee post (post type tribe_tix_attendee).
	 * @param int    $post_id     The ID of the event post.
	 * @param string $order_id    The ID of the order (usually the post ID of the tribe_tickets_order post type).
	 * @param int    $product_id  The ID of the ticket/product post (the post ID of the tribe_rsvp_tickets post type).
	 */
	function MA_custom_rsvp_attendee_created_action( $attendee_id, $post_id, $order_id, $product_id )
	{
		// Example 1: Log information for debugging
		error_log( "[RSVP] Attendee Created Hook Fired!" );
		error_log( "Attendee ID: " . $attendee_id );
		// error_log( "Event ID: " . $post_id );
		// error_log( "Order ID: " . $order_id );
		// error_log( "Ticket Product ID: " . $product_id );
		// Example 2: Get the attendee post object
		/* $attendee_post = get_post( $attendee_id );
		 if ( $attendee_post ) {
			error_log( "Attendee Post Status: " . $attendee_post->post_status );
		} */
		$attendee_order_status = 'yes';
		//do_action( 'event_tickets_rsvp_tickets_generated', $order_id, $post_id, $attendee_order_status );
		error_log( '[RSVP] Attendee - Import/Manually - RSVP Email triggered' );
	}
	// add_action( 'event_tickets_rsvp_attendee_created', 'MA_custom_rsvp_attendee_created_action', 10, 4 );

	/**
	 * Custom action fired after a Tribe Tickets attendee is created - only on manually creating attendee in backend!!
	 * by the Attendee Repository's create_attendee_for_ticket method.
	 *
	 * @param WP_Post                               $attendee           The attendee post object.
	 * @param array                                 $attendee_data      The data used to create the attendee.
	 * @param Tribe__Tickets__Tickets_View|WP_Post  $ticket             The ticket object (can be a WP_Post or a custom object).
	 * @param Tribe__Tickets__Attendee_Repository   $repository_instance The instance of the Attendee Repository.
	 */
	function MA_custom_after_attendee_created( $attendee, $attendee_data, $ticket, $repository_instance ) {
		// Example: Log information about the new attendee
		// error_log( 'New Tribe Ticket Attendee Created!' );
		// error_log( 'Attendee ID: ' . $attendee->ID );
		//error_log( 'Attendee Data: ' . print_r( $attendee_data, true ) );
		// error_log( 'Attendee Data: ' . print_r( $ticket, true ) );
		// error_log( 'Ticket ID: ' .  $ticket->ID  );
		// error_log( 'Ticket Class: ' . get_class( $ticket ) );
		//error_log( 'Ticket Class: ' . get_class( $ticket ) );
		//error_log( 'Trigger the event: ' );

		// error_log('[RSVP] ');
		//Order Id
		$order_id = $attendee_data['order_id'];
		// Event ID
		$post_id = $attendee_data['post_id'];

		// Attendee Status = Yes
		$attendee_order_status= $attendee_data['attendee_status'];

		// error_log( print_r (  $ticket , true));
		// Check if this is a RSVP Ticket
		$ticket_provider =  $ticket->provider_class; // 'Tribe__Tickets__RSVP'
		// error_log (print_r (  $ticket_provider , true) );
		if ( 'Tribe__Tickets__RSVP' === $ticket_provider )
		{
			error_log( '[RSVP] Event: RSVP Email triggered, MA_custom_after_attendee_created()' );
			// do_action( 'event_tickets_rsvp_tickets_generated', $order_id, $post_id, $attendee_order_status );
		} else
		{
			// error_log( 'Ticket is not a RSVP Ticket' );
		}
	}
	// add_action( 'tribe_tickets_attendee_repository_create_attendee_for_ticket_after_create', 'MA_custom_after_attendee_created', 10, 4 );


	/**
	 * Filter the lowercase singular label for 'event' in The Events Calendar.
	 *
	 * @param string $label The original lowercase singular label ('event').
	 * @return string The modified lowercase singular label.
	 */
	function ma_translate_event_singular( $label ) {
		// Replace 'your-text-domain' with your actual text domain
		$label = __( $label, 'medahead' );
		$label_fallback = __( 'event', 'medahead' );
		// --- IMPORTANT: Always return the filtered value ($label) ---
		return $label;
	}
	add_filter( 'tribe_event_label_singular_lowercase', 'ma_translate_event_singular', 10, 1 );

	/**
	 * Filter the lowercase plural label for 'event' in The Events Calendar.
	 *
	 * @param string $label The original lowercase singular label ('event').
	 * @return string The modified lowercase singular label.
	 */
	function ma_translate_events_plural( $label ) {
		// Replace 'your-text-domain' with your actual text domain
		$label = __( $label, 'medahead' );
		$label_fallback = __( 'Events', 'medahead' );
		// --- IMPORTANT: Always return the filtered value ($label) ---
		return $label;
	}
	add_filter( 'tribe_event_label_plural', 'ma_translate_events_plural', 10, 1 );


	// Remove body Content for Google iCalendar links
	// 2025-03-25
	function MA_remove_event_details ( $pieces, $event )
	{
		$pieces['details'] = '';
		return $pieces;
	}
	add_filter( 'tec_views_v2_single_event_gcal_link_parameters', 'MA_remove_event_details', 10, 2 );


	/**
	 * Filter the title in The Events Calendar PRO v2 views.
	 *
	 * @param string $title  The original view title.
	 * @param int    $depth  The current view depth.
	 * @param string $context The current view context (e.g., 'month', 'list').
	 * @param array  $posts  Array of post objects for the current view (may not be full list depending on view).
	 * @return string The modified view title.
	 */
	function MH_custom_event_view_title_filter( $title, $depth, $context, $posts )
	{
		$original_locale = get_locale();
		if ( $original_locale == 'de_DE' )
		{
			$word_to_find = 'Events';
			$translated_word = __( 'Events', 'tribe-events-calendar-pro' );
			$new_title = str_ireplace( $word_to_find, $translated_word, $title );
			return $new_title;
		}
		// --- Your Logic Goes Here ---
		// You can use $title, $depth, $context, and $posts to decide how to modify the title.

		// Example: Add a prefix to the title
		// $title = 'Events: ' . $title;

		// Example: Change the title specifically for the 'month' view
		// if ( 'month' === $context ) {
		//     $title = 'View Our Events Calendar';
		// }

		// Example: Append the number of events found (simplified, note $posts might not be *all* events)
		// $event_count = count( $posts );
		// $title .= " ($event_count)";

		// --- IMPORTANT: Always return the filtered value ($title) ---
		return $title;
	}
	// Add your function to the filter hook
	// add_filter( $hook_name, $callback_function_name, $priority, $accepted_args );
	add_filter( 'tribe_events_pro_views_v2_view_title', 'MH_custom_event_view_title_filter', 10, 4 );


	// Translates Venue Label from Options
	function MA_translate_venue_website( $label, $post_id)
	{
		return ( __('Venue Website', 'the-events-calendar') );
	}
	add_filter( 'tribe_get_venue_website_link_label', 'MA_translate_venue_website', 10, 2 );


	// Remove Description from outlook links
	function MH_remove_description( $bool )
	{
		return false;
	}
	add_filter( 'tec_events_ical_outlook_include_event_description', 'MH_remove_description' ); // Must specify the arguments number if you use multiple arguments

	// Open Venue Links in a blank Page
	function MH_add_target_to_venue_link( $target, $url, $post_id )
	{
		return '_blank';
	}
	add_filter( 'tribe_get_venue_website_link_target', 'MH_add_target_to_venue_link', 10, 3 ); // Must specify the arguments number if you use multiple arguments

	// Always show Year, even if the event is in the same year
	function ma_always_show_year( $use_yearless_format, $event )
	{
		return false;
	}
	add_filter( 'tribe_events_event_schedule_details_use_yearless_format', 'ma_always_show_year', 10, 2 ); // Must specify the arguments number if you use multiple arguments


	/*
	 * Enques the JScript to Check drnumber
	 */
	function add_check_aerztnummer_enques( $ticket_IDS )
	{
		$lscriptname ="/assets/js/check-aerztenummer.js";
		// Check if it is a RSVP Event, Set in rsvp_modal_button.php
		global $check_drnumber_rsvp;
		if ( $check_drnumber_rsvp && $check_drnumber_rsvp === true )
		{
			$lscriptname ="/assets/js/check-aerztenummer-rsvp.js";
		}
		wp_enqueue_script(
			'medahaed-check-aerztenummer',
			get_stylesheet_directory_uri() . $lscriptname,
			array('jquery'),
			'',
			false);
		wp_localize_script( 'medahaed-check-aerztenummer', 'me',  array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce('check_aerztnummer'),
				'ticketid' => $ticket_IDS,
			)
		);

		// Check for AENumber in Tickets
		$lscriptname ="/assets/js/check-aerztenummer-tickets.js";
		wp_enqueue_script(
			'medahaed-check-aerztenummer-tickets',
			get_stylesheet_directory_uri() . $lscriptname,
			array('jquery'),
			'',
			false);
		wp_localize_script( 'medahaed-check-aerztenummer-tickets', 'me',  array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce('check_aerztnummer_tickets'),
				'ticketid' => $ticket_IDS,
			)
		);
	}
	add_action('add_check_aerztnummer', 'add_check_aerztnummer_enques');

	/**
	 * @param $passed
	 * @return false|mixed
	 */
	function add_the_date_validation( $passed ) {

		error_log( 'add_the_date_validation');

		if ( empty( $_REQUEST['thedate'] )) {
			wc_add_notice( __( 'Please enter a date.', 'woocommerce' ), 'error' );
			$passed = false;
		}
		return $passed;
	}
// add_filter( 'woocommerce_add_to_cart_validation', 'add_the_date_validation', 10, 5 );

// $birthdate = DateTime::createFromFormat('Y-m-d', $_POST['birthdate']);


//  RSVP specific action fired just before a RSVP-driven attendee tickets for an order are generated
// do_action( 'tribe_tickets_rsvp_before_order_processing', $_POST );
	add_action('tribe_tickets_rsvp_before_order_processing','MA_action_rsvp_before_order_processing');
	function MA_action_rsvp_before_order_processing ( $post_data )
	{
		// error_log( 'TRIBE: MA_action_rsvp_before_order_processing' );
		$newsletter_status = MA_parse_nl_data_from_ticket($post_data);
		//error_log( 'TRIBE: status:' . $newsletter_status );
	}

// Parse Post Data from RSVP Modal Ticket Form into Expin Format
	function MA_parse_nl_data_from_ticket( $aPayload )
	{
		// Check if Newsletter Registration is necessary
		$bool_process_newsletter = false;

		$first_attendee = [];

		if ( ! empty( $aPayload['tribe_tickets'] ) ) {
			$first_ticket = current( $aPayload['tribe_tickets'] );

			if ( ! empty( $first_ticket['attendees'] ) ) {
				$first_attendee = current( $first_ticket['attendees'] );
			}
		} elseif ( isset( $aPayload['attendee'] ) ) {
			$first_attendee = $aPayload['attendee'];
		}
		$lNewsletterOnIds = array();
		// Check if Newsletter Registration Fields are there and if one or more are checked
		if ( $first_attendee['meta'] && !empty($first_attendee['meta']))
		{
			$first_attendee['medahead-newsletter'] = false;
			$first_attendee['krebshilfe-newsletter'] = false;
			foreach($first_attendee['meta'] as $key => $value)
			{
				$exp_key = explode('_', $key);
				if($exp_key[0] == 'medahead-newsletter')
				{
					$bool_process_newsletter = true;
					$first_attendee['medahead-newsletter'] = true;
					$lNewsletterOnIds[] = '1002052';
				}
				if($exp_key[0] == 'krebshilfe-newsletter')
				{
					// krebshilfe nl is a MM Newsletter and will be processed manually
					// $bool_process_newsletter = true;
					$_POST['eyepin_newsletter_checked'] = true;
					// $first_attendee['krebshilfe-newsletter'] = true;
				}
			}
		}
		// Meta Field for Newsletters was found, Process Data
		//
		if ( $bool_process_newsletter )
		{
			// POST - inform the Template that a Newsletter was checked
			$_POST['eyepin_newsletter_checked'] = true;

			$lCustomerId = \EyepinTopicPool::CUSTOMER_MEDAHEAD;

			$attendee_email        = empty( $first_attendee['email'] ) ? null : sanitize_email( $first_attendee['email'] );
			$attendee_email        = is_email( $attendee_email ) ? $attendee_email : null;
			$attendee_surname    = empty( $first_attendee['full_name'] ) ? null : sanitize_text_field( $first_attendee['full_name'] );
			// Meta
			$attendee_first_name    = empty( $first_attendee['meta']['vorname'] ) ? null : sanitize_text_field( $first_attendee['meta']['vorname'] );
			$attendee_salutation =  empty( $first_attendee['meta']['anrede'] ) ? 0 : $first_attendee['meta']['anrede'];

			$attendee_drnumber = empty( $first_attendee['meta']['arztnummer'] ) ? 0 : $first_attendee['meta']['arztnummer'];
			// $attendee_optout       = empty( $first_attendee['optout'] ) ? 0 : $first_attendee['optout'];
			// $attendee_order_status = empty( $first_attendee['order_status'] ) ? 'yes' : $first_attendee['order_status'];

			// New user, but can already exists in EYEPIN
			$lEyepinAddress = new MedaheadUser($attendee_email); //

			// Store additional data from the submitted form
			if ($attendee_salutation == 'Herr') {
				$lEyepinAddress->SalutationShort = 'male';
			} else if ($attendee_salutation == 'Frau') {
				$lEyepinAddress->SalutationShort = 'female';
			} else if ($attendee_salutation == 'Divers') {
				$lEyepinAddress->SalutationShort = 'divers';
			}

			$lEyepinAddress->Title = '';
			$lEyepinAddress->FirstName = $attendee_first_name;
			$lEyepinAddress->LastName = $attendee_surname;
			$lEyepinAddress->DoctorNumber = $attendee_drnumber;

			// Set the entry point
			$lEyepinAddress->EntryPoint = !array_key_exists('ticket_id', $aPayload['tribe_tickets'] ) ? null : get_the_title($aPayload['tribe_tickets']['ticket_id']);

			// Create the Eyepin instance
			$lEyepin = new \EyePin($lCustomerId);

			// Check if user exists
			$lUserExists = $lEyepin->AddressExists($lEyepinAddress);

			if ($lEyepin->ReadTopicIdsForAddress($lEyepinAddress)) {
				if (is_array($lNewsletterOnIds)) {
					foreach ($lNewsletterOnIds as $lNewsletterOnId) {
						$lEyepinAddress->AddTopicId($lNewsletterOnId);
					}
				}
			}
			// Store it back to eyepin
			if (!$lEyepin->WriteTopicIdsForAddress($lEyepinAddress)) {
				return new WP_Error( 'rsvp-error', __( 'Invalid data!', 'medahed' ) );
			}

		}// Register for Newsletter
		// print_r ( $aPayload);

		// die();  // This die stops the ajax call from a ticket

	} // MA_parse_nl_data_from_ticket

	function MA_register_eyepin_user ( $aPayload )
	{
		// Get the data for the eyepin api
		$lLoggedInEmailAddress = false;
		if (isset($aPayload->userEmail)) {
			$lLoggedInEmailAddress = $aPayload->userEmail;
		}

		$lCustomerId = \EyepinTopicPool::CUSTOMER_MEDAHEAD;

		// Verify if there are newsletters given
		$lElementsOnCount = 0;
		$lNewsletterOnIds = $_POST['newslettersOn'] ?? null;
		$lElementsOffCount = 0;
		$lNewsletterOffIds = $_POST['newslettersOff'];
		if (is_array($lNewsletterOnIds)) {
			$lElementsOnCount = sizeof($lNewsletterOnIds);
		}
		if (is_array($lNewsletterOffIds)) {
			$lElementsOffCount = sizeof($lNewsletterOffIds);
		}
		if ($lElementsOnCount > 0 || $lElementsOffCount > 0) {
			// Is there a userID, read the current newsletters
			if ($lLoggedInEmailAddress)
			{
				// Create the EyepinAddress instance - New: Class
				$lEyepinAddress = new MedaheadUser($lLoggedInEmailAddress);
				$lEyepinAddress->LoadUserData();
			} else {
				// New user, but can already exists in EYEPIN
				$lEyepinAddress = new MedaheadUser($_POST['emailAddress']);

				// Store additional data from the submitted form
				if ($_POST['salutation'] == 'Herr') {
					$lEyepinAddress->SalutationShort = 'male';
				} else {
					$lEyepinAddress->SalutationShort = 'female';
				}

				$lEyepinAddress->Title = $_POST['title'];
				$lEyepinAddress->FirstName = $_POST['firstName'];
				$lEyepinAddress->LastName = $_POST['lastName'];
				$lEyepinAddress->Professional = $_POST['professional'];
				$lEyepinAddress->ProfessionalCode = $_POST['professionalCode'];
				$lEyepinAddress->AdditionalCode = $_POST['additionalCode'];
			}

			// Set the entry point
			$lEyepinAddress->EntryPoint = $_POST['entryPoint'];

			// Create the Eyepin instance
			$lEyepin = new \EyePin($lCustomerId);

			// Check if user exists
			$lUserExists = $lEyepin->AddressExists($lEyepinAddress);

			// Get the user data from Eyepin and add new topics
			if ($lEyepin->ReadTopicIdsForAddress($lEyepinAddress)) {
				if (is_array($lNewsletterOnIds)) {
					foreach ($lNewsletterOnIds as $lNewsletterOnId) {
						$lEyepinAddress->AddTopicId($lNewsletterOnId);
					}
				}
				if (is_array($lNewsletterOffIds)) {
					foreach ($lNewsletterOffIds as $lNewsletterOffId) {
						$lEyepinAddress->DeleteTopicId($lNewsletterOffId);
					}
				}
			} else {
				return (array('error' => 'Die Anmeldung ist leider fehlgeschlagen. Versuchen Sie es zu einem späteren Zeitpunkt nochmals.'));
			}

			// Store it back to eyepin
			if (!$lEyepin->WriteTopicIdsForAddress($lEyepinAddress)) {
				return (array('error' => 'Die Anmeldung ist leider fehlgeschlagen! Versuchen Sie es zu einem späteren Zeitpunkt nochmals.'));
			}
		}

		if (($lElementsOnCount + $lElementsOffCount) > 0)
		{
			$lResultText = 'Die An/Abmeldung des von Ihnen ausgewählen Newsletter war erfolgreich.';
			if (($lElementsOnCount + $lElementsOffCount) > 1) {
				$lResultText = 'Die An/Abmeldung der von Ihnen ausgewählen Newsletter war erfolgreich.';
			}

			if (!$lUserExists) {
				$lResultText .= ' Sie erhalten im Anschluss einen Link per Email, um Ihre Anmeldung zu bestätigen.';
			}

			return (array('result' => $lResultText, 'address' => $lEyepinAddress->UserEmail));
		} else {
			return (array('result' => 'Sie haben keinen Newsletter ausgewählt. Um sich anzumelden, wählen Sie zuvor einen, oder wenn möglich, mehrere Newsletter aus.'));
		}
	}
