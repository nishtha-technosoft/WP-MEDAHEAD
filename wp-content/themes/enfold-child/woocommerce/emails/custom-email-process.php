<?php
/**
 * Debug and fix the German content injection
 */

add_action('woocommerce_order_fully_refunded', 'medahead_simple_refund_email', 10, 2);
add_action('woocommerce_order_partially_refunded', 'medahead_simple_refund_email', 10, 2);
function medahead_simple_refund_email($order_id, $refund_id) {
    // Prevent duplicates
    $transient_key = 'medahead_simple_refund_' . $order_id . '_' . $refund_id;
    if (get_transient($transient_key)) {
        return;
    }
    set_transient($transient_key, true, 300);
    
    error_log("Medahead: Simple refund email for order $order_id, refund $refund_id");
    
    $order = wc_get_order($order_id);
    $refund = wc_get_order($refund_id);
    
    if (!$order || !$refund) {
        return;
    }
    
    // Set a global flag so we know we're processing our refund
    $GLOBALS['medahead_processing_refund'] = array(
        'order_id' => $order_id,
        'refund_id' => $refund_id,
        'customer_name' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name())
    );
    
    // Add multiple hooks to catch the email at different points
    add_action('woocommerce_email_before_order_table', 'medahead_inject_german_content_debug', 1, 4);
    add_filter('woocommerce_email_subject_customer_refunded_order', 'medahead_german_subject', 10, 2);
    add_filter('woocommerce_email_heading_customer_refunded_order', 'medahead_german_subject', 10, 2);
    
    // Also try to hook into the email content directly
    add_filter('woocommerce_mail_content', 'medahead_replace_email_content', 10, 1);
}

// Debug version that logs when it's called
function medahead_inject_german_content_debug($order, $sent_to_admin, $plain_text, $email) {
    error_log("Medahead DEBUG: Hook called - Email ID: " . ($email->id ?? 'unknown') . ", Sent to admin: " . ($sent_to_admin ? 'yes' : 'no'));
    
    if ($email && isset($email->id) && $email->id === 'customer_refunded_order' && !$sent_to_admin) {
        error_log("Medahead: Injecting German content");
        
        $refund_data = $GLOBALS['medahead_processing_refund'] ?? null;
        if (!$refund_data) {
            error_log("Medahead: No refund data found, using order data");
            $customer_full_name = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
        } else {
            $customer_full_name = $refund_data['customer_name'];
        }
        
        ?>
        <style type="text/css">
            /* More aggressive hiding of default content */
            .woocommerce-email-order-details__text,
            .email-order-details p:first-child,
            .wc-forward p:first-child,
            td[valign="top"] p:first-child,
            #body_content_inner p:first-child {
                display: none !important;
            }
            .medahead-german-content {
                margin-bottom: 20px;
            }
        </style>
        
        <div class="medahead-german-content">
            <p>Guten Tag <?php echo esc_html($customer_full_name); ?>,</p>
            <p>wir bestätigen Ihnen hiermit, dass Ihre Bestellung <strong>storniert wurde</strong>.</p>
            <p>Anbei finden Sie bitte das PDF zur Stornierung und untenstehend finden Sie alle Details im Überblick.</p>
            <p>Der bereits überwiesene Betrag wird Ihnen abzüglich anfallender Überweisungsspesen <strong>zurückerstattet</strong>. Je nach Bankinstitut kann es einige Werktage dauern, bis der Betrag sichtbar gutgeschrieben wird.</p>
        </div>
        
        <?php
        error_log("Medahead: German content injected successfully");
        
        // Remove the hook to prevent multiple injections
        remove_action('woocommerce_email_before_order_table', 'medahead_inject_german_content_debug', 1);
    } else {
        error_log("Medahead: Hook conditions not met - Email ID: " . ($email->id ?? 'none') . ", Admin: " . ($sent_to_admin ? 'yes' : 'no'));
    }
}

// Try to replace content at the mail level
function medahead_replace_email_content($content) {
    if (isset($GLOBALS['medahead_processing_refund'])) {
        error_log("Medahead: Attempting to replace email content");
        
        // Check if this is a refund email by looking for specific text
        if (strpos($content, 'has been') !== false && strpos($content, 'refunded') !== false) {
            error_log("Medahead: Found refund email content, replacing");
            
            $refund_data = $GLOBALS['medahead_processing_refund'];
            $customer_name = $refund_data['customer_name'];
            
            // Replace the English greeting with German
            $german_greeting = "<p>Guten Tag " . esc_html($customer_name) . ",</p>
<p>wir bestätigen Ihnen hiermit, dass Ihre Bestellung <strong>storniert wurde</strong>.</p>
<p>Anbei finden Sie bitte das PDF zur Stornierung und untenstehend finden Sie alle Details im Überblick.</p>
<p>Der bereits überwiesene Betrag wird Ihnen abzüglich anfallender Überweisungsspesen <strong>zurückerstattet</strong>. Je nach Bankinstitut kann es einige Werktage dauern, bis der Betrag sichtbar gutgeschrieben wird.</p>";
            
            // Try to replace the English text
            $patterns = array(
                '/Hi [^,]+,[\s\S]*?has been.*?refunded.*?reference:/i',
                '/Your order.*?has been.*?refunded.*?reference:/i'
            );
            
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $content)) {
                    $content = preg_replace($pattern, $german_greeting, $content);
                    error_log("Medahead: Replaced English content with German");
                    break;
                }
            }
        }
        
        // Clean up after processing
        unset($GLOBALS['medahead_processing_refund']);
        remove_filter('woocommerce_mail_content', 'medahead_replace_email_content', 10);
    }
    
    return $content;
}

// Use your configured German subject
function medahead_german_subject($subject, $order) {
    $email_settings = get_option('woocommerce_customer_refunded_order_settings', array());
    $order_number = $order->get_order_number();
    
    if (!empty($email_settings['subject_partial'])) {
        return str_replace('{order_number}', $order_number, $email_settings['subject_partial']);
    }
    
    return "Bestätigung Ihrer Rückerstattung – Bestellnummer $order_number";
}

// Debug all email hooks to see what's happening
add_action('woocommerce_email_before_order_table', 'medahead_debug_all_email_hooks', 999, 4);
function medahead_debug_all_email_hooks($order, $sent_to_admin, $plain_text, $email) {
    error_log("Medahead DEBUG ALL: Email hook fired - ID: " . ($email->id ?? 'unknown') . ", Admin: " . ($sent_to_admin ? 'yes' : 'no') . ", Plain: " . ($plain_text ? 'yes' : 'no'));
}