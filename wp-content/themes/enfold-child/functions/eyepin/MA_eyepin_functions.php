<?php

	/**
	 *  /functions/eyepin/MMA_eyepin_functions.php
	 *
	 * @package MA - EyePin Tool
	 * @author  PROMAN
	 * @version 0.0.1
	 * @since 2024-11-18
	 * @desc
	 * changes:
	 *
	 */
	// Constants Definitions
	include_once('MA_eyepin_defs.php');

	/**
	 * Logs messages to the relevant log file
	 *
	 * @param string $message The message to log.
	 */
	 function ma_eyepin_log(string $message, $type = "error"): void
    {
        $date = date('Y-m-d H:i:s');
        $formatted_message = "[$date] $message" . PHP_EOL;
        switch ($type) {
            case "success":
                error_log($formatted_message, 3, MA_EYPIN_LOG_FILE_PATH);
                break;
            default:
                error_log($formatted_message, 3, MA_EYPIN_ERRORLOG_FILE_PATH);
                break;
        }// EndSwitch
    } // ma_eyepin_error_log

	/**
	 * EYEPIN classes
	 * ==============
	 *
	 * Read and write data to EYEPIN newsletter system with a XML API
	 * The current implementation is the minimum required for handling  newsletters
	 * and can be extended by need
	 */



	/**
	 * Class EyePin
	 */
	class EyePin
	{
		// public const CustomerId_Medahead = '1008532';

		public $DefaultProfession = '';

		/**
		 * @var bool|int
		 */
		private $CustomerId = false;
		private $MediumId = '1144898'; // DEPRECATED: default merge list id

		// Eyepin connection data
		private $EyepinUser = 'medmedia';
		private $EyepinPassword = 'K+#4mnMqCC';
		private $EyepinApiUrl = 'https://letter.eyepin.com/interface3.php';

		private $BirthdayDay = array();
		private $BirthdayMonth = array(
			array(
				"name" => "Jänner",
				"id" => 1
			),
			array(
				"name" => "Februar",
				"id" => 2
			),
			array(
				"name" => "März",
				"id" => 3
			),
			array(
				"name" => "April",
				"id" => 4
			),
			array(
				"name" => "Mai",
				"id" => 5
			),
			array(
				"name" => "Juni",
				"id" => 6
			),
			array(
				"name" => "Juli",
				"id" => 7
			),
			array(
				"name" => "August",
				"id" => 8
			),
			array(
				"name" => "September",
				"id" => 9
			),
			array(
				"name" => "Oktober",
				"id" => 10
			),
			array(
				"name" => "November",
				"id" => 11
			),
			array(
				"name" => "Dezember",
				"id" => 12
			)
		);
		private $BirthdayYear = array();

		/**
		 *
		 */
		private function GenerateBirthdayData()
		{
			// Days
			for ($d = 1; $d < 32; $d++) {
				$_lNewDay = array(
					"name" => $d,
					"id" => $d
				);
				$this->BirthdayDay[] = $_lNewDay;
			};

			// Years
			$_lCurrentYear = date("Y") - 1;
			for ($y = $_lCurrentYear; $y > $_lCurrentYear - 99; $y--) {
				$_lnewyear = array(
					"name" => $y,
					"id" => $y
				);
				$this->BirthdayYear[] = $_lnewyear;
			}
		} // generate_BirthdayData

		/**
		 * EyePin constructor.
		 *
		 * @param int $aCustomerId
		 */
		public function __construct(int $aCustomerId)
		{
			$this->CustomerId = $aCustomerId;
			$this->GenerateBirthdayData();
		}

		/**
		 * Check if address already exists in EyePin Backend
		 *
		 * @param MedaheadUser $aEyepinAddress
		 */
		public function AddressExists(MedaheadUser $aEyepinAddress): bool
		{
			if ($this->CustomerId)
            {
				// Format the query XML
				$lQuery = '<?xml version="1.0"?><addressget key="email"><value>' . $aEyepinAddress->UserEmail . '</value></addressget>';
				$lResponse = $this->EyepinQuery($lQuery);

               //  echo ('<pre>'); print_r ($lResponse);echo ('</pre>');

				if ($lResponse['status'] != 'error') {
					// Record found, check mediums for customerid
					if (strpos(json_encode($lResponse['data']), '{"customerid":"' . $this->CustomerId) > 0)
						return (true); else
						return (false);
				}
			}

			// Something was wrong
			return (false);
		}

		/**
		 * Try to get the eyepin data for a specific user
		 *
		 * @param MedaheadUser $aEyepinAddress
		 * @return bool
		 */
		public function ReadTopicIdsForAddress(MedaheadUser $aEyepinAddress, $aUseEyepinId = false)
		{
			if ($this->CustomerId) {
				// Format the query XML depending on using the EYEPIN id or not
				if ($aUseEyepinId) {
					$lQuery = '<?xml version="1.0"?><addressget customerid="' . $this->CustomerId . '"><value>' . $aEyepinAddress->EyepinId . '</value></addressget>';
				} else {
					$lQuery = '<?xml version="1.0"?><addressget key="email" customerid="' . $this->CustomerId . '"><value>' . $aEyepinAddress->UserEmail . '</value></addressget>';
				}

				$lResponse = $this->EyepinQuery($lQuery);
				if ($lResponse['status'] != 'error') {
					// Address found, remember it
					$aEyepinAddress->IsInEyepin = true;

					// Get the topic IDs. If only one, it is stored directly or if more, as an array
					$lMediums = $lResponse['data']['data']['address']['medium'];
					if ( isset($lMediums['customerid']) && $lMediums['customerid'] == $this->CustomerId)
                    {
						if (is_array($lMediums['topicids']))
							$lMediums['topicids'] = implode(",", $lMediums['topicids']);
						$lSubscribedTopicIds = str_replace('"', "", $lMediums['topicids']);
						$lSubscribedTopicIds = explode(',', $lSubscribedTopicIds);

						$aEyepinAddress->AddTopicIds($lSubscribedTopicIds);
					} else {
						$lMediums = (array)$lMediums;
						foreach ($lMediums as $lMedium) {
							if (isset($lMedium['customerid']) && $lMedium['customerid'] == $this->CustomerId) {
								if (is_array($lMedium['topicids']))
									$lMedium['topicids'] = implode(",", $lMedium['topicids']);
								$lSubscribedTopicIds = str_replace('"', "", $lMedium['topicids']);
								$lSubscribedTopicIds = explode(',', $lSubscribedTopicIds);

								$aEyepinAddress->AddTopicIds($lSubscribedTopicIds);
							} else {
								continue;
							}
						}
					}

					// Everything could be read from the interface
					return (true);
				}
			}

			// Something was wrong
			return (false);
		}

		public function WriteTopicIdsForAddress(MedaheadUser $aEyepinAddress)
		{
			ma_eyepin_log( 'WriteTopicIdsForAddress()', 'error');
			if ($this->CustomerId) {
				$lQuery = '<?xml version="1.0"?>';
				$lQuery .= '<addressinsert key="Email" save-empty-fields="1" overrule-blacklist="1" customerid="' . $this->CustomerId . '">';
				$lQuery .= '<email>' . $aEyepinAddress->UserEmail . '</email>';
				$lQuery .= '<salutation>' . $aEyepinAddress->SalutationShort . '</salutation>';
				$lQuery .= '<salutationtext>' . $aEyepinAddress->Salutation . '</salutationtext>';
				$lQuery .= '<title>' . $aEyepinAddress->Title . '</title>';
				$lQuery .= '<firstname>' . $aEyepinAddress->FirstName . '</firstname>';
				$lQuery .= '<lastname>' . $aEyepinAddress->LastName . '</lastname>';
				$lQuery .= '<country>' . $aEyepinAddress->Country . '</country>';
				$lQuery .= '<attribute1>' . $aEyepinAddress->Professional . '</attribute1>';
				$lQuery .= '<attribute2>' . $aEyepinAddress->ProfessionalCode . '</attribute2>';
				$lQuery .= '<attribute3>' . $aEyepinAddress->AdditionalCode . '</attribute3>';
				if (!empty($aEyepinAddress->Birthday))
					$lQuery .= '<attribute4>' . $aEyepinAddress->Birthday . '</attribute4>';
				if (!empty($aEyepinAddress->DoctorNumber))
					$lQuery .= '<attribute5>' . $aEyepinAddress->DoctorNumber . '</attribute5>';
				if (!empty($aEyepinAddress->EntryPoint))
					$lQuery .= '<attribute6>' . $aEyepinAddress->EntryPoint . '</attribute6>';
				if (!empty($aEyepinAddress->Language))
					$lQuery .= '<language>' . $aEyepinAddress->Language . '</language>';
				$lQuery .= '<handleoptin>1</handleoptin>';
				$lQuery .= '<medium>';
				$lQuery .= '  <customerid>' . $this->CustomerId . '</customerid>';
				$lQuery .= '  <status>1</status>';
				$lQuery .= '  <topicids merge="0">' . $aEyepinAddress->GetTopicIdsAsString() . '</topicids>';
				$lQuery .= '  <lists merge="0">';
				$lQuery .= '    <list id="' . $this->MediumId . '" externalid="" />';
				$lQuery .= '  </lists>';
				$lQuery .= '</medium>';
				$lQuery .= '</addressinsert>';

				$lResponse = $this->EyepinQuery($lQuery);
				if ($lResponse['status'] != 'error') {
					// Update done remember that it is in eyepin now
					$aEyepinAddress->IsInEyepin = true;
                    // Log Successful Call
					$LogResponse['function'] = 'WriteTopicIdsForAddress()';
                    $LogResponse['response'] = $lResponse;
                    $LogResponse['query'] = $lQuery;
					ma_eyepin_log( json_encode( $LogResponse), $lResponse['status']);
					// Everything could be written to the interface
					return (true);
				}
			}
			// Something was wrong
			$LogResponse['function'] = 'WriteTopicIdsForAddress()';
			$LogResponse['response'] = $lResponse;
			$LogResponse['query'] = $lQuery;
			ma_eyepin_log( json_encode( $LogResponse), 'error');
			return (false);
		}

		/**
		 * @return array
		 */
		public function ReadAllMediaSubscribers()
		{
			die("Not working at the moment (17.09.2020)");

			// Loop through all subscribers by requesting them in pages
			$lPageNumber = 1;
			$lPageSize = 5;
			$lResultOk = true;

			$lResult = array();
			while ($lResultOk) {
				// Build the XML request
				$lQuery = '<?xml version="1.0" encoding="utf-8"?>
            <getaddresses customerid="' . $this->CustomerId . '" source="list" sourceid="">
              <page>' . $lPageNumber . '</page>
              <pagesize>' . $lPageSize . '</pagesize>
              <fields>
                <field>Email</field>
              </fields>
            </getaddresses>';

				// Send the request
				$lResponse = $this->EyepinQuery($lQuery);

				// Check response
				$lResultOk = $lResponse['status'] == 'success';
				if ($lResultOk) {
					// Check if there is any more subscribers
					if (is_array($lResponse['data']) && is_array($lResponse['data']['data'])) {
						foreach ($lResponse['data']['data']['address'] as $lAddress) {
							// Add the subscriber to the list
							$lNewSubscriber = new MedaheadUser('');
							$lNewSubscriber->EyepinId = $lAddress['@attributes']['id'];

							// Get the subscribed medias
							$this->ReadTopicIdsForAddress($lNewSubscriber, true);

							// Add it to the list of found subscribers
							$lResult[] = $lNewSubscriber;
						}

						// Do the next page number
						break; // Remove it after everything is working
						$lPageNumber++;
					} else {
						// No more data, stop the loop
						$lResultOk = false;
					}
				}
			}

			// Return the subscribers
			return ($lResult);
		}

		/**
		 * @param $aRequest
		 * @return string[]
		 */
		private function EyepinQuery($aRequest)
		{
			$lResponse = array(
				'status' => '',
				'data' => '',
				'message' => '',
				'errorcode' => ''
			);

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $this->EyepinApiUrl);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, "xmlRequest=" . $aRequest);
			curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
			curl_setopt($ch, CURLOPT_USERPWD, "$this->EyepinUser:$this->EyepinPassword");
			curl_setopt($ch, CURLOPT_POST, 1);

			$headers = array();
			$headers[] = "Content-Type: application/x-www-form-urlencoded";
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

			$result = curl_exec($ch);
			if (curl_errno($ch)) {
				$lResponse['status'] = 'curlerror';
				$lResponse['message'] = curl_error($ch);
			}
			curl_close($ch);

			// Decode Return Data
			$array_data = json_decode(json_encode(simplexml_load_string($result)), true);

			if ($array_data['code'] == '2000') {
				$lResponse['status'] = 'success';
				$lResponse['message'] = 'Anfrage erfolgreich durchgeführt';

			} else {
				$lResponse['status'] = 'error';
				$lResponse['errorcode'] = $array_data['code'];

				switch ($array_data['code']) {
					case '3006':
						$lResponse['message'] = 'Derzeit keine Authentifizierung möglich';
						break;
					case '4201':
						$lResponse['message'] = 'Kein User mit dieser Email gefunden';
						$lResponse['status'] = 'success';
						break;
				}

				// error_log('mm2_eyepin.php: errorcode: '.$array_data['code'] );
			}

			// 2000 	OK
			// 3001 	Database error
			// 3002 	Error: Access from this IP denied
			// 3004 	Error: Request-XML missing
			// 3005 	Error: Username and/or password wrong
			// 3006 	Error: Command needs authentication
			// 3007 	Error: Cannot parse XML
			// 3008 	Error: Unknown request
			// 3009 	Error: Command is not available any more
			// 3010 	Error: Command needs admin privileges
			// 3011 	Error: Parameter missing
			// 3012 	Error: Parameter invalid

			// 4101	    Error: Syncfield not given
			// 4102	    Error: Email not valid
			// 4103	    Error: Address is blacklisted
			// 4104	    Error: Address with given email-address already exists
			// 4105	    Error: Address with given mobilenumber already exists
			// 4106	    Error: Address is owned by another customer and cannot be changed
			// 4107	    Error: Invalid syncfield
			// 4108	    Error: Address was added, but no medium was set

			$lResponse['data'] = $array_data;

			// ma_eyepin_log( json_encode( $lResponse), $lResponse['status']);
			return $lResponse;
		} // EyepinQuery

		public function GetAllNewsletterTopicsForCustomer() {
			if ( $this->CustomerId ) {
				return EyepinTopicPool::TopicArray[ $this->CustomerId ];
			}
		}

		public function PrintHtmlFormWithAllTopicsForCustomer($nobenefits = false)
		{
			$this->PrintHtmlForm($this->GetAllNewsletterTopicsForCustomer(), false, '', false, false, $nobenefits);
		}

		/**
		 * @param $aTopicArrays
		 * @param bool $aRegisterAsUser
		 * @param string $aEntryPoint
		 *  @param bool $aCheckRegisterAsUser
		 * @param bool $aProfessionCodeRequired
		 * @param bool $nobenefits
		 */
		public function PrintHtmlForm($aTopicArray, $aRegisterAsUser = false, $aEntryPoint = '', $aCheckRegisterAsUser = false, $aProfessionCodeRequired = false, $nobenefits = false)
		{
			?>
			<style>
                .ma-newsletter form {
                    margin-bottom: 4rem;
                }
                .ma-newsletter input[type='checkbox'] {
                    margin-right: 1rem;
                    height: 24px;
                }
                .ma-newsletter input[type='submit'] {
                    /*display: inline-block;
                    vertical-align: middle;
                    margin: 0 0 1rem 0;
                    padding: 0.85em 1em;
                    border: 1px solid transparent;
                    border-radius: 0;
                    font-family: inherit;
                    font-size: 0.9rem;
                    -webkit-appearance: none;
                    line-height: 1;
                    text-align: center;
                    cursor: pointer; */
                    background-color: var(--tec-color-button-primary);
                    color: #fefefe;
                }
                .ma-newsletter input.newsletter_submit:disabled {
                    background-color: lightgrey;
                }
                .ma-newsletter .birthday select {
                    width: auto;
                }
                #registration-status,
                #newsletter-status,
                .ma-newsletter #newsletterA1,
                .ma-newsletter #newsletterC1,
                .ma-newsletter #newsletterC2,
                .ma-newsletter #newsletterC3,
                .ma-newsletter #newsletterP1,
                .ma-newsletter #newsletterP2 {
                    display: none;
                }
                .ma-newsletter #newsletterP3 {
                    background-color: rgba(277, 6, 19, 0.1);
                    padding: 1rem 1rem 0 1rem;
                    margin-bottom: 1rem;
                    display:none
                }
                #registration-status {
                    padding-top: 0;
                    padding-bottom: 0;
                }
                #newsletter-status {
                    padding-top: 20px;
                    padding-bottom: 0;
                }
                #registration-status p,
                #newsletter-status p {
                    font-weight: bold;
                }
                #registration-status .green,
                #newsletter-status .green {
                    color: green;
                }
                #registration-status .red,
                #newsletter-status .red {
                    color: red;
                }
			</style>
			<script>
                function EnableRegisterButton() {
                    jQuery("input.newsletter_submit").removeAttr("disabled");
                }
                function DisableRegisterButton() {
                    jQuery("input.newsletter_submit").attr("disabled", true);
                    jQuery('#registration-status').hide();
                    jQuery('#newsletter-status').hide();
                }

                function EnableRegistration() {
                    let lDoRegistration = jQuery('#RegisterAsUser').prop('checked');
                    if (lDoRegistration) {
                        jQuery('#newsletterP1').show();
                        jQuery('#newsletterP2').show();
                        jQuery('#nlPassword1').prop('required', true);
                        jQuery('#nlPassword2').prop('required', true);
                    } else {
                        jQuery('#newsletterP1').hide();
                        jQuery('#newsletterP2').hide();
                        jQuery('#nlPassword1').prop('required', false);
                        jQuery('#nlPassword2').prop('required', false);
                    }
                }

                function RegisterNewsletterToExistingUser(aEvent) {
                    RegisterNewsletter(aEvent, {});
                }

                function RegisterNewsletterToNewUser(aEvent) {
                    let lData = {};
                    lData.newuser = true;
                    lData.salutation = jQuery('#nlSalutation').val();
                    lData.title = jQuery('#nlTitle').val();
                    lData.firstName = jQuery('#nlFirstName').val();
                    lData.lastName = jQuery('#nlLastName').val();
                    lData.emailAddress = jQuery('#userEmail').val();

                    const $doctorNumberInput = jQuery('#nlDoctorNumber');
                    const myFieldNative = $doctorNumberInput.get(0); // or $myFieldInput[0]
                    lData.doctorNumber = $doctorNumberInput.val();

                    let $formisvalid = true;
                    if ( lData.doctorNumber )
                    {
                        myFieldNative.setCustomValidity('');
                        $doctorNumberInput.addClass('is-invalid');
                        if (/^\d{4}$|^\d{5}-\d{2}$/.test(lData.doctorNumber)) {
                        } else {
                            $formisvalid = false;
                            myFieldNative.setCustomValidity('<?php echo __( 'Falsches Format (z.B. 12345-67)', 'medahead' ); ?>');
                            aEvent.preventDefault();
                        }
                    }
                    if (formIsValid) {
                        RegisterNewsletter(aEvent, lData);
                    }
                   // aEvent.preventDefault();
                }

                function RegisterNewsletter(aEvent, aData)
                {
                    aEvent.preventDefault();
                    // Disable button
                    DisableRegisterButton();
                    // Get the selected newsletter(s)
                    // let lToken = jQuery('#token').val();
                    let lNewsLettersOn = [];
                    let lNewsLettersOff = [];
                    let lEntryPoint = jQuery('#entrypoint').val();
                    aData.userEmail = jQuery('#userEmail').val();
					<?php
					foreach ($aTopicArray as $lTopicId => $lTopicName) {
					?>
                    let lSubscribed<?php echo($lTopicId); ?> = jQuery('#NewsletterTopic<?php echo($lTopicId); ?>').prop('checked');
                    if (lSubscribed<?php echo($lTopicId); ?>)
                        lNewsLettersOn.push('<?php echo($lTopicId); ?>');
                    else
                        lNewsLettersOff.push('<?php echo($lTopicId); ?>');
					<?php
					}
					?>
                   //  aData.token = lToken;
                    aData.newslettersOn = lNewsLettersOn;
                    aData.newslettersOff = lNewsLettersOff;
                    aData.entryPoint = lEntryPoint;
                    aData.customerId = <?php echo($this->CustomerId); ?>;

                    // Do now the ajax call to change/add newsletter settings
                    jQuery.ajax({
                        type: 'POST',
                        url: wpApiSettings.root + wpApiSettings.endpoint,
                        dataType: "json",
                        data: aData,
                        beforeSend: function ( xhr ) {
                            xhr.setRequestHeader( 'X-WP-Nonce', wpApiSettings.nonce );
                        },
                        success: function (lData) {
                            // Show result to user
                            if (lData.result) {
                                jQuery('#newsletter-status').html('<p class="green">' + lData.result + '</p>');
                                jQuery('#newsletter-status').show();
                            } else if (lData.error) {
                                jQuery('#newsletter-status').html('<p class="red">' + lData.error + '</p>');
                                jQuery('#newsletter-status').show();
                            }
                        },
                        error: function (lData) {
                            if (lData.error) {
                                jQuery('#newsletter-status').html('<p class="red">' + lData.error + '</p>');
                                jQuery('#newsletter-status').show();
                            }
                          }
                    });
                    // });
                    //});
                }
			</script>
			<?php /* ********* Newsletterformular start */ ?>

            <style>
                .newsletter_submit
                { margin-top: 15px; }
                #top label  span {
                    color: red;
                }
                #top .tribe-common .tribe-common-form-control-checkbox__label
                {
                    font-size: var(--tec-font-size-2);
                    font-weight: var(--tec-font-weight-regular);
                    padding-left: 15px;
                }
                #top .tribe-common .tribe-common-form-control-checkbox__input
                {
                    appearance: none;
                    background-color: var(--tec-color-button-primary);
                    border: 1px solid var(--tec-color-button-primary);
                    height: 20px;
                    position: relative;
                    width: 20px;
                    border-radius:0;
                    margin: 0 var(--tec-spacer-1) 0 0;
                    box-shadow: none;
                    float: left;
                }
                #top .tribe-common .tribe-common-form-control-checkbox__input:checked::before {
                    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg width='12' height='9' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M10.6.1L3.9 6.8 1.4 4.3c-.1-.1-.3-.1-.4 0l-.8.8c-.1.1-.1.3 0 .4l3.4 3.4c.2.1.4.1.5 0l7.7-7.7c.1-.1.1-.3 0-.4L11 .1c-.1-.1-.3-.1-.4 0z' fill='%23fff'/%3E%3C/svg%3E");
                    background-repeat: no-repeat;
                    background-size: contain;
                    content: "";
                    display: block;
                    height: 9px;
                    left: 50%;
                    margin: 0;
                    position: absolute;
                    top: 50%;
                    transform: translate(-50%,-50%);
                    width: 12px;
                }
                <?php
                // Hide Woocommerce Navigation if User is not logged in
                if ( ! is_user_logged_in()) {
                    ?>
                    .woocommerce-MyAccount-navigation
                    {
                        display: none;
                    }
                    <?php
                }
                ?>
            </style>
            <?php
			// Check if user is logged or not. If yes, use its data and if not give possibility to enter all data

			if (is_user_logged_in())
            {
				$current_user = wp_get_current_user();
				// Get eyepin address if possible
				$lEypinAddress = new MedaheadUser($current_user->user_email);
				$this->ReadTopicIdsForAddress($lEypinAddress);
				// $lPayloadArray['userEmail'] = $current_user->user_email;
                // $lJwtToken = JWT::encode($lPayloadArray, JWT::$GlobalKey);
				?>
				<div class="ma-newsletter ">
					<input type="hidden" id="userEmail" name="userEmail" value="<?php echo( $current_user->user_email ); ?>"/>
					<input type="hidden" id="entrypoint" name="entrypoint" value="<?php echo($aEntryPoint); ?>"/>
					<?php
						foreach ($aTopicArray as $lTopicId => $lTopicName) {
							// Check if selected
							$lChecked = '';
							if (in_array($lTopicId, $lEypinAddress->TopicIds))
								$lChecked = 'checked ';
							?>
							<div class="flex_column tribe-common">
                                <div class="tribe-common-form-control-checkbox">
								<label class="tribe-common-form-control-checkbox__label">
                                    <input type="checkbox" class="tribe-common-form-control-checkbox__input" onchange="EnableRegisterButton()"
								       id="NewsletterTopic<?php echo($lTopicId); ?>" value="<?php echo($lTopicId); ?>"
								       <?php echo($lChecked); ?> /> <?php echo($lTopicName); ?>
                                </label>
                                </div>
							</div>
							<?php
						} // EndForEach Topics
					?>

					<div class="flex_column">
						<?php
							if (sizeof($aTopicArray) > 1) {
								?>
								Die aktuellen Newsletter An- und Abmeldungen gelten für:<br>
								<?php
							} else {
								?>
								Die aktuelle Newsletter An- und Abmeldung gilt für:<br>
								<?php
							}
						?>
						<?php echo("<b>$current_user->user_email</b>"); ?>
					</div>
					<div class="flex_column">
						<br>
						<input type="submit" class="newsletter_submit" name="SubmitOptIn" disabled value="Abschicken" onClick="RegisterNewsletterToExistingUser(event);"/>
					</div>
					<div class="flex_column" id="newsletter-status"></div>
					<div class="flex_column"><small>Anmerkung: Die Zustimmung kann jederzeit mittels Abbestell-Link sowie per E-Mail an datenschutz@futuroholding.com widerrufen werden. Durch den Widerruf der Einwilligung wird die Rechtmäßigkeit der bis zum Widerruf erfolgten Verarbeitung nicht berührt.</small>
					</div>
				</div>
				<?php
			}
            else
            {
				// $lJwtToken = JWT::encode($lPayloadArray, JWT::$GlobalKey);
				// $_ndconfigs = new MM_Configs();
				// $_ndconfig_xprofile = $_ndconfigs->get_xProfileFieldsConfig();
				?>
				<form method="post" onsubmit="RegisterNewsletterToNewUser(event)">
					<div class="ma-newsletter">
                        <div class="flex_column av_one_half first flex_column_div">
						    <?php /* <input type="hidden" id="token" name="token" value="<?php echo($lJwtToken); ?>"/> */ ?>
                            <input type="hidden" id="entrypoint" name="entrypoint" value="<?php echo($aEntryPoint); ?>" />
                           <?php
                            foreach ($aTopicArray as $lTopicId => $lTopicName)
                            {
                                // Check if selected
                                $lChecked = '';
                                ?>
                                <div class="flex_column tribe-common">
                                    <div class="tribe-common-form-control-checkbox">
                                    <label class="tribe-common-form-control-checkbox__label">
                                        <input type="checkbox" class="tribe-common-form-control-checkbox__input" onchange="EnableRegisterButton()"
                                           id="NewsletterTopic<?php echo($lTopicId); ?>" value="<?php echo($lTopicId); ?>"
                                           <?php echo($lChecked); ?> /> <?php echo($lTopicName); ?>
                                    </label>
                                    </div>
                                </div>
                                <?php
                            } // EndForEach Topics
                            ?>
                        <?php // EMAIL
	                        $required_message = __( 'Please add your Email Address.', 'medahead' ); // Bitte geben Sie Ihren Vornamen ein
                            $requirements =('oninvalid="this.setCustomValidity(\''.$required_message.'\')" oninput="this.setCustomValidity(\'\')"');
                        ?>
						<div class="flex_column">
                            <label for="userEmail"><span>*</span>&nbsp;Email</label>
							<input type="email" name="Email" value="" id="userEmail" required  <?php echo ($requirements); ?>/>
						</div>

						<div class="flex_column">
							<label for="nlSalutation"><span>*</span>&nbsp;Anrede</label>
							<select name="Anrede" size="1" id="nlSalutation" required>
								<option disabled selected value><?php echo __('Anrede wählen', 'medahaed'); ?></option>
								<option value="Herr"><?php echo __('Herr', 'medahaed'); ?></option>
								<option value="Frau"><?php echo __('Frau', 'medahaed'); ?></option>
                                <option value="Divers"><?php echo __('Divers', 'medahaed'); ?></option>
							</select>
						</div>
						<div class="flex_column">
							<label for="nlTitle">Titel</label>
							<input type="text" name="Titel" value="" id="nlTitle"/>
						</div>

						<div class="flex_column av_one_half first flex_column_div">
                            <label for="nlFirstName"><span>*</span>&nbsp;Vorname</label>
							<input type="text" name="Vorname" value="" id="nlFirstName" required/>
						</div>
						<div class="flex_column av_one_half  flex_column_div">
                            <label for="nlLastName"><span>*</span>&nbsp;Nachname</label>
							<input type="text" name="Nachname" value="" id="nlLastName" required/>
						</div>
                            <?php
                                /*

						<div class="flex_column">
                            <label for="nlProfessional"><span>*</span> Berufsgruppe</label>
							<select name="Berufsgruppe" id="nlProfessional" class="form-control"
							        onchange="RegisterNewsletterCheckProfession()" required>
								<option disabled selected value>Berufsgruppe wählen</option>
								<?php
									// $_ndconfigs = new MM_Configs();
									// $_ndconfig_roles = $_ndconfigs->get_Roles();
									$lProfessions = array(
										'Arzt',
										'Apotheker',
										'Medizinstudent',
										'Industrie',
										'Medizinische Berufe',
										'Medizinjournalist',
										'Pflegeberufe',
										'Pharmazeutisch-kaufmännische:r Assistent:in'
									);
									foreach ($lProfessions as $RoleName)
									{
										?>
										<option value="<?php echo($RoleName); ?>" <?php echo($this->DefaultProfession == $RoleName ? 'selected' : ''); ?>><?php echo($RoleName); ?></option>
										<?php
									}
								?>
							</select>
						</div>*/
                                ?>
                        <?php /*
						<div class="flex_column">
							<label for="nlCountry">Land</label>
							<select name="Land" id="nlCountry" aria-required="true">
								<option selected="selected" value="Österreich">Österreich</option>
								<option value="Deutschland">Deutschland</option>
								<option value="Schweiz">Schweiz</option>
							</select>
						</div> */ ?>
                        <?php
                            /*
                        ?>
						<div class="flex_column" id="newsletterA1">
                            <label for="birthday" id="birthdayText"><span>*</span> Geb. Datum </label>
							<select name="birthdayday" id="birthDayday">
								<option value=""></option>
								<?php
									foreach ($this->BirthdayDay as $_bday) {
										echo('<option value="' . $_bday['id'] . '">' . $_bday['name'] . '</option>');
									}
								?>
							</select>
							<select name="birthdaymonth" id="birthDaymonth">
								<option value=""></option>
								<?php
									foreach ($this->BirthdayMonth as $_bmonth) {
										echo('<option value="' . $_bmonth['id'] . '">' . $_bmonth['name'] . '</option>');
									}
								?>
							</select>
							<select name="birthdayyear" id="birthDayyear">
								<option value=""></option>
								<?php
									foreach ($this->BirthdayYear as $_byear) {
										echo('<option value="' . $_byear['id'] . '" >' . $_byear['name'] . '</option>');
									}
								?>
							</select>
						</div>
                            */

                        ?>
						<div class="flex_column" id="newsletterA2">
                            <label for="nlDoctorNumber"><?php echo __('ÖÄK-Arztnummer','medahead'); ?></label>
							<input type="text" name="Arztnummer" value="" id="nlDoctorNumber"  />
						</div>

                            <div class="flex_column"><label><span>*</span> <?php echo __('Bestätigung', 'medahead'); ?> </label></div>
                            <div class="flex_column tribe-common">
                                <div class="tribe-common-form-control-checkbox">
                                    <label class="tribe-common-form-control-checkbox__label">
                                        <input type="checkbox" id="nlMedicalConfirmation" value="confirmMedical" required class="tribe-common-form-control-checkbox__input"/>
                                        <?php echo __('Ja, ich gehöre medizinischem Fachpersonal an.', 'medahead'); ?>
                                    </label>
                                </div>
                            </div>
                            <div class="flex_column tribe-common">
                                <div class="tribe-common-form-control-checkbox">
                                    <label class="tribe-common-form-control-checkbox__label">
                                        <input type="checkbox" id="nlDataConfirmation" value="confirm" required class="tribe-common-form-control-checkbox__input"/>
				                        <?php echo __('Ich nehme die <a href="/datenschutz/" target="_blank" rel="noopener">Datenschutzerklärung</a> zur Kenntnis.', 'medahead'); ?>
                                    </label>
                                </div>
                            </div>

                        <?php
                        /*
						<div class="flex_column" id="newsletterC1">
                            <label for="nlProfessionalCode"><span>*</span> Fachrichtung</label>
							<select name="Attribute2" id="nlProfessionalCode" multiple="multiple" size="10">
								<?php
									// professionalCode and additionalcode
									// $_lprofessionalCode = mm_getXprofileFieldValues($_ndconfig_xprofile['professionalCode']['id']);
									// foreach ($_lprofessionalCode as $_professionalcode) {
									//	echo('<option value="' . $_professionalcode . '">' . $_professionalcode . '</option>');
									//}
								?>
							</select>
						</div>
						<div class="flex_column" id="newsletterC3">
							<small>Sie können mehrere Fachgruppen bzw. Zusatzgebiete auswählen, indem Sie die STRG-Taste
								beim Auswählen gedrückt halten.</small><br><br>
						</div>
                         */
                        ?>
						<?php
							if ($aRegisterAsUser) {
								$lCheckedFlag = '';
								$lEvent = 'onchange="EnableRegistration()"';
								if ($aCheckRegisterAsUser) {
									$lCheckedFlag = 'checked disabled';
									$lEvent = 'onclick="return false"';
								}
								?>
								<div class="cell small-12">
									<input type="checkbox" id="RegisterAsUser"
									       <?php echo($lEvent); ?> <?php echo($lCheckedFlag); ?>/> <b>Registration
										für alle Medmedia-Services durchführen</b><br>
									<small>Mit der Registrierung zum Newsletter wird ein Benutzerkonto für Sie angelegt.</small><br><br>
								</div>
								<div class="cell small-12 medium-6" id="newsletterP1">
									<label for="nlFirstName">*&nbsp;Passwort</label>
									<input type="password" name="password1" value="" style="width:100%;" id="nlPassword1"/>
								</div>
								<div class="cell small-12 medium-6" id="newsletterP2">
									<label for="nlLastName">*&nbsp;Passwort bestätigen</label>
									<input type="password" name="password2" value=""  id="nlPassword2"/>
								</div>
							<?php
								// Check parameter: nobenefits from shortcode, if true do not display
								if ( !$nobenefits )
								{} // endif check
							?>
								<script>
                                    jQuery('document').ready(function () {
                                        EnableRegistration();
                                    });
								</script>
								<?php
							}
						?>
						<div class="flex_column">
							<input class="newsletter_submit" type="submit" name="SubmitOptIn" disabled value="Abschicken"/>
						</div>
                            <div class="flex_column" id="newsletter-status"></div>
						<div class="flex_column">
							<small>
                                <?php
                                echo __('Anmerkung: Sie erhalten im Anschluss einen Link per Email, um Ihre Anmeldung zu bestätigen.<br>Diese Zustimmung kann jederzeit mittels Abbestell-Link sowie per E-Mail an datenschutz@futuroholding.com widerrufen werden. Durch den Widerruf der Einwilligung wird die Rechtmäßigkeit der bis zum Widerruf erfolgten Verarbeitung nicht berührt.', 'medahaed');
                                ?>
                            </small>
						</div>
					</div>
				</form>
				<?php
			}


		} // PrintHtmlForm


		/**
		 * @param $aAttributes
		 * @return false|string
		 */
		public static function ShortCodeNewsletter($aAttributes)
		{
			$lResult = '';

			// Check if user registration should be enabled from beginning
			$lRegistrationEnabled = isset($aAttributes['registerenabled']) && $aAttributes['registerenabled'] == "1";

			// Check if professioncode is required (not necessary at teh moment, always true, so commented)
			//$lProfessionCodeRequired = isset($aAttributes['professioncoderequired']) && $aAttributes['professioncoderequired'] == "1";

			// Get the topic ids
			$lTopicIds = array_map('trim', explode(',', $aAttributes['ids']));
			if (sizeof($lTopicIds) > 0) {
				// Try to find the ids in the definition list
				$lNewCustomerId = null;
				$lNewTopicArray = [];
				foreach (EyepinTopicPool::TopicArray as $lCustomerId => $lCustomerTopics)
				{
					foreach ($lCustomerTopics as $lCustomerTopicId => $lCustomerTopicName)
					{
						if (in_array($lCustomerTopicId, $lTopicIds)) {
							$lNewCustomerId = $lCustomerId;
							$lNewTopicArray[$lCustomerTopicId] = $lCustomerTopicName;
						}
					} // endforeach

					if ($lNewCustomerId != null)
					{
						break;
					}
				} // endforeach

				if (sizeof($lNewTopicArray) > 0)
				{
					// Is there a default proffession?
					ob_start();
					$lEyePin = new EyePin($lNewCustomerId);
					if (isset($aAttributes['profession'])) {
						$lEyePin->DefaultProfession = $aAttributes['profession'];
					}

					$lEntryPoint = '';
					if (isset($aAttributes['entrypoint'])) {
						$lEntryPoint = $aAttributes['entrypoint'];
					} else {
						// Try to get the entrypoint by post type
						$lPostType = get_post_type();
						if (!empty($lPostType)) {
							$lEntryPoint = 'homepage-' . $lPostType;
						}
					}

					// Check if Benefits should be displayed after the Form, if 1 do not display
					$attribute_nobenefits = isset($aAttributes['nobenefits']) && $aAttributes['nobenefits'] == "1";

					$lEyePin->PrintHtmlForm($lNewTopicArray, true, $lEntryPoint, $lRegistrationEnabled, true, $attribute_nobenefits);
					$lResult = ob_get_clean();
				}
			}
			return $lResult;
		}
	}

// Add shortcode for printing newsletter registration
	add_shortcode('mm2Newsletter', array(
		'EyePin',
		'ShortCodeNewsletter'
	));
