<?php
/**
 * Breadcrumbs block.
 *
 * @package ITPulse
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$itp_trail = itpulse_breadcrumb_trail( (string) ( $attributes['homeLabel'] ?? __( 'Home', 'itpulse' ) ) );
if ( count( $itp_trail ) < 2 ) {
	return;
}

// Structured data always describes the full trail.
itpulse_schema_add(
	array(
		'@type'           => 'BreadcrumbList',
		'itemListElement' => array_map(
			function ( $crumb, $i ) {
				return array_filter(
					array(
						'@type'    => 'ListItem',
						'position' => $i + 1,
						'name'     => $crumb['label'],
						'item'     => $crumb['url'],
					)
				);
			},
			$itp_trail,
			array_keys( $itp_trail )
		),
	)
);

if ( empty( $attributes['showCurrent'] ) ) {
	array_pop( $itp_trail );
}
$itp_last = count( $itp_trail ) - 1;
?>
<nav <?php echo get_block_wrapper_attributes( array( 'class' => 'itp-breadcrumbs', 'aria-label' => __( 'Breadcrumb', 'itpulse' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<ol>
		<?php foreach ( $itp_trail as $itp_i => $itp_crumb ) : ?>
			<li>
				<?php if ( $itp_i === $itp_last && ! empty( $attributes['showCurrent'] ) ) : ?>
					<span aria-current="page"><?php echo esc_html( $itp_crumb['label'] ); ?></span>
				<?php else : ?>
					<a href="<?php echo esc_url( $itp_crumb['url'] ); ?>"><?php echo esc_html( $itp_crumb['label'] ); ?></a>
				<?php endif; ?>
				<?php if ( $itp_i !== $itp_last ) : ?>
					<span class="itp-breadcrumbs__sep" aria-hidden="true"><?php echo esc_html( (string) ( $attributes['separator'] ?? '›' ) ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
