var ajax_register_object = ajax_register_object || {};
( function( window, document, $, my ) {

    document.selectors = {
        validationNotice: '',
        submitbutton: '.form-register__submit',
        formregistration: '#ma_registration',
        indicator: ' .indicator',
        messageplace: ' .result-message',
        modal__open_link : '.modal-open-registration',
        modal__close_link : '.modal-close-registration',
        registration__step2 : '.registration__step2',
        field: {
            arztnummer: '.arztnummer'
        }
    };
    let $do_reload= false;

    my.init = function() {
       // console.log('Init for: Registration');
       // console.log( ajax_register_object.ajaxurl );
        $( document.selectors.formregistration + document.selectors.indicator).hide();
        $( document.selectors.formregistration + document.selectors.messageplace).text('');
    }
    /**
     * Add Listeners
     */
    my.addListeners = function()
    {
        $( document.selectors.formregistration ).on( 'submit', function( event ) { my.submitregistrationform(event); } );
        $( document.selectors.modal__open_link ).magnificPopup( {
            type:'inline',
            midClick: true,
            preloader: false,
            focus: '#account_first_name',
            // modal: true,
            closeOnBgClick: false,
            showCloseBtn: true,
            closeBtnInside: true,
            enableEscapeKey: true,
            callbacks: {
                beforeOpen: function() {
                    if($(window).width() < 700) {
                        this.st.focus = false;
                    } else {
                        this.st.focus = '#account_first_name';
                    }
                },
                close: function () {
                    // console.log('Popup removal initiated');
                    if ( $do_reload )
                    {
                        location.reload();
                    }
                },
            }
        });
        $( document.selectors.modal__close_link).on('click', function (e){
            e.preventDefault();
            $.magnificPopup.close();
        });
    };

    my.submitregistrationform = function (e)
    {
        e.preventDefault();
        console.log('Register Form submitted');
        /*var data = {
            'action': ajax_register_object.action,
            '_ajax_nonce': ajax_register_object.nonce
        };
        jQuery.post(ajax_register_object.ajaxurl, data);
        */
        // Show 'Please wait' loader to user,
        $( document.selectors.formregistration + document.selectors.indicator).show();
        $( document.selectors.formregistration + document.selectors.messageplace).text('');
        $( document.selectors.submitbutton).prop('disabled', true);
        $( document.selectors.modal__close_link ).addClass('disabled');
        let formData = $(document.selectors.formregistration).serializeArray();
        $.ajax({
            type: 'post',
            dataType: 'json',
           //  contentType: false,
            // processData: false,
            url: ajax_register_object.ajaxurl,
            beforeSend: function ( xhr ) {
                xhr.setRequestHeader( 'X-WP-Nonce', ajax_register_object.nonce );
            },
            data: {
                '_ajax_nonce': ajax_register_object.nonce,
                'formData' : formData,
                'action' : ajax_register_object.action,
            },
            success: function (response) {
                console.log('Register Form: Ajax - success: ');
                console.log( response );
                if ( response.success === false )
                {
                    //  console.log( 'Status: error' );
                    $( document.selectors.formregistration + document.selectors.messageplace).text( response.data.message );
                    return false;
                } else {
                    console.log( 'Status: success' );
                    $( document.selectors.formregistration + document.selectors.messageplace).text( response.message );
                    $( document.selectors.registration__step2 ).show();
                    $( document.selectors.formregistration).hide();
                    $do_reload = true;
                }
            },
            error: function (xhr, status, error) {
                console.log('Register Form: Ajax - error');
                console.log('xhr ' + xhr);
                console.log('status ' + status);
                console.log('error ' + error);
               //  $( document.selectors.formregistration + document.selectors.messageplace).text( response.message );
                return false;
               //  $( document.selectors.messageplace).text( response.message );
            },
            complete: function (xhr, status)
            {
                $( document.selectors.formregistration + document.selectors.indicator).hide();
                $( document.selectors.submitbutton).prop('disabled', false);
                $( document.selectors.modal__close_link ).removeClass('disabled');
            }
        });
        return false; // remove once tested
    }

    $( function() {
        my.init();
        my.addListeners();
    } );

} )( window, document, jQuery, ajax_register_object);