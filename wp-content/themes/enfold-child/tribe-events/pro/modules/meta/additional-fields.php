<?php
/**
 * Single Event Meta (Additional Fields) Template
 * /tribe-events/pro/modules/meta/additional-fields.php
 *
 * Override this template in your own theme by creating a file at:
 * [your-theme]/tribe-events/pro/modules/meta/additional-fields.php
 *
 * @src tribe-events/pro/modules/meta/additional-fields.php
 * @desc
 * @author
 * @package TribeEventsCalendarPro
 * @version 4.4.28
 * @changes
 *      2025-04-15 Added Google Tracking
 *      2024-XX-XX Added Output of AC Fields, Downloads and/or link
 */

    $_postId = get_the_ID();
    $_postTitle = get_the_title();
    //$organizer_id = tribe_get_event_meta( $_postId, 'download', true );magento2
    //echo ('<pre>Downloads:<br/>');
	// print_r ( $organizer_id );
	// echo ('</pre>');
    $rows = get_field('download', $_postId);
    if ( have_rows( 'download' ) )
    {
        // Ga4 Tracking Vars globally
	    $_dataLabel = $_postId .': ' . $_postTitle ;
        $_dataCategory = 'Veranstaltung';
        ?>
        <div class="tribe-common tribe-events-meta-group-downloads"><?php // class tribe-events-meta-group is for flex element ?>
            <dl>
                <?php
                    foreach ($rows as $row)
                    {
                        $button_text = wp_kses_post($row['datei_name']); // is used as the Button Text for both file and url
                        $file_link = wp_kses_post($row['datei_upload']); // File Upload
                        $link = wp_kses_post($row['zusatztext']); // Link

                        // WYSIWYG Area
                        $file_textarea = wp_kses_post($row['medahead_events_meta_textarea']);
                        if ( !empty($file_textarea))
                        { ?>
                            <dt><?php echo $file_textarea; ?></dt>
                        <?php
                        }

                        // File link OR Url
                        if ( !empty ($button_text) )
                        {
                            // Link or Download ?
                            $_dataEvent = 'Link: '.$link;

                            if ( !empty($file_link ) )
                            {
                                $link = $file_link;
	                            $_dataEvent = 'Download: ' . $button_text;
                            }
                            echo ('<dt>');
                            echo ('<a class="tribe-common-c-btn tribe-common-c-btn--small trackable" target="_blank" href="'.$link.'" data-event="'.$_dataEvent.'" data-category="'.$_dataCategory.'" data-label="'.$_dataLabel.'">');
                            echo ($button_text);
                            echo ('</a>');
                            echo ('</dt>');
                        }
                    } // endforeach
                    ?>
            </dl>
        </div>
<?php
    }