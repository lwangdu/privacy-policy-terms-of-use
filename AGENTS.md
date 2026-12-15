# Repository guidance

This repository contains the **Privacy Policy & Terms of Use** WordPress plugin. Keep these instructions short; contributor-facing detail belongs in [README.md](README.md).

## Universal rules

- Preserve the plugin author as **Lobsang Wangdu** and the `pptu_` / `PPTU_` prefixes.
- Treat policy templates as editable starters, never legal advice or a compliance guarantee.
- Never publish, overwrite, or delete policy pages automatically.
- Do not load optional scripts before the matching visitor consent.
- Keep scanner requests limited to trusted same-site URLs, never store cookie values, and do not follow scan redirects.
- Treat service signatures and suggested cookie metadata as review aids, not proof of a complete cookie audit.
- Use WordPress APIs, capability checks, sanitization on input, and escaping on output.
- Keep visitor consent browser-side unless a future requirement explicitly introduces server storage and its privacy lifecycle.

## Development routing

- Read [README.md](README.md) for behavior, setup, limitations, and the public integration API.
- For implementation or review work, follow `.agents/skills/verify-privacy-plugin/SKILL.md`.
- Prefer canonical WordPress developer documentation over duplicating it in agent-only files.

## Required checks

Run `composer check` when dependencies are installed. Otherwise run PHP syntax checks, `node --check assets/js/consent.js`, WordPressCS from an available local installation, and inspect the release archive contents.
