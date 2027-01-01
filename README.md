# Dayton Metro Chorus 2025

A WordPress block-theme child project based on the Dayton Metro Barbershop Chorus homepage.

## Requirements

- WordPress 6.7 or newer
- The Twenty Twenty-Five parent theme
- DMBC Tools for member-navigation behavior

## Install

This folder belongs at `wp-content/themes/dmbc-2025`. Activate **Dayton Metro Chorus 2025** under **Appearance > Themes**. The theme supplies its own front-page template, header, and footer; other templates inherit from Twenty Twenty-Five.

The front page reproduces the public site's welcome, upcoming-events link, member invitation, rehearsal details, and recent news sections. Update the navigation destinations in `parts/header.html` and `parts/footer.html` if the site's page slugs differ. Recent news is populated from WordPress posts. The included chorus logo is stored in `assets/dayton-metro-logo.jpg`.

## Font sizes

The Medium preset in `theme.json` is the font-size baseline, defined as `12pt` (16 CSS pixels). All other theme presets, body text, and stylesheet font sizes scale from it. Change Medium to resize the typography while preserving its proportions; spacing and layout dimensions remain independent.

## Members Only navigation

The header includes a native WordPress dropdown for **Members Only**. DMBC Tools supplies its member visibility, click behavior, and dynamic destinations. With that plugin active, the dropdown is visible only to logged-in users with the `um_member` role. Its links are **Learning Tracks**, **Song Lists**, **Member News**, **Roster**, **Admin**, and **Logoff**. Admin uses the site's WordPress dashboard URL; Logoff uses a nonce-protected WordPress logout URL and redirects to the homepage.

Update the page destinations in `parts/header.html` if needed. If the header has been customized in the Site Editor, reset that customization to use the theme's updated header. Navigation visibility does not replace access controls on the destination pages.

## DMBC Tools presentation

The theme owns the plugin's presentation: `assets/css/dmbc-tools.css` styles
public song lists and learning tracks, and `assets/css/dmbc-tools-admin.css`
styles its admin pages, widgets, and ticket printing. Assets use file-based
versions and load through WordPress's frontend and admin enqueue hooks.

`includes/dmbc-tools.php` also styles song-list and member-update emails through
the plugin's `dmbc_tools_email_html` filter. Email styles remain inline for
email-client compatibility; links, content, and recipient selection remain the
plugin's responsibility. Switching themes removes this custom presentation
without disabling plugin functionality.

## Tests

Install the development dependency with `composer install`, then run `composer test` and `composer lint`. The PHPUnit 13 test suite requires PHP 8.4 or newer; the theme itself supports PHP 8.0 or newer.
Email-inlining tests use the local WordPress core HTML parser. Set `WP_CORE_DIR`
when WordPress is installed outside the usual theme directory layout; these
tests are explicitly skipped if WordPress core is unavailable.

## IDE WordPress declarations

`composer install` includes `php-stubs/wordpress-stubs` as a development dependency. It provides WordPress function, class, and constant declarations for IDE completion and static analysis without replacing the test mocks or loading into the running site. Let your PHP language server index `vendor/php-stubs/wordpress-stubs`; reload the VS Code window if stale unknown-function warnings remain. Do not include or require the stub files at runtime.

## GitHub Actions

The active theme checks GitHub releases for updates every 12 hours and through WordPress's theme update screens. Newer versions appear under **Appearance > Themes** and **Dashboard > Updates**. Updates use the release ZIP containing runtime dependencies; run `composer install --no-dev` when installing from source to enable the updater.

Pull requests and pushes to `main` run PHP lint and the unit tests on PHP 8.4, and 8.5. Publishing a GitHub Release runs the same checks, installs production dependencies, then attaches a versioned archive such as `dmbc-2025-v1.2.zip`. Release versions support both major/minor and major/minor/patch formats; automatic releases preserve a newer version set in the theme header, then increment the patch on subsequent releases. The ZIP contains the theme preview (`screenshot.png`), presentation helpers, and updater dependency in a `dmbc-2025/` directory and can be installed from **Appearance > Themes > Add New > Upload Theme**. Install Twenty Twenty-Five before activating the child theme.

After validation, release packaging regenerates `CHANGELOG.md` from version tags and commit messages reachable from `main`, commits changes to `main`, and includes the same changelog in the ZIP. Automated changelog-update commits are omitted. Release tags outside `main` are rejected. The workflow token must be allowed to push to `main`, including through any branch protection rules.
