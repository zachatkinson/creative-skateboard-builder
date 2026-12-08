### Security

- The editor's plain form, for a page with no script, is taken only from the shop's own pages, by the browser's `Sec-Fetch-Site`, `Origin` or `Referer`: a visitor's nonce is the same for every visitor, so another site's form could otherwise have placed an image on a shopper's deck (SEC-1, D-2270).
- A kit a visitor can't see (a draft, private, behind a password, or a product that is no kit) takes no graphic upload and no placement, as the builder's state answers it (SEC-6, D-2282).

### Fixed

- A shopper's graphic whose file the host won't delete keeps its record, so the retention, the eraser and the export still find the file and the next day's run tries again; the log says `graphic_not_deleted` once an hour, and the eraser says the file is kept (UPD-4, D-2271).
- A shopper's graphic's files, the print file and its display copy, are deleted whenever its record is, by any path: on a network, the network's admin deleting an account (which deletes its records where the plugin may not be loaded) now takes the files too, through the must-use file; and the daily retention deletes any graphic's file with no record once it is older than the retention for a graphic no order holds (SEC-3, D-2272).
- A shopper's graphic's record that can't be read, as an uninstall of 1.8.0 after a rollback leaves one, no longer stops the daily retention for every graphic after it: it is deleted on the same rule, with its file, and stops counting against the site's limit. An upload whose details weren't recorded is refused and nothing kept (UPD-3, D-2273).
- The graphics' daily retention, which deactivating the plugin cancels, is queued again on activation where any graphic is kept, and by an upload a full site refuses, so a full site is no longer held full with its images kept past the retention for good (UPD-1, D-2274).
- Without the script, past the builder's rate limit, the editor says how long to wait as the route does, not always 60 seconds; and Remove graphic counts against that limit by the route too, as it does by the plain form, answered `cbuild_rate_limited` (429) past it (COH-B-7, D-2275).
- A failed run of the graphics' daily retention is logged, by what it threw, and counted by Site Health's background jobs test, which counted the builder's own group alone (UPD-2, D-2276).
- An upload the site itself can't keep (no uploads folder, no image editor for the type, no record kept) is refused as `cbuild_graphic_unavailable` (503), "This shop can't take graphics right now. Try again later.", not as an image the shopper should save again (UPD-6, D-2277).
- The suggested privacy policy text says the shop's own retention periods for shoppers' images, not 7 and 90 days whatever the settings (NEW-1, D-2278).
- Site Health's Info tab lists the seven graphics settings and the My builds endpoint, so a copied report says what the shop set (UPD-10, D-2279).
- Uninstalling deletes posts of any type under the plugin's `cbuild_` prefix, so a later release's posts left by a rollback go too. After a rollback to 1.8.0, whose uninstall doesn't know shoppers' graphics, install 1.9.0 again before uninstalling (UPD-8, D-2280).
- WordPress's weekly Site Health check runs the graphics memory test too, as the page does (COH-B4-9, D-2283).
- A failure the graphics routes didn't expect is answered `cbuild_unavailable` and logged once an hour by its class and code, as the state route's is, not a bare 500 with nothing logged (COH-B4-17, D-2284).
- The graphics upload declares its `kit` argument as the placement does, so none, or one that is no ID, is refused by the argument's schema (400) before anything is read; and one filter keeps every route's answers out of caches and search (COH-B4-8, COH-B4-5, D-2287).
- The hold on a build whose deck shows a graphic reads the Store API line's build only where it is the kit's, as the build's own check does, and otherwise the form's (COH-9, D-2288).
- The graphics' daily retention reads a page's orders in one query, not two for each graphic an order holds (COH-14, D-2289).
