# Patch rejected because a context line did not match

## Recurrence: customer features

- Date: 2026-11-10.
- Symptom: a final logging hunk with a placeholder heading failed context validation, rejecting the whole multi-file PDF patch.
- Recovery: confirmed that the PDF file had not been created, then reapplied the implementation without the placeholder hunk. Use exact known context for logging updates and keep unrelated log edits separate.

- A later documentation hunk expected the old migration range while another task had already updated it to 012. That multi-file patch also failed atomically. Re-read the small affected section and apply narrower changes anchored to stable headings.

- The database table-count sentence changed again during the next patch. Removed that unnecessary hunk and anchored the four table additions to an unchanged existing row; the scoped patch succeeded.

- A recovery-document update assumed a shortened heading and failed atomically. Inspect the actual small heading/paragraph first; use the exact existing paragraph for the replacement.

## Recurrence: public vendor application

- Date: 2026-11-10.
- Symptom: `apply_patch verification failed: Failed to find expected lines` in the authentication template.
- Cause: a redundant unchanged hunk appeared after an edit anchored later in the file.
- Impact: the multi-file patch did not apply; a symbol search confirmed the original application guards and schema remained.
- Recovery: omit the redundant hunk and apply focused backend and template patches separately.
- A later documentation batch expected the old setup header, but concurrent customer-feature work had already advanced it to migrations `001` through `012`. The rejected batch made no partial edits. Refreshed the short anchors and retained the concurrent schema changes before retrying the documentation patch.

- Date: 2026-11-05.
- Context: refine the interpretation text generated for a completed Q-learning notebook after inspecting its measured plots.
- Symptom: `apply_patch verification failed: Failed to find expected lines` for a hunk that expected an f-string prefix on an ordinary string literal.
- Impact: the multi-hunk patch was rejected; the intended refinements were not applied.
- Cause: an unnecessary trailing hunk used inaccurate context.
- Recovery: removed that hunk and retried with smaller, exact, uniquely anchored edits. The corrected patch succeeded.
- Prevention: keep patch hunks focused on actual changes and use exact existing context. A failed patch is not evidence of a partial successful edit.

## Recurrence: account-system documentation

- Date: 2026-11-06.
- A documentation batch was rejected with `Failed to find expected lines` in the manual-verification guide because an unnecessary placeholder heading hunk was included.
- `Test-Path` confirmed the new guide had not been created; no partial documentation changes were assumed.
- Recovery: inspect the guide's actual first heading, omit the placeholder, and apply smaller documentation patches with exact context.

## Recurrence: concurrent asset-version update

- Date: 2026-11-06.
- Context: complete listed-issue fixes, including cache versioning for changed cart JavaScript.
- Exact symptom: a multi-file patch reported `Failed to find expected lines` for an unversioned `main.js` script tag.
- Confirmed cause: another workflow had already added the intended file-modification version parameter to the shared footer.
- Recovery: a focused symbol search confirmed that none of this failed patch's other changes had landed. Retained the existing versioned script tag and retried only the remaining independent changes.
- Prevention: refresh small shared-file anchors before context-dependent edits and omit changes already supplied by another writer.

## Recurrence: combined account and settings control

- Date: 2026-11-06.
- Context: move the existing account menu outside the collapsible navigation and retain its animated gear.
- Symptom: a large header/CSS patch returned `apply_patch verification failed: Failed to find expected lines` around the account-menu block.
- Impact: the requested edits did not land; a focused read confirmed both files still had their previous content.
- Likely cause: the hunk unnecessarily repeated a long inline SVG path, making its context fragile.
- Recovery: use small hunks around the button attributes, identity content, menu heading and navigation boundary. Retain the SVG markup unchanged and narrow its animation selector to the button's direct SVG child.
- Prevention: avoid copying long decorative paths into unrelated structural patches; use short unique anchors.
