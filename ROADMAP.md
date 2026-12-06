# ITPulse roadmap

The goal is to match the feature set of the previous theme, written fresh.
Where WordPress core now does the job, use core instead of rebuilding it.

Each stage adds its files under `inc/` and its settings through
`itpulse_settings_schema`.

## Stage 1: Foundation ✅ (0.1.0)
- Theme shell: `theme.json`, templates, header and footer parts
- Settings framework (schema-driven tabs, Material-style admin)
- Business, Branding, Social tabs; brand colours feed the palette
- `itpulse/business` Block Bindings source
- Self-hosted updates from GitHub releases, plus release workflow and script

## Stage 2: Locations & local SEO ✅ (0.2.0)
- Locations tab: any number of locations with address, phone, map, booking
  link and weekly opening hours (`inc/locations.php`)
- `itpulse/location` bindings source; Opening hours, Locations and Map blocks
- schema.org `LocalBusiness` graph with hours, geo and branches; per-page
  description, noindex and custom JSON-LD; verification meta tags
  (`inc/seo.php`). Steps aside when an SEO plugin is active.

## Stage 3: Header, navigation & layout ✅ (0.2.0)
- Sticky header, mobile action dock (call / directions / book), back to top
  (`inc/header.php`). The menu itself is core's Navigation block.
- Breadcrumbs (with BreadcrumbList schema), table of contents, social icons
- Block styles instead of custom blocks: FAQ (details + FAQPage schema),
  card, slider, reveal on scroll, image shadow; heading anchors
- Lite YouTube/Vimeo embeds on the core Embed block (`inc/embeds.php`)
- Patterns: page banner, contact, FAQ, call to action, hours

## Stage 4: Design system ✅ (0.2.0)
- Colour variations (ocean, forest, sunset, graphite) and section styles
  (brand, soft, dark). Fonts through the core Font Library.
- Hide on phone / tablet / desktop for every block, configurable breakpoints,
  focus ring (`inc/design.php`)

## Stage 5: Performance ✅ (0.2.0)
- Lean `<head>`, no emoji / jQuery Migrate / Dashicons for visitors,
  Heartbeat control, speculative loading, inline CSS threshold
- Delay chosen scripts until the first interaction
- WebP output and maximum image size (`inc/performance.php`)
- Lazy loading and `fetchpriority` come from core

## Stage 6: Integrations & compliance ✅ (0.2.0)
- GA4 / GTM with Consent Mode v2 and a cookie banner, click tracking for
  calls, emails and directions, chatbot loader, custom code, external links
  in a new tab (`inc/integrations.php`)
- Privacy policy and accessibility statement patterns (replace the remote
  policy pages)

## Stage 7: Blog ✅ (0.2.0)
- Read time, word count and "updated" date via `itpulse/post` bindings
- Related posts block; load more through core's enhanced pagination

## Stage 8: Admin tools ✅ (0.2.0)
- Appearance → ITPulse Tools: bulk page creator, find in site, site audit,
  PageSpeed check (`inc/tools.php`). Schema editor lives in the page's SEO box.

## Stage 9: AI ✅ (0.2.0)
- Claude API: write, improve, meta description, internal link suggestions in
  the editor; alt text for images on upload or on demand (`inc/ai.php`)

## Stage 10: Smart post links ✅ (0.3.0)
- Pick pages, posts or custom post types from a dropdown in the editor
  instead of typing URLs (`inc/post-links.php`). Stores the post ID, so links
  auto-update if the post slug changes. Shows a warning if the post is deleted.

## Next
- Test every feature in a browser on a staging site
- Lazy-load and preload enhancements (backgrounds, hero images, priority logo)
- Missing ekwa features: phone/address dropdowns, icon, inline SVG, card link,
  conditions, hero video, reviews, share button, sitemap, back to category,
  reveal on click, load-more rows
- Translations (`languages/itpulse.pot`)
- Legacy-site importer and ekwa converter: only if still needed
