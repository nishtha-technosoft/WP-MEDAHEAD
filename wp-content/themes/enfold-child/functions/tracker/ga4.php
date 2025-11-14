<?php

	/**
	 * @src functions/tracker/ga4.php
	 * @desc Includes Google Analytics Code and Tracking Functions Helpers
	 * @since 2025-03-11
	 * @author fnsch Proman
	 * @changes
	 *
	 */


	/**
     * @desc Returns a String containing an event for GA4
	 * @param string $eventCategory
	 * @param string $eventType
	 * @param string $eventLabel
	 * @return string
	 */
	function MA_GenerateEventTracking (string $eventType, string $eventCategory, string $eventLabel ): string
	{
		$trackingcode = '';
		// Matomo
		// $trackingcode .= ("_paq.push(['trackEvent','$eventCategory','$eventType','$eventLabel']);");
		// GA4
		$trackingcode .= ("if(window.gtag){gtag('event', '$eventType', {'event_category': '$eventCategory', 'event_label': '$eventLabel'});}");
		return ( $trackingcode );
	}// MA_GenerateEventTracking


    // Google Analytics is integrated via Borlabs Cookies
	function add_google_analytics() { ?>
		<script async src="https://www.googletagmanager.com/gtag/js?id=UA-XXXXXXXXX"></script>
		<script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', 'UA-XXXXXXXXX'); // Replace with your GA4 Measurement ID
		</script>
	<?php } // add_google_analytics
//add_action('wp_head', 'add_google_analytics');


		/**
	 * Sample Code:
	 * <button class="trackable" data-event="purchase" data-label="Buy Now">Buy Now</button>
	 * <button class="trackable" data-event="signup" data-label="Sign Up">Sign Up</button>
     *  class="trackable"
     *
     *  data-event=""       // Ereignisname (analog „intro/start/fragebogen/PDF/Abschluss)
     *                      // Registrierung-Start, Registrierung-Success, Download: Einladung, Download: Präsentation
     *  data-category=""    // Veranstaltung
     *  data-label=""       // Veranstaltungs-ID + Veranstaltungstitel
	 */
	add_action('wp_head', 'add_ga_track_custom_events');
	/**
     * @desc Adds Tracking events when a tag with the class ".trackable" is clicked
	 * @return void
	 */
    function add_ga_track_custom_events()
	{
		?>
	<script>
		jQuery(document).ready(function($) {
            if(window.gtag){
                $(".trackable").on("click", function() {
                    let eventType = $(this).data("event");
                    let eventCategory = $(this).data("category");
                    let eventLabel = $(this).data("label");
                    gtag('event', eventType, {
                        'event_category': eventCategory,
                        'event_label': eventLabel
                    });
                });
            }
	  });
	  </script>
	<?php
    } // add_ga_track_custom_events