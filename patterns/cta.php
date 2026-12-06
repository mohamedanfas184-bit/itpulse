<?php
/**
 * Title: Call to action
 * Slug: itpulse/cta
 * Categories: itpulse, call-to-action
 * Keywords: cta, call, book, contact
 * Description: A brand-coloured band with a heading and Call / Book buttons.
 *
 * @package ITPulse
 */
?>
<!-- wp:group {"align":"full","className":"is-style-section-brand","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull is-style-section-brand"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center"><?php esc_html_e( 'Ready to get started?', 'itpulse' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php esc_html_e( 'Talk to our team today. We usually reply within one business day.', 'itpulse' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-fill","metadata":{"bindings":{"url":{"source":"itpulse/location","args":{"location":1,"key":"phone_link"}}}}} -->
<div class="wp-block-button is-style-fill"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Call us', 'itpulse' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"itpulse/location","args":{"location":1,"key":"booking_url"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Book online', 'itpulse' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
