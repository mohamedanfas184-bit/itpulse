<?php
/**
 * Smart post/page links: pick from a dropdown, auto-update when slug changes.
 *
 * Any block with an href can be linked to a post, page or custom post type.
 * Instead of storing the URL, we store the post ID; on render, we fetch the
 * current permalink. If the post is deleted, the link goes empty.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST endpoint: return published posts and pages for the link picker.
 * GET /itpulse/v1/posts?types=page,post,service&search=about
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'itpulse/v1',
			'/posts',
			array(
				'methods'             => 'GET',
				'callback'            => 'itpulse_rest_get_posts',
				'permission_callback' => '__return_true',
				'args'                => array(
					'types'  => array(
						'type'    => 'string',
						'default' => 'page,post',
						'description' => 'Comma-separated post types.',
					),
					'search' => array(
						'type'    => 'string',
						'default' => '',
						'description' => 'Search in post title.',
					),
				),
			)
		);
	}
);

/**
 * Fetch posts for the link picker dropdown.
 *
 * @param WP_REST_Request $request
 * @return WP_REST_Response
 */
function itpulse_rest_get_posts( $request ) {
	$types  = array_map( 'sanitize_key', explode( ',', $request->get_param( 'types' ) ) );
	$search = sanitize_text_field( $request->get_param( 'search' ) );

	$args = array(
		'posts_per_page' => 100,
		'post_type'      => $types,
		'post_status'    => 'publish',
		'orderby'        => 'title',
		'order'          => 'ASC',
	);

	if ( $search ) {
		$args['s'] = $search;
	}

	$posts = get_posts( $args );
	$result = array();

	foreach ( $posts as $post ) {
		$result[] = array(
			'id'    => $post->ID,
			'title' => $post->post_title,
			'type'  => $post->post_type,
			'url'   => get_permalink( $post->ID ),
		);
	}

	return rest_ensure_response( $result );
}

/**
 * Add `itpLinkPostId` attribute to all block types that have an href.
 * Store the post ID; on render, convert to the current URL.
 */
add_filter(
	'blocks.registerBlockType',
	function ( $settings ) {
		// Add attribute to blocks with href: buttons, links, navigation, etc.
		if ( isset( $settings['attributes'] ) && is_array( $settings['attributes'] ) ) {
			$settings['attributes']['itpLinkPostId'] = array(
				'type' => 'number',
			);
			$settings['attributes']['itpLinkPostType'] = array(
				'type' => 'string',
			);
		}
		return $settings;
	}
);

/**
 * In the editor, show a "Link to post" panel on blocks with href.
 * Let users pick from a dropdown instead of typing the URL.
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_script(
			'itpulse-post-links-editor',
			ITPULSE_URI . '/assets/js/post-links-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-data', 'wp-api-fetch', 'wp-hooks' ),
			ITPULSE_VERSION
		);
		wp_localize_script(
			'itpulse-post-links-editor',
			'itpulsePostLinksData',
			array(
				'postTypes' => implode(
					',',
					array_map(
						function ( $t ) {
							return $t->name;
						},
						get_post_types( array( 'public' => true, '_builtin' => false ), 'objects' )
					)
				),
			)
		);
	}
);

/**
 * When a block with itpLinkPostId is rendered, replace its href with the
 * current post permalink. If the post no longer exists, clear the href.
 */
add_filter(
	'render_block',
	function ( $block_content, $block ) {
		if ( empty( $block['attrs']['itpLinkPostId'] ) ) {
			return $block_content;
		}

		$post_id = (int) $block['attrs']['itpLinkPostId'];
		$post    = get_post( $post_id );

		if ( ! $post ) {
			// Post was deleted; clear the link.
			$block_content = preg_replace( '/ href="[^"]*"/', ' href=""', $block_content );
			return $block_content;
		}

		$url = get_permalink( $post );
		if ( ! $url ) {
			return $block_content;
		}

		// Replace the href with the current permalink.
		$block_content = preg_replace(
			'/ href="[^"]*"/',
			' href="' . esc_attr( $url ) . '"',
			$block_content,
			1
		);

		return $block_content;
	},
	10,
	2
);
