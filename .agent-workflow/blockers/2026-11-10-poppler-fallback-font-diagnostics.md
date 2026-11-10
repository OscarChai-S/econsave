# Poppler emits fallback-font diagnostics while rendering embedded fonts

- Context: render the generated TCPDF order confirmation for visual QA.
- Symptom: `Syntax Error: No display font for 'Symbol'` and `Syntax Error: No display font for 'ArialUnicode'`, with successful exit status and a rendered PNG.
- Impact: renderer diagnostics alone could be mistaken for a corrupt PDF.
- Investigation: extracted saved order text with pypdf and visually inspected the rendered page. Headings, numbers, item table, totals and payment disclaimer render correctly using embedded DejaVu Sans.
- Recovery: treat the diagnostics as a local Poppler font-configuration limitation while retaining PDF structure/content and visual checks. No global fonts were installed.
- Prevention: distinguish missing renderer fallback fonts from missing PDF content; verify actual pages and extracted text before reporting PDF generation as failed.
