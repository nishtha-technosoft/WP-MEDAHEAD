/**
 * Makes sure we have all the required levels on the Tribe Object
 *
 * @since 5.0.3
 * @type {Object}
 */
tribe.tickets = tribe.tickets || {};
/**
 * Configures Tickets Block Object in the Global Tribe variable
 *
 * @since 5.0.3
 * @type {Object}
 */
tribe.tickets.block = tribe.tickets.block || {};
/**
 * Initializes in a Strict env the code that manages the Tickets Block
 *
 * @since 5.0.3
 * @param  {Object} $   jQuery
 * @param  {Object} obj tribe.tickets.block
 * @return {void}
 */
( function( $, obj ) {
    const $document = $( document );
    console.log('Tickets - Checker')

    /**
     * Ticket Block Selectors.
     *
     * @since 5.0.3
     */
    obj.selectors = {
        container: '.tribe-tickets__tickets-wrapper',
        form: '.tribe-tickets__tickets-form',
    };

    /**
     * Submit the tickets block form.
     *
     * @since 5.0.3
     * @param {jQuery} $form jQuery object of the form.
     * @return {void}
     */
    obj.ticketsSubmit = function( $form ) {
        const postId = $form.data( 'post-id' );
        const ticketProvider = $form.data( 'provider' );
    };



    /**
     * Handles the initialization of the tickets block events when Document is ready.
     *
     * @since 5.0.3
     * @return {void}
     */
    obj.ready = function() {
        console.log('Tickets - ready');

    };

    window.addEventListener( 'pageshow', function( event ) {
        if (
            event.persisted ||
            (
                typeof window.performance != 'undefined' &&
                window.performance.navigation.type === 2
            )
        ) {
            obj.ready();
        }
    } );

    // Configure on document ready.
    $( obj.ready );
} )( jQuery, tribe.tickets.block );
