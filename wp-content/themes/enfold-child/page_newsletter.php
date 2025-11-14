<?php
	/*
	Template Name: Medahead: Newsletter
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
		                $wp->query_vars['newsletter'] = true;
                        unset ( $wp->query_vars['page'] ); // Remove active State from Dashboard
                        do_action( 'woocommerce_account_navigation' );
	                ?>
                <div class="woocommerce-MyAccount-content">
					<?php
					/* Run the loop to output the posts.
					* If you want to overload this in a child theme then include a file
					* called loop-page.php and that will be used instead.
					*/
					$avia_config['size'] = avia_layout_class( 'main' , false) == 'fullsize' ? 'entry_without_sidebar' : 'entry_with_sidebar';
					get_template_part( 'includes/loop', 'page' );
				?>
				<?php
                    // Registration Test
					/* $Medahead_registration = new Medahead\MedaheadRegistration();
					echo ($Medahead_registration->GetRegistrationLink() );
					echo ($Medahead_registration->GetRegistrationModal() );
                    */
					// Newsletter
					// echo ('<pre>Template: Newsletter</pre>');
					$lEyePin = new EyePin(EyepinTopicPool::CUSTOMER_MEDAHEAD);

                    if (is_user_logged_in()) {
                        $current_user = wp_get_current_user();

                        // Get eyepin address if possible
	                    $lEypinAddress= new MedaheadUser( $current_user->user_email );

                        // $message_id
                        // $favorite_value
                        // $star_class
	                    $message_id = 'message_id'; //msgid
	                    $favorite_value = 'favorite value';
                        // echo ('<a class="favorite-icon" data-msgid="'.$message_id .'" data-state="'. $favorite_value .'" href="#">');
                        // echo ('Test');
                        // echo ('</a>');

                        echo ('<div class="status messages"></div>');
	                    // $lEyePin->PrintHtmlFormWithAllTopicsForCustomer( false );

                        // Check if address already exists in EyePin Backend
	                     $lEyePin->AddressExists( $lEypinAddress );
                    }
                    echo ('<div class="status messages"></div>');
	                $lEyePin->PrintHtmlFormWithAllTopicsForCustomer( false );

					// $lEyePin->PrintHtmlFormWithAllTopicsForCustomer(true);
				?>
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
