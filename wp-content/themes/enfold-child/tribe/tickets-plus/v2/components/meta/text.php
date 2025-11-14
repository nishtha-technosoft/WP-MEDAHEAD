<?php
/**
 * This template renders the Text or Textarea field.
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe/tickets-plus/v2/components/meta/text.php
 *
 * @link    https://evnt.is/1amp See more documentation about our views templating system.
 *
 * @since 5.0.0
 * @since 5.1.0 Added support for div HTML attributes.
 * @since 5.1.1 Added support for placeholders.
 * @since 5.2.9 Added support for description.
 *
 * @version 5.2.9
 *
 * @var string $field_name The meta field name.
 * @var string $field_id The meta field id.
 * @var bool   $required A bool indicating if the meta field is required or not.
 * @var string|int $attendee_id The attendee ID, to build the ID/name.
 * @var array $classes Array containing the CSS classes for the field.
 * @var array $attributes Array containing the HTML attributes for the field.
 * @var string $placeholder The field placeholder text.
 * @var bool $disabled Field is disabled or not.
 * @var string $value Value for field.
 * @var Tribe__Tickets__Ticket_Object $ticket The ticket object.
 * @var Tribe__Tickets_Plus__Meta__Field__Text $field.
 * @var string $description A user-defined description for meta field.
 *
 * @see Tribe__Tickets_Plus__Meta__Field__Text
 */

$multiline = Tribe__Utils__Array::get( $field, [ 'extra', 'multiline' ], null );
// Add on classes for the wrapper
$add_on_class = 'field-'.$field->slug;
$classes[] = $add_on_class;

$field_classes = '';

//
global $check_for_arztnummer;
if ( $field->slug == 'arztnummer')
{
	$field_classes = 'arztnummer';
    $ticket_ids[] =  $ticket->ID;
    do_action('add_check_aerztnummer', $ticket_ids);
    // echo ('Check for Arztnummer - ' .$ticket->ID.'<br />');
}
// Change Name of the Label to "Nachname" - not for RSVP because this is a special Fields
    //// Update: Name has its own template !
/*if ( $field->label == 'Name' || $field->label == 'surname' )
{
	$field->label = esc_attr_e( 'Surname', 'medahead' );
} */
	// esc_attr_e( 'Bitte geben Sie Ihren Vornamen ein', 'medahead' );

    // Add Custom "Required" Messages
	$requirements = '';
	$required_message = '';

    // Calculate Tab-index for Inputs
    global $tabindex;
    if ( !$tabindex )
    {
        $tabindex = "1";
    } else
    {
	    $tabindex++;
        if ( $tabindex == 2 )
        {
	        $tabindex++;
        }
    }
	$_global_tabindex = $tabindex;

    if ( $required )
    {
        switch ($field->slug )
        {
            case 'vorname':
                $required_message = __( 'Please add your First Name.', 'medahead' ); // Bitte geben Sie Ihren Vornamen ein
	            $current_user = wp_get_current_user();
                $tabindex = "2";
                if ( empty($value) && !is_admin() ){
                    if ( $current_user ) {
                        if (!empty($current_user->first_name)) {
                            $value = $current_user->first_name;
                        }
                    }
                }
                break;
            default:
	            $required_message = __( 'Required', 'medahead' ); // Bitte füllen Sie dieses Feld aus
            break;
        }
	    $requirements =('oninvalid="this.setCustomValidity(\''.$required_message.'\')" oninput="this.setCustomValidity(\'\')"');
    }
?>
<div
	<?php tribe_classes( $classes ); ?>
	<?php tribe_attributes( $attributes ); ?>
>
	<label
		class="tribe-tickets__form-field-label"
		for="<?php echo esc_attr( $field_id ); ?>"
	><?php echo wp_kses_post( $field->label ); ?><?php tribe_required_label( $required ); ?></label>
	<div class="tribe-tickets__form-field-input-wrapper">
		<?php if ( ! empty( $description ) ) : ?>
            <div class="tribe-common-b3 tribe-tickets__form-field-description">
				<?php echo wp_kses_post( $description ); ?>
            </div>
		<?php endif; ?>

		<?php if ( $multiline ) { ?>
			<textarea
				id="<?php echo esc_attr( $field_id ); ?>"
				class="tribe-common-form-control-text__input tribe-tickets__form-field-input"
				name="<?php echo esc_attr( $field_name ); ?>"
				placeholder="<?php echo esc_attr( $placeholder ); ?>"
				<?php tribe_required( $required ); ?>
				<?php tribe_disabled( $disabled ); ?>
                <?php echo ($requirements); ?>
			><?php echo esc_textarea( $value ); ?></textarea>
		<?php  } else
		{
			?>
			<input
				type="text"
				id="<?php echo esc_attr( $field_id ); ?>"
				class="tribe-common-form-control-text__input tribe-tickets__form-field-input <?php echo ( $field_classes ); ?>"
				name="<?php echo esc_attr( $field_name ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				placeholder="<?php echo esc_attr( $placeholder ); ?>"
				<?php tribe_required( $required ); ?>
				<?php tribe_disabled( $disabled ); ?>
				<?php echo ($requirements); ?>
                tabindex="<?php echo ($tabindex); ?>"
			/>
		<?php
        }
        // Restore Tabindex if field was FirstName
		$tabindex = $_global_tabindex;
        ?>
	</div>
</div>
