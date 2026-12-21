### Fixed

- The cart now says when a part in a build no longer fits as soon as the shop changes the part's specs. A background job, or another shopper's request, that read the part just before the change could keep its old specs for up to an hour after it, and the cart judged the build on them (#392, D-3875).
