<?php

	/**
	 * Block: RSVP Modal Button
	 * Actions - RSVP
	 * @src enfold-child/tribe/tickets/v2/rsvp/actions/rsvp_modal_button
	 * @src /tribe/tickets/v2/rsvp/actions/rsvp_modal_button.php
	 * @desc
	 * @var Tribe__Tickets__Ticket_Object $rsvp The rsvp ticket object.
	 * @date 2024-06-01
	 * @since 4.12.3
	 * @version 4.12.3
	 * @changes
	 *      2024-04-10 Added Data Attributes for the Tracking
	 *
	 */

	// Check what this does
	$notices = Tribe__Notices::get();
	if ( !empty($notices))
	{
		$html = '<div class="tribe-events-notices"><ul><li>' . implode( '</li><li>', $notices ) . '</li></ul></div>';
		echo ($html);
	}

	/*  Check if Event has already been done */

	// $is_past_event = tribe_is_past_event( $rsvp );
	// echo ('<pre> Check if past event: ');
	// print_r($is_past_event);
	// print_r ($rsvp->sale );
	// print_r ($rsvp->end_date );
	//  echo ('</pre>');

	global $check_drnumber_rsvp;
	$check_drnumber_rsvp = true;

	$button_classes = apply_filters(
		'tribe_tickets_ticket_block_submit_classes',
		[
			'tribe-common-c-btn',
			'tribe-common-c-btn--small',
			'tribe-rsvp_modal',
			'trackable'
		]
	);
	$title = sprintf(  ' ' );
	$step = 'ari';
	// $content = ('Modal id: ' . $rsvp->ID . '<br />');
	$content = ' ';
	$content_markup = ( $this->template( 'v2/rsvp/ari', [ 'rsvp' => $rsvp ], false ));
	// = $this->template( 'v2/rsvp/ari/form', [ 'rsvp' => $rsvp ], false);

	// Data for Event Tracking
	$eventID = $rsvp->get_event_id();
	$eventTitle = strip_tags(get_the_title( $eventID ));
	$_dataEventStart = esc_html__( 'Registrierung-Start' );
	$_dataEventSuccess = esc_html__( 'Registrierung-Success' );
	$_dataCategory = esc_html__( 'Veranstaltung' );
	$_dataLabel = esc_html__( $eventID . ': '.$eventTitle);
	$_dataTicketName = $rsvp->name;
	// $eventTitle .=' - ' .  $_dataTicketName;
	// $title = $_dataTicketName;
	$button_text = esc_html_x( 'Attend', 'Label for the RSVP going button', 'medahead' );
	$modal_args = [
		'append_target'           => '#tribe-tickets__modal_target'.$rsvp->ID,
		'button_classes'          => $button_classes,
		'button_disabled'         => false,
		'button_id'               => 'tribe-rsvp_'.$rsvp->ID,
		'button_name'             => 'rsvp_get_tickets_modal',
		'button_text'             => $button_text,
		'button_type'             => 'submit',
		'close_event'             => 'tribe_dialog_close_ar_modal'.$rsvp->ID,
		'content_wrapper_classes' => 'tribe-dialog__wrapper tribe-modal__wrapper--ar tribe-modal_rsvp',
		'show_event'              => 'tribe_dialog_show_ar_modal'.$rsvp->ID,
		'title'                   => $title,
		'button_attributes'       => [
			'data-event' => $_dataEventStart,
			'data-category' => $_dataCategory,
			'data-label' => $_dataLabel
		],
		'title_classes'           => [
			'tribe-dialog__title',
			'tribe-modal__title',
			'tribe-common-h5',
			'tribe-common-h--alt',
			'tribe-modal--ar__title',
		],
	];

	$dialog_view = tribe( 'dialog.view' );
	$modal_id = $rsvp->ID;

	//  echo ('<pre>rsvp_modal_button.php</pre>');
?>
    <div class="tribe-tickets__rsvp-actions-rsvp-going">
		<?php
			$dialog_view->render_modal( $content, $modal_args, $modal_id);
			esc_html_x( 'Attend', 'Label for the RSVP going button', 'event-tickets' ); ?>
    </div>
<?php

	// $modal_code = tribe( 'dialog.view' )->render_modal( $content, $args, '', false);
	// echo '<pre>';
	//  print_r( htmlentities($modal_code) );
	// echo ('</pre>');
	// echo ( $modal_code );
?>
    <div class="tribe-common move-tribe event-tickets">
        <span id="tribe-tickets__modal_target<?php echo ($rsvp->ID); ?>"></span>
		<?php
			echo ('<div class="modal_content" style="display:none;">'.$content_markup.'</div>');
		?>
        <script>
            jQuery( document ).ready(function($)
            {
                // var tribemodalcontainer = $('.move-tribe');
                // tribemodalcontainer.appendTo('#main');
                var dialog = 'dialog_obj_<?php echo ($modal_id); ?>';
                var rsvpobj = 'tribe.tickets.rsvp.block';
                var parentDiv = $('#tribe-tickets__modal_target<?php echo ($rsvp->ID); ?>');
                var childDivContent = parentDiv.next('.modal_content');
                // Get Cancel Button
                var cancelbutton = childDivContent.find('.tribe-tickets__rsvp-form-button--cancel').first();
                var $header = $('#header');
                //  childDivContent.hide();
                function getDialogInstanceById(dialogElementId) {
                    return window[dialogElementId];
                }
                // Function to check if the dialog instance is defined and register callbacks
                function registerDialogCallbacks() {
                    const dialogInstance = getDialogInstanceById(dialog);
                    if (typeof dialogInstance !== 'undefined') {
                        // Clear the interval once the instance is detected
                        clearInterval(detectionInterval);
                        dialogInstance.on('show', function (element, event) {
                            $header.fadeOut(100);
                            // Find all subsequent sibling elements after the target element
                            var nextAllElements = parentDiv.nextAll('.tribe-dialog');
                            // all subsequent sibling elements
                            nextAllElements.each(function() {
                                childDivContent.show();
                                $(this).find('.tribe-modal__content').each(function() {
                                    childDivContent.appendTo($(this));
                                });
                            });

                        });
                        dialogInstance.on('hide', function (element, event) {
                            $header.fadeIn(100);
                            $('.closeoverlay').each(function () {
                                let datatarget = $(this).attr('data-target');
                                $(datatarget).show();
                            });
                            if (!$rsvpForm.find('.tribe-tickets__rsvp-message--error').length) {
                                $rsvpForm.append('');
                            }
                        });
                        var rsvpForm = ('form[name~="tribe-tickets-rsvp-form-ari"]');
                        const $rsvpForm = childDivContent.find( rsvpForm );
                        // $rsvpForm.addClass('MEDAHEAD');
                        $( $rsvpForm ).on( 'submit',  function(e){
                            $rsvpForm.find('.tribe-tickets__rsvp-form-button--submit').prop('disabled', true);
                            // e.preventDefault();
                            // dialogInstance.closeButton.click();
							<?php echo MA_GenerateEventTracking( $_dataEventSuccess, $_dataCategory, $_dataLabel ); ?>
                        });
                        cancelbutton.off();
                        TribeRsvp.cancelText = 'Sind Sie sicher?'
                        $( cancelbutton ).on( 'click', function() {
                            if ( ! confirm( TribeRsvp.cancelText ) ) {
                                return;
                            }
                            dialogInstance.closeButton.click();
                        });

                        // let $containerElement = $('.tribe-tickets__rsvp-wrapper');
                        let $containerElement = $('div[data-rsvp-id="' + <?php echo ($rsvp->ID); ?> + '"]');
                        // Check if the element exists before binding (optional but good practice)
                        if ($containerElement.length) {
                            // Bind your custom function to the specific event name
                            // The arguments passed to trigger are received AFTER the event object
                            $containerElement.on('beforeAjaxComplete.tribeTicketsRsvp', function(jqXHR, textStatus,  )
                            {
                                $rsvpForm.find('.tribe-tickets__rsvp-form-button--submit').prop('disabled', false);
                                var responseText = jQuery.parseJSON(textStatus.responseText);
                                if ( ! responseText.success )
                                {
                                    const $html = responseText.data.html;
                                    if (!$rsvpForm.find('.tribe-tickets__rsvp-message--error').length) {
                                        $rsvpForm.append($html);
                                    }
                                } else {
                                    dialogInstance.closeButton.click();
                                }
                            });
                        }

                    }
                }
                // Set an interval to check for the dialog instance every 100ms
                const detectionInterval = setInterval(registerDialogCallbacks, 100);
            });
        </script>
    </div>
<?php
	// Check for Conditions
	global $conditionals_array;
	if ( !empty($conditionals_array) ) {
		//$targetsArray = ['.field-textfeld', '.field-another', '.field-example'];
		//echo('<pre>' . print_r($conditionals_array) . '</pre>');

		echo("<script>jQuery(document).ready(function($){ \n");
		foreach ($conditionals_array as $selector => $targets) {
			$targetsArrayJson = json_encode($targets);
			echo("let targetsarray = " . $targetsArrayJson . ";\n");
			echo("let selector = '" . $selector . "';\n");
			echo("
                if (!$(selector + ' input').is(':checked')) {                
                    $.each(targetsarray, function( index, target ) {                     
                      $(target).hide();                  
                    });                   
                }\n");
			echo("$(selector + ' input').change(function () { \n");
			echo("if ($(this).is(':checked')) { \n");
			echo("$.each(targetsarray, function (index, target) { $(target).show();});");
			echo("} else {\n");
			echo("$.each(targetsarray, function (index, target) { $(target).hide();});");
			echo("}\n");
			echo("});\n");
		}
		echo("});</script>\n");
		$conditionals_array = array(); // Reset this global after every RSVP
	} // Endif check for Conditions

	// Check for required Checkbox
	global $requiredcheckbox_array;
	if ( !empty($requiredcheckbox_array) )
	{
		echo("<script>jQuery(document).ready(function($){ \n");
		echo (" $(document).on('click', '.closeoverlay', function (event) {
                event.preventDefault()\n");
		echo ("                
                    let datatarget = $(this).attr('data-target');\n
                    let datacheckbox = $(this).attr('data-checkboxid');\n     
                    if ($(datacheckbox).is(':checked')) { \n
                         $(datatarget).hide();\n
                    }\n
                    ");
		// echo ("if (!$(target + ' input').is(':checked')) { console.log('i checked') }");
		echo("});\n");
		echo("});</script>\n");
		$requiredcheckbox_array = array(); // Reset this global after every RSVP
	}

/* echo ("<script>jQuery(document).ready(function($){

            $('".$selector_class ." input').change(function () {
                if ($(this).is(':checked')) {
                    // Show the input when the checkbox is selected
                    $('".$target_class."').show();
                } else {
                    // Hide the input when the checkbox is deselected
                    $('".$target_class."').hide();
                }
            });
 */



