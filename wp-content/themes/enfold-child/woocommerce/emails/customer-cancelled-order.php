<?php
/**
 * Customer cancelled order email
 * Completely custom template for MEDahead
 * 
 * This template file can be found in:
 * /wp-content/themes/enfold-child/woocommerce/emails/customer-cancelled-order.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); 

// Get invoice number
$invoice_data = $order->get_meta( '_wcpdf_invoice_number_data', true );

if ( ! empty( $invoice_data ) && is_array( $invoice_data ) && isset( $invoice_data['formatted_number'] ) ) {
    $invoice_number = $invoice_data['formatted_number'];
} else {
    $invoice_number = 'WS-' . $order->get_order_number();
}
?>

<!-- Custom cancellation text -->
<div style="margin-bottom: 30px; font-family: 'Helvetica Neue',Helvetica,Roboto,Arial,sans-serif; color: #737373; font-size: 14px; line-height: 150%;">
    <p style="margin: 0 0 16px;">Sehr geehrte/r <?php echo esc_html( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ); ?>,</p>
    
    <p style="margin: 0 0 16px;">Ihre Bestellung wurde storniert, da wir innerhalb der Zahlungsfrist keinen Zahlungseingang verzeichnen konnten.</p>
    
    <p style="margin: 0 0 16px;">Sollten Sie zwischenzeitlich bereits bezahlt haben oder Fragen zur Stornierung haben, kontaktieren Sie uns bitte umgehend unter <a href="mailto:office@medahead.at" style="font-weight: bold; color: #ec6708; text-decoration: none;">office@medahead.at</a> oder telefonisch unter (+43) 1 607 02 33-0.</p>
    
    <p style="margin: 0 0 16px;">Wir bedauern, dass es diesmal nicht geklappt hat, und würden uns freuen, Sie bei einer unserer kommenden Fortbildungen begrüßen zu dürfen.</p>
    
    <p style="margin: 0 0 16px;">Aktuelle Termine und Angebote finden Sie jederzeit auf unserer <a href="https://medahead-fortbildung.at/fortbildungen/" style="font-weight: bold; color: #ec6708; text-decoration: underline;">MEDahead Fortbildungsseite</a>.</p>
</div>

<!-- Rechnungsnummer in orange H2 -->
<h2 style="display: block; line-height: 130%; margin: 0 0 20px; text-align: left; font-size: 18px; font-weight: 700; color: #ec6708; border-bottom-style: none; font-family: 'Helvetica Neue',Helvetica,Roboto,Arial,sans-serif;">
    (Rechnungsnummer <?php echo esc_html( $invoice_number ); ?>)
</h2>

<?php 
/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); 
?>

<?php 
/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); 
?>

<?php 
/*
 * @hooked WC_Emails::customer_details() Shows customer details
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); 
?>

<?php
/**
 * Show user-defined additional content - this is set in each email's settings.
 */
if ( $additional_content ) {
    echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );