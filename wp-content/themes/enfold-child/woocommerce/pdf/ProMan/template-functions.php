<?php
/**
 * Use this file for all your template filters and actions.
 * Requires PDF Invoices & Packing Slips for WooCommerce 1.4.13 or higher
 */
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
/**
 * Add the Event Name to the product line on PDF Invoices.
 * Works with "The Events Calendar" and "PDF Invoices & Packing Slips for WooCommerce".
 * INCLUDES DEBUGGING STATEMENTS.
 * 
 * @param array $item_data The data for the current item line.
 * @param object $order The WC_Order object.
 * @param string $type The document type (e.g., 'invoice').
 * @return array The modified item data.
 */
/**
 * Add the Event Name to the product line on PDF Invoices for WooCommerce.
 * This version is based on the data structure for The Events Calendar's
 * "Event Tickets Plus" addon (using 'tribe_wooticket' posts).
 * 
 * @param array  $item_data The data for the current item line.
 * @param object $order     The WC_Order object.
 * @param string $type      The document type (e.g., 'invoice').
 * @return array The modified item data.
 */
add_filter( 'wpo_wcpdf_order_item_data', 'wpo_wcpdf_add_event_plus_event_name', 10, 3 );
function wpo_wcpdf_add_event_plus_event_name( $item_data, $order, $type ) {
    // Get the WC_Order_Item_Product object and the necessary IDs
    $item        = $item_data['item'];
    $product_id  = $item->get_product_id();
    $order_id    = $order->get_id();
    $event_id    = null;

    // --- Start Debugging ---
    error_log('--- PDF INVOICE DEBUG (Event Tickets Plus): Filter has fired ---');
    error_log('Processing Item: ' . $item_data['name'] . ' | Product ID: ' . $product_id . ' | Order ID: ' . $order_id);
    // --- End Debugging ---

    // Find the "Attendee" post ('tribe_wooticket') that links the order item to the event.
    // We only need to find one, even if multiple tickets were purchased on this line item.
    $args = [
        'post_type'      => 'tribe_wooticket', // The correct post type from your SQL query
        'posts_per_page' => 1,
        'meta_query'     => [
            'relation' => 'AND',
            [
                'key'   => '_tribe_wooticket_order', // Meta key linking attendee to the WC Order
                'value' => $order_id,
            ],
            [
                'key'   => '_tribe_wooticket_product', // Meta key linking attendee to the WC Product (the ticket type)
                'value' => $product_id,
            ],
        ],
    ];

    $attendee_posts = get_posts($args);

    if ( ! empty($attendee_posts) ) {
        $attendee_post = $attendee_posts[0];
        error_log('Found matching Attendee Post ID: ' . $attendee_post->ID);
        
        // Now get the Event ID from the attendee post's metadata
        $event_id = get_post_meta( $attendee_post->ID, '_tribe_wooticket_event', true );
    } else {
        error_log('No matching Attendee Post found for this product in this order.');
    }

    // If we successfully found an Event ID, get the title and append it
    if ( ! empty($event_id) ) {
        error_log('Found Event ID: ' . $event_id);
        $event_title = get_the_title($event_id);

        if ( ! empty($event_title) ) {
            error_log('Found Event Title: ' . $event_title);
            
            // Format the output as requested: new line, with "Event:" label
            $item_data['name'] .= '<br><small>Event: ' . esc_html($event_title) . '</small>';
            
            error_log('Final Item Name HTML: ' . $item_data['name']);
        } else {
            error_log('Could not find a title for Event ID: ' . $event_id);
        }
    }

    // Always return the item data array
    return $item_data;
}

// Remove dash from WooCommerce order number display
add_filter( 'woocommerce_order_number', 'remove_dash_from_order_number', 10, 2 );
function remove_dash_from_order_number( $order_number, $order ) {
    // If the order number starts with a dash, remove it
    $order_number = ltrim( $order_number, '-' );
    
    // Or get the raw order ID without any formatting
    // $order_number = $order->get_id();
    
    return $order_number;
}



/**
 * =====================================================================
 * STRATEGY: Capture the order at document initialization (earlier hook).
 * =====================================================================
 */

// Global variable to store the current order being processed
global $medahead_current_pdf_order;
$medahead_current_pdf_order = null;

/**
 * =====================================================================
 * Helper Function: Get the client_number from the Event linked to an order.
 * =====================================================================
 */
/**
 * =====================================================================
 * Helper Function: Get the client_number from the Event linked to an order.
 * NEW APPROACH: Get event ID directly from the ticket product, not the attendee.
 * =====================================================================
 */
function get_client_number_from_order( $order ) {
    // Safety check
    if ( ! is_a( $order, 'WC_Order' ) ) {
        error_log('get_client_number_from_order: Not a valid order object');
        return '000';
    }

    $order_id = $order->get_id();
    $client_number = '';

    error_log('get_client_number_from_order: Starting lookup for Order ID: ' . $order_id);

    // Get all items in the order
    $items = $order->get_items();

    foreach ( $items as $item ) {
        $product_id = $item->get_product_id();
        
        error_log('get_client_number_from_order: Checking Product ID: ' . $product_id);

        // NEW APPROACH: Get the Event ID directly from the PRODUCT meta
        // The Events Calendar stores this when you create a ticket
        $event_id = get_post_meta( $product_id, '_tribe_wooticket_for_event', true );
        
        if ( empty( $event_id ) ) {
            // Try alternative meta key used in some versions
            $event_id = get_post_meta( $product_id, '_EventID', true );
        }
        
        if ( empty( $event_id ) ) {
            // Try looking in the product's parent post meta
            $event_id = get_post_meta( $product_id, '_tribe_woo_event', true );
        }

        if ( ! empty( $event_id ) ) {
            error_log('get_client_number_from_order: Found Event ID from product meta: ' . $event_id);
            
            // Get the ACF field 'client_number' from the Event post
            if ( function_exists('get_field') ) {
                $client_number = get_field( 'client_number', $event_id );
                error_log('get_client_number_from_order: ACF client_number value: ' . var_export($client_number, true));
            } else {
                error_log('get_client_number_from_order: ACF function get_field() does not exist!');
            }

            // If we found a client number, stop searching
            if ( ! empty( $client_number ) ) {
                break;
            }
        } else {
            error_log('get_client_number_from_order: No Event ID found in product meta for Product ID: ' . $product_id);
        }
    }

    // Fallback
    if ( empty( $client_number ) ) {
        error_log('get_client_number_from_order: No client_number found, using fallback "000"');
        return '000';
    }

    error_log('get_client_number_from_order: SUCCESS - Returning client_number: ' . $client_number);
    return $client_number;
}
/**
 * =====================================================================
 * Capture the order object EARLY when the document is being initialized.
 * This hook should fire BEFORE invoice number formatting.
 * =====================================================================
 */
add_action( 'wpo_wcpdf_init_document', 'medahead_capture_order_early', 5 );
function medahead_capture_order_early( $document ) {
    global $medahead_current_pdf_order;
    
    // Try to get the order from the document object
    if ( isset( $document->order ) && is_a( $document->order, 'WC_Order' ) ) {
        $medahead_current_pdf_order = $document->order;
        error_log('medahead_capture_order_early: Captured Order ID from document: ' . $document->order->get_id());
    } elseif ( method_exists( $document, 'get_order' ) ) {
        $order = $document->get_order();
        if ( is_a( $order, 'WC_Order' ) ) {
            $medahead_current_pdf_order = $order;
            error_log('medahead_capture_order_early: Captured Order ID via get_order(): ' . $order->get_id());
        }
    } else {
        error_log('medahead_capture_order_early: Could not find order in document object');
        error_log('Document class: ' . get_class($document));
    }
}


// ADD THIS TEMPORARY DIAGNOSTIC FUNCTION
add_action( 'init', 'medahead_diagnose_attendee_data' );
function medahead_diagnose_attendee_data() {
    if ( ! isset( $_GET['diagnose_order'] ) ) {
        return;
    }
    
    $order_id = intval( $_GET['diagnose_order'] );
    
    error_log('======= ATTENDEE DIAGNOSTIC FOR ORDER: ' . $order_id . ' =======');
    
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        error_log('Order not found');
        die('Order not found');
    }
    
    // Get all products in this order
    $items = $order->get_items();
    foreach ( $items as $item ) {
        $product_id = $item->get_product_id();
        error_log('Product ID in order: ' . $product_id);
        
        // Search for ALL attendee posts with this order ID (regardless of product)
        $all_attendees = get_posts([
            'post_type' => 'tribe_wooticket',
            'posts_per_page' => -1,
            'post_status' => 'any',
            'meta_query' => [
                [
                    'key' => '_tribe_wooticket_order',
                    'value' => $order_id,
                ],
            ],
        ]);
        
        error_log('Found ' . count($all_attendees) . ' total attendee posts for this order');
        
        foreach ( $all_attendees as $att ) {
            $att_product = get_post_meta($att->ID, '_tribe_wooticket_product', true);
            $att_event = get_post_meta($att->ID, '_tribe_wooticket_event', true);
            error_log('  Attendee ID: ' . $att->ID . ' | Product: ' . $att_product . ' | Event: ' . $att_event);
        }
    }
    
    die('Check debug.log');
}

/**
 * =====================================================================
 * Add custom placeholder for invoice number in WooCommerce emails
 * =====================================================================
 */

// Step 1: Add the {invoice_number} placeholder to available placeholders

/**
 * =====================================================================
 * Intercept emails with retry mechanism for invoice number
 * =====================================================================
 */
/**
 * UPDATED: Email interception with better error handling
 */
add_filter( 'wp_mail', 'replace_invoice_number_before_sending', 999, 1 );
function replace_invoice_number_before_sending( $args ) {
    try {
        // Only process if the email contains our placeholder
        if ( strpos( $args['subject'], '{invoice_number}' ) === false && 
             strpos( $args['message'], '{invoice_number}' ) === false ) {
            return $args;
        }
        
        error_log('========== Email Interception: Found {invoice_number} placeholder ==========');
        
        // Get the order from global
        global $wc_order_email;
        
        if ( ! isset( $wc_order_email ) || ! is_a( $wc_order_email, 'WC_Order' ) ) {
            error_log('WARNING: No order in global, but invoice_number placeholder exists. Continuing anyway.');
            return $args; // Don't block the email
        }
        
        $order = $wc_order_email;
        $order_id = $order->get_id();
        error_log('Working with Order ID: ' . $order_id);
        
        // Try to get invoice number with retry mechanism
        $invoice_number = '';
        $max_attempts = 3;
        
        for ( $attempt = 1; $attempt <= $max_attempts; $attempt++ ) {
            $fresh_order = wc_get_order( $order_id );
            $invoice_data = $fresh_order->get_meta( '_wcpdf_invoice_number_data', true );
            
            if ( ! empty( $invoice_data ) && is_array( $invoice_data ) && isset( $invoice_data['formatted_number'] ) ) {
                $invoice_number = $invoice_data['formatted_number'];
                error_log("Attempt $attempt: SUCCESS - Found invoice: " . $invoice_number);
                break;
            } else {
                error_log("Attempt $attempt: Invoice not found yet");
                
                if ( $attempt < $max_attempts ) {
                    usleep( 100000 );
                }
            }
        }
        
        // If still no invoice number, use order ID as fallback
        if ( empty( $invoice_number ) ) {
            $invoice_number = '#' . $order_id;
            error_log('FALLBACK: Using order ID: ' . $invoice_number);
        }
        
        // Replace in subject
        if ( strpos( $args['subject'], '{invoice_number}' ) !== false ) {
            $args['subject'] = str_replace( '{invoice_number}', $invoice_number, $args['subject'] );
            error_log('Replaced in subject: ' . $args['subject']);
        }
        
        // Replace in message
        if ( strpos( $args['message'], '{invoice_number}' ) !== false ) {
            $args['message'] = str_replace( '{invoice_number}', $invoice_number, $args['message'] );
            error_log('Replaced in message body');
        }
        
        error_log('========== Email Interception Complete ==========');
        
    } catch ( Exception $e ) {
        error_log('ERROR in replace_invoice_number_before_sending: ' . $e->getMessage());
        // Don't block the email even if our code fails
    }
    
    return $args;
}
/**
 * Store the order in a global variable when WooCommerce emails are sent
 */
add_action( 'woocommerce_email_before_order_table', 'store_order_for_email_interception', 1, 4 );
function store_order_for_email_interception( $order, $sent_to_admin, $plain_text, $email ) {
    global $wc_order_email;
    $wc_order_email = $order;
    error_log('Stored order in global for email: ' . $order->get_id());
}





/**
 * =====================================================================
 * Break long address lines in PDF invoices and credit notes
 * =====================================================================
 */
add_filter( 'wpo_wcpdf_billing_address', 'break_long_address_lines_in_pdf', 10, 2 );
function break_long_address_lines_in_pdf( $address, $document ) {
    // Maximum characters per line before wrapping
    $max_chars = 50; // Adjust this number based on your template width
    
    if ( empty( $address ) ) {
        return $address;
    }
    
    // Split address into lines
    $lines = explode( '<br/>', $address );
    if ( empty( $lines ) ) {
        $lines = explode( '<br>', $address );
    }
    if ( empty( $lines ) ) {
        $lines = explode( "\n", $address );
    }
    
    $new_lines = array();
    
    foreach ( $lines as $line ) {
        // Remove HTML tags for length calculation
        $plain_line = strip_tags( $line );
        
        // If line is longer than max, break it
        if ( mb_strlen( $plain_line ) > $max_chars ) {
            // Use wordwrap to break at word boundaries
            $wrapped = wordwrap( $plain_line, $max_chars, "\n", true );
            $wrapped_lines = explode( "\n", $wrapped );
            
            foreach ( $wrapped_lines as $wrapped_line ) {
                $new_lines[] = trim( $wrapped_line );
            }
        } else {
            $new_lines[] = $line;
        }
    }
    
    // Rejoin with <br/>
    $address = implode( '<br/>', $new_lines );
    
    return $address;
}

/**
 * Also apply to shipping address if needed
 */
add_filter( 'wpo_wcpdf_shipping_address', 'break_long_address_lines_in_pdf', 10, 2 );





/**
 * =====================================================================
 * PERMANENTLY save the customized invoice number to database
 * =====================================================================
 */

/**
 * Modify and save invoice number with client number
 */
/**
 * Modify and save invoice number with client number
 * UPDATED: Prevents double-adding client number
 */
add_filter( 'wpo_wcpdf_invoice_number', 'customize_and_save_invoice_number', 10, 4 );
function customize_and_save_invoice_number( $formatted_number, $number, $document_type, $action ) {
    global $medahead_current_pdf_order;
    
    // Skip in admin/template contexts
    $backtrace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 20 );
    foreach ( $backtrace as $trace ) {
        if ( isset( $trace['class'] ) && strpos( $trace['class'], 'Admin' ) !== false ) {
            return $formatted_number;
        }
        if ( isset( $trace['class'] ) && isset( $trace['function'] ) ) {
            if ( strpos( $trace['class'], 'Settings' ) !== false && $trace['function'] === 'ajax_preview' ) {
                return $formatted_number;
            }
        }
    }
    
    if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && $_REQUEST['action'] === 'wpo_wcpdf_preview' ) {
        return $formatted_number;
    }
    
    // Get order
    if ( ! $medahead_current_pdf_order || ! is_a( $medahead_current_pdf_order, 'WC_Order' ) ) {
        if ( empty( $formatted_number ) ) {
            return $formatted_number;
        }
        
        global $wpdb;
        $order_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key = '_wcpdf_invoice_number_data'
             AND meta_value LIKE %s
             LIMIT 1",
            '%"formatted_number";s:' . strlen($formatted_number) . ':"' . $wpdb->esc_like($formatted_number) . '"%'
        ));
        
        if ( $order_id ) {
            $medahead_current_pdf_order = wc_get_order( $order_id );
        }
    }
    
    if ( ! $medahead_current_pdf_order || ! is_a( $medahead_current_pdf_order, 'WC_Order' ) ) {
        return $formatted_number;
    }
    
    // Get client number
    $client_number = get_client_number_from_order( $medahead_current_pdf_order );
    
    // IMPORTANT: Check if the invoice number already contains the client number
    // Pattern: WS-{client_number}-{year}-{sequential}
    // If it matches this pattern, it's already been processed, so return it as-is
    if ( preg_match('/^WS-' . preg_quote($client_number, '/') . '-\d{4}-\d+$/', $formatted_number) ) {
        error_log('Invoice number already contains client number, skipping: ' . $formatted_number);
        return $formatted_number;
    }
    
    // Build new invoice number
    $number_without_prefix = str_replace('WS-', '', $formatted_number);
    
    if ( preg_match('/^(\d{4})(\d+)$/', $number_without_prefix, $matches) ) {
        $year = $matches[1];
        $sequential = $matches[2];
        $new_number = 'WS-' . $client_number . '-' . $year . '-' . $sequential;
    } else {
        // Already has some format, try to extract year and number from end
        if ( preg_match('/(\d{4})-(\d+)$/', $formatted_number, $matches) ) {
            $year = $matches[1];
            $sequential = $matches[2];
            $new_number = 'WS-' . $client_number . '-' . $year . '-' . $sequential;
        } else {
            // Can't parse, return original
            error_log('Could not parse invoice number: ' . $formatted_number);
            return $formatted_number;
        }
    }
    
    // Save to database
    $order = $medahead_current_pdf_order;
    $invoice_data = $order->get_meta( '_wcpdf_invoice_number_data', true );
    
    if ( ! empty( $invoice_data ) && is_array( $invoice_data ) ) {
        $invoice_data['formatted_number'] = $new_number;
        $order->update_meta_data( '_wcpdf_invoice_number_data', $invoice_data );
        $order->save();
        error_log('SAVED invoice number to database: ' . $new_number . ' for order ' . $order->get_id());
    }
    
    return $new_number;
}


/**
 * Modify and save credit note number with client number
 * UPDATED: Prevents double-adding client number
 */
add_filter( 'wpo_wcpdf_credit_note_number', 'customize_and_save_credit_note_number', 10, 4 );
function customize_and_save_credit_note_number( $formatted_number, $number, $document_type, $action ) {
    global $medahead_current_pdf_order;
    
    // Skip in admin/template contexts
    $backtrace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 20 );
    foreach ( $backtrace as $trace ) {
        if ( isset( $trace['class'] ) && strpos( $trace['class'], 'Admin' ) !== false ) {
            return $formatted_number;
        }
        if ( isset( $trace['class'] ) && isset( $trace['function'] ) ) {
            if ( strpos( $trace['class'], 'Settings' ) !== false && $trace['function'] === 'ajax_preview' ) {
                return $formatted_number;
            }
        }
    }
    
    if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && $_REQUEST['action'] === 'wpo_wcpdf_preview' ) {
        return $formatted_number;
    }
    
    if ( empty( $formatted_number ) ) {
        return $formatted_number;
    }
    
    // Get order
    if ( ! $medahead_current_pdf_order || ! is_a( $medahead_current_pdf_order, 'WC_Order' ) ) {
        global $wpdb;
        $order_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key = '_wcpdf_credit_note_number_data'
             AND meta_value LIKE %s
             LIMIT 1",
            '%"formatted_number";s:' . strlen($formatted_number) . ':"' . $wpdb->esc_like($formatted_number) . '"%'
        ));
        
        if ( ! $order_id ) {
            $order_id = $wpdb->get_var( $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta}
                 WHERE meta_key = '_wcpdf_credit_note_number'
                 AND meta_value = %s
                 LIMIT 1",
                $formatted_number
            ));
        }
        
        if ( $order_id ) {
            $medahead_current_pdf_order = wc_get_order( $order_id );
        }
    }
    
    if ( ! $medahead_current_pdf_order || ! is_a( $medahead_current_pdf_order, 'WC_Order' ) ) {
        return $formatted_number;
    }
    
    // Get client number
    $client_number = get_client_number_from_order( $medahead_current_pdf_order );
    
    // IMPORTANT: Check if already processed
    if ( preg_match('/^WS-STX-' . preg_quote($client_number, '/') . '-\d{4}-\d+$/', $formatted_number) ) {
        error_log('Credit note number already contains client number, skipping: ' . $formatted_number);
        return $formatted_number;
    }
    
    // Build new credit note number
    if ( strpos( $formatted_number, 'WS-' ) === 0 ) {
        $number_without_prefix = str_replace('WS-', '', $formatted_number);
        
        if ( preg_match('/^(\d{4})(\d+)$/', $number_without_prefix, $matches) ) {
            $year = $matches[1];
            $sequential = $matches[2];
            $new_number = 'WS-STX-' . $client_number . '-' . $year . '-' . $sequential;  // <-- THIS LINE
        } else {
            $new_number = $formatted_number;
        }
    } else {
        // Format without prefix: YYYYNNNNN (like 2025090021)
        if ( preg_match('/^(\d{4})(\d+)$/', $formatted_number, $matches) ) {
            $year = $matches[1];
            $sequential = $matches[2];
            $new_number = 'WS-STX-' . $client_number . '-' . $year . '-' . $sequential;  // <-- AND THIS LINE
        } else {
            $new_number = $formatted_number;
        }
    }
    
    // Save to database
    $order = $medahead_current_pdf_order;
    $credit_note_data = $order->get_meta( '_wcpdf_credit_note_number_data', true );
    
    if ( ! empty( $credit_note_data ) && is_array( $credit_note_data ) ) {
        $credit_note_data['formatted_number'] = $new_number;
        $order->update_meta_data( '_wcpdf_credit_note_number_data', $credit_note_data );
        $order->save();
        error_log('SAVED credit note number to database: ' . $new_number . ' for order ' . $order->get_id());
    }
    
    return $new_number;
}



/**
 * =====================================================================
 * Add {{invoice_number}} placeholder for PDF filenames
 * This allows using the full customized invoice number in the plugin's
 * filename settings
 * =====================================================================
 */

/**
 * Register the new placeholder so it appears in the available placeholders list
 */
add_filter( 'wpo_wcpdf_filename_placeholders', 'add_invoice_number_placeholder_for_filename', 10, 3 );
function add_invoice_number_placeholder_for_filename( $placeholders, $document, $order_ids ) {
    // Add our custom placeholder to the list
    $placeholders['invoice_number'] = __( 'Full invoice number with client number', 'woocommerce' );
    
    return $placeholders;
}

/**
 * Replace the {{invoice_number}} placeholder with the actual value
 */
add_filter( 'wpo_wcpdf_template_variables', 'replace_invoice_number_in_filename', 10, 3 );
function replace_invoice_number_in_filename( $variables, $document, $order_id ) {
    // Get the order
    if ( is_array( $order_id ) && ! empty( $order_id ) ) {
        $order_id = reset( $order_id );
    }
    
    $order = wc_get_order( $order_id );
    
    if ( ! $order ) {
        $variables['invoice_number'] = '';
        return $variables;
    }
    
    // Get the document type
    $document_type = $document->get_type();
    
    if ( $document_type === 'invoice' ) {
        // Get invoice number from order meta
        $invoice_data = $order->get_meta( '_wcpdf_invoice_number_data', true );
        
        if ( ! empty( $invoice_data ) && is_array( $invoice_data ) && isset( $invoice_data['formatted_number'] ) ) {
            $variables['invoice_number'] = $invoice_data['formatted_number'];
        } else {
            // Fallback to order number
            $variables['invoice_number'] = $order->get_order_number();
        }
        
    } elseif ( $document_type === 'credit-note' ) {
        // Get credit note number from order meta
        $credit_note_data = $order->get_meta( '_wcpdf_credit_note_number_data', true );
        
        if ( ! empty( $credit_note_data ) && is_array( $credit_note_data ) && isset( $credit_note_data['formatted_number'] ) ) {
            $variables['invoice_number'] = $credit_note_data['formatted_number'];
        } else {
            // Fallback to order number
            $variables['invoice_number'] = $order->get_order_number();
        }
        
    } else {
        // For other document types, use order number
        $variables['invoice_number'] = $order->get_order_number();
    }
    
    error_log('Filename placeholder {{invoice_number}} replaced with: ' . $variables['invoice_number']);
    
    return $variables;
}




/**
 * Corrected debug code - proper parameter handling
 */

add_action( 'woocommerce_email', 'debug_cancelled_email_init', 1 );
function debug_cancelled_email_init( $email_class ) {
    error_log('========== WooCommerce Email System Initialized ==========');
}

add_action( 'woocommerce_order_status_changed', 'debug_order_status_change', 10, 4 );
function debug_order_status_change( $order_id, $old_status, $new_status, $order ) {
    error_log("Order status changed: Order #$order_id from '$old_status' to '$new_status'");
    
    if ( $new_status === 'cancelled' ) {
        error_log('Order cancelled - emails should trigger now');
        
        // Check if emails are enabled
        $mailer = WC()->mailer();
        $emails = $mailer->get_emails();
        
        if ( isset( $emails['WC_Email_Cancelled_Order'] ) ) {
            $cancelled_email = $emails['WC_Email_Cancelled_Order'];
            error_log('Cancelled Order Email - Enabled: ' . ( $cancelled_email->is_enabled() ? 'YES' : 'NO' ));
            error_log('Cancelled Order Email - Recipient: ' . $cancelled_email->get_recipient() );
        }
        
        if ( isset( $emails['WC_Email_Customer_Refunded_Order'] ) ) {
            $refund_email = $emails['WC_Email_Customer_Refunded_Order'];
            error_log('Customer Refunded Email - Enabled: ' . ( $refund_email->is_enabled() ? 'YES' : 'NO' ));
        }
    }
}

// Debug email sending - FIXED: Proper parameter types
add_action( 'woocommerce_email_sent', 'debug_email_actually_sent', 10, 3 );
function debug_email_actually_sent( $return, $email_obj, $email_class ) {
    // Get recipient info safely from the email object
    $recipients = '';
    if ( is_object( $email_obj ) && method_exists( $email_obj, 'get_recipient' ) ) {
        $recipients = $email_obj->get_recipient();
    }
    
    $email_id = '';
    if ( is_object( $email_class ) && isset( $email_class->id ) ) {
        $email_id = $email_class->id;
    }
    
    error_log("Email sent - ID: $email_id, To: $recipients, Result: " . ( $return ? 'SUCCESS' : 'FAILED' ));
}

// Debug email enabled check
add_filter( 'woocommerce_email_enabled_cancelled_order', 'debug_cancelled_email_enabled', 999, 2 );
function debug_cancelled_email_enabled( $enabled, $order ) {
    error_log('Cancelled Order Email - Enabled filter result: ' . ( $enabled ? 'TRUE' : 'FALSE' ));
    return $enabled;
}

// Check if wp_mail is being called
add_filter( 'wp_mail', 'debug_wp_mail_filter', 1 );
function debug_wp_mail_filter( $args ) {
    error_log('wp_mail called - To: ' . $args['to'] . ', Subject: ' . $args['subject']);
    return $args;
}

// Check for wp_mail failures
add_action( 'wp_mail_failed', 'debug_wp_mail_failed' );
function debug_wp_mail_failed( $wp_error ) {
    error_log('wp_mail FAILED: ' . $wp_error->get_error_message());
}






/**
 * =====================================================================
 * Customize the CUSTOMER Cancelled Order Email
 * AGGRESSIVE VERSION: Removes all default content
 * =====================================================================
 */

/**
 * Completely override the email content to remove unwanted text
 */
add_filter( 'woocommerce_email_format_string', 'remove_cancelled_intro_completely', 20, 2 );
function remove_cancelled_intro_completely( $string, $email ) {
    if ( isset( $email->id ) && $email->id === 'customer_cancelled_order' ) {
        // Remove the default "Your order has been cancelled" text
        $string = str_replace( 'Deine Bestellung', '', $string );
        $string = str_replace( 'wurde storniert:', '', $string );
        $string = str_replace( 'wurde storniert', '', $string );
        $string = str_replace( 'has been cancelled', '', $string );
    }
    return $string;
}

/**
 * Remove the default heading
 */
add_filter( 'woocommerce_email_heading_customer_cancelled_order', 'remove_customer_cancelled_heading', 10, 2 );
function remove_customer_cancelled_heading( $heading, $order ) {
    return ''; 
}



/**
 * Remove the Webtoffee decorator automatic Bestellnummer line
 * FIXED: Corrected parameter count
 */
add_filter( 'woocommerce_mail_content', 'remove_duplicate_bestellnummer_from_cancelled', 999, 2 );
function remove_duplicate_bestellnummer_from_cancelled( $content, $email = null ) {
    // Safety check: make sure $email is set and has an id property
    if ( isset( $email->id ) && $email->id === 'customer_cancelled_order' ) {
        // Remove the automatically added Bestellnummer line
        // This regex removes the H2 tag containing "Bestellnummer"
        $content = preg_replace( '/<h2[^>]*>\s*\(Bestellnummer[^<]+<\/h2>/i', '', $content );
    }
    return $content;
}
/**
 * Customize the footer
 */
add_filter( 'woocommerce_email_additional_content_customer_cancelled_order', 'customize_customer_cancelled_additional_content', 10, 3 );
function customize_customer_cancelled_additional_content( $additional_content, $order, $email ) {
    return '
<p style="font-size: 12px; color: #777; margin-top: 25px;">
  Es gelten die AGB der MEDahead Gesellschaft für medizinische Information m.b.H. (<a href="https://medahead-fortbildung.at/wp-content/uploads/2025/09/MEDahead-AGB_2023.pdf" style="color: #777; text-decoration: underline;">Link zum PDF</a>)
</p>

<p style="margin: 16px 0;">
  Mit freundlichen Grüßen<br>
  Ihr MEDahead Team
</p>

<hr style="border: none; border-top: 1px solid #e0e0e0; margin: 25px 0;">

<div style="text-align: center; font-size: 12px; color: #777;">
  <p style="margin: 0;">
    <strong>MEDahead Gesellschaft für medizinische Information m.b.H.</strong><br>
    Part of Futuro Publishing Group<br>
    Seidengasse 9/Top 1.3<br>
    A-1070 Wien<br>
    Tel: (+43) 1 607 02 33-0<br>
    Fax: (+43) 1 607 02 33-67<br>
    E-Mail: office@medahead.at
  </p>
</div>';
}

/**
 * Change the subject
 */
add_filter( 'woocommerce_email_subject_customer_cancelled_order', 'customize_customer_cancelled_subject', 10, 2 );
function customize_customer_cancelled_subject( $subject, $order ) {
    $invoice_data = $order->get_meta( '_wcpdf_invoice_number_data', true );
    
    if ( ! empty( $invoice_data ) && is_array( $invoice_data ) && isset( $invoice_data['formatted_number'] ) ) {
        $invoice_number = $invoice_data['formatted_number'];
    } else {
        $invoice_number = $order->get_order_number();
    }
    
    return sprintf( 'Stornierung – Rechnungsnummer %s', $invoice_number );
}



/**
 * Remove "Hello" greeting and "Deine Bestellung wurde storniert" from the email content
 * This runs on the entire email HTML before it's sent
 */
add_filter( 'woocommerce_mail_content', 'remove_hello_and_cancelled_text_from_email', 10, 2 );
function remove_hello_and_cancelled_text_from_email( $content, $email = null ) {
    // Only for customer cancelled order emails
    if ( ! isset( $email->id ) || $email->id !== 'customer_cancelled_order' ) {
        return $content;
    }
    
    // Remove "Hello {name}," in various formats
    $content = preg_replace( '/Hello\s+[^,]+,\s*/i', '', $content );
    $content = preg_replace( '/Hallo\s+[^,]+,\s*/i', '', $content );
    
    // Remove "Deine Bestellung #123 wurde storniert:" and variations
    $content = preg_replace( '/Deine\s+Bestellung\s+#?\d+\s+wurde\s+storniert:?\s*/i', '', $content );
    $content = preg_replace( '/Your\s+order\s+#?\d+\s+has\s+been\s+cancelled:?\s*/i', '', $content );
    
    // Also remove just in case there are line breaks
    $content = preg_replace( '/Hello\s+[^,]+,\s*<br\s*\/?>/i', '', $content );
    $content = preg_replace( '/Deine\s+Bestellung[^<]*<br\s*\/?>/i', '', $content );
    
    return $content;
}

/**
 * Alternative: Remove the entire email intro section
 * This targets the paragraph containing the cancellation text
 */
add_filter( 'woocommerce_mail_content', 'remove_cancelled_intro_paragraph', 15, 2 );
function remove_cancelled_intro_paragraph( $content, $email = null ) {
    if ( ! isset( $email->id ) || $email->id !== 'customer_cancelled_order' ) {
        return $content;
    }
    
    // Remove any paragraph that contains "wurde storniert"
    $content = preg_replace( '/<p[^>]*>.*?wurde\s+storniert.*?<\/p>/is', '', $content );
    
    return $content;
}

/**
 * Force remove the email heading completely
 */
add_filter( 'woocommerce_email_heading_customer_cancelled_order', 'force_remove_heading', 999, 2 );
function force_remove_heading( $heading, $order ) {
    return '';
}


