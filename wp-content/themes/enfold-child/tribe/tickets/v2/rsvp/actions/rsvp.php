<?php

/**
 * https://theeventscalendar.com/knowledgebase/how-to-limit-to-one-rsvp/
 */

/**
 * Block: RSVP
 * Actions - RSVP
 *
 * This is a template override for the following file:
 * event-tickets/src/views/v2/rsvp/actions/rsvp.php
 *
 * Place this template in your own theme by creating a file at:
 * [your-theme]/tribe/tickets/v2/rsvp/actions/rsvp.php
 *
 * See more documentation about our Blocks Editor templating system.
 *
 * @link https://evnt.is/1amp Help article for RSVP & Ticket template files.
 *
 * @var Tribe__Tickets__Ticket_Object $rsvp The rsvp ticket object.
 *
 * @since 4.12.3
 * @version 4.12.3
 */

$user = wp_get_current_user();
$event_id = get_the_ID();

/** @var Tribe__Tickets__Tickets_View $tickets_view */
$tickets_view = Tribe__Tickets__Tickets_View::instance();


?>
<div class="tribe-tickets__rsvp-actions-rsvp">
	<?php
	if ( ! $tickets_view->has_rsvp_attendees( $event_id, $user->ID ) )
	{
    /*
    <span class="tribe-common-h2 tribe-common-h6--min-medium">
        <?php esc_html_e( 'RSVP Here', 'event-tickets' ); ?>
    </span>
        */

	    // $rsvp->ID
        // if ( ! $tickets_view->has_rsvp_attendees( $event_id, $user->ID ) ) :
		//  $this->template( 'v2/rsvp/actions/rsvp/going', [ 'rsvp' => $rsvp ] );
		// $this->template( 'v2/rsvp/actions/rsvp/not-going', [ 'rsvp' => $rsvp ] );		
	    /*else :
		<p>Vielen Dank, Sie sind schon registriert.</p>
	<?php endif; ?> */
	} else 
	{
		// echo (__('Sie Haben schon eine Reservierung', 'medahead') );
	}
	$this->template( 'v2/rsvp/actions/rsvp_modal_button', [ 'rsvp' => $rsvp ] );
	$this->template('v2/components/loader/loader');
	?>
</div>