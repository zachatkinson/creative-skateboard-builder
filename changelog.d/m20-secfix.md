### Fixed

- Two requests at once could both hold an order's graphic line and refund its deck twice: the hold is now taken in one statement, a stale one is taken over by one request alone, and Approve takes it as Refuse does. Uninstall deletes any hold left behind (`cbuild_refusing_<order>_<line>`; the release audit's SEC-1, SEC-8 and UPD-1, D-2830).
- A sign-in sent from another site's form no longer carries a visitor's graphics into the account it signs in to: the session's token is let go and the graphics stay with it for the retention (the release audit's SEC-2, D-2831).
- Staff who edit orders without `manage_woocommerce` were shown the order's Your own graphic box with an image the route refused. One rule, the order's own edit capability, now answers the image (read with `order=<ID>`), the box, the decisions and the print file's download (the release audit's SEC-4, D-2832).
