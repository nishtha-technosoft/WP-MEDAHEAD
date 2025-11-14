(function($) {

    $(".favorite-icon").on("click", function() {

        $.ajax( {
            url: wpApiSettings.root + wpApiSettings.endpoint,
            method: 'GET',
            beforeSend: function ( xhr ) {
                xhr.setRequestHeader( 'X-WP-Nonce', wpApiSettings.nonce );
            },
            data:{
                'id': $(this).data("msgid"),
                'state': $(this).data("state"),
            }
        } ).done( function ( response ) {
            // console.log( response );
        } );

    });

})( jQuery );