# Design rollback removed navigation to retained features

- Date: 2026-11-03
- Status: corrected
- Context: the user requested restoration of the previous visual design while functional improvements were retained.

## Symptom and impact

The user could no longer find the Help section. The support controller, routes, FAQ, request form and administrator inbox still existed, but restoring the original footer had removed their shared entry point. The same rollback removed footer links for display preferences, password recovery and signed-in order history.

## Cause and recovery

The rollback treated the whole footer as a visual change, although its added navigation was also feature functionality. Inspected the footer and support routes to confirm that the missing entry point caused the regression. Restored the feature links with the original footer styling and without changing the global stylesheet.

PHP syntax and `git diff --check` passed. HTTP checks confirmed the shared links on the homepage, support page, preferences and password recovery. Following Help and support from the homepage in the browser opened the FAQ and request form.

## Prevention

Before reverting a visual change, inventory the feature entry points in each affected template. Preserve destinations, actions and feature discoverability independently from colours, spacing and layout. Verify retained features by following their visible entry points after the rollback.
