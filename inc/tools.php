<?php
/**
 * Appearance → ITPulse Tools: Bulk pages, Find in site, Site audit, PageSpeed.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

define( 'ITPULSE_TOOLS_PAGE', 'itpulse-tools' );

/**
 * The tools, slug → label and icon.
 *
 * @return array<string, array{label:string, icon:string}>
 */
function itpulse_tools() {
	return array(
		'bulk'      => array(
			'label' => __( 'Bulk pages', 'itpulse' ),
			'icon'  => 'admin-page',
		),
		'find'      => array(
			'label' => __( 'Find in site', 'itpulse' ),
			'icon'  => 'search',
		),
		'audit'     => array(
			'label' => __( 'Site audit', 'itpulse' ),
			'icon'  => 'yes-alt',
		),
		'pagespeed' => array(
			'label' => __( 'PageSpeed', 'itpulse' ),
			'icon'  => 'performance',
		),
	);
}

/**
 * URL of a tool.
 *
 * @param string $tool Tool slug.
 * @param array  $args Extra query args.
 * @return string
 */
function itpulse_tool_url( $tool, $args = array() ) {
	return add_query_arg(
		array_merge(
			array(
				'page' => ITPULSE_TOOLS_PAGE,
				'tool' => $tool,
			),
			$args
		),
		admin_url( 'themes.php' )
	);
}

add_action(
	'admin_menu',
	function () {
		$hook = add_theme_page( __( 'ITPulse Tools', 'itpulse' ), __( 'ITPulse Tools', 'itpulse' ), 'edit_pages', ITPULSE_TOOLS_PAGE, 'itpulse_render_tools_page' );
		add_action( 'load-' . $hook, 'itpulse_handle_bulk_pages' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'appearance_page_' . ITPULSE_TOOLS_PAGE === $hook ) {
			wp_enqueue_style( 'itpulse-admin', ITPULSE_URI . '/assets/css/admin.css', array( 'dashicons' ), (string) filemtime( ITPULSE_DIR . '/assets/css/admin.css' ) );
		}
	}
);

/* PageSpeed API key lives with the other performance settings. */
add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		if ( isset( $tabs['performance'] ) ) {
			$tabs['performance']['sections'][] = array(
				'title'       => __( 'PageSpeed tool', 'itpulse' ),
				'description' => sprintf(
					/* translators: %s: link to the PageSpeed tool. */
					__( 'Test pages from <a href="%s">ITPulse Tools → PageSpeed</a>.', 'itpulse' ),
					esc_url( itpulse_tool_url( 'pagespeed' ) )
				),
				'fields'      => array(
					'psi_key' => array(
						'type'        => 'password',
						'label'       => __( 'Google API key (optional)', 'itpulse' ),
						'description' => __( 'Without a key Google allows only a few tests a day from one server. Create one in Google Cloud with the PageSpeed Insights API enabled.', 'itpulse' ),
					),
				),
			);
		}
		return $tabs;
	},
	20
);

/**
 * Render the tools page.
 */
function itpulse_render_tools_page() {
	$tools = itpulse_tools();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
	$tool = isset( $_GET['tool'] ) ? sanitize_key( wp_unslash( $_GET['tool'] ) ) : 'bulk';
	if ( ! isset( $tools[ $tool ] ) ) {
		$tool = 'bulk';
	}
	?>
	<div class="wrap itp-wrap">
		<header class="itp-header">
			<span class="itp-header__mark dashicons dashicons-admin-tools" aria-hidden="true"></span>
			<div>
				<h1 class="itp-header__title"><?php esc_html_e( 'ITPulse Tools', 'itpulse' ); ?></h1>
				<p class="itp-header__meta"><?php esc_html_e( 'Site-wide helpers', 'itpulse' ); ?></p>
			</div>
		</header>
		<nav class="itp-tabs" aria-label="<?php esc_attr_e( 'Tools', 'itpulse' ); ?>">
			<?php foreach ( $tools as $slug => $info ) : ?>
				<a class="itp-tab<?php echo $slug === $tool ? ' is-active' : ''; ?>" href="<?php echo esc_url( itpulse_tool_url( $slug ) ); ?>" <?php echo $slug === $tool ? 'aria-current="page"' : ''; ?>>
					<span class="dashicons dashicons-<?php echo esc_attr( $info['icon'] ); ?>" aria-hidden="true"></span>
					<span><?php echo esc_html( $info['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php call_user_func( 'itpulse_render_tool_' . $tool ); ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Bulk pages
 * ---------------------------------------------------------------------- */

/**
 * Parse an indented outline into rows of depth + title.
 *
 * @param string $outline One title per line; two spaces, a tab or "-" per level.
 * @return array[] Each: depth, title.
 */
function itpulse_parse_outline( $outline ) {
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $outline ) as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		// Depth = pairs of leading spaces + number of leading dashes.
		preg_match( '/^( *)(-*)\s*(.*)$/', str_replace( "\t", '  ', $line ), $m );
		$depth = intdiv( strlen( $m[1] ), 2 ) + strlen( $m[2] );
		$title = trim( $m[3] );
		if ( '' !== $title ) {
			$rows[] = array(
				'depth' => $depth,
				'title' => $title,
			);
		}
	}
	return $rows;
}

/**
 * Create the pages (runs on load, before output, then redirects).
 */
function itpulse_handle_bulk_pages() {
	if ( empty( $_POST['itpulse_bulk_nonce'] ) ) {
		return;
	}
	check_admin_referer( 'itpulse_bulk_pages', 'itpulse_bulk_nonce' );
	if ( ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'You are not allowed to create pages.', 'itpulse' ), 403 );
	}

	$rows     = array_slice( itpulse_parse_outline( wp_unslash( $_POST['outline'] ?? '' ) ), 0, 200 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each title is sanitised below.
	$status   = 'publish' === ( $_POST['status'] ?? '' ) ? 'publish' : 'draft';
	$template = 'page-no-title' === ( $_POST['template'] ?? '' ) ? 'page-no-title' : '';
	$parents  = array( 0 => (int) ( $_POST['parent'] ?? 0 ) );
	$report   = array();

	foreach ( $rows as $row ) {
		$title  = sanitize_text_field( $row['title'] );
		$depth  = min( $row['depth'], count( $parents ) - 1 );
		$parent = $parents[ $depth ];

		$existing = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'title'          => $title,
				'post_parent'    => $parent,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $existing ) {
			$id       = (int) $existing[0];
			$report[] = array( 'skipped', $id, $title );
		} else {
			$id = wp_insert_post(
				array(
					'post_type'     => 'page',
					'post_title'    => $title,
					'post_status'   => $status,
					'post_parent'   => $parent,
					'page_template' => $template,
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				$report[] = array( 'error', 0, $title . ': ' . $id->get_error_message() );
				continue;
			}
			$report[] = array( 'created', (int) $id, $title );
		}
		// This page is the parent for anything one level deeper.
		$parents                 = array_slice( $parents, 0, $depth + 1, true );
		$parents[ $depth + 1 ]   = (int) $id;
	}

	set_transient( 'itpulse_bulk_report_' . get_current_user_id(), $report, 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( itpulse_tool_url( 'bulk', array( 'done' => 1 ) ) );
	exit;
}

/**
 * Bulk pages tool.
 */
function itpulse_render_tool_bulk() {
	$report = get_transient( 'itpulse_bulk_report_' . get_current_user_id() );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	if ( is_array( $report ) && ! empty( $_GET['done'] ) ) {
		delete_transient( 'itpulse_bulk_report_' . get_current_user_id() );
		$labels = array(
			'created' => __( 'Created', 'itpulse' ),
			'skipped' => __( 'Already existed', 'itpulse' ),
			'error'   => __( 'Failed', 'itpulse' ),
		);
		?>
		<section class="itp-card">
			<h2 class="itp-card__title"><?php esc_html_e( 'Result', 'itpulse' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<?php foreach ( $report as $item ) : ?>
						<tr>
							<td><span class="itp-badge itp-badge--<?php echo esc_attr( $item[0] ); ?>"><?php echo esc_html( $labels[ $item[0] ] ); ?></span></td>
							<td>
								<?php if ( $item[1] ) : ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( $item[1] ) ); ?>"><?php echo esc_html( $item[2] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $item[2] ); ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<?php
	}
	?>
	<section class="itp-card">
		<h2 class="itp-card__title"><?php esc_html_e( 'Create many pages at once', 'itpulse' ); ?></h2>
		<p class="itp-card__intro"><?php esc_html_e( 'One title per line. Indent with two spaces (or start with “-”) to make a page a child of the line above. Pages that already exist under the same parent are skipped, so running it twice is safe.', 'itpulse' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'itpulse_bulk_pages', 'itpulse_bulk_nonce' ); ?>
			<div class="itp-field">
				<div class="itp-field__label"><label for="itp-outline"><?php esc_html_e( 'Pages', 'itpulse' ); ?></label></div>
				<div class="itp-field__control">
					<textarea id="itp-outline" name="outline" rows="12" class="itp-code" required placeholder="<?php echo esc_attr( "About\n  Our team\n  Careers\nServices\n  Consulting\n  Support\nContact" ); ?>"></textarea>
				</div>
			</div>
			<div class="itp-field">
				<div class="itp-field__label"><label for="itp-parent"><?php esc_html_e( 'Put them under', 'itpulse' ); ?></label></div>
				<div class="itp-field__control">
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 'parent',
							'id'                => 'itp-parent',
							'show_option_none'  => __( '(top level)', 'itpulse' ),
							'option_none_value' => 0,
							'post_status'       => array( 'publish', 'draft' ),
						)
					);
					?>
				</div>
			</div>
			<div class="itp-field">
				<div class="itp-field__label"><label for="itp-status"><?php esc_html_e( 'Status', 'itpulse' ); ?></label></div>
				<div class="itp-field__control">
					<select id="itp-status" name="status">
						<option value="draft"><?php esc_html_e( 'Draft', 'itpulse' ); ?></option>
						<option value="publish"><?php esc_html_e( 'Published', 'itpulse' ); ?></option>
					</select>
				</div>
			</div>
			<div class="itp-field">
				<div class="itp-field__label"><label for="itp-template"><?php esc_html_e( 'Template', 'itpulse' ); ?></label></div>
				<div class="itp-field__control">
					<select id="itp-template" name="template">
						<option value=""><?php esc_html_e( 'Default page', 'itpulse' ); ?></option>
						<option value="page-no-title"><?php esc_html_e( 'Blank canvas (no title)', 'itpulse' ); ?></option>
					</select>
				</div>
			</div>
			<p><button type="submit" class="button itp-btn itp-btn--filled"><?php esc_html_e( 'Create pages', 'itpulse' ); ?></button></p>
		</form>
	</section>
	<?php
}

/* -------------------------------------------------------------------------
 * Find in site
 * ---------------------------------------------------------------------- */

/**
 * Find in site tool: searches titles and content of every post type,
 * including templates, template parts, patterns and menus.
 */
function itpulse_render_tool_find() {
	global $wpdb;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search.
	$term = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : '';
	?>
	<section class="itp-card">
		<h2 class="itp-card__title"><?php esc_html_e( 'Find text anywhere', 'itpulse' ); ?></h2>
		<p class="itp-card__intro"><?php esc_html_e( 'Searches pages, posts, templates, template parts, patterns and menus, including drafts, for a word, phone number, link or piece of HTML.', 'itpulse' ); ?></p>
		<form method="get" class="itp-inline-form">
			<input type="hidden" name="page" value="<?php echo esc_attr( ITPULSE_TOOLS_PAGE ); ?>" />
			<input type="hidden" name="tool" value="find" />
			<label class="screen-reader-text" for="itp-q"><?php esc_html_e( 'Search for', 'itpulse' ); ?></label>
			<input type="search" id="itp-q" name="q" value="<?php echo esc_attr( $term ); ?>" minlength="2" required placeholder="<?php esc_attr_e( 'e.g. old phone number', 'itpulse' ); ?>" />
			<button type="submit" class="button itp-btn itp-btn--filled"><?php esc_html_e( 'Search', 'itpulse' ); ?></button>
		</form>
	</section>
	<?php
	if ( strlen( $term ) < 2 ) {
		return;
	}
	$like = '%' . $wpdb->esc_like( $term ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- an admin-only, on-demand search no API offers.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_title, post_type, post_status, post_content FROM {$wpdb->posts}
			WHERE post_type NOT IN ('revision','customize_changeset','oembed_cache','user_request')
			AND post_status NOT IN ('auto-draft','trash','inherit')
			AND ( post_content LIKE %s OR post_title LIKE %s )
			ORDER BY post_type, post_title LIMIT 300",
			$like,
			$like
		)
	);
	?>
	<section class="itp-card">
		<h2 class="itp-card__title">
			<?php
			/* translators: 1: number of results, 2: search term. */
			echo esc_html( sprintf( _n( '%1$d result for “%2$s”', '%1$d results for “%2$s”', count( $rows ), 'itpulse' ), count( $rows ), $term ) );
			?>
		</h2>
		<?php if ( $rows ) : ?>
			<table class="widefat striped itp-results">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Where', 'itpulse' ); ?></th>
						<th><?php esc_html_e( 'Type', 'itpulse' ); ?></th>
						<th><?php esc_html_e( 'Matches', 'itpulse' ); ?></th>
						<th><?php esc_html_e( 'Context', 'itpulse' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $rows as $row ) :
						$type  = get_post_type_object( $row->post_type );
						$count = substr_count( strtolower( $row->post_content . ' ' . $row->post_title ), strtolower( $term ) );
						$pos   = stripos( $row->post_content, $term );
						$start = false === $pos ? 0 : max( 0, $pos - 70 );
						$snip  = false === $pos ? '' : substr( $row->post_content, $start, strlen( $term ) + 140 );
						$edit  = itpulse_edit_link( $row );
						?>
						<tr>
							<td>
								<?php if ( $edit ) : ?>
									<a href="<?php echo esc_url( $edit ); ?>"><strong><?php echo esc_html( '' !== $row->post_title ? $row->post_title : __( '(no title)', 'itpulse' ) ); ?></strong></a>
								<?php else : ?>
									<strong><?php echo esc_html( $row->post_title ); ?></strong>
								<?php endif; ?>
								<?php if ( 'publish' !== $row->post_status ) : ?>
									<span class="itp-badge"><?php echo esc_html( $row->post_status ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $type ? $type->labels->singular_name : $row->post_type ); ?></td>
							<td><?php echo (int) $count; ?></td>
							<td><code class="itp-snippet"><?php echo itpulse_highlight( $snip, $term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Where to edit a post of any type, including Site Editor entities.
 *
 * @param object $row Row with ID and post_type.
 * @return string
 */
function itpulse_edit_link( $row ) {
	if ( in_array( $row->post_type, array( 'wp_template', 'wp_template_part' ), true ) ) {
		$post = get_post( $row->ID );
		$tpl  = $post ? ( 'wp_template' === $row->post_type ? get_block_template( get_stylesheet() . '//' . $post->post_name ) : get_block_template( get_stylesheet() . '//' . $post->post_name, 'wp_template_part' ) ) : null;
		return $tpl ? admin_url( 'site-editor.php?p=' . rawurlencode( '/' . $row->post_type . '/' . $tpl->id ) . '&canvas=edit' ) : '';
	}
	if ( 'wp_navigation' === $row->post_type ) {
		return admin_url( 'site-editor.php?p=' . rawurlencode( '/wp_navigation/' . $row->ID ) . '&canvas=edit' );
	}
	return (string) get_edit_post_link( $row->ID, 'raw' );
}

/**
 * Escape text and wrap each occurrence of a term in <mark>.
 *
 * @param string $text Text.
 * @param string $term Term.
 * @return string Safe HTML.
 */
function itpulse_highlight( $text, $term ) {
	$parts = preg_split( '/(' . preg_quote( $term, '/' ) . ')/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$out   = '';
	foreach ( (array) $parts as $i => $part ) {
		$out .= $i % 2 ? '<mark>' . esc_html( $part ) . '</mark>' : esc_html( $part );
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * Site audit
 * ---------------------------------------------------------------------- */

/**
 * Run all checks.
 *
 * @return array{site: array[], pages: array[], media: int[]}
 */
function itpulse_run_audit() {
	$site = array();
	$add  = function ( $level, $text, $link = '' ) use ( &$site ) {
		$site[] = compact( 'level', 'text', 'link' );
	};

	if ( ! get_option( 'blog_public' ) ) {
		$add( 'error', __( 'Search engines are asked not to index this site.', 'itpulse' ), admin_url( 'options-reading.php' ) );
	}
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		$add( 'warning', __( 'Permalinks are plain (?p=123). Readable URLs rank and share better.', 'itpulse' ), admin_url( 'options-permalink.php' ) );
	}
	if ( ! get_option( 'site_icon' ) ) {
		$add( 'notice', __( 'No site icon (favicon) is set.', 'itpulse' ), admin_url( 'options-general.php' ) );
	}
	if ( ! (int) get_option( 'wp_page_for_privacy_policy' ) ) {
		$add( 'warning', __( 'No privacy policy page is set. The “Privacy policy” pattern is a starting point.', 'itpulse' ), admin_url( 'options-privacy.php' ) );
	}
	if ( ! itpulse_locations() ) {
		$add( 'warning', __( 'No address or phone number is entered, so contact blocks and structured data are empty.', 'itpulse' ), itpulse_settings_url( 'business' ) );
	}
	if ( '' === (string) itpulse_setting( 'ga4_id' ) . (string) itpulse_setting( 'gtm_id' ) ) {
		$add( 'notice', __( 'No analytics is connected.', 'itpulse' ), itpulse_settings_url( 'integrations' ) );
	}
	if ( '' === (string) itpulse_setting( 'verify_google' ) ) {
		$add( 'notice', __( 'Google Search Console is not verified through the theme (ignore this if you verified another way).', 'itpulse' ), itpulse_settings_url( 'seo' ) );
	}

	$posts = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => 400,
			'orderby'        => 'modified',
		)
	);
	$home  = home_url( '/' );
	$pages = array();
	foreach ( $posts as $post ) {
		$issues  = array();
		$content = (string) apply_filters( 'itpulse_audit_content', do_blocks( $post->post_content ), $post );

		if ( ! itpulse_seo_plugin_active() && '' === (string) get_post_meta( $post->ID, '_itpulse_description', true ) ) {
			$issues[] = array( 'notice', __( 'No meta description', 'itpulse' ) );
		}
		if ( preg_match( '/<h1[\s>]/i', $content ) ) {
			$issues[] = array( 'warning', __( 'Heading 1 inside the content (the template already shows the title as H1)', 'itpulse' ) );
		}
		preg_match_all( '/<h([2-6])[\s>]/i', $content, $levels );
		$prev = 1;
		foreach ( array_map( 'intval', $levels[1] ) as $level ) {
			if ( $level > $prev + 1 ) {
				/* translators: 1: heading level, 2: previous level. */
				$issues[] = array( 'notice', sprintf( __( 'Heading levels skip from H%2$d to H%1$d', 'itpulse' ), $level, $prev ) );
				break;
			}
			$prev = $level;
		}
		preg_match_all( '/<img\b[^>]*>/i', $content, $images );
		$no_alt = 0;
		foreach ( $images[0] as $img ) {
			if ( ! preg_match( '/\balt\s*=\s*["\'][^"\']+["\']/i', $img ) ) {
				++$no_alt;
			}
		}
		if ( $no_alt ) {
			/* translators: %d: number of images. */
			$issues[] = array( 'warning', sprintf( _n( '%d image without alt text', '%d images without alt text', $no_alt, 'itpulse' ), $no_alt ) );
		}
		$words = itpulse_word_count( $post );
		if ( $words < 250 ) {
			/* translators: %d: number of words. */
			$issues[] = array( 'notice', sprintf( __( 'Thin content: %d words', 'itpulse' ), $words ) );
		}
		preg_match_all( '/href\s*=\s*["\']([^"\'#]+)/i', $content, $links );
		$broken = array();
		foreach ( array_unique( $links[1] ) as $href ) {
			if ( 0 === strpos( $href, '/' ) && 0 !== strpos( $href, '//' ) ) {
				$href = home_url( $href );
			}
			if ( 0 !== strpos( $href, $home ) || preg_match( '#/(wp-content|wp-admin|wp-json|feed)/|\.[a-z0-9]{2,4}$#i', $href ) || untrailingslashit( $href ) === untrailingslashit( $home ) ) {
				continue;
			}
			if ( ! url_to_postid( $href ) && ! itpulse_is_archive_url( $href ) ) {
				$broken[] = $href;
			}
		}
		if ( $broken ) {
			/* translators: %s: list of URLs. */
			$issues[] = array( 'error', sprintf( __( 'Links that may be broken: %s', 'itpulse' ), implode( ', ', array_slice( $broken, 0, 5 ) ) ) );
		}
		if ( 'post' === $post->post_type && ! has_post_thumbnail( $post ) ) {
			$issues[] = array( 'notice', __( 'No featured image', 'itpulse' ) );
		}
		if ( $issues ) {
			$pages[] = array(
				'post'   => $post,
				'issues' => $issues,
			);
		}
	}

	// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only, on demand.
	$media = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'post_status'    => 'inherit',
			'posts_per_page' => 500,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_wp_attachment_image_alt',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_wp_attachment_image_alt',
					'value' => '',
				),
			),
		)
	);

	return array(
		'site'  => $site,
		'pages' => $pages,
		'media' => $media,
	);
}

/**
 * Whether a URL is one of the site's archive pages (category, tag, author…).
 *
 * @param string $url URL on this site.
 * @return bool
 */
function itpulse_is_archive_url( $url ) {
	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	if ( '' === $path ) {
		return true;
	}
	$base  = array( get_option( 'category_base' ) ? get_option( 'category_base' ) : 'category', get_option( 'tag_base' ) ? get_option( 'tag_base' ) : 'tag', 'author', 'page' );
	$first = strtok( $path, '/' );
	if ( in_array( $first, $base, true ) ) {
		return true;
	}
	foreach ( get_post_types( array( 'has_archive' => true ), 'objects' ) as $type ) {
		$slug = true === $type->has_archive ? ( $type->rewrite['slug'] ?? $type->name ) : $type->has_archive;
		if ( $first === $slug ) {
			return true;
		}
	}
	return (bool) get_page_by_path( $path );
}

/**
 * Site audit tool.
 */
function itpulse_render_tool_audit() {
	$run = isset( $_POST['itpulse_audit_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['itpulse_audit_nonce'] ), 'itpulse_audit' );
	?>
	<section class="itp-card">
		<h2 class="itp-card__title"><?php esc_html_e( 'Site audit', 'itpulse' ); ?></h2>
		<p class="itp-card__intro"><?php esc_html_e( 'Checks settings and up to 400 published pages and posts for common SEO and accessibility problems: missing descriptions and alt text, heading order, thin content and links that point nowhere.', 'itpulse' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'itpulse_audit', 'itpulse_audit_nonce' ); ?>
			<button type="submit" class="button itp-btn itp-btn--filled"><?php echo $run ? esc_html__( 'Run again', 'itpulse' ) : esc_html__( 'Run audit', 'itpulse' ); ?></button>
		</form>
	</section>
	<?php
	if ( ! $run ) {
		return;
	}
	$result = itpulse_run_audit();
	?>
	<section class="itp-card">
		<h2 class="itp-card__title"><?php esc_html_e( 'Site settings', 'itpulse' ); ?></h2>
		<?php if ( ! $result['site'] ) : ?>
			<p><?php esc_html_e( 'All good.', 'itpulse' ); ?></p>
		<?php else : ?>
			<ul class="itp-issues">
				<?php foreach ( $result['site'] as $issue ) : ?>
					<li>
						<span class="itp-badge itp-badge--<?php echo esc_attr( $issue['level'] ); ?>"><?php echo esc_html( itpulse_level_label( $issue['level'] ) ); ?></span>
						<?php echo esc_html( $issue['text'] ); ?>
						<?php if ( $issue['link'] ) : ?>
							<a href="<?php echo esc_url( $issue['link'] ); ?>"><?php esc_html_e( 'Fix', 'itpulse' ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<section class="itp-card">
		<h2 class="itp-card__title">
			<?php
			/* translators: %d: number of pages. */
			echo esc_html( sprintf( _n( '%d page needs attention', '%d pages need attention', count( $result['pages'] ), 'itpulse' ), count( $result['pages'] ) ) );
			?>
		</h2>
		<?php if ( $result['pages'] ) : ?>
			<table class="widefat striped itp-results">
				<tbody>
					<?php foreach ( $result['pages'] as $row ) : ?>
						<tr>
							<td class="itp-results__title">
								<a href="<?php echo esc_url( (string) get_edit_post_link( $row['post']->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $row['post'] ) ); ?></strong></a><br />
								<a href="<?php echo esc_url( get_permalink( $row['post'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'itpulse' ); ?></a>
							</td>
							<td>
								<ul class="itp-issues">
									<?php foreach ( $row['issues'] as $issue ) : ?>
										<li><span class="itp-badge itp-badge--<?php echo esc_attr( $issue[0] ); ?>"><?php echo esc_html( itpulse_level_label( $issue[0] ) ); ?></span> <?php echo esc_html( $issue[1] ); ?></li>
									<?php endforeach; ?>
								</ul>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
	<section class="itp-card">
		<h2 class="itp-card__title">
			<?php
			/* translators: %d: number of images. */
			echo esc_html( sprintf( _n( '%d image in the media library has no alt text', '%d images in the media library have no alt text', count( $result['media'] ), 'itpulse' ), count( $result['media'] ) ) );
			?>
		</h2>
		<?php if ( $result['media'] ) : ?>
			<p class="itp-card__intro"><?php esc_html_e( 'Alt text describes an image to people who cannot see it. Click an image to add it — or use “Generate alt text” there if AI is set up.', 'itpulse' ); ?></p>
			<div class="itp-thumbs">
				<?php foreach ( array_slice( $result['media'], 0, 60 ) as $id ) : ?>
					<a href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>" title="<?php echo esc_attr( get_the_title( $id ) ); ?>"><?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Label for an issue level.
 *
 * @param string $level error, warning or notice.
 * @return string
 */
function itpulse_level_label( $level ) {
	$labels = array(
		'error'   => __( 'Problem', 'itpulse' ),
		'warning' => __( 'Warning', 'itpulse' ),
		'notice'  => __( 'Tip', 'itpulse' ),
	);
	return $labels[ $level ] ?? $level;
}

/* -------------------------------------------------------------------------
 * PageSpeed
 * ---------------------------------------------------------------------- */

/**
 * PageSpeed tool: runs Google PageSpeed Insights for a URL.
 */
function itpulse_render_tool_pagespeed() {
	$run      = isset( $_POST['itpulse_psi_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['itpulse_psi_nonce'] ), 'itpulse_psi' );
	$url      = $run && isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : home_url( '/' );
	$strategy = $run && isset( $_POST['strategy'] ) && 'desktop' === $_POST['strategy'] ? 'desktop' : 'mobile';
	?>
	<section class="itp-card">
		<h2 class="itp-card__title"><?php esc_html_e( 'PageSpeed Insights', 'itpulse' ); ?></h2>
		<p class="itp-card__intro"><?php esc_html_e( 'Runs Google’s test against a public URL. It takes 20–60 seconds. Pages on a local or password-protected site cannot be tested.', 'itpulse' ); ?></p>
		<form method="post" class="itp-inline-form">
			<?php wp_nonce_field( 'itpulse_psi', 'itpulse_psi_nonce' ); ?>
			<label class="screen-reader-text" for="itp-psi-url"><?php esc_html_e( 'URL', 'itpulse' ); ?></label>
			<input type="url" id="itp-psi-url" name="url" value="<?php echo esc_attr( $url ); ?>" required />
			<label class="screen-reader-text" for="itp-psi-strategy"><?php esc_html_e( 'Device', 'itpulse' ); ?></label>
			<select id="itp-psi-strategy" name="strategy">
				<option value="mobile" <?php selected( $strategy, 'mobile' ); ?>><?php esc_html_e( 'Mobile', 'itpulse' ); ?></option>
				<option value="desktop" <?php selected( $strategy, 'desktop' ); ?>><?php esc_html_e( 'Desktop', 'itpulse' ); ?></option>
			</select>
			<button type="submit" class="button itp-btn itp-btn--filled"><?php esc_html_e( 'Test', 'itpulse' ); ?></button>
		</form>
	</section>
	<?php
	if ( ! $run ) {
		return;
	}
	$report = itpulse_pagespeed( $url, $strategy );
	if ( is_wp_error( $report ) ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $report->get_error_message() ) . '</p></div>';
		return;
	}
	?>
	<section class="itp-card">
		<h2 class="itp-card__title"><?php esc_html_e( 'Scores', 'itpulse' ); ?></h2>
		<div class="itp-scores">
			<?php foreach ( $report['scores'] as $label => $score ) : ?>
				<div class="itp-score itp-score--<?php echo esc_attr( $score >= 90 ? 'good' : ( $score >= 50 ? 'ok' : 'poor' ) ); ?>">
					<span class="itp-score__value"><?php echo (int) $score; ?></span>
					<span class="itp-score__label"><?php echo esc_html( $label ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<dl class="itp-status">
			<?php foreach ( $report['metrics'] as $label => $value ) : ?>
				<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
	</section>
	<?php if ( $report['opportunities'] ) : ?>
		<section class="itp-card">
			<h2 class="itp-card__title"><?php esc_html_e( 'Biggest opportunities', 'itpulse' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<?php foreach ( $report['opportunities'] as $item ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $item['title'] ); ?></strong></td>
							<td><?php echo esc_html( $item['saving'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
	<?php endif; ?>
	<?php
}

/**
 * Call the PageSpeed Insights API.
 *
 * @param string $url      Page to test.
 * @param string $strategy mobile or desktop.
 * @return array|WP_Error  scores, metrics, opportunities.
 */
function itpulse_pagespeed( $url, $strategy ) {
	$query = 'url=' . rawurlencode( $url ) . '&strategy=' . $strategy;
	foreach ( array( 'performance', 'accessibility', 'best-practices', 'seo' ) as $category ) {
		$query .= '&category=' . $category;
	}
	$key = (string) itpulse_setting( 'psi_key' );
	if ( '' !== $key ) {
		$query .= '&key=' . rawurlencode( $key );
	}
	$response = wp_remote_get( 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?' . $query, array( 'timeout' => 90 ) );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) || empty( $body['lighthouseResult'] ) ) {
		$message = $body['error']['message'] ?? __( 'PageSpeed Insights returned no result.', 'itpulse' );
		return new WP_Error( 'itpulse_psi', (string) $message );
	}
	$lh     = $body['lighthouseResult'];
	$scores = array();
	foreach ( (array) $lh['categories'] as $category ) {
		$scores[ (string) $category['title'] ] = (int) round( (float) $category['score'] * 100 );
	}
	$metrics = array();
	$names   = array(
		'first-contentful-paint'   => __( 'First Contentful Paint', 'itpulse' ),
		'largest-contentful-paint' => __( 'Largest Contentful Paint', 'itpulse' ),
		'total-blocking-time'      => __( 'Total Blocking Time', 'itpulse' ),
		'cumulative-layout-shift'  => __( 'Cumulative Layout Shift', 'itpulse' ),
		'speed-index'              => __( 'Speed Index', 'itpulse' ),
	);
	foreach ( $names as $id => $label ) {
		if ( isset( $lh['audits'][ $id ]['displayValue'] ) ) {
			$metrics[ $label ] = (string) $lh['audits'][ $id ]['displayValue'];
		}
	}
	$opportunities = array();
	foreach ( (array) $lh['audits'] as $audit ) {
		$saving = (float) ( $audit['details']['overallSavingsMs'] ?? ( $audit['metricSavings']['LCP'] ?? 0 ) );
		if ( $saving >= 100 && isset( $audit['score'] ) && $audit['score'] < 0.9 ) {
			$opportunities[] = array(
				'title'  => (string) $audit['title'],
				'ms'     => $saving,
				/* translators: %s: seconds. */
				'saving' => sprintf( __( 'about %s s', 'itpulse' ), number_format_i18n( $saving / 1000, 1 ) ),
			);
		}
	}
	usort(
		$opportunities,
		function ( $a, $b ) {
			return $b['ms'] <=> $a['ms'];
		}
	);
	return array(
		'scores'        => $scores,
		'metrics'       => $metrics,
		'opportunities' => array_slice( $opportunities, 0, 8 ),
	);
}
