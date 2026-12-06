<?php
/**
 * Locations: addresses, contact details and opening hours for each place the
 * business operates, plus an `itpulse/location` Block Bindings source.
 *
 * Binding example (location numbers start at 1):
 *     {"source":"itpulse/location","args":{"location":2,"key":"phone"}}
 * Keys: name, address, phone, phone_link, email, email_link, directions_url,
 * booking_url, hours_today.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['locations'] = array(
			'label'    => __( 'Locations', 'itpulse' ),
			'icon'     => 'location',
			'order'    => 15,
			'sections' => array(
				array(
					'title'       => __( 'Locations', 'itpulse' ),
					'description' => __( 'Add one entry per office, shop or clinic. With none added, the address on the Business tab is used as the only location. The first location is the main one.', 'itpulse' ),
					'fields'      => array(
						'locations' => array(
							'type'        => 'repeater',
							'label'       => __( 'Locations', 'itpulse' ),
							'item_label'  => __( 'New location', 'itpulse' ),
							'add_label'   => __( 'Add location', 'itpulse' ),
							'title_field' => 'name',
							'fields'      => array(
								'name'        => array(
									'label'       => __( 'Name', 'itpulse' ),
									'placeholder' => __( 'Downtown office', 'itpulse' ),
								),
								'street'      => array( 'label' => __( 'Street', 'itpulse' ) ),
								'city'        => array( 'label' => __( 'City', 'itpulse' ) ),
								'region'      => array( 'label' => __( 'State / region', 'itpulse' ) ),
								'postcode'    => array( 'label' => __( 'Postcode', 'itpulse' ) ),
								'country'     => array( 'label' => __( 'Country', 'itpulse' ) ),
								'phone'       => array(
									'type'  => 'tel',
									'label' => __( 'Phone', 'itpulse' ),
								),
								'email'       => array(
									'type'  => 'email',
									'label' => __( 'Email', 'itpulse' ),
								),
								'map_url'     => array(
									'type'        => 'url',
									'label'       => __( 'Google Maps link', 'itpulse' ),
									'description' => __( 'Optional. Used for “Get directions”; otherwise a link is built from the address.', 'itpulse' ),
								),
								'latitude'    => array(
									'label'       => __( 'Latitude', 'itpulse' ),
									'placeholder' => '40.7128',
									'sanitize'    => 'itpulse_sanitize_coordinate',
								),
								'longitude'   => array(
									'label'       => __( 'Longitude', 'itpulse' ),
									'placeholder' => '-74.0060',
									'sanitize'    => 'itpulse_sanitize_coordinate',
								),
								'booking_url' => array(
									'type'  => 'url',
									'label' => __( 'Booking link', 'itpulse' ),
								),
								'hours'       => array(
									'type'  => 'hours',
									'label' => __( 'Opening hours', 'itpulse' ),
								),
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
 * A latitude/longitude as a plain decimal string, or ''.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function itpulse_sanitize_coordinate( $value ) {
	$value = trim( str_replace( ',', '.', (string) $value ) );
	return is_numeric( $value ) && abs( (float) $value ) <= 180 ? $value : '';
}

/**
 * All locations, normalised. Falls back to the Business tab address.
 *
 * @return array[]
 */
function itpulse_locations() {
	$saved = itpulse_setting( 'locations', array() );
	$saved = is_array( $saved ) ? array_values( array_filter( $saved, 'is_array' ) ) : array();

	if ( ! $saved ) {
		$fallback = array(
			'name'     => itpulse_business_value( 'business_name' ),
			'street'   => (string) itpulse_setting( 'address_street' ),
			'city'     => (string) itpulse_setting( 'address_city' ),
			'region'   => (string) itpulse_setting( 'address_region' ),
			'postcode' => (string) itpulse_setting( 'address_postcode' ),
			'country'  => (string) itpulse_setting( 'address_country' ),
			'phone'    => (string) itpulse_setting( 'phone' ),
			'email'    => (string) itpulse_setting( 'email' ),
		);
		if ( '' === $fallback['street'] . $fallback['city'] . $fallback['phone'] ) {
			return array();
		}
		$saved = array( $fallback );
	}

	$defaults = array(
		'name'        => '',
		'street'      => '',
		'city'        => '',
		'region'      => '',
		'postcode'    => '',
		'country'     => '',
		'phone'       => '',
		'email'       => '',
		'map_url'     => '',
		'latitude'    => '',
		'longitude'   => '',
		'booking_url' => '',
		'hours'       => array(),
	);
	return array_map(
		function ( $location ) use ( $defaults ) {
			return array_merge( $defaults, $location );
		},
		$saved
	);
}

/**
 * One location by number (1 = first), or null.
 *
 * @param int $number Location number.
 * @return array|null
 */
function itpulse_location( $number = 1 ) {
	$locations = itpulse_locations();
	$index     = max( 1, (int) $number ) - 1;
	return $locations[ $index ] ?? null;
}

/**
 * A location's address on one line.
 *
 * @param array $location Location.
 * @return string
 */
function itpulse_location_address( $location ) {
	$region = trim( $location['region'] . ' ' . $location['postcode'] );
	return implode( ', ', array_filter( array_map( 'trim', array( $location['street'], $location['city'], $region, $location['country'] ) ) ) );
}

/**
 * Where "Get directions" should go.
 *
 * @param array $location Location.
 * @return string
 */
function itpulse_location_directions_url( $location ) {
	if ( '' !== $location['map_url'] ) {
		return $location['map_url'];
	}
	$address = itpulse_location_address( $location );
	return '' !== $address ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $address ) : '';
}

/**
 * A tel: link for a phone number.
 *
 * @param string $phone Phone number as typed.
 * @return string
 */
function itpulse_tel_link( $phone ) {
	$digits = preg_replace( '/[^0-9+]/', '', (string) $phone );
	return '' !== $digits ? 'tel:' . $digits : '';
}

/**
 * Format a HH:MM time in the site's time format.
 *
 * @param string $time HH:MM.
 * @return string
 */
function itpulse_format_time( $time ) {
	if ( '' === $time ) {
		return '';
	}
	$date = DateTime::createFromFormat( '!H:i', $time, new DateTimeZone( 'UTC' ) );
	return $date ? date_i18n( (string) get_option( 'time_format' ), $date->getTimestamp() ) : $time;
}

/**
 * A day's hours as text: "9:00 am – 5:00 pm", "Closed", or '' when unset.
 *
 * @param array $row Day row (open, close, closed).
 * @return string
 */
function itpulse_day_hours_text( $row ) {
	if ( ! empty( $row['closed'] ) ) {
		return __( 'Closed', 'itpulse' );
	}
	if ( empty( $row['open'] ) || empty( $row['close'] ) ) {
		return '';
	}
	return itpulse_format_time( $row['open'] ) . ' – ' . itpulse_format_time( $row['close'] );
}

/**
 * Rows for an hours table. With $group, consecutive days with the same hours
 * share a row ("Monday – Friday"). Days with nothing entered are left out.
 *
 * @param array $week  Hours keyed by day.
 * @param bool  $group Merge consecutive identical days.
 * @return array[] Each: label, text, days (list of day keys).
 */
function itpulse_hours_rows( $week, $group = true ) {
	$days = itpulse_weekdays();
	$rows = array();
	foreach ( $days as $day => $label ) {
		$text = itpulse_day_hours_text( $week[ $day ] ?? array() );
		if ( '' === $text ) {
			continue;
		}
		$last = count( $rows ) - 1;
		if ( $group && $last >= 0 && $rows[ $last ]['text'] === $text && itpulse_next_day( end( $rows[ $last ]['days'] ) ) === $day ) {
			$rows[ $last ]['days'][] = $day;
			continue;
		}
		$rows[] = array(
			'text' => $text,
			'days' => array( $day ),
		);
	}
	foreach ( $rows as $i => $row ) {
		$first           = $days[ $row['days'][0] ];
		$final           = $days[ end( $row['days'] ) ];
		$rows[ $i ]['label'] = 1 === count( $row['days'] ) ? $first : $first . ' – ' . $final;
	}
	return $rows;
}

/**
 * The day after a given day key.
 *
 * @param string $day Day key.
 * @return string
 */
function itpulse_next_day( $day ) {
	$keys = array_keys( itpulse_weekdays() );
	$pos  = array_search( $day, $keys, true );
	return false === $pos ? '' : $keys[ ( $pos + 1 ) % 7 ];
}

/**
 * One value of a location for bindings and blocks.
 *
 * @param int    $number Location number.
 * @param string $key    See the file header.
 * @return string
 */
function itpulse_location_value( $number, $key ) {
	$location = itpulse_location( $number );
	if ( ! $location ) {
		return '';
	}
	switch ( $key ) {
		case 'address':
			return itpulse_location_address( $location );
		case 'phone_link':
			return itpulse_tel_link( $location['phone'] );
		case 'email_link':
			return '' !== $location['email'] ? 'mailto:' . $location['email'] : '';
		case 'directions_url':
			return itpulse_location_directions_url( $location );
		case 'hours_today':
			return itpulse_day_hours_text( $location['hours'][ wp_date( 'l' ) ] ?? array() );
		case 'name':
		case 'phone':
		case 'email':
		case 'booking_url':
			return (string) $location[ $key ];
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
			'itpulse/location',
			array(
				'label'              => __( 'ITPulse location', 'itpulse' ),
				'get_value_callback' => function ( array $source_args ) {
					return itpulse_location_value( (int) ( $source_args['location'] ?? 1 ), (string) ( $source_args['key'] ?? '' ) );
				},
			)
		);
	}
);
