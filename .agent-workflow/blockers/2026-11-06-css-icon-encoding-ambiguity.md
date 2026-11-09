# CSS-generated icons depend on implicit stylesheet encoding

- Date: 2026-11-06.
- Context: investigate a supplied screenshot showing garbled text beside Settings and before the logout success message.
- Intended action: reproduce the visible symbols and correct their source without altering the site's design or unrelated work.
- Observable symptom: the arrow appears as `â€º` instead of `›`, and the success icon as `âœ“` instead of `✓`.
- Impact: navigation indicators, success/error alerts, selection indicators, stock warnings and toast icons can render as unrelated text.

## Evidence and cause

- Local Apache serves the actual stylesheet with `Content-Type: text/css` and no charset parameter. Before this fix its first bytes were a comment, with no BOM or `@charset` declaration.
- Its nine generated icon strings were valid literal UTF-8; strict UTF-8 decoding succeeds. Source corruption is not required to explain the symptom.
- Decoding the actual bytes as Windows-1252 produces both screenshot fragments exactly.
- Fresh local application pages and the inspected existing shop tab currently declare UTF-8 and render the arrow correctly. The screenshot's original browser/cache/response state is unavailable, so its exact historical trigger is not established.
- A loopback fixture loading the real stylesheet from a Windows-1252 HTML page reproduced both screenshot fragments in Chrome. This isolates the dependency on implicit stylesheet encoding.

## Troubleshooting and recovery

- `node econsave/scripts/verify-stylesheet-encoding.mjs` initially failed with `windows-1252: .nav .menu-links a::after` and `'â€º' !== '›'`.
- `node econsave/scripts/verify-stylesheet-encoding.mjs --serve` starts the minimal browser reproduction without database or account changes.
- Declare UTF-8 at the beginning of the stylesheet and replace all nine generated Unicode icon literals with CSS escapes. Escapes preserve the icons and spacing even if a consumer or editor uses a legacy text encoding.
- The shared header already versions stylesheet URLs using file modification time, so changes request a fresh asset.
- Verify the same fixture and application logout/settings page after editing. Preserve existing user changes in all files.

## Verified result

- The regression command passes all 19 checks: nine icon values under each decoding plus the leading encoding declaration.
- Chrome's fixture remains `document.characterSet === 'windows-1252'`, while computed Settings, success and warning content now reads `›`, `✓ ` and `⚠ `.
- The actual Apache logout/login flow returns UTF-8 HTML and a newly versioned stylesheet. Browser-computed content on that page confirms the Settings arrow and logout checkmark.
- Saved a screenshot of the repaired logout notice outside the repository's application files.
- Stopped the task-owned loopback fixture server after verification.

## Prevention

- Keep `@charset "UTF-8";` before comments or rules.
- Use ASCII CSS escapes for generated icon content.
- Run the encoding regression command when adding or changing CSS-generated symbols.
- When HTML labels look normal but adjacent symbols do not, inspect pseudo-element computed content and stylesheet decoding before changing database text or application escaping.
