### Security

- The editor's plain form, for a page with no script, is taken only from the shop's own pages, by the browser's `Sec-Fetch-Site`, `Origin` or `Referer`: a visitor's nonce is the same for every visitor, so another site's form could otherwise have placed an image on a shopper's deck (SEC-1, D-2270).

### Fixed

- A shopper's graphic whose file the host won't delete keeps its record, so the retention, the eraser and the export still find the file and the next day's run tries again; the log says `graphic_not_deleted` once an hour, and the eraser says the file is kept (UPD-4, D-2271).
