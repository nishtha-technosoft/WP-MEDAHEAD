<?php
	/*
	Template Name: Medahead: Reservierungen
	*/

	if ( ! defined( 'ABSPATH' ) ){ die(); }

	global $avia_config, $wp_query;
	/*
	 * get_header is a basic wordpress function, used to retrieve the header.php file in your theme directory.
	 */
	get_header();
	/**
	 * @used_by				enfold\config-wpml\config.php				10
	 * @since 4.5.1
	 */
	do_action( 'ava_page_template_after_header' );
	if( get_post_meta(get_the_ID(), 'header', true) != 'no')
	{
		echo avia_title();
	}
	do_action( 'ava_after_main_title' );
?>
	<div class='container_wrap container_wrap_first main_color <?php avia_layout_class( 'main' ); ?>'>
		<div class='container'>
                <main class='template-page content  <?php avia_layout_class( 'content' ); ?> units' <?php avia_markup_helper(array('context' => 'content','post_type'=>'page'));?>>
	                <?php
                        // Set Current Navigation Highlight
		                global $wp;
		                $wp->query_vars['reservierungen'] = true;
                        unset ( $wp->query_vars['page'] ); // Remove active State from Dashboard
                        do_action( 'woocommerce_account_navigation' );
	                ?>
                    <div class="woocommerce-MyAccount-content">
                        <h2><?php _e('Your Reservations', 'medahead'); ?></h2>
                    <?php
                        $user_id = get_current_user_id();
                        // print_r ($user_id);
                        if ($user_id == '538')
                        {

	                        echo ('<pre>');
	                        _e( 'Pay for order', 'woocommerce' );
	                        _e( "With your order, you agree to have read and understood our {term_link}Terms and Conditions{/term_link} and {revocation_link}Cancellation Policy{/revocation_link}.", 'woocommerce-germanized' );

	                        echo('</pre>');

                            /*
	                        $post_orm = tribe( 'tickets.post-repository' );
	                        $order_ods = $post_orm->get_ids();
	                        foreach ( $order_ods as $event_id )
                            {
	                            $attendees = get_rsvp_attendees($event_id);
                                if ( !empty ($attendees) )
                                {
                                    echo ( get_the_title($event_id). '<br />');
	                                $start_date = tribe_get_start_date( $event_id );
                                    echo ($start_date . '<br />');
                                    echo ('<ul>');
                                    foreach ( $attendees as $attendee )
                                    {
                                        echo ('<li>');
                                        // print_r ($attendee);
	                                    $gotowebinar_link = get_post_meta( $attendee['ticket_id'], '_tribe_rsvp_gotowebinar_joinUrl',true);
	                                    echo(' ' .$attendee['name']. ' - ');
                                        echo('Order ID: ' .$attendee['ticket_id']. '<br />');
                                        echo ($gotowebinar_link);
                                        echo ('</li>');
                                    }
                                    echo ('</ul>');
                                }
                            }
	                        echo ('</pre>');
                            */
	                        // Ticket ID
	                        // $gotowebinar_link = get_post_meta( '89920', '_tribe_rsvp_gotowebinar_joinUrl',true);
	                        // echo ('<pre>');

	                        // $attendees = get_rsvp_attendees('89815');
	                        // gotowebinar_log('TEST: webinar link: ' .$gotowebinar_link);
	                        // print_r ( $attendees );
	                        // print_r ( $gotowebinar_link );
	                        //
                        }
                        /* Run the loop to output the posts.
                        * If you want to overload this in a child theme then include a file
                        * called loop-page.php and that will be used instead.
                        */
                        $avia_config['size'] = avia_layout_class( 'main' , false) == 'fullsize' ? 'entry_without_sidebar' : 'entry_with_sidebar';
                        get_template_part( 'includes/loop', 'page' );
                    ?>
                    <?php
                        echo do_shortcode( '[tribe-user-event-confirmations]' );
                    ?>
                    </div>
                </main>

			<?php
				//get the sidebar
				$avia_config['currently_viewing'] = 'page';
				get_sidebar();
			?>

		</div><!--end container-->
	</div><!-- close default .container_wrap element -->
<?php
	get_footer();
