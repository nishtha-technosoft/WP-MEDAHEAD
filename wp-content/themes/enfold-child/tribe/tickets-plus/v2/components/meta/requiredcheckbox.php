<?php
	/**
	 * enfold-child/tribe/tickets-plus/v2/components/meta/requredcheckbox.php
	 *
	 * @pacakge Event Tickets Plus, Medahead, Theme
	 * @see Tribe__Tickets_Plus__Meta__Field__Checkbox
	 * @desc Frontend for a required Checkbox Overlay
	 * @author fnsch, PROMAN
	 * @since 2025-01-26
	 * @changes
	 */

	// $requiredcheckbox = Tribe__Utils__Array::get( $field, [ 'extra', 'requiredcheckbox' ], null );

	$options = $field->get_hashed_options_map();

	if ( ! is_array( $value ) ) {
		$value = [];
	}

    if ( ! $options ) {
		return;
	}
	$formatted_value = $field->get_formatted_value( $value );
	$field_slug = $field->slug;

	// Add on classes for the wrapper
	$add_on_class = 'field-'.$field->slug;
	$classes[] = $add_on_class;
	$classes[] = 'required-checkbox-overlay';

	// Custom Error Message
	$requirements = '';
	if ( $required)
	{
		$required_message = __( 'Please Check this Box if you want to proceed.', 'medahead' ); // Bitte geben Sie Ihren Vornamen ein
		$requirements =('oninvalid="this.setCustomValidity(\''.$required_message.'\')" oninput="this.setCustomValidity(\'\')"');
	}
	/*echo ('<pre>');
	print_r ($options);
	echo ('</pre>'); */
	?>
<div <?php tribe_classes( $classes ); ?> <?php tribe_attributes( $attributes ); ?> >
	<header class="tribe-tickets__form-field-label">
		<span>
			<?php echo wp_kses_post( $field->label ); ?><?php tribe_required_label( $required ); ?>
		</span>
	</header>
	<div class="tribe-common-form-control-checkbox-radio-group">
		<?php
			// Store Ids for the JsLogic which needs to be outside the modal
			global $requiredcheckbox_array;
			if ( !is_array($requiredcheckbox_array) ) {
				$requiredcheckbox_array = [];
			}
			foreach ( $options as $option )
            {
                $option_slug = md5( sanitize_title( $option ) );
                $option_id   = tribe_tickets_plus_meta_field_id( $ticket->ID, $field_slug, $option_slug, $attendee_id );
	            // $option_id = "tribe-tickets-meta_{$this->slug}" . ( $attendee_id ? '_' . $attendee_id : '' ) . "_{$option_hash }";

                $slug        = $field_slug . '_' . $option_slug;
                $field_name  = tribe_tickets_plus_meta_field_name( $ticket->ID, $slug, $attendee_id );

                if ( $attendee_id == 0)
                {
                    if ( !in_array( esc_attr( $option_id ), $requiredcheckbox_array ))
                    {
                        $requiredcheckbox_array[] = ('#'. esc_attr( $option_id ));
                    }
				}
                ?>
                    <div class="tribe-common-form-control-checkbox">
                        <label
                            class="tribe-common-form-control-checkbox__label"
                            for="<?php echo esc_attr( $option_id ); ?>"
                        >
                            <input
                                class="tribe-common-form-control-checkbox__input tribe-tickets__form-field-input tribe-tickets__form-field-input--checkbox"
                                id="<?php echo esc_attr( $option_id ); ?>"
                                name="<?php echo esc_attr( $field_name ); ?>"
                                type="checkbox"
                                value="<?php echo esc_attr( $option ); ?>"
                                <?php checked( in_array( $option, $formatted_value, true ) ); ?>
                                <?php disabled( $field->is_restricted( $attendee_id ) ); ?>
	                            <?php tribe_required( $required ); ?>
                            />
                            <?php echo wp_kses_post( $option );
                            ?>
                        </label>
                    </div>
			<?php
	            break; // Only One Option is needed, also for the Jscript to work correctly
            }
            ?>
        </div>
            <?php
            if ( ! empty( $description ) )
            {
                ?>
			    <div class="tribe-common-b3 tribe-tickets__form-field-description">
				    <?php echo wp_kses_post( $description ); ?>
			    </div>
		    <?php
            } // endif for Description

            // Button with jscript for closing the Overlay
            echo ('<a href="#" data-target=".'.$add_on_class.'" data-checkboxid="#'.esc_attr( $option_id ).'" class="closeoverlay tribe-common-c-btn tribe-common-c-btn--small tribe-common-anchor--unstyle tribe-common- disabled">'. __('Next') .'</a>');
           // echo ('<pre>');
           // print_r ( $requiredcheckbox_array );
           //  echo ('</pre>');
        ?>
</div>

<?php
/*echo ('<input
        type="hidden"
        name="tribe_tickets['. esc_attr( absint( $ticket->ID ) ).'][attendees][0][meta]['.$field->slug.']"
        value="'. esc_attr( sanitize_title( $selector) ).'"
        autocomplete="off"
        >');*/
?>

