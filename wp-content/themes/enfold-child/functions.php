<?php

/**
 *
 * @src     enfold-child/functions.php
 * @desc        Starting Point of the Theme, Handles Includes of Files
 * @author      fnsch @PROMAN
 * @version     0.1.1
 * @since
 * changes:
 *      2025-04-10 Added Include for GA4 Tracker
 *      2025-03-19 Added include for Revolution Slider
 *      2024-07-17 Added Backend functions include
 *      2024-05-15 Refactored the Code and put som Actions/Functions into their separate files un /functions
 *
 */

// Ensure the logs directory exists
    $enfold_child_log_dir = get_stylesheet_directory() . '/logs';
    if ( ! file_exists( $enfold_child_log_dir ) ) {
        if (!@mkdir( get_stylesheet_directory() . '/logs', 0755, true )) {
            $error = error_get_last();
            // error_log('MEDAHEAD: '. $error['message']);
        }
        // error_log('MEDAHEAD: log folder does not exist: ' . $enfold_child_log_dir);
    } else {
        // error_log('MEDAHEAD: log folder does exist: ' . $enfold_child_log_dir);
    }

// Defines Constants
    include_once('functions/defines.php');

// Backend Custom Functions
    include_once ('functions/admin.php');

// Google Analytics Custom Events
    include_once('functions/tracker/ga4.php');

// Handles Enques for css and js
    include_once ('functions/enqueues.php');

// Small Snippets that "fix" things, Load Theme Textdomain
    include_once ('functions/fixes.php');

// Add Custom Functions for: Tribe - Events Calendar and Tickets
    include_once ('functions/Tribe/tribe.php');

// Custom Class for Events Series
    include_once ('functions/EventSeries.php');

// Custom Functions for the Revolution Slider
    include_once ('functions/revolution_slider.php');

// Template Redirects
    include_once ('config-events-calendar/config.php');

// Add Check Arztnummer Ajax
    include_once ('functions/check_arztnummer.php');

// Woocommerce Custom Functions
    include_once ('functions/woocommerce.php');

// Extended Users Class, for Eyepin, User Profile, Registration
    include_once ('functions/MedaheadUser.php');
    include_once ('functions/registration/registration.php');
    



// EyePin Newsletter Custom Functions
include_once ('functions/eyepin/MA_eyepin_functions.php');
// Rest Routes and Ajax Call
    include_once ('functions/eyepin/MA_eyepin_ajax.php');
    
// woocommerce pdf style for invocie
include_once ('woocommerce/pdf/ProMan/template-functions.php');

// woocommerce custom fields
include_once ('woocommerce/myaccount/custom_fields.php');

// woocommerce customize order status
include_once ('woocommerce/checkout/order_status.php');

// special order / process for refound and on hold emails 
include_once ('woocommerce/emails/custom-email-process.php');

add_action('template_redirect', function () {
    ob_start();
});

global $client_number;
function set_Client_number($event_id){
    global $client_number;
    $client_id = get_field('field_6536371ca42a9', $event_id );
    $client_number = $client_id;
    return $client_number;
}
add_action('wp_loaded', function() {
    global $client_number;
    $event_id = get_the_ID();
    // Do something with $client_number
    set_Client_number($event_id);

});
/* Gravity Forms für Editoren */
function add_grav_forms(){
    $role = get_role('editor');
    $role->add_cap('gform_full_access');
}
add_action('admin_init','add_grav_forms');


add_action( 'ava_main_header', 'enfold_customization_header_widget_area' );
function enfold_customization_header_widget_area() {
    dynamic_sidebar( 'header' );
}

/* Keine Beiträge erstellen durch Gravity Forms */
add_filter( 'gform_disable_post_creation', 'disable_post_creation', 10, 3 );
function disable_post_creation( $is_disabled, $form, $entry ) {
    return true;
}

/* Textänderung für PW-geschützte Seiten */
add_filter( 'gettext', 'pix_filter_gettext', 10, 3 );
function pix_filter_gettext( $translated, $original, $domain ) {

    if ( $translated == "Dieser Inhalt ist passwortgeschützt. Um ihn anzuschauen, gib dein Passwort bitte unten ein:" ) {
        $translated = "Dieser Inhalt ist passwortgeschützt. Um ihn anzuzeigen, geben Sie bitte unten Ihr Passwort ein:";
    }

    return $translated;
}




add_filter('wpseo_title','my_custom_seotitles');
function my_custom_seotitles($title) {
    global $wp_query;
    if(  tribe_is_photo() && !is_tax() ) { // Photo View Page
        return 'Fortbildungskalender | Medahead Fortbildung';
    }
}

function modify_user_contact_methods( $user_contact ) {
    // Add user contact methods
    $user_contact['oak']   = __( 'ÖÄK-Nummer' );
    return $user_contact;
}
add_filter( 'user_contactmethods', 'modify_user_contact_methods' );

function wpb_sender_email( $original_email_address ) {
    return 'office@medahead.at';
}

// Function to change sender name
function wpb_sender_name( $original_email_from ) {
    return 'MEDahead';
}
// Hooking up our functions to WordPress filters
add_filter( 'wp_mail_from', 'wpb_sender_email' );
add_filter( 'wp_mail_from_name', 'wpb_sender_name' );


//////////////////////// Dejan
add_action( 'admin_enqueue_scripts', 'disable_google_maps_admin', 100 );

function disable_google_maps_admin() {
    wp_dequeue_script( 'google-maps' ); // Replace 'google-maps' with the handle used to enqueue Google Maps
}
add_action( 'wp_enqueue_scripts', 'disable_tribe_google_maps', 100 );

function disable_tribe_google_maps() {
    wp_dequeue_script( 'tribe_events_google_maps_api' );
}


/*
add_action('after_setup_theme', function() {
    if(is_child_theme()) remove_action('tribe_events_template', 'avia_events_tempalte_paths', 10, 2);
});

add_action('tribe_events_template', 'avia_events_template_paths_mod', 10, 2);
function avia_events_template_paths_mod($file, $template)
{
    $redirect = array('default-template.php', 'single-event.php');
    if(in_array($template, $redirect))
    {
        $file = get_stylesheet_directory() . "/tribe-events/views/".$template;
    }
    return $file;
}
*/



///////  limit ticket purchases to 1
/*add_filter( 'tribe_tickets_get_ticket_max_purchase', 'limit_ticket_quantity_to_one', 10, 4 );
function limit_ticket_quantity_to_one( $available_at_a_time, $ticket, $event, $ticket_id )
{
    return 1;
}*/

/*add_filter( 'tribe_tickets_get_ticket_max_purchase', function( $stock ) {
    if ( $stock < 1 ) {
        return $stock;
    }
    return 1;
} );*/

/*
function add_custom_checkbox_after_hide_data() {
    ?>
    <div class="tribe-tickets-meta-field__item">
        <input type="checkbox" id="custom_checkbox" name="custom_checkbox" value="yes">
        <label for="custom_checkbox">Your custom checkbox label here.</label>
    </div>
    <?php
}
add_action('tribe_tickets_after_attendee_info', 'add_custom_checkbox_after_hide_data');

*/



add_filter('wf_generate_invoice_number', 'customize_woocommerce_invoice_number', 10, 2);
function customize_woocommerce_invoice_number($invoice_number, $order) {
    // Get the current date
    $date = new DateTime();
    $year_month = $date->format('Ym');

    // Generate or retrieve a sequential number for the invoice in that month
    // Here, replace this logic to pull the actual sequential number from your database or other source
    $sequential_number = str_pad(get_sequential_number(), 4, '0', STR_PAD_LEFT);

    // Retrieve the unique course number from the order meta or another source
    // Replace this with your logic to get the actual unique course number
    $unique_course_number = get_unique_course_number($order);

    // Generate the custom invoice number
    $custom_invoice_number = $year_month . '-' . $sequential_number . '-' . $unique_course_number;

    return $custom_invoice_number;
}

// Dummy function to demonstrate getting a sequential number, replace with your database logic
function get_sequential_number() {
    // Your logic to get the sequential number goes here
    return '1002';
}

// Dummy function to demonstrate getting a unique course number, replace with your actual logic
function get_unique_course_number($order) {
    // Your logic to get the unique course number goes here
    return '12345';
}

add_filter('woocommerce_order_number', 'custom_woocommerce_order_number', 1, 2);
function custom_woocommerce_order_number($old_order_number, $order) {
    // Get the order ID
    $order_id = $order->get_id();

    // Retrieve the Product IDs from the order items
    $items = $order->get_items();
    $product_ids = array();
    foreach ($items as $item) {
        $product_ids[] = $item->get_product_id();
    }
    $product_id_str = implode('-', $product_ids);

    // Retrieve the Event ID from the order meta or any other source
    // Replace this with your logic to get the actual Event ID
    // $event_id = get_post_meta($order_id, '_event_id', true);
    $event_id ='555555';
    // Create a new order number
    $new_order_number = '-' . $product_id_str ;

    return $new_order_number;
}

add_action( 'wpo_wcpdf_after_order_data', 'display_extra_field_after_order_data', 10, 2 );
function display_extra_field_after_order_data( $template_type, $order ) {
    $extra_field = get_option('wpo_wcpdf_settings_general');
    $extra_field_value = isset($extra_field['extra_2']['default']) ? $extra_field['extra_2']['default'] : '';
    if( !empty($extra_field_value) ){
        ?>
        <tr class="extra-field">
            <th>Extra Field:</th>
            <td><?php echo $extra_field_value; ?></td>
        </tr>
        <?php
    }
}
//add_theme_support( 'deactivate_tribe_events_calendar' );

// Add Custom date Fields to the Event Editor
// add_action( 'add_meta_boxes', 'add_custom_event_meta_box', 30 );
function add_custom_event_meta_box() {
    global $post;
    if( 'tribe_events' === $post->post_type ) {
        add_meta_box( 'custom-event-fields', 'Event is viewable from:', 'render_custom_event_meta_box', 'tribe_events', 'normal', 'high' );
    }
}
function render_custom_event_meta_box( $post ) {
    $start_datetime = get_post_meta( $post->ID, '_custom_start_datetime', true );
    $end_datetime = get_post_meta( $post->ID, '_custom_end_datetime', true );

    // Convert WordPress datetime format to datetime-local input format
    $start_datetime = str_replace( ' ', 'T', $start_datetime );
    $end_datetime = str_replace( ' ', 'T', $end_datetime );

    wp_nonce_field( 'custom_event_fields_nonce_action', 'custom_event_fields_nonce' );
    ?>
    <label for="custom_start_datetime">Start:</label>
    <input type="datetime-local" name="custom_start_datetime" value="<?php echo esc_attr( $start_datetime ); ?>" />

    <label for="custom_end_datetime">Ende:</label>
    <input type="datetime-local" name="custom_end_datetime" value="<?php echo esc_attr( $end_datetime ); ?>" />
    <?php
}

// Save the Custom date  Fields
// add_action( 'save_post_tribe_events', 'save_custom_event_fields' );
function save_custom_event_fields( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! isset( $_POST['custom_event_fields_nonce'] ) || ! wp_verify_nonce( $_POST['custom_event_fields_nonce'], 'custom_event_fields_nonce_action' ) ) {
        return;
    }
    if ( isset( $_POST['custom_start_datetime'] ) ) {
        // Convert datetime-local input format to WordPress datetime format
        $start_datetime = str_replace( 'T', ' ', $_POST['custom_start_datetime'] ) . ':00';
        update_post_meta( $post_id, '_custom_start_datetime', sanitize_text_field( $start_datetime ) );
    }
    if ( isset( $_POST['custom_end_datetime'] ) ) {
        // Convert datetime-local input format to WordPress datetime format
        $end_datetime = str_replace( 'T', ' ', $_POST['custom_end_datetime'] ) . ':00';
        update_post_meta( $post_id, '_custom_end_datetime', sanitize_text_field( $end_datetime ) );
    }
}
// add_filter( 'tribe_events_views_v2_view_repository_args', 'tec_exclude_events_based_on_datetime', 10, 3 );
function tec_exclude_events_based_on_datetime( $repository_args, $context, $view ) {
    // Get events that fall within the custom datetime range
    $args = array(
        'post_type'      => 'tribe_events',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => array(
            'relation' => 'AND',
            array(
                'key'     => '_custom_start_datetime',
                'value'   => current_time( 'Y-m-d H:i:s' ),
                'compare' => '<='
            ),
            array(
                'key'     => '_custom_end_datetime',
                'value'   => current_time( 'Y-m-d H:i:s' ),
                'compare' => '>='
            )
        )
    );
    $events_to_exclude = get_posts( $args );

    if ( isset( $repository_args['post__not_in'] ) ) {
        $repository_args['post__not_in'] = array_merge( $repository_args['post__not_in'], $events_to_exclude );
    } else {
        $repository_args['post__not_in'] = $events_to_exclude;
    }
    return $repository_args;
}

////////// woocomerce shop redirect
function redirect_woocommerce_shop_to_events_calendar() {
    if ( is_shop() ) { // Check if it's the WooCommerce shop page
        wp_redirect( get_post_type_archive_link('tribe_events') ); // Redirect to The Events Calendar archive page
        exit;
    }
}
add_action('template_redirect', 'redirect_woocommerce_shop_to_events_calendar');

/////////
///
///
///
function zero_ticket_price_on_single_event() {
    global $post;
    if ( function_exists( 'tribe_get_event' ) && tribe_is_event( $post ) && is_single() ) {
        $tickets = Tribe__Tickets__Tickets::get_all_event_tickets( $post->ID );
        foreach ( $tickets as $ticket ) {
            if( $ticket->price == 0){
                echo '<style>.tribe-tickets__tickets-sale-price { display: none !important; }</style>';
                echo '<style>.woocommerce-price-suffix{ display: none !important; }</style>';
            }

            else{

                echo '<style>.tribe-tickets__tickets-sale-price { display: block !important; }</style>';
                echo '<style>.woocommerce-price-suffix{ display: none !important; }</style>';
            };
        }
    }
}
add_action( 'tribe_template_before_include:tickets/v2/tickets/item/extra/price', 'zero_ticket_price_on_single_event' );


//////
///
/*
function send_custom_event_email($event_id) {
    global $post;
    // Fetch event details and recipient information
    $event_title = get_the_title($post->ID);
    $recipient_email = 'dejan.simic@proman.at';

    // Create your custom email content
    $subject = 'Custom Event Notification-z3';
    $message = "Hello,\n\nAn event titled '$event_title' has been created.";

    // Send the email
    wp_mail($recipient_email, $subject, $message);
}
function send_custom_ticket_purchase_email($order_id) {
    // Get the order object
    $order = wc_get_order($order_id);

    // Check if the order contains event tickets
    $tickets = tribe_get_tickets_from_order($order);

    if (!empty($tickets)) {
        // Extract relevant event or ticket information
        // Customize your email content here
        $subject = 'Custom Ticket Purchase Confirmation';
        $message = 'Thank you for your ticket purchase z3.';

        // Get the recipient's email address (customer)
        $recipient_email = $order->get_billing_email();

        // Send the custom email
        wp_mail($recipient_email, $subject, $message);
    }
}

add_action('woocommerce_order_status_completed', 'send_custom_ticket_purchase_email');
*/
/*
function send_custom_ticket_purchase_email($order_id) {
    $order = wc_get_order($order_id);

    // Check if the order contains event tickets (customize as needed)
    $tickets_found = false;
    foreach ($order->get_items() as $item) {
        if (strpos($item->get_name(), 'Ticket') !== false) {
            $tickets_found = true;
            break;
        }
    }

    if ($tickets_found) {
        $email_subject = 'Custom Ticket Purchase Confirmation';
        $email_content = 'Thank you for purchasing your ticket(s).';

        // Send your custom email here
        wp_mail($order->get_billing_email(), $email_subject, $email_content);
    }
}

add_action('woocommerce_new_order', 'send_custom_ticket_purchase_email');




/////
add_action( 'init', 'wootickets_stop_sending_email' );
function wootickets_stop_sending_email() {
    if ( class_exists( 'Tribe__Tickets_Plus__Commerce__WooCommerce__Main' ) ) {
        $woo = Tribe__Tickets_Plus__Commerce__WooCommerce__Main::get_instance();
        remove_filter( 'woocommerce_email_classes', array( $woo, 'add_email_class_to_woocommerce' ) );
    }
}
*/

/*// Add a custom action hook when order is completed
add_action('woocommerce_order_status_completed', 'send_custom_email_on_completed_order', 10, 1);
function send_custom_email_on_completed_order($order_id) {
    // Get the order object
    $order = wc_get_order($order_id);

    // Ensure the order is valid
    if (!$order) {
        return;
    }

    // Get the customer email
    $customer_email = $order->get_billing_email();

    // Subject and content for the custom email
    $subject = 'Your Custom Subject';
    $message = 'Your Custom Message';

    // Send the email
    wp_mail($customer_email, $subject, $message);
}*/

add_filter('custom_emails_triggers', 'add_custom_email_trigger');
function add_custom_email_trigger($triggers) {
    // Add your custom trigger
    $triggers[] = 'woocommerce_order_status_completed|Order Completed';

    return $triggers;
}


////// redirection to welcome page after register

function custom_registration_redirect() {
    return home_url( '/welcome/' );
}
add_filter( 'registration_redirect', 'custom_registration_redirect' );

/////// custom welcome mail and pass create


function custom_wp_new_user_notification_email( $wp_new_user_notification_email, $user, $blogname ) {
    $key = get_password_reset_key( $user );
    $reset_link = network_site_url("wp-login.php?action=rp&key=$key&login=" . rawurlencode($user->user_login), 'login');

    $wp_new_user_notification_email['subject'] = sprintf( 'Willkommen bei %s', $blogname );
    $wp_new_user_notification_email['headers'] = array('Content-Type: text/html; charset=UTF-8');
    $wp_new_user_notification_email['message'] = 'Sehr geehrter Herr/Frau ' . $user->display_name . ',<br><br>';
    $wp_new_user_notification_email['message'] .= 'Sie haben erfolgreich ein MEDahead-Fortbildungs-Konto erstellt. Damit können Sie alle MEDahead Veranstaltungen, an denen Sie interessiert sind speichern und sich auch erst zu einem späteren Zeitpunkt anmelden. Zusätzlich werden Ihre Informationen automatisch ausgefüllt, um den Anmeldeprozess zu erleichtern.<br><br>';
    $wp_new_user_notification_email['message'] .= 'Wir freuen uns, Sie bei unseren Fortbildungen begrüßen zu dürfen und stehen bei Fragen gerne zur Verfügung.<br><br>';
    $wp_new_user_notification_email['message'] .= 'Sollten Sie sich nicht zu diesem Portal angemeldet haben, senden Sie bitte ein Mail an: office@medahead.at<br>';
    $wp_new_user_notification_email['message'] .= '<br><br>Bitte klicken Sie auf folgenden Link, um Ihr Passwort zu erstellen (oder zurückzusetzen): <a href="' . $reset_link . '">Passwort erstellen</a><br><br>';
    $wp_new_user_notification_email['message'] .= 'Mit freundlichen Grüßen<br>Ihr MEDahead Team<br>MEDahead Gesellschaft für medizinische Information m.b.H.<br>Part of Futuro Publishing Group<br>Seidengasse 9/Top 1.3, 1070 Wien, Tel: 01/607 02 33-0<br>office@medahead.at | www.medahead.at';
    return $wp_new_user_notification_email;
}
add_filter( 'wp_new_user_notification_email', 'custom_wp_new_user_notification_email', 10, 3 );


// Skip the Queue
add_filter( 'shopmagic/core/queue/avoid_queue', '__return_true' );


///// attach invoice
///
/// https://docs.shopmagic.app/article/1180-dynamic-email-attachments
add_filter('shopmagic/core/email/attachments', 'attach_pdf_invoice_to_shopmagic_email', 10, 4);
function attach_pdf_invoice_to_shopmagic_email($attachments, $email, $automation, $placeholder_data) {
    // Assuming $placeholder_data contains order information
    $order = $placeholder_data['order'];

    if ($order && function_exists('get_invoice_pdf_function')) { // Replace with actual function to get invoice PDF
        $invoice_pdf_path = get_invoice_pdf_function($order->get_id()); // Get the PDF file path
        if (file_exists($invoice_pdf_path)) {
            $attachments[] = $invoice_pdf_path;
        }
    }
    return $attachments;
}

/*
add_action('tribe_tickets_rsvp_before_order_processing', function($data) {
    // Convert $data to a string format, e.g., JSON
    $dataString = is_array($data) ? json_encode($data) : var_export($data, true);

    $email = $data['tribe_tickets'][$data['ticket_id']]['attendees'][0]['email'] ?? '';
    $full_name = $data['tribe_tickets'][$data['ticket_id']]['attendees'][0]['full_name'] ?? '';
    $email = $data['tribe_tickets'][$data['ticket_id']]['attendees'][0]['email'] ?? '';

    if ($email) {
        update_option('my_custom_email_storage', $email);
    }

    $emailx = get_option('my_custom_email_storage', '');

    // Prepare email parameters
    $to = 'dejan.simic@proman.at';
    $subject = 'Test - RSVP Data';
    $body = "Test email sent due to tribe_tickets_rsvp_before_order_processing action. Data: \n" . $emailx;

    // Send the email
    wp_mail($to, $subject, $body);
});*/


add_action('admin_head', function() {
    // Aktuellen Benutzernamen abrufen
    $current_user = wp_get_current_user();
    $username = $current_user->user_login;
    
    // Liste der Benutzer, die Benachrichtigungen sehen dürfen
    $allowed_users = array('fnsch', 'Proman');
    
    // Wenn der aktuelle Benutzer NICHT in der Liste ist, Benachrichtigungen ausblenden
    if (!in_array($username, $allowed_users)) {
        echo '<style>
            .notice, .update-nag, .updated, .error, .is-dismissible { 
                display: none !important; 
            }
        </style>';
    }
});