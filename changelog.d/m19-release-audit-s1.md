### Security

- The editor's plain form, for a page with no script, is taken only from the shop's own pages, by the browser's `Sec-Fetch-Site`, `Origin` or `Referer`: a visitor's nonce is the same for every visitor, so another site's form could otherwise have placed an image on a shopper's deck (SEC-1, D-2270).
