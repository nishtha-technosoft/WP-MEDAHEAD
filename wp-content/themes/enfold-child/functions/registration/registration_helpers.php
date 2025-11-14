<?php
	/**
	 * @desc Helper Functions Concerning Login, Registration, Profile
	 * @author fnsch PROMAN
	 * @since 2025-
	 * @changes
	 *      2025-07-28 Add USer Registration Date to the Backend
	 */

	/**
	 * WooCommerce My Account Page Logout Redirect
	 */
	add_action( 'wp_logout', 'owp_redirect_after_logout' );
	function owp_redirect_after_logout() {
		wp_redirect( home_url() );
		exit();
	}

	// Adds Profile Link into the Main Menu if User is logged in
	// Adds Registration Modal lInk into the Main Menu if User is logged off
	/*
	 * 2026-06-23 Removed as it is Moved next to the Newsletter Link
	 */
	function ma_add_last_mainmenu_item($items)
	{
		if ( is_user_logged_in() )
		{
			// $items .= '<li class="menu-item menu-item-type-custom menu-item-object-custom menu-item-top-level"><a href="'. get_permalink( get_option('woocommerce_myaccount_page_id') ).'" title="'. __('Profil','medahead').'"> '. __('Profil','medahead').' </a></li>';
		}
		else {
			$MedAhead_registration = new Medahead\MedaheadRegistration();
			$items .= '<li class="menu-item menu-item-type-custom menu-item-object-custom menu-item-top-level" id="ma_registration_menu">';
			// $items .= '<a href="#login">'.__('Login','medahead') .'</a> ';
			$items .= $MedAhead_registration->GetRegistrationLink();
			$items .= '</li>';
			add_action( 'wp_footer', function () use ($MedAhead_registration) { echo ($MedAhead_registration->GetRegistrationModal() ); });
		}
		return $items;
	}
	add_filter('wp_nav_menu_items','ma_add_last_mainmenu_item');


	/**
	 * Generates Login/Registration or Profile Link
	 * @return string
	 */
	function MA_getLoginRegistrationLink()
	{
		$return = '';
		$style_icon = 'style="color:var(--ma-main-color);border-color:var(--ma-main-color);font-size:16px;line-height:16px;"';
		$return = '<div class="ma_customer_wrapper">'; // Wrapper
		if ( is_user_logged_in() )
		{
			$return .= '<div class="ma_profile"><a href="'. get_permalink( get_option('woocommerce_myaccount_page_id') ).'" title="'. __('Profil','medahead').'"> <span class="av-icon-char" aria-hidden="true" data-av_icon="" data-av_iconfont="entypo-fontello" '.$style_icon.'></span>'. __('Profil','medahead').' </a></div>';
		}
		else {
			$MedAhead_registration = new Medahead\MedaheadRegistration();
			$return .= '<div class="menu-item menu-item-type-custom menu-item-object-custom menu-item-top-level" id="ma_registration_menu">';
			$return .= '<a href="#login"><span class="av-icon-char" aria-hidden="true" data-av_icon="" data-av_iconfont="entypo-fontello" '.$style_icon.'></span>'.__('Login','medahead') .'</a> ';
			$return .= $MedAhead_registration->GetRegistrationLink();
			$return .= '</div>';
			add_action( 'wp_footer', function () use ($MedAhead_registration) { echo ($MedAhead_registration->GetRegistrationModal() ); });
		}
		$return .= '<div class="ma_newsletter"><a href="'.site_url().'/newsletter"><span class="av-icon-char" aria-hidden="true" data-av_icon="" data-av_iconfont="entypo-fontello" '.$style_icon.'></span>'.__('Newsletter','medahead').'</a></div>';
		$return .= '</div>';
		return $return;
	}

	/*
	 * <div id="custom_html-4" class="widget_text widget clearfix widget_custom_html"><div class="textwidget custom-html-widget"><a href="/newsletter"><img src="https://medahead-fortbildung.at/wp-content/uploads/newsletter.png" width="125" height="16" alt="Newsletter"></a></div></div>
	<a href="/newsletter"><img src="https://medahead-fortbildung.at/wp-content/uploads/newsletter.png" width="125" height="16" alt="Newsletter"/></a>
	*/
	// Generates a valid Username from two Strings
	// Detects Umlaute and Sonderzeichen, removes them
	// If a Valid Username cannot be generated, throws error
	function ma_generate_Username( $firstname, $surename )
	{

		$firstname = strip_tags(strtolower($firstname));
		$surename = strip_tags(strtolower($surename));

		$firstname = filter_var($firstname, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW | FILTER_FLAG_STRIP_HIGH);
		$surename = filter_var($surename, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW | FILTER_FLAG_STRIP_HIGH);

		$replacer = array(
			'ä'=>'ae',
			'à'=>'a',
			'á'=>'a',
			'â'=>'a',
			'ã'=>'a',
			'À'=>'a',
			'Á'=>'a',
			'Â'=>'a',
			'Ã'=>'a',
			'Ä'=>'a',
			'Å'=>'a',
			'å'=>'a',
			'æ'=>'ae',
			'ü'=>'ue',
			'ù'=>'u',
			'ú'=>'u',
			'û'=>'u',
			'Ù'=>'u',
			'Ú'=>'u',
			'Û'=>'u',
			'Ü'=>'u',
			'ö'=>'o',
			'ò'=>'o',
			'ó'=>'o',
			'ô'=>'o',
			'ß'=>'ss',
			'è'=>'e',
			'é'=>'e',
			'ê'=>'e',
			'ë'=>'e',
			'È'=>'e',
			'É'=>'e',
			'Ê'=>'e',
			'Ë'=>'e',
			'Ç'=>'c',
			'Ì'=>'l',
			'Í'=>'l',
			'Î'=>'l',
			'Ï'=>'l',
			'Ñ'=>'n',
			'Ò'=>'o',
			'Ó'=>'o',
			'Ô'=>'o',
			'Õ'=>'o',
			'Ø'=>'',
			'ç'=>'',
			'ì'=>'',
			'í'=>'',
			'î'=>'',
			'ï'=>'',
			'ð'=>'o',
			'ñ'=>'n',
			'õ'=>'o',
			'ø'=>'',
			'ý'=>'y',
			'ÿ'=>'y',
			'€'=>'e',
			'-'=>'',
			' ' => '',
			'_' => '',
		);
		foreach ( $replacer as $tobereplaced => $toreplace) {
			$umlaute[] = $tobereplaced;
			$alias[] = $toreplace;
		}

		$firstname = str_replace( $umlaute, $alias, $firstname );
		$firstname = preg_replace('/[^a-zA-Z0-9_ \-]/s', '', $firstname);

		$surename = str_replace( $umlaute, $alias, $surename );
		$surename = preg_replace('/[^a-zA-Z0-9_ \-]/s', '', $surename);

		$username = $firstname . '.' .$surename;
		$username_check = validate_username( $username);
		if ( $username_check) {
			return $username;
		}
		// if username exists, add random numbers
		else {
			$rand_nr = rand(0,9) . rand(0,9) . rand(0,9);
			$username = $username . $rand_nr;
			$username_check = validate_username( $username);
			if ( $username_check ) {
				return $username;
			}
			else {
				error_log('REPORT: generate_Username: ' . $username);
				return new WP_Error( 'json_username', __('Der Benutzername ist schon in Verwendung. ('.$username.')' ), array( 'status' => 403 ) );
			}
		}
	} // generate_Username

	/**
	 * Add Registration Date column to Users admin list
	 */
	function add_user_registration_date_column($columns) {
		$columns['registration_date'] = 'Registration Date';
		return $columns;
	}
	add_filter('manage_users_columns', 'add_user_registration_date_column');

	/**
	 * Display the registration date in the custom column
	 */
	function show_user_registration_date($value, $column_name, $user_id) {
		if ('registration_date' === $column_name) {
			$user = get_userdata($user_id);

			// Get the user registration time in site's timezone
			$registration_timestamp = strtotime($user->user_registered);
			$date_format = get_option('date_format');
			$time_format = get_option('time_format');

			// Format the date according to WordPress settings
			return date_i18n($date_format . ' ' . $time_format, $registration_timestamp);
		}
		return $value;
	}
	add_action('manage_users_custom_column', 'show_user_registration_date', 10, 3);

	/**
	 * Make the Registration Date column sortable
	 */
	function make_registration_date_column_sortable($columns) {
		$columns['registration_date'] = 'registered';
		return $columns;
	}
	add_filter('manage_users_sortable_columns', 'make_registration_date_column_sortable');