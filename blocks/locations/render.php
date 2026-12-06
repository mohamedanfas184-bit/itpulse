<?php
/**
 * Locations block.
 *
 * @package ITPulse
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$itp_all  = itpulse_locations();
$itp_only = (int) ( $attributes['location'] ?? 0 );
$itp_list = $itp_only > 0 ? array_slice( $itp_all, $itp_only - 1, 1 ) : $itp_all;
if ( ! $itp_list ) {
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'itp-locations' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php
	foreach ( $itp_list as $itp_loc ) :
		$itp_address    = itpulse_location_address( $itp_loc );
		$itp_directions = itpulse_location_directions_url( $itp_loc );
		$itp_rows       = ! empty( $attributes['showHours'] ) ? itpulse_hours_rows( (array) $itp_loc['hours'] ) : array();
		?>
		<article class="itp-location">
			<?php if ( '' !== $itp_loc['name'] ) : ?>
				<h3 class="itp-location__name"><?php echo esc_html( $itp_loc['name'] ); ?></h3>
			<?php endif; ?>
			<?php if ( '' !== $itp_address ) : ?>
				<p class="itp-location__address"><?php echo esc_html( $itp_address ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $itp_loc['phone'] ) : ?>
				<p class="itp-location__phone"><a href="<?php echo esc_url( itpulse_tel_link( $itp_loc['phone'] ) ); ?>"><?php echo esc_html( $itp_loc['phone'] ); ?></a></p>
			<?php endif; ?>
			<?php if ( '' !== $itp_loc['email'] ) : ?>
				<p class="itp-location__email"><a href="<?php echo esc_url( 'mailto:' . $itp_loc['email'] ); ?>"><?php echo esc_html( $itp_loc['email'] ); ?></a></p>
			<?php endif; ?>
			<?php if ( $itp_rows ) : ?>
				<table class="itp-hours-table">
					<tbody>
						<?php foreach ( $itp_rows as $itp_row ) : ?>
							<tr data-days="<?php echo esc_attr( implode( ' ', $itp_row['days'] ) ); ?>">
								<th scope="row"><?php echo esc_html( $itp_row['label'] ); ?></th>
								<td><?php echo esc_html( $itp_row['text'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<?php if ( ! empty( $attributes['showButtons'] ) && ( '' !== $itp_directions || '' !== $itp_loc['booking_url'] ) ) : ?>
				<div class="wp-block-buttons itp-location__buttons">
					<?php if ( '' !== $itp_loc['booking_url'] ) : ?>
						<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $itp_loc['booking_url'] ); ?>"><?php esc_html_e( 'Book now', 'itpulse' ); ?></a></div>
					<?php endif; ?>
					<?php if ( '' !== $itp_directions ) : ?>
						<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $itp_directions ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get directions', 'itpulse' ); ?></a></div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
</div>
