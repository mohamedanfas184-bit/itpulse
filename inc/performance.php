<?php
/**
 * Performance: trims what WordPress adds to every page, controls loading of
 * scripts, and image formats.
 *
 * Scripts listed under "Delay until interaction" are printed inert
 * (type="itp/delay") and started by assets/js/front.js on the first scroll,
 * tap, key press or mouse move — or after a few seconds, whichever is first.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['performance'] = array(
			'label'    => __( 'Performance', 'itpulse' ),
			'icon'     => 'performance',
			'order'    => 60,
			'sections' => array(
				array(
					'title'  => __( 'Clean up', 'itpulse' ),
					'fields' => array(
						'perf_clean_head'    => array(
							'type'        => 'checkbox',
							'label'       => __( 'Lean <head>', 'itpulse' ),
							'default'     => 1,
							'description' => __( 'Removes the WordPress version, RSD, Windows Live Writer, shortlink, REST API and oEmbed discovery links.', 'itpulse' ),
						),
						'perf_no_emoji'      => array(
							'type'        => 'checkbox',
							'label'       => __( 'Remove the emoji script', 'itpulse' ),
							'default'     => 1,
							'description' => __( 'Browsers show emoji themselves.', 'itpulse' ),
						),
						'perf_no_migrate'    => array(
							'type'        => 'checkbox',
							'label'       => __( 'Remove jQuery Migrate on the front end', 'itpulse' ),
							'default'     => 1,
							'description' => __( 'Only needed by very old plugins. Turn this off if something breaks.', 'itpulse' ),
						),
						'perf_no_dashicons'  => array(
							'type'        => 'checkbox',
							'label'       => __( 'No Dashicons for visitors', 'itpulse' ),
							'default'     => 1,
							'description' => __( 'Logged-in users still get them for the toolbar.', 'itpulse' ),
						),
						'perf_no_wp_embed'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Remove the WordPress post-embed script', 'itpulse' ),
							'description' => __( 'Only needed to embed posts from other WordPress sites.', 'itpulse' ),
						),
						'perf_heartbeat'     => array(
							'type'    => 'select',
							'label'   => __( 'Heartbeat', 'itpulse' ),
							'default' => '',
							'choices' => array(
								''      => __( 'WordPress default', 'itpulse' ),
								'slow'  => __( 'Every 60 seconds', 'itpulse' ),
								'front' => __( 'Off on the front end', 'itpulse' ),
							),
						),
					),
				),
				array(
					'title'  => __( 'Loading', 'itpulse' ),
					'fields' => array(
						'perf_lite_embeds'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Lightweight YouTube and Vimeo embeds', 'itpulse' ),
							'default'     => 1,
							'description' => __( 'Shows the thumbnail and loads the player only when clicked. Saves around 1 MB per video.', 'itpulse' ),
						),
						'perf_speculation'   => array(
							'type'        => 'select',
							'label'       => __( 'Load the next page early', 'itpulse' ),
							'default'     => '',
							'choices'     => array(
								''                    => __( 'WordPress default', 'itpulse' ),
								'prefetch:moderate'   => __( 'Prefetch on hover', 'itpulse' ),
								'prerender:moderate'  => __( 'Prerender on hover (fastest)', 'itpulse' ),
								'prerender:eager'     => __( 'Prerender eagerly (uses more data)', 'itpulse' ),
								'off'                 => __( 'Off', 'itpulse' ),
							),
							'description' => __( 'Browsers that support it fetch a link’s page before it is clicked.', 'itpulse' ),
						),
						'perf_inline_css_kb' => array(
							'type'        => 'number',
							'label'       => __( 'Inline block CSS up to (KB)', 'itpulse' ),
							'default'     => 20,
							'min'         => 0,
							'max'         => 200,
							'description' => __( 'Small stylesheets are printed into the page to save requests. WordPress default: 20.', 'itpulse' ),
						),
						'perf_delay_scripts' => array(
							'type'        => 'textarea',
							'label'       => __( 'Delay until interaction', 'itpulse' ),
							'rows'        => 4,
							'placeholder' => "googletagmanager.com\nconnect.facebook.net\nchat-widget",
							'description' => __( 'One per line: part of a script’s URL or its handle. Good for chat widgets, pixels and other scripts not needed to show the page.', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Images', 'itpulse' ),
					'fields' => array(
						'perf_webp'      => array(
							'type'        => 'checkbox',
							'label'       => __( 'Save new uploads as WebP', 'itpulse' ),
							'description' => __( 'JPEG and PNG uploads get WebP versions in every size, usually 25–35% smaller. Existing images are not changed.', 'itpulse' ),
						),
						'perf_max_image' => array(
							'type'        => 'number',
							'label'       => __( 'Largest image size (px)', 'itpulse' ),
							'default'     => 2560,
							'min'         => 0,
							'max'         => 8000,
							'description' => __( 'Larger uploads are scaled down to this width or height. 0 keeps originals as they are.', 'itpulse' ),
						),
					),
				),
			),
		);
		return $tabs;
	}
);

/* ---------- Clean up ---------- */

add_action(
	'init',
	function () {
		if ( itpulse_setting( 'perf_clean_head', 1 ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );
			remove_action( 'wp_head', 'wp_shortlink_wp_head' );
			remove_action( 'wp_head', 'rest_output_link_wp_head' );
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
			add_filter( 'the_generator', '__return_empty_string' );
		}
		if ( itpulse_setting( 'perf_no_emoji', 1 ) ) {
			remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
			remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
			remove_action( 'admin_print_styles', 'print_emoji_styles' );
			remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
			remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
			remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
			add_filter( 'emoji_svg_url', '__return_false' );
		}
	}
);

add_action(
	'wp_default_scripts',
	function ( $scripts ) {
		if ( is_admin() || ! itpulse_setting( 'perf_no_migrate', 1 ) || ! isset( $scripts->registered['jquery'] ) ) {
			return;
		}
		$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( itpulse_setting( 'perf_no_dashicons', 1 ) && ! is_user_logged_in() ) {
			wp_dequeue_style( 'dashicons' );
		}
		if ( itpulse_setting( 'perf_no_wp_embed' ) ) {
			wp_dequeue_script( 'wp-embed' );
		}
		if ( 'front' === itpulse_setting( 'perf_heartbeat' ) ) {
			wp_deregister_script( 'heartbeat' );
		}
	},
	100
);

add_filter(
	'heartbeat_settings',
	function ( $settings ) {
		if ( 'slow' === itpulse_setting( 'perf_heartbeat' ) ) {
			$settings['interval'] = 60;
		}
		return $settings;
	}
);

/* ---------- Loading ---------- */

add_filter(
	'wp_speculation_rules_configuration',
	function ( $config ) {
		$choice = (string) itpulse_setting( 'perf_speculation' );
		if ( '' === $choice ) {
			return $config;
		}
		if ( 'off' === $choice ) {
			return null;
		}
		list( $mode, $eagerness ) = array_pad( explode( ':', $choice ), 2, 'moderate' );
		return array(
			'mode'      => $mode,
			'eagerness' => $eagerness,
		);
	}
);

add_filter(
	'styles_inline_size_limit',
	function ( $limit ) {
		$kb = itpulse_setting( 'perf_inline_css_kb', 20 );
		return is_numeric( $kb ) ? (int) $kb * 1000 : $limit;
	}
);

/**
 * Patterns from "Delay until interaction", lower-cased and trimmed.
 *
 * @return string[]
 */
function itpulse_delay_patterns() {
	static $patterns = null;
	if ( null === $patterns ) {
		$lines    = preg_split( '/\r\n|\r|\n/', (string) itpulse_setting( 'perf_delay_scripts' ) );
		$patterns = array_values( array_filter( array_map( 'trim', array_map( 'strtolower', (array) $lines ) ) ) );
	}
	return $patterns;
}

/**
 * Turn every <script> in a chunk of HTML into a delayed one: front.js runs
 * them in order once the visitor interacts.
 *
 * @param string $html Markup containing script tags.
 * @return string
 */
function itpulse_delay_script_tags( $html ) {
	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'script' ) ) {
		$type = strtolower( (string) $tags->get_attribute( 'type' ) );
		// Leave data blocks (JSON, templates) alone.
		if ( '' !== $type && ! in_array( $type, array( 'text/javascript', 'module', 'application/javascript' ), true ) ) {
			continue;
		}
		$src = $tags->get_attribute( 'src' );
		if ( is_string( $src ) ) {
			$tags->set_attribute( 'data-itp-src', $src );
			$tags->remove_attribute( 'src' );
		}
		if ( 'module' === $type ) {
			$tags->set_attribute( 'data-itp-module', '1' );
		}
		$tags->set_attribute( 'type', 'itp/delay' );
	}
	return $tags->get_updated_html();
}

add_filter(
	'script_loader_tag',
	function ( $tag, $handle, $src ) {
		if ( is_admin() ) {
			return $tag;
		}
		$patterns = itpulse_delay_patterns();
		if ( ! $patterns ) {
			return $tag;
		}
		$haystack = strtolower( $handle . ' ' . $src );
		foreach ( $patterns as $pattern ) {
			if ( false !== strpos( $haystack, $pattern ) ) {
				return itpulse_delay_script_tags( $tag );
			}
		}
		return $tag;
	},
	20,
	3
);

/* ---------- Images ---------- */

add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		if ( itpulse_setting( 'perf_webp' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/png']  = 'image/webp';
		}
		return $formats;
	}
);

add_filter(
	'big_image_size_threshold',
	function ( $threshold ) {
		$max = itpulse_setting( 'perf_max_image', 2560 );
		if ( ! is_numeric( $max ) ) {
			return $threshold;
		}
		return (int) $max > 0 ? (int) $max : false;
	}
);
