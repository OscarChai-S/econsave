# Assessment agent became unavailable before its evidence handoff

- Date: 2026-11-03
- Context: finish the independent technical assessment for an Impeccable website critique after the user requested continuation.
- Status: recovered; an isolated replacement reviewer completed the technical report.

## Symptom and impact

Waiting for the previously started technical assessment agent returned `not_found`. Its final assessment file was absent, but twelve desktop/mobile browser screenshots and incident notes from its completed checks were present.

The parent could not retrieve the agent's final synthesis, DOM measurements, or confirmed browser-cleanup status through the original agent handle. The completed independent design assessment remained available.

## Likely cause and troubleshooting

The original agent handle was no longer available following the conversation continuation. The precise lifecycle cause is unconfirmed.

- Checked the original handle once; it returned `not_found`.
- Inspected the saved evidence inventory without rerunning successful browser checks.
- Confirmed that the detector's actual result and PHP coverage limitation were recorded in a dedicated incident note.

## Workaround and prevention

Recover the technical assessment from the persisted screenshots, detector record, and source. Have an isolated replacement reviewer complete the evidence handoff without reading the design assessment. Report the interruption and distinguish recovered evidence from checks that remain unverified.

For future delegated reviews, save structured observations and cleanup state incrementally alongside screenshots, before long browser operations or final response preparation. Persisting only images leaves useful measurements unavailable if the agent lifecycle ends unexpectedly.

## Cleanup recovery

The parent successfully reset the temporary browser viewport through the documented capability and closed the remaining critique-owned tab. No additional browser checks or detector reruns were required for this cleanup.

## Completed handoff

The replacement reviewer saved `.impeccable/assessment-b.md` after inspecting seven retained screenshots and relevant source. It did not read the independent design assessment. The combined critique snapshot was written with a baseline score and structured metadata; its temporary body file was removed.
