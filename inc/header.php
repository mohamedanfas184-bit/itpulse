<?php
/**
 * Header and footer behaviour: sticky header, the mobile action dock
 * (call / directions / book) and a back-to-top button.
 *
 * Menus themselves are core Navigation blocks, which already collapse into
 * an overlay on small screens.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['header'] = array(
			'label'    => __( 'Header & Footer', 'itpulse' ),
			'icon'     => 'menu',
			'order'    => 25,
			'sections' => array(
				array(
					'title'  => __( 'Header', 'itpulse' ),
					'fields' => array(
						'sticky_header' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Sticky header', 'itpulse' ),
							'description' => __( 'Keeps the header at the top of the screen while scrolling.', 'itpulse' ),
						),
					),
				),
				array(
					'title'       => __( 'Mobile action bar', 'itpulse' ),
					'description' => __( 'A bar fixed to the bottom of phone screens with one-tap actions. Phone and directions come from the first location.', 'itpulse' ),
					'fields'      => array(
						'dock_enabled'    => array(
							'type'  => 'checkbox',
							'label' => __( 'Show the action bar on phones', 'itpulse' ),
						),
						'dock_call'       => array(
							'type'    => 'checkbox',
							'label'   => __( 'Call button', 'itpulse' ),
							'default' => 1,
						),
						'dock_directions' => array(
							'type'    => 'checkbox',
							'label'   => __( 'Directions button', 'itpulse' ),
							'default' => 1,
						),
						'dock_book_url'   => array(
							'type'        => 'url',
							'label'       => __( 'Booking link', 'itpulse' ),
							'description' => __( 'Leave blank to use the first location’s booking link, or to hide the button when there is none.', 'itpulse' ),
						),
						'dock_book_label' => array(
							'label'   => __( 'Booking button text', 'itpulse' ),
							'default' => __( 'Book', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Footer', 'itpulse' ),
					'fields' => array(
						'back_to_top' => array(
							'type'    => 'checkbox',
							'label'   => __( 'Back-to-top button', 'itpulse' ),
							'default' => 1,
						),
					),
				),
			),
		);
		return $tabs;
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( itpulse_setting( 'sticky_header' ) ) {
			$classes[] = 'itp-sticky-header';
		}
		if ( itpulse_dock_buttons() ) {
			$classes[] = 'itp-has-dock';
		}
		return $classes;
	}
);

/**
 * The action bar's buttons, or an empty list when it is off.
 *
 * @return array[] Each: label, url, icon (dashicon-like name used in CSS).
 */
function itpulse_dock_buttons() {
	if ( ! itpulse_setting( 'dock_enabled' ) ) {
		return array();
	}
	$location = itpulse_location( 1 );
	$buttons  = array();

	if ( itpulse_setting( 'dock_call', 1 ) && $location && '' !== $location['phone'] ) {
		$buttons[] = array(
			'label' => __( 'Call', 'itpulse' ),
			'url'   => itpulse_tel_link( $location['phone'] ),
			'icon'  => 'phone',
		);
	}
	if ( itpulse_setting( 'dock_directions', 1 ) && $location ) {
		$url = itpulse_location_directions_url( $location );
		if ( '' !== $url ) {
			$buttons[] = array(
				'label' => __( 'Directions', 'itpulse' ),
				'url'   => $url,
				'icon'  => 'pin',
			);
		}
	}
	$book = (string) itpulse_setting( 'dock_book_url' );
	if ( '' === $book && $location ) {
		$book = (string) $location['booking_url'];
	}
	if ( '' !== $book ) {
		$buttons[] = array(
			'label' => (string) itpulse_setting( 'dock_book_label', __( 'Book', 'itpulse' ) ),
			'url'   => $book,
			'icon'  => 'calendar',
		);
	}
	return $buttons;
}

add_action(
	'wp_footer',
	function () {
		$buttons = itpulse_dock_buttons();
		if ( $buttons ) {
			echo '<nav class="itp-dock" aria-label="' . esc_attr__( 'Quick actions', 'itpulse' ) . '">';
			foreach ( $buttons as $button ) {
				$external = 'pin' === $button['icon'] ? ' target="_blank" rel="noopener"' : '';
				printf(
					'<a class="itp-dock__btn itp-dock__btn--%1$s" href="%2$s"%3$s><span class="itp-dock__icon" aria-hidden="true"></span>%4$s</a>',
					esc_attr( $button['icon'] ),
					esc_url( $button['url'] ),
					$external, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.
					esc_html( $button['label'] )
				);
			}
			echo '</nav>';
		}

		if ( itpulse_setting( 'back_to_top', 1 ) ) {
			echo '<a class="itp-to-top" href="#" hidden aria-label="' . esc_attr__( 'Back to top', 'itpulse' ) . '"><span aria-hidden="true">↑</span></a>';
		}
	},
	5
);
