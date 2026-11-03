# Default button text failed the contrast check

- Date: 2026-11-03
- Status: resolved
- Context: final palette validation for the Econsave interface improvements.
- Intended action: check key foreground/background token pairs across customer, vendor, staff, administrator and colour-vision palettes.

## Symptom and cause

The token contrast command returned exit code 1 because the default customer button pair, `#1f4d3a` on `#7db36b`, measured approximately 3.91:1. This is below the 4.5:1 threshold for ordinary button text. Other tested theme pairs exceeded the threshold. The palette had reused body text as button text without measuring the tinted background.

## Recovery and prevention

Darkened the default `--on-accent` token to `#163a2b` while retaining the established green button background. Increased focused header-placeholder opacity and explicitly tinted form placeholders. Repeat the focused palette calculation after token changes. Inspect opacity and compositing separately; token-pair checks alone do not establish full-page accessibility conformance.

The follow-up calculation passed all tested pairs and placeholder composites across eight palette groups. The minimum tested text contrast was 4.89:1.
