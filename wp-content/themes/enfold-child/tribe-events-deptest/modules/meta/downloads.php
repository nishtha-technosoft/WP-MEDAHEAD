<?php
	$postId = get_the_ID();

	$organizer_id = tribe_get_event_meta( $postId, 'download', true );
	// echo ('<pre>Downloads:<br/>');

	print_re ( $organizer_id );
	echo ('</pre>');

	$rows = get_field('download', $postId);

		if ($rows) {
			echo '<ul class="slides">';
			foreach ($rows as $row) {
					echo '<li>';
				echo wp_kses_post(wpautop($row['datei_upload']));
				echo wp_kses_post(wpautop($row['datei_name']));
				echo wp_kses_post(wpautop($row['zusatztext']));
				echo '</li>';
			}
			echo '</ul>';
		}
		if ( have_rows( 'download' ) ) : ?>
            <div class="meta_download_headline">Downloads</div>
			<?php while ( have_rows( 'download' ) ) : the_row(); ?>
                <div class="meta_download_titel"><a href="<?php the_sub_field('datei_upload'); ?>"><?php the_sub_field('datei_name'); ?></a></div>
                <div class="meta_download_text"><?php the_sub_field( 'zusatztext' ); ?></div>
			<?php endwhile; ?>
		<?php endif;


