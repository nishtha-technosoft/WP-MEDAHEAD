/**
 * Makes sure we have all the required levels on the Tribe Object
 *
 * @since 5.0.0
 * @type {Object}
 */
tribe.tickets = tribe.tickets || {};
tribe.tickets.rsvp = tribe.tickets.rsvp || {};

/**
 * Configures RSVP CustomCheck  Object in the Global Tribe variable
 *
 * @since 5.0.0
 * @type {Object}
 */
 tribe.tickets.rsvp.customcheck = {};

/**
 * Initializes in a Strict env the code that manages the RSVP ARI.
 *
 * @since 5.0.0
 * @param  {Object} $   jQuery
 * @param  {Object} obj tribe.tickets.rsvp.customcheck
 * @return {void}
 */
( function( $, obj ) {
    const $document = $( document );


    /**
     * Selectors used for configuration and setup
     *
     * @since 5.0.0
     * @type {Object}
     */
    obj.selectors = {
        container: '.tribe-tickets__rsvp-wrapper',
        rsvpForm: 'form[name~="tribe-tickets-rsvp-form-ari"]',
        rsvpFormNameInput: '.tribe-tickets__rsvp-form-field-name',
        rsvpFormEmailInput: '.tribe-tickets__rsvp-form-field-email',
        hiddenElement: '.tribe-common-a11y-hidden',
        submitButton: '.tribe-tickets__rsvp-form-button--submit',
        field: {
            arztnummer: '.arztnummer'
        },
        loader: '.tribe-common-c-loader',
    };

    /**
     * Binds events for the RSVP form.
     *
     * @since 5.0.0
     * @param {jQuery} $container jQuery object of the RSVP container.
     * @return {void}
     */
    obj.bindForm = function( $container ) {
        const $rsvpForm = $container.find( obj.selectors.rsvpForm );
        // console.log('bindform init');
        $rsvpForm.each( function( index, form ) {
            // console.log('bindform')
            $( form ).on( 'submit', obj.handleCheck );
        } );
    };

    /**
     * Handle the RSVP form Check
     *
     * @since 5.0.0
     * @param {Event} e submission event
     */
    obj.handleCheck = function( e ) {
        e.preventDefault();
        // console.log('handlesubmission');
        const $form = $( this );
        const $container = $form.closest( obj.selectors.container );
        // const $loader = $container.closest( obj.selectors.loader );
        const $loader = $container.find( obj.selectors.loader );
        $loader.show();
        // $loader.addClass('Gotcha');
        obj.checkdrnumberajax(e);
    };

    obj.checkdrnumberajax = function ( event )
    {
        // console.log( 'Ticketid: '  + me.ticketid );
        // obj.handleSubmission(event);
    }


    /**
     * Add Listeners to the Meta functionality.
     *
     * @since 5.0.0
     */
    obj.addListeners = function() {
        $( document ).on(
            'change',
            obj.selectors.field.arztnummer,
            this.checkarztnumber,
        );
        $(document).on("isValidForm.eventTicketsModal", function(event, data) {
            // console.log(data);
        });
        $(document).on("beforeAjaxComplete.tribeTicketsRsvp", function(jqXHR, textStatus) {
            // console.log(textStatus);
        });
    };

    obj.checkarztnumber = function( e ) {
        const hiddenValue = $(e.target);
        hiddenValue.next('.error').remove();
        if (/^\d{4}$|^\d{5}-\d{2}$/.test(hiddenValue.val())) {
            // PASS validation otherwise
            // console.log('Ärztenummer check.')
        } else {
            hiddenValue.after( '<span class="error">Bitte überprüfen Sie das Format der Ärztenummer.</span>' );
        }
        //  console.log('checkarztnumber: changed');
    };


    /**
     * Initialize RSVP events.
     *
     * @since 5.0.0
     * @param {Event}   event      event object for 'afterSetup.tribeTicketsRsvp' event
     * @param {number} index      jQuery.each index param from 'afterSetup.tribeTicketsRsvp' event.
     * @param {jQuery}  $container jQuery object of view container.
     * @return {void}
     */
    obj.init = function( event, index, $container ) {
       //  obj.bindEvents( $container );
        obj.addListeners();
        // console.log('init');
    };

    /**
     * Handles the initialization  when Document is ready.
     *
     * @since 5.0.0
     * @return {void}
     */
    obj.ready = function() {
        // console.log('check-aerztenummer-rsvp - ready state');
        $document.on(
            'afterSetup.tribeTicketsRsvp',
            tribe.tickets.rsvp.manager.selectors.container,
            obj.init,
        );
        obj.init();
    };

    // Configure on document ready.
    $( obj.ready );
} )( jQuery, tribe.tickets.rsvp.customcheck );
