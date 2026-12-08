### Changed

- `schema/state.json` describes every field of the view the builder's templates bind and its script reads, and the script's types are made from it, so a renamed field fails a test rather than the builder going quiet (COH-C-1, D-2350).
- The 3D view's view and trick buttons come with the state's view, as `view.three.buttons`, each with its words, which the Build tab's switches share: a trick the plugin adds is drawn with no change to the template (COH-D-1, D-2351).
