<?php
/**
 * Location Map block. Uses Google's key-less embed. With click-to-load, the
 * iframe markup sits in a <template> until the visitor asks for it, so no
 * Google request is made on page load.
 *
 * @package ITPulse
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$itp_loc = itpulse_location( (int) ( $attributes['location'] ?? 1 ) );
if ( ! $itp_loc ) {
	return;
}
$itp_query = ( '' !== $itp_loc['latitude'] && '' !== $itp_loc['longitude'] )
	? $itp_loc['latitude'] . ',' . $itp_loc['longitude']
	: itpulse_location_address( $itp_loc );
if ( '' === $itp_query ) {
	return;
}
$itp_height = max( 200, min( 800, (int) ( $attributes['height'] ?? 380 ) ) );
$itp_src    = add_query_arg(
	array(
		'q'      => rawurlencode( $itp_query ),
		'z'      => max( 3, min( 20, (int) ( $attributes['zoom'] ?? 15 ) ) ),
		'output' => 'embed',
	),
	'https://maps.google.com/maps'
);
$itp_title  = sprintf( /* translators: %s: location name or address. */ __( 'Map of %s', 'itpulse' ), '' !== $itp_loc['name'] ? $itp_loc['name'] : itpulse_location_address( $itp_loc ) );
$itp_iframe = sprintf(
	'<iframe src="%1$s" title="%2$s" width="100%%" height="%3$d" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>',
	esc_url( $itp_src ),
	esc_attr( $itp_title ),
	$itp_height
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'itp-map', 'style' => 'min-height:' . $itp_height . 'px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( ! empty( $attributes['clickToLoad'] ) ) : ?>
		<button type="button" class="itp-map__load" style="height:<?php echo (int) $itp_height; ?>px">
			<span class="itp-map__pin" aria-hidden="true"></span>
			<span class="itp-map__label"><?php esc_html_e( 'Show map', 'itpulse' ); ?></span>
			<span class="itp-map__address"><?php echo esc_html( itpulse_location_address( $itp_loc ) ); ?></span>
		</button>
		<template class="itp-map__template"><?php echo $itp_iframe; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></template>
	<?php else : ?>
		<?php echo $itp_iframe; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
	<?php endif; ?>
</div>
