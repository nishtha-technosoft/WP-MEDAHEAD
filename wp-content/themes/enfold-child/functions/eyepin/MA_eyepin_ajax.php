<?php
	// namespace PublicFunctionOrg\WordPress\Newsletter;

// GET /wp-json/code-samples/v1/basic

	add_action( 'rest_api_init', function () {
		register_rest_route(
			"newsletter/v1",
			"/basic",
			[
				'methods'             => \WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => __NAMESPACE__ . '\\MA_Ajax_Newsletter_Register',
			]
		);
		register_rest_route(
			"newsletter/v1",
			"/register",
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => __NAMESPACE__ . '\\MA_Ajax_Newsletter_Register',
			]
		);
	} );

 add_action('wp_enqueue_scripts', 'MA_EyePing_enques');
function MA_EyePing_enques ()
{
	wp_enqueue_script(
		'wp_rest_js',
		get_stylesheet_directory_uri(). '/functions/eyepin/assets/js/eyepin-ajax.js',
		array('jquery'),
		'1.0.0',
		true );
	wp_localize_script(
	'wp_rest_js',
	'wpApiSettings',
	array(
		'root' => esc_url_raw( rest_url() ),
		'endpoint' => ('newsletter/v1/register'),
		'nonce' => wp_create_nonce( 'wp_rest' ) )
	);
}




// Callback Function
function MA_Ajax_Newsletter_Register( $request )
{
	$response['message'] = '';
	$response['status'] = '';
	$response['debug'] = array();
	// $response['request'] = $request;

	if ( 'POST' === $_SERVER['REQUEST_METHOD'] )
	{
		// $response['debug'][] = 'Post Check: Success';
		// Verify the nonce for security
		$nonce = isset( $_SERVER['HTTP_X_WP_NONCE'] ) ? sanitize_text_field( $_SERVER['HTTP_X_WP_NONCE'] ) : null;
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) { // Or 'my_ajax_action' if you created it differently
			wp_send_json_error( 'Nonce verification failed.', 403 );
			// $response['debug'][] = 'Nonce Check failed';
			ma_eyepin_log('ERROR: Nonce Check failed.');
			exit(); // or wp_die();
		}
		// $response['debug'][] = 'Nonce Check Passed.';

		// Restrict Access
		$is_valid_request = true;
		$valid_referrers = ['https://stage.medahead-fortbildung.ewebdev.proman.at','https://stage.medahead-fortbildungprod.ewebdev.proman.at','https://stage.medahead-fortbildung.at','https://medahead-fortbildung.at'];
		$referer = $_SERVER['HTTP_REFERER'] ?? '';
		$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
		// ma_eyepin_log('INFO: Referrer: '.$referer);
		// ma_eyepin_log('INFO: Origin: '.$origin);
		if (!in_array($referer, $valid_referrers) && !in_array($origin, $valid_referrers))
		{
			$lReturnArray = array('error' => 'Invalid request origin.');
			ma_eyepin_log('ERROR: Invalid Referrer: '.$referer);
			ma_eyepin_log('ERROR: Invalid Origin: '.$origin);
			$is_valid_request = false;
		}
		$params = $request->get_params();
		if ( !empty($params ))
		{
			ma_eyepin_log('INFO: Params: ' . print_r ($params, true));
			$lReturnArray = Ma_RegisterNewsletter($params);
			$response = $lReturnArray;
			// ma_eyepin_log('SUCCESS: ' . $response, 'INFO');
			ma_eyepin_log('SUCCESS: ', 'success');
		}

		// TODO: integrate ZeroBounce here
		// ma_eyepin_log('SUCCESS:  ', 'success');
	}

	return rest_ensure_response( $response );
} // MA_Newsletter_Register


function Ma_RegisterNewsletter($aPayload)
{
	ma_eyepin_log('INFO: RegisterNewsletter: Init');
	// Get the data for the eyepin api

	$email = $aPayload['userEmail'];
	if ( empty( $email ) )
	{
		ma_eyepin_log('ERROR: Email empty.');
		return (array('error' => 'Keine Email angegeben.'));
	}
	// User is not logged in, Check if Email exists
	if (array_key_exists( 'newuser', $aPayload) )
	{
		$email_exists = get_user_by('email', $email);
		// $email_exists = email_exists( $email );
		ma_eyepin_log('INFO: New Email: ' . $email);
		if ( $email_exists ) {
			ma_eyepin_log('ERROR: Email exists.');
			return (array('error' => 'Für diese Email existiert bereits ein Konto. Bitte loggen Sie sich ein um fortzufahren'));
		}
	}
	else {
		$lLoggedInEmailAddress = $email;
		ma_eyepin_log('INFO: Logged in Email: ' . $email);
	}
	$lCustomerId =  \EyepinTopicPool::CUSTOMER_MEDAHEAD;
	if (isset($_POST['customerId'])) {
		// $lCustomerId = $_POST['customerId'];
	}

	// Verify if there are newsletters given
	$lElementsOnCount = 0;
	$lNewsletterOnIds = $_POST['newslettersOn'] ?? null;
	$lElementsOffCount = 0;
	$lNewsletterOffIds = $_POST['newslettersOff'];
	if (is_array($lNewsletterOnIds)) {
		$lElementsOnCount = sizeof($lNewsletterOnIds);
	}
	if (is_array($lNewsletterOffIds)) {
		$lElementsOffCount = sizeof($lNewsletterOffIds);
	}
	if ($lElementsOnCount > 0 || $lElementsOffCount > 0) {
		// Is there a userID, read the current newsletters
		if ($lLoggedInEmailAddress)
		{
			// Create the EyepinAddress instance
			$lEyepinAddress = new \MedaheadUser($lLoggedInEmailAddress);
			$lEyepinAddress->LoadUserData();
		}
		else
		{
			// New user, but can already exists in EYEPIN
			$lEyepinAddress = new \MedaheadUser($_POST['emailAddress']);

			// Store additional data from the submitted form
			switch ( $_POST['salutation'] )
			{
				case 'Herr':
					$lEyepinAddress->SalutationShort = 'male';
					break;
				case 'Frau':
					$lEyepinAddress->SalutationShort = 'female';
					break;
				default:
					$lEyepinAddress->SalutationShort = '';
					break;
			}
			$lEyepinAddress->Title = $_POST['title'];
			$lEyepinAddress->FirstName = $_POST['firstName'];
			$lEyepinAddress->LastName = $_POST['lastName'];
			$lEyepinAddress->Professional = $_POST['professional'];
			$lEyepinAddress->ProfessionalCode = $_POST['professionalCode'];
			$lEyepinAddress->AdditionalCode = $_POST['additionalCode'];
			$lEyepinAddress->DoctorNumber = $_POST['doctorNumber'];
		}

		// Set the entry point
		$lEyepinAddress->EntryPoint = $_POST['entryPoint'];

		// Create the Eyepin instance for MM Digital
		$lEyepin = new \EyePin($lCustomerId);

		// Check if user exists
		$lUserExists = $lEyepin->AddressExists($lEyepinAddress);

		// Get the user data from Eyepin and add new topics
		if ($lEyepin->ReadTopicIdsForAddress($lEyepinAddress)) {
			if (is_array($lNewsletterOnIds)) {
				foreach ($lNewsletterOnIds as $lNewsletterOnId) {
					$lEyepinAddress->AddTopicId($lNewsletterOnId);
				}
			}
			if (is_array($lNewsletterOffIds)) {
				foreach ($lNewsletterOffIds as $lNewsletterOffId) {
					$lEyepinAddress->DeleteTopicId($lNewsletterOffId);
				}
			}
		} else {
			ma_eyepin_log('ERROR: ReadTopicIdsForAddress()');
			return (array('error' => 'Die Anmeldung ist leider fehlgeschlagen. Versuchen Sie es zu einem späteren Zeitpunkt nochmals.'));
		}

		// Store it back to eyepin
		if (!$lEyepin->WriteTopicIdsForAddress($lEyepinAddress))
		{
			ma_eyepin_log('ERROR: WriteTopicIdsForAddress()');
			return (array('error' => 'Die Anmeldung ist leider fehlgeschlagen! Versuchen Sie es zu einem späteren Zeitpunkt nochmals.'));
		}
	}

	if (($lElementsOnCount + $lElementsOffCount) > 0) {
		$lResultText = 'Die An/Abmeldung des von Ihnen ausgewählten Newsletter war erfolgreich.';
		if (($lElementsOnCount + $lElementsOffCount) > 1) {
			$lResultText = 'Die An/Abmeldung der von Ihnen ausgewählten Newsletter war erfolgreich.';
		}
		ma_eyepin_log('INFO: success ');

		if (!$lUserExists) {
			$lResultText .= ' Sie erhalten im Anschluss einen Link per Email, um Ihre Anmeldung zu bestätigen.';
		}
		return (array('result' => $lResultText, 'address' => $lEyepinAddress->UserEmail));
	} else {
		ma_eyepin_log('ERROR: No Newsletter selected.');
		return (array('result' => 'Sie haben keinen Newsletter ausgewählt. Um sich anzumelden, wählen Sie zuvor einen, oder wenn möglich, mehrere Newsletter aus.'));
	}
} // RegisterNewsletter