# Seller photo page leaked a table accessibility label into document overflow

- Context: verify the new multi-photo editor at a 390-pixel phone width.
- Symptom: the page reported a 523-pixel document scroll width, although the photo editor itself fit. DOM geometry identified an absolutely positioned screen-reader label in the existing recent-listings table.
- Cause: the scroll wrapper did not establish a positioning context, so its hidden accessibility label could contribute overflow beyond the document.
- Recovery: give only the seller page's table scroll wrapper `position: relative`, preserving table scrolling and the photo form. Recheck document width after reload.
- The first selector targeted the form layout, but DOM inspection showed that Recent listings sits in a separate sibling section. Attach a dedicated class directly to that table wrapper instead.
- Result: the corrected wrapper computed as `position: relative`; at a 390-pixel viewport the document scroll width fell from 523 to 375 pixels.
- Prevention: when evaluating mobile galleries, inspect root overflow and positioned accessibility content in adjacent tables as well as the image controls.
