# Notebook changed during preparation

- Date: 2026-11-06.
- Context: add the success percentage over the final 100 training episodes to the current Practical 02 notebook without disturbing concurrent work.
- Exact symptom: the preparation script stopped at `assert hashlib.sha256(source_bytes).hexdigest() == EXPECTED_SOURCE_HASH` before changing any notebook.
- Impact: preparation paused because the source bytes changed between the initial read and execution. The original notebook remained untouched by the agent.
- Confirmed evidence: a second file hash differed from the initial hash. Reinspection showed that the setup, training helper, Q-learning cell, and SARSA cell sources were unchanged.
- Likely cause: an editor or notebook session saved updated outputs or metadata during inspection.
- Recovery: re-read the current notebook, confirm the requested code is still applicable, and refresh the expected source hash before preparing the change. Preserve unrelated cells and perform another source-hash check before the final save.
- Prevention: prepare from the latest source snapshot and keep hash checks around external artifact replacement. Never replace a notebook after a mismatch without reconciling the newer content.
- Verified outcome: preparation from the refreshed source completed, the final source hash remained unchanged, and the saved notebook and preserved original backup both passed their expected hash checks.
