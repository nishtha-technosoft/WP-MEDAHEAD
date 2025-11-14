<?php

/**
 * reports_users.php
 *
 * Helper Functions and Templating Engine for the Reports
 *
 *
 * @author fnsch
 * @version 0.1 ca. 2016-01-01
 * @since
 *		- 2017-11-20 removed new init file
 *
 */


defined( 'ABSPATH' ) or die( "Access denied !" );


define('PAGEID_REPORT_1', 97389);
define('PAGEID_REPORT_VG', 78769);

$_CachedBpIds = array ();

// Style Sheets and JS Files only for reports
if ( ! function_exists( 'reports_scripts_enque' ) ) :

	function reports_scripts_enque() {
			if (is_admin()) return;




			// DEREGISTER Styles and js files for Main Website for No-Conflict

			// Deregister the jquery version bundled with wordpress
			wp_dequeue_script( 'jquery' );
			wp_deregister_script( 'jquery' );

			//  Deregister .js and .css: colourbox, yarp style, google fonts, greylargestyle, etc
			wp_deregister_script( 'cookie' );
			wp_deregister_script( 'font-resize' );
			wp_deregister_script( 'jcarousel' );
			wp_deregister_script( 'autocomplete' );
			wp_deregister_script( 'jtooltip' );
			wp_deregister_script( 'jquery-ui' );
			wp_deregister_script( 'jquery-bbq' );
			wp_deregister_script( 'jquery-placeholder' );
			wp_deregister_script( 'dtheme-ajax-js' );
			wp_deregister_script( 'js-init' );
			wp_deregister_script( 'js-init-resize' );

			//  Deregister colourbox, yarp style, google fonts, greylargestyle, etc
			wp_deregister_script( 'colorbox' );
			wp_deregister_script( 'colorbox-wrapper' );


			wp_deregister_style( 'ui_lightness' );

			wp_dequeue_style( 'mm-stylesheet' );
			wp_deregister_style( 'mm-stylesheet' );
			wp_deregister_style( 'mm-print-stylesheet' );

			wp_deregister_style( 'widget' );
			wp_deregister_style( 'colorbox' );
			wp_deregister_style( 'el_main_large' );
			wp_deregister_style( 'colorbox-theme2' );
			wp_deregister_style( 'yarppWidgetCss' );


			// De-register Foundation Script(s) for OVerview, maybo not on Single pages
			wp_dequeue_script( 'mm-foundation' );
			//wp_deregister_script( 'mm-foundation' );
			wp_dequeue_script( 'mm-foundation-init' );
			//wp_deregister_script( 'mm-foundation-init' );
			wp_dequeue_script('fastclick');



				// Enqueue Main Stylesheet
			wp_register_style(
				'reports_datatable',
				get_stylesheet_directory_uri() . '/reports/library/datatables.css'
			);

			wp_register_style(
				'reports_main',
				get_stylesheet_directory_uri() . '/reports/css/reports.css'
			);

			// jQuery is loaded in the header.
			wp_register_script(
				'jquery',
				get_template_directory_uri() . '/easydoc/js/vendor/jquery.js',
				array(),
				'2.1.3',
				false
			);

			wp_register_script(
				'datatables',
				get_template_directory_uri() . '/reports/library/datatables.js',
				array('jquery'),
				'1.10.12',
				true
			);

			wp_register_script(
				'datatables_init',
				get_template_directory_uri() . '/reports/js/reports_init.js',
				array('datatables'),
				'0.0.1',
				true
			);

			wp_enqueue_style( 'reports_main' );
			wp_enqueue_style( 'reports_datatable' );

			wp_enqueue_script( 'datatables' );
			// wp_enqueue_script( 'datatables_init' );

	}
	add_action('wp_enqueue_scripts', 'reports_scripts_enque', 999);
endif;


if ( ! function_exists( 'get_newsletters' ) ) :

/**
	* Get All Mailinglists and generate List for a User ID
	* @param int $user_id
	* @return array*
	*/
	 function get_newsletters( $user_id ) {
		global $Knews_plugin;
		$oReturn = array();

		if (!isset($Knews_plugin)){
			return new WP_Error( 'get_newsletters', __( 'Knews not installed' ), array( 'status' => 404 ) );
		}
		if ( empty($user_id) ) {
			return new WP_Error( 'get_newsletters', __( 'No User found.' ), array( 'status' => 403 ) );
		}

		if (!$Knews_plugin->initialized) $Knews_plugin->init();

		$array_knewslist = $Knews_plugin->tellMeLists();

		$user_info = get_userdata( $user_id );
		$user_email = $user_info->user_email;
		$user_newslist = user_subscribed_list($user_email);
		if (!is_array($user_newslist)) { $user_newslist = (array)$user_newslist; }

		foreach ($array_knewslist as $kID=>$kName) {
			if ( in_array($kID, $user_newslist) ) {
				$oReturn[] = array (
						'title' => $kName,
						'subscription' => true,
						'id'	=> $kID
				);
			}
			else {
				$oReturn[] = array (
						'title' => $kName,
						'subscription' => false,
						'id'	=> $kID
				);
			}
		} // endforeach

		return $oReturn;
	}

/**
	* Get All Mailinglists and generate List for a User ID
	* @param int $user_id
	* @return array*
	*/
	 function get_newsletters_ids( $user_id ) {
		global $Knews_plugin;
		$oReturn = array();

		if (!isset($Knews_plugin)){
			return new WP_Error( 'get_newsletters', __( 'Knews not installed' ), array( 'status' => 404 ) );
		}
		if ( empty($user_id) ) {
			return new WP_Error( 'get_newsletters', __( 'No User found.' ), array( 'status' => 403 ) );
		}

		if (!$Knews_plugin->initialized) $Knews_plugin->init();

		$array_knewslist = $Knews_plugin->tellMeLists();

		$user_info = get_userdata( $user_id );
		$user_email = $user_info->user_email;
		$user_newslist = user_subscribed_list($user_email);
		return $user_newslist;

	}

	function get_newsletter_list() {
		global $Knews_plugin;
		$oReturn = array();

		if (!$Knews_plugin->initialized) $Knews_plugin->init();

		$array_knewslist = $Knews_plugin->tellMeLists();

		foreach ($array_knewslist as $kID=>$kName) {
			$oReturn[] = $kName;
		} // endforeach

		return $oReturn;
	}
endif;


/**
 * Get users by BuddyPress xprofile data.
 *
 * @author J.D. Grimes <jdg@codesymphony.co>
 *
 * @param int    $field_id The ID of the field to search in.
 * @param string $value    The value to search for.
 *
 * @return int[] The IDs of the users matching the search.
 */
function my_bp_get_users_by_xprofile( $field_id, $value ) {

	global $wpdb;

	$user_ids = $wpdb->get_col(
		$wpdb->prepare(
			"
				SELECT user_id
				FROM {$wpdb->prefix}bp_xprofile_data
				WHERE field_id = %d
					AND value = %s
			"
			, $field_id
			, $value
		)
	);
	return $user_ids;
}

function my_bp_get_xprofile_fieldvalues( $field_id ) {

    global $wpdb;
    $field_values = $wpdb->get_col(
        $wpdb->prepare(
            "
                SELECT name
                FROM {$wpdb->prefix}bp_xprofile_fields
                WHERE parent_id = %d
            "
            , $field_id
        )
    );
    return $field_values;
}


if ( ! function_exists( 'getelapsedtime' ) ) :
	function getelapsedtime( $context ) {
		$now_sec = substr(($curtime = microtime()), 11, 10);
		$now_msec = substr($curtime, 2, 3);
		$start_sec = $context['unix_time'];
		$start_msec = substr($context['microsec'], 0, 3);

		$elapsed = 1000*($now_sec - $start_sec) + ($now_msec - $start_msec);
		if ($elapsed < 1000) $time = $elapsed . ' msec';
		else $time = number_format($elapsed/1000) . '.' . $elapsed%1000 . ' sec';
		return $time;
	}
endif;

function WPTime_admin_checker(){
	if( is_user_logged_in() ){ // check if user is logged or not logged
		$get_user_id = get_current_user_id(); // get user ID
		$get_user_data = get_userdata($get_user_id); // get user data
		$get_roles = $get_user_data->roles; // get user role
		return in_array('administrator', $get_roles); // check if role is admin
	}
}

function BPGetFieldId($aFieldName)
{
    global $_CachedBpIds;

	if ( is_array($_CachedBpIds) && !empty($_CachedBpIds))
	{
    	// Is id in cache, return it
    	if (array_key_exists($aFieldName, $_CachedBpIds))
    	{
        	return $_CachedBpIds[$aFieldName];
        }
    	// Search id and store it
    	$lId = xprofile_get_field_id_from_name($aFieldName);
    	$_CachedBpIds[$aFieldName] = $lId;
    }
    return $lId;
} // BPGetFieldId

function BpGetProfileData($aFieldName, $aUserId) {
    global $wpdb;

    $lValue = $wpdb->get_col(
        $wpdb->prepare(
            "
            SELECT `value`
            FROM `wp_MM_bp_xprofile_data`
            WHERE `field_id` = %d AND `user_id` = %d",
            BPGetFieldId($aFieldName),
            $aUserId
        )
    );

    return $lValue[0];
}

// Check if get parameter senttomeindfp is set, do update in database
if (isset($_GET['senttomeindfp'])) {
    global $wpdb;

    $_easydocdata = $wpdb->prefix . "easydocdata";
    $lQuery = 'UPDATE '.$_easydocdata.' SET senttomeindfp = 1, meindfpstatus = NULL WHERE easydocid = '.$_GET['senttomeindfp'];
    $wpdb->query($lQuery);

    echo ("Updated database");
    exit;
}


function getUserDataObject($userId) {
    global $wpdb; // Use WordPress's global database connection object

    // Prepare the SQL statement with the provided user ID
    $sql = $wpdb->prepare(
        "SELECT 
            e.*, 
            u.user_login,
            u.user_email,
            u.display_name,
            
            /* Select Anrede */
            m1.value AS anrede,

            /* Select Arzt-Nummer */
            m3.value as aknr,

            /* Calculate Age from Birth Date */
            YEAR(CURRENT_TIMESTAMP) - YEAR(m2.value) - (RIGHT(CURRENT_TIMESTAMP, 5) < RIGHT(m2.value, 5)) AS age,

            /* Select Vorname */
            v.value AS vorname,

            /* Select Nachname */
            n.value AS nachname,

            /* Get Wordpress_User_email */
            u.user_email as Wordpress_User_email,

            /* Select Geburtsdatum */
            g.value AS bdate,

            /* Select WordPress Role */
            w.meta_value AS profession,

            /* Select Akademischer_Titel (Academic Title) */
            at.value AS Grad

        FROM wp_MM_apokollegdata e

        /* Join wp_MM_users table */
        LEFT JOIN wp_MM_users AS u ON u.ID = e.UID
        
        /* Join for Anrede */
        LEFT JOIN wp_MM_bp_xprofile_data AS m1 ON m1.user_id = e.UID AND m1.field_id = 34
        
        /* Join for Geburtsdatum (Birth Date) */
        LEFT JOIN wp_MM_bp_xprofile_data AS m2 ON m2.user_id = e.UID AND m2.field_id = 3
        
        /* Join for Arzt-Nummer */
        LEFT JOIN wp_MM_bp_xprofile_data AS m3 ON m3.user_id = e.UID AND m3.field_id = 15
        
        /* Join for Vorname (First Name) */
        LEFT JOIN wp_MM_bp_xprofile_data AS v ON v.user_id = e.UID AND v.field_id = 2

        /* Join for Nachname (Last Name) */
        LEFT JOIN wp_MM_bp_xprofile_data AS n ON n.user_id = e.UID AND n.field_id = 1

        /* Join for Geburtsdatum */
        LEFT JOIN wp_MM_bp_xprofile_data AS g ON g.user_id = e.UID AND g.field_id = 3

        /* Join for WordPress Role */
        LEFT JOIN wp_MM_usermeta AS w ON w.user_id = u.ID AND w.meta_key LIKE 'wp_MM_capabilities'

        /* Join for Akademischer_Titel (Academic Title) as Grad */
        LEFT JOIN wp_MM_bp_xprofile_data AS at ON at.user_id = e.UID AND at.field_id = 37

        WHERE e.UID = %d
        ORDER BY e.time DESC",
        $userId
    );

    // Execute the query and retrieve the result
    $results = $wpdb->get_row($sql);

    // Check if results exist
    if (!$results) {
        //logMessage("[WARNING] No data found for UID: $userId");
        return null;
    }

    // Log the retrieved data for debugging
    //logMessage("[INFO] Retrieved data for UID: $userId: " . print_r($results, true));

    // Return the results as an object for easy access
    return $results;
}
