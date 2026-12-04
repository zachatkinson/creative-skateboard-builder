### Changed

- Site Health's composed pictures test, `cbuild_pictures`, is asynchronous: it reads every drawn part, so the page asks for it at `cbuild/v1/site-health/composed-pictures` once it has drawn, and no longer waits for it. Its ID is the same (D-1775).
- The pictures test, the import's plan and the reindex's renditions read each part's slots from one read of the products, not one a part, and the renditions' update step lists the drawn parts' IDs without loading them, so each run loads only the 200 it queues (D-1774).
- A product's page tries only each kit's first slot when it chooses the kit of "Build a complete with this deck", and asks which kits are public in one read, so more kits or slots no longer cost it a query each (D-1776).
