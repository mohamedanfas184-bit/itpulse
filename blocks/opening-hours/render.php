<?php
/**
 * Opening Hours block.
 *
 * @package ITPulse
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$itp_location = itpulse_location( (int) ( $attributes['location'] ?? 1 ) );
$itp_rows     = $itp_location ? itpulse_hours_rows( (array) $itp_location['hours'], ! empty( $attributes['group'] ) ) : array();
if ( ! $itp_rows ) {
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'itp-hours-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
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
</div>
