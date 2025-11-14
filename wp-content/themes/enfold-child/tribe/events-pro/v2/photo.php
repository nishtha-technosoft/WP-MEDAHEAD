<?php
   /**
     * View: Photo View
     *  tribe/events-pro/v2/photo.php
     *
     * @link https://evnt.is/1aiy
     *
     * @version 6.2.0
     * @since   6.1.2 Changing our nonce verification structures.
     * @since 6.2.0 Defer header rendering to the components/header template.
     *
     * @var string   $rest_url             The REST URL.
     * @var string   $rest_method          The HTTP method, either `POST` or `GET`, the View will use to make requests.
     * @var int      $should_manage_url    int containing if it should manage the URL.
     * @var string   $placeholder_url      The url for the placeholder image if a featured image does not exist.
     * @var array    $events               The array containing the events.
     * @var string   $today_url            URL pointing to the today link for this view.
     * @var string   $prev_url             URL pointing to the prev page link for this view.
     * @var string   $next_url             URL pointing to the next page link for this view.
     * @var bool     $disable_event_search Boolean on whether to disable the event search.
     * @var string[] $container_classes    Classes used for the container of the view.
     * @var array    $container_data       An additional set of container `data` attributes.
     * @var string   $breakpoint_pointer   String we use as pointer to the current view we are setting up with breakpoints.
     */

    $header_classes = [ 'tribe-events-header' ];

    use TEC\Events\Custom_Tables\V1\Models\Occurrence;
    use TEC\Events_Pro\Custom_Tables\V1\Repository\Series_Repository;
    use Tribe\Utils\Post_Thumbnail;

   if ( empty( $disable_event_search ) ) {
       $header_classes[] = 'tribe-events-header--has-event-search';
   }
    // Check if Current Page is of CPT:
    $current_id = get_the_ID();
    $current_post_is_events_series = false;
    if ( tribe_is_event_series($current_id) )
    {
        $current_post_is_events_series = true;
    }
    // Post Type is : tribe_event_series


    ?>
    <div
        <?php tribe_classes( $container_classes ); ?>
        data-js="tribe-events-view"
        data-view-rest-url="<?php echo esc_url( $rest_url ); ?>"
        data-view-rest-method="<?php echo esc_attr( $rest_method ); ?>"
        data-view-manage-url="<?php echo esc_attr( $should_manage_url ); ?>"
        <?php foreach ( $container_data as $key => $value ) : ?>
            data-view-<?php echo esc_attr( $key ) ?>="<?php echo esc_attr( $value ) ?>"
        <?php endforeach; ?>
        <?php if ( ! empty( $breakpoint_pointer ) ) : ?>
            data-view-breakpoint-pointer="<?php echo esc_attr( $breakpoint_pointer ); ?>"
        <?php endif; ?>
    >
        <div class="tribe-common-l-container tribe-events-l-container">
            <?php
                $this->template( 'components/loader', [ 'text' => __( 'Loading...', 'tribe-events-calendar-pro' ) ] );
                $this->template( 'components/json-ld-data' );
                $this->template( 'components/data' );
                // $output = list_hooks( 'tribe_events_single_event_after_the_content' );
                //echo ('<pre>');
               //  print_r( $output);
                // echo ('</pre>');
                $this->template( 'components/before' );

                // If Not on a Series Overview Page
                if ( !$current_post_is_events_series )
                {
                    $this->template( 'components/header' );
                    $this->template('components/filter-bar');
                }
                ?>
            <div class="tribe-events-pro-photo">
                <?php
                // echo ('<pre>/tribe/events-pro/v2/photo.php</pre>');
                ?>
                <div class="tribe-common-g-row tribe-common-g-row--gutters">                    
                    <?php
                        // Store Event Series IDs
                        $_event_series_ids = array();
                        // Container for Series
                        foreach ( $events as $event )
                        {
                            $this->setup_postdata( $event );
                            // $this->template( 'photo/event', [ 'event' => $event ] );
                             // echo ('<pre>');
                             // print_r($event);
                             // echo ('</pre>');
                            $series = new stdClass();
                            // Is this Event in a Series
                            $series->is_series = false;
                            $series->in_series_overview = false;
                            // If Not on a Series Overview Page
                            if ( !$current_post_is_events_series )
                            {
                                $id = $event->ID;
                                // This is an occurrence the real post ID is hold as a reference on the occurrence table.
                                if (isset($event->_tec_occurrence) && $event->_tec_occurrence instanceof Occurrence) {
                                    $id = $event->_tec_occurrence->post_id;
                                }
                                // Get if Event is in a Series
                                $series = tec_event_series($id);
                                if (!empty($series))
                                {
                                    // Event is in a series already shown, skip it
                                    if ( in_array($series->ID, $_event_series_ids))
                                    {
                                       continue;
                                    }
                                    // Store shown Event Series ID
                                    $_event_series_ids[] = $series->ID;

                                    // Replace Permalink with a link to the Series, store old one
                                    // $event->oldpermalink = $event->permalink;
                                    $series->permalink = get_permalink($series->ID);

                                    // This is in a Series Event
                                    $series->is_series = true;
                                    $series->daterange = '';
                                    $series_thumbnail = new Post_Thumbnail($series->ID);
                                    if ( $series_thumbnail->exists ) {
                                        $event->thumbnail = $series_thumbnail;
                                    }
                                    // Get Grouped Data
                                    $SeriesEventDetails = get_field('event_series_details', $series->ID);
                                    if ( !empty ($SeriesEventDetails))
                                    {
                                        // Event Date Range
                                        if (array_key_exists('event_series_daterange', $SeriesEventDetails)) {
                                            $series->daterange = wp_kses_post($SeriesEventDetails['event_series_daterange']);
                                        }
                                    }
                                } // Event is in a Series
                            } // end Not on a Series Overview Page
                            else {
                                $series->in_series_overview = true;
                            }
                            $this->template('photo/event', ['event' => $event, 'series' => $series]);
                        }// endforeach
                    ?>
                </div>
            </div><?php // tribe-events-pro-photo ?>
            <?php
                // If Not on a Series Overview Page
                if ( !$current_post_is_events_series ) {
                    $this->template('photo/nav');
                }
                $this->template( 'components/ical-link' );
                $this->template( 'components/after' );
                ?>
        </div>
    </div>
    <?php
    $this->template( 'components/breakpoints' );
