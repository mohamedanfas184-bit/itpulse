<?php
/**
 * Business details for templates and blocks.
 *
 * Rather than one custom block per detail, the values are exposed as a Block
 * Bindings source. Any paragraph, heading or button can show them:
 *
 *     <!-- wp:paragraph {"metadata":{"bindings":{"content":{
 *         "source":"itpulse/business","args":{"key":"phone"}}}}} -->
 *     <p></p>
 *     <!-- /wp:paragraph -->
 *
 * Keys: business_name, tagline, phone, phone_link, email, email_link,
 * address, copyright, and social_<network> (e.g. social_facebook).
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keys a binding may read. Only these are exposed — never arbitrary settings,
 * which include secrets such as the GitHub token.
 *
 * @return string[]
 */
function itpulse_business_keys() {
	$keys = array( 'business_name', 'tagline', 'phone', 'phone_link', 'email', 'email_link', 'address', 'copyright' );
	foreach ( array_keys( itpulse_social_networks() ) as $network ) {
		$keys[] = 'social_' . $network;
	}
	return $keys;
}

/**
 * One business detail as plain text (or a URL for the *_link and social keys).
 *
 * @param string $key See itpulse_business_keys().
 * @return string
 */
function itpulse_business_value( $key ) {
	switch ( $key ) {
		case 'business_name':
			$name = trim( (string) itpulse_setting( 'business_name' ) );
			return '' !== $name ? $name : get_bloginfo( 'name' );

		case 'phone_link':
			$digits = preg_replace( '/[^0-9+]/', '', (string) itpulse_setting( 'phone' ) );
			return '' !== $digits ? 'tel:' . $digits : '';

		case 'email_link':
			$email = (string) itpulse_setting( 'email' );
			return '' !== $email ? 'mailto:' . $email : '';

		case 'address':
			$region = trim( itpulse_setting( 'address_region' ) . ' ' . itpulse_setting( 'address_postcode' ) );
			$parts  = array(
				itpulse_setting( 'address_street' ),
				itpulse_setting( 'address_city' ),
				$region,
				itpulse_setting( 'address_country' ),
			);
			return implode( ', ', array_filter( array_map( 'trim', array_map( 'strval', $parts ) ) ) );

		case 'copyright':
			return sprintf( '© %1$s %2$s', wp_date( 'Y' ), itpulse_business_value( 'business_name' ) );

		default:
			if ( ! in_array( $key, itpulse_business_keys(), true ) ) {
				return '';
			}
			return (string) itpulse_setting( $key );
	}
}

add_action(
	'init',
	function () {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'itpulse/business',
			array(
				'label'              => __( 'ITPulse business info', 'itpulse' ),
				'get_value_callback' => function ( array $source_args ) {
					$key = isset( $source_args['key'] ) ? (string) $source_args['key'] : '';
					return itpulse_business_value( $key );
				},
			)
		);
	}
);

/*
 * A paragraph bound to any ITPulse source whose detail has not been filled in
 * would leave an empty <p> behind; drop it instead.
 */
add_filter(
	'render_block_core/paragraph',
	function ( $content, $block ) {
		$source = $block['attrs']['metadata']['bindings']['content']['source'] ?? '';
		if ( 0 === strpos( (string) $source, 'itpulse/' ) && '' === trim( wp_strip_all_tags( $content ) ) ) {
			return '';
		}
		return $content;
	},
	10,
	2
);
