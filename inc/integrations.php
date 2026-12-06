<?php
/**
 * Integrations: Google Analytics / Tag Manager with Consent Mode, a cookie
 * banner, a chatbot loader, custom code and external-link handling.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'itpulse_settings_schema',
	function ( $tabs ) {
		$tabs['integrations'] = array(
			'label'    => __( 'Integrations', 'itpulse' ),
			'icon'     => 'admin-plugins',
			'order'    => 50,
			'sections' => array(
				array(
					'title'  => __( 'Analytics', 'itpulse' ),
					'fields' => array(
						'ga4_id'           => array(
							'label'       => __( 'Google Analytics 4 ID', 'itpulse' ),
							'placeholder' => 'G-XXXXXXXXXX',
							'sanitize'    => 'itpulse_sanitize_tag_id',
						),
						'gtm_id'           => array(
							'label'       => __( 'Google Tag Manager ID', 'itpulse' ),
							'placeholder' => 'GTM-XXXXXXX',
							'sanitize'    => 'itpulse_sanitize_tag_id',
							'description' => __( 'Use one or the other. If GA4 is configured inside Tag Manager, leave the GA4 field empty.', 'itpulse' ),
						),
						'analytics_delay'  => array(
							'type'        => 'checkbox',
							'label'       => __( 'Load analytics after the first interaction', 'itpulse' ),
							'description' => __( 'Faster pages; visitors who leave without scrolling or tapping are not counted.', 'itpulse' ),
						),
						'analytics_skip'   => array(
							'type'    => 'checkbox',
							'label'   => __( 'Don’t track logged-in editors', 'itpulse' ),
							'default' => 1,
						),
						'track_clicks'     => array(
							'type'        => 'checkbox',
							'label'       => __( 'Track phone, email and directions clicks', 'itpulse' ),
							'default'     => 1,
							'description' => __( 'Sends phone_click, email_click and directions_click events.', 'itpulse' ),
						),
					),
				),
				array(
					'title'       => __( 'Cookie consent', 'itpulse' ),
					'description' => __( 'Asks visitors before analytics and ad cookies are used, through Google Consent Mode v2. Make sure this matches the laws that apply to you.', 'itpulse' ),
					'fields'      => array(
						'consent_enabled' => array(
							'type'  => 'checkbox',
							'label' => __( 'Show a cookie banner', 'itpulse' ),
						),
						'consent_message' => array(
							'type'    => 'textarea',
							'label'   => __( 'Message', 'itpulse' ),
							'rows'    => 3,
							'default' => __( 'We use cookies to understand how our website is used and to improve it. You can accept or decline analytics cookies.', 'itpulse' ),
						),
						'consent_accept'  => array(
							'label'   => __( 'Accept button', 'itpulse' ),
							'default' => __( 'Accept', 'itpulse' ),
						),
						'consent_reject'  => array(
							'label'   => __( 'Decline button', 'itpulse' ),
							'default' => __( 'Decline', 'itpulse' ),
						),
						'consent_policy'  => array(
							'type'        => 'url',
							'label'       => __( 'Policy link', 'itpulse' ),
							'description' => __( 'Defaults to the privacy policy page set in Settings → Privacy. Add a link with the class “itp-consent-open” anywhere to let visitors change their choice.', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Chat widget', 'itpulse' ),
					'fields' => array(
						'chatbot_src'   => array(
							'type'        => 'url',
							'label'       => __( 'Script URL', 'itpulse' ),
							'description' => __( 'The src of the chat provider’s script. Pasting the whole &lt;script&gt; tag works too.', 'itpulse' ),
							'sanitize'    => 'itpulse_sanitize_script_src',
						),
						'chatbot_delay' => array(
							'type'    => 'checkbox',
							'label'   => __( 'Load after the first interaction', 'itpulse' ),
							'default' => 1,
						),
					),
				),
				array(
					'title'       => __( 'Custom code', 'itpulse' ),
					'description' => __( 'For tracking pixels and other snippets. Only administrators who may post unfiltered HTML can save scripts here.', 'itpulse' ),
					'fields'      => array(
						'code_head'   => array(
							'type'  => 'code',
							'label' => __( 'Before </head>', 'itpulse' ),
						),
						'code_body'   => array(
							'type'  => 'code',
							'label' => __( 'After <body>', 'itpulse' ),
						),
						'code_footer' => array(
							'type'  => 'code',
							'label' => __( 'Before </body>', 'itpulse' ),
						),
					),
				),
				array(
					'title'  => __( 'Links', 'itpulse' ),
					'fields' => array(
						'external_new_tab' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Open links to other sites in a new tab', 'itpulse' ),
							'description' => __( 'Applies to links in page and post content.', 'itpulse' ),
						),
					),
				),
			),
		);
		return $tabs;
	}
);

/**
 * A tag ID such as G-ABC123 or GTM-ABC123, upper-cased; '' if malformed.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function itpulse_sanitize_tag_id( $value ) {
	$value = strtoupper( trim( (string) $value ) );
	return preg_match( '/^(G|GT|AW|GTM|UA)-[A-Z0-9-]+$/', $value ) ? $value : '';
}

/**
 * The src from a pasted <script> tag, or the URL itself.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function itpulse_sanitize_script_src( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/src\s*=\s*["\']([^"\']+)["\']/i', $value, $match ) ) {
		$value = $match[1];
	}
	return esc_url_raw( $value, array( 'https', 'http' ) );
}

/**
 * Whether analytics should run for this request.
 *
 * @return bool
 */
function itpulse_track_this_request() {
	if ( is_admin() || is_preview() || is_customize_preview() ) {
		return false;
	}
	return ! ( itpulse_setting( 'analytics_skip', 1 ) && current_user_can( 'edit_posts' ) );
}

/* ---------- Analytics and consent ---------- */

add_action(
	'wp_head',
	function () {
		$ga4     = (string) itpulse_setting( 'ga4_id' );
		$gtm     = (string) itpulse_setting( 'gtm_id' );
		$consent = (bool) itpulse_setting( 'consent_enabled' );
		if ( ( '' === $ga4 && '' === $gtm ) || ! itpulse_track_this_request() ) {
			return;
		}

		// The data layer and consent defaults must exist before any tag runs.
		$setup = 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}';
		if ( $consent ) {
			$setup .= "gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',wait_for_update:500});";
			$setup .= "if(/(?:^|; )itp_consent=granted/.test(document.cookie)){gtag('consent','update',{ad_storage:'granted',ad_user_data:'granted',ad_personalization:'granted',analytics_storage:'granted'});}";
		}
		echo '<script>' . $setup . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string.

		$tags = '';
		if ( '' !== $gtm ) {
			$tags .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $gtm ) . "');</script>\n";
		} else {
			$tags .= '<script async src="' . esc_url( 'https://www.googletagmanager.com/gtag/js?id=' . $ga4 ) . '"></script>' . "\n";
			$tags .= "<script>gtag('js',new Date());gtag('config','" . esc_js( $ga4 ) . "');</script>\n";
		}
		echo itpulse_setting( 'analytics_delay' ) ? itpulse_delay_script_tags( $tags ) : $tags; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	},
	3
);

add_action(
	'wp_body_open',
	function () {
		$gtm = (string) itpulse_setting( 'gtm_id' );
		if ( '' !== $gtm && itpulse_track_this_request() && ! itpulse_setting( 'analytics_delay' ) ) {
			printf(
				'<noscript><iframe src="%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n",
				esc_url( 'https://www.googletagmanager.com/ns.html?id=' . $gtm )
			);
		}
	},
	1
);

add_action(
	'wp_footer',
	function () {
		if ( ! itpulse_setting( 'consent_enabled' ) || is_admin() ) {
			return;
		}
		$policy = (string) itpulse_setting( 'consent_policy' );
		if ( '' === $policy ) {
			$policy = get_privacy_policy_url();
		}
		?>
		<div id="itp-consent" class="itp-consent" role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'Cookie consent', 'itpulse' ); ?>" hidden>
			<p class="itp-consent__text">
				<?php echo esc_html( (string) itpulse_setting( 'consent_message' ) ); ?>
				<?php if ( '' !== $policy ) : ?>
					<a href="<?php echo esc_url( $policy ); ?>"><?php esc_html_e( 'Learn more', 'itpulse' ); ?></a>
				<?php endif; ?>
			</p>
			<div class="itp-consent__actions">
				<button type="button" class="itp-consent__btn itp-consent__btn--reject" data-consent="denied"><?php echo esc_html( (string) itpulse_setting( 'consent_reject' ) ); ?></button>
				<button type="button" class="itp-consent__btn itp-consent__btn--accept" data-consent="granted"><?php echo esc_html( (string) itpulse_setting( 'consent_accept' ) ); ?></button>
			</div>
		</div>
		<?php
	},
	6
);

/* ---------- Chat widget ---------- */

add_action(
	'wp_footer',
	function () {
		$src = (string) itpulse_setting( 'chatbot_src' );
		if ( '' === $src || is_admin() ) {
			return;
		}
		$tag = '<script src="' . esc_url( $src ) . '" async></script>' . "\n";
		echo itpulse_setting( 'chatbot_delay', 1 ) ? itpulse_delay_script_tags( $tag ) : $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	},
	30
);

/* ---------- Custom code ---------- */

add_action(
	'wp_head',
	function () {
		echo (string) itpulse_setting( 'code_head' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- saved only by users with unfiltered_html.
	},
	99
);
add_action(
	'wp_body_open',
	function () {
		echo (string) itpulse_setting( 'code_body' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- saved only by users with unfiltered_html.
	},
	5
);
add_action(
	'wp_footer',
	function () {
		echo (string) itpulse_setting( 'code_footer' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- saved only by users with unfiltered_html.
	},
	99
);

/* ---------- External links ---------- */

add_filter(
	'the_content',
	function ( $content ) {
		if ( ! itpulse_setting( 'external_new_tab' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) || false === strpos( $content, '<a' ) ) {
			return $content;
		}
		$home = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$tags = new WP_HTML_Tag_Processor( $content );
		while ( $tags->next_tag( 'a' ) ) {
			$href = (string) $tags->get_attribute( 'href' );
			$host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
			if ( '' === $host || ! preg_match( '#^https?://#i', $href ) || $host === $home || '.' . $home === substr( $host, -strlen( '.' . $home ) ) ) {
				continue;
			}
			$tags->set_attribute( 'target', '_blank' );
			$rel = array_filter( explode( ' ', (string) $tags->get_attribute( 'rel' ) ) );
			$tags->set_attribute( 'rel', implode( ' ', array_unique( array_merge( $rel, array( 'noopener' ) ) ) ) );
		}
		return $tags->get_updated_html();
	},
	20
);
