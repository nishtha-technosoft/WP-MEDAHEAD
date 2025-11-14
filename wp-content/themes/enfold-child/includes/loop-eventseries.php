<?php
if( ! defined( 'ABSPATH' ) ) {  exit;  }    // Exit if accessed directly


	/**
	 * enfold-child/includes/loop-eventseries.php
     *
     * Handles Output of Post-Type Event-Series  - Loop Content
	 */

global $avia_config, $post_loop_count;

// Disable Search Bar
add_filter( 'tec_events_views_v2_disable_tribe_bar',
    function() {
        return true;
    }
);

add_filter( 'tribe_events_before_html', 'custom_events_before_html', 10 );
function custom_events_before_html( $before ) {
//do something with $before
    $before = '';
    return $before;
}


if( 'disable_blog' == avia_get_option( 'disable_blog' ) )
{
	if( current_user_can( 'edit_posts' ) )
	{
		$msg  = '<strong>' . __( 'Admin notice for:', 'avia_framework' ) . '</strong><br>';
		$msg .= __( 'Blog Posts', 'avia_framework' ) . '<br><br>';
		$msg .= __( 'This element was disabled in your theme settings. You can activate it here:', 'avia_framework' ) . '<br>';
		$msg .= '<a target="_blank" href="' . admin_url( 'admin.php?page=avia#goto_performance') . '">' . __( 'Performance Settings', 'avia_framework' ) . '</a>';
		$content = "<span class='av-shortcode-disabled-notice'>{$msg}</span>";
		echo $content;
	}
	 return;
}


if( empty( $post_loop_count ) )
{
	$post_loop_count = 1;
}

$blog_style = ! empty( $avia_config['blog_style'] ) ? $avia_config['blog_style'] : avia_get_option( 'blog_style', 'multi-big' );

if( is_single() )
{
	$blog_style = avia_get_option( 'single_post_style', 'single-big' );
}

$blog_global_style = avia_get_option( 'blog_global_style', '' ); //alt: elegant-blog
$initial_id = avia_get_the_ID();

// echo ('<pre>enfoldchild/loop-index-php</pre>');

// check if we got posts to display:
if( have_posts() )
{
	while( have_posts() )
	{
		the_post();

		/**
		 * get the current post id, the current post class and current post format
		 */
		$url = '';
		$current_post = array();
		$current_post['post_loop_count'] = $post_loop_count;
		$current_post['the_id'] = get_the_ID();
		$current_post['parity'] = $post_loop_count % 2 ? 'odd' : 'even';
		$current_post['last'] = count( $wp_query->posts ) == $post_loop_count ? ' post-entry-last ' : '';
		$current_post['post_type'] = get_post_type( $current_post['the_id'] );
		$current_post['post_class'] = "post-entry-{$current_post['the_id']} post-loop-{$post_loop_count} post-parity-{$current_post['parity']} {$current_post['last']} {$blog_style}";
		$current_post['post_class'] .= ( $current_post['post_type'] == 'post' ) ? '' : ' post';
		$current_post['post_format'] = get_post_format() ? get_post_format() : 'standard';
		$current_post['post_layout'] = avia_layout_class( 'main', false );
		$blog_content = ! empty( $avia_config['blog_content'] ) ? $avia_config['blog_content'] : 'content';

		/**
		 * If post uses builder we must change content to excerpt on overview pages to avoid circular calling of shortcodes when used e.g. in ALB blog element
		 *
		 * @since 5.3			extended to check for all ALB supported post types
		 */
		if( 'active' == Avia_Builder()->get_alb_builder_status( $current_post['the_id'] ) && ! is_singular( $current_post['the_id'] ) && in_array( $current_post['post_type'], Avia_Builder()->get_supported_post_types() ) )
		{
		   $current_post['post_format'] = 'standard';
		   $blog_content = 'excerpt_read_more';
		}

		/**
		 * Allows especially for ALB posts to change output to 'content'
		 * Supported since 4.5.5
		 *
		 * @since 4.5.5
		 * @param string $blog_content
		 * @param array $current_post
		 * @param string $blog_style
		 * @param string $blog_global_style
		 * @return string
		 */
		$blog_content = apply_filters( 'avf_blog_content_in_loop', $blog_content, $current_post, $blog_style, $blog_global_style );


		/*
		 * retrieve slider, title and content for this post,...
		 */
		$size = strpos( $blog_style, 'big' ) ? ( ( strpos( $current_post['post_layout'], 'sidebar' ) !== false ) ? 'entry_with_sidebar' : 'entry_without_sidebar' ) : 'square';
		if( ! empty( $avia_config['preview_mode'] ) && ! empty( $avia_config['image_size'] ) && $avia_config['preview_mode'] == 'custom' )
		{
			$size = $avia_config['image_size'];
		}

		/**
		 * Change default theme image
		 *
		 * @since 4.5.4
		 * @param string $image_link
		 * @param array $current_post
		 * @param string $size
		 * @return string
		 */
		$current_post['slider'] = apply_filters( 'avf_post_featured_image_link', get_the_post_thumbnail( $current_post['the_id'], $size ), $current_post, $size );

		/**
		 * Backwards comp. to checkbox prior v4.5.3 (now selectbox with '' or '1')
		 */
		$hide_featured_image = empty( get_post_meta( $current_post['the_id'], '_avia_hide_featured_image', true ) ) ? false : true;
		if( is_single( $initial_id ) && $hide_featured_image )
		{
			$current_post['slider'] = '';
		}
		$current_post['title'] = get_the_title();

		/**
		 * Allow 3rd party to hook and return a plugin specific content.
		 * This returned content replaces Enfold's standard content building procedure.
		 *
		 * @since 4.5.7.2
		 * @param string
		 * @param string $context
		 * @return string
		 */
		$current_post['content'] = apply_filters( 'avf_the_content', '', 'loop_index' );


        if( '' == $current_post['content'] )
        {
	        // echo ('<pre>empty post_content</pre>');

            $current_post['content'] = $blog_content == 'content' ? get_the_content( __( 'Read more', 'avia_framework' ) . '<span class="more-link-arrow"></span>' ) : get_the_excerpt();
            $current_post['content'] = $blog_content == 'excerpt_read_more' ? $current_post['content'] . '<div class="read-more-link"><a href="' . get_permalink() . '" class="more-link">' . __( 'Read more', 'avia_framework' ) . '<span class="more-link-arrow"></span></a></div>' : $current_post['content'];
            $current_post['before_content'] = '';

	        // echo ('<pre>');
	        // print_r ($current_post['content']);
	        // echo ('</pre>');
            // Wrap Only the Content in a Div, before Filters are applied for Addtional Content
	        $current_post['content'] = '<div class="entry-content_wrapper tribe-events-content ">' . $current_post['content'].'</div>';

            // ...now apply a filter, based on the post type... (filter function is located in includes/helper-post-format.php)
            $current_post = apply_filters( 'post-format-' . $current_post['post_format'], $current_post );

            $with_slider = empty( $current_post['slider'] ) ? '' : 'with-slider';

            /*
             * ... last apply the default Wordpress filters to the content
             */
            /*$output = list_hooks( 'the_content' );
            echo ('<pre>');
            print_r( $output);
            echo ('</pre>'); */

            // Tribe Events hook: inject_content in Series_filters.php
	        //$current_post['vanilla-content'] = $current_post['content'];

            // remove_filter( 'the_content', 'tribe_events_after_html' );

	        // remove_filter( 'tribe_events_after_html',  'after_html_data_wrapper'  );

	        // Insert Anchor Link Here
	        $current_post['content'] .= '<a id="veranstaltungen"></a>';
            $current_post['content'] = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', $current_post['content'] ) );
	        $current_post['filtered_content'] = apply_filters( 'the_content', '' );
            // echo ('<pre>');
            // print_r ($current_post);
	        // echo ('</pre>');
        }

		/*
		 * Now extract the variables so that $current_post['slider'] becomes $slider, $current_post['title'] becomes $title, etc
		 */

		extract( $current_post );

		// Init Maybe additional Content here from CFs
		$class_event_series = new EventSeries($the_id);
            // echo ('<pre>');
            // print_r ( $class_event_series );
		    // echo ('</pre>');

		/**
		 * render the html:
		 */
		echo '<article class="' . implode( ' ', get_post_class( "post-entry post-entry-type-{$post_format} {$post_class} {$with_slider}" ) ) . '" ' . avia_markup_helper( array( 'context' => 'entry', 'echo' => false ) ) . '>';

		//	default link for preview images
		$link = ! empty( $url ) ? $url : get_permalink();

		//	prepare responsive lightbox images
		$link_lightbox = false;
		$lightbox_attr = '';

		//preview image description
		$desc = '';
		$thumb_post = get_post( get_post_thumbnail_id() );
		if( $thumb_post instanceof WP_Post )
		{
			if( '' != trim( $thumb_post->post_excerpt ) )
			{
				//	return 'Caption' from media gallery
				$desc = $thumb_post->post_excerpt;
			}
			else if( '' != trim( $thumb_post->post_title ) )
			{
				//	return 'Title' from media gallery
				$desc = $thumb_post->post_title;
			}
			else if( '' != trim( $thumb_post->post_content ) )
			{
				//	return 'Description' from media gallery
				$desc = $thumb_post->post_content;
			}
		}

		$desc = trim( $desc );
		if( '' == $desc )
		{
			$desc = trim( the_title_attribute( 'echo=0' ) );
		}

		/**
		 * Allows to change the title attribute text for the featured image.
		 * If '' is returned, then no title attribute is added.
		 *
		 * @since 4.6.4
		 * @param string $desc
		 * @param string $context				'loop_index'
		 * @param WP_Post $thumb_post
		 */
		$featured_img_title = apply_filters( 'avf_featured_image_title_attr', $desc, 'loop_index', $thumb_post );
		$featured_img_title = '' != trim( $featured_img_title ) ? ' title="' . esc_attr( $featured_img_title ) . '" ' : '';
		//on single page replace the link with a fullscreen image
		if( is_singular() )
		{
			if( ! $thumb_post instanceof WP_Post )
			{
				$link = '';
			}
			else
			{
				$link = avia_image_by_id( $thumb_post->ID, 'large', 'url' );
				$lightbox_img = AviaHelper::get_url( 'lightbox', $thumb_post->ID, true );
				$lightbox_attr = Av_Responsive_Images()->html_attr_image_src( $lightbox_img, false );
				$link_lightbox = true;
			}
		}

		if( ! in_array( $blog_style, array( 'bloglist-simple', 'bloglist-compact', 'bloglist-excerpt' ) ) )
		{
			//echo preview image
			if( strpos( $blog_global_style, 'elegant-blog' ) === false )
			{
				if( strpos( $blog_style, 'big' ) !== false )
				{
					if( $slider ) {
						if( $link_lightbox ) {
							$slider = '<a ' . $lightbox_attr . ' ' . $featured_img_title . '>' . $slider . '</a>';
						}
						else
						{
							$slider = '<a href="' . $link . '" ' . $featured_img_title . '>' . $slider . '</a>';
						}
					}
					if( $slider ) {
						echo '<div class="big-preview ' . $blog_style . '" ' . avia_markup_helper( array( 'context' => 'image', 'echo' => false ) ) . '>' . $slider . '</div>';
					}
				}
				if( ! empty( $before_content ) )
				{
					echo '<div class="big-preview ' . $blog_style . '">' . $before_content . '</div>';
				}
			}
		}

		echo '<div class="blog-meta">';
			$blog_meta_output = '';
			$icon = '<span class="iconfont" ' . av_icon_string( $post_format ) . '></span>';
			if( strpos( $blog_style, 'multi' ) !== false )
			{
				$gravatar = '';
				$pf_link = get_post_format_link( $post_format );

				if( $post_format == 'standard' )
				{
					$author_name = apply_filters( 'avf_author_name', get_the_author_meta( 'display_name', $post->post_author ), $post->post_author );
					$author_email = apply_filters( 'avf_author_email', get_the_author_meta('email', $post->post_author), $post->post_author );

					$gravatar_alt = esc_html( $author_name );
					$gravatar = get_avatar( $author_email, '81', 'blank', $gravatar_alt );
					$pf_link = get_author_posts_url( $post->post_author );
				}

				$blog_meta_output = "<a href='{$pf_link}' class='post-author-format-type'><span class='rounded-container'>" . $gravatar . $icon . '</span></a>';
			}
			else if( strpos( $blog_style, 'small' ) !== false )
			{
				if( $link_lightbox )
				{
					$attr = $lightbox_attr;
				}
				else
				{
					$attr = "href='{$link}'";
				}

				$blog_meta_output = "<a {$attr} class='small-preview' {$featured_img_title} " . avia_markup_helper( array( 'context' => 'image', 'echo' => false ) ). ">{$slider}{$icon}</a>";
			}
			echo apply_filters( 'avf_loop_index_blog_meta', $blog_meta_output );
		echo '</div>';

		echo "<div class='entry-content-wrapper clearfix {$post_format}-content'>";


        $additional_classes  = '';
        $header_output = '';
        // If Additional Details are shown via Checkbox
        if ( $class_event_series->DisplayAdditionalFields === true )
        {
	        $additional_classes = 'entry-showmoredetails ';
	        $header_output = '<header class="entry-content-header">';
	        $header_output .= $title;
	        $header_output .=  '</header>';
        } else
        {
	        echo '<header class="entry-content-header ">';
	        echo $title;
	        echo '</header>';
        }

     	// Anchor Link
		if ( $class_event_series->LinktoAnchor_RelatedEvents === true )
		{
			$header_output .= ('<div class="tribe-common">
                <a class="tribe-common-c-btn tribe-common-c-btn--small" style="margin-bottom: 15px; text-decoration: underline; width: auto; color: white;" href="#veranstaltungen">Zur Anmeldung</a>
                </div>');
		}

		$content_output  = '<div class="entry-content '.$additional_classes.'" ' . avia_markup_helper( array( 'context' => 'entry_content', 'echo' => false ) ) . '>';
		// Additional Content here from CFs
        $content_closer = '';
		if ( $class_event_series->DisplayAdditionalFields === true )
		{
			$content_output .= ( $class_event_series->GetEventSeriesHtml() );
            $content_output .= ('<div class="entry-content_content">');
			$content_output .= $header_output;
			$content_closer = ('</div>');
        }
        // Normal Content
        $content_output .= $content;
		$content_output .= $content_closer;
		$content_output .= '</div><!-- entry-content -->'; // entry-content

         // echo the post content
            if ( $blog_style == 'bloglist-excerpt' )
            {
                the_excerpt();

                echo '<div class="read-more-link">';
                echo	'<a href="' . get_permalink() . '" class="more-link">' . __( 'Read more', 'avia_framework' );
                echo		'<span class="more-link-arrow"></span>';
                echo	'</a>';
                echo '</div>';
            }

            if ( ! in_array( $blog_style, array( 'bloglist-simple', 'bloglist-compact', 'bloglist-excerpt' ) ) )
            {
                // This Outputs the Content
                echo $content_output;
            }
            // do_action( 'tribe_events_single_event_after_the_content');
            tribe_events_after_html();


            echo '<footer class="entry-footer">';
                $avia_wp_link_pages_args = apply_filters( 'avf_wp_link_pages_args', array(
                                                                    'before'	=> '<nav class="pagination_split_post">' . __( 'Pages:', 'avia_framework' ),
                                                                    'after'		=> '</nav>',
                                                                    'pagelink'	=> '<span>%</span>',
                                                                    'separator'	=> ' ',
                                                                ) );
                wp_link_pages( $avia_wp_link_pages_args );

                if( is_single() && ! post_password_required() )
                {
                    //tags on single post
                    if( 'blog-meta-tag' == avia_get_option( 'blog-meta-tag' ) && has_tag() )
                    {
                        echo '<span class="blog-tags minor-meta">';
                                the_tags( '<strong>' . __( 'Tags:', 'avia_framework' ) . '</strong><span> ' );
                        echo '</span></span>';
                    }

                    //share links on single post
                    // avia_social_share_links_single_post();
                }

                do_action( 'ava_after_content', $the_id, 'post' );

			echo '</footer>';
			// echo "<div class='post_delimiter'></div>";
		echo '</div>';
		echo '<div class="post_author_timeline"></div>';
		echo av_blog_entry_markup_helper( $current_post['the_id'] );
		echo '</article>';
		$post_loop_count++;
	}
}
else
{
	$default_heading = 'h1';
	$args = array(
				'heading'		=> $default_heading,
				'extra_class'	=> ''
			);

	/**
	 * @since 4.5.5
	 * @return array
	 */
	$args = apply_filters( 'avf_customize_heading_settings', $args, 'loop_index::nothing_found', array() );

	$heading = ! empty( $args['heading'] ) ? $args['heading'] : $default_heading;
	$css = ! empty( $args['extra_class'] ) ? $args['extra_class'] : '';
?>
	<article class="entry">
		<header class="entry-content-header">
<?php
			echo "<{$heading} class='post-title entry-title {$css}'>" . __( 'Nothing Found', 'avia_framework' ) . "</{$heading}>";
?>
		</header>
		<p class="entry-content" <?php avia_markup_helper( array( 'context' => 'entry_content' ) ); ?>><?php _e( 'Sorry, no posts matched your criteria', 'avia_framework' ); ?></p>
		<footer class="entry-footer"></footer>
	</article>

<?php
}

if( empty( $avia_config['remove_pagination'] ) )
{
	echo "<div class='{$blog_style}'>" . avia_pagination( '', 'nav' ) . '</div>';
}

