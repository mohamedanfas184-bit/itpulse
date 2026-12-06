<?php
/**
 * The core settings tabs. Feature modules add their own tabs through the same
 * filter (see inc/settings.php for the schema format).
 *
 * Orders leave gaps so later modules can slot in between:
 *   10 Business · 20 Branding · 30 Social · … · 90 Updates
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['business'] = array(
			'label'    => __( 'Business', 'itpulse' ),
			'icon'     => 'building',
			'order'    => 10,
			'sections' => array(
				array(
					'title'       => __( 'Identity', 'itpulse' ),
					'description' => __( 'Shown in the footer and available to any block through <strong>Block bindings</strong> (source: “ITPulse business info”).', 'itpulse' ),
					'fields'      => array(
						'business_name' => array(
							'label'       => __( 'Business name', 'itpulse' ),
							'description' => __( 'Leave blank to use the site title.', 'itpulse' ),
						),
						'tagline'       => array(
							'label' => __( 'Short description', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Contact', 'itpulse' ),
					'fields' => array(
						'phone' => array(
							'type'        => 'tel',
							'label'       => __( 'Phone', 'itpulse' ),
							'placeholder' => '+1 555 0100',
						),
						'email' => array(
							'type'        => 'email',
							'label'       => __( 'Email', 'itpulse' ),
							'placeholder' => 'hello@example.com',
						),
					),
				),
				array(
					'title'  => __( 'Address', 'itpulse' ),
					'fields' => array(
						'address_street'   => array( 'label' => __( 'Street', 'itpulse' ) ),
						'address_city'     => array( 'label' => __( 'City', 'itpulse' ) ),
						'address_region'   => array( 'label' => __( 'State / region', 'itpulse' ) ),
						'address_postcode' => array( 'label' => __( 'Postcode', 'itpulse' ) ),
						'address_country'  => array( 'label' => __( 'Country', 'itpulse' ) ),
					),
				),
			),
		);

		$tabs['branding'] = array(
			'label'    => __( 'Branding', 'itpulse' ),
			'icon'     => 'art',
			'order'    => 20,
			'sections' => array(
				array(
					'title'       => __( 'Brand colours', 'itpulse' ),
					'description' => __( 'These replace the Primary and Secondary colours in the theme palette, so every block using them follows along.', 'itpulse' ),
					'fields'      => array(
						'brand_primary'   => array(
							'type'  => 'color',
							'label' => __( 'Primary', 'itpulse' ),
						),
						'brand_secondary' => array(
							'type'  => 'color',
							'label' => __( 'Secondary', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Images', 'itpulse' ),
					'fields' => array(
						'logo_alt' => array(
							'type'        => 'media',
							'label'       => __( 'Logo for dark backgrounds', 'itpulse' ),
							'description' => __( 'The main logo is set in the Site Logo block. This one is for dark sections and footers.', 'itpulse' ),
						),
					),
				),
			),
		);

		$social = array();
		foreach ( itpulse_social_networks() as $network => $label ) {
			$social[ 'social_' . $network ] = array(
				'type'        => 'url',
				'label'       => $label,
				'placeholder' => 'https://',
			);
		}
		$tabs['social'] = array(
			'label'    => __( 'Social', 'itpulse' ),
			'icon'     => 'share',
			'order'    => 30,
			'sections' => array(
				array(
					'title'       => __( 'Profiles', 'itpulse' ),
					'description' => __( 'Profiles left blank are skipped.', 'itpulse' ),
					'fields'      => $social,
				),
			),
		);

		$tabs['updates'] = array(
			'label'    => __( 'Updates', 'itpulse' ),
			'icon'     => 'update',
			'order'    => 90,
			'sections' => array(
				array(
					'title'  => __( 'Theme updates', 'itpulse' ),
					'render' => 'itpulse_render_update_status',
					'fields' => array(
						'update_repo'  => array(
							'label'       => __( 'GitHub repository', 'itpulse' ),
							'placeholder' => 'your-user/itpulse',
							'description' => __( 'Where releases are published, as owner/name or the repository URL. Sites check its latest release for a newer version.', 'itpulse' ),
							'sanitize'    => 'itpulse_sanitize_repo',
						),
						'github_token' => array(
							'type'        => 'password',
							'label'       => __( 'GitHub token (optional)', 'itpulse' ),
							'description' => __( 'Raises GitHub’s limit of 60 checks an hour per server. A fine-grained token with read-only access to the repository is enough.', 'itpulse' ),
						),
					),
				),
			),
		);

		return $tabs;
	},
	5
);

/**
 * Social networks offered on the Social tab, slug → label.
 *
 * @return array<string, string>
 */
function itpulse_social_networks() {
	return (array) apply_filters(
		'itpulse_social_networks',
		array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'x'         => 'X (Twitter)',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
			'tiktok'    => 'TikTok',
		)
	);
}
