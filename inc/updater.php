<?php
/**
 * Self-hosted theme updates from GitHub releases.
 *
 * How it works:
 * 1. Publish a GitHub release tagged vX.Y.Z (the workflow in
 *    .github/workflows/release.yml does this when you push a tag, and attaches
 *    itpulse.zip).
 * 2. Sites ask GitHub for the repository's latest release, at most every six
 *    hours, and compare its tag with the installed Version in style.css.
 * 3. A newer one shows up under Dashboard → Updates and Appearance → Themes,
 *    and installs like any other theme update.
 *
 * The repository must be public. A token only raises the request limit.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

define( 'ITPULSE_RELEASE_CACHE', 'itpulse_latest_release' );

/**
 * The update repository as "owner/name", or '' when not set.
 *
 * @return string
 */
function itpulse_update_repo() {
	$repo = '' !== ITPULSE_UPDATE_REPO ? ITPULSE_UPDATE_REPO : (string) itpulse_setting( 'update_repo' );
	return itpulse_sanitize_repo( $repo );
}

/**
 * Normalise "owner/name" or a github.com URL to "owner/name"; '' if invalid.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function itpulse_sanitize_repo( $value ) {
	$value = trim( (string) $value );
	$value = preg_replace( '#^(?:https?://)?(?:www\.)?github\.com/#i', '', $value );
	$value = preg_replace( '#(?:\.git)?/*$#', '', $value );
	return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $value ) ? $value : '';
}

/**
 * GitHub token: the ITPULSE_GITHUB_TOKEN constant, else the saved setting.
 *
 * @return string
 */
function itpulse_github_token() {
	if ( defined( 'ITPULSE_GITHUB_TOKEN' ) && ITPULSE_GITHUB_TOKEN ) {
		return (string) ITPULSE_GITHUB_TOKEN;
	}
	return (string) itpulse_setting( 'github_token' );
}

/**
 * The latest release, cached. Returns either
 *   array( 'version', 'package', 'url', 'published' )  or  array( 'error' ).
 *
 * @param bool $force Skip the cache.
 * @return array
 */
function itpulse_latest_release( $force = false ) {
	$repo = itpulse_update_repo();
	if ( '' === $repo ) {
		return array( 'error' => __( 'No update repository is set.', 'itpulse' ) );
	}

	$cached = $force ? false : get_site_transient( ITPULSE_RELEASE_CACHE );
	if ( is_array( $cached ) && isset( $cached['repo'] ) && $cached['repo'] === $repo ) {
		return $cached;
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . $repo . '/releases/latest',
		array(
			'timeout'    => 10,
			'user-agent' => 'ITPulse-Theme-Updater',
			'headers'    => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);

	$code   = (int) wp_remote_retrieve_response_code( $response );
	$result = array( 'repo' => $repo );

	if ( is_wp_error( $response ) ) {
		/* translators: %s: error message. */
		$result['error'] = sprintf( __( 'Could not reach GitHub: %s', 'itpulse' ), $response->get_error_message() );
	} elseif ( 404 === $code ) {
		$result['error'] = __( 'GitHub has no published release for this repository yet (or the repository is private or misspelled).', 'itpulse' );
	} elseif ( 200 !== $code ) {
		/* translators: %d: HTTP status code. */
		$result['error'] = sprintf( __( 'GitHub answered with status %d. If this is 403, the hourly request limit was hit: add a token or try later.', 'itpulse' ), $code );
	} else {
		$body    = json_decode( wp_remote_retrieve_body( $response ), true );
		$version = ltrim( (string) ( $body['tag_name'] ?? '' ), 'vV' );
		$package = (string) ( $body['zipball_url'] ?? '' );
		// Prefer the built zip attached by the release workflow.
		foreach ( (array) ( $body['assets'] ?? array() ) as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && get_template() . '.zip' === $asset['name'] ) {
				$package = (string) $asset['browser_download_url'];
				break;
			}
		}
		if ( '' === $version || '' === $package ) {
			$result['error'] = __( 'The latest release has no version tag or download.', 'itpulse' );
		} else {
			$result += array(
				'version'   => $version,
				'package'   => $package,
				'url'       => (string) ( $body['html_url'] ?? '' ),
				'published' => (string) ( $body['published_at'] ?? '' ),
			);
		}
	}

	// Failures are retried sooner than successes.
	set_site_transient( ITPULSE_RELEASE_CACHE, $result, isset( $result['error'] ) ? 30 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );
	return $result;
}

/*
 * Offer the release in WordPress's own update data. Also clears any entry
 * WordPress.org might add for a different theme that happens to share the slug.
 */
add_filter(
	'pre_set_site_transient_update_themes',
	function ( $transient ) {
		if ( ! is_object( $transient ) || '' === itpulse_update_repo() ) {
			return $transient;
		}
		$slug    = get_template();
		$release = itpulse_latest_release();
		unset( $transient->response[ $slug ] );
		if ( empty( $release['version'] ) ) {
			return $transient;
		}

		$installed = $transient->checked[ $slug ] ?? ITPULSE_VERSION;
		$item      = array(
			'theme'        => $slug,
			'new_version'  => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires'     => '',
			'requires_php' => '',
		);
		if ( version_compare( $release['version'], $installed, '>' ) ) {
			$transient->response[ $slug ] = $item;
		} else {
			$transient->no_update[ $slug ] = $item;
		}
		return $transient;
	}
);

/*
 * GitHub's source zip unpacks to "owner-repo-<hash>/". Rename it to the
 * theme's folder so the update replaces the theme instead of installing a copy.
 */
add_filter(
	'upgrader_source_selection',
	function ( $source, $remote_source, $upgrader, $hook_extra ) {
		$slug = get_template();
		if ( empty( $hook_extra['theme'] ) || $hook_extra['theme'] !== $slug ) {
			return $source;
		}
		$target = trailingslashit( $remote_source ) . $slug;
		if ( untrailingslashit( $source ) === $target ) {
			return $source;
		}
		global $wp_filesystem;
		if ( $wp_filesystem && $wp_filesystem->move( $source, $target, true ) ) {
			return trailingslashit( $target );
		}
		return new WP_Error( 'itpulse_rename_failed', __( 'Could not rename the downloaded theme folder.', 'itpulse' ) );
	},
	10,
	4
);

/*
 * Send the token, when there is one, on requests to this repository's API only.
 */
add_filter(
	'http_request_args',
	function ( $args, $url ) {
		$token = itpulse_github_token();
		$repo  = itpulse_update_repo();
		if ( '' === $token || '' === $repo ) {
			return $args;
		}
		if ( 'api.github.com' !== wp_parse_url( $url, PHP_URL_HOST ) || 0 !== strpos( (string) wp_parse_url( $url, PHP_URL_PATH ), '/repos/' . $repo . '/' ) ) {
			return $args;
		}
		$args['headers']                  = isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array();
		$args['headers']['Authorization'] = 'Bearer ' . $token;
		return $args;
	},
	10,
	2
);

/*
 * "Check now" on the Updates tab.
 */
add_action(
	'admin_post_itpulse_check_updates',
	function () {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'You are not allowed to update themes.', 'itpulse' ), 403 );
		}
		check_admin_referer( 'itpulse_check_updates' );
		delete_site_transient( ITPULSE_RELEASE_CACHE );
		delete_site_transient( 'update_themes' );
		wp_update_themes();
		wp_safe_redirect( add_query_arg( 'itpulse_checked', '1', itpulse_settings_url( 'updates' ) ) );
		exit;
	}
);

add_action(
	'itpulse_settings_notices',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( empty( $_GET['itpulse_checked'] ) ) {
			return;
		}
		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Checked for theme updates.', 'itpulse' ) . '</p></div>';
	}
);

/**
 * Status block at the top of the Updates tab.
 */
function itpulse_render_update_status() {
	$repo    = itpulse_update_repo();
	$release = '' !== $repo ? itpulse_latest_release() : array();
	$newer   = ! empty( $release['version'] ) && version_compare( $release['version'], ITPULSE_VERSION, '>' );
	?>
	<dl class="itp-status">
		<div>
			<dt><?php esc_html_e( 'Installed', 'itpulse' ); ?></dt>
			<dd><?php echo esc_html( ITPULSE_VERSION ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Latest release', 'itpulse' ); ?></dt>
			<dd>
				<?php
				if ( '' === $repo ) {
					esc_html_e( 'Updates are off until a repository is set below.', 'itpulse' );
				} elseif ( ! empty( $release['error'] ) ) {
					echo esc_html( $release['error'] );
				} else {
					echo esc_html( $release['version'] );
					if ( $newer ) {
						printf( ' · <a href="%s">%s</a>', esc_url( admin_url( 'update-core.php' ) ), esc_html__( 'Update available', 'itpulse' ) );
					} else {
						echo ' · ' . esc_html__( 'Up to date', 'itpulse' );
					}
				}
				?>
			</dd>
		</div>
		<?php if ( defined( 'ITPULSE_UPDATE_REPO' ) && '' !== ITPULSE_UPDATE_REPO ) : ?>
			<div>
				<dt><?php esc_html_e( 'Source', 'itpulse' ); ?></dt>
				<dd><?php esc_html_e( 'Set in code (ITPULSE_UPDATE_REPO); the field below is ignored.', 'itpulse' ); ?></dd>
			</div>
		<?php endif; ?>
	</dl>
	<?php if ( '' !== $repo && current_user_can( 'update_themes' ) ) : ?>
		<p>
			<a class="button itp-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=itpulse_check_updates' ), 'itpulse_check_updates' ) ); ?>">
				<?php esc_html_e( 'Check now', 'itpulse' ); ?>
			</a>
		</p>
	<?php endif; ?>
	<?php
}
