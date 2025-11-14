
checkan = {};
( function( window, document, $, my ) {

    document.selectors = {
        validationNotice: '.tribe-tickets__notice--error',
        field: {
            arztnummer: '.arztnummer'
        }
    };

    my.checkarztnumber = function( e ) {
        const hiddenValue = $(e.target);
        hiddenValue.next('.error').remove();
        if (/^\d{4}$|^\d{5}-\d{2}$/.test(hiddenValue.val())) {
            // PASS validation otherwise
            console.log('Ärztenummer check.')
        } else {
            hiddenValue.after( '<span class="error">Bitte überprüfen Sie das Format der Ärztenummer.</span>' );
        }
        console.log('checkarztnumber: changed');
    };

    my.init = function() {
        console.log('check init for: ');
        console.log( me.ticketid );

        let $is_valid = true;
        const $field_id = 'tribe-tickets_';
        const $errorNotice = $( document.selectors.validationNotice );
        $(document).on("isValidForm.eventTicketsModal", function(event, data)
        {
            console.log(data);
            console.log('triggered');
            let $field_arztnumber = '';
            let $field_birthday = '';
            let $firstname = '';
            let $lastname = '';
            let $data = [];
            // Get Data
            $.each( me.ticketid, function(index, name) {
                $field_arztnumber = data.find('input[id*="'+ $field_id + name + '_arztnummer"]' );
                $field_birthday = data.find('input[id*="'+ $field_id + name + '_geburtsdatum"]' );
                $firstname = data.find('input[id*="'+ $field_id + name + '_vorname"]' );
                $lastname = data.find('input[id*="'+ $field_id + name + '_name"]' );
                $field_arztnumber.next('.error').remove();
                $field_birthday.next('.error').remove();
            });
            if (  $field_arztnumber.val()  === '' ) {
                // console.log('AeNumber is missing');
                $field_arztnumber.after( '<span class="error">Bitte geben Sie Ihre Ärztenummer ein.</span>' );
            } else {
                if (/^\d{4}$|^\d{5}-\d{2}$/.test($field_arztnumber.val())) {
                    // PASS validation otherwise
                    console.log('Ärztenummer check.')
                } else {
                    $field_arztnumber.after( '<span class="error">Bitte überprüfen Sie das Format der Ärztenummer.</span>' );
                    $is_valid = false;
                }
            }
            if (  $field_birthday.val()  === '' ) {
                // console.log('Birthday is missing');
                $field_birthday.after( '<span class="error">Bitte geben Sie Ihren Geburtstag ein.</span>' );
                $is_valid = false;
            }
            $data.push({ firstname: $firstname.val(), lastname: $lastname.val(), birthdate: $field_birthday.val() });
            if ( !$is_valid  )
            {
                console.log('triggered: invalid');
                // return ('false'); // Do not send the form
            }
            console.log('triggered: valid');
            console.log($data);
            jQuery.ajax({
                url : me.ajax_url, // Here goes our WordPress AJAX endpoint.
                type : 'post',
                data: {
                    action: 'medahead_check_arztnummer',
                    security: me.nonce,
                    data: $data
                },
                success : function( response ) {
                    console.log(response);
                    jQuery.each(response.message, function(i,val) {
                        $field_arztnumber.after( '<span class="error">'+val+'</span>' );
                    });
                },
                fail : function( response ) {
                    console.log(response);
                    // You can craft something here to handle an error if something goes wrong when doing the AJAX request.
                    jQuery.each(response.message, function(i,val) {
                        $field_arztnumber.after( '<span class="error">'+val+'</span>' );
                    });
                    //alert( "There was an error: " + err );
                }
            });
            return ('false'); // do send the form
        });

    }

    /**
     * Add Listeners to the Meta functionality.
     *
     * @since 5.0.0
     */
    my.addListeners = function() {
        $( document ).on(
            'change',
            document.selectors.field.arztnummer,
            this.checkarztnumber,
        );
    };

    $( function() {
        my.init();
        my.addListeners();
} );
} )( window, document, jQuery, checkan );


// tribe-tickets_89080_geburtsdatum_1   arztnummer