# Notebook execution dependencies unavailable

- Date: 2026-11-05.
- Context: fill and execute a supplied reinforcement-learning notebook, including actual training results and plots.

## Symptom and impact

The available Python 3.14 interpreter has NumPy, Matplotlib, and nbformat, but `importlib.util.find_spec` returns no module specification for `gymnasium`, `nbclient`, or `ipykernel`. The `jupyter` command is also unavailable.

The notebook cannot create its required environment or execute through a Jupyter kernel until these dependencies are available.

## Cause and recovery

- The installed interpreter's package set does not include the notebook's reinforcement-learning and kernel dependencies.
- Prepare an isolated dependency directory under the writable system temporary directory, using `pip --target`; preserve the interpreter's global package set.
- Execute the completed notebook through nbclient with an explicitly configured kernel and dependency path.
- The isolated installation succeeded with Gymnasium 1.4.0, nbclient 0.11.0, and ipykernel 7.4.0.

## Follow-up: user-site dependencies

An execution attempt set `PYTHONNOUSERSITE=1` to isolate the new packages, but the existing Matplotlib installation is in the interpreter's user-site directory. The first notebook cell therefore failed with `ModuleNotFoundError: No module named 'matplotlib'`.

Preserve user-site access when reusing preinstalled packages, or install the complete plotting dependency set into the isolated target. Do not disable the user site merely because only some notebook dependencies were added through `--target`.

## Verified result

With the temporary dependency directory on `PYTHONPATH` and the existing user-site packages available, the notebook executed all 17 code cells without errors. All four 2000-episode experiments completed and four embedded plots were generated. The installed Gymnasium environment specifications and class documentation were inspected to verify action IDs, rewards, map registration, and time limits.

## Persistent environment follow-up

At the user's request, created `.venv` beside the notebook and installed the complete dependency set there, including Matplotlib and the Jupyter kernel. `pip check` passed, and all 17 notebook code cells subsequently executed successfully through that environment with user-site imports disabled and no temporary dependency path. Prefer this folder-local environment for future runs.

## Prevention

Check both domain dependencies and execution tooling before editing an empty notebook. Use the interpreter that will execute the notebook when probing or installing modules, and preserve a clear dependency setup cell in the final notebook.
