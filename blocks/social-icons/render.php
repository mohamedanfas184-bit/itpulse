<?php
/**
 * Business Social Icons block: builds core Social Links markup from the
 * saved profiles, so core supplies the icons and their styles.
 *
 * @package ITPulse
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$itp_links = '';
foreach ( array_keys( itpulse_social_networks() ) as $itp_network ) {
	$itp_url = (string) itpulse_setting( 'social_' . $itp_network );
	if ( '' !== $itp_url ) {
		$itp_links .= '<!-- wp:social-link ' . wp_json_encode(
			array(
				'url'     => esc_url_raw( $itp_url ),
				'service' => $itp_network,
			)
		) . ' /-->';
	}
}
if ( '' === $itp_links ) {
	return;
}
$itp_size  = in_array( $attributes['size'] ?? '', array( 'has-small-icon-size', 'has-normal-icon-size', 'has-large-icon-size', 'has-huge-icon-size' ), true ) ? $attributes['size'] : 'has-normal-icon-size';
$itp_look  = in_array( $attributes['look'] ?? '', array( 'is-style-logos-only', 'is-style-pill-shape' ), true ) ? $attributes['look'] : '';
$itp_class = trim( 'wp-block-social-links ' . $itp_size . ' ' . $itp_look );
$itp_attrs = array(
	'openInNewTab' => true,
	'size'         => $itp_size,
	'className'    => $itp_look,
);
$itp_html  = do_blocks( '<!-- wp:social-links ' . wp_json_encode( $itp_attrs ) . ' --><ul class="' . esc_attr( $itp_class ) . '">' . $itp_links . '</ul><!-- /wp:social-links -->' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'itp-social' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo $itp_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core block output. ?></div>
