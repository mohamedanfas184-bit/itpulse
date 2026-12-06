# ITPulse

A full site editing (block) WordPress theme with a business settings panel,
Block Bindings for business details, and self-hosted updates from GitHub.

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

## Publishing updates

### One-time setup

1. Install Git: <https://git-scm.com/download/win>
2. Create a **public** GitHub repository, for example `itpulse`.
3. In this folder:
   ```powershell
   git init -b main
   git add .
   git commit -m "ITPulse 0.1.0"
   git remote add origin https://github.com/YOUR-USER/itpulse.git
   git push -u origin main
   ```
4. Tell sites where updates come from, either:
   - in `functions.php`: `define( 'ITPULSE_UPDATE_REPO', 'YOUR-USER/itpulse' );`
     (ships to every site with the next release), or
   - per site: Appearance → ITPulse → Updates → GitHub repository.

### Each release

```powershell
powershell -ExecutionPolicy Bypass -File bin\release.ps1 -Version 0.2.0
```

This bumps `Version:` in `style.css`, commits, tags `v0.2.0` and pushes. The
GitHub workflow checks the tag matches `style.css`, builds `itpulse.zip` and
publishes the release. Sites see the update within six hours, or straight
away with **Check now** on the Updates tab.

Never reuse or lower a version number: sites only update to a higher one.
