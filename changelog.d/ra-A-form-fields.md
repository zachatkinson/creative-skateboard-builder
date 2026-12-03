### Fixed

- My builds' Compare form and the builder's forms keep a page's own query the same way, through `FormFields::form()`: a fragment in the page's address no longer ends up in a field, and a list in its query is left out rather than sent empty (the 1.6.0 audit's S3-16, D-1707).
