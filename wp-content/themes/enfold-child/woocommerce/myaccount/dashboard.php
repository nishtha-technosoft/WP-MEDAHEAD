<?php
/**
 * My Account Dashboard
 *
 * Shows the first intro screen on the account dashboard.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/dashboard.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$allowed_html = array(
	'a' => array(
		'href' => array(),
	),
);
?>
<?php

    // Testing Custom Action
	// do_action('shopmagic_custom_action_test',  get_post( '88994'  ));


    // Checked In Status
	/*$event_post_id = '89075';
	$repository1 = tribe_attendees();
	$repository2 = tribe_attendees();

    $email = 'test@proman.at'; // $current_user->user_email

	$attendees_notcheckedin = $repository1->by( 'event', $event_post_id )->where( 'holder_email', $email)->by( 'checkedin', false )->found();
	$attendees_checkedin =  $repository2->by( 'event', $event_post_id )->where( 'holder_email', $email)->by( 'checkedin', true )->found();

    echo ('<pre>check in Status test: '); print_r ($attendees_checkedin); echo ('</pre>');
	 echo ('<pre>not check in Status test: '); print_r ($attendees_notcheckedin); echo ('</pre>');
	$salutation = get_field('medahead_salutation', 'user_' . $current_user->ID) ?? ' ';
	*/
    /* if ( !empty($salutation))
    {
        echo('<pre>');
        print_r ($salutation);
	    echo('</pre>');
        // echo  ($salutation['label']);
    } */
    /*$a = MH_USERFIELDGROUP_ID;
	if ( ! empty ( $a ) && ! empty ( $current_user->ID ) ) {
		$options = array(
			'post_id' => 'user_'.$current_user->ID,
			'field_groups' => array( intval( $a ) ),
			'return' => add_query_arg( 'updated', 'true', get_permalink() ),
            'form' => false,
		);
		// acf_form_head();
		acf_form( $options );
	} */

    $current_user_name = $current_user->first_name . ' ' . $current_user->last_name;
    if ( empty ($current_user_name))
    {
	    $current_user_name = $current_user->display_name;
    }
?>
<p>
	<?php
	printf(
		/* translators: 1: user display name 2: logout url */
		wp_kses( __( 'Hello %1$s (not %1$s? <a href="%2$s">Log out</a>)', 'woocommerce' ), $allowed_html ),
		'<strong>' . esc_html( $current_user_name ) . '</strong>',
		esc_url( wc_logout_url() )
	);
	?>
</p>

<p>
	<?php
	/* translators: 1: Orders URL 2: Address URL 3: Account URL. */
	$dashboard_desc = __( 'From your account dashboard you can view your <a href="%1$s">recent orders</a>, manage your <a href="%2$s">billing address</a>, and <a href="%3$s">edit your password and account details</a>.', 'woocommerce' );
	if ( wc_shipping_enabled() ) {
		/* translators: 1: Orders URL 2: Addresses URL 3: Account URL. */
		$dashboard_desc = __( 'From your account dashboard you can view your <a href="%1$s">recent orders</a>, manage your <a href="%2$s">shipping and billing addresses</a>, and <a href="%3$s">edit your password and account details</a>.', 'woocommerce' );
	}
	printf(
		wp_kses( $dashboard_desc, $allowed_html ),
		esc_url( wc_get_endpoint_url( 'orders' ) ),
		esc_url( wc_get_endpoint_url( 'edit-address' ) ),
		esc_url( wc_get_endpoint_url( 'edit-account' ) )
	);
	?>
</p>

<?php
	/**
	 * My Account dashboard.
	 *
	 * @since 2.6.0
	 */
	do_action( 'woocommerce_account_dashboard' );

	/**
	 * Deprecated woocommerce_before_my_account action.
	 *
	 * @deprecated 2.6.0
	 */
	do_action( 'woocommerce_before_my_account' );

	/**
	 * Deprecated woocommerce_after_my_account action.
	 *
	 * @deprecated 2.6.0
	 */
	do_action( 'woocommerce_after_my_account' );

/* Omit closing PHP tag at the end of PHP files to avoid "headers already sent" issues. */
