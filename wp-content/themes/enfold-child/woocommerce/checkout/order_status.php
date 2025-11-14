<?php
/**
 * Auto-complete orders for instant payment methods
 */
add_action( 'woocommerce_payment_complete', 'auto_complete_paid_orders' );
function auto_complete_paid_orders( $order_id ) {
    if ( ! $order_id ) {
        return;
    }
    
    $order = wc_get_order( $order_id );
    
    // Only continue if order exists and isn't already completed
    if ( ! $order || $order->get_status() === 'completed' ) {
        return;
    }
    
    // Update status to completed
    $order->update_status( 'completed', __( 'Payment received, order completed automatically.', 'woocommerce' ) );
}