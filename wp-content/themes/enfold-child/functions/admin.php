<?php

	// Enque Admin Style Sheets in Backend
	add_action( 'admin_enqueue_scripts', 'admin_page_scripts' );
	function admin_page_scripts()
	{
		if ( is_admin() ) {
			$check = array(
				'edit.php',
			);
			$current = basename($_SERVER['PHP_SELF']);
			if (in_array($current, $check)) {
				wp_enqueue_style('medahead-admin', get_stylesheet_directory_uri() . '/css/admin.css');
			}
		}
	} // admin_page_scripts


	/*
	add_action('wp_mail_smtp_mailcatcher_smtp_send_before', 'medahead_mail_debug');
	function medahead_mail_debug( $data )
	{
		error_log ('EMAIL: smtp_send_before '. print_r ( $data, true));
	}

	add_action('wp_mail_smtp_mailcatcher_send_failed', 'medahead_mail_debug_failed');
	function medahead_mail_debug_failed( $data )
	{
		error_log ('EMAIL: smtp_send_failed '. print_r ( $data, true));
	}
	*/

	// add_filter( 'shopmagic/core/queue/avoid_queue', 'sm_avoid_queue_for_automation', 10, 2 );
	/**
	 * Skip ShopMagic queue for specific automation
	 *
	 * @param $avoid_queue
	 * @param $automation
	 *
	 * @return bool
	 */
	function sm_avoid_queue_for_automation( $avoid_queue, $automation ) {

		$automation_id = 88961; // Replace 99 with your automation ID

		if ( $automation->get_id() === $automation_id ) {
			return true;
		}

		return $avoid_queue;
	}

