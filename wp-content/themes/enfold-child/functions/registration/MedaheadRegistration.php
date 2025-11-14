<?php

	/**
	 * @desc    Custom Ajax Registration Functions
	 * @author  fnsch PROMAN
	 * @since      2025-
	 * @changes
	 *      2025-07-28  Added HoneyPot Field and Registration Timestamp
	 */
	namespace Medahead;


	// Define log file path
	use WC_Customer;

	define('MA_REGISTRATION_ERRORLOG_FILE_PATH', get_stylesheet_directory() . '/logs/registration-error.log'); // Define log file path for Errors
	define('MA_REGISTRATION_LOG_FILE_PATH', get_stylesheet_directory() . '/logs/registration.log'); // Define log file path for Normal Messages

	// Ensures that the Log Files exist
	if ( ! file_exists( MA_REGISTRATION_ERRORLOG_FILE_PATH ) ) {
		touch (MA_REGISTRATION_ERRORLOG_FILE_PATH);
	}
	if ( ! file_exists( MA_REGISTRATION_LOG_FILE_PATH ) ) {
		touch (MA_REGISTRATION_LOG_FILE_PATH);
	}

	class MedaheadRegistration
	{
		const ACTION = 'ma_ajax_register';
		const NONCE = 'ma-register-ajax';
		const NONCE_NEWSLETTER = 'mm-ajax-newsletter';

		private $CurrentToken = '';

		// Modal ID
		private $ModalId = '';

	// wp_nonce_field( 'name_of_my_action', 'site_ajax_nonce' );
	// if ( wp_verify_nonce($_POST['name_of_my_action'], 'site_ajax_nonce'))

		// public function __construct() {
			// self::register();
		//}
		/**
		 * Logs messages to the relevant log file
		 *
		 * @param string $message The message to log.
		 * @param string $type
		 */
		public static function logger(string $message, $type = "error"): void
		{
			$date = date('Y-m-d H:i:s');
			$formatted_message = "[$date] $message" . PHP_EOL;
			switch ($type) {
				case "success":
					error_log($formatted_message, 3, MA_REGISTRATION_LOG_FILE_PATH);
					break;
				default:
					error_log($formatted_message, 3, MA_REGISTRATION_ERRORLOG_FILE_PATH);
					break;
			}// EndSwitch
		} // logger

		/**
		 * Get the AJAX data that WordPress needs to output.
		 *
		 * @return array
		 */
		private function get_localization()
		{
			return array(
				'ajaxurl' 	=> admin_url( 'admin-ajax.php' ),
				'action' 	=> self::ACTION,
				'nonce' 	=> wp_create_nonce( MedaheadRegistration::NONCE ),
			);
		} // get_localization

		/**
		 * Register the AJAX handler class with all the appropriate WordPress hooks.
		 * https://carlalexander.ca/designing-class-wordpress-ajax-handler/
		 */
		public static function register(): void
		{
			$handler = new self();
			if ( !is_user_logged_in() )
			{
				// self::logger(' Enqueue Files and register ajax handler');
				// add_action('wp_ajax_' . self::ACTION, array($handler, 'handle_ajax_request'));
				// Register Ajax for Not Logged in Users
				add_action('wp_ajax_nopriv_' . self::ACTION, array($handler, 'handle_ajax_request'));
				// Enqueue relevant Files
				add_action('wp_loaded', array($handler, 'register_script'));
			} else
			{
				// self::logger(' User is logged in');
			}
		}

		// Callback Function, Handles the Ajax Request
		public function handle_ajax_request()
		{
			self::logger('handle_ajax_request : start ');
			// Make sure we are getting a valid AJAX request
			// If not, Call dies
			check_ajax_referer(self::NONCE );
			self::logger('handle_ajax_request : checkednonce ');
			$_JsonReturn = array(
				'status' => 'error',
				'message' => array(),
				'validation' => array(),
				'reload' => false
			);

			// Get and Sanitize and Set User Data
			$user = self::get_PostData();

			// Validate Data
			$valid_user = $user->pre_register_check();
			// self::logger('handle_ajax_request : pre_register_check: ' .print_r ($valid_user, true));
			if ( $valid_user['status'] == 'error')
			{
				self::logger('handle_ajax_request : pre_register_check error: ' .$valid_user['message']);
				wp_send_json_error( $valid_user );
				die();
			}
			self::logger('handle_ajax_request : pre_register_check success: ' . $user->UserEmail );
			self::logger('handle_ajax_request : Suggested Login Name: ' . $user->user_login );

			// MAGIC
			$user_status = $this->insert_user( $user);
			//wp_send_json_error
			$_JsonReturn = $user_status;
			// $_JsonReturn['status'] = 'success';
			// $_JsonReturn['message'] = 'Valid';
			// self::logger('handle_ajax_request : after insert user: '.print_r ( $_JsonReturn, true ) );

			wp_send_json( $_JsonReturn );
			die();
		} // handle_ajax_request


		private function get_PostData()
		{
			// self::logger('get_PostData : start ');
			// $formdata = maybe_unserialize( ($_POST['formData']) );
			// self::logger('get_PostData: maybe_unserialize: ' . print_r( maybe_unserialize ( $formdata), true));
			$postData =  $_POST['formData'];
			// self::logger('get_PostData: maybe_unserialize 2: ' . print_r( $postData, true));
			$user_array = array();
			foreach ( $postData as $object ){
				$user_array[$object['name']] = $object['value'];
			}
			$user = new \MedaheadUser();
			$user->UserEmail = !empty( $user_array['user_email'] ) ? sanitize_text_field( $user_array['user_email'] ) : null;
			$user->FirstName = !empty( $user_array['account_first_name'] ) ? sanitize_text_field( $user_array['account_first_name'] ) : null;
			$user->LastName = !empty( $user_array['account_last_name'] ) ? sanitize_text_field( $user_array['account_last_name'] ) : null;
			$user->UserPassword = !empty( $user_array['user_password'] ) ? sanitize_text_field( $user_array['user_password'] ) : null;
			$user->UserPasswordCheck = !empty( $user_array['user_password_check'] ) ? sanitize_text_field( $user_array['user_password_check'] ) : null;

			// HoneyPot
			$user->HoneyPotField = !empty( $user_array['honeypot_field'] ) ? sanitize_text_field( $user_array['honeypot_field'] ) : null;
			// Timestamp
			$user->Registration_Time = !empty( $user_array['registration_time'] ) ? sanitize_text_field( $user_array['registration_time'] ) : null;

			// self::logger('get_PostData : end ');
			return $user;
		} // get_Data

		/**
		 * Register  Enques and AJAX JavaScript.
		 */
		public function register_script()
		{
			wp_register_script(
				'register-login-script',
				get_stylesheet_directory_uri() . '/assets/js/ajax-register-script.js',
				array('jquery')
			);
			wp_localize_script(
				'register-login-script',
				'ajax_register_object',
				$this->get_localization()
			);
			wp_enqueue_script('register-login-script');
		}

		public function GetRegistrationModal(): string
		{
			$return = '';
			if ( is_user_logged_in() ) {
				return $return;
			}
			// $return .= ('<button class="testbutton">Testbutton</button>');
			$return .= ('<div id="'.$this->ModalId.'" class="white-popup mfp-hide tribe-common registration__wrapper">');
			$return .= $this->GetRegistrationForm();
			//$return .= ('<div class="registration__wrapper-close"><a class="modal-close-registration button button-center" href="#">'.__('Schließen','medahead').'</a></div>');
			$return .= ('</div>');

			return $return;
		} // GetRegistrationModal

		public function GetRegistrationLink(): string
		{
			$return = '';
			if ( is_user_logged_in() ) {
				return $return;
			}
			$this->ModalId = 'registrierung';
			$style_icon = 'style="color:var(--ma-main-color);border-color:var(--ma-main-color);font-size:16px;line-height:16px;"';
			$return .= ('<a href="" class="modal-open-registration" data-mfp-src="#'.$this->ModalId.'" ><span class="av-icon-char" aria-hidden="true" data-av_icon="" data-av_iconfont="entypo-fontello" '.$style_icon.'></span> '.__('Registration','medahead').'</a>');

			return $return;
		} // GetRegistrationLink

		public  function GetRegistrationForm()
		{
			$return = '';
			$return .= '<div class="header"> <h2>'. __( 'Registrierung', 'medahead' ) .'</h2></div>';
			$return .= ('<form id="ma_registration" class="woocommerce-form woocommerce-form-register register" method="post" >');

			$return .= ('<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">');
			$return .= ('<label for="account_first_name">'. __( 'First name', 'medahead' ) . '&nbsp;<span class="required">*</span></label>');
			$return .= ('<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="" required="required" />');
			$return .= ('</p>');

			$return .= ('<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">');
			$return .= ('<label for="account_last_name">'. __( 'Last name', 'medahead' ).'&nbsp;<span class="required">*</span></label>');
			$return .= ('<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="" required="required" />');
			$return .= ('</p>');
			$return .= ('<div class="clear"></div>');

			$return .= ('<p>');
			$return .= ('<label for="user_email">'.__('E-Mail') .'&nbsp;<span class="required">*</span></label>');
			$return .= ('<input type="email" name="user_email" id="user_email" class="input" value="" size="25" autocomplete="email" required="required">');
			$return .= ('</p>');
			$return .= ('<p>');
			$return .= ('<label for="user_password">'.__('Password', 'medahead') .'&nbsp;<span class="required">*</span></label>');
			$return .= ('<input type="password" name="user_password" id="user_password" class="input" value="" size="25" autocomplete="email" required="required">');
			$return .= ('</p>');
			$return .= ('<p>');
			$return .= ('<label for="user_password_check">'.__('Bitte bestätigen Sie Ihr Passwort', 'medahead') .'&nbsp;<span class="required">*</span></label>');
			$return .= ('<input type="password" name="user_password_check" id="user_password_check" class="input" value="" size="25" autocomplete="email" required="required">');
			$return .= ('</p>');

			// Honeypot Field
			$return .= ('<p class="honeypot-field" style="display:none !important;">');
			$return .= ('<label for="honeypot_field">'. _e('Leave this field empty', 'medhaed') .'</label>');
			$return .= ('<input
					type="text"
					name="honeypot_field"
					id="honeypot_field"
					class="input" value=""
					autocomplete="off"
					tabindex="-1" 
       				aria-hidden="true"
       				role="presentation" />');
			$return .= ('</p>');

			// Timestamp Field
			$timestamp = time();
			$return .= ('<input type="hidden" name="registration_time" value="'. $timestamp .'" />');

			$return .= ('<p class="woocommerce-form-row form-row">');
			$return .= wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' );
			$return .= ('<button type="submit" class="button form-register__submit" name="register" value="'.esc_attr( 'Register', 'medahead' ).'">'.__( 'Register', 'medahead' ).'</button>');

			$return .= ('<div class="cell small-6 text-small">Ich habe mein <a class="lost" href="' . wp_lostpassword_url() . '">Passwort vergessen</a></div>');

			$return .= ('</p>');
			$return .= ('<div class="indicator" style="display:none">'.__('Please wait ...', 'medahead').'</div>');
			$return .= ('<div class="alert result-message"></div>');
			$return .= ('</form>');

			$return .= ('<div class="registration__step2">');
			$return .= (__('Vielen Dank für Ihre Anmeldung zum MEDahead-Fortbildungs-Portal! Ihre Daten werden von uns bearbeitet und Sie erhalten in Kürze ein Mail mit weiteren Informationen zugesendet.', 'medahead'));
			$return .= ('</div>');

			return $return;
		} // GetRegistrationForm


		protected function insert_user( \MedaheadUser $user )
		{
			global $wpdb;

			$_JsonReturn  = array(
				'status'		=> 'success',
				'message'       => '',
				'reload'		=> false,
				'id'			=> '',
			);
			self::logger('insert_user : ' . $user->UserEmail );

			/* $customer = new WC_Customer();
				$customer->set_username(  $user->user_login );
				$customer->set_email( $user->UserEmail );
				$customer->set_password( $user->UserPassword );
				$customer->set_first_name( $user->FirstName );
				$customer->set_last_name( $user->LastName );
				$customer->set_display_name( $user->DisplayName );
			*/
			// $user_id  = $customer->save();

			// Use WooCommerce function to create a customer
			$user_id = wc_create_new_customer(
				$user->UserEmail,
				$user->DisplayName,
				$user->UserPassword,
				array(
					'first_name' => $user->FirstName,
					'last_name'  => $user->LastName,
				)
			);

			// Check the result
			if ( is_wp_error( $user_id ) )
			{
				// If wc_create_new_customer failed, use its error object
				$registration_error = $user_id;
				self::logger('insert_user : Error ' . $user->UserEmail. ' - :'. print_r ($registration_error, true), 'error');

				// $_JsonReturn['id'] = $user_id;
				$_JsonReturn['message'] = 'error';
				$_JsonReturn['reload'] = false;
			} else {
				// Success!
				$registration_success = true;
				self::logger('insert_user : Success ' . $user->UserEmail. ' - UserID:'. print_r ($user_id, true), 'success');
				// Optional: Log the user in immediately
				$user_wp = get_user_by( 'id', $user_id );
				wp_set_current_user( $user_id, $user->user_login );
				wp_set_auth_cookie( $user_id );
				do_action('wp_login', $user->user_login, $user_wp);
				clean_user_cache( $user_id );
				// Optional: Redirect to account page or elsewhere
				// wp_redirect( wc_get_page_permalink('myaccount') );
				// exit;

				//Try to get a new nonce for newsletter request
				// This needs to be done that way, as the login is after the newsletter popup, and the function would not get the user id
				global $current_user;
				$current_user = $user;
				$_JsonReturn['nonce'] = $this->createNewsletterNonce( MedaheadRegistration::NONCE_NEWSLETTER );

				$_JsonReturn['id'] = $user_id;
				$_JsonReturn['message'] = 'Success!';
				$_JsonReturn['reload'] = true;
			}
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

	} // Class MedaheadRegistration

	MedaheadRegistration::register();
