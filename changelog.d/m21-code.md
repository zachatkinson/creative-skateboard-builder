### Security

- The development build's css-what, which svgo reads through `@wordpress/scripts`, is pinned to 8.1 by an npm override (Dependabot alert 17). Nothing the plugin ships carries it (D-3174, D-3220).

### Fixed

- The graphic editor's drag and drop, where its code fails to load mid-drag, is lost as a press is, with no error left unhandled in the page (the 1.10.0 audit's ALL-H-3, #328).
- An admin table's row action finds the form's field by its name, not by a selector built from it, so a name with quotes or brackets in it no longer stops the action (the 1.10.0 audit's ALL-I-12, #328).
