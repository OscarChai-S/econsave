import sys
from pathlib import Path
from pypdf import PdfReader

evidence = Path(sys.argv[1])
confirmation = PdfReader(evidence / "customer-features-confirmation.pdf")
assert len(confirmation.pages) == 1
text = "\n".join(page.extract_text() for page in confirmation.pages)
for expected in [
    "Order confirmation",
    "not a paid receipt",
    "No real payment has been recorded.",
    "Saved snapshot bananas",
    "RM 3.50",
    "RM 7.00",
    "Delivery: RM 5.00",
    "Order total: RM 12.00",
    "Test delivery address",
]:
    assert expected in text, expected
assert "Local bananas" not in text
multiple = PdfReader(evidence / "customer-features-multipage.pdf")
assert len(multiple.pages) >= 3
multiple_text = "\n".join(page.extract_text() for page in multiple.pages)
assert "Saved long-order item 65" in multiple_text
assert "Order total: RM 462.00" in multiple_text
assert multiple_text.count("Unit price") >= 2
print(f"PDF content checks passed: one-page snapshot confirmation and {len(multiple.pages)}-page order, repeated table headings, final item and saved totals.")
