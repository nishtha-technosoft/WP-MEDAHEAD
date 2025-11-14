<?php
/**
 * Template Name: Reports_Userlist
*
**/

/*
 * reports_page_userlist.php
 *
 * description
 *
 * @author fnsch
 * @version 0.0.2
 * @since 2017-03-22
 * changes:
 *		-
 *
 */

include_once('inc/reports_users.php');

$page_id = get_the_ID();
include_once('reports_functions.php');

global $wpdb;


locate_template('header-reports.php', true);

set_time_limit ( 160 );


$_MM_config = new MM_Configs();
$_mm_config_xprofile = $_MM_config->get_xProfileFieldsConfig();



// Get KNEWS Newsletter Names List
$array_knewsletterlist = get_newsletter_list();
$length_knewsletterlist = count( $array_knewsletterlist );

$field_id_berufsgruppe = xprofile_get_field_id_from_name( 'Berufsgruppe' );
$field_values_berufsgruppe = my_bp_get_xprofile_fieldvalues( $field_id_berufsgruppe );

$field_id_fachgebiete = xprofile_get_field_id_from_name( 'Fachgruppe' );
$field_values_fachgebiete = my_bp_get_xprofile_fieldvalues( $field_id_fachgebiete );
$length_fachgebietelist = count( $field_values_fachgebiete );

$_columns = array(
	"ID",
	"Benutzername",
	"Nachname",
	"Vorname",
	"Email",
	"Geburtsdatum",
	"Berufsgruppe",
	// "Fachgruppen"
);
$_columns = array_merge( $_columns, $field_values_fachgebiete, $array_knewsletterlist );


// TMP ARRAY Counter for NLs
$array_nlcounter = array();
foreach ( $array_knewsletterlist as $_value_nlname ) {
	$array_nlcounter[$_value_nlname] = 0;
}

// ARRAY for Newsletters per Berufsgruppen
$array_nl_per_berufsgruppe = array();
foreach ( $field_values_berufsgruppe as $_value_berufsgruppe ) {
	$array_nl_per_berufsgruppe[$_value_berufsgruppe] = $array_nlcounter ;
}

$array_nl_per_fachgebiete = array();
foreach ( $field_values_fachgebiete as $_value_fachgebiet ) {
	$array_nl_per_fachgebiete[$_value_fachgebiet] = $array_nlcounter ;
}
/*
/*
echo '<pr>';
print_r( $array_nl_per_berufsgruppe );
echo '</pr>';
*/


// Get IDS of Users with Gruppe Arzt
//$user_ids = my_bp_get_users_by_xprofile( $field_id_berufsgruppe, 'Arzt' );
/*$args = array(
	'blog_id'      => '1',
	'include'      => $user_ids,
	'orderby'      => 'ID',
	'order'        => 'ASC',
	'number'       => '200'
	);
$blogusers = get_users( $args );
*/
//$blogusers = get_users( 'blog_id=1&orderby=ID&number=300' );
$blogusers = get_users( 'blog_id=1&orderby=ID' );


/*
$field_id_arztnummer = xprofile_get_field_id_from_name( 'Arztnummer' );
	$user_id = $wpdb->get_col(
		$wpdb->prepare(
			"
				SELECT DISTINCT value
				FROM {$wpdb->prefix}bp_xprofile_data
				WHERE field_id = %d
			"
			, $field_id_arztnummer
		)
	);

	foreach ($user_id as $_tmp ) {
			echo( $_tmp .'</br>');

	}
	die();
	*/
?>

<div id="primary">
	<div id="content" role="main" >
	<div class="row">

	<div class="columns large-12">

	   <h1>Reports</h1>

		<?php
		$children = wp_list_pages('title_li=&child_of='.$page_id.'&echo=0');
		if ($children) { ?>
		 <ul>
			<?php echo $children; ?>
		</ul>
		<?php } ?>
	</div>


	<div class="columns large-12">
		<table id="users" class="display" cellspacing="0" width="100%">
			<thead>
				<tr>
					<?php
					$i = 0;
					foreach ( $_columns as $_column ) {
						echo ( '<th> ' . $_column .'</th>');
						$i++;
					}
					?>
				</tr>
			</thead>
			<tfoot>
				<tr>
					<?php
					foreach ( $_columns as $_column ) {
							echo ( '<th> ' . $_column .'</th>');
						}
					?>
				</tr>
			</tfoot>

			<tbody>
			<?php
			foreach ( $blogusers as $user ) {
				echo ('<tr>');

				echo '<td>' . esc_html( $user->ID ) . '</td>';
				echo '<td>' . esc_html( $user->user_login ) . '</td>';
				echo '<td>' . esc_html( // $user->last_name
					xprofile_get_field_data( $_mm_config_xprofile['surname']['id'] , $user->ID ) ) . '</td>';
				echo '<td>' . esc_html( // $user->first_name
								xprofile_get_field_data( $_mm_config_xprofile['name']['id'] , $user->ID ) ) . '</td>';
				echo '<td>' . esc_html( $user->user_email ) . '</td>';



				$field_id = xprofile_get_field_id_from_name( 'Geb. Datum' );
				$birthday = maybe_unserialize( BP_XProfile_ProfileData::get_value_byid( $field_id, $user->ID ) );
				$datetime = date("Y.m.d", strtotime($birthday));
				echo '<td>' . $datetime . '</td>';

				$_berufsgruppe =  xprofile_get_field_data('Berufsgruppe', $user->ID);
				echo '<td>' . esc_html( $_berufsgruppe ) . '</td>';


				// Fachgebiete
				$_fachgruppen =  xprofile_get_field_data('Fachgruppe', $user->ID);
				foreach ( $field_values_fachgebiete as $value_fachgebiete ) {
					echo '<td>';
					if ( in_array( $value_fachgebiete, $_fachgruppen ) ) {
						echo ('1');
					}
					echo '</td>';
				}
				/*foreach ($_fachgruppen as $fachgruppe) {
					echo ( esc_html( $fachgruppe ) .',');
				} */

				// Newsletters
				$user_nls = get_newsletters( $user->ID );
				foreach ( $user_nls as $newsletter) {

					// Update Count for Newsletter per Berufsgruppe
					if ( $newsletter['subscription'] ) {

						if (  array_key_exists( $_berufsgruppe, $array_nl_per_berufsgruppe ) ) {
							$array_nl_per_berufsgruppe[$_berufsgruppe][ $newsletter['title'] ]++;
						} else {
							$array_nl_per_berufsgruppe[$_berufsgruppe] = $array_nlcounter;
							$array_nl_per_berufsgruppe[$_berufsgruppe][ $newsletter['title'] ]++;
						}

						// Update Count if User is "Arzt", for Newsletter per Fachgebiete
						if ( $_berufsgruppe == 'Arzt' ) {

							foreach ( $_fachgruppen as $value_fachgebiete ) {

								if (  array_key_exists( $value_fachgebiete, $array_nl_per_fachgebiete ) ) {
									$array_nl_per_fachgebiete[$value_fachgebiete][ $newsletter['title'] ]++;
								} else {
									$array_nl_per_fachgebiete[$value_fachgebiete] = $array_nlcounter;
									$array_nl_per_fachgebiete[$value_fachgebiete][ $newsletter['title'] ]++;
								}

							}
						}

					}
					echo('<td>' . $newsletter['subscription'] . '</td>');
				}

				echo ('</tr>');
			} // endforeach
			?>
			</tbody>
		</table>

	</div>


	</div><!-- #content -->
</div><!-- #primary -->

<script type="text/javascript">
$(document).ready(function() {
	console.log('reports init');

	$('#users').DataTable( {
		dom: 'Bfrtip',
		buttons: [ 'copy', 'csv', 'excel','print' ],
		"columnDefs": [
			{
				"targets": [ 0 ],
				"visible": false,
			},
		]

	});

	$('#berufsgruppen').DataTable( {
		dom: 'Bfrtip',
		buttons: [ 'copy', 'csv', 'excel','print' ],
	});


	$('#fachgebiete').DataTable( {
		dom: 'Bfrtip',
		buttons: [ 'copy', 'csv', 'excel','print' ],
	});

} );
</script>
<?php
locate_template('footer-reports.php', true);
?>