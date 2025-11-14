<?php



// Custom logger for AEK Number Check
function aknumber_logger($log, $clear = false)
{
	file_put_contents(__DIR__.'/log_aenumber_check.log',
		(is_object($log) || is_array($log) || is_resource($log) ? json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : PHP_EOL.$log),
		(!$clear) ? FILE_APPEND : 0);
} // aknumber_logger

function ma_logger($message, array $data, $logFile = "error.log"){
 foreach ($data as $key => $val) {
	 $message = str_replace("%{$key}%", $val, $message);
 }
 $message .= PHP_EOL;
 return file_put_contents($logFile, $message, FILE_APPEND);
}
//ma_logger("%file% %level% %message%", ["level" => "warning", "message" =>"This is a message", "file" =>__FILE__]);


// Ajax Endpoints
add_action( 'wp_ajax_nopriv_medahead_check_arztnummer', 'medahead_check_arztnummer' );
add_action( 'wp_ajax_medahead_check_arztnummer', 'medahead_check_arztnummer' );

function medahead_check_arztnummer ()
{
	check_ajax_referer( 'check_aerztnummer', 'security' );
	$responseData = array();
	$responseData["status"] = 'success';
	$responseData["message"][] = 'test';

	$data = $_POST['data'];
	$responseData['data'] = $data;
	echo json_encode($responseData);
	die();
} // medahead_check_arztnummer


// $_possibleArztnummer = mm_get_arztnummer ( $this->UserData['first_name'], $this->UserData['last_name'], $this->UserData['birthday'], $lHttpCode );
/**
 * @param $aFirstname  firstname of Client
 * @param $aLastname    lastname lof client
 * @param $aBirthDate   Birthday Date in format
 * @return false|string
 */
function mm_get_arztnummer ( $aFirstname, $aLastname, $aBirthDate )
{
	aknumber_logger('mm_get_arztnummer: start');
	// Birthday from form is: 2009-02-01
	$lBirthDateFormatted = date('Y-m-d', strtotime($aBirthDate));
	// $lBirthDateFormatted = date('d.m.Y', strtotime($aBirthDate));

	aknumber_logger('Given Birthday formated is: ' . $lBirthDateFormatted );
	// Replace & with wildcard
	$aFirstname = str_replace('ß', '%', $aFirstname);
	$aLastname = str_replace('ß', '%', $aLastname);

	// Check if service is available
	$url = 'https://www.aerztekammer.at/api/aban/medicsearch';
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_HEADER, true);    // we want headers
	curl_setopt($ch, CURLOPT_NOBODY, true);    // we don't need body
	curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
	curl_setopt($ch, CURLOPT_TIMEOUT,10);
	$output = curl_exec($ch);
	$aHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	// Check for error 405 (method not allowed)
	if ($aHttpCode == 405) {
		$Url = 'https://www.aerztekammer.at/api/aban/medicsearch';
		$fields_string = '{"filter": {"firstName": "'.$aFirstname.'","lastName": "'.$aLastname.'","birthDay": "'.$lBirthDateFormatted.'"}}';

		/* STEP 1. let’s create a cookie file */
		$lTmpDir = ABSPATH . 'cache/cookies/';
		$ckfile = tempnam($lTmpDir, "CURLCOOKIE");

		/* STEP 2. post form */
		$ch = curl_init($Url);
		curl_setopt($ch, CURLOPT_COOKIEFILE, $ckfile);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			'Content-Type: application/json;charset=UTF-8',
			'Connection: Keep-Alive'
		));

		// Disabling cert tests, because of problems with the cert-path
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

		$output = curl_exec($ch);
		$aHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		error_log('output: '.$output);
		curl_close($ch);
		unlink($ckfile);

		/* STEP 4. get the data */
		preg_match('/"id"\s*\:\s*"([\d-]+)/', $output, $matched);

		if (sizeof($matched) == 2) {
			$id = $matched[1];

			return $id;

		} else {
			return false;
		}
	} else {
		// Server problems, inform user and send email to admin
		error_log('httpcode: '.$aHttpCode);
		return false;
	}

} //end get_arztnummer
// $result = mm_get_arztnummer('Hannelore', 'Nöbauer', '05.09.1964' );
//var_dump($result);

