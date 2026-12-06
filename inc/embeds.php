<?php
/**
 * Lightweight YouTube and Vimeo embeds.
 *
 * Core Embed blocks for YouTube and Vimeo render as a thumbnail with a play
 * button; the real player (privacy-enhanced where available) is inserted by
 * assets/js/front.js when the visitor clicks. Controlled by
 * Performance → "Lightweight YouTube and Vimeo embeds".
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

/**
 * The player URL for a YouTube or Vimeo address, or '' for anything else.
 *
 * @param string $url Video page URL.
 * @return string
 */
function itpulse_video_player_url( $url ) {
	$url = (string) $url;
	if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		$start = preg_match( '~[?&](?:t|start)=(\d+)~', $url, $t ) ? '&start=' . (int) $t[1] : '';
		return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0' . $start;
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)(?:/([a-f0-9]+))?~i', $url, $m ) ) {
		$hash = ! empty( $m[2] ) ? '&h=' . $m[2] : '';
		return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' . $hash;
	}
	return '';
}

/**
 * Title and thumbnail for a video from its oEmbed data, cached for a week.
 *
 * @param string $url Video page URL.
 * @return array{title:string, thumbnail:string}
 */
function itpulse_video_meta( $url ) {
	$key  = 'itpulse_video_' . md5( $url );
	$meta = get_transient( $key );
	if ( is_array( $meta ) ) {
		return $meta;
	}
	$meta = array(
		'title'     => '',
		'thumbnail' => '',
	);
	$data = _wp_oembed_get_object()->get_data( $url, array( 'width' => 1280 ) );
	if ( is_object( $data ) ) {
		$meta['title']     = isset( $data->title ) ? (string) $data->title : '';
		$meta['thumbnail'] = isset( $data->thumbnail_url ) ? (string) $data->thumbnail_url : '';
	}
	// YouTube's oEmbed thumbnail is small; its high-quality one always exists.
	if ( preg_match( '~youtube-nocookie\.com/embed/([A-Za-z0-9_-]{11})~', itpulse_video_player_url( $url ), $m ) ) {
		$meta['thumbnail'] = 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
	}
	set_transient( $key, $meta, $data ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );
	return $meta;
}

add_filter(
	'render_block_core/embed',
	function ( $content, $block ) {
		if ( is_admin() || wp_is_json_request() || is_feed() || ! itpulse_setting( 'perf_lite_embeds', 1 ) ) {
			return $content;
		}
		$url    = (string) ( $block['attrs']['url'] ?? '' );
		$player = itpulse_video_player_url( $url );
		if ( '' === $player ) {
			return $content;
		}
		$meta  = itpulse_video_meta( $url );
		$title = '' !== $meta['title'] ? $meta['title'] : __( 'Video', 'itpulse' );

		$button = sprintf(
			'<button type="button" class="itp-lite-embed__play" data-src="%1$s" data-title="%2$s" aria-label="%3$s"%4$s><span class="itp-lite-embed__icon" aria-hidden="true"></span></button>',
			esc_url( $player ),
			esc_attr( $title ),
			/* translators: %s: video title. */
			esc_attr( sprintf( __( 'Play video: %s', 'itpulse' ), $title ) ),
			'' !== $meta['thumbnail'] ? ' style="background-image:url(\'' . esc_url( $meta['thumbnail'] ) . '\')"' : ''
		);

		$replaced = preg_replace( '~(<div class="wp-block-embed__wrapper">).*?(</div>)~s', '$1' . str_replace( '$', '\$', $button ) . '$2', $content, 1, $count );
		if ( ! $count || null === $replaced ) {
			return $content;
		}
		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$tags = new WP_HTML_Tag_Processor( $replaced );
			if ( $tags->next_tag( 'figure' ) ) {
				$tags->add_class( 'itp-lite-embed' );
				$replaced = $tags->get_updated_html();
			}
		}
		return $replaced;
	},
	10,
	2
);
