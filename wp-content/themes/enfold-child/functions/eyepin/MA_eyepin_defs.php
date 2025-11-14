<?php

	// Define log file path
	define('MA_EYPIN_ERRORLOG_FILE_PATH', get_stylesheet_directory() . '/logs/eyepin-error.log'); // Define log file path for Errors
	define('MA_EYPIN_LOG_FILE_PATH', get_stylesheet_directory() . '/logs/eyepin.log'); // Define log file path for Normal Messages

	// Ensures that the Log Files exist
	if ( ! file_exists( MA_EYPIN_ERRORLOG_FILE_PATH ) ) {
		touch (MA_EYPIN_ERRORLOG_FILE_PATH);		// error_log('MEDAHEAD: log folder does not exist: ' . $enfold_child_log_dir);
	}
	if ( ! file_exists( MA_EYPIN_LOG_FILE_PATH ) ) {
		touch (MA_EYPIN_LOG_FILE_PATH);		// error_log('MEDAHEAD: log folder does not exist: ' . $enfold_child_log_dir);
	}

	class EyepinTopicPool {
		public const CUSTOMER_MEDAHEAD = '1008532';

		public const TopicArray = [
			// MEDAHEAD
			EyepinTopicPool::CUSTOMER_MEDAHEAD => [
				// '1001842' => 'Das Medizinprodukt',
				// b2b
				// Kundenmailing
				'1006204' => 'Quen-News',
				'1002052' => 'MEDahead-Fortbildung Newsletter'
			],
		];
	}
