<?php

	/**
	 * @src functions/woocommerce.php
	 * @des
	 */

	// REmove Button: buy again
	remove_action( 'woocommerce_order_details_after_order_table', 'woocommerce_order_again_button' );

	// Enable Instant Order Confirmation
	function ex_disable_instant_order_confirmation() {
	return false;
	}
	add_filter( 'woocommerce_gzd_instant_order_confirmation', 'ex_disable_instant_order_confirmation', 10 );

	// Remove Button: Zurück zum Warenkorb + Teilnehmerinfos bearbeine @ checkout
	function remove_checkout_links() {
			// Check if the class exists
			if (class_exists('Tribe__Tickets_Plus__Commerce__WooCommerce__Main')) {
				// Get the instance using the get_instance() method
				$woo_tickets_instance = Tribe__Tickets_Plus__Commerce__WooCommerce__Main::get_instance();
			}
			// Now you can use it to remove the action
			if ($woo_tickets_instance) {
				remove_action('woocommerce_checkout_order_review', [$woo_tickets_instance, 'add_checkout_links'], 5);
			}
	}
	add_action( 'init', 'remove_checkout_links', 20 ); // Higher priority than when it was added

	// Overwrite the Parent Theme Function for the Mini-Acart Icon
	if( ! function_exists( 'avia_woocommerce_cart_dropdown' ) )
	{
		/**
		 * @since ????
		 */
		function avia_woocommerce_cart_dropdown()
		{
			if ( is_user_logged_in() )
			{
				$cart_items = WC()->cart instanceof WC_Cart ? WC()->cart->get_cart_contents_count() : 0;
				$cart_subtotal =  WC()->cart instanceof WC_Cart ? WC()->cart->get_cart_subtotal() : 0;

				//	cart->get_cart_url() deprecated
				$link = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() :  WC()->cart->get_cart_url();

				$id = '';
				$added = wc_get_notices( 'success' );
				$trigger = ! empty( $added ) ? 'av-display-cart-on-load' : '';
				$active = $cart_items > 0 ? 'av-active-counter' : '';

				if( avia_get_option( 'cart_icon' ) == 'always_display_menu' )
				{
					$id = 'id="menu-item-shop"';
				}
				$output = '';
				$output .= "<ul {$id} class = 'menu-item cart_dropdown {$trigger}' data-success='" . __( 'was added to the cart', 'avia_framework' ). "'>";
				$output .=		'<li class="cart_dropdown_first">';
				$output .=			"<a class='cart_dropdown_link' href='{$link}'>";
				$output .=				'<span ' . av_icon_string( 'cart' ) . '></span>';
				$output .=				"<span class='av-cart-counter {$active}'>{$cart_items}</span>";
				$output .=				'<span class="avia_hidden_link_text">' . __( 'Shopping Cart', 'avia_framework' ) . '</span>';
				$output .=			'</a>';
				$output .=			"<!--<span class='cart_subtotal'>{$cart_subtotal}</span>-->";
				$output .=			'<div class="dropdown_widget dropdown_widget_cart">';
				$output .=				'<div class="avia-arrow"></div>';
				$output .=				'<div class="widget_shopping_cart_content"></div>';
				$output .=			'</div>';
				$output .=		'</li>';
				$output .= '</ul>';

				echo $output;
			} else
			{
				echo ('<pre>cart</pre>');
			}
		} // avia_woocommerce_cart_dropdown
	}



		/*add_action('woocommerce_before_checkout_form', function() {
			if (current_user_can('administrator')) {
				?>
				<div style="background:#ffffcc;padding:10px;border:1px solid #ccc;margin:10px 0;">
					<strong>Debug Info (Admin Only):</strong><br>
					Terms Checkbox should now appear after customer details section.<br>
					Current checkbox IDs:
					<?php
						$manager = WC_GZD_Legal_Checkbox_Manager::instance();
						$checkboxes = $manager->get_checkboxes();
						echo implode(', ', array_keys($checkboxes));
					?>
				</div>
				<?php
			}
		}); */
	// add_filter('woocommerce_germanized_checkout_show_terms', '__return_false');
	// Terms checkbox before submit button
	/*add_action('woocommerce_gzd_before_checkout_order_submit', function()
	{


		$terms_checkbox = WC_GZD_Legal_Checkbox_Manager::instance()->get_checkbox('terms');
		if (!$terms_checkbox) {
			$terms_checkbox = WC_GZD_Legal_Checkbox_Manager::instance()->get_checkbox('terms');
		}
		if ($terms_checkbox && $terms_checkbox->is_enabled()) {
			echo '<div class="gzd-terms-checkbox-wrapper">';
			$terms_checkbox->render();
			echo '</div>';
		}
	}, 10); */
	// remove_action( 'woocommerce_checkout_order_review', 'woocommerce_order_review', 10 );

	remove_action( 'woocommerce_checkout_order_review', 'woocommerce_gzd_template_render_checkout_checkboxes', 19 );


	/**
	 * @snippet       Remove My Account Menu Links
	 * @author        Misha Rudrastyh
	 * @url           https://rudrastyh.com/woocommerce/my-account-menu.html#remove_items
	 */
	add_filter( 'woocommerce_account_menu_items', 'misha_remove_my_account_links', 10 );
	function misha_remove_my_account_links( $menu_links )
	{
		// unset( $menu_links[ 'edit-address' ] ); // Addresses
		unset( $menu_links[ 'dashboard' ] ); // Remove Dashboard
		unset( $menu_links[ 'payment-methods' ] ); // Remove Payment Methods
		// unset( $menu_links[ 'orders' ] ); // Remove Orders
		unset( $menu_links[ 'downloads' ] ); // Disable Downloads
		//unset( $menu_links[ 'edit-account' ] ); // Remove Account details tab
		//unset( $menu_links[ 'customer-logout' ] ); // Remove Logout link

		// RSVP Tickets
		$menu_links = array_slice( $menu_links, 0, 0, true )
			+ array( 'reservierungen' => 'Reservierungen' )
			+ array_slice( $menu_links, 0, NULL, true );

		// Add Newsletter Page
		$menu_links = array_slice( $menu_links, 0, 5, true )
			+ array( 'newsletter' => 'Newsletter' )
			+ array_slice( $menu_links, 5, NULL, true );

		if ( !is_user_logged_in() ) {
			unset( $menu_links);
		}

		return $menu_links;
	} // misha_remove_my_account_links

	// Remove communication-preferences, happens later with Shopmagic
	add_filter( 'woocommerce_account_menu_items', 'SM_remove_my_account_links', 12 );
	function SM_remove_my_account_links( $menu_links )
	{
		// Contains Log out too
		unset( $menu_links[ 'communication-preferences' ] ); // Communication preferences
		return $menu_links;
	}

	// Save field value
	add_action( 'woocommerce_save_account_details', 'misha_save_account_details' );
	function misha_save_account_details( $uid )
	{
		// echo ('<pre>');
		// echo ('</pre>');
		if ( isset(  $_POST[ 'acf' ] ))
		{
			$values = wc_clean($_POST[ 'acf' ]);
			//print_r ( $_POST);
			// die();
			foreach ( $values as $key => $value )
			{
				if ( $key == MH_USERCF_SALUTATIONID )
				{
					$updatestatus = update_field( MH_USERCF_SALUTATIONID, $value , 'user_'. $uid );
				}
				if ( $key == MH_USERCF_TITLEID )
				{
					$updatestatus = update_field( MH_USERCF_TITLEID, $value , 'user_'. $uid );
				}
			}
		}

		// update_user_meta( $user_id, 'phone_number', wc_clean( $_POST[ 'phone_number' ] ) );
	} // misha_save_account_details