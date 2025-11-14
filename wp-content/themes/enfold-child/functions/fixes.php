<?php
	/**
	 * @desc Adds Little Helper Functions
	 * @src functions/fixes.php
	 * @author fnsch, Proman
	 * @since
	 * @changes
	 *      2025-09-10 Added wp_ob_end_flush_all action
	 *      2025-05-14 Added Locale Switcher Function
	 *      2025-03-04 Added function addClassToLinks()
	 */


	/**
	 * Proper ob_end_flush() for all levels
	 *
	 * This replaces the WordPress `wp_ob_end_flush_all()` function
	 * with a replacement that doesn't cause PHP notices.
	 */
	remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );
	add_action( 'shutdown', function() {
		while ( @ob_end_flush() );
	} );


	/**
	 * Does not work, because the_content is not used here: avia content :(
	 * https://wordpress.org/support/topic/vimeo-full-screen-option-disabled-when-smush-plugin-active/

	add_filter('the_content', function( $content )
	{
	$content = str_replace( '<iframe ', '<iframe data-load-mode="1" ', $content );
	return $content;
	});
	 */
	define('MA_ERRORLOG_FILE_PATH', get_stylesheet_directory() . '/logs/wp-error.log'); // Define log file path for Errors

	/**
	 * @param       $file
	 * @param        $message
	 * @param        $clear
	 * @return void
	 */
	function MA_general_logger( $file, $message, $clear = false): void
	{
		if ( ! file_exists( $file ) ) {
			touch ($file);
		}
		$date = date('Y-m-d H:i:s');
		$log = $date . '- ' . $message;
		file_put_contents($file,
			(is_object($message) || is_array($message) || is_resource($message) ? json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : PHP_EOL.$message),
			(!$clear) ? FILE_APPEND : 0);
	} // MA_logger

	// Language Switcher
	add_filter( 'locale', 'MA_set_my_locale' );
	/**
	 * @desc Locale Switcher, either via GET Variable, or ACF
	 * @param $lang
	 * @return mixed|string
	 */
	function MA_set_my_locale( $lang )
	{
		if ( is_admin())
		{
			return $lang;
		}
		// MA_general_logger(MA_ERRORLOG_FILE_PATH,'MA_set_my_locale');

		if ( isset( $_GET['language']) && 'en' == $_GET['language'] )
		{
			// MA_general_logger(MA_ERRORLOG_FILE_PATH,'MA_set_my_locale: set to en via GET');
			// set to Englisch
			return 'en';
		}

		// get Event ID
		global $post;
		$event = $post;
		if ( $event ){
			// Get ACF field
			$switchtoenglish_checkbox = get_field('medahead_switchtoenglish', $event->ID);
			if ( true === $switchtoenglish_checkbox )
			{
				return 'en';
			}
		}
		// Default
		return $lang;
	} // MA_set_my_locale

	function my_switch_locale_by_custom_field_template_redirect()
	{
		// MA_general_logger(MA_ERRORLOG_FILE_PATH,'my_switch_locale_by_custom_field_template_redirect()');
		// Only proceed for the main query on singular posts/pages
		if ( ! is_main_query() || ! is_singular() ) {
			return;
		}
		$post_id = get_the_ID(); // Get the ID of the current post in the loop
		// $queried_object = get_queried_object(); // Get the post object for the main query
		if ( ! $post_id )  {
			return;
		}
		// MA_general_logger(MA_ERRORLOG_FILE_PATH,'my_switch_locale_by_custom_field_template_redirect: Event ID: ' . $post_id);
		// Get the custom field value
		$switchtoenglish_checkbox = get_post_meta( $post_id, 'medahead_switchtoenglish', true );
		$original_locale = get_locale();

		// MA_general_logger(MA_ERRORLOG_FILE_PATH,'my_switch_locale_by_custom_field_template_redirect: ACF: ' . $switchtoenglish_checkbox . ' Original Locale: ' . $original_locale);
		// Validate the locale
		if ( '1' === $switchtoenglish_checkbox  && $original_locale != 'en_US')
		{
			//MA_general_logger(MA_ERRORLOG_FILE_PATH,'MA_set_my_locale: switch true');
			switch_to_locale( 'en_US' );
			// $current_locale = get_locale();
			// MA_general_logger(MA_ERRORLOG_FILE_PATH,'MA_set_my_locale: current locale: ' . $current_locale);
		}
	}
	add_action( 'loop_start', 'my_switch_locale_by_custom_field_template_redirect' );

	function my_restore_locale_wp_footer() {
		// Only restore if we potentially switched on the main query/singular
		if ( ! is_main_query() || ! is_singular() ) {
			return;
		}
		restore_current_locale();
		// MA_general_logger(MA_ERRORLOG_FILE_PATH,'my_restore_locale_wp_footer()');
	}
	add_action( 'loop_end', 'my_restore_locale_wp_footer', 100 ); // High priority to run late

	/*
	 * Register theme text domain
	 */
	add_action('after_setup_theme', 'medahead_lang_setup');
	function medahead_lang_setup()
	{
		$language_path =  ( get_stylesheet_directory()  . '/lang');
		$local = apply_filters( 'theme_locale', determine_locale(), 'avia_framework' );
		// echo ($local);
		// echo ( trailingslashit($language_path ) . $local . '.mo' );
		if( ! is_readable( trailingslashit( $language_path ) . $local . '.mo' ) )
		{
			// die();
			// return;
		}
		$_loaded_textdomain = load_theme_textdomain('medahead', $language_path);
		// print_R ( $_loaded_textdomain );
		// die();
		// load_textdomain ( 'medahead', trailingslashit( $language_path ) . $local . '.mo' );
		// die();
	}
	medahead_lang_setup();


	/**
	 * @desc Parses Html and adds a custom clas if it finds any links
	 * @param $html
	 * @param $customClass
	 * @return false|string
	 */
	function addClassToLinks($html, $customClass) {
		// Create a new DOMDocument instance
		$dom = new DOMDocument();

		// Suppress warnings due to malformed HTML
		libxml_use_internal_errors(true);

		// Load the HTML (UTF-8 encoding is important for special characters)
		$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));

		// Restore error handling
		libxml_clear_errors();

		// Get all <a> tags
		$links = $dom->getElementsByTagName('a');

		// Loop through each <a> tag
		foreach ($links as $link) {
			$existingClass = $link->getAttribute('class');
			$newClass = trim($existingClass . ' ' . $customClass); // Append new class

			// Set the modified class
			$link->setAttribute('class', $newClass);
		}

		// Save and return the modified HTML
		return $dom->saveHTML();
	} // addClassToLinks