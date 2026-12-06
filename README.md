# ITPulse

A full site editing (block) WordPress theme for local businesses: business
and location settings, local SEO schema, performance and privacy options,
self-hosted updates from GitHub, and Claude-powered writing
tools in the editor.

Requires WordPress 6.6+ and PHP 7.4+. Licensed GPL-2.0-or-later.

## Layout

| Path | What it is |
|---|---|
| `functions.php` | Bootstrap: constants, then loads `inc/` |
| `inc/settings.php` | Settings framework: schema, page, field rendering, sanitising |
| `inc/settings-schema.php` | The core tabs: Business, Branding, Social, Updates |
| `inc/business.php` | `itpulse/business` Block Bindings source |
| `inc/setup.php` | Theme supports, assets, brand-colour palette override |
| `inc/updater.php` | Update checks against GitHub releases |
| `inc/locations.php` | Locations tab, opening hours, `itpulse/location` bindings |
| `inc/seo.php` | LocalBusiness schema, verification tags, per-page SEO box |
| `inc/blocks.php` | Registers `blocks/*`, block styles, FAQ schema, heading anchors |
| `inc/header.php` | Sticky header, mobile dock, back to top |
| `inc/design.php` | Breakpoints, hide-on-device for every block |
| `inc/performance.php` | Head clean-up, delayed scripts, image options |
| `inc/embeds.php` | Lightweight YouTube/Vimeo embeds |
| `inc/integrations.php` | Analytics, consent banner, chatbot, custom code |
| `inc/blog.php` | Read time, related posts, `itpulse/post` bindings |
| `inc/tools.php` | Appearance → ITPulse Tools |
| `inc/ai.php` | Claude API features and REST routes |
| `blocks/` | Dynamic blocks (each `block.json` + `render.php`) |
| `patterns/`, `styles/` | Block patterns, colour and section style variations |
| `theme.json`, `templates/`, `parts/` | Design tokens and block templates |
| `assets/` | Admin and front-end CSS/JS |
| `.github/workflows/release.yml` | Builds `itpulse.zip` and publishes a release when a tag is pushed |
| `bin/release.ps1` | Bump version, tag and push in one step |

## Adding a feature

Put it in its own file under `inc/`, require it from `functions.php`, and add
any settings through the `itpulse_settings_schema` filter. The format is
documented at the top of `inc/settings.php`. Read values with
`itpulse_setting( 'key' )`.

## Showing business details in blocks

Any paragraph, heading or button can be bound to a business detail:

```html
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"itpulse/business","args":{"key":"phone"}}}}} -->
<p></p>
<!-- /wp:paragraph -->
```

Keys: `business_name`, `tagline`, `phone`, `phone_link`, `email`, `email_link`,
`address`, `copyright`, `social_facebook`, `social_instagram`, `social_x`,
`social_linkedin`, `social_youtube`, `social_tiktok`.

Use source `itpulse/location` with args `{"location":2,"key":"phone"}` for a
specific location, and `itpulse/post` with `read_time`, `word_count` or
`updated` inside a post template.

## AI features

Add a Claude API key in Appearance → ITPulse → AI (or define
`ITPULSE_ANTHROPIC_KEY` in `wp-config.php`). The key stays on the server;
requests go from WordPress straight to the Claude API, limited per day by the
setting on that tab.

## Publishing updates

Updates come from <https://github.com/mohamedanfas184-bit/itpulse> releases
(`ITPULSE_UPDATE_REPO` in `functions.php`).

### Each release

```powershell
powershell -ExecutionPolicy Bypass -File bin\release.ps1 -Version 0.2.0
```

This bumps `Version:` in `style.css`, commits, tags `v0.2.0` and pushes. The
GitHub workflow checks the tag matches `style.css`, builds `itpulse.zip` and
publishes the release. Sites see the update within six hours, or straight
away with **Check now** on the Updates tab.

Never reuse or lower a version number: sites only update to a higher one.
