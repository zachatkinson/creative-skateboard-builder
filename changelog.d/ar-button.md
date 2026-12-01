### Added

- See it at real size: on an iPhone or iPad, a button in the open 3D view shows the board in the room at its real size in Quick Look. It shows once the device says it can and the model is ready, and the kit's switch turns it off.
- `cbuild:ar`, a DOM event on `.cbuild` when See it at real size opens or fails, with the kit's ID, the mode and which (D-911).
- Quick Look's Add to cart banner, where the build can go to the cart: its tap adds the build as Add to cart does. The state route's `view.review.banner` holds its words, the kit's name and the total (D-1044).
- See it at real size hides while a plugin veils the 3D view's canvas, as one that blurs a part does; `view.three.veiled` says so (D-1045).
- On a desktop with no AR, See it at real size opens a dialog with the build's link as a QR code to open it on a phone, drawn in the browser by lean-qr 2.7.4 (D-1046).
