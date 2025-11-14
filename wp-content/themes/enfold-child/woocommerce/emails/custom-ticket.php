<?php
/**
 * Custom Ticket Email template.
 *
 * Override this template by copying it to yourtheme/woocommerce/emails/custom-ticket.php
 */

defined( 'ABSPATH' ) || exit;

// Header
do_action( 'woocommerce_email_header', $email_heading, $email );

// Here you can add custom email content.

echo '<h1>Your Ticket Details</h1>';

//  pull details from the $order object
if ( isset( $order ) && $order instanceof WC_Order ) {
    echo '<p><strong>Order Number:</strong> ' . $order->get_order_number() . '</p>';
    echo '<p><strong>Order Date:</strong> ' . wc_format_datetime( $order->get_date_created() ) . '</p>';
    // Add any other order or ticket details you want to include
}

//  add any additional information or messages

// Footer
do_action( 'woocommerce_email_footer', $email );
