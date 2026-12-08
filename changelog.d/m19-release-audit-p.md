### Fixed

- A sold-out pick is no longer offered another sold-out part as a swap, for less, better or in the same board for less: a swap's own slot has no problem after it (D-2370).
- In a kit that asks for the risers before the wheels, wheels that no riser in stock clears are hidden again, as in the usual order: each riser in stock is judged with the wheels, the one picked too (D-2371).
- In a kit that asks for the bearings before the wheels, wheels sold with their bearings are hidden beside bearings already picked, and a change to such wheels takes the bearings out, where the cart refused the build. The fit finding `bearings_included` is found on the wheels and the bearings, as a pair that does not fit is (D-2371).
- A grip sheet sized with a 0, such as "0 x 33", is a value that does not read, listed by the Catalogue check, where it stopped the reindex's batch and made the Catalogue check and the Part specs panel fail (D-2372).
- The specs export writes a wheel pack on its product's row alone, so a size that kept 1.8.0's pack of its own no longer makes the exported sheet refuse that row on import (D-2373).
- The specs export and import read a page's own layer images with the page, so each row's image name costs no query of its own: about 4,000 fewer queries at 2,000 parts (D-2374).
- Uninstall passes over a spec table or graphic record a plugin refuses to delete, where it went round until PHP stopped it and left the rest in place (D-2375).
- A specs sheet names a maker's chart whatever its case, as the Spec tables screen keeps the names unique (D-2376).
- The index job's reading of the parts' photos asks the kits for a batch's slots at once, not a product read a part (ALL-A2-3, D-1774).
- A variation set to "Any" of an attribute is no longer offered, as WooCommerce's cart refused it without a value the builder never asks for; the Catalogue check names each, `variation_takes_any`, to give it a value of its own (D-2377).
- A maker's chart WordPress refuses to save, as a plugin's filter can, keeps its typed rows on the form with a problem that says so, and writes the reason to the log, where the screen gave WordPress's critical error page (D-2378).
- A step's sold-out fold holds at most 500 looks, as the step does, so a catalogue with thousands sold out draws no more cards (ALL-A4-2, D-264).
- Fill to edges stops at the widest a graphic prints at, four deck lengths, so art wider than about 4 to 1 leaves the deck's ends bare, which the editor's check says; recorded, as the cap bounds the print file (ALL-A4-1, D-2380).
- The pictures' 30 days are recorded for order emails: an email's picture can stop loading 30 days after it was last shown, and the order's own page draws it again (ALL-D-4, D-2379).
- The parts upkeep reads a batch's posts together before asking each part's parent, not a query a part (ALL-E4).
- The personal data export says a graphic whose file is gone is missing, and writes a warning, with the request's ID alone, where the images could not be put in the archive (ALL-D-1, ALL-D-2, D-2381).
