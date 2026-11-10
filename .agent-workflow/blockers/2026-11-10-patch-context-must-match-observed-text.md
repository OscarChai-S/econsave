# Patch context must match observed text

## Delivery time removal logging recurrence

- Date: 2026-11-10.
- Context: record verification limitations while removing checkout delivery time selection.
- Exact symptom: `apply_patch verification failed: Failed to find expected lines` for an incident heading that had not been observed.
- Impact: the grouped logging patch did not complete; application code and verification results were unaffected.
- Cause: a superfluous hunk used an assumed heading instead of the actual incident title.
- Recovery: read the affected title and use its exact current text; check whether the other logging hunks were present before reapplying only missing updates.
- Prevention: omit no-op hunks and use exact observed context for incident-note edits.

## Mobile console offset recurrence

- Date: 2026-11-10.
- Context: reset the inherited desktop offset during mobile verification of admin navigation.
- Symptom: a two-file patch reported `Failed to find expected lines` for `.side-nav { position: relative; }`.
- Evidence: an immediate symbol search found `.side-nav { position: relative; top: 0; }` already present, while the new incident file did not exist.
- Impact: the tool result could not establish whether another writer or partial application supplied the source change.
- Recovery: preserve the observed stylesheet, apply the missing incident note separately, and reload the browser to verify the rendered result.
- Prevention: inspect focused source and file existence after failed patches, and avoid blindly replaying already-applied changes.

## Vendor navigation cleanup recurrence

- Date: 2026-11-10.
- Context: remove redundant navigation and listing copy, and update navigation assertions.
- Symptom: a multi-file patch failed to match the previously observed `Back to shop` and `Back to vendor centre` assertions.
- Impact: the UI changes were not present after the failed patch and required a focused retry.
- Evidence and likely cause: the acceptance script had changed between inspection and patching; its navigation assertions already checked for removal of the shared back navigation. Concurrent edits in the shared checkout are the likely cause.
- Recovery: inspect only the affected diffs and symbols, preserve the current acceptance assertions, and apply the missing UI and documentation changes separately.
- Prevention: avoid including already changing acceptance files in unrelated UI patches; use current observed context and verify application state after a multi-file failure.

## Product-card label accessibility recurrence

- Date: 2026-11-10.
- Context: align product-card Save/Saved accessible names with their new visible labels.
- Symptom: a multi-file patch reported `Failed to find expected lines` in the favorites JavaScript state synchronizer.
- Impact and evidence: targeted reads found the intended JavaScript and test changes already present, the PHP prefix duplicated, and the incident verification update absent. A subsequent removal also reported missing context, but the next read confirmed the duplicate was gone. The exact cause is unconfirmed.
- Recovery: retained the observed JavaScript and test changes, confirmed that the PHP label prefix appears once, and applied missing notes separately before rerunning checks.
- Prevention: after a reported multi-file failure, inspect the exact affected regions before retrying and apply only missing or duplicated changes. Do not replay all hunks blindly.

## Browser-comment cleanup recurrence

- Date: 2026-11-10.
- Context: apply a coordinated authentication, navigation, and preferences cleanup.
- Symptom: the multi-file patch reported `Failed to find expected lines` at the old registration-tab label.
- Impact: immediate targeted inspection was needed to establish which changes were present.
- Evidence: all seven intended application-file changes appeared in the working diff, but the final incident-note hunk was absent. The cause of this inconsistent report is unconfirmed.
- Recovery: reviewed the focused diff, retained the intended edits, validated PHP and JavaScript syntax, and applied only the missing incident updates.
- Prevention: after a failed multi-file patch, inspect the affected hunks before retrying; never assume the patch was fully rolled back.

- Date: 2026-11-10.
- Context: append verification-workflow evidence to existing incident notes.
- Intended action: update two independent notes in one patch.
- Symptom: `apply_patch verification failed: Failed to find expected lines` for the second note.
- Cause: the second hunk used a placeholder heading that had not been read from that file.
- Impact: the tool reported failure; the notes needed a corrected patch before logging was complete.
- Recovery: read the target note's tail and reapplied using its actual final paragraph as context.
- Prevention: use exact observed context for every hunk, including documentation appends; never use placeholder context.

## Multi-file patch reported failure after source changes appeared

- A later patch reported a missing old `base` assignment, but targeted inspection found the intended source changes present in both acceptance harnesses and the new incident note absent.
- The output alone could not establish whether this was partial application or another writer. The shared checkout also contains concurrent work.
- Recovery: retained the observed source changes and applied only the missing documentation updates with exact current context.
- Prevention: after a failed multi-file patch, inspect only the affected hunks and file existence before retrying; do not assume that every target is unchanged or overwrite another writer's work.
