<?php
/**
 * ITPulse theme bootstrap.
 *
 * Each feature lives in its own file under inc/ and registers itself through
 * hooks. Settings tabs are added through the `itpulse_settings_schema` filter
 * (see inc/settings.php), so a new module never edits the settings page.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

define( 'ITPULSE_VERSION', (string) wp_get_theme( get_template() )->get( 'Version' ) );
define( 'ITPULSE_DIR', get_template_directory() );
define( 'ITPULSE_URI', get_template_directory_uri() );

/*
 * Where updates are published: a public GitHub repository as "owner/name".
 * Set it to '' to fall back to the field at Appearance → ITPulse → Updates;
 * a value defined here (or earlier, in wp-config.php) wins over that field.
 */
if ( ! defined( 'ITPULSE_UPDATE_REPO' ) ) {
	define( 'ITPULSE_UPDATE_REPO', 'mohamedanfas184-bit/itpulse' );
}

// Foundation.
require ITPULSE_DIR . '/inc/settings.php';
require ITPULSE_DIR . '/inc/settings-schema.php';
require ITPULSE_DIR . '/inc/setup.php';
require ITPULSE_DIR . '/inc/business.php';
require ITPULSE_DIR . '/inc/updater.php';

// Features.
require ITPULSE_DIR . '/inc/locations.php';
require ITPULSE_DIR . '/inc/seo.php';
require ITPULSE_DIR . '/inc/blocks.php';
require ITPULSE_DIR . '/inc/header.php';
require ITPULSE_DIR . '/inc/design.php';
require ITPULSE_DIR . '/inc/performance.php';
require ITPULSE_DIR . '/inc/embeds.php';
require ITPULSE_DIR . '/inc/integrations.php';
require ITPULSE_DIR . '/inc/blog.php';
require ITPULSE_DIR . '/inc/tools.php';
require ITPULSE_DIR . '/inc/ai.php';
require ITPULSE_DIR . '/inc/post-links.php';
