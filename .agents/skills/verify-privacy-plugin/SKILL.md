---
name: verify-privacy-plugin
description: Use when implementing, reviewing, testing, or packaging the Privacy Policy & Terms of Use WordPress plugin.
---

# Verify Privacy Policy & Terms of Use

## Procedure

1. Read `README.md`, especially the consent API limitations.
2. Identify the host WordPress site and confirm the plugin is active before making runtime claims.
3. Run PHP syntax, JavaScript syntax, WordPress Coding Standards, and whitespace checks.
4. Verify activation creates drafts only and does not replace existing policy pages.
5. Verify Settings API sanitization, scanner nonce and `manage_options` access, same-site crawl limits, output escaping, and safe uninstall behavior.
6. Confirm scans never retain cookie values, do not follow redirects, and merge suggestions without overwriting edited inventory rows.
7. Test the first-visit state, Accept optional, Reject optional, category save, GPC opt-out, reopen control, policy-version reset, and keyboard-only dialog use.
8. Confirm manual and automatically detected scripts remain inert before matching consent; test known iframe placeholders and activation.
9. Render `[pptu_cookie_policy]` with empty and populated inventories and verify its responsive table semantics.
10. Inspect the distribution archive and exclude development dependencies, hidden files, generated archives, and scan data.

Report static checks separately from WordPress runtime and browser evidence. Do not describe the plugin as legally compliant.
