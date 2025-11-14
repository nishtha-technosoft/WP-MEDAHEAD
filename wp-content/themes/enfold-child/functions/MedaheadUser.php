<?php

	/**
	 * Class MedaheadUser
	 *
	 * Stores all data for holding information about a user to be registered or stored into the EYEPIN backend
	 * Userdata can be fetched from ACF by calling LoadUserData. Further steps can be done
	 * with the Eyepin class, like reading the subscribed topicids and so on
	 */
	class MedaheadUser
	{
		public $UserId; // WordPress User ID if already registered
		public bool $IsGuestUser = false; // Is User Registered in WP
		public $EyepinId; // EyePin ID
		public $UserEmail = ''; // Email
		public $FirstName = '';
		public $LastName = '';
		public $DisplayName = ''; //
		public $user_login = '';  // Login Name, unique
		public $role = 'customer';
		public $UserPassword = '';
		public $UserPasswordCheck = '';

		public $Salutation = ''; // Anrede
		public $SalutationShort = '';   // male|female|family|divers
		public $Title = '';
		public $Birthday = '';          // attribute4
		public $Country = '';
		public $Professional = '';      // attribute1
		public $ProfessionalCode = '';  // attribute2
		public $AdditionalCode = '';    // attribute3
		public $DoctorNumber = '';      // attribute5
		public $EntryPoint = '';        // attribute6
		public $Language = '';
		public $TopicIds = [];
		public $IsInEyepin = false;
		public $MergeTopics = true;

		public $HoneyPotField = ''; // HoneyPot Field
		public $Registration_Date = '';
		public $Registration_Time = '';

		// Required Fields - fieldname : Message
		private $required_fields = array(
			'user_email' => 'E-Mail ist erforderlich',
			'account_first_name' => 'Vorname ist erforderlich',
			'account_last_name' => 'Nachname ist erforderlich',
			'user_password' => 'Ein Passwort ist erforderlich',
			'user_password_check' => 'Bitte bestätigen Sie Ihr Passwort',
		);

		/**
		 * EyepinAddress constructor.
		 *
		 * @param string $aEmailAddress
		 */
		public function __construct( $aEmailAddress = '')
		{
			if ( !empty( $aEmailAddress ) )
			{
				$this->UserEmail = sanitize_email($aEmailAddress);
			}
		}

		// Checks if all required Data is given and validated
		public function pre_register_check(): array
		{
			$registration_status = true;
			$_JsonReturn  = array(
				'status'		=> 'success',
				'message'       => array(),
				'validation'    => array(),
				'reload'		=> false
			);

			// Check Honeypot
			if ( !empty($this->HoneyPotField ))
			{
				$_JsonReturn['status'] = 'error';
				// $_JsonReturn['validation']['user_email'] = 'E-Mail ist erforderlich';
				$_JsonReturn['message'] = 'Feld darf nicht ausgefüllt werden';
				$registration_status = false;
			}
			// Check Registration Time
			if ( !empty($this->Registration_Time) && $registration_status )
			{
				$elapsed_time = time() - intval($this->Registration_Time);
				if ($elapsed_time < 3)
				{
					$_JsonReturn['status'] = 'error';
					$_JsonReturn['message'] = 'Das Formular wurde zu schnell abgeschickt';
					$registration_status = false;
				}
			}

			// Check required Data
			if ( empty($this->UserEmail) && $registration_status )
			{
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['validation']['user_email'] = 'E-Mail ist erforderlich';
				$_JsonReturn['message'] = 'E-Mail ist erforderlich';
				$registration_status = false;
			}
			if ( empty($this->FirstName)  && $registration_status )
			{
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['validation']['user_email'] = 'Vorname ist erforderlich';
				$_JsonReturn['message'] = 'Vorname ist erforderlich';
				$registration_status = false;
			}
			if ( empty($this->LastName)  && $registration_status)
			{
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['validation']['user_email'] = 'Nachname ist erforderlich';
				$_JsonReturn['message'] = 'Nachname ist erforderlich';
				$registration_status = false;
			}

			// Check if email exists in the system
			$user_email_exists = email_exists( $this->UserEmail );
			if ( $user_email_exists  && $registration_status )
			{
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['validation']['user_email'] = 'Für diese Email existiert bereits ein Konto.';
				$_JsonReturn['message'] = 'Für diese Email existiert bereits ein Konto.';
				$registration_status = false;
			}
			// Check if Passwords are correct
			if ( $this->UserPassword != $this->UserPasswordCheck  && $registration_status )
			{
				$_JsonReturn['status'] = 'error';
				$_JsonReturn['message'][] = 'Die Passwörter stimmen nicht überein.';
				$_JsonReturn['validation']['user_pass'] = 'Die Passwörter stimmen nicht überein.';
				$_JsonReturn['validation']['user_pass_2'] = '';
				$registration_status = false;
			}

			// Generate User Name
			// Generate Login Name
			//
			if ( empty( $this->user_login ) )
			{
				$this->user_login = ma_generate_Username( $this->FirstName, $this->LastName );
			}
			$this->DisplayName = sanitize_user( $this->LastName . ' ' . $this->FirstName, true );

			return $_JsonReturn;
		} // pre_register_check

		// Update all the Custom ACF Profile Fields
		public function update_user()
		{}

		// Loads User Data from various Sources
		// Old Name: LoadDataFromBuddyPress from Medmedia
		public function LoadUserData()
		{
			// Get the WP_User by its emailaddress
			$lUser = get_user_by('email', $this->UserEmail);
			if ($lUser)
			{
				// Wordpress User ID
				$this->UserId = $lUser->ID;

				// Salutation (only do the short form)
				$this->SalutationShort = 'male';
				$this->SalutationShort = 'female';
				$user_field_salutation = get_field('medahead_salutation', 'user_' . $lUser->ID) ?? ' ';

				// Title, name, ...
				//$this->Title = xprofile_get_field_data($lProfileFields['title']['id'], $lUser->ID);
				$this->Title = '';
				$this->FirstName = esc_attr( $lUser->first_name );
				$this->LastName = esc_attr( $lUser->last_name );
				// $this->Birthday = '';
				// $this->Country = '';

				// Profession, ...
				// $this->Professional = '';
				/*if (is_array(xprofile_get_field_data($lProfileFields['professional']['id'], $lUser->ID))) {
					$this->Professional = implode(',', xprofile_get_field_data($lProfileFields['professional']['id'], $lUser->ID));
				} else {
					$this->Professional = xprofile_get_field_data($lProfileFields['professional']['id'], $lUser->ID);
				}*/
				// $this->ProfessionalCode = '';
				/*if (is_array(xprofile_get_field_data($lProfileFields['professionalCode']['id'], $lUser->ID))) {
					$this->ProfessionalCode = implode(',', xprofile_get_field_data($lProfileFields['professionalCode']['id'], $lUser->ID));
				} else {
					$this->ProfessionalCode = xprofile_get_field_data($lProfileFields['professionalCode']['id'], $lUser->ID);
				}*/

				/*if (is_array(xprofile_get_field_data($lProfileFields['additionalcode']['id'], $lUser->ID))) {
					$this->AdditionalCode = implode(",", xprofile_get_field_data($lProfileFields['additionalcode']['id'], $lUser->ID));
				} else {
					$this->AdditionalCode = xprofile_get_field_data($lProfileFields['additionalcode']['id'], $lUser->ID);
				} */

				// Doctornumber
				// $this->DoctorNumber = xprofile_get_field_data($lProfileFields['doctorNumber']['id'], $lUser->ID);

				// Add source of request based on the referer
				$lReferer = $_SERVER['HTTP_REFERER'];
				if (strpos($lReferer, 'newsletter') !== false) {
					$this->EntryPoint = 'homepage-profil';
				}
				// Language
				$this->Language = 'de';
			}
		} // LoadUserData

		/**
		 * Add a new topic id to the list of topic ids if not already there
		 *
		 * @param int $aTopicId
		 */
		public function AddTopicId(int $aTopicId)
		{
			// Check if ID is not in list
			if (!in_array($aTopicId, $this->TopicIds)) {
				// Add it to the list
				$this->TopicIds[] = $aTopicId;
			}
		} // AddTopicId


		/**
		 * @param array $aSubscribedTopicIds
		 * @return void
		 */
		public function AddTopicIds(array $aSubscribedTopicIds)
		{
			// Run through all ids and check if not empty
			foreach ($aSubscribedTopicIds as $lSubscribedTopicId) {
				$lTopicId = intval($lSubscribedTopicId);
				if ($lTopicId != 0) {
					$this->AddTopicId($lTopicId);
				}
			}
		} // AddTopicIds

		public function DeleteTopicId(int $aTopicId)
		{
			// Check if ID is not in list
			if (($lKey = array_search($aTopicId, $this->TopicIds)) !== false) {
				// Remove it from the list
				unset($this->TopicIds[$lKey]);
			}
		} // DeleteTopicId

		/**
		 * Resets the list of topic ids and mark the merge mode with false
		 */
		public function ResetTopicIds()
		{
			$this->TopicIds = [];
			$this->MergeTopics = false;
		} // ResetTopicIds

		/**
		 * Return the topic ids comma separated
		 *
		 * @return string
		 */
		public function GetTopicIdsAsString()
		{
			return (implode(',', $this->TopicIds));
		} // GetTopicIdsAsString
	}// Class EyePinAddress