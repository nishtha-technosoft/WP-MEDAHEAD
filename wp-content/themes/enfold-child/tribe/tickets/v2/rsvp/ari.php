<?php
/**
 * Block: RSVP
 * ARI
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe/tickets/v2/rsvp/ari.php
 *
 * See more documentation about our Blocks Editor templating system.
 *
 * @link https://evnt.is/1amp Help article for RSVP & Ticket template files.
 *
 * @since 4.12.3
 * @since 5.0.0 Added form information to implement the ARi dynamic functionality.
 *
 * @version 5.0.0
 */
    // echo ('<pre>ari</pre>');

    /*
    echo ('<pre>');
    print_r ($rsvp);
    echo ('</pre>');
    */
?>
<form
    class="tribe-tickets__rsvp-ar tribe-common-g-row tribe-common-g-row--gutters"
    name="tribe-tickets-rsvp-form-ari"
    data-rsvp-id="<?php echo esc_attr( $rsvp->ID ); ?>"
>
    <?php
    // Disable Guest Registration if Meta Fields are enabled
        // Form still needs the Sidebar, so temp. hide it
        $class_guests__enabled = '';
    if  ( !$rsvp->has_meta_enabled() )
    {
    ?>
        <div class="tribe-tickets__rsvp-ar-sidebar-wrapper tribe-common-g-col">
            <?php $this->template( 'v2/rsvp/ari/sidebar', [ 'rsvp' => $rsvp ] ); ?>
        </div>
    <?php
    }  else
    {
        $class_guests__enabled = 'rsvp-guests-disabled';
        ?>
    <div class="tribe-tickets__rsvp-ar-sidebar-wrapper tribe-common-g-col  tribe-common-a11y-hidden">
        <?php $this->template( 'v2/rsvp/ari/sidebar', [ 'rsvp' => $rsvp ] ); ?>
    </div>
    <?php

    }
        ?>
    <div class="tribe-tickets__rsvp-ar-form-wrapper tribe-common-g-col <?php echo ($class_guests__enabled); ?>">
        <?php $this->template( 'v2/rsvp/ari/form', [ 'rsvp' => $rsvp ] ); ?>
    </div>
</form>

