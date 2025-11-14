<?php
/**
* Template Name: Reports_ALLCOURSES
*/

// Include the allowed user IDs
require_once('inc/allowed_user_ids.php'); // Make sure this path is correct

// Include PhpSpreadsheet - Ensure vendor path is correct relative to your project root
require_once ABSPATH . 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate; // Added Coordinate class

global $wpdb;


// --- Access Control ---
$current_user_id = get_current_user_id();
$is_allowed = false;
if (
    in_array($current_user_id, UserIdsGroups::$ReportingAllowedUserIds) ||
    current_user_can('administrator') ||
    current_user_can('editor')
) {
    $is_allowed = true;
}

if (!$is_allowed) {
    wp_safe_redirect(home_url()); // Use wp_safe_redirect
    exit;
}

// --- Fetch Unique Events for the Filter Dropdown ---
$event_filter_query = "
SELECT DISTINCT
    e.EventID,
    e.EventTitle
FROM
    (
        SELECT
            p.ID AS EventID,
            p.post_title AS EventTitle
        FROM
            {$wpdb->prefix}posts p
        JOIN
            {$wpdb->prefix}tec_events te ON p.ID = te.post_id
        WHERE
            p.post_type = 'tribe_events'
    ) AS e
INNER JOIN (
    SELECT DISTINCT meta_value AS EventID 
    FROM {$wpdb->prefix}postmeta 
    WHERE meta_key IN ('_tribe_rsvp_event', '_tribe_wooticket_event')
) AS event_tickets ON e.EventID = event_tickets.EventID
ORDER BY
    e.EventTitle ASC
";
$events_for_filter = $wpdb->get_results($event_filter_query);
if ($wpdb->last_error) {
    error_log('Database error fetching events for filter: ' . $wpdb->last_error);
    $events_for_filter = [];
}

// --- Filter Handling ---
$selected_event_id = null;
if (isset($_GET['event_id']) && is_numeric($_GET['event_id'])) {
    $selected_event_id = (int) $_GET['event_id'];
}

// --- Define the Main Query Components ---
$select_fields = "
    e.EventID,
    e.EventTitle,
    e.start_date,
    e.end_date,
    e.GoToWebinarID,
    e.is_english_event,
    t.TicketID AS TicketID,
    t.AttendeeTitle AS AttendeeRecordTitle,
    template_ticket.post_title AS TicketTypeName,
    t.TicketDescription AS TicketDescription,
    t.RegistrationDate AS RegistrationDate,
    attendee_status.meta_value AS RSVPStatus,
    attendee_security_code.meta_value AS SecurityCode,
    attendee_order.meta_value AS OrderID,
    attendee_optout.meta_value AS OptOut,
    attendee_email.meta_value AS Email,
    attendee_full_name.meta_value AS FullName,
    attendee_gotowebinar.meta_value AS GoToWebinarJoinUrl,
    attendee_checkedin.meta_value AS CheckedIn,
    attendee_time_online.meta_value AS TimeOnline,
    tickets_meta.meta_value AS TicketsMeta,
    t.TicketSource AS TicketSource
";

$from_and_joins = "
FROM
    (
        SELECT
            p.ID AS EventID,
            p.post_title AS EventTitle,
            te.start_date,
            te.end_date,
            COALESCE(pm_gotowebinar.meta_value, '') AS GoToWebinarID,
            CASE /* <--- ADDED CASE STATEMENT FOR ENGLISH FLAG */
                WHEN pm_english.meta_value LIKE '%yes%' OR pm_english.meta_value = '1' THEN 1
                ELSE 0
            END AS is_english_event
        FROM
            {$wpdb->prefix}posts p
        JOIN
            {$wpdb->prefix}tec_events te ON p.ID = te.post_id
        LEFT JOIN
            {$wpdb->prefix}postmeta pm_gotowebinar ON p.ID = pm_gotowebinar.post_id
            AND pm_gotowebinar.meta_key = 'medahead_gotowebinarid'
        LEFT JOIN /* <--- ADDED JOIN FOR ENGLISH FLAG */
            {$wpdb->prefix}postmeta pm_english ON p.ID = pm_english.post_id
            AND pm_english.meta_key = 'medahead_switchtoenglish'
            AND p.post_status = 'publish'
        WHERE
            p.post_type = 'tribe_events'
    ) AS e
    
/* Join for both RSVP and WooCommerce tickets */
LEFT JOIN (
    /* RSVP Tickets */
    SELECT 
        pm_event.meta_value AS EventID,
        t.ID AS TicketID,
        t.post_title AS AttendeeTitle,
        t.post_content AS TicketDescription,
        t.post_date AS RegistrationDate,
        t.post_type AS TicketType,
        'rsvp' AS TicketSource
    FROM {$wpdb->prefix}posts t
    JOIN {$wpdb->prefix}postmeta pm_event ON t.ID = pm_event.post_id
        AND pm_event.meta_key = '_tribe_rsvp_event'
    WHERE t.post_type IN ('tec_tc_ticket', 'tribe_rsvp_tickets', 'tribe_rsvp_attendees')
    
    UNION ALL
    
    /* WooCommerce Tickets */
    SELECT 
        pm_event.meta_value AS EventID,
        t.ID AS TicketID,
        t.post_title AS AttendeeTitle,
        t.post_content AS TicketDescription,
        t.post_date AS RegistrationDate,
        t.post_type AS TicketType,
        'woocommerce' AS TicketSource
    FROM {$wpdb->prefix}posts t
    JOIN {$wpdb->prefix}postmeta pm_event ON t.ID = pm_event.post_id
        AND pm_event.meta_key = '_tribe_wooticket_event'
    WHERE t.post_type = 'tribe_wooticket'
) AS t ON e.EventID = t.EventID

/* Template ticket joins - works for both RSVP and WooCommerce */
LEFT JOIN
    {$wpdb->prefix}postmeta pm_ticket_product_rsvp ON t.TicketID = pm_ticket_product_rsvp.post_id
    AND pm_ticket_product_rsvp.meta_key = '_tribe_rsvp_product'
LEFT JOIN
    {$wpdb->prefix}postmeta pm_ticket_product_tc ON t.TicketID = pm_ticket_product_tc.post_id
    AND pm_ticket_product_tc.meta_key = '_tec_tc_product_id'
LEFT JOIN
    {$wpdb->prefix}postmeta pm_ticket_product_woo ON t.TicketID = pm_ticket_product_woo.post_id
    AND pm_ticket_product_woo.meta_key = '_tribe_wooticket_product'
LEFT JOIN
    {$wpdb->prefix}posts template_ticket ON COALESCE(
        pm_ticket_product_rsvp.meta_value, 
        pm_ticket_product_tc.meta_value,
        pm_ticket_product_woo.meta_value
    ) = template_ticket.ID

/* Attendee metadata - adjusted to work with both ticket types */
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_status ON t.TicketID = attendee_status.post_id 
    AND attendee_status.meta_key IN ('_tribe_rsvp_status', '_tribe_wooticket_status')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_security_code ON t.TicketID = attendee_security_code.post_id 
    AND attendee_security_code.meta_key IN ('_tribe_rsvp_security_code', '_tribe_wooticket_security_code')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_order ON t.TicketID = attendee_order.post_id 
    AND attendee_order.meta_key IN ('_tribe_rsvp_order', '_tribe_wooticket_order')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_optout ON t.TicketID = attendee_optout.post_id 
    AND attendee_optout.meta_key IN ('_tribe_rsvp_attendee_optout', '_tribe_wooticket_attendee_optout')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_email ON t.TicketID = attendee_email.post_id 
    AND attendee_email.meta_key IN ('_tribe_rsvp_email', '_tribe_tickets_email', '_tribe_wooticket_email')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_full_name ON t.TicketID = attendee_full_name.post_id 
    AND attendee_full_name.meta_key IN ('_tribe_rsvp_full_name', '_tribe_tickets_full_name', '_tribe_wooticket_full_name')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_gotowebinar ON t.TicketID = attendee_gotowebinar.post_id 
    AND attendee_gotowebinar.meta_key IN ('_tribe_rsvp_gotowebinar_joinUrl', '_tribe_wooticket_gotowebinar_joinUrl')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_checkedin ON t.TicketID = attendee_checkedin.post_id 
    AND attendee_checkedin.meta_key IN ('_tribe_rsvp_checkedin', '_tribe_wooticket_checkedin')
LEFT JOIN
    {$wpdb->prefix}postmeta attendee_time_online ON t.TicketID = attendee_time_online.post_id 
    AND attendee_time_online.meta_key IN ('_tribe_rsvp_gotowebinar_time_online', '_tribe_wooticket_gotowebinar_time_online')
LEFT JOIN
    {$wpdb->prefix}postmeta tickets_meta ON t.TicketID = tickets_meta.post_id 
    AND tickets_meta.meta_key = '_tribe_tickets_meta'

/* WooCommerce Order Information (only for WooCommerce tickets) */
LEFT JOIN
    {$wpdb->prefix}posts o ON attendee_order.meta_value = o.ID 
    AND o.post_type = 'shop_order'
    AND t.TicketSource = 'woocommerce'
";
//$where_clause = "WHERE t.post_type IN ('tec_tc_ticket', 'tribe_rsvp_tickets', 'tribe_rsvp_attendees')";
$where_clause = "WHERE t.TicketID IS NOT NULL"; // Only get rows with actual tickets

// --- Apply Event Filter ---
$prepare_args = [];
if ($selected_event_id !== null) {
    $where_clause .= " AND e.EventID = %d";
    $prepare_args[] = $selected_event_id;
}

// --- Combine Main Query Parts ---
// Add a unique nonce as a comment to bypass the WP Object Cache.
$cache_buster = '/*' . wp_create_nonce('my_report_query') . '*/';
//$full_query = "SELECT " . $cache_buster . $select_fields . $from_and_joins . $where_clause . " ORDER BY e.start_date DESC, e.EventTitle ASC, t.ID ASC";
$full_query = "SELECT " . $cache_buster . $select_fields . $from_and_joins . $where_clause . " ORDER BY e.start_date DESC, e.EventTitle ASC, t.TicketID ASC";
/*// TEMPORARY DEBUG - Remove after testing
if (current_user_can('administrator')) {
    error_log('Full Query: ' . $full_query);
}
*/

// --- NEW: Special Export Logic for a Single Event (with All Fixes) ---
if (isset($_GET['export_special']) && $_GET['export_special'] === 'true' && isset($_GET['event_id']) && is_numeric($_GET['event_id'])) {
    
    $special_event_id = (int) $_GET['event_id'];
    
    // --- 1. Fetch ALL data for the selected event ---
    $cache_buster = '/*' . wp_create_nonce('my_special_report_query') . '*/';
    $special_query = "SELECT " . $cache_buster . $select_fields . $from_and_joins . " WHERE t.TicketID IS NOT NULL AND e.EventID = %d ORDER BY e.EventTitle ASC, t.TicketID ASC";
    $results = $wpdb->get_results($wpdb->prepare($special_query, $special_event_id));

    if (empty($results)) {
        wp_safe_redirect(add_query_arg(['notice' => 'no_export_data', 'event_id' => $special_event_id], get_permalink()));
        exit;
    }

    // --- 2. Build the Headers with Custom Sorting & Checkbox Logic ---

    // Step A: Define the mandatory column order.
    $defined_order_headers = [
        'Anrede',  // <-- ADD THIS LINE
        'Titel',
        'Vorname',
        'Nachname',
        'E-Mail',
        'ÖÄK-Nummer / Gesundheitsberuferegister-Nummer / Apotheker-Personalnummer',
        'Fachgruppe',
        'Sonstige Fachgruppe',
        'Institution',
        'Tätigkeitsbereich', // <-- FIX #1: Added the header to the ordered list.
        'PLZ',
        'Ort',
        'Unterkunft notwendig:',
        'Anmeldung MEDahead Newsletter',
        'Anmeldung krebs:hilfe! Newsletter',
        'Einwilligung zu weiteren medizinischen Informationen',
        'Sponsor-Disclaimer',
        'Datenschutzerklärung bestätigt'
    ];

    // Step B: Map headers to data keys.
    $header_to_key_map = [
        'Anrede'                                                                => 'anrede',  // <-- ADD THIS LINE
        'Titel'                                                                 => 'titel_full',
        'Vorname'                                                               => 'vorname',
        'Nachname'                                                              => 'FullName',
        'E-Mail'                                                                => 'Email',
        'ÖÄK-Nummer / Gesundheitsberuferegister-Nummer / Apotheker-Personalnummer' => 'oeaek-nummer-gesundheitsberuferegister-nummer-apotheker-personalnummer',
        'Fachgruppe'                                                            => 'berufsgruppe',
        'Sonstige Fachgruppe'                                                   => 'fachrichtung',
        'Institution'                                                           => 'institution',
        'Tätigkeitsbereich'                                                     => 'taetigkeitsbereich', // <-- FIX #2: Mapped the header to its data key.
        'PLZ'                                                                   => 'plz',
        'Ort'                                                                   => 'ort',
        'Unterkunft notwendig:'                                                 => 'unterkunft-notwendig',
        'Anmeldung MEDahead Newsletter'                                         => 'medahead-newsletter',
        'Anmeldung krebs:hilfe! Newsletter'                                     => 'quen-newsletter',
        'Einwilligung zu weiteren medizinischen Informationen'                  => 'einwilligung-zu-weiteren-medizinischen-informationen',
        'Sponsor-Disclaimer'                                                    => 'sponsor-disclaimer',
        'Datenschutzerklärung bestätigt'                                       => 'medahead-datenschutz'
    ];
    
    // Step C: Identify checkbox keys (this section is correct).
    $checkbox_base_keys = [
        'medahead-newsletter',
        'quen-newsletter',
        'einwilligung-zu-weiteren-medizinischen-informationen',
        'sponsor-disclaimer',
        'medahead-datenschutz'
    ];

    // Step D: Discover all other meta keys.
    $all_meta_keys = [];
    $processed_rows = [];
    foreach ($results as $row) {
        $meta_data = @maybe_unserialize($row->TicketsMeta);
        if (!is_array($meta_data)) { $meta_data = []; }
        foreach ($meta_data as $key => $value) {
            if (!in_array($key, $all_meta_keys)) {
                $all_meta_keys[] = $key;
            }
        }
        $processed_rows[] = ['db_row' => $row, 'meta' => $meta_data];
    }
    
    // Step E: Combine headers, avoiding duplicates.
    $final_headers = $defined_order_headers;
    $keys_already_handled = array_values($header_to_key_map);
    // <-- FIX #1: Removed 'date-of-birth' from this list so it can be added dynamically.
    // <-- FIX #2: Added 'medical-number-cme-points' to prevent it from being duplicated.
    $keys_already_handled = array_merge($keys_already_handled, [
        'titel-praefix', 'titel-suffix', 'first-name', 'zip-city', 'country', 
        'please-select-your-professional-group', 'please-select-your-medical-specialty',
        'institution-abteilung', 'taetigkeitsbereich-auswaehlen', 'arztnummer-apotheker-krankenpflege', 'arztnummer',
        'medical-number-cme-points' 
    ]);
    $other_headers = [];
    foreach ($all_meta_keys as $meta_key) {
        if (in_array($meta_key, $keys_already_handled)) { continue; }
        $is_checkbox_variant = false;
        foreach ($checkbox_base_keys as $base_key) {
            if (strpos($meta_key, $base_key) === 0) { $is_checkbox_variant = true; break; }
        }
        if ($is_checkbox_variant) { continue; }
        $other_headers[] = ucwords(str_replace(['-', '_'], ' ', $meta_key));
    }
    sort($other_headers);
    $final_headers = array_merge($final_headers, $other_headers);

    // --- 3. Generate the Excel File ---
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray($final_headers, null, 'A1');
    $sheet->getStyle('A1:' . Coordinate::stringFromColumnIndex(count($final_headers)) . '1')->getFont()->setBold(true);

    // --- 4. Write Data Rows with Checkbox Logic ---
    $rowIndex = 2;
    foreach ($processed_rows as $p_row) {
        $row = $p_row['db_row'];
        $tickets_meta = $p_row['meta'];

        // Prepare data pool
        $data_pool = $tickets_meta;
        $data_pool['FullName'] = $row->FullName ?? '';
        $data_pool['Email'] = $row->Email ?? '';

// <-- ADD THIS BLOCK
// Handle Anrede/Salutation
if ($is_english) {
    $data_pool['anrede'] = $tickets_meta['attendee_salutation'] ?? '';
} else {
    $data_pool['anrede'] = $tickets_meta['anrede'] ?? '';
}
// <-- END OF ADDED BLOCK

        $is_english = !empty($row->is_english_event) && $row->is_english_event == 1;
        // <-- FIX #3: Added dedicated variable for the medical number.
        $oaeak_nummer = '';

        if ($is_english) {
            $data_pool['vorname'] = $tickets_meta['first-name'] ?? '';
            $data_pool['berufsgruppe'] = $tickets_meta['please-select-your-professional-group'] ?? '';
            $data_pool['fachrichtung'] = $tickets_meta['please-select-your-medical-specialty'] ?? '';
            $data_pool['institution'] = $tickets_meta['institution'] ?? '';
            $data_pool['taetigkeitsbereich'] = ''; 
            $data_pool['plz'] = $tickets_meta['zip-city'] ?? '';
            $data_pool['ort'] = '';
            $oaeak_nummer = $tickets_meta['medical-number-cme-points'] ?? '';
        } else {
            $data_pool['vorname'] = $tickets_meta['vorname'] ?? '';
            $data_pool['berufsgruppe'] = $tickets_meta['berufsgruppe'] ?? '';
            $data_pool['fachrichtung'] = $tickets_meta['fachrichtung'] ?? '';
            $data_pool['institution'] = $tickets_meta['institution-abteilung'] ?? '';
            $data_pool['taetigkeitsbereich'] = $tickets_meta['taetigkeitsbereich-auswaehlen'] ?? '';
            $data_pool['plz'] = $tickets_meta['plz'] ?? '';
            $data_pool['ort'] = $tickets_meta['ort'] ?? '';
            // Robust check for the German medical number
            $oaeak_nummer = $tickets_meta['oeaek-nummer-gesundheitsberuferegister-nummer-apotheker-personalnummer'] ?? ($tickets_meta['arztnummer-apotheker-krankenpflege'] ?? ($tickets_meta['arztnummer'] ?? ($tickets_meta['oeaek-nummer'] ?? '')));
        }
        
        $data_pool['titel_full'] = trim(($tickets_meta['titel-praefix'] ?? '') . ' ' . ($tickets_meta['titel-suffix'] ?? ''));
        // <-- FIX #4: Populate the data pool with the correctly sourced medical number.
        $data_pool['oeaek-nummer-gesundheitsberuferegister-nummer-apotheker-personalnummer'] = $oaeak_nummer;

        // Build the row
        $data_to_write = [];
        foreach ($final_headers as $header) {
            $value = ''; // Default to blank
            if (isset($header_to_key_map[$header])) {
                $key_to_find = $header_to_key_map[$header];
                if (in_array($key_to_find, $checkbox_base_keys)) {
                    foreach ($data_pool as $attendee_key => $attendee_value) {
                        if (strpos($attendee_key, $key_to_find) === 0) {
                            $value = 'Ja';
                            break;
                        }
                    }
                } else {
                    if (isset($data_pool[$key_to_find])) {
                        $value = $data_pool[$key_to_find];
                    }
                }
            } else {
                 $key_to_find_dash = strtolower(str_replace(' ', '-', $header));
                 $key_to_find_score = strtolower(str_replace(' ', '_', $header));
                 $value = $data_pool[$key_to_find_dash] ?? ($data_pool[$key_to_find_score] ?? '');
            }
            $data_to_write[] = is_array($value) ? implode(', ', $value) : $value;
        }
        
        $sheet->fromArray($data_to_write, null, 'A' . $rowIndex++);
    }

    // Auto-size columns.
    foreach (range(1, count($final_headers)) as $i) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
    }
    
    // --- 5. Send File ---.
    if (ob_get_level()) { ob_end_clean(); }
    $event_title_slug = sanitize_title($results[0]->EventTitle);
    $filename = "full-event-report_{$event_title_slug}_{$special_event_id}_" . date('Y-m-d') . ".xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
// --- END: Special Export Logic ---


// --- Excel Export Logic ---
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $query_for_export = $full_query;
    if (!empty($prepare_args)) {
        $query_for_export = $wpdb->prepare($full_query, $prepare_args);
    }
    $results = $wpdb->get_results($query_for_export);

    if ($wpdb->last_error) {
        wp_die('Database error during export data fetching: ' . esc_html($wpdb->last_error));
    }
    if (empty($results)) {
         $redirect_url = add_query_arg('notice', 'no_export_data', remove_query_arg('export'));
         if ($selected_event_id) {
             $redirect_url = add_query_arg('event_id', $selected_event_id, $redirect_url);
         }
         wp_safe_redirect($redirect_url);
         exit;
    }

    // --- Generate Excel ---
    try {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // --- Headers for Excel (Added PLZ und Ort, Registrierungsnummer) ---
        $headers = [
            'Teilgenommen (CheckedIn)', 'Nachname (Full Name)', 'Vorname', 'E-Mail-Adresse', 'Anmeldedatum/-zeit',
            'Teilnahmebeginn - Ende', 'Teilnahmedauer (Min.)', 'Geburtsdatum',
            'PLZ und Ort', // <-- Added PLZ und Ort
            'PLZ', 'Ort', 'Land', 'Berufsgruppe', 'Fachrichtung',
            'Institution/ Abteilung', 'Tätigkeitsbereich', 'Abgemeldet (OptOut)', 'Titel',
            'ÖÄK-Arztnummer',
            // 'Registrierungsnummer', // <-- Added Registrierungsnummer
            'Event ID', 'Event Title', 'Event Start Date', 'Event End Date',
            'GoToWebinar Event ID', 'Ticket ID', 'Ticket Type Name', /* <-- ADDED */ 'RSVP Status', 'GoToWebinar Join URL',
        ];
        // --- MODIFIED --- Update header count (now 30)
        $header_range = 'A1:' . Coordinate::stringFromColumnIndex(count($headers)) . '1';
        $sheet->fromArray($headers, null, 'A1');
        $spreadsheet->getActiveSheet()->getStyle($header_range)->getFont()->setBold(true);

        // Populate data
        $rowIndex = 2;
        foreach ($results as $row) {
            $tickets_meta = @maybe_unserialize($row->TicketsMeta);
            if (!is_array($tickets_meta)) { $tickets_meta = []; }

            // Determine if the event is English
            $is_english = !empty($row->is_english_event) && $row->is_english_event == 1;

            // Extract data based on language
            if ($is_english) {
                // English keys mapping
                // Note: FullName from the main query is likely already correct (e.g., from attendee_full_name.meta_value)
                // So, we might only need 'first-name' if it's distinct or if FullName is 'LastName, FirstName'
                $vorname = $tickets_meta['first-name'] ?? ''; // Or parse from FullName if 'first-name' isn't consistently the first name
                $geburtsdatum_raw = $tickets_meta['date-of-birth'] ?? '';
                $plz_und_ort = $tickets_meta['zip-city'] ?? ''; // English 'zip-city' maps to German 'PLZ und Ort'
                $plz = $tickets_meta['zip-city'] ?? ''; // Assuming 'zip-city' primarily holds the ZIP for EN. If it's "ZIP City", you might need to parse.
                                                        // If you have a separate 'zip' key for English, use that: $tickets_meta['zip'] ?? ''
                $ort = ''; // If 'zip-city' is just ZIP, Ort might be empty or derived.
                           // If you have a separate 'city' key for English, use that: $tickets_meta['city'] ?? ''
                $land = $tickets_meta['country'] ?? '';
                $berufsgruppe = $tickets_meta['please-select-your-professional-group'] ?? '';
                $fachrichtung = $tickets_meta['please-select-your-medical-specialty'] ?? '';
                // ADD: Check for fachgruppe and combine if exists
                if (!empty($tickets_meta['fachgruppe'])) {
                    $fachrichtung = $fachrichtung ? $fachrichtung . ' / ' . $tickets_meta['fachgruppe'] : $tickets_meta['fachgruppe'];
                }
                $institution = $tickets_meta['institution'] ?? '';
                $taetigkeitsbereich = ''; // No direct equivalent in the provided English array sample
                $titel_praefix = $tickets_meta['title-praefix'] ?? '';
                $titel_suffix = $tickets_meta['title-suffix'] ?? '';
                $arztnummer = $tickets_meta['medical-number-cme-points'] ?? '';
                $reg_nummer = ''; // No direct equivalent ('Registrierungsnummer') in the provided English array sample
            } else {
                // German keys (existing logic)
                $vorname = $tickets_meta['vorname'] ?? '';
                $geburtsdatum_raw = $tickets_meta['geburtsdatum'] ?? '';
                $plz_und_ort = $tickets_meta['plz-und-ort'] ?? '';
                $plz = $tickets_meta['plz'] ?? '';
                $ort = $tickets_meta['ort'] ?? '';
                $land = $tickets_meta['land'] ?? '';
                $berufsgruppe = $tickets_meta['berufsgruppe'] ?? '';
                $fachrichtung = $tickets_meta['fachrichtung'] ?? '';
                // ADD: Check for fachgruppe and combine if exists
                if (!empty($tickets_meta['fachgruppe'])) {
                    $fachrichtung = $fachrichtung ? $fachrichtung . ' / ' . $tickets_meta['fachgruppe'] : $tickets_meta['fachgruppe'];
                }
                $institution = $tickets_meta['institution-abteilung'] ?? '';
                $taetigkeitsbereich = $tickets_meta['taetigkeitsbereich-auswaehlen'] ?? '';
                $titel_praefix = $tickets_meta['titel-praefix'] ?? ''; // Assuming same key for DE and EN, if not adjust for EN
                $titel_suffix = $tickets_meta['titel-suffix'] ?? ''; // Assuming same key for DE and EN, if not adjust for EN
                $arztnummer = $tickets_meta['arztnummer-apotheker-krankenpflege'] ?? ($tickets_meta['arztnummer'] ??  ($tickets_meta['oeaek-nummer-gesundheitsberuferegister-nummer-apotheker-personalnummer'] ?? ($tickets_meta['oeaek-nummer'] ??'')));
                $reg_nummer_key = 'oeaek-nummer-gesundheitsberuferegister-nummer-apotheker-personalnummer';
                $reg_nummer = $tickets_meta[$reg_nummer_key] ?? '';
            }


						// MERGE THE VALUES - prefer reg_nummer if it exists, otherwise use arztnummer
						$combined_arztnummer = !empty($reg_nummer) ? $reg_nummer : $arztnummer;
            
            $titel_full = trim($titel_praefix . ' ' . $titel_suffix);

            // Format Geburtsdatum
            $formatted_geburtsdatum = $geburtsdatum_raw;
            if (!empty($geburtsdatum_raw)) {
                $timestamp = strtotime($geburtsdatum_raw);
                // Check if strtotime was successful and if the raw date contains a hyphen (common in Y-m-d or d-m-Y)
                // This helps avoid misinterpreting numbers like "6020" (a PLZ) as a Unix timestamp if other checks fail.
                if ($timestamp !== false && (strpos($geburtsdatum_raw, '-') !== false || strpos($geburtsdatum_raw, '/') !== false || strpos($geburtsdatum_raw, '.') !== false) ) {
                     $formatted_geburtsdatum = date('d.m.Y', $timestamp);
                } else {
                    // If it's not a recognizable date string for strtotime, keep it raw or set to empty
                    // $formatted_geburtsdatum = $geburtsdatum_raw; // or $formatted_geburtsdatum = '';
                }
            }

            // Write data to Excel cells (THIS PART REMAINS UNCHANGED in terms of cell assignments)
            $col = 1;
            // ... (rest of your $sheet->setCellValueExplicit lines)
            // Make sure $row->FullName is used for Nachname, as it's fetched directly
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->CheckedIn ?? '', DataType::TYPE_STRING); // Teilgenommen
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->FullName ?? '', DataType::TYPE_STRING); // Nachname
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $vorname, DataType::TYPE_STRING); // Vorname
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->Email ?? '', DataType::TYPE_STRING); // E-Mail
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->RegistrationDate ?? '', DataType::TYPE_STRING); // Anmeldung
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, '', DataType::TYPE_STRING); // Teilnahmebeginn/-Ende (Blank)
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->TimeOnline ?? '', DataType::TYPE_STRING); // Dauer
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $formatted_geburtsdatum, DataType::TYPE_STRING); // Geburtsdatum
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $plz_und_ort, DataType::TYPE_STRING); // PLZ und Ort <-- Added
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $plz, DataType::TYPE_STRING); // PLZ
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $ort, DataType::TYPE_STRING); // Ort
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $land, DataType::TYPE_STRING); // Land
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $berufsgruppe, DataType::TYPE_STRING); // Berufsgruppe
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $fachrichtung, DataType::TYPE_STRING); // Fachrichtung
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $institution, DataType::TYPE_STRING); // Institution
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $taetigkeitsbereich, DataType::TYPE_STRING); // Tätigkeit
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->OptOut ?? '', DataType::TYPE_STRING); // Abgemeldet
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $titel_full, DataType::TYPE_STRING); // Titel
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $arztnummer, DataType::TYPE_STRING); // Arztnummer
           // REMOVED: Registrierungsnummer line
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->EventID ?? '', DataType::TYPE_NUMERIC); // Event ID
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->EventTitle ?? '', DataType::TYPE_STRING); // Event Title
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->start_date ?? '', DataType::TYPE_STRING); // Start Date
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->end_date ?? '', DataType::TYPE_STRING); // End Date
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->GoToWebinarID ?? '', DataType::TYPE_STRING); // GTW Event ID
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->TicketID ?? '', DataType::TYPE_NUMERIC); // Ticket ID
            #$sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->TicketName ?? '', DataType::TYPE_STRING); // Ticket Name
            // Change 'TicketName' to 'TicketTypeName' to match the SQL query
$sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->TicketTypeName ?? '', DataType::TYPE_STRING); // Ticket Type Name
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->RSVPStatus ?? '', DataType::TYPE_STRING); // RSVP Status
            $sheet->setCellValueExplicit( Coordinate::stringFromColumnIndex($col++) . $rowIndex, $row->GoToWebinarJoinUrl ?? '', DataType::TYPE_STRING); // GTW Join URL

            $rowIndex++;
        }


        // Auto-size columns
        // Update loop range to match new header count
        for ($i = 1; $i <= count($headers); $i++) {
             $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        // Send file
        if (ob_get_level()) { ob_end_clean(); }
        $filename = "events_and_tickets_detailed_" . ($selected_event_id ? "event_" . $selected_event_id : "all") . "_" . date('Y-m-d') . ".xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;

    } catch (Exception $e) {
        error_log("Error generating Excel file: " . $e->getMessage());
        wp_die('An error occurred while generating the Excel file (' . esc_html($e->getMessage()) . '). Please check the server logs.');
    }
} // End Excel export block


// --- Normal Page Display Logic ---
$query_for_display = $full_query;
if (!empty($prepare_args)) {
    $query_for_display = $wpdb->prepare($full_query, $prepare_args);
}
$results_for_display = $wpdb->get_results($query_for_display);

/*// TEMPORARY DEBUG
if (current_user_can('administrator')) {
    error_log('Query results count: ' . count($results_for_display));
    error_log('Last error: ' . $wpdb->last_error);
    if (empty($results_for_display)) {
        error_log('Query returned no results');
    }
}*/

// --- NEW: Prepare data for Ticket Type filter ---
$ticket_types_in_event = [];
$selected_ticket_type = isset($_GET['ticket_type']) ? sanitize_text_field($_GET['ticket_type']) : null;

if ($selected_event_id && !empty($results_for_display)) {
    // Get all unique ticket types for the dropdown
    foreach ($results_for_display as $row) {
        if (!empty($row->TicketTypeName) && !in_array($row->TicketTypeName, $ticket_types_in_event)) {
            $ticket_types_in_event[] = $row->TicketTypeName;
        }
    }
    sort($ticket_types_in_event);

    // If a ticket type is selected, filter the displayed results
    if ($selected_ticket_type) {
        $filtered_results = [];
        foreach ($results_for_display as $row) {
            if ($row->TicketTypeName === $selected_ticket_type) {
                $filtered_results[] = $row;
            }
        }
        $results_for_display = $filtered_results; // Overwrite with filtered data
    }
}

if ($wpdb->last_error) {
    error_log('Database error fetching data for display: ' . $wpdb->last_error);
    $results_for_display = [];
}

// Set UTF-8 Header
if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}

// Include Header
locate_template('header-reports.php', true);
set_time_limit(160);

// Column count for HTML colspan (Update to 29)
$html_column_count = 28;

?>
<div id="primary">
    <div id="content" role="main">
        <div class="row">
            <div class="columns large-12">
                <h1>All Courses and Attendees Report (Detailed)</h1>

                <?php
                if (isset($_GET['notice']) && $_GET['notice'] === 'no_export_data') {
                    echo '<div class="notice notice-warning is-dismissible"><p>No data found for the selected filter to export.</p></div>';
                }
                ?>

                <!-- Filter Form -->
                <form method="GET" action="<?php echo esc_url(get_permalink()); ?>" class="event-filter-form">
                    <label for="event_id_filter">Filter by Event:</label>
                    <select name="event_id" id="event_id_filter">
                        <option value="">-- All Events --</option>
                        <?php if (!empty($events_for_filter) && is_array($events_for_filter)) : ?>
                            <?php foreach ($events_for_filter as $event_item) : ?>
                                <?php
                                $event_id = $event_item->EventID ?? null;
                                $event_title = $event_item->EventTitle ?? 'Invalid Event Data';
                                if ($event_id !== null) :
                                ?>
                                    <option value="<?php echo esc_attr($event_id); ?>" <?php selected($selected_event_id, $event_id); ?>>
                                        <?php echo esc_html($event_title); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <button type="submit" class="button">Filter</button>
                     <a href="<?php echo esc_url(get_permalink()); ?>" class="button clear-button">Clear Filter</a>
                </form>
<!-- NEW: Secondary filter and Special Export Button, only shows when an event is selected -->
<!-- NEW: Secondary filter and Special Export Button, only shows when an event is selected -->
<?php if ($selected_event_id && !empty($ticket_types_in_event)): ?>
    <div class="secondary-filters">
        <!-- Ticket Type Filter Form -->
        <form method="GET" action="<?php echo esc_url(get_permalink()); ?>" class="event-filter-form">
            <input type="hidden" name="event_id" value="<?php echo esc_attr($selected_event_id); ?>">
            <label for="ticket_type_filter">Filter by Ticket Type:</label>
            <select name="ticket_type" id="ticket_type_filter">
                <option value="">-- All Ticket Types for this Event --</option>
                <?php foreach ($ticket_types_in_event as $ticket_type): ?>
                    <option value="<?php echo esc_attr($ticket_type); ?>" <?php selected($selected_ticket_type, $ticket_type); ?>>
                        <?php echo esc_html($ticket_type); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button">Filter Tickets</button>
        </form>

        <!-- EXPORT BUTTONS ARE NOW GROUPED TOGETHER -->
        <?php
        // Special Export Button (Full Data)
        $special_export_url = add_query_arg([
            'export_special' => 'true',
            'event_id' => $selected_event_id
        ], get_permalink());

        // Standard Export Button (Filtered View)
        $export_url = add_query_arg('export', 'excel', get_permalink());
        if ($selected_event_id) {
            $export_url = add_query_arg('event_id', $selected_event_id, $export_url);
        }
        if ($selected_ticket_type) { // Also pass the ticket filter
            $export_url = add_query_arg('ticket_type', $selected_ticket_type, $export_url);
        }
        ?>
        
        <!-- Corrected Special Export Button -->
        <a href="<?php echo esc_url($special_export_url); ?>" class="button export-button export-button-special">Export Full Event Data to Excel (All Fields)</a>
        
        <!-- Moved Standard Export Button -->
        <a href="<?php echo esc_url($export_url); ?>" class="button export-button">Export Filtered View to Excel</a>
    </div>
<?php else: ?>
    <!-- This block ensures the standard export button still shows when NO event is selected -->
    <!-- Export Button -->
    <?php
    $export_url = add_query_arg('export', 'excel', get_permalink());
    ?>
    <a href="<?php echo esc_url($export_url); ?>" class="button export-button">Export Filtered View to Excel</a>
<?php endif; ?>


                <!-- Data Table -->
                
                <table id="courses_attendees_table" class="display stripe hover row-border" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>Teilgenommen</th> <th>Nachname (Full Name)</th> <th>Vorname</th> <th>E-Mail-Adresse</th> <th>Anmeldedatum/-zeit</th>
                            <th>Teilnahmebeginn - Ende</th> <th>Teilnahmedauer (Min.)</th> <th>Geburtsdatum</th>
                            <th>PLZ und Ort</th> <!-- Added --> <th>PLZ</th> <th>Ort</th> <th>Land</th>
                            <th>Berufsgruppe</th> <th>Fachrichtung</th> <th>Institution/ Abteilung</th> <th>Tätigkeitsbereich</th> <th>Abgemeldet</th>
                            <th>Titel</th> <th>ÖÄK-Arztnummer</th>
                             <!-- REMOVED: <th>Registrierungsnummer</th> -->
                            <th>Event ID</th> <th>Event Title</th>
                            <th>Event Start Date</th> <!-- Column Index 22 --> <th>Event End Date</th> <th>GoToWebinar Event ID</th> <th>Ticket ID</th> <th>Ticket Type Name</th>
                            <th>RSVP Status</th> <th>GoToWebinar Join URL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($results_for_display)): ?>
                            <?php foreach ($results_for_display as $row): ?>
                                <?php
                                $tickets_meta = @maybe_unserialize($row->TicketsMeta);
                                if (!is_array($tickets_meta)) { $tickets_meta = []; }

                                // Determine if the event is English
                                $is_english = !empty($row->is_english_event) && $row->is_english_event == 1;

                                // Extract data based on language
                                if ($is_english) {
                                    // English keys mapping
                                    $vorname = $tickets_meta['first-name'] ?? '';
                                    $geburtsdatum_raw = $tickets_meta['date-of-birth'] ?? '';
                                    $plz_und_ort = $tickets_meta['zip-city'] ?? '';
                                    $plz = $tickets_meta['zip-city'] ?? ''; // Or $tickets_meta['zip'] ?? '' if separate
                                    $ort = '';                             // Or $tickets_meta['city'] ?? '' if separate
                                    $land = $tickets_meta['country'] ?? '';
                                    $berufsgruppe = $tickets_meta['please-select-your-professional-group'] ?? '';
                                    $fachrichtung = $tickets_meta['please-select-your-medical-specialty'] ?? '';
                                    // ADD: Check for fachgruppe and combine if exists
                                    if (!empty($tickets_meta['fachgruppe'])) {
                                        $fachrichtung = $fachrichtung ? $fachrichtung . ' / ' . $tickets_meta['fachgruppe'] : $tickets_meta['fachgruppe'];
                                    }
                                    $institution = $tickets_meta['institution'] ?? '';
                                    $taetigkeitsbereich = '';
                                    $titel_praefix = $tickets_meta['title-praefix'] ?? '';
                                    $titel_suffix = $tickets_meta['title-suffix'] ?? '';
                                    $arztnummer = $tickets_meta['medical-number-cme-points'] ?? '';
                                    $reg_nummer = '';
                                } else {
                                    // German keys (existing logic)
                                    $vorname = $tickets_meta['vorname'] ?? '';
                                    $geburtsdatum_raw = $tickets_meta['geburtsdatum'] ?? '';
                                    $plz_und_ort = $tickets_meta['plz-und-ort'] ?? '';
                                    $plz = $tickets_meta['plz'] ?? '';
                                    $ort = $tickets_meta['ort'] ?? '';
                                    $land = $tickets_meta['land'] ?? '';
                                    $berufsgruppe = $tickets_meta['berufsgruppe'] ?? '';
                                    $fachrichtung = $tickets_meta['fachrichtung'] ?? '';
                                    // ADD: Check for fachgruppe and combine if exists
                                    if (!empty($tickets_meta['fachgruppe'])) {
                                        $fachrichtung = $fachrichtung ? $fachrichtung . ' / ' . $tickets_meta['fachgruppe'] : $tickets_meta['fachgruppe'];
                                    }
                                    $institution = $tickets_meta['institution-abteilung'] ?? '';
                                    $taetigkeitsbereich = $tickets_meta['taetigkeitsbereich-auswaehlen'] ?? '';
                                    $titel_praefix = $tickets_meta['titel-praefix'] ?? '';
                                    $titel_suffix = $tickets_meta['titel-suffix'] ?? '';
                                    $arztnummer = $tickets_meta['arztnummer-apotheker-krankenpflege'] ?? ($tickets_meta['arztnummer'] ?? ($tickets_meta['oeaek-nummer'] ?? ''));
                                    $reg_nummer_key = 'oeaek-nummer-gesundheitsberuferegister-nummer-apotheker-personalnummer';
                                    $reg_nummer = $tickets_meta[$reg_nummer_key] ?? '';
                                }

																// MERGE THE VALUES - prefer reg_nummer if it exists, otherwise use arztnummer
																$combined_arztnummer = !empty($reg_nummer) ? $reg_nummer : $arztnummer;

                                $titel_full = trim($titel_praefix . ' ' . $titel_suffix);
                                
                                // Format Geburtsdatum for HTML
                                $formatted_geburtsdatum = $geburtsdatum_raw;
                                if (!empty($geburtsdatum_raw)) {
                                    $timestamp = strtotime($geburtsdatum_raw);
                                    if ($timestamp !== false && (strpos($geburtsdatum_raw, '-') !== false || strpos($geburtsdatum_raw, '/') !== false || strpos($geburtsdatum_raw, '.') !== false) ) {
                                         $formatted_geburtsdatum = date('d.m.Y', $timestamp);
                                    }
                                }
                                ?>
                                <tr>
                                    <!-- Write data to HTML cells (THIS PART REMAINS UNCHANGED in terms of cell assignments) -->
                                    <td><?php echo esc_html($row->CheckedIn ?? ''); ?></td>
                                    <td><?php echo esc_html($row->FullName ?? ''); ?></td> <!-- Nachname -->
                                    <td><?php echo esc_html($vorname); ?></td> <!-- Vorname -->
                                    <td><?php echo esc_html($row->Email ?? ''); ?></td>
                                    <td><?php echo esc_html($row->RegistrationDate ?? ''); ?></td>
                                    <td></td> <!-- Teilnahmebeginn - Ende (Blank) -->
                                    <td><?php echo esc_html($row->TimeOnline ?? ''); ?></td>
                                    <td><?php echo esc_html($formatted_geburtsdatum); ?></td>
                                    <td><?php echo esc_html($plz_und_ort); ?></td> <!-- Added PLZ und Ort Cell -->
                                    <td><?php echo esc_html($plz); ?></td>
                                    <td><?php echo esc_html($ort); ?></td>
                                    <td><?php echo esc_html($land); ?></td>
                                    <td><?php echo esc_html($berufsgruppe); ?></td>
                                    <td><?php echo esc_html($fachrichtung); ?></td>
                                    <td><?php echo esc_html($institution); ?></td>
                                    <td><?php echo esc_html($taetigkeitsbereich); ?></td>
                                    <td><?php echo esc_html($row->OptOut ?? ''); ?></td>
                                    <td><?php echo esc_html($titel_full); ?></td>
                                    <td><?php echo esc_html($arztnummer); ?></td>
                                    <!-- REMOVED: Registrierungsnummer Cell -->
                                    <td><?php echo esc_html($row->EventID ?? ''); ?></td>
                                    <td><?php echo esc_html($row->EventTitle ?? ''); ?></td>
                                    <td><?php echo esc_html($row->start_date ?? ''); ?></td> <!-- Event Start Date -->
                                    <td><?php echo esc_html($row->end_date ?? ''); ?></td>
                                    <td><?php echo esc_html($row->GoToWebinarID ?? ''); ?></td>
                                    <td><?php echo esc_html($row->TicketID ?? ''); ?></td>
                                    <td><?php echo esc_html($row->TicketTypeName ?? ''); ?></td> <!-- <-- ADDED -->
                                    <td><?php echo esc_html($row->RSVPStatus ?? ''); ?></td>
                                    <td><?php echo esc_html($row->GoToWebinarJoinUrl ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $html_column_count; ?>">No attendees found<?php echo $selected_event_id ? ' for the selected event' : ''; ?>.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>

            </div>
        </div>
    </div><!-- #content -->
</div><!-- #primary -->

<style>
/* Container for the event-specific actions */
.secondary-filters {
    margin-top: 15px;
    margin-bottom: 20px;
    padding: 15px;
    border: 1px solid #ddd;
    border-left: 4px solid #d63638;
    background-color: #fef7f7;
}
/* This stops the inner form from having a double-border */
.secondary-filters .event-filter-form {
    margin-bottom: 15px;
    padding: 0;
    border: none;
    background: transparent;
}
/* New style for the special export button */
.export-button-special {
    background-color: #d63638 !important;
    border-color: #d63638 !important;
    color: #fff !important;
}
.export-button-special:hover {
    background-color: #b02a2c !important;
    border-color: #b02a2c !important;
}
/* A little spacing between the two export buttons */
.secondary-filters .export-button {
    margin-right: 10px;
}
/* Styles remain the same */
.event-filter-form { margin-bottom: 20px; padding: 15px; background-color: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; }
.event-filter-form label { margin-right: 10px; font-weight: bold; }
.event-filter-form select { margin-right: 10px; min-width: 200px; }
.event-filter-form .button, .export-button { background-color: #0073aa; color: #fff; padding: 8px 15px; text-decoration: none; font-weight: bold; border-radius: 3px; border: 1px solid #0073aa; cursor: pointer; vertical-align: middle; }
.event-filter-form .button:hover, .export-button:hover { background-color: #005a87; border-color: #005a87; }
.clear-button { background-color: #a0a5aa; border-color: #a0a5aa; }
.clear-button:hover { background-color: #787c82; border-color: #787c82; }
.export-button { margin-bottom: 15px; display: inline-block; margin-left: 10px; }
table { width: 100%; border-collapse: collapse; margin-top: 15px; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; white-space: nowrap; }
th { background-color: #f2f2f2; font-weight: bold; }
.dt-buttons .buttons-copy, .dt-buttons .buttons-csv, .dt-buttons .buttons-print { background-color: #0073aa !important; color: white !important; border-radius: 3px !important; margin-left: 5px; }
.notice { margin-bottom: 15px; padding: 10px; border-left: 4px solid #72aee6; }
.notice.notice-warning { border-left-color: #ffb900; }
.notice p { margin: 0; padding: 0; }
.is-dismissible { position: relative; }

/* NEW FIXED HEADER AND SCROLL STYLES */
/* Table wrapper with fixed height and scrolling */
.dataTables_wrapper {
    position: relative;
    clear: both;
    zoom: 1;
}

/* Make the table scrollable with fixed height */
.dataTables_scroll {
    clear: both;
    position: relative;
}

.dataTables_scrollHead {
    overflow: hidden;
    position: sticky;
    top: 0;
    z-index: 99;
    background: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.dataTables_scrollBody {
    position: relative;
    overflow: auto;
    max-height: 70vh !important;
    width: 100%;
}

/* Always show scrollbars */
.dataTables_scrollBody::-webkit-scrollbar {
    -webkit-appearance: none;
    width: 14px;
    height: 14px;
}

.dataTables_scrollBody::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.dataTables_scrollBody::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 10px;
    border: 2px solid #f1f1f1;
}

.dataTables_scrollBody::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Firefox scrollbar */
.dataTables_scrollBody {
    scrollbar-width: thin;
    scrollbar-color: #888 #f1f1f1;
}

/* Ensure headers align with body */
.dataTables_scrollHead table,
.dataTables_scrollBody table {
    table-layout: fixed;
}

/* Duplicate scrollbar at top */
.dataTables_scroll-top {
    overflow-x: auto;
    overflow-y: hidden;
    height: 20px;
    margin-bottom: 5px;
    border: 1px solid #ddd;
    background: #f9f9f9;
}

.dataTables_scroll-top-inner {
    height: 1px;
}
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    if ($.fn.dataTable) {
        try {
            // Create top scrollbar
            var $topScroll = $('<div class="dataTables_scroll-top"><div class="dataTables_scroll-top-inner"></div></div>');
            $('#courses_attendees_table').before($topScroll);
            
            var table = $('#courses_attendees_table').DataTable({
                dom: 'Bfrtip',
                buttons: ['copy', 'csv', 'print'],
                order: [[21, 'desc']],
                pageLength: 25,
                scrollX: true,
                scrollY: '70vh',
                scrollCollapse: true,
                paging: true,
                fixedHeader: false, // We're using CSS sticky instead
                responsive: false
            });
            
            // After table is initialized, sync the scrollbars
            setTimeout(function() {
                var $scrollBody = $('.dataTables_scrollBody');
                var $scrollTop = $('.dataTables_scroll-top');
                var scrollWidth = $scrollBody.get(0).scrollWidth;
                
                // Set width of top scroll inner div to match table width
                $('.dataTables_scroll-top-inner').width(scrollWidth);
                
                // Sync scrolling
                $scrollTop.on('scroll', function() {
                    $scrollBody.scrollLeft($(this).scrollLeft());
                });
                
                $scrollBody.on('scroll', function() {
                    $scrollTop.scrollLeft($(this).scrollLeft());
                });
            }, 100);
            
        } catch (e) {
            console.error("Error initializing DataTables:", e);
            $('#courses_attendees_table').before('<p style="color:red;">Error initializing the table features.</p>');
        }
    } else {
        console.error("DataTables library not loaded.");
        $('#courses_attendees_table').before('<p style="color:red;">Table library not loaded. Sorting/filtering features unavailable.</p>');
    }
});
</script>
<?php
locate_template('footer-reports.php', true);
?>
