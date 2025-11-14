<?php
/**
 * Block: RSVP
 * Content
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe/tickets/v2/rsvp/content.php
 *
 * See more documentation about our Blocks Editor templating system.
 *
 * @link https://evnt.is/1amp Help article for RSVP & Ticket template files.
 *
 * @var Tribe__Tickets__Ticket_Object $rsvp The rsvp ticket object.
 * @var string|null $step The step the views are on.
 *
 * @since 4.12.3
 *
 * @version 4.12.3
 */

// echo ('/tribe/tickets/v2/rsvp/content.php');
// echo ('<pre>');
// print_r($step);
// echo ('</pre>');
$this->template( 'v2/rsvp/messages/must-login' );
if ( 'ari' === $step ) : ?>
	<?php $this->template( 'v2/rsvp/ari', [ 'rsvp' => $rsvp ] ); ?>
<?php elseif ( 'going' === $step || 'not-going' === $step ) : ?>
	<?php $this->template( 'v2/rsvp/form/form', [ 'rsvp' => $rsvp, 'going' => $step ] ); ?>
<?php else :
    $this->template( 'v2/rsvp/messages/success' );
?>
	<div class="tribe-tickets__rsvp tribe-common-g-row tribe-common-g-row--gutters">
		<?php $this->template( 'v2/rsvp/details', [ 'rsvp' => $rsvp ] ); ?>
		<?php $this->template( 'v2/rsvp/actions', [ 'rsvp' => $rsvp ] ); ?>
    </div><!-- 	tribe-tickets__rsvp  -->
	<?php
    // Do not Show the Attendees Data ( PDF Ticket + Apple Wallet)
    // $this->template( 'v2/rsvp/attendees' );
    ?>
<?php endif; ?>
