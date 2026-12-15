=== Privacy Policy & Terms of Use ===
Contributors: lwangdu
Tags: privacy policy, terms of use, cookie consent, accessibility
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create editable policy drafts, scan for cookies, configure known services, and show an accessible consent banner.

== Description ==

Privacy Policy & Terms of Use creates editable draft pages and provides a compact consent interface with Functional, Analytics, and Marketing choices. It includes a local HTML scanner, an editable cookie inventory, a live cookie-policy shortcode, customizable banner design, Global Privacy Control handling, and automatic gating for common registered scripts and third-party embeds.

The plugin stores choices in the visitor's browser. It does not send telemetry or keep a server-side consent log.

Starter policies are not legal advice. Review them for your site, services, audience, and jurisdiction before publishing.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the ZIP.
2. Activate the plugin.
3. Open Settings > Privacy & Terms.
4. Review, edit, and publish the starter pages.
5. Configure the banner and select the published pages.
6. Run the scanner and review every suggested cookie and category.
7. Optionally add the Cookie policy block or `[pptu_cookie_policy]` to a policy page.

== Frequently Asked Questions ==

= Does this plugin make my site legally compliant? =

No. It supplies technical controls and editable starter language, not legal advice or a compliance guarantee.

= Does it automatically block every cookie? =

No. Enable blocking and individual services under Services. The plugin recognizes common external scripts registered through WordPress and known iframes in filtered post content. Arbitrary inline scripts, pixels, tag-manager payloads, and third-party output may require the documented PHP API or a separate integration.

= Does the scanner execute JavaScript? =

No. The self-hosted scanner reads same-site HTML and response cookie headers. Use a fresh browser session for a complete JavaScript-created cookie audit.

= Where is consent stored? =

In a necessary browser cookie named `pptu_consent`. This version does not create a server-side consent log.

= Are policy pages deleted on uninstall? =

No. Policy pages are site content and may contain administrator edits, so uninstall removes plugin settings but retains the pages.

== Changelog ==

= 1.2.0 =

* Gate grouped scripts in order, validate stored choices, and prioritize active Global Privacy Control.
* Remove accessible documented optional cookies when visitors withdraw consent.
* Add settings tabs, a live preview, locale overrides, a compact banner, and keyboard and mobile improvements.
* Add the Cookie policy block, unclassified cookies, inventory limits, scan progress and ten recent scan summaries.

= 1.1.1 =

* Added safe settings migration and opt-in defaults for automatic blocking.
* Fixed starter-page block formatting and banner color contrast safeguards.
* Added cookie domains to the public cookie-policy table.

= 1.1.0 =

* Added local website scanning and reviewable cookie inventory.
* Added automatic detection and blocking for common registered scripts.
* Added local placeholders for known third-party embeds.
* Added banner layout, position, color, and action-label settings.
* Added Global Privacy Control handling and `[pptu_cookie_policy]`.

= 1.0.0 =

* Initial release with starter drafts, settings, accessible preferences, versioned consent, and optional-script categorization.

== Privacy ==

This plugin stores the visitor's policy version, consent timestamp, and optional-category choices in the `pptu_consent` cookie. It stores scanner results and the administrator-edited cookie inventory in WordPress options. It does not send that information to a separate service and does not retain scanned cookie values.
