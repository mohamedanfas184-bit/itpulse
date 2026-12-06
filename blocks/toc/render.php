<?php
/**
 * Table of Contents block. Reads the headings of the current post's blocks;
 * the heading anchors come from the same itpulse_heading_anchor().
 *
 * @package ITPulse
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$itp_post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
$itp_post    = $itp_post_id ? get_post( $itp_post_id ) : null;
if ( ! $itp_post ) {
	return;
}
$itp_max      = max( 2, min( 4, (int) ( $attributes['maxLevel'] ?? 3 ) ) );
$itp_headings = itpulse_collect_headings( parse_blocks( $itp_post->post_content ), $itp_max );
if ( count( $itp_headings ) < 2 ) {
	return;
}
$itp_title = trim( (string) ( $attributes['title'] ?? '' ) );
$itp_list  = '<ol class="itp-toc__list">';
foreach ( $itp_headings as $itp_h ) {
	$itp_list .= sprintf(
		'<li class="itp-toc__item itp-toc__item--h%1$d"><a href="#%2$s">%3$s</a></li>',
		(int) $itp_h['level'],
		esc_attr( $itp_h['anchor'] ),
		esc_html( $itp_h['text'] )
	);
}
$itp_list .= '</ol>';
?>
<nav <?php echo get_block_wrapper_attributes( array( 'class' => 'itp-toc', 'aria-label' => '' !== $itp_title ? $itp_title : __( 'Table of contents', 'itpulse' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( ! empty( $attributes['collapsible'] ) ) : ?>
		<details>
			<summary class="itp-toc__title"><?php echo esc_html( '' !== $itp_title ? $itp_title : __( 'Table of contents', 'itpulse' ) ); ?></summary>
			<?php echo $itp_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
		</details>
	<?php else : ?>
		<?php if ( '' !== $itp_title ) : ?>
			<p class="itp-toc__title"><?php echo esc_html( $itp_title ); ?></p>
		<?php endif; ?>
		<?php echo $itp_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
	<?php endif; ?>
</nav>
