<?php
	/**
	 * @src functions/revolution_slider.php
	 * @desc Code Snipes to change the behaviour of the Plugin: Revolution Slider
	 * @package Revolution Slider
	 * @since 2025-03-19
	 * @author fnsch Proman
	 * @changes
	 *      2025-10-28 revslider_post_based_filter_eventseries() - Add Check if post meta _EventHideFromUpcoming is not set
	 *
	 */

	define('FRONTPAGESLIDERID', '2'); // EVENTS

	// Don't load directly
	if ( ! defined( 'ABSPATH' ) ) {
		die( '-1' );
	}

	function modify_revslider_posts( $posts,  $RevSliderClas )
	{
		$slider_ids_to_affect = array( FRONTPAGESLIDERID  ); // include IDs of sliders to affect
		// if this slider is not one to affect, do no filtering
		if ( ! in_array( $RevSliderClas->get_id() , $slider_ids_to_affect ) ) {
			return $posts;
		}
		// echo('<pre>');  print_r ( $posts ); echo ('</pre>');
		// Event Series IDs
		$_event_series_ids = array();
		// Modified Posts array
		$return_posts = array();
		foreach ( $posts as $post )
		{
			// echo('<pre>');
			// print_r ( $post['ID'] );
			// echo ('</pre>');
			// Get if Event is in a Series
			$series = tec_event_series( $post['ID'] );
			if (!empty($series))
			{
				// Event is in a series already shown, skip it
				if (in_array($series->ID, $_event_series_ids)) {
					continue;
				}
				// Store shown Event Series ID
				$_event_series_ids[] = $series->ID;
				// Add the Event Series Post
				$eventseries_post = get_post($series->ID);
				if ($eventseries_post) {
					// Add the new post to the collection
					$arr_post = (method_exists($eventseries_post, 'to_array')) ? $eventseries_post->to_array() : (array)$eventseries_post;
					$return_posts[] = $arr_post;
				}
			} else
			{
				$return_posts[] = $post;
			}
		} // endforeach

		return $return_posts;
	}
	add_filter('revslider_get_posts_by_categories', 'modify_revslider_posts', 10, 2);

/**
* Limit Slider Revolution's WP_Query to have a featured image
 *
 * @link https://theeventscalendar.com/knowledgebase/featured-events/
 *
 * From https://gist.github.com/cliffordp/30ac2152a8264ef27235b46b7d16332d
 * Similar code for Essential Grid: https://gist.github.com/cliffordp/a6aad3c60f469970b1ecb209d85ec755
 * Same Slider Revolution code except without requirement for being a Featured Event (works for more than just The Events Calendar): https://gist.github.com/cliffordp/9f0d7cc5e86b2a721cd646d953bb1261
 *
 * revslider_get_posts filter is from /wp-content/plugins/revslider/includes/framework/functions-wordpress.class.php as of version 4.5.0
 *
 * Filter hook only applies to Slider Revolution > Post-Based Slider > Fetch Posts By Categories & Tags
 * or Slider Revolution > Post-Based Slider > Specific Posts > Specific Posts List (CSV of Post IDs)
 *
 * @return array
 */
function revslider_post_based_filter_eventseries( $query, $slider_id )
{
	// echo('<pre>');	echo ( $slider_id );	echo ('</pre>');
	// die();
	$slider_ids_to_affect = array( FRONTPAGESLIDERID  ); // include IDs of sliders to affect

	// if this slider is not one to affect, do no filtering
	if ( ! in_array( $slider_id, $slider_ids_to_affect ) ) {
		return $query;
	}

	// get the existing meta_query so we aren't wiping that out
    if ( ! empty( $query['meta_query'] ) )
	{
	    $meta_query = (array) $query[ 'meta_query' ];
    } else {
	    $meta_query = array();
    }
	// do the filtering...
	// has a Featured Image
	// and post meta does not exist
	$meta_query[] = array(
		'key' => '_thumbnail_id',
		'compare' => 'EXISTS',
	);
	$meta_query[] = array(
		'key' => '_EventHideFromUpcoming',
		'compare' => 'NOT EXISTS',
	);
	$query['meta_query'] = $meta_query;

	return $query;
}
add_filter( 'revslider_get_posts', 'revslider_post_based_filter_eventseries', 10, 2 );