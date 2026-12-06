<?php
/**
 * Design: responsive breakpoints, per-block "Hide on mobile / tablet /
 * desktop", and accessibility helpers.
 *
 * Colours, fonts and spacing are managed in the Site Editor (Styles), with
 * the palettes in styles/*.json as starting points. Fonts are added there via
 * the core Font Library, which self-hosts them.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['design'] = array(
			'label'    => __( 'Design', 'itpulse' ),
			'icon'     => 'admin-appearance',
			'order'    => 35,
			'sections' => array(
				array(
					'title'       => __( 'Colours, fonts and spacing', 'itpulse' ),
					'description' => sprintf(
						/* translators: %s: link to the Site Editor styles. */
						__( 'These live in the Site Editor: <a href="%s">Appearance → Editor → Styles</a>. Pick a ready-made palette there, and add fonts with “Manage fonts”: WordPress downloads and serves them from this site.', 'itpulse' ),
						esc_url( admin_url( 'site-editor.php?p=%2Fstyles' ) )
					),
				),
				array(
					'title'       => __( 'Breakpoints', 'itpulse' ),
					'description' => __( 'Screen widths used by the “Hide on” options in each block’s Advanced panel.', 'itpulse' ),
					'fields'      => array(
						'bp_mobile' => array(
							'type'        => 'number',
							'label'       => __( 'Phones up to (px)', 'itpulse' ),
							'default'     => 767,
							'min'         => 320,
							'max'         => 1200,
							'description' => __( 'Widths up to this are “mobile”.', 'itpulse' ),
						),
						'bp_tablet' => array(
							'type'        => 'number',
							'label'       => __( 'Tablets up to (px)', 'itpulse' ),
							'default'     => 1024,
							'min'         => 480,
							'max'         => 1920,
							'description' => __( 'Wider than “phones”, up to this, is “tablet”. Anything wider is “desktop”.', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Accessibility', 'itpulse' ),
					'fields' => array(
						'focus_ring' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Strong focus outline', 'itpulse' ),
							'default'     => 1,
							'description' => __( 'A clear outline around links and buttons reached with the keyboard.', 'itpulse' ),
						),
					),
				),
			),
		);
		return $tabs;
	}
);

/**
 * The breakpoints, sanity-checked so tablet is always wider than mobile.
 *
 * @return array{mobile:int, tablet:int}
 */
function itpulse_breakpoints() {
	$mobile = (int) itpulse_setting( 'bp_mobile', 767 );
	$tablet = (int) itpulse_setting( 'bp_tablet', 1024 );
	$mobile = $mobile > 0 ? $mobile : 767;
	$tablet = $tablet > $mobile ? $tablet : $mobile + 257;
	return array(
		'mobile' => $mobile,
		'tablet' => $tablet,
	);
}

/*
 * Every block gets an `itpHide` attribute ({mobile, tablet, desktop}). It is
 * registered server-side too, so dynamic blocks accept it.
 */
add_filter(
	'register_block_type_args',
	function ( $args ) {
		$args['attributes']            = isset( $args['attributes'] ) && is_array( $args['attributes'] ) ? $args['attributes'] : array();
		$args['attributes']['itpHide'] = array( 'type' => 'object' );
		return $args;
	}
);

add_filter(
	'render_block',
	function ( $content, $block ) {
		$hide = $block['attrs']['itpHide'] ?? null;
		if ( ! is_array( $hide ) || '' === trim( $content ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}
		$tags = new WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag() ) {
			return $content;
		}
		foreach ( array( 'mobile', 'tablet', 'desktop' ) as $device ) {
			if ( ! empty( $hide[ $device ] ) ) {
				$tags->add_class( 'itp-hide-' . $device );
			}
		}
		return $tags->get_updated_html();
	},
	10,
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$bp  = itpulse_breakpoints();
		$css = sprintf(
			'@media (max-width:%1$dpx){.itp-hide-mobile{display:none!important}}' .
			'@media (min-width:%2$dpx) and (max-width:%3$dpx){.itp-hide-tablet{display:none!important}}' .
			'@media (min-width:%4$dpx){.itp-hide-desktop{display:none!important}}',
			$bp['mobile'],
			$bp['mobile'] + 1,
			$bp['tablet'],
			$bp['tablet'] + 1
		);
		if ( itpulse_setting( 'focus_ring', 1 ) ) {
			$css .= ':where(a,button,input,select,textarea,summary,[tabindex]):focus-visible{outline:3px solid var(--wp--preset--color--primary);outline-offset:2px}';
		}
		wp_add_inline_style( 'itpulse', $css );
	},
	20
);

add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_script(
			'itpulse-editor',
			ITPULSE_URI . '/assets/js/editor.js',
			array( 'wp-hooks', 'wp-compose', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-plugins', 'wp-data', 'wp-blocks', 'wp-api-fetch' ),
			(string) filemtime( ITPULSE_DIR . '/assets/js/editor.js' ),
			true
		);
	}
);
