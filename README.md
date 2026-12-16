# Privacy Policy & Terms of Use

A self-hosted WordPress privacy toolkit that creates editable policy-page drafts, scans public site HTML, documents cookies, and provides a compact, accessible consent banner with automatic blocking for known optional services.

The starter text is not legal advice. Site owners must review their actual data practices, services, audience, and applicable laws before publishing either policy.

## Features

- Creates draft Privacy Policy and Terms of Use pages without publishing them automatically.
- Uses the WordPress Settings API and Privacy Policy Guide.
- Offers equally visible **Accept optional** and **Reject optional** actions.
- Provides Functional, Analytics, and Marketing preferences.
- Stores versioned consent only in the visitor's `pptu_consent` browser cookie.
- Keeps a persistent Privacy settings control after a decision.
- Can detect and gate common registered scripts such as Google Analytics, Google Tag Manager, Google Ads, Meta Pixel, Microsoft Clarity, Pinterest, reCAPTCHA, Stripe, and mapping or video services after an administrator enables automatic blocking.
- Replaces known YouTube, Vimeo, Google Maps, and reCAPTCHA iframes in post content with local placeholders until consent.
- Scans the home page and up to nine public pages for server-set cookies and known third-party services without sending scan data to an external API.
- Provides an editable cookie inventory and a live `[pptu_cookie_policy]` table.
- Supports compact bar or box layouts, top or bottom placement, editable colors, and custom action labels.
- Respects the browser Global Privacy Control signal by rejecting optional categories when enabled.
- Retains a manual API for categorizing additional external WordPress scripts.
- Retains edited policy pages when the plugin is uninstalled.

## Version 1.3.0

Under **Settings > Privacy & Terms**, check Privacy review for draft pages, disabled controls, unclassified cookies and scans with failures or older than 30 days. Use the regional guidance to update existing drafts manually. Review all purposes, recipients, retention periods, request channels and notices at collection.

**Your Privacy Choices** lets visitors opt out of sale or sharing or limit sensitive information use. Either choice suppresses all managed optional categories in the current browser. With GPC enabled, the browser signal or the Sec-GPC header overrides grants. Preserve the header and respect Vary at every cache. Use the `pptu_gpc_opt_out` WordPress action for signaled front-end requests and the `pptu:consent` browser event for saved choices. Check the signal and saved preferences separately on subsequent requests. Integrate accounts, vendors and other processing yourself. This plugin cannot enforce restrictions outside the integrations it controls.

Cookie details appear before consent. The browser stores the visitor’s decision in a cookie that includes the plugin version, configuration revision, source, GPC and restriction flags. This editable browser record expires with the cookie and provides no independent audit trail. Older grants without a matching revision require a new choice. Explicit restrictions persist across revisions until changed or expired. Update the policy version when policy text or processing changes. The revision does not hash external policy pages.

To accept access and erasure requests, add `[pptu_privacy_request]` to a reviewed page, publish it and select it under Policy pages. Bypass page caching for the form. WordPress stores the email and request, sends a confirmation link and leaves fulfillment to administrators in **Tools**. Check delivery and arrange alternatives for corrections, authorized agents and other requests. The submission limit uses a 15-minute transient counter keyed by a salted address hash. Set appropriate retention for core requests and mail logs. Uninstall leaves WordPress requests intact.

## Banner and inventory settings

Settings now has five tabs. Under Consent banner, preview the base message, layout, position, colors and actions. Enter a WordPress locale such as es_ES and translated text, then save to add another locale. Blank fields inherit the base text. Clear the locale to remove a translation. The pptu_banner_text filter receives the resolved text, field key and locale. Other interface strings use WordPress translation catalogs.

Under Services, enable the relevant blocking switches and check individual services. Review payment and form dependencies first. Inventory categories describe cookies and control cleanup. They do not enable blocking. On withdrawal the plugin tries to expire matching browser-readable first-party cookies at the root and site paths. Set the domain for parent-domain cookies and use a trailing asterisk only for specific prefixes such as _ga_*. Third-party, HttpOnly, protected session and other-path cookies may remain.

Save changes before scanning. An indeterminate progress bar runs during the scan. The latest ten summaries include dates, page counts and additions. Unrecognized response cookies start as Unclassified. Review all entries because the Cookie policy block and shortcode display the live inventory including unclassified rows. At 100 entries, new suggestions are skipped.

## Setup

1. Activate the plugin.
2. Go to **Settings > Privacy & Terms**.
3. Review and edit both starter pages, replacing every placeholder.
4. Publish the pages when they are ready.
5. Select the published pages and configure the banner, automatic blocking, and known-service categories.
6. Run the local website scanner and review every added cookie row.
7. Add `[pptu_cookie_policy]` to the appropriate policy page if you want a live categorized inventory.

Only published policy pages appear in the front-end consent interface.

## Website scanner

The scanner requests only URLs generated by the current WordPress site: the home page and up to nine recently modified published pages. It records cookie names, domains, and durations from HTTP response headers and detects known service signatures in scripts, iframes, and HTML. Cookie values are never stored.

This local scanner does not execute page JavaScript and is not a substitute for browser developer tools or a fresh-visitor cookie inspection. Review the inventory manually after every scan.

## Automatic blocking

Automatic blocking is disabled by default. After an administrator reviews and enables it, known external scripts printed through WordPress's script loader are converted to inert `text/plain` templates until the visitor grants their configured category. Known third-party iframes in filtered post content can be converted to local `srcdoc` placeholders. Administrators can enable or disable each known service and assign its category under **Settings > Privacy & Terms**.

Automatic detection is signature-based. Test every supported service after changing a theme, analytics plugin, tag manager, page builder, or caching layer.

## Additional script API

Register and enqueue an external script through WordPress, then categorize its handle before WordPress prints it:

```php
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script(
			'site-analytics',
			'https://example.com/analytics.js',
			array(),
			null,
			true
		);

		pptu_register_consent_script( 'site-analytics', 'analytics' );
	},
	20
);
```

Supported categories are `functional`, `analytics`, and `marketing`. The script is emitted as an inert template and activated in the browser only after matching consent.

Important limitations:

- Automatic blocking covers known external scripts registered through WordPress and recognized external scripts, inline signatures and iframes in filtered post, block and widget content. It cannot safely rewrite every arbitrary inline script, pixel, tag-manager payload, header/footer injection, or page-builder output.
- Before and after scripts in the same WordPress script tag group run in order after consent. Separately printed code, including localization data, is outside that group.
- Revoking previously granted consent reloads the page. The plugin cannot retroactively undo data already sent before revocation.
- Full-page caches must not rewrite or remove the inert script attributes.
- When enabled, Global Privacy Control overrides older choices and keeps optional categories off while the signal is active. This is a browser-side opt-out, not a complete CCPA or regional compliance workflow.
- The plugin has no geolocation, IAB TCF integration, server-side consent log, or compliance guarantee.

The browser dispatches a `pptu:consent` event after a visitor saves a choice. Its `detail` contains the policy version, timestamp, and category choices.

## Data handling

The plugin does not create a custom table, send telemetry, or transmit consent records or scan results to a third party. The necessary `pptu_consent` cookie also contains the following information.

- the configured policy version
- the visitor's Functional, Analytics, and Marketing choices
- the time the choice was saved.

Scanner results and the administrator-edited cookie inventory are site configuration stored in WordPress options. The scanner does not retain cookie values.

## Development

Install development dependencies and run:

```sh
composer lint:php
composer lint:js
composer phpcs
composer check
```

See [AGENTS.md](AGENTS.md) for repository-wide guidance and [the verification skill](.agents/skills/verify-privacy-plugin/SKILL.md) for the task-specific workflow.
