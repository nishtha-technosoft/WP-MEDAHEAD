<?php

/**
 * /enfold-child/functions/enqueues.php
 */


    add_filter('avf_output_google_webfonts_script', function() { return false; });
    
/** Test: faster preload
 *  https://www.phpied.com/faster-wordpress-rendering-with-3-lines-of-configuration/
 **/
function medahead_hints() {
    header('link: <'. get_stylesheet_directory_uri().'/css/medahead.css>; rel=preload');
}
add_action('send_headers', 'medahead_hints');

add_action( 'wp_enqueue_scripts', 'theme_enqueue_styles' );
function theme_enqueue_styles() {
	// wp_enqueue_style( 'parent-style', get_template_directory_uri() . '/style.css' );

	wp_enqueue_style( 'child-style',
		get_stylesheet_directory_uri() . '/css/medahead.css'
		// array('parent-style')
	);
}


function enqueue_custom_scripts() {
	wp_enqueue_script('custom-script', get_stylesheet_directory_uri() . '/js/custom.js', array('jquery'), '', true);
}
// add_action('wp_enqueue_scripts', 'enqueue_custom_scripts');  // This is currently empty

add_action('wp_head', 'Medahead_add_css_head');
function Medahead_add_css_head() {
	if ( is_user_logged_in() ) {
		?>
		<style>
            #main {
                padding-top: 107px;
            }
		</style>
		<?php
	}
}