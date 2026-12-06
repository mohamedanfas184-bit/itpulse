<?php
/**
 * Blocks, block styles and block-level behaviour.
 *
 * Every folder in blocks/ is a dynamic block: block.json + render.php. There
 * is no per-block editor script. A shared one (assets/js/blocks-editor.js)
 * previews each block with ServerSideRender and builds its sidebar from the
 * "itpulse.controls" list in block.json:
 *
 *     "itpulse": { "controls": [
 *         { "attr": "count", "type": "range", "label": "Posts", "min": 1, "max": 12 },
 *         { "attr": "showImage", "type": "toggle", "label": "Show image" },
 *         { "attr": "location", "type": "select", "label": "Location", "options": "locations" }
 *     ] }
 *
 * Control types: toggle, range, select, text. "options": "locations" fills a
 * select with the saved locations.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

/**
 * Editor config for each theme block, collected while registering.
 *
 * @param array|null $entry Entry to add.
 * @return array[]
 */
function itpulse_block_editor_config( $entry = null ) {
	static $config = array();
	if ( null !== $entry ) {
		$config[] = $entry;
	}
	return $config;
}

add_action(
	'init',
	function () {
		foreach ( (array) glob( ITPULSE_DIR . '/blocks/*/block.json' ) as $file ) {
			$type = register_block_type( dirname( $file ) );
			if ( ! $type ) {
				continue;
			}
			$meta = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			itpulse_block_editor_config(
				array(
					'name'     => $type->name,
					'controls' => isset( $meta['itpulse']['controls'] ) ? array_values( (array) $meta['itpulse']['controls'] ) : array(),
				)
			);
		}

		$styles = array(
			'core/details' => array( 'itp-faq' => __( 'FAQ', 'itpulse' ) ),
			'core/group'   => array(
				'itp-card'   => __( 'Card', 'itpulse' ),
				'itp-reveal' => __( 'Reveal on scroll', 'itpulse' ),
				'itp-slider' => __( 'Slider', 'itpulse' ),
			),
			'core/columns' => array( 'itp-reveal' => __( 'Reveal on scroll', 'itpulse' ) ),
			'core/gallery' => array( 'itp-slider' => __( 'Slider', 'itpulse' ) ),
			'core/image'   => array( 'itp-shadow' => __( 'Shadow', 'itpulse' ) ),
		);
		foreach ( $styles as $block => $list ) {
			foreach ( $list as $name => $label ) {
				register_block_style(
					$block,
					array(
						'name'  => $name,
						'label' => $label,
					)
				);
			}
		}
	}
);

add_action(
	'init',
	function () {
		register_block_pattern_category( 'itpulse', array( 'label' => __( 'ITPulse', 'itpulse' ) ) );
	}
);

add_filter(
	'block_categories_all',
	function ( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'itpulse',
				'title' => __( 'ITPulse', 'itpulse' ),
				'icon'  => null,
			)
		);
		return $categories;
	}
);

add_action(
	'enqueue_block_editor_assets',
	function () {
		$options = array();
		foreach ( itpulse_locations() as $i => $location ) {
			$options[] = array(
				'value' => $i + 1,
				'label' => sprintf( '%d. %s', $i + 1, '' !== $location['name'] ? $location['name'] : itpulse_location_address( $location ) ),
			);
		}
		if ( ! $options ) {
			$options[] = array(
				'value' => 1,
				'label' => __( 'Main location (add locations in Appearance → ITPulse)', 'itpulse' ),
			);
		}

		wp_enqueue_script(
			'itpulse-blocks-editor',
			ITPULSE_URI . '/assets/js/blocks-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			(string) filemtime( ITPULSE_DIR . '/assets/js/blocks-editor.js' ),
			true
		);
		wp_add_inline_script(
			'itpulse-blocks-editor',
			'window.itpulseBlocks = ' . wp_json_encode(
				array(
					'blocks'    => itpulse_block_editor_config(),
					'locations' => $options,
				)
			) . ';',
			'before'
		);
	}
);

/* -------------------------------------------------------------------------
 * Heading anchors (used by the table of contents and for deep links)
 * ---------------------------------------------------------------------- */

/**
 * The anchor for a heading's text. The TOC block uses the same function, so
 * its links always match.
 *
 * @param string $text Heading text (may contain markup).
 * @return string
 */
function itpulse_heading_anchor( $text ) {
	$slug = sanitize_title( wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) );
	return '' !== $slug ? $slug : 'section';
}

add_filter(
	'render_block_core/heading',
	function ( $content, $block ) {
		$level = (int) ( $block['attrs']['level'] ?? 2 );
		if ( $level < 2 || $level > 4 || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}
		$tags = new WP_HTML_Tag_Processor( $content );
		if ( $tags->next_tag( 'h' . $level ) && null === $tags->get_attribute( 'id' ) ) {
			$tags->set_attribute( 'id', itpulse_heading_anchor( $block['innerHTML'] ?? '' ) );
			return $tags->get_updated_html();
		}
		return $content;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * FAQ: the "FAQ" style on Details blocks also produces FAQPage data
 * ---------------------------------------------------------------------- */

/**
 * Collected FAQ questions for this page.
 *
 * @param array|null $item Question/answer pair to add.
 * @return array[]
 */
function itpulse_faq_items( $item = null ) {
	static $items = array();
	if ( null !== $item ) {
		$items[] = $item;
	}
	return $items;
}

add_filter(
	'render_block_core/details',
	function ( $content, $block ) {
		if ( false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-itp-faq' ) ) {
			return $content;
		}
		if ( preg_match( '#<summary[^>]*>(.*?)</summary>(.*)</details>#is', $content, $parts ) ) {
			$question = trim( wp_strip_all_tags( $parts[1] ) );
			$answer   = trim( wp_kses( $parts[2], array( 'p' => array(), 'br' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'a' => array( 'href' => true ), 'strong' => array(), 'em' => array() ) ) );
			if ( '' !== $question && '' !== $answer ) {
				itpulse_faq_items(
					array(
						'question' => $question,
						'answer'   => $answer,
					)
				);
			}
		}
		return $content;
	},
	10,
	2
);

add_filter(
	'itpulse_schema_graph',
	function ( $graph ) {
		$items = itpulse_faq_items();
		if ( ! $items || ! is_singular() ) {
			return $graph;
		}
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink() . '#faq',
			'mainEntity' => array_map(
				function ( $item ) {
					return array(
						'@type'          => 'Question',
						'name'           => $item['question'],
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $item['answer'],
						),
					);
				},
				$items
			),
		);
		return $graph;
	}
);

/* -------------------------------------------------------------------------
 * Helpers for the Breadcrumbs and Table of Contents blocks
 * ---------------------------------------------------------------------- */

/**
 * Headings (level 2 … $max) in a list of parsed blocks, in order.
 *
 * @param array $blocks Parsed blocks.
 * @param int   $max    Deepest level.
 * @return array[] Each: level, text, anchor.
 */
function itpulse_collect_headings( $blocks, $max ) {
	$found = array();
	foreach ( $blocks as $block ) {
		if ( 'core/heading' === ( $block['blockName'] ?? '' ) ) {
			$level = (int) ( $block['attrs']['level'] ?? 2 );
			$text  = trim( wp_strip_all_tags( (string) $block['innerHTML'] ) );
			if ( $level >= 2 && $level <= $max && '' !== $text ) {
				$found[] = array(
					'level'  => $level,
					'text'   => html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ),
					'anchor' => ! empty( $block['attrs']['anchor'] ) ? (string) $block['attrs']['anchor'] : itpulse_heading_anchor( $block['innerHTML'] ),
				);
			}
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$found = array_merge( $found, itpulse_collect_headings( $block['innerBlocks'], $max ) );
		}
	}
	return $found;
}

/**
 * The breadcrumb trail for the current request.
 *
 * @param string $home_label Label for the first crumb.
 * @return array[] Each: label, url.
 */
function itpulse_breadcrumb_trail( $home_label ) {
	$trail = array(
		array(
			'label' => '' !== $home_label ? $home_label : __( 'Home', 'itpulse' ),
			'url'   => home_url( '/' ),
		),
	);
	$add   = function ( $label, $url = '' ) use ( &$trail ) {
		$trail[] = array(
			'label' => wp_strip_all_tags( (string) $label ),
			'url'   => (string) $url,
		);
	};
	$terms = function ( $term ) use ( $add ) {
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $term->taxonomy );
			if ( $ancestor && ! is_wp_error( $ancestor ) ) {
				$add( $ancestor->name, get_term_link( $ancestor ) );
			}
		}
		$add( $term->name, get_term_link( $term ) );
	};

	// In the editor's preview there is no main query, only the post.
	$post = is_singular() ? get_queried_object() : ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? get_post() : null );

	if ( is_front_page() && ! $post ) {
		return $trail;
	}
	if ( $post instanceof WP_Post ) {
		if ( (int) get_option( 'page_on_front' ) === $post->ID ) {
			return $trail;
		}
		if ( 'post' === $post->post_type ) {
			$blog = (int) get_option( 'page_for_posts' );
			if ( $blog ) {
				$add( get_the_title( $blog ), get_permalink( $blog ) );
			}
			$categories = get_the_category( $post->ID );
			if ( $categories ) {
				$terms( $categories[0] );
			}
		} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
				$add( get_the_title( $ancestor ), get_permalink( $ancestor ) );
			}
		} else {
			$type = get_post_type_object( $post->post_type );
			if ( $type && $type->has_archive ) {
				$add( $type->labels->name, get_post_type_archive_link( $post->post_type ) );
			}
		}
		$add( get_the_title( $post ), get_permalink( $post ) );
	} elseif ( is_home() ) {
		$blog = (int) get_option( 'page_for_posts' );
		$add( $blog ? get_the_title( $blog ) : __( 'Blog', 'itpulse' ), $blog ? get_permalink( $blog ) : '' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$terms( $term );
		}
	} elseif ( is_post_type_archive() ) {
		$add( post_type_archive_title( '', false ), get_post_type_archive_link( (string) get_query_var( 'post_type' ) ) );
	} elseif ( is_author() ) {
		$add( get_the_author_meta( 'display_name', (int) get_query_var( 'author' ) ) );
	} elseif ( is_search() ) {
		/* translators: %s: search terms. */
		$add( sprintf( __( 'Search results for “%s”', 'itpulse' ), get_search_query() ) );
	} elseif ( is_404() ) {
		$add( __( 'Page not found', 'itpulse' ) );
	} elseif ( is_archive() ) {
		$add( get_the_archive_title() );
	}
	return $trail;
}
