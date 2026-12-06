<?php
/**
 * Blog: reading time and "updated" date as an `itpulse/post` Block Bindings
 * source, and settings for the Related Posts block.
 *
 * Binding example, inside a Query Loop or on a single post:
 *     {"source":"itpulse/post","args":{"key":"read_time"}}
 * Keys: read_time ("4 min read"), word_count, updated ("Updated 3 March 2026",
 * empty when never edited after publishing).
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['blog'] = array(
			'label'    => __( 'Blog', 'itpulse' ),
			'icon'     => 'admin-post',
			'order'    => 45,
			'sections' => array(
				array(
					'title'  => __( 'Reading time', 'itpulse' ),
					'fields' => array(
						'read_wpm' => array(
							'type'        => 'number',
							'label'       => __( 'Words per minute', 'itpulse' ),
							'default'     => 220,
							'min'         => 100,
							'max'         => 600,
							'description' => __( 'Average adult reading speed is about 200–250.', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Related posts', 'itpulse' ),
					'fields' => array(
						'related_count' => array(
							'type'    => 'number',
							'label'   => __( 'Number of posts', 'itpulse' ),
							'default' => 3,
							'min'     => 1,
							'max'     => 12,
						),
						'related_by'    => array(
							'type'    => 'select',
							'label'   => __( 'Related by', 'itpulse' ),
							'default' => 'category',
							'choices' => array(
								'category' => __( 'Same category', 'itpulse' ),
								'tag'      => __( 'Shared tags', 'itpulse' ),
								'both'     => __( 'Category or tags', 'itpulse' ),
							),
						),
					),
				),
			),
		);
		return $tabs;
	}
);

/**
 * Words in a post's content.
 *
 * @param WP_Post $post Post.
 * @return int
 */
function itpulse_word_count( $post ) {
	$text = wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
	// Count word-like runs, so non-Latin scripts are not counted as one word.
	return (int) preg_match_all( '/[\p{L}\p{N}]+/u', $text );
}

/**
 * One post detail for bindings.
 *
 * @param int    $post_id Post ID.
 * @param string $key     read_time, word_count or updated.
 * @return string
 */
function itpulse_post_value( $post_id, $key ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	switch ( $key ) {
		case 'word_count':
			return number_format_i18n( itpulse_word_count( $post ) );
		case 'read_time':
			$wpm     = max( 100, (int) itpulse_setting( 'read_wpm', 220 ) );
			$minutes = max( 1, (int) round( itpulse_word_count( $post ) / $wpm ) );
			/* translators: %s: number of minutes. */
			return sprintf( _n( '%s min read', '%s min read', $minutes, 'itpulse' ), number_format_i18n( $minutes ) );
		case 'updated':
			// Ignore edits within a day of publishing.
			if ( strtotime( $post->post_modified_gmt ) - strtotime( $post->post_date_gmt ) < DAY_IN_SECONDS ) {
				return '';
			}
			/* translators: %s: date. */
			return sprintf( __( 'Updated %s', 'itpulse' ), get_the_modified_date( '', $post ) );
	}
	return '';
}

add_action(
	'init',
	function () {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'itpulse/post',
			array(
				'label'              => __( 'ITPulse post details', 'itpulse' ),
				'uses_context'       => array( 'postId' ),
				'get_value_callback' => function ( array $source_args, $block_instance ) {
					$post_id = (int) ( $block_instance->context['postId'] ?? get_the_ID() );
					return itpulse_post_value( $post_id, (string) ( $source_args['key'] ?? '' ) );
				},
			)
		);
	}
);

/**
 * Posts related to a post, most recent first; recent posts fill any gap.
 *
 * @param int $post_id Post.
 * @param int $count   How many.
 * @return WP_Post[]
 */
function itpulse_related_posts( $post_id, $count ) {
	$by   = (string) itpulse_setting( 'related_by', 'category' );
	$base = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'post__not_in'        => array( $post_id ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	$tax = array( 'relation' => 'OR' );
	if ( 'tag' !== $by ) {
		$cats = wp_get_post_categories( $post_id );
		if ( $cats ) {
			$tax[] = array(
				'taxonomy' => 'category',
				'terms'    => $cats,
			);
		}
	}
	if ( 'category' !== $by ) {
		$tags = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
		if ( $tags ) {
			$tax[] = array(
				'taxonomy' => 'post_tag',
				'terms'    => $tags,
			);
		}
	}

	$posts = count( $tax ) > 1 ? get_posts( $base + array( 'tax_query' => $tax ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	if ( count( $posts ) < $count ) {
		$base['posts_per_page'] = $count - count( $posts );
		$base['post__not_in']   = array_merge( array( $post_id ), wp_list_pluck( $posts, 'ID' ) );
		$posts                  = array_merge( $posts, get_posts( $base ) );
	}
	return $posts;
}
