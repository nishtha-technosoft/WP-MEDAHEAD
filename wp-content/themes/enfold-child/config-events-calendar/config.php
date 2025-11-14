<?php

//register own default template
add_action( 'tribe_events_template', 'medahaed_events_template_paths', 11, 2 );
function medahaed_events_template_paths( $file, $template )
{

		// $redirect = array( 'default-template.php', 'single-event.php', 'pro/map.php' );
		$redirect = array( 'single-event.php' );
		$template_path = (get_stylesheet_directory() .'/config-events-calendar/' );

		if( in_array( $template, $redirect ) )
		{
			$file = $template_path.'views/' . $template;
			// echo('<pre>medahaed_events_template_paths - ');
			// print_r($file);
			// echo ('</pre>');
			/**
			* https://github.com/KriesiMedia/wp-themes/issues/1676
			*
			* with 4.2.5 we added a better support for mobile view, which broke output of this plugin. We revert to old style.
			*
			* @since 4.2.7
			*/
			if( class_exists( 'Tribe__Tickets_Plus__Main', false ) )
			{
				if( 'single-event.php' == $template )
				{
					$file = $template_path.'views/single-event-no-mobile.php';
					// $file = $template_path.'views/single-event.php';
				}
			}
	}
	return $file;
}
function avia_events_v2_template_paths( $folders )
{
	$tec_path = (get_stylesheet_directory() .'/config-events-calendar/views/v2/' );
	/*
	 * Custom loading location for overriding The Events Calendar's templates from the theme.
	 */
	$folders['av_tec_v2_templates'] = [
		'id'       => 'av_tec_v2_templates',
		'priority' => 5, // TEC is 20, ET is 17, so do something earlier, like 5
		'path'     => $tec_path,
	];

	return $folders;
}
add_filter( 'tribe_template_path_list', 'avia_events_v2_template_paths' );


//unregister the avia calendar styles
	if( ! function_exists( 'avia_events_register_assets' ) )
	{
		if( ! is_admin() )
		{
			// add_action( 'wp_enqueue_scripts', 'avia_events_register_assets', 15 );
		}
		function avia_events_register_assets( $styleUrl )
		{
			// $vn = avia_get_theme_version();
			// $min_css = avia_minify_extension( 'css' );
			//wp_enqueue_style( 'avia-events-cal', AVIA_BASE_URL . "config-events-calendar/event-mod{$min_css}.css", [], $vn );
		}
	}