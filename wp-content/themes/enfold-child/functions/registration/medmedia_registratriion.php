<?php

	/**
	 * assets/functions/ajax-registration.php
	 *
	 * @desc        Handles Ajax Registration
	 * @author      fnsch
	 * @version     0.0.2
	 * @since       2018-02-05
	 * changes:
	 *      2022-08-29 Added required Field PLZ
	 *      2022-08-081 Updates for multi Step Registraion Process
	 *  2022-05-10 Updated Grid for small Devices
	 *  2019-04-25 Google Analytics bei Registrierung (DMO)
	 *  2018-03-03 Defined pre_register_check()
	 *
	 */

// Exit if accessed directly
	if ( !defined( 'ABSPATH' ) ) exit;

// Do includes
	include_once ('mm_profilereminder_db.php');


	class MM_RegisterUser
	{
		/**
		 * Action hook used by the AJAX class.
		 *
		 * @var string
		 */
		const ACTION = 'mm_ajax_register';

		/**
		 * Action argument used by the nonce validating the AJAX request.
		 *
		 * @var string
		 */
		const NONCE = 'mm-register-ajax';
		const NONCE_NEWSLETTER = 'mm-ajax-newsletter';

		// Medmedia is Blog Nr. 1
		private $blogid = '1';
		private $CurrentToken = '';

		/**
		 * Register the AJAX handler class with all the appropriate WordPress hooks.
		 */
		public static function register()
		{
			$handler = new self();
			/*
			$easydoc_cpt_name = 'diepunkteon';
			$easydoc_cpt_aktuelles_name = 'diepunkteon-aktuell';
			$easydoc_cpt_pages_name = 'diepunkteonpages';
			*/
			$post_type = get_post_type();

			//add_action('wp_ajax_' . self::ACTION, array($handler, 'handle'));
			/*
			if (
				/*$post_type == $easydoc_cpt_name
				|| $post_type == $easydoc_cpt_pages_name
				|| is_page( PAGEID_DIEPUNKTEON )
				|| is_page( PAGEID_DIEPUNKTEPROFILE )
				|| is_post_type_archive( $easydoc_cpt_name )
				|| is_post_type_archive( $easydoc_cpt_pages_name )
				|| is_page ('110146')
				$post_type == SPIO_CPT_POSTS_NAME
				|| $post_type == SPIO_CPT_TUMOR_NAME
				|| $post_type == SPIO_CPT_SUBSTANZ_NAME
				|| is_page( PAGEID_SPIO )
				|| is_post_type_archive( SPIO_CPT_TUMOR_NAME )
				|| is_post_type_archive( SPIO_CPT_SUBSTANZ_NAME )
				) {
			}
			else { */
			if ( !is_user_logged_in() )
			{
				// Register Ajax for Not Logged in Users
				add_action('wp_ajax_nopriv_' . self::ACTION, array($handler, 'handle'));
				add_action('wp_loaded', array($handler, 'register_script'));
				// Load Template into footer
				add_action( 'wp_footer', array($handler, 'mm_load_registerpopup'), 12 );
				// Get the session token
				add_action('set_logged_in_cookie', array ($handler, 'check_login_action'), 10, 6);
			}
		} // register

		public function check_login_action($logged_in_cookie = false, $expire = ' ', $expiration = 0, $user_id = 0, $action = 'logged_out', $token = '')
		{
			$this->CurrentToken = $token;
		}

		/**
		 * Register  Enques and AJAX JavaScript.
		 */
		public function register_script()
		{
			$lStylePath = get_template_directory_uri() . '/assets/css/';
			wp_register_style(
				'mm2_registration_style',
				$lStylePath . 'mm2_registration.css',
				array(),
				mm_cachebuster($lStylePath . 'mm2_registration.css'),
				false
			);
			wp_enqueue_style('mm2_registration_style');

			wp_register_script(
				'register-login-script',
				get_template_directory_uri() . '/assets/js/ajax-register-script-2.js', // Duplicated AjAx Script
				array('jquery')
			);
			wp_localize_script(
				'register-login-script',
				'ajax_register_object',
				$this->get_ajax_data()
			);
			wp_enqueue_script('register-login-script');
			wp_register_script(
				'jquery-validate',
				get_template_directory_uri() . '/assets/js/vendor/jquery/jquery.validate.min.js',
				array('jquery'),
				'1.19.5'
			);
			wp_enqueue_script('jquery-validate');

		} // register_script


		/**
		 * Get the AJAX data that WordPress needs to output.
		 *
		 * @return array
		 */
		private function get_ajax_data()
		{
			return array(
				'ajaxurl' 	=> admin_url( 'admin-ajax.php' ),
				'action' 	=> self::ACTION,
				'nonce' 	=> wp_create_nonce( MM_RegisterUser::NONCE ),
				'check_nonce' => wp_create_nonce( 'site_ajax_nonce' ),
			);
		}

		//
		// User Object
		//
		private $UserData = array(
			'ID'    => '',
			'user_email'    => '',
			'user_pass'     => '',
			'user_pass_2'     => '',
			'user_login'            => '',
			'name'					=> '',
			'salutation'            => '',
			'title'                 => '',
			'first_name'			=> '',
			'last_name'              => '',
			'username'				=> '',
			'nickname'				=> '',
			'role'					=> '',
			'birthday'              => '',
			'birthdayyear'          => '',
			'birthdaymonth'         => '',
			'birthdayday'           => '',
			'country'               => '',
			'professional'          => '',
			'professionalCode'      => '',
			'additionalcode'        => '',
			'doctorNumber'          => '',
			'plz'                   => '',
		);


		// Required Fields for creating a User + ErrorMessage if missing
		private $required_data = array (
			'user_email'		=> 'E-Mail ist erforderlich',
			'user_pass'			=> 'Ein Passwort ist erforderlich',
			'user_pass_2'		=> 'Bitte bestätigen Sie Ihr Passwort',
			'salutation'		=> 'Bitte wählen Sie eine Anrede',
			'first_name'		=> 'Vorname ist erforderlich',
			'last_name'			=> 'Nachname ist erforderlich',
			// 'birthday', 	--> will be generated
			'country'			=> 'Bitte wählen Sie ein Land aus',
			'professional'		=> 'Bitte wählen Sie eine Berufsgruppe',
			'plz'       => 'Bitte geben Sie eine Postleitzahl an'
		);

		public function get_RequiredRegistrationFields() {
			return  $this->required_data;
		}

		// Optional (xProfile) Fields for creating a User
		private $additional_data = array(
			'country',
			'salutation',
			'professional',
			'title',
			'professionalCode',
			'doctorNumber',
			'clientVersion',
			'clientName'
		);

		// Birthday
		private $birthdayDay = array();

		private $birthdayMonth = array(
			array("name" => "Jänner",   "id" => 1 ),
			array("name" => "Februar",  "id" => 2 ),
			array("name" => "März",     "id" => 3 ),
			array("name" => "April",    "id" => 4 ),
			array("name" => "Mai",      "id" => 5 ),
			array("name" => "Juni",     "id" => 6 ),
			array("name" => "Juli",     "id" => 7 ),
			array("name" => "August",   "id" => 8 ),
			array("name" => "September", "id" => 9 ),
			array("name" => "Oktober",  "id" => 10 ),
			array("name" => "November", "id" => 11 ),
			array("name" => "Dezember", "id" => 12 )
		);
		private $birthdayYear = array();


		private function generate_BirthdayData() {

			// Days
			for ( $d = 1; $d < 32; $d++ ) {
				$_lNewDay = array("name" => $d, "id" => $d );
				$this->birthdayDay[] = $_lNewDay;
			};

			// Years
			$_lCurrentYear = date("Y") - 1;
			for (  $y = $_lCurrentYear; $y > $_lCurrentYear - 99; $y-- ) {
				$_lnewyear = array( "name" => $y, "id" => $y);
				$this->birthdayYear[] = $_lnewyear;
			}
		} // generate_BirthdayData


		//
		// Get Data from POST, Sanitize it and Store it
		private function get_Data()
		{
			$this->UserData['user_email'] = 	!empty( $_POST['data']['user_email'] ) ? sanitize_text_field( $_POST['data']['user_email'] ) : null;
			// $this->UserData['user_email_2'] = 	!empty( $_POST['data']['user_email_2'] ) ? sanitize_text_field( $_POST['data']['user_email_2'] ) : null;

			$this->UserData['user_pass'] = 	!empty( $_POST['data']['user_pass'] ) ? sanitize_text_field( $_POST['data']['user_pass'] ) : null;
			$this->UserData['user_pass_2'] = 	!empty( $_POST['data']['user_pass_2'] ) ? sanitize_text_field( $_POST['data']['user_pass_2'] ) : null;

			$this->UserData['salutation'] = 	!empty( $_POST['data']['salutation'] ) ? sanitize_text_field( $_POST['data']['salutation'] ) : null;
			$this->UserData['title'] = 			!empty( $_POST['data']['title'] ) ? sanitize_text_field( $_POST['data']['title'] ) : null;

			$this->UserData['first_name'] = 	!empty( $_POST['data']['first_name'] ) ? sanitize_text_field( $_POST['data']['first_name'] ) : null;
			$this->UserData['last_name'] = 	!empty( $_POST['data']['last_name'] ) ? sanitize_text_field( $_POST['data']['last_name'] ) : null;

			$this->UserData['birthdayday'] = 	!empty( $_POST['data']['birthdayday'] ) ? sanitize_text_field( $_POST['data']['birthdayday'] ) : null;
			$this->UserData['birthdaymonth'] = 	!empty( $_POST['data']['birthdaymonth'] ) ? sanitize_text_field( $_POST['data']['birthdaymonth'] ) : null;
			$this->UserData['birthdayyear'] = 	!empty( $_POST['data']['birthdayyear'] ) ? sanitize_text_field( $_POST['data']['birthdayyear'] ) : null;

			$this->UserData['country'] = 		!empty( $_POST['data']['country'] ) ? sanitize_text_field( $_POST['data']['country'] ) : null;
			$this->UserData['professional'] = 	!empty( $_POST['data']['professional'] ) ? sanitize_text_field( $_POST['data']['professional'] ) : null;

			$this->UserData['doctorNumber'] = 		!empty( $_POST['data']['doctorNumber'] ) ? sanitize_text_field( $_POST['data']['doctorNumber'] ) : null;
			$this->UserData['professionalCode'] = 	!empty( $_POST['data']['professionalCode'] ) ? ( $_POST['data']['professionalCode'] ) : null;

			$this->UserData['additionalcode'] = 	!empty( $_POST['data']['additionalcode'] ) ? ( $_POST['data']['additionalcode'] ) : null;
			//
			$this->UserData['plz'] = 		!empty( $_POST['data']['plz'] ) ? sanitize_text_field( $_POST['data']['plz'] ) : null;
		} // get_Data


		/**
		 * Handles the AJAX request for the Registration
		 */
		public function handle()
		{
			//
			// Make sure we are getting a valid AJAX request
			// If not, Call dies
			check_ajax_referer( self::NONCE );

			$_JsonReturn = array(
				'status'		=> 'error',
				'message'       => array(),
				'validation'    => array(),
				'reload'		=> false
			);

			if ( is_user_logged_in() ) {
				http_response_code(400);
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['message'] = 'Sie sind schon registriert und eingeloggt.';
				$_JsonReturn['reload'] = true;
				wp_send_json( $_JsonReturn );
				die;
			}

			// Get and Sanitize and Set User Data
			self::get_Data();

			//
			// Prepare User
			//
			$_preregisterCheck = $this->pre_register_check();

			if ( $_preregisterCheck['status'] == 'error')
			{
				wp_send_json( $_preregisterCheck );
				die();
			}

			// DEV
			// $_preregisterCheck['data'] = $this->UserData;
			// $_preregisterCheck['dev'][] = 'handle';
			// 	wp_send_json( $_preregisterCheck );
			// 	die();

			// MAGIC
			$user_id = $this->insert_user();

			if ( is_wp_error( $user_id ) ) {
				error_log('REPORT: create_user - error: ' . $user_id );
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['message'][] = 'Konnte den User: '. $user_id .' nicht anlegen.';
				$_JsonReturn['reload'] = false;
				wp_send_json( $_JsonReturn );
				die();
			} else {
				$_JsonReturn['return'] = $user_id;
				$_JsonReturn['status'] = 'success';
				$_JsonReturn['reload'] = true;
				$_JsonReturn['message'][] = 'Sie wurden erfolgreich registriert';
			}

			// Is there an mail message necessary
			if ($_preregisterCheck['mailmessage'] != '')
			{
				$lHeaders = array('Content-Type: text/html; charset=UTF-8');
				$lUserEditorUrl = get_site_url(null, '/wp-admin/users.php?page=bp-profile-edit&user_id='.$user_id['id']);
				$lMailMessage = $_preregisterCheck['mailmessage'];
				$lMailMessage = str_replace('%usereditorlink%', $lUserEditorUrl, $lMailMessage);
				wp_mail('d.mores@medmedia.at', 'Registrierung: Arztnummer-Abgleich nicht möglich', $lMailMessage, $lHeaders );
			}

			wp_send_json( $_JsonReturn );
			die();
		} // handle

		private function pre_register_check() {

			// Empty mail message
			$lErrorMailMessage = '';

			$_JsonReturn  = array(
				'status'		=> 'success',
				'mailmessage'   => '',
				'message'       => array(),
				'validation'    => array(),
				'reload'		=> false
			);

			//
			// Check Required Fields
			//
			foreach ( $this->get_RequiredRegistrationFields() as $_fieldname => $_fieldmessage) {
				if ( !isset( $this->UserData[ $_fieldname ] ) )  {
					$_JsonReturn['status'] = 'error';
					$_JsonReturn['validation'][$_fieldname] = $_fieldmessage;
				}
			}

			//
			// Build the birthday
			//
			if ( !empty( $this->UserData['birthdayday'] ) && !empty( $this->UserData['birthdaymonth'] ) && !empty( $this->UserData['birthdayyear'] ) ) {
				$this->UserData['birthday'] = date( 'Y-m-d H:i:s', strtotime( $this->UserData['birthdayday'] .'-'. $this->UserData['birthdaymonth'] .'-'. $this->UserData['birthdayyear']  ) );
			}

			if ( !empty( $_JsonReturn['validation'] ) || $_JsonReturn['status'] != 'success' )   {
				$_JsonReturn['message'][] = 'Bitte füllen Sie alle erforderlichen Felder aus. ';
			}

			//
			// If Is Arzt
			//
			if ( $this->UserData['professional'] == 'Arzt' || $this->UserData['professional'] == 'Arzt/Ärztin' ) {

				// Check if in Fachgruppe is Zahn... selected
				$lZahnarztExists = false;
				foreach ($this->UserData['professionalCode'] as $lFachgruppe) {
					if (strpos($lFachgruppe, "Zahn") === 0) {
						$lZahnarztExists = true;
						break;
					}
				}

				// Birthday is required if not Zahn...
				// Doktornumber is required if not Zahn...
				// professionalCode is required

				if (!$lZahnarztExists) {
					if (empty($this->UserData['birthdayday'])) {
						$_JsonReturn['status'] = 'error';
						$_JsonReturn['validation']['birthdayday'] = '';
					}
					if (empty($this->UserData['birthdaymonth'])) {
						$_JsonReturn['status'] = 'error';
						$_JsonReturn['validation']['birthdaymonth'] = '';
					}

					if (empty($this->UserData['birthdayyear'])) {
						$_JsonReturn['status'] = 'error';
						$_JsonReturn['validation']['birthdayyear'] = 'Bitte geben Sie Ihren Geburtstag an.';
					}
				}

				if ( empty( $this->UserData[ 'professionalCode' ] ) )  {
					$_JsonReturn['status'] = 'error';
					$_JsonReturn['validation']['professionalCode'] = '';
				}

				if (!$lZahnarztExists) {
					if (empty($this->UserData['doctorNumber']) && ($this->UserData['country'] == 'Österreich')) {
						$_JsonReturn['status'] = 'error';
						$_JsonReturn['validation']['doctorNumber'] = 'Arztnummer ist erforderlich';
					}
				}

				if ( empty( $this->UserData[ 'professionalCode' ] ) )  {
					$_JsonReturn['status'] = 'error';
					$_JsonReturn['validation']['professionalCode'] = 'Ein Fachgebiet ist erforderlich';
				}

				if ( !$lZahnarztExists && $_JsonReturn['status'] == 'success' && $this->UserData['country'] == 'Österreich' && (
						( MM_TARGET == 'LIVE' ) ||
						( MM_TARGET == 'DEV' ) && ( $_SERVER['REMOTE_ADDR'] != '192.168.190.38' ) ) )
				{

					$_possibleArztnummer = mm_get_arztnummer ( $this->UserData['first_name'], $this->UserData['last_name'], $this->UserData['birthday'], $lHttpCode );
					error_log('possible: '.$_possibleArztnummer);
					error_log('httpcode: '.$lHttpCode);

					if ( !$_possibleArztnummer ) {
						// Check if Server problems
						if ($lHttpCode == 404)
						{
							// $_JsonReturn['status'] = 'error';
							// $_JsonReturn['validation']['doctorNumber'] = 'Keine Arztnummer gefunden. Bitte überprüfen Sie Ihre Daten.';
							error_log('REGISTRATION: Abfrage Arztnummer - Statuscode 404.');

							// Send email
							$lErrorMailMessage =
								'<b>Aktion notwendig!</b><br><br>'.
								'Für den Benutzer '.$this->UserData['user_email'].' konnte die Arztnummer '.$this->UserData['doctorNumber'].' nicht automatisch abgeglichen werden.<br>'.
								'<br>Der Service lieferte 404 (wrschl. ungleiche Arztnummer), <a href="%usereditorlink%">bitte manuell abgleichen</a>.<br><br>'.
								'Wordpress Backend';
							// return ($_JsonReturn);
						} else {
							// Server error, send message to admin to do it manually
							error_log('REGISTRATION: AK Server problem, Service nicht verfügbar - User: ' . $this->UserData[ 'doctorNumber' ] . ' .' );

							// Send email
							$lErrorMailMessage =
								'<b>Aktion notwendig!</b><br><br>'.
								'Für den Benutzer '.$this->UserData['user_email'].' konnte die Arztnummer '.$this->UserData['doctorNumber'].' nicht automatisch abgeglichen werden.<br>'.
								'<br>Der Service ist derzeit nicht verfügbar, <a href="%usereditorlink%">bitte manuell abgleichen</a>.<br><br>'.
								'Wordpress Backend';
						}
					} else if ( $_possibleArztnummer != $this->UserData[ 'doctorNumber' ] ) {
						$_JsonReturn['status'] = 'error';
						$_JsonReturn['validation']['doctorNumber'] = 'Keine Arztnummer gefunden. Bitte überprüfen Sie Ihre angegebene Arztnummer.';
						$_JsonReturn['doktornumber'] = $_possibleArztnummer;
						error_log('REGISTRATION: Abfrage Arznummer - keine Uebereinsstimmung gefunden. Von AK: ' . $_possibleArztnummer . ' - User: ' . $this->UserData[ 'doctorNumber' ] . ' .' );
						return( $_JsonReturn );
					}

					if ($lHttpCode == 200) {
						error_log('REGISTRATION: Abfrage Arztnummer - SUCCESS.');
					}
				}
			} // Is Arzt

			//
			// Check if Password are correct
			//
			if ( $this->UserData['user_pass'] != $this->UserData['user_pass_2'] ) {
				$_JsonReturn['status'] = 'error';
				//$_JsonReturn['message'][] = 'Die Passwörter stimmen nicht überein.';

				$_JsonReturn['validation']['user_pass'] = 'Die Passwörter stimmen nicht überein.';
				$_JsonReturn['validation']['user_pass_2'] = '';
			}

			//
			// Check if email exists in the system
			//
			$_exists = email_exists( $this->UserData['user_email'] );
			if ( $_exists ) {
				error_log('REPORT: create_user - email already exists:' . $this->UserData['user_email'] );
				$_JsonReturn['status'] = 'error';
				// $_JsonReturn['message'][] = 'Für diese Email existiert bereits ein Konto.';
				$_JsonReturn['validation']['user_email'] = 'Für diese Email existiert bereits ein Konto.';
				$_JsonReturn['message'] = 'Für diese Email existiert bereits ein Konto.';
			}

			//
			// Make Password, is not used
			if ( empty( $this->UserData['user_pass'] ) ) {
				$this->UserData['user_pass'] = wp_generate_password( 8, false );
			}

			//
			// Generate User Name
			// Generate Login Name
			//
			if ( empty( $this->UserData['username'] ) ) {
				$this->UserData['username'] = mm_generate_Username( $this->UserData['first_name'], $this->UserData['last_name']);
				$this->UserData['user_login'] = $this->UserData['username'];
			}

			if ( empty( $this->UserData['name'] ) ) {
				$this->UserData['name'] = $this->UserData['first_name'] . ' ' . $this->UserData['last_name'];
			}

			if ( empty( $this->UserData['nickname'] ) ) {
				$this->UserData['nickname'] = $this->UserData['last_name'];
			}

			//
			// Set Role to System Role
			//
			$_ndconfigs = new MM_Configs();
			$_ndconfig_roles = $_ndconfigs->get_Roles();
			//Berufsgruppe = field_38
			if ( in_array( $this->UserData['professional'], $_ndconfig_roles ) && $this->UserData['professional'] != 'administrator' ) {
				$this->UserData['role'] =  $_ndconfig_roles[ $this->UserData['professional'] ];
			} else {
				$this->UserData['role']  = 'subscriber';
			}
			$this->UserData['role'] =  $_ndconfig_roles[ $this->UserData['professional'] ];

			// Set mail message
			$_JsonReturn['mailmessage'] = $lErrorMailMessage;

			return $_JsonReturn;

		} // pre_register_check


		protected function insert_user()
		{

			global $wpdb;

			$_JsonReturn  = array(
				'status'		=> 'success',
				'message'       => array(),
				'validation'    => array(),
				'reload'		=> false,
				'id'			=> '',
			);

			// If Multisite is used
			if ( is_multisite() )
			{
				$_JsonReturn['dev'][] = 'in multisite';
				remove_filter( 'bp_core_activate_account', 'bp_user_activate_field' );
				remove_filter( 'wpmu_signup_user_notification', 'complete_registratian_and_stuff', 1, 4 );
				add_filter( 'wpmu_signup_user_notification', '__return_false' );

				// Set User Role and Blogid in stdClass $user
				// $user->add_to_blog = $this->blogid;

				// wpmu_signup_user needs an array, not an object
				$user_data_array = json_decode( json_encode( $this->UserData ), true);

				$_JsonReturn['data'] = $user_data_array;
				$_JsonReturn['data_object'] = $this->UserData;
				//$_dosignupuser
				wpmu_signup_user(
					$this->UserData['user_login'],
					$this->UserData['user_email'],
					array(
						'add_to_blog' => $this->blogid,
						'role' => $this->UserData['role'],
						'new_role' => $this->UserData['role']
					)
				);
				//$_JsonReturn['dev'][] = $_dosignupuser;

				switch_to_blog( $this->blogid );
				//
				// Activate User
				//
				$key = $wpdb->get_var(
					$wpdb->prepare( "SELECT activation_key FROM {$wpdb->signups} WHERE user_login = %s AND user_email = %s",
						$this->UserData['user_login'],
						$this->UserData['user_email']
					)
				);

				$ret = wpmu_activate_signup( $key );

				$_JsonReturn['dev'][] = $ret;

				// New User should have been created and activated by now
				$new_user = get_user_by( 'email', $this->UserData['user_email'] );

				if ( !$new_user ) {
					$_JsonReturn['status'] = 'error';
					$_JsonReturn['message'][] = 'Benutzer konnte nicht angelegt werden.';
					$_JsonReturn['dev'][] = $new_user;
					return( $_JsonReturn );
				}

				$user_id = $new_user->ID;

				wp_update_user( array(
					'ID' => $user_id,
					'user_pass' => $this->UserData['user_pass'],
					'first_name' => $this->UserData['first_name'],
					'last_name' => $this->UserData['last_name'],
					'nickname' => $this->UserData['nickname'],
					'display_name' => $this->UserData['first_name'].' '.$this->UserData['last_name'],
					'role' => $this->UserData['role']
				));

				add_filter( 'wpmu_signup_user_notification', 'complete_registratian_and_stuff', 1, 4 );
				add_filter( 'bp_core_activate_account', 'bp_user_activate_field' );
				add_filter( 'wpmu_signup_user_notification', '__return_true' );

			}
			else {
				// if no Multisite
				$user_id = $update ? wp_update_user( $this->UserData ) : wp_insert_user( $this->UserData );
			}

			if ( is_wp_error( $user_id ) ) {
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['message'][] = 'Benutzer konnte nicht angelegt werden.';
				return( $_JsonReturn );
			}


			// Continue with Additional Data
			// ToDO sync Buddypress Fields Vorname + Nachname

			$_ndconfigs = new MM_Configs();
			$_ndconfig_xprofile = $_ndconfigs->get_xProfileFieldsConfig();

			if ( function_exists( 'xprofile_set_field_data' ) ) {

				// Debug
				// $field_id = xprofile_get_field_id_from_name( 'Vorname');
				// return new WP_Error( 'json_invalid_url_Xprofile','Vorname'. $field_id, array( 'status' => 400 ) );

				// Sync Wordpress Names to BPs Xprofile
				xprofile_set_field_data( $_ndconfig_xprofile['name']['id'], $user_id, $this->UserData['first_name'] );
				xprofile_set_field_data( $_ndconfig_xprofile['surname']['id'], $user_id, $this->UserData['last_name'] );

				if ( !empty( $this->UserData['birthday'] ) ) {
					xprofile_set_field_data( $_ndconfig_xprofile['birthday']['id'], $user_id, $this->UserData['birthday'] );
				}

				xprofile_set_field_data( $_ndconfig_xprofile['country']['id'], $user_id, $this->UserData['country'] );
				xprofile_set_field_data( $_ndconfig_xprofile['plz']['id'], $user_id, $this->UserData['plz'] );

				if ( !empty( $this->UserData['title'] ) ) {
					xprofile_set_field_data( $_ndconfig_xprofile['title']['id'], $user_id, $this->UserData['title'] );
				}

				xprofile_set_field_data( $_ndconfig_xprofile['salutation']['id'], $user_id, $this->UserData['salutation'] );
				xprofile_set_field_data( $_ndconfig_xprofile['professional']['id'], $user_id, $this->UserData['professional'] );

				if ( $this->UserData['professional'] == 'Arzt' ) {
					if ( !empty( $this->UserData['doctorNumber'] ) ) {
						xprofile_set_field_data( $_ndconfig_xprofile['doctorNumber']['id'], $user_id, $this->UserData['doctorNumber'] );
					} else {
						xprofile_set_field_data( $_ndconfig_xprofile['doctorNumber']['id'], $user_id, false );
					}

					if ( !empty( $this->UserData['professionalCode'] ) ) {
						xprofile_set_field_data( $_ndconfig_xprofile['professionalCode']['id'], $user_id, $this->UserData['professionalCode'] );
					}

					if ( !empty( $this->UserData['additionalcode'] ) ) {
						xprofile_set_field_data( $_ndconfig_xprofile['additionalcode']['id'], $user_id, $this->UserData['additionalcode'] );
					}
				}

			} // end xProfileFields

			// Remember not to ask for checking data again (popup) because all data should be there
			$lDB = new mm_profilereminder_db();
			$lDB->write_xprofile_updated($user_id, $lDB::SOURCE_POPUP);
			//		do_action( 'json_insert_user', $user, $data, false );
			// Sign in User and Reload
			$user_info = get_userdata( $user_id);
			wp_set_auth_cookie( $user_id );
			do_action('wp_login', $this->UserData['user_login']);
			do_action('bp_auto_activate_after_login');
			clean_user_cache( $user_id );

			$_JsonReturn['id'] = $user_id;

			$user = new stdClass();
			$user->ID = $user_id;
			//Try to get a new nonce for newsletter request
			// This needs to be done that way, as the login is after the newsletter popup, and the function would not get the user id
			global $current_user;
			$current_user = $user;
			$_JsonReturn['nonce'] = $this->createNewsletterNonce(MM_RegisterUser::NONCE_NEWSLETTER);
			// If Newsletters are checked, Register User for these
			return $_JsonReturn;
		} // insert_user


		function createNewsletterNonce($action = -1) {
			$user = wp_get_current_user();
			$uid = (int) $user->ID;
			if ( ! $uid ) {
				/** This filter is documented in wp-includes/pluggable.php */
				$uid = apply_filters( 'nonce_user_logged_out', $uid, $action );
			}
			$token = $this->CurrentToken;
			$i = wp_nonce_tick();
			return substr( wp_hash( $i . '|' . $action . '|' . $uid . '|' . $token, 'nonce' ), -12, 10 );
		}


		//
		// Generate Registration Form
		//
		/**
		 * @return void
		 * @desc DEPRECATED
		 */
		public function mm_get_RegistrationForm()
		{
			$_ndconfigs = new MM_Configs();
			$_ndconfig_xprofile = $_ndconfigs->get_xProfileFieldsConfig();

			//
			// Part 1 - Userdata
			//
			?>
			<div id="mm_register_part_1" class="cell">
			<style>label span { color:#e20613; }</style>
			<form id="mm_register" action="mm_register" method="post">
				<div class="grid-container" id="register_wrapper">
					<div class="grid-x grid-margin-x">
						<div class="cell small-12">
							<h1>Angehöriger ärztlicher, pharmazeutischer und anderer Gesundheitsberufe sowie Medienvertreter*innen und Studierende können sich hier kostenlos und unverbindlich registrieren. </h1>
							<p>
								Willkommen bei MedMedia! Mit der <strong>unverbindlichen</strong> und <strong>kostenlosen</strong> Registrierung erhalten Sie uneingeschränkten Zugang auf unsere Webseite:
							</p>
							<!--<ul class="ul-square">
								<li>Liveberichte mit Kongress-Highlights auf der Webseite und über unsere Newsletter</li>
								<li>Zugriff auf sämtliche Inhalte von „Spectrum Immunonkologie“, kurz: SPIO, der Seite, auf der Sie alle Informationen zu Zulassungen, Substanzen, Kongressen und neuen Studie rund um Checkpoint-Inhibitoren und Co. erhalten</li>
								<li>Sammeln von Fortbildungspunkten im Rahmen unserer Online-Kurse</li>
								<li>Kostenlose Registrierung zu Newslettern von MedMedia</li>
								<li>Videos zu aktuellen Studien unter Study Shortcut</li>
								<li>Sortierte Darstellung nach Medien, Fachgebieten, Rubriken etc.</li>
								<li>Themenähnliche Artikelvorschläge werden Ihnen rechts neben dem Artikel angezeigt</li>
								<li>Volltextsuche im Archiv über die MedMedia Suche rechts oben</li>
								<li>Zugriff auf das Artikel-Archiv des Verlags: Sie können hier auf mehr als 11.000 Artikel zugreifen – entweder direkt oder als PDF und ePaper</li>
							</ul>-->
						</div>
						<?php
							//
							// STEP 1 - common
							//
						?>
						<div id="mm_register_step_1" class="cell">
							<div class="grid-x grid-margin-x">
								<?php
									// EMAIL
								?>
								<div class="cell small-4 medium-2">
									<label for="user_email" class="text-left medium-text-right middle">E-Mail&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<input type="email" name="user_email" id="user_email" required value="<?php echo ( $this->UserData['user_email'] ); ?>" placeholder="E-Mail" />
								</div>
								<div class="cell small-4 medium-2">
									<label for="user_email_2" class="text-left medium-text-right middle">E-Mail bestätigen&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<input type="email" name="user_email_2" id="user_email_2" required value="<?php echo ( $this->UserData['user_email_2'] ); ?>" placeholder="E-Mail bestätigen"/>
								</div>
							</div>
							<?php
								// Password
							?>
							<div class="grid-x grid-margin-x">
								<div class="cell small-4 medium-2">
									<label for="user_pass" class="text-left medium-text-right middle">Passwort&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<input type="password" name="user_pass" id="user_pass" required value="<?php echo ( $this->UserData['user_pass'] ); ?>" placeholder="Passwort"/>
								</div>
								<div class="cell small-4 medium-2 ">
									<label for="user_pass_2" class="text-left medium-text-right middle">Passwort bestätigen&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<input type="password" name="user_pass_2" id="user_pass_2" required value="<?php echo ( $this->UserData['user_pass_2'] ); ?>" placeholder="Passwort bestätigen"/>
								</div>
							</div>
							<?php
								// SALUTATION
								$_lsalutation = mm_getXprofileFieldValues( $_ndconfig_xprofile['salutation']['id'] );
							?>
							<div class="grid-x grid-margin-x">
								<div class="cell small-4 medium-2">
									<label for="salutation" class="text-left  medium-text-right middle">Anrede&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<select name="salutation" id="salutation" required>
										<option value=""></option>
										<?php
											foreach ( $_lsalutation as $_salutation ) {
												echo ('<option value="' . $_salutation . '" ' . ( $this->UserData['salutation'] == $_salutation ? 'selected="selected"' : '' ) . '>'. $_salutation . '</option>');
											}
										?>
									</select>
								</div>
								<?php
									// Title
								?>
								<div class="cell small-4 medium-2">
									<label for="title" class="text-left medium-text-right middle">Titel</label>
								</div>
								<div class="cell small-8 medium-4">
									<input type="text" name="title" id="title" value="<?php echo ( $this->UserData['title'] ); ?>" />
								</div>
							</div>
							<?php
								// Firstname and Lastname
							?>
							<div class="grid-x grid-margin-x">
								<div class="cell small-4 medium-2">
									<label for="first_name" class="text-left medium-text-right  middle">Vorname&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<input type="text" name="first_name" id="first_name" required value="<?php echo ( $this->UserData['first_name'] ); ?>" />
								</div>
								<div class="cell small-4 medium-2">
									<label for="last_name" class="text-left medium-text-right middle">Nachname&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<input type="text" name="last_name" id="last_name" required value="<?php echo ( $this->UserData['last_name'] ); ?>" />
								</div>
							</div><?php // grid-x Name ?>
							<?php
								// Birthday and Country
								$this->generate_BirthdayData();
								$_lcountry = mm_getXprofileFieldValues( $_ndconfig_xprofile['country']['id'] );
							?>
							<div class="grid-x grid-margin-x">
								<div class="cell small-4 medium-2">
									<label for="birthday" class="text-left medium-text-right middle" id="birthdayText">Geb. Datum </label>
								</div>
								<div class="cell small-8 medium-4">
									<div class="grid-x grid-margin-x">
										<div class="cell small-4">
											<select name="birthdayday" id="birthdayday">
												<option value=""></option>
												<?php
													foreach ( $this->birthdayDay as $_bday ) {
														echo ('<option value="' . $_bday['id'] . '" ' . ( $this->UserData['birthdayday'] == $_bday['id'] ? 'selected="selected"' : '' ) . '>'. $_bday['name'] . '</option>');
													}
												?>
											</select>
										</div>
										<div class="cell small-4">
											<select name="birthdaymonth" id="birthdaymonth">
												<option value=""></option>
												<?php
													foreach ( $this->birthdayMonth as $_bmonth ) {
														echo ('<option value="' . $_bmonth['id'] . '" ' . ( $this->UserData['birthdaymonth'] == $_bmonth['id'] ? 'selected="selected"' : '' ) . '>'. $_bmonth['name'] . '</option>');
													}
												?>
											</select>
										</div>
										<div class="cell small-4">
											<select name="birthdayyear" id="birthdayyear">
												<option value=""></option>
												<?php
													foreach ( $this->birthdayYear as $_byear ) {
														echo ('<option value="' . $_byear['id'] . '" ' . ( $this->UserData['birthdayyear'] == $_byear['id'] ? 'selected="selected"' : '' ) . '>'. $_byear['name'] . '</option>');
													}
												?>
											</select>
										</div>
									</div>
								</div>
								<div class="cell small-4 medium-2">
									<label for="country" class="text-left medium-text-right middle">Land&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<select name="country" id="country" required>
										<option value=""></option>
										<?php
											foreach ( $_lcountry as $_country ) {
												echo ('<option value="' . $_country . '" ' . ( $this->UserData['country'] == $_country ? 'selected="selected"' : '' ) . '>'. $_country . '</option>');
											}
										?>
									</select>
								</div>
							</div>
							<?php
								// Professional/Berufsgruppe
								$_lprofessional = mm_getXprofileFieldValues( $_ndconfig_xprofile['professional']['id'] );
							?>
							<div class="grid-x grid-margin-x">
								<div class="cell small-4 medium-2">
									<label for="professional" class="text-left medium-text-right middle">Berufsgruppe&nbsp;<span>*</span></label>
								</div>
								<div class="cell small-8 medium-4">
									<select name="professional" id="professional" required>
										<option value=""></option>
										<?php
											foreach ( $_lprofessional as $_professional ) {
												echo ('<option value="' . $_professional . '" ' . ( $this->UserData['professional'] == $_professional ? 'selected="selected"' : '' ) . '>'. $_professional . '</option>');
											}
										?>
									</select>
								</div>
							</div><?php // grid-x ?>
						</div><?php // mm_register_step_1 cell ?>
						<?php
							//
							// STEP 2 - only Doctors
							//
						?>
						<div id="mm_register_step_2" class="cell">
							<div class="cell">
								<?php
									// Doctor Number
								?>
								<div class="grid-x grid-margin-x" id="mm_datacompletionpopup_doctornumber">
									<div class="cell small-4 medium-2">
										<label for="doctorNumber" class="text-left medium-text-right middle" id="mm_datacompletionpopup_doctorNumberLabel">Arztnummer&nbsp;<span>*</span></label>
									</div>
									<div class="cell small-8 medium-4">
										<input type="text" placeholder="z.B. 12345-67" name="doctorNumber" id="doctorNumber"  value="<?php echo( $this->UserData['doctorNumber']); ?>"/>
									</div>
								</div>
								<div class="grid-x grid-margin-x" id="mm_datacompletionpopup_doctornumber_hint">
									<div class="cell small-4 medium-2"></div>
									<div class="cell small-8 medium-10">
										<p>
											Die Registrierung auf dieser Seite ist nur mit den Daten, die Sie bei der ÖÄK hinterlegt haben, möglich.
											Sollten Sie diese nicht mehr wissen, wenden Sie sich bitte an die ÖÄK.
										</p>
									</div>
								</div>
								<?php
									// professionalCode and additionalcode
									$_lprofessionalCode = mm_getXprofileFieldValues( $_ndconfig_xprofile['professionalCode']['id'] );
									$_ladditionalcode = mm_getXprofileFieldValues( $_ndconfig_xprofile['additionalcode']['id'] );
								?>
								<div class="grid-x grid-margin-x">
									<div class="cell small-4 medium-2">
										<label for="professionalCode" class="text-left medium-text-right middle">Fachgruppe(n)&nbsp;<span>*</span></label>
									</div>
									<div class="cell small-8 medium-6">
										<select name="professionalCode" id="professionalCode" multiple="multiple">
											<?php
												foreach ( $_lprofessionalCode as $_professionalcode ) {
													echo ('<option value="' . $_professionalcode . '" ' . ( $this->UserData['professionalCode'] == $_professionalcode ? 'selected="selected"' : '' ) . '>'. $_professionalcode . '</option>');
												}
											?>
										</select>
									</div>
								</div>
								<div class="grid-x grid-margin-x">
									<div class="cell small-4 medium-2">
										<label for="additionalcode" class="text-left  medium-text-right middle">Zusatzgebiet(e)</label>
									</div>
									<div class="cell small-8 medium-6">
										<select name="additionalcode" id="additionalcode" multiple="multiple">
											<?php
												foreach ( $_ladditionalcode as $_additionalcode ) {
													echo ('<option value="' . $_additionalcode . '" ' . ( $this->UserData['professionalCode'] == $_additionalcode ? 'selected="selected"' : '' ) . '>'. $_additionalcode . '</option>');
												}
											?>
										</select>
									</div>
								</div>
								<div class="grid-x grid-margin-x">
									<div class="cell small-4 medium-2"></div>
									<div class="cell small-8 medium-10">
										<small>Sie können mehrere Fachgruppen bzw. Zusatzgebiete auswählen, indem Sie die STRG Taste beim Auswählen gedrückt halten.</small>
									</div>
								</div>
							</div>
						</div><?php // mm_register_step_2 cell ?>
						<?php
							// Nonce
							wp_nonce_field('mm_new_user_nonce', 'mm_new_user_nonce');
							// Button and Callback Container
						?>
						<div class="cell small-12">
							<div class="grid-x grid-margin-x">
								<div class="cell small-4 medium-2 medium-text-center middle">
									<input type="submit" class="btn button btn-primary" id="btn-new-user" value="Senden" <?php echo MakeOnClickTrackingCode('MM-User','click','Registration Send'); ?> />
								</div>
								<div class="cell small-6 medium-10">
									<div class="indicator" style="display:none">Bitte warten ...</div>
									<div class="alert result-message"></div>
								</div>
							</div>
						</div><?php // ?>
					</div>
				</div>
			</form>
			</div><?php // mm_register_part_1 ?>
			<?php
			//
			// Part 2 - Newsletter
			//
			?>
			<div id="mm_register_part_2" class="cell" style="display: none">
			<div class="cell">
				<h1>Anmeldung für Newsletter.</h1>
				<p>
					Was passiert in der Gesundheitspolitik? Welche aktuellen Entwicklungen gibt es in der Medizin? Was für
					Outcomes zeigen die neuesten Studien? Mit den maßgeschneiderten Newslettern der MedMedia sind Sie immer
					auf dem neuesten Stand und können sich über Neuigkeiten aus vielen Fachgebieten wie beispielsweise
					Onkologie, Urologie, Innere Medizin oder Diabetes, informieren.
				</p>
				<p><b>1. Schritt: Wählen Sie einen oder mehrere Newsletter aus.</b></p>
				<?php
					if (isset($_GET['tick'])) {
						error_log('FOOTER: before mm_get_RegistrationForm - Eyepin');
					}
					// Show all possible newsletters
					$_mm_eyepin = new MM_Eyepin();
					$_mm_eyepin->register_script();
					if (isset($_GET['tick'])) {
						error_log('FOOTER: in mm_get_RegistrationForm - after register_script');
					}
					echo $_mm_eyepin->get_eyepin_mailinglistscode_xygrid_forregistration();
					if (isset($_GET['tick'])) {
						error_log('FOOTER: after mm_get_RegistrationForm - Eyepin');
					}
				?>
			</div>
			</div><?php // mm_register_part_2 ?>
			<?php
		} // mm_get_RegistrationForm

		/**
		 * @desc Generate Registration Form - Update with MultiStep Form
		 * @return void
		 */
		public function mm25_get_RegistrationForm()
		{
			$_ndconfigs = new MM_Configs();
			$_ndconfig_xprofile = $_ndconfigs->get_xProfileFieldsConfig();

			// Part 1 - Userdata
			?>
			<div class="grid-container" id="register_wrapper">
			<form id="mm_register" action="mm_register" method="post" novalidate>
				<div class="grid-x grid-margin-x text-center">
					<div class="cell small-12">
						<h2>Neu Registrieren</h2>
					</div>
					<div class="cell small-12">
						<ul id="progressbar">
							<li></li>
							<li class="active step-1"><h3>Schritt 1 von 3: Zugangsdaten setzen</h3></li>
							<li class="step-2"><h3>Schritt 2 von 3: Ihre Daten</h3></li>
							<li class="step-3"><h3>Schritt 3 von 3: Zusatzinformationen</h3></li>
						</ul>
					</div>
				</div>
				<div class="grid-x grid-margin-x">
					<?php
						// STEP 1 - email and Password
					?>
					<fieldset class="step-1 active">
						<div class="cell small-12">
							<div class="grid-x grid-margin-x align-center">
								<div class="cell small-10 form-group">
									<label for="email" class="required hidden">E-Mail</label>
									<div class="input-wrapper">
										<input name="user_email" class="form-control" id="user_email" type="email" required pattern="email" value="<?php echo ( $this->UserData['user_email'] ); ?>" placeholder="E-Mail" autofocus autocomplete="email">
									</div>
								</div>
								<div class="cell small-10 form-group">
									<label for="user_pass" class="required hidden">Password</label>
									<input class="form-control" type="password" name="user_pass" id="user_pass" required value="<?php echo ( $this->UserData['user_pass'] ); ?>" placeholder="Passwort" autocomplete="off"/>
								</div>
								<div class="cell small-10 form-group">
									<label for="user_pass_2" class="required hidden">Password bestätigen</label>
									<input class="form-control" type="password" name="user_pass_2" id="user_pass_2" required value="<?php echo ( $this->UserData['user_pass_2'] ); ?>" placeholder="Passwort bestätigen"  autocomplete="off" />
								</div>
							</div>
						</div>
						<div class="cell small-12 text-center">
							<input type="button" name="next" class="next btn button btn-primary" value="Weiter zu Schritt 2/3" />
						</div>
					</fieldset>
					<?php
						// Step 2
					?>
					<fieldset class="step-2" style="display: none">
						<div class="cell small-12">
							<div class="grid-x grid-margin-x align-center">
								<?php // SALUTATION/Anrede ?>
								<div class="cell small-10 form-group">
									<?php
										$_lsalutation = mm_getXprofileFieldValues( $_ndconfig_xprofile['salutation']['id'] );
									?>
									<div class="grid-x grid-margin-x">
										<div class="cell small-3">
											<label for="salutation" class="text-left  medium-text-right middle">Anrede&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<div class="input-wrapper">
												<select name="salutation" id="salutation" required>
													<option value=""></option>
													<?php
														foreach ( $_lsalutation as $_salutation ) {
															echo ('<option value="' . $_salutation . '" ' . ( $this->UserData['salutation'] == $_salutation ? 'selected="selected"' : '' ) . '>'. $_salutation . '</option>');
														}
													?>
												</select>
											</div>
										</div>
									</div>
								</div>
								<?php // Salutation ?>

								<?php // Title  ?>
								<div class="cell small-10 form-group">
									<div class="grid-x grid-margin-x">
										<div class="cell small-3">
											<label for="title" class="text-left medium-text-right middle">Titel</label>
										</div>
										<div class="cell small-9">
											<input type="text" name="title" id="title" value="<?php echo ( $this->UserData['title'] ); ?>" />
										</div>
									</div>
								</div>
								<?php // Title ?>

								<?php // Name ?>
								<div class="cell small-10 form-group">
									<?php
										// Firstname
									?>
									<div class="grid-x grid-margin-x">
										<div class="cell small-3">
											<label for="first_name" class="text-left medium-text-right  middle">Vorname&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<input type="text" name="first_name" id="first_name" required value="<?php echo ( $this->UserData['first_name'] ); ?>" />
										</div>
									</div>
								</div>
								<div class="cell small-10 form-group">
									<?php
										// Nachname
									?>
									<div class="grid-x grid-margin-x">
										<div class="cell small-3">
											<label for="last_name" class="text-left medium-text-right middle">Nachname&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<input type="text" name="last_name" id="last_name" required value="<?php echo ( $this->UserData['last_name'] ); ?>" />
										</div>
									</div><?php // grid-x Name ?>
								</div>
								<?php // Name ?>

								<?php
									// Professional/Berufsgruppe
									$_lprofessional = mm_getXprofileFieldValues( $_ndconfig_xprofile['professional']['id'] );
								?>
								<div class="cell small-10 form-group">
									<div class="grid-x grid-margin-x">
										<div class="cell small-3">
											<label for="professional" class="text-left medium-text-right middle">Berufsgruppe&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<select name="professional" id="professional" required>
												<option value=""></option>
												<?php
													foreach ( $_lprofessional as $_professional ) {
														echo ('<option value="' . $_professional . '" ' . ( $this->UserData['professional'] == $_professional ? 'selected="selected"' : '' ) . '>'. $_professional . '</option>');
													}
												?>
											</select>
										</div>
									</div>
								</div>
								<?php // Professional/Berufsgruppe ?>

							</div>
						</div>
						<div class="cell small-12 text-center">
							<input type="button" name="next" class="next btn button btn-primary align-center" value="Weiter zu Schritt 3/3" />
						</div>
						<?php /*<input type="button" name="previous" class="previous btn button btn-primary align-center" value="Zurück/debug" /> */ ?>
					</fieldset>
					<?php
						// Step 3
					?>
					<fieldset class="step-3" style="display: none" id="mm_register_part_1">
						<div class="cell small-12">
							<div class="grid-x grid-margin-x align-center">
								<?php
									// Country
									$_lcountry = mm_getXprofileFieldValues( $_ndconfig_xprofile['country']['id'] );
									$plz = mm_getXprofileFieldValues( $_ndconfig_xprofile['plz']['id'] );
								?>
								<div class="cell small-10 form-group">
									<div class="grid-x grid-margin-x">
										<div class="cell small-3">
											<label for="country" class="text-left medium-text-right middle">Land&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<div class="input-wrapper">
												<select name="country" id="country" required>
													<option value=""></option>
													<?php
														foreach ( $_lcountry as $_country )
														{
															echo ('<option value="' . $_country . '" ' . ( $this->UserData['country'] == $_country ? 'selected="selected"' : '' ) . '>'. $_country . '</option>');
														}
													?>
												</select>
											</div>
										</div>
										<div class="cell small-3">
											<label for="plz" class="text-left medium-text-right middle">PLZ&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<div class="input-wrapper">
												<input type="text" name="plz" id="plz" required value="<?php echo ( $this->UserData['plz'] ); ?>" />
											</div>
										</div>
									</div>
								</div>
								<?php // Country ?>

								<?php // Birthday and Country
									$this->generate_BirthdayData();
								?>
								<div class="cell small-10 form-group">
									<div class="grid-x grid-margin-x">
										<div class="cell small-3">
											<label for="birthday" class="text-left medium-text-right middle" id="birthdayText">Geb. Datum </label>
										</div>
										<div class="cell small-9">
											<div class="grid-x grid-margin-x">
												<div class="cell small-4">
													<select name="birthdayday" id="birthdayday">
														<option value=""></option>
														<?php
															foreach ( $this->birthdayDay as $_bday ) {
																echo ('<option value="' . $_bday['id'] . '" ' . ( $this->UserData['birthdayday'] == $_bday['id'] ? 'selected="selected"' : '' ) . '>'. $_bday['name'] . '</option>');
															}
														?>
													</select>
												</div>
												<div class="cell small-4">
													<select name="birthdaymonth" id="birthdaymonth">
														<option value=""></option>
														<?php
															foreach ( $this->birthdayMonth as $_bmonth ) {
																echo ('<option value="' . $_bmonth['id'] . '" ' . ( $this->UserData['birthdaymonth'] == $_bmonth['id'] ? 'selected="selected"' : '' ) . '>'. $_bmonth['name'] . '</option>');
															}
														?>
													</select>
												</div>
												<div class="cell small-4">
													<select name="birthdayyear" id="birthdayyear">
														<option value=""></option>
														<?php
															foreach ( $this->birthdayYear as $_byear ) {
																echo ('<option value="' . $_byear['id'] . '" ' . ( $this->UserData['birthdayyear'] == $_byear['id'] ? 'selected="selected"' : '' ) . '>'. $_byear['name'] . '</option>');
															}
														?>
													</select>
												</div>
											</div>
										</div>
									</div>
								</div>
								<?php // Birthday ?>

								<?php
									// STEP 2 Substep 1 - only Doctors
								?>
								<div id="mm_register_step_2" class="cell small-10 form-group">
									<?php // Doctor Number ?>
									<div class="grid-x grid-margin-x" id="mm_datacompletionpopup_doctornumber">
										<div class="cell small-3">
											<label for="doctorNumber" class="text-left medium-text-right middle" id="mm_datacompletionpopup_doctorNumberLabel">Arztnummer&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<input type="text" placeholder="z.B. 12345-67" name="doctorNumber" id="doctorNumber" value="<?php echo( $this->UserData['doctorNumber']); ?>"/>
										</div>
									</div>
									<div class="grid-x grid-margin-x" id="mm_datacompletionpopup_doctornumber_hint">
										<div class="cell small-3"></div>
										<div class="cell small-9">
											<p>
												Die Registrierung auf dieser Seite ist nur mit den Daten, die Sie bei der ÖÄK hinterlegt haben, möglich.
												Sollten Sie diese nicht mehr wissen, wenden Sie sich bitte an die ÖÄK.
											</p>
										</div>
									</div>
									<?php
										// professionalCode and additionalcode
										$_lprofessionalCode = mm_getXprofileFieldValues( $_ndconfig_xprofile['professionalCode']['id'] );
										$_ladditionalcode = mm_getXprofileFieldValues( $_ndconfig_xprofile['additionalcode']['id'] );
									?>
									<div class="grid-x grid-margin-x form-group ">
										<div class="cell small-3">
											<label for="professionalCode" class="text-left medium-text-right middle">Fachgruppe(n)&nbsp;<span>*</span></label>
										</div>
										<div class="cell small-9">
											<select name="professionalCode" id="professionalCode" multiple="multiple">
												<?php
													foreach ( $_lprofessionalCode as $_professionalcode ) {
														echo ('<option value="' . $_professionalcode . '" ' . ( $this->UserData['professionalCode'] == $_professionalcode ? 'selected="selected"' : '' ) . '>'. $_professionalcode . '</option>');
													}
												?>
											</select>
										</div>
									</div>

									<div class="grid-x grid-margin-x form-group">
										<div class="cell small-3">
											<label for="additionalcode" class="text-left  medium-text-right middle">Zusatzgebiet(e)</label>
										</div>
										<div class="cell small-9">
											<select name="additionalcode" id="additionalcode" multiple="multiple">
												<?php
													foreach ( $_ladditionalcode as $_additionalcode )
													{
														echo ('<option value="' . $_additionalcode . '" ' . ( $this->UserData['professionalCode'] == $_additionalcode ? 'selected="selected"' : '' ) . '>'. $_additionalcode . '</option>');
													}
												?>
											</select>
										</div>
									</div>

									<div class="grid-x grid-margin-x">
										<div class="cell small-3"></div>
										<div class="cell small-9">
											<small>Sie können mehrere Fachgruppen bzw. Zusatzgebiete auswählen, indem Sie die STRG Taste beim Auswählen gedrückt halten.</small>
										</div>
									</div>

								</div><?php // mm_register_step_2 cell ?>

								<?php
									// AGBS
								?>
								<div class="cell small-10 form-group">
									<div class="grid-x grid-margin-x">
										<div class="cell small-offset-3 small-9">
											<input id="acceptagbs" value="acceptagbs'" type="checkbox" name="acceptagbs" required />
											<label for="acceptagbs"><a href="https://www.medmedia.at/home/datenschutz/" target="_blank">Datenschutz</a> akzeptieren <span>*</span></label>
										</div>
									</div>
								</div>
								<?php // AGBS ?>

								<?php
									// Newsletter Code for Relatus Med or Relatus Pharm
								?>
								<div class="cell small-10 form-group">
									<div class="grid-x grid-margin-x">
										<div class="cell small-offset-3 small-9">
											<input id="nlid" value="1001759" type="checkbox" name="newsletterid" />
											<label for="nlid" id="nlid-label">Ich möchte <span>RELATUS Med</span> als Newsletter abonnieren</label>
										</div>
									</div>
								</div>
								<?php
									// Nonce
									wp_nonce_field('mm_new_user_nonce', 'mm_new_user_nonce');
									// Button and Callback Container
								?>
								<div class="cell small-10 text-center">
									<input type="submit" class="btn button btn-primary" id="btn-new-user" value="Senden" />
								</div>
								<div class="cell small-10 text-center">
									<div class="indicator" style="display:none"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Bitte warten ...</div>
									<div class="alert result-message"></div>
								</div>
							</div><?php // grid-x  ?>
						</div>
						<?php /* <input type="button" name="previous" class="previous btn button btn-primary" value="Zurück zu Schritt 2" /> */ ?>
					</fieldset><?php // step-3 ?>
				</div>
			</form>
			<?php
			//
			// Part 2 - Newsletter
			//
			?>
			<div id="mm_register_part_2" class="grid-x grid-margin-x align-center" style="display: none">
			<div class="cell small-12 text-center">
				<h2>Registrierung erfolgreich</h2>
			</div>
			<div class="cell small-12 text-center">
				<h3>Bonus: Newsletterpräferenzen</h3>
			</div>
			<div class="cell small-11 ">
				<?php
					// Show All possible Newsletters and enque Script for this Step
					$_mm_eyepin = new MM_Eyepin();
					$_mm_eyepin->enque_script_for_registration();
					echo $_mm_eyepin->get_eyepin_mailinglistscode_xygrid_forregistration();
				?>
			</div>
			</div><?php // mm_register_part_2 ?>

			<?php
			// Part 3 - Finals
			?>
			<div id="mm_register_part_3" class="grid-x grid-margin-x align-center" style="display: none">
			<div class="cell small-12 text-center">
				<h2>Registrierung abgeschlossen</h2>
			</div>
			<div class="cell small-12 text-center">
				<p>Vielen Dank, Ihre Registrierung ist abgeschlossen, sie sind automatisch eingeloggt.</p>
				<div class="result-message" style="display:none"></div>
				<?php
					/*
					 * <p>Sie bekommen in den nächsten Minuten ein Email mit dem Anmelde-Link. Erst nachdem Sie den Link angeklickt haben, sind Sie für den Newsletter angemeldet.</p>
					 */
				?>
			</div>
			<div class="cell small-10 text-center">
				<input id="mm_register_finish" type="button" class="btn button btn-primary" value="Schließen" data-close />
			</div>
			</div><?php // mm_register_part_3 ?>

			</div><?php // #register_wrapper ?>
			<?php
		} // mm25_get_RegistrationForm


		/**
		 * @desc Load Popup Template and Fill it
		 * @return void
		 * @version 0.0.2
		 */
		public function mm_load_registerpopup()
		{
			echo ('<div id="mm-register-modal" class="reveal small" data-reveal data-close-on-click="false" style="display: none;">');
			echo ( '<div class="modal_closebutton"><button class="close-button" style="margin-bottom: 10px;" data-close aria-label="Close modal" type="button"><span aria-hidden="true">&times;</span></button></div>');
			//$this->mm_get_RegistrationForm();
			$this->mm25_get_RegistrationForm();
			echo ('</div>');
		}

		//
		// Echo Registration Link
		//
		public function mm_print_registerlink()
		{
			echo ( '<a class="button" data-open="mm-register-modal">Registrierung</a>');
		}

	} // MM_RegisterUser

//MM_RegisterUser::register();

	$_MM_register = new MM_RegisterUser();
	$_MM_register->register();


	/**
	 * @return void
	 * @desc Returns boolean: false if email exists, else true. Must only Return true or if email exists, a string for the error message otherwise jquery Remote Validation fails
	 *
	 */
	function mm25_email_exists_check()
	{
		// Clear buffer
		mmcsHelperClearBuffer();

		// Check nonce and email is set by ajax post.
		if ( wp_verify_nonce($_POST['check_nonce'], 'site_ajax_nonce'))
		{
			// Sanitize your input.
			$email = sanitize_text_field(wp_unslash($_POST['email']));
			// do check.
			if (email_exists($email))
			{
				$response = false;
				// $response = 'Email existiert schon';
				//$response['result'] = 'true';
			} else {
				$response = true;
				//$response['result'] = 'false';
			}
			// send json and exit.
			wp_send_json($response);
			exit;
		}
		else {
			$response = 'Ein unbekannter Fehler ist aufgetreten. Bitte laden Sie die Seite neu.';
			wp_send_json($response);
		}
	} // mm25_email_exists_check
	add_action('wp_ajax_email_exists_check', 'mm25_email_exists_check');
	add_action('wp_ajax_nopriv_email_exists_check', 'mm25_email_exists_check');
