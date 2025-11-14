<?php
/**
 * Single Event Meta (Additional Fields) Template
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe-events/pro/modules/meta/additional-fields.php
 *
 * @package TribeEventsCalendarPro
 * @version 4.4.28
 */

if ( ! isset( $fields ) || empty( $fields ) || ! is_array( $fields ) ) {
	return;
}

?>

<div class="tribe-events-meta-group tribe-events-meta-group-other">
	<h2 class="tribe-events-single-section-title"> <?php esc_html_e( 'Other', 'tribe-events-calendar-pro' ) ?> </h2>
	<dl>
		<?php foreach ( $fields as $name => $value ): ?>
			<dt> <?php echo esc_html( $name );  ?> </dt>
			<dd class="tribe-meta-value">
				<?php
				// This can hold HTML. The values are cleansed upstream
				echo $value;
				?>
			</dd>
		<?php endforeach ?>
	</dl>
</div>

<?php
	$postId = get_the_ID();
	//$organizer_id = tribe_get_event_meta( $postId, 'download', true );magento2
	//echo ('<pre>Downloads:<br/>');
	// print_r ( $organizer_id );
	// echo ('</pre>');
	$rows = get_field('download', $postId);
    if ( have_rows( 'download' ) )
    { ?>
        <div class="tribe-common  tribe-events-meta-group-downloads"> <?php // class tribe-events-meta-group is for felx element ?>
        <dl>
            <?php
	            foreach ($rows as $row)
                {
                    $file_name = wp_kses_post($row['datei_name']);
	                $file_link = wp_kses_post($row['datei_upload']);
                    if ( empty ($file_link) )
                    {
	                    $file_link = ($row['zusatztext']); // link
                    }
                    ?>
                    <dt> <a class="tribe-common-c-btn tribe-common-c-btn--small " href="<?php echo $file_link; ?>"><?php echo $file_name; ?></a> </dt>
                    <?php
	            } ?>
        </dl>
        </div>
    <?php } ?>



