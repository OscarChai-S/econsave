# Visualization skill reference filenames differ between versions

- Date: 2026-11-06.
- Context: update an account-header preview after the active visualization skill changed from version 1.0.89 to 1.0.74.
- Intended action: read the current skill's mockup guidance before revising the preview.
- Exact symptom: `Cannot find path '.../visualize/1.0.74/skills/visualize/mockups.md' because it does not exist.`
- Cause: the newer skill keeps this guidance in `mockups.md`; the active older skill links to `tweak.md`.
- Impact: the supporting-reference read failed, but the main skill and existing preview remained readable. Application source was unaffected.
- Recovery: follow the reference in the active `SKILL.md`, discover matching filenames with `rg --files`, and read the existing `tweak.md`. This recovered carousel and design-control instructions.
- Prevention: resolve supporting references from the currently selected skill version instead of assuming filenames persist across versions.
