### Fixed

- The 3D view no longer stops when a shopper goes back to a wheel it has already shown. An image already loaded was handed over before the view had made the texture that waits for it (#269, D-2178).
- Where a kit's board opens in 3D, a 3D view that stopped on an error opens again on the shopper's next pick or step, and one that lost its graphics context opens again as soon as the browser gives the context back, so the shopper is no longer left on the 2D picture with no way back. A browser that can't draw it at all keeps the 2D picture (#269, D-2178).
