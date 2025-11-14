<?php
if( ! defined( 'ABSPATH' ) ) {  exit;  }    // Exit if accessed directly

	/**
	 *
	 * enfold-child/functions/EventSeries.php
	 *
	 * @package     Medahead - library
	 * @desc        Handles ACF Fields for additional Content in Event Series - "Ausgaben"
	 * @author      PROMAN - fnsch
	 * @version     0.0.1
	 * @since       2024-08-16
	 * @changes
	 */

	class EventSeries
	{
		public string $ID;
		public $DisplayAdditionalFields; // Boolean, Display Event Details e.g. for a Hybrid Event Series

		public $LinktoAnchor_RelatedEvents; // Boolean, Show Link to Anchor above Events in this Series
		public string $EventTitle; // Not Really used, as the CPT Title is used
		public string $EventSubtitle;
		// public string $EventDescription;

		public string $EventDateRange; // Date
		public  $EventLocation; // Event Location
		public  $EventHostPost; // Host, WP Post Object
		public  $EventRelatedCategories; // Related Categories, IDs

		public array $EventCustomDetails;
		// public array $EventsRelated;
		public array $EventDetails;

		function __construct($ID)
		{
			$this->ID = $ID;
			// Check if Valid Post
			if ( 'publish' === get_post_status( $this->ID ) )
			{
				// Check if Acfs Fields Data should be Shown on Series Overview Page
				$this->DisplayAdditionalFields = get_field('event_series_moredetails_checkbox', $this->ID);

				$this->LinktoAnchor_RelatedEvents = get_field('event_series_anchor', $this->ID);

				// This Event Series has more Details
				if (get_field('event_series_moredetails_checkbox', $this->ID) === true)
				{
					// echo ('<pre>more details: true</pre>');
					// Event Title
					$this->EventTitle = wp_kses_post(get_the_title($this->ID)); //   get_field('teaser_layout', $this->ID);

					// Get Grouped Data
					$this->EventDetails = get_field('event_series_details', $this->ID);

					// Event Sub Title
					if (array_key_exists('event_series_subtitle', $this->EventDetails)) {
						$this->EventSubtitle = wp_kses_post($this->EventDetails['event_series_subtitle']);
					}
					// Event Date Range
					if (array_key_exists('event_series_daterange', $this->EventDetails)) {
						$this->EventDateRange = wp_kses_post($this->EventDetails['event_series_daterange']);
					}
					// Location - Taxonomy
					if (array_key_exists('event_location', $this->EventDetails)) {
						$this->EventLocation = ($this->EventDetails['event_location']);
					}
					// Host - Relationship Page Link
					if (array_key_exists('event_host-post', $this->EventDetails)) {
						$this->EventHostPost = $this->EventDetails['event_host-post'];
					}
					// Related Categories
					if (array_key_exists('event_related-categories', $this->EventDetails)) {
						$this->EventRelatedCategories = ($this->EventDetails['event_related-categories']);
					}

					// Repeater
					$this->EventCustomDetails = array();
					if ( is_array( $this->EventDetails['event_series_repeater'] ) && array_key_exists('event_series_repeater', $this->EventDetails)) {
						$this->EventCustomDetails = $this->EventDetails['event_series_repeater'];
					}
				} // endif
			} // Got a valid Post
		}

		public function GetEventSeriesHtml(): string
		{
			$return = '';
			// If the EventSeries CPT has no custom Event Series Data, do nothing
			if ( $this->DisplayAdditionalFields === true )
			{
				$return = '<div class="event-series_wrapper">';
				// Featured Image from Event is replaced in enfold-child/tribe/events-pro/v2/photo.php

				// $return .= print_r ($this->LinktoAnchor_RelatedEvents, true);
				// Anchor Link
				if ( $this->LinktoAnchor_RelatedEvents === true )
				{
					// $return .= ('<div class="h4"><a href="#veranstaltungen">Zur Anmeldung</a></div>');
				}

				$return .= ('<div class="tribe-events-meta-group tribe-events-meta-group-details">');
					// Subtitle
					// $return .= ('<h2 class=""> ' . esc_html( __('Details', 'medahead' )). ' </h2>');
					if ( !empty($this->EventSubtitle))
					{
						$return .=  ('<h4 class="">'. $this->EventSubtitle .'</h4>');
					}
					// DateRange
					if ( !empty($this->EventDateRange)){
						$return .= ('<div class="event-series_container date-range">');
						$return .= ('<div class="h4 item">' . esc_html(__( 'Date:', 'medahead' )).' </div>');
						$return .= ('<div class="item">'. $this->EventDateRange .'</div>');
						$return .= ('</div>');
					}
				$return .= ('</div>'); // Daterange

				$return .= ('<div class="tribe-events-meta-group tribe-events-meta-group-moredetails">');
					// Custom Details Repeater
					if ( !empty($this->EventCustomDetails)){
						foreach ($this->EventCustomDetails as $detail)
						{
							$format_as_button_class = '';
							if ( !empty( $detail['title']))
							{
								// Format Links as Buttons
								if ( !empty( $detail['bool_isbutton']) && $detail['bool_isbutton'] === true)
								{
									$format_as_button_class = 'fullwidth';
									$detail['content'] = addClassToLinks($detail['content'], 'tribe-common-c-btn tribe-common-c-btn--small ');
								}
								$return .= ('<div class="event-series_container custom-detail ">');
								$return .= ('<div class="h4">' . $detail['title'] . ': </div>');
								$return .= ('<div class="custom-content item '. $format_as_button_class .'">' . $detail['content'] . '</div>');
								$return .= ('</div>');
							}
						}
					}
				$return .= ('</div>'); // more details

				//
				$return .= ('<div class="tribe-events-meta-group tribe-events-meta-group-organizer">');
					// Host
					if ( !empty($this->EventHostPost)){
						$return .= ('<div class="event-series_container event-location">');
						$return .= ('<div class="h4">' . esc_html(__( 'Organizer:', 'medahead' )).'</div>');
						$return .= ('<div class="item">' .$this->EventHostPost->post_title. '</div>');
						// <a href="'. get_permalink($this->EventHostPost) .'"  target="_blank" >
						$return .= ('</div>');
					}

					// Related Categories
					if ( !empty($this->EventRelatedCategories))
					{
						$events_label_singular = tribe_get_event_label_singular();
						$label = sprintf(
						/* translators: %s is the singular translation of "Event" */
							_nx( '%s Category', '%s Categories', count($this->EventRelatedCategories), 'category list label', 'the-events-calendar' ),
							$events_label_singular
						);
						$return .= ('<div class="event-series_container date-range">');
						$return .= ('<div class="h4">' . $label .'</div>'); //  esc_html(__( 'Event Categories:', 'medahead' )).'
						// $return .= ('<div>'. $label.'</div>');
						$numCategories = count($this->EventRelatedCategories);
						$i = 0;
						foreach ( $this->EventRelatedCategories as $category_id )
						{
							// Get the URL of this category
							$category_link = get_category_link( $category_id );
							$category_name = get_the_category_by_ID( $category_id);
							$return .= ('<div class="item"><a href="'.$category_link.'" target="">'.$category_name.'</a></div>');
							if(++$i !== count($this->EventRelatedCategories)) {
								$return .= (', ');
							}
						}
						$return .= ('</div>');
					}
					// Location
					if ( !empty($this->EventLocation)){
						$return .= ('<div class="event-series_container event-location">');
						$return .= ('<div class="h4">' . esc_html(__( 'Event Location:', 'medahead' )).' </div>');
						$i = 0;
						foreach ( $this->EventLocation as $obj_location )
						{
							$return .= ('<div class="item">' .$obj_location->post_title. '</div>');
							if(++$i !== count($this->EventLocation)) {
								$return .= (', ');
							}
						}
						// $return .= ('<a href="'. get_permalink($this->EventLocation) .'"  target="_blank" >' .$this->EventLocation->post_title. '</a>');
						$return .= ('</div>');
					}
				$return .= ('</div>');

				$return .= '</div>';
			}
			return $return;
		} // GetEventSeriesHtml

	} // EventSeries Class