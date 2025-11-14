<?php
/**
 * This template renders the fields for a ticket.
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe/tickets-plus/v2/attendee-registration/content/attendees/fields.php
 *
 * @link    https://evnt.is/1amp See more documentation about our views templating system.
 *
 * @since   5.1.0
 * @since   5.3.2 Add remove button to the ticket attendee.
 *
 * @version 5.3.2
 *
 * @var \Tribe\Tickets\Plus\Attendee_Registration\View $this                   [Global] The AR View instance.
 * @var array                                          $events                 [Global] Multidimensional array of post IDs with their ticket data.
 * @var string                                         $checkout_url           [Global] The checkout URL.
 * @var bool                                           $is_meta_up_to_date     [Global] True if the meta is up to date.
 * @var bool                                           $cart_has_required_meta [Global] True if the cart has required meta.
 * @var array                                          $providers              [Global] Array of providers, by event.
 * @var \Tribe__Tickets_Plus__Meta                     $meta                   [Global] Meta object.
 * @var \Closure                                       $field_render           [Global] Call to \Tribe\Tickets\Plus\Attendee_Registration\Fields::render().
 * @var \Tribe__Tickets__Commerce__Currency            $currency               [Global] The tribe commerce currency object.
 * @var mixed                                          $currency_config        [Global] Currency configuration for default provider.
 * @var bool                                           $is_modal               [Global] True if it's in the modal context.
 * @var int                                            $non_meta_count         [Global] Number of tickets without meta fields.
 * @var string                                         $provider               [Global] The tickets provider slug.
 * @var string                                         $cart_url               [Global] Link to Cart (could be empty).
 * @var Tribe__Tickets__Ticket_Object                  $ticket                 The ticket object.
 * @var int                                            $post_id                The event/post ID.
 */

$required = $meta->ticket_has_required_meta( $ticket->ID );

$classes = [
	'tribe-tickets__form',
	'tribe-tickets__attendee-tickets-item',
	'tribe-tickets__attendee-tickets-item--has-required-meta' => $required,
];
// echo ('<pre>fields.php - start</pre>');
?>
<div
	<?php tribe_classes( $classes ); ?>
	data-ticket-id="<?php echo esc_attr( $ticket->ID ); ?>"
>
	<div class="tribe-tickets__attendee-tickets-item-header">
		<h4 class="tribe-common-b1 tribe-common-b1--bold tribe-tickets__attendee-tickets-item-title">
			<?php /* Translators: 1 the attendee number. */ ?>
			<?php echo sprintf( esc_html_x( 'Attendee %1$s', 'Tickets modal attendee fields', 'event-tickets-plus' ), '{{data.attendee_id}}' ); ?>
		</h4>
		<?php $this->template( 'v2/attendee-registration/content/attendees/remove-button' ); ?>
	</div>
	<?php
    // Renders the Fields
	$field_render( $ticket, $post_id );

	/**
	 * Logic for: if a Ticket has a meta field called exactly "arztnummer", add javascript ajax calls to verify that nummber
	 */
	/** @var \Tribe__Tickets_Plus__Meta $meta */
	$meta = tribe( 'tickets-plus.meta' );
	$fields = $meta->get_meta_fields_by_ticket( $ticket->ID );
	if ( !empty( $fields ) ) {
		// echo ('<pre>');
		$has_arztnummer = false;
		// $arztnummer_field_id = array();
		$ticket_ids = array();
		foreach ( $fields as $field ) {
			// echo ( tribe_tickets_plus_meta_field_name( $ticket->ID, $field->slug ));
			// echo ( $field->slug . '<br />');
			if ( $field->slug == "arztnummer" )
			{
				$has_arztnummer = true;
				$ticket_ids[] =  $ticket->ID;
				//$arztnummer_field_id[] = tribe_tickets_plus_meta_field_id( $ticket->ID, $field->slug, '','' );
                 // tribe_tickets_plus_meta_field_name( $ticket->ID, $field->slug );
			}
		}
		if ( $has_arztnummer )
		{
			do_action('add_check_aerztnummer', $ticket_ids);
			// echo ('Check for Arztnummer - ' .$arztnummer_field_id.'<br />');
		}
	}
	//echo ('</pre>');
	?>
</div>

