<?php
/**
 * Title: Opening hours
 * Slug: itpulse/hours
 * Categories: itpulse, contact
 * Keywords: hours, opening times, schedule
 * Description: Opening hours of the main location with its phone number.
 *
 * @package ITPulse
 */
?>
<!-- wp:group {"className":"is-style-itp-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-itp-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Opening hours', 'itpulse' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:itpulse/opening-hours /-->

<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"itpulse/location","args":{"location":1,"key":"phone"}}}}} -->
<p></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
