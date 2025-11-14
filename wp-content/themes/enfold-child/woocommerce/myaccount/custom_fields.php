<?php
/**
 * ===================================================================
 * Step 1: Add BOTH custom fields to the checkout page
 * ===================================================================
 */
add_filter( 'woocommerce_checkout_fields', 'add_custom_checkout_fields', 999 );
function add_custom_checkout_fields( $fields ) {
    
    // Steuernummer field (Tax Number)
    $fields['billing']['billing_steuernummer'] = array(
        'label'       => __( 'Steuernummer', 'woocommerce' ),
        'placeholder' => _x( 'Ihre Steuernummer (optional)', 'placeholder', 'woocommerce' ),
        'required'    => false,
        'class'       => array( 'form-row-wide' ),
        'clear'       => true,
        'priority'    => 110,
        'type'        => 'text',
    );
    
    // Bestellnummer field (Your Reference Number) - THIS WAS MISSING
    $fields['billing']['billing_bestellnummer'] = array(
        'label'       => __( 'Ihre Bestellnummer', 'woocommerce' ),
        'placeholder' => _x( 'Ihre interne Bestellnummer (optional)', 'placeholder', 'woocommerce' ),
        'required'    => false,
        'class'       => array( 'form-row-wide' ),
        'clear'       => true,
        'priority'    => 111, // Right after Steuernummer
        'type'        => 'text',
    );
    
    return $fields;
}

/**
 * ===================================================================
 * Step 2: Save the "Steuernummer" field value to the order meta
 * ===================================================================
 */
add_action( 'woocommerce_checkout_create_order', 'save_steuernummer_checkout_field', 10, 2 );
function save_steuernummer_checkout_field( $order, $data ) {
    if ( ! empty( $_POST['billing_steuernummer'] ) ) {
        $steuernummer = sanitize_text_field( wp_unslash( $_POST['billing_steuernummer'] ) );
        $order->update_meta_data( '_billing_steuernummer', $steuernummer );
        $order->update_meta_data( '_steuernummer', $steuernummer ); // Keep backward compatibility
    }
}

/**
 * ===================================================================
 * Step 3: Save the "Bestellnummer" field value to the order meta
 * ===================================================================
 */
add_action( 'woocommerce_checkout_create_order', 'save_bestellnummer_to_order', 10, 2 );
function save_bestellnummer_to_order( $order, $data ) {
    if ( ! empty( $_POST['billing_bestellnummer'] ) ) {
        $bestellnummer = sanitize_text_field( wp_unslash( $_POST['billing_bestellnummer'] ) );
        $order->update_meta_data( '_billing_bestellnummer', $bestellnummer );
    }
}

/**
 * ===================================================================
 * Step 4: Display Steuernummer in admin order view
 * ===================================================================
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'display_steuernummer_in_admin_order', 10, 1 );
function display_steuernummer_in_admin_order( $order ) {
    $steuernummer = $order->get_meta( '_billing_steuernummer' ) ?: $order->get_meta( '_steuernummer' );
    if ( ! empty( $steuernummer ) ) {
        echo '<p><strong>' . __( 'Steuernummer', 'woocommerce' ) . ':</strong> ' . esc_html( $steuernummer ) . '</p>';
    }
}

/**
 * ===================================================================
 * Step 5: Display Bestellnummer in admin order view
 * ===================================================================
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'display_bestellnummer_in_admin', 10, 1 );
function display_bestellnummer_in_admin( $order ) {
    $bestellnummer = $order->get_meta( '_billing_bestellnummer' );
    if ( ! empty( $bestellnummer ) ) {
        echo '<p><strong>' . __( 'Ihre Bestellnummer', 'woocommerce' ) . ':</strong> ' . esc_html( $bestellnummer ) . '</p>';
    }
}

/**
 * ===================================================================
 * Step 6: Display Steuernummer on PDF invoice
 * ===================================================================
 */
add_action( 'wpo_wcpdf_after_billing_address', 'wpo_wcpdf_show_steuernummer_on_invoice', 10, 2 );
function wpo_wcpdf_show_steuernummer_on_invoice( $document_type, $order ) {
    if ( ! is_a( $order, 'WC_Order' ) ) {
        return;
    }
    
    $steuernummer = $order->get_meta( '_billing_steuernummer' ) ?: $order->get_meta( '_steuernummer' );
    
    if ( ! empty( $steuernummer ) ) {
        echo '<div class="steuernummer" style="margin-top: 5px;">';
        echo '' . __( 'Ihre StNr.', 'woocommerce' ) . ': ' . esc_html( $steuernummer );
        echo '</div>';
    }
}

/**
 * ===================================================================
 * Step 7: Display Bestellnummer on PDF invoice
 * ===================================================================
 */
add_action( 'wpo_wcpdf_after_billing_address', 'show_bestellnummer_on_pdf', 10, 2 );
function show_bestellnummer_on_pdf( $document_type, $order ) {
    if ( ! is_a( $order, 'WC_Order' ) ) {
        return;
    }
    
    $bestellnummer = $order->get_meta( '_billing_bestellnummer' );
    
    if ( ! empty( $bestellnummer ) ) {
        echo '<div class="bestellnummer" style="margin-top: 5px;">';
        echo '' . __( 'Ihre Best.-Nr.', 'woocommerce' ) . ': ' . esc_html( $bestellnummer );
        echo '</div>';
    }
}

/**
 * ===================================================================
 * Step 8: (Optional) Make fields editable in admin
 * ===================================================================
 */
add_filter( 'woocommerce_admin_billing_fields', 'add_custom_fields_to_admin_billing_fields' );
function add_custom_fields_to_admin_billing_fields( $fields ) {
    $fields['steuernummer'] = array(
        'label' => __( 'Steuernummer', 'woocommerce' ),
        'show'  => true,
    );
    
    $fields['bestellnummer'] = array(
        'label' => __( 'Ihre Bestellnummer', 'woocommerce' ),
        'show'  => true,
    );
    
    return $fields;
}