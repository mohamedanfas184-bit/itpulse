# ITPulse roadmap

The goal is to match the feature set of the previous theme, written fresh.
Where WordPress core now does the job, use core instead of rebuilding it.

Each stage adds its files under `inc/`, its settings through
`itpulse_settings_schema`, and ships as its own release.

## Stage 1: Foundation ✅ (0.1.0)
- Theme shell: `theme.json`, templates, header and footer parts
- Settings framework (schema-driven tabs, Material-style admin)
- Business, Branding, Social tabs; brand colours feed the palette
- `itpulse/business` Block Bindings source (replaces separate phone,
  address and copyright blocks)
- Self-hosted updates from GitHub releases, plus release workflow and script

## Stage 2: Locations & local SEO
- Multiple locations with address, phone, map link and opening hours
- schema.org `LocalBusiness` / `Organization` JSON-LD
- Search Console and other verification meta tags
- Click-to-call tracking-friendly phone links

## Stage 3: Header, navigation & layout blocks
- Desktop/mobile header, mobile menu and dock
- Page banner with title and breadcrumbs
- Prefer core blocks with block styles and variations over custom blocks.
  Build custom blocks only where core falls short: FAQ with schema, slider,
  lite YouTube/Vimeo embeds, map, icon, table of contents, reveal

## Stage 4: Design system
- Fonts via the core Font Library (self-hosted, no custom loader)
- Design tokens UI on top of `theme.json` and Global Styles
- Responsive breakpoints

## Stage 5: Performance
- Image loading (lazy, `fetchpriority`, preload hero), WebP conversion
- Critical/inline CSS, deferred and delayed scripts, lean `<head>`
- PageSpeed audit screen

## Stage 6: Integrations & compliance
- Analytics (GA4/GTM), cookie consent, chatbot loader, external-link handling
- Accessibility checks (core already prints a skip link for block themes)

## Stage 7: Blog
- Related posts, read time, recent posts, load more

## Stage 8: Admin tools
- Bulk page creator, find in site, schema editor
- Site and page audits

## Stage 9: AI features
- Provider settings, block generation, alt text, internal linking
- Look at core's AI and Abilities APIs before building our own

## Leaving out or replacing
These depended on the previous vendor's own services:
- Remote policy pages (`policies.ekwa.com`): replace with local policy
  page patterns
- Hosted chatbot default URL: make it a plain configurable script URL
- Legacy-site importer and converter: only if still needed
