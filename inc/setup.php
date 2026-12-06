<?php
/**
 * Theme supports, assets and the brand-colour palette override.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'itpulse', ITPULSE_DIR . '/languages' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/theme.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'itpulse', ITPULSE_URI . '/assets/css/theme.css', array(), ITPULSE_VERSION );
		wp_enqueue_script(
			'itpulse-front',
			ITPULSE_URI . '/assets/js/front.js',
			array(),
			ITPULSE_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script(
			'itpulse-front',
			'window.itpulseFront = ' . wp_json_encode(
				array(
					'trackClicks' => (bool) itpulse_setting( 'track_clicks', 1 ),
					'i18n'        => array(
						'prev' => __( 'Previous', 'itpulse' ),
						'next' => __( 'Next', 'itpulse' ),
					),
				)
			) . ';',
			'before'
		);
	}
);

/*
 * Brand colours from the Branding tab replace the matching palette entries, so
 * the editor and the front end use them wherever a block picks "Primary" or
 * "Secondary".
 */
add_filter(
	'wp_theme_json_data_theme',
	function ( $theme_json ) {
		$overrides = array_filter(
			array(
				'primary'   => (string) itpulse_setting( 'brand_primary' ),
				'secondary' => (string) itpulse_setting( 'brand_secondary' ),
			)
		);
		if ( ! $overrides ) {
			return $theme_json;
		}

		$data    = $theme_json->get_data();
		$palette = $data['settings']['color']['palette'] ?? array();
		// Stored by origin ("theme") once parsed, or as a plain list.
		if ( isset( $palette['theme'] ) ) {
			$palette = $palette['theme'];
		}
		if ( ! is_array( $palette ) || ! $palette ) {
			return $theme_json;
		}

		foreach ( $palette as $i => $entry ) {
			if ( isset( $entry['slug'], $overrides[ $entry['slug'] ] ) ) {
				$palette[ $i ]['color'] = $overrides[ $entry['slug'] ];
			}
		}

		return $theme_json->update_with(
			array(
				'version'  => 3,
				'settings' => array( 'color' => array( 'palette' => array_values( $palette ) ) ),
			)
		);
	}
);
