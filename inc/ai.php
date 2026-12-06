<?php
/**
 * AI features, powered by Claude (Anthropic Messages API):
 *  - "ITPulse AI" panel in the block editor: write a section, improve the
 *    selected block, suggest a meta description, suggest internal links.
 *  - "Generate alt text" for images in the media library (optionally on upload).
 *
 * Requests go straight to https://api.anthropic.com/v1/messages with
 * wp_remote_post(); the theme supports PHP 7.4 and ships without Composer,
 * so the SDK is not bundled. The API key stays on the server.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

define( 'ITPULSE_AI_DEFAULT_MODEL', 'claude-opus-5-5' );

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['ai'] = array(
			'label'    => __( 'AI', 'itpulse' ),
			'icon'     => 'superhero-alt',
			'order'    => 70,
			'sections' => array(
				array(
					'title'       => __( 'Claude', 'itpulse' ),
					'description' => __( 'Get an API key in the Claude Console (console.anthropic.com → API keys). Usage is billed to that account. The key can also be set in wp-config.php as ITPULSE_ANTHROPIC_KEY, which keeps it out of the database.', 'itpulse' ),
					'fields'      => array(
						'ai_key'         => array(
							'type'  => 'password',
							'label' => __( 'API key', 'itpulse' ),
						),
						'ai_model'       => array(
							'label'       => __( 'Model', 'itpulse' ),
							'default'     => ITPULSE_AI_DEFAULT_MODEL,
							'placeholder' => ITPULSE_AI_DEFAULT_MODEL,
							'description' => __( 'Claude Opus 5.5 by default. A cheaper model such as claude-haiku-5-5 also works for alt text and short copy.', 'itpulse' ),
							'sanitize'    => 'itpulse_sanitize_model',
						),
						'ai_daily_limit' => array(
							'type'        => 'number',
							'label'       => __( 'Requests per day', 'itpulse' ),
							'default'     => 200,
							'min'         => 1,
							'max'         => 10000,
							'description' => __( 'A safety cap on spending, for the whole site.', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Writing', 'itpulse' ),
					'fields' => array(
						'ai_voice' => array(
							'type'        => 'textarea',
							'label'       => __( 'Brand voice', 'itpulse' ),
							'rows'        => 4,
							'placeholder' => __( 'Warm and reassuring, plain English, short sentences. Address the reader as “you”. Avoid jargon and exclamation marks.', 'itpulse' ),
							'description' => __( 'Guidelines the AI follows when writing. Business details from the Business and Locations tabs are added automatically.', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Images', 'itpulse' ),
					'fields' => array(
						'ai_alt_on_upload' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Write alt text for new uploads', 'itpulse' ),
							'description' => __( 'Runs in the background shortly after upload, for images that have no alt text. One request per image.', 'itpulse' ),
						),
					),
				),
			),
		);
		return $tabs;
	}
);

/**
 * Model IDs are lower-case letters, digits, dots and dashes.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function itpulse_sanitize_model( $value ) {
	$value = strtolower( trim( (string) $value ) );
	return preg_match( '/^[a-z0-9.\-]+$/', $value ) ? $value : ITPULSE_AI_DEFAULT_MODEL;
}

/**
 * The API key: wp-config constant first, then the saved setting.
 *
 * @return string
 */
function itpulse_ai_key() {
	if ( defined( 'ITPULSE_ANTHROPIC_KEY' ) && ITPULSE_ANTHROPIC_KEY ) {
		return (string) ITPULSE_ANTHROPIC_KEY;
	}
	return (string) itpulse_setting( 'ai_key' );
}

/**
 * Whether AI features are available.
 *
 * @return bool
 */
function itpulse_ai_enabled() {
	return '' !== itpulse_ai_key();
}

/**
 * Count a request against the daily cap; false when the cap is reached.
 *
 * @return bool
 */
function itpulse_ai_take_quota() {
	$key   = 'itpulse_ai_count_' . gmdate( 'Ymd' );
	$count = (int) get_transient( $key );
	if ( $count >= max( 1, (int) itpulse_setting( 'ai_daily_limit', 200 ) ) ) {
		return false;
	}
	set_transient( $key, $count + 1, DAY_IN_SECONDS );
	return true;
}

/**
 * One request to the Messages API.
 *
 * @param string       $system  System prompt.
 * @param string|array $content User message content (text or content blocks).
 * @param array        $options effort (low|medium|high), max_tokens, schema (JSON schema for structured output).
 * @return string|WP_Error The text of the reply.
 */
function itpulse_ai_request( $system, $content, $options = array() ) {
	$key = itpulse_ai_key();
	if ( '' === $key ) {
		return new WP_Error( 'itpulse_ai_key', __( 'Add a Claude API key in Appearance → ITPulse → AI first.', 'itpulse' ) );
	}
	if ( ! itpulse_ai_take_quota() ) {
		return new WP_Error( 'itpulse_ai_quota', __( 'The daily AI request limit has been reached. Raise it in Appearance → ITPulse → AI.', 'itpulse' ) );
	}

	$model         = itpulse_sanitize_model( itpulse_setting( 'ai_model', ITPULSE_AI_DEFAULT_MODEL ) );
	$output_config = array( 'effort' => $options['effort'] ?? 'medium' );
	if ( ! empty( $options['schema'] ) ) {
		$output_config['format'] = array(
			'type'   => 'json_schema',
			'schema' => $options['schema'],
		);
	}
	$body    = array(
		'model'         => $model,
		'max_tokens'    => (int) ( $options['max_tokens'] ?? 16000 ),
		'system'        => $system,
		'messages'      => array(
			array(
				'role'    => 'user',
				'content' => $content,
			),
		),
		'output_config' => $output_config,
	);
	$headers = array(
		'content-type'      => 'application/json',
		'x-api-key'         => $key,
		'anthropic-version' => '2026-10-21',
	);
	// If a safety classifier declines, let the API retry on a suitable model.
	if ( in_array( $model, array( 'claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5', 'claude-fable-5-1', 'claude-fable-5-2' ), true ) ) {
		$body['fallbacks']         = 'default';
		$headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
	}

	$response = wp_remote_post(
		'https://api.anthropic.com/v1/messages',
		array(
			'timeout' => 180,
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'itpulse_ai_http', $response->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code ) {
		$message = is_array( $data ) && isset( $data['error']['message'] ) ? (string) $data['error']['message'] : '';
		/* translators: 1: HTTP status, 2: error message. */
		return new WP_Error( 'itpulse_ai_api', sprintf( __( 'Claude API error %1$d: %2$s', 'itpulse' ), $code, $message ) );
	}

	$stop = (string) ( $data['stop_reason'] ?? '' );
	if ( 'refusal' === $stop ) {
		return new WP_Error( 'itpulse_ai_refusal', __( 'Claude declined this request. Try rephrasing it.', 'itpulse' ) );
	}
	if ( 'max_tokens' === $stop ) {
		return new WP_Error( 'itpulse_ai_truncated', __( 'The reply was cut off because it was too long. Ask for something shorter.', 'itpulse' ) );
	}
	$text = '';
	foreach ( (array) ( $data['content'] ?? array() ) as $block ) {
		if ( isset( $block['type'], $block['text'] ) && 'text' === $block['type'] ) {
			$text .= $block['text'];
		}
	}
	$text = trim( $text );
	return '' !== $text ? $text : new WP_Error( 'itpulse_ai_empty', __( 'Claude returned an empty reply.', 'itpulse' ) );
}

/**
 * Business context shared by every writing prompt.
 *
 * @return string
 */
function itpulse_ai_context() {
	$lines = array( 'Business: ' . itpulse_business_value( 'business_name' ) );
	if ( '' !== (string) itpulse_setting( 'tagline' ) ) {
		$lines[] = 'About: ' . itpulse_setting( 'tagline' );
	}
	$cities = array_unique( array_filter( wp_list_pluck( itpulse_locations(), 'city' ) ) );
	if ( $cities ) {
		$lines[] = 'Serves: ' . implode( ', ', $cities );
	}
	$voice = trim( (string) itpulse_setting( 'ai_voice' ) );
	if ( '' !== $voice ) {
		$lines[] = "Brand voice guidelines:\n" . $voice;
	}
	return implode( "\n", $lines );
}

/* -------------------------------------------------------------------------
 * Writing
 * ---------------------------------------------------------------------- */

/**
 * Write or rewrite content.
 *
 * @param string $mode    draft | improve | meta.
 * @param string $prompt  What to write (draft) or the text to improve.
 * @param string $title   Page title, for context.
 * @param string $page    The page's current text, for context.
 * @return string|WP_Error HTML for draft/improve, plain text for meta.
 */
function itpulse_ai_write( $mode, $prompt, $title, $page ) {
	$html_rules = 'Reply with the HTML only: no preamble, no Markdown, no code fences. Use only <h2>, <h3>, <p>, <ul>, <ol>, <li>, <strong>, <em> and <a href>. Do not invent facts such as prices, credentials, statistics or testimonials; where one is needed, write a clearly marked placeholder like [add price].';
	$system     = "You write website copy for a business.\n\n" . itpulse_ai_context();
	$context    = "Page title: {$title}\n\nCurrent page text:\n<page>\n{$page}\n</page>";

	switch ( $mode ) {
		case 'improve':
			$system .= "\n\n" . $html_rules;
			$message  = $context . "\n\nRewrite the following passage so it is clearer, more engaging and easier to scan, keeping its meaning and roughly its length:\n<passage>\n{$prompt}\n</passage>";
			return itpulse_ai_request( $system, $message, array( 'effort' => 'medium', 'max_tokens' => 16000 ) );

		case 'meta':
			$message = $context . "\n\nWrite a meta description for this page: 120 to 155 characters, plain text, one or two sentences that make a searcher want to click. Reply with the description only.";
			$result  = itpulse_ai_request( $system, $message, array( 'effort' => 'low', 'max_tokens' => 4000 ) );
			return is_wp_error( $result ) ? $result : trim( wp_strip_all_tags( $result ), " \"'\n" );

		default:
			$system .= "\n\n" . $html_rules;
			$message  = $context . "\n\nWrite new content for this page as described here:\n<request>\n{$prompt}\n</request>";
			return itpulse_ai_request( $system, $message, array( 'effort' => 'medium', 'max_tokens' => 16000 ) );
	}
}

/**
 * Suggest internal links for a post.
 *
 * @param WP_Post $post Post.
 * @return array[]|WP_Error Each: anchor, url, title, reason.
 */
function itpulse_ai_link_suggestions( $post ) {
	$candidates = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'post__not_in'   => array( $post->ID ),
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);
	if ( ! $candidates ) {
		return array();
	}
	$by_url = array();
	$list   = '';
	foreach ( $candidates as $candidate ) {
		$url            = get_permalink( $candidate );
		$by_url[ $url ] = get_the_title( $candidate );
		$list          .= $url . ' | ' . get_the_title( $candidate ) . "\n";
	}
	$text = trim( wp_strip_all_tags( do_blocks( $post->post_content ) ) );
	if ( '' === $text ) {
		return new WP_Error( 'itpulse_ai_no_text', __( 'Write some content first, then ask for link suggestions.', 'itpulse' ) );
	}

	$schema = array(
		'type'                 => 'object',
		'properties'           => array(
			'suggestions' => array(
				'type'  => 'array',
				'items' => array(
					'type'                 => 'object',
					'properties'           => array(
						'anchor_text' => array( 'type' => 'string' ),
						'url'         => array( 'type' => 'string' ),
						'reason'      => array( 'type' => 'string' ),
					),
					'required'             => array( 'anchor_text', 'url', 'reason' ),
					'additionalProperties' => false,
				),
			),
		),
		'required'             => array( 'suggestions' ),
		'additionalProperties' => false,
	);
	$system = 'You are an SEO editor suggesting internal links for a website page.';
	$prompt = "Pages on the site (URL | title):\n<pages>\n{$list}</pages>\n\nThe page being edited, titled \"" . get_the_title( $post ) . "\":\n<text>\n{$text}\n</text>\n\n" .
		'Suggest up to 8 internal links that would genuinely help a reader. For each, anchor_text must be a short phrase copied exactly, character for character, from the page text; url must be one of the URLs listed above. Link each URL at most once, and never to the page itself. Give a one-sentence reason. Return an empty list if nothing fits well.';

	$reply = itpulse_ai_request( $system, $prompt, array( 'effort' => 'medium', 'max_tokens' => 8000, 'schema' => $schema ) );
	if ( is_wp_error( $reply ) ) {
		return $reply;
	}
	$data = json_decode( $reply, true );
	$out  = array();
	foreach ( (array) ( $data['suggestions'] ?? array() ) as $item ) {
		$anchor = trim( (string) ( $item['anchor_text'] ?? '' ) );
		$url    = (string) ( $item['url'] ?? '' );
		// Keep only suggestions that point at a real page and whose anchor exists.
		if ( '' === $anchor || ! isset( $by_url[ $url ] ) || false === stripos( $text, $anchor ) ) {
			continue;
		}
		$out[] = array(
			'anchor' => $anchor,
			'url'    => $url,
			'title'  => $by_url[ $url ],
			'reason' => (string) ( $item['reason'] ?? '' ),
		);
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * Alt text
 * ---------------------------------------------------------------------- */

/**
 * Generate (and save) alt text for an image attachment.
 *
 * @param int  $attachment_id Attachment.
 * @param bool $save          Store it as the image's alt text.
 * @return string|WP_Error
 */
function itpulse_ai_alt_text( $attachment_id, $save = true ) {
	$mime = (string) get_post_mime_type( $attachment_id );
	if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true ) ) {
		return new WP_Error( 'itpulse_ai_type', __( 'Alt text can be written for JPEG, PNG, GIF and WebP images.', 'itpulse' ) );
	}

	// A mid-sized copy is plenty to describe the image and much cheaper to send.
	$file = (string) get_attached_file( $attachment_id );
	$meta = wp_get_attachment_metadata( $attachment_id );
	foreach ( array( 'large', 'medium_large' ) as $size ) {
		if ( ! empty( $meta['sizes'][ $size ]['file'] ) ) {
			$candidate = path_join( dirname( $file ), $meta['sizes'][ $size ]['file'] );
			if ( file_exists( $candidate ) ) {
				$file = $candidate;
				$mime = (string) ( $meta['sizes'][ $size ]['mime-type'] ?? $mime );
				break;
			}
		}
	}
	if ( ! $file || ! file_exists( $file ) || filesize( $file ) > 5 * MB_IN_BYTES ) {
		return new WP_Error( 'itpulse_ai_file', __( 'The image file is missing or larger than 5 MB.', 'itpulse' ) );
	}

	$context = get_the_title( $attachment_id );
	$parent  = (int) wp_get_post_parent_id( $attachment_id );
	if ( $parent ) {
		$context .= ' — used on the page “' . get_the_title( $parent ) . '”';
	}
	$content = array(
		array(
			'type'   => 'image',
			'source' => array(
				'type'       => 'base64',
				'media_type' => $mime,
				'data'       => base64_encode( (string) file_get_contents( $file ) ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents,WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- local upload, sent as image data.
			),
		),
		array(
			'type' => 'text',
			'text' => 'Write alt text for this image on the website of ' . itpulse_business_value( 'business_name' ) . ". File name / context: {$context}.\n" .
				'Describe what matters for someone who cannot see it, in under 125 characters. Do not start with "Image of" or "Picture of". If it is purely decorative, reply with an empty line. Reply with the alt text only.',
		),
	);
	$alt = itpulse_ai_request( 'You write concise, accurate image alt text for accessibility.', $content, array( 'effort' => 'low', 'max_tokens' => 4000 ) );
	if ( is_wp_error( $alt ) ) {
		return $alt;
	}
	$alt = trim( wp_strip_all_tags( $alt ), " \"'\n" );
	if ( $save ) {
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
	}
	return $alt;
}

add_action(
	'add_attachment',
	function ( $attachment_id ) {
		if ( itpulse_ai_enabled() && itpulse_setting( 'ai_alt_on_upload' ) && wp_attachment_is_image( $attachment_id ) ) {
			// After the upload request, so uploading stays fast.
			wp_schedule_single_event( time() + 30, 'itpulse_ai_alt_event', array( (int) $attachment_id ) );
		}
	}
);

add_action(
	'itpulse_ai_alt_event',
	function ( $attachment_id ) {
		if ( '' === (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) {
			itpulse_ai_alt_text( (int) $attachment_id );
		}
	}
);

/* -------------------------------------------------------------------------
 * REST endpoints for the editor and media library
 * ---------------------------------------------------------------------- */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'itpulse/v1',
			'/ai/write',
			array(
				'methods'             => 'POST',
				'permission_callback' => function ( WP_REST_Request $request ) {
					$post_id = (int) $request->get_param( 'postId' );
					return $post_id ? current_user_can( 'edit_post', $post_id ) : current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'mode'   => array(
						'type' => 'string',
						'enum' => array( 'draft', 'improve', 'meta' ),
					),
					'prompt' => array( 'type' => 'string' ),
					'postId' => array( 'type' => 'integer' ),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					$post = get_post( (int) $request->get_param( 'postId' ) );
					$text = $post ? trim( wp_strip_all_tags( do_blocks( $post->post_content ) ) ) : '';
					// The editor sends unsaved content and title when it has them.
					if ( '' !== (string) $request->get_param( 'content' ) ) {
						$text = trim( wp_strip_all_tags( (string) $request->get_param( 'content' ) ) );
					}
					$title  = (string) ( $request->get_param( 'title' ) ?? ( $post ? $post->post_title : '' ) );
					$mode   = (string) ( $request->get_param( 'mode' ) ?? 'draft' );
					$result = itpulse_ai_write( $mode, (string) $request->get_param( 'prompt' ), $title, $text );
					if ( is_wp_error( $result ) ) {
						return new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => 400 ) );
					}
					return array( 'result' => 'meta' === $mode ? $result : wp_kses_post( $result ) );
				},
			)
		);

		register_rest_route(
			'itpulse/v1',
			'/ai/links',
			array(
				'methods'             => 'POST',
				'permission_callback' => function ( WP_REST_Request $request ) {
					return current_user_can( 'edit_post', (int) $request->get_param( 'postId' ) );
				},
				'callback'            => function ( WP_REST_Request $request ) {
					$post = get_post( (int) $request->get_param( 'postId' ) );
					if ( ! $post ) {
						return new WP_Error( 'itpulse_ai_post', __( 'Save the page first.', 'itpulse' ), array( 'status' => 400 ) );
					}
					if ( '' !== (string) $request->get_param( 'content' ) ) {
						$post               = clone $post;
						$post->post_content = (string) $request->get_param( 'content' );
					}
					$result = itpulse_ai_link_suggestions( $post );
					return is_wp_error( $result ) ? new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => 400 ) ) : array( 'suggestions' => $result );
				},
			)
		);

		register_rest_route(
			'itpulse/v1',
			'/ai/alt/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => function ( WP_REST_Request $request ) {
					return current_user_can( 'upload_files' ) && current_user_can( 'edit_post', (int) $request['id'] );
				},
				'callback'            => function ( WP_REST_Request $request ) {
					$result = itpulse_ai_alt_text( (int) $request['id'] );
					return is_wp_error( $result ) ? new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => 400 ) ) : array( 'alt' => $result );
				},
			)
		);
	}
);

/* "Generate alt text" button in the media library and media modal. */
add_filter(
	'attachment_fields_to_edit',
	function ( $fields, $post ) {
		if ( ! itpulse_ai_enabled() || ! wp_attachment_is_image( $post ) ) {
			return $fields;
		}
		$fields['itpulse_ai_alt'] = array(
			'label' => __( 'AI', 'itpulse' ),
			'input' => 'html',
			'html'  => sprintf(
				'<button type="button" class="button itp-ai-alt" data-id="%1$d">%2$s</button> <span class="itp-ai-alt__status" aria-live="polite"></span>',
				(int) $post->ID,
				esc_html__( 'Generate alt text', 'itpulse' )
			),
		);
		return $fields;
	},
	10,
	2
);

add_action(
	'wp_enqueue_media',
	function () {
		if ( ! itpulse_ai_enabled() || ! is_admin() ) {
			return;
		}
		wp_enqueue_script( 'itpulse-media-ai', ITPULSE_URI . '/assets/js/media-ai.js', array( 'jquery', 'wp-api-fetch' ), (string) filemtime( ITPULSE_DIR . '/assets/js/media-ai.js' ), true );
		wp_localize_script(
			'itpulse-media-ai',
			'itpulseMediaAI',
			array(
				'working' => __( 'Writing…', 'itpulse' ),
				'done'    => __( 'Saved.', 'itpulse' ),
			)
		);
	}
);

/* Tell the editor script whether AI is available. */
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_add_inline_script( 'itpulse-editor', 'window.itpulseAI = ' . wp_json_encode( array( 'enabled' => itpulse_ai_enabled() ) ) . ';', 'before' );
	},
	20
);
