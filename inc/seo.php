<?php
/**
 * SEO: schema.org structured data, search-engine verification tags, and a
 * per-page SEO box (meta description, noindex, custom JSON-LD).
 *
 * Structured data is collected into one @graph and printed in the footer, so
 * blocks that render in the page body (breadcrumbs, FAQ) can add to it:
 *
 *     itpulse_schema_add( array( '@type' => 'FAQPage', ... ) );
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['seo'] = array(
			'label'    => __( 'SEO', 'itpulse' ),
			'icon'     => 'search',
			'order'    => 40,
			'sections' => array(
				array(
					'title'       => __( 'Structured data', 'itpulse' ),
					'description' => __( 'Describes the business to search engines using your Business and Locations details. Turn it off if an SEO plugin already outputs organisation data.', 'itpulse' ),
					'fields'      => array(
						'schema_enabled' => array(
							'type'    => 'checkbox',
							'label'   => __( 'Output structured data', 'itpulse' ),
							'default' => 1,
						),
						'schema_type'    => array(
							'type'    => 'select',
							'label'   => __( 'Business type', 'itpulse' ),
							'default' => 'LocalBusiness',
							'choices' => array(
								'Organization'                => __( 'Organization (no public premises)', 'itpulse' ),
								'LocalBusiness'               => __( 'Local business (general)', 'itpulse' ),
								'ProfessionalService'         => __( 'Professional service', 'itpulse' ),
								'Dentist'                     => __( 'Dentist', 'itpulse' ),
								'MedicalClinic'               => __( 'Medical clinic', 'itpulse' ),
								'Physician'                   => __( 'Physician', 'itpulse' ),
								'LegalService'                => __( 'Legal service', 'itpulse' ),
								'AccountingService'           => __( 'Accounting service', 'itpulse' ),
								'RealEstateAgent'             => __( 'Real estate agent', 'itpulse' ),
								'HomeAndConstructionBusiness' => __( 'Home & construction', 'itpulse' ),
								'AutoRepair'                  => __( 'Auto repair', 'itpulse' ),
								'BeautySalon'                 => __( 'Beauty salon', 'itpulse' ),
								'Restaurant'                  => __( 'Restaurant', 'itpulse' ),
								'Store'                       => __( 'Store', 'itpulse' ),
							),
						),
						'price_range'    => array(
							'label'       => __( 'Price range', 'itpulse' ),
							'placeholder' => '$$',
						),
						'founder_name'   => array(
							'label' => __( 'Founder', 'itpulse' ),
						),
						'founding_year'  => array(
							'type'  => 'number',
							'label' => __( 'Year founded', 'itpulse' ),
							'min'   => 1800,
							'max'   => 2100,
						),
					),
				),
				array(
					'title'       => __( 'Site verification', 'itpulse' ),
					'description' => __( 'Paste the code, or the whole &lt;meta&gt; tag: the code is taken from it.', 'itpulse' ),
					'fields'      => array(
						'verify_google'    => array(
							'label'    => __( 'Google Search Console', 'itpulse' ),
							'sanitize' => 'itpulse_sanitize_verification',
						),
						'verify_bing'      => array(
							'label'    => __( 'Bing Webmaster Tools', 'itpulse' ),
							'sanitize' => 'itpulse_sanitize_verification',
						),
						'verify_pinterest' => array(
							'label'    => __( 'Pinterest', 'itpulse' ),
							'sanitize' => 'itpulse_sanitize_verification',
						),
						'verify_facebook'  => array(
							'label'    => __( 'Facebook domain', 'itpulse' ),
							'sanitize' => 'itpulse_sanitize_verification',
						),
						'verify_yandex'    => array(
							'label'    => __( 'Yandex', 'itpulse' ),
							'sanitize' => 'itpulse_sanitize_verification',
						),
					),
				),
			),
		);
		return $tabs;
	}
);

/**
 * Keep only the verification code, even when a whole meta tag is pasted.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function itpulse_sanitize_verification( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/content\s*=\s*["\']([^"\']+)["\']/i', $value, $match ) ) {
		$value = $match[1];
	}
	return preg_replace( '/[^A-Za-z0-9_\-:=+\/.]/', '', $value );
}

/**
 * Whether a dedicated SEO plugin is running; it then owns meta descriptions
 * and robots tags.
 *
 * @return bool
 */
function itpulse_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'The_SEO_Framework\Load' );
}

/* -------------------------------------------------------------------------
 * Verification tags
 * ---------------------------------------------------------------------- */

add_action(
	'wp_head',
	function () {
		$tags = array(
			'verify_google'    => 'google-site-verification',
			'verify_bing'      => 'msvalidate.01',
			'verify_pinterest' => 'p:domain_verify',
			'verify_facebook'  => 'facebook-domain-verification',
			'verify_yandex'    => 'yandex-verification',
		);
		foreach ( $tags as $key => $name ) {
			$code = (string) itpulse_setting( $key );
			if ( '' !== $code ) {
				printf( '<meta name="%s" content="%s" />' . "\n", esc_attr( $name ), esc_attr( $code ) );
			}
		}
	},
	2
);

/* -------------------------------------------------------------------------
 * Structured data
 * ---------------------------------------------------------------------- */

/**
 * Add a node to this page's schema graph (or read the graph with no node).
 *
 * @param array|null $node Schema node.
 * @return array The graph so far.
 */
function itpulse_schema_add( $node = null ) {
	static $graph = array();
	if ( is_array( $node ) && $node ) {
		$graph[] = $node;
	}
	return $graph;
}

/**
 * The organisation (or local business) node and one node per extra location.
 *
 * @return array[]
 */
function itpulse_schema_business_nodes() {
	$home   = home_url( '/' );
	$type   = (string) itpulse_setting( 'schema_type', 'LocalBusiness' );
	$org_id = $home . '#organization';

	$same_as = array();
	foreach ( array_keys( itpulse_social_networks() ) as $network ) {
		$url = (string) itpulse_setting( 'social_' . $network );
		if ( '' !== $url ) {
			$same_as[] = $url;
		}
	}

	$org = array(
		'@type' => $type,
		'@id'   => $org_id,
		'name'  => itpulse_business_value( 'business_name' ),
		'url'   => $home,
	);
	$description = (string) itpulse_setting( 'tagline' );
	if ( '' === $description ) {
		$description = (string) get_bloginfo( 'description' );
	}
	if ( '' !== $description ) {
		$org['description'] = $description;
	}
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( ! $logo_id ) {
		$logo_id = (int) get_option( 'site_logo' );
	}
	if ( $logo_id && wp_get_attachment_image_url( $logo_id, 'full' ) ) {
		$org['logo'] = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( 'Organization' !== $type ) {
			$org['image'] = $org['logo'];
		}
	}
	if ( $same_as ) {
		$org['sameAs'] = $same_as;
	}
	if ( '' !== (string) itpulse_setting( 'founder_name' ) ) {
		$org['founder'] = array(
			'@type' => 'Person',
			'name'  => (string) itpulse_setting( 'founder_name' ),
		);
	}
	if ( (int) itpulse_setting( 'founding_year' ) ) {
		$org['foundingDate'] = (string) (int) itpulse_setting( 'founding_year' );
	}

	$locations = itpulse_locations();
	$nodes     = array();

	// The main location's details belong to the business itself.
	if ( $locations ) {
		$org = array_merge( $org, itpulse_schema_place( $locations[0], 'Organization' !== $type ) );
		if ( 'Organization' !== $type && '' !== (string) itpulse_setting( 'price_range' ) ) {
			$org['priceRange'] = (string) itpulse_setting( 'price_range' );
		}
	}
	$nodes[] = $org;

	// Further locations are branches of it.
	foreach ( array_slice( $locations, 1 ) as $i => $location ) {
		$branch_type = 'Organization' === $type ? 'LocalBusiness' : $type;
		$nodes[]     = array_merge(
			array(
				'@type'              => $branch_type,
				'@id'                => $home . '#location-' . ( $i + 2 ),
				'name'               => '' !== $location['name'] ? $location['name'] : $org['name'],
				'url'                => $home,
				'parentOrganization' => array( '@id' => $org_id ),
			),
			itpulse_schema_place( $location, true )
		);
	}
	return $nodes;
}

/**
 * Address, contact and (optionally) geo and opening hours for a location.
 *
 * @param array $location  Location.
 * @param bool  $is_place  Include geo and hours (not valid on a plain Organization).
 * @return array
 */
function itpulse_schema_place( $location, $is_place ) {
	$out = array();
	if ( '' !== $location['street'] . $location['city'] ) {
		$out['address'] = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $location['street'],
				'addressLocality' => $location['city'],
				'addressRegion'   => $location['region'],
				'postalCode'      => $location['postcode'],
				'addressCountry'  => $location['country'],
			)
		);
	}
	if ( '' !== $location['phone'] ) {
		$out['telephone'] = $location['phone'];
	}
	if ( '' !== $location['email'] ) {
		$out['email'] = $location['email'];
	}
	if ( ! $is_place ) {
		return $out;
	}
	if ( '' !== $location['latitude'] && '' !== $location['longitude'] ) {
		$out['geo'] = array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => (float) $location['latitude'],
			'longitude' => (float) $location['longitude'],
		);
	}
	if ( '' !== $location['map_url'] ) {
		$out['hasMap'] = $location['map_url'];
	}
	$hours = array();
	foreach ( itpulse_hours_rows( (array) $location['hours'], true ) as $row ) {
		$first = (array) ( $location['hours'][ $row['days'][0] ] ?? array() );
		if ( ! empty( $first['closed'] ) ) {
			continue;
		}
		$hours[] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => $row['days'],
			'opens'     => $first['open'],
			'closes'    => $first['close'],
		);
	}
	if ( $hours ) {
		$out['openingHoursSpecification'] = $hours;
	}
	return $out;
}

/*
 * Business data on the front page; WebSite everywhere (it is small and lets
 * other nodes reference it). Custom JSON-LD from the SEO box on singular pages.
 */
add_action(
	'wp_footer',
	function () {
		if ( is_admin() || is_feed() ) {
			return;
		}
		$graph = itpulse_schema_add();

		if ( itpulse_setting( 'schema_enabled', 1 ) ) {
			array_unshift(
				$graph,
				array(
					'@type'     => 'WebSite',
					'@id'       => home_url( '/' ) . '#website',
					'url'       => home_url( '/' ),
					'name'      => get_bloginfo( 'name' ),
					'publisher' => array( '@id' => home_url( '/' ) . '#organization' ),
				)
			);
			if ( is_front_page() || (bool) apply_filters( 'itpulse_schema_business_everywhere', false ) ) {
				$graph = array_merge( $graph, itpulse_schema_business_nodes() );
			}
		}

		$graph = (array) apply_filters( 'itpulse_schema_graph', $graph );
		if ( $graph ) {
			echo "\n" . '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => array_values( $graph ),
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
			) . '</script>' . "\n";
		}

		if ( is_singular() ) {
			$custom = (string) get_post_meta( get_queried_object_id(), '_itpulse_schema', true );
			if ( '' !== $custom && null !== json_decode( $custom ) ) {
				// Re-encode so only valid JSON (and no closing tags) reaches the page.
				echo '<script type="application/ld+json">' . wp_json_encode( json_decode( $custom ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
			}
		}
	},
	20
);

/* -------------------------------------------------------------------------
 * Per-page SEO box
 * ---------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		foreach ( array( '_itpulse_description', '_itpulse_schema' ) as $key ) {
			register_post_meta(
				'',
				$key,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
);

add_action(
	'add_meta_boxes',
	function () {
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			if ( 'attachment' === $type ) {
				continue;
			}
			add_meta_box( 'itpulse-seo', __( 'SEO (ITPulse)', 'itpulse' ), 'itpulse_render_seo_box', $type, 'normal', 'low' );
		}
	}
);

/**
 * The per-page SEO box.
 *
 * @param WP_Post $post Post being edited.
 */
function itpulse_render_seo_box( $post ) {
	wp_nonce_field( 'itpulse_seo_box', 'itpulse_seo_nonce' );
	$description = (string) get_post_meta( $post->ID, '_itpulse_description', true );
	$noindex     = (bool) get_post_meta( $post->ID, '_itpulse_noindex', true );
	$schema      = (string) get_post_meta( $post->ID, '_itpulse_schema', true );
	?>
	<?php if ( itpulse_seo_plugin_active() ) : ?>
		<p><em><?php esc_html_e( 'An SEO plugin is active, so the description and noindex options here are ignored. Custom structured data still applies.', 'itpulse' ); ?></em></p>
	<?php endif; ?>
	<p>
		<label for="itpulse-description"><strong><?php esc_html_e( 'Meta description', 'itpulse' ); ?></strong></label><br />
		<textarea id="itpulse-description" name="itpulse_description" rows="2" class="widefat" maxlength="320"><?php echo esc_textarea( $description ); ?></textarea>
		<span class="description"><?php esc_html_e( 'Shown under the title in search results. Aim for 120–160 characters.', 'itpulse' ); ?></span>
	</p>
	<p>
		<label><input type="checkbox" name="itpulse_noindex" value="1" <?php checked( $noindex ); ?> /> <?php esc_html_e( 'Hide this page from search engines (noindex)', 'itpulse' ); ?></label>
	</p>
	<p>
		<label for="itpulse-schema"><strong><?php esc_html_e( 'Custom structured data (JSON-LD)', 'itpulse' ); ?></strong></label><br />
		<textarea id="itpulse-schema" name="itpulse_schema" rows="6" class="widefat code" spellcheck="false" placeholder='{"@context":"https://schema.org","@type":"Service","name":"…"}'><?php echo esc_textarea( $schema ); ?></textarea>
		<span class="description"><?php esc_html_e( 'Optional. Paste JSON only, without the <script> tag. Invalid JSON is not saved.', 'itpulse' ); ?></span>
	</p>
	<?php
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['itpulse_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['itpulse_seo_nonce'] ), 'itpulse_seo_box' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$description = isset( $_POST['itpulse_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['itpulse_description'] ) ) : '';
		itpulse_update_or_delete_meta( $post_id, '_itpulse_description', $description );
		itpulse_update_or_delete_meta( $post_id, '_itpulse_noindex', empty( $_POST['itpulse_noindex'] ) ? '' : '1' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated as JSON and re-encoded.
		$schema  = isset( $_POST['itpulse_schema'] ) ? trim( wp_unslash( $_POST['itpulse_schema'] ) ) : '';
		$decoded = '' !== $schema ? json_decode( $schema, true ) : null;
		if ( '' === $schema ) {
			delete_post_meta( $post_id, '_itpulse_schema' );
		} elseif ( is_array( $decoded ) ) {
			update_post_meta( $post_id, '_itpulse_schema', wp_slash( wp_json_encode( $decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ) );
		}
	}
);

/**
 * Save a meta value, or delete it when empty.
 *
 * @param int    $post_id Post.
 * @param string $key     Meta key.
 * @param string $value   Value.
 */
function itpulse_update_or_delete_meta( $post_id, $key, $value ) {
	if ( '' === $value ) {
		delete_post_meta( $post_id, $key );
	} else {
		update_post_meta( $post_id, $key, $value );
	}
}

/* Meta description and noindex, unless an SEO plugin handles them. */
add_action(
	'wp_head',
	function () {
		if ( itpulse_seo_plugin_active() || ! is_singular() ) {
			return;
		}
		$description = (string) get_post_meta( get_queried_object_id(), '_itpulse_description', true );
		if ( '' !== $description ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
		}
	},
	1
);

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( ! itpulse_seo_plugin_active() && is_singular() && get_post_meta( get_queried_object_id(), '_itpulse_noindex', true ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
