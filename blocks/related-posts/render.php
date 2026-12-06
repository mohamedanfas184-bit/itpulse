<?php
/**
 * Related Posts block.
 *
 * @package ITPulse
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$itp_post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! $itp_post_id ) {
	return;
}
$itp_count = (int) ( $attributes['count'] ?? 0 );
$itp_count = $itp_count > 0 ? $itp_count : (int) itpulse_setting( 'related_count', 3 );
$itp_posts = itpulse_related_posts( $itp_post_id, max( 1, min( 12, $itp_count ) ) );
if ( ! $itp_posts ) {
	return;
}
$itp_title = trim( (string) ( $attributes['title'] ?? '' ) );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'itp-related' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( '' !== $itp_title ) : ?>
		<h2 class="itp-related__title"><?php echo esc_html( $itp_title ); ?></h2>
	<?php endif; ?>
	<ul class="itp-related__list">
		<?php foreach ( $itp_posts as $itp_post ) : ?>
			<li class="itp-related__item">
				<?php if ( ! empty( $attributes['showImage'] ) && has_post_thumbnail( $itp_post ) ) : ?>
					<a class="itp-related__image" href="<?php echo esc_url( get_permalink( $itp_post ) ); ?>" tabindex="-1" aria-hidden="true">
						<?php echo get_the_post_thumbnail( $itp_post, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
					</a>
				<?php endif; ?>
				<h3 class="itp-related__name"><a href="<?php echo esc_url( get_permalink( $itp_post ) ); ?>"><?php echo esc_html( get_the_title( $itp_post ) ); ?></a></h3>
				<?php if ( ! empty( $attributes['showDate'] ) ) : ?>
					<time class="itp-related__date" datetime="<?php echo esc_attr( get_the_date( 'c', $itp_post ) ); ?>"><?php echo esc_html( get_the_date( '', $itp_post ) ); ?></time>
				<?php endif; ?>
				<?php if ( ! empty( $attributes['showExcerpt'] ) ) : ?>
					<p class="itp-related__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $itp_post ), 22 ) ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
