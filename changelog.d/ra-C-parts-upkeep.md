### Changed

- Editing or deleting a brand's or an attribute's term no longer deletes every row of the parts table with its look and card. The rows are aged, so each is read again before it is used, and the new job `cbuild_refill_parts` reads them again in the background, 200 parts a run, so the next visitors do not pay for the whole catalogue (D-1773).
- The new daily job `cbuild_purge_parts` deletes the parts table's rows no request has read for a day, such as those of prices no visitor is shown any more (D-1773). Both jobs are in the `creative-skateboard-builder-upkeep` group.
