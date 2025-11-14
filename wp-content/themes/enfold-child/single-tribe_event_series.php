<?php
	if( ! defined( 'ABSPATH' ) )	{ die(); }
	/**
	 *  Custom Template for CPT: tribe_event_series
     * @date 2024-08-13
     * @author fnsch@proman
     * @change
     *      2024-08-14 Added Custom Loop Template
	 */

	global $avia_config;

	get_header();

	$title = __( 'Blog - Latest News', 'avia_framework' ); //default blog title
	$t_link = home_url( '/' );
	$t_sub = '';

	if( avia_get_option( 'frontpage' ) && $new = avia_get_option( 'blogpage' ) )
	{
		$title = get_the_title( $new ); //if the blog is attached to a page use this title
		$t_link = get_permalink( $new );
		$t_sub = avia_post_meta( $new, 'subtitle' );
	}
	if( get_post_meta( get_the_ID(), 'header', true ) != 'no' )
	{
		echo avia_title( array( 'heading' => 'strong', 'title' => $title, 'link' => $t_link, 'subtitle' => $t_sub ) );
	}
	do_action( 'ava_after_main_title' );

    // echo ('<pre>single-tribe_event_series</pre>');
	$current_id = get_the_ID();
    // echo ( $current_id );
	$series = tec_event_series( $current_id );
    // print_r ( $series );
    //
	/*<a href="<?php echo esc_url( tribe_all_occurrences_link( $current_id, false ) ) ?>">
		<?php echo __( 'see all', 'the-events-calendar' ) ?>
    </a>*/
    ?>
    <div class='container_wrap container_wrap_first main_color <?php avia_layout_class( 'main' ); ?>'>
        <div class='container template-blog template-single-blog'>
            <main class='content units <?php avia_layout_class( 'content' ); ?> <?php echo avia_blog_class_string(); ?>' <?php avia_markup_helper( array( 'context' => 'content', 'post_type' => 'post' ) );?>>
					<?php
					/* Run the loop to output the posts.
					* If you want to overload this in a child theme then include a file
					* called loop-index.php and that will be used instead.
					*
					*/

					get_template_part( 'includes/loop', 'eventseries' );

					$blog_disabled = ( avia_get_option('disable_blog') == 'disable_blog' ) ? true : false;
					if( ! $blog_disabled )
					{
						//show related posts based on tags if there are any
						get_template_part( 'includes/related-posts' );
						//wordpress function that loads the comments template "comments.php"
						// comments_template();
					}
					?>
            </main>
			<?php
				$avia_config['currently_viewing'] = 'blog';
				//get the sidebar
				get_sidebar();
				?>
			</div><!--end container-->
		</div><!-- close default .container_wrap element -->
<?php
		get_footer();

