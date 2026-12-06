<?php
/**
 * Settings framework.
 *
 * All settings live in one option (`itpulse_settings`). The page is built from
 * a schema of tabs → sections → fields that modules extend through the
 * `itpulse_settings_schema` filter:
 *
 *     add_filter( 'itpulse_settings_schema', function ( $tabs ) {
 *         $tabs['blog'] = array(
 *             'label'    => __( 'Blog', 'itpulse' ),
 *             'icon'     => 'admin-post',          // Dashicon name.
 *             'order'    => 40,                    // Lower comes first.
 *             'sections' => array(
 *                 array(
 *                     'title'  => __( 'Related posts', 'itpulse' ),
 *                     'fields' => array(
 *                         'related_count' => array( 'type' => 'number', 'label' => __( 'How many', 'itpulse' ), 'default' => 3, 'min' => 1, 'max' => 12 ),
 *                     ),
 *                 ),
 *             ),
 *         );
 *         return $tabs;
 *     } );
 *
 * Read a value anywhere with itpulse_setting( 'related_count' ).
 *
 * Field types: text, email, url, tel, number, textarea, checkbox, select,
 * color, media, password (write-only, kept when left blank). A field may give
 * its own 'sanitize' callback; a section may give a 'render' callback for
 * markup that is not a plain field.
 *
 * @package ITPulse
 */

defined( 'ABSPATH' ) || exit;

define( 'ITPULSE_OPTION', 'itpulse_settings' );
define( 'ITPULSE_SETTINGS_PAGE', 'itpulse-settings' );

/**
 * The settings schema, tabs sorted by their 'order'.
 *
 * @return array<string, array>
 */
function itpulse_settings_schema() {
	$tabs = (array) apply_filters( 'itpulse_settings_schema', array() );
	uasort(
		$tabs,
		function ( $a, $b ) {
			return ( isset( $a['order'] ) ? (int) $a['order'] : 50 ) <=> ( isset( $b['order'] ) ? (int) $b['order'] : 50 );
		}
	);
	return $tabs;
}

/**
 * Every field in the schema, keyed by setting name, with defaults filled in.
 *
 * @return array<string, array>
 */
function itpulse_settings_fields() {
	$fields = array();
	foreach ( itpulse_settings_schema() as $tab ) {
		foreach ( (array) ( $tab['sections'] ?? array() ) as $section ) {
			foreach ( (array) ( $section['fields'] ?? array() ) as $key => $field ) {
				$fields[ $key ] = wp_parse_args(
					$field,
					array(
						'type'    => 'text',
						'label'   => '',
						'default' => '',
					)
				);
			}
		}
	}
	return $fields;
}

/**
 * Read one setting: the saved value, else the field's default, else $fallback.
 *
 * @param string $key      Setting name.
 * @param mixed  $fallback Returned when nothing is saved and the field has no default.
 * @return mixed
 */
function itpulse_setting( $key, $fallback = '' ) {
	$values = get_option( ITPULSE_OPTION, array() );
	if ( is_array( $values ) && array_key_exists( $key, $values ) ) {
		return $values[ $key ];
	}
	// The schema holds translated labels; building it before `init` would load
	// translations too early, so defaults are only looked up from then on.
	if ( ! did_action( 'init' ) ) {
		return $fallback;
	}
	$fields = itpulse_settings_fields();
	if ( isset( $fields[ $key ] ) && '' !== $fields[ $key ]['default'] ) {
		return $fields[ $key ]['default'];
	}
	return $fallback;
}

/**
 * The settings page URL, optionally opened on a tab.
 *
 * @param string $tab Tab slug.
 * @return string
 */
function itpulse_settings_url( $tab = '' ) {
	$args = array( 'page' => ITPULSE_SETTINGS_PAGE );
	if ( '' !== $tab ) {
		$args['tab'] = $tab;
	}
	return add_query_arg( $args, admin_url( 'themes.php' ) );
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'itpulse_settings_group',
			ITPULSE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'itpulse_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);

/**
 * Sanitise a submitted settings array against the schema.
 *
 * Values not in the submission are kept, so code that saves a few keys does
 * not wipe the rest. An unticked checkbox sends nothing, so on a submission
 * from the settings page (marked by __form) a missing checkbox means "off".
 *
 * @param mixed $input Submitted values.
 * @return array
 */
function itpulse_sanitize_settings( $input ) {
	$input   = is_array( $input ) ? $input : array();
	$stored  = get_option( ITPULSE_OPTION, array() );
	$clean   = is_array( $stored ) ? $stored : array();
	$is_form = ! empty( $input['__form'] );

	foreach ( itpulse_settings_fields() as $key => $field ) {
		if ( 'password' === $field['type'] && ! empty( $input[ $key . '__clear' ] ) ) {
			unset( $clean[ $key ] );
			continue;
		}
		if ( ! array_key_exists( $key, $input ) ) {
			if ( $is_form && 'checkbox' === $field['type'] ) {
				$clean[ $key ] = 0;
			}
			continue;
		}
		// A secret is never printed back into the form, so blank means "unchanged".
		if ( 'password' === $field['type'] && '' === trim( (string) $input[ $key ] ) ) {
			continue;
		}
		$clean[ $key ] = itpulse_sanitize_field( $input[ $key ], $field );
	}

	return $clean;
}

/**
 * Sanitise one value for its field type.
 *
 * @param mixed $value Raw value.
 * @param array $field Field definition.
 * @return mixed
 */
function itpulse_sanitize_field( $value, $field ) {
	if ( isset( $field['sanitize'] ) && is_callable( $field['sanitize'] ) ) {
		return call_user_func( $field['sanitize'], $value, $field );
	}
	if ( is_array( $value ) ) {
		return $field['default'];
	}
	$value = (string) $value;

	switch ( $field['type'] ) {
		case 'checkbox':
			return '' === $value || '0' === $value ? 0 : 1;
		case 'email':
			return sanitize_email( $value );
		case 'url':
			return esc_url_raw( trim( $value ) );
		case 'tel':
			return trim( preg_replace( '/[^0-9+()\-.\s]/', '', $value ) );
		case 'number':
			if ( ! is_numeric( $value ) ) {
				return $field['default'];
			}
			$number = $value + 0;
			if ( isset( $field['min'] ) ) {
				$number = max( $field['min'], $number );
			}
			if ( isset( $field['max'] ) ) {
				$number = min( $field['max'], $number );
			}
			return $number;
		case 'select':
			$choices = (array) ( $field['choices'] ?? array() );
			return array_key_exists( $value, $choices ) ? $value : $field['default'];
		case 'color':
			$color = sanitize_hex_color( $value );
			return $color ? $color : '';
		case 'media':
			return absint( $value );
		case 'textarea':
			return sanitize_textarea_field( $value );
		case 'password':
			return trim( sanitize_text_field( $value ) );
		default:
			return sanitize_text_field( $value );
	}
}

/* -------------------------------------------------------------------------
 * Admin page
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_theme_page(
			__( 'ITPulse Settings', 'itpulse' ),
			__( 'ITPulse', 'itpulse' ),
			'manage_options',
			ITPULSE_SETTINGS_PAGE,
			'itpulse_render_settings_page'
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'appearance_page_' . ITPULSE_SETTINGS_PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'itpulse-admin', ITPULSE_URI . '/assets/css/admin.css', array( 'dashicons' ), (string) filemtime( ITPULSE_DIR . '/assets/css/admin.css' ) );
		wp_enqueue_script( 'itpulse-admin', ITPULSE_URI . '/assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), (string) filemtime( ITPULSE_DIR . '/assets/js/admin.js' ), true );
		wp_localize_script(
			'itpulse-admin',
			'itpulseAdmin',
			array(
				'mediaTitle'  => __( 'Choose an image', 'itpulse' ),
				'mediaButton' => __( 'Use this image', 'itpulse' ),
			)
		);
	}
);

/**
 * Render Appearance → ITPulse.
 */
function itpulse_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$tabs   = itpulse_settings_schema();
	$values = get_option( ITPULSE_OPTION, array() );
	$values = is_array( $values ) ? $values : array();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab choice.
	$active = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	if ( ! isset( $tabs[ $active ] ) ) {
		$active = (string) key( $tabs );
	}
	?>
	<div class="wrap itp-wrap">
		<header class="itp-header">
			<span class="itp-header__mark dashicons dashicons-heart" aria-hidden="true"></span>
			<div>
				<h1 class="itp-header__title"><?php esc_html_e( 'ITPulse', 'itpulse' ); ?></h1>
				<p class="itp-header__meta">
					<?php
					/* translators: %s: theme version number. */
					printf( esc_html__( 'Theme settings · version %s', 'itpulse' ), esc_html( ITPULSE_VERSION ) );
					?>
				</p>
			</div>
		</header>

		<?php
		// Not under Settings, so WordPress does not print the "Settings saved" notice itself.
		settings_errors();
		do_action( 'itpulse_settings_notices' );
		?>

		<nav class="itp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'itpulse' ); ?>">
			<?php foreach ( $tabs as $slug => $tab ) : ?>
				<a
					href="<?php echo esc_url( itpulse_settings_url( $slug ) ); ?>"
					class="itp-tab<?php echo $slug === $active ? ' is-active' : ''; ?>"
					role="tab"
					id="itp-tab-<?php echo esc_attr( $slug ); ?>"
					aria-controls="itp-pane-<?php echo esc_attr( $slug ); ?>"
					aria-selected="<?php echo $slug === $active ? 'true' : 'false'; ?>"
					tabindex="<?php echo $slug === $active ? '0' : '-1'; ?>"
					data-tab="<?php echo esc_attr( $slug ); ?>"
				>
					<span class="dashicons dashicons-<?php echo esc_attr( $tab['icon'] ?? 'admin-generic' ); ?>" aria-hidden="true"></span>
					<span><?php echo esc_html( $tab['label'] ?? $slug ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>

		<form method="post" action="options.php" class="itp-form" novalidate>
			<?php settings_fields( 'itpulse_settings_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( ITPULSE_OPTION ); ?>[__form]" value="1" />

			<?php foreach ( $tabs as $slug => $tab ) : ?>
				<div
					class="itp-pane"
					id="itp-pane-<?php echo esc_attr( $slug ); ?>"
					role="tabpanel"
					aria-labelledby="itp-tab-<?php echo esc_attr( $slug ); ?>"
					data-tab="<?php echo esc_attr( $slug ); ?>"
					<?php echo $slug === $active ? '' : 'hidden'; ?>
				>
					<?php foreach ( (array) ( $tab['sections'] ?? array() ) as $section ) : ?>
						<section class="itp-card">
							<?php if ( ! empty( $section['title'] ) ) : ?>
								<h2 class="itp-card__title"><?php echo esc_html( $section['title'] ); ?></h2>
							<?php endif; ?>
							<?php if ( ! empty( $section['description'] ) ) : ?>
								<p class="itp-card__intro"><?php echo wp_kses_post( $section['description'] ); ?></p>
							<?php endif; ?>
							<?php
							if ( isset( $section['render'] ) && is_callable( $section['render'] ) ) {
								call_user_func( $section['render'], $values );
							}
							foreach ( (array) ( $section['fields'] ?? array() ) as $key => $field ) {
								itpulse_render_field( $key, $field, $values );
							}
							?>
						</section>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<div class="itp-savebar">
				<?php submit_button( __( 'Save changes', 'itpulse' ), 'primary itp-btn itp-btn--filled', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
}

/**
 * Render one field row.
 *
 * @param string $key    Setting name.
 * @param array  $field  Field definition.
 * @param array  $values Saved settings.
 */
function itpulse_render_field( $key, $field, $values ) {
	$field = wp_parse_args(
		$field,
		array(
			'type'        => 'text',
			'label'       => '',
			'description' => '',
			'default'     => '',
			'placeholder' => '',
		)
	);
	$id    = 'itp-' . $key;
	$name  = ITPULSE_OPTION . '[' . $key . ']';
	$value = array_key_exists( $key, $values ) ? $values[ $key ] : $field['default'];
	$type  = $field['type'];
	$desc  = '' !== $field['description'] ? ' aria-describedby="' . esc_attr( $id . '-desc' ) . '"' : '';
	?>
	<div class="itp-field itp-field--<?php echo esc_attr( $type ); ?>">
		<div class="itp-field__label">
			<?php if ( 'checkbox' === $type ) : ?>
				<span id="<?php echo esc_attr( $id . '-label' ); ?>"><?php echo esc_html( $field['label'] ); ?></span>
			<?php else : ?>
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<?php endif; ?>
		</div>
		<div class="itp-field__control">
			<?php
			switch ( $type ) {
				case 'textarea':
					printf(
						'<textarea id="%1$s" name="%2$s" rows="%3$d" placeholder="%4$s"%5$s>%6$s</textarea>',
						esc_attr( $id ),
						esc_attr( $name ),
						(int) ( $field['rows'] ?? 4 ),
						esc_attr( $field['placeholder'] ),
						$desc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
						esc_textarea( (string) $value )
					);
					break;

				case 'checkbox':
					?>
					<label class="itp-switch">
						<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" aria-labelledby="<?php echo esc_attr( $id . '-label' ); ?>" <?php checked( ! empty( $value ) ); ?><?php echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> />
						<span class="itp-switch__track" aria-hidden="true"></span>
					</label>
					<?php
					break;

				case 'select':
					printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					foreach ( (array) ( $field['choices'] ?? array() ) as $choice => $label ) {
						printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $choice ), selected( (string) $value, (string) $choice, false ), esc_html( $label ) );
					}
					echo '</select>';
					break;

				case 'color':
					printf(
						'<input type="text" class="itp-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="%4$s"%5$s />',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( (string) $value ),
						esc_attr( (string) $field['default'] ),
						$desc // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
					break;

				case 'media':
					$image = $value ? wp_get_attachment_image( (int) $value, 'medium', false, array( 'class' => 'itp-media__img' ) ) : '';
					?>
					<div class="itp-media" data-has-image="<?php echo $image ? '1' : '0'; ?>">
						<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" />
						<div class="itp-media__preview"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup. ?></div>
						<button type="button" class="button itp-btn itp-media__choose"><?php esc_html_e( 'Choose image', 'itpulse' ); ?></button>
						<button type="button" class="button itp-btn itp-btn--danger itp-media__remove"><?php esc_html_e( 'Remove', 'itpulse' ); ?></button>
					</div>
					<?php
					break;

				case 'password':
					$is_set = '' !== (string) $value;
					printf(
						'<input type="password" id="%1$s" name="%2$s" value="" autocomplete="new-password" placeholder="%3$s"%4$s />',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $is_set ? __( 'Saved. Leave blank to keep it.', 'itpulse' ) : $field['placeholder'] ),
						$desc // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
					if ( $is_set ) {
						printf(
							'<label class="itp-inline-check"><input type="checkbox" name="%1$s" value="1" /> %2$s</label>',
							esc_attr( ITPULSE_OPTION . '[' . $key . '__clear]' ),
							esc_html__( 'Remove the saved value', 'itpulse' )
						);
					}
					break;

				default:
					$input_type = in_array( $type, array( 'email', 'url', 'tel', 'number' ), true ) ? $type : 'text';
					$extra      = '';
					foreach ( array( 'min', 'max', 'step' ) as $attr ) {
						if ( isset( $field[ $attr ] ) ) {
							$extra .= sprintf( ' %s="%s"', $attr, esc_attr( (string) $field[ $attr ] ) );
						}
					}
					printf(
						'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s"%6$s%7$s />',
						esc_attr( $input_type ),
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( (string) $value ),
						esc_attr( $field['placeholder'] ),
						$extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
						$desc // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
			}
			?>
			<?php if ( '' !== $field['description'] ) : ?>
				<p class="itp-field__help" id="<?php echo esc_attr( $id . '-desc' ); ?>"><?php echo wp_kses_post( $field['description'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
