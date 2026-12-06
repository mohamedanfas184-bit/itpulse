<?php
/**
 * Title: Contact and map
 * Slug: itpulse/contact
 * Categories: itpulse, contact
 * Keywords: contact, address, map, hours, locations
 * Description: Location details and opening hours beside a map.
 *
 * @package ITPulse
 */
?>
<!-- wp:group {"align":"wide","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignwide"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Visit us', 'itpulse' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:itpulse/locations {"location":1} /--></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:itpulse/map /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
