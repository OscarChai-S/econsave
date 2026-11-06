# Contrast probe assumed the wrong number of themes

- Date: 2026-11-06.
- Context: check the new price-input placeholder opacity against all theme foreground and background colors.
- Intended action: calculate contrast and require a ratio of at least 4.5:1 for every theme.
- Exact symptom: the temporary probe threw `Placeholder contrast failed` while reporting eight passing ratios, with the lowest approximately 5.33:1.
- Impact: the probe failed despite passing contrast calculations; no application error or rendering regression was observed.
- Cause: the verification helper also required exactly nine theme definitions, but the stylesheet contains eight foreground/background pairs.
- Recovery: require at least one discovered theme pair and check every computed contrast ratio. Remove the unrelated hardcoded count assertion.
- Prevention: keep temporary validation assertions tied to the behavior under test. Derive the number of supported theme pairs from actual source instead of estimating it.
