<?php
	/**
	 * @src /enfold-child/tribe/tickets-plus/v2/components/meta/conditional.php
 *
 */

//  echo ('<pre>enfold-child - conditional.php</pre>');

	$conditional = Tribe__Utils__Array::get( $field, [ 'extra', 'conditional' ], null );
	//echo ('<pre>');
	// print_r ( $conditional);
	// echo ('</pre>');

	$selector = '';
	$target = '';
	if ( !empty($conditional )) {
		if (isset($conditional['selector'])) {
			$selector = $conditional['selector'];
		}
		if (isset($conditional['target'])) {
			$target = $conditional['target'];
		}
	}

	global $conditionals_array;
	if ( !is_array( $conditionals_array ) ) {
		$conditionals_array = [];
	}
	$selector_class = '';
	$target_class = '';
	if ( !empty($selector) && !empty($target) )
	{
		$selector_class = ".field-". sanitize_title( $selector);
		$target_class = ".field-" . sanitize_title( $target);
		// echo('<pre>' . $target_class . '</pre>');
		if ( array_key_exists( $selector_class, $conditionals_array ) )
		{
			// echo('<pre>Field '.$selector_class.' exists </pre>');
			if ( !in_array( $target_class, $conditionals_array[$selector_class] ))
			{
				$conditionals_array[$selector_class][] = $target_class;
			}
		} else
		{
			//echo('<pre>Field '.$selector_class.' does not exists </pre>');
			$conditionals_array[$selector_class] = array($target_class) ;
		}

		// echo ('<input type="hidden" name="tribe_tickets['. esc_attr( absint( $ticket->ID ) ).'][attendees][0][meta]['.$field->slug.']" value="'. esc_attr( sanitize_title( $selector) ).'">');

		// echo('<pre>' . print_r($conditionals_array) . '</pre>');
		/*echo ("<script>jQuery(document).ready(function($){
                    console.log('Target aquired');
		            // Bind the change event to the checkbox
		            if ( $('".$selector_class ." input').not(':checked') )
		            {
		                $('".$target_class."').hide();
		            }
		            $('".$selector_class ." input').change(function () {
			            if ($(this).is(':checked')) {
				            // Show the input when the checkbox is selected
				            $('".$target_class."').show();
			            } else {
				            // Hide the input when the checkbox is deselected
				            $('".$target_class."').hide();
			            }
		            });
	            });</script>");
		*/
	} // Selector and Target given

// TODO
// Output hidden fields with Selector Slug to be sent with the form, so the RSVP Event can get the Data
