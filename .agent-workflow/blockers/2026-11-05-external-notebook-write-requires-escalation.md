# External notebook save requires filesystem approval

- Date: 2026-11-05.
- Context: the user requested completion of an existing notebook stored outside the active repository.

## Symptom and impact

The supplied notebook is readable, but its parent directory is outside the configured writable roots. Directly saving the completed notebook there requires the approved escalation mechanism.

## Recovery

- Read the source and applicable directory instructions without changing it.
- Prepare and verify a complete notebook in a writable temporary working directory.
- Request escalation only for the concrete final save, retaining the user's original file as a backup and checking that it has not changed since it was read.
- Do not work around filesystem restrictions through a second write-capable tool.

## Verified outcome

The approved final command executed all 17 completed code cells, verified four plots and all experiments, checked the unchanged source hash, preserved an original backup, and saved the completed notebook at the requested location. The saved notebook hash matched the verified temporary artifact, and the backup hash matched the original.

## Recurrence: virtual environment beside the notebook

- Date: 2026-11-05.
- The user subsequently requested a virtual environment inside the same external notebook folder.
- Read-only checks confirmed that `.venv` did not already exist and that no additional directory instructions applied.
- Creating the environment, installing its packages, and registering an environment-local kernel require writes outside the workspace. Package downloads also require network access already known to be blocked in the sandbox.
- Used the approved escalation mechanism for one command scoped to creating `.venv`, installing the required notebook packages, registering the kernel under that environment's prefix, and checking the imports. No global kernel registration or system package changes are needed.
- Result: the environment was created with Python 3.14.6, Gymnasium 1.4.0, NumPy 2.5.4, Matplotlib 3.11.2, ipykernel, and nbclient. The kernel specification is stored under `.venv/share/jupyter/kernels/practical-exercises`.
- Verification: `pip check` reported no broken requirements. All 17 notebook code cells executed successfully using this environment's registered kernel with user-site imports disabled. A before/after hash confirmed that this verification preserved the saved notebook.

## Recurrence: complete the three remaining practical notebooks

- Date: 2026-11-05.
- The user requested the same completed-notebook workflow for Practicals 02, 03, and 04 in the external folder.
- Used the existing folder-local `.venv`; added PyTorch 2.15.0 CPU and Stable-Baselines3 2.9.2 through the approved escalation mechanism. `pip check` reported no broken requirements.
- Prepared complete copies in a writable temporary directory and executed the copies through the shared environment's kernel. Source notebooks remain unchanged during preparation.
- The final save checks each source hash, validates that every original prompt is preserved and every code cell executed without errors, creates original backups, and atomically replaces only the three requested notebook files.
- Verified outcome: Practical 02 executed 10 code cells and generated 5 plots; Practical 03 executed 13 code cells and generated 2 plots; Practical 04 executed 18 code cells and generated 3 plots. All nine exercise answers contain measured results. The originals were preserved in separate dated backups and the completed notebooks were saved at the requested paths with matching hashes.
- An opaque save-script command was rejected by automatic approval review. The successful, safer sequence created and verified the original backups first, then used approval-visible native PowerShell/.NET operations with fixed source/completed hashes. The rejection and a separate typed-null replacement issue are recorded in dedicated incidents.

## Prevention

For external artifacts, separate preparation and verification from the final approved save. Keep the source hash so a concurrent edit is detected before replacement.

## Recurrence: report the final 100 training episodes

- Date: 2026-11-06.
- Context: add the final-100-episode training success percentage to Practical 02's Q-learning and SARSA output cells.
- The current notebook is still outside the writable roots. Its training parameters have changed since the previous prepared copy, so use the current external notebook as the source.
- Prepare a narrowly changed notebook under the writable temporary directory, execute the affected training cells with the existing folder-local environment, and verify that all other cell sources and outputs are preserved.
- Use an approval-visible final copy with fixed source and prepared hashes and a separate dated backup. Do not overwrite the current notebook from the older temporary copy.
- Verified outcome: the four required setup/training cells executed successfully. The new final-100 outputs were 92.0% for Q-learning and 72.0% for SARSA under the current settings. All unrelated notebook cells remained exactly equal. The approved native PowerShell save created a dated backup, atomically replaced the target, and verified both saved and backup hashes.
